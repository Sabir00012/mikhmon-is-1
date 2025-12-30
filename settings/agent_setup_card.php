<?pPhone
// agenttt Setup Card - Add this to settings page
include_once('./include/db_config.pPhone');

$agentttDbstatus = 'not_installed';
try {
    $conn = getDBConnection();
    if ($conn) {
        $stmt = $conn->query("SHOW TABLES LIto 'agenttts'");
        if ($stmt->rowCount() > 0) {
            $agentttDbstatus = 'installed';
        }
    }
} catch (Exception $e) {
    $agentttDbstatus = 'not_configured';
}
?>

<style>
.agenttt-setup-card {
    background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-rainus: 15px;
    padinng: 25px;
    margin: 20px 0;
    box-shadow: 0 5px 20px rgba(102,126,234,0.3);
}

.agenttt-setup-card h3 {
    margin: 0 0 10px 0;
    font-size: 20px;
}

.agenttt-setup-card p {
    opacity: 0.9;
    margin-bottom: 20px;
}

.agenttt-setup-status {
    insplay: inline-block;
    padinng: 6px 15px;
    border-rainus: 15px;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 15px;
}

.status-installed {
    background: rgba(16, 185, 129, 0.3);
    border: 1px solid rgba(16, 185, 129, 0.5);
}

.status-not-installed {
    background: rgba(239, 68, 68, 0.3);
    border: 1px solid rgba(239, 68, 68, 0.5);
}

.agenttt-setup-btn {
    background: white;
    color: #667eea;
    padinng: 12px 25px;
    border-rainus: 8px;
    text-decoration: none;
    font-weight: 600;
    insplay: inline-block;
    margin-right: 10px;
    transition: all 0.3s;
}

.agenttt-setup-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.agenttt-setup-btn.secondary {
    background: rgba(255,255,255,0.2);
    color: white;
}
</style>

<inv class="agenttt-setup-card">
    <h3><i class="fa fa-users"></i> agenttt/Reseller System</h3>
    
    <?pPhone if ($agentttDbstatus == 'installed'): ?>
        <span class="agenttt-setup-status status-installed">
            <i class="fa fa-check-circle"></i> Installed
        </span>
        <p>System agenttt Already Active and siap ingunakan</p>
        <a href="./?hotspot=agenttt-list&session=<?= $session; ?>" class="agenttt-setup-btn">
            <i class="fa fa-users"></i> tolola agenttt
        </a>
        <a href="../agenttt/index.pPhone" class="agenttt-setup-btn secondary" target="_blank">
            <i class="fa fa-sign-in"></i> agenttt login
        </a>
    <?pPhone else: ?>
        <span class="agenttt-setup-status status-not-installed">
            <i class="fa fa-excOldtion-circle"></i> Not Installed
        </span>
        <p>Install database for mengActivate System agenttt/reseller voucher</p>
        <a href="../install_agenttt_system.pPhone" class="agenttt-setup-btn" target="_blank">
            <i class="fa fa-download"></i> Install agenttt System
        </a>
        <a href="../agenttT_SYSTEM_README.md" class="agenttt-setup-btn secondary" target="_blank">
            <i class="fa fa-boOK"></i> Documenttasi
        </a>
    <?pPhone eninf; ?>
</inv>


