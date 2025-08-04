<?php
/**
 * Get Form Field Definitions Handler
 * Fetches available custom form field definitions from BigCommerce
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
    logMessage("=== GET FORM FIELD DEFINITIONS START ===");
    
    // Get customer form field definitions (V3 API)
    $customer_fields_url = API_BASE_V3 . "customers/form-fields";
    $customer_fields_result = makeApiCall($customer_fields_url);
    
    $customer_field_definitions = array();
    if ($customer_fields_result['success'] && isset($customer_fields_result['data']['data'])) {
        $customer_field_definitions = $customer_fields_result['data']['data'];
        logMessage("Found " . count($customer_field_definitions) . " customer field definitions");
    } else {
        logMessage("No customer field definitions found or error: " . ($customer_fields_result['error'] ?? 'Unknown'));
    }
    
    // Get address form field definitions (if available in V3 API)
    $address_fields_url = API_BASE_V3 . "customers/addresses/form-fields";
    $address_fields_result = makeApiCall($address_fields_url);
    
    $address_field_definitions = array();
    if ($address_fields_result['success'] && isset($address_fields_result['data']['data'])) {
        $address_field_definitions = $address_fields_result['data']['data'];
        logMessage("Found " . count($address_field_definitions) . " address field definitions");
    } else {
        logMessage("No address field definitions found or error: " . ($address_fields_result['error'] ?? 'Unknown'));
        
        // Try alternative approach: get existing form field values to infer field types
        $existing_values_url = API_BASE_V3 . "customers/form-field-values?limit=250";
        $existing_values_result = makeApiCall($existing_values_url);
        
        if ($existing_values_result['success'] && isset($existing_values_result['data']['data'])) {
            $existing_values = $existing_values_result['data']['data'];
            
            // Extract unique field names and infer types from existing data
            $inferred_fields = array();
            $field_names_seen = array();
            
            foreach ($existing_values as $field_value) {
                if (isset($field_value['address_id']) && $field_value['address_id']) {
                    $field_name = $field_value['name'];
                    
                    if (!in_array($field_name, $field_names_seen)) {
                        $field_names_seen[] = $field_name;
                        
                        // Infer field type from the value
                        $sample_value = $field_value['value'];
                        $inferred_type = 'text'; // default
                        
                        if (is_numeric($sample_value)) {
                            $inferred_type = 'number';
                        } elseif (filter_var($sample_value, FILTER_VALIDATE_EMAIL)) {
                            $inferred_type = 'email';
                        } elseif (filter_var($sample_value, FILTER_VALIDATE_URL)) {
                            $inferred_type = 'url';
                        } elseif (strlen($sample_value) > 100) {
                            $inferred_type = 'textarea';
                        }
                        
                        $inferred_fields[] = array(
                            'name' => $field_name,
                            'type' => $inferred_type,
                            'label' => $field_name,
                            'required' => false,
                            'sort_order' => count($inferred_fields),
                            'source' => 'inferred_from_existing_data'
                        );
                    }
                }
            }
            
            $address_field_definitions = $inferred_fields;
            logMessage("Inferred " . count($address_field_definitions) . " address field types from existing data");
        }
    }
    
    // Organize response
    $response_data = array(
        'customer_fields' => $customer_field_definitions,
        'address_fields' => $address_field_definitions,
        'summary' => array(
            'customer_field_count' => count($customer_field_definitions),
            'address_field_count' => count($address_field_definitions),
            'total_fields' => count($customer_field_definitions) + count($address_field_definitions)
        )
    );
    
    logMessage("=== FORM FIELD DEFINITIONS COMPLETE ===");
    echo json_encode(array(
        'success' => true,
        'data' => $response_data
    ));
    
} catch (Exception $e) {
    logMessage("Exception in get_form_field_definitions: " . $e->getMessage());
    echo json_encode(array(
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ));
}
?>
