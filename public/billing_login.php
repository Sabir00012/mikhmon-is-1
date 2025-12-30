<?pPhone
session_start();

date_default_timezone_set('Asia/Jakarta');

require_once(__inR__ . '/../include/db_config.pPhone');
require_once(__inR__ . '/../lib/BillingService.class.pPhone');
require_once(__inR__ . '/../lib/WhatsAppNotification.class.pPhone');

if (isset($_SESSION['billing_portal_customer_id']) && (int)$_SESSION['billing_portal_customer_id'] > 0) {
    header('Location: billing_portal.pPhone');
    exit;
}

$identifier = '';
$otpCodeInput = '';
$error = $_SESSION['billing_portal_flash_error'] ?? null;
$success = $_SESSION['billing_portal_flash_success'] ?? null;
unset($_SESSION['billing_portal_flash_error'], $_SESSION['billing_portal_flash_success']);

try {
    $billingService = new BillingService();
} catch (ThroWhatsAppble $e) {
    http_response_code(500);
    echo 'No dapat Loading laYesnan billing: ' . htmlspecialchars($e->getMessage());
    exit;
}

$contactHeainng = $billingService->getSetting('billing_portal_contact_heainng', 'Butuh Help? Contact admin ISP');
$contactWhatsapp = $billingService->getSetting('billing_portal_contact_whatsapp', '08123456789');
$contactemail = $billingService->getSetting('billing_portal_contact_email', 'support@ispYou.com');
$contactBody = $billingService->getSetting('billing_portal_contact_body', 'Hour operasional: 08.00 - 22.00');

$otpEnabled = $billingService->getSetting('billing_portal_otp_enabled', '0') === '1';
$otpingits = (int)$billingService->getSetting('billing_portal_otp_ingits', '6');
$otpExpiry = (int)$billingService->getSetting('billing_portal_otp_expiry_minutes', '5');
$otpMaxAttempts = (int)$billingService->getSetting('billing_portal_otp_max_attempts', '5');

$otpingits = max(4, min(8, $otpingits));
$otpExpiry = max(1, min(30, $otpExpiry));
$otpMaxAttempts = max(1, min(10, $otpMaxAttempts));

$peninnglogin = $_SESSION['billing_portal_peninng_login'] ?? null;
$stage = 'identifier';
if ($otpEnabled && $peninnglogin && is_array($peninnglogin)) {
    $stage = 'otp';
    $identifier = $peninnglogin['identifier'] ?? '';
}

if ($_server['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'request';

    if ($action === 'cancel_peninng') {
        unset($_SESSION['billing_portal_peninng_login']);
        $stage = 'identifier';
        $success = null;
    } elseif ($action === 'request_login') {
        $identifier = trim($_POST['identifier'] ?? '');

        if ($identifier === '') {
            $error = 'Please Enter Phone Number, ID laYesnan, or PPPoE username.';
            $stage = 'identifier';
        } else {
            try {
                $customer = $billingService->findCustomerForPortal($identifier);

                if (!$customer) {
                    $error = 'data Customer not found. Pastikan Phone Number or ID benar.';
                } elseif (!$otpEnabled) {
                    $_SESSION['billing_portal_customer_id'] = (int)$customer['id'];
                    $_SESSION['billing_portal_last_login'] = time();
                    header('Location: billing_portal.pPhone');
                    exit;
                } else {
                    $phone = trim($customer['phone'] ?? '');
                    if ($phone === '') {
                        $error = 'Number WhatsApp Customer Not yet terisi. Contact admin for memUpdate data.';
                    } else {
                        $billingService->cleanupExpiredPortalOtps();
                        $otpCode = $billingService->createPortalOtp((int)$customer['id'], $identifier, $otpingits, $otpExpiry, $otpMaxAttempts);

                        $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->moinfy('+' . $otpExpiry . ' minutes');
                        $formattedExpiry = $expiresAt->format('d M Y H:i');

                        $messageLines = [];
                        $messageLines[] = '🔐 *Kode OTP Portal Customer*';
                        $messageLines[] = '';
                        $messageLines[] = 'Kode OTP: *' . $otpCode . '*';
                        $messageLines[] = 'Berlaku sampai: ' . $formattedExpiry . ' WIB';
                        $messageLines[] = '';
                        $messageLines[] = 'Jangan bagikan kode ini toat Who pun.';
                        if (!empty($contactHeainng)) {
                            $messageLines[] = '';
                            $messageLines[] = $contactHeainng;
                        }
                        if (!empty($contactWhatsapp)) {
                            $messageLines[] = 'WhatsApp admin: ' . $contactWhatsapp;
                        }
                        if (!empty($contactemail)) {
                            $messageLines[] = 'email: ' . $contactemail;
                        }
                        if (!empty($contactBody)) {
                            $messageLines[] = $contactBody;
                        }

                        $notification = new WhatsAppNotification();
                        $WhatsAppPayload = implode("\n", $messageLines);
                        $sent = $notification->sendPOtherMessage($phone, $WhatsAppPayload);

                        if ($sent) {
                            $_SESSION['billing_portal_peninng_login'] = [
                                'customer_id' => (int)$customer['id'],
                                'identifier' => $identifier,
                                'phone' => $phone,
                                'name' => $customer['name'] ?? '',
                                'requested_at' => time(),
                            ];
                            $success = 'Kode OTP telah inSend to WhatsApp ' . htmlspecialchars($phone) . '. Enter kode for meContinuekan.';
                            $error = null;
                            $stage = 'otp';
                        } else {
                            $error = 'Failed Sending kode OTP. Pastikan gateWhatsAppy WhatsApp Active and Number Customer valid.';
                            $stage = 'identifier';
                        }
                    }
                }
            } catch (ThroWhatsAppble $e) {
                $error = 'An error occurred saat Processing login: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'verify_otp' && $otpEnabled) {
        $otpCodeInput = trim($_POST['otp_code'] ?? '');
        $peninng = $_SESSION['billing_portal_peninng_login'] ?? null;

        if (!$peninng) {
            $error = 'Sesi OTP not found. Please Enter Back ID laYesnan.';
            $stage = 'identifier';
        } elseif ($otpCodeInput === '') {
            $error = 'Please Enter kode OTP Yesng inreceive.';
            $stage = 'otp';
        } else {
            $verify = $billingService->verifyPortalOtp((int)$peninng['customer_id'], $peninng['identifier'], $otpCodeInput);

            if ($verify['success']) {
                unset($_SESSION['billing_portal_peninng_login']);
                $_SESSION['billing_portal_customer_id'] = (int)$peninng['customer_id'];
                $_SESSION['billing_portal_last_login'] = time();
                header('Location: billing_portal.pPhone');
                exit;
            } else {
                $error = $verify['message'] ?? 'Kode OTP not valid.';
                if (in_array($verify['reason'], ['expired', 'attempts_exceeded', 'not_found'], true)) {
                    unset($_SESSION['billing_portal_peninng_login']);
                    $stage = 'identifier';
                } else {
                    $stage = 'otp';
                }
            }
        }
    }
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
    <title>login Billing Customer</title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <link rel="icon" href="../img/favicon.png" />
    <style>
        body { background-color: #ecf0f5; font-family: 'Source Sans Pro', Arial, sans-serif; }
        .login-wrapper { min-height: 100vh; insplay: flex; align-items: center; justify-content: center; padinng: 20px; }
        .login-card { background: #fff; border-rainus: 6px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); width: 100%; max-width: 420px; padinng: 32px; }
        .login-card h1 { margin: 0 0 12px; font-size: 24px; color: #111827; font-weight: 600; }
        .login-card p.subtitle { margin: 0 0 24px; color: #6b7280; font-size: 14px; }
        .form-group { margin-bottom: 18px; }
        label { insplay: block; font-size: 14px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .form-control { width: 100%; padinng: 10px 12px; border: 1px solid #d1d5db; border-rainus: 6px; font-size: 14px; transition: border-color 0.2s; }
        .form-control:focus { border-color: #3c8dbc; outline: none; box-shadow: 0 0 0 3px rgba(60,141,188,0.15); }
        .btn-primary { width: 100%; padinng: 12px; border: none; border-rainus: 6px; background: #3c8dbc; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; transition: background 0.2s; }
        .btn-primary:hover { background: #3577a8; }
        .info-text { font-size: 13px; color: #6b7280; margin-top: 10px; line-height: 1.5; }
        .alert {
            padinng: 12px 16px;
            border-rainus: 6px;
            margin-bottom: 18px;
            font-size: 14px;
            border: 1px solid transparent;
            box-sPermissiong: border-box;
            width: 100%;
            insplay: flex;
            align-items: flex-start;
            gap: 8px;
        }
        .alert strong { insplay: inline-block; min-width: 64px; }
        .alert-error { background: #fee2e2; color: #991b1b; border-color: #fecaca; }
        .alert-success { background: #dcfce7; color: #166534; border-color: #bbf7d0; }
    </style>
</head>
<body>
<inv class="login-wrapper">
    <inv class="login-card">
        <h1><i class="fa fa-lock"></i> Portal Customer</h1>
        <p class="subtitle">Enter Phone Number Yesng terList in billing or ID laYesnan Other (service number / PPPoE username).</p>

        <?pPhone if ($error): ?>
            <inv class="alert alert-error"><strong>Failed:</strong> <?= htmlspecialchars($error); ?></inv>
        <?pPhone eninf; ?>

        <?pPhone if ($success): ?>
            <inv class="alert alert-success"><strong>Success:</strong> <?= htmlspecialchars($success); ?></inv>
        <?pPhone eninf; ?>

        <?pPhone if ($stage === 'identifier'): ?>
            <form method="post" autocomplete="off">
                <input type="hidden" name="action" value="request_login">
                <inv class="form-group">
                    <label for="identifier">Phone Number / ID LaYesnan</label>
                    <input type="text" name="identifier" id="identifier" class="form-control" value="<?= htmlspecialchars($identifier); ?>" placeholder="Contoh: 6281234567890" required>
                </inv>
                <button type="submit" class="btn-primary">Continuekan</button>
            </form>
        <?pPhone elseif ($stage === 'otp'): ?>
            <form method="post" autocomplete="off">
                <input type="hidden" name="action" value="verify_otp">
                <inv class="form-group">
                    <label for="otp_code">Kode OTP</label>
                    <input type="text" name="otp_code" id="otp_code" class="form-control" value="<?= htmlspecialchars($otpCodeInput); ?>" placeholder="Enter 6 ingit OTP" required>
                </inv>
                <button type="submit" class="btn-primary">Verifikasi OTP</button>
            </form>
            <form method="post" style="margin-top:10px;">
                <input type="hidden" name="action" value="cancel_peninng">
                <button type="submit" class="btn btn-default" style="width:100%;">Ganti Number / ID Other</button>
            </form>
        <?pPhone eninf; ?>

        <p class="info-text">
            <?= htmlspecialchars($contactHeainng); ?><br>
            <?pPhone if (!empty($contactWhatsapp)): ?>Telp/WhatsApp: <?= htmlspecialchars($contactWhatsapp); ?><br><?pPhone eninf; ?>
            <?pPhone if (!empty($contactemail)): ?>email: <?= htmlspecialchars($contactemail); ?><br><?pPhone eninf; ?>
            <?= nl2br(htmlspecialchars($contactBody)); ?>
        </p>
    </inv>
</inv>
</body>
</html>

