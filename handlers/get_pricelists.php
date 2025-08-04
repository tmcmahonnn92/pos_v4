<?php
/**
 * Get Price Lists Handler
 * Retrieves all active price lists from BigCommerce to populate school dropdown
 */

require_once '../config/api.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    // Get all price lists from BigCommerce
    $url = API_BASE_V3 . "pricelists?limit=250";
    $result = makeApiCall($url);
    
    if ($result['success'] && isset($result['data']['data'])) {
        $pricelists = $result['data']['data'];
        
        // Filter for active price lists and sort by name
        $active_pricelists = array_filter($pricelists, function($pricelist) {
            return isset($pricelist['active']) && $pricelist['active'];
        });
        
        // Re-index array
        $active_pricelists = array_values($active_pricelists);
        
        // For each price list, get the associated customer group info
        foreach ($active_pricelists as &$pricelist) {
            // Try to get customer group information if available
            if (isset($pricelist['id'])) {
                // Search for customer groups that use this price list
                $groups_url = API_BASE_V2 . "customer_groups";
                $groups_result = makeApiCall($groups_url);
                
                if ($groups_result['success'] && is_array($groups_result['data'])) {
                    foreach ($groups_result['data'] as $group) {
                        if (isset($group['discount_rules']) && is_array($group['discount_rules'])) {
                            foreach ($group['discount_rules'] as $rule) {
                                if (isset($rule['type']) && $rule['type'] === 'price_list' && 
                                    isset($rule['price_list_id']) && $rule['price_list_id'] == $pricelist['id']) {
                                    $pricelist['customer_group_id'] = $group['id'];
                                    $pricelist['customer_group_name'] = $group['name'];
                                    break 2;
                                }
                            }
                        }
                    }
                }
            }
        }
        
        echo json_encode(array(
            'success' => true,
            'data' => $active_pricelists
        ));
    } else {
        echo json_encode(array(
            'success' => false,
            'error' => 'Failed to retrieve price lists'
        ));
    }
} catch (Exception $e) {
    echo json_encode(array(
        'success' => false,
        'error' => $e->getMessage()
    ));
}
?>
