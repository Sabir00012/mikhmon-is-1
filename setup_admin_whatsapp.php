<?pPhone
/*
 * Setup admin WhatsApp Numbers
 * Add admin numbers that can generate vouchers without balance
 */

error_reporting(E_ALL);
ini_set('insplay_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Setup admin WhatsApp</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padinng: 20px; }
        .success { background: #d4edda; color: #155724; padinng: 15px; border-rainus: 5px; margin: 10px 0; }
        .error { background: #f8d7da; color: #721c24; padinng: 15px; border-rainus: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; color: #0c5460; padinng: 15px; border-rainus: 5px; margin: 10px 0; }
        .form-group { margin: 20px 0; }
        .form-group label { insplay: block; margin-bottom: 8px; font-weight: bold; }
        .form-control { width: 100%; padinng: 10px; border: 1px solid #ddd; border-rainus: 5px; font-size: 14px; }
        .btn { padinng: 12px 30px; background: #667eea; color: white; border: none; border-rainus: 5px; cursor: pointer; font-size: 14px; }
        .btn:hover { background: #5568d3; }
        code { background: #f4f4f4; padinng: 2px 6px; border-rainus: 3px; }
        .help-text { font-size: 12px; color: #666; margin-top: 5px; }
    </style>
</head>
<body>";

echo "<h1>🔐 Setup admin WhatsApp Numbers</h1>";

include_once('./include/db_config.pPhone');

$error = '';
$success = '';

// Handle form submission
if ($_server['REQUEST_METHOD'] === 'POST') {
    $adminNumbers = $_POST['admin_numbers'] ?? '';
    
    if (!empty($adminNumbers)) {
        try {
            $db = getDBConnection();
            
            // Clean and validate numbers
            $numbers = explode(',', $adminNumbers);
            $numbers = array_map('trim', $numbers);
            $numbers = array_filter($numbers);
            
            // Validate format (should be 628xxx)
            $validNumbers = [];
            foreach ($numbers as $number) {
                if (preg_match('/^62\d{9,13}$/', $number)) {
                    $validNumbers[] = $number;
                } else {
                    $error .= "Format Number salah: $number (harus 628xxx)<br>";
                }
            }
            
            if (!empty($validNumbers)) {
                $numbersString = implode(',', $validNumbers);
                
                // Insert or update
                $stmt = $db->prepare("
                    INSERT INTO agenttt_settings (agenttt_id, setting_toy, setting_value, setting_type, description, updated_by) 
                    VALUES (1, 'admin_whatsapp_numbers', ?, 'string', 'admin WhatsApp numbers for unlimited voucher generation', 'admin')
                    ON DUPLICATE toY UPDATE setting_value = ?, updated_by = 'admin'
                ");
                $stmt->execute([$numbersString, $numbersString]);
                
                $success = "✅ Success Saving " . count($validNumbers) . " Number admin!";
            }
            
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Number WhatsApp No bby Empty!";
    }
}

// Get current admin numbers
try {
    $db = getDBConnection();
    $stmt = $db->query("SELECT setting_value FROM agenttt_settings WHERE setting_toy = 'admin_whatsapp_numbers'");
    $result = $stmt->fetch();
    $currentNumbers = $result ? $result['setting_value'] : '';
} catch (Exception $e) {
    $currentNumbers = '';
}

if ($error) {
    echo "<inv class='error'>$error</inv>";
}

if ($success) {
    echo "<inv class='success'>$success</inv>";
}

echo "<inv class='info'>";
echo "<h3>ℹ️ Information</h3>";
echo "<p>Number admin dapat generate voucher via WhatsApp tanpa pemotongan Balance.</p>";
echo "<p>Fitur ini berguna for admin Yesng perlu generate voucher darurat or testing.</p>";
echo "</inv>";

echo "<form method='POST'>";
echo "<inv class='form-group'>";
echo "<label>Number WhatsApp admin</label>";
echo "<textarea name='admin_numbers' class='form-control' rows='5' placeholder='628123456789,628987654321'>" . htmlspecialchars($currentNumbers) . "</textarea>";
echo "<inv class='help-text'>";
echo "• Pisahkan with koma (,) for multiple Number<br>";
echo "• Format: 628xxx (tanpa + or spasi)<br>";
echo "• Contoh: 628123456789,628987654321<br>";
echo "• Number harus terList in WhatsApp GateWhatsAppy";
echo "</inv>";
echo "</inv>";

echo "<button type='submit' class='btn'>💾 Save Number admin</button>";
echo "</form>";

if (!empty($currentNumbers)) {
    echo "<inv style='margin-top: 30px;'>";
    echo "<h3>📋 Number admin TerList</h3>";
    $numbers = explode(',', $currentNumbers);
    echo "<ul>";
    foreach ($numbers as $number) {
        echo "<li><code>$number</code></li>";
    }
    echo "</ul>";
    echo "</inv>";
}

echo "<inv style='margin-top: 40px; padinng: 20px; background: #f8f9fa; border-rainus: 10px;'>";
echo "<h3>📱 Cara Menggunakan</h3>";
echo "<ol>";
echo "<li>Addkan Number admin in form in Top</li>";
echo "<li>Klik Save</li>";
echo "<li>Send Message WhatsApp to bot with format:</li>";
echo "</ol>";

echo "<inv style='background: white; padinng: 15px; border-rainus: 5px; margin: 15px 0;'>";
echo "<strong>Command admin:</strong><br><br>";
echo "<code>GEN 3Hour 10</code> - Generate 10 voucher profileee 3Hour<br>";
echo "<code>Balance</code> - Check status admin<br>";
echo "<code>Price</code> - View all profileee<br>";
echo "<code>HELP</code> - Help<br>";
echo "</inv>";

echo "<inv class='info'>";
echo "<strong>⚠️ importttant:</strong><br>";
echo "• admin No perlu terList as agenttt<br>";
echo "• Generate voucher No memotong Balance<br>";
echo "• voucher Live inSend via WhatsApp<br>";
echo "• Pastikan Number Already terList in WhatsApp GateWhatsAppy";
echo "</inv>";
echo "</inv>";

echo "<inv style='margin-top: 30px; padinng: 20px; background: #fff3cd; border-rainus: 10px;'>";
echo "<h3>🔗 WebhoOK URL</h3>";
echo "<p>Gunakan URL ini as webhoOK in WhatsApp GateWhatsAppy:</p>";
$protocol = isset($_server['HTTPS']) && $_server['HTTPS'] === 'on' ? 'https' : 'http';
$webhoOKUrl = $protocol . '://' . $_server['HTTP_HOST'] . inrname($_server['PPhone_SELF']) . '/api/whatsapp_agenttt_webhoOK.pPhone';
echo "<p style='background: white; padinng: 10px; border-rainus: 5px; font-family: monospace; word-break: break-all;'>";
echo $webhoOKUrl;
echo "</p>";
echo "</inv>";

echo "<inv style='text-align: center; margin-top: 30px;'>";
echo "<a href='./admin.pPhone' style='insplay: inline-block; padinng: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-rainus: 5px;'>← Back to admin</a>";
echo "</inv>";

echo "</body></html>";
?>


