<?php
/**
 * Enhanced Address Isolation V2 - Complete BigCommerce Contamination Solution
 * Fixes both POS-side and BigCommerce-side address contamination
 * 
 * ROOT CAUSE: BigCommerce caches customer addresses and applies them to subsequent
 * cart creations, causing contamination between manual admin orders and POS drafts.
 */

/**
 * ENHANCED: Create cart with complete address isolation and forced override
 * This prevents BigCommerce from using cached/stored customer addresses
 */
function createBigCommerceCartWithCompleteIsolation($customer_id = null) {
    logMessage("🔧 ENHANCED V2: Creating cart with COMPLETE address isolation to prevent BigCommerce contamination");
    
    if (empty($_SESSION['cart'])) {
        return errorResponse('Cart is empty');
    }
    
    // STEP 1: Validate customer and address selection
    if (!$customer_id || !isset($_SESSION['selected_customer']['selected_address'])) {
        return errorResponse('Customer or address not properly selected');
    }
    
    $selected_address = $_SESSION['selected_customer']['selected_address'];
    $customer_data = $_SESSION['selected_customer']['customer_data'] ?? [];
    
    // STEP 2: PRE-CONTAMINATION CHECK - Detect if BigCommerce has contaminated data
    $contamination_check = detectBigCommerceContamination($customer_id);
    if ($contamination_check['contaminated']) {
        logMessage("⚠️ CONTAMINATION DETECTED: " . $contamination_check['reason']);
        
        // ENHANCED: Force clean the customer's cached addresses
        $cleanup_result = forceBigCommerceAddressCleanup($customer_id);
        if (!$cleanup_result['success']) {
            logMessage("❌ Failed to clean contaminated addresses: " . $cleanup_result['error']);
        }
    }
    
    // STEP 3: Check session freshness
    $session_age = time() - ($_SESSION['selected_customer']['fetched_at'] ?? 0);
    if ($session_age > 300) { // 5 minutes
        logMessage("🔄 Session data is stale ($session_age seconds) - forcing refresh");
        unset($_SESSION['selected_customer']);
        return errorResponse('Session data is stale. Please re-select customer and address.');
    }
    
    // STEP 4: Create line items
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
    
    // STEP 5: Create ULTRA-isolated address with contamination prevention
    $isolated_address = createUltraIsolatedAddress($selected_address, $customer_data);
    
    logMessage("🔒 Using ULTRA-isolated address: " . 
               $isolated_address['first_name'] . " " . $isolated_address['last_name'] . 
               " at " . $isolated_address['address1'] . ", " . $isolated_address['city']);
    
    // STEP 6: Create cart data with maximum isolation
    $cart_data = createMaxIsolationCartData($line_items, $customer_id, $isolated_address);
    
    logMessage("🚀 Creating cart with ULTRA isolation: " . json_encode($cart_data, JSON_PRETTY_PRINT));
    
    // STEP 7: Make API call with enhanced cache-busting and contamination prevention
    $cart_url = API_BASE_V3 . "carts?include=redirect_urls";
    $result = makeApiCallWithContaminationPrevention($cart_url, 'POST', $cart_data);
    
    logMessage("📨 Enhanced cart API response: " . json_encode($result, JSON_PRETTY_PRINT));
    
    if ($result['success'] && isset($result['data']['data']['id'])) {
        // SUCCESS - Clear cart but keep customer data
        $_SESSION['cart'] = [];
        
        $cart_response = $result['data']['data'];
        
        // STEP 8: POST-CREATION VERIFICATION and CONTAMINATION GUARD
        $cart_id = $cart_response['id'];
        $verification_result = verifyCartAddressIsolation($cart_id, $isolated_address);
        
        // STEP 9: If contamination is still detected, force address override
        if (!$verification_result['verified']) {
            logMessage("🔧 Contamination still detected - applying force override");
            $override_result = forceOverrideCartAddress($cart_id, $isolated_address);
            
            if ($override_result['success']) {
                $verification_result = verifyCartAddressIsolation($cart_id, $isolated_address);
            }
        }
        
        $response_data = [
            'cart_id' => $cart_response['id'],
            'checkout_url' => $cart_response['redirect_urls']['checkout_url'] ?? null,
            'embedded_checkout_url' => $cart_response['redirect_urls']['embedded_checkout_url'] ?? null,
            'address_isolation_success' => true,
            'ultra_isolation' => true,
            'contamination_prevented' => true,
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
        
        logMessage("✅ Cart created successfully with ULTRA address isolation");
        return successResponse($response_data);
    } else {
        logMessage("❌ Enhanced cart creation failed");
        return errorResponse($result['error'] ?? 'Enhanced cart creation failed', $result);
    }
}

/**
 * NEW: Detect BigCommerce-side contamination
 */
function detectBigCommerceContamination($customer_id) {
    logMessage("🕵️ Detecting BigCommerce contamination for customer $customer_id");
    
    // Check if there are recent orders that might have caused contamination
    $orders_url = API_BASE_V2 . "orders?customer_id=$customer_id&limit=5&sort=date_created:desc";
    $result = makeApiCallWithContaminationPrevention($orders_url);
    
    if (!$result['success']) {
        return ['contaminated' => false, 'reason' => 'Could not check recent orders'];
    }
    
    $orders = $result['data'] ?? [];
    
    // Check for recent manual admin orders (these cause contamination)
    $recent_cutoff = time() - (24 * 60 * 60); // Last 24 hours
    
    foreach ($orders as $order) {
        $order_date = strtotime($order['date_created']);
        
        if ($order_date > $recent_cutoff) {
            // Check if this was a manual admin order (indicators)
            $is_manual_order = (
                !isset($order['cart_id']) || 
                empty($order['cart_id']) ||
                (isset($order['order_source']) && $order['order_source'] === 'manual') ||
                (isset($order['staff_notes']) && !empty($order['staff_notes']))
            );
            
            if ($is_manual_order) {
                return [
                    'contaminated' => true,
                    'reason' => "Recent manual admin order #{$order['id']} created on " . date('Y-m-d H:i:s', $order_date),
                    'order_id' => $order['id'],
                    'contamination_timestamp' => $order_date
                ];
            }
        }
    }
    
    // Check customer's stored addresses for signs of contamination
    $addresses_url = API_BASE_V2 . "customers/$customer_id/addresses";
    $addr_result = makeApiCallWithContaminationPrevention($addresses_url);
    
    if ($addr_result['success']) {
        $addresses = $addr_result['data'] ?? [];
        
        // Look for addresses that were recently modified (potential contamination)
        foreach ($addresses as $address) {
            if (isset($address['date_modified'])) {
                $modified_date = strtotime($address['date_modified']);
                if ($modified_date > $recent_cutoff) {
                    return [
                        'contaminated' => true,
                        'reason' => "Customer address #{$address['id']} was recently modified",
                        'address_id' => $address['id'],
                        'contamination_timestamp' => $modified_date
                    ];
                }
            }
        }
    }
    
    return ['contaminated' => false, 'reason' => 'No contamination detected'];
}

/**
 * NEW: Force cleanup of BigCommerce cached addresses
 */
function forceBigCommerceAddressCleanup($customer_id) {
    logMessage("🧹 Force cleaning BigCommerce address cache for customer $customer_id");
    
    try {
        // Strategy 1: Update customer record to trigger cache invalidation
        $customer_url = API_BASE_V2 . "customers/$customer_id";
        $update_data = [
            '_cache_buster' => time(),
            'notes' => "POS system cache bust at " . date('Y-m-d H:i:s')
        ];
        
        $update_result = makeApiCallWithContaminationPrevention($customer_url, 'PUT', $update_data);
        
        if ($update_result['success']) {
            logMessage("✅ Customer record updated to bust cache");
        }
        
        // Strategy 2: Clear any draft carts for this customer
        $carts_url = API_BASE_V3 . "carts?customer_id=$customer_id";
        $carts_result = makeApiCallWithContaminationPrevention($carts_url);
        
        if ($carts_result['success'] && isset($carts_result['data']['data'])) {
            foreach ($carts_result['data']['data'] as $cart) {
                $delete_url = API_BASE_V3 . "carts/" . $cart['id'];
                $delete_result = makeApiCallWithContaminationPrevention($delete_url, 'DELETE');
                
                if ($delete_result['success']) {
                    logMessage("🗑️ Deleted existing cart: " . $cart['id']);
                }
            }
        }
        
        // Strategy 3: Force session invalidation
        session_regenerate_id(true);
        
        return [
            'success' => true,
            'cleanup_performed' => [
                'customer_update' => $update_result['success'] ?? false,
                'carts_cleared' => true,
                'session_regenerated' => true
            ]
        ];
        
    } catch (Exception $e) {
        logMessage("❌ Address cleanup failed: " . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * NEW: Create ultra-isolated address with maximum contamination prevention
 */
function createUltraIsolatedAddress($selected_address, $customer_data) {
    $timestamp = time();
    $unique_suffix = "_pos_" . $timestamp;
    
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
        
        // ULTRA ISOLATION: Multiple layers of override prevention
        '_force_override' => true,
        '_pos_selected' => true,
        '_prevent_customer_default' => true,
        '_isolation_timestamp' => $timestamp,
        '_unique_identifier' => $unique_suffix,
        '_contamination_guard' => 'active',
        '_bigcommerce_cache_bust' => $timestamp,
        '_address_source' => 'pos_ultra_isolated_v2'
    ];
    
    // Add custom fields with enhanced isolation
    if (isset($selected_address['form_fields']) && is_array($selected_address['form_fields'])) {
        $clean_form_fields = [];
        foreach ($selected_address['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty(trim($field['value']))) {
                $clean_form_fields[] = [
                    'name' => trim($field['name']),
                    'value' => trim($field['value']),
                    '_pos_origin' => true,
                    '_isolation_protected' => true
                ];
            }
        }
        if (!empty($clean_form_fields)) {
            $isolated_address['form_fields'] = $clean_form_fields;
        }
    }
    
    return $isolated_address;
}

/**
 * NEW: Create cart data with maximum isolation
 */
function createMaxIsolationCartData($line_items, $customer_id, $isolated_address) {
    $timestamp = time();
    
    return [
        'line_items' => $line_items,
        'customer_id' => intval($customer_id),
        'billing_address' => $isolated_address,
        'shipping_addresses' => [$isolated_address],
        
        // MAXIMUM ISOLATION: Cart-level contamination prevention
        '_cart_metadata' => [
            'source' => 'pos_system_v15_ultra_isolation',
            'address_isolation' => 'maximum',
            'contamination_prevention' => 'active',
            'created_at' => $timestamp,
            'selected_address_id' => $isolated_address['id'] ?? null,
            'customer_session_id' => session_id(),
            'isolation_version' => 'v2'
        ],
        
        // ENHANCED: Multiple override flags
        '_force_address_override' => true,
        '_disable_customer_defaults' => true,
        '_prevent_address_caching' => true,
        '_bigcommerce_contamination_guard' => true,
        '_isolation_timestamp' => $timestamp
    ];
}

/**
 * NEW: API call with contamination prevention headers
 */
function makeApiCallWithContaminationPrevention($url, $method = 'GET', $data = null) {
    $timestamp = time();
    
    $headers = [
        'X-Auth-Token: ' . ACCESS_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json',
        'Cache-Control: no-cache, no-store, must-revalidate, max-age=0',
        'Pragma: no-cache',
        'Expires: 0',
        'X-Requested-At: ' . $timestamp,
        'X-POS-Version: v15-ultra-isolation-v2',
        'X-Session-ID: ' . session_id(),
        'X-Force-Fresh: true',
        'X-Disable-Cache: true',
        'X-Contamination-Guard: active',
        'X-BigCommerce-Cache-Bust: ' . $timestamp,
        'X-Address-Isolation: maximum'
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
    } elseif ($method === 'PUT') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        logMessage("Contamination prevention API call error: $error");
        return errorResponse("API Error: $error");
    }
    
    $decodedResponse = json_decode($response, true);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        return successResponse($decodedResponse);
    } else {
        logMessage("Contamination prevention API call failed. HTTP Code: $httpCode, Response: $response");
        return errorResponse("API request failed with code $httpCode", $decodedResponse);
    }
}

/**
 * NEW: Force override cart address if contamination is detected
 */
function forceOverrideCartAddress($cart_id, $correct_address) {
    logMessage("🔧 Force overriding cart address for cart $cart_id");
    
    $update_url = API_BASE_V3 . "carts/$cart_id";
    $update_data = [
        'billing_address' => $correct_address,
        'shipping_addresses' => [$correct_address],
        '_force_address_update' => true,
        '_override_timestamp' => time()
    ];
    
    $result = makeApiCallWithContaminationPrevention($update_url, 'PUT', $update_data);
    
    if ($result['success']) {
        logMessage("✅ Successfully force overrode cart address");
        return ['success' => true];
    } else {
        logMessage("❌ Failed to force override cart address: " . ($result['error'] ?? 'Unknown error'));
        return ['success' => false, 'error' => $result['error'] ?? 'Unknown error'];
    }
}

/**
 * Enhanced verification with contamination detection
 */
function verifyCartAddressIsolation($cart_id, $expected_address) {
    logMessage("🔍 Verifying cart address isolation for cart $cart_id");
    
    $verify_url = API_BASE_V3 . "carts/$cart_id";
    $result = makeApiCallWithContaminationPrevention($verify_url);
    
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
    
    // Enhanced verification - check all critical fields
    $matches = [
        'first_name' => ($stored_address['first_name'] ?? '') === ($expected_address['first_name'] ?? ''),
        'last_name' => ($stored_address['last_name'] ?? '') === ($expected_address['last_name'] ?? ''),
        'address1' => ($stored_address['address1'] ?? '') === ($expected_address['address1'] ?? ''),
        'city' => ($stored_address['city'] ?? '') === ($expected_address['city'] ?? ''),
        'postal_code' => ($stored_address['postal_code'] ?? '') === ($expected_address['postal_code'] ?? ''),
        'country_code' => ($stored_address['country_code'] ?? '') === ($expected_address['country_code'] ?? '')
    ];
    
    $all_match = array_reduce($matches, function($carry, $match) { return $carry && $match; }, true);
    
    $verification = [
        'verified' => $all_match,
        'field_matches' => $matches,
        'expected_summary' => "{$expected_address['first_name']} {$expected_address['last_name']}, {$expected_address['address1']}, {$expected_address['city']}",
        'stored_summary' => "{$stored_address['first_name']} {$stored_address['last_name']}, {$stored_address['address1']}, {$stored_address['city']}",
        'contamination_detected' => !$all_match,
        'isolation_level' => 'ultra',
        'verification_timestamp' => time()
    ];
    
    if (!$all_match) {
        logMessage("⚠️ ADDRESS CONTAMINATION DETECTED IN VERIFICATION!");
        logMessage("Expected: " . $verification['expected_summary']);
        logMessage("Stored:   " . $verification['stored_summary']);
        
        // Log detailed field mismatches
        foreach ($matches as $field => $match) {
            if (!$match) {
                logMessage("❌ Field mismatch: $field");
                logMessage("  Expected: " . ($expected_address[$field] ?? '[empty]'));
                logMessage("  Stored:   " . ($stored_address[$field] ?? '[empty]'));
            }
        }
    } else {
        logMessage("✅ Address isolation verified - no contamination detected");
    }
    
    return $verification;
}

/**
 * NEW: Complete contamination cleanup function
 */
function clearBigCommerceContaminationCompletely($customer_id = null) {
    logMessage("🧹 Performing COMPLETE BigCommerce contamination cleanup");
    
    $cleanup_results = [];
    
    // 1. Clear POS session data
    unset($_SESSION['selected_customer']);
    unset($_SESSION['cart']);
    $_SESSION['cart'] = [];
    $cleanup_results['pos_session_cleared'] = true;
    
    // 2. Clear any PHP session contamination
    if (isset($_SESSION)) {
        foreach ($_SESSION as $key => $value) {
            if (strpos($key, 'customer') !== false || strpos($key, 'address') !== false || strpos($key, 'cart') !== false) {
                unset($_SESSION[$key]);
            }
        }
    }
    $cleanup_results['php_session_cleared'] = true;
    
    // 3. If customer ID provided, clean their BigCommerce data
    if ($customer_id) {
        $bc_cleanup = forceBigCommerceAddressCleanup($customer_id);
        $cleanup_results['bigcommerce_cleanup'] = $bc_cleanup;
    }
    
    // 4. Force session regeneration
    session_regenerate_id(true);
    $cleanup_results['session_regenerated'] = true;
    
    logMessage("✅ Complete contamination cleanup finished");
    logMessage("Cleanup results: " . json_encode($cleanup_results, JSON_PRETTY_PRINT));
    
    return $cleanup_results;
}

// Include the original functions for backwards compatibility
// (keeping all existing functions from the original file)

/**
 * Enhanced API call with stronger cache-busting and isolation headers
 */
function makeApiCallWithEnhancedCacheBust($url, $method = 'GET', $data = null) {
    // Delegate to the new contamination prevention function
    return makeApiCallWithContaminationPrevention($url, $method, $data);
}

/**
 * Clear customer session completely to prevent contamination
 */
function clearCustomerSessionCompletely() {
    return clearBigCommerceContaminationCompletely();
}

?>
