<?php
/**
 * BigCommerce Cart Metafields Retrieval Script
 * Fetches metafield values for a given cart ID
 */

// Include API configuration
require_once __DIR__ . '/config/api.php';

/**
 * Get cart metafields for a specific cart ID
 * 
 * @param string $cartId The cart ID to fetch metafields for
 * @return array|false Returns array of metafields or false on error
 */
function getCartMetafields($cartId) {
    // Build the API endpoint URL
    $url = API_BASE_V3 . "carts/{$cartId}/metafields";
    
    // Set up headers for the API request
    $headers = [
        'X-Auth-Token: ' . ACCESS_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    
    // Initialize cURL
    $ch = curl_init();
    
    // Set cURL options
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);
    
    // Execute the request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    
    // Check for cURL errors
    if ($error) {
        if (DEBUG_MODE) {
            error_log("cURL Error: " . $error);
        }
        return false;
    }
    
    // Check HTTP response code
    if ($httpCode !== 200) {
        if (DEBUG_MODE) {
            error_log("HTTP Error {$httpCode}: " . $response);
        }
        return false;
    }
    
    // Decode JSON response
    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        if (DEBUG_MODE) {
            error_log("JSON Decode Error: " . json_last_error_msg());
        }
        return false;
    }
    
    return $data;
}

/**
 * Format metafields into a more usable array (key => value pairs)
 * 
 * @param array $metafields Raw metafields data from API
 * @return array Formatted key-value pairs
 */
function formatMetafields($metafields) {
    $formatted = [];
    
    if (isset($metafields['data']) && is_array($metafields['data'])) {
        foreach ($metafields['data'] as $metafield) {
            $formatted[$metafield['key']] = $metafield['value'];
        }
    }
    
    return $formatted;
}

/**
 * Main function to get and return cart metafields
 * 
 * @param string $cartId The cart ID
 * @param bool $formatOutput Whether to format as key-value pairs
 * @return array|false
 */
function getCartMetafieldValues($cartId, $formatOutput = true) {
    if (empty($cartId)) {
        if (DEBUG_MODE) {
            error_log("Error: Cart ID is required");
        }
        return false;
    }
    
    // Get metafields from API
    $metafields = getCartMetafields($cartId);
    
    if ($metafields === false) {
        return false;
    }
    
    // Return formatted or raw data based on preference
    if ($formatOutput) {
        return formatMetafields($metafields);
    }
    
    return $metafields;
}

// Example usage when called directly (for testing only)
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME']) && 
    !isset($_GET['cart_id']) && 
    $_SERVER['REQUEST_METHOD'] !== 'POST' && 
    $_SERVER['REQUEST_METHOD'] !== 'OPTIONS') {
    
    echo "BigCommerce Cart Metafields API\n";
    echo "Usage:\n";
    echo "GET: {$_SERVER['SCRIPT_NAME']}?cart_id=YOUR_CART_ID\n";
    echo "POST: Send JSON with cart_id parameter\n";
    exit(1);
}

/**
 * Set CORS headers for cross-origin requests
 * 
 * SECURITY NOTE: The current configuration allows requests from any origin (*).
 * For production use, replace '*' with specific domains:
 * header('Access-Control-Allow-Origin: https://yourdomain.com');
 * 
 * You can also set multiple domains by checking the origin:
 * $allowed_origins = ['https://yourdomain.com', 'https://yourotherdomain.com'];
 * $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
 * if (in_array($origin, $allowed_origins)) {
 *     header('Access-Control-Allow-Origin: ' . $origin);
 * }
 */
function setCorsHeaders() {
    // Allow requests from any origin (modify as needed for security)
    header('Access-Control-Allow-Origin: *');
    
    // Allow specific methods
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    
    // Allow specific headers
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    
    // Allow credentials if needed
    header('Access-Control-Allow-Credentials: true');
    
    // Set max age for preflight requests
    header('Access-Control-Max-Age: 86400'); // 24 hours
}

/**
 * Alternative function for web API usage
 * Returns JSON response with proper HTTP headers
 */
function apiResponse($cartId) {
    setCorsHeaders();
    header('Content-Type: application/json');
    
    if (empty($cartId)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Cart ID is required'
        ]);
        return;
    }
    
    $metafields = getCartMetafieldValues($cartId);
    
    if ($metafields === false) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Could not retrieve metafields'
        ]);
        return;
    }
    
    echo json_encode([
        'success' => true,
        'cart_id' => $cartId,
        'metafields' => $metafields,
        'count' => count($metafields)
    ]);
}

// Handle CORS preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    setCorsHeaders();
    http_response_code(200);
    exit;
}

// Handle POST requests for API usage
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $cartId = $input['cart_id'] ?? $_POST['cart_id'] ?? null;
    
    apiResponse($cartId);
    exit;
}

// Handle GET requests for API usage
if (isset($_GET['cart_id']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $cartId = $_GET['cart_id'];
    apiResponse($cartId);
    exit;
}

?>