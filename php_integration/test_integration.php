<?php
/**
 * Test script for Access Control Integration
 * Run this to verify the integration is working
 * 
 * Usage: php test_integration.php
 */

require_once __DIR__ . '/AccessControlBridge.php';

echo "\n";
echo "╔═══════════════════════════════════════════════════════════╗\n";
echo "║   Access Control Integration Test                        ║\n";
echo "║   movesbook.net Platform                                 ║\n";
echo "╚═══════════════════════════════════════════════════════════╝\n";
echo "\n";

// Configuration
$bridgeUrl = 'http://localhost:8080';
$apiKey = 'movesbook-secure-key-2025-change-this';

echo "Bridge URL: {$bridgeUrl}\n";
echo "API Key: " . substr($apiKey, 0, 20) . "...\n\n";

// Initialize bridge
$bridge = new AccessControlBridge($bridgeUrl, $apiKey);

// Test 1: Check bridge status
echo "═══════════════════════════════════════════════════════════\n";
echo "Test 1: Checking bridge status...\n";
echo "═══════════════════════════════════════════════════════════\n";
$status = $bridge->getStatus();

if ($status['success']) {
    echo "✅ Bridge is running\n";
    echo "   Status: " . $status['status'] . "\n";
    echo "   Total commands: " . ($status['statistics']['total_commands'] ?? 0) . "\n";
    echo "   Successful: " . ($status['statistics']['successful_commands'] ?? 0) . "\n";
    echo "   Failed: " . ($status['statistics']['failed_commands'] ?? 0) . "\n";
    echo "   Devices: " . $status['devices'] . "\n";
} else {
    echo "❌ Bridge is not running or not reachable\n";
    echo "   Error: " . ($status['error'] ?? 'Unknown error') . "\n";
    echo "\n";
    echo "Make sure:\n";
    echo "1. Bridge application is running (python relay_bridge.py)\n";
    echo "2. Bridge URL is correct: {$bridgeUrl}\n";
    echo "3. API key matches the one in config.json\n";
    exit(1);
}
echo "\n";

// Test 2: Get devices
echo "═══════════════════════════════════════════════════════════\n";
echo "Test 2: Getting configured devices...\n";
echo "═══════════════════════════════════════════════════════════\n";
$devices = $bridge->getDevices();

if ($devices['success']) {
    echo "✅ Found " . count($devices['devices']) . " device(s):\n\n";
    foreach ($devices['devices'] as $device) {
        echo "   📍 " . $device['name'] . "\n";
        echo "      ID: " . $device['id'] . "\n";
        echo "      Type: " . $device['type'] . "\n";
        echo "      Relay #: " . ($device['relay_number'] ?? 'N/A') . "\n";
        echo "\n";
    }
} else {
    echo "❌ Failed to get devices\n";
    echo "   Error: " . ($devices['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

// Test 3: Test relay opening (optional - commented out for safety)
echo "═══════════════════════════════════════════════════════════\n";
echo "Test 3: Test relay opening\n";
echo "═══════════════════════════════════════════════════════════\n";
echo "⚠️  This test will actually open a relay!\n";
echo "   Uncomment the code below to test relay opening.\n";
echo "   Make sure you want to physically open a door before running this.\n";
echo "\n";

/*
// Uncomment to test actual relay opening
$relayId = 1; // Change this to your relay ID
$duration = 3; // seconds

echo "Opening relay {$relayId} for {$duration} seconds...\n";
$result = $bridge->openRelay($relayId, $duration);

if ($result['success']) {
    echo "✅ Relay opened successfully\n";
    echo "   Relay ID: " . $result['relay_id'] . "\n";
    echo "   Timestamp: " . $result['timestamp'] . "\n";
} else {
    echo "❌ Failed to open relay\n";
    echo "   Error: " . ($result['error'] ?? 'Unknown error') . "\n";
}
*/

// Test 4: Simulate complete workflow (if database is configured)
echo "═══════════════════════════════════════════════════════════\n";
echo "Test 4: Complete workflow test\n";
echo "═══════════════════════════════════════════════════════════\n";
echo "This test requires database configuration.\n";
echo "See database_schema.sql and config.php\n";
echo "\n";

// Check if database configuration exists
if (file_exists(__DIR__ . '/config.php')) {
    echo "✅ config.php found\n";
    
    require_once __DIR__ . '/config.php';
    
    try {
        $db = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
        
        echo "✅ Database connection successful\n";
        
        // Test with sample data (without actually opening door)
        echo "\n";
        echo "You can now test the complete workflow using:\n";
        echo "  curl -X POST http://your-server/api_access_control.php \\\n";
        echo "       -H 'Content-Type: application/json' \\\n";
        echo "       -d '{\"identifier\":\"QR123456\",\"gate_id\":\"gate_1\"}'\n";
        echo "\n";
        
    } catch (PDOException $e) {
        echo "❌ Database connection failed\n";
        echo "   Error: " . $e->getMessage() . "\n";
        echo "\n";
        echo "Please configure database settings in config.php\n";
    }
} else {
    echo "⚠️  config.php not found\n";
    echo "   Copy config.php and update with your settings\n";
}
echo "\n";

// Summary
echo "═══════════════════════════════════════════════════════════\n";
echo "Test Summary\n";
echo "═══════════════════════════════════════════════════════════\n";
echo "\n";
echo "Next Steps:\n";
echo "1. Configure database (see database_schema.sql)\n";
echo "2. Update config.php with your settings\n";
echo "3. Configure gate/relay mappings in database\n";
echo "4. Test with QR/RFID scanner\n";
echo "5. Deploy to production\n";
echo "\n";
echo "Documentation: See GUIDE.md for complete instructions\n";
echo "\n";
?>

