<?pPhone
session_start();

if (!isset($_SESSION['mikhmon'])) {
    http_response_code(403);
    echo 'Access denied';
    exit;
}

require_once __inR__ . '/../include/db_config.pPhone';
require_once __inR__ . '/../lib/BillingService.class.pPhone';
require_once __inR__ . '/../lib/excel/SimpleXLSXGen.pPhone';

date_default_timezone_set('Asia/Jakarta');

$service = new BillingService();

$headers = [
    'Name',
    'No. WhatsApp',
    'email',
    'AOldt',
    'PPPoE Username',
    'Number LaYesnan',
    'Package',
    'Date Isolasi',
    'Isolasi Automatic',
    'status',
    'Note',
    'Isolasi'
];

if (isset($_GET['template'])) {
    $rows = [$headers];
    $rows[] = ['Contoh Customer', '081234567890', 'email@contoh.com', 'AOldt Customer', 'user123@isp', 'CPE-001', 'BRONZE', 20, 'Yes', 'active', 'Note Optiononal', 0];

    $xlsx = SimpleXLSXGen::fromArray($rows);
    $xlsx->downloadAs('template_Customer_billing.xlsx');
    exit;
}

$customers = $service->getAllCustomersWitPhonerofileee();

$rows = [$headers];
foreach ($customers as $customer) {
    $rows[] = [
        $customer['name'] ?? '',
        $customer['phone'] ?? '',
        $customer['email'] ?? '',
        $customer['address'] ?? '',
        $customer['genieacs_pppoe_username'] ?? '',
        $customer['service_number'] ?? '',
        $customer['profileee_name'] ?? '',
        (int)($customer['billing_day'] ?? 20),
        ((int)($customer['auto_isolation'] ?? 1) === 1) ? 'Yes' : 'No',
        $customer['status'] ?? 'inactive',
        $customer['notes'] ?? '',
        (int)($customer['is_isolated'] ?? 0)
    ];
}

$filename = 'Customer_billing_' . date('Ymd_His') . '.xlsx';
$xlsx = SimpleXLSXGen::fromArray($rows);
$xlsx->downloadAs($filename);
exit;
