<?php
/**
 * Check OPTA Finder Status Endpoint
 * For MovesBook Platform - Card Reader Advanced Settings
 * 
 * Checks if bridge application is running and if OPTA is connected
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

if (empty($bridgeUrl) || empty($bridgeApiKey)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing bridge URL or API key']);
    exit;
}

try {
    // Initialize bridge
    $bridge = new AccessControlBridge($bridgeUrl, $bridgeApiKey);
    
    // Check bridge status
    $status = $bridge->getStatus();
    
    if ($status['success']) {
        // Get devices
        $devices = $bridge->getDevices();
        
        echo json_encode([
            'success' => true,
            'bridge_running' => true,
            'bridge_status' => $status['status'],
            'statistics' => $status['statistics'] ?? [],
            'opta_connected' => $devices['success'] && count($devices['devices']) > 0,
            'device_count' => $devices['success'] ? count($devices['devices']) : 0,
            'devices' => $devices['devices'] ?? [],
            'timestamp' => date('c')
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'bridge_running' => false,
            'opta_connected' => false,
            'error' => $status['error'] ?? 'Bridge not responding',
            'timestamp' => date('c')
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'bridge_running' => false,
        'opta_connected' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('c')
    ]);
}
?>

