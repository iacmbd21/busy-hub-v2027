<?php
namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

class BinaryNetworkService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function ensureProfile(int $customerId, string $status = 'active'): array
    {
        $existing = $this->getByCustomerId($customerId);
        if ($existing) {
            return $existing;
        }
        $code = $this->generateReferralCode($customerId);
        $this->db->prepare(
            'INSERT INTO binary_customers (customer_id, referral_code, account_status, verification_status)
             VALUES (?,?,?,?)'
        )->execute([$customerId, $code, $status, $status === 'active' ? 'verified' : 'unverified']);
        $this->db->prepare(
            'INSERT IGNORE INTO binary_volume_balances (customer_id) VALUES (?)'
        )->execute([$customerId]);
        $this->db->prepare(
            'INSERT IGNORE INTO customer_wallets (customer_id) VALUES (?)'
        )->execute([$customerId]);
        return $this->getByCustomerId($customerId) ?? [];
    }

    public function getByCustomerId(int $customerId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT bc.*, u.full_name, u.email, u.mobile, u.status AS user_status
             FROM binary_customers bc
             INNER JOIN users u ON u.id = bc.customer_id
             WHERE bc.customer_id = ? LIMIT 1'
        );
        $stmt->execute([$customerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByReferralCode(string $code): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT bc.*, u.full_name FROM binary_customers bc
             INNER JOIN users u ON u.id = bc.customer_id
             WHERE bc.referral_code = ? LIMIT 1'
        );
        $stmt->execute([strtoupper(trim($code))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function attachSponsor(int $customerId, int $sponsorCustomerId): void
    {
        if ($customerId === $sponsorCustomerId) {
            throw new RuntimeException('A customer cannot refer themselves.');
        }

        $this->ensureProfile($customerId);
        $this->ensureProfile($sponsorCustomerId);
        $stmt = $this->db->prepare(
            'UPDATE binary_customers
             SET sponsor_customer_id = ?
             WHERE customer_id = ? AND (sponsor_customer_id IS NULL OR sponsor_customer_id = ?)'
        );
        $stmt->execute([$sponsorCustomerId, $customerId, $sponsorCustomerId]);
        if ($stmt->rowCount() < 1) {
            $currentSponsor = $this->db->prepare(
                'SELECT sponsor_customer_id FROM binary_customers WHERE customer_id = ?'
            );
            $currentSponsor->execute([$customerId]);
            if ((int) $currentSponsor->fetchColumn() !== $sponsorCustomerId) {
                throw new RuntimeException('This customer is already linked to a different referral sponsor.');
            }
        }
    }

    /** @return list<array> */
    public function listReferredCustomers(int $sponsorCustomerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT bc.customer_id, bc.parent_customer_id, bc.placement_position,
                    bc.account_status, bc.created_at, u.full_name, u.email, u.mobile,
                    pu.full_name AS placement_parent_name
             FROM binary_customers bc
             INNER JOIN users u ON u.id = bc.customer_id
             LEFT JOIN users pu ON pu.id = bc.parent_customer_id
             WHERE bc.sponsor_customer_id = ?
             ORDER BY bc.created_at DESC, bc.customer_id DESC'
        );
        $stmt->execute([$sponsorCustomerId]);
        return $stmt->fetchAll();
    }

    /** @return list<array> */
    public function availablePlacementSlots(int $rootCustomerId): array
    {
        $slots = [];
        $frontier = [$rootCustomerId];
        $visited = [];

        while ($frontier) {
            $nextFrontier = [];
            foreach (array_chunk($frontier, 500) as $customerIds) {
                $placeholders = implode(',', array_fill(0, count($customerIds), '?'));
                $stmt = $this->db->prepare(
                    "SELECT bc.customer_id, bc.left_customer_id, bc.right_customer_id, u.full_name
                     FROM binary_customers bc
                     INNER JOIN users u ON u.id = bc.customer_id
                     WHERE bc.customer_id IN ({$placeholders})"
                );
                $stmt->execute($customerIds);

                foreach ($stmt->fetchAll() as $parent) {
                    $parentId = (int) $parent['customer_id'];
                    if (isset($visited[$parentId])) {
                        continue;
                    }
                    $visited[$parentId] = true;

                    foreach (['left', 'right'] as $position) {
                        $childColumn = $position . '_customer_id';
                        if (empty($parent[$childColumn])) {
                            $slots[] = [
                                'parent_customer_id' => $parentId,
                                'parent_name' => $parent['full_name'],
                                'position' => $position,
                            ];
                        } else {
                            $nextFrontier[] = (int) $parent[$childColumn];
                        }
                    }
                }
            }
            $frontier = array_values(array_unique($nextFrontier));
        }

        return $slots;
    }

    public function placeReferredCustomer(
        int $customerId,
        int $sponsorCustomerId,
        int $parentCustomerId,
        string $position
    ): void {
        if (!$this->isInSubtree($sponsorCustomerId, $parentCustomerId)) {
            throw new RuntimeException('Choose an open position inside your own binary network.');
        }

        $this->placeCustomer(
            $customerId,
            $parentCustomerId,
            $position,
            $sponsorCustomerId,
            'Referral dashboard placement',
            $sponsorCustomerId
        );
    }

    public function placementAvailability(int $parentCustomerId): array
    {
        $parent = $this->ensureProfile($parentCustomerId);
        return [
            'left' => empty($parent['left_customer_id']),
            'right' => empty($parent['right_customer_id']),
            'parent' => $parent,
        ];
    }

    public function placeCustomer(
        int $customerId,
        int $parentCustomerId,
        string $position,
        ?int $adminId = null,
        string $reason = 'Initial placement',
        ?int $requiredSponsorId = null
    ): void {
        $position = strtolower($position);
        if (!in_array($position, ['left', 'right'], true)) {
            throw new RuntimeException('Placement position must be left or right.');
        }
        if ($customerId === $parentCustomerId) {
            throw new RuntimeException('A customer cannot be their own parent.');
        }

        $this->db->beginTransaction();
        try {
            $child = $this->ensureProfile($customerId);
            $parent = $this->ensureProfile($parentCustomerId);

            if ($requiredSponsorId !== null && (int) ($child['sponsor_customer_id'] ?? 0) !== $requiredSponsorId) {
                throw new RuntimeException('You can only place customers who registered with your referral code.');
            }
            if (!empty($child['parent_customer_id'])) {
                throw new RuntimeException('Customer already has a binary parent.');
            }
            if ($this->wouldCreateCycle($customerId, $parentCustomerId)) {
                throw new RuntimeException('Circular network relationships are prohibited.');
            }

            $slotColumn = $position === 'left' ? 'left_customer_id' : 'right_customer_id';
            if (!empty($parent[$slotColumn])) {
                throw new RuntimeException('Selected ' . $position . ' position is already occupied.');
            }

            $slotStmt = $this->db->prepare(
                "UPDATE binary_customers SET {$slotColumn} = ? WHERE customer_id = ? AND {$slotColumn} IS NULL"
            );
            $slotStmt->execute([$customerId, $parentCustomerId]);
            if ($slotStmt->rowCount() < 1) {
                throw new RuntimeException('Could not reserve placement position. It may have been taken.');
            }

            $this->db->prepare(
                'UPDATE binary_customers
                 SET parent_customer_id = ?, placement_position = ?, account_status = IF(account_status = \'pending\', \'active\', account_status)
                 WHERE customer_id = ?'
            )->execute([$parentCustomerId, $position, $customerId]);

            $this->db->prepare(
                'INSERT INTO binary_placement_audit
                 (customer_id, old_parent_customer_id, new_parent_customer_id, old_placement_position, new_placement_position, reason, changed_by)
                 VALUES (?,?,?,?,?,?,?)'
            )->execute([
                $customerId,
                null,
                $parentCustomerId,
                null,
                $position,
                $reason,
                $adminId ?? $parentCustomerId,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function isInSubtree(int $rootCustomerId, int $customerId): bool
    {
        $current = $customerId;
        $guard = 0;
        while ($current > 0 && $guard < 10000) {
            if ($current === $rootCustomerId) {
                return true;
            }
            $stmt = $this->db->prepare(
                'SELECT parent_customer_id FROM binary_customers WHERE customer_id = ? LIMIT 1'
            );
            $stmt->execute([$current]);
            $current = (int) ($stmt->fetchColumn() ?: 0);
            $guard++;
        }
        return false;
    }

    public function wouldCreateCycle(int $customerId, int $proposedParentId): bool
    {
        $current = $proposedParentId;
        $guard = 0;
        while ($current && $guard < 10000) {
            if ($current === $customerId) {
                return true;
            }
            $stmt = $this->db->prepare('SELECT parent_customer_id FROM binary_customers WHERE customer_id = ? LIMIT 1');
            $stmt->execute([$current]);
            $current = (int) ($stmt->fetchColumn() ?: 0);
            $guard++;
        }
        return false;
    }

    /** Tree for visualization (depth-limited). */
    public function getSubtree(int $customerId, int $maxDepth = 4): array
    {
        $node = $this->nodePayload($customerId);
        if (!$node) {
            return [];
        }
        $this->attachChildren($node, 1, $maxDepth);
        return $node;
    }

    private function attachChildren(array &$node, int $depth, int $maxDepth): void
    {
        if ($depth >= $maxDepth) {
            return;
        }
        foreach (['left', 'right'] as $side) {
            $childId = (int) ($node[$side . '_customer_id'] ?? 0);
            if ($childId > 0) {
                $child = $this->nodePayload($childId);
                if ($child) {
                    $this->attachChildren($child, $depth + 1, $maxDepth);
                    $node[$side . '_child'] = $child;
                }
            }
        }
    }

    private function nodePayload(int $customerId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT bc.customer_id, bc.parent_customer_id, bc.placement_position,
                    bc.left_customer_id, bc.right_customer_id, bc.referral_code, bc.account_status,
                    bc.created_at, u.full_name,
                    COALESCE(bvb.left_carry_forward,0) AS left_carry_forward,
                    COALESCE(bvb.right_carry_forward,0) AS right_carry_forward,
                    COALESCE(bvb.left_total_volume,0) AS left_total_volume,
                    COALESCE(bvb.right_total_volume,0) AS right_total_volume
             FROM binary_customers bc
             INNER JOIN users u ON u.id = bc.customer_id
             LEFT JOIN binary_volume_balances bvb ON bvb.customer_id = bc.customer_id
             WHERE bc.customer_id = ? LIMIT 1'
        );
        $stmt->execute([$customerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array> */
    public function listCustomers(?string $search = null, int $limit = 100): array
    {
        $sql = 'SELECT bc.*, u.full_name, u.email, u.mobile,
                       pu.full_name AS parent_name
                FROM binary_customers bc
                INNER JOIN users u ON u.id = bc.customer_id
                LEFT JOIN users pu ON pu.id = bc.parent_customer_id
                WHERE 1=1';
        $params = [];
        if ($search) {
            $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.mobile LIKE ? OR bc.referral_code LIKE ? OR CAST(bc.customer_id AS CHAR) = ?)';
            $like = '%' . $search . '%';
            $params = [$like, $like, $like, $like, $search];
        }
        $sql .= ' ORDER BY bc.created_at DESC LIMIT ' . (int) $limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countNetwork(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM binary_customers')->fetchColumn();
    }

    private function generateReferralCode(int $customerId): string
    {
        return 'BH' . strtoupper(base_convert((string) ($customerId + 100000), 10, 36)) . strtoupper(bin2hex(random_bytes(2)));
    }
}
