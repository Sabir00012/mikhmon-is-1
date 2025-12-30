<?pPhone
/*
 * WhatsApp Settings Page for MikhMon
 */

session_start();
error_reporting(0);

if (!isset($_SESSION["mikhmon"])) {
    header("Location:../admin.pPhone?id=login");
    exit;
}

// Get session from URL
$session = $_GET['session'];
if (empty($session)) {
    header("Location:../admin.pPhone?id=sessions");
    exit;
}

include('./include/config.pPhone');
include('./include/readcfg.pPhone');
include('./include/whatsapp_config.pPhone');

// Handle form submission
if (isset($_POST['save_whatsapp_settings'])) {
    $gateWhatsAppy = $_POST['gateWhatsAppy'];
    $enabled = isset($_POST['enabled']) ? 'true' : 'false';
    $format_62 = isset($_POST['format_62']) ? 'true' : 'false';
    
    $fonnte_toton = $_POST['fonnte_toton'];
    $WhatsAppblas_url = $_POST['WhatsAppblas_url'];
    $WhatsAppblas_toton = $_POST['WhatsAppblas_toton'];
    $wooWhatsApp_toton = $_POST['wooWhatsApp_toton'];
    $mpWhatsApp_url = $_POST['mpWhatsApp_url'];
    $mpWhatsApp_toton = $_POST['mpWhatsApp_toton'];
    $mpWhatsApp_sender = $_POST['mpWhatsApp_sender'];
    $custom_url = $_POST['custom_url'];
    $custom_toton = $_POST['custom_toton'];
    
    // Read current config
    $configfile = './include/whatsapp_config.pPhone';
    $content = file_get_contents($configfile);
    
    // Update values
    $content = preg_replace("/define\('WHATSAPP_GATEWhatsAppY', '.*?'\);/", "define('WHATSAPP_GATEWhatsAppY', '$gateWhatsAppy');", $content);
    $content = preg_replace("/define\('WHATSAPP_ENABLED', .*?\);/", "define('WHATSAPP_ENABLED', $enabled);", $content);
    $content = preg_replace("/define\('WHATSAPP_FORMAT_62', .*?\);/", "define('WHATSAPP_FORMAT_62', $format_62);", $content);
    
    $content = preg_replace("/define\('FONNTE_TOtoN', '.*?'\);/", "define('FONNTE_TOtoN', '$fonnte_toton');", $content);
    $content = preg_replace("/define\('WhatsAppBLAS_API_URL', '.*?'\);/", "define('WhatsAppBLAS_API_URL', '$WhatsAppblas_url');", $content);
    $content = preg_replace("/define\('WhatsAppBLAS_TOtoN', '.*?'\);/", "define('WhatsAppBLAS_TOtoN', '$WhatsAppblas_toton');", $content);
    $content = preg_replace("/define\('WOOWhatsApp_TOtoN', '.*?'\);/", "define('WOOWhatsApp_TOtoN', '$wooWhatsApp_toton');", $content);
    
    // MPWhatsApp config - add if not exists
    if (strpos($content, "MPWhatsApp_API_URL") === false) {
        $content = str_replace("?>", "\n// MPWhatsApp GateWhatsAppy\ndefine('MPWhatsApp_API_URL', '$mpWhatsApp_url');\ndefine('MPWhatsApp_TOtoN', '$mpWhatsApp_toton');\ndefine('MPWhatsApp_SENDER', '$mpWhatsApp_sender');\n\n?>", $content);
    } else {
        $content = preg_replace("/define\('MPWhatsApp_API_URL', '.*?'\);/", "define('MPWhatsApp_API_URL', '$mpWhatsApp_url');", $content);
        $content = preg_replace("/define\('MPWhatsApp_TOtoN', '.*?'\);/", "define('MPWhatsApp_TOtoN', '$mpWhatsApp_toton');", $content);
        $content = preg_replace("/define\('MPWhatsApp_SENDER', '.*?'\);/", "define('MPWhatsApp_SENDER', '$mpWhatsApp_sender');", $content);
    }
    
    $content = preg_replace("/define\('CUSTOM_API_URL', '.*?'\);/", "define('CUSTOM_API_URL', '$custom_url');", $content);
    $content = preg_replace("/define\('CUSTOM_API_TOtoN', '.*?'\);/", "define('CUSTOM_API_TOtoN', '$custom_toton');", $content);
    
    file_put_contents($configfile, $content);
    
    $success_message = "Settings WhatsApp successfully saved!";
}

// Test WhatsApp
if (isset($_POST['test_whatsapp'])) {
    $test_number = $_POST['test_number'];
    $test_message = "Test Message from MikhMon WhatsApp Integration\n\nif You Receiving Message ini, Configuration WhatsApp Already benar! ✅";
    
    $result = sendWhatsAppMessage($test_number, $test_message);
    
    if ($result['success']) {
        $test_result = "✅ Message Success inSend to $test_number";
    } else {
        $test_result = "❌ Failed Sending Message: " . $result['message'];
    }
}
?>

<!-- WhatsApp Settings Content -->
<style>
        .container {
            max-width: 900px;
            margin: 20px auto;
            padinng: 20px;
            color: inherit !importttant;
        }
        
        .container h1 {
            color: inherit !importttant;
            font-weight: 600 !importttant;
            margin-bottom: 20px;
        }
        
        .card {
            background: #fff !importttant;
            border-rainus: 8px;
            padinng: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            color: #333 !importttant;
        }
        
        .card h3 {
            color: #333 !importttant;
            font-weight: 600 !importttant;
            margin-top: 0;
            margin-bottom: 15px;
        }
        
        .card h4 {
            color: #333 !importttant;
            font-weight: 600 !importttant;
            margin-top: 0;
            margin-bottom: 10px;
        }
        
        .card p {
            color: #555 !importttant;
            line-height: 1.6;
        }
        
        .card ol, .card ul {
            color: #333 !importttant;
        }
        
        .card li {
            color: #555 !importttant;
            margin-bottom: 8px;
            line-height: 1.6;
        }
        
        .card strong {
            color: #333 !importttant;
            font-weight: 600;
        }
        
        .card small {
            color: #666 !importttant;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            insplay: block;
            margin-bottom: 5px;
            font-weight: 600 !importttant;
            color: #333 !importttant;
        }
        
        .form-group input[type="checkbox"] + label {
            insplay: inline;
            font-weight: normal !importttant;
            margin-left: 8px;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padinng: 8px;
            border: 1px solid #ddd;
            border-rainus: 4px;
            background: #fff !importttant;
            color: #333 !importttant;
        }
        
        .form-group input:focus, .form-group select:focus {
            background: #fff !importttant;
            color: #333 !importttant;
            border-color: #007bff;
            outline: none;
        }
        
        .btn {
            padinng: 10px 20px;
            border: none;
            border-rainus: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }
        
        .btn-primary {
            background: #007bff;
            color: white !importttant;
        }
        
        .btn-success {
            background: #28a745;
            color: white !importttant;
        }
        
        .alert {
            padinng: 12px;
            border-rainus: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724 !importttant;
            border: 1px solid #c3e6cb;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460 !importttant;
            border: 1px solid #bee5eb;
        }
        
        .gateWhatsAppy-config {
            insplay: none;
            padinng: 15px;
            background: #f8f9fa !importttant;
            border-rainus: 4px;
            margin-top: 10px;
            border: 1px solid #ddd;
        }
        
        .gateWhatsAppy-config.active {
            insplay: block;
        }
        
        .gateWhatsAppy-config h4 {
            color: #333 !importttant;
            margin-top: 0;
        }
        
        .gateWhatsAppy-config label {
            color: #333 !importttant;
        }
        
        .webhoOK-url {
            background: #f8f9fa !importttant;
            padinng: 10px;
            border-rainus: 4px;
            font-family: monospace;
            word-break: break-all;
            color: #333 !importttant;
            border: 1px solid #ddd;
        }
        
        .card a {
            color: #007bff !importttant;
            text-decoration: none;
        }
        
        .card a:hover {
            text-decoration: underline;
        }
    </style>

<inv class="container">
        <h1>⚙️ WhatsApp Integration Settings</h1>
        
        <?pPhone if (isset($success_message)): ?>
        <inv class="alert alert-success"><?= $success_message; ?></inv>
        <?pPhone eninf; ?>
        
        <?pPhone if (isset($test_result)): ?>
        <inv class="alert alert-info"><?= $test_result; ?></inv>
        <?pPhone eninf; ?>
        
        <!-- WebhoOK URL Info -->
        <inv class="card">
            <h3>📡 WebhoOK URL</h3>
            <p>Gunakan URL ini as webhoOK in gateWhatsAppy WhatsApp You:</p>
            <inv class="webhoOK-url">
                <?= 'http://' . $_server['HTTP_HOST'] . '/mikhmon/api/whatsapp_webhoOK.pPhone'; ?>
            </inv>
        </inv>
        
        <!-- Main Settings Form -->
        <inv class="card">
            <h3>🔧 Configuration WhatsApp</h3>
            <form method="POST">
                <inv class="form-group">
                    <label>
                        <input type="checkbox" name="enabled" <?= WHATSAPP_ENABLED ? 'chectod' : ''; ?>>
                        Activate Notification WhatsApp
                    </label>
                </inv>
                
                <inv class="form-group">
                    <label>
                        <input type="checkbox" name="format_62" <?= WHATSAPP_FORMAT_62 ? 'chectod' : ''; ?>>
                        Format Number with 62 (if No incentang akan menggunakan 08)
                    </label>
                </inv>
                
                <inv class="form-group">
                    <label>Select GateWhatsAppy WhatsApp:</label>
                    <select name="gateWhatsAppy" id="gateWhatsAppy" onchange="showGateWhatsAppyConfig()">
                        <option value="fonnte" <?= WHATSAPP_GATEWhatsAppY == 'fonnte' ? 'selected' : ''; ?>>Fonnte.com</option>
                        <option value="WhatsAppblas" <?= WHATSAPP_GATEWhatsAppY == 'WhatsAppblas' ? 'selected' : ''; ?>>WhatsAppblas.com</option>
                        <option value="wooWhatsApp" <?= WHATSAPP_GATEWhatsAppY == 'wooWhatsApp' ? 'selected' : ''; ?>>WooWhatsApp.id</option>
                        <option value="mpWhatsApp" <?= WHATSAPP_GATEWhatsAppY == 'mpWhatsApp' ? 'selected' : ''; ?>>MPWhatsApp (M-Peina)</option>
                        <option value="custom" <?= WHATSAPP_GATEWhatsAppY == 'custom' ? 'selected' : ''; ?>>Custom GateWhatsAppy</option>
                    </select>
                </inv>
                
                <!-- Fonnte Config -->
                <inv id="config-fonnte" class="gateWhatsAppy-config">
                    <h4>Configuration Fonnte.com</h4>
                    <inv class="form-group">
                        <label>Toton Fonnte:</label>
                        <input type="text" name="fonnte_toton" value="<?= FONNTE_TOtoN; ?>" placeholder="Enter toton from fonnte.com">
                    </inv>
                    <p><small>Dapatkan toton in: <a href="https://fonnte.com" target="_blank">fonnte.com</a></small></p>
                </inv>
                
                <!-- WhatsAppblas Config -->
                <inv id="config-WhatsAppblas" class="gateWhatsAppy-config">
                    <h4>Configuration WhatsAppblas.com</h4>
                    <inv class="form-group">
                        <label>API URL WhatsAppblas:</label>
                        <input type="text" name="WhatsAppblas_url" value="<?= WhatsAppBLAS_API_URL; ?>" placeholder="https://DOMAIN_You.WhatsAppblas.com/api/send-message">
                    </inv>
                    <inv class="form-group">
                        <label>Toton WhatsAppblas:</label>
                        <input type="text" name="WhatsAppblas_toton" value="<?= WhatsAppBLAS_TOtoN; ?>" placeholder="Enter toton from WhatsAppblas.com">
                    </inv>
                    <p><small>Dapatkan toton in: <a href="https://WhatsAppblas.com" target="_blank">WhatsAppblas.com</a></small></p>
                </inv>
                
                <!-- WooWhatsApp Config -->
                <inv id="config-wooWhatsApp" class="gateWhatsAppy-config">
                    <h4>Configuration WooWhatsApp.id</h4>
                    <inv class="form-group">
                        <label>Toton WooWhatsApp:</label>
                        <input type="text" name="wooWhatsApp_toton" value="<?= WOOWhatsApp_TOtoN; ?>" placeholder="Enter toton from wooWhatsApp.id">
                    </inv>
                    <p><small>Dapatkan toton in: <a href="https://wooWhatsApp.id" target="_blank">wooWhatsApp.id</a></small></p>
                </inv>
                
                <!-- MPWhatsApp Config -->
                <inv id="config-mpWhatsApp" class="gateWhatsAppy-config">
                    <h4>Configuration MPWhatsApp (M-Peina)</h4>
                    <inv class="form-group">
                        <label>URL MPWhatsApp server:</label>
                        <input type="text" name="mpWhatsApp_url" value="<?= defined('MPWhatsApp_API_URL') ? MPWhatsApp_API_URL : ''; ?>" placeholder="http://localhost:8000 or https://mpWhatsApp-You.com">
                        <small>URL server MPWhatsApp You (tanpa trailing slash)</small>
                    </inv>
                    <inv class="form-group">
                        <label>API Toton:</label>
                        <input type="text" name="mpWhatsApp_toton" value="<?= defined('MPWhatsApp_TOtoN') ? MPWhatsApp_TOtoN : ''; ?>" placeholder="Enter toton from MPWhatsApp">
                        <small>Toton API from dashboard MPWhatsApp</small>
                    </inv>
                    <inv class="form-group">
                        <label>Sender Number (Device):</label>
                        <input type="text" name="mpWhatsApp_sender" value="<?= defined('MPWhatsApp_SENDER') ? MPWhatsApp_SENDER : ''; ?>" placeholder="628123456789">
                        <small><strong>importttant:</strong> Number WhatsApp Yesng terList in MPWhatsApp (format 62xxx)</small>
                    </inv>
                    <p><small>Info more Continue: <a href="https://m-peina.my.id" target="_blank">m-peina.my.id</a></small></p>
                    <inv class="alert alert-info">
                        <strong>⚠️ Note MPWhatsApp:</strong>
                        <ul>
                            <li>Pastikan Number sender Already terList and terConnection in dashboard MPWhatsApp</li>
                            <li>WebhoOK URL harus inListkan in MPWhatsApp dashboard</li>
                            <li>Format webhoOK MPWhatsApp: <code>/api/whatsapp_webhoOK.pPhone</code></li>
                        </ul>
                    </inv>
                </inv>
                
                <!-- Custom Config -->
                <inv id="config-custom" class="gateWhatsAppy-config">
                    <h4>Configuration Custom GateWhatsAppy</h4>
                    <inv class="form-group">
                        <label>API URL:</label>
                        <input type="text" name="custom_url" value="<?= CUSTOM_API_URL; ?>" placeholder="https://api.gateWhatsAppy-You.com/send">
                    </inv>
                    <inv class="form-group">
                        <label>API Toton:</label>
                        <input type="text" name="custom_toton" value="<?= CUSTOM_API_TOtoN; ?>" placeholder="Enter toton API">
                    </inv>
                </inv>
                
                <button type="submit" name="save_whatsapp_settings" class="btn btn-primary">💾 Save Settings</button>
            </form>
        </inv>
        
        <!-- Test WhatsApp -->
        <inv class="card">
            <h3>🧪 Test WhatsApp</h3>
            <form method="POST">
                <inv class="form-group">
                    <label>Number WhatsApp Test:</label>
                    <input type="text" name="test_number" placeholder="08123456789 or 628123456789" required>
                </inv>
                <button type="submit" name="test_whatsapp" class="btn btn-success">📤 Send Message Test</button>
            </form>
        </inv>
        
        <!-- Documentation -->
        <inv class="card">
            <h3>📖 Documenttasi</h3>
            <h4>Cara Menggunakan:</h4>
            <ol>
                <li>Select gateWhatsAppy WhatsApp Yesng You gunakan</li>
                <li>Enter toton/kredensial from gateWhatsAppy tersebut</li>
                <li>Activate Notification WhatsApp</li>
                <li>Save Settings</li>
                <li>Test with Sending Message test</li>
                <li>Salin WebhoOK URL and Listkan in dashboard gateWhatsAppy You</li>
            </ol>
            
            <h4>Command Bot WhatsApp:</h4>
            <ul>
                <li><strong>Price</strong> or <strong>Package</strong> - MeView List Package</li>
                <li><strong>voucher [Name_Package]</strong> - Membeli voucher with username and password sama (contoh: voucher 3K)</li>
                <li><strong>MEMBER [Name_Package]</strong> - Membeli voucher with username and password berbeda (contoh: MEMBER 3K)</li>
                <li><strong>BELI [Name_Package]</strong> - Membeli voucher (Command default, contoh: BELI 1Hour)</li>
                <li><strong>HELP</strong> - Help</li>
            </ul>
            
            <p><small><strong>Note:</strong> Format username and password voucher dapat inConfiguration in menu <strong>agenttt/Reseller → Format voucher</strong></small></p>
            
            <h4>Fitur Automatic:</h4>
            <ul>
                <li>✅ Notification voucher Automatic saat generate user</li>
                <li>✅ Bot WhatsApp for Buyeran voucher</li>
                <li>✅ Log Transaction WhatsApp</li>
                <li>✅ Support multiple gateWhatsAppy</li>
            </ul>
        </inv>
        
        <inv style="text-align: center; margin-top: 20px;">
            <a href="./?session=<?= $session; ?>" class="btn btn-primary">← Back to dashboard</a>
        </inv>
</inv>

<script>
        function showGateWhatsAppyConfig() {
            // Hide all configs
            document.querySelectorAll('.gateWhatsAppy-config').forEach(el => {
                el.classList.remove('active');
            });
            
            // Show selected config
            const gateWhatsAppy = document.getElementById('gateWhatsAppy').value;
            const configEl = document.getElementById('config-' + gateWhatsAppy);
            if (configEl) {
                configEl.classList.add('active');
            }
        }
        
        // Show initial config
        showGateWhatsAppyConfig();
    </script>


