<?php
/**
 * AROVA — User Logout Handler
 */

define('AROVA_ACCESS', true);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

logoutUser();

header("Location: " . getBaseUrl('auth/login.php?logout=1'));
exit;

