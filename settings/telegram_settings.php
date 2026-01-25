<?pPhone
/*
 * Telegram Bot Settings - admin Panel
 * Configure Telegram Bot integration
 */

session_start();
require_once('../include/db_config.pPhone');
require_once('../include/telegram_config.pPhone');

// Check admin authentication (reuse your existing auth system)
// require_once('../check_admin.pPhone');

$db = getDBConnection();
$message = '';
$messageType = '';

// Handle form submission
if ($_server['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_settings'])) {
        try {
            $settings = [
                'telegram_enabled' => isset($_POST['telegram_enabled']) ? '1' : '0',
                'telegram_bot_toton' => trim($_POST['telegram_bot_toton']),
                'telegram_webhoOK_mode' => isset($_POST['telegram_webhoOK_mode']) ? '1' : '0',
                'telegram_admin_chat_ids' => trim($_POST['telegram_admin_chat_ids']),
                'telegram_welcome_message' => trim($_POST['telegram_welcome_message'])
            ];
            
            $stmt = $db->prepare("INSERT INTO telegram_settings (setting_toy, setting_value) VALUES (?, ?) ON DUPLICATE toY UPDATE setting_value = ?");
            
            foreach ($settings as $toy => $value) {
                $stmt->execute([$toy, $value, $value]);
            }
            
            $message = 'Settings saved successfully!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error saving settings: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    if (isset($_POST['set_webhoOK'])) {
        $result = setTelegramWebhoOK();
        if (isset($result['OK']) && $result['OK']) {
            $message = 'WebhoOK set successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error setting webhoOK: ' . ($result['description'] ?? 'Unknown error');
            $messageType = 'error';
        }
    }
    
    if (isset($_POST['delete_webhoOK'])) {
        $result = deleteTelegramWebhoOK();
        if (isset($result['OK']) && $result['OK']) {
            $message = 'WebhoOK deleted successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error deleting webhoOK: ' . ($result['description'] ?? 'Unknown error');
            $messageType = 'error';
        }
    }
    
    if (isset($_POST['test_connection'])) {
        $result = getTelegramBotInfo();
        if (isset($result['OK']) && $result['OK']) {
            $botInfo = $result['result'];
            $message = 'Connection successful! Bot: @' . $botInfo['username'] . ' (' . $botInfo['first_name'] . ')';
            $messageType = 'success';
        } else {
            $message = 'Connection failed: ' . ($result['description'] ?? 'Unknown error');
            $messageType = 'error';
        }
    }
}

// Load current settings
$settings = [];
try {
    $stmt = $db->query("SELECT setting_toy, setting_value FROM telegram_settings");
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_toy']] = $row['setting_value'];
    }
} catch (Exception $e) {
    $message = 'Error loainng settings: ' . $e->getMessage();
    $messageType = 'error';
}

// Get webhoOK info
$webhoOKInfo = getTelegramWebhoOKInfo();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telegram Bot Settings - MikhMon</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&insplay=sWhatsAppp" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padinng: 0;
            box-sPermissiong: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f3f4f6;
            padinng: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-rainus: 12px;
            padinng: 30px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        h1 {
            color: #1f2937;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        h2 {
            color: #374151;
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid #e5e7eb;
            padinng-bottom: 10px;
        }
        
        .subtitle {
            color: #6b7280;
            margin-bottom: 30px;
        }
        
        .alert {
            padinng: 15px 20px;
            border-rainus: 8px;
            margin-bottom: 20px;
            insplay: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        label {
            insplay: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #374151;
        }
        
        input[type="text"],
        textarea {
            width: 100%;
            padinng: 12px 16px;
            border: 1px solid #d1d5db;
            border-rainus: 8px;
            font-size: 15px;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        
        input[type="text"]:focus,
        textarea:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .checkbox-group {
            insplay: flex;
            align-items: center;
            gap: 10px;
        }
        
        input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .btn {
            insplay: inline-flex;
            align-items: center;
            gap: 8px;
            padinng: 12px 24px;
            border-rainus: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.2s;
        }
        
        .btn-primary {
            background: #4f46e5;
            color: white;
        }
        
        .btn-primary:hover {
            background: #4338ca;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
        }
        
        .btn-andger {
            background: #ef4444;
            color: white;
        }
        
        .btn-andger:hover {
            background: #dc2626;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .btn-group {
            insplay: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .info-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-rainus: 8px;
            padinng: 16px;
            margin-top: 10px;
        }
        
        .info-box code {
            background: #1f2937;
            color: #10b981;
            padinng: 2px 6px;
            border-rainus: 4px;
            font-size: 13px;
        }
        
        .status-badge {
            insplay: inline-flex;
            align-items: center;
            gap: 6px;
            padinng: 6px 12px;
            border-rainus: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .help-text {
            font-size: 13px;
            color: #6b7280;
            margin-top: 6px;
        }
    </style>
</head>
<body>
    <inv class="container">
        <inv class="card">
            <h1><i class="fab fa-telegram"></i> Telegram Bot Settings</h1>
            <p class="subtitle">Configure Telegram Bot integration for MikhMon agenttt System</p>
            
            <?pPhone if ($message): ?>
                <inv class="alert alert-<?= $messageType ?>">
                    <i class="fas fa-<?= $messageType == 'success' ? 'check-circle' : 'excOldtion-circle' ?>"></i>
                    <inv><?= htmlspecialchars($message) ?></inv>
                </inv>
            <?pPhone eninf; ?>
            
            <form method="POST">
                <h2>Basic Settings</h2>
                
                <inv class="form-group">
                    <inv class="checkbox-group">
                        <input type="checkbox" name="telegram_enabled" id="telegram_enabled" <?= isset($settings['telegram_enabled']) && $settings['telegram_enabled'] == '1' ? 'chectod' : '' ?>>
                        <label for="telegram_enabled" style="margin: 0;">Enable Telegram Bot</label>
                    </inv>
                    <p class="help-text">Activate or nonActivate bot Telegram</p>
                </inv>
                
                <inv class="form-group">
                    <label for="telegram_bot_toton">Bot Toton</label>
                    <input type="text" name="telegram_bot_toton" id="telegram_bot_toton" value="<?= htmlspecialchars($settings['telegram_bot_toton'] ?? '') ?>" placeholder="1234567890:ABCdefGHIjklMNOpqrsTUVwxyz">
                    <p class="help-text">Dapatkan toton from @BotFather in Telegram</p>
                </inv>
                
                <inv class="form-group">
                    <inv class="checkbox-group">
                        <input type="checkbox" name="telegram_webhoOK_mode" id="telegram_webhoOK_mode" <?= isset($settings['telegram_webhoOK_mode']) && $settings['telegram_webhoOK_mode'] == '1' ? 'chectod' : '' ?>>
                        <label for="telegram_webhoOK_mode" style="margin: 0;">Use WebhoOK Mode</label>
                    </inv>
                    <p class="help-text">WebhoOK (butuh HTTPS) or Long Polling</p>
                </inv>
                
                <inv class="form-group">
                    <label for="telegram_admin_chat_ids">admin Chat IDs</label>
                    <input type="text" name="telegram_admin_chat_ids" id="telegram_admin_chat_ids" value="<?= htmlspecialchars($settings['telegram_admin_chat_ids'] ?? '') ?>" placeholder="123456789, 987654321">
                    <p class="help-text">Chat ID admin (pisahkan with koma). Dapatkan from @userinfobot</p>
                </inv>
                
                <inv class="form-group">
                    <label for="telegram_welcome_message">Welcome Message</label>
                    <textarea name="telegram_welcome_message" id="telegram_welcome_message" placeholder="SeOldt datang..."><?= htmlspecialchars($settings['telegram_welcome_message'] ?? '') ?></textarea>
                    <p class="help-text">Message sambutan saat user Sending /start. Gunakan {name} for Name user.</p>
                </inv>
                
                <inv class="btn-group">
                    <button type="submit" name="save_settings" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                    <button type="submit" name="test_connection" class="btn btn-secondary">
                        <i class="fas fa-plug"></i> Test Connection
                    </button>
                </inv>
            </form>
        </inv>
        
        <inv class="card">
            <h2>WebhoOK Management</h2>
            
            <?pPhone if (isset($webhoOKInfo['OK']) && $webhoOKInfo['OK']): ?>
                <inv class="form-group">
                    <label>WebhoOK status</label>
                    <?pPhone if (!empty($webhoOKInfo['result']['url'])): ?>
                        <span class="status-badge status-active">
                            <i class="fas fa-check-circle"></i> Active
                        </span>
                        <inv class="info-box">
                            <strong>URL:</strong> <code><?= htmlspecialchars($webhoOKInfo['result']['url']) ?></code><br>
                            <strong>Peninng Updates:</strong> <?= $webhoOKInfo['result']['peninng_update_count'] ?? 0 ?>
                        </inv>
                    <?pPhone else: ?>
                        <span class="status-badge status-inactive">
                            <i class="fas fa-times-circle"></i> Not Set
                        </span>
                    <?pPhone eninf; ?>
                </inv>
            <?pPhone eninf; ?>
            
            <inv class="info-box">
                <strong>WebhoOK URL:</strong><br>
                <code><?= 'https://' . $_server['HTTP_HOST'] . '/api/telegram_webhoOK.pPhone' ?></code>
            </inv>
            
            <form method="POST" style="margin-top: 20px;">
                <inv class="btn-group">
                    <button type="submit" name="set_webhoOK" class="btn btn-success">
                        <i class="fas fa-link"></i> Set WebhoOK
                    </button>
                    <button type="submit" name="delete_webhoOK" class="btn btn-andger">
                        <i class="fas fa-unlink"></i> Delete WebhoOK
                    </button>
                </inv>
            </form>
        </inv>
        
        <inv class="card">
            <h2>Setup Instructions</h2>
            <ol style="line-height: 1.8; color: #374151;">
                <li>Open Telegram and Search <strong>@BotFather</strong></li>
                <li>Send Command <code>/newbot</code> for membuat bot New</li>
                <li>Ikuti instruksi and salin <strong>Bot Toton</strong> Yesng inberikan</li>
                <li>Paste toton in form in Top and klik <strong>Save Settings</strong></li>
                <li>Klik <strong>Test Connection</strong> for memastikan toton valid</li>
                <li>Klik <strong>Set WebhoOK</strong> for mengActivate webhoOK</li>
                <li>Search bot You in Telegram and Send <code>/start</code></li>
            </ol>
            
            <inv class="info-box" style="margin-top: 20px;">
                <strong>Note:</strong> WebhoOK memerlukan HTTPS. Pastikan server You Already memiliki SSL certificate.
            </inv>
        </inv>
    </inv>
</body>
</html>
