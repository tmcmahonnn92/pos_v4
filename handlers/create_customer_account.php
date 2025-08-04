<?php
/**
 * Create Customer Account Handler
 * Handles new customer registration with custom form fields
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
    logMessage("=== CREATE CUSTOMER ACCOUNT REQUEST START ===");
    logMessage("POST data: " . json_encode($_POST));
    
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }
    
    // Get and validate basic fields
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $company = isset($_POST['company']) ? trim($_POST['company']) : '';
    $tax_id = isset($_POST['tax_id']) ? trim($_POST['tax_id']) : '';
    $customer_group_id = isset($_POST['customer_group_id']) ? intval($_POST['customer_group_id']) : null;
    $accepts_marketing = isset($_POST['accepts_marketing']) && $_POST['accepts_marketing'] === '1';
    
    // Get custom fields from form submission
    $custom_fields = array();
    
    // Collect all custom field values from POST data
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'custom_field_') === 0) {
            $field_name = str_replace('custom_field_', '', $key);
            if (!empty(trim($value))) {
                $custom_fields[$field_name] = trim($value);
            }
        }
    }
    
    logMessage("Parsed data - Email: $email, Name: $first_name $last_name");
    logMessage("Custom fields: " . json_encode($custom_fields));
    
    // Validation
    $validation_errors = array();
    
    // Required field validation
    if (empty($first_name)) $validation_errors[] = 'First name is required';
    if (empty($last_name)) $validation_errors[] = 'Last name is required';
    if (empty($email)) $validation_errors[] = 'Email is required';
    if (empty($password)) $validation_errors[] = 'Password is required';
    
    // Email validation
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $validation_errors[] = 'Invalid email address format';
    }
    
    // Password validation
    if (!empty($password) && strlen($password) < 8) {
        $validation_errors[] = 'Password must be at least 8 characters';
    }
    
    // Phone validation (if provided)
    if (!empty($phone) && !preg_match('/^[\d\s\-\+\(\)]+$/', $phone)) {
        $validation_errors[] = 'Invalid phone number format';
    }
    
    // Custom fields validation is handled by form frontend
    // Additional server-side validation can be added here if needed
    
    if (!empty($validation_errors)) {
        logMessage("Validation failed: " . implode(', ', $validation_errors));
        echo json_encode(array(
            'success' => false,
            'error' => 'Validation failed',
            'validation_errors' => $validation_errors
        ));
        exit;
    }
    
    // Check if email already exists
    $check_url = API_BASE_V3 . "customers?email:in=" . urlencode($email);
    $check_result = makeApiCall($check_url);
    
    if ($check_result['success'] && !empty($check_result['data']['data'])) {
        logMessage("Email already exists: $email");
        echo json_encode(array(
            'success' => false,
            'error' => 'An account with this email address already exists'
        ));
        exit;
    }
    
    // Prepare customer data for BigCommerce API
    $customer_data = array(
        'email' => $email,
        'first_name' => $first_name,
        'last_name' => $last_name,
        'accepts_product_review_abandoned_cart_emails' => $accepts_marketing,
        'authentication' => array(
            'force_password_reset' => false,
            'new_password' => $password
        )
    );
    
    // Add optional fields
    if (!empty($company)) {
        $customer_data['company'] = $company;
    }
    
    if (!empty($phone)) {
        $customer_data['phone'] = $phone;
    }
    
    // Add customer group if specified
    if ($customer_group_id) {
        $customer_data['customer_group_id'] = $customer_group_id;
    }
    
    // Prepare form fields for BigCommerce
    $form_fields_array = array();
    
    // Add tax ID as a custom form field if provided
    if (!empty($tax_id)) {
        $form_fields_array[] = array(
            'name' => 'tax_id',
            'value' => $tax_id
        );
    }
    
    // Add other custom fields
    foreach ($custom_fields as $field_name => $field_value) {
        $form_fields_array[] = array(
            'name' => $field_name,
            'value' => $field_value
        );
    }
    
    if (!empty($form_fields_array)) {
        $customer_data['form_fields'] = $form_fields_array;
    }
    
    // Log the data being sent
    logMessage("Customer data to be sent: " . json_encode($customer_data));
    
    // Create customer using V3 API
    $create_url = API_BASE_V3 . "customers";
    $result = makeApiCall($create_url, 'POST', array($customer_data));
    
    logMessage("API Response: " . json_encode($result));
    
    if (!$result['success']) {
        $error_detail = $result['error'] ?? 'Unknown error';
        $api_response = isset($result['response']) ? $result['response'] : 'No response data';
        
        logMessage("API call failed - Error: $error_detail");
        logMessage("Full API response: " . json_encode($api_response));
        
        // Parse specific BigCommerce errors
        $user_friendly_error = 'Failed to create account';
        
        if (strpos($error_detail, 'email') !== false) {
            $user_friendly_error = 'This email address is already registered';
        } elseif (strpos($error_detail, 'password') !== false) {
            $user_friendly_error = 'Password does not meet security requirements';
        } elseif (strpos($error_detail, 'validation') !== false) {
            $user_friendly_error = 'Please check your information and try again';
        }
        
        echo json_encode(array(
            'success' => false,
            'error' => $user_friendly_error,
            'debug_info' => DEBUG_MODE ? array(
                'api_error' => $error_detail,
                'api_response' => $api_response
            ) : null
        ));
        exit;
    }
    
    // Get the created customer
    $created_customers = $result['data'];
    if (empty($created_customers) || !isset($created_customers[0])) {
        logMessage("No customer returned in response");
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
        'last_name' => $new_customer['last_name'],
        'company' => $new_customer['company'] ?? '',
        'phone' => $new_customer['phone'] ?? '',
        'customer_group_id' => $new_customer['customer_group_id'] ?? null
    );
    
    // Count form fields saved
    $form_fields_saved = 0;
    if (isset($new_customer['form_fields']) && is_array($new_customer['form_fields'])) {
        $form_fields_saved = count($new_customer['form_fields']);
    }
    
    // Prepare success response
    $response_data = array(
        'customer' => $new_customer,
        'customer_id' => $customer_id,
        'form_fields_saved' => $form_fields_saved,
        'message' => 'Account created successfully!'
    );
    
    // Send welcome email (optional - implement if needed)
    // sendWelcomeEmail($new_customer['email'], $new_customer['first_name']);
    
    logMessage("=== CUSTOMER ACCOUNT CREATION COMPLETED SUCCESSFULLY ===");
    
    echo json_encode(array(
        'success' => true,
        'data' => $response_data
    ));
    
} catch (Exception $e) {
    logMessage("Exception in create_customer_account: " . $e->getMessage());
    logMessage("Exception trace: " . $e->getTraceAsString());
    
    echo json_encode(array(
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ));
}

?>