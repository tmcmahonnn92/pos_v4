<?php
/**
 * Get Form Fields API Endpoint
 * Returns customer and address form field definitions
 */

// Set content type to JSON
header('Content-Type: application/json');

// Return standard form fields (you can customize these based on your needs)
$response = [
    'status' => 'success',
    'customer_fields' => [
        'first_name' => ['label' => 'First Name', 'required' => true],
        'last_name' => ['label' => 'Last Name', 'required' => true],
        'email' => ['label' => 'Email', 'required' => true],
        'phone' => ['label' => 'Phone', 'required' => false],
        'company' => ['label' => 'Company', 'required' => false]
    ],
    'address_fields' => [
        'first_name' => ['label' => 'First Name', 'required' => true],
        'last_name' => ['label' => 'Last Name', 'required' => true],
        'company' => ['label' => 'Company', 'required' => false],
        'phone' => ['label' => 'Phone', 'required' => false],
        'address1' => ['label' => 'Address Line 1', 'required' => true],
        'address2' => ['label' => 'Address Line 2', 'required' => false],
        'city' => ['label' => 'City', 'required' => true],
        'state_or_province' => ['label' => 'State/Province', 'required' => false],
        'postal_code' => ['label' => 'Postal Code', 'required' => false],
        'country_code' => ['label' => 'Country', 'required' => true]
    ],
    'countries' => [
        ['code' => 'US', 'name' => 'United States'],
        ['code' => 'CA', 'name' => 'Canada'],
        ['code' => 'GB', 'name' => 'United Kingdom'],
        ['code' => 'AU', 'name' => 'Australia'],
        ['code' => 'NZ', 'name' => 'New Zealand'],
        ['code' => 'FR', 'name' => 'France'],
        ['code' => 'DE', 'name' => 'Germany'],
        ['code' => 'ES', 'name' => 'Spain'],
        ['code' => 'IT', 'name' => 'Italy'],
        ['code' => 'JP', 'name' => 'Japan'],
        ['code' => 'CN', 'name' => 'China'],
        ['code' => 'IN', 'name' => 'India'],
        ['code' => 'BR', 'name' => 'Brazil'],
        ['code' => 'MX', 'name' => 'Mexico']
    ]
];

echo json_encode($response);
