<?php
/**
 * Create School Signup Handler
 * Creates customer account with children as addresses
 */

require_once '../config/api.php';
require_once '../includes/functions.php';
require_once '../includes/customer_functions.php';

header('Content-Type: application/json');

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(array('success' => false, 'error' => 'Invalid input data'));
    exit;
}

try {
    // Validate required fields
    if (empty($input['school_id']) || empty($input['parent']) || empty($input['children'])) {
        throw new Exception('Missing required fields');
    }
    
    // Step 1: Get the customer group ID for the selected school
    $customer_group_id = null;
    
    // Get all customer groups
    $groups_url = API_BASE_V2 . "customer_groups";
    $groups_result = makeApiCall($groups_url);
    
    if ($groups_result['success'] && is_array($groups_result['data'])) {
        foreach ($groups_result['data'] as $group) {
            if (isset($group['discount_rules']) && is_array($group['discount_rules'])) {
                foreach ($group['discount_rules'] as $rule) {
                    if (isset($rule['type']) && $rule['type'] === 'price_list' && 
                        isset($rule['price_list_id']) && $rule['price_list_id'] == $input['school_id']) {
                        $customer_group_id = $group['id'];
                        break 2;
                    }
                }
            }
        }
    }
    
    // Step 2: Create the customer account
    $customer_data = array(
        'email' => $input['parent']['email'],
        'first_name' => $input['parent']['first_name'],
        'last_name' => $input['parent']['last_name'],
        'phone' => $input['parent']['phone'],
        'accepts_product_review_abandoned_cart_emails' => $input['marketing_optin'] ?? false,
        'notes' => 'School Fitting Registration - ' . date('Y-m-d H:i:s'),
        'form_fields' => array()
    );
    
    // Add customer group if found
    if ($customer_group_id) {
        $customer_data['customer_group_id'] = intval($customer_group_id);
    }
    
    // Add custom form fields for disclaimer and preferences
    $customer_data['form_fields'][] = array(
        'name' => 'disclaimer_accepted',
        'value' => $input['disclaimer_accepted'] ? 'Yes' : 'No'
    );
    
    $customer_data['form_fields'][] = array(
        'name' => 'preferred_delivery',
        'value' => $input['delivery_option']
    );
    
    $customer_data['form_fields'][] = array(
        'name' => 'payment_method',
        'value' => $input['payment_method']
    );
    
    if ($input['followup_reminder']) {
        $customer_data['form_fields'][] = array(
            'name' => 'followup_reminder',
            'value' => '6-12 months'
        );
    }
    
    // Create customer via V3 API
    $customer_url = API_BASE_V3 . "customers";
    $customer_result = makeApiCall($customer_url, 'POST', array($customer_data));
    
    if (!$customer_result['success'] || !isset($customer_result['data']['data'][0]['id'])) {
        // Check if customer already exists
        if (strpos($customer_result['error'] ?? '', 'already exists') !== false) {
            // Try to find existing customer
            $search_url = API_BASE_V3 . "customers?email:in=" . urlencode($input['parent']['email']);
            $search_result = makeApiCall($search_url);
            
            if ($search_result['success'] && isset($search_result['data']['data'][0]['id'])) {
                $customer_id = $search_result['data']['data'][0]['id'];
            } else {
                throw new Exception('Customer exists but could not be found');
            }
        } else {
            throw new Exception('Failed to create customer: ' . ($customer_result['error'] ?? 'Unknown error'));
        }
    } else {
        $customer_id = $customer_result['data']['data'][0]['id'];
    }
    
    // Step 3: Add children as addresses using V2 API
    $created_addresses = array();
    
    foreach ($input['children'] as $index => $child) {
        $address_data = array(
            'first_name' => $child['name'],
            'last_name' => $input['parent']['last_name'], // Use parent's last name
            'company' => 'Child ' . ($index + 1), // Use company field to indicate child
            'street_1' => 'Age: ' . $child['age'],
            'street_2' => 'Year: ' . $child['year_group'],
            'city' => $input['home_address']['city'] ?? 'School Delivery',
            'state' => $input['home_address']['county'] ?? 'N/A',
            'zip' => $input['home_address']['postcode'] ?? 'N/A',
            'country' => 'United Kingdom',
            'phone' => $input['parent']['phone']
        );
        
        // Add purchase intent in address
        if ($child['fitting_only']) {
            $address_data['street_2'] .= ' | Fitting Only';
        } else if ($child['purchase_intent']) {
            $address_data['street_2'] .= ' | Quantity: ' . $child['quantity'];
        }
        
        // Create address using V2 API
        $address_url = API_BASE_V2 . "customers/" . $customer_id . "/addresses";
        $address_result = makeApiCall($address_url, 'POST', $address_data);
        
        if ($address_result['success']) {
            $created_addresses[] = $address_result['data'];
        }
    }
    
    // Step 4: If home delivery selected, add home address
    if ($input['delivery_option'] === 'home' && isset($input['home_address'])) {
        $home_address_data = array(
            'first_name' => $input['parent']['first_name'],
            'last_name' => $input['parent']['last_name'],
            'company' => 'Home Delivery Address',
            'street_1' => $input['home_address']['line1'],
            'street_2' => $input['home_address']['line2'] ?? '',
            'city' => $input['home_address']['city'],
            'state' => $input['home_address']['county'] ?? '',
            'zip' => $input['home_address']['postcode'],
            'country' => 'United Kingdom',
            'phone' => $input['parent']['phone']
        );
        
        $home_url = API_BASE_V2 . "customers/" . $customer_id . "/addresses";
        makeApiCall($home_url, 'POST', $home_address_data);
    }
    
    // Return success response
    echo json_encode(array(
        'success' => true,
        'customer_id' => $customer_id,
        'message' => 'Registration successful',
        'children_registered' => count($created_addresses)
    ));
    
} catch (Exception $e) {
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage()
    ));
}
?>
