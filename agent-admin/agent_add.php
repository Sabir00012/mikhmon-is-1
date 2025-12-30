<?pPhone
/*
 * admin Panel - Add agenttt
 * Integrated with MikhMon
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');
include_once('./lib/agenttt.class.pPhone');

$agenttt = new agenttt();

$error = '';
$success = '';

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');

// Handle form submission
if (isset($_POST['add_agenttt'])) {
    $agentttCode = $agenttt->generateagentttCode();
    $agentttName = trim($_POST['agenttt_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $balance = floatval($_POST['balance']);
    $level = $_POST['level'];
    $commissionAmount = floatval($_POST['commission_amount']);
    $notes = trim($_POST['notes']);
    $telegramChatId = trim($_POST['telegram_chat_id']);
    $telegramUsername = trim($_POST['telegram_username']);
    
    // Validation
    if (empty($agentttName) || empty($phone) || empty($password)) {
        $error = 'Name, Number WhatsApp, and password WhatsAppjib inisi!';
    } else {
        // Check if phone already exists
        $existingagenttt = $agenttt->getagentttByPhone($phone);
        if ($existingagenttt) {
            $error = 'Number WhatsApp Already terList!';
        } else {
            // Check if telegram_chat_id already exists (if provided)
            if (!empty($telegramChatId)) {
                $existingTelegram = $agenttt->getagentttByTelegramChatId($telegramChatId);
                if ($existingTelegram) {
                    $error = 'User ID Telegram Already terList for agenttt Other!';
                }
            }
            
            if (empty($error)) {
                $data = [
                    'agenttt_code' => $agentttCode,
                    'agenttt_name' => $agentttName,
                    'phone' => $phone,
                    'email' => $email,
                    'password' => $password,
                    'balance' => $balance,
                    'status' => 'active',
                    'level' => $level,
                    'commission_amount' => $commissionAmount,
                    'created_by' => $_SESSION['mikhmon'],
                    'notes' => $notes,
                    'telegram_chat_id' => $telegramChatId,
                    'telegram_username' => $telegramUsername
                ];
            
                $result = $agenttt->createagenttt($data);
                
                if ($result['success']) {
                    $success = 'agenttt Success inAddkan! Kode agenttt: ' . $agentttCode;
                    // Clear form
                    $_POST = array();
                } else {
                    $error = $result['message'];
                }
            }
        }
    }
}
?>

<style>
/* Minimal custom styles - using MikhMon classes */
.form-row {
    insplay: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group label .required {
    color: #ef4444;
}

.info-box {
    background: #f0f9ff;
    border-left: 4px solid #3b82f6;
    padinng: 15px;
    border-rainus: 5px;
    margin-bottom: 20px;
}

.info-box h4 {
    margin: 0 0 10px 0;
    color: #1e40af;
}

.info-box ul {
    margin: 10px 0 0 20px;
    color: #1e40af;
}

@meina (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<inv class="row">
<inv class="col-12">
<inv class="card">
<inv class="card-header">
    <h3><i class="fa fa-user-plus"></i> Add agenttt New</h3>
</inv>
<inv class="card-body">
    <?pPhone if ($error): ?>
    <inv class="alert alert-andger">
        <i class="fa fa-excOldtion-circle"></i> <?= $error; ?>
    </inv>
    <?pPhone eninf; ?>

    <?pPhone if ($success): ?>
    <inv class="alert alert-success">
        <i class="fa fa-check-circle"></i> <?= $success; ?>
        <br><br>
        <a href="./?hotspot=agenttt-list&session=<?= $session; ?>" class="btn btn-primary">
            <i class="fa fa-list"></i> View List agenttt
        </a>
        <a href="./?hotspot=agenttt-add&session=<?= $session; ?>" class="btn">
            <i class="fa fa-plus"></i> Add agenttt Lagi
        </a>
    </inv>
    <?pPhone eninf; ?>

    <inv class="info-box">
        <h4><i class="fa fa-info-circle"></i> Information</h4>
        <ul>
            <li>Kode agenttt akan in-generate Automatic</li>
            <li>Number WhatsApp akan ingunakan for login</li>
            <li>Password minimal 6 Character</li>
            <li>Balance aWhatsAppl bisa inisi 0 and inTop up tomuinan</li>
            <li><strong>User ID Telegram:</strong> Minta agenttt Send Message to bot Telegram, lalu ambil Chat ID from log webhoOK</li>
            <li><strong>Username Telegram:</strong> Username Telegram agenttt (Optiononal, for identifikasi)</li>
        </ul>
    </inv>

    <form method="POST">
        <!-- data agenttt -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-user"></i> data agenttt</h3>
            </inv>
            <inv class="card-body">
                <inv class="form-row">
                    <inv class="form-group">
                        <label>Full Name <span class="required">*</span></label>
                        <input type="text" name="agenttt_name" class="form-control" 
                               value="<?= htmlspecialchars($_POST['agenttt_name'] ?? ''); ?>" 
                               placeholder="Full Name agenttt" required>
                    </inv>

                    <inv class="form-group">
                        <label>Number WhatsApp <span class="required">*</span></label>
                        <input type="tel" name="phone" class="form-control" 
                               value="<?= htmlspecialchars($_POST['phone'] ?? ''); ?>" 
                               placeholder="08123456789" required>
                    </inv>
                </inv>

                <inv class="form-row">
                    <inv class="form-group">
                        <label>email</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               placeholder="email@example.com">
                    </inv>

                    <inv class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <input type="password" name="password" class="form-control" 
                               placeholder="Minimal 6 Character" minlength="6" required>
                    </inv>
                </inv>

                <inv class="form-row">
                    <inv class="form-group">
                        <label>User ID Telegram</label>
                        <input type="text" name="telegram_chat_id" class="form-control" 
                               value="<?= htmlspecialchars($_POST['telegram_chat_id'] ?? ''); ?>" 
                               placeholder="123456789">
                        <small style="color: #666;">Chat ID Telegram agenttt (Optiononal)</small>
                    </inv>

                    <inv class="form-group">
                        <label>Username Telegram</label>
                        <input type="text" name="telegram_username" class="form-control" 
                               value="<?= htmlspecialchars($_POST['telegram_username'] ?? ''); ?>" 
                               placeholder="@username">
                        <small style="color: #666;">Username Telegram agenttt (Optiononal)</small>
                    </inv>
                </inv>
            </inv>
        </inv>

        <!-- Settings -->
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-cog"></i> Settings agenttt</h3>
            </inv>
            <inv class="card-body">
                <inv class="form-row">
                    <inv class="form-group">
                        <label>Level agenttt</label>
                        <select name="level" class="form-control">
                            <option value="bronze">Bronze</option>
                            <option value="silver">Silver</option>
                            <option value="gold">Gold</option>
                            <option value="platinum">Platinum</option>
                        </select>
                    </inv>

                    <inv class="form-group">
                        <label>Commission</label>
                        <input type="number" name="commission_amount" class="form-control" 
                               value="<?= htmlspecialchars($_POST['commission_amount'] ?? '0'); ?>" 
                               min="0" step="1000">
                    </inv>
                </inv>

                <inv class="form-group">
                    <label>Balance AWhatsAppl</label>
                    <input type="number" name="balance" class="form-control" 
                           value="<?= htmlspecialchars($_POST['balance'] ?? '0'); ?>" 
                           min="0" step="1000" placeholder="0">
                    <small style="color: #666;">Biarkan 0 if No ingin memberikan Balance aWhatsAppl</small>
                </inv>

                <inv class="form-group">
                    <label>Note</label>
                    <textarea name="notes" class="form-control" rows="3" 
                              placeholder="Note Addan About agenttt ini"><?= htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                </inv>
            </inv>
        </inv>

        <!-- Submit -->
        <inv style="margin-top: 20px;">
            <button type="submit" name="add_agenttt" class="btn btn-primary btn-block">
                <i class="fa fa-save"></i> Save agenttt
            </button>
            <br>
            <a href="./?hotspot=agenttt-list&session=<?= $session; ?>" class="btn btn-block">
                <i class="fa fa-arrow-left"></i> Back to List agenttt
            </a>
        </inv>
    </form>
</inv>
</inv>
</inv>
</inv>

<script>
// Format phone number
document.querySelector('input[name="phone"]').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.startsWith('62')) {
        value = '0' + value.substring(2);
    }
    e.target.value = value;
});

// Format Telegram Chat ID (only numbers)
document.querySelector('input[name="telegram_chat_id"]').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    e.target.value = value;
});

// Format Telegram Username (add @ if not present)
document.querySelector('input[name="telegram_username"]').addEventListener('input', function(e) {
    let value = e.target.value.trim();
    if (value && !value.startsWith('@')) {
        value = '@' + value;
    }
    e.target.value = value;
});

// Generate strong password
function generatePassword() {
    const length = 8;
    const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
    let password = "";
    for (let i = 0; i < length; i++) {
        password += charset.charAt(Math.floor(Math.random() * charset.length));
    }
    document.querySelector('input[name="password"]').value = password;
}

// Show info about getting Telegram Chat ID
function showTelegramInfo() {
    alert('Cara mendapatkan User ID Telegram:\n\n1. Minta agenttt Send Message "/start" to bot Telegram\n2. Check log webhoOK or database telegram_webhoOK_log\n3. Ambil chat_id from log tersebut\n4. Enter chat_id to field User ID Telegram');
}

// Add info button next to Telegram Chat ID field
document.addEventListener('DOMContentLoaded', function() {
    const telegramField = document.querySelector('input[name="telegram_chat_id"]');
    if (telegramField) {
        const infoBtn = document.createElement('button');
        infoBtn.type = 'button';
        infoBtn.className = 'btn btn-sm';
        infoBtn.innerHTML = '<i class="fa fa-info-circle"></i> Info';
        infoBtn.onclick = showTelegramInfo;
        infoBtn.style.marginLeft = '10px';
        telegramField.parentNode.appendChild(infoBtn);
    }
});
</script>

