<?php
/**
 * Main Configuration File for Enhanced POS System
 * Includes all necessary configuration files and sets up constants
 */

// Include API configuration
require_once __DIR__ . '/api.php';

// Additional POS Configuration Constants
define('BC_API_URL', API_BASE_V3);
define('BC_API_TOKEN', ACCESS_TOKEN);
define('BC_STORE_HASH', STORE_HASH);
define('BC_CLIENT_ID', CLIENT_ID);
define('BC_CLIENT_SECRET', CLIENT_SECRET);

// Error handling and display settings
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone (adjust as needed)
date_default_timezone_set('UTC');

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Additional utility functions for the POS system
function logDebug($message, $data = null) {
    if (DEBUG_MODE) {
        $logMessage = date('Y-m-d H:i:s') . ' - ' . $message;
        if ($data !== null) {
            $logMessage .= ' - Data: ' . json_encode($data);
        }
        error_log($logMessage);
    }
}

function formatCurrency($amount) {
    return '$' . number_format((float)$amount, 2);
}

function validateApiResponse($response, $httpCode) {
    if ($httpCode >= 200 && $httpCode < 300) {
        return true;
    }
    logDebug("API Error - HTTP Code: $httpCode", $response);
    return false;
}

// Application settings
define('POS_VERSION', '2.0');
define('POS_TITLE', 'Enhanced POS System');
define('DEFAULT_TAX_RATE', 0.08); // 8% tax rate
define('CURRENCY_SYMBOL', '$');
define('ITEMS_PER_PAGE', 250);

?>
