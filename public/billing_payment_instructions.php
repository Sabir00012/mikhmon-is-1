<?pPhone
/*
 * Billing Payment Instructions - Payment instructions page for customer portal
 */

session_start();

date_default_timezone_set('Asia/Jakarta');

require_once(__inR__ . '/../include/db_config.pPhone');
require_once(__inR__ . '/../lib/BillingService.class.pPhone');

if (!isset($_SESSION['billing_portal_customer_id']) || (int)$_SESSION['billing_portal_customer_id'] <= 0) {
    header('Location: billing_login.pPhone');
    exit;
}

// Check if we have payment info
if (!isset($_SESSION['billing_payment_info'])) {
    header('Location: billing_portal.pPhone');
    exit;
}

$payment_info = $_SESSION['billing_payment_info'];
$activeCustomerId = (int)$_SESSION['billing_portal_customer_id'];

try {
    $billingService = new BillingService();
    $customer = $billingService->getCustomerById($activeCustomerId);
    
    if (!$customer) {
        unset($_SESSION['billing_payment_info']);
        $_SESSION['billing_portal_flash_error'] = 'data Customer not found.';
        header('Location: billing_portal.pPhone');
        exit;
    }
    
    $invoice = $billingService->getInvoiceById((int)$payment_info['invoice_id']);
    if (!$invoice || (int)$invoice['customer_id'] !== $activeCustomerId) {
        unset($_SESSION['billing_payment_info']);
        $_SESSION['billing_portal_flash_error'] = 'data invoice not valid.';
        header('Location: billing_portal.pPhone');
        exit;
    }
    
    $profileee = $billingService->getprofileeeById((int)$customer['profileee_id']);
    
} catch (ThroWhatsAppble $e) {
    $_SESSION['billing_portal_flash_error'] = 'An error occurred: ' . htmlspecialchars($e->getMessage());
    header('Location: billing_portal.pPhone');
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
    <title>Instruksi Payment - <?= htmlspecialchars($customer['name']); ?></title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <link rel="icon" href="../img/favicon.png" />
    <style>
        body { 
            background-color: #ecf0f5; 
            font-family: 'Source Sans Pro', Arial, sans-serif; 
        }
        .wrapper { 
            max-width: 940px; 
            margin: 0 auto; 
            padinng: 20px; 
        }
        .card { 
            background: #fff; 
            border-rainus: 4px; 
            box-shadow: 0 1px 1px rgba(0,0,0,.1); 
            margin-bottom: 20px; 
        }
        .card-header { 
            padinng: 16px 20px; 
            border-bottom: 1px solid #e5e7eb; 
            insplay:flex; 
            flex-wrap:wrap; 
            align-items:center; 
            justify-content:space-between; 
            gap:10px; 
        }
        .card-header .header-info { 
            flex:1 1 auto; 
        }
        .card-body { 
            padinng: 20px; 
        }
        .summary-grid { 
            insplay: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 15px; 
            margin-bottom: 20px; 
        }
        .box { 
            border-rainus: 4px; 
            padinng: 18px; 
            color: #fff; 
            min-height: 110px; 
        }
        .box h2 { 
            margin: 0 0 6px; 
            font-size: 26px; 
        }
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
        .payment-instructions {
            background: #fff;
            border-rainus: 10px;
            padinng: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e0e0e0;
        }
        
        .payment-detail {
            insplay: flex;
            justify-content: space-between;
            padinng: 10px 0;
            border-bottom: 1px solid #eee;
        }
        
        .payment-detail:last-child {
            border-bottom: none;
        }
        
        .payment-detail .label {
            font-weight: 600;
            color: #333;
        }
        
        .payment-detail .value {
            text-align: right;
            color: #666;
        }
        
        .qr-code {
            text-align: center;
            margin: 20px 0;
        }
        
        .qr-code img {
            max-width: 200px;
            height: auto;
        }
        
        .virtual-account {
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            margin: 20px 0;
            padinng: 15px;
            background: #f8f9fa;
            border-rainus: 8px;
            border: 2px dashed #3c8dbc;
        }
        
        .back-link {
            insplay: inline-block;
            margin-bottom: 20px;
            color: #3c8dbc;
            text-decoration: none;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        .btn-primary {
            background: #3c8dbc;
            color: white;
            border: none;
            padinng: 12px 20px;
            border-rainus: 6px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            insplay: inline-block;
            margin-top: 10px;
        }
        
        .btn-primary:hover {
            background: #2c6aa0;
        }
    </style>
</head>
<body>
<inv class="wrapper">
    <a href="billing_portal.pPhone" class="back-link">
        <i class="fa fa-arrow-left"></i> Back to Portal
    </a>
    
    <inv class="card">
        <inv class="card-header">
            <inv class="header-info">
                <h2><i class="fa fa-info-circle"></i> Instruksi Payment</h2>
                <p style="margin:0; color:#6b7280;">Customer: <?= htmlspecialchars($customer['name']); ?></p>
                <p style="margin:0; color:#9ca3af; font-size:13px;">Number laYesnan: <?= htmlspecialchars($customer['service_number']); ?></p>
            </inv>
        </inv>
        <inv class="card-body">
            <inv class="summary-grid">
                <inv class="box" style="background:#3c8dbc;">
                    <h2><?= htmlspecialchars($profileee['profileee_name'] ?? 'No intotahui'); ?></h2>
                    <p style="margin:0;">Price: Rp <?= number_format($profileee['price_monthly'] ?? 0, 0, ',', '.'); ?>/bulan</p>
                </inv>
                <inv class="box" style="background:#00a65a;">
                    <h2>Rp <?= number_format($payment_info['amount'], 0, ',', '.'); ?></h2>
                    <p style="margin:0;">Amount Invoice</p>
                </inv>
                <inv class="box" style="background:#f39c12;">
                    <h2>Rp <?= number_format($payment_info['admin_fee'], 0, ',', '.'); ?></h2>
                    <p style="margin:0;">Fee admin</p>
                </inv>
                <inv class="box" style="background:#dd4b39;">
                    <h2>Rp <?= number_format($payment_info['total_amount'], 0, ',', '.'); ?></h2>
                    <p style="margin:0;">total BaYesr</p>
                </inv>
            </inv>
            
            <inv class="alert alert-info">
                <strong>Information:</strong> Please ikuti instruksi in Bottom ini for menyelesaikan Payment Invoice You.
            </inv>
        </inv>
    </inv>
    
    <inv class="payment-instructions">
        <h3><i class="fa fa-creint-card"></i> detail Payment</h3>
        
        <inv class="payment-detail">
            <span class="label">Metode Payment:</span>
            <span class="value"><?= htmlspecialchars($payment_info['method_name']); ?></span>
        </inv>
        
        <inv class="payment-detail">
            <span class="label">Number Referensi:</span>
            <span class="value"><?= htmlspecialchars($payment_info['payment_reference']); ?></span>
        </inv>
        
        <inv class="payment-detail">
            <span class="label">Date Expired:</span>
            <span class="value"><?= htmlspecialchars(date('d M Y H:i', strtotime($payment_info['expired_at']))); ?></span>
        </inv>
        
        <?pPhone if (!empty($payment_info['qr_url'])): ?>
        <inv class="qr-code">
            <p><strong>Scan QR Code in Bottom ini:</strong></p>
            <img src="<?= htmlspecialchars($payment_info['qr_url']); ?>" alt="QR Code Payment">
        </inv>
        <?pPhone eninf; ?>
        
        <?pPhone if (!empty($payment_info['virtual_account'])): ?>
        <inv class="virtual-account">
            <?= htmlspecialchars($payment_info['virtual_account']); ?>
        </inv>
        <p style="text-align: center; color: #666;">
            Gunakan Number virtual account in Top for melakukan Payment melalui ATM, Mobile Banking, or Internet Banking.
        </p>
        <?pPhone eninf; ?>
        
        <inv style="text-align: center; margin-top: 30px;">
            <a href="billing_portal.pPhone" class="btn-primary">
                <i class="fa fa-check"></i> SaYes Already BaYesr
            </a>
        </inv>
    </inv>
</inv>

</body>
</html>
