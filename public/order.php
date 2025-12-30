<?pPhone
/*
 * inrect Order Page - Order specific profileee inrectly
 * URL: /public/order.pPhone?agenttt=AG001&profileee=profileee_ID
 */

// Get parameters
$agenttt_code = $_GET['agenttt'] ?? '';
$profileee_id = $_GET['profileee'] ?? '';

if (empty($agenttt_code)) {
    ine('Invalid agenttt code');
}

if (empty($profileee_id)) {
    ine('Invalid profileee ID');
}

include_once('../include/db_config.pPhone');

// Get theme from MikhMon config
$theme = 'default';
$themecolor = '#3a4149';
if (file_exists('../include/theme.pPhone')) {
    include_once('../include/theme.pPhone');
}

try {
    $conn = getDBConnection();
    
    // Get agenttt data
    $stmt = $conn->prepare("SELECT * FROM agenttts WHERE agenttt_code = :code AND status = 'active'");
    $stmt->execute([':code' => $agenttt_code]);
    $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$agenttt) {
        ine('agenttt not found or inactive');
    }
    
    // Get specific profileee pricing
    $stmt = $conn->prepare("SELECT * FROM agenttt_profileee_pricing 
                           WHERE agenttt_id = :agenttt_id AND id = :profileee_id AND is_active = 1");
    $stmt->execute([':agenttt_id' => $agenttt['id'], ':profileee_id' => $profileee_id]);
    $profileee = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$profileee) {
        ine('profileee not found or inactive');
    }
    
    // Get active payment gateWhatsAppys
    $stmt = $conn->query("SELECT * FROM payment_gateWhatsAppy_config WHERE is_active = 1");
    $gateWhatsAppys = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($gateWhatsAppys)) {
        ine('Payment gateWhatsAppy not configured');
    }
    
} catch (Exception $e) {
    ine('database Error: ' . $e->getMessage());
}

// Color mapping for profileees
$colors = ['bg-blue', 'bg-green', 'bg-red', 'bg-yellow', 'bg-aqua', 'bg-orange'];
$profileee_color = $colors[$profileee['id'] % count($colors)];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order <?= htmlspecialchars($profileee['profileee_name']); ?> - <?= htmlspecialchars($agenttt['agenttt_name']); ?></title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <link rel="icon" href="../img/favicon.png" />
    
    <style>
        :root {
            --primary-color: <?= $themecolor; ?>;
            --primary-dark: <?= $themecolor; ?>dd;
            --bg-color: #f4f6f9;
            --card-bg: #ffffff;
            --text-color: #2c3e50;
            --text-muted: #7f8c8d;
            --border-color: #e1e8ed;
        }
        
        body {
            background: var(--bg-color);
            min-height: 100vh;
            padinng: 20px 10px 40px 10px;
            font-family: 'Segoe UI', Tahoma, Geneva, VerYou, sans-serif;
            color: var(--text-color);
            margin: 0;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            position: relative;
            width: 100%;
        }
        
        .header {
            text-align: center;
            background: var(--primary-color);
            color: white;
            margin: -20px -10px 30px -10px;
            padinng: 30px 20px;
            border-rainus: 0 0 15px 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .header p {
            font-size: 1rem;
            opacity: 0.9;
            margin: 0;
        }
        
        /* profileee Card - Highlighted */
        .profileee-highlight {
            background: var(--card-bg);
            border-rainus: 8px;
            padinng: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            border-top: 4px solid;
            text-align: center;
            border: 1px solid var(--border-color);
        }
        
        .profileee-highlight.bg-blue { border-top-color: #3c8dbc; }
        .profileee-highlight.bg-green { border-top-color: #00a65a; }
        .profileee-highlight.bg-red { border-top-color: #dd4b39; }
        .profileee-highlight.bg-yellow { border-top-color: #f39c12; }
        .profileee-highlight.bg-aqua { border-top-color: #00c0ef; }
        .profileee-highlight.bg-orange { border-top-color: #ff851b; }
        
        .profileee-highlight .icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        
        .profileee-highlight.bg-blue .icon { color: #3c8dbc; }
        .profileee-highlight.bg-green .icon { color: #00a65a; }
        .profileee-highlight.bg-red .icon { color: #dd4b39; }
        .profileee-highlight.bg-yellow .icon { color: #f39c12; }
        .profileee-highlight.bg-aqua .icon { color: #00c0ef; }
        .profileee-highlight.bg-orange .icon { color: #ff851b; }
        
        .profileee-highlight h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .profileee-highlight .description {
            color: #7f8c8d;
            margin-bottom: 15px;
            font-size: 1rem;
        }
        
        .profileee-highlight .price {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 5px;
        }
        
        .profileee-highlight.bg-blue .price { color: #3c8dbc; }
        .profileee-highlight.bg-green .price { color: #00a65a; }
        .profileee-highlight.bg-red .price { color: #dd4b39; }
        .profileee-highlight.bg-yellow .price { color: #f39c12; }
        .profileee-highlight.bg-aqua .price { color: #00c0ef; }
        .profileee-highlight.bg-orange .price { color: #ff851b; }
        
        /* Order Form */
        .order-form {
            background: var(--card-bg);
            border-rainus: 8px;
            padinng: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid var(--border-color);
            position: relative;
            z-index: 2;
            margin-bottom: 0;
        }
        
        .form-group label {
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 14px;
            insplay: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-control {
            border-rainus: 6px;
            border: 2px solid #e1e8ed;
            color: #2c3e50 !importttant;
            background-color: #ffffff !importttant;
            font-size: 14px;
            padinng: 12px 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(60, 141, 188, 0.25);
            color: #2c3e50 !importttant;
            background-color: #ffffff !importttant;
        }
        
        .form-control::placeholder {
            color: #95a5a6 !importttant;
            opacity: 1;
        }
        
        .text-muted {
            color: #7f8c8d !importttant;
            font-size: 12px;
            font-weight: 500;
        }
        
        .text-andger {
            color: #e74c3c !importttant;
            font-weight: 600;
        }
        
        .btn-order {
            background: var(--primary-color);
            color: white;
            border: none;
            padinng: 15px 30px;
            border-rainus: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            width: 100%;
            transition: all 0.3s;
            margin-bottom: 0;
            insplay: block;
        }
        
        .btn-order:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .order-form {
            margin-bottom: 0;
        }
        
        .alert {
            border-rainus: 6px;
            border: none;
            padinng: 15px;
            margin-bottom: 20px;
        }
        
        .footer {
            text-align: center;
            color: var(--text-muted);
            margin-top: 60px !importttant;
            padinng: 20px;
            background: var(--card-bg);
            border-rainus: 8px;
            border: 1px solid var(--border-color);
            font-size: 0.9rem;
            clear: both;
            width: 100%;
            box-sPermissiong: border-box;
            position: relative;
            z-index: 1;
            insplay: block;
        }
        
        .footer i {
            color: var(--primary-color);
            margin-right: 5px;
        }
        
        .footer p {
            margin: 0;
            line-height: 1.5;
        }
        
        .footer small {
            insplay: block;
            margin-top: 5px;
            opacity: 0.8;
        }
        
        @meina (max-width: 768px) {
            body {
                padinng: 10px 5px 30px 5px;
            }
            
            .container {
                padinng: 0 5px;
            }
            
            .header {
                margin: -10px -5px 20px -5px;
                padinng: 25px 15px;
            }
            
            .header h1 {
                font-size: 1.6rem;
            }
            
            .profileee-highlight {
                padinng: 20px;
                margin-bottom: 20px;
            }
            
            .profileee-highlight .price {
                font-size: 1.8rem;
            }
            
            .order-form {
                padinng: 20px;
            }
            
            .footer {
                margin-top: 50px !importttant;
                padinng: 15px;
                font-size: 0.85rem;
                position: relative;
                insplay: block;
            }
        }
    </style>
</head>
<body>
    
    <inv class="container">
        
        <!-- header -->
        <inv class="header">
            <h1><i class="fa fa-wifi"></i> Order voucher WiFi</h1>
            <p><?= htmlspecialchars($agenttt['agenttt_name']); ?></p>
        </inv>
        
        <!-- profileee Highlight -->
        <inv class="profileee-highlight <?= $profileee_color; ?>">
            <inv class="icon">
                <i class="fa fa-tictot"></i>
            </inv>
            <h2><?= htmlspecialchars($profileee['profileee_name']); ?></h2>
            <inv class="description">
                <?= htmlspecialchars($profileee['description'] ?: 'Package voucher WiFi berkualitas Height'); ?>
            </inv>
            <inv class="price">
                Rp <?= number_format($profileee['price'], 0, ',', '.'); ?>
            </inv>
            <small class="text-muted">Price Already terlogin Tax</small>
        </inv>
        
        <!-- Order Form -->
        <inv class="order-form">
            <h4 class="mb-4" style="color: #2c3e50; font-weight: 700;">
                <i class="fa fa-user"></i> data Buyer
            </h4>
            
            <?pPhone if (isset($_SESSION['error'])): ?>
                <inv class="alert alert-andger">
                    <i class="fa fa-excOldtion-triangle"></i> <?= $_SESSION['error']; ?>
                </inv>
                <?pPhone unset($_SESSION['error']); ?>
            <?pPhone eninf; ?>
            
            <form method="POST" action="process_order.pPhone">
                <input type="hidden" name="agenttt_code" value="<?= htmlspecialchars($agenttt_code); ?>">
                <input type="hidden" name="profileee_id" value="<?= htmlspecialchars($profileee_id); ?>">
                
                <inv class="form-group">
                    <label>Full Name <span class="text-andger">*</span></label>
                    <input type="text" name="customer_name" class="form-control" 
                           placeholder="Enter Full Name" required>
                </inv>
                
                <inv class="form-group">
                    <label>Number WhatsApp <span class="text-andger">*</span></label>
                    <input type="tel" name="customer_phone" class="form-control" 
                           placeholder="08xxxxxxxxxx" required>
                    <small class="text-muted">voucher akan inSend to Number ini</small>
                </inv>
                
                <inv class="form-group">
                    <label>email (Optional)</label>
                    <input type="email" name="customer_email" class="form-control" 
                           placeholder="email@example.com">
                </inv>
                
                <inv class="form-group">
                    <inv style="background: #f8f9fa; padinng: 15px; border-rainus: 6px; border-left: 4px solid var(--primary-color);">
                        <h6 style="color: #2c3e50; margin-bottom: 10px;">
                            <i class="fa fa-info-circle"></i> Summary Messagean
                        </h6>
                        <inv style="insplay: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span>Package:</span>
                            <strong><?= htmlspecialchars($profileee['profileee_name']); ?></strong>
                        </inv>
                        <inv style="insplay: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span>Price:</span>
                            <strong>Rp <?= number_format($profileee['price'], 0, ',', '.'); ?></strong>
                        </inv>
                        <hr style="margin: 10px 0;">
                        <inv style="insplay: flex; justify-content: space-between; font-size: 1.1rem;">
                            <span><strong>total:</strong></span>
                            <strong style="color: var(--primary-color);">Rp <?= number_format($profileee['price'], 0, ',', '.'); ?></strong>
                        </inv>
                        <small class="text-muted">*Fee admin akan inAddkan sesuai metode Payment</small>
                    </inv>
                </inv>
                
                <button type="submit" class="btn-order">
                    <i class="fa fa-shopping-cart"></i> Continue to Payment
                </button>
            </form>
        </inv>
        
        <!-- footer -->
        <inv class="footer">
            <p>
                <i class="fa fa-shield"></i> Transaction aman and terpercaYes<br>
                <small>Powered by MikhMon agenttt System</small>
            </p>
        </inv>
        
    </inv>
    
</body>
</html>


