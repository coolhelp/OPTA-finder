<?php
/**
 * Configuration file for Access Control System
 * 
 * IMPORTANT: This file contains sensitive information.
 * Make sure it's not accessible from the web.
 * Add to .htaccess: <Files "config.php"> Deny from all </Files>
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'movesbook');
define('DB_USER', 'root');
define('DB_PASS', 'your_database_password');

// Bridge Application Configuration
// This should point to the local bridge application running on the gate PC
define('BRIDGE_URL', 'http://localhost:8080');
define('BRIDGE_API_KEY', 'movesbook-secure-key-2025-change-this');

// Access Control Settings
define('DEFAULT_DOOR_OPEN_DURATION', 3); // seconds
define('ACCESS_LOG_RETENTION_DAYS', 90); // Keep logs for 90 days

// Timezone
date_default_timezone_set('Europe/Rome'); // Adjust for Italy

// Error Reporting (disable in production)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// Production settings
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');
?>

