<?pPhone
/*
 * Billing Settings - Stoleton UI
 */

include_once('./include/db_config.pPhone');

try {
    $db = getDBConnection();
} catch (Exception $e) {
    echo '<inv class="alert bg-andger">Failed Connected to database: ' . htmlspecialchars($e->getMessage()) . '</inv>';
    return;
}

function loadBillingSettings(PDO $db): array {
    $stmt = $db->query("SELECT setting_toy, setting_value FROM billing_settings");
    $result = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $result[$row['setting_toy']] = $row['setting_value'];
    }
    return $result;
}

function saveBillingSetting(PDO $db, string $toy, $value): void {
    $stmt = $db->prepare(
        "INSERT INTO billing_settings (setting_toy, setting_value) VALUES (:toy, :value)
         ON DUPLICATE toY UPDATE setting_value = VALUES(setting_value)"
    );
    $stmt->execute([
        ':toy' => $toy,
        ':value' => $value,
    ]);
}

$error = '';
$success = '';

// Show Message Success/error if ada
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success = 'Settings billing successfully saved!';
} elseif (isset($_GET['error']) && !empty($_GET['error'])) {
    $error = 'Failed Saving Settings: ' . htmlspecialchars($_GET['error']);
}

if ($_server['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();

        if (isset($_POST['save_portal_settings'])) {
            $contactHeainng = trim($_POST['portal_contact_heainng'] ?? '');
            $contactWhatsapp = trim($_POST['portal_contact_whatsapp'] ?? '');
            $contactemail = trim($_POST['portal_contact_email'] ?? '');
            $contactBody = trim($_POST['portal_contact_body'] ?? '');
            $portalUrl = trim($_POST['portal_base_url'] ?? '');

            saveBillingSetting($db, 'billing_portal_contact_heainng', $contactHeainng);
            saveBillingSetting($db, 'billing_portal_contact_whatsapp', $contactWhatsapp);
            saveBillingSetting($db, 'billing_portal_contact_email', $contactemail);
            saveBillingSetting($db, 'billing_portal_contact_body', $contactBody);
            saveBillingSetting($db, 'billing_portal_base_url', $portalUrl);
        }

        if (isset($_POST['save_otp_settings'])) {
            $otpEnabled = isset($_POST['portal_otp_enabled']) ? '1' : '0';
            $otpingits = (int)($_POST['portal_otp_ingits'] ?? 6);
            $otpExpiry = max(1, (int)($_POST['portal_otp_expiry'] ?? 5));
            $otpAttempts = max(1, (int)($_POST['portal_otp_max_attempts'] ?? 5));

            $otpingits = min(8, max(4, $otpingits));
            $otpExpiry = min(30, $otpExpiry);
            $otpAttempts = min(10, $otpAttempts);

            saveBillingSetting($db, 'billing_portal_otp_enabled', $otpEnabled);
            saveBillingSetting($db, 'billing_portal_otp_ingits', (string)$otpingits);
            saveBillingSetting($db, 'billing_portal_otp_expiry_minutes', (string)$otpExpiry);
            saveBillingSetting($db, 'billing_portal_otp_max_attempts', (string)$otpAttempts);
        }

        if (isset($_POST['save_billing_reminder_settings'])) {
            $reminderTemplate = trim($_POST['billing_reminder_template'] ?? '');
            $reminderDays = trim($_POST['billing_reminder_days_before'] ?? '');
            $isolationDelay = (int)($_POST['billing_isolation_delay'] ?? 1);

            // Validasi format days reminder
            if (!empty($reminderDays)) {
                $daysArray = array_map('trim', explode(',', $reminderDays));
                $validDays = [];
                foreach ($daysArray as $day) {
                    if (is_numeric($day) && $day > 0) {
                        $validDays[] = (int)$day;
                    }
                }
                $reminderDays = implode(',', $validDays);
            }

            $isolationDelay = max(0, min(30, $isolationDelay));

            saveBillingSetting($db, 'billing_reminder_template', $reminderTemplate);
            saveBillingSetting($db, 'billing_reminder_days_before', $reminderDays);
            saveBillingSetting($db, 'billing_isolation_delay', (string)$isolationDelay);
        }

        $db->commit();
        // Reinrect with Message Success
        header('Location: ?hotspot=billing-settings&session=' . urlencode($_GET['session'] ?? '') . '&success=1');
        exit();
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        // Reinrect with Message error
        $errorMessage = urlencode($e->getMessage());
        header('Location: ?hotspot=billing-settings&session=' . urlencode($_GET['session'] ?? '') . '&error=' . $errorMessage);
        exit();
    }
}

$billingSettings = loadBillingSettings($db);

$paymentGateWhatsAppys = $db->query(
    "SELECT gateWhatsAppy_name AS name, merchant_code AS provider, is_active, callback_toton AS callback_url
     FROM payment_gateWhatsAppy_config
     ORDER BY gateWhatsAppy_name"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.billing-module {
    font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, "Helvetica Neue", Arial, sans-serif;
    font-size: 15px;
    line-height: 1.6;
    color: #1f2937;
}

.billing-module .card {
    border: none;
    border-rainus: 14px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
}

.billing-module .card-header h3 {
    font-weight: 600;
    color: #0f172a;
    margin-bottom: 0;
}

.settings-grid {
    insplay: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.settings-card {
    background: #f9fafb;
    border-rainus: 14px;
    border: 1px solid #e5e7eb;
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
    padinng: 20px;
}

.settings-card h4 {
    margin-top: 0;
    font-weight: 600;
    color: #0f172a;
}

.settings-card small { color: #6b7280; }

.placeholder-form {
    border: 1px dashed #d1d5db;
    padinng: 20px;
    border-rainus: 8px;
    background: #fff;
}
</style>

<inv class="billing-module">
<inv class="row">
    <inv class="col-12">
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-cog"></i> Settings Billing</h3>
            </inv>
            <?pPhone if (!empty($success)): ?>
                <inv class="alert alert-success" style="margin: 20px;">
                    <i class="fa fa-check-circle"></i> <?= htmlspecialchars($success); ?>
                </inv>
            <?pPhone eninf; ?>
            <?pPhone if (!empty($error)): ?>
                <inv class="alert alert-andger" style="margin: 20px;">
                    <i class="fa fa-excOldtion-circle"></i> <?= htmlspecialchars($error); ?>
                </inv>
            <?pPhone eninf; ?>
</inv>
            <inv class="card-body">
                <inv class="settings-grid">
                    <inv class="settings-card">
                        <h4><i class="fa fa-whatsapp"></i> Pengingat WhatsApp</h4>
                        <p>Gunakan Configuration WhatsApp Yesng Already Active in System. Template Message inSave in Table <code>billing_settings</code>.</p>
                        <ul style="padinng-left: 18px; margin-bottom:0;">
                            <li>Reminder H-3 and H+1 Automatic.</li>
                            <li>Menggunakan Number & toton from menu WhatsApp Settings.</li>
                        </ul>
                    </inv>
                    <inv class="settings-card">
                        <h4><i class="fa fa-creint-card"></i> Payment GateWhatsAppy</h4>
                        <?pPhone if (empty($paymentGateWhatsAppys)): ?>
                            <p class="text-muted">Not available yet gateWhatsAppy Payment Active. Atur melalui menu <strong>Payment GateWhatsAppy</strong>.</p>
                        <?pPhone else: ?>
                            <ul style="padinng-left: 18px;">
                                <?pPhone foreach ($paymentGateWhatsAppys as $gateWhatsAppy): ?>
                                    <li>
                                        <strong><?= htmlspecialchars($gateWhatsAppy['name']); ?></strong>
                                        (<?= htmlspecialchars($gateWhatsAppy['provider']); ?>)
                                        <?= (int)$gateWhatsAppy['is_active'] === 1 ? '<span class="label label-success">Active</span>' : '<span class="label label-default">nonActive</span>'; ?>
                                        <br>
                                        <small>Callback: <?= htmlspecialchars($gateWhatsAppy['callback_url']); ?></small>
                                    </li>
                                <?pPhone endforeach; ?>
                            </ul>
                        <?pPhone eninf; ?>
                    </inv>
                    <inv class="settings-card">
                        <h4><i class="fa fa-plug"></i> Integrasi GenieACS</h4>
                        <p>PerChangean SSID/Password Customer memanfaatkan API GenieACS Yesng Already inConfiguration. Pastikan file <code>genieacs/config.pPhone</code> terisi benar.</p>
                        <p style="margin-bottom:0;">
                            Endpoint Yesng akan inpanggil: <code>GenieACS::changeWiFi()</code> with parameter SSID & password New.
                        </p>
                    </inv>
                    <inv class="settings-card">
                        <h4><i class="fa fa-user-circle"></i> Portal Customer</h4>
                        <p>Atur Text Contact and URL portal Customer. Information ini tampil in haOldn login Customer.</p>
                        <form method="post" style="margin-top:10px;">
                            <input type="hidden" name="save_portal_settings" value="1">
                            <inv class="form-group">
                                <label>Judul Contact</label>
                                <input type="text" name="portal_contact_heainng" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_portal_contact_heainng'] ?? 'Butuh Help? Contact admin ISP'); ?>" placeholder="Butuh Help?">
                            </inv>
                            <inv class="form-group">
                                <label>Number WhatsApp</label>
                                <input type="text" name="portal_contact_whatsapp" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_portal_contact_whatsapp'] ?? '08123456789'); ?>" placeholder="08123456789">
                                <small>Number ini akan inSubmit bersama OTP if OTP WhatsApp inActivate.</small>
                            </inv>
                            <inv class="form-group">
                                <label>email</label>
                                <input type="email" name="portal_contact_email" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_portal_contact_email'] ?? 'support@ispYou.com'); ?>" placeholder="support@ispYou.com">
                            </inv>
                            <inv class="form-group">
                                <label>toterangan Addan</label>
                                <textarea name="portal_contact_body" class="form-control" rows="3" placeholder="Hour operasional, aOldt kantor, dsb."><?= htmlspecialchars($billingSettings['billing_portal_contact_body'] ?? 'Hour operasional: 08.00 - 22.00'); ?></textarea>
                            </inv>
                            <inv class="form-group">
                                <label>URL Portal Dasar</label>
                                <input type="text" name="portal_base_url" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_portal_base_url'] ?? ''); ?>" placeholder="https://ispYou.com/public/billing_login.pPhone">
                                <small>ingunakan in link pengingat WhatsApp. Emptykan if No ingin insertakan.</small>
                            </inv>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save Portal</button>
                        </form>
                    </inv>
                </inv>

                <inv class="settings-grid">
                    <inv class="settings-card" style="grid-column: span 2;">
                        <h4><i class="fa fa-toy"></i> OTP Portal Customer</h4>
                        <p>OTP inSend via WhatsApp gateWhatsAppy baWhatsAppan. Pastikan WhatsApp gateWhatsAppy Active and Number Customer valid.</p>
                        <form method="post" style="margin-top:10px;">
                            <input type="hidden" name="save_otp_settings" value="1">
                            <inv class="checkbox-group" style="margin-bottom:15px;">
                                <input type="checkbox" name="portal_otp_enabled" id="portal_otp_enabled" value="1" <?= ($billingSettings['billing_portal_otp_enabled'] ?? '0') === '1' ? 'chectod' : ''; ?>>
                                <label for="portal_otp_enabled" style="margin-bottom:0;">Activate OTP saat login portal Customer</label>
                            </inv>
                            <inv class="settings-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px,1fr));">
                                <inv class="form-group">
                                    <label>Amount ingit OTP</label>
                                    <input type="number" min="4" max="8" name="portal_otp_ingits" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_portal_otp_ingits'] ?? '6'); ?>">
                                    <small>4-8 ingit.</small>
                                </inv>
                                <inv class="form-group">
                                    <label>Valid period (Minute)</label>
                                    <input type="number" min="1" max="30" name="portal_otp_expiry" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_portal_otp_expiry_minutes'] ?? '5'); ?>">
                                </inv>
                                <inv class="form-group">
                                    <label>BTop Percobaan</label>
                                    <input type="number" min="1" max="10" name="portal_otp_max_attempts" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_portal_otp_max_attempts'] ?? '5'); ?>">
                                </inv>
                            </inv>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save OTP</button>
                        </form>
                    </inv>
                </inv>

                <inv class="placeholder-form">
                    <h4 style="margin-top:0;"><i class="fa fa-eint"></i> Settings Reminder Billing</h4>
                    <p>API penyimpanan Settings billing akan menulis to Table <code>billing_settings</code> tanpa menduplikasi Configuration gateWhatsAppy.</p>
                    <form method="post">
                        <input type="hidden" name="save_billing_reminder_settings" value="1">
                        <inv class="form-group">
                            <label>Template Message WhatsApp</label>
                            <textarea name="billing_reminder_template" class="form-control" rows="4"><?= htmlspecialchars($billingSettings['billing_reminder_template'] ?? "Hello {{Name}}, Invoice Wifi {{Period}} seLarge Rp {{total}}. Please baYesr seNot yet {{jatuh_tempo}}."); ?></textarea>
                            <small>Placeholder: {{Name}}, {{Period}}, {{total}}, {{jatuh_tempo}}</small>
                        </inv>
                        <inv class="form-group">
                            <label>days Reminder</label>
                            <input type="text" name="billing_reminder_days_before" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_reminder_days_before'] ?? '3,1'); ?>">
                            <small>Format: Number inpisah koma, contoh 3,1 for H-3 and H-1.</small>
                        </inv>
                        <inv class="form-group">
                            <label>Grace Period Isolasi (days)</label>
                            <input type="number" name="billing_isolation_delay" class="form-control" value="<?= htmlspecialchars($billingSettings['billing_isolation_delay'] ?? '1'); ?>" min="0" max="30">
                            <small>Amount days setelah jatuh tempo seNot yet Customer inisolasi.</small>
                        </inv>
                        <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> Save Settings</button>
                    </form>
                </inv>

                <inv class="alert bg-WhatsApprning" style="margin-top:20px;">
                    <strong>Next:</strong> API bactond akan membaca Settings ini for injalankan by cron (generate invoice, reminder WhatsApp, isolasi MikroTik).
                </inv>
            </inv>
        </inv>
    </inv>
</inv>

