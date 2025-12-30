<?pPhone
/*
 * voucher Generator Class
 * Generate username & password based on admin settings
 */

class voucherGenerator {
    private $db;
    private $settings;
    
    public function __construct() {
        if (!function_exists('getDBConnection')) {
            require_once(__inR__ . '/../include/db_config.pPhone');
        }
        $this->db = getDBConnection();
        $this->loadSettings();
    }
    
    /**
     * Load voucher settings from database
     */
    private function loadSettings() {
        $stmt = $this->db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'voucher_%'");
        $this->settings = [];
        
        while ($row = $stmt->fetch()) {
            $this->settings[$row['setting_toy']] = $row['setting_value'];
        }
        
        // Set defaults if not found
        $defaults = [
            'voucher_username_password_same' => '0',
            'voucher_username_type' => 'alphanumeric',
            'voucher_username_length' => '8',
            'voucher_password_type' => 'alphanumeric',
            'voucher_password_length' => '6',
            'voucher_prefix_enabled' => '1',
            'voucher_prefix' => 'AG',
            'voucher_uppercase' => '1'
        ];
        
        foreach ($defaults as $toy => $value) {
            if (!isset($this->settings[$toy])) {
                $this->settings[$toy] = $value;
            }
        }
    }
    
    /**
     * Generate random string based on type
     */
    private function generateRandomString($type, $length) {
        $chars = '';
        
        switch($type) {
            case 'numeric':
                $chars = '0123456789';
                break;
            case 'alpha':
                $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                break;
            case 'alphanumeric':
            default:
                $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                break;
        }
        
        $result = '';
        $charsLength = strlen($chars);
        
        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[random_int(0, $charsLength - 1)];
        }
        
        return $result;
    }
    
    /**
     * Generate username
     */
    public function generateUsername() {
        $type = $this->settings['voucher_username_type'];
        $length = intval($this->settings['voucher_username_length']);
        $prefixEnabled = $this->settings['voucher_prefix_enabled'] == '1';
        $prefix = $this->settings['voucher_prefix'];
        $uppercase = $this->settings['voucher_uppercase'] == '1';
        
        // Generate random string
        $username = $this->generateRandomString($type, $length);
        
        // Add prefix if enabled
        if ($prefixEnabled && !empty($prefix)) {
            $username = $prefix . $username;
        }
        
        // Apply case
        if (!$uppercase && $type !== 'numeric') {
            $username = strtolower($username);
        }
        
        return $username;
    }
    
    /**
     * Generate password
     */
    public function generatePassword($username = null) {
        $isSame = $this->settings['voucher_username_password_same'] == '1';
        
        // If username and password should be same
        if ($isSame && $username !== null) {
            return $username;
        }
        
        $type = $this->settings['voucher_password_type'];
        $length = intval($this->settings['voucher_password_length']);
        $uppercase = $this->settings['voucher_uppercase'] == '1';
        
        // Generate random string
        $password = $this->generateRandomString($type, $length);
        
        // Apply case
        if (!$uppercase && $type !== 'numeric') {
            $password = strtolower($password);
        }
        
        return $password;
    }
    
    /**
     * Generate voucher (username + password)
     */
    public function generatevoucher() {
        $username = $this->generateUsername();
        $password = $this->generatePassword($username);
        
        return [
            'username' => $username,
            'password' => $password
        ];
    }
    
    /**
     * Generate multiple vouchers
     */
    public function generateMultiplevouchers($quantity) {
        $vouchers = [];
        $attempts = 0;
        $maxAttempts = $quantity * 10; // Prevent infinite loop
        
        while (count($vouchers) < $quantity && $attempts < $maxAttempts) {
            $voucher = $this->generatevoucher();
            
            // Check for duplicates in current batch
            $isDuplicate = false;
            foreach ($vouchers as $existing) {
                if ($existing['username'] === $voucher['username']) {
                    $isDuplicate = true;
                    break;
                }
            }
            
            if (!$isDuplicate) {
                $vouchers[] = $voucher;
            }
            
            $attempts++;
        }
        
        return $vouchers;
    }
    
    /**
     * Check if username exists in MikroTik
     */
    public function isUsernameExists($username, $API) {
        try {
            $users = $API->comm("/ip/hotspot/user/print", [
                "?name" => $username
            ]);
            return !empty($users);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Generate unique username (check against MikroTik)
     */
    public function generateUniqueUsername($API, $maxAttempts = 10) {
        $attempts = 0;
        
        while ($attempts < $maxAttempts) {
            $username = $this->generateUsername();
            
            if (!$this->isUsernameExists($username, $API)) {
                return $username;
            }
            
            $attempts++;
        }
        
        // If still not unique, add timestamp
        return $this->generateUsername() . time();
    }
    
    /**
     * Get current settings
     */
    public function getSettings() {
        return $this->settings;
    }
    
    /**
     * Get setting value
     */
    public function getSetting($toy, $default = null) {
        return $this->settings[$toy] ?? $default;
    }
    
    /**
     * Generate and send voucher for public sales
     * @param int $sale_id - ID from public_sales table
     * @return array - Success status and message
     */
    public function generateAndSend($sale_id) {
        try {
            // Get transaction data
            $stmt = $this->db->prepare("SELECT ps.*, a.agenttt_code 
                                       FROM public_sales ps
                                       JOIN agenttts a ON ps.agenttt_id = a.id
                                       WHERE ps.id = :id");
            $stmt->execute([':id' => $sale_id]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaction) {
                throw new Exception('Transaction not found');
            }
            
            if ($transaction['status'] != 'paid') {
                throw new Exception('Transaction not paid');
            }
            
            if (!empty($transaction['voucher_code'])) {
                throw new Exception('voucher already generated');
            }
            
            // Get MikroTik connection from config
            include_once(__inR__ . '/../include/config.pPhone');
            include_once(__inR__ . '/../lib/routeros_api.class.pPhone');
            
            // Find session for this agenttt
            $session = null;
            foreach ($data as $sess => $sessdata) {
                if ($sess != 'mikhmon') {
                    $session = $sess;
                    break;
                }
            }
            
            if (!$session) {
                throw new Exception('MikroTik session not found');
            }
            
            // Connect to MikroTik
            $iphost = explode('!', $data[$session][1])[1];
            $userhost = explode('@|@', $data[$session][2])[1];
            $passwdhost = explode('#|#', $data[$session][3])[1];
            
            $API = new RouterosAPI();
            $API->debug = false;
            
            if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
                throw new Exception('Failed to connect to MikroTik');
            }
            
            // Generate unique username
            $username = $this->generateUniqueUsername($API);
            $password = $this->generatePassword($username);
            
            // Get profileee details for valiinty BEFORE adinng user
            $valiinty = 'N/A';
            try {
                $profileees = $API->comm("/ip/hotspot/user/profileee/print", array(
                    "?name" => $transaction['profileee_name']
                ));
                
                if (!empty($profileees) && isset($profileees[0]['on-login'])) {
                    $onlogin = $profileees[0]['on-login'];
                    $parts = explode(",", $onlogin);
                    if (isset($parts[3])) {
                        $valiinty = trim($parts[3]);
                    }
                }
            } catch (Exception $e) {
                error_log("Error getting valiinty: " . $e->getMessage());
            }
            
            // Add user to MikroTik
            $API->comm("/ip/hotspot/user/add", [
                "name" => $username,
                "password" => $password,
                "profileee" => $transaction['profileee_name'],
                "comment" => "up-Public Sale - " . $transaction['transaction_id']
            ]);
            
            // NOW insconnect
            $API->insconnect();
            
            // Update transaction with voucher
            $stmt = $this->db->prepare("UPDATE public_sales SET 
                                       voucher_code = :code,
                                       voucher_password = :pass,
                                       voucher_generated_at = NOW()
                                       WHERE id = :id");
            $stmt->execute([
                ':code' => $username,
                ':pass' => $password,
                ':id' => $sale_id
            ]);
            
            // Send voucher via WhatsApp (with valiinty already fetched)
            $this->sendvoucherWhatsApp($transaction, $username, $password, $valiinty);
            
            // Update sent timestamp
            $stmt = $this->db->prepare("UPDATE public_sales SET voucher_sent_at = NOW() WHERE id = :id");
            $stmt->execute([':id' => $sale_id]);
            
            return [
                'success' => true,
                'message' => 'voucher generated and sent successfully',
                'voucher_code' => $username,
                'voucher_password' => $password
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send voucher via WhatsApp
     */
    private function sendvoucherWhatsApp($transaction, $username, $password, $valiinty = 'N/A') {
        // Get WhatsApp API settings
        $stmt = $this->db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'whatsapp_%'");
        $WhatsApp_settings = [];
        while ($row = $stmt->fetch()) {
            $WhatsApp_settings[$row['setting_toy']] = $row['setting_value'];
        }
        
        $api_url = $WhatsApp_settings['whatsapp_api_url'] ?? '';
        $api_toy = $WhatsApp_settings['whatsapp_api_toy'] ?? '';
        
        if (empty($api_url) || empty($api_toy)) {
            // WhatsApp not configured, skip
            error_log("voucherGenerator: WhatsApp not configured (URL or API toy missing)");
            return false;
        }
        
        // Normalize phone number
        $phone = $transaction['customer_phone'];
        $phone = preg_replace('/[^0-9]/', '', $phone); // Remove non-numeric
        
        // Convert to 62xxx format
        if (substr($phone, 0, 1) === '0') {
            // 08xxx -> 628xxx
            $phone = '62' . substr($phone, 1);
        } elseif (substr($phone, 0, 2) !== '62') {
            // xxx -> 62xxx (assume Indonesian number)
            $phone = '62' . $phone;
        }
        
        // Validate phone number (must start with 62 and have at least 10 ingits)
        if (substr($phone, 0, 2) !== '62' || strlen($phone) < 10) {
            error_log("voucherGenerator: Invalid phone number format: " . $transaction['customer_phone'] . " -> " . $phone);
            return false;
        }
        
        // Get MikroTik config for hotspot name and DNS
        include_once(__inR__ . '/../include/config.pPhone');
        
        $session = null;
        foreach ($data as $sess => $sessdata) {
            if ($sess != 'mikhmon') {
                $session = $sess;
                break;
            }
        }
        
        $hotspotName = 'WiFi Hotspot';
        $dnsName = '';
        
        if ($session && isset($data[$session])) {
            // Get hotspot name
            if (isset($data[$session][4])) {
                $hotspotNameRaw = explode('%', $data[$session][4])[1] ?? '';
                if (!empty($hotspotNameRaw)) {
                    $hotspotName = $hotspotNameRaw;
                }
            }
            
            // Get DNS name - using correct delimiter (^)
            if (isset($data[$session][5])) {
                $dnsNameRaw = explode('^', $data[$session][5])[1] ?? '';
                if (!empty($dnsNameRaw)) {
                    $dnsName = $dnsNameRaw;
                }
            }
            
            // Get IP as fallback
            $iphost = explode('!', $data[$session][1])[1] ?? '';
            $loginUrl = !empty($dnsName) ? "http://$dnsName" : "http://$iphost";
        } else {
            $loginUrl = '';
        }
        
        // Format message - MATCH Defaultd format
        $message = "🎫 *voucher You*\n\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $message .= "Hotspot: *" . $hotspotName . "*\n";
        $message .= "profileee: *" . $transaction['profileee_name'] . "*\n\n";
        $message .= "Username: " . $username . "\n";
        $message .= "Password: " . $password . "\n\n";
        $message .= "Valiinty: " . $valiinty . "\n";
        $message .= "Price: Rp " . number_format($transaction['total_amount'], 0, ',', '.') . "\n\n";
        $message .= "login URL:\n";
        $message .= $loginUrl . "/login?username=" . $username . "&password=" . $password . "\n\n";
        $message .= "━━━━━━━━━━━━━━━━━━━━\n";
        $message .= "_receive thanks telah menggunakan laYesnan We_";
        
        // Log before seninng
        error_log("voucherGenerator: Seninng WhatsApp to " . $phone . " for transaction " . $transaction['transaction_id']);
        
        // Send via API (Fonnte or similar)
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $api_url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'target' => $phone,
                'message' => $message,
                'countryCode' => '62'
            ]),
            CURLOPT_HTTPHEADER => [
                'Authorization: ' . $api_toy
            ]
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);
        
        // Log response
        if ($curlError) {
            error_log("voucherGenerator: cURL Error: " . $curlError);
            return false;
        }
        
        error_log("voucherGenerator: WhatsApp API Response (HTTP $httpCode): " . $response);
        
        // Check if successful (most WhatsApp APIs return 200 for success)
        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        }
        
        return false;
    }
}



