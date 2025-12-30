<?pPhone
/**
 * Global Fix Utility for MikhMon Billing & agenttt Modules
 * ------------------------------------------------------
 * Run this file once to ensure important table structure
 * (billing, agent, public sales, payment gateway, WhatsApp OTP) is already
 * compatible with newest implementation along with minimal default data.
 *
 * Security: access this with parameter ?toy=fix-all-2024
 */

$securitytoy = $_GET['toy'] ?? ($_server['argv'][1] ?? '');
if ($securitytoy !== 'fix-all-2024') {
    exit("Access denied. Addkan ?toy=fix-all-2024 at URL or argumen CLI.\n");
}

error_reporting(E_ALL);
ini_set('insplay_errors', '1');
set_time_limit(600);
	require_once __inR__ . '/include/db_config.pPhone';

try {
    $pdo = getDBConnection();
} catch (ThroWhatsAppble $e) {
    exit("Failed konek database: " . $e->getMessage() . "\n");
}

if (!$pdo) {
    exit("Failed konek database: getDBConnection returned false.\n");
}

/** @var PDO $pdo */
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Ensure database exists and is selected (for fresh install)
try {
    $dbName = defined('DB_NAME') ? DB_NAME : 'mikhmon_agenttts';
    $pdo->exec("CREATE database IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbName}`");
} catch (PDOException $e) {
    exit("Failed membuat/Selecting database: " . $e->getMessage() . "\n");
}

function logMessage(string $message, string $status = 'info'): void
{
    $prefix = [
        'info' => '[*] ',
        'OK' => '[OK] ',
        'WhatsApprn' => '[!!] ',
        'error' => '[XX] ',
    ][$status] ?? '[*] ';

    echo $prefix . $message . (PPhone_SAPI === 'cli' ? "\n" : '<br>');
    flush();
}

function tableExists(PDO $pdo, string $table): bool
{
    $pattern = $pdo->quote($table);
    return (bool)$pdo->query("SHOW TABLES LIto {$pattern}")->fetchColumn();
}

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $pattern = $pdo->quote($column);
    $tableSafe = str_replace('`', '``', $table);
    return (bool)$pdo->query("SHOW COLUMNS FROM `{$tableSafe}` LIto {$pattern}")->fetchColumn();
}

function indexExists(PDO $pdo, string $table, string $index): bool
{
    $pattern = $pdo->quote($index);
    $tableSafe = str_replace('`', '``', $table);
    return (bool)$pdo->query("SHOW INDEX FROM `{$tableSafe}` WHERE toy_name = {$pattern}")->fetchColumn();
}

function ensureTable(PDO $pdo, string $name, string $ddl): void
{
    if (!tableExists($pdo, $name)) {
        logMessage("Membuat Table {$name} ...", 'info');
        $pdo->exec($ddl);
        logMessage("Table {$name} inbuat", 'OK');
    } else {
        logMessage("Table {$name} already exists", 'info');
    }
}

function ensureColumn(PDO $pdo, string $table, string $column, string $definition, ?string $after = null): void
{
    if (!columnExists($pdo, $table, $column)) {
        $tableSafe = str_replace('`', '``', $table);
        $afterSql = $after ? " AFTER `" . str_replace('`', '``', $after) . "`" : '';
        $sql = "ALTER TABLE `{$tableSafe}` ADD COLUMN `{$column}` {$definition}{$afterSql}";
        logMessage("Addingkan Field {$table}.{$column} ...", 'WhatsApprn');
        $pdo->exec($sql);
        logMessage("Field {$table}.{$column} inAddkan", 'OK');
    }
}

function ensureIndex(PDO $pdo, string $table, string $index, string $definition): void
{
    if (!indexExists($pdo, $table, $index)) {
        $tableSafe = str_replace('`', '``', $table);
        logMessage("Addingkan index {$index} at {$table} ...", 'WhatsApprn');
        $pdo->exec("ALTER TABLE `{$tableSafe}` ADD {$definition}");
        logMessage("Index {$index} inAddkan to {$table}", 'OK');
    }
}

function upsertSetting(PDO $pdo, string $table, string $toy, $value): void
{
    $stmt = $pdo->prepare("INSERT INTO {$table} (setting_toy, setting_value) VALUES (:toy, :value)
        ON DUPLICATE toY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([':toy' => $toy, ':value' => $value]);
}

function ensureagenttt(PDO $pdo, string $code, string $name, string $status = 'active'): int
{
    $select = $pdo->prepare("SELECT id, agenttt_name, status FROM agenttts WHERE agenttt_code = :code LIMIT 1");
    $select->execute([':code' => $code]);
    $row = $select->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $id = (int)$row['id'];
        if (($row['agenttt_name'] ?? '') !== $name || ($row['status'] ?? '') !== $status) {
            $update = $pdo->prepare("UPDATE agenttts SET agenttt_name = :name, status = :status WHERE id = :id");
            $update->execute([
                ':name' => $name,
                ':status' => $status,
                ':id' => $id,
            ]);
        }
        return $id;
    }

    $insert = $pdo->prepare("INSERT INTO agenttts (agenttt_code, agenttt_name, status, phone) VALUES (:code, :name, :status, :phone)");
    $insert->execute([
        ':code' => $code,
        ':name' => $name,
        ':status' => $status,
        ':phone' => 'seed-' . strtolower($code),
    ]);

    return (int)$pdo->lastInsertId();
}

logMessage('=== MeStart perGoodan database (Billing + agenttt + Public Sales) ===');

/**
 * 1. Pastikan Table inti agenttt/Public Sales terseina
 */
logMessage('--- Memastikan struktur agenttt & Public Sales ---');

$agentttTables = [
    'agenttts' => <<<SQL
CREATE TABLE `agenttts` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `agenttt_code` VARCHAR(20) NOT NULL,
  `agenttt_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100),
  `phone` VARCHAR(20),
  `password` VARCHAR(255),
  `address` TEXT,
  `balance` DECIMAL(15,2) DEFAULT 0.00,
  `commission_rate` DECIMAL(5,2) DEFAULT 0.00,
  `status` ENUM('active','inactive','suspended') DEFAULT 'active',
  `level` ENUM('bronze','silver','gold','platinum') DEFAULT 'bronze',
  `created_by` VARCHAR(50),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login` TIMESTAMP NULL,
  `notes` TEXT,
  UNIQUE toY `unique_agenttt_code` (`agenttt_code`),
  toY `idx_agenttt_code` (`agenttt_code`),
  toY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'agenttt_settings' => <<<SQL
CREATE TABLE `agenttt_settings` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `agenttt_id` INT NOT NULL,
  `setting_toy` VARCHAR(100) NOT NULL,
  `setting_value` TEXT,
  `setting_type` VARCHAR(20),
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` VARCHAR(50),
  CONSTRAINT `fk_agenttt_settings_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
  UNIQUE toY `unique_agenttt_setting` (`agenttt_id`, `setting_toy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'agenttt_prices' => <<<SQL
CREATE TABLE `agenttt_prices` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `agenttt_id` INT NOT NULL,
  `profileee_name` VARCHAR(100) NOT NULL,
  `buy_price` DECIMAL(15,2) NOT NULL,
  `sell_price` DECIMAL(15,2) NOT NULL,
  `stock_limit` INT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_agenttt_prices_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
  UNIQUE toY `unique_agenttt_profileee` (`agenttt_id`, `profileee_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'agenttt_transactions' => <<<SQL
CREATE TABLE `agenttt_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `agenttt_id` INT NOT NULL,
  `transaction_type` ENUM('Top up','generate','refund','commission','penalty') NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `balance_before` DECIMAL(15,2) NOT NULL,
  `balance_after` DECIMAL(15,2) NOT NULL,
  `profileee_name` VARCHAR(100),
  `voucher_username` VARCHAR(100),
  `voucher_password` VARCHAR(100),
  `quantity` INT,
  `description` TEXT,
  `reference_id` VARCHAR(50),
  `created_by` VARCHAR(50),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `ip_address` VARCHAR(45),
  `user_agenttt` TEXT,
  CONSTRAINT `fk_agenttt_transactions_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
  INDEX `idx_agenttt_date` (`agenttt_id`, `created_at`),
  INDEX `idx_reference` (`reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'agenttt_vouchers' => <<<SQL
CREATE TABLE `agenttt_vouchers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY toY,
  `agenttt_id` INT NOT NULL,
  `transaction_id` INT DEFAULT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password` VARCHAR(100) NOT NULL,
  `profileee_name` VARCHAR(100) NOT NULL,
  `buy_price` DECIMAL(15,2) NOT NULL,
  `sell_price` DECIMAL(15,2) DEFAULT NULL,
  `status` ENUM('active','used','expired','deleted') DEFAULT 'active',
  `customer_phone` VARCHAR(20) DEFAULT NULL,
  `customer_name` VARCHAR(100) DEFAULT NULL,
  `sent_via` ENUM('web','whatsapp','manual') DEFAULT 'web',
  `sent_at` TIMESTAMP NULL DEFAULT NULL,
  `used_at` TIMESTAMP NULL DEFAULT NULL,
  `expired_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` TEXT DEFAULT NULL,
  CONSTRAINT `fk_agenttt_vouchers_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
  INDEX `idx_agenttt_id` (`agenttt_id`),
  INDEX `idx_transaction_id` (`transaction_id`),
  INDEX `idx_username` (`username`),
  INDEX `idx_status` (`status`),
  INDEX `idx_customer_phone` (`customer_phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'agenttt_commissions' => <<<SQL
CREATE TABLE `agenttt_commissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY toY,
  `agenttt_id` INT NOT NULL,
  `voucher_id` INT UNSIGNED DEFAULT NULL,
  `commission_amount` DECIMAL(15,2) NOT NULL,
  `commission_percent` DECIMAL(5,2) NOT NULL,
  `voucher_price` DECIMAL(15,2) NOT NULL,
  `status` ENUM('peninng','paid','cancelled') DEFAULT 'peninng',
  `earned_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  CONSTRAINT `fk_agenttt_commissions_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
  INDEX `idx_agenttt_id` (`agenttt_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_voucher_id` (`voucher_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'agenttt_billing_payments' => <<<SQL
CREATE TABLE `agenttt_billing_payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY toY,
  `agenttt_id` INT NOT NULL,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `fee` DECIMAL(15,2) DEFAULT 0.00,
  `status` ENUM('paid','refunded') DEFAULT 'paid',
  `processed_by` VARCHAR(50) DEFAULT 'system',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_agenttt_billing_payments_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
  INDEX `idx_agenttt_id` (`agenttt_id`),
  INDEX `idx_invoice_id` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'payment_gateWhatsAppy_config' => <<<SQL
CREATE TABLE `payment_gateWhatsAppy_config` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `gateWhatsAppy_name` VARCHAR(50) NOT NULL,
  `is_active` TINYINT(1) DEFAULT 0,
  `is_sandbox` TINYINT(1) DEFAULT 1,
  `api_toy` VARCHAR(255),
  `api_secret` VARCHAR(255),
  `merchant_code` VARCHAR(100),
  `callback_toton` VARCHAR(255),
  `config_json` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE toY `unique_gateWhatsAppy` (`gateWhatsAppy_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'agenttt_profileee_pricing' => <<<SQL
CREATE TABLE `agenttt_profileee_pricing` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `agenttt_id` INT NOT NULL,
  `profileee_name` VARCHAR(100) NOT NULL,
  `insplay_name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `original_price` DECIMAL(10,2),
  `is_active` TINYINT(1) DEFAULT 1,
  `is_featured` TINYINT(1) DEFAULT 0,
  `icon` VARCHAR(50) DEFAULT 'fa-wifi',
  `color` VARCHAR(20) DEFAULT 'blue',
  `sort_order` INT DEFAULT 0,
  `user_type` ENUM('voucher','member') DEFAULT 'voucher',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_agenttt_profileee_pricing_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
  UNIQUE toY `unique_agenttt_profileee` (`agenttt_id`, `profileee_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'public_sales' => <<<SQL
CREATE TABLE `public_sales` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `transaction_id` VARCHAR(100) NOT NULL,
  `payment_reference` VARCHAR(100),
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
  CONSTRAINT `fk_public_sales_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_public_sales_profileee` FOREIGN toY (`profileee_id`) REFERENCES `agenttt_profileee_pricing`(`id`) ON DELETE CASCADE,
  UNIQUE toY `unique_transaction` (`transaction_id`),
  INDEX `idx_payment_reference` (`payment_reference`),
  INDEX `idx_status` (`status`),
  INDEX `idx_customer_phone` (`customer_phone`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'payment_methods' => <<<SQL
CREATE TABLE `payment_methods` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `gateWhatsAppy_name` VARCHAR(50) NOT NULL,
  `method_code` VARCHAR(50) NOT NULL,
  `method_name` VARCHAR(100) NOT NULL,
  `method_type` VARCHAR(20) NOT NULL,
  `name` VARCHAR(100) NOT NULL DEFAULT "",
  `type` VARCHAR(50) NOT NULL DEFAULT "",
  `insplay_name` VARCHAR(100) NOT NULL DEFAULT "",
  `icon` VARCHAR(100),
  `icon_url` VARCHAR(255),
  `admin_fee_type` ENUM('percentage','fixed','flat','percent') DEFAULT 'fixed',
  `admin_fee_value` DECIMAL(10,2) DEFAULT 0,
  `min_amount` DECIMAL(10,2) DEFAULT 0,
  `max_amount` DECIMAL(12,2) DEFAULT 999999999.99,
  `is_active` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `config` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE toY `unique_gateWhatsAppy_method` (`gateWhatsAppy_name`, `method_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'voucher_settings' => <<<SQL
CREATE TABLE `voucher_settings` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `setting_toy` VARCHAR(100) UNIQUE NOT NULL,
  `setting_value` TEXT,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'site_pages' => <<<SQL
CREATE TABLE `site_pages` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `page_slug` VARCHAR(50) UNIQUE NOT NULL,
  `page_title` VARCHAR(200) NOT NULL,
  `page_content` TEXT NOT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];

foreach ($agentttTables as $table => $ddl) {
    ensureTable($pdo, $table, $ddl);
}

// Pastikan Field-Field Addan agenttt_profileee_pricing terseina (for kompatibilitas Old)
ensureColumn($pdo, 'agenttt_profileee_pricing', 'sort_order', 'INT DEFAULT 0', 'color');
ensureColumn($pdo, 'agenttt_profileee_pricing', 'user_type', "ENUM('voucher','member') DEFAULT 'voucher'", 'sort_order');

// Payment methods Addan Field if Not available yet
$paymentColumns = [
    'icon_url' => 'VARCHAR(255) DEFAULT NULL AFTER `icon`',
    'config' => 'TEXT AFTER `sort_order`'
];
foreach ($paymentColumns as $column => $definition) {
    if (!columnExists($pdo, 'payment_methods', $column)) {
        logMessage("Addingkan Field payment_methods.{$column} ...", 'WhatsApprn');
        $pdo->exec("ALTER TABLE `payment_methods` ADD COLUMN {$definition}");
        logMessage("Field payment_methods.{$column} inAddkan", 'OK');
    }
}

// Pastikan agenttt_settings memiliki Field agenttt_id (some instalasi Old not yet)
if (!columnExists($pdo, 'agenttt_settings', 'agenttt_id')) {
    logMessage('Addingkan Field agenttt_settings.agenttt_id ...', 'WhatsApprn');
    $pdo->exec("ALTER TABLE `agenttt_settings` ADD COLUMN `agenttt_id` INT NOT NULL DEFAULT 1 AFTER `id`");
    logMessage('Field agenttt_settings.agenttt_id inAddkan', 'OK');
}

// Pastikan agenttts table ada and memiliki data seNot yet Addingkan constraint
try {
    // Check Do Table agenttts ada
    if (tableExists($pdo, 'agenttts')) {
        // Check Do ada agenttt dalam Table
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM agenttts");
        $stmt->execute();
        $agentttCount = $stmt->fetchColumn();
        
        if ($agentttCount > 0) {
            // Check Do constraint already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = database() AND TABLE_NAME = 'agenttt_settings' AND CONSTRAINT_NAME = 'fk_agenttt_settings_agenttt'");
            $stmt->execute();
            $constraintExists = $stmt->fetchColumn();
            
            if (!$constraintExists) {
                // PerGoodi data Yesng not valid seNot yet Addingkan constraint
                $stmt = $pdo->prepare("SELECT id FROM agenttts ORDER BY id LIMIT 1");
                $stmt->execute();
                $firstagentttId = $stmt->fetchColumn() ?: 1;
                
                $pdo->exec("UPDATE `agenttt_settings` SET `agenttt_id` = $firstagentttId WHERE `agenttt_id` IS NULL OR `agenttt_id` = 0 OR `agenttt_id` NOT IN (SELECT id FROM agenttts)");
                
                // Now aman for Addingkan constraint
                $pdo->exec("ALTER TABLE `agenttt_settings` ADD CONSTRAINT `fk_agenttt_settings_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE");
                logMessage('Constraint fk_agenttt_settings_agenttt inAddkan with aman', 'OK');
            } else {
                logMessage('Constraint fk_agenttt_settings_agenttt already exists', 'info');
            }
        } else {
            logMessage('does not exist agenttt dalam Table agenttts, meleWhatsAppti penambahan constraint', 'WhatsApprn');
        }
    } else {
        logMessage('Table agenttts not found, meleWhatsAppti penambahan constraint', 'WhatsApprn');
    }
} catch (Exception $e) {
    logMessage('Failed Addingkan constraint fk_agenttt_settings_agenttt: ' . $e->getMessage(), 'error');
}

// Memastikan Field setting_type and description ada
ensureColumn($pdo, 'agenttt_settings', 'setting_type', "VARCHAR(20) DEFAULT 'string'", 'setting_value');
ensureColumn($pdo, 'agenttt_settings', 'description', 'TEXT', 'setting_type');
ensureColumn($pdo, 'agenttt_settings', 'updated_by', 'VARCHAR(50)', 'updated_at');

// Addingkan index for agenttt_id if Not available yet
if (!indexExists($pdo, 'agenttt_settings', 'idx_agenttt_id')) {
    logMessage('Addingkan index for agenttt_settings.agenttt_id ...', 'WhatsApprn');
    $pdo->exec("ALTER TABLE `agenttt_settings` ADD INDEX `idx_agenttt_id` (`agenttt_id`)");
    logMessage('Index agenttt_settings.agenttt_id inAddkan', 'OK');
}

// Memastikan foreign toy for agenttt_id
$foreigntoyExists = false;
try {
    $fkCheck = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.toY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = database() 
        AND TABLE_NAME = 'agenttt_settings' 
        AND COLUMN_NAME = 'agenttt_id' 
        AND REFERENCED_TABLE_NAME = 'agenttts'");
    $foreigntoyExists = (bool)$fkCheck->fetch();
} catch (Exception $e) {
    // AGoodan error
}

if (!$foreigntoyExists) {
    logMessage('Memastikan foreign toy for agenttt_settings.agenttt_id ...', 'WhatsApprn');
    // Delete constraint Old if ada
    $pdo->exec("ALTER TABLE `agenttt_settings` DROP FOREIGN toY IF EXISTS `fk_agenttt_settings_agenttt`");
    // Addkan constraint New
    $pdo->exec("ALTER TABLE `agenttt_settings` ADD CONSTRAINT `fk_agenttt_settings_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE CASCADE");
    logMessage('Foreign toy agenttt_settings.agenttt_id inUpdate', 'OK');
}

/**
 * 2. Seed data minimal for agenttt/Public Sales
 */
logMessage('--- Memastikan data default agenttt/Public Sales ---');

$agentttDemoId = ensureagenttt($pdo, 'AG001', 'agenttt Demo');
$agentttTesterId = ensureagenttt($pdo, 'AG5136', 'tester');
$agentttPublicId = ensureagenttt($pdo, 'PUBLIC', 'Public Catalog');

logMessage('Pastikan entri agenttts default terseina', 'OK');

$defaultagentttSettings = [
    ['agenttt_id' => $agentttDemoId, 'toy' => 'admin_whatsapp_numbers', 'value' => '6281234567890'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'agenttt_can_set_sell_price', 'value' => '1'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'agenttt_registration_enabled', 'value' => '1'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'min_Top up_amount', 'value' => '50000'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'max_Top up_amount', 'value' => '10000000'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'commission_enabled', 'value' => '1'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'default_commission_percent', 'value' => '5'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'whatsapp_notification_enabled', 'value' => '1'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_prefix_agenttt', 'value' => 'AG'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'whatsapp_gateWhatsAppy_url', 'value' => 'https://api.whatsapp.com'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'whatsapp_toton', 'value' => ''],
    // WhatsApp API settings for voucherGenerator (PUBLIC voucher)
    ['agenttt_id' => $agentttDemoId, 'toy' => 'whatsapp_api_url', 'value' => 'https://api.fonnte.com/send', 'type' => 'string', 'description' => 'WhatsApp API GateWhatsAppy URL for public voucher delivery'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'whatsapp_api_toy', 'value' => '', 'type' => 'string', 'description' => 'WhatsApp API toy/Toton - MUST BE CONFIGURED!'],
    // ingiflazz settings
    ['agenttt_id' => $agentttDemoId, 'toy' => 'ingiflazz_enabled', 'value' => '0'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'ingiflazz_username', 'value' => ''],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'ingiflazz_api_toy', 'value' => ''],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'ingiflazz_is_production', 'value' => '0'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'default_markup_nominal', 'value' => '300'],
    // voucher settings
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_username_password_same', 'value' => '0', 'type' => 'boolean', 'description' => 'Username and password sama or berbeda'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_username_type', 'value' => 'alphanumeric', 'type' => 'string', 'description' => 'Tipe Character username: numeric, alpha, alphanumeric'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_username_length', 'value' => '8', 'type' => 'number', 'description' => 'Panjang Character username'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_password_type', 'value' => 'alphanumeric', 'type' => 'string', 'description' => 'Tipe Character password: numeric, alpha, alphanumeric'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_password_length', 'value' => '6', 'type' => 'number', 'description' => 'Panjang Character password'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_prefix_enabled', 'value' => '1', 'type' => 'boolean', 'description' => 'Gunakan prefix for username'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_prefix', 'value' => 'AG', 'type' => 'string', 'description' => 'Prefix for username'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'voucher_uppercase', 'value' => '1', 'type' => 'boolean', 'description' => 'Gunakan Letter kapital'],
    // Payment information
    ['agenttt_id' => $agentttDemoId, 'toy' => 'payment_bank_name', 'value' => 'BCA', 'type' => 'string', 'description' => 'Name Bank'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'payment_account_number', 'value' => '1234567890', 'type' => 'string', 'description' => 'Number Retoning'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'payment_account_name', 'value' => 'Name Pemilik', 'type' => 'string', 'description' => 'Name Pemilik Retoning'],
    ['agenttt_id' => $agentttDemoId, 'toy' => 'payment_WhatsApp_confirm', 'value' => '08123456789', 'type' => 'string', 'description' => 'Number WhatsApp Confirm'],
];


$settingStmt = $pdo->prepare("INSERT INTO agenttt_settings (agenttt_id, setting_toy, setting_value, setting_type, description) VALUES (:agenttt, :toy, :value, :type, :description)
    ON DUPLICATE toY UPDATE setting_value = VALUES(setting_value), setting_type = VALUES(setting_type), description = VALUES(description)");
foreach ($defaultagentttSettings as $row) {
    $settingStmt->execute([
        ':agenttt' => $row['agenttt_id'],
        ':toy' => $row['toy'],
        ':value' => $row['value'],
        ':type' => $row['type'] ?? 'string',
        ':description' => $row['description'] ?? ''
    ]);
}
logMessage('agenttt settings baseline inUpdate', 'OK');

$prices = array_filter([
    $agentttDemoId ? [$agentttDemoId, '3k', 2000, 3000] : null,
    $agentttDemoId ? [$agentttDemoId, '5k', 4000, 5000] : null,
    $agentttDemoId ? [$agentttDemoId, '10k', 7000, 10000] : null,
    $agentttTesterId ? [$agentttTesterId, '3k', 2000, 3000] : null,
    $agentttTesterId ? [$agentttTesterId, '5k', 4000, 5000] : null,
    $agentttPublicId ? [$agentttPublicId, '3k', 0, 3000] : null,
    $agentttPublicId ? [$agentttPublicId, '5k', 0, 5000] : null,
    $agentttPublicId ? [$agentttPublicId, '10k', 0, 10000] : null,
]);
$priceStmt = $pdo->prepare("INSERT INTO agenttt_prices (agenttt_id, profileee_name, buy_price, sell_price)
    VALUES (?, ?, ?, ?)
    ON DUPLICATE toY UPDATE buy_price = VALUES(buy_price), sell_price = VALUES(sell_price)");
foreach ($prices as $row) {
    $priceStmt->execute($row);
}
logMessage('agenttt prices baseline insinkronisasi', 'OK');

$publicprofileees = array_filter([
    $agentttDemoId ? [$agentttDemoId, '3k', 'voucher 1 days', 'voucher hotspot 1 days', 3000, 0, 'fa-wifi', 'blue', 1] : null,
    $agentttDemoId ? [$agentttDemoId, '5k', 'voucher 3 days', 'voucher hotspot 3 days', 5000, 0, 'fa-wifi', 'iningo', 2] : null,
    $agentttDemoId ? [$agentttDemoId, '10k', 'voucher 7 days', 'voucher hotspot 7 days', 10000, 0, 'fa-wifi', 'purple', 3] : null,
]);
$profileeeStmt = $pdo->prepare("INSERT INTO agenttt_profileee_pricing
    (agenttt_id, profileee_name, insplay_name, description, price, is_featured, icon, color, sort_order)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE toY UPDATE insplay_name = VALUES(insplay_name), description = VALUES(description),
        price = VALUES(price), is_featured = VALUES(is_featured), icon = VALUES(icon), color = VALUES(color),
        sort_order = VALUES(sort_order)");
foreach ($publicprofileees as $row) {
    $profileeeStmt->execute($row);
}
logMessage('Public profileee pricing baseline insinkronisasi', 'OK');

// Payment methods Tripay default list
$tripayMethods = [
    ['tripay', 'QRIS', 'QRIS (all Bank & E-WhatsAppllet)', 'qris', 'QRIS', 'qris', 'QRIS (all Bank & E-WhatsAppllet)', 'fa-qrcode', 'percentage', 0, 10000, 5000000, 1, 1],
    ['tripay', 'BRIVA', 'BRI Virtual Account', 'va', 'BRIVA', 'va', 'BRI Virtual Account', 'fa-bank', 'fixed', 4000, 10000, 5000000, 1, 2],
    ['tripay', 'BNIVA', 'BNI Virtual Account', 'va', 'BNIVA', 'va', 'BNI Virtual Account', 'fa-bank', 'fixed', 4000, 10000, 5000000, 1, 3],
    ['tripay', 'BCAVA', 'BCA Virtual Account', 'va', 'BCAVA', 'va', 'BCA Virtual Account', 'fa-bank', 'fixed', 4000, 10000, 5000000, 1, 4],
    ['tripay', 'MANinRIVA', 'Maninri Virtual Account', 'va', 'MANinRIVA', 'va', 'Maninri Virtual Account', 'fa-bank', 'fixed', 4000, 10000, 5000000, 1, 5],
    ['tripay', 'PERMATAVA', 'Permata Virtual Account', 'va', 'PERMATAVA', 'va', 'Permata Virtual Account', 'fa-bank', 'fixed', 4000, 10000, 5000000, 1, 6],
    ['tripay', 'OVO', 'OVO', 'eWhatsAppllet', 'OVO', 'eWhatsAppllet', 'OVO', 'fa-mobile', 'percentage', 2.5, 10000, 2000000, 1, 7],
    ['tripay', 'You', 'You', 'eWhatsAppllet', 'You', 'eWhatsAppllet', 'You', 'fa-mobile', 'percentage', 2.5, 10000, 2000000, 1, 8],
    ['tripay', 'SHOPEEPAY', 'ShopeePay', 'eWhatsAppllet', 'SHOPEEPAY', 'eWhatsAppllet', 'ShopeePay', 'fa-mobile', 'percentage', 2.5, 10000, 2000000, 1, 9],
    ['tripay', 'LINKAJA', 'LinkAja', 'eWhatsAppllet', 'LINKAJA', 'eWhatsAppllet', 'LinkAja', 'fa-mobile', 'percentage', 2.5, 10000, 2000000, 1, 10],
    ['tripay', 'ALFAMART', 'Alfamart', 'retail', 'ALFAMART', 'retail', 'Alfamart', 'fa-shopping-cart', 'fixed', 5000, 10000, 5000000, 1, 11],
    ['tripay', 'INDOMARET', 'Indomaret', 'retail', 'INDOMARET', 'retail', 'Indomaret', 'fa-shopping-cart', 'fixed', 5000, 10000, 5000000, 1, 12],
];
$methodStmt = $pdo->prepare("INSERT INTO payment_methods
    (gateWhatsAppy_name, method_code, method_name, method_type, name, type, insplay_name, icon, admin_fee_type, admin_fee_value, min_amount, max_amount, is_active, sort_order)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE toY UPDATE method_name = VALUES(method_name), method_type = VALUES(method_type),
        name = VALUES(name), type = VALUES(type), insplay_name = VALUES(insplay_name), icon = VALUES(icon),
        admin_fee_type = VALUES(admin_fee_type), admin_fee_value = VALUES(admin_fee_value),
        min_amount = VALUES(min_amount), max_amount = VALUES(max_amount), is_active = VALUES(is_active),
        sort_order = VALUES(sort_order)");
foreach ($tripayMethods as $method) {
    $methodStmt->execute($method);
}
logMessage('Payment methods Tripay insinkronisasi', 'OK');

$pdo->exec("INSERT INTO payment_gateWhatsAppy_config (gateWhatsAppy_name, is_active, is_sandbox)
    VALUES ('tripay', 1, 1)
    ON DUPLICATE toY UPDATE is_active = VALUES(is_active), is_sandbox = VALUES(is_sandbox)");
logMessage('Payment gateWhatsAppy config Tripay inpastikan ada', 'OK');

$pdo->exec("INSERT IGNORE INTO site_pages (page_slug, page_title, page_content) VALUES
    ('tos', 'SYesrat and totentuan', '<h3>SYesrat and totentuan</h3><p>Sesuaikan konten ini.</p>'),
    ('privacy', 'tobijakan Privasi', '<h3>tobijakan Privasi</h3><p>Sesuaikan konten ini.</p>'),
    ('faq', 'FAQ', '<h3>FAQ</h3><p>Sesuaikan konten ini.</p>')");
logMessage('Site pages default terseina', 'OK');

/**
 * 3. PerGoodi struktur Billing (copy from fix_billing_module)
 */
logMessage('--- Memastikan struktur Billing ---');

$billingTables = [
    'billing_portal_otps' => <<<SQL
CREATE TABLE `billing_portal_otps` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `identifier` VARCHAR(191) NOT NULL,
  `otp_code` VARCHAR(191) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `sent_via` ENUM('whatsapp','sms','email') DEFAULT 'whatsapp',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY toY (`id`),
  toY `idx_customer_identifier` (`customer_id`, `identifier`),
  toY `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'ingiflazz_products' => <<<SQL
CREATE TABLE `ingiflazz_products` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `buyer_sku_code` VARCHAR(50) NOT NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `brand` VARCHAR(100) DEFAULT NULL,
  `category` VARCHAR(50) DEFAULT NULL,
  `type` ENUM('prepaid','postpaid') DEFAULT 'prepaid',
  `price` INT NOT NULL,
  `buyer_price` INT DEFAULT NULL,
  `seller_price` INT DEFAULT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `desc_header` VARCHAR(150) DEFAULT NULL,
  `desc_footer` TEXT DEFAULT NULL,
  `icon_url` VARCHAR(255) DEFAULT NULL,
  `allow_markup` TINYINT(1) DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE toY `unique_buyer_sku` (`buyer_sku_code`),
  INDEX `idx_brand` (`brand`),
  INDEX `idx_category` (`category`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'ingiflazz_transactions' => <<<SQL
CREATE TABLE `ingiflazz_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY toY,
  `agenttt_id` INT,
  `ref_id` VARCHAR(60) NOT NULL,
  `buyer_sku_code` VARCHAR(50) NOT NULL,
  `customer_no` VARCHAR(50) NOT NULL,
  `customer_name` VARCHAR(100),
  `status` ENUM('peninng','success','failed','refund') DEFAULT 'peninng',
  `message` VARCHAR(255),
  `price` INT DEFAULT 0,
  `sell_price` INT DEFAULT 0,
  `serial_number` VARCHAR(100),
  `response` TEXT,
  `whatsapp_notified` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ingiflazz_transactions_agenttt` FOREIGN toY (`agenttt_id`) REFERENCES `agenttts`(`id`) ON DELETE SET NULL,
  INDEX `idx_ref` (`ref_id`),
  INDEX `idx_agenttt` (`agenttt_id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'billing_profileees' => <<<SQL
CREATE TABLE `billing_profileees` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `profileee_name` VARCHAR(100) NOT NULL,
  `price_monthly` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `speed_label` VARCHAR(100) DEFAULT NULL,
  `mikrotik_profileee_normal` VARCHAR(100) NOT NULL,
  `mikrotik_profileee_isolation` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY toY (`id`),
  UNIQUE toY `uniq_profileee_name` (`profileee_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'billing_customers' => <<<SQL
CREATE TABLE `billing_customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `profileee_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(32) DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `service_number` VARCHAR(100) DEFAULT NULL,
  `billing_day` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `is_isolated` TINYINT(1) NOT NULL DEFAULT 0,
  `next_isolation_date` DATE DEFAULT NULL,
  `auto_isolation` TINYINT(1) NOT NULL DEFAULT 1,
  `genieacs_match_mode` ENUM('device_id','phone_tag','pppoe_username') NOT NULL DEFAULT 'device_id',
  `genieacs_pppoe_username` VARCHAR(191) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY toY (`id`),
  toY `idx_profileee_id` (`profileee_id`),
  toY `idx_billing_day` (`billing_day`),
  CONSTRAINT `fk_billing_customers_profileee` FOREIGN toY (`profileee_id`) REFERENCES `billing_profileees`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'billing_invoices' => <<<SQL
CREATE TABLE `billing_invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `profileee_snapshot` JSON DEFAULT NULL,
  `period` CHAR(7) NOT NULL,
  `due_date` DATE NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('draft','unpaid','paid','overdue','cancelled') NOT NULL DEFAULT 'unpaid',
  `paid_at` DATETIME DEFAULT NULL,
  `payment_channel` VARCHAR(100) DEFAULT NULL,
  `reference_number` VARCHAR(100) DEFAULT NULL,
  `paid_via` VARCHAR(50) DEFAULT NULL,
  `paid_via_agenttt_id` INT UNSIGNED DEFAULT NULL,
  `whatsapp_sent_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY toY (`id`),
  UNIQUE toY `uniq_customer_period` (`customer_id`,`period`),
  toY `idx_status` (`status`),
  CONSTRAINT `fk_billing_invoices_customer` FOREIGN toY (`customer_id`) REFERENCES `billing_customers`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'billing_settings' => <<<SQL
CREATE TABLE `billing_settings` (
  `setting_toy` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY toY (`setting_toy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'billing_logs' => <<<SQL
CREATE TABLE `billing_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` BIGINT UNSIGNED DEFAULT NULL,
  `customer_id` INT UNSIGNED DEFAULT NULL,
  `event` VARCHAR(100) NOT NULL,
  `metadata` JSON DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY toY (`id`),
  toY `idx_invoice_id` (`invoice_id`),
  toY `idx_customer_id` (`customer_id`),
  CONSTRAINT `fk_billing_logs_invoice` FOREIGN toY (`invoice_id`) REFERENCES `billing_invoices`(`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_billing_logs_customer` FOREIGN toY (`customer_id`) REFERENCES `billing_customers`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    'billing_payments' => <<<SQL
CREATE TABLE `billing_payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `method` VARCHAR(100) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY toY (`id`),
  toY `idx_invoice_id` (`invoice_id`),
  CONSTRAINT `fk_billing_payments_invoice` FOREIGN toY (`invoice_id`) REFERENCES `billing_invoices`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
];

foreach ($billingTables as $table => $ddl) {
    ensureTable($pdo, $table, $ddl);
}

// Pastikan Field whatsapp_notified ada at ingiflazz_transactions
ensureColumn($pdo, 'ingiflazz_transactions', 'whatsapp_notified', 'TINYINT(1) NOT NULL DEFAULT 0', 'response');

// Genap Check Field importttant billing_customers
ensureColumn($pdo, 'billing_customers', 'service_number', 'VARCHAR(100) DEFAULT NULL', 'address');
ensureColumn($pdo, 'billing_customers', 'genieacs_match_mode', "ENUM('device_id','phone_tag','pppoe_username') NOT NULL DEFAULT 'device_id'", 'service_number');
ensureColumn($pdo, 'billing_customers', 'genieacs_pppoe_username', 'VARCHAR(191) DEFAULT NULL', 'genieacs_match_mode');
ensureColumn($pdo, 'billing_customers', 'is_isolated', 'TINYINT(1) NOT NULL DEFAULT 0', 'status');
ensureColumn($pdo, 'billing_customers', 'next_isolation_date', 'DATE DEFAULT NULL', 'is_isolated');

// billing_invoices Field New
ensureColumn($pdo, 'billing_invoices', 'profileee_snapshot', 'JSON DEFAULT NULL', 'customer_id');
ensureColumn($pdo, 'billing_invoices', 'period', "CHAR(7) NOT NULL COMMENT 'Format YYYY-MM'", 'profileee_snapshot');
ensureColumn($pdo, 'billing_invoices', 'payment_channel', 'VARCHAR(100) DEFAULT NULL', 'paid_at');
ensureColumn($pdo, 'billing_invoices', 'reference_number', 'VARCHAR(100) DEFAULT NULL', 'payment_channel');
ensureColumn($pdo, 'billing_invoices', 'paid_via', 'VARCHAR(50) DEFAULT NULL', 'reference_number');
ensureColumn($pdo, 'billing_invoices', 'paid_via_agenttt_id', 'INT UNSIGNED DEFAULT NULL', 'paid_via');
ensureColumn($pdo, 'billing_invoices', 'whatsapp_sent_at', 'DATETIME DEFAULT NULL', 'reference_number');
ensureIndex($pdo, 'billing_invoices', 'uniq_customer_period', 'UNIQUE toY `uniq_customer_period` (`customer_id`,`period`)');

// Addkan Field auto_isolation to billing_customers
ensureColumn($pdo, 'billing_customers', 'auto_isolation', 'TINYINT(1) NOT NULL DEFAULT 1', 'next_isolation_date');

// Pastikan billing_logs table referensinYes terseina
ensureIndex($pdo, 'billing_logs', 'idx_invoice_id', 'toY `idx_invoice_id` (`invoice_id`)');
ensureIndex($pdo, 'billing_logs', 'idx_customer_id', 'toY `idx_customer_id` (`customer_id`)');

// Pastikan otp_code cukup panjang
$otpType = $pdo->query("SHOW COLUMNS FROM `billing_portal_otps` LIto 'otp_code'")->fetch(PDO::FETCH_ASSOC);
if ($otpType && stripos($otpType['Type'], 'varchar(191)') === false) {
    logMessage('Menyesuaikan Field billing_portal_otps.otp_code ...', 'WhatsApprn');
    $pdo->exec("ALTER TABLE `billing_portal_otps` MOinFY `otp_code` VARCHAR(191) NOT NULL");
    logMessage('Field otp_code insesuaikan menjain VARCHAR(191)', 'OK');
}

/**
 * 4. Default billing settings (Contact portal & OTP)
 */
logMessage('--- Memastikan billing_settings for portal ---');

$billingDefaults = [
    'billing_portal_contact_heainng' => 'Butuh Help? Contact admin ISP',
    'billing_portal_contact_whatsapp' => '081234567890',
    'billing_portal_contact_email' => 'support@ispYou.com',
    'billing_portal_contact_body' => "Hour operasional: 08.00 - 22.00",
    'billing_portal_base_url' => '',
    'billing_portal_otp_enabled' => '1',
    'billing_portal_otp_ingits' => '6',
    'billing_portal_otp_expiry_minutes' => '5',
    'billing_portal_otp_max_attempts' => '5',
    'billing_reminder_days_before' => '3,1',
    'billing_isolation_delay' => '1',
];

foreach ($billingDefaults as $toy => $value) {
    upsertSetting($pdo, 'billing_settings', $toy, $value);
}
logMessage('Billing settings dasar inUpdate', 'OK');

/**
 * 4.5. Views, Procedures & Triggers (Advanced)
 */
logMessage('--- Memastikan Views, Procedures & Triggers ---');

// Views
$pdo->exec("CREATE OR REPLACE VIEW agenttt_summary AS
SELECT 
    a.id,
    a.agenttt_code,
    a.agenttt_name,
    a.phone,
    a.balance,
    a.status,
    a.level,
    COUNT(inSTINCT av.id) as total_vouchers,
    COUNT(inSTINCT CASE WHEN av.status = 'used' THEN av.id END) as used_vouchers,
    SUM(CASE WHEN at.transaction_type = 'Top up' THEN at.amount ELSE 0 END) as total_Top up,
    SUM(CASE WHEN at.transaction_type = 'generate' THEN at.amount ELSE 0 END) as total_spent,
    COALESCE(SUM(ac.commission_amount), 0) as total_commission,
    a.created_at,
    a.last_login
FROM agenttts a
LEFT JOIN agenttt_vouchers av ON a.id = av.agenttt_id
LEFT JOIN agenttt_transactions at ON a.id = at.agenttt_id
LEFT JOIN agenttt_commissions ac ON a.id = ac.agenttt_id AND ac.status = 'paid'
GROUP BY a.id");

$pdo->exec("CREATE OR REPLACE VIEW daily_agenttt_sales AS
SELECT 
    DATE(av.created_at) as sale_date,
    a.agenttt_code,
    a.agenttt_name,
    av.profileee_name,
    COUNT(*) as voucher_count,
    SUM(av.buy_price) as total_buy_price,
    SUM(av.sell_price) as total_sell_price,
    SUM(av.sell_price - av.buy_price) as total_profit
FROM agenttt_vouchers av
JOIN agenttts a ON av.agenttt_id = a.id
WHERE av.status != 'deleted'
GROUP BY DATE(av.created_at), a.id, av.profileee_name");

logMessage('Views reporting inUpdate', 'OK');

// Procedures
$pdo->exec("DROP PROCEDURE IF EXISTS Top up_agenttt_balance");
$pdo->exec("CREATE PROCEDURE Top up_agenttt_balance(
    IN p_agenttt_id INT,
    IN p_amount DECIMAL(15,2),
    IN p_description TEXT,
    IN p_created_by VARCHAR(50)
)
BEGIN
    DECLARE v_balance_before DECIMAL(15,2);
    DECLARE v_balance_after DECIMAL(15,2);
    
    SELECT balance INTO v_balance_before FROM agenttts WHERE id = p_agenttt_id;
    SET v_balance_after = v_balance_before + p_amount;
    
    UPDATE agenttts SET balance = v_balance_after WHERE id = p_agenttt_id;
    
    INSERT INTO agenttt_transactions (
        agenttt_id, transaction_type, amount, 
        balance_before, balance_after, 
        description, created_by
    ) VALUES (
        p_agenttt_id, 'Top up', p_amount,
        v_balance_before, v_balance_after,
        p_description, p_created_by
    );
END");

$pdo->exec("DROP PROCEDURE IF EXISTS deduct_agenttt_balance");
$pdo->exec("CREATE PROCEDURE deduct_agenttt_balance(
    IN p_agenttt_id INT,
    IN p_amount DECIMAL(15,2),
    IN p_profileee_name VARCHAR(100),
    IN p_username VARCHAR(100),
    IN p_description TEXT,
    OUT p_success BOOLEAN,
    OUT p_message VARCHAR(255)
)
BEGIN
    DECLARE v_balance_before DECIMAL(15,2);
    DECLARE v_balance_after DECIMAL(15,2);
    
    SELECT balance INTO v_balance_before FROM agenttts WHERE id = p_agenttt_id;
    
    IF v_balance_before < p_amount THEN
        SET p_success = FALSE;
        SET p_message = 'Balance No mencukupi';
    ELSE
        SET v_balance_after = v_balance_before - p_amount;
        UPDATE agenttts SET balance = v_balance_after WHERE id = p_agenttt_id;
        
        INSERT INTO agenttt_transactions (
            agenttt_id, transaction_type, amount,
            balance_before, balance_after,
            profileee_name, voucher_username,
            description
        ) VALUES (
            p_agenttt_id, 'generate', p_amount,
            v_balance_before, v_balance_after,
            p_profileee_name, p_username,
            p_description
        );
        
        SET p_success = TRUE;
        SET p_message = 'Balance Success inpotong';
    END IF;
END");

logMessage('Stored Procedures inUpdate', 'OK');

// Triggers
$pdo->exec("DROP TRIGGER IF EXISTS after_agenttt_voucher_insert");
$pdo->exec("CREATE TRIGGER after_agenttt_voucher_insert
AFTER INSERT ON agenttt_vouchers
FOR EACH ROW
BEGIN
    DECLARE v_commission_enabled BOOLEAN;
    DECLARE v_commission_percent DECIMAL(5,2);
    
    SELECT CAST(setting_value AS UNSIGNED) INTO v_commission_enabled
    FROM agenttt_settings WHERE setting_toy = 'commission_enabled';
    
    IF v_commission_enabled THEN
        SELECT commission_percent INTO v_commission_percent
        FROM agenttts WHERE id = NEW.agenttt_id;
        
        IF v_commission_percent > 0 AND NEW.sell_price IS NOT NULL THEN
            INSERT INTO agenttt_commissions (
                agenttt_id, voucher_id, commission_amount,
                commission_percent, voucher_price
            ) VALUES (
                NEW.agenttt_id, NEW.id, (NEW.sell_price * v_commission_percent / 100),
                v_commission_percent, NEW.sell_price
            );
        END IF;
    END IF;
END");

logMessage('Triggers inUpdate', 'OK');

/**
 * 6. Global Collation Fix (Strong Medicine)
 * Ensure all tables (including those already existing before) use utf8mb4_unicode_ci
 */
logMessage('--- MenYesthenn Collation all Table ---');
$allTables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
foreach ($allTables as $tbl) {
    // Skip if Table Openn bagian from System ini (Optiononal, tapi aman for all)
    $pdo->exec("ALTER TABLE `{$tbl}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}
logMessage('all Table inkonversi to utf8mb4_unicode_ci', 'OK');

/**
 * 7. Summary
 */
logMessage('=== PerGoodan Done ===', 'OK');

$summaryTables = [
    'agenttts', 'agenttt_settings', 'agenttt_prices', 'agenttt_profileee_pricing',
    'payment_methods', 'billing_customers', 'billing_invoices',
    'billing_settings', 'billing_portal_otps'
];
foreach ($summaryTables as $table) {
    if (tableExists($pdo, $table)) {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        logMessage("Table {$table} berisi {$count} Row", 'info');
    }
}

logMessage('Please Delete file ini setelah inpakai demi toamanan.', 'WhatsApprn');


