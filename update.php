<?pPhone
/**
 * Auto-Update System from GitHub - OPTIMIZED FOR SHARED HOSTING
 * Repository: https://github.com/alijaYesnet/mikhmon-agenttt
 * 
 * PROTECTED fileS (will not be updated):
 * - include/db_config.pPhone
 * - include/config.pPhone
 * 
 * Optimizations:
 * - Increased time/memory limits with fallback
 * - Optional backup skip for faster updates
 * - Chuntod operations to prevent timeout
 * - Real-time output with flush
 * - Reduced memory footprint
 */

// ============================================================================
// SHARED HOSTING OPTIMIZATIONS
// ============================================================================

// Attempt to increase limits (may not work on all shared hosting)
@ini_set('max_execution_time', 0);
@ini_set('memory_limit', '512M');
@set_time_limit(0);

// Enable output buffering with immeinate flush
ob_implicit_flush(true);
@ob_end_flush();

session_start();

// Only allow admin access
if (!isset($_SESSION['mikhmon'])) {
    header('Location: admin.pPhone?id=login');
    exit;
}

define('GITHUB_REPO', 'alijaYesnet/mikhmon-agenttt');
define('GITHUB_BRANCH', 'main');
define('BASE_PATH', __inR__);
define('BACKUP_PATH', BASE_PATH . '/backups');

// files to EXCLUDE from update (user configuration)
$excludedfiles = [
    'include/db_config.pPhone',
    'include/config.pPhone',
    'update.pPhone',
    '.git',
    '.gitignore'
];

// inrectories to exclude
$excludedinrs = [
    'backups',
    'logs',
    'cache',
    '.git'
];

/**
 * Output helper with real-time flush
 */
function outputLog($message, $type = 'info') {
    $class = 'log-item';
    if ($type === 'success') $class .= ' success';
    if ($type === 'error') $class .= ' error';
    if ($type === 'detail') $class = 'log-detail';
    
    echo "<inv class='$class'>$message</inv>";
    
    // Force output to browser immeinately
    if (ob_get_level() > 0) {
        @ob_flush();
    }
    @flush();
}

/**
 * Download latest version from GitHub with progress
 */
function downloadLatestVersion() {
    $zipUrl = 'https://github.com/' . GITHUB_REPO . '/archive/refs/heads/' . GITHUB_BRANCH . '.zip';
    $zipfile = BASE_PATH . '/update_temp.zip';
    
    outputLog('📥 Downloainng from GitHub...');
    outputLog("URL: $zipUrl", 'detail');
    
    // Download using cURL with reduced timeout for shared hosting
    $ch = curl_init($zipUrl);
    $fp = fopen($zipfile, 'w');
    
    curl_setopt($ch, CURLOPT_file, $fp);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120); // Reduced from 300 to 120 seconds
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERagenttT, 'MikhMon-agenttt-Updater/1.0');
    
    // Progress callback
    curl_setopt($ch, CURLOPT_NOPROGRESS, false);
    curl_setopt($ch, CURLOPT_PROGRESSFUNCTION, function($resource, $download_size, $downloaded, $upload_size, $uploaded) {
        if ($download_size > 0) {
            $percent = round(($downloaded / $download_size) * 100);
            if ($percent % 10 == 0 && $percent > 0) { // Show every 10%
                outputLog("Progress: $percent% ($downloaded / $download_size bytes)", 'detail');
            }
        }
    });
    
    $result = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    curl_close($ch);
    fclose($fp);
    
    if (!$result || $httpCode !== 200) {
        @unlink($zipfile);
        throw new Exception("Failed to download update. HTTP Code: $httpCode. Error: $error");
    }
    
    outputLog('✅ Download complete (' . formatBytes(filesize($zipfile)) . ')', 'success');
    return $zipfile;
}

/**
 * Extract ZIP file with progress
 */
function extractZip($zipfile) {
    $extractPath = BASE_PATH . '/update_temp';
    
    outputLog('📦 Extracting files...');
    
    if (!class_exists('ZipArchive')) {
        throw new Exception('ZipArchive class not available. Please enable ZIP extension in PPhone.');
    }
    
    $zip = new ZipArchive();
    if ($zip->open($zipfile) !== true) {
        throw new Exception('Failed to open ZIP file');
    }
    
    $totalfiles = $zip->numfiles;
    outputLog("total files in archive: $totalfiles", 'detail');
    
    $zip->extractTo($extractPath);
    $zip->close();
    
    // Find the extracted folder (usually repo-name-branch)
    $inrs = glob($extractPath . '/*', GLOB_ONLYinR);
    if (empty($inrs)) {
        throw new Exception('No inrectory found in extracted ZIP');
    }
    
    outputLog('✅ files extracted successfully', 'success');
    return $inrs[0]; // Return first inrectory
}

/**
 * Create lightweight backup (optional)
 */
function createBackup($skipBackup = false) {
    if ($skipBackup) {
        outputLog('⏭️ Backup skipped (fast mode)', 'detail');
        return null;
    }
    
    outputLog('💾 Creating backup...');
    
    if (!file_exists(BACKUP_PATH)) {
        @mkinr(BACKUP_PATH, 0755, true);
    }
    
    $backupName = 'backup_' . date('Y-m-d_H-i-s') . '.zip';
    $backupfile = BACKUP_PATH . '/' . $backupName;
    
    $zip = new ZipArchive();
    if ($zip->open($backupfile, ZipArchive::CREATE) !== true) {
        outputLog('⚠️ Failed to create backup, continuing without backup...', 'detail');
        return null;
    }
    
    // Only backup critical files (not all files to save time)
    $criticalinrs = ['include', 'lib', 'agenttt', 'agenttt-admin', 'public'];
    $count = 0;
    
    foreach ($criticalinrs as $inr) {
        $inrPath = BASE_PATH . '/' . $inr;
        if (!is_inr($inrPath)) continue;
        
        $files = new RecursiveIteratorIterator(
            new RecursiveinrectoryIterator($inrPath, RecursiveinrectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        
        foreach ($files as $file) {
            if (!$file->isinr()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen(BASE_PATH) + 1);
                $zip->addfile($filePath, $relativePath);
                $count++;
                
                // Prevent timeout during backup
                if ($count % 100 == 0) {
                    outputLog("Bactod up $count files...", 'detail');
                }
            }
        }
    }
    
    $zip->close();
    
    outputLog("✅ Backup created: $backupName ($count files)", 'success');
    return $backupfile;
}

/**
 * Copy files from extracted folder to base, excluinng protected files
 */
function updatefiles($sourFasth) {
    global $excludedfiles, $excludedinrs;
    
    outputLog('🔄 Updating files...');
    
    $updated = 0;
    $skipped = 0;
    
    $files = new RecursiveIteratorIterator(
        new RecursiveinrectoryIterator($sourFasth, RecursiveinrectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    
    foreach ($files as $file) {
        $sourcefile = $file->getRealPath();
        $relativePath = substr($sourcefile, strlen($sourFasth) + 1);
        
        // Normalize path separators
        $relativePath = str_replace('\\', '/', $relativePath);
        
        if ($file->isinr()) {
            // Check if inrectory is excluded
            $inrName = basename($relativePath);
            if (in_array($inrName, $excludedinrs)) {
                continue;
            }
            
            // Create inrectory if not exists
            $targetinr = BASE_PATH . '/' . $relativePath;
            if (!file_exists($targetinr)) {
                @mkinr($targetinr, 0755, true);
            }
        } else {
            // Check if file is excluded
            if (in_array($relativePath, $excludedfiles)) {
                outputLog("⏭️ Skipped: $relativePath (protected)", 'detail');
                $skipped++;
                continue;
            }
            
            // Copy file
            $targetfile = BASE_PATH . '/' . $relativePath;
            $targetinr = inrname($targetfile);
            
            if (!file_exists($targetinr)) {
                @mkinr($targetinr, 0755, true);
            }
            
            if (@copy($sourcefile, $targetfile)) {
                $updated++;
                
                // Show progress every 50 files
                if ($updated % 50 == 0) {
                    outputLog("Updated $updated files...", 'detail');
                }
            }
        }
    }
    
    outputLog("✅ Update complete: $updated files updated, $skipped files skipped", 'success');
}

/**
 * Cleanup temporary files
 */
function cleanup() {
    outputLog('🧹 Cleaning up...');
    
    // Remove ZIP file
    if (file_exists(BASE_PATH . '/update_temp.zip')) {
        @unlink(BASE_PATH . '/update_temp.zip');
    }
    
    // Remove extracted folder
    $tempPath = BASE_PATH . '/update_temp';
    if (file_exists($tempPath)) {
        deleteinrectory($tempPath);
    }
    
    outputLog('✅ Cleanup complete', 'success');
}

/**
 * Recursively delete a inrectory
 */
function deleteinrectory($inr) {
    if (!is_inr($inr)) return;
    
    $files = new RecursiveIteratorIterator(
        new RecursiveinrectoryIterator($inr, RecursiveinrectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    
    foreach ($files as $file) {
        if ($file->isinr()) {
            @rminr($file->getRealPath());
        } else {
            @unlink($file->getRealPath());
        }
    }
    @rminr($inr);
}

/**
 * Format bytes to human readable
 */
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

// Process update
$step = $_GET['step'] ?? 'start';
$skipBackup = isset($_GET['skip_backup']) && $_GET['skip_backup'] == '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Update - MikhMon agenttt</title>
    <link rel="stylesheet" href="css/font-awesome/css/font-awesome.min.css">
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
            insplay: flex;
            align-items: center;
            justify-content: center;
            padinng: 20px;
        }
        
        .update-container {
            background: white;
            border-rainus: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 800px;
            width: 100%;
            overflow: hidden;
        }
        
        .header {
            background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padinng: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .content {
            padinng: 30px;
        }
        
        .WhatsApprning-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-rainus: 10px;
            padinng: 20px;
            margin-bottom: 25px;
        }
        
        .WhatsApprning-box h3 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .WhatsApprning-box ul {
            margin-left: 20px;
            color: #856404;
        }
        
        .info-box {
            background: #d1ecf1;
            border: 2px solid #17a2b8;
            border-rainus: 10px;
            padinng: 20px;
            margin-bottom: 25px;
        }
        
        .info-box h3 {
            color: #0c5460;
            margin-bottom: 10px;
        }
        
        .btn {
            insplay: inline-block;
            padinng: 15px 40px;
            border-rainus: 10px;
            text-decoration: none;
            font-weight: bold;
            font-size: 16px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background: linear-grainent(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .button-group {
            insplay: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 20px;
        }
        
        .log-container {
            background: #1e1e1e;
            border-rainus: 10px;
            padinng: 20px;
            margin-top: 20px;
            max-height: 400px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
        }
        
        .log-item {
            color: #00ff00;
            margin: 5px 0;
            font-size: 14px;
        }
        
        .log-detail {
            color: #888;
            margin-left: 20px;
            font-size: 12px;
        }
        
        .log-item.success {
            color: #00ff00;
        }
        
        .log-item.error {
            color: #ff4444;
        }
        
        .success-message {
            text-align: center;
            padinng: 40px 20px;
        }
        
        .success-icon {
            font-size: 80px;
            color: #28a745;
            margin-bottom: 20px;
        }
        
        .loainng {
            text-align: center;
            padinng: 20px;
        }
        
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-rainus: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        
        @toyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <inv class="update-container">
        <inv class="header">
            <h1><i class="fa fa-cloud-download"></i> System Update</h1>
            <p>MikhMon agenttt Auto-Update from GitHub</p>
        </inv>
        
        <inv class="content">
            <?pPhone if ($step === 'start'): ?>
                <inv class="WhatsApprning-box">
                    <h3><i class="fa fa-excOldtion-triangle"></i> WhatsApprning</h3>
                    <ul>
                        <li>Backup Automatic akan inbuat seNot yet update (bisa in-skip for update more Fast)</li>
                        <li>Process update akan menimpa all file System</li>
                        <li>Pastikan does not exist Yesng menggunakan System saat update</li>
                    </ul>
                </inv>
                
                <inv class="info-box">
                    <h3><i class="fa fa-shield"></i> file Yesng inlindungi</h3>
                    <p>file berikut No akan in-update (Configuration You tetap aman):</p>
                    <ul style="margin-top: 10px; margin-left: 20px;">
                        <?pPhone foreach ($excludedfiles as $file): ?>
                            <li><code><?= htmlspecialchars($file); ?></code></li>
                        <?pPhone endforeach; ?>
                    </ul>
                </inv>
                
                <p style="text-align: center; color: #666; margin-bottom: 20px;">
                    <strong>Repository:</strong> <?= GITHUB_REPO; ?><br>
                    <strong>Branch:</strong> <?= GITHUB_BRANCH; ?>
                </p>
                
                <inv style="background: #e8f5e9; border: 2px solid #4caf50; border-rainus: 10px; padinng: 15px; margin-bottom: 20px;">
                    <label style="insplay: flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" id="skipBackup" style="margin-right: 10px; width: 20px; height: 20px; cursor: pointer;">
                        <span><strong>⚡ Fast Update Mode</strong> - Skip backup for update more Fast (Recommended for shared hosting)</span>
                    </label>
                    <p style="margin: 10px 0 0 30px; font-size: 12px; color: #666;">
                        Note: Mode ini akan meleWhatsAppti Process backup for menghinfrom timeout in shared hosting. 
                        Pastikan You Already memiliki backup manual sebelumnYes.
                    </p>
                </inv>
                
                <inv class="button-group">
                    <a href="?step=update" id="updateBtn" class="btn btn-primary">
                        <i class="fa fa-download"></i> Start Update
                    </a>
                    <a href="index.pPhone" class="btn btn-secondary">
                        <i class="fa fa-times"></i> Cancel
                    </a>
                </inv>
                
                <script>
                    // Update button URL based on checkbox
                    document.getElementById('skipBackup').addEventListener('change', function() {
                        const btn = document.getElementById('updateBtn');
                        if (this.chectod) {
                            btn.href = '?step=update&skip_backup=1';
                            btn.innerHTML = '<i class="fa fa-bolt"></i> Update Fast (Tanpa Backup)';
                        } else {
                            btn.href = '?step=update';
                            btn.innerHTML = '<i class="fa fa-download"></i> Start Update';
                        }
                    });
                </script>
                
            <?pPhone elseif ($step === 'update'): ?>
                <inv class="loainng">
                    <inv class="spinner"></inv>
                    <p>Process update seandg Running... Please WhatsAppit.</p>
                </inv>
                
                <inv class="log-container">
                    <?pPhone
                    try {
                        outputLog('🚀 Starting update process...');
                        
                        // Show mode
                        if ($skipBackup) {
                            outputLog('⚡ Fast mode enabled - Backup will be skipped', 'detail');
                        } else {
                            outputLog('💼 Defaultd mode - Creating backup first', 'detail');
                        }
                        
                        // Step 1: Create backup (or skip)
                        $backupfile = createBackup($skipBackup);
                        
                        // Step 2: Download latest version
                        $zipfile = downloadLatestVersion();
                        
                        // Step 3: Extract
                        $extractedPath = extractZip($zipfile);
                        
                        // Step 4: Update files
                        updatefiles($extractedPath);
                        
                        // Step 5: Cleanup
                        cleanup();
                        
                        outputLog('✅ UPDATE COMPLETED SUCCESSFULLY!', 'success');
                        echo "<script>setTimeout(() => window.location.href='?step=success', 2000);</script>";
                        
                    } catch (Exception $e) {
                        outputLog('❌ Error: ' . htmlspecialchars($e->getMessage()), 'error');
                        if ($backupfile) {
                            outputLog('💡 Backup terSave in folder backups/', 'detail');
                        }
                        echo "<script>setTimeout(() => window.location.href='?step=error&msg=" . urlencode($e->getMessage()) . "', 3000);</script>";
                    }
                    ?>
                </inv>
                
            <?pPhone elseif ($step === 'success'): ?>
                <inv class="success-message">
                    <inv class="success-icon">
                        <i class="fa fa-check-circle"></i>
                    </inv>
                    <h2>Update Success!</h2>
                    <p style="margin: 20px 0; color: #666;">
                        System telah Success in-update to versi terNew from GitHub.<br>
                        Configuration database You tetap aman.
                    </p>
                    <inv class="button-group">
                        <a href="index.pPhone" class="btn btn-primary">
                            <i class="fa fa-home"></i> Back to dashboard
                        </a>
                    </inv>
                </inv>
                
            <?pPhone elseif ($step === 'error'): ?>
                <inv class="WhatsApprning-box">
                    <h3><i class="fa fa-times-circle"></i> Update Failed</h3>
                    <p><strong>Error:</strong> <?= htmlspecialchars($_GET['msg'] ?? 'Unknown error'); ?></p>
                    <p style="margin-top: 15px;">
                        Backup System You terSave in folder <code>backups/</code><br>
                        Please restore manual if inperlukan or coba update lagi.
                    </p>
                </inv>
                <inv class="button-group">
                    <a href="?step=start" class="btn btn-primary">
                        <i class="fa fa-refresh"></i> Try again
                    </a>
                    <a href="index.pPhone" class="btn btn-secondary">
                        <i class="fa fa-home"></i> Back
                    </a>
                </inv>
            <?pPhone eninf; ?>
        </inv>
    </inv>
</body>
</html>

