<?php
require_once '../includes/api_functions.php';

header('Content-Type: application/json');

// Get the input data
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['customer_id']) || !isset($input['notes'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input.']);
    exit;
}

$customer_id = intval($input['customer_id']);
$notes = $input['notes'];

// Update the metafield
try {
    $result = updateCustomerFitterNotes($customer_id, $notes);

    if ($result['success']) {
        echo json_encode(['success' => true, 'message' => 'Fitter notes updated successfully.']);
    } else {
        error_log('Failed to update fitter notes: ' . json_encode($result));
        echo json_encode(['success' => false, 'message' => 'Failed to update fitter notes.', 'error' => $result['error'] ?? 'Unknown error']);
    }
} catch (Exception $e) {
    error_log('Exception in updateCustomerFitterNotes.php: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An exception occurred.', 'error' => $e->getMessage()]);
}
