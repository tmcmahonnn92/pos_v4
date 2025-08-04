<?php
/**
 * Enhanced BigCommerce API Functions with Product Variants Support
 * Contains functions for interacting with the BigCommerce API including product variations
 */

/**
 * Search products by keyword with variants
 */
function searchProducts($keyword, $limit = 50) {
    if (strlen($keyword) < 2) {
        return errorResponse('Search keyword must be at least 2 characters');
    }
    
    $url = API_BASE_V3 . "catalog/products?keyword=" . urlencode($keyword) . "&include=images,variants,options&limit=" . $limit;
    $result = makeApiCall($url);
    
    if ($result['success']) {
        // Process variants for each product
        $result['data']['data'] = processProductVariants($result['data']['data']);
    }
    
    return $result;
}

/**
 * Get all products with pagination and variants
 */
function getAllProducts($page = 1, $limit = 50) {
    $url = API_BASE_V3 . "catalog/products?include=images,variants,options&limit=" . $limit . "&page=" . $page;
    $result = makeApiCall($url);
    
    if ($result['success']) {
        // Process variants for each product
        $result['data']['data'] = processProductVariants($result['data']['data']);
    }
    
    return $result;
}

/**
 * Get product by ID with full variant information
 */
function getProduct($product_id) {
    $url = API_BASE_V3 . "catalog/products/" . $product_id . "?include=images,variants,options";
    $result = makeApiCall($url);
    
    if ($result['success']) {
        $result['data'] = processProductVariants([$result['data']])[0];
    }
    
    return $result;
}

/**
 * Process product variants and options to create a more usable structure
 */
function processProductVariants($products) {
    foreach ($products as &$product) {
        $product['has_variants'] = false;
        $product['variant_info'] = [];
        $product['display_variants'] = [];
        
        // Check if product has variants
        if (isset($product['variants']) && !empty($product['variants'])) {
            $product['has_variants'] = true;
            
            // Get variant options structure
            $variant_options = [];
            foreach ($product['variants'] as $variant) {
                foreach ($variant['option_values'] as $option_value) {
                    $option_id = $option_value['option_id'];
                    if (!isset($variant_options[$option_id])) {
                        $variant_options[$option_id] = [
                            'option_id' => $option_id,
                            'display_name' => $option_value['option_display_name'] ?? 'Option',
                            'values' => []
                        ];
                    }
                    
                    if (!in_array($option_value['label'], $variant_options[$option_id]['values'])) {
                        $variant_options[$option_id]['values'][] = $option_value['label'];
                    }
                }
            }
            
            $product['variant_info'] = $variant_options;
            
            // Create display-friendly variants
            foreach ($product['variants'] as $variant) {
                $variant_display = [
                    'variant_id' => $variant['id'],
                    'sku' => $variant['sku'] ?: $product['sku'],
                    'price' => $variant['price'] ?: $product['price'],
                    'inventory_level' => $variant['inventory_level'] ?? 0,
                    'options' => []
                ];
                
                foreach ($variant['option_values'] as $option_value) {
                    $variant_display['options'][] = [
                        'name' => $option_value['option_display_name'] ?? 'Option',
                        'value' => $option_value['label']
                    ];
                }
                
                $product['display_variants'][] = $variant_display;
            }
        } else {
            // No variants - create a single "default" variant entry
            $product['display_variants'][] = [
                'variant_id' => null,
                'sku' => $product['sku'],
                'price' => $product['price'],
                'inventory_level' => $product['inventory_level'] ?? 0,
                'options' => []
            ];
        }
    }
    
    return $products;
}

/**
 * Get available variant options for a product
 */
function getProductVariantOptions($product_id) {
    $url = API_BASE_V3 . "catalog/products/" . $product_id . "/options";
    return makeApiCall($url);
}

/**
 * Create BigCommerce cart with variant support
 */
function createBigCommerceCart($customer_id = null) {
    // Enhanced debugging for cart creation
    error_log("[POS DEBUG] createBigCommerceCart called with customer_id: " . ($customer_id ?: 'NULL'));
    error_log("[POS DEBUG] Session selected_customer: " . json_encode($_SESSION['selected_customer'] ?? []));
    error_log("[POS DEBUG] Session cart contents: " . json_encode($_SESSION['cart'] ?? []));
    
    if (empty($_SESSION['cart'])) {
        error_log("[POS DEBUG] Cart is empty, returning error");
        return errorResponse('Cart is empty');
    }
    
    // ENHANCED ADDRESS VALIDATION
    $selected_address = $_SESSION['selected_customer']['selected_address'] ?? null;
    
    if ($customer_id && !$selected_address) {
        logMessage("WARNING: Customer selected but no address. Customer ID: $customer_id");
        // Don't fail the cart creation, just log the warning
        // return errorResponse('No address selected for customer');
    }
    
    if ($selected_address) {
        logMessage("Creating cart with selected address ID: " . $selected_address['id']);
    }
    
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
        error_log("[POS DEBUG] Creating cart with customer ID: " . $customer_id);
    }
    
    error_log("[POS DEBUG] Cart data being sent to API: " . json_encode($cart_data));
    
    $url = API_BASE_V3 . "carts?include=redirect_urls";
    error_log("[POS DEBUG] API URL: " . $url);
    
    $result = makeApiCall($url, 'POST', $cart_data);
    error_log("[POS DEBUG] makeApiCall result: " . json_encode($result));
    
    if ($result['success'] && isset($result['data']['data']['id'])) {
        $_SESSION['cart'] = array();
        
        $cart_response = $result['data']['data'];
        error_log("[POS DEBUG] Cart created successfully. Response: " . json_encode($cart_response));
        
        $response_data = array(
            'cart_id' => $cart_response['id'],
            'redirect_url' => $cart_response['redirect_urls']['cart_url'] ?? null,
            'checkout_url' => $cart_response['redirect_urls']['checkout_url'] ?? null,
            'embedded_checkout_url' => $cart_response['redirect_urls']['embedded_checkout_url'] ?? null,
            'customer_id' => $customer_id,
            'selected_address_id' => $selected_address['id'] ?? null
        );
        
        error_log("[POS DEBUG] Response data being returned: " . json_encode($response_data));
        
        return successResponse($response_data);
    } else {
        error_log("[POS DEBUG] Cart creation failed. Result: " . json_encode($result));
        return errorResponse($result['error'] ?? 'Unknown error creating cart', $result);
    }
}

/**
 * Get customer-specific pricing for products with variants
 */
function getCustomerProductPricingWithVariants($customer_id, $product_ids) {
    $pricing_data = [];
    
    foreach ($product_ids as $product_id) {
        // Get base product pricing
        $base_pricing = getCustomerProductPricing($customer_id, [$product_id]);
        
        if ($base_pricing['success']) {
            $pricing_data[$product_id] = $base_pricing['data'][$product_id];
            
            // Get product variants for pricing
            $product_result = getProduct($product_id);
            if ($product_result['success'] && isset($product_result['data']['variants'])) {
                $variants = $product_result['data']['variants'];
                
                foreach ($variants as $variant) {
                    // For now, use base product pricing for variants
                    // In a more advanced setup, you could have variant-specific pricing
                    $pricing_data[$product_id]['variants'][$variant['id']] = [
                        'variant_id' => $variant['id'],
                        'price' => $variant['price'] ?: $product_result['data']['price'],
                        'has_custom_price' => $pricing_data[$product_id]['has_custom_price'],
                        'effective_price' => $pricing_data[$product_id]['has_custom_price'] 
                            ? $pricing_data[$product_id]['effective_price'] 
                            : ($variant['price'] ?: $product_result['data']['price'])
                    ];
                }
            }
        }
    }
    
    return successResponse($pricing_data);
}

/**
 * Map address fields for BigCommerce Orders API
 */
function mapAddressForOrdersAPI($address) {
    return array(
        'first_name' => $address['first_name'] ?? '',
        'last_name' => $address['last_name'] ?? '',
        'email' => $address['email'] ?? '',
        'company' => $address['company'] ?? '',
        'street_1' => $address['address1'] ?? $address['street_1'] ?? '',
        'street_2' => $address['address2'] ?? $address['street_2'] ?? '',
        'city' => $address['city'] ?? '',
        'state' => $address['state'] ?? '',
        'zip' => $address['zip'] ?? $address['postal_code'] ?? '',  // FIXED: Use 'zip' not 'postal_code'
        'country' => $address['country'] ?? '',
        'country_iso2' => $address['country_iso2'] ?? 'GB',
        'phone' => $address['phone'] ?? ''
    );
}

/**
 * Enhanced manual order creation with variant support
 */
function createManualOrderWithVariants($billing_info, $customer_id = null, $payment_method = 'Card Machine', $order_status = 'Pending') {
    if (empty($_SESSION['cart'])) {
        return errorResponse('Cart is empty');
    }
    
    logMessage("Creating manual order with variants - Customer: " . ($customer_id ?: 'Guest') . ", Payment: $payment_method");
    
    // Get customer details if customer_id is provided
    $customer_data = null;
    if ($customer_id) {
        $customer_url = API_BASE_V3 . "customers?id:in=" . $customer_id;
        $customer_result = makeApiCall($customer_url);
        
        if ($customer_result['success'] && isset($customer_result['data']['data'][0])) {
            $customer_data = $customer_result['data']['data'][0];
        }
    }
    
    // Prepare line items with simplified BigCommerce Orders API format
    $line_items = array();
    $total_ex_tax = 0;
    $total_inc_tax = 0;
    
    foreach ($_SESSION['cart'] as $item) {
        $quantity = intval($item['quantity']);
        $price_ex_tax = floatval($item['price']);
        $price_inc_tax = $price_ex_tax; // Assuming prices are inclusive
        
        // FIXED: Simplified BigCommerce Orders API format
        $line_item = array(
            'product_id' => intval($item['id']),
            'quantity' => $quantity
        );
        
        // Add variant as product_options if present (BigCommerce Orders API format)
        if (isset($item['variant_id']) && $item['variant_id']) {
            // For now, we'll use variant_id as a single option
            // In a full implementation, you'd convert variant_id to actual option_id/value pairs
            $line_item['variant_id'] = intval($item['variant_id']);
            logMessage("Adding variant to order: Product {$item['id']}, Variant {$item['variant_id']}");
        }
        
        $line_items[] = $line_item;
        $total_ex_tax += $price_ex_tax * $quantity;
        $total_inc_tax += $price_inc_tax * $quantity;
    }
    
    // Use provided billing info or selected address or defaults
    $raw_order_address = $billing_info ?: array(
        'first_name' => $customer_data ? $customer_data['first_name'] : 'In-Store',
        'last_name' => $customer_data ? $customer_data['last_name'] : 'Customer',
        'email' => $customer_data ? $customer_data['email'] : 'pos@store.local',
        'company' => $customer_data['company'] ?? '',
        'address1' => 'Store Address',
        'address2' => '',
        'city' => 'Store City',
        'state' => 'Store State',
        'zip' => 'Store ZIP',  // Use 'zip' not 'postal_code'
        'country' => 'United Kingdom',
        'country_iso2' => 'GB',
        'phone' => $customer_data['phone'] ?? ''
    );
    
    // FIXED: Map address fields for BigCommerce Orders API
    $order_address = mapAddressForOrdersAPI($raw_order_address);
    
    // Map order status to ID
    $status_mapping = array(
        'Pending' => 1,
        'Awaiting Payment' => 7,
        'Awaiting Fulfillment' => 11,
        'Completed' => 10
    );
    $status_id = isset($status_mapping[$order_status]) ? $status_mapping[$order_status] : 1;
    
    // Add variant information to staff notes
    $variant_info = '';
    foreach ($_SESSION['cart'] as $item) {
        if (isset($item['variant_id']) && $item['variant_id']) {
            $variant_info .= "Product {$item['name']} - Variant ID: {$item['variant_id']}\n";
        }
    }
    
    // Prepare order data
    $order_data = array(
        'status_id' => $status_id,
        'customer_id' => $customer_id ?: 0,
        'subtotal_ex_tax' => number_format($total_ex_tax, 2, '.', ''),
        'subtotal_inc_tax' => number_format($total_inc_tax, 2, '.', ''),
        'total_ex_tax' => number_format($total_ex_tax, 2, '.', ''),
        'total_inc_tax' => number_format($total_inc_tax, 2, '.', ''),
        'payment_method' => $payment_method,
        'billing_address' => $order_address,
        'shipping_addresses' => array(
            // FIXED: Remove unsupported shipping cost fields from address
            array_merge($order_address, array(
                'shipping_method' => 'Manual/In-Store Pickup'
                // Removed: base_cost, cost_ex_tax, cost_inc_tax (not supported in shipping address)
            ))
        ),
        'products' => $line_items,
        'staff_notes' => 'Manual order created via POS system on ' . date('Y-m-d H:i:s') . 
                        ($variant_info ? "\n\nProduct Variants:\n" . $variant_info : '')
    );
    
    $url = API_BASE_V2 . "orders";
    
    // ENHANCED DEBUG: Log the complete order data being sent to BigCommerce
    logMessage('MANUAL ORDER - Final order data structure: ' . json_encode($order_data, JSON_PRETTY_PRINT));
    logMessage('MANUAL ORDER - Billing address after mapping: ' . json_encode($order_data['billing_address'], JSON_PRETTY_PRINT));
    logMessage('MANUAL ORDER - Shipping address after mapping: ' . json_encode($order_data['shipping_addresses'][0], JSON_PRETTY_PRINT));
    
    $result = makeApiCall($url, 'POST', $order_data);
    
    if ($result['success']) {
        $_SESSION['cart'] = array();
        return successResponse(array(
            'order_id' => $result['data']['id'],
            'total' => $total_inc_tax,
            'payment_method' => $payment_method,
            'status' => $order_status,
            'variant_count' => count(array_filter($_SESSION['cart'], function($item) {
                return isset($item['variant_id']) && $item['variant_id'];
            }))
        ));
    } else {
        return errorResponse($result['error'] ?? 'Unknown error creating order', $result);
    }
}

/**
 * Get product variant details
 */
function getProductVariantDetails($product_id, $variant_id = null) {
    $url = API_BASE_V3 . "catalog/products/" . $product_id . "?include=variants,options";
    
    if ($variant_id) {
        $url = API_BASE_V3 . "catalog/products/" . $product_id . "/variants/" . $variant_id;
    }
    
    return makeApiCall($url);
}

/**
 * Enhanced function to get customer pricing for specific variants
 */
function getCustomerVariantPricing($customer_id, $product_id, $variant_id = null) {
    // Get base customer pricing
    $base_pricing = getCustomerProductPricing($customer_id, [$product_id]);
    
    if (!$base_pricing['success']) {
        return $base_pricing;
    }
    
    $pricing_data = $base_pricing['data'][$product_id];
    
    // If variant ID is specified, get variant-specific pricing
    if ($variant_id) {
        $variant_result = getProductVariantDetails($product_id, $variant_id);
        
        if ($variant_result['success']) {
            $variant_data = $variant_result['data'];
            
            // Calculate effective price for variant
            if ($pricing_data['has_custom_price']) {
                // Apply customer discount to variant price
                $base_product_price = floatval($variant_data['price']) ?: floatval($pricing_data['base_price']);
                $discount_multiplier = floatval($pricing_data['effective_price']) / floatval($pricing_data['base_price']);
                $effective_variant_price = $base_product_price * $discount_multiplier;
                
                $pricing_data['variant_price'] = $base_product_price;
                $pricing_data['effective_price'] = $effective_variant_price;
            } else {
                $pricing_data['variant_price'] = floatval($variant_data['price']);
                $pricing_data['effective_price'] = floatval($variant_data['price']);
            }
            
            $pricing_data['variant_id'] = $variant_id;
            $pricing_data['variant_sku'] = $variant_data['sku'];
            $pricing_data['variant_inventory'] = $variant_data['inventory_level'];
        }
    }
    
    return successResponse([$product_id => $pricing_data]);
}

/**
 * Inject billing address into checkout using Storefront API
 */
function injectBillingAddressToCheckout($checkout_id, $address) {
    $url = "/api/storefront/checkouts/" . $checkout_id . "/billing-address";
    $payload = array(
        "address" => array(
            "firstName" => $address['first_name'] ?? '',
            "lastName" => $address['last_name'] ?? '',
            "email" => $address['email'] ?? '',
            "company" => $address['company'] ?? '',
            "address1" => $address['address1'] ?? '',
            "address2" => $address['address2'] ?? '',
            "city" => $address['city'] ?? '',
            "stateOrProvinceCode" => $address['state'] ?? '',
            "countryCode" => $address['country'] ?? '',
            "postalCode" => $address['zip'] ?? ''
        )
    );
    // Use makeApiCall or a custom storefront API call function
    return makeApiCall($url, 'POST', $payload, true); // true = storefront API
}
?>