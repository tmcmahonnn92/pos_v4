<?php
/**
 * Core Utility Functions for BigCommerce POS
 */

/**
 * Sanitize input string
 */
function sanitizeInput($input) {
    if (!is_string($input)) return '';
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Return success response array
 */
function successResponse($data) {
    return array(
        'success' => true,
        'data' => $data
    );
}

/**
 * Return error response array
 */
function errorResponse($message, $debug = null) {
    $response = array(
        'success' => false,
        'error' => $message
    );
    if ($debug !== null && defined('DEBUG_MODE') && DEBUG_MODE) {
        $response['debug'] = $debug;
    }
    return $response;
}

/**
 * Log message with timestamp
 */
function logMessage($message, $data = null) {
    // PATCH: Always log if DEBUG_MODE is not defined, or if true
    $shouldLog = true;
    if (defined('DEBUG_MODE')) {
        $shouldLog = DEBUG_MODE;
    }
    if (!$shouldLog) return;
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[POS {$timestamp}] {$message}";
    if ($data !== null) {
        $logEntry .= " | Data: " . json_encode($data);
    }
    // Write to PHP error log
    error_log($logEntry);
    // Also write to debug.log in project root
    $logFile = __DIR__ . '/../debug.log';
    file_put_contents($logFile, $logEntry . "\n", FILE_APPEND);
}

/**
 * Format price for display
 */
function formatPrice($price) {
    return '£' . number_format(floatval($price), 2);
}

/**
 * Initialize cart session
 */
function initializeCart() {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }
}

/**
 * Calculate cart total
 */
function calculateCartTotal() {
    if (!isset($_SESSION['cart'])) {
        return 0;
    }
    
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

/**
 * Base64 URL encode (for JWT)
 */
function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Base64 URL decode (for JWT)
 */
function base64UrlDecode($data) {
    return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
}
if (!function_exists('base64url_encode')) {
    function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

/**
 * ENHANCED: Generate BigCommerce JWT for customer login with address context
 */
if (!function_exists('generateBigCommerceJWT')) {
    function generateBigCommerceJWT($clientId, $clientSecret, $storeHash, $customerId, $redirectUrl = '') {
        logMessage('🔐 ENHANCED: Generating JWT with address context for customer ' . $customerId);
        
        // JWT Header
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        
        // Enhanced JWT Payload with address context
        $payload = [
            'iss' => $clientId,
            'iat' => time(),
            'jti' => uniqid('jwt_', true),
            'operation' => 'customer_login',
            'store_hash' => $storeHash,
            'customer_id' => (int)$customerId
        ];
        
        // Add redirect URL to payload if provided
        if (!empty($redirectUrl)) {
            $payload['redirect_to'] = $redirectUrl;
            logMessage('🔐 ENHANCED: Including redirect URL in JWT: ' . $redirectUrl);
        }
        
        // ⭐ ENHANCED: Add address context if available
        if (isset($_SESSION['selected_customer']['selected_address'])) {
            $selected_address = $_SESSION['selected_customer']['selected_address'];
            $payload['customer_context'] = [
                'has_preselected_address' => true,
                'address_id' => $selected_address['id'],
                'address_city' => $selected_address['city'] ?? '',
                'address_state' => $selected_address['state'] ?? '',
                'address_zip' => $selected_address['zip'] ?? ''
            ];
            logMessage('🔐 ENHANCED: Including address context in JWT for address ID: ' . $selected_address['id']);
        }
        
        $payload = json_encode($payload);
        
        // Encode Header and Payload
        $headerEncoded = base64url_encode($header);
        $payloadEncoded = base64url_encode($payload);
        
        // Create Signature
        $signature = hash_hmac('sha256', $headerEncoded . "." . $payloadEncoded, $clientSecret, true);
        $signatureEncoded = base64url_encode($signature);
        
        // Create JWT
        $jwt = $headerEncoded . "." . $payloadEncoded . "." . $signatureEncoded;
        
        logMessage('🔐 ENHANCED: JWT generated successfully with address context: ' . substr($jwt, 0, 20) . '...');
        
        return $jwt;
    }
}

/**
 * Enhanced function to handle JWT generation with error checking
 */
if (!function_exists('generateCustomerLoginToken')) {
    function generateCustomerLoginToken($customerId, $returnTo = '') {
    logMessage('[JWT] Starting generateCustomerLoginToken for customer: ' . $customerId);
    
    // Check if required constants are defined
    if (!defined('CLIENT_ID') || !defined('CLIENT_SECRET') || !defined('STORE_HASH')) {
        logMessage('[JWT] ERROR: Missing required constants');
        return errorResponse('Missing JWT configuration. Please check CLIENT_ID, CLIENT_SECRET, and STORE_HASH in config/api.php');
    }
    
    $clientId = CLIENT_ID;
    $clientSecret = CLIENT_SECRET;
    $storeHash = STORE_HASH;
    
    // Validate inputs
    if (empty($clientId) || empty($clientSecret) || empty($storeHash)) {
        logMessage('[JWT] ERROR: Empty credentials');
        return errorResponse('JWT credentials are empty');
    }
    
    if ($customerId <= 0) {
        logMessage('[JWT] ERROR: Invalid customer ID');
        return errorResponse('Invalid customer ID');
    }
    
    try {
        // Generate JWT
        $jwt = generateBigCommerceJWT($clientId, $clientSecret, $storeHash, $customerId, $returnTo);
        
        if (!$jwt) {
            logMessage('[JWT] ERROR: Failed to generate JWT');
            return errorResponse('Failed to generate JWT token');
        }
        
        // Create login URL
        $loginUrl = "https://store-{$storeHash}.mybigcommerce.com/login/token/{$jwt}";
        
        logMessage('[JWT] SUCCESS: Generated login URL for customer ' . $customerId);
        
        return successResponse([
            'login_url' => $loginUrl,
            'jwt' => $jwt,
            'customer_id' => $customerId,
            'redirect_to' => $returnTo
        ]);
        
    } catch (Exception $e) {
        logMessage('[JWT] EXCEPTION: ' . $e->getMessage());
        return errorResponse('JWT generation failed: ' . $e->getMessage());
    }
    }
}

/**
 * Make API call to BigCommerce
 */
function makeApiCall($url, $method = 'GET', $data = null) {
    try {
        error_log("[POS DEBUG] makeApiCall called - URL: {$url}, Method: {$method}");
        if ($data) {
            error_log("[POS DEBUG] makeApiCall data: " . json_encode($data));
        }
        
        $ch = curl_init();
        
        $headers = array(
            'X-Auth-Token: ' . ACCESS_TOKEN,
            'Content-Type: application/json',
            'Accept: application/json'
        );
        
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true
        ));
        
        if ($data && in_array($method, array('POST', 'PUT'))) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        error_log("[POS DEBUG] API Response - HTTP Code: {$httpCode}, Response: " . substr($response, 0, 500) . (strlen($response) > 500 ? '...' : ''));
        
        if ($error) {
            error_log("[POS DEBUG] cURL error: {$error}");
            logMessage("cURL error: {$error}");
            return array('success' => false, 'error' => $error);
        }
        
        if ($httpCode >= 400) {
            error_log("[POS DEBUG] HTTP error {$httpCode}: {$response}");
            logMessage("HTTP error {$httpCode}: {$response}");
            return array('success' => false, 'error' => "HTTP {$httpCode}", 'response' => $response);
        }
        
        $decodedResponse = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("[POS DEBUG] JSON decode error: " . json_last_error_msg());
            logMessage("JSON decode error: " . json_last_error_msg());
            return array('success' => false, 'error' => 'JSON decode error');
        }
        
        error_log("[POS DEBUG] API call successful, decoded response keys: " . implode(', ', array_keys($decodedResponse)));
        
        return array('success' => true, 'data' => $decodedResponse);
        
    } catch (Exception $e) {
        error_log("[POS DEBUG] Exception in makeApiCall: " . $e->getMessage());
        logMessage("Exception in makeApiCall: " . $e->getMessage());
        return array('success' => false, 'error' => $e->getMessage());
    }
}



/**
 * End of functions.php
 */
?>
