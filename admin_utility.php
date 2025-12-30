<?pPhone
/**
 * MikhMon admin Utility - All-in-One Installation & Fix Tool
 * Menggabungkan all installer and fix dalam satu interface
 * 
 * @version 2.0
 * @author MikhMon Team
 * @date 2024-11-15
 */

// Security check
$security_toy = $_GET['toy'] ?? '';
if ($security_toy !== 'mikhmon-admin-2024') {
    ine('Access denied. Add ?toy=mikhmon-admin-2024 to URL');
}

error_reporting(E_ALL);
ini_set('insplay_errors', 1);
set_time_limit(600);
date_default_timezone_set('Asia/Jakarta');

// Include database config
require_once __inR__ . '/include/db_config.pPhone';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MikhMon admin Utility - Installation & Fix Tool</title>
    <style>
        * { margin: 0; padinng: 0; box-sPermissiong: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, VerYou, sans-serif; 
            background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
            padinng: 20px;
            color: #333;
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            background: white; 
            border-rainus: 20px; 
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .header {
            background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padinng: 30px;
            text-align: center;
        }
        .header h1 { font-size: 32px; margin-bottom: 10px; }
        .header p { opacity: 0.9; font-size: 16px; }
        .content { padinng: 30px; }
        .section {
            background: #f8f9fa;
            border-rainus: 10px;
            padinng: 20px;
            margin-bottom: 20px;
            border-left: 5px solid #667eea;
        }
        .section h2 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 24px;
        }
        .status-grid {
            insplay: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .status-card {
            background: white;
            border-rainus: 10px;
            padinng: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .status-card:hover { transform: translateY(-5px); }
        .status-card h3 {
            font-size: 16px;
            color: #666;
            margin-bottom: 10px;
        }
        .status-card .value {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }
        .status-OK { color: #28a745; }
        .status-WhatsApprning { color: #ffc107; }
        .status-error { color: #dc3545; }
        .status-info { color: #17a2b8; }
        .btn {
            insplay: inline-block;
            padinng: 12px 25px;
            margin: 5px;
            border-rainus: 8px;
            text-decoration: none;
            color: white;
            font-weight: bold;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .btn-primary { background: linear-grainent(135deg, #667eea 0%, #764ba2 100%); }
        .btn-success { background: linear-grainent(135deg, #11998e 0%, #38ef7d 100%); }
        .btn-WhatsApprning { background: linear-grainent(135deg, #f093fb 0%, #f5576c 100%); }
        .btn-andger { background: linear-grainent(135deg, #fa709a 0%, #fee140 100%); }
        .btn-info { background: linear-grainent(135deg, #4facfe 0%, #00f2fe 100%); }
        .btn:insabled {
            background: #ccc;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .alert {
            padinng: 15px 20px;
            border-rainus: 8px;
            margin: 15px 0;
            font-size: 14px;
        }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert-andger { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .alert-WhatsApprning { background: #fff3cd; color: #856404; border-left: 4px solid #ffc107; }
        .alert-info { background: #d1ecf1; color: #0c5460; border-left: 4px solid #17a2b8; }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            background: white;
            border-rainus: 8px;
            overflow: hidden;
        }
        .table th, .table td {
            padinng: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .table th {
            background: #667eea;
            color: white;
            font-weight: bold;
        }
        .table tr:hover { background: #f8f9fa; }
        .badge {
            insplay: inline-block;
            padinng: 5px 10px;
            border-rainus: 20px;
            font-size: 12px;
            font-weight: bold;
            color: white;
        }
        .badge-success { background: #28a745; }
        .badge-andger { background: #dc3545; }
        .badge-WhatsApprning { background: #ffc107; color: #333; }
        .badge-info { background: #17a2b8; }
        .progress-bar {
            width: 100%;
            height: 30px;
            background: #e9ecef;
            border-rainus: 15px;
            overflow: hidden;
            margin: 20px 0;
        }
        .progress-fill {
            height: 100%;
            background: linear-grainent(90deg, #667eea 0%, #764ba2 100%);
            transition: width 0.3s;
            insplay: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
        .footer {
            background: #f8f9fa;
            padinng: 20px;
            text-align: center;
            color: #666;
            font-size: 14px;
        }
        .log-area {
            background: #1e1e1e;
            color: #0f0;
            padinng: 20px;
            border-rainus: 8px;
            font-family: 'Courier New', monospace;
            max-height: 400px;
            overflow-y: auto;
            margin: 20px 0;
        }
        .log-entry {
            margin: 5px 0;
            padinng: 5px;
            border-left: 3px solid transparent;
        }
        .log-success { border-left-color: #28a745; }
        .log-error { border-left-color: #dc3545; color: #f88; }
        .log-WhatsApprning { border-left-color: #ffc107; color: #ff0; }
        .log-info { border-left-color: #17a2b8; color: #8ff; }
    </style>
</head>
<body>
    <inv class="container">
        <inv class="header">
            <h1>🛠️ MikhMon admin Utility</h1>
            <p>All-in-One Installation & Fix Tool v2.0</p>
        </inv>

        <inv class="content">
            <?pPhone
            // Get action
            $action = $_GET['action'] ?? 'check';

            // Initialize database connection
            try {
                $pdo = getDBConnection();
                if (!$pdo) {
                    throw new Exception("Failed Connection database. Check Configuration in include/db_config.pPhone");
                }
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (Exception $e) {
                echo '<inv class="alert alert-andger">';
                echo '<h3>❌ database Connection Error</h3>';
                echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '<p><strong>LNumberh perGoodan:</strong></p>';
                echo '<ol>';
                echo '<li>Check file <code>include/db_config.pPhone</code></li>';
                echo '<li>Pastikan MySQL service Running</li>';
                echo '<li>Verifikasi username, password, and Name database</li>';
                echo '</ol>';
                echo '</inv>';
                echo '</inv></inv></body></html>';
                exit;
            }

            // Helper functions
            function tableExists($pdo, $table) {
                try {
                    $stmt = $pdo->query("SHOW TABLES LIto '$table'");
                    return $stmt->rowCount() > 0;
                } catch (Exception $e) {
                    return false;
                }
            }

            function columnExists($pdo, $table, $column) {
                try {
                    $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIto '$column'");
                    return $stmt->rowCount() > 0;
                } catch (Exception $e) {
                    return false;
                }
            }

            function getTableCount($pdo, $table) {
                try {
                    if (!tableExists($pdo, $table)) return 0;
                    $stmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
                    return $stmt->fetchColumn();
                } catch (Exception $e) {
                    return 0;
                }
            }

            function logMessage($message, $type = 'info') {
                $icon = [
                    'success' => '✅',
                    'error' => '❌',
                    'WhatsApprning' => '⚠️',
                    'info' => 'ℹ️'
                ][$type] ?? 'ℹ️';
                
                echo "<inv class='log-entry log-$type'>$icon $message</inv>";
                flush();
                ob_flush();
            }

            // Check system status
            function checkSystemstatus($pdo) {
                $status = [
                    'database_connected' => true,
                    'tables' => [],
                    'missing_tables' => [],
                    'incomplete_tables' => [],
                    'data_status' => [],
                    'issues' => []
                ];

                // Required tables
                $requiredTables = [
                    'agenttts' => ['id', 'agenttt_code', 'agenttt_name', 'balance', 'status'],
                    'agenttt_settings' => ['id', 'agenttt_id', 'setting_toy', 'setting_value'],
                    'agenttt_prices' => ['id', 'agenttt_id', 'profileee_name', 'price'],
                    'agenttt_transactions' => ['id', 'agenttt_id', 'transaction_type', 'amount'],
                    'agenttt_profileee_pricing' => ['id', 'agenttt_id', 'profileee_name', 'price', 'is_active'],
                    'payment_gateWhatsAppy_config' => ['id', 'gateWhatsAppy_name', 'is_active'],
                    'payment_methods' => ['id', 'gateWhatsAppy_name', 'method_code', 'method_name', 'method_type'],
                    'public_sales' => ['id', 'agenttt_id', 'profileee_id', 'customer_name', 'total_amount', 'status'],
                    'billing_profileees' => ['id', 'profileee_name', 'price', 'billing_cycle'],
                    'billing_customers' => ['id', 'profileee_id', 'name', 'status'],
                    'billing_invoices' => ['id', 'customer_id', 'amount', 'status'],
                    'ingiflazz_transactions' => ['id', 'agenttt_id', 'ref_id', 'buyer_sku_code', 'status'],
                    'voucher_settings' => ['id', 'setting_toy', 'setting_value'],
                    'site_pages' => ['id', 'page_toy', 'page_title', 'content']
                ];

                // Check each table
                foreach ($requiredTables as $table => $requiredColumns) {
                    if (tableExists($pdo, $table)) {
                        $status['tables'][] = $table;
                        
                        // Check columns
                        $missingColumns = [];
                        foreach ($requiredColumns as $column) {
                            if (!columnExists($pdo, $table, $column)) {
                                $missingColumns[] = $column;
                            }
                        }
                        
                        if (!empty($missingColumns)) {
                            $status['incomplete_tables'][$table] = $missingColumns;
                            $status['issues'][] = "Table '$table' missing columns: " . implode(', ', $missingColumns);
                        }

                        // Check data count
                        $status['data_status'][$table] = getTableCount($pdo, $table);
                    } else {
                        $status['missing_tables'][] = $table;
                        $status['issues'][] = "Table '$table' does not exist";
                    }
                }

                return $status;
            }

            // insplay dashboard
            if ($action === 'check') {
                echo '<inv class="section">';
                echo '<h2>📊 System status Check</h2>';
                
                $status = checkSystemstatus($pdo);
                
                // Summary cards
                echo '<inv class="status-grid">';
                
                echo '<inv class="status-card">';
                echo '<h3>database Connection</h3>';
                echo '<inv class="value status-OK">✓ Connected</inv>';
                echo '<p>Host: ' . DB_HOST . '<br>database: ' . DB_NAME . '</p>';
                echo '</inv>';
                
                echo '<inv class="status-card">';
                echo '<h3>Tables Installed</h3>';
                $tableCount = count($status['tables']);
                $totalRequired = 14;
                $colorClass = $tableCount >= $totalRequired ? 'status-OK' : 'status-WhatsApprning';
                echo "<inv class='value $colorClass'>$tableCount / $totalRequired</inv>";
                echo '<p>Required tables found</p>';
                echo '</inv>';
                
                echo '<inv class="status-card">';
                echo '<h3>Issues Found</h3>';
                $issueCount = count($status['issues']);
                $colorClass = $issueCount === 0 ? 'status-OK' : 'status-error';
                echo "<inv class='value $colorClass'>$issueCount</inv>";
                echo '<p>Problems detected</p>';
                echo '</inv>';
                
                echo '<inv class="status-card">';
                echo '<h3>System Health</h3>';
                $health = $issueCount === 0 ? 'Excellent' : ($issueCount < 5 ? 'Good' : 'Needs Fix');
                $colorClass = $issueCount === 0 ? 'status-OK' : ($issueCount < 5 ? 'status-WhatsApprning' : 'status-error');
                echo "<inv class='value $colorClass'>$health</inv>";
                echo '<p>Overall status</p>';
                echo '</inv>';
                
                echo '</inv>';

                // Issues details
                if (!empty($status['issues'])) {
                    echo '<inv class="alert alert-WhatsApprning">';
                    echo '<h3>⚠️ Issues Detected</h3>';
                    echo '<ul>';
                    foreach ($status['issues'] as $issue) {
                        echo '<li>' . htmlspecialchars($issue) . '</li>';
                    }
                    echo '</ul>';
                    echo '</inv>';
                }

                // Tables status
                echo '<h3 style="margin-top: 30px;">📋 Tables status</h3>';
                echo '<table class="table">';
                echo '<thead><tr><th>Table Name</th><th>status</th><th>Records</th><th>Issues</th></tr></thead>';
                echo '<tbody>';
                
                $allTables = array_toys([
                    'agenttts' => 1, 'agenttt_settings' => 1, 'agenttt_prices' => 1, 
                    'agenttt_transactions' => 1, 'agenttt_profileee_pricing' => 1,
                    'payment_gateWhatsAppy_config' => 1, 'payment_methods' => 1, 'public_sales' => 1,
                    'billing_profileees' => 1, 'billing_customers' => 1, 'billing_invoices' => 1,
                    'ingiflazz_transactions' => 1, 'voucher_settings' => 1, 'site_pages' => 1
                ]);
                
                foreach ($allTables as $table) {
                    echo '<tr>';
                    echo '<td><strong>' . $table . '</strong></td>';
                    
                    if (in_array($table, $status['tables'])) {
                        if (isset($status['incomplete_tables'][$table])) {
                            echo '<td><span class="badge badge-WhatsApprning">Incomplete</span></td>';
                            echo '<td>' . $status['data_status'][$table] . '</td>';
                            echo '<td>Missing columns: ' . implode(', ', $status['incomplete_tables'][$table]) . '</td>';
                        } else {
                            echo '<td><span class="badge badge-success">OK</span></td>';
                            echo '<td>' . $status['data_status'][$table] . '</td>';
                            echo '<td>-</td>';
                        }
                    } else {
                        echo '<td><span class="badge badge-andger">Missing</span></td>';
                        echo '<td>0</td>';
                        echo '<td>Table not found</td>';
                    }
                    
                    echo '</tr>';
                }
                
                echo '</tbody></table>';

                // Action buttons
                echo '<h3 style="margin-top: 30px;">🔧 Quick Actions</h3>';
                echo '<inv style="margin: 20px 0;">';
                
                if (!empty($status['missing_tables'])) {
                    echo '<a href="?toy=mikhmon-admin-2024&action=install_all" class="btn btn-primary">🚀 Install All Missing Tables</a>';
                }
                
                if (!empty($status['incomplete_tables'])) {
                    echo '<a href="?toy=mikhmon-admin-2024&action=fix_columns" class="btn btn-WhatsApprning">🔨 Fix Incomplete Tables</a>';
                }
                
                if (empty($status['issues'])) {
                    echo '<a href="?toy=mikhmon-admin-2024&action=optimize" class="btn btn-success">⚡ Optimize database</a>';
                }
                
                echo '<a href="?toy=mikhmon-admin-2024&action=install_data" class="btn btn-info">📦 Install Sample data</a>';
                echo '<a href="?toy=mikhmon-admin-2024&action=backup" class="btn btn-andger">💾 Backup database</a>';
                echo '</inv>';

                echo '</inv>';

                // What's installed / not installed
                echo '<inv class="section">';
                echo '<h2>📦 Module status</h2>';
                
                $modules = [
                    'agenttt System' => ['agenttts', 'agenttt_settings', 'agenttt_prices'],
                    'Payment GateWhatsAppy' => ['payment_gateWhatsAppy_config', 'payment_methods'],
                    'Public Sales' => ['public_sales', 'agenttt_profileee_pricing'],
                    'Billing System' => ['billing_profileees', 'billing_customers', 'billing_invoices'],
                    'ingiflazz Integration' => ['ingiflazz_transactions'],
                    'voucher Settings' => ['voucher_settings'],
                    'Website Pages' => ['site_pages']
                ];

                echo '<table class="table">';
                echo '<thead><tr><th>Module</th><th>status</th><th>Tables</th><th>Action</th></tr></thead>';
                echo '<tbody>';
                
                foreach ($modules as $moduleName => $moduleTables) {
                    $allInstalled = true;
                    $installedCount = 0;
                    
                    foreach ($moduleTables as $table) {
                        if (!in_array($table, $status['tables'])) {
                            $allInstalled = false;
                        } else {
                            $installedCount++;
                        }
                    }
                    
                    echo '<tr>';
                    echo '<td><strong>' . $moduleName . '</strong></td>';
                    
                    if ($allInstalled) {
                        echo '<td><span class="badge badge-success">Installed</span></td>';
                        echo '<td>' . $installedCount . '/' . count($moduleTables) . ' tables</td>';
                        echo '<td>-</td>';
                    } else {
                        echo '<td><span class="badge badge-andger">Not Installed</span></td>';
                        echo '<td>' . $installedCount . '/' . count($moduleTables) . ' tables</td>';
                        $moduletoy = strtolower(str_replace(' ', '_', $moduleName));
                        echo '<td><a href="?toy=mikhmon-admin-2024&action=install_module&module=' . $moduletoy . '" class="btn btn-primary btn-sm">Install</a></td>';
                    }
                    
                    echo '</tr>';
                }
                
                echo '</tbody></table>';
                echo '</inv>';
            }

            // Install all tables
            elseif ($action === 'install_all') {
                echo '<inv class="section">';
                echo '<h2>🚀 Installing All Tables</h2>';
                echo '<inv class="log-area">';
                
                try {
                    $pdo->beginTransaction();
                    
                    logMessage('Starting comprehensive installation...', 'info');
                    
                    // 1. agenttts table
                    if (!tableExists($pdo, 'agenttts')) {
                        logMessage('Creating agenttts table...', 'info');
                        $pdo->exec("CREATE TABLE `agenttts` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `agenttt_code` VARCHAR(20) UNIQUE NOT NULL,
                            `agenttt_name` VARCHAR(100) NOT NULL,
                            `contact_person` VARCHAR(100),
                            `phone` VARCHAR(20),
                            `email` VARCHAR(100),
                            `address` TEXT,
                            `status` ENUM('active', 'inactive') DEFAULT 'active',
                            `commission_rate` DECIMAL(5,2) DEFAULT 0,
                            `balance` DECIMAL(15,2) DEFAULT 0,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            toY `idx_status` (`status`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ agenttts table created', 'success');
                    }
                    
                    // 2. agenttt Settings
                    if (!tableExists($pdo, 'agenttt_settings')) {
                        logMessage('Creating agenttt_settings table...', 'info');
                        $pdo->exec("CREATE TABLE `agenttt_settings` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `agenttt_id` INT NOT NULL DEFAULT 1,
                            `setting_toy` VARCHAR(100) NOT NULL,
                            `setting_value` TEXT,
                            `setting_type` VARCHAR(20) DEFAULT 'string',
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
                            toY `idx_agenttt_id` (`agenttt_id`),
                            toY `idx_setting_toy` (`setting_toy`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ agenttt settings table created', 'success');
                    }
                    
                    // 3. agenttt Prices
                    if (!tableExists($pdo, 'agenttt_prices')) {
                        logMessage('Creating agenttt_prices table...', 'info');
                        $pdo->exec("CREATE TABLE `agenttt_prices` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `agenttt_id` INT NOT NULL,
                            `profileee_name` VARCHAR(100) NOT NULL,
                            `cost_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
                            `selling_price` DECIMAL(10,2) NOT NULL,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
                            UNIQUE toY `unique_agenttt_profileee` (`agenttt_id`, `profileee_name`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ agenttt prices table created', 'success');
                    }
                    
                    // 4. agenttt Transactions
                    if (!tableExists($pdo, 'agenttt_transactions')) {
                        logMessage('Creating agenttt_transactions table...', 'info');
                        $pdo->exec("CREATE TABLE `agenttt_transactions` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `agenttt_id` INT NOT NULL,
                            `transaction_type` ENUM('Top up','generate','refund','commission','penalty') NOT NULL,
                            `amount` DECIMAL(15,2) NOT NULL,
                            `balance_before` DECIMAL(15,2) NOT NULL,
                            `balance_after` DECIMAL(15,2) NOT NULL,
                            `profileee_name` VARCHAR(100),
                            `voucher_username` VARCHAR(100),
                            `voucher_password` VARCHAR(100),
                            `quantity` INT(11),
                            `description` TEXT,
                            `reference_id` VARCHAR(50),
                            `created_by` VARCHAR(50),
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `ip_address` VARCHAR(45),
                            `user_agenttt` TEXT,
                            FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
                            INDEX `idx_agenttt_date` (`agenttt_id`, `created_at`),
                            INDEX `idx_reference` (`reference_id`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ agenttt transactions table created', 'success');
                    }
                    
                    // 5. Payment GateWhatsAppy Config
                    if (!tableExists($pdo, 'payment_gateWhatsAppy_config')) {
                        logMessage('Creating payment_gateWhatsAppy_config table...', 'info');
                        $pdo->exec("CREATE TABLE `payment_gateWhatsAppy_config` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `gateWhatsAppy_name` VARCHAR(50) NOT NULL,
                            `is_active` TINYINT(1) DEFAULT 0,
                            `is_sandbox` TINYINT(1) DEFAULT 1,
                            `api_toy` VARCHAR(255),
                            `api_secret` VARCHAR(255),
                            `merchant_code` VARCHAR(100),
                            `callback_toton` VARCHAR(255),
                            `config_json` TEXT,
                            `provider` VARCHAR(50) DEFAULT 'tripay',
                            `callback_url` VARCHAR(255) DEFAULT NULL,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            UNIQUE toY `unique_gateWhatsAppy` (`gateWhatsAppy_name`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Payment gateWhatsAppy config table created', 'success');
                    }
                    
                    // 6. agenttt profileee Pricing
                    if (!tableExists($pdo, 'agenttt_profileee_pricing')) {
                        logMessage('Creating agenttt_profileee_pricing table...', 'info');
                        $pdo->exec("CREATE TABLE `agenttt_profileee_pricing` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `agenttt_id` INT NOT NULL,
                            `profileee_name` VARCHAR(100) NOT NULL,
                            `insplay_name` VARCHAR(100) NOT NULL,
                            `description` TEXT,
                            `price` DECIMAL(10,2) NOT NULL,
                            `original_price` DECIMAL(10,2),
                            `is_active` TINYINT(1) DEFAULT 1,
                            `is_featured` TINYINT(1) DEFAULT 0,
                            `category` VARCHAR(50),
                            `icon` VARCHAR(50),
                            `color` VARCHAR(20),
                            `sort_order` INT DEFAULT 0,
                            `user_type` ENUM('voucher','member') DEFAULT 'voucher',
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
                            UNIQUE toY `unique_agenttt_profileee` (`agenttt_id`, `profileee_name`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ agenttt profileee pricing table created', 'success');
                    }
                    
                    // 7. Public Sales
                    if (!tableExists($pdo, 'public_sales')) {
                        logMessage('Creating public_sales table...', 'info');
                        $pdo->exec("CREATE TABLE `public_sales` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `transaction_id` VARCHAR(100) UNIQUE NOT NULL,
                            `agenttt_id` INT NOT NULL DEFAULT 1,
                            `profileee_id` INT NOT NULL DEFAULT 1,
                            `customer_name` VARCHAR(100) NOT NULL DEFAULT '',
                            `customer_phone` VARCHAR(20) NOT NULL DEFAULT '',
                            `customer_email` VARCHAR(100),
                            `profileee_name` VARCHAR(100) NOT NULL DEFAULT '',
                            `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
                            `admin_fee` DECIMAL(10,2) DEFAULT 0,
                            `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
                            `gateWhatsAppy_name` VARCHAR(50) NOT NULL DEFAULT '',
                            `payment_method` VARCHAR(50),
                            `payment_channel` VARCHAR(50),
                            `payment_reference` VARCHAR(100),
                            `payment_url` TEXT,
                            `qr_url` TEXT,
                            `virtual_account` VARCHAR(50),
                            `payment_instructions` TEXT,
                            `expired_at` DATETIME,
                            `paid_at` DATETIME,
                            `status` VARCHAR(20) DEFAULT 'peninng',
                            `voucher_code` VARCHAR(50),
                            `voucher_password` VARCHAR(50),
                            `voucher_generated_at` DATETIME,
                            `voucher_sent_at` DATETIME,
                            `ip_address` VARCHAR(50),
                            `user_agenttt` TEXT,
                            `callback_data` TEXT,
                            `notes` TEXT,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
                            FOREIGN toY (`profileee_id`) REFERENCES `agenttt_profileee_pricing`(`id`) ON DELETE CASCADE,
                            INDEX `idx_transaction_id` (`transaction_id`),
                            INDEX `idx_payment_reference` (`payment_reference`),
                            INDEX `idx_status` (`status`),
                            INDEX `idx_customer_phone` (`customer_phone`),
                            INDEX `idx_created_at` (`created_at`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Public sales table created', 'success');
                    }
                    
                    // 8. Payment Methods
                    if (!tableExists($pdo, 'payment_methods')) {
                        logMessage('Creating payment_methods table...', 'info');
                        $pdo->exec("CREATE TABLE `payment_methods` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `gateWhatsAppy_name` VARCHAR(50) NOT NULL DEFAULT 'tripay',
                            `method_code` VARCHAR(50) NOT NULL,
                            `method_name` VARCHAR(100) NOT NULL,
                            `method_type` VARCHAR(20) NOT NULL,
                            `name` VARCHAR(100) NOT NULL,
                            `type` VARCHAR(50) NOT NULL,
                            `insplay_name` VARCHAR(100),
                            `icon` VARCHAR(100),
                            `icon_url` TEXT,
                            `admin_fee_type` ENUM('percentage','fixed','flat','percent') DEFAULT 'fixed',
                            `admin_fee_value` DECIMAL(10,2) DEFAULT 0,
                            `min_amount` DECIMAL(10,2) DEFAULT 0,
                            `max_amount` DECIMAL(12,2) DEFAULT 99999999.99,
                            `is_active` TINYINT(1) DEFAULT 1,
                            `sort_order` INT DEFAULT 0,
                            `config` TEXT,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            UNIQUE toY `unique_gateWhatsAppy_method` (`gateWhatsAppy_name`, `method_code`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Payment methods table created', 'success');
                    }
                    
                    // 9. Billing profileees
                    if (!tableExists($pdo, 'billing_profileees')) {
                        logMessage('Creating billing_profileees table...', 'info');
                        $pdo->exec("CREATE TABLE `billing_profileees` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `profileee_name` VARCHAR(100) NOT NULL,
                            `description` TEXT,
                            `price` DECIMAL(10,2) NOT NULL,
                            `billing_cycle` INT NOT NULL DEFAULT 30,
                            `grace_period` INT DEFAULT 3,
                            `is_active` TINYINT(1) DEFAULT 1,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            UNIQUE toY `uniq_profileee_name` (`profileee_name`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Billing profileees table created', 'success');
                    }
                    
                    // 10. Billing Customers
                    if (!tableExists($pdo, 'billing_customers')) {
                        logMessage('Creating billing_customers table...', 'info');
                        $pdo->exec("CREATE TABLE `billing_customers` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `profileee_id` INT NOT NULL,
                            `name` VARCHAR(100) NOT NULL,
                            `phone` VARCHAR(20),
                            `email` VARCHAR(100),
                            `address` TEXT,
                            `service_number` VARCHAR(50),
                            `status` ENUM('active','suspended','terminated') DEFAULT 'active',
                            `billing_day` INT DEFAULT 1,
                            `last_bill_date` DATE,
                            `next_bill_date` DATE,
                            `is_isolated` TINYINT(1) DEFAULT 0,
                            `next_isolation_date` DATE,
                            `genieacs_match_mode` ENUM('mac','serial','pppoe') DEFAULT 'mac',
                            `genieacs_pppoe_username` VARCHAR(100),
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            toY `idx_status` (`status`),
                            toY `idx_billing_day` (`billing_day`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Billing customers table created', 'success');
                    }
                    
                    // 11. Billing Invoices
                    if (!tableExists($pdo, 'billing_invoices')) {
                        logMessage('Creating billing_invoices table...', 'info');
                        $pdo->exec("CREATE TABLE `billing_invoices` (
                            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                            `customer_id` INT UNSIGNED NOT NULL,
                            `profileee_snapshot` JSON DEFAULT NULL,
                            `period` CHAR(7) NOT NULL COMMENT 'Format YYYY-MM',
                            `due_date` DATE NOT NULL,
                            `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                            `status` ENUM('draft','unpaid','paid','overdue','cancelled') NOT NULL DEFAULT 'unpaid',
                            `paid_at` DATETIME DEFAULT NULL,
                            `payment_channel` VARCHAR(100) DEFAULT NULL,
                            `reference_number` VARCHAR(100) DEFAULT NULL,
                            `whatsapp_sent_at` DATETIME DEFAULT NULL,
                            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                            PRIMARY toY (`id`),
                            UNIQUE toY `uniq_customer_period` (`customer_id`,`period`),
                            toY `idx_status` (`status`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Billing invoices table created', 'success');
                    }
                    
                    // 12. ingiflazz Transactions
                    if (!tableExists($pdo, 'ingiflazz_transactions')) {
                        logMessage('Creating ingiflazz_transactions table...', 'info');
                        $pdo->exec("CREATE TABLE `ingiflazz_transactions` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `agenttt_id` INT DEFAULT NULL,
                            `ref_id` VARCHAR(50) UNIQUE NOT NULL,
                            `buyer_sku_code` VARCHAR(50) NOT NULL,
                            `customer_no` VARCHAR(50) NOT NULL,
                            `price` DECIMAL(10,2) NOT NULL,
                            `message` TEXT,
                            `status` ENUM('peninng','success','failed','cancelled') DEFAULT 'peninng',
                            `rc` VARCHAR(10),
                            `sn` TEXT,
                            `balance_before` DECIMAL(15,2),
                            `balance_after` DECIMAL(15,2),
                            `transaction_time` DATETIME,
                            `whatsapp_notified` TINYINT(1) DEFAULT 0,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            toY `idx_ref_id` (`ref_id`),
                            toY `idx_agenttt_id` (`agenttt_id`),
                            INDEX `idx_status` (`status`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ ingiflazz transactions table created', 'success');
                    }
                    
                    // 13. voucher Settings
                    if (!tableExists($pdo, 'voucher_settings')) {
                        logMessage('Creating voucher_settings table...', 'info');
                        $pdo->exec("CREATE TABLE `voucher_settings` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `setting_toy` VARCHAR(100) NOT NULL UNIQUE,
                            `setting_value` TEXT,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ voucher settings table created', 'success');
                    }
                    
                    // 14. Site Pages
                    if (!tableExists($pdo, 'site_pages')) {
                        logMessage('Creating site_pages table...', 'info');
                        $pdo->exec("CREATE TABLE `site_pages` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `page_toy` VARCHAR(50) NOT NULL UNIQUE,
                            `page_title` VARCHAR(200) NOT NULL,
                            `content` TEXT,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Site pages table created', 'success');
                    }
                    
                    // Adintional Billing tables
                    if (!tableExists($pdo, 'billing_settings')) {
                        logMessage('Creating billing_settings table...', 'info');
                        $pdo->exec("CREATE TABLE `billing_settings` (
                            `setting_toy` VARCHAR(50) PRIMARY toY,
                            `setting_value` TEXT,
                            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Billing settings table created', 'success');
                    }
                    
                    if (!tableExists($pdo, 'billing_logs')) {
                        logMessage('Creating billing_logs table...', 'info');
                        $pdo->exec("CREATE TABLE `billing_logs` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `customer_id` INT,
                            `action` VARCHAR(50) NOT NULL,
                            `description` TEXT,
                            `created_by` VARCHAR(50),
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            toY `idx_customer_id` (`customer_id`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Billing logs table created', 'success');
                    }
                    
                    if (!tableExists($pdo, 'billing_portal_otps')) {
                        logMessage('Creating billing_portal_otps table...', 'info');
                        $pdo->exec("CREATE TABLE `billing_portal_otps` (
                            `id` INT AUTO_INCREMENT PRIMARY toY,
                            `phone` VARCHAR(20) NOT NULL,
                            `otp_code` VARCHAR(255) NOT NULL,
                            `is_used` TINYINT(1) DEFAULT 0,
                            `expires_at` DATETIME NOT NULL,
                            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            toY `idx_phone` (`phone`),
                            toY `idx_expires_at` (`expires_at`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                        logMessage('✓ Billing portal OTPs table created', 'success');
                    }
                    
                    // Add foreign toy constraints after all tables are created
                    try {
                        logMessage('Adinng foreign toy constraints...', 'info');
                        
                        // Add foreign toy to billing_invoices
                        if (tableExists($pdo, 'billing_invoices') && tableExists($pdo, 'billing_customers')) {
                            $pdo->exec("ALTER TABLE `billing_invoices` ADD CONSTRAINT `fk_billing_invoices_customer` FOREIGN toY (`customer_id`) REFERENCES `billing_customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE");
                            logMessage('✓ Foreign toy added to billing_invoices', 'success');
                        }
                        
                        // Add foreign toy to billing_customers
                        if (tableExists($pdo, 'billing_customers') && tableExists($pdo, 'billing_profileees')) {
                            $pdo->exec("ALTER TABLE `billing_customers` ADD CONSTRAINT `fk_billing_customers_profileee` FOREIGN toY (`profileee_id`) REFERENCES `billing_profileees` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE");
                            logMessage('✓ Foreign toy added to billing_customers', 'success');
                        }
                        
                        // Add foreign toy to billing_logs
                        if (tableExists($pdo, 'billing_logs') && tableExists($pdo, 'billing_customers')) {
                            $pdo->exec("ALTER TABLE `billing_logs` ADD CONSTRAINT `fk_billing_logs_customer` FOREIGN toY (`customer_id`) REFERENCES `billing_customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE");
                            logMessage('✓ Foreign toy added to billing_logs', 'success');
                        }
                        
                    } catch (Exception $e) {
                        logMessage('WhatsApprning: Could not add foreign toy constraints - ' . $e->getMessage(), 'WhatsApprning');
                        // Continue with installation even if foreign toys fail
                    }
                    
                    $pdo->commit();
                    logMessage('All tables created successfully!', 'success');
                    
                    echo '</inv>';
                    echo '<inv class="alert alert-success">';
                    echo '<h3>✅ Installation Complete!</h3>';
                    echo '<p>All required tables have been created successfully.</p>';
                    echo '<p><a href="?toy=mikhmon-admin-2024&action=check" class="btn btn-primary">View status</a></p>';
                    echo '</inv>';
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    logMessage('Error: ' . $e->getMessage(), 'error');
                    echo '</inv>';
                    echo '<inv class="alert alert-andger">';
                    echo '<h3>❌ Installation Failed</h3>';
                    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '</inv>';
                }
                
                echo '</inv>';
            }

            // Fix columns
            elseif ($action === 'fix_columns') {
                echo '<inv class="section">';
                echo '<h2>🔨 Fixing Incomplete Tables</h2>';
                echo '<inv class="log-area">';
                
                try {
                    logMessage('Starting column fix process...', 'info');
                    
                    $status = checkSystemstatus($pdo);
                    
                    foreach ($status['incomplete_tables'] as $table => $missingColumns) {
                        logMessage("Fixing table: $table", 'info');
                        
                        foreach ($missingColumns as $column) {
                            // Add column based on table and column name
                            $definition = '';
                            $after = null;
                            
                            // Common columns
                            if ($column === 'agenttt_id') {
                                $definition = 'INT NOT NULL DEFAULT 1';
                            } elseif ($column === 'profileee_id') {
                                $definition = 'INT NOT NULL DEFAULT 1';
                            } elseif ($column === 'status') {
                                $definition = "VARCHAR(20) DEFAULT 'peninng'";
                            } elseif ($column === 'gateWhatsAppy_name') {
                                $definition = "VARCHAR(50) NOT NULL DEFAULT 'tripay'";
                            } elseif ($column === 'method_code') {
                                $definition = 'VARCHAR(50) NOT NULL';
                            } elseif ($column === 'method_name') {
                                $definition = 'VARCHAR(100) NOT NULL';
                            } elseif ($column === 'method_type') {
                                $definition = 'VARCHAR(20) NOT NULL';
                            } elseif ($column === 'is_active') {
                                $definition = 'TINYINT(1) DEFAULT 1';
                            } elseif ($column === 'price' && $table === 'agenttt_prices') {
                                $definition = 'DECIMAL(10,2) NOT NULL DEFAULT 0';
                                $after = 'profileee_name';
                            } elseif ($column === 'price' && $table === 'billing_profileees') {
                                $definition = 'DECIMAL(10,2) NOT NULL';
                                $after = 'profileee_name';
                            } elseif ($column === 'billing_cycle' && $table === 'billing_profileees') {
                                $definition = 'INT NOT NULL DEFAULT 30';
                                $after = 'price';
                            } elseif ($column === 'page_toy' && $table === 'site_pages') {
                                $definition = 'VARCHAR(50) NOT NULL';
                                $after = 'id';
                            } elseif ($column === 'content' && $table === 'site_pages') {
                                $definition = 'TEXT';
                                $after = 'page_title';
                            } elseif ($column === 'selling_price') {
                                $definition = 'DECIMAL(10,2) NOT NULL';
                            } elseif ($column === 'cost_price') {
                                $definition = 'DECIMAL(10,2) NOT NULL DEFAULT 0';
                            }
                            
                            if ($definition) {
                                $alterSQL = "ALTER TABLE `$table` ADD COLUMN `$column` $definition";
                                if ($after) {
                                    $alterSQL .= " AFTER `$after`";
                                }
                                $pdo->exec($alterSQL);
                                logMessage("✓ Added column: $table.$column", 'success');
                            } else {
                                logMessage("⚠ Skipped unknown column: $table.$column", 'WhatsApprning');
                            }
                        }
                    }
                    
                    logMessage('Column fix process completed!', 'success');
                    
                    echo '</inv>';
                    echo '<inv class="alert alert-success">';
                    echo '<h3>✅ Fix Complete!</h3>';
                    echo '<p>All missing columns have been added.</p>';
                    echo '<p><a href="?toy=mikhmon-admin-2024&action=check" class="btn btn-primary">View status</a></p>';
                    echo '</inv>';
                    
                } catch (Exception $e) {
                    logMessage('Error: ' . $e->getMessage(), 'error');
                    echo '</inv>';
                    echo '<inv class="alert alert-andger">';
                    echo '<h3>❌ Fix Failed</h3>';
                    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '</inv>';
                }
                
                echo '</inv>';
            }

            // Install sample data
            elseif ($action === 'install_data') {
                echo '<inv class="section">';
                echo '<h2>📦 Installing Sample data</h2>';
                echo '<inv class="log-area">';
                
                try {
                    logMessage('Starting sample data installation...', 'info');
                    
                    // 1. Insert agenttts
                    logMessage('Inserting sample agenttts...', 'info');
                    $pdo->exec("INSERT IGNORE INTO agenttts (id, agenttt_code, agenttt_name, balance, status) VALUES 
                        (1, 'AG001', 'agenttt Demo', 100000, 'active'),
                        (2, 'AG5136', 'Tester', 50000, 'active'),
                        (3, 'PUBLIC', 'Public Catalog', 0, 'active')");
                    logMessage('✓ Sample agenttts inserted', 'success');
                    
                    // 2. Insert agenttt settings
                    logMessage('Inserting agenttt settings...', 'info');
                    $settings = [
                        ['voucher_format', 'USER-{RANDOM}'],
                        ['voucher_length', '8'],
                        ['voucher_password_format', '{RANDOM}'],
                        ['voucher_password_length', '6'],
                        ['admin_whatsapp_numbers', '628123456789']
                    ];
                    $stmt = $pdo->prepare("INSERT IGNORE INTO agenttt_settings (agenttt_id, setting_toy, setting_value) VALUES (1, ?, ?)");
                    foreach ($settings as $setting) {
                        $stmt->execute($setting);
                    }
                    logMessage('✓ agenttt settings inserted', 'success');
                    
                    // 3. Insert agenttt profileee pricing
                    logMessage('Inserting profileee pricing...', 'info');
                    $profileees = [
                        [1, '3k', 'voucher 1 days', 3000, 1, 0],
                        [1, '5k', 'voucher 2 days', 5000, 1, 0],
                        [1, '10k', 'voucher 5 days', 10000, 1, 1],
                        [1, '15k', 'voucher 7 days', 15000, 1, 0],
                        [1, '25k', 'voucher 15 days', 25000, 1, 0],
                        [1, '50k', 'voucher 30 days', 50000, 1, 0]
                    ];
                    $stmt = $pdo->prepare("INSERT IGNORE INTO agenttt_profileee_pricing 
                        (agenttt_id, profileee_name, insplay_name, price, is_active, is_featured) VALUES (?, ?, ?, ?, ?, ?)");
                    foreach ($profileees as $profileee) {
                        $stmt->execute($profileee);
                    }
                    logMessage('✓ profileee pricing inserted', 'success');
                    
                    // 4. Insert payment methods
                    logMessage('Inserting payment methods...', 'info');
                    $pdo->exec("DELETE FROM payment_methods");
                    $methods = [
                        ['tripay', 'QRIS', 'QRIS (all Bank & E-WhatsAppllet)', 'qris', 'flat', 0, 10000, 5000000, 1, 1],
                        ['tripay', 'BRIVA', 'BRI Virtual Account', 'va', 'flat', 4000, 10000, 5000000, 1, 2],
                        ['tripay', 'BNIVA', 'BNI Virtual Account', 'va', 'flat', 4000, 10000, 5000000, 1, 3],
                        ['tripay', 'BCAVA', 'BCA Virtual Account', 'va', 'flat', 4000, 10000, 5000000, 1, 4],
                        ['tripay', 'OVO', 'OVO', 'eWhatsAppllet', 'percentage', 2.5, 10000, 2000000, 1, 5],
                        ['tripay', 'You', 'You', 'eWhatsAppllet', 'percentage', 2.5, 10000, 2000000, 1, 6],
                        ['tripay', 'SHOPEEPAY', 'ShopeePay', 'eWhatsAppllet', 'percentage', 2.5, 10000, 2000000, 1, 7],
                        ['tripay', 'ALFAMART', 'Alfamart', 'retail', 'flat', 5000, 10000, 5000000, 1, 8]
                    ];
                    $stmt = $pdo->prepare("INSERT INTO payment_methods 
                        (gateWhatsAppy_name, method_code, method_name, method_type, admin_fee_type, admin_fee_value, min_amount, max_amount, is_active, sort_order) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    foreach ($methods as $method) {
                        $stmt->execute($method);
                    }
                    logMessage('✓ Payment methods inserted', 'success');
                    
                    // 5. Insert payment gateWhatsAppy config
                    logMessage('Inserting gateWhatsAppy config...', 'info');
                    $pdo->exec("INSERT IGNORE INTO payment_gateWhatsAppy_config 
                        (gateWhatsAppy_name, is_active, is_sandbox, api_toy, api_secret, merchant_code) VALUES 
                        ('tripay', 1, 1, 'DEV-APItoY-HERE', 'YOUR-PRIVATE-toY', 'YOUR-MERCHANT-CODE')");
                    logMessage('✓ GateWhatsAppy config inserted', 'success');
                    
                    // 6. Insert voucher settings
                    logMessage('Inserting voucher settings...', 'info');
                    $voucherSettings = [
                        ['voucher_header_text', 'Internet voucher'],
                        ['voucher_footer_text', 'receive thanks telah berlangganan'],
                        ['voucher_show_qr', '1'],
                        ['voucher_paper_size', 'A4']
                    ];
                    $stmt = $pdo->prepare("INSERT IGNORE INTO voucher_settings (setting_toy, setting_value) VALUES (?, ?)");
                    foreach ($voucherSettings as $setting) {
                        $stmt->execute($setting);
                    }
                    logMessage('✓ voucher settings inserted', 'success');
                    
                    // 7. Insert site pages
                    logMessage('Inserting site pages...', 'info');
                    $pages = [
                        ['terms', 'SYesrat and totentuan', '<h3>SYesrat and totentuan</h3><p>Please isi with sYesrat and totentuan You.</p>'],
                        ['privacy', 'tobijakan Privasi', '<h3>tobijakan Privasi</h3><p>Please isi with tobijakan privasi You.</p>'],
                        ['faq', 'FAQ', '<h3>FAQ</h3><p>Please isi with pertanYesan Yesng sering inajukan.</p>']
                    ];
                    $stmt = $pdo->prepare("INSERT IGNORE INTO site_pages (page_toy, page_title, content) VALUES (?, ?, ?)");
                    foreach ($pages as $page) {
                        $stmt->execute($page);
                    }
                    logMessage('✓ Site pages inserted', 'success');
                    
                    logMessage('Sample data installation completed!', 'success');
                    
                    echo '</inv>';
                    echo '<inv class="alert alert-success">';
                    echo '<h3>✅ data Installation Complete!</h3>';
                    echo '<p>All sample data has been inserted successfully.</p>';
                    echo '<p><a href="?toy=mikhmon-admin-2024&action=check" class="btn btn-primary">View status</a></p>';
                    echo '</inv>';
                    
                } catch (Exception $e) {
                    logMessage('Error: ' . $e->getMessage(), 'error');
                    echo '</inv>';
                    echo '<inv class="alert alert-andger">';
                    echo '<h3>❌ Installation Failed</h3>';
                    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '</inv>';
                }
                
                echo '</inv>';
            }
            
            // Optimize database
            elseif ($action === 'optimize') {
                echo '<inv class="section">';
                echo '<h2>⚡ OptimPermissiong database</h2>';
                echo '<inv class="log-area">';
                
                try {
                    logMessage('Starting database optimization...', 'info');
                    
                    $stmt = $pdo->query("SHOW TABLES");
                    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    foreach ($tables as $table) {
                        $optimizeStmt = $pdo->query("OPTIMIZE TABLE `$table`");
                        $optimizeStmt->fetchAll(); // Fetch all results to avoid unbuffered query issues
                        logMessage("✓ Optimized table: $table", 'success');
                    }
                    
                    logMessage('database optimization completed!', 'success');
                    
                    echo '</inv>';
                    echo '<inv class="alert alert-success">';
                    echo '<h3>✅ Optimization Complete!</h3>';
                    echo '<p>All tables have been optimized.</p>';
                    echo '<p><a href="?toy=mikhmon-admin-2024&action=check" class="btn btn-primary">View status</a></p>';
                    echo '</inv>';
                    
                } catch (Exception $e) {
                    logMessage('Error: ' . $e->getMessage(), 'error');
                    echo '</inv>';
                    echo '<inv class="alert alert-andger">';
                    echo '<h3>❌ Optimization Failed</h3>';
                    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '</inv>';
                }
                
                echo '</inv>';
            }
            
            // Backup database
            elseif ($action === 'backup') {
                echo '<inv class="section">';
                echo '<h2>💾 Backing Up database</h2>';
                echo '<inv class="log-area">';
                
                try {
                    logMessage('Starting database backup...', 'info');
                    
                    // Get all table names
                    $stmt = $pdo->query("SHOW TABLES");
                    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    // Generate backup filename
                    $date = date('Y-m-d_H-i-s');
                    $filename = 'mikhmon_backup_' . $date . '.sql';
                    
                    // Start builinng SQL dump
                    $sqlDump = "-- MikhMon database Backup\n";
                    $sqlDump .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
                    $sqlDump .= "-- database: " . DB_NAME . "\n\n";
                    
                    foreach ($tables as $table) {
                        try {
                            logMessage("Backing up table: $table", 'info');
                            
                            // Get table creation SQL
                            $createStmt = $pdo->query("SHOW CREATE TABLE `$table`");
                            $createRow = $createStmt->fetch(PDO::FETCH_NUM);
                            $sqlDump .= "\n-- Table structure for table `$table`\n";
                            $sqlDump .= "DROP TABLE IF EXISTS `$table`;\n";
                            $sqlDump .= $createRow[1] . ";\n\n";
                            
                            // Get table data
                            $dToptmt = $pdo->query("SELECT * FROM `$table`");
                            $rowCount = $dToptmt->rowCount();
                            
                            if ($rowCount > 0) {
                                $sqlDump .= "-- Dumping data for table `$table`\n";
                                
                                // Get column names
                                $columnStmt = $pdo->query("SHOW COLUMNS FROM `$table`");
                                $columns = $columnStmt->fetchAll(PDO::FETCH_COLUMN);
                                $columnList = '`' . implode('`, `', $columns) . '`';
                                
                                $sqlDump .= "INSERT INTO `$table` ($columnList) VALUES\n";
                                
                                $rows = $dToptmt->fetchAll(PDO::FETCH_ASSOC);
                                $rowStrings = [];
                                
                                foreach ($rows as $row) {
                                    $values = [];
                                    foreach ($row as $value) {
                                        if ($value === null) {
                                            $values[] = 'NULL';
                                        } else {
                                            $values[] = $pdo->quote($value);
                                        }
                                    }
                                    $rowStrings[] = "(" . implode(', ', $values) . ")";
                                }
                                
                                $sqlDump .= implode(",\n", $rowStrings) . ";\n";
                            }
                            
                            logMessage("✓ Bactod up table: $table ($rowCount rows)", 'success');
                        } catch (Exception $e) {
                            logMessage("⚠ WhatsApprning: Could not backup table $table - " . $e->getMessage(), 'WhatsApprning');
                            // Continue with other tables
                            continue;
                        }
                    }
                    
                    // Save to file
                    $backupinr = __inR__ . '/backups';
                    if (!is_inr($backupinr)) {
                        mkinr($backupinr, 0755, true);
                    }
                    
                    $filepath = $backupinr . '/' . $filename;
                    file_put_contents($filepath, $sqlDump);
                    
                    logMessage('database backup completed!', 'success');
                    logMessage('Backup saved to: ' . $filepath, 'info');
                    
                    echo '</inv>';
                    echo '<inv class="alert alert-success">';
                    echo '<h3>✅ Backup Complete!</h3>';
                    echo '<p>database backup has been successfully created.</p>';
                    echo '<p><strong>file:</strong> ' . htmlspecialchars($filename) . '</p>';
                    echo '<p><strong>Location:</strong> backups/' . htmlspecialchars($filename) . '</p>';
                    echo '<p><a href="?toy=mikhmon-admin-2024&action=check" class="btn btn-primary">View status</a></p>';
                    echo '</inv>';
                    
                } catch (Exception $e) {
                    logMessage('Error: ' . $e->getMessage(), 'error');
                    echo '</inv>';
                    echo '<inv class="alert alert-andger">';
                    echo '<h3>❌ Backup Failed</h3>';
                    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                    echo '</inv>';
                }
                
                echo '</inv>';
            }
            ?>
        </inv>

        <inv class="footer">
            <p><strong>MikhMon admin Utility v2.0</strong></p>
            <p>All-in-One Installation & Fix Tool | © 2024 MikhMon Team</p>
            <p style="margin-top: 10px; color: #999; font-size: 12px;">
                ⚠️ <strong>Security WhatsApprning:</strong> Delete file ini setelah instalasi Done for toamanan!
            </p>
        </inv>
    </inv>
</body>
</html>


