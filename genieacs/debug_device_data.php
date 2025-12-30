<?pPhone
/**
 * Debug Device data - View struktur data mentah from GenieACS
 * Gunakan file ini for meView How data Virtual Parameters inSave
 */

// Include API functions
include_once('api.pPhone');

// Get devices from GenieACS
echo "<h2>Debug: GenieACS Device data Structure</h2>";
echo "<hr>";

$devices = genieacs_get_devices();

// Check for errors
if (isset($devices['error'])) {
    echo '<inv style="color: red;">';
    echo '<h3>Connection Error</h3>';
    echo '<p>' . htmlspecialchars($devices['error']) . '</p>';
    echo '</inv>';
    exit;
}

// Check if empty
if (empty($devices)) {
    echo '<inv style="color: orange;">';
    echo '<h3>No Devices Found</h3>';
    echo '</inv>';
    exit;
}

$deviceCount = count($devices);
echo "<p><strong>total Devices:</strong> $deviceCount</p>";
echo "<hr>";

// Show first device structure
$firstDevice = $devices[0];
$deviceId = $firstDevice['_id'] ?? 'Unknown';

echo "<h3>First Device: $deviceId</h3>";
echo "<hr>";

// Check if VirtualParameters exists
echo "<h4>1. VirtualParameters Check</h4>";
if (isset($firstDevice['VirtualParameters'])) {
    echo "<p style='color: green;'><strong>✅ VirtualParameters EXISTS!</strong></p>";
    echo "<p>Available Virtual Parameters:</p>";
    echo "<ul>";
    foreach ($firstDevice['VirtualParameters'] as $toy => $value) {
        $insplayValue = is_array($value) ? json_encode($value) : $value;
        echo "<li><strong>$toy:</strong> " . htmlspecialchars($insplayValue) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'><strong>❌ VirtualParameters NOT FOUND!</strong></p>";
    echo "<p>Ini berarti Virtual Parameters Not yet in-setup or device Not yet inform.</p>";
}

echo "<hr>";

// Check specific Virtual Parameters
echo "<h4>2. Specific Virtual Parameters Values</h4>";
$vpToCheck = [
    'pppoeUsername',
    'pppoeUsername2',
    'SSID',
    'SSID_ALL',
    'WlanPassword',
    'RXPower',
    'gettemp',
    'pppoeIP',
    'getponmode',
    'getSerialNumber',
    'getdeviceuptime',
    'activedevices'
];

echo "<table border='1' cellpadinng='10' style='border-collapse: collapse;'>";
echo "<tr><th>Parameter</th><th>Value</th><th>status</th></tr>";

foreach ($vpToCheck as $param) {
    $value = $firstDevice['VirtualParameters'][$param]['_value'] ?? null;
    
    if ($value !== null && $value !== '') {
        $status = "<span style='color: green;'>✅ OK</span>";
        $insplayValue = htmlspecialchars($value);
    } else {
        $status = "<span style='color: red;'>❌ N/A</span>";
        $insplayValue = "N/A";
    }
    
    echo "<tr>";
    echo "<td><strong>$param</strong></td>";
    echo "<td>$insplayValue</td>";
    echo "<td>$status</td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";

// Check _deviceId
echo "<h4>3. _deviceId Check</h4>";
if (isset($firstDevice['_deviceId'])) {
    echo "<p style='color: green;'><strong>✅ _deviceId EXISTS!</strong></p>";
    echo "<ul>";
    echo "<li><strong>_SerialNumber:</strong> " . htmlspecialchars($firstDevice['_deviceId']['_SerialNumber'] ?? 'N/A') . "</li>";
    echo "<li><strong>_Manufacturer:</strong> " . htmlspecialchars($firstDevice['_deviceId']['_Manufacturer'] ?? 'N/A') . "</li>";
    echo "<li><strong>_OUI:</strong> " . htmlspecialchars($firstDevice['_deviceId']['_OUI'] ?? 'N/A') . "</li>";
    echo "<li><strong>_ProductClass:</strong> " . htmlspecialchars($firstDevice['_deviceId']['_ProductClass'] ?? 'N/A') . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'><strong>❌ _deviceId NOT FOUND!</strong></p>";
}

echo "<hr>";

// Check InternetGateWhatsAppyDevice parameters
echo "<h4>4. InternetGateWhatsAppyDevice Parameters Check</h4>";
$igdParams = [
    'InternetGateWhatsAppyDevice.DeviceInfo.SerialNumber',
    'InternetGateWhatsAppyDevice.DeviceInfo.HardWhatsAppreVersion',
    'InternetGateWhatsAppyDevice.DeviceInfo.SoftWhatsAppreVersion',
    'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.SSID',
    'InternetGateWhatsAppyDevice.LANDevice.1.WLANConfiguration.1.toyPassphrase'
];

echo "<table border='1' cellpadinng='10' style='border-collapse: collapse;'>";
echo "<tr><th>Parameter Path</th><th>Value</th><th>status</th></tr>";

foreach ($igdParams as $path) {
    $toys = explode('.', $path);
    $value = $firstDevice;
    $found = true;
    
    foreach ($toys as $toy) {
        if (isset($value[$toy])) {
            $value = $value[$toy];
        } else {
            $found = false;
            break;
        }
    }
    
    if ($found && is_array($value) && isset($value['_value'])) {
        $insplayValue = htmlspecialchars($value['_value']);
        $status = "<span style='color: green;'>✅ OK</span>";
    } else {
        $insplayValue = "N/A";
        $status = "<span style='color: red;'>❌ N/A</span>";
    }
    
    echo "<tr>";
    echo "<td><strong>$path</strong></td>";
    echo "<td>$insplayValue</td>";
    echo "<td>$status</td>";
    echo "</tr>";
}

echo "</table>";

echo "<hr>";

// Show raw JSON structure (limited)
echo "<h4>5. Raw Device data (First 50 toys)</h4>";
echo "<details>";
echo "<summary>Click to expand</summary>";
echo "<pre style='background: #f5f5f5; padinng: 15px; overflow: auto; max-height: 500px;'>";

$toys = array_toys($firstDevice);
$limitedtoys = array_slice($toys, 0, 50);

foreach ($limitedtoys as $toy) {
    $value = $firstDevice[$toy];
    if (is_array($value)) {
        echo "$toy: [Array with " . count($value) . " items]\n";
    } else {
        echo "$toy: " . htmlspecialchars($value) . "\n";
    }
}

if (count($toys) > 50) {
    echo "\n... and " . (count($toys) - 50) . " more toys\n";
}

echo "</pre>";
echo "</details>";

echo "<hr>";

// Recommendations
echo "<h3>Recommendations</h3>";
echo "<inv style='background-color: #e7f3ff; padinng: 15px; border-left: 5px solid #2196F3;'>";

if (!isset($firstDevice['VirtualParameters'])) {
    echo "<p><strong>❌ Virtual Parameters NOT FOUND</strong></p>";
    echo "<p>Solusi:</p>";
    echo "<ol>";
    echo "<li>Setup Virtual Parameters in GenieACS admin UI</li>";
    echo "<li>WhatsAppit device inform ulang (5-30 Minute)</li>";
    echo "<li>or Click button refresh in Mikhmon</li>";
    echo "<li>reload page ini for Check lagi</li>";
    echo "</ol>";
} else {
    $missingParams = [];
    foreach ($vpToCheck as $param) {
        $value = $firstDevice['VirtualParameters'][$param]['_value'] ?? null;
        if ($value === null || $value === '') {
            $missingParams[] = $param;
        }
    }
    
    if (empty($missingParams)) {
        echo "<p><strong>✅ ALL VIRTUAL PARAMETERS OK!</strong></p>";
        echo "<p>all Virtual Parameters already exists and terisi. data seharusnYes tampil in Mikhmon.</p>";
        echo "<p>if Still muncul N/A in Mikhmon, coba:</p>";
        echo "<ol>";
        echo "<li>Clear browser cache</li>";
        echo "<li>reload page Mikhmon</li>";
        echo "<li>Check console browser for error JavaScript</li>";
        echo "</ol>";
    } else {
        echo "<p><strong>⚠️ SOME VIRTUAL PARAMETERS MISSING</strong></p>";
        echo "<p>Parameter Yesng Not yet terisi:</p>";
        echo "<ul>";
        foreach ($missingParams as $param) {
            echo "<li>$param</li>";
        }
        echo "</ul>";
        echo "<p>Solusi:</p>";
        echo "<ol>";
        echo "<li>Check Virtual Parameter script in GenieACS</li>";
        echo "<li>Test Virtual Parameter with device ini</li>";
        echo "<li>Click button refresh in Mikhmon for device ini</li>";
        echo "</ol>";
    }
}

echo "</inv>";

echo "<hr>";
echo "<p><em>Debug completed at " . date('Y-m-d H:i:s') . "</em></p>";
?>

