<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/bootstrap.php';
require BASE_PATH . '/app/Core/helpers.php';

use App\Core\Database;
use App\Services\BinaryNetworkService;
use App\Services\CommissionReportService;

$network = new BinaryNetworkService();
$ids = Database::pdo()->query(
    "SELECT id FROM users WHERE user_type='customer' AND deleted_at IS NULL"
)->fetchAll(PDO::FETCH_COLUMN);

foreach ($ids as $id) {
    $network->ensureProfile((int) $id);
}

echo 'Binary profiles ensured for ' . count($ids) . " customers\n";
print_r((new CommissionReportService())->adminSummary());
