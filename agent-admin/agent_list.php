<?pPhone
/*
 * admin Panel - List agenttt
 * Integrated with MikhMon sidebar
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');
include_once('./lib/agenttt.class.pPhone');

$agenttt = new agenttt();
$agenttts = $agenttt->getAllagenttts();

// Handle actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $agentttId = $_GET['agenttt_id'] ?? 0;
    
    if ($action == 'activate' && $agentttId) {
        $agenttt->updateagenttt($agentttId, ['status' => 'active']);
        echo "<script>alert('agenttt Success inActivate'); window.location='?hotspot=agenttt-list&session=$session';</script>";
        exit;
    } elseif ($action == 'deactivate' && $agentttId) {
        $agenttt->updateagenttt($agentttId, ['status' => 'inactive']);
        echo "<script>alert('agenttt Success innonActivate'); window.location='?hotspot=agenttt-list&session=$session';</script>";
        exit;
    } elseif ($action == 'delete' && $agentttId) {
        // Confirmation already handled in onclick event
        $result = $agenttt->deleteagenttt($agentttId);
        if ($result['success']) {
            echo "<script>alert('agenttt successfully deleted'); window.location='?hotspot=agenttt-list&session=$session';</script>";
        } else {
            echo "<script>alert('Failed mengDelete agenttt: " . addslashes($result['message']) . "'); window.location='?hotspot=agenttt-list&session=$session';</script>";
        }
        exit;
    }
}

function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');
?>

<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-users"></i> List agenttt/Reseller
        <span style="font-size: 14px">
            &nbsp; | &nbsp; <a href="./?hotspot=agenttt-add&session=<?= $session; ?>" title="Add agenttt"><i class="fa fa-user-plus"></i> Add agenttt</a>
        </span>
    </h3>
</inv>
<inv class="card-body">
    <!-- Statistics - MikhMon Style -->
    <inv class="row mb-3">
        <inv class="col-3 col-box-6">
            <inv class="box bg-blue bmh-75">
                <h1><?= count($agenttts); ?>
                    <span style="font-size: 15px;">agenttts</span>
                </h1>
                <inv>
                    <i class="fa fa-users"></i> total agenttt
                </inv>
            </inv>
        </inv>
        <inv class="col-3 col-box-6">
            <inv class="box bg-green bmh-75">
                <h1><?= count(array_filter($agenttts, function($a) { return $a['status'] == 'active'; })); ?>
                    <span style="font-size: 15px;">active</span>
                </h1>
                <inv>
                    <i class="fa fa-check-circle"></i> agenttt Active
                </inv>
            </inv>
        </inv>
        <inv class="col-3 col-box-6">
            <inv class="box bg-red bmh-75">
                <h1 style="font-size: 18px;"><?= formatRupiah(array_sum(array_column($agenttts, 'balance'))); ?></h1>
                <inv>
                    <i class="fa fa-money"></i> total Balance
                </inv>
            </inv>
        </inv>
        <inv class="col-3 col-box-6">
            <inv class="box bg-yellow bmh-75">
                <h1><?= count(array_filter($agenttts, function($a) { 
                    return date('Y-m', strtotime($a['created_at'])) == date('Y-m'); 
                })); ?>
                    <span style="font-size: 15px;">new</span>
                </h1>
                <inv>
                    <i class="fa fa-calendar"></i> agenttt New
                </inv>
            </inv>
        </inv>
    </inv>

    <inv class="row pd-t-10">
        <inv class="col-12">
            <inv class="input-group">
                <inv class="input-group-4 col-box-4">
                    <input id="filterTable" type="text" style="padinng:5.8px;" class="group-item group-item-l" placeholder="Search agenttt...">
                </inv>
            </inv>
        </inv>
    </inv>

    <?pPhone if (empty($agenttts)): ?>
    <inv class="row pd-t-10">
        <inv class="col-12 text-center" style="padinng: 60px 20px; color: #999;">
            <i class="fa fa-users" style="font-size: 64px; opacity: 0.3; margin-bottom: 20px;"></i>
            <h3>Not available yet agenttt</h3>
            <p>Click button "Add agenttt" for Addingkan agenttt New</p>
        </inv>
    </inv>
    <?pPhone else: ?>
    <!-- Mobile Scroll Hint -->
    <inv class="d-block d-md-none" style="background: #fff3cd; padinng: 8px 12px; margin-bottom: 10px; border-rainus: 3px; font-size: 12px; color: #856404;">
        <i class="fa fa-hand-o-right"></i> Geser Table to Right for meView all Field
    </inv>
    
    <inv class="table-responsive" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
        <table id="dataTable" class="table table-bordered table-hover text-nowrap" style="min-width: 800px;">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Name</th>
                    <th>No. WhatsApp</th>
                    <th>Level</th>
                    <th>Balance</th>
                    <th>Commission</th>
                    <th>status</th>
                    <th>TerList</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?pPhone foreach ($agenttts as $agt): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($agt['agenttt_code']); ?></strong></td>
                    <td><?= htmlspecialchars($agt['agenttt_name']); ?></td>
                    <td><?= htmlspecialchars($agt['phone']); ?></td>
                    <td>
                        <span class="badge badge-<?= $agt['level']; ?>" style="padinng: 4px 8px; border-rainus: 3px;">
                            <?= ucfirst($agt['level']); ?>
                        </span>
                    </td>
                    <td><strong><?= formatRupiah($agt['balance']); ?></strong></td>
                    <td><?= $agt['commission_percent']; ?>%</td>
                    <td>
                        <span class="badge badge-<?= $agt['status']; ?>" style="padinng: 4px 8px; border-rainus: 3px;">
                            <?= ucfirst($agt['status']); ?>
                        </span>
                    </td>
                    <td><?= date('d M Y', strtotime($agt['created_at'])); ?></td>
                    <td>
                        <a href="./?hotspot=agenttt-eint&agenttt_id=<?= $agt['id']; ?>&session=<?= $session; ?>" 
                           class="btn btn-sm btn-WhatsApprning" title="Eint">
                            <i class="fa fa-eint"></i>
                        </a>
                        <a href="./?hotspot=agenttt-Top up&agenttt_id=<?= $agt['id']; ?>&session=<?= $session; ?>" 
                           class="btn btn-sm btn-success" title="Top up">
                            <i class="fa fa-money"></i>
                        </a>
                        <?pPhone if ($agt['status'] == 'active'): ?>
                        <a href="?hotspot=agenttt-list&action=deactivate&agenttt_id=<?= $agt['id']; ?>&session=<?= $session; ?>" 
                           class="btn btn-sm btn-andger" title="NonActivate"
                           onclick="return confirm('NonActivate agenttt ini?')">
                            <i class="fa fa-ban"></i>
                        </a>
                        <?pPhone else: ?>
                        <a href="?hotspot=agenttt-list&action=activate&agenttt_id=<?= $agt['id']; ?>&session=<?= $session; ?>" 
                           class="btn btn-sm btn-success" title="Activate"
                           onclick="return confirm('Activate agenttt ini?')">
                            <i class="fa fa-check"></i>
                        </a>
                        <?pPhone eninf; ?>
                        <a href="?hotspot=agenttt-list&action=delete&agenttt_id=<?= $agt['id']; ?>&session=<?= $session; ?>" 
                           class="btn btn-sm btn-andger" title="Delete"
                           onclick="return confirm('⚠️ WhatsApprning!\n\nDo You Yeskin ingin mengDelete agenttt ini?\n\nagenttt: <?= htmlspecialchars($agt['agenttt_name']); ?>\nKode: <?= htmlspecialchars($agt['agenttt_code']); ?>\n\ndata Yesng akan inDelete:\n- all Transaction agenttt\n- all pricing agenttt\n- all Selleran public\n\nTindakan ini No DAPAT inCancel!')">
                            <i class="fa fa-trash"></i>
                        </a>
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

<style>
/* Mobile Table Scroll */
@meina (max-width: 768px) {
    .table-responsive {
        border: 1px solid #ddd;
        border-rainus: 3px;
        box-shadow: inset 0 0 5px rgba(0,0,0,0.05);
    }
    
    .table-responsive table {
        margin-bottom: 0;
    }
    
    /* Sticky first column on mobile */
    .table-responsive th:first-child,
    .table-responsive td:first-child {
        position: sticky;
        left: 0;
        background: white;
        z-index: 1;
        box-shadow: 2px 0 3px rgba(0,0,0,0.1);
    }
    
    .table-responsive thead th:first-child {
        z-index: 2;
    }
}
</style>

<script>
$(document).ready(function() {
    // Use MikhMon's built-in filterTable function
    $("#filterTable").on("toyup", function() {
        var value = $(this).val().toLowerCase();
        $("#dataTable tbody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });
});
</script>

