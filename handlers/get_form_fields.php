<?php
/**
 * BigCommerce Customer Form Fields Handler
 * Fetches custom form field values for customers and addresses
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
    // Get filters from request
    $customer_id = isset($_GET['customer_id']) ? intval($_GET['customer_id']) : null;
    $address_id = isset($_GET['address_id']) ? intval($_GET['address_id']) : null;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 250;
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    
    // Build API URL
    $url = API_BASE_V3 . "customers/form-field-values";
    $params = array();
    
    if ($customer_id) {
        $params[] = "customer_id=" . $customer_id;
    }
    
    if ($address_id) {
        $params[] = "address_id=" . $address_id;
    }
    
    $params[] = "limit=" . $limit;
    $params[] = "page=" . $page;
    
    if (!empty($params)) {
        $url .= "?" . implode("&", $params);
    }
    
    logMessage("Fetching form fields: " . $url);
    
    // Make API call
    $result = makeApiCall($url);
    
    if ($result['success']) {
        $formFields = $result['data']['data'] ?? array();
        
        // Organize fields by customer and address
        $organized = array(
            'customer_fields' => array(),
            'address_fields' => array(),
            'raw_data' => $formFields
        );
        
        foreach ($formFields as $field) {
            if (isset($field['customer_id'])) {
                if (!isset($organized['customer_fields'][$field['customer_id']])) {
                    $organized['customer_fields'][$field['customer_id']] = array();
                }
                $organized['customer_fields'][$field['customer_id']][] = array(
                    'name' => $field['name'],
                    'value' => $field['value']
                );
            }
            
            if (isset($field['address_id'])) {
                if (!isset($organized['address_fields'][$field['address_id']])) {
                    $organized['address_fields'][$field['address_id']] = array();
                }
                $organized['address_fields'][$field['address_id']][] = array(
                    'name' => $field['name'],
                    'value' => $field['value']
                );
            }
        }
        
        // Get unique field names for reference
        $uniqueFieldNames = array();
        foreach ($formFields as $field) {
            if (!in_array($field['name'], $uniqueFieldNames)) {
                $uniqueFieldNames[] = $field['name'];
            }
        }
        
        $organized['field_names'] = $uniqueFieldNames;
        $organized['total_count'] = count($formFields);
        
        echo json_encode(successResponse($organized));
    } else {
        echo json_encode(errorResponse(
            $result['error'] ?? 'Failed to fetch form fields',
            $result
        ));
    }
    
} catch (Exception $e) {
    logMessage("Exception in get_form_fields: " . $e->getMessage());
    echo json_encode(errorResponse($e->getMessage()));
}
?>