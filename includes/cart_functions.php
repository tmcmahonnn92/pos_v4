<?php
/**
 * Cart Functions - Enhanced for POS Integration with Address Contamination Fix
 * Contains functions for cart management and operations
 * 
 * FIXED: Added address contamination prevention for manual BigCommerce order interference
 * - Cache-busting API calls
 * - Session freshness validation 
 * - Address isolation between POS and manual BC orders
 */

// Include cart metafields functionality
require_once __DIR__ . '/cart_metafields.php';

/**
 * Initialize cart session (enhanced version with logging)
 */
if (!function_exists('initializeCart')) {
    function initializeCart() {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array();
        }
        logMessage("Session ID: " . session_id());
        logMessage("Cart initialized with " . count($_SESSION['cart']) . " items");
    }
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
 * Calculate total cart value (enhanced version with logging compatibility)
 * @return float Total cart value
 */
if (!function_exists('calculateCartTotal')) {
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
 * Enhanced address mapping for custom fields - ensures proper BigCommerce format
 * @param array $address Address data that may include custom fields
 * @return array Enhanced address with properly formatted custom fields
 */
function enhanceAddressWithCustomFields($address) {
    // Ensure custom fields are in the correct format for BigCommerce
    if (isset($address['form_fields']) && is_array($address['form_fields'])) {
        $formatted_fields = array();
        
        foreach ($address['form_fields'] as $key => $value) {
            if (is_array($value) && isset($value['name']) && isset($value['value'])) {
                // FIXED: Handle array values by converting to strings
                $field_value = $value['value'];
                if (is_array($field_value)) {
                    // Convert array to comma-separated string
                    $field_value = implode(', ', $field_value);
                }
                
                // FIXED: Sanitize field names for BigCommerce compatibility
                $field_name = $value['name'];
                // Remove problematic characters but keep readability
                $field_name = str_replace(['/', '\\'], '-', $field_name);
                
                // Only add non-empty values
                if (!empty(trim($field_value))) {
                    $formatted_fields[] = array(
                        'name' => $field_name,
                        'value' => trim($field_value)
                    );
                }
            } elseif (!is_numeric($key) && !empty($value)) {
                // Convert from key-value to object format
                $field_value = $value;
                if (is_array($field_value)) {
                    $field_value = implode(', ', $field_value);
                }
                
                if (!empty(trim($field_value))) {
                    $formatted_fields[] = array(
                        'name' => str_replace(['/', '\\'], '-', $key),
                        'value' => trim($field_value)
                    );
                }
            }
        }
        
        $address['form_fields'] = $formatted_fields;
        logMessage("Custom fields formatted: " . json_encode($formatted_fields));
        logMessage("Total custom fields after formatting: " . count($formatted_fields));
    }
    
    return $address;
}

/**
 * Validate and prepare address for BigCommerce cart creation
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
    
    // Prepare address with proper field mapping
    $prepared_address = [
        'first_name' => $address['first_name'] ?? '',
        'last_name' => $address['last_name'] ?? '',
        'company' => $address['company'] ?? '',
        'address1' => $address['address1'] ?? $address['street_1'] ?? '',
        'address2' => $address['address2'] ?? $address['street_2'] ?? '',
        'city' => $address['city'] ?? '',
        'state_or_province' => $address['state_or_province'] ?? $address['state'] ?? '',
        'postal_code' => $address['postal_code'] ?? $address['zip'] ?? '',
        'country_code' => $address['country_code'] ?? $address['country_iso2'] ?? 'GB',
        'phone' => $address['phone'] ?? '',
        'email' => $address['email'] ?? ''
    ];
    
    // Check for missing required fields
    foreach ($required_fields as $field) {
        if (empty(trim($prepared_address[$field]))) {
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
 * Convert cart to BigCommerce format with enhanced address validation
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
        
        // Enhance address with properly formatted custom fields
        $selected_address = enhanceAddressWithCustomFields($selected_address);
        
        // FIXED: Use working field mapping from v5
        $bc_address = array(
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
            'email' => $selected_address['email'] ?? ''
        );
        
        // ENHANCED CUSTOM FIELDS: Handle both possible formats
        if (isset($selected_address['form_fields']) && is_array($selected_address['form_fields'])) {
            // Method 1: BigCommerce form_fields array format (preferred for cart API)
            $bc_address['form_fields'] = array();
            
            foreach ($selected_address['form_fields'] as $field) {
                if (is_array($field) && isset($field['name']) && isset($field['value'])) {
                    // Already in correct format
                    $bc_address['form_fields'][] = $field;
                } else {
                    // Convert if in key-value format
                    foreach ($selected_address['form_fields'] as $key => $value) {
                        if (!is_numeric($key) && !empty($value)) {
                            $bc_address['form_fields'][] = array(
                                'name' => $key,
                                'value' => $value
                            );
                        }
                    }
                    break; // Only do this conversion once
                }
            }
            
            // Method 2: Also add custom fields as individual address properties for compatibility
            foreach ($bc_address['form_fields'] as $field) {
                if (isset($field['name']) && isset($field['value'])) {
                    // Use the field name as a direct property (sanitized)
                    $safe_field_name = preg_replace('/[^a-zA-Z0-9_]/', '_', $field['name']);
                    $bc_address[$safe_field_name] = $field['value'];
                }
            }
            
            logMessage("Custom fields added to address: " . json_encode($bc_address['form_fields']));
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
 * Get cart debug information
 * @return array Cart debug data
 */
function getCartDebugInfo() {
    return array(
        'session_cart' => $_SESSION['cart'] ?? array(),
        'cart_count' => count($_SESSION['cart'] ?? array()),
        'cart_total' => calculateCartTotal(),
        'session_id' => session_id(),
        'session_status' => session_status()
    );
}

/**
 * Create Manual Order with Variants Support - FIXED for 409 errors
 * @param array $billing_info Billing address information
 * @param int|null $customer_id Customer ID for order
 * @param string $payment_method Payment method
 * @return array API response with order data
 */
if (!function_exists('createManualOrderWithVariants')) {
    function createManualOrderWithVariants($billing_info, $customer_id = null, $payment_method = 'Manual') {
        logMessage("Creating manual order with variants - Cart contents: " . print_r($_SESSION['cart'], true));
        
        if (empty($_SESSION['cart'])) {
            return errorResponse('Cart is empty');
        }
        
        // Prepare products with variant support - ORIGINAL WORKING FORMAT
        $products = array();
        foreach ($_SESSION['cart'] as $item) {
            $product_data = array(
                'product_id' => intval($item['id']),
                'quantity' => intval($item['quantity'])
            );
            
            // Add variant ID if present - FIXED format
            if (isset($item['variant_id']) && $item['variant_id']) {
                $product_data['variant_id'] = intval($item['variant_id']);
            }
            
            $products[] = $product_data;
        }
        
        // Use selected address if billing_info is not provided - FIXED: Use correct field mapping
        if ((!$billing_info || empty($billing_info)) && isset($_SESSION['selected_customer']['selected_address'])) {
            $selected_address = $_SESSION['selected_customer']['selected_address'];
            $billing_info = array(
                'first_name' => $selected_address['first_name'] ?? '',
                'last_name' => $selected_address['last_name'] ?? '',
                'company' => $selected_address['company'] ?? '',
                'email' => $_SESSION['selected_customer']['customer_data']['email'] ?? 'customer@example.com',
                'phone' => $selected_address['phone'] ?? '',
                'address1' => $selected_address['address1'] ?? '',
                'address2' => $selected_address['address2'] ?? '',
                'city' => $selected_address['city'] ?? '',
                'state' => $selected_address['state'] ?? '',
                'zip' => $selected_address['zip'] ?? '',
                'country' => $selected_address['country'] ?? 'United Kingdom',
                'country_iso2' => $selected_address['country'] ?? 'GB'
            );
        }
        
        // ORIGINAL WORKING ORDER DATA STRUCTURE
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
            
            // CLEAR SESSION: Clear customer and address data after successful manual order creation
            unset($_SESSION['selected_customer']);
            logMessage("Session cleared after successful manual order creation");
            
            return successResponse(array(
                'order_id' => $result['data']['id'] ?? 'Unknown',
                'payment_method' => $payment_method,
                'status' => 'Order created successfully'
            ));
        } else {
            return errorResponse($result['error'] ?? 'Unknown error creating manual order', $result);
        }
    }
}

/**
 * Enhanced BigCommerce cart creation with address validation
 * @param int|null $customer_id Customer ID for cart
 * @return array API response with cart data and redirect URLs
 */
if (!function_exists('createBigCommerceCartEnhanced')) {
    function createBigCommerceCartEnhanced($customer_id = null) {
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
        
        // Handle address if available - FIXED: Use simpler approach like v5
        if (isset($_SESSION['selected_customer']['selected_address'])) {
            $selected_address = $_SESSION['selected_customer']['selected_address'];
            
            // Add customer email if available
            if (isset($_SESSION['selected_customer']['customer_data']['email'])) {
                $selected_address['email'] = $_SESSION['selected_customer']['customer_data']['email'];
            }
            
            // Enhance address with properly formatted custom fields
            $selected_address = enhanceAddressWithCustomFields($selected_address);
            
            // Convert address to BigCommerce format using working v5 mapping
            $bc_address = array(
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
                'email' => $selected_address['email'] ?? ''
            );
            
            // Add custom fields (already formatted by helper function)
            if (isset($selected_address['form_fields']) && is_array($selected_address['form_fields'])) {
                $bc_address['form_fields'] = $selected_address['form_fields'];
                logMessage("Enhanced cart custom fields: " . json_encode($bc_address['form_fields']));
            }
            
            // Add address to cart
            $cart_data['billing_address'] = $bc_address;
            $cart_data['shipping_addresses'] = [$bc_address];
            
            logMessage("Added address to cart: " . print_r($bc_address, true));
        }
        
        logMessage("Creating BigCommerce cart with data: " . print_r($cart_data, true));
        
        // Create cart with redirect URL
        $url = API_BASE_V3 . "carts?include=redirect_urls";
        $result = makeApiCall($url, 'POST', $cart_data);
        
        logMessage("BigCommerce cart API response: " . print_r($result, true));
        
        if ($result['success'] && isset($result['data']['data']['id'])) {
            // Clear local cart after successful creation
            $_SESSION['cart'] = [];
            
            // CLEAR SESSION: Clear customer and address data after successful cart creation
            unset($_SESSION['selected_customer']);
            logMessage("Session cleared after successful cart creation");
            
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
}

/**
 * Create BigCommerce cart with redirect URLs - ENHANCED with customer login
 * @param int|null $customer_id Customer ID for cart
 * @return array API response with cart data and redirect URLs
 */
if (!function_exists('createBigCommerceCart')) {
    function createBigCommerceCart($customer_id = null) {
        if (empty($_SESSION['cart'])) {
            return errorResponse('Cart is empty');
        }
        
        // Convert cart to BigCommerce format with addresses
        $cart_data = convertCartToBigCommerceFormat($customer_id);
        
        logMessage("Creating BigCommerce cart with data: " . print_r($cart_data, true));
        
        // Create cart with redirect URL
        $url = API_BASE_V3 . "carts?include=redirect_urls";
        $result = makeApiCall($url, 'POST', $cart_data);
        
        logMessage("BigCommerce cart API response: " . print_r($result, true));
        
        if ($result['success'] && isset($result['data']['data']['id'])) {
            // Clear local cart after successful creation
            $_SESSION['cart'] = array();
            
            // CLEAR SESSION: Clear customer and address data after successful cart creation
            unset($_SESSION['selected_customer']);
            logMessage("Session cleared after successful BigCommerce cart creation");
            
            $cart_response = $result['data']['data'];
            
            $response_data = array(
                'cart_id' => $cart_response['id'],
                'redirect_url' => $cart_response['redirect_urls']['cart_url'] ?? null,
                'checkout_url' => $cart_response['redirect_urls']['checkout_url'] ?? null,
                'embedded_checkout_url' => $cart_response['redirect_urls']['embedded_checkout_url'] ?? null,
                'full_response' => $cart_response
            );
            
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
}

/**
 * Create BigCommerce order (manual order creation) with address support
 * @param array $billing_info Billing address information
 * @param int|null $customer_id Customer ID for order
 * @return array API response with order data
 */
if (!function_exists('createOrder')) {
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
        
        // FIXED: Use selected address if billing_info is not provided
        if (!$billing_info && isset($_SESSION['selected_customer']['selected_address'])) {
            $selected_address = $_SESSION['selected_customer']['selected_address'];
            $billing_info = array(
                'first_name' => $selected_address['first_name'] ?? '',
                'last_name' => $selected_address['last_name'] ?? '',
                'company' => $selected_address['company'] ?? '',
                'address1' => $selected_address['address1'] ?? '',
                'address2' => $selected_address['address2'] ?? '',
                'city' => $selected_address['city'] ?? '',
                'state' => $selected_address['state'] ?? '',
                'zip' => $selected_address['zip'] ?? '',
                'country' => $selected_address['country'] ?? 'GB',
                'phone' => $selected_address['phone'] ?? ''
            );
        }
        
        $order_data = array(
            'status_id' => 11,
            'billing_address' => $billing_info,
            'products' => $products
        );
        
        // FIXED: Also add shipping address if available
        if (isset($_SESSION['selected_customer']['selected_address'])) {
            $selected_address = $_SESSION['selected_customer']['selected_address'];
            $shipping_info = array(
                'first_name' => $selected_address['first_name'] ?? '',
                'last_name' => $selected_address['last_name'] ?? '',
                'company' => $selected_address['company'] ?? '',
                'address1' => $selected_address['address1'] ?? '',
                'address2' => $selected_address['address2'] ?? '',
                'city' => $selected_address['city'] ?? '',
                'state' => $selected_address['state'] ?? '',
                'zip' => $selected_address['zip'] ?? '',
                'country' => $selected_address['country'] ?? 'GB',
                'phone' => $selected_address['phone'] ?? ''
            );
            
            $order_data['shipping_addresses'] = array($shipping_info);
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
}

/**
 * Debug function to check current address data
 * @return array Debug information about address data
 */
function debugAddressData() {
    $debug_info = [];
    
    if (isset($_SESSION['selected_customer']['selected_address'])) {
        $address = $_SESSION['selected_customer']['selected_address'];
        $debug_info['current_address'] = $address;
        
        // Check required fields
        $required = ['first_name', 'last_name', 'address1', 'city', 'state_or_province', 'postal_code', 'country_code'];
        $missing = [];
        
        foreach ($required as $field) {
            $value = $address[$field] ?? '';
            if (empty(trim($value))) {
                $missing[] = $field;
            }
        }
        
        $debug_info['missing_required_fields'] = $missing;
        $debug_info['validation_status'] = empty($missing) ? 'VALID' : 'INVALID';
        
        // Show field mapping
        $debug_info['field_mapping'] = [
            'state_or_province' => [
                'current' => $address['state_or_province'] ?? 'NOT SET',
                'alternative_state' => $address['state'] ?? 'NOT SET'
            ],
            'postal_code' => [
                'current' => $address['postal_code'] ?? 'NOT SET',
                'alternative_zip' => $address['zip'] ?? 'NOT SET'
            ],
            'address1' => [
                'current' => $address['address1'] ?? 'NOT SET',
                'alternative_street_1' => $address['street_1'] ?? 'NOT SET'
            ],
            'country_code' => [
                'current' => $address['country_code'] ?? 'NOT SET',
                'alternative_country_iso2' => $address['country_iso2'] ?? 'NOT SET'
            ]
        ];
        
    } else {
        $debug_info['error'] = 'No selected address found in session';
    }
    
    // Show customer data
    if (isset($_SESSION['selected_customer']['customer_data'])) {
        $debug_info['customer_data'] = $_SESSION['selected_customer']['customer_data'];
    } else {
        $debug_info['customer_error'] = 'No customer data found in session';
    }
    
    // Show cart data
    $debug_info['cart_info'] = [
        'cart_items' => $_SESSION['cart'] ?? [],
        'cart_count' => count($_SESSION['cart'] ?? []),
        'session_id' => session_id()
    ];
    
    return $debug_info;
}

/**
 * Output debug information as HTML
 */
function outputDebugAddressHTML() {
    $debug_info = debugAddressData();
    
    echo "<div style='background: #f5f5f5; padding: 20px; margin: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
    echo "<h3>🔍 Address Debug Information</h3>";
    
    if (isset($debug_info['error'])) {
        echo "<p style='color: red; font-weight: bold;'>❌ " . $debug_info['error'] . "</p>";
    } else {
        echo "<h4>📋 Current Selected Address:</h4>";
        echo "<pre style='background: white; padding: 10px; border-radius: 3px;'>" . print_r($debug_info['current_address'], true) . "</pre>";
        
        $status_color = $debug_info['validation_status'] === 'VALID' ? 'green' : 'red';
        $status_icon = $debug_info['validation_status'] === 'VALID' ? '✅' : '❌';
        echo "<h4 style='color: $status_color;'>$status_icon Validation Status: " . $debug_info['validation_status'] . "</h4>";
        
        if (!empty($debug_info['missing_required_fields'])) {
            echo "<h4 style='color: red;'>❌ Missing Required Fields:</h4>";
            echo "<ul>";
            foreach ($debug_info['missing_required_fields'] as $field) {
                echo "<li style='color: red;'>$field</li>";
            }
            echo "</ul>";
        }
        
        echo "<h4>🔄 Field Mapping Check:</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #e9e9e9;'><th>BigCommerce Field</th><th>Current Value</th><th>Alternative Field</th></tr>";
        
        foreach ($debug_info['field_mapping'] as $field => $data) {
            $current = $data['current'];
            $alt_key = array_keys($data)[1];
            $alt_value = $data[$alt_key];
            
            $color = ($current === 'NOT SET' || empty($current)) ? 'red' : 'green';
            echo "<tr>";
            echo "<td><strong>$field</strong></td>";
            echo "<td style='color: $color;'>" . ($current ?: 'EMPTY') . "</td>";
            echo "<td>$alt_key: $alt_value</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Show customer data
    if (isset($debug_info['customer_data'])) {
        echo "<h4>👤 Customer Data:</h4>";
        echo "<pre style='background: white; padding: 10px; border-radius: 3px;'>" . print_r($debug_info['customer_data'], true) . "</pre>";
    }
    
    // Show cart info
    echo "<h4>🛒 Cart Information:</h4>";
    echo "<pre style='background: white; padding: 10px; border-radius: 3px;'>" . print_r($debug_info['cart_info'], true) . "</pre>";
    
    echo "</div>";
}


/**
 * FIXED: Make API call with cache-busting headers to prevent address contamination
 * @param string $url API URL
 * @param string $method HTTP method (GET, POST)
 * @param array|null $data Request data for POST requests
 * @return array Response with success status and data
 */
function makeApiCallWithCacheBust($url, $method = 'GET', $data = null) {
    $headers = [
        'X-Auth-Token: ' . ACCESS_TOKEN,
        'Content-Type: application/json',
        'Accept: application/json',
        'Cache-Control: no-cache, no-store, must-revalidate',
        'Pragma: no-cache',
        'Expires: 0',
        'X-Requested-At: ' . time(),
        'X-POS-Version: v15-contamination-fixed'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_FRESH_CONNECT, true); // Force fresh connection
    curl_setopt($ch, CURLOPT_FORBID_REUSE, true);  // Don't reuse connection
    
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
        logMessage("Cache-bust API call error: $error");
        return errorResponse("API Error: $error");
    }
    
    $decodedResponse = json_decode($response, true);
    
    if ($httpCode >= 200 && $httpCode < 300) {
        return successResponse($decodedResponse);
    } else {
        logMessage("Cache-bust API call failed. HTTP Code: $httpCode, Response: $response");
        return errorResponse("API request failed with code $httpCode", $decodedResponse);
    }
}

/**
 * FIXED: Get fresh customer addresses with cache-busting to prevent contamination
 * @param int $customer_id Customer ID
 * @return array API response with addresses
 */
function getFreshCustomerAddresses($customer_id) {
    if ($customer_id <= 0) {
        return errorResponse('Invalid customer ID provided');
    }
    
    logMessage("FIXED: Fetching fresh addresses for customer $customer_id");
    
    // FIXED: Use V2 API for customer addresses (same as original working function)
    $addresses_url = API_BASE_V2 . "customers/" . $customer_id . "/addresses";
    $addresses_result = makeApiCallWithCacheBust($addresses_url);
    
    if (!$addresses_result['success']) {
        logMessage("Failed to get customer addresses: " . ($addresses_result['error'] ?? 'Unknown error'));
        return errorResponse('Failed to get customer addresses');
    }
    
    $addresses = $addresses_result['data'] ?? array();
    
    // NORMALIZE ADDRESS STRUCTURE - Convert V2 format to consistent format
    foreach ($addresses as &$address) {
        // Ensure consistent field names
        if (!isset($address['address1']) && isset($address['street_1'])) {
            $address['address1'] = $address['street_1'];
        }
        if (!isset($address['address2']) && isset($address['street_2'])) {
            $address['address2'] = $address['street_2'];
        }
        
        // Ensure form_fields is always an array
        if (!isset($address['form_fields'])) {
            $address['form_fields'] = array();
        }
        
        // Convert form_fields if they're in a different format
        if (isset($address['form_fields']) && !is_array($address['form_fields'])) {
            $address['form_fields'] = array();
        }
    }
    
    logMessage("Found " . count($addresses) . " addresses for customer $customer_id (fresh fetch with normalization)");
    
    return successResponse($addresses);
}

/**
 * FIXED: Create BigCommerce cart with address isolation to prevent contamination
 * @param int|null $customer_id Customer ID for cart
 * @return array API response with cart data and redirect URLs
 */
function createBigCommerceCartWithAddressIsolation($customer_id = null) {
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
        '_source' => 'pos_system_v15_fixed' // Identify source
    ];
    
    logMessage("🚀 Creating cart with isolated data: " . json_encode($cart_data, JSON_PRETTY_PRINT));
    
    $companyext = urlencode(trim(strtolower($selected_address['company'] ?? '')));

    
    // STEP 6: Make API call with cache-busting headers only (no URL params)
    $cart_url = API_BASE_V3 . "carts?include=redirect_urls&pos_address_match={$company}";

    $result = makeApiCallWithCacheBust($cart_url, 'POST', $cart_data);
    
    logMessage("📨 Cart API response: " . json_encode($result, JSON_PRETTY_PRINT));
    
    if ($result['success'] && isset($result['data']['data']['id'])) {
        // SUCCESS - Clear cart but keep customer data for potential re-use
        $_SESSION['cart'] = [];
        
        $cart_response = $result['data']['data'];
        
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
        logMessage("❌ Cart creation failed");
        return errorResponse($result['error'] ?? 'Cart creation failed', $result);
    }
}

/**
 * FIXED: Create BigCommerce cart with login and address isolation
 * @param int|null $customer_id Customer ID for cart
 * @return array API response with cart data and redirect URLs
 */
if (!function_exists('createBigCommerceCartWithLogin')) {
    function createBigCommerceCartWithLogin($customer_id = null) {
        // Use the new address isolation function
        return createBigCommerceCartWithAddressIsolation($customer_id);
    }
}

?>