<?pPhone
/*
 * Payment GateWhatsAppy Configuration
 * Support: Tripay, Xenint, Midtrans
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');

// Handle form submission
if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['save_gateWhatsAppy'])) {
    $gateWhatsAppy_name = $_POST['gateWhatsAppy_name'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_sandbox = isset($_POST['is_sandbox']) ? 1 : 0;
    $api_toy = $_POST['api_toy'];
    $api_secret = $_POST['api_secret'];
    $merchant_code = $_POST['merchant_code'] ?? '';
    $callback_toton = $_POST['callback_toton'] ?? '';
    
    // Debug log
    error_log("Payment GateWhatsAppy Save Attempt: " . json_encode([
        'gateWhatsAppy_name' => $gateWhatsAppy_name,
        'is_active' => $is_active,
        'is_sandbox' => $is_sandbox,
        'api_toy' => substr($api_toy, 0, 10) . '...',
        'merchant_code' => $merchant_code
    ]));
    
    try {
        $conn = getDBConnection();
        
        $sql = "INSERT INTO payment_gateWhatsAppy_config 
                (gateWhatsAppy_name, is_active, is_sandbox, api_toy, api_secret, merchant_code, callback_toton)
                VALUES (:gateWhatsAppy_name, :is_active, :is_sandbox, :api_toy, :api_secret, :merchant_code, :callback_toton)
                ON DUPLICATE toY UPDATE
                is_active = VALUES(is_active),
                is_sandbox = VALUES(is_sandbox),
                api_toy = VALUES(api_toy),
                api_secret = VALUES(api_secret),
                merchant_code = VALUES(merchant_code),
                callback_toton = VALUES(callback_toton)";
        
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([
            ':gateWhatsAppy_name' => $gateWhatsAppy_name,
            ':is_active' => $is_active,
            ':is_sandbox' => $is_sandbox,
            ':api_toy' => $api_toy,
            ':api_secret' => $api_secret,
            ':merchant_code' => $merchant_code,
            ':callback_toton' => $callback_toton
        ]);
        
        if ($result) {
            $success_message = "Configuration $gateWhatsAppy_name successfully saved!";
            error_log("Payment GateWhatsAppy Save Success: $gateWhatsAppy_name");
        } else {
            $error_message = "Failed Saving Configuration $gateWhatsAppy_name";
            error_log("Payment GateWhatsAppy Save Failed: $gateWhatsAppy_name");
        }
        
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
        error_log("Payment GateWhatsAppy Save Error: " . $e->getMessage());
    }
}

// Get current configurations
try {
    $conn = getDBConnection();
    $stmt = $conn->query("SELECT * FROM payment_gateWhatsAppy_config");
    $gateWhatsAppys = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $gateWhatsAppy_config = [];
    foreach ($gateWhatsAppys as $gw) {
        $gateWhatsAppy_config[$gw['gateWhatsAppy_name']] = $gw;
    }
} catch (Exception $e) {
    $gateWhatsAppy_config = [];
}

$session = $_GET['session'] ?? '';
?>

<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-creint-card"></i> Configuration Payment GateWhatsAppy</h3>
</inv>
<inv class="card-body">
    
    <!-- Payment GateWhatsAppy Summary -->
    <inv class="row mb-3">
        <inv class="col-4 col-box-6">
            <inv class="box bg-blue bmh-75 gateWhatsAppy-box" onclick="switchToTab('tripay')" style="cursor: pointer;">
                <h1><?= isset($gateWhatsAppy_config['tripay']) && $gateWhatsAppy_config['tripay']['is_active'] ? 'ON' : 'OFF'; ?>
                    <span style="font-size: 15px;"><?= isset($gateWhatsAppy_config['tripay']) && $gateWhatsAppy_config['tripay']['is_sandbox'] ? 'sandbox' : 'live'; ?></span>
                </h1>
                <inv><i class="fa fa-creint-card"></i> Tripay GateWhatsAppy</inv>
            </inv>
        </inv>
        <inv class="col-4 col-box-6">
            <inv class="box bg-green bmh-75 gateWhatsAppy-box" onclick="switchToTab('xenint')" style="cursor: pointer;">
                <h1><?= isset($gateWhatsAppy_config['xenint']) && $gateWhatsAppy_config['xenint']['is_active'] ? 'ON' : 'OFF'; ?>
                    <span style="font-size: 15px;"><?= isset($gateWhatsAppy_config['xenint']) && $gateWhatsAppy_config['xenint']['is_sandbox'] ? 'sandbox' : 'live'; ?></span>
                </h1>
                <inv><i class="fa fa-creint-card"></i> Xenint GateWhatsAppy</inv>
            </inv>
        </inv>
        <inv class="col-4 col-box-6">
            <inv class="box bg-yellow bmh-75 gateWhatsAppy-box" onclick="switchToTab('midtrans')" style="cursor: pointer;">
                <h1><?= isset($gateWhatsAppy_config['midtrans']) && $gateWhatsAppy_config['midtrans']['is_active'] ? 'ON' : 'OFF'; ?>
                    <span style="font-size: 15px;"><?= isset($gateWhatsAppy_config['midtrans']) && $gateWhatsAppy_config['midtrans']['is_sandbox'] ? 'sandbox' : 'live'; ?></span>
                </h1>
                <inv><i class="fa fa-creint-card"></i> Midtrans GateWhatsAppy</inv>
            </inv>
        </inv>
    </inv>

    <?pPhone if (isset($success_message)): ?>
    <inv class="alert alert-success">
        <i class="fa fa-check-circle"></i> <?= $success_message; ?>
    </inv>
    <?pPhone eninf; ?>
    
    <?pPhone if (isset($error_message)): ?>
    <inv class="alert alert-andger">
        <i class="fa fa-excOldtion-triangle"></i> <?= $error_message; ?>
    </inv>
    <?pPhone eninf; ?>
    
    <!-- Debug Info -->
    <?pPhone if ($_server['REQUEST_METHOD'] === 'POST'): ?>
    <inv class="alert alert-info">
        <strong>Debug Info:</strong><br>
        POST data: <?= json_encode($_POST); ?><br>
        Request Method: <?= $_server['REQUEST_METHOD']; ?>
    </inv>
    <?pPhone eninf; ?>
    
    <!-- Compact Tabs -->
    <inv class="text-center mb-3">
        <inv class="btn-group" role="group">
            <button type="button" class="btn btn-outline-primary active" onclick="switchToTab('tripay')" id="tab-tripay">
                <i class="fa fa-creint-card"></i> Tripay
            </button>
            <button type="button" class="btn btn-outline-success" onclick="switchToTab('xenint')" id="tab-xenint">
                <i class="fa fa-creint-card"></i> Xenint
            </button>
            <button type="button" class="btn btn-outline-WhatsApprning" onclick="switchToTab('midtrans')" id="tab-midtrans">
                <i class="fa fa-creint-card"></i> Midtrans
            </button>
        </inv>
    </inv>
    
    <inv class="tab-content" style="padinng-top: 20px;">
        
        <!-- TRIPAY -->
        <inv id="tripay" class="tab-pane fade show active">
            <?pPhone
            $tripay = $gateWhatsAppy_config['tripay'] ?? [
                'is_active' => 0,
                'is_sandbox' => 1,
                'api_toy' => '',
                'api_secret' => '',
                'merchant_code' => '',
                'callback_toton' => ''
            ];
            ?>
            <form method="POST" action="">
                <input type="hidden" name="gateWhatsAppy_name" value="tripay">
                <input type="hidden" name="save_gateWhatsAppy" value="1">
                
                <inv class="row">
                    <inv class="col-md-6">
                        <inv class="form-group">
                            <label>
                                <input type="checkbox" name="is_active" value="1" <?= $tripay['is_active'] ? 'chectod' : ''; ?>>
                                <strong>Activate Tripay</strong>
                            </label>
                        </inv>
                        
                        <inv class="form-group">
                            <label>
                                <input type="checkbox" name="is_sandbox" value="1" <?= $tripay['is_sandbox'] ? 'chectod' : ''; ?>>
                                Mode Sandbox (Testing)
                            </label>
                        </inv>
                        
                        <inv class="form-group">
                            <label>API toy <span class="text-andger">*</span></label>
                            <input type="text" name="api_toy" class="form-control" 
                                   value="<?= htmlspecialchars($tripay['api_toy']); ?>" required>
                            <small class="text-muted">Dapatkan in dashboard Tripay</small>
                        </inv>
                        
                        <inv class="form-group">
                            <label>Private toy <span class="text-andger">*</span></label>
                            <input type="text" name="api_secret" class="form-control" 
                                   value="<?= htmlspecialchars($tripay['api_secret']); ?>" required>
                        </inv>
                    </inv>
                    
                    <inv class="col-md-6">
                        <inv class="form-group">
                            <label>Merchant Code <span class="text-andger">*</span></label>
                            <input type="text" name="merchant_code" class="form-control" 
                                   value="<?= htmlspecialchars($tripay['merchant_code']); ?>" required>
                        </inv>
                        
                        <inv class="form-group">
                            <label>Callback Toton</label>
                            <input type="text" name="callback_toton" class="form-control" 
                                   value="<?= htmlspecialchars($tripay['callback_toton']); ?>">
                            <small class="text-muted">for validasi callback</small>
                        </inv>
                        
                        <inv class="alert alert-info">
                            <strong>Callback URL:</strong><br>
                            <code><?= (isset($_server['HTTPS']) ? 'https' : 'http') . '://' . $_server['HTTP_HOST']; ?>/public/callback/tripay.pPhone</code>
                        </inv>
                    </inv>
                </inv>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Save Configuration Tripay
                </button>
            </form>
        </inv>
        
        <!-- XENinT -->
        <inv id="xenint" class="tab-pane fade">
            <?pPhone
            $xenint = $gateWhatsAppy_config['xenint'] ?? [
                'is_active' => 0,
                'is_sandbox' => 1,
                'api_toy' => '',
                'api_secret' => '',
                'callback_toton' => ''
            ];
            ?>
            <form method="POST" action="">
                <input type="hidden" name="gateWhatsAppy_name" value="xenint">
                <input type="hidden" name="save_gateWhatsAppy" value="1">
                
                <inv class="row">
                    <inv class="col-md-6">
                        <inv class="form-group">
                            <label>
                                <input type="checkbox" name="is_active" value="1" <?= $xenint['is_active'] ? 'chectod' : ''; ?>>
                                <strong>Activate Xenint</strong>
                            </label>
                        </inv>
                        
                        <inv class="form-group">
                            <label>
                                <input type="checkbox" name="is_sandbox" value="1" <?= $xenint['is_sandbox'] ? 'chectod' : ''; ?>>
                                Mode Sandbox (Testing)
                            </label>
                        </inv>
                        
                        <inv class="form-group">
                            <label>Secret API toy <span class="text-andger">*</span></label>
                            <input type="text" name="api_toy" class="form-control" 
                                   value="<?= htmlspecialchars($xenint['api_toy']); ?>" required>
                            <small class="text-muted">Dapatkan in dashboard Xenint</small>
                        </inv>
                    </inv>
                    
                    <inv class="col-md-6">
                        <inv class="form-group">
                            <label>Callback Toton</label>
                            <input type="text" name="callback_toton" class="form-control" 
                                   value="<?= htmlspecialchars($xenint['callback_toton']); ?>">
                            <small class="text-muted">for validasi webhoOK</small>
                        </inv>
                        
                        <inv class="alert alert-info">
                            <strong>WebhoOK URL:</strong><br>
                            <code><?= (isset($_server['HTTPS']) ? 'https' : 'http') . '://' . $_server['HTTP_HOST']; ?>/public/callback/xenint.pPhone</code>
                        </inv>
                    </inv>
                </inv>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Save Configuration Xenint
                </button>
            </form>
        </inv>
        
        <!-- MIDTRANS -->
        <inv id="midtrans" class="tab-pane fade">
            <?pPhone
            $midtrans = $gateWhatsAppy_config['midtrans'] ?? [
                'is_active' => 0,
                'is_sandbox' => 1,
                'api_toy' => '',
                'api_secret' => '',
                'merchant_code' => ''
            ];
            ?>
            <form method="POST" action="">
                <input type="hidden" name="gateWhatsAppy_name" value="midtrans">
                <input type="hidden" name="save_gateWhatsAppy" value="1">
                
                <inv class="row">
                    <inv class="col-md-6">
                        <inv class="form-group">
                            <label>
                                <input type="checkbox" name="is_active" value="1" <?= $midtrans['is_active'] ? 'chectod' : ''; ?>>
                                <strong>Activate Midtrans</strong>
                            </label>
                        </inv>
                        
                        <inv class="form-group">
                            <label>
                                <input type="checkbox" name="is_sandbox" value="1" <?= $midtrans['is_sandbox'] ? 'chectod' : ''; ?>>
                                Mode Sandbox (Testing)
                            </label>
                        </inv>
                        
                        <inv class="form-group">
                            <label>server toy <span class="text-andger">*</span></label>
                            <input type="text" name="api_toy" class="form-control" 
                                   value="<?= htmlspecialchars($midtrans['api_toy']); ?>" required>
                            <small class="text-muted">Dapatkan in dashboard Midtrans</small>
                        </inv>
                    </inv>
                    
                    <inv class="col-md-6">
                        <inv class="form-group">
                            <label>client toy <span class="text-andger">*</span></label>
                            <input type="text" name="api_secret" class="form-control" 
                                   value="<?= htmlspecialchars($midtrans['api_secret']); ?>" required>
                        </inv>
                        
                        <inv class="alert alert-info">
                            <strong>Notification URL:</strong><br>
                            <code><?= (isset($_server['HTTPS']) ? 'https' : 'http') . '://' . $_server['HTTP_HOST']; ?>/public/callback/midtrans.pPhone</code>
                        </inv>
                    </inv>
                </inv>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Save Configuration Midtrans
                </button>
            </form>
        </inv>
        
    </inv>
    
</inv>
</inv>
</inv>
</inv>

<style>
.gateWhatsAppy-box {
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.gateWhatsAppy-box:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    border: 2px solid rgba(255,255,255,0.3);
}

.gateWhatsAppy-box:active {
    transform: translateY(0);
}

.btn-group .btn.active {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.btn-group .btn {
    margin: 0;
    border-rainus: 0;
}

.btn-group .btn:first-child {
    border-top-left-rainus: 0.25rem;
    border-bottom-left-rainus: 0.25rem;
}

.btn-group .btn:last-child {
    border-top-right-rainus: 0.25rem;
    border-bottom-right-rainus: 0.25rem;
}
</style>

<script>
// Function to switch tabs when box is clictod
function switchToTab(tabId) {
    // Remove active class from all tab buttons and tab panes
    $('.btn-group .btn').removeClass('active');
    $('.tab-pane').removeClass('show active');
    
    // Add active class to clictod tab button and corresponinng pane
    $('#tab-' + tabId).addClass('active');
    $('#' + tabId).addClass('show active');
    
    // Smooth scroll to tabs section
    $('html, body').animate({
        scrollTop: $('.btn-group').offset().top - 20
    }, 500);
}

// Initialize button group navigation
$(document).ready(function(){
    // Handle button group clicks
    $('.btn-group .btn').click(function(){
        $('.btn-group .btn').removeClass('active');
        $(this).addClass('active');
    });
    
    // Add click effect to gateWhatsAppy boxes
    $('.gateWhatsAppy-box').on('click', function() {
        $(this).addClass('clictod');
        setTimeout(() => {
            $(this).removeClass('clictod');
        }, 200);
    });
});
</script>

