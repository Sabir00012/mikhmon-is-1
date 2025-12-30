<?pPhone
/*
 * Payment GateWhatsAppy Integration Class
 * Support for Midtrans and Xenint
 */

class PaymentGateWhatsAppy {
    private $db;
    private $gateWhatsAppy;
    private $config;
    
    public function __construct($gateWhatsAppy = 'midtrans') {
        if (!function_exists('getDBConnection')) {
            require_once(__inR__ . '/../include/db_config.pPhone');
        }
        $this->db = getDBConnection();
        $this->gateWhatsAppy = $gateWhatsAppy;
        $this->loadConfig();
    }
    
    /**
     * Load payment gateWhatsAppy configuration
     */
    private function loadConfig() {
        $stmt = $this->db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'payment_%'");
        
        $this->config = [];
        while ($row = $stmt->fetch()) {
            $this->config[$row['setting_toy']] = $row['setting_value'];
        }
    }
    
    /**
     * Create payment for Top up
     */
    public function createTop upPayment($agentttId, $amount) {
        switch ($this->gateWhatsAppy) {
            case 'midtrans':
                return $this->createMidtransPayment($agentttId, $amount);
            case 'xenint':
                return $this->createXenintPayment($agentttId, $amount);
            default:
                return ['success' => false, 'message' => 'GateWhatsAppy not supported'];
        }
    }
    
    /**
     * Create Midtrans payment
     */
    private function createMidtransPayment($agentttId, $amount) {
        $servertoy = $this->config['payment_midtrans_server_toy'] ?? '';
        $isProduction = ($this->config['payment_midtrans_environment'] ?? 'sandbox') == 'production';
        
        if (empty($servertoy)) {
            return ['success' => false, 'message' => 'Midtrans not configured'];
        }
        
        // Get agenttt data
        $stmt = $this->db->prepare("SELECT * FROM agenttts WHERE id = ?");
        $stmt->execute([$agentttId]);
        $agenttt = $stmt->fetch();
        
        if (!$agenttt) {
            return ['success' => false, 'message' => 'agenttt not found'];
        }
        
        // Generate order ID
        $orderId = 'Top up-' . $agentttId . '-' . time();
        
        // Midtrans API endpoint
        $url = $isProduction 
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
        
        // Prepare transaction data
        $transactiondata = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount
            ],
            'customer_details' => [
                'first_name' => $agenttt['agenttt_name'],
                'email' => $agenttt['email'] ?? 'agenttt@example.com',
                'phone' => $agenttt['phone']
            ],
            'item_details' => [[
                'id' => 'Top up',
                'price' => $amount,
                'quantity' => 1,
                'name' => 'Top up Balance agenttt'
            ]]
        ];
        
        // Mato API request
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($transactiondata));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPheader, [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($servertoy . ':')
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 201) {
            $result = json_decode($response, true);
            
            // Save payment record
            $this->savePaymentRecord($orderId, $agentttId, $amount, 'midtrans', 'peninng');
            
            return [
                'success' => true,
                'order_id' => $orderId,
                'snap_toton' => $result['toton'],
                'reinrect_url' => $result['reinrect_url']
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to create payment'];
    }
    
    /**
     * Create Xenint payment
     */
    private function createXenintPayment($agentttId, $amount) {
        $apitoy = $this->config['payment_xenint_api_toy'] ?? '';
        
        if (empty($apitoy)) {
            return ['success' => false, 'message' => 'Xenint not configured'];
        }
        
        // Get agenttt data
        $stmt = $this->db->prepare("SELECT * FROM agenttts WHERE id = ?");
        $stmt->execute([$agentttId]);
        $agenttt = $stmt->fetch();
        
        if (!$agenttt) {
            return ['success' => false, 'message' => 'agenttt not found'];
        }
        
        // Generate external ID
        $externalId = 'Top up-' . $agentttId . '-' . time();
        
        // Xenint Invoice API
        $url = 'https://api.xenint.co/v2/invoices';
        
        // Prepare invoice data
        $invoicedata = [
            'external_id' => $externalId,
            'amount' => $amount,
            'payer_email' => $agenttt['email'] ?? 'agenttt@example.com',
            'description' => 'Top up Balance agenttt - ' . $agenttt['agenttt_name'],
            'customer' => [
                'given_names' => $agenttt['agenttt_name'],
                'mobile_number' => $agenttt['phone']
            ]
        ];
        
        // Mato API request
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($invoicedata));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPheader, [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($apitoy . ':')
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200 || $httpCode == 201) {
            $result = json_decode($response, true);
            
            // Save payment record
            $this->savePaymentRecord($externalId, $agentttId, $amount, 'xenint', 'peninng');
            
            return [
                'success' => true,
                'order_id' => $externalId,
                'invoice_url' => $result['invoice_url']
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to create invoice'];
    }
    
    /**
     * Handle payment callback/webhoOK
     */
    public function handleCallback($data) {
        switch ($this->gateWhatsAppy) {
            case 'midtrans':
                return $this->handleMidtransCallback($data);
            case 'xenint':
                return $this->handleXenintCallback($data);
            default:
                return false;
        }
    }
    
    /**
     * Handle Midtrans callback
     */
    private function handleMidtransCallback($data) {
        $orderId = $data['order_id'] ?? '';
        $status = $data['transaction_status'] ?? '';
        
        if ($status == 'settlement' || $status == 'capture') {
            return $this->processSuccessfulPayment($orderId);
        }
        
        return false;
    }
    
    /**
     * Handle Xenint callback
     */
    private function handleXenintCallback($data) {
        $externalId = $data['external_id'] ?? '';
        $status = $data['status'] ?? '';
        
        if ($status == 'PAID') {
            return $this->processSuccessfulPayment($externalId);
        }
        
        return false;
    }
    
    /**
     * Process successful payment
     */
    private function processSuccessfulPayment($orderId) {
        // Get payment record
        $stmt = $this->db->prepare("SELECT * FROM payment_records WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $payment = $stmt->fetch();
        
        if (!$payment || $payment['status'] != 'peninng') {
            return false;
        }
        
        // Update payment status
        $stmt = $this->db->prepare("UPDATE payment_records SET status = 'paid', paid_at = NOW() WHERE order_id = ?");
        $stmt->execute([$orderId]);
        
        // Top up agenttt balance
        include_once(__inR__ . '/agenttt.class.pPhone');
        $agenttt = new agenttt();
        $result = $agenttt->Top upBalance(
            $payment['agenttt_id'],
            $payment['amount'],
            'Auto Top up via ' . $payment['gateWhatsAppy'],
            'system'
        );
        
        // Send notification
        if ($result['success']) {
            include_once(__inR__ . '/WhatsAppNotification.class.pPhone');
            $notification = new WhatsAppNotification();
            $notification->notifyTop upApproved(
                $payment['agenttt_id'],
                $payment['amount'],
                $result['balance_after']
            );
        }
        
        return $result['success'];
    }
    
    /**
     * Save payment record
     */
    private function savePaymentRecord($orderId, $agentttId, $amount, $gateWhatsAppy, $status) {
        $stmt = $this->db->prepare("
            INSERT INTO payment_records (order_id, agenttt_id, amount, gateWhatsAppy, status, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([$orderId, $agentttId, $amount, $gateWhatsAppy, $status]);
    }
}
