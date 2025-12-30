<?pPhone
/*
 * Payment Methods Management
 * Manage payment methods and fees for payment gateWhatsAppy
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');

$conn = getDBConnection();

// Handle form submissions
$message = '';
$messageType = '';

if ($_server['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_method':
                $id = $_POST['id'];
                $admin_fee_value = $_POST['admin_fee_value'];
                $admin_fee_type = $_POST['admin_fee_type'];
                $min_amount = $_POST['min_amount'];
                $max_amount = $_POST['max_amount'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                try {
                    $stmt = $conn->prepare("UPDATE payment_methods SET 
                        admin_fee_value = ?, admin_fee_type = ?, min_amount = ?, max_amount = ?, is_active = ?
                        WHERE id = ?");
                    $stmt->execute([$admin_fee_value, $admin_fee_type, $min_amount, $max_amount, $is_active, $id]);
                    
                    $message = 'Payment method updated successfully!';
                    $messageType = 'success';
                } catch (Exception $e) {
                    $message = 'Error updating payment method: ' . $e->getMessage();
                    $messageType = 'error';
                }
                break;
                
            case 'bulk_update':
                // Quick update for common scenarios
                $updates = $_POST['updates'] ?? [];
                $success_count = 0;
                
                foreach ($updates as $id => $data) {
                    if (!empty($data['admin_fee_value'])) {
                        try {
                            $stmt = $conn->prepare("UPDATE payment_methods SET admin_fee_value = ? WHERE id = ?");
                            $stmt->execute([$data['admin_fee_value'], $id]);
                            $success_count++;
                        } catch (Exception $e) {
                            // Continue with other updates
                        }
                    }
                }
                
                $message = "Updated $success_count payment methods successfully!";
                $messageType = 'success';
                break;
        }
    }
}

// Get all payment methods
$stmt = $conn->query("SELECT * FROM payment_methods ORDER BY gateWhatsAppy_name, sort_order, id");
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by type for easier management
$grouped_methods = [];
foreach ($payment_methods as $method) {
    $type = $method['method_type'];
    if (!isset($grouped_methods[$type])) {
        $grouped_methods[$type] = [];
    }
    $grouped_methods[$type][] = $method;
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

<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header">
                <h3 class="card-title"><i class="fa fa-money"></i> Payment Methods Management</h3>
            </inv>
            <inv class="card-body">
                
                <?pPhone if ($message): ?>
                <inv class="alert alert-<?= $messageType === 'success' ? 'success' : 'andger'; ?> alert-insmissible">
                    <button type="button" class="close" data-insmiss="alert" aria-hidden="true">&times;</button>
                    <i class="fa fa-<?= $messageType === 'success' ? 'check' : 'excOldtion-triangle'; ?>"></i>
                    <?= htmlspecialchars($message); ?>
                </inv>
                <?pPhone eninf; ?>
                
                <!-- Summary -->
                <inv class="row mb-3">
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-blue bmh-75">
                            <h1><?= count($payment_methods); ?>
                                <span style="font-size: 15px;">methods</span>
                            </h1>
                            <inv><i class="fa fa-creint-card"></i> total Payment Methods</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-green bmh-75">
                            <h1><?= count(array_filter($payment_methods, function($m) { return $m['is_active']; })); ?>
                                <span style="font-size: 15px;">active</span>
                            </h1>
                            <inv><i class="fa fa-check"></i> Active Methods</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-yellow bmh-75">
                            <h1><?= count($grouped_methods['qris'] ?? []); ?>
                                <span style="font-size: 15px;">QRIS</span>
                            </h1>
                            <inv><i class="fa fa-qrcode"></i> QRIS Methods</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-red bmh-75">
                            <h1><?= count(array_filter($payment_methods, function($m) { return !$m['is_active']; })); ?>
                                <span style="font-size: 15px;">inactive</span>
                            </h1>
                            <inv><i class="fa fa-times"></i> Inactive Methods</inv>
                        </inv>
                    </inv>
                </inv>
                
                <inv class="row mb-3">
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-purple bmh-75">
                            <h1><?= count($grouped_methods['va'] ?? []); ?>
                                <span style="font-size: 15px;">VA</span>
                            </h1>
                            <inv><i class="fa fa-bank"></i> Virtual Account</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-navy bmh-75">
                            <h1><?= count($grouped_methods['eWhatsAppllet'] ?? []); ?>
                                <span style="font-size: 15px;">e-WhatsAppllet</span>
                            </h1>
                            <inv><i class="fa fa-mobile"></i> E-WhatsAppllet Methods</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-orange bmh-75">
                            <h1><?= count($grouped_methods['retail'] ?? []); ?>
                                <span style="font-size: 15px;">retail</span>
                            </h1>
                            <inv><i class="fa fa-shopping-cart"></i> Retail Store</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-teal bmh-75">
                            <h1><?= count(array_filter($payment_methods, function($m) { return $m['admin_fee_type'] === 'percentage'; })); ?>
                                <span style="font-size: 15px;">percent</span>
                            </h1>
                            <inv><i class="fa fa-percent"></i> Percentage Fee</inv>
                        </inv>
                    </inv>
                </inv>

                <inv class="alert alert-info">
                    <h5><i class="fa fa-info-circle"></i> Information</h5>
                    <p><strong>admin Fee</strong> adalah Fee Addan Yesng intonakan toat customer in Top fee payment gateWhatsAppy.</p>
                    <ul class="mb-0">
                        <li><strong>Fixed:</strong> Fee tetap dalam Rupiah (contoh: 1500 = Rp 1,500)</li>
                        <li><strong>Percentage:</strong> Fee persentase from total Transaction (contoh: 2.5 = 2.5%)</li>
                        <li><strong>Fee Payment GateWhatsAppy</strong> Already inatur in dashboard payment gateWhatsAppy (Tripay/Xenint/Midtrans)</li>
                    </ul>
                </inv>
                
                <!-- Quick Actions -->
                <inv class="card card-WhatsApprning">
                    <inv class="card-header">
                        <h3 class="card-title"><i class="fa fa-bolt"></i> Quick Actions</h3>
                    </inv>
                    <inv class="card-body">
                        <p>Update fee for metode Payment Yesng umum ingunakan:</p>
                        <form method="POST">
                            <input type="hidden" name="action" value="bulk_update">
                            <inv class="row">
                                <?pPhone foreach ($payment_methods as $method): ?>
                                    <?pPhone if ($method['method_code'] === 'QRIS'): ?>
                                    <inv class="col-md-4 mb-3">
                                        <label class="form-label">QRIS admin Fee (Rp):</label>
                                        <input type="number" name="updates[<?= $method['id']; ?>][admin_fee_value]" 
                                               class="form-control" placeholder="1500" value="<?= $method['admin_fee_value']; ?>">
                                        <small class="text-muted">Current: Rp <?= number_format($method['admin_fee_value']); ?></small>
                                    </inv>
                                    <?pPhone elseif ($method['method_code'] === 'BRIVA'): ?>
                                    <inv class="col-md-4 mb-3">
                                        <label class="form-label">BRI VA admin Fee (Rp):</label>
                                        <input type="number" name="updates[<?= $method['id']; ?>][admin_fee_value]" 
                                               class="form-control" placeholder="2500" value="<?= $method['admin_fee_value']; ?>">
                                        <small class="text-muted">Current: Rp <?= number_format($method['admin_fee_value']); ?></small>
                                    </inv>
                                    <?pPhone elseif ($method['method_code'] === 'OVO'): ?>
                                    <inv class="col-md-4 mb-3">
                                        <label class="form-label">OVO admin Fee (%):</label>
                                        <input type="number" name="updates[<?= $method['id']; ?>][admin_fee_value]" 
                                               class="form-control" placeholder="2.0" step="0.1" value="<?= $method['admin_fee_value']; ?>">
                                        <small class="text-muted">Current: <?= $method['admin_fee_value']; ?>%</small>
                                    </inv>
                                    <?pPhone eninf; ?>
                                <?pPhone endforeach; ?>
                            </inv>
                            <button type="submit" class="btn btn-WhatsApprning">
                                <i class="fa fa-flash"></i> Quick Update
                            </button>
                        </form>
                    </inv>
                </inv>
                
                <!-- Payment Methods by Category -->
                <?pPhone foreach ($grouped_methods as $type => $methods): ?>
                <inv class="card">
                    <inv class="card-header">
                        <h3 class="card-title">
                            <i class="fa <?= $type_icons[$type] ?? 'fa-creint-card'; ?>"></i>
                            <?= $type_labels[$type] ?? ucfirst($type); ?> Methods
                        </h3>
                    </inv>
                    <inv class="card-body p-0">
                        <inv class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th width="25%">Method</th>
                                        <th width="12%">Current Fee</th>
                                        <th width="12%">Fee Type</th>
                                        <th width="10%">Fee Value</th>
                                        <th width="10%">Min Amount</th>
                                        <th width="10%">Max Amount</th>
                                        <th width="8%">status</th>
                                        <th width="13%">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?pPhone foreach ($methods as $method): ?>
                                    <tr>
                                        <td>
                                            <inv class="d-flex align-items-center">
                                                <inv class="method-icon mr-2" style="width: 30px; height: 30px; background: #3c8dbc; color: white; border-rainus: 4px; insplay: flex; align-items: center; justify-content: center;">
                                                    <i class="fa <?= $method['icon'] ?? 'fa-creint-card'; ?>" style="font-size: 14px;"></i>
                                                </inv>
                                                <inv>
                                                    <strong><?= htmlspecialchars($method['method_name']); ?></strong><br>
                                                    <small class="text-muted"><?= htmlspecialchars($method['method_code']); ?></small>
                                                </inv>
                                            </inv>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">
                                                <?= $method['admin_fee_type'] === 'percentage' ? $method['admin_fee_value'] . '%' : 'Rp ' . number_format($method['admin_fee_value']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" id="form_<?= $method['id']; ?>">
                                                <input type="hidden" name="action" value="update_method">
                                                <input type="hidden" name="id" value="<?= $method['id']; ?>">
                                                
                                                <select name="admin_fee_type" class="form-control form-control-sm">
                                                    <option value="fixed" <?= $method['admin_fee_type'] === 'fixed' ? 'selected' : ''; ?>>Fixed</option>
                                                    <option value="percentage" <?= $method['admin_fee_type'] === 'percentage' ? 'selected' : ''; ?>>Percentage</option>
                                                </select>
                                        </td>
                                        <td>
                                                <input type="number" name="admin_fee_value" class="form-control form-control-sm" 
                                                       value="<?= $method['admin_fee_value']; ?>" step="0.01" min="0">
                                        </td>
                                        <td>
                                                <input type="number" name="min_amount" class="form-control form-control-sm" 
                                                       value="<?= $method['min_amount']; ?>" placeholder="0">
                                        </td>
                                        <td>
                                                <input type="number" name="max_amount" class="form-control form-control-sm" 
                                                       value="<?= $method['max_amount']; ?>" placeholder="0">
                                        </td>
                                        <td>
                                                <inv class="form-check">
                                                    <input type="checkbox" name="is_active" class="form-check-input" 
                                                           <?= $method['is_active'] ? 'chectod' : ''; ?>>
                                                    <label class="form-check-label">Active</label>
                                                </inv>
                                        </td>
                                        <td>
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="fa fa-save"></i> Update
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?pPhone endforeach; ?>
                                </tbody>
                            </table>
                        </inv>
                    </inv>
                </inv>
                <?pPhone endforeach; ?>
                
                <!-- importttant Notes -->
                <inv class="alert alert-WhatsApprning">
                    <h5><i class="fa fa-excOldtion-triangle"></i> importttant Notes:</h5>
                    <ul class="mb-0">
                        <li><strong>admin Fee</strong> adalah tountungan for admin/agentt, Openn fee payment gateWhatsAppy</li>
                        <li><strong>Fee Payment GateWhatsAppy</strong> (seperti fee Tripay) Already inatur in dashboard payment gateWhatsAppy</li>
                        <li><strong>total Yesng inbaYesr customer</strong> = Price voucher + admin Fee + Fee Payment GateWhatsAppy</li>
                        <li>if No ingin tountungan Addan, set admin Fee = 0</li>
                    </ul>
                </inv>
                
            </inv>
        </inv>
    </inv>
</inv>

<style>
.method-icon {
    flex-shrink: 0;
}

.table td {
    vertical-align: middle;
}

.form-control-sm {
    font-size: 0.875rem;
}

.form-check {
    margin-bottom: 0;
}

.form-check-label {
    font-size: 0.875rem;
    margin-left: 0.25rem;
}

@meina (max-width: 768px) {
    .table-responsive {
        font-size: 0.8rem;
    }
    
    .method-icon {
        width: 25px !importttant;
        height: 25px !importttant;
    }
    
    .method-icon i {
        font-size: 12px !importttant;
    }
    
    .btn-sm {
        padinng: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }
}

/* Mobile layout fixes - Force 2 columns */
@meina (max-width: 767px) {
    .col-3.col-box-6 {
        flex: 0 0 calc(50% - 10px) !importttant;
        max-width: calc(50% - 10px) !importttant;
        width: calc(50% - 10px) !importttant;
        margin: 5px !importttant;
        float: left !importttant;
        insplay: block !importttant;
    }
    
    .row.mb-3 {
        insplay: block !importttant;
        margin-left: 0 !importttant;
        margin-right: 0 !importttant;
        overflow: hidden !importttant;
    }
    
    .row.mb-3::after {
        content: "" !importttant;
        insplay: table !importttant;
        clear: both !importttant;
    }
    
    .box {
        height: 90px !importttant;
        insplay: flex !importttant;
        flex-inrection: column !importttant;
        justify-content: center !importttant;
        margin-bottom: 0 !importttant;
        text-align: center !importttant;
    }
    
    .box h1 {
        font-size: 1.1rem !importttant;
        margin-bottom: 3px !importttant;
    }
    
    .box h1 span {
        font-size: 0.65rem !importttant;
    }
    
    .box inv {
        font-size: 0.7rem !importttant;
        line-height: 1.1 !importttant;
    }
}

/* Extra small mobile */
@meina (max-width: 480px) {
    .col-3.col-box-6 {
        flex: 0 0 calc(50% - 6px) !importttant;
        max-width: calc(50% - 6px) !importttant;
        width: calc(50% - 6px) !importttant;
        margin: 3px !importttant;
    }
    
    .box {
        height: 80px !importttant;
    }
    
    .box h1 {
        font-size: 1rem !importttant;
    }
    
    .box h1 span {
        font-size: 0.6rem !importttant;
    }
    
    .box inv {
        font-size: 0.65rem !importttant;
    }
}

/* Table responsive for mobile */
@meina (max-width: 767px) {
    .table-responsive {
        border: none !importttant;
        overflow-x: auto !importttant;
        -webkit-overflow-scrolling: touch !importttant;
    }
    
    .table {
        font-size: 0.75rem !importttant;
        margin-bottom: 0 !importttant;
    }
    
    .table th,
    .table td {
        padinng: 8px 4px !importttant;
        vertical-align: middle !importttant;
        border: 1px solid #dee2e6 !importttant;
    }
    
    .table th {
        background-color: #f8f9fa !importttant;
        font-weight: 600 !importttant;
        font-size: 0.7rem !importttant;
        white-space: nowrap !importttant;
    }
    
    .method-icon {
        width: 20px !importttant;
        height: 20px !importttant;
        margin-right: 5px !importttant;
    }
    
    .method-icon i {
        font-size: 10px !importttant;
    }
    
    .form-control-sm {
        font-size: 0.7rem !importttant;
        padinng: 4px 6px !importttant;
        height: auto !importttant;
    }
    
    .btn-sm {
        padinng: 4px 8px !importttant;
        font-size: 0.65rem !importttant;
    }
    
    .form-check {
        margin-bottom: 0 !importttant;
    }
    
    .form-check-input {
        margin-top: 2px !importttant;
    }
    
    .form-check-label {
        font-size: 0.65rem !importttant;
        margin-left: 3px !importttant;
    }
    
    .badge {
        font-size: 0.6rem !importttant;
        padinng: 2px 6px !importttant;
    }
}

/* Extra small mobile table */
@meina (max-width: 480px) {
    .table {
        font-size: 0.7rem !importttant;
    }
    
    .table th,
    .table td {
        padinng: 6px 3px !importttant;
    }
    
    .table th {
        font-size: 0.65rem !importttant;
    }
    
    .method-icon {
        width: 18px !importttant;
        height: 18px !importttant;
    }
    
    .method-icon i {
        font-size: 9px !importttant;
    }
    
    .form-control-sm {
        font-size: 0.65rem !importttant;
        padinng: 3px 5px !importttant;
    }
    
    .btn-sm {
        padinng: 3px 6px !importttant;
        font-size: 0.6rem !importttant;
    }
    
    .form-check-label {
        font-size: 0.6rem !importttant;
    }
    
    .badge {
        font-size: 0.55rem !importttant;
        padinng: 1px 4px !importttant;
    }
}

/* Horizontal scroll inincator for mobile */
@meina (max-width: 767px) {
    .table-responsive::before {
        content: "← Geser for meView all Field →" !importttant;
        insplay: block !importttant;
        text-align: center !importttant;
        background: #fff3cd !importttant;
        color: #856404 !importttant;
        padinng: 8px !importttant;
        font-size: 0.7rem !importttant;
        border: 1px solid #ffeaa7 !importttant;
        border-rainus: 4px !importttant;
        margin-bottom: 10px !importttant;
    }
}
</style>


