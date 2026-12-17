<?php
/**
 * AROVA — Comprehensive Verification Suite for Audit Report Fixes & New Workflows
 * Exercises Auth (Serial/Phone/Email), CSRF, Image Validation, Fabric Unified Flow,
 * Tailor Execution Gate, Fabric Rejection & Replacement Preservation, and Cleanup.
 */

define('AROVA_ACCESS', true);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/fabric-status-helpers.php';
require_once __DIR__ . '/../includes/tailor-helpers.php';
require_once __DIR__ . '/../includes/customer-helpers.php';
require_once __DIR__ . '/../app/Services/SequenceService.php';
require_once __DIR__ . '/../app/Services/GeminiService.php';

$db = getDBConnection();
$passed = 0;
$failed = 0;

function assertTrue(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

echo "=== AROVA Audit Verification Tests ===\n";

// 1. Verify unified DB name & settings
assertTrue($db->query("SELECT DATABASE()")->fetchColumn() === 'arova_db', 'Connected database name is lowercase arova_db');
$tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
assertTrue(in_array('customer_settings', $tables, true), 'customer_settings table exists');
assertTrue(in_array('tailor_settings', $tables, true), 'tailor_settings table exists');
assertTrue(in_array('fabric_shop_settings', $tables, true), 'fabric_shop_settings table exists');

// 2. Verify all demo accounts exist & Password@123 works & Email lookup works
$accounts = [
    ['1001', 'admin', 'admin@avora.ye', '774718164', 'active'],
    ['1002', 'employee', 'employee@avora.ye', '771002002', 'active'],
    ['2001', 'customer', 'sara@avora.ye', '777111222', 'active'],
    ['3001', 'tailor', 'halawa@avora.ye', '770112201', 'active'],
    ['4001', 'fabric_shop', 'silk.palace@avora.ye', '771122331', 'active'],
    ['2999', 'customer', 'suspended@avora.ye', '772999999', 'suspended'],
];
foreach ($accounts as [$uname, $role, $email, $phone, $expectedStatus]) {
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR phone_number = ? OR LOWER(email) = LOWER(?) LIMIT 1");
    $stmt->execute([$email, $email, $email]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    assertTrue($u && $u['username'] === $uname && $u['role'] === $role && $u['status'] === $expectedStatus, "Email lookup resolves user {$uname} ({$role})");
    assertTrue($u && password_verify('Password@123', $u['password_hash']), "Unified password Password@123 verifies for {$uname}");
}

// 3. CSRF Token generation & validation
$tok = generateCsrfToken();
assertTrue(!empty($tok) && validateCsrfToken($tok), 'Valid CSRF token passes verification');
assertTrue(!validateCsrfToken('invalid_token_xyz'), 'Invalid CSRF token is rejected');

// 4. Secure Image Validation (disguised malicious file vs real PNG)
$tmpFake = tempnam(sys_get_temp_dir(), 'fake') . '.jpg';
file_put_contents($tmpFake, "<?php echo 'hack'; ?>");
$fakeRes = uploadValidatedImage([
    'name' => 'shell.jpg',
    'type' => 'image/jpeg',
    'tmp_name' => $tmpFake,
    'error' => UPLOAD_ERR_OK,
    'size' => filesize($tmpFake),
], 'orders', 'test', 5, false);
@unlink($tmpFake);
assertTrue($fakeRes['success'] === false, 'Disguised PHP file with .jpg extension is blocked by finfo_file/getimagesize');

$tmpPng = tempnam(sys_get_temp_dir(), 'real') . '.png';
// 1x1 transparent PNG binary
file_put_contents($tmpPng, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
$pngRes = uploadValidatedImage([
    'name' => 'pixel.png',
    'type' => 'image/png',
    'tmp_name' => $tmpPng,
    'error' => UPLOAD_ERR_OK,
    'size' => filesize($tmpPng),
], 'orders', 'test_ok', 5, false);
@unlink($tmpPng);
assertTrue($pngRes['success'] === true && str_ends_with($pngRes['filename'], '.png'), 'Genuine 1x1 PNG image passes MIME & getimagesize verification');
if ($pngRes['success']) {
    @unlink(__DIR__ . '/../' . $pngRes['relative_path']);
}

// 5. GeminiService Rate Limit & SSL Verification Code Audit
$geminiSrc = file_get_contents(__DIR__ . '/../app/Services/GeminiService.php');
assertTrue(strpos($geminiSrc, 'CURLOPT_SSL_VERIFYPEER => true') !== false, 'GeminiService enforces CURLOPT_SSL_VERIFYPEER => true');
$rl1 = GeminiService::checkRateLimit();
assertTrue($rl1['allowed'] === true, 'GeminiService rate limiter allows initial request');

// 6. Tailor Delete Order Removal & XSS Fix & Missing Pages Existence
$tailorOrdersSrc = file_get_contents(__DIR__ . '/../modules/tailor/orders.php');
$tailorDashSrc = file_get_contents(__DIR__ . '/../modules/tailor/dashboard.php');
assertTrue(strpos($tailorOrdersSrc, 'delete_order') === false, 'Tailor orders.php no longer has delete_order button or handler');
assertTrue(strpos($tailorDashSrc, 'delete_order') === false, 'Tailor dashboard.php no longer has delete_order button or handler');

$loginSrc = file_get_contents(__DIR__ . '/../auth/login.php');
assertTrue(strpos($loginSrc, '<?= escapeHtml($error) ?>') !== false, 'auth/login.php sanitizes $error with escapeHtml()');
assertTrue(file_exists(__DIR__ . '/../auth/forgot-password.php'), 'auth/forgot-password.php exists');
assertTrue(file_exists(__DIR__ . '/../terms.php'), 'terms.php exists');
assertTrue(file_exists(__DIR__ . '/../privacy.php'), 'privacy.php exists');

// 7. Full End-to-End Fabric Lifecycle, Execution Gate, Rejection & Replacement Preservation Test
$db->beginTransaction();
try {
    $custRow = $db->query("SELECT c.id, c.user_id FROM customers c JOIN users u ON c.user_id = u.id WHERE u.username = '2001' LIMIT 1")->fetch();
    $tailorRow = $db->query("SELECT t.id, t.user_id FROM tailors t JOIN users u ON t.user_id = u.id WHERE u.username = '3001' LIMIT 1")->fetch();
    $f1 = $db->query("SELECT id, shop_id, price_per_meter FROM fabrics LIMIT 1")->fetch();
    $f2 = $db->query("SELECT id, shop_id, price_per_meter FROM fabrics ORDER BY id DESC LIMIT 1")->fetch();

    assertTrue((bool)$custRow && (bool)$tailorRow && (bool)$f1 && (bool)$f2, 'Seeded test actors & fabrics loaded');

    $ordNum = 'ORD-TEST-' . time();
    $db->prepare("INSERT INTO orders (order_number, customer_id, tailor_id, design_source, item_type, fabric_source, status, execution_stage, tailoring_price) VALUES (?, ?, ?, 'custom_upload', 'فستان سهرة', 'shop_purchase', 'awaiting_fabric', 'none', 15000)")
       ->execute([$ordNum, $custRow['id'], $tailorRow['id']]);
    $testOrderId = (int)$db->lastInsertId();

    // Customer selects Fabric 1
    $db->prepare("INSERT INTO order_fabrics (order_id, fabric_id, shop_id, meters_ordered, unit_price, total_price, status, is_active) VALUES (?, ?, ?, 3.5, ?, ?, 'awaiting_shop_review', 1)")
       ->execute([$testOrderId, $f1['id'], $f1['shop_id'], $f1['price_per_meter'], $f1['price_per_meter'] * 3.5]);
    $of1Id = (int)$db->lastInsertId();
    assertTrue(logFabricOrderStatusChange($db, $of1Id, null, 'awaiting_shop_review', 'Initial choice', (int)$custRow['user_id']), 'fabric_order_status_history accepts old_status/new_status/created_at');

    // Add a prior deposit payment to verify preservation on replacement
    $db->prepare("INSERT INTO payments (order_id, payment_for, payer_user_id, receiver_user_id, amount, payment_method_note, status, recorded_by_user_id, recorded_at) VALUES (?, 'tailoring', ?, ?, 5000, 'عربون اختبار', 'paid', ?, NOW())")
       ->execute([$testOrderId, $custRow['user_id'], $tailorRow['user_id'], $tailorRow['user_id']]);

    // Check Execution Gate BEFORE tailor confirms fabric receipt
    $orderRow = $db->query("SELECT * FROM orders WHERE id = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    $gateBefore = canTailorStartExecution($db, $orderRow);
    assertTrue($gateBefore['allowed'] === false, 'Execution gate blocks tailor before fabric receipt confirmation');

    // Shop marks preparing -> sent_to_tailor
    $db->prepare("UPDATE order_fabrics SET status = 'sent_to_tailor' WHERE id = ?")->execute([$of1Id]);
    $orderRow = $db->query("SELECT * FROM orders WHERE id = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    $gateSent = canTailorStartExecution($db, $orderRow);
    assertTrue($gateSent['allowed'] === false && $orderRow['status'] === 'awaiting_fabric', 'Sending fabric from shop does NOT unlock execution until tailor confirms');

    // Tailor REJECTS Fabric 1 with reason
    $db->prepare("UPDATE order_fabrics SET status = 'rejected_by_tailor', is_active = 0, rejection_reason = 'الخامة غير مناسبة للتصميم', rejected_by = ?, rejected_at = NOW() WHERE id = ?")
       ->execute([$tailorRow['user_id'], $of1Id]);
    logFabricOrderStatusChange($db, $of1Id, 'sent_to_tailor', 'rejected_by_tailor', 'الخامة غير مناسبة للتصميم', (int)$tailorRow['user_id']);

    // Customer chooses Replacement Fabric 2 WITHOUT deleting old record or payments
    $db->prepare("INSERT INTO order_fabrics (order_id, fabric_id, shop_id, meters_ordered, unit_price, total_price, status, is_active, previous_order_fabric_id) VALUES (?, ?, ?, 4.0, ?, ?, 'awaiting_shop_review', 1, ?)")
       ->execute([$testOrderId, $f2['id'], $f2['shop_id'], $f2['price_per_meter'], $f2['price_per_meter'] * 4.0, $of1Id]);
    $of2Id = (int)$db->lastInsertId();

    $allOrderFabrics = getOrderFabricsWithHistory($db, $testOrderId);
    $activeFabric = getActiveOrderFabric($db, $testOrderId);
    $paymentsCount = (int)$db->query("SELECT COUNT(*) FROM payments WHERE order_id = {$testOrderId}")->fetchColumn();
    assertTrue(count($allOrderFabrics) === 2, 'Old rejected fabric and new replacement fabric are both preserved in DB');
    assertTrue($activeFabric && (int)$activeFabric['id'] === $of2Id && (int)$activeFabric['previous_order_fabric_id'] === $of1Id, 'Active fabric points to replacement and links previous_order_fabric_id');
    assertTrue($paymentsCount === 1, 'Previous payments remain intact after fabric replacement');

    // Replacement sent & confirmed by tailor
    $db->prepare("UPDATE order_fabrics SET status = 'received_by_tailor' WHERE id = ?")->execute([$of2Id]);
    $db->prepare("UPDATE orders SET status = 'ready_to_start', execution_stage = 'cutting' WHERE id = ?")->execute([$testOrderId]);
    $orderRow = $db->query("SELECT * FROM orders WHERE id = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    $gateConfirmed = canTailorStartExecution($db, $orderRow);
    assertTrue($gateConfirmed['allowed'] === true, 'Execution gate unlocks ONLY after tailor confirms replacement fabric receipt');

    // Financial summary includes tailoring_price + active fabric cost minus customer deposit
    $finSumBefore = getTailorFinancialSummary($db, (int)$tailorRow['id']);
    assertTrue($finSumBefore['unpaid_shop_count'] >= 1, 'Tailor financial summary detects unpaid shop fabric');
    assertTrue($finSumBefore['total_customer_billed'] >= (15000 + ($f2['price_per_meter'] * 4.0)), 'Tailor financial summary includes tailoring + fabric in total customer billed');

    // Interactive Stepper Helper Transitions (Shop -> sent_to_tailor, Tailor -> sewing)
    $shopRowInfo = $db->query("SELECT id, shop_name, user_id FROM fabric_shops WHERE id = " . (int)$f2['shop_id'])->fetch(PDO::FETCH_ASSOC);
    $of2Full = $db->query("SELECT ofb.*, o.order_number FROM order_fabrics ofb JOIN orders o ON ofb.order_id = o.id WHERE ofb.id = {$of2Id}")->fetch(PDO::FETCH_ASSOC);
    $shopStepperRes = updateShopFabricOrderStatus($db, $of2Id, $of2Full, (int)$shopRowInfo['id'], (string)$shopRowInfo['shop_name'], (int)$shopRowInfo['user_id'], 'preparing', 'نقر أيقونة التجهيز');
    assertTrue(!empty($shopStepperRes['success']) && $db->query("SELECT status FROM order_fabrics WHERE id = {$of2Id}")->fetchColumn() === 'preparing', 'updateShopFabricOrderStatus updates fabric status from stepper');

    $orderRow = $db->query("SELECT * FROM orders WHERE id = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    $tailorStepperRes = updateTailorOrderExecutionStage($db, $orderRow, (int)$tailorRow['id'], (int)$tailorRow['user_id'], 'sewing', 'نقر أيقونة الخياطة');
    assertTrue(!empty($tailorStepperRes['success']) && $db->query("SELECT execution_stage FROM orders WHERE id = {$testOrderId}")->fetchColumn() === 'sewing', 'updateTailorOrderExecutionStage updates execution_stage from stepper');

    $db->rollBack();
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo "[ERROR] Exception in lifecycle test: " . $e->getMessage() . "\n";
    $failed++;
}

// Standalone Settlement Test (verifies settleOrderFabricToShop transaction + payments ledger)
try {
    $custRow   = $db->query("SELECT id, user_id FROM customers LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $tailorRow = $db->query("SELECT id, user_id FROM tailors LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    $fabRow    = $db->query("SELECT id, shop_id, price_per_meter FROM fabrics LIMIT 1")->fetch(PDO::FETCH_ASSOC);

    if ($custRow && $tailorRow && $fabRow) {
        $ordNum = 'TEST-STL-' . random_int(10000, 99999);
        $db->prepare("INSERT INTO orders (order_number, customer_id, tailor_id, design_source, item_type, fabric_source, status, tailoring_price) VALUES (?, ?, ?, 'custom_upload', 'فستان اختبار تسديد', 'shop_purchase', 'completed', 20000)")
           ->execute([$ordNum, $custRow['id'], $tailorRow['id']]);
        $stlOrderId = (int)$db->lastInsertId();

        $fabTotal = (float)$fabRow['price_per_meter'] * 2.0;
        $db->prepare("INSERT INTO order_fabrics (order_id, fabric_id, shop_id, meters_ordered, unit_price, total_price, status, is_active, shop_settlement_status) VALUES (?, ?, ?, 2.0, ?, ?, 'received_by_tailor', 1, 'unpaid')")
           ->execute([$stlOrderId, $fabRow['id'], $fabRow['shop_id'], $fabRow['price_per_meter'], $fabTotal]);
        $stlOfId = (int)$db->lastInsertId();

        $shopUserId = (int)$db->query("SELECT user_id FROM fabric_shops WHERE id = " . (int)$fabRow['shop_id'])->fetchColumn();

        $settleRes = settleOrderFabricToShop($db, $stlOfId, (int)$tailorRow['id'], (int)$tailorRow['user_id'], 'اختبار سداد للمتجر');
        assertTrue(!empty($settleRes['success']) && (float)$settleRes['amount'] === $fabTotal, 'settleOrderFabricToShop succeeds and records exact fabric amount');

        $ofAfter = $db->query("SELECT shop_settlement_status, shop_payment_id FROM order_fabrics WHERE id = {$stlOfId}")->fetch(PDO::FETCH_ASSOC);
        assertTrue($ofAfter && $ofAfter['shop_settlement_status'] === 'paid' && !empty($ofAfter['shop_payment_id']), 'order_fabrics marked paid with shop_payment_id');

        $payAfter = $db->query("SELECT payment_for, payer_user_id, receiver_user_id, amount, status FROM payments WHERE id = " . (int)$ofAfter['shop_payment_id'])->fetch(PDO::FETCH_ASSOC);
        assertTrue($payAfter && $payAfter['payment_for'] === 'fabric' && (int)$payAfter['payer_user_id'] === (int)$tailorRow['user_id'] && (int)$payAfter['receiver_user_id'] === $shopUserId && $payAfter['status'] === 'paid', 'Payment ledger records Tailor -> Fabric Shop transfer cleanly');

        // Clean up standalone test rows
        $db->prepare("DELETE FROM notifications WHERE user_id = ? AND title = 'تم سداد قيمة القماش من الخياط' ORDER BY id DESC LIMIT 1")->execute([$shopUserId]);
        $db->prepare("DELETE FROM payments WHERE order_id = ?")->execute([$stlOrderId]);
        $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$stlOrderId]);
    }
} catch (Throwable $e) {
    echo "[ERROR] Exception in settlement test: " . $e->getMessage() . "\n";
    $failed++;
}

echo "\n=== Summary: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
