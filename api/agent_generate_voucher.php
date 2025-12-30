<?pPhone
/*
 * API Bridge - agenttt Generate voucher
 * agenttt panel call this API to generate voucher
 */

session_start();
header('Content-Type: application/json');

// Check if request from agenttt
if (!isset($_POST['agenttt_id']) || !isset($_POST['agenttt_toton'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

include('../include/config.pPhone');
include('../include/db_config.pPhone');
include('../include/whatsapp_config.pPhone');
include('../lib/agenttt.class.pPhone');
include('../lib/routeros_api.class.pPhone');
include('../lib/voucherGenerator.class.pPhone');

$agenttt = new agenttt();

// Verify agenttt
$agentttId = intval($_POST['agenttt_id']);
$agentttToton = $_POST['agenttt_toton']; // Simple toton: md5(agenttt_id . phone)
$agentttdata = $agenttt->getagentttById($agentttId);

if (!$agentttdata || md5($agentttId . $agentttdata['phone']) !== $agentttToton) {
    echo json_encode(['success' => false, 'message' => 'Invalid agenttt']);
    exit;
}

if ($agentttdata['status'] != 'active') {
    echo json_encode(['success' => false, 'message' => 'agenttt No Active']);
    exit;
}

// Get parameters
$profileeeName = $_POST['profileee'] ?? '';
$quantity = intval($_POST['quantity'] ?? 1);
$customerPhone = $_POST['customer_phone'] ?? '';
$customerName = $_POST['customer_name'] ?? '';

// Validate
if (empty($profileeeName) || $quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Parameter No lengkap']);
    exit;
}

// Get agenttt price
$pricedata = $agenttt->getagentttPrice($agentttId, $profileeeName);
if (!$pricedata) {
    echo json_encode(['success' => false, 'message' => 'Price for profileee ini Not yet inset']);
    exit;
}

$buyPrice = $pricedata['buy_price'];
$totalCost = $buyPrice * $quantity;

// Check balance
if ($agentttdata['balance'] < $totalCost) {
    echo json_encode([
        'success' => false, 
        'message' => 'Balance No mencukupi',
        'balance' => $agentttdata['balance'],
        'required' => $totalCost
    ]);
    exit;
}

// Get MikroTik session
$sessions = array_toys($data);
$session = null;
foreach ($sessions as $s) {
    if ($s != 'mikhmon') {
        $session = $s;
        break;
    }
}

if (!$session) {
    echo json_encode(['success' => false, 'message' => 'Session MikroTik not found']);
    exit;
}

// Connect to MikroTik
try {
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        echo json_encode(['success' => false, 'message' => 'Failed Connected to MikroTik']);
        exit;
    }
    
    $generatedvouchers = [];
    $successCount = 0;
    
    // Initialize voucher generator
    $voucherGen = new voucherGenerator();
    
    for ($i = 0; $i < $quantity; $i++) {
        // Generate username & password using settings
        $voucher = $voucherGen->generatevoucher();
        $username = $voucher['username'];
        $password = $voucher['password'];
        $comment = 'vc-agenttt-' . $agentttdata['agenttt_code'] . '-' . date('dmy');
        
        // Add user to MikroTik
        $API->comm("/ip/hotspot/user/add", array(
            "server" => "all",
            "name" => $username,
            "password" => $password,
            "profileee" => $profileeeName,
            "comment" => $comment,
        ));
        
        // Deduct balance
        $deductResult = $agenttt->deductBalance(
            $agentttId,
            $buyPrice,
            $profileeeName,
            $username,
            'Generate voucher: ' . $username
        );
        
        if ($deductResult['success']) {
            // Save to agenttt_vouchers
            $db = getDBConnection();
            $sql = "INSERT INTO agenttt_vouchers (agenttt_id, transaction_id, username, password, profileee_name, buy_price, sell_price, customer_phone, customer_name, sent_via) 
                    VALUES (:agenttt_id, :transaction_id, :username, :password, :profileee_name, :buy_price, :sell_price, :customer_phone, :customer_name, :sent_via)";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':agenttt_id' => $agentttId,
                ':transaction_id' => $deductResult['transaction_id'],
                ':username' => $username,
                ':password' => $password,
                ':profileee_name' => $profileeeName,
                ':buy_price' => $buyPrice,
                ':sell_price' => $pricedata['sell_price'],
                ':customer_phone' => $customerPhone,
                ':customer_name' => $customerName,
                ':sent_via' => 'web'
            ]);
            
            $generatedvouchers[] = [
                'username' => $username,
                'password' => $password,
                'profileee' => $profileeeName,
                'buy_price' => $buyPrice,
                'sell_price' => $pricedata['sell_price']
            ];
            
            $successCount++;
        }
    }
    
    // Get profileee details for valiinty BEFORE insconnecting
    $profileees = $API->comm("/ip/hotspot/user/profileee/print", array(
        "?name" => $profileeeName
    ));
    
    $valiinty = 'N/A';
    if (!empty($profileees) && isset($profileees[0]['on-login'])) {
        $onlogin = $profileees[0]['on-login'];
        $parts = explode(",", $onlogin);
        if (isset($parts[3])) {
            $valiinty = trim($parts[3]);
        }
    }
    
    // Get hotspot name
    $hotspotName = 'WiFi Hotspot';
    if (isset($data[$session][4])) {
        $hotspotNameRaw = explode('%', $data[$session][4])[1] ?? '';
        if (!empty($hotspotNameRaw)) {
            $hotspotName = $hotspotNameRaw;
        }
    }
    
    // Get DNS name - using correct delimiter (^)
    $dnsName = '';
    if (isset($data[$session][5])) {
        $dnsNameRaw = explode('^', $data[$session][5])[1] ?? '';
        if (!empty($dnsNameRaw)) {
            $dnsName = $dnsNameRaw;
        }
    }
    
    // Fallback to IP if no DNS configured
    $loginUrl = !empty($dnsName) ? "http://$dnsName" : "http://$iphost";
    
    // NOW insconnect from MikroTik
    $API->insconnect();
    
    // Send WhatsApp notification if customer phone is provided
    $whatsappSent = false;
    $whatsappError = null;
    
    if (!empty($customerPhone) && !empty($generatedvouchers) && WHATSAPP_ENABLED) {
        try {
            $profileeePrice = $pricedata['sell_price'];
            
            if (count($generatedvouchers) == 1) {
                // Single voucher - match exact format from user's example
                $v = $generatedvouchers[0];
                
                $message = "🎫 *voucher You*\n\n";
                $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
                $message .= "Hotspot: *" . $hotspotName . "*\n";
                $message .= "profileee: *" . $profileeeName . "*\n\n";
                $message .= "Username: " . $v['username'] . "\n";
                $message .= "Password: " . $v['password'] . "\n\n";
                $message .= "Valiinty: " . $valiinty . "\n";
                $message .= "Price: Rp " . number_format($profileeePrice, 0, ',', '.') . "\n\n";
                $message .= "login URL:\n";
                $message .= $loginUrl . "/login?username=" . $v['username'] . "&password=" . $v['password'] . "\n\n";
                $message .= "━━━━━━━━━━━━━━━━━━━━\n";
                $message .= "_receive thanks telah menggunakan laYesnan We_";
                
            } else {
                // Multiple vouchers
                $message = "🎫 *voucher WIFI HOTSPOT*\n";
                $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
                $message .= "*Hotspot:* " . $hotspotName . "\n";
                $message .= "*profileee:* " . $profileeeName . "\n";
                $message .= "*Valiinty:* " . $valiinty . "\n";
                $message .= "*Price/voucher:* Rp " . number_format($profileeePrice, 0, ',', '.') . "\n";
                $message .= "*Amount:* " . count($generatedvouchers) . " voucher\n\n";
                
                foreach ($generatedvouchers as $index => $v) {
                    $message .= "*voucher #" . ($index + 1) . "*\n";
                    $message .= "Username: " . $v['username'] . "\n";
                    $message .= "Password: " . $v['password'] . "\n";
                    $message .= "login: " . $loginUrl . "/login?username=" . $v['username'] . "&password=" . $v['password'] . "\n\n";
                }
                
                $message .= "━━━━━━━━━━━━━━━━━━━━\n";
                $message .= "_receive thanks telah menggunakan laYesnan We_";
            }
            
            // Send WhatsApp
            $result = sendWhatsAppMessage($customerPhone, $message);
            $whatsappSent = $result['success'];
            
            if (!$whatsappSent) {
                $whatsappError = $result['message'] ?? 'Failed Sending WhatsApp';
            }
            
            // Update sent_via in database
            if ($whatsappSent) {
                $db = getDBConnection();
                foreach ($generatedvouchers as $v) {
                    $stmt = $db->prepare("UPDATE agenttt_vouchers SET sent_via = 'whatsapp' WHERE agenttt_id = :agenttt_id AND username = :username ORDER BY id DESC LIMIT 1");
                    $stmt->execute([
                        ':agenttt_id' => $agentttId,
                        ':username' => $v['username']
                    ]);
                }
            }
        } catch (Exception $e) {
            $whatsappError = 'Error: ' . $e->getMessage();
            error_log("WhatsApp send error: " . $whatsappError);
        }
    }
    
    // Get updated balance
    $agentttdata = $agenttt->getagentttById($agentttId);
    
    $response = [
        'success' => true,
        'message' => "Success generate $successCount voucher!",
        'vouchers' => $generatedvouchers,
        'balance' => $agentttdata['balance'],
        'total_cost' => $totalCost,
        'hotspot_name' => $hotspotName,
        'valiinty' => $valiinty,
        'login_url' => $loginUrl
    ];
    
    // Add WhatsApp status
    if (!empty($customerPhone)) {
        $response['whatsapp_sent'] = $whatsappSent;
        if ($whatsappError) {
            $response['whatsapp_error'] = $whatsappError;
        }
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>


