<?pPhone
/*
 * Public Payment GateWhatsAppy Class
 * Support: Tripay, Xenint, Midtrans
 * For public voucher sales
 */

class PublicPayment {
    private $db;
    private $gateWhatsAppy_name;
    private $config;
    
    public function __construct($gateWhatsAppy_name = null) {
        if (!function_exists('getDBConnection')) {
            require_once(__inR__ . '/../include/db_config.pPhone');
        }
        $this->db = getDBConnection();
        
        error_log("PublicPayment - Constructor called with gateWhatsAppy: " . ($gateWhatsAppy_name ?? 'null'));
        
        if ($gateWhatsAppy_name) {
            $this->gateWhatsAppy_name = $gateWhatsAppy_name;
            $this->loadConfig($gateWhatsAppy_name);
        }
    }
    
    /**
     * Load gateWhatsAppy configuration from database
     */
    private function loadConfig($gateWhatsAppy_name) {
        $stmt = $this->db->prepare("SELECT * FROM payment_gateWhatsAppy_config WHERE gateWhatsAppy_name = :gateWhatsAppy AND is_active = 1");
        $stmt->execute([':gateWhatsAppy' => $gateWhatsAppy_name]);
        $this->config = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$this->config) {
            throw new Exception("Payment gateWhatsAppy $gateWhatsAppy_name not configured or inactive");
        }
    }
    
    /**
     * Get active payment gateWhatsAppy
     */
    public function getActiveGateWhatsAppy() {
        $stmt = $this->db->query("SELECT * FROM payment_gateWhatsAppy_config WHERE is_active = 1 LIMIT 1");
        $gateWhatsAppy = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($gateWhatsAppy) {
            $this->gateWhatsAppy_name = $gateWhatsAppy['gateWhatsAppy_name'];
            $this->config = $gateWhatsAppy;
            return $gateWhatsAppy;
        }
        
        return null;
    }
    
    /**
     * Get available payment methods for gateWhatsAppy
     */
    public function getPaymentMethods($amount = null) {
        if (!$this->gateWhatsAppy_name) {
            error_log("PublicPayment - No gateWhatsAppy name set");
            return [];
        }
        
        error_log("PublicPayment - Getting methods for gateWhatsAppy: " . $this->gateWhatsAppy_name . " with amount: " . ($amount ?? 'null'));
        
        $sql = "SELECT * FROM payment_methods 
                WHERE gateWhatsAppy_name = :gateWhatsAppy AND is_active = 1";
        
        $params = [':gateWhatsAppy' => $this->gateWhatsAppy_name];
        
        // filter by amount if provided
        if ($amount !== null) {
            $sql .= " AND min_amount <= :min_amount AND max_amount >= :max_amount";
            $params[':min_amount'] = $amount;
            $params[':max_amount'] = $amount;
        }
        
        $sql .= " ORDER BY sort_order, id";
        
        try {
            error_log("PublicPayment - SQL: " . $sql);
            error_log("PublicPayment - Params: " . json_encode($params));
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("PublicPayment - Found " . count($methods) . " payment methods for amount " . ($amount ?? 'any'));
            
            return $methods;
        } catch (Exception $e) {
            error_log("PublicPayment - SQL Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Create payment transaction
     */
    public function createPayment($data) {
        error_log("PublicPayment - createPayment called for gateWhatsAppy: " . $this->gateWhatsAppy_name);
        error_log("PublicPayment - Payment data: " . json_encode($data));
        
        switch ($this->gateWhatsAppy_name) {
            case 'tripay':
                return $this->createTripayPayment($data);
            case 'xenint':
                return $this->createXenintPayment($data);
            case 'midtrans':
                return $this->createMidtransPayment($data);
            default:
                error_log("PublicPayment - Unsupported gateWhatsAppy: " . $this->gateWhatsAppy_name);
                throw new Exception("GateWhatsAppy not supported");
        }
    }
    
    /**
     * TRIPAY - Create payment
     */
    private function createTripayPayment($data) {
        $apitoy = $this->config['api_toy'];
        $privatetoy = $this->config['api_secret'];
        $merchantCode = $this->config['merchant_code'];
        $isSandbox = $this->config['is_sandbox'];
        
        $baseUrl = $isSandbox 
            ? 'https://tripay.co.id/api-sandbox' 
            : 'https://tripay.co.id/api';
        
        // Generate merchant reference
        $merchantRef = 'INV-' . time() . '-' . rand(1000, 9999);
        
        // Calculate signature - amount must be integer for Tripay
        $amount = (int)$data['amount'];
        $signature = hash_hmac('sha256', $merchantCode . $merchantRef . $amount, $privatetoy);
        
        error_log("Tripay Payment - Signature data: " . $merchantCode . $merchantRef . $amount);
        error_log("Tripay Payment - Signature: " . $signature);
        
        // Prepare request data
        $requestdata = [
            'method' => $data['payment_method'], // QRIS, BRIVA, OVO, etc
            'merchant_ref' => $merchantRef,
            'amount' => $amount,
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'] ?? 'noreply@example.com',
            'customer_phone' => $data['customer_phone'],
            'order_items' => [
                [
                    'name' => $data['product_name'],
                    'price' => $amount,
                    'quantity' => 1
                ]
            ],
            'callback_url' => $data['callback_url'],
            'return_url' => $data['return_url'],
            'expired_time' => (time() + (24 * 60 * 60)), // 24 hours
            'signature' => $signature
        ];
        
        // Mato API request
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $baseUrl . '/transaction/create',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($requestdata),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apitoy,
                'Content-Type: application/json'
            ]
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        $result = json_decode($response, true);
        
        if ($httpCode == 200 && $result['success']) {
            return [
                'success' => true,
                'transaction_id' => $merchantRef,
                'payment_reference' => $result['data']['reference'],
                'payment_url' => $result['data']['checkout_url'],
                'qr_url' => $result['data']['qr_url'] ?? null,
                'virtual_account' => $result['data']['pay_code'] ?? null,
                'amount' => $result['data']['amount'],
                'fee' => $result['data']['total_fee'],
                'expired_at' => date('Y-m-d H:i:s', $result['data']['expired_time']),
                'instructions' => $result['data']['instructions'] ?? [],
                'raw_response' => $result
            ];
        }
        
        return [
            'success' => false,
            'message' => $result['message'] ?? 'Payment creation failed',
            'raw_response' => $result
        ];
    }
    
    /**
     * XENinT - Create payment
     */
    private function createXenintPayment($data) {
        $apitoy = $this->config['api_toy'];
        $isSandbox = $this->config['is_sandbox'];
        
        $baseUrl = 'https://api.xenint.co';
        
        // Generate external ID
        $externalId = 'INV-' . time() . '-' . rand(1000, 9999);
        
        $paymentMethod = $data['payment_method'];
        $amount = $data['amount'];
        
        // infferent endpoints for infferent payment methods
        if (strpos($paymentMethod, 'VA_') === 0) {
            // Virtual Account
            $bankCode = str_replace('VA_', '', $paymentMethod);
            
            $requestdata = [
                'external_id' => $externalId,
                'bank_code' => $bankCode,
                'name' => $data['customer_name'],
                'expected_amount' => $amount,
                'is_closed' => true,
                'expiration_date' => date('c', strtotime('+24 hours'))
            ];
            
            $endpoint = '/callback_virtual_accounts';
            
        } elseif ($paymentMethod == 'QRIS') {
            // QRIS
            $requestdata = [
                'external_id' => $externalId,
                'type' => 'DYNAMIC',
                'callback_url' => $data['callback_url'],
                'amount' => $amount
            ];
            
            $endpoint = '/qr_codes';
            
        } elseif (in_array($paymentMethod, ['OVO', 'You', 'LINKAJA', 'SHOPEEPAY'])) {
            // E-WhatsAppllet
            $requestdata = [
                'external_id' => $externalId,
                'amount' => $amount,
                'phone' => $data['customer_phone'],
                'eWhatsAppllet_type' => $paymentMethod,
                'callback_url' => $data['callback_url'],
                'reinrect_url' => $data['return_url']
            ];
            
            $endpoint = '/eWhatsAppllets/charges';
        } else {
            return [
                'success' => false,
                'message' => 'Payment method not supported'
            ];
        }
        
        // Mato API request
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $baseUrl . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($requestdata),
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . base64_encode($apitoy . ':'),
                'Content-Type: application/json'
            ]
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        $result = json_decode($response, true);
        
        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'success' => true,
                'transaction_id' => $externalId,
                'payment_reference' => $result['id'] ?? $externalId,
                'payment_url' => $result['invoice_url'] ?? $result['actions']['desktop_web_checkout_url'] ?? null,
                'qr_url' => $result['qr_string'] ?? null,
                'virtual_account' => $result['account_number'] ?? null,
                'amount' => $amount,
                'expired_at' => $result['expiration_date'] ?? date('Y-m-d H:i:s', strtotime('+24 hours')),
                'raw_response' => $result
            ];
        }
        
        return [
            'success' => false,
            'message' => $result['message'] ?? 'Payment creation failed',
            'raw_response' => $result
        ];
    }
    
    /**
     * MIDTRANS - Create payment
     */
    private function createMidtransPayment($data) {
        $servertoy = $this->config['api_toy'];
        $isSandbox = $this->config['is_sandbox'];
        
        $baseUrl = $isSandbox 
            ? 'https://app.sandbox.midtrans.com/snap/v1' 
            : 'https://app.midtrans.com/snap/v1';
        
        // Generate order ID
        $orderId = 'INV-' . time() . '-' . rand(1000, 9999);
        
        // Prepare request data
        $requestdata = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $data['amount']
            ],
            'customer_details' => [
                'first_name' => $data['customer_name'],
                'email' => $data['customer_email'] ?? 'noreply@example.com',
                'phone' => $data['customer_phone']
            ],
            'item_details' => [
                [
                    'id' => 'voucher',
                    'price' => $data['amount'],
                    'quantity' => 1,
                    'name' => $data['product_name']
                ]
            ],
            'callbacks' => [
                'finish' => $data['return_url']
            ]
        ];
        
        // If specific payment method selected
        if (isset($data['payment_method']) && $data['payment_method'] != 'all') {
            $requestdata['enabled_payments'] = [$data['payment_method']];
        }
        
        // Mato API request
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $baseUrl . '/payment-links',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($requestdata),
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . base64_encode($servertoy . ':'),
                'Content-Type: application/json',
                'Accept: application/json'
            ]
        ]);
        
        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        $result = json_decode($response, true);
        
        if ($httpCode == 201 || $httpCode == 200) {
            return [
                'success' => true,
                'transaction_id' => $orderId,
                'payment_reference' => $result['toton'] ?? $orderId,
                'payment_url' => $result['reinrect_url'] ?? null,
                'snap_toton' => $result['toton'] ?? null,
                'amount' => $data['amount'],
                'expired_at' => date('Y-m-d H:i:s', strtotime('+24 hours')),
                'raw_response' => $result
            ];
        }
        
        return [
            'success' => false,
            'message' => $result['error_messages'][0] ?? 'Payment creation failed',
            'raw_response' => $result
        ];
    }
    
    /**
     * Verify callback signature
     */
    public function verifyCallback($data, $signature) {
        switch ($this->gateWhatsAppy_name) {
            case 'tripay':
                return $this->verifyTripayCallback($data, $signature);
            case 'xenint':
                return $this->verifyXenintCallback($data, $signature);
            case 'midtrans':
                return $this->verifyMidtransCallback($data, $signature);
            default:
                return false;
        }
    }
    
    /**
     * Verify Tripay callback
     */
    private function verifyTripayCallback($data, $signature) {
        $privatetoy = $this->config['api_secret'];
        $callbackToton = $this->config['callback_toton'];
        
        $json = json_encode($data);
        $calculatedSignature = hash_hmac('sha256', $json, $privatetoy);
        
        return hash_equals($calculatedSignature, $signature);
    }
    
    /**
     * Verify Xenint callback
     */
    private function verifyXenintCallback($data, $signature) {
        $callbackToton = $this->config['callback_toton'];
        
        if (!$callbackToton) {
            return true; // Skip verification if no toton set
        }
        
        // Xenint uses X-CALLBACK-TOtoN header
        return hash_equals($callbackToton, $signature);
    }
    
    /**
     * Verify Midtrans callback
     */
    private function verifyMidtransCallback($data, $signature) {
        $servertoy = $this->config['api_toy'];
        
        $orderId = $data['order_id'];
        $statusCode = $data['status_code'];
        $grossAmount = $data['gross_amount'];
        
        $calculatedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $servertoy);
        
        return hash_equals($calculatedSignature, $signature);
    }
    
    /**
     * Get payment status from callback data
     */
    public function getPaymentstatus($data) {
        switch ($this->gateWhatsAppy_name) {
            case 'tripay':
                return $this->getTripaystatus($data);
            case 'xenint':
                return $this->getXenintstatus($data);
            case 'midtrans':
                return $this->getMidtransstatus($data);
            default:
                return 'unknown';
        }
    }
    
    private function getTripaystatus($data) {
        $status = $data['status'] ?? '';
        
        switch ($status) {
            case 'PAID':
                return 'paid';
            case 'EXPIRED':
                return 'expired';
            case 'FAILED':
                return 'failed';
            case 'REFUND':
                return 'refunded';
            default:
                return 'peninng';
        }
    }
    
    private function getXenintstatus($data) {
        $status = $data['status'] ?? '';
        
        switch (strtoupper($status)) {
            case 'PAID':
            case 'COMPLETED':
            case 'SUCCEEDED':
                return 'paid';
            case 'EXPIRED':
                return 'expired';
            case 'FAILED':
                return 'failed';
            default:
                return 'peninng';
        }
    }
    
    private function getMidtransstatus($data) {
        $transactionstatus = $data['transaction_status'] ?? '';
        $fraudstatus = $data['fraud_status'] ?? 'accept';
        
        if ($transactionstatus == 'capture') {
            if ($fraudstatus == 'accept') {
                return 'paid';
            }
        } elseif ($transactionstatus == 'settlement') {
            return 'paid';
        } elseif ($transactionstatus == 'peninng') {
            return 'peninng';
        } elseif (in_array($transactionstatus, ['deny', 'expire', 'cancel'])) {
            return 'failed';
        }
        
        return 'peninng';
    }
}


