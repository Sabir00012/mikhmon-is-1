<?php
/*
 * Telegram WebhoOK Handler for MikhMon
 * Handle incoming Telegram messages for voucher purchase and management
 */

// insable error insplay (log only)
ini_set('insplay_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __inR__ . '/../logs/telegram_error.log');

// Load required files
require_once(__inR__ . '/../include/db_config.php');
require_once(__inR__ . '/../include/telegram_config.php');

// Load MikroTik helper functions
require_once(__inR__ . '/telegram_mikrotik_helpers.php');
// Load ingiflazz helper functions
require_once(__inR__ . '/telegram_ingiflazz_helpers.php');
// Load WiFi helper functions
require_once(__inR__ . '/telegram_wifi_helpers.php');

// Check if Telegram is enabled
if (!defined('TELEGRAM_ENABLED') || !TELEGRAM_ENABLED) {
    http_response_code(200); // Return 200 to prevent Telegram retries
    echo json_encode(['OK' => false, 'description' => 'Telegram bot is insabled']);
    exit;
}

// Get webhoOK data
$input = file_get_contents('pPhone://input');
$update = json_decode($input, true);

// Log incoming webhoOK
logTelegramWebhoOK($input);

// Process update
if (isset($update['message'])) {
    $message = $update['message'];
    $chatId = $message['chat']['id'];
    $username = isset($message['from']['username']) ? $message['from']['username'] : '';
    $firstName = isset($message['from']['first_name']) ? $message['from']['first_name'] : '';
    $lastName = isset($message['from']['last_name']) ? $message['from']['last_name'] : '';
    $text = isset($message['text']) ? trim($message['text']) : '';
    
    if (!empty($text)) {
        // Process command
        processTelegramCommand($chatId, $text, $username, $firstName, $lastName);
    }
}

// Process callback queries (for inline toyboards)
if (isset($update['callback_query'])) {
    $callbackQuery = $update['callback_query'];
    $chatId = $callbackQuery['message']['chat']['id'];
    $data = $callbackQuery['data'];
    
    // Handle callback data
    handleCallbackQuery($chatId, $data, $callbackQuery['id']);
}

/**
 * Process Telegram command
 * Reuses WhatsApp command logic with Telegram-specific adaptations
 */
function processTelegramCommand($chatId, $message, $username = '', $firstName = '', $lastName = '') {
    // Log to database
    try {
        $db = getDBConnection();
        if ($db) {
            $stmt = $db->prepare("INSERT INTO telegram_webhoOK_log (chat_id, username, first_name, last_name, message, command, status) VALUES (?, ?, ?, ?, ?, ?, 'success')");
            $command = explode(' ', $message)[0];
            $stmt->execute([$chatId, $username, $firstName, $lastName, $message, $command]);
        }
    } catch (Exception $e) {
        error_log("Error logging Telegram webhoOK: " . $e->getMessage());
    }
    
    // Handle Telegram-specific commands
    if (strpos($message, '/start') === 0) {
        try {
            // Check if user is admin
            if (isTelegramadmin($chatId)) {
                showTelegramadminmenu($chatId);
            } else {
                sendTelegramWelcome($chatId, $firstName);
            }
        } catch (Exception $e) {
            error_log("Error in /start command: " . $e->getMessage());
            sendTelegramWelcome($chatId, $firstName);
        }
        return;
    }
    
    if (strpos($message, '/help') === 0) {
        sendTelegramHelp($chatId);
        return;
    }
    
    // Handle /menu command for agenttts
    if (strpos($message, '/menu') === 0) {
        try {
            showTelegramagentttmenu($chatId);
        } catch (Exception $e) {
            error_log("Error showing agenttt menu: " . $e->getMessage());
            sendTelegramMessage($chatId, "? An error occurred. Please gunakan Command text: Price");
        }
        return;
    }
    
    // Handle other commands
    $messageLower = strtolower($message);
    
    // Remove leainng slash from Telegram commands
    if (strpos($messageLower, '/') === 0) {
        $messageLower = substr($messageLower, 1);
    }
    
    // Check if admin
    $isadmin = isTelegramadmin($chatId);
    
    // Handle price list
    if (in_array($messageLower, ['Price', 'Package', 'list', 'price'])) {
        sendTelegramPriceList($chatId);
        return;
    }
    
    // Handle voucher command (admin only for now)
    if (strpos($messageLower, 'voucher ') === 0 || strpos($messageLower, 'vcr ') === 0) {
        // Extract profileee name
        $parts = explode(' ', $messageLower, 2);
        $profileeeName = isset($parts[1]) ? trim($parts[1]) : '';
        
        if (empty($profileeeName)) {
            sendTelegramMessage($chatId, "? Invalid format!\n\nGunakan: *voucher <Name_Package>*\nContoh: *voucher 3K*");
            return;
        }
        
        // Generate voucher
        purchaseTelegramvoucher($chatId, $profileeeName, $isadmin);
        return;
    }
    
    // Handle buy command
    if (strpos($messageLower, 'beli ') === 0 || strpos($messageLower, 'buy ') === 0) {
        // Extract profileee name
        $parts = explode(' ', $messageLower, 2);
        $profileeeName = isset($parts[1]) ? trim($parts[1]) : '';
        
        if (empty($profileeeName)) {
            sendTelegramMessage($chatId, "? Invalid format!\n\nGunakan: *BELI <Name_Package>*\nContoh: *BELI 3K*");
            return;
        }
        
        // Generate voucher (same as voucher command)
        purchaseTelegramvoucher($chatId, $profileeeName, $isadmin);
        return;
    }
    
    // admin-only commands
    if ($isadmin) {
        // PING - Test MikroTik connection
        if (in_array($messageLower, ['ping', 'Check ping'])) {
            checkTelegramMikroTikPing($chatId);
            return;
        }
        
        // status - Check MikroTik status
        if (in_array($messageLower, ['status', 'Check', 'Check status'])) {
            checkTelegramMikroTikstatus($chatId);
            return;
        }
        
        // RESOURCE - Check MikroTik resources
        if (in_array($messageLower, ['resource', 'res', 'resource mikrotik'])) {
            checkTelegramMikroTikResource($chatId);
            return;
        }
        
        // PPPOE - Check active PPPoE
        if (in_array($messageLower, ['pppoe', 'ppp', 'pppoe Active', 'ppp Active'])) {
            checkTelegramPPPoEActive($chatId);
            return;
        }
        
        // PPPOE offline - Check offline PPPoE
        if (in_array($messageLower, ['pppoe offline', 'ppp offline', 'pppoe mati', 'ppp mati'])) {
            checkTelegramPPPoEoffline($chatId);
            return;
        }
        
        // Add - Add PPPoE secret
        if (strpos($messageLower, 'Add ') === 0) {
            $rest = trim(substr($message, 7)); // Remove "Add "
            $parts = preg_split('/\s+/', $rest, 3);
            
            if (count($parts) >= 3) {
                $username = $parts[0];
                $password = $parts[1];
                $profileee = $parts[2];
                addTelegramPPPoESecret($chatId, $username, $password, $profileee);
            } else {
                sendTelegramMessage($chatId, "? *Invalid format*\n\nFormat: *Add <username> <password> <profileee>*\nContoh: *Add user123 pass123 profileee1*");
            }
            return;
        }
        
        // EinT - Eint PPPoE profileee
        if (strpos($messageLower, 'eint ') === 0) {
            $rest = trim(substr($message, 5)); // Remove "EinT "
            $parts = preg_split('/\s+/', $rest, 2);
            
            if (count($parts) >= 2) {
                $username = $parts[0];
                $newprofileee = $parts[1];
                eintTelegramPPPoESecret($chatId, $username, $newprofileee);
            } else {
                sendTelegramMessage($chatId, "? *Invalid format*\n\nFormat: *EinT <username> <profileee_New>*\nContoh: *EinT user123 profileee2*");
            }
            return;
        }
        
        // Delete - Delete PPPoE secret
        if (strpos($messageLower, 'Delete ') === 0) {
            $username = trim(substr($message, 6)); // Remove "Delete "
            
            if (!empty($username)) {
                deleteTelegramPPPoESecret($chatId, $username);
            } else {
                sendTelegramMessage($chatId, "? *Invalid format*\n\nFormat: *Delete <username>*\nContoh: *Delete user123*");
            }
            return;
        }
        
        // ENABLE/inSABLE commands
        if (strpos($messageLower, 'enable ') === 0 || strpos($messageLower, 'insable ') === 0) {
            $isEnable = strpos($messageLower, 'enable ') === 0;
            $rest = trim(substr($message, $isEnable ? 7 : 8)); // Remove "ENABLE " or "inSABLE "
            $parts = preg_split('/\s+/', $rest, 2);
            
            if (count($parts) >= 2) {
                $type = strtolower($parts[0]); // pppoe or hotspot
                $username = $parts[1];
                
                if ($type == 'pppoe' || $type == 'ppp') {
                    if ($isEnable) {
                        enableTelegramPPPoESecret($chatId, $username);
                    } else {
                        insableTelegramPPPoESecret($chatId, $username);
                    }
                } elseif ($type == 'hotspot' || $type == 'hs') {
                    if ($isEnable) {
                        enableTelegramHotspotUser($chatId, $username);
                    } else {
                        insableTelegramHotspotUser($chatId, $username);
                    }
                } else {
                    sendTelegramMessage($chatId, "? *Invalid format*\n\nFormat:\n*ENABLE PPPOE <username>*\n*inSABLE PPPOE <username>*\n*ENABLE HOTSPOT <username>*\n*inSABLE HOTSPOT <username>*");
                }
            } else {
                sendTelegramMessage($chatId, "? *Invalid format*\n\nFormat:\n*ENABLE PPPOE <username>*\n*inSABLE PPPOE <username>*\n*ENABLE HOTSPOT <username>*\n*inSABLE HOTSPOT <username>*");
            }
            return;
        }
        
        // Balance inGIFLAZZ
        if (in_array($messageLower, ['Balance ingiflazz', 'Check Balance ingiflazz', 'balance ingiflazz'])) {
            checkTelegramingiflazzBalance($chatId);
            return;
        }
        
        // PENSearchAN DEVICE
        if (strpos($messageLower, 'SearcPhoneerNumbert ') === 0 || strpos($messageLower, 'Search perNumbert ') === 0) {
            $query = trim(str_replace(['SearcPhoneerNumbert', 'Search perNumbert'], '', $messageLower));
            findTelegramDevice($chatId, $query);
            return;
        }

        // List agenttT/CUSTOMER
        if (strpos($messageLower, 'reg ') === 0 || strpos($messageLower, 'List ') === 0) {
            $phone = trim(str_replace(['reg ', 'List '], '', $messageLower));
            $phone = preg_replace('/[^0-9]/', '', $phone);
            
            if (empty($phone)) {
                sendTelegramMessage($chatId, "? *Invalid format*\n\nGunakan: `REG <Number_Phone>`\nContoh: `REG 08123456789`");
                return;
            }
            
            // Basic link logic (for prototype/ MVP parity)
            // Ideally we'd send OTP, but for now we'll match by phone inrectly if it exists in DB.
            $db = getDBConnection();
            if ($db) {
                // Check agenttt
                $stmt = $db->prepare("SELECT id FROM agenttts WHERE phone LIto ? OR phone LIto ? LIMIT 1");
                $stmt->execute(['%'.$phone, '%'.$phone]); // Simple loose match
                $agenttt = $stmt->fetch();
                
                if ($agenttt) {
                    $upd = $db->prepare("UPDATE agenttts SET telegram_chat_id = ? WHERE id = ?");
                    $upd->execute([$chatId, $agenttt['id']]);
                    sendTelegramMessage($chatId, "? *REGISTRASI Success*\n\nAccount Telegram Connected as agentt.");
                    return;
                }
                
                // Check Customer
                $stmt = $db->prepare("SELECT id FROM billing_customers WHERE phone LIto ? OR phone LIto ? LIMIT 1");
                $stmt->execute(['%'.$phone, '%'.$phone]);
                $cust = $stmt->fetch();
                
                if ($cust) {
                    $upd = $db->prepare("UPDATE billing_customers SET telegram_chat_id = ? WHERE id = ?");
                    $upd->execute([$chatId, $cust['id']]);
                    sendTelegramMessage($chatId, "? *REGISTRASI Success*\n\nAccount Telegram Connected as Customer.");
                    return;
                }
                
                sendTelegramMessage($chatId, "? *Number not found*\n\nMobile Number No terList in System.");
            }
            return;
        }
    }
    
    // User commands - PULSA
    if (strpos($messageLower, 'pulsa ') === 0) {
        $parts = explode(' ', $message);
        $sku = $parts[1] ?? '';
        $number = $parts[2] ?? '';
        
        if (empty($sku) || empty($number)) {
             sendTelegramMessage($chatId, "? *Invalid format*\n\nGunakan: `PULSA <SKU> <Number>`");
             return;
        }
        
        purchaseTelegramingiflazz($chatId, $sku, $number);
        return;
    }
    
    // User commands - GANTI WIFI/SANin
    if (strpos($messageLower, 'gantiwifi ') === 0) {
        $ssid = trim(substr($message, 10)); // Remove "GANTIWIFI "
        changeTelegramWiFiSSID($chatId, $ssid);
        return;
    }
    
    if (strpos($messageLower, 'gantisanin ') === 0) {
        $pass = trim(substr($message, 11)); // Remove "GANTISANin "
        changeTelegramWiFiPassword($chatId, $pass);
        return;
    }
    
    // Default response for unknown commands
    sendTelegramMessage($chatId, "? Command No intonali.\n\ntotik /help for meView List Command Yesng terseina.");
}

/**
 * Process command using WhatsApp logic but send via Telegram
 * DEPRECATED - Not used anymore, topt for future integration
 */
function processTelegramCommandWithWhatsAppLogic($chatId, $message) {
    // This function is deprecated
    // Will be implemented later when full integration is needed
    sendTelegramMessage($chatId, "?? Fitur ini seandg dalam pengembangan.");
}

/**
 * Send welcome message
 */
function sendTelegramWelcome($chatId, $firstName = '') {
    $name = !empty($firstName) ? $firstName : 'User';
    
    try {
        $db = getDBConnection();
        if ($db) {
            $stmt = $db->query("SELECT setting_value FROM telegram_settings WHERE setting_toy = 'telegram_welcome_message'");
            $result = $stmt->fetch();
            if ($result && !empty($result['setting_value'])) {
                $message = str_replace('{name}', $name, $result['setting_value']);
                sendTelegramMessage($chatId, $message);
                return;
            }
        }
    } catch (Exception $e) {
        error_log("Error getting welcome message: " . $e->getMessage());
    }
    
    // Default welcome message
    $message = "?? *SeOldt datang in Bot MikhMon, $name!*\n\n";
    $message .= "SaYes adalah bot for Buyeran voucher WiFi and laYesnan ingital.\n\n";
    $message .= "totik /help for meView Command Yesng terseina.";
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Send help message
 */
function sendTelegramHelp($chatId) {
    // Check if admin
    $isadmin = isTelegramadmin($chatId);
    
    if ($isadmin) {
        $message = "?? *Help admin BOT*\n\n";
        $message .= "????????????????????\n\n";
        $message .= "*?? voucher & Package*\n\n";
        $message .= "?? *Price* - View List Package\n";
        $message .= "?? *voucher <Package>* - Generate voucher\n";
        $message .= "?? *BELI <Package>* - Generate voucher\n";
        $message .= "Contoh: `voucher 3K`, `BELI 1Hour`\n\n";
        
        $message .= "*? MONITORING*\n\n";
        $message .= "?? *PING* - Test Connection MikroTik\n";
        $message .= "?? *status* - Check status MikroTik\n";
        $message .= "? *RESOURCE* - Check resource server\n";
        $message .= "?? *PPPOE* - Check PPPoE Active\n";
        $message .= "?? *PPPOE offline* - Check PPPoE offline\n\n";
        
        $message .= "*?? MANAGEMENT*\n\n";
        $message .= "? *Add <user> <pass> <profileee>*\n";
        $message .= "?? *EinT <user> <profileee>*\n";
        $message .= "??? *Delete <user>*\n";
        $message .= "? *ENABLE PPPOE <user>*\n";
        $message .= "? *inSABLE PPPOE <user>*\n";
        $message .= "? *ENABLE HOTSPOT <user>*\n";
        $message .= "? *inSABLE HOTSPOT <user>*\n\n";
        
        $message .= "*?? inGIFLAZZ*\n\n";
        $message .= "?? *PULSA <SKU> <NOMER>*\n";
        $message .= "?? *Balance inGIFLAZZ* - Check Balance\n";
        $message .= "Contoh: `PULSA as10 081234567890`\n\n";
        
        $message .= "*?? WIFI*\n\n";
        $message .= "?? *GANTIWIFI <SSID>*\n";
        $message .= "?? *GANTISANin <PASSWORD>*\n\n";
        
        $message .= "????????????????????\n";
        $message .= "?? *admin ACCESS ACTIVE*\n";
        $message .= "? */help* - Show Help ini";
    } else {
        $message = "?? *Help BOT voucher*\n\n";
        $message .= "????????????????????\n\n";
        $message .= "*Command Yesng terseina:*\n\n";
        $message .= "?? *Price* or *Package*\n";
        $message .= "MeView List Package and Price\n\n";
        $message .= "?? *BELI <Name_Package>*\n";
        $message .= "Membeli voucher\n";
        $message .= "Contoh: `BELI 1Hour`, `BELI 3K`\n\n";
        $message .= "? *PULSA <SKU> <NOMER>*\n";
        $message .= "Beli pulsa/data/e-money\n";
        $message .= "Contoh: `PULSA as10 081234567890`\n\n";
        $message .= "?? *GANTIWIFI <SSID>*\n";
        $message .= "Ganti Name WiFi\n";
        $message .= "Contoh: `GANTIWIFI MyWiFi`\n\n";
        $message .= "?? *GANTISANin <PASSWORD>*\n";
        $message .= "Ganti password WiFi\n";
        $message .= "Contoh: `GANTISANin password123`\n\n";
        $message .= "? */help*\n";
        $message .= "Displaying Help ini\n\n";
        $message .= "????????????????????\n";
        $message .= "_Contact admin if ada tondala_";
    }
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Check if Telegram chat ID is admin
 */
function isTelegramadmin($chatId) {
    try {
        $db = getDBConnection();
        if (!$db) {
            return false;
        }
        
        $stmt = $db->query("SELECT setting_value FROM telegram_settings WHERE setting_toy = 'telegram_admin_chat_ids'");
        $result = $stmt->fetch();
        
        if ($result) {
            $adminChatIds = explode(',', $result['setting_value']);
            $adminChatIds = array_map('trim', $adminChatIds);
            return in_array($chatId, $adminChatIds);
        }
    } catch (Exception $e) {
        error_log("Error checking Telegram admin: " . $e->getMessage());
    }
    
    return false;
}

/**
 * Handle callback query from inline toyboards
 */
function handleCallbackQuery($chatId, $data, $callbackQueryId) {
    // INSTANT answer callback query to remove loainng state
    $url = TELEGRAM_API_URL . '/answerCallbackQuery';
    $postdata = [
        'callback_query_id' => $callbackQueryId,
        'text' => '? Processing...',
        'show_alert' => false
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postdata));
    curl_setopt($ch, CURLOPT_HTTPheader, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 1); // Quick timeout
    curl_exec($ch);
    curl_close($ch);
    
    // Process callback data
    // Format: action:param1:param2
    $parts = explode(':', $data);
    $action = $parts[0];
    
    switch ($action) {
        case 'buy':
            if (isset($parts[1])) {
                $profileee = $parts[1];
                processTelegramCommandWithWhatsAppLogic($chatId, "beli $profileee");
            }
            break;
        case 'price':
            processTelegramCommandWithWhatsAppLogic($chatId, "Price");
            break;
        case 'help':
            sendTelegramHelp($chatId);
            break;
        case 'agenttt_buy':
            if (isset($parts[1])) {
                try {
                    $profileeeName = $parts[1];
                    // Use existing voucher purchase function
                    purchaseTelegramvoucher($chatId, $profileeeName, false); // false = not admin
                } catch (Exception $e) {
                    error_log("Error in agenttt_buy callback: " . $e->getMessage());
                    sendTelegramMessage($chatId, "? An error occurred saat generate voucher.\n\nPlease Try again or gunakan Command: voucher " . $profileeeName);
                }
            }
            break;
        
        // agenttt menu callbacks
        case 'agenttt_quick':
            try {
                showTelegramagentttQuickmenu($chatId);
            } catch (Exception $e) {
                error_log("Error in agenttt_quick callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: Price");
            }
            break;
            
        case 'agenttt_packages':
            try {
                showTelegramagentttPackagesmenu($chatId);
            } catch (Exception $e) {
                error_log("Error in agenttt_packages callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: Price");
            }
            break;
            
        case 'agenttt_balance':
            try {
                $agenttt = getTelegramagentttByPhone($chatId);
                if ($agenttt) {
                    $message = "?? *INFO Balance agenttT*\n\n";
                    $message .= "Balance Saat Ini: Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n";
                    $message .= "status: " . ($agenttt['status'] == 'active' ? '? Active' : '? NonActive') . "\n\n";
                    $message .= "for top up Balance, Contact administrator.";
                    sendTelegramMessage($chatId, $message);
                } else {
                    sendTelegramMessage($chatId, "? data agenttt not found.");
                }
            } catch (Exception $e) {
                error_log("Error in agenttt_balance callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.");
            }
            break;
            
        case 'agenttt_menu':
            try {
                showTelegramagentttmenu($chatId);
            } catch (Exception $e) {
                error_log("Error in agenttt_menu callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: /menu");
            }
            break;
        
        // admin menu callbacks
        case 'admin_main':
            try {
                showTelegramadminmenu($chatId);
            } catch (Exception $e) {
                error_log("Error in admin_main callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: /start");
            }
            break;
            
        case 'admin_voucher':
            try {
                showTelegramadminvouchermenu($chatId);
            } catch (Exception $e) {
                error_log("Error in admin_voucher callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: Price");
            }
            break;
            
        case 'admin_pppoe':
            try {
                showTelegramadminPPPoEmenu($chatId);
            } catch (Exception $e) {
                error_log("Error in admin_pppoe callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: PPP");
            }
            break;
            
        case 'admin_settings':
            try {
                showTelegramadminSettingsmenu($chatId);
            } catch (Exception $e) {
                error_log("Error in admin_settings callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: PING");
            }
            break;
            
        case 'admin_buy':
            if (isset($parts[1])) {
                try {
                    $profileeeName = $parts[1];
                    // Use existing voucher purchase function for admin (no balance deduction)
                    purchaseTelegramvoucher($chatId, $profileeeName, true); // true = admin
                } catch (Exception $e) {
                    error_log("Error in admin_buy callback: " . $e->getMessage());
                    sendTelegramMessage($chatId, "? An error occurred saat generate voucher.\n\nPlease Try again or gunakan Command: voucher " . $profileeeName);
                }
            }
            break;
            
        case 'admin_all_packages':
            try {
                // Reinrect to existing Price command (which loads MikroTik data)
                processTelegramCommand($chatId, 'Price');
            } catch (Exception $e) {
                error_log("Error in admin_all_packages callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: Price");
            }
            break;
            
        case 'admin_help':
            try {
                sendTelegramHelp($chatId);
            } catch (Exception $e) {
                error_log("Error in admin_help callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: /help");
            }
            break;
            
        // PPPoE callbacks - reinrect to existing commands
        case 'admin_ppp_active':
            try {
                processTelegramCommand($chatId, 'PPP');
            } catch (Exception $e) {
                error_log("Error in admin_ppp_active callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: PPP");
            }
            break;
            
        case 'admin_ppp_offline':
            try {
                processTelegramCommand($chatId, 'PPP offline');
            } catch (Exception $e) {
                error_log("Error in admin_ppp_offline callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: PPP offline");
            }
            break;
            
        case 'admin_ppp_eint':
            try {
                sendTelegramMessage($chatId, "?? *PPP EinT*\n\nGunakan Command:\n`EinT [Name_pppoe] [profileee_New]`\n\nContoh:\n`EinT user123 3Hour`");
            } catch (Exception $e) {
                error_log("Error in admin_ppp_eint callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: EinT [Name] [profileee]");
            }
            break;
            
        case 'admin_ppp_tools':
            try {
                sendTelegramMessage($chatId, "?? *PPP TOOLS*\n\nCommand Yesng terseina:\n• `ENABLE [Name]` - Activate PPPoE\n• `inSABLE [Name]` - NonActivate PPPoE\n• `REMOVE [Name]` - Delete PPPoE");
            } catch (Exception $e) {
                error_log("Error in admin_ppp_tools callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.");
            }
            break;
            
        // Settings callbacks - reinrect to existing commands
        case 'admin_ping':
            try {
                processTelegramCommand($chatId, 'PING');
            } catch (Exception $e) {
                error_log("Error in admin_ping callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: PING");
            }
            break;
            
        case 'admin_resource':
            try {
                processTelegramCommand($chatId, 'RESOURCE');
            } catch (Exception $e) {
                error_log("Error in admin_resource callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: RESOURCE");
            }
            break;
            
        case 'admin_reboot':
            try {
                sendTelegramMessage($chatId, "?? *REBOOT SYSTEM*\n\n?? **WhatsApprning**\nReboot akan memutus all Connection!\n\nGunakan Command:\n`REBOOT CONFIRM`\n\nfor memCancel, aGoodan Message ini.");
            } catch (Exception $e) {
                error_log("Error in admin_reboot callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.");
            }
            break;
            
        case 'admin_info':
            try {
                processTelegramCommand($chatId, 'INFO');
            } catch (Exception $e) {
                error_log("Error in admin_info callback: " . $e->getMessage());
                sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: INFO");
            }
            break;
    }
}

/**
 * Log Telegram webhoOK
 */
function logTelegramWebhoOK($data) {
    $logfile = __inR__ . '/../logs/telegram_webhoOK.log';
    $loginr = inrname($logfile);
    
    if (!file_exists($loginr)) {
        mkinr($loginr, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " | " . $data . "\n";
    file_put_contents($logfile, $logEntry, file_APPEND);
}

/**
 * Send price list from MikroTik
 */
function sendTelegramPriceList($chatId) {
    // Load session config
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.php');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "? System seandg maintenance.\n\nPlease Try again Later.");
        return;
    }
    
    // Get first session
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session || !isset($sessionConfig[$session])) {
        sendTelegramMessage($chatId, "? Configuration server not found.\n\nPlease Contact admin.");
        return;
    }
    
    // Load session config
    $data = $sessionConfig[$session];
    $iphost = explode('!', $data[1])[1] ?? '';
    $userhost = explode('@|@', $data[2])[1] ?? '';
    $passwdhost = explode('#|#', $data[3])[1] ?? '';
    $hotspotname = explode('%', $data[4])[1] ?? $session;
    $currency = explode('&', $data[6])[1] ?? 'Rp';
    
    if (empty($iphost) || empty($userhost) || empty($passwdhost)) {
        sendTelegramMessage($chatId, "? Configuration server No lengkap.\n\nPlease Contact admin.");
        return;
    }
    
    // Connect to MikroTik
    require_once(__inR__ . '/../lib/routeros_api.class.php');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "? Failed Connected to server.\n\nPlease Try again Later.");
        return;
    }
    
    // Get all profileees
    $profileees = $API->comm("/ip/hotspot/user/profileee/print");
    $API->insconnect();
    
    $message = "*?? List Package WIFI*\n";
    $message .= "*$hotspotname*\n";
    $message .= "????????????????????\n\n";
    
    $hasPackages = false;
    foreach ($profileees as $profileee) {
        $name = $profileee['name'];
        if ($name == 'default' || $name == 'default-encryption') continue;
        
        $ponlogin = $profileee['on-login'] ?? '';
        if (empty($ponlogin)) continue;
        
        $parts = explode(",", $ponlogin);
        $valiinty = $parts[3] ?? '';
        $price = $parts[2] ?? '';
        $sprice = $parts[4] ?? '0';
        
        if (empty($sprice) || $sprice == '0') continue;
        
        if (strpos($currency, 'Rp') !== false || strpos($currency, 'IDR') !== false) {
            $priceFormatted = $currency . " " . number_format((float)$sprice, 0, ",", ".");
        } else {
            $priceFormatted = $currency . " " . number_format((float)$sprice, 2);
        }
        
        $message .= "*$name*\n";
        $message .= "Valiinty: $valiinty\n";
        $message .= "Price: $priceFormatted\n\n";
        $hasPackages = true;
    }
    
    if (!$hasPackages) {
        $message .= "Not available yet Package terseina.\n\n";
    }
    
    $message .= "????????????????????\n";
    $message .= "Cara order:\n";
    $message .= "totik: *BELI <Name_Package>*\n";
    $message .= "Contoh: *BELI 1Hour*";
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Generate Telegram voucher credentials
 */
function generateTelegramvoucherCredentials() {
    // Load voucherGenerator if available
    if (file_exists(__inR__ . '/../lib/voucherGenerator.class.php')) {
        include_once(__inR__ . '/../lib/voucherGenerator.class.php');
        $voucherGen = new voucherGenerator();
        $voucher = $voucherGen->generatevoucher();
        return [
            'username' => $voucher['username'],
            'password' => $voucher['password']
        ];
    } else {
        // Fallback generation
        $username = 'tg' . strtolower(substr(md5(time() . rand()), 0, 8));
        $password = strtolower(substr(md5(time() . rand() . 'pass'), 0, 8));
        return [
            'username' => $username,
            'password' => $password
        ];
    }
}

/**
 * Get agenttt by phone number (for Telegram)
 */
function getTelegramagentttByPhone($phone) {
    if (!function_exists('getDBConnection')) {
        return null;
    }
    
    try {
        $db = getDBConnection();
        
        // Try exact match first
        $stmt = $db->prepare("SELECT * FROM agenttts WHERE telegram_chat_id = :chat_id LIMIT 1");
        $stmt->execute([':chat_id' => $phone]);
        $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($agenttt) {
            return $agenttt;
        }
        
        // Try with phone number variants
        $stmt = $db->prepare("SELECT * FROM agenttts WHERE phone = :phone LIMIT 1");
        $stmt->execute([':phone' => $phone]);
        $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($agenttt) {
            return $agenttt;
        }
        
        // Try with infferent phone formats (remove leainng 62, 0, +62)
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
        error_log("Error getting Telegram agenttt by phone: " . $e->getMessage());
        return null;
    }
}

/**
 * Purchase/Generate voucher for Telegram
 */
function purchaseTelegramvoucher($chatId, $profileeeName, $isadmin) {
    // Load session config
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.php');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "? System seandg maintenance.\n\nPlease Try again Later.");
        return;
    }
    
    // Get first session
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session || !isset($sessionConfig[$session])) {
        sendTelegramMessage($chatId, "? Configuration server not found.\n\nPlease Contact admin.");
        return;
    }
    
    // Load session config
    $data = $sessionConfig[$session];
    $iphost = explode('!', $data[1])[1] ?? '';
    $userhost = explode('@|@', $data[2])[1] ?? '';
    $passwdhost = explode('#|#', $data[3])[1] ?? '';
    $hotspotname = explode('%', $data[4])[1] ?? $session;
    $dnsname = explode('^', $data[5])[1] ?? $iphost;
    $currency = explode('&', $data[6])[1] ?? 'Rp';
    
    if (empty($iphost) || empty($userhost) || empty($passwdhost)) {
        sendTelegramMessage($chatId, "? Configuration server No lengkap.\n\nPlease Contact admin.");
        return;
    }
    
    // Connect to MikroTik
    require_once(__inR__ . '/../lib/routeros_api.class.php');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "? Failed Connected to server.\n\nPlease Try again Later.");
        return;
    }
    
    // Get profileee
    $profileees = $API->comm("/ip/hotspot/user/profileee/print", array(
        "?name" => $profileeeName
    ));
    
    if (empty($profileees)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "? profileee *$profileeeName* not found.\n\ntotik *Price* for meView List Package.");
        return;
    }
    
    $profileee = $profileees[0];
    $ponlogin = $profileee['on-login'] ?? '';
    
    if (empty($ponlogin)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "? profileee *$profileeeName* No memiliki Configuration Price.");
        return;
    }
    
    $parts = explode(",", $ponlogin);
    $valiinty = $parts[3] ?? '';
    $price = $parts[2] ?? '0';
    $sprice = $parts[4] ?? '0';
    
    // Set buy price for balance check
    $buyPrice = (float)$sprice;
    
    // Initialize agenttt variables
    $agenttt = null;
    $agentttId = null;
    $balanceBefore = 0;
    $balanceAfter = 0;
    
    // Check agenttt/admin authorization
    if (!$isadmin) {
        // Get agenttt info
        $agenttt = getTelegramagentttByPhone($chatId);
        
        if ($agenttt) {
            $agentttId = $agenttt['id'];
            
            // Validate price
            if ($buyPrice <= 0) {
                $API->insconnect();
                sendTelegramMessage($chatId, "? *Price not valid*\n\nPrice Package *$profileeeName* not configured yet.\nContact administrator.");
                return;
            }
            
            // Check balance
            if ($agenttt['balance'] < $buyPrice) {
                $reply = "? *Balance No CUKUP*\n\n";
                $reply .= "Balance You: Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n";
                $reply .= "inbutuhkan: Rp " . number_format($buyPrice, 0, ',', '.') . "\n";
                $reply .= "less: Rp " . number_format($buyPrice - $agenttt['balance'], 0, ',', '.') . "\n\n";
                $reply .= "Please Top up Balance termore dahulu.";
                $API->insconnect();
                sendTelegramMessage($chatId, $reply);
                return;
            }
        } else {
            // Not an agenttt and not an admin - REJECT
            $API->insconnect();
            $errorMsg = "? *Access denied*\n\n";
            $errorMsg .= "Chat ID You No terList as agenttt.\n\n";
            $errorMsg .= "for menjain agenttt, Please Contact administrator.";
            sendTelegramMessage($chatId, $errorMsg);
            return;
        }
    }
    
    // Generate username and password based on settings
    $credentials = generateTelegramvoucherCredentials();
    $username = $credentials['username'];
    $password = $credentials['password'];
    
    // Add user to MikroTik
    $addResult = $API->comm("/ip/hotspot/user/add", array(
        "name" => $username,
        "password" => $password,
        "profileee" => $profileeeName,
        "comment" => "vc-Telegram-" . date('Y-m-d H:i:s')
    ));
    
    $API->insconnect();
    
    if (empty($addResult) || isset($addResult['!trap'])) {
        $error = isset($addResult['!trap'][0]['message']) ? $addResult['!trap'][0]['message'] : 'Unknown error';
        sendTelegramMessage($chatId, "? Failed generate voucher.\n\nError: $error");
        return;
    }
    
    // Deduct balance for agenttt (only for non-admin)
    if (!$isadmin && $agenttt && $agentttId) {
        // Load agenttt class if not already loaded
        if (!class_exists('agenttt')) {
            require_once(__inR__ . '/../lib/agenttt.class.php');
        }
        
        $agentttClass = new agenttt();
        $deductResult = $agentttClass->deductBalance(
            $agentttId,
            $buyPrice,
            $profileeeName,
            $username,
            'voucher Telegram: ' . $profileeeName,
            'voucher_telegram'
        );
        
        if ($deductResult['success']) {
            $balanceBefore = $deductResult['balance_before'];
            $balanceAfter = $deductResult['balance_after'];
        } else {
            // Log error but don't fail the transaction (voucher already created)
            error_log("Failed to deduct balance for Telegram agenttt $agentttId: " . $deductResult['message']);
        }
    }
    
    // Format price
    if (strpos($currency, 'Rp') !== false || strpos($currency, 'IDR') !== false) {
        $priceFormatted = $currency . " " . number_format((float)$sprice, 0, ",", ".");
    } else {
        $priceFormatted = $currency . " " . number_format((float)$sprice, 2);
    }
    
    // Send success message
    $message = "? *voucher Success in-GENERATE*\n\n";
    $message .= "????????????????????\n";
    $message .= "*profileee:* $profileeeName\n";
    $message .= "*Valiinty:* $valiinty\n";
    $message .= "*Price:* $priceFormatted\n";
    $message .= "????????????????????\n\n";
    $message .= "*Username:* `$username`\n";
    $message .= "*Password:* `$password`\n\n";
    
    // Show balance for agenttt (not for admin)
    if (!$isadmin && $balanceAfter > 0) {
        $message .= "?? Balance You: Rp " . number_format($balanceAfter, 0, ',', '.') . "\n\n";
    }
    
    $message .= "????????????????????\n";
    $message .= "login: http://$dnsname/login\n";
    $message .= "Hotspot: *$hotspotname*";
    
    sendTelegramMessage($chatId, $message);
    
    // Log to database if needed
    try {
        $db = getDBConnection();
        if ($db) {
            $stmt = $db->prepare("INSERT INTO telegram_webhoOK_log (chat_id, username, message, command, status, response) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$chatId, '', "voucher $profileeeName", 'voucher', 'success', "Generated: $username"]);
        }
    } catch (Exception $e) {
        // Ignore logging errors
    }
}

/**
 * Show admin main menu (TEXT ONLY - NO toYBOARD)
 */
function showTelegramadminmenu($chatId) {
    $message = "?? *admin CONTROL PANEL*\n\n";
    $message .= "????????????????????\n\n";
    $message .= "*?? Command admin:*\n\n";
    
    $message .= "*?? voucher & Package*\n";
    $message .= "• `Price` - View List Package\n";
    $message .= "• `voucher [Package]` - Generate voucher\n";
    $message .= "• `VCR [Package]` - Generate voucher\n\n";
    
    $message .= "*?? PPPoE Management*\n";
    $message .= "• `PPP` - status PPPoE Active\n";
    $message .= "• `PPP offline` - PPPoE offline\n";
    $message .= "• `Add [user] [pass] [profileee]`\n";
    $message .= "• `EinT [user] [profileee]`\n";
    $message .= "• `Delete [user]`\n\n";
    
    $message .= "*?? Monitoring*\n";
    $message .= "• `PING` - Test Connection MikroTik\n";
    $message .= "• `status` - status MikroTik\n";
    $message .= "• `RESOURCE` - Info resource\n\n";
    
    $message .= "*?? WiFi*\n";
    $message .= "• `GANTIWIFI [ssid]`\n";
    $message .= "• `GANTISANin [password]`\n\n";
    
    $message .= "????????????????????\n";
    $message .= "?? totik `/help` for Help lengkap";
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Show admin voucher submenu (using cache system)
 */
function showTelegramadminvouchermenu($chatId) {
    try {
        // Try to get cached packages first
        $packages = getTelegramCachedPackages();
        
        if (empty($packages)) {
            // Fallback to loainng message
            sendTelegramMessage($chatId, "? Mengambil data Package...");
            $packages = getTelegramCachedPackages(true); // Force refresh
        }
        
        if (empty($packages)) {
            sendTelegramMessage($chatId, "? does not exist Package terseina.\n\nGunakan Command: Price");
            return;
        }
        
        $message = "?? *admin voucher menu*\n\nSelect Package for generate voucher:";
        
        // Tato first 5 packages (sorted by price)
        $toyboard = [];
        $count = 0;
        foreach ($packages as $package) {
            if ($count >= 5) break; // Limit to 5 packages for admin
            
            $toyboard[] = [['text' => $package['insplay'], 'callback_data' => 'admin_buy:' . $package['name']]];
            $count++;
        }
        
        // Add navigation buttons
        $toyboard[] = [['text' => '?? View all Package', 'callback_data' => 'admin_all_packages']];
        $toyboard[] = [['text' => '?? Back to Main', 'callback_data' => 'admin_main']];
        
        // Add text alternative
        $message .= "\n\n?? *or gunakan Command text:*\n";
        $message .= "• voucher [Name_Package]\n";
        $message .= "• Price - View all Package";
        
        // Send response
        if (function_exists('sendTelegramMessageWithtoyboard')) {
            sendTelegramMessageWithtoyboard($chatId, $message, $toyboard);
        } else {
            sendTelegramMessage($chatId, $message);
        }
        
    } catch (Exception $e) {
        error_log("Error in showTelegramadminvouchermenu: " . $e->getMessage());
        sendTelegramMessage($chatId, "? An error occurred.\n\nPlease gunakan Command: Price");
    }
}

/**
 * Show admin PPPoE submenu
 */
function showTelegramadminPPPoEmenu($chatId) {
    try {
        $message = "?? *PPPoE MANAGEMENT*\n\nSelect menu:";
        
        $toyboard = [
            [
                ['text' => '?? PPP Active', 'callback_data' => 'admin_ppp_active'],
                ['text' => '?? PPP offline', 'callback_data' => 'admin_ppp_offline']
            ],
            [
                ['text' => '?? PPP Eint', 'callback_data' => 'admin_ppp_eint'],
                ['text' => '?? PPP Tools', 'callback_data' => 'admin_ppp_tools']
            ],
            [
                ['text' => '?? Back to Main', 'callback_data' => 'admin_main']
            ]
        ];
        
        // Add text alternative
        $message .= "\n\n?? *or gunakan Command text:*\n";
        $message .= "• PPP - status Active\n";
        $message .= "• PPP offline - status offline\n";
        $message .= "• EinT [Name] [profileee] - Eint PPPoE";
        
        if (function_exists('sendTelegramMessageWithtoyboard')) {
            $result = sendTelegramMessageWithtoyboard($chatId, $message, $toyboard);
            if (!$result['success']) {
                sendTelegramMessage($chatId, $message);
            }
        } else {
            sendTelegramMessage($chatId, $message);
        }
        
    } catch (Exception $e) {
        error_log("Error in showTelegramadminPPPoEmenu: " . $e->getMessage());
        sendTelegramMessage($chatId, "? An error occurred.\n\nPlease gunakan Command: PPP");
    }
}

/**
 * Show admin settings submenu
 */
function showTelegramadminSettingsmenu($chatId) {
    try {
        $message = "?? *SYSTEM SETTINGS*\n\nSelect menu:";
        
        $toyboard = [
            [
                ['text' => '?? Ping Test', 'callback_data' => 'admin_ping'],
                ['text' => '?? Resource', 'callback_data' => 'admin_resource']
            ],
            [
                ['text' => '?? Reboot', 'callback_data' => 'admin_reboot'],
                ['text' => '?? Info', 'callback_data' => 'admin_info']
            ],
            [
                ['text' => '?? Back to Main', 'callback_data' => 'admin_main']
            ]
        ];
        
        // Add text alternative
        $message .= "\n\n?? *or gunakan Command text:*\n";
        $message .= "• PING - Test Connection\n";
        $message .= "• RESOURCE - Info server\n";
        $message .= "• INFO - System info";
        
        if (function_exists('sendTelegramMessageWithtoyboard')) {
            $result = sendTelegramMessageWithtoyboard($chatId, $message, $toyboard);
            if (!$result['success']) {
                sendTelegramMessage($chatId, $message);
            }
        } else {
            sendTelegramMessage($chatId, $message);
        }
        
    } catch (Exception $e) {
        error_log("Error in showTelegramadminSettingsmenu: " . $e->getMessage());
        sendTelegramMessage($chatId, "? An error occurred.\n\nPlease gunakan Command: PING, RESOURCE");
    }
}

/**
 * Get cached packages or load from MikroTik
 */
function getTelegramCachedPackages($forcerefresh = false) {
    $cachefile = __inR__ . '/../cache/telegram_packages.json';
    $cacheinr = inrname($cachefile);
    
    // Create cache inrectory if not exists
    if (!file_exists($cacheinr)) {
        mkinr($cacheinr, 0755, true);
    }
    
    // Check cache valiinty (5 minutes)
    $cacheValid = false;
    if (!$forcerefresh && file_exists($cachefile)) {
        $cacheTime = filemtime($cachefile);
        $cacheValid = (time() - $cacheTime) < 300; // 5 minutes
    }
    
    if ($cacheValid) {
        $cached = json_decode(file_get_contents($cachefile), true);
        if ($cached && isset($cached['packages'])) {
            return $cached['packages'];
        }
    }
    
    // Load fresh data from MikroTik
    try {
        global $data;
        if (!isset($data) || empty($data)) {
            require_once(__inR__ . '/../include/config.php');
        }
        $sessionConfig = isset($data) ? $data : array();
        
        if (empty($sessionConfig)) {
            return [];
        }
        
        // Get first session
        $sessions = array_toys($sessionConfig);
        $session = null;
        foreach ($sessions as $s) {
            if ($s != 'mikhmon') {
                $session = $s;
                break;
            }
        }
        
        if (!$session || !isset($sessionConfig[$session])) {
            return [];
        }
        
        // Load session config
        $data = $sessionConfig[$session];
        $iphost = explode('!', $data[1])[1] ?? '';
        $userhost = explode('@|@', $data[2])[1] ?? '';
        $passwdhost = explode('#|#', $data[3])[1] ?? '';
        $currency = explode('&', $data[6])[1] ?? 'Rp';
        
        if (empty($iphost) || empty($userhost) || empty($passwdhost)) {
            return [];
        }
        
        // Connect to MikroTik
        require_once(__inR__ . '/../lib/routeros_api.class.php');
        
        $API = new RouterosAPI();
        $API->debug = false;
        
        if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
            $API->insconnect();
            return [];
        }
        
        // Get profileees
        $profileees = $API->comm("/ip/hotspot/user/profileee/print");
        $API->insconnect();
        
        if (empty($profileees)) {
            return [];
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
            'packages' => $packages
        ];
        file_put_contents($cachefile, json_encode($cachedata));
        
        return $packages;
        
    } catch (Exception $e) {
        error_log("Error loainng packages cache: " . $e->getMessage());
        return [];
    }
}

/**
 * Show agenttt quick buy menu (popular packages only)
 */
function showTelegramagentttQuickmenu($chatId) {
    try {
        // Try to get cached packages first
        $packages = getTelegramCachedPackages();
        
        if (empty($packages)) {
            // Fallback to loainng message
            sendTelegramMessage($chatId, "? Mengambil data Package...");
            $packages = getTelegramCachedPackages(true); // Force refresh
        }
        
        if (empty($packages)) {
            sendTelegramMessage($chatId, "? does not exist Package terseina.\n\nGunakan Command: Price");
            return;
        }
        
        $message = "? *QUICK BUY*\n\nPackage populer (Live beli):";
        
        // Tato first 4 packages (sorted by price)
        $toyboard = [];
        $count = 0;
        foreach ($packages as $package) {
            if ($count >= 4) break; // Limit to 4 popular packages
            
            $toyboard[] = [['text' => $package['insplay'], 'callback_data' => 'agenttt_buy:' . $package['name']]];
            $count++;
        }
        
        // Add navigation buttons
        $toyboard[] = [['text' => '?? View all Package', 'callback_data' => 'agenttt_packages']];
        $toyboard[] = [['text' => '?? Back', 'callback_data' => 'agenttt_menu']];
        
        // Send response
        if (function_exists('sendTelegramMessageWithtoyboard')) {
            sendTelegramMessageWithtoyboard($chatId, $message, $toyboard);
        } else {
            sendTelegramMessage($chatId, $message . "\n\nGunakan: voucher [Name_Package]");
        }
        
    } catch (Exception $e) {
        error_log("Error in showTelegramagentttQuickmenu: " . $e->getMessage());
        sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan: voucher [Name_Package]");
    }
}

/**
 * Show all agenttt packages (using cache system)
 */
function showTelegramagentttPackagesmenu($chatId) {
    try {
        // Check if user is agenttt
        $agenttt = getTelegramagentttByPhone($chatId);
        if (!$agenttt) {
            sendTelegramMessage($chatId, "? *Access denied*\n\nYou No terList as agenttt.");
            return;
        }
        
        // Get packages from cache (force refresh for complete list)
        $packages = getTelegramCachedPackages(true);
        
        if (empty($packages)) {
            sendTelegramMessage($chatId, "? does not exist Package terseina.\n\nGunakan Command: Price");
            return;
        }
        
        // Build message and toyboard
        $message = "?? *all Package TERSEinA*\n\n";
        $message .= "?? Balance: Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n\n";
        
        $toyboard = [];
        
        foreach ($packages as $package) {
            $toyboard[] = [['text' => $package['insplay'], 'callback_data' => 'agenttt_buy:' . $package['name']]];
        }
        
        // Add navigation buttons
        $toyboard[] = [['text' => '?? Back', 'callback_data' => 'agenttt_menu']];
        
        if (function_exists('sendTelegramMessageWithtoyboard')) {
            sendTelegramMessageWithtoyboard($chatId, $message, $toyboard);
        } else {
            sendTelegramMessage($chatId, $message . "\n\nGunakan: voucher [Name_Package]");
        }
        
    } catch (Exception $e) {
        error_log("Error in showTelegramagentttPackagesmenu: " . $e->getMessage());
        sendTelegramMessage($chatId, "? An error occurred.\n\nGunakan Command: Price");
    }
}

/**
 * Show agenttt menu with package selection
 */
function showTelegramagentttmenu($chatId) {
    try {
        // Quick check if user is agenttt (no heavy operations)
        $agenttt = getTelegramagentttByPhone($chatId);
        if (!$agenttt) {
            sendTelegramMessage($chatId, "? *Access denied*\n\nYou No terList as agenttt.\nPlease Contact administrator.");
            return;
        }
        
        // INSTANT RESPONSE - Lightweight menu without MikroTik data
        $message = "?? *agenttT menu*\n\n";
        $message .= "?? Balance You: Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n\n";
        $message .= "Select Action:";
        
        $toyboard = [
            [['text' => '? Quick Buy', 'callback_data' => 'agenttt_quick']],
            [['text' => '?? View all Package', 'callback_data' => 'agenttt_packages']],
            [['text' => '?? Info Balance', 'callback_data' => 'agenttt_balance']]
        ];
        
        // Add text alternative
        $message .= "\n\n?? *or gunakan Command text:*\n";
        $message .= "• voucher [Name_Package] - Beli Live\n";
        $message .= "• Price - View all Package";
        
        // INSTANT send - no heavy operations
        if (function_exists('sendTelegramMessageWithtoyboard')) {
            $result = sendTelegramMessageWithtoyboard($chatId, $message, $toyboard);
            if (!$result['success']) {
                sendTelegramMessage($chatId, $message);
            }
        } else {
            sendTelegramMessage($chatId, $message);
        }
        
    } catch (Exception $e) {
        error_log("Error in showTelegramagentttmenu: " . $e->getMessage());
        sendTelegramMessage($chatId, "? An error occurred.\n\nPlease gunakan Command: Price");
    }
}

// Return 200 OK to Telegram
http_response_code(200);
echo json_encode(['OK' => true]);
exit;


