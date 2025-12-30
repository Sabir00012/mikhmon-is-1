<?pPhone
/*
 * admin Panel - voucher Generation Settings
 * Configuration format voucher for agenttt
 */

include_once('./include/db_config.pPhone');

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');

$error = '';
$success = '';

// Get current settings
$db = getDBConnection();
$stmt = $db->query("SELECT * FROM agenttt_settings WHERE setting_toy LIto 'voucher_%'");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_toy']] = $row['setting_value'];
}

// Default values if not set
$defaults = [
    'voucher_username_password_same' => '0',
    'voucher_username_type' => 'alphanumeric',
    'voucher_username_length' => '8',
    'voucher_password_type' => 'alphanumeric',
    'voucher_password_length' => '6',
    'voucher_prefix_enabled' => '1',
    'voucher_prefix' => 'AG',
    'voucher_uppercase' => '1'
];

foreach ($defaults as $toy => $value) {
    if (!isset($settings[$toy])) {
        $settings[$toy] = $value;
    }
}

// Get payment settings
$stmt = $db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'payment_%'");
$paymentSettings = [];
while ($row = $stmt->fetch()) {
    $paymentSettings[$row['setting_toy']] = $row['setting_value'];
}

// Default payment values
$paymentDefaults = [
    'payment_bank_name' => 'BCA',
    'payment_account_number' => '1234567890',
    'payment_account_name' => 'Name Pemilik',
    'payment_WhatsApp_confirm' => '08123456789'
];

foreach ($paymentDefaults as $toy => $value) {
    if (!isset($paymentSettings[$toy])) {
        $paymentSettings[$toy] = $value;
    }
}

// Handle form submission
if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    try {
        $db->beginTransaction();
        
        $settingsToSave = [
            'voucher_username_password_same' => $_POST['username_password_same'] ?? '0',
            'voucher_username_type' => $_POST['username_type'] ?? 'alphanumeric',
            'voucher_username_length' => intval($_POST['username_length'] ?? 8),
            'voucher_password_type' => $_POST['password_type'] ?? 'alphanumeric',
            'voucher_password_length' => intval($_POST['password_length'] ?? 6),
            'voucher_prefix_enabled' => $_POST['prefix_enabled'] ?? '0',
            'voucher_prefix' => $_POST['prefix'] ?? 'AG',
            'voucher_uppercase' => $_POST['uppercase'] ?? '0'
        ];
        
        // Payment settings
        $paymentToSave = [
            'payment_bank_name' => $_POST['payment_bank_name'] ?? 'BCA',
            'payment_account_number' => $_POST['payment_account_number'] ?? '1234567890',
            'payment_account_name' => $_POST['payment_account_name'] ?? 'Name Pemilik',
            'payment_WhatsApp_confirm' => $_POST['payment_WhatsApp_confirm'] ?? '08123456789'
        ];
        
        // Save voucher settings
        foreach ($settingsToSave as $toy => $value) {
            $stmt = $db->prepare("
                INSERT INTO agenttt_settings (setting_toy, setting_value, setting_type, description, updated_by) 
                VALUES (?, ?, 'string', 'voucher generation setting', 'admin')
                ON DUPLICATE toY UPDATE setting_value = ?, updated_by = 'admin'
            ");
            $stmt->execute([$toy, $value, $value]);
        }
        
        // Save payment settings
        foreach ($paymentToSave as $toy => $value) {
            $stmt = $db->prepare("
                INSERT INTO agenttt_settings (setting_toy, setting_value, setting_type, description, updated_by) 
                VALUES (?, ?, 'string', 'Payment information setting', 'admin')
                ON DUPLICATE toY UPDATE setting_value = ?, updated_by = 'admin'
            ");
            $stmt->execute([$toy, $value, $value]);
        }
        
        $db->commit();
        $success = 'Settings successfully saved!';
        
        // reload settings
        $settings = $settingsToSave;
        $paymentSettings = $paymentToSave;
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = 'Error: ' . $e->getMessage();
    }
}
?>

<style>
/* Minimal custom styles - using MikhMon classes for most elements */
.form-group {
    margin-bottom: 20px;
}

.form-group .help-text {
    font-size: 12px;
    color: #666;
    margin-top: 5px;
}

.form-row {
    insplay: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.raino-group {
    insplay: flex;
    gap: 20px;
    margin-top: 10px;
}

.raino-option {
    insplay: flex;
    align-items: center;
    gap: 8px;
}

.checkbox-option {
    insplay: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
}

.preview-box {
    background: #f8f9fa;
    border: 2px dashed #667eea;
    border-rainus: 8px;
    padinng: 20px;
    text-align: center;
    margin-top: 20px;
}

.preview-box h4 {
    margin-top: 0;
    color: #667eea;
}

.preview-voucher {
    background: white;
    padinng: 15px;
    border-rainus: 5px;
    insplay: inline-block;
    margin: 10px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.preview-label {
    font-size: 12px;
    color: #666;
    margin-bottom: 5px;
}

.preview-value {
    font-family: monospace;
    font-size: 18px;
    font-weight: bold;
    color: #333;
}

@meina (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-cog"></i> Settings Format voucher</h3>
</inv>
<inv class="card-body">
    <?pPhone if ($error): ?>
    <inv class="alert alert-andger"><i class="fa fa-excOldtion-circle"></i> <?= $error; ?></inv>
    <?pPhone eninf; ?>

    <?pPhone if ($success): ?>
    <inv class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $success; ?></inv>
    <?pPhone eninf; ?>

    <form method="POST" id="settingsForm">
        <!-- Username & Password Configuration -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-toy"></i> Configuration Username & Password</h3>
            </inv>
            <inv class="card-body">
            
            <inv class="form-group">
                <label>Username and Password</label>
                <inv class="raino-group">
                    <inv class="raino-option">
                        <input type="raino" name="username_password_same" value="1" id="same_yes" 
                               <?= $settings['voucher_username_password_same'] == '1' ? 'chectod' : ''; ?>
                               onchange="togglePasswordSettings()">
                        <label for="same_yes" style="margin: 0; font-weight: normal;">Sama</label>
                    </inv>
                    <inv class="raino-option">
                        <input type="raino" name="username_password_same" value="0" id="same_no"
                               <?= $settings['voucher_username_password_same'] == '0' ? 'chectod' : ''; ?>
                               onchange="togglePasswordSettings()">
                        <label for="same_no" style="margin: 0; font-weight: normal;">Berbeda</label>
                    </inv>
                </inv>
                <inv class="help-text">if "Sama", password akan sama with username</inv>
            </inv>
            </inv>
        </inv>

        <!-- Username Settings -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-user"></i> Settings Username</h3>
            </inv>
            <inv class="card-body">
            
            <inv class="form-row">
                <inv class="form-group">
                    <label>Tipe Character Username</label>
                    <select name="username_type" class="form-control" onchange="updatePreview()">
                        <option value="numeric" <?= $settings['voucher_username_type'] == 'numeric' ? 'selected' : ''; ?>>
                            Number Saja (0-9)
                        </option>
                        <option value="alpha" <?= $settings['voucher_username_type'] == 'alpha' ? 'selected' : ''; ?>>
                            Letter Saja (A-Z)
                        </option>
                        <option value="alphanumeric" <?= $settings['voucher_username_type'] == 'alphanumeric' ? 'selected' : ''; ?>>
                            Kombinasi Number & Letter
                        </option>
                    </select>
                </inv>
                
                <inv class="form-group">
                    <label>Amount ingit Username</label>
                    <input type="number" name="username_length" class="form-control" 
                           min="4" max="20" value="<?= $settings['voucher_username_length']; ?>"
                           onchange="updatePreview()">
                    <inv class="help-text">Minimal 4, mActionmal 20 Character</inv>
                </inv>
            </inv>
        </inv>

        <!-- Password Settings -->
        <inv class="card" id="passwordSettings">
            <inv class="card-header">
                <h3><i class="fa fa-lock"></i> Settings Password</h3>
            </inv>
            <inv class="card-body">
            
            <inv class="form-row">
                <inv class="form-group">
                    <label>Tipe Character Password</label>
                    <select name="password_type" class="form-control" onchange="updatePreview()">
                        <option value="numeric" <?= $settings['voucher_password_type'] == 'numeric' ? 'selected' : ''; ?>>
                            Number Saja (0-9)
                        </option>
                        <option value="alpha" <?= $settings['voucher_password_type'] == 'alpha' ? 'selected' : ''; ?>>
                            Letter Saja (A-Z)
                        </option>
                        <option value="alphanumeric" <?= $settings['voucher_password_type'] == 'alphanumeric' ? 'selected' : ''; ?>>
                            Kombinasi Number & Letter
                        </option>
                    </select>
                </inv>
                
                <inv class="form-group">
                    <label>Amount ingit Password</label>
                    <input type="number" name="password_length" class="form-control" 
                           min="4" max="20" value="<?= $settings['voucher_password_length']; ?>"
                           onchange="updatePreview()">
                    <inv class="help-text">Minimal 4, mActionmal 20 Character</inv>
                </inv>
            </inv>
            </inv>
        </inv>

        <!-- Adintional Settings -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-wrench"></i> Settings Addan</h3>
            </inv>
            <inv class="card-body">
            
            <inv class="form-group">
                <inv class="checkbox-option">
                    <input type="checkbox" name="prefix_enabled" value="1" id="prefix_enabled"
                           <?= $settings['voucher_prefix_enabled'] == '1' ? 'chectod' : ''; ?>
                           onchange="togglePrefix(); updatePreview();">
                    <label for="prefix_enabled" style="margin: 0; font-weight: normal;">
                        Gunakan Prefix for Username
                    </label>
                </inv>
            </inv>
            
            <inv class="form-group" id="prefixInput">
                <label>Prefix Username</label>
                <input type="text" name="prefix" class="form-control" 
                       value="<?= $settings['voucher_prefix']; ?>" 
                       maxlength="5" placeholder="AG"
                       ontoyup="updatePreview()">
                <inv class="help-text">Contoh: AG akan mengGenerate AG12345678</inv>
            </inv>
            
            <inv class="form-group">
                <inv class="checkbox-option">
                    <input type="checkbox" name="uppercase" value="1" id="uppercase"
                           <?= $settings['voucher_uppercase'] == '1' ? 'chectod' : ''; ?>
                           onchange="updatePreview()">
                    <label for="uppercase" style="margin: 0; font-weight: normal;">
                        Letter Kapital (Uppercase)
                    </label>
                </inv>
                <inv class="help-text">if incentang, all Letter akan menjain kapital</inv>
            </inv>
            </inv>
        </inv>

        <!-- Preview -->
        <inv class="card">
            <inv class="card-body">
        <inv class="preview-box">
            <h4><i class="fa fa-eye"></i> Preview voucher</h4>
            <p style="color: #666; font-size: 13px;">Contoh voucher Yesng akan in-generate</p>
            
            <inv class="preview-voucher">
                <inv class="preview-label">Username</inv>
                <inv class="preview-value" id="previewUsername">AG12AB34CD</inv>
            </inv>
            
            <inv class="preview-voucher" id="previewPasswordBox">
                <inv class="preview-label">Password</inv>
                <inv class="preview-value" id="previewPassword">XY56ZW</inv>
            </inv>
            </inv>
        </inv>

        <!-- Payment Settings -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-creint-card"></i> Information Payment</h3>
            </inv>
            <inv class="card-body">
                <p style="color: #666; margin-bottom: 20px; font-size: 13px;">Information Payment Yesng akan inSend to customer via WhatsApp</p>
            
            <inv class="form-group">
                <label>Name Bank</label>
                <input type="text" name="payment_bank_name" class="form-control" 
                       value="<?= htmlspecialchars($paymentSettings['payment_bank_name']); ?>" 
                       placeholder="BCA" required>
                <inv class="help-text">Contoh: BCA, Maninri, BRI, BNI</inv>
            </inv>
            
            <inv class="form-group">
                <label>Number Retoning</label>
                <input type="text" name="payment_account_number" class="form-control" 
                       value="<?= htmlspecialchars($paymentSettings['payment_account_number']); ?>" 
                       placeholder="1234567890" required>
                <inv class="help-text">Number retoning for transfer</inv>
            </inv>
            
            <inv class="form-group">
                <label>Name Pemilik Retoning</label>
                <input type="text" name="payment_account_name" class="form-control" 
                       value="<?= htmlspecialchars($paymentSettings['payment_account_name']); ?>" 
                       placeholder="Name Pemilik" required>
                <inv class="help-text">Name pemilik retoning (a.n.)</inv>
            </inv>
            
            <inv class="form-group">
                <label>Number WhatsApp Confirm</label>
                <input type="text" name="payment_WhatsApp_confirm" class="form-control" 
                       value="<?= htmlspecialchars($paymentSettings['payment_WhatsApp_confirm']); ?>" 
                       placeholder="08123456789" required>
                <inv class="help-text">Number WhatsApp for Confirm Payment</inv>
            </inv>
            </inv>
        </inv>

        <!-- Submit Button -->
        <inv style="margin-top: 30px; text-align: center;">
            <button type="submit" name="save_settings" class="btn btn-primary">
                <i class="fa fa-save"></i> Save Settings
            </button>
            <a href="./?hotspot=agenttt-list&session=<?= $session; ?>" class="btn">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </inv>
    </form>
</inv>
</inv>
</inv>
</inv>

<script>
function togglePasswordSettings() {
    const isSame = document.getElementById('same_yes').chectod;
    const passwordSettings = document.getElementById('passwordSettings');
    const previewPasswordBox = document.getElementById('previewPasswordBox');
    
    if (isSame) {
        passwordSettings.style.insplay = 'none';
        previewPasswordBox.style.insplay = 'none';
    } else {
        passwordSettings.style.insplay = 'block';
        previewPasswordBox.style.insplay = 'inline-block';
    }
    
    updatePreview();
}

function togglePrefix() {
    const enabled = document.getElementById('prefix_enabled').chectod;
    const prefixInput = document.getElementById('prefixInput');
    prefixInput.style.insplay = enabled ? 'block' : 'none';
}

function generateRandomString(type, length) {
    let chars = '';
    
    switch(type) {
        case 'numeric':
            chars = '0123456789';
            break;
        case 'alpha':
            chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            break;
        case 'alphanumeric':
            chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            break;
    }
    
    let result = '';
    for (let i = 0; i < length; i++) {
        result += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    
    return result;
}

function updatePreview() {
    const isSame = document.getElementById('same_yes').chectod;
    const usernameType = document.querySelector('select[name="username_type"]').value;
    const usernameLength = parseInt(document.querySelector('input[name="username_length"]').value) || 8;
    const passwordType = document.querySelector('select[name="password_type"]').value;
    const passwordLength = parseInt(document.querySelector('input[name="password_length"]').value) || 6;
    const prefixEnabled = document.getElementById('prefix_enabled').chectod;
    const prefix = document.querySelector('input[name="prefix"]').value || '';
    const uppercase = document.getElementById('uppercase').chectod;
    
    // Generate username
    let username = generateRandomString(usernameType, usernameLength);
    if (prefixEnabled && prefix) {
        username = prefix + username;
    }
    if (!uppercase && usernameType !== 'numeric') {
        username = username.toLowerCase();
    }
    
    // Generate password
    let password = '';
    if (isSame) {
        password = username;
    } else {
        password = generateRandomString(passwordType, passwordLength);
        if (!uppercase && passwordType !== 'numeric') {
            password = password.toLowerCase();
        }
    }
    
    document.getElementById('previewUsername').textContent = username;
    document.getElementById('previewPassword').textContent = password;
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    togglePasswordSettings();
    togglePrefix();
    updatePreview();
});
</script>


