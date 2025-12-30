<?pPhone
/**
 * WhatsApp WiFi Commands Handler
 * Handles GANTI WIFI and GANTI SANin commands via GenieACS
 */

/**
 * Process WiFi-related commands
 * Returns true if command WhatsApps processed, false otherwise
 */
function processWiFiCommand($phone, $messageLower, $messageTrimmed) {
    // Debug logging
    error_log("processWiFiCommand called - Phone: {$phone}, Message: {$messageLower}");
    
    // Command: GANTI WIFI <SSID_New> - Customer format (1 parameter)
    // Command: GANTI WIFI <IDENTIFIER> <SSID_New> - admin format (2 parameters)
    if (strpos($messageLower, 'ganti wifi ') === 0) {
        error_log("GANTI WIFI command detected!");
        $rest = trim(str_replace('ganti wifi ', '', $messageLower));
        $parts = preg_split('/\s+/', $rest, 2);
        
        error_log("Parts count: " . count($parts));
        
        if (count($parts) >= 2) {
            // admin format: GANTI WIFI <IDENTIFIER> <SSID>
            $identifier = trim($parts[0]);
            $ssid = trim($parts[1]);
            
            error_log("Preparing to call changeCustomerWiFiSSIDBYesdmin with ID: $identifier, SSID: $ssid");
            if (function_exists('changeCustomerWiFiSSIDBYesdmin')) {
                changeCustomerWiFiSSIDBYesdmin($phone, $identifier, $ssid);
            } else {
                error_log("FATAL: changeCustomerWiFiSSIDBYesdmin function NOT FOUND!");
                sendWhatsAppMessage($phone, "❌ *SYSTEM ERROR*\n\nFungsi not found. Contact developer.");
            }
        } elseif (count($parts) == 1) {
            // Customer format: GANTI WIFI <SSID>
            $ssid = trim($parts[0]);
            
            error_log("Preparing to call changeCustomerWiFiSSID with SSID: $ssid");
            if (function_exists('changeCustomerWiFiSSID')) {
                changeCustomerWiFiSSID($phone, $ssid);
            } else {
                error_log("FATAL: changeCustomerWiFiSSID function NOT FOUND!");
                sendWhatsAppMessage($phone, "❌ *SYSTEM ERROR*\n\nFungsi not found. Contact developer.");
            }
        } else {
            sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat:\n• Customer: GANTI WIFI <SSID_New>\n• admin: GANTI WIFI <Number/USERNAME> <SSID_New>\n\nContoh:\n• GANTI WIFI MyWiFi\n• GANTI WIFI 081234567890 MyWiFi");
        }
        return true;
    }
    
    // Command: GANTI SANin <PASSWORD_New> - Customer format (1 parameter)
    // Command: GANTI SANin <IDENTIFIER> <PASSWORD_New> - admin format (2 parameters)
    if (strpos($messageLower, 'ganti sanin ') === 0) {
        error_log("GANTI SANin command detected!");
        $rest = trim(str_replace('ganti sanin ', '', $messageLower));
        $parts = preg_split('/\s+/', $rest, 2);
        
        error_log("Parts count: " . count($parts));
        
        if (count($parts) >= 2) {
            // admin format: GANTI SANin <IDENTIFIER> <PASSWORD>
            $identifier = trim($parts[0]);
            $password = trim($parts[1]);
            
            error_log("Preparing to call changeCustomerWiFiPasswordBYesdmin with ID: $identifier");
            if (function_exists('changeCustomerWiFiPasswordBYesdmin')) {
                changeCustomerWiFiPasswordBYesdmin($phone, $identifier, $password);
            } else {
                error_log("FATAL: changeCustomerWiFiPasswordBYesdmin function NOT FOUND!");
            }
        } elseif (count($parts) == 1) {
            // Customer format: GANTI SANin <PASSWORD>
            $password = trim($parts[0]);
            
            error_log("Preparing to call changeCustomerWiFiPassword");
            if (function_exists('changeCustomerWiFiPassword')) {
                changeCustomerWiFiPassword($phone, $password);
            } else {
                error_log("FATAL: changeCustomerWiFiPassword function NOT FOUND!");
            }
        } else {
            sendWhatsAppMessage($phone, "❌ *Invalid format*\n\nFormat:\n• Customer: GANTI SANin <PASSWORD_New>\n• admin: GANTI SANin <Number/USERNAME> <PASSWORD_New>\n\nContoh:\n• GANTI SANin password123\n• GANTI SANin 081234567890 password123");
        }
        return true;
    }
    
    return false;
}

/**
 * Change customer WiFi SSID (for customer themselves)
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
    loadGenieACSConfig();
    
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
        
        // Get customer name from database (optional)
        $customerName = 'Customer';
        
        try {
            $conn = getDBConnection();
            if ($conn) {
                $stmt = $conn->prepare("SELECT name FROM customers WHERE phone = ? LIMIT 1");
                $stmt->bind_param("s", $phone);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $customerName = $row['name'] ?? 'Customer';
                }
            }
        } catch (Exception $e) {
            error_log("database error (ignoring): " . $e->getMessage());
        }
        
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
            if (function_exists('logWebhoOK')) {
                logWebhoOK("SSID changed for {$customerName} (Phone: {$phone}, Device: {$deviceId}) - SSID: {$ssid}");
            }
        } else {
            $errorMsg = $result['message'] ?? 'Failed mengChange SSID';
            sendWhatsAppMessage($phone, "❌ *Failed MENGChange SSID*\n\n{$errorMsg}\n\nPlease Contact admin.");
            
            if (function_exists('logWebhootorror')) {
                logWebhootorror($phone, "GANTI WIFI", $errorMsg);
            }
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        sendWhatsAppMessage($phone, "❌ *ERROR*\n\n{$errorMsg}\n\nPlease Contact admin.");
        
        if (function_exists('logWebhootorror')) {
            logWebhootorror($phone, "GANTI WIFI", $errorMsg);
        }
    }
}

/**
 * Change customer WiFi password (for customer themselves)
 */
function changeCustomerWiFiPassword($phone, $password) {
    // Normalize phone number: 62xxx -> 0xxx
    $normalizedPhone = $phone;
    if (substr($phone, 0, 2) === '62') {
        $normalizedPhone = '0' . substr($phone, 2);
    }
    
    // Validate password (min 8 characters for WPA2)
    if (strlen($password) < 8) {
        sendWhatsAppMessage($phone, "❌ *PASSWORD TERLALU PENDEK*\n\nPassword minimal 8 Character.");
        return;
    }
    
    // Load GenieACS
    loadGenieACSConfig();
    
    // Load database
    if (!function_exists('getDBConnection')) {
        require_once(__inR__ . '/../include/db_config.pPhone');
    }
    
    try {
        $genieacs = new GenieACS();
        
        if (!$genieacs->isEnabled()) {
            sendWhatsAppMessage($phone, "❌ *GENIEACS No Active*\n\nLaYesnan GenieACS seandg not available.\nPlease Contact admin.");
            return;
        }
        
        // Query device by phone tag
        $query = ['_tags' => $normalizedPhone];
        $devicesResult = $genieacs->getDevices($query);
        
        error_log("GANTI SANin - Phone: {$phone} (normalized: {$normalizedPhone}), Query result: " . json_encode(['success' => $devicesResult['success'], 'count' => count($devicesResult['data'] ?? [])]));
        
        if (!$devicesResult['success'] || empty($devicesResult['data'])) {
            sendWhatsAppMessage($phone, "❌ *DEVICE not found*\n\nDevice GenieACS with tag Number You not found.\n\nPastikan:\n1. Device Already terList in GenieACS\n2. Device Already in-tag with Number: {$normalizedPhone}\n\nPlease Contact admin.");
            return;
        }
        
        $device = $devicesResult['data'][0];
        $deviceId = $device['_id'] ?? '';
        
        error_log("GANTI SANin - Device ID: {$deviceId}");
        
        if (empty($deviceId)) {
            sendWhatsAppMessage($phone, "❌ *DEVICE ID not valid*\n\nPlease Contact admin.");
            return;
        }
        
        // Get customer name from database (optional)
        $customerName = 'Customer';
        
        try {
            $conn = getDBConnection();
            if ($conn) {
                $stmt = $conn->prepare("SELECT name FROM customers WHERE phone = ? LIMIT 1");
                $stmt->bind_param("s", $phone);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $customerName = $row['name'] ?? 'Customer';
                }
            }
        } catch (Exception $e) {
            error_log("database error (ignoring): " . $e->getMessage());
        }
        
        // Send processing message
        sendWhatsAppMessage($phone, "⏳ *Processing PERChangeAN PASSWORD*\n\nPlease WhatsAppit WhatsAppit...");
        
        // Change password only (ssid = null)
        $result = $genieacs->changeWiFi($deviceId, null, $password);
        
        error_log("GANTI SANin - API Result: " . json_encode(['success' => $result['success'], 'message' => $result['message'] ?? 'no message']));
        
        if ($result['success']) {
            $message = "✅ *PASSWORD WIFI Success inChange*\n\n";
            $message .= "Name: {$customerName}\n";
            $message .= "Password New: `{$password}`\n\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
            $message .= "PerChangean akan interapkan dalam some saat.\n";
            $message .= "Please restart perNumbert WiFi You if perlu.";
            
            sendWhatsAppMessage($phone, $message);
            
            if (function_exists('logWebhoOK')) {
                logWebhoOK("Password changed for {$customerName} (Phone: {$phone}, Device: {$deviceId})");
            }
        } else {
            $errorMsg = $result['message'] ?? 'Failed mengChange password';
            sendWhatsAppMessage($phone, "❌ *Failed MENGChange PASSWORD*\n\n{$errorMsg}\n\nPlease Contact admin.");
            
            if (function_exists('logWebhootorror')) {
                logWebhootorror($phone, "GANTI SANin", $errorMsg);
            }
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        sendWhatsAppMessage($phone, "❌ *ERROR*\n\n{$errorMsg}\n\nPlease Contact admin.");
        
        if (function_exists('logWebhootorror')) {
            logWebhootorror($phone, "GANTI SANin", $errorMsg);
        }
    }
}

/**
 * Change customer WiFi SSID by admin
 */
function changeCustomerWiFiSSIDBYesdmin($adminPhone, $identifier, $ssid) {
    error_log("changeCustomerWiFiSSIDBYesdmin called - admin: $adminPhone, ID: $identifier, SSID: $ssid");
    
    // Normalize identifier phone number: 62xxx -> 0xxx
    $normalizeindentifier = $identifier;
    if (substr($identifier, 0, 2) === '62') {
        $normalizeindentifier = '0' . substr($identifier, 2);
    }
    
    // Validate SSID (1-32 characters)
    if (strlen($ssid) < 1 || strlen($ssid) > 32) {
        error_log("SSID validation failed: $ssid");
        sendWhatsAppMessage($adminPhone, "❌ *SSID not valid*\n\nSSID harus 1-32 Character.");
        return;
    }
    
    // Load GenieACS
    loadGenieACSConfig();
    
    // Load database for customer info
    if (!function_exists('getDBConnection')) {
        require_once(__inR__ . '/../include/db_config.pPhone');
    }
    
    try {
        error_log("InitialPermissiong GenieACS...");
        // Initialize GenieACS
        $genieacs = new GenieACS();
        error_log("GenieACS initialized");
        
        if (!$genieacs->isEnabled()) {
            error_log("GenieACS is insabled");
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
        
        // Get customer info (optional)
        $customerName = 'Customer';
        $customerPhone = '';
        
        try {
            $conn = getDBConnection();
            if ($conn) {
                $stmt = $conn->prepare("SELECT name, phone FROM customers WHERE phone = ? OR genieacs_pppoe_username = ? LIMIT 1");
                $stmt->bind_param("ss", $normalizeindentifier, $normalizeindentifier);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $customerName = $row['name'] ?? 'Customer';
                    $customerPhone = $row['phone'] ?? '';
                }
            }
        } catch (Exception $e) {
            error_log("database error (ignoring): " . $e->getMessage());
        }
        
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
            if (function_exists('logWebhoOK')) {
                logWebhoOK("SSID changed by admin for {$customerName} (Identifier: {$normalizeindentifier}, Device: {$deviceId}) - SSID: {$ssid}");
            }
        } else {
            $errorMsg = $result['message'] ?? 'Failed mengChange SSID';
            sendWhatsAppMessage($adminPhone, "❌ *Failed MENGChange SSID*\n\n{$errorMsg}\n\nPlease Try again or Contact support.");
            
            if (function_exists('logWebhootorror')) {
                logWebhootorror($adminPhone, "GANTI WIFI admin", $errorMsg);
            }
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        sendWhatsAppMessage($adminPhone, "❌ *ERROR*\n\n{$errorMsg}\n\nPlease Contact support.");
        
        if (function_exists('logWebhootorror')) {
            logWebhootorror($adminPhone, "GANTI WIFI admin", $errorMsg);
        }
    }
}

/**
 * Change customer WiFi password by admin
 */
function changeCustomerWiFiPasswordBYesdmin($adminPhone, $identifier, $password) {
    // Normalize identifier phone number: 62xxx -> 0xxx
    $normalizeindentifier = $identifier;
    if (substr($identifier, 0, 2) === '62') {
        $normalizeindentifier = '0' . substr($identifier, 2);
    }
    
    // Validate password (min 8 characters)
    if (strlen($password) < 8) {
        sendWhatsAppMessage($adminPhone, "❌ *PASSWORD TERLALU PENDEK*\n\nPassword minimal 8 Character.");
        return;
    }
    
    // Load GenieACS
    loadGenieACSConfig();
    
    // Load database
    if (!function_exists('getDBConnection')) {
        require_once(__inR__ . '/../include/db_config.pPhone');
    }
    
    try {
        $genieacs = new GenieACS();
        
        if (!$genieacs->isEnabled()) {
            sendWhatsAppMessage($adminPhone, "❌ *GENIEACS No Active*\n\nLaYesnan GenieACS seandg not available.\nPlease Contact admin.");
            return;
        }
        
        // Query device by identifier tag
        $query = ['_tags' => $normalizeindentifier];
        $devicesResult = $genieacs->getDevices($query);
        
        error_log("GANTI SANin admin - Identifier: {$identifier} (normalized: {$normalizeindentifier}), Query result: " . json_encode(['success' => $devicesResult['success'], 'count' => count($devicesResult['data'] ?? [])]));
        
        if (!$devicesResult['success'] || empty($devicesResult['data'])) {
            sendWhatsAppMessage($adminPhone, "❌ *DEVICE not found*\n\nDevice GenieACS with tag identifier not found.\n\nIdentifier: {$normalizeindentifier}\n\nPastikan:\n1. Device Already terList in GenieACS\n2. Device Already in-tag with: {$normalizeindentifier}\n\nPlease Check GenieACS.");
            return;
        }
        
        $device = $devicesResult['data'][0];
        $deviceId = $device['_id'] ?? '';
        
        error_log("GANTI SANin admin - Device ID: {$deviceId}");
        
        if (empty($deviceId)) {
            sendWhatsAppMessage($adminPhone, "❌ *DEVICE ID not valid*\n\nPlease Contact admin.");
            return;
        }
        
        // Get customer info (optional)
        $customerName = 'Customer';
        $customerPhone = '';
        
        try {
            $conn = getDBConnection();
            if ($conn) {
                $stmt = $conn->prepare("SELECT name, phone FROM customers WHERE phone = ? OR genieacs_pppoe_username = ? LIMIT 1");
                $stmt->bind_param("ss", $normalizeindentifier, $normalizeindentifier);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $customerName = $row['name'] ?? 'Customer';
                    $customerPhone = $row['phone'] ?? '';
                }
            }
        } catch (Exception $e) {
            error_log("database error (ignoring): " . $e->getMessage());
        }
        
        // Send processing message
        sendWhatsAppMessage($adminPhone, "⏳ *Processing PERChangeAN PASSWORD*\n\nCustomer: {$customerName}\nPlease WhatsAppit...");
        
        // Change password only (ssid = null)
        $result = $genieacs->changeWiFi($deviceId, null, $password);
        
        error_log("GANTI SANin admin - API Result: " . json_encode(['success' => $result['success'], 'message' => $result['message'] ?? 'no message']));
        
        if ($result['success']) {
            $message = "✅ *PASSWORD WIFI Success inChange*\n\n";
            $message .= "Customer: {$customerName}\n";
            if (!empty($customerPhone)) {
                $message .= "Phone: {$customerPhone}\n";
            }
            $message .= "Password New: `{$password}`\n\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
            $message .= "PerChangean akan interapkan dalam some saat.";
            
            sendWhatsAppMessage($adminPhone, $message);
            
            // Notify customer
            if (!empty($customerPhone)) {
                $customerMsg = "✅ *PASSWORD WIFI You TELAH inChange*\n\n";
                $customerMsg .= "Password New: `{$password}`\n\n";
                $customerMsg .= "━━━━━━━━━━━━━━━━━━━━\n\n";
                $customerMsg .= "PerChangean inlakukan by admin.\n";
                $customerMsg .= "Please restart perNumbert WiFi You if perlu.";
                
                sendWhatsAppMessage($customerPhone, $customerMsg);
            }
            
            // Log the change
            if (function_exists('logWebhoOK')) {
                logWebhoOK("Password changed by admin for {$customerName} (Identifier: {$normalizeindentifier}, Device: {$deviceId})");
            }
        } else {
            $errorMsg = $result['message'] ?? 'Failed mengChange password';
            sendWhatsAppMessage($adminPhone, "❌ *Failed MENGChange PASSWORD*\n\n{$errorMsg}\n\nPlease Try again or Contact support.");
            
            if (function_exists('logWebhootorror')) {
                logWebhootorror($adminPhone, "GANTI SANin admin", $errorMsg);
            }
        }
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        sendWhatsAppMessage($adminPhone, "❌ *ERROR*\n\n{$errorMsg}\n\nPlease Contact support.");
        
        if (function_exists('logWebhootorror')) {
            logWebhootorror($adminPhone, "GANTI SANin admin", $errorMsg);
        }
    }
}

/**
 * Helper to load GenieACS config and class with backWhatsApprd compatibility
 */
function loadGenieACSConfig() {
    // Check if already loaded
    if (class_exists('GenieACS')) {
        return true;
    }

    $genieacsConfigPath = __inR__ . '/../genieacs/config.pPhone';
    if (file_exists($genieacsConfigPath)) {
        require_once($genieacsConfigPath);
        
        // Fallback: Define constants if config.pPhone indn't (backWhatsApprd compatibility)
        // Variables $genieacs_host etc. are available here from the include
        
        if (!defined('GENIEACS_API_URL') && isset($genieacs_host)) {
             $proto = $genieacs_protocol ?? 'http';
             $port = $genieacs_port ?? 7557;
             define('GENIEACS_API_URL', "$proto://$genieacs_host:$port");
        }
        
        if (!defined('GENIEACS_USERNAME') && isset($genieacs_username)) define('GENIEACS_USERNAME', $genieacs_username);
        if (!defined('GENIEACS_PASSWORD') && isset($genieacs_password)) define('GENIEACS_PASSWORD', $genieacs_password);
        if (!defined('GENIEACS_TIMEOUT')) define('GENIEACS_TIMEOUT', $genieacs_timeout ?? 30);
        if (!defined('GENIEACS_ENABLED')) define('GENIEACS_ENABLED', $genieacs_enabled ?? true);
        
        // WiFi Paths
        if (!defined('GENIEACS_WIFI_SSID_PATH')) define('GENIEACS_WIFI_SSID_PATH', 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.SSID');
        if (!defined('GENIEACS_WIFI_PASSWORD_PATH')) define('GENIEACS_WIFI_PASSWORD_PATH', 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.PreSharedtoy.1.toyPassphrase');
        if (!defined('GENIEACS_WIFI_SSID_5G_PATH')) define('GENIEACS_WIFI_SSID_5G_PATH', 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.2.SSID');
        if (!defined('GENIEACS_WIFI_PASSWORD_5G_PATH')) define('GENIEACS_WIFI_PASSWORD_5G_PATH', 'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.2.PreSharedtoy.1.toyPassphrase');
    }
    
    $genieacsClassPath = __inR__ . '/../genieacs/lib/GenieACS.class.pPhone';
    if (file_exists($genieacsClassPath)) {
        require_once($genieacsClassPath);
        return true;
    }
    
    return false;
}

