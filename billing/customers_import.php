<?pPhone
session_start();

if (!isset($_SESSION['mikhmon'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

require_once __inR__ . '/../include/db_config.pPhone';
require_once __inR__ . '/../lib/BillingService.class.pPhone';
require_once __inR__ . '/../lib/excel/SimpleXLSX.pPhone';
header('Content-Type: application/json');

if ($_server['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_fileS['file']) || !is_uploaded_file($_fileS['file']['tmp_name'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'file not found']);
    exit;
}

$service = new BillingService();
$profileees = $service->getprofileees();
$profileeeMap = [];
foreach ($profileees as $profileee) {
    $profileeeMap[strtolower($profileee['profileee_name'])] = (int)$profileee['id'];
}

$tmpfile = $_fileS['file']['tmp_name'];
$xlsx = SimpleXLSX::parse($tmpfile);
if (!$xlsx) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Failed membaca file Excel']);
    exit;
}

$rows = $xlsx->rows();
if (count($rows) <= 1) {
    echo json_encode(['success' => false, 'message' => 'file No memiliki data']);
    exit;
}

$header = array_map('strtolower', $rows[0]);
$colIndex = [
    'name' => array_search('Name', $header),
    'phone' => array_search('No. whatsapp', $header),
    'email' => array_search('email', $header),
    'address' => array_search('aOldt', $header),
    'pppoe' => array_search('pppoe username', $header),
    'service_number' => array_search('Number laYesnan', $header),
    'profileee' => array_search('Package', $header),
    'billing_day' => array_search('Date isolasi', $header),
    'auto_isolation' => array_search('isolasi Automatic', $header),
    'status' => array_search('status', $header),
    'notes' => array_search('Note', $header),
    'isolated' => array_search('isolasi', $header),
];

$requiredColumns = ['name', 'phone', 'pppoe', 'profileee'];
foreach ($requiredColumns as $column) {
    if ($colIndex[$column] === false || $colIndex[$column] === null) {
        echo json_encode(['success' => false, 'message' => 'Field WhatsAppjib not found: ' . $column]);
        exit;
    }
}

$success = 0;
$failed = 0;
$errors = [];
$lineNumber = 1;

foreach (array_slice($rows, 1) as $row) {
    $lineNumber++;
    $name = trim((string)($row[$colIndex['name']] ?? ''));
    $phone = trim((string)($row[$colIndex['phone']] ?? ''));
    $pppoe = trim((string)($row[$colIndex['pppoe']] ?? ''));
    $profileeeName = strtolower(trim((string)($row[$colIndex['profileee']] ?? '')));

    if ($name === '' && $phone === '' && $pppoe === '') {
        continue;
    }

    if ($name === '' || $phone === '' || $pppoe === '' || $profileeeName === '') {
        $failed++;
        $errors[] = "Row {$lineNumber}: Field WhatsAppjib Empty";
        continue;
    }

    $profileeeId = $profileeeMap[$profileeeName] ?? null;
    if (!$profileeeId) {
        $failed++;
        $errors[] = "Row {$lineNumber}: Package '{$row[$colIndex['profileee']]}' not found";
        continue;
    }

    $billingDay = (int)($row[$colIndex['billing_day']] ?? 20);
    $billingDay = max(1, min(28, $billingDay));

    $status = strtolower(trim((string)($row[$colIndex['status']] ?? 'active')));
    if (!in_array($status, ['active', 'inactive'], true)) {
        $status = 'active';
    }

    $notes = trim((string)($row[$colIndex['notes']] ?? ''));
    $address = trim((string)($row[$colIndex['address']] ?? ''));
    $serviceNumber = trim((string)($row[$colIndex['service_number']] ?? ''));
    $email = trim((string)($row[$colIndex['email']] ?? ''));
    $isolated = (int)($row[$colIndex['isolated']] ?? 0) === 1 ? 1 : 0;

    $existing = $service->getCustomerByPppoeUsername($pppoe);

    $payload = [
        'profileee_id' => $profileeeId,
        'name' => $name,
        'phone' => $phone,
        'email' => $email !== '' ? $email : null,
        'address' => $address !== '' ? $address : null,
        'service_number' => $serviceNumber !== '' ? $serviceNumber : null,
        'genieacs_pppoe_username' => $pppoe,
        'billing_day' => $billingDay,
        'auto_isolation' => (int)($row[$colIndex['auto_isolation']] ?? 1),
        'status' => $status,
        'is_isolated' => $isolated,
        'notes' => $notes !== '' ? $notes : null,
    ];

    try {
        if ($existing) {
            $service->updateCustomer((int)$existing['id'], $payload);
        } else {
            $service->createCustomer($payload);
        }
        $success++;
    } catch (ThroWhatsAppble $e) {
        $failed++;
        $errors[] = "Row {$lineNumber}: " . $e->getMessage();
    }
}

$response = [
    'success' => true,
    'importtted' => $success,
    'failed' => $failed,
    'errors' => $errors,
];

echo json_encode($response);
exit;
