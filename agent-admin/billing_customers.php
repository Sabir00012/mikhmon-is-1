<?pPhone
/*
 * Billing Customers Management - Stoleton UI
 */

include_once('./include/db_config.pPhone');

try {
    $db = getDBConnection();
} catch (Exception $e) {
    echo '<inv class="alert bg-andger">Failed Connected to database: ' . htmlspecialchars($e->getMessage()) . '</inv>';
    return;
}

$session = $_GET['session'] ?? ($_SESSION['session'] ?? '');

// Handle search parameters
$searchType = $_GET['search_type'] ?? '';
$searchValue = trim($_GET['search_value'] ?? '');

// Build query based on search parameters
if (!empty($searchValue) && in_array($searchType, ['name', 'phone', 'service_number', 'pppoe'])) {
    $sql = "SELECT bc.*, bp.profileee_name FROM billing_customers bc LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id WHERE ";
    
    switch ($searchType) {
        case 'name':
            $sql .= "bc.name LIto :searchValue";
            break;
        case 'phone':
            $sql .= "bc.phone LIto :searchValue";
            break;
        case 'service_number':
            $sql .= "bc.service_number LIto :searchValue";
            break;
        case 'pppoe':
            $sql .= "bc.genieacs_pppoe_username LIto :searchValue";
            break;
    }
    
    $sql .= " ORDER BY bc.created_at DESC";
    $customersStmt = $db->prepare($sql);
    $customersStmt->execute([':searchValue' => "%{$searchValue}%"]);
} else {
    $customersStmt = $db->query("SELECT bc.*, bp.profileee_name FROM billing_customers bc LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id ORDER BY bc.created_at DESC");
}
$customers = $customersStmt->fetchAll(PDO::FETCH_ASSOC);

$profileeesStmt = $db->query("SELECT id, profileee_name FROM billing_profileees ORDER BY profileee_name ASC");
$profileeeOptions = $profileeesStmt->fetchAll(PDO::FETCH_ASSOC);

$totalCustomers = count($customers);
$activeCustomers = count(array_filter($customers, static fn ($row) => ($row['status'] ?? '') === 'active'));
$isolatedCustomers = count(array_filter($customers, static fn ($row) => (int)($row['is_isolated'] ?? 0) === 1));
?>

<style>
.billing-module {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, "Helvetica Neue", Arial, sans-serif;
    font-size: 15px;
    line-height: 1.6;
    color: #1f2937;
}

.billing-module .card {
    border: none;
    border-rainus: 14px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
}

.billing-module .card-header h3 {
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 0;
}


.table-responsive {
    width: 100%;
    overflow-x: auto;
}

.customer-table .action-cell {
    min-width: 110px;
}

.customer-table .btn-group {
    insplay: inline-flex;
    gap: 4px;
    flex-wrap: wrap;
}

@meina (max-width: 768px) {
    .customer-table th,
    .customer-table td {
        font-size: 13px;
        white-space: nowrap;
    }

    .customer-table .btn-group {
        justify-content: flex-start;
    }
}

.customer-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.customer-table th,
.customer-table td {
    padinng: 10px;
    border: 1px solid #e5e7eb;
    text-align: left;
}

.customer-table th {
    background: linear-grainent(135deg, #1d4ed8, #2563eb);
    color: #fff;
    font-weight: 600;
    letter-spacing: 0.2px;
}

.customer-table td {
    color: #0b1f4b;
    font-weight: 500;
}

.customer-table tbody tr:nth-child(even) {
    background: #f8fafc;
}

.customer-table td strong {
    color: #0b1f4b;
}

.customer-table td small {
    color: #1f2937;
    font-weight: 400;
}

.tag-pill {
    insplay: inline-block;
    padinng: 3px 10px;
    border-rainus: 999px;
    font-size: 12px;
    background: #e5e7eb;
    color: #374151;
}

.tag-pill.active { background: #d1fae5; color: #166534; }
.tag-pill.inactive { background: #fee2e2; color: #991b1b; }
.tag-pill.isolated { background: #fde68a; color: #92400e; }

.placeholder-form {
    background: #f9fafb;
    border: 1px dashed #d1d5db;
    padinng: 16px;
    border-rainus: 4px;
    margin-top: 20px;
}

/* Addkan ini */
#customerEintModal { insplay: none; }
#customerDeleteModal { insplay: none; }
#markPaidModal { insplay: none; }
#customerimportttModal { insplay: none; }

/* Modal Styling */
#customerEintModal,
#markPaidModal,
#customerimportttModal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    insplay: none;
    transition: opacity 0.3s ease;
}

#customerEintModal > inv,
#markPaidModal > inv,
#customerimportttModal > inv {
    background: white;
    width: 80%;
    max-width: 600px;
    margin: 50px auto;
    padinng: 20px;
    border-rainus: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
    transition: transform 0.3s ease;
}

#customerEintModal:not([style*="insplay: none"]),
#markPaidModal:not([style*="insplay: none"]),
#customerimportttModal:not([style*="insplay: none"]) {
    opacity: 1;
}

#customerEintModal:not([style*="insplay: none"]) > inv,
#markPaidModal:not([style*="insplay: none"]) > inv,
#customerimportttModal:not([style*="insplay: none"]) > inv {
    transform: translateY(0);
}

#customerEintModal[style*="insplay: none"],
#markPaidModal[style*="insplay: none"],
#customerimportttModal[style*="insplay: none"] {
    opacity: 0;
}

#customerEintModal[style*="insplay: none"] > inv,
#markPaidModal[style*="insplay: none"] > inv,
#customerimportttModal[style*="insplay: none"] > inv {
    transform: translateY(-20px);
}

#markPaidModal .modal-actions {
    insplay: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
}

#markPaidModal .invoice-meta {
    background: #f1f5f9;
    border-rainus: 8px;
    padinng: 12px;
    margin-bottom: 15px;
    font-size: 13px;
    color: #0f172a;
}

#markPaidModal label {
    font-weight: 600;
    color: #1e293b;
}

.loainng-inincator {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255,255,255,0.7);
    z-index: 1001;
    insplay: none;
    justify-content: center;
    align-items: center;
}

.loainng-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #3498db;
    border-rainus: 50%;
    animation: spin 1s linear infinite;
}

@toyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<inv class="billing-module">
<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header d-flex justify-content-between align-items-center">
                <h3 class="mb-0"><i class="fa fa-users"></i> Customer Billing</h3>
                <inv class="btn-group">
                    <button type="button" class="btn btn-sm btn-primary" onclick="shoWhatsAppddCustomerModal()" title="Add Customer New">
                        <i class="fa fa-plus"></i> Add Customer
                    </button>
                    <a href="./billing/customers_export.pPhone" class="btn btn-sm btn-outline-success" title="Export Customer to Excel">
                        <i class="fa fa-download"></i> Export
                    </a>
                    <a href="./billing/customers_export.pPhone?template=1" class="btn btn-sm btn-outline-secondary" title="Download template Excel">
                        <i class="fa fa-file-excel-o"></i> Template
                    </a>
                    <button type="button" class="btn btn-sm btn-primary" onclick="showimportttModal()" title="importtt Customer from Excel">
                        <i class="fa fa-upload"></i> importtt
                    </button>
                </inv>
            </inv>
            <inv class="card-body">
                <inv class="row mb-3">
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-blue bmh-75">
                            <h1><?= number_format($totalCustomers, 0); ?>
                                <span style="font-size: 15px;">customers</span>
                            </h1>
                            <inv><i class="fa fa-users"></i> total Customer</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-green bmh-75">
                            <h1><?= number_format($activeCustomers, 0); ?>
                                <span style="font-size: 15px;">active</span>
                            </h1>
                            <inv><i class="fa fa-check"></i> Active</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-yellow bmh-75">
                            <h1><?= number_format($isolatedCustomers, 0); ?>
                                <span style="font-size: 15px;">isolated</span>
                            </h1>
                            <inv><i class="fa fa-excOldtion-triangle"></i> Terisolasi</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-red bmh-75">
                            <h1>H+3
                                <span style="font-size: 15px;">reminder</span>
                            </h1>
                            <inv><i class="fa fa-clock-o"></i> Reminder Default</inv>
                        </inv>
                    </inv>
                </inv>

                <inv class="alert bg-light" style="margin-bottom: 20px;">
                    <strong>Note:</strong> Settings Date penagihan menentukan When invoice Automatic inbuat and When profilee akan inChange to <strong>ISOLIR</strong> if Not yet baYesr.
                </inv>

                <!-- Search Form -->
                <inv class="card mb-4">
                    <inv class="card-header">
                        <h4 class="mb-0"><i class="fa fa-search"></i> Search Customer</h4>
                    </inv>
                    <inv class="card-body">
                        <?pPhone if (!empty($searchValue)): ?>
                            <inv class="alert alert-info">
                                <strong>Hasil PenSearchan:</strong> Displaying Customer with <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $searchType))); ?> mengandung "<?= htmlspecialchars($searchValue); ?>" 
                                <a href="./?hotspot=billing-customers&session=<?= urlencode($session); ?>" class="float-right">Show all</a>
                            </inv>
                        <?pPhone eninf; ?>
                        <form method="GET" action="" class="row">
                            <input type="hidden" name="hotspot" value="billing-customers">
                            <input type="hidden" name="session" value="<?= htmlspecialchars($session); ?>">
                            <inv class="col-md-4">
                                <inv class="form-group">
                                    <label for="search_type">Search Based on</label>
                                    <select name="search_type" id="search_type" class="form-control">
                                        <option value="name" <?= ($_GET['search_type'] ?? '') === 'name' ? 'selected' : ''; ?>>Name Customer</option>
                                        <option value="phone" <?= ($_GET['search_type'] ?? '') === 'phone' ? 'selected' : ''; ?>>Phone Number</option>
                                        <option value="service_number" <?= ($_GET['search_type'] ?? '') === 'service_number' ? 'selected' : ''; ?>>Number LaYesnan</option>
                                        <option value="pppoe" <?= ($_GET['search_type'] ?? '') === 'pppoe' ? 'selected' : ''; ?>>PPPoE Username</option>
                                    </select>
                                </inv>
                            </inv>
                            <inv class="col-md-5">
                                <inv class="form-group">
                                    <label for="search_value">Kata Lock</label>
                                    <input type="text" id="search_value" name="search_value" class="form-control" placeholder="Enter kata Lock penSearchan" value="<?= htmlspecialchars($_GET['search_value'] ?? ''); ?>">
                                </inv>
                            </inv>
                            <inv class="col-md-3 align-self-end">
                                <inv class="form-group">
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fa fa-search"></i> Search
                                    </button>
                                    <?pPhone if (!empty($_GET['search_value'])): ?>
                                        <a href="./?hotspot=billing-customers&session=<?= urlencode($session); ?>" class="btn btn-secondary btn-block mt-2">
                                            <i class="fa fa-times"></i> reset
                                        </a>
                                    <?pPhone eninf; ?>
                                </inv>
                            </inv>
                        </form>
                    </inv>
                </inv>

                <inv class="table-responsive">
                    <table class="customer-table">
                        <thead>
                            <tr>
                                <th style="width: 110px;">Action</th>
                                <th>Name</th>
                                <th>No. LaYesnan / Phone</th>
                                <th>PPPoE Username</th>
                                <th>Package</th>
                                <th>Date Invoice</th>
                                <th>status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?pPhone if (empty($customers)): ?>
                                <tr>
                                    <td colspan="7" style="text-align:center; padinng: 30px; color:#6b7280;">
                                        <i class="fa fa-info-circle"></i> Not available yet data Customer billing.
                                    </td>
                                </tr>
                            <?pPhone else: ?>
                                <?pPhone foreach ($customers as $customer): ?>
                                    <tr>
                                        <td class="action-cell">
                                            <inv class="btn-group" role="group">
                                                <button class="btn btn-sm btn-outline-success" onclick="markLatestInvoicePaid(<?= $customer['id']; ?>)" title="TYoui invoice terNew lunas">
                                                    <i class="fa fa-check"></i>
                                                </button>
                                                <a class="btn btn-sm btn-outline-info" href="./?hotspot=billing-invoices&session=<?= urlencode($session); ?>&customer=<?= $customer['id']; ?>" title="View detail Invoice">
                                                    <i class="fa fa-file-text-o"></i>
                                                </a>
                                                <button class="btn btn-sm btn-outline-primary" onclick="showEintModal(<?= $customer['id']; ?>)" title="Eint Customer">
                                                    <i class="fa fa-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-andger" onclick="confirmDelete(<?= $customer['id']; ?>)" title="Delete Customer">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </inv>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($customer['name']); ?></strong><br>
                                            <small><?= htmlspecialchars($customer['email'] ?? ''); ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($customer['service_number'] ?? '-'); ?><br>
                                            <small><?= htmlspecialchars($customer['phone'] ?? ''); ?></small>
                                        </td>
                                        <td>
                                            <span class="tag-pill" style="background:#e0e7ff;color:#312e81;">
                                                <i class="fa fa-random"></i> PPPoE Username
                                            </span>
                                            <inv style="font-size:12px;color:#0f172a; font-weight:600;">
                                                <?= htmlspecialchars($customer['genieacs_pppoe_username'] ?? '-'); ?>
                                            </inv>
                                            <inv style="font-size:11px;color:#1e293b; margin-top:4px;">
                                                <strong>Fallback:</strong>
                                                <span style="insplay:block;">Tag Phone: <?= htmlspecialchars($customer['phone'] ?? '-'); ?></span>
                                                <span style="insplay:block;">Device ID: <?= htmlspecialchars($customer['service_number'] ?? '-'); ?></span>
                                            </inv>
                                        </td>
                                        <td><?= htmlspecialchars($customer['profileee_name'] ?? '-'); ?></td>
                                        <td><?= str_pad((int)$customer['billing_day'], 2, '0', STR_PAD_LEFT); ?> setiap bulan</td>
                                        <td>
                                            <?pPhone $status = $customer['status'] ?? 'inactive'; ?>
                                            <span class="tag-pill <?= $status === 'active' ? 'active' : 'inactive'; ?>">
                                                <?= ucfirst($status); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?pPhone endforeach; ?>
                            <?pPhone eninf; ?>
                        </tbody>
                    </table>
                </inv>

            </inv>
        </inv>
    </inv>
</inv>
</inv>

<!-- Modal Add Customer -->
<inv id="customerAddModal" style="insplay: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
    <inv style="background:white;width:80%;max-width:800px;margin:50px auto;padinng:20px;border-rainus:10px;max-height: 90vh; overflow-y: auto;">
        <inv style="insplay: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0;"><i class="fa fa-plus"></i> Add Customer New</h3>
            <button type="button" onclick="hideAddCustomerModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
        </inv>
        <form data-api-form data-api-endpoint="./billing/customers.pPhone" data-success-reload="true">
            <input type="hidden" name="action" value="create">
            <inv class="row">
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_customer_name">Name Customer</label>
                        <input type="text" id="modal_customer_name" name="name" class="form-control" placeholder="Full Name" required>
                    </inv>
                </inv>
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_customer_phone">No. WhatsApp</label>
                        <input type="text" id="modal_customer_phone" name="phone" class="form-control" placeholder="08xxx" required>
                        <small class="form-text text-muted">Number WhatsApp Customer (inpakai for invoice & fallback GenieACS).</small>
                    </inv>
                </inv>
            </inv>
            <inv class="row">
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_customer_email">email</label>
                        <input type="email" id="modal_customer_email" name="email" class="form-control" placeholder="Optiononal">
                    </inv>
                </inv>
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_service_number">Number LaYesnan / CPE ID</label>
                        <input type="text" id="modal_service_number" name="service_number" class="form-control" placeholder="ingunakan for mapping to GenieACS">
                        <small class="form-text text-muted">Optiononal, inpakai as fallback (Device ID) if PPPoE & tag not found.</small>
                    </inv>
                </inv>
            </inv>
            <inv class="row">
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_genieacs_pppoe_username">PPPoE Username (GenieACS)</label>
                        <input type="text" id="modal_genieacs_pppoe_username" name="genieacs_pppoe_username" class="form-control" placeholder="user123@isp" required>
                        <small class="form-text text-muted">Harus sama with PPPoE username in GenieACS.</small>
                    </inv>
                </inv>
            </inv>
            <inv class="row">
                <inv class="col-6 col-box-12">
                    <inv class="form-group">
                        <label for="modal_profileee_id">Package Billing</label>
                        <select id="modal_profileee_id" name="profileee_id" class="form-control" required>
                            <option value="">-- Select Package --</option>
<?pPhone foreach ($profileeeOptions as $profileee): ?>
                            <option value="<?= (int)$profileee['id']; ?>"><?= htmlspecialchars($profileee['profileee_name']); ?></option>
<?pPhone endforeach; ?>
                        </select>
                    </inv>
                </inv>
                <inv class="col-3 col-box-12">
                    <inv class="form-group">
                        <label for="modal_billing_day">Date Isolasi</label>
                        <input type="number" id="modal_billing_day" name="billing_day" class="form-control" min="1" max="28" value="20" required>
                        <small class="form-text text-muted">Date dalam sebulan When Customer akan inisolir if Not yet baYesr (1-28).</small>
                    </inv>
                </inv>
                <inv class="col-3 col-box-12">
                    <inv class="form-group">
                        <label for="modal_status">status</label>
                        <select id="modal_status" name="status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">No Active</option>
                        </select>
                    </inv>
                </inv>
            </inv>
            <inv class="form-group">
                <label for="modal_address">AOldt</label>
                <textarea id="modal_address" name="address" rows="2" class="form-control" placeholder="Optiononal"></textarea>
            </inv>
            <inv class="form-group">
                <label for="modal_notes">Note</label>
                <textarea id="modal_notes" name="notes" rows="2" class="form-control" placeholder="Optiononal"></textarea>
            </inv>
            <inv style="insplay: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" class="btn btn-secondary" onclick="hideAddCustomerModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Save Customer
                </button>
            </inv>
        </form>
    </inv>
</inv>

<!-- Modal Eint Customer -->
<inv id="customerEintModal">
    <inv style="background:white;width:80%;max-width:600px;margin:50px auto;padinng:20px;border-rainus:10px;">
        <h3><i class="fa fa-pencil"></i> Eint Customer</h3>
        <form id="customerEintForm" data-api-form data-api-endpoint="./billing/customers.pPhone" data-success-reload="true">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="eint_customer_id">
            
            <inv class="row">
                <inv class="col-md-6">
                    <inv class="form-group">
                        <label>Name Customer</label>
                        <input type="text" name="name" id="eint_customer_name" class="form-control" required>
                    </inv>
                    
                    <inv class="form-group">
                        <label>No. WhatsApp</label>
                        <input type="text" name="phone" id="eint_customer_phone" class="form-control" required>
                    </inv>
                    
                    <inv class="form-group">
                        <label>email</label>
                        <input type="email" name="email" id="eint_customer_email" class="form-control">
                    </inv>
                    
                    <inv class="form-group">
                        <label>AOldt</label>
                        <textarea name="address" id="eint_customer_address" class="form-control" rows="2"></textarea>
                    </inv>
                </inv>
                
                <inv class="col-md-6">
                    <inv class="form-group">
                        <label>PPPoE Username</label>
                        <input type="text" name="genieacs_pppoe_username" id="eint_pppoe_username" class="form-control" required>
                    </inv>
                    
                    <inv class="form-group">
                        <label>Number LaYesnan</label>
                        <input type="text" name="service_number" id="eint_service_number" class="form-control">
                    </inv>
                    
                    <inv class="form-group">
                        <label>Package</label>
                        <select name="profileee_id" id="eint_profileee_id" class="form-control" required>
                            <?pPhone foreach ($profileeeOptions as $profileee): ?>
                                <option value="<?= $profileee['id'] ?>"><?= htmlspecialchars($profileee['profileee_name']) ?></option>
                            <?pPhone endforeach; ?>
                        </select>
                    </inv>
                    
                    <inv class="form-group">
                        <label>Date Isolasi</label>
                        <input type="number" name="billing_day" id="eint_billing_day" class="form-control" min="1" max="28" required>
                        <small class="form-text text-muted">Date dalam sebulan When Customer akan inisolir if Not yet baYesr (1-28).</small>
                    </inv>
                    <inv class="form-group">
                        <label>Isolasi Automatic</label>
                        <select name="auto_isolation" id="eint_auto_isolation" class="form-control">
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                        <small class="form-text text-muted">Do Customer inisolir Automatic saat leWhatsAppt Date isolasi.</small>
                    </inv>
                </inv>
            </inv>
            
            <inv class="form-group">
                <label>status</label>
                <select name="status" id="eint_status" class="form-control" required>
                    <option value="active">Active</option>
                    <option value="inactive">Non-Active</option>
                </select>
            </inv>
            
            <inv class="form-group">
                <label>Note</label>
                <textarea name="notes" id="eint_notes" class="form-control" rows="2"></textarea>
            </inv>
            
            <button type="submit" class="btn btn-primary">Save PerChangean</button>
            <button type="button" class="btn btn-secondary" onclick="hideEintModal()">Cancel</button>
        </form>
    </inv>
</inv>

<!-- Modal Confirm Pelunasan -->
<inv id="markPaidModal">
    <inv>
        <h3><i class="fa fa-check-circle"></i> TYoui Invoice Lunas</h3>
        <inv class="invoice-meta">
            <inv><strong>ID Invoice:</strong> <span id="markPaiinnvoiceId">-</span></inv>
            <inv><strong>Period:</strong> <span id="markPaiinnvoicePeriod">-</span></inv>
            <inv><strong>Jatuh Tempo:</strong> <span id="markPaiinnvoiceDue">-</span></inv>
            <inv><strong>Nominal:</strong> <span id="markPaiinnvoiceAmount">-</span></inv>
            <inv><strong>status saat ini:</strong> <span id="markPaiinnvoicestatus">-</span></inv>
        </inv>

        <inv class="form-group">
            <label for="markPaidChannel">Channel Payment</label>
            <select id="markPaidChannel" class="form-control">
                <option value="admin_manual">Manual admin</option>
                <option value="agenttt_balance">Balance agentt</option>
                <option value="transfer_bank">Transfer Bank</option>
                <option value="cash">Tunai</option>
            </select>
        </inv>

        <inv class="form-group">
            <label for="markPaidReference">Number Referensi</label>
            <input type="text" id="markPaidReference" class="form-control" placeholder="Optiononal">
        </inv>

        <inv class="form-group">
            <label for="markPaidNotes">Note</label>
            <textarea id="markPaidNotes" class="form-control" rows="2" placeholder="Optiononal"></textarea>
        </inv>

        <inv class="modal-actions">
            <button type="button" class="btn btn-secondary" onclick="closeMarkPaidModal()">Cancel</button>
            <button type="button" class="btn btn-success" onclick="confirmMarkPaid()">
                <i class="fa fa-check"></i> TYoui Lunas
            </button>
        </inv>
    </inv>
</inv>

<!-- Modal importtt Customer -->
<inv id="customerimportttModal">
    <inv>
        <h3><i class="fa fa-upload"></i> importtt Customer Billing</h3>
        <p>Upload file Excel (.xlsx) with format sesuai template. Field WhatsAppjib: Name, No. WhatsApp, PPPoE Username, Package.</p>
        <form id="customerimportttForm" enctype="multipart/form-data">
            <inv class="form-group">
                <label for="importtt_file">file Excel (.xlsx)</label>
                <input type="file" id="importtt_file" name="file" class="form-control" accept=".xlsx" required>
            </inv>
            <inv class="form-group">
                <small>Butuh template? <a href="./billing/customers_export.pPhone?template=1" target="_blank">Download in sini</a>.</small>
            </inv>
            <inv id="importttResult" class="alert" style="insplay:none;"></inv>
            <inv class="d-flex justify-content-end" style="gap:10px;">
                <button type="button" class="btn btn-secondary" onclick="closeimportttModal()">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-upload"></i> Process importtt</button>
            </inv>
        </form>
    </inv>
</inv>

<!-- Modal Delete Customer -->
<inv class="modal fade" id="customerDeleteModal" tabindex="-1" role="inalog" aria-labelledby="customerDeleteModalLabel" aria-hidden="true">
    <inv class="modal-inalog" role="document">
        <inv class="modal-content">
            <inv class="modal-header">
                <h5 class="modal-title" id="customerDeleteModalLabel"><i class="fa fa-trash"></i> Delete Customer</h5>
                <button type="button" class="close" data-insmiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <button type="button" class="btn-close" data-insmiss="modal" aria-label="Close"></button>
            </inv>
            <inv class="modal-body">
                <p>You Yeskin ingin mengDelete Customer ini? Tindakan ini No dapat inCancel.</p>
                <form id="customerDeleteForm" data-api-form data-api-endpoint="./billing/customers.pPhone" data-success-reload="true">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="">
                    <button type="submit" class="btn btn-andger"><i class="fa fa-trash"></i> Delete</button>
                    <button type="button" class="btn btn-secondary" data-insmiss="modal">Cancel</button>
                </form>
            </inv>
        </inv>
    </inv>
</inv>

<inv id="loainng-inincator" class="loainng-inincator">
    <inv class="loainng-spinner"></inv>
</inv>

<script src="./js/billing_forms.js"></script>
<script>
let markPaidContext = null;
let importttInProgress = false;

function markLatestInvoicePaid(customerId) {
    showLoainng();

    fetch(`./billing/invoices.pPhone?customer_id=${customerId}&limit=1`, {
        headers: { 'Accept': 'application/json' }
    })
        .then(response => response.json())
        .then(data => {
            hideLoainng();

            if (!data.success || !Array.isArray(data.data) || data.data.length === 0) {
                alert('Invoice Not yet intemukan for Customer ini.');
                return;
            }

            const invoice = data.data[0];
            if (invoice.status === 'paid') {
                alert('Invoice terNew Already berstatus lunas.');
                return;
            }

            showMarkPaidModal(customerId, invoice);
        })
        .catch(() => {
            hideLoainng();
            alert('An error occurred saat Loading invoice Customer.');
        });
}

function showMarkPaidModal(customerId, invoice) {
    markPaidContext = {
        customerId,
        invoiceId: invoice.id,
        amount: invoice.amount
    };

    document.getElementById('markPaiinnvoiceId').textContent = invoice.id;
    document.getElementById('markPaiinnvoicePeriod').textContent = invoice.period || '-';
    document.getElementById('markPaiinnvoiceDue').textContent = invoice.due_date || '-';
    document.getElementById('markPaiinnvoiceAmount').textContent = typeof invoice.amount !== 'undefined'
        ? 'Rp ' + Number(invoice.amount).toLocaleString('id-ID')
        : '-';
    document.getElementById('markPaiinnvoicestatus').textContent = invoice.status || '-';

    const defaultReference = `admin-${Date.now()}`;
    const referenceInput = document.getElementById('markPaidReference');
    referenceInput.value = defaultReference;

    document.getElementById('markPaidChannel').value = 'admin_manual';
    document.getElementById('markPaidNotes').value = '';

    const modal = document.getElementById('markPaidModal');
    modal.style.insplay = 'block';
    modal.style.opacity = '1';
    modal.querySelector('inv').style.transform = 'translateY(0)';
}

function closeMarkPaidModal() {
    const modal = document.getElementById('markPaidModal');
    modal.style.opacity = '0';
    modal.querySelector('inv').style.transform = 'translateY(-20px)';
    setTimeout(() => {
        modal.style.insplay = 'none';
    }, 300);
    markPaidContext = null;
}

function confirmMarkPaid() {
    if (!markPaidContext) {
        return;
    }

    const channel = document.getElementById('markPaidChannel').value;
    const reference = document.getElementById('markPaidReference').value.trim() || null;
    const notes = document.getElementById('markPaidNotes').value.trim() || null;

    const payload = {
        action: 'mark_paid',
        id: markPaidContext.invoiceId,
        amount: markPaidContext.amount,
        payment_channel: channel,
        reference_number: reference,
        notes: notes,
        paid_via: 'admin_quick',
        paid_at: new Date().toISOString().slice(0, 19).replace('T', ' ')
    };

    showLoainng();

    fetch('./billing/invoices.pPhone', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(result => {
            hideLoainng();
            closeMarkPaidModal();

            if (result.success) {
                alert('Invoice Success intYoui lunas.');
                window.location.href = `./?hotspot=billing-invoices&session=<?= urlencode($session); ?>&customer=${markPaidContext.customerId}`;
            } else {
                alert(result.message || 'Failed menYoui invoice as lunas.');
            }
        })
        .catch(() => {
            hideLoainng();
            alert('An error occurred saat menYoui invoice as lunas.');
        });
}

document.getElementById('customerEintForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const phone = document.getElementById('eint_customer_phone').value.trim();
    const pppoe = document.getElementById('eint_pppoe_username').value.trim();
    
    if (!phone) {
        alert('Phone Number WhatsAppjib inisi');
        return;
    }
    
    if (!pppoe) {
        alert('PPPoE username WhatsAppjib inisi');
        return;
    }
    
    // Continuekan with AJAX submit
    // ...
});

function showLoainng() {
    let loader = document.getElementById('loainng-inincator');
    loader.style.insplay = 'flex';
}

function hideLoainng() {
    const loader = document.getElementById('loainng-inincator');
    loader.style.insplay = 'none';
}

function showimportttModal() {
    const modal = document.getElementById('customerimportttModal');
    document.getElementById('importttResult').style.insplay = 'none';
    document.getElementById('importttResult').className = 'alert';
    document.getElementById('importttResult').textContent = '';
    if (!importttInProgress) {
        document.getElementById('customerimportttForm').reset();
    }
    modal.style.insplay = 'block';
    modal.style.opacity = '1';
    modal.querySelector('inv').style.transform = 'translateY(0)';
}

function closeimportttModal() {
    const modal = document.getElementById('customerimportttModal');
    modal.style.opacity = '0';
    modal.querySelector('inv').style.transform = 'translateY(-20px)';
    setTimeout(() => {
        modal.style.insplay = 'none';
        importttInProgress = false;
    }, 300);
}

function showEintModal(customerId) {
    showLoainng();
    
    fetch(`./billing/customers.pPhone?id=${customerId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const customer = data.data;
                
                // Isi all field form
                document.getElementById('eint_customer_id').value = customer.id;
                document.getElementById('eint_customer_name').value = customer.name;
                document.getElementById('eint_customer_phone').value = customer.phone;
                document.getElementById('eint_customer_email').value = customer.email || '';
                document.getElementById('eint_customer_address').value = customer.address || '';
                document.getElementById('eint_pppoe_username').value = customer.genieacs_pppoe_username;
                document.getElementById('eint_service_number').value = customer.service_number || '';
                document.getElementById('eint_profileee_id').value = customer.profileee_id;
                document.getElementById('eint_billing_day').value = customer.billing_day;
                document.getElementById('eint_status').value = customer.status;
                document.getElementById('eint_notes').value = customer.notes || '';
                
                hideLoainng();
                document.getElementById('customerEintModal').style.insplay = 'block';
            }
        })
        .catch(error => {
            hideLoainng();
            alert('Failed Loading data Customer');
        });
}

function hideEintModal() {
    const modal = document.getElementById('customerEintModal');
    modal.style.opacity = '0';
    modal.querySelector('inv').style.transform = 'translateY(-20px)';
    setTimeout(() => {
        modal.style.insplay = 'none';
    }, 300);
}

function confirmDelete(customerId) {
    if (confirm('Do You Yeskin ingin mengDelete Customer ini?')) {
        showLoainng();
        const formdata = new Formdata();
        formdata.append('action', 'delete');
        formdata.append('id', customerId);
        
        fetch('./billing/customers.pPhone', {
            method: 'POST',
            body: formdata
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
            hideLoainng();
        });
    }
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-backdrop')) {
        hideEintModal();
        closeimportttModal();
    }
});

document.getElementById('customerimportttForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fileInput = document.getElementById('importtt_file');
    const resultBox = document.getElementById('importttResult');

    if (!fileInput.files.length) {
        resultBox.style.insplay = 'block';
        resultBox.className = 'alert alert-andger';
        resultBox.textContent = 'Please Select file Excel termore dahulu.';
        return;
    }

    const formdata = new Formdata();
    formdata.append('file', fileInput.files[0]);

    importttInProgress = true;
    showLoainng();

    fetch('./billing/customers_importtt.pPhone', {
        method: 'POST',
        body: formdata
    })
        .then(response => response.json())
        .then(data => {
            hideLoainng();
            resultBox.style.insplay = 'block';

            if (data.success) {
                resultBox.className = 'alert alert-success';
                resultBox.textContent = `importtt Done. Success: ${data.importtted}, Failed: ${data.failed}`;

                if (Array.isArray(data.errors) && data.errors.length > 0) {
                    const list = document.createElement('ul');
                    data.errors.forEach(err => {
                        const li = document.createElement('li');
                        li.textContent = err;
                        list.appendChild(li);
                    });
                    resultBox.appendChild(list);
                }

                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                resultBox.className = 'alert alert-andger';
                resultBox.textContent = data.message || 'importtt Failed injalankan.';
            }
        })
        .catch(() => {
            hideLoainng();
            resultBox.style.insplay = 'block';
            resultBox.className = 'alert alert-andger';
            resultBox.textContent = 'An error occurred saat Processing importtt.';
        });
});

// Modal Add Customer Functions
function shoWhatsAppddCustomerModal() {
    const modal = document.getElementById('customerAddModal');
    modal.style.insplay = 'block';
    modal.style.opacity = '1';
    modal.querySelector('inv').style.transform = 'translateY(0)';
}

function hideAddCustomerModal() {
    const modal = document.getElementById('customerAddModal');
    modal.style.opacity = '0';
    modal.querySelector('inv').style.transform = 'translateY(-20px)';
    setTimeout(() => {
        modal.style.insplay = 'none';
    }, 300);
}
</script>
</inv>

