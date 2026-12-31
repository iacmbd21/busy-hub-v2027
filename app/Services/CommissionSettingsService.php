<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class CommissionSettingsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT setting_value FROM binary_commission_settings
             WHERE setting_key = ?
               AND effective_from <= NOW()
               AND (effective_to IS NULL OR effective_to > NOW())
             ORDER BY version DESC LIMIT 1'
        );
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : (string) $value;
    }

    public function getFloat(string $key, float $default = 0.0): float
    {
        return (float) ($this->get($key, (string) $default) ?? $default);
    }

    public function getInt(string $key, int $default = 0): int
    {
        return (int) ($this->get($key, (string) $default) ?? $default);
    }

    public function getBool(string $key, bool $default = false): bool
    {
        $v = $this->get($key, $default ? '1' : '0');
        return in_array(strtolower((string) $v), ['1', 'true', 'yes', 'on'], true);
    }

    /** @return array<string,string> */
    public function allActive(): array
    {
        $rows = $this->db->query(
            'SELECT s.setting_key, s.setting_value, s.version
             FROM binary_commission_settings s
             INNER JOIN (
               SELECT setting_key, MAX(version) AS max_version
               FROM binary_commission_settings
               WHERE effective_from <= NOW()
                 AND (effective_to IS NULL OR effective_to > NOW())
               GROUP BY setting_key
             ) latest ON latest.setting_key = s.setting_key AND latest.max_version = s.version'
        )->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }
        return $out;
    }

    public function currentVersion(string $key): int
    {
        $stmt = $this->db->prepare(
            'SELECT version FROM binary_commission_settings WHERE setting_key = ? ORDER BY version DESC LIMIT 1'
        );
        $stmt->execute([$key]);
        return (int) ($stmt->fetchColumn() ?: 1);
    }

    public function update(string $key, string $value, int $adminId): void
    {
        $version = $this->currentVersion($key) + 1;
        $this->db->prepare(
            'UPDATE binary_commission_settings SET effective_to = NOW()
             WHERE setting_key = ? AND effective_to IS NULL'
        )->execute([$key]);
        $this->db->prepare(
            'INSERT INTO binary_commission_settings (setting_key, setting_value, version, effective_from, updated_by)
             VALUES (?,?,?,NOW(),?)'
        )->execute([$key, $value, $version, $adminId]);
    }
}
