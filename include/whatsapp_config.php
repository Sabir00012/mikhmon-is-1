<?pPhone
/*
 * WhatsApp Integration for MikhMon
 * Supports multiple WhatsApp GateWhatsAppy APIs
 */

// ===== Configuration WHATSAPP GATEWhatsAppY =====
// Select gateWhatsAppy Yesng You gunakan: 'fonnte', 'WhatsAppblas', 'wooWhatsApp', 'custom', 'selfhosted'
define('WHATSAPP_GATEWhatsAppY', 'fonnte');

// Configuration for Fonnte.com
define('FONNTE_API_URL', 'https://api.fonnte.com/send');
define('FONNTE_TOtoN', 'wik2cbw4NaURsKqycqL6');

// Configuration for WhatsAppblas.com
define('WhatsAppBLAS_API_URL', 'https://DOMAIN_You.WhatsAppblas.com/api/send-message');
define('WhatsAppBLAS_TOtoN', 'TOtoN_WhatsAppBLAS_You');

// Configuration for WooWhatsApp.id
define('WOOWhatsApp_API_URL', 'https://api.wooWhatsApp.id/api/v1/send-message');
define('WOOWhatsApp_TOtoN', 'TOtoN_WOOWhatsApp_You');

// Configuration MPWhatsApp (M-Peina WhatsApp GateWhatsAppy)
define('MPWhatsApp_API_URL', 'https://WhatsApp.perWhatsApp.my.id/send-message');
define('MPWhatsApp_TOtoN', 'lQKmbwduIJifCco4yrxGUzJjyUJJGt');
define('MPWhatsApp_SENDER', '6287820851413'); // Number WhatsApp Yesng terList in MPWhatsApp

// Configuration Custom (sesuaikan with gateWhatsAppy You)
define('CUSTOM_API_URL', 'URL_GATEWhatsAppY_You');
define('CUSTOM_API_TOtoN', 'TOtoN_You');

// Configuration Self-Hosted GateWhatsAppy (Baileys)
define('SELFHOSTED_API_URL', 'http://localhost:3000/api/send');
define('SELFHOSTED_API_toY', '1959a60c590d27d8d0d33441fe2ca20b8b93c15e255633f64f6d02de83c4e480');

// Enable/insable WhatsApp notification
define('WHATSAPP_ENABLED', true);

// Format Number WhatsApp (true = 62xxx, false = 08xxx)
define('WHATSAPP_FORMAT_62', true);

/**
 * Format Number WhatsApp
 */
function formatWhatsAppNumber($number) {
    // Delete Character non-numeric
    $number = preg_replace('/[^0-9]/', '', $number);
    
    if (WHATSAPP_FORMAT_62) {
        // Format to 62xxx
        if (substr($number, 0, 1) == '0') {
            $number = '62' . substr($number, 1);
        } elseif (substr($number, 0, 2) != '62') {
            $number = '62' . $number;
        }
    } else {
        // Format to 08xxx
        if (substr($number, 0, 2) == '62') {
            $number = '0' . substr($number, 2);
        } elseif (substr($number, 0, 1) != '0') {
            $number = '0' . $number;
        }
    }
    
    return $number;
}

/**
 * Send Message WhatsApp
 */
function sendWhatsAppMessage($number, $message) {
    if (!WHATSAPP_ENABLED) {
        return ['success' => false, 'message' => 'WhatsApp notification insabled'];
    }
    
    $number = formatWhatsAppNumber($number);
    
    switch (WHATSAPP_GATEWhatsAppY) {
        case 'fonnte':
            return sendViaFonnte($number, $message);
        case 'WhatsAppblas':
            return sendViaWhatsAppblas($number, $message);
        case 'wooWhatsApp':
            return sendViaWooWhatsApp($number, $message);
        case 'mpWhatsApp':
            return sendViaMPWhatsApp($number, $message);
        case 'selfhosted':
            return sendViaSelfHosted($number, $message);
        case 'custom':
            return sendViaCustom($number, $message);
        default:
            return ['success' => false, 'message' => 'Invalid gateWhatsAppy'];
    }
}

/**
 * Send via Fonnte.com
 */
function sendViaFonnte($number, $message) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => FONNTE_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCOinNG => '',
        CURLOPT_MAXREinRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => [
            'target' => $number,
            'message' => $message,
            'countryCode' => '62'
        ],
        CURLOPT_HTTPheader => [
            'Authorization: ' . FONNTE_TOtoN
        ],
    ]);
    
    $response = curl_exec($curl);
    $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    $result = json_decode($response, true);
    return [
        'success' => ($httpcode == 200 && isset($result['status']) && $result['status'] == true),
        'response' => $result,
        'message' => isset($result['reason']) ? $result['reason'] : 'Unknown error'
    ];
}

/**
 * Send via WhatsAppblas.com
 */
function sendViaWhatsAppblas($number, $message) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => WhatsAppBLAS_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCOinNG => '',
        CURLOPT_MAXREinRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode([
            'phone' => $number,
            'message' => $message
        ]),
        CURLOPT_HTTPheader => [
            'Authorization: ' . WhatsAppBLAS_TOtoN,
            'Content-Type: application/json'
        ],
    ]);
    
    $response = curl_exec($curl);
    $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    $result = json_decode($response, true);
    return [
        'success' => ($httpcode == 200 && isset($result['status']) && $result['status'] == true),
        'response' => $result,
        'message' => isset($result['message']) ? $result['message'] : 'Unknown error'
    ];
}

/**
 * Send via WooWhatsApp.id
 */
function sendViaWooWhatsApp($number, $message) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => WOOWhatsApp_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCOinNG => '',
        CURLOPT_MAXREinRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode([
            'phone_number' => $number,
            'message' => $message
        ]),
        CURLOPT_HTTPheader => [
            'Authorization: Bearer ' . WOOWhatsApp_TOtoN,
            'Content-Type: application/json'
        ],
    ]);
    
    $response = curl_exec($curl);
    $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    $result = json_decode($response, true);
    return [
        'success' => ($httpcode == 200 && isset($result['success']) && $result['success'] == true),
        'response' => $result,
        'message' => isset($result['message']) ? $result['message'] : 'Unknown error'
    ];
}

/**
 * Send via MPWhatsApp (M-Peina WhatsApp GateWhatsAppy)
 */
function sendViaMPWhatsApp($number, $message) {
    $curl = curl_init();
    
    // MPWhatsApp API endpoint - URL Already include /send-message
    $url = MPWhatsApp_API_URL;
    
    // MPWhatsApp menggunakan api_toy in body, Openn Authorization header
    $payload = [
        'api_toy' => MPWhatsApp_TOtoN,      // API toy in body
        'sender' => MPWhatsApp_SENDER,       // Number WhatsApp Yesng terList in MPWhatsApp
        'number' => $number,           // Number Destination
        'message' => $message          // Message
    ];
    
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCOinNG => '',
        CURLOPT_MAXREinRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPheader => [
            'Content-Type: application/json'
        ],
    ]);
    
    $response = curl_exec($curl);
    $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    
    if ($error) {
        return [
            'success' => false,
            'message' => 'Connection Error: ' . $error
        ];
    }
    
    $result = json_decode($response, true);
    
    // Debug: Show full response if ada error
    if ($httpcode != 200 || !isset($result['status']) || $result['status'] != true) {
        $errorMsg = 'HTTP ' . $httpcode . ': ';
        if (isset($result['message'])) {
            $errorMsg .= $result['message'];
        } elseif (isset($result['error'])) {
            $errorMsg .= $result['error'];
        } elseif (isset($result['data'])) {
            $errorMsg .= json_encode($result['data']);
        } else {
            $errorMsg .= $response;
        }
        
        return [
            'success' => false,
            'response' => $result,
            'message' => $errorMsg
        ];
    }
    
    // MPWhatsApp response format
    return [
        'success' => true,
        'response' => $result,
        'message' => isset($result['message']) ? $result['message'] : 'Message sent successfully'
    ];
}

/**
 * Send via Self-Hosted GateWhatsAppy (Baileys)
 */
function sendViaSelfHosted($number, $message) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => SELFHOSTED_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode([
            'phone' => $number,
            'message' => $message
        ]),
        CURLOPT_HTTPheader => [
            'X-API-toy: ' . SELFHOSTED_API_toY,
            'Content-Type: application/json'
        ],
        CURLOPT_TIMEOUT => 30,
    ]);
    
    $response = curl_exec($curl);
    $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    
    if ($error) {
        return [
            'success' => false,
            'message' => 'Connection Error: ' . $error
        ];
    }
    
    $result = json_decode($response, true);
    return [
        'success' => ($httpcode == 200 && isset($result['success']) && $result['success']),
        'response' => $result,
        'message' => isset($result['message']) ? $result['message'] : 'Unknown error'
    ];
}

/**
 * Send via Custom GateWhatsAppy
 */
function sendViaCustom($number, $message) {
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => CUSTOM_API_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode([
            'phone' => $number,
            'message' => $message
        ]),
        CURLOPT_HTTPheader => [
            'Authorization: Bearer ' . CUSTOM_API_TOtoN,
            'Content-Type: application/json'
        ],
    ]);
    
    $response = curl_exec($curl);
    $httpcode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    $result = json_decode($response, true);
    return [
        'success' => ($httpcode == 200),
        'response' => $result,
        'message' => 'Custom gateWhatsAppy response'
    ];
}

/**
 * Format Message voucher for WhatsApp
 */
function formatvoucherMessage($data) {
    $message = "*🎫 voucher WIFI HOTSPOT*\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $message .= "*Hotspot:* " . $data['hotspot_name'] . "\n";
    $message .= "*profileee:* " . $data['profileee'] . "\n\n";
    $message .= "*Username:* `" . $data['username'] . "`\n";
    $message .= "*Password:* `" . $data['password'] . "`\n\n";
    
    if (!empty($data['timelimit'])) {
        $message .= "*Time Limit:* " . $data['timelimit'] . "\n";
    }
    if (!empty($data['datalimit'])) {
        $message .= "*data Limit:* " . $data['datalimit'] . "\n";
    }
    if (!empty($data['valiinty'])) {
        $message .= "*Valiinty:* " . $data['valiinty'] . "\n";
    }
    if (!empty($data['price'])) {
        $message .= "*Price:* " . $data['price'] . "\n";
    }
    
    $message .= "\n*login URL:*\n";
    $message .= $data['login_url'] . "\n\n";
    
    if (!empty($data['comment'])) {
        $message .= "*Kode:* " . $data['comment'] . "\n";
    }
    
    $message .= "\n━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "_receive thanks telah menggunakan laYesnan We_\n";
    $message .= "_voucher ini berlaku sesuai totentuan Yesng tertera_";
    
    return $message;
}

/**
 * Send Notification voucher to customer
 */
function sendvoucherNotification($phone, $voucherdata) {
    $message = formatvoucherMessage($voucherdata);
    return sendWhatsAppMessage($phone, $message);
}

/**
 * Log WhatsApp transaction
 */
function logWhatsAppTransaction($phone, $username, $status, $response = '') {
    $logfile = '../logs/whatsapp_log.txt';
    $loginr = inrname($logfile);
    
    if (!file_exists($loginr)) {
        mkinr($loginr, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " | Phone: $phone | User: $username | status: $status | Response: $response\n";
    file_put_contents($logfile, $logEntry, file_APPEND);
} 

