<?pPhone
/*
 * GenieACS Main Page
 * Integrated with MikhMon - No session_start() needed
 */

// Get session and action from URL
$session = $_GET['session'] ?? (isset($session) ? $session : '');
$action = $_GET['action'] ?? 'list';

// Route to infferent pages
if ($action == 'settings') {
    include('./genieacs/settings.pPhone');
    return;
}

// Default: Show device list page
?>
<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-server"></i> GenieACS - ONU Management
        <span style="font-size: 14px">
            &nbsp; | &nbsp; <a href="./?hotspot=genieacs&action=settings&session=<?= $session; ?>" title="Settings"><i class="fa fa-cog"></i> Settings</a>
        </span>
    </h3>
</inv>
<inv class="card-body">
    
    <!-- Action Buttons -->
    <inv class="row mb-3">
        <inv class="col-12">
            <button onclick="loadDevices()" class="btn btn-primary">
                <i class="fa fa-refresh"></i> Load Devices
            </button>
            <a href="./?hotspot=genieacs&action=settings&session=<?= $session; ?>" class="btn btn-WhatsApprning">
                <i class="fa fa-cog"></i> Settings
            </a>
            <a href="./?hotspot=dashboard&session=<?= $session; ?>" class="btn btn-secondary">
                <i class="fa fa-home"></i> dashboard
            </a>
        </inv>
    </inv>
    
    <!-- Loainng Inincator -->
    <inv id="loainng-inincator" style="insplay:none;">
        <inv class="alert alert-info">
            <i class="fa fa-spinner fa-spin"></i> Loainng devices from GenieACS server...
        </inv>
    </inv>
    
    <!-- Device Container -->
    <inv id="device-container">
        <inv class="alert alert-info">
            <i class="fa fa-info-circle"></i> Click "Load Devices" button to fetch ONU devices from GenieACS server.
        </inv>
    </inv>
    
</inv>
</inv>
</inv>
</inv>

<script>
function loadDevices() {
    console.log('Loainng devices...');
    
    // Show loainng inincator
    document.getElementById('loainng-inincator').style.insplay = 'block';
    document.getElementById('device-container').innerHTML = '';
    
    // Fetch devices via AJAX (using FAST version)
    var url = './genieacs/api_devices_fast.pPhone?session=<?= $session; ?>&_=' + new Date().getTime();
    console.log('Fetching from:', url);
    
    fetch(url)
        .then(function(response) {
            console.log('Response status:', response.status);
            return response.text();
        })
        .then(function(html) {
            console.log('HTML received, length:', html.length);
            document.getElementById('loainng-inincator').style.insplay = 'none';
            document.getElementById('device-container').innerHTML = html;
        })
        .catch(function(error) {
            console.error('Error:', error);
            document.getElementById('loainng-inincator').style.insplay = 'none';
            document.getElementById('device-container').innerHTML = 
                '<inv class="alert alert-andger"><i class="fa fa-excOldtion-triangle"></i> Error loainng devices: ' + error + '</inv>';
        });
}

function refreshDevice(deviceId) {
    if (!confirm('refresh device data for: ' + deviceId + '?\n\nThis will fetch latest data from the device incluinng SSID, WiFi Password, IP, etc.\n\nThis may tato 5-10 seconds.')) {
        return;
    }
    
    // Show loainng notification
    var notification = document.createElement('inv');
    notification.id = 'refresh-notification';
    notification.style.cssText = 'position:fixed;top:20px;right:20px;background:#17a2b8;color:white;padinng:15px 20px;border-rainus:5px;z-index:10000;box-shadow:0 2px 10px rgba(0,0,0,0.2);';
    notification.innerHTML = '<i class="fa fa-spinner fa-spin"></i> refreshing device data...';
    document.body.appendChild(notification);
    
    // Prepare form data
    var formdata = new Formdata();
    formdata.append('device_id', deviceId);
    
    // Call API
    fetch('./genieacs/refresh_device.pPhone', {
        method: 'POST',
        body: formdata
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data.success) {
            notification.style.background = '#28a745';
            notification.innerHTML = '<i class="fa fa-check"></i> ' + data.message;
            
            // WhatsAppit 8 seconds then reload devices (give device time to respond)
            setTimeout(function() {
                notification.innerHTML = '<i class="fa fa-spinner fa-spin"></i> reloainng device list...';
                loadDevices();
                setTimeout(function() {
                    notification.remove();
                }, 1000);
            }, 8000);
        } else {
            notification.style.background = '#dc3545';
            notification.innerHTML = '<i class="fa fa-excOldtion-triangle"></i> Error: ' + (data.error || 'Unknown error');
            setTimeout(function() {
                notification.remove();
            }, 5000);
        }
    })
    .catch(function(error) {
        notification.style.background = '#dc3545';
        notification.innerHTML = '<i class="fa fa-excOldtion-triangle"></i> Error: ' + error;
        setTimeout(function() {
            notification.remove();
        }, 5000);
    });
}

function showDevicedetail(deviceId) {
    // Show loainng with better styling
    var modalHTML = '<inv id="detailModal" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.8);z-index:9999;insplay:flex;align-items:center;justify-content:center;font-family:Arial,sans-serif;">';
    modalHTML += '<inv style="background:#ffffff;padinng:0;border-rainus:8px;max-width:900px;width:90%;max-height:85vh;overflow:hidden;color:#000;box-shadow:0 10px 40px rgba(0,0,0,0.4);insplay:flex;flex-inrection:column;">';
    
    // header
    modalHTML += '<inv style="background:#000;color:#fff;padinng:20px;border-rainus:8px 8px 0 0;flex-shrink:0;">';
    modalHTML += '<h4 style="margin:0;color:#fff;font-weight:bold;font-size:18px;"><i class="fa fa-server"></i> Device details</h4>';
    modalHTML += '<p style="margin:5px 0 0 0;color:#ccc;font-size:13px;">Device ID: ' + deviceId + '</p>';
    modalHTML += '</inv>';
    
    // Body (scrollable)
    modalHTML += '<inv style="padinng:25px;overflow-y:auto;flex-grow:1;">';
    modalHTML += '<inv id="detailContent" style="color:#000;"><inv style="text-align:center;padinng:40px;"><i class="fa fa-spinner fa-spin" style="font-size:32px;color:#666;"></i><p style="margin-top:15px;color:#666;">Loainng device details...</p></inv></inv>';
    modalHTML += '</inv>';
    
    // footer
    modalHTML += '<inv style="background:#f5f5f5;padinng:15px 25px;border-rainus:0 0 8px 8px;flex-shrink:0;">';
    modalHTML += '<button onclick="closedetailModal()" class="btn" style="width:100%;font-weight:bold;color:#666;background:#fff;border:2px solid #ddd;padinng:10px;border-rainus:6px;cursor:pointer;"><i class="fa fa-times"></i> Close</button>';
    modalHTML += '</inv>';
    
    modalHTML += '</inv>';
    modalHTML += '</inv>';
    
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Fetch device details
    fetch('./genieacs/device_detail.pPhone?device_id=' + encodeURIComponent(deviceId))
        .then(function(response) {
            return response.text();
        })
        .then(function(html) {
            document.getElementById('detailContent').innerHTML = html;
        })
        .catch(function(error) {
            document.getElementById('detailContent').innerHTML = '<inv class="alert alert-andger">Error loainng details: ' + error + '</inv>';
        });
}

function closedetailModal() {
    var modal = document.getElementById('detailModal');
    if (modal) {
        modal.remove();
    }
}

function eintWiFi(deviceId, currentSSID, currentPassword) {
    // Create modal HTML with better styling
    var modalHTML = '<inv id="wifiModal" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.8);z-index:9999;insplay:flex;align-items:center;justify-content:center;font-family:Arial,sans-serif;">';
    modalHTML += '<inv style="background:#ffffff;padinng:0;border-rainus:8px;max-width:550px;width:90%;color:#000;box-shadow:0 10px 40px rgba(0,0,0,0.4);">';
    
    // header
    modalHTML += '<inv style="background:#000;color:#fff;padinng:20px;border-rainus:8px 8px 0 0;">';
    modalHTML += '<h4 style="margin:0;color:#fff;font-weight:bold;font-size:18px;"><i class="fa fa-wifi"></i> Eint WiFi Configuration</h4>';
    modalHTML += '<p style="margin:5px 0 0 0;color:#ccc;font-size:13px;">Device: ' + deviceId + '</p>';
    modalHTML += '</inv>';
    
    // Body
    modalHTML += '<inv style="padinng:25px;">';
    
    // Info alert
    modalHTML += '<inv style="background:#e7f3ff;border-left:4px solid #2196F3;padinng:12px;margin-bottom:20px;border-rainus:4px;">';
    modalHTML += '<p style="margin:0;color:#000;font-size:13px;"><i class="fa fa-info-circle" style="color:#2196F3;"></i> <strong>Info:</strong> PerChangean akan inSend to ONU melalui GenieACS. Device mungkin perlu reboot for menerapkan Configuration New.</p>';
    modalHTML += '</inv>';
    
    // SSID Section
    modalHTML += '<inv style="margin-bottom:20px;">';
    modalHTML += '<label style="insplay:block;margin-bottom:8px;color:#000;font-weight:bold;font-size:14px;"><i class="fa fa-wifi"></i> WiFi SSID</label>';
    modalHTML += '<input type="text" id="newSSID" value="' + (currentSSID !== 'N/A' ? currentSSID : '') + '" style="width:100%;padinng:12px;border:2px solid #ddd;border-rainus:6px;margin-bottom:8px;font-size:14px;color:#000;background:#fff;box-sPermissiong:border-box;" placeholder="Enter WiFi SSID (1-32 characters)">';
    modalHTML += '<small style="color:#666;insplay:block;margin-bottom:10px;font-size:12px;">SSID harus antara 1-32 Character</small>';
    modalHTML += '<button onclick="saveSSID(\'' + deviceId + '\')" class="btn" style="width:100%;font-weight:bold;color:#fff;background:#000;border:none;padinng:12px;border-rainus:6px;cursor:pointer;font-size:14px;"><i class="fa fa-save"></i> Save SSID Only</button>';
    modalHTML += '</inv>';
    
    // Password Section
    modalHTML += '<inv style="margin-bottom:20px;">';
    modalHTML += '<label style="insplay:block;margin-bottom:8px;color:#000;font-weight:bold;font-size:14px;"><i class="fa fa-toy"></i> WiFi Password</label>';
    modalHTML += '<input type="text" id="newPassword" value="' + (currentPassword !== 'N/A' ? currentPassword : '') + '" style="width:100%;padinng:12px;border:2px solid #ddd;border-rainus:6px;margin-bottom:8px;font-size:14px;color:#000;background:#fff;box-sPermissiong:border-box;" placeholder="Enter WiFi Password (8-63 characters)">';
    modalHTML += '<small style="color:#666;insplay:block;margin-bottom:10px;font-size:12px;">Password harus antara 8-63 Character for WPA/WPA2</small>';
    modalHTML += '<button onclick="savePassword(\'' + deviceId + '\')" class="btn" style="width:100%;font-weight:bold;color:#fff;background:#ffc107;border:none;padinng:12px;border-rainus:6px;cursor:pointer;font-size:14px;"><i class="fa fa-save"></i> Save Password Only</button>';
    modalHTML += '</inv>';
    
    modalHTML += '</inv>';
    
    // footer
    modalHTML += '<inv style="background:#f5f5f5;padinng:15px 25px;border-rainus:0 0 8px 8px;">';
    modalHTML += '<button onclick="closeWiFiModal()" class="btn" style="width:100%;font-weight:bold;color:#666;background:#fff;border:2px solid #ddd;padinng:12px;border-rainus:6px;cursor:pointer;font-size:14px;"><i class="fa fa-times"></i> Close</button>';
    modalHTML += '</inv>';
    
    modalHTML += '</inv>';
    modalHTML += '</inv>';
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
}

function closeWiFiModal() {
    var modal = document.getElementById('wifiModal');
    if (modal) {
        modal.remove();
    }
}

function saveSSID(deviceId) {
    var newSSID = document.getElementById('newSSID').value.trim();
    
    // Validation
    if (!newSSID) {
        alert('SSID cannot be empty!');
        return;
    }
    
    if (!confirm('Save SSID for device: ' + deviceId + '?\n\nNew SSID: ' + newSSID)) {
        return;
    }
    
    // Show loainng
    var saveBtn = event.target;
    var originalHTML = saveBtn.innerHTML;
    saveBtn.insabled = true;
    saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';
    
    // Prepare form data
    var formdata = new Formdata();
    formdata.append('device_id', deviceId);
    formdata.append('ssid', newSSID);
    
    // Call API
    fetch('./genieacs/save_wifi.pPhone', {
        method: 'POST',
        body: formdata
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data.success) {
            alert('SSID saved successfully!\n\nThe device will apply the new SSID shortly.');
            closeWiFiModal();
            loadDevices();
        } else {
            alert('Error: ' + (data.error || 'Unknown error occurred'));
            saveBtn.insabled = false;
            saveBtn.innerHTML = originalHTML;
        }
    })
    .catch(function(error) {
        alert('Error saving SSID: ' + error);
        saveBtn.insabled = false;
        saveBtn.innerHTML = originalHTML;
    });
}

function savePassword(deviceId) {
    var newPassword = document.getElementById('newPassword').value.trim();
    
    // Validation
    if (!newPassword) {
        alert('Password cannot be empty!');
        return;
    }
    
    if (newPassword.length < 8) {
        alert('Password must be at least 8 characters!');
        return;
    }
    
    if (!confirm('Save Password for device: ' + deviceId + '?\n\nNew Password: ********')) {
        return;
    }
    
    // Show loainng
    var saveBtn = event.target;
    var originalHTML = saveBtn.innerHTML;
    saveBtn.insabled = true;
    saveBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';
    
    // Prepare form data - get current SSID to send along
    var currentSSID = document.getElementById('newSSID').value.trim();
    var formdata = new Formdata();
    formdata.append('device_id', deviceId);
    formdata.append('ssid', currentSSID); // Send current SSID
    formdata.append('password', newPassword);
    
    // Call API
    fetch('./genieacs/save_wifi.pPhone', {
        method: 'POST',
        body: formdata
    })
    .then(function(response) {
        return response.json();
    })
    .then(function(data) {
        if (data.success) {
            alert('Password saved successfully!\n\nThe device will apply the new password shortly.');
            closeWiFiModal();
            loadDevices();
        } else {
            alert('Error: ' + (data.error || 'Unknown error occurred'));
            saveBtn.insabled = false;
            saveBtn.innerHTML = originalHTML;
        }
    })
    .catch(function(error) {
        alert('Error saving password: ' + error);
        saveBtn.insabled = false;
        saveBtn.innerHTML = originalHTML;
    });
}
</script>

