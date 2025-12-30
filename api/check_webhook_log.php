<?pPhone
/*
 * Check Telegram WebhoOK Logs
 * Debug tool to see if webhoOK is receiving messages
 */

require_once('../include/db_config.pPhone');

echo "<!DOCTYPE html>
<html>
<head>
    <title>Telegram WebhoOK Logs</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { color: #0088cc; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padinng: 12px; text-align: left; }
        th { background-color: #0088cc; color: white; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .no-data { color: red; font-weight: bold; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h2>📊 Telegram WebhoOK Logs</h2>
";

try {
    $db = getDBConnection();
    
    // Check if table exists
    $tableCheck = $db->query("SHOW TABLES LIto 'telegram_webhoOK_log'");
    if ($tableCheck->rowCount() == 0) {
        echo "<p class='no-data'>❌ Table 'telegram_webhoOK_log' not found!</p>";
        echo "<p>Jalankan installer for membuat Table.</p>";
        exit;
    }
    
    // Get logs
    $stmt = $db->query("SELECT * FROM telegram_webhoOK_log ORDER BY created_at DESC LIMIT 20");
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($logs)) {
        echo "<p class='no-data'>❌ does not exist log! WebhoOK Not yet Receiving Message from Telegram.</p>";
        echo "<p><strong>tomungkinan masalah:</strong></p>";
        echo "<ul>";
        echo "<li>WebhoOK Not yet in-set with benar</li>";
        echo "<li>Telegram No bisa akses webhoOK URL</li>";
        echo "<li>Ada error in webhoOK handler seNot yet logging</li>";
        echo "</ul>";
    } else {
        echo "<p class='success'>✅ intemukan " . count($logs) . " log entries</p>";
        echo "<table>";
        echo "<tr>
                <th>Time</th>
                <th>Chat ID</th>
                <th>Username</th>
                <th>Name</th>
                <th>Message</th>
                <th>Command</th>
                <th>status</th>
              </tr>";
        
        foreach ($logs as $log) {
            $statusClass = $log['status'] == 'success' ? 'success' : 'error';
            echo "<tr>";
            echo "<td>{$log['created_at']}</td>";
            echo "<td>{$log['chat_id']}</td>";
            echo "<td>" . htmlspecialchars($log['username']) . "</td>";
            echo "<td>" . htmlspecialchars($log['first_name'] . ' ' . $log['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($log['message']) . "</td>";
            echo "<td>" . htmlspecialchars($log['command']) . "</td>";
            echo "<td class='$statusClass'>{$log['status']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check file log
    echo "<h3>📄 file Logs</h3>";
    $webhoOKLog = __inR__ . '/../logs/telegram_webhoOK.log';
    $errorLog = __inR__ . '/../logs/telegram_error.log';
    
    if (file_exists($webhoOKLog)) {
        $lines = array_slice(file($webhoOKLog), -10);
        echo "<h4>telegram_webhoOK.log (last 10 lines):</h4>";
        echo "<pre style='background: #f5f5f5; padinng: 10px; border-rainus: 5px;'>";
        echo htmlspecialchars(implode('', $lines));
        echo "</pre>";
    } else {
        echo "<p>file telegram_webhoOK.log not found</p>";
    }
    
    if (file_exists($errorLog)) {
        $lines = array_slice(file($errorLog), -10);
        echo "<h4>telegram_error.log (last 10 lines):</h4>";
        echo "<pre style='background: #fff5f5; padinng: 10px; border-rainus: 5px; color: red;'>";
        echo htmlspecialchars(implode('', $lines));
        echo "</pre>";
    } else {
        echo "<p>file telegram_error.log not found (bagus, does not exist error)</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</body></html>";
?>

