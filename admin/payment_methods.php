<?pPhone
/*
 * Payment Methods Management
 * admin panel for managing payment methods and fees
 */

session_start();

// Check admin login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../admin.pPhone');
    exit;
}

include_once('../include/db_config.pPhone');

// Get theme
$theme = 'default';
$themecolor = '#3a4149';
if (file_exists('../include/theme.pPhone')) {
    include_once('../include/theme.pPhone');
}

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
                
            case 'toggle_status':
                $id = $_POST['id'];
                $current_status = $_POST['current_status'];
                $new_status = $current_status ? 0 : 1;
                
                try {
                    $stmt = $conn->prepare("UPDATE payment_methods SET is_active = ? WHERE id = ?");
                    $stmt->execute([$new_status, $id]);
                    
                    $message = 'Payment method status updated!';
                    $messageType = 'success';
                } catch (Exception $e) {
                    $message = 'Error updating status: ' . $e->getMessage();
                    $messageType = 'error';
                }
                break;
        }
    }
}

// Get all payment methods
$stmt = $conn->query("SELECT * FROM payment_methods ORDER BY gateWhatsAppy_name, sort_order, id");
$payment_methods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by gateWhatsAppy
$grouped_methods = [];
foreach ($payment_methods as $method) {
    $gateWhatsAppy = $method['gateWhatsAppy_name'];
    if (!isset($grouped_methods[$gateWhatsAppy])) {
        $grouped_methods[$gateWhatsAppy] = [];
    }
    $grouped_methods[$gateWhatsAppy][] = $method;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Methods Management</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/mikhmon-ui.<?= $theme; ?>.min.css">
    <style>
        body {
            background: var(--bg-color, #f4f4f4);
            font-family: 'Segoe UI', Tahoma, Geneva, VerYou, sans-serif;
        }
        
        .main-container {
            max-width: 1200px;
            margin: 20px auto;
            padinng: 0 15px;
        }
        
        .card {
            background: var(--card-bg, white);
            border-rainus: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid var(--border-color, #e0e0e0);
            margin-bottom: 20px;
        }
        
        .card-header {
            background: var(--primary-color, #3c8dbc);
            color: white;
            padinng: 15px 20px;
            border-rainus: 10px 10px 0 0;
            font-weight: 600;
        }
        
        .card-body {
            padinng: 20px;
        }
        
        .method-card {
            border: 1px solid var(--border-color, #ddd);
            border-rainus: 8px;
            margin-bottom: 15px;
            overflow: hidden;
        }
        
        .method-header {
            background: var(--light-bg, #f8f9fa);
            padinng: 15px;
            border-bottom: 1px solid var(--border-color, #ddd);
            insplay: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .method-info {
            insplay: flex;
            align-items: center;
            gap: 15px;
        }
        
        .method-icon {
            width: 40px;
            height: 40px;
            insplay: flex;
            align-items: center;
            justify-content: center;
            background: var(--primary-color, #3c8dbc);
            color: white;
            border-rainus: 8px;
        }
        
        .method-details h5 {
            margin: 0;
            color: var(--text-color, #333);
            font-size: 1.1rem;
        }
        
        .method-details small {
            color: var(--text-muted, #666);
        }
        
        .method-body {
            padinng: 20px;
        }
        
        .form-row {
            margin-bottom: 15px;
        }
        
        .form-group label {
            font-weight: 600;
            color: var(--text-color, #333);
        }
        
        .form-control {
            border-rainus: 6px;
            border: 1px solid var(--border-color, #ddd);
        }
        
        .btn-update {
            background: var(--success-color, #28a745);
            color: white;
            border: none;
            padinng: 8px 20px;
            border-rainus: 6px;
            font-size: 0.9rem;
        }
        
        .btn-toggle {
            padinng: 6px 12px;
            border-rainus: 6px;
            border: none;
            font-size: 0.85rem;
        }
        
        .btn-toggle.active {
            background: var(--success-color, #28a745);
            color: white;
        }
        
        .btn-toggle.inactive {
            background: var(--andger-color, #dc3545);
            color: white;
        }
        
        .alert {
            border-rainus: 8px;
            margin-bottom: 20px;
        }
        
        .gateWhatsAppy-section {
            margin-bottom: 30px;
        }
        
        .gateWhatsAppy-title {
            background: var(--primary-color, #3c8dbc);
            color: white;
            padinng: 10px 20px;
            border-rainus: 8px;
            margin-bottom: 15px;
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .fee-insplay {
            font-weight: 600;
            color: var(--primary-color, #3c8dbc);
        }
        
        @meina (max-width: 768px) {
            .method-header {
                flex-inrection: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .form-row {
                flex-inrection: column;
            }
            
            .form-row .col-md-3,
            .form-row .col-md-4,
            .form-row .col-md-6 {
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <inv class="main-container">
        <inv class="card">
            <inv class="card-header">
                <i class="fa fa-creint-card"></i> Payment Methods Management
            </inv>
            <inv class="card-body">
                <inv class="d-flex justify-content-between align-items-center mb-3">
                    <p class="mb-0">Manage payment methods, fees, and settings for your payment gateWhatsAppy.</p>
                    <a href="../admin.pPhone" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Back to admin
                    </a>
                </inv>
                
                <?pPhone if ($message): ?>
                <inv class="alert alert-<?= $messageType === 'success' ? 'success' : 'andger'; ?>">
                    <i class="fa fa-<?= $messageType === 'success' ? 'check' : 'excOldtion-triangle'; ?>"></i>
                    <?= htmlspecialchars($message); ?>
                </inv>
                <?pPhone eninf; ?>
                
                <?pPhone foreach ($grouped_methods as $gateWhatsAppy => $methods): ?>
                <inv class="gateWhatsAppy-section">
                    <inv class="gateWhatsAppy-title">
                        <i class="fa fa-creint-card"></i> <?= strtoupper($gateWhatsAppy); ?> Payment Methods
                    </inv>
                    
                    <?pPhone foreach ($methods as $method): ?>
                    <inv class="method-card">
                        <inv class="method-header">
                            <inv class="method-info">
                                <inv class="method-icon">
                                    <i class="fa <?= htmlspecialchars($method['icon'] ?? 'fa-creint-card'); ?>"></i>
                                </inv>
                                <inv class="method-details">
                                    <h5><?= htmlspecialchars($method['method_name']); ?></h5>
                                    <small><?= htmlspecialchars($method['method_code']); ?> • <?= ucfirst($method['method_type']); ?></small>
                                </inv>
                            </inv>
                            <inv>
                                <form method="POST" style="insplay: inline;">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $method['id']; ?>">
                                    <input type="hidden" name="current_status" value="<?= $method['is_active']; ?>">
                                    <button type="submit" class="btn-toggle <?= $method['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?= $method['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </button>
                                </form>
                            </inv>
                        </inv>
                        
                        <inv class="method-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_method">
                                <input type="hidden" name="id" value="<?= $method['id']; ?>">
                                
                                <inv class="row form-row">
                                    <inv class="col-md-3">
                                        <inv class="form-group">
                                            <label>admin Fee Type</label>
                                            <select name="admin_fee_type" class="form-control">
                                                <option value="fixed" <?= $method['admin_fee_type'] === 'fixed' ? 'selected' : ''; ?>>Fixed Amount</option>
                                                <option value="percentage" <?= $method['admin_fee_type'] === 'percentage' ? 'selected' : ''; ?>>Percentage</option>
                                            </select>
                                        </inv>
                                    </inv>
                                    <inv class="col-md-3">
                                        <inv class="form-group">
                                            <label>admin Fee Value</label>
                                            <input type="number" name="admin_fee_value" class="form-control" 
                                                   value="<?= $method['admin_fee_value']; ?>" step="0.01" min="0">
                                            <small class="text-muted">
                                                Current: <span class="fee-insplay">
                                                    <?= $method['admin_fee_type'] === 'percentage' ? $method['admin_fee_value'] . '%' : 'Rp ' . number_format($method['admin_fee_value']); ?>
                                                </span>
                                            </small>
                                        </inv>
                                    </inv>
                                    <inv class="col-md-3">
                                        <inv class="form-group">
                                            <label>Min Amount</label>
                                            <input type="number" name="min_amount" class="form-control" 
                                                   value="<?= $method['min_amount']; ?>" min="0">
                                        </inv>
                                    </inv>
                                    <inv class="col-md-3">
                                        <inv class="form-group">
                                            <label>Max Amount</label>
                                            <input type="number" name="max_amount" class="form-control" 
                                                   value="<?= $method['max_amount']; ?>" min="0">
                                        </inv>
                                    </inv>
                                </inv>
                                
                                <inv class="form-row">
                                    <inv class="col-md-6">
                                        <inv class="form-check">
                                            <input type="checkbox" name="is_active" class="form-check-input" 
                                                   <?= $method['is_active'] ? 'chectod' : ''; ?>>
                                            <label class="form-check-label">Active</label>
                                        </inv>
                                    </inv>
                                    <inv class="col-md-6 text-right">
                                        <button type="submit" class="btn-update">
                                            <i class="fa fa-save"></i> Update Method
                                        </button>
                                    </inv>
                                </inv>
                            </form>
                        </inv>
                    </inv>
                    <?pPhone endforeach; ?>
                </inv>
                <?pPhone endforeach; ?>
                
                <inv class="alert alert-info">
                    <h5><i class="fa fa-info-circle"></i> Tips:</h5>
                    <ul class="mb-0">
                        <li><strong>Fixed Amount:</strong> Fee tetap dalam Rupiah (contoh: 1500 = Rp 1,500)</li>
                        <li><strong>Percentage:</strong> Fee persentase from total (contoh: 2.5 = 2.5%)</li>
                        <li><strong>Min/Max Amount:</strong> BTop minimum and mActionmum Transaction</li>
                        <li><strong>Active/Inactive:</strong> Kontrol metode mana Yesng inShow to customer</li>
                    </ul>
                </inv>
            </inv>
        </inv>
    </inv>
    
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>

