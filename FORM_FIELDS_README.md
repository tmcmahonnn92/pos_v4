# BigCommerce Customer Form Fields Integration

This document explains how to use the customer form fields feature in the POS system.

## Overview

BigCommerce allows you to create custom form fields for both customers and addresses. These fields can capture additional information like:
- Sales Representative
- How customers heard about you
- Special delivery instructions
- Custom preferences
- Any other business-specific data

## API Endpoint

The form fields are fetched using the BigCommerce API v3 endpoint:
```
GET /stores/{store_hash}/v3/customers/form-field-values
```

## Files Added/Modified

### New Files:
1. **`handlers/get_form_fields.php`** - PHP handler to fetch form fields from BigCommerce API
2. **`assets/js/form_fields.js`** - JavaScript integration for displaying form fields
3. **`test_form_fields.html`** - Test page to verify form fields are working

### Modified Files:
1. **`test_page_wireframe.html`** - Added script reference and test button

## How It Works

### 1. Fetching Form Fields

The system fetches form fields in several ways:

```javascript
// Fetch all form fields
await fetchCustomerFormFields();

// Fetch fields for specific customer
await fetchCustomerFormFields(customerId);

// Fetch fields for specific address
await fetchAddressFormFields(addressId);
```

**Important:** Address form fields are fetched separately using the `address_id` parameter:
```
GET /stores/{store_hash}/v3/customers/form-field-values?address_id=12
```

### 2. Displaying Customer Form Fields

When a customer is selected, their custom fields are automatically displayed in the Customer Info section:

```javascript
// Fields appear as:
// Sales Rep: James Bond
// How did you hear about us?: Friend
// Favorite pizza topping: Black olives
```

### 3. Displaying Address Form Fields

Address form fields appear in **TWO locations**:

#### On Address Cards
Custom fields appear at the bottom of each address card:
```
John Doe
123 Main Street
New York, NY 10001
━━━━━━━━━━━━━━━━━━
🏷️ Special Delivery Instructions: Leave at front door
🏷️ Gate Code: #1234
```

#### In Customer Info Section (after selection)
When an address is selected, its fields also appear in the Customer Info panel:
```
Customer: John Doe
Address: 123 Main Street, New York

[Address Custom Fields]
Special Delivery Instructions: Leave at front door
Gate Code: #1234
```

## Testing

### Test with Mock Data
1. Click the "Test Form Fields" button in the debug section
2. This loads sample data to show how fields will appear

### Test with Live Data
1. **General Form Fields Test**: Open `test_form_fields.html`
   - Click "Fetch All Form Fields" to see all fields in your store
   - Click "Fetch for Customer ID 11" to see fields for a specific customer

2. **Address Fields Test**: Open `test_address_fields.html`
   - Shows exactly how address fields appear in both locations
   - Test with real address IDs from your store
   - Visual demonstration of the two-location display

3. **Complete Demo**: Open `form_fields_demo.html`
   - Interactive visual demonstration
   - Shows both customer and address fields

### In the POS System
1. Select a customer who has custom form field values
2. The fields will automatically appear in the Customer Info section
3. Address fields will appear in the address cards

## Example Response Data

```json
{
  "data": [
    {
      "customer_id": 11,
      "name": "Sales Rep",
      "value": "James Bond"
    },
    {
      "customer_id": 11,
      "name": "How did you hear about us?",
      "value": "Friend"
    },
    {
      "address_id": 12,
      "name": "Special Delivery Instructions",
      "value": "Leave the package at the front door"
    }
  ]
}
```

## Adding New Form Fields in BigCommerce

To add new form fields in your BigCommerce admin:

1. **For Customer Fields:**
   - Go to Customers → Customer Groups
   - Edit a group or create a new one
   - Add custom fields

2. **For Address Fields:**
   - These are typically set up during store configuration
   - Contact BigCommerce support if you need to add address fields

## Troubleshooting

### Fields Not Showing
1. Check browser console for errors
2. Verify the API endpoint is accessible
3. Ensure customers have values for the fields
4. Check that `form_fields.js` is loaded after `pos.js`

### API Errors
1. Verify your API credentials in `config/api.php`
2. Check that your API token has read permissions for customers
3. Test the endpoint directly using the test page

### Debug Mode
Enable debug mode in `config/api.php`:
```php
define('DEBUG_MODE', true);
```

## Integration Notes

- Form fields are automatically fetched when a customer is selected
- The system caches field data to reduce API calls
- Fields are displayed in a clean, organized format
- All field values are properly escaped to prevent XSS attacks

## Future Enhancements

Consider these improvements:
1. Allow editing of form field values from the POS
2. Add form fields to order notes when creating orders
3. Filter customers by form field values
4. Export form field data with order reports
