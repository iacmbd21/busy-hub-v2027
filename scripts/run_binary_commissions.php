<?php
/**
 * CLI / cron runner for binary + personal commission processing.
 * Usage: php scripts/run_binary_commissions.php
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/bootstrap.php';
require BASE_PATH . '/app/Core/helpers.php';

use App\Services\BinaryCommissionService;
use App\Services\BinaryVolumeService;
use App\Services\PersonalCommissionService;

echo '[' . date('c') . "] Binary commission run started\n";

try {
    $synced = (new BinaryVolumeService())->syncEligibleOrders(90);
    echo "Eligible sales volume sync touched {$synced} orders with new volume rows.\n";

    $personal = (new PersonalCommissionService())->calculatePendingOrders(90);
    echo "Personal commissions created: {$personal}\n";

    $binary = (new BinaryCommissionService())->calculateAll();
    echo 'Binary calculations processed: ' . count($binary) . "\n";
    echo "Done.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
