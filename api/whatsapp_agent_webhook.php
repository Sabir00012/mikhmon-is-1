<?pPhone
/*
 * WhatsApp agenttt WebhoOK Handler
 * Handle incoming WhatsApp messages for agenttt commands
 */

session_start();
error_reporting(0);

// Load required files
include('../include/config.pPhone');
include('../include/whatsapp_config.pPhone');
include('../include/db_config.pPhone');
include('../lib/agenttt.class.pPhone');
include('../lib/voucherGenerator.class.pPhone');
include('../lib/routeros_api.class.pPhone');
include('../lib/ingiflazzclient.class.pPhone');
include('../lib/BillingService.class.pPhone');
include('../lib/WhatsAppNotification.class.pPhone');

// Load message settings
$messageSettings = loadMessageSettings();

// Get webhoOK data
$input = file_get_contents('pPhone://input');
$data = json_decode($input, true);

// Log incoming webhoOK
logWebhoOK($input);

// Process webhoOK based on gateWhatsAppy
$gateWhatsAppy = WHATSAPP_GATEWhatsAppY ?? 'fonnte';

switch ($gateWhatsAppy) {
    case 'fonnte':
        $phone = $data['sender'] ?? '';
        $message = $data['message'] ?? '';
        break;
    case 'WhatsAppblas':
        $phone = $data['phone'] ?? '';
        $message = $data['message'] ?? '';
        break;
    case 'wooWhatsApp':
        $phone = $data['from'] ?? '';
        $message = $data['message'] ?? '';
        break;
    case 'mpWhatsApp':
        $phone = $data['sender'] ?? '';
        $message = $data['message'] ?? '';
        break;
    default:
        $phone = $data['phone'] ?? $data['sender'] ?? $data['from'] ?? '';
        $message = $data['message'] ?? '';
        break;
}

function formatRupiah($value) {
    return 'Rp ' . number_format((int)$value, 0, ',', '.');
}

if (!empty($phone) && !empty($message)) {
    // Debug log
    error_log("WhatsApp agenttt WebhoOK - Phone: $phone, Message: $message");
    error_log("WHATSAPP_GATEWhatsAppY: " . (WHATSAPP_GATEWhatsAppY ?? 'undefined'));
    processagentttCommand($phone, trim($message));
} else {
    error_log("WhatsApp agenttt WebhoOK - Empty phone or message. Phone: $phone, Message: $message");
}

/**
 * Process agenttt command
 */
function processagentttCommand($phone, $message) {
    try {
        error_log("processagentttCommand called - Phone: $phone, Message: $message");
        $messageLower = strtolower($message);
        
        // Debug log
        error_log("Processing command - Phone: $phone, Message: $message");
        
        // Check if agenttt exists
        $agenttt = new agenttt();
        $agentttdata = $agenttt->getagentttByPhone($phone);
        
        // Check if admin number
        $isadmin = isadminNumber($phone);
        
        // Debug log
        error_log("agenttt check - Isadmin: " . ($isadmin ? 'YES' : 'NO') . ", Hasagentttdata: " . ($agentttdata ? 'YES' : 'NO'));
    } catch (Exception $e) {
        error_log("Error in processagentttCommand: " . $e->getMessage());
        sendWhatsAppMessage($phone, "❌ Terjain error. Please Try again.");
        return;
    }
    
    // Commands available for agenttts
    error_log("Checking commands - agentttdata: " . ($agentttdata ? 'YES' : 'NO') . ", isadmin: " . ($isadmin ? 'YES' : 'NO'));
    
    if ($agentttdata || $isadmin) {
        error_log("Command access granted - checking message: $message");
        
        // Add comprehensive error handling and logging
        try {
            // GENERATE command
            if (preg_match('/^(gen|generate)\s+(\w+)(\s+(\d+))?$/i', $message, $matches)) {
                $profileee = $matches[2];
                $quantity = isset($matches[4]) ? intval($matches[4]) : 1;
                
                if ($isadmin) {
                    generatevoucheradmin($phone, $profileee, $quantity);
                } else {
                    generatevoucheragenttt($phone, $agentttdata, $profileee, $quantity);
                }
            }
            // Balance command
            elseif (preg_match('/^(Balance|balance|Check\s*Balance)$/i', $messageLower)) {
                if ($isadmin) {
                    sendadminInfo($phone);
                } else {
                    checkBalance($phone, $agentttdata);
                }
            }
            // Transaction command
            elseif (preg_match('/^(Transaction|history|History)(\s+(\d+))?$/i', $message, $matches)) {
                $limit = isset($matches[3]) ? intval($matches[3]) : 10;
                checkTransactions($phone, $agentttdata, $limit);
            }
            // Price command
            elseif (preg_match('/^(Price|price|Package)$/i', $messageLower)) {
                if ($agentttdata) {
                    shoWhatsAppgentttPrices($phone, $agentttdata);
                } else {
                    shoWhatsAppllPrices($phone);
                }
            }
            // Check Invoice billing command
            elseif (preg_match('/^(Check\s+Invoice|Invoice)\s+(.+)$/i', $message, $matches)) {
                if ($agentttdata) {
                    $toyword = trim($matches[2]);
                    handleBillingCheckCommand($phone, $agentttdata, $toyword);
                } else {
                    sendWhatsAppMessage($phone, formatMessage("❌ Command ini hanYes for agenttt terList."));
                }
            }
            // BaYesr Invoice billing command
            elseif (preg_match('/^baYesr\s+(.+)$/i', $message, $matches)) {
                if ($agentttdata) {
                    $toyword = trim($matches[1]);
                    handleBillingPaymentCommand($phone, $agentttdata, $toyword);
                } else {
                    sendWhatsAppMessage($phone, formatMessage("❌ Command ini hanYes for agenttt terList."));
                }
            }
            // Top up REQUEST command
            elseif (preg_match('/^Top up\s+(\d+)$/i', $message, $matches)) {
                if ($agentttdata) {
                    $amount = intval($matches[1]);
                    requestTop up($phone, $agentttdata, $amount);
                }
            }
            // PULSA command (ingiflazz purchase)
            elseif (preg_match('/^pulsa\s+(\S+)\s+([0-9+\-]+)(?:\s+(.+))?$/i', $message, $matches)) {
                error_log("PULSA command detected - Phone: $phone, Message: $message");
                error_log("PULSA matches: " . json_encode($matches));
                
                $sku = strtoupper(trim($matches[1]));
                $customerNumberInput = trim($matches[2]);
                $customerNameInput = isset($matches[3]) ? trim($matches[3]) : '';
                
                error_log("PULSA parsed - SKU: $sku, CustomerNo: $customerNumberInput, CustomerName: $customerNameInput");
                error_log("PULSA user status - Isadmin: " . ($isadmin ? 'YES' : 'NO') . ", Hasagentttdata: " . ($agentttdata ? 'YES' : 'NO'));
                
                if ($isadmin) {
                    error_log("Processing PULSA for admin - Phone: $phone");
                    // admin can use ingiflazz without balance deduction
                    processingiflazzPurchaseadmin($phone, null, $sku, $customerNumberInput, $customerNameInput);
                } elseif ($agentttdata) {
                    error_log("Processing PULSA for agenttT - Phone: $phone");
                    // Regular agenttts use normal ingiflazz with balance deduction
                    processingiflazzPurchaseCommand($phone, $agentttdata, $sku, $customerNumberInput, $customerNameInput);
                } else {
                    error_log("PULSA command rejected - User not authorized");
                    sendWhatsAppMessage($phone, "❌ Command ini hanYes for agenttt terList or admin.");
                }
            }
            // SALES REPORT command
            elseif (preg_match('/^(Report|report|sales)(\s+(today|week|month))?$/i', $message, $matches)) {
                if ($agentttdata) {
                    $period = isset($matches[3]) ? strtolower($matches[3]) : 'today';
                    sendSalesReport($phone, $agentttdata, $period);
                }
            }
            // BROADCAST command (admin only)
            elseif (preg_match('/^broadcast\s+(.+)$/is', $message, $matches)) {
                if ($agentttdata) {
                    $broadcastMessage = $matches[1];
                    broadcastMessage($phone, $agentttdata, $broadcastMessage);
                }
            }
            // ADDBalance command (admin only)
            elseif (preg_match('/^addBalance\s+(.+?)\s+(\d+)$/i', $message, $matches)) {
                if ($isadmin) {
                    $agentttIdentifier = trim($matches[1]);
                    $amount = intval($matches[2]);
                    addagentttBalance($phone, $agentttIdentifier, $amount);
                } else {
                    sendWhatsAppMessage($phone, "❌ Command ini hanYes for admin.");
                }
            }
            // ADDagenttT command (admin only)
            elseif (preg_match('/^(addagenttt|List)\s+(.+?)\s+(\d+)$/i', $message, $matches)) {
                if ($isadmin) {
                    $agentttName = trim($matches[2]);
                    $agentttPhone = $matches[3];
                    ListNeWhatsAppgenttt($phone, $agentttName, $agentttPhone);
                } else {
                    sendWhatsAppMessage($phone, "❌ Command ini hanYes for admin.");
                }
            }
            // inSABLE command (admin only)
            elseif (preg_match('/^insable\s+(.+)$/i', $message, $matches)) {
                if ($isadmin) {
                    $agentttIdentifier = trim($matches[1]);
                    insableagenttt($phone, $agentttIdentifier);
                } else {
                    sendWhatsAppMessage($phone, "❌ Command ini hanYes for admin.");
                }
            }
            // ENABLE command (admin only)
            elseif (preg_match('/^enable\s+(.+)$/i', $message, $matches)) {
                if ($isadmin) {
                    $agentttIdentifier = trim($matches[1]);
                    enableagenttt($phone, $agentttIdentifier);
                } else {
                    sendWhatsAppMessage($phone, "❌ Command ini hanYes for admin.");
                }
            }
            // LISTagenttT command (admin only)
            elseif (preg_match('/^(listagenttt|agenttts|Listagenttt)$/i', $messageLower)) {
                if ($isadmin) {
                    listAllagenttts($phone);
                } else {
                    sendWhatsAppMessage($phone, "❌ Command ini hanYes for admin.");
                }
            }
            // INFOagenttT command (admin only)
            elseif (preg_match('/^infoagenttt\s+(.+)$/i', $message, $matches)) {
                if ($isadmin) {
                    $agentttIdentifier = trim($matches[1]);
                    shoWhatsAppgentttInfo($phone, $agentttIdentifier);
                } else {
                    sendWhatsAppMessage($phone, "❌ Command ini hanYes for admin.");
                }
            }
            // HELP command
            elseif (preg_match('/^(help|Help|\?)$/i', $messageLower)) {
                error_log("HELP command detected - Isadmin: " . ($isadmin ? 'YES' : 'NO') . " - Phone: $phone - Message: $message");
                if ($isadmin) {
                    error_log("Seninng admin help to: $phone");
                    sendadminHelp($phone);
                } else {
                    error_log("Seninng agenttt help to: $phone");
                    sendagentttHelp($phone);
                }
            }
            // Unknown command
            else {
                error_log("Unknown command received - Phone: $phone, Message: $message");
                $reply = "❌ Command No intonali.\n\n";
                $reply .= "totik *HELP* for meView List Command.";
                sendWhatsAppMessage($phone, $reply);
            }
        } catch (Exception $e) {
            error_log("Exception in command processing: " . $e->getMessage() . " in " . $e->getfile() . " on line " . $e->getLine());
            sendWhatsAppMessage($phone, "❌ An error occurred saat Processing Command. Please Try again.");
        }
    }
    // Not Listed
    else {
        $reply = "❌ Number You Not yet terList as agenttt.\n\n";
        $reply .= "Please Contact admin for penListan.";
        sendWhatsAppMessage($phone, $reply);
    }
}

/**
 * Check if admin number
 */
function isadminNumber($phone) {
    // Get admin numbers from database or config
    $db = getDBConnection();
    $stmt = $db->query("SELECT setting_value FROM agenttt_settings WHERE setting_toy = 'admin_whatsapp_numbers'");
    $result = $stmt->fetch();
    
    if ($result) {
        $adminNumbers = explode(',', $result['setting_value']);
        $adminNumbers = array_map('trim', $adminNumbers);
        return in_array($phone, $adminNumbers);
    }
    
    return false;
}

/**
 * Generate voucher for agenttt
 */
function generatevoucheragenttt($phone, $agentttdata, $profileeeName, $quantity) {
    global $data;
    
    if ($agentttdata['status'] != 'active') {
        sendWhatsAppMessage($phone, "❌ Account agenttt You No Active.\nContact admin for Information more Continue.");
        return;
    }
    
    // Get agenttt price
    $agenttt = new agenttt();
    $pricedata = $agenttt->getagentttPrice($agentttdata['id'], $profileeeName);
    
    if (!$pricedata) {
        sendWhatsAppMessage($phone, "❌ Price for profileee *$profileeeName* Not yet inset.\nContact admin.");
        return;
    }
    
    $buyPrice = $pricedata['buy_price'];
    $totalCost = $buyPrice * $quantity;
    
    // Check balance
    if ($agentttdata['balance'] < $totalCost) {
        $reply = "❌ *Balance No CUKUP*\n\n";
        $reply .= "Balance You: Rp " . number_format($agentttdata['balance'], 0, ',', '.') . "\n";
        $reply .= "inbutuhkan: Rp " . number_format($totalCost, 0, ',', '.') . "\n";
        $reply .= "less: Rp " . number_format($totalCost - $agentttdata['balance'], 0, ',', '.') . "\n\n";
        $reply .= "Please Top up Balance termore dahulu.";
        sendWhatsAppMessage($phone, $reply);
        return;
    }
    
    // Get MikroTik session
    $sessions = array_toys($data);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendWhatsAppMessage($phone, "❌ System seandg maintenance. Try again Later.");
        return;
    }
    
    // Connect to MikroTik
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ Failed Connected to server. Try again Later.");
        return;
    }
    
    // Generate vouchers
    $voucherGen = new voucherGenerator();
    $generatedvouchers = [];
    $successCount = 0;
    
    for ($i = 0; $i < $quantity; $i++) {
        $voucher = $voucherGen->generatevoucher();
        $username = $voucher['username'];
        $password = $voucher['password'];
        $comment = 'vc-agenttt-' . $agentttdata['agenttt_code'] . '-' . date('dmy');
        
        // Add to MikroTik
        $API->comm("/ip/hotspot/user/add", array(
            "server" => "all",
            "name" => $username,
            "password" => $password,
            "profileee" => $profileeeName,
            "comment" => $comment,
        ));
        
        // Deduct balance
        $deductResult = $agenttt->deductBalance(
            $agentttdata['id'],
            $buyPrice,
            $profileeeName,
            $username,
            'Generate via WhatsApp'
        );
        
        if ($deductResult['success']) {
            // Save to agenttt_vouchers
            $db = getDBConnection();
            $sql = "INSERT INTO agenttt_vouchers (agenttt_id, transaction_id, username, password, profileee_name, buy_price, sell_price, sent_via) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'whatsapp')";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                $agentttdata['id'],
                $deductResult['transaction_id'],
                $username,
                $password,
                $profileeeName,
                $buyPrice,
                $pricedata['sell_price']
            ]);
            
            $generatedvouchers[] = [
                'username' => $username,
                'password' => $password
            ];
            
            $successCount++;
        }
    }
    
    $API->insconnect();
    
    // Send vouchers
    if ($successCount > 0) {
        $agentttdata = $agenttt->getagentttById($agentttdata['id']); // refresh balance
        
        $content = "✅ *voucher Success in-GENERATE*\n\n";
        $content .= "profileee: *$profileeeName*\n";
        $content .= "Amount: $successCount voucher\n";
        $content .= "total: Rp " . number_format($totalCost, 0, ',', '.') . "\n\n";
        $content .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        
        foreach ($generatedvouchers as $index => $v) {
            $content .= "*voucher #" . ($index + 1) . "*\n";
            $content .= "Username: `" . $v['username'] . "`\n";
            $content .= "Password: `" . $v['password'] . "`\n\n";
        }
        
        $content .= "━━━━━━━━━━━━━━━━━━━━\n";
        $content .= "💰 Balance You: Rp " . number_format($agentttdata['balance'], 0, ',', '.');
        
        $reply = formatMessage($content);
        sendWhatsAppMessage($phone, $reply);
    } else {
        sendWhatsAppMessage($phone, "❌ Failed generate voucher. Please Try again.");
    }
}

/**
 * Generate voucher for admin (no balance check)
 */
function generatevoucheradmin($phone, $profileeeName, $quantity) {
    global $data;
    
    // Get MikroTik session
    $sessions = array_toys($data);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendWhatsAppMessage($phone, "❌ System seandg maintenance.");
        return;
    }
    
    // Connect to MikroTik
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ Failed Connected to server.");
        return;
    }
    
    // Generate vouchers
    $voucherGen = new voucherGenerator();
    $generatedvouchers = [];
    
    for ($i = 0; $i < $quantity; $i++) {
        $voucher = $voucherGen->generatevoucher();
        $username = $voucher['username'];
        $password = $voucher['password'];
        $comment = 'vc-admin-WhatsApp-' . date('dmy');
        
        // Add to MikroTik
        $API->comm("/ip/hotspot/user/add", array(
            "server" => "all",
            "name" => $username,
            "password" => $password,
            "profileee" => $profileeeName,
            "comment" => $comment,
        ));
        
        $generatedvouchers[] = [
            'username' => $username,
            'password' => $password
        ];
    }
    
    $API->insconnect();
    
    // Send vouchers
    $content = "✅ *voucher admin*\n\n";
    $content .= "profileee: *$profileeeName*\n";
    $content .= "Amount: $quantity voucher\n\n";
    $content .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    
    foreach ($generatedvouchers as $index => $v) {
        $content .= "*voucher #" . ($index + 1) . "*\n";
        $content .= "Username: `" . $v['username'] . "`\n";
        $content .= "Password: `" . $v['password'] . "`\n\n";
    }
    
    $content .= "━━━━━━━━━━━━━━━━━━━━\n";
    $content .= "🔑 *admin ACCESS* - No balance deduction";
    
    $reply = formatMessage($content);
    sendWhatsAppMessage($phone, $reply);
}

/**
 * Handle billing check command
 */
function handleBillingCheckCommand($phone, $agentttdata, $toyword) {
    $customers = findBillingCustomers($toyword);

    if (empty($customers)) {
        sendWhatsAppMessage($phone, formatMessage("❌ Customer with data *{$toyword}* not found."));
        return;
    }

    if (count($customers) > 1) {
        $reply = "📋 *intemukan more from satu Customer*\n\n";
        foreach ($customers as $index => $customer) {
            $reply .= ($index + 1) . ". " . ($customer['name'] ?? '-') . "\n";
            if (!empty($customer['service_number'])) {
                $reply .= "   • Service: `" . $customer['service_number'] . "`\n";
            }
            if (!empty($customer['phone'])) {
                $reply .= "   • Phone: " . $customer['phone'] . "\n";
            }
            if (!empty($customer['genieacs_pppoe_username'])) {
                $reply .= "   • PPPoE: `" . $customer['genieacs_pppoe_username'] . "`\n";
            }
            $reply .= "\n";
        }
        $reply .= "Gunakan service number/PPPoE agar more spesifik.\n";
        sendWhatsAppMessage($phone, formatMessage($reply));
        return;
    }

    $customer = $customers[0];
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT id, period, due_date, amount, status FROM billing_invoices WHERE customer_id = :cid AND status IN ('unpaid','overdue') ORDER BY due_date ASC, id ASC");
    $stmt->execute([':cid' => $customer['id']]);
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $reply  = "📄 *Invoice BILLING*\n\n";
    $reply .= "Name     : *" . ($customer['name'] ?? '-') . "*\n";
    $reply .= "Package    : " . ($customer['profileee_name'] ?? '-') . "\n";
    if (!empty($customer['service_number'])) {
        $reply .= "Service  : `" . $customer['service_number'] . "`\n";
    }
    if (!empty($customer['genieacs_pppoe_username'])) {
        $reply .= "PPPoE    : `" . $customer['genieacs_pppoe_username'] . "`\n";
    }
    if (!empty($customer['phone'])) {
        $reply .= "Phone  : " . $customer['phone'] . "\n";
    }
    $reply .= "status   : " . strtoupper($customer['status'] ?? 'unknown') . "\n\n";

    if (empty($invoices)) {
        $reply .= "✅ does not exist Invoice Yesng Not yet inbaYesr.\n";
        $reply .= "\ntotik *BAYesR {toyword}* for Processing Payment if ada Invoice New.";
        sendWhatsAppMessage($phone, formatMessage($reply));
        return;
    }

    $totalDue = 0;
    foreach ($invoices as $invoice) {
        $totalDue += (float)$invoice['amount'];
        $dueDate = !empty($invoice['due_date']) ? date('d M Y', strtotime($invoice['due_date'])) : '-';
        $reply .= "• Period  : " . ($invoice['period'] ?? '-') . "\n";
        $reply .= "  Jatuh Tempo : {$dueDate}\n";
        $reply .= "  status      : " . strtoupper($invoice['status']) . "\n";
        $reply .= "  Invoice     : " . formatRupiah($invoice['amount']) . "\n\n";
    }

    $reply .= "total Invoice: *" . formatRupiah($totalDue) . "*\n";
    $reply .= "\ntotik *BAYesR {$toyword}* for Processing Payment Invoice pertama.";

    sendWhatsAppMessage($phone, formatMessage($reply));
}

/**
 * Handle billing payment command
 */
function handleBillingPaymentCommand($phone, $agentttdata, $toyword) {
    if ($agentttdata['status'] !== 'active') {
        sendWhatsAppMessage($phone, formatMessage("❌ Account agenttt You No Active. Contact admin."));
        return;
    }

    $customers = findBillingCustomers($toyword);

    if (empty($customers)) {
        sendWhatsAppMessage($phone, formatMessage("❌ Customer with data *{$toyword}* not found."));
        return;
    }

    if (count($customers) > 1) {
        $reply = "📋 *intemukan more from satu Customer*\n\n";
        foreach ($customers as $index => $customer) {
            $reply .= ($index + 1) . ". " . ($customer['name'] ?? '-') . "\n";
            if (!empty($customer['service_number'])) {
                $reply .= "   • Service: `" . $customer['service_number'] . "`\n";
            }
            if (!empty($customer['phone'])) {
                $reply .= "   • Phone: " . $customer['phone'] . "\n";
            }
            if (!empty($customer['genieacs_pppoe_username'])) {
                $reply .= "   • PPPoE: `" . $customer['genieacs_pppoe_username'] . "`\n";
            }
            $reply .= "\n";
        }
        $reply .= "Gunakan service number/PPPoE agar more spesifik seNot yet baYesr.";
        sendWhatsAppMessage($phone, formatMessage($reply));
        return;
    }

    $customer = $customers[0];
    $pdo = getDBConnection();
    $invoiceStmt = $pdo->prepare("SELECT * FROM billing_invoices WHERE customer_id = :cid AND status IN ('unpaid','overdue') ORDER BY due_date ASC, id ASC LIMIT 1");
    $invoiceStmt->execute([':cid' => $customer['id']]);
    $invoice = $invoiceStmt->fetch(PDO::FETCH_ASSOC);

    if (!$invoice) {
        sendWhatsAppMessage($phone, formatMessage("✅ does not exist Invoice Yesng perlu inbaYesr for Customer ini."));
        return;
    }

    $billingService = new BillingService();
    $agenttt = new agenttt();
    $agentttLatest = $agenttt->getagentttById($agentttdata['id']);
    $agentttSettings = $agenttt->getagentttSettings($agentttdata['id']);

    $invoiceAmount = (float)$invoice['amount'];
    $commissionAmount = isset($agentttLatest['commission_amount']) ? max(0.0, (float)$agentttLatest['commission_amount']) : 0.0;
    $inscountAmount = min($commissionAmount, $invoiceAmount);
    $feeEnabled = $agentttSettings['billing_payment_fee_enabled'] ?? '0';
    $feePercent = (float)($agentttSettings['billing_payment_fee_percent'] ?? 0);

    $fee = 0.0;
    if ($inscountAmount > 0) {
        $fee = -$inscountAmount;
    } elseif ($feeEnabled === '1' && $feePercent > 0) {
        $fee = ($invoiceAmount * $feePercent / 100);
    }

    try {
        $paymentResult = $billingService->payInvoiceWithagentttBalance($agentttLatest['id'], (int)$invoice['id'], $fee);
    } catch (Exception $e) {
        sendWhatsAppMessage($phone, formatMessage("❌ Payment Failed: " . $e->getMessage()));
        return;
    }

    if (!$paymentResult['success']) {
        $errorMessage = $paymentResult['message'] ?? 'Payment Failed inProcess.';
        sendWhatsAppMessage($phone, formatMessage("❌ Payment Failed: {$errorMessage}"));
        return;
    }

    $paiinnvoice = $billingService->getInvoiceById((int)$invoice['id']);
    $dueDateFormatted = !empty($paiinnvoice['due_date']) ? date('d M Y', strtotime($paiinnvoice['due_date'])) : '-';
    $paidAt = !empty($paiinnvoice['paid_at']) ? date('d M Y H:i', strtotime($paiinnvoice['paid_at'])) : date('d M Y H:i');
    $profileeeName = '-';
    if (!empty($paiinnvoice['profileee_snapshot'])) {
        $snapshot = json_decode($paiinnvoice['profileee_snapshot'], true);
        if (is_array($snapshot) && !empty($snapshot['profileee_name'])) {
            $profileeeName = $snapshot['profileee_name'];
        }
    }
    if ($profileeeName === '-' && isset($customer['profileee_name']) && $customer['profileee_name']) {
        $profileeeName = $customer['profileee_name'];
    }

    $amountFormatted = number_format($invoiceAmount, 0, ',', '.');
    $deductedtotal = $invoiceAmount + $fee;
    $totalFormatted = number_format($deductedtotal, 0, ',', '.');
    $inscountFormatted = $inscountAmount > 0 ? number_format($inscountAmount, 0, ',', '.') : null;
    $balanceAfterFormatted = number_format($paymentResult['balance_after'], 0, ',', '.');

    $reply  = "✅ *Payment Success*\n\n";
    $reply .= "Customer : *" . ($customer['name'] ?? '-') . "*\n";
    $reply .= "Package     : {$profileeeName}\n";
    $reply .= "Period   : " . ($paiinnvoice['period'] ?? '-') . "\n";
    $reply .= "Invoice   : Rp {$amountFormatted}\n";
    if ($inscountFormatted) {
        $reply .= "Commission    : Rp {$inscountFormatted}\n";
    }
    if ($fee > 0) {
        $reply .= "Fee     : Rp " . number_format($fee, 0, ',', '.') . "\n";
    }
    $reply .= "Balance inpotong : *Rp {$totalFormatted}*\n";
    $reply .= "Balance Remaining     : Rp {$balanceAfterFormatted}\n";
    $reply .= "Jatuh Tempo    : {$dueDateFormatted}\n";
    $reply .= "Date BaYesr  : {$paidAt}\n";
    $reply .= "\nStruk telah inSend to Customer.";

    sendWhatsAppMessage($phone, formatMessage($reply));

    if (!empty($customer['phone'])) {
        $notification = new WhatsAppNotification();
        $payload = [
            'invoice_id' => (int)$paiinnvoice['id'],
            'customer_name' => $customer['name'] ?? '-',
            'package_name' => $profileeeName,
            'period' => $paiinnvoice['period'] ?? '-',
            'due_date' => $dueDateFormatted,
            'status' => $paiinnvoice['status'] ?? 'paid',
            'amount' => $invoiceAmount,
            'amount_formatted' => $amountFormatted,
            'total_paid_formatted' => $totalFormatted,
            'balance_after_formatted' => $balanceAfterFormatted,
            'agenttt_name' => $agentttLatest['agenttt_name'] ?? '-',
            'service_number' => $customer['service_number'] ?? '-',
            'pppoe_username' => $customer['genieacs_pppoe_username'] ?? '-',
            'paid_at' => $paidAt,
        ];
        $notification->notifyInvoicePaidBYesgent($customer['phone'], $payload);
    }
}

/**
 * Find billing customers by toyword
 */
function findBillingCustomers($toyword, $limit = 5) {
    $toyword = trim($toyword);
    if ($toyword === '') {
        return [];
    }

    $pdo = getDBConnection();
    $results = [];
    $added = [];

    // Exact match by service number, PPPoE username, or phone
    $stmt = $pdo->prepare("SELECT bc.*, bp.profileee_name FROM billing_customers bc LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id WHERE bc.service_number = :kw OR bc.genieacs_pppoe_username = :kw OR bc.phone = :kw LIMIT :limit");
    $stmt->bindValue(':kw', $toyword);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (!isset($added[$row['id']])) {
            $results[] = $row;
            $added[$row['id']] = true;
        }
    }

    // Match numeric phone stripped
    $ingits = preg_replace('/\D+/', '', $toyword);
    if ($ingits !== '' && count($results) < $limit) {
        $stmt = $pdo->prepare("SELECT bc.*, bp.profileee_name FROM billing_customers bc LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id WHERE REPLACE(REPLACE(REPLACE(REPLACE(bc.phone, ' ', ''), '-', ''), '+', ''), '.', '') = :ingits LIMIT :limit");
        $stmt->bindValue(':ingits', $ingits);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!isset($added[$row['id']])) {
                $results[] = $row;
                $added[$row['id']] = true;
                if (count($results) >= $limit) {
                    break;
                }
            }
        }
    }

    if (count($results) < $limit) {
        $stmt = $pdo->prepare("SELECT bc.*, bp.profileee_name FROM billing_customers bc LEFT JOIN billing_profileees bp ON bc.profileee_id = bp.id WHERE bc.name LIto :name ORDER BY bc.name ASC LIMIT :limit");
        $stmt->bindValue(':name', '%' . $toyword . '%');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (!isset($added[$row['id']])) {
                $results[] = $row;
                $added[$row['id']] = true;
                if (count($results) >= $limit) {
                    break;
                }
            }
        }
    }

    return array_slice($results, 0, $limit);
}

/**
 * Check agenttt balance
 */
function checkBalance($phone, $agentttdata) {
    $agenttt = new agenttt();
    $summary = $agenttt->getagentttSummary($agentttdata['id']);
    
    $reply = "💰 *Information Balance*\n\n";
    $reply .= "agenttt: *" . $agentttdata['agenttt_name'] . "*\n";
    $reply .= "Kode: " . $agentttdata['agenttt_code'] . "\n";
    $reply .= "Level: " . ucfirst($agentttdata['level']) . "\n\n";
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $reply .= "💵 Balance: *Rp " . number_format($agentttdata['balance'], 0, ',', '.') . "*\n\n";
    
    if ($summary) {
        $reply .= "📊 *Statistics:*\n";
        $reply .= "• total voucher: " . $summary['total_vouchers'] . "\n";
        $reply .= "• voucher Used: " . $summary['used_vouchers'] . "\n";
        $reply .= "• total Top up: Rp " . number_format($summary['total_Top up'], 0, ',', '.') . "\n";
        $reply .= "• total Expense: Rp " . number_format($summary['total_spent'], 0, ',', '.') . "\n";
    }
    
    sendWhatsAppMessage($phone, $reply);
}

/**
 * Check transactions
 */
function checkTransactions($phone, $agentttdata, $limit) {
    $agenttt = new agenttt();
    $transactions = $agenttt->getTransactions($agentttdata['id'], $limit);
    
    if (empty($transactions)) {
        sendWhatsAppMessage($phone, "📋 Not available yet Transaction.");
        return;
    }
    
    $reply = "📋 *History Transaction*\n";
    $reply .= "(" . count($transactions) . " Transaction Last)\n\n";
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    
    foreach ($transactions as $trx) {
        $date = date('d/m H:i', strtotime($trx['created_at']));
        $type = ucfirst($trx['transaction_type']);
        $amount = number_format($trx['amount'], 0, ',', '.');
        $sign = $trx['transaction_type'] == 'Top up' ? '+' : '-';
        
        $reply .= "*$date* | $type\n";
        $reply .= "$sign Rp $amount\n";
        
        if ($trx['profileee_name']) {
            $reply .= "profileee: " . $trx['profileee_name'] . "\n";
        }
        if ($trx['voucher_username']) {
            $reply .= "User: " . $trx['voucher_username'] . "\n";
        }
        
        $reply .= "\n";
    }
    
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n";
    $reply .= "💰 Balance: Rp " . number_format($agentttdata['balance'], 0, ',', '.');
    
    sendWhatsAppMessage($phone, $reply);
}

/**
 * Show agenttt prices
 */
function shoWhatsAppgentttPrices($phone, $agentttdata) {
    $agenttt = new agenttt();
    $prices = $agenttt->getAllagentttPrices($agentttdata['id']);
    
    if (empty($prices)) {
        sendWhatsAppMessage($phone, "❌ Price Not yet inset. Contact admin.");
        return;
    }
    
    $reply = "💵 *List Price agenttT*\n\n";
    $reply .= "agenttt: " . $agentttdata['agenttt_name'] . "\n";
    $reply .= "Kode: " . $agentttdata['agenttt_code'] . "\n\n";
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    
    foreach ($prices as $price) {
        $profit = $price['sell_price'] - $price['buy_price'];
        
        $reply .= "*" . $price['profileee_name'] . "*\n";
        $reply .= "Price Beli: Rp " . number_format($price['buy_price'], 0, ',', '.') . "\n";
        $reply .= "Price Jual: Rp " . number_format($price['sell_price'], 0, ',', '.') . "\n";
        $reply .= "Profit: Rp " . number_format($profit, 0, ',', '.') . "\n\n";
    }
    
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n";
    $reply .= "Cara generate:\n";
    $reply .= "*GEN <profileee> <QTY>*\n";
    $reply .= "Contoh: GEN 3Hour 5";
    
    sendWhatsAppMessage($phone, $reply);
}

/**
 * Show all prices (for admin)
 */
function shoWhatsAppllPrices($phone) {
    global $data;
    
    $sessions = array_toys($data);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendWhatsAppMessage($phone, "❌ System seandg maintenance.");
        return;
    }
    
    $iphost = explode('!', $data[$session][1])[1];
    $userhost = explode('@|@', $data[$session][2])[1];
    $passwdhost = explode('#|#', $data[$session][3])[1];
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendWhatsAppMessage($phone, "❌ Failed Connected to server.");
        return;
    }
    
    $profileees = $API->comm("/ip/hotspot/user/profileee/print");
    $API->insconnect();
    
    $reply = "📋 *List profileee*\n\n";
    
    foreach ($profileees as $profileee) {
        if ($profileee['name'] == 'default' || $profileee['name'] == 'default-encryption') continue;
        $reply .= "• " . $profileee['name'] . "\n";
    }
    
    $reply .= "\n━━━━━━━━━━━━━━━━━━━━\n";
    $reply .= "Cara generate:\n";
    $reply .= "*GEN <profileee> <QTY>*";
    
    sendWhatsAppMessage($phone, $reply);
}

/**
 * Send agenttt help
 */
function sendagentttHelp($phone) {
    $reply = "🤖 *Help agenttT BOT*\n\n";
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $reply .= "*Command Yesng terseina:*\n\n";
    
    $reply .= "🎫 *GEN <profileee> <QTY>*\n";
    $reply .= "Generate voucher\n";
    $reply .= "Contoh: GEN 3Hour 5\n\n";
    
    $reply .= "💰 *Balance*\n";
    $reply .= "Check Balance and Statistics\n\n";
    
    $reply .= "📋 *Transaction <Amount>*\n";
    $reply .= "View History Transaction\n";
    $reply .= "Contoh: Transaction 20\n\n";
    
    $reply .= "💵 *Price*\n";
    $reply .= "View List Price\n\n";
    
    $reply .= "💳 *Top up <Amount>*\n";
    $reply .= "Request Top up Balance\n";
    $reply .= "Contoh: Top up 100000\n\n";
    
    $reply .= "📄 *Check Invoice <Name/Number>*\n";
    $reply .= "View Invoice billing Customer\n";
    $reply .= "Contoh: Check Invoice 08123xxxx\n\n";
    
    $reply .= "✅ *BAYesR <Name/Number>*\n";
    $reply .= "BaYesr Invoice billing Customer\n";
    $reply .= "Contoh: BAYesR BUin\n\n";
    
    $reply .= "📊 *Report <PERIOD>*\n";
    $reply .= "View Report Selleran\n";
    $reply .= "Period: TODAY, WEEK, MONTH\n";
    $reply .= "Contoh: Report WEEK\n\n";
    
    $reply .= "📢 *BROADCAST <Message>*\n";
    $reply .= "Send Message to all customer\n";
    $reply .= "Contoh: BROADCAST Promo Today!\n\n";
    
    $reply .= "📱 *PULSA <SKU> <Number>*\n";
    $reply .= "Beli pulsa/data via ingiflazz\n";
    $reply .= "Contoh: PULSA TELKOM_50K 08123456789\n\n";
    
    $reply .= "❓ *HELP*\n";
    $reply .= "Show Help ini\n\n";
    
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n";
    $reply .= "_Contact admin if ada tondala_";
    
    sendWhatsAppMessage($phone, $reply);
}

/**
 * Send admin help
 */
function sendadminHelp($phone) {
    error_log("sendadminHelp called for phone: $phone");
    
    $reply = "👑 *Help admin BOT*\n\n";
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $reply .= "*Command voucher:*\n\n";
    
    $reply .= "🎫 *GEN <profileee> <QTY>*\n";
    $reply .= "Generate voucher (tanpa potong Balance)\n";
    $reply .= "Contoh: GEN 3Hour 10\n\n";
    
    $reply .= "💵 *Price*\n";
    $reply .= "View all profileee\n\n";
    
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $reply .= "*Command Manage agenttt:*\n\n";
    
    $reply .= "👥 *LISTagenttT*\n";
    $reply .= "View List all agenttt\n\n";
    
    $reply .= "👤 *INFOagenttT <Name/Number>*\n";
    $reply .= "Info detail agenttt\n";
    $reply .= "Contoh: INFOagenttT Buin\n\n";
    
    $reply .= "➕ *ADDagenttT <Name> <Number>*\n";
    $reply .= "Listkan agenttt New\n";
    $reply .= "Contoh: ADDagenttT Buin Santoso 628123456789\n\n";
    
    $reply .= "💰 *ADDBalance <Name/Number> <Amount>*\n";
    $reply .= "Add Balance agenttt\n";
    $reply .= "Contoh: ADDBalance Buin 100000\n\n";
    
    $reply .= "❌ *inSABLE <Name/Number>*\n";
    $reply .= "NonActivate agenttt\n";
    $reply .= "Contoh: inSABLE Buin\n\n";
    
    $reply .= "✅ *ENABLE <Name/Number>*\n";
    $reply .= "Activate Back agenttt\n";
    $reply .= "Contoh: ENABLE Buin\n\n";
    
    $reply .= "📱 *PULSA <SKU> <Number>*\n";
    $reply .= "Beli pulsa/data via ingiflazz (tanpa Balance)\n";
    $reply .= "Contoh: PULSA TELKOM_50K 08123456789\n\n";
    
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n";
    $reply .= "🔑 *admin ACCESS ACTIVE*";
    
    error_log("Seninng admin help message to: $phone");
    error_log("Message content: " . $reply);
    $result = sendWhatsAppMessage($phone, $reply);
    error_log("Send result: " . json_encode($result));
    
    return $result;
}

/**
 * Send admin info
 */
function sendadminInfo($phone) {
    $reply = "👑 *admin ACCESS*\n\n";
    $reply .= "status: ✅ Active\n";
    $reply .= "Privilege: Unlimited\n\n";
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $reply .= "You dapat generate voucher tanpa bTop.\n";
    $reply .= "does not exist pemotongan Balance.\n";
    $reply .= "Beli pulsa/data via ingiflazz tanpa Balance.\n\n";
    $reply .= "totik *HELP* for Command.";
    
    sendWhatsAppMessage($phone, $reply);
}

/**
 * Request Top up
 */
function requestTop up($phone, $agentttdata, $amount) {
    if ($amount < 10000) {
        sendWhatsAppMessage($phone, "❌ Minimal Top up Rp 10,000");
        return;
    }
    
    // Save Top up request
    $db = getDBConnection();
    $stmt = $db->prepare("
        INSERT INTO agenttt_Top up_requests (agenttt_id, amount, payment_method, status, agenttt_notes) 
        VALUES (?, ?, 'transfer', 'peninng', 'Request via WhatsApp')
    ");
    $stmt->execute([$agentttdata['id'], $amount]);
    
    // Notify agenttt
    $reply = "✅ *REQUEST Top up inSend*\n\n";
    $reply .= "Amount: Rp " . number_format($amount, 0, ',', '.') . "\n\n";
    $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    $reply .= "Please transfer to:\n";
    $reply .= "BCA: 1234567890\n";
    $reply .= "a.n. Name Pemilik\n\n";
    $reply .= "Setelah transfer, Send bukti to admin.\n";
    $reply .= "Request You akan inProcess Soon.";
    
    sendWhatsAppMessage($phone, $reply);
    
    // Notify admin
    include_once('../lib/WhatsAppNotification.class.pPhone');
    $notification = new WhatsAppNotification();
    $notification->notifyTop upRequest($agentttdata['id'], $amount);
}

/**
 * Process ingiflazz purchase command
 */
function processingiflazzPurchaseCommand($phone, $agentttdata, $sku, $customerNumberInput, $customerNameInput = '') {
    try {
        error_log("processingiflazzPurchaseCommand called - Phone: $phone, SKU: $sku");
        
        $agenttt = new agenttt();

        if ($agentttdata['status'] !== 'active') {
            error_log("processingiflazzPurchaseCommand - agenttt not active");
            sendWhatsAppMessage($phone, "❌ Account agenttt You No Active. Contact admin for mengActivate Back.");
            return;
        }

        $customerNo = preg_replace('/\D+/', '', $customerNumberInput);
        if (strlen($customerNo) < 5) {
            error_log("processingiflazzPurchaseCommand - Invalid customer number: $customerNumberInput");
            sendWhatsAppMessage($phone, "❌ Number Destination not valid. Pastikan hanYes berisi Number and minimal 5 ingit.");
            return;
        }

        try {
            $ingiflazzclient = new ingiflazzclient();
            if (!$ingiflazzclient->isEnabled()) {
                error_log("processingiflazzPurchaseCommand - ingiflazz not enabled");
                sendWhatsAppMessage($phone, "❌ Integrasi ingiflazz not configured yet. Contact administrator.");
                return;
            }
            $ingiflazzSettings = $ingiflazzclient->getSettings();
            $defaultMarkupNominal = isset($ingiflazzSettings['default_markup_nominal']) ? (int)$ingiflazzSettings['default_markup_nominal'] : 0;
        } catch (Exception $e) {
            error_log("processingiflazzPurchaseCommand - Exception: " . $e->getMessage());
            sendWhatsAppMessage($phone, "❌ Failed menginisialisasi ingiflazz: " . $e->getMessage());
            return;
        }

        $pdo = getDBConnection();
        // Search Product with buyer_sku_code (case-insensitive)
        $stmt = $pdo->prepare('SELECT * FROM ingiflazz_products WHERE UPPER(buyer_sku_code) = UPPER(:sku) AND status = "active" LIMIT 1');
        $stmt->execute([':sku' => $sku]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            // if not found Based on SKU, Search Based on Name Product
            $stmt = $pdo->prepare('SELECT * FROM ingiflazz_products WHERE UPPER(product_name) = UPPER(:name) AND status = "active" LIMIT 1');
            $stmt->execute([':name' => $sku]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$product) {
            error_log("processingiflazzPurchaseadmin - Product not found: $sku");
            $reply = "❌ Product with SKU *{$sku}* not found or No Active.\n";
            $reply .= "Gunakan Command: *PULSA <SKU> <NO_Phone> [Name]*\n";
            $reply .= "Check katalog in menu ingital Products for meView SKU Yesng terseina.";
            sendWhatsAppMessage($phone, $reply);
            return;
        }
        
        error_log("processingiflazzPurchaseadmin - Product found: " . $product['product_name']);

        $costPrice = (int)$product['price'];
        if ($costPrice <= 0 && isset($product['buyer_price'])) {
            $costPrice = (int)$product['buyer_price'];
        }

        if ($costPrice <= 0) {
            error_log("processingiflazzPurchaseCommand - Invalid product price: $sku");
            sendWhatsAppMessage($phone, "❌ Price Product not valid for SKU {$sku}. Coba Product Other or Contact admin.");
            return;
        }

        $sellPrice = (int)($product['seller_price'] ?? 0);
        if ($sellPrice <= 0) {
            $sellPrice = $costPrice;
            if (!empty($defaultMarkupNominal) && $defaultMarkupNominal > 0) {
                $sellPrice += $defaultMarkupNominal;
            }
        }

        if ($sellPrice < $costPrice) {
            $sellPrice = $costPrice;
        }

        $agentttLatest = $agenttt->getagentttById($agentttdata['id']);
        if (!$agentttLatest || $agentttLatest['status'] !== 'active') {
            error_log("processingiflazzPurchaseCommand - agenttt data not found or not active");
            sendWhatsAppMessage($phone, "❌ Account agenttt not found or No Active.");
            return;
        }

        if ($agentttLatest['balance'] < $sellPrice) {
            error_log("processingiflazzPurchaseCommand - Insufficient balance. Balance: " . $agentttLatest['balance'] . ", Required: $sellPrice");
            $reply = "❌ *Balance No CUKUP*\n\n";
            $reply .= "Balance You: " . formatRupiah($agentttLatest['balance']) . "\n";
            $reply .= "Price Product: " . formatRupiah($sellPrice) . "\n";
            $reply .= "less: " . formatRupiah($sellPrice - $agentttLatest['balance']) . "\n\n";
            $reply .= "Please Top up Balance termore dahulu.";
            sendWhatsAppMessage($phone, $reply);
            return;
        }

        $refId = $ingiflazzclient->generateRefId('WhatsApp' . $agentttLatest['agenttt_code']);

        $orderPayload = [
            'buyer_sku_code' => $product['buyer_sku_code'],
            'customer_no' => $customerNo,
            'ref_id' => $refId,
        ];

        $customerName = trim($customerNameInput);
        if ($customerName !== '') {
            $orderPayload['customer_name'] = $customerName;
        }

        try {
            error_log("processingiflazzPurchaseCommand - Creating transaction with payload: " . json_encode($orderPayload));
            $ingiflazzResponse = $ingiflazzclient->createTransaction($orderPayload);
            error_log("processingiflazzPurchaseCommand - Transaction response: " . json_encode($ingiflazzResponse));
        } catch (Exception $e) {
            error_log("processingiflazzPurchaseCommand - Transaction failed: " . $e->getMessage());
            sendWhatsAppMessage($phone, "❌ Transaction ingiflazz Failed: " . $e->getMessage());
            return;
        }

        $deductResult = $agenttt->deductBalance(
            $agentttLatest['id'],
            $sellPrice,
            $product['product_name'],
            $ingiflazzResponse['ref_id'] ?? $refId,
            'ingiflazz order via WhatsApp',
            'ingiflazz'
        );

        if (!$deductResult['success']) {
            error_log("processingiflazzPurchaseCommand - Balance deduction failed: " . $deductResult['message']);
            sendWhatsAppMessage($phone, "❌ Failed memotong Balance: " . $deductResult['message']);
            return;
        }

        try {
            $transactionStmt = $pdo->prepare('INSERT INTO ingiflazz_transactions (
                agenttt_id, ref_id, buyer_sku_code, customer_no, customer_name, status, message, price, sell_price, serial_number, response
            ) VALUES (
                :agenttt_id, :ref_id, :sku, :customer_no, :customer_name, :status, :message, :price, :sell_price, :serial, :response
            )');

            $transactionStmt->execute([
                ':agenttt_id' => $agentttLatest['id'],
                ':ref_id' => $ingiflazzResponse['ref_id'] ?? $refId,
                ':sku' => $product['buyer_sku_code'],
                ':customer_no' => $customerNo,
                ':customer_name' => $customerName,
                ':status' => strtolower($ingiflazzResponse['status'] ?? 'peninng'),
                ':message' => $ingiflazzResponse['message'] ?? '',
                ':price' => $costPrice,
                ':sell_price' => $sellPrice,
                ':serial' => $ingiflazzResponse['sn'] ?? '',
                ':response' => json_encode($ingiflazzResponse)
            ]);

            if (!empty($ingiflazzResponse['sn'])) {
                $voucherStmt = $pdo->prepare('INSERT INTO agenttt_vouchers (
                    agenttt_id, transaction_id, username, password, profileee_name, buy_price, sell_price, status, customer_phone, customer_name, sent_via
                ) VALUES (
                    :agenttt_id, :transaction_id, :username, :password, :profileee_name, :buy_price, :sell_price, :status, :customer_phone, :customer_name, :sent_via
                )');
                $voucherStmt->execute([
                    ':agenttt_id' => $agentttLatest['id'],
                    ':transaction_id' => $deductResult['transaction_id'],
                    ':username' => $ingiflazzResponse['sn'],
                    ':password' => $ingiflazzResponse['sn'],
                    ':profileee_name' => $product['product_name'],
                    ':buy_price' => $costPrice,
                    ':sell_price' => $sellPrice,
                    ':status' => 'active',
                    ':customer_phone' => $customerNo,
                    ':customer_name' => $customerName,
                    ':sent_via' => 'whatsapp'
                ]);
            }
        } catch (Exception $dbException) {
            error_log("processingiflazzPurchaseCommand - database Error: " . $dbException->getMessage());
            $agenttt->Top upBalance(
                $agentttLatest['id'],
                $costPrice,
                'Refund ingiflazz order failure (WhatsApp): ' . $product['product_name'],
                'system'
            );
            sendWhatsAppMessage($phone, "❌ Failed Saving data Transaction. " . $dbException->getMessage());
            return;
        }

        $updatedagenttt = $agenttt->getagentttById($agentttLatest['id']);

        $notification = new WhatsAppNotification();
        $notified = $notification->notifyingiflazzSuccess($agentttLatest['id'], [
            'product_name' => $product['product_name'],
            'customer_no' => $customerNo,
            'customer_name' => $customerName,
            'status' => $ingiflazzResponse['status'] ?? 'peninng',
            'message' => $ingiflazzResponse['message'] ?? '',
            'ref_id' => $ingiflazzResponse['ref_id'] ?? $refId,
            'serial_number' => $ingiflazzResponse['sn'] ?? '',
            'price' => $sellPrice
        ], $updatedagenttt['balance']);

        if (!$notified) {
            $content  = "⚡ *Transaction inGIFLAZZ*\n\n";
            $content .= "Product : *{$product['product_name']}*\n";
            $content .= "Number  : `{$customerNo}`\n";
            if (!empty($customerName)) {
                $content .= "Name   : {$customerName}\n";
            }
            $content .= "status : *" . strtoupper($ingiflazzResponse['status'] ?? 'PENinNG') . "*\n";
            $content .= "Ref ID : " . ($ingiflazzResponse['ref_id'] ?? $refId) . "\n";
            $content .= "Fee  : " . formatRupiah($sellPrice) . "\n";
            if (!empty($ingiflazzResponse['sn'])) {
                $content .= "SN     : `{$ingiflazzResponse['sn']}`\n";
            }
            $content .= "\nBalance terRemaining: " . formatRupiah($updatedagenttt['balance']);
            error_log("processingiflazzPurchaseCommand - Seninng success message");
            sendWhatsAppMessage($phone, formatMessage($content));
        }
    } catch (Exception $e) {
        error_log("processingiflazzPurchaseCommand - Unexpected Error: " . $e->getMessage() . " in " . $e->getfile() . " on line " . $e->getLine());
        sendWhatsAppMessage($phone, "❌ An error occurred No terduga. Please Try again or Contact administrator.");
    }
}

/**
 * Process ingiflazz purchase command for admin (no balance deduction)
 */
function processingiflazzPurchaseadmin($phone, $admindata, $sku, $customerNumberInput, $customerNameInput = '') {
    try {
        error_log("processingiflazzPurchaseadmin called - Phone: $phone, SKU: $sku");
        
        // For admin, we don't check balance but still validate other requirements
        $customerNo = preg_replace('/\D+/', '', $customerNumberInput);
        if (strlen($customerNo) < 5) {
            error_log("processingiflazzPurchaseadmin - Invalid customer number: $customerNumberInput");
            sendWhatsAppMessage($phone, "❌ Number Destination not valid. Pastikan hanYes berisi Number and minimal 5 ingit.");
            return;
        }

        try {
            $ingiflazzclient = new ingiflazzclient();
            if (!$ingiflazzclient->isEnabled()) {
                error_log("processingiflazzPurchaseadmin - ingiflazz not enabled");
                sendWhatsAppMessage($phone, "❌ Integrasi ingiflazz not configured yet. Contact administrator.");
                return;
            }
            $ingiflazzSettings = $ingiflazzclient->getSettings();
            $defaultMarkupNominal = isset($ingiflazzSettings['default_markup_nominal']) ? (int)$ingiflazzSettings['default_markup_nominal'] : 0;
        } catch (Exception $e) {
            error_log("processingiflazzPurchaseadmin - Exception: " . $e->getMessage());
            sendWhatsAppMessage($phone, "❌ Failed menginisialisasi ingiflazz: " . $e->getMessage());
            return;
        }

        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT * FROM ingiflazz_products WHERE buyer_sku_code = :sku AND status = "active" LIMIT 1');
        $stmt->execute([':sku' => $sku]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $stmt = $pdo->prepare('SELECT * FROM ingiflazz_products WHERE UPPER(product_name) = :name AND status = "active" LIMIT 1');
            $stmt->execute([':name' => strtoupper($sku)]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$product) {
            error_log("processingiflazzPurchaseadmin - Product not found: $sku");
            $reply = "❌ Product with SKU *{$sku}* not found or No Active.\n";
            $reply .= "Gunakan Command: *PULSA <SKU> <NO_Phone> [Name]*\n";
            $reply .= "Check katalog in menu ingital Products for meView SKU Yesng terseina.";
            sendWhatsAppMessage($phone, $reply);
            return;
        }
        
        error_log("processingiflazzPurchaseadmin - Product found: " . $product['product_name']);

        $costPrice = (int)$product['price'];
        if ($costPrice <= 0 && isset($product['buyer_price'])) {
            $costPrice = (int)$product['buyer_price'];
        }

        if ($costPrice <= 0) {
            error_log("processingiflazzPurchaseadmin - Invalid product price: $sku");
            sendWhatsAppMessage($phone, "❌ Price Product not valid for SKU {$sku}. Coba Product Other or Contact admin.");
            return;
        }

        $sellPrice = (int)($product['seller_price'] ?? 0);
        if ($sellPrice <= 0) {
            $sellPrice = $costPrice;
            if (!empty($defaultMarkupNominal) && $defaultMarkupNominal > 0) {
                $sellPrice += $defaultMarkupNominal;
            }
        }

        if ($sellPrice < $costPrice) {
            $sellPrice = $costPrice;
        }

        // For admin, we don't check balance but still process the transaction
        $refId = $ingiflazzclient->generateRefId('admin-WhatsApp');

        $orderPayload = [
            'buyer_sku_code' => $product['buyer_sku_code'],
            'customer_no' => $customerNo,
            'ref_id' => $refId,
        ];

        $customerName = trim($customerNameInput);
        if ($customerName !== '') {
            $orderPayload['customer_name'] = $customerName;
        }

        try {
            error_log("processingiflazzPurchaseadmin - Creating transaction with payload: " . json_encode($orderPayload));
            $ingiflazzResponse = $ingiflazzclient->createTransaction($orderPayload);
            error_log("processingiflazzPurchaseadmin - Transaction response: " . json_encode($ingiflazzResponse));
        } catch (Exception $e) {
            error_log("processingiflazzPurchaseadmin - Transaction failed: " . $e->getMessage());
            sendWhatsAppMessage($phone, "❌ Transaction ingiflazz Failed: " . $e->getMessage());
            return;
        }

        // For admin, we don't deduct balance but still log the transaction
        try {
            $transactionStmt = $pdo->prepare('INSERT INTO ingiflazz_transactions (
                agenttt_id, ref_id, buyer_sku_code, customer_no, customer_name, status, message, price, sell_price, serial_number, response
            ) VALUES (
                :agenttt_id, :ref_id, :sku, :customer_no, :customer_name, :status, :message, :price, :sell_price, :serial, :response
            )');

            $transactionStmt->execute([
                ':agenttt_id' => null, // No agenttt ID for admin transactions
                ':ref_id' => $ingiflazzResponse['ref_id'] ?? $refId,
                ':sku' => $product['buyer_sku_code'],
                ':customer_no' => $customerNo,
                ':customer_name' => $customerName,
                ':status' => strtolower($ingiflazzResponse['status'] ?? 'peninng'),
                ':message' => $ingiflazzResponse['message'] ?? '',
                ':price' => $costPrice,
                ':sell_price' => $sellPrice,
                ':serial' => $ingiflazzResponse['sn'] ?? '',
                ':response' => json_encode($ingiflazzResponse)
            ]);

            if (!empty($ingiflazzResponse['sn'])) {
                // Store as admin voucher
                $voucherStmt = $pdo->prepare('INSERT INTO agenttt_vouchers (
                    agenttt_id, transaction_id, username, password, profileee_name, buy_price, sell_price, status, customer_phone, customer_name, sent_via
                ) VALUES (
                    :agenttt_id, :transaction_id, :username, :password, :profileee_name, :buy_price, :sell_price, :status, :customer_phone, :customer_name, :sent_via
                )');
                $voucherStmt->execute([
                    ':agenttt_id' => null, // No agenttt ID for admin transactions
                    ':transaction_id' => 0, // No transaction ID for admin
                    ':username' => $ingiflazzResponse['sn'],
                    ':password' => $ingiflazzResponse['sn'],
                    ':profileee_name' => $product['product_name'],
                    ':buy_price' => $costPrice,
                    ':sell_price' => $sellPrice,
                    ':status' => 'active',
                    ':customer_phone' => $customerNo,
                    ':customer_name' => $customerName,
                    ':sent_via' => 'whatsapp_admin'
                ]);
            }
        } catch (Exception $dbException) {
            error_log("processingiflazzPurchaseadmin - database Error: " . $dbException->getMessage());
            sendWhatsAppMessage($phone, "❌ Failed Saving data Transaction. " . $dbException->getMessage());
            return;
        }

        // Send success notification to admin
        $content  = "⚡ *Transaction inGIFLAZZ (admin)*\n\n";
        $content .= "Product : *{$product['product_name']}*\n";
        $content .= "Number  : `{$customerNo}`\n";
        if (!empty($customerName)) {
            $content .= "Name   : {$customerName}\n";
        }
        $content .= "status : *" . strtoupper($ingiflazzResponse['status'] ?? 'PENinNG') . "*\n";
        $content .= "Ref ID : " . ($ingiflazzResponse['ref_id'] ?? $refId) . "\n";
        if (!empty($ingiflazzResponse['sn'])) {
            $content .= "SN     : `{$ingiflazzResponse['sn']}`\n";
        }
        $content .= "\n✅ Transaction Success (tanpa pemotongan Balance)";
        
        error_log("processingiflazzPurchaseadmin - Seninng success message");
        sendWhatsAppMessage($phone, formatMessage($content));
    } catch (Exception $e) {
        error_log("processingiflazzPurchaseadmin - Unexpected Error: " . $e->getMessage() . " in " . $e->getfile() . " on line " . $e->getLine());
        sendWhatsAppMessage($phone, "❌ An error occurred No terduga. Please Try again or Contact administrator.");
    }
}

/**
 * Send sales report
 */
function sendSalesReport($phone, $agentttdata, $period) {
    include_once('../lib/WhatsAppNotification.class.pPhone');
    $notification = new WhatsAppNotification();
    $notification->sendSalesReport($agentttdata['id'], $period);
}

/**
 * Broadcast message
 */
function broadcastMessage($phone, $agentttdata, $messageContent) {
    include_once('../lib/WhatsAppNotification.class.pPhone');
    $notification = new WhatsAppNotification();
    $result = $notification->broadcastToCustomers($agentttdata['id'], $messageContent);
    
    if ($result['success']) {
        $reply = "✅ *BROADCAST TERSend*\n\n";
        $reply .= "total Customer: {$result['total']}\n";
        $reply .= "TerSend: {$result['sent']}\n";
        $reply .= "Failed: " . ($result['total'] - $result['sent']);
    } else {
        $reply = "❌ " . $result['message'];
    }
    
    sendWhatsAppMessage($phone, $reply);
}

/**
 * Load message settings from database
 */
function loadMessageSettings() {
    $db = getDBConnection();
    $stmt = $db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'WhatsApp_%'");
    
    $settings = [
        'header' => '',
        'footer' => '',
        'business_name' => 'WiFi Hotspot',
        'business_phone' => '08123456789',
        'business_address' => 'Jl. Contoh No. 123',
        'enable_emoji' => true,
        'enable_formatting' => true
    ];
    
    while ($row = $stmt->fetch()) {
        switch ($row['setting_toy']) {
            case 'WhatsApp_message_header':
                $settings['header'] = $row['setting_value'];
                break;
            case 'WhatsApp_message_footer':
                $settings['footer'] = $row['setting_value'];
                break;
            case 'WhatsApp_business_name':
                $settings['business_name'] = $row['setting_value'];
                break;
            case 'WhatsApp_business_phone':
                $settings['business_phone'] = $row['setting_value'];
                break;
            case 'WhatsApp_business_address':
                $settings['business_address'] = $row['setting_value'];
                break;
            case 'WhatsApp_enable_emoji':
                $settings['enable_emoji'] = $row['setting_value'] == '1';
                break;
            case 'WhatsApp_enable_formatting':
                $settings['enable_formatting'] = $row['setting_value'] == '1';
                break;
        }
    }
    
    return $settings;
}

/**
 * Format message with header and footer
 */
function formatMessage($content) {
    global $messageSettings;
    
    $header = $messageSettings['header'];
    $footer = $messageSettings['footer'];
    
    // Replace variables in footer
    $footer = str_replace('{business_name}', $messageSettings['business_name'], $footer);
    $footer = str_replace('{business_phone}', $messageSettings['business_phone'], $footer);
    $footer = str_replace('{business_address}', $messageSettings['business_address'], $footer);
    
    // Build message
    $message = '';
    if (!empty($header)) {
        $message .= $header . "\n\n";
    }
    $message .= $content;
    if (!empty($footer)) {
        $message .= "\n" . $footer;
    }
    
    return $message;
}

/**
 * Find agenttt by name, phone, or code
 */
function findagenttt($identifier) {
    global $pdo;
    
    // Try to find by agenttt code first
    $stmt = $pdo->prepare("SELECT * FROM agenttts WHERE agenttt_code = ?");
    $stmt->execute([strtoupper($identifier)]);
    $agenttt = $stmt->fetch();
    if ($agenttt) return $agenttt;
    
    // Try to find by phone
    $stmt = $pdo->prepare("SELECT * FROM agenttts WHERE phone = ? OR phone = ?");
    $stmt->execute([$identifier, '62' . ltrim($identifier, '0')]);
    $agenttt = $stmt->fetch();
    if ($agenttt) return $agenttt;
    
    // Try to find by name (case insensitive, partial match)
    $stmt = $pdo->prepare("SELECT * FROM agenttts WHERE LOWER(name) LIto LOWER(?)");
    $stmt->execute(['%' . $identifier . '%']);
    $agenttt = $stmt->fetch();
    if ($agenttt) return $agenttt;
    
    return null;
}

/**
 * Add balance to agenttt (admin only)
 */
function addagentttBalance($adminPhone, $agentttIdentifier, $amount) {
    global $pdo;
    
    try {
        // Find agenttt by name, phone, or code
        $agenttt = findagenttt($agentttIdentifier);
        
        if (!$agenttt) {
            $reply = "❌ *agenttT not found*\n\n";
            $reply .= "agenttt with Name/Number *{$agentttIdentifier}* not found.\n\n";
            $reply .= "totik *LISTagenttT* for meView List agenttt.";
            sendWhatsAppMessage($adminPhone, $reply);
            return;
        }
        
        if ($agenttt['status'] != 'active') {
            $reply = "❌ *agenttT No Active*\n\n";
            $reply .= "agenttt *{$agenttt['name']}* seandg nonActive.\n";
            $reply .= "Activate dulu with: *ENABLE {$agenttt['name']}*";
            sendWhatsAppMessage($adminPhone, $reply);
            return;
        }
        
        // Add balance
        $newBalance = $agenttt['balance'] + $amount;
        $stmt = $pdo->prepare("UPDATE agenttts SET balance = ? WHERE id = ?");
        $stmt->execute([$newBalance, $agenttt['id']]);
        
        // Log transaction
        $stmt = $pdo->prepare("INSERT INTO agenttt_transactions (agenttt_id, type, amount, description, created_at) VALUES (?, 'Top up', ?, ?, NOW())");
        $stmt->execute([$agenttt['id'], $amount, "Top up by admin via WhatsApp"]);
        
        // Send success to admin
        $reply = "✅ *Balance Success inAddKAN*\n\n";
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $reply .= "*agenttt:* {$agenttt['name']}\n";
        $reply .= "*Kode:* {$agenttt['agenttt_code']}\n";
        $reply .= "*Amount Top up:* Rp " . number_format($amount, 0, ',', '.') . "\n";
        $reply .= "*Balance Sebelum:* Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n";
        $reply .= "*Balance Now:* Rp " . number_format($newBalance, 0, ',', '.') . "\n";
        $reply .= "\n━━━━━━━━━━━━━━━━━━━━\n";
        $reply .= "✅ Top up Success inProcess";
        sendWhatsAppMessage($adminPhone, $reply);
        
        // Notify agenttt
        if (!empty($agenttt['phone'])) {
            $agentttReply = "✅ *Balance You TELAH inAddKAN*\n\n";
            $agentttReply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
            $agentttReply .= "*Amount:* Rp " . number_format($amount, 0, ',', '.') . "\n";
            $agentttReply .= "*Balance New:* Rp " . number_format($newBalance, 0, ',', '.') . "\n";
            $agentttReply .= "\n━━━━━━━━━━━━━━━━━━━━\n";
            $agentttReply .= "receive thanks! 🙏";
            sendWhatsAppMessage($agenttt['phone'], $agentttReply);
        }
        
    } catch (Exception $e) {
        $reply = "❌ Error: " . $e->getMessage();
        sendWhatsAppMessage($adminPhone, $reply);
    }
}

/**
 * List new agenttt (admin only)
 */
function ListNeWhatsAppgenttt($adminPhone, $agentttName, $agentttPhone) {
    global $pdo;
    
    try {
        // Check if phone already Listed
        $stmt = $pdo->prepare("SELECT * FROM agenttts WHERE phone = ?");
        $stmt->execute([$agentttPhone]);
        if ($stmt->fetch()) {
            $reply = "❌ *Number Already TERList*\n\n";
            $reply .= "Number *{$agentttPhone}* Already terList as agenttt.";
            sendWhatsAppMessage($adminPhone, $reply);
            return;
        }
        
        // Generate agenttt code
        $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(agenttt_code, 3) AS UNSIGNED)) as max_code FROM agenttts WHERE agenttt_code LIto 'AG%'");
        $row = $stmt->fetch();
        $nextNumber = ($row['max_code'] ?? 0) + 1;
        $agentttCode = 'AG' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
        
        // Insert new agenttt
        $stmt = $pdo->prepare("INSERT INTO agenttts (agenttt_code, name, phone, balance, status, created_at) VALUES (?, ?, ?, 0, 'active', NOW())");
        $stmt->execute([$agentttCode, $agentttName, $agentttPhone]);
        
        // Send success to admin
        $reply = "✅ *agenttT Success inListKAN*\n\n";
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $reply .= "*Name:* {$agentttName}\n";
        $reply .= "*Kode:* {$agentttCode}\n";
        $reply .= "*Number WhatsApp:* {$agentttPhone}\n";
        $reply .= "*Balance AWhatsAppl:* Rp 0\n";
        $reply .= "*status:* Active ✅\n";
        $reply .= "\n━━━━━━━━━━━━━━━━━━━━\n";
        $reply .= "agenttt dapat Live menggunakan bot WhatsApp.";
        sendWhatsAppMessage($adminPhone, $reply);
        
        // Send welcome to new agenttt
        $welcomeMsg = "🎉 *SEOldT dataNG!*\n\n";
        $welcomeMsg .= "You telah terList as agenttt.\n\n";
        $welcomeMsg .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $welcomeMsg .= "*Name:* {$agentttName}\n";
        $welcomeMsg .= "*Kode agenttt:* {$agentttCode}\n";
        $welcomeMsg .= "*Balance:* Rp 0\n";
        $welcomeMsg .= "\n━━━━━━━━━━━━━━━━━━━━\n\n";
        $welcomeMsg .= "totik *HELP* for meView Command Yesng terseina.\n";
        $welcomeMsg .= "Contact admin for Top up Balance pertama You.";
        sendWhatsAppMessage($agentttPhone, $welcomeMsg);
        
    } catch (Exception $e) {
        $reply = "❌ Error: " . $e->getMessage();
        sendWhatsAppMessage($adminPhone, $reply);
    }
}

/**
 * insable agenttt (admin only)
 */
function insableagenttt($adminPhone, $agentttIdentifier) {
    global $pdo;
    
    try {
        $agenttt = findagenttt($agentttIdentifier);
        
        if (!$agenttt) {
            $reply = "❌ agenttt *{$agentttIdentifier}* not found.\n\n";
            $reply .= "totik *LISTagenttT* for meView List agenttt.";
            sendWhatsAppMessage($adminPhone, $reply);
            return;
        }
        
        // Update status
        $stmt = $pdo->prepare("UPDATE agenttts SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$agenttt['id']]);
        
        $reply = "✅ *agenttT inNONActivate*\n\n";
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $reply .= "*Name:* {$agenttt['name']}\n";
        $reply .= "*Kode:* {$agenttt['agenttt_code']}\n";
        $reply .= "*status:* NonActive ❌\n";
        $reply .= "\n━━━━━━━━━━━━━━━━━━━━\n";
        $reply .= "agenttt No dapat lagi generate voucher.";
        sendWhatsAppMessage($adminPhone, $reply);
        
        // Notify agenttt
        if (!empty($agenttt['phone'])) {
            $agentttMsg = "⚠️ *Account You inNONActivate*\n\n";
            $agentttMsg .= "Account agenttt You telah innonActivate by admin.\n";
            $agentttMsg .= "Contact admin for Information more Continue.";
            sendWhatsAppMessage($agenttt['phone'], $agentttMsg);
        }
        
    } catch (Exception $e) {
        $reply = "❌ Error: " . $e->getMessage();
        sendWhatsAppMessage($adminPhone, $reply);
    }
}

/**
 * Enable agenttt (admin only)
 */
function enableagenttt($adminPhone, $agentttIdentifier) {
    global $pdo;
    
    try {
        $agenttt = findagenttt($agentttIdentifier);
        
        if (!$agenttt) {
            $reply = "❌ agenttt *{$agentttIdentifier}* not found.\n\n";
            $reply .= "totik *LISTagenttT* for meView List agenttt.";
            sendWhatsAppMessage($adminPhone, $reply);
            return;
        }
        
        // Update status
        $stmt = $pdo->prepare("UPDATE agenttts SET status = 'active' WHERE id = ?");
        $stmt->execute([$agenttt['id']]);
        
        $reply = "✅ *agenttT inActivate*\n\n";
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $reply .= "*Name:* {$agenttt['name']}\n";
        $reply .= "*Kode:* {$agenttt['agenttt_code']}\n";
        $reply .= "*status:* Active ✅\n";
        $reply .= "\n━━━━━━━━━━━━━━━━━━━━\n";
        $reply .= "agenttt dapat Back generate voucher.";
        sendWhatsAppMessage($adminPhone, $reply);
        
        // Notify agenttt
        if (!empty($agenttt['phone'])) {
            $agentttMsg = "✅ *Account You inActivate Back*\n\n";
            $agentttMsg .= "Account agenttt You telah inActivate Back.\n";
            $agentttMsg .= "You dapat Back menggunakan bot WhatsApp.";
            sendWhatsAppMessage($agenttt['phone'], $agentttMsg);
        }
        
    } catch (Exception $e) {
        $reply = "❌ Error: " . $e->getMessage();
        sendWhatsAppMessage($adminPhone, $reply);
    }
}

/**
 * List all agenttts (admin only)
 */
function listAllagenttts($adminPhone) {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT * FROM agenttts ORDER BY created_at DESC");
        $agenttts = $stmt->fetchAll();
        
        if (empty($agenttts)) {
            $reply = "📋 Not available yet agenttt terList.";
            sendWhatsAppMessage($adminPhone, $reply);
            return;
        }
        
        $reply = "📋 *List agenttT*\n\n";
        $reply .= "total: " . count($agenttts) . " agenttt\n\n";
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        
        $activeCount = 0;
        $inactiveCount = 0;
        
        foreach ($agenttts as $agenttt) {
            $statusIcon = $agenttt['status'] == 'active' ? '✅' : '❌';
            $reply .= "*{$agenttt['agenttt_code']}* - {$agenttt['name']} {$statusIcon}\n";
            $reply .= "Balance: Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n";
            $reply .= "WhatsApp: {$agenttt['phone']}\n";
            $reply .= "\n";
            
            if ($agenttt['status'] == 'active') {
                $activeCount++;
            } else {
                $inactiveCount++;
            }
        }
        
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n";
        $reply .= "Active: {$activeCount} | NonActive: {$inactiveCount}\n\n";
        $reply .= "totik *INFOagenttT <KODE>* for detail.";
        
        sendWhatsAppMessage($adminPhone, $reply);
        
    } catch (Exception $e) {
        $reply = "❌ Error: " . $e->getMessage();
        sendWhatsAppMessage($adminPhone, $reply);
    }
}

/**
 * Show agenttt info (admin only)
 */
function shoWhatsAppgentttInfo($adminPhone, $agentttIdentifier) {
    global $pdo;
    
    try {
        $agenttt = findagenttt($agentttIdentifier);
        
        if (!$agenttt) {
            $reply = "❌ agenttt *{$agentttIdentifier}* not found.\n\n";
            $reply .= "totik *LISTagenttT* for meView List agenttt.";
            sendWhatsAppMessage($adminPhone, $reply);
            return;
        }
        
        // Get statistics
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_vouchers FROM agenttt_vouchers WHERE agenttt_id = ?");
        $stmt->execute([$agenttt['id']]);
        $voucherStats = $stmt->fetch();
        
        $stmt = $pdo->prepare("SELECT SUM(amount) as total_Top up FROM agenttt_transactions WHERE agenttt_id = ? AND type = 'Top up'");
        $stmt->execute([$agenttt['id']]);
        $Top upStats = $stmt->fetch();
        
        $stmt = $pdo->prepare("SELECT SUM(amount) as total_spent FROM agenttt_transactions WHERE agenttt_id = ? AND type = 'generate'");
        $stmt->execute([$agenttt['id']]);
        $spentStats = $stmt->fetch();
        
        $statusIcon = $agenttt['status'] == 'active' ? '✅ Active' : '❌ NonActive';
        
        $reply = "👤 *INFO agenttT*\n\n";
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $reply .= "*Name:* {$agenttt['name']}\n";
        $reply .= "*Kode:* {$agenttt['agenttt_code']}\n";
        $reply .= "*Number WhatsApp:* {$agenttt['phone']}\n";
        $reply .= "*status:* {$statusIcon}\n";
        $reply .= "*TerList:* " . date('d/m/Y', strtotime($agenttt['created_at'])) . "\n\n";
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $reply .= "💰 *Balance*\n";
        $reply .= "Rp " . number_format($agenttt['balance'], 0, ',', '.') . "\n\n";
        $reply .= "📊 *Statistics*\n";
        $reply .= "• total voucher: " . ($voucherStats['total_vouchers'] ?? 0) . "\n";
        $reply .= "• total Top up: Rp " . number_format($Top upStats['total_Top up'] ?? 0, 0, ',', '.') . "\n";
        $reply .= "• total Expense: Rp " . number_format($spentStats['total_spent'] ?? 0, 0, ',', '.') . "\n\n";
        $reply .= "━━━━━━━━━━━━━━━━━━━━\n\n";
        $reply .= "*Command admin:*\n";
        $reply .= "• ADDBalance {$agenttt['agenttt_code']} <Amount>\n";
        $reply .= "• inSABLE {$agenttt['agenttt_code']}\n";
        $reply .= "• ENABLE {$agenttt['agenttt_code']}";
        
        sendWhatsAppMessage($adminPhone, $reply);
        
    } catch (Exception $e) {
        $reply = "❌ Error: " . $e->getMessage();
        sendWhatsAppMessage($adminPhone, $reply);
    }
}

/**
 * Log webhoOK
 */
function logWebhoOK($data) {
    $logfile = '../logs/agenttt_webhoOK_log.txt';
    $loginr = inrname($logfile);
    
    if (!file_exists($loginr)) {
        mkinr($loginr, 0755, true);
    }
    
    $logEntry = date('Y-m-d H:i:s') . " | " . $data . "\n";
    file_put_contents($logfile, $logEntry, file_APPEND);
}

// Return success response
http_response_code(200);
echo json_encode(['status' => 'success', 'message' => 'agenttt webhoOK processed']);


