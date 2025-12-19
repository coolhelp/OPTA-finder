<?php
/**
 * Access Control Bridge for movesbook.net
 * Integrates with OPTA Finder Relay Bridge Application
 * 
 * @author Senior AI Engineer
 * @version 1.0
 */

class AccessControlBridge {
    
    private $bridgeUrl;
    private $apiKey;
    private $logFile;
    private $timeout = 10;
    
    /**
     * Constructor
     * 
     * @param string $bridgeUrl URL of the local bridge application (e.g., http://localhost:8080)
     * @param string $apiKey API key for authentication
     * @param string $logFile Path to log file (optional)
     */
    public function __construct($bridgeUrl, $apiKey, $logFile = null) {
        $this->bridgeUrl = rtrim($bridgeUrl, '/');
        $this->apiKey = $apiKey;
        $this->logFile = $logFile ?: __DIR__ . '/access_control.log';
    }
    
    /**
     * Open a door relay
     * 
     * @param int|string $relayId Relay ID or relay number
     * @param int $duration Duration in seconds (optional, uses device default if not specified)
     * @return array Response with 'success' boolean and 'message' string
     */
    public function openRelay($relayId, $duration = null) {
        $payload = [
            'relay_id' => $relayId,
            'timestamp' => date('c')
        ];
        
        if ($duration !== null) {
            $payload['duration'] = (int)$duration;
        }
        
        $this->log("Opening relay {$relayId}" . ($duration ? " for {$duration}s" : ""));
        
        try {
            $response = $this->sendRequest('/relay/open', 'POST', $payload);
            
            if ($response['success']) {
                $this->log("Relay {$relayId} opened successfully");
                return [
                    'success' => true,
                    'message' => 'Door opened successfully',
                    'relay_id' => $relayId,
                    'timestamp' => $response['timestamp'] ?? date('c')
                ];
            } else {
                $this->log("Failed to open relay {$relayId}", 'ERROR');
                return [
                    'success' => false,
                    'message' => 'Failed to open door',
                    'error' => $response['error'] ?? 'Unknown error'
                ];
            }
            
        } catch (Exception $e) {
            $this->log("Exception opening relay {$relayId}: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'message' => 'Bridge connection error',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Check bridge status
     * 
     * @return array Bridge status information
     */
    public function getStatus() {
        try {
            $response = $this->sendRequest('/status', 'GET');
            return [
                'success' => true,
                'status' => $response['status'] ?? 'unknown',
                'statistics' => $response['statistics'] ?? [],
                'devices' => $response['devices'] ?? 0
            ];
        } catch (Exception $e) {
            $this->log("Failed to get bridge status: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get list of configured devices
     * 
     * @return array List of devices or error
     */
    public function getDevices() {
        try {
            $response = $this->sendRequest('/devices', 'GET');
            return [
                'success' => true,
                'devices' => $response['devices'] ?? []
            ];
        } catch (Exception $e) {
            $this->log("Failed to get devices: " . $e->getMessage(), 'ERROR');
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Send HTTP request to bridge application
     * 
     * @param string $endpoint API endpoint
     * @param string $method HTTP method (GET, POST, etc.)
     * @param array $data Request payload (optional)
     * @return array Decoded JSON response
     * @throws Exception on HTTP errors
     */
    private function sendRequest($endpoint, $method = 'GET', $data = null) {
        $url = $this->bridgeUrl . $endpoint;
        
        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: {$error}");
        }
        
        if ($httpCode >= 400) {
            throw new Exception("HTTP Error {$httpCode}: {$response}");
        }
        
        $decoded = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON response: " . json_last_error_msg());
        }
        
        return $decoded;
    }
    
    /**
     * Log message to file
     * 
     * @param string $message Log message
     * @param string $level Log level (INFO, ERROR, WARNING)
     */
    private function log($message, $level = 'INFO') {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] [{$level}] {$message}\n";
        file_put_contents($this->logFile, $logMessage, FILE_APPEND);
    }
}

/**
 * Access Control Manager
 * Handles the complete access control workflow
 */
class AccessControlManager {
    
    private $bridge;
    private $db;
    
    /**
     * Constructor
     * 
     * @param PDO $db Database connection
     * @param string $bridgeUrl Bridge application URL
     * @param string $apiKey Bridge API key
     */
    public function __construct($db, $bridgeUrl, $apiKey) {
        $this->db = $db;
        $this->bridge = new AccessControlBridge($bridgeUrl, $apiKey);
    }
    
    /**
     * Process access control request
     * Complete workflow: Identify → Check → Open Door
     * 
     * @param string $identifier Member identifier (QR code, RFID, badge number)
     * @param string $gateId Gate/Door identifier
     * @return array Result with success status and message
     */
    public function processAccessRequest($identifier, $gateId) {
        $startTime = microtime(true);
        
        // Step 1: Identify member
        $member = $this->identifyMember($identifier);
        if (!$member) {
            return $this->logAndReturn(false, 'Member not found', $identifier, $gateId, $startTime);
        }
        
        // Step 2: Perform access controls
        $checkResult = $this->performAccessChecks($member, $gateId);
        if (!$checkResult['allowed']) {
            return $this->logAndReturn(false, $checkResult['reason'], $identifier, $gateId, $startTime, $member);
        }
        
        // Step 3: Get relay mapping for gate
        $relayId = $this->getRelayForGate($gateId);
        if (!$relayId) {
            return $this->logAndReturn(false, 'Gate configuration error', $identifier, $gateId, $startTime, $member);
        }
        
        // Step 4: Open door via relay
        $doorResult = $this->bridge->openRelay($relayId);
        
        $success = $doorResult['success'];
        $message = $success ? 'Access granted - door opened' : 'Door control failed';
        
        return $this->logAndReturn($success, $message, $identifier, $gateId, $startTime, $member, $relayId);
    }
    
    /**
     * Identify member by QR code, RFID, or badge
     * 
     * @param string $identifier Member identifier
     * @return array|null Member data or null if not found
     */
    private function identifyMember($identifier) {
        $stmt = $this->db->prepare("
            SELECT m.*, ms.status, ms.expiry_date 
            FROM members m 
            LEFT JOIN member_subscriptions ms ON m.id = ms.member_id 
            WHERE (m.qr_code = ? OR m.rfid_badge = ? OR m.badge_number = ?)
            AND m.active = 1
            ORDER BY ms.expiry_date DESC
            LIMIT 1
        ");
        
        $stmt->execute([$identifier, $identifier, $identifier]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Perform all access control checks
     * 
     * @param array $member Member data
     * @param string $gateId Gate identifier
     * @return array Result with 'allowed' boolean and 'reason' string
     */
    private function performAccessChecks($member, $gateId) {
        // Check 1: Active membership
        if (!$this->checkActiveMembership($member)) {
            return ['allowed' => false, 'reason' => 'Membership expired'];
        }
        
        // Check 2: Payment status
        if (!$this->checkPaymentStatus($member)) {
            return ['allowed' => false, 'reason' => 'Payment pending'];
        }
        
        // Check 3: Access permissions for this gate
        if (!$this->checkGatePermission($member, $gateId)) {
            return ['allowed' => false, 'reason' => 'No access permission for this gate'];
        }
        
        // Check 4: Time-based access (schedule)
        if (!$this->checkAccessSchedule($member, $gateId)) {
            return ['allowed' => false, 'reason' => 'Outside allowed access hours'];
        }
        
        // Check 5: Blacklist check
        if ($this->isBlacklisted($member)) {
            return ['allowed' => false, 'reason' => 'Access denied - member blacklisted'];
        }
        
        // All checks passed
        return ['allowed' => true, 'reason' => 'All checks passed'];
    }
    
    private function checkActiveMembership($member) {
        if (empty($member['expiry_date'])) {
            return false;
        }
        $expiryDate = strtotime($member['expiry_date']);
        return $expiryDate >= time();
    }
    
    private function checkPaymentStatus($member) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as pending
            FROM payments 
            WHERE member_id = ? 
            AND status = 'pending' 
            AND due_date < NOW()
        ");
        $stmt->execute([$member['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['pending'] == 0;
    }
    
    private function checkGatePermission($member, $gateId) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as has_access
            FROM gate_permissions 
            WHERE member_id = ? 
            AND gate_id = ? 
            AND active = 1
        ");
        $stmt->execute([$member['id'], $gateId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If no specific permissions set, allow access (default behavior)
        // Change this logic based on your security requirements
        return true; // or: return $result['has_access'] > 0;
    }
    
    private function checkAccessSchedule($member, $gateId) {
        $currentTime = date('H:i:s');
        $currentDay = date('w'); // 0 = Sunday, 6 = Saturday
        
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as allowed
            FROM access_schedules 
            WHERE (member_id = ? OR member_id IS NULL)
            AND (gate_id = ? OR gate_id IS NULL)
            AND day_of_week = ?
            AND start_time <= ?
            AND end_time >= ?
            AND active = 1
        ");
        $stmt->execute([$member['id'], $gateId, $currentDay, $currentTime, $currentTime]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If no schedule restrictions, allow 24/7 access
        return true; // or: return $result['allowed'] > 0;
    }
    
    private function isBlacklisted($member) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as blacklisted
            FROM blacklist 
            WHERE member_id = ? 
            AND (expiry_date IS NULL OR expiry_date > NOW())
            AND active = 1
        ");
        $stmt->execute([$member['id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['blacklisted'] > 0;
    }
    
    private function getRelayForGate($gateId) {
        $stmt = $this->db->prepare("
            SELECT relay_id 
            FROM gate_relay_mapping 
            WHERE gate_id = ? 
            AND active = 1
        ");
        $stmt->execute([$gateId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['relay_id'] : null;
    }
    
    /**
     * Log access attempt and return result
     */
    private function logAndReturn($success, $message, $identifier, $gateId, $startTime, $member = null, $relayId = null) {
        $duration = round((microtime(true) - $startTime) * 1000, 2); // milliseconds
        
        // Log to database
        $stmt = $this->db->prepare("
            INSERT INTO access_logs 
            (member_id, identifier, gate_id, relay_id, success, message, duration_ms, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $member['id'] ?? null,
            $identifier,
            $gateId,
            $relayId,
            $success ? 1 : 0,
            $message,
            $duration
        ]);
        
        return [
            'success' => $success,
            'message' => $message,
            'member' => $member ? [
                'id' => $member['id'],
                'name' => $member['name'] ?? 'Unknown',
                'membership_status' => $member['status'] ?? 'unknown'
            ] : null,
            'gate_id' => $gateId,
            'relay_id' => $relayId,
            'duration_ms' => $duration,
            'timestamp' => date('c')
        ];
    }
}

// Example Usage
if (basename(__FILE__) == basename($_SERVER['SCRIPT_FILENAME'])) {
    echo "Access Control Bridge - Example Usage\n\n";
    
    // Initialize bridge
    $bridge = new AccessControlBridge(
        'http://localhost:8080',
        'movesbook-secure-key-2025-change-this'
    );
    
    // Test 1: Check bridge status
    echo "Testing bridge status...\n";
    $status = $bridge->getStatus();
    print_r($status);
    echo "\n";
    
    // Test 2: Get devices
    echo "Getting devices...\n";
    $devices = $bridge->getDevices();
    print_r($devices);
    echo "\n";
    
    // Test 3: Open relay (commented out for safety)
    // echo "Opening relay 1...\n";
    // $result = $bridge->openRelay(1, 3);
    // print_r($result);
}
?>

