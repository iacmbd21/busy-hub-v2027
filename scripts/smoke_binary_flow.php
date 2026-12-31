<?php
/**
 * Smoke test for binary matching, claim, wallet and withdrawal.
 * Safe to re-run: uses dedicated demo customers with emails @binary-smoke.test
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/bootstrap.php';
require BASE_PATH . '/app/Core/helpers.php';

use App\Core\Database;
use App\Models\User;
use App\Services\BinaryCommissionService;
use App\Services\BinaryNetworkService;
use App\Services\BinaryVolumeService;
use App\Services\CommissionClaimService;
use App\Services\CustomerWalletService;
use App\Services\WithdrawalService;

$pdo = Database::pdo();
$userModel = new User();
$network = new BinaryNetworkService();
$volume = new BinaryVolumeService();

function ensureDemoUser(User $users, string $email, string $name): int
{
    $existing = Database::pdo()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $existing->execute([$email]);
    $id = $existing->fetchColumn();
    if ($id) {
        return (int) $id;
    }
    return $users->create([
        'user_type' => 'customer',
        'full_name' => $name,
        'email' => $email,
        'mobile' => null,
        'password' => 'HubDemo!smoke123',
        'status' => 'active',
    ]);
}

$root = ensureDemoUser($userModel, 'root.binary-smoke.test@busy-hub.test', 'Smoke Root');
$left = ensureDemoUser($userModel, 'left.binary-smoke.test@busy-hub.test', 'Smoke Left');
$right = ensureDemoUser($userModel, 'right.binary-smoke.test@busy-hub.test', 'Smoke Right');

foreach ([$root, $left, $right] as $cid) {
    $network->ensureProfile($cid, 'active');
}

try {
    if (empty($network->getByCustomerId($left)['parent_customer_id'])) {
        $network->placeCustomer($left, $root, 'left', $root, 'Smoke placement');
    }
    if (empty($network->getByCustomerId($right)['parent_customer_id'])) {
        $network->placeCustomer($right, $root, 'right', $root, 'Smoke placement');
    }
} catch (Throwable $e) {
    echo 'Placement note: ' . $e->getMessage() . PHP_EOL;
}

// Create disposable paid orders for left/right if none exist for smoke markers
function ensureSmokeOrder(int $customerId, float $amount, string $suffix): int
{
    $pdo = Database::pdo();
    $marker = 'SMOKE-' . $customerId . '-' . $suffix;
    $find = $pdo->prepare('SELECT id FROM orders WHERE order_number = ? LIMIT 1');
    $find->execute([$marker]);
    $id = $find->fetchColumn();
    if ($id) {
        return (int) $id;
    }
    // Need a vendor and product? orders table only needs customer_id.
    $pdo->prepare(
        'INSERT INTO orders (order_number, customer_id, subtotal, total_amount, tax_amount, shipping_amount, payment_status, order_status)
         VALUES (?,?,?,?,0,0,\'paid\',\'confirmed\')'
    )->execute([$marker, $customerId, $amount, $amount]);
    return (int) $pdo->lastInsertId();
}

$orderL = ensureSmokeOrder($left, 150000, 'L1');
$orderR = ensureSmokeOrder($right, 120000, 'R1');

$volume->recordEligibleOrder($orderL);
$volume->recordEligibleOrder($orderR);

$calc = (new BinaryCommissionService())->calculateForCustomer($root);
if (!$calc) {
    fwrite(STDERR, "Binary calculation returned null\n");
    exit(1);
}

echo "Round 1 matched={$calc['matched_volume']} commission={$calc['commission_amount']} left_cf={$calc['left_remaining_balance']} right_cf={$calc['right_remaining_balance']}\n";
if ((float) $calc['matched_volume'] != 120000.0 || (float) $calc['commission_amount'] != 6000.0) {
    fwrite(STDERR, "Round 1 assertion failed\n");
    exit(1);
}

$claim = (new CommissionClaimService())->claim($root, 'binary', (int) $calc['id']);
echo "Claimed {$claim['amount']} ref {$claim['reference']}\n";

$wallet = (new CustomerWalletService())->get($root);
echo "Wallet available={$wallet['available_balance']}\n";

$wd = (new WithdrawalService())->request($root, 500, 'bkash', '01700000000');
echo "Withdrawal {$wd['withdrawal_reference']} status={$wd['withdrawal_status']} reserved={$wd['reserved_amount']}\n";

$wallet2 = (new CustomerWalletService())->get($root);
echo "After reserve available={$wallet2['available_balance']} reserved={$wallet2['reserved_balance']}\n";

echo "SMOKE OK\n";
