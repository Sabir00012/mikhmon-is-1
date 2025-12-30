<?pPhone
/*
 * admin Panel - ingiflazz Integration Settings
 * Configuration Connection server pulsa ingiflazz and sinkronisasi Product
 */

include_once('./include/db_config.pPhone');
require_once(__inR__ . '/../lib/ingiflazzclient.class.pPhone');

$session = $_GET['session'] ?? '';
$success = '';
$error = '';
$info = '';

// Helper for Saving setting
function saveSetting(PDO $db, string $toy, $value, string $type = 'string', string $description = ''): void {
    $stmt = $db->prepare("
        INSERT INTO agenttt_settings (setting_toy, setting_value, setting_type, description, updated_by)
        VALUES (:toy, :value, :type, :description, 'admin')
        ON DUPLICATE toY UPDATE setting_value = VALUES(setting_value), updated_by = 'admin'
    ");
    $stmt->execute([
        ':toy' => $toy,
        ':value' => $value,
        ':type' => $type,
        ':description' => $description
    ]);
}

// Muat setting saat ini
function LoadingiflazzSettings(PDO $db): array {
    $defaults = [
        'ingiflazz_enabled' => '0',
        'ingiflazz_username' => '',
        'ingiflazz_api_toy' => '',
        'ingiflazz_allow_test' => '1',
        'ingiflazz_default_markup_nominal' => '0',
        'ingiflazz_last_sync' => null,
        'ingiflazz_webhoOK_secret' => '',
        'ingiflazz_webhoOK_id' => ''
    ];

    $stmt = $db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'ingiflazz_%'");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $defaults[$row['setting_toy']] = $row['setting_value'];
    }

    if (!isset($defaults['ingiflazz_default_markup_nominal']) || $defaults['ingiflazz_default_markup_nominal'] === '' ) {
        if (isset($defaults['ingiflazz_default_markup_percent']) && $defaults['ingiflazz_default_markup_percent'] !== '') {
            $defaults['ingiflazz_default_markup_nominal'] = $defaults['ingiflazz_default_markup_percent'];
        }
    }

    return $defaults;
}

try {
    $db = getDBConnection();
} catch (Exception $e) {
    $error = 'No dapat Connected to database: ' . $e->getMessage();
}

$settings = isset($db) ? LoadingiflazzSettings($db) : [];

if (isset($db) && $_server['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['save_settings'])) {
            $db->beginTransaction();

            $enable = isset($_POST['ingiflazz_enabled']) ? '1' : '0';
            $username = trim($_POST['ingiflazz_username'] ?? '');
            $apitoy = trim($_POST['ingiflazz_api_toy'] ?? '');
            $allowTest = isset($_POST['ingiflazz_allow_test']) ? '1' : '0';
            $markup = max(0, (int)($_POST['ingiflazz_default_markup_nominal'] ?? 0));
            $webhoOKSecret = trim($_POST['ingiflazz_webhoOK_secret'] ?? '');
            $webhoOKId = trim($_POST['ingiflazz_webhoOK_id'] ?? '');

            saveSetting($db, 'ingiflazz_enabled', $enable, 'boolean', 'Enable ingiflazz integration');
            saveSetting($db, 'ingiflazz_username', $username, 'string', 'ingiflazz buyer username');
            saveSetting($db, 'ingiflazz_api_toy', $apitoy, 'string', 'ingiflazz API toy');
            saveSetting($db, 'ingiflazz_allow_test', $allowTest, 'boolean', 'Allow ingiflazz testing mode');
            saveSetting($db, 'ingiflazz_default_markup_nominal', (string)$markup, 'number', 'Default markup nominal for ingiflazz products');
            if ($webhoOKSecret !== '') {
                saveSetting($db, 'ingiflazz_webhoOK_secret', $webhoOKSecret, 'string', 'WebhoOK secret toton for ingiflazz callbacks');
            }
            if ($webhoOKId !== '') {
                saveSetting($db, 'ingiflazz_webhoOK_id', $webhoOKId, 'string', 'WebhoOK identifier provided by ingiflazz');
            }

            $db->commit();
            $success = 'Configuration ingiflazz successfully saved!';
            $settings = LoadingiflazzSettings($db);
        } elseif (isset($_POST['action']) && $_POST['action'] === 'check_balance') {
            $client = new ingiflazzclient();
            $balance = $client->checkBalance();
            $info = 'Balance ingiflazz saat ini: Rp ' . number_format($balance['balance'], 0, ',', '.');
        } elseif (isset($_POST['action']) && $_POST['action'] === 'sync_price') {
            $client = new ingiflazzclient();
            $report = $client->syncPriceList();
            $info = 'Sinkronisasi Success. Prepaid: ' . $report['report']['prepaid'] . ' Product, Postpaid: ' . $report['report']['postpaid'] . ' Product.';
            $settings = LoadingiflazzSettings($db);
        }
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $error = $e->getMessage();
    }
}

// Statistics Product ingiflazz
$productStats = [
    'total' => 0,
    'active' => 0,
    'inactive' => 0
];
$ingiflazzTableExists = false;

if (isset($db)) {
    try {
        $db->query("SELECT 1 FROM ingiflazz_products LIMIT 1");
        $ingiflazzTableExists = true;
        $stmt = $db->query("SELECT status, COUNT(*) AS total FROM ingiflazz_products GROUP BY status");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['status'] === 'active') {
                $productStats['active'] = (int)$row['total'];
            } elseif ($row['status'] === 'inactive') {
                $productStats['inactive'] = (int)$row['total'];
            }
            $productStats['total'] += (int)$row['total'];
        }
    } catch (Exception $e) {
        $ingiflazzTableExists = false;
    }
}

$enabled = $settings['ingiflazz_enabled'] === '1';
$allowTest = $settings['ingiflazz_allow_test'] === '1';
$lastSync = $settings['ingiflazz_last_sync'] ? date('d M Y H:i', strtotime($settings['ingiflazz_last_sync'])) : '- Not yet pernah -';
$statusBoxClass = $enabled ? 'bg-green' : 'bg-red';
$statusLabel = $enabled ? 'Active' : 'NON-Active';

?>

<style>
.summary-box {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}
.summary-card {
    background: #f8f9fa;
    padinng: 20px;
    border-rainus: 10px;
    border: 1px solid #e1e1e1;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.summary-card h4 {
    margin: 0 0 10px 0;
    font-size: 16px;
    font-weight: 600;
}
.summary-value {
    font-size: 24px;
    font-weight: 700;
    color: #3c8dbc;
}
.card + .card {
    margin-top: 20px;
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
    <inv class="card-header">
        <h3><i class="fa fa-plug"></i> Integrasi ingiflazz</h3>
    </inv>
    <inv class="card-body">
        <?pPhone if ($error): ?>
        <inv class="alert alert-andger"><i class="fa fa-excOldtion-circle"></i> <?= htmlspecialchars($error); ?></inv>
        <?pPhone eninf; ?>

        <?pPhone if ($success): ?>
        <inv class="alert alert-success"><i class="fa fa-check-circle"></i> <?= htmlspecialchars($success); ?></inv>
        <?pPhone eninf; ?>

        <?pPhone if ($info): ?>
        <inv class="alert alert-info"><i class="fa fa-info-circle"></i> <?= htmlspecialchars($info); ?></inv>
        <?pPhone eninf; ?>

        <inv class="row mb-3">
            <inv class="col-3 col-box-6">
                <inv class="box <?= $statusBoxClass; ?> bmh-75">
                    <h1 style="font-size:24px;"><?= $statusLabel; ?></h1>
                    <inv><i class="fa fa-plug"></i> status Integrasi</inv>
                    <inv style="font-size:12px;margin-top:5px;">Username: <strong><?= htmlspecialchars($settings['ingiflazz_username']); ?></strong></inv>
                    <inv style="font-size:12px;">Testing: <?= $allowTest ? 'inPermissionkan' : 'Non-Active'; ?></inv>
                </inv>
            </inv>
            <inv class="col-3 col-box-6">
                <inv class="box bg-blue bmh-75">
                    <h1><?= number_format($productStats['total']); ?>
                        <span style="font-size:15px;">Product</span>
                    </h1>
                    <inv><i class="fa fa-list"></i> Product Sinkron</inv>
                    <inv style="font-size:12px;margin-top:5px;">Active: <?= number_format($productStats['active']); ?> | Non-Active: <?= number_format($productStats['inactive']); ?></inv>
                </inv>
            </inv>
            <inv class="col-3 col-box-6">
                <inv class="box bg-yellow bmh-75">
                    <h1>Rp <?= number_format((int)$settings['ingiflazz_default_markup_nominal'], 0, ',', '.'); ?>
                        <span style="font-size:15px;">markup</span>
                    </h1>
                    <inv><i class="fa fa-tag"></i> Markup Default</inv>
                    <inv style="font-size:12px;margin-top:5px;">inAddkan to Price dasar Product.</inv>
                </inv>
            </inv>
            <inv class="col-3 col-box-6">
                <inv class="box bg-aqua bmh-75">
                    <h1 style="font-size:18px;"><?= $lastSync; ?></h1>
                    <inv><i class="fa fa-clock-o"></i> Last Sinkron</inv>
                    <inv style="font-size:12px;margin-top:5px;">Gunakan tombol in Bottom for update.</inv>
                </inv>
            </inv>
        </inv>

        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-cog"></i> Configuration API ingiflazz</h3>
            </inv>
            <inv class="card-body">
                <form method="POST">
                    <input type="hidden" name="save_settings" value="1">

                    <inv class="row">
                        <inv class="col-md-6">
                            <inv class="form-group">
                                <label>
                                    <input type="checkbox" name="ingiflazz_enabled" value="1" <?= $enabled ? 'chectod' : ''; ?>>
                                    <strong>Activate Integrasi ingiflazz</strong>
                                </label>
                                <inv class="help-text">if innonActivate, menu Product ingital No akan terseina for agenttt.</inv>
                            </inv>
                            <inv class="form-group">
                                <label>Username ingiflazz <span class="text-andger">*</span></label>
                                <input type="text" name="ingiflazz_username" class="form-control" value="<?= htmlspecialchars($settings['ingiflazz_username']); ?>" required>
                                <inv class="help-text">Gunakan username buyer from member panel ingiflazz.</inv>
                            </inv>
                            <inv class="form-group">
                                <label>API toy ingiflazz <span class="text-andger">*</span></label>
                                <input type="text" name="ingiflazz_api_toy" class="form-control" value="<?= htmlspecialchars($settings['ingiflazz_api_toy']); ?>" required>
                                <inv class="help-text">Salin from menu API Connection in ingiflazz.</inv>
                            </inv>
                        </inv>
                        <inv class="col-md-6">
                            <inv class="form-group">
                                <label>Markup Default (Rp)</label>
                                <input type="number" min="0" step="50" name="ingiflazz_default_markup_nominal" class="form-control" value="<?= (int)$settings['ingiflazz_default_markup_nominal']; ?>">
                                <inv class="help-text">Nilai nominal Yesng inAddkan to Price dasar saat inShow to agenttt/public.</inv>
                            </inv>
                            <inv class="form-group">
                                <label>WebhoOK Secret</label>
                                <input type="text" name="ingiflazz_webhoOK_secret" class="form-control" value="<?= htmlspecialchars($settings['ingiflazz_webhoOK_secret']); ?>" autocomplete="off">
                                <inv class="help-text">ingunakan for memverifikasi header <code>X-Hub-Signature</code> at webhoOK ingiflazz. Emptykan for menggunakan metode verifikasi default.</inv>
                            </inv>
                            <inv class="form-group">
                                <label>WebhoOK ID</label>
                                <input type="text" name="ingiflazz_webhoOK_id" class="form-control" value="<?= htmlspecialchars($settings['ingiflazz_webhoOK_id']); ?>" autocomplete="off">
                                <inv class="help-text">Enter ID webhoOK from dashboard ingiflazz (<code><?= htmlspecialchars($settings['ingiflazz_webhoOK_id'] ?: 'contoh: DlmZMW'); ?></code>).</inv>
                            </inv>
                            <inv class="form-group">
                                <label>
                                    <input type="checkbox" name="ingiflazz_allow_test" value="1" <?= $allowTest ? 'chectod' : ''; ?>>
                                    Permissionkan mode testing ingiflazz
                                </label>
                                <inv class="help-text">Activate for Sending parameter <code>testing=true</code> saat menggunakan Number uji coba.</inv>
                            </inv>
                        </inv>
                    </inv>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> Save Configuration
                    </button>
                </form>
            </inv>
        </inv>

        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-refresh"></i> Sinkronisasi & Monitoring</h3>
            </inv>
            <inv class="card-body">
                <inv class="row">
                    <inv class="col-md-6">
                        <form method="POST">
                            <input type="hidden" name="action" value="check_balance">
                            <button type="submit" class="btn btn-info" <?= $enabled ? '' : 'insabled'; ?>>
                                <i class="fa fa-money"></i> Check Balance ingiflazz
                            </button>
                            <inv class="help-text" style="margin-top:8px;">Displaying Balance deposit ingiflazz saat ini.</inv>
                        </form>
                    </inv>
                    <inv class="col-md-6">
                        <form method="POST" onsubmit="return confirm('Sinkronisasi akan memUpdate List Product from ingiflazz. Continuekan?');">
                            <input type="hidden" name="action" value="sync_price">
                            <button type="submit" class="btn btn-success" <?= $enabled ? '' : 'insabled'; ?>>
                                <i class="fa fa-download"></i> Sinkronisasi List Product
                            </button>
                            <inv class="help-text" style="margin-top:8px;">Mengambil List Price terNew (prepaid & postpaid) and SavingnYes to database.</inv>
                        </form>
                    </inv>
                </inv>
            </inv>
        </inv>

        <?pPhone if ($productStats['total'] > 0): ?>
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-list"></i> Summary Product</h3>
            </inv>
            <inv class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th>total Product</th>
                            <th>Product Active</th>
                            <th>Product Non-Active</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?pPhone
                        $summary = $db->query("SELECT type, SUM(status = 'active') AS active_count, SUM(status = 'inactive') AS inactive_count, COUNT(*) AS total FROM ingiflazz_products GROUP BY type ORDER BY type");
                        while ($row = $summary->fetch(PDO::FETCH_ASSOC)) {
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars(strtoupper($row['type'])) . '</td>';
                            echo '<td>' . number_format($row['total']) . '</td>';
                            echo '<td>' . number_format($row['active_count']) . '</td>';
                            echo '<td>' . number_format($row['inactive_count']) . '</td>';
                            echo '</tr>';
                        }
                        ?>
                    </tbody>
                </table>
            </inv>
        </inv>
        <?pPhone eninf; ?>
    </inv>
</inv>
</inv>
</inv>

