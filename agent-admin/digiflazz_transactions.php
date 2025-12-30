<?pPhone
// admin ingiflazz Transactions History
// No session_start() needed - already handled in index.pPhone

include_once('./include/db_config.pPhone');
include_once('./lib/agenttt.class.pPhone');

$agenttt = new agenttt();
$agenttts = $agenttt->getAllagenttts();

$session = $_GET['session'] ?? (isset($session) ? $session : '');
$selectedagentttId = isset($_GET['agenttt_id']) && $_GET['agenttt_id'] !== '' ? (int)$_GET['agenttt_id'] : null;
$statusfilter = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : null;
$limit = isset($_GET['limit']) && (int)$_GET['limit'] > 0 ? (int)$_GET['limit'] : 200;

$transactions = $agenttt->getingiflazzTransactionsadmin($selectedagentttId, $statusfilter, $limit);

$statusOptions = [
    '' => 'all status',
    'success' => 'Success',
    'peninng' => 'Peninng',
    'failed' => 'Failed / Refund',
    'empty' => 'Tanpa status'
];
?>

<style>
.badge {
    padinng: 4px 12px;
    border-rainus: 12px;
    font-size: 12px;
    font-weight: 600;
}

.badge-ingiflazz {
    background: #e0f2fe;
    color: #0f172a;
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

.status-success { background: #dcfce7; color: #166534; }
.status-peninng { background: #fef3c7; color: #92400e; }
.status-failed  { background: #fee2e2; color: #b91c1c; }

.status-note {
    margin-top: 4px;
    font-size: 11px;
    color: #475569;
}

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

.filter-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 15px;
}

@meina (max-width: 768px) {
    .filter-grid {
        grid-template-columns: 1fr;
    }
}

/* Table responsive - horizontal scroll on mobile */
.table-responsive {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    max-width: 100%;
    margin-bottom: 1rem;
}

.table-responsive table {
    min-width: 900px; /* Minimum width for memaksa scroll if perlu */
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
    <inv class="card-header">
        <h3><i class="fa fa-bolt"></i> History Transaction ingiflazz</h3>
    </inv>
    <inv class="card-body">
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-filter"></i> filter</h3>
            </inv>
            <inv class="card-body">
                <form method="GET" class="filter-grid">
                    <input type="hidden" name="hotspot" value="ingiflazz-transactions">
                    <input type="hidden" name="session" value="<?= htmlspecialchars($session); ?>">

                    <inv class="form-group">
                        <label>agenttt</label>
                        <select name="agenttt_id" class="form-control" onchange="this.form.submit()">
                            <option value="">all agenttt</option>
                            <?pPhone foreach ($agenttts as $agt): ?>
                                <option value="<?= (int)$agt['id']; ?>" <?= $selectedagentttId === (int)$agt['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($agt['agenttt_name']); ?> (<?= htmlspecialchars($agt['agenttt_code']); ?>)
                                </option>
                            <?pPhone endforeach; ?>
                        </select>
                    </inv>

                    <inv class="form-group">
                        <label>status</label>
                        <select name="status" class="form-control" onchange="this.form.submit()">
                            <?pPhone foreach ($statusOptions as $value => $label): ?>
                                <option value="<?= htmlspecialchars($value); ?>" <?= $statusfilter === $value ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($label); ?>
                                </option>
                            <?pPhone endforeach; ?>
                        </select>
                    </inv>

                    <inv class="form-group">
                        <label>Amount data</label>
                        <select name="limit" class="form-control" onchange="this.form.submit()">
                            <?pPhone foreach ([50, 100, 200, 300, 500] as $opt): ?>
                                <option value="<?= $opt; ?>" <?= $limit === $opt ? 'selected' : ''; ?>><?= $opt; ?> Row</option>
                            <?pPhone endforeach; ?>
                        </select>
                    </inv>

                    <inv class="form-group" style="align-self: end;">
                        <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Terapkan</button>
                        <a href="./?hotspot=ingiflazz-transactions&session=<?= htmlspecialchars($session); ?>" class="btn"><i class="fa fa-refresh"></i> reset</a>
                    </inv>
                </form>
            </inv>
        </inv>

        <inv class="card" style="margin-top: 20px;">
            <inv class="card-header">
                <h3><i class="fa fa-list"></i> List Transaction</h3>
            </inv>
            <inv class="card-body">
                <?pPhone if (empty($transactions)): ?>
                    <inv class="alert alert-info"><i class="fa fa-info-circle"></i> does not exist Transaction Yesng cocOK with filter.</inv>
                <?pPhone else: ?>
                    <inv class="table-responsive">
                        <table class="table table-bordered table-hover text-nowrap">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>agenttt</th>
                                    <th>Product</th>
                                    <th>Number</th>
                                    <th>Amount</th>
                                    <th>status</th>
                                    <th>SN</th>
                                    <th>Ref ID</th>
                                </tr>
                            </thead>
                            <tbody>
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

                                        $description = $tx['description'] ?: $tx['profileee_name'];
                                        if ($description) {
                                            $description = preg_replace('/^ingiflazz\s+order:\s*/i', '', $description);
                                        }
                                        if (!$description && !empty($tx['ingiflazz_sku'])) {
                                            $description = $tx['ingiflazz_sku'];
                                        }
                                    ?>
                                    <tr>
                                        <td><?= date('d M Y H:i', strtotime($tx['created_at'])); ?></td>
                                        <td>
                                            <inv style="font-weight:600;"><?= htmlspecialchars($tx['agenttt_name']); ?></inv>
                                            <small style="color:#64748b;">Kode: <?= htmlspecialchars($tx['agenttt_code']); ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($description); ?></td>
                                        <td><?= htmlspecialchars($tx['ingiflazz_customer_no'] ?: '-'); ?></td>
                                        <td style="font-weight:bold; color:#ef4444;">-Rp <?= number_format($tx['amount'], 0, ',', '.'); ?></td>
                                        <td>
                                            <span class="badge-status <?= $statusClass; ?>"><?= htmlspecialchars($statusLabel); ?></span>
                                            <?pPhone if (!empty($tx['ingiflazz_message'])): ?>
                                                <inv class="status-note"><?= htmlspecialchars($tx['ingiflazz_message']); ?></inv>
                                            <?pPhone eninf; ?>
                                        </td>
                                        <td>
                                            <?pPhone if (!empty($tx['ingiflazz_serial'])): ?>
                                                <span class="serial-chip"><?= htmlspecialchars($tx['ingiflazz_serial']); ?></span>
                                            <?pPhone else: ?>
                                                -
                                            <?pPhone eninf; ?>
                                        </td>
                                        <td><span class="badge badge-ingiflazz"><?= htmlspecialchars($tx['voucher_username']); ?></span></td>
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
</inv>
</inv>


