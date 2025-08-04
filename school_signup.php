<?php
// Include required files
require_once 'config/api.php';
require_once 'includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Sports Fitting Registration - Boobydoo</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding: 30px 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .header h1 {
            color: #e91e63;
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 1.1em;
        }
        
        .form-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-section {
            margin-bottom: 30px;
            border-bottom: 1px solid #eee;
            padding-bottom: 30px;
        }
        
        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .section-title {
            color: #e91e63;
            font-size: 1.4em;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }
        
        .required::after {
            content: ' *';
            color: #e91e63;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="number"],
        select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus,
        input[type="number"]:focus,
        select:focus {
            outline: none;
            border-color: #e91e63;
        }
        
        .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 20px 0;
        }
        
        input[type="checkbox"] {
            margin-top: 5px;
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .checkbox-group label {
            flex: 1;
            margin-bottom: 0;
            cursor: pointer;
        }
        
        .radio-group {
            display: flex;
            gap: 30px;
            margin-top: 10px;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .radio-option label {
            margin-bottom: 0;
            cursor: pointer;
            font-weight: normal;
        }
        
        .address-fields {
            display: none;
            margin-top: 20px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 5px;
        }
        
        .disclaimer-box {
            background: #f0f0f0;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 0.95em;
            line-height: 1.6;
        }
        
        .children-container {
            margin-top: 20px;
        }
        
        .child-section {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            position: relative;
        }
        
        .child-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .child-header h4 {
            color: #e91e63;
            font-size: 1.1em;
        }
        
        .remove-child {
            background: #ff4444;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 0.9em;
        }
        
        .remove-child:hover {
            background: #cc0000;
        }
        
        .add-child-btn {
            background: #e91e63;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 20px 0;
        }
        
        .add-child-btn:hover {
            background: #d81b60;
        }
        
        .quantity-select {
            display: inline-block;
            width: auto;
            min-width: 80px;
        }
        
        .submit-section {
            text-align: center;
            margin-top: 30px;
        }
        
        .submit-btn {
            background: #e91e63;
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 5px;
            font-size: 1.1em;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .submit-btn:hover {
            background: #d81b60;
        }
        
        .submit-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .error-message {
            color: #ff4444;
            font-size: 0.9em;
            margin-top: 5px;
            display: none;
        }
        
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid #e91e63;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            vertical-align: middle;
            margin-left: 10px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .success-message {
            background: #4CAF50;
            color: white;
            padding: 20px;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 20px;
            display: none;
        }
        
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 15px 0;
            font-size: 0.95em;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .form-container {
                padding: 20px;
            }
            
            .radio-group {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Boobydoo School Sports Fitting Service</h1>
            <p>Register for professional sports bra fittings at your child's school</p>
        </div>
        
        <div class="success-message" id="successMessage">
            <h3>Registration Successful!</h3>
            <p>Thank you for registering. We'll contact you shortly with fitting appointment details.</p>
        </div>
        
        <form id="signupForm" class="form-container">
            <!-- School Selection -->
            <div class="form-section">
                <h3 class="section-title">
                    <span>🏫</span> School Selection
                </h3>
                <div class="form-group">
                    <label for="school" class="required">Select School</label>
                    <select id="school" name="school" required>
                        <option value="">Loading schools...</option>
                    </select>
                    <span class="error-message" id="schoolError">Please select a school</span>
                </div>
            </div>
            
            <!-- Parent/Guardian Information -->
            <div class="form-section">
                <h3 class="section-title">
                    <span>👤</span> Parent/Guardian Information
                </h3>
                
                <div class="form-group">
                    <label for="parentFirstName" class="required">First Name</label>
                    <input type="text" id="parentFirstName" name="parentFirstName" required>
                    <span class="error-message" id="parentFirstNameError">Please enter first name</span>
                </div>
                
                <div class="form-group">
                    <label for="parentLastName" class="required">Last Name</label>
                    <input type="text" id="parentLastName" name="parentLastName" required>
                    <span class="error-message" id="parentLastNameError">Please enter last name</span>
                </div>
                
                <div class="form-group">
                    <label for="parentEmail" class="required">Email Address</label>
                    <input type="email" id="parentEmail" name="parentEmail" required>
                    <span class="error-message" id="parentEmailError">Please enter a valid email</span>
                </div>
                
                <div class="form-group">
                    <label for="parentPhone" class="required">Contact Number</label>
                    <input type="tel" id="parentPhone" name="parentPhone" required>
                    <span class="error-message" id="parentPhoneError">Please enter contact number</span>
                </div>
            </div>
            
            <!-- Children Information -->
            <div class="form-section">
                <h3 class="section-title">
                    <span>👧</span> Children Information
                </h3>
                
                <div class="info-box">
                    You can register multiple children. Each child will have their own fitting appointment.
                </div>
                
                <div id="childrenContainer" class="children-container">
                    <!-- Children will be added here dynamically -->
                </div>
                
                <button type="button" class="add-child-btn" onclick="addChild()">
                    <span>➕</span> Add Another Child
                </button>
            </div>
            
            <!-- Delivery Options -->
            <div class="form-section">
                <h3 class="section-title">
                    <span>📦</span> Delivery Options
                </h3>
                
                <label>Preferred Delivery Address</label>
                <div class="radio-group">
                    <div class="radio-option">
                        <input type="radio" id="deliverToSchool" name="deliveryOption" value="school" checked>
                        <label for="deliverToSchool">Deliver to School</label>
                    </div>
                    <div class="radio-option">
                        <input type="radio" id="deliverToHome" name="deliveryOption" value="home">
                        <label for="deliverToHome">Deliver to Home</label>
                    </div>
                </div>
                
                <div id="homeAddressFields" class="address-fields">
                    <h4 style="margin-bottom: 15px;">Home Delivery Address</h4>
                    <div class="form-group">
                        <label for="addressLine1" class="required">Address Line 1</label>
                        <input type="text" id="addressLine1" name="addressLine1">
                    </div>
                    <div class="form-group">
                        <label for="addressLine2">Address Line 2</label>
                        <input type="text" id="addressLine2" name="addressLine2">
                    </div>
                    <div class="form-group">
                        <label for="city" class="required">City</label>
                        <input type="text" id="city" name="city">
                    </div>
                    <div class="form-group">
                        <label for="county">County</label>
                        <input type="text" id="county" name="county">
                    </div>
                    <div class="form-group">
                        <label for="postcode" class="required">Postcode</label>
                        <input type="text" id="postcode" name="postcode">
                    </div>
                </div>
            </div>
            
            <!-- Payment Method -->
            <div class="form-section">
                <h3 class="section-title">
                    <span>💳</span> Payment Method
                </h3>
                
                <div class="form-group">
                    <label>Preferred Payment Method</label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" id="paymentLink" name="paymentMethod" value="link" checked>
                            <label for="paymentLink">Payment Link (Card Payment)</label>
                        </div>
                        <div class="radio-option" id="schoolBillOption" style="display: none;">
                            <input type="radio" id="schoolBill" name="paymentMethod" value="school">
                            <label for="schoolBill">School Bill</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Disclaimer and Consent -->
            <div class="form-section">
                <h3 class="section-title">
                    <span>📋</span> Important Information & Consent
                </h3>
                
                <div class="disclaimer-box">
                    <p><strong>Please note:</strong></p>
                    <ul style="margin-left: 20px; margin-top: 10px;">
                        <li>All our fitters are DBS checked and trained professionals</li>
                        <li>Fittings are conducted in a private, comfortable environment</li>
                        <li>Your child's comfort and privacy are our top priorities</li>
                        <li>Fittings typically take 15-20 minutes per child</li>
                    </ul>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" id="disclaimer" name="disclaimer" required>
                    <label for="disclaimer">
                        I confirm that I have read and understood the information regarding sports fittings with Boobydoo and give permission for my child to receive a fitting appointment
                    </label>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" id="marketing" name="marketing">
                    <label for="marketing">
                        I wish to receive emails from Boobydoo about sports bras and breast health education, relevant offers and fit check reminders
                    </label>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" id="followupReminder" name="followupReminder">
                    <label for="followupReminder">
                        I would like to receive a follow-up fitting reminder in 6-12 months
                    </label>
                </div>
            </div>
            
            <!-- Submit Section -->
            <div class="submit-section">
                <button type="submit" class="submit-btn" id="submitBtn">
                    Complete Registration
                </button>
            </div>
        </form>
    </div>
    
    <script>
        // Initialize child counter
        let childCounter = 0;
        
        // Load schools on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadSchools();
            addChild(); // Add first child by default
            
            // Setup delivery option toggle
            document.querySelectorAll('input[name="deliveryOption"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    const addressFields = document.getElementById('homeAddressFields');
                    if (this.value === 'home') {
                        addressFields.style.display = 'block';
                        // Make address fields required
                        document.getElementById('addressLine1').required = true;
                        document.getElementById('city').required = true;
                        document.getElementById('postcode').required = true;
                    } else {
                        addressFields.style.display = 'none';
                        // Remove required from address fields
                        document.getElementById('addressLine1').required = false;
                        document.getElementById('city').required = false;
                        document.getElementById('postcode').required = false;
                    }
                });
            });
        });
        
        // Load schools from BigCommerce price lists
        async function loadSchools() {
            const schoolSelect = document.getElementById('school');
            
            try {
                const response = await fetch('handlers/get_pricelists.php');
                const data = await response.json();
                
                if (data.success && data.data) {
                    schoolSelect.innerHTML = '<option value="">-- Select School --</option>';
                    
                    // Filter and sort price lists that are schools
                    const schools = data.data
                        .filter(pricelist => pricelist.active)
                        .sort((a, b) => a.name.localeCompare(b.name));
                    
                    schools.forEach(school => {
                        const option = document.createElement('option');
                        option.value = school.id;
                        option.textContent = school.name;
                        option.dataset.customerGroupId = school.customer_group_id || '';
                        schoolSelect.appendChild(option);
                    });
                    
                    // Check if school has school bill option
                    schoolSelect.addEventListener('change', function() {
                        const selectedOption = this.options[this.selectedIndex];
                        const schoolBillOption = document.getElementById('schoolBillOption');
                        
                        // Show school bill option for certain schools (you can customize this logic)
                        if (selectedOption.textContent.toLowerCase().includes('private') || 
                            selectedOption.textContent.toLowerCase().includes('independent')) {
                            schoolBillOption.style.display = 'block';
                        } else {
                            schoolBillOption.style.display = 'none';
                            document.getElementById('paymentLink').checked = true;
                        }
                    });
                }
            } catch (error) {
                console.error('Error loading schools:', error);
                schoolSelect.innerHTML = '<option value="">Error loading schools</option>';
            }
        }
        
        // Add child function
        function addChild() {
            childCounter++;
            const container = document.getElementById('childrenContainer');
            
            const childSection = document.createElement('div');
            childSection.className = 'child-section';
            childSection.id = `child_${childCounter}`;
            
            childSection.innerHTML = `
                <div class="child-header">
                    <h4>Child ${childCounter}</h4>
                    ${childCounter > 1 ? '<button type="button" class="remove-child" onclick="removeChild(' + childCounter + ')">Remove</button>' : ''}
                </div>
                
                <div class="form-group">
                    <label for="childName_${childCounter}" class="required">Child's Name</label>
                    <input type="text" id="childName_${childCounter}" name="childName_${childCounter}" required>
                </div>
                
                <div class="form-group">
                    <label for="childAge_${childCounter}" class="required">Age</label>
                    <input type="number" id="childAge_${childCounter}" name="childAge_${childCounter}" min="8" max="18" required>
                </div>
                
                <div class="form-group">
                    <label for="childYear_${childCounter}" class="required">Form/Year Group</label>
                    <input type="text" id="childYear_${childCounter}" name="childYear_${childCounter}" placeholder="e.g., Year 9, Form 4" required>
                </div>
                
                <div class="form-group">
                    <label for="purchaseIntent_${childCounter}" class="required">Purchase Intent</label>
                    <div class="checkbox-group">
                        <input type="checkbox" id="purchaseYes_${childCounter}" name="purchaseYes_${childCounter}" 
                               onchange="togglePurchaseOptions(${childCounter})">
                        <label for="purchaseYes_${childCounter}">
                            I wish to purchase sports bras for my child as recommended after the fitting
                        </label>
                    </div>
                    
                    <div id="quantitySection_${childCounter}" style="display: none; margin-top: 15px;">
                        <label for="quantity_${childCounter}">Number of sports bras:</label>
                        <select id="quantity_${childCounter}" name="quantity_${childCounter}" class="quantity-select">
                            <option value="1">1</option>
                            <option value="2" selected>2</option>
                            <option value="3">3</option>
                        </select>
                    </div>
                    
                    <div class="checkbox-group" style="margin-top: 10px;">
                        <input type="checkbox" id="fittingOnly_${childCounter}" name="fittingOnly_${childCounter}"
                               onchange="togglePurchaseOptions(${childCounter})">
                        <label for="fittingOnly_${childCounter}">
                            I only wish for my child to receive a fitting, no purchase
                        </label>
                    </div>
                </div>
            `;
            
            container.appendChild(childSection);
        }
        
        // Remove child function
        function removeChild(childId) {
            const childSection = document.getElementById(`child_${childId}`);
            if (childSection) {
                childSection.remove();
            }
        }
        
        // Toggle purchase options
        function togglePurchaseOptions(childId) {
            const purchaseYes = document.getElementById(`purchaseYes_${childId}`);
            const fittingOnly = document.getElementById(`fittingOnly_${childId}`);
            const quantitySection = document.getElementById(`quantitySection_${childId}`);
            
            if (purchaseYes.checked) {
                fittingOnly.checked = false;
                quantitySection.style.display = 'block';
            } else {
                quantitySection.style.display = 'none';
            }
            
            if (fittingOnly.checked) {
                purchaseYes.checked = false;
                quantitySection.style.display = 'none';
            }
        }
        
        // Form submission
        document.getElementById('signupForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Processing... <span class="loading"></span>';
            
            // Collect form data
            const formData = {
                school_id: document.getElementById('school').value,
                parent: {
                    first_name: document.getElementById('parentFirstName').value,
                    last_name: document.getElementById('parentLastName').value,
                    email: document.getElementById('parentEmail').value,
                    phone: document.getElementById('parentPhone').value
                },
                children: [],
                delivery_option: document.querySelector('input[name="deliveryOption"]:checked').value,
                payment_method: document.querySelector('input[name="paymentMethod"]:checked').value,
                disclaimer_accepted: document.getElementById('disclaimer').checked,
                marketing_optin: document.getElementById('marketing').checked,
                followup_reminder: document.getElementById('followupReminder').checked
            };
            
            // Add home address if selected
            if (formData.delivery_option === 'home') {
                formData.home_address = {
                    line1: document.getElementById('addressLine1').value,
                    line2: document.getElementById('addressLine2').value,
                    city: document.getElementById('city').value,
                    county: document.getElementById('county').value,
                    postcode: document.getElementById('postcode').value
                };
            }
            
            // Collect children data
            const childSections = document.querySelectorAll('.child-section');
            childSections.forEach(section => {
                const childId = section.id.split('_')[1];
                const childData = {
                    name: document.getElementById(`childName_${childId}`).value,
                    age: document.getElementById(`childAge_${childId}`).value,
                    year_group: document.getElementById(`childYear_${childId}`).value,
                    purchase_intent: document.getElementById(`purchaseYes_${childId}`).checked,
                    fitting_only: document.getElementById(`fittingOnly_${childId}`).checked,
                    quantity: document.getElementById(`purchaseYes_${childId}`).checked ? 
                             document.getElementById(`quantity_${childId}`).value : 0
                };
                formData.children.push(childData);
            });
            
            try {
                const response = await fetch('handlers/create_school_signup.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Show success message
                    document.getElementById('successMessage').style.display = 'block';
                    document.getElementById('signupForm').style.display = 'none';
                    
                    // Scroll to top
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    alert('Error: ' + (result.error || 'Failed to submit registration'));
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Complete Registration';
                }
            } catch (error) {
                console.error('Error submitting form:', error);
                alert('An error occurred. Please try again.');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Complete Registration';
            }
        });
    </script>
</body>
</html>
