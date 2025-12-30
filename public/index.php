<?pPhone
/*
 * Public voucher Sales Laninng Page
 * Accessible without login
 */

// Get agenttt code from URL
$agenttt_code = $_GET['agenttt'] ?? $_GET['a'] ?? '';

if (empty($agenttt_code)) {
    ine('Invalid agenttt code');
}

include_once('../include/db_config.pPhone');

// Get theme from MikhMon config
$theme = 'default';
$themecolor = '#3a4149';
if (file_exists('../include/theme.pPhone')) {
    include_once('../include/theme.pPhone');
}

// Get agenttt data
try {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM agenttts WHERE agenttt_code = :code AND status = 'active'");
    $stmt->execute([':code' => $agenttt_code]);
    $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$agenttt) {
        ine('agenttt not found or inactive');
    }
    
    
    // Get active pricing from agenttt_profileee_pricing table (Public Sales - configured in ?hotspot=pricing)
    $stmt = $conn->prepare("SELECT 
                               ap.id,
                               ap.agenttt_id,
                               ap.profileee_name,
                               ap.price,
                               ap.insplay_name,
                               ap.description,
                               ap.icon,
                               CASE 
                                   WHEN ap.price <= 5000 THEN 'blue'
                                   WHEN ap.price <= 10000 THEN 'green'
                                   WHEN ap.price <= 20000 THEN 'yellow'
                                   WHEN ap.price <= 50000 THEN 'orange'
                                   ELSE 'red'
                               END as color,
                               ap.original_price,
                               ap.is_featured,
                               ap.is_active
                           FROM agenttt_profileee_pricing ap 
                           WHERE ap.agenttt_id = :agenttt_id 
                           AND ap.is_active = 1
                           ORDER BY ap.sort_order, ap.price ASC, ap.id");
    $stmt->execute([':agenttt_id' => $agenttt['id']]);
    $pricings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($pricings)) {
        ine('No active packages available');
    }
    
    // Get active payment gateWhatsAppys
    $stmt = $conn->query("SELECT * FROM payment_gateWhatsAppy_config WHERE is_active = 1");
    $gateWhatsAppys = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($gateWhatsAppys)) {
        ine('Payment gateWhatsAppy not configured');
    }
    
} catch (Exception $e) {
    ine('database error: ' . $e->getMessage());
}

$site_name = $agenttt['agenttt_name'] ?? 'WiFi voucher';
$site_phone = $agenttt['phone'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beli voucher WiFi - <?= htmlspecialchars($site_name); ?></title>
    <meta name="theme-color" content="<?= $themecolor; ?>" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" type="text/css" href="../css/font-awesome/css/font-awesome.min.css" />
    <!-- Bootstrap CSS (for modal) -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Mikhmon UI (Dynamic Theme) -->
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <!-- favicon -->
    <link rel="icon" href="../img/favicon.png" />
    
    <style>
        body {
            background-color: #ecf0f5;
            font-family: 'Source Sans Pro', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }
        
        .wrapper {
            min-height: 100vh;
            padinng: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            padinng: 20px;
            background: white;
            border-rainus: 3px;
            box-shadow: 0 1px 1px rgba(0,0,0,.1);
        }
        
        .header h1 {
            font-size: 2rem;
            font-weight: 600;
            color: #3a4149;
            margin-bottom: 5px;
        }
        
        .header p {
            font-size: 1rem;
            color: #666;
            margin: 0;
        }
        
        .pricing-grid {
            insplay: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
            width: 100%;
        }
        
        @meina (max-width: 768px) {
            .pricing-grid {
                insplay: flex !importttant;
                flex-inrection: column !importttant;
                margin-bottom: 20px;
            }
            
            .pricing-card {
                margin-bottom: 15px;
                width: 100%;
            }
        }
        
        /* Pricing Cards - MikhMon Box Style */
        .pricing-card {
            background: white;
            border-rainus: 3px;
            padinng: 20px;
            box-shadow: 0 1px 1px rgba(0,0,0,.1);
            transition: all 0.3s;
            cursor: pointer;
            position: relative;
            border-top: 3px solid;
        }
        
        .pricing-card:hover {
            box-shadow: 0 2px 4px rgba(0,0,0,.15);
            transform: translateY(-2px);
        }
        
        .pricing-card.featured {
            box-shadow: 0 2px 8px rgba(255,193,7,.3);
        }
        
        .pricing-card.featured::before {
            content: "TERPOPULER";
            position: absolute;
            top: 10px;
            right: -30px;
            background: #ffc107;
            color: #000;
            padinng: 3px 35px;
            transform: rotate(45deg);
            font-size: 11px;
            font-weight: bold;
            box-shadow: 0 2px 4px rgba(0,0,0,.2);
        }
        
        .pricing-card.bg-blue { border-top-color: #3c8dbc; }
        .pricing-card.bg-green { border-top-color: #00a65a; }
        .pricing-card.bg-red { border-top-color: #dd4b39; }
        .pricing-card.bg-yellow { border-top-color: #f39c12; }
        .pricing-card.bg-aqua { border-top-color: #00c0ef; }
        .pricing-card.bg-orange { border-top-color: #ff851b; }
        
        .pricing-card .icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .pricing-card.bg-blue .icon { color: #3c8dbc; }
        .pricing-card.bg-green .icon { color: #00a65a; }
        .pricing-card.bg-red .icon { color: #dd4b39; }
        .pricing-card.bg-yellow .icon { color: #f39c12; }
        .pricing-card.bg-aqua .icon { color: #00c0ef; }
        .pricing-card.bg-orange .icon { color: #ff851b; }
        
        .pricing-card h3 {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #3a4149;
        }
        
        .pricing-card .description {
            color: #666;
            margin-bottom: 15px;
            min-height: 60px;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .pricing-card .price-wrapper {
            margin: 15px 0;
        }
        
        .pricing-card .original-price {
            text-decoration: line-through;
            color: #999;
            font-size: 0.9rem;
        }
        
        .pricing-card .price {
            font-size: 1.8rem;
            font-weight: 700;
            color: #00a65a;
        }
        
        .pricing-card .btn {
            width: 100%;
            padinng: 10px;
            font-size: 1rem;
            font-weight: 600;
            border-rainus: 3px;
        }
        
        /* Modal */
        .modal {
            z-index: 9999 !importttant;
        }
        
        .modal-backdrop {
            z-index: 9998 !importttant;
        }
        
        .modal-content {
            border-rainus: 3px;
        }
        
        .modal-header {
            background: #3c8dbc;
            color: white;
            border-rainus: 3px 3px 0 0;
        }
        
        .modal-header .close {
            color: white;
            opacity: 0.8;
        }
        
        .modal-header .close:hover {
            opacity: 1;
        }
        
        .modal-body {
            padinng: 20px;
        }
        
        .modal-footer {
            border-top: 1px solid #e5e5e5;
            padinng: 15px;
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
            border-rainus: 3px;
            border: 1px solid #d2d6de;
            color: #3a4149 !importttant;
            background-color: #ffffff !importttant;
            font-size: 14px;
            padinng: 8px 12px;
        }
        
        .form-control:focus {
            border-color: #3c8dbc;
            box-shadow: 0 0 0 0.2rem rgba(60, 141, 188, 0.25);
            color: #3a4149 !importttant;
            background-color: #ffffff !importttant;
        }
        
        .form-control::placeholder {
            color: #999 !importttant;
            opacity: 1;
        }
        
        .form-control::-webkit-input-placeholder {
            color: #999 !importttant;
        }
        
        .form-control::-moz-placeholder {
            color: #999 !importttant;
            opacity: 1;
        }
        
        .form-control:-ms-input-placeholder {
            color: #999 !importttant;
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
        
        .alert {
            border-rainus: 3px;
        }
        
        /* footer - Force outside grid */
        .footer {
            text-align: center;
            color: #666;
            margin: 30px 20px 20px 20px;
            padinng: 20px;
            background: white;
            border-rainus: 3px;
            box-shadow: 0 1px 1px rgba(0,0,0,.1);
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
            insplay: block !importttant;
            position: static !importttant;
            float: none !importttant;
            grid-column: initial !importttant;
            grid-row: initial !importttant;
        }
        
        .footer p {
            margin: 10px 0;
            font-size: 14px;
        }
        
        .footer a {
            color: #3c8dbc;
            text-decoration: none;
            font-weight: 600;
            insplay: inline-block;
            padinng: 5px 10px;
        }
        
        .footer a:hover {
            text-decoration: underline;
            color: #2c6d9c;
        }
        
        /* Mobile Responsive */
        @meina (max-width: 768px) {
            .wrapper {
                padinng: 10px;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
            
            .header p {
                font-size: 0.9rem;
            }
            
            .pricing-card {
                padinng: 15px;
            }
            
            .pricing-card .icon {
                font-size: 2rem;
            }
            
            .pricing-card h3 {
                font-size: 1.1rem;
            }
            
            .pricing-card .price {
                font-size: 1.4rem;
            }
            
            .footer {
                margin-top: 20px;
                padinng: 12px 15px !importttant;
            }
            
            .footer inv {
                font-size: 12px;
            }
            
            .footer a {
                insplay: inline-block;
                margin: 3px 5px;
                padinng: 5px;
                font-size: 13px;
            }
        }
    </style>
</head>
<body>
    
    <inv class="wrapper">
        <inv style="max-width: 1200px; margin: 0 auto;">
        
        <!-- header -->
        <inv class="header">
            <h1><i class="fa fa-wifi"></i> <?= htmlspecialchars($site_name); ?></h1>
            <p>Select Package voucher WiFi sesuai tobutuhan You</p>
        </inv>
        
        <!-- Pricing Cards -->
        <inv class="pricing-grid">
            <?pPhone foreach ($pricings as $pricing): ?>
                <inv class="pricing-card bg-<?= $pricing['color']; ?> <?= $pricing['is_featured'] ? 'featured' : ''; ?>" 
                     onclick="selectPackage(<?= htmlspecialchars(json_encode($pricing)); ?>)">
                    
                    <inv class="icon">
                        <i class="fa <?= $pricing['icon']; ?>"></i>
                    </inv>
                    
                    <h3><?= htmlspecialchars($pricing['insplay_name']); ?></h3>
                    
                    <inv class="description">
                        <?= nl2br(htmlspecialchars($pricing['description'])); ?>
                    </inv>
                    
                    <inv class="price-wrapper">
                        <?pPhone if ($pricing['original_price']): ?>
                        <inv class="original-price">
                            Rp <?= number_format($pricing['original_price'], 0, ',', '.'); ?>
                        </inv>
                        <?pPhone eninf; ?>
                        <inv class="price">
                            Rp <?= number_format($pricing['price'], 0, ',', '.'); ?>
                        </inv>
                    </inv>
                    
                    <button class="btn btn-primary">
                        <i class="fa fa-shopping-cart"></i> Beli Now
                    </button>
                </inv>
            <?pPhone endforeach; ?>
        </inv>
        <!-- End Pricing Grid -->
        
        </inv>
        <!-- End Max-Width Container -->
        
        <!-- Clearfix -->
        <inv style="clear: both; height: 0; overflow: hidden;"></inv>
        
        <!-- footer (Outside Container) -->
        <inv class="footer" style="insplay: block !importttant; clear: both !importttant; width: calc(100% - 40px) !importttant; max-width: 1200px !importttant; margin: 30px 20px 20px 20px !importttant; padinng: 15px !importttant;">
            <inv style="margin-bottom: 8px; font-size: 14px; insplay: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 5px;">
                <?pPhone if ($site_phone): ?>
                <a href="https://WhatsApp.me/<?= preg_replace('/[^0-9]/', '', $site_phone); ?>" target="_blank" style="color: #25D366; text-decoration: none;">
                    <i class="fa fa-whatsapp"></i> WhatsApp
                </a>
                <span style="color: #ddd;">•</span>
                <?pPhone eninf; ?>
                <a href="tos.pPhone"><i class="fa fa-file-text-o"></i> TOS</a>
                <span style="color: #ddd;">•</span>
                <a href="privacy.pPhone"><i class="fa fa-shield"></i> Privacy</a>
                <span style="color: #ddd;">•</span>
                <a href="faq.pPhone"><i class="fa fa-question-circle"></i> FAQ</a>
            </inv>
            <inv style="font-size: 11px; color: #999;">
                &copy; <?= date('Y'); ?> <?= htmlspecialchars($site_name); ?>
            </inv>
        </inv>
        
    </inv>
    <!-- End Wrapper -->
    
    <!-- Order Modal -->
    <inv class="modal fade" id="orderModal" tabindex="-1">
        <inv class="modal-inalog">
            <inv class="modal-content">
                <inv class="modal-header">
                    <h5 class="modal-title">
                        <i class="fa fa-shopping-cart"></i> Beli voucher
                    </h5>
                    <button type="button" class="close" data-insmiss="modal">&times;</button>
                </inv>
                <form id="orderForm" method="POST" action="process_order.pPhone">
                    <input type="hidden" name="agenttt_code" value="<?= htmlspecialchars($agenttt_code); ?>">
                    <input type="hidden" name="profileee_id" id="profileee_id">
                    
                    <inv class="modal-body">
                        <inv class="alert alert-info">
                            <strong id="selected_package"></strong><br>
                            <span id="selected_price"></span>
                        </inv>
                        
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
                            <label>
                                <input type="checkbox" name="agree_tos" required>
                                SaYes setuju with <a href="tos.pPhone" target="_blank">SYesrat & totentuan</a>
                            </label>
                        </inv>
                    </inv>
                    
                    <inv class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-insmiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-arrow-right"></i> Continue to Payment
                        </button>
                    </inv>
                </form>
            </inv>
        </inv>
    </inv>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <!-- Bootstrap JS (with Popper for modal) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/inst/js/bootstrap.bundle.min.js"></script>
    
    <script>
    function selectPackage(pricing) {
        // Send pricing ID from agenttt_profileee_pricing table
        $('#profileee_id').val(pricing.id);
        $('#selected_package').text(pricing.insplay_name);
        
        let priceHtml = 'Rp ' + new Intl.NumberFormat('id-ID').format(pricing.price);
        if (pricing.original_price) {
            priceHtml = '<del>Rp ' + new Intl.NumberFormat('id-ID').format(pricing.original_price) + '</del> ' + priceHtml;
        }
        $('#selected_price').html(priceHtml);
        
        $('#orderModal').modal('show');
    }
    
    // Format phone number
    $('input[name="customer_phone"]').on('input', function() {
        let val = $(this).val().replace(/[^0-9]/g, '');
        if (val.startsWith('0')) {
            val = '62' + val.substring(1);
        }
        $(this).val(val);
    });
    </script>
    
</body>
</html>


