<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Services/OrderMarginCommissionService.php';

$checks = [
    \App\Services\OrderMarginCommissionService::commissionableAmount(1000, 700, 1) === 300.0,
    \App\Services\OrderMarginCommissionService::commissionableAmount(950, 700, 1) === 250.0,
    \App\Services\OrderMarginCommissionService::commissionableAmount(600, 700, 1) === 0.0,
    array_column(\App\Services\OrderMarginCommissionService::allocateBinaryPool(180, 60, [50, 30, 20], 3), 'amount')
        === [90.0, 54.0, 36.0],
    array_column(\App\Services\OrderMarginCommissionService::allocateBinaryPool(180, 60, [50, 30, 20], 2), 'amount')
        === [112.5, 67.5],
    array_column(\App\Services\OrderMarginCommissionService::allocateBinaryPool(180, 60, [50, 30, 20], 1), 'amount')
        === [180.0],
];

if (in_array(false, $checks, true)) {
    throw new RuntimeException('An order margin commission calculation check failed.');
}

echo "Order margin commission math checks passed.\n";
