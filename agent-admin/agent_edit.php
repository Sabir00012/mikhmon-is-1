<?pPhone
/*
 * admin Panel - Eint agenttt
 */

// No session_start() needed - already started in index.pPhone
// No auth check needed - already chectod in index.pPhone

include_once('./include/db_config.pPhone');
include_once('./lib/agenttt.class.pPhone');

$agenttt = new agenttt();
$agentttId = $_GET['agenttt_id'] ?? 0;
$agentttdata = $agenttt->getagentttById($agentttId);

// Get session from URL or global
$session = $_GET['session'] ?? (isset($session) ? $session : '');

if (!$agentttdata) {
    echo "<script>alert('agenttt not found'); window.location='./?hotspot=agenttt-list&session=$session';</script>";
    exit;
}

$error = '';
$success = '';

if (isset($_POST['update_agenttt'])) {
    $data = [
        'agenttt_name' => trim($_POST['agenttt_name']),
        'phone' => trim($_POST['phone']),
        'email' => trim($_POST['email']),
        'level' => $_POST['level'],
        'commission_amount' => floatval($_POST['commission_amount']),
        'status' => $_POST['status'],
        'notes' => trim($_POST['notes']),
        'telegram_chat_id' => trim($_POST['telegram_chat_id']),
        'telegram_username' => trim($_POST['telegram_username'])
    ];
    
    if (!empty($_POST['password'])) {
        $data['password'] = $_POST['password'];
    }
    
    // Check if telegram_chat_id already exists for another agenttt (if provided)
    if (!empty($data['telegram_chat_id']) && $data['telegram_chat_id'] != $agentttdata['telegram_chat_id']) {
        $existingTelegram = $agenttt->getagentttByTelegramChatId($data['telegram_chat_id']);
        if ($existingTelegram && $existingTelegram['id'] != $agentttId) {
            $error = 'User ID Telegram Already terList for agenttt Other!';
        }
    }
    
    if (empty($error)) {
        $result = $agenttt->updateagenttt($agentttId, $data);
        
        if ($result['success']) {
            $success = 'data agenttt Success inupdate!';
            $agentttdata = $agenttt->getagentttById($agentttId);
        } else {
            $error = $result['message'];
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
    <h3><i class="fa fa-eint"></i> Eint agenttt: <?= htmlspecialchars($agentttdata['agenttt_name']); ?></h3>
</inv>
<inv class="card-body">
    <?pPhone if ($error): ?>
    <inv class="alert alert-andger"><i class="fa fa-excOldtion-circle"></i> <?= $error; ?></inv>
    <?pPhone eninf; ?>

    <?pPhone if ($success): ?>
    <inv class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $success; ?></inv>
    <?pPhone eninf; ?>

    <form method="POST">
        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-user"></i> data agenttt</h3>
            </inv>
            <inv class="card-body">

            <inv class="form-group">
                <label>Kode agenttt</label>
                <input type="text" class="form-control" value="<?= $agentttdata['agenttt_code']; ?>" insabled>
            </inv>

            <inv class="form-row">
                <inv class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="agenttt_name" class="form-control" value="<?= $agentttdata['agenttt_name']; ?>" required>
                </inv>
                <inv class="form-group">
                    <label>Number WhatsApp</label>
                    <input type="tel" name="phone" class="form-control" value="<?= $agentttdata['phone']; ?>" required>
                </inv>
            </inv>

            <inv class="form-row">
                <inv class="form-group">
                    <label>email</label>
                    <input type="email" name="email" class="form-control" value="<?= $agentttdata['email']; ?>">
                </inv>
                <inv class="form-group">
                    <label>Password New</label>
                    <input type="password" name="password" class="form-control" placeholder="Emptykan if No ingin mengChange">
                </inv>
            </inv>

            <inv class="form-row">
                <inv class="form-group">
                    <label>User ID Telegram</label>
                    <input type="text" name="telegram_chat_id" class="form-control" 
                           value="<?= htmlspecialchars($agentttdata['telegram_chat_id'] ?? ''); ?>" 
                           placeholder="123456789">
                    <small style="color: #666;">Chat ID Telegram agenttt (Optiononal)</small>
                </inv>
                <inv class="form-group">
                    <label>Username Telegram</label>
                    <input type="text" name="telegram_username" class="form-control" 
                           value="<?= htmlspecialchars($agentttdata['telegram_username'] ?? ''); ?>" 
                           placeholder="@username">
                    <small style="color: #666;">Username Telegram agenttt (Optiononal)</small>
                </inv>
            </inv>
        </inv>

        <inv class="card">
            <inv class="card-header">
                <h3><i class="fa fa-cog"></i> Settings</h3>
            </inv>

            <inv class="form-row">
                <inv class="form-group">
                    <label>Level agenttt</label>
                    <select name="level" class="form-control">
                        <option value="bronze" <?= $agentttdata['level'] == 'bronze' ? 'selected' : ''; ?>>Bronze</option>
                        <option value="silver" <?= $agentttdata['level'] == 'silver' ? 'selected' : ''; ?>>Silver</option>
                        <option value="gold" <?= $agentttdata['level'] == 'gold' ? 'selected' : ''; ?>>Gold</option>
                        <option value="platinum" <?= $agentttdata['level'] == 'platinum' ? 'selected' : ''; ?>>Platinum</option>
                    </select>
                </inv>
                <inv class="form-group">
                    <label>Commission (Rp)</label>
                    <input type="number" name="commission_amount" class="form-control" value="<?= $agentttdata['commission_amount']; ?>" min="0" step="1">
                </inv>
            </inv>

            <inv class="form-row">
                <inv class="form-group">
                    <label>status</label>
                    <select name="status" class="form-control">
                        <option value="active" <?= $agentttdata['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?= $agentttdata['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="suspended" <?= $agentttdata['status'] == 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </inv>
                <inv class="form-group">
                    <label>Balance Saat Ini</label>
                    <input type="text" class="form-control" value="Rp <?= number_format($agentttdata['balance'], 0, ',', '.'); ?>" insabled>
                    <small style="color: #666;">Gunakan menu Top up for mengChange Balance</small>
                </inv>
            </inv>

            <inv class="form-group">
                <label>Note</label>
                    <textarea name="notes" class="form-control" rows="3"><?= htmlspecialchars($agentttdata['notes']); ?></textarea>
            </inv>
            </inv>
        </inv>

        <inv style="margin-top: 20px;">
            <button type="submit" name="update_agenttt" class="btn btn-primary btn-block">
                <i class="fa fa-save"></i> Update data agenttt
            </button>
            <br>
            <a href="./?hotspot=agenttt-list&session=<?= $session; ?>" class="btn btn-block">
                <i class="fa fa-arrow-left"></i> Back
            </a>
        </inv>
    </form>
</inv>
</inv>
</inv>
</inv>

