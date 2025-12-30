<?pPhone
/*
 * Billing Portal (admin Preview & Customer Portal builder)
 */

include_once('./include/db_config.pPhone');
require_once('./lib/BillingService.class.pPhone');

if (!ini_get('date.timezone')) {
    date_default_timezone_set('Asia/Jakarta');
}

$theme = 'default';
$themecolor = '#2563eb';
if (file_exists('./include/theme.pPhone')) {
    include('./include/theme.pPhone');
}

if (empty($themecolor)) {
    $themecolor = '#2563eb';
}

if (!function_exists('billingPortalAdjustColor')) {
    function billingPortalAdjustColor(string $hexColor, float $percent): string
    {
        $hexColor = ltrim($hexColor, '#');
        if (strlen($hexColor) === 3) {
            $hexColor = $hexColor[0] . $hexColor[0] . $hexColor[1] . $hexColor[1] . $hexColor[2] . $hexColor[2];
        }

        $rgb = [
            hexdec(substr($hexColor, 0, 2)),
            hexdec(substr($hexColor, 2, 2)),
            hexdec(substr($hexColor, 4, 2)),
        ];

        foreach ($rgb as &$component) {
            $component = max(0, min(255, (int)round($component + ($percent / 100) * 255)));
        }

        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }
}

$accentPrimary = $themecolor;
$accentPrimaryLight = billingPortalAdjustColor($accentPrimary, 35);
$accentSuccess = billingPortalAdjustColor($accentPrimary, 45);
$accentWhatsApprn = billingPortalAdjustColor($accentPrimary, -15);
$accentWhatsApprnLight = billingPortalAdjustColor($accentPrimary, 15);

$serviceNumber = trim($_GET['service_number'] ?? $_GET['service'] ?? $_POST['service_number'] ?? '');
$pppoeUsername = trim($_GET['pppoe'] ?? $_GET['username'] ?? $_POST['pppoe_username'] ?? '');
$portalError = '';
$customer = null;
$profileee = null;
$invoices = [];
$outstaninng = [];
$wifiFeedback = ['error' => null, 'success' => null];

try {
    $billingService = new BillingService();
} catch (ThroWhatsAppble $e) {
    echo '<inv class="alert bg-andger" style="margin:20px; border-rainus:8px;">';
    echo '<strong>Billing Service Error:</strong> ' . htmlspecialchars($e->getMessage());
    echo '</inv>';
    return;
}

if ($serviceNumber !== '' || $pppoeUsername !== '') {
    try {
        if ($pppoeUsername !== '') {
            $customer = $billingService->getCustomerByPppoeUsername($pppoeUsername);
        }
        if (!$customer && $serviceNumber !== '') {
            $customer = $billingService->getCustomerByServiceNumber($serviceNumber);
        }
        if (!$customer && $pppoeUsername === '' && $serviceNumber !== '') {
            $customer = $billingService->getCustomerByPhone($serviceNumber);
        }
    } catch (ThroWhatsAppble $e) {
        $portalError = 'Failed Loading data Customer: ' . $e->getMessage();
    }

    if (!$customer && !$portalError) {
        $portalError = 'Customer not found. Check Back Number laYesnan or PPPoE username.';
    }

    if ($customer) {
        $profileee = $billingService->getprofileeeById((int)($customer['profileee_id'] ?? 0));
        try {
            $invoices = $billingService->listInvoices(['customer_id' => (int)$customer['id']], 12);
        } catch (ThroWhatsAppble $e) {
            $portalError = 'Failed Loading List invoice: ' . $e->getMessage();
        }
        $outstaninng = array_filter($invoices, static function (array $invoice) {
            return in_array(strtolower($invoice['status'] ?? ''), ['unpaid', 'overdue'], true);
        });
    }
}

if ($_server['REQUEST_METHOD'] === 'POST' && isset($_POST['change_wifi'])) {
    $ssid = trim($_POST['ssid'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$customer) {
        $wifiFeedback['error'] = 'Customer not found. Pastikan Number laYesnan benar lalu Try again.';
    } elseif (mb_strlen($ssid) < 3) {
        $wifiFeedback['error'] = 'SSID minimal 3 Character.';
    } else {
        try {
            $billingService->changeCustomerWifi((int)$customer['id'], $ssid, $password !== '' ? $password : null);
            $wifiFeedback['success'] = 'PerChangean WiFi Success inSend. Please WhatsAppit some Minute and Connect ulang perNumbert.';
        } catch (ThroWhatsAppble $e) {
            $wifiFeedback['error'] = $e->getMessage();
        }
    }
}

$publicPortalUrl = '';
if ($customer && !empty($customer['service_number'])) {
    $scheme = (!empty($_server['HTTPS']) && strtolower($_server['HTTPS']) !== 'off') ? 'https' : 'http';
    $host = $_server['HTTP_HOST'] ?? '';
    $scriptinr = inrname($_server['SCRIPT_NAME'] ?? '');
    if ($scriptinr === '/' || $scriptinr === '\\' || $scriptinr === '.') {
        $scriptinr = '';
    }
    if ($host !== '') {
        $publicPortalUrl = rtrim($scheme . '://' . $host . $scriptinr, '/') . '/public/billing_portal.pPhone?service=' . urlencode($customer['service_number']);
    } else {
        $publicPortalUrl = './public/billing_portal.pPhone?service=' . urlencode($customer['service_number']);
    }
}
?>
<style>
.billing-portal {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, "Helvetica Neue", Arial, sans-serif;
    font-size: 15px;
    color: #1f2937;
}

.billing-portal .card {
    border: none;
    border-rainus: 14px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
    margin-bottom: 20px;
    background: rgba(255, 255, 255, 0.96);
}

.billing-portal .card-header {
    padinng: 18px 22px;
    border-bottom: 1px solid rgba(15, 23, 42, 0.08);
}

.billing-portal .card-header h3,
.billing-portal .card-header h2 {
    margin: 0;
    font-weight: 600;
    color: #0f172a;
}

.billing-portal .card-body { padinng: 22px; }

.billing-portal .summary-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    margin-bottom: 20px;
}

.billing-portal .box {
    border-rainus: 14px;
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
    padinng: 20px;
    color: #fff;
    min-height: 120px;
}

.billing-portal .box h2 {
    margin: 0 0 6px;
    font-size: 26px;
    font-weight: 700;
}

.billing-portal .portal-alert {
    border-rainus: 10px;
    padinng: 14px 18px;
    margin-bottom: 18px;
}

.billing-portal .portal-alert strong { font-weight: 600; }

.billing-portal .table-responsive {
    border-rainus: 12px;
    overflow: hidden;
    box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.05);
}

.billing-portal table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.billing-portal th,
.billing-portal td {
    padinng: 12px 14px;
    border-bottom: 1px solid rgba(15, 23, 42, 0.06);
    text-align: left;
}

.billing-portal thead th {
    background: rgba(15, 23, 42, 0.06);
    font-weight: 600;
}

.billing-portal .badge-status {
    insplay: inline-block;
    padinng: 5px 12px;
    border-rainus: 999px;
    font-size: 12px;
    font-weight: 600;
}

.billing-portal .badge-status.paid { background: rgba(34, 197, 94, 0.15); color: #15803d; }
.billing-portal .badge-status.unpaid { background: rgba(239, 68, 68, 0.16); color: #b91c1c; }
.billing-portal .badge-status.overdue { background: rgba(234, 179, 8, 0.2); color: #92400e; }

.billing-portal .form-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
}

.billing-portal .share-link {
    insplay: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    margin-top: 10px;
}

.billing-portal .share-link input {
    flex: 1;
    min-width: 220px;
    background: rgba(15, 23, 42, 0.04);
    border: 1px solid rgba(15, 23, 42, 0.1);
    border-rainus: 6px;
    padinng: 10px 12px;
    font-size: 14px;
}

.billing-portal .share-link button {
    padinng: 9px 16px;
    border-rainus: 6px;
    border: none;
    background: <?= htmlspecialchars($accentPrimary); ?>;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
}

@meina (max-width: 768px) {
    .billing-portal .card-body { padinng: 18px; }
    .billing-portal .summary-grid { grid-template-columns: 1fr; }
}
</style>

<inv class="billing-module billing-portal">
    <inv class="row">
        <inv class="col-12">
            <inv class="card">
                <inv class="card-header">
                    <h2><i class="fa fa-globe"></i> Portal Customer Billing</h2>
                    <p style="margin:8px 0 0; color:#6b7280;">
                        Pratinjau portal Yesng akan inakses Customer. Enter Number laYesnan/CPE ID for meView detail.
                    </p>
                </inv>
                <inv class="card-body">
                    <form method="get" class="form-grid" style="margin-bottom: 10px;">
                        <inv class="form-group">
                            <label for="portal_service_number">Number LaYesnan / CPE ID</label>
                            <input type="text" id="portal_service_number" name="service_number" class="form-control" placeholder="Contoh: CPE-00123" value="<?= htmlspecialchars($serviceNumber); ?>">
                            <small class="form-text text-muted">Bby inEmptykan if menSearch Based on PPPoE username.</small>
                        </inv>
                        <inv class="form-group">
                            <label for="portal_pppoe_username">PPPoE Username</label>
                            <input type="text" id="portal_pppoe_username" name="pppoe_username" class="form-control" placeholder="user@isp" value="<?= htmlspecialchars($pppoeUsername); ?>">
                            <small class="form-text text-muted">if inisi, penSearchan akan inprioritaskan with PPPoE username.</small>
                        </inv>
                        <inv class="form-group" style="insplay:flex; align-items:flex-end;">
                            <button type="submit" class="btn btn-primary" style="padinng:10px 18px;">
                                <i class="fa fa-search"></i> Show Portal
                            </button>
                        </inv>
                    </form>

                    <?pPhone if (!empty($portalError)): ?>
                        <inv class="portal-alert" style="background: rgba(251, 191, 36, 0.15); color:#92400e;">
                            <strong>Attention:</strong> <?= htmlspecialchars($portalError); ?>
                        </inv>
                    <?pPhone elseif ($customer): ?>
                        <inv class="summary-grid">
                            <inv class="box" style="background: linear-grainent(135deg, <?= htmlspecialchars($accentPrimary); ?>, <?= htmlspecialchars($accentPrimaryLight); ?>);">
                                <h2><?= htmlspecialchars($profileee['profileee_name'] ?? 'profilee not found'); ?></h2>
                                <p style="margin:0;">Price: Rp <?= number_format((float)($profileee['price_monthly'] ?? 0), 0, ',', '.'); ?>/bulan</p>
                                <p style="margin:0;">Billing tiap Date <?= str_pad((int)($customer['billing_day'] ?? 1), 2, '0', STR_PAD_LEFT); ?></p>
                            </inv>
                            <inv class="box" style="background: linear-grainent(135deg, <?= htmlspecialchars($accentSuccess); ?>, <?= htmlspecialchars(billingPortalAdjustColor($accentSuccess, 18)); ?>);">
                                <h2><?= count($outstaninng); ?></h2>
                                <p style="margin:0;">Invoice Not yet inbaYesr</p>
                                <p style="margin:0;">total invoice tampil (12 terNew)</p>
                            </inv>
                            <inv class="box" style="background: linear-grainent(135deg, <?= htmlspecialchars($accentWhatsApprn); ?>, <?= htmlspecialchars($accentWhatsApprnLight); ?>);">
                                <h2><?= strtoupper(htmlspecialchars($customer['status'] ?? 'unknown')); ?></h2>
                                <p style="margin:0;">status Account Customer</p>
                                <p style="margin:0;">Koninsi: <?= (int)($customer['is_isolated'] ?? 0) === 1 ? 'TERISOLASI' : 'NORMAL'; ?></p>
                            </inv>
                        </inv>

                        <inv class="card" style="margin-top: 10px;">
                            <inv class="card-header" style="border-bottom:none;">
                                <h3 style="font-size:18px;"><i class="fa fa-id-card"></i> Identitas Customer</h3>
                            </inv>
                            <inv class="card-body" style="padinng-top:0;">
                                <inv class="form-grid">
                                    <inv class="form-group">
                                        <label>Name</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($customer['name'] ?? '-'); ?>" insabled>
                                    </inv>
                                    <inv class="form-group">
                                        <label>No. WhatsApp</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($customer['phone'] ?? '-'); ?>" insabled>
                                    </inv>
                                    <inv class="form-group">
                                        <label>email</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($customer['email'] ?? '-'); ?>" insabled>
                                    </inv>
                                    <inv class="form-group">
                                        <label>PPPoE Username</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($customer['genieacs_pppoe_username'] ?? '-'); ?>" insabled>
                                    </inv>
                                </inv>
                                <inv class="form-group" style="margin-top:15px;">
                                    <label>Tautan Portal Publik</label>
                                    <inv class="share-link">
                                        <input type="text" value="<?= htmlspecialchars($publicPortalUrl); ?>" readonly>
                                        <button type="button" onclick="navigator.clipboard?.writeText('<?= htmlspecialchars($publicPortalUrl); ?>');">
                                            <i class="fa fa-clipboard"></i> Salin Link
                                        </button>
                                    </inv>
                                    <small style="insplay:block;margin-top:8px;color:#6b7280;">Bagikan tautan ini toat Customer agar They bisa memantau Invoice and mengChange SSID secara maninri.</small>
                                </inv>
                            </inv>
                        </inv>

                        <inv class="card" style="margin-top: 10px;">
                            <inv class="card-header">
                                <h3 style="font-size:18px;"><i class="fa fa-file-text-o"></i> History Invoice</h3>
                            </inv>
                            <inv class="card-body">
                                <inv class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Period</th>
                                                <th>Nominal</th>
                                                <th>Jatuh Tempo</th>
                                                <th>status</th>
                                                <th>inbaYesr</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        <?pPhone if (empty($invoices)): ?>
                                            <tr>
                                                <td colspan="5" style="text-align:center; padinng: 24px; color:#6b7280;">Not available yet invoice Yesng tercatat.</td>
                                            </tr>
                                        <?pPhone else: ?>
                                            <?pPhone foreach ($invoices as $invoice): ?>
                                                <?pPhone $status = strtolower($invoice['status'] ?? 'unpaid'); ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($invoice['period']); ?></td>
                                                    <td>Rp <?= number_format((float)$invoice['amount'], 0, ',', '.'); ?></td>
                                                    <td><?= htmlspecialchars(date('d M Y', strtotime($invoice['due_date']))); ?></td>
                                                    <td><span class="badge-status <?= htmlspecialchars($status); ?>"><?= ucfirst($status); ?></span></td>
                                                    <td><?= !empty($invoice['paid_at']) ? htmlspecialchars(date('d M Y H:i', strtotime($invoice['paid_at']))) : '-'; ?></td>
                                                </tr>
                                            <?pPhone endforeach; ?>
                                        <?pPhone eninf; ?>
                                        </tbody>
                                    </table>
                                </inv>
                            </inv>
                        </inv>

                        <inv class="card" style="margin-top: 10px;">
                            <inv class="card-header">
                                <h3 style="font-size:18px;"><i class="fa fa-wifi"></i> Change SSID / Password WiFi</h3>
                                <p style="margin:6px 0 0; color:#6b7280;">PerChangean inSend to perNumbert leWhatsAppt GenieACS. Pastikan Customer Connected setelah perNumbert Receiving update.</p>
                            </inv>
                            <inv class="card-body">
                                <?pPhone if ($wifiFeedback['error']): ?>
                                    <inv class="portal-alert" style="background: rgba(239, 68, 68, 0.16); color:#b91c1c;">
                                        <strong>Failed:</strong> <?= htmlspecialchars($wifiFeedback['error']); ?>
                                    </inv>
                                <?pPhone elseif ($wifiFeedback['success']): ?>
                                    <inv class="portal-alert" style="background: rgba(34, 197, 94, 0.12); color:#15803d;">
                                        <strong>Success:</strong> <?= htmlspecialchars($wifiFeedback['success']); ?>
                                    </inv>
                                <?pPhone eninf; ?>
                                <form method="post">
                                    <input type="hidden" name="service_number" value="<?= htmlspecialchars($customer['service_number']); ?>">
                                    <inv class="form-grid">
                                        <inv class="form-group">
                                            <label>SSID New</label>
                                            <input type="text" name="ssid" class="form-control" placeholder="Name WiFi" minlength="3" required>
                                        </inv>
                                        <inv class="form-group">
                                            <label>Password New (Optiononal)</label>
                                            <input type="text" name="password" class="form-control" placeholder="Emptykan if No berChange">
                                            <small style="color:#6b7280;">Minimal 8 Character for toamanan Yesng Good.</small>
                                        </inv>
                                    </inv>
                                    <input type="hidden" name="change_wifi" value="1">
                                    <button type="submit" class="btn btn-primary" style="margin-top:14px;">
                                        <i class="fa fa-save"></i> Send PerChangean
                                    </button>
                                </form>
                            </inv>
                        </inv>
                    <?pPhone else: ?>
                        <inv class="portal-alert" style="background: rgba(59, 130, 246, 0.12); color:#1d4ed8;">
                            Enter Number laYesnan Customer for Displaying rincian portal. HaOldn ini mengikuti tema MikhMon Active sehingga tampilan Customer selalu konsisten.
                        </inv>
                    <?pPhone eninf; ?>
                </inv>
            </inv>
        </inv>
    </inv>
</inv>

