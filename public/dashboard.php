<?php
/**
 * Legacy entry point: send signed-in users to their role dashboard.
 */
require_once __DIR__ . '/../includes/layout/bootstrap.php';

if (!is_authenticated()) {
    header('Location: ' . sk_url('public/login.php'));
    exit;
}

header('Location: ' . sk_page_url($_SESSION['user_role'], 'dashboard'));
exit;
