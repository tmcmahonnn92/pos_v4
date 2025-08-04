<?php
/**
 * Enhanced Cart Functions - with Address Validation and Debugging
 * Contains functions for cart management and operations with comprehensive error handling
 */

/**
 * Initialize cart session
 */
function initializeCart() {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }
    logMessage("Session ID: " . session_id());
    logMessage("Cart initialized with " . count($_SESSION['cart']) . " items");
}

/**
 * Add item to cart - Compatible with POS
 * @param int $product_id Product ID
 * @param string $name Product name  
 * @param float $price Product price
 * @param string $sku Product SKU
 * @param int $quantity Quantity to add
 * @param float $original_price Original product price (for pricing comparison)
 * @param float $customer_price Customer-specific price
 * @return bool Success status
 */
function addToCart($product_id, $name, $price, $sku, $quantity = 1, $original_price = null, $customer_price = null) {
    try {
        // Initialize cart if needed
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array();
        }
        
        $item = array(
            'id' => intval($product_id),
            'name' => $name,
            'price' => floatval($price),
            'quantity' => intval($quantity),
            'sku' => $sku,
            'original_price' => $original_price ? floatval($original_price) : floatval($price),
            'customer_price' => $customer_price ? floatval($customer_price) : floatval($price)
        );
        
        $_SESSION['cart'][] = $item;
        
        logMessage("Added to cart: Product ID $product_id, Name: $name, Price: $price, Quantity: $quantity");
        logMessage("Cart now has " . count($_SESSION['cart']) . " items");
        
        return true;
        
    } catch (Exception $e) {
        logMessage("Error adding to cart: " . $e->getMessage());
        return false;
    }
}

/**
 * Remove item from cart by index
 * @param int $index Cart item index
 * @return bool Success status
 */
function removeFromCart($index) {
    try {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array();
            return true;
        }
        
        if (isset($_SESSION['cart'][$index])) {
            array_splice($_SESSION['cart'], $index, 1);
            logMessage("Removed item at index $index from cart");
        }
        
        return true;
        
    } catch (Exception $e) {
        logMessage("Error removing from cart: " . $e->getMessage());
        return false;
    }
}

/**
 * Clear all items from cart
 * @return bool Success status
 */
function clearCart() {
    try {
        $_SESSION['cart'] = array();
        logMessage("Cart cleared");
        return true;
        
    } catch (Exception $e) {
        logMessage("Error clearing cart: " . $e->getMessage());
        return false;
    }
}

/**
 * Get cart summary
 * @return array Cart summary with items, total, and count
 */
function getCartSummary() {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }
    
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    
    return array(
        'items' => $_SESSION['cart'],
        'total' => $total,
        'count' => count($_SESSION['cart'])
    );
}

/**
 * Get cart items
 * @return array Cart items
 */
function getCartItems() {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = array();
    }
    return $_SESSION['cart'];
}

/**
 * Calculate total cart value
 * @return float Total cart value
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
 * Validate cart before checkout
 * @return array Validation result
 */
function validateCart() {
    $errors = array();
    
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        $errors[] = 'Cart is empty';
    } else {
        foreach ($_SESSION['cart'] as $index => $item) {
            if (!isset($item['id']) || $item['id'] <= 0) {
                $errors[] = "Invalid product ID for item at index $index";
            }
            if (!isset($item['price']) || $item['price'] <= 0) {
                $errors[] = "Invalid price for item at index $index";
            }
            if (!isset($item['quantity']) || $item['quantity'] <= 0) {
                $errors[] = "Invalid quantity for item at index $index";
            }
        }
    }
    
    return array(
        'success' => empty($errors),
        'errors' => $errors
    );
}

/**
 * NEW: Validate and prepare address for BigCommerce cart creation
 * @param array $address Raw address data
 * @return array [valid => bool, address => array, errors => array]
 */
function validateAndPrepareAddress($address) {
    $errors = [];
    
    // Required fields for BigCommerce
    $required_fields = [
        'first_name', 'last_name', 'address1', 'city', 
        'state_or_province', 'postal_code', 'country_code'
    ];
    
    // Prepare address with proper field mapping and fallbacks
    $prepared_address = [
        'first_name' => !empty($address['first_name']) ? trim($address['first_name']) : '',
        'last_name' => !empty($address['last_name']) ? trim($address['last_name']) : '',
        'company' => $address['company'] ?? '',
        'address1' => !empty($address['address1']) ? trim($address['address1']) : 
                     (!empty($address['street_1']) ? trim($address['street_1']) : ''),
        'address2' => $address['address2'] ?? $address['street_2'] ?? '',
        'city' => !empty($address['city']) ? trim($address['city']) : '',
        'state_or_province' => !empty($address['state_or_province']) ? trim($address['state_or_province']) : 
                              (!empty($address['state']) ? trim($address['state']) : ''),
        'postal_code' => !empty($address['postal_code']) ? trim($address['postal_code']) : 
                        (!empty($address['zip']) ? trim($address['zip']) : ''),
        'country_code' => !empty($address['country_code']) ? trim($address['country_code']) : 
                         (!empty($address['country_iso2']) ? trim($address['country_iso2']) : 'GB'),
        'phone' => $address['phone'] ?? '',
        'email' => $address['email'] ?? ''
    ];
    
    // Check for missing required fields
    foreach ($required_fields as $field) {
        if (empty($prepared_address[$field])) {
            $errors[] = $field;
        }
    }
    
    return [
        'valid' => empty($errors),
        'address' => $prepared_address,
        'errors' => $errors
    ];
}

/**
 * NEW: Get default address values for missing fields
 * @param array $address Original address
 * @return array Address with safe defaults
 */
function applyAddressDefaults($address) {
    $defaults = [
        'first_name' => 'Customer',
        'last_name' => 'Customer', 
        'address1' => 'Address Required',
        'city' => 'City Required',
        'state_or_province' => 'State Required',
        'postal_code' => 'Postcode Required',
        'country_code' => 'GB'
    ];
    
    foreach ($defaults as $field => $default_value) {
        if (empty(trim($address[$field] ?? ''))) {
            $address[$field] = $default_value;
        }
    }
    
    return $address;
}

/**
 * ENHANCED: Convert cart to BigCommerce format with robust address validation
 * @param int|null $customer_id Customer ID
 * @return array Cart data in BigCommerce format
 */
function convertCartToBigCommerceFormat($customer_id = null) {
    $line_items = array();
    
    foreach ($_SESSION['cart'] as $item) {
        $line_item = array(
            'quantity' => intval($item['quantity']),
            'product_id' => intval($item['id'])
        );
        
        // Add variant ID if present
        if (isset($item['variant_id']) && $item['variant_id']) {
            $line_item['variant_id'] = intval($item['variant_id']);
        }
        
        $line_items[] = $line_item;
    }
    
    $cart_data = array('line_items' => $line_items);
    
    if ($customer_id) {
        $cart_data['customer_id'] = intval($customer_id);
    }
    
    // ENHANCED: Add selected address information with validation
    if (isset($_SESSION['selected_customer']['selected_address']) && 
        $_SESSION['selected_customer']['selected_address']) {
        
        $selected_address = $_SESSION['selected_customer']['selected_address'];
        
        // Add customer email if available
        if (isset($_SESSION['selected_customer']['customer_data']['email'])) {
            $selected_address['email'] = $_SESSION['selected_customer']['customer_data']['email'];
        }
        
        // Enhanced address field mapping with fallbacks
        $bc_address = array(
            'first_name' => !empty($selected_address['first_name']) ? $selected_address['first_name'] : 'Customer',
            'last_name' => !empty($selected_address['last_name']) ? $selected_address['last_name'] : 'Customer',
            'company' => $selected_address['company'] ?? '',
            'address1' => !empty($selected_address['address1']) ? $selected_address['address1'] : 
                         (!empty($selected_address['street_1']) ? $selected_address['street_1'] : 'Address required'),
            'address2' => $selected_address['address2'] ?? $selected_address['street_2'] ?? '',
            'city' => !empty($selected_address['city']) ? $selected_address['city'] : 'City required',
            'state_or_province' => !empty($selected_address['state_or_province']) ? $selected_address['state_or_province'] : 
                                  (!empty($selected_address['state']) ? $selected_address['state'] : 'State required'),
            'postal_code' => !empty($selected_address['postal_code']) ? $selected_address['postal_code'] : 
                            (!empty($selected_address['zip']) ? $selected_address['zip'] : 'Postcode required'),
            'country_code' => !empty($selected_address['country_code']) ? $selected_address['country_code'] : 
                             (!empty($selected_address['country_iso2']) ? $selected_address['country_iso2'] : 'GB'),
            'phone' => $selected_address['phone'] ?? '',
            'email' => $selected_address['email'] ?? ''
        );
        
        // Add custom fields from address if they exist
        if (isset($selected_address['form_fields']) && is_array($selected_address['form_fields'])) {
            $bc_address['form_fields'] = $selected_address['form_fields'];
        }
        
        // Add both billing and shipping addresses
        $cart_data['billing_address'] = $bc_address;
        $cart_data['shipping_addresses'] = array($bc_address);
        
        logMessage("Added selected address to cart: " . $bc_address['first_name'] . " " . $bc_address['last_name']);
        logMessage("Address details: " . print_r($bc_address, true));
    }
    
    return $cart_data;
}

/**
 * NEW: Enhanced BigCommerce cart creation with comprehensive address validation
 * @param int|null $customer_id Customer ID for cart
 * @param bool $strict_validation Whether to enforce strict validation (default: false for backwards compatibility)
 * @return array API response with cart data and redirect URLs
 */
function createBigCommerceCartEnhanced($customer_id = null, $strict_validation = false) {
    if (empty($_SESSION['cart'])) {
        return errorResponse('Cart is empty');
    }
    
    // Convert cart items to BigCommerce format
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
    
    $cart_data = ['line_items' => $line_items];
    
    if ($customer_id) {
        $cart_data['customer_id'] = intval($customer_id);
    }
    
    // Handle address if available
    if (isset($_SESSION['selected_customer']['selected_address'])) {
        $selected_address = $_SESSION['selected_customer']['selected_address'];
        
        // Add customer email if available
        if (isset($_SESSION['selected_customer']['customer_data']['email'])) {
            $selected_address['email'] = $_SESSION['selected_customer']['customer_data']['email'];
        }
        
        if ($strict_validation) {
            // Strict validation - fail if required fields are missing
            $address_validation = validateAndPrepareAddress($selected_address);
            
            if (!$address_validation['valid']) {
                $missing_fields = implode(', ', $address_validation['errors']);
                return errorResponse("Missing required address fields: $missing_fields. Please complete the address information.");
            }
            
            $validated_address = $address_validation['address'];
        } else {
            // Fallback mode - apply defaults for missing fields
            $validated_address = validateAndPrepareAddress($selected_address)['address'];
            $validated_address = applyAddressDefaults($validated_address);
        }
        
        // Add validated address to cart
        $cart_data['billing_address'] = $validated_address;
        $cart_data['shipping_addresses'] = [$validated_address];
        
        logMessage("Added validated address to cart: " . print_r($validated_address, true));
    }
    
    logMessage("Creating BigCommerce cart with data: " . print_r($cart_data, true));
    
    // Create cart with redirect URL
    $url = API_BASE_V3 . "carts?include=redirect_urls";
    $result = makeApiCall($url, 'POST', $cart_data);
    
    logMessage("BigCommerce cart API response: " . print_r($result, true));
    
    if ($result['success'] && isset($result['data']['data']['id'])) {
        // Clear local cart after successful creation
        $_SESSION['cart'] = [];
        
        $cart_response = $result['data']['data'];
        
        $response_data = [
            'cart_id' => $cart_response['id'],
            'redirect_url' => $cart_response['redirect_urls']['cart_url'] ?? null,
            'checkout_url' => $cart_response['redirect_urls']['checkout_url'] ?? null,
            'embedded_checkout_url' => $cart_response['redirect_urls']['embedded_checkout_url'] ?? null,
            'full_response' => $cart_response
        ];
        
        // Generate customer login URL if customer is provided
        if ($customer_id && function_exists('generateCustomerLoginToken')) {
            $checkout_url = $response_data['checkout_url'];
            if ($checkout_url) {
                $login_result = generateCustomerLoginToken($customer_id, $checkout_url);
                if ($login_result['success']) {
                    $response_data['login_url'] = $login_result['data']['login_url'];
                    logMessage("Generated customer login URL for customer ID: " . $customer_id);
                }
            }
        }
        
        return successResponse($response_data);
    } else {
        return errorResponse($result['error'] ?? 'Unknown error creating cart', $result);
    }
}

/**
 * UPDATED: Create BigCommerce cart with enhanced address handling
 * @param int|null $customer_id Customer ID for cart
 * @return array API response with cart data and redirect URLs
 */
function createBigCommerceCart($customer_id = null) {
    // Use enhanced version with fallback mode for backwards compatibility
    return createBigCommerceCartEnhanced($customer_id, false);
}

/**
 * NEW: Debug function to check current address data
 */
function debugAddressData() {
    $debug_output = "<div style='font-family: monospace; background: #f5f5f5; padding: 20px; margin: 10px; border: 1px solid #ddd;'>";
    $debug_output .= "<h3>🔍 Address Debug Information</h3>";
    
    if (isset($_SESSION['selected_customer']['selected_address'])) {
        $address = $_SESSION['selected_customer']['selected_address'];
        $debug_output .= "<h4>📍 Current Selected Address:</h4>";
        $debug_output .= "<pre style='background: white; padding: 10px; border: 1px solid #ccc;'>" . print_r($address, true) . "</pre>";
        
        // Check required fields
        $required = ['first_name', 'last_name', 'address1', 'city', 'state_or_province', 'postal_code', 'country_code'];
        $missing = [];
        $present = [];
        
        foreach ($required as $field) {
            $value = $address[$field] ?? '';
            if (empty(trim($value))) {
                $missing[] = $field;
            } else {
                $present[] = $field;
            }
        }
        
        if (!empty($missing)) {
            $debug_output .= "<h4 style='color: #d32f2f;'>❌ Missing Required Fields:</h4>";
            $debug_output .= "<ul>";
            foreach ($missing as $field) {
                $debug_output .= "<li style='color: #d32f2f;'>$field</li>";
            }
            $debug_output .= "</ul>";
        }
        
        if (!empty($present)) {
            $debug_output .= "<h4 style='color: #388e3c;'>✅ Present Required Fields:</h4>";
            $debug_output .= "<ul>";
            foreach ($present as $field) {
                $value = $address[$field];
                $debug_output .= "<li style='color: #388e3c;'>$field: " . htmlspecialchars($value) . "</li>";
            }
            $debug_output .= "</ul>";
        }
        
        // Show field mapping
        $debug_output .= "<h4>🔄 Field Mapping Check:</h4>";
        $debug_output .= "<table border='1' style='border-collapse: collapse; width: 100%; background: white;'>";
        $debug_output .= "<tr style='background: #e0e0e0;'><th style='padding: 8px;'>BigCommerce Field</th><th style='padding: 8px;'>Current Value</th><th style='padding: 8px;'>Alternative Fields</th></tr>";
        
        $mapping = [
            'state_or_province' => [$address['state_or_province'] ?? '', 'state: ' . ($address['state'] ?? 'not set')],
            'postal_code' => [$address['postal_code'] ?? '', 'zip: ' . ($address['zip'] ?? 'not set')],
            'address1' => [$address['address1'] ?? '', 'street_1: ' . ($address['street_1'] ?? 'not set')],
            'country_code' => [$address['country_code'] ?? '', 'country_iso2: ' . ($address['country_iso2'] ?? 'not set')]
        ];
        
        foreach ($mapping as $field => $data) {
            $value = $data[0];
            $alt = $data[1];
            $color = empty(trim($value)) ? '#d32f2f' : '#388e3c';
            $debug_output .= "<tr>";
            $debug_output .= "<td style='padding: 8px; font-weight: bold;'>$field</td>";
            $debug_output .= "<td style='padding: 8px; color: $color;'>" . (trim($value) ?: '❌ EMPTY') . "</td>";
            $debug_output .= "<td style='padding: 8px;'>$alt</td>";
            $debug_output .= "</tr>";
        }
        $debug_output .= "</table>";
        
        // Test validation
        $debug_output .= "<h4>🧪 Validation Test:</h4>";
        $validation_result = validateAndPrepareAddress($address);
        
        if ($validation_result['valid']) {
            $debug_output .= "<p style='color: #388e3c; font-weight: bold;'>✅ Address passes validation!</p>";
        } else {
            $debug_output .= "<p style='color: #d32f2f; font-weight: bold;'>❌ Address validation failed!</p>";
            $debug_output .= "<p><strong>Missing fields:</strong> " . implode(', ', $validation_result['errors']) . "</p>";
        }
        
        $debug_output .= "<h4>🔧 Prepared Address (with defaults):</h4>";
        $prepared = applyAddressDefaults($validation_result['address']);
        $debug_output .= "<pre style='background: white; padding: 10px; border: 1px solid #ccc;'>" . print_r($prepared, true) . "</pre>";
        
    } else {
        $debug_output .= "<p style='color: #d32f2f; font-weight: bold;'>❌ No selected address found in session!</p>";
        $debug_output .= "<p>Session keys: " . implode(', ', array_keys($_SESSION)) . "</p>";
    }
    
    // Show customer data
    if (isset($_SESSION['selected_customer']['customer_data'])) {
        $debug_output .= "<h4>👤 Customer Data:</h4>";
        $debug_output .= "<pre style='background: white; padding: 10px; border: 1px solid #ccc;'>" . print_r($_SESSION['selected_customer']['customer_data'], true) . "</pre>";
    }
    
    // Show cart data
    $debug_output .= "<h4>🛒 Cart Debug Info:</h4>";
    $cart_debug = getCartDebugInfo();
    $debug_output .= "<pre style='background: white; padding: 10px; border: 1px solid #ccc;'>" . print_r($cart_debug, true) . "</pre>";
    
    $debug_output .= "</div>";
    return $debug_output;
}

/**
 * Get cart debug information
 * @return array Cart debug data
 */
function getCartDebugInfo() {
    return array(
        'session_cart' => $_SESSION['cart'] ?? array(),
        'cart_count' => count($_SESSION['cart'] ?? array()),
        'cart_total' => calculateCartTotal(),
        'session_id' => session_id(),
        'session_status' => session_status(),
        'selected_customer' => $_SESSION['selected_customer'] ?? null
    );
}

/**
 * ENHANCED: Create Manual Order with comprehensive address handling
 * @param array $billing_info Billing address information
 * @param int|null $customer_id Customer ID for order
 * @param string $payment_method Payment method
 * @return array API response with order data
 */
function createManualOrderWithVariants($billing_info, $customer_id = null, $payment_method = 'Manual') {
    logMessage("Creating manual order with variants - Cart contents: " . print_r($_SESSION['cart'], true));
    
    if (empty($_SESSION['cart'])) {
        return errorResponse('Cart is empty');
    }
    
    // Prepare products with variant support
    $products = array();
    foreach ($_SESSION['cart'] as $item) {
        $product_data = array(
            'product_id' => intval($item['id']),
            'quantity' => intval($item['quantity'])
        );
        
        // Add variant ID if present
        if (isset($item['variant_id']) && $item['variant_id']) {
            $product_data['variant_id'] = intval($item['variant_id']);
        }
        
        $products[] = $product_data;
    }
    
    // Enhanced address handling
    if ((!$billing_info || empty($billing_info)) && isset($_SESSION['selected_customer']['selected_address'])) {
        $selected_address = $_SESSION['selected_customer']['selected_address'];
        
        // Add customer email
        if (isset($_SESSION['selected_customer']['customer_data']['email'])) {
            $selected_address['email'] = $_SESSION['selected_customer']['customer_data']['email'];
        }
        
        // Validate and prepare address
        $address_validation = validateAndPrepareAddress($selected_address);
        $prepared_address = applyAddressDefaults($address_validation['address']);
        
        $billing_info = array(
            'first_name' => $prepared_address['first_name'],
            'last_name' => $prepared_address['last_name'],
            'company' => $prepared_address['company'],
            'email' => $prepared_address['email'] ?: 'customer@example.com',
            'phone' => $prepared_address['phone'],
            'address1' => $prepared_address['address1'],
            'address2' => $prepared_address['address2'],
            'city' => $prepared_address['city'],
            'state' => $prepared_address['state_or_province'],
            'zip' => $prepared_address['postal_code'],
            'country' => 'United Kingdom',
            'country_iso2' => $prepared_address['country_code']
        );
    }
    
    $order_data = array(
        'status_id' => 1, // Pending
        'billing_address' => $billing_info,
        'products' => $products,
        'payment_method' => $payment_method
    );
    
    // Add customer ID only if provided
    if ($customer_id) {
        $order_data['customer_id'] = intval($customer_id);
    }
    
    // Add shipping address using same as billing
    $order_data['shipping_addresses'] = array($billing_info);
    
    logMessage("Creating manual order with data: " . print_r($order_data, true));
    
    $url = API_BASE_V2 . "orders";
    $result = makeApiCall($url, 'POST', $order_data);
    
    logMessage("Manual order API response: " . print_r($result, true));
    
    if ($result['success']) {
        $_SESSION['cart'] = array();
        return successResponse(array(
            'order_id' => $result['data']['id'] ?? 'Unknown',
            'payment_method' => $payment_method,
            'status' => 'Order created successfully'
        ));
    } else {
        return errorResponse($result['error'] ?? 'Unknown error creating manual order', $result);
    }
}

/**
 * ENHANCED: Create BigCommerce order with improved address handling
 * @param array $billing_info Billing address information
 * @param int|null $customer_id Customer ID for order
 * @return array API response with order data
 */
function createOrder($billing_info, $customer_id = null) {
    logMessage("Creating order - Cart contents: " . print_r($_SESSION['cart'], true));
    
    if (empty($_SESSION['cart'])) {
        return errorResponse('Cart is empty');
    }
    
    $products = array();
    foreach ($_SESSION['cart'] as $item) {
        $products[] = array(
            'product_id' => intval($item['id']),
            'quantity' => intval($item['quantity'])
        );
    }
    
    // Enhanced address handling with validation
    if (!$billing_info && isset($_SESSION['selected_customer']['selected_address'])) {
        $selected_address = $_SESSION['selected_customer']['selected_address'];
        $validation_result = validateAndPrepareAddress($selected_address);
        $prepared_address = applyAddressDefaults($validation_result['address']);
        
        $billing_info = array(
            'first_name' => $prepared_address['first_name'],
            'last_name' => $prepared_address['last_name'],
            'company' => $prepared_address['company'],
            'address1' => $prepared_address['address1'],
            'address2' => $prepared_address['address2'],
            'city' => $prepared_address['city'],
            'state' => $prepared_address['state_or_province'],
            'zip' => $prepared_address['postal_code'],
            'country' => $prepared_address['country_code'],
            'phone' => $prepared_address['phone']
        );
    }
    
    $order_data = array(
        'status_id' => 11,
        'billing_address' => $billing_info,
        'products' => $products
    );
    
    // Add shipping address if available
    if (isset($_SESSION['selected_customer']['selected_address'])) {
        $order_data['shipping_addresses'] = array($billing_info);
    }
    
    if ($customer_id) {
        $order_data['customer_id'] = intval($customer_id);
    }
    
    logMessage("Creating order with data: " . print_r($order_data, true));
    
    $url = API_BASE_V2 . "orders";
    $result = makeApiCall($url, 'POST', $order_data);
    
    logMessage("Order API response: " . print_r($result, true));
    
    if ($result['success']) {
        $_SESSION['cart'] = array();
        $order_id = isset($result['data']['id']) ? $result['data']['id'] : 'Unknown';
        return successResponse(array('order_id' => $order_id));
    } else {
        return errorResponse($result['error'] ?? 'Unknown error creating order', $result);
    }
}
?>