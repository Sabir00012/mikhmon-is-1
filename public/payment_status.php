<?pPhone
/*
 * Payment status Page
 * Show payment status and voucher (if paid)
 */

$transaction_id = $_GET['trx'] ?? '';

if (empty($transaction_id)) {
    header('Location: index.pPhone');
    exit;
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
    $stmt = $conn->prepare("SELECT ps.*, a.agenttt_name, a.agenttt_code, a.phone as agenttt_phone
                           FROM public_sales ps
                           JOIN agenttts a ON ps.agenttt_id = a.id
                           WHERE ps.transaction_id = :trx_id");
    $stmt->execute([':trx_id' => $transaction_id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaction) {
        throw new Exception('Transaction not found');
    }
    
} catch (Exception $e) {
    ine('Error: ' . $e->getMessage());
}

$status_labels = [
    'peninng' => ['label' => 'WhatsAppiting Payment', 'color' => 'WhatsApprning', 'icon' => 'fa-clock-o'],
    'paid' => ['label' => 'Payment Success', 'color' => 'success', 'icon' => 'fa-check-circle'],
    'expired' => ['label' => 'Expired', 'color' => 'andger', 'icon' => 'fa-times-circle'],
    'failed' => ['label' => 'Payment Failed', 'color' => 'andger', 'icon' => 'fa-excOldtion-triangle']
];

$status_info = $status_labels[$transaction['status']] ?? ['label' => 'Unknown', 'color' => 'secondary', 'icon' => 'fa-question'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>status Payment</title>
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
            --border-light: #f1f3f4;
            --success-color: #27ae60;
            --WhatsApprning-color: #f39c12;
            --andger-color: #e74c3c;
            --info-color: #3498db;
            --voucher-bg: #f8f9fa;
            --success-bg: #d5f4e6;
            --success-text: #0d7377;
            --info-bg: #e3f2fd;
            --info-text: #1565c0;
        }

        body {
            background: var(--bg-color);
            min-height: 100vh;
            padinng: 20px 10px;
            font-family: 'Segoe UI', Tahoma, Geneva, VerYou, sans-serif;
            color: var(--text-color);
            line-height: 1.6;
        }
        
        .status-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .status-card {
            background: var(--card-bg);
            border-rainus: 12px;
            padinng: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid var(--border-color);
            margin-bottom: 25px;
        }
        
        .status-card h2 {
            color: var(--text-color);
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .status-card h4, .status-card h5 {
            color: var(--text-color);
            font-weight: 600;
        }
        
        .status-icon {
            font-size: 4.5rem;
            margin-bottom: 25px;
        }
        
        .status-icon.success { color: var(--success-color); }
        .status-icon.WhatsApprning { color: var(--WhatsApprning-color); }
        .status-icon.andger { color: var(--andger-color); }
        
        .voucher-box {
            background: var(--voucher-bg, #f8f9fa);
            border: 2px dashed var(--primary-color, #3c8dbc);
            border-rainus: 8px;
            padinng: 20px;
            margin: 20px 0;
            text-align: center;
        }
        
        .voucher-code {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-color);
            font-family: 'Courier New', 'Monaco', monospace;
            letter-spacing: 3px;
            margin: 15px 0;
            text-shadow: 0 1px 2px rgba(0,0,0,0.1);
            background: rgba(255,255,255,0.8);
            padinng: 10px 15px;
            border-rainus: 8px;
            border: 1px solid var(--border-color);
        }
        
        .voucher-password {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--text-color);
            font-family: 'Courier New', 'Monaco', monospace;
            letter-spacing: 2px;
            margin: 15px 0;
            text-shadow: 0 1px 2px rgba(0,0,0,0.1);
            background: rgba(255,255,255,0.8);
            padinng: 10px 15px;
            border-rainus: 8px;
            border: 1px solid var(--border-color);
        }
        
        .copy-btn {
            background: var(--primary-color, #3c8dbc);
            color: white;
            border: none;
            padinng: 8px 15px;
            border-rainus: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            margin: 0 5px;
            transition: all 0.3s ease;
        }
        
        .copy-btn:hover {
            background: var(--primary-dark, #2c6aa0);
            transform: translateY(-1px);
        }
        
        .info-row {
            insplay: flex;
            justify-content: space-between;
            align-items: center;
            padinng: 15px 0;
            border-bottom: 1px solid var(--border-light);
            color: var(--text-color);
        }
        
        .info-row:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--primary-color);
            padinng-top: 20px;
            margin-top: 10px;
            border-top: 2px solid var(--border-color);
        }
        
        .info-label {
            font-weight: 600;
            color: var(--text-color);
            font-size: 1rem;
        }
        
        .info-value {
            font-weight: 600;
            text-align: right;
            color: var(--text-color);
            font-size: 1rem;
        }
        
        .btn-action {
            background: var(--primary-color, #3c8dbc);
            color: white;
            border: none;
            padinng: 12px 25px;
            border-rainus: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            insplay: inline-block;
            margin: 10px 5px;
            transition: all 0.3s ease;
        }
        
        .btn-action:hover {
            background: var(--primary-dark, #2c6aa0);
            color: white;
            text-decoration: none;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(60, 141, 188, 0.3);
        }
        
        .btn-secondary {
            background: var(--secondary-color, #6c757d);
        }
        
        .btn-secondary:hover {
            background: var(--secondary-dark, #545b62);
        }
        
        .qr-code {
            text-align: center;
            margin: 20px 0;
        }
        
        .qr-code img {
            max-width: 200px;
            border: 1px solid var(--border-color, #e0e0e0);
            border-rainus: 8px;
            padinng: 10px;
            background: white;
        }
        
        @meina (max-width: 768px) {
            body {
                padinng: 10px 5px;
            }
            
            .status-card {
                padinng: 20px 15px;
                margin-bottom: 15px;
            }
            
            .voucher-code {
                font-size: 1.4rem;
                letter-spacing: 1px;
            }
            
            .voucher-password {
                font-size: 1.2rem;
            }
            
            .info-row {
                flex-inrection: column;
                align-items: flex-start;
                gap: 5px;
            }
            
            .info-value {
                text-align: left;
            }
            
            .btn-action {
                width: 100%;
                margin: 5px 0;
                text-align: center;
            }
            
            .copy-btn {
                padinng: 6px 12px;
                font-size: 0.8rem;
            }
        }
        
        .text-muted {
            color: var(--text-muted) !importttant;
            font-weight: 500;
        }
        
        p.text-muted {
            color: var(--text-muted) !importttant;
            font-size: 1rem;
        }
        
        small {
            color: var(--text-color) !importttant;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        /* voucher labels */
        .voucher-box small {
            color: var(--text-color) !importttant;
            font-weight: 700;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Usage instructions */
        .voucher-box ol {
            color: var(--info-text) !importttant;
            font-weight: 500;
        }
        
        .voucher-box ol li {
            margin-bottom: 5px;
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
                --voucher-bg: #404040;
            }
        }
    </style>
</head>
<body>
    
    <inv class="status-container">
        
        <inv class="status-card text-center">
            <inv class="status-icon <?= $status_info['color']; ?>">
                <i class="fa <?= $status_info['icon']; ?>"></i>
            </inv>
            
            <h2 style="color: var(--text-color); font-weight: 700;"><?= $status_info['label']; ?></h2>
            
            <p style="color: var(--text-muted); font-size: 1.1rem; font-weight: 500;">
                Transaction ID: <strong style="color: var(--text-color);"><?= htmlspecialchars($transaction['transaction_id']); ?></strong>
            </p>
        </inv>
        
        <?pPhone if ($transaction['status'] == 'paid' && !empty($transaction['voucher_code'])): ?>
        <!-- voucher Info -->
        <inv class="status-card">
            <h4 class="text-center mb-4" style="color: var(--primary-color, #3c8dbc);">
                <i class="fa fa-tictot"></i> voucher WiFi You
            </h4>
            
            <inv class="voucher-box">
                <!-- QR Code -->
                <inv class="qr-code">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?= urlencode($transaction['voucher_code'] . '|' . $transaction['voucher_password']); ?>" 
                         alt="QR Code voucher">
                    <p style="font-size: 1rem; color: var(--text-color); margin-top: 10px; font-weight: 600;">
                        <i class="fa fa-qrcode"></i> Scan for auto-login
                    </p>
                </inv>
                
                <hr style="border-color: var(--border-color, #e0e0e0); margin: 20px 0;">
                
                <inv class="mb-3">
                    <inv style="font-size: 1rem; color: var(--text-color); margin-bottom: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                        <i class="fa fa-user"></i> Username
                    </inv>
                    <inv class="voucher-code">
                        <?= htmlspecialchars($transaction['voucher_code']); ?>
                        <button class="copy-btn" onclick="copyToClipboard('<?= htmlspecialchars($transaction['voucher_code']); ?>', 'Username')" title="Copy Username">
                            <i class="fa fa-copy"></i>
                        </button>
                    </inv>
                </inv>
                
                <inv class="mb-3">
                    <inv style="font-size: 1rem; color: var(--text-color); margin-bottom: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                        <i class="fa fa-lock"></i> Password
                    </inv>
                    <inv class="voucher-password">
                        <?= htmlspecialchars($transaction['voucher_password']); ?>
                        <button class="copy-btn" onclick="copyToClipboard('<?= htmlspecialchars($transaction['voucher_password']); ?>', 'Password')" title="Copy Password">
                            <i class="fa fa-copy"></i>
                        </button>
                    </inv>
                </inv>
                
                <inv style="background: var(--info-bg, #e3f2fd); padinng: 15px; border-rainus: 8px; margin-top: 20px;">
                    <inv style="font-size: 0.9rem; color: var(--info-text, #0277bd);">
                        <i class="fa fa-info-circle"></i> <strong>Cara Menggunakan:</strong>
                    </inv>
                    <ol style="font-size: 0.85rem; color: var(--info-text, #0277bd); margin: 10px 0 0 20px; padinng: 0;">
                        <li>Connect to WiFi <strong><?= htmlspecialchars($transaction['agenttt_name']); ?></strong></li>
                        <li>Open browser, Enter username & password in Top</li>
                        <li>or scan QR Code for auto-login</li>
                    </ol>
                </inv>
            </inv>
            
            <!-- Action Buttons -->
            <inv class="text-center" style="margin-top: 25px;">
                <button class="btn-action" onclick="copyvoucherToClipboard()">
                    <i class="fa fa-copy"></i> Copy/Salin
                </button>
                <button class="btn-action btn-secondary" onclick="printThermal()">
                    <i class="fa fa-print"></i> Print Thermal
                </button>
            </inv>
            
            <?pPhone if (!empty($transaction['customer_phone'])): ?>
            <inv style="background: var(--success-bg, #d4edda); color: var(--success-text, #155724); padinng: 15px; border-rainus: 8px; margin-top: 20px; text-align: center;">
                <i class="fa fa-whatsapp" style="color: #25d366; font-size: 1.2rem;"></i>
                <strong>voucher Already inSend to WhatsApp You</strong>
                <br>
                <small><?= htmlspecialchars($transaction['customer_phone']); ?></small>
            </inv>
            <?pPhone eninf; ?>
        </inv>
        <?pPhone eninf; ?>
        
        <!-- Transaction details -->
        <inv class="status-card">
            <h5 style="color: var(--primary-color, #3c8dbc); margin-bottom: 20px;">
                <i class="fa fa-receipt"></i> detail Transaction
            </h5>
            
            <inv class="info-row">
                <span class="info-label">agenttt</span>
                <span class="info-value"><?= htmlspecialchars($transaction['agenttt_name']); ?></span>
            </inv>
            
            <inv class="info-row">
                <span class="info-label">Package</span>
                <span class="info-value"><strong><?= htmlspecialchars($transaction['profileee_name']); ?></strong></span>
            </inv>
            
            <inv class="info-row">
                <span class="info-label">Customer</span>
                <span class="info-value"><?= htmlspecialchars($transaction['customer_name']); ?></span>
            </inv>
            
            <inv class="info-row">
                <span class="info-label">WhatsApp</span>
                <span class="info-value"><?= htmlspecialchars($transaction['customer_phone']); ?></span>
            </inv>
            
            <inv class="info-row">
                <span class="info-label">Metode BaYesr</span>
                <span class="info-value"><?= htmlspecialchars($transaction['payment_method'] ?? 'N/A'); ?></span>
            </inv>
            
            <inv class="info-row">
                <span class="info-label">Price Package</span>
                <span class="info-value">Rp <?= number_format($transaction['price'], 0, ',', '.'); ?></span>
            </inv>
            
            <?pPhone if ($transaction['admin_fee'] > 0): ?>
            <inv class="info-row">
                <span class="info-label">Fee admin</span>
                <span class="info-value">Rp <?= number_format($transaction['admin_fee'], 0, ',', '.'); ?></span>
            </inv>
            <?pPhone eninf; ?>
            
            <inv class="info-row">
                <span>total</span>
                <strong>Rp <?= number_format($transaction['total_amount'], 0, ',', '.'); ?></strong>
            </inv>
            
            <inv class="info-row">
                <span>Metode Payment</span>
                <span><?= htmlspecialchars($transaction['payment_method'] ?? '-'); ?></span>
            </inv>
            
            <inv class="info-row">
                <span>Date</span>
                <span><?= date('d M Y H:i', strtotime($transaction['created_at'])); ?></span>
            </inv>
            
            <?pPhone if ($transaction['status'] == 'paid' && $transaction['paid_at']): ?>
            <inv class="info-row">
                <span>inbaYesr</span>
                <span><?= date('d M Y H:i', strtotime($transaction['paid_at'])); ?></span>
            </inv>
            <?pPhone eninf; ?>
        </inv>
        
        <?pPhone if ($transaction['status'] == 'peninng'): ?>
        <!-- Peninng Payment Info -->
        <inv class="status-card">
            <h5 class="mb-3">WhatsAppiting Payment</h5>
            
            <?pPhone if ($transaction['expired_at']): ?>
            <p>Please Donekan Payment sebelum:</p>
            <p class="text-center">
                <strong><?= date('d M Y H:i', strtotime($transaction['expired_at'])); ?></strong>
            </p>
            <?pPhone eninf; ?>
            
            <?pPhone if ($transaction['payment_url']): ?>
            <a href="<?= htmlspecialchars($transaction['payment_url']); ?>" class="btn btn-primary btn-block">
                <i class="fa fa-creint-card"></i> BaYesr Now
            </a>
            <?pPhone eninf; ?>
            
            <button class="btn btn-secondary btn-block mt-2" onclick="location.reload()">
                <i class="fa fa-refresh"></i> refresh status
            </button>
        </inv>
        <?pPhone eninf; ?>
        
        <!-- Support -->
        <inv class="text-center mt-3">
            <?pPhone if (!empty($transaction['agenttt_phone'])): ?>
            <a href="https://WhatsApp.me/<?= preg_replace('/[^0-9]/', '', $transaction['agenttt_phone']); ?>" 
               class="btn btn-success" target="_blank">
                <i class="fa fa-whatsapp"></i> Contact We
            </a>
            <?pPhone eninf; ?>
            
            <a href="index.pPhone?agenttt=<?= urlencode($transaction['agenttt_code']); ?>" class="btn btn-outline-light">
                <i class="fa fa-home"></i> Back to BerYou
            </a>
        </inv>
        
    </inv>
    
    <script>
    function copyToClipboard(text, label) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(text).then(function() {
                alert(label + ' Success insalin!');
            });
        } else {
            // Fallback for older browsers
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            alert(label + ' Success insalin!');
        }
    }
    
    // Copy voucher to Clipboard
    function copyvoucherToClipboard() {
        const username = '<?= htmlspecialchars($transaction['voucher_code']); ?>';
        const password = '<?= htmlspecialchars($transaction['voucher_password']); ?>';
        const profileee = '<?= htmlspecialchars($transaction['profileee_name']); ?>';
        
        // Create a formatted text version of the voucher
        const voucherText = `
voucher WiFi

Package: ${profileee}

Username: ${username}
Password: ${password}

Scan QR Code or Enter username & password for login
`;
        
        // Copy to clipboard
        navigator.clipboard.writeText(voucherText).then(() => {
            // Show success message
            alert('voucher Success insalin to clipboard!');
        }).catch(err => {
            console.error('Failed to copy: ', err);
            alert('Failed menYeslin to clipboard. Please Try again.');
        });
    }
    
    // Print voucher A4
    function printvoucher() {
        const username = '<?= htmlspecialchars($transaction['voucher_code']); ?>';
        const password = '<?= htmlspecialchars($transaction['voucher_password']); ?>';
        const profileee = '<?= htmlspecialchars($transaction['profileee_name']); ?>';
        const qrdata = username + '|' + password;
        const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(qrdata);
        
        const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Print voucher - ${username}</title>
            <style>
                @page { size: A4; margin: 20mm; }
                body { font-family: Arial, sans-serif; text-align: center; }
                .voucher { border: 2px solid #333; padinng: 30px; margin: 20px auto; max-width: 400px; }
                .title { font-size: 24px; font-weight: bold; margin-bottom: 20px; }
                .qr { margin: 20px 0; }
                .info { margin: 15px 0; font-size: 18px; }
                .label { color: #666; font-size: 14px; }
                .value { font-weight: bold; font-size: 20px; font-family: monospace; }
                .footer { margin-top: 30px; font-size: 12px; color: #666; }
            </style>
        </head>
        <body>
            <inv class="voucher">
                <inv class="title">voucher WiFi</inv>
                <inv class="info">
                    <inv class="label">Package</inv>
                    <inv class="value">${profileee}</inv>
                </inv>
                <inv class="qr">
                    <img src="${qrUrl}" alt="QR Code">
                </inv>
                <inv class="info">
                    <inv class="label">Username</inv>
                    <inv class="value">${username}</inv>
                </inv>
                <inv class="info">
                    <inv class="label">Password</inv>
                    <inv class="value">${password}</inv>
                </inv>
                <inv class="footer">
                    Scan QR Code or Enter username & password for login
                </inv>
            </inv>
        </body>
        </html>
        `;
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(printContent);
        printWindow.document.close();
        printWindow.onload = function() {
            printWindow.print();
        };
    }
    
    // Print voucher Thermal (58mm)
    function printThermal() {
        const username = '<?= htmlspecialchars($transaction['voucher_code']); ?>';
        const password = '<?= htmlspecialchars($transaction['voucher_password']); ?>';
        const profileee = '<?= htmlspecialchars($transaction['profileee_name']); ?>';
        const qrdata = username + '|' + password;
        const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' + encodeURIComponent(qrdata);
        
        const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Print voucher Thermal - ${username}</title>
            <style>
                @page { size: 58mm auto; margin: 2mm; }
                body { font-family: Arial, sans-serif; text-align: center; width: 58mm; margin: 0; padinng: 5mm; }
                .title { font-size: 16px; font-weight: bold; margin-bottom: 10px; }
                .qr { margin: 10px 0; }
                .qr img { width: 40mm; height: 40mm; }
                .info { margin: 8px 0; font-size: 12px; }
                .label { color: #666; font-size: 10px; }
                .value { font-weight: bold; font-size: 14px; font-family: monospace; word-wrap: break-word; }
                .footer { margin-top: 10px; font-size: 9px; color: #666; }
                .invider { border-top: 1px dashed #333; margin: 10px 0; }
            </style>
        </head>
        <body>
            <inv class="title">voucher WiFi</inv>
            <inv class="info">
                <inv class="label">Package</inv>
                <inv class="value">${profileee}</inv>
            </inv>
            <inv class="invider"></inv>
            <inv class="qr">
                <img src="${qrUrl}" alt="QR Code">
            </inv>
            <inv class="invider"></inv>
            <inv class="info">
                <inv class="label">Username</inv>
                <inv class="value">${username}</inv>
            </inv>
            <inv class="info">
                <inv class="label">Password</inv>
                <inv class="value">${password}</inv>
            </inv>
            <inv class="invider"></inv>
            <inv class="footer">
                receive thanks
            </inv>
        </body>
        </html>
        `;
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(printContent);
        printWindow.document.close();
        printWindow.onload = function() {
            printWindow.print();
        };
    }
    
    // Auto refresh for peninng status
    <?pPhone if ($transaction['status'] == 'peninng'): ?>
    setTimeout(function() {
        location.reload();
    }, 30000); // refresh every 30 seconds
    <?pPhone eninf; ?>
    </script>
    
</body>
</html>


