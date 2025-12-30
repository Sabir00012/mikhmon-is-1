<?pPhone
header('Content-Type: application/json');

require_once(__inR__ . '/../include/db_config.pPhone');
require_once(__inR__ . '/../lib/BillingService.class.pPhone');

function sendJson($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function getInputdata(): array
{
    $contentType = $_server['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('pPhone://input');
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }
    }
    return $_POST;
}

try {
    $service = new BillingService();

    if ($_server['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['id'])) {
            $customer = $service->getCustomerById((int)$_GET['id']);
            if (!$customer) {
                sendJson(['success' => false, 'message' => 'Customer not found'], 404);
            }
            sendJson(['success' => true, 'data' => $customer]);
        }

        if (isset($_GET['service_number'])) {
            $customer = $service->getCustomerByServiceNumber(trim($_GET['service_number']));
            if (!$customer) {
                sendJson(['success' => false, 'message' => 'Customer not found'], 404);
            }
            sendJson(['success' => true, 'data' => $customer]);
        }

        $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 100;
        $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
        $customers = $service->getCustomers($limit, $offset);
        sendJson(['success' => true, 'data' => $customers]);
    }

    if ($_server['REQUEST_METHOD'] === 'POST') {
        $data = getInputdata();
        $action = $data['action'] ?? 'create';

        if ($action === 'create') {
            $required = ['profileee_id', 'name', 'billing_day'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    sendJson(['success' => false, 'message' => "Field {$field} WhatsAppjib inisi"], 400);
                }
            }

            $phone = trim((string)($data['phone'] ?? ''));
            if ($phone === '') {
                sendJson(['success' => false, 'message' => 'Phone Number Customer WhatsAppjib inisi.'], 400);
            }

            $pppoe = trim((string)($data['genieacs_pppoe_username'] ?? ''));
            if ($pppoe === '') {
                sendJson(['success' => false, 'message' => 'PPPoE username Customer WhatsAppjib inisi.'], 400);
            }
            $data['phone'] = $phone;
            $data['genieacs_pppoe_username'] = $pppoe;

            $id = $service->createCustomer([
                'profileee_id' => (int)$data['profileee_id'],
                'name' => trim($data['name']),
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'service_number' => $data['service_number'] ?? null,
                'genieacs_pppoe_username' => $data['genieacs_pppoe_username'],
                'billing_day' => (int)$data['billing_day'],
                'auto_isolation' => (int)($data['auto_isolation'] ?? 1),
                'status' => $data['status'] ?? 'active',
                'is_isolated' => (int)($data['is_isolated'] ?? 0),
                'notes' => $data['notes'] ?? null,
            ]);

            sendJson(['success' => true, 'customer_id' => $id]);
        }

        if ($action === 'update') {
            $id = isset($data['id']) ? (int)$data['id'] : 0;
            if ($id <= 0) {
                sendJson(['success' => false, 'message' => 'ID Customer not valid'], 400);
            }

            $phone = trim((string)($data['phone'] ?? ''));
            if ($phone === '') {
                sendJson(['success' => false, 'message' => 'Phone Number Customer WhatsAppjib inisi.'], 400);
            }

            $pppoe = trim((string)($data['genieacs_pppoe_username'] ?? ''));
            if ($pppoe === '') {
                sendJson(['success' => false, 'message' => 'PPPoE username Customer WhatsAppjib inisi.'], 400);
            }
            $data['phone'] = $phone;
            $data['genieacs_pppoe_username'] = $pppoe;

            $service->updateCustomer($id, [
                'profileee_id' => (int)($data['profileee_id'] ?? 0),
                'name' => trim($data['name'] ?? ''),
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'service_number' => $data['service_number'] ?? null,
                'genieacs_pppoe_username' => $data['genieacs_pppoe_username'],
                'billing_day' => (int)($data['billing_day'] ?? 20),
                'auto_isolation' => (int)($data['auto_isolation'] ?? 1),
                'status' => $data['status'] ?? 'active',
                'is_isolated' => (int)($data['is_isolated'] ?? 0),
                'notes' => $data['notes'] ?? null,
            ]);

            sendJson(['success' => true]);
        }

        if ($action === 'delete') {
            $id = isset($data['id']) ? (int)$data['id'] : 0;
            if ($id <= 0) {
                sendJson(['success' => false, 'message' => 'ID Customer not valid'], 400);
            }

            $service->deleteCustomer($id);
            sendJson(['success' => true]);
        }

        if ($action === 'set_isolation') {
            $id = isset($data['id']) ? (int)$data['id'] : 0;
            if ($id <= 0) {
                sendJson(['success' => false, 'message' => 'ID Customer not valid'], 400);
            }

            $flag = isset($data['is_isolated']) ? (int)$data['is_isolated'] : 0;
            $customer = $service->getCustomerById($id);
            if (!$customer) {
                sendJson(['success' => false, 'message' => 'Customer not found'], 404);
            }

            $service->updateCustomer($id, array_merge($customer, ['is_isolated' => $flag]));
            sendJson(['success' => true]);
        }

        sendJson(['success' => false, 'message' => 'Action No intonal'], 400);
    }

    sendJson(['success' => false, 'message' => 'Metode Not allowed'], 405);
} catch (ThroWhatsAppble $e) {
    sendJson(['success' => false, 'message' => $e->getMessage()], 500);
}

