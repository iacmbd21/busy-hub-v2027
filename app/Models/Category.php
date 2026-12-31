<?php
namespace App\Models;
use App\Core\Database;
class Category {
    public function active(): array { return Database::pdo()->query('SELECT * FROM categories WHERE status=1 ORDER BY sort_order,name')->fetchAll(); }
    public function all(): array { return Database::pdo()->query('SELECT c.*,p.name AS parent_name FROM categories c LEFT JOIN categories p ON p.id=c.parent_id ORDER BY c.sort_order,c.name')->fetchAll(); }
    public function create(string $name,?int $parent): void {
        $slug=strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$name),'-'));
        $s=Database::pdo()->prepare('INSERT INTO categories(parent_id,name,slug) VALUES(?,?,?)');$s->execute([$parent,$name,$slug]);
    }
}
