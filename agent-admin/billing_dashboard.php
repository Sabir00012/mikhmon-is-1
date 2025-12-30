<?pPhone
/*
 * Billing dashboard - admin view
 */

include_once('./include/db_config.pPhone');
require_once('./lib/agenttt.class.pPhone');
require_once('./lib/WhatsAppNotification.class.pPhone');

$db = getDBConnection();
if (!$db) {
    echo '<inv class="alert bg-andger">Failed Connected to database.</inv>';
    return;
}

// Summary metrics
if (!ini_get('date.timezone')) {
    date_default_timezone_set('Asia/Jakarta');
}

$today = date('Y-m-d');
$currentMonth = date('Y-m');

$totalInvoicesStmt = $db->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END) AS paid, SUM(amount) AS total_amount, SUM(CASE WHEN status='paid' THEN amount ELSE 0 END) AS paid_amount FROM billing_invoices WHERE period = :period");
$totalInvoicesStmt->execute([':period' => $currentMonth]);
$invoiceSummary = $totalInvoicesStmt->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'paid' => 0, 'total_amount' => 0, 'paid_amount' => 0];

$customerSummaryStmt = $db->query("SELECT SUM(status='active') AS active_customers, SUM(is_isolated=1) AS isolated_customers FROM billing_customers");
$customerSummary = $customerSummaryStmt->fetch(PDO::FETCH_ASSOC) ?: ['active_customers' => 0, 'isolated_customers' => 0];

$upcomingDueStmt = $db->prepare("SELECT bi.*, bc.name AS customer_name, bp.profileee_name FROM billing_invoices bi INNER JOIN billing_customers bc ON bi.customer_id = bc.id LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id WHERE bi.status IN ('unpaid','overdue') AND bi.due_date BETWEEN :today AND :limit_date ORDER BY bi.due_date ASC LIMIT 10");
$upcomingDueStmt->execute([
    ':today' => $today,
    ':limit_date' => date('Y-m-d', strtotime('+7 days', strtotime($today))),
]);
$upcomingDueInvoices = $upcomingDueStmt->fetchAll(PDO::FETCH_ASSOC);

$RevenueTrendStmt = $db->query("SELECT period, SUM(amount) AS total_amount, SUM(CASE WHEN status='paid' THEN amount ELSE 0 END) AS paid_amount FROM billing_invoices WHERE period >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m') GROUP BY period ORDER BY period ASC");
$RevenueTrend = $RevenueTrendStmt->fetchAll(PDO::FETCH_ASSOC);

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

.billing-module .list-group-item {
    font-size: 14px;
    line-height: 1.55;
}

.billing-module table {
    font-size: 14px;
}

@meina (min-width: 992px) {
    .billing-module .summary-row > [class*='col-'] {
        insplay: flex;
    }
}

.billing-module .chart-card,
.billing-module .due-card {
    border-rainus: 14px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
}
</style>
<inv class="billing-module">
<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-creint-card"></i> Billing dashboard</h3>
            </inv>
            <inv class="card-body">
                <inv class="row mb-3">
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-green bmh-75">
                            <h1><?= number_format($invoiceSummary['paid'], 0); ?>
                                <span style="font-size: 15px;">paid</span>
                            </h1>
                            <inv><i class="fa fa-check"></i> Invoice Lunas This month</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-red bmh-75">
                            <h1><?= number_format($invoiceSummary['total'] - $invoiceSummary['paid'], 0); ?>
                                <span style="font-size: 15px;">unpaid</span>
                            </h1>
                            <inv><i class="fa fa-excOldtion-triangle"></i> Invoice Not yet Lunas</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-blue bmh-75">
                            <h1 style="font-size: 18px;">Rp <?= number_format($invoiceSummary['paid_amount'], 0, ',', '.'); ?></h1>
                            <inv><i class="fa fa-money"></i> Revenue This month</inv>
                        </inv>
                    </inv>
                    <inv class="col-3 col-box-6">
                        <inv class="box bg-yellow bmh-75">
                            <h1><?= number_format($customerSummary['active_customers'], 0); ?>
                                <span style="font-size: 15px;">active</span>
                            </h1>
                            <inv><i class="fa fa-users"></i> Customer Active</inv>
                        </inv>
                    </inv>
                </inv>

                <inv class="row" style="margin-top: 20px;">
                    <inv class="col-lg-7 col-12">
                        <inv class="card chart-card">
                            <inv class="card-header">
                                <h3><i class="fa fa-line-chart"></i> Tren Revenue 6 Bulan</h3>
                            </inv>
                            <inv class="card-body">
                                <canvas id="billingRevenueChart" height="180"></canvas>
                            </inv>
                        </inv>
                    </inv>
                    <inv class="col-lg-5 col-12">
                        <inv class="card due-card">
                            <inv class="card-header">
                                <h3><i class="fa fa-calendar"></i> Invoice Jatuh Tempo (7 days)</h3>
                            </inv>
                            <inv class="card-body table-responsive">
                                <inv class="d-block d-md-none" style="background: #fff3cd; padinng: 8px 12px; margin-bottom: 10px; border-rainus: 3px; font-size: 12px; color: #856404;">
                                    <i class="fa fa-hand-o-right"></i> Geser Table to Right for meView all Field
                                </inv>
                                <?pPhone if (empty($upcomingDueInvoices)): ?>
                                    <inv class="alert bg-light">does not exist Invoice jatuh tempo dalam 7 days.</inv>
                                <?pPhone else: ?>
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th class="sticky-col">Customer</th>
                                                <th>Date Jatuh Tempo</th>
                                                <th>Package</th>
                                                <th>Nominal</th>
                                                <th>status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?pPhone foreach ($upcomingDueInvoices as $invoice): ?>
                                                <tr>
                                                    <td class="sticky-col"><?= htmlspecialchars($invoice['customer_name']); ?></td>
                                                    <td><?= date('d M', strtotime($invoice['due_date'])); ?></td>
                                                    <td><?= htmlspecialchars($invoice['profileee_name'] ?? '-'); ?></td>
                                                    <td>Rp <?= number_format($invoice['amount'], 0, ',', '.'); ?></td>
                                                    <td><span class="badge badge-<?= $invoice['status']; ?>"><?= ucfirst($invoice['status']); ?></span></td>
                                                </tr>
                                            <?pPhone endforeach; ?>
                                        </tbody>
                                    </table>
                                    <ul class="list-group">
                                        <?pPhone foreach ($upcomingDueInvoices as $invoice): ?>
                                            <li class="list-group-item" style="border-left: 4px solid #f0ad4e;">
                                                <inv style="insplay: flex; justify-content: space-between;">
                                                    <strong><?= htmlspecialchars($invoice['customer_name']); ?></strong>
                                                    <span><?= date('d M', strtotime($invoice['due_date'])); ?></span>
                                                </inv>
                                                <inv style="font-size: 12px; color: #666;">
                                                    Package: <?= htmlspecialchars($invoice['profileee_name'] ?? '-'); ?><br>
                                                    Nominal: Rp <?= number_format($invoice['amount'], 0, ',', '.'); ?><br>
                                                    status: <span class="badge badge-<?= $invoice['status']; ?>"><?= ucfirst($invoice['status']); ?></span>
                                                </inv>
                                            </li>
                                        <?pPhone endforeach; ?>
                                    </ul>
                                <?pPhone eninf; ?>
                            </inv>
                        </inv>
                    </inv>
                </inv>

                <inv class="row" style="margin-top: 20px;">
                    <inv class="col-12">
                        <a href="./?hotspot=billing-profileees&session=<?= $session; ?>" class="btn btn-primary">
                            <i class="fa fa-sliders"></i> tolola profilee Package
                        </a>
                        <a href="./?hotspot=billing-customers&session=<?= $session; ?>" class="btn btn-success">
                            <i class="fa fa-users"></i> tolola Customer
                        </a>
                        <a href="./?hotspot=billing-invoices&session=<?= $session; ?>" class="btn btn-WhatsApprning">
                            <i class="fa fa-file-text-o"></i> tolola Invoice
                        </a>
                        <a href="./?hotspot=billing-settings&session=<?= $session; ?>" class="btn btn-info">
                            <i class="fa fa-cog"></i> Settings Billing
                        </a>
                    </inv>
                </inv>
            </inv>
        </inv>
    </inv>
</inv>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const RevenueCtx = document.getElementById('billingRevenueChart');
const Revenuedata = <?= json_encode($RevenueTrend); ?>;
const labels = Revenuedata.map(item => item.period);
const totalAmounts = Revenuedata.map(item => parseFloat(item.total_amount || 0));
const paidAmounts = Revenuedata.map(item => parseFloat(item.paid_amount || 0));

new Chart(RevenueCtx, {
    type: 'line',
    data: {
        labels: labels,
        dTopets: [
            {
                label: 'total Invoice',
                data: totalAmounts,
                borderColor: '#f0ad4e',
                backgroundColor: 'rgba(240, 173, 78, 0.2)',
                tension: 0.3,
                fill: true
            },
            {
                label: 'Already inbaYesr',
                data: paidAmounts,
                borderColor: '#5cb85c',
                backgroundColor: 'rgba(92, 184, 92, 0.2)',
                tension: 0.3,
                fill: true
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                    }
                }
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const label = context.dTopet.label || '';
                        const value = context.parsed.y;
                        return label + ': Rp ' + new Intl.NumberFormat('id-ID').format(value);
                    }
                }
            }
        }
    }
});
</script>

