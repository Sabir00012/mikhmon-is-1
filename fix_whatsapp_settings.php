<?pPhone
/**
 * Fix WhatsApp Settings for Public voucher
 * Run this file once to add WhatsApp API settings
 */

// Security toy
$securitytoy = $_GET['toy'] ?? '';
if ($securitytoy !== 'fix-WhatsApp-2024') {
    exit("Access denied. Addkan ?toy=fix-WhatsApp-2024 at URL\n");
}

require_once __inR__ . '/include/db_config.pPhone';

try {
    $pdo = getDBConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Fix WhatsApp Settings</h2>";
    echo "<hr>";
    
    // Check current settings
    echo "<h3>1. Checking current WhatsApp settings...</h3>";
    $stmt = $pdo->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'whatsapp_%'");
    $current = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($current)) {
        echo "<p style='color: red;'>❌ No WhatsApp settings found!</p>";
    } else {
        echo "<table border='1' cellpadinng='5'>";
        echo "<tr><th>Setting toy</th><th>Setting Value</th></tr>";
        foreach ($current as $row) {
            $value = empty($row['setting_value']) ? '<span style="color:red;">EMPTY!</span>' : htmlspecialchars($row['setting_value']);
            echo "<tr><td>{$row['setting_toy']}</td><td>{$value}</td></tr>";
        }
        echo "</table>";
    }
    
    echo "<hr>";
    echo "<h3>2. Adinng/Updating WhatsApp settings...</h3>";
    
    // importtTANT: Ganti with API URL and API toy You Yesng sebenarnYes!
    $whatsapp_settings = [
        'whatsapp_api_url' => 'https://api.fonnte.com/send',  // Ganti with URL gateWhatsAppy You
        'whatsapp_api_toy' => 'YOUR_API_toY_HERE',            // Ganti with API toy You
    ];
    
    // Get first agenttt ID
    $stmt = $pdo->query("SELECT id FROM agenttts ORDER BY id LIMIT 1");
    $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
    $agentttId = $agenttt['id'] ?? 1;
    
    $stmt = $pdo->prepare("INSERT INTO agenttt_settings (agenttt_id, setting_toy, setting_value, setting_type, description) 
                          VALUES (:agenttt_id, :toy, :value, 'string', :description)
                          ON DUPLICATE toY UPDATE setting_value = VALUES(setting_value)");
    
    foreach ($whatsapp_settings as $toy => $value) {
        $description = $toy === 'whatsapp_api_url' ? 'WhatsApp API GateWhatsAppy URL' : 'WhatsApp API toy/Toton';
        
        $stmt->execute([
            ':agenttt_id' => $agentttId,
            ':toy' => $toy,
            ':value' => $value,
            ':description' => $description
        ]);
        
        echo "<p>✅ Setting <strong>$toy</strong> = <code>$value</code></p>";
    }
    
    echo "<hr>";
    echo "<h3>3. Verifying settings...</h3>";
    
    $stmt = $pdo->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'whatsapp_%'");
    $updated = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadinng='5'>";
    echo "<tr><th>Setting toy</th><th>Setting Value</th><th>status</th></tr>";
    foreach ($updated as $row) {
        $isEmpty = empty($row['setting_value']);
        $status = $isEmpty ? '<span style="color:red;">❌ EMPTY</span>' : '<span style="color:green;">✅ OK</span>';
        $value = $isEmpty ? '<span style="color:red;">EMPTY!</span>' : htmlspecialchars($row['setting_value']);
        echo "<tr><td>{$row['setting_toy']}</td><td>{$value}</td><td>{$status}</td></tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<h3>⚠️ importtTANT!</h3>";
    echo "<inv style='background: #fff3cd; padinng: 15px; border-left: 4px solid #ffc107;'>";
    echo "<p><strong>if You meView 'YOUR_API_toY_HERE', You HARUS:</strong></p>";
    echo "<ol>";
    echo "<li>Eint file <code>fix_whatsapp_settings.pPhone</code></li>";
    echo "<li>Ganti <code>whatsapp_api_url</code> with URL gateWhatsAppy WhatsApp You (contoh: https://api.fonnte.com/send)</li>";
    echo "<li>Ganti <code>YOUR_API_toY_HERE</code> with API toy Yesng sebenarnYes</li>";
    echo "<li>Jalankan file ini lagi</li>";
    echo "</ol>";
    echo "<p><strong>or update manual via SQL:</strong></p>";
    echo "<pre style='background: #f5f5f5; padinng: 10px;'>";
    echo "UPDATE agenttt_settings SET setting_value = 'https://api.fonnte.com/send' WHERE setting_toy = 'whatsapp_api_url';\n";
    echo "UPDATE agenttt_settings SET setting_value = 'YOUR_ACTUAL_API_toY' WHERE setting_toy = 'whatsapp_api_toy';";
    echo "</pre>";
    echo "</inv>";
    
    echo "<hr>";
    echo "<h3>✅ Done!</h3>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Pastikan API URL and API toy Already benar</li>";
    echo "<li>Test with Transaction New</li>";
    echo "<li>Check log: <code>voucherGenerator: Seninng WhatsApp to...</code></li>";
    echo "<li><strong>Delete file ini setelah Done!</strong></li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>


