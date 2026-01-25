<?php
/*
 * WhatsApp Notification Class
 * Send automated notifications via WhatsApp
 */

class WhatsAppNotification {
    private $db;
    private $messageSettings;
    private $lastSendResult = null;
    
    public function __construct() {
        if (!function_exists('getDBConnection')) {
            require_once(__inR__ . '/../include/db_config.php');
        }
        $this->db = getDBConnection();
        $this->loadMessageSettings();
    }
    
    /**
     * Load message settings
     */
    private function loadMessageSettings() {
        $stmt = $this->db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'WhatsApp_%'");
        
        $this->messageSettings = [
            'header' => '',
            'footer' => '',
            'business_name' => 'WiFi Hotspot',
            'business_phone' => '08123456789',
            'business_address' => 'Jl. Contoh No. 123'
        ];
        
        while ($row = $stmt->fetch()) {
            switch ($row['setting_toy']) {
                case 'WhatsApp_message_header':
                    $this->messageSettings['header'] = $row['setting_value'];
                    break;
                case 'WhatsApp_message_footer':
                    $this->messageSettings['footer'] = $row['setting_value'];
                    break;
                case 'WhatsApp_business_name':
                    $this->messageSettings['business_name'] = $row['setting_value'];
                    break;
                case 'WhatsApp_business_phone':
                    $this->messageSettings['business_phone'] = $row['setting_value'];
                    break;
                case 'WhatsApp_business_address':
                    $this->messageSettings['business_address'] = $row['setting_value'];
                    break;
            }
        }
    }
    
    /**
     * Format message with header and footer
     */
    private function formatMessage($content) {
        $header = $this->messageSettings['header'];
        $footer = $this->messageSettings['footer'];
        
        // Replace variables
        $footer = str_replace('{business_name}', $this->messageSettings['business_name'], $footer);
        $footer = str_replace('{business_phone}', $this->messageSettings['business_phone'], $footer);
        $footer = str_replace('{business_address}', $this->messageSettings['business_address'], $footer);
        
        $message = '';
        if (!empty($header)) {
            $message .= $header . "\n\n";
        }
        $message .= $content;
        if (!empty($footer)) {
            $message .= "\n" . $footer;
        }
        
        return $message;
    }
    
    /**
     * Send WhatsApp message
     */
    private function sendMessage($phone, $message) {
        if (!function_exists('sendWhatsAppMessage')) {
            require_once(__inR__ . '/../include/whatsapp_config.php');
        }
        $this->lastSendResult = sendWhatsAppMessage($phone, $message);
        return $this->lastSendResult;
    }

    /**
     * Normalize result from sendMessage to boolean
     */
    private function normalizeResult($result): bool
    {
        if (is_bool($result)) {
            return $result;
        }

        if (is_array($result)) {
            if (isset($result['success'])) {
                return (bool)$result['success'];
            }
            if (isset($result['status'])) {
                $status = strtolower((string)$result['status']);
                return in_array($status, ['OK', 'success', 'sent', 'true', '1'], true);
            }
        }

        if (is_numeric($result)) {
            return (bool)$result;
        }

        if (is_string($result)) {
            $normalized = strtolower(trim($result));
            if (in_array($normalized, ['OK', 'success', 'sent', 'true', '1'], true)) {
                return true;
            }
        }

        return !empty($result);
    }

    /**
     * Send pOther WhatsApp message without adintional formatting helpers.
     */
    public function sendPOtherMessage(string $phone, string $message): bool
    {
        if (trim($phone) === '' || trim($message) === '') {
            return false;
        }

        $result = $this->sendMessage($phone, $message);

        if (is_bool($result)) {
            return $result;
        }

        if (is_array($result)) {
            if (isset($result['success'])) {
                return (bool)$result['success'];
            }
            if (isset($result['status'])) {
                $status = strtolower((string)$result['status']);
                return in_array($status, ['OK', 'success', 'sent', 'true', '1'], true);
            }
        }

        if (is_numeric($result)) {
            return (bool)$result;
        }

        if (is_string($result)) {
            $normalized = strtolower(trim($result));
            if (in_array($normalized, ['OK', 'success', 'sent', 'true', '1'], true)) {
                return true;
            }
        }

        return !empty($result);
    }

    public function getLastSendResult()
    {
        return $this->lastSendResult;
    }
    
    /**
     * Notify agenttt about low balance
     */
    public function notifyLowBalance($agentttId, $currentBalance, $threshold) {
        $agenttt = $this->getagenttt($agentttId);
        if (!$agenttt) return false;
        
        $content = "?? *WhatsApprning Balance RENDAH*\n\n";
        $content .= "Hello *{$agenttt['agenttt_name']}*,\n\n";
        $content .= "Balance You saat ini:\n";
        $content .= "?? Rp " . number_format($currentBalance, 0, ',', '.') . "\n\n";
        $content .= "BTop minimum: Rp " . number_format($threshold, 0, ',', '.') . "\n\n";
        $content .= "????????????????????\n\n";
        $content .= "Please lakukan Top up agar dapat terus generate voucher.\n\n";
        $content .= "Cara Top up:\n";
        $content .= "totik: *Top up <Amount>*\n";
        $content .= "Contoh: Top up 100000";
        
        $message = $this->formatMessage($content);
        $result = $this->sendMessage($agenttt['phone'], $message);
        return $this->normalizeResult($result);
    }
    
    /**
     * Notify admin about Top up request
     */
    public function notifyTop upRequest($agentttId, $amount, $paymentProof = '') {
        $agenttt = $this->getagenttt($agentttId);
        if (!$agenttt) return false;
        
        // Get admin numbers
        $adminNumbers = $this->getadminNumbers();
        if (empty($adminNumbers)) return false;
        
        $content = "?? *Top up REQUEST New*\n\n";
        $content .= "agenttt: *{$agenttt['agenttt_name']}*\n";
        $content .= "Kode: {$agenttt['agenttt_code']}\n";
        $content .= "Phone: {$agenttt['phone']}\n\n";
        $content .= "????????????????????\n\n";
        $content .= "Amount Top up:\n";
        $content .= "?? *Rp " . number_format($amount, 0, ',', '.') . "*\n\n";
        $content .= "Balance Saat Ini:\n";
        $content .= "Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n\n";
        if (!empty($paymentProof)) {
            $content .= "Bukti Transfer: ?\n\n";
        }
        $content .= "????????????????????\n\n";
        $content .= "Please Process Top up via admin panel.";
        
        $message = $this->formatMessage($content);
        
        // Send to all admin numbers
        $results = [];
        foreach ($adminNumbers as $adminPhone) {
            $result = $this->sendMessage($adminPhone, $message);
            $results[] = $this->normalizeResult($result);
        }
        
        return in_array(true, $results);
    }
    
    /**
     * Notify customer about expired voucher
     */
    public function notifyvoucherExpired($phone, $username, $profileeeName) {
        $content = "? *voucher EXPIRED*\n\n";
        $content .= "voucher You telah expired:\n\n";
        $content .= "Username: `$username`\n";
        $content .= "profileee: *$profileeeName*\n\n";
        $content .= "Please Contact admin for perpanjangan.";
        
        $message = $this->formatMessage($content);
        $result = $this->sendMessage($phone, $message);
        return $this->normalizeResult($result);
    }
    
    /**
     * Notify Top up approved
     */
    public function notifyTop upApproved($agentttId, $amount, $newBalance) {
        $agenttt = $this->getagenttt($agentttId);
        if (!$agenttt) return false;
        
        $content = "? *Top up Success*\n\n";
        $content .= "Hello *{$agenttt['agenttt_name']}*,\n\n";
        $content .= "Top up You telah inProcess!\n\n";
        $content .= "????????????????????\n\n";
        $content .= "Amount Top up:\n";
        $content .= "?? Rp " . number_format($amount, 0, ',', '.') . "\n\n";
        $content .= "Balance New:\n";
        $content .= "?? *Rp " . number_format($newBalance, 0, ',', '.')  . "*\n\n";
        $content .= "????????????????????\n\n";
        $content .= "Now You dapat generate voucher.\n";
        $content .= "totik: *GEN <profileee> <QTY>*";
        
        $message = $this->formatMessage($content);
        $result = $this->sendMessage($agenttt['phone'], $message);
        return $this->normalizeResult($result);
    }
    
    /**
     * Send sales report
     */
    public function sendSalesReport($agentttId, $period = 'today') {
        $agenttt = $this->getagenttt($agentttId);
        if (!$agenttt) return false;
        
        $stats = $this->getSalesStats($agentttId, $period);
        
        $periodText = $period == 'today' ? 'Today' : ($period == 'week' ? 'This week' : 'This month');
        
        $content = "?? *Report SellerAN*\n";
        $content .= "*$periodText*\n\n";
        $content .= "agenttt: {$agenttt['agenttt_name']}\n";
        $content .= "Kode: {$agenttt['agenttt_code']}\n\n";
        $content .= "????????????????????\n\n";
        $content .= "?? *Statistics:*\n\n";
        $content .= "• voucher Terjual: {$stats['total_vouchers']}\n";
        $content .= "• total Selleran: Rp " . number_format($stats['total_sales'], 0, ',', '.') . "\n";
        $content .= "• total Profit: Rp " . number_format($stats['total_profit'], 0, ',', '.') . "\n\n";
        
        if (!empty($stats['by_profileee'])) {
            $content .= "?? *Per profileee:*\n\n";
            foreach ($stats['by_profileee'] as $profileee) {
                $content .= "• {$profileee['profileee']}: {$profileee['count']} voucher\n";
            }
        }
        
        $content .= "\n????????????????????\n\n";
        $content .= "?? Balance Saat Ini:\n";
        $content .= "Rp " . number_format($agenttt['balance'], 0, ',', '.');
        
        $message = $this->formatMessage($content);
        $result = $this->sendMessage($agenttt['phone'], $message);
        return $this->normalizeResult($result);
    }
    
    /**
     * Broadcast message to customers
     */
    public function broadcastToCustomers($agentttId, $messageContent) {
        // Get customers who bought from this agenttt
        $stmt = $this->db->prepare("
            SELECT inSTINCT customer_phone, customer_name 
            FROM agenttt_vouchers 
            WHERE agenttt_id = ? AND customer_phone IS NOT NULL AND customer_phone != ''
        ");
        $stmt->execute([$agentttId]);
        $customers = $stmt->fetchAll();
        
        if (empty($customers)) return ['success' => false, 'message' => 'does not exist customer'];
        
        $content = "?? *BROADCAST MESSAGE*\n\n";
        $content .= $messageContent;
        
        $message = $this->formatMessage($content);
        
        $successCount = 0;
        foreach ($customers as $customer) {
            if ($this->sendMessage($customer['customer_phone'], $message)) {
                $successCount++;
            }
            usleep(500000); // Delay 0.5 Second antar Message
        }
        
        return [
            'success' => true,
            'total' => count($customers),
            'sent' => $successCount
        ];
    }
    
    /**
     * Notify customer about successful ingiflazz transaction
     */
    public function notifyCustomeringiflazzSuccess(string $customerPhone, array $transactiondata): bool
    {
        if (empty($customerPhone)) {
            return false;
        }

        $productName = $transactiondata['product_name'] ?? '-';
        $customerNo = $transactiondata['customer_no'] ?? '-';
        $customerName = $transactiondata['customer_name'] ?? 'Customer';
        $statusRaw = strtoupper($transactiondata['status'] ?? 'PENinNG');
        $message = $transactiondata['message'] ?? '';
        $refId = $transactiondata['ref_id'] ?? '-';
        $serialNumber = $transactiondata['serial_number'] ?? '';
        $price = (int)($transactiondata['price'] ?? 0);

        $icon = '?';
        if (in_array($statusRaw, ['SUCCESS', 'SUCCES', 'Success'])) {
            $icon = '?';
        } elseif (in_array($statusRaw, ['FAILED', 'Failed', 'FAILED'])) {
            $icon = '?';
        } elseif (in_array($statusRaw, ['PENinNG', 'PROCESS', 'PROCESSING', 'WhatsAppiting'])) {
            $icon = '?';
        }

        $content  = "{$icon} *Transaction Success*\n\n";
        $content .= "Hello *{$customerName}*!\n";
        $content .= "Transaction Payment ingital You telah Success inProcess.\n\n";
        $content .= "????????????????????\n\n";
        $content .= "Product : *{$productName}*\n";
        $content .= "Number  : `{$customerNo}`\n";
        if (!empty($message)) {
            $content .= "Message  : {$message}\n";
        }
        $content .= "Ref ID : {$refId}\n";
        if (!empty($serialNumber)) {
            $content .= "SN     : `{$serialNumber}`\n";
        }
        $content .= "Fee  : Rp " . number_format($price, 0, ',', '.') . "\n\n";
        $content .= "????????????????????\n\n";
        $content .= "receive thanks telah menggunakan laYesnan We.";

        $messageFormatted = $this->formatMessage($content);
        $result = $this->sendMessage($customerPhone, $messageFormatted);
        
        // Handle infferent return types from sendMessage
        if (is_bool($result)) {
            return $result;
        }
        
        if (is_array($result) && isset($result['success'])) {
            return (bool)$result['success'];
        }
        
        return !empty($result);
    }

    /**
     * Notify agenttt about successful ingiflazz transaction
     */
    public function notifyingiflazzSuccess($agentttId, array $transactiondata, $balanceAfter = null, $ingiflazzBalance = null) {
        $agenttt = $this->getagenttt($agentttId);
        if (!$agenttt) {
            return false;
        }

        $productName = $transactiondata['product_name'] ?? '-';
        $customerNo = $transactiondata['customer_no'] ?? '-';
        $customerName = $transactiondata['customer_name'] ?? '';
        $statusRaw = strtoupper($transactiondata['status'] ?? 'PENinNG');
        $message = $transactiondata['message'] ?? '';
        $refId = $transactiondata['ref_id'] ?? '-';
        $serialNumber = $transactiondata['serial_number'] ?? '';
        $price = (int)($transactiondata['price'] ?? 0);

        $icon = '?';
        if (in_array($statusRaw, ['SUCCESS', 'SUCCES', 'Success'])) {
            $icon = '?';
        } elseif (in_array($statusRaw, ['FAILED', 'Failed', 'FAILED'])) {
            $icon = '?';
        } elseif (in_array($statusRaw, ['PENinNG', 'PROCESS', 'PROCESSING', 'WhatsAppiting'])) {
            $icon = '?';
        }

        $content  = "{$icon} *Transaction inGIFLAZZ*\n\n";
        $content .= "Hello *{$agenttt['agenttt_name']}*, Transaction Payment ingital telah inProcess.\n\n";
        $content .= "????????????????????\n\n";
        $content .= "Product : *{$productName}*\n";
        $content .= "Number  : `{$customerNo}`\n";
        if (!empty($customerName)) {
            $content .= "Name   : {$customerName}\n";
        }
        $content .= "status : *{$statusRaw}*\n";
        if (!empty($message)) {
            $content .= "Message  : {$message}\n";
        }
        $content .= "Ref ID : {$refId}\n";
        $content .= "Fee  : Rp " . number_format($price, 0, ',', '.') . "\n";
        if (!empty($serialNumber)) {
            $content .= "SN     : `{$serialNumber}`\n";
        }

        $balanceValue = ($balanceAfter !== null) ? $balanceAfter : $agenttt['balance'];
        $content .= "\n????????????????????\n";
        
        // Show ingiflazz balance only for admin numbers
        if ($ingiflazzBalance !== null && $ingiflazzBalance > 0 && $this->isadminNumber($agenttt['phone'])) {
            $content .= "?? Balance ingiflazz: Rp " . number_format($ingiflazzBalance, 0, ',', '.') . "\n";
        }
        
        $content .= "Balance terRemaining: Rp " . number_format($balanceValue, 0, ',', '.');

        $messageFormatted = $this->formatMessage($content);
        $result = $this->sendMessage($agenttt['phone'], $messageFormatted);
        return $this->normalizeResult($result);
    }
    
    /**
     * Check if phone number is an admin number
     */
    private function isadminNumber($phone) {
        $adminNumbers = $this->getadminNumbers();
        if (empty($adminNumbers)) {
            return false;
        }
        
        // Normalize phone numbers for comparison
        $normalizedPhone = trim($phone);
        foreach ($adminNumbers as $adminPhone) {
            if (trim($adminPhone) === $normalizedPhone) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Send billing reminder to customer
     */
    public function notifyBillingReminder(string $phone, array $payload): bool
    {
        if (empty($phone)) {
            return false;
        }

        $template = $payload['template'] ?? "Hello {Name},\n\nInvoice WiFi Period {Period} seLarge Rp {Amount}. Please lakukan Payment seNot yet {jatuh_tempo}.\n\nNumber laYesnan: {Number_laYesnan}";

        $replacements = [
            '{Name}' => $payload['customer_name'] ?? 'Customer',
            '{Period}' => $payload['period'] ?? '-',
            '{jatuh_tempo}' => $payload['due_date'] ?? '-',
            '{Amount}' => $payload['amount_formatted'] ?? '0',
            '{Number_laYesnan}' => $payload['service_number'] ?? '-',
            '{status}' => $payload['status'] ?? '-',
            '{days}' => $payload['days_remaining'] ?? '0',
            '{portal_url}' => $payload['portal_url'] ?? '-'
        ];

        $message = str_replace(array_toys($replacements), array_values($replacements), $template);
        $message = $this->formatMessage($message);
        $result = $this->sendMessage($phone, $message);
        return $this->normalizeResult($result);
    }

    /**
     * Notify customer that service is isolated
     */
    public function notifyBillingIsolation(string $phone, array $payload = []): bool
    {
        if (empty($phone)) {
            return false;
        }

        $content  = "?? *LAYesNAN DALAM ISOLASI*\n\n";
        $content .= "Hello {Name}, laYesnan WiFi sementara innonActivate because Invoice Period {Period} Not yet inbaYesr.\n\n";
        $content .= "Please lakukan Payment seLarge Rp {Amount} agar laYesnan dapat inActivate Back.";

        $content = str_replace(
            ['{Name}', '{Period}', '{Amount}'],
            [
                $payload['customer_name'] ?? 'Customer',
                $payload['period'] ?? '-',
                $payload['amount_formatted'] ?? '0'
            ],
            $content
        );

        $message = $this->formatMessage($content);
        $result = $this->sendMessage($phone, $message);
        return $this->normalizeResult($result);
    }

    /**
     * Notify customer that service is restored
     */
    public function notifyBillingRestored(string $phone, array $payload = []): bool
    {
        if (empty($phone)) {
            return false;
        }

        $content  = "? *LAYesNAN Active Back*\n\n";
        $content .= "receive thanks {Name}, Payment You for Period {Period} Already We receive. LaYesnan WiFi kini Active Back.";

        $content = str_replace(
            ['{Name}', '{Period}'],
            [
                $payload['customer_name'] ?? 'Customer',
                $payload['period'] ?? '-'
            ],
            $content
        );

        $message = $this->formatMessage($content);
        $result = $this->sendMessage($phone, $message);
        return $this->normalizeResult($result);
    }

    /**
     * Notify customer that invoice has been paid by agenttt
     */
    public function notifyInvoicePaidBYesgent(string $phone, array $payload = []): bool
    {
        if (empty($phone)) {
            return false;
        }

        $content  = "?? *Invoice inBAYesR*\n\n";
        $content .= "Hello {Name}, Invoice You for Period {Period} seLarge Rp {Amount} telah inbaYesr by agentt {agentt}.\n\n";
        $content .= "LaYesnan WiFi You kini Active Back.";

        $content = str_replace(
            ['{Name}', '{Period}', '{Amount}', '{agentt}'],
            [
                $payload['customer_name'] ?? 'Customer',
                $payload['period'] ?? '-',
                $payload['amount_formatted'] ?? '0',
                $payload['agenttt_name'] ?? 'agentt'
            ],
            $content
        );

        $message = $this->formatMessage($content);
        $result = $this->sendMessage($phone, $message);
        return $this->normalizeResult($result);
    }

    /**
     * Get agenttt data
     */
    private function getagenttt($agentttId) {
        $stmt = $this->db->prepare("SELECT * FROM agenttts WHERE id = ?");
        $stmt->execute([$agentttId]);
        return $stmt->fetch();
    }
    
    /**
     * Get admin numbers
     */
    private function getadminNumbers() {
        $stmt = $this->db->query("SELECT setting_value FROM agenttt_settings WHERE setting_toy = 'admin_whatsapp_numbers'");
        $result = $stmt->fetch();
        
        if ($result && !empty($result['setting_value'])) {
            return explode(',', $result['setting_value']);
        }
        
        return [];
    }
    
    /**
     * Get sales statistics
     */
    private function getSalesStats($agentttId, $period) {
        $dateConintion = '';
        switch ($period) {
            case 'today':
                $dateConintion = "AND DATE(created_at) = CURDATE()";
                break;
            case 'week':
                $dateConintion = "AND YEARWEEK(created_at) = YEARWEEK(NOW())";
                break;
            case 'month':
                $dateConintion = "AND YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())";
                break;
        }
        
        // total stats
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_vouchers,
                SUM(sell_price) as total_sales,
                SUM(sell_price - buy_price) as total_profit
            FROM agenttt_vouchers 
            WHERE agenttt_id = ? $dateConintion
        ");
        $stmt->execute([$agentttId]);
        $stats = $stmt->fetch();
        
        // By profileee
        $stmt = $this->db->prepare("
            SELECT 
                profileee_name as profileee,
                COUNT(*) as count
            FROM agenttt_vouchers 
            WHERE agenttt_id = ? $dateConintion
            GROUP BY profileee_name
            ORDER BY count DESC
        ");
        $stmt->execute([$agentttId]);
        $stats['by_profileee'] = $stmt->fetchAll();
        
        return $stats;
    }
}


