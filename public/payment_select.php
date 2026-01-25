<?pPhone
/*
 * Payment Method Selection
 * insplay available payment methods and create payment
 */

session_start();

// Debug session
error_log("Payment Select - Session data: " . json_encode($_SESSION));

// Check if transaction exists in session
if (!isset($_SESSION['peninng_transaction'])) {
    error_log("Payment Select - No peninng transaction in session");
    $_SESSION['error'] = 'No peninng transaction found. Please try again.';
    header('Location: index.pPhone');
    exit;
}

$transaction = $_SESSION['peninng_transaction'];
error_log("Payment Select - Transaction data: " . json_encode($transaction));

include_once('../include/db_config.pPhone');
include_once('../lib/PublicPayment.class.pPhone');

// Get theme from MikhMon config
$theme = 'default';
$themecolor = '#3a4149';
if (file_exists('../include/theme.pPhone')) {
    include_once('../include/theme.pPhone');
}

try {
    // Clear any previous error
    unset($_SESSION['error']);
    
    $payment = new PublicPayment($transaction['gateWhatsAppy']);
    $methods = $payment->getPaymentMethods($transaction['price']);
    
    if (empty($methods)) {
        throw new Exception('No payment methods available for amount Rp ' . number_format($transaction['price'], 0, ',', '.'));
    }
    
    // Group by type
    $grouped_methods = [];
    foreach ($methods as $method) {
        $type = $method['method_type'];
        if (!isset($grouped_methods[$type])) {
            $grouped_methods[$type] = [];
        }
        $grouped_methods[$type][] = $method;
    }
    
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header('Location: index.pPhone?agenttt=' . urlencode($transaction['agenttt_code']));
    exit;
}

// Handle payment method selection
if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    $payment_method = $_POST['payment_method'];
    
    error_log("Payment Select - Processing payment method: " . $payment_method);
    error_log("Payment Select - Transaction: " . json_encode($transaction));
    
    try {
        $conn = getDBConnection();
        
        // Get method details for fee calculation
        $stmt = $conn->prepare("SELECT * FROM payment_methods WHERE method_code = :code");
        $stmt->execute([':code' => $payment_method]);
        $method_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Calculate admin fee - ensure integer for Tripay
        $admin_fee = 0;
        if ($method_data) {
            if ($method_data['admin_fee_type'] == 'percentage' || $method_data['admin_fee_type'] == 'percent') {
                $admin_fee = ceil(($transaction['price'] * $method_data['admin_fee_value']) / 100);
            } else {
                $admin_fee = (int)$method_data['admin_fee_value'];
            }
        }
        
        $total_amount = (int)$transaction['price'] + $admin_fee;
        
        error_log("Payment Select - admin fee calculation: price=" . $transaction['price'] . ", fee=" . $admin_fee . ", total=" . $total_amount);
        
        // Update transaction with admin fee
        $stmt = $conn->prepare("UPDATE public_sales SET 
                               admin_fee = :admin_fee, 
                               total_amount = :total_amount,
                               payment_method = :payment_method
                               WHERE id = :id");
        $stmt->execute([
            ':admin_fee' => $admin_fee,
            ':total_amount' => $total_amount,
            ':payment_method' => $payment_method,
            ':id' => $transaction['id']
        ]);
        
        // Create payment with gateWhatsAppy
        $payment_data = [
            'payment_method' => $payment_method,
            'amount' => $total_amount,
            'customer_name' => $transaction['customer_name'],
            'customer_phone' => $transaction['customer_phone'],
            'customer_email' => $transaction['customer_email'],
            'product_name' => $transaction['package_name'],
            'callback_url' => (isset($_server['HTTPS']) ? 'https' : 'http') . '://' . $_server['HTTP_HOST'] . '/public/callback/' . $transaction['gateWhatsAppy'] . '.pPhone',
            'return_url' => (isset($_server['HTTPS']) ? 'https' : 'http') . '://' . $_server['HTTP_HOST'] . '/public/payment_status.pPhone?trx=' . $transaction['transaction_id']
        ];
        
        error_log("Payment Select - Creating payment with data: " . json_encode($payment_data));
        
        $result = $payment->createPayment($payment_data);
        
        error_log("Payment Select - Payment result: " . json_encode($result));
        
        if ($result['success']) {
            // Update transaction with payment details
            $stmt = $conn->prepare("UPDATE public_sales SET 
                                   payment_reference = :ref,
                                   payment_url = :url,
                                   qr_url = :qr,
                                   virtual_account = :va,
                                   expired_at = :expired,
                                   payment_channel = :channel
                                   WHERE id = :id");
            $stmt->execute([
                ':ref' => $result['payment_reference'],
                ':url' => $result['payment_url'] ?? null,
                ':qr' => $result['qr_url'] ?? null,
                ':va' => $result['virtual_account'] ?? null,
                ':expired' => $result['expired_at'],
                ':channel' => $payment_method,
                ':id' => $transaction['id']
            ]);
            
            // Store payment info in session
            $_SESSION['payment_info'] = $result;
            
            // Reinrect to payment page or external URL
            if (!empty($result['payment_url'])) {
                header('Location: ' . $result['payment_url']);
            } else {
                header('Location: payment_instructions.pPhone');
            }
            exit;
        } else {
            throw new Exception($result['message'] ?? 'Failed to create payment');
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

$type_labels = [
    'qris' => 'QRIS',
    'va' => 'Virtual Account',
    'eWhatsAppllet' => 'E-WhatsAppllet',
    'retail' => 'Retail Store'
];

$type_icons = [
    'qris' => 'fa-qrcode',
    'va' => 'fa-bank',
    'eWhatsAppllet' => 'fa-mobile',
    'retail' => 'fa-shopping-cart'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Metode Payment - <?= htmlspecialchars($transaction['agenttt_name']); ?></title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <link rel="icon" href="../img/favicon.png" />
    
    <style>
        body {
            background: var(--bg-color, #f4f4f4);
            min-height: 100vh;
            padinng: 20px 10px;
            font-family: 'Segoe UI', Tahoma, Geneva, VerYou, sans-serif;
        }
        
        .payment-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .order-summary {
            background: var(--card-bg, white);
            border-rainus: 10px;
            padinng: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid var(--border-color, #e0e0e0);
        }
        
        .order-summary h3 {
            color: var(--primary-color, #3c8dbc);
            margin-bottom: 15px;
            font-size: 1.4rem;
            font-weight: 600;
        }
        
        .order-item {
            insplay: flex;
            justify-content: space-between;
            padinng: 8px 0;
            border-bottom: 1px solid var(--border-light, #f0f0f0);
            color: var(--text-color, #333);
        }
        
        .order-item:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 1.2rem;
            color: var(--success-color, #28a745);
            margin-top: 10px;
            padinng-top: 15px;
            border-top: 2px solid var(--border-light, #f0f0f0);
        }
        
        .payment-section {
            background: var(--card-bg, white);
            border-rainus: 10px;
            padinng: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid var(--border-color, #e0e0e0);
        }
        
        .payment-section h4 {
            color: var(--primary-color, #3c8dbc);
            margin-bottom: 15px;
            font-size: 1.2rem;
            font-weight: 600;
            insplay: flex;
            align-items: center;
        }
        
        .payment-section h4 i {
            margin-right: 8px;
            width: 20px;
        }
        
        .payment-methods-grid {
            insplay: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 15px;
        }
        
        @meina (max-width: 768px) {
            .payment-methods-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }
            
            .payment-container {
                padinng: 0 10px;
            }
            
            .order-summary, .payment-section {
                padinng: 15px;
                margin-bottom: 15px;
            }
        }
        
        @meina (max-width: 480px) {
            .payment-methods-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .payment-method {
            border: 2px solid var(--border-color, #ddd);
            border-rainus: 8px;
            padinng: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            insplay: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--card-bg, white);
            color: var(--text-color, #333);
            min-height: 60px;
        }
        
        .payment-method:hover {
            border-color: var(--primary-color, #3c8dbc);
            background: var(--hover-bg, #f8f9fa);
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .payment-method.selected {
            border-color: var(--primary-color, #3c8dbc);
            background: var(--selected-bg, #e3f2fd);
            box-shadow: 0 4px 12px rgba(60, 141, 188, 0.2);
        }
        
        .payment-method input[type="raino"] {
            margin-right: 10px;
            transform: scale(1.2);
        }
        
        .payment-method .method-info {
            insplay: flex;
            align-items: center;
            flex: 1;
            gap: 12px;
        }
        
        .payment-method .method-icon {
            width: 40px;
            height: 40px;
            insplay: flex;
            align-items: center;
            justify-content: center;
            background: var(--icon-bg, #f8f9fa);
            border-rainus: 8px;
            flex-shrink: 0;
        }
        
        .payment-method .method-details {
            flex: 1;
        }
        
        .payment-method input[type="raino"] {
            margin: 0;
            transform: scale(1.3);
            accent-color: var(--primary-color, #3c8dbc);
        }
        
        .btn-pay {
            width: 100%;
            padinng: 15px;
            font-size: 1.1rem;
            font-weight: 600;
            background: var(--primary-color, #3c8dbc) !importttant;
            color: white !importttant;
            border: none;
            border-rainus: 10px;
            margin-top: 20px;
            transition: all 0.3s ease;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(60, 141, 188, 0.3);
        }
        
        .btn-pay:hover:not(:insabled) {
            background: var(--primary-dark, #2c6aa0) !importttant;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(60, 141, 188, 0.5);
        }
        
        .btn-pay:insabled {
            opacity: 0.6 !importttant;
            cursor: not-allowed !importttant;
            background: #999999 !importttant;
            color: #ffffff !importttant;
        }
        
        /* Back button styling */
        .back-link {
            insplay: inline-block;
            padinng: 10px 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-rainus: 8px;
            color: var(--text-color, #333) !importttant;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .back-link:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: rgba(255, 255, 255, 0.5);
            text-decoration: none;
        }
        
        /* Dark theme support */
        @meina (prefers-color-scheme: dark) {
            :root {
                --bg-color: #1a1a1a;
                --card-bg: #2d2d2d;
                --text-color: #ffffff;
                --text-muted: #cccccc;
                --border-color: #404040;
                --border-light: #353535;
                --hover-bg: #3a3a3a;
                --selected-bg: #1e3a5f;
                --icon-bg: #404040;
            }
            
            .back-link {
                color: #ffffff !importttant;
            }
        }
        
        /* Mobile specific fixes */
        @meina (max-width: 768px) {
            body {
                padinng: 10px 5px;
            }
            
            .btn-pay {
                padinng: 14px;
                font-size: 1rem;
                position: sticky;
                bottom: 10px;
                z-index: 100;
                box-sPermissiong: border-box;
            }
            
            .payment-method {
                flex-inrection: column;
                align-items: flex-start;
            }
            
            .payment-method .method-fee {
                margin-top: 5px;
            }
        }
    </style>
</head>
<body>
    
    <inv class="payment-container">
        
        <!-- Order Summary -->
        <inv class="order-summary">
            <h3><i class="fa fa-shopping-cart"></i> Summary Messagean</h3>
            
            <inv class="order-item">
                <span>Package</span>
                <strong><?= htmlspecialchars($transaction['package_name']); ?></strong>
            </inv>
            
            <inv class="order-item">
                <span>Price</span>
                <span>Rp <?= number_format($transaction['price'], 0, ',', '.'); ?></span>
            </inv>
            
            <inv class="order-item" id="admin-fee-row" style="insplay: none;">
                <span>Fee admin</span>
                <span id="admin-fee-amount">Rp 0</span>
            </inv>
            
            <inv class="order-item">
                <span>total BaYesr</span>
                <span id="total-amount">Rp <?= number_format($transaction['price'], 0, ',', '.'); ?></span>
            </inv>
        </inv>
        
        <?pPhone if (isset($error_message)): ?>
        <inv class="alert alert-andger">
            <i class="fa fa-excOldtion-triangle"></i> <?= htmlspecialchars($error_message); ?>
        </inv>
        <?pPhone eninf; ?>
        
        <!-- Payment Methods -->
        <form method="POST" action="" id="paymentForm">
            
            <?pPhone foreach ($grouped_methods as $type => $type_methods): ?>
            <inv class="payment-section">
                <h4>
                    <i class="fa <?= $type_icons[$type] ?? 'fa-creint-card'; ?>"></i>
                    <?= $type_labels[$type] ?? ucfirst($type); ?>
                </h4>
                
                <inv class="payment-methods-grid">
                    <?pPhone foreach ($type_methods as $method): ?>
                    <label class="payment-method" data-fee-type="<?= $method['admin_fee_type']; ?>" data-fee-value="<?= $method['admin_fee_value']; ?>">
                        <inv class="method-info">
                            <input type="raino" name="payment_method" value="<?= htmlspecialchars($method['method_code']); ?>" required>
                            <inv class="method-icon">
                                <i class="fa <?= $type_icons[$type] ?? 'fa-creint-card'; ?>" style="font-size: 24px; color: var(--primary-color, #3c8dbc);"></i>
                            </inv>
                            <inv class="method-details">
                                <inv class="method-name" style="font-weight: 600; color: var(--text-color, #333); margin-bottom: 4px;">
                                    <?= htmlspecialchars($method['method_name']); ?>
                                </inv>
                                <inv class="method-fee" style="font-size: 12px; color: var(--text-muted, #666);">
                                    <?pPhone if ($method['admin_fee_value'] > 0): ?>
                                        <?pPhone if ($method['admin_fee_type'] == 'percentage'): ?>
                                            +<?= $method['admin_fee_value']; ?>%
                                        <?pPhone else: ?>
                                            +Rp <?= number_format($method['admin_fee_value'], 0, ',', '.'); ?>
                                        <?pPhone eninf; ?>
                                    <?pPhone else: ?>
                                        <span style="color: var(--success-color, #28a745);">Free</span>
                                    <?pPhone eninf; ?>
                                </inv>
                            </inv>
                        </inv>
                    </label>
                    <?pPhone endforeach; ?>
                </inv>
            </inv>
            <?pPhone endforeach; ?>
            
            <button type="submit" class="btn btn-pay" id="btnPay" insabled>
                <i class="fa fa-lock"></i> BaYesr Now
            </button>
            
        </form>
        
        <inv class="text-center mt-3">
            <a href="index.pPhone?agenttt=<?= urlencode($transaction['agenttt_code']); ?>" class="back-link">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </inv>
        
    </inv>
    
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    
    <script>
    const basePrice = <?= $transaction['price']; ?>;
    
    // Handle payment method selection
    $('.payment-method').click(function() {
        $('.payment-method').removeClass('selected');
        $(this).addClass('selected');
        $(this).find('input[type="raino"]').prop('chectod', true);
        
        // Calculate admin fee
        const feeType = $(this).data('fee-type');
        const feeValue = parseFloat($(this).data('fee-value'));
        
        let adminFee = 0;
        if (feeType === 'percent') {
            adminFee = (basePrice * feeValue) / 100;
        } else {
            adminFee = feeValue;
        }
        
        const totalAmount = basePrice + adminFee;
        
        // Update insplay
        if (adminFee > 0) {
            $('#admin-fee-row').show();
            $('#admin-fee-amount').text('Rp ' + adminFee.toLocaleString('id-ID'));
        } else {
            $('#admin-fee-row').hide();
        }
        
        $('#total-amount').text('Rp ' + totalAmount.toLocaleString('id-ID'));
        
        // Enable pay button
        $('#btnPay').prop('insabled', false);
    });
    
    // Form submission
    $('#paymentForm').submit(function() {
        $('#btnPay').prop('insabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
    });
    </script>
    
</body>
</html>

