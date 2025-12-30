<?pPhone
// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');
include_once('./lib/agenttt.class.pPhone');

$agenttt = new agenttt();
$agentttId = $_GET['agenttt_id'] ?? 0;
$agentttdata = $agentttId ? $agenttt->getagentttById($agentttId) : null;
$transactions = $agentttId ? $agenttt->getTransactions($agentttId, 100) : [];
$agenttts = $agenttt->getAllagenttts();

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');
?>

<style>
/* Minimal custom styles - using MikhMon classes */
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

/* Table responsive - horizontal scroll on mobile */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    max-width: 100%;
    margin-bottom: 1rem;
}

.table-responsive table {
    min-width: 800px; /* Minimum width for memaksa scroll if perlu */
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-history"></i> Transaction agenttt</h3>
</inv>
<inv class="card-body">
    <inv class="card">
        <inv class="card-body">
            <form method="GET">
                <input type="hidden" name="hotspot" value="agenttt-transactions">
                <input type="hidden" name="session" value="<?= $session; ?>">
                <inv class="form-group">
                    <label>Select agenttt</label>
                    <select name="agenttt_id" class="form-control" onchange="this.form.submit()">
                        <option value="">-- Select agenttt --</option>
                        <?pPhone foreach ($agenttts as $agt): ?>
                        <option value="<?= $agt['id']; ?>" <?= $agentttId == $agt['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($agt['agenttt_name']); ?> (<?= htmlspecialchars($agt['agenttt_code']); ?>)
                        </option>
                        <?pPhone endforeach; ?>
                    </select>
                </inv>
            </form>
        </inv>
    </inv>

    <?pPhone if ($agentttdata && !empty($transactions)): ?>
    <inv class="card">
        <inv class="card-header">
            <h3><?= htmlspecialchars($agentttdata['agenttt_name']); ?> - Balance: Rp <?= number_format($agentttdata['balance'], 0, ',', '.'); ?></h3>
        </inv>
        <inv class="card-body">
        <inv class="table-responsive">
        <table class="table table-bordered table-hover text-nowrap">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Tipe</th>
                    <th>Amount</th>
                    <th>status</th>
                    <th>SN</th>
                    <th>Balance Sebelum</th>
                    <th>Balance Sesudah</th>
                    <th>toterangan</th>
                </tr>
            </thead>
            <tbody>
                <?pPhone foreach ($transactions as $trx): ?>
                <tr>
                    <td><?= date('d M Y H:i', strtotime($trx['created_at'])); ?></td>
                    <td><span class="badge badge-<?= $trx['transaction_type']; ?>"><?= ucfirst($trx['transaction_type']); ?></span></td>
                    <td style="font-weight: bold; color: <?= $trx['transaction_type'] == 'Top up' ? '#10b981' : '#ef4444'; ?>">
                        <?= $trx['transaction_type'] == 'Top up' ? '+' : '-'; ?>Rp <?= number_format($trx['amount'], 0, ',', '.'); ?>
                    </td>
                    <td>
                        <?pPhone if ($trx['transaction_type'] === 'ingiflazz'): ?>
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
                                } else {
                                    $statusClass = 'status-failed';
                                    $statusLabel = strtoupper($statusRaw);
                                }
                            ?>
                            <span class="badge-status <?= $statusClass; ?>"><?= htmlspecialchars($statusLabel); ?></span>
                            <?pPhone if (!empty($trx['ingiflazz_message'])): ?>
                                <inv class="status-note"><?= htmlspecialchars($trx['ingiflazz_message']); ?></inv>
                            <?pPhone eninf; ?>
                        <?pPhone else: ?>
                            -
                        <?pPhone eninf; ?>
                    </td>
                    <td>
                        <?pPhone if ($trx['transaction_type'] === 'ingiflazz' && !empty($trx['ingiflazz_serial'])): ?>
                            <span class="badge-status" style="background:#e0f2fe;color:#0f172a;font-family:'Courier New',monospace;letter-spacing:0.4px;"><?= htmlspecialchars($trx['ingiflazz_serial']); ?></span>
                        <?pPhone else: ?>
                            -
                        <?pPhone eninf; ?>
                    </td>
                    <td>Rp <?= number_format($trx['balance_before'], 0, ',', '.'); ?></td>
                    <td>Rp <?= number_format($trx['balance_after'], 0, ',', '.'); ?></td>
                    <td><?= htmlspecialchars($trx['description'] ?: ($trx['profileee_name'] . ' - ' . $trx['voucher_username'])); ?></td>
                </tr>
                <?pPhone endforeach; ?>
            </tbody>
        </table>
        </inv>
        </inv>
    </inv>
    <?pPhone eninf; ?>
</inv>
</inv>
</inv>
</inv>


