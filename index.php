<?php
/**
 * Enhanced BigCommerce POS System - with Product Variants Support and Cart Type Selection
 * ENHANCED response structure to match JavaScript expectations
 */

session_start();

// Error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include configuration
require_once 'config/api.php';

// Include function files
require_once 'includes/functions.php';
require_once 'includes/customer_functions.php';
require_once 'includes/api_functions.php';
require_once 'includes/cart_functions.php';
require_once 'includes/enhanced_cart_functions.php';
require_once 'includes/jwt_functions.php';

// Initialize session cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Define constants for the enhanced POS system
define('BC_API_URL', API_BASE_V3);
define('BC_API_TOKEN', ACCESS_TOKEN);

// Handle AJAX requests using original POST structure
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
                
                // FIXED: Clear any existing customer data to prevent contamination
                if (isset($_SESSION['selected_customer'])) {
                    unset($_SESSION['selected_customer']);
                    logMessage("Cleared previous customer data to prevent address contamination");
                }
                
                // FIXED: Use cache-busting headers only, not URL parameters (BigCommerce rejects unknown params)
                $customer_url = API_BASE_V3 . "customers?id:in=" . $customer_id;
                $customer_result = makeApiCallWithCacheBust($customer_url);
                
                if (!$customer_result['success'] || !isset($customer_result['data']['data']) || empty($customer_result['data']['data'])) {
                    echo json_encode(array('success' => false, 'error' => 'Failed to get customer details', 'debug' => $customer_result));
                    exit;
                }
                
                $customer_data = $customer_result['data']['data'][0];
                $customer_group_id = $customer_data['customer_group_id'] ?? 0;
                
                // FIXED: Get fresh customer addresses with cache-busting
                $addresses_result = getFreshCustomerAddresses($customer_id);
                $addresses = $addresses_result['success'] ? $addresses_result['data'] : array();
                
                // FIXED: Store customer selection with freshness tracking
                $_SESSION['selected_customer'] = array(
                    'id' => $customer_id,
                    'customer_group_id' => $customer_group_id,
                    'customer_data' => $customer_data,
                    'pricing_data' => null,
                    'addresses' => $addresses,
                    'selected_address' => null,
                    'fetched_at' => time(), // Track when this was fetched
                    'fresh_fetch' => true    // Mark as fresh fetch
                );
                
                logMessage("FIXED: Fresh customer selected: ID=$customer_id, Group ID=$customer_group_id, Addresses: " . count($addresses));
                
                // Get customer pricing
                $pricing_result = getCustomerPricing($customer_id);
                
                if ($pricing_result['success']) {
                    $_SESSION['selected_customer']['pricing_data'] = $pricing_result['data'];
                }
                
                // Return response structure that JavaScript expects
                echo json_encode(array(
                    'success' => true,
                    'customer_id' => $customer_id,
                    'customer_group_id' => $customer_group_id,
                    'customer_data' => $customer_data,
                    'pricing_data' => $pricing_result['success'] ? $pricing_result['data'] : null,
                    'addresses' => $addresses,
                    'contamination_fix' => 'applied'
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
                
                // Return response structure that JavaScript expects
                echo json_encode(array(
                    'success' => true,
                    'selected_address' => $selected_address
                ));
                exit;
                
            case 'search_products':
                $search = isset($_POST['search']) ? trim($_POST['search']) : '';
                $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
                $limit = 50; // Increase products per page
                
                // Use getAllProducts with proper pagination
                $result = getAllProducts($page, $limit);
                
                // Filter results if search term provided
                if ($result['success'] && !empty($search)) {
                    $products = $result['data']['data'] ?? [];
                    $searchLower = strtolower($search);
                    
                    $filteredProducts = array_filter($products, function($product) use ($searchLower) {
                        return 
                            stripos($product['name'], $searchLower) !== false ||
                            stripos($product['sku'], $searchLower) !== false ||
                            (isset($product['description']) && stripos($product['description'], $searchLower) !== false);
                    });
                    
                    $result['data']['data'] = array_values($filteredProducts);
                    
                    // Update pagination info for filtered results
                    if (isset($result['data']['meta']['pagination'])) {
                        $result['data']['meta']['pagination']['total'] = count($filteredProducts);
                        $result['data']['meta']['pagination']['total_pages'] = max(1, ceil(count($filteredProducts) / $limit));
                    }
                }
                
                echo json_encode($result);
                exit;
                
            case 'get_customer_pricing':
                if (!isset($_SESSION['selected_customer']['id'])) {
                    echo json_encode(array('success' => false, 'error' => 'No customer selected'));
                    exit;
                }
                
                $customer_id = $_SESSION['selected_customer']['id'];
                $product_ids = isset($_POST['product_ids']) ? $_POST['product_ids'] : array();
                
                if (empty($product_ids)) {
                    echo json_encode(array('success' => false, 'error' => 'No product IDs provided'));
                    exit;
                }
                
                $result = getCustomerProductPricing($customer_id, $product_ids);
                echo json_encode($result);
                exit;
                
            case 'get_customer_pricing_with_variants':
                error_log("🎯 get_customer_pricing_with_variants handler called");
                
                if (!isset($_SESSION['selected_customer']['id'])) {
                    error_log("❌ No customer selected in session");
                    echo json_encode(array('success' => false, 'error' => 'No customer selected'));
                    exit;
                }
                
                $customer_id = $_SESSION['selected_customer']['id'];
                $product_ids = isset($_POST['product_ids']) ? $_POST['product_ids'] : array();
                
                error_log("🔍 Customer ID: $customer_id");
                error_log("🔍 Product IDs received: " . json_encode($product_ids));
                
                if (empty($product_ids)) {
                    error_log("❌ No product IDs provided");
                    echo json_encode(array('success' => false, 'error' => 'No product IDs provided'));
                    exit;
                }
                
                try {
                    $result = getCustomerProductPricingWithVariants($customer_id, $product_ids);
                    error_log("✅ getCustomerProductPricingWithVariants result: " . json_encode($result));
                    echo json_encode($result);
                } catch (Exception $e) {
                    error_log("💥 Exception in getCustomerProductPricingWithVariants: " . $e->getMessage());
                    echo json_encode(array('success' => false, 'error' => 'Server error: ' . $e->getMessage()));
                }
                exit;
                
            case 'add_to_cart':
                $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
                $variant_id = isset($_POST['variant_id']) ? intval($_POST['variant_id']) : null;
                $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
                $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
                
                if ($product_id <= 0) {
                    echo json_encode(array('success' => false, 'error' => 'Invalid product ID'));
                    exit;
                }
                
                // Add to session cart
                $_SESSION['cart'][] = array(
                    'id' => $product_id,
                    'variant_id' => $variant_id,
                    'quantity' => $quantity,
                    'price' => $price,
                    'name' => 'Product ' . $product_id
                );
                
                echo json_encode(array('success' => true));
                exit;
                
            case 'create_cart':
                $customer_id = $_SESSION['selected_customer']['id'] ?? null;
                $selected_address = $_SESSION['selected_customer']['selected_address'] ?? null;

                error_log("✅ FIXED: create_cart called with customer_id: " . ($customer_id ?: 'NULL'));

                if (!$customer_id) {
                    echo json_encode(array('success' => false, 'error' => 'No customer selected'));
                    exit;
                }
                
                // FIXED: Check session freshness to prevent contamination
                $session_age = time() - ($_SESSION['selected_customer']['fetched_at'] ?? 0);
                if ($session_age > 300) { // 5 minutes
                    logMessage("🔄 Session data is stale ($session_age seconds) - requiring refresh");
                    echo json_encode(array(
                        'success' => false, 
                        'error' => 'Customer data is stale. Please re-select customer for fresh address data.',
                        'action_required' => 'reselect_customer',
                        'reason' => 'prevent_contamination'
                    ));
                    exit;
                }

                // Log the cart creation attempt
                logMessage("FIXED: Creating cart with address isolation for customer ID: $customer_id");
                if ($selected_address) {
                    logMessage("Selected address (fresh): " . $selected_address['first_name'] . " " . $selected_address['last_name']);
                } else {
                    logMessage("Warning: No address selected");
                    echo json_encode(array('success' => false, 'error' => 'No address selected'));
                    exit;
                }

                // FIXED: Use enhanced cart creation with address isolation
                $result = createBigCommerceCartWithAddressIsolation($customer_id);
                
                // Enhanced logging for debugging
                error_log("✅ FIXED: Cart creation result: " . json_encode($result));
                
                if ($result['success']) {
                    // Double-check if login_url was generated
                    if (!isset($result['data']['login_url'])) {
                        error_log("⚠️ WARNING: No login_url in cart creation response - attempting separate JWT generation");
                        
                        // Fallback: Generate JWT token separately if not included
                        $checkout_url = $result['data']['checkout_url'] ?? $result['data']['redirect_url'];
                        if ($checkout_url) {
                            error_log("✅ FALLBACK: Attempting direct JWT generation");
                            $jwt_token = generateBigCommerceJWT(CLIENT_ID, CLIENT_SECRET, STORE_HASH, $customer_id, $checkout_url);
                            if ($jwt_token && is_string($jwt_token)) {
                                $login_url = "https://store-" . STORE_HASH . ".mybigcommerce.com/login/token/" . $jwt_token;
                                $result['data']['login_url'] = $login_url;
                                $result['data']['jwt_token'] = $jwt_token;
                                error_log("✅ FALLBACK: Generated JWT login URL successfully: " . $login_url);
                            } else {
                                error_log("❌ FALLBACK: JWT generation failed or returned invalid format: " . var_export($jwt_token, true));
                            }
                        }
                    } else {
                        error_log("✅ SUCCESS: login_url included in cart creation response");
                    }
                }
                
                echo json_encode($result);
                exit;
                
            case 'create_manual_order':
                $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'Manual';
                $result = createManualOrderWithVariants(
                    $_SESSION['selected_customer']['selected_address'] ?? array(),
                    $_SESSION['selected_customer']['id'] ?? null,
                    $payment_method
                );
                echo json_encode($result);
                exit;
                
            case 'debug_address':
                // Return debug information as JSON
                $debug_info = debugAddressData();
                echo json_encode(array('success' => true, 'data' => $debug_info));
                exit;
                
            case 'debug_address_html':
                // Return debug information as HTML for display
                header('Content-Type: text/html');
                outputDebugAddressHTML();
                exit;
                
            case 'create_cart_enhanced':
                $customer_id = $_SESSION['selected_customer']['id'] ?? null;
                $strict_validation = isset($_POST['strict_validation']) ? $_POST['strict_validation'] === 'true' : false;
                
                if (!$customer_id) {
                    echo json_encode(array('success' => false, 'error' => 'No customer selected'));
                    exit;
                }
                
                // Use enhanced cart creation with better error handling
                $result = createBigCommerceCartEnhanced($customer_id, $strict_validation);
                echo json_encode($result);
                exit;
                
            case 'clear_cart':
                $result = clearCart();
                echo json_encode(array('success' => $result));
                exit;
                
            case 'get_cart_summary':
                $summary = getCartSummary();
                echo json_encode(array('success' => true, 'data' => $summary));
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
                    
                    // Use the same function signature as v5: pass all parameters directly
                    $jwt = generateBigCommerceJWT($clientId, $clientSecret, $storeHash, $customer_id, $return_to);
                    
                    logMessage('[POS PATCH][JWT] JWT generated: ' . ($jwt ? substr($jwt,0,20).'...' : 'NULL'));
                    
                    if (!$jwt) {
                        logMessage('[POS PATCH][JWT] ERROR: Failed to generate JWT', compact('clientId','clientSecret','storeHash','customer_id'));
                        echo json_encode(errorResponse('Failed to generate JWT', compact('clientId','clientSecret','storeHash','customer_id')));
                        logMessage('[POS PATCH][JWT] Handler exit - failed to generate JWT');
                        exit;
                    }
                    
                    // Create simple login URL without query parameters since redirect is in JWT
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
                exit;
                
            case 'debug_cart_creation':
                logMessage('[DEBUG CART] Handler entry - debug_cart_creation');
                
                if (!isset($_SESSION['selected_customer']['id'])) {
                    echo json_encode(array('success' => false, 'error' => 'No customer selected'));
                    exit;
                }
                
                $customer_id = $_SESSION['selected_customer']['id'];
                $customer_data = $_SESSION['selected_customer']['customer_data'] ?? null;
                $selected_address = $_SESSION['selected_customer']['selected_address'] ?? null;
                
                $debug_info = array(
                    'customer_id' => $customer_id,
                    'customer_data' => $customer_data,
                    'selected_address' => $selected_address,
                    'session_cart' => $_SESSION['cart'] ?? [],
                    'custom_fields_analysis' => array()
                );
                
                // Analyze custom fields
                if ($customer_data && isset($customer_data['form_fields'])) {
                    $debug_info['custom_fields_analysis']['customer_fields_count'] = count($customer_data['form_fields']);
                    $debug_info['custom_fields_analysis']['customer_fields'] = $customer_data['form_fields'];
                }
                
                if ($selected_address && isset($selected_address['form_fields'])) {
                    $debug_info['custom_fields_analysis']['address_fields_count'] = count($selected_address['form_fields']);
                    $debug_info['custom_fields_analysis']['address_fields'] = $selected_address['form_fields'];
                }
                
                // Simulate cart data creation without actually calling API
                if (!empty($_SESSION['cart'])) {
                    $line_items = array();
                    foreach ($_SESSION['cart'] as $item) {
                        $line_item = array(
                            'quantity' => intval($item['quantity']),
                            'product_id' => intval($item['id'])
                        );
                        if (isset($item['variant_id']) && $item['variant_id']) {
                            $line_item['variant_id'] = intval($item['variant_id']);
                        }
                        if (isset($item['price'])) {
                            $line_item['list_price'] = floatval($item['price']);
                        }
                        $line_items[] = $line_item;
                    }
                    
                    $simulated_cart_data = array('line_items' => $line_items);
                    if ($customer_id) {
                        $simulated_cart_data['customer_id'] = intval($customer_id);
                    }
                    
                    // Add custom fields using our new function
                    if ($customer_data || $selected_address) {
                        $simulated_cart_data = addCustomFieldsToCartData($simulated_cart_data, $customer_data, $selected_address);
                    }
                    
                    // Add address with custom fields
                    if ($selected_address) {
                        $mapped_address = mapAddressForCartsAPI($selected_address);
                        if ($mapped_address) {
                            $simulated_cart_data['billing_address'] = $mapped_address;
                            $simulated_cart_data['shipping_addresses'] = array($mapped_address);
                        }
                    }
                    
                    $debug_info['simulated_cart_data'] = $simulated_cart_data;
                }
                
                echo json_encode(array('success' => true, 'data' => $debug_info));
                exit;
                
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
                
                // ENHANCED: Create cart with metafields including address_id
                $cart_result = createBigCommerceCartWithMetafields($customer_id);
                error_log('[POS DEBUG] Cart result from createBigCommerceCartWithMetafields: ' . json_encode($cart_result));
                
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
                
                // Log metafield information
                if (isset($cart_result['data']['metafield_added'])) {
                    logMessage('[METAFIELD] Address metafield added: ' . ($cart_result['data']['metafield_added'] ? 'YES' : 'NO'));
                    if (!$cart_result['data']['metafield_added'] && isset($cart_result['data']['metafield_error'])) {
                        logMessage('[METAFIELD] Error: ' . $cart_result['data']['metafield_error']);
                    }
                }
                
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
                
            case 'verify_cart_metafields':
                if (!isset($_POST['cart_id'])) {
                    echo json_encode(errorResponse('Cart ID required'));
                    exit;
                }
                
                $cart_id = sanitizeInput($_POST['cart_id']);
                $verification_result = verifyCartMetafields($cart_id);
                
                echo json_encode(successResponse($verification_result));
                exit;
                
            case 'add_cart_metafield':
                if (!isset($_POST['cart_id']) || !isset($_POST['namespace']) || !isset($_POST['key']) || !isset($_POST['value'])) {
                    echo json_encode(errorResponse('Missing required metafield parameters'));
                    exit;
                }
                
                $cart_id = sanitizeInput($_POST['cart_id']);
                $namespace = sanitizeInput($_POST['namespace']);
                $key = sanitizeInput($_POST['key']);
                $value = sanitizeInput($_POST['value']);
                $permission_set = sanitizeInput($_POST['permission_set'] ?? 'write_and_sf_access');
                $description = sanitizeInput($_POST['description'] ?? '');
                
                $result = addCartMetafield($cart_id, $namespace, $key, $value, $permission_set, $description);
                echo json_encode($result);
                exit;
                
            case 'update_customer_preferred_address':
                if (!isset($_POST['customer_id']) || !isset($_POST['address_id'])) {
                    echo json_encode(errorResponse('Missing required parameters: customer_id and address_id'));
                    exit;
                }
                
                $customer_id = sanitizeInput($_POST['customer_id']);
                $address_id = sanitizeInput($_POST['address_id']);
                
                $result = updateCustomerPreferredAddressField($customer_id, $address_id);
                
                if ($result['success']) {
                    echo json_encode(successResponse([
                        'message' => 'Customer preferred address field updated successfully',
                        'customer_id' => $customer_id,
                        'address_id' => $address_id
                    ]));
                } else {
                    echo json_encode($result);
                }
                exit;
                
            // DEBUG HANDLERS for troubleshooting pricing and custom fields
            case 'debug_session':
                echo json_encode(array(
                    'success' => true,
                    'data' => array(
                        'cart' => $_SESSION['cart'] ?? null,
                        'selected_customer' => $_SESSION['selected_customer'] ?? null,
                        'session_id' => session_id()
                    )
                ));
                exit;
                
            case 'debug_customer_pricing':
                if (!isset($_SESSION['selected_customer']['id'])) {
                    echo json_encode(array('success' => false, 'error' => 'No customer selected'));
                    exit;
                }
                
                $customer_id = $_SESSION['selected_customer']['id'];
                $customer_pricing = getCustomerPricing($customer_id);
                
                $debug_data = array(
                    'customer_id' => $customer_id,
                    'customer_pricing' => $customer_pricing
                );
                
                // If we have cart items, get their pricing
                if (!empty($_SESSION['cart'])) {
                    $product_ids = array_unique(array_column($_SESSION['cart'], 'id'));
                    $product_pricing = getCustomerProductPricing($customer_id, $product_ids);
                    $variant_pricing = getCustomerProductPricingWithVariants($customer_id, $product_ids);
                    
                    $debug_data['product_ids'] = $product_ids;
                    $debug_data['product_pricing'] = $product_pricing;
                    $debug_data['variant_pricing'] = $variant_pricing;
                }
                
                echo json_encode(array('success' => true, 'data' => $debug_data));
                exit;
                
            case 'debug_cart_analysis':
                $analysis = array(
                    'cart_items' => $_SESSION['cart'] ?? [],
                    'cart_count' => count($_SESSION['cart'] ?? []),
                    'total_items' => array_sum(array_column($_SESSION['cart'] ?? [], 'quantity')),
                    'pricing_analysis' => []
                );
                
                foreach ($_SESSION['cart'] ?? [] as $index => $item) {
                    $analysis['pricing_analysis'][$index] = array(
                        'product_id' => $item['id'] ?? 'missing',
                        'variant_id' => $item['variant_id'] ?? null,
                        'quantity' => $item['quantity'] ?? 'missing',
                        'price' => $item['price'] ?? 'missing',
                        'name' => $item['name'] ?? 'missing',
                        'item_total' => ($item['price'] ?? 0) * ($item['quantity'] ?? 0)
                    );
                }
                
                $analysis['cart_total'] = array_sum(array_column($analysis['pricing_analysis'], 'item_total'));
                
                echo json_encode(array('success' => true, 'data' => $analysis));
                exit;
                
            case 'debug_custom_fields':
                $debug_data = array(
                    'has_selected_customer' => isset($_SESSION['selected_customer']),
                    'has_selected_address' => isset($_SESSION['selected_customer']['selected_address']),
                    'custom_fields_found' => false,
                    'custom_fields' => [],
                    'custom_fields_for_notes' => []
                );
                
                if (isset($_SESSION['selected_customer']['selected_address'])) {
                    $address = $_SESSION['selected_customer']['selected_address'];
                    $debug_data['address_keys'] = array_keys($address);
                    
                    if (isset($address['form_fields']) && is_array($address['form_fields'])) {
                        $debug_data['custom_fields_found'] = true;
                        $debug_data['custom_fields'] = $address['form_fields'];
                        
                        // Process like the order function does
                        foreach ($address['form_fields'] as $field) {
                            if (isset($field['name']) && isset($field['value']) && !empty($field['value'])) {
                                $field_value = $field['value'];
                                if (is_array($field_value)) {
                                    $field_value = implode(', ', $field_value);
                                }
                                $debug_data['custom_fields_for_notes'][] = "{$field['name']}: {$field_value}";
                            }
                        }
                    }
                }
                
                echo json_encode(array('success' => true, 'data' => $debug_data));
                exit;
                
            case 'debug_simulate_order':
                if (empty($_SESSION['cart'])) {
                    echo json_encode(array('success' => false, 'error' => 'Cart is empty'));
                    exit;
                }
                
                $line_items = array();
                $total_ex_tax = 0;
                $total_inc_tax = 0;
                
                foreach ($_SESSION['cart'] as $item) {
                    $quantity = intval($item['quantity']);
                    $price_ex_tax = floatval($item['price']);
                    $price_inc_tax = $price_ex_tax;
                    
                    $line_item = array(
                        'product_id' => intval($item['id']),
                        'quantity' => $quantity,
                        'price_ex_tax' => $price_ex_tax,
                        'price_inc_tax' => $price_inc_tax
                    );
                    if (isset($item['variant_id']) && $item['variant_id']) {
                        $line_item['variant_id'] = intval($item['variant_id']);
                    }
                    
                    $line_items[] = $line_item;
                    $total_ex_tax += $price_ex_tax * $quantity;
                    $total_inc_tax += $price_inc_tax * $quantity;
                }
                
                // Get custom fields info
                $custom_fields_info = array();
                if (isset($_SESSION['selected_customer']['selected_address']['form_fields'])) {
                    $form_fields = $_SESSION['selected_customer']['selected_address']['form_fields'];
                    foreach ($form_fields as $field) {
                        if (isset($field['name']) && isset($field['value']) && !empty($field['value'])) {
                            $field_value = is_array($field['value']) ? implode(', ', $field['value']) : $field['value'];
                            $custom_fields_info[] = "{$field['name']}: {$field_value}";
                        }
                    }
                }
                
                $simulation = array(
                    'line_items' => $line_items,
                    'total_ex_tax' => $total_ex_tax,
                    'total_inc_tax' => $total_inc_tax,
                    'custom_fields_count' => count($custom_fields_info),
                    'custom_fields_for_notes' => $custom_fields_info,
                    'would_send_to_bigcommerce' => array(
                        'products' => $line_items,
                        'subtotal_ex_tax' => number_format($total_ex_tax, 2, '.', ''),
                        'subtotal_inc_tax' => number_format($total_inc_tax, 2, '.', ''),
                        'total_ex_tax' => number_format($total_ex_tax, 2, '.', ''),
                        'total_inc_tax' => number_format($total_inc_tax, 2, '.', ''),
                        'staff_notes' => 'Manual order created via POS system on ' . date('Y-m-d H:i:s') . 
                            (!empty($custom_fields_info) ? "\n\nCustomer Custom Fields:\n" . implode("\n", $custom_fields_info) : '')
                    )
                );
                
                echo json_encode(array('success' => true, 'data' => $simulation));
                exit;

            default:
                echo json_encode(array('success' => false, 'error' => 'Unknown action'));
                exit;
        }
    } catch (Exception $e) {
        echo json_encode(array('success' => false, 'error' => $e->getMessage()));
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced POS System</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
</head>
<body>
    <div class="pos-container">
        <!-- Header -->
        <header class="pos-header">
            <div class="header-content">
                <h1><i class="fas fa-cash-register"></i> Enhanced POS System</h1>
                <div class="header-actions">
                    <button class="btn btn-secondary" onclick="resetPOS()">
                        <i class="fas fa-refresh"></i> Reset
                    </button>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="pos-main">
            <!-- Customer Selection Section -->
            <section class="pos-section customer-section">
                <div class="section-header">
                    <h2><i class="fas fa-user"></i> Select Customer</h2>
                    <div class="section-status" id="customerStatus">
                        <span class="status-text">Please select a customer</span>
                    </div>
                </div>
                <div class="section-content">
                    <div class="customer-controls">
                        <select id="customerSelect" class="form-control customer-searchable" style="width: 70%;">
                            <option value="">Search and select a customer...</option>
                        </select>
                        <button class="btn btn-primary" onclick="refreshCustomers()">
                            <i class="fas fa-refresh"></i> Refresh
                        </button>
                    </div>
                    <div id="customerInfo" class="customer-info" style="display: none;">
                        <div class="info-card">
                            <h4>Customer Details</h4>
                            <div id="customerDetails"></div>
                            <div id="customerCustomFields"></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Address Selection Section -->
            <section class="pos-section address-section" id="addressSection" style="display: none;">
                <div class="section-header">
                    <h2><i class="fas fa-map-marker-alt"></i> Select Address</h2>
                    <div class="section-status" id="addressStatus">
                        <span class="status-text">Please select an address</span>
                    </div>
                    <button class="expand-btn" id="expandAddressBtn" onclick="expandAddressSection()" style="display: none;">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
                <div class="section-content" id="addressContent">
                    <div id="addressList" class="address-list"></div>
                </div>
                <div class="address-summary" id="addressSummary" style="display: none;">
                    <div class="summary-content">
                        <strong>Selected Address:</strong>
                        <span id="summaryAddress"></span>
                    </div>
                </div>
            </section>

            <!-- Account Information Section -->
            <section class="pos-section account-section" id="accountSection" style="display: none;">
                <div class="section-header">
                    <h2><i class="fas fa-info-circle"></i> Account Information</h2>
                    <div class="section-actions">
                        <button class="btn btn-sm btn-secondary" onclick="toggleAccountSection()">
                            <i class="fas fa-eye"></i> <span id="accountToggleText">Hide</span>
                        </button>
                    </div>
                </div>
                <div class="section-content" id="accountContent">
                    <div class="account-details">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="detail-group">
                                    <h5>Customer Information</h5>
                                    <div id="accountCustomerDetails"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="detail-group">
                                    <h5>Custom Fields</h5>
                                    <div id="accountCustomFields"></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="detail-group">
                                    <h5>Address Custom Fields</h5>
                                    <div id="accountAddressFields"></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="detail-group">
                                    <h5>Fitter Notes</h5>
                                    <textarea id="fitterNotes" class="form-control" rows="3" placeholder="Enter fitter notes here..."></textarea>
                                    <button class="btn btn-primary mt-2" onclick="saveFitterNotes()">Save</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Products and Cart Container -->
            <div class="products-cart-container" id="productsCartContainer">
                <!-- Lock Overlay -->
                <div class="lock-overlay" id="lockOverlay">
                    <div class="lock-content">
                        <i class="fas fa-lock lock-icon"></i>
                        <h3>Please Complete Setup</h3>
                        <p>Select a customer and address to access products and cart</p>
                        <div class="requirements">
                            <div class="requirement" id="requireCustomer">
                                <i class="fas fa-times-circle"></i>
                                <span>Customer Selected</span>
                            </div>
                            <div class="requirement" id="requireAddress">
                                <i class="fas fa-times-circle"></i>
                                <span>Address Selected</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Products Section -->
                <section class="pos-section products-section">
                    <div class="section-header">
                        <h2><i class="fas fa-box"></i> Products</h2>
                        <div class="products-controls">
                            <div class="search-box">
                                <input type="text" id="productSearch" class="form-control" placeholder="Search products by name or SKU...">
                                <button class="btn btn-primary" onclick="searchProducts()">
                                    <i class="fas fa-search"></i> Search
                                </button>
                                <button class="btn btn-secondary" onclick="clearProductSearch()">
                                    <i class="fas fa-times"></i> Clear
                                </button>
                            </div>
                            <button class="btn btn-secondary" onclick="refreshProducts()">
                                <i class="fas fa-refresh"></i> Refresh
                            </button>
                        </div>
                    </div>
                    <div class="section-content">
                        <div id="productList" class="product-list"></div>
                        <div id="productPagination" class="product-pagination"></div>
                    </div>
                </section>

                <!-- Cart Section -->
                <section class="pos-section cart-section">
                    <div class="section-header">
                        <h2><i class="fas fa-shopping-cart"></i> Cart</h2>
                        <div class="cart-controls">
                            <div class="cart-type-selector">
                                <label for="cartType">Cart Type:</label>
                                <select id="cartType" class="form-control" onchange="updateCartType()">
                                    <option value="draft">Draft Order</option>
                                    <option value="manual">Manual Order</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="section-content">
                        <div id="cartItems" class="cart-items"></div>
                        <div class="cart-summary">
                            <div class="total-section">
                                <div class="total-line">
                                    <span>Subtotal:</span>
                                    <span id="cartSubtotal">$0.00</span>
                                </div>
                                <div class="total-line">
                                    <span>Tax:</span>
                                    <span id="cartTax">$0.00</span>
                                </div>
                                <div class="total-line total">
                                    <span>Total:</span>
                                    <span id="cartTotal">$0.00</span>
                                </div>
                            </div>
                            
                            <!-- Payment Method (for Manual Orders) -->
                            <div id="paymentMethodSection" class="payment-method-section" style="display: none;">
                                <h4>Payment Method</h4>
                                <select id="paymentMethod" class="form-control">
                                    <option value="cash">Cash</option>
                                    <option value="card">Credit/Debit Card</option>
                                    <option value="check">Check</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="cart-actions">
                                <button class="btn btn-secondary" onclick="clearCart()">
                                    <i class="fas fa-trash"></i> Clear Cart
                                </button>
                                
                                <!-- Draft Order Button -->
                                <button id="createDraftBtn" class="btn btn-success" onclick="createCart()" style="display: none;">
                                    <i class="fas fa-link"></i> Create Cart & Get URL
                                </button>
                                
                                <!-- Manual Order Button -->
                                <button id="createManualBtn" class="btn btn-primary" onclick="createManualOrder()" style="display: none;">
                                    <i class="fas fa-receipt"></i> Create Manual Order
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </main>

        <!-- Results Modal -->
        <div id="resultsModal" class="modal" style="display: none;">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="modalTitle">Results</h3>
                    <button class="close-btn" onclick="closeModal()">&times;</button>
                </div>
                <div class="modal-body" id="modalBody"></div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="closeModal()">Close</button>
                </div>
            </div>
        </div>

        <!-- Loading Overlay -->
        <div id="loadingOverlay" class="loading-overlay" style="display: none;">
            <div class="loading-content">
                <div class="loading-spinner"></div>
                <p>Processing...</p>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="assets/js/emergency_fix_simple.js"></script>
    <script src="assets/js/pos.js"></script>
    <script src="assets/js/minimal_session_clearing.js"></script>
    <!-- ALL AUTO-CLEARING SCRIPTS DISABLED TO PREVENT LOOPS -->
    <!-- <script src="assets/js/cache_management.js"></script> -->
    <!-- <script src="assets/js/simple_session_clearing.js"></script> -->
    <!-- <script src="assets/js/auto_session_clearing.js"></script> -->
</body>
</html>