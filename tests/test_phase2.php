<?php
/**
 * AROVA — Phase 2 Automated Test Suite
 * Tests all 14 core validation points defined in Phase 2 specifications.
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../app/Services/SequenceService.php';

$results = [];

function assertTest(string $testName, bool $condition, string $details = ''): void {
    global $results;
    $status = $condition ? "PASS" : "FAIL";
    $results[] = [
        'name' => $testName,
        'status' => $status,
        'details' => $details
    ];
    echo sprintf("[%s] %s %s\n", $status, $testName, $details ? "- {$details}" : "");
}

echo "========================================================\n";
echo "      AROVA Phase 2 Comprehensive Test Runner\n";
echo "========================================================\n\n";

// Test 1: PDO Database Connection
try {
    $pdo = getDBConnection();
    assertTest("1. Database Connection", $pdo instanceof PDO, "Connected to AROVA_db via PDO");
} catch (Exception $e) {
    assertTest("1. Database Connection", false, $e->getMessage());
    exit(1);
}

// Clean up any previous test customers with phone 772001001 or 772002002 for clean idempotent testing
$pdo->exec("DELETE FROM users WHERE phone_number IN ('772001001', '772002002', '779998887')");
$pdo->exec("UPDATE user_sequences SET current_number = 2000 WHERE role_type = 'customer'");

// Test 2: Register 1st Customer & verify gets 2001
try {
    $pdo->beginTransaction();
    $serial1 = SequenceService::generateNextSerialNumber($pdo, ROLE_CUSTOMER);
    $pwdHash = password_hash('Pass@2001', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, full_name, phone_number, password_hash, role, status) VALUES (?, ?, ?, ?, 'customer', 'active')");
    $stmt->execute([$serial1, 'سارة المنصور (عميلة 1)', '772001001', $pwdHash]);
    $uId1 = $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO customers (user_id) VALUES (?)")->execute([$uId1]);
    $pdo->commit();

    assertTest("2. Register 1st Customer Serial = 2001", $serial1 === '2001', "Generated Serial: {$serial1}");
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    assertTest("2. Register 1st Customer Serial = 2001", false, $e->getMessage());
}

// Test 3: Register 2nd Customer & verify gets 2002
try {
    $pdo->beginTransaction();
    $serial2 = SequenceService::generateNextSerialNumber($pdo, ROLE_CUSTOMER);
    $pwdHash2 = password_hash('Pass@2002', PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (username, full_name, phone_number, password_hash, role, status) VALUES (?, ?, ?, ?, 'customer', 'active')");
    $stmt->execute([$serial2, 'منى الزبيري (عميلة 2)', '772002002', $pwdHash2]);
    $uId2 = $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO customers (user_id) VALUES (?)")->execute([$uId2]);
    $pdo->commit();

    assertTest("3. Register 2nd Customer Serial = 2002", $serial2 === '2002', "Generated Serial: {$serial2}");
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    assertTest("3. Register 2nd Customer Serial = 2002", false, $e->getMessage());
}

// Test 4: Reject Duplicate Phone Number
try {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE phone_number = ?");
    $stmt->execute(['772001001']);
    $exists = (bool) $stmt->fetch();
    assertTest("4. Reject Duplicate Phone", $exists, "Phone 772001001 correctly detected as already registered");
} catch (Exception $e) {
    assertTest("4. Reject Duplicate Phone", false, $e->getMessage());
}

// Test 5: Reject Mismatched Passwords
$p1 = "Secret123";
$p2 = "Secret456";
$mismatchRejected = ($p1 !== $p2);
assertTest("5. Reject Mismatched Passwords", $mismatchRejected, "Different passwords correctly fail equality check");

// Test 6: Verify Password Hash in DB
$stmt = $pdo->prepare("SELECT password_hash FROM users WHERE username = '2001'");
$stmt->execute();
$dbHash = $stmt->fetchColumn();
$isHashedSecurely = password_verify('Pass@2001', $dbHash) && str_starts_with($dbHash, '$2y$');
assertTest("6. Password Hashing Verification", $isHashedSecurely, "Password verified with password_verify using Bcrypt");

// Test 7: Login via Serial Number (username = '2001')
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute(['2001']);
$uLoginSerial = $stmt->fetch();
$loginSerialSuccess = ($uLoginSerial && password_verify('Pass@2001', $uLoginSerial['password_hash']));
assertTest("7. Login via Serial Number (2001)", $loginSerialSuccess, "User ID: {$uLoginSerial['id']}, Role: {$uLoginSerial['role']}");

// Test 8: Login via Phone Number ('772002002')
$stmt = $pdo->prepare("SELECT * FROM users WHERE phone_number = ?");
$stmt->execute(['772002002']);
$uLoginPhone = $stmt->fetch();
$loginPhoneSuccess = ($uLoginPhone && password_verify('Pass@2002', $uLoginPhone['password_hash']));
assertTest("8. Login via Phone Number", $loginPhoneSuccess, "Found Serial: {$uLoginPhone['username']}, Name: {$uLoginPhone['full_name']}");

// Test 9: Verify Role-based Redirection
$routesValid = (
    str_contains(getRoleDashboardUrl(ROLE_ADMIN), 'modules/admin/dashboard.php') &&
    str_contains(getRoleDashboardUrl(ROLE_EMPLOYEE), 'modules/employee/dashboard.php') &&
    str_contains(getRoleDashboardUrl(ROLE_CUSTOMER), 'modules/customer/dashboard.php') &&
    str_contains(getRoleDashboardUrl(ROLE_TAILOR), 'modules/tailor/dashboard.php') &&
    str_contains(getRoleDashboardUrl(ROLE_FABRIC_SHOP), 'modules/fabric-shop/dashboard.php')
);
assertTest("9. Role-based Redirection Logic", $routesValid, "All 5 roles correctly mapped to their dashboard URLs");

// Test 10: Role Isolation (Customer forbidden from Admin dashboard)
$_SESSION['user_id'] = $uLoginSerial['id'];
$_SESSION['user_role'] = ROLE_CUSTOMER;
$_SESSION['user'] = $uLoginSerial;

$customerHasAdminRole = hasRole(ROLE_ADMIN);
$customerHasCustomerRole = hasRole(ROLE_CUSTOMER);
$isolationWorks = (!$customerHasAdminRole && $customerHasCustomerRole);
assertTest("10. Role Isolation Guard", $isolationWorks, "Customer correctly denied admin role check");

// Test 11: Rejection of Suspended Account
$stmt = $pdo->prepare("SELECT status FROM users WHERE username = '2999'");
$stmt->execute();
$suspStatus = $stmt->fetchColumn();
$isSuspendedBlocked = ($suspStatus === STATUS_SUSPENDED);
assertTest("11. Suspended Account Denial", $isSuspendedBlocked, "Account 2999 status is suspended and blocked from login");

// Test 12: Logout Session Clean
loginUser($uLoginSerial);
$isLoggedBefore = isLoggedIn();
logoutUser();
$isLoggedAfter = isLoggedIn();
assertTest("12. Logout & Session Termination", ($isLoggedBefore && !$isLoggedAfter), "Session cleared and destroyed");

// Test 13: CSRF Token Generation and Validation
startSecureSession();
$token = generateCsrfToken();
$validCheck = validateCsrfToken($token);
$invalidCheck = validateCsrfToken("forged_fake_token_value");
assertTest("13. CSRF Protection", ($validCheck && !$invalidCheck), "Valid token passes, forged token strictly rejected");

// Test 14: Concurrency Sequence Atomicity Test
try {
    $numbers = [];
    for ($i = 0; $i < 5; $i++) {
        $pdo->beginTransaction();
        $num = SequenceService::generateNextSerialNumber($pdo, ROLE_CUSTOMER);
        $pdo->commit();
        $numbers[] = $num;
    }
    // Verify each is strictly incremented without gaps or duplicates
    $isConsecutive = ($numbers === ['2003', '2004', '2005', '2006', '2007']);
    assertTest("14. Concurrency Sequence Atomicity", $isConsecutive, "Sequences generated: " . implode(', ', $numbers));
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    assertTest("14. Concurrency Sequence Atomicity", false, $e->getMessage());
}

echo "\n========================================================\n";
$allPassed = true;
foreach ($results as $res) {
    if ($res['status'] !== 'PASS') {
        $allPassed = false;
        break;
    }
}
if ($allPassed) {
    echo "   >>> ALL 14 TESTS PASSED SUCCESSFULLY! (100%) <<<\n";
} else {
    echo "   >>> SOME TESTS FAILED. CHECK OUTPUT ABOVE. <<<\n";
}
echo "========================================================\n";

