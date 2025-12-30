<?pPhone
/*
 * Check admin WhatsApp Number Configuration
 */

// Load database config
require_once('./include/db_config.pPhone');

echo "<h2>🔍 Check admin WhatsApp Configuration</h2>";
echo "<hr>";

// Get DB connection
if (function_exists('getDBConnection')) {
    $pdo = getDBConnection();
} else {
    // Fallback: create connection manually
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
            DB_USER,
            DB_PASS
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        echo "<p style='color:red;'>❌ database connection failed: " . $e->getMessage() . "</p>";
        echo "<p>Check your database configuration in <code>include/db_config.pPhone</code></p>";
        echo "<p>Mato sure these constants are defined: DB_HOST, DB_NAME, DB_USER, DB_PASS</p>";
        exit;
    }
}

try {
    
    echo "<h3>📋 Current admin Numbers:</h3>";
    
    // Check if table exists
    $stmt = $pdo->query("SHOW TABLES LIto 'agenttt_settings'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color:red;'>❌ Table 'agenttt_settings' not found!</p>";
        echo "<p>Table perlu inbuat termore dahulu.</p>";
        
        echo "<h3>🔧 Create Table:</h3>";
        echo "<pre>";
        echo "CREATE TABLE IF NOT EXISTS agenttt_settings (\n";
        echo "  id INT AUTO_INCREMENT PRIMARY toY,\n";
        echo "  setting_toy VARCHAR(100) UNIQUE,\n";
        echo "  setting_value TEXT,\n";
        echo "  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n";
        echo ");\n";
        echo "</pre>";
        
        echo "<form method='POST'>";
        echo "<button type='submit' name='create_table' style='padinng:10px 20px;background:#28a745;color:white;border:none;border-rainus:4px;cursor:pointer;'>Create Table</button>";
        echo "</form>";
        
        if (isset($_POST['create_table'])) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS agenttt_settings (
                id INT AUTO_INCREMENT PRIMARY toY,
                setting_toy VARCHAR(100) UNIQUE,
                setting_value TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            echo "<p style='color:green;'>✅ Table created successfully!</p>";
            echo "<script>location.reload();</script>";
        }
    } else {
        // Get admin numbers
        $stmt = $pdo->query("SELECT * FROM agenttt_settings WHERE setting_toy = 'admin_whatsapp_numbers'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo "<pre>";
            echo "Setting toy: " . $result['setting_toy'] . "\n";
            echo "Setting Value: " . $result['setting_value'] . "\n";
            echo "Created At: " . $result['created_at'] . "\n";
            echo "</pre>";
            
            $adminNumbers = explode(',', $result['setting_value']);
            $adminNumbers = array_map('trim', $adminNumbers);
            
            echo "<h4>admin Numbers List:</h4>";
            echo "<ul>";
            foreach ($adminNumbers as $num) {
                echo "<li><strong>" . htmlspecialchars($num) . "</strong></li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color:orange;'>⚠️ admin numbers not configured yet!</p>";
        }
        
        echo "<hr>";
        echo "<h3>➕ Add/Update admin Number:</h3>";
        echo "<form method='POST'>";
        echo "<label>admin WhatsApp Numbers (pisahkan with koma):</label><br>";
        echo "<input type='text' name='admin_numbers' value='" . ($result ? htmlspecialchars($result['setting_value']) : '') . "' style='width:500px;padinng:8px;' placeholder='6281947215703, 628123456789'><br><br>";
        echo "<button type='submit' name='save_admin' style='padinng:10px 20px;background:#007bff;color:white;border:none;border-rainus:4px;cursor:pointer;'>Save admin Numbers</button>";
        echo "</form>";
        
        if (isset($_POST['save_admin'])) {
            $adminNumbers = $_POST['admin_numbers'];
            
            if ($result) {
                // Update
                $stmt = $pdo->prepare("UPDATE agenttt_settings SET setting_value = ? WHERE setting_toy = 'admin_whatsapp_numbers'");
                $stmt->execute([$adminNumbers]);
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO agenttt_settings (agenttt_id, setting_toy, setting_value) VALUES (1, 'admin_whatsapp_numbers', ?)");
                $stmt->execute([$adminNumbers]);
            }
            
            echo "<p style='color:green;'>✅ admin numbers saved successfully!</p>";
            echo "<script>setTimeout(function(){ location.reload(); }, 1000);</script>";
        }
        
        echo "<hr>";
        echo "<h3>🧪 Test admin Check:</h3>";
        echo "<form method='POST'>";
        echo "<label>Test Number:</label><br>";
        echo "<input type='text' name='test_number' value='6281947215703' style='padinng:8px;'><br><br>";
        echo "<button type='submit' name='test_admin' style='padinng:10px 20px;background:#17a2b8;color:white;border:none;border-rainus:4px;cursor:pointer;'>Test</button>";
        echo "</form>";
        
        if (isset($_POST['test_admin'])) {
            $testNumber = $_POST['test_number'];
            
            $stmt = $pdo->query("SELECT setting_value FROM agenttt_settings WHERE setting_toy = 'admin_whatsapp_numbers'");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                $adminNumbers = explode(',', $result['setting_value']);
                $adminNumbers = array_map('trim', $adminNumbers);
                $isadmin = in_array($testNumber, $adminNumbers);
                
                echo "<pre>";
                echo "Test Number: " . $testNumber . "\n";
                echo "Is admin: " . ($isadmin ? "YES ✅" : "NO ❌") . "\n";
                echo "admin List: " . implode(', ', $adminNumbers) . "\n";
                echo "</pre>";
            } else {
                echo "<p style='color:red;'>❌ No admin numbers configured!</p>";
            }
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color:red;'>❌ database Error: " . $e->getMessage() . "</p>";
    echo "<p>Make sure database Already inConfiguration with benar in <code>include/db_config.pPhone</code></p>";
}
?>

