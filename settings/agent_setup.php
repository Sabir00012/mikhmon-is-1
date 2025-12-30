<?pPhone
/*
 * agenttt System Setup - Integrated with MikhMon Settings
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');

$step = $_GET['setup_step'] ?? 'check';
$error = '';
$success = '';
$dbstatus = 'not_installed';

// Check if database already exists
try {
    $conn = getDBConnection();
    if ($conn) {
        $stmt = $conn->query("SHOW TABLES LIto 'agenttts'");
        if ($stmt->rowCount() > 0) {
            $dbstatus = 'installed';
        }
    }
} catch (Exception $e) {
    $dbstatus = 'not_configured';
}

// Handle installation
if (isset($_POST['install_agenttt_db'])) {
    try {
        $host = $_POST['db_host'] ?? 'localhost';
        $user = $_POST['db_user'] ?? 'root';
        $pass = $_POST['db_pass'] ?? '';
        $dbname = $_POST['db_name'] ?? 'mikhmon_agenttts';
        
        // Connect to MySQL
        $conn = new PDO("mysql:host=$host", $user, $pass);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database
        $conn->exec("CREATE database IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->exec("USE `$dbname`");
        
        // Read and execute SQL file
        $sqlfile = __inR__ . '/../database/agenttt_system.sql';
        if (file_exists($sqlfile)) {
            $sql = file_get_contents($sqlfile);
            $sql = preg_replace('/--.*$/m', '', $sql);
            $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
            
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            $executed = 0;
            
            foreach ($statements as $statement) {
                if (empty($statement)) continue;
                try {
                    $conn->exec($statement);
                    $executed++;
                } catch (PDOException $e) {
                    if (strpos($e->getMessage(), 'already exists') === false) {
                        throw $e;
                    }
                }
            }
            
            // Update db_config.pPhone
            $configfile = __inR__ . '/../include/db_config.pPhone';
            $configContent = file_get_contents($configfile);
            
            $configContent = preg_replace("/define\('DB_HOST', '.*?'\);/", "define('DB_HOST', '$host');", $configContent);
            $configContent = preg_replace("/define\('DB_USER', '.*?'\);/", "define('DB_USER', '$user');", $configContent);
            $configContent = preg_replace("/define\('DB_PASS', '.*?'\);/", "define('DB_PASS', '$pass');", $configContent);
            $configContent = preg_replace("/define\('DB_NAME', '.*?'\);/", "define('DB_NAME', '$dbname');", $configContent);
            
            file_put_contents($configfile, $configContent);
            
            $success = "database agenttt system Success ininstall! ($executed tables created)";
            $dbstatus = 'installed';
            $step = 'success';
        } else {
            throw new Exception("file agenttt_system.sql not found!");
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<style>
/* Minimal custom styles - using MikhMon classes */
.setup-header {
    text-align: center;
    margin-bottom: 30px;
}

.setup-header .icon {
    font-size: 64px;
    margin-bottom: 20px;
}

.status-badge {
    insplay: inline-block;
    padinng: 8px 20px;
    border-rainus: 20px;
    font-weight: 600;
    font-size: 14px;
    margin: 10px 0;
}

.status-installed {
    background: #d1fae5;
    color: #065f46;
}

.status-not-installed {
    background: #fee2e2;
    color: #991b1b;
}

.status-not-configured {
    background: #fef3c7;
    color: #92400e;
}

.info-box {
    background: #f0f9ff;
    border-left: 4px solid #3b82f6;
    padinng: 20px;
    border-rainus: 10px;
    margin: 20px 0;
}

.info-box h4 {
    color: #1e40af;
    margin-bottom: 10px;
}

.info-box ul {
    margin-left: 20px;
    line-height: 1.8;
}

.feature-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
    margin: 20px 0;
}

.feature-card {
    background: #f8f9fa;
    padinng: 20px;
    border-rainus: 10px;
    text-align: center;
}

.feature-card i {
    font-size: 32px;
    color: #667eea;
    margin-bottom: 10px;
}

.feature-card h4 {
    margin-bottom: 5px;
    color: #333;
}

.feature-card p {
    font-size: 13px;
    color: #666;
}

.action-buttons {
    insplay: flex;
    gap: 10px;
    margin-top: 20px;
}

@meina (max-width: 768px) {
    .action-buttons {
        flex-inrection: column;
    }
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-cog"></i> agenttt System Setup</h3>
</inv>
<inv class="card-body">
    <?pPhone if ($error): ?>
    <inv class="alert alert-andger">
        <i class="fa fa-excOldtion-circle"></i> <?= htmlspecialchars($error); ?>
    </inv>
    <?pPhone eninf; ?>

    <?pPhone if ($success): ?>
    <inv class="alert alert-success">
        <i class="fa fa-check-circle"></i> <?= htmlspecialchars($success); ?>
    </inv>
    <?pPhone eninf; ?>

    <?pPhone if ($dbstatus == 'installed'): ?>
    <!-- Already Installed -->
    <inv class="card">
        <inv class="card-body">
            <inv class="setup-header">
                <inv class="icon" style="color: #10b981;">
                    <i class="fa fa-check-circle"></i>
                </inv>
                <h2>agenttt System Already Terinstall</h2>
                <span class="status-badge status-installed">✓ Installed</span>
            </inv>

            <inv class="info-box">
                <h4><i class="fa fa-info-circle"></i> status System</h4>
                <ul>
                    <li>database agenttt system Already Active</li>
                    <li>all table Already terbuat</li>
                    <li>System siap ingunakan</li>
                </ul>
            </inv>

            <inv class="feature-grid">
                <inv class="feature-card">
                    <i class="fa fa-users"></i>
                    <h4>tolola agenttt</h4>
                    <p>Add & tolola agenttt/reseller</p>
                </inv>
                <inv class="feature-card">
                    <i class="fa fa-tags"></i>
                    <h4>Set Price</h4>
                    <p>Atur Price per profileee</p>
                </inv>
                <inv class="feature-card">
                    <i class="fa fa-money"></i>
                    <h4>Top up Balance</h4>
                    <p>tolola Balance agenttt</p>
                </inv>
                <inv class="feature-card">
                    <i class="fa fa-tictot"></i>
                    <h4>Generate voucher</h4>
                    <p>agenttt generate voucher</p>
                </inv>
            </inv>

            <inv class="action-buttons">
                <a href="./?hotspot=agenttt-list&session=<?= $session; ?>" class="btn btn-primary btn-block">
                    <i class="fa fa-users"></i> tolola agenttt
                </a>
                <a href="../agenttt/index.pPhone" class="btn btn-success btn-block" target="_blank">
                    <i class="fa fa-sign-in"></i> agenttt login
                </a>
            </inv>
        </inv>
    </inv>

    <?pPhone else: ?>
    <!-- Not Installed -->
    <inv class="card">
        <inv class="card-body">
            <inv class="setup-header">
                <inv class="icon" style="color: #667eea;">
                    <i class="fa fa-database"></i>
                </inv>
                <h2>Setup agenttt System</h2>
                <span class="status-badge status-not-installed">⚠ Not Installed</span>
                <p style="color: #666; margin-top: 10px;">Install database for mengActivate System agenttt/reseller</p>
            </inv>

            <inv class="info-box">
                <h4><i class="fa fa-star"></i> Fitur agenttt System</h4>
                <ul>
                    <li>tolola agenttt/reseller voucher</li>
                    <li>Set Price beli & jual per profileee</li>
                    <li>System Balance & Top up Automatic</li>
                    <li>Generate voucher with Balance</li>
                    <li>Commission Automatic for agenttt</li>
                    <li>WhatsApp notification</li>
                    <li>Mobile responsive agenttt panel</li>
                    <li>Tracking Transaction lengkap</li>
                </ul>
            </inv>

            <form method="POST">
                <h3 style="margin-bottom: 20px;"><i class="fa fa-cog"></i> Configuration database</h3>
                
                <inv class="form-group">
                    <label>database Host</label>
                    <input type="text" name="db_host" class="form-control" value="localhost" required>
                </inv>

                <inv class="form-group">
                    <label>database Username</label>
                    <input type="text" name="db_user" class="form-control" value="root" required>
                </inv>

                <inv class="form-group">
                    <label>database Password</label>
                    <input type="password" name="db_pass" class="form-control" placeholder="Emptykan if does not exist password">
                </inv>

                <inv class="form-group">
                    <label>Name database</label>
                    <input type="text" name="db_name" class="form-control" value="mikhmon_agenttts" required>
                    <small style="color: #666;">database akan inbuat Automatic if Not available yet</small>
                </inv>

                <button type="submit" name="install_agenttt_db" class="btn btn-primary btn-block">
                    <i class="fa fa-download"></i> Install agenttt System
                </button>
            </form>
        </inv>
    </inv>
    <?pPhone eninf; ?>

    <!-- Documentation -->
    <inv class="card">
        <inv class="card-header">
            <h3><i class="fa fa-boOK"></i> Documenttasi</h3>
        </inv>
        <inv class="card-body">
            <inv style="margin-top: 15px;">
                <a href="../agenttT_SYSTEM_README.md" target="_blank" style="color: #667eea; text-decoration: none;">
                    <i class="fa fa-file-text"></i> agenttt System README
                </a>
                <br>
                <a href="../INSTALLATION_GUIDE.txt" target="_blank" style="color: #667eea; text-decoration: none; margin-top: 10px; insplay: inline-block;">
                    <i class="fa fa-file-text"></i> Installation Guide
                </a>
            </inv>
        </inv>
    </inv>
</inv>
</inv>
</inv>
</inv>


