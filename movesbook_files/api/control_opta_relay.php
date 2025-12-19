<?php
/**
 * Control OPTA Relay Endpoint
 * Turns relay ON or OFF manually from "Execute check of doors" panel
 * 
 * Actions: 'on' or 'off'
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/AccessControlBridge.php';

// Get input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

$reader_id = intval($input['reader_id'] ?? 0);
$action = strtolower($input['action'] ?? ''); // 'on' or 'off'

if (!$reader_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Reader ID required']);
    exit;
}

if (!in_array($action, ['on', 'off'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Action must be "on" or "off"']);
    exit;
}

// Get reader configuration
$stmt = $db->prepare("SELECT * FROM card_readers WHERE id = ?");
$stmt->execute([$reader_id]);
$reader = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reader) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Reader not found']);
    exit;
}

// Check if this is an OPTA Finder
if ($reader['relay_type'] !== 'opta_finder') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Reader is not OPTA Finder type']);
    exit;
}

$opta_config = json_decode($reader['opta_config'] ?? '{}', true);

if (empty($opta_config['bridge_url']) || empty($opta_config['bridge_api_key'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'OPTA Finder not properly configured']);
    exit;
}

try {
    // Initialize bridge
    $bridge = new AccessControlBridge(
        $opta_config['bridge_url'],
        $opta_config['bridge_api_key']
    );
    
    $relay_number = $opta_config['relay_number'] ?? 1;
    
    if ($action === 'on') {
        // Turn ON (keep ON indefinitely until manually turned OFF)
        $result = $bridge->openRelay($relay_number, 999999); // Very long duration
        
        if ($result['success']) {
            // Log the action
            logRelayControl($db, $reader_id, $_SESSION['user_id'], 'on', true);
            
            echo json_encode([
                'success' => true,
                'message' => 'Relay turned ON',
                'reader_id' => $reader_id,
                'relay_number' => $relay_number,
                'action' => 'on',
                'timestamp' => date('c')
            ]);
        } else {
            throw new Exception($result['error'] ?? 'Failed to turn relay ON');
        }
        
    } else { // action === 'off'
        // Turn OFF
        // Send a command with 0 duration to turn off immediately
        $result = $bridge->openRelay($relay_number, 0);
        
        if ($result['success']) {
            // Log the action
            logRelayControl($db, $reader_id, $_SESSION['user_id'], 'off', true);
            
            echo json_encode([
                'success' => true,
                'message' => 'Relay turned OFF',
                'reader_id' => $reader_id,
                'relay_number' => $relay_number,
                'action' => 'off',
                'timestamp' => date('c')
            ]);
        } else {
            throw new Exception($result['error'] ?? 'Failed to turn relay OFF');
        }
    }
    
} catch (Exception $e) {
    // Log the failure
    logRelayControl($db, $reader_id, $_SESSION['user_id'], $action, false, $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'reader_id' => $reader_id
    ]);
}

/**
 * Log relay control action
 */
function logRelayControl($db, $reader_id, $user_id, $action, $success, $error = null) {
    try {
        $stmt = $db->prepare("
            INSERT INTO relay_control_logs 
            (reader_id, user_id, action, success, error_message, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $reader_id,
            $user_id,
            $action,
            $success ? 1 : 0,
            $error
        ]);
    } catch (Exception $e) {
        error_log("Failed to log relay control: " . $e->getMessage());
    }
}
?>

