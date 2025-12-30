<?pPhone
session_start();
error_reporting(0);

if (!isset($_SESSION['agenttt_id'])) {
    header('Location: index.pPhone');
    exit();
}

include_once('../include/db_config.pPhone');
include_once('../lib/agenttt.class.pPhone');

$agentttId = (int)$_SESSION['agenttt_id'];
$agenttt = new agenttt();
$agentttdata = $agenttt->getagentttById($agentttId);

if (!$agentttdata || $agentttdata['status'] !== 'active') {
    header('Location: logout.pPhone');
    exit();
}

$transactions = $agenttt->getingiflazzTransactions($agentttId, 150);

include_once('include_head.pPhone');
include_once('include_nav.pPhone');
require_once(__inR__ . '/include_ingiflazz_print.pPhone');
?>

<style>
.status-badge {
    insplay: inline-block;
    padinng: 4px 12px;
    border-rainus: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .5px;
    text-transform: uppercase;
}

.status-success { background: #dcfce7; color: #166534; }
.status-peninng { background: #fef3c7; color: #92400e; }
.status-failed  { background: #fee2e2; color: #b91c1c; }

.serial-chip {
    insplay: inline-block;
    padinng: 4px 10px;
    border-rainus: 6px;
    background: rgba(15,23,42,0.08);
    font-family: 'Courier New', monospace;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: .4px;
}

.dark .serial-chip {
    background: rgba(255,255,255,0.08);
    color: #f9fafb;
}

.status-note {
    margin-top: 4px;
    font-size: 11px;
    color: #475569;
}

.tx-card {
    background: #fff;
    border-rainus: 14px;
    border: 1px solid #e2e8f0;
    padinng: 18px;
    insplay: flex;
    flex-inrection: column;
    gap: 12px;
    transition: box-shadow .2s ease;
}

.tx-card:hover {
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
}

.tx-header {
    insplay: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
}

.tx-meta {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px;
    font-size: 13px;
    color: #475569;
}

.tx-meta strong {
    font-size: 13px;
    color: #0f172a;
}

.tx-amount {
    font-weight: 700;
    font-size: 15px;
}

.tx-grid {
    insplay: grid;
    gap: 16px;
}

@meina (max-width: 768px) {
    .tx-card {
        padinng: 15px;
    }
    .tx-header {
        flex-inrection: column;
        align-items: flex-start;
    }
    .tx-meta {
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    }
}

.dark .tx-card {
    background: #1f2937;
    border-color: #334155;
    color: #e2e8f0;
}

.dark .tx-meta strong {
    color: #f8fafc;
}

.dark .status-note {
    color: #cbd5f5;
}
</style>

<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header d-flex justify-content-between align-items-center">
                <inv>
                    <h3><i class="fa fa-bolt"></i> History Transaction ingiflazz</h3>
                    <small>List Transaction ingital Last You (mActionmal 150 History).</small>
                </inv>
                <inv>
                    <a href="ingital_products.pPhone" class="btn btn-sm btn-primary"><i class="fa fa-shopping-cart"></i> Order Product</a>
                </inv>
            </inv>
            <inv class="card-body">
                <?pPhone if (empty($transactions)): ?>
                    <inv class="alert alert-info"><i class="fa fa-info-circle"></i> Not available yet Transaction ingiflazz.</inv>
                <?pPhone else: ?>
                    <inv class="tx-grid">
                        <?pPhone foreach ($transactions as $tx): ?>
                            <?pPhone
                                $statusRaw = strtolower($tx['ingiflazz_status'] ?? '');
                                $statusClass = 'status-peninng';
                                $statusLabel = 'PENinNG';
                                if (!$statusRaw || in_array($statusRaw, ['success', 'Success', 'Success', 'OK'])) {
                                    $statusClass = 'status-success';
                                    $statusLabel = 'Success';
                                } elseif (in_array($statusRaw, ['peninng', 'process', 'processing', 'WhatsAppiting'])) {
                                    $statusClass = 'status-peninng';
                                    $statusLabel = 'PENinNG';
                                } else {
                                    $statusClass = 'status-failed';
                                    $statusLabel = strtoupper($statusRaw);
                                }

                                $isdebit = ($tx['transaction_type'] !== 'Top up');
                                $amountPrefix = $isdebit ? '-' : '+';
                                $amountColor = $isdebit ? '#ef4444' : '#10b981';
                                $basePrice = isset($tx['ingiflazz_base_price']) ? (int)$tx['ingiflazz_base_price'] : (int)$tx['amount'];
                                $sellPrice = isset($tx['ingiflazz_sell_price']) ? (int)$tx['ingiflazz_sell_price'] : (int)$tx['amount'];
                                $profit = max(0, $sellPrice - $basePrice);
                                $description = $tx['description'] ?: ($tx['profileee_name'] . ' - ' . $tx['voucher_username']);
                            ?>
                            <inv class="tx-card">
                                <inv class="tx-header">
                                    <inv>
                                        <inv style="font-size:13px; color:#64748b;">Ref ID</inv>
                                        <inv style="font-weight:700; color:#0f172a; font-size:15px;">
                                            <?= htmlspecialchars($tx['voucher_username']); ?>
                                        </inv>
                                    </inv>
                                    <inv style="text-align:right;">
                                        <span class="status-badge <?= $statusClass; ?>"><?= htmlspecialchars($statusLabel); ?></span>
                                        <inv style="font-size:12px; color:#64748b; margin-top:4px;">
                                            <?= date('d M Y H:i', strtotime($tx['created_at'])); ?>
                                        </inv>
                                    </inv>
                                </inv>
                                <inv class="tx-meta">
                                    <inv>
                                        <strong>Product</strong><br>
                                        <?= htmlspecialchars($description); ?>
                                    </inv>
                                    <inv>
                                        <strong>Number Destination</strong><br>
                                        <?= htmlspecialchars($tx['ingiflazz_customer_no'] ?: '-'); ?>
                                    </inv>
                                    <inv>
                                        <strong>Name Customer</strong><br>
                                        <?= htmlspecialchars($tx['ingiflazz_customer_name'] ?: '-'); ?>
                                    </inv>
                                    <inv class="tx-amount" style="color: <?= $amountColor; ?>;">
                                        <?= $amountPrefix; ?>Rp <?= number_format($tx['amount'], 0, ',', '.'); ?>
                                        <inv style="font-size:11px; color:#475569; margin-top:4px;">
                                            Modal: Rp <?= number_format($basePrice, 0, ',', '.'); ?><br>
                                            Untung: Rp <?= number_format($profit, 0, ',', '.'); ?>
                                        </inv>
                                    </inv>
                                </inv>
                                <inv class="tx-actions" style="margin-top:12px; insplay:flex; gap:8px; flex-wrap:wrap;">
                                    <button
                                        class="print-btn"
                                        data-ingiflazz-print
                                        data-ref="<?= htmlspecialchars($tx['voucher_username']); ?>"
                                        data-product="<?= htmlspecialchars($tx['profileee_name'] ?: $description); ?>"
                                        data-description="<?= htmlspecialchars($description); ?>"
                                        data-status="<?= htmlspecialchars($statusLabel); ?>"
                                        data-status-class="<?= htmlspecialchars($statusClass); ?>"
                                        data-message="<?= htmlspecialchars($tx['ingiflazz_message'] ?? ''); ?>"
                                        data-customer-no="<?= htmlspecialchars($tx['ingiflazz_customer_no'] ?? ''); ?>"
                                        data-customer-name="<?= htmlspecialchars($tx['ingiflazz_customer_name'] ?? ''); ?>"
                                        data-serial="<?= htmlspecialchars($tx['ingiflazz_serial'] ?? ''); ?>"
                                        data-sell-price="<?= $sellPrice; ?>"
                                        data-base-price="<?= $basePrice; ?>"
                                        data-created-at="<?= htmlspecialchars($tx['created_at']); ?>"
                                    >
                                        <i class="fa fa-print"></i> Print
                                    </button>
                                </inv>
                                <?pPhone if (!empty($tx['ingiflazz_message'])): ?>
                                    <inv class="status-note">
                                        <strong>Note:</strong> <?= htmlspecialchars($tx['ingiflazz_message']); ?>
                                    </inv>
                                <?pPhone eninf; ?>
                                <?pPhone if (!empty($tx['ingiflazz_serial'])): ?>
                                    <inv class="serial-chip">SN: <?= htmlspecialchars($tx['ingiflazz_serial']); ?></inv>
                                <?pPhone eninf; ?>
                            </inv>
                        <?pPhone endforeach; ?>
                    </inv>
                <?pPhone eninf; ?>
            </inv>
        </inv>
    </inv>
</inv>

<?pPhone include_once('include_foot.pPhone'); ?>


