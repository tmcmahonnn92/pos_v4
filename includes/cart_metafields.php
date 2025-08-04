<?php
/**
 * BigCommerce Cart Metafields Management
 * Handles adding, updating, and managing cart metafields including address_id
 */

/**
 * Add metafield to a BigCommerce cart
 * @param string $cart_id The cart ID
 * @param string $namespace The metafield namespace (e.g., 'address')
 * @param string $key The metafield key (e.g., 'selected_address_id')
 * @param string $value The metafield value
 * @param string $permission_set Permission level for the metafield
 * @param string $description Optional description
 * @return array API response
 */
function addCartMetafield($cart_id, $namespace, $key, $value, $permission_set = 'write_and_sf_access', $description = '') {
    if (!$cart_id || !$namespace || !$key || !$value) {
        return errorResponse('Missing required metafield parameters');
    }

    $metafield_data = [
        'permission_set' => $permission_set,
        'namespace' => $namespace,
        'key' => $key,
        'value' => (string)$value,
        'description' => $description
    ];

    $url = API_BASE_V3 . "carts/{$cart_id}/metafields";
    $result = makeApiCall($url, 'POST', $metafield_data);
    
    logMessage("Cart metafield creation - URL: {$url}");
    logMessage("Cart metafield data sent: " . json_encode($metafield_data));
    logMessage("Cart metafield API response: " . json_encode($result));
    
    return $result;
}

/**
 * Add address ID metafield to cart
 * @param string $cart_id The cart ID
 * @param string $address_id The selected address ID
 * @return array API response
 */
function addAddressMetafieldToCart($cart_id, $address_id) {
    return addCartMetafield(
        $cart_id,
        'address',
        'selected_address_id',
        $address_id,
        'write_and_sf_access',
        'Selected customer address ID for this cart'
    );
}

/**
 * Add preferred address ID metafield for account custom form
 * @param string $cart_id The cart ID
 * @param string $address_id The selected address ID
 * @return array API response
 */
function addPreferredAddressMetafieldToCart($cart_id, $address_id) {
    return addCartMetafield(
        $cart_id,
        'account_form',
        'preferred_address_id',
        $address_id,
        'write_and_sf_access',
        'Preferred Address ID for account custom form field'
    );
}

/**
 * Update customer account form field with preferred address ID
 * @param int $customer_id Customer ID
 * @param string $address_id The selected address ID
 * @return array API response
 */
function updateCustomerPreferredAddressField($customer_id, $address_id) {
    if (!$customer_id || !$address_id) {
        return errorResponse('Missing required parameters: customer_id and address_id');
    }

    // First, get current customer data to preserve existing form fields
    $get_url = API_BASE_V3 . "customers/{$customer_id}";
    $current_customer_result = makeApiCall($get_url, 'GET');
    
    if (!$current_customer_result['success']) {
        logMessage("Failed to retrieve customer {$customer_id}: " . json_encode($current_customer_result));
        return errorResponse('Failed to retrieve current customer data', $current_customer_result);
    }
    
    $customer_data = $current_customer_result['data']['data'] ?? [];
    $existing_form_fields = $customer_data['form_fields'] ?? [];
    
    // Find if Preferred Address ID field already exists
    $preferred_address_field_found = false;
    foreach ($existing_form_fields as &$field) {
        if ($field['name'] === 'Preferred Address ID') {
            $field['value'] = (string)$address_id;
            $preferred_address_field_found = true;
            break;
        }
    }
    
    // If field doesn't exist, add it
    if (!$preferred_address_field_found) {
        $existing_form_fields[] = [
            'name' => 'Preferred Address ID',
            'value' => (string)$address_id
        ];
    }
    
    // Prepare update data in the correct format for bulk update
    $update_data = [
        [
            'id' => (int)$customer_id,
            'form_fields' => $existing_form_fields
        ]
    ];
    
    // Update customer with new form fields using bulk endpoint
    $update_url = API_BASE_V3 . "customers";
    $result = makeApiCall($update_url, 'PUT', $update_data);
    
    logMessage("Update customer preferred address field - URL: {$update_url}");
    logMessage("Update customer data sent: " . json_encode($update_data));
    logMessage("Update customer API response: " . json_encode($result));
    
    if ($result['success']) {
        logMessage("Successfully updated customer {$customer_id} preferred address field to: {$address_id}");
    } else {
        logMessage("Failed to update customer {$customer_id} preferred address field: " . json_encode($result));
    }
    
    return $result;
}

/**
 * Add multiple metafields to cart
 * @param string $cart_id The cart ID
 * @param array $metafields Array of metafields to add
 * @return array Combined results
 */
function addMultipleCartMetafields($cart_id, $metafields) {
    $results = [];
    
    foreach ($metafields as $metafield) {
        $result = addCartMetafield(
            $cart_id,
            $metafield['namespace'],
            $metafield['key'],
            $metafield['value'],
            $metafield['permission_set'] ?? 'write_and_sf_access',
            $metafield['description'] ?? ''
        );
        
        $results[] = [
            'namespace' => $metafield['namespace'],
            'key' => $metafield['key'],
            'success' => $result['success'],
            'error' => $result['success'] ? null : $result['error']
        ];
    }
    
    return [
        'success' => true,
        'data' => $results
    ];
}

/**
 * Get cart metafields
 * @param string $cart_id The cart ID
 * @return array API response with metafields
 */
function getCartMetafields($cart_id) {
    $url = API_BASE_V3 . "carts/{$cart_id}/metafields";
    $result = makeApiCall($url, 'GET');
    
    logMessage("Get cart metafields - URL: {$url}");
    logMessage("Get cart metafields response: " . json_encode($result));
    
    return $result;
}

/**
 * Update cart metafield
 * @param string $cart_id The cart ID
 * @param string $metafield_id The metafield ID
 * @param array $update_data Updated metafield data
 * @return array API response
 */
function updateCartMetafield($cart_id, $metafield_id, $update_data) {
    $url = API_BASE_V3 . "carts/{$cart_id}/metafields/{$metafield_id}";
    $result = makeApiCall($url, 'PUT', $update_data);
    
    logMessage("Update cart metafield - URL: {$url}");
    logMessage("Update cart metafield data: " . json_encode($update_data));
    logMessage("Update cart metafield response: " . json_encode($result));
    
    return $result;
}

/**
 * Delete cart metafield
 * @param string $cart_id The cart ID
 * @param string $metafield_id The metafield ID
 * @return array API response
 */
function deleteCartMetafield($cart_id, $metafield_id) {
    $url = API_BASE_V3 . "carts/{$cart_id}/metafields/{$metafield_id}";
    $result = makeApiCall($url, 'DELETE');
    
    logMessage("Delete cart metafield - URL: {$url}");
    logMessage("Delete cart metafield response: " . json_encode($result));
    
    return $result;
}

/**
 * Enhanced cart creation with automatic address metafield
 * @param int|null $customer_id Customer ID for cart
 * @return array API response with cart data and metafield information
 */
function createBigCommerceCartWithMetafields($customer_id = null) {
    // First create the cart using existing function
    $cart_result = createBigCommerceCart($customer_id);
    
    if (!$cart_result['success'] || empty($cart_result['data']['cart_id'])) {
        return $cart_result;
    }
    
    $cart_id = $cart_result['data']['cart_id'];
    $address_id = $cart_result['data']['selected_address_id'] ?? null;
    
    // Add address metafield if we have an address ID
    if ($address_id) {
        $metafield_result = addAddressMetafieldToCart($cart_id, $address_id);
        
        // Add metafield status to response
        $cart_result['data']['metafield_added'] = $metafield_result['success'];
        $cart_result['data']['metafield_error'] = $metafield_result['success'] ? null : $metafield_result['error'];
        
        logMessage("Address metafield added to cart {$cart_id}: " . ($metafield_result['success'] ? 'SUCCESS' : 'FAILED'));
        
        if ($metafield_result['success']) {
            $cart_result['data']['metafield_id'] = $metafield_result['data']['id'] ?? null;
        }
        
        // ENHANCED: Also update customer's Preferred Address ID form field
        if ($customer_id) {
            $customer_update_result = updateCustomerPreferredAddressField($customer_id, $address_id);
            
            $cart_result['data']['customer_field_updated'] = $customer_update_result['success'];
            $cart_result['data']['customer_field_error'] = $customer_update_result['success'] ? null : $customer_update_result['error'];
            
            logMessage("Customer preferred address field updated for customer {$customer_id}: " . ($customer_update_result['success'] ? 'SUCCESS' : 'FAILED'));
        }
        
    } else {
        logMessage("No address ID available for metafield - skipping metafield creation");
        $cart_result['data']['metafield_added'] = false;
        $cart_result['data']['metafield_error'] = 'No address ID available';
        $cart_result['data']['customer_field_updated'] = false;
        $cart_result['data']['customer_field_error'] = 'No address ID available';
    }
    
    return $cart_result;
}

/**
 * Create cart with comprehensive metafields (address + additional data)
 * @param int|null $customer_id Customer ID for cart
 * @param array $additional_metafields Additional metafields to add
 * @return array API response with cart data and metafield information
 */
function createBigCommerceCartWithComprehensiveMetafields($customer_id = null, $additional_metafields = []) {
    // First create the cart using existing function
    $cart_result = createBigCommerceCart($customer_id);
    
    if (!$cart_result['success'] || empty($cart_result['data']['cart_id'])) {
        return $cart_result;
    }
    
    $cart_id = $cart_result['data']['cart_id'];
    $address_id = $cart_result['data']['selected_address_id'] ?? null;
    
    $metafields_to_add = [];
    
    // Add address metafield if available
    if ($address_id) {
        $metafields_to_add[] = [
            'namespace' => 'address',
            'key' => 'selected_address_id',
            'value' => $address_id,
            'permission_set' => 'write_and_sf_access',
            'description' => 'Selected customer address ID for this cart'
        ];
        
        // ENHANCED: Also add preferred address metafield for account form
        $metafields_to_add[] = [
            'namespace' => 'account_form',
            'key' => 'preferred_address_id',
            'value' => $address_id,
            'permission_set' => 'write_and_sf_access',
            'description' => 'Preferred Address ID for account custom form field'
        ];
    }
    
    // Add timestamp metafield
    $metafields_to_add[] = [
        'namespace' => 'system',
        'key' => 'created_timestamp',
        'value' => date('Y-m-d H:i:s'),
        'permission_set' => 'read',
        'description' => 'Cart creation timestamp'
    ];
    
    // Add customer ID metafield if available
    if ($customer_id) {
        $metafields_to_add[] = [
            'namespace' => 'customer',
            'key' => 'pos_customer_id',
            'value' => (string)$customer_id,
            'permission_set' => 'write_and_sf_access',
            'description' => 'POS system customer ID'
        ];
    }
    
    // Add any additional metafields
    if (!empty($additional_metafields)) {
        $metafields_to_add = array_merge($metafields_to_add, $additional_metafields);
    }
    
    // Add all metafields
    if (!empty($metafields_to_add)) {
        $metafield_results = addMultipleCartMetafields($cart_id, $metafields_to_add);
        $cart_result['data']['metafields'] = $metafield_results['data'];
        
        // Count successful metafields
        $successful_metafields = array_filter($metafield_results['data'], function($result) {
            return $result['success'];
        });
        
        $cart_result['data']['metafields_added'] = count($successful_metafields);
        $cart_result['data']['metafields_total'] = count($metafields_to_add);
        
        logMessage("Added {$cart_result['data']['metafields_added']}/{$cart_result['data']['metafields_total']} metafields to cart {$cart_id}");
        
        // ENHANCED: Update customer's Preferred Address ID form field if we have both customer_id and address_id
        if ($customer_id && $address_id) {
            $customer_update_result = updateCustomerPreferredAddressField($customer_id, $address_id);
            
            $cart_result['data']['customer_field_updated'] = $customer_update_result['success'];
            $cart_result['data']['customer_field_error'] = $customer_update_result['success'] ? null : $customer_update_result['error'];
            
            logMessage("Customer preferred address field updated for customer {$customer_id}: " . ($customer_update_result['success'] ? 'SUCCESS' : 'FAILED'));
        }
        
    } else {
        $cart_result['data']['metafields_added'] = 0;
        $cart_result['data']['metafields_total'] = 0;
        $cart_result['data']['customer_field_updated'] = false;
        $cart_result['data']['customer_field_error'] = 'No address ID or customer ID available';
        logMessage("No metafields to add to cart {$cart_id}");
    }
    
    return $cart_result;
}

/**
 * Verify cart metafields are properly set
 * @param string $cart_id The cart ID
 * @return array Verification results
 */
function verifyCartMetafields($cart_id) {
    $metafields_result = getCartMetafields($cart_id);
    
    if (!$metafields_result['success']) {
        return [
            'success' => false,
            'error' => 'Failed to retrieve cart metafields',
            'api_error' => $metafields_result['error']
        ];
    }
    
    $metafields = $metafields_result['data']['data'] ?? [];
    $verification = [
        'success' => true,
        'cart_id' => $cart_id,
        'total_metafields' => count($metafields),
        'has_address_id' => false,
        'has_customer_id' => false,
        'has_timestamp' => false,
        'metafields' => []
    ];
    
    foreach ($metafields as $metafield) {
        $metafield_info = [
            'id' => $metafield['id'],
            'namespace' => $metafield['namespace'],
            'key' => $metafield['key'],
            'value' => $metafield['value'],
            'permission_set' => $metafield['permission_set']
        ];
        
        $verification['metafields'][] = $metafield_info;
        
        // Check for specific metafields
        if ($metafield['namespace'] === 'address' && $metafield['key'] === 'selected_address_id') {
            $verification['has_address_id'] = true;
            $verification['address_id'] = $metafield['value'];
        }
        
        if ($metafield['namespace'] === 'customer' && $metafield['key'] === 'pos_customer_id') {
            $verification['has_customer_id'] = true;
            $verification['customer_id'] = $metafield['value'];
        }
        
        if ($metafield['namespace'] === 'system' && $metafield['key'] === 'created_timestamp') {
            $verification['has_timestamp'] = true;
            $verification['timestamp'] = $metafield['value'];
        }
    }
    
    return $verification;
}

?>
