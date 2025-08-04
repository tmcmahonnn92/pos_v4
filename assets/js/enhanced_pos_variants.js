/**
 * Enhanced BigCommerce POS System JavaScript with Product Variants Support
 * Extends the existing POS system to handle product variations (sizes, colors, etc.)
 * Load this file AFTER pos.js to enhance its functionality
 */

// Additional global variables for variants
let productVariants = {};
let selectedVariants = {};

console.log('🚀 Loading Enhanced POS Variants System...');

/**
 * Enhanced display products function with variant support
 * This replaces the original displayProducts function
 */
function displayProducts(products) {
    const tbody = document.getElementById('productTableBody');

    if (!products || products.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" style="text-align: center; padding: 20px;">No products found</td></tr>';
        return;
    }

    let html = '';
    products.forEach(product => {
        const image = (product.images && product.images.length > 0) 
            ? product.images[0].url_thumbnail 
            : 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTAiIGhlaWdodD0iNTAiIHZpZXdCb3g9IjAgMCA1MCA1MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjUwIiBoZWlnaHQ9IjUwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik0yNSAxNUMxOS40NzcgMTUgMTUgMTkuNDc3IDE1IDI1QzE1IDMwLjUyMyAxOS40NzcgMzUgMjUgMzVDMzAuNTIzIDM1IDM1IDMwLjUyMyAzNSAyNUMzNSAxOS40NzcgMzAuNTIzIDE1IDI1IDE1WiIgZmlsbD0iI0Q5RERFNiIvPgo8cGF0aCBkPSJNMjAgMjJIMzBWMjhIMjBWMjJaIiBmaWxsPSIjQTFBMUFBIi8+CjxwYXRoIGQ9Ik0yMiAyNEgyOFYyNkgyMlYyNFoiIGZpbGw9IiNGRkZGRkYiLz4KPC9zdmc+';
        
        const basePrice = parseFloat(product.price || 0).toFixed(2);
        const hasVariants = product.has_variants && product.display_variants && product.display_variants.length > 1;
        
        // Store variant information
        if (hasVariants) {
            productVariants[product.id] = product.display_variants;
        }
        
        // Calculate stock levels
        let totalStock = 0;
        let minStock = Infinity;
        let maxStock = 0;
        
        if (hasVariants) {
            product.display_variants.forEach(variant => {
                const stock = variant.inventory_level || 0;
                totalStock += stock;
                minStock = Math.min(minStock, stock);
                maxStock = Math.max(maxStock, stock);
            });
        } else {
            totalStock = product.inventory_level || 0;
            minStock = maxStock = totalStock;
        }
        
        const stockClass = getStockClass(minStock);
        const stockText = hasVariants 
            ? (minStock === maxStock ? `${totalStock}` : `${minStock}-${maxStock} (${totalStock} total)`)
            : (totalStock === 0 ? 'Out of Stock' : totalStock);

        html += `<tr data-product-id="${product.id}">`;
        html += `<td><img src="${image}" alt="Product Image" style="width: 50px; height: 50px; object-fit: cover;" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNTAiIGhlaWdodD0iNTAiIHZpZXdCb3g9IjAgMCA1MCA1MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjUwIiBoZWlnaHQ9IjUwIiBmaWxsPSIjRjNGNEY2Ii8+CjxwYXRoIGQ9Ik0yNSAxNUMxOS40NzcgMTUgMTUgMTkuNDc3IDE1IDI1QzE1IDMwLjUyMyAxOS40NzcgMzUgMjUgMzVDMzAuNTIzIDM1IDM1IDMwLjUyMyAzNSAyNUMzNSAxOS40NzcgMzAuNTIzIDE1IDI1IDE1WiIgZmlsbD0iI0Q5RERFNiIvPgo8cGF0aCBkPSJNMjAgMjJIMzBWMjhIMjBWMjJaIiBmaWxsPSIjQTFBMUFBIi8+CjxwYXRoIGQ9Ik0yMiAyNEgyOFYyNkgyMlYyNFoiIGZpbGw9IiNGRkZGRkYiLz4KPC9zdmc+'"></td>`;
        
        // Product name with variant indicator
        html += `<td>
            <strong>${escapeHtml(product.name || '')}</strong>
            ${hasVariants ? '<br><small style="color: #3498db;"><i class="fas fa-layer-group"></i> Has Variations</small>' : ''}
        </td>`;
        
        html += `<td>${escapeHtml(product.sku || 'No SKU')}</td>`;
        html += `<td class="normal-price">£${basePrice}</td>`;
        html += `<td class="customer-price-cell" id="customer-price-${product.id}">£${basePrice}</td>`;
        html += `<td><span class="${stockClass}">${stockText}</span></td>`;
        
        // Variants and quantity column
        html += `<td style="min-width: 120px;">`;
        if (hasVariants) {
            html += `<div class="variant-selector" id="variant-selector-${product.id}">`;
            html += `<button class="btn btn-sm" onclick="showVariantModal(${product.id})" style="font-size: 11px; padding: 4px 8px; background: #3498db; color: white; border: none; border-radius: 3px; cursor: pointer;">`;
            html += `<i class="fas fa-cog"></i> Select Variant`;
            html += `</button>`;
            html += `<div id="selected-variant-${product.id}" style="font-size: 10px; color: #666; margin-top: 2px;">`;
            html += `No variant selected`;
            html += `</div>`;
            html += `</div>`;
            html += `<input type="number" value="1" min="1" class="quantity-input" id="qty_${product.id}" style="width: 60px; margin-top: 5px; padding: 2px;" disabled>`;
        } else {
            html += `<input type="number" value="1" min="1" class="quantity-input" id="qty_${product.id}" style="width: 60px; padding: 2px;" ${totalStock === 0 ? 'disabled' : ''}>`;
        }
        html += `</td>`;
        
        // Action column
        html += `<td>`;
        if (hasVariants) {
            html += `<button class="btn btn-primary" onclick="addVariantToCart(${product.id})" id="add-btn-${product.id}" style="padding: 6px 12px;" disabled>Add</button>`;
        } else {
            html += `<button class="btn btn-primary" onclick="addToCartHandler(${product.id})" style="padding: 6px 12px;" ${totalStock === 0 ? 'disabled' : ''}>Add</button>`;
        }
        html += `</td>`;
        
        html += '</tr>';
    });

    tbody.innerHTML = html;
    console.log('✅ Products displayed with variant support');
}

/**
 * ENHANCED: Show variant selection modal with stock visibility and custom pricing
 */
function showVariantModal(productId) {
    const product = allProducts.find(p => p.id == productId);
    if (!product || !product.has_variants) {
        alert('No variants available for this product');
        return;
    }
    
    console.log('🔧 Opening ENHANCED variant modal for product:', product.name);
    
    // Create modal
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: center;
    `;
    
    const modalContent = document.createElement('div');
    modalContent.className = 'modal-content';
    modalContent.style.cssText = `
        background: white;
        border-radius: 8px;
        width: 90%;
        max-width: 700px;
        max-height: 80vh;
        overflow-y: auto;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    `;
    
    let html = `
        <div class="modal-header" style="background: #3498db; color: white; padding: 15px 20px; border-radius: 8px 8px 0 0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0;">Select ${escapeHtml(product.name)} Variant</h3>
            <button onclick="closeVariantModal()" style="background: none; border: none; color: white; font-size: 20px; cursor: pointer; padding: 0; line-height: 1;">&times;</button>
        </div>
        <div class="modal-body" style="padding: 20px;">
            <div class="variant-info-header" style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h4 style="margin: 0 0 5px 0; color: #2c3e50;">Product Information</h4>
                        <p style="margin: 0; color: #666;">Base Price: £${parseFloat(product.price || 0).toFixed(2)}</p>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-size: 12px; color: #666;">Total Variants: ${product.display_variants.length}</span>
                    </div>
                </div>
            </div>
    `;
    
    // Group variants by option combinations
    html += `<div class="variants-grid" style="display: grid; gap: 12px;">`;
    
    product.display_variants.forEach((variant, index) => {
        const isOutOfStock = (variant.inventory_level || 0) === 0;
        const stock = variant.inventory_level || 0;
        const basePrice = parseFloat(variant.price || 0);
        
        // Get custom pricing if customer is selected
        let customPrice = basePrice;
        let hasCustomPrice = false;
        let priceDisplay = `£${basePrice.toFixed(2)}`;
        
        if (selectedCustomerId && productPricing[productId] && productPricing[productId].has_custom_price) {
            // Calculate custom price for variant
            const discountMultiplier = productPricing[productId].effective_price / originalProductPrices[productId];
            customPrice = basePrice * discountMultiplier;
            hasCustomPrice = true;
            priceDisplay = `<span style="text-decoration: line-through; color: #999;">£${basePrice.toFixed(2)}</span> <strong style="color: #27ae60;">£${customPrice.toFixed(2)}</strong>`;
        }
        
        // Stock status styling
        const stockColor = stock === 0 ? '#e74c3c' : (stock <= 5 ? '#f39c12' : '#27ae60');
        
        html += `<div class="variant-option" onclick="selectVariant(${productId}, ${index})" style="
            border: 2px solid #ddd;
            border-radius: 8px;
            padding: 16px;
            cursor: ${isOutOfStock ? 'not-allowed' : 'pointer'};
            background: ${isOutOfStock ? '#f8f9fa' : 'white'};
            opacity: ${isOutOfStock ? '0.6' : '1'};
            transition: all 0.2s ease;
            position: relative;
        " onmouseover="if(!${isOutOfStock}) this.style.borderColor='#3498db'; if(!${isOutOfStock}) this.style.boxShadow='0 2px 8px rgba(52,152,219,0.3)'" onmouseout="if(!${isOutOfStock}) this.style.borderColor='#ddd'; if(!${isOutOfStock}) this.style.boxShadow='none'">
            
            <!-- Stock Status Badge -->
            <div style="position: absolute; top: 8px; right: 8px; background: ${stockColor}; color: white; padding: 3px 8px; border-radius: 12px; font-size: 10px; font-weight: bold;">
                ${stock === 0 ? 'OUT OF STOCK' : (stock <= 5 ? 'LOW STOCK' : 'IN STOCK')}
            </div>
            
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-top: 20px;">
                <div style="flex: 1; padding-right: 10px;">
                    <!-- Variant Options -->
                    <div style="font-weight: bold; margin-bottom: 8px; color: #2c3e50; font-size: 15px;">
                        ${variant.options.map(opt => `${opt.name}: ${opt.value}`).join(', ') || 'Default Variant'}
                    </div>
                    
                    <!-- SKU -->
                    <div style="font-size: 12px; color: #666; margin-bottom: 8px;">
                        SKU: <span style="font-family: monospace;">${variant.sku || 'N/A'}</span>
                    </div>
                    
                    <!-- Price with Custom Pricing -->
                    <div style="font-size: 16px; margin-bottom: 8px;">
                        ${priceDisplay}
                        ${hasCustomPrice ? '<br><small style="color: #3498db;"><i class="fas fa-tag"></i> Customer Price Applied</small>' : ''}
                    </div>
                    
                    <!-- Stock Information -->
                    <div style="font-size: 13px; color: ${stockColor}; font-weight: 500;">
                        <i class="fas fa-box"></i> ${stock} ${stock === 1 ? 'unit' : 'units'} available
                        ${stock <= 5 && stock > 0 ? '<br><small style="color: #f39c12;"><i class="fas fa-exclamation-triangle"></i> Low stock warning</small>' : ''}
                    </div>
                </div>
                
                <!-- Selection Indicator -->
                <div style="text-align: right; margin-left: 10px;">
                    ${!isOutOfStock ? '<div style="width: 20px; height: 20px; border: 2px solid #3498db; border-radius: 50%; display: flex; align-items: center; justify-content: center;"><i class="fas fa-plus" style="font-size: 10px; color: #3498db;"></i></div>' : '<div style="color: #e74c3c; font-size: 18px;"><i class="fas fa-ban"></i></div>'}
                </div>
            </div>
        </div>`;
    });
    
    html += `</div>`;
    
    // Add footer with instructions
    html += `
        <div style="margin-top: 20px; padding: 15px; background: #e8f4fd; border-radius: 6px; border-left: 4px solid #3498db;">
            <h5 style="margin: 0 0 8px 0; color: #2c3e50;"><i class="fas fa-info-circle"></i> Selection Instructions</h5>
            <ul style="margin: 0; padding-left: 18px; color: #555;">
                <li>Click on any available variant to select it</li>
                <li>Stock levels and custom pricing are shown in real-time</li>
                <li>Out-of-stock variants cannot be selected</li>
                ${selectedCustomerId ? '<li style="color: #3498db;"><strong>Customer pricing is active</strong> - discounted prices are displayed</li>' : ''}
            </ul>
        </div>
    `;
    
    html += `</div>`;
    
    modalContent.innerHTML = html;
    modal.appendChild(modalContent);
    document.body.appendChild(modal);
    
    // Store modal reference for closing
    window.currentVariantModal = modal;
    
    console.log('✅ ENHANCED Variant modal created with stock and pricing visibility');
}

/**
 * Close variant modal
 */
function closeVariantModal() {
    if (window.currentVariantModal) {
        document.body.removeChild(window.currentVariantModal);
        window.currentVariantModal = null;
        console.log('🔒 Variant modal closed');
    }
}

/**
 * ENHANCED: Select a variant with improved feedback and validation
 */
function selectVariant(productId, variantIndex) {
    const product = allProducts.find(p => p.id == productId);
    if (!product || !product.display_variants || !product.display_variants[variantIndex]) {
        console.error('ENHANCED ERROR: Variant not found:', productId, variantIndex);
        return;
    }
    
    const variant = product.display_variants[variantIndex];
    const isOutOfStock = (variant.inventory_level || 0) === 0;
    
    if (isOutOfStock) {
        // Show detailed out of stock message
        if (typeof showTempMessage === 'function') {
            showTempMessage('This variant is out of stock and cannot be added to cart', 'error');
        } else {
            alert('This variant is out of stock and cannot be added to cart');
        }
        return;
    }
    
    console.log('✅ ENHANCED: Variant selected:', variant);
    
    // Store selected variant
    selectedVariants[productId] = {
        index: variantIndex,
        variant: variant
    };
    
    // Update display with enhanced information
    const selectedVariantDiv = document.getElementById(`selected-variant-${productId}`);
    if (selectedVariantDiv) {
        const optionsText = variant.options.map(opt => `${opt.value}`).join(', ') || 'Default';
        const stockText = variant.inventory_level || 0;
        const basePrice = parseFloat(variant.price || 0);
        
        // Calculate display price (with customer pricing if applicable)
        let displayPrice = basePrice;
        let priceText = `£${basePrice.toFixed(2)}`;
        
        if (selectedCustomerId && productPricing[productId] && productPricing[productId].has_custom_price) {
            const discountMultiplier = productPricing[productId].effective_price / originalProductPrices[productId];
            displayPrice = basePrice * discountMultiplier;
            priceText = `£${displayPrice.toFixed(2)} (was £${basePrice.toFixed(2)})`;
        }
        
        selectedVariantDiv.innerHTML = `
            <strong>Selected: ${optionsText}</strong><br>
            ${priceText}<br>
            <small style="color: #666;">${stockText} in stock • SKU: ${variant.sku || 'N/A'}</small>
        `;
        selectedVariantDiv.style.color = '#27ae60';
    }
    
    // Enable quantity input and add button with stock validation
    const qtyInput = document.getElementById(`qty_${productId}`);
    const addBtn = document.getElementById(`add-btn-${productId}`);
    
    if (qtyInput) {
        qtyInput.disabled = false;
        qtyInput.max = variant.inventory_level || 0;
        qtyInput.value = Math.min(1, variant.inventory_level || 0);
        
        // Add stock validation to quantity input
        qtyInput.addEventListener('input', function() {
            const qty = parseInt(this.value) || 1;
            const maxStock = variant.inventory_level || 0;
            
            if (qty > maxStock) {
                this.value = maxStock;
                if (typeof showTempMessage === 'function') {
                    showTempMessage(`Maximum available: ${maxStock} units`, 'warning');
                }
            }
            
            if (qty <= 0) {
                this.value = 1;
            }
        });
    }
    
    if (addBtn) {
        addBtn.disabled = false;
        addBtn.textContent = 'Add to Cart';
        addBtn.style.backgroundColor = '#27ae60';
    }
    
    // Update customer pricing if applicable
    updateVariantPricing(productId, variant);
    
    // Close modal
    closeVariantModal();
    
    // Show success message with details
    if (typeof showTempMessage === 'function') {
        const message = `Variant selected: ${variant.options.map(opt => opt.value).join(', ') || 'Default'} (${variant.inventory_level || 0} available)`;
        showTempMessage(message, 'success');
    }
    
    console.log('✅ ENHANCED: Variant selection complete with pricing and stock info');
}

/**
 * ENHANCED: Update pricing for selected variant with comprehensive customer pricing support
 */
function updateVariantPricing(productId, variant) {
    const customerPriceCell = document.getElementById(`customer-price-${productId}`);
    if (!customerPriceCell) {
        console.warn('ENHANCED WARNING: Customer price cell not found for product:', productId);
        return;
    }
    
    console.log('💰 ENHANCED: Updating variant pricing for product:', productId);
    console.log('   Variant details:', {
        variant_id: variant.variant_id,
        sku: variant.sku,
        base_price: variant.price,
        stock: variant.inventory_level
    });
    
    const variantPrice = parseFloat(variant.price || 0);
    let displayPrice = variantPrice;
    let priceClass = 'customer-price-cell';
    let priceChanged = false;
    
    // Check if customer has special pricing for this product
    if (selectedCustomerId && productPricing && productPricing[productId] && productPricing[productId].has_custom_price) {
        // Apply customer discount to variant price
        const baseProdPrice = originalProductPrices[productId] || variantPrice;
        const discountMultiplier = productPricing[productId].effective_price / baseProdPrice;
        displayPrice = variantPrice * discountMultiplier;
        priceClass += ' customer-price-active';
        priceChanged = true;
        
        console.log('✅ ENHANCED: Customer pricing applied to variant:');
        console.log('   Base product price: £' + baseProdPrice.toFixed(2));
        console.log('   Customer product price: £' + productPricing[productId].effective_price.toFixed(2));
        console.log('   Discount multiplier: ' + discountMultiplier.toFixed(4));
        console.log('   Variant base price: £' + variantPrice.toFixed(2));
        console.log('   Variant customer price: £' + displayPrice.toFixed(2));
        console.log('   Savings: £' + (variantPrice - displayPrice).toFixed(2));
    } else if (selectedCustomerId) {
        console.log('ℹ️ ENHANCED: No custom pricing available for product:', productId);
        console.log('   Customer ID:', selectedCustomerId);
        console.log('   Product pricing data available:', !!productPricing[productId]);
        if (productPricing[productId]) {
            console.log('   Has custom price:', productPricing[productId].has_custom_price);
        }
    } else {
        console.log('ℹ️ ENHANCED: No customer selected, using standard pricing');
    }
    
    // Update the display
    customerPriceCell.textContent = `£${displayPrice.toFixed(2)}`;
    customerPriceCell.className = priceClass;
    
    // Add visual indicator for price changes
    if (priceChanged) {
        // Add a subtle animation to highlight the price change
        customerPriceCell.style.transition = 'background-color 0.3s ease';
        customerPriceCell.style.backgroundColor = '#e8f5e8';
        
        setTimeout(() => {
            customerPriceCell.style.backgroundColor = '';
        }, 1000);
    }
    
    console.log('✅ ENHANCED: Variant pricing updated successfully');
}

/**
 * ENHANCED: Add variant product to cart with comprehensive validation
 */
function addVariantToCart(productId) {
    const selectedVariant = selectedVariants[productId];
    if (!selectedVariant) {
        if (typeof showTempMessage === 'function') {
            showTempMessage('Please select a variant first', 'error');
        } else {
            alert('Please select a variant first');
        }
        return;
    }
    
    const qtyInput = document.getElementById(`qty_${productId}`);
    const quantity = parseInt(qtyInput.value) || 1;
    const product = allProducts.find(p => p.id == productId);
    const variant = selectedVariant.variant;
    
    // Comprehensive stock validation
    const availableStock = variant.inventory_level || 0;
    if (availableStock === 0) {
        if (typeof showTempMessage === 'function') {
            showTempMessage('This variant is out of stock', 'error');
        } else {
            alert('This variant is out of stock');
        }
        return;
    }
    
    if (quantity > availableStock) {
        if (typeof showTempMessage === 'function') {
            showTempMessage(`Only ${availableStock} units available. Quantity adjusted.`, 'warning');
        } else {
            alert(`Only ${availableStock} units available`);
        }
        qtyInput.value = availableStock;
        return;
    }
    
    if (quantity <= 0) {
        if (typeof showTempMessage === 'function') {
            showTempMessage('Please enter a valid quantity', 'error');
        } else {
            alert('Please enter a valid quantity');
        }
        qtyInput.value = 1;
        return;
    }
    
    // Get the effective price from the customer price cell
    const customerPriceCell = document.getElementById(`customer-price-${productId}`);
    const priceText = customerPriceCell.textContent.replace('£', '').trim();
    const price = parseFloat(priceText) || variant.price || 0;
    
    // Create descriptive variant name
    const variantName = variant.options.length > 0 
        ? ` (${variant.options.map(opt => opt.value).join(', ')})`
        : '';
    
    const fullProductName = product.name + variantName;
    
    console.log('🛒 ENHANCED: Adding variant to cart:', {
        product: fullProductName,
        quantity: quantity,
        price: price,
        stock: availableStock,
        variant_id: variant.variant_id
    });
    
    // Show loading state
    const addBtn = document.getElementById(`add-btn-${productId}`);
    const originalText = addBtn.textContent;
    addBtn.textContent = 'Adding...';
    addBtn.disabled = true;
    addBtn.style.backgroundColor = '#95a5a6';
    
    // Add to cart with enhanced error handling
    addToCartWithVariant(productId, fullProductName, price, variant.sku, quantity, variant.variant_id)
        .then(() => {
            // Reset button state on success
            setTimeout(() => {
                if (addBtn) {
                    addBtn.textContent = originalText;
                    addBtn.disabled = true;
                    addBtn.style.backgroundColor = '';
                }
            }, 1000);
        })
        .catch((error) => {
            // Reset button state on error
            if (addBtn) {
                addBtn.textContent = originalText;
                addBtn.disabled = false;
                addBtn.style.backgroundColor = '#27ae60';
            }
            console.error('ENHANCED ERROR: Failed to add variant to cart:', error);
        });
}

/**
 * ENHANCED: Add item to cart with variant support and proper error handling
 */
async function addToCartWithVariant(productId, name, price, sku, quantity, variantId = null) {
    const formData = new FormData();
    formData.append('action', 'add_to_cart');
    formData.append('product_id', productId);
    formData.append('name', name);
    formData.append('price', price);
    formData.append('quantity', quantity);
    formData.append('sku', sku);
    
    if (variantId) {
        formData.append('variant_id', variantId);
    }

    try {
        const data = await safeFetch('index.php', {
            method: 'POST',
            body: formData
        }, 'addToCartWithVariant');
        
        if (data.success) {
            updateCartDisplay(data.cart_items, data.cart_total);
            
            // Clear variant selection
            delete selectedVariants[productId];
            const selectedVariantDiv = document.getElementById(`selected-variant-${productId}`);
            if (selectedVariantDiv) {
                selectedVariantDiv.innerHTML = 'No variant selected';
                selectedVariantDiv.style.color = '#666';
            }
            
            // Disable controls again
            const qtyInput = document.getElementById(`qty_${productId}`);
            const addBtn = document.getElementById(`add-btn-${productId}`);
            
            if (qtyInput) {
                qtyInput.disabled = true;
                qtyInput.value = 1;
            }
            if (addBtn) {
                addBtn.disabled = true;
                addBtn.textContent = 'Add';
            }
            
            // Show success message with details
            if (typeof showTempMessage === 'function') {
                showTempMessage(`✅ Added ${quantity}x ${name} to cart!`, 'success');
            }
            
            console.log('✅ ENHANCED: Variant product added to cart successfully:', {
                product: name,
                quantity: quantity,
                price: price,
                variant_id: variantId
            });
            
            return Promise.resolve(data);
        } else {
            const errorMsg = data.error || 'Unknown error adding to cart';
            console.error('❌ ENHANCED ERROR: Failed to add variant to cart:', data);
            
            if (typeof showTempMessage === 'function') {
                showTempMessage(`Error: ${errorMsg}`, 'error');
            } else {
                alert('Error adding to cart: ' + errorMsg);
            }
            
            return Promise.reject(new Error(errorMsg));
        }
    } catch (error) {
        console.error('❌ ENHANCED EXCEPTION: Error in addToCartWithVariant:', error);
        
        if (typeof showTempMessage === 'function') {
            showTempMessage('Network error adding to cart', 'error');
        } else {
            alert('Network error adding to cart');
        }
        
        return Promise.reject(error);
    }
}

/**
 * ENHANCED: Cart display with improved variant information and visual enhancements
 */
function updateCartDisplay(cartItems, cartTotal) {
    const cartContainer = document.getElementById('cartItems');
    const totalContainer = document.getElementById('cartTotal');
    const actionsContainer = document.getElementById('cartActions');

    const validTotal = isNaN(cartTotal) ? 0 : parseFloat(cartTotal);

    if (!cartItems || cartItems.length === 0) {
        cartContainer.innerHTML = '<div class="text-muted text-center" style="padding: 20px;"><i class="fas fa-shopping-cart" style="font-size: 48px; color: #ddd; margin-bottom: 10px;"></i><br>Cart is empty<br><small>Add products to get started</small></div>';
        actionsContainer.innerHTML = '';
    } else {
        let html = '';
        cartItems.forEach((item, index) => {
            const itemPrice = isNaN(item.price) ? 0 : parseFloat(item.price);
            const itemQuantity = isNaN(item.quantity) ? 1 : parseInt(item.quantity);
            const itemTotal = itemPrice * itemQuantity;
            
            html += '<div class="cart-item" style="display: flex; justify-content: space-between; align-items: flex-start; padding: 15px; border-bottom: 1px solid #eee; background: white; margin-bottom: 5px; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">';
            html += '<div class="cart-item-info" style="flex: 1; font-size: 14px;">';
            html += `<strong style="color: #2c3e50;">${escapeHtml(item.name || 'Unknown Item')}</strong><br>`;
            
            // Enhanced SKU display
            if (item.sku) {
                html += `<small style="color: #666; font-family: monospace; background: #f8f9fa; padding: 2px 6px; border-radius: 3px; margin-right: 8px;">SKU: ${escapeHtml(item.sku)}</small>`;
            }
            
            // Price and quantity with better formatting
            html += `<div style="margin: 8px 0;"><span style="color: #27ae60; font-weight: 500;">£${itemPrice.toFixed(2)}</span> × <span style="color: #3498db; font-weight: 500;">${itemQuantity}</span> = <strong style="color: #2c3e50;">£${itemTotal.toFixed(2)}</strong></div>`;
            
            // Enhanced variant information
            if (item.variant_id) {
                html += `<div style="margin-top: 5px;"><small style="color: #3498db; background: #e8f4fd; padding: 2px 6px; border-radius: 3px;"><i class="fas fa-layer-group"></i> Variant ID: ${item.variant_id}</small></div>`;
            }
            
            // Customer group and address info with better styling
            if (item.customer_group_id) {
                html += `<div style="margin-top: 5px;"><small style="color: #8e44ad; background: #f4e8fd; padding: 2px 6px; border-radius: 3px;"><i class="fas fa-users"></i> Group: ${item.customer_group_id}</small></div>`;
            }
            if (item.address_id) {
                html += `<div style="margin-top: 5px;"><small style="color: #e67e22; background: #fef5e7; padding: 2px 6px; border-radius: 3px;"><i class="fas fa-map-marker-alt"></i> Address: ${item.address_id}</small></div>`;
            }
            
            html += '</div>';
            html += `<button class="btn btn-sm" onclick="removeItem(${index})" style="background: #e74c3c; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#c0392b'" onmouseout="this.style.backgroundColor='#e74c3c'"><i class="fas fa-trash"></i> Remove</button>`;
            html += '</div>';
        });
        cartContainer.innerHTML = html;
        
        // Enhanced cart actions
        actionsContainer.innerHTML = `
            <div style="display: flex; gap: 8px; margin-bottom: 10px;">
                <button class="btn btn-secondary" onclick="clearCart()" style="flex: 1; background: #95a5a6; border: none; padding: 10px; border-radius: 4px; color: white; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#7f8c8d'" onmouseout="this.style.backgroundColor='#95a5a6'">
                    <i class="fas fa-trash-alt"></i> Clear Cart
                </button>
                <button class="btn btn-info" onclick="exportCart()" style="background: #3498db; border: none; padding: 10px 15px; border-radius: 4px; color: white; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#2980b9'" onmouseout="this.style.backgroundColor='#3498db'">
                    <i class="fas fa-download"></i>
                </button>
            </div>
        `;
    }

    // Enhanced total display
    totalContainer.innerHTML = `
        <div style="background: #2c3e50; color: white; padding: 15px; border-radius: 6px; text-align: center;">
            <div style="font-size: 14px; opacity: 0.8; margin-bottom: 5px;">Cart Total</div>
            <div style="font-size: 24px; font-weight: bold;"><i class="fas fa-pound-sign"></i> ${validTotal.toFixed(2)}</div>
            ${cartItems && cartItems.length > 0 ? `<div style="font-size: 12px; opacity: 0.7; margin-top: 5px;">${cartItems.length} item${cartItems.length !== 1 ? 's' : ''} in cart</div>` : ''}
        </div>
    `;
    
    console.log('🛒 ENHANCED: Cart updated with variant support. Items:', cartItems?.length || 0, 'Total: £' + validTotal.toFixed(2));
    
    // Show cart animation if items were added
    if (cartItems && cartItems.length > 0) {
        totalContainer.style.animation = 'pulse 0.5s ease';
        setTimeout(() => {
            if (totalContainer) totalContainer.style.animation = '';
        }, 500);
    }
}

/**
 * Test function for product variants
 */
function testProductVariants() {
    console.log('🧪 Testing product variants...');
    
    // Create test products with variants
    const testProducts = [
        {
            id: 999,
            name: "Test T-Shirt",
            sku: "TSHIRT-001",
            price: 19.99,
            inventory_level: 50,
            has_variants: true,
            variant_info: {
                1: { option_id: 1, display_name: "Size", values: ["Small", "Medium", "Large"] },
                2: { option_id: 2, display_name: "Color", values: ["Red", "Blue", "Green"] }
            },
            display_variants: [
                {
                    variant_id: 1001,
                    sku: "TSHIRT-001-S-RED",
                    price: 19.99,
                    inventory_level: 10,
                    options: [
                        { name: "Size", value: "Small" },
                        { name: "Color", value: "Red" }
                    ]
                },
                {
                    variant_id: 1002,
                    sku: "TSHIRT-001-M-BLUE",
                    price: 19.99,
                    inventory_level: 15,
                    options: [
                        { name: "Size", value: "Medium" },
                        { name: "Color", value: "Blue" }
                    ]
                },
                {
                    variant_id: 1003,
                    sku: "TSHIRT-001-L-GREEN",
                    price: 22.99,
                    inventory_level: 0,
                    options: [
                        { name: "Size", value: "Large" },
                        { name: "Color", value: "Green" }
                    ]
                }
            ],
            images: []
        },
        {
            id: 998,
            name: "Simple Product",
            sku: "SIMPLE-001",
            price: 9.99,
            inventory_level: 25,
            has_variants: false,
            display_variants: [
                {
                    variant_id: null,
                    sku: "SIMPLE-001",
                    price: 9.99,
                    inventory_level: 25,
                    options: []
                }
            ],
            images: []
        }
    ];
    
    // Store test products globally
    window.allProducts = testProducts;
    
    // Update original prices
    testProducts.forEach(product => {
        originalProductPrices[product.id] = parseFloat(product.price || 0);
    });
    
    // Display them
    displayProducts(testProducts);
    
    if (typeof showTempMessage === 'function') {
        showTempMessage('Test products with variants loaded! Try selecting variants on the first product.', 'success');
    } else {
        alert('✅ Test products with variants loaded! Try selecting variants on the first product.');
    }
    
    console.log('✅ Test products loaded:', testProducts);
}

// Export functions for global access
window.showVariantModal = showVariantModal;
window.closeVariantModal = closeVariantModal;
window.selectVariant = selectVariant;
window.addVariantToCart = addVariantToCart;
window.testProductVariants = testProductVariants;

// Initialize variant system when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔧 Initializing Enhanced Variants System...');
    
    // Initialize variant globals if not already set
    if (typeof productVariants === 'undefined') {
        window.productVariants = {};
    }
    if (typeof selectedVariants === 'undefined') {
        window.selectedVariants = {};
    }
    
    // Check if we need to update the product table header
    const productTable = document.querySelector('.products-table thead tr');
    if (productTable && !productTable.textContent.includes('Variants')) {
        const qtyHeader = productTable.children[6];
        if (qtyHeader && qtyHeader.textContent === 'Qty') {
            qtyHeader.textContent = 'Variants & Qty';
            console.log('✅ Updated product table header for variants');
        }
    }
    
    console.log('✅ Enhanced Variants System initialized successfully!');
});

console.log('✅ Enhanced POS Variants JavaScript loaded successfully!');