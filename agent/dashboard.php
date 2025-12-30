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

$agenttt = new agenttt();
$agentttId = $_SESSION['agenttt_id'];
$agentttdata = $agenttt->getagentttById($agentttId);

// Get agenttt balance
$balance = $agentttdata['balance'];

// Get transaction history (last 10)
$transactions = $agenttt->getTransactions($agentttId, 10);

// Get statistics for summary cards
try {
    $conn = getDBConnection();
    
    // total vouchers generated
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM agenttt_vouchers WHERE agenttt_id = :agenttt_id");
    $stmt->execute([':agenttt_id' => $agentttId]);
    $totalvouchers = $stmt->fetch()['total'] ?? 0;
    
    // total transactions
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM agenttt_transactions WHERE agenttt_id = :agenttt_id");
    $stmt->execute([':agenttt_id' => $agentttId]);
    $totalTransactions = $stmt->fetch()['total'] ?? 0;
    
    // vouchers today
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM agenttt_vouchers WHERE agenttt_id = :agenttt_id AND DATE(created_at) = :today");
    $stmt->execute([':agenttt_id' => $agentttId, ':today' => $today]);
    $vouchersToday = $stmt->fetch()['total'] ?? 0;
    
    // total spent (from generate transactions)
    $stmt = $conn->prepare("SELECT SUM(amount) as total FROM agenttt_transactions WHERE agenttt_id = :agenttt_id AND transaction_type = 'generate'");
    $stmt->execute([':agenttt_id' => $agentttId]);
    $totalSpent = $stmt->fetch()['total'] ?? 0;
} catch (Exception $e) {
    $totalvouchers = 0;
    $totalTransactions = 0;
    $vouchersToday = 0;
    $totalSpent = 0;
}

// Get agenttt prices from admin settings
try {
    $agentttPrices = $agenttt->getAllagentttPrices($agentttId);
    
    // Sort by price (lowest to highest)
    if (!empty($agentttPrices)) {
        usort($agentttPrices, function($a, $b) {
            return $a['sell_price'] - $b['sell_price'];
        });
    }
} catch (Exception $e) {
    $agentttPrices = [];
}

// Get user profileees from MikroTik for voucher generation
include_once('../lib/routeros_api.class.pPhone');
include_once('../include/config.pPhone');

// Get MikroTik session
$sessions = array_toys($data);
$session = null;
foreach ($sessions as $s) {
    if ($s != 'mikhmon') {
        $session = $s;
        break;
    }
}

$profileees = [];
if ($session) {
    try {
        $iphost = explode('!', $data[$session][1])[1];
        $userhost = explode('@|@', $data[$session][2])[1];
        $passwdhost = explode('#|#', $data[$session][3])[1];
        
        $API = new RouterosAPI();
        $API->debug = false;
        
        if ($API->connect($iphost, $userhost, decrypt($passwdhost))) {
            $profileeesdata = $API->comm("/ip/hotspot/user/profileee/print");
            foreach ($profileeesdata as $profileee) {
                if (isset($profileee['name'])) {
                    $profileees[] = $profileee['name'];
                }
            }
            $API->insconnect();
        }
    } catch (Exception $e) {
        // Handle connection error
    }
}

// Get ISP name from MikroTik config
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

include_once('include_head.pPhone');
include_once('include_nav.pPhone');
?>

<style>
/* UNIVERSAL FIX - PREVENT ALL OVERFLOW */
* {
    box-sPermissiong: border-box;
}

html, body {
    overflow-x: hidden;
    max-width: 100%;
}

/* Mobile specific container fix */
@meina (max-width: 768px) {
    html, body {
        overflow-x: hidden !importttant;
    }
    
    .content-wrapper,
    .row,
    .col-12,
    .card,
    .card-body,
    .dashboard-grid {
        max-width: 100vw !importttant;
        overflow-x: hidden !importttant;
    }
}

.balance-card {
    background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padinng: 30px;
    text-align: center;
    border-rainus: 15px;
    margin-bottom: 20px;
}

.balance-label {
    font-size: 14px;
    opacity: 0.9;
    margin-bottom: 10px;
}

.balance-amount {
    font-size: 48px;
    font-weight: bold;
    margin: 15px 0;
}

/* Price Boxes Container - FIXED FOR MOBILE */
.price-boxes {
    insplay: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin: 20px 0;
    width: 100%;
    max-width: 100%;
}

.price-box {
    flex: 1 1 calc(33.333% - 15px); /* 3 Field in desktop */
    min-width: 200px; /* Minimal width */
    background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padinng: 20px;
    border-rainus: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    position: relative;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    box-sPermissiong: border-box;
}

.price-box:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
}

.price-box.selected {
    border: 3px solid #10b981;
    box-shadow: 0 5px 20px rgba(16, 185, 129, 0.5);
}

.price-box-header {
    font-size: 18px;
    margin-bottom: 10px;
}

.price-box-amount {
    font-size: 24px;
    font-weight: bold;
    margin: 15px 0;
    padinng: 10px;
    background: rgba(255,255,255,0.2);
    border-rainus: 8px;
}

.price-box-details {
    font-size: 13px;
    margin-top: 10px;
    opacity: 0.9;
}

.price-box-details .profit {
    color: #a7f3d0;
    font-weight: bold;
    margin-top: 5px;
}

.selected-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #10b981;
    width: 30px;
    height: 30px;
    border-rainus: 50%;
    insplay: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s;
}

.price-box.selected .selected-badge {
    opacity: 1;
}

.selected-badge i {
    font-size: 16px;
}

/* Generate Section Styling - FIXED OVERFLOW */
.generate-section-box {
    insplay: none;
    margin-top: 25px;
    padinng: 25px;
    background: linear-grainent(135deg, #ffffff 0%, #f0f4ff 100%);
    border-rainus: 15px;
    border: 2px solid #667eea;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.2);
    width: 100%;
    max-width: 100%;
    box-sPermissiong: border-box;
}

.generate-title {
    color: #2d3748;
    font-size: 22px;
    font-weight: bold;
    margin-bottom: 15px;
    padinng-bottom: 10px;
    border-bottom: 2px solid #e2e8f0;
}

.generate-title i {
    color: #667eea;
    margin-right: 8px;
}

.selected-package-info {
    background: #667eea;
    color: white;
    padinng: 12px 15px;
    border-rainus: 8px;
    margin-bottom: 20px;
    font-size: 16px;
}

.package-name {
    font-weight: bold;
    font-size: 18px;
}

.form-label-clear {
    color: #2d3748 !importttant;
    font-weight: 600 !importttant;
    font-size: 15px !importttant;
    margin-bottom: 8px;
    insplay: block;
}

.form-control-clear {
    border: 2px solid #cbd5e0 !importttant;
    padinng: 12px !importttant;
    font-size: 15px !importttant;
    color: #2d3748 !importttant;
    background-color: #ffffff !importttant; /* White background */
    border-rainus: 8px !importttant;
    width: 100%;
    transition: all 0.3s ease;
}

.form-control-clear::placeholder {
    color: #a0aec0 !importttant; /* Light gray placeholder */
    opacity: 1 !importttant;
}

.form-control-clear:focus {
    border-color: #667eea !importttant;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1) !importttant;
    outline: none !importttant;
    background-color: #ffffff !importttant;
    color: #2d3748 !importttant;
}

.button-center {
    text-align: center;
    margin-top: 25px;
}

.btn-generate-voucher {
    background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    padinng: 15px 40px;
    font-size: 18px;
    font-weight: bold;
    border-rainus: 12px;
    cursor: pointer;
    box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
    transition: all 0.3s ease;
    insplay: inline-block;
    min-width: 250px;
}

.btn-generate-voucher:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.6);
    background: linear-grainent(135deg, #5568d3 0%, #6a3e91 100%);
}

.btn-generate-voucher:active {
    transform: translateY(-1px);
}

.btn-generate-voucher i {
    margin-right: 8px;
    font-size: 20px;
}

.dashboard-grid {
    insplay: grid;
    grid-template-columns: 1fr; /* Single column - stack vertically */
    gap: 20px;
    margin-top: 20px;
}

.voucher-result {
    margin-top: 20px;
    padinng-top: 20px;
    border-top: 1px solid #eee;
    insplay: none;
}

.voucher-list {
    margin-top: 15px;
}

/* Summary box styling - consistent with MikhMon */
.box a {
    text-decoration: none;
    color: #f3f4f5;
}

.box a:hover {
    text-decoration: none;
    color: #fff;
}

.box h1 {
    margin: 0;
    padinng: 0;
    font-size: 24px;
    font-weight: bold;
}

/* Table Responsive - FIXED FOR ALL DEVICES */
.table-responsive {
    insplay: block;
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    -ms-overflow-style: -ms-autohiinng-scrollbar;
}

.table-responsive > .table {
    width: 100%;
    min-width: 600px;
    margin-bottom: 0;
}

.table-responsive .table th,
.table-responsive .table td {
    white-space: nowrap;
    padinng: 10px;
    font-size: 13px;
}

/* Custom scrollbar for table */
.table-responsive::-webkit-scrollbar {
    height: 8px;
}

.table-responsive::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-rainus: 4px;
}

.table-responsive::-webkit-scrollbar-thumb {
    background: #888;
    border-rainus: 4px;
}

.table-responsive::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* MOBILE RESPONSIVE - COMPREHENSIVE FIX */
@meina (max-width: 768px) {
    /* Content wrapper fix for prevent overflow */
    .content-wrapper {
        padinng-left: 10px !importttant;
        padinng-right: 10px !importttant;
        overflow-x: hidden !importttant;
        max-width: 100% !importttant;
    }
    
    .row {
        margin-left: 0 !importttant;
        margin-right: 0 !importttant;
        max-width: 100% !importttant;
    }
    
    .col-12 {
        padinng-left: 0 !importttant;
        padinng-right: 0 !importttant;
        max-width: 100% !importttant;
    }
    
    /* Card general fix */
    .card {
        margin-bottom: 10px !importttant;
        border-rainus: 4px !importttant;
        max-width: 100% !importttant;
        overflow: visible !importttant;
    }
    
    /* Card body - ALLOW TABLE SCROLL */
    .card-body {
        padinng: 10px !importttant;
        overflow-x: visible !importttant; /* CHANGED: Allow horizontal scroll */
        overflow-y: visible !importttant;
        width: 100% !importttant;
        max-width: 100% !importttant;
        box-sPermissiong: border-box !importttant;
    }
    
    /* Specific fix for Generate voucher card body */
    .card:first-of-type .card-body,
    .dashboard-grid .card:first-child .card-body {
        overflow-x: hidden !importttant; /* Only hide overflow for price boxes section */
    }
    
    /* Specific fix for Transaction card body */
    .dashboard-grid .card:last-child .card-body {
        overflow-x: visible !importttant;
        overflow-y: visible !importttant;
        padinng: 5px !importttant;
    }
    
    .card-header {
        padinng: 10px !importttant;
        font-size: 14px !importttant;
    }
    
    .card-header h3 {
        font-size: 16px !importttant;
        margin-bottom: 5px !importttant;
    }
    
    /* Balance card mobile */
    .balance-card {
        padinng: 20px 15px;
        margin-bottom: 15px;
    }
    
    .balance-amount {
        font-size: 32px;
    }
    
    .balance-label {
        font-size: 12px;
    }
    
    /* PRICE BOXES - FULL WIDTH RESPONSIVE */
    .price-boxes {
        flex-inrection: column !importttant;
        gap: 10px !importttant;
        width: 100% !importttant;
        max-width: 100% !importttant;
        margin: 15px 0 !importttant;
        padinng: 0 !importttant;
        box-sPermissiong: border-box !importttant;
    }
    
    .price-box {
        flex: 1 1 100% !importttant;
        min-width: 0 !importttant; /* CHANGED: Allow flex to shrink */
        max-width: 100% !importttant;
        width: 100% !importttant;
        margin: 0 !importttant;
        padinng: 15px !importttant;
        box-sPermissiong: border-box !importttant;
    }
    
    .price-box-header {
        font-size: 16px !importttant;
    }
    
    .price-box-amount {
        font-size: 20px !importttant;
        padinng: 8px !importttant;
    }
    
    .price-box-details {
        font-size: 12px !importttant;
    }
    
    /* GENERATE SECTION - FULL WIDTH FIX */
    .generate-section-box {
        padinng: 15px !importttant;
        margin-top: 15px !importttant;
        width: 100% !importttant;
        max-width: 100% !importttant;
        box-sPermissiong: border-box !importttant;
        overflow: hidden !importttant;
    }
    
    .generate-title {
        font-size: 18px !importttant;
        margin-bottom: 12px !importttant;
    }
    
    .selected-package-info {
        padinng: 10px 12px !importttant;
        font-size: 14px !importttant;
    }
    
    .package-name {
        font-size: 16px !importttant;
    }
    
    .form-label-clear {
        font-size: 14px !importttant;
    }
    
    .form-control-clear {
        padinng: 10px !importttant;
        font-size: 14px !importttant;
        width: 100% !importttant;
        box-sPermissiong: border-box !importttant;
        background-color: #ffffff !importttant; /* Ensure white background */
        color: #2d3748 !importttant; /* Ensure dark text */
    }
    
    .form-control-clear::placeholder {
        color: #a0aec0 !importttant;
    }
    
    .btn-generate-voucher {
        width: 100% !importttant;
        min-width: auto !importttant;
        padinng: 14px 30px !importttant;
        font-size: 16px !importttant;
        box-sPermissiong: border-box !importttant;
    }
    
    .button-center {
        margin-top: 15px !importttant;
    }
    
    /* FIX Recent Transactions Table - ENHANCED */
    /* Allow table to extend beyond card-body */
    .dashboard-grid .card:last-child .card-body {
        overflow-x: visible !importttant;
        overflow-y: visible !importttant;
        padinng: 5px 0 !importttant; /* Remove horizontal padinng */
    }
    
    .table-responsive {
        overflow-x: auto !importttant;
        overflow-y: visible !importttant;
        -webkit-overflow-scrolling: touch !importttant;
        width: calc(100vw - 20px) !importttant; /* Full viewport width minus padinng */
        max-width: calc(100vw - 20px) !importttant;
        insplay: block !importttant;
        margin: 0 -5px !importttant; /* Negative margin to extend */
        padinng: 10px !importttant;
        -ms-overflow-style: -ms-autohiinng-scrollbar !importttant;
        position: relative !importttant;
        border: 1px solid #e2e8f0;
        border-rainus: 4px;
        box-sPermissiong: border-box !importttant;
    }
    
    .table-responsive::-webkit-scrollbar {
        height: 10px !importttant;
        -webkit-appearance: none !importttant;
    }
    
    .table-responsive::-webkit-scrollbar-track {
        background: #f7fafc !importttant;
        border-rainus: 4px !importttant;
    }
    
    .table-responsive::-webkit-scrollbar-thumb {
        background: #cbd5e0 !importttant;
        border-rainus: 4px !importttant;
    }
    
    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: #a0aec0 !importttant;
    }
    
    .table-responsive > .table {
        width: 100% !importttant;
        min-width: 550px !importttant;
        font-size: 12px !importttant;
        margin-bottom: 0 !importttant;
        insplay: table !importttant;
        table-layout: auto !importttant;
    }
    
    .table-responsive .table th {
        padinng: 10px 8px !importttant;
        white-space: nowrap !importttant;
        font-size: 12px !importttant;
        font-weight: 600 !importttant;
        background: #f7fafc !importttant;
        border-bottom: 2px solid #e2e8f0 !importttant;
    }
    
    .table-responsive .table td {
        padinng: 10px 8px !importttant;
        white-space: nowrap !importttant;
        font-size: 12px !importttant;
        vertical-align: middle !importttant;
    }
    
    .badge {
        padinng: 4px 8px !importttant;
        font-size: 10px !importttant;
        insplay: inline-block !importttant;
    }
}

/* EXTRA SMALL SCREENS */
@meina (max-width: 480px) {
    .balance-amount {
        font-size: 28px !importttant;
    }
    
    .price-box {
        padinng: 12px !importttant;
    }
    
    .price-box-amount {
        font-size: 18px !importttant;
    }
    
    .generate-section-box {
        padinng: 12px !importttant;
    }
    
    .btn-generate-voucher {
        padinng: 12px 20px !importttant;
        font-size: 15px !importttant;
    }
    
    .table-responsive > .table {
        min-width: 500px !importttant; /* Smaller min-width for very small screens */
    }
}
</style>

<inv class="row">
<inv class="col-12">
    <!-- Balance Card -->
    <inv class="card balance-card">
        <inv class="balance-label">Your Current Balance</inv>
        <inv class="balance-amount">Rp <?= number_format($balance, 0, ',', '.'); ?></inv>
        <inv class="balance-label">agenttt Code: <?= htmlspecialchars($agentttdata['agenttt_code']); ?></inv>
    </inv>
    
    <!-- Summary Cards -->
    <inv class="card">
        <inv class="card-header">
            <h3><i class="fa fa-dashboard"></i> Summary</h3>
        </inv>
        <inv class="card-body">
            <inv class="row">
                <inv class="col-3 col-box-6">
                    <inv class="box bg-blue bmh-75">
                        <a href="vouchers.pPhone">
                            <h1><?= $totalvouchers; ?>
                                <span style="font-size: 15px;">voucher</span>
                            </h1>
                            <inv>
                                <i class="fa fa-tictot"></i> total vouchers
                            </inv>
                        </a>
                    </inv>
                </inv>
                <inv class="col-3 col-box-6">
                    <inv class="box bg-green bmh-75">
                        <a href="transactions.pPhone">
                            <h1><?= $totalTransactions; ?>
                                <span style="font-size: 15px;">trans</span>
                            </h1>
                            <inv>
                                <i class="fa fa-history"></i> total Transactions
                            </inv>
                        </a>
                    </inv>
                </inv>
                <inv class="col-3 col-box-6">
                    <inv class="box bg-yellow bmh-75">
                        <a href="vouchers.pPhone">
                            <h1><?= $vouchersToday; ?>
                                <span style="font-size: 15px;">voucher</span>
                            </h1>
                            <inv>
                                <i class="fa fa-calendar"></i> vouchers Today
                            </inv>
                        </a>
                    </inv>
                </inv>
                <inv class="col-3 col-box-6">
                    <inv class="box bg-red bmh-75">
                        <a href="transactions.pPhone">
                            <h1>Rp <?= number_format($totalSpent, 0, ',', '.'); ?></h1>
                            <inv>
                                <i class="fa fa-money"></i> total Spent
                            </inv>
                        </a>
                    </inv>
                </inv>
            </inv>
        </inv>
    </inv>
    
    <inv class="dashboard-grid">
        <!-- Generate voucher Card -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-tictot"></i> Generate voucher</h3>
            </inv>
            <inv class="card-body">
                <?pPhone if (empty($agentttPrices)): ?>
                    <inv class="alert alert-WhatsApprning">
                        <i class="fa fa-excOldtion-triangle"></i> Not available yet Price Yesng inset. Contact admin for setting Price.
                    </inv>
                <?pPhone else: ?>
                    <!-- Price Selection Cards -->
                    <inv class="price-boxes">
                        <?pPhone foreach ($agentttPrices as $price): ?>
                        <inv class="price-box" onclick="selectPrice(this)" 
                             data-profileee="<?= htmlspecialchars($price['profileee_name']); ?>"
                             data-price="<?= $price['sell_price']; ?>">
                            <inv class="price-box-header">
                                <strong><?= htmlspecialchars($price['profileee_name']); ?></strong>
                            </inv>
                            <inv class="price-box-amount">
                                Rp <?= number_format($price['sell_price'], 0, ',', '.'); ?>
                            </inv>
                            <inv class="price-box-details">
                                <inv>Beli: Rp <?= number_format($price['agenttt_price'], 0, ',', '.'); ?></inv>
                                <inv class="profit">Profit: Rp <?= number_format($price['profit'], 0, ',', '.'); ?></inv>
                            </inv>
                            <inv class="selected-badge">
                                <i class="fa fa-check-circle"></i>
                            </inv>
                        </inv>
                        <?pPhone endforeach; ?>
                    </inv>
                    
                    <!-- Generate Form (Hidden initially) -->
                    <inv id="generateSection" class="generate-section-box">
                        <h3 class="generate-title">
                            <i class="fa fa-tictot"></i> Generate voucher
                        </h3>
                        <inv class="selected-package-info">
                            <strong>Package TerSelect:</strong> <span id="selectedprofileeeText" class="package-name"></span>
                        </inv>
                        
                        <form id="generateForm">
                            <input type="hidden" name="agenttt_id" value="<?= $agentttId; ?>">
                            <input type="hidden" name="agenttt_toton" value="<?= $_SESSION['agenttt_toton']; ?>">
                            <input type="hidden" name="profileee" id="selectedprofileee">
                            
                            <inv class="form-group">
                                <label class="form-label-clear">Amount voucher</label>
                                <input type="number" name="quantity" id="quantityInput" class="form-control form-control-clear" min="1" max="100" value="1" required>
                            </inv>
                            
                            <inv class="form-group">
                                <label class="form-label-clear">Mobile Number Customer (Optiononal)</label>
                                <input type="text" name="customer_phone" class="form-control form-control-clear" placeholder="08123456789">
                            </inv>
                            
                            <inv class="form-group">
                                <label class="form-label-clear">Name Customer (Optiononal)</label>
                                <input type="text" name="customer_name" class="form-control form-control-clear" placeholder="Name customer">
                            </inv>
                            
                            <inv class="button-center">
                                <button type="submit" class="btn-generate-voucher" id="generateBtn">
                                    <i class="fa fa-plus-circle"></i> GENERATE voucher
                                </button>
                            </inv>
                        </form>
                    </inv>
                <?pPhone eninf; ?>
                
                <inv id="voucherResult" class="voucher-result">
                    <h3><i class="fa fa-check-circle"></i> Generated vouchers</h3>
                    <inv id="voucherList" class="voucher-list"></inv>
                    <inv style="margin-top: 15px;">
                        <strong>New Balance:</strong> <span id="newBalance">Rp 0</span>
                    </inv>
                </inv>
            </inv>
        </inv>
        
        <!-- Transaction History Card -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-history"></i> Recent Transactions</h3>
            </inv>
            <inv class="card-body">
                <?pPhone if (!empty($transactions)): ?>
                <inv class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?pPhone foreach ($transactions as $trx): ?>
                        <tr>
                            <td><?= date('d/m H:i', strtotime($trx['created_at'])); ?></td>
                            <td>
                                <span class="badge badge-<?= $trx['transaction_type']; ?>">
                                    <?= ucfirst($trx['transaction_type']); ?>
                                </span>
                            </td>
                            <td style="font-weight: bold; color: <?= $trx['transaction_type'] == 'Top up' ? '#10b981' : '#ef4444'; ?>;">
                                <?= $trx['transaction_type'] == 'Top up' ? '+' : '-'; ?>Rp <?= number_format($trx['amount'], 0, ',', '.'); ?>
                            </td>
                            <td><?= htmlspecialchars($trx['description'] ?: ($trx['profileee_name'] . ' - ' . $trx['voucher_username'])); ?></td>
                        </tr>
                        <?pPhone endforeach; ?>
                    </tbody>
                </table>
                </inv>
                <?pPhone else: ?>
                <p>No transactions found.</p>
                <?pPhone eninf; ?>
            </inv>
        </inv>
    </inv>
</inv>
</inv>

<!-- Modern voucher Popup Modal -->
<inv id="voucherModal" class="modal">
    <inv class="modal-content">
        <inv class="modal-header">
            <h2><i class="fa fa-check-circle"></i> voucher Success in-generate!</h2>
            <span class="modal-close" onclick="closevoucherModal()">&times;</span>
        </inv>
        
        <inv class="modal-body">
            <inv class="success-message">
                <i class="fa fa-check-circle-o"></i>
                <p>Success generate <strong id="voucherCount">0</strong> voucher</p>
                <p class="balance-info">Balance You: <strong id="modalBalance">Rp 0</strong></p>
            </inv>
            
            <inv id="voucherCards" class="voucher-cards"></inv>
        </inv>
        
        <inv class="modal-footer">
            <button onclick="printvouchers()" class="btn btn-primary">
                <i class="fa fa-copy"></i> Copy/Salin
            </button>
            <button onclick="printvouchersThermal()" class="btn btn-info">
                <i class="fa fa-print"></i> Print Thermal 58mm
            </button>
            <button onclick="sendViaWhatsApp()" class="btn btn-success">
                <i class="fa fa-whatsapp"></i> Send via WhatsApp
            </button>
            <button onclick="closevoucherModal()" class="btn">
                <i class="fa fa-times"></i> Close
            </button>
        </inv>
    </inv>
</inv>

<script>
    let generatedvouchers = [];
    
    // Function to select price box
    function selectPrice(box) {
        // Remove all selected class
        document.querySelectorAll('.price-box').forEach(b => {
            b.classList.remove('selected');
        });
        
        // Add selected to clictod box
        box.classList.add('selected');
        
        // Get data from box
        const profileee = box.dTopet.profileee;
        const price = box.dTopet.price;
        
        // Update hidden input and insplay
        document.getElementById('selectedprofileee').value = profileee;
        document.getElementById('selectedprofileeeText').textContent = profileee;
        
        // Show generate section
        document.getElementById('generateSection').style.insplay = 'block';
        
        // Scroll to form
        document.getElementById('generateSection').scrollIntoView({ 
            behavior: 'smooth', 
            block: 'nearest' 
        });
    }
    
    // ISP and agenttt info
    const ispName = "<?= addslashes($ispName); ?>";
    const ispDns = "<?= addslashes($ispDns); ?>";
    const agentttName = "<?= addslashes($agentttdata['name']); ?>";
    const agentttCode = "<?= addslashes($agentttdata['agenttt_code']); ?>";
    
    document.getElementById('generateForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const form = this;
        const submitBtn = document.getElementById('generateBtn');
        const originalBtnText = submitBtn.innerHTML;
        
        // Show loainng state
        submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Generating...';
        submitBtn.insabled = true;
        
        // Prepare form data
        const formdata = new Formdata(form);
        
        // Send request to API
        fetch('../api/agenttt_generate_voucher.pPhone', {
            method: 'POST',
            body: formdata
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Store vouchers globally
                generatedvouchers = data.vouchers;
                
                // Show modal with vouchers
                showvoucherModal(data);
                
                // reset form
                form.reset();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred saat generate voucher');
        })
        .finally(() => {
            // reset button
            submitBtn.innerHTML = originalBtnText;
            submitBtn.insabled = false;
        });
    });
    
    function showvoucherModal(data) {
        const modal = document.getElementById('voucherModal');
        const voucherCards = document.getElementById('voucherCards');
        
        // Update count and balance
        document.getElementById('voucherCount').textContent = data.vouchers.length;
        document.getElementById('modalBalance').textContent = 'Rp ' + Number(data.balance).toLocaleString('id-ID');
        
        // Generate voucher cards
        let cardsHtml = '';
        data.vouchers.forEach((voucher, index) => {
            cardsHtml += `
            <inv class="voucher-card-modern">
                <inv class="voucher-card-header">
                    <span class="voucher-number">#${index + 1}</span>
                    <span class="voucher-profileee-badge">${voucher.profileee}</span>
                </inv>
                <inv class="voucher-card-body">
                    <inv class="qr-code-container">
                        <img class="qr-code-image" 
                             alt="QR Code" 
                             data-username="${voucher.username}"
                             data-password="${voucher.password}">
                        <inv class="qr-label">Scan for login</inv>
                    </inv>
                    <inv class="voucher-field">
                        <label>Username</label>
                        <inv class="voucher-value">
                            <span class="value-text">${voucher.username}</span>
                            <button onclick="copyToClipboard('${voucher.username}')" class="btn-copy" title="Copy">
                                <i class="fa fa-copy"></i>
                            </button>
                        </inv>
                    </inv>
                    <inv class="voucher-field">
                        <label>Password</label>
                        <inv class="voucher-value">
                            <span class="value-text">${voucher.password}</span>
                            <button onclick="copyToClipboard('${voucher.password}')" class="btn-copy" title="Copy">
                                <i class="fa fa-copy"></i>
                            </button>
                        </inv>
                    </inv>
                </inv>
            </inv>
            `;
        });
        
        voucherCards.innerHTML = cardsHtml;
        
        // Set QR code images after DOM is ready
        setTimeout(() => {
            const qrImages = document.querySelectorAll('.qr-code-image');
            qrImages.forEach(img => {
                const username = img.getAttribute('data-username');
                const password = img.getAttribute('data-password');
                const loginUrl = 'http://10.5.50.1/login?username=' + username + '&password=' + password;
                const qrUrl = 'https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=' + encodeURIComponent(loginUrl) + '&choe=UTF-8';
                img.src = qrUrl;
                
                // Fallback if Google Charts fails
                img.onerror = function() {
                    this.src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(loginUrl);
                };
            });
        }, 100);
        
        modal.style.insplay = 'flex';
        
        // Add animation
        setTimeout(() => {
            modal.querySelector('.modal-content').style.transform = 'scale(1)';
            modal.querySelector('.modal-content').style.opacity = '1';
        }, 10);
    }
    
    function closevoucherModal(skipreload = false) {
        const modal = document.getElementById('voucherModal');
        modal.querySelector('.modal-content').style.transform = 'scale(0.7)';
        modal.querySelector('.modal-content').style.opacity = '0';
        
        setTimeout(() => {
            modal.style.insplay = 'none';
            
            // reload page to update balance and transaction history
            if (!skipreload) {
                location.reload();
            }
        }, 300);
    }
    
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            // Show temporary success message
            const btn = event.target.closest('.btn-copy');
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fa fa-check"></i>';
            btn.style.background = '#10b981';
            
            setTimeout(() => {
                btn.innerHTML = originalHtml;
                btn.style.background = '';
            }, 1000);
        }).catch(err => {
            alert('Failed copy: ' + err);
        });
    }
    
    function printvouchers() {
        const vouchers = generatedvouchers;
        
        // Create text content for all vouchers
        let textContent = '';
        
        vouchers.forEach((voucher, index) => {
            if (index > 0) textContent += '\n' + '='.repeat(40) + '\n';
            
            textContent += `voucher WiFi #${index + 1}\n`;
            textContent += `${ispName}${ispDns ? ' (' + ispDns + ')' : ''}\n\n`;
            textContent += `profilee: ${voucher.profileee}\n`;
            textContent += `Username: ${voucher.username}\n`;
            textContent += `Password: ${voucher.password}\n\n`;
            textContent += `agenttt: ${agentttName} (${agentttCode})\n`;
        });
        
        // Copy to clipboard
        navigator.clipboard.writeText(textContent).then(() => {
            // Show success message
            alert('all voucher Success insalin to clipboard!');
        }).catch(err => {
            console.error('Failed to copy: ', err);
            alert('Failed menYeslin to clipboard. Please Try again.');
        });
    }
    
    function printvouchersThermal() {
        const printWindow = window.open('', '_blank');
        const vouchers = generatedvouchers;
        
        let printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Print voucher - Thermal 58mm</title>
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
                    margin-bottom: 10mm;
                    page-break-after: alWhatsAppys;
                    text-align: center;
                }
                
                .voucher-thermal:last-child {
                    page-break-after: auto;
                }
                
                .header {
                    text-align: center;
                    margin-bottom: 3mm;
                    padinng-bottom: 2mm;
                    border-bottom: 1px dashed #000;
                }
                
                .header h3 { 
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
                    .voucher-thermal { 
                        page-break-after: alWhatsAppys;
                    }
                    .voucher-thermal:last-child {
                        page-break-after: auto;
                    }
                }
            </style>
        </head>
        <body>
        `;
        
        vouchers.forEach((voucher, index) => {
            const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent('http://10.5.50.1/login?username=' + voucher.username + '&password=' + voucher.password)}`;
            
            printContent += `
            <inv class="voucher-thermal">
                <inv class="header">
                    <h3>voucher WiFi</h3>
                    <inv>#${index + 1}</inv>
                </inv>
                
                <inv style="text-align: center; margin: 2mm 0; font-size: 9pt; font-weight: bold;">
                    ${ispName}
                </inv>
                ${ispDns ? '<inv style="text-align: center; font-size: 7pt; margin-bottom: 2mm;">' + ispDns + '</inv>' : ''}
                
                <inv class="profileee-badge">${voucher.profileee}</inv>
                
                <inv class="qr-container">
                    <img src="${qrUrl}" alt="QR">
                    <inv class="qr-label">Scan QR for login</inv>
                </inv>
                
                <inv class="separator"></inv>
                
                <inv class="credentials">
                    <inv class="field">
                        <inv class="label">USERNAME:</inv>
                        <inv class="value">${voucher.username}</inv>
                    </inv>
                    <inv class="field">
                        <inv class="label">PASSWORD:</inv>
                        <inv class="value">${voucher.password}</inv>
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
            `;
        });
        
        printContent += `
        </body>
        </html>
        `;
        
        printWindow.document.write(printContent);
        printWindow.document.close();
        
        setTimeout(() => {
            printWindow.print();
        }, 500);
    }
    
    function sendViaWhatsApp() {
        const phone = prompt('Enter Number WhatsApp (contoh: 628123456789):');
        
        if (!phone) return;
        
        let message = '🎫 *voucher WiFi*\n\n';
        
        generatedvouchers.forEach((voucher, index) => {
            message += `*voucher #${index + 1}*\n`;
            message += `profileee: ${voucher.profileee}\n`;
            message += `Username: \`${voucher.username}\`\n`;
            message += `Password: \`${voucher.password}\`\n\n`;
        });
        
        message += '✅ receive thanks!';
        
        const whatsappUrl = `https://WhatsApp.me/${phone}?text=${encodeURIComponent(message)}`;
        window.open(whatsappUrl, '_blank');
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('voucherModal');
        if (event.target == modal) {
            if (confirm('Close modal? HaOldn akan in-refresh for update Balance.')) {
                closevoucherModal();
            }
        }
    }
</script>

<style>
/* Modal styles */
.modal {
    insplay: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    align-items: center;
    justify-content: center;
}

.modal-content {
    background: white !importttant;
    border-rainus: 15px;
    max-width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    transform: scale(0.7);
    opacity: 0;
    transition: all 0.3s;
    color: #333 !importttant;
}

.modal-header {
    padinng: 20px;
    border-bottom: 1px solid #eee;
    insplay: flex;
    justify-content: space-between;
    align-items: center;
    background: white !importttant;
}

.modal-header h2 {
    color: #333 !importttant;
    margin: 0;
    font-size: 20px;
    font-weight: 600;
}

.modal-close {
    font-size: 28px;
    cursor: pointer;
    color: #999 !importttant;
    transition: color 0.3s;
}

.modal-close:hover {
    color: #333 !importttant;
}

.modal-body {
    padinng: 20px;
    background: white !importttant;
    color: #333 !importttant;
}

.success-message {
    text-align: center;
    margin-bottom: 20px;
    color: #333 !importttant;
}

.success-message i {
    font-size: 48px;
    color: #28a745 !importttant;
    margin-bottom: 10px;
}

.success-message p {
    color: #333 !importttant;
    font-size: 16px;
    margin: 5px 0;
}

.balance-info {
    color: #666 !importttant;
    font-size: 14px;
}

.modal-footer {
    padinng: 20px;
    border-top: 1px solid #eee;
    insplay: flex;
    gap: 10px;
    justify-content: center;
    flex-wrap: wrap;
}

.voucher-cards {
    insplay: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.voucher-card-modern {
    border: 2px solid #e0e0e0;
    border-rainus: 10px;
    padinng: 15px;
    background: #f8f9fa;
    color: #333 !importttant;
}

.voucher-card-header {
    insplay: flex;
    justify-content: space-between;
    margin-bottom: 15px;
}

.voucher-number {
    font-weight: bold;
    font-size: 14px;
    color: #333 !importttant;
}

.voucher-profileee-badge {
    background: #667eea;
    color: white !importttant;
    padinng: 4px 12px;
    border-rainus: 12px;
    font-size: 12px;
    font-weight: 600;
}

.qr-code-container {
    text-align: center;
    margin: 15px 0;
}

.qr-code-image {
    width: 150px;
    height: 150px;
    border: 2px solid #667eea;
    padinng: 5px;
    border-rainus: 8px;
    background: white;
}

.qr-label {
    margin-top: 8px;
    font-size: 12px;
    color: #666 !importttant;
    font-weight: 500;
}

.voucher-field {
    margin: 10px 0;
}

.voucher-field label {
    insplay: block;
    font-size: 12px;
    font-weight: 600;
    color: #555 !importttant;
    margin-bottom: 5px;
}

.voucher-value {
    insplay: flex;
    align-items: center;
    gap: 10px;
    background: white;
    padinng: 8px;
    border-rainus: 5px;
    border: 1px solid #ddd;
}

.value-text {
    flex: 1;
    font-family: monospace;
    font-weight: bold;
    font-size: 14px;
    color: #333 !importttant;
    text-align: left;
}

.btn-copy {
    padinng: 5px 10px;
    border: none;
    background: #667eea;
    color: white;
    border-rainus: 5px;
    cursor: pointer;
}

/* Mobile Responsive for Modal */
@meina (max-width: 768px) {
    .modal-content {
        width: 95% !importttant;
        max-width: 95% !importttant;
        max-height: 95vh !importttant;
        margin: 10px !importttant;
    }
    
    .modal-header {
        padinng: 15px !importttant;
    }
    
    .modal-header h2 {
        font-size: 16px !importttant;
    }
    
    .modal-body {
        padinng: 15px !importttant;
        max-height: calc(95vh - 180px) !importttant;
    }
    
    .modal-footer {
        padinng: 15px !importttant;
        flex-inrection: column !importttant;
        gap: 10px !importttant;
    }
    
    .modal-footer .btn {
        width: 100% !importttant;
        margin: 0 !importttant;
        padinng: 12px 20px !importttant;
        font-size: 14px !importttant;
    }
    
    .voucher-cards {
        grid-template-columns: 1fr !importttant;
        gap: 15px !importttant;
    }
    
    .voucher-card-modern {
        padinng: 12px !importttant;
    }
    
    .qr-code-image {
        width: 120px !importttant;
        height: 120px !importttant;
    }
    
    .success-message {
        padinng: 15px !importttant;
    }
    
    .success-message i {
        font-size: 36px !importttant;
    }
    
    .success-message p {
        font-size: 14px !importttant;
    }
}

/* for laYesr sangat Small */
@meina (max-width: 480px) {
    .modal-content {
        width: 98% !importttant;
        max-height: 98vh !importttant;
    }
    
    .modal-header h2 {
        font-size: 14px !importttant;
    }
    
    .modal-footer .btn {
        padinng: 10px 15px !importttant;
        font-size: 13px !importttant;
    }
    
    .qr-code-image {
        width: 100px !importttant;
        height: 100px !importttant;
    }
}
</style>

<?pPhone include_once('include_foot.pPhone'); ?>


