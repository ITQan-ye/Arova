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
ensureOrderFabricsSchema($db);
$ofCols = $db->query("SHOW COLUMNS FROM order_fabrics")->fetchAll(PDO::FETCH_COLUMN);
$ofReqCols = ['is_active', 'previous_order_fabric_id', 'rejection_reason', 'rejected_by', 'rejected_at', 'shop_settlement_status', 'shop_settled_at', 'shop_settlement_note', 'shop_payment_id'];
assertTrue(empty(array_diff($ofReqCols, $ofCols)), 'order_fabrics has all unified lifecycle & settlement columns');
$tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
assertTrue(in_array('customer_settings', $tables, true), 'customer_settings table exists');
assertTrue(in_array('tailor_settings', $tables, true), 'tailor_settings table exists');
assertTrue(in_array('fabric_shop_settings', $tables, true), 'fabric_shop_settings table exists');

// 2. Verify clean Admin-only DB & Email/Serial/Phone login lookup + Password@123
$usersCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
assertTrue($usersCount === 1, 'Clean DB contains Admin account only (no dummy users)');

$stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR phone_number = ? OR LOWER(email) = LOWER(?) LIMIT 1");
$stmt->execute(['admin@avora.ye', 'admin@avora.ye', 'admin@avora.ye']);
$adminRow = $stmt->fetch(PDO::FETCH_ASSOC);
assertTrue($adminRow && $adminRow['username'] === '1001' && $adminRow['role'] === 'admin' && $adminRow['status'] === 'active', 'Email lookup resolves Admin user 1001');
assertTrue($adminRow && password_verify('Password@123', $adminRow['password_hash']), 'Admin password Password@123 verifies for 1001');

// 2b. Verify Hero & Auth customizable image settings + wiring
$imgKeysCheck = ['hero_image', 'hero_slide2_image', 'hero_slide3_image', 'auth_login_image', 'auth_register_image'];
$savedImgKeys = $db->query("SELECT setting_key FROM system_settings WHERE setting_key IN ('hero_image','hero_slide2_image','hero_slide3_image','auth_login_image','auth_register_image')")->fetchAll(PDO::FETCH_COLUMN);
assertTrue(count($savedImgKeys) === 5, 'All 5 Hero & Auth customizable image settings exist in system_settings');
assertTrue(strpos(file_get_contents(__DIR__ . '/../auth/login.php'), "getSystemSetting('auth_login_image'") !== false, 'auth/login.php reads auth_login_image setting');
assertTrue(strpos(file_get_contents(__DIR__ . '/../auth/register.php'), "getSystemSetting('auth_register_image'") !== false, 'auth/register.php reads auth_register_image setting');
assertTrue(strpos(file_get_contents(__DIR__ . '/../index.php'), "getSystemSetting('hero_slide3_image'") !== false, 'index.php reads hero_slide3_image setting');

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

// 6b. Favicon (<link rel="icon") presence across all layout/auth heads & clean initial account sequences
$headFiles = [
    'includes/header.php',
    'includes/dashboard-layout-start.php',
    'modules/admin/includes/layout-start.php',
    'modules/customer/includes/layout-start.php',
    'modules/tailor/includes/layout-start.php',
    'modules/fabric-shop/includes/layout-start.php',
    'auth/login.php',
    'auth/register.php',
    'auth/forgot-password.php',
];
$allFaviconsOk = true;
foreach ($headFiles as $hf) {
    $src = file_get_contents(__DIR__ . '/../' . $hf);
    if (strpos($src, '<link rel="icon"') === false || strpos($src, 'logo.png') === false) {
        $allFaviconsOk = false;
    }
}
assertTrue($allFaviconsOk, 'All 9 head layouts/auth pages include project logo favicon');

$db->beginTransaction();
$seqCust = SequenceService::generateNextSerialNumber($db, ROLE_CUSTOMER);
$seqTailor = SequenceService::generateNextSerialNumber($db, ROLE_TAILOR);
$seqShop = SequenceService::generateNextSerialNumber($db, ROLE_FABRIC_SHOP);
$seqEmp = SequenceService::generateNextSerialNumber($db, ROLE_EMPLOYEE);
$db->rollBack();
assertTrue(
    $seqCust === '2001' && $seqTailor === '3001' && $seqShop === '4001' && $seqEmp === '1002',
    'Initial account sequences start from beginning (2001, 3001, 4001, 1002)'
);

// 7. Full End-to-End Fabric Lifecycle, Execution Gate, Rejection, Replacement, Stepper & Settlement Test
// Uses ephemeral test actors created and completely cleaned up in finally so clean DB stays Admin-only.
$tempUserIds = [];
$tempOrderId = 0;
$origSequences = $db->query("SELECT role_type, current_number FROM user_sequences")->fetchAll(PDO::FETCH_KEY_PAIR);

try {
    $hash = password_hash('Password@123', PASSWORD_BCRYPT);

    $db->prepare("INSERT INTO users (username, password_hash, role, full_name, phone_number, email, status) VALUES ('9901', ?, 'customer', 'عميلة اختبار مؤقتة', '779901001', 'tmpcust@test.local', 'active')")->execute([$hash]);
    $cUid = (int)$db->lastInsertId();
    $tempUserIds[] = $cUid;
    $db->prepare("INSERT INTO customers (user_id, city) VALUES (?, 'صنعاء')")->execute([$cUid]);
    $cId = (int)$db->lastInsertId();

    $db->prepare("INSERT INTO users (username, password_hash, role, full_name, phone_number, email, status) VALUES ('9902', ?, 'tailor', 'خياط اختبار مؤقت', '779902002', 'tmptailor@test.local', 'active')")->execute([$hash]);
    $tUid = (int)$db->lastInsertId();
    $tempUserIds[] = $tUid;
    $db->prepare("INSERT INTO tailors (user_id, shop_name, city, address, is_verified) VALUES (?, 'مشغل اختبار مؤقت', 'صنعاء', 'عنوان اختبار', 1)")->execute([$tUid]);
    $tId = (int)$db->lastInsertId();

    $db->prepare("INSERT INTO users (username, password_hash, role, full_name, phone_number, email, status) VALUES ('9903', ?, 'fabric_shop', 'متجر اختبار مؤقت', '779903003', 'tmpshop@test.local', 'active')")->execute([$hash]);
    $sUid = (int)$db->lastInsertId();
    $tempUserIds[] = $sUid;
    $db->prepare("INSERT INTO fabric_shops (user_id, shop_name, city, address, is_verified) VALUES (?, 'متجر اختبار مؤقت', 'صنعاء', 'عنوان اختبار', 1)")->execute([$sUid]);
    $sId = (int)$db->lastInsertId();

    $catId = (int)$db->query("SELECT id FROM fabric_categories LIMIT 1")->fetchColumn() ?: null;
    $db->prepare("INSERT INTO fabrics (shop_id, category_id, name, fabric_type, color, price_per_meter, available_meters, image_path, is_available) VALUES (?, ?, 'قماش اختبار 1', 'حرير', 'عاجي', 5000, 30, 'f1.png', 1)")->execute([$sId, $catId]);
    $f1Id = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO fabrics (shop_id, category_id, name, fabric_type, color, price_per_meter, available_meters, image_path, is_available) VALUES (?, ?, 'قماش اختبار 2', 'كريب', 'عنابي', 6000, 30, 'f2.png', 1)")->execute([$sId, $catId]);
    $f2Id = (int)$db->lastInsertId();

    $custRow = ['id' => $cId, 'user_id' => $cUid];
    $tailorRow = ['id' => $tId, 'user_id' => $tUid];
    $f1 = ['id' => $f1Id, 'shop_id' => $sId, 'price_per_meter' => 5000.0];
    $f2 = ['id' => $f2Id, 'shop_id' => $sId, 'price_per_meter' => 6000.0];

    assertTrue($cId > 0 && $tId > 0 && $f1Id > 0 && $f2Id > 0, 'Ephemeral test actors & fabrics prepared');

    $ordNum = 'ORD-TEST-' . time();
    $db->prepare("INSERT INTO orders (order_number, customer_id, tailor_id, design_source, item_type, fabric_source, status, execution_stage, tailoring_price) VALUES (?, ?, ?, 'custom_upload', 'فستان سهرة', 'shop_purchase', 'awaiting_fabric', 'none', 15000)")
       ->execute([$ordNum, $custRow['id'], $tailorRow['id']]);
    $testOrderId = (int)$db->lastInsertId();
    $tempOrderId = $testOrderId;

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
    $db->prepare("UPDATE order_fabrics SET status = 'rejected_by_tailor', is_active = 0, shop_settlement_status = 'not_required', rejection_reason = 'الخامة غير مناسبة للتصميم', rejected_by = ?, rejected_at = NOW() WHERE id = ?")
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

    // Interactive Stepper Helper Transitions (Shop -> preparing, Tailor -> sewing)
    $of2Full = $db->query("SELECT ofb.*, o.order_number FROM order_fabrics ofb JOIN orders o ON ofb.order_id = o.id WHERE ofb.id = {$of2Id}")->fetch(PDO::FETCH_ASSOC);
    $shopStepperRes = updateShopFabricOrderStatus($db, $of2Id, $of2Full, $sId, 'متجر اختبار مؤقت', $sUid, 'preparing', 'نقر أيقونة التجهيز');
    assertTrue(!empty($shopStepperRes['success']) && $db->query("SELECT status FROM order_fabrics WHERE id = {$of2Id}")->fetchColumn() === 'preparing', 'updateShopFabricOrderStatus updates fabric status from stepper');

    $orderRow = $db->query("SELECT * FROM orders WHERE id = {$testOrderId}")->fetch(PDO::FETCH_ASSOC);
    $tailorStepperRes = updateTailorOrderExecutionStage($db, $orderRow, (int)$tailorRow['id'], (int)$tailorRow['user_id'], 'sewing', 'نقر أيقونة الخياطة');
    assertTrue(!empty($tailorStepperRes['success']) && $db->query("SELECT execution_stage FROM orders WHERE id = {$testOrderId}")->fetchColumn() === 'sewing', 'updateTailorOrderExecutionStage updates execution_stage from stepper');

    // Tailor settles unpaid fabric to Fabric Shop via settleOrderFabricToShop
    $fabTotal = (float)$f2['price_per_meter'] * 4.0;
    $settleRes = settleOrderFabricToShop($db, $of2Id, (int)$tailorRow['id'], (int)$tailorRow['user_id'], 'اختبار سداد للمتجر');
    assertTrue(!empty($settleRes['success']) && (float)$settleRes['amount'] === $fabTotal, 'settleOrderFabricToShop succeeds and records exact fabric amount');

    $ofAfter = $db->query("SELECT shop_settlement_status, shop_payment_id FROM order_fabrics WHERE id = {$of2Id}")->fetch(PDO::FETCH_ASSOC);
    assertTrue($ofAfter && $ofAfter['shop_settlement_status'] === 'paid' && !empty($ofAfter['shop_payment_id']), 'order_fabrics marked paid with shop_payment_id');

    $payAfter = $db->query("SELECT payment_for, payer_user_id, receiver_user_id, amount, status FROM payments WHERE id = " . (int)$ofAfter['shop_payment_id'])->fetch(PDO::FETCH_ASSOC);
    assertTrue($payAfter && $payAfter['payment_for'] === 'fabric' && (int)$payAfter['payer_user_id'] === $tUid && (int)$payAfter['receiver_user_id'] === $sUid && $payAfter['status'] === 'paid', 'Payment ledger records Tailor -> Fabric Shop transfer cleanly');

} catch (Throwable $e) {
    echo "[ERROR] Exception in lifecycle/settlement test: " . $e->getMessage() . "\n";
    $failed++;
} finally {
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    if ($tempOrderId > 0) {
        $db->prepare("DELETE FROM payments WHERE order_id = ?")->execute([$tempOrderId]);
        $db->prepare("DELETE FROM order_status_history WHERE order_id = ?")->execute([$tempOrderId]);
        $db->prepare("DELETE FROM fabric_order_status_history WHERE order_fabric_id IN (SELECT id FROM order_fabrics WHERE order_id = ?)")->execute([$tempOrderId]);
        $db->prepare("DELETE FROM order_fabrics WHERE order_id = ?")->execute([$tempOrderId]);
        $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$tempOrderId]);
    }
    if (!empty($tempUserIds)) {
        $inList = implode(',', array_map('intval', $tempUserIds));
        $db->exec("DELETE FROM notifications WHERE user_id IN ({$inList})");
        $db->exec("DELETE FROM activity_logs WHERE user_id IN ({$inList})");
        $db->exec("DELETE FROM fabrics WHERE shop_id IN (SELECT id FROM fabric_shops WHERE user_id IN ({$inList}))");
        $db->exec("DELETE FROM fabric_shops WHERE user_id IN ({$inList})");
        $db->exec("DELETE FROM tailors WHERE user_id IN ({$inList})");
        $db->exec("DELETE FROM customers WHERE user_id IN ({$inList})");
        $db->exec("DELETE FROM users WHERE id IN ({$inList})");
    }
    foreach ($origSequences as $rk => $rv) {
        $db->prepare("UPDATE user_sequences SET current_number = ? WHERE role_type = ?")->execute([$rv, $rk]);
    }
    foreach (['payments', 'order_status_history', 'fabric_order_status_history', 'order_fabrics', 'orders', 'fabrics', 'fabric_shops', 'tailors', 'customers', 'notifications', 'activity_logs'] as $emptyTbl) {
        $db->exec("ALTER TABLE `{$emptyTbl}` AUTO_INCREMENT = 1");
    }
    $db->exec("ALTER TABLE `users` AUTO_INCREMENT = 2");
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
}

echo "\n=== Summary: {$passed} passed, {$failed} failed ===\n";
exit($failed > 0 ? 1 : 0);
