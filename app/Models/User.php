<?php
namespace App\Models;

use App\Core\Database;

class User
{
    public function find(int $id): ?array {
        $s = Database::pdo()->prepare('SELECT id,user_type,full_name,email,mobile,status,created_at FROM users WHERE id=? AND deleted_at IS NULL LIMIT 1');
        $s->execute([$id]); return $s->fetch() ?: null;
    }
    public function findByIdentifier(string $identifier): ?array {
        $s = Database::pdo()->prepare('SELECT * FROM users WHERE (email=? OR mobile=?) AND deleted_at IS NULL LIMIT 1');
        $s->execute([$identifier,$identifier]); return $s->fetch() ?: null;
    }
    public function create(array $d): int {
        $s = Database::pdo()->prepare('INSERT INTO users (user_type,full_name,email,mobile,password_hash,status) VALUES (?,?,?,?,?,?)');
        $s->execute([$d['user_type'],$d['full_name'],$d['email'] ?: null,$d['mobile'] ?: null,password_hash($d['password'], PASSWORD_DEFAULT),$d['status']]);
        return (int) Database::pdo()->lastInsertId();
    }
    public function countByType(string $type): int {
        $s=Database::pdo()->prepare('SELECT COUNT(*) FROM users WHERE user_type=? AND deleted_at IS NULL'); $s->execute([$type]); return (int)$s->fetchColumn();
    }
}
