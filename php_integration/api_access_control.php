<?php
/**
 * Access Control API Endpoint
 * Handles QR/RFID/Badge scanning requests from gate readers
 * 
 * Usage: POST /api_access_control.php
 * Body: {"identifier": "QR123456", "gate_id": "gate_1"}
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Include required files
require_once __DIR__ . '/AccessControlBridge.php';
require_once __DIR__ . '/config.php'; // Your database configuration

try {
    // Parse request body
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    if (empty($input['identifier'])) {
        throw new Exception('Missing identifier');
    }
    
    if (empty($input['gate_id'])) {
        throw new Exception('Missing gate_id');
    }
    
    $identifier = trim($input['identifier']);
    $gateId = trim($input['gate_id']);
    
    // Initialize database connection
    // Adjust these credentials according to your setup
    $db = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    
    // Initialize Access Control Manager
    $manager = new AccessControlManager(
        $db,
        BRIDGE_URL,      // e.g., 'http://localhost:8080'
        BRIDGE_API_KEY   // Bridge application API key
    );
    
    // Process access request
    $result = $manager->processAccessRequest($identifier, $gateId);
    
    // Return response
    http_response_code($result['success'] ? 200 : 403);
    echo json_encode($result);
    
} catch (Exception $e) {
    // Log error
    error_log("Access Control Error: " . $e->getMessage());
    
    // Return error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ]);
}
?>

