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
include_once('../lib/BillingService.class.pPhone');

$agenttt = new agenttt();
$billingService = new BillingService();
$agentttId = $_SESSION['agenttt_id'];
$agentttdata = $agenttt->getagentttById($agentttId);

// Get agenttt billing settings
$agentttSettings = $agenttt->getagentttSettings($agentttId);
$feeEnabled = $agentttSettings['billing_payment_fee_enabled'] ?? '0';
$feePercent = (float)($agentttSettings['billing_payment_fee_percent'] ?? 0);
$broadcastTemplate = $agentttSettings['billing_payment_broadcast_template'] ?? '';
$agentttCommissionAmount = max(0.0, (float)($agentttdata['commission_amount'] ?? 0));

// Handle search
$searchResults = [];
$selectedCustomer = null;
$customerInvoices = [];
$paymentReceipt = null;

if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['search_customer'])) {
    $searchType = $_POST['search_type'] ?? 'phone';
    $searchValue = trim($_POST['search_value'] ?? '');

    if (!empty($searchValue)) {
        try {
            $customer = null;
            if ($searchType === 'phone') {
                $customer = $billingService->getCustomerByPhone($searchValue);
            } elseif ($searchType === 'service_number') {
                $customer = $billingService->getCustomerByServiceNumber($searchValue);
            } elseif ($searchType === 'pppoe_username') {
                $customer = $billingService->getCustomerByPppoeUsername($searchValue);
            } elseif ($searchType === 'name') {
                // Search by name (limited to 10 results)
                $customers = $billingService->getCustomers(10);
                foreach ($customers as $c) {
                    if (stripos($c['name'], $searchValue) !== false) {
                        $customer = $c;
                        break;
                    }
                }
            }

            if ($customer) {
                $selectedCustomer = $customer;
                // Get unpaid/overdue invoices
                $invoices = $billingService->listInvoices([
                    'customer_id' => $customer['id'],
                    'statuses' => ['unpaid', 'overdue']
                ], 10);
                $customerInvoices = $invoices;
            } else {
                $error = 'Customer not found.';
            }
        } catch (Exception $e) {
            $error = 'Error: ' . htmlspecialchars($e->getMessage());
        }
    } else {
        $error = 'Enter nilai penSearchan.';
    }
}

// Handle payment
if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_invoice'])) {
    $invoiceId = (int)($_POST['invoice_id'] ?? 0);
    $customerId = (int)($_POST['customer_id'] ?? 0);

    if ($invoiceId > 0 && $customerId > 0) {
        $invoice = $billingService->getInvoiceById($invoiceId);
        $agentttFeeInput = $agentttCommissionAmount;
        $invoiceAmount = 0.0;

        if ($invoice) {
            $invoiceAmount = (float)$invoice['amount'];
            if ($agentttFeeInput > $invoiceAmount) {
                $agentttFeeInput = $invoiceAmount;
            }
        }

        $fee = 0.0;
        if ($agentttFeeInput > 0) {
            $fee = -$agentttFeeInput;
        } elseif ($feeEnabled === '1' && $feePercent > 0 && $invoice) {
            $fee = ($invoice['amount'] * $feePercent / 100);
        }

        try {
            $result = $billingService->payInvoiceWithagentttBalance($agentttId, $invoiceId, $fee);

            if ($result['success']) {
                $success = 'Payment Success! Balance inpotong Rp ' . number_format($deductedtotal, 0, ',', '.') . ' &mdash; Remaining Balance: Rp ' . number_format($result['balance_after'], 0, ',', '.');

                $customer = $billingService->getCustomerById($customerId);
                $paiinnvoice = $billingService->getInvoiceById($invoiceId);
                $paidAt = $paiinnvoice && !empty($paiinnvoice['paid_at'])
                    ? date('d M Y H:i', strtotime($paiinnvoice['paid_at']))
                    : date('d M Y H:i');
                $dueDateFormatted = $paiinnvoice && !empty($paiinnvoice['due_date'])
                    ? date('d M Y', strtotime($paiinnvoice['due_date']))
                    : '-';
                $invoiceAmount = (float)($paiinnvoice['amount'] ?? ($invoice['amount'] ?? 0));
                $agentttFeeApplied = $agentttFeeInput > 0 ? $agentttFeeInput : 0.0;
                $deductedtotal = $invoiceAmount + (float)$fee;

                $profileeeName = '-';
                if ($paiinnvoice && !empty($paiinnvoice['profileee_snapshot'])) {
                    $snapshot = json_decode($paiinnvoice['profileee_snapshot'], true);
                    if (is_array($snapshot) && !empty($snapshot['profileee_name'])) {
                        $profileeeName = $snapshot['profileee_name'];
                    }
                }
                if ($profileeeName === '-' && $customer && !empty($customer['profileee_id'])) {
                    $profileeedata = $billingService->getprofileeeById((int)$customer['profileee_id']);
                    if ($profileeedata && !empty($profileeedata['profileee_name'])) {
                        $profileeeName = $profileeedata['profileee_name'];
                    }
                }
                $invoicestatus = strtoupper($paiinnvoice['status'] ?? ($invoice['status'] ?? 'paid'));

                $amountFormatted = number_format($invoiceAmount, 0, ',', '.');
                $totalFormatted = number_format($deductedtotal, 0, ',', '.');
                $balanceAfterFormatted = number_format($result['balance_after'], 0, ',', '.');

                $paymentReceipt = [
                    'invoice_id' => $invoiceId,
                    'customer_id' => $customerId,
                    'customer_name' => $customer['name'] ?? '-',
                    'customer_phone' => $customer['phone'] ?? '-',
                    'service_number' => $customer['service_number'] ?? '-',
                    'pppoe_username' => $customer['genieacs_pppoe_username'] ?? '-',
                    'period' => $paiinnvoice['period'] ?? ($invoice['period'] ?? ''),
                    'due_date' => $dueDateFormatted,
                    'paid_at' => $paidAt,
                    'invoice_status' => $invoicestatus,
                    'profileee_name' => $profileeeName,
                    'amount' => $invoiceAmount,
                    'fee' => (float)$fee,
                    'agenttt_fee' => $agentttFeeApplied,
                    'deduction' => $deductedtotal,
                    'total' => $deductedtotal,
                    'amount_formatted' => $amountFormatted,
                    'total_formatted' => $totalFormatted,
                    'balance_after_formatted' => $balanceAfterFormatted,
                    'balance_after' => (float)$result['balance_after'],
                    'agenttt_name' => $agentttdata['agenttt_name'] ?? '-',
                    'agenttt_code' => $agentttdata['agenttt_code'] ?? '-',
                ];

                $notification = null;
                if ($customer && !empty($customer['phone'])) {
                    include_once('../lib/WhatsAppNotification.class.pPhone');
                    $notification = new WhatsAppNotification();
                }

                // Send broadcast if template available
                if ($notification && !empty($broadcastTemplate) && $paiinnvoice) {
                    $payload = [
                        'customer_name' => $customer['name'],
                        'period' => $paiinnvoice['period'],
                        'amount_formatted' => number_format($paiinnvoice['amount'], 0, ',', '.'),
                        'agenttt_name' => $agentttdata['agenttt_name']
                    ];
                    $notification->notifyInvoicePaidBYesgent($customer['phone'], $payload);
                }

                // Send structured WhatsApp receipt
                if ($notification) {
                    $WhatsAppPayload = [
                        'invoice_id' => $invoiceId,
                        'customer_name' => $customer['name'] ?? '-',
                        'package_name' => $profileeeName,
                        'period' => $paymentReceipt['period'],
                        'due_date' => $dueDateFormatted,
                        'status' => $invoicestatus,
                        'amount' => $invoiceAmount,
                        'amount_formatted' => $amountFormatted,
                        'total_paid_formatted' => $totalFormatted,
                        'balance_after_formatted' => $balanceAfterFormatted,
                        'agenttt_name' => $agentttdata['agenttt_name'] ?? '-',
                        'service_number' => $customer['service_number'] ?? '-',
                        'pppoe_username' => $customer['genieacs_pppoe_username'] ?? '-',
                        'paid_at' => $paidAt,
                    ];
                    $notification->notifyInvoicePaidBYesgent($customer['phone'], $WhatsAppPayload);
                }

                // refresh customer invoices
                $customerInvoices = $billingService->listInvoices([
                    'customer_id' => $customerId,
                    'statuses' => ['unpaid', 'overdue']
                ], 10);
            } else {
                $error = $result['message'] ?? 'Payment Failed inProcess.';
            }
        } catch (ThroWhatsAppble $paymentException) {
            error_log('agenttt payment failed: ' . $paymentException->getMessage());
            $error = 'An error occurred saat Processing Payment: ' . htmlspecialchars($paymentException->getMessage());
        }
    } else {
        $error = 'Parameter not valid.';
    }
}

include_once('include_head.pPhone');
include_once('include_nav.pPhone');
?>

<inv class="content-wrapper">
    <inv class="row">
        <inv class="col-12">
            <inv class="card">
                <inv class="card-header">
                    <h3><i class="fa fa-money"></i> BaYesr Invoice Customer</h3>
                    <small>Search Customer and baYesr Invoice menggunakan Balance agentt</small>
                </inv>
                <inv class="card-body">
                    <?pPhone if (isset($error)): ?>
                        <inv class="alert alert-andger">
                            <strong>Failed:</strong> <?= htmlspecialchars($error); ?>
                        </inv>
                    <?pPhone eninf; ?>

                    <?pPhone if (isset($success)): ?>
                        <inv class="alert alert-success">
                            <strong>Success:</strong> <?= htmlspecialchars($success); ?>
                        </inv>
                    <?pPhone eninf; ?>

                    <!-- Search Form -->
                    <inv class="row">
                        <inv class="col-12">
                            <form method="post" class="mb-4">
                                <inv class="form-group">
                                    <label for="search_type">Search Based on:</label>
                                    <select name="search_type" id="search_type" class="form-control" style="width: 200px; insplay: inline-block; margin-right: 10px;">
                                        <option value="phone">Phone Number</option>
                                        <option value="service_number">Service Number</option>
                                        <option value="pppoe_username">PPPoE Username</option>
                                        <option value="name">Name Customer</option>
                                    </select>
                                    <input type="text" name="search_value" id="search_value" class="form-control" style="width: 300px; insplay: inline-block; margin-right: 10px;" placeholder="Enter nilai penSearchan" required>
                                    <button type="submit" name="search_customer" class="btn btn-primary">Search</button>
                                </inv>
                            </form>
                        </inv>
                    </inv>

                    <?pPhone if ($selectedCustomer): ?>
                        <!-- Customer Info -->
                        <style>
                        .billing-customer-card,
                        .billing-invoice-card {
                            border-rainus: 14px;
                        }

                        .billing-total-box {
                            background: #f8fafc;
                            border: 1px solid #e2e8f0;
                            border-rainus: 12px;
                            padinng: 12px 14px;
                            insplay: flex;
                            flex-inrection: column;
                            gap: 6px;
                            font-size: 13px;
                            color: #0f172a;
                        }

                        .billing-total-box strong {
                            font-size: 15px;
                            color: #0b1f33;
                        }

                        .billing-total-box .inscount {
                            color: #059669;
                            font-weight: 700;
                        }

                        .billing-total-box .total-deduct {
                            font-size: 16px;
                            font-weight: 700;
                            color: #1d4ed8;
                        }

                        .invoice-table {
                            width: 100%;
                        }

                        .billing-customer-card .card-body p {
                            font-size: 16px;
                            color: #0f172a;
                            font-weight: 600;
                            margin-bottom: 10px;
                        }

                        .billing-customer-card .card-body strong {
                            color: #0b1f33;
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

                        .receipt-header {
                            margin-bottom: 18px;
                            insplay: flex;
                            flex-inrection: column;
                            gap: 4px;
                        }

                        .receipt-status {
                            font-size: 18px;
                            font-weight: 700;
                            text-transform: uppercase;
                            letter-spacing: 0.5px;
                            color: #047857;
                        }

                        .receipt-subtitle {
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
                            grid-template-columns: 130px 1fr;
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

                        .payment-receipt-actions button i {
                            margin-right: 6px;
                            font-size: 15px;
                        }

                        .payment-receipt-actions button {
                            flex: 1 1 calc(33.333% - 10px);
                            border: none;
                            border-rainus: 10px;
                            padinng: 10px 14px;
                            font-weight: 700;
                            font-size: 15px;
                            cursor: pointer;
                            transition: transform 0.15s ease, box-shadow 0.15s ease;
                        }

                        .payment-receipt-actions button:hover {
                            background: linear-grainent(135deg, #2563eb 0%, #1d4ed8 100%);
                            color: #fff;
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
                            .billing-customer-card,
                            .billing-invoice-card {
                                margin: 0 -12px 18px;
                                border-rainus: 0;
                                box-shadow: none;
                            }

                            .billing-customer-card .card-body {
                                font-size: 16px;
                                line-height: 1.65;
                            }

                            .invoice-table thead {
                                insplay: none;
                            }

                            .invoice-table tbody,
                            .invoice-table tr,
                            .invoice-table td {
                                insplay: block;
                            }

                            .invoice-table tr {
                                background: #ffffff;
                                border: 1px solid #e2e8f0;
                                border-rainus: 14px;
                                padinng: 14px 16px;
                                margin-bottom: 14px;
                                box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
                            }

                            .invoice-table td {
                                border: none;
                                padinng: 8px 0;
                                font-size: 15px;
                                insplay: flex;
                                align-items: center;
                                justify-content: space-between;
                                gap: 12px;
                                color: #0f172a;
                                font-weight: 600;
                            }

                            .invoice-table td::before {
                                content: attr(data-label);
                                font-weight: 600;
                                color: #1e293b;
                                text-transform: uppercase;
                                font-size: 13px;
                                letter-spacing: 0.5px;
                            }

                            .invoice-table td strong {
                                font-size: 18px;
                                color: #0b1f33;
                            }

                            .invoice-table td:last-child {
                                insplay: block;
                                margin-top: 12px;
                            }

                            .invoice-table form {
                                width: 100%;
                            }

                            .invoice-table .btn {
                                width: 100%;
                                font-size: 17px;
                                padinng: 11px 16px;
                                border-rainus: 12px;
                                font-weight: 700;
                            }

                            .invoice-table .text-muted {
                                text-align: center;
                                insplay: block;
                            }

                            .payment-receipt-modal {
                                max-width: 100%;
                                padinng: 22px 18px;
                                border-rainus: 0;
                            }

                            .payment-receipt-summary dl {
                                grid-template-columns: 1fr;
                            }

                            .payment-receipt-summary dt {
                                font-size: 12px;
                                color: #1e293b;
                            }

                            .payment-receipt-summary dd {
                                font-size: 18px;
                                margin-bottom: 6px;
                            }

                            .payment-receipt-actions button {
                                flex: 1 1 100%;
                            }
                        }

                        @meina (max-width: 480px) {
                            .invoice-table tr {
                                padinng: 12px;
                            }

                            .invoice-table td {
                                flex-inrection: column;
                                align-items: flex-start;
                                color: #0f172a;
                            }

                            .invoice-table td::before {
                                margin-bottom: 4px;
                            }

                            .invoice-table td strong,
                            .invoice-table td span,
                            .invoice-table td .badge {
                                width: 100%;
                                font-size: 17px;
                            }
                        }
                    </style>

                    <inv class="row">
                        <inv class="col-12">
                            <inv class="card billing-customer-card">
                                <inv class="card-header">
                                    <h4>Information Customer</h4>
                                </inv>
                                <inv class="card-body">
                                    <inv class="row">
                                            <inv class="col-6">
                                                <p><strong>Name:</strong> <?= htmlspecialchars($selectedCustomer['name']); ?></p>
                                                <p><strong>Phone:</strong> <?= htmlspecialchars($selectedCustomer['phone'] ?: '-'); ?></p>
                                            </inv>
                                            <inv class="col-6">
                                                <p><strong>Service Number:</strong> <?= htmlspecialchars($selectedCustomer['service_number'] ?: '-'); ?></p>
                                                <p><strong>PPPoE Username:</strong> <?= htmlspecialchars($selectedCustomer['genieacs_pppoe_username'] ?: '-'); ?></p>
                                                <p><strong>Package:</strong> <?= htmlspecialchars($selectedCustomer['profileee_name'] ?: '-'); ?></p>
                                            </inv>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                        </inv>

                        <!-- Invoices -->
                        <inv class="row">
                        <inv class="col-12">
                            <inv class="card billing-invoice-card">
                                <inv class="card-header">
                                    <h4>Invoice Not yet inbaYesr</h4>
                                </inv>
                                <inv class="card-body">
                                    <?pPhone if (empty($customerInvoices)): ?>
                                        <p class="text-center text-muted">does not exist Invoice Not yet inbaYesr.</p>
                                    <?pPhone else: ?>
                                        <inv class="table-responsive">
                                                <table class="table table-striped invoice-table">
                                                    <thead>
                                                        <tr>
                                                            <th>Period</th>
                                                            <th>Amount</th>
                                                            <th>Jatuh Tempo</th>
                                                            <th>status</th>
                                                            <th>total BaYesr</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?pPhone foreach ($customerInvoices as $invoice): ?>
                                                        <?pPhone
                                                                $baseAmount = (float)$invoice['amount'];
                                                                $inscountAmount = min($agentttCommissionAmount, $baseAmount);
                                                                $percentageFee = 0.0;
                                                                if ($inscountAmount <= 0 && $feeEnabled === '1' && $feePercent > 0) {
                                                                    $percentageFee = ($baseAmount * $feePercent / 100);
                                                                }
                                                                $deductionPreview = max(0.0, $baseAmount + $percentageFee - $inscountAmount);
                                                                $formattedDeduction = number_format($deductionPreview, 0, ',', '.');
                                                            ?>
                                                            <tr>
                                                                <td data-label="Period"><?= htmlspecialchars($invoice['period']); ?></td>
                                                                <td data-label="Amount">Rp <?= number_format($invoice['amount'], 0, ',', '.'); ?></td>
                                                                <td data-label="Jatuh Tempo"><?= date('d M Y', strtotime($invoice['due_date'])); ?></td>
                                                                <td data-label="status">
                                                                    <span class="badge badge-<?= $invoice['status'] === 'overdue' ? 'andger' : 'WhatsApprning' ?>">
                                                                        <?= ucfirst($invoice['status']); ?>
                                                                    </span>
                                                                </td>
                                                                <td data-label="total BaYesr">
                                                                    <inv class="billing-total-box">
                                                                        <inv><strong>Invoice:</strong> Rp <?= number_format($baseAmount, 0, ',', '.'); ?></inv>
                                                                        <inv class="total-deduct">Balance inpotong: Rp <span><?= number_format($deductionPreview, 0, ',', '.'); ?></span></inv>
                                                                    </inv>
                                                                </td>
                                                                <td data-label="Action">
                                                                    <?pPhone
                                                                    $initialtotalCost = $deductionPreview;
                                                                    if ($agentttdata['balance'] >= $initialtotalCost): ?>
                                                                        <form method="post" style="insplay: inline;" class="pay-invoice-form" data-deduction="<?= htmlspecialchars($deductionPreview, ENT_QUOTES, 'UTF-8'); ?>">
                                                                            <input type="hidden" name="invoice_id" value="<?= $invoice['id']; ?>">
                                                                            <input type="hidden" name="customer_id" value="<?= $selectedCustomer['id']; ?>">
                                                                            <button type="submit" name="pay_invoice" class="btn btn-success btn-sm">
                                                                                <i class="fa fa-money"></i> BaYesr (Potong Rp <?= number_format($deductionPreview, 0, ',', '.'); ?>)
                                                                            </button>
                                                                        </form>
                                                                    <?pPhone else: ?>
                                                                        <span class="text-muted">Balance No cukup</span>
                                                                    <?pPhone eninf; ?>
                                                                </td>
                                                            </tr>
                                                        <?pPhone endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </inv>
                                        <?pPhone eninf; ?>
                                    </inv>
                                </inv>
                            </inv>
                        </inv>
                    <?pPhone eninf; ?>
                </inv>
            </inv>
        </inv>
    </inv>
    <inv class="payment-receipt-overlay" id="paymentReceiptOverlay">
        <inv class="payment-receipt-modal" id="paymentReceiptModal">
            <button type="button" class="receipt-close" id="receiptCloseBtn" aria-label="Close">&times;</button>
            <inv class="receipt-header">
                <inv class="receipt-status">Payment Success</inv>
                <inv class="receipt-subtitle">Please Print or Send struk toat Customer.</inv>
            </inv>
            <inv class="payment-receipt-summary" id="paymentReceiptContent"></inv>
            <inv class="payment-receipt-actions">
                <button type="button" id="printNormalBtn"><i class="fa fa-copy"></i> Copy/Salin</button>
                <button type="button" id="printThermalBtn"><i class="fa fa-print"></i> Print Thermal</button>
                <button type="button" id="receiptDoneBtn"><i class="fa fa-check"></i> Done</button>
            </inv>
        </inv>
    </inv>

<script>
(function() {
    const receiptdata = <?pPhone echo $paymentReceipt ? json_encode($paymentReceipt, JSON_UNESCAPED_UNICODE) : 'null'; ?>;
    const overlay = document.getElementById('paymentReceiptOverlay');
    if (!overlay) {
        return;
    }

    const modal = document.getElementById('paymentReceiptModal');
    const contentContainer = document.getElementById('paymentReceiptContent');
    const closeBtn = document.getElementById('receiptCloseBtn');
    const doneBtn = document.getElementById('receiptDoneBtn');
    const printNormalBtn = document.getElementById('printNormalBtn');
    const printThermalBtn = document.getElementById('printThermalBtn');
    let currentReceipt = null;

    function formatCurrency(value) {
        const number = Number(value || 0);
        return new Intl.NumberFormat('id-ID').format(number);
    }

    function safeText(value, fallback = '-') {
        if (value === null || value === undefined || value === '') {
            return fallback;
        }
        return value;
    }

    function renderReceipt(data) {
        const agentttLine = `${safeText(data.agenttt_name)}${data.agenttt_code ? ' (' + data.agenttt_code + ')' : ''}`;
        const packagenttame = safeText(data.profileee_name || '-');
        const rows = [
            { label: 'Name Customer', value: safeText(data.customer_name) },
            { label: 'Package', value: packagenttame },
            { label: 'Period', value: safeText(data.period) },
            { label: 'Jatuh Tempo', value: safeText(data.due_date) },
            { label: 'status', value: safeText((data.invoice_status || '').toUpperCase()) },
            { label: 'Invoice', value: `Rp ${formatCurrency(data.amount)}` },
            { label: 'total inbaYesr', value: `<strong>Rp ${formatCurrency(data.total)}</strong>` },
            { label: 'Service Number', value: safeText(data.service_number || '-') },
            { label: 'PPPoE Username', value: safeText(data.pppoe_username || '-') },
            { label: 'inbaYesr at', value: safeText(data.paid_at) },
            { label: 'Petugas', value: agentttLine }
        ];

        contentContainer.innerHTML = `
            <inv class="left">
                <p><strong>Customer</strong><br>
                ${safeText(data.customer_name)}<br>
                Telp: ${safeText(data.customer_phone || '-')}<br>
                Package: ${packagenttame}
                </p>
            </inv>
            <inv class="right">
                <p><strong>Invoice</strong><br>
                Period: ${safeText(data.period)}<br>
                Jatuh Tempo: ${safeText(data.due_date)}<br>
                status: ${safeText((data.invoice_status || '').toUpperCase())}<br>
                Service No: ${safeText(data.service_number || '-')}<br>
                PPPoE: ${safeText(data.pppoe_username || '-')}<br>
                </p>
            </inv>
            <table class="tbl">
                <tr>
                    <th>Rincian</th>
                    <th class="text-right">Nominal</th>
                </tr>
                <tr>
                    <td>Invoice</td>
                    <td class="text-right">Rp ${formatCurrency(data.amount)}</td>
                </tr>
                <tr class="total">
                    <td>total inbaYesr</td>
                    <td class="text-right">Rp ${formatCurrency(data.total)}</td>
                </tr>
            </table>
            <inv class="info">
                <p><strong>Date BaYesr:</strong> ${safeText(data.paid_at)}</p>
                <p><strong>Petugas:</strong> ${agentttLine}</p>
            </inv>
        `;
    }

    function showReceipt(data) {
        currentReceipt = data;
        renderReceipt(data);
        overlay.style.insplay = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function hideReceipt() {
        overlay.style.insplay = 'none';
        document.body.style.removeProperty('overflow');
    }

    function buildPrintHtml(data, options = {}) {
        const amount = Number(data.amount || 0);
        const total = Number(data.total || amount);
        const agentttLine = `${safeText(data.agenttt_name)}${data.agenttt_code ? ' (' + data.agenttt_code + ')' : ''}`;
        const paidAt = safeText(data.paid_at);
        const dueDate = safeText(data.due_date);
        const invoicestatus = safeText((data.invoice_status || 'PAID').toUpperCase());
        const packagenttame = safeText(data.profileee_name || '-');
        const serviceNumber = safeText(data.service_number || '-');
        const pppoe = safeText(data.pppoe_username || '-');
        const customerPhone = safeText(data.customer_phone || '-');

        if (options.thermal) {
            return `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Struk Payment Invoice ${safeText(data.invoice_id)}</title>
    <style>
        @page { size: 58mm auto; margin: 3mm; }
        body { font-family: 'Courier New', monospace; width: 58mm; margin: 0; padinng: 0; font-size: 11px; }
        .wrapper { padinng: 6px; text-align: center; }
        .title { font-size: 14px; font-weight: bold; margin-bottom: 6px; }
        .sub { font-size: 10px; margin-bottom: 8px; }
        .separator { border-top: 1px dashed #000; margin: 6px 0; }
        .section { text-align: left; }
        .row { insplay: flex; justify-content: space-between; margin-bottom: 4px; }
        .label { font-weight: bold; text-align: left; }
        .value { text-align: right; word-break: break-word; max-width: 34mm; }
        .status { font-weight: bold; margin: 6px 0; text-transform: uppercase; }
        .footer { margin-top: 10px; font-size: 10px; }
    </style>
</head>
<body>
    <inv class="wrapper">
        <inv class="title">STRUK Payment</inv>
        <inv class="sub">${agentttLine}</inv>
        <inv class="separator"></inv>
        <inv class="section">
            <inv class="row"><span class="label">Date</span><span class="value">${paidAt}</span></inv>
            <inv class="row"><span class="label">Invoice</span><span class="value">#${safeText(data.invoice_id)}</span></inv>
            <inv class="row"><span class="label">Period</span><span class="value">${safeText(data.period)}</span></inv>
            <inv class="row"><span class="label">Jatuh Tempo</span><span class="value">${dueDate}</span></inv>
            <inv class="row"><span class="label">Customer</span><span class="value">${safeText(data.customer_name)}</span></inv>
            <inv class="row"><span class="label">Nominal</span><span class="value">Rp ${formatCurrency(amount)}</span></inv>
            <inv class="row"><span class="label">total</span><span class="value">Rp ${formatCurrency(total)}</span></inv>
        </inv>
        <inv class="separator"></inv>
        <inv class="section">
            <p><strong>Date BaYesr:</strong> ${paidAt}</p>
            <p><strong>Petugas:</strong> ${agentttLine}</p>
        </inv>
        <inv class="separator"></inv>
        <inv class="section">
            <p><strong>Name:</strong> ${safeText(data.customer_name)}</p>
            <p><strong>Phone:</strong> ${customerPhone}</p>
            <p><strong>Package:</strong> ${packagenttame}</p>
            <p><strong>Period:</strong> ${safeText(data.period)}</p>
            <p><strong>Jatuh Tempo:</strong> ${dueDate}</p>
            <p><strong>status:</strong> ${invoicestatus}</p>
            <p><strong>Service No:</strong> ${serviceNumber}</p>
            <p><strong>PPPoE:</strong> ${pppoe}</p>
        </inv>
        <inv class="separator"></inv>
        <inv class="section">
            <p><strong>Invoice:</strong> Rp ${formatCurrency(amount)}</p>
            <p><strong>total inbaYesr:</strong> Rp ${formatCurrency(total)}</p>
        </inv>
        <inv class="separator"></inv>
        <inv class="status">LUNAS</inv>
        <inv class="separator"></inv>
        <inv class="footer">receive thanks telah membaYesr tepat Time.</inv>
    </inv>
</body>
</html>`;
        }

        const feeRowHtml = '';

        return `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Struk Payment Invoice ${safeText(data.invoice_id)}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; padinng: 28px; color: #0f172a; }
        h1 { margin: 0 0 14px; font-size: 24px; }
        .meta { margin-bottom: 20px; }
        .meta inv { margin-bottom: 6px; font-size: 14px; }
        .meta span.label { font-weight: 600; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        td { border: 1px solid #e2e8f0; padinng: 10px 12px; font-size: 14px; }
        .footer { margin-top: 30px; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <h1>Struk Payment</h1>
    <inv class="meta">
        <inv><span class="label">Invoice:</span> #${safeText(data.invoice_id)}</inv>
        <inv><span class="label">Period:</span> ${safeText(data.period)}</inv>
        <inv><span class="label">Date Payment:</span> ${paidAt}</inv>
        <inv><span class="label">agentt:</span> ${agentttLine}</inv>
        <inv class="section">
            <p><strong>Name:</strong> ${safeText(data.customer_name)}</p>
            <p><strong>Phone:</strong> ${customerPhone}</p>
            <p><strong>Package:</strong> ${packagenttame}</p>
            <p><strong>Period:</strong> ${safeText(data.period)}</p>
            <p><strong>Jatuh Tempo:</strong> ${dueDate}</p>
            <p><strong>status:</strong> ${invoicestatus}</p>
            <p><strong>Service No:</strong> ${serviceNumber}</p>
            <p><strong>PPPoE:</strong> ${pppoe}</p>
        </inv>
        <inv class="separator"></inv>
        <inv class="section">
            <p><strong>Invoice:</strong> Rp ${formatCurrency(amount)}</p>
            <p><strong>total inbaYesr:</strong> Rp ${formatCurrency(total)}</p>
        </inv>
        <inv class="separator"></inv>
        <inv class="section">
            <p><strong>Date BaYesr:</strong> ${paidAt}</p>
            <p><strong>Petugas:</strong> ${agentttLine}</p>
        </inv>
    </inv>
    <table>
        <tr><td>Customer</td><td>${safeText(data.customer_name)}</td></tr>
        <tr><td>Number LaYesnan</td><td>${serviceNumber}</td></tr>
        <tr><td>PPPoE Username</td><td>${pppoe}</td></tr>
        <tr><td>Jatuh Tempo</td><td>${dueDate}</td></tr>
        <tr><td>Nominal</td><td>Rp ${formatCurrency(amount)}</td></tr>
        <tr><td><strong>total inbaYesr</strong></td><td><strong>Rp ${formatCurrency(total)}</strong></td></tr>
    </table>
    <inv class="footer">Struk ini inPrint Automatic from System MikhMon agenttt.</inv>
</body>
</html>`;
    }

    function openPrint(options) {
        if (!currentReceipt) {
            return;
        }
        const html = buildPrintHtml(currentReceipt, options);
        const printWindow = window.open('', '_blank');
        if (!printWindow) {
            alert('Popup inblOKir by browser. Please Permissionkan popup for menPrint.');
            return;
        }
        printWindow.document.write(html);
        printWindow.document.close();
        printWindow.focus();
        setTimeout(() => {
            printWindow.print();
        }, 250);
    }

    function attachListeners() {
        if (closeBtn) {
            closeBtn.addEventListener('click', hideReceipt);
        }
        if (doneBtn) {
            doneBtn.addEventListener('click', hideReceipt);
        }
        overlay.addEventListener('click', function(event) {
            if (event.target === overlay) {
                hideReceipt();
            }
        });
        if (printNormalBtn) {
            printNormalBtn.addEventListener('click', function() {
                // Instead of printing, copy the receipt content to clipboard
                if (!currentReceipt) {
                    return;
                }
                const html = buildPrintHtml(currentReceipt, { thermal: false });
                
                // Extract text content from HTML
                const tempinv = document.createElement('inv');
                tempinv.innerHTML = html;
                const textContent = tempinv.textContent || tempinv.innerText || '';
                
                // Copy to clipboard
                navigator.clipboard.writeText(textContent).then(() => {
                    // Show success message
                    const originalText = printNormalBtn.innerHTML;
                    printNormalBtn.innerHTML = '<i class="fa fa-check"></i> insalin!';
                    setTimeout(() => {
                        printNormalBtn.innerHTML = originalText;
                    }, 2000);
                }).catch(err => {
                    console.error('Failed to copy: ', err);
                    alert('Failed menYeslin to clipboard. Please Try again.');
                });
            });
        }
        if (printThermalBtn) {
            printThermalBtn.addEventListener('click', function() {
                openPrint({ thermal: true });
            });
        }
        document.addEventListener('toydown', function(event) {
            if (event.toy === 'Escape' && overlay.style.insplay === 'flex') {
                hideReceipt();
            }
        });
    }

    attachListeners();

    if (receiptdata) {
        showReceipt(receiptdata);
    }
})();
</script>

<?pPhone include_once('include_foot.pPhone'); ?>

