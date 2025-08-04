<?php
require_once __DIR__ . '/config/api.php';

// Fetch customer account form fields from the Storefront API
function get_storefront_account_form_fields($store_url, $access_token) {
    $url = rtrim($store_url, "/") . "/api/storefront/form-fields";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "X-Auth-Token: $access_token",
        "Accept: application/json"
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($response, true);
    return $data['customerAccount'] ?? [];
}
$store_url = "https://store-yxlcgmwudp.mybigcommerce.com";
$fields = get_storefront_account_form_fields($store_url, ACCESS_TOKEN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create BigCommerce Account</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 700px; margin: 0 auto; padding: 30px 15px; }
        .form-group { margin-bottom: 1.2em; }
        .form-label { font-weight: bold; }
        .form-text { font-size: 0.96em; color: #555; margin-bottom: .3em; }
        .form-control, .form-select { width: 100%; padding: 0.35em; margin-top: 0.1em;}
        .btn { padding: 0.6em 2em; background: #1164A3; color: #fff; border: 0; border-radius: 4px; font-size: 1em; cursor: pointer; }
        .required-star { color: #f00; font-weight: normal; margin-left: 2px;}
        .fieldset { margin: 2em 0 1em; padding: 1.2em; border: 1px solid #ddd; border-radius: 6px; background: #fafbff;}
        .fieldset legend {font-weight: bold; color: #1164A3; margin-bottom: 1em; padding: 0 0.5em;}
        #signup-result {margin: 1.5em 0;}
    </style>
</head>
<body>
    <h1>Create Account</h1>
    <form id="signup-form" autocomplete="off">
        <!-- Main account fields -->
        <fieldset class="fieldset">
            <legend>Account Details</legend>
            <div class="form-group">
                <label class="form-label" for="email">Email Address <span class="required-star">*</span></label>
                <input class="form-control" type="email" id="email" name="email" required autocomplete="email">
            </div>
            <div class="form-group">
                <label class="form-label" for="first_name">First Name <span class="required-star">*</span></label>
                <input class="form-control" type="text" id="first_name" name="first_name" required autocomplete="given-name">
            </div>
            <div class="form-group">
                <label class="form-label" for="last_name">Last Name <span class="required-star">*</span></label>
                <input class="form-control" type="text" id="last_name" name="last_name" required autocomplete="family-name">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password <span class="required-star">*</span></label>
                <input class="form-control" type="password" id="password" name="password" required autocomplete="off">
            </div>
            <div class="form-group">
                <label class="form-label" for="company">Company</label>
                <input class="form-control" type="text" id="company" name="company">
            </div>
            <div class="form-group">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control" type="text" id="phone" name="phone">
            </div>
        </fieldset>
        <!-- Address fields -->
        <fieldset class="fieldset">
            <legend>Address Details</legend>
            <div class="form-group">
                <label class="form-label" for="address1">Address Line 1 <span class="required-star">*</span></label>
                <input class="form-control" type="text" id="address1" name="address1" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="address2">Address Line 2</label>
                <input class="form-control" type="text" id="address2" name="address2">
            </div>
            <div class="form-group">
                <label class="form-label" for="city">City <span class="required-star">*</span></label>
                <input class="form-control" type="text" id="city" name="city" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="state_or_province">State/Province <span class="required-star">*</span></label>
                <input class="form-control" type="text" id="state_or_province" name="state_or_province" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="country_code">Country Code <span class="required-star">*</span></label>
                <input class="form-control" type="text" id="country_code" name="country_code" required placeholder="GB, US, etc.">
            </div>
            <div class="form-group">
                <label class="form-label" for="postal_code">Postal Code <span class="required-star">*</span></label>
                <input class="form-control" type="text" id="postal_code" name="postal_code" required>
            </div>
        </fieldset>
        <!-- Custom fields -->
        <fieldset class="fieldset">
            <legend>Other Information</legend>
            <div id="custom-fields-section"></div>
        </fieldset>
        <button type="submit" class="btn">Sign Up</button>
    </form>
    <div id="signup-result"></div>
    <script>
        window.customFields = <?php echo json_encode($fields); ?>;
        function renderCustomFields() {
            let html = '';
            window.customFields.forEach(field => {
                const id = `field_${field.id}`;
                const label = field.label || field.name || '';
                const requiredAttr = field.required ? 'required' : '';
                const requiredStar = field.required ? '<span class="required-star">*</span>' : '';
                let inputHtml = '';
                switch (field.fieldType) {
                    case 'text':
                    case 'email':
                    case 'password':
                    case 'number':
                        inputHtml = `<input type="${field.fieldType}" id="${id}" name="${label}" class="form-control" ${requiredAttr}>`;
                        break;
                    case 'checkbox':
                        inputHtml = `<input type="checkbox" id="${id}" name="${label}" class="form-checkbox" value="1" ${requiredAttr}>
                            <label for="${id}" style="display:inline; font-weight:normal;">${field.options && field.options.items && field.options.items[0] ? field.options.items[0].label : label}</label>`;
                        break;
                    case 'radio':
                        if (field.options && field.options.items) {
                            inputHtml = field.options.items.map((opt, i) => `
                                <label style="display:inline; font-weight:normal;">
                                    <input type="radio" name="${label}" value="${opt.label}" id="${id}_${i}" class="form-radio" ${requiredAttr}> ${opt.label}
                                </label>
                            `).join(' ');
                        }
                        break;
                    case 'dropdown':
                    case 'select':
                        if (field.options && field.options.items) {
                            let helperLabel = field.options.helperLabel || `Select ${label}`;
                            inputHtml = `<select id="${id}" name="${label}" class="form-select" ${requiredAttr}>`
                                + `<option value="">${helperLabel}</option>`
                                + field.options.items.map(opt => `<option value="${opt.label}">${opt.label}</option>`).join('')
                                + `</select>`;
                        }
                        break;
                    default:
                        inputHtml = `<input type="text" id="${id}" name="${label}" class="form-control" ${requiredAttr}>`;
                }
                html += `
                    <div class="form-group mb-3" id="wrap_${id}">
                        <label for="${id}" class="form-label">${label}${requiredStar}</label>
                        ${field.description ? `<div class="form-text">${field.description}</div>` : ''}
                        ${inputHtml}
                    </div>
                `;
            });
            document.getElementById('custom-fields-section').innerHTML = html;
        }
        renderCustomFields();

        document.getElementById('signup-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            // Main fields
            let email = formData.get('email')?.trim();
            let first_name = formData.get('first_name')?.trim();
            let last_name = formData.get('last_name')?.trim();
            let password = formData.get('password');
            let company = formData.get('company')?.trim();
            let phone = formData.get('phone')?.trim();

            // Address array (only one address for this demo)
            let address = {
                address1: formData.get('address1')?.trim(),
                address2: formData.get('address2')?.trim(),
                address_type: "residential",
                city: formData.get('city')?.trim(),
                company: company,
                country_code: formData.get('country_code')?.trim().toUpperCase(),
                first_name: first_name,
                last_name: last_name,
                phone: phone,
                postal_code: formData.get('postal_code')?.trim(),
                state_or_province: formData.get('state_or_province')?.trim()
            };
            Object.keys(address).forEach(k => {
                if (address[k] === undefined || address[k] === null || address[k] === '') delete address[k];
            });
            let addresses = [address];

            // Custom fields
let form_fields = [];
// This JS will do what you want!
window.customFields.forEach(field => {
    const name = field.label || field.name || '';
    let value = '';

    if (field.fieldType === 'checkbox') {
        value = formData.has(name) ? "1" : "0";
    } else if (['radio', 'dropdown', 'select'].includes(field.fieldType)) {
        // Here, get the *label*, which is also the value in your store
        value = formData.get(name) || "";
        // Only accept value if it matches the options
        if (field.options && field.options.items && !field.options.items.some(opt => opt.value === value)) {
            return;
        }
    } else if (formData.has(name)) {
        value = formData.get(name);
    }
    if ((field.required || value !== "")) {
        form_fields.push({
            name: name,
            value: value   // This will be the label, e.g. "school 1"
        });
    }
});

            // Root customer object (API expects an array of customers)
            const customer = {
                email,
                first_name,
                last_name,
                company,
                phone,
                addresses,
                authentication: { new_password: password },
                trigger_account_created_notification: true,
                form_fields
            };

            const payload = [customer];

            console.log("Final Payload:", payload);

            document.getElementById('signup-result').innerHTML = "Registering...";
            try {
                const resp = await fetch('register-customer.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(payload)
                });
                const result = await resp.json();
                if (result.success) {
                    document.getElementById('signup-result').innerHTML = `<span style="color:green;">Account created! Check your email to confirm.</span>`;
                    this.reset();
                } else {
                    document.getElementById('signup-result').innerHTML = `<span style="color:red;">${result.error || 'Registration failed.'}</span>`;
                    console.error("Registration error:", result);
                }
            } catch (err) {
                document.getElementById('signup-result').innerHTML = `<span style="color:red;">Error: ${err.message}</span>`;
            }
        });
    </script>
</body>
</html>
