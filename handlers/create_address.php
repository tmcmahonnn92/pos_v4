<?php
/**
 * Create New Customer Address Handler
 * Creates a new address for a customer including custom form fields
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
    // Enhanced debugging for customer selection
    logMessage("=== CREATE ADDRESS REQUEST START ===");
    logMessage("POST data: " . json_encode($_POST));
    logMessage("Session data: " . json_encode($_SESSION['selected_customer'] ?? 'No session'));
    
    // Check if customer is selected (with fallback for testing)
    $customer_id = null;
    
    if (isset($_SESSION['selected_customer']['id']) && $_SESSION['selected_customer']['id']) {
        $customer_id = $_SESSION['selected_customer']['id'];
        logMessage("Using session customer ID: $customer_id");
    } elseif (isset($_POST['test_customer_id']) && $_POST['test_customer_id']) {
        // Allow test customer ID for debugging
        $customer_id = intval($_POST['test_customer_id']);
        logMessage("Using test customer ID: $customer_id");
    } else {
        logMessage("ERROR: No customer ID found");
        echo json_encode(errorResponse('No customer selected. Please select a customer first.'));
        exit;
    }
    
    // Get form data with enhanced validation
    $first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
    $company = isset($_POST['company']) ? trim($_POST['company']) : '';
    $address1 = isset($_POST['address1']) ? trim($_POST['address1']) : '';
    $address2 = isset($_POST['address2']) ? trim($_POST['address2']) : '';
    $city = isset($_POST['city']) ? trim($_POST['city']) : '';
    $state = isset($_POST['state']) ? trim($_POST['state']) : '';
    $zip = isset($_POST['zip']) ? trim($_POST['zip']) : '';
    $country = isset($_POST['country']) ? trim($_POST['country']) : 'United Kingdom';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    
    logMessage("Form data parsed - First: $first_name, Last: $last_name, Address: $address1, City: $city");
    
    // Enhanced country mapping
    $country_iso_map = array(
        'United Kingdom' => 'GB',
        'United States' => 'US',
        'Canada' => 'CA',
        'Australia' => 'AU',
        'Germany' => 'DE',
        'France' => 'FR',
        'Ireland' => 'IE',
        'Netherlands' => 'NL',
        'Spain' => 'ES',
        'Italy' => 'IT',
        'Belgium' => 'BE',
        'Denmark' => 'DK',
        'Sweden' => 'SE',
        'Norway' => 'NO'
    );
    
    $country_iso2 = isset($_POST['country_iso2']) ? trim($_POST['country_iso2']) : 
                   (isset($country_iso_map[$country]) ? $country_iso_map[$country] : 'GB');
    
    logMessage("Country mapping: $country -> $country_iso2");
    
    // Get custom form fields
    $form_fields = isset($_POST['form_fields']) ? $_POST['form_fields'] : array();
    logMessage("Form fields: " . json_encode($form_fields));
    
    // Enhanced validation with specific error messages
    $validation_errors = array();
    
    if (empty($first_name)) $validation_errors[] = 'First name is required';
    if (empty($last_name)) $validation_errors[] = 'Last name is required';
    if (empty($address1)) $validation_errors[] = 'Address line 1 is required';
    if (empty($city)) $validation_errors[] = 'City is required';
    
    // V3 API requires these fields - provide defaults if empty
    if (empty($state)) {
        $state = 'N/A'; // Default state for countries that don't require it
        logMessage("No state provided, using default: N/A");
    }
    if (empty($zip)) {
        $zip = 'N/A'; // Default postal code for countries that don't require it
        logMessage("No postal code provided, using default: N/A");
    }
    
    // Additional validation for BigCommerce requirements
    if (strlen($first_name) > 255) $validation_errors[] = 'First name too long (max 255 chars)';
    if (strlen($last_name) > 255) $validation_errors[] = 'Last name too long (max 255 chars)';
    if (strlen($address1) > 255) $validation_errors[] = 'Address line 1 too long (max 255 chars)';
    if (strlen($city) > 100) $validation_errors[] = 'City name too long (max 100 chars)';
    if (strlen($state) > 100) $validation_errors[] = 'State/province too long (max 100 chars)';
    if (strlen($zip) > 30) $validation_errors[] = 'Postal code too long (max 30 chars)';
    
    if (!empty($validation_errors)) {
        logMessage("Validation failed: " . implode(', ', $validation_errors));
        echo json_encode(errorResponse('Validation failed: ' . implode(', ', $validation_errors)));
        exit;
    }
    
    logMessage("Validation passed - Creating address for customer ID: $customer_id");
    
    // Prepare address data for BigCommerce API (V3 format)
    $address_data = array(
        'customer_id' => intval($customer_id),
        'first_name' => $first_name,
        'last_name' => $last_name,
        'address1' => $address1,
        'city' => $city,
        'country_code' => $country_iso2,
        'state_or_province' => $state, // V3 requires full state name, not abbreviation
        'postal_code' => $zip
    );
    
    // Add optional fields only if they have values
    if (!empty($company)) $address_data['company'] = $company;
    if (!empty($address2)) $address_data['address2'] = $address2;
    if (!empty($phone)) $address_data['phone'] = $phone;
    
    // Add form fields if provided
    if (!empty($form_fields)) {
        $address_data['form_fields'] = array();
        foreach ($form_fields as $field_name => $field_value) {
            if (!empty(trim($field_value))) {
                $address_data['form_fields'][] = array(
                    'name' => trim($field_name),
                    'value' => trim($field_value)
                );
            }
        }
    }
    
    // V3 API expects an array of addresses
    $request_data = array($address_data);
    
    logMessage("Address data prepared for V3 API: " . json_encode($request_data));
    
    // Create address using V3 API
    $address_url = API_BASE_V3 . "customers/addresses";
    logMessage("API URL: " . $address_url);
    
    $result = makeApiCall($address_url, 'POST', $request_data);
    
    logMessage("API Response: " . json_encode($result));
    
    if (!$result['success']) {
        $error_detail = $result['error'] ?? 'Unknown error';
        $api_response = isset($result['response']) ? $result['response'] : 'No response data';
        
        logMessage("API call failed - Error: $error_detail");
        logMessage("Full API response: " . json_encode($api_response));
        
        // Enhanced error message for debugging
        $debug_info = array(
            'url' => $address_url,
            'data_sent' => $request_data,
            'api_error' => $error_detail,
            'full_response' => $api_response
        );
        
        echo json_encode(errorResponse(
            'Failed to create address: ' . $error_detail,
            $debug_info
        ));
        exit;
    }
    
    // V3 API returns an array of created addresses
    $created_addresses = $result['data'];
    if (empty($created_addresses) || !isset($created_addresses[0])) {
        logMessage("No address returned in response");
        echo json_encode(errorResponse('No address was created', $result));
        exit;
    }
    
    $new_address = $created_addresses[0];
    $new_address_id = $new_address['id'];
    
    logMessage("Address created successfully with ID: $new_address_id");
    
    // Count form fields that were included
    $form_fields_saved = 0;
    $form_field_errors = array();
    
    if (isset($new_address['form_fields']) && is_array($new_address['form_fields'])) {
        $form_fields_saved = count($new_address['form_fields']);
        logMessage("Form fields saved with address: $form_fields_saved");
    }
    
    // Refresh customer addresses in session (only if we have a session customer)
    $all_addresses = array();
    if (isset($_SESSION['selected_customer']['id'])) {
        $addresses_result = getCustomerAddresses($customer_id);
        if ($addresses_result['success']) {
            $all_addresses = $addresses_result['data'];
            $_SESSION['selected_customer']['addresses'] = $all_addresses;
            logMessage("Updated session with " . count($all_addresses) . " addresses");
        }
    }
    
    // Prepare response
    $response_data = array(
        'address' => $new_address,
        'address_id' => $new_address_id,
        'all_addresses' => $all_addresses,
        'form_fields_saved' => $form_fields_saved,
        'form_field_errors' => $form_field_errors,
        'customer_id' => $customer_id,
        'success' => true,
        'message' => 'Address created successfully'
    );
    
    if (!empty($form_field_errors)) {
        $response_data['warnings'] = $form_field_errors;
    }
    
    logMessage("=== ADDRESS CREATION COMPLETED SUCCESSFULLY ===");
    echo json_encode(array(
        'success' => true,
        'data' => $response_data
    ));
    
} catch (Exception $e) {
    logMessage("Exception in create_address: " . $e->getMessage());
    logMessage("Exception trace: " . $e->getTraceAsString());
    echo json_encode(errorResponse('Server error: ' . $e->getMessage()));
}

?>