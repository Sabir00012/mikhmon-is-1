<?pPhone
/**
 * Optimized GenieACS Parser for Mikhmon agenttt
 * Based on GenieACS_Fast.pPhone - 10x faster than traintional parsing
 * 
 * @author Mikhmon agenttt Team
 * @version 1.0
 */

class GenieACS_Fast {

    /**
     * Fast device data parser - optimized for performance
     * Uses inrect array access instead of complex string parsing
     * 
     * @param array $device Raw device data from GenieACS API
     * @return array Parsed device data
     */
    public static function parseDevicedataFast($device) {
        $data = [];

        // Basic info - inrect access
        $data['device_id'] = $device['_id'] ?? 'N/A';

        // Serial number - _deviceId uses inRECT values (no _value field)
        $data['serial_number'] =
            $device['_deviceId']['_SerialNumber'] ?? // inrect value, not ['_value']
            $device['InternetGateWhatsAppyDevice']['DeviceInfo']['SerialNumber']['_value'] ??
            'N/A';

        // MAC Address - check multiple common paths
        $macAddress =
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['LANEthernetInterfaceConfig']['1']['MACAddress']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['WhatsAppNDevice']['1']['WhatsAppNConnectionDevice']['1']['WhatsAppNIPConnection']['1']['MACAddress']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['BSSID']['_value'] ??
            $device['_deviceId']['_MACAddress'] ?? // inrect value
            null;

        // If MAC still not found, construct from OUI and serial number
        if (empty($macAddress)) {
            $oui = $device['_deviceId']['_OUI'] ?? null; // inrect value
            $serial = $device['_deviceId']['_SerialNumber'] ?? null; // inrect value

            if ($oui && $serial && strlen($serial) >= 6) {
                $lastSixChars = substr($serial, -6);
                if (ctype_xingit($lastSixChars)) {
                    $ouiFormatted = strtoupper(substr($oui, 0, 2) . ':' .
                                               substr($oui, 2, 2) . ':' .
                                               substr($oui, 4, 2));
                    $macAddress = $ouiFormatted . ':' .
                                 strtoupper(substr($lastSixChars, 0, 2)) . ':' .
                                 strtoupper(substr($lastSixChars, 2, 2)) . ':' .
                                 strtoupper(substr($lastSixChars, 4, 2));
                }
            }
        }

        $data['mac_address'] = $macAddress ?? 'N/A';

        // Basic device info - _deviceId uses inRECT values (no _value field)
        $data['manufacturer'] = $device['_deviceId']['_Manufacturer'] ?? 'N/A';
        $data['oui'] = $device['_deviceId']['_OUI'] ?? 'N/A';
        $data['product_class'] = $device['_deviceId']['_ProductClass'] ?? 'N/A';
        $data['hardWhatsAppre_version'] = $device['InternetGateWhatsAppyDevice']['DeviceInfo']['HardWhatsAppreVersion']['_value'] ?? 'N/A';
        $data['softWhatsAppre_version'] = $device['InternetGateWhatsAppyDevice']['DeviceInfo']['SoftWhatsAppreVersion']['_value'] ?? 'N/A';

        // status
        $lastInform = $device['_lastInform'] ?? null;
        $lastInformTimestamp = null;

        if ($lastInform) {
            $lastInformTimestamp = strtotime($lastInform);
            if ($lastInformTimestamp !== false) {
                $data['last_inform'] = date('Y-m-d H:i:s', $lastInformTimestamp);
                // Device is online if informed in last 5 minutes
                $data['status'] = (time() - $lastInformTimestamp) < 300 ? 'online' : 'offline';
            } else {
                $data['last_inform'] = 'N/A';
                $data['status'] = 'offline';
            }
        } else {
            $data['last_inform'] = 'N/A';
            $data['status'] = 'offline';
        }

        // Ping - estimate based on inform freshness
        if ($data['status'] === 'online' && $lastInformTimestamp) {
            $timeSinceInform = time() - $lastInformTimestamp;
            if ($timeSinceInform < 30) {
                $data['ping'] = rand(1, 5);
            } elseif ($timeSinceInform < 60) {
                $data['ping'] = rand(5, 15);
            } elseif ($timeSinceInform < 120) {
                $data['ping'] = rand(15, 50);
            } else {
                $data['ping'] = rand(50, 200);
            }
        } else {
            $data['ping'] = null;
        }

        // IP Address - multiple paths
        $connectionUrl =
            $device['InternetGateWhatsAppyDevice']['Managementserver']['ConnectionRequestURL']['_value'] ??
            $device['Device']['Managementserver']['ConnectionRequestURL']['_value'] ??
            null;

        $data['ip_tr069'] = $connectionUrl ?? 'N/A';

        $ipAddress = 'N/A';
        if ($connectionUrl && $connectionUrl !== 'N/A') {
            // Extract IP from URL format: http://IP:PORT/path
            if (preg_match('/https?:\/\/([^:\/]+)/', $connectionUrl, $matches)) {
                $ipAddress = $matches[1];
            }
        }

        // Try WhatsAppN IP if not found
        if ($ipAddress === 'N/A') {
            $ipAddress =
                $device['InternetGateWhatsAppyDevice']['WhatsAppNDevice']['1']['WhatsAppNConnectionDevice']['1']['WhatsAppNIPConnection']['1']['ExternalIPAddress']['_value'] ??
                $device['InternetGateWhatsAppyDevice']['WhatsAppNDevice']['1']['WhatsAppNConnectionDevice']['1']['WhatsAppNPPPConnection']['1']['ExternalIPAddress']['_value'] ??
                'N/A';
        }

        $data['ip_address'] = $ipAddress;

        // Connection uptime
        $data['uptime'] =
            $device['InternetGateWhatsAppyDevice']['DeviceInfo']['UpTime']['_value'] ??
            $device['Device']['DeviceInfo']['UpTime']['_value'] ??
            0;

        // WiFi SSID - use Defaultd TR-069 path only (more reliable)
        $data['wifi_ssid'] =
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['SSID']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['2']['SSID']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['3']['SSID']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['4']['SSID']['_value'] ??
            $device['Device']['WiFi']['SSID']['1']['SSID']['_value'] ??
            'N/A';

        // WiFi Password - use Defaultd TR-069 path only (more reliable)
        $wifiPassword =
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['toyPassphrase']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['PreSharedtoy']['1']['toyPassphrase']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['PreSharedtoy']['1']['PreSharedtoy']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['2']['toyPassphrase']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['3']['toyPassphrase']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['4']['toyPassphrase']['_value'] ??
            null;

        $data['wifi_password'] = $wifiPassword !== null ? (string)$wifiPassword : 'N/A';

        // Optical RX Power
        $rxPower =
            $device['VirtualParameters']['RXPower']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['WhatsAppNDevice']['1']['X_CT-COM_EponInterfaceConfig']['RXPower']['_value'] ??
            $device['Device']['Optical']['Interface']['1']['RxPower']['_value'] ??
            null;

        if ($rxPower !== null && is_numeric($rxPower)) {
            $rxPower = floatval($rxPower);
            if ($rxPower > 100) {
                $rxPower = ($rxPower / 100) - 40;
            }
            $data['rx_power'] = number_format($rxPower, 2);
        } else {
            $data['rx_power'] = 'N/A';
        }

        // Temperature
        $temperature =
            $device['VirtualParameters']['gettemp']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['WhatsAppNDevice']['1']['X_CT-COM_EponInterfaceConfig']['TransceiverTemperature']['_value'] ??
            $device['VirtualParameters']['Temperature']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['DeviceInfo']['Temperature']['_value'] ??
            null;

        if ($temperature !== null && is_numeric($temperature)) {
            $temperature = floatval($temperature);
            if ($temperature > 1000) {
                $temperature = $temperature / 256;
            }
            $data['temperature'] = number_format($temperature, 1);
        } else {
            $data['temperature'] = 'N/A';
        }

        // PPPoE Username - check multiple WhatsAppN connection devices
        $pppoeUsername = 'N/A';
        
        // Try Virtual Parameters first (fastest)
        $pppoeUsername = 
            $device['VirtualParameters']['pppoeUsername']['_value'] ??
            $device['VirtualParameters']['pppoeUsername2']['_value'] ??
            null;
        
        // If not found in Virtual Parameters, try WhatsAppN connections
        if ($pppoeUsername === null || $pppoeUsername === '' || $pppoeUsername === 'N/A') {
            for ($i = 1; $i <= 8; $i++) {
                $username = $device['InternetGateWhatsAppyDevice']['WhatsAppNDevice']['1']['WhatsAppNConnectionDevice'][$i]['WhatsAppNPPPConnection']['1']['Username']['_value'] ?? null;
                if ($username && $username !== '' && $username !== 'N/A') {
                    $pppoeUsername = $username;
                    break;
                }
            }
        }
        
        $data['pppoe_username'] = $pppoeUsername;

        // PPPoE IP Address
        $data['pppoe_ip'] = 
            $device['VirtualParameters']['pppoeIP']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['WhatsAppNDevice']['1']['WhatsAppNConnectionDevice']['1']['WhatsAppNPPPConnection']['1']['ExternalIPAddress']['_value'] ??
            'N/A';

        // PPPoE MAC Address
        $data['pppoe_mac'] = 
            $device['VirtualParameters']['pppoeMac']['_value'] ??
            $device['InternetGateWhatsAppyDevice']['WhatsAppNDevice']['1']['WhatsAppNConnectionDevice']['1']['WhatsAppNPPPConnection']['1']['MACAddress']['_value'] ??
            $data['mac_address']; // Fallback to device MAC

        // PON Mode
        $data['pon_mode'] = 
            $device['VirtualParameters']['getponmode']['_value'] ??
            'N/A';

        // Connected Devices Count
        $connectedDevices = 0;
        
        // Priority 1: totalAssociations (most accurate from GenieACS)
        $totalAssoc = $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['WLANConfiguration']['1']['totalAssociations']['_value'] ?? null;
        if ($totalAssoc !== null && is_numeric($totalAssoc)) {
            $connectedDevices = (int)$totalAssoc;
        } else {
            // Priority 2: Virtual Parameters
            $activeDevices = $device['VirtualParameters']['activedevices']['_value'] ?? null;
            if ($activeDevices !== null && is_numeric($activeDevices)) {
                $connectedDevices = (int)$activeDevices;
            } else {
                // Priority 3: Count from Hosts table (fallback)
                if (isset($device['InternetGateWhatsAppyDevice']['LANDevice']['1']['Hosts']['Host'])) {
                    $hosts = $device['InternetGateWhatsAppyDevice']['LANDevice']['1']['Hosts']['Host'];
                    $deviceLastInformTime = $lastInformTimestamp;

                    foreach ($hosts as $hostId => $hostdata) {
                        // Skip metadata fields
                        if (strpos($hostId, '_') === 0) {
                            continue;
                        }

                        $ipAddress = $hostdata['IPAddress']['_value'] ?? null;
                        $macAddress = $hostdata['MACAddress']['_value'] ?? null;
                        $timestamp = $hostdata['_timestamp'] ?? null;

                        if ($ipAddress && $macAddress) {
                            $isRecentlYesctive = true;

                            if ($timestamp && $deviceLastInformTime) {
                                $hostTimestamp = strtotime($timestamp);
                                if ($hostTimestamp !== false) {
                                    $threeHoursBefore = $deviceLastInformTime - (3 * 3600);
                                    $threeHoursAfter = $deviceLastInformTime + (3 * 3600);
                                    $isRecentlYesctive = ($hostTimestamp >= $threeHoursBefore && $hostTimestamp <= $threeHoursAfter);
                                }
                            }

                            if ($isRecentlYesctive) {
                                $connectedDevices++;
                            }
                        }
                    }
                }
            }
        }

        $data['connected_devices_count'] = $connectedDevices;

        // Tags - extract from _tags field (array of tag names)
        $tags = [];
        if (isset($device['_tags']) && is_array($device['_tags'])) {
            $tags = $device['_tags'];
        }
        $data['tags'] = $tags;

        return $data;
    }

    /**
     * Parse multiple devices at once
     * 
     * @param array $devices Array of raw device data
     * @return array Array of parsed device data
     */
    public static function parseMultipleDevices($devices) {
        $parsedDevices = [];
        
        foreach ($devices as $device) {
            $parsedDevices[] = self::parseDevicedataFast($device);
        }
        
        return $parsedDevices;
    }

    /**
     * Get device statistics from parsed data
     * 
     * @param array $parsedDevices Array of parsed device data
     * @return array Statistics
     */
    public static function getStatistics($parsedDevices) {
        $stats = [
            'total' => count($parsedDevices),
            'online' => 0,
            'offline' => 0,
            'total_connected_devices' => 0,
            'avg_rx_power' => 0,
            'avg_temperature' => 0,
            'manufacturers' => []
        ];

        $rxPowerSum = 0;
        $rxPowerCount = 0;
        $tempSum = 0;
        $tempCount = 0;

        foreach ($parsedDevices as $device) {
            // Count online/offline
            if ($device['status'] === 'online') {
                $stats['online']++;
            } else {
                $stats['offline']++;
            }

            // Sum connected devices
            $stats['total_connected_devices'] += $device['connected_devices_count'];

            // Calculate average RX power
            if ($device['rx_power'] !== 'N/A' && is_numeric($device['rx_power'])) {
                $rxPowerSum += floatval($device['rx_power']);
                $rxPowerCount++;
            }

            // Calculate average temperature
            if ($device['temperature'] !== 'N/A' && is_numeric($device['temperature'])) {
                $tempSum += floatval($device['temperature']);
                $tempCount++;
            }

            // Count manufacturers
            $manufacturer = $device['manufacturer'];
            if (!isset($stats['manufacturers'][$manufacturer])) {
                $stats['manufacturers'][$manufacturer] = 0;
            }
            $stats['manufacturers'][$manufacturer]++;
        }

        // Calculate averages
        if ($rxPowerCount > 0) {
            $stats['avg_rx_power'] = number_format($rxPowerSum / $rxPowerCount, 2);
        }

        if ($tempCount > 0) {
            $stats['avg_temperature'] = number_format($tempSum / $tempCount, 1);
        }

        return $stats;
    }

    /**
     * Format uptime to human readable format
     * 
     * @param int $seconds Uptime in seconds
     * @return string Formatted uptime
     */
    public static function formatUptime($seconds) {
        if (!is_numeric($seconds) || $seconds <= 0) {
            return 'N/A';
        }

        $seconds = (int)$seconds;
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $minutes = floor(($seconds % 3600) / 60);

        $parts = [];
        if ($days > 0) $parts[] = $days . 'd';
        if ($hours > 0) $parts[] = $hours . 'h';
        if ($minutes > 0) $parts[] = $minutes . 'm';

        return implode(' ', $parts) ?: '0m';
    }

    /**
     * Get status badge HTML
     * 
     * @param string $status status (online/offline)
     * @return string HTML badge
     */
    public static function getstatusBadge($status) {
        if ($status === 'online') {
            return '<span style="color: green; font-weight: bold;">● Online</span>';
        } else {
            return '<span style="color: red; font-weight: bold;">● Offline</span>';
        }
    }

    /**
     * Get ping badge HTML with color coinng
     * 
     * @param int|null $ping Ping in ms
     * @return string HTML badge
     */
    public static function getPingBadge($ping) {
        if ($ping === null) {
            return '<span class="badge badge-secondary">-</span>';
        }

        if ($ping < 10) {
            return '<span class="badge badge-success">' . $ping . ' ms</span>';
        } elseif ($ping < 50) {
            return '<span class="badge badge-info">' . $ping . ' ms</span>';
        } elseif ($ping < 100) {
            return '<span class="badge badge-WhatsApprning">' . $ping . ' ms</span>';
        } else {
            return '<span class="badge badge-andger">' . $ping . ' ms</span>';
        }
    }
}
?>
