<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Models/Product.php';

$existing = [
    'category_id' => 1,
    'product_type_id' => 1,
    'product_category_id' => 1,
    'sku' => 'SKU-1',
    'name' => 'Product',
    'short_description' => 'Short',
    'description' => 'Details',
    'brand' => 'Brand',
    'regular_price' => '100.00',
    'selling_price' => '90.00',
    'discount_price' => null,
    'wholesale_price' => '70.00',
    'is_in_stock' => 1,
];

$priceOnly = $existing;
$priceOnly['selling_price'] = 95;
$otherEdit = $priceOnly;
$otherEdit['name'] = 'Renamed Product';
$stockOnly = $existing;
$stockOnly['is_in_stock'] = false;

$checks = [
    \App\Models\Product::requiresPriceOnlyApproval($existing, $priceOnly),
    !\App\Models\Product::requiresPriceOnlyApproval($existing, $otherEdit),
    !\App\Models\Product::requiresPriceOnlyApproval($existing, $stockOnly),
    !\App\Models\Product::requiresPriceOnlyApproval($existing, $existing),
];

if (in_array(false, $checks, true)) {
    throw new RuntimeException('A product price approval check failed.');
}

echo "Product price approval checks passed.\n";
