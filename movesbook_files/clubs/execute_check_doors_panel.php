<?php
/**
 * Execute the Check of Doors - OPTA Finder Testing Panel
 * Shows all enabled readers and allows manual relay control (ON/OFF)
 * 
 * Location: Access Control → Testing → Execute the check of doors
 */

session_start();
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/AccessControlBridge.php';

// Get all enabled readers
$stmt = $db->prepare("
    SELECT * FROM card_readers 
    WHERE active = 1 
    ORDER BY name ASC
");
$stmt->execute();
$readers = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Check Doors - OPTA Finder Control</title>
    <style>
        .readers-panel {
            max-width: 800px;
            margin: 20px auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .panel-header {
            background: #007bff;
            color: white;
            padding: 15px 20px;
            border-radius: 8px 8px 0 0;
            font-size: 18px;
            font-weight: bold;
        }
        
        .reader-item {
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .reader-item:last-child {
            border-bottom: none;
        }
        
        .reader-item:hover {
            background: #f8f9fa;
        }
        
        .reader-info {
            flex: 1;
        }
        
        .reader-name {
            font-weight: bold;
            font-size: 16px;
            color: #333;
        }
        
        .reader-type {
            font-size: 13px;
            color: #666;
            margin-top: 3px;
        }
        
        .reader-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .relay-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-off {
            background: #e0e0e0;
            color: #666;
        }
        
        .status-on {
            background: #28a745;
            color: white;
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .btn-on {
            background: #28a745;
            color: white;
        }
        
        .btn-on:hover {
            background: #218838;
        }
        
        .btn-off {
            background: #dc3545;
            color: white;
        }
        
        .btn-off:hover {
            background: #c82333;
        }
        
        .btn-test {
            background: #007bff;
            color: white;
        }
        
        .no-readers {
            padding: 40px;
            text-align: center;
            color: #666;
        }
        
        .alert {
            padding: 10px 15px;
            margin: 10px 20px;
            border-radius: 5px;
            font-size: 13px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>

<div class="readers-panel">
    <div class="panel-header">
        📡 Execute Check of Doors - OPTA Finder Control
    </div>
    
    <?php if (empty($readers)): ?>
        <div class="no-readers">
            <p>No enabled readers found.</p>
        </div>
    <?php else: ?>
        <?php foreach ($readers as $reader): ?>
            <?php
            $relay_type = $reader['relay_type'] ?? 'standard';
            $is_opta = ($relay_type === 'opta_finder');
            $opta_config = $is_opta ? json_decode($reader['opta_config'] ?? '{}', true) : null;
            ?>
            
            <div class="reader-item" id="reader_<?= $reader['id'] ?>">
                <div class="reader-info">
                    <div class="reader-name">
                        <?= htmlspecialchars($reader['name']) ?>
                    </div>
                    <div class="reader-type">
                        <?php if ($is_opta): ?>
                            🔌 OPTA Finder - Relay #<?= $opta_config['relay_number'] ?? 1 ?>
                        <?php elseif ($relay_type === 'PHS'): ?>
                            📡 PHS Relay
                        <?php else: ?>
                            🔧 Standard Relay
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="reader-controls">
                    <span class="relay-status status-off" id="status_<?= $reader['id'] ?>">
                        ● OFF
                    </span>
                    
                    <?php if ($is_opta): ?>
                        <!-- OPTA Finder Controls -->
                        <button class="btn btn-on" 
                                onclick="controlRelay(<?= $reader['id'] ?>, 'on')"
                                id="btn_on_<?= $reader['id'] ?>">
                            ▶ Turn ON
                        </button>
                        
                        <button class="btn btn-off" 
                                onclick="controlRelay(<?= $reader['id'] ?>, 'off')"
                                id="btn_off_<?= $reader['id'] ?>">
                            ⏹ Turn OFF
                        </button>
                        
                        <button class="btn btn-test" 
                                onclick="testRelay(<?= $reader['id'] ?>)"
                                id="btn_test_<?= $reader['id'] ?>">
                            ⚡ Test (3s)
                        </button>
                    <?php else: ?>
                        <!-- Non-OPTA relays -->
                        <button class="btn btn-test" 
                                onclick="openStandardDoor(<?= $reader['id'] ?>)">
                            🚪 Open Door
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <div id="result_<?= $reader['id'] ?>" style="display: none;"></div>
            
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
// Store relay states
const relayStates = {};

// Control OPTA relay (ON or OFF)
function controlRelay(readerId, action) {
    const statusSpan = document.getElementById('status_' + readerId);
    const btnOn = document.getElementById('btn_on_' + readerId);
    const btnOff = document.getElementById('btn_off_' + readerId);
    const btnTest = document.getElementById('btn_test_' + readerId);
    const resultDiv = document.getElementById('result_' + readerId);
    
    // Disable buttons
    btnOn.disabled = true;
    btnOff.disabled = true;
    btnTest.disabled = true;
    
    // Update status
    statusSpan.textContent = action === 'on' ? '⟳ Turning ON...' : '⟳ Turning OFF...';
    statusSpan.className = 'relay-status status-off';
    
    // Send request
    fetch('/api/control_opta_relay.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            reader_id: readerId,
            action: action
        })
    })
    .then(response => response.json())
    .then(data => {
        // Re-enable buttons
        btnOn.disabled = false;
        btnOff.disabled = false;
        btnTest.disabled = false;
        
        if (data.success) {
            // Update status
            if (action === 'on') {
                statusSpan.textContent = '● ON';
                statusSpan.className = 'relay-status status-on';
                relayStates[readerId] = 'on';
            } else {
                statusSpan.textContent = '● OFF';
                statusSpan.className = 'relay-status status-off';
                relayStates[readerId] = 'off';
            }
            
            // Show success message
            resultDiv.className = 'alert alert-success';
            resultDiv.textContent = '✓ Relay ' + action.toUpperCase() + ' successfully';
            resultDiv.style.display = 'block';
            
            setTimeout(() => {
                resultDiv.style.display = 'none';
            }, 3000);
        } else {
            statusSpan.textContent = '● ERROR';
            statusSpan.className = 'relay-status status-off';
            
            resultDiv.className = 'alert alert-danger';
            resultDiv.textContent = '✗ Failed: ' + (data.error || 'Unknown error');
            resultDiv.style.display = 'block';
        }
    })
    .catch(error => {
        // Re-enable buttons
        btnOn.disabled = false;
        btnOff.disabled = false;
        btnTest.disabled = false;
        
        statusSpan.textContent = '● ERROR';
        statusSpan.className = 'relay-status status-off';
        
        resultDiv.className = 'alert alert-danger';
        resultDiv.textContent = '✗ Connection error: ' + error.message;
        resultDiv.style.display = 'block';
    });
}

// Test relay (turn ON for 3 seconds, then OFF)
function testRelay(readerId) {
    const statusSpan = document.getElementById('status_' + readerId);
    const btnTest = document.getElementById('btn_test_' + readerId);
    const resultDiv = document.getElementById('result_' + readerId);
    
    btnTest.disabled = true;
    btnTest.textContent = '⏳ Testing...';
    
    // Turn ON
    controlRelay(readerId, 'on');
    
    // Wait 3 seconds, then turn OFF
    setTimeout(() => {
        controlRelay(readerId, 'off');
        btnTest.disabled = false;
        btnTest.textContent = '⚡ Test (3s)';
    }, 3000);
}

// Open standard door (non-OPTA)
function openStandardDoor(readerId) {
    // Use existing "Open a door" functionality
    window.parent.postMessage({
        action: 'open_door',
        reader_id: readerId
    }, '*');
}

// Auto-refresh status every 10 seconds (optional)
setInterval(() => {
    // Could add status polling here if needed
}, 10000);
</script>

</body>
</html>

