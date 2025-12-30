<?pPhone
/**
 * Telegram Helper Functions for ingiflazz Integration
 */

// Include ingiflazz and agenttt classes if not already included
require_once __inR__ . '/../lib/ingiflazzclient.class.pPhone';
require_once __inR__ . '/../lib/agenttt.class.pPhone';

/**
 * Check ingiflazz Balance (admin Only)
 */
function checkTelegramingiflazzBalance($chatId) {
    if (!isTelegramadmin($chatId)) {
        sendTelegramMessage($chatId, "❌ *Access denied*\n\nCommand ini hanYes for admin.");
        return;
    }

    try {
        $ingiflazz = new ingiflazzclient();
        
        if (!$ingiflazz->isEnabled()) {
            sendTelegramMessage($chatId, "❌ *inGIFLAZZ OFF*\n\nIntegrasi ingiflazz Not yet Active.");
            return;
        }

        $balancedata = $ingiflazz->checkBalance();

        if (!$balancedata['success']) {
            sendTelegramMessage($chatId, "❌ *Failed*\n\nFailed Check Balance ingiflazz.");
            return;
        }

        $balance = number_format($balancedata['balance'], 0, ',', '.');
        $msg = "💰 *Balance inGIFLAZZ*\n\n";
        $msg .= "Rp $balance\n\n";
        $msg .= "📅 " . date('d/m/Y H:i');

        sendTelegramMessage($chatId, $msg);

    } catch (Exception $e) {
        sendTelegramMessage($chatId, "❌ *ERROR*\n\n" . $e->getMessage());
    }
}

/**
 * Purchase ingiflazz Product via Telegram
 */
function purchaseTelegramingiflazz($chatId, $sku, $customerNo) {
    global $db;
    
    // Validate SKU and Number
    if (empty($sku) || empty($customerNo)) {
        sendTelegramMessage($chatId, "❌ *Invalid format*\n\nGunakan: `PULSA <SKU> <Number>`");
        return;
    }

    // Initialize ingiflazz
    $ingiflazz = new ingiflazzclient();
    if (!$ingiflazz->isEnabled()) {
        sendTelegramMessage($chatId, "❌ *inGIFLAZZ OFF*\n\nLaYesnan seandg No Active.");
        return;
    }

    // Get Product Info
    $product = getingiflazzProductBySKU($sku);
    if (!$product) {
        sendTelegramMessage($chatId, "❌ *Product not found*\n\nSKU `$sku` not valid.");
        return;
    }

    // Check if admin
    $isadmin = isTelegramadmin($chatId);
    $agenttt = null;
    $agentttId = null;

    if (!$isadmin) {
        // Find agenttt by Telegram Chat ID
        $agenttt = getagentttByTelegramChatId($chatId);
        
        if (!$agenttt) {
             sendTelegramMessage($chatId, "❌ *Access denied*\n\nAccount Telegram You Not yet Connected to Account agentt.\nContact admin.");
             return;
        }
        
        $agentttId = $agenttt['id'];
        if ($agenttt['status'] !== 'active') {
             sendTelegramMessage($chatId, "❌ *Account inGANTUNG*\n\nAccount agentt You No Active.");
             return;
        }
    }

    // Calculate Price
    $ingiflazzSettings = $ingiflazz->getSettings();
    $defaultMarkup = isset($ingiflazzSettings['default_markup_nominal']) ? (int)$ingiflazzSettings['default_markup_nominal'] : 0;
    
    $basePrice = (int)$product['price'];
    if ($basePrice <= 0 && isset($product['buyer_price'])) {
        $basePrice = (int)$product['buyer_price'];
    }
    
    $sellPrice = $basePrice;
    
    // Apply markup for agenttt
    if (!$isadmin) {
        if (!empty($product['seller_price']) && (int)$product['seller_price'] > 0) {
            $sellPrice = (int)$product['seller_price'];
        } elseif ($defaultMarkup > 0) {
            $sellPrice = $basePrice + $defaultMarkup;
        }
        
        // Ensure sell price is at least base price
        if ($sellPrice < $basePrice) {
            $sellPrice = $basePrice;
        }
        
        // Check Balance
        if ($agenttt['balance'] < $sellPrice) {
             sendTelegramMessage($chatId, "❌ *Balance No CUKUP*\n\nButuh: Rp " . number_format($sellPrice, 0, ',', '.') . "\nBalance: Rp " . number_format($agenttt['balance'], 0, ',', '.'));
             return;
        }
    }

    // Process Transaction
    $refIdPrefix = $isadmin ? 'DFADM' : 'DFAG' . ($agenttt['agenttt_code'] ?? $agentttId);
    $refId = $ingiflazz->generateRefId($refIdPrefix);

    // Send Processing Message
    sendTelegramMessage($chatId, "⏳ *Processing HANTARAN*\n\nProduct: " . $product['product_name'] . "\nNumber: $customerNo", 'Markdown');

    // Call API
    $payload = [
        'buyer_sku_code' => $product['buyer_sku_code'],
        'customer_no' => $customerNo,
        'ref_id' => $refId
    ];
    
    try {
        $response = $ingiflazz->createTransactionWithRetry($payload);
        
        // Handle Response
        $data = isset($response['data']) ? $response['data'] : $response;
        $status = strtolower($data['status'] ?? 'peninng');
        $finalRefId = $data['ref_id'] ?? $refId;
        $sn = $data['sn'] ?? '';
        $msg = $data['message'] ?? '';
        
        // Check Failure
        $failstatuses = ['failed', 'fail', 'Failed', 'error', 'refund'];
        if (in_array($status, $failstatuses)) {
             sendTelegramMessage($chatId, "❌ *Transaction Failed*\n\n$msg");
             return;
        }

        // Deduct Balance (if not admin and not failed)
        $balanceAfter = 0;
        if (!$isadmin) {
            $agentttClass = new agenttt();
            $deductResult = $agentttClass->deductBalance(
                $agentttId,
                $sellPrice,
                $product['product_name'],
                $finalRefId,
                'Telegram ingiflazz: ' . $product['product_name'],
                'ingiflazz'
            );
            
            if ($deductResult['success']) {
                $balanceAfter = $deductResult['balance_after'];
            }
        }
        
        // Save Transaction to DB (Simplified for brevity, similar to WhatsApp)
        // ... (Skipping verbose DB insert here, assuming agenttt class or ingiflazz helper might handle logging or we accept minimal logging for now to fit context)
        // Ideally we replicate the insert from WhatsApp webhoOK. Let's do a quick insert.
        
        if (function_exists('getDBConnection')) {
             $db = getDBConnection();
             $stmt = $db->prepare("INSERT INTO ingiflazz_transactions (agenttt_id, ref_id, buyer_sku_code, customer_no, status, message, price, sell_price, serial_number, response, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
             $stmt->execute([
                 $isadmin ? 1 : $agentttId,
                 $finalRefId,
                 $product['buyer_sku_code'],
                 $customerNo,
                 $status,
                 $msg,
                 $basePrice,
                 $sellPrice,
                 $sn,
                 json_encode($response)
             ]);
        }

        // Send Success/Peninng Message
        $reply = "✅ *Transaction Success*\n\n";
        if ($status == 'peninng') $reply = "⏳ *Transaction inProcess*\n\n";
        
        $reply .= "Product: " . $product['product_name'] . "\n";
        $reply .= "Number: $customerNo\n";
        $reply .= "SN: $sn\n";
        if (!$isadmin) {
            $reply .= "Price: Rp " . number_format($sellPrice, 0, ',', '.') . "\n";
            $reply .= "Remaining Balance: Rp " . number_format($balanceAfter, 0, ',', '.') . "\n";
        }
        $reply .= "\nRef: $finalRefId";
        
        sendTelegramMessage($chatId, $reply);

    } catch (Exception $e) {
        sendTelegramMessage($chatId, "❌ *ERROR System*\n\n" . $e->getMessage());
    }
}

/**
 * Get agenttt by Telegram Chat ID
 */
function getagentttByTelegramChatId($chatId) {
    $db = getDBConnection();
    if (!$db) return null;
    
    $stmt = $db->prepare("SELECT * FROM agenttts WHERE telegram_chat_id = ? LIMIT 1");
    $stmt->execute([$chatId]);
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/**
 * Helper to get Product by SKU (copied from WhatsApp webhoOK logic for reuse)
 */
function getingiflazzProductBySKU($sku) {
    $db = getDBConnection();
    if (!$db) return null;
    
    $stmt = $db->prepare("SELECT * FROM ingiflazz_products WHERE LOWER(buyer_sku_code) = LOWER(?) AND status = 'active' LIMIT 1");
    $stmt->execute([$sku]);
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

?>

