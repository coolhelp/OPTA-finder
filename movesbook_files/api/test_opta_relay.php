<?php
/**
 * Test OPTA Relay Endpoint
 * For MovesBook Platform - Card Reader Advanced Settings
 * 
 * Called from: ClubSettings/club_cardreader_sporthalls_settings
 * Tests relay configuration directly from admin interface
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Include bridge class
require_once __DIR__ . '/../../includes/AccessControlBridge.php';

// Get input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

$bridgeUrl = trim($input['bridge_url'] ?? '');
$bridgeApiKey = trim($input['bridge_api_key'] ?? '');
$relayNumber = intval($input['relay_number'] ?? 1);

// Validate input
if (empty($bridgeUrl)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Bridge URL is required']);
    exit;
}

if (empty($bridgeApiKey)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Bridge API key is required']);
    exit;
}

if ($relayNumber < 1 || $relayNumber > 4) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Relay number must be between 1 and 4']);
    exit;
}

try {
    // Initialize bridge
    $bridge = new AccessControlBridge($bridgeUrl, $bridgeApiKey);
    
    // Test relay (open for 3 seconds)
    $result = $bridge->openRelay($relayNumber, 3);
    
    if ($result['success']) {
        // Log test in database (optional)
        // logRelayTest($_SESSION['user_id'], $relayNumber, true);
        
        echo json_encode([
            'success' => true,
            'message' => 'Relay opened successfully! Check if door opened.',
            'relay_id' => $relayNumber,
            'timestamp' => $result['timestamp']
        ]);
    } else {
        // Log failure (optional)
        // logRelayTest($_SESSION['user_id'], $relayNumber, false, $result['error']);
        
        echo json_encode([
            'success' => false,
            'error' => $result['error'] ?? 'Failed to open relay',
            'message' => $result['message'] ?? 'Unknown error'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'message' => 'Exception occurred during relay test'
    ]);
}

/**
 * Optional: Log relay test in database
 */
function logRelayTest($user_id, $relay_number, $success, $error = null) {
    global $db;
    
    $stmt = $db->prepare("
        INSERT INTO relay_test_logs 
        (user_id, relay_number, success, error_message, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([
        $user_id,
        $relay_number,
        $success ? 1 : 0,
        $error
    ]);
}
?>

