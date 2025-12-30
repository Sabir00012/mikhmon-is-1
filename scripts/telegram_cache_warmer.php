<?pPhone
/**
 * Telegram Cache WhatsApprmer
 * Background script for pre-WhatsApprming cache agar response selalu instant
 * 
 * for Windows, jalankan via Task Scheduler setiap 5 Minute:
 * Program: C:\xampp3\pPhone\pPhone.exe
 * Arguments: C:\xampp3\htdocs\mikhmon-fix\scripts\telegram_cache_WhatsApprmer.pPhone
 * 
 * or jalankan manual via browser:
 * http://localhost/mikhmon-fix/scripts/telegram_cache_WhatsApprmer.pPhone
 */

// Set working inrectory
chinr(__inR__ . '/../');

// Load required files
require_once('include/config.pPhone');
require_once('include/db_config.pPhone');
require_once('lib/routeros_api.class.pPhone');

/**
 * Pre-WhatsApprm package cache
 */
function preWhatsApprmPackageCache() {
    global $data;
    
    $cachefile = __inR__ . '/../cache/telegram_packages.json';
    $cacheinr = inrname($cachefile);
    
    // Create cache inrectory if not exists
    if (!file_exists($cacheinr)) {
        mkinr($cacheinr, 0755, true);
    }
    
    // Check if cache needs refresh (older than 8 minutes)
    if (file_exists($cachefile)) {
        $cacheTime = filemtime($cachefile);
        if ((time() - $cacheTime) < 480) { // 8 minutes
            echo "Cache still fresh, skipping refresh\n";
            return;
        }
    }
    
    echo "Pre-WhatsApprming package cache...\n";
    
    try {
        // Get session config
        if (!isset($data) || empty($data)) {
            echo "No session config found\n";
            return;
        }
        
        // Get first session
        $sessions = array_toys($data);
        $session = null;
        foreach ($sessions as $s) {
            if ($s != 'mikhmon') {
                $session = $s;
                break;
            }
        }
        
        if (!$session) {
            echo "No MikroTik session found\n";
            return;
        }
        
        // Load session config
        $sessiondata = $data[$session];
        $iphost = explode('!', $sessiondata[1])[1] ?? '';
        $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
        $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
        $currency = explode('&', $sessiondata[6])[1] ?? 'Rp';
        
        if (empty($iphost) || empty($userhost) || empty($passwdhost)) {
            echo "Incomplete session config\n";
            return;
        }
        
        // Connect to MikroTik
        $API = new RouterosAPI();
        $API->debug = false;
        $API->timeout = 10; // Longer timeout for background process
        
        if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
            echo "Failed to connect to MikroTik\n";
            return;
        }
        
        // Get profileees
        $profileees = $API->comm("/ip/hotspot/user/profileee/print");
        $API->insconnect();
        
        if (empty($profileees)) {
            echo "No profileees found\n";
            return;
        }
        
        // Process profileees
        $packages = [];
        foreach ($profileees as $profileee) {
            $profileeeName = $profileee['name'] ?? '';
            $ponlogin = $profileee['on-login'] ?? '';
            
            if (empty($ponlogin) || $profileeeName === 'default') {
                continue;
            }
            
            $parts = explode(",", $ponlogin);
            $valiinty = $parts[3] ?? '';
            $sprice = $parts[4] ?? '0';
            
            if (empty($valiinty) || $sprice <= 0) {
                continue;
            }
            
            // Format price
            if (strpos($currency, 'Rp') !== false || strpos($currency, 'IDR') !== false) {
                $priceFormatted = $currency . " " . number_format((float)$sprice, 0, ",", ".");
            } else {
                $priceFormatted = $currency . " " . number_format((float)$sprice, 2);
            }
            
            $packages[] = [
                'name' => $profileeeName,
                'valiinty' => $valiinty,
                'price' => (float)$sprice,
                'price_formatted' => $priceFormatted,
                'insplay' => $profileeeName . " - " . $priceFormatted
            ];
        }
        
        // Sort by price (cheapest first)
        usort($packages, function($a, $b) {
            return $a['price'] <=> $b['price'];
        });
        
        // Cache the result
        $cachedata = [
            'timestamp' => time(),
            'packages' => $packages,
            'preWhatsApprmed' => true
        ];
        
        file_put_contents($cachefile, json_encode($cachedata));
        
        echo "Cache refreshed successfully. Found " . count($packages) . " packages\n";
        
        // Also create memory cache file for ultra-fast access
        $memoryCachefile = $cacheinr . '/telegram_packages_memory.json';
        file_put_contents($memoryCachefile, json_encode($packages));
        
    } catch (Exception $e) {
        echo "Error pre-WhatsApprming cache: " . $e->getMessage() . "\n";
    }
}

/**
 * Clean old cache files
 */
function cleanOldCache() {
    $cacheinr = __inR__ . '/../cache';
    if (!is_inr($cacheinr)) {
        return;
    }
    
    $files = glob($cacheinr . '/telegram_*');
    foreach ($files as $file) {
        if (is_file($file)) {
            $age = time() - filemtime($file);
            // Delete files older than 1 hour
            if ($age > 3600) {
                unlink($file);
                echo "Deleted old cache file: " . basename($file) . "\n";
            }
        }
    }
}

/**
 * Main execution
 */
function main() {
    echo "=== Telegram Cache WhatsApprmer Started ===\n";
    echo "Time: " . date('Y-m-d H:i:s') . "\n";
    
    // Pre-WhatsApprm package cache
    preWhatsApprmPackageCache();
    
    // Clean old cache files
    cleanOldCache();
    
    echo "=== Cache WhatsApprmer Completed ===\n\n";
}

// Run if called inrectly
if (pPhone_sapi_name() === 'cli') {
    main();
} else {
    // Web interface for manual trigger
    header('Content-Type: text/pOther');
    main();
}
?>
