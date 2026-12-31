<?php
namespace App\Services;

use App\Core\Database;
use App\Models\Product;
use PDO;
use RuntimeException;

class CustomerProductStoreService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function ensureStore(int $customerId): array
    {
        $query = $this->db->prepare('SELECT * FROM customer_product_stores WHERE customer_id=? LIMIT 1');
        $query->execute([$customerId]);
        $store = $query->fetch();
        if ($store) {
            return $store;
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = strtoupper(bin2hex(random_bytes(6)));
            try {
                $this->db->prepare('INSERT INTO customer_product_stores (customer_id,store_code) VALUES (?,?)')
                    ->execute([$customerId, $code]);
                return ['id' => (int) $this->db->lastInsertId(), 'customer_id' => $customerId, 'store_code' => $code];
            } catch (\PDOException $error) {
                $query->execute([$customerId]);
                $store = $query->fetch();
                if ($store) {
                    return $store;
                }
                if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
                    throw $error;
                }
            }
        }

        throw new RuntimeException('Could not create your product-store link. Please try again.');
    }

    public function selectedProductIds(int $storeId): array
    {
        $query = $this->db->prepare(
            "SELECT si.product_id FROM customer_product_store_items si
             JOIN products p ON p.id=si.product_id
             LEFT JOIN product_stock ps ON ps.product_id=p.id
             WHERE si.store_id=? AND p.status IN ('approved','active') AND p.deleted_at IS NULL
               AND COALESCE(ps.is_in_stock,1)=1
               AND " . Product::giftPackageAvailableCondition() . "
             ORDER BY si.product_id"
        );
        $query->execute([$storeId]);
        return array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
    }

    public function catalog(string $search = '', ?int $categoryId = null): array
    {
        return (new Product())->browse($search, $categoryId, 300);
    }

    public function saveProducts(int $customerId, array $productIds): void
    {
        $productIds = array_values(array_unique(array_filter(
            array_map('intval', $productIds),
            static fn(int $id): bool => $id > 0
        )));
        if (count($productIds) > 100) {
            throw new RuntimeException('Choose no more than 100 products for your store.');
        }

        $store = $this->ensureStore($customerId);
        $this->db->beginTransaction();
        try {
            if ($productIds) {
                $placeholders = implode(',', array_fill(0, count($productIds), '?'));
                $query = $this->db->prepare(
                    "SELECT p.id FROM products p
                     LEFT JOIN product_stock ps ON ps.product_id=p.id
                     WHERE p.id IN ({$placeholders}) AND p.status IN ('approved','active') AND p.deleted_at IS NULL
                       AND COALESCE(ps.is_in_stock,1)=1
                       AND " . Product::giftPackageAvailableCondition()
                );
                $query->execute($productIds);
                if (count($query->fetchAll(PDO::FETCH_COLUMN)) !== count($productIds)) {
                    throw new RuntimeException('One or more selected products are no longer available.');
                }
            }

            $this->db->prepare('DELETE FROM customer_product_store_items WHERE store_id=?')->execute([(int) $store['id']]);
            $insert = $this->db->prepare('INSERT INTO customer_product_store_items (store_id,product_id) VALUES (?,?)');
            foreach ($productIds as $productId) {
                $insert->execute([(int) $store['id'], $productId]);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function findByCode(string $code): ?array
    {
        $query = $this->db->prepare(
            'SELECT s.*,u.full_name FROM customer_product_stores s
             JOIN users u ON u.id=s.customer_id
             WHERE s.store_code=? AND u.user_type=\'customer\' AND u.status=\'active\' LIMIT 1'
        );
        $query->execute([strtoupper(trim($code))]);
        return $query->fetch() ?: null;
    }

    public function products(int $storeId): array
    {
        $query = $this->db->prepare(
            "SELECT p.id,p.name,p.short_description,pp.selling_price,pp.regular_price,pp.discount_price,
                    c.name AS category_name,v.business_name,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id
                     ORDER BY pi.is_primary DESC,pi.sort_order,pi.id LIMIT 1) AS image_path
             FROM customer_product_store_items si
             JOIN products p ON p.id=si.product_id
             JOIN (SELECT product_id,MAX(id) AS id FROM product_prices GROUP BY product_id) latest ON latest.product_id=p.id
             JOIN product_prices pp ON pp.id=latest.id
             JOIN categories c ON c.id=p.category_id
             JOIN vendors v ON v.id=p.vendor_id
             LEFT JOIN product_stock ps ON ps.product_id=p.id
             WHERE si.store_id=? AND p.status IN ('approved','active') AND p.deleted_at IS NULL
               AND COALESCE(ps.is_in_stock,1)=1
               AND " . Product::giftPackageAvailableCondition() . "
             ORDER BY si.id DESC"
        );
        $query->execute([$storeId]);
        return $query->fetchAll();
    }

    public function contains(string $code, int $productId): bool
    {
        $query = $this->db->prepare(
            "SELECT 1 FROM customer_product_store_items si
             JOIN customer_product_stores s ON s.id=si.store_id
             JOIN products p ON p.id=si.product_id
             LEFT JOIN product_stock ps ON ps.product_id=p.id
             WHERE s.store_code=? AND p.id=? AND p.status IN ('approved','active') AND p.deleted_at IS NULL
               AND COALESCE(ps.is_in_stock,1)=1
               AND " . Product::giftPackageAvailableCondition() . " LIMIT 1"
        );
        $query->execute([strtoupper(trim($code)), $productId]);
        return (bool) $query->fetchColumn();
    }
}
