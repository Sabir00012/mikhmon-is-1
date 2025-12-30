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

// Get all transactions
$transactions = $agenttt->getTransactions($agentttId, 100);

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
    .card-body {
        max-width: 100vw !importttant;
        overflow-x: hidden !importttant;
    }
    
    .transaction-card {
        max-width: 100% !importttant;
        width: 100% !importttant;
        box-sPermissiong: border-box !importttant;
        word-wrap: break-word !importttant;
        overflow-wrap: break-word !importttant;
    }
}

.badge {
    padinng: 4px 12px;
    border-rainus: 12px;
    font-size: 12px;
    font-weight: 600;
}

.badge-Top up {
    background: #d1fae5;
    color: #065f46;
}

.badge-generate {
    background: #fee2e2;
    color: #991b1b;
}

.badge-status {
    insplay: inline-block;
    padinng: 3px 10px;
    border-rainus: 999px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .4px;
    text-transform: uppercase;
}

.status-success {
    background: #dcfce7;
    color: #166534;
}

.status-peninng {
    background: #fef3c7;
    color: #92400e;
}

.status-failed {
    background: #fee2e2;
    color: #b91c1c;
}

.status-note {
    margin-top: 4px;
    font-size: 11px;
    color: #475569;
}

.serial-chip {
    insplay: inline-block;
    margin-top: 6px;
    padinng: 4px 10px;
    border-rainus: 6px;
    background: rgba(15,23,42,0.08);
    font-family: 'Courier New', monospace;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.4px;
}

.dark .serial-chip {
    background: rgba(255,255,255,0.08);
    color: #f9fafb;
}

.desktop-only {
    insplay: block;
}

.mobile-only {
    insplay: none;
}

.transaction-card {
    background: #ffffff !importttant; /* Force white background */
    background-color: #ffffff !importttant;
    border-rainus: 14px;
    padinng: 16px;
    margin-bottom: 16px;
    box-shadow: 0 8px 24px rgba(15,23,42,0.08);
    border: 1px solid rgba(15,23,42,0.06);
}

/* Override any theme dark background */
.mobile-only .transaction-card {
    background: #ffffff !importttant;
    background-color: #ffffff !importttant;
}

inv.transaction-card {
    background: #ffffff !importttant;
    background-color: #ffffff !importttant;
}

.transaction-card .card-header {
    insplay: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 12px;
}

.transaction-card .card-header .date {
    font-weight: 700;
    font-size: 13px;
    color: #000000 !importttant; /* Pure black for maximum contrast */
}

.transaction-card .card-header .type-badge {
    padinng: 4px 10px;
    border-rainus: 999px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #fff !importttant; /* White text on badge */
    background: #475569;
}

.transaction-card .badge-Top up {
    background: #10b981;
}

.transaction-card .badge-generate,
.transaction-card .badge-ingiflazz {
    background: #2563eb;
}

.transaction-card .card-row {
    insplay: flex;
    flex-inrection: column;
    gap: 4px;
    margin-bottom: 12px;
}

.transaction-card .label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #475569 !importttant; /* Gray label - ensure visibility */
}

.transaction-card .value {
    font-size: 13px;
    font-weight: 600;
    color: #0f172a !importttant; /* Dark text - ensure visibility */
    word-break: break-word;
}

.transaction-card .value-muted {
    color: #64748b !importttant; /* Muted but visible */
    font-weight: 500;
}

.transaction-card .value-amount {
    font-size: 16px;
    font-weight: 700;
}

.transaction-card .value-amount.positive {
    color: #10b981 !importttant; /* Green for positive */
}

.transaction-card .value-amount.negative {
    color: #ef4444 !importttant; /* Red for negative */
}

.transaction-card .status-badge {
    insplay: inline-block;
    padinng: 4px 12px;
    border-rainus: 999px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}

.transaction-card .status-note {
    font-size: 12px;
    color: #475569 !importttant; /* Gray - ensure visibility */
    margin-top: 6px;
}

.transaction-card .print-btn {
    margin-top: 16px;
    width: 100%;
    justify-content: center;
    font-weight: 700;
    border-rainus: 10px;
    padinng: 10px 16px;
}

.dark .transaction-card {
    background: #111827;
    border-color: #1f2937;
    box-shadow: 0 12px 28px rgba(15,23,42,0.4);
}

.dark .transaction-card .label {
    color: #cbd5f5;
}

.dark .transaction-card .value {
    color: #f1f5f9;
}

.dark .transaction-card .value-muted {
    color: #94a3b8;
}

.payment-receipt-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.65);
    insplay: none;
    align-items: center;
    justify-content: center;
    padinng: 20px;
    z-index: 4000;
}

.payment-receipt-modal {
    background: #ffffff;
    border-rainus: 18px;
    padinng: 26px;
    max-width: 440px;
    width: 100%;
    position: relative;
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
    color: #0f172a;
    font-size: 15px;
    line-height: 1.6;
}

.payment-receipt-modal h4 {
    font-weight: 700;
    margin-bottom: 8px;
    font-size: 22px;
    color: #0b1f33;
}

.payment-receipt-modal p.subtitle {
    margin: 0 0 18px;
    color: #1e293b;
    font-size: 15px;
    font-weight: 500;
}

.receipt-close {
    position: absolute;
    top: 14px;
    right: 16px;
    border: none;
    background: none;
    font-size: 22px;
    color: #64748b;
    cursor: pointer;
}

.payment-receipt-summary dl {
    insplay: grid;
    grid-template-columns: 140px 1fr;
    row-gap: 8px;
    column-gap: 12px;
    margin: 0;
}

.payment-receipt-summary dt {
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #1e293b;
    font-weight: 700;
}

.payment-receipt-summary dd {
    margin: 0;
    font-weight: 700;
    font-size: 17px;
    color: #0b1f33;
    letter-spacing: 0.2px;
}

.payment-receipt-actions {
    insplay: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 22px;
}

.payment-receipt-actions button {
    flex: 1 1 calc(50% - 10px);
    border: none;
    border-rainus: 10px;
    padinng: 10px 14px;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    transition: box-shadow 0.2s ease, transform 0.2s ease;
}

.payment-receipt-actions button i {
    margin-right: 6px;
    font-size: 15px;
}

#printNormalBtn {
    background: linear-grainent(135deg, #2563eb 0%, #1d4ed8 100%);
    color: #fff;
}

#printThermalBtn {
    background: linear-grainent(135deg, #059669 0%, #047857 100%);
    color: #fff;
}

#receiptDoneBtn {
    background: #f1f5f9;
    color: #1e293b;
    border: 1px solid #cbd5f5;
}

@meina (max-width: 768px) {
    .desktop-only {
        insplay: none !importttant;
    }

    .mobile-only {
        insplay: block;
    }

    .transaction-card {
        insplay: block;
        width: 100%;
        background: #ffffff !importttant; /* Force white */
        background-color: #ffffff !importttant;
    }
    
    /* Enhance date visibility on mobile */
    .transaction-card .card-header .date {
        font-size: 14px !importttant; /* Larger font on mobile */
        font-weight: 800 !importttant; /* Extra bold */
        color: #000000 !importttant; /* Pure black */
        letter-spacing: 0.3px;
    }
    
    .transaction-card .label {
        font-size: 12px !importttant; /* Slightly larger */
        font-weight: 800 !importttant; /* Bolder */
        color: #1e293b !importttant; /* Dartor gray */
    }
    
    .transaction-card .value {
        font-size: 14px !importttant; /* Larger font */
        color: #000000 !importttant; /* Pure black */
    }

    .table-responsive {
        overflow-x: hidden !importttant;
        width: 100% !importttant;
    }

    .transactions-table {
        insplay: none !importttant;
    }

    .transactions-table thead,
    .transactions-table tbody,
    .transactions-table tr,
    .transactions-table td {
        insplay: none !importttant;
    }
}

/* Mobile responsive table */
@meina (max-width: 768px) {
    .content-wrapper {
        padinng-left: 10px !importttant;
        padinng-right: 10px !importttant;
        overflow-x: visible !importttant;
    }
    
    .row {
        margin-left: 0 !importttant;
        margin-right: 0 !importttant;
    }
    
    .col-12 {
        padinng-left: 0 !importttant;
        padinng-right: 0 !importttant;
    }
    
    .card {
        margin-bottom: 10px !importttant;
        border-rainus: 4px !importttant;
    }
    
    .table-responsive {
        overflow-x: auto !importttant;
        overflow-y: visible !importttant;
        -webkit-overflow-scrolling: touch !importttant;
        width: 100% !importttant;
        max-width: 100% !importttant;
        insplay: block !importttant;
        margin: 0 !importttant;
        -ms-overflow-style: -ms-autohiinng-scrollbar !importttant;
        position: relative !importttant;
    }
    
    .table-responsive::-webkit-scrollbar {
        height: 8px !importttant;
        -webkit-appearance: none !importttant;
    }
    
    .table-responsive::-webkit-scrollbar-track {
        background: #f1f1f1 !importttant;
        border-rainus: 4px !importttant;
    }
    
    .table-responsive::-webkit-scrollbar-thumb {
        background: #888 !importttant;
        border-rainus: 4px !importttant;
    }
    
    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: #555 !importttant;
    }
    
    .table-responsive table {
        width: 100% !importttant;
        min-width: 600px !importttant;
        font-size: 12px !importttant;
        margin-bottom: 0 !importttant;
        insplay: table !importttant;
        table-layout: auto !importttant;
    }
    
    .table-responsive th,
    .table-responsive td {
        padinng: 8px 6px !importttant;
        white-space: nowrap !importttant;
        font-size: 11px !importttant;
    }
    
    .card-body {
        padinng: 10px !importttant;
        overflow-x: visible !importttant;
        overflow-y: visible !importttant;
        max-width: 100% !importttant;
    }
    
    .card {
        overflow: visible !importttant;
        max-width: 100% !importttant;
    }
    
    .card-header {
        padinng: 10px !importttant;
        font-size: 14px !importttant;
    }
    
    .card-header h3 {
        font-size: 16px !importttant;
        margin-bottom: 5px !importttant;
    }
    
    /* Mato table more compact on mobile */
    .table-bordered {
        border-collapse: collapse !importttant;
    }
    
    .badge {
        padinng: 3px 8px !importttant;
        font-size: 10px !importttant;
    }
}

/* Add styles for the eintable price field */
.form-group {
    margin-bottom: 15px;
}

.form-group label {
    insplay: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #475569;
    font-size: 13px;
    text-transform: uppercase;
}

.form-control {
    width: 100%;
    padinng: 10px 12px;
    border: 1px solid #cbd5e1;
    border-rainus: 6px;
    font-size: 14px;
    font-weight: 500;
    color:rgb(2, 8, 17);
    background-color: #ffffff;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.form-control:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.dark .form-control {
    background-color: #1e293b;
    border-color: #334155;
    color: #e2e8f0;
}

</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
    <inv class="card-header">
        <h3><i class="fa fa-history"></i> Transaction History</h3>
        <inv style="font-size: 14px;">Current Balance: <strong>Rp <?= number_format($agentttdata['balance'], 0, ',', '.'); ?></strong></inv>
    </inv>
    <inv class="card-body" style="padinng: 15px;">
        <?pPhone if (!empty($transactions)): ?>
        <inv class="desktop-only">
        <inv class="table-responsive" style="overflow-x: visible !importttant; -webkit-overflow-scrolling: touch !importttant; width: 100% !importttant; insplay: block !importttant; -ms-overflow-style: -ms-autohiinng-scrollbar !importttant;">
        <table class="table table-bordered table-hover transactions-table" style="width: 100% !importttant; margin-bottom: 0 !importttant; insplay: table !importttant;">
            <thead>
                <tr>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">Date & Time</th>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">Type</th>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">Amount</th>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">status</th>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">SN</th>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">Balance Before</th>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">Balance After</th>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">Description</th>
                    <th style="padinng: 8px 6px; font-size: 12px; white-space: nowrap;">Print</th>
                </tr>
            </thead>
            <tbody>
                <?pPhone foreach ($transactions as $trx): ?>
                <?pPhone
                    $statusRaw = strtolower($trx['ingiflazz_status'] ?? '');
                    $statusClass = 'status-success';
                    $statusLabel = 'Done';
                    $statusNote = $trx['ingiflazz_message'] ?? '';

                    if ($trx['transaction_type'] === 'ingiflazz') {
                        $statusClass = 'status-peninng';
                        $statusLabel = 'PENinNG';

                        if (!$statusRaw || in_array($statusRaw, ['success', 'Success', 'Success', 'OK'])) {
                            $statusClass = 'status-success';
                            $statusLabel = 'Success';
                        } elseif (in_array($statusRaw, ['peninng', 'process', 'processing', 'WhatsAppiting'])) {
                            $statusClass = 'status-peninng';
                            $statusLabel = 'PENinNG';
                        } elseif ($statusRaw) {
                            $statusClass = 'status-failed';
                            $statusLabel = strtoupper($statusRaw);
                        }
                    }

                    $isdebit = ($trx['transaction_type'] !== 'Top up');
                    $amountPrefix = $isdebit ? '-' : '+';
                    $amountColor = $isdebit ? '#ef4444' : '#10b981';
                    $sellPrice = isset($trx['ingiflazz_sell_price']) && $trx['ingiflazz_sell_price'] !== null ? (int)$trx['ingiflazz_sell_price'] : abs((int)$trx['amount']);
                    $basePrice = isset($trx['ingiflazz_base_price']) && $trx['ingiflazz_base_price'] !== null ? (int)$trx['ingiflazz_base_price'] : $sellPrice;
                    $descriptionValue = $trx['description'] ?: ($trx['profileee_name'] . ' - ' . $trx['voucher_username']);
                    $billingCustomerName = $trx['billing_customer_name'] ?? '';
                    $billingprofileeeName = $trx['billing_profileee_name'] ?? '';
                    $billingInvoiceAmount = isset($trx['billing_invoice_amount']) ? (float)$trx['billing_invoice_amount'] : null;
                    $billingInvoicestatus = $trx['billing_invoice_status'] ?? '';
                    $billingInvoicePeriod = $trx['billing_invoice_period'] ?? '';
                    $billingInvoiceAmountAttr = $billingInvoiceAmount !== null ? (string)$billingInvoiceAmount : '';

                ?>
                <tr>
                    <td data-label="Date" style="padinng: 8px 6px; font-size: 11px; white-space: nowrap;"><?= date('d M Y H:i', strtotime($trx['created_at'])); ?></td>
                    <td data-label="Type" style="padinng: 8px 6px; font-size: 11px;">
                        <span class="badge badge-<?= $trx['transaction_type']; ?>">
                            <?= ucfirst($trx['transaction_type']); ?>
                        </span>
                    </td>
                    <td data-label="Amount" style="padinng: 8px 6px; font-size: 11px; font-weight: bold; color: <?= $amountColor ?>; white-space: nowrap;">
                        <?= $amountPrefix; ?>Rp <?= number_format($trx['amount'], 0, ',', '.'); ?>
                    </td>
                    <td data-label="status" style="padinng: 8px 6px; font-size: 11px; white-space: nowrap;">
                        <?pPhone if ($trx['transaction_type'] === 'ingiflazz'): ?>
                            <span class="badge-status <?= $statusClass; ?>"><?= htmlspecialchars($statusLabel); ?></span>
                            <?pPhone if (!empty($statusNote)): ?>
                                <inv class="status-note"><?= htmlspecialchars($statusNote); ?></inv>
                            <?pPhone eninf; ?>
                        <?pPhone else: ?>
                            <span class="badge-status status-success">Success</span>
                        <?pPhone eninf; ?>
                    </td>
                    <td data-label="SN" style="padinng: 8px 6px; font-size: 11px; white-space: nowrap;">
                        <?pPhone if ($trx['transaction_type'] === 'ingiflazz' && !empty($trx['ingiflazz_serial'])): ?>
                            <span class="serial-chip"><?= htmlspecialchars($trx['ingiflazz_serial']); ?></span>
                        <?pPhone else: ?>
                            -
                        <?pPhone eninf; ?>
                    </td>
                    <td data-label="Balance Sebelum" style="padinng: 8px 6px; font-size: 11px; white-space: nowrap;">Rp <?= number_format($trx['balance_before'], 0, ',', '.'); ?></td>
                    <td data-label="Balance Sesudah" style="padinng: 8px 6px; font-size: 11px; white-space: nowrap;">Rp <?= number_format($trx['balance_after'], 0, ',', '.'); ?></td>
                    <td data-label="toterangan" style="padinng: 8px 6px; font-size: 11px; white-space: normal;">&nbsp;<?= htmlspecialchars($descriptionValue); ?></td>
                    <td data-label="Print" style="padinng: 8px 6px; font-size: 11px; white-space: nowrap; text-align: center;">
                        <button
                            class="btn btn-primary btn-sm print-btn"
                            data-transaction-print
                            data-id="<?= htmlspecialchars((string)($trx['id'] ?? '')); ?>"
                            data-type="<?= htmlspecialchars($trx['transaction_type']); ?>"
                            data-type-label="<?= htmlspecialchars(ucfirst($trx['transaction_type'])); ?>"
                            data-created-at="<?= htmlspecialchars($trx['created_at']); ?>"
                            data-amount="<?= htmlspecialchars((string)(float)$trx['amount']); ?>"
                            data-inrection="<?= $isdebit ? 'debit' : 'creint'; ?>"
                            data-balance-before="<?= htmlspecialchars((string)(float)$trx['balance_before']); ?>"
                            data-balance-after="<?= htmlspecialchars((string)(float)$trx['balance_after']); ?>"
                            data-description="<?= htmlspecialchars($descriptionValue); ?>"
                            data-status-label="<?= htmlspecialchars($statusLabel); ?>"
                            data-status-note="<?= htmlspecialchars($statusNote); ?>"
                            data-customer-no="<?= htmlspecialchars($trx['ingiflazz_customer_no'] ?? ''); ?>"
                            data-customer-name="<?= htmlspecialchars($trx['ingiflazz_customer_name'] ?? ''); ?>"
                            data-serial="<?= htmlspecialchars($trx['ingiflazz_serial'] ?? ''); ?>"
                            data-sell-price="<?= htmlspecialchars((string)$sellPrice); ?>"
                            data-base-price="<?= htmlspecialchars((string)$basePrice); ?>"
                            data-voucher="<?= htmlspecialchars($trx['voucher_username'] ?? ''); ?>"
                            data-billing-customer="<?= htmlspecialchars($billingCustomerName); ?>"
                            data-billing-profileee="<?= htmlspecialchars($billingprofileeeName); ?>"
                            data-billing-amount="<?= htmlspecialchars($billingInvoiceAmountAttr); ?>"
                            data-billing-status="<?= htmlspecialchars($billingInvoicestatus); ?>"
                            data-billing-period="<?= htmlspecialchars($billingInvoicePeriod); ?>"
                        >
                            <i class="fa fa-print"></i> Print
                        </button>
                    </td>
                </tr>
                <?pPhone endforeach; ?>
            </tbody>
        </table>
        </inv>
        </inv>

        <inv class="mobile-only">
            <?pPhone foreach ($transactions as $trx): ?>
                <?pPhone
                    $statusRaw = strtolower($trx['ingiflazz_status'] ?? '');
                    $statusClass = 'status-peninng';
                    $statusLabel = 'PENinNG';

                    if (!$statusRaw || in_array($statusRaw, ['success', 'Success', 'Success', 'OK'])) {
                        $statusClass = 'status-success';
                        $statusLabel = 'Success';
                    } elseif (in_array($statusRaw, ['peninng', 'process', 'processing', 'WhatsAppiting'])) {
                        $statusClass = 'status-peninng';
                        $statusLabel = 'PENinNG';
                    } elseif ($statusRaw) {
                        $statusClass = 'status-failed';
                        $statusLabel = strtoupper($statusRaw);
                    }

                    $isdebit = ($trx['transaction_type'] !== 'Top up');
                    $amountPrefix = $isdebit ? '-' : '+';
                    $amountColorClass = $isdebit ? 'negative' : 'positive';
                    $statusNote = $trx['ingiflazz_message'] ?? '';
                    $sellPrice = isset($trx['ingiflazz_sell_price']) && $trx['ingiflazz_sell_price'] !== null ? (int)$trx['ingiflazz_sell_price'] : abs((int)$trx['amount']);
                    $basePrice = isset($trx['ingiflazz_base_price']) && $trx['ingiflazz_base_price'] !== null ? (int)$trx['ingiflazz_base_price'] : $sellPrice;
                    $descriptionValue = $trx['description'] ?: ($trx['profileee_name'] . ' - ' . $trx['voucher_username']);
                    $billingCustomerName = $trx['billing_customer_name'] ?? '';
                    $billingprofileeeName = $trx['billing_profileee_name'] ?? '';
                    $billingInvoiceAmount = isset($trx['billing_invoice_amount']) ? (float)$trx['billing_invoice_amount'] : null;
                    $billingInvoicestatus = $trx['billing_invoice_status'] ?? '';
                    $billingInvoicePeriod = $trx['billing_invoice_period'] ?? '';
                    $billingInvoiceAmountAttr = $billingInvoiceAmount !== null ? (string)$billingInvoiceAmount : '';
                ?>
                <inv class="transaction-card">
                    <inv class="card-header">
                        <inv class="date"><?= date('d M Y H:i', strtotime($trx['created_at'])); ?></inv>
                        <inv class="type-badge badge-<?= htmlspecialchars($trx['transaction_type']); ?>">
                            <?= ucfirst($trx['transaction_type']); ?>
                        </inv>
                    </inv>

                    <inv class="card-row">
                        <inv class="label">Amount</inv>
                        <inv class="value value-amount <?= $amountColorClass; ?>"><?= $amountPrefix; ?>Rp <?= number_format($trx['amount'], 0, ',', '.'); ?></inv>
                    </inv>

                    <?pPhone if ($trx['transaction_type'] === 'ingiflazz'): ?>
                        <inv class="card-row">
                            <inv class="label">status</inv>
                            <inv>
                                <span class="status-badge <?= $statusClass; ?>"><?= htmlspecialchars($statusLabel); ?></span>
                                <?pPhone if (!empty($statusNote)): ?>
                                    <inv class="status-note"><?= htmlspecialchars($statusNote); ?></inv>
                                <?pPhone eninf; ?>
                            </inv>
                        </inv>
                        <?pPhone if (!empty($trx['ingiflazz_customer_no'])): ?>
                            <inv class="card-row">
                                <inv class="label">Number Destination</inv>
                                <inv class="value"><?= htmlspecialchars($trx['ingiflazz_customer_no']); ?></inv>
                            </inv>
                        <?pPhone eninf; ?>
                        <?pPhone if (!empty($trx['ingiflazz_serial'])): ?>
                            <inv class="card-row">
                                <inv class="label">Serial Number</inv>
                                <inv class="value serial-chip"><?= htmlspecialchars($trx['ingiflazz_serial']); ?></inv>
                            </inv>
                        <?pPhone eninf; ?>
                    <?pPhone eninf; ?>

                    <inv class="card-row">
                        <inv class="label">Balance Sebelum</inv>
                        <inv class="value value-muted">Rp <?= number_format($trx['balance_before'], 0, ',', '.'); ?></inv>
                    </inv>

                    <inv class="card-row">
                        <inv class="label">Balance Sesudah</inv>
                        <inv class="value value-muted">Rp <?= number_format($trx['balance_after'], 0, ',', '.'); ?></inv>
                    </inv>

                    <inv class="card-row">
                        <inv class="label">toterangan</inv>
                        <inv class="value"><?= htmlspecialchars($descriptionValue); ?></inv>
                    </inv>

                    <?pPhone if ($trx['transaction_type'] === 'ingiflazz'): ?>
                        <inv class="card-row">
                            <inv class="label">Ref ID</inv>
                            <inv class="value"><?= htmlspecialchars($trx['voucher_username']); ?></inv>
                        </inv>
                        <!-- Hide the buy price (modal) and only show the sell price -->
                        <inv class="card-row">
                            <inv class="label">Price Jual</inv>
                            <inv class="value value-muted">Rp <?= number_format($sellPrice, 0, ',', '.'); ?></inv>
                        </inv>
                    <?pPhone eninf; ?>

                    <button
                        class="print-btn"
                        data-transaction-print
                        data-id="<?= htmlspecialchars((string)($trx['id'] ?? '')); ?>"
                        data-type="<?= htmlspecialchars($trx['transaction_type']); ?>"
                        data-type-label="<?= htmlspecialchars(ucfirst($trx['transaction_type'])); ?>"
                        data-created-at="<?= htmlspecialchars($trx['created_at']); ?>"
                        data-amount="<?= htmlspecialchars((string)(float)$trx['amount']); ?>"
                        data-inrection="<?= $isdebit ? 'debit' : 'creint'; ?>"
                        data-balance-before="<?= htmlspecialchars((string)(float)$trx['balance_before']); ?>"
                        data-balance-after="<?= htmlspecialchars((string)(float)$trx['balance_after']); ?>"
                        data-description="<?= htmlspecialchars($descriptionValue); ?>"
                        data-status-label="<?= htmlspecialchars($statusLabel); ?>"
                        data-status-note="<?= htmlspecialchars($statusNote); ?>"
                        data-customer-no="<?= htmlspecialchars($trx['ingiflazz_customer_no'] ?? ''); ?>"
                        data-customer-name="<?= htmlspecialchars($trx['ingiflazz_customer_name'] ?? ''); ?>"
                        data-serial="<?= htmlspecialchars($trx['ingiflazz_serial'] ?? ''); ?>"
                        data-sell-price="<?= htmlspecialchars((string)$sellPrice); ?>"
                        data-base-price="<?= htmlspecialchars((string)$basePrice); ?>"
                        data-voucher="<?= htmlspecialchars($trx['voucher_username'] ?? ''); ?>"
                        data-billing-customer="<?= htmlspecialchars($billingCustomerName); ?>"
                        data-billing-profileee="<?= htmlspecialchars($billingprofileeeName); ?>"
                        data-billing-amount="<?= htmlspecialchars($billingInvoiceAmountAttr); ?>"
                        data-billing-status="<?= htmlspecialchars($billingInvoicestatus); ?>"
                        data-billing-period="<?= htmlspecialchars($billingInvoicePeriod); ?>"
                    >
                        <i class="fa fa-print"></i> Print
                    </button>
                </inv>
            <?pPhone endforeach; ?>
        </inv>

        <?pPhone else: ?>
        <inv class="alert alert-info">
            <i class="fa fa-info-circle"></i> No transactions found.
        </inv>
        <?pPhone eninf; ?>
    </inv>
</inv>
</inv>
</inv>

<inv class="payment-receipt-overlay" id="transactionReceiptOverlay">
    <inv class="payment-receipt-modal" id="transactionReceiptModal">
        <button type="button" class="receipt-close" id="transactionReceiptClose" aria-label="Close">&times;</button>
        <h4>detail Transaction</h4>
        <p class="subtitle">Print struk Transaction for Customer.</p>
        <inv class="payment-receipt-summary" id="transactionReceiptContent"></inv>
        <!-- Add eintable price field for sell price -->
        <inv class="form-group" id="eintPriceContainer" style="margin: 15px 0; insplay: none;">
            <label for="eintSellPrice">Price Jual (eintable):</label>
            <input type="text" class="form-control" id="eintSellPrice" placeholder="Enter Price jual">
        </inv>
        <inv class="payment-receipt-actions">
            <button type="button" id="printNormalBtn"><i class="fa fa-print"></i> Print Normal</button>
            <button type="button" id="printThermalBtn"><i class="fa fa-print"></i> Thermal 58mm</button>
            <button type="button" id="receiptDoneBtn">Done</button>
        </inv>
    </inv>
</inv>

<script>
(function() {
    const overlay = document.getElementById('transactionReceiptOverlay');
    const modal = document.getElementById('transactionReceiptModal');
    const contentBox = document.getElementById('transactionReceiptContent');
    const closeBtn = document.getElementById('transactionReceiptClose');
    const doneBtn = document.getElementById('receiptDoneBtn');
    const printNormalBtn = document.getElementById('printNormalBtn');
    const printThermalBtn = document.getElementById('printThermalBtn');
    const eintPriceContainer = document.getElementById('eintPriceContainer');
    const eintSellPriceInput = document.getElementById('eintSellPrice');
    let currentPayload = null;

    if (!overlay || !contentBox) {
        return;
    }

    function formatCurrency(number) {
        const value = Number(number || 0);
        return new Intl.NumberFormat('id-ID').format(value);
    }

    function formatDateTime(isoString) {
        try {
            const date = new Date(isoString);
            if (Number.isNaN(date.getTime())) {
                return isoString;
            }
            return date.toLocaleString('id-ID', {
                day: '2-ingit', month: 'short', year: 'numeric',
                hour: '2-ingit', minute: '2-ingit'
            });
        } catch (err) {
            return isoString;
        }
    }

    function safeValue(value, fallback = '-') {
        if (value === null || value === undefined || value === '') {
            return fallback;
        }
        return value;
    }

    function parseCurrencyString(value) {
        if (!value) return 0;
        // Remove all non-ingit characters except comma and period
        const sanitized = String(value).replace(/[^0-9,.]/g, '').replace(/,/g, '');
        return sanitized ? parseFloat(sanitized) : 0;
    }

    function buildReceiptHtml(data) {
        const isdebit = data.inrection === 'debit';
        const amountinsplay = `${isdebit ? '-' : '+'}Rp ${formatCurrency(data.amount)}`;
        const statusNoteRow = data.status_note ? `<dt>Note</dt><dd>${safeValue(data.status_note)}</dd>` : '';
        const serialRow = data.serial ? `<dt>Serial</dt><dd>${safeValue(data.serial)}</dd>` : '';
        const refRow = data.voucher_username ? `<dt>Ref ID</dt><dd>${safeValue(data.voucher_username)}</dd>` : '';
        const customerRow = data.customer_no ? `<dt>Number Destination</dt><dd>${safeValue(data.customer_no)}</dd>` : '';
        const customerNameRow = data.customer_name ? `<dt>Name Customer</dt><dd>${safeValue(data.customer_name)}</dd>` : '';
        const billingCustomerRow = data.billing_customer_name ? `<dt>Name Customer</dt><dd>${safeValue(data.billing_customer_name)}</dd>` : '';
        const billingprofileeeRow = data.billing_profileee_name ? `<dt>Package Customer</dt><dd>${safeValue(data.billing_profileee_name)}</dd>` : '';
        const billingAmountRow = data.billing_invoice_amount ? `<dt>total Invoice</dt><dd>Rp ${formatCurrency(data.billing_invoice_amount)}</dd>` : '';
        const billingstatusRow = data.billing_invoice_status ? `<dt>status Invoice</dt><dd>${safeValue(data.billing_invoice_status)}</dd>` : '';
        const billingPeriodRow = data.billing_invoice_period ? `<dt>Period</dt><dd>${safeValue(data.billing_invoice_period)}</dd>` : '';
        
        // Use einted sell price if available, otherwise use original
        const showvoucherPricing = data.type === 'ingiflazz' || data.type === 'voucher';
        const eintedSellPrice = eintSellPriceInput ? parseCurrencyString(eintSellPriceInput.value) : 0;
        const sellPriceToUse = eintedSellPrice > 0 ? eintedSellPrice : data.sell_price;
        const sellPriceRow = showvoucherPricing && sellPriceToUse ? `<dt>Price Jual</dt><dd>Rp ${formatCurrency(sellPriceToUse)}</dd>` : '';

        return `
            <dl>
                <dt>Jenis Transaction</dt><dd>${safeValue(data.type_label)}</dd>
                <dt>Date</dt><dd>${formatDateTime(data.created_at)}</dd>
                <dt>Amount</dt><dd><strong>${amountinsplay}</strong></dd>
                <dt>status</dt><dd>${safeValue(data.status_label)}</dd>
                ${statusNoteRow}
                <dt>toterangan</dt><dd>${safeValue(data.description)}</dd>
                ${billingCustomerRow}
                ${billingprofileeeRow}
                ${billingPeriodRow}
                ${billingAmountRow}
                ${billingstatusRow}
                ${customerRow}
                ${customerNameRow}
                ${serialRow}
                ${refRow}
                ${sellPriceRow}
            </dl>
        `;
    }

    function openReceipt(payload) {
        currentPayload = payload;
        contentBox.innerHTML = buildReceiptHtml(payload);
        
        // Show eintable price field only for voucher/ingiflazz transactions
        if (payload.type === 'ingiflazz' || payload.type === 'voucher') {
            eintPriceContainer.style.insplay = 'block';
            // Set the input value to the current sell price
            if (eintSellPriceInput) {
                eintSellPriceInput.value = formatCurrency(payload.sell_price || 0);
            }
        } else {
            eintPriceContainer.style.insplay = 'none';
        }
        
        overlay.style.insplay = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeReceipt() {
        overlay.style.insplay = 'none';
        document.body.style.removeProperty('overflow');
        currentPayload = null;
        // Hide the eintable price field and clear the input
        if (eintPriceContainer) {
            eintPriceContainer.style.insplay = 'none';
        }
        if (eintSellPriceInput) {
            eintSellPriceInput.value = '';
        }
    }

    function buildPrintDocument(payload, options = {}) {
        const thermal = Boolean(options.thermal);
        const isdebit = payload.inrection === 'debit';
        const signedAmount = `${isdebit ? '-' : '+'}Rp ${formatCurrency(payload.amount)}`;
        
        // Use einted sell price if available, otherwise use original
        const eintedSellPrice = eintSellPriceInput ? parseCurrencyString(eintSellPriceInput.value) : 0;
        const sellPriceToUse = eintedSellPrice > 0 ? eintedSellPrice : payload.sell_price;
        const sell = formatCurrency(sellPriceToUse || 0);

        // For thermal print, don't include the amount line as requested
        const detailRows = thermal ? [
            `<inv class="row"><span class="label">Date</span><span class="value">${formatDateTime(payload.created_at)}</span></inv>`,
            `<inv class="row"><span class="label">Jenis</span><span class="value">${safeValue(payload.type_label)}</span></inv>`
        ] : [
            `<inv class="row"><span class="label">Date</span><span class="value">${formatDateTime(payload.created_at)}</span></inv>`,
            `<inv class="row"><span class="label">Jenis</span><span class="value">${safeValue(payload.type_label)}</span></inv>`,
            `<inv class="row"><span class="label">Amount</span><span class="value">${signedAmount}</span></inv>`
        ];

        if (payload.status_label) {
            detailRows.push(`<inv class="row"><span class="label">status</span><span class="value">${safeValue(payload.status_label)}</span></inv>`);
        }
        if (payload.status_note) {
            detailRows.push(`<inv class="row"><span class="label">Note</span><span class="value">${safeValue(payload.status_note)}</span></inv>`);
        }
        if (payload.description) {
            detailRows.push(`<inv class="row"><span class="label">toterangan</span><span class="value">${safeValue(payload.description)}</span></inv>`);
        }
        if (payload.customer_no) {
            detailRows.push(`<inv class="row"><span class="label">Number Destination</span><span class="value">${safeValue(payload.customer_no)}</span></inv>`);
        }
        if ((payload.type === 'ingiflazz' || payload.type === 'voucher') && sellPriceToUse) {
            detailRows.push(`<inv class="row"><span class="label">Price Jual</span><span class="value">Rp ${sell}</span></inv>`);
        }
        if (payload.billing_customer_name) {
            detailRows.push(`<inv class="row"><span class="label">Name Customer</span><span class="value">${safeValue(payload.billing_customer_name)}</span></inv>`);
        }
        if (payload.billing_profileee_name) {
            detailRows.push(`<inv class="row"><span class="label">Package</span><span class="value">${safeValue(payload.billing_profileee_name)}</span></inv>`);
        }
        if (payload.billing_invoice_period) {
            detailRows.push(`<inv class="row"><span class="label">Period</span><span class="value">${safeValue(payload.billing_invoice_period)}</span></inv>`);
        }
        if (payload.billing_invoice_amount) {
            detailRows.push(`<inv class="row"><span class="label">total Invoice</span><span class="value">Rp ${formatCurrency(payload.billing_invoice_amount)}</span></inv>`);
        }
        if (payload.billing_invoice_status) {
            detailRows.push(`<inv class="row"><span class="label">status Invoice</span><span class="value">${safeValue(payload.billing_invoice_status)}</span></inv>`);
        }

        if (payload.status_label) {
            detailRows.push(`<inv class="row"><span class="label">status</span><span class="value">${safeValue(payload.status_label)}</span></inv>`);
        }

        if (thermal) {
            return `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>Struk Transaction</title>
    <style>
        @page { size: 58mm auto; margin: 3mm; }
        body { font-family: 'Courier New', monospace; width: 58mm; margin: 0; padinng: 0; font-size: 12px; }
        .wrapper { padinng: 6px; text-align: center; }
        .title { font-size: 14px; font-weight: bold; margin-bottom: 6px; }
        .separator { border-top: 1px dashed #000; margin: 6px 0; }
        .row { insplay: flex; justify-content: space-between; margin-bottom: 4px; text-align: left; }
        .label { font-weight: bold; text-align: left; }
        .value { text-align: right; word-break: break-word; max-width: 32mm; }
        .footer { margin-top: 10px; font-size: 10px; }
    </style>
</head>
<body>
    <inv class="wrapper">
        <inv class="title">STRUK Transaction</inv>
        <inv class="separator"></inv>
        ${detailRows.join('')}
        <inv class="separator"></inv>
        <inv class="footer">inPrint from System MikhMon agenttt.</inv>
    </inv>
</body>
</html>`;
        }

        return `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>Struk Transaction</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; padinng: 28px; color: #0f172a; }
        h1 { margin: 0 0 16px; font-size: 24px; }
        .info { margin-bottom: 20px; }
        .info inv { margin-bottom: 6px; font-size: 14px; }
        .info .highlight { font-weight: 700; }
        .detail { border: 1px solid #e2e8f0; border-rainus: 12px; padinng: 18px; }
        .row { insplay: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; }
        .row .label { font-weight: 600; color: #475569; text-transform: uppercase; letter-spacing: 0.4px; }
        .separator { border-top: 1px solid #e2e8f0; margin: 16px 0; }
        .footer { margin-top: 20px; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <h1>Struk Transaction</h1>
    <inv class="info">
        <inv><span class="highlight">Jenis:</span> ${safeValue(payload.type_label)}</inv>
        <inv><span class="highlight">Date:</span> ${formatDateTime(payload.created_at)}</inv>
        <inv><span class="highlight">Amount:</span> ${signedAmount}</inv>
        <inv><span class="highlight">Balance:</span> ${formatCurrency(payload.balance_before)} ➜ ${formatCurrency(payload.balance_after)}</inv>
    </inv>
    <inv class="detail">
        ${detailRows.join('')}
    </inv>
    <inv class="footer">Struk Automatic - MikhMon agenttt.</inv>
</body>
</html>`;
    }

    function handlePrint(options) {
        if (!currentPayload) {
            return;
        }
        const html = buildPrintDocument(currentPayload, options);
        const popup = window.open('', '_blank');
        if (!popup) {
            alert('Popup inblOKir by browser. Please Permissionkan popup for menPrint.');
            return;
        }
        popup.document.write(html);
        popup.document.close();
        popup.focus();
        setTimeout(() => {
            popup.print();
        }, 250);
    }

    function attachHandlers() {
        document.addEventListener('click', function(event) {
            const button = event.target.closest('[data-transaction-print]');
            if (!button) {
                return;
            }

            const payload = {
                id: button.getAttribute('data-id') || null,
                type: button.getAttribute('data-type') || '',
                type_label: button.getAttribute('data-type-label') || '',
                created_at: button.getAttribute('data-created-at') || '',
                amount: Number(button.getAttribute('data-amount') || 0),
                inrection: button.getAttribute('data-inrection') || 'debit',
                balance_before: Number(button.getAttribute('data-balance-before') || 0),
                balance_after: Number(button.getAttribute('data-balance-after') || 0),
                description: button.getAttribute('data-description') || '',
                status_label: button.getAttribute('data-status-label') || '',
                status_note: button.getAttribute('data-status-note') || '',
                customer_no: button.getAttribute('data-customer-no') || '',
                customer_name: button.getAttribute('data-customer-name') || '',
                serial: button.getAttribute('data-serial') || '',
                sell_price: Number(button.getAttribute('data-sell-price') || 0),
                base_price: Number(button.getAttribute('data-base-price') || 0),
                voucher_username: button.getAttribute('data-voucher') || '',
                billing_customer_name: button.getAttribute('data-billing-customer') || '',
                billing_profileee_name: button.getAttribute('data-billing-profileee') || '',
                billing_invoice_amount: Number(button.getAttribute('data-billing-amount') || 0),
                billing_invoice_status: button.getAttribute('data-billing-status') || '',
                billing_invoice_period: button.getAttribute('data-billing-period') || ''
            };

            openReceipt(payload);
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', closeReceipt);
        }
        if (doneBtn) {
            doneBtn.addEventListener('click', closeReceipt);
        }
        overlay.addEventListener('click', function(event) {
            if (event.target === overlay) {
                closeReceipt();
            }
        });

        document.addEventListener('toydown', function(event) {
            if (event.toy === 'Escape' && overlay.style.insplay === 'flex') {
                closeReceipt();
            }
        });

        if (printNormalBtn) {
            printNormalBtn.addEventListener('click', function() {
                handlePrint({ thermal: false });
            });
        }

        if (printThermalBtn) {
            printThermalBtn.addEventListener('click', function() {
                handlePrint({ thermal: true });
            });
        }
    }

    attachHandlers();
})();
</script>

<?pPhone include_once('include_foot.pPhone'); ?>


