<?php
/**
 * Enhanced BigCommerce API Functions with Product Variants Support
 * Contains functions for interacting with the BigCommerce API including product variations
 */

/**
 * Search products by keyword with variants
 */
function searchProducts($keyword, $page = 1, $limit = null) {
    if (strlen($keyword) < 2) {
        return errorResponse('Search keyword must be at least 2 characters');
    }

    $url = API_BASE_V3 . "catalog/products?keyword=" . urlencode($keyword) . "&include=images,variants,options";
    if ($limit !== null) {
        $url .= "&limit=" . intval($limit);
    }
    $url .= "&page=" . intval($page);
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
function getAllProducts($page = 1, $limit = null) {
    $url = API_BASE_V3 . "catalog/products?include=images,variants,options";
    if ($limit !== null) {
        $url .= "&limit=" . intval($limit);
    }
    $url .= "&page=" . intval($page);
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
 * FIXED: Map address with custom fields for BigCommerce Carts API
 * BigCommerce Carts API has specific requirements for custom fields
 */
function mapAddressForCartsAPI($address) {
    if (!$address || (!is_array($address) && !is_object($address))) {
        logMessage("mapAddressForCartsAPI: Invalid address data provided");
        return null;
    }
    
    logMessage("mapAddressForCartsAPI: Mapping address with custom fields for Carts API");
    logMessage("mapAddressForCartsAPI: Input address type: " . gettype($address));
    logMessage("mapAddressForCartsAPI: Input address: " . json_encode($address, JSON_PRETTY_PRINT));
    
    // Convert object to array if needed
    if (is_object($address)) {
        $address = (array) $address;
    }
    
    // Start with basic BigCommerce required fields
    $mapped = array(
        'first_name' => $address['first_name'] ?? '',
        'last_name' => $address['last_name'] ?? '',
        'company' => $address['company'] ?? '',
        'address1' => $address['street_1'] ?? ($address['address1'] ?? ''),
        'address2' => $address['street_2'] ?? ($address['address2'] ?? ''),
        'city' => $address['city'] ?? '',
        'state_or_province' => $address['state'] ?? ($address['state_or_province'] ?? ''),
        'postal_code' => $address['zip'] ?? ($address['postal_code'] ?? ''),
        'country' => $address['country'] ?? '',
        'country_iso2' => $address['country_iso2'] ?? 'GB',
        'phone' => $address['phone'] ?? '',
        'email' => $address['email'] ?? ''
    );
    
    logMessage("mapAddressForCartsAPI: Basic address mapped: " . json_encode($mapped, JSON_PRETTY_PRINT));
    
    // MULTIPLE APPROACHES FOR CUSTOM FIELDS - BigCommerce is picky about format
    if (isset($address['form_fields']) && is_array($address['form_fields']) && !empty($address['form_fields'])) {
        logMessage("mapAddressForCartsAPI: Processing " . count($address['form_fields']) . " custom form fields");
        
        // APPROACH 1: Standard form_fields format
        $custom_fields_v1 = array();
        
        // APPROACH 2: Custom fields format  
        $custom_fields_v2 = array();
        
        // APPROACH 3: Direct field mapping
        $direct_fields = array();
        
        foreach ($address['form_fields'] as $index => $field) {
            if (isset($field['name']) && isset($field['value']) && !empty($field['value'])) {
                // Handle array values (like checkboxes)
                $field_value = $field['value'];
                if (is_array($field_value)) {
                    $field_value = implode(', ', $field_value);
                }
                
                // APPROACH 1: BigCommerce Carts API format attempt 1
                $custom_fields_v1[] = array(
                    'field_id' => $field['id'] ?? $field['name'],
                    'field_value' => $field_value
                );
                
                // APPROACH 2: Alternative format attempt 2
                $custom_fields_v2[] = array(
                    'name' => $field['name'],
                    'value' => $field_value
                );
                
                // APPROACH 3: Direct field assignment
                $safe_field_name = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($field['name']));
                $direct_fields[$safe_field_name] = $field_value;
                
                logMessage("mapAddressForCartsAPI: Processed field: {$field['name']} = {$field_value}");
            }
        }
        
        // Try different formats - BigCommerce documentation is unclear on which works
        if (!empty($custom_fields_v1)) {
            $mapped['form_fields'] = $custom_fields_v1;
            logMessage("mapAddressForCartsAPI: Added form_fields (v1 format): " . json_encode($custom_fields_v1, JSON_PRETTY_PRINT));
        }
        
        if (!empty($custom_fields_v2)) {
            $mapped['custom_fields'] = $custom_fields_v2;
            logMessage("mapAddressForCartsAPI: Added custom_fields (v2 format): " . json_encode($custom_fields_v2, JSON_PRETTY_PRINT));
        }
        
        if (!empty($direct_fields)) {
            // Add as direct properties with prefix to avoid conflicts
            foreach ($direct_fields as $key => $value) {
                $mapped['custom_' . $key] = $value;
            }
            logMessage("mapAddressForCartsAPI: Added direct custom fields: " . json_encode($direct_fields, JSON_PRETTY_PRINT));
        }
        
        // Store original form fields for debugging
        $mapped['_debug_original_form_fields'] = $address['form_fields'];
        
    } else {
        logMessage("mapAddressForCartsAPI: No form fields found to process");
    }
    
    logMessage("mapAddressForCartsAPI: Final mapped address with all custom field attempts: " . json_encode($mapped, JSON_PRETTY_PRINT));
    
    return $mapped;
}

/**
 * FIXED: Add custom fields to cart data (cart-level, not address-level)
 * BigCommerce might expect custom fields at cart level rather than address level
 */
function addCustomFieldsToCartData($cart_data, $customer_data, $address_data) {
    logMessage("addCustomFieldsToCartData: Starting to add custom fields to cart level");
    
    $all_custom_fields = array();
    
    // Collect customer custom fields
    if ($customer_data && isset($customer_data['form_fields']) && is_array($customer_data['form_fields'])) {
        foreach ($customer_data['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty($field['value'])) {
                $field_value = is_array($field['value']) ? implode(', ', $field['value']) : $field['value'];
                $all_custom_fields[] = array(
                    'name' => 'Customer: ' . $field['name'],
                    'value' => $field_value,
                    'type' => 'customer'
                );
            }
        }
    }
    
    // Collect address custom fields
    if ($address_data && isset($address_data['form_fields']) && is_array($address_data['form_fields'])) {
        foreach ($address_data['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty($field['value'])) {
                $field_value = is_array($field['value']) ? implode(', ', $field['value']) : $field['value'];
                $all_custom_fields[] = array(
                    'name' => 'Address: ' . $field['name'],
                    'value' => $field_value,
                    'type' => 'address'
                );
            }
        }
    }
    
    if (!empty($all_custom_fields)) {
        // Try multiple cart-level custom field formats
        $cart_data['custom_fields'] = $all_custom_fields;
        $cart_data['notes'] = 'Custom Fields: ' . json_encode($all_custom_fields);
        
        // Also try as cart attributes
        $cart_data['cart_attributes'] = array();
        foreach ($all_custom_fields as $field) {
            $cart_data['cart_attributes'][] = array(
                'attribute_id' => $field['name'],
                'attribute_value' => $field['value']
            );
        }
        
        logMessage("addCustomFieldsToCartData: Added " . count($all_custom_fields) . " custom fields to cart level");
        logMessage("addCustomFieldsToCartData: Custom fields: " . json_encode($all_custom_fields, JSON_PRETTY_PRINT));
    }
    
    return $cart_data;
}

/**
 * FIXED: Map customer custom fields for BigCommerce Carts API
 */
function mapCustomerFieldsForCartsAPI($customer_data) {
    if (!$customer_data || !is_array($customer_data)) {
        return array();
    }
    
    $custom_fields = array();
    
    // Check if customer has form fields
    if (isset($customer_data['form_fields']) && is_array($customer_data['form_fields'])) {
        logMessage("mapCustomerFieldsForCartsAPI: Processing " . count($customer_data['form_fields']) . " customer custom fields");
        
        foreach ($customer_data['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty($field['value'])) {
                $custom_fields[] = array(
                    'field_id' => $field['id'] ?? $field['name'],
                    'field_value' => is_array($field['value']) ? implode(', ', $field['value']) : $field['value']
                );
                logMessage("mapCustomerFieldsForCartsAPI: Added customer field: {$field['name']} = " . (is_array($field['value']) ? implode(', ', $field['value']) : $field['value']));
            }
        }
    }
    
    return $custom_fields;
}

/**
 * Helper: Fetch full address details from BigCommerce API by address ID
 */
function fetchAddressById($customer_id, $address_id) {
    $url = API_BASE_V3 . "customers/" . $customer_id . "/addresses/" . $address_id;
    $result = makeApiCall($url);
    if ($result['success'] && isset($result['data'])) {
        return $result['data'];
    }
    return null;
}

/**
 * ENHANCED: Create BigCommerce cart with address support (fetches full address details)
 */
function createBigCommerceCart($customer_id = null) {
    error_log("✅ ENHANCED: createBigCommerceCart called with customer_id: " . ($customer_id ?: 'NULL'));
    error_log("✅ ENHANCED: Session selected_customer: " . json_encode($_SESSION['selected_customer'] ?? []));
    error_log("✅ ENHANCED: Session cart contents: " . json_encode($_SESSION['cart'] ?? []));

    logMessage("🔍 ENHANCED DEBUG: Cart creation starting...");
    logMessage("🔍 ENHANCED DEBUG: Customer ID: " . ($customer_id ?: 'NULL'));
    logMessage("🔍 ENHANCED DEBUG: Selected address: " . json_encode($_SESSION['selected_customer']['selected_address'] ?? null));
    logMessage("🔍 ENHANCED DEBUG: Customer data: " . json_encode($_SESSION['selected_customer']['customer_data'] ?? null));

    if (empty($_SESSION['cart'])) {
        error_log("❌ ENHANCED: Cart is empty, returning error");
        return errorResponse('Cart is empty');
    }

    $selected_address = $_SESSION['selected_customer']['selected_address'] ?? null;
    $customer_data = $_SESSION['selected_customer']['customer_data'] ?? null;

    $full_address = null;
    if ($selected_address && isset($selected_address['id']) && $customer_id) {
        logMessage("✅ ENHANCED: Fetching full address details for address ID: " . $selected_address['id']);
        $full_address = fetchAddressById($customer_id, $selected_address['id']);
        logMessage("✅ ENHANCED: Full address fetched: " . json_encode($full_address));
    }

    // Build line items with custom/variant pricing
    $line_items = array();
    foreach ($_SESSION['cart'] as $item) {
        $line_item = array(
            'quantity' => intval($item['quantity']),
            'product_id' => intval($item['id'])
        );
        if (isset($item['variant_id']) && $item['variant_id']) {
            $line_item['variant_id'] = intval($item['variant_id']);
            // Use variant price if available
            if (isset($item['price'])) {
                $line_item['list_price'] = floatval($item['price']);
            }
        } else {
            // Use product price if available
            if (isset($item['price'])) {
                $line_item['list_price'] = floatval($item['price']);
            }
        }
        $line_items[] = $line_item;
    }

    $cart_data = array('line_items' => $line_items);
    if ($customer_id) {
        $cart_data['customer_id'] = intval($customer_id);
        error_log("✅ ENHANCED: Creating cart with customer ID: " . $customer_id);
    }
    
    // EXPERIMENTAL: Add custom fields at cart level (multiple approaches)
    if ($customer_data || $selected_address) {
        logMessage("🛠️ EXPERIMENTAL: Trying cart-level custom fields approach");
        $cart_data = addCustomFieldsToCartData($cart_data, $customer_data, $selected_address);
    }

    // Address validation and inclusion with improved debugging
    $address_to_send = $full_address ?: $selected_address;
    $validation_errors = array();
    $required_fields = array('first_name', 'last_name', 'address1', 'city', 'state_or_province', 'postal_code');
    $has_valid_address = true;
    
    logMessage("🔍 ENHANCED DEBUG: Address validation starting...");
    logMessage("🔍 ENHANCED DEBUG: full_address type: " . gettype($full_address));
    logMessage("🔍 ENHANCED DEBUG: selected_address type: " . gettype($selected_address));
    logMessage("🔍 ENHANCED DEBUG: address_to_send: " . json_encode($address_to_send, JSON_PRETTY_PRINT));
    
    if ($address_to_send) {
        // Check if this is just a form_fields array or a full address
        if (is_array($address_to_send) && isset($address_to_send[0]) && isset($address_to_send[0]['name'])) {
            logMessage("🔍 ENHANCED DEBUG: Detected form_fields array as address_to_send");
            // This appears to be just the form_fields - get the full address from session
            $full_address_from_session = $_SESSION['selected_customer']['selected_address'] ?? null;
            if ($full_address_from_session) {
                logMessage("🔍 ENHANCED DEBUG: Using full address from session, form_fields from address_to_send");
                $address_to_send = $full_address_from_session;
                // The form fields will be handled by the mapping function
            }
        }
        
        foreach ($required_fields as $field) {
            if (empty($address_to_send[$field]) || $address_to_send[$field] === null) {
                $validation_errors[] = "Missing billing address field: $field";
                logMessage("❌ DEBUG: Missing field '$field' - value: '" . ($address_to_send[$field] ?? 'NULL') . "'");
                $has_valid_address = false;
            }
        }
        logMessage("🔍 DEBUG: Address before validation: " . json_encode($address_to_send));
    }

    if ($address_to_send && $has_valid_address) {
        // FIXED: Use Cart API address mapping (address1, address2, state_or_province, postal_code format)
        logMessage("createBigCommerceCart: Mapping address for BigCommerce CARTS API");
        $billing_address = mapAddressForCartsAPI($address_to_send); // Cart API format
        $shipping_address = $billing_address;
        
        if ($billing_address) {
            $cart_data['billing_address'] = $billing_address;
            $cart_data['shipping_addresses'] = array($shipping_address);
            logMessage("✅ ENHANCED: Address data with custom fields validated and added to cart payload");
            logMessage("✅ ENHANCED: Billing address (with custom fields): " . json_encode($billing_address));
        }
    } else if ($address_to_send && !$has_valid_address) {
        logMessage("⚠️ ENHANCED: Address validation failed - missing required fields: " . implode(', ', $validation_errors));
        logMessage("⚠️ ENHANCED: Cart will be created without address data - customer's default address will be used");
        logMessage("💡 TIP: Check if the selected address has all required fields filled in BigCommerce");
    } else {
        logMessage("⚠️ ENHANCED: No address data available - cart will use BigCommerce defaults");
        logMessage("⚠️ ENHANCED: Reason - selected_address: " . ($selected_address ? 'EXISTS' : 'NULL') . ", customer_data: " . ($customer_data ? 'EXISTS' : 'NULL'));
    }

    error_log("✅ ENHANCED: Cart data being sent to API: " . json_encode($cart_data));
    $url = API_BASE_V3 . "carts?include=redirect_urls";
    error_log("✅ ENHANCED: API URL: " . $url);
    $result = makeApiCall($url, 'POST', $cart_data);
    error_log("✅ ENHANCED: makeApiCall result: " . json_encode($result));

    if ($result['success'] && isset($result['data']['data']['id'])) {
        $_SESSION['cart'] = array();
        $cart_response = $result['data']['data'];
        error_log("✅ ENHANCED: Cart created successfully with address data. Response: " . json_encode($cart_response));
        $response_data = array(
            'cart_id' => $cart_response['id'],
            'redirect_url' => $cart_response['redirect_urls']['cart_url'] ?? null,
            'checkout_url' => $cart_response['redirect_urls']['checkout_url'] ?? null,
            'embedded_checkout_url' => $cart_response['redirect_urls']['embedded_checkout_url'] ?? null,
            'customer_id' => $customer_id,
            'selected_address_id' => $selected_address['id'] ?? null,
            'address_included' => !empty($cart_data['billing_address']),
            'cart_data_sent' => $cart_data
        );
        logMessage("✅ ENHANCED: Cart creation successful with address integration");
        logMessage("✅ ENHANCED: Address included in cart: " . ($response_data['address_included'] ? 'YES' : 'NO'));
        return successResponse($response_data);
    } else {
        error_log("❌ ENHANCED: Cart creation failed. API response: " . json_encode($result));
        logMessage("❌ ENHANCED: Cart creation failed: " . json_encode($result));
        return $result;
    }
}

/**
 * Get customer-specific pricing for products with variants
 */
function getCustomerProductPricingWithVariants($customer_id, $product_ids) {
    logMessage("getCustomerProductPricingWithVariants: Called with customer_id: $customer_id, product_ids: " . json_encode($product_ids));

    $pricing_data = [];

    foreach ($product_ids as $product_id) {
        $base_pricing = getCustomerProductPricing($customer_id, [$product_id]);

        if ($base_pricing['success']) {
            $pricing_data[$product_id] = $base_pricing['data'][$product_id];
            $pricing_data[$product_id]['variants'] = [];

            $product_result = getProduct($product_id);
            if ($product_result['success'] && isset($base_pricing['data'][$product_id]['price_lists'])) {
                foreach ($base_pricing['data'][$product_id]['price_lists'] as $price_list) {
                    $price_list_id = $price_list['id'];

                    // Fetch price records for the price list
                    $url = API_BASE_V3 . "pricelists/" . $price_list_id . "/records?product_id:in=" . $product_id;
                    $price_records_result = makeApiCall($url);

                    if ($price_records_result['success'] && isset($price_records_result['data'])) {
                        foreach ($price_records_result['data'] as $record) {
                            $variant_id = $record['variant_id'] ?? null;
                            $calculated_price = $record['calculated_price'] ?? null;

                            if ($variant_id && $calculated_price !== null) {
                                // Ensure unique mapping for each variant
                                if (!isset($pricing_data[$product_id]['variants'][$variant_id])) {
                                    $pricing_data[$product_id]['variants'][$variant_id] = [
                                        'variant_id' => $variant_id,
                                        'calculated_price' => $calculated_price,
                                        'currency' => $record['currency'] ?? 'usd'
                                    ];
                                } else {
                                    logMessage("Duplicate pricing record for variant_id: $variant_id in product_id: $product_id");
                                }
                            } else {
                                logMessage("Missing variant_id or calculated_price in price record for product_id: $product_id");
                            }
                        }
                    } else {
                        logMessage("Failed to fetch price records for price_list_id: $price_list_id, product_id: $product_id");
                    }
                }
            }
        } else {
            $pricing_data[$product_id] = [
                'has_custom_price' => false,
                'product_id' => intval($product_id),
                'variants' => []
            ];
        }
    }

    logMessage("getCustomerProductPricingWithVariants: Returning pricing data: " . json_encode($pricing_data));
    return successResponse($pricing_data);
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

        // FIXED: Include price in BigCommerce Orders API line items
        // This ensures custom pricing is applied to the order
        $line_item = array(
            'product_id' => intval($item['id']),
            'quantity' => $quantity,
            'price_ex_tax' => $price_ex_tax,
            'price_inc_tax' => $price_inc_tax
        );
        if (isset($item['variant_id']) && $item['variant_id']) {
            $line_item['variant_id'] = intval($item['variant_id']);
            logMessage("Adding variant to order: Product {$item['id']}, Variant {$item['variant_id']}, Price: £{$price_ex_tax}");
        } else {
            logMessage("Adding product to order: Product {$item['id']}, Price: £{$price_ex_tax}");
        }

        $line_items[] = $line_item;
        $total_ex_tax += $price_ex_tax * $quantity;
        $total_inc_tax += $price_inc_tax * $quantity;
    }
    
// ENHANCED: Handle addresses for Orders API
// IMPORTANT: Use full address details for both billing and shipping
// BigCommerce Orders API seems to have issues with ID references for shipping addresses
$selected_address = $_SESSION['selected_customer']['selected_address'] ?? null;
if ($selected_address && isset($selected_address['id'])) {
    logMessage("createManualOrderWithVariants: Address available with ID {$selected_address['id']}");
    
    // For billing address: Use full address details
    $billing_address_data = mapAddressForOrdersAPI($selected_address);
    logMessage("createManualOrderWithVariants: Billing address mapped with full details");
    
    // For shipping address: Also use full address details (not ID reference)
    $shipping_address_data = mapAddressForOrdersAPI($selected_address);
    if ($shipping_address_data) {
        $shipping_address_data['shipping_method'] = 'Manual/In-Store Pickup';
    }
    logMessage("createManualOrderWithVariants: Shipping address mapped with full details");
} else {
    $billing_address_data = null;
    $shipping_address_data = null;
    logMessage("createManualOrderWithVariants: No address ID available - billing and shipping addresses will be handled by customer/system defaults");
}
    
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
    
    // ENHANCED: Extract custom fields directly for staff notes (since we're using address references)
    $custom_fields_for_notes = array();
    if ($selected_address && isset($selected_address['form_fields']) && is_array($selected_address['form_fields'])) {
        logMessage("createManualOrderWithVariants: Processing " . count($selected_address['form_fields']) . " custom form fields for staff notes");
        logMessage("createManualOrderWithVariants: Full selected address data: " . json_encode($selected_address, JSON_PRETTY_PRINT));
        
        foreach ($selected_address['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty($field['value'])) {
                // Handle array values (like checkboxes) by converting to string
                $field_value = $field['value'];
                if (is_array($field_value)) {
                    $field_value = implode(', ', $field_value);
                }
                
                $custom_fields_for_notes[] = "{$field['name']}: {$field_value}";
                logMessage("createManualOrderWithVariants: Custom field for staff notes: {$field['name']} = {$field_value}");
            }
        }
    } else {
        logMessage("createManualOrderWithVariants: No custom fields found - selected_address available: " . ($selected_address ? 'YES' : 'NO'));
        if ($selected_address && !isset($selected_address['form_fields'])) {
            logMessage("createManualOrderWithVariants: selected_address exists but has no form_fields key");
        }
        if ($selected_address && isset($selected_address['form_fields']) && !is_array($selected_address['form_fields'])) {
            logMessage("createManualOrderWithVariants: form_fields exists but is not an array: " . gettype($selected_address['form_fields']));
        }
    }
    
    // ENHANCED: Include custom fields in staff notes
    $custom_fields_notes = '';
    if (!empty($custom_fields_for_notes)) {
        $custom_fields_notes = "\n\nCustomer Custom Fields:\n" . implode("\n", $custom_fields_for_notes);
        logMessage("createManualOrderWithVariants: Including " . count($custom_fields_for_notes) . " custom fields in staff notes");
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
        'products' => $line_items,
        'staff_notes' => 'Manual order created via POS system on ' . date('Y-m-d H:i:s') . 
                        ($variant_info ? "\n\nProduct Variants:\n" . $variant_info : '') .
                        $custom_fields_notes
    );

    // Add billing address (required field - use same as shipping address)
    if ($billing_address_data) {
        $order_data['billing_address'] = $billing_address_data;
    }
    
    // Add shipping addresses if available
    if ($shipping_address_data) {
        $order_data['shipping_addresses'] = array($shipping_address_data);
    }
    
    $url = API_BASE_V2 . "orders";
    
    // ENHANCED DEBUG: Log the complete order data being sent to BigCommerce
    logMessage('MANUAL ORDER - Final order data structure: ' . json_encode($order_data, JSON_PRETTY_PRINT));
    if (isset($order_data['billing_address'])) {
        logMessage('MANUAL ORDER - Using billing address (full details)');
    } else {
        logMessage('MANUAL ORDER - No billing address set');
    }
    if ($shipping_address_data) {
        logMessage('MANUAL ORDER - Using shipping address (full details)');
    } else {
        logMessage('MANUAL ORDER - No shipping address set');
    }
    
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

/**
 * Helper function to ensure CLIENT_SECRET is configured
 */
function ensureClientSecretConfigured() {
    if (!defined('CLIENT_SECRET') || CLIENT_SECRET === 'your_client_secret_here') {
        logMessage("⚠️ CLIENT_SECRET not configured - JWT auto-login will not work");
        return false;
    }
    return true;
}

/**
 * FIXED: Map address for BigCommerce Orders API with custom fields support
 * Orders API expects: street_1, street_2, state, zip (NOT address1, address2, state_or_province, postal_code)
 */
function mapAddressForOrdersAPI($address) {
    if (!$address || !is_array($address)) {
        logMessage("mapAddressForOrdersAPI: Invalid address data provided");
        return null;
    }
    
    logMessage("mapAddressForOrdersAPI: Mapping address for ORDERS API (street_1, street_2, state, zip format)");
    logMessage("mapAddressForOrdersAPI: Input address: " . json_encode($address, JSON_PRETTY_PRINT));
    
    // CRITICAL FIX: Orders API requires street_1, street_2, state, zip format
    // Also fix country field - Orders API expects country_iso2 format, not full country name
    
    // Map country name to ISO2 code if needed
    $country_iso2 = $address['country_iso2'] ?? 'GB';
    $country_name = $address['country'] ?? '';
    
    // If we have a full country name but no ISO2, try to map it
    if (empty($country_iso2) || $country_iso2 === 'GB') {
        if (!empty($country_name)) {
            $country_mapping = array(
                'United Kingdom' => 'GB',
                'United States' => 'US',
                'Canada' => 'CA',
                'Australia' => 'AU',
                'Germany' => 'DE',
                'France' => 'FR',
                'Italy' => 'IT',
                'Spain' => 'ES',
                'Netherlands' => 'NL',
                'Belgium' => 'BE',
                'Ireland' => 'IE',
                'New Zealand' => 'NZ'
            );
            
            if (isset($country_mapping[$country_name])) {
                $country_iso2 = $country_mapping[$country_name];
                logMessage("mapAddressForOrdersAPI: Mapped country '$country_name' to ISO2 code '$country_iso2'");
            }
        }
    }
    
    $mapped = array(
        'first_name' => $address['first_name'] ?? '',
        'last_name' => $address['last_name'] ?? '',
        'company' => $address['company'] ?? '',
        'street_1' => $address['address1'] ?? ($address['street_1'] ?? ''),
        'street_2' => $address['address2'] ?? ($address['street_2'] ?? ''),
        'city' => $address['city'] ?? '',
        'state' => $address['state_or_province'] ?? ($address['state'] ?? ''),
        'zip' => $address['postal_code'] ?? ($address['zip'] ?? ''),
        'country' => $country_name,
        'country_iso2' => $country_iso2,
        'phone' => $address['phone'] ?? ''
    );
    
    logMessage("mapAddressForOrdersAPI: Using country: '$country_name' with ISO2: '$country_iso2'");
    
    // CRITICAL: Handle email field - BigCommerce rejects empty emails
    $email = $address['email'] ?? '';
    if (empty($email) && isset($_SESSION['selected_customer']['customer_data']['email'])) {
        // Use customer's email from session if address email is empty
        $email = $_SESSION['selected_customer']['customer_data']['email'];
        logMessage("mapAddressForOrdersAPI: Using customer email from session: $email");
    }
    if (!empty($email)) {
        $mapped['email'] = $email;
        logMessage("mapAddressForOrdersAPI: Added email field: $email");
    } else {
        logMessage("mapAddressForOrdersAPI: Skipping empty email field to avoid BigCommerce validation error");
    }
    
    // CRITICAL: Custom form fields should NOT be added directly to Orders API address objects
    // BigCommerce Orders API only accepts standard address fields
    $custom_fields_for_notes = array();
    if (isset($address['form_fields']) && is_array($address['form_fields'])) {
        logMessage("mapAddressForOrdersAPI: Processing " . count($address['form_fields']) . " custom form fields for staff notes");
        
        foreach ($address['form_fields'] as $field) {
            if (isset($field['name']) && isset($field['value']) && !empty($field['value'])) {
                // Handle array values (like checkboxes) by converting to string
                $field_value = $field['value'];
                if (is_array($field_value)) {
                    $field_value = implode(', ', $field_value);
                    logMessage("mapAddressForOrdersAPI: Converted array field {$field['name']} to string: {$field_value}");
                }
                
                // Store for staff notes instead of adding to address
                $custom_fields_for_notes[] = "{$field['name']}: {$field_value}";
                logMessage("mapAddressForOrdersAPI: Prepared custom field for staff notes: {$field['name']} = {$field_value}");
            }
        }
    }
    
    // Store custom fields in a way that can be retrieved later for staff notes
    if (!empty($custom_fields_for_notes)) {
        global $order_custom_fields_for_notes;
        $order_custom_fields_for_notes = $custom_fields_for_notes;
        logMessage("mapAddressForOrdersAPI: Stored " . count($custom_fields_for_notes) . " custom fields for order notes");
    }
    
    // NOTE: We deliberately do NOT add custom fields directly to the address object
    // because BigCommerce Orders API only accepts standard address fields.
    // Custom fields are handled separately in staff_notes.
    
    logMessage("mapAddressForOrdersAPI: Final mapped address for Orders API: " . json_encode($mapped, JSON_PRETTY_PRINT));
    logMessage("mapAddressForOrdersAPI: ✅ Successfully mapped address - using Orders API format (street_1, street_2, state, zip)");
    
    return $mapped;
}

/**
 * Fetch customer metafield for Fitter Notes
 */
function getCustomerFitterNotes($customer_id) {
    $url = API_BASE_V3 . "customers/" . $customer_id . "/metafields?namespace=Sales%20Department&key=Fitter%20Notes";
    $result = makeApiCall($url);

    if ($result['success'] && isset($result['data'][0])) {
        return $result['data'][0];
    }

    return null;
}

/**
 * Update customer metafield for Fitter Notes
 */
function updateCustomerFitterNotes($customer_id, $notes) {
    // First, check if the metafield exists
    $get_url = API_BASE_V3 . "customers/" . $customer_id . "/metafields?namespace=Sales%20Department&key=Fitter%20Notes";
    $get_result = makeApiCall($get_url);



    if ($get_result['success'] && isset($get_result['data'][0]['id'])) {
        // Metafield exists, update it (flat payload, include id)
        $metafield_id = $get_result['data'][0]['id'];
        $put_url = API_BASE_V3 . "customers/" . $customer_id . "/metafields/" . $metafield_id;
        $payload = [
            "permission_set" => "write_and_sf_access",
            "namespace" => "Sales Department",
            "key" => "Fitter Notes",
            "value" => $notes,
            "description" => "Notes for the fitter",
            "id" => $metafield_id
        ];
        $result = makeApiCall($put_url, 'PUT', $payload);
    } else {
        // Metafield does not exist, create it (wrap in metafield)
        $post_url = API_BASE_V3 . "customers/" . $customer_id . "/metafields";
        $payload = [
            "metafield" => [
                "permission_set" => "write_and_sf_access",
                "namespace" => "Sales Department",
                "key" => "Fitter Notes",
                "value" => $notes,
                "description" => "Notes for the fitter"
            ]
        ];
        $result = makeApiCall($post_url, 'POST', $payload);
    }

    return $result;
}
?>