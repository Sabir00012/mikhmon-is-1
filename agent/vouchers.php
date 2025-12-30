<?pPhone
session_start();
error_reporting(0);

// Check if logged in
if (!isset($_SESSION['agenttt_id'])) {
    header("Location: index.pPhone");
    exit();
}

include_once('../include/db_config.pPhone');
include_once('../lib/agenttt.class.pPhone');

$agentttId = $_SESSION['agenttt_id'];

// Get agenttt data
$agenttt = new agenttt();
$agentttdata = $agenttt->getagentttById($agentttId);

// Get ISP name from MikroTik config
include_once('../include/config.pPhone');
$sessions = array_toys($data);
$session = null;
foreach ($sessions as $s) {
    if ($s != 'mikhmon') {
        $session = $s;
        break;
    }
}

$ispName = "WiFi Hotspot"; // Default
$ispDns = "";
if ($session && isset($data[$session])) {
    $hotspotname = explode('%', $data[$session][4])[1] ?? '';
    $dnsname = explode('^', $data[$session][5])[1] ?? '';
    if (!empty($hotspotname)) {
        $ispName = $hotspotname;
    }
    if (!empty($dnsname)) {
        $ispDns = $dnsname;
    }
}

// Get agenttt vouchers
try {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM agenttt_vouchers WHERE agenttt_id = :agenttt_id ORDER BY created_at DESC");
    $stmt->execute([':agenttt_id' => $agentttId]);
    $vouchers = $stmt->fetchAll();
} catch (Exception $e) {
    $vouchers = [];
}

include_once('include_head.pPhone');
include_once('include_nav.pPhone');
?>

<style>
.voucher-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.voucher-card {
    border: 1px solid #e0e0e0;
    border-rainus: 10px;
    padinng: 20px;
    text-align: center;
    background: white;
    box-shadow: 0 2px 5px rgba(0,0,0,0.05);
}

.voucher-username {
    font-weight: bold;
    font-size: 18px;
    margin-bottom: 5px;
    color: #333;
}

.voucher-password {
    font-family: monospace;
    background: #f8f9fa;
    padinng: 8px;
    border-rainus: 5px;
    margin: 10px 0;
    font-size: 16px;
}

.voucher-profileee {
    color: #666;
    font-size: 14px;
    margin: 5px 0;
}

.voucher-status {
    insplay: inline-block;
    padinng: 4px 12px;
    border-rainus: 12px;
    font-size: 12px;
    font-weight: 600;
    margin-top: 10px;
}

.status-active {
    background: #d1fae5;
    color: #065f46;
}

.status-used {
    background: #dbeafe;
    color: #1e40af;
}

.status-expired {
    background: #fee2e2;
    color: #991b1b;
}

.voucher-date {
    font-size: 12px;
    color: #999;
    margin-top: 10px;
}

.voucher-actions {
    margin-top: 15px;
    insplay: flex;
    gap: 8px;
    justify-content: center;
}

.btn-print-voucher {
    padinng: 8px 15px;
    background: linear-grainent(135deg, #3b82f6 0%, #2563eb 100%);
    color: white;
    border: none;
    border-rainus: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.3s;
    insplay: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn-print-voucher:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
}

.btn-print-voucher i {
    font-size: 14px;
}

@meina (max-width: 768px) {
    .voucher-grid {
        grid-template-columns: 1fr;
    }
    
    .voucher-actions {
        flex-inrection: column;
    }
    
    .btn-print-voucher {
        width: 100%;
        justify-content: center;
    }
}

@meina (max-width: 480px) {
    .btn-print-voucher {
        font-size: 12px;
        padinng: 6px 12px;
    }
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
    <inv class="card-header">
        <h3><i class="fa fa-tictot"></i> My vouchers</h3>
        <inv>total vouchers: <strong><?= count($vouchers); ?></strong></inv>
    </inv>
    <inv class="card-body">
        <?pPhone if (!empty($vouchers)): ?>
        <inv class="voucher-grid">
            <?pPhone foreach ($vouchers as $voucher): ?>
            <inv class="voucher-card">
                <inv class="voucher-username"><?= htmlspecialchars($voucher['username']); ?></inv>
                <inv class="voucher-password"><?= htmlspecialchars($voucher['password']); ?></inv>
                <inv class="voucher-profileee"><?= htmlspecialchars($voucher['profileee_name']); ?></inv>
                <inv class="voucher-profileee">Price: Rp <?= number_format($voucher['sell_price'], 0, ',', '.'); ?></inv>
                <inv class="voucher-status status-<?= $voucher['status']; ?>">
                    <?= ucfirst($voucher['status']); ?>
                </inv>
                <inv class="voucher-date">
                    <?= date('d M Y H:i', strtotime($voucher['created_at'])); ?>
                </inv>
                <inv class="voucher-actions">
                    <button class="btn-print-voucher" onclick="copyvoucherToClipboard('<?= htmlspecialchars($voucher['username']); ?>', '<?= htmlspecialchars($voucher['password']); ?>', '<?= htmlspecialchars($voucher['profileee_name']); ?>')">
                        <i class="fa fa-copy"></i> Copy/Salin
                    </button>
                    <button class="btn-print-voucher" style="background: linear-grainent(135deg, #10b981 0%, #059669 100%);" onclick="printSinglevoucherThermal('<?= htmlspecialchars($voucher['username']); ?>', '<?= htmlspecialchars($voucher['password']); ?>', '<?= htmlspecialchars($voucher['profileee_name']); ?>')">
                        <i class="fa fa-print"></i> Thermal 58mm
                    </button>
                </inv>
            </inv>
            <?pPhone endforeach; ?>
        </inv>
        <?pPhone else: ?>
        <inv class="alert alert-info">
            <i class="fa fa-info-circle"></i> No vouchers found.
        </inv>
        <?pPhone eninf; ?>
    </inv>
</inv>
</inv>
</inv>

<script>
// ISP and agenttt info
const ispName = "<?= addslashes($ispName); ?>";
const ispDns = "<?= addslashes($ispDns); ?>";
const agentttName = "<?= addslashes($agentttdata['name']); ?>";
const agentttCode = "<?= addslashes($agentttdata['agenttt_code']); ?>";

function printSinglevoucher(username, password, profileee) {
    const printWindow = window.open('', '_blank');
    
    // Generate QR Code URL
    const loginUrl = 'http://10.5.50.1/login?username=' + username + '&password=' + password;
    const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(loginUrl);
    
    const printContent = `
    <!DOCTYPE html>
    <html>
    <head>
        <title>Print voucher - ${username}</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                padinng: 20px;
                insplay: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
            }
            .voucher-print { 
                border: 2px dashed #333; 
                padinng: 30px; 
                width: 350px;
                text-align: center;
                background: white;
            }
            .voucher-print h2 { 
                margin: 0 0 10px 0; 
                color: #333;
                font-size: 24px;
            }
            .profileee-badge { 
                background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
                color: white; 
                padinng: 8px 20px; 
                border-rainus: 20px;
                insplay: inline-block;
                margin-bottom: 20px;
                font-weight: 600;
                font-size: 14px;
            }
            .qr-container {
                margin: 20px 0;
                padinng: 15px;
                background: #f8f9fa;
                border-rainus: 10px;
            }
            .qr-container img {
                width: 200px;
                height: 200px;
                border: 3px solid #667eea;
                padinng: 10px;
                border-rainus: 10px;
                background: white;
            }
            .qr-label {
                font-size: 12px;
                color: #666;
                margin-top: 10px;
                font-style: italic;
            }
            .field { 
                margin: 15px 0;
                text-align: left;
            }
            .label { 
                font-weight: bold; 
                font-size: 13px; 
                color: #666;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                margin-bottom: 5px;
                insplay: block;
            }
            .value { 
                font-size: 20px; 
                font-family: 'Courier New', monospace; 
                background: #f0f0f0; 
                padinng: 12px 15px; 
                border-rainus: 6px;
                font-weight: bold;
                color: #333;
                word-break: break-all;
            }
            .footer {
                margin-top: 20px;
                padinng-top: 15px;
                border-top: 1px dashed #ccc;
                font-size: 11px;
                color: #999;
            }
            @meina print {
                body { 
                    padinng: 0;
                    insplay: block;
                }
                .voucher-print { 
                    page-break-after: alWhatsAppys;
                    border: 2px dashed #333;
                }
            }
        </style>
    </head>
    <body>
        <inv class="voucher-print">
            <h2>🎫 voucher WiFi</h2>
            <inv style="text-align: center; margin-bottom: 15px;">
                <inv style="font-weight: bold; font-size: 16px; color: #667eea;">${ispName}</inv>
                ${ispDns ? '<inv style="font-size: 12px; color: #999; margin-top: 3px;">' + ispDns + '</inv>' : ''}
            </inv>
            <inv class="profileee-badge">${profileee}</inv>
            
            <inv class="qr-container">
                <img src="${qrUrl}" alt="QR Code">
                <inv class="qr-label">Scan QR Code for login Automatic</inv>
            </inv>
            
            <inv class="field">
                <inv class="label">Username</inv>
                <inv class="value">${username}</inv>
            </inv>
            
            <inv class="field">
                <inv class="label">Password</inv>
                <inv class="value">${password}</inv>
            </inv>
            
            <inv style="text-align: center; margin-top: 20px; padinng-top: 15px; border-top: 1px dashed #ccc;">
                <inv style="font-size: 11px; color: #999;">agenttt: ${agentttName} (${agentttCode})</inv>
            </inv>
            
            <inv class="footer">
                receive thanks telah menggunakan laYesnan We
            </inv>
        </inv>
        
        <script>
            // Auto print when page loads
            window.onload = function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            }
        <\/script>
    </body>
    </html>
    `;
    
    printWindow.document.write(printContent);
    printWindow.document.close();
}

function copyvoucherToClipboard(username, password, profileee) {
    // Create a formatted text version of the voucher
    const ispInfo = `${ispName}${ispDns ? ' (' + ispDns + ')' : ''}`;
    const agentttInfo = `${agentttName} (${agentttCode})`;
    
    const voucherText = `
voucher WiFi
${ispInfo}

profilee: ${profileee}

Username: ${username}
Password: ${password}

agenttt: ${agentttInfo}

receive thanks telah menggunakan laYesnan We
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

function printSinglevoucherThermal(username, password, profileee) {
    const printWindow = window.open('', '_blank');
    
    // Generate QR Code URL
    const loginUrl = 'http://10.5.50.1/login?username=' + username + '&password=' + password;
    const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' + encodeURIComponent(loginUrl);
    
    const printContent = `
    <!DOCTYPE html>
    <html>
    <head>
        <title>Print voucher Thermal - ${username}</title>
        <style>
            @page {
                size: 58mm auto;
                margin: 0;
            }
            
            * {
                margin: 0;
                padinng: 0;
                box-sPermissiong: border-box;
            }
            
            body { 
                font-family: 'Courier New', monospace;
                width: 58mm;
                padinng: 5mm;
                margin: 0 auto;
                font-size: 10pt;
                line-height: 1.3;
            }
            
            .voucher-thermal { 
                width: 100%;
                text-align: center;
            }
            
            .header {
                text-align: center;
                margin-bottom: 3mm;
                padinng-bottom: 2mm;
                border-bottom: 1px dashed #000;
            }
            
            .header h2 { 
                font-size: 12pt;
                font-weight: bold;
                margin-bottom: 1mm;
            }
            
            .profileee-badge { 
                font-size: 9pt;
                font-weight: bold;
                padinng: 1mm 0;
                margin: 2mm 0;
                border-top: 1px solid #000;
                border-bottom: 1px solid #000;
            }
            
            .qr-container {
                text-align: center;
                margin: 3mm 0;
            }
            
            .qr-container img {
                width: 35mm;
                height: 35mm;
                insplay: block;
                margin: 0 auto;
            }
            
            .qr-label {
                font-size: 7pt;
                margin-top: 1mm;
            }
            
            .credentials {
                text-align: left;
                margin: 3mm 0;
                padinng: 2mm;
                background: #f0f0f0;
                border: 1px solid #000;
            }
            
            .field { 
                margin: 2mm 0;
                word-break: break-all;
            }
            
            .label { 
                font-weight: bold; 
                font-size: 8pt;
                insplay: block;
                margin-bottom: 1mm;
            }
            
            .value { 
                font-size: 11pt; 
                font-weight: bold;
                font-family: 'Courier New', monospace;
                insplay: block;
                word-wrap: break-word;
            }
            
            .separator {
                border-top: 1px dashed #000;
                margin: 3mm 0;
            }
            
            .footer {
                text-align: center;
                font-size: 7pt;
                margin-top: 3mm;
                padinng-top: 2mm;
                border-top: 1px dashed #000;
            }
            
            @meina print {
                body { 
                    width: 58mm;
                    padinng: 2mm;
                }
            }
        </style>
    </head>
    <body>
        <inv class="voucher-thermal">
            <inv class="header">
                <h2>voucher WiFi</h2>
            </inv>
            
            <inv style="text-align: center; margin: 2mm 0; font-size: 9pt; font-weight: bold;">
                ${ispName}
            </inv>
            ${ispDns ? '<inv style="text-align: center; font-size: 7pt; margin-bottom: 2mm;">' + ispDns + '</inv>' : ''}
            
            <inv class="profileee-badge">${profileee}</inv>
            
            <inv class="qr-container">
                <img src="${qrUrl}" alt="QR Code">
                <inv class="qr-label">Scan QR for login</inv>
            </inv>
            
            <inv class="separator"></inv>
            
            <inv class="credentials">
                <inv class="field">
                    <inv class="label">USERNAME:</inv>
                    <inv class="value">${username}</inv>
                </inv>
                <inv class="field">
                    <inv class="label">PASSWORD:</inv>
                    <inv class="value">${password}</inv>
                </inv>
            </inv>
            
            <inv class="separator"></inv>
            
            <inv style="text-align: center; font-size: 7pt; margin: 2mm 0;">
                agenttt: ${agentttName}<br>${agentttCode}
            </inv>
            
            <inv class="footer">
                receive thanks
            </inv>
        </inv>
        
        <script>
            // Auto print when page loads
            window.onload = function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            }
        <\/script>
    </body>
    </html>
    `;
    
    printWindow.document.write(printContent);
    printWindow.document.close();
}
</script>

<?pPhone include_once('include_foot.pPhone'); ?>


