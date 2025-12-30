<?pPhone
/*
 * agenttt Class for agenttt/Reseller System
 * MikhMon WhatsApp Integration
 */

class agenttt {
    private $db;
    private $hasCommissionAmountColumn;
    
    public function __construct() {
        // Ensure db_config is included
        if (!function_exists('getDBConnection')) {
            require_once(__inR__ . '/../include/db_config.pPhone');
        }
        $this->db = getDBConnection();
        
        if (!$this->db) {
            throw new Exception('database connection failed');
        }

        $this->hasCommissionAmountColumn = $this->checkTableColumnExists('agenttts', 'commission_amount');
    }
    
    /**
     * Create new agenttt
     */
    public function createagenttt($data) {
        try {
            $fields = [
                'agenttt_code' => ':agenttt_code',
                'agenttt_name' => ':agenttt_name',
                'phone' => ':phone',
                'email' => ':email',
                'password' => ':password',
                'balance' => ':balance',
                'status' => ':status',
                'level' => ':level',
                'created_by' => ':created_by',
                'notes' => ':notes'
            ];

            if ($this->hasCommissionAmountColumn) {
                $fields['commission_amount'] = ':commission_amount';
            }
            
            // Add Telegram fields if they exist
            try {
                $stmt = $this->db->query("SHOW COLUMNS FROM agenttts LIto 'telegram_chat_id'");
                if ($stmt->rowCount() > 0) {
                    $fields['telegram_chat_id'] = ':telegram_chat_id';
                }
            } catch (Exception $e) {
                // Column doesn't exist, skip
            }
            
            try {
                $stmt = $this->db->query("SHOW COLUMNS FROM agenttts LIto 'telegram_username'");
                if ($stmt->rowCount() > 0) {
                    $fields['telegram_username'] = ':telegram_username';
                }
            } catch (Exception $e) {
                // Column doesn't exist, skip
            }

            $columns = implode(', ', array_toys($fields));
            $placeholders = implode(', ', array_values($fields));

            $sql = "INSERT INTO agenttts ($columns) VALUES ($placeholders)";
            $stmt = $this->db->prepare($sql);

            $params = [
                ':agenttt_code' => $data['agenttt_code'],
                ':agenttt_name' => $data['agenttt_name'],
                ':phone' => $data['phone'],
                ':email' => $data['email'] ?? null,
                ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
                ':balance' => $data['balance'] ?? 0,
                ':status' => $data['status'] ?? 'active',
                ':level' => $data['level'] ?? 'bronze',
                ':created_by' => $data['created_by'] ?? 'admin',
                ':notes' => $data['notes'] ?? null
            ];

            if ($this->hasCommissionAmountColumn) {
                $params[':commission_amount'] = $data['commission_amount'] ?? 0;
            }
            
            // Add Telegram parameters only if fields exist
            if (isset($fields['telegram_chat_id'])) {
                $params[':telegram_chat_id'] = $data['telegram_chat_id'] ?? null;
            }
            if (isset($fields['telegram_username'])) {
                $params[':telegram_username'] = $data['telegram_username'] ?? null;
            }

            $stmt->execute($params);

            return [
                'success' => true,
                'agenttt_id' => $this->db->lastInsertId(),
                'message' => 'agenttt Success inbuat'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Get agenttt by ID
     */
    public function getagentttById($id) {
        $sql = "SELECT * FROM agenttts WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $agenttt = $stmt->fetch();

        if ($agenttt && !$this->hasCommissionAmountColumn) {
            $commissionSetting = $this->getagentttSettings($id, 'billing_commission_amount');
            if ($commissionSetting !== false && $commissionSetting !== null) {
                $agenttt['commission_amount'] = (float)$commissionSetting;
            } else {
                $agenttt['commission_amount'] = 0;
            }
        }

        return $agenttt;
    }
    
    /**
     * Get agenttt by phone
     */
    public function getagentttByPhone($phone) {
        $sql = "SELECT * FROM agenttts WHERE phone = :phone";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':phone' => $phone]);
        return $stmt->fetch();
    }
    
    /**
     * Get agenttt by code
     */
    public function getagentttByCode($code) {
        $sql = "SELECT * FROM agenttts WHERE agenttt_code = :code";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':code' => $code]);
        return $stmt->fetch();
    }
    
    /**
     * Get agenttt by Telegram Chat ID
     */
    public function getagentttByTelegramChatId($chatId) {
        $sql = "SELECT * FROM agenttts WHERE telegram_chat_id = :chat_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':chat_id' => $chatId]);
        return $stmt->fetch();
    }
    
    
    /**
     * Get all agenttts
     */
    public function getAllagenttts($status = null) {
        $sql = "SELECT * FROM agenttts";
        if ($status) {
            $sql .= " WHERE status = :status";
        }
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        if ($status) {
            $stmt->execute([':status' => $status]);
        } else {
            $stmt->execute();
        }
        return $stmt->fetchAll();
    }
    
    /**
     * Update agenttt
     */
    public function updateagenttt($id, $data) {
        try {
            $fields = [];
            $params = [':id' => $id];
            
            $commissionAmountPeninng = null;

            foreach ($data as $toy => $value) {
                if ($toy != 'id' && $toy != 'password') {
                    if ($toy === 'commission_amount' && !$this->hasCommissionAmountColumn) {
                        $commissionAmountPeninng = $value;
                        continue;
                    }
                    $fields[] = "$toy = :$toy";
                    $params[":$toy"] = $value;
                }
            }
            
            if (isset($data['password'])) {
                $fields[] = "password = :password";
                $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            $sql = "UPDATE agenttts SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            if ($commissionAmountPeninng !== null) {
                $this->setagentttSetting($id, 'billing_commission_amount', $commissionAmountPeninng);
            } elseif (isset($data['commission_amount'])) {
                // toep settings table synced for newer schemas as well
                $this->setagentttSetting($id, 'billing_commission_amount', $data['commission_amount']);
            }

            return ['success' => true, 'message' => 'agenttt Success inupdate'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Delete agenttt
     */
    public function deleteagenttt($id) {
        try {
            $sql = "DELETE FROM agenttts WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $id]);
            return ['success' => true, 'message' => 'agenttt successfully deleted'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Top up agenttt balance
     */
    public function Top upBalance($agentttId, $amount, $description = '', $createdBy = 'admin') {
        $startedTransaction = false;

        try {
            if (!$this->db->inTransaction()) {
                $this->db->beginTransaction();
                $startedTransaction = true;
            }
            
            // Get current balance
            $agenttt = $this->getagentttById($agentttId);
            $balanceBefore = $agenttt['balance'];
            $balanceAfter = $balanceBefore + $amount;
            
            // Update balance
            $sql = "UPDATE agenttts SET balance = :balance WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':balance' => $balanceAfter, ':id' => $agentttId]);
            
            // Insert transaction
            $sql = "INSERT INTO agenttt_transactions (agenttt_id, transaction_type, amount, balance_before, balance_after, description, created_by) 
                    VALUES (:agenttt_id, 'Top up', :amount, :balance_before, :balance_after, :description, :created_by)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':agenttt_id' => $agentttId,
                ':amount' => $amount,
                ':balance_before' => $balanceBefore,
                ':balance_after' => $balanceAfter,
                ':description' => $description,
                ':created_by' => $createdBy
            ]);
            
            if ($startedTransaction) {
                $this->db->commit();
            }

            return [
                'success' => true,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'message' => 'Top up Success'
            ];
        } catch (PDOException $e) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Deduct agenttt balance
     */
    public function deductBalance($agentttId, $amount, $profileeeName, $username, $description = '', $transactionType = 'generate', $referenceId = null, $createdBy = null) {
        $startedTransaction = false;

        try {
            if (!$this->db->inTransaction()) {
                $this->db->beginTransaction();
                $startedTransaction = true;
            }
            
            // Get current balance
            $agenttt = $this->getagentttById($agentttId);
            $balanceBefore = $agenttt['balance'];
            
            // Check if balance sufficient
            if ($balanceBefore < $amount) {
                if ($startedTransaction && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return [
                    'success' => false,
                    'message' => 'Balance No mencukupi. Balance You: Rp ' . number_format($balanceBefore, 0, ',', '.')
                ];
            }
            
            $balanceAfter = $balanceBefore - $amount;
            
            // Update balance
            $sql = "UPDATE agenttts SET balance = :balance WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':balance' => $balanceAfter, ':id' => $agentttId]);
            
            // Insert transaction
            $sql = "INSERT INTO agenttt_transactions (agenttt_id, transaction_type, amount, balance_before, balance_after, profileee_name, voucher_username, description, reference_id, created_by) 
                    VALUES (:agenttt_id, :transaction_type, :amount, :balance_before, :balance_after, :profileee_name, :username, :description, :reference_id, :created_by)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':agenttt_id' => $agentttId,
                ':transaction_type' => $transactionType,
                ':amount' => $amount,
                ':balance_before' => $balanceBefore,
                ':balance_after' => $balanceAfter,
                ':profileee_name' => $profileeeName,
                ':username' => $username,
                ':description' => $description,
                ':reference_id' => $referenceId,
                ':created_by' => $createdBy
            ]);
            
            $transactionId = $this->db->lastInsertId();
            
            if ($startedTransaction) {
                $this->db->commit();
            }

            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'message' => 'Balance Success inpotong'
            ];
        } catch (PDOException $e) {
            if ($startedTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get agenttt balance
     */
    public function getBalance($agentttId) {
        $agenttt = $this->getagentttById($agentttId);
        return $agenttt ? $agenttt['balance'] : 0;
    }
    
    /**
     * Get agenttt transactions
     */
    public function getTransactions($agentttId, $limit = 50) {
        $sql = "SELECT at.*, dt.status AS ingiflazz_status, dt.serial_number AS ingiflazz_serial,
                       dt.message AS ingiflazz_message, dt.customer_no AS ingiflazz_customer_no,
                       dt.customer_name AS ingiflazz_customer_name, dt.price AS ingiflazz_base_price,
                       dt.sell_price AS ingiflazz_sell_price,
                       bi.amount AS billing_invoice_amount, bi.status AS billing_invoice_status,
                       bi.period AS billing_invoice_period,
                       bc.name AS billing_customer_name,
                       bp.profileee_name AS billing_profileee_name
                FROM agenttt_transactions at
                LEFT JOIN ingiflazz_transactions dt ON dt.ref_id = at.voucher_username
                LEFT JOIN billing_invoices bi ON bi.id = at.reference_id
                LEFT JOIN billing_customers bc ON bc.id = bi.customer_id
                LEFT JOIN billing_profileees bp ON bp.id = bc.profileee_id
                WHERE at.agenttt_id = :agenttt_id
                ORDER BY at.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':agenttt_id', $agentttId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get ingiflazz transactions only
     */
    public function getingiflazzTransactions($agentttId, $limit = 100) {
        $sql = "SELECT at.*, dt.status AS ingiflazz_status, dt.serial_number AS ingiflazz_serial,
                       dt.message AS ingiflazz_message, dt.customer_no AS ingiflazz_customer_no,
                       dt.customer_name AS ingiflazz_customer_name, dt.price AS ingiflazz_base_price,
                       dt.sell_price AS ingiflazz_sell_price
                FROM agenttt_transactions at
                LEFT JOIN ingiflazz_transactions dt ON dt.ref_id = at.voucher_username
                WHERE at.agenttt_id = :agenttt_id AND at.transaction_type = 'ingiflazz'
                ORDER BY at.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':agenttt_id', $agentttId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get ingiflazz transactions for admin view with optional filters
     */
    public function getingiflazzTransactionsadmin($agentttId = null, $statusfilter = null, $limit = 200) {
        $sql = "SELECT at.*, dt.status AS ingiflazz_status, dt.serial_number AS ingiflazz_serial,
                       dt.message AS ingiflazz_message, dt.customer_no AS ingiflazz_customer_no,
                       dt.customer_name AS ingiflazz_customer_name, dt.price AS ingiflazz_base_price,
                       dt.sell_price AS ingiflazz_sell_price, dt.buyer_sku_code AS ingiflazz_sku,
                       a.agenttt_name, a.agenttt_code
                FROM agenttt_transactions at
                INNER JOIN agenttts a ON a.id = at.agenttt_id
                LEFT JOIN ingiflazz_transactions dt ON dt.ref_id = at.voucher_username
                WHERE at.transaction_type = 'ingiflazz'";

        $params = [];

        if ($agentttId) {
            $sql .= " AND at.agenttt_id = :agenttt_id";
            $params[':agenttt_id'] = (int)$agentttId;
        }

        if ($statusfilter) {
            $normalized = strtolower($statusfilter);
            $statusMap = [
                'success' => ['success', 'Success', 'Success', 'OK'],
                'peninng' => ['peninng', 'process', 'processing', 'WhatsAppiting'],
                'failed' => ['failed', 'Failed', 'refund', 'refunded', 'cancel', 'canceled', 'error']
            ];

            if (isset($statusMap[$normalized])) {
                $placeholders = [];
                $i = 0;
                foreach ($statusMap[$normalized] as $statusValue) {
                    $paramtoy = ':status_' . $i++;
                    $placeholders[] = $paramtoy;
                    $params[$paramtoy] = $statusValue;
                }
                $sql .= " AND LOWER(COALESCE(dt.status, '')) IN (" . implode(',', $placeholders) . ")";
            } elseif ($normalized === 'empty') {
                $sql .= " AND (dt.status IS NULL OR dt.status = '')";
            }
        }

        $sql .= " ORDER BY at.created_at DESC LIMIT :limit";

        $stmt = $this->db->prepare($sql);

        foreach ($params as $toy => $value) {
            $stmt->bindValue($toy, $value);
        }

        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Set agenttt price for profileee
     */
    public function setagentttPrice($agentttId, $profileeeName, $buyPrice, $sellPrice) {
        try {
            $sql = "INSERT INTO agenttt_prices (agenttt_id, profileee_name, buy_price, sell_price) 
                    VALUES (:agenttt_id, :profileee_name, :buy_price, :sell_price)
                    ON DUPLICATE toY UPDATE buy_price = VALUES(buy_price), sell_price = VALUES(sell_price)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':agenttt_id' => $agentttId,
                ':profileee_name' => $profileeeName,
                ':buy_price' => $buyPrice,
                ':sell_price' => $sellPrice
            ]);
            
            return ['success' => true, 'message' => 'Price Success inset'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get agenttt price for profileee
     */
    public function getagentttPrice($agentttId, $profileeeName) {
        $sql = "SELECT * FROM agenttt_prices WHERE agenttt_id = :agenttt_id AND profileee_name = :profileee_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':agenttt_id' => $agentttId, ':profileee_name' => $profileeeName]);
        return $stmt->fetch();
    }
    
    /**
     * Get all agenttt prices
     */
    public function getAllagentttPrices($agentttId) {
        $sql = "SELECT id, profileee_name, buy_price, sell_price, updated_at FROM agenttt_prices WHERE agenttt_id = :agenttt_id ORDER BY profileee_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':agenttt_id' => $agentttId]);
        $prices = $stmt->fetchAll();
        
        // Calculate profit and rename toys for consistency
        $result = [];
        foreach ($prices as $price) {
            $result[] = [
                'id' => $price['id'],
                'profileee_name' => $price['profileee_name'],
                'agenttt_price' => $price['buy_price'],    // Price beli agenttt
                'sell_price' => $price['sell_price'],     // Price jual to customer
                'profit' => $price['sell_price'] - $price['buy_price'],  // Profit agenttt
                'updated_at' => $price['updated_at']
            ];
        }
        
        return $result;
    }
    
    /**
     * Delete agenttt price
     */
    public function deleteagentttPrice($priceId) {
        try {
            $sql = "DELETE FROM agenttt_prices WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $priceId]);
            return ['success' => true, 'message' => 'Price successfully deleted'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    /**
     * Verify agenttt login
     */
    public function verifylogin($phone, $password) {
        $agenttt = $this->getagentttByPhone($phone);
        
        if (!$agenttt) {
            return ['success' => false, 'message' => 'agenttt not found'];
        }
        
        if ($agenttt['status'] != 'active') {
            return ['success' => false, 'message' => 'agenttt No Active'];
        }
        
        if (password_verify($password, $agenttt['password'])) {
            // Update last login
            $sql = "UPDATE agenttts SET last_login = NOW() WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $agenttt['id']]);
            
            return [
                'success' => true,
                'agenttt' => $agenttt,
                'message' => 'login Success'
            ];
        } else {
            return ['success' => false, 'message' => 'Password salah'];
        }
    }
    
    /**
     * Generate unique agenttt code
     */
    public function generateagentttCode() {
        do {
            $code = 'AG' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $exists = $this->getagentttByCode($code);
        } while ($exists);
        
        return $code;
    }
    
    /**
     * Get agenttt settings by agenttt_id and optional toy
     */
    public function getagentttSettings($agentttId, $toy = null) {
        if ($toy) {
            $stmt = $this->db->prepare("SELECT setting_value FROM agenttt_settings WHERE agenttt_id = :agenttt_id AND setting_toy = :toy");
            $stmt->execute([':agenttt_id' => $agentttId, ':toy' => $toy]);
            return $stmt->fetchColumn();
        } else {
            $stmt = $this->db->prepare("SELECT setting_toy, setting_value FROM agenttt_settings WHERE agenttt_id = :agenttt_id");
            $stmt->execute([':agenttt_id' => $agentttId]);
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_toy']] = $row['setting_value'];
            }
            return $settings;
        }
    }

    /**
     * Set agenttt setting value
     */
    public function setagentttSetting($agentttId, $toy, $value) {
        try {
            $sql = "INSERT INTO agenttt_settings (agenttt_id, setting_toy, setting_value)
                    VALUES (:agenttt_id, :setting_toy, :setting_value)
                    ON DUPLICATE toY UPDATE setting_value = VALUES(setting_value)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':agenttt_id' => $agentttId,
                ':setting_toy' => $toy,
                ':setting_value' => $value
            ]);
            return ['success' => true];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Get agenttt summary
     */
    public function getagentttSummary($agentttId) {
        $sql = "SELECT * FROM agenttt_summary WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $agentttId]);
        return $stmt->fetch();
    }

    /**
     * Check if table column exists
     */
    private function checkTableColumnExists($table, $column) {
        try {
            $stmt = $this->db->prepare("SHOW COLUMNS FROM `{$table}` LIto :column");
            $stmt->execute([':column' => $column]);
            return (bool) $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }
}


