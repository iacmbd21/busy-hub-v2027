<?php
namespace App\Models;
use App\Core\Database;
class Vendor {
    public function findByUser(int $userId): ?array {
        $s=Database::pdo()->prepare('SELECT * FROM vendors WHERE user_id=? LIMIT 1');$s->execute([$userId]);return $s->fetch() ?: null;
    }
    public function create(int $userId,string $code,string $businessName): int {
        $s=Database::pdo()->prepare("INSERT INTO vendors(user_id,vendor_code,business_name,verification_status,status) VALUES(?,?,?,'pending','pending')");
        $s->execute([$userId,$code,$businessName]);$id=(int)Database::pdo()->lastInsertId();
        $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$businessName),'-')).'-'.$id;
        $st=Database::pdo()->prepare("INSERT INTO vendor_stores(vendor_id,store_name,store_slug,store_status) VALUES(?,?,?,'pending')");
        $st->execute([$id,$businessName,$slug]);
        $w=Database::pdo()->prepare('INSERT INTO vendor_wallets(vendor_id) VALUES(?)');$w->execute([$id]);
        return $id;
    }
    public function all(): array {
        return Database::pdo()->query('SELECT v.*,u.full_name,u.email,u.mobile FROM vendors v JOIN users u ON u.id=v.user_id ORDER BY v.created_at DESC LIMIT 300')->fetchAll();
    }
    public function count(string $status): int {
        $s=Database::pdo()->prepare('SELECT COUNT(*) FROM vendors WHERE status=?');$s->execute([$status]);return (int)$s->fetchColumn();
    }
    public function verify(int $id,int $admin,string $status): void {
        $verification=$status==='active'?'verified':'rejected';
        $s=Database::pdo()->prepare('UPDATE vendors SET status=?,verification_status=?,verified_by=?,verified_at=NOW() WHERE id=?');
        $s->execute([$status,$verification,$admin,$id]);
        $pdo=Database::pdo();
        $userStatus = $status === 'active' ? 'active' : 'inactive';
        $pdo->prepare('UPDATE users SET status=? WHERE id=(SELECT user_id FROM vendors WHERE id=?)')->execute([$userStatus,$id]);
        $pdo->prepare('UPDATE vendor_stores SET store_status=?,approved_by=?,approved_at=NOW() WHERE vendor_id=?')->execute([$status,$admin,$id]);
    }
}
