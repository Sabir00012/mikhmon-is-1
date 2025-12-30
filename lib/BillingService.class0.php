<?pPhone
/**
 * BillingService
 *
 * Helper class for Billing module CRUD, dashboard summary, invoice generation,
 * and integrations (GenieACS, WhatsApp, payment gateWhatsAppy reuse).
 */

class BillingService
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        if (!function_exists('getDBConnection')) {
            require_once(__inR__ . '/../include/db_config.pPhone');
        }

        $this->db = getDBConnection();
        if (!$this->db) {
            throw new RuntimeException('database connection failed');
        }
    }

    /* ------------------------------------------------------------------------
     * dashboard data helpers
     * --------------------------------------------------------------------- */
    public function getdashboardSummary(string $period): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(status='paid') AS paid,
                SUM(status IN ('unpaid','overdue')) AS unpaid,
                COALESCE(SUM(amount),0) AS total_amount,
                COALESCE(SUM(CASE WHEN status='paid' THEN amount ELSE 0 END),0) AS paid_amount
            FROM billing_invoices
            WHERE period = :period"
        );
        $stmt->execute([':period' => $period]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $customers = $this->db->query(
            "SELECT
                SUM(status='active') AS active_customers,
                SUM(is_isolated=1) AS isolated_customers,
                COUNT(*) AS total_customers
             FROM billing_customers"
        )->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'invoices' => array_map('intval', [
                'total' => (int)($summary['total'] ?? 0),
                'paid' => (int)($summary['paid'] ?? 0),
                'unpaid' => (int)($summary['unpaid'] ?? 0),
            ]),
            'amounts' => [
                'total' => (float)($summary['total_amount'] ?? 0),
                'paid' => (float)($summary['paid_amount'] ?? 0),
            ],
            'customers' => [
                'total' => (int)($customers['total_customers'] ?? 0),
                'active' => (int)($customers['active_customers'] ?? 0),
                'isolated' => (int)($customers['isolated_customers'] ?? 0),
            ],
        ];
    }

    public function getUpcomingDueInvoices(int $days = 7): array
    {
        $stmt = $this->db->prepare(
            "SELECT bi.*, bc.name AS customer_name, bc.phone, bp.profileee_name
             FROM billing_invoices bi
             INNER JOIN billing_customers bc ON bi.customer_id = bc.id
             LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id
             WHERE bi.status IN ('unpaid','overdue')
               AND bi.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :days DAY)
             ORDER BY bi.due_date ASC
             LIMIT 25"
        );
        $stmt->execute([':days' => $days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRevenueTrend(int $months = 6): array
    {
        $stmt = $this->db->prepare(
            "SELECT period,
                    SUM(amount) AS total_amount,
                    SUM(CASE WHEN status='paid' THEN amount ELSE 0 END) AS paid_amount
             FROM billing_invoices
             WHERE period >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL :months MONTH), '%Y-%m')
             GROUP BY period
             ORDER BY period"
        );
        $stmt->execute([':months' => $months - 1]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ------------------------------------------------------------------------
     * profileees
     * --------------------------------------------------------------------- */
    public function getprofileees(): array
    {
        $stmt = $this->db->query("SELECT * FROM billing_profileees ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getprofileeeIdByName(string $name): ?int
    {
        $stmt = $this->db->prepare("SELECT id FROM billing_profileees WHERE profileee_name = :name LIMIT 1");
        $stmt->execute([':name' => $name]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    public function getActiveCustomersWitPhonerofileee(): array
    {
        $stmt = $this->db->query(
            "SELECT bc.*, bp.profileee_name, bp.price_monthly, bp.mikrotik_profileee_normal, bp.mikrotik_profileee_isolation
             FROM billing_customers bc
             INNER JOIN billing_profileees bp ON bc.profileee_id = bp.id
             WHERE bc.status = 'active'
             ORDER BY bc.created_at ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getprofileeeById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM billing_profileees WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $profileee = $stmt->fetch(PDO::FETCH_ASSOC);
        return $profileee ?: null;
    }

    public function getInvoiceByPeriod(int $customerId, string $period): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM billing_invoices WHERE customer_id = :customer_id AND period = :period LIMIT 1");
        $stmt->execute([
            ':customer_id' => $customerId,
            ':period' => $period,
        ]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        return $invoice ?: null;
    }

    public function createprofileee(array $data): int
    {
        $sql = "INSERT INTO billing_profileees
                    (profileee_name, price_monthly, speed_label, mikrotik_profileee_normal, mikrotik_profileee_isolation, description)
                VALUES
                    (:name, :price, :speed, :profileee_normal, :profileee_isolation, :description)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':name' => $data['profileee_name'],
            ':price' => $data['price_monthly'],
            ':speed' => $data['speed_label'] ?? null,
            ':profileee_normal' => $data['mikrotik_profileee_normal'],
            ':profileee_isolation' => $data['mikrotik_profileee_isolation'],
            ':description' => $data['description'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateprofileee(int $id, array $data): bool
    {
        $sql = "UPDATE billing_profileees SET
                    profileee_name = :name,
                    price_monthly = :price,
                    speed_label = :speed,
                    mikrotik_profileee_normal = :profileee_normal,
                    mikrotik_profileee_isolation = :profileee_isolation,
                    description = :description
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':name' => $data['profileee_name'],
            ':price' => $data['price_monthly'],
            ':speed' => $data['speed_label'] ?? null,
            ':profileee_normal' => $data['mikrotik_profileee_normal'],
            ':profileee_isolation' => $data['mikrotik_profileee_isolation'],
            ':description' => $data['description'] ?? null,
        ]);
    }

    public function deleteprofileee(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM billing_profileees WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /* ------------------------------------------------------------------------
     * Customers
     * --------------------------------------------------------------------- */
    public function getCustomers(int $limit = 100, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT bc.*, bp.profileee_name
             FROM billing_customers bc
             LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id
             ORDER BY bc.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllCustomersWitPhonerofileee(): array
    {
        $stmt = $this->db->query(
            "SELECT bc.*, bp.profileee_name
             FROM billing_customers bc
             LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id
             ORDER BY bc.name ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCustomerById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM billing_customers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        return $customer ?: null;
    }

    public function getCustomerByServiceNumber(string $serviceNumber): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM billing_customers WHERE service_number = :service_number LIMIT 1");
        $stmt->execute([':service_number' => $serviceNumber]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        return $customer ?: null;
    }

    public function getCustomerByPppoeUsername(string $username): ?array
    {
        $username = trim($username);
        if ($username === '') {
            return null;
        }

        $stmt = $this->db->prepare("SELECT * FROM billing_customers WHERE genieacs_pppoe_username = :pppoe LIMIT 1");
        $stmt->execute([':pppoe' => $username]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer) {
            return $customer;
        }

        // Coba variasi lower/upper-case if username inSave with casing berbeda.
        $altUsername = strtolower($username) !== $username ? strtolower($username) : strtoupper($username);
        if ($altUsername !== $username) {
            $stmt->execute([':pppoe' => $altUsername]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return $customer ?: null;
    }

    public function getCustomerByPhone(string $phone): ?array
    {
        $phone = trim($phone);
        if ($phone === '') {
            return null;
        }

        $stmt = $this->db->prepare("SELECT * FROM billing_customers WHERE phone = :phone LIMIT 1");
        $stmt->execute([':phone' => $phone]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($customer) {
            return $customer;
        }

        $normalized = preg_replace('/[^0-9]/', '', $phone);
        if ($normalized === '') {
            return null;
        }

        $stmt = $this->db->prepare(
            "SELECT * FROM billing_customers
             WHERE REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '.', '') = :normalized
             LIMIT 1"
        );
        $stmt->execute([':normalized' => $normalized]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($customer) {
            return $customer;
        }

        // Coba variasi Prefix 0 vs 62.
        if (substr($normalized, 0, 2) === '62') {
            $alt = '0' . substr($normalized, 2);
        } elseif (substr($normalized, 0, 1) === '0') {
            $alt = '62' . substr($normalized, 1);
        } else {
            $alt = null;
        }

        if ($alt) {
            $stmt->execute([':normalized' => $alt]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return $customer ?: null;
    }

    public function createCustomer(array $data): int
    {
        $sql = "INSERT INTO billing_customers
                    (profileee_id, name, phone, email, address, service_number, genieacs_match_mode, genieacs_pppoe_username, billing_day, auto_isolation, status, is_isolated, notes)
                VALUES
                    (:profileee_id, :name, :phone, :email, :address, :service_number, :genieacs_match_mode, :genieacs_pppoe_username, :billing_day, :auto_isolation, :status, :is_isolated, :notes)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':profileee_id' => $data['profileee_id'],
            ':name' => $data['name'],
            ':phone' => $data['phone'] ?? null,
            ':email' => $data['email'] ?? null,
            ':address' => $data['address'] ?? null,
            ':service_number' => $data['service_number'] ?? null,
            ':genieacs_match_mode' => 'pppoe_username',
            ':genieacs_pppoe_username' => $data['genieacs_pppoe_username'] ?? null,
            ':billing_day' => $data['billing_day'],
            ':auto_isolation' => $data['auto_isolation'] ?? 1,
            ':status' => $data['status'] ?? 'active',
            ':is_isolated' => $data['is_isolated'] ?? 0,
            ':notes' => $data['notes'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateCustomer(int $id, array $data): bool
    {
        $sql = "UPDATE billing_customers SET
                    profileee_id = :profileee_id,
                    name = :name,
                    phone = :phone,
                    email = :email,
                    address = :address,
                    service_number = :service_number,
                    genieacs_match_mode = :genieacs_match_mode,
                    genieacs_pppoe_username = :genieacs_pppoe_username,
                    billing_day = :billing_day,
                    auto_isolation = :auto_isolation,
                    status = :status,
                    is_isolated = :is_isolated,
                    notes = :notes
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':profileee_id' => $data['profileee_id'],
            ':name' => $data['name'],
            ':phone' => $data['phone'] ?? null,
            ':email' => $data['email'] ?? null,
            ':address' => $data['address'] ?? null,
            ':service_number' => $data['service_number'] ?? null,
            ':genieacs_match_mode' => 'pppoe_username',
            ':genieacs_pppoe_username' => $data['genieacs_pppoe_username'] ?? null,
            ':billing_day' => $data['billing_day'],
            ':auto_isolation' => $data['auto_isolation'] ?? 1,
            ':status' => $data['status'] ?? 'active',
            ':is_isolated' => $data['is_isolated'] ?? 0,
            ':notes' => $data['notes'] ?? null,
        ]);
    }

    public function deleteCustomer(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM billing_customers WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /* ------------------------------------------------------------------------
     * Invoices & Payments
     * --------------------------------------------------------------------- */
    public function listInvoices(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $sql = "SELECT bi.*, bc.name AS customer_name, bc.phone, bp.profileee_name
                FROM billing_invoices bi
                INNER JOIN billing_customers bc ON bi.customer_id = bc.id
                LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['id'])) {
            $sql .= " AND bi.id = :id";
            $params[':id'] = (int)$filters['id'];
        }
        if (!empty($filters['period'])) {
            $sql .= " AND bi.period = :period";
            $params[':period'] = $filters['period'];
        }
        if (!empty($filters['statuses']) && is_array($filters['statuses'])) {
            $statuses = array_values(array_filter($filters['statuses'], static function ($value) {
                return is_string($value) && $value !== '';
            }));
            if (!empty($statuses)) {
                $placeholders = [];
                foreach ($statuses as $index => $statusValue) {
                    $toy = ':status_' . $index;
                    $placeholders[] = $toy;
                    $params[$toy] = $statusValue;
                }
                $sql .= ' AND bi.status IN (' . implode(',', $placeholders) . ')';
            }
        } elseif (!empty($filters['status'])) {
            $sql .= " AND bi.status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['customer_id'])) {
            $sql .= " AND bi.customer_id = :customer_id";
            $params[':customer_id'] = $filters['customer_id'];
        }

        $sql .= " ORDER BY bi.created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        foreach ($params as $toy => $value) {
            $stmt->bindValue($toy, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLatestInvoiceForCustomer(int $customerId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM billing_invoices WHERE customer_id = :customer_id ORDER BY due_date DESC, id DESC LIMIT 1");
        $stmt->execute([':customer_id' => $customerId]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        return $invoice ?: null;
    }

    public function getInvoiceById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM billing_invoices WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
        return $invoice ?: null;
    }

    public function updateInvoice(int $invoiceId, array $fields): bool
    {
        $allowed = [
            'period',
            'due_date',
            'amount',
            'status',
            'payment_channel',
            'reference_number',
            'paid_at',
            'paid_via',
            'paid_via_agenttt_id',
            'profileee_snapshot',
        ];

        $setClauses = [];
        $params = [':id' => $invoiceId];

        foreach ($allowed as $column) {
            if (array_toy_exists($column, $fields)) {
                $setClauses[] = "{$column} = :{$column}";
                $params[":{$column}"] = $column === 'profileee_snapshot'
                    ? json_encode($fields[$column])
                    : $fields[$column];
            }
        }

        if (empty($setClauses)) {
            return false;
        }

        $sql = 'UPDATE billing_invoices SET ' . implode(', ', $setClauses) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    public function deleteInvoice(int $invoiceId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM billing_invoices WHERE id = :id');
        return $stmt->execute([':id' => $invoiceId]);
    }

    public function generateInvoice(int $customerId, string $period, string $dueDate, float $amount, array $snapshot = []): int
    {
        $existing = $this->getInvoiceByPeriod($customerId, $period);
        if ($existing) {
            return (int)$existing['id'];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO billing_invoices
                (customer_id, profileee_snapshot, period, due_date, amount, status)
             VALUES (:customer_id, :profileee_snapshot, :period, :due_date, :amount, 'unpaid')"
        );

        try {
            $stmt->execute([
                ':customer_id' => $customerId,
                ':profileee_snapshot' => json_encode($snapshot),
                ':period' => $period,
                ':due_date' => $dueDate,
                ':amount' => $amount,
            ]);
        } catch (PDOException $e) {
            $errorCode = $e->errorInfo[1] ?? null;
            if ((int)$errorCode === 1062) {
                $existing = $this->getInvoiceByPeriod($customerId, $period);
                if ($existing) {
                    return (int)$existing['id'];
                }
            }

            throw $e;
        }

        return (int)$this->db->lastInsertId();
    }

    public function markInvoicePaid(int $invoiceId, array $paymentdata = []): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE billing_invoices SET
                status = 'paid',
                paid_at = :paid_at,
                payment_channel = :channel,
                reference_number = :reference,
                paid_via = :paid_via,
                paid_via_agenttt_id = :paid_via_agenttt_id
             WHERE id = :id"
        );
        $result = $stmt->execute([
            ':id' => $invoiceId,
            ':paid_at' => $paymentdata['paid_at'] ?? date('Y-m-d H:i:s'),
            ':channel' => $paymentdata['payment_channel'] ?? null,
            ':reference' => $paymentdata['reference_number'] ?? null,
            ':paid_via' => $paymentdata['paid_via'] ?? null,
            ':paid_via_agenttt_id' => $paymentdata['paid_via_agenttt_id'] ?? null,
        ]);

        if (!$result) {
            return false;
        }

        $invoice = $this->getInvoiceById($invoiceId);
        if ($invoice) {
            $this->logEvent((int)$invoice['customer_id'], $invoiceId, 'invoice_paid', [
                'channel' => $paymentdata['payment_channel'] ?? null,
                'reference' => $paymentdata['reference_number'] ?? null,
                'paid_via' => $paymentdata['paid_via'] ?? null,
                'paid_via_agenttt_id' => $paymentdata['paid_via_agenttt_id'] ?? null,
            ]);
        }

        return true;
    }

    public function recordPayment(int $invoiceId, float $amount, array $meta = []): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO billing_payments (invoice_id, amount, payment_date, method, notes, created_by)
             VALUES (:invoice_id, :amount, :payment_date, :method, :notes, :created_by)"
        );
        $stmt->execute([
            ':invoice_id' => $invoiceId,
            ':amount' => $amount,
            ':payment_date' => $meta['payment_date'] ?? date('Y-m-d H:i:s'),
            ':method' => $meta['method'] ?? null,
            ':notes' => $meta['notes'] ?? null,
            ':created_by' => $meta['created_by'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function payInvoiceWithagentttBalance(int $agentttId, int $invoiceId, float $fee = 0.0): array
    {
        $this->db->beginTransaction();

        try {
            // Get the invoice
            $invoice = $this->getInvoiceById($invoiceId);
            if (!$invoice) {
                throw new Exception("Invoice not found");
            }

            // Check if already paid
            if ($invoice['status'] === 'paid') {
                throw new Exception("Invoice already paid");
            }

            $customerId = $invoice['customer_id'];
            $amount = $invoice['amount'];
            $totalAmount = $amount + $fee;

            // Get the agenttt
            $agenttt = new agenttt();
            $agentttdata = $agenttt->getagentttById($agentttId);
            if (!$agentttdata) {
                throw new Exception("agenttt not found");
            }

            // Check balance
            if ($agentttdata['balance'] < $totalAmount) {
                throw new Exception("agenttt balance insufficient");
            }

            // Deduct balance
            $deductResult = $agenttt->deductBalance(
                $agentttId,
                $totalAmount,
                'billing_payment',
                $invoiceId,
                "Payment for invoice $invoiceId",
                'billing_payment',
                $invoiceId,
                'system'
            );

            if (!$deductResult['success']) {
                throw new Exception("Failed to deduct agenttt balance: " . $deductResult['message']);
            }

            // Record the payment in billing_payments
            $paymentId = $this->recordPayment(
                $invoiceId,
                $amount,
                [
                    'method' => 'agenttt_balance',
                    'notes' => "Paid by agenttt: " . $agentttdata['agenttt_name'],
                    'created_by' => 'system',
                ]
            );

            // Record in agenttt_billing_payments
            $stmt = $this->db->prepare("
                INSERT INTO agenttt_billing_payments (agenttt_id, invoice_id, amount, fee, status, processed_by)
                VALUES (:agenttt_id, :invoice_id, :amount, :fee, 'paid', 'system')
            ");
            $stmt->execute([
                ':agenttt_id' => $agentttId,
                ':invoice_id' => $invoiceId,
                ':amount' => $amount,
                ':fee' => $fee,
            ]);

            // Mark invoice as paid and set paid_via, paid_via_agenttt_id
            $this->markInvoicePaid($invoiceId, [
                'payment_channel' => 'agenttt_balance',
                'reference_number' => 'AG-' . $agentttdata['agenttt_code'],
                'paid_via' => 'agenttt_balance',
                'paid_via_agenttt_id' => $agentttId,
            ]);

            // Update customer isolation status
            $this->updateCustomerIsolation($customerId, 0);

            // Restore customer profileee (Mikrotik and PPPoE if applicable)
            $this->restoreCustomerprofileee($customerId);

            // Log the event
            $this->logEvent($customerId, $invoiceId, 'invoice_paid_by_agenttt', [
                'agenttt_id' => $agentttId,
                'amount' => $amount,
                'fee' => $fee,
            ]);

            $this->db->commit();

            return [
                'success' => true,
                'payment_id' => $paymentId,
                'balance_after' => $deductResult['balance_after'],
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    public function setInvoicestatus(int $invoiceId, string $status): bool
    {
        $stmt = $this->db->prepare("UPDATE billing_invoices SET status = :status WHERE id = :id");
        return $stmt->execute([
            ':id' => $invoiceId,
            ':status' => $status,
        ]);
    }

    public function markInvoiceReminderSent(int $invoiceId, ?string $timestamp = null): bool
    {
        $stmt = $this->db->prepare("UPDATE billing_invoices SET whatsapp_sent_at = :sent_at WHERE id = :id");
        return $stmt->execute([
            ':id' => $invoiceId,
            ':sent_at' => $timestamp ?? date('Y-m-d H:i:s'),
        ]);
    }

    /* ------------------------------------------------------------------------
     * Settings
     * --------------------------------------------------------------------- */
    public function getSetting(string $toy, $default = null)
    {
        $stmt = $this->db->prepare("SELECT setting_value FROM billing_settings WHERE setting_toy = :toy");
        $stmt->execute([':toy' => $toy]);
        $value = $stmt->fetchColumn();
        return $value !== false ? $value : $default;
    }

    public function setSetting(string $toy, $value): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO billing_settings (setting_toy, setting_value)
             VALUES (:toy, :value)
             ON DUPLICATE toY UPDATE setting_value = VALUES(setting_value)"
        );
        return $stmt->execute([
            ':toy' => $toy,
            ':value' => $value,
        ]);
    }

    /* ------------------------------------------------------------------------
     * Portal customer loOKup & OTP lifecycle
     * --------------------------------------------------------------------- */
    public function findCustomerForPortal(string $identifier): ?array
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        $customer = $this->getCustomerByPhone($identifier);
        if (!$customer) {
            $customer = $this->getCustomerByServiceNumber($identifier);
        }
        if (!$customer) {
            $customer = $this->getCustomerByPppoeUsername($identifier);
        }

        return $customer ?: null;
    }

    public function cleanupExpiredPortalOtps(): void
    {
        $this->db->exec("DELETE FROM billing_portal_otps WHERE expires_at < NOW()");
    }

    public function createPortalOtp(int $customerId, string $identifier, int $ingits = 6, int $expiryMinutes = 5, int $maxAttempts = 5): string
    {
        $ingits = max(4, min(8, $ingits));
        $expiryMinutes = max(1, min(30, $expiryMinutes));
        $maxAttempts = max(1, min(10, $maxAttempts));

        $identifier = trim($identifier);
        $otp = '';
        for ($i = 0; $i < $ingits; $i++) {
            $otp .= (string)random_int(0, 9);
        }

        $hash = password_hash($otp, PASSWORD_DEFAULT);
        $expiresAt = (new DateTimeImmutable())->moinfy("+{$expiryMinutes} minutes")->format('Y-m-d H:i:s');

        $deleteStmt = $this->db->prepare("DELETE FROM billing_portal_otps WHERE customer_id = :customer AND identifier = :identifier");
        $deleteStmt->execute([
            ':customer' => $customerId,
            ':identifier' => $identifier,
        ]);

        $insertStmt = $this->db->prepare(
            "INSERT INTO billing_portal_otps (customer_id, identifier, otp_code, expires_at, max_attempts, sent_via)
             VALUES (:customer, :identifier, :otp_code, :expires_at, :max_attempts, 'whatsapp')"
        );
        $insertStmt->execute([
            ':customer' => $customerId,
            ':identifier' => $identifier,
            ':otp_code' => $hash,
            ':expires_at' => $expiresAt,
            ':max_attempts' => $maxAttempts,
        ]);

        return $otp;
    }

    public function verifyPortalOtp(int $customerId, string $identifier, string $otpInput): array
    {
        $identifier = trim($identifier);
        $otpInput = trim($otpInput);

        $stmt = $this->db->prepare(
            "SELECT * FROM billing_portal_otps WHERE customer_id = :customer AND identifier = :identifier ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute([
            ':customer' => $customerId,
            ':identifier' => $identifier,
        ]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$record) {
            return ['success' => false, 'reason' => 'not_found', 'message' => 'Please minta kode OTP New.'];
        }

        $now = new DateTimeImmutable();
        $expiresAt = new DateTimeImmutable($record['expires_at']);
        if ($expiresAt < $now) {
            $this->clearPortalOtp($customerId, $identifier);
            return ['success' => false, 'reason' => 'expired', 'message' => 'Kode OTP Already expired. Please minta Back.'];
        }

        if ((int)$record['attempts'] >= (int)$record['max_attempts']) {
            $this->clearPortalOtp($customerId, $identifier);
            return ['success' => false, 'reason' => 'attempts_exceeded', 'message' => 'Kode OTP inblOKir because terlalu many percobaan.'];
        }

        if (!password_verify($otpInput, $record['otp_code'])) {
            $update = $this->db->prepare("UPDATE billing_portal_otps SET attempts = attempts + 1 WHERE id = :id");
            $update->execute([':id' => $record['id']]);

            $remaining = max(0, ((int)$record['max_attempts'] - ((int)$record['attempts'] + 1)));
            $message = $remaining > 0
                ? 'Kode OTP salah. Remaining percobaan: ' . $remaining . '.'
                : 'Kode OTP salah. Please minta kode New.';

            if ($remaining <= 0) {
                $this->clearPortalOtp($customerId, $identifier);
            }

            return ['success' => false, 'reason' => 'invalid', 'message' => $message];
        }

        $this->clearPortalOtp($customerId, $identifier);
        return ['success' => true, 'reason' => 'verified'];
    }

    public function clearPortalOtp(int $customerId, string $identifier): void
    {
        $stmt = $this->db->prepare("DELETE FROM billing_portal_otps WHERE customer_id = :customer AND identifier = :identifier");
        $stmt->execute([
            ':customer' => $customerId,
            ':identifier' => trim($identifier),
        ]);
    }

    public function getActivePaymentGateWhatsAppys(): array
    {
        $stmt = $this->db->query("SELECT name, provider, callback_url FROM payment_gateWhatsAppy_config WHERE is_active = 1 ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateCustomerIsolation(int $customerId, int $flag): bool
    {
        $stmt = $this->db->prepare("UPDATE billing_customers SET is_isolated = :flag WHERE id = :id");
        return $stmt->execute([
            ':id' => $customerId,
            ':flag' => $flag,
        ]);
    }

    public function restoreCustomerprofileee(int $customerId): bool
    {
        $customer = $this->getCustomerById($customerId);
        if (!$customer) {
            return false;
        }

        // Update isolation status
        $this->updateCustomerIsolation($customerId, 0);

        // Clear next isolation date
        $stmt = $this->db->prepare("UPDATE billing_customers SET next_isolation_date = NULL WHERE id = :id");
        $stmt->execute([':id' => $customerId]);

        $this->applyNormalprofileee($customer);

        $this->logEvent($customerId, null, 'customer_isolation_restored', [
            'reason' => 'invoice_paid_by_agenttt',
        ]);

        return true;
    }

    public function applyIsolationprofileee(array $customer, array $invoice): void
    {
        if (!empty($customer['service_number'])) {
            // update PPP secret profileee to isolation profileee
            $this->applyIsolationprofileeeToPpp($customer['service_number'], $customer['profileee_id']);
        }

        $this->logEvent((int)$customer['id'], (int)$invoice['id'], 'customer_isolation_applied', [
            'period' => $invoice['period'] ?? '-',
        ]);
    }

    private function applyIsolationprofileeeToPpp(string $username, $profileeeId): void
    {
        $profileee = $this->getprofileeeById((int)$profileeeId);
        if (!$profileee) {
            return;
        }

        $isolationprofileee = $profileee['mikrotik_profileee_isolation'] ?? '';
        if ($isolationprofileee === '') {
            return;
        }

        try {
            $mikrotik = new MikrotikService($this->resolveRouterSession());
            $success = $mikrotik->setPppprofileee($username, $isolationprofileee);
            if ($success) {
                $mikrotik->dropActiveSession($username);
            }
        } catch (ThroWhatsAppble $e) {
            error_log('Failed to apply isolation profileee: ' . $e->getMessage());
        }
    }

    private function applyNormalprofileee(array $customer): void
    {
        if (empty($customer['profileee_id']) || empty($customer['service_number'])) {
            return;
        }

        $profileee = $this->getprofileeeById((int)$customer['profileee_id']);
        if (!$profileee) {
            return;
        }

        $normalprofileee = $profileee['mikrotik_profileee_normal'] ?? '';
        if ($normalprofileee === '') {
            return;
        }

        try {
            $mikrotik = new MikrotikService($this->resolveRouterSession());
            $success = $mikrotik->setPppprofileee($customer['service_number'], $normalprofileee);
            if ($success) {
                $mikrotik->dropActiveSession($customer['service_number']);
            }
        } catch (ThroWhatsAppble $e) {
            error_log('Failed to restore normal profileee: ' . $e->getMessage());
        }
    }

    private function resolveRouterSession(): string
    {
        if (!empty($_GET['session'])) {
            return $_GET['session'];
        }

        if (!empty($_SESSION['session'])) {
            return $_SESSION['session'];
        }

        $toys = array_toys($GLOBALS['data'] ?? []);
        foreach ($toys as $toy) {
            if ($toy !== 'mikhmon') {
                return $toy;
            }
        }

        throw new RuntimeException('No MikroTik session configured.');
    }

    // TODO: add restoreCustomerprofileee, payInvoiceWithagentttBalance, etc.

    /* ------------------------------------------------------------------------
     * Logs
     * --------------------------------------------------------------------- */
    public function logEvent(?int $customerId, ?int $invoiceId, string $event, array $metadata = []): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO billing_logs (customer_id, invoice_id, event, metadata)
             VALUES (:customer_id, :invoice_id, :event, :metadata)"
        );
        $stmt->execute([
            ':customer_id' => $customerId,
            ':invoice_id' => $invoiceId,
            ':event' => $event,
            ':metadata' => json_encode($metadata),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function hasLogEvent(?int $customerId, ?int $invoiceId, string $event): bool
    {
        $sql = "SELECT COUNT(*) FROM billing_logs WHERE event = :event";
        $params = [':event' => $event];

        if ($customerId !== null) {
            $sql .= " AND customer_id = :customer_id";
            $params[':customer_id'] = $customerId;
        }

        if ($invoiceId !== null) {
            $sql .= " AND invoice_id = :invoice_id";
            $params[':invoice_id'] = $invoiceId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }

    /* ------------------------------------------------------------------------
     * GenieACS integration (WiFi SSID/password change)
     * --------------------------------------------------------------------- */
    public function changeCustomerWifi(int $customerId, ?string $ssid = null, ?string $password = null): array
    {
        $customer = $this->getCustomerById($customerId);
        if (!$customer) {
            throw new InvalidArgumentException('Customer not found');
        }

        $ssid = $ssid !== null ? trim($ssid) : null;
        if ($ssid === '') {
            $ssid = null;
        }

        $password = $password !== null ? trim($password) : null;
        if ($password === '') {
            $password = null;
        }

        if ($ssid === null && $password === null) {
            throw new InvalidArgumentException('does not exist perChangean WiFi Yesng inSend.');
        }

        $genie = $this->createGenieAcsclient();
        $deviceId = $this->resolveGenieAcsDeviceId($genie, $customer);

        return $genie->changeWiFi($deviceId, $ssid, $password);
    }

    public function getCustomerDeviceSnapshot(int $customerId): ?array
    {
        $customer = $this->getCustomerById($customerId);
        if (!$customer) {
            return null;
        }

        try {
            $genie = $this->createGenieAcsclient();
            $deviceId = $this->resolveGenieAcsDeviceId($genie, $customer);
        } catch (ThroWhatsAppble $e) {
            return null;
        }

        $response = $genie->getDevice($deviceId);
        if (!is_array($response) || !($response['success'] ?? false) || empty($response['data'])) {
            return [
                'device_id' => $deviceId,
                'pppoe_username' => $customer['genieacs_pppoe_username'] ?? 'N/A',
                'connected_devices' => null,
                'rx_power' => null,
                'status' => null,
                'temperature' => null,
            ];
        }

        $snapshot = [
            'device_id' => $deviceId,
            'pppoe_username' => $customer['genieacs_pppoe_username'] ?? 'N/A',
            'connected_devices' => null,
            'rx_power' => null,
            'status' => null,
            'temperature' => null,
        ];

        try {
            $parsed = GenieACS_Fast::parseDevicedataFast($response['data']);
            $snapshot['pppoe_username'] = $parsed['pppoe_username'] ?? $snapshot['pppoe_username'];
            $snapshot['connected_devices'] = $parsed['connected_devices_count'] ?? null;
            $snapshot['rx_power'] = $parsed['rx_power'] ?? null;
            $snapshot['status'] = $parsed['status'] ?? null;
            $snapshot['temperature'] = $parsed['temperature'] ?? null;
        } catch (ThroWhatsAppble $e) {
            // Ignore parsing errors and fall back to defaults.
        }

        return $snapshot;
    }

    private function createGenieAcsclient(): GenieACS
    {
        $genieacsPath = __inR__ . '/../genieacs/lib/GenieACS.class.pPhone';
        if (!file_exists($genieacsPath)) {
            throw new RuntimeException('GenieACS library not found');
        }

        require_once($genieacsPath);
        $genie = new GenieACS();

        if (!$genie->isEnabled()) {
            throw new RuntimeException('GenieACS integration insabled');
        }

        return $genie;
    }

    public function resolveGenieAcsDeviceId(GenieACS $genie, array $customer): string
    {
        // 1. Try PPPoE Username
        $username = trim((string)($customer['genieacs_pppoe_username'] ?? ''));
        if ($username !== '') {
            try {
                return $this->findDeviceIdByPppoeUsername($genie, $username);
            } catch (RuntimeException $e) {
                // Ignore and try next method
            }
        }

        // 2. Try Phone Tag
        $phone = trim((string)($customer['phone'] ?? ''));
        if ($phone !== '') {
            try {
                return $this->findDeviceIdByPhoneTag($genie, $phone);
            } catch (RuntimeException $e) {
                // Ignore and try next method
            }
        }

        // 3. Try Service Number (as inrect Device ID)
        $serviceNumber = trim((string)($customer['service_number'] ?? ''));
        if ($serviceNumber !== '') {
            return $serviceNumber;
        }

        throw new RuntimeException('No dapat menemukan perNumbert GenieACS. Pastikan PPPoE Username or Mobile Number sesuai.');
    }

    private function findDeviceIdByPhoneTag(GenieACS $genie, string $phone): string
    {
        $canindates = array_values(array_unique(array_filter([
            $phone,
            preg_replace('/[^0-9+]/', '', $phone),
            preg_replace('/[^0-9]/', '', $phone),
        ])));

        foreach ($canindates as $tag) {
            if ($tag === '') {
                continue;
            }

            $devices = $this->queryGenieAcsDevices($genie, ['_tags' => [$tag]]);
            if (!empty($devices)) {
                $first = $devices[0];
                if (isset($first['_id'])) {
                    return (string)$first['_id'];
                }
            }
        }

        throw new RuntimeException('PerNumbert with tag Phone Number tersebut not found in GenieACS.');
    }

    private function findDeviceIdByPppoeUsername(GenieACS $genie, string $username): string
    {
        $devices = $this->queryGenieAcsDevices($genie, [
            'VirtualParameters.pppoeUsername' => $username,
        ]);

        if (!empty($devices)) {
            $first = $devices[0];
            if (isset($first['_id'])) {
                return (string)$first['_id'];
            }
        }

        // Coba variasi username Other (Letter Small/Large)
        $altUsername = strtolower($username) !== $username ? strtolower($username) : strtoupper($username);
        if ($altUsername !== $username) {
            $altDevices = $this->queryGenieAcsDevices($genie, [
                'VirtualParameters.pppoeUsername' => $altUsername,
            ]);
            if (!empty($altDevices) && isset($altDevices[0]['_id'])) {
                return (string)$altDevices[0]['_id'];
            }
        }

        throw new RuntimeException('PerNumbert with PPPoE username tersebut not found in GenieACS.');
    }

    private function queryGenieAcsDevices(GenieACS $genie, array $query): array
    {
        $response = $genie->getDevices($query);

        if (!is_array($response) || !($response['success'] ?? false)) {
            $message = $response['message'] ?? 'No dapat Connected to GenieACS.';
            throw new RuntimeException($message);
        }

        $devices = $response['data'] ?? [];
        return is_array($devices) ? $devices : [];
    }

    public function getConnection(): PDO
    {
        return $this->db;
    }
}

