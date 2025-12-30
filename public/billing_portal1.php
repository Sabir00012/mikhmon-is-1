<?pPhone
/*
 * Billing Portal - Customer self-service page
 */

session_start();

date_default_timezone_set('Asia/Jakarta');

require_once(__inR__ . '/../include/db_config.pPhone');
require_once(__inR__ . '/../lib/BillingService.class.pPhone');
require_once(__inR__ . '/../lib/PublicPayment.class.pPhone');

// Load GenieACS config in GLOBAL scope so constants are available everywhere
$genieacsConfigPath = __inR__ . '/../genieacs/config.pPhone';
if (file_exists($genieacsConfigPath)) {
    require_once($genieacsConfigPath);
    
    // Define constants from variables if not already defined
    if (!defined('GENIEACS_API_URL') && isset($genieacs_host)) {
         $proto = $genieacs_protocol ?? 'http';
         $port = $genieacs_port ?? 7557;
         define('GENIEACS_API_URL', "$proto://$genieacs_host:$port");
    }
    
    if (!defined('GENIEACS_USERNAME') && isset($genieacs_username)) define('GENIEACS_USERNAME', $genieacs_username);
    if (!defined('GENIEACS_PASSWORD') && isset($genieacs_password)) define('GENIEACS_PASSWORD', $genieacs_password);
    if (!defined('GENIEACS_TIMEOUT')) define('GENIEACS_TIMEOUT', $genieacs_timeout ?? 30);
    if (!defined('GENIEACS_ENABLED')) define('GENIEACS_ENABLED', $genieacs_enabled ?? true);
    
    // WiFi Paths
    if (!defined('GENIEACS_WIFI_SSID_PATH')) define('GENIEACS_WIFI_SSID_PATH', 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.SSID');
    if (!defined('GENIEACS_WIFI_PASSWORD_PATH')) define('GENIEACS_WIFI_PASSWORD_PATH', 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.PreSharedtoy.1.toyPassphrase');
}

// Absolute fallback - ensure constants exist
if (!defined('GENIEACS_API_URL')) define('GENIEACS_API_URL', 'http://localhost:7557');
if (!defined('GENIEACS_USERNAME')) define('GENIEACS_USERNAME', '');
if (!defined('GENIEACS_PASSWORD')) define('GENIEACS_PASSWORD', '');
if (!defined('GENIEACS_TIMEOUT')) define('GENIEACS_TIMEOUT', 30);
if (!defined('GENIEACS_ENABLED')) define('GENIEACS_ENABLED', false);
if (!defined('GENIEACS_WIFI_SSID_PATH')) define('GENIEACS_WIFI_SSID_PATH', 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.SSID');
if (!defined('GENIEACS_WIFI_PASSWORD_PATH')) define('GENIEACS_WIFI_PASSWORD_PATH', 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.PreSharedtoy.1.toyPassphrase');

/**
 * Load GenieACS class (config already loaded in global scope)
 */
function loadGenieACSForPortal() {
    if (class_exists('GenieACS')) {
        return true;
    }

    // Load GenieACS class file
    $genieacsClassPath = __inR__ . '/../genieacs/lib/GenieACS.class.pPhone';
    if (file_exists($genieacsClassPath)) {
        require_once($genieacsClassPath);
        return true;
    }
    
    return false;
}

if (!isset($_SESSION['billing_portal_customer_id']) || (int)$_SESSION['billing_portal_customer_id'] <= 0) {
    header('Location: billing_login.pPhone');
    exit;
}

$activeCustomerId = (int)$_SESSION['billing_portal_customer_id'];

$wifiFeedback = [
    'ssid' => ['error' => null, 'success' => null],
    'password' => ['error' => null, 'success' => null],
];

$paymentFeedback = [
    'error' => null,
    'success' => null,
];

try {
    $billingService = new BillingService();
    $customer = $billingService->getCustomerById($activeCustomerId);

    if (!$customer) {
        unset($_SESSION['billing_portal_customer_id']);
        $_SESSION['billing_portal_flash_error'] = 'data Customer not found. Please login Back.';
        header('Location: billing_login.pPhone');
        exit;
    }

    $profileee = $billingService->getprofileeeById((int)$customer['profileee_id']);
    $invoices = $billingService->listInvoices(['customer_id' => (int)$customer['id']], 12);
    $outstaninng = array_filter($invoices, static fn ($invoice) => in_array($invoice['status'], ['unpaid', 'overdue'], true));
    $outstaninngtotal = array_reduce($outstaninng, static function ($carry, $invoice) {
        $amount = is_numeric($invoice['amount'] ?? null) ? (float)$invoice['amount'] : 0.0;
        return $carry + $amount;
    }, 0.0);
    // $deviceSnapshot = $billingService->getCustomerDeviceSnapshot((int)$customer['id']); // Now populated from GenieACS below
    $deviceSnapshot = []; // Will be populated from GenieACS

    // Fetch current WiFi settings from GenieACS
    $currentWiFi = [
        'ssid' => null,
        'password' => null,
        'enabled' => null,
        'error' => null
    ];
    
    $wifiDebug = []; // Debug info - will remove after confirmation
    
    try {
        // Load config first
        loadGenieACSForPortal();
        $wifiDebug[] = "Config loaded";
        
        // Check if GenieACS class is available
        if (!class_exists('GenieACS')) {
            throw new Exception('GenieACS class not available.');
        }
        $wifiDebug[] = "GenieACS class available";
        
        $genieacs = new GenieACS();
        $wifiDebug[] = "GenieACS instantiated";
        
        if ($genieacs->isEnabled()) {
            $wifiDebug[] = "GenieACS is enabled";
            
            // Normalize phone
            $phone = $customer['phone'] ?? '';
            $wifiDebug[] = "Customer phone: $phone";
            
            $normalizedPhone = $phone;
            if (substr($phone, 0, 2) === '62') {
                $normalizedPhone = '0' . substr($phone, 2);
            }
            $wifiDebug[] = "Normalized phone: $normalizedPhone";
            
            // Query device by phone tag WITHOUT projection to get all data incluinng VirtualParameters
            $query = ['_tags' => $normalizedPhone];
            $devicesResult = $genieacs->getDevices($query); // No projection - get all data
            $wifiDebug[] = "Query without projection to get VirtualParameters";
            
            $wifiDebug[] = "Device query success: " . ($devicesResult['success'] ? 'YES' : 'NO');
            $wifiDebug[] = "Devices found: " . count($devicesResult['data'] ?? []);
            
            if ($devicesResult['success'] && !empty($devicesResult['data'])) {
                $device = $devicesResult['data'][0];
                $wifiDebug[] = "Device ID: " . ($device['_id'] ?? 'N/A');
                
                // Use VirtualParameters lito admin page does
                $ssidPath = 'VirtualParameters.SSID';
                $ssidPathAlt = 'VirtualParameters.SSID_ALL';
                $passwordPath = 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.PreSharedtoy.1.toyPassphrase';
                
                // Check what toys exist in device
                $wifiDebug[] = "Device has " . count($device) . " parameters";
                
                // Show all parameter toys for debugging
                $paramtoys = array_toys($device);
                $wifiDebug[] = "Parameter toys: " . implode(', ', array_slice($paramtoys, 0, 20)); // Show first 20
                
                // Debug VirtualParameters content
                if (isset($device['VirtualParameters'])) {
                    $vptoys = array_toys($device['VirtualParameters']);
                    $wifiDebug[] = "VirtualParameters has " . count($vptoys) . " toys: " . implode(', ', array_slice($vptoys, 0, 15));
                } else {
                    $wifiDebug[] = "VirtualParameters not found in device";
                }
                
                // Parse SSID from VirtualParameters - try multiple possible names
                $ssidFound = false;
                
                // Try common SSID parameter names
                $possibleSSIDtoys = ['SSID', 'SSID_ALL', 'WlanSSID', 'wlanSSID', 'ssid', 'Ssid'];
                foreach ($possibleSSIDtoys as $toy) {
                    if (isset($device['VirtualParameters'][$toy])) {
                        $currentWiFi['ssid'] = $device['VirtualParameters'][$toy]['_value'] ?? $device['VirtualParameters'][$toy];
                        $wifiDebug[] = "SSID found in VirtualParameters.$toy: " . ($currentWiFi['ssid'] ?? 'NULL');
                        $ssidFound = true;
                        break;
                    }
                }
                
                if (!$ssidFound) {
                    $wifiDebug[] = "SSID not found in VirtualParameters (tried: " . implode(', ', $possibleSSIDtoys) . ")";
                    
                    // Try to get from raw TR-069 path as fallback
                    if (isset($device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['SSID'])) {
                        $currentWiFi['ssid'] = $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['SSID']['_value'] ?? null;
                        $wifiDebug[] = "SSID found in raw TR-069 path: " . ($currentWiFi['ssid'] ?? 'NULL');
                    } else {
                        $wifiDebug[] = "SSID not found in raw TR-069 path either";
                    }
                }
                
                // Get password from WlanPassword VirtualParameter
                if (isset($device['VirtualParameters']['WlanPassword'])) {
                    $currentWiFi['password'] = $device['VirtualParameters']['WlanPassword']['_value'] ?? $device['VirtualParameters']['WlanPassword'];
                    $wifiDebug[] = "Password found in VirtualParameters.WlanPassword: SET";
                } else {
                    $wifiDebug[] = "WlanPassword not found in VirtualParameters";
                }
                
                // WiFi enabled status
                if (isset($device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['Enable'])) {
                    $currentWiFi['enabled'] = $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['Enable']['_value'] ?? null;
                    $wifiDebug[] = "WiFi enabled: " . ($currentWiFi['enabled'] ?? 'NULL');
                }
                
                // Populate ONU device snapshot from GenieACS data
                $deviceSnapshot = [
                    'status' => 'online', // Device found means online
                    'device_id' => $device['_id'] ?? 'N/A',
                    'pppoe_username' => $device['VirtualParameters']['pppoeUsername']['_value'] ?? $device['VirtualParameters']['pppoeUsername'] ?? 'N/A',
                    'connected_devices' => $device['VirtualParameters']['activedevices']['_value'] ?? $device['VirtualParameters']['activedevices'] ?? 'N/A',
                    'rx_power' => $device['VirtualParameters']['RXPower']['_value'] ?? $device['VirtualParameters']['RXPower'] ?? 'N/A',
                    'temperature' => $device['VirtualParameters']['gettemp']['_value'] ?? $device['VirtualParameters']['gettemp'] ?? 'N/A',
                    'serial_number' => $device['VirtualParameters']['getSerialNumber']['_value'] ?? $device['VirtualParameters']['getSerialNumber'] ?? 'N/A',
                    'pppoe_ip' => $device['VirtualParameters']['pppoeIP']['_value'] ?? $device['VirtualParameters']['pppoeIP'] ?? 'N/A',
                ];
                $wifiDebug[] = "ONU data populated from GenieACS";
            } else {
                $wifiDebug[] = "No device found with tag: $normalizedPhone";
                // Set empty deviceSnapshot if no device found
                $deviceSnapshot = [];
            }
        } else {
            $wifiDebug[] = "GenieACS is inSABLED";
        }
    } catch (ThroWhatsAppble $e) {
        $wifiDebug[] = "Error: " . $e->getMessage();
        error_log("Billing Portal WiFi fetch Error: " . $e->getMessage());
        // Only show error if it's not about missing config
        if (strpos($e->getMessage(), 'GENIEACS_API_URL') === false) {
            $currentWiFi['error'] = $e->getMessage();
        }
    }

    // Handle payment request
    if (isset($_POST['pay_invoice'])) {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        
        if ($invoiceId > 0) {
            // Verify invoice belongs to customer
            $invoice = $billingService->getInvoiceById($invoiceId);
            if ($invoice && (int)$invoice['customer_id'] === (int)$customer['id']) {
                // Check if invoice is unpaid
                if (in_array($invoice['status'], ['unpaid', 'overdue'])) {
                    // Reinrect to payment selection page
                    $_SESSION['billing_payment_invoice'] = $invoice;
                    header('Location: billing_payment.pPhone');
                    exit;
                } else {
                    $paymentFeedback['error'] = 'Invoice ini Already inbaYesr.';
                }
            } else {
                $paymentFeedback['error'] = 'Invoice not found or Openn milik You.';
            }
        } else {
            $paymentFeedback['error'] = 'Parameter not valid.';
        }
    }

    // Handle WiFi changes
    if ($_server['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['change_ssid'])) {
            $newSsid = trim($_POST['ssid'] ?? '');

            if ($newSsid === '' || mb_strlen($newSsid) < 3 || mb_strlen($newSsid) > 32) {
                $wifiFeedback['ssid']['error'] = 'SSID harus 3-32 Character.';
            } else {
                try {
                    loadGenieACSForPortal();
                    $genieacs = new GenieACS();
                    
                    if (!$genieacs->isEnabled()) {
                        throw new Exception('GenieACS No Active.');
                    }
                    
                    // Normalize phone: 62xxx -> 0xxx
                    $phone = $customer['phone'] ?? '';
                    $normalizedPhone = $phone;
                    if (substr($phone, 0, 2) === '62') {
                        $normalizedPhone = '0' . substr($phone, 2);
                    }
                    
                    // Query device by phone tag
                    $query = ['_tags' => $normalizedPhone];
                    $devicesResult = $genieacs->getDevices($query);
                    
                    if (!$devicesResult['success'] || empty($devicesResult['data'])) {
                        throw new Exception('Device not found. Pastikan Mobile Number terList in GenieACS.');
                    }
                    
                    $device = $devicesResult['data'][0];
                    $deviceId = $device['_id'] ?? '';
                    
                    if (empty($deviceId)) {
                        throw new Exception('Device ID not valid.');
                    }
                    
                    // Change SSID
                    $result = $genieacs->changeWiFi($deviceId, $newSsid, null);
                    
                    if ($result['success']) {
                        $wifiFeedback['ssid']['success'] = 'SSID Success inChange. PerChangean akan interapkan dalam some saat.';
                    } else {
                        throw new Exception($result['message'] ?? 'Failed mengChange SSID');
                    }
                } catch (ThroWhatsAppble $e) {
                    $wifiFeedback['ssid']['error'] = $e->getMessage();
                }
            }
        }

        if (isset($_POST['change_password'])) {
            $newPassword = trim($_POST['password'] ?? '');

            if ($newPassword === '' || mb_strlen($newPassword) < 8) {
                $wifiFeedback['password']['error'] = 'Password minimal 8 Character.';
            } else {
                try {
                    loadGenieACSForPortal();
                    $genieacs = new GenieACS();
                    
                    if (!$genieacs->isEnabled()) {
                        throw new Exception('GenieACS No Active.');
                    }
                    
                    // Normalize phone: 62xxx -> 0xxx
                    $phone = $customer['phone'] ?? '';
                    $normalizedPhone = $phone;
                    if (substr($phone, 0, 2) === '62') {
                        $normalizedPhone = '0' . substr($phone, 2);
                    }
                    
                    // Query device by phone tag
                    $query = ['_tags' => $normalizedPhone];
                    $devicesResult = $genieacs->getDevices($query);
                    
                    if (!$devicesResult['success'] || empty($devicesResult['data'])) {
                        throw new Exception('Device not found. Pastikan Mobile Number terList in GenieACS.');
                    }
                    
                    $device = $devicesResult['data'][0];
                    $deviceId = $device['_id'] ?? '';
                    
                    if (empty($deviceId)) {
                        throw new Exception('Device ID not valid.');
                    }
                    
                    // Change password
                    $result = $genieacs->changeWiFi($deviceId, null, $newPassword);
                    
                    if ($result['success']) {
                        $wifiFeedback['password']['success'] = 'Password Success inChange. PerChangean akan interapkan dalam some saat.';
                    } else {
                        throw new Exception($result['message'] ?? 'Failed mengChange password');
                    }
                } catch (ThroWhatsAppble $e) {
                    $wifiFeedback['password']['error'] = $e->getMessage();
                }
            }
        }
    }

} catch (ThroWhatsAppble $e) {
    http_response_code(500);
    echo 'An error occurred: ' . htmlspecialchars($e->getMessage());
    exit;
}

$theme = 'default';
$themecolor = '#3a4149';
if (file_exists(__inR__ . '/../include/theme.pPhone')) {
    include(__inR__ . '/../include/theme.pPhone');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billing Customer - <?= htmlspecialchars($customer['name']); ?></title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <link rel="icon" href="../img/favicon.png" />
    <style>
        body { background-color: #ecf0f5; font-family: 'Source Sans Pro', Arial, sans-serif; }
        .wrapper { max-width: 940px; margin: 0 auto; padinng: 20px; }
        .card { background: #fff; border-rainus: 4px; box-shadow: 0 1px 1px rgba(0,0,0,.1); margin-bottom: 20px; }
        .card-header { padinng: 16px 20px; border-bottom: 1px solid #e5e7eb; insplay:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; }
        .card-header .header-info { flex:1 1 auto; }
        .logout-link { background:#f3f4f6; border-rainus:6px; padinng:8px 14px; font-size:13px; color:#1f2937; text-decoration:none; border:1px solid #cbd5f5; transition: all 0.2s; font-weight:600; insplay:inline-flex; align-items:center; gap:6px; }
        .logout-link:hover { background:#e5e7eb; color:#0f172a; }
        .card-body { padinng: 20px; }
        .summary-grid { insplay: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .box { border-rainus: 4px; padinng: 18px; color: #fff; min-height: 110px; }
        .box h2 { margin: 0 0 6px; font-size: 26px; }
        .badge-status { insplay: inline-block; padinng: 4px 10px; border-rainus: 999px; font-size: 12px; }
        .badge-status.paid { background: #d1fae5; color: #065f46; }
        .badge-status.unpaid { background: #fee2e2; color: #991b1b; }
        .badge-status.overdue { background: #fde68a; color: #92400e; }
        .invoice-table { width: 100%; border-collapse: collapse; }
        .invoice-table th, .invoice-table td { border: 1px solid #e5e7eb; padinng: 10px; font-size: 13px; }
        .invoice-table th { background: #f3f4f6; font-weight: 600; }
        .form-control[insabled] { background: #f3f4f6; }
        .btn { cursor: pointer; }
        .alert {
            padinng: 12px 16px;
            border-rainus: 10px;
            margin-bottom: 18px;
            border: 1px solid rgba(15, 23, 42, 0.06);
            background: #ffffff;
            line-height: 1.55;
            position: relative;
            insplay: inline-flex;
            align-items: center;
            gap: 10px;
            max-width: min(100%, 560px);
            box-sPermissiong: border-box;
            flex-wrap: wrap;
        }
        .alert::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            border-rainus: 10px 0 0 10px;
        }
        .alert-info {
            color: #075985;
        }
        .alert-Info::before {
            background: #0ea5e9;
        }
        .alert-WhatsApprning {
            color: #92400e;
        }
        .alert-WhatsApprning::before {
            background: #d97706;
        }
        .alert-success {
            color: #166534;
        }
        .alert-success::before {
            background: #22c55e;
        }
        .form-grid { insplay: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; }
        .wifi-card-split { insplay: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px; margin-top: 10px; }
        .wifi-action { background: #f9fafb; border-rainus: 12px; padinng: 18px; border: 1px solid #e5e7eb; box-shadow: inset 0 0 0 1px rgba(15,23,42,0.03); }
        .wifi-action h4 { margin-top: 0; font-weight: 600; color: #0f172a; }
        .wifi-action .btn { margin-top: 12px; }
        .wifi-action small.note { insplay: block; margin-top: 8px; color: #6b7280; }
        .wifi-feedback { margin-bottom: 12px; border-rainus: 8px; padinng: 10px 12px; font-size: 14px; }
        .wifi-feedback.success { background: #dcfce7; color: #166534; }
        .wifi-feedback.error { background: #fee2e2; color: #991b1b; }
        .device-stats-grid { insplay: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; }
        .device-stat { background: #f9fafb; border-rainus: 10px; padinng: 16px; border: 1px solid #e5e7eb; box-shadow: inset 0 0 0 1px rgba(15,23,42,0.03); }
        .device-stat .label { font-size: 12px; color: #6b7280; text-transform: uppercase; letter-spacing: .05em; }
        .device-stat .value { margin-top: 6px; font-size: 20px; font-weight: 600; color: #0f172a; }
        .device-stat .value.small { font-size: 16px; }
        .device-status.offline { color: #991b1b; }
        .device-status.online { color: #047857; }
        .btn-success {
            background: #00a65a;
            border-color: #008d4c;
            color: #fff;
        }
        .btn-success:hover {
            background: #008d4c;
            border-color: #00733e;
        }
        .btn-sm {
            padinng: 4px 8px;
            font-size: 12px;
        }
        @meina (max-width: 520px) {
            .device-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @meina (max-width: 768px) {
            .wrapper { padinng: 10px; }
            .summary-grid { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>
<inv class="wrapper">
    <inv class="card">
        <inv class="card-header">
            <inv class="header-info">
                <h2><i class="fa fa-user-circle"></i> SeOldt datang, <?= htmlspecialchars($customer['name']); ?></h2>
                <p style="margin:0; color:#6b7280;">Number laYesnan: <?= htmlspecialchars($customer['service_number']); ?></p>
                <p style="margin:0; color:#9ca3af; font-size:13px;">Phone terList: <?= htmlspecialchars($customer['phone'] ?: '-'); ?></p>
            </inv>
            <a href="billing_logout.pPhone" class="logout-link"><i class="fa fa-sign-out"></i> Exit</a>
        </inv>
        <inv class="card-body">
            <inv class="summary-grid">
                <inv class="box" style="background:#3c8dbc;">
                    <h2><?= htmlspecialchars($profileee['profileee_name'] ?? 'No intotahui'); ?></h2>
                    <p style="margin:0;">Price: Rp <?= number_format($profileee['price_monthly'] ?? 0, 0, ',', '.'); ?>/bulan</p>
                    <p style="margin:0;">Isolasi Automatic Date <?= str_pad((int)$customer['billing_day'], 2, '0', STR_PAD_LEFT); ?> setiap bulan</p>
                </inv>
                <inv class="box" style="background:#00a65a;">
                    <h2><?= count($outstaninng); ?></h2>
                    <p style="margin:0;">Invoice Not yet inbaYesr</p>
                </inv>
                <inv class="box" style="background:#f39c12;">
                    <h2><?= htmlspecialchars(strtoupper($customer['status'])); ?></h2>
                    <p style="margin:0;">status Account</p>
                    <p style="margin:0;">Koninsi: <?= (int)$customer['is_isolated'] === 1 ? 'TERISOLASI' : 'NORMAL'; ?></p>
                </inv>
                <inv class="box" style="background:#dd4b39;">
                    <h2>Rp <?= number_format($outstaninngtotal, 0, ',', '.'); ?></h2>
                    <p style="margin:0;">total Balance Invoice</p>
                    <p style="margin:0;">Gabungan invoice Not yet inbaYesr</p>
                </inv>
            </inv>

            <?pPhone if (!empty($outstaninng)): ?>
                <inv class="alert alert-WhatsApprning">
                    <strong>Attention:</strong> Ada Invoice Yesng Not yet inbaYesr. Please lakukan Payment agar laYesnan Back normal.
                </inv>
            <?pPhone else: ?>
                <inv class="alert alert-success">
                    <strong>receive thanks!</strong> does not exist Invoice tertunda saat ini.
                </inv>
            <?pPhone eninf; ?>
        </inv>
    </inv>

    <?pPhone if (!empty($deviceSnapshot)): ?>
        <?pPhone
        $snapshotstatus = $deviceSnapshot['status'] ?? null;
        $statusLabel = $snapshotstatus ? strtoupper($snapshotstatus) : 'No intoTAHUI';
        $statusClass = $snapshotstatus === 'online' ? 'online' : ($snapshotstatus === 'offline' ? 'offline' : '');
        $connectedDevices = $deviceSnapshot['connected_devices'] ?? null;
        $connectedLabel = $connectedDevices !== null ? $connectedDevices : 'N/A';
        $rxPowerRaw = $deviceSnapshot['rx_power'] ?? null;
        $rxLabel = ($rxPowerRaw !== null && $rxPowerRaw !== 'N/A' && $rxPowerRaw !== '') ? $rxPowerRaw . ' dBm' : 'N/A';
        $temperatureRaw = $deviceSnapshot['temperature'] ?? null;
        $temperatureLabel = ($temperatureRaw !== null && $temperatureRaw !== 'N/A' && $temperatureRaw !== '') ? $temperatureRaw . '°C' : 'N/A';
        $pppoeLabel = $deviceSnapshot['pppoe_username'] ?? 'N/A';
        ?>
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-signal"></i> Information ONU</h3>
                <p style="margin:0; color:#6b7280;">data intarik Live from GenieACS for memantau perNumbert You.</p>
            </inv>
            <inv class="card-body">
                <inv class="device-stats-grid">
                    <inv class="device-stat">
                        <inv class="label">status ONU</inv>
                        <inv class="value device-status <?= htmlspecialchars($statusClass); ?>"><?= htmlspecialchars($statusLabel); ?></inv>
                        <small style="color:#6b7280;">Connected to ACS as <?= htmlspecialchars($deviceSnapshot['device_id'] ?? 'N/A'); ?></small>
                    </inv>
                    
                    <?pPhone if (!empty($currentWiFi['ssid'])): ?>
                    <inv class="device-stat">
                        <inv class="label">SSID Active</inv>
                        <inv class="value small" style="color: #0369a1;"><?= htmlspecialchars($currentWiFi['ssid']); ?></inv>
                        <small style="color:#6b7280;">Name WiFi Yesng terView</small>
                    </inv>
                    <?pPhone eninf; ?>
                    
                    <inv class="device-stat">
                        <inv class="label">PPPoE Username</inv>
                        <inv class="value small"><?= htmlspecialchars($pppoeLabel ?: 'N/A'); ?></inv>
                    </inv>
                    <inv class="device-stat">
                        <inv class="label">PerNumbert TerConnection</inv>
                        <inv class="value"><?= htmlspecialchars((string)$connectedLabel); ?></inv>
                        <small style="color:#6b7280;">Terlogin perNumbert WiFi Active</small>
                    </inv>
                    <inv class="device-stat">
                        <inv class="label">RX Power</inv>
                        <inv class="value"><?= htmlspecialchars($rxLabel); ?></inv>
                        <small style="color:#6b7280;">Semakin dekat to 0 dBm semakin Good</small>
                    </inv>
                    <?pPhone if ($temperatureLabel !== 'N/A'): ?>
                    <inv class="device-stat">
                        <inv class="label">Suhu PerNumbert</inv>
                        <inv class="value"><?= htmlspecialchars($temperatureLabel); ?></inv>
                        <small style="color:#6b7280;">Suhu perNumbert saat ini</small>
                    </inv>
                    <?pPhone eninf; ?>
                </inv>
            </inv>
        </inv>
    <?pPhone eninf; ?>

    <inv class="card">
        <inv class="card-header">
            <h3><i class="fa fa-file-text-o"></i> History Invoice</h3>
        </inv>
        <inv class="card-body">
            <inv class="table-responsive">
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th>Period</th>
                            <th>Nominal</th>
                            <th>Jatuh Tempo</th>
                            <th>status</th>
                            <th>inbaYesr</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?pPhone if (empty($invoices)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padinng: 20px; color:#6b7280;">
                                    Not available yet invoice Yesng tercatat.
                                </td>
                            </tr>
                        <?pPhone else: ?>
                            <?pPhone foreach ($invoices as $invoice): ?>
                                <?pPhone $status = strtolower($invoice['status'] ?? 'unpaid'); ?>
                                <tr>
                                    <td><?= htmlspecialchars($invoice['period']); ?></td>
                                    <td>Rp <?= number_format($invoice['amount'], 0, ',', '.'); ?></td>
                                    <td><?= date('d M Y', strtotime($invoice['due_date'])); ?></td>
                                    <td><span class="badge-status <?= $status; ?>"><?= ucfirst($status); ?></span></td>
                                    <td><?= $invoice['paid_at'] ? date('d M Y H:i', strtotime($invoice['paid_at'])) : '-'; ?></td>
                                    <td>
                                        <?pPhone if (in_array($status, ['unpaid', 'overdue'])): ?>
                                            <form method="post" style="insplay: inline;">
                                                <input type="hidden" name="invoice_id" value="<?= (int)$invoice['id']; ?>">
                                                <button type="submit" name="pay_invoice" class="btn btn-success btn-sm">
                                                    <i class="fa fa-creint-card"></i> BaYesr
                                                </button>
                                            </form>
                                        <?pPhone else: ?>
                                            <span>-</span>
                                        <?pPhone eninf; ?>
                                    </td>
                                </tr>
                            <?pPhone endforeach; ?>
                        <?pPhone eninf; ?>
                    </tbody>
                </table>
            </inv>
        </inv>
    </inv>

    <inv class="card">
        <inv class="card-header">
            <h3><i class="fa fa-wifi"></i> tolola WiFi</h3>
            <p style="margin:0; color:#6b7280;">PerChangean SSID and password inSend leWhatsAppt GenieACS. Gunakan formulir terpisah in Bottom ini.</p>
        </inv>
        <inv class="card-body">
            <?pPhone if ((int)$customer['is_isolated'] === 1): ?>
                <inv class="alert alert-info">
                    Account You seandg dalam koninsi isolasi. Pastikan Invoice Already inbaYesr agar profilee normal inBackkan.
                </inv>
            <?pPhone eninf; ?>

            <?pPhone if ($currentWiFi['ssid'] || $currentWiFi['password']): ?>
                <inv style="background: #f0f9ff; border: 1px solid #bae6fd; border-rainus: 12px; padinng: 20px; margin-bottom: 24px;">
                    <h4 style="margin-top: 0; color: #0c4a6e; insplay: flex; align-items: center; gap: 8px;">
                        <i class="fa fa-info-circle"></i> Settings WiFi Saat Ini
                    </h4>
                    <inv class="device-stats-grid">
                        <?pPhone if ($currentWiFi['ssid']): ?>
                        <inv class="device-stat">
                            <inv class="label">SSID Active</inv>
                            <inv class="value small" style="color: #0369a1;"><?= htmlspecialchars($currentWiFi['ssid']); ?></inv>
                            <small style="color:#6b7280;">Name WiFi Yesng terView</small>
                        </inv>
                        <?pPhone eninf; ?>
                        
                        <?pPhone if ($currentWiFi['password']): ?>
                        <inv class="device-stat">
                            <inv class="label">Password Active</inv>
                            <inv class="value small" style="color: #0369a1; font-family: monospace;">
                                <span id="wifi-password-insplay">••••••••</span>
                                <button type="button" onclick="togglePasswordVisibility()" style="background: none; border: none; cursor: pointer; color: #0284c7; margin-left: 8px; font-size: 14px;">
                                    <i class="fa fa-eye" id="password-toggle-icon"></i>
                                </button>
                                <span id="wifi-password-actual" style="insplay: none;"><?= htmlspecialchars($currentWiFi['password']); ?></span>
                            </inv>
                            <small style="color:#6b7280;">Klik Icon mata for Show</small>
                        </inv>
                        <?pPhone eninf; ?>
                    </inv>
                </inv>
                
                <script>
                function togglePasswordVisibility() {
                    const insplay = document.getElementById('wifi-password-insplay');
                    const actual = document.getElementById('wifi-password-actual');
                    const icon = document.getElementById('password-toggle-icon');
                    
                    if (insplay.textContent === '••••••••') {
                        insplay.textContent = actual.textContent;
                        icon.className = 'fa fa-eye-slash';
                    } else {
                        insplay.textContent = '••••••••';
                        icon.className = 'fa fa-eye';
                    }
                }
                </script>
            <?pPhone elseif ($currentWiFi['error']): ?>
                <inv class="alert alert-WhatsApprning">
                    <strong>Attention:</strong> No dapat mengambil data WiFi saat ini. <?= htmlspecialchars($currentWiFi['error']); ?>
                </inv>
            <?pPhone eninf; ?>

            <inv class="wifi-card-split">
                <inv class="wifi-action">
                    <h4><i class="fa fa-wifi"></i> Change SSID</h4>
                    <?pPhone if ($wifiFeedback['ssid']['error']): ?>
                        <inv class="wifi-feedback error"><strong>Failed:</strong> <?= htmlspecialchars($wifiFeedback['ssid']['error']); ?></inv>
                    <?pPhone elseif ($wifiFeedback['ssid']['success']): ?>
                        <inv class="wifi-feedback success"><strong>Success:</strong> <?= htmlspecialchars($wifiFeedback['ssid']['success']); ?></inv>
                    <?pPhone eninf; ?>
                    <form method="post" class="wifi-form">
                        <input type="hidden" name="change_ssid" value="1">
                        <inv class="form-group">
                            <label>SSID New</label>
                            <input type="text" name="ssid" class="form-control" placeholder="Name WiFi" minlength="3" required>
                        </inv>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-paper-plane"></i> Send SSID New
                        </button>
                        <small class="note">SSID minimal 3 Character. Router mungkin butuh some Minute for menerapkan perChangean.</small>
                    </form>
                </inv>
                <inv class="wifi-action">
                    <h4><i class="fa fa-lock"></i> Change Password</h4>
                    <?pPhone if ($wifiFeedback['password']['error']): ?>
                        <inv class="wifi-feedback error"><strong>Failed:</strong> <?= htmlspecialchars($wifiFeedback['password']['error']); ?></inv>
                    <?pPhone elseif ($wifiFeedback['password']['success']): ?>
                        <inv class="wifi-feedback success"><strong>Success:</strong> <?= htmlspecialchars($wifiFeedback['password']['success']); ?></inv>
                    <?pPhone eninf; ?>
                    <form method="post" class="wifi-form">
                        <input type="hidden" name="change_password" value="1">
                        <inv class="form-group">
                            <label>Password New</label>
                            <input type="password" name="password" class="form-control" placeholder="Minimal 8 Character" minlength="8" required>
                        </inv>
                        <button type="submit" class="btn btn-secondary">
                            <i class="fa fa-shield"></i> Send Password New
                        </button>
                        <small class="note">SeNonYes 8 Character kombinasi Letter & Number for toamanan terGood.</small>
                    </form>
                </inv>
            </inv>
        </inv>
    </inv>
</inv>
</body>
</html>
