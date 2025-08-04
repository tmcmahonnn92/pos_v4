<?php
/**
 * Create Customer Account Handler V2
 * Uses Storefront form fields format for customer registration
 */

session_start();
require_once '../config/api.php';
require_once '../includes/functions.php';

// Set JSON header
header('Content-Type: application/json');

// Enable error reporting for debugging
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

try {
    logMessage("=== CREATE CUSTOMER ACCOUNT V2 REQUEST START ===");
    
    // Get JSON payload
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    if (!$data) {
        throw new Exception('Invalid JSON payload');
    }
    
    logMessage("Received data: " . json_encode($data));
    
    // Extract core fields
    $email = isset($data['email']) ? trim($data['email']) : '';
    $first_name = isset($data['first_name']) ? trim($data['first_name']) : '';
    $last_name = isset($data['last_name']) ? trim($data['last_name']) : '';
    $password = isset($data['password']) ? $data['password'] : '';
    $company = isset($data['company']) ? trim($data['company']) : '';
    $phone = isset($data['phone']) ? trim($data['phone']) : '';
    $accepts_marketing = isset($data['accepts_marketing']) ? (bool)$data['accepts_marketing'] : false;
    
    // Get form fields array
    $form_fields = isset($data['form_fields']) ? $data['form_fields'] : array();
    
    // Get address data if provided
    $address_data = isset($data['address']) ? $data['address'] : null;
    
    // Validation
    $validation_errors = array();
    
    if (empty($email)) $validation_errors[] = 'Email is required';
    if (empty($first_name)) $validation_errors[] = 'First name is required';
    if (empty($last_name)) $validation_errors[] = 'Last name is required';
    if (empty($password)) $validation_errors[] = 'Password is required';
    
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $validation_errors[] = 'Invalid email address format';
    }
    
    if (!empty($password) && strlen($password) < 8) {
        $validation_errors[] = 'Password must be at least 8 characters';
    }
    
    if (!empty($validation_errors)) {
        echo json_encode(array(
            'success' => false,
            'error' => 'Validation failed: ' . implode(', ', $validation_errors)
        ));
        exit;
    }
    
    // Check if email already exists
    $check_url = API_BASE_V3 . "customers?email:in=" . urlencode($email);
    $check_result = makeApiCall($check_url);
    
    if ($check_result['success'] && !empty($check_result['data']['data'])) {
        echo json_encode(array(
            'success' => false,
            'error' => 'An account with this email address already exists'
        ));
        exit;
    }
    
    // Prepare customer data for BigCommerce API V3
    $customer_data = array(
        'email' => $email,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'authentication' => array(
            'force_password_reset' => false,
            'new_password' => $password
        ),
        'accepts_product_review_abandoned_cart_emails' => $accepts_marketing
    );
    
    // Add optional fields
    if (!empty($company)) {
        $customer_data['company'] = $company;
    }
    
    if (!empty($phone)) {
        $customer_data['phone'] = $phone;
    }
    
    // Convert form fields from field_id/field_value format to name/value format
    if (!empty($form_fields)) {
        $converted_form_fields = array();
        
        foreach ($form_fields as $field) {
            if (isset($field['field_name']) && isset($field['field_value'])) {
                $converted_form_fields[] = array(
                    'name' => $field['field_name'],
                    'value' => $field['field_value']
                );
            }
        }
        
        if (!empty($converted_form_fields)) {
            $customer_data['form_fields'] = $converted_form_fields;
        }
    }
    
    // If address data is provided, add it
    if ($address_data && !empty($address_data['address1'])) {
        $address = array(
            'first_name' => $first_name,
            'last_name' => $last_name,
            'address1' => $address_data['address1'],
            'city' => isset($address_data['city']) ? $address_data['city'] : '',
            'country_code' => isset($address_data['country_code']) ? $address_data['country_code'] : 'US',
            'state_or_province' => isset($address_data['state']) ? $address_data['state'] : ''
        );
        
        // Add optional address fields
        if (isset($address_data['address2'])) $address['address2'] = $address_data['address2'];
        if (isset($address_data['postal_code'])) $address['postal_code'] = $address_data['postal_code'];
        if (isset($address_data['phone'])) $address['phone'] = $address_data['phone'];
        if (!empty($company)) $address['company'] = $company;
        
        // Add address form fields if any
        if (isset($address_data['form_fields']) && is_array($address_data['form_fields'])) {
            $address_form_fields = array();
            foreach ($address_data['form_fields'] as $field) {
                if (isset($field['field_name']) && isset($field['field_value'])) {
                    $address_form_fields[] = array(
                        'name' => $field['field_name'],
                        'value' => $field['field_value']
                    );
                }
            }
            if (!empty($address_form_fields)) {
                $address['form_fields'] = $address_form_fields;
            }
        }
        
        $customer_data['addresses'] = array($address);
    }
    
    logMessage("Customer data prepared: " . json_encode($customer_data));
    
    // Create customer using V3 API
    $create_url = API_BASE_V3 . "customers";
    $result = makeApiCall($create_url, 'POST', array($customer_data));
    
    logMessage("API Response: " . json_encode($result));
    
    if (!$result['success']) {
        $error_detail = $result['error'] ?? 'Unknown error';
        
        // Parse specific BigCommerce errors
        $user_friendly_error = 'Failed to create account';
        
        if (strpos($error_detail, 'email') !== false) {
            $user_friendly_error = 'This email address is already registered';
        } elseif (strpos($error_detail, 'password') !== false) {
            $user_friendly_error = 'Password does not meet security requirements';
        }
        
        echo json_encode(array(
            'success' => false,
            'error' => $user_friendly_error,
            'debug' => DEBUG_MODE ? $error_detail : null
        ));
        exit;
    }
    
    // Get the created customer
    $created_customers = $result['data'];
    if (empty($created_customers) || !isset($created_customers[0])) {
        echo json_encode(array(
            'success' => false,
            'error' => 'Account was created but no customer data was returned'
        ));
        exit;
    }
    
    $new_customer = $created_customers[0];
    $customer_id = $new_customer['id'];
    
    logMessage("Customer created successfully with ID: $customer_id");
    
    // Store customer in session
    $_SESSION['selected_customer'] = array(
        'id' => $customer_id,
        'email' => $new_customer['email'],
        'first_name' => $new_customer['first_name'],
        'last_name' => $new_customer['last_name']
    );
    
    // Prepare success response
    echo json_encode(array(
        'success' => true,
        'data' => array(
            'customer_id' => $customer_id,
            'email' => $new_customer['email'],
            'message' => 'Account created successfully!'
        )
    ));
    
} catch (Exception $e) {
    logMessage("Exception in create_customer_v2: " . $e->getMessage());
    
    echo json_encode(array(
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ));
}
?>