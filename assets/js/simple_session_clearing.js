/**
 * Simple Session Management - Safe version without loops
 * Only clears session at specific safe points
 */

// Simple function to clear session without triggering events
async function clearSessionSafely() {
    try {
        const response = await fetch('clear_session.php?action=clear_all');
        const result = await response.json();
        console.log('🗑️ Session cleared safely:', result.message);
        return result.success;
    } catch (error) {
        console.error('❌ Error clearing session:', error);
        return false;
    }
}

// Clear session only BEFORE customer search (not during selection)
function clearBeforeCustomerSearch() {
    // Only clear if no customer is currently being processed
    if (!window.customerSelectionInProgress) {
        clearSessionSafely();
        console.log('🔄 Session cleared before customer search');
    }
}

// Clear session only AFTER successful operations
function clearAfterSuccess(operationType) {
    setTimeout(() => {
        clearSessionSafely();
        console.log(`✅ Session cleared after successful ${operationType}`);
        
        // Reset UI to clean state
        const noCustomerInfo = document.getElementById('noCustomerInfo');
        if (noCustomerInfo) {
            noCustomerInfo.style.display = 'block';
        }
        
        const customerInfo = document.getElementById('currentCustomer');
        if (customerInfo) {
            customerInfo.style.display = 'none';
        }
        
        // Clear Select2 dropdown
        if ($('#customerSelect').length) {
            $('#customerSelect').val(null).trigger('change');
        }
    }, 1000); // Delay to ensure operation is complete
}

// Override only specific success functions (not selection process)
document.addEventListener('DOMContentLoaded', function() {
    
    // Clear session when page loads (page refresh)
    clearSessionSafely();
    
    // Manual clear button (press Ctrl+Shift+X)
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.shiftKey && e.code === 'KeyX') {
            clearSessionSafely();
            alert('Session cleared manually');
        }
    });
    
    console.log('✅ Simple session management loaded');
    console.log('📋 Session clearing points:');
    console.log('   - Page load/refresh');
    console.log('   - After successful cart creation');
    console.log('   - After successful order creation');
    console.log('   - Manual: Ctrl+Shift+X');
});

// Export functions for use by other scripts
window.clearSessionSafely = clearSessionSafely;
window.clearAfterSuccess = clearAfterSuccess;

console.log('✅ Simple session management loaded (safe version)');
