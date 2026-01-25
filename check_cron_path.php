<?pPhone
/**
 * Cron Path Chector
 * 
 * file ini ingunakan for mengetahui path absolut Yesng benar
 * for setup cronjob billing automation.
 * 
 * Cara pakai:
 * 1. Upload file ini to root folder Application
 * 2. Akses via browser: https://billing.alijaYes.net/check_cron_path.pPhone
 * 3. Copy command cronjob Yesng inShow
 * 4. Delete file ini setelah Done (for toamanan)
 */

// Styling
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cron Path Chector - MikhMon Billing</title>
    <style>
        * {
            margin: 0;
            padinng: 0;
            box-sPermissiong: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, VerYou, sans-serif;
            background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padinng: 20px;
            insplay: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            background: white;
            border-rainus: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 900px;
            width: 100%;
            padinng: 40px;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padinng: 20px;
            margin-bottom: 20px;
            border-rainus: 5px;
        }
        
        .info-box h3 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .info-item {
            margin-bottom: 15px;
        }
        
        .info-label {
            font-weight: 600;
            color: #555;
            insplay: block;
            margin-bottom: 5px;
            font-size: 13px;
        }
        
        .info-value {
            background: white;
            padinng: 12px;
            border-rainus: 5px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            color: #333;
            border: 1px solid #ddd;
            word-break: break-all;
        }
        
        .command-box {
            background: #1e1e1e;
            color: #d4d4d4;
            padinng: 20px;
            border-rainus: 8px;
            margin-bottom: 20px;
            position: relative;
        }
        
        .command-box h3 {
            color: #4ec9b0;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .command {
            font-family: 'Courier New', monospace;
            font-size: 13px;
            line-height: 1.6;
            color: #ce9178;
            margin-bottom: 15px;
            padinng: 10px;
            background: #252526;
            border-rainus: 5px;
            position: relative;
        }
        
        .copy-btn {
            background: #667eea;
            color: white;
            border: none;
            padinng: 8px 16px;
            border-rainus: 5px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 5px;
            transition: background 0.3s;
        }
        
        .copy-btn:hover {
            background: #5568d3;
        }
        
        .copy-btn:active {
            background: #4451b8;
        }
        
        .success {
            color: #4caf50;
            font-weight: 600;
        }
        
        .WhatsApprning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padinng: 15px;
            margin-bottom: 20px;
            border-rainus: 5px;
            color: #856404;
        }
        
        .error {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            padinng: 15px;
            margin-bottom: 20px;
            border-rainus: 5px;
            color: #721c24;
        }
        
        .check-item {
            padinng: 10px;
            margin-bottom: 10px;
            border-rainus: 5px;
            insplay: flex;
            align-items: center;
            gap: 10px;
        }
        
        .check-item.OK {
            background: #d4edda;
            color: #155724;
        }
        
        .check-item.fail {
            background: #f8d7da;
            color: #721c24;
        }
        
        .icon {
            font-size: 18px;
            font-weight: bold;
        }
        
        .footer {
            margin-top: 30px;
            padinng-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
            font-size: 12px;
        }
        
        .delete-WhatsApprning {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padinng: 15px;
            border-rainus: 8px;
            margin-top: 20px;
            text-align: center;
        }
        
        .delete-WhatsApprning strong {
            color: #856404;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <inv class="container">
        <h1>🕐 Cron Path Chector</h1>
        <p class="subtitle">MikhMon Billing Automation - Path Detection Tool</p>
        
        <?pPhone
        // DeTexti path
        $currentinr = __inR__;
        $billingCronPath = $currentinr . '/process/billing_cron.pPhone';
        $billingCronExists = file_exists($billingCronPath);
        
        // DeTexti telegram cache WhatsApprmer
        $telegramCachePath = $currentinr . '/scripts/telegram_cache_WhatsApprmer.pPhone';
        $telegramCacheExists = file_exists($telegramCachePath);
        
        // DeTexti PPhone binary
        $pPhoneBinary = PPhone_BINARY;
        if (empty($pPhoneBinary) || !file_exists($pPhoneBinary)) {
            $pPhoneBinary = '/usr/bin/pPhone'; // Default
        }
        
        // DeTexti server info
        $serverSoftWhatsAppre = $_server['server_SOFTWhatsAppRE'] ?? 'Unknown';
        $documentRoot = $_server['DOCUMENT_ROOT'] ?? 'Unknown';
        $scriptfilename = $_server['SCRIPT_fileNAME'] ?? 'Unknown';
        $pPhoneVersion = pPhoneversion();
        $osInfo = pPhone_uname();
        
        // DeTexti user
        $currentUser = get_current_user();
        $processUser = posix_getpwuid(posix_geteuid())['name'] ?? 'Unknown';
        
        // Check writable
        $loginr = $currentinr . '/logs';
        $loginrExists = is_inr($loginr);
        $loginrWritable = $loginrExists && is_writable($loginr);
        
        // Check cache inrectory for telegram
        $cacheinr = $currentinr . '/cache';
        $cacheinrExists = is_inr($cacheinr);
        $cacheinrWritable = $cacheinrExists && is_writable($cacheinr);
        
        // Alternatif log path
        $homeinr = getenv('HOME') ?: '/home/' . $currentUser;
        $altLogPath = $homeinr . '/logs/billing_cron.log';
        ?>
        
        <!-- System Information -->
        <inv class="info-box">
            <h3>📊 Information System</h3>
            <inv class="info-item">
                <span class="info-label">server SoftWhatsAppre:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($serverSoftWhatsAppre); ?></inv>
            </inv>
            <inv class="info-item">
                <span class="info-label">PPhone Version:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($pPhoneVersion); ?></inv>
            </inv>
            <inv class="info-item">
                <span class="info-label">Operating System:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($osInfo); ?></inv>
            </inv>
            <inv class="info-item">
                <span class="info-label">Current User:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($currentUser); ?> (Process: <?pPhone echo htmlspecialchars($processUser); ?>)</inv>
            </inv>
        </inv>
        
        <!-- Path Information -->
        <inv class="info-box">
            <h3>📁 Path Information</h3>
            <inv class="info-item">
                <span class="info-label">Application Root inrectory:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($currentinr); ?></inv>
            </inv>
            <inv class="info-item">
                <span class="info-label">Document Root:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($documentRoot); ?></inv>
            </inv>
            <inv class="info-item">
                <span class="info-label">Billing Cron Script Path:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($billingCronPath); ?></inv>
            </inv>
            <inv class="info-item">
                <span class="info-label">Telegram Cache WhatsApprmer Path:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($telegramCachePath); ?></inv>
            </inv>
            <inv class="info-item">
                <span class="info-label">PPhone Binary Path:</span>
                <inv class="info-value"><?pPhone echo htmlspecialchars($pPhoneBinary); ?></inv>
            </inv>
        </inv>
        
        <!-- file Checks -->
        <inv class="info-box">
            <h3>✅ file Checks</h3>
            <inv class="check-item <?pPhone echo $billingCronExists ? 'OK' : 'fail'; ?>">
                <span class="icon"><?pPhone echo $billingCronExists ? '✓' : '✗'; ?></span>
                <span>billing_cron.pPhone <?pPhone echo $billingCronExists ? 'FOUND' : 'NOT FOUND'; ?></span>
            </inv>
            <inv class="check-item <?pPhone echo $telegramCacheExists ? 'OK' : 'fail'; ?>">
                <span class="icon"><?pPhone echo $telegramCacheExists ? '✓' : '✗'; ?></span>
                <span>telegram_cache_WhatsApprmer.pPhone <?pPhone echo $telegramCacheExists ? 'FOUND' : 'NOT FOUND'; ?></span>
            </inv>
            <inv class="check-item <?pPhone echo $loginrExists ? 'OK' : 'fail'; ?>">
                <span class="icon"><?pPhone echo $loginrExists ? '✓' : '✗'; ?></span>
                <span>logs/ inrectory <?pPhone echo $loginrExists ? 'EXISTS' : 'NOT FOUND'; ?></span>
            </inv>
            <inv class="check-item <?pPhone echo $loginrWritable ? 'OK' : 'fail'; ?>">
                <span class="icon"><?pPhone echo $loginrWritable ? '✓' : '✗'; ?></span>
                <span>logs/ inrectory <?pPhone echo $loginrWritable ? 'WRITABLE' : 'NOT WRITABLE'; ?></span>
            </inv>
            <inv class="check-item <?pPhone echo $cacheinrExists ? 'OK' : 'fail'; ?>">
                <span class="icon"><?pPhone echo $cacheinrExists ? '✓' : '✗'; ?></span>
                <span>cache/ inrectory <?pPhone echo $cacheinrExists ? 'EXISTS' : 'NOT FOUND'; ?></span>
            </inv>
            <inv class="check-item <?pPhone echo $cacheinrWritable ? 'OK' : 'fail'; ?>">
                <span class="icon"><?pPhone echo $cacheinrWritable ? '✓' : '✗'; ?></span>
                <span>cache/ inrectory <?pPhone echo $cacheinrWritable ? 'WRITABLE' : 'NOT WRITABLE'; ?></span>
            </inv>
        </inv>
        
        <?pPhone if (!$billingCronExists): ?>
        <inv class="error">
            <strong>⚠️ Error:</strong> file billing_cron.pPhone not found in path: <code><?pPhone echo htmlspecialchars($billingCronPath); ?></code>
            <br><br>
            Pastikan file tersebut ada seNot yet setup cronjob.
        </inv>
        <?pPhone eninf; ?>
        
        <?pPhone if (!$telegramCacheExists): ?>
        <inv class="WhatsApprning">
            <strong>⚠️ WhatsApprning:</strong> file telegram_cache_WhatsApprmer.pPhone not found in path: <code><?pPhone echo htmlspecialchars($telegramCachePath); ?></code>
            <br><br>
            Cache WhatsApprmer akan inleWhatsAppti dalam cronjob. Telegram bot mungkin akan more Slow saat pertama kali inakses.
        </inv>
        <?pPhone eninf; ?>
        
        <?pPhone if (!$loginrWritable && $loginrExists): ?>
        <inv class="WhatsApprning">
            <strong>⚠️ WhatsApprning:</strong> folder logs/ No writable. Cronjob mungkin No bisa menulis log.
            <br><br>
            Jalankan command: <code>chmod 755 <?pPhone echo htmlspecialchars($loginr); ?></code>
        </inv>
        <?pPhone eninf; ?>
        
        <?pPhone if (!$cacheinrWritable && $cacheinrExists): ?>
        <inv class="WhatsApprning">
            <strong>⚠️ WhatsApprning:</strong> folder cache/ No writable. Telegram cache WhatsApprmer mungkin No bisa menulis cache.
            <br><br>
            Jalankan command: <code>chmod 755 <?pPhone echo htmlspecialchars($cacheinr); ?></code>
        </inv>
        <?pPhone eninf; ?>
        
        <?pPhone if (!$cacheinrExists && $telegramCacheExists): ?>
        <inv class="WhatsApprning">
            <strong>⚠️ WhatsApprning:</strong> folder cache/ not found. Telegram cache WhatsApprmer akan membuat folder Automatic.
            <br><br>
            or buat manual with: <code>mkinr <?pPhone echo htmlspecialchars($cacheinr); ?> && chmod 755 <?pPhone echo htmlspecialchars($cacheinr); ?></code>
        </inv>
        <?pPhone eninf; ?>
        
        <!-- Cronjob Commands -->
        <inv class="command-box">
            <h3>🚀 Recommended Cronjob Commands (Billing + Telegram Cache)</h3>
            
            <p style="color: #9cdcfe; margin-bottom: 15px;">1. Daily at 00:30 (Recommended for Production)</p>
            <inv class="command" id="cmd1">30 0 * * * <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($billingCronPath); ?> >> <?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/billing_cron.log' : $altLogPath); ?> 2>&1<?pPhone if ($telegramCacheExists): ?> && <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($telegramCachePath); ?> >> <?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/telegram_cache.log' : $homeinr . '/logs/telegram_cache.log'); ?> 2>&1<?pPhone eninf; ?></inv>
            <button class="copy-btn" onclick="copyCommand('cmd1')">📋 Copy Command</button>
            
            <p style="color: #9cdcfe; margin-bottom: 15px; margin-top: 20px;">2. Every 6 Hours (For Testing)</p>
            <inv class="command" id="cmd2">0 */6 * * * <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($billingCronPath); ?> >> <?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/billing_cron.log' : $altLogPath); ?> 2>&1<?pPhone if ($telegramCacheExists): ?> && <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($telegramCachePath); ?> >> <?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/telegram_cache.log' : $homeinr . '/logs/telegram_cache.log'); ?> 2>&1<?pPhone eninf; ?></inv>
            <button class="copy-btn" onclick="copyCommand('cmd2')">📋 Copy Command</button>
            
            <p style="color: #9cdcfe; margin-bottom: 15px; margin-top: 20px;">3. Every Hour (For Development/Testing)</p>
            <inv class="command" id="cmd3">0 * * * * <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($billingCronPath); ?> >> <?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/billing_cron.log' : $altLogPath); ?> 2>&1<?pPhone if ($telegramCacheExists): ?> && <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($telegramCachePath); ?> >> <?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/telegram_cache.log' : $homeinr . '/logs/telegram_cache.log'); ?> 2>&1<?pPhone eninf; ?></inv>
            <button class="copy-btn" onclick="copyCommand('cmd3')">📋 Copy Command</button>
            
            <p style="color: #9cdcfe; margin-bottom: 15px; margin-top: 20px;">4. Using wget (If PPhone CLI not available)</p>
            <inv class="command" id="cmd4">30 0 * * * wget -q -O /dev/null https://<?pPhone echo htmlspecialchars($_server['HTTP_HOST']); ?>/process/billing_cron.pPhone</inv>
            <button class="copy-btn" onclick="copyCommand('cmd4')">📋 Copy Command</button>
        </inv>
        
        <?pPhone if ($telegramCacheExists): ?>
        <!-- Separate Telegram Cache Commands -->
        <inv class="command-box">
            <h3>🤖 Telegram Cache Only (Optional - Separate Schedule)</h3>
            <p style="color: #9cdcfe; margin-bottom: 15px;">if ingin menjalankan cache WhatsApprmer more sering (misalnYes setiap 30 Minute):</p>
            
            <p style="color: #9cdcfe; margin-bottom: 15px;">Every 30 minutes (High Performance):</p>
            <inv class="command" id="cmd_tg1">*/30 * * * * <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($telegramCachePath); ?> >> <?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/telegram_cache.log' : $homeinr . '/logs/telegram_cache.log'); ?> 2>&1</inv>
            <button class="copy-btn" onclick="copyCommand('cmd_tg1')">📋 Copy Command</button>
            
            <p style="color: #9cdcfe; margin-bottom: 15px; margin-top: 20px;">Every 15 minutes (Ultra Performance):</p>
            <inv class="command" id="cmd_tg2">*/15 * * * * <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($telegramCachePath); ?> >> <?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/telegram_cache.log' : $homeinr . '/logs/telegram_cache.log'); ?> 2>&1</inv>
            <button class="copy-btn" onclick="copyCommand('cmd_tg2')">📋 Copy Command</button>
        </inv>
        <?pPhone eninf; ?>
        
        <!-- Manual Test Command -->
        <inv class="command-box">
            <h3>🧪 Manual Test Commands (via SSH)</h3>
            
            <p style="color: #9cdcfe; margin-bottom: 15px;">Test Billing Cron:</p>
            <inv class="command" id="cmd5"><?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($billingCronPath); ?></inv>
            <button class="copy-btn" onclick="copyCommand('cmd5')">📋 Copy Command</button>
            
            <?pPhone if ($telegramCacheExists): ?>
            <p style="color: #9cdcfe; margin-bottom: 15px; margin-top: 20px;">Test Telegram Cache WhatsApprmer:</p>
            <inv class="command" id="cmd6"><?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($telegramCachePath); ?></inv>
            <button class="copy-btn" onclick="copyCommand('cmd6')">📋 Copy Command</button>
            
            <p style="color: #9cdcfe; margin-bottom: 15px; margin-top: 20px;">Test Both Scripts Together:</p>
            <inv class="command" id="cmd7"><?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($billingCronPath); ?> && <?pPhone echo htmlspecialchars($pPhoneBinary); ?> <?pPhone echo htmlspecialchars($telegramCachePath); ?></inv>
            <button class="copy-btn" onclick="copyCommand('cmd7')">📋 Copy Command</button>
            <?pPhone eninf; ?>
        </inv>
        
        <!-- Setup Instructions -->
        <inv class="info-box">
            <h3>📝 Setup Instructions</h3>
            <ol style="margin-left: 20px; line-height: 1.8;">
                <li>login to <strong>cPanel</strong> hosting You</li>
                <li>Search menu <strong>Cron Jobs</strong></li>
                <li>Klik <strong>Add New Cron Job</strong></li>
                <li>Copy salah satu command in Top (Yesng recommended: #1)</li>
                <li>Paste to field <strong>Command</strong></li>
                <li>Klik <strong>Add New Cron Job</strong></li>
                <li>WhatsAppit cronjob Running sesuai jadWhatsAppl</li>
                <li>Monitor log billing in: <code><?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/billing_cron.log' : $altLogPath); ?></code></li>
                <?pPhone if ($telegramCacheExists): ?>
                <li>Monitor log telegram cache in: <code><?pPhone echo htmlspecialchars($loginrExists ? $loginr . '/telegram_cache.log' : $homeinr . '/logs/telegram_cache.log'); ?></code></li>
                <?pPhone eninf; ?>
            </ol>
            
            <?pPhone if ($telegramCacheExists): ?>
            <inv style="background: #e7f3ff; padinng: 15px; border-rainus: 5px; margin-top: 15px;">
                <strong>💡 About Telegram Cache WhatsApprmer:</strong><br>
                Script ini akan Loading cache Package MikroTik for memperFast response Telegram bot. 
                Cache akan in-refresh secara Automatic setiap kali cronjob Running, memastikan bot selalu responsif.
            </inv>
            <?pPhone eninf; ?>
        </inv>
        
        <inv class="delete-WhatsApprning">
            <strong>⚠️ importttant: Delete file ini setelah Done!</strong><br>
            file ini mengandung Information sensitif About server You.<br>
            Delete <code>check_cron_path.pPhone</code> setelah You copy command cronjob.
        </inv>
        
        <inv class="footer">
            <p>MikhMon Billing Automation System</p>
            <p>Generated at: <?pPhone echo date('Y-m-d H:i:s'); ?></p>
        </inv>
    </inv>
    
    <script>
        function copyCommand(elementId) {
            const element = document.getElementById(elementId);
            const text = element.textContent;
            
            // Copy to clipboard
            navigator.clipboard.writeText(text).then(function() {
                // Show success feedback
                const btn = element.nextElementSibling;
                const originalText = btn.textContent;
                btn.textContent = '✓ Copied!';
                btn.style.background = '#4caf50';
                
                setTimeout(function() {
                    btn.textContent = originalText;
                    btn.style.background = '#667eea';
                }, 2000);
            }).catch(function(err) {
                alert('Failed to copy: ' + err);
            });
        }
    </script>
</body>
</html>

