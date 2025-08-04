/**
 * Custom Signup Form Handler
 * Handles dynamic form fields and validation for customer signup
 */

// Global configuration
const SIGNUP_CONFIG = {
    apiEndpoint: 'handlers/create_customer_account.php',
    fieldDefinitionsEndpoint: 'handlers/get_form_field_definitions.php',
    customerGroupsEndpoint: 'handlers/get_pricelists.php',
    debugMode: true
};

// Field validation rules
const VALIDATION_RULES = {
    email: {
        pattern: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        message: 'Please enter a valid email address'
    },
    phone: {
        pattern: /^[\d\s\-\+\(\)]+$/,
        message: 'Please enter a valid phone number'
    },
    url: {
        pattern: /^https?:\/\/(www\.)?[-a-zA-Z0-9@:%._\+~#=]{1,256}\.[a-zA-Z0-9()]{1,6}\b([-a-zA-Z0-9()@:%_\+.~#?&//=]*)$/,
        message: 'Please enter a valid URL'
    },
    number: {
        pattern: /^\d+(\.\d+)?$/,
        message: 'Please enter a valid number'
    }
};

// Custom fields storage
let customFieldsData = {};
let fieldDefinitions = [];

/**
 * Initialize the signup form
 */
async function initializeSignupForm() {
    console.log('🚀 Initializing custom signup form...');
    
    try {
        // Load field definitions
        await loadFieldDefinitions();
        
        // Load customer groups
        await loadCustomerGroups();
        
        // Setup event listeners
        setupEventListeners();
        
        // Add sample custom fields for demo
        if (SIGNUP_CONFIG.debugMode) {
            addSampleFields();
        }
        
        console.log('✅ Signup form initialized successfully');
    } catch (error) {
        console.error('❌ Error initializing signup form:', error);
    }
}

/**
 * Load field definitions from the API
 */
async function loadFieldDefinitions() {
    try {
        const response = await fetch(SIGNUP_CONFIG.fieldDefinitionsEndpoint);
        const data = await response.json();
        
        if (data.success && data.data) {
            fieldDefinitions = data.data.customer_fields || [];
            console.log('📋 Loaded field definitions:', fieldDefinitions);
            
            // Display predefined fields if available
            if (fieldDefinitions.length > 0) {
                displayPredefinedFields(fieldDefinitions);
            }
        }
    } catch (error) {
        console.error('Error loading field definitions:', error);
    }
}

/**
 * Display predefined fields buttons
 */
function displayPredefinedFields(fields) {
    const container = document.getElementById('predefinedFieldsContainer');
    if (!container) return;
    
    const html = `
        <div class="predefined-fields-section">
            <h4>Available Form Fields:</h4>
            <div class="predefined-fields-list">
                ${fields.map(field => `
                    <button type="button" 
                            class="predefined-field-btn" 
                            onclick="addFieldFromDefinition('${escapeJs(field.name)}', '${field.type || 'text'}', ${field.required || false})">
                        ${escapeHtml(field.label || field.name)}
                        ${field.required ? '<span class="required-star">*</span>' : ''}
                    </button>
                `).join('')}
            </div>
        </div>
    `;
    
    container.innerHTML = html;
}

/**
 * Add sample fields for demonstration
 */
function addSampleFields() {
    // Add a few sample custom fields
    const sampleFields = [
        { name: 'how_did_you_hear', label: 'How did you hear about us?', type: 'select', required: false },
        { name: 'sales_rep', label: 'Sales Representative', type: 'text', required: false },
        { name: 'account_purpose', label: 'Account Purpose', type: 'textarea', required: false }
    ];
    
    sampleFields.forEach(field => {
        addFieldFromDefinition(field.name, field.type, field.required, field.label);
    });
}

/**
 * Add field from definition
 */
function addFieldFromDefinition(name, type, required, label = null) {
    const fieldId = generateFieldId();
    const fieldData = {
        id: fieldId,
        name: name,
        type: type,
        required: required,
        label: label || name.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase()),
        validation: {}
    };
    
    customFieldsData[fieldId] = fieldData;
    renderCustomField(fieldData);
}

/**
 * Generate unique field ID
 */
function generateFieldId() {
    return 'field_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
}

/**
 * Render custom field
 */
function renderCustomField(fieldData) {
    const container = document.getElementById('dynamicFieldsContainer');
    if (!container) return;
    
    const fieldHtml = createFieldHtml(fieldData);
    container.insertAdjacentHTML('beforeend', fieldHtml);
    
    // Setup field-specific validation if needed
    if (fieldData.type === 'select' && fieldData.name === 'how_did_you_hear') {
        setupHowDidYouHearOptions(fieldData.id);
    }
}

/**
 * Create field HTML based on type
 */
function createFieldHtml(fieldData) {
    let inputHtml = '';
    
    switch (fieldData.type) {
        case 'select':
            inputHtml = `
                <select id="${fieldData.id}" 
                        name="custom_field_${fieldData.name}"
                        class="custom-field-input"
                        ${fieldData.required ? 'required' : ''}>
                    <option value="">Select an option...</option>
                </select>
            `;
            break;
            
        case 'textarea':
            inputHtml = `
                <textarea id="${fieldData.id}" 
                          name="custom_field_${fieldData.name}"
                          class="custom-field-input"
                          rows="3"
                          placeholder="Enter ${fieldData.label.toLowerCase()}"
                          ${fieldData.required ? 'required' : ''}></textarea>
            `;
            break;
            
        case 'checkbox':
            inputHtml = `
                <div class="checkbox-wrapper">
                    <input type="checkbox" 
                           id="${fieldData.id}" 
                           name="custom_field_${fieldData.name}"
                           class="custom-field-input">
                    <label for="${fieldData.id}" style="margin-left: 5px;">Yes</label>
                </div>
            `;
            break;
            
        case 'number':
            inputHtml = `
                <input type="number" 
                       id="${fieldData.id}" 
                       name="custom_field_${fieldData.name}"
                       class="custom-field-input"
                       placeholder="Enter ${fieldData.label.toLowerCase()}"
                       ${fieldData.required ? 'required' : ''}>
            `;
            break;
            
        case 'date':
            inputHtml = `
                <input type="date" 
                       id="${fieldData.id}" 
                       name="custom_field_${fieldData.name}"
                       class="custom-field-input"
                       ${fieldData.required ? 'required' : ''}>
            `;
            break;
            
        case 'url':
            inputHtml = `
                <input type="url" 
                       id="${fieldData.id}" 
                       name="custom_field_${fieldData.name}"
                       class="custom-field-input"
                       placeholder="https://example.com"
                       ${fieldData.required ? 'required' : ''}>
            `;
            break;
            
        default: // text
            inputHtml = `
                <input type="text" 
                       id="${fieldData.id}" 
                       name="custom_field_${fieldData.name}"
                       class="custom-field-input"
                       placeholder="Enter ${fieldData.label.toLowerCase()}"
                       ${fieldData.required ? 'required' : ''}>
            `;
    }
    
    return `
        <div class="custom-field-row" id="row_${fieldData.id}">
            <div class="form-group">
                <label for="${fieldData.id}">
                    ${escapeHtml(fieldData.label)}
                    ${fieldData.required ? '<span class="required-star">*</span>' : ''}
                </label>
                ${inputHtml}
                <div class="error-message">Please complete this field</div>
                <button type="button" 
                        class="remove-field-btn" 
                        onclick="removeCustomField('${fieldData.id}')"
                        style="margin-top: 10px;">
                    Remove Field
                </button>
            </div>
        </div>
    `;
}

/**
 * Setup "How did you hear about us" options
 */
function setupHowDidYouHearOptions(fieldId) {
    const select = document.getElementById(fieldId);
    if (!select) return;
    
    const options = [
        'Search Engine (Google, Bing, etc.)',
        'Social Media',
        'Friend or Family',
        'Advertisement',
        'Email',
        'Other'
    ];
    
    options.forEach(option => {
        const optionEl = document.createElement('option');
        optionEl.value = option;
        optionEl.textContent = option;
        select.appendChild(optionEl);
    });
}

/**
 * Remove custom field
 */
function removeCustomField(fieldId) {
    const fieldRow = document.getElementById(`row_${fieldId}`);
    if (fieldRow) {
        fieldRow.remove();
        delete customFieldsData[fieldId];
    }
}

/**
 * Update password strength indicator
 */
function updatePasswordStrength(event) {
    const password = event.target.value;
    const strengthDiv = document.getElementById('passwordStrength');
    
    if (!strengthDiv) return;
    
    let strength = 0;
    let message = '';
    
    // Calculate strength
    if (password.length >= 8) strength++;
    if (password.length >= 12) strength++;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
    if (/\d/.test(password)) strength++;
    if (/[^A-Za-z0-9]/.test(password)) strength++;
    
    // Display strength
    if (password.length === 0) {
        strengthDiv.style.display = 'none';
    } else {
        strengthDiv.style.display = 'block';
        if (strength < 2) {
            strengthDiv.className = 'password-strength weak';
            message = 'Weak password';
        } else if (strength < 4) {
            strengthDiv.className = 'password-strength medium';
            message = 'Medium strength';
        } else {
            strengthDiv.className = 'password-strength strong';
            message = 'Strong password';
        }
        strengthDiv.textContent = message;
    }
}

/**
 * Validate password match
 */
function validatePasswordMatch(event) {
    const confirmPassword = event.target.value;
    const password = document.getElementById('password').value;
    const errorMsg = event.target.parentElement.querySelector('.error-message');
    
    if (confirmPassword && confirmPassword !== password) {
        event.target.classList.add('error');
        if (errorMsg) {
            errorMsg.textContent = 'Passwords do not match';
            errorMsg.classList.add('show');
        }
    } else {
        event.target.classList.remove('error');
        if (errorMsg) {
            errorMsg.classList.remove('show');
        }
    }
}

/**
 * Validate individual field
 */
function validateField(field) {
    let isValid = true;
    let errorMessage = '';
    
    // Skip validation for non-input elements
    if (!field.matches('input, select, textarea')) {
        return true;
    }
    
    const value = field.value.trim();
    const errorDiv = field.parentElement.querySelector('.error-message');
    
    // Required field validation
    if (field.hasAttribute('required') && !value) {
        isValid = false;
        errorMessage = 'This field is required';
    } else if (value) {
        // Type-specific validation
        const fieldType = field.type;
        
        switch (fieldType) {
            case 'email':
                if (!VALIDATION_RULES.email.pattern.test(value)) {
                    isValid = false;
                    errorMessage = VALIDATION_RULES.email.message;
                }
                break;
                
            case 'tel':
                if (!VALIDATION_RULES.phone.pattern.test(value)) {
                    isValid = false;
                    errorMessage = VALIDATION_RULES.phone.message;
                }
                break;
                
            case 'url':
                if (!VALIDATION_RULES.url.pattern.test(value)) {
                    isValid = false;
                    errorMessage = VALIDATION_RULES.url.message;
                }
                break;
                
            case 'number':
                if (!VALIDATION_RULES.number.pattern.test(value)) {
                    isValid = false;
                    errorMessage = VALIDATION_RULES.number.message;
                }
                break;
                
            case 'password':
                if (field.id === 'password' && value.length < 8) {
                    isValid = false;
                    errorMessage = 'Password must be at least 8 characters';
                } else if (field.id === 'confirmPassword') {
                    const password = document.getElementById('password').value;
                    if (value !== password) {
                        isValid = false;
                        errorMessage = 'Passwords do not match';
                    }
                }
                break;
        }
    }
    
    // Update UI
    if (isValid) {
        field.classList.remove('error');
        if (errorDiv) {
            errorDiv.classList.remove('show');
        }
    } else {
        field.classList.add('error');
        if (errorDiv) {
            errorDiv.textContent = errorMessage;
            errorDiv.classList.add('show');
        }
    }
    
    return isValid;
}

/**
 * Validate entire form
 */
function validateForm() {
    const form = document.getElementById('customSignupForm');
    const fields = form.querySelectorAll('input, select, textarea');
    let isValid = true;
    
    fields.forEach(field => {
        if (!validateField(field)) {
            isValid = false;
        }
    });
    
    // Check required checkboxes
    const requiredCheckboxes = form.querySelectorAll('input[type="checkbox"][required]');
    requiredCheckboxes.forEach(checkbox => {
        if (!checkbox.checked) {
            checkbox.classList.add('error');
            isValid = false;
        } else {
            checkbox.classList.remove('error');
        }
    });
    
    return isValid;
}

/**
 * Handle form submission
 */
async function handleFormSubmit(event) {
    event.preventDefault();
    
    console.log('📝 Form submission started...');
    
    // Validate form
    if (!validateForm()) {
        console.log('❌ Form validation failed');
        // Scroll to first error
        const firstError = document.querySelector('.error');
        if (firstError) {
            firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return;
    }
    
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.textContent;
    
    // Disable submit button
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="loading"></span> Creating Account...';
    
    try {
        // Collect form data
        const formData = new FormData();
        
        // Basic fields
        formData.append('action', 'create_customer');
        formData.append('first_name', document.getElementById('firstName').value);
        formData.append('last_name', document.getElementById('lastName').value);
        formData.append('email', document.getElementById('email').value);
        formData.append('password', document.getElementById('password').value);
        formData.append('phone', document.getElementById('phone').value || '');
        formData.append('company', document.getElementById('company').value || '');
        formData.append('tax_id', document.getElementById('taxId').value || '');
        formData.append('customer_group_id', document.getElementById('customerGroup').value || '');
        formData.append('accepts_marketing', document.getElementById('newsletter').checked ? '1' : '0');
        
        // Collect custom fields
        const customFieldValues = {};
        Object.values(customFieldsData).forEach(fieldData => {
            const fieldElement = document.getElementById(fieldData.id);
            if (fieldElement) {
                let value = '';
                if (fieldData.type === 'checkbox') {
                    value = fieldElement.checked ? 'Yes' : 'No';
                } else {
                    value = fieldElement.value;
                }
                
                if (value) {
                    customFieldValues[fieldData.name] = value;
                    formData.append(`custom_field_${fieldData.name}`, value);
                }
            }
        });
        
        formData.append('custom_fields', JSON.stringify(customFieldsData));
        
        console.log('📤 Sending data to server...');
        
        // Submit to API
        const response = await fetch(SIGNUP_CONFIG.apiEndpoint, {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        console.log('📥 Server response:', result);
        
        if (result.success) {
            // Show success message
            const successMessage = document.getElementById('successMessage');
            if (successMessage) {
                successMessage.style.display = 'block';
            }
            
            // Reset form
            document.getElementById('customSignupForm').reset();
            
            // Clear custom fields
            document.getElementById('dynamicFieldsContainer').innerHTML = '';
            customFieldsData = {};
            
            // Scroll to top
            window.scrollTo({ top: 0, behavior: 'smooth' });
            
            console.log('✅ Account created successfully!');
            
            // Optional: Redirect after delay
            setTimeout(() => {
                if (result.data && result.data.customer_id) {
                    // Redirect to customer page or login
                    // window.location.href = `customer.php?id=${result.data.customer_id}`;
                }
            }, 3000);
            
        } else {
            // Show error message
            let errorMessage = result.error || 'An error occurred while creating your account';
            
            if (result.validation_errors && Array.isArray(result.validation_errors)) {
                errorMessage = result.validation_errors.join('\n');
            }
            
            alert(errorMessage);
            console.error('❌ Account creation failed:', result);
        }
        
    } catch (error) {
        console.error('❌ Network error:', error);
        alert('A network error occurred. Please check your connection and try again.');
    } finally {
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
    }
}

/**
 * Load customer groups
 */
async function loadCustomerGroups() {
    try {
        const response = await fetch(SIGNUP_CONFIG.customerGroupsEndpoint);
        const data = await response.json();
        
        if (data.success && data.data) {
            const select = document.getElementById('customerGroup');
            if (select) {
                // Clear existing options except the first one
                while (select.options.length > 1) {
                    select.remove(1);
                }
                
                // Add new options
                data.data.forEach(group => {
                    const option = document.createElement('option');
                    option.value = group.id;
                    option.textContent = group.name;
                    select.appendChild(option);
                });
                
                console.log('✅ Loaded customer groups:', data.data.length);
            }
        }
    } catch (error) {
        console.error('Error loading customer groups:', error);
    }
}

/**
 * Setup event listeners
 */
function setupEventListeners() {
    const form = document.getElementById('customSignupForm');
    if (!form) return;
    
    // Form submission
    form.addEventListener('submit', handleFormSubmit);
    
    // Real-time validation
    form.addEventListener('input', handleFieldInput);
    form.addEventListener('blur', handleFieldBlur, true);
    
    // Password strength
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', updatePasswordStrength);
    }
    
    // Password confirmation
    const confirmPasswordInput = document.getElementById('confirmPassword');
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', validatePasswordMatch);
    }
    
    // Add custom field button
    const addFieldBtn = document.getElementById('addCustomFieldBtn');
    if (addFieldBtn) {
        addFieldBtn.addEventListener('click', addCustomField);
    }
}

/**
 * Handle field input event
 */
function handleFieldInput(event) {
    const field = event.target;
    
    // Clear error state on input
    if (field.classList.contains('error')) {
        field.classList.remove('error');
        const errorMsg = field.parentElement.querySelector('.error-message');
        if (errorMsg) {
            errorMsg.classList.remove('show');
        }
    }
}

/**
 * Handle field blur event
 */
function handleFieldBlur(event) {
    const field = event.target;
    if (field.matches('input, select, textarea')) {
        validateField(field);
    }
}

/**
 * Utility: Escape HTML
 */
function escapeHtml(unsafe) {
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

/**
 * Utility: Escape JavaScript
 */
function escapeJs(unsafe) {
    return unsafe
        .replace(/\\/g, "\\\\")
        .replace(/'/g, "\\'")
        .replace(/"/g, '\\"')
        .replace(/\n/g, "\\n")
        .replace(/\r/g, "\\r");
}

// Initialize on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeSignupForm);
} else {
    initializeSignupForm();
}

console.log('✅ Custom signup form handler loaded');
