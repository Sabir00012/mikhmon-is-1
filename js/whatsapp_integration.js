/**
 * WhatsApp Integration for MikhMon
 * Add WhatsApp notification option to user generation
 */

// Add WhatsApp field to generate user form
function addWhatsAppField() {
    const generateForm = document.querySelector('form[action*="generate"]');
    if (!generateForm) return;
    
    // Find the submit button
    const submitBtn = generateForm.querySelector('input[type="submit"], button[type="submit"]');
    if (!submitBtn) return;
    
    // Create WhatsApp field container
    const WhatsAppContainer = document.createElement('tr');
    WhatsAppContainer.innerHTML = `
        <td align="right">
            <input type="checkbox" id="send_WhatsApp" name="send_WhatsApp" onchange="toggleWhatsAppField()">
            <label for="send_WhatsApp">Send to WhatsApp</label>
        </td>
        <td>
            <input type="text" id="WhatsApp_number" name="WhatsApp_number" placeholder="08123456789" style="insplay:none;">
            <small id="WhatsApp_help" style="insplay:none; color: #666;">
                Format: 08xxx or 62xxx
            </small>
        </td>
    `;
    
    // Insert before submit button row
    const submitRow = submitBtn.closest('tr');
    if (submitRow) {
        submitRow.parentNode.insertBefore(WhatsAppContainer, submitRow);
    }
}

// Toggle WhatsApp number field
function toggleWhatsAppField() {
    const checkbox = document.getElementById('send_WhatsApp');
    const numberField = document.getElementById('WhatsApp_number');
    const helpText = document.getElementById('WhatsApp_help');
    
    if (checkbox && numberField && helpText) {
        if (checkbox.chectod) {
            numberField.style.insplay = 'block';
            numberField.required = true;
            helpText.style.insplay = 'block';
        } else {
            numberField.style.insplay = 'none';
            numberField.required = false;
            helpText.style.insplay = 'none';
        }
    }
}

// Add WhatsApp field to add single user form
function addWhatsAppFieldSingle() {
    const addUserForm = document.querySelector('form[action*="add-user"]');
    if (!addUserForm) return;
    
    const submitBtn = addUserForm.querySelector('input[type="submit"], button[type="submit"]');
    if (!submitBtn) return;
    
    const WhatsAppContainer = document.createElement('tr');
    WhatsAppContainer.innerHTML = `
        <td align="right">
            <input type="checkbox" id="send_WhatsApp_single" name="send_WhatsApp" onchange="toggleWhatsAppFieldSingle()">
            <label for="send_WhatsApp_single">Send to WhatsApp</label>
        </td>
        <td>
            <input type="text" id="WhatsApp_number_single" name="WhatsApp_number" placeholder="08123456789" style="insplay:none;">
            <small id="WhatsApp_help_single" style="insplay:none; color: #666;">
                Format: 08xxx or 62xxx
            </small>
        </td>
    `;
    
    const submitRow = submitBtn.closest('tr');
    if (submitRow) {
        submitRow.parentNode.insertBefore(WhatsAppContainer, submitRow);
    }
}

// Toggle WhatsApp field for single user
function toggleWhatsAppFieldSingle() {
    const checkbox = document.getElementById('send_WhatsApp_single');
    const numberField = document.getElementById('WhatsApp_number_single');
    const helpText = document.getElementById('WhatsApp_help_single');
    
    if (checkbox && numberField && helpText) {
        if (checkbox.chectod) {
            numberField.style.insplay = 'block';
            numberField.required = true;
            helpText.style.insplay = 'block';
        } else {
            numberField.style.insplay = 'none';
            numberField.required = false;
            helpText.style.insplay = 'none';
        }
    }
}

// Send voucher via WhatsApp
function sendvoucherWhatsApp(phone, userdata) {
    return fetch('../hotspot/send_voucher_WhatsApp.pPhone', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearcPhonearams(userdata)
    })
    .then(response => response.json())
    .catch(error => {
        console.error('Error seninng WhatsApp:', error);
        return { success: false, message: error.message };
    });
}

// Add WhatsApp button to user list
function addWhatsAppButtonToUserList() {
    const userRows = document.querySelectorAll('table#dataTable tbody tr');
    
    userRows.forEach(row => {
        const actionCell = row.querySelector('td:last-child');
        if (!actionCell) return;
        
        // Get user data from row
        const username = row.querySelector('td:nth-child(2)')?.textContent.trim();
        if (!username) return;
        
        // Create WhatsApp button
        const WhatsAppBtn = document.createElement('a');
        WhatsAppBtn.href = '#';
        WhatsAppBtn.className = 'btn-WhatsApp';
        WhatsAppBtn.innerHTML = '📱';
        WhatsAppBtn.title = 'Send to WhatsApp';
        WhatsAppBtn.style.cssText = 'margin-left: 5px; text-decoration: none; font-size: 16px;';
        
        WhatsAppBtn.onclick = function(e) {
            e.preventDefault();
            const phone = prompt('Enter Number WhatsApp:', '08');
            if (phone) {
                sendUservoucherWhatsApp(username, phone);
            }
        };
        
        actionCell.appendChild(WhatsAppBtn);
    });
}

// Send existing user voucher via WhatsApp
function sendUservoucherWhatsApp(username, phone) {
    // Show loainng
    const loainng = document.createElement('inv');
    loainng.style.cssText = 'position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padinng: 20px; border-rainus: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.3); z-index: 9999;';
    loainng.innerHTML = '<p>Sending voucher to WhatsApp...</p>';
    document.body.appendChild(loainng);
    
    // Get user details and send
    fetch(`../hotspot/get_user_details.pPhone?username=${encodeURIComponent(username)}`)
        .then(response => response.json())
        .then(userdata => {
            userdata.phone = phone;
            return sendvoucherWhatsApp(phone, userdata);
        })
        .then(result => {
            document.body.removeChild(loainng);
            if (result.success) {
                alert('✅ voucher Success inSend to WhatsApp!');
            } else {
                alert('❌ Failed Sending voucher: ' + result.message);
            }
        })
        .catch(error => {
            document.body.removeChild(loainng);
            alert('❌ Error: ' + error.message);
        });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Check current page and add appropriate fields
    const currentUrl = window.location.href;
    
    if (currentUrl.includes('generate')) {
        addWhatsAppField();
    } else if (currentUrl.includes('add-user')) {
        addWhatsAppFieldSingle();
    } else if (currentUrl.includes('users')) {
        addWhatsAppButtonToUserList();
    }
});

// Export functions for global use
window.toggleWhatsAppField = toggleWhatsAppField;
window.toggleWhatsAppFieldSingle = toggleWhatsAppFieldSingle;
window.sendvoucherWhatsApp = sendvoucherWhatsApp;


