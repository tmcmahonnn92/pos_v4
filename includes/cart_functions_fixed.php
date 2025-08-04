/**
 * FIXED: Enhanced Cart Creation with Address Isolation 
 * Prevents address contamination from manual BigCommerce orders
 */

// Add this to your existing cart_functions.php or create as a separate include

/**
 * Create BigCommerce cart with address contamination prevention
 * @param int|null $customer_id Customer ID for cart
 * @return array API response with cart data and redirect URLs
 */
function createBigCommerceCartWithLogin($customer_id = null) {
    logMessage("🔧 FIXED: Creating cart with address contamination prevention");
    
    if (empty($_SESSION['cart'])) {
        return errorResponse('Cart is empty');
    }
    
    // STEP 1: Validate customer and address selection
    if (!$customer_id || !isset($_SESSION['selected_customer']['selected_address'])) {
        return errorResponse('Customer or address not properly selected');
    }
    
    $selected_address = $_SESSION['selected_customer']['selected_address'];
    $customer_data = $_SESSION['selected_customer']['customer_data'] ?? [];
    
    // STEP 2: Force fresh address data if session is older than 5 minutes
    $session_age = time() - ($_SESSION['selected_customer']['fetched_at'] ?? 0);
    if ($session_age > 300) { // 5 minutes
        logMessage("🔄 Session data is stale ($session_age seconds) - forcing refresh");
        
        // Clear stale data
        unset($_SESSION['selected_customer']);
        
        return errorResponse('Session data is stale. Please re-select customer and address.', [
            'action_required' => 'reselect_customer',
            'reason' => 'stale_session'
        ]);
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
    
    // STEP 4: Create isolated address (prevent contamination)
    $isolated_address = [
        'first_name' => $selected_address['first_name'] ?? '',
        'last_name' => $selected_address['last_name'] ?? '',
        'company' => $selected_address['company'] ?? '',
        'address1' => $selected_address['address1'] ?? '',
        'address2' => $selected_address['address2'] ?? '',
        'city' => $selected_address['city'] ?? '',
        'state_or_province' => $selected_address['state'] ?? '',
        'postal_code' => $selected_address['zip'] ?? '',
        'country_code' => $selected_address['country'] ?? 'GB',
        'phone' => $selected_address['phone'] ?? '',
        'email' => $customer_data['email'] ?? ''
    ];
    
    // Add custom fields with contamination prevention
    if (isset($selected_address['form_fields']) && is_array($selected_address['form_fields'])) {
        $clean_form_fields = [];
        foreach ($selected_address['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty(trim($field['value']))) {
                $clean_form_fields[] = [
                    'name' => trim($field['name']),
                    'value' => trim($field['value'])
                ];
            }
        }
        if (!empty($clean_form_fields)) {
            $isolated_address['form_fields'] = $clean_form_fields;
        }
    }
    
    logMessage("🔒 Using isolated address: " . $isolated_address['first_name'] . " " . $isolated_address['last_name'] . 
               " at " . $isolated_address['address1'] . ", " . $isolated_address['city']);
    
    // STEP 5: Create cart data with cache-busting timestamp
    $cart_data = [
        'line_items' => $line_items,
        'customer_id' => intval($customer_id),
        'billing_address' => $isolated_address,
        'shipping_addresses' => [$isolated_address],
        '_created_at' => time(), // Add timestamp to prevent caching
        '_source' => 'pos_system_v15' // Identify source
    ];
    
    logMessage("🚀 Creating cart with isolated data: " . json_encode($cart_data, JSON_PRETTY_PRINT));
    
    // STEP 6: Make API call with cache-busting headers
    $cart_url = API_BASE_V3 . "carts?include=redirect_urls&_t=" . time() . "&_pos_source=isolated";
    
    $headers = [
        'X-Auth-Token: ' . ACCESS_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json',
        'Cache-Control: no-cache, no-store, must-revalidate',
        'Pragma: no-cache',
        'Expires: 0',
        'X-Requested-At: ' . time(),
        'X-POS-Version: v15-fixed'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $cart_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($cart_data));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, true); // Force fresh connection
    curl_setopt($ch, CURLOPT_FORBID_REUSE, true);  // Don't reuse connection
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        logMessage("❌ Cart creation cURL error: $error");
        return errorResponse("Network error: $error");
    }
    
    $decodedResponse = json_decode($response, true);
    logMessage("📨 Cart API response (HTTP $httpCode): " . json_encode($decodedResponse, JSON_PRETTY_PRINT));
    
    if ($httpCode >= 200 && $httpCode < 300 && isset($decodedResponse['data']['id'])) {
        // SUCCESS - Clear cart but keep customer data for potential re-use
        $_SESSION['cart'] = [];
        
        $cart_response = $decodedResponse['data'];
        
        // STEP 7: Generate customer login URL
        $response_data = [
            'cart_id' => $cart_response['id'],
            'checkout_url' => $cart_response['redirect_urls']['checkout_url'] ?? null,
            'embedded_checkout_url' => $cart_response['redirect_urls']['embedded_checkout_url'] ?? null,
            'address_isolation_success' => true,
            'timestamp' => time()
        ];
        
        // Generate JWT login URL if customer is provided
        if ($customer_id && function_exists('generateBigCommerceJWT')) {
            $checkout_url = $response_data['checkout_url'];
            if ($checkout_url) {
                $jwt_token = generateBigCommerceJWT(CLIENT_ID, CLIENT_SECRET, STORE_HASH, $customer_id, $checkout_url);
                if ($jwt_token && is_string($jwt_token)) {
                    $login_url = "https://store-" . STORE_HASH . ".mybigcommerce.com/login/token/" . $jwt_token;
                    $response_data['login_url'] = $login_url;
                    $response_data['jwt_token'] = $jwt_token;
                    logMessage("✅ Generated customer login URL successfully");
                }
            }
        }
        
        logMessage("✅ Cart created successfully with address isolation");
        return successResponse($response_data);
    } else {
        logMessage("❌ Cart creation failed with HTTP code $httpCode");
        return errorResponse("Cart creation failed (HTTP $httpCode)", [
            'http_code' => $httpCode,
            'response' => $decodedResponse,
            'headers_sent' => $headers
        ]);
    }
}

/**
 * Add custom fields to cart data with contamination prevention
 * @param array $cart_data Existing cart data
 * @param array|null $customer_data Customer data
 * @param array|null $selected_address Selected address data  
 * @return array Enhanced cart data
 */
function addCustomFieldsToCartData($cart_data, $customer_data = null, $selected_address = null) {
    logMessage("🔧 Adding custom fields with contamination prevention");
    
    // Only process if we have a selected address with form fields
    if ($selected_address && isset($selected_address['form_fields']) && is_array($selected_address['form_fields'])) {
        $processed_fields = [];
        
        foreach ($selected_address['form_fields'] as $field) {
            if (is_array($field) && isset($field['name']) && isset($field['value'])) {
                $field_name = trim($field['name']);
                $field_value = is_array($field['value']) ? implode(', ', $field['value']) : trim($field['value']);
                
                // Only add non-empty values
                if (!empty($field_name) && !empty($field_value)) {
                    $processed_fields[] = [
                        'name' => $field_name,
                        'value' => $field_value
                    ];
                }
            }
        }
        
        // Add to billing address if present
        if (isset($cart_data['billing_address']) && !empty($processed_fields)) {
            $cart_data['billing_address']['form_fields'] = $processed_fields;
        }
        
        // Add to shipping addresses if present  
        if (isset($cart_data['shipping_addresses']) && is_array($cart_data['shipping_addresses'])) {
            foreach ($cart_data['shipping_addresses'] as &$shipping_address) {
                if (!empty($processed_fields)) {
                    $shipping_address['form_fields'] = $processed_fields;
                }
            }
        }
        
        logMessage("✅ Added " . count($processed_fields) . " custom fields to cart data");
    }
    
    return $cart_data;
}

/**
 * Map address for Carts API with field validation
 * @param array $address Raw address data
 * @return array|null Mapped address or null if invalid
 */
function mapAddressForCartsAPI($address) {
    if (!$address || !is_array($address)) {
        logMessage("❌ Invalid address data provided to mapAddressForCartsAPI");
        return null;
    }
    
    // Required field validation
    $required_fields = ['first_name', 'last_name', 'city'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (empty(trim($address[$field] ?? ''))) {
            $missing_fields[] = $field;
        }
    }
    
    if (!empty($missing_fields)) {
        logMessage("❌ Missing required address fields: " . implode(', ', $missing_fields));
        return null;
    }
    
    // Map with explicit field assignments to prevent contamination
    $mapped_address = [
        'first_name' => trim($address['first_name']),
        'last_name' => trim($address['last_name']),
        'company' => trim($address['company'] ?? ''),
        'address1' => trim($address['address1'] ?? $address['street_1'] ?? ''),
        'address2' => trim($address['address2'] ?? $address['street_2'] ?? ''),
        'city' => trim($address['city']),
        'state_or_province' => trim($address['state'] ?? $address['state_or_province'] ?? ''),
        'postal_code' => trim($address['zip'] ?? $address['postal_code'] ?? ''),
        'country_code' => trim($address['country'] ?? $address['country_code'] ?? 'GB'),
        'phone' => trim($address['phone'] ?? ''),
        'email' => trim($address['email'] ?? '')
    ];
    
    // Add form fields if present
    if (isset($address['form_fields']) && is_array($address['form_fields'])) {
        $clean_form_fields = [];
        foreach ($address['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty(trim($field['value']))) {
                $clean_form_fields[] = [
                    'name' => trim($field['name']),
                    'value' => trim($field['value'])
                ];
            }
        }
        if (!empty($clean_form_fields)) {
            $mapped_address['form_fields'] = $clean_form_fields;
        }
    }
    
    logMessage("✅ Address mapped successfully: " . $mapped_address['first_name'] . " " . $mapped_address['last_name']);
    return $mapped_address;
}

?>
