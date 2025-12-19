<?php
/**
 * Open Door Handler - Modified to support OPTA Finder
 * Handles the "Open a door" button in Access Control panel
 * 
 * This file modifies the existing door opening logic to support OPTA Finder relays
 */

session_start();
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/AccessControlBridge.php';

// Get the selected reader from the form
$reader_id = $_POST['reader_id'] ?? $_GET['reader_id'] ?? 0;

if (!$reader_id) {
    echo json_encode([
        'success' => false,
        'message' => 'No reader selected'
    ]);
    exit;
}

// Get reader configuration from database
$stmt = $db->prepare("SELECT * FROM card_readers WHERE id = ?");
$stmt->execute([$reader_id]);
$reader = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reader) {
    echo json_encode([
        'success' => false,
        'message' => 'Reader not found'
    ]);
    exit;
}

// Check reader type and open accordingly
$relay_type = $reader['relay_type'] ?? 'standard';

try {
    if ($relay_type === 'opta_finder') {
        // ============================================
        // OPTA Finder Relay Opening
        // ============================================
        
        $opta_config = json_decode($reader['opta_config'] ?? '{}', true);
        
        if (empty($opta_config['bridge_url']) || empty($opta_config['bridge_api_key'])) {
            throw new Exception('OPTA Finder not properly configured');
        }
        
        // Initialize bridge
        $bridge = new AccessControlBridge(
            $opta_config['bridge_url'],
            $opta_config['bridge_api_key']
        );
        
        // Open relay
        $relay_number = $opta_config['relay_number'] ?? 1;
        $duration = $opta_config['open_duration'] ?? 3;
        
        $result = $bridge->openRelay($relay_number, $duration);
        
        if ($result['success']) {
            // Log the action
            logDoorOpen($db, $reader_id, $_SESSION['user_id'] ?? 0, 'OPTA Finder', true);
            
            echo json_encode([
                'success' => true,
                'message' => "Door '{$reader['name']}' opened successfully",
                'relay_type' => 'OPTA Finder',
                'relay_number' => $relay_number,
                'duration' => $duration
            ]);
        } else {
            throw new Exception($result['error'] ?? 'Failed to open OPTA relay');
        }
        
    } elseif ($relay_type === 'PHS') {
        // ============================================
        // PHS Relay Opening (existing logic)
        // ============================================
        
        // Your existing PHS relay opening code here
        $ip = $reader['ip_public'] ?? $reader['ip_local'] ?? '';
        $closing_time = $reader['closing_time_relay'] ?? 100; // milliseconds
        
        if (empty($ip)) {
            throw new Exception('PHS relay IP not configured');
        }
        
        // Example PHS opening logic (adjust to your actual implementation)
        $result = openPHSRelay($ip, $closing_time);
        
        if ($result) {
            logDoorOpen($db, $reader_id, $_SESSION['user_id'] ?? 0, 'PHS', true);
            
            echo json_encode([
                'success' => true,
                'message' => "Door '{$reader['name']}' opened successfully",
                'relay_type' => 'PHS'
            ]);
        } else {
            throw new Exception('Failed to open PHS relay');
        }
        
    } else {
        // ============================================
        // Standard/Other Relay Types
        // ============================================
        
        // Your existing standard relay opening code
        $result = openStandardRelay($reader);
        
        if ($result) {
            logDoorOpen($db, $reader_id, $_SESSION['user_id'] ?? 0, 'Standard', true);
            
            echo json_encode([
                'success' => true,
                'message' => "Door '{$reader['name']}' opened successfully",
                'relay_type' => 'Standard'
            ]);
        } else {
            throw new Exception('Failed to open relay');
        }
    }
    
} catch (Exception $e) {
    // Log the failure
    logDoorOpen($db, $reader_id, $_SESSION['user_id'] ?? 0, $relay_type, false, $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'relay_type' => $relay_type
    ]);
}

/**
 * Log door open action
 */
function logDoorOpen($db, $reader_id, $user_id, $relay_type, $success, $error = null) {
    try {
        $stmt = $db->prepare("
            INSERT INTO door_open_logs 
            (reader_id, user_id, relay_type, success, error_message, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $reader_id,
            $user_id,
            $relay_type,
            $success ? 1 : 0,
            $error
        ]);
    } catch (Exception $e) {
        error_log("Failed to log door open: " . $e->getMessage());
    }
}

/**
 * Example PHS relay opening function
 * Replace with your actual PHS implementation
 */
function openPHSRelay($ip, $closing_time_ms) {
    // Your existing PHS relay opening logic
    // This is just a placeholder
    
    // Example: Send command to PHS device
    try {
        $url = "http://{$ip}/open";
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'duration' => $closing_time_ms
        ]));
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $http_code == 200;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Example standard relay opening function
 * Replace with your actual implementation
 */
function openStandardRelay($reader) {
    // Your existing standard relay opening logic
    return true; // Placeholder
}
?>

