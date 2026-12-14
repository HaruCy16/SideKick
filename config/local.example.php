<?php
/**
 * Server-specific settings. Copy this file to config/local.php on the server
 * and fill in the values. config/local.php is git-ignored: never commit it.
 *
 * InfinityFree: the values are in Control Panel → MySQL Databases
 * (host looks like sql123.infinityfree.com, names start with if0_).
 */
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_00000000_sidekick');
define('DB_USER', 'if0_00000000');
define('DB_PASSWORD', 'your-hosting-account-password');
define('DB_PORT', '3306');

// Hide PHP errors from visitors (they are still written to logs/).
define('DEBUG_MODE', false);
