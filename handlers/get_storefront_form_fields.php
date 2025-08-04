<?php
/**
 * Get Storefront Account Form Fields
 * Fetches the customer account registration fields from BigCommerce Storefront API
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
    logMessage("=== FETCHING STOREFRONT FORM FIELDS ===");
    
    // Build the Storefront API URL
    $store_domain = str_replace('https://api.bigcommerce.com/stores/', 'https://store-', API_BASE);
    $store_domain = rtrim($store_domain, '/') . '.mybigcommerce.com';
    $url = $store_domain . '/api/storefront/form-fields';
    
    logMessage("Storefront URL: " . $url);
    
    // Make the API call
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'X-Auth-Token: ' . ACCESS_TOKEN,
        'Accept: application/json',
        'Content-Type: application/json'
    ));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        throw new Exception("CURL Error: " . $error);
    }
    
    if ($httpCode !== 200) {
        throw new Exception("HTTP Error: " . $httpCode . " - Response: " . $response);
    }
    
    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("JSON Parse Error: " . json_last_error_msg());
    }
    
    // Extract customer account fields
    $customerAccountFields = isset($data['customerAccount']) ? $data['customerAccount'] : array();
    
    logMessage("Found " . count($customerAccountFields) . " customer account fields");
    
    // Categorize fields
    $core_labels = array('email', 'password', 'first name', 'last name', 'confirm password');
    $address_labels = array('address', 'city', 'country', 'state', 'zip', 'postcode', 'suburb', 'postal');
    $company_labels = array('company', 'phone');
    
    $categorized_fields = array(
        'core_fields' => array(),
        'company_fields' => array(),
        'address_fields' => array(),
        'custom_fields' => array(),
        'all_fields' => $customerAccountFields
    );
    
    foreach ($customerAccountFields as $field) {
        $label_lower = strtolower($field['label']);
        $field_categorized = false;
        
        // Check if it's a core field
        foreach ($core_labels as $core_label) {
            if ($label_lower === $core_label || strpos($label_lower, $core_label) !== false) {
                $categorized_fields['core_fields'][] = $field;
                $field_categorized = true;
                break;
            }
        }
        
        // Check if it's a company field
        if (!$field_categorized) {
            foreach ($company_labels as $company_label) {
                if (strpos($label_lower, $company_label) !== false) {
                    $categorized_fields['company_fields'][] = $field;
                    $field_categorized = true;
                    break;
                }
            }
        }
        
        // Check if it's an address field
        if (!$field_categorized) {
            foreach ($address_labels as $address_label) {
                if (strpos($label_lower, $address_label) !== false) {
                    $categorized_fields['address_fields'][] = $field;
                    $field_categorized = true;
                    break;
                }
            }
        }
        
        // If not categorized, it's a custom field
        if (!$field_categorized) {
            $categorized_fields['custom_fields'][] = $field;
        }
    }
    
    // Add field type mapping for better UI rendering
    foreach ($categorized_fields as $category => &$fields) {
        if (is_array($fields) && $category !== 'all_fields') {
            foreach ($fields as &$field) {
                // Enhance field type detection
                $field['enhanced_type'] = detectFieldType($field);
            }
        }
    }
    
    // Prepare response
    $response_data = array(
        'success' => true,
        'data' => $categorized_fields,
        'summary' => array(
            'total_fields' => count($customerAccountFields),
            'core_fields' => count($categorized_fields['core_fields']),
            'company_fields' => count($categorized_fields['company_fields']),
            'address_fields' => count($categorized_fields['address_fields']),
            'custom_fields' => count($categorized_fields['custom_fields'])
        )
    );
    
    logMessage("=== STOREFRONT FORM FIELDS FETCH COMPLETE ===");
    echo json_encode($response_data);
    
} catch (Exception $e) {
    logMessage("Exception in get_storefront_form_fields: " . $e->getMessage());
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage()
    ));
}

/**
 * Detect enhanced field type based on field properties
 */
function detectFieldType($field) {
    $fieldType = isset($field['fieldType']) ? $field['fieldType'] : 'text';
    $label = isset($field['label']) ? strtolower($field['label']) : '';
    
    // Override based on label content
    if (strpos($label, 'email') !== false) {
        return 'email';
    } elseif (strpos($label, 'password') !== false) {
        return 'password';
    } elseif (strpos($label, 'phone') !== false || strpos($label, 'mobile') !== false) {
        return 'tel';
    } elseif (strpos($label, 'date') !== false || strpos($label, 'birth') !== false) {
        return 'date';
    } elseif (strpos($label, 'website') !== false || strpos($label, 'url') !== false) {
        return 'url';
    } elseif ($fieldType === 'dropdown') {
        return 'select';
    }
    
    return $fieldType;
}
?>