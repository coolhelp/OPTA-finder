<?php
/**
 * Access Control Test Panel
 * For MovesBook Platform - Access Control Tab
 * 
 * Location: https://movesbook.net/clubs/clubindex
 * Appears when clicking the washer/settings button next to Status
 * 
 * This adds TEST functionality for OPTA Finder relays
 */

// This code should be included in the Access Control options panel
// that appears when clicking the washer button

// Get current reader/gate configuration
$reader_id = $_GET['reader_id'] ?? $_SESSION['current_reader_id'] ?? 0;
$gate_id = $_GET['gate_id'] ?? $_SESSION['current_gate_id'] ?? 0;

if ($reader_id || $gate_id) {
    // Get reader configuration from database
    $stmt = $db->prepare("
        SELECT cr.*, grm.relay_id, grm.relay_number
        FROM card_readers cr
        LEFT JOIN gate_relay_mapping grm ON cr.id = grm.reader_id
        WHERE cr.id = ? OR grm.gate_id = ?
        LIMIT 1
    ");
    $stmt->execute([$reader_id, $gate_id]);
    $reader = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reader && $reader['relay_type'] === 'opta_finder') {
        $opta_config = json_decode($reader['opta_config'] ?? '{}', true);
        ?>
        
        <!-- OPTA Finder Test Section -->
        <div class="opta-test-panel" style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 5px; border: 2px solid #007bff;">
            <h5 style="margin-top: 0; color: #007bff;">
                <i class="fa fa-bolt"></i> OPTA Finder Relay Test
            </h5>
            
            <div style="margin-bottom: 10px;">
                <strong>Reader:</strong> <?= htmlspecialchars($reader['name'] ?? 'Unknown') ?><br>
                <strong>Type:</strong> OPTA Finder<br>
                <strong>Relay:</strong> #<?= $opta_config['relay_number'] ?? 1 ?><br>
                <strong>Duration:</strong> <?= $opta_config['open_duration'] ?? 3 ?>s
            </div>
            
            <div style="margin-bottom: 10px;">
                <button type="button" id="test_opta_relay_btn" class="btn btn-primary btn-lg" style="width: 100%;">
                    <i class="fa fa-bolt"></i> TEST RELAY - OPEN DOOR
                </button>
            </div>
            
            <div id="opta_test_result" style="display: none; margin-top: 10px;">
                <!-- Test result will appear here -->
            </div>
            
            <div style="margin-top: 15px; padding: 10px; background: white; border-radius: 5px;">
                <strong>Status:</strong><br>
                <span style="display: inline-block; margin: 5px 0;">
                    Bridge: <span id="bridge_status_indicator" class="badge" style="background: #6c757d;">●</span>
                </span><br>
                <span style="display: inline-block; margin: 5px 0;">
                    OPTA: <span id="opta_status_indicator" class="badge" style="background: #6c757d;">●</span>
                </span>
                <button type="button" id="check_status_btn" class="btn btn-sm btn-info" style="margin-left: 10px;">
                    <i class="fa fa-refresh"></i> Check
                </button>
            </div>
        </div>
        
        <script>
        // Test Relay Button
        document.getElementById('test_opta_relay_btn')?.addEventListener('click', function() {
            const button = this;
            const resultDiv = document.getElementById('opta_test_result');
            
            // Disable button
            button.disabled = true;
            button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testing...';
            resultDiv.style.display = 'none';
            
            // Configuration from PHP
            const config = {
                bridge_url: '<?= htmlspecialchars($opta_config['bridge_url'] ?? 'http://localhost:8080') ?>',
                bridge_api_key: '<?= htmlspecialchars($opta_config['bridge_api_key'] ?? '') ?>',
                relay_number: <?= intval($opta_config['relay_number'] ?? 1) ?>,
                reader_id: <?= intval($reader_id) ?>
            };
            
            // Send test request
            fetch('/api/test_opta_relay.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(config)
            })
            .then(response => response.json())
            .then(data => {
                // Re-enable button
                button.disabled = false;
                button.innerHTML = '<i class="fa fa-bolt"></i> TEST RELAY - OPEN DOOR';
                
                // Show result
                resultDiv.style.display = 'block';
                
                if (data.success) {
                    resultDiv.className = 'alert alert-success';
                    resultDiv.innerHTML = `
                        <i class="fa fa-check-circle"></i> 
                        <strong>SUCCESS!</strong> Relay opened. Check if door opened.<br>
                        <small>Relay #${data.relay_id} | ${data.timestamp}</small>
                    `;
                    
                    // Play success sound (optional)
                    try {
                        new Audio('/sounds/success.mp3').play();
                    } catch(e) {}
                    
                } else {
                    resultDiv.className = 'alert alert-danger';
                    resultDiv.innerHTML = `
                        <i class="fa fa-times-circle"></i> 
                        <strong>FAILED!</strong> ${data.error || data.message || 'Unknown error'}<br>
                        <small>Check bridge application and OPTA connection</small>
                    `;
                    
                    // Play error sound (optional)
                    try {
                        new Audio('/sounds/error.mp3').play();
                    } catch(e) {}
                }
                
                // Auto-hide after 8 seconds
                setTimeout(() => {
                    resultDiv.style.display = 'none';
                }, 8000);
            })
            .catch(error => {
                // Re-enable button
                button.disabled = false;
                button.innerHTML = '<i class="fa fa-bolt"></i> TEST RELAY - OPEN DOOR';
                
                // Show error
                resultDiv.style.display = 'block';
                resultDiv.className = 'alert alert-danger';
                resultDiv.innerHTML = `
                    <i class="fa fa-times-circle"></i> 
                    <strong>ERROR!</strong> ${error.message}<br>
                    <small>Connection error - check network</small>
                `;
            });
        });
        
        // Check Status Button
        document.getElementById('check_status_btn')?.addEventListener('click', function() {
            const bridgeIndicator = document.getElementById('bridge_status_indicator');
            const optaIndicator = document.getElementById('opta_status_indicator');
            
            // Show checking state
            bridgeIndicator.style.background = '#ffc107';
            bridgeIndicator.textContent = '⟳';
            optaIndicator.style.background = '#ffc107';
            optaIndicator.textContent = '⟳';
            
            const config = {
                bridge_url: '<?= htmlspecialchars($opta_config['bridge_url'] ?? 'http://localhost:8080') ?>',
                bridge_api_key: '<?= htmlspecialchars($opta_config['bridge_api_key'] ?? '') ?>'
            };
            
            fetch('/api/check_opta_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(config)
            })
            .then(response => response.json())
            .then(data => {
                // Update bridge status
                if (data.bridge_running) {
                    bridgeIndicator.style.background = '#28a745';
                    bridgeIndicator.textContent = '●';
                } else {
                    bridgeIndicator.style.background = '#dc3545';
                    bridgeIndicator.textContent = '●';
                }
                
                // Update OPTA status
                if (data.opta_connected) {
                    optaIndicator.style.background = '#28a745';
                    optaIndicator.textContent = '●';
                } else {
                    optaIndicator.style.background = '#dc3545';
                    optaIndicator.textContent = '●';
                }
            })
            .catch(error => {
                bridgeIndicator.style.background = '#dc3545';
                bridgeIndicator.textContent = '●';
                optaIndicator.style.background = '#dc3545';
                optaIndicator.textContent = '●';
            });
        });
        
        // Auto-check status on load
        document.getElementById('check_status_btn')?.click();
        </script>
        
        <style>
        .opta-test-panel {
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .opta-test-panel .btn {
            transition: all 0.2s;
        }
        
        .opta-test-panel .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .opta-test-panel .alert {
            animation: fadeIn 0.3s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        </style>
        
        <?php
    } else {
        // Not an OPTA Finder relay - show standard controls
        ?>
        <!-- Standard relay controls (existing MovesBook functionality) -->
        <?php
    }
} else {
    echo '<div class="alert alert-warning">No reader/gate selected</div>';
}
?>

