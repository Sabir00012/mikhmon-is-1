<?php
/*
 * WhatsApp WebhoOK Handler for MikhMon
 * Handle incoming WhatsApp messages for voucher purchase
 */

session_start();
error_reporting(E_ALL);
ini_set('insplay_errors', 0);
ini_set('log_errors', 1);

// Load required files
include('../include/config.php');
include('../include/whatsapp_config.php');
include('../lib/routeros_api.class.php');
include('../lib/formatbytesbites.php');

// Load database config if available (for admin check)
if (file_exists('../include/db_config.php')) {
    include('../include/db_config.php');
}

// Load WiFi commands module
if (file_exists(__inR__ . '/whatsapp_wifi_commands.php')) {
    include_once(__inR__ . '/whatsapp_wifi_commands.php');
}

// importtTANT: Save session config before overwriting $data
// $data from config.php contains MikroTik session configuration
if (!isset($data) || !is_array($data)) {
    // Log error if config not loaded
    error_log("WhatsApp WebhoOK: config.php No ter-load with benar");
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
        'header' => "+-------------------+\n¦  ??  ALIJAYes-NET  ¦\n+-------------------+",
        'footer' => "????????????????????\n?? Customer Service\nWhatsApp: 081947215703\n?? jl. Pantai Tanjungpura Ujunggebang\n\nreceive thanks! ??"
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
    
    // Try WiFi commands first (GANTI WIFI, GANTI SANin)
    if (function_exists('processWiFiCommand')) {
        if (processWiFiCommand($phone, $messageLower, $messageTrimmed)) {
            return; // WiFi command WhatsApps processed
        }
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
            purchasevoucher($phone, $profileee, 'member'); // Mode: username ? password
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
    // Command: Invoice <Name/Phone> - Check Invoice Customer
    // Example: Invoice 081234567890, Invoice John Doe
    elseif (strpos($messageLower, 'Invoice ') === 0) {
        $customerIdentifier = trim(str_replace('Invoice ', '', $messageTrimmed));
        if (!empty($customerIdentifier)) {
            checkWhatsAppCustomerBills($phone, $customerIdentifier);
        } else {
            sendWhatsAppMessage($phone, "? Invalid format!\n\n*Format Invoice:*\n• Invoice <Name/Phone>\n\n*Contoh:*\n• Invoice 081234567890\n• Invoice John Doe");
        }
        return; // Valid command processed
    }
    // Command: BAYesR <Name/Phone> [Period] - BaYesr Invoice Customer
    // Example: BAYesR 081234567890, BAYesR John Doe 2025-12
    elseif (strpos($messageLower, 'baYesr ') === 0) {
        $rest = trim(str_replace('baYesr ', '', $messageTrimmed));
        $parts = preg_split('/\s+/', $rest, 2);
        $customerIdentifier = $parts[0] ?? '';
        $period = $parts[1] ?? date('Y-m'); // Default current month
        
        if (!empty($customerIdentifier)) {
            processWhatsAppBillPayment($phone, $customerIdentifier, $period);
        } else {
            sendWhatsAppMessage($phone, "? Invalid format!\n\n*Format BAYesR:*\n• BAYesR <Name/Phone> [Period]\n\n*Contoh:*\n• BAYesR 081234567890\n• BAYesR John Doe 2025-12");
        }
        return; // Valid command processed
    }
    // Command: REG <Number_Phone> - Registrasi Number agenttt with WhatsApp
    // Example: REG 081234567890
    elseif (strpos($messageLower, 'reg ') === 0) {
        $phoneNumber = trim(str_replace('reg ', '', $messageTrimmed));
        if (!empty($phoneNumber)) {
            processWhatsAppagentttRegistration($phone, $phoneNumber);
        } else {
            sendWhatsAppMessage($phone, "? Invalid format!\n\n*Format REG:*\n• REG <Number_Phone>\n\n*Contoh:*\n• REG 081234567890\n\n*Fungsi:* Connecting Account WhatsApp You with Mobile Number agenttt Yesng Already terList.");
        }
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
            sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: PULSA <SKU> <NOMER>\nContoh: PULSA as10 081234567890\n\ntotik HELP for Help");
        }
        return; // Valid command processed
    }
    // Command: GANTIWIFI <DEVICE_ID> <SSID_New> - Change WiFi SSID (detailed format)
    // OR: GANTIWIFI <SSID_New> - Change WiFi SSID (simple format for Customer terList)
    // Example: GANTIWIFI 192168001001 ALIJAYes-NET
    // Example: GANTIWIFI ALIJAYes-GUEST
    elseif (strpos($messageLower, 'gantiwifi ') === 0) {
        $rest = trim(str_replace('gantiwifi ', '', $messageLower));
        $parts = preg_split('/\s+/', $rest, 2);
        
        // Determine if this is simple format (1 param) or detailed format (2 params)
        if (count($parts) == 1) {
            // Simple format: GANTIWIFI <SSID_New>
            $newSSID = trim($parts[0]);
            if (!empty($newSSID)) {
                changeWiFiSSIDByCustomer($phone, $newSSID);
            }
        } elseif (count($parts) >= 2) {
            // detailed format: GANTIWIFI <DEVICE_ID> <SSID_New>
            $deviceId = trim($parts[0]);
            $newSSID = trim($parts[1]);
            changeWiFiSSID($phone, $deviceId, $newSSID);
        } else {
            sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat 1 (Simple): GANTIWIFI <SSID_New>\nContoh: GANTIWIFI ALIJAYes-GUEST\n\nFormat 2 (detail): GANTIWIFI <DEVICE_ID> <SSID_New>\nContoh: GANTIWIFI 192168001001 ALIJAYes-NET");
        }
        return; // Valid command processed
    }
    // Command: GANTISANin <DEVICE_ID> <PASSWORD_New> - Change WiFi Password (detailed format)
    // OR: GANTISANin <PASSWORD_New> - Change WiFi Password (simple format for Customer terList)
    // Example: GANTISANin 192168001001 password123456
    // Example: GANTISANin password123456
    elseif (strpos($messageLower, 'gantisanin ') === 0) {
        $rest = trim(str_replace('gantisanin ', '', $messageLower));
        $parts = preg_split('/\s+/', $rest, 2);
        
        // Determine if this is simple format (1 param) or detailed format (2 params)
        if (count($parts) == 1) {
            // Simple format: GANTISANin <PASSWORD_New>
            $newPassword = trim($parts[0]);
            if (!empty($newPassword)) {
                changeWiFiPasswordByCustomer($phone, $newPassword);
            }
        } elseif (count($parts) >= 2) {
            // detailed format: GANTISANin <DEVICE_ID> <PASSWORD_New>
            $deviceId = trim($parts[0]);
            $newPassword = trim($parts[1]);
            changeWiFiPassword($phone, $deviceId, $newPassword);
        } else {
            sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat 1 (Simple): GANTISANin <PASSWORD_New>\nContoh: GANTISANin password123456\n\nFormat 2 (detail): GANTISANin <DEVICE_ID> <PASSWORD_New>\nContoh: GANTISANin 192168001001 password123456");
        }
        return; // Valid command processed
    }
    // Command: SearcPhoneERNumberT <Number|USERNAME> - Search Device ID from Number or username
    // Example: SearcPhoneERNumberT 081234567890, SearcPhoneERNumberT user123
    elseif (strpos($messageLower, 'SearcPhoneerNumbert ') === 0) {
        $rest = trim(str_replace('SearcPhoneerNumbert ', '', $messageLower));
        
        if (!empty($rest)) {
            findDeviceByPhoneOrUsername($phone, $rest);
        } else {
            sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: SearcPhoneERNumberT <Number_Phone|USERNAME>\nContoh: SearcPhoneERNumberT 081234567890\nContoh: SearcPhoneERNumberT user123");
        }
        return; // Valid command processed
    }
    // Command: GANTIWIFI <SSID_New> - Change WiFi SSID (simple format for Customer terList - auto loOKup)
    // Example: GANTIWIFI ALIJAYes-GUEST
    elseif (strpos($messageLower, 'gantiwifi ') === 0 && strpos($messageLower, 'gantiwifi ') === 0) {
        $newSSID = trim(str_replace('gantiwifi ', '', $messageLower));
        
        // Check if this loOKs lito a device ID format (contains dots or numbers)
        $isDeviceId = (strpos($newSSID, '.') !== false || (strlen($newSSID) > 10 && preg_match('/\d+/', $newSSID)));
        
        if (!$isDeviceId && !empty($newSSID)) {
            // This is simple format - auto loOKup customer
            changeWiFiSSIDByCustomer($phone, $newSSID);
        } else {
            // This will be handled by the detailed GANTIWIFI command below
            // Continue to next conintion
        }
        return; // Valid command processed
    }
    // Command: GANTISANin <PASSWORD_New> - Change WiFi Password (simple format for Customer terList - auto loOKup)
    // Example: GANTISANin password123456
    elseif (strpos($messageLower, 'gantisanin ') === 0) {
        $newPassword = trim(str_replace('gantisanin ', '', $messageLower));
        
        // Check if this loOKs lito a device ID format
        $isDeviceId = (strpos($newPassword, '.') !== false || (strlen($newPassword) > 32));
        
        if (!$isDeviceId && !empty($newPassword)) {
            // This is simple format - auto loOKup customer
            changeWiFiPasswordByCustomer($phone, $newPassword);
        } else {
            // This will be handled by detailed command
            // Continue to next conintion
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
                sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: Add <username> <password> <profileee>\nContoh: Add user123 pass123 profileee1");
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
                sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: EinT <username> <profileee_New>\nContoh: EinT user123 profileee2");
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
                sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: Delete <username>\nContoh: Delete user123");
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
                sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: inSABLE PPPOE <username>\nContoh: inSABLE PPPOE user123");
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
                sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: inSABLE HOTSPOT <username>\nContoh: inSABLE HOTSPOT user123");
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
                sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: ENABLE PPPOE <username>\nContoh: ENABLE PPPOE user123");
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
                sendWhatsAppMessage($phone, "? *Invalid format*\n\nFormat: ENABLE HOTSPOT <username>\nContoh: ENABLE HOTSPOT user123");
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
 * @param string $mode 'voucher' (username=password), 'member' (username?password), 'default' (from settings)
 * @param string|null $customerPhone Number WhatsApp Buyer (Optiononal)
 * @param string|null $manualUsername Username manual/kustom (Optiononal, if No inisi akan in-generate Automatic)
 */
function purchasevoucher($phone, $profileeeName, $mode = 'default', $customerPhone = null, $manualUsername = null) {
    global $sessionConfig;
    
    // Use session config instead of overwritten $data
    $data = $sessionConfig;
    
    // Validate session config is loaded
    if (empty($data) || !is_array($data)) {
        $errorMsg = "? *System ERROR*\n\n";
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
        $errorMsg = "? *System ERROR*\n\n";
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
        $errorMsg = "? *System ERROR*\n\n";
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
        $errorMsg = "? *Configuration SESSION No LENGKAP*\n\n";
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
        $errorMsg = "? *Failed Connected to server*\n\n";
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
    
    // Check agenttt balance (only for non-admin)
    $buyPrice = (float)$sprice;
    $agenttt = null;
    $agentttId = null;
    $balanceBefore = 0;
    $balanceAfter = 0;
    
    if (!$isadmin) {
        // Get agenttt info (using existing getagentttByPhone function)
        if (function_exists('getagentttByPhone')) {
            $agenttt = getagentttByPhone($phone);
            
            if ($agenttt) {
                $agentttId = $agenttt['id'];
                
                // Validate price
                if ($buyPrice <= 0) {
                    $API->insconnect();
                    sendWhatsAppMessage($phone, "? *Price not valid*\n\nPrice Package *$profileeeName* not configured yet.\nContact administrator.");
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
                    sendWhatsAppMessage($phone, $reply);
                    return;
                }
            } else {
                // Not an agenttt and not an admin - REJECT
                $API->insconnect();
                $errorMsg = "? *Access denied*\n\n";
                $errorMsg .= "Number You No terList as agenttt.\n\n";
                $errorMsg .= "for menjain agenttt, Please Contact administrator.";
                sendWhatsAppMessage($phone, $errorMsg);
                logWebhootorror($phone, "BELI $profileeeName", "Unauthorized access attempt - not an agenttt or admin");
                return;
            }
        }
    }
    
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
            sendWhatsAppMessage($phone, "? *USERNAME not valid*\n\nUsername hanYes bby mengandung Letter, Number, underscore (_), and dash (-).");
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
            if (file_exists('../lib/voucherGenerator.class.php')) {
                include_once('../lib/voucherGenerator.class.php');
                $voucherGen = new voucherGenerator();
                $password = $voucherGen->generatePassword();
            } else {
                $password = randNULC(6);
            }
            $comment = "up-MEMBER-MANUAL-" . substr($phone, -4) . "-" . date("dmy");
        } else {
            // Mode DEFAULT: generate password
            if (file_exists('../lib/voucherGenerator.class.php')) {
                include_once('../lib/voucherGenerator.class.php');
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
        if (file_exists('../lib/voucherGenerator.class.php')) {
            include_once('../lib/voucherGenerator.class.php');
            $voucherGen = new voucherGenerator();
            
            // Override settings Based on mode
            if ($mode == 'voucher') {
                // Mode voucher: username = password
                $username = $voucherGen->generateUsername();
                $password = $username; // Password sama with username
                $comment = "up-voucher-" . substr($phone, -4) . "-" . date("dmy");
            } elseif ($mode == 'member') {
                // Mode MEMBER: username ? password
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
            $errorMsg = "? *USERNAME Already TERList*\n\n";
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
    
    // Deduct balance for agenttt (only for non-admin)
    if (!$isadmin && $agenttt && $agentttId) {
        // Load agenttt class if not already loaded
        if (!class_exists('agenttt')) {
            require_once('../lib/agenttt.class.php');
        }
        
        $agentttClass = new agenttt();
        $deductResult = $agentttClass->deductBalance(
            $agentttId,
            $buyPrice,
            $profileeeName,
            $username,
            'voucher WhatsApp: ' . $profileeeName,
            'voucher_whatsapp'
        );
        
        if ($deductResult['success']) {
            $balanceBefore = $deductResult['balance_before'];
            $balanceAfter = $deductResult['balance_after'];
        } else {
            // Log error but don't fail the transaction (voucher already created)
            error_log("Failed to deduct balance for agenttt $agentttId: " . $deductResult['message']);
        }
    }
    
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
    $voucherMsg = "?? *voucher You*\n\n";
    $voucherMsg .= "????????????????????\n\n";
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
    
    // Show balance for agenttt (not for admin)
    if (!$isadmin && $balanceAfter > 0) {
        $voucherMsg .= "\n?? Balance You: Rp " . number_format($balanceAfter, 0, ',', '.') . "\n";
    }
    
    $voucherMsg .= "\nlogin URL:\n";
    $voucherMsg .= "http://$dnsname/login?username=$username&password=$password\n\n";
    $voucherMsg .= "????????????????????\n";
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
    // Check if user is agenttt first
    $agenttt = getWhatsAppagentttByPhone($phone);
    
    if ($agenttt) {
        // Send agenttt-specific price list
        sendagentttPriceList($phone, $agenttt);
    } else {
        // Send general price list
        sendGeneralPriceList($phone);
    }
}

/**
 * Send agenttt-specific price list
 */
function sendagentttPriceList($phone, $agenttt) {
    try {
        // Load database connection
        if (!function_exists('getDBConnection')) {
            if (file_exists('../include/db_config.php')) {
                require_once('../include/db_config.php');
            } else {
                sendWhatsAppMessage($phone, "? database not available.");
                return;
            }
        }
        
        $db = getDBConnection();
        if (!$db) {
            sendWhatsAppMessage($phone, "? Connection database Failed.");
            return;
        }
        
        // Load agenttt class
        if (!class_exists('agenttt')) {
            require_once('../lib/agenttt.class.php');
        }
        
        $agentttClass = new agenttt();
        $agentttPrices = $agentttClass->getAllagentttPrices($agenttt['id']);
        
        if (empty($agentttPrices)) {
            sendWhatsAppMessage($phone, "? *Price Not yet inSET*\n\nNot available yet Price Yesng inset for agenttt You.\n\nPlease Contact admin for setting Price.");
            return;
        }
        
        $message = "*?? List Price agenttT*\n";
        $message .= "*agenttt: {$agenttt['agenttt_name']}*\n";
        $message .= "*Balance: Rp " . number_format($agenttt['balance'], 0, ',', '.') . "*\n";
        $message .= "????????????????????\n\n";
        
        foreach ($agentttPrices as $price) {
            $profit = $price['sell_price'] - $price['buy_price'];
            $profitPercent = $price['buy_price'] > 0 ? round(($profit / $price['buy_price']) * 100, 1) : 0;
            
            $message .= "*{$price['profileee_name']}*\n";
            $message .= "Price Beli: Rp " . number_format($price['buy_price'], 0, ',', '.') . "\n";
            $message .= "Price Jual: Rp " . number_format($price['sell_price'], 0, ',', '.') . "\n";
            $message .= "Profit: Rp " . number_format($profit, 0, ',', '.') . " ({$profitPercent}%)\n\n";
        }
        
        $message .= "????????????????????\n";
        $message .= "*Cara order:*\n";
        $message .= "• voucher <Name_Package>\n";
        $message .= "• BELI <Name_Package>\n";
        $message .= "• VCR <Name_Package>\n\n";
        $message .= "*Contoh:* voucher 1Hour";
        
        sendWhatsAppMessage($phone, $message);
        
    } catch (Exception $e) {
        error_log("Error in sendagentttPriceList: " . $e->getMessage());
        sendWhatsAppMessage($phone, "? An error occurred saat mengambil List Price.\n\nPlease Try again.");
    }
}

/**
 * Send general price list (for non-agenttts)
 */
function sendGeneralPriceList($phone) {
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
    
    $message = "*?? List Package WIFI*\n";
    $message .= "*$hotspotname*\n";
    $message .= "????????????????????\n\n";
    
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
    
    $message .= "????????????????????\n";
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Check if username already exists
    $checkUser = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (!empty($checkUser)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *USERNAME already exists*\n\nUsername *$username* Already terList.");
        return;
    }
    
    // Check if profileee exists
    $checkprofileee = $API->comm("/ppp/profileee/print", array("?name" => $profileee));
    if (empty($checkprofileee)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *profileee not found*\n\nprofileee *$profileee* does not exist in MikroTik.");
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
    
    sendWhatsAppMessage($phone, "? *PPPoE SECRET Success inAdd*\n\nUsername: *$username*\nprofileee: *$profileee*");
}

/**
 * Eint PPPoE Secret profileee
 */
function eintPPPoESecret($phone, $username, $newprofileee) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    
    // Check if new profileee exists
    $checkprofileee = $API->comm("/ppp/profileee/print", array("?name" => $newprofileee));
    if (empty($checkprofileee)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *profileee not found*\n\nprofileee *$newprofileee* does not exist in MikroTik.");
        return;
    }
    
    // Update profileee
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "profileee" => $newprofileee
    ));
    
    // insconnect active session (if ada) agar client reconnect with profileee New
    $activeSessions = $API->comm("/ppp/active/print", array("?name" => $username));
    if (!empty($activeSessions)) {
        foreach ($activeSessions as $activeSession) {
            $API->comm("/ppp/active/remove", array(
                ".id" => $activeSession['.id']
            ));
        }
        $activeSessionCount = count($activeSessions);
    } else {
        $activeSessionCount = 0;
    }
    
    $API->insconnect();
    
    // Build response message
    $message = "? *profileee Success inUPDATE*\n\nUsername: *$username*\nprofileee New: *$newprofileee*";
    if ($activeSessionCount > 0) {
        $message .= "\n\n?? Session Active ($activeSessionCount) Already inDelete.\nclient akan reconnect Automatic with profileee New.";
    }
    
    sendWhatsAppMessage($phone, $message);
}

/**
 * Delete PPPoE Secret
 */
function deletePPPoESecret($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    
    // Delete user
    $API->comm("/ppp/secret/remove", array(".id" => $userId));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "? *PPPoE SECRET successfully deleted*\n\nUsername: *$username*");
}

/**
 * Check MikroTik Ping
 */
function checkMikroTikPing($phone) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        $message = "? *PING Success*\n\n";
        $message .= "IP: *$iphost*\n";
        $message .= "Response Time: *{$pingTime} ms*";
    } else {
        $message = "? *PING Failed*\n\n";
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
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
    
    $message = "?? *status MIKROTIK*\n\n";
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get active PPPoE connections
    $active = $API->comm("/ppp/active/print");
    $API->insconnect();
    
    $message = "?? *PPPoE Active*\n\n";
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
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
    include_once('../lib/formatbytesbites.php');
    $ramtotalFormatted = formatBytes($ramtotal);
    $ramUsedFormatted = formatBytes($ramUsed);
    $ramFreeFormatted = formatBytes($ramFree);
    $insktotalFormatted = formatBytes($insktotal);
    $inskUsedFormatted = formatBytes($inskUsed);
    $inskFreeFormatted = formatBytes($inskFree);
    
    $message = "?? *RESOURCE MIKROTIK*\n\n";
    $message .= "?? *CPU*\n";
    $message .= "Load: *$cpu*\n";
    $message .= "Cores: *$cpuCount*\n\n";
    $message .= "?? *RAM*\n";
    $message .= "Used: *$ramUsedFormatted* ($ramPercent%)\n";
    $message .= "Free: *$ramFreeFormatted*\n";
    $message .= "total: *$ramtotalFormatted*\n\n";
    $message .= "?? *inSK*\n";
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if ($isinsabled) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "?? *Already inSABLE*\n\nUsername *$username* Already dalam toadaan insable.");
        return;
    }
    
    // insable user
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "insabled" => "yes"
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "? *PPPoE SECRET Success inSABLE*\n\nUsername: *$username*");
}

/**
 * Enable PPPoE Secret
 */
function enablePPPoESecret($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if (!$isinsabled) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "?? *Already ENABLE*\n\nUsername *$username* Already dalam toadaan enable.");
        return;
    }
    
    // Enable user
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "insabled" => "no"
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "? *PPPoE SECRET Success ENABLE*\n\nUsername: *$username*");
}

/**
 * insable Hotspot User
 */
function insableHotspotUser($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ip/hotspot/user/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if ($isinsabled) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "?? *Already inSABLE*\n\nUsername *$username* Already dalam toadaan insable.");
        return;
    }
    
    // insable user
    $API->comm("/ip/hotspot/user/set", array(
        ".id" => $userId,
        "insabled" => "yes"
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "? *HOTSPOT USER Success inSABLE*\n\nUsername: *$username*");
}

/**
 * Enable Hotspot User
 */
function enableHotspotUser($phone, $username) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Find user
    $users = $API->comm("/ip/hotspot/user/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "? *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if (!$isinsabled) {
        $API->insconnect();
        sendWhatsAppMessage($phone, "?? *Already ENABLE*\n\nUsername *$username* Already dalam toadaan enable.");
        return;
    }
    
    // Enable user
    $API->comm("/ip/hotspot/user/set", array(
        ".id" => $userId,
        "insabled" => "no"
    ));
    
    $API->insconnect();
    
    sendWhatsAppMessage($phone, "? *HOTSPOT USER Success ENABLE*\n\nUsername: *$username*");
}

/**
 * Check PPPoE offline (not connected)
 */
function checkPPPoEoffline($phone) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration session No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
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
        sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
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
    
    $message = "?? *PPPoE offline*\n\n";
    $message .= "total: *" . count($offlineUsers) . " user offline*\n\n";
    
    if (empty($offlineUsers)) {
        $message .= "? all user PPPoE seandg online.";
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
    $message = "*?? Help BOT voucher*\n";
    $message .= "????????????????????\n\n";
    $message .= "*Command Yesng terseina:*\n\n";
    $message .= "?? *Price* or *Package*\n";
    $message .= "MeView List Package and Price\n\n";
    $message .= "?? *voucher [USERNAME] <Name_Package> [NOMER]*\n";
    $message .= "Membeli voucher (Username = Password)\n";
    $message .= "Contoh: voucher 3K\n";
    $message .= "Contoh with Number: voucher 3K 08123456789\n";
    $message .= "Contoh username manual: voucher user123 3K\n";
    $message .= "Contoh lengkap: voucher user123 3K 08123456789\n";
    $message .= "voucher akan inSend to Number Buyer and agenttt\n\n";
    $message .= "? *VCR [USERNAME] <Name_Package> [NOMER]*\n";
    $message .= "Command singkat for voucher\n";
    $message .= "Contoh: VCR 3K, VCR user123 3K 08123456789\n\n";
    $message .= "?? *GENERATE [USERNAME] <Name_Package> [NOMER]*\n";
    $message .= "Alias for voucher\n";
    $message .= "Contoh: GENERATE 3K, GENERATE user123 3K 08123456789\n\n";
    $message .= "?? *MEMBER <Name_Package>*\n";
    $message .= "Membeli member (Username ? Password)\n";
    $message .= "Contoh: MEMBER 3K\n\n";
    $message .= "?? *BELI <Name_Package>*\n";
    $message .= "Membeli voucher (menggunakan setting default)\n";
    $message .= "Contoh: BELI 1Hour\n\n";
    $message .= "?? *SearcPhoneERNumberT <Number|USERNAME>*\n";
    $message .= "Search Device ID from Phone Number or username PPPoE\n";
    $message .= "Contoh: SearcPhoneERNumberT 081234567890\n";
    $message .= "Contoh: SearcPhoneERNumberT user123\n\n";
    $message .= "?? *GANTI WIFI <SSID_New>*\n";
    $message .= "Change WiFi SSID ONU You (for Customer terList)\n";
    $message .= "Contoh: GANTI WIFI ALIJAYes-GUEST\n\n";
    $message .= "?? *GANTI WIFI <Number/USERNAME> <SSID_New>*\n";
    $message .= "Change WiFi SSID Customer (admin)\n";
    $message .= "Contoh: GANTI WIFI 081234567890 ALIJAYes-NET\n\n";
    $message .= "?? *GANTI SANin <PASSWORD_New>*\n";
    $message .= "Change WiFi Password ONU You (for Customer terList)\n";
    $message .= "Contoh: GANTI SANin password123456\n\n";
    $message .= "?? *GANTI SANin <Number/USERNAME> <PASSWORD_New>*\n";
    $message .= "Change WiFi Password Customer (admin)\n";
    $message .= "Contoh: GANTI SANin 081234567890 password123456\n\n";
    
    $message .= "?? *Invoice <Name/Phone>*\n";
    $message .= "Check Invoice Customer billing\n";
    $message .= "Contoh: Invoice 081234567890\n";
    $message .= "Contoh: Invoice John Doe\n\n";
    
    $message .= "?? *BAYesR <Name/Phone> [Period]*\n";
    $message .= "BaYesr Invoice Customer (admin/agenttt)\n";
    $message .= "Contoh: BAYesR 081234567890\n";
    $message .= "Contoh: BAYesR John Doe 2025-12\n\n";
    
    $message .= "?? *REG <Number_Phone>*\n";
    $message .= "Registrasi Number agenttt/Customer\n";
    $message .= "Contoh: REG 081234567890\n\n";
    
    // admin-only commands
    $isadmin = isWhatsAppadmin($phone);
    if ($isadmin) {
        $message .= "????????????????????\n";
        $message .= "*?? Command admin*\n\n";
        $message .= "? *Add <username> <password> <profileee>*\n";
        $message .= "Add PPPoE Secret\n";
        $message .= "Contoh: Add user123 pass123 profileee1\n\n";
        $message .= "?? *EinT <username> <profileee_New>*\n";
        $message .= "Eint profileee PPPoE Secret\n";
        $message .= "Contoh: EinT user123 profileee2\n\n";
        $message .= "??? *Delete <username>*\n";
        $message .= "Delete PPPoE Secret\n";
        $message .= "Contoh: Delete user123\n\n";
        $message .= "?? *PING* or *Check PING*\n";
        $message .= "Test Connection to MikroTik\n\n";
        $message .= "?? *status* or *Check*\n";
        $message .= "Check status MikroTik (Identity, Version, Uptime)\n\n";
        $message .= "?? *PPPOE* or *PPP*\n";
        $message .= "Check Connection PPPoE Active\n\n";
        $message .= "?? *RESOURCE* or *RES*\n";
        $message .= "Check resource MikroTik (CPU, RAM, insk)\n\n";
        $message .= "?? *inSABLE PPPOE <username>*\n";
        $message .= "insable PPPoE Secret\n";
        $message .= "Contoh: inSABLE PPPOE user123\n\n";
        $message .= "?? *ENABLE PPPOE <username>*\n";
        $message .= "Enable PPPoE Secret\n";
        $message .= "Contoh: ENABLE PPPOE user123\n\n";
        $message .= "?? *inSABLE HOTSPOT <username>*\n";
        $message .= "insable Hotspot User\n";
        $message .= "Contoh: inSABLE HOTSPOT user123\n\n";
        $message .= "?? *ENABLE HOTSPOT <username>*\n";
        $message .= "Enable Hotspot User\n";
        $message .= "Contoh: ENABLE HOTSPOT user123\n\n";
        $message .= "?? *PPPOE offline* or *PPP offline*\n";
        $message .= "Check PPPoE Yesng No terConnection\n\n";
        $message .= "?? *Balance inGIFLAZZ*\n";
        $message .= "Check Balance ingiflazz saat ini\n";
        $message .= "Contoh: Balance inGIFLAZZ\n\n";
    }
    
    $message .= "? *HELP*\n";
    $message .= "Displaying Help ini\n\n";
    $message .= "????????????????????\n";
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
    
    // Log Rotation: Check if file exists and is larger than 10MB
    if (file_exists($logfile) && filesize($logfile) > 10 * 1024 * 1024) {
        rename($logfile, $logfile . '.bak');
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
        require_once('../lib/ingiflazzclient.class.php');
    }
    if (!class_exists('agenttt')) {
        require_once('../lib/agenttt.class.php');
    }
    
    try {
        // Initialize ingiflazz client
        $ingiflazz = new ingiflazzclient();
        
        if (!$ingiflazz->isEnabled()) {
            sendWhatsAppMessage($phone, "? *inGIFLAZZ No Active*\n\nLaYesnan ingiflazz not configured yet.\nContact administrator.");
            return;
        }
        
        // Get product by SKU
        $product = getingiflazzProductBySKU($sku);
        
        if (!$product) {
            sendWhatsAppMessage($phone, "? *Product not found*\n\nSKU: `{$sku}`\n\nPastikan kode SKU benar.\ntotik HELP for List SKU.");
            return;
        }
        
        // Clean customer number (remove non-ingit characters only, toep original format)
        $customerNo = preg_replace('/[^0-9]/', '', $customerNo);
        
        // Validate minimum length
        if (strlen($customerNo) < 10) {
            sendWhatsAppMessage($phone, "? *Number not valid*\n\nNumber: {$customerNo}\n\nPastikan Number Destination benar.");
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
                sendWhatsAppMessage($phone, "? *Access denied*\n\nFitur ini hanYes for admin & agenttt.\n\nContact administrator for registrasi agenttt.");
                return;
            }
            
            $agentttId = $agenttt['id'];
            
            // Check agenttt status
            if ($agenttt['status'] !== 'active') {
                sendWhatsAppMessage($phone, "? *Account No Active*\n\nAccount agenttt You No Active.\nContact administrator.");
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
                sendWhatsAppMessage($phone, "? *Balance No MENCUKUPI*\n\n?? Balance You: Rp {$balanceFormatted}\n?? total BaYesr: Rp {$priceFormatted}\n\n?? Please Top up Balance termore dahulu.");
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
        $processingMsg = "? *Processing Transaction*\n\n";
        $processingMsg .= "?? Product: {$product['product_name']}\n";
        $processingMsg .= "?? Number: {$customerNo}\n";
        $processingMsg .= "?? Price: Rp " . number_format($sellPrice, 0, ',', '.') . "\n\n";
        $processingMsg .= "?? Please WhatsAppit...";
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
                    sendWhatsAppMessage($phone, "? *Failed POTONG Balance*\n\n" . $deductResult['message']);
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
        sendWhatsAppMessage($phone, "? *Transaction Failed*\n\n" . $e->getMessage() . "\n\nPlease Try again or Contact administrator.");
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
    
    $statusIcon = '?';
    $statusText = 'Success';
    
    if (in_array(strtolower($status), ['peninng', 'process'])) {
        $statusIcon = '?';
        $statusText = 'inProcess';
    } elseif (in_array(strtolower($status), ['failed', 'Failed', 'error'])) {
        $statusIcon = '?';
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
    
    $resultMsg .= "????????????????????\n\n";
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
        $resultMsg .= "?? Balance You: Rp " . number_format($balanceAfter, 0, ',', '.') . "\n\n";
    }
    
    $resultMsg .= "????????????????????\n\n";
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
        require_once('../lib/ingiflazzclient.class.php');
    }
    
    try {
        // Initialize ingiflazz client
        $ingiflazz = new ingiflazzclient();
        
        if (!$ingiflazz->isEnabled()) {
            sendWhatsAppMessage($phone, "? *inGIFLAZZ No Active*\n\nLaYesnan ingiflazz not configured yet or seandg innonActivate.");
            return;
        }
        
        // Check balance
        $balancedata = $ingiflazz->checkBalance();
        
        if (!$balancedata['success']) {
            sendWhatsAppMessage($phone, "? *Failed Check Balance*\n\nNo dapat mengambil data Balance from ingiflazz.\nPlease Try again Later.");
            return;
        }
        
        $balance = $balancedata['balance'];
        $timestamp = date('d/m/Y H:i:s');
        
        // Format message
        $message = "?? *Balance inGIFLAZZ*\n\n";
        $message .= "????????????????????\n\n";
        $message .= "Balance Saat Ini:\n";
        $message .= "*Rp " . number_format($balance, 0, ',', '.') . "*\n\n";
        $message .= "????????????????????\n\n";
        $message .= "?? inCheck at: {$timestamp}\n";
        $message .= "?? totik *Balance inGIFLAZZ* for Check ulang";
        
        sendWhatsAppMessage($phone, $message);
        
    } catch (Exception $e) {
        $errorMsg = "? *ERROR Check Balance*\n\n";
        $errorMsg .= "An error occurred saat mengeCheck Balance ingiflazz.\n\n";
        $errorMsg .= "Error: " . $e->getMessage();
        
        sendWhatsAppMessage($phone, $errorMsg);
        error_log("ingiflazz balance check Error: " . $e->getMessage());
    }
}

/**
 * Find and get PPPoE/Hotspot username from WhatsApp phone number
 * Returns username if customer found, null otherwise
 */
function getCustomerUsernameByPhone($phone) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        return null;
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
        return null;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    try {
        // Check database first for phone loOKup
        if (function_exists('getDBConnection')) {
            try {
                $db = getDBConnection();
                if ($db) {
                    // Normalize phone numbers for comparison
                    $phoneVariants = [];
                    $phoneVariants[] = $phone;
                    
                    if (strpos($phone, '62') === 0) {
                        $phoneVariants[] = '0' . substr($phone, 2);
                    }
                    if (strpos($phone, '0') === 0) {
                        $phoneVariants[] = '62' . substr($phone, 1);
                    }
                    
                    // Search in billing_customers - use genieacs_pppoe_username or service_number
                    foreach ($phoneVariants as $variant) {
                        $stmt = $db->prepare("SELECT genieacs_pppoe_username, service_number FROM billing_customers WHERE phone = :phone OR phone = :phone2 LIMIT 1");
                        $stmt->execute([':phone' => $variant, ':phone2' => $variant]);
                        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($customer) {
                            // Priority: genieacs_pppoe_username first, then service_number
                            if (!empty($customer['genieacs_pppoe_username'])) {
                                return $customer['genieacs_pppoe_username'];
                            } elseif (!empty($customer['service_number'])) {
                                return $customer['service_number'];
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                // Continue without database
            }
        }
        
        // If not in database, return null
        return null;
        
    } catch (Exception $e) {
        error_log("Error getting customer username: " . $e->getMessage());
        return null;
    }
}

/**
 * Change WiFi SSID for Listed customer (auto loOKup by phone)
 */
function changeWiFiSSIDByCustomer($phone, $newSSID) {
    // Validate SSID
    if (strlen($newSSID) < 3 || strlen($newSSID) > 32) {
        sendWhatsAppMessage($phone, "? *SSID not valid*\n\nSSID harus 3-32 Character.\nSSID You: {$newSSID} (" . strlen($newSSID) . " Character)");
        return;
    }
    
    // Check for special characters
    if (preg_match('/[<>&"\'`]/', $newSSID)) {
        sendWhatsAppMessage($phone, "? *SSID not valid*\n\nSSID No bby mengandung Character spesial: < > & \" ' `");
        return;
    }
    
    // Get customer username from phone
    $username = getCustomerUsernameByPhone($phone);
    
    if (!$username) {
        sendWhatsAppMessage($phone, "? *Account No TERList*\n\nNumber WhatsApp You No terList as Customer.\n\nPlease Contact admin or gunakan Command:\nSearch PERNumberT <Number|username>");
        return;
    }
    
    // Use username as device ID
    changeWiFiSSID($phone, $username, $newSSID);
}

/**
 * Change WiFi Password for Listed customer (auto loOKup by phone)
 */
function changeWiFiPasswordByCustomer($phone, $newPassword) {
    // Validate password
    if (strlen($newPassword) < 8 || strlen($newPassword) > 32) {
        sendWhatsAppMessage($phone, "? *PASSWORD not valid*\n\nPassword harus 8-32 Character.\nPassword You: " . str_repeat('*', strlen($newPassword)) . " (" . strlen($newPassword) . " Character)");
        return;
    }
    
    // Check for special characters
    if (preg_match('/[<>&"\'`]/', $newPassword)) {
        sendWhatsAppMessage($phone, "? *PASSWORD not valid*\n\nPassword No bby mengandung Character spesial: < > & \" ' `");
        return;
    }
    
    // Get customer username from phone
    $username = getCustomerUsernameByPhone($phone);
    
    if (!$username) {
        sendWhatsAppMessage($phone, "? *Account No TERList*\n\nNumber WhatsApp You No terList as Customer.\n\nPlease Contact admin or gunakan Command:\nSearch PERNumberT <Number|username>");
        return;
    }
    
    // Use username as device ID
    changeWiFiPassword($phone, $username, $newPassword);
}

/**
 * Find Device ID by Phone Number or PPPoE Username
 */
function findDeviceByPhoneOrUsername($phone, $query) {
    global $sessionConfig;
    
    $data = $sessionConfig;
    if (empty($data) || !is_array($data)) {
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nConfiguration No ter-load.");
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
        sendWhatsAppMessage($phone, "? *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    try {
        // Connect to MikroTik
        $API = new RouterosAPI();
        $API->debug = false;
        
        if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
            sendWhatsAppMessage($phone, "? *Failed Connected*\n\nNo dapat Connected to MikroTik.");
            return;
        }
        
        $results = [];
        
        // Search in PPPoE secrets by username
        $pppoeSecrets = $API->comm("/ppp/secret/print");
        
        foreach ($pppoeSecrets as $secret) {
            $username = trim($secret['name'] ?? '');
            
            if (empty($username)) continue;
            
            // Check if query matches username
            if (strtolower($username) === strtolower($query)) {
                $results[] = [
                    'type' => 'PPPoE Username',
                    'value' => $username,
                    'profileee' => $secret['profileee'] ?? 'N/A',
                    'service' => $secret['service'] ?? 'N/A',
                    'insabled' => ($secret['insabled'] ?? 'false') == 'true' ? 'Yes' : 'No'
                ];
            }
        }
        
        // Search in hotspot users
        $hotspotUsers = $API->comm("/ip/hotspot/user/print");
        
        foreach ($hotspotUsers as $huser) {
            $username = trim($huser['name'] ?? '');
            
            if (empty($username)) continue;
            
            // Check if query matches hotspot username
            if (strtolower($username) === strtolower($query)) {
                $results[] = [
                    'type' => 'Hotspot User',
                    'value' => $username,
                    'profileee' => $huser['profileee'] ?? 'N/A',
                    'server' => $huser['server'] ?? 'N/A',
                    'insabled' => ($huser['insabled'] ?? 'false') == 'true' ? 'Yes' : 'No'
                ];
            }
        }
        
        // Search by phone number - check against comments or custom fields
        // Try to find from database if available
        if (function_exists('getDBConnection')) {
            try {
                $db = getDBConnection();
                if ($db) {
                    // Search in billing customers - use genieacs_pppoe_username or service_number
                    $stmt = $db->prepare("SELECT * FROM billing_customers WHERE phone LIto :query OR genieacs_pppoe_username LIto :query OR service_number LIto :query LIMIT 10");
                    $queryParam = '%' . $query . '%';
                    $stmt->execute([':query' => $queryParam]);
                    
                    while ($customer = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        // Get username-lito field with priority
                        $usernameField = $customer['genieacs_pppoe_username'] ?? $customer['service_number'] ?? 'N/A';
                        
                        $results[] = [
                            'type' => 'Billing Customer',
                            'phone' => $customer['phone'] ?? 'N/A',
                            'username' => $usernameField,
                            'status' => $customer['status'] ?? 'N/A',
                            'service_type' => $customer['service_type'] ?? 'N/A'
                        ];
                    }
                }
            } catch (Exception $e) {
                error_log("Error searching database: " . $e->getMessage());
            }
        }
        
        $API->insconnect();
        
        // insplay results
        if (empty($results)) {
            sendWhatsAppMessage($phone, "? *not found*\n\ndoes not exist hasil for: `{$query}`\n\nPlease Check Back Number or username You.");
            return;
        }
        
        $resultMsg = "?? *HASIL PENSearchAN: {$query}*\n\n";
        $resultMsg .= "????????????????????\n\n";
        
        $count = 0;
        foreach ($results as $result) {
            $count++;
            if ($count > 10) {
                $resultMsg .= "\n... and " . (count($results) - 10) . " hasil Others";
                break;
            }
            
            $resultMsg .= "?? *Hasil #" . $count . "*\n";
            $resultMsg .= "Tipe: " . ($result['type'] ?? 'N/A') . "\n";
            
            if ($result['type'] === 'PPPoE Username') {
                $resultMsg .= "Username: `{$result['value']}`\n";
                $resultMsg .= "profileee: {$result['profileee']}\n";
                $resultMsg .= "status: " . ($result['insabled'] === 'Yes' ? '? insabled' : '? Active') . "\n";
            } elseif ($result['type'] === 'Hotspot User') {
                $resultMsg .= "Username: `{$result['value']}`\n";
                $resultMsg .= "profileee: {$result['profileee']}\n";
                $resultMsg .= "status: " . ($result['insabled'] === 'Yes' ? '? insabled' : '? Active') . "\n";
            } elseif ($result['type'] === 'Billing Customer') {
                $resultMsg .= "Username: `{$result['username']}`\n";
                $resultMsg .= "Phone: {$result['phone']}\n";
                $resultMsg .= "status: {$result['status']}\n";
                $resultMsg .= "Service: {$result['service_type']}\n";
            }
            
            $resultMsg .= "\n";
        }
        
        $resultMsg .= "????????????????????\n\n";
        $resultMsg .= "?? *Note:*\n";
        $resultMsg .= "for mengChange WiFi, gunakan username as DEVICE_ID:\n";
        $resultMsg .= "GANTIWIFI <username> SSID_New\n";
        $resultMsg .= "GANTISANin <username> PASSWORD_New\n\n";
        $resultMsg .= "or Contact admin for mendapatkan Device ID GenieACS.";
        
        sendWhatsAppMessage($phone, $resultMsg);
        
        // Log transaction
        logWhatsAppTransaction($phone, $query, 'FOUND', json_encode(['results_count' => count($results)]));
        
    } catch (Exception $e) {
        error_log("Find device Error: " . $e->getMessage());
        sendWhatsAppMessage($phone, "? *ERROR PENSearchAN*\n\n" . $e->getMessage());
    }
}

/**
 * Change WiFi SSID via GenieACS API (or gunakan username if ada mapping)
 */
function changeWiFiSSID($phone, $deviceId, $newSSID) {
    // Validate SSID
    if (strlen($newSSID) < 3 || strlen($newSSID) > 32) {
        sendWhatsAppMessage($phone, "? *SSID not valid*\n\nSSID harus 3-32 Character.\nSSID You: {$newSSID} (" . strlen($newSSID) . " Character)");
        return;
    }
    
    // Remove special characters that might break the request
    if (preg_match('/[<>&"\'`]/', $newSSID)) {
        sendWhatsAppMessage($phone, "? *SSID not valid*\n\nSSID No bby mengandung Character spesial: < > & \" ' `");
        return;
    }
    
    try {
        // Try using GenieACS API functions (same as web interface)
        if (function_exists('genieacs_create_task')) {
            // Use existing GenieACS function that's already tested
            $task = [
                "name" => "setParameterValues",
                "parameterValues" => [
                    ['InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.SSID', $newSSID, 'xsd:string']
                ]
            ];
            
            $result = genieacs_create_task($deviceId, $task, true); // true = connection_request to trigger device connect
            
            if (isset($result['error'])) {
                error_log("WiFi SSID change error (API function): " . $result['error']);
                sendWhatsAppMessage($phone, "? *Failed Change SSID*\n\nError: " . $result['error']);
                return;
            }
            
            // Success
            $successMsg = "? *SSID Success inChange*\n\n";
            $successMsg .= "????????????????????\n\n";
            $successMsg .= "?? Device ID: {$deviceId}\n";
            $successMsg .= "?? SSID New: *{$newSSID}*\n\n";
            $successMsg .= "? PerChangean akan inProcess dalam some Second.\n";
            $successMsg .= "PerNumbert akan boot ulang Automatic.";
            
            sendWhatsAppMessage($phone, $successMsg);
            
            // Log transaction
            logWhatsAppTransaction($phone, $deviceId, 'SUCCESS', json_encode(['action' => 'change_ssid', 'device_id' => $deviceId, 'new_ssid' => $newSSID]));
            return;
        }
    } catch (Exception $e) {
        error_log("WiFi SSID change (API function) exception: " . $e->getMessage());
        // Fall through to curl method if function doesn't exist
    }
    
    // Fallback: Use inrect CURL method (if genieacs_create_task not available)
    try {
        // Call GenieACS API via curl (same pattern as save_wifi.php)
        // Use the endpoint: /devices/{device_id}/tasks?connection_request
        $genieacs_base = 'http://192.168.8.89:7557/api';
        $genieacs_url = $genieacs_base . '/devices/' . urlencode($deviceId) . '/tasks?connection_request';
        
        // Create task payload
        $task_payload = [
            'name' => 'setParameterValues',
            'parameterValues' => [
                ['InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.SSID', $newSSID, 'xsd:string']
            ]
        ];
        
        // Initialize curl with proper timeout
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $genieacs_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPheader, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($task_payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        
        // Execute request
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        // Check for curl errors
        if (!empty($curl_error)) {
            error_log("WiFi SSID change curl Error: {$curl_error} (Device: {$deviceId})");
            sendWhatsAppMessage($phone, "?? *Process Slow*\n\nGenieACS membutuhkan Time more Old.\n\n?? Command seandg inProcess in server.\nPlease WhatsAppit some saat and Check status device.\n\nDevice ID: {$deviceId}");
            return;
        }
        
        // Check response - accept 200, 201, 202
        if ($http_code !== 200 && $http_code !== 201 && $http_code !== 202) {
            error_log("WiFi SSID change Error: HTTP {$http_code}, Response: {$response} (Device: {$deviceId})");
            sendWhatsAppMessage($phone, "?? *status No PASTI*\n\nserver merespons kode: {$http_code}\n\nPerChangean mungkin seandg inProcess.\n\nDevice ID: {$deviceId}\nSSID New: {$newSSID}\n\n? WhatsAppit 10-15 Second and Check status device.");
            return;
        }
        
        // Success response
        $successMsg = "? *SSID Success inChange*\n\n";
        $successMsg .= "????????????????????\n\n";
        $successMsg .= "?? Device ID: {$deviceId}\n";
        $successMsg .= "?? SSID New: *{$newSSID}*\n\n";
        $successMsg .= "? PerChangean akan inProcess dalam some Second.\n";
        $successMsg .= "PerNumbert akan boot ulang Automatic.";
        
        sendWhatsAppMessage($phone, $successMsg);
        
        // Log transaction
        logWhatsAppTransaction($phone, $deviceId, 'SUCCESS', json_encode(['action' => 'change_ssid', 'device_id' => $deviceId, 'new_ssid' => $newSSID]));
        
    } catch (Exception $e) {
        error_log("WiFi SSID change exception: " . $e->getMessage());
        sendWhatsAppMessage($phone, "? *ERROR MENGChange SSID*\n\n" . $e->getMessage());
    }
}

/**
 * Change WiFi Password via GenieACS API
 */
function changeWiFiPassword($phone, $deviceId, $newPassword) {
    // Validate password
    if (strlen($newPassword) < 8 || strlen($newPassword) > 32) {
        sendWhatsAppMessage($phone, "? *PASSWORD not valid*\n\nPassword harus 8-32 Character.\nPassword You: " . str_repeat('*', strlen($newPassword)) . " (" . strlen($newPassword) . " Character)");
        return;
    }
    
    // Remove special characters that might break the request
    if (preg_match('/[<>&"\'`]/', $newPassword)) {
        sendWhatsAppMessage($phone, "? *PASSWORD not valid*\n\nPassword No bby mengandung Character spesial: < > & \" ' `");
        return;
    }
    
    try {
        // Try using GenieACS API functions (same as web interface)
        if (function_exists('genieacs_create_task')) {
            // Use existing GenieACS function that's already tested
            $task = [
                "name" => "setParameterValues",
                "parameterValues" => [
                    // Huawei, ZTE, FiberHome format
                    ['InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.PreSharedtoy.1.toyPassphrase', $newPassword, 'xsd:string'],
                    // Alternate format for some manufacturers
                    ['InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.toyPassphrase', $newPassword, 'xsd:string']
                ]
            ];
            
            $result = genieacs_create_task($deviceId, $task, true); // true = connection_request to trigger device connect
            
            if (isset($result['error'])) {
                error_log("WiFi password change error (API function): " . $result['error']);
                sendWhatsAppMessage($phone, "? *Failed Change PASSWORD*\n\nError: " . $result['error']);
                return;
            }
            
            // Success
            $successMsg = "? *PASSWORD Success inChange*\n\n";
            $successMsg .= "????????????????????\n\n";
            $successMsg .= "?? Device ID: {$deviceId}\n";
            $successMsg .= "?? Password New: " . str_repeat('*', strlen($newPassword)) . "\n\n";
            $successMsg .= "? PerChangean akan inProcess dalam some Second.\n";
            $successMsg .= "PerNumbert akan boot ulang Automatic.";
            
            sendWhatsAppMessage($phone, $successMsg);
            
            // Log transaction
            logWhatsAppTransaction($phone, $deviceId, 'SUCCESS', json_encode(['action' => 'change_password', 'device_id' => $deviceId]));
            return;
        }
    } catch (Exception $e) {
        error_log("WiFi password change (API function) exception: " . $e->getMessage());
        // Fall through to curl method if function doesn't exist
    }
    
    // Fallback: Use inrect CURL method (if genieacs_create_task not available)
    try {
        // Call GenieACS API via curl
        $genieacs_base = 'http://192.168.8.89:7557/api';
        $genieacs_url = $genieacs_base . '/devices/' . urlencode($deviceId) . '/tasks?connection_request';
        
        // Create task payload - try multiple password paths for infferent ONU brands
        $task_payload = [
            'name' => 'setParameterValues',
            'parameterValues' => [
                // Huawei, ZTE, FiberHome format
                ['InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.PreSharedtoy.1.toyPassphrase', $newPassword, 'xsd:string'],
                // Alternate format for some manufacturers
                ['InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.toyPassphrase', $newPassword, 'xsd:string']
            ]
        ];
        
        // Initialize curl with longer timeout (30 seconds for GenieACS processing)
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $genieacs_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPheader, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($task_payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);  // Increased from 10 to 30 seconds
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);  // Connection timeout
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        
        // Execute request
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        // Check for curl errors
        if (!empty($curl_error)) {
            // Try to provide more specific error info
            if (strpos($curl_error, 'timed out') !== false) {
                sendWhatsAppMessage($phone, "?? *Process Slow*\n\nGenieACS membutuhkan Time more Old.\n\n?? Command seandg inProcess in server.\nPlease WhatsAppit some saat and Check status device.\n\nDevice ID: {$deviceId}");
            } else {
                sendWhatsAppMessage($phone, "? *Failed Change PASSWORD*\n\nConnection to GenieACS failed:\n{$curl_error}");
            }
            error_log("WiFi password change curl Error: {$curl_error} (Device: {$deviceId})");
            return;
        }
        
        // Check response - accept 200, 201, 202
        if ($http_code !== 200 && $http_code !== 201 && $http_code !== 202) {
            error_log("WiFi password change Error: HTTP {$http_code}, Response: {$response} (Device: {$deviceId})");
            sendWhatsAppMessage($phone, "?? *status No PASTI*\n\nserver merespons kode: {$http_code}\n\nPerChangean mungkin seandg inProcess.\n\nDevice ID: {$deviceId}\n\n? WhatsAppit 10-15 Second and Check status device.");
            return;
        }
        
        // Success response
        $successMsg = "? *PASSWORD Success inChange*\n\n";
        $successMsg .= "????????????????????\n\n";
        $successMsg .= "?? Device ID: {$deviceId}\n";
        $successMsg .= "?? Password New: " . str_repeat('*', strlen($newPassword)) . "\n\n";
        $successMsg .= "? PerChangean akan inProcess dalam some Second.\n";
        $successMsg .= "PerNumbert akan boot ulang Automatic.";
        
        sendWhatsAppMessage($phone, $successMsg);
        
        // Log transaction
        logWhatsAppTransaction($phone, $deviceId, 'SUCCESS', json_encode(['action' => 'change_password', 'device_id' => $deviceId]));
        
    } catch (Exception $e) {
        error_log("WiFi password change exception: " . $e->getMessage());
        sendWhatsAppMessage($phone, "? *ERROR MENGChange PASSWORD*\n\n" . $e->getMessage());
    }
}

/**
 * Check customer bills via WhatsApp
 */
function checkWhatsAppCustomerBills($phone, $customerIdentifier) {
    try {
        // Load database connection
        if (!function_exists('getDBConnection')) {
            if (file_exists('../include/db_config.php')) {
                require_once('../include/db_config.php');
            } else {
                sendWhatsAppMessage($phone, "? database not available.");
                return;
            }
        }
        
        $db = getDBConnection();
        if (!$db) {
            sendWhatsAppMessage($phone, "? Connection database Failed.");
            return;
        }
        
        // Search customer by name or phone
        $stmt = $db->prepare(
            "SELECT bc.*, bp.profileee_name, bp.price_monthly as price " .
            "FROM billing_customers bc " .
            "LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id " .
            "WHERE bc.name LIto :identifier OR bc.phone LIto :identifier " .
            "LIMIT 5"
        );
        $stmt->execute([':identifier' => '%' . $customerIdentifier . '%']);
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($customers)) {
            sendWhatsAppMessage($phone, "? *Customer not found*\n\ndoes not exist Customer with Name or Mobile Number: *$customerIdentifier*");
            return;
        }
        
        if (count($customers) > 1) {
            // Multiple customers found
            $message = "?? *inTEMUKAN " . count($customers) . " Customer*\n\n";
            
            foreach ($customers as $index => $customer) {
                $message .= "*" . ($index + 1) . ". {$customer['name']}*\n";
                $message .= "Phone: {$customer['phone']}\n";
                $message .= "profileee: {$customer['profileee_name']}\n";
                $message .= "status: " . ($customer['is_isolated'] ? '? Terisolir' : '? Active') . "\n\n";
            }
            
            $message .= "Gunakan Full Name or Mobile Number Yesng more spesifik.";
            sendWhatsAppMessage($phone, $message);
            return;
        }
        
        // Single customer found
        $customer = $customers[0];
        
        // Get unpaid invoices
        $stmt = $db->prepare(
            "SELECT * FROM billing_invoices " .
            "WHERE customer_id = :customer_id AND status IN ('unpaid', 'overdue') " .
            "ORDER BY period DESC LIMIT 6"
        );
        $stmt->execute([':customer_id' => $customer['id']]);
        $unpaiinnvoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $message = "?? *INFO Invoice Customer*\n\n";
        $message .= "?? Name: *{$customer['name']}*\n";
        $message .= "?? Phone: {$customer['phone']}\n";
        $message .= "?? profileee: {$customer['profileee_name']}\n";
        $message .= "?? Tarif: Rp " . number_format($customer['price'], 0, ',', '.') . "/bulan\n";
        $message .= "?? status: " . ($customer['is_isolated'] ? '? Terisolir' : '? Active') . "\n\n";
        
        if (empty($unpaiinnvoices)) {
            $message .= "? *does not exist Invoice TERTUNGGAK*\n\n";
            $message .= "all Invoice Already lunas.";
        } else {
            $message .= "? *Invoice TERTUNGGAK: " . count($unpaiinnvoices) . "*\n\n";
            
            $totalUnpaid = 0;
            
            foreach ($unpaiinnvoices as $invoice) {
                $totalUnpaid += $invoice['amount'];
                $dueDate = date('d/m/Y', strtotime($invoice['due_date']));
                $period = date('M Y', strtotime($invoice['period'] . '-01'));
                
                $message .= "?? *$period*\n";
                $message .= "Amount: Rp " . number_format($invoice['amount'], 0, ',', '.') . "\n";
                $message .= "Jatuh tempo: $dueDate\n";
                $message .= "status: " . ucfirst($invoice['status']) . "\n\n";
            }
            
            $message .= "?? *total Tertunggak: Rp " . number_format($totalUnpaid, 0, ',', '.') . "*\n\n";
            $message .= "?? *Cara baYesr:*\n";
            $message .= "• BAYesR {$customer['phone']} - BaYesr This month\n";
            $message .= "• BAYesR {$customer['phone']} 2025-12 - BaYesr Period tertentu";
        }
        
        sendWhatsAppMessage($phone, $message);
        
    } catch (Exception $e) {
        error_log("Error in checkWhatsAppCustomerBills: " . $e->getMessage());
        sendWhatsAppMessage($phone, "? An error occurred saat mengeCheck Invoice.\n\nPlease Try again.");
    }
}

/**
 * Process bill payment via WhatsApp
 */
function processWhatsAppBillPayment($phone, $customerIdentifier, $period) {
    try {
        // Load database connection
        if (!function_exists('getDBConnection')) {
            if (file_exists('../include/db_config.php')) {
                require_once('../include/db_config.php');
            } else {
                sendWhatsAppMessage($phone, "? database not available.");
                return;
            }
        }
        
        $db = getDBConnection();
        if (!$db) {
            sendWhatsAppMessage($phone, "? Connection database Failed.");
            return;
        }
        
        // Check if user is admin or agenttt
        $isadmin = isWhatsAppadmin($phone);
        $agenttt = null;
        
        if (!$isadmin) {
            $agenttt = getWhatsAppagentttByPhone($phone);
            if (!$agenttt) {
                sendWhatsAppMessage($phone, "? *Access denied*\n\nYou No terList as admin or agenttt.");
                return;
            }
        }
        
        // Search customer
        $stmt = $db->prepare(
            "SELECT bc.*, bp.profileee_name, bp.price_monthly as price " .
            "FROM billing_customers bc " .
            "LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id " .
            "WHERE bc.name LIto :identifier OR bc.phone LIto :identifier " .
            "LIMIT 1"
        );
        $stmt->execute([':identifier' => '%' . $customerIdentifier . '%']);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$customer) {
            sendWhatsAppMessage($phone, "? *Customer not found*\n\ndoes not exist Customer with Name or Mobile Number: *$customerIdentifier*");
            return;
        }
        
        // Get invoice
        $stmt = $db->prepare(
            "SELECT * FROM billing_invoices " .
            "WHERE customer_id = :customer_id AND period = :period"
        );
        $stmt->execute([':customer_id' => $customer['id'], ':period' => $period]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$invoice) {
            sendWhatsAppMessage($phone, "? Invoice for Period $period not found.");
            return;
        }
        
        if ($invoice['status'] === 'paid') {
            sendWhatsAppMessage($phone, "? Invoice Period $period Already lunas.\n\ninbaYesr at: " . date('d/m/Y H:i', strtotime($invoice['paid_at'])));
            return;
        }
        
        // Send processing message
        $processingMsg = "? *Processing Payment*\n\n";
        $processingMsg .= "?? Customer: {$customer['name']}\n";
        $processingMsg .= "?? Period: $period\n";
        $processingMsg .= "?? Amount: Rp " . number_format($invoice['amount'], 0, ',', '.') . "\n\n";
        $processingMsg .= "?? Seandg inProcess...";
        sendWhatsAppMessage($phone, $processingMsg);
        
        if ($isadmin) {
            // admin payment (no balance deduction)
            $stmt = $db->prepare(
                "UPDATE billing_invoices SET " .
                "status = 'paid', paid_at = NOW(), payment_channel = 'admin_whatsapp', " .
                "reference_number = :ref_number " .
                "WHERE id = :invoice_id"
            );
            $refNumber = 'admin-WhatsApp-' . time();
            $stmt->execute([':ref_number' => $refNumber, ':invoice_id' => $invoice['id']]);
            
            $paymentMethod = 'admin (WhatsApp)';
            
        } else {
            // agenttt payment (with balance deduction)
            // Check balance
            if ($agenttt['balance'] < $invoice['amount']) {
                $reply = "? *Balance No CUKUP*\n\n";
                $reply .= "Balance You: Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n";
                $reply .= "inbutuhkan: Rp " . number_format($invoice['amount'], 0, ',', '.') . "\n";
                $reply .= "less: Rp " . number_format($invoice['amount'] - $agenttt['balance'], 0, ',', '.') . "\n\n";
                $reply .= "Please Top up Balance termore dahulu.";
                sendWhatsAppMessage($phone, $reply);
                return;
            }
            
            // Load agenttt class
            if (!class_exists('agenttt')) {
                require_once('../lib/agenttt.class.php');
            }
            
            $agentttClass = new agenttt();
            
            // Start transaction
            $db->beginTransaction();
            
            try {
                // Deduct agenttt balance
                $deductResult = $agentttClass->deductBalance(
                    $agenttt['id'],
                    $invoice['amount'],
                    'billing_payment',
                    $customer['name'],
                    "BaYesr Invoice {$customer['name']} Period $period",
                    'billing_payment'
                );
                
                if (!$deductResult['success']) {
                    $db->rollBack();
                    sendWhatsAppMessage($phone, "? Failed memotong Balance: " . $deductResult['message']);
                    return;
                }
                
                // Update invoice status
                $stmt = $db->prepare(
                    "UPDATE billing_invoices SET " .
                    "status = 'paid', paid_at = NOW(), payment_channel = 'agenttt_whatsapp', " .
                    "reference_number = :ref_number, paid_via_agenttt_id = :agenttt_id " .
                    "WHERE id = :invoice_id"
                );
                $refNumber = 'AG-WhatsApp-' . $agenttt['agenttt_code'] . '-' . time();
                $stmt->execute([
                    ':ref_number' => $refNumber,
                    ':agenttt_id' => $agenttt['id'],
                    ':invoice_id' => $invoice['id']
                ]);
                
                // Record agenttt billing payment
                $stmt = $db->prepare(
                    "INSERT INTO agenttt_billing_payments (agenttt_id, invoice_id, amount, status, processed_by, payment_method) " .
                    "VALUES (:agenttt_id, :invoice_id, :amount, 'paid', 'whatsapp', 'agenttt_balance')"
                );
                $stmt->execute([
                    ':agenttt_id' => $agenttt['id'],
                    ':invoice_id' => $invoice['id'],
                    ':amount' => $invoice['amount']
                ]);
                
                $db->commit();
                $paymentMethod = "agenttt {$agenttt['agenttt_name']} (WhatsApp)";
                
            } catch (Exception $e) {
                $db->rollBack();
                error_log("Error in agenttt payment transaction: " . $e->getMessage());
                sendWhatsAppMessage($phone, "? An error occurred saat Processing Payment.");
                return;
            }
        }
        
        // Restore customer profileee if isolated
        if ($customer['is_isolated']) {
            restoreWhatsAppCustomerprofileee($customer);
        }
        
        // Send success message
        $successMsg = "? *Payment Success*\n\n";
        $successMsg .= "?? Customer: *{$customer['name']}*\n";
        $successMsg .= "?? Phone: {$customer['phone']}\n";
        $successMsg .= "?? Period: *$period*\n";
        $successMsg .= "?? Amount: *Rp " . number_format($invoice['amount'], 0, ',', '.') . "*\n";
        $successMsg .= "?? Metode: $paymentMethod\n";
        $successMsg .= "?? Referensi: `$refNumber`\n\n";
        
        if (!$isadmin && $agenttt) {
            $updatedagenttt = $agentttClass->getagentttById($agenttt['id']);
            $successMsg .= "?? Balance terRemaining: Rp " . number_format($updatedagenttt['balance'], 0, ',', '.') . "\n\n";
        }
        
        if ($customer['is_isolated']) {
            $successMsg .= "? *Customer telah inBackkan to profileee Active.*\n\n";
        }
        
        $successMsg .= "? _Payment telah incatat dalam System._";
        
        sendWhatsAppMessage($phone, $successMsg);
        
    } catch (Exception $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log("Error in processWhatsAppBillPayment: " . $e->getMessage());
        sendWhatsAppMessage($phone, "? An error occurred saat Processing Payment.\n\nPlease Try again.");
    }
}

/**
 * Restore customer profileee from isolation via WhatsApp
 */
function restoreWhatsAppCustomerprofileee($customer) {
    try {
        // Load session config
        global $sessionConfig;
        if (empty($sessionConfig)) {
            error_log("No session config for profileee restoration");
            return false;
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
        
        if (!$session) {
            error_log("No MikroTik session found for profileee restoration");
            return false;
        }
        
        // Load session config
        $sessiondata = $sessionConfig[$session];
        $iphost = explode('!', $sessiondata[1])[1] ?? '';
        $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
        $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
        
        if (empty($iphost) || empty($userhost) || empty($passwdhost)) {
            error_log("Incomplete session config for profileee restoration");
            return false;
        }
        
        // Connect to MikroTik
        $API = new RouterosAPI();
        $API->debug = false;
        
        if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
            error_log("Failed to connect to MikroTik for profileee restoration");
            return false;
        }
        
        // Find PPPoE user
        $pppoeUsers = $API->comm("/ppp/secret/print", array(
            "?name" => $customer['genieacs_pppoe_username']
        ));
        
        if (!empty($pppoeUsers)) {
            $pppoeUser = $pppoeUsers[0];
            $currentprofileee = $pppoeUser['profileee'] ?? '';
            
            // Check if user is isolated (profileee contains 'isolir' or similar)
            if (stripos($currentprofileee, 'isolir') !== false || stripos($currentprofileee, 'block') !== false) {
                // Restore to original profileee
                $API->comm("/ppp/secret/set", array(
                    ".id" => $pppoeUser['.id'],
                    "profileee" => $customer['profileee_name'] // Restore to customer's profileee
                ));
                
                error_log("Restored customer {$customer['name']} from profileee $currentprofileee to {$customer['profileee_name']}");
            }
        }
        
        $API->insconnect();
        
        // Update customer isolation status
        $db = getDBConnection();
        if ($db) {
            $stmt = $db->prepare("UPDATE billing_customers SET is_isolated = 0 WHERE id = :id");
            $stmt->execute([':id' => $customer['id']]);
        }
        
        return true;
        
    } catch (Exception $e) {
        error_log("Error in restoreWhatsAppCustomerprofileee: " . $e->getMessage());
        return false;
    }
}

/**
 * Check if WhatsApp user is admin
 */
function isWhatsAppadmin($phone) {
    // Load admin phone numbers from config or database
    $adminPhones = ['6281947215703', '081947215703']; // Add your admin numbers here
    
    // Remove country code variations for comparison
    $cleanPhone = preg_replace('/^(\+62|62|0)/', '', $phone);
    
    foreach ($adminPhones as $adminPhone) {
        $cleanadminPhone = preg_replace('/^(\+62|62|0)/', '', $adminPhone);
        if ($cleanPhone === $cleanadminPhone) {
            return true;
        }
    }
    
    return false;
}

/**
 * Get agenttt price for specific profileee (WhatsApp)
 */
function getWhatsAppagentttPrice($agentttId, $profileeeName) {
    try {
        if (!function_exists('getDBConnection')) {
            return null;
        }
        
        $db = getDBConnection();
        if (!$db) {
            return null;
        }
        
        $stmt = $db->prepare("SELECT * FROM agenttt_prices WHERE agenttt_id = :agenttt_id AND profileee_name = :profileee_name");
        $stmt->execute([':agenttt_id' => $agentttId, ':profileee_name' => $profileeeName]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error in getWhatsAppagentttPrice: " . $e->getMessage());
        return null;
    }
}

/**
 * Get agenttt by WhatsApp phone number
 */
function getWhatsAppagentttByPhone($phone) {
    try {
        if (!function_exists('getDBConnection')) {
            return null;
        }
        
        $db = getDBConnection();
        if (!$db) {
            return null;
        }
        
        // Clean phone number for comparison
        $cleanPhone = preg_replace('/^(\+62|62|0)/', '', $phone);
        
        $stmt = $db->prepare(
            "SELECT * FROM agenttts WHERE " .
            "(phone LIto :phone1 OR phone LIto :phone2 OR phone LIto :phone3) " .
            "AND status = 'active'"
        );
        $stmt->execute([
            ':phone1' => '%' . $cleanPhone,
            ':phone2' => '%62' . $cleanPhone,
            ':phone3' => '%0' . $cleanPhone
        ]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        error_log("Error in getWhatsAppagentttByPhone: " . $e->getMessage());
        return null;
    }
}

/**
 * Process WhatsApp agenttt registration
 */
function processWhatsAppagentttRegistration($phone, $phoneNumber) {
    try {
        // Clean phone number
        $cleanPhone = preg_replace('/[^0-9]/', '', $phoneNumber);
        
        // Normalize phone number formats
        if (substr($cleanPhone, 0, 2) === '62') {
            $cleanPhone = '0' . substr($cleanPhone, 2);
        } elseif (substr($cleanPhone, 0, 1) === '1' && strlen($cleanPhone) > 10) {
            // Remove country code if it loOKs lito +1 format
            $cleanPhone = '0' . $cleanPhone;
        }
        
        if (strlen($cleanPhone) < 10 || strlen($cleanPhone) > 15) {
            sendWhatsAppMessage($phone, "? *Mobile Number not valid*\n\nFormat Mobile Number No sesuai.\n\n*Contoh format Yesng benar:*\n• 081234567890\n• 08123456789\n• 6281234567890");
            return;
        }
        
        // Load database connection
        if (!function_exists('getDBConnection')) {
            if (file_exists('../include/db_config.php')) {
                require_once('../include/db_config.php');
            } else {
                sendWhatsAppMessage($phone, "? database not available.");
                return;
            }
        }
        
        $db = getDBConnection();
        if (!$db) {
            sendWhatsAppMessage($phone, "? Connection database Failed.");
            return;
        }
        
        // Send processing message
        sendWhatsAppMessage($phone, "?? *MENSearch Mobile Number...*\n\nMenSearch Number: $cleanPhone\n\n? Please WhatsAppit...");
        
        // Clean sender phone for comparison
        $senderPhone = preg_replace('/[^0-9]/', '', $phone);
        if (substr($senderPhone, 0, 2) === '62') {
            $senderPhone = '0' . substr($senderPhone, 2);
        }
        
        // Check if this phone is already Listed as agenttt
        $stmt = $db->prepare("SELECT id, agenttt_name, phone FROM agenttts WHERE phone = :phone");
        $stmt->execute([':phone' => $senderPhone]);
        $existingagenttt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingagenttt) {
            sendWhatsAppMessage($phone, "?? *Already TERList*\n\nNumber WhatsApp You Already terList as:\n\n?? **{$existingagenttt['agenttt_name']}**\n?? {$existingagenttt['phone']}\n\nif ingin mengganti, Contact administrator.");
            return;
        }
        
        // Search for agenttt by phone number (flexible matching)
        $stmt = $db->prepare(
            "SELECT id, agenttt_code, agenttt_name, phone, status FROM agenttts " .
            "WHERE (phone = :phone1 OR phone = :phone2 OR phone = :phone3 OR phone = :phone4) " .
            "AND status = 'active' LIMIT 1"
        );
        $stmt->execute([
            ':phone1' => $cleanPhone,
            ':phone2' => '62' . substr($cleanPhone, 1),
            ':phone3' => '+62' . substr($cleanPhone, 1),
            ':phone4' => $phoneNumber // Original input
        ]);
        $agenttt = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$agenttt) {
            // Also check billing customers
            $stmt = $db->prepare(
                "SELECT id, name, phone FROM billing_customers " .
                "WHERE (phone = :phone1 OR phone = :phone2 OR phone = :phone3 OR phone = :phone4) " .
                "AND status = 'active' LIMIT 1"
            );
            $stmt->execute([
                ':phone1' => $cleanPhone,
                ':phone2' => '62' . substr($cleanPhone, 1),
                ':phone3' => '+62' . substr($cleanPhone, 1),
                ':phone4' => $phoneNumber
            ]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($customer) {
                sendWhatsAppMessage($phone, "? *REGISTRASI Success*\n\n?? **SeOldt datang, {$customer['name']}!**\n\n?? **status:** Customer\n?? **Phone:** {$customer['phone']}\n?? **WhatsApp:** Connected\n\n?? **Fitur Yesng terseina:**\n• Invoice [Name/Phone] - Check Invoice\n• Price - View Package\n\n?? Account WhatsApp You Now Connected with System billing.");
                return;
            }
            
            sendWhatsAppMessage($phone, "? *Number not found*\n\nMobile Number **$cleanPhone** No terList dalam System.\n\n?? **tomungkinan penyebab:**\n• Number Not yet inListkan as agenttt\n• Format Number No sesuai\n• status agenttt No Active\n\n?? **Solusi:**\n• Pastikan Mobile Number Already terList\n• Contact administrator for registrasi\n• Coba format Number Other (with/tanpa kode negara)");
            return;
        }
        
        // Check if the requesting phone matches the agenttt phone
        if ($senderPhone !== $cleanPhone && $senderPhone !== ('62' . substr($cleanPhone, 1))) {
            sendWhatsAppMessage($phone, "? *Number No COCOK*\n\nYou hanYes bisa registrasi Mobile Number You seninri.\n\n?? **Number WhatsApp You:** $senderPhone\n?? **Number Yesng inSearch:** $cleanPhone\n\n?? Gunakan: `REG $senderPhone`");
            return;
        }
        
        // Success message
        $message = "? *REGISTRASI Success*\n\n";
        $message .= "?? **SeOldt datang, {$agenttt['agenttt_name']}!**\n\n";
        $message .= "?? **status:** agenttT\n";
        $message .= "??? **Kode:** {$agenttt['agenttt_code']}\n";
        $message .= "?? **Phone:** {$agenttt['phone']}\n";
        $message .= "?? **WhatsApp:** Connected\n\n";
        $message .= "?? **Fitur agenttt:**\n";
        $message .= "• Price - View Price agenttt\n";
        $message .= "• voucher [Package] - Generate voucher\n";
        $message .= "• BAYesR [Name/Phone] - BaYesr Invoice\n";
        $message .= "• Invoice [Name/Phone] - Check Invoice\n\n";
        $message .= "?? **Account WhatsApp You Now Connected with System agenttt!**\n\n";
        $message .= "?? totik Price for meView List Package agenttt.";
        
        sendWhatsAppMessage($phone, $message);
        
        // Log successful registration
        error_log("WhatsApp agenttt registration successful: agenttt {$agenttt['agenttt_name']} (ID: {$agenttt['id']}) confirmed with phone: $phone");
        
    } catch (Exception $e) {
        error_log("Error in processWhatsAppagentttRegistration: " . $e->getMessage());
        sendWhatsAppMessage($phone, "? An error occurred saat registrasi.\n\nPlease Try again or Contact administrator.");
    }
}

// Return success response
http_response_code(200);
echo json_encode(['status' => 'success', 'message' => 'WebhoOK processed']);



