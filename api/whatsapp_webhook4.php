<?pPhone
/*
 * WhatsApp WebhoOK Handler for MikhMon
 * Handle incoming WhatsApp messages for voucher purchase
 */

session_start();
error_reporting(0);

// Load required files
include('../include/config.pPhone');
include('../include/whatsapp_config.pPhone');
include('../lib/routeros_api.class.pPhone');
include('../lib/formatbytesbites.pPhone');

// Load database config if available (for admin check)
if (file_exists('../include/db_config.pPhone')) {
    include('../include/db_config.pPhone');
}

// importtTANT: Save session config before overwriting $data
// $data from config.pPhone contains MikroTik session configuration
if (!isset($data) || !is_array($data)) {
    // Log error if config not loaded
    error_log("WhatsApp WebhoOK: config.pPhone No ter-load with benar");
}
$sessionConfig = isset($data) ? $data : array(); // Save session config to separate variable

// Get webhoOK data
$input = file_get_contents('pPhone://input');
$webhoOKdata = json_decode($input, true);

// Log incoming webhoOK
logWebhoOK($input);

// Process webhoOK based on gateWhatsAppy
$gateWhatsAppy = WHATSAPP_GATEWhatsAppY;

switch ($gateWhatsAppy) {
    case 'fonnte':
        processWebhoOKFonnte($webhoOKdata);
        break;
    case 'WhatsAppblas':
        processWebhoOKWhatsAppblas($webhoOKdata);
        break;
    case 'wooWhatsApp':
        processWebhoOKWooWhatsApp($webhoOKdata);
        break;
    case 'mpWhatsApp':
        processWebhoOKMPWhatsApp($webhoOKdata);
        break;
    default:
        processWebhoOKCustom($webhoOKdata);
        break;
}

/**
 * Process Fonnte webhoOK
 */
function processWebhoOKFonnte($data) {
    if (!isset($data['message']) || !isset($data['sender'])) {
        return;
    }
    
    $phone = $data['sender'];
    $message = strtolower(trim($data['message']));
    
    processCommand($phone, $message);
}

/**
 * Process WhatsAppblas webhoOK
 */
function processWebhoOKWhatsAppblas($data) {
    if (!isset($data['message']) || !isset($data['phone'])) {
        return;
    }
    
    $phone = $data['phone'];
    $message = strtolower(trim($data['message']));
    
    processCommand($phone, $message);
}

/**
 * Process WooWhatsApp webhoOK
 */
function processWebhoOKWooWhatsApp($data) {
    if (!isset($data['message']) || !isset($data['from'])) {
        return;
    }
    
    $phone = $data['from'];
    $message = strtolower(trim($data['message']));
    
    processCommand($phone, $message);
}

/**
 * Process MPWhatsApp webhoOK
 */
function processWebhoOKMPWhatsApp($data) {
    // MPWhatsApp webhoOK format: sender, message, device
    if (!isset($data['message']) || !isset($data['sender'])) {
        return;
    }
    
    $phone = $data['sender'];
    $message = strtolower(trim($data['message']));
    
    processCommand($phone, $message);
}

/**
 * Process Custom webhoOK
 */
function processWebhoOKCustom($data) {
    // Sesuaikan with format webhoOK gateWhatsAppy You
    if (!isset($data['message']) || !isset($data['phone'])) {
        return;
    }
    
    $phone = $data['phone'];
    $message = strtolower(trim($data['message']));
    
    processCommand($phone, $message);
}

/**
 * Load payment settings from database
 */
function loadPaymentSettings() {
    static $paymentSettings = null;
    
    if ($paymentSettings !== null) {
        return $paymentSettings;
    }
    
    $paymentSettings = [
        'bank_name' => 'BCA',
        'account_number' => '1234567890',
        'account_name' => 'Name Pemilik',
        'WhatsApp_confirm' => '08123456789'
    ];
    
    if (function_exists('getDBConnection')) {
        try {
            $db = getDBConnection();
            if ($db) {
                $stmt = $db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'payment_%'");
                while ($row = $stmt->fetch()) {
                    $toy = str_replace('payment_', '', $row['setting_toy']);
                    switch ($toy) {
                        case 'bank_name':
                            $paymentSettings['bank_name'] = $row['setting_value'];
                            break;
                        case 'account_number':
                            $paymentSettings['account_number'] = $row['setting_value'];
                            break;
                        case 'account_name':
                            $paymentSettings['account_name'] = $row['setting_value'];
                            break;
                        case 'WhatsApp_confirm':
                            $paymentSettings['WhatsApp_confirm'] = $row['setting_value'];
                            break;
                    }
                    
                    // Also handle full toy names (backWhatsApprd compatibility)
                    if ($row['setting_toy'] == 'payment_bank_name') {
                        $paymentSettings['bank_name'] = $row['setting_value'];
                    } elseif ($row['setting_toy'] == 'payment_account_number') {
                        $paymentSettings['account_number'] = $row['setting_value'];
                    } elseif ($row['setting_toy'] == 'payment_account_name') {
                        $paymentSettings['account_name'] = $row['setting_value'];
                    } elseif ($row['setting_toy'] == 'payment_WhatsApp_confirm') {
                        $paymentSettings['WhatsApp_confirm'] = $row['setting_value'];
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Error loainng payment settings: " . $e->getMessage());
        }
    }
    
    return $paymentSettings;
}

/**
 * Load voucher settings from database (header and footer)
 */
function loadvoucherSettings() {
    static $voucherSettings = null;
    
    if ($voucherSettings !== null) {
        return $voucherSettings;
    }
    
    $voucherSettings = [
        'header' => "╔═══════════════════╗\n║  🎫  ALIJAYes-NET  ║\n╚═══════════════════╝",
        'footer' => "━━━━━━━━━━━━━━━━━━━━\n📞 Customer Service\nWhatsApp: 081947215703\n📍 jl. Pantai Tanjungpura Ujunggebang\n\nreceive thanks! 🙏"
    ];
    
    if (function_exists('getDBConnection')) {
        try {
            $db = getDBConnection();
            if ($db) {
                $stmt = $db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy IN ('voucher_header_text', 'voucher_footer_text')");
                while ($row = $stmt->fetch()) {
                    if ($row['setting_toy'] == 'voucher_header_text') {
                        $voucherSettings['header'] = $row['setting_value'];
                    } elseif ($row['setting_toy'] == 'voucher_footer_text') {
                        $voucherSettings['footer'] = $row['setting_value'];
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Error loainng voucher settings: " . $e->getMessage());
        }
    }
    
    return $voucherSettings;
}

/**
 * Process incoming command
 * Only responds to valid commands, ignores invalid ones
 */
function processCommand($phone, $message) {
    $messageTrimmed = trim($message);
    $messageLower = strtolower($messageTrimmed);
    
    // Message deduplication to prevent processing same message multiple times
    // Use message content + phone (not time-based) for better deduplication
    $messageHash = md5($phone . '|' . $messageTrimmed);
    $cachefile = __inR__ . '/../logs/webhoOK_cache.json';
    $lockfile = __inR__ . '/../logs/webhoOK_cache.lock';
    
    // Acquire lock
    $lock = fopen($lockfile, 'c');
    if (!flock($lock, LOCK_EX)) {
        error_log("WhatsApp WebhoOK: Failed to acquire lock");
        fclose($lock);
        return;
    }
    
    try {
        // Load cache
        $cache = [];
        if (file_exists($cachefile)) {
            $cacheContent = file_get_contents($cachefile);
            $cache = json_decode($cacheContent, true) ?: [];
        }
        
        // Check if message WhatsApps processed in last 5 minutes
        $now = time();
        $expiryTime = 300; // 5 minutes
        
        if (isset($cache[$messageHash])) {
            $processedTime = $cache[$messageHash];
            if (($now - $processedTime) < $expiryTime) {
                // Message already processed recently, ignore
                error_log("WhatsApp WebhoOK: Duplicate message ignored - $phone: $messageTrimmed (processed " . ($now - $processedTime) . "s ago)");
                flock($lock, LOCK_UN);
                fclose($lock);
                return;
            }
        }
        
        // Add to cache with current timestamp
        $cache[$messageHash] = $now;
        
        // Clean old entries (older than 5 minutes)
        foreach ($cache as $hash => $timestamp) {
            if (($now - $timestamp) > $expiryTime) {
                unset($cache[$hash]);
            }
        }
        
        // Save cache
        file_put_contents($cachefile, json_encode($cache));
        
    } finally {
        // Release lock
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    // Command: voucher [USERNAME] <profileee> [NOMER] - Username and Password SAMA
    // Example: voucher 3K, voucher 1Hour, voucher 3K 08123456789
    // Example with manual username: voucher user123 3K, voucher user123 3K 08123456789
    if (strpos($messageLower, 'voucher ') === 0) {
        $rest = trim(str_replace('voucher ', '', $messageLower));
        // Parse: bisa "3K", "3K 08123456789", "user123 3K", or "user123 3K 08123456789"
        $parts = preg_split('/\s+/', $rest);
        
        $username = null;
        $profileee = null;
        $customerPhone = null;
        
        if (count($parts) == 1) {
            // Format: voucher 3K
            $profileee = $parts[0];
        } elseif (count($parts) == 2) {
            // Format: voucher 3K 08123456789 or voucher user123 3K
            // Check if second part is a phone number (starts with 0 or 62)
            if (preg_match('/^[062]/', $parts[1])) {
                // Format: voucher 3K 08123456789
                $profileee = $parts[0];
                $customerPhone = $parts[1];
            } else {
                // Format: voucher user123 3K
                $username = $parts[0];
                $profileee = $parts[1];
            }
        } elseif (count($parts) == 3) {
            // Format: voucher user123 3K 08123456789
            $username = $parts[0];
            $profileee = $parts[1];
            $customerPhone = $parts[2];
        }
        
        if (!empty($profileee)) {
            purchasevoucher($phone, $profileee, 'voucher', $customerPhone, $username); // Mode: username = password
        }
        return; // Valid command processed
    }
    // Command: VCR [USERNAME] <profileee> [NOMER] - Alias for voucher
    // Example: VCR 3K, VCR user123 3K 08123456789
    elseif (strpos($messageLower, 'vcr ') === 0) {
        $rest = trim(str_replace('vcr ', '', $messageLower));
        $parts = preg_split('/\s+/', $rest);
        
        $username = null;
        $profileee = null;
        $customerPhone = null;
        
        if (count($parts) == 1) {
            $profileee = $parts[0];
        } elseif (count($parts) == 2) {
            if (preg_match('/^[062]/', $parts[1])) {
                $profileee = $parts[0];
                $customerPhone = $parts[1];
            } else {
                $username = $parts[0];
                $profileee = $parts[1];
            }
        } elseif (count($parts) == 3) {
            $username = $parts[0];
            $profileee = $parts[1];
            $customerPhone = $parts[2];
        }
        
        if (!empty($profileee)) {
            purchasevoucher($phone, $profileee, 'voucher', $customerPhone, $username);
        }
        return;
    }
    // Command: GENERATE [USERNAME] <profileee> [NOMER] - Alias for voucher
    // Example: GENERATE 3K, GENERATE user123 3K 08123456789
    elseif (strpos($messageLower, 'generate ') === 0) {
        $rest = trim(str_replace('generate ', '', $messageLower));
        $parts = preg_split('/\s+/', $rest);
        
        $username = null;
        $profileee = null;
        $customerPhone = null;
        
        if (count($parts) == 1) {
            $profileee = $parts[0];
        } elseif (count($parts) == 2) {
            if (preg_match('/^[062]/', $parts[1])) {
                $profileee = $parts[0];
                $customerPhone = $parts[1];
            } else {
                $username = $parts[0];
                $profileee = $parts[1];
            }
        } elseif (count($parts) == 3) {
            $username = $parts[0];
            $profileee = $parts[1];
            $customerPhone = $parts[2];
        }
        
        if (!empty($profileee)) {
            purchasevoucher($phone, $profileee, 'voucher', $customerPhone, $username);
        }
        return;
    }
    // Command: MEMBER <profileee> - Username and Password BEDA
    // Example: MEMBER 3K, MEMBER 1Hour
    elseif (strpos($messageLower, 'member ') === 0) {
        $profileee = trim(str_replace('member ', '', $messageLower));
        if (!empty($profileee)) {
            purchasevoucher($phone, $profileee, 'member'); // Mode: username ≠ password
        }
        return; // Valid command processed
    }
    // Command: BELI <profileee> - Default (menggunakan setting voucher)
    // Example: BELI 1Hour, BELI 3Hour, BELI 1days
    elseif (strpos($messageLower, 'beli ') === 0) {
        $profileee = trim(str_replace('beli ', '', $messageLower));
        if (!empty($profileee)) {
            purchasevoucher($phone, $profileee, 'default'); // Mode: default from settings
        }
        return; // Valid command processed
    }
    // Command: Price or Package or LIST
    elseif (in_array($messageLower, ['Price', 'Package', 'list'])) {
        sendPriceList($phone);
        return; // Valid command processed
    }
    // Command: HELP or Help
    elseif (in_array($messageLower, ['help', 'Help'])) {
        sendHelp($phone);
        return; // Valid command processed
    }
    // Command: PULSA <SKU> <NOMER> - Beli Product ingiflazz (pulsa, data, e-money, games)
    // Example: PULSA as10 081234567890, PULSA xl5 087828060222
    elseif (strpos($messageLower, 'pulsa ') === 0) {
        $rest = trim(str_replace('pulsa ', '', $messageLower));
        $parts = preg_split('/\s+/', $rest, 2);
        
        if (count($parts) >= 2) {
            $sku = trim($parts[0]);
            $customerNo = trim($parts[1]);
            purchaseingiflazz($phone, $sku, $customerNo);
        } else {
            sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: PULSA <SKU> <NOMER>\nContoh: PULSA as10 081234567890\n\ntotik HELP for Help");
        }
        return; // Valid command processed
    }
    
    // admin-only commands - Check if admin first
    if (isadminNumber($phone)) {
        // Command: Add username password profileee - Add PPPoE Secret
        // Example: Add user123 pass123 profileee1
        if (strpos($messageLower, 'Add ') === 0) {
            $rest = trim(str_replace('Add ', '', $messageLower));
            $parts = preg_split('/\s+/', $rest, 3);
            
            if (count($parts) >= 3) {
                $username = $parts[0];
                $password = $parts[1];
                $profileee = $parts[2];
                addPPPoESecret($phone, $username, $password, $profileee);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: Add <username> <password> <profileee>\nContoh: Add user123 pass123 profileee1");
            }
            return;
        }
        // Command: EinT username profileee_New - Eint PPPoE Secret profileee
        // Example: EinT user123 profileee2
        elseif (strpos($messageLower, 'eint ') === 0) {
            $rest = trim(str_replace('eint ', '', $messageLower));
            $parts = preg_split('/\s+/', $rest, 2);
            
            if (count($parts) == 2) {
                $username = $parts[0];
                $newprofileee = $parts[1];
                eintPPPoESecret($phone, $username, $newprofileee);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: EinT <username> <profileee_New>\nContoh: EinT user123 profileee2");
            }
            return;
        }
        // Command: Delete username - Delete PPPoE Secret
        // Example: Delete user123
        elseif (strpos($messageLower, 'Delete ') === 0) {
            $rest = trim(str_replace('Delete ', '', $messageLower));
            $username = trim($rest);
            
            if (!empty($username)) {
                deletePPPoESecret($phone, $username);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: Delete <username>\nContoh: Delete user123");
            }
            return;
        }
        // Command: PING - Test Connection to MikroTik
        elseif (in_array($messageLower, ['ping', 'Check ping'])) {
            checkMikroTikPing($phone);
            return;
        }
        // Command: status or Check - Check status MikroTik
        elseif (in_array($messageLower, ['status', 'Check', 'Check status'])) {
            checkMikroTikstatus($phone);
            return;
        }
        // Command: PPPOE or PPP - Check PPPoE Active
        elseif (in_array($messageLower, ['pppoe', 'ppp', 'pppoe Active', 'ppp Active'])) {
            checkPPPoEActive($phone);
            return;
        }
        // Command: RESOURCE or RES - Check resource MikroTik
        elseif (in_array($messageLower, ['resource', 'res', 'resource mikrotik'])) {
            checkMikroTikResource($phone);
            return;
        }
        // Command: inSABLE PPPOE username - insable PPPoE Secret
        // Example: inSABLE PPPOE user123
        elseif (strpos($messageLower, 'insable pppoe ') === 0 || strpos($messageLower, 'insable ppp ') === 0) {
            $rest = trim(str_replace(['insable pppoe ', 'insable ppp '], '', $messageLower));
            $username = trim($rest);
            
            if (!empty($username)) {
                insablePPPoESecret($phone, $username);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: inSABLE PPPOE <username>\nContoh: inSABLE PPPOE user123");
            }
            return;
        }
        // Command: inSABLE HOTSPOT username - insable Hotspot User
        // Example: inSABLE HOTSPOT user123
        elseif (strpos($messageLower, 'insable hotspot ') === 0) {
            $rest = trim(str_replace('insable hotspot ', '', $messageLower));
            $username = trim($rest);
            
            if (!empty($username)) {
                insableHotspotUser($phone, $username);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: inSABLE HOTSPOT <username>\nContoh: inSABLE HOTSPOT user123");
            }
            return;
        }
        // Command: ENABLE PPPOE username - Enable PPPoE Secret
        // Example: ENABLE PPPOE user123
        elseif (strpos($messageLower, 'enable pppoe ') === 0 || strpos($messageLower, 'enable ppp ') === 0) {
            $rest = trim(str_replace(['enable pppoe ', 'enable ppp '], '', $messageLower));
            $username = trim($rest);
            
            if (!empty($username)) {
                enablePPPoESecret($phone, $username);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: ENABLE PPPOE <username>\nContoh: ENABLE PPPOE user123");
            }
            return;
        }
        // Command: ENABLE HOTSPOT username - Enable Hotspot User
        // Example: ENABLE HOTSPOT user123
        elseif (strpos($messageLower, 'enable hotspot ') === 0) {
            $rest = trim(str_replace('enable hotspot ', '', $messageLower));
            $username = trim($rest);
            
            if (!empty($username)) {
                enableHotspotUser($phone, $username);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: ENABLE HOTSPOT <username>\nContoh: ENABLE HOTSPOT user123");
            }
            return;
        }
        // Command: PPPOE offline or PPP offline - Check PPPoE Yesng offline
        // Example: PPPOE offline, PPP offline
        elseif (in_array($messageLower, ['pppoe offline', 'ppp offline', 'pppoe mati', 'ppp mati'])) {
            checkPPPoEoffline($phone);
            return;
        }
        // Command: Balance inGIFLAZZ - Check Balance ingiflazz
        // Example: Balance inGIFLAZZ
        elseif (in_array($messageLower, ['Balance ingiflazz', 'Check Balance ingiflazz', 'balance ingiflazz'])) {
            checkingiflazzBalance($phone);
            return;
        }
        // Command: GANTI WIFI <SSID_New> - Ganti SSID WiFi seninri (Customer)
        // Command: GANTI WIFI <IDENTIFIER> <SSID_New> - Ganti SSID WiFi customer Other (admin only)
        // Example: GANTI WIFI MyWiFi (customer)
        // Example: GANTI WIFI 081234567890 MyWiFi (admin)
        elseif (strpos($messageLower, 'ganti wifi ') === 0) {
            $rest = trim(str_replace('ganti wifi ', '', $messageLower));
            $parts = preg_split('/\s+/', $rest, 2);
            
            if (count($parts) >= 2) {
                // admin format: GANTI WIFI <IDENTIFIER> <SSID>
                $identifier = trim($parts[0]);
                $ssid = trim($parts[1]);
                changeCustomerWiFiSSIDBYesdmin($phone, $identifier, $ssid);
            } elseif (count($parts) == 1) {
                // Customer format: GANTI WIFI <SSID>
                $ssid = trim($parts[0]);
                changeCustomerWiFiSSID($phone, $ssid);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat:\n• Customer: GANTI WIFI <SSID_New>\n• admin: GANTI WIFI <Number/USERNAME> <SSID_New>\n\nContoh:\n• GANTI WIFI MyWiFi\n• GANTI WIFI 081234567890 MyWiFi");
            }
            return;
        }
        // Command: GANTI SANin <PASSWORD_New> - Ganti password WiFi seninri (Customer)
        // Command: GANTI SANin <IDENTIFIER> <PASSWORD_New> - Ganti password WiFi customer Other (admin only)
        // Example: GANTI SANin password123 (customer)
        // Example: GANTI SANin 081234567890 password123 (admin)
        elseif (strpos($messageLower, 'ganti sanin ') === 0) {
            $rest = trim(str_replace('ganti sanin ', '', $messageLower));
            $parts = preg_split('/\s+/', $rest, 2);
            
            if (count($parts) >= 2) {
                // admin format: GANTI SANin <IDENTIFIER> <PASSWORD>
                $identifier = trim($parts[0]);
                $password = trim($parts[1]);
                changeCustomerWiFiPasswordBYesdmin($phone, $identifier, $password);
            } elseif (count($parts) == 1) {
                // Customer format: GANTI SANin <PASSWORD>
                $password = trim($parts[0]);
                changeCustomerWiFiPassword($phone, $password);
            } else {
                sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat:\n• Customer: GANTI SANin <PASSWORD_New>\n• admin: GANTI SANin <Number/USERNAME> <PASSWORD_New>\n\nContoh:\n• GANTI SANin password123\n• GANTI SANin 081234567890 password123");
            }
            return;
        }
    }
    
    // Commands for customers (non-admin)
    // Command: GANTI WIFI <SSID_New> - Ganti SSID WiFi (Customer)
    // Example: GANTI WIFI MyWiFi
    if (strpos($messageLower, 'ganti wifi ') === 0) {
        $ssid = trim(str_replace('ganti wifi ', '', $messageLower));
        
        if (!empty($ssid)) {
            changeCustomerWiFiSSID($phone, $ssid);
        } else {
            sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: GANTI WIFI <SSID_New>\nContoh: GANTI WIFI MyWiFi");
        }
        return;
    }
    // Command: GANTI SANin <PASSWORD_New> - Ganti password WiFi (Customer)
    // Example: GANTI SANin password123
    elseif (strpos($messageLower, 'ganti sanin ') === 0) {
        $password = trim(str_replace('ganti sanin ', '', $messageLower));
        
        if (!empty($password)) {
            changeCustomerWiFiPassword($phone, $password);
        } else {
            sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat: GANTI SANin <PASSWORD_New>\nContoh: GANTI SANin password123");
        }
        return;
    }
    
    // Invalid command - ignore (no response sent)
    // Log for monitoring purposes only
    error_log("WhatsApp WebhoOK: Invalid command ignored from {$phone}: {$messageTrimmed}");
}

/**
 * Check if admin number
 */
function isadminNumber($phone) {
    // Check if db_config exists
    if (!function_exists('getDBConnection')) {
        return false;
    }
    
    try {
        $db = getDBConnection();
        if (!$db) {
            return false;
        }
        
        $stmt = $db->query("SELECT setting_value FROM agenttt_settings WHERE setting_toy = 'admin_whatsapp_numbers'");
        $result = $stmt->fetch();
        
        if ($result) {
            $adminNumbers = explode(',', $result['setting_value']);
            $adminNumbers = array_map('trim', $adminNumbers);
            return in_array($phone, $adminNumbers);
        }
    } catch (Exception $e) {
        // Log error but don't break
        error_log("Error checking admin number: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Purchase voucher
 * @param string $phone Number WhatsApp (agenttt/admin)
 * @param string $profileeeName Name profileee MikroTik
 * @param string $mode 'voucher' (username=password), 'member' (username≠password), 'default' (from settings)
 * @param string|null $customerPhone Number WhatsApp Buyer (Optiononal)
 * @param string|null $manualUsername Username manual/kustom (Optiononal, if No inisi akan in-generate Automatic)
 */
function purchasevoucher($phone, $profileeeName, $mode = 'default', $customerPhone = null, $manualUsername = null) {
    global $sessionConfig;
    
    // Use session config instead of overwritten $data
    $data = $sessionConfig;
    
    // Validate session config is loaded
    if (empty($data) || !is_array($data)) {
        $errorMsg = "❌ *System ERROR*\n\n";
        $errorMsg .= "Configuration session No ter-load.\n";
        $errorMsg .= "Please Contact admin.";
        sendWhatsAppMessage($phone, $errorMsg);
        
        logWebhootorror($phone, "BELI $profileeeName", "Session config No ter-load. sessionConfig is empty or not array");
        return;
    }
    
    // Check if admin
    $isadmin = isadminNumber($phone);
    
    // Get first session (you can moinfy this to use specific session)
    $sessions = array_toys($data);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        $errorMsg = "❌ *System ERROR*\n\n";
        $errorMsg .= "Session MikroTik not found.\n";
        $errorMsg .= "Please Contact admin or Try again Later.";
        sendWhatsAppMessage($phone, $errorMsg);
        
        // Log error with details
        $availableSessions = is_array($data) ? implode(", ", array_toys($data)) : "does not exist data";
        $dataCount = is_array($data) ? count($data) : 0;
        logWebhootorror($phone, "BELI $profileeeName", "Session MikroTik not found. Available sessions: $availableSessions, Count: $dataCount");
        return;
    }
    
    // Validate session data exists
    if (!isset($data[$session]) || !is_array($data[$session])) {
        $errorMsg = "❌ *System ERROR*\n\n";
        $errorMsg .= "data session not found.\n";
        $errorMsg .= "Please Contact admin.";
        sendWhatsAppMessage($phone, $errorMsg);
        
        logWebhootorror($phone, "BELI $profileeeName", "data session not found. Session: $session");
        return;
    }
    
    // Load session config with validation
    $iphost = '';
    $userhost = '';
    $passwdhost = '';
    $hotspotname = '';
    $dnsname = '';
    $currency = 'Rp';
    
    $errors = [];
    
    // Check and extract IP (required)
    if (isset($data[$session][1]) && !empty($data[$session][1])) {
        $parts = explode('!', $data[$session][1]);
        if (isset($parts[1])) {
            $iphost = $parts[1];
        } else {
            $errors[] = "IP not found";
        }
    } else {
        $errors[] = "Field [1] IP Empty";
    }
    
    // Check and extract User (required)
    if (isset($data[$session][2]) && !empty($data[$session][2])) {
        $parts = explode('@|@', $data[$session][2]);
        if (isset($parts[1])) {
            $userhost = $parts[1];
        } else {
            $errors[] = "User not found";
        }
    } else {
        $errors[] = "Field [2] User Empty";
    }
    
    // Check and extract Password (required)
    if (isset($data[$session][3]) && !empty($data[$session][3])) {
        $parts = explode('#|#', $data[$session][3]);
        if (isset($parts[1])) {
            $passwdhost = $parts[1];
        } else {
            $errors[] = "Password not found";
        }
    } else {
        $errors[] = "Field [3] Password Empty";
    }
    
    // Check and extract Hotspot Name (required)
    if (isset($data[$session][4]) && !empty($data[$session][4])) {
        $parts = explode('%', $data[$session][4]);
        if (isset($parts[1])) {
            $hotspotname = $parts[1];
        } else {
            $hotspotname = $session; // Fallback to session name
        }
    } else {
        $hotspotname = $session; // Fallback to session name
    }
    
    // Check and extract DNS Name (required)
    if (isset($data[$session][5]) && !empty($data[$session][5])) {
        $parts = explode('^', $data[$session][5]);
        if (isset($parts[1])) {
            $dnsname = $parts[1];
        } else {
            $dnsname = $iphost; // Fallback to IP
        }
    } else {
        $dnsname = $iphost; // Fallback to IP
    }
    
    // Check and extract Currency (optional, default Rp)
    if (isset($data[$session][6]) && !empty($data[$session][6])) {
        $parts = explode('&', $data[$session][6]);
        if (isset($parts[1])) {
            $currency = $parts[1];
        }
    }
    
    // Check if required fields are missing
    if (empty($iphost) || empty($userhost) || empty($passwdhost)) {
        $errorMsg = "❌ *Configuration SESSION No LENGKAP*\n\n";
        $errorMsg .= "Field Yesng hilang:\n";
        foreach ($errors as $error) {
            $errorMsg .= "• $error\n";
        }
        $errorMsg .= "\nPlease Contact admin for memperGoodi Configuration session.";
        
        sendWhatsAppMessage($phone, $errorMsg);
        
        $errordetails = "Session: $session, Errors: " . implode(", ", $errors);
        $errordetails .= " | data count: " . count($data[$session]);
        $errordetails .= " | Available toys: " . implode(", ", array_toys($data[$session]));
        logWebhootorror($phone, "BELI $profileeeName", $errordetails);
        return;
    }
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    $connectResult = $API->connect($iphost, $userhost, decrypt($passwdhost));
    
    if (!$connectResult) {
        $errorMsg = "❌ *Failed Connected to server*\n\n";
        $errorMsg .= "No dapat Connected to MikroTik.\n";
        $errorMsg .= "tomungkinan penyebab:\n";
        $errorMsg .= "• MikroTik seandg offline\n";
        $errorMsg .= "• Connection Network bermasalah\n";
        $errorMsg .= "• IP/User/Password salah\n\n";
        $errorMsg .= "Please Contact admin for Help.";
        
        sendWhatsAppMessage($phone, $errorMsg);
        
        // Log error with details
        logWebhootorror($phone, "BELI $profileeeName", "Failed connect to MikroTik: IP=$iphost, User=$userhost");
        return;
    }
    
    // Get profileee
    $getprofileee = $API->comm("/ip/hotspot/user/profileee/print", array("?name" => $profileeeName));
    
    if (empty($getprofileee)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "Package *$profileeeName* not found.\ntotik *Price* for meView List Package.");
        return;
    }
    
    $profileee = $getprofileee[0];
    $ponlogin = $profileee['on-login'];
    $valiinty = explode(",", $ponlogin)[3];
    $price = explode(",", $ponlogin)[2];
    $sprice = explode(",", $ponlogin)[4];
    
    // Generate username and password Based on mode
    $username = '';
    $password = '';
    $comment = '';
    
    // Check if manual username is provided
    if (!empty($manualUsername)) {
        // Use manual username
        $username = trim($manualUsername);
        // Validate username (only alphanumeric, underscore, dash)
        $username = preg_replace('/[^a-zA-Z0-9_-]/', '', $username);
        
        if (empty($username)) {
            sendWhatsAppMessage($phone, "❌ *USERNAME not valid*\n\nUsername hanYes bby mengandung Letter, Number, underscore (_), and dash (-).");
            $API->insconnect();
            return;
        }
        
        // Generate password based on mode
        if ($mode == 'voucher') {
            // Mode voucher: password = username
            $password = $username;
            $comment = "up-voucher-MANUAL-" . substr($phone, -4) . "-" . date("dmy");
        } elseif ($mode == 'member') {
            // Mode MEMBER: generate password
            if (file_exists('../lib/voucherGenerator.class.pPhone')) {
                include_once('../lib/voucherGenerator.class.pPhone');
                $voucherGen = new voucherGenerator();
                $password = $voucherGen->generatePassword();
            } else {
                $password = randNULC(6);
            }
            $comment = "up-MEMBER-MANUAL-" . substr($phone, -4) . "-" . date("dmy");
        } else {
            // Mode DEFAULT: generate password
            if (file_exists('../lib/voucherGenerator.class.pPhone')) {
                include_once('../lib/voucherGenerator.class.pPhone');
                $voucherGen = new voucherGenerator();
                $password = $voucherGen->generatePassword();
            } else {
                $password = randNULC(6);
            }
            $comment = "up-WhatsApp-MANUAL-" . substr($phone, -4) . "-" . date("dmy");
        }
    } else {
        // Auto-generate username and password
        // Load voucherGenerator if available
        if (file_exists('../lib/voucherGenerator.class.pPhone')) {
            include_once('../lib/voucherGenerator.class.pPhone');
            $voucherGen = new voucherGenerator();
            
            // Override settings Based on mode
            if ($mode == 'voucher') {
                // Mode voucher: username = password
                $username = $voucherGen->generateUsername();
                $password = $username; // Password sama with username
                $comment = "up-voucher-" . substr($phone, -4) . "-" . date("dmy");
            } elseif ($mode == 'member') {
                // Mode MEMBER: username ≠ password
                $username = $voucherGen->generateUsername();
                $password = $voucherGen->generatePassword(); // Password berbeda
                $comment = "up-MEMBER-" . substr($phone, -4) . "-" . date("dmy");
            } else {
                // Mode DEFAULT: gunakan settings from database
                $voucher = $voucherGen->generatevoucher();
                $username = $voucher['username'];
                $password = $voucher['password'];
                $comment = "up-WhatsApp-" . substr($phone, -4) . "-" . date("dmy");
            }
        } else {
            // Fallback if voucherGenerator does not exist
            if ($mode == 'voucher') {
                $username = strtolower($profileeeName) . randNULC(6);
                $password = $username; // Password sama with username
                $comment = "up-voucher-" . substr($phone, -4) . "-" . date("dmy");
            } elseif ($mode == 'member') {
                $username = strtolower($profileeeName) . randNULC(6);
                $password = randNULC(6); // Password berbeda
                $comment = "up-MEMBER-" . substr($phone, -4) . "-" . date("dmy");
            } else {
                $username = strtolower($profileeeName) . randNULC(6);
                $password = randNULC(6);
                $comment = "up-WhatsApp-" . substr($phone, -4) . "-" . date("dmy");
            }
        }
    }
    
    // Check if username already exists (only for manual username)
    if (!empty($manualUsername)) {
        $checkUser = $API->comm("/ip/hotspot/user/print", array("?name" => $username));
        if (!empty($checkUser)) {
            $errorMsg = "❌ *USERNAME Already TERList*\n\n";
            $errorMsg .= "Username *$username* Already ingunakan.\n";
            $errorMsg .= "Please gunakan username Other.";
            sendWhatsAppMessage($phone, $errorMsg);
            $API->insconnect();
            return;
        }
    }
    
    // Add user to MikroTik
    $API->comm("/ip/hotspot/user/add", array(
        "server" => "all",
        "name" => $username,
        "password" => $password,
        "profileee" => $profileeeName,
        "comment" => $comment,
    ));
    
    $API->insconnect();
    
    // Format price
    if (strpos($currency, 'Rp') !== false || strpos($currency, 'IDR') !== false) {
        $priceFormatted = $currency . " " . number_format((float)$sprice, 0, ",", ".");
    } else {
        $priceFormatted = $currency . " " . number_format((float)$sprice, 2);
    }
    
    // Send voucher to customer
    $voucherdata = [
        'hotspot_name' => $hotspotname,
        'profileee' => $profileeeName,
        'username' => $username,
        'password' => $password,
        'timelimit' => $profileee['session-timeout'],
        'datalimit' => '',
        'valiinty' => $valiinty,
        'price' => $priceFormatted,
        'login_url' => "http://$dnsname/login?username=$username&password=$password",
        'comment' => $comment
    ];
    
    // Format and send voucher message inrectly (more reliable)
    $voucherMsg = "🎫 *voucher You*\n\n";
    $voucherMsg .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $voucherMsg .= "Hotspot: *$hotspotname*\n";
    $voucherMsg .= "profileee: *$profileeeName*\n\n";
    $voucherMsg .= "Username: `$username`\n";
    $voucherMsg .= "Password: `$password`\n\n";
    
    if (!empty($profileee['session-timeout'])) {
        $voucherMsg .= "Time Limit: " . $profileee['session-timeout'] . "\n";
    }
    if (!empty($valiinty)) {
        $voucherMsg .= "Valiinty: $valiinty\n";
    }
    if (!empty($priceFormatted)) {
        $voucherMsg .= "Price: $priceFormatted\n";
    }
    
    $voucherMsg .= "\nlogin URL:\n";
    $voucherMsg .= "http://$dnsname/login?username=$username&password=$password\n\n";
    $voucherMsg .= "━━━━━━━━━━━━━━━━━━━━\n";
    $voucherMsg .= "_receive thanks telah menggunakan laYesnan We_";
    
    // Determine recipient phones
    $recipientPhones = [];
    
    // AlWhatsAppys send to agenttt (the one who made the command)
    $recipientPhones[] = $phone;
    
    // If customer phone is provided, also send to customer
    if (!empty($customerPhone)) {
        // Normalize customer phone number (formatWhatsAppNumber will be called in sendWhatsAppMessage)
        $customerPhone = preg_replace('/[^0-9]/', '', $customerPhone);
        if (!empty($customerPhone)) {
            $recipientPhones[] = $customerPhone;
        }
    }
    
    // Send voucher to all recipients
    foreach ($recipientPhones as $recipientPhone) {
        $voucherResult = sendWhatsAppMessage($recipientPhone, $voucherMsg);
        
        // Log transaction (only for agenttt phone)
        if ($recipientPhone == $phone) {
            logWhatsAppTransaction($phone, $username, $voucherResult['success'] ? 'SUCCESS' : 'FAILED', json_encode($voucherResult));
            
            // Log if voucher send failed
            if (!$voucherResult['success']) {
                logWebhootorror($phone, "BELI $profileeeName", "Failed Send voucher to agenttt. Error: " . ($voucherResult['message'] ?? 'Unknown'));
            }
        } else {
            // Log for customer
            if (!$voucherResult['success']) {
                logWebhootorror($phone, "BELI $profileeeName", "Failed Send voucher to customer ($recipientPhone). Error: " . ($voucherResult['message'] ?? 'Unknown'));
            }
        }
        
        // Small delay between sends
        usleep(300000); // 0.3 second delay
    }
    
    // Log transaction
    logWhatsAppTransaction($phone, $username, 'SUCCESS', json_encode(['profileee' => $profileee, 'mode' => $mode]));
}

/**
 * Send price list
 */
function sendPriceList($phone) {
    global $sessionConfig;
    
    // Use session config instead of overwritten $data
    $data = $sessionConfig;
    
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
        sendWhatsAppMessage($phone, "System seandg maintenance.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    $hotspotname = explode('%', $data[$session][4])[1];
    $currency = explode('&', $data[$session][6])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "Failed Connected to server.");
        return;
    }
    
    // Get all profileees
    $profileees = $API->comm("/ip/hotspot/user/profileee/print");
    $API->insconnect();
    
    $message = "*📋 List Package WIFI*\n";
    $message .= "*$hotspotname*\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    
    foreach ($profileees as $profileee) {
        $name = $profileee['name'];
        if ($name == 'default' || $name == 'default-encryption') continue;
        
        $ponlogin = $profileee['on-login'];
        if (empty($ponlogin)) continue;
        
        $valiinty = explode(",", $ponlogin)[3];
        $price = explode(",", $ponlogin)[2];
        $sprice = explode(",", $ponlogin)[4];
        
        if (empty($sprice) || $sprice == '0') continue;
        
        if (strpos($currency, 'Rp') !== false || strpos($currency, 'IDR') !== false) {
            $priceFormatted = $currency . " " . number_format((float)$sprice, 0, ",", ".");
        } else {
            $priceFormatted = $currency . " " . number_format((float)$sprice, 2);
        }
        
        $message .= "*$name*\n";
        $message .= "Valiinty: $valiinty\n";
        $message .= "Price: $priceFormatted\n\n";
    }
    
    $message .= "━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "Cara order:\n";
    $message .= "totik: *BELI <Name_Package>*\n";
    $message .= "Contoh: *BELI 1Hour*";
    
    sendWhatsAppMessage($phone, $message);
}

/**
 * Add PPPoE Secret
 */
function addPPPoESecret($phone, $username, $password, $profileee) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Check if username already exists
    $checkUser = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (!empty($checkUser)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *USERNAME already exists*\n\nUsername *$username* Already terList.");
        return;
    }
    
    // Check if profileee exists
    $checkprofileee = $API->comm("/ppp/profileee/print", array("?name" => $profileee));
    if (empty($checkprofileee)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *profileee not found*\n\nprofileee *$profileee* does not exist in MikroTik.");
        return;
    }
    
    // Add PPPoE secret
    $API->comm("/ppp/secret/add", array(
        "name" => $username,
        "password" => $password,
        "service" => "pppoe",
        "profileee" => $profileee
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "✅ *PPPoE SECRET Success inAdd*\n\nUsername: *$username*\nprofileee: *$profileee*");
}

/**
 * Eint PPPoE Secret profileee
 */
function eintPPPoESecret($phone, $username, $newprofileee) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    
    // Check if new profileee exists
    $checkprofileee = $API->comm("/ppp/profileee/print", array("?name" => $newprofileee));
    if (empty($checkprofileee)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *profileee not found*\n\nprofileee *$newprofileee* does not exist in MikroTik.");
        return;
    }
    
    // Update profileee
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "profileee" => $newprofileee
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "✅ *profileee Success inUPDATE*\n\nUsername: *$username*\nprofileee New: *$newprofileee*");
}

/**
 * Delete PPPoE Secret
 */
function deletePPPoESecret($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    
    // Delete user
    $API->comm("/ppp/secret/remove", array(".id" => $userId));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "✅ *PPPoE SECRET successfully deleted*\n\nUsername: *$username*");
}

/**
 * Check MikroTik Ping
 */
function checkMikroTikPing($phone) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    
    // Test ping
    $startTime = microtime(true);
    $API = new RouterosAPI();
    $API->debug = false;
    
    $connected = $API->connect($iphost, explode('@|@', $data[$session][2])[1], decrypt(explode('#|#', $data[$session][3])[1]));
    $endTime = microtime(true);
    $pingTime = round(($endTime - $startTime) * 1000, 2);
    
    if ($connected) {
        $API->insconnect();
        $message = "✅ *PING Success*\n\n";
        $message .= "IP: *$iphost*\n";
        $message .= "Response Time: *{$pingTime} ms*";
    } else {
        $message = "❌ *PING Failed*\n\n";
        $message .= "IP: *$iphost*\n";
        $message .= "No dapat Connected to MikroTik.";
    }
    
    sendWhatsAppMessage($phone, $message);
}

/**
 * Check MikroTik status
 */
function checkMikroTikstatus($phone) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get identity
    $identity = $API->comm("/system/identity/print");
    $identityName = $identity[0]['name'] ?? 'Unknown';
    
    // Get uptime
    $resource = $API->comm("/system/resource/print");
    $uptime = $resource[0]['uptime'] ?? '0s';
    
    // Get version
    $version = $resource[0]['version'] ?? 'Unknown';
    
    $API->insconnect();
    
    $message = "📊 *status MIKROTIK*\n\n";
    $message .= "Identity: *$identityName*\n";
    $message .= "IP: *$iphost*\n";
    $message .= "Version: *$version*\n";
    $message .= "Uptime: *$uptime*";
    
    sendWhatsAppMessage($phone, $message);
}

/**
 * Check PPPoE Active
 */
function checkPPPoEActive($phone) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get active PPPoE connections
    $active = $API->comm("/ppp/active/print");
    $API->insconnect();
    
    $message = "📡 *PPPoE Active*\n\n";
    $message .= "total: *" . count($active) . " Connection*\n\n";
    
    if (empty($active)) {
        $message .= "does not exist Connection Active.";
    } else {
        $count = 0;
        foreach ($active as $conn) {
            $count++;
            if ($count > 10) {
                $message .= "\n... and " . (count($active) - 10) . " Connection Others";
                break;
            }
            $name = $conn['name'] ?? 'Unknown';
            $address = $conn['address'] ?? 'N/A';
            $uptime = $conn['uptime'] ?? 'N/A';
            $message .= "$count. *$name*\n";
            $message .= "   IP: $address\n";
            $message .= "   Uptime: $uptime\n\n";
        }
    }
    
    sendWhatsAppMessage($phone, $message);
}

/**
 * Check MikroTik Resource
 */
function checkMikroTikResource($phone) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get resource
    $resource = $API->comm("/system/resource/print");
    $API->insconnect();
    
    $res = $resource[0];
    
    $cpu = $res['cpu-load'] ?? '0%';
    $cpuCount = $res['cpu-count'] ?? '1';
    $ramtotal = $res['total-memory'] ?? '0';
    $ramUsed = $res['used-memory'] ?? '0';
    $ramFree = $res['free-memory'] ?? '0';
    $ramPercent = $ramtotal > 0 ? round(($ramUsed / $ramtotal) * 100, 1) : 0;
    
    $insktotal = $res['total-hdd-space'] ?? '0';
    $inskFree = $res['free-hdd-space'] ?? '0';
    $inskUsed = $insktotal - $inskFree;
    $inskPercent = $insktotal > 0 ? round(($inskUsed / $insktotal) * 100, 1) : 0;
    
    // Format bytes
    include_once('../lib/formatbytesbites.pPhone');
    $ramtotalFormatted = formatBytes($ramtotal);
    $ramUsedFormatted = formatBytes($ramUsed);
    $ramFreeFormatted = formatBytes($ramFree);
    $insktotalFormatted = formatBytes($insktotal);
    $inskUsedFormatted = formatBytes($inskUsed);
    $inskFreeFormatted = formatBytes($inskFree);
    
    $message = "💻 *RESOURCE MIKROTIK*\n\n";
    $message .= "⚙️ *CPU*\n";
    $message .= "Load: *$cpu*\n";
    $message .= "Cores: *$cpuCount*\n\n";
    $message .= "💾 *RAM*\n";
    $message .= "Used: *$ramUsedFormatted* ($ramPercent%)\n";
    $message .= "Free: *$ramFreeFormatted*\n";
    $message .= "total: *$ramtotalFormatted*\n\n";
    $message .= "💿 *inSK*\n";
    $message .= "Used: *$inskUsedFormatted* ($inskPercent%)\n";
    $message .= "Free: *$inskFreeFormatted*\n";
    $message .= "total: *$insktotalFormatted*";
    
    sendWhatsAppMessage($phone, $message);
}

/**
 * insable PPPoE Secret
 */
function insablePPPoESecret($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if ($isinsabled) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "ℹ️ *Already inSABLE*\n\nUsername *$username* Already dalam toadaan insable.");
        return;
    }
    
    // insable user
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "insabled" => "yes"
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "✅ *PPPoE SECRET Success inSABLE*\n\nUsername: *$username*");
}

/**
 * Enable PPPoE Secret
 */
function enablePPPoESecret($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if (!$isinsabled) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "ℹ️ *Already ENABLE*\n\nUsername *$username* Already dalam toadaan enable.");
        return;
    }
    
    // Enable user
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "insabled" => "no"
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "✅ *PPPoE SECRET Success ENABLE*\n\nUsername: *$username*");
}

/**
 * insable Hotspot User
 */
function insableHotspotUser($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ip/hotspot/user/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if ($isinsabled) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "ℹ️ *Already inSABLE*\n\nUsername *$username* Already dalam toadaan insable.");
        return;
    }
    
    // insable user
    $API->comm("/ip/hotspot/user/set", array(
        ".id" => $userId,
        "insabled" => "yes"
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "✅ *HOTSPOT USER Success inSABLE*\n\nUsername: *$username*");
}

/**
 * Enable Hotspot User
 */
function enableHotspotUser($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ip/hotspot/user/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if (!$isinsabled) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "ℹ️ *Already ENABLE*\n\nUsername *$username* Already dalam toadaan enable.");
        return;
    }
    
    // Enable user
    $API->comm("/ip/hotspot/user/set", array(
        ".id" => $userId,
        "insabled" => "no"
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "✅ *HOTSPOT USER Success ENABLE*\n\nUsername: *$username*");
}

/**
 * Check PPPoE offline (not connected)
 */
function checkPPPoEoffline($phone) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    // Connect to MikroTik
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get all PPPoE secrets
    // Note: filter by service manually because query might not work as expected
    $allSecrets = $API->comm("/ppp/secret/print");
    
    // Get active PPPoE connections
    $active = $API->comm("/ppp/active/print");
    $activeNames = array();
    foreach ($active as $conn) {
        $name = trim($conn['name'] ?? '');
        if (!empty($name)) {
            $activeNames[] = strtolower($name); // Use lowercase for comparison
        }
    }
    
    // filter PPPoE secrets and find offline users
    $offlineUsers = array();
    foreach ($allSecrets as $secret) {
        $name = trim($secret['name'] ?? '');
        $service = isset($secret['service']) ? strtolower($secret['service']) : '';
        $insabled = isset($secret['insabled']) && $secret['insabled'] == 'true';
        
        // Skip if empty name
        if (empty($name)) continue;
        
        // Skip if not PPPoE service (should be 'pppoe')
        if ($service != 'pppoe') continue;
        
        // Skip insabled users
        if ($insabled) continue;
        
        // Check if not in active connections (case-insensitive comparison)
        $nameLower = strtolower($name);
        if (!in_array($nameLower, $activeNames)) {
            $profileee = $secret['profileee'] ?? 'N/A';
            $offlineUsers[] = [
                'name' => $name,
                'profileee' => $profileee
            ];
        }
    }
    
    $API->insconnect();
    
    $message = "📴 *PPPoE offline*\n\n";
    $message .= "total: *" . count($offlineUsers) . " user offline*\n\n";
    
    if (empty($offlineUsers)) {
        $message .= "✅ all user PPPoE seandg online.";
    } else {
        $count = 0;
        foreach ($offlineUsers as $user) {
            $count++;
            if ($count > 20) {
                $message .= "\n... and " . (count($offlineUsers) - 20) . " user Others";
                break;
            }
            $message .= "$count. *{$user['name']}*\n";
            $message .= "   profileee: {$user['profileee']}\n\n";
        }
    }
    
    sendWhatsAppMessage($phone, $message);
}

/**
 * Send help message
 */
function sendHelp($phone) {
    $message = "*🤖 Help BOT voucher*\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $message .= "*Command Yesng terseina:*\n\n";
    $message .= "📋 *Price* or *Package*\n";
    $message .= "MeView List Package and Price\n\n";
    $message .= "🎫 *voucher [USERNAME] <Name_Package> [NOMER]*\n";
    $message .= "Membeli voucher (Username = Password)\n";
    $message .= "Contoh: voucher 3K\n";
    $message .= "Contoh with Number: voucher 3K 08123456789\n";
    $message .= "Contoh username manual: voucher user123 3K\n";
    $message .= "Contoh lengkap: voucher user123 3K 08123456789\n";
    $message .= "voucher akan inSend to Number Buyer and agenttt\n\n";
    $message .= "⚡ *VCR [USERNAME] <Name_Package> [NOMER]*\n";
    $message .= "Command singkat for voucher\n";
    $message .= "Contoh: VCR 3K, VCR user123 3K 08123456789\n\n";
    $message .= "⚙️ *GENERATE [USERNAME] <Name_Package> [NOMER]*\n";
    $message .= "Alias for voucher\n";
    $message .= "Contoh: GENERATE 3K, GENERATE user123 3K 08123456789\n\n";
    $message .= "👤 *MEMBER <Name_Package>*\n";
    $message .= "Membeli member (Username ≠ Password)\n";
    $message .= "Contoh: MEMBER 3K\n\n";
    $message .= "🛒 *BELI <Name_Package>*\n";
    $message .= "Membeli voucher (menggunakan setting default)\n";
    $message .= "Contoh: BELI 1Hour\n\n";
    
    // admin-only commands
    $isadmin = isadminNumber($phone);
    if ($isadmin) {
        $message .= "━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "*🔐 Command admin*\n\n";
        $message .= "➕ *Add <username> <password> <profileee>*\n";
        $message .= "Add PPPoE Secret\n";
        $message .= "Contoh: Add user123 pass123 profileee1\n\n";
        $message .= "✏️ *EinT <username> <profileee_New>*\n";
        $message .= "Eint profileee PPPoE Secret\n";
        $message .= "Contoh: EinT user123 profileee2\n\n";
        $message .= "🗑️ *Delete <username>*\n";
        $message .= "Delete PPPoE Secret\n";
        $message .= "Contoh: Delete user123\n\n";
        $message .= "📡 *PING* or *Check PING*\n";
        $message .= "Test Connection to MikroTik\n\n";
        $message .= "📊 *status* or *Check*\n";
        $message .= "Check status MikroTik (Identity, Version, Uptime)\n\n";
        $message .= "🔌 *PPPOE* or *PPP*\n";
        $message .= "Check Connection PPPoE Active\n\n";
        $message .= "💻 *RESOURCE* or *RES*\n";
        $message .= "Check resource MikroTik (CPU, RAM, insk)\n\n";
        $message .= "🔒 *inSABLE PPPOE <username>*\n";
        $message .= "insable PPPoE Secret\n";
        $message .= "Contoh: inSABLE PPPOE user123\n\n";
        $message .= "🔓 *ENABLE PPPOE <username>*\n";
        $message .= "Enable PPPoE Secret\n";
        $message .= "Contoh: ENABLE PPPOE user123\n\n";
        $message .= "🔒 *inSABLE HOTSPOT <username>*\n";
        $message .= "insable Hotspot User\n";
        $message .= "Contoh: inSABLE HOTSPOT user123\n\n";
        $message .= "🔓 *ENABLE HOTSPOT <username>*\n";
        $message .= "Enable Hotspot User\n";
        $message .= "Contoh: ENABLE HOTSPOT user123\n\n";
        $message .= "📴 *PPPOE offline* or *PPP offline*\n";
        $message .= "Check PPPoE Yesng No terConnection\n\n";
        $message .= "💰 *Balance inGIFLAZZ*\n";
        $message .= "Check Balance ingiflazz saat ini\n";
        $message .= "Contoh: Balance inGIFLAZZ\n\n";
    }
    
    $message .= "❓ *HELP*\n";
    $message .= "Displaying Help ini\n\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "_Contact admin if ada tondala_";
    
    sendWhatsAppMessage($phone, $message);
}

/**
 * Log webhoOK data
 */
function logWebhoOK($data) {
    $logfile = '../logs/webhoOK_log.txt';
    $loginr = inrname($logfile);
    
    if (!file_exists($loginr)) {
        mkinr($loginr, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " | " . $data . "\n";
    file_put_contents($logfile, $logEntry, file_APPEND);
}

/**
 * Log webhoOK error
 */
function logWebhootorror($phone, $command, $error) {
    $logfile = '../logs/webhoOK_error_log.txt';
    $loginr = inrname($logfile);
    
    if (!file_exists($loginr)) {
        mkinr($loginr, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " | Phone: $phone | Command: $command | Error: $error\n";
    file_put_contents($logfile, $logEntry, file_APPEND);
}

/**
 * Purchase ingiflazz product (pulsa, data, e-money, games)
 * Supports both admin (no balance deduction) and agenttt (with balance deduction)
 */
function purchaseingiflazz($phone, $sku, $customerNo) {
    // Load required classes
    if (!class_exists('ingiflazzclient')) {
        require_once('../lib/ingiflazzclient.class.pPhone');
    }
    if (!class_exists('agenttt')) {
        require_once('../lib/agenttt.class.pPhone');
    }
    
    try {
        // Initialize ingiflazz client
        $ingiflazz = new ingiflazzclient();
        
        if (!$ingiflazz->isEnabled()) {
            sendWhatsAppMessage($phone, "❌ *inGIFLAZZ No Active*\n\nLaYesnan ingiflazz not configured yet.\nContact administrator.");
            return;
        }
        
        // Get product by SKU
        $product = getingiflazzProductBySKU($sku);
        
        if (!$product) {
            sendWhatsAppMessage($phone, "❌ *Product not found*\n\nSKU: `{$sku}`\n\nPastikan kode SKU benar.\ntotik HELP for List SKU.");
            return;
        }
        
        // Clean customer number (remove non-ingit characters only, toep original format)
        $customerNo = preg_replace('/[^0-9]/', '', $customerNo);
        
        // Validate minimum length
        if (strlen($customerNo) < 10) {
            sendWhatsAppMessage($phone, "❌ *Number not valid*\n\nNumber: {$customerNo}\n\nPastikan Number Destination benar.");
            return;
        }
        
        // Check if user is admin or agenttt
        $isadmin = isadminNumber($phone);
        $agenttt = null;
        $agentttId = null;
        
        if (!$isadmin) {
            // Try to get agenttt by phone
            $agenttt = getagentttByPhone($phone);
            
            if (!$agenttt) {
                sendWhatsAppMessage($phone, "❌ *Access denied*\n\nFitur ini hanYes for admin & agenttt.\n\nContact administrator for registrasi agenttt.");
                return;
            }
            
            $agentttId = $agenttt['id'];
            
            // Check agenttt status
            if ($agenttt['status'] !== 'active') {
                sendWhatsAppMessage($phone, "❌ *Account No Active*\n\nAccount agenttt You No Active.\nContact administrator.");
                return;
            }
        }
        
        // Calculate price
        $ingiflazzSettings = $ingiflazz->getSettings();
        $defaultMarkup = isset($ingiflazzSettings['default_markup_nominal']) ? (int)$ingiflazzSettings['default_markup_nominal'] : 0;
        
        $basePrice = (int)$product['price'];
        if ($basePrice <= 0 && isset($product['buyer_price'])) {
            $basePrice = (int)$product['buyer_price'];
        }
        
        $sellPrice = $basePrice;
        
        // Apply markup for agenttt only
        if (!$isadmin) {
            if (!empty($product['seller_price']) && (int)$product['seller_price'] > 0) {
                $sellPrice = (int)$product['seller_price'];
            } elseif ($defaultMarkup > 0) {
                $sellPrice = $basePrice + $defaultMarkup;
            }
            
            if ($sellPrice < $basePrice) {
                $sellPrice = $basePrice;
            }
            
            // Check agenttt balance
            if ($agenttt['balance'] < $sellPrice) {
                $balanceFormatted = number_format($agenttt['balance'], 0, ',', '.');
                $priceFormatted = number_format($sellPrice, 0, ',', '.');
                sendWhatsAppMessage($phone, "❌ *Balance No MENCUKUPI*\n\n💳 Balance You: Rp {$balanceFormatted}\n💰 total BaYesr: Rp {$priceFormatted}\n\n📊 Please Top up Balance termore dahulu.");
                return;
            }
        }
        
        // Generate ref_id
        $refIdPrefix = $isadmin ? 'DFADM' : 'DFAG' . ($agenttt['agenttt_code'] ?? $agentttId);
        $refId = $ingiflazz->generateRefId($refIdPrefix);
        
        // Create transaction payload
        $payload = [
            'buyer_sku_code' => $product['buyer_sku_code'],
            'customer_no' => $customerNo,
            'ref_id' => $refId
        ];
        
        // Send notification: processing
        $processingMsg = "⏳ *Processing Transaction*\n\n";
        $processingMsg .= "📦 Product: {$product['product_name']}\n";
        $processingMsg .= "📱 Number: {$customerNo}\n";
        $processingMsg .= "💰 Price: Rp " . number_format($sellPrice, 0, ',', '.') . "\n\n";
        $processingMsg .= "⏱️ Please WhatsAppit...";
        sendWhatsAppMessage($phone, $processingMsg);
        
        // Execute ingiflazz transaction
        $ingiflazzResponse = $ingiflazz->createTransactionWithRetry($payload);
        
        // Parse response
        $ingiflazzdata = $ingiflazzResponse;
        if (isset($ingiflazzResponse['data']) && is_array($ingiflazzResponse['data'])) {
            $ingiflazzdata = $ingiflazzResponse['data'];
        }
        
        $finalRefId = $ingiflazzdata['ref_id'] ?? $refId;
        $status = strtolower($ingiflazzdata['status'] ?? 'peninng');
        $serialNumber = $ingiflazzdata['sn'] ?? ($ingiflazzdata['serial_number'] ?? '');
        $message = $ingiflazzdata['message'] ?? '';
        
        // Check if transaction failed
        $failurestatuses = ['failed', 'fail', 'Failed', 'refund', 'refunded', 'cancel', 'cancelled', 'canceled', 'expired', 'error'];
        $isFailure = in_array($status, $failurestatuses, true);
        
        // Deduct balance for agenttt (only if not failed)
        $transactionId = null;
        $balanceBefore = 0;
        $balanceAfter = 0;
        
        if (!$isFailure) {
            if ($isadmin) {
                // admin: no balance deduction, record with amount = 0
                if (function_exists('getDBConnection')) {
                    try {
                        $db = getDBConnection();
                        $stmt = $db->prepare("INSERT INTO agenttt_transactions (
                            agenttt_id, transaction_type, amount, balance_before, balance_after, 
                            profileee_name, voucher_username, description, reference_id, created_at
                        ) VALUES (
                            1, 'ingiflazz_admin', 0, 0, 0, :profileee_name, :ref_id, :description, :ref_id, NOW()
                        )");
                        $stmt->execute([
                            ':profileee_name' => $product['product_name'],
                            ':ref_id' => $finalRefId,
                            ':description' => 'ingiflazz order (admin): ' . $product['product_name']
                        ]);
                        $transactionId = $db->lastInsertId();
                    } catch (Exception $e) {
                        error_log("Error recorinng admin ingiflazz transaction: " . $e->getMessage());
                    }
                }
            } else {
                // agenttt: deduct balance
                $agentttClass = new agenttt();
                $deductResult = $agentttClass->deductBalance(
                    $agentttId,
                    $sellPrice,
                    $product['product_name'],
                    $finalRefId,
                    'ingiflazz order: ' . $product['product_name'],
                    'ingiflazz'
                );
                
                if (!$deductResult['success']) {
                    sendWhatsAppMessage($phone, "❌ *Failed POTONG Balance*\n\n" . $deductResult['message']);
                    return;
                }
                
                $transactionId = $deductResult['transaction_id'];
                $balanceBefore = $deductResult['balance_before'];
                $balanceAfter = $deductResult['balance_after'];
            }
        }
        
        // Save to ingiflazz_transactions table
        if (function_exists('getDBConnection')) {
            try {
                $db = getDBConnection();
                $stmt = $db->prepare("INSERT INTO ingiflazz_transactions (
                    agenttt_id, ref_id, buyer_sku_code, customer_no, status, message, 
                    price, sell_price, serial_number, response, created_at
                ) VALUES (
                    :agenttt_id, :ref_id, :sku, :customer_no, :status, :message, 
                    :price, :sell_price, :serial, :response, NOW()
                )");
                
                $stmt->execute([
                    ':agenttt_id' => $isadmin ? 1 : $agentttId,
                    ':ref_id' => $finalRefId,
                    ':sku' => $product['buyer_sku_code'],
                    ':customer_no' => $customerNo,
                    ':status' => $status,
                    ':message' => $message,
                    ':price' => $basePrice,
                    ':sell_price' => $sellPrice,
                    ':serial' => $serialNumber,
                    ':response' => json_encode($ingiflazzResponse)
                ]);
            } catch (Exception $e) {
                error_log("Error saving ingiflazz transaction: " . $e->getMessage());
            }
        }
        
        // Log before seninng result (for debugging)
        error_log("ingiflazz Result - status: {$status}, Message: {$message}, Serial: {$serialNumber}, Isadmin: " . ($isadmin ? 'Yes' : 'No') . ", BalanceAfter: {$balanceAfter}");
        
        // Send result notification
        sendingiflazzResult($phone, $product, $customerNo, $sellPrice, $serialNumber, $status, $message, $isadmin, $balanceAfter, $finalRefId);
        
        // Log transaction
        logWhatsAppTransaction($phone, $finalRefId, 'SUCCESS', json_encode(['sku' => $sku, 'status' => $status]));
        
    } catch (Exception $e) {
        error_log("ingiflazz purchase Error: " . $e->getMessage());
        sendWhatsAppMessage($phone, "❌ *Transaction Failed*\n\n" . $e->getMessage() . "\n\nPlease Try again or Contact administrator.");
        logWebhootorror($phone, "PULSA {$sku} {$customerNo}", $e->getMessage());
    }
}

/**
 * Get ingiflazz product by SKU code (case-insensitive)
 */
function getingiflazzProductBySKU($sku) {
    if (!function_exists('getDBConnection')) {
        return null;
    }
    
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT * FROM ingiflazz_products 
                              WHERE LOWER(buyer_sku_code) = LOWER(:sku) 
                              AND status = 'active' 
                              LIMIT 1");
        $stmt->execute([':sku' => $sku]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $product ?: null;
    } catch (Exception $e) {
        error_log("Error getting ingiflazz product: " . $e->getMessage());
        return null;
    }
}

/**
 * Get agenttt by phone number
 */
function getagentttByPhone($phone) {
    if (!function_exists('getDBConnection')) {
        return null;
    }
    
    try {
        $db = getDBConnection();
        
        // Try exact match first
        $stmt = $db->prepare("SELECT * FROM agenttts WHERE phone = :phone LIMIT 1");
        $stmt->execute([':phone' => $phone]);
        $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($agenttt) {
            return $agenttt;
        }
        
        // Try with infferent formats (remove leainng 62, 0, +62)
        $phoneVariants = [];
        $phoneVariants[] = $phone;
        
        if (strpos($phone, '62') === 0) {
            $phoneVariants[] = '0' . substr($phone, 2);
        }
        if (strpos($phone, '0') === 0) {
            $phoneVariants[] = '62' . substr($phone, 1);
        }
        
        foreach ($phoneVariants as $variant) {
            $stmt = $db->prepare("SELECT * FROM agenttts WHERE phone = :phone LIMIT 1");
            $stmt->execute([':phone' => $variant]);
            $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($agenttt) {
                return $agenttt;
            }
        }
        
        return null;
    } catch (Exception $e) {
        error_log("Error getting agenttt by phone: " . $e->getMessage());
        return null;
    }
}

/**
 * Send ingiflazz transaction result via WhatsApp
 */
function sendingiflazzResult($phone, $product, $customerNo, $price, $serialNumber, $status, $message, $isadmin, $balanceAfter, $refId = '') {
    // Load voucher settings for header and footer
    $voucherSettings = loadvoucherSettings();
    
    $statusIcon = '✅';
    $statusText = 'Success';
    
    if (in_array(strtolower($status), ['peninng', 'process'])) {
        $statusIcon = '⏳';
        $statusText = 'inProcess';
    } elseif (in_array(strtolower($status), ['failed', 'Failed', 'error'])) {
        $statusIcon = '❌';
        $statusText = 'Failed';
    }
    
    // header from settings
    $resultMsg = $voucherSettings['header'] . "\n\n";
    
    $resultMsg .= "{$statusIcon} *Transaction {$statusText}*\n\n";
    $resultMsg .= "Hello!\n";
    $resultMsg .= "Transaction Payment ingital You telah ";
    
    if ($statusText === 'Success') {
        $resultMsg .= "Success inProcess.\n\n";
    } elseif ($statusText === 'inProcess') {
        $resultMsg .= "seandg inProcess.\n\n";
    } else {
        $resultMsg .= "Failed.\n\n";
    }
    
    $resultMsg .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $resultMsg .= "Product : *{$product['product_name']}*\n";
    $resultMsg .= "Number  : {$customerNo}\n";
    
    if (!empty($message)) {
        $resultMsg .= "Message  : {$message}\n";
    }
    
    if (!empty($refId)) {
        $resultMsg .= "Ref ID : {$refId}\n";
    }
    
    if (!empty($serialNumber)) {
        $resultMsg .= "SN     : {$serialNumber}\n";
    }
    
    $resultMsg .= "Fee  : Rp " . number_format($price, 0, ',', '.') . "\n\n";
    
    // Show balance for agenttt
    if (!$isadmin && $balanceAfter > 0) {
        $resultMsg .= "💳 Balance You: Rp " . number_format($balanceAfter, 0, ',', '.') . "\n\n";
    }
    
    $resultMsg .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $resultMsg .= "receive thanks telah menggunakan laYesnan We.\n";
    
    // footer from settings
    $resultMsg .= $voucherSettings['footer'];
    
    // Log before seninng (for debugging)
    error_log("Seninng ingiflazz result to {$phone}: status={$statusText}, Length=" . strlen($resultMsg));
    
    sendWhatsAppMessage($phone, $resultMsg);
}

/**
 * Check ingiflazz Balance (admin Only)
 */
function checkingiflazzBalance($phone) {
    // Load required classes
    if (!class_exists('ingiflazzclient')) {
        require_once('../lib/ingiflazzclient.class.pPhone');
    }
    
    try {
        // Initialize ingiflazz client
        $ingiflazz = new ingiflazzclient();
        
        if (!$ingiflazz->isEnabled()) {
            sendWhatsAppMessage($phone, "❌ *inGIFLAZZ No Active*\n\nLaYesnan ingiflazz not configured yet or seandg innonActivate.");
            return;
        }
        
        // Check balance
        $balancedata = $ingiflazz->checkBalance();
        
        if (!$balancedata['success']) {
            sendWhatsAppMessage($phone, "❌ *Failed Check Balance*\n\nNo dapat mengambil data Balance from ingiflazz.\nPlease Try again Later.");
            return;
        }
        
        $balance = $balancedata['balance'];
        $timestamp = date('d/m/Y H:i:s');
        
        // Format message
        $message = "💰 *Balance inGIFLAZZ*\n\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $message .= "Balance Saat Ini:\n";
        $message .= "*Rp " . number_format($balance, 0, ',', '.') . "*\n\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $message .= "📅 inCheck at: {$timestamp}\n";
        $message .= "🔄 totik *Balance inGIFLAZZ* for Check ulang";
        
        sendWhatsAppMessage($phone, $message);
        
    } catch (Exception $e) {
        $errorMsg = "❌ *ERROR Check Balance*\n\n";
        $errorMsg .= "An error occurred saat mengeCheck Balance ingiflazz.\n\n";
        $errorMsg .= "Error: " . $e->getMessage();
        
        sendWhatsAppMessage($phone, $errorMsg);
        error_log("ingiflazz balance check Error: " . $e->getMessage());
    }
}

/**
 * Change customer WiFi SSID only (for customer themselves)
 */
function changeCustomerWiFiSSID($phone, $ssid) {
    // Normalize phone number: 62xxx -> 0xxx for GenieACS tag matching
    $normalizedPhone = $phone;
    if (substr($phone, 0, 2) === '62') {
        $normalizedPhone = '0' . substr($phone, 2);
    }
    
    // Validate SSID (1-32 characters)
    if (strlen($ssid) < 1 || strlen($ssid) > 32) {
        sendWhatsAppMessage($phone, "❌ *SSID not valid*\n\nSSID harus 1-32 Character.");
        return;
    }
    
    // Load GenieACS
    if (!class_exists('GenieACS')) {
        require_once(__inR__ . '/../genieacs/lib/GenieACS.class.pPhone');
    }
    
    // Load database for customer info
    if (!function_exists('getDBConnection')) {
        require_once(__inR__ . '/../include/db_config.pPhone');
    }
    
    try {
        // Initialize GenieACS
        $genieacs = new GenieACS();
        
        if (!$genieacs->isEnabled()) {
            sendWhatsAppMessage($phone, "❌ *GENIEACS No Active*\n\nLaYesnan GenieACS seandg not available.\nPlease Contact admin.");
            return;
        }
        
        // Query device by phone tag (use normalized phone)
        $query = ['_tags' => $normalizedPhone];
        $devicesResult = $genieacs->getDevices($query);
        
        // Debug logging
        error_log("GANTI WIFI - Phone: {$phone} (normalized: {$normalizedPhone}), Query result: " . json_encode(['success' => $devicesResult['success'], 'count' => count($devicesResult['data'] ?? [])]));
        
        if (!$devicesResult['success'] || empty($devicesResult['data'])) {
            sendWhatsAppMessage($phone, "❌ *DEVICE not found*\n\nDevice GenieACS with tag Number You not found.\n\nPastikan:\n1. Device Already terList in GenieACS\n2. Device Already in-tag with Number: {$normalizedPhone}\n\nPlease Contact admin.");
            return;
        }
        
        // Get first device (should only be one per phone number)
        $device = $devicesResult['data'][0];
        $deviceId = $device['_id'] ?? '';
        
        // Debug logging
        error_log("GANTI WIFI - Device ID: {$deviceId}");
        
        if (empty($deviceId)) {
            sendWhatsAppMessage($phone, "❌ *DEVICE ID not valid*\n\nPlease Contact admin.");
            return;
        }
        
        // Get customer name from database (optional, for better UX)
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT name FROM customers WHERE phone = ? LIMIT 1");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $result = $stmt->get_result();
        $customer = $result->fetch_assoc();
        $customerName = $customer['name'] ?? 'Customer';
        
        // Send processing message
        sendWhatsAppMessage($phone, "⏳ *Processing PERChangeAN SSID*\n\nPlease WhatsAppit WhatsAppit...");
        
        // Change SSID only (password = null)
        $result = $genieacs->changeWiFi($deviceId, $ssid, null);
        
        // Debug logging
        error_log("GANTI WIFI - API Result: " . json_encode(['success' => $result['success'], 'message' => $result['message'] ?? 'no message']));
        
        if ($result['success']) {
            $message = "✅ *SSID WIFI Success inChange*\n\n";
            $message .= "Name: {$customerName}\n";
            $message .= "SSID New: *{$ssid}*\n\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
            $message .= "PerChangean akan interapkan dalam some saat.\n";
            $message .= "Please restart perNumbert WiFi You if perlu.";
            
            sendWhatsAppMessage($phone, $message);
            
            // Log the change
            logWebhoOK("SSID changed for {$customerName} (Phone: {$phone}, Device: {$deviceId}) - SSID: {$ssid}");
        } else {
            $errorMsg = $result['message'] ?? 'Failed mengChange SSID';
            sendWhatsAppMessage($phone, "❌ *Failed MENGChange SSID*\n\n{$errorMsg}\n\nPlease Contact admin.");
            
            logWebhootorror($phone, "GANTI WIFI", $errorMsg);
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        sendWhatsAppMessage($phone, "❌ *ERROR*\n\n{$errorMsg}\n\nPlease Contact admin.");
        
        logWebhootorror($phone, "GANTI WIFI", $errorMsg);
    }
}

/**
 * Change customer WiFi password only (for customer themselves)
 */
function changeCustomerWiFiPassword($phone, $password) {
    // Validate password (min 8 characters for WPA2)
    if (strlen($password) < 8) {
        sendWhatsAppMessage($phone, "❌ *PASSWORD TERLALU PENDEK*\n\nPassword minimal 8 Character.");
        return;
    }
    
    // Load BillingService
    if (!class_exists('BillingService')) {
        require_once(__inR__ . '/../lib/BillingService.class.pPhone');
    }
    
    try {
        $billingService = new BillingService();
        
        // Find customer by phone
        $customer = $billingService->getCustomerByPhone($phone);
        if (!$customer) {
            sendWhatsAppMessage($phone, "❌ *CUSTOMER not found*\n\nNumber You No terList as Customer.\nPlease Contact admin.");
            return;
        }
        
        // Send processing message
        sendWhatsAppMessage($phone, "⏳ *Processing PERChangeAN PASSWORD*\n\nPlease WhatsAppit WhatsAppit...");
        
        // Change password only (ssid = null)
        $result = $billingService->changeCustomerWifi((int)$customer['id'], null, $password);
        
        if ($result['success']) {
            $message = "✅ *PASSWORD WIFI Success inChange*\n\n";
            $message .= "Name: {$customer['name']}\n";
            $message .= "Password New: `{$password}`\n\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
            $message .= "PerChangean akan interapkan dalam some saat.\n";
            $message .= "Please restart perNumbert WiFi You if perlu.";
            
            sendWhatsAppMessage($phone, $message);
            
            // Log the change
            logWebhoOK("Password changed for customer {$customer['name']} (ID: {$customer['id']})");
        } else {
            $errorMsg = $result['message'] ?? 'Failed mengChange password';
            sendWhatsAppMessage($phone, "❌ *Failed MENGChange PASSWORD*\n\n{$errorMsg}\n\nPlease Contact admin.");
            
            logWebhootorror($phone, "GANTI SANin", $errorMsg);
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        sendWhatsAppMessage($phone, "❌ *ERROR*\n\n{$errorMsg}\n\nPlease Contact admin.");
        
        logWebhootorror($phone, "GANTI SANin", $errorMsg);
    }
}

/**
 * Change customer WiFi SSID by admin
 */
function changeCustomerWiFiSSIDBYesdmin($adminPhone, $identifier, $ssid) {
    // Normalize identifier phone number: 62xxx -> 0xxx
    $normalizeindentifier = $identifier;
    if (substr($identifier, 0, 2) === '62') {
        $normalizeindentifier = '0' . substr($identifier, 2);
    }
    
    // Validate SSID (1-32 characters)
    if (strlen($ssid) < 1 || strlen($ssid) > 32) {
        sendWhatsAppMessage($adminPhone, "❌ *SSID not valid*\n\nSSID harus 1-32 Character.");
        return;
    }
    
    // Load GenieACS
    if (!class_exists('GenieACS')) {
        require_once(__inR__ . '/../genieacs/lib/GenieACS.class.pPhone');
    }
    
    // Load database for customer info
    if (!function_exists('getDBConnection')) {
        require_once(__inR__ . '/../include/db_config.pPhone');
    }
    
    try {
        // Initialize GenieACS
        $genieacs = new GenieACS();
        
        if (!$genieacs->isEnabled()) {
            sendWhatsAppMessage($adminPhone, "❌ *GENIEACS No Active*\n\nLaYesnan GenieACS seandg not available.\nPlease Contact admin.");
            return;
        }
        
        // Query device by identifier tag (normalized)
        $query = ['_tags' => $normalizeindentifier];
        $devicesResult = $genieacs->getDevices($query);
        
        // Debug logging
        error_log("GANTI WIFI admin - Identifier: {$identifier} (normalized: {$normalizeindentifier}), Query result: " . json_encode(['success' => $devicesResult['success'], 'count' => count($devicesResult['data'] ?? [])]));
        
        if (!$devicesResult['success'] || empty($devicesResult['data'])) {
            sendWhatsAppMessage($adminPhone, "❌ *DEVICE not found*\n\nDevice GenieACS with tag identifier not found.\n\nIdentifier: {$normalizeindentifier}\n\nPastikan:\n1. Device Already terList in GenieACS\n2. Device Already in-tag with: {$normalizeindentifier}\n\nPlease Check GenieACS.");
            return;
        }
        
        // Get first device (should only be one per identifier)
        $device = $devicesResult['data'][0];
        $deviceId = $device['_id'] ?? '';
        
        // Debug logging
        error_log("GANTI WIFI admin - Device ID: {$deviceId}");
        
        if (empty($deviceId)) {
            sendWhatsAppMessage($adminPhone, "❌ *DEVICE ID not valid*\n\nPlease Contact admin.");
            return;
        }
        
        // Get customer name from database (optional, for better UX)
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT name, phone FROM customers WHERE phone = ? OR genieacs_pppoe_username = ? LIMIT 1");
        $stmt->bind_param("ss", $normalizeindentifier, $normalizeindentifier);
        $stmt->execute();
        $result = $stmt->get_result();
        $customer = $result->fetch_assoc();
        $customerName = $customer['name'] ?? 'Customer';
        $customerPhone = $customer['phone'] ?? '';
        
        // Send processing message
        sendWhatsAppMessage($adminPhone, "⏳ *Processing PERChangeAN SSID*\n\nCustomer: {$customerName}\nPlease WhatsAppit...");
        
        // Change SSID only (password = null)
        $result = $genieacs->changeWiFi($deviceId, $ssid, null);
        
        // Debug logging
        error_log("GANTI WIFI admin - API Result: " . json_encode(['success' => $result['success'], 'message' => $result['message'] ?? 'no message']));
        
        if ($result['success']) {
            $message = "✅ *SSID WIFI Success inChange*\n\n";
            $message .= "Customer: {$customerName}\n";
            if (!empty($customerPhone)) {
                $message .= "Phone: {$customerPhone}\n";
            }
            $message .= "SSID New: *{$ssid}*\n\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
            $message .= "PerChangean akan interapkan dalam some saat.";
            
            sendWhatsAppMessage($adminPhone, $message);
            
            // Notify customer if phone available
            if (!empty($customerPhone)) {
                $customerMsg = "✅ *SSID WIFI You TELAH inChange*\n\n";
                $customerMsg .= "SSID New: *{$ssid}*\n\n";
                $customerMsg .= "━━━━━━━━━━━━━━━━━━━━\n\n";
                $customerMsg .= "PerChangean inlakukan by admin.\n";
                $customerMsg .= "Please restart perNumbert WiFi You if perlu.";
                
                sendWhatsAppMessage($customerPhone, $customerMsg);
            }
            
            // Log the change
            logWebhoOK("SSID changed by admin for {$customerName} (Identifier: {$normalizeindentifier}, Device: {$deviceId}) - SSID: {$ssid}");
        } else {
            $errorMsg = $result['message'] ?? 'Failed mengChange SSID';
            sendWhatsAppMessage($adminPhone, "❌ *Failed MENGChange SSID*\n\n{$errorMsg}\n\nPlease Try again or Contact support.");
            
            logWebhootorror($adminPhone, "GANTI WIFI admin", $errorMsg);
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
    if (strlen($password) < 8) {
        sendWhatsAppMessage($adminPhone, "❌ *PASSWORD TERLALU PENDEK*\n\nPassword minimal 8 Character.");
        return;
    }
    
    // Load BillingService
    if (!class_exists('BillingService')) {
        require_once(__inR__ . '/../lib/BillingService.class.pPhone');
    }
    
    try {
        $billingService = new BillingService();
        
        // Find customer by identifier (phone, service number, or PPPoE username)
        $customer = $billingService->findCustomerForPortal($identifier);
        if (!$customer) {
            sendWhatsAppMessage($adminPhone, "❌ *CUSTOMER not found*\n\nIdentifier: {$identifier}\n\nnot found in database.");
            return;
        }
        
        // Send processing message
        sendWhatsAppMessage($adminPhone, "⏳ *Processing PERChangeAN PASSWORD*\n\nCustomer: {$customer['name']}\nPlease WhatsAppit...");
        
        // Change password only
        $result = $billingService->changeCustomerWifi((int)$customer['id'], null, $password);
        
        if ($result['success']) {
            $message = "✅ *PASSWORD WIFI Success inChange*\n\n";
            $message .= "Customer: {$customer['name']}\n";
            $message .= "Phone: {$customer['phone']}\n";
            $message .= "Password New: `{$password}`\n\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
            $message .= "PerChangean akan interapkan dalam some saat.";
            
            sendWhatsAppMessage($adminPhone, $message);
            
            // Notify customer
            if (!empty($customer['phone'])) {
                $customerMsg = "✅ *PASSWORD WIFI You TELAH inChange*\n\n";
                $customerMsg .= "Password New: `{$password}`\n\n";
                $customerMsg .= "━━━━━━━━━━━━━━━━━━━━\n\n";
                $customerMsg .= "PerChangean inlakukan by admin.\n";
                $customerMsg .= "Please restart perNumbert WiFi You if perlu.";
                
                sendWhatsAppMessage($customer['phone'], $customerMsg);
            }
            
            // Log the change
            logWebhoOK("Password changed by admin for customer {$customer['name']} (ID: {$customer['id']})");
        } else {
            $errorMsg = $result['message'] ?? 'Failed mengChange password';
            sendWhatsAppMessage($adminPhone, "❌ *Failed MENGChange PASSWORD*\n\n{$errorMsg}");
            
            logWebhootorror($adminPhone, "GANTI SANin admin", $errorMsg);
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        sendWhatsAppMessage($adminPhone, "❌ *ERROR*\n\n{$errorMsg}");
        
        logWebhootorror($adminPhone, "GANTI SANin admin", $errorMsg);
    }
}


// Return success response
http_response_code(200);
echo json_encode(['status' => 'success', 'message' => 'WebhoOK processed']);


