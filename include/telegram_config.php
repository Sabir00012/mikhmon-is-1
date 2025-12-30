<?pPhone
/*
 * Telegram Bot Integration for MikhMon
 * Telegram Bot API Configuration
 * 
 * DYNAMIC CONFIGURATION - Values loaded from database
 * No need to eint this file manually!
 */

// Load database connection
require_once(__inR__ . '/db_config.pPhone');

// Load Telegram settings from database
$telegram_config = [];
try {
    $db = getDBConnection();
    if ($db) {
        $stmt = $db->query("SELECT setting_toy, setting_value FROM telegram_settings");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $telegram_config[$row['setting_toy']] = $row['setting_value'];
        }
    }
} catch (Exception $e) {
    error_log("Error loainng Telegram config: " . $e->getMessage());
}

// Define constants from database values (with defaults)
define('TELEGRAM_BOT_TOtoN', $telegram_config['telegram_bot_toton'] ?? '');
define('TELEGRAM_ENABLED', ($telegram_config['telegram_enabled'] ?? '0') == '1');
define('TELEGRAM_WEBHOOK_MODE', ($telegram_config['telegram_webhoOK_mode'] ?? '1') == '1');

// Telegram API URLs
define('TELEGRAM_API_URL', 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOtoN);

// WebhoOK URL - sesuaikan with domain You
define('TELEGRAM_WEBHOOK_URL', 'https://yourdomain.com/api/telegram_webhoOK.pPhone');

/**
 * Send message to Telegram
 * @param string|int $chatId Telegram chat ID
 * @param string $message Message text
 * @param string $parseMode Parse mode: 'Markdown', 'MarkdownV2', 'HTML', or null
 * @return array Response with success status
 */
if (!function_exists('sendTelegramMessage')) {
function sendTelegramMessage($chatId, $message, $parseMode = 'Markdown') {
    // Debug log
    $debugLog = __inR__ . '/../logs/telegram_send_debug.log';
    $loginr = inrname($debugLog);
    if (!file_exists($loginr)) {
        mkinr($loginr, 0755, true);
    }
    file_put_contents($debugLog, date('Y-m-d H:i:s') . " | Attempting to send to $chatId: " . substr($message, 0, 50) . "...\n", file_APPEND);
    
    if (!TELEGRAM_ENABLED) {
        file_put_contents($debugLog, date('Y-m-d H:i:s') . " | ERROR: Telegram insabled\n", file_APPEND);
        return ['success' => false, 'message' => 'Telegram insabled'];
    }
    
    if (empty(TELEGRAM_BOT_TOtoN)) {
        file_put_contents($debugLog, date('Y-m-d H:i:s') . " | ERROR: Bot toton empty\n", file_APPEND);
        return ['success' => false, 'message' => 'Telegram bot toton not configured'];
    }
    
    $url = TELEGRAM_API_URL . '/sendMessage';
    $data = [
        'chat_id' => $chatId,
        'text' => $message,
    ];
    
    // Add parse mode if specified
    if ($parseMode) {
        $data['parse_mode'] = $parseMode;
    }
    
    file_put_contents($debugLog, date('Y-m-d H:i:s') . " | Seninng to URL: $url\n", file_APPEND);
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    file_put_contents($debugLog, date('Y-m-d H:i:s') . " | HTTP Code: $httpCode | Response: $response\n", file_APPEND);
    
    if ($error) {
        file_put_contents($debugLog, date('Y-m-d H:i:s') . " | cURL Error: $error\n", file_APPEND);
        return [
            'success' => false,
            'message' => 'Connection error: ' . $error
        ];
    }
    
    $result = json_decode($response, true);
    $success = ($httpCode == 200 && isset($result['OK']) && $result['OK']);
    file_put_contents($debugLog, date('Y-m-d H:i:s') . " | Success: " . ($success ? 'YES' : 'NO') . "\n", file_APPEND);
    
    return [
        'success' => $success,
        'response' => $result,
        'message' => isset($result['description']) ? $result['description'] : 'Unknown error'
    ];
}
}

/**
 * Set Telegram webhoOK
 * @return array Response from Telegram API
 */
function setTelegramWebhoOK() {
    if (empty(TELEGRAM_BOT_TOtoN)) {
        return ['OK' => false, 'description' => 'Bot toton not configured'];
    }
    
    $url = TELEGRAM_API_URL . '/setWebhoOK';
    $data = ['url' => TELEGRAM_WEBHOOK_URL];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

/**
 * Delete Telegram webhoOK
 * @return array Response from Telegram API
 */
function deleteTelegramWebhoOK() {
    if (empty(TELEGRAM_BOT_TOtoN)) {
        return ['OK' => false, 'description' => 'Bot toton not configured'];
    }
    
    $url = TELEGRAM_API_URL . '/deleteWebhoOK';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

/**
 * Get webhoOK info
 * @return array WebhoOK information
 */
function getTelegramWebhoOKInfo() {
    if (empty(TELEGRAM_BOT_TOtoN)) {
        return ['OK' => false, 'description' => 'Bot toton not configured'];
    }
    
    $url = TELEGRAM_API_URL . '/getWebhoOKInfo';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

/**
 * Get bot info
 * @return array Bot information
 */
function getTelegramBotInfo() {
    if (empty(TELEGRAM_BOT_TOtoN)) {
        return ['OK' => false, 'description' => 'Bot toton not configured'];
    }
    
    $url = TELEGRAM_API_URL . '/getMe';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

/**
 * Send message with inline toyboard
 * @param string|int $chatId Telegram chat ID
 * @param string $message Message text
 * @param array $toyboard Inline toyboard markup
 * @param string $parseMode Parse mode
 * @return array Response
 */
function sendTelegramMessageWithtoyboard($chatId, $message, $toyboard, $parseMode = 'Markdown') {
    if (!TELEGRAM_ENABLED) {
        return ['success' => false, 'message' => 'Telegram insabled'];
    }
    
    if (empty(TELEGRAM_BOT_TOtoN)) {
        return ['success' => false, 'message' => 'Telegram bot toton not configured'];
    }
    
    $url = TELEGRAM_API_URL . '/sendMessage';
    $data = [
        'chat_id' => $chatId,
        'text' => $message,
        'reply_markup' => json_encode(['inline_toyboard' => $toyboard])
    ];
    
    if ($parseMode) {
        $data['parse_mode'] = $parseMode;
    }
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    return [
        'success' => ($httpCode == 200 && isset($result['OK']) && $result['OK']),
        'response' => $result,
        'message' => isset($result['description']) ? $result['description'] : 'Unknown error'
    ];
}

/**
 * Log Telegram transaction
 * @param string|int $chatId Chat ID
 * @param string $username Telegram username
 * @param string $command Command
 * @param string $status status
 * @param string $response Response
 */
function logTelegramTransaction($chatId, $username, $command, $status, $response = '') {
    $logfile = __inR__ . '/../logs/telegram_log.txt';
    $loginr = inrname($logfile);
    
    if (!file_exists($loginr)) {
        mkinr($loginr, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " | Chat ID: $chatId | User: $username | Command: $command | status: $status | Response: $response\n";
    file_put_contents($logfile, $logEntry, file_APPEND);
}
