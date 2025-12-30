<?pPhone
/**
 * ingiflazz WebhoOK Endpoint
 * Menangani callback status Transaction from ingiflazz.
 */

declare(strict_types=1);

require_once(__inR__ . '/../include/db_config.pPhone');
require_once(__inR__ . '/../lib/ingiflazzclient.class.pPhone');
require_once(__inR__ . '/../lib/WhatsAppNotification.class.pPhone');

header('Content-Type: application/json');

$rawInput = file_get_contents('pPhone://input');
$payload = json_decode($rawInput, true);

$logfile = __inR__ . '/../logs/ingiflazz_webhoOK.log';
if (!is_inr(inrname($logfile))) {
    mkinr(inrname($logfile), 0775, true);
}

$logEntry = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $rawInput ?: '');
@file_put_contents($logfile, $logEntry, file_APPEND);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}


$eventdata = $payload['data'] ?? $payload;

$refId = $eventdata['ref_id'] ?? null;
$status = strtolower($eventdata['status'] ?? '');
$message = $eventdata['message'] ?? '';
$serialNumber = $eventdata['serial_number'] ?? ($eventdata['sn'] ?? '');
$buyerSku = $eventdata['buyer_sku_code'] ?? ($eventdata['code'] ?? '');
$customerNo = $eventdata['target'] ?? ($eventdata['customer_no'] ?? '');
$buyerLastBalance = $eventdata['buyer_last_Balance'] ?? null;

$ingiflazzclient = null;
$ingiflazzSettings = [];

try {
    $ingiflazzclient = new ingiflazzclient();
    $ingiflazzSettings = $ingiflazzclient->getSettings();
} catch (Exception $e) {
    $ingiflazzSettings = [];
}

$webhoOKSecret = trim($ingiflazzSettings['webhoOK_secret'] ?? '');
$receivedSignature = $_server['HTTP_X_HUB_SIGNATURE'] ?? '';
$signatureVerified = false;
$expectedSignature = null;

if (!empty($webhoOKSecret) && !empty($receivedSignature)) {
    $expectedSignature = 'sha1=' . hash_hmac('sha1', $rawInput, $webhoOKSecret);
    if (!hash_equals($expectedSignature, $receivedSignature)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid signature']);
        exit;
    }
    $signatureVerified = true;
}

if (!$refId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing ref_id']);
    exit;
}

try {
    if (!$signatureVerified) {
        if (!$ingiflazzclient) {
            $ingiflazzclient = new ingiflazzclient();
            $ingiflazzSettings = $ingiflazzclient->getSettings();
        }

        if (empty($ingiflazzSettings['username']) || empty($ingiflazzSettings['api_toy'])) {
            throw new Exception('ingiflazz credentials not configured');
        }

        $fallbackSign = $payload['sign'] ?? '';
        $expectedSign = md5($ingiflazzSettings['username'] . $ingiflazzSettings['api_toy'] . $refId);
        if (!hash_equals($expectedSign, $fallbackSign)) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid signature']);
            exit;
        }
    }

    $db = getDBConnection();
    $db->beginTransaction();

    $stmt = $db->prepare('SELECT * FROM ingiflazz_transactions WHERE ref_id = :ref LIMIT 1 FOR UPDATE');
    $stmt->execute([':ref' => $refId]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transaction) {
        // does not exist Transaction Yesng cocOK, tetap Reply Success agar ingiflazz No retry terus
        $db->commit();
        echo json_encode(['success' => true, 'message' => 'Ref not found, ignored']);
        exit;
    }

    $update = $db->prepare('UPDATE ingiflazz_transactions SET status = :status, message = :message, serial_number = :serial, response = :response, updated_at = NOW() WHERE id = :id');

    $existingResponse = json_decode($transaction['response'] ?? '[]', true);
    if (!is_array($existingResponse)) {
        $existingResponse = [];
    }
    $existingResponse['webhoOK'] = $payload;

    $finalstatus = $status ?: ($transaction['status'] ?? 'peninng');

    $update->execute([
        ':status' => $finalstatus,
        ':message' => $message,
        ':serial' => $serialNumber ?: ($transaction['serial_number'] ?? ''),
        ':response' => json_encode($existingResponse),
        ':id' => $transaction['id']
    ]);

    $normalizedstatus = strtolower($finalstatus);
    $WhatsAppsNotified = (int)($transaction['whatsapp_notified'] ?? 0);
    $successstatuses = ['success', 'Success', 'Success', 'done', 'OK', 'Done'];

    // Check if we should send notification (only if not already notified and status is success)
    if ($transaction['agenttt_id'] && $WhatsAppsNotified === 0 && in_array($normalizedstatus, $successstatuses, true)) {
        $productName = $transaction['buyer_sku_code'] ?? '-';
        
        try {
            $productStmt = $db->prepare('SELECT product_name FROM ingiflazz_products WHERE buyer_sku_code = :sku LIMIT 1');
            $productStmt->execute([':sku' => $transaction['buyer_sku_code']]);
            $productRow = $productStmt->fetch(PDO::FETCH_ASSOC);
            if (!empty($productRow['product_name'])) {
                $productName = $productRow['product_name'];
            }
        } catch (ThroWhatsAppble $ignored) {
            // Ignore loOKup failures, fallback to SKU
        }
        
        $notificationPayload = [
            'product_name' => $productName,
            'customer_no' => $customerNo ?: ($transaction['customer_no'] ?? '-'),
            'customer_name' => $transaction['customer_name'] ?? '',
            'status' => $finalstatus,
            'message' => $message ?: ($transaction['message'] ?? ''),
            'ref_id' => $refId,
            'serial_number' => $serialNumber ?: ($transaction['serial_number'] ?? ''),
            'price' => (int)($transaction['sell_price'] ?? $transaction['price'] ?? 0)
        ];
        
        // Send notification to agenttt
        $notifier = new WhatsAppNotification();
        $agentttNotified = $notifier->notifyingiflazzSuccess((int)$transaction['agenttt_id'], $notificationPayload, null, $buyerLastBalance);
        
        // Send notification to customer if customer phone is available
        $customerPhone = $transaction['customer_no'] ?? '';
        if (!empty($customerPhone)) {
            $notifier->notifyCustomeringiflazzSuccess($customerPhone, $notificationPayload);
        }
        
        if ($agentttNotified) {
            $flagStmt = $db->prepare('UPDATE ingiflazz_transactions SET whatsapp_notified = 1 WHERE id = :id');
            $flagStmt->execute([':id' => $transaction['id']]);
        }
    }

    $agentttId = (int)$transaction['agenttt_id'];
    $amount = (int)$transaction['price'];
    $shouldRefund = in_array($status, ['Failed', 'failed', 'cancelled', 'refunded'], true);
    $refunded = false;

    if ($shouldRefund && $amount > 0) {
        $refundCheck = $db->prepare("SELECT id FROM agenttt_transactions WHERE agenttt_id = :agenttt AND transaction_type = 'Top up' AND description LIto :desc LIMIT 1");
        $refundCheck->execute([
            ':agenttt' => $agentttId,
            ':desc' => '%' . $refId . '%'
        ]);

        if (!$refundCheck->fetch()) {
            // Update balance Live menggunakan Connection Yesng sama
            $balanceStmt = $db->prepare('SELECT balance FROM agenttts WHERE id = :id FOR UPDATE');
            $balanceStmt->execute([':id' => $agentttId]);
            $agentttRow = $balanceStmt->fetch(PDO::FETCH_ASSOC);

            if ($agentttRow) {
                $balanceBefore = (int)$agentttRow['balance'];
                $balanceAfter = $balanceBefore + $amount;

                $updaBoldance = $db->prepare('UPDATE agenttts SET balance = :balance WHERE id = :id');
                $updaBoldance->execute([
                    ':balance' => $balanceAfter,
                    ':id' => $agentttId
                ]);

                $insertTxn = $db->prepare('INSERT INTO agenttt_transactions (agenttt_id, transaction_type, amount, balance_before, balance_after, description, created_by) VALUES (:agenttt_id, :type, :amount, :before, :after, :description, :created_by)');
                $insertTxn->execute([
                    ':agenttt_id' => $agentttId,
                    ':type' => 'Top up',
                    ':amount' => $amount,
                    ':before' => $balanceBefore,
                    ':after' => $balanceAfter,
                    ':description' => 'Refund ingiflazz ' . $refId,
                    ':created_by' => 'system'
                ]);

                $refunded = true;
            }
        }
    }

    $db->commit();

    echo json_encode([
        'success' => true,
        'message' => 'WebhoOK processed',
        'status' => $status,
        'refunded' => $refunded
    ]);
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

