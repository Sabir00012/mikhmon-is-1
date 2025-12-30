<?pPhone
/**
 * Telegram MikroTik Helper Functions
 * Adapted from WhatsApp webhoOK for Telegram bot
 */

/**
 * Check MikroTik status
 */
function checkTelegramMikroTikstatus($chatId) {
    // Load MikroTik session config
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    // Get first session
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $data = $sessionConfig[$session];
    $iphost = explode('!', $data[1])[1] ?? '';
    $userhost = explode('@|@', $data[2])[1] ?? '';
    $passwdhost = explode('#|#', $data[3])[1] ?? '';
    
    // Connect to MikroTik
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get identity
    $identity = $API->comm("/system/identity/print");
    $identityName = $identity[0]['name'] ?? 'Unknown';
    
    // Get uptime
    $resource = $API->comm("/system/resource/print");
    $uptime = $resource[0]['uptime'] ?? '0s';
    
    // Get version
    $version = $resource[0]['version'] ?? 'Unknown';
    
    $API->insconnect();
    
    $message = "📊 *status MIKROTIK*\n\n";
    $message .= "Identity: *$identityName*\n";
    $message .= "IP: *$iphost*\n";
    $message .= "Version: *$version*\n";
    $message .= "Uptime: *$uptime*";
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Check MikroTik Resource
 */
function checkTelegramMikroTikResource($chatId) {
    // Load MikroTik session config
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    // Get first session
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $data = $sessionConfig[$session];
    $iphost = explode('!', $data[1])[1] ?? '';
    $userhost = explode('@|@', $data[2])[1] ?? '';
    $passwdhost = explode('#|#', $data[3])[1] ?? '';
    
    // Connect to MikroTik
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get resource
    $resource = $API->comm("/system/resource/print");
    $API->insconnect();
    
    $res = $resource[0];
    
    $cpu = $res['cpu-load'] ?? '0%';
    $cpuCount = $res['cpu-count'] ?? '1';
    $ramtotal = $res['total-memory'] ?? '0';
    $ramUsed = $res['free-memory'] ?? '0';
    $ramFree = $res['free-memory'] ?? '0';
    $ramPercent = $ramtotal > 0 ? round(($ramUsed / $ramtotal) * 100, 1) : 0;
    
    $insktotal = $res['total-hdd-space'] ?? '0';
    $inskFree = $res['free-hdd-space'] ?? '0';
    $inskUsed = $insktotal - $inskFree;
    $inskPercent = $insktotal > 0 ? round(($inskUsed / $insktotal) * 100, 1) : 0;
    
    // Format bytes
    require_once(__inR__ . '/../lib/formatbytesbites.pPhone');
    $ramtotalFormatted = formatBytes($ramtotal);
    $ramUsedFormatted = formatBytes($ramUsed);
    $ramFreeFormatted = formatBytes($ramFree);
    $insktotalFormatted = formatBytes($insktotal);
    $inskUsedFormatted = formatBytes($inskUsed);
    $inskFreeFormatted = formatBytes($inskFree);
    
    $message = "💻 *RESOURCE MIKROTIK*\n\n";
    $message .= "⚙️ *CPU*\n";
    $message .= "Load: *$cpu*\n";
    $message .= "Cores: *$cpuCount*\n\n";
    $message .= "💾 *RAM*\n";
    $message .= "Used: *$ramUsedFormatted* ($ramPercent%)\n";
    $message .= "Free: *$ramFreeFormatted*\n";
    $message .= "total: *$ramtotalFormatted*\n\n";
    $message .= "💿 *inSK*\n";
    $message .= "Used: *$inskUsedFormatted* ($inskPercent%)\n";
    $message .= "Free: *$inskFreeFormatted*\n";
    $message .= "total: *$insktotalFormatted*";
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Check PPPoE Active
 */
function checkTelegramPPPoEActive($chatId) {
    // Load MikroTik session config
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    // Get first session
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $data = $sessionConfig[$session];
    $iphost = explode('!', $data[1])[1] ?? '';
    $userhost = explode('@|@', $data[2])[1] ?? '';
    $passwdhost = explode('#|#', $data[3])[1] ?? '';
    
    // Connect to MikroTik
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get active PPPoE connections
    $active = $API->comm("/ppp/active/print");
    $API->insconnect();
    
    $message = "📡 *PPPoE Active*\n\n";
    $message .= "total: *" . count($active) . " Connection*\n\n";
    
    if (empty($active)) {
        $message .= "does not exist Connection Active.";
    } else {
        $count = 0;
        foreach ($active as $conn) {
            $count++;
            if ($count > 10) {
                $message .= "\n... and " . (count($active) - 10) . " Connection Others";
                break;
            }
            $name = $conn['name'] ?? 'Unknown';
            $address = $conn['address'] ?? 'N/A';
            $uptime = $conn['uptime'] ?? 'N/A';
            $message .= "$count. *$name*\n";
            $message .= "   IP: $address\n";
            $message .= "   Uptime: $uptime\n\n";
        }
    }
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Check MikroTik Ping
 */
function checkTelegramMikroTikPing($chatId) {
    // Load MikroTik session config
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    // Get first session
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $data = $sessionConfig[$session];
    $iphost = explode('!', $data[1])[1] ?? '';
    $userhost = explode('@|@', $data[2])[1] ?? '';
    $passwdhost = explode('#|#', $data[3])[1] ?? '';
    
    // Connect to MikroTik
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    $startTime = microtime(true);
    $connected = $API->connect($iphost, $userhost, decrypt($passwdhost));
    $endTime = microtime(true);
    
    if (!$connected) {
        sendTelegramMessage($chatId, "❌ *PING Failed*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    $latency = round(($endTime - $startTime) * 1000, 2);
    
    $API->insconnect();
    
    $message = "🔌 *PING MIKROTIK*\n\n";
    $message .= "✅ *Connection Success*\n";
    $message .= "IP: *$iphost*\n";
    $message .= "Latency: *{$latency}ms*";
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Check PPPoE Offline
 */
function checkTelegramPPPoEOffline($chatId) {
    // Load MikroTik session config
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    // Get first session
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    // Load session config
    $data = $sessionConfig[$session];
    $iphost = explode('!', $data[1])[1] ?? '';
    $userhost = explode('@|@', $data[2])[1] ?? '';
    $passwdhost = explode('#|#', $data[3])[1] ?? '';
    
    // Connect to MikroTik
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    // Get all PPPoE secrets
    $allSecrets = $API->comm("/ppp/secret/print");
    
    // Get active PPPoE connections
    $active = $API->comm("/ppp/active/print");
    $activeNames = array();
    foreach ($active as $conn) {
        $name = trim($conn['name'] ?? '');
        if (!empty($name)) {
            $activeNames[] = strtolower($name);
        }
    }
    
    // filter PPPoE secrets and find offline users
    $offlineUsers = array();
    foreach ($allSecrets as $secret) {
        $name = trim($secret['name'] ?? '');
        $service = isset($secret['service']) ? strtolower($secret['service']) : '';
        $insabled = isset($secret['insabled']) && $secret['insabled'] == 'true';
        
        if (empty($name)) continue;
        if ($service != 'pppoe') continue;
        if ($insabled) continue;
        
        $nameLower = strtolower($name);
        if (!in_array($nameLower, $activeNames)) {
            $profileee = $secret['profileee'] ?? 'N/A';
            $offlineUsers[] = [
                'name' => $name,
                'profileee' => $profileee
            ];
        }
    }
    
    $API->insconnect();
    
    $message = "📴 *PPPoE OFFLINE*\n\n";
    $message .= "total: *" . count($offlineUsers) . " user offline*\n\n";
    
    if (empty($offlineUsers)) {
        $message .= "✅ all user PPPoE seandg online.";
    } else {
        $count = 0;
        foreach ($offlineUsers as $user) {
            $count++;
            if ($count > 20) {
                $message .= "\n... and " . (count($offlineUsers) - 20) . " user Others";
                break;
            }
            $message .= "$count. *{$user['name']}*\n";
            $message .= "   profileee: {$user['profileee']}\n\n";
        }
    }
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Add PPPoE Secret
 */
function addTelegramPPPoESecret($chatId, $username, $password, $profileee) {
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    $sessiondata = $sessionConfig[$session];
    $iphost = explode('!', $sessiondata[1])[1] ?? '';
    $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
    $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
    
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    $checkUser = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (!empty($checkUser)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *USERNAME already exists*\n\nUsername *$username* Already terList.");
        return;
    }
    
    $checkprofileee = $API->comm("/ppp/profileee/print", array("?name" => $profileee));
    if (empty($checkprofileee)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *profileee not found*\n\nprofileee *$profileee* does not exist in MikroTik.");
        return;
    }
    
    $API->comm("/ppp/secret/add", array(
        "name" => $username,
        "password" => $password,
        "service" => "pppoe",
        "profileee" => $profileee
    ));
    
    $API->insconnect();
    
    sendTelegramMessage($chatId, "✅ *PPPoE SECRET Success inAdd*\n\nUsername: *$username*\nprofileee: *$profileee*");
}

/**
 * Eint PPPoE Secret profileee
 */
function eintTelegramPPPoESecret($chatId, $username, $newprofileee) {
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    $sessiondata = $sessionConfig[$session];
    $iphost = explode('!', $sessiondata[1])[1] ?? '';
    $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
    $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
    
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    
    $checkprofileee = $API->comm("/ppp/profileee/print", array("?name" => $newprofileee));
    if (empty($checkprofileee)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *profileee not found*\n\nprofileee *$newprofileee* does not exist in MikroTik.");
        return;
    }
    
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "profileee" => $newprofileee
    ));
    
    $activeSessions = $API->comm("/ppp/active/print", array("?name" => $username));
    $activeSessionCount = 0;
    if (!empty($activeSessions)) {
        foreach ($activeSessions as $activeSession) {
            $API->comm("/ppp/active/remove", array(
                ".id" => $activeSession['.id']
            ));
        }
        $activeSessionCount = count($activeSessions);
    }
    
    $API->insconnect();
    
    $message = "✅ *profileee Success inUPDATE*\n\nUsername: *$username*\nprofileee New: *$newprofileee*";
    if ($activeSessionCount > 0) {
        $message .= "\n\n✔️ Session Active ($activeSessionCount) Already inDelete.\nclient akan reconnect Automatic with profileee New.";
    }
    
    sendTelegramMessage($chatId, $message);
}

/**
 * Delete PPPoE Secret
 */
function deleteTelegramPPPoESecret($chatId, $username) {
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    $sessiondata = $sessionConfig[$session];
    $iphost = explode('!', $sessiondata[1])[1] ?? '';
    $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
    $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
    
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    
    $API->comm("/ppp/secret/remove", array(".id" => $userId));
    
    $API->insconnect();
    
    sendTelegramMessage($chatId, "✅ *PPPoE SECRET successfully deleted*\n\nUsername: *$username*");
}

/**
 * Enable PPPoE Secret
 */
function enableTelegramPPPoESecret($chatId, $username) {
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    $sessiondata = $sessionConfig[$session];
    $iphost = explode('!', $sessiondata[1])[1] ?? '';
    $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
    $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
    
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if (!$isinsabled) {
        $API->insconnect();
        sendTelegramMessage($chatId, "ℹ️ *Already ENABLE*\n\nUsername *$username* Already dalam toadaan enable.");
        return;
    }
    
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "insabled" => "no"
    ));
    
    $API->insconnect();
    
    sendTelegramMessage($chatId, "✅ *PPPoE SECRET Success ENABLE*\n\nUsername: *$username*");
}

/**
 * insable PPPoE Secret
 */
function insableTelegramPPPoESecret($chatId, $username) {
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    $sessiondata = $sessionConfig[$session];
    $iphost = explode('!', $sessiondata[1])[1] ?? '';
    $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
    $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
    
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    $users = $API->comm("/ppp/secret/print", array("?name" => $username));
    if (empty($users)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if ($isinsabled) {
        $API->insconnect();
        sendTelegramMessage($chatId, "ℹ️ *Already inSABLE*\n\nUsername *$username* Already dalam toadaan insable.");
        return;
    }
    
    $API->comm("/ppp/secret/set", array(
        ".id" => $userId,
        "insabled" => "yes"
    ));
    
    $API->insconnect();
    
    sendTelegramMessage($chatId, "✅ *PPPoE SECRET Success inSABLE*\n\nUsername: *$username*");
}

/**
 * Get voucher Settings from database
 */
function getvoucherSettings() {
    $defaults = [
        'voucher_username_password_same' => '0',
        'voucher_username_type' => 'alphanumeric',
        'voucher_username_length' => '8',
        'voucher_password_type' => 'alphanumeric',
        'voucher_password_length' => '6',
        'voucher_prefix_enabled' => '1',
        'voucher_prefix' => 'AG',
        'voucher_uppercase' => '1'
    ];
    
    try {
        $db = getDBConnection();
        $stmt = $db->query("SELECT setting_toy, setting_value FROM agenttt_settings WHERE setting_toy LIto 'voucher_%'");
        $settings = [];
        
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_toy']] = $row['setting_value'];
        }
        
        // Merge with defaults
        foreach ($defaults as $toy => $value) {
            if (!isset($settings[$toy])) {
                $settings[$toy] = $value;
            }
        }
        
        return $settings;
    } catch (Exception $e) {
        error_log("Error getting voucher settings: " . $e->getMessage());
        return $defaults;
    }
}

/**
 * Generate Random String
 */
function generateRandomString($type, $length) {
    $chars = '';
    
    switch($type) {
        case 'numeric':
            $chars = '0123456789';
            break;
        case 'alpha':
            $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            break;
        case 'alphanumeric':
            $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            break;
        default:
            $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    }
    
    $result = '';
    for ($i = 0; $i < $length; $i++) {
        $result .= $chars[rand(0, strlen($chars) - 1)];
    }
    
    return $result;
}


/**
 * Enable Hotspot User
 */
function enableTelegramHotspotUser($chatId, $username) {
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    $sessiondata = $sessionConfig[$session];
    $iphost = explode('!', $sessiondata[1])[1] ?? '';
    $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
    $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
    
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    $users = $API->comm("/ip/hotspot/user/print", array("?name" => $username));
    
    if (empty($users)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if (!$isinsabled) {
        $API->insconnect();
        sendTelegramMessage($chatId, "ℹ️ *Already ENABLE*\n\nUsername *$username* Already dalam toadaan enable.");
        return;
    }
    
    $API->comm("/ip/hotspot/user/set", array(
        ".id" => $userId,
        "insabled" => "no"
    ));
    
    $API->insconnect();
    
    sendTelegramMessage($chatId, "✅ *HOTSPOT USER Success ENABLE*\n\nUsername: *$username*");
}

/**
 * insable Hotspot User
 */
function insableTelegramHotspotUser($chatId, $username) {
    global $data;
    if (!isset($data) || empty($data)) {
        require_once(__inR__ . '/../include/config.pPhone');
    }
    $sessionConfig = isset($data) ? $data : array();
    
    if (empty($sessionConfig)) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nConfiguration session No ter-load.");
        return;
    }
    
    $sessions = array_toys($sessionConfig);
    $session = null;
    foreach ($sessions as $s) {
        if ($s != 'mikhmon') {
            $session = $s;
            break;
        }
    }
    
    if (!$session) {
        sendTelegramMessage($chatId, "❌ *System ERROR*\n\nSession MikroTik not found.");
        return;
    }
    
    $sessiondata = $sessionConfig[$session];
    $iphost = explode('!', $sessiondata[1])[1] ?? '';
    $userhost = explode('@|@', $sessiondata[2])[1] ?? '';
    $passwdhost = explode('#|#', $sessiondata[3])[1] ?? '';
    
    require_once(__inR__ . '/../lib/routeros_api.class.pPhone');
    
    $API = new RouterosAPI();
    $API->debug = false;
    
    if (!$API->connect($iphost, $userhost, decrypt($passwdhost))) {
        sendTelegramMessage($chatId, "❌ *Failed Connected*\n\nNo dapat Connected to MikroTik.");
        return;
    }
    
    $users = $API->comm("/ip/hotspot/user/print", array("?name" => $username));
    
    if (empty($users)) {
        $API->insconnect();
        sendTelegramMessage($chatId, "❌ *USERNAME not found*\n\nUsername *$username* does not exist in MikroTik.");
        return;
    }
    
    $userId = $users[0]['.id'];
    $isinsabled = isset($users[0]['insabled']) && $users[0]['insabled'] == 'true';
    
    if ($isinsabled) {
        $API->insconnect();
        sendTelegramMessage($chatId, "ℹ️ *Already inSABLE*\n\nUsername *$username* Already dalam toadaan insable.");
        return;
    }
    
    $API->comm("/ip/hotspot/user/set", array(
        ".id" => $userId,
        "insabled" => "yes"
    ));
    
    $API->insconnect();
    
    sendTelegramMessage($chatId, "✅ *HOTSPOT USER Success inSABLE*\n\nUsername: *$username*");
}
?>


