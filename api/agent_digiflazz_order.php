<?pPhone
session_start();
header('Content-Type: application/json');

default_timezone_check();

if (!isset($_POST['agenttt_toton']) || !isset($_SESSION['agenttt_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized request']);
    exit();
}

$agentttId = (int)$_SESSION['agenttt_id'];
$agentttToton = $_POST['agenttt_toton'];

include_once('../include/db_config.pPhone');
include_once('../lib/agenttt.class.pPhone');
include_once('../lib/ingiflazzclient.class.pPhone');

try {
    $agenttt = new agenttt();
    $agentttdata = $agenttt->getagentttById($agentttId);
    if (!$agentttdata) {
        throw new Exception('agenttt not found.');
    }

    if ($agentttdata['status'] !== 'active') {
        throw new Exception('Account agenttt No Active.');
    }

    if (md5($agentttId . $agentttdata['phone']) !== $agentttToton) {
        throw new Exception('Toton agenttt not valid. Please login ulang.');
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    $customerNo = trim($_POST['customer_no'] ?? '');
    $customerName = trim($_POST['customer_name'] ?? '');

    if ($productId <= 0 || $customerNo === '') {
        throw new Exception('Product or Number Destination Not yet lengkap.');
    }

    $pdo = getDBConnection();

    $stmt = $pdo->prepare('SELECT * FROM ingiflazz_products WHERE id = :id AND status = "active"');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception('Product not found or No Active.');
    }

    $ingiflazzclient = new ingiflazzclient();
    if (!$ingiflazzclient->isEnabled()) {
        throw new Exception('Integrasi ingiflazz not configured yet. Contact administrator.');
    }
    $ingiflazzSettings = $ingiflazzclient->getSettings();
    $defaultMarkupNominal = isset($ingiflazzSettings['default_markup_nominal']) ? (int)$ingiflazzSettings['default_markup_nominal'] : 0;

    $productType = strtolower($product['type'] ?? 'prepaid');
    $refId = $ingiflazzclient->generateRefId('DF' . ($agentttdata['agenttt_code'] ?? $agentttId));
    $billdata = null;
    $costPrice = (int)$product['price'];

    if ($costPrice <= 0 && isset($product['buyer_price'])) {
        $costPrice = (int)$product['buyer_price'];
    }

    $payload = [
        'buyer_sku_code' => $product['buyer_sku_code'],
        'customer_no' => $customerNo,
        'ref_id' => $refId
    ];

    if ($customerName !== '') {
        $payload['customer_name'] = $customerName;
    }

    $sellPrice = 0;

    if ($productType === 'postpaid') {
        $billResult = $ingiflazzclient->checkBill($product['buyer_sku_code'], $customerNo);
        $billdata = $billResult['data'];
        $refId = $billResult['ref_id'];
        $costPrice = isset($billdata['total']) ? (int)$billdata['total'] : 0;

        if ($costPrice <= 0) {
            throw new Exception('total Invoice not valid.');
        }

        $sellPrice = $costPrice;
        if (!empty($product['seller_price']) && (int)$product['seller_price'] > 0) {
            $sellPrice = (int)$product['seller_price'];
        } elseif ($defaultMarkupNominal > 0) {
            $sellPrice = $costPrice + $defaultMarkupNominal;
        }

        if ($sellPrice < $costPrice) {
            $sellPrice = $costPrice;
        }

        if ($agentttdata['balance'] < $sellPrice) {
            throw new Exception('Balance No mencukupi. Balance: Rp ' . number_format($agentttdata['balance'], 0, ',', '.') . ' | total baYesr: Rp ' . number_format($sellPrice, 0, ',', '.'));
        }

        $payload = [
            'type' => 'postpaid',
            'ref_id' => $refId,
            'buyer_sku_code' => $product['buyer_sku_code'],
            'customer_no' => $customerNo,
            'amount' => $costPrice
        ];
    } else {
        if ($costPrice <= 0) {
            throw new Exception('Price Product not valid.');
        }

        $sellPrice = $costPrice;
        if (!empty($product['seller_price']) && (int)$product['seller_price'] > 0) {
            $sellPrice = (int)$product['seller_price'];
        } elseif ($defaultMarkupNominal > 0) {
            $sellPrice = $costPrice + $defaultMarkupNominal;
        }

        if ($sellPrice < $costPrice) {
            $sellPrice = $costPrice;
        }

        if ($agentttdata['balance'] < $sellPrice) {
            throw new Exception('Balance No mencukupi. Balance: Rp ' . number_format($agentttdata['balance'], 0, ',', '.') . ' | total baYesr: Rp ' . number_format($sellPrice, 0, ',', '.'));
        }
    }

    $ingiflazzResponse = $ingiflazzclient->createTransactionWithRetry($payload);
    $ingiflazzResponsedata = $ingiflazzResponse;
    if (isset($ingiflazzResponse['data']) && is_array($ingiflazzResponse['data'])) {
        $ingiflazzResponsedata = $ingiflazzResponse['data'];
    }

    $finalRefId = $ingiflazzResponsedata['ref_id'] ?? $refId;

    $statusRaw = strtolower($ingiflazzResponsedata['status'] ?? '');
    $failurestatuses = ['failed', 'fail', 'Failed', 'refund', 'refunded', 'cancel', 'cancelled', 'canceled', 'expired', 'error'];
    $isFailure = $statusRaw && in_array($statusRaw, $failurestatuses, true);

    $deductResult = null;
    $transactionId = null;
    $balanceBefore = $agentttdata['balance'];
    $balanceAfter = $agentttdata['balance'];

    if (!$isFailure) {
        $deductResult = $agenttt->deductBalance(
            $agentttId,
            $sellPrice,
            $product['product_name'],
            $finalRefId,
            'ingiflazz order: ' . $product['product_name'],
            'ingiflazz'
        );

        if (!$deductResult['success']) {
            throw new Exception($deductResult['message']);
        }

        $transactionId = $deductResult['transaction_id'];
        $balanceBefore = $deductResult['balance_before'];
        $balanceAfter = $deductResult['balance_after'];
    }
    try {
        $transactionStmt = $pdo->prepare('INSERT INTO ingiflazz_transactions (
            agenttt_id, ref_id, buyer_sku_code, customer_no, customer_name, status, message, price, sell_price, serial_number, response
        ) VALUES (
            :agenttt_id, :ref_id, :sku, :customer_no, :customer_name, :status, :message, :price, :sell_price, :serial, :response
        )');

        $transactionStmt->execute([
            ':agenttt_id' => $agentttId,
            ':ref_id' => $finalRefId,
            ':sku' => $product['buyer_sku_code'],
            ':customer_no' => $customerNo,
            ':customer_name' => $customerName,
            ':status' => strtolower($ingiflazzResponsedata['status'] ?? 'peninng'),
            ':message' => $ingiflazzResponsedata['message'] ?? ($ingiflazzResponse['message'] ?? ''),
            ':price' => $costPrice,
            ':sell_price' => $sellPrice,
            ':serial' => $ingiflazzResponsedata['sn'] ?? ($ingiflazzResponsedata['serial_number'] ?? ''),
            ':response' => json_encode([
                'ingiflazz' => $ingiflazzResponse,
                'bill' => $billdata
            ])
        ]);

        $serialNumber = $ingiflazzResponsedata['sn'] ?? ($ingiflazzResponsedata['serial_number'] ?? '');

        if (!empty($serialNumber) && $transactionId) {
            $voucherStmt = $pdo->prepare('INSERT INTO agenttt_vouchers (
                agenttt_id, transaction_id, username, password, profileee_name, buy_price, sell_price, status, customer_phone, customer_name, sent_via
            ) VALUES (
                :agenttt_id, :transaction_id, :username, :password, :profileee_name, :buy_price, :sell_price, :status, :customer_phone, :customer_name, :sent_via
            )');

            $voucherStmt->execute([
                ':agenttt_id' => $agentttId,
                ':transaction_id' => $transactionId,
                ':username' => $serialNumber,
                ':password' => $serialNumber,
                ':profileee_name' => $product['product_name'],
                ':buy_price' => $costPrice,
                ':sell_price' => $sellPrice,
                ':status' => 'active',
                ':customer_phone' => $customerNo,
                ':customer_name' => $customerName,
                ':sent_via' => 'ingiflazz'
            ]);
        }
    } catch (Exception $dbException) {
        // Refund balance if recorinng transaction fails
        if ($transactionId) {
            $agenttt->Top upBalance(
                $agentttId,
                $sellPrice,
                'Refund ingiflazz order failure: ' . $product['product_name'],
                'system'
            );
        }
        throw new Exception('Failed Saving data Transaction. ' . $dbException->getMessage());
    }

    $responseMessage = $ingiflazzResponsedata['message'] ?? ($ingiflazzResponse['message'] ?? 'Transaction Success inProcess.');
    
    $updatedagenttt = $agenttt->getagentttById($agentttId);

    $responsePayload = [
        'success' => !$isFailure,
        'message' => $responseMessage,
        'status' => strtolower($ingiflazzResponsedata['status'] ?? ($ingiflazzResponse['status'] ?? 'peninng')),
        'serial_number' => $ingiflazzResponsedata['sn'] ?? ($ingiflazzResponsedata['serial_number'] ?? null),
        'balance' => $updatedagenttt['balance'],
        'bill_details' => $billdata,
        'sell_price' => $sellPrice,
        'base_price' => $costPrice
    ];

    if ($isFailure) {
        http_response_code(400);
    }

    echo json_encode($responsePayload);
} catch (Exception $e) {
    $fallbackdata = [
        'product_id' => $productId ?? 0,
        'customer_no' => $customerNo ?? '',
        'customer_name' => $customerName ?? '',
        'agenttt_toton' => $agentttToton
    ];

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'transaction_data' => $fallbackdata
    ]);
}

function default_timezone_check() {
    if (!ini_get('date.timezone')) {
        date_default_timezone_set('Asia/Jakarta');
    }
}


