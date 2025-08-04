/**
 * Refresh customer addresses by fetching from server
 */
    // Fetch field definitions for address
    const definitions = await getFormFieldDefinitions();
    const addressFields = definitions && definitions.address_fields ? definitions.address_fields : [];

    // Build form fields HTML
    let fieldsHtml = '';
    addressFields.forEach(field => {
        const fieldType = field.type || 'text';
        const fieldLabel = field.label || field.name;
        const isRequired = field.required ? 'required' : '';
        let inputHtml = '';
        switch (fieldType.toLowerCase()) {
            case 'number':
            case 'integer':
                inputHtml = `<input type="number" name="${escapeHtml(field.name)}" ${isRequired} style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:14px;">`;
                break;
            case 'email':
                inputHtml = `<input type="email" name="${escapeHtml(field.name)}" ${isRequired} style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:14px;">`;
                break;
            case 'date':
                inputHtml = `<input type="date" name="${escapeHtml(field.name)}" ${isRequired} style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:14px;">`;
                break;
            case 'textarea':
                inputHtml = `<textarea name="${escapeHtml(field.name)}" ${isRequired} rows="2" style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:14px;resize:vertical;"></textarea>`;
                break;
            case 'select':
                if (field.options && Array.isArray(field.options)) {
                    inputHtml = `<select name="${escapeHtml(field.name)}" ${isRequired} style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:14px;">`;
                    field.options.forEach(opt => {
                        inputHtml += `<option value="${escapeHtml(opt)}">${escapeHtml(opt)}</option>`;
                    });
                    inputHtml += `</select>`;
                } else {
                    inputHtml = `<input type="text" name="${escapeHtml(field.name)}" ${isRequired} style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:14px;">`;
                }
                break;
            default:
                inputHtml = `<input type="text" name="${escapeHtml(field.name)}" ${isRequired} style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:4px;font-size:14px;">`;
        }
        fieldsHtml += `<div style="margin-bottom:15px;"><label style="display:block;margin-bottom:5px;font-weight:500;">${escapeHtml(fieldLabel)}${field.required ? ' *' : ''}</label>${inputHtml}</div>`;
    });

    // Modal HTML
    const modalHtml = `
        <div id="createAddressModal" class="modal-overlay" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:10000;display:flex;align-items:center;justify-content:center;">
            <div class="modal-content" style="background:white;border-radius:8px;width:90%;max-width:600px;max-height:90vh;overflow-y:auto;box-shadow:0 4px 20px rgba(0,0,0,0.3);">
                <div class="modal-header" style="background:#3498db;color:white;padding:15px 20px;border-radius:8px 8px 0 0;display:flex;justify-content:space-between;align-items:center;">
                    <h3 style="margin:0;font-size:18px;">🏠 Create New Address</h3>
                    <button onclick="closeCreateAddressModal()" style="background:none;border:none;color:white;font-size:24px;cursor:pointer;padding:0;width:30px;height:30px;display:flex;align-items:center;justify-content:center;">&times;</button>
                </div>
                <div class="modal-body" style="padding:20px;">
                    <form id="createAddressForm" onsubmit="submitCreateAddress(event)">
                        ${fieldsHtml}
                        <div style="margin-top:30px;display:flex;gap:10px;justify-content:flex-end;">
                            <button type="button" onclick="closeCreateAddressModal()" style="background:#95a5a6;color:white;border:none;padding:10px 20px;border-radius:4px;cursor:pointer;font-size:14px;">Cancel</button>
                            <button type="submit" style="background:#3498db;color:white;border:none;padding:10px 20px;border-radius:4px;cursor:pointer;font-size:14px;">🏠 Create Address</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    // Focus first input
    setTimeout(() => {
        const firstInput = document.querySelector('#createAddressForm input, #createAddressForm textarea, #createAddressForm select');
        if (firstInput) firstInput.focus();
    }, 100);
                        font-size: 24px;
                        cursor: pointer;
                        padding: 0;
                        width: 30px;
                        height: 30px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    ">&times;</button>
                </div>
                
                <div class="modal-body" style="padding: 20px;">
                    <!-- Debug Customer ID Field (only shown when testing) -->
                    <div id="debugCustomerField" style="
                        margin-bottom: 20px;
                        padding: 15px;
                        background: #fff3cd;
                        border: 1px solid #ffeaa7;
                        border-radius: 6px;
                        display: none;
                    ">
                        <h4 style="margin: 0 0 10px 0; color: #856404; font-size: 14px;">
                            🔧 Debug Mode: Customer ID
                        </h4>
                        <p style="margin: 0 0 10px 0; font-size: 12px; color: #856404;">
                            No customer selected in session. Enter a real customer ID from your store:
                        </p>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="number" id="testCustomerId" placeholder="Customer ID (e.g. 123)" style="
                                flex: 1;
                                padding: 6px 10px;
                                border: 1px solid #ffeaa7;
                                border-radius: 4px;
                                font-size: 13px;
                            ">
                            <button type="button" onclick="fetchTestCustomerIds()" style="
                                background: #f39c12;
                                color: white;
                                border: none;
                                padding: 6px 12px;
                                border-radius: 4px;
                                cursor: pointer;
                                font-size: 12px;
                            ">Get Customer IDs</button>
                        </div>
                        <div id="customerIdSuggestions" style="margin-top: 10px; font-size: 11px;"></div>
                    </div>
                    
                    <form id="createAddressForm" onsubmit="submitCreateAddress(event)">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500;">First Name *</label>
                                <input type="text" name="first_name" required style="
                                    width: 100%;
                                    padding: 8px 12px;
                                    border: 1px solid #ddd;
                                    border-radius: 4px;
                                    font-size: 14px;
                                ">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Last Name *</label>
                                <input type="text" name="last_name" required style="
                                    width: 100%;
                                    padding: 8px 12px;
                                    border: 1px solid #ddd;
                                    border-radius: 4px;
                                    font-size: 14px;
                                ">
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Company</label>
                            <input type="text" name="company" style="
                                width: 100%;
                                padding: 8px 12px;
                                border: 1px solid #ddd;
                                border-radius: 4px;
                                font-size: 14px;
                            ">
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Address Line 1 *</label>
                            <input type="text" name="address1" required style="
                                width: 100%;
                                padding: 8px 12px;
                                border: 1px solid #ddd;
                                border-radius: 4px;
                                font-size: 14px;
                            ">
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 500;">Address Line 2</label>
                            <input type="text" name="address2" style="
                                width: 100%;
                                padding: 8px 12px;
                                border: 1px solid #ddd;
                                border-radius: 4px;
                                font-size: 14px;
                            ">
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500;">City *</label>
                                <input type="text" name="city" required style="
                                    width: 100%;
                                    padding: 8px 12px;
                                    border: 1px solid #ddd;
                                    border-radius: 4px;
                                    font-size: 14px;
                                ">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500;">State/Province/County</label>
                                <input type="text" name="state" placeholder="Full name (e.g. Texas, not TX)" style="
                                    width: 100%;
                                    padding: 8px 12px;
                                    border: 1px solid #ddd;
                                    border-radius: 4px;
                                    font-size: 14px;
                                ">
                                <small style="color: #666; font-size: 11px;">Enter full name, not abbreviation</small>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Postal/Zip Code</label>
                                <input type="text" name="zip" placeholder="e.g. 12345 or SW1A 1AA" style="
                                    width: 100%;
                                    padding: 8px 12px;
                                    border: 1px solid #ddd;
                                    border-radius: 4px;
                                    font-size: 14px;
                                ">
                                <small style="color: #666; font-size: 11px;">Optional for some countries</small>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                            <div>
                                <label style="display: block; margin-bottom: 5px; font-weight: 500;">Country</label>
                                <select name="country" style="
                                    width: 100%;
                                    padding: 8px 12px;
                                    border: 1px solid #ddd;
                                    border-radius: 4px;
                                    font-size: 14px;
                                ">
                                    <option value="United Kingdom">United Kingdom</option>
                                    <option value="United States">United States</option>
                                    <option value="Canada">Canada</option>
                                    <option value="Australia">Australia</option>
                                    <option value="Germany">Germany</option>
                                    <option value="France">France</option>
                                    <option value="Ireland">Ireland</option>
                                    <option value="Netherlands">Netherlands</option>
    try {
        // Collect form data
        const formData = new FormData();
        formData.append('action', 'create_address');
        // Collect all form fields
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            if (input.name) {
                formData.append(input.name, input.value);
            }
        });
        // Send AJAX request
        const response = await fetch('handlers/create_address.php', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        if (data.success && data.address_id) {
            closeCreateAddressModal();
            // Refresh address cards and select the new address
            await refreshCustomerAddresses();
            if (typeof selectAddress === 'function') {
                selectAddress(data.address_id);
            }
        } else {
            // ...existing code...
        }
    } catch (error) {
        // ...existing code...
    } finally {
        // ...existing code...
    }
                                    border-radius: 4px;
                                    cursor: pointer;
                                    font-size: 14px;
                                ">
                                    ➕ Add Custom Field
                                </button>
                            </div>
                        </div>
                        
                        <div style="margin-top: 30px; display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" onclick="closeCreateAddressModal()" style="
                                background: #95a5a6;
                                color: white;
                                border: none;
                                padding: 10px 20px;
                                border-radius: 4px;
                                cursor: pointer;
                                font-size: 14px;
                            ">Cancel</button>
                            <button type="submit" style="
                                background: #3498db;
                                color: white;
                                border: none;
                                padding: 10px 20px;
                                border-radius: 4px;
                                cursor: pointer;
                                font-size: 14px;
                            ">
                                🏠 Create Address
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to DOM
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Check if we need to show debug customer field
    if (typeof selectedCustomerId === 'undefined' || !selectedCustomerId) {
        const debugField = document.getElementById('debugCustomerField');
        if (debugField) {
            debugField.style.display = 'block';
        }
    }
    
    // Populate available form fields
    await populateAvailableFormFields();
    
    // Focus first input
    setTimeout(() => {
        const firstInput = document.querySelector('#createAddressForm input[name="first_name"]');
        if (firstInput) firstInput.focus();
    }, 100);
}

/**
 * Fetch customer IDs for testing
 */
async function fetchTestCustomerIds() {
    const button = document.querySelector('button[onclick="fetchTestCustomerIds()"]');
    const suggestions = document.getElementById('customerIdSuggestions');
    
    if (button) {
        button.disabled = true;
        button.textContent = 'Loading...';
    }
    
    try {
        const response = await fetch('test_customer_ids.php');
        const data = await response.json();
        
        if (data.success && data.customers) {
            let html = '<strong style="color: #27ae60;">✅ Available Customer IDs:</strong><br>';
            data.customers.forEach(customer => {
                html += `<button type="button" onclick="useTestCustomerId(${customer.id})" style="
                    background: #3498db;
                    color: white;
                    border: none;
                    padding: 2px 6px;
                    border-radius: 3px;
                    cursor: pointer;
                    margin: 2px;
                    font-size: 10px;
                ">${customer.id}: ${customer.name || customer.email}</button> `;
            });
            suggestions.innerHTML = html;
        } else {
            suggestions.innerHTML = `<span style="color: #e74c3c;">❌ Error: ${data.error}</span>`;
        }
    } catch (error) {
        suggestions.innerHTML = `<span style="color: #e74c3c;">❌ Network error: ${error.message}</span>`;
    } finally {
        if (button) {
            button.disabled = false;
            button.textContent = 'Get Customer IDs';
        }
    }
}

/**
 * Use a test customer ID
 */
function useTestCustomerId(customerId) {
    const input = document.getElementById('testCustomerId');
    if (input) {
        input.value = customerId;
    }
    
    if (typeof showTempMessage === 'function') {
        showTempMessage(`Using customer ID: ${customerId}`, 'info');
    }
}

/**
 * Populate available form fields in the modal
 */
async function populateAvailableFormFields() {
    const container = document.getElementById('formFieldsList');
    if (!container) return;
    
    let html = '';
    
    // First, try to get form field definitions
    const definitions = await getFormFieldDefinitions();
    
    if (definitions && definitions.address_fields && definitions.address_fields.length > 0) {
        html += '<div style="margin-bottom: 15px; padding: 10px; background: #e8f5e9; border-radius: 4px;">';
        html += '<p style="margin: 0 0 10px 0; font-size: 13px; color: #27ae60;">✅ <strong>Available address fields from your store:</strong></p>';
        html += '<div style="display: flex; flex-wrap: wrap; gap: 5px;">';
        
        definitions.address_fields.forEach(field => {
            const fieldType = field.type || 'text';
            const fieldLabel = field.label || field.name;
            const isRequired = field.required ? ' (Required)' : '';
            
            html += `<button type="button" onclick="addPredefinedFieldWithType('${escapeHtml(field.name)}', '${fieldType}')" style="
                background: #3498db;
                color: white;
                border: none;
                padding: 4px 8px;
                border-radius: 3px;
                cursor: pointer;
                font-size: 12px;
                margin: 2px;
            " title="${fieldType.toUpperCase()}${isRequired}">${escapeHtml(fieldLabel)}</button>`;
        });
        
        html += '</div>';
        html += '<p style="margin: 10px 0 0 0; font-size: 11px; color: #666;">Click a field name to add it. Hover to see field type.</p>';
        html += '</div>';
    } else if (availableFieldNames.length > 0) {
        // Fallback: use the existing field names from form field values
        html += '<div style="margin-bottom: 15px; padding: 10px; background: #e8f5e9; border-radius: 4px;">';
        html += '<p style="margin: 0 0 10px 0; font-size: 13px; color: #27ae60;">✅ <strong>Available fields from your store:</strong></p>';
        html += '<div style="display: flex; flex-wrap: wrap; gap: 5px;">';
        
        availableFieldNames.forEach(fieldName => {
            html += `<button type="button" onclick="addPredefinedField('${escapeHtml(fieldName)}')" style="
                background: #3498db;
                color: white;
                border: none;
                padding: 4px 8px;
                border-radius: 3px;
                cursor: pointer;
                font-size: 12px;
            ">${escapeHtml(fieldName)}</button>`;
        });
        
        html += '</div>';
        html += '<p style="margin: 10px 0 0 0; font-size: 11px; color: #666;">Click a field name to add it quickly.</p>';
        html += '</div>';
    } else {
        html += '<div style="margin-bottom: 15px; padding: 10px; background: #fff3cd; border-radius: 4px;">';
        html += '<p style="margin: 0; font-size: 13px; color: #856404;">ℹ️ No existing custom fields found. You can create new ones below.</p>';
        html += '</div>';
    }
    
    container.innerHTML = html;
}

/**
 * Add a predefined form field with specific type
 */
function addPredefinedFieldWithType(fieldName, fieldType) {
    const fieldId = 'field_' + Date.now();
    const container = document.getElementById('formFieldsList');
    
    // Determine input type based on field type
    let inputType = 'text';
    let placeholder = 'Field Value';
    
    switch (fieldType.toLowerCase()) {
        case 'number':
        case 'integer':
            inputType = 'number';
            placeholder = 'Enter number';
            break;
        case 'email':
            inputType = 'email';
            placeholder = 'Enter email address';
            break;
        case 'url':
            inputType = 'url';
            placeholder = 'Enter URL';
            break;
        case 'date':
            inputType = 'date';
            placeholder = 'Select date';
            break;
        case 'textarea':
            inputType = 'textarea';
            placeholder = 'Enter detailed information';
            break;
        default:
            inputType = 'text';
            placeholder = 'Enter value';
    }
    
    let inputHtml;
    if (inputType === 'textarea') {
        inputHtml = `<textarea name="form_field_value[]" placeholder="${placeholder}" rows="2" style="
            flex: 1;
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 13px;
            resize: vertical;
        "></textarea>`;
    } else {
        inputHtml = `<input type="${inputType}" name="form_field_value[]" placeholder="${placeholder}" style="
            flex: 1;
            padding: 6px 10px;
            border: 1px solid #ddd;
            border-radius: 3px;
            font-size: 13px;
        ">`;
    }
    
    const fieldHtml = `
        <div class="form-field-row" id="${fieldId}" style="
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
            align-items: flex-start;
        ">
            <input type="text" name="form_field_name[]" value="${escapeHtml(fieldName)}" placeholder="Field Name" style="
                flex: 1;
                padding: 6px 10px;
                border: 1px solid #ddd;
                border-radius: 3px;
                font-size: 13px;
            ">
            ${inputHtml}
            <button type="button" onclick="removeFormField('${fieldId}')" style="
                background: #e74c3c;
                color: white;
                border: none;
                padding: 6px 10px;
                border-radius: 3px;
                cursor: pointer;
                font-size: 12px;
                min-height: 32px;
            ">Remove</button>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', fieldHtml);
    
    // Focus the value input
    setTimeout(() => {
        const valueInput = document.querySelector(`#${fieldId} [name="form_field_value[]"]`);
        if (valueInput) valueInput.focus();
    }, 100);
}

/**
 * Add a predefined form field
 */
function addPredefinedField(fieldName) {
    const fieldId = 'field_' + Date.now();
    const container = document.getElementById('formFieldsList');
    
    const fieldHtml = `
        <div class="form-field-row" id="${fieldId}" style="
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
            align-items: center;
        ">
            <input type="text" name="form_field_name[]" value="${escapeHtml(fieldName)}" placeholder="Field Name" style="
                flex: 1;
                padding: 6px 10px;
                border: 1px solid #ddd;
                border-radius: 3px;
                font-size: 13px;
            ">
            <input type="text" name="form_field_value[]" placeholder="Field Value" style="
                flex: 1;
                padding: 6px 10px;
                border: 1px solid #ddd;
                border-radius: 3px;
                font-size: 13px;
            ">
            <button type="button" onclick="removeFormField('${fieldId}')" style="
                background: #e74c3c;
                color: white;
                border: none;
                padding: 6px 10px;
                border-radius: 3px;
                cursor: pointer;
                font-size: 12px;
            ">Remove</button>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', fieldHtml);
    
    // Focus the value input
    setTimeout(() => {
        const valueInput = document.querySelector(`#${fieldId} input[name="form_field_value[]"]`);
        if (valueInput) valueInput.focus();
    }, 100);
}

/**
 * Add a custom form field row
 */
function addCustomFormField() {
    const fieldId = 'field_' + Date.now();
    const container = document.getElementById('formFieldsList');
    
    const fieldHtml = `
        <div class="form-field-row" id="${fieldId}" style="
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 4px;
            align-items: center;
        ">
            <input type="text" name="form_field_name[]" placeholder="Field Name" style="
                flex: 1;
                padding: 6px 10px;
                border: 1px solid #ddd;
                border-radius: 3px;
                font-size: 13px;
            ">
            <input type="text" name="form_field_value[]" placeholder="Field Value" style="
                flex: 1;
                padding: 6px 10px;
                border: 1px solid #ddd;
                border-radius: 3px;
                font-size: 13px;
            ">
            <button type="button" onclick="removeFormField('${fieldId}')" style="
                background: #e74c3c;
                color: white;
                border: none;
                padding: 6px 10px;
                border-radius: 3px;
                cursor: pointer;
                font-size: 12px;
            ">Remove</button>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', fieldHtml);
    
    // Focus the name input
    setTimeout(() => {
        const nameInput = document.querySelector(`#${fieldId} input[name="form_field_name[]"]`);
        if (nameInput) nameInput.focus();
    }, 100);
}

/**
 * Remove a form field row
 */
function removeFormField(fieldId) {
    const fieldRow = document.getElementById(fieldId);
    if (fieldRow) {
        fieldRow.remove();
    }
}

/**
 * Close the create address modal
 */
function closeCreateAddressModal() {
    const modal = document.getElementById('createAddressModal');
    if (modal) {
        modal.remove();
    }
}

/**
 * Submit the create address form
 */
async function submitCreateAddress(event) {
    event.preventDefault();
    
    const form = event.target;
    const submitButton = form.querySelector('button[type="submit"]');
    const originalText = submitButton.textContent;
    
    // Disable submit button and show loading
    submitButton.disabled = true;
    submitButton.textContent = '⏳ Creating Address...';
    
    try {
        // Collect form data
        const formData = new FormData();
        formData.append('action', 'create_address');
        
        // Basic address fields
        const addressFields = ['first_name', 'last_name', 'company', 'address1', 'address2', 'city', 'state', 'zip', 'country', 'phone'];
        addressFields.forEach(field => {
            const value = form.querySelector(`[name="${field}"]`)?.value || '';
            formData.append(field, value);
        });
        
        // For testing: if no customer is selected, use the test customer ID
        if (typeof selectedCustomerId === 'undefined' || !selectedCustomerId) {
            const testCustomerIdInput = document.getElementById('testCustomerId');
            const testCustomerId = testCustomerIdInput ? testCustomerIdInput.value.trim() : '';
            
            if (testCustomerId) {
                console.log(`⚠️ Using test customer ID: ${testCustomerId}`);
                formData.append('test_customer_id', testCustomerId);
            } else {
                console.log('⚠️ No customer selected, using default test customer ID');
                formData.append('test_customer_id', '999'); // Fallback test customer ID
            }
        }
        
        // Collect custom form fields
        const fieldNames = form.querySelectorAll('[name="form_field_name[]"]');
        const fieldValues = form.querySelectorAll('[name="form_field_value[]"]');
        
        const formFields = {};
        fieldNames.forEach((nameInput, index) => {
            const name = nameInput.value.trim();
            const value = fieldValues[index]?.value.trim() || '';
            
            if (name && value) {
                formFields[name] = value;
            }
        });
        
        // Add form fields to FormData
        Object.keys(formFields).forEach(fieldName => {
            formData.append(`form_fields[${fieldName}]`, formFields[fieldName]);
        });
        
        console.log('🏠 Submitting create address request...');
        console.log('📝 Form data:', Object.fromEntries(formData));
        
        // Send request
        const response = await fetch('handlers/create_address.php', {
            method: 'POST',
            body: formData
        });
        
        // Check if response is ok
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        console.log('📨 Server response:', data);
        
        if (data.success) {
            console.log('✅ Address created successfully:', data.data);
            
            // Update the addresses in the session/global variables
            if (data.data && data.data.all_addresses) {
                selectedCustomerAddresses = data.data.all_addresses;
                
                // Refresh the address display
                if (typeof displayCustomerAddresses === 'function') {
                    displayCustomerAddresses(selectedCustomerAddresses);
                    console.log('🔄 Address display refreshed');
                } else {
                    console.warn('displayCustomerAddresses function not available');
                }
            } else {
                console.warn('No all_addresses in response, trying to refresh manually');
                // Try to refresh addresses by fetching from API
                setTimeout(refreshCustomerAddresses, 1000);
            }
            
            // Show success message
            let message = `✅ Address created successfully!`;
            if (data.data.address_id) {
                message += `\nAddress ID: ${data.data.address_id}`;
            }
            if (data.data.form_fields_saved) {
                message += `\nCustom fields saved: ${data.data.form_fields_saved}`;
            }
            if (data.data.warnings && data.data.warnings.length > 0) {
                message += `\n⚠️ Warnings: ${data.data.warnings.join(', ')}`;
            }
            
            if (typeof showTempMessage === 'function') {
                showTempMessage(message, 'success');
            } else {
                alert(message);
            }
            
            // Close modal
            closeCreateAddressModal();
            
        } else {
            console.error('❌ Error creating address:', data);
            
            const errorMessage = data.error || data.message || 'Unknown error occurred';
            let debugInfo = '';
            
            // Include debug information if available
            if (data.debug_info) {
                debugInfo += `\n\n🔍 Debug Info:`;
                debugInfo += `\nAPI URL: ${data.debug_info.url || 'N/A'}`;
                debugInfo += `\nAPI Error: ${data.debug_info.api_error || 'N/A'}`;
                
                if (data.debug_info.data_sent) {
                    debugInfo += `\nData Sent: ${JSON.stringify(data.debug_info.data_sent, null, 2)}`;
                }
                
                if (data.debug_info.full_response) {
                    debugInfo += `\nFull Response: ${JSON.stringify(data.debug_info.full_response, null, 2)}`;
                }
            }
            
            const fullErrorMessage = `❌ Error: ${errorMessage}${debugInfo}`;
            
            if (typeof showTempMessage === 'function') {
                showTempMessage(`❌ Error: ${errorMessage}`, 'error');
                
                // Log detailed debug info to console
                if (debugInfo) {
                    console.log('🔍 Debug Information:', debugInfo);
                }
            } else {
                alert(fullErrorMessage);
            }
        }
        
    } catch (error) {
        console.error('❌ Network error creating address:', error);
        
        const errorMessage = `❌ Network error: ${error.message}`;
        
        if (typeof showTempMessage === 'function') {
            showTempMessage(errorMessage, 'error');
        } else {
            alert(errorMessage);
        }
    } finally {
        // Re-enable submit button
        submitButton.disabled = false;
        submitButton.textContent = originalText;
    }
}

/**
 * Enhanced selectCustomer function to include form fields
 */
const originalSelectCustomer = window.selectCustomer;
window.selectCustomer = async function(customerId) {
    // Call original function
    if (originalSelectCustomer) {
        originalSelectCustomer(customerId);
    }
    
    // Fetch form fields for this customer
    const formFieldsData = await fetchCustomerFormFields(customerId);
    
    if (formFieldsData) {
        // Add custom fields to customer info display
        setTimeout(() => {
            const customerInfoSection = document.querySelector('#currentCustomer');
            const noCustomerInfo = document.querySelector('#noCustomerInfo');
            
            // Hide the "No customer selected" message
            if (noCustomerInfo) {
                noCustomerInfo.style.display = 'none';
            }
            
            if (customerInfoSection && customerFormFields[customerId]) {
                const existingFields = customerInfoSection.querySelector('.customer-form-fields');
                if (existingFields) {
                    existingFields.remove();
                }
                
                const formFieldsHtml = displayCustomerFormFields(customerId);
                if (formFieldsHtml) {
                    customerInfoSection.insertAdjacentHTML('beforeend', formFieldsHtml);
                }
            }
        }, 500);
    }
};

/**
 * Enhanced selectAddress function to include address form fields in customer info
 */
const originalSelectAddress = window.selectAddress;
window.selectAddress = async function(addressId) {
    console.log('🏠 Enhanced selectAddress called for address:', addressId);
    
    // Call original function first - this handles the core selection logic AND header display
    if (originalSelectAddress) {
        await originalSelectAddress(addressId);
    }
    
    // Fetch address-specific form fields
    const addressFields = await fetchAddressFormFields(addressId);
    
    // Store form fields separately, DON'T modify the original address objects
    if (addressFields && addressFields.length > 0) {
        // Wait for the original function to complete
        setTimeout(() => {
            // Get the current selected address (from the server response)
            if (selectedAddress) {
                // Create a NEW object with form fields for the customer panel display only
                const addressWithFormFields = Object.assign({}, selectedAddress, {
                    form_fields: addressFields
                });
                
                // Update ONLY the customer panel display with form fields
                const selectedAddressDetails = document.getElementById('selectedAddressDetails');
                const selectedAddressText = document.getElementById('selectedAddressText');
                
                if (selectedAddressDetails && selectedAddressText) {
                    // Manually update the customer panel display with form fields
                    let html = `<strong>${addressWithFormFields.first_name || ''} ${addressWithFormFields.last_name || ''}</strong><br>`;
                    const line1 = `${addressWithFormFields.address1 || ''} ${addressWithFormFields.address2 || ''}`.trim();
                    const line2 = `${addressWithFormFields.city || ''}, ${addressWithFormFields.state || ''} ${addressWithFormFields.zip || ''}`.trim();
                    html += line1 + '<br>' + line2;
                    
                    if (addressWithFormFields.company) {
                        html += `<br><em>${addressWithFormFields.company}</em>`;
                    }
                    
                    if (addressWithFormFields.phone) {
                        html += `<br>📞 ${addressWithFormFields.phone}`;
                    }
                    
                    // Add form fields
                    if (addressFields.length > 0) {
                        html += '<div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #d0e9c6;">';
                        html += '<strong style="font-size: 11px; color: #3c763d;">Additional Information:</strong>';
                        addressFields.forEach(field => {
                            const val = Array.isArray(field.value) ? field.value.join(", ") : field.value;
                            html += `<div style="margin-top: 4px; font-size: 11px;">`;
                            html += `<span style="color: #5a9354;">${escapeHtml(field.name)}:</span> `;
                            html += `<span style="color: #3c763d;">${escapeHtml(val)}</span>`;
                            html += '</div>';
                        });
                        html += '</div>';
                    }
                    
                    selectedAddressText.innerHTML = html;
                    selectedAddressDetails.style.display = 'block';
                }
            }
            
            console.log('✅ Enhanced address selection complete');
        }, 200);
    }
};

/**
 * Enhanced displayCustomerAddresses to include form fields
 */
const originalDisplayCustomerAddresses = window.displayCustomerAddresses;
window.displayCustomerAddresses = async function(addresses) {
    console.log('📍 Enhanced displayCustomerAddresses with form fields');
    
    if (addresses && addresses.length > 0) {
        // First, fetch form fields for all addresses
        const addressIds = addresses.map(addr => addr.id);
        await Promise.all(addressIds.map(id => fetchAddressFormFields(id)));
        
        // Create NEW address objects with form fields for display
        const addressesWithFormFields = addresses.map(address => {
            // Create a copy of the address
            const addressCopy = Object.assign({}, address);
            
            // Add form fields to the copy if available
            if (addressFormFields[address.id]) {
                addressCopy.form_fields = addressFormFields[address.id];
            }
            
            return addressCopy;
        });
        
        // Call the original function with the COPIES that include form fields
        if (originalDisplayCustomerAddresses) {
            originalDisplayCustomerAddresses(addressesWithFormFields);
        }
    } else {
        // No addresses, just call the original function
        if (originalDisplayCustomerAddresses) {
            originalDisplayCustomerAddresses(addresses);
        }
    }
    
    console.log('✅ Enhanced address display complete');
};

/**
 * Load all form fields (for initial setup or debugging)
 */
async function loadAllFormFields() {
    console.log('📋 Loading all form fields...');
    
    const formFieldsData = await fetchCustomerFormFields();
    
    if (formFieldsData) {
        console.log('Available form field names:', availableFieldNames);
        
        // Display summary
        let summary = `Form Fields Summary:\n`;
        summary += `- Total fields: ${formFieldsData.total_count}\n`;
        summary += `- Unique field names: ${availableFieldNames.join(', ')}\n`;
        summary += `- Customers with fields: ${Object.keys(customerFormFields).length}\n`;
        summary += `- Addresses with fields: ${Object.keys(addressFormFields).length}`;
        
        if (typeof showTempMessage === 'function') {
            showTempMessage(summary, 'success');
        }
        
        console.log(summary);
        return formFieldsData;
    }
    
    return null;
}

/**
 * Debug function to test form fields display
 */
function testFormFieldsDisplay() {
    console.log('🧪 Testing form fields display...');
    
    // Mock data based on the example provided
    customerFormFields = {
        11: [
            { name: "Sales Rep", value: "James Bond" },
            { name: "How did you hear about us?", value: "Friend" },
            { name: "What is your favorite pizza topping?", value: "Black olives" }
        ],
        12: [
            { name: "Sales Rep", value: "None" },
            { name: "How did you hear about us?", value: "Friend" },
            { name: "What is your favorite pizza topping?", value: "Mushrooms" }
        ]
    };
    
    addressFormFields = {
        12: [
            { name: "Special Delivery Instructions", value: "Leave the package at the front door" }
        ],
        13: [
            { name: "Special Delivery Instructions", value: "Put the package in the mailbox" }
        ]
    };
    
    availableFieldNames = [
        "Sales Rep",
        "How did you hear about us?",
        "What is your favorite pizza topping?",
        "Occupation",
        "Special Delivery Instructions"
    ];
    
    console.log('✅ Test data loaded:', {
        customerFormFields,
        addressFormFields,
        availableFieldNames
    });
    
    // Show test customer fields
    const testHtml = displayCustomerFormFields(11);
    console.log('Test customer fields HTML:', testHtml);
    
    if (typeof showTempMessage === 'function') {
        showTempMessage('Form fields test data loaded! Select a customer to see the fields.', 'success');
    }
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

// Initialize form fields on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    // Remove all legacy 'Create New Address' buttons and forms
    document.querySelectorAll('.old-create-address-btn, .old-create-address-form, .create-address-btn, .create-address-form').forEach(el => el.remove && el.remove());

    // Ensure only one new button is present
    const addressContainer = document.getElementById('addressContainer');
    if (addressContainer) {
        if (!document.getElementById('newCreateAddressBtn')) {
            const newBtn = document.createElement('button');
            newBtn.id = 'newCreateAddressBtn';
            newBtn.textContent = '🏠 Create New Address';
            newBtn.className = 'btn btn-success';
            newBtn.style = 'display:flex;align-items:center;gap:8px;padding:12px 16px;font-weight:600;margin-bottom:15px;';
            newBtn.onclick = function() { showCreateAddressModal(); };
            addressContainer.prepend(newBtn);
        }
    }

    // Debug: Load all form fields data on init (remove in production)
    // loadAllFormFields();
});

console.log('✅ Customer form fields integration loaded');

// Override displaySelectedAddress to ensure form fields NEVER go to header
const originalDisplaySelectedAddress = window.displaySelectedAddress;
if (originalDisplaySelectedAddress) {
    window.displaySelectedAddress = function(address) {
        console.log('🚫 Intercepting displaySelectedAddress to prevent form fields in header');
        
        // First, update the header with CLEAN data (no form fields)
        if (typeof updateHeaderAddressDisplay === 'function') {
            const cleanAddressForHeader = {
                first_name: address.first_name,
                last_name: address.last_name,
                address1: address.address1 || address.street_1,
                city: address.city,
                state: address.state,
                zip: address.zip,
                phone: address.phone
                // EXPLICITLY NOT including form_fields
            };
            updateHeaderAddressDisplay(cleanAddressForHeader);
        }
        
        // Then call the original function for the customer panel display
        originalDisplaySelectedAddress(address);
    };
}
