/**
 * Enhanced POS System JavaScript - Restored Original Workflow with Select2 
 * Author: Enhanced POS System
 * Version: 3.0 - Original Workflow + Select2 + Custom Fields
 */

// Global variables
let currentCustomer = null;
let currentAddress = null;
let customerPricing = null;
let cart = [];
let products = [];
let requirementsMet = false;

// DOM ready
$(document).ready(function() {
    initializePOS();
});

function initializePOS() {
    setupSelect2();
    checkRequirements();
    updateCartType();
}

/**
 * MISSING FUNCTION ADDED: Check if all requirements are met
 */
function checkRequirements() {
    const hasCustomer = currentCustomer !== null;
    const hasAddress = currentAddress !== null;
    requirementsMet = hasCustomer && hasAddress;
    
    console.log('Requirements check - Customer:', hasCustomer, 'Address:', hasAddress, 'Met:', requirementsMet);
    
    // Update lock overlay
    const lockOverlay = $('#lockOverlay');
    if (requirementsMet) {
        lockOverlay.hide();
        $('#createDraftBtn, #createManualBtn').prop('disabled', false);
    } else {
        lockOverlay.show();
        $('#createDraftBtn, #createManualBtn').prop('disabled', true);
    }
    
    // Update requirement indicators
    updateRequirementIndicators(hasCustomer, hasAddress);
}

/**
 * Update requirement indicators in lock overlay
 */
function updateRequirementIndicators(hasCustomer, hasAddress) {
    const requireCustomer = $('#requireCustomer');
    const requireAddress = $('#requireAddress');
    
    // Customer requirement
    if (hasCustomer) {
        requireCustomer.html('<i class="fas fa-check-circle success"></i><span>Customer Selected</span>');
        requireCustomer.removeClass('missing').addClass('met');
    } else {
        requireCustomer.html('<i class="fas fa-times-circle"></i><span>Customer Selected</span>');
        requireCustomer.removeClass('met').addClass('missing');
    }
    
    // Address requirement
    if (hasAddress) {
        requireAddress.html('<i class="fas fa-check-circle success"></i><span>Address Selected</span>');
        requireAddress.removeClass('missing').addClass('met');
    } else {
        requireAddress.html('<i class="fas fa-times-circle"></i><span>Address Selected</span>');
        requireAddress.removeClass('met').addClass('missing');
    }
}

// Setup Select2 searchable dropdowns
function setupSelect2() {
    // Customer searchable dropdown
    $('#customerSelect').select2({
        placeholder: 'Search and select a customer...',
        allowClear: true,
        ajax: {
            url: window.location.href,
            type: 'POST',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    action: 'search_customers',
                    search: params.term || '',
                    load_all: !params.term
                };
            },
            processResults: function (data) {
                console.log('Customer search response:', data); // Debug log
                if (data.success) {
                    // Handle the actual data structure from searchCustomers
                    const customers = data.data?.data || data.data || [];
                    if (!Array.isArray(customers)) {
                        console.error('Expected customers array, got:', customers);
                        return { results: [] };
                    }
                    return {
                        results: customers.map(customer => ({
                            id: customer.id,
                            text: `${customer.first_name} ${customer.last_name} (${customer.email})`,
                            customer: customer
                        }))
                    };
                }
                console.error('Customer search failed:', data);
                return { results: [] };
            },
            cache: true
        },
        minimumInputLength: 0
    }).on('select2:select', function(e) {
        handleCustomerSelection(e.params.data);
    }).on('select2:clear', function() {
        clearCustomer();
    });

    // Handle AJAX errors for customer select
    $('#customerSelect').on('select2:open', function() {
        $('.select2-results').on('error', function() {
            console.error('Error loading customer data');
        });
    });
}

// Customer functions
async function handleCustomerSelection(data) {
    const customer = data.customer;
    
    try {
        const response = await $.post(window.location.href, {
            action: 'select_customer',
            customer_id: customer.id
        });
        
        console.log('Customer selection response:', response); // Debug log
        if (response.success) {
            currentCustomer = response.customer_data;
            customerPricing = response.pricing_data;
            
            displayCustomerInfo(currentCustomer);
            displayAddresses(response.addresses);
            showAddressSection();
            updateCustomerStatus(true);
            
            // Update product pricing if products are loaded
            if (products.length > 0) {
                updateProductPricing();
            }
        } else {
            showError('Failed to select customer: ' + response.error);
        }
    } catch (error) {
        showError('Error selecting customer: ' + error.message);
    }
}

function populateAddressDropdown(addresses) {
    const $addressSelect = $('#addressSelect');
    $addressSelect.empty().append('<option value=\"\">Select an address...</option>');
    
    addresses.forEach(address => {
        const addressText = `${address.first_name} ${address.last_name}, ${address.address1}, ${address.city}`;
        $addressSelect.append(new Option(addressText, address.id));
        
        // Store address data
        $addressSelect.find(`option[value=\"${address.id}\"]`).data('address', address);
    });
    
    $addressSelect.trigger('change'); // Refresh Select2
}

function displayCustomerInfo(customer) {
    const customerDetails = $('#customerDetails');
    const customerCustomFields = $('#customerCustomFields');
    
    // Basic customer details
    customerDetails.html(`
        <div class=\"detail-row\">
            <strong>Name:</strong> ${customer.first_name} ${customer.last_name}
        </div>
        <div class=\"detail-row\">
            <strong>Email:</strong> ${customer.email}
        </div>
        <div class=\"detail-row\">
            <strong>Phone:</strong> ${customer.phone || 'N/A'}
        </div>
        <div class=\"detail-row\">
            <strong>Company:</strong> ${customer.company || 'N/A'}
        </div>
        <div class=\"detail-row\">
            <strong>Group ID:</strong> ${customer.customer_group_id || 'Default'}
        </div>
    `);
    
    // Custom fields
    let customFieldsHtml = '';
    if (customer.form_fields && customer.form_fields.length > 0) {
        customer.form_fields.forEach(field => {
            customFieldsHtml += `
                <div class=\"detail-row\">
                    <strong>${field.name}:</strong> ${field.value || 'N/A'}
                </div>
            `;
        });
    } else {
        customFieldsHtml = '<div class=\"detail-row\">No custom fields</div>';
    }
    customerCustomFields.html(customFieldsHtml);
    
    $('#customerInfo').show();
    
    // Show pricing info if available
    if (customerPricing && customerPricing.has_custom_pricing) {
        const pricingInfo = `
            <div class=\"detail-row pricing-info\">
                <strong>Pricing:</strong> 
                <span class=\"custom-pricing\">Custom pricing active</span>
                <br><small>${customerPricing.price_lists ? customerPricing.price_lists.length + ' price list(s)' : ''}</small>
            </div>
        `;
        customerDetails.append(pricingInfo);
    }
}

function showAddressSection() {
    $('#addressSection').show();
}

/**
 * MISSING FUNCTION ADDED: Display addresses for customer selection
 * @param {Array} addresses Array of customer addresses
 */
function displayAddresses(addresses) {
    const addressList = $('#addressList');
    addressList.empty();
    
    if (!addresses || addresses.length === 0) {
        addressList.html('<div class="no-addresses">No addresses found for this customer</div>');
        return;
    }
    
    console.log('Displaying', addresses.length, 'addresses');
    
    addresses.forEach(address => {
        const addressCard = $(`
            <div class="address-card" data-address-id="${address.id}" onclick="handleAddressSelection(${address.id})">
                <div class="address-header">
                    <h5>${address.first_name} ${address.last_name}</h5>
                    ${address.company ? `<small class="company">${address.company}</small>` : ''}
                </div>
                <div class="address-details">
                    <div class="address-line">${address.address1 || address.street_1 || ''}</div>
                    ${(address.address2 || address.street_2) ? `<div class="address-line">${address.address2 || address.street_2}</div>` : ''}
                    <div class="address-line">${address.city}, ${address.state || address.state_or_province || ''} ${address.zip || address.postal_code || ''}</div>
                    <div class="address-line">${address.country || address.country_iso2 || ''}</div>
                    ${address.phone ? `<div class="address-line"><i class="fas fa-phone"></i> ${address.phone}</div>` : ''}
                </div>
                ${address.form_fields && address.form_fields.length > 0 ? `
                    <div class="custom-fields">
                        <small><i class="fas fa-info-circle"></i> ${address.form_fields.length} custom field(s)</small>
                    </div>
                ` : ''}
                <div class="select-btn">
                    <button class="btn btn-primary btn-sm">Select Address</button>
                </div>
            </div>
        `);
        
        // Store address data on the element
        addressCard.data('address', address);
        addressList.append(addressCard);
    });
}

/**
 * MISSING FUNCTION ADDED: Handle address selection
 * @param {number} addressId ID of selected address
 */
async function handleAddressSelection(addressId) {
    try {
        const response = await $.post(window.location.href, {
            action: 'select_address',
            address_id: addressId
        });
        
        console.log('Address selection response:', response);
        
        if (response.success) {
            currentAddress = response.selected_address;
            
            // Update address display
            $('.address-card').removeClass('selected');
            $(`.address-card[data-address-id="${addressId}"]`).addClass('selected');
            
            // Update status
            updateAddressStatus(true);
            
            // Show address summary
            displayAddressSummary(currentAddress);
            
            // Update account section
            updateAccountSection();
            
            // Check if requirements are met
            checkRequirements();
            
        } else {
            showError('Failed to select address: ' + response.error);
        }
    } catch (error) {
        showError('Error selecting address: ' + error.message);
    }
}

/**
 * Display selected address summary
 * @param {Object} address Selected address object
 */
function displayAddressSummary(address) {
    const summaryAddress = $('#summaryAddress');
    const addressSummary = $('#addressSummary');
    
    if (address) {
        const summary = `${address.first_name} ${address.last_name}, ${address.address1 || address.street_1}, ${address.city}`;
        summaryAddress.text(summary);
        addressSummary.show();
        
        // Collapse address list after selection
        $('#addressContent').hide();
        $('#expandAddressBtn').show();
    } else {
        addressSummary.hide();
    }
}

/**
 * Expand/collapse address section
 */
function expandAddressSection() {
    const content = $('#addressContent');
    const button = $('#expandAddressBtn');
    
    if (content.is(':visible')) {
        content.hide();
        button.find('i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
    } else {
        content.show();
        button.find('i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
    }
}

/**
 * Update address status indicator
 * @param {boolean} selected Whether address is selected
 */
function updateAddressStatus(selected) {
    const status = $('#addressStatus .status-text');
    const requireAddress = $('#requireAddress');
    
    if (selected) {
        status.html('<i class="fas fa-check-circle success"></i> Address Selected');
        if (requireAddress.length) {
            requireAddress.html('<i class="fas fa-check-circle success"></i><span>Address Selected</span>');
        }
    } else {
        status.text('Please select an address');
        if (requireAddress.length) {
            requireAddress.html('<i class="fas fa-times-circle"></i><span>Address Selected</span>');
        }
    }
}

/**
 * Update account section with customer and address details
 */
function updateAccountSection() {
    if (currentCustomer && currentAddress) {
        // Customer details
        $('#accountCustomerDetails').html(`
            <div class="detail-item">
                <strong>Name:</strong> ${currentCustomer.first_name} ${currentCustomer.last_name}
            </div>
            <div class="detail-item">
                <strong>Email:</strong> ${currentCustomer.email}
            </div>
            <div class="detail-item">
                <strong>Company:</strong> ${currentCustomer.company || 'N/A'}
            </div>
        `);
        
        // Customer custom fields
        let customerFields = '';
        if (currentCustomer.form_fields && currentCustomer.form_fields.length > 0) {
            currentCustomer.form_fields.forEach(field => {
                customerFields += `<div class="detail-item"><strong>${field.name}:</strong> ${field.value || 'N/A'}</div>`;
            });
        } else {
            customerFields = '<div class="detail-item">No custom fields</div>';
        }
        $('#accountCustomFields').html(customerFields);
        
        // Address custom fields
        let addressFields = '';
        if (currentAddress.form_fields && currentAddress.form_fields.length > 0) {
            currentAddress.form_fields.forEach(field => {
                addressFields += `<div class="detail-item"><strong>${field.name}:</strong> ${field.value || 'N/A'}</div>`;
            });
        } else {
            addressFields = '<div class="detail-item">No address custom fields</div>';
        }
        $('#accountAddressFields').html(addressFields);
        
        $('#accountSection').show();
    }
}

/**
 * Toggle account section visibility
 */
function toggleAccountSection() {
    const content = $('#accountContent');
    const toggleText = $('#accountToggleText');
    
    if (content.is(':visible')) {
        content.hide();
        toggleText.text('Show');
    } else {
        content.show();
        toggleText.text('Hide');
    }
}

function updateCustomerStatus(selected) {
    const status = $('#customerStatus .status-text');
    const requireCustomer = $('#requireCustomer');
    
    if (selected) {
        status.html('<i class=\"fas fa-check-circle success\"></i> Customer Selected');
        if (requireCustomer.length) {
            requireCustomer.html('<i class=\"fas fa-check-circle success\"></i><span>Customer Selected</span>');
        }
    } else {
        status.text('Please select a customer');
        if (requireCustomer.length) {
            requireCustomer.html('<i class=\"fas fa-times-circle\"></i><span>Customer Selected</span>');
        }
    }
}

// Address functions
function displayAddresses(addresses) {
    const addressList = $('#addressList');
    addressList.empty();
    
    if (!addresses || addresses.length === 0) {
        addressList.html('<div class="no-addresses">No addresses found for this customer</div>');
        return;
    }
    
    // Add instruction banner
    addressList.append(`
        <div class="address-instruction">
            <i class="fas fa-info-circle"></i>
            <strong>Please click on an address below to select it before creating a cart</strong>
        </div>
    `);
    
    addresses.forEach(address => {
        const addressCard = $(`
            <div class="address-card" data-address-id="${address.id}">
                <div class="address-content">
                    <div class="address-type">${address.address_type || 'Address'}</div>
                    <div class="address-details">
                        <div class="address-line">${address.first_name} ${address.last_name}</div>
                        <div class="address-line">${address.address1}</div>
                        ${address.address2 ? `<div class="address-line">${address.address2}</div>` : ''}
                        <div class="address-line">${address.city}, ${address.state} ${address.zip}</div>
                        <div class="address-line">${address.country}</div>
                        ${address.phone ? `<div class="address-line">Phone: ${address.phone}</div>` : ''}
                    </div>
                    ${address.form_fields && address.form_fields.length > 0 ? `
                        <div class="address-custom-fields">
                            <h6>Custom Fields:</h6>
                            ${address.form_fields.map(field => 
                                `<div class="custom-field"><strong>${field.name}:</strong> ${field.value || 'N/A'}</div>`
                            ).join('')}
                        </div>
                    ` : ''}
                </div>
                <div class="address-actions">
                    <i class="fas fa-check-circle selection-icon"></i>
                </div>
            </div>
        `);
        
        addressCard.on('click', function() {
            selectAddress(address);
        });
        
        addressList.append(addressCard);
    });
}

function selectAddress(address) {
    // Remove previous selection
    $('.address-card').removeClass('selected');
    
    // Mark current selection
    $(`.address-card[data-address-id="${address.id}"]`).addClass('selected');
    
    // Handle address selection via AJAX
    handleAddressSelectionAjax(address.id);
}

async function handleAddressSelectionAjax(addressId) {
    try {
        const response = await $.post(window.location.href, {
            action: 'select_address',
            address_id: addressId
        });
        
        console.log('Address selection response:', response);
        if (response.success) {
            currentAddress = response.selected_address;
            showAccountInformation();
            updateAddressStatus(true);
            updateAddressSummary(currentAddress);
            checkRequirements();
            
            // Auto-minimize after 2 seconds
            setTimeout(() => {
                minimizeAddressSection();
            }, 2000);
        } else {
            showError('Failed to select address: ' + response.error);
        }
    } catch (error) {
        showError('Error selecting address: ' + error.message);
    }
}

async function handleAddressSelection(data) {
    const addressId = data.id;
    const address = $('#addressSelect').find(`option[value=\"${addressId}\"]`).data('address');
    
    try {
        const response = await $.post(window.location.href, {
            action: 'select_address',
            address_id: addressId
        });
        
        if (response.success) {
            currentAddress = response.selected_address;
            displayAddressInfo(currentAddress);
            showAccountInformation();
            updateAddressStatus(true);
            checkRequirements();
            
            // Auto-minimize after 2 seconds
            setTimeout(() => {
                minimizeAddressSection();
            }, 2000);
        } else {
            showError('Failed to select address: ' + response.error);
        }
    } catch (error) {
        showError('Error selecting address: ' + error.message);
    }
}

function displayAddressInfo(address) {
    const addressDetails = $('#addressDetails');
    const addressCustomFields = $('#addressCustomFields');
    
    // Basic address details
    addressDetails.html(`
        <div class=\"detail-row\">
            <strong>Name:</strong> ${address.first_name} ${address.last_name}
        </div>
        <div class=\"detail-row\">
            <strong>Address:</strong> ${address.address1}
        </div>
        ${address.address2 ? `<div class=\"detail-row\"><strong>Address 2:</strong> ${address.address2}</div>` : ''}
        <div class=\"detail-row\">
            <strong>City:</strong> ${address.city}, ${address.state_or_province} ${address.postal_code}
        </div>
        <div class=\"detail-row\">
            <strong>Country:</strong> ${address.country}
        </div>
        <div class=\"detail-row\">
            <strong>Phone:</strong> ${address.phone || 'N/A'}
        </div>
    `);
    
    // Address custom fields
    let customFieldsHtml = '';
    if (address.form_fields && address.form_fields.length > 0) {
        address.form_fields.forEach(field => {
            customFieldsHtml += `
                <div class=\"detail-row\">
                    <strong>${field.name}:</strong> ${field.value || 'N/A'}
                </div>
            `;
        });
    } else {
        customFieldsHtml = '<div class=\"detail-row\">No custom fields</div>';
    }
    addressCustomFields.html(customFieldsHtml);
    
    $('#selectedAddressInfo').show();
    
    // Update summary
    const summaryText = `${address.first_name} ${address.last_name}, ${address.address1}, ${address.city}`;
    $('#summaryAddress').text(summaryText);
}

function showAccountInformation() {
    if (!currentCustomer || !currentAddress) return;
    
    // Customer details
    $('#accountCustomerDetails').html(`
        <div class=\"detail-row\">
            <strong>Customer ID:</strong> ${currentCustomer.id}
        </div>
        <div class=\"detail-row\">
            <strong>Name:</strong> ${currentCustomer.first_name} ${currentCustomer.last_name}
        </div>
        <div class=\"detail-row\">
            <strong>Email:</strong> ${currentCustomer.email}
        </div>
        <div class=\"detail-row\">
            <strong>Group ID:</strong> ${currentCustomer.customer_group_id || 'Default'}
        </div>
        <div class=\"detail-row\">
            <strong>Date Created:</strong> ${new Date(currentCustomer.date_created).toLocaleDateString()}
        </div>
    `);
    
    // Customer custom fields
    let customerCustomFields = '';
    if (currentCustomer.form_fields && currentCustomer.form_fields.length > 0) {
        currentCustomer.form_fields.forEach(field => {
            customerCustomFields += `
                <div class=\"detail-row\">
                    <strong>${field.name}:</strong> ${field.value || 'N/A'}
                </div>
            `;
        });
    } else {
        customerCustomFields = '<div class=\"detail-row\">No custom fields</div>';
    }
    $('#accountCustomFields').html(customerCustomFields);
    
    // Address custom fields
    let addressCustomFields = '';
    if (currentAddress.form_fields && currentAddress.form_fields.length > 0) {
        currentAddress.form_fields.forEach(field => {
            addressCustomFields += `
                <div class=\"detail-row\">
                    <strong>${field.name}:</strong> ${field.value || 'N/A'}
                </div>
            `;
        });
    } else {
        addressCustomFields = '<div class=\"detail-row\">No address custom fields</div>';
    }
    $('#accountAddressFields').html(addressCustomFields);
    
    $('#accountSection').show();
}

function minimizeAddressSection() {
    const section = $('#addressSection');
    const content = $('#addressContent');
    const summary = $('#addressSummary');
    const expandBtn = $('#expandAddressBtn');
    
    content.hide();
    summary.show();
    expandBtn.show();
    section.addClass('minimized');
}

function expandAddressSection() {
    const section = $('#addressSection');
    const content = $('#addressContent');
    const summary = $('#addressSummary');
    const expandBtn = $('#expandAddressBtn');
    
    content.show();
    summary.hide();
    expandBtn.hide();
    section.removeClass('minimized');
}

function updateAddressSummary(address) {
    const summaryText = `${address.first_name} ${address.last_name}, ${address.address1}, ${address.city}`;
    $('#summaryAddress').text(summaryText);
    $('#addressSummary').show();
}

function updateAddressStatus(selected) {
    const status = $('#addressStatus .status-text');
    const requireAddress = $('#requireAddress');
    
    if (selected) {
        status.html('<i class=\"fas fa-check-circle success\"></i> Address Selected');
        if (requireAddress.length) {
            requireAddress.html('<i class=\"fas fa-check-circle success\"></i><span>Address Selected</span>');
        }
    } else {
        status.text('Please select an address');
        if (requireAddress.length) {
            requireAddress.html('<i class=\"fas fa-times-circle\"></i><span>Address Selected</span>');
        }
    }
}

function toggleAccountSection() {
    const content = $('#accountContent');
    const toggleText = $('#accountToggleText');
    
    if (content.is(':visible')) {
        content.hide();
        toggleText.text('Show');
    } else {
        content.show();
        toggleText.text('Hide');
    }
}

// Requirements checking
function checkRequirements() {
    const hasCustomer = currentCustomer !== null;
    const hasAddress = currentAddress !== null;
    requirementsMet = hasCustomer && hasAddress;
    
    console.log('Requirements check - Customer:', hasCustomer, 'Address:', hasAddress, 'Met:', requirementsMet);
    
    const lockOverlay = $('#lockOverlay');
    const container = $('#productsCartContainer');
    
    if (requirementsMet) {
        lockOverlay.hide();
        container.addClass('unlocked');
        
        // Enable cart creation buttons
        $('#createDraftBtn, #createManualBtn').prop('disabled', false);
        
        refreshProducts(); // Auto-load products when requirements are met
    } else {
        lockOverlay.show();
        container.removeClass('unlocked');
        
        // Disable cart creation buttons
        $('#createDraftBtn, #createManualBtn').prop('disabled', true);
    }
}

// Product functions with search and pagination
let currentProductPage = 1;
let totalProductPages = 1;
let productSearchTerm = '';

async function refreshProducts(page = 1, search = '') {
    if (!requirementsMet) {
        showError('Please select customer and address first');
        return;
    }
    
    try {
    const response = await $.post(window.location.href, {
    action: 'search_products',
    search: search,
    page: page
    });
    
    console.log('Refresh products response:', response); // Debug log
    if (response.success) {
    products = response.data?.data || response.data || [];
    currentProductPage = page;
    
    // Better pagination calculation
            const metaData = response.data?.meta || response.meta || {};
            totalProductPages = metaData.pagination?.total_pages || Math.ceil((metaData.pagination?.total || products.length) / 20) || 1;
            productSearchTerm = search;
            
            console.log('Products loaded:', products.length); // Debug log
            displayProducts();
            updateProductPagination();
            
            // Get customer pricing for products
            if (currentCustomer && products.length > 0) {
                await updateProductPricing();
            }
        } else {
            showError('Failed to load products: ' + response.error);
        }
    } catch (error) {
        showError('Error loading products: ' + error.message);
    }
}

function searchProducts() {
    const searchInput = $('#productSearch');
    const searchTerm = searchInput.val().trim();
    refreshProducts(1, searchTerm);
}

function clearProductSearch() {
    $('#productSearch').val('');
    refreshProducts(1, '');
}

function updateProductPagination() {
    const paginationContainer = $('#productPagination');
    paginationContainer.empty();
    
    // Always show pagination info, even with 1 page
    let paginationHTML = `<div class="pagination-info">Page ${currentProductPage} of ${totalProductPages} (${products.length} products on this page)</div>`;
    
    if (totalProductPages <= 1) {
        paginationContainer.html(paginationHTML);
        return;
    }
    
    paginationHTML = '<div class="pagination">';
    
    // Previous button
    if (currentProductPage > 1) {
        paginationHTML += `<button class="btn btn-sm btn-secondary" onclick="refreshProducts(${currentProductPage - 1}, '${productSearchTerm}')">
            <i class="fas fa-chevron-left"></i> Previous
        </button>`;
    }
    
    // Page numbers
    const startPage = Math.max(1, currentProductPage - 2);
    const endPage = Math.min(totalProductPages, startPage + 4);
    
    for (let i = startPage; i <= endPage; i++) {
        const isActive = i === currentProductPage;
        paginationHTML += `<button class="btn btn-sm ${isActive ? 'btn-primary' : 'btn-secondary'}" 
            onclick="refreshProducts(${i}, '${productSearchTerm}')">${i}</button>`;
    }
    
    // Next button
    if (currentProductPage < totalProductPages) {
        paginationHTML += `<button class="btn btn-sm btn-secondary" onclick="refreshProducts(${currentProductPage + 1}, '${productSearchTerm}')">
            Next <i class="fas fa-chevron-right"></i>
        </button>`;
    }
    
    paginationHTML += '</div>';
    paginationHTML += `<div class="pagination-info">Page ${currentProductPage} of ${totalProductPages} (${products.length} products on this page)</div>`;
    
    paginationContainer.html(paginationHTML);
}

async function updateProductPricing() {
    if (!currentCustomer || products.length === 0) return;

    try {
        const productIds = products.map(p => p.id);
        console.log('🎯 Requesting pricing for products:', productIds);

        // Log the request payload
        const requestData = {
            action: 'get_customer_pricing',
            product_ids: productIds
        };
        console.log('📋 Request payload:', requestData);

        const response = await $.ajax({
            url: window.location.href,
            method: 'POST',
            data: requestData,
            dataType: 'json'
        });

        console.log('💰 Customer pricing response:', response);

        if (response && response.success) {
            console.log('✅ Pricing data received for', Object.keys(response.data).length, 'products');

            products.forEach(product => {
                if (response.data[product.id]) {
                    product.customer_pricing = response.data[product.id];
                    console.log(`💲 Updated pricing for product ${product.id}:`, product.customer_pricing);

                    if (product.display_variants && product.customer_pricing.has_custom_price) {
                        product.display_variants.forEach(variant => {
                            variant.customer_price = product.customer_pricing.effective_price;
                            console.log(`📊 Applied product price to variant ${variant.variant_id}:`, variant.customer_price);
                        });
                    }
                }
            });
            displayProducts();
        } else {
            console.warn('❌ Pricing request failed or returned no success flag:', response);
            if (response && response.error) {
                console.error('📋 Server error:', response.error);
            }
        }
    } catch (error) {
        console.error('💥 Error updating product pricing:', error);
        console.error('📋 Full error object:', error);
    }
}

function displayProducts() {
    const productList = $('#productList');
    productList.empty();
    
    if (!products || products.length === 0) {
        productList.html('<div class=\"no-products\">No products found</div>');
        return;
    }
    
    // Create table
    const table = $('<table class=\"products-table\"></table>');
    
    // Table header
    const thead = $(`
        <thead>
            <tr>
                <th>Image</th>
                <th>Product</th>
                <th>SKU</th>
                <th>Catalog Price</th>
                <th>Your Price</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
    `);
    table.append(thead);
    
    // Table body
    const tbody = $('<tbody></tbody>');
    
    products.forEach(product => {
        const imageUrl = product.images && product.images.length > 0 
            ? product.images[0].url_thumbnail 
            : 'https://via.placeholder.com/60x60?text=No+Image';
        
        const hasVariants = product.has_variants && product.display_variants && product.display_variants.length > 1;
        const catalogPrice = parseFloat(product.price || product.calculated_price || 0);
        
        // Get customer pricing
        let customerPrice = catalogPrice;
        let hasCustomPrice = false;
        let savings = 0;
        
        if (product.customer_pricing && product.customer_pricing.has_custom_price) {
            customerPrice = parseFloat(product.customer_pricing.effective_price);
            hasCustomPrice = true;
            savings = catalogPrice - customerPrice;
        }
        
        const row = $(`
            <tr class=\"product-row\">
                <td class=\"product-image-cell\">
                    <img src=\"${imageUrl}\" alt=\"${product.name}\" class=\"product-thumbnail\" 
                         onerror=\"this.src='https://via.placeholder.com/60x60?text=No+Image'\">
                    ${hasVariants ? '<span class=\"variant-badge-small\">Variants</span>' : ''}
                </td>
                <td class=\"product-info-cell\">
                    <div class=\"product-name\">${product.name}</div>
                    <div class=\"product-description\">${product.description ? product.description.substring(0, 100) + '...' : ''}</div>
                    ${hasVariants ? '<div class=\"variant-note\">Multiple options available</div>' : ''}
                </td>
                <td class=\"product-sku\">${product.sku || 'N/A'}</td>
                <td class=\"catalog-price\">
                    <span class=\"price-amount\">£${catalogPrice.toFixed(2)}</span>
                </td>
                <td class=\"customer-price\">
                    <span class=\"price-amount ${hasCustomPrice ? 'custom-price' : ''}\">
                        £${customerPrice.toFixed(2)}
                    </span>
                    ${hasCustomPrice ? `<div class=\"savings\">Save £${savings.toFixed(2)}</div>` : ''}
                    ${hasCustomPrice ? '<div class=\"price-label\">Your Price</div>' : ''}
                </td>
                <td class=\"stock-cell\">
                    <span class=\"stock-level ${product.inventory_level > 0 ? 'in-stock' : 'out-of-stock'}\">
                        ${product.inventory_level || 0}
                    </span>
                </td>
                <td class=\"actions-cell\">
                    ${hasVariants ? 
                        `<button class=\"btn btn-primary btn-sm\" onclick=\"showVariantSelector(${product.id})\">
                            <i class=\"fas fa-list\"></i> Select Option
                        </button>` :
                        (product.inventory_level > 0 ? 
                            `<button class=\"btn btn-primary btn-sm\" onclick=\"addToCart(${product.id})\">
                                <i class=\"fas fa-plus\"></i> Add to Cart
                            </button>` :
                            `<button class=\"btn btn-secondary btn-sm\" disabled title=\"Out of Stock\">
                                <i class=\"fas fa-times\"></i> Out of Stock
                            </button>`
                        )
                    }
                </td>
            </tr>
        `);
        
        tbody.append(row);
    });
    
    table.append(tbody);
    productList.append(table);
}

function showVariantSelector(productId) {
    const product = products.find(p => p.id === productId);
    if (!product || !product.display_variants) return;
    
    const modalTitle = $('#modalTitle');
    const modalBody = $('#modalBody');
    
    modalTitle.text('Select Product Option');
    
    // Check if any variants are in stock
    const hasStockVariants = product.display_variants.some(variant => (variant.inventory_level || 0) > 0);
    
    let variantHTML = `
        <div class=\"variant-selector\">
            <h4>${product.name}</h4>
            ${!hasStockVariants ? '<div class=\"alert alert-warning\"><i class=\"fas fa-exclamation-triangle\"></i> All variants are currently out of stock</div>' : ''}
            <div class=\"variant-table-container\">
                <table class=\"variant-table\">
                    <thead>
                        <tr>
                            <th>Option</th>
                            <th>SKU</th>
                            <th>Catalog Price</th>
                            <th>Your Price</th>
                            <th>Stock</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
    `;
    
    product.display_variants.forEach(variant => {
        const catalogPrice = parseFloat(variant.price || product.price || 0);
        const stockLevel = variant.inventory_level || 0;
        const sku = variant.sku || 'N/A';
        const isInStock = stockLevel > 0;
        
        // Calculate customer price
        let customerPrice = catalogPrice;
        let hasCustomPrice = false;
        
        if (product.customer_pricing && product.customer_pricing.has_custom_price) {
            if (variant.customer_price) {
                customerPrice = parseFloat(variant.customer_price);
            } else {
                // Apply the discount percentage from product to variant
                const baseProductPrice = parseFloat(product.price || product.calculated_price || 0);
                const effectiveProductPrice = parseFloat(product.customer_pricing.effective_price);
                if (baseProductPrice > 0) {
                    const discountPercentage = 1 - (effectiveProductPrice / baseProductPrice);
                    customerPrice = catalogPrice * (1 - discountPercentage);
                }
            }
            hasCustomPrice = Math.abs(customerPrice - catalogPrice) > 0.01;
        }
        
        const savings = catalogPrice - customerPrice;
        
        let optionText = 'Default Option';
        if (variant.options && variant.options.length > 0) {
            optionText = variant.options.map(opt => `${opt.name}: ${opt.value}`).join(', ');
        }
        
        variantHTML += `
            <tr class=\"variant-row ${!isInStock ? 'out-of-stock' : ''}\">
                <td class=\"variant-name\">${optionText}</td>
                <td class=\"variant-sku\">${sku}</td>
                <td class=\"catalog-price\">£${catalogPrice.toFixed(2)}</td>
                <td class=\"customer-price\">
                    <span class=\"price-amount ${hasCustomPrice ? 'custom-price' : ''}\">
                        £${customerPrice.toFixed(2)}
                    </span>
                    ${hasCustomPrice ? `<div class=\"savings\">Save £${savings.toFixed(2)}</div>` : ''}
                </td>
                <td class=\"stock-level ${isInStock ? 'in-stock' : 'out-of-stock'}\">
                    ${stockLevel}
                </td>
                <td class=\"action-cell\">
                    ${isInStock ? 
                        `<button class=\"btn btn-primary btn-sm\" onclick=\"addVariantToCart(${productId}, ${variant.variant_id})\">
                            <i class=\"fas fa-plus\"></i> Add to Cart
                        </button>` :
                        `<button class=\"btn btn-secondary btn-sm\" disabled title=\"Out of Stock\">
                            <i class=\"fas fa-times\"></i> Out of Stock
                        </button>`
                    }
                </td>
            </tr>
        `;
    });
    
    variantHTML += `
                    </tbody>
                </table>
            </div>
        </div>
    `;
    
    modalBody.html(variantHTML);
    $('#resultsModal').show();
}

function addToCart(productId, variantId = null) {
    const product = products.find(p => p.id === productId);
    if (!product) return;
    
    let selectedVariant = null;
    let price = parseFloat(product.price || product.calculated_price || 0);
    let sku = product.sku || '';
    let name = product.name;
    let stockLevel = product.inventory_level || 0;
    
    // Use customer pricing if available
    if (product.customer_pricing && product.customer_pricing.has_custom_price) {
        price = parseFloat(product.customer_pricing.effective_price);
    }
    
    if (variantId) {
        selectedVariant = product.display_variants.find(v => v.variant_id === variantId);
        if (selectedVariant) {
            // Check variant stock level
            stockLevel = selectedVariant.inventory_level || 0;
            
            // If out of stock, show error and return
            if (stockLevel <= 0) {
                showError('This variant is currently out of stock');
                return;
            }
            
            let variantPrice = parseFloat(selectedVariant.price || price);
            
            // Apply customer pricing if available for variants
            if (product.customer_pricing && product.customer_pricing.has_custom_price) {
                if (selectedVariant.customer_price) {
                    variantPrice = parseFloat(selectedVariant.customer_price);
                } else {
                    // Apply the discount percentage from product to variant
                    const baseProductPrice = parseFloat(product.price || product.calculated_price || 0);
                    const effectiveProductPrice = parseFloat(product.customer_pricing.effective_price);
                    if (baseProductPrice > 0) {
                        const discountPercentage = 1 - (effectiveProductPrice / baseProductPrice);
                        variantPrice = parseFloat(selectedVariant.price || price) * (1 - discountPercentage);
                    }
                }
            }
            
            price = variantPrice;
            sku = selectedVariant.sku || sku;
            
            // Add variant options to name
            if (selectedVariant.options && selectedVariant.options.length > 0) {
                const options = selectedVariant.options.map(opt => opt.value).join(', ');
                name += ` (${options})`;
            }
        }
    } else {
        // Check product stock level for non-variant products
        if (stockLevel <= 0) {
            showError('This product is currently out of stock');
            return;
        }
    }
    
    // Check if item already exists in cart
    const existingItem = cart.find(item => 
        item.product_id === productId && 
        (item.variant_id || null) === (variantId || null)
    );
    
    if (existingItem) {
        // Check if adding one more would exceed stock
        if (existingItem.quantity >= stockLevel) {
            showError(`Cannot add more items. Only ${stockLevel} in stock.`);
            return;
        }
        existingItem.quantity += 1;
    } else {
        cart.push({
            product_id: productId,
            variant_id: variantId,
            name: name,
            sku: sku,
            price: price,
            quantity: 1,
            stock_level: stockLevel
        });
    }
    
    displayCart();
    closeModal();
}

function addVariantToCart(productId, variantId) {
    addToCart(productId, variantId);
}

// Cart functions using original system
function displayCart() {
    const cartItems = $('#cartItems');
    cartItems.empty();
    
    if (cart.length === 0) {
        cartItems.html('<div class=\"empty-cart\">Cart is empty</div>');
        updateCartTotals();
        return;
    }
    
    cart.forEach((item, index) => {
        const cartItem = $(`
            <div class=\"cart-item\">
                <div class=\"item-info\">
                    <div class=\"item-name\">${item.name}</div>
                    <div class=\"item-sku\">SKU: ${item.sku}</div>
                    <div class=\"item-price\">£${item.price.toFixed(2)} each</div>
                </div>
                <div class=\"item-controls\">
                    <div class=\"quantity-controls\">
                        <button class=\"btn btn-sm\" onclick=\"updateQuantity(${index}, -1)\">-</button>
                        <span class=\"quantity\">${item.quantity}</span>
                        <button class=\"btn btn-sm\" onclick=\"updateQuantity(${index}, 1)\">+</button>
                    </div>
                    <div class=\"item-total\">£${(item.price * item.quantity).toFixed(2)}</div>
                    <button class=\"btn btn-danger btn-sm\" onclick=\"removeFromCart(${index})\">
                        <i class=\"fas fa-trash\"></i>
                    </button>
                </div>
            </div>
        `);
        
        cartItems.append(cartItem);
    });
    
    updateCartTotals();
}

function updateQuantity(index, change) {
    if (cart[index]) {
        const newQuantity = cart[index].quantity + change;
        
        if (newQuantity <= 0) {
            cart.splice(index, 1);
        } else if (cart[index].stock_level && newQuantity > cart[index].stock_level) {
            showError(`Cannot add more items. Only ${cart[index].stock_level} in stock.`);
            return;
        } else {
            cart[index].quantity = newQuantity;
        }
        
        displayCart();
    }
}

function removeFromCart(index) {
    cart.splice(index, 1);
    displayCart();
}

function clearCart() {
    cart = [];
    displayCart();
}

function updateCartTotals() {
    const subtotal = cart.reduce((total, item) => total + (item.price * item.quantity), 0);
    const tax = subtotal * 0.08; // 8% tax rate
    const total = subtotal + tax;
    
    $('#cartSubtotal').text('£' + subtotal.toFixed(2));
    $('#cartTax').text('£' + tax.toFixed(2));
    $('#cartTotal').text('£' + total.toFixed(2));
}

// Cart type functions
function updateCartType() {
    const cartType = $('#cartType').val();
    const paymentMethodSection = $('#paymentMethodSection');
    const createDraftBtn = $('#createDraftBtn');
    const createManualBtn = $('#createManualBtn');
    
    if (cartType === 'manual') {
        paymentMethodSection.show();
        createDraftBtn.hide();
        createManualBtn.show();
    } else {
        paymentMethodSection.hide();
        createDraftBtn.show();
        createManualBtn.hide();
    }
}

// Order creation using v5's working two-step approach (FIXED)
async function createCart() {
    // ENHANCED: Double-check requirements before creating cart
    if (!currentCustomer) {
        showError('Please select a customer first');
        return;
    }
    
    if (!currentAddress) {
        showError('Please select an address first');
        return;
    }
    
    if (!requirementsMet) {
        showError('Please select customer and address first');
        return;
    }
    
    if (cart.length === 0) {
        showError('Cart is empty');
        return;
    }
    
    // Add items to session cart using original format
    for (const item of cart) {
        try {
            await $.post(window.location.href, {
                action: 'add_to_cart',
                product_id: item.product_id,
                variant_id: item.variant_id,
                quantity: item.quantity,
                price: item.price
            });
        } catch (error) {
            console.error('Error adding item to session cart:', error);
        }
    }
    
    showLoading();
    
    try {
        // STEP 1: Create cart using v5's working action
        console.log('[V13 DEBUG] Step 1: Creating cart with create_cart_with_redirect');
        const cartResponse = await $.post(window.location.href, {
            action: 'create_cart_with_redirect',
            customer_id: currentCustomer.id
        });
        
        console.log('[V13 DEBUG] Cart creation response:', cartResponse);
        
        if (!cartResponse.success) {
            showError('Failed to create cart: ' + (cartResponse.error || 'Unknown error'));
            return;
        }
        
        const cartData = cartResponse.data;
        const checkoutUrl = cartData.checkout_url || cartData.redirect_url;
        
        if (!checkoutUrl) {
            showError('No checkout URL returned from cart creation');
            return;
        }
        
        console.log('[V13 DEBUG] Checkout URL:', checkoutUrl);
        
        // STEP 2: Generate JWT login token using v5's working approach
        let loginUrl = checkoutUrl; // fallback
        
        try {
            console.log('[V13 DEBUG] Step 2: Generating JWT login token...');
            const jwtResponse = await $.post(window.location.href, {
                action: 'generate_customer_login_token',
                customer_id: currentCustomer.id,
                return_to: checkoutUrl
            });
            
            console.log('[V13 DEBUG] JWT response:', jwtResponse);
            
            if (jwtResponse.success && jwtResponse.data && jwtResponse.data.login_url) {
                loginUrl = jwtResponse.data.login_url;
                console.log('[V13 DEBUG] JWT login URL generated:', loginUrl);
            } else {
                console.warn('[V13 DEBUG] JWT generation failed, using regular checkout URL');
            }
        } catch (jwtError) {
            console.error('[V13 DEBUG] JWT generation error:', jwtError);
        }
        
        // Now use the existing response structure but with our new data
        const response = { success: true, data: cartData };
        response.login_url = loginUrl;
        
        if (response.success) {
            const cartData = response.data;
            const checkoutUrl = cartData.checkout_url || cartData.redirect_url;
            
            // Try to get login URL
            let loginUrl = checkoutUrl;
            if (response.login_url) {
                loginUrl = response.login_url;
            }
            
            // Build metafield information display
            let metafieldInfo = '';
            if (cartData.metafield_added !== undefined) {
                metafieldInfo = `
                    <div class="metafield-section">
                        <h5>📋 Metafield Information:</h5>
                        <p><strong>Address Metafield:</strong> ${cartData.metafield_added ? '✅ Added' : '❌ Failed'}</p>
                        ${cartData.selected_address_id ? `<p><strong>Address ID Stored:</strong> ${cartData.selected_address_id}</p>` : ''}
                        ${cartData.metafield_id ? `<p><strong>Metafield ID:</strong> ${cartData.metafield_id}</p>` : ''}
                        ${cartData.metafield_error ? `<p><strong>Metafield Error:</strong> ${cartData.metafield_error}</p>` : ''}
                        ${cartData.customer_field_updated !== undefined ? `<p><strong>Customer Form Field:</strong> ${cartData.customer_field_updated ? '✅ Updated' : '❌ Failed'}</p>` : ''}
                        ${cartData.customer_field_error ? `<p><strong>Customer Field Error:</strong> ${cartData.customer_field_error}</p>` : ''}
                    </div>
                `;
            }
            
            showResults('Draft Cart Created Successfully!', `
                <div class=\"success-message\">
                    <h4>Cart Created Successfully!</h4>
                    <p><strong>Cart ID:</strong> ${cartData.cart_id}</p>
                    <p><strong>Customer:</strong> ${currentCustomer.first_name} ${currentCustomer.last_name}</p>
                    <p><strong>Address:</strong> ${currentAddress.address1 || currentAddress.street_1}, ${currentAddress.city}</p>
                    
                    ${metafieldInfo}
                    
                    <div class=\"url-section\">
                        <h5>Customer Checkout URL:</h5>
                        <div class=\"url-container\">
                            <input type=\"text\" value=\"${loginUrl}\" readonly onclick=\"this.select()\" class=\"form-control\">
                            <button class=\"btn btn-primary btn-sm\" onclick=\"copyToClipboard('${loginUrl}')\">
                                <i class=\"fas fa-copy\"></i> Copy
                            </button>
                        </div>
                        <p class=\"note\">This URL will log the customer in automatically and take them to their cart.</p>
                    </div>
                </div>
            `);
            
            clearCart();
        } else {
            showError('Failed to create cart: ' + (response.error || 'Unknown error'));
        }
    } catch (error) {
        showError('Error creating cart: ' + error.message);
    } finally {
        hideLoading();
    }
}

async function createManualOrder() {
    // ENHANCED: Double-check requirements before creating order
    if (!currentCustomer) {
        showError('Please select a customer first');
        return;
    }
    
    if (!currentAddress) {
        showError('Please select an address first');
        return;
    }
    
    if (!requirementsMet) {
        showError('Please select customer and address first');
        return;
    }
    
    if (cart.length === 0) {
        showError('Cart is empty');
        return;
    }
    
    const paymentMethod = $('#paymentMethod').val();
    
    // Add items to session cart
    for (const item of cart) {
        try {
            await $.post(window.location.href, {
                action: 'add_to_cart',
                product_id: item.product_id,
                variant_id: item.variant_id,
                quantity: item.quantity,
                price: item.price
            });
        } catch (error) {
            console.error('Error adding item to session cart:', error);
        }
    }
    
    showLoading();
    
    try {
        const response = await $.post(window.location.href, {
            action: 'create_manual_order',
            payment_method: paymentMethod
        });
        
        if (response.success) {
            const order = response.data;
            
            showResults('Manual Order Created Successfully!', `
                <div class=\"success-message\">
                    <h4>Order Created Successfully!</h4>
                    <p><strong>Order ID:</strong> ${order.order_id}</p>
                    <p><strong>Customer:</strong> ${currentCustomer.first_name} ${currentCustomer.last_name}</p>
                    <p><strong>Payment Method:</strong> ${paymentMethod}</p>
                    <p><strong>Total:</strong> £${order.total ? parseFloat(order.total).toFixed(2) : 'N/A'}</p>
                    <p class=\"note\">Order has been created and is ready for fulfillment.</p>
                </div>
            `);
            
            clearCart();
        } else {
            showError('Failed to create manual order: ' + (response.error || 'Unknown error'));
        }
    } catch (error) {
        showError('Error creating manual order: ' + error.message);
    } finally {
        hideLoading();
    }
}

// Fitter Notes functions
function fetchFitterNotes(customerId) {
    $.ajax({
        url: `/api/getCustomerFitterNotes.php?customer_id=${customerId}`,
        method: 'GET',
        success: function(response) {
            if (response.success && response.data) {
                $('#fitterNotes').val(response.data.value);
            } else {
                console.error('Failed to fetch fitter notes:', response.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('Error fetching fitter notes:', error);
        }
    });
}

function saveFitterNotes() {
    const customerId = currentCustomer.id;
    const notes = $('#fitterNotes').val();

    $.ajax({
        url: 'api/updateCustomerFitterNotes.php', // Corrected path
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ customer_id: customerId, notes: notes }),
        success: function(response) {
            if (response.success) {
                alert('Fitter notes saved successfully!');
            } else {
                console.error('Failed to save fitter notes:', response.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('Error saving fitter notes:', error);
        }
    });
}

// Utility functions
function refreshCustomers() {
    $('#customerSelect').val(null).trigger('change');
    // Trigger a search to refresh the dropdown
    $('#customerSelect').select2('open');
}

function clearCustomer() {
    currentCustomer = null;
    currentAddress = null;
    customerPricing = null;
    
    $('#customerInfo').hide();
    $('#addressSection').hide();
    $('#accountSection').hide();
    $('#addressSelect').empty().append('<option value=\"\">Select an address...</option>');
    
    updateCustomerStatus(false);
    updateAddressStatus(false);
    checkRequirements();
}

function resetPOS() {
    // Clear all selections
    clearCustomer();
    cart = [];
    products = [];
    requirementsMet = false;
    
    // Reset UI
    $('#customerSelect').val(null).trigger('change');
    displayCart();
    checkRequirements();
    
    // Reset cart type
    $('#cartType').val('draft');
    updateCartType();
}

function showLoading() {
    $('#loadingOverlay').show();
}

function hideLoading() {
    $('#loadingOverlay').hide();
}

function showError(message) {
    showResults('Error', `<div class=\"error-message\">${message}</div>`);
}

function showResults(title, content) {
    $('#modalTitle').text(title);
    $('#modalBody').html(content);
    $('#resultsModal').show();
}

function closeModal() {
    $('#resultsModal').hide();
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        alert('URL copied to clipboard!');
    }).catch(() => {
        alert('Failed to copy URL. Please copy manually.');
    });
}

// Make functions globally available
window.handleCustomerSelection = handleCustomerSelection;
window.handleAddressSelection = handleAddressSelection;
window.refreshCustomers = refreshCustomers;
window.refreshProducts = refreshProducts;
window.addToCart = addToCart;
window.addVariantToCart = addVariantToCart;
window.showVariantSelector = showVariantSelector;
window.updateQuantity = updateQuantity;
window.removeFromCart = removeFromCart;
window.clearCart = clearCart;
window.updateCartType = updateCartType;
window.createCart = createCart;
window.createManualOrder = createManualOrder;
window.resetPOS = resetPOS;
window.closeModal = closeModal;
window.copyToClipboard = copyToClipboard;
window.expandAddressSection = expandAddressSection;
window.toggleAccountSection = toggleAccountSection;