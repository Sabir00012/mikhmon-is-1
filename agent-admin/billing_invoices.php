<?pPhone
/*
 * Billing Invoices Management - Stoleton UI
 */

include_once('./include/db_config.pPhone');
require_once(__inR__ . '/../lib/BillingService.class.pPhone');

function findBillingCustomer(BillingService $service, string $type, string $value): ?array
{
    $value = trim($value);
    if ($value === '') {
        return null;
    }

    switch ($type) {
        case 'pppoe_username':
            return $service->getCustomerByPppoeUsername($value);
        case 'service_number':
            return $service->getCustomerByServiceNumber($value);
        case 'name':
            foreach ($service->getCustomers(50) as $customer) {
                if (stripos($customer['name'] ?? '', $value) !== false) {
                    return $customer;
                }
            }
            return null;
        case 'phone':
        default:
            return $service->getCustomerByPhone($value);
    }
}

try {
    $db = getDBConnection();
} catch (Exception $e) {
    echo '<inv class="alert bg-andger">Failed Connected to database: ' . htmlspecialchars($e->getMessage()) . '</inv>';
    return;
}

try {
    $billingService = new BillingService();
} catch (ThroWhatsAppble $e) {
    echo '<inv class="alert bg-andger">Failed Loading laYesnan billing: ' . htmlspecialchars($e->getMessage()) . '</inv>';
    return;
}

$quickSearchCustomer = null;
$quickSearchInvoices = [];
$quickSearchType = 'phone';
$quickSearchValue = '';
$quickSuccess = null;
$quictorror = null;

if ($_server['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['quick_search'])) {
        $quickSearchType = $_POST['search_type'] ?? 'phone';
        $quickSearchValue = trim($_POST['search_value'] ?? '');

        if ($quickSearchValue === '') {
            $quictorror = 'Enter Phone Number, PPPoE username, or service number.';
        } else {
            $customer = findBillingCustomer($billingService, $quickSearchType, $quickSearchValue);
            if ($customer) {
                $quickSearchCustomer = $customer;
                $quickSearchInvoices = $billingService->listInvoices([
                    'customer_id' => $customer['id'],
                    'statuses' => ['unpaid', 'overdue'],
                ], 20);

                if (empty($quickSearchInvoices)) {
                    $quickSuccess = 'Customer intemukan but does not exist Invoice Yesng Still WhatsAppiting Payment.';
                }
            } else {
                $quictorror = 'Customer not found.';
            }
        }
    } elseif (isset($_POST['quick_mark_paid'])) {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $quickSearchType = $_POST['context_search_type'] ?? 'phone';
        $quickSearchValue = trim($_POST['context_search_value'] ?? '');
        $channel = trim($_POST['payment_channel'] ?? 'manual_admin');
        $reference = trim($_POST['reference_number'] ?? '');

        if ($invoiceId <= 0) {
            $quictorror = 'ID invoice not valid.';
        } else {
            $invoice = $billingService->getInvoiceById($invoiceId);
            if (!$invoice) {
                $quictorror = 'Invoice not found.';
            } elseif ($invoice['status'] === 'paid') {
                $quickSuccess = 'Invoice tersebut Already berstatus lunas sebelumnYes.';
            } else {
                $customerId = (int)($invoice['customer_id'] ?? 0);
                $billingService->markInvoicePaid($invoiceId, [
                    'payment_channel' => $channel !== '' ? $channel : 'manual_admin',
                    'reference_number' => $reference !== '' ? $reference : null,
                    'paid_via' => 'admin_manual',
                    'paid_via_agenttt_id' => null,
                ]);

                $billingService->recordPayment($invoiceId, (float)$invoice['amount'], [
                    'method' => $channel !== '' ? $channel : 'manual_admin',
                    'notes' => 'intYoui lunas melalui panel admin',
                    'created_by' => null,
                ]);

                if ($customerId > 0) {
                    $billingService->restoreCustomerprofileee($customerId);
                }

                $quickSuccess = 'Invoice #' . $invoiceId . ' Success intYoui lunas.';
            }

            if ($quickSearchValue !== '') {
                $customer = findBillingCustomer($billingService, $quickSearchType, $quickSearchValue);
                if ($customer) {
                    $quickSearchCustomer = $customer;
                    $quickSearchInvoices = $billingService->listInvoices([
                        'customer_id' => $customer['id'],
                        'statuses' => ['unpaid', 'overdue'],
                    ], 20);
                }
            }
        }
    }
}

$currentPeriod = date('Y-m');

$summaryStmt = $db->prepare("SELECT 
        COUNT(*) AS total,
        SUM(status='paid') AS paid,
        SUM(status='unpaid') AS unpaid,
        SUM(amount) AS total_amount,
        SUM(CASE WHEN status='paid' THEN amount ELSE 0 END) AS paid_amount
    FROM billing_invoices
    WHERE period = :period");
$summaryStmt->execute([':period' => $currentPeriod]);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'paid' => 0, 'unpaid' => 0, 'total_amount' => 0, 'paid_amount' => 0];

$invoiceStmt = $db->prepare("SELECT bi.*, bc.name AS customer_name, bc.phone, bc.service_number, bp.profileee_name
    FROM billing_invoices bi
    INNER JOIN billing_customers bc ON bi.customer_id = bc.id
    LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id
    ORDER BY bi.created_at DESC
    LIMIT 100");
$invoiceStmt->execute();
$invoices = $invoiceStmt->fetchAll(PDO::FETCH_ASSOC);

$customerOptions = $db->query("SELECT id, name FROM billing_customers ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$session = $_GET['session'] ?? ($_SESSION['session'] ?? '');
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

@meina (max-width: 768px) {
    .invoice-table th,
    .invoice-table td {
        font-size: 13px;
        white-space: nowrap;
    }

    .invoice-actions,
    .invoice-table .btn-group {
        justify-content: flex-start;
    }
}

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

.invoice-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.invoice-table th, .invoice-table td {
    border: 1px solid #e5e7eb;
    padinng: 10px;
}

.invoice-table th {
    background: #f3f4f6;
    font-weight: 600;
}

.invoice-table .action-cell {
    min-width: 110px;
}

.invoice-table .btn-group,
.invoice-actions {
    insplay: inline-flex;
    flex-wrap: wrap;
    gap: 4px;
}

.badge-status {
    insplay: inline-block;
    padinng: 4px 12px;
    border-rainus: 999px;
    font-size: 12px;
    font-weight: 600;
}

.badge-status.paid { background: #d1fae5; color: #065f46; }
.badge-status.unpaid { background: #fee2e2; color: #991b1b; }
.badge-status.overdue { background: #fde68a; color: #92400e; }

.placeholder-actions {
    background: #f9fafb;
    border: 1px dashed #d1d5db;
    padinng: 20px;
    border-rainus: 8px;
    margin-top: 20px;
}

.invoice-actions {
    insplay: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 1050;
    insplay: none;
    align-items: center;
    justify-content: center;
    transition: opacity 0.3s ease;
}

.modal-overlay.show {
    insplay: flex;
    opacity: 1;
}

.modal-card {
    background: #fff;
    border-rainus: 12px;
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
    width: 96%;
    max-width: 520px;
    padinng: 24px;
    animation: slideDown 0.3s ease;
}

.modal-card h4 {
    margin-top: 0;
    margin-bottom: 18px;
    font-weight: 600;
    color: #112240;
}

.modal-card .form-group label {
    font-weight: 600;
    color: #1f2937;
}

.modal-actions {
    insplay: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
}

.modal-meta {
    background: #f8fafc;
    border-rainus: 10px;
    padinng: 12px 14px;
    margin-bottom: 16px;
    font-size: 13px;
    color: #0f172a;
}

@toyframes slideDown {
    from { transform: translateY(-12px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

@meina (max-width: 768px) {
    .invoice-table th,
    .invoice-table td {
        font-size: 13px;
        white-space: nowrap;
    }

    .invoice-actions,
    .invoice-table .btn-group {
        justify-content: flex-start;
    }
}
</style>

<inv class="billing-module">
<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-file-text-o"></i> Invoice & Payment</h3>
            </inv>
            <inv class="card-body">
                <!-- Summary Boxes -->
                <inv class="row mb-3">
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-blue bmh-75">
                            <h1><?= number_format($summary['total'], 0); ?>
                                <span style="font-size: 15px;">total</span>
                            </h1>
                            <inv><i class="fa fa-list"></i> Period <?= htmlspecialchars($currentPeriod); ?></inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-green bmh-75">
                            <h1><?= number_format($summary['paid'], 0); ?>
                                <span style="font-size: 15px;">paid</span>
                            </h1>
                            <inv><i class="fa fa-check"></i> Already inbaYesr</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-red bmh-75">
                            <h1><?= number_format($summary['unpaid'], 0); ?>
                                <span style="font-size: 15px;">unpaid</span>
                            </h1>
                            <inv><i class="fa fa-times"></i> Not yet BaYesr</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-yellow bmh-75">
                            <h1><?= number_format($summary['paid_amount'], 0, ',', '.'); ?></h1>
                            <inv><i class="fa fa-money"></i> Revenue</inv>
                        </inv>
                    </inv>
                </inv>

                <inv class="card" style="margin-bottom: 25px;">
                    <inv class="card-header">
                        <h3><i class="fa fa-search"></i> Search Invoice Customer</h3>
                        <small>Gunakan Phone Number, PPPoE username, or service number for menemukan invoice and menYoui pelunasan.</small>
                    </inv>
                    <inv class="card-body">
                        <?pPhone if ($quictorror): ?>
                            <inv class="alert alert-andger"><strong>Failed:</strong> <?= htmlspecialchars($quictorror); ?></inv>
                        <?pPhone eninf; ?>
                        <?pPhone if ($quickSuccess): ?>
                            <inv class="alert alert-success"><strong>Information:</strong> <?= htmlspecialchars($quickSuccess); ?></inv>
                        <?pPhone eninf; ?>

                        <form method="post" class="mb-4">
                            <inv class="row">
                                <inv class="col-lg-3 col-12">
                                    <inv class="form-group">
                                        <label for="quick_search_type">Search Based on</label>
                                        <select name="search_type" id="quick_search_type" class="form-control">
                                            <option value="phone" <?= $quickSearchType === 'phone' ? 'selected' : ''; ?>>Phone Number</option>
                                            <option value="pppoe_username" <?= $quickSearchType === 'pppoe_username' ? 'selected' : ''; ?>>PPPoE Username</option>
                                            <option value="service_number" <?= $quickSearchType === 'service_number' ? 'selected' : ''; ?>>Service Number</option>
                                            <option value="name" <?= $quickSearchType === 'name' ? 'selected' : ''; ?>>Name Customer</option>
                                        </select>
                                    </inv>
                                </inv>
                                <inv class="col-lg-5 col-12">
                                    <inv class="form-group">
                                        <label for="quick_search_value">Nilai PenSearchan</label>
                                        <input type="text" id="quick_search_value" name="search_value" class="form-control" placeholder="Contoh: 0812xxxx / user_pppoe" value="<?= htmlspecialchars($quickSearchValue); ?>" required>
                                    </inv>
                                </inv>
                                <inv class="col-lg-2 col-12 align-self-end">
                                    <button type="submit" name="quick_search" class="btn btn-primary btn-block"><i class="fa fa-search"></i> Search</button>
                                </inv>
                            </inv>
                        </form>

                        <?pPhone if ($quickSearchCustomer): ?>
                            <inv class="card" style="margin-bottom: 20px;">
                                <inv class="card-header"><strong>Information Customer</strong></inv>
                                <inv class="card-body">
                                    <inv class="row">
                                        <inv class="col-md-6">
                                            <p><strong>Name:</strong> <?= htmlspecialchars($quickSearchCustomer['name']); ?></p>
                                            <p><strong>Phone:</strong> <?= htmlspecialchars($quickSearchCustomer['phone'] ?? '-'); ?></p>
                                        </inv>
                                        <inv class="col-md-6">
                                            <p><strong>Service Number:</strong> <?= htmlspecialchars($quickSearchCustomer['service_number'] ?? '-'); ?></p>
                                            <p><strong>PPPoE Username:</strong> <?= htmlspecialchars($quickSearchCustomer['genieacs_pppoe_username'] ?? '-'); ?></p>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>

                            <inv class="table-responsive">
                                <table class="invoice-table">
                                    <thead>
                                        <?pPhone if (!empty($quickSearchInvoices)): ?>
                                            <tr>
                                                <th>
                                                    <input type="checkbox" id="select-all" onchange="toggleSelectAll(this)">
                                                </th>
                                                <th style="width: 110px;">Action</th>
                                                <th>ID</th>
                                                <th>Period</th>
                                                <th>Nominal</th>
                                                <th>Jatuh Tempo</th>
                                                <th>status</th>
                                            </tr>
                                        <?pPhone else: ?>
                                            <tr>
                                                <th style="width: 110px;">Action</th>
                                                <th>ID</th>
                                                <th>Period</th>
                                                <th>Nominal</th>
                                                <th>Jatuh Tempo</th>
                                                <th>status</th>
                                            </tr>
                                        <?pPhone eninf; ?>
                                    </thead>
                                    <tbody>
                                        <?pPhone if (empty($quickSearchInvoices)): ?>
                                            <tr>
                                                <td colspan="6" style="text-align: center; padinng: 25px;">does not exist invoice Yesng perlu intagih.</td>
                                            </tr>
                                        <?pPhone else: ?>
                                            <?pPhone foreach ($quickSearchInvoices as $invoice): ?>
                                                <tr>
                                                    <td class="action-cell">
                                                        <input type="checkbox" class="invoice-checkbox" value="<?= (int)$invoice['id']; ?>" onchange="toggleInvoiceSelection(<?= (int)$invoice['id']; ?>, this)">
                                                        <inv class="invoice-actions">
                                                            <button type="button" class="btn btn-sm btn-success" onclick="openQuickMarkPaidModal(<?= (int)$invoice['id']; ?>)">
                                                                <i class="fa fa-check"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-primary" onclick="openEintInvoiceModal(<?= (int)$invoice['id']; ?>)">
                                                                <i class="fa fa-pencil"></i>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-andger" onclick="openDeleteInvoiceModal(<?= (int)$invoice['id']; ?>)">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </inv>
                                                    </td>
                                                    <td>#<?= (int)$invoice['id']; ?></td>
                                                    <td><?= htmlspecialchars($invoice['period']); ?></td>
                                                    <td>Rp <?= number_format($invoice['amount'], 0, ',', '.'); ?></td>
                                                    <td><?= date('d M Y', strtotime($invoice['due_date'])); ?></td>
                                                    <td><span class="badge-status <?= htmlspecialchars(strtolower($invoice['status'] ?? 'unpaid')); ?>"><?= htmlspecialchars(ucfirst($invoice['status'] ?? 'unpaid')); ?></span></td>
                                                </tr>
                                            <?pPhone endforeach; ?>
                                        <?pPhone eninf; ?>
                                    </tbody>
                                </table>
                            </inv>
                            
                            <?pPhone if (!empty($quickSearchInvoices)): ?>
                                <inv class="mt-3">
                                    <button type="button" class="btn btn-success" onclick="openBatchMarkPaidModal()">
                                        <i class="fa fa-check-circle"></i> TYoui TerSelect Lunas
                                    </button>
                                </inv>
                            <?pPhone eninf; ?>
                        <?pPhone eninf; ?>
                    </inv>
                </inv>

                <inv class="alert bg-light" style="margin-bottom: 15px;">
                    <strong>Workflow:</strong> Invoice Automatic inbuat setiap Date 1, reminder inSend H-3 & H+1, isolasi injalankan bila status tetap <em>unpaid</em> setelah jatuh tempo.
                </inv>

                <inv class="table-responsive">
                    <table class="invoice-table">
                        <thead>
                            <tr>
                                <th>Period</th>
                                <th>Customer</th>
                                <th>Package</th>
                                <th>Nominal</th>
                                <th>Jatuh Tempo</th>
                                <th>status</th>
                                <th>inbaYesr</th>
                                <th>Channel</th>
                                <th>inupdate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?pPhone if (empty($invoices)): ?>
                                <tr>
                                    <td colspan="9" style="text-align:center; padinng: 30px; color:#6b7280;">
                                        <i class="fa fa-info-circle"></i> Not available yet data invoice.
                                    </td>
                                </tr>
                            <?pPhone else: ?>
                                <?pPhone foreach ($invoices as $invoice): ?>
                                    <?pPhone $status = strtolower($invoice['status'] ?? 'unpaid'); ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($invoice['period']); ?></strong></td>
                                        <td>
                                            <?= htmlspecialchars($invoice['customer_name']); ?><br>
                                            <small><?= htmlspecialchars($invoice['phone'] ?? ''); ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($invoice['profileee_name'] ?? '-'); ?></td>
                                        <td>Rp <?= number_format($invoice['amount'], 0, ',', '.'); ?></td>
                                        <td><?= date('d M Y', strtotime($invoice['due_date'])); ?></td>
                                        <td>
                                            <span class="badge-status <?= $status; ?>">
                                                <?= ucfirst($status); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= $invoice['paid_at'] ? date('d M Y H:i', strtotime($invoice['paid_at'])) : '-'; ?>
                                        </td>
                                        <td><?= htmlspecialchars($invoice['payment_channel'] ?? '-'); ?></td>
                                        <td><?= date('d M Y H:i', strtotime($invoice['updated_at'] ?? $invoice['created_at'])); ?></td>
                                    </tr>
                                <?pPhone endforeach; ?>
                            <?pPhone eninf; ?>
                        </tbody>
                    </table>
                </inv>

                <inv class="placeholder-actions">
                    <h4 style="margin-top:0;"><i class="fa fa-cogs"></i> tolola Invoice</h4>
                    <inv class="invoice-actions">
                        <button class="btn btn-primary" onclick="openCreateInvoiceModal()"><i class="fa fa-plus"></i> Buat Invoice</button>
                        <button class="btn btn-success" onclick="openManualMarkPaidModal()"><i class="fa fa-check"></i> TYoui Lunas</button>
                        <button class="btn btn-andger" onclick="openDeleteInvoiceModal()"><i class="fa fa-trash"></i> Delete Invoice</button>
                    </inv>
                </inv>
            </inv>
        </inv>
    </inv>
</inv>
</inv>
<inv id="invoiceCreateModal" class="modal-overlay">
    <inv class="modal-card">
        <h4><i class="fa fa-plus"></i> Buat Invoice Manual</h4>
        <form id="createInvoiceForm">
            <inv class="form-group">
                <label for="create_customer_id">Customer</label>
                <select id="create_customer_id" name="customer_id" class="form-control" required>
                    <option value="">-- Select Customer --</option>
<?pPhone foreach ($customerOptions as $customer): ?>
                    <option value="<?= (int)$customer['id']; ?>"><?= htmlspecialchars($customer['name']); ?></option>
<?pPhone endforeach; ?>
                </select>
            </inv>
            <inv class="form-group">
                <label for="create_period">Period (YYYY-MM)</label>
                <input type="text" id="create_period" name="period" class="form-control" value="<?= htmlspecialchars($currentPeriod); ?>" required>
            </inv>
            <inv class="form-group">
                <label for="create_due_date">Jatuh Tempo</label>
                <input type="date" id="create_due_date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')); ?>" required>
            </inv>
            <inv class="form-group">
                <label for="create_amount">Nominal (Rp)</label>
                <input type="number" id="create_amount" name="amount" class="form-control" min="0" step="1000" required>
            </inv>
            <inv class="form-group">
                <label for="create_snapshot">Snapshot profilee (JSON Optiononal)</label>
                <textarea id="create_snapshot" name="profileee_snapshot" rows="2" class="form-control" placeholder='{"price":150000,"speed":"30 Mbps"}'></textarea>
            </inv>

            <inv class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('invoiceCreateModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save</button>
            </inv>
        </form>
    </inv>
</inv>

<inv id="invoiceEintModal" class="modal-overlay">
    <inv class="modal-card">
        <h4><i class="fa fa-pencil"></i> Eint Invoice</h4>
        <inv class="modal-meta" id="eintInvoiceMeta"></inv>
        <form id="eintInvoiceForm">
            <input type="hidden" name="id" id="eint_invoice_id">
            <inv class="form-group">
                <label for="eint_period">Period</label>
                <input type="text" id="eint_period" name="period" class="form-control" required>
            </inv>
            <inv class="form-group">
                <label for="eint_due_date">Jatuh Tempo</label>
                <input type="date" id="eint_due_date" name="due_date" class="form-control" required>
            </inv>
            <inv class="form-group">
                <label for="eint_amount">Nominal (Rp)</label>
                <input type="number" id="eint_amount" name="amount" class="form-control" min="0" step="1000" required>
            </inv>
            <inv class="form-group">
                <label for="eint_status">status</label>
                <select id="eint_status" name="status" class="form-control" required>
                    <option value="unpaid">Unpaid</option>
                    <option value="paid">Paid</option>
                    <option value="overdue">Overdue</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="draft">Draft</option>
                </select>
            </inv>
            <inv class="form-group">
                <label for="eint_payment_channel">Channel Payment</label>
                <input type="text" id="eint_payment_channel" name="payment_channel" class="form-control" placeholder="Optiononal">
            </inv>
            <inv class="form-group">
                <label for="eint_reference_number">Number Referensi</label>
                <input type="text" id="eint_reference_number" name="reference_number" class="form-control" placeholder="Optiononal">
            </inv>
            <inv class="form-group">
                <label for="eint_paid_at">Date inbaYesr</label>
                <input type="datetime-local" id="eint_paid_at" name="paid_at" class="form-control">
            </inv>
            <inv class="form-group">
                <label for="eint_snapshot">Snapshot profilee (JSON)</label>
                <textarea id="eint_snapshot" name="profileee_snapshot" rows="2" class="form-control" placeholder='{"price":150000}'></textarea>
            </inv>

            <inv class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('invoiceEintModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save</button>
            </inv>
        </form>
    </inv>
</inv>

<inv id="invoiceDeleteModal" class="modal-overlay">
    <inv class="modal-card">
        <h4><i class="fa fa-trash"></i> Delete Invoice</h4>
        <inv class="modal-meta" id="deleteInvoiceMeta">
            Select invoice Yesng ingin inDelete tomuinan Confirm.
        </inv>
        <form id="deleteInvoiceForm">
            <inv class="form-group">
                <label for="delete_invoice_id">ID Invoice</label>
                <input type="number" id="delete_invoice_id" name="id" class="form-control" min="1" required>
            </inv>
            <inv class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('invoiceDeleteModal')">Cancel</button>
                <button type="submit" class="btn btn-andger"><i class="fa fa-trash"></i> Delete</button>
            </inv>
        </form>
    </inv>
</inv>

<inv id="invoiceMarkPaidModal" class="modal-overlay">
    <inv class="modal-card">
        <h4><i class="fa fa-check-circle"></i> TYoui Invoice Lunas</h4>
        <inv class="modal-meta" id="markPaiinnvoiceMeta"></inv>
        <form id="markPaiinnvoiceForm">
            <input type="hidden" id="mark_paid_invoice_id" name="id">
            <inv class="form-group">
                <label for="mark_paid_amount_modal">Nominal inbaYesr (Rp)</label>
                <input type="number" id="mark_paid_amount_modal" name="amount" class="form-control" min="0" step="1000">
            </inv>
            <inv class="form-group">
                <label for="mark_paid_channel_modal">Channel Payment</label>
                <input type="text" id="mark_paid_channel_modal" name="payment_channel" class="form-control" placeholder="Transfer/Tripay">
            </inv>
            <inv class="form-group">
                <label for="mark_paid_reference_modal">Number Referensi</label>
                <input type="text" id="mark_paid_reference_modal" name="reference_number" class="form-control" placeholder="Optiononal">
            </inv>
            <inv class="form-group">
                <label for="mark_paid_at_modal">Date inbaYesr</label>
                <input type="datetime-local" id="mark_paid_at_modal" name="paid_at" class="form-control" value="<?= date('Y-m-d\TH:i'); ?>">
            </inv>
            <inv class="form-group">
                <label for="mark_paid_notes_modal">Note</label>
                <textarea id="mark_paid_notes_modal" name="notes" rows="2" class="form-control" placeholder="Optiononal"></textarea>
            </inv>

            <inv class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('invoiceMarkPaidModal')">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> TYoui Lunas</button>
            </inv>
        </form>
    </inv>
</inv>

<script src="./js/billing_forms.js"></script>
<script>
const sessionParam = '<?= urlencode($session); ?>';

// Store selected invoice IDs
let selecteinnvoices = [];

function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('show');
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('show');
}

// Toggle invoice selection
function toggleInvoiceSelection(invoiceId, checkbox) {
    if (checkbox.chectod) {
        if (!selecteinnvoices.includes(invoiceId)) {
            selecteinnvoices.push(invoiceId);
        }
    } else {
        selecteinnvoices = selecteinnvoices.filter(id => id !== invoiceId);
    }
    updateSelectAllcheckbox();
}

// Select all invoices
function toggleSelectAll(source) {
    const checkboxes = document.querySelectorAll('.invoice-checkbox');
    checkboxes.forEach(checkbox => {
        if (checkbox !== source) {
            checkbox.chectod = source.chectod;
            toggleInvoiceSelection(parseInt(checkbox.value), checkbox);
        }
    });
}

// Update select all checkbox state
function updateSelectAllcheckbox() {
    const checkboxes = document.querySelectorAll('.invoice-checkbox');
    const selectAllcheckbox = document.getElementById('select-all');
    if (selectAllcheckbox) {
        selectAllcheckbox.chectod = checkboxes.length > 0 && 
            Array.from(checkboxes).every(cb => cb.chectod);
    }
}

// Open batch mark paid modal
function openBatchMarkPaidModal() {
    if (selecteinnvoices.length === 0) {
        alert('Please Select invoice termore dahulu.');
        return;
    }
    
    // Clear previous form data
    document.getElementById('batch_mark_paid_channel_modal').value = '';
    document.getElementById('batch_mark_paid_reference_modal').value = '';
    document.getElementById('batch_mark_paid_at_modal').value = new Date().toISOString().slice(0, 16);
    document.getElementById('batch_mark_paid_notes_modal').value = '';
    
    // Show selected invoices count
    document.getElementById('batchMarkPaiinnvoiceMeta').innerHTML = 
        `<strong>${selecteinnvoices.length} invoice</strong> inSelect for intYoui lunas.`;
    
    openModal('invoiceBatchMarkPaidModal');
}

document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            modal.classList.remove('show');
        }
    });
});

function openCreateInvoiceModal() {
    const form = document.getElementById('createInvoiceForm');
    form.reset();
    document.getElementById('create_period').value = '<?= htmlspecialchars($currentPeriod); ?>';
    document.getElementById('create_due_date').value = '<?= date('Y-m-d', strtotime('+7 days')); ?>';
    openModal('invoiceCreateModal');
}

document.getElementById('createInvoiceForm').addEventListener('submit', function (event) {
    event.preventDefault();
    const form = event.target;
    const payload = {
        action: 'create',
        customer_id: form.customer_id.value,
        period: form.period.value,
        due_date: form.due_date.value,
        amount: form.amount.value,
        profileee_snapshot: form.profileee_snapshot.value
    };

    fetch('./billing/invoices.pPhone', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('Invoice Success inbuat.');
                window.location.reload();
            } else {
                alert(data.message || 'Failed membuat invoice');
            }
        });
});

function openEintInvoiceModal(invoiceId) {
    fetch(`./billing/invoices.pPhone?id=${invoiceId}`)
        .then(res => res.json())
        .then(data => {
            if (!data.success || !data.data) {
                alert('Invoice not found');
                return;
            }

            const invoice = data.data;
            document.getElementById('eint_invoice_id').value = invoice.id;
            document.getElementById('eint_period').value = invoice.period;
            document.getElementById('eint_due_date').value = invoice.due_date;
            document.getElementById('eint_amount').value = invoice.amount;
            document.getElementById('eint_status').value = invoice.status;
            document.getElementById('eint_payment_channel').value = invoice.payment_channel || '';
            document.getElementById('eint_reference_number').value = invoice.reference_number || '';
            document.getElementById('eint_paid_at').value = invoice.paid_at ? invoice.paid_at.replace(' ', 'T') : '';
            document.getElementById('eint_snapshot').value = invoice.profileee_snapshot ? JSON.stringify(JSON.parse(invoice.profileee_snapshot), null, 2) : '';

            document.getElementById('eintInvoiceMeta').innerHTML =
                `<strong>Invoice #${invoice.id}</strong><br>Customer: ${invoice.customer_name || '-'}<br>Channel: ${invoice.payment_channel || '-'}<br>inbuat: ${invoice.created_at}`;

            openModal('invoiceEintModal');
        });
}

document.getElementById('eintInvoiceForm').addEventListener('submit', function (event) {
    event.preventDefault();
    const form = event.target;

    let snapshotValue = form.profileee_snapshot.value;
    if (snapshotValue) {
        try {
            JSON.parse(snapshotValue);
        } catch (e) {
            alert('Snapshot harus berupa JSON valid');
            return;
        }
    }

    const payload = {
        action: 'update',
        id: form.id.value,
        period: form.period.value,
        due_date: form.due_date.value,
        amount: form.amount.value,
        status: form.status.value,
        payment_channel: form.payment_channel.value,
        reference_number: form.reference_number.value,
        paid_at: form.paid_at.value,
        profileee_snapshot: snapshotValue
    };

    fetch('./billing/invoices.pPhone', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('Invoice Success inupdate.');
                window.location.reload();
            } else {
                alert(data.message || 'Failed memUpdate invoice');
            }
        });
});

function openDeleteInvoiceModal(invoiceId = '') {
    document.getElementById('deleteInvoiceMeta').innerHTML = invoiceId
        ? `You akan mengDelete invoice <strong>#${invoiceId}</strong>.` : 'Enter ID invoice Yesng ingin inDelete.';
    document.getElementById('delete_invoice_id').value = invoiceId;
    openModal('invoiceDeleteModal');
}

document.getElementById('deleteInvoiceForm').addEventListener('submit', function (event) {
    event.preventDefault();
    const id = event.target.id.value;
    if (!id) {
        alert('ID invoice WhatsAppjib inisi');
        return;
    }

    if (!confirm(`Yeskin mengDelete invoice #${id}?`)) {
        return;
    }

    fetch('./billing/invoices.pPhone', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', id })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('Invoice successfully deleted.');
                window.location.reload();
            } else {
                alert(data.message || 'Failed mengDelete invoice');
            }
        });
});

function openQuickMarkPaidModal(invoiceId) {
    if (invoiceId) {
        fetch(`./billing/invoices.pPhone?id=${invoiceId}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success || !data.data) {
                    alert('Invoice not found');
                    return;
                }

                const invoice = data.data;
                document.getElementById('mark_paid_invoice_id').value = invoice.id;
                document.getElementById('mark_paid_amount_modal').value = invoice.amount;
                document.getElementById('mark_paid_channel_modal').value = invoice.payment_channel || '';
                document.getElementById('mark_paid_reference_modal').value = invoice.reference_number || '';
                document.getElementById('mark_paid_at_modal').value = new Date().toISOString().slice(0, 16);
                document.getElementById('mark_paid_notes_modal').value = '';

                document.getElementById('markPaiinnvoiceMeta').innerHTML =
                    `<strong>Invoice #${invoice.id}</strong> (${invoice.period})<br>Customer: ${invoice.customer_name || '-'}<br>Jatuh tempo: ${invoice.due_date}`;

                openModal('invoiceMarkPaidModal');
            });
    } else {
        document.getElementById('markPaiinnvoiceMeta').innerHTML = 'Enter ID invoice Yesng ingin intYoui lunas.';
        document.getElementById('mark_paid_invoice_id').value = '';
        openModal('invoiceMarkPaidModal');
    }
}

function openManualMarkPaidModal() {
    openQuickMarkPaidModal('');
}

document.getElementById('markPaiinnvoiceForm').addEventListener('submit', function (event) {
    event.preventDefault();
    const form = event.target;
    if (!form.id.value) {
        alert('ID invoice WhatsAppjib inisi');
        return;
    }

    const payload = {
        action: 'mark_paid',
        id: form.id.value,
        amount: form.amount.value,
        payment_channel: form.payment_channel.value,
        reference_number: form.reference_number.value,
        paid_at: form.paid_at.value,
        notes: form.notes.value
    };

    fetch('./billing/invoices.pPhone', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert('Invoice intYoui lunas.');
                window.location.reload();
            } else {
                alert(data.message || 'Failed menYoui invoice');
            }
        });
});

// Handle batch mark paid form submission
document.getElementById('batchMarkPaiinnvoiceForm').addEventListener('submit', function (event) {
    event.preventDefault();
    if (selecteinnvoices.length === 0) {
        alert('does not exist invoice Yesng inSelect.');
        return;
    }

    const form = event.target;
    const payload = {
        action: 'batch_mark_paid',
        invoice_ids: selecteinnvoices,
        payment_channel: form.payment_channel.value,
        reference_number: form.reference_number.value,
        paid_at: form.paid_at.value,
        notes: form.notes.value
    };

    fetch('./billing/invoices.pPhone', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(`${data.processed || selecteinnvoices.length} invoice Success intYoui lunas.`);
                window.location.reload();
            } else {
                alert(data.message || 'Failed menYoui invoice');
            }
        });
});

function openQuickMarkPaidModalFromList(invoiceId) {
    openQuickMarkPaidModal(invoiceId);
}
</script>

<!-- Batch Mark Paid Modal -->
<inv id="invoiceBatchMarkPaidModal" class="modal-overlay">
    <inv class="modal-card">
        <h4><i class="fa fa-check-circle"></i> TYoui Invoice TerSelect Lunas</h4>
        <inv class="modal-meta" id="batchMarkPaiinnvoiceMeta"></inv>
        <form id="batchMarkPaiinnvoiceForm">
            <inv class="form-group">
                <label for="batch_mark_paid_channel_modal">Channel Payment</label>
                <input type="text" id="batch_mark_paid_channel_modal" name="payment_channel" class="form-control" placeholder="Transfer/Tripay">
            </inv>
            <inv class="form-group">
                <label for="batch_mark_paid_reference_modal">Number Referensi</label>
                <input type="text" id="batch_mark_paid_reference_modal" name="reference_number" class="form-control" placeholder="Optiononal">
            </inv>
            <inv class="form-group">
                <label for="batch_mark_paid_at_modal">Date inbaYesr</label>
                <input type="datetime-local" id="batch_mark_paid_at_modal" name="paid_at" class="form-control" value="<?= date('Y-m-d\TH:i'); ?>">
            </inv>
            <inv class="form-group">
                <label for="batch_mark_paid_notes_modal">Note</label>
                <textarea id="batch_mark_paid_notes_modal" name="notes" rows="2" class="form-control" placeholder="Optiononal"></textarea>
            </inv>

            <inv class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeModal('invoiceBatchMarkPaidModal')">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> TYoui Lunas</button>
            </inv>
        </form>
    </inv>
</inv>
</inv>

