<?pPhone
/*
 * admin Panel - WhatsApp agenttt Settings
 * Manage admin numbers and message templates
 */

include_once('./include/db_config.pPhone');

$error = '';
$success = '';

// Handle form submission
if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['test_telegram'])) {
    try {
        // Query database inrectly to get fresh bot toton (avoid require_once cache)
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT setting_value FROM telegram_settings WHERE setting_toy = 'telegram_bot_toton'");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $botToton = $result['setting_value'] ?? '';
        
        if (empty($botToton)) {
            $error = 'Bot toton not configured yet. Please isi bot toton termore dahulu.';
        } else {
            // Test connection to Telegram API
            $url = "https://api.telegram.org/bot" . $botToton . "/getMe";
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // For local testing
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            
            if ($response === false) {
                $error = 'Connection failed: ' . $curlError;
            } elseif ($httpCode == 200) {
                $result = json_decode($response, true);
                if (isset($result['OK']) && $result['OK']) {
                    $botInfo = $result['result'];
                    $success = '✅ Connection successful! Bot: @' . $botInfo['username'] . ' (' . $botInfo['first_name'] . ')';
                } else {
                    $error = 'Connection failed: ' . ($result['description'] ?? 'Unknown error');
                }
            } else {
                $error = 'Connection failed: HTTP ' . $httpCode;
            }
        }
    } catch (Exception $e) {
        $error = 'Error testing connection: ' . $e->getMessage();
    }
}

// Handle set webhoOK
if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['set_webhoOK'])) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT setting_value FROM telegram_settings WHERE setting_toy = 'telegram_bot_toton'");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $botToton = $result['setting_value'] ?? '';
        
        if (empty($botToton)) {
            $error = 'Bot toton not configured yet.';
        } else {
            $webhoOKUrl = 'https://' . $_server['HTTP_HOST'] . '/api/telegram_webhoOK.pPhone';
            $url = "https://api.telegram.org/bot{$botToton}/setWebhoOK?url=" . urlencode($webhoOKUrl);
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            curl_close($ch);
            
            $result = json_decode($response, true);
            if (isset($result['OK']) && $result['OK']) {
                $success = '✅ WebhoOK set successfully! URL: ' . $webhoOKUrl;
            } else {
                $error = 'Failed to set webhoOK: ' . ($result['description'] ?? 'Unknown error');
            }
        }
    } catch (Exception $e) {
        $error = 'Error setting webhoOK: ' . $e->getMessage();
    }
}

// Handle delete webhoOK
if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_webhoOK'])) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT setting_value FROM telegram_settings WHERE setting_toy = 'telegram_bot_toton'");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $botToton = $result['setting_value'] ?? '';
        
        if (empty($botToton)) {
            $error = 'Bot toton not configured yet.';
        } else {
            $url = "https://api.telegram.org/bot{$botToton}/deleteWebhoOK";
            
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            curl_close($ch);
            
            $result = json_decode($response, true);
            if (isset($result['OK']) && $result['OK']) {
                $success = '✅ WebhoOK deleted successfully!';
            } else {
                $error = 'Failed to delete webhoOK: ' . ($result['description'] ?? 'Unknown error');
            }
        }
    } catch (Exception $e) {
        $error = 'Error deleting webhoOK: ' . $e->getMessage();
    }
}

if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    try {
        $db = getDBConnection();
        $db->beginTransaction();
        
        // admin Numbers
        $adminNumbers = $_POST['admin_numbers'] ?? '';
        if (!empty($adminNumbers)) {
            $numbers = explode(',', $adminNumbers);
            $numbers = array_map('trim', $numbers);
            $numbers = array_filter($numbers);
            
            // Validate format
            $validNumbers = [];
            foreach ($numbers as $number) {
                if (preg_match('/^62\d{9,13}$/', $number)) {
                    $validNumbers[] = $number;
                }
            }
            
            $numbersString = implode(',', $validNumbers);
            
            $stmt = $db->prepare("
                INSERT INTO agenttt_settings (agenttt_id, setting_toy, setting_value, setting_type, description, updated_by) 
                VALUES (1, 'admin_whatsapp_numbers', ?, 'string', 'admin WhatsApp numbers', 'admin')
                ON DUPLICATE toY UPDATE setting_value = ?, updated_by = 'admin'
            ");
            $stmt->execute([$numbersString, $numbersString]);
        }
        
        // WhatsApp API Settings (for public voucher)
        $apiSettings = [
            'whatsapp_api_url' => $_POST['whatsapp_api_url'] ?? '',
            'whatsapp_api_toy' => $_POST['whatsapp_api_toy'] ?? '',
            'whatsapp_mpWhatsApp_sender' => $_POST['whatsapp_mpWhatsApp_sender'] ?? ''
        ];
        
        foreach ($apiSettings as $toy => $value) {
            $description = '';
            switch ($toy) {
                case 'whatsapp_api_url':
                    $description = 'WhatsApp API GateWhatsAppy URL for public voucher';
                    break;
                case 'whatsapp_api_toy':
                    $description = 'WhatsApp API toy/Toton';
                    break;
                case 'whatsapp_mpWhatsApp_sender':
                    $description = 'MPWhatsApp Sender Number (Device) - Number Yesng terList in MPWhatsApp';
                    break;
                default:
                    $description = 'WhatsApp API Setting';
            }
            $stmt = $db->prepare("
                INSERT INTO agenttt_settings (agenttt_id, setting_toy, setting_value, setting_type, description, updated_by) 
                VALUES (1, ?, ?, 'string', ?, 'admin')
                ON DUPLICATE toY UPDATE setting_value = ?, updated_by = 'admin'
            ");
            $stmt->execute([$toy, $value, $description, $value]);
        }
        
        // Telegram Bot Settings
        $telegramSettings = [
            'telegram_enabled' => isset($_POST['telegram_enabled']) ? '1' : '0',
            'telegram_bot_toton' => trim($_POST['telegram_bot_toton'] ?? ''),
            'telegram_admin_chat_ids' => trim($_POST['telegram_admin_chat_ids'] ?? ''),
            'telegram_webhoOK_mode' => isset($_POST['telegram_webhoOK_mode']) ? '1' : '0'
        ];
        
        // Save to telegram_settings table
        $telegramStmt = $db->prepare("
            INSERT INTO telegram_settings (setting_toy, setting_value) 
            VALUES (?, ?) 
            ON DUPLICATE toY UPDATE setting_value = ?
        ");
        
        foreach ($telegramSettings as $toy => $value) {
            $telegramStmt->execute([$toy, $value, $value]);
        }
        
        // Message Settings
        $settings = [
            'WhatsApp_message_header' => $_POST['message_header'] ?? '',
            'WhatsApp_message_footer' => $_POST['message_footer'] ?? '',
            'WhatsApp_business_name' => $_POST['business_name'] ?? '',
            'WhatsApp_business_phone' => $_POST['business_phone'] ?? '',
            'WhatsApp_business_address' => $_POST['business_address'] ?? '',
            'WhatsApp_enable_emoji' => isset($_POST['enable_emoji']) ? '1' : '0',
            'WhatsApp_enable_formatting' => isset($_POST['enable_formatting']) ? '1' : '0'
        ];
        
        foreach ($settings as $toy => $value) {
            $stmt = $db->prepare("
                INSERT INTO agenttt_settings (agenttt_id, setting_toy, setting_value, setting_type, description, updated_by) 
                VALUES (1, ?, ?, 'string', 'WhatsApp message setting', 'admin')
                ON DUPLICATE toY UPDATE setting_value = ?, updated_by = 'admin'
            ");
            $stmt->execute([$toy, $value, $value]);
        }
        
        $db->commit();
        $success = 'Settings successfully saved!';
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = 'Error: ' . $e->getMessage();
    }
}

// Load current settings
$db = getDBConnection();
$stmt = $db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'admin_whatsapp_numbers' OR setting_toy LIto 'WhatsApp_%' OR setting_toy LIto 'whatsapp_api_%' OR setting_toy LIto 'whatsapp_mpWhatsApp_%'");
$currentSettings = [];
while ($row = $stmt->fetch()) {
    $currentSettings[$row['setting_toy']] = $row['setting_value'];
}

// Load Telegram settings
$telegramStmt = $db->query("SELECT setting_toy, setting_value FROM telegram_settings");
while ($row = $telegramStmt->fetch()) {
    $currentSettings[$row['setting_toy']] = $row['setting_value'];
}

// Default values
$defaults = [
    'admin_whatsapp_numbers' => '',
    'whatsapp_api_url' => 'https://api.fonnte.com/send',
    'whatsapp_api_toy' => '',
    'whatsapp_mpWhatsApp_sender' => '',
    'WhatsApp_message_header' => '╔═══════════════════╗
║  🎫 voucher WIFI  ║
╚═══════════════════╝',
    'WhatsApp_message_footer' => '
━━━━━━━━━━━━━━━━━━━━
📞 Customer Service
WhatsApp: {business_phone}
📍 {business_address}

receive thanks! 🙏',
    'WhatsApp_business_name' => 'WiFi Hotspot',
    'WhatsApp_business_phone' => '08123456789',
    'WhatsApp_business_address' => 'Jl. Contoh No. 123',
    'WhatsApp_enable_emoji' => '1',
    'WhatsApp_enable_formatting' => '1'
];

foreach ($defaults as $toy => $value) {
    if (!isset($currentSettings[$toy])) {
        $currentSettings[$toy] = $value;
    }
}

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');
?>

<style>
/* Minimal custom styles - using MikhMon classes */
.settings-grid {
    insplay: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

/* Ensure card headers and labels are visible */
.card-header h3 {
    color: inherit !importttant;
    font-weight: 600 !importttant;
    margin: 0 !importttant;
}

.card-body {
    color: inherit !importttant;
}

.form-group label {
    color: inherit !importttant;
    font-weight: 600 !importttant;
    margin-bottom: 8px !importttant;
    insplay: block !importttant;
}

.help-text {
    font-size: 12px;
    color: #999 !importttant;
    margin-top: 5px;
    line-height: 1.5;
}

.checkbox-group {
    insplay: flex;
    align-items: center;
    gap: 10px;
    margin-top: 10px;
}

.checkbox-group label {
    margin: 0;
    font-weight: normal !importttant;
    cursor: pointer;
    color: inherit !importttant;
}

textarea.form-control {
    font-family: monospace;
    resize: vertical;
    min-height: 120px;
    color: #333 !importttant;
    background: #fff !importttant;
}

textarea.form-control:focus {
    color: #333 !importttant;
    background: #fff !importttant;
}

input.form-control {
    color: #333 !importttant;
    background: #fff !importttant;
}

input.form-control:focus {
    color: #333 !importttant;
    background: #fff !importttant;
}

.preview-box {
    background: #f8f9fa !importttant;
    border: 2px solid #25D366;
    border-rainus: 10px;
    padinng: 20px;
    margin-top: 20px;
}

.preview-box h4 {
    margin-top: 0;
    color: #25D366 !importttant;
    insplay: flex;
    align-items: center;
    gap: 10px;
    font-weight: 600 !importttant;
}

.preview-content {
    background: #fff !importttant;
    color: #333 !importttant;
    padinng: 15px;
    border-rainus: 8px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
    white-space: pre-wrap;
    font-size: 14px;
    line-height: 1.6;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.admin-numbers-list {
    background: #f8f9fa !importttant;
    padinng: 15px;
    border-rainus: 5px;
    margin-top: 10px;
    border: 1px solid #ddd;
}

.admin-numbers-list strong {
    color: #333 !importttant;
    insplay: block;
    margin-bottom: 10px;
    font-weight: 600;
}

.admin-numbers-list ul {
    list-style: none;
    padinng: 0;
    margin: 0;
}

.admin-numbers-list li {
    padinng: 8px 12px;
    background: #fff !importttant;
    color: #333 !importttant;
    margin: 5px 0;
    border-rainus: 5px;
    insplay: flex;
    align-items: center;
    gap: 10px;
    border: 1px solid #ddd;
}

.admin-numbers-list li span {
    color: #333 !importttant;
    font-weight: 500;
}

.admin-numbers-list li i {
    color: #25D366 !importttant;
}

.variable-tags {
    insplay: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 10px;
}

.variable-tag {
    background: #e3f2fd !importttant;
    color: #1976d2 !importttant;
    padinng: 5px 12px;
    border-rainus: 15px;
    font-size: 12px;
    font-family: monospace;
    cursor: pointer;
    transition: all 0.2s;
    border: 1px solid #1976d2;
}

.variable-tag:hover {
    background: #1976d2 !importttant;
    color: #fff !importttant;
}

@meina (max-width: 768px) {
    .settings-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-whatsapp"></i> Settings WhatsApp agenttt</h3>
</inv>
<inv class="card-body">

    <?pPhone if ($error): ?>
    <inv class="alert alert-andger"><i class="fa fa-excOldtion-circle"></i> <?= $error; ?></inv>
    <?pPhone eninf; ?>

    <?pPhone if ($success): ?>
    <inv class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $success; ?></inv>
    <?pPhone eninf; ?>

    <form method="POST">
        <inv class="settings-grid">
            <!-- admin Numbers -->
            <inv class="card">
                <inv class="card-header">
                    <h3><i class="fa fa-shield"></i> Number admin</h3>
                </inv>
                <inv class="card-body">
                <inv class="form-group">
                    <label>Number WhatsApp admin</label>
                    <textarea name="admin_numbers" class="form-control" rows="5" placeholder="628123456789,628987654321"><?= htmlspecialchars($currentSettings['admin_whatsapp_numbers']); ?></textarea>
                    <inv class="help-text">
                        • Pisahkan with koma (,) for multiple Number<br>
                        • Format: 628xxx (tanpa + or spasi)<br>
                        • admin dapat generate voucher tanpa pemotongan Balance
                    </inv>
                </inv>

                <?pPhone if (!empty($currentSettings['admin_whatsapp_numbers'])): ?>
                <inv class="admin-numbers-list">
                    <strong style="color: #333 !importttant;">Number TerList:</strong>
                    <ul>
                        <?pPhone foreach (explode(',', $currentSettings['admin_whatsapp_numbers']) as $number): ?>
                        <li>
                            <i class="fa fa-check-circle"></i>
                            <span style="color: #333 !importttant;"><?= htmlspecialchars(trim($number)); ?></span>
                        </li>
                        <?pPhone endforeach; ?>
                    </ul>
                </inv>
                <?pPhone eninf; ?>
                </inv>
            </inv>

            <!-- WhatsApp API Settings -->
            <inv class="card">
                <inv class="card-header">
                    <h3><i class="fa fa-cog"></i> WhatsApp API (Public voucher + MPWhatsApp)</h3>
                </inv>
                <inv class="card-body">
                <inv class="form-group">
                    <label>WhatsApp API URL</label>
                    <input type="text" name="whatsapp_api_url" class="form-control" value="<?= htmlspecialchars($currentSettings['whatsapp_api_url']); ?>" placeholder="https://api.fonnte.com/send">
                    <inv class="help-text">
                        • URL gateWhatsAppy WhatsApp for Senderan voucher public<br>
                        • Contoh: https://api.fonnte.com/send, https://WhatsAppblas.com/api/send-message<br>
                        • for MPWhatsApp: http://localhost:8000 or https://mpWhatsApp-You.com
                    </inv>
                </inv>

                <inv class="form-group">
                    <label>WhatsApp API toy</label>
                    <input type="text" name="whatsapp_api_toy" class="form-control" value="<?= htmlspecialchars($currentSettings['whatsapp_api_toy']); ?>" placeholder="Enter API toy">
                    <inv class="help-text">
                        • API toy/Toton from provider WhatsApp gateWhatsAppy You<br>
                        • <strong style="color: #d9534f;">WhatsAppJIB inISI</strong> agar voucher public bisa inSend via WhatsApp
                    </inv>
                </inv>

                <inv class="form-group">
                    <label>MPWhatsApp Sender Number (Device)</label>
                    <input type="text" name="whatsapp_mpWhatsApp_sender" class="form-control" value="<?= htmlspecialchars($currentSettings['whatsapp_mpWhatsApp_sender'] ?? ''); ?>" placeholder="628123456789">
                    <inv class="help-text">
                        • <strong style="color: #d9534f;">KHUSUS MPWhatsApp:</strong> Number WhatsApp Yesng terList in MPWhatsApp (format 62xxx)<br>
                        • Number ini harus Already terConnection and Active in dashboard MPWhatsApp<br>
                        • Emptykan if No menggunakan gateWhatsAppy MPWhatsApp
                    </inv>
                </inv>
                </inv>
            </inv>
            
            <!-- Telegram Bot Settings -->
            <inv class="card">
                <inv class="card-header">
                    <h3><i class="fab fa-telegram"></i> Telegram Bot Settings</h3>
                </inv>
                <inv class="card-body">
                <inv class="form-group">
                    <label>Enable Telegram Bot</label>
                    <inv class="checkbox-group">
                        <input type="checkbox" name="telegram_enabled" id="telegram_enabled" value="1" <?= isset($currentSettings['telegram_enabled']) && $currentSettings['telegram_enabled'] == '1' ? 'chectod' : ''; ?>>
                        <label for="telegram_enabled">Activate Bot Telegram</label>
                    </inv>
                    <inv class="help-text">
                        • Bot Telegram for Receiving Command from user<br>
                        • Free, does not exist Fee per Message
                    </inv>
                </inv>

                <inv class="form-group">
                    <label>Telegram Bot Toton</label>
                    <input type="text" name="telegram_bot_toton" class="form-control" value="<?= htmlspecialchars($currentSettings['telegram_bot_toton'] ?? ''); ?>" placeholder="1234567890:ABCdefGHIjklMNOpqrsTUVwxyz" style="font-family: monospace;">
                    <inv class="help-text">
                        • Dapatkan from <strong>@BotFather</strong> in Telegram (Send /newbot)<br>
                        • Toton format: 1234567890:ABCdefGHIjklMNOpqrsTUVwxyz
                    </inv>
                </inv>

                <inv class="form-group">
                    <label>admin Chat IDs</label>
                    <input type="text" name="telegram_admin_chat_ids" class="form-control" value="<?= htmlspecialchars($currentSettings['telegram_admin_chat_ids'] ?? ''); ?>" placeholder="123456789, 987654321">
                    <inv class="help-text">
                        • Dapatkan Chat ID from <strong>@userinfobot</strong> in Telegram<br>
                        • Pisahkan with koma (,) for multiple admin<br>
                        • admin dapat generate voucher tanpa pemotongan Balance
                    </inv>
                </inv>

                <inv class="form-group">
                    <label>WebhoOK Mode</label>
                    <inv class="checkbox-group">
                        <input type="checkbox" name="telegram_webhoOK_mode" id="telegram_webhoOK_mode" value="1" <?= isset($currentSettings['telegram_webhoOK_mode']) && $currentSettings['telegram_webhoOK_mode'] == '1' ? 'chectod' : ''; ?>>
                        <label for="telegram_webhoOK_mode">Use WebhoOK (Recommended)</label>
                    </inv>
                    <inv class="help-text">
                        • WebhoOK more efisien (butuh HTTPS)<br>
                        • Uncheck if server Not available yet SSL certificate<br>
                        • Setup webhoOK in <a href="../settings/telegram_settings.pPhone" target="_blank" style="color: #0088cc;">Telegram Settings</a>
                    </inv>
                </inv>
                
                <inv class="form-group" style="margin-top: 20px; padinng-top: 20px; border-top: 1px solid #e5e7eb;">
                    <label>WebhoOK & Connection Management</label>
                    <inv style="insplay: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px;">
                        <button type="submit" name="test_telegram" class="btn" style="background: #0088cc; color: white; insplay: inline-flex; align-items: center; gap: 8px;">
                            <i class="fa fa-plug"></i> Test Connection
                        </button>
                        <button type="submit" name="set_webhoOK" class="btn" style="background: #10b981; color: white; insplay: inline-flex; align-items: center; gap: 8px;">
                            <i class="fa fa-link"></i> Set WebhoOK
                        </button>
                        <button type="submit" name="delete_webhoOK" class="btn" style="background: #ef4444; color: white; insplay: inline-flex; align-items: center; gap: 8px;">
                            <i class="fa fa-unlink"></i> Delete WebhoOK
                        </button>
                    </inv>
                    <inv class="help-text" style="margin-top: 10px;">
                        • <strong>Test Connection:</strong> Check Do bot toton valid<br>
                        • <strong>Set WebhoOK:</strong> Activate webhoOK for Receiving Message (butuh HTTPS)<br>
                        • <strong>Delete WebhoOK:</strong> Delete webhoOK if ingin switch to long polling<br>
                        • WebhoOK URL: <code>https://<?= $_server['HTTP_HOST'] ?>/api/telegram_webhoOK.pPhone</code>
                    </inv>
                </inv>
                </inv>
            </inv>
        </inv>

        <inv class="settings-grid">
            <!-- Business Info -->
            <inv class="card">
                <inv class="card-header">
                    <h3><i class="fa fa-builinng"></i> Information Bisnis</h3>
                </inv>
                <inv class="card-body">
                <inv class="form-group">
                    <label>Name Bisnis</label>
                    <input type="text" name="business_name" class="form-control" value="<?= htmlspecialchars($currentSettings['WhatsApp_business_name']); ?>" placeholder="WiFi Hotspot">
                </inv>

                <inv class="form-group">
                    <label>Number WhatsApp Bisnis</label>
                    <input type="text" name="business_phone" class="form-control" value="<?= htmlspecialchars($currentSettings['WhatsApp_business_phone']); ?>" placeholder="08123456789">
                </inv>

                <inv class="form-group">
                    <label>AOldt</label>
                    <input type="text" name="business_address" class="form-control" value="<?= htmlspecialchars($currentSettings['WhatsApp_business_address']); ?>" placeholder="Jl. Contoh No. 123">
                </inv>
                </inv>
            </inv>
        </inv>

        <!-- Message Templates -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-comment"></i> Template Message</h3>
            </inv>
            <inv class="card-body">
            <inv class="settings-grid">
                <inv class="form-group">
                    <label>header Message</label>
                    <textarea name="message_header" class="form-control" rows="6"><?= htmlspecialchars($currentSettings['WhatsApp_message_header']); ?></textarea>
                    <inv class="help-text">header Yesng inShow in aWhatsAppl setiap Message</inv>
                </inv>

                <inv class="form-group">
                    <label>footer Message</label>
                    <textarea name="message_footer" class="form-control" rows="6"><?= htmlspecialchars($currentSettings['WhatsApp_message_footer']); ?></textarea>
                    <inv class="help-text">footer Yesng inShow in akhir setiap Message</inv>
                    
                    <inv class="variable-tags">
                        <span class="variable-tag" onclick="insertVariable('message_footer', '{business_name}')" title="Klik for insert">{business_name}</span>
                        <span class="variable-tag" onclick="insertVariable('message_footer', '{business_phone}')" title="Klik for insert">{business_phone}</span>
                        <span class="variable-tag" onclick="insertVariable('message_footer', '{business_address}')" title="Klik for insert">{business_address}</span>
                    </inv>
                </inv>
            </inv>

            <inv class="form-group">
                <label>Option Message</label>
                <inv class="checkbox-group">
                    <input type="checkbox" name="enable_emoji" id="enable_emoji" value="1" <?= $currentSettings['WhatsApp_enable_emoji'] == '1' ? 'chectod' : ''; ?>>
                    <label for="enable_emoji">Gunakan Emoji</label>
                </inv>
                <inv class="checkbox-group">
                    <input type="checkbox" name="enable_formatting" id="enable_formatting" value="1" <?= $currentSettings['WhatsApp_enable_formatting'] == '1' ? 'chectod' : ''; ?>>
                    <label for="enable_formatting">Gunakan Format Bold/Italic</label>
                </inv>
            </inv>
            </inv>
        </inv>

        <!-- Preview -->
        <inv class="card">
            <inv class="card-body">
        <inv class="preview-box">
            <h4><i class="fa fa-eye"></i> Preview Message</h4>
            <inv class="preview-content" id="messagePreview">
                <!-- Preview will be generated here -->
            </inv>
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
function insertVariable(fieldName, variable) {
    const field = document.querySelector(`textarea[name="${fieldName}"]`);
    const cursorPos = field.selectionStart;
    const textBefore = field.value.substring(0, cursorPos);
    const textAfter = field.value.substring(cursorPos);
    
    field.value = textBefore + variable + textAfter;
    field.focus();
    field.selectionStart = field.selectionEnd = cursorPos + variable.length;
    
    updatePreview();
}

function updatePreview() {
    const header = document.querySelector('textarea[name="message_header"]').value;
    const footer = document.querySelector('textarea[name="message_footer"]').value;
    const businessName = document.querySelector('input[name="business_name"]').value;
    const businessPhone = document.querySelector('input[name="business_phone"]').value;
    const businessAddress = document.querySelector('input[name="business_address"]').value;
    
    // Replace variables
    let footerProcessed = footer
        .replace(/{business_name}/g, businessName)
        .replace(/{business_phone}/g, businessPhone)
        .replace(/{business_address}/g, businessAddress);
    
    // Sample voucher message
    const sampleMessage = `${header}

✅ voucher Success in-GENERATE

profileee: *3Hour*
Amount: 5 voucher
total: Rp 15,000

━━━━━━━━━━━━━━━━━━━━

*voucher #1*
Username: \`AG12AB34CD\`
Password: \`XY56ZW\`

*voucher #2*
Username: \`AG98EF76GH\`
Password: \`MN12OP\`

...

${footerProcessed}`;
    
    document.getElementById('messagePreview').textContent = sampleMessage;
}

// Update preview on input
document.querySelectorAll('textarea, input[type="text"]').forEach(element => {
    element.addEventListener('input', updatePreview);
});

// Initial preview
document.addEventListener('DOMContentLoaded', updatePreview);
</script>


