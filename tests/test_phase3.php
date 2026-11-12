<?php
/**
 * AROVA — Phase 3 Comprehensive Automated Test Suite
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

function testAssert(string $title, bool $condition, string $detail = ''): void {
    if ($condition) {
        echo "[PASS] " . $title . ($detail ? " — " . $detail : "") . "\n";
    } else {
        echo "[FAIL] " . $title . ($detail ? " — " . $detail : "") . "\n";
        exit(1);
    }
}

echo "========================================================\n";
echo "      AROVA Phase 3 Comprehensive Test Runner\n";
echo "========================================================\n\n";

// 1. Check BASE_URL resolution
$testUrl = getBaseUrl('auth/login.php');
testAssert("1. Dynamic URL Generation", str_contains($testUrl, 'auth/login.php'), "Produced: " . $testUrl);

// 2. Check Database connection & Tables count
$pdo = getDBConnection();
$tablesCount = (int)$pdo->query("SELECT count(*) FROM information_schema.tables WHERE table_schema = 'AROVA_db'")->fetchColumn();
testAssert("2. Database & Schema Tables", $tablesCount >= 40, "Found " . $tablesCount . " tables in AROVA_db");

// 3. Check Public Pages Files Existence
$publicPages = [
    'index.php', 'designs.php', 'design-details.php',
    'tailors.php', 'tailor-profile.php', 'fabric-shops.php',
    'shop-details.php', 'about.php', 'how-it-works.php',
    'contact.php', 'faq.php'
];

foreach ($publicPages as $page) {
    testAssert("3. Public Page Exists: " . $page, file_exists(ROOT_PATH . '/' . $page));
}

// 4. Check AQ Admin Design System CSS & Components
testAssert("4. AQ Admin Master CSS", file_exists(ROOT_PATH . '/public/css/admin/admin-design-system.css'));
testAssert("5. View Switcher JS", file_exists(ROOT_PATH . '/public/js/base/view-switcher.js'));
testAssert("6. Page Header Include", file_exists(ROOT_PATH . '/includes/dashboard-page-header.php'));
testAssert("7. View Switcher Include", file_exists(ROOT_PATH . '/includes/dashboard-view-switcher.php'));
testAssert("8. Dashboard Shell Start Include", file_exists(ROOT_PATH . '/includes/dashboard-layout-start.php'));
testAssert("9. Dashboard Shell End Include", file_exists(ROOT_PATH . '/includes/dashboard-layout-end.php'));

// 5. Check 5 Role Dashboards Files Existence
$dashboards = [
    'modules/admin/dashboard.php',
    'modules/employee/dashboard.php',
    'modules/customer/dashboard.php',
    'modules/tailor/dashboard.php',
    'modules/fabric-shop/dashboard.php'
];

foreach ($dashboards as $dash) {
    testAssert("10. Dashboard File Exists: " . $dash, file_exists(ROOT_PATH . '/' . $dash));
}

// 6. Check Local Setup Documentation
testAssert("11. Local Setup Documentation", file_exists(ROOT_PATH . '/docs/local-setup.md'));

echo "\n========================================================\n";
echo "   >>> ALL 22 PHASE 3 TESTS PASSED SUCCESSFULLY! <<<\n";
echo "========================================================\n";

