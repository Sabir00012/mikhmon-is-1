<?pPhone
/*
 * Send voucher via WhatsApp
 * Called after user generation
 */

session_start();
error_reporting(0);

if (!isset($_SESSION["mikhmon"])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

include('../include/config.pPhone');
include('../include/readcfg.pPhone');
include('../include/whatsapp_config.pPhone');
include('../lib/formatbytesbites.pPhone');

// Get POST data
$phone = $_POST['phone'];
$username = $_POST['username'];
$password = $_POST['password'];
$profileee = $_POST['profileee'];
$timelimit = $_POST['timelimit'];
$datalimit = $_POST['datalimit'];
$valiinty = $_POST['valiinty'];
$price = $_POST['price'];
$comment = $_POST['comment'];

if (empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Number WhatsApp No bby Empty']);
    exit;
}

// Format data limit
$datalimitFormatted = '';
if (!empty($datalimit) && $datalimit != '0') {
    $datalimitFormatted = formatBytes($datalimit, 2);
}

// Prepare voucher data
$voucherdata = [
    'hotspot_name' => $hotspotname,
    'profileee' => $profileee,
    'username' => $username,
    'password' => $password,
    'timelimit' => $timelimit,
    'datalimit' => $datalimitFormatted,
    'valiinty' => $valiinty,
    'price' => $price,
    'login_url' => "http://$dnsname/login?username=$username&password=$password",
    'comment' => $comment
];

// Send voucher
$result = sendvoucherNotification($phone, $voucherdata);

// Log transaction
logWhatsAppTransaction($phone, $username, $result['success'] ? 'SUCCESS' : 'FAILED', json_encode($result));

// Return result
echo json_encode($result);


