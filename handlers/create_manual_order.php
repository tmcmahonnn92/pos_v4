<?php
/**
 * Manual Order Creation Handler for BigCommerce
 * Creates orders directly via BigCommerce Orders API without session dependency
 */

require_once('../config/api.php');
require_once('../includes/functions.php');

/**
 * Create a manual order using BigCommerce Orders API
 * @param array $order_data Order data matching BigCommerce API structure
 * @return array Success/error response
 */
function createManualOrder($order_data) {
    // Validate required fields
    $required_fields = ['billing_address', 'products'];
    foreach ($required_fields as $field) {
        if (!isset($order_data[$field])) {
            return errorResponse("Missing required field: $field");
        }
    }
    
    // Set default status if not provided
    if (!isset($order_data['status_id'])) {
        $order_data['status_id'] = 1; // Pending status
    }
    
    // Calculate totals if not provided
    if (!isset($order_data['total_inc_tax']) || !isset($order_data['subtotal_inc_tax'])) {
        $totals = calculateOrderTotals($order_data['products']);
        $order_data['subtotal_ex_tax'] = $totals['subtotal_ex_tax'];
        $order_data['subtotal_inc_tax'] = $totals['subtotal_inc_tax'];
        $order_data['total_ex_tax'] = $totals['total_ex_tax'];
        $order_data['total_inc_tax'] = $totals['total_inc_tax'];
    }
    
    // Set default payment method if not provided
    if (!isset($order_data['payment_method'])) {
        $order_data['payment_method'] = 'Manual';
    }
    
    // Merge custom fields into billing address if present
    if (isset($order_data['custom_fields']) && is_array($order_data['custom_fields'])) {
        foreach ($order_data['custom_fields'] as $key => $value) {
            $order_data['billing_address'][$key] = $value;
        }
    }

    // Set shipping addresses if not provided (use billing address, including custom fields)
    if (!isset($order_data['shipping_addresses'])) {
        $order_data['shipping_addresses'] = [$order_data['billing_address']];
    }
    
    // Add staff notes for manual order tracking
    $order_data['staff_notes'] = 'Manual order created via POS system on ' . date('Y-m-d H:i:s') . 
                                 (isset($order_data['staff_notes']) ? "\n\n" . $order_data['staff_notes'] : '');
    
    // Log the order creation attempt
    logMessage('MANUAL ORDER CREATION - Order data: ' . json_encode($order_data, JSON_PRETTY_PRINT));
    
    // Create order via BigCommerce API
    $url = API_BASE_V2 . "orders";
    $result = makeApiCall($url, 'POST', $order_data);
    
    if ($result['success']) {
        logMessage('MANUAL ORDER SUCCESS - Order ID: ' . $result['data']['id']);
        return successResponse([
            'order_id' => $result['data']['id'],
            'status' => 'Order created successfully',
            'total' => $order_data['total_inc_tax'],
            'payment_method' => $order_data['payment_method']
        ]);
    } else {
        logMessage('MANUAL ORDER ERROR - ' . ($result['error'] ?? 'Unknown error'));
        return errorResponse($result['error'] ?? 'Failed to create order', $result);
    }
}

/**
 * Calculate order totals from products
 * @param array $products Array of products with price and quantity
 * @return array Calculated totals
 */
function calculateOrderTotals($products) {
    $subtotal = 0;
    
    foreach ($products as $product) {
        if (isset($product['price_inc_tax']) && isset($product['quantity'])) {
            $subtotal += floatval($product['price_inc_tax']) * intval($product['quantity']);
        } else {
            // Fallback: try to get product price from API
            $product_result = getProductPrice($product['product_id']);
            if ($product_result['success']) {
                $price = floatval($product_result['data']['price']);
                $subtotal += $price * intval($product['quantity']);
            }
        }
    }
    
    return [
        'subtotal_ex_tax' => number_format($subtotal, 2, '.', ''),
        'subtotal_inc_tax' => number_format($subtotal, 2, '.', ''),
        'total_ex_tax' => number_format($subtotal, 2, '.', ''),
        'total_inc_tax' => number_format($subtotal, 2, '.', '')
    ];
}

/**
 * Get product price from BigCommerce API
 * @param int $product_id Product ID
 * @return array API response with product price
 */
function getProductPrice($product_id) {
    $url = API_BASE_V3 . "catalog/products/" . $product_id;
    return makeApiCall($url);
}

/**
 * Validate order data structure
 * @param array $order_data Order data to validate
 * @return array Validation result
 */
function validateOrderData($order_data) {
    $errors = [];
    
    // Check billing address
    if (!isset($order_data['billing_address'])) {
        $errors[] = 'billing_address is required';
    } else {
        $required_address_fields = ['first_name', 'last_name', 'email', 'city', 'country_iso2'];
        foreach ($required_address_fields as $field) {
            if (!isset($order_data['billing_address'][$field]) || empty($order_data['billing_address'][$field])) {
                $errors[] = "billing_address.$field is required";
            }
        }
    }
    
    // Check products
    if (!isset($order_data['products']) || empty($order_data['products'])) {
        $errors[] = 'At least one product is required';
    } else {
        foreach ($order_data['products'] as $index => $product) {
            if (!isset($product['product_id']) || !isset($product['quantity'])) {
                $errors[] = "products[$index] must have product_id and quantity";
            }
        }
    }
    
    if (empty($errors)) {
        return successResponse('Order data is valid');
    } else {