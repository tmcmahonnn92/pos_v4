<?php
/**
 * Enhanced BigCommerce POS System - with Product Variants Support
 * ENHANCED response structure to match JavaScript expectations
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if configuration files exist
$config_missing = false;
$missing_files = [];

if (!file_exists('config/api.php')) {
    $config_missing = true;
    $missing_files[] = 'config/api.php';
}

// Show setup page if configuration is missing
if ($config_missing) {
    showSetupPage($missing_files);
    exit;
}

// Try to include required files with error handling
try {
    // Include configuration files
    require_once 'config/api.php';
    
    // Check if database config exists (optional)
    if (file_exists('config/database.php')) {
        require_once 'config/database.php';
    }
    
    // Include function files
    require_once 'includes/functions.php';
    require_once 'includes/customer_functions.php'; 
    require_once 'includes/api_functions.php';
    
} catch (Exception $e) {
    showErrorPage("Configuration Error", $e->getMessage());
    exit;
}

// Check if API constants are properly defined
if (!defined('STORE_HASH') || !defined('ACCESS_TOKEN') || 
    STORE_HASH === 'your_store_hash_here' || ACCESS_TOKEN === 'your_access_token_here') {
    showConfigurationNeeded();
    exit;
}

// Start session and initialize cart
session_start();
initializeCart();

// Test logging system
logMessage('[POS SYSTEM] Starting up - session initialized');

// Initialize customer session variables with address support
if (!isset($_SESSION['selected_customer'])) {
    $_SESSION['selected_customer'] = array(
        'id' => null,
        'customer_group_id' => null,
        'pricing_data' => null,
        'customer_data' => null,
        'addresses' => array(),
        'selected_address' => null
    );
}

// Handle POST requests for AJAX calls
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Clean any previous output
    if (ob_get_level()) {
        ob_clean();
    }
    
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'search_customers':
                $search = isset($_POST['search']) ? trim($_POST['search']) : '';
                $load_all = isset($_POST['load_all']) ? $_POST['load_all'] === 'true' : false;
                
                $result = searchCustomers($search, $load_all);
                echo json_encode($result);
                exit;
                
            case 'select_customer':
                $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
                
                if ($customer_id <= 0) {
                    echo json_encode(array('success' => false, 'error' => 'Invalid customer ID'));
                    exit;
                }
                
                // FIXED: Use correct API endpoint format with id:in filter
                $customer_url = API_BASE_V3 . "customers?id:in=" . $customer_id;
                $customer_result = makeApiCall($customer_url);
                
                if (!$customer_result['success'] || !isset($customer_result['data']['data']) || empty($customer_result['data']['data'])) {
                    echo json_encode(array('success' => false, 'error' => 'Failed to get customer details', 'debug' => $customer_result));
                    exit;
                }
                
                $customer_data = $customer_result['data']['data'][0];
                $customer_group_id = $customer_data['customer_group_id'] ?? 0;
                
                // Get customer addresses
                $addresses_result = getCustomerAddresses($customer_id);
                $addresses = $addresses_result['success'] ? $addresses_result['data'] : array();
                
                // Store customer selection in session with addresses
                $_SESSION['selected_customer'] = array(
                    'id' => $customer_id,
                    'customer_group_id' => $customer_group_id,
                    'customer_data' => $customer_data,
                    'pricing_data' => null,
                    'addresses' => $addresses,
                    'selected_address' => null
                );
                
                logMessage("Customer selected: ID=$customer_id, Group ID=$customer_group_id, Addresses: " . count($addresses));
                
                // Get customer pricing
                $pricing_result = getCustomerPricing($customer_id);
                
                if ($pricing_result['success']) {
                    $_SESSION['selected_customer']['pricing_data'] = $pricing_result['data'];
                }
                
                // FIXED: Return response structure that JavaScript expects (no extra 'data' wrapper)
                echo json_encode(array(
                    'success' => true,
                    'customer_id' => $customer_id,
                    'customer_group_id' => $customer_group_id,
                    'customer_data' => $customer_data,
                    'pricing_data' => $pricing_result['success'] ? $pricing_result['data'] : null,
                    'addresses' => $addresses
                ));
                exit;
                
            case 'select_address':
                $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
                
                if ($address_id <= 0) {
                    echo json_encode(array('success' => false, 'error' => 'Invalid address ID'));
                    exit;
                }
                
                // Find the address in the session
                $selected_address = null;
                foreach ($_SESSION['selected_customer']['addresses'] as $address) {
                    if ($address['id'] == $address_id) {
                        $selected_address = $address;
                        break;
                    }
                }
                
                if (!$selected_address) {
                    echo json_encode(array('success' => false, 'error' => 'Address not found'));
                    exit;
                }
                
                // Store selected address
                $_SESSION['selected_customer']['selected_address'] = $selected_address;
                
                logMessage("Address selected: ID=$address_id for customer " . $_SESSION['selected_customer']['id']);
                
                // FIXED: Return response structure that JavaScript expects
                echo json_encode(array(
                    'success' => true,
                    'selected_address' => $selected_address
                ));
                exit;
                
            case 'clear_customer':
                $_SESSION['selected_customer'] = array(
                    'id' => null,
                    'customer_group_id' => null,
                    'pricing_data' => null,
                    'customer_data' => null,
                    'addresses' => array(),
                    'selected_address' => null
                );
                
                logMessage("Customer and addresses cleared");
                echo json_encode(array('success' => true));
                exit;
                
            case 'get_session_customer':
                echo json_encode(array('success' => true, 'data' => $_SESSION['selected_customer']));
                exit;
                
            case 'get_customer_pricing':
                $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
                
                if ($_SESSION['selected_customer']['id'] == $customer_id && 
                    $_SESSION['selected_customer']['pricing_data'] !== null) {
                    echo json_encode(array('success' => true, 'data' => $_SESSION['selected_customer']['pricing_data']));
                } else {
                    $result = getCustomerPricing($customer_id);
                    
                    if ($_SESSION['selected_customer']['id'] == $customer_id && $result['success']) {
                        $_SESSION['selected_customer']['pricing_data'] = $result['data'];
                    }
                    
                    echo json_encode($result);
                }
                exit;
                
            case 'get_customer_product_pricing':
                $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
                $product_ids_json = isset($_POST['product_ids']) ? $_POST['product_ids'] : '[]';
                $product_ids = json_decode($product_ids_json, true);
                
                if ($customer_id > 0 && !empty($product_ids)) {
                    $result = getCustomerProductPricing($customer_id, $product_ids);
                    echo json_encode($result);
                } else {
                    echo json_encode(errorResponse('Invalid parameters'));
                }
                exit;
                
            case 'get_all_products':
                $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
                $result = getAllProducts($page);
                echo json_encode($result);
                exit;
                
            case 'search_products':
                $keyword = isset($_POST['keyword']) ? trim($_POST['keyword']) : '';
                if (strlen($keyword) >= 2) {
                    $result = searchProducts($keyword);
                    echo json_encode($result);
                } else {
                    echo json_encode(errorResponse('Search keyword too short'));
                }
                exit;
                
            // ENHANCED: Add to cart with variant support
            case 'add_to_cart':
                $item = array(
                    'id' => $_POST['product_id'],
                    'name' => $_POST['name'],
                    'price' => floatval($_POST['price']),
                    'quantity' => intval($_POST['quantity']),
                    'sku' => isset($_POST['sku']) ? $_POST['sku'] : '',
                    'customer_id' => $_SESSION['selected_customer']['id'],
                    'customer_group_id' => $_SESSION['selected_customer']['customer_group_id'],
                    'address_id' => $_SESSION['selected_customer']['selected_address']['id'] ?? null
                );
                
                // Add variant ID if present
                if (isset($_POST['variant_id']) && !empty($_POST['variant_id'])) {
                    $item['variant_id'] = intval($_POST['variant_id']);
                    logMessage("Adding product with variant to cart: Product {$item['id']}, Variant {$item['variant_id']}");
                }
                
                $_SESSION['cart'][] = $item;
                
                $new_cart_total = calculateCartTotal();
                
                // FIXED: Return response structure that JavaScript expects
                echo json_encode(array(
                    'success' => true,
                    'cart_count' => count($_SESSION['cart']),
                    'cart_total' => $new_cart_total,
                    'cart_items' => $_SESSION['cart']
                ));
                exit;
                
            case 'remove_item':
                $index = intval($_POST['index']);
                if (isset($_SESSION['cart'][$index])) {
                    array_splice($_SESSION['cart'], $index, 1);
                }
                
                $new_cart_total = calculateCartTotal();
                
                // FIXED: Return response structure that JavaScript expects
                echo json_encode(array(
                    'success' => true,
                    'cart_total' => $new_cart_total,
                    'cart_items' => $_SESSION['cart']
                ));
                exit;
                
            case 'clear_cart':
                $_SESSION['cart'] = array();
                
                // FIXED: Return response structure that JavaScript expects
                echo json_encode(array(
                    'success' => true, 
                    'cart_total' => 0, 
                    'cart_items' => array()
                ));
                exit;
                
            // ENHANCED: Create cart with variant support
            case 'create_cart_with_redirect':
                error_log('[POS DEBUG] create_cart_with_redirect handler called');
                error_log('[POS DEBUG] Session contents: ' . json_encode($_SESSION));
                
                logMessage('[POS PATCH] Incoming create_cart_with_redirect request. SESSION: ' . json_encode($_SESSION));
                
                if (!isset($_SESSION['selected_customer']['id'])) {
                    error_log('[POS DEBUG] No selected customer ID in session');
                    echo json_encode(errorResponse('No customer selected'));
                    exit;
                }
                
                $customer_id = $_SESSION['selected_customer']['id'];
                error_log('[POS DEBUG] Customer ID: ' . $customer_id);
                
                $cart_result = createBigCommerceCart($customer_id);
                error_log('[POS DEBUG] Cart result from createBigCommerceCart: ' . json_encode($cart_result));
                
                logMessage('[POS PATCH] Full cart creation response: ' . json_encode($cart_result));
                if (!$cart_result['success'] || empty($cart_result['data']['cart_id'])) {
                    error_log('[POS DEBUG] Cart creation failed or missing cart_id');
                    logMessage('[POS PATCH] Cart creation failed or missing cart_id. Response: ' . json_encode($cart_result));
                    echo json_encode($cart_result);
                    exit;
                }
                $cart_id = $cart_result['data']['cart_id'];
                $checkout_url = $cart_result['data']['checkout_url'] ?? null;
                $embedded_checkout_url = $cart_result['data']['embedded_checkout_url'] ?? null;
                
                error_log('[POS DEBUG] Cart ID: ' . $cart_id);
                error_log('[POS DEBUG] Checkout URL: ' . ($checkout_url ?: 'NULL'));
                error_log('[POS DEBUG] Embedded Checkout URL: ' . ($embedded_checkout_url ?: 'NULL'));
                
                logMessage('[POS PATCH] Cart created. ID: ' . $cart_id);
                logMessage('[POS PATCH] Checkout URL from cart response: ' . $checkout_url);
                logMessage('[POS PATCH] Embedded Checkout URL: ' . $embedded_checkout_url);
                // PATCH: Always include customer_id in the cart_result['data'] array for frontend
                $cart_result['data']['customer_id'] = $customer_id;
                logMessage('[POS PATCH] Final cart_result[data]: ' . json_encode($cart_result['data']));
                // Use the checkout_url from cart response for redirection
                if ($checkout_url) {
                    error_log('[POS DEBUG] Success - returning response with checkout_url');
                    $final_response = successResponse($cart_result['data']);
                    error_log('[POS DEBUG] Final response being sent to frontend: ' . json_encode($final_response));
                    echo json_encode($final_response);
                    exit;
                } else {
                    error_log('[POS DEBUG] No checkout URL in response - returning error');
                    logMessage('[POS PATCH] No checkout URL returned from cart creation.');
                    echo json_encode(errorResponse('No checkout URL returned from cart creation', $cart_result));
                    exit;
                }
                
            // ENHANCED: Create manual order with variant support
            case 'create_manual_order':
                // Debug: Output cart contents for troubleshooting
                if (empty($_SESSION['cart'])) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'Cart is empty. Cannot create manual order.',
                        'cart_debug' => $_SESSION['cart'],
                        'session_id' => session_id()
                    ]);
                    exit;
                }
                $billing_info = isset($_POST['billing_info']) ? $_POST['billing_info'] : null;
                $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'Card Machine';
                $order_status = isset($_POST['order_status']) ? $_POST['order_status'] : 'Pending';
                
                // NEW: If billing_info is not provided, use selected shipping address as billing
                if (!$billing_info || empty($billing_info['first_name'])) {
                    $selected_address = $_SESSION['selected_customer']['selected_address'] ?? null;
                    if ($selected_address) {
                        $billing_info = array(
                            'first_name' => $selected_address['first_name'] ?? '',
                            'last_name' => $selected_address['last_name'] ?? '',
                            'address1' => $selected_address['address1'] ?? '',
                            'address2' => $selected_address['address2'] ?? '',
                            'city' => $selected_address['city'] ?? '',
                            'state' => $selected_address['state'] ?? '',
                            'zip' => $selected_address['zip'] ?? '',
                            'country' => $selected_address['country'] ?? ''
                        );
                    }
                }
                // Use enhanced function with variant support
                $result = createManualOrderWithVariants($billing_info, $_SESSION['selected_customer']['id'], $payment_method, $order_status);
                echo json_encode($result);
                exit;
                
            // NEW: Get variant pricing for customers
            case 'get_variant_pricing':
                $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
                $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
                $variant_id = isset($_POST['variant_id']) ? intval($_POST['variant_id']) : null;
                
                if ($customer_id > 0 && $product_id > 0) {
                    $result = getCustomerVariantPricing($customer_id, $product_id, $variant_id);
                    echo json_encode($result);
                } else {
                    echo json_encode(errorResponse('Invalid parameters'));
                }
                exit;
                
            // NEW: Get product variant details
            case 'get_product_variants':
                $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
                
                if ($product_id > 0) {
                    $result = getProduct($product_id);
                    echo json_encode($result);
                } else {
                    echo json_encode(errorResponse('Invalid product ID'));
                }
                exit;
                
            case 'create_address':
                // Include the create address handler
                include 'handlers/create_address.php';
                exit;
                
            case 'get_available_form_fields':
                // Get all available form field names for address creation
                $form_fields_url = API_BASE_V3 . "customers/form-field-values?limit=250";
                $result = makeApiCall($form_fields_url);
                
                if ($result['success']) {
                    $unique_fields = array();
                    foreach ($result['data']['data'] as $field) {
                        if (isset($field['address_id']) && !in_array($field['name'], $unique_fields)) {
                            $unique_fields[] = $field['name'];
                        }
                    }
                    echo json_encode(successResponse($unique_fields));
                } else {
                    echo json_encode(errorResponse('Failed to get form fields'));
                }
                exit;
                
            // ENHANCED: Debug test with variant info
            case 'debug_test':
                echo json_encode(array(
                    'success' => true,
                    'message' => 'Enhanced debug test successful',
                    'timestamp' => date('Y-m-d H:i:s'),
                    'session_status' => session_status(),
                    'php_version' => phpversion(),
                    'features' => array(
                        'product_variants' => true,
                        'customer_pricing' => true,
                        'address_support' => true,
                        'enhanced_cart' => true
                    )
                ));
                exit;
                
            case 'get_customer_addresses':
                $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
                
                if ($customer_id > 0) {
                    $addresses_result = getCustomerAddresses($customer_id);
                    echo json_encode($addresses_result);
                } else {
                    echo json_encode(errorResponse('Invalid customer ID'));
                }
                exit;
                
            case 'generate_customer_login_token':
                logMessage('[POS PATCH][JWT] Handler entry - generate_customer_login_token');
                logMessage('[POS PATCH] Received AJAX action: generate_customer_login_token, POST: ' . json_encode($_POST));
                try {
                    $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
                    $return_to = isset($_POST['return_to']) ? $_POST['return_to'] : '';
                    logMessage('[POS PATCH][JWT] Params: customer_id=' . $customer_id . ', return_to=' . $return_to);
                    
                    if ($customer_id <= 0) {
                        logMessage('[POS PATCH][JWT] ERROR: Missing or invalid customer ID', $_POST);
                        echo json_encode(errorResponse('Missing or invalid customer ID', $_POST));
                        logMessage('[POS PATCH][JWT] Handler exit - invalid customer ID');
                        exit;
                    }
                    
                    $clientId = defined('CLIENT_ID') ? CLIENT_ID : null;
                    $clientSecret = defined('CLIENT_SECRET') ? CLIENT_SECRET : null;
                    $storeHash = defined('STORE_HASH') ? STORE_HASH : null;
                    
                    logMessage('[POS PATCH][JWT] Credentials: clientId=' . $clientId . ', clientSecret=' . ($clientSecret ? '***' : 'NULL') . ', storeHash=' . $storeHash);
                    
                    if (!$clientId || !$clientSecret || !$storeHash) {
                        logMessage('[POS PATCH][JWT] ERROR: Missing credentials', compact('clientId','clientSecret','storeHash'));
                        echo json_encode(errorResponse('Missing credentials', compact('clientId','clientSecret','storeHash')));
                        logMessage('[POS PATCH][JWT] Handler exit - missing credentials');
                        exit;
                    }
                    
                    logMessage('[POS PATCH][JWT] About to call generateBigCommerceJWT with redirect URL in payload');
                    
                    // FIXED: Pass redirect URL to JWT payload instead of query parameter
                    $jwt = generateBigCommerceJWT($clientId, $clientSecret, $storeHash, $customer_id, $return_to);
                    
                    logMessage('[POS PATCH][JWT] JWT generated: ' . ($jwt ? substr($jwt,0,20).'...' : 'NULL'));
                    
                    if (!$jwt) {
                        logMessage('[POS PATCH][JWT] ERROR: Failed to generate JWT', compact('clientId','clientSecret','storeHash','customer_id'));
                        echo json_encode(errorResponse('Failed to generate JWT', compact('clientId','clientSecret','storeHash','customer_id')));
                        logMessage('[POS PATCH][JWT] Handler exit - failed to generate JWT');
                        exit;
                    }
                    
                    // FIXED: Create simple login URL without query parameters since redirect is in JWT
                    $loginUrl = "https://store-$storeHash.mybigcommerce.com/login/token/$jwt";
                    
                    logMessage('[POS PATCH][JWT] SUCCESS: Generated login URL: ' . $loginUrl);
                    
                    echo json_encode(successResponse(['login_url' => $loginUrl, 'jwt' => $jwt, 'return_to' => $return_to]));
                    logMessage('[POS PATCH][JWT] Handler exit - success');
                    exit;
                    
                } catch (Exception $e) {
                    logMessage('[POS PATCH][JWT] EXCEPTION: ' . $e->getMessage(), $e->getTraceAsString());
                    echo json_encode(errorResponse('Exception: ' . $e->getMessage(), $e->getTraceAsString()));
                    logMessage('[POS PATCH][JWT] Handler exit - exception');
                    exit;
                }
                
            // Debug endpoint to check cart contents
            case 'debug_cart':
                $debug_info = [
                    'session_cart' => $_SESSION['cart'] ?? [],
                    'cart_count' => count($_SESSION['cart'] ?? []),
                    'selected_customer' => $_SESSION['selected_customer'] ?? null,
                    'session_id' => session_id(),
                    'session_status' => session_status(),
                    'session_keys' => array_keys($_SESSION ?? [])
                ];
                echo json_encode(successResponse($debug_info));
                exit;
                
            default:
                echo json_encode(array('success' => false, 'error' => 'Unknown action'));
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(array('success' => false, 'error' => 'Server error: ' . $e->getMessage()));
        exit;
    }
}

// --- Enhanced error handler for AJAX/POST requests ---
if (php_sapi_name() !== 'cli' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'PHP Error',
            'message' => $errstr,
            'file' => $errfile,
            'line' => $errline,
            'errno' => $errno
        ]);
        exit;
    });
    set_exception_handler(function($exception) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Uncaught Exception',
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ]);
        exit;
    });
    register_shutdown_function(function() {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Fatal Error',
                'message' => $error['message'],
                'file' => $error['file'],
                'line' => $error['line']
            ]);
            exit;
        }
    });
}

// Calculate cart total for initial display
$cart_total = calculateCartTotal();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BigCommerce POS System - Enhanced with Variants</title>
    <meta name="description" content="BigCommerce POS with customer pricing, address selection, and product variants">
    <link rel="icon" type="image/x-icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛒</text></svg>">
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-bg: #f4f7fa;
            --border-color: #bdc3c7;
            --text-color: #2c3e50;
            --text-muted: #7f8c8d;
        }
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            background: var(--light-bg);
            color: var(--text-color);
        }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .layout-container {
            display: grid;
            grid-template-columns: 2.2fr 1.2fr;
            grid-template-rows: auto 1fr;
            gap: 24px;
            padding: 32px 24px 24px 24px;
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
            flex: 1;
        }
        .section {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(44,62,80,0.07);
            border: 1px solid var(--border-color);
            margin-bottom: 0;
        }
        .section-header {
            background: var(--primary-color);
            color: #fff;
            padding: 18px 28px;
            border-radius: 12px 12px 0 0;
            font-size: 1.15rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-content {
            padding: 28px 28px 20px 28px;
        }
        .customer-section, .address-section {
            grid-column: 1 / span 2;
        }
        .products-section {
            min-height: 500px;
            display: flex;
            flex-direction: column;
        }
        .products-section .section-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .right-panel {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        .customer-info-section, .cart-section {
            margin-bottom: 0;
        }
        .cart-section .section-content {
            padding-bottom: 0;
        }
        .address-cards {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }
        .address-card {
            border: 2px solid var(--border-color);
            border-radius: 8px;
            padding: 18px 16px;
            min-width: 220px;
            background: #f9fafb;
            cursor: pointer;
            transition: box-shadow 0.2s, border-color 0.2s;
        }
        .address-card.selected, .address-card:hover {
            border-color: var(--secondary-color);
            box-shadow: 0 4px 16px rgba(52,152,219,0.10);
            background: #eaf6fb;
        }
        .products-controls {
            display: flex;
            gap: 16px;
            margin-bottom: 18px;
            align-items: center;
        }
        .products-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
        }
        .products-table th, .products-table td {
            border: 1px solid var(--border-color);
            padding: 10px 8px;
            text-align: left;
        }
        .products-table th {
            background: var(--light-bg);
            font-weight: 600;
        }
        .table-container {
            flex: 1;
            overflow-y: auto;
        }
        .cart-total {
            font-weight: bold;
            font-size: 1.2rem;
            margin: 18px 0 10px 0;
            padding: 12px;
            background: var(--light-bg);
            border-radius: 6px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-label {
            display: block;
            margin-bottom: 6px;
            font-weight: 500;
            color: var(--text-color);
        }
        .w-100 {
            width: 100%;
        }
        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.2s, box-shadow 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 1rem;
        }
        .btn-primary {
            background: var(--secondary-color);
            color: #fff;
        }
        .btn-primary:hover {
            background: #217dbb;
        }
        .btn-success {
            background: var(--success-color);
            color: #fff;
        }
        .btn-success:hover {
            background: #229954;
        }
        .btn-secondary {
            background: #95a5a6;
            color: #fff;
        }
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        .form-input {
            padding: 9px 12px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 1rem;
            width: 100%;
        }
        .form-input:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.13);
        }
        .enhancement-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 13px;
        }
        .enhancement-box h5 {
            margin: 0 0 8px 0;
            color: #fff;
        }
        @media (max-width: 1100px) {
            .layout-container {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto auto;
                padding: 12px;
            }
            .customer-section, .address-section {
                grid-column: 1 / span 1;
            }
        }
        @media (max-width: 700px) {
            .layout-container {
                padding: 2px;
            }
            .section-content {
                padding: 12px 8px 8px 8px;
            }
            .section-header {
                padding: 10px 10px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="layout-container">
        <!-- Customer Selection Section (Full Width Top) -->
        <div class="customer-section section">
            <div class="section-header">
                <i class="fas fa-users"></i>
                <span>Select Customer</span>
            </div>
            <div class="section-content">
                <div class="debug-section">
                    <strong><i class="fas fa-flask"></i> Debug Test:</strong>
                    <button onclick="testProductVariants()" class="btn btn-primary" style="margin-left: 10px;">
                        <i class="fas fa-layer-group"></i> Test Product Variants
                    </button>
                    <button onclick="testAddressDisplay()" class="btn btn-secondary" style="margin-left: 5px;">
                        <i class="fas fa-map-marker-alt"></i> Test Addresses
                    </button>
                    <button onclick="debugPosScript()" class="btn btn-secondary" style="margin-left: 5px;">
                        <i class="fas fa-bug"></i> Debug Script
                    </button>
                    <button onclick="testFormFieldsDisplay()" class="btn btn-secondary" style="margin-left: 5px;">
                        <i class="fas fa-list-alt"></i> Test Form Fields
                    </button>
                    <button onclick="testCreateAddressModal()" class="btn btn-success" style="margin-left: 5px;">
                        <i class="fas fa-plus-circle"></i> Test Create Address
                    </button>
                </div>
                <div id="selectedCustomer" style="display: none;">
                    <div class="customer-display">
                        <div id="customerInfo"></div>
                        <button onclick="clearCustomer()" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </button>
                    </div>
                    <div id="customerGroupDetails" style="display: none; margin-top: 5px;"></div>
                </div>
                <div id="customerSearchSection">
                    <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 10px;">
                        <input type="text" id="customerSearch" placeholder="Search by name, email, company..." class="form-input" style="flex: 1;">
                        <button onclick="loadAllCustomers()" class="btn btn-primary">
                            <i class="fas fa-search"></i> Load All Customers
                        </button>
                    </div>
                    <div id="customerResults" class="customer-results">
                        <div class="text-center text-muted" style="padding: 20px;">Type 2+ characters to search customers</div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Address Section (Full Width, Auto-minimize) -->
        <div class="address-section section" id="addressSection" style="display: none;">
            <div class="section-header">
                <i class="fas fa-map-marker-alt"></i>
                <span>Customer Addresses</span>
            </div>
            <div class="section-content">
                <div id="addressContent">
                    <div style="margin-bottom: 15px;">
                        <button class="btn btn-success" onclick="showCreateAddressModal()" style="display: flex;align-items: center;gap: 8px;padding: 12px 16px;font-weight: 600;">
                            <i class="fas fa-plus"></i> Create New Address
                        </button>
                    </div>
                    <div id="addressList" class="address-cards"></div>
                    <div id="addressSelection" style="display: none;">
                        <div id="selectedAddressDetails" style="display: none;">
                            <div id="selectedAddressText"></div>
                        </div>
                    </div>
                </div>
                <div id="minimizedAddress" style="display: none;" class="minimized-address" onclick="expandAddresses()">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong><i class="fas fa-check-circle" style="color: var(--success-color);"></i> Selected Address:</strong> 
                            <span id="selectedAddressSummary">None</span>
                        </div>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>
        </div>
        <!-- Products Section (Bottom Left) -->
        <div class="products-section section">
            <div class="section-header">
                <i class="fas fa-boxes"></i>
                <span>Products with Variants Support</span>
            </div>
            <div class="section-content">
                <div class="products-controls">
                    <input type="text" id="productSearch" placeholder="Search products..." class="form-input" style="min-width: 200px;">
                    <select id="stockFilter" class="form-input">
                        <option value="">All Stock</option>
                        <option value="in-stock">In Stock</option>
                        <option value="low-stock">Low Stock</option>
                        <option value="out-of-stock">Out of Stock</option>
                    </select>
                    <button id="loadAllBtn" class="btn btn-secondary">
                        <i class="fas fa-sync-alt"></i> Reload
                    </button>
                </div>
                <div class="table-container">
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>SKU</th>
                                <th>Normal Price</th>
                                <th>Customer Price</th>
                                <th>Stock</th>
                                <th>Variants & Qty</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody">
                            <tr>
                                <td colspan="8" class="text-center" style="padding: 20px;">
                                    <i class="fas fa-spinner fa-spin"></i> Loading products with variants...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- Right Panel -->
        <div class="right-panel">
            <div class="customer-info-section section">
                <div class="section-header">
                    <i class="fas fa-user-circle"></i>
                    <span>Customer Info</span>
                </div>
                <div class="section-content">
                    <div id="currentCustomer" style="display: none;">
                        <div style="margin-bottom: 10px;">
                            <strong><i class="fas fa-user"></i> Customer:</strong> 
                            <span id="customerNameDisplay">None</span>
                        </div>
                        <div id="customerGroupInfo" style="display: none; margin-bottom: 10px;">
                            <strong><i class="fas fa-users"></i> Group ID:</strong> 
                            <span id="customerGroupIdDisplay">-</span>
                        </div>
                        <div id="selectedAddressInfo" style="display: none;">
                            <strong><i class="fas fa-map-marker-alt"></i> Address:</strong> 
                            <span id="selectedAddressDisplay">None selected</span>
                        </div>
                    </div>
                    <div id="noCustomerInfo" class="text-muted text-center" style="padding: 20px;">
                        <i class="fas fa-user-slash"></i><br>
                        No customer selected
                    </div>
                </div>
            </div>
            <div class="cart-section section">
                <div class="section-header">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Cart & Payment</span>
                </div>
                <div class="section-content">
                    <div id="cartItems" style="margin-bottom: 15px;">
                        <div class="text-muted text-center" style="padding: 10px;">
                            <i class="fas fa-shopping-cart"></i> Cart is empty
                        </div>
                    </div>
                    <div id="cartTotal" class="cart-total">
                        <i class="fas fa-pound-sign"></i> Total: £0.00
                    </div>
                    <div id="cartActions"></div>
                    <div class="checkout-section">
                        <button onclick="debugCart()" class="btn btn-secondary w-100" style="margin-bottom: 10px; background: #6c757d;">
                            <i class="fas fa-bug"></i> Debug Cart Contents
                        </button>
                        <button id="createCartBtn" class="btn btn-primary w-100" style="margin-bottom: 15px;">
                            <i class="fas fa-shopping-cart"></i> Create Cart & Get URL
                        </button>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-credit-card"></i> Payment Method:
                            </label>
                            <select id="paymentMethod" class="form-input w-100">
                                <option value="Card Machine">Card Machine</option>
                                <option value="Cash">Cash</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-clock"></i> Order Status:
                            </label>
                            <select id="orderStatus" class="form-input w-100">
                                <option value="Pending">Pending</option>
                                <option value="Awaiting Payment">Awaiting Payment</option>
                                <option value="Awaiting Fulfillment">Awaiting Fulfillment</option>
                                <option value="Completed">Completed</option>
                            </select>
                        </div>
                        <!-- Billing Address Section -->
                        <div class="billing-section section" style="margin-top:20px;">
                            <div class="section-header">
                                <i class="fas fa-file-invoice"></i>
                                <span>Billing Address</span>
                            </div>
                            <div class="section-content">
                                <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                                    <input type="checkbox" id="billingSameAsShipping" checked onchange="toggleBillingAddressFields()">
                                    Billing address is the same as shipping address
                                </label>
                                <div id="billingAddressFields" style="display:none;">
                                    <div class="form-group">
                                        <label class="form-label">First Name</label>
                                        <input type="text" id="billingFirstName" class="form-input" autocomplete="billing given-name">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" id="billingLastName" class="form-input" autocomplete="billing family-name">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Address 1</label>
                                        <input type="text" id="billingAddress1" class="form-input" autocomplete="billing address-line1">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Address 2</label>
                                        <input type="text" id="billingAddress2" class="form-input" autocomplete="billing address-line2">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">City</label>
                                        <input type="text" id="billingCity" class="form-input" autocomplete="billing address-level2">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">State</label>
                                        <input type="text" id="billingState" class="form-input" autocomplete="billing address-level1">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Postal Code</label>
                                        <input type="text" id="billingZip" class="form-input" autocomplete="billing postal-code">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Country</label>
                                        <input type="text" id="billingCountry" class="form-input" autocomplete="billing country">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button id="manual-order-btn" class="btn btn-primary">New Create Manual Order</button>

                        <button onclick="createManualOrder()" id="createOrderBtn" class="btn btn-success w-100">
                            <i class="fas fa-plus-circle"></i> Create Manual Order
                        </button>
                        <div class="enhancement-box">
                            <h5><i class="fas fa-star"></i> Enhanced Features:</h5>
                            • Product variants (sizes, colors) support<br>
                            • Customer-specific pricing for variants<br>
                            • Smart stock tracking per variant<br>
                            • Enhanced cart with variant details
                        </div>
                        <!-- Checkout URL Section -->
                        <div id="checkoutUrl" style="display:none; margin-top:20px;"></div>
                        <div id="checkoutAddressNote" style="display:none; margin-top:10px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/js/pos.js"></script>
    <script src="assets/js/form_fields.js"></script>
    <script src="assets/js/enhanced_pos_variants.js"></script>
    <script>
    function toggleBillingAddressFields() {
        const checkbox = document.getElementById('billingSameAsShipping');
        const fields = document.getElementById('billingAddressFields');
        fields.style.display = checkbox.checked ? 'none' : 'block';
    }
    // --- Address Section Logic ---
    function displayCustomerAddresses(addresses, customFields = {}) {
        const addressSection = document.getElementById('addressSection');
        const addressList = document.getElementById('addressList');
        if (!addressSection || !addressList) return;
        if (!addresses || addresses.length === 0) {
            addressSection.style.display = 'none';
            return;
        }
        addressSection.style.display = 'block';
        let html = '';
        addresses.forEach(address => {
            html += `<div class="address-card" data-id="${address.id}" id="card-${address.id}">`;
            html += `<div style="margin-bottom: 8px;"><strong><i class="fas fa-user"></i> ${address.first_name || ''} ${address.last_name || ''}</strong></div>`;
            html += `<div style="margin-bottom: 4px;"><i class="fas fa-map-marker-alt"></i> ${address.address1 || ''} ${address.address2 || ''}</div>`;
            html += `<div style="margin-bottom: 4px;"><i class="fas fa-city"></i> ${address.city || ''}, ${address.state || ''} ${address.zip || ''}</div>`;
            if (address.company) html += `<div style="margin-bottom: 4px;"><small><i class="fas fa-building"></i> ${address.company}</small></div>`;
            if (address.phone) html += `<div><small><i class="fas fa-phone"></i> ${address.phone}</small></div>`;
            // Custom fields
            if (address.form_fields && Array.isArray(address.form_fields)) {
                address.form_fields.forEach(field => {
                    html += `<div style='font-size:12px;'><i class='fas fa-info-circle'></i> <strong>${field.name}:</strong> ${field.value}</div>`;
                });
            }
            html += '</div>';
        });
        addressList.innerHTML = html;
        document.querySelectorAll('.address-card').forEach(card => {
            card.addEventListener('click', function () {
                const id = parseInt(card.dataset.id, 10);
                selectAddressCard(id);
            });
        });
    }
    function selectAddressCard(addressId) {
        document.querySelectorAll('.address-card').forEach(card => {
            card.classList.remove('selected');
        });
        const selectedCard = document.getElementById(`card-${addressId}`);
        if (selectedCard) selectedCard.classList.add('selected');
        // Optionally update summary/minimized view here
    }
    // --- Customer Selection Logic ---
    function onCustomerSelected(customer) {
        // ...existing logic to update UI...
        if (customer.addresses) {
            displayCustomerAddresses(customer.addresses);
        }
    }
    function showCheckoutUrl(url) {
        const section = document.getElementById('checkoutUrlSection');
        const display = document.getElementById('checkoutUrlDisplay');
        if (section && display) {
            display.textContent = url;
            section.style.display = 'block';
        }
    }
    function copyCheckoutUrl() {
        const display = document.getElementById('checkoutUrlDisplay');
        if (display && display.textContent) {
            navigator.clipboard.writeText(display.textContent)
                .then(() => {
                    document.getElementById('copyCheckoutUrlBtn').textContent = 'Copied!';
                    setTimeout(() => {
                        document.getElementById('copyCheckoutUrlBtn').textContent = 'Copy to Clipboard';
                    }, 1200);
                });
        }
    }
    // ...existing inline JS from index.html...
    </script>
</body>
</html>
<?php
/**
 * Show setup page when configuration is missing
 */
function showSetupPage($missing_files) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>POS Setup Required</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 40px; background: #f5f5f5; }
            .container { max-width: 600px; margin: 0 auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 4px; margin: 20px 0; }
            .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 4px; margin: 20px 0; }
            .btn { background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 10px 5px; }
            .btn:hover { background: #0056b3; }
            pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; }
            code { background: #e9ecef; padding: 2px 6px; border-radius: 3px; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>🛠️ POS Setup Required</h1>
            <div class="error">
                <strong>Configuration Missing!</strong><br>
                The following files need to be created:
                <ul>
                    <?php foreach ($missing_files as $file): ?>
                        <li><code><?php echo htmlspecialchars($file); ?></code></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <h2>Quick Setup Steps:</h2>
            <ol>
                <li><strong>Create API Configuration:</strong>
                    <pre>cp config/api.sample.php config/api.php</pre>
                </li>
                <li><strong>Edit API Configuration:</strong>
                    <p>Open <code>config/api.php</code> and add your BigCommerce credentials:</p>
                    <pre>define('STORE_HASH', 'your_actual_store_hash');
define('ACCESS_TOKEN', 'your_actual_access_token');</pre>
                </li>
                <li><strong>Verify Setup:</strong>
                    <a href="setup_verify.php?verify=setup" class="btn">Run Setup Verification</a>
                </li>
            </ol>
            
            <div class="info">
                <strong>Need BigCommerce API Credentials?</strong><br>
                1. Log into your BigCommerce admin<br>
                2. Go to Advanced Settings → API Accounts<br>
                3. Create API Account with required permissions<br>
                4. Copy Store Hash and Access Token
            </div>
            
            <h3>Quick Links:</h3>
            <a href="setup_verify.php?verify=setup" class="btn">Setup Verification</a>
            <a href="api_test.php?test=demo" class="btn">API Test</a>
        </div>
    </body>
    </html>
    <?php
}

/**
 * Show configuration needed page
 */
function showConfigurationNeeded() {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>API Configuration Needed</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 40px; background: #f5f5f5; }
            .container { max-width: 600px; margin: 0 auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 4px; margin: 20px 0; }
            .btn { background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 10px 5px; }
            pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; }
            code { background: #e9ecef; padding: 2px 6px; border-radius: 3px; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>⚙️ API Configuration Required</h1>
            <div class="warning">
                <strong>Default API values detected!</strong><br>
                Please update <code>config/api.php</code> with your actual BigCommerce store credentials.
            </div>
            
            <h2>Edit config/api.php:</h2>
            <pre>define('STORE_HASH', 'your_actual_store_hash_here');
define('ACCESS_TOKEN', 'your_actual_access_token_here');</pre>
            
            <h3>Get Your API Credentials:</h3>
            <ol>
                <li>Log into BigCommerce Admin</li>
                <li>Go to <strong>Advanced Settings → API Accounts</strong></li>
                <li>Create API Account with permissions:
                    <ul>
                        <li>Products: Read-only</li>
                        <li>Customers: Read-only</li>
                        <li>Orders: Modify</li>
                        <li>Carts: Modify</li>
                        <li>Customer Groups: Read-only</li>
                        <li>Price Lists: Read-only</li>
                    </ul>
                </li>
                <li>Copy <strong>Store Hash</strong> and <strong>Access Token</strong></li>
                <li>Update <code>config/api.php</code></li>
            </ol>
            
            <a href="setup_verify.php?verify=setup" class="btn">Verify Setup</a>
            <a href="api_test.php?test=demo" class="btn">Test API</a>
        </div>
    </body>
    </html>
    <?php
}

/**
 * Show error page
 */
function showErrorPage($title, $message) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>POS Error</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 40px; background: #f5f5f5; }
            .container { max-width: 600px; margin: 0 auto; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 4px; margin: 20px 0; }
            .btn { background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; display: inline-block; margin: 10px 5px; }
            pre { background: #f8f9fa; padding: 15px; border-radius: 4px; overflow-x: auto; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>❌ <?php echo htmlspecialchars($title); ?></h1>
            <div class="error">
                <strong>Error:</strong><br>
                <?php echo htmlspecialchars($message); ?>
            </div>
            
            <h3>Troubleshooting:</h3>
            <ol>
                <li>Check that all required files exist</li>
                <li>Verify file permissions are correct</li>
                <li>Check PHP error logs</li>
                <li>Run setup verification</li>
            </ol>
            
            <a href="setup_verify.php?verify=setup" class="btn">Setup Verification</a>
        </div>
    </body>
    </html>
    <?php
}
?>