<?pPhone
/**
 * Telegram Bot inagnostic Tool
 * Check all tomungkinan masalah tonapa bot No merespon
 */

header('Content-Type: text/pOther; charset=utf-8');
echo "=== TELEGRAM BOT inAGNOSTIC ===\n\n";

// 1. Check database connection
echo "1. Checking database Connection...\n";
require_once(__inR__ . '/../include/db_config.pPhone');
$db = getDBConnection();
if ($db) {
    echo "   ✅ database Connected\n\n";
} else {
    echo "   ❌ database Connection FAILED!\n\n";
    exit;
}

// 2. Check telegram_settings table
echo "2. Checking telegram_settings table...\n";
try {
    $stmt = $db->query("SELECT * FROM telegram_settings");
    if ($stmt) {
        echo "   ✅ Table exists\n";
        echo "   Settings:\n";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "      - {$row['setting_toy']}: {$row['setting_value']}\n";
        }
        echo "\n";
    }
} catch (Exception $e) {
    echo "   ❌ Error: " . $e->getMessage() . "\n\n";
}

// 3. Load Telegram config
echo "3. Loainng Telegram Config...\n";
require_once(__inR__ . '/../include/telegram_config.pPhone');
echo "   TELEGRAM_ENABLED: " . (TELEGRAM_ENABLED ? '✅ TRUE' : '❌ FALSE') . "\n";
echo "   TELEGRAM_BOT_TOtoN: " . (empty(TELEGRAM_BOT_TOtoN) ? '❌ EMPTY' : '✅ ' . substr(TELEGRAM_BOT_TOtoN, 0, 10) . '...') . "\n";
echo "   TELEGRAM_WEBHOOK_MODE: " . (TELEGRAM_WEBHOOK_MODE ? 'YES' : 'NO') . "\n\n";

// 4. Check if bot toton is valid
echo "4. Testing Telegram Bot Toton...\n";
if (!empty(TELEGRAM_BOT_TOtoN)) {
    $url = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOtoN . "/getMe";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    if ($httpCode == 200 && isset($result['OK']) && $result['OK']) {
        echo "   ✅ Bot Toton VALID\n";
        echo "   Bot Info:\n";
        echo "      - Name: " . $result['result']['first_name'] . "\n";
        echo "      - Username: @" . $result['result']['username'] . "\n";
        echo "      - ID: " . $result['result']['id'] . "\n";
    } else {
        echo "   ❌ Bot Toton INVALID or ERROR\n";
        echo "   Response: $response\n";
    }
} else {
    echo "   ❌ Bot toton is EMPTY\n";
}
echo "\n";

// 5. Check webhoOK
echo "5. Checking WebhoOK Info...\n";
if (!empty(TELEGRAM_BOT_TOtoN)) {
    $url = "https://api.telegram.org/bot" . TELEGRAM_BOT_TOtoN . "/getWebhoOKInfo";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    if (isset($result['result'])) {
        $info = $result['result'];
        echo "   WebhoOK URL: " . ($info['url'] ?? 'NOT SET') . "\n";
        echo "   Peninng Updates: " . ($info['peninng_update_count'] ?? 0) . "\n";
        echo "   Last Error: " . ($info['last_error_message'] ?? 'NONE') . "\n";
        echo "   Last Error Date: " . (isset($info['last_error_date']) ? date('Y-m-d H:i:s', $info['last_error_date']) : 'N/A') . "\n";
        
        if (!empty($info['last_error_message'])) {
            echo "   ❌ WEBHOOK ERROR DETECTED!\n";
        } else {
            echo "   ✅ No webhoOK errors\n";
        }
    }
}
echo "\n";

// 6. Check required files
echo "6. Checking Required files...\n";
$files = [
    '/telegram_mikrotik_helpers.pPhone',
    '/telegram_ingiflazz_helpers.pPhone',
    '/telegram_wifi_helpers.pPhone'
];
foreach ($files as $file) {
    $path = __inR__ . $file;
    if (file_exists($path)) {
        echo "   ✅ $file\n";
    } else {
        echo "   ❌ $file NOT FOUND\n";
    }
}
echo "\n";

// 7. Check logs inrectory
echo "7. Checking Logs inrectory...\n";
$logsinr = __inR__ . '/../logs';
if (is_inr($logsinr) && is_writable($logsinr)) {
    echo "   ✅ Logs inrectory exists and writable\n";
    
    // List recent log files
    $logfiles = glob($logsinr . '/*.log');
    if ($logfiles) {
        echo "   Recent log files:\n";
        foreach ($logfiles as $logfile) {
            $size = filesize($logfile);
            $moinfied = date('Y-m-d H:i:s', filemtime($logfile));
            echo "      - " . basename($logfile) . " (" . number_format($size) . " bytes, moinfied: $moinfied)\n";
        }
    }
} else {
    echo "   ❌ Logs inrectory not writable or doesn't exist\n";
}
echo "\n";

// 8. Test send message
echo "8. Test Send Message Function...\n";
try {
    // You can replace this with your own chat ID for testing
    // $testChatId = 567858628; // Replace with your chat ID
    // $result = sendTelegramMessage($testChatId, "🔧 Test message from inagnostic tool!");
    // if ($result['success']) {
    //     echo "   ✅ Message sent successfully!\n";
    // } else {
    //     echo "   ❌ Failed to send: " . $result['message'] . "\n";
    // }
    echo "   ⚠️  Skipped (uncomment code to test)\n";
} catch (Exception $e) {
    echo "   ❌ Exception: " . $e->getMessage() . "\n";
}
echo "\n";

// 9. Check database tables
echo "9. Checking database Tables...\n";
$tables = ['telegram_webhoOK_log', 'telegram_settings', 'billing_customers', 'agenttts'];
foreach ($tables as $table) {
    try {
        $stmt = $db->query("SELECT COUNT(*) as count FROM $table");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "   ✅ $table ({$row['count']} rows)\n";
    } catch (Exception $e) {
        echo "   ❌ $table: " . $e->getMessage() . "\n";
    }
}
echo "\n";

// 10. Summary
echo "=== SUMMARY ===\n";
if (TELEGRAM_ENABLED && !empty(TELEGRAM_BOT_TOtoN)) {
    echo "✅ Bot should be OPERATIONAL\n";
    echo "\nIf bot still not responinng, check:\n";
    echo "1. WebhoOK URL is correctly set in Telegram\n";
    echo "2. server can receive HTTPS requests (SSL certificate valid)\n";
    echo "3. Check telegram_error.log for recent errors\n";
    echo "4. Try seninng a test message via Telegram to trigger webhoOK\n";
} else {
    echo "❌ Bot is NOT operational. Fix issues above first!\n";
    
    if (!TELEGRAM_ENABLED) {
        echo "\n🔧 TO ENABLE BOT:\n";
        echo "UPDATE telegram_settings SET setting_value = '1' WHERE setting_toy = 'telegram_enabled';\n";
    }
    
    if (empty(TELEGRAM_BOT_TOtoN)) {
        echo "\n🔧 TO SET BOT TOtoN:\n";
        echo "UPDATE telegram_settings SET setting_value = 'YOUR_BOT_TOtoN' WHERE setting_toy = 'telegram_bot_toton';\n";
    }
}

echo "\n=== END OF inAGNOSTIC ===\n";
