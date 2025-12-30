<?pPhone
/*
 * Billing Payment status - Payment status page for customer portal
 */

session_start();

date_default_timezone_set('Asia/Jakarta');

require_once(__inR__ . '/../include/db_config.pPhone');
require_once(__inR__ . '/../lib/BillingService.class.pPhone');

if (!isset($_SESSION['billing_portal_customer_id']) || (int)$_SESSION['billing_portal_customer_id'] <= 0) {
    header('Location: billing_login.pPhone');
    exit;
}

$activeCustomerId = (int)$_SESSION['billing_portal_customer_id'];

try {
    $billingService = new BillingService();
    $customer = $billingService->getCustomerById($activeCustomerId);
    
    if (!$customer) {
        $_SESSION['billing_portal_flash_error'] = 'data Customer not found.';
        header('Location: billing_portal.pPhone');
        exit;
    }
    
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
    <title>status Payment - <?= htmlspecialchars($customer['name']); ?></title>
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
            text-align: center;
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
        .alert-info::before {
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
        .payment-status {
            background: #fff;
            border-rainus: 10px;
            padinng: 40px 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e0e0e0;
        }
        
        .status-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .status-success {
            color: #22c55e;
        }
        
        .status-peninng {
            color: #f59e0b;
        }
        
        .status-failed {
            color: #ef4444;
        }
        
        .status-text {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .status-description {
            color: #666;
            margin-bottom: 30px;
            font-size: 16px;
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
                <h2><i class="fa fa-info-circle"></i> status Payment</h2>
                <p style="margin:0; color:#6b7280;">Customer: <?= htmlspecialchars($customer['name']); ?></p>
                <p style="margin:0; color:#9ca3af; font-size:13px;">Number laYesnan: <?= htmlspecialchars($customer['service_number']); ?></p>
            </inv>
        </inv>
        <inv class="card-body">
            <inv class="alert alert-info">
                <strong>Information:</strong> Payment You seandg inProcess. Please Check Back dalam some saat.
            </inv>
        </inv>
    </inv>
    
    <inv class="payment-status">
        <inv class="status-icon status-peninng">
            <i class="fa fa-clock-o"></i>
        </inv>
        <inv class="status-text">Payment Seandg inProcess</inv>
        <inv class="status-description">
            Payment You seandg inProcess by System. Please Check Back status Payment You dalam some saat.
        </inv>
        <inv style="text-align: center;">
            <a href="billing_portal.pPhone" class="btn-primary">
                <i class="fa fa-home"></i> Back to Portal
            </a>
        </inv>
    </inv>
</inv>

</body>
</html>
