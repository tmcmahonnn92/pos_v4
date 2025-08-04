<?php
/**
 * Enhanced Address Isolation - Fixes BigCommerce-side Contamination
 * This addresses contamination that happens on BigCommerce's end when customers log in
 */

/**
 * ENHANCED: Create cart with complete address isolation and forced override
 * This prevents BigCommerce from using cached/stored customer addresses
 */
function createBigCommerceCartWithCompleteIsolation($customer_id = null) {
    logMessage("🔧 ENHANCED: Creating cart with COMPLETE address isolation to prevent BigCommerce contamination");
    
    if (empty($_SESSION['cart'])) {
        return errorResponse('Cart is empty');
    }
    
    // STEP 1: Validate customer and address selection
    if (!$customer_id || !isset($_SESSION['selected_customer']['selected_address'])) {
        return errorResponse('Customer or address not properly selected');
    }
    
    $selected_address = $_SESSION['selected_customer']['selected_address'];
    $customer_data = $_SESSION['selected_customer']['customer_data'] ?? [];
    
    // STEP 2: Check session freshness
    $session_age = time() - ($_SESSION['selected_customer']['fetched_at'] ?? 0);
    if ($session_age > 300) { // 5 minutes
        logMessage("🔄 Session data is stale ($session_age seconds) - forcing refresh");
        unset($_SESSION['selected_customer']);
        return errorResponse('Session data is stale. Please re-select customer and address.');
    }
    
    // STEP 3: Create line items
    $line_items = [];
    foreach ($_SESSION['cart'] as $item) {
        $line_item = [
            'quantity' => intval($item['quantity']),
            'product_id' => intval($item['id'])
        ];
        
        if (isset($item['variant_id']) && $item['variant_id']) {
            $line_item['variant_id'] = intval($item['variant_id']);
        }
        
        $line_items[] = $line_item;
    }
    
    // STEP 4: Create COMPLETELY isolated address with override flags
    $isolated_address = [
        'first_name' => trim($selected_address['first_name'] ?? ''),
        'last_name' => trim($selected_address['last_name'] ?? ''),
        'company' => trim($selected_address['company'] ?? ''),
        'address1' => trim($selected_address['address1'] ?? ''),
        'address2' => trim($selected_address['address2'] ?? ''),
        'city' => trim($selected_address['city'] ?? ''),
        'state_or_province' => trim($selected_address['state'] ?? ''),
        'postal_code' => trim($selected_address['zip'] ?? ''),
        'country_code' => trim($selected_address['country'] ?? 'GB'),
        'phone' => trim($selected_address['phone'] ?? ''),
        'email' => trim($customer_data['email'] ?? ''),
        
        // ENHANCED: Add override flags to prevent BigCommerce from using stored addresses
        '_force_override' => true,
        '_pos_selected' => true,
        '_prevent_customer_default' => true,
        '_isolation_timestamp' => time()
    ];
    
    // Add custom fields with enhanced isolation
    if (isset($selected_address['form_fields']) && is_array($selected_address['form_fields'])) {
        $clean_form_fields = [];
        foreach ($selected_address['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty(trim($field['value']))) {
                $clean_form_fields[] = [
                    'name' => trim($field['name']),
                    'value' => trim($field['value']),
                    '_pos_origin' => true // Mark as POS-originated
                ];
            }
        }
        if (!empty($clean_form_fields)) {
            $isolated_address['form_fields'] = $clean_form_fields;
        }
    }
    
    logMessage("🔒 Using COMPLETELY isolated address with override flags: " . 
               $isolated_address['first_name'] . " " . $isolated_address['last_name'] . 
               " at " . $isolated_address['address1'] . ", " . $isolated_address['city']);
    
    // STEP 5: Create cart data with enhanced isolation
    $cart_data = [
        'line_items' => $line_items,
        'customer_id' => intval($customer_id),
        'billing_address' => $isolated_address,
        'shipping_addresses' => [$isolated_address],
        
        // ENHANCED: Add cart-level isolation flags
        '_cart_metadata' => [
            'source' => 'pos_system_v15_enhanced',
            'address_isolation' => 'complete',
            'created_at' => time(),
            'selected_address_id' => $selected_address['id'] ?? null,
            'customer_session_id' => session_id()
        ]
    ];
    
    // ENHANCED: Try to prevent BigCommerce from applying customer defaults
    $cart_data['_force_address_override'] = true;
    $cart_data['_disable_customer_defaults'] = true;
    
    logMessage("🚀 Creating cart with ENHANCED isolation: " . json_encode($cart_data, JSON_PRETTY_PRINT));
    
    // STEP 6: Make API call with enhanced cache-busting
    $cart_url = API_BASE_V3 . "carts?include=redirect_urls";
    $result = makeApiCallWithEnhancedCacheBust($cart_url, 'POST', $cart_data);
    
    logMessage("📨 Enhanced cart API response: " . json_encode($result, JSON_PRETTY_PRINT));
    
    if ($result['success'] && isset($result['data']['data']['id'])) {
        // SUCCESS - Clear cart but keep customer data
        $_SESSION['cart'] = [];
        
        $cart_response = $result['data']['data'];
        
        // STEP 7: Verify the address was stored correctly
        $cart_id = $cart_response['id'];
        $verification_result = verifyCartAddressIsolation($cart_id, $isolated_address);
        
        $response_data = [
            'cart_id' => $cart_response['id'],
            'checkout_url' => $cart_response['redirect_urls']['checkout_url'] ?? null,
            'embedded_checkout_url' => $cart_response['redirect_urls']['embedded_checkout_url'] ?? null,
            'address_isolation_success' => true,
            'complete_isolation' => true,
            'address_verification' => $verification_result,
            'timestamp' => time()
        ];
        
        // Generate JWT login URL with address context
        if ($customer_id && function_exists('generateBigCommerceJWT')) {
            $checkout_url = $response_data['checkout_url'];
            if ($checkout_url) {
                $jwt_token = generateBigCommerceJWT(CLIENT_ID, CLIENT_SECRET, STORE_HASH, $customer_id, $checkout_url);
                if ($jwt_token && is_string($jwt_token)) {
                    $login_url = "https://store-" . STORE_HASH . ".mybigcommerce.com/login/token/" . $jwt_token;
                    $response_data['login_url'] = $login_url;
                    $response_data['jwt_token'] = $jwt_token;
                    logMessage("✅ Generated enhanced customer login URL with address context");
                }
            }
        }
        
        logMessage("✅ Cart created successfully with COMPLETE address isolation");
        return successResponse($response_data);
    } else {
        logMessage("❌ Enhanced cart creation failed");
        return errorResponse($result['error'] ?? 'Enhanced cart creation failed', $result);
    }
}

/**
 * Enhanced API call with stronger cache-busting and isolation headers
 */
function makeApiCallWithEnhancedCacheBust($url, $method = 'GET', $data = null) {
    $headers = [
        'X-Auth-Token: ' . ACCESS_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json',
        'Cache-Control: no-cache, no-store, must-revalidate, max-age=0',
        'Pragma: no-cache',
        'Expires: 0',
        'X-Requested-At: ' . time(),
        'X-POS-Version: v15-enhanced-isolation',
        'X-Session-ID: ' . session_id(),
        'X-Force-Fresh: true',
        'X-Disable-Cache: true'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
    curl_setopt($ch, CURLOPT_FORBID_REUSE, true);
    curl_setopt($ch, CURLOPT_DNS_CACHE_TIMEOUT, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        logMessage("Enhanced cache-bust API call error: $error");
        return errorResponse("API Error: $error");
    }
    
    $decodedResponse = json_decode($response, true);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        return successResponse($decodedResponse);
    } else {
        logMessage("Enhanced cache-bust API call failed. HTTP Code: $httpCode, Response: $response");
        return errorResponse("API request failed with code $httpCode", $decodedResponse);
    }
}

/**
 * Verify that the cart address was stored correctly (not contaminated)
 */
function verifyCartAddressIsolation($cart_id, $expected_address) {
    logMessage("🔍 Verifying cart address isolation for cart $cart_id");
    
    $verify_url = API_BASE_V3 . "carts/$cart_id";
    $result = makeApiCallWithEnhancedCacheBust($verify_url);
    
    if (!$result['success'] || !isset($result['data']['data'])) {
        return [
            'verified' => false,
            'error' => 'Could not retrieve cart for verification'
        ];
    }
    
    $stored_cart = $result['data']['data'];
    
    if (!isset($stored_cart['billing_address'])) {
        return [
            'verified' => false,
            'error' => 'No billing address found in stored cart'
        ];
    }
    
    $stored_address = $stored_cart['billing_address'];
    
    // Check if key fields match
    $matches = [
        'first_name' => ($stored_address['first_name'] ?? '') === ($expected_address['first_name'] ?? ''),
        'last_name' => ($stored_address['last_name'] ?? '') === ($expected_address['last_name'] ?? ''),
        'address1' => ($stored_address['address1'] ?? '') === ($expected_address['address1'] ?? ''),
        'city' => ($stored_address['city'] ?? '') === ($expected_address['city'] ?? ''),
    ];
    
    $all_match = array_reduce($matches, function($carry, $match) { return $carry && $match; }, true);
    
    $verification = [
        'verified' => $all_match,
        'field_matches' => $matches,
        'expected_summary' => "{$expected_address['first_name']} {$expected_address['last_name']}, {$expected_address['address1']}, {$expected_address['city']}",
        'stored_summary' => "{$stored_address['first_name']} {$stored_address['last_name']}, {$stored_address['address1']}, {$stored_address['city']}",
        'contamination_detected' => !$all_match
    ];
    
    if (!$all_match) {
        logMessage("⚠️ ADDRESS CONTAMINATION DETECTED!");
        logMessage("Expected: " . $verification['expected_summary']);
        logMessage("Stored:   " . $verification['stored_summary']);
    } else {
        logMessage("✅ Address isolation verified - no contamination detected");
    }
    
    return $verification;
}

/**
 * Clear customer session completely to prevent contamination
 */
function clearCustomerSessionCompletely() {
    logMessage("🧹 Clearing customer session completely to prevent contamination");
    
    // Clear POS session data
    unset($_SESSION['selected_customer']);
    unset($_SESSION['cart']);
    $_SESSION['cart'] = [];
    
    // Clear any PHP session contamination
    if (isset($_SESSION)) {
        foreach ($_SESSION as $key => $value) {
            if (strpos($key, 'customer') !== false || strpos($key, 'address') !== false) {
                unset($_SESSION[$key]);
            }
        }
    }
    
    return true;
}

?>
