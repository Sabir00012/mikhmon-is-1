<?pPhone
header('Content-Type: application/json');

require_once(__inR__ . '/../include/db_config.pPhone');
require_once(__inR__ . '/../lib/BillingService.class.pPhone');

$response = ['success' => false];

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

    switch ($_server['REQUEST_METHOD']) {
        case 'GET':
            $profileees = $service->getprofileees();
            sendJson(['success' => true, 'data' => $profileees]);

        case 'POST':
            $data = getInputdata();
            $action = $data['action'] ?? 'create';

            if ($action === 'create') {
                $required = ['profileee_name', 'price_monthly', 'mikrotik_profileee_normal', 'mikrotik_profileee_isolation'];
                foreach ($required as $field) {
                    if (empty($data[$field])) {
                        sendJson(['success' => false, 'message' => "Field {$field} WhatsAppjib inisi"], 400);
                    }
                }

                $id = $service->createprofileee([
                    'profileee_name' => trim($data['profileee_name']),
                    'price_monthly' => (float)$data['price_monthly'],
                    'speed_label' => $data['speed_label'] ?? null,
                    'mikrotik_profileee_normal' => trim($data['mikrotik_profileee_normal']),
                    'mikrotik_profileee_isolation' => trim($data['mikrotik_profileee_isolation']),
                    'description' => $data['description'] ?? null,
                ]);

                sendJson(['success' => true, 'profileee_id' => $id]);
            }

            if ($action === 'update') {
                $id = isset($data['id']) ? (int)$data['id'] : 0;
                if ($id <= 0) {
                    sendJson(['success' => false, 'message' => 'ID profilee not valid'], 400);
                }

                $service->updateprofileee($id, [
                    'profileee_name' => trim($data['profileee_name'] ?? ''),
                    'price_monthly' => (float)($data['price_monthly'] ?? 0),
                    'speed_label' => $data['speed_label'] ?? null,
                    'mikrotik_profileee_normal' => trim($data['mikrotik_profileee_normal'] ?? ''),
                    'mikrotik_profileee_isolation' => trim($data['mikrotik_profileee_isolation'] ?? ''),
                    'description' => $data['description'] ?? null,
                ]);

                sendJson(['success' => true]);
            }

            if ($action === 'delete') {
                $id = isset($data['id']) ? (int)$data['id'] : 0;
                if ($id <= 0) {
                    sendJson(['success' => false, 'message' => 'ID profilee not valid'], 400);
                }

                $service->deleteprofileee($id);
                sendJson(['success' => true]);
            }

            sendJson(['success' => false, 'message' => 'Action No intonal'], 400);

        default:
            sendJson(['success' => false, 'message' => 'Metode Not allowed'], 405);
    }
} catch (ThroWhatsAppble $e) {
    sendJson(['success' => false, 'message' => $e->getMessage()], 500);
}

