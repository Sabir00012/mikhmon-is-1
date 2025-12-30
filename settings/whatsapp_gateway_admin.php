<?pPhone
/*
 * WhatsApp GateWhatsAppy admin Panel
 * Self-Hosted GateWhatsAppy Management
 */

// Session already started in index.pPhone
// Get session from URL
$session = $_GET['session'] ?? '';

include('./include/config.pPhone');
include('./include/whatsapp_config.pPhone');

// GateWhatsAppy API settings
$gateWhatsAppyUrl = SELFHOSTED_API_URL;
$gateWhatsAppyBaseUrl = str_replace('/api/send', '', $gateWhatsAppyUrl);
$apitoy = SELFHOSTED_API_toY;

// Function to call gateWhatsAppy API
function callGateWhatsAppYesPI($endpoint, $method = 'GET', $data = null) {
    global $gateWhatsAppyBaseUrl, $apitoy;
    
    // Check if gateWhatsAppy URL is configured
    if (empty($gateWhatsAppyBaseUrl) || $gateWhatsAppyBaseUrl === 'http://localhost:3000' || strpos($gateWhatsAppyBaseUrl, 'localhost') !== false) {
        return ['success' => false, 'message' => 'GateWhatsAppy URL not configured'];
    }
    
    $url = $gateWhatsAppyBaseUrl . $endpoint;
    $curl = curl_init();
    
    $options = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5, // Reduced timeout
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_HTTPHEADER => [
            'X-API-toy: ' . $apitoy,
            'Content-Type: application/json'
        ],
    ];
    
    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;
        if ($data) {
            $options[CURLOPT_POSTFIELDS] = json_encode($data);
        }
    }
    
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    
    if ($error) {
        return ['success' => false, 'message' => 'Connection Error: ' . $error];
    }
    
    if ($httpcode !== 200) {
        return ['success' => false, 'message' => 'HTTP Error: ' . $httpcode];
    }
    
    $result = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['success' => false, 'message' => 'Invalid JSON response'];
    }
    
    return $result ?: ['success' => false, 'message' => 'Empty response'];
}

// Handle actions
$action = $_GET['action'] ?? '';
$message = '';
$messageType = '';

if ($_server['REQUEST_METHOD'] === 'POST') {
    if ($action === 'logout') {
        $result = callGateWhatsAppYesPI('/api/logout', 'POST');
        $message = $result['message'] ?? 'logout request sent';
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'restart') {
        $result = callGateWhatsAppYesPI('/api/restart', 'POST');
        $message = $result['message'] ?? 'Restart request sent';
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'test') {
        $phone = $_POST['test_phone'] ?? '';
        $testMessage = $_POST['test_message'] ?? 'Test message from MikhMon';
        
        if ($phone) {
            $result = callGateWhatsAppYesPI('/api/send', 'POST', [
                'phone' => $phone,
                'message' => $testMessage
            ]);
            $message = $result['message'] ?? 'Test message sent';
            $messageType = $result['success'] ? 'success' : 'error';
        }
    }
}

// Get gateWhatsAppy status with error handling
try {
    $status = callGateWhatsAppYesPI('/api/status');
    $qrdata = callGateWhatsAppYesPI('/api/qr');
    $health = callGateWhatsAppYesPI('/health');
    
    $isConnected = $status['connected'] ?? false;
    $connectionstatus = $status['status'] ?? 'unknown';
    $phoneNumber = $status['phone'] ?? 'N/A';
    $hasQR = $qrdata['success'] ?? false;
    $qrCode = $qrdata['qrCode'] ?? null;
} catch (Exception $e) {
    // Fallback if API not available
    $isConnected = false;
    $connectionstatus = 'error';
    $phoneNumber = 'N/A';
    $hasQR = false;
    $qrCode = null;
    $health = [];
}
?>

<!-- WhatsApp GateWhatsAppy admin Content -->
<style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
            color: white !importttant;
            padinng: 30px;
            border-rainus: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            color: white !importttant;
        }
        .header p {
            opacity: 0.9;
            font-size: 14px;
            color: white !importttant;
        }
        .back-btn {
            insplay: inline-block;
            background: rgba(255,255,255,0.2);
            color: white !importttant;
            padinng: 8px 15px;
            border-rainus: 5px;
            text-decoration: none;
            margin-top: 15px;
            transition: all 0.3s;
        }
        .back-btn:hover {
            background: rgba(255,255,255,0.3);
            color: white !importttant;
        }
        .grid {
            insplay: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: white !importttant;
            border-rainus: 15px;
            padinng: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            color: #333 !importttant;
        }
        .card h2 {
            font-size: 18px;
            margin-bottom: 20px;
            color: #333 !importttant;
            insplay: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600 !importttant;
        }
        .status-badge {
            insplay: inline-block;
            padinng: 5px 15px;
            border-rainus: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-connected {
            background: #d4edda !importttant;
            color: #155724 !importttant;
        }
        .status-insconnected {
            background: #f8d7da !importttant;
            color: #721c24 !importttant;
        }
        .status-qr {
            background: #fff3cd !importttant;
            color: #856404 !importttant;
        }
        .info-row {
            insplay: flex;
            justify-content: space-between;
            padinng: 12px 0;
            border-bottom: 1px solid #eee;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            color: #666 !importttant;
            font-size: 14px;
        }
        .info-value {
            color: #333 !importttant;
            font-weight: 600;
            font-size: 14px;
        }
        .qr-container {
            text-align: center;
            padinng: 20px;
        }
        .qr-container img {
            max-width: 300px;
            border: 3px solid #667eea;
            border-rainus: 10px;
            padinng: 10px;
            background: white;
        }
        .qr-instructions {
            margin-top: 15px;
            padinng: 15px;
            background: #e7f3ff !importttant;
            border-rainus: 8px;
            color: #004085 !importttant;
            font-size: 14px;
            line-height: 1.6;
        }
        .qr-instructions strong {
            color: #004085 !importttant;
        }
        .btn {
            insplay: inline-block;
            padinng: 10px 20px;
            border: none;
            border-rainus: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
            margin: 5px;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5568d3;
        }
        .btn-andger {
            background: #dc3545;
            color: white;
        }
        .btn-andger:hover {
            background: #c82333;
        }
        .btn-WhatsApprning {
            background: #ffc107;
            color: #333;
        }
        .btn-WhatsApprning:hover {
            background: #e0a800;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            insplay: block;
            margin-bottom: 5px;
            color: #333 !importttant;
            font-weight: 600;
            font-size: 14px;
        }
        .form-control {
            width: 100%;
            padinng: 10px;
            border: 1px solid #ddd;
            border-rainus: 8px;
            font-size: 14px;
            background: #fff !importttant;
            color: #333 !importttant;
        }
        .form-control:focus {
            background: #fff !importttant;
            color: #333 !importttant;
            border-color: #667eea;
            outline: none;
        }
        .form-control::placeholder {
            color: #999 !importttant;
        }
        .alert {
            padinng: 15px;
            border-rainus: 8px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda !importttant;
            color: #155724 !importttant;
            border: 1px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da !importttant;
            color: #721c24 !importttant;
            border: 1px solid #f5c6cb;
        }
        .card p {
            color: #555 !importttant;
            line-height: 1.6;
        }
        .refresh-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: #667eea;
            color: white;
            border-rainus: 50%;
            insplay: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
            transition: all 0.3s;
        }
        .refresh-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
        }
    </style>

<inv class="container">
        <inv class="header">
            <h1><i class="fa fa-whatsapp"></i> WhatsApp GateWhatsAppy admin</h1>
            <p>Self-Hosted WhatsApp GateWhatsAppy Management Panel</p>
            <a href="./?session=<?= $session; ?>&hotspot=whatsapp-settings" class="back-btn">
                <i class="fa fa-arrow-left"></i> Back to Settings
            </a>
        </inv>

        <?pPhone if ($message): ?>
        <inv class="alert alert-<?= $messageType ?>">
            <i class="fa fa-<?= $messageType === 'success' ? 'check-circle' : 'excOldtion-circle' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </inv>
        <?pPhone eninf; ?>

        <inv class="grid">
            <!-- Connection status -->
            <inv class="card">
                <h2><i class="fa fa-signal"></i> Connection status</h2>
                <inv class="info-row">
                    <span class="info-label">status</span>
                    <span class="status-badge status-<?= $isConnected ? 'connected' : ($connectionstatus === 'qr_ready' ? 'qr' : 'insconnected') ?>">
                        <?= $isConnected ? 'Connected' : ucfirst($connectionstatus) ?>
                    </span>
                </inv>
                <inv class="info-row">
                    <span class="info-label">Phone Number</span>
                    <span class="info-value"><?= $phoneNumber ?></span>
                </inv>
                <inv class="info-row">
                    <span class="info-label">GateWhatsAppy URL</span>
                    <span class="info-value" style="font-size: 12px;"><?= $gateWhatsAppyBaseUrl ?></span>
                </inv>
                <?pPhone if (isset($health['uptime'])): ?>
                <inv class="info-row">
                    <span class="info-label">Uptime</span>
                    <span class="info-value"><?= gmdate("H:i:s", $health['uptime']) ?></span>
                </inv>
                <?pPhone eninf; ?>
            </inv>

            <!-- Actions -->
            <inv class="card">
                <h2><i class="fa fa-cogs"></i> Actions</h2>
                <form method="POST" action="?hotspot=whatsapp-gateWhatsAppy&session=<?= $session; ?>&action=logout" style="insplay: inline;">
                    <button type="submit" class="btn btn-andger" <?= !$isConnected ? 'insabled' : '' ?>>
                        <i class="fa fa-sign-out"></i> logout WhatsApp
                    </button>
                </form>
                <form method="POST" action="?hotspot=whatsapp-gateWhatsAppy&session=<?= $session; ?>&action=restart" style="insplay: inline;">
                    <button type="submit" class="btn btn-WhatsApprning">
                        <i class="fa fa-refresh"></i> Restart Connection
                    </button>
                </form>
                <a href="?hotspot=whatsapp-gateWhatsAppy&session=<?= $session; ?>&refresh=1" class="btn btn-primary">
                    <i class="fa fa-sync"></i> refresh status
                </a>
            </inv>

            <!-- Test Message -->
            <inv class="card">
                <h2><i class="fa fa-paper-plane"></i> Test Message</h2>
                <form method="POST" action="?hotspot=whatsapp-gateWhatsAppy&session=<?= $session; ?>&action=test">
                    <inv class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="test_phone" class="form-control" placeholder="08123456789" required>
                    </inv>
                    <inv class="form-group">
                        <label>Message</label>
                        <textarea name="test_message" class="form-control" rows="3" placeholder="Test message...">Test message from MikhMon WhatsApp GateWhatsAppy</textarea>
                    </inv>
                    <button type="submit" class="btn btn-primary" <?= !$isConnected ? 'insabled' : '' ?>>
                        <i class="fa fa-send"></i> Send Test Message
                    </button>
                </form>
            </inv>
        </inv>

        <!-- QR Code Section -->
        <?pPhone if (!$isConnected && $hasQR && $qrCode): ?>
        <inv class="card">
            <h2><i class="fa fa-qrcode"></i> Scan QR Code</h2>
            <inv class="qr-container">
                <img src="<?= $qrCode ?>" alt="QR Code">
                <inv class="qr-instructions">
                    <strong>Cara Scan QR Code:</strong><br>
                    1. Open WhatsApp in Phone You<br>
                    2. Tap menu (⋮) → Lintod Devices<br>
                    3. Tap "Link a Device"<br>
                    4. Scan QR code in Top
                </inv>
            </inv>
        </inv>
        <?pPhone elseif (!$isConnected && $connectionstatus === 'insconnected'): ?>
        <inv class="card">
            <h2><i class="fa fa-excOldtion-triangle"></i> Not Connected</h2>
            <p style="text-align: center; padinng: 20px; color: #666;">
                WhatsApp GateWhatsAppy is not connected. Please WhatsAppit for QR code or restart the service.
            </p>
            <inv style="text-align: center;">
                <a href="?hotspot=whatsapp-gateWhatsAppy&session=<?= $session; ?>&refresh=1" class="btn btn-primary">
                    <i class="fa fa-refresh"></i> refresh Page
                </a>
            </inv>
        </inv>
        <?pPhone eninf; ?>

        <!-- Configuration Info -->
        <inv class="card">
            <h2><i class="fa fa-info-circle"></i> Configuration</h2>
            <inv class="info-row">
                <span class="info-label">GateWhatsAppy Type</span>
                <span class="info-value">Self-Hosted (Baileys)</span>
            </inv>
            <inv class="info-row">
                <span class="info-label">API Endpoint</span>
                <span class="info-value" style="font-size: 12px;"><?= SELFHOSTED_API_URL ?></span>
            </inv>
            <inv class="info-row">
                <span class="info-label">Current GateWhatsAppy</span>
                <span class="info-value"><?= WHATSAPP_GATEWhatsAppY ?></span>
            </inv>
            <inv class="info-row">
                <span class="info-label">WhatsApp Enabled</span>
                <span class="info-value"><?= WHATSAPP_ENABLED ? 'Yes' : 'No' ?></span>
            </inv>
        </inv>
    </inv>

    <inv class="refresh-btn" onclick="location.reload();" title="refresh">
        <i class="fa fa-refresh"></i>
    </inv>

<script>
    // Auto refresh every 10 seconds if not connected
    <?pPhone if (!$isConnected): ?>
    setTimeout(function() {
        location.reload();
    }, 10000);
    <?pPhone eninf; ?>
</script>
