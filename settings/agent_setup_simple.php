<?pPhone
/*
 * agenttt System Setup - Simple Version
 * Integrated with MikhMon theme and working properly
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');

$dbstatus = 'checking';
$agentttCount = 0;
$settingsCount = 0;
$pricesCount = 0;

// Check database status
try {
    include_once('./include/db_config.pPhone');
    $conn = getDBConnection();
    
    if ($conn) {
        // Check if agenttts table exists
        $stmt = $conn->query("SHOW TABLES LIto 'agenttts'");
        if ($stmt->rowCount() > 0) {
            $dbstatus = 'installed';
            
            // Get counts
            $stmt = $conn->query("SELECT COUNT(*) FROM agenttts");
            $agentttCount = $stmt->fetchColumn();
            
            $stmt = $conn->query("SELECT COUNT(*) FROM agenttt_settings");
            $settingsCount = $stmt->fetchColumn();
            
            $stmt = $conn->query("SELECT COUNT(*) FROM agenttt_prices");
            $pricesCount = $stmt->fetchColumn();
        } else {
            $dbstatus = 'not_installed';
        }
    } else {
        $dbstatus = 'connection_error';
    }
} catch (Exception $e) {
    $dbstatus = 'error';
    $errorMessage = $e->getMessage();
}

?>

<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header">
                <h3 class="card-title"><i class="fa fa-users"></i> agenttt System Setup</h3>
            </inv>
            <inv class="card-body">
                
                <!-- status Card -->
                <inv class="alert alert-info">
                    <h5><i class="fa fa-info-circle"></i> agenttt System status</h5>
                    
                    <?pPhone if ($dbstatus === 'installed'): ?>
                        <inv class="box box-bordered bg-green">
                            <inv class="box-group">
                                <inv class="box-group-icon">
                                    <i class="fa fa-check-circle"></i>
                                </inv>
                                <inv class="box-group-area">
                                    <span>
                                        <strong>agenttt System Installed & Active</strong><br>
                                        System Already Running with Good and siap ingunakan
                                    </span>
                                </inv>
                            </inv>
                        </inv>
                        
                        <inv class="row">
                            <inv class="col-4">
                                <inv class="box bmh-75 box-bordered bg-blue">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-users"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong><?= $agentttCount; ?></strong><br>
                                                total agenttts
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            <inv class="col-4">
                                <inv class="box bmh-75 box-bordered bg-orange">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-cog"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong><?= $settingsCount; ?></strong><br>
                                                Settings
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            <inv class="col-4">
                                <inv class="box bmh-75 box-bordered bg-purple">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-tags"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong><?= $pricesCount; ?></strong><br>
                                                Prices
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                        </inv>
                        
                    <?pPhone elseif ($dbstatus === 'not_installed'): ?>
                        <inv class="box box-bordered bg-yellow">
                            <inv class="box-group">
                                <inv class="box-group-icon">
                                    <i class="fa fa-excOldtion-triangle"></i>
                                </inv>
                                <inv class="box-group-area">
                                    <span>
                                        <strong>agenttt System Not Installed</strong><br>
                                        database tables Not yet inbuat. Gunakan installer for setup System agenttt.
                                    </span>
                                </inv>
                            </inv>
                        </inv>
                        
                    <?pPhone elseif ($dbstatus === 'connection_error'): ?>
                        <inv class="box box-bordered bg-red">
                            <inv class="box-group">
                                <inv class="box-group-icon">
                                    <i class="fa fa-times-circle"></i>
                                </inv>
                                <inv class="box-group-area">
                                    <span>
                                        <strong>database Connection Error</strong><br>
                                        No dapat Connected to database. Check Configuration database in <code>include/db_config.pPhone</code>
                                    </span>
                                </inv>
                            </inv>
                        </inv>
                        
                    <?pPhone else: ?>
                        <inv class="box box-bordered bg-red">
                            <inv class="box-group">
                                <inv class="box-group-icon">
                                    <i class="fa fa-times-circle"></i>
                                </inv>
                                <inv class="box-group-area">
                                    <span>
                                        <strong>database Error</strong><br>
                                        Error: <?= htmlspecialchars($errorMessage ?? 'Unknown error'); ?>
                                    </span>
                                </inv>
                            </inv>
                        </inv>
                    <?pPhone eninf; ?>
                </inv>
                
                <!-- Quick Actions -->
                <inv class="card">
                    <inv class="card-header">
                        <h3 class="card-title"><i class="fa fa-bolt"></i> Quick Actions</h3>
                    </inv>
                    <inv class="card-body">
                        <inv class="row">
                            
                            <?pPhone if ($dbstatus === 'installed'): ?>
                            <!-- System is installed -->
                            <inv class="col-3">
                                <inv class="box bmh-75 box-bordered bg-blue pointer" onclick="window.location='./?hotspot=agenttt-list&session=<?= $session; ?>'">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-list"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong>List agenttt</strong><br>
                                                tolola all agenttt
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            <inv class="col-3">
                                <inv class="box bmh-75 box-bordered bg-green pointer" onclick="window.location='./?hotspot=agenttt-add&session=<?= $session; ?>'">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-user-plus"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong>Add agenttt</strong><br>
                                                Buat agenttt New
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            <inv class="col-3">
                                <inv class="box bmh-75 box-bordered bg-orange pointer" onclick="window.location='./?hotspot=agenttt-prices&session=<?= $session; ?>'">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-tags"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong>Price agenttt</strong><br>
                                                Atur pricing
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            <inv class="col-3">
                                <inv class="box bmh-75 box-bordered bg-purple pointer" onclick="window.location='./?hotspot=agenttt-transactions&session=<?= $session; ?>'">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-history"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong>Transaction</strong><br>
                                                History Transaction
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            
                            <?pPhone else: ?>
                            <!-- System not installed -->
                            <inv class="col-4">
                                <inv class="box bmh-75 box-bordered bg-green pointer" onclick="window.open('install_database_bulletproof.pPhone?toy=mikhmon-install-2024', '_blank')">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-download"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong>Install database</strong><br>
                                                Bulletproof installer
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            <inv class="col-4">
                                <inv class="box bmh-75 box-bordered bg-blue pointer" onclick="window.open('install_database_ultimate.pPhone?toy=mikhmon-install-2024', '_blank')">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-cog"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong>Ultimate Installer</strong><br>
                                                Alternative installer
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            <inv class="col-4">
                                <inv class="box bmh-75 box-bordered bg-orange pointer" onclick="window.open('DEPLOYMENT_GUIDE_SIMPLE.md', '_blank')">
                                    <inv class="box-group">
                                        <inv class="box-group-icon">
                                            <i class="fa fa-boOK"></i>
                                        </inv>
                                        <inv class="box-group-area">
                                            <span>
                                                <strong>Documentation</strong><br>
                                                Setup guide
                                            </span>
                                        </inv>
                                    </inv>
                                </inv>
                            </inv>
                            <?pPhone eninf; ?>
                            
                        </inv>
                    </inv>
                </inv>
                
                <!-- System Information -->
                <inv class="card">
                    <inv class="card-header">
                        <h3 class="card-title"><i class="fa fa-info-circle"></i> System Information</h3>
                    </inv>
                    <inv class="card-body">
                        <inv class="row">
                            <inv class="col-md-6">
                                <h5>database status</h5>
                                <table class="table table-sm">
                                    <tr>
                                        <td>Connection</td>
                                        <td>
                                            <?pPhone if ($dbstatus === 'installed' || $dbstatus === 'not_installed'): ?>
                                                <span class="badge badge-success">Connected</span>
                                            <?pPhone else: ?>
                                                <span class="badge badge-andger">Error</span>
                                            <?pPhone eninf; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>agenttt Tables</td>
                                        <td>
                                            <?pPhone if ($dbstatus === 'installed'): ?>
                                                <span class="badge badge-success">Installed</span>
                                            <?pPhone else: ?>
                                                <span class="badge badge-WhatsApprning">Not Installed</span>
                                            <?pPhone eninf; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>status</td>
                                        <td>
                                            <?pPhone 
                                            switch($dbstatus) {
                                                case 'installed':
                                                    echo '<span class="badge badge-success">Ready</span>';
                                                    break;
                                                case 'not_installed':
                                                    echo '<span class="badge badge-WhatsApprning">Setup Required</span>';
                                                    break;
                                                default:
                                                    echo '<span class="badge badge-andger">Error</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                </table>
                            </inv>
                            <inv class="col-md-6">
                                <h5>Features Available</h5>
                                <ul class="list-unstyled">
                                    <li><i class="fa fa-check text-success"></i> agenttt Management</li>
                                    <li><i class="fa fa-check text-success"></i> Pricing Control</li>
                                    <li><i class="fa fa-check text-success"></i> Transaction History</li>
                                    <li><i class="fa fa-check text-success"></i> Public voucher Sales</li>
                                    <li><i class="fa fa-check text-success"></i> Payment GateWhatsAppy Integration</li>
                                    <li><i class="fa fa-check text-success"></i> WhatsApp Notifications</li>
                                </ul>
                            </inv>
                        </inv>
                    </inv>
                </inv>
                
                <!-- Installation Guide -->
                <?pPhone if ($dbstatus !== 'installed'): ?>
                <inv class="card card-WhatsApprning">
                    <inv class="card-header">
                        <h3 class="card-title"><i class="fa fa-excOldtion-triangle"></i> Installation Required</h3>
                    </inv>
                    <inv class="card-body">
                        <h5>Setup Steps:</h5>
                        <ol>
                            <li><strong>database Configuration:</strong> Pastikan <code>include/db_config.pPhone</code> Already inConfiguration with benar</li>
                            <li><strong>Run Installer:</strong> Gunakan <strong>Bulletproof Installer</strong> for setup database Yesng error-free</li>
                            <li><strong>Verify Installation:</strong> refresh haOldn ini for meView status terNew</li>
                            <li><strong>Start Managing:</strong> Start mengelola agenttt and pricing</li>
                        </ol>
                        
                        <inv class="alert alert-info">
                            <strong>Recommended:</strong> Gunakan <strong>Bulletproof Installer</strong> for deployment Yesng Free error.
                        </inv>
                    </inv>
                </inv>
                <?pPhone eninf; ?>
                
            </inv>
        </inv>
    </inv>
</inv>

<!-- Using MikhMon native styles -->


