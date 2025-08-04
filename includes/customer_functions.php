<?php
/**
 * Customer Functions - V2 Customer Groups Implementation with Address Support
 * Fixed customer selection API endpoint and added address functionality
 */

/**
 * Search customers using BigCommerce API
 */
function searchCustomers($search, $load_all = false) {
    $all_customers = array();
    $seen_ids = array();
    $max_per_search = 100;
    
    if (!$load_all && strlen($search) >= 2) {
        $search_queries = array();
        $search_encoded = urlencode($search);
        
        // Search by name
        $search_queries[] = array(
            'url' => API_BASE_V3 . "customers?name:like=" . $search_encoded . "&limit=" . $max_per_search,
            'type' => 'name'
        );
        
        // Search by email
        if (strpos($search, '@') !== false || filter_var($search, FILTER_VALIDATE_EMAIL)) {
            $search_queries[] = array(
                'url' => API_BASE_V3 . "customers?email:like=" . $search_encoded . "&limit=" . $max_per_search,
                'type' => 'email'
            );
        }
        
        // REMOVED: Search by company (unsupported by BigCommerce API)
        // If company search is needed, fetch all customers and filter client-side in JS.
        
        // Execute search queries
        foreach ($search_queries as $query_info) {
            logMessage("Customer search URL ({$query_info['type']}): " . $query_info['url']);
            $result = makeApiCall($query_info['url']);
            
            if ($result['success'] && isset($result['data']['data'])) {
                foreach ($result['data']['data'] as $customer) {
                    if (!in_array($customer['id'], $seen_ids)) {
                        $seen_ids[] = $customer['id'];
                        $all_customers[] = $customer;
                    }
                }
                logMessage("Found " . count($result['data']['data']) . " customers via {$query_info['type']} search");
            }
        }
        
    } else {
        // Load all customers with pagination
        $page = 1;
        $per_page = 250;
        $max_pages = 5;
        
        do {
            $url = API_BASE_V3 . "customers?limit=" . $per_page . "&page=" . $page . "&sort=date_created:desc";
            $result = makeApiCall($url);
            
            if ($result['success'] && isset($result['data']['data'])) {
                $customers_page = $result['data']['data'];
                $all_customers = array_merge($all_customers, $customers_page);
                
                if (count($customers_page) < $per_page) {
                    break;
                }
            } else {
                break;
            }
            
            $page++;
        } while ($page <= $max_pages);
    }
    
    $max_results = $load_all ? 100 : 40;
    
    return successResponse(array(
        'data' => array_slice($all_customers, 0, $max_results),
        'total_found' => count($all_customers),
        'showing' => min($max_results, count($all_customers)),
        'search_term' => $search,
        'load_all' => $load_all
    ));
}

/**
 * Get customer addresses from BigCommerce API (V2) with normalized structure
 */
function getCustomerAddresses($customer_id) {
    if ($customer_id <= 0) {
        return errorResponse('Invalid customer ID provided');
    }
    
    logMessage("Getting customer addresses for customer ID: $customer_id");
    
    // Use V2 API for customer addresses
    $addresses_url = API_BASE_V2 . "customers/" . $customer_id . "/addresses";
    $addresses_result = makeApiCall($addresses_url);
    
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
    
    logMessage("Found " . count($addresses) . " addresses for customer $customer_id (normalized)");
    
    return successResponse($addresses);
}

/**
 * Get customer pricing using V2 customer groups method
 */
function getCustomerPricing($customer_id) {
    if ($customer_id <= 0) {
        return errorResponse('Invalid customer ID provided');
    }
    
    logMessage("Getting customer pricing for customer ID: $customer_id");
    
    // FIXED: Use correct API endpoint format with id:in filter
    $customer_url = API_BASE_V3 . "customers?id:in=" . $customer_id;
    $customer_result = makeApiCall($customer_url);
    
    if (!$customer_result['success'] || !isset($customer_result['data']['data']) || empty($customer_result['data']['data'])) {
        logMessage("Customer lookup failed");
        return errorResponse('Customer not found');
    }
    
    $customer = $customer_result['data']['data'][0];
    $customer_group_id = $customer['customer_group_id'] ?? 0;
    
    logMessage("Customer: {$customer['email']}, Customer Group ID: $customer_group_id");
    
    $pricing_info = array(
        'customer_id' => $customer_id,
        'customer_group_id' => $customer_group_id,
        'has_custom_pricing' => false,
        'price_lists' => array(),
        'customer_email' => $customer['email'] ?? 'unknown',
        'customer_name' => trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? '')),
        'method_used' => 'v2_customer_groups'
    );
    
    if ($customer_group_id <= 0) {
        logMessage("Customer not assigned to any customer group");
        return successResponse($pricing_info);
    }
    
    // Get customer group using V2 API
    $group_url = API_BASE_V2 . "customer_groups/" . $customer_group_id;
    logMessage("API call: $group_url");
    
    $group_result = makeApiCall($group_url);
    
    if (!$group_result['success'] || !isset($group_result['data'])) {
        logMessage("Failed to get customer group");
        return errorResponse('Failed to get customer group');
    }
    
    $customer_group = $group_result['data'];
    logMessage("Found customer group: {$customer_group['name']}");
    
    // Extract price list IDs from discount_rules
    $price_list_ids = array();
    
    if (isset($customer_group['discount_rules']) && is_array($customer_group['discount_rules'])) {
        foreach ($customer_group['discount_rules'] as $rule) {
            if (isset($rule['type']) && $rule['type'] === 'price_list' && isset($rule['price_list_id'])) {
                $price_list_ids[] = intval($rule['price_list_id']);
                logMessage("Found price list in discount rule: {$rule['price_list_id']}");
            }
        }
    }
    
    if (empty($price_list_ids)) {
        logMessage("No price list discount rules found");
        return successResponse($pricing_info);
    }
    
    // Get details for each price list
    $price_lists = array();
    foreach ($price_list_ids as $price_list_id) {
        $pricelist_url = API_BASE_V3 . "pricelists/" . $price_list_id;
        $pricelist_result = makeApiCall($pricelist_url);
        
        if ($pricelist_result['success'] && isset($pricelist_result['data']['data'])) {
            $price_list = $pricelist_result['data']['data'];
            
            // Check if active
            if (isset($price_list['active']) && !$price_list['active']) {
                logMessage("Price list {$price_list['name']} (ID: $price_list_id) is inactive, skipping");
                continue;
            }
            
            $price_lists[] = $price_list;
            logMessage("Added active price list: {$price_list['name']} (ID: {$price_list['id']})");
        }
    }
    
    if (!empty($price_lists)) {
        $pricing_info['price_lists'] = $price_lists;
        $pricing_info['has_custom_pricing'] = true;
        logMessage("Customer has custom pricing via V2 customer groups");
    }
    
    return successResponse($pricing_info);
}

/**
 * Get customer-specific pricing for products
 */
function getCustomerProductPricing($customer_id, $product_ids) {
    if ($customer_id <= 0 || empty($product_ids)) {
        return errorResponse('Invalid parameters');
    }
    
    // Ensure product IDs are integers
    $product_ids = array_map('intval', $product_ids);
    $product_ids = array_filter($product_ids, function($id) { return $id > 0; });
    
    if (empty($product_ids)) {
        return errorResponse('No valid product IDs provided');
    }
    
    logMessage("Getting customer product pricing - Customer: $customer_id, Products: " . implode(',', $product_ids));
    
    // Get customer pricing info
    $customer_pricing = getCustomerPricing($customer_id);
    
    if (!$customer_pricing['success']) {
        return $customer_pricing;
    }
    
    $pricing_data = $customer_pricing['data'];
    $product_pricing = array();
    
    // Initialize all products with no custom pricing
    foreach ($product_ids as $product_id) {
        $product_pricing[$product_id] = array(
            'has_custom_price' => false,
            'product_id' => intval($product_id)
        );
    }
    
    // If customer has no price lists, return early
    if (!$pricing_data['has_custom_pricing'] || empty($pricing_data['price_lists'])) {
        logMessage("Customer has no custom pricing, returning catalog prices");
        return successResponse($product_pricing);
    }
    
    logMessage("Customer has " . count($pricing_data['price_lists']) . " price lists");
    
    // Process each price list
    foreach ($pricing_data['price_lists'] as $price_list) {
        $price_list_id = $price_list['id'];
        $price_list_name = $price_list['name'] ?? "Price List $price_list_id";
        
        logMessage("Processing price list: $price_list_name (ID: $price_list_id)");
        
        // Get records for this price list
        $records_url = API_BASE_V3 . "pricelists/$price_list_id/records?limit=250";
        $records_result = makeApiCall($records_url);
        
        if (!$records_result['success'] || !isset($records_result['data']['data'])) {
            logMessage("Failed to get price records for price list $price_list_id");
            continue;
        }
        
        $all_records = $records_result['data']['data'];
        logMessage("Retrieved " . count($all_records) . " price records");
        
        // Filter records for our specific products
        foreach ($all_records as $record) {
            $record_product_id = $record['product_id'] ?? null;
            
            // Check if this record is for one of our products
            if ($record_product_id && in_array($record_product_id, $product_ids)) {
                logMessage("Found price record for product $record_product_id");
                
                // Determine effective price
                $effective_price = null;
                $price_source = null;
                
                // Priority: calculated_price > sale_price > price
                if (isset($record['calculated_price']) && is_numeric($record['calculated_price']) && $record['calculated_price'] > 0) {
                    $effective_price = floatval($record['calculated_price']);
                    $price_source = 'calculated_price';
                } elseif (isset($record['sale_price']) && is_numeric($record['sale_price']) && $record['sale_price'] > 0) {
                    $effective_price = floatval($record['sale_price']);
                    $price_source = 'sale_price';
                } elseif (isset($record['price']) && is_numeric($record['price']) && $record['price'] > 0) {
                    $effective_price = floatval($record['price']);
                    $price_source = 'price';
                }
                
                if ($effective_price !== null && $effective_price > 0) {
                    // Only update if this is the first custom price found
                    if (!$product_pricing[$record_product_id]['has_custom_price']) {
                        
                        $product_pricing[$record_product_id] = array(
                            'has_custom_price' => true,
                            'product_id' => intval($record_product_id),
                            'effective_price' => $effective_price,
                            'price_source' => $price_source,
                            'price_list_id' => $price_list_id,
                            'price_list_name' => $price_list_name,
                            'currency' => $record['currency'] ?? 'GBP'
                        );
                        
                        logMessage("SET CUSTOM PRICE for product $record_product_id: £$effective_price (from $price_source)");
                    }
                }
            }
        }
    }
    
    return successResponse($product_pricing);
}
?>
