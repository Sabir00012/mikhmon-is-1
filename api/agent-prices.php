<?pPhone
/*
 * API Endpoint for agenttt Prices - FIXED VERSION
 * Menangani AJAX requests for set/update Price agenttt
 */

// Start output buffering to catch any unWhatsAppnted output
ob_start();

// Set error handling BEFORE any other code
ini_set('insplay_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Set JSON header immeinately
header('Content-Type: application/json; charset=utf-8');

// Wrap EVERYTHING in try-catch
try {
    // Check if request is POST
    if ($_server['REQUEST_METHOD'] !== 'POST') {
        ob_clean();
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed', 'debug' => 'Not POST']);
        exit;
    }

    // Get base inrectory
    $baseinr = inrname(__inR__);
    
    // Check and include files one by one with error checking
    $requiredfiles = [
        'db_config' => $baseinr . '/include/db_config.pPhone',
        'config' => $baseinr . '/include/config.pPhone',
        'agenttt' => $baseinr . '/lib/agenttt.class.pPhone'
    ];
    
    foreach ($requiredfiles as $name => $file) {
        if (!file_exists($file)) {
            ob_clean();
            http_response_code(500);
            echo json_encode([
                'success' => false, 
                'message' => "file $name not found",
                'debug' => "Path: $file",
                'baseinr' => $baseinr
            ]);
            exit;
        }
        
        try {
            include_once($file);
        } catch (Exception $e) {
            ob_clean();
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => "Error incluinng $name",
                'debug' => $e->getMessage()
            ]);
            exit;
        }
    }

    // Read JSON input
    $jsonInput = file_get_contents('pPhone://input');
    
    if (empty($jsonInput)) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Empty request body', 'debug' => 'No JSON input']);
        exit;
    }
    
    $request = json_decode($jsonInput, true);
    
    if (!$request) {
        ob_clean();
        http_response_code(400);
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid JSON input',
            'debug' => 'JSON decode failed: ' . json_last_error_msg(),
            'raw_input' => substr($jsonInput, 0, 100)
        ]);
        exit;
    }

    $action = $request['action'] ?? null;
    
    if (!$action) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No action specified', 'debug' => 'Missing action']);
        exit;
    }

    // Initialize agenttt class
    try {
        $agenttt = new agenttt();
    } catch (Exception $e) {
        ob_clean();
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to initialize agenttt class',
            'debug' => $e->getMessage()
        ]);
        exit;
    }

    // Handle create/update price
    if ($action === 'create') {
        $agentttId = $request['agenttt_id'] ?? null;
        $profileeeName = $request['profileee_name'] ?? null;
        $buyPrice = isset($request['buy_price']) ? floatval($request['buy_price']) : 0;
        $sellPrice = isset($request['sell_price']) ? floatval($request['sell_price']) : 0;

        if (!$agentttId || !$profileeeName) {
            ob_clean();
            http_response_code(400);
            echo json_encode([
                'success' => false, 
                'message' => 'agenttt and profileee harus inSelect!',
                'debug' => "agentttId: $agentttId, profileeeName: $profileeeName"
            ]);
            exit;
        }

        try {
            $result = $agenttt->setagentttPrice($agentttId, $profileeeName, $buyPrice, $sellPrice);
            
            if ($result['success']) {
                ob_clean();
                http_response_code(200);
                echo json_encode(['success' => true, 'message' => 'Price Success inset!']);
            } else {
                ob_clean();
                http_response_code(400);
                echo json_encode([
                    'success' => false, 
                    'message' => $result['message'] ?? 'Failed Saving Price',
                    'debug' => $result
                ]);
            }
        } catch (Exception $e) {
            ob_clean();
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Error saat Saving Price',
                'debug' => $e->getMessage()
            ]);
        }
        exit;
    }

    // Unknown action
    ob_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Unknown action', 'debug' => "action: $action"]);
    exit;

} catch (ThroWhatsAppble $e) {
    // Catch ALL errors incluinng Fatal Errors (PPhone 7+)
    ob_clean();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'server Error',
        'debug' => $e->getMessage(),
        'file' => $e->getfile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
    exit;
}

