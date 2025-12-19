<?php
/**
 * OPTA Finder Settings Form Component
 * For MovesBook Platform
 * 
 * Include this in: ClubSettings/club_cardreader_sporthalls_settings.php
 * Usage: include __DIR__ . '/../includes/opta_settings_form.php';
 */

// Assumes $reader array is available with current reader configuration
$opta_config = [];
$is_opta = false;

if (isset($reader) && $reader['relay_type'] === 'opta_finder') {
    $is_opta = true;
    $opta_config = json_decode($reader['opta_config'] ?? '{}', true);
}

$connection_type = $opta_config['connection_type'] ?? 'modbus_tcp';
?>

<style>
.opta-settings-panel {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 20px;
    margin-top: 15px;
}

.opta-settings-panel h4 {
    color: #495057;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #007bff;
}

.opta-form-group {
    margin-bottom: 15px;
}

.opta-form-group label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 5px;
    display: block;
}

.opta-test-section {
    background: #e7f3ff;
    border: 1px solid #b3d9ff;
    border-radius: 5px;
    padding: 15px;
    margin-top: 20px;
}

.opta-status-panel {
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    padding: 15px;
    margin-top: 15px;
}

.status-badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.status-success {
    background: #d4edda;
    color: #155724;
}

.status-danger {
    background: #f8d7da;
    color: #721c24;
}

.status-unknown {
    background: #e2e3e5;
    color: #383d41;
}
</style>

<!-- OPTA Finder Settings Panel -->
<div id="opta_finder_settings" class="opta-settings-panel" style="display: <?= $is_opta ? 'block' : 'none' ?>;">
    <h4><i class="fa fa-cog"></i> OPTA Finder Configuration</h4>
    
    <!-- Connection Type -->
    <div class="opta-form-group">
        <label for="opta_connection_type">Connection Type:</label>
        <select name="opta_connection_type" id="opta_connection_type" class="form-control">
            <option value="modbus_tcp" <?= $connection_type === 'modbus_tcp' ? 'selected' : '' ?>>
                Modbus TCP (Ethernet/WiFi)
            </option>
            <option value="modbus_rtu" <?= $connection_type === 'modbus_rtu' ? 'selected' : '' ?>>
                Modbus RTU (Serial/RS485)
            </option>
            <option value="http" <?= $connection_type === 'http' ? 'selected' : '' ?>>
                HTTP/REST API
            </option>
        </select>
        <small class="form-text text-muted">How the bridge connects to OPTA Finder device</small>
    </div>
    
    <!-- Modbus TCP Settings -->
    <div id="modbus_tcp_settings" style="display: <?= $connection_type === 'modbus_tcp' ? 'block' : 'none' ?>;">
        <div class="opta-form-group">
            <label for="opta_host">OPTA IP Address: *</label>
            <input type="text" name="opta_host" id="opta_host" class="form-control" 
                   placeholder="192.168.1.100" value="<?= htmlspecialchars($opta_config['host'] ?? '') ?>">
            <small class="form-text text-muted">IP address of OPTA Finder on local network</small>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="opta-form-group">
                    <label for="opta_port">Modbus Port:</label>
                    <input type="number" name="opta_port" id="opta_port" class="form-control" 
                           value="<?= $opta_config['port'] ?? 502 ?>" min="1" max="65535">
                    <small class="form-text text-muted">Usually 502</small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="opta-form-group">
                    <label for="opta_unit_id">Unit ID:</label>
                    <input type="number" name="opta_unit_id" id="opta_unit_id" class="form-control" 
                           value="<?= $opta_config['unit_id'] ?? 1 ?>" min="1" max="247">
                    <small class="form-text text-muted">Modbus slave ID (usually 1)</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modbus RTU Settings -->
    <div id="modbus_rtu_settings" style="display: <?= $connection_type === 'modbus_rtu' ? 'block' : 'none' ?>;">
        <div class="opta-form-group">
            <label for="opta_serial_port">Serial Port: *</label>
            <input type="text" name="opta_serial_port" id="opta_serial_port" class="form-control" 
                   placeholder="COM3 (Windows) or /dev/ttyUSB0 (Linux)" 
                   value="<?= htmlspecialchars($opta_config['serial_port'] ?? '') ?>">
            <small class="form-text text-muted">Serial port for RS485/USB connection</small>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="opta-form-group">
                    <label for="opta_baudrate">Baud Rate:</label>
                    <select name="opta_baudrate" id="opta_baudrate" class="form-control">
                        <option value="9600" <?= ($opta_config['baudrate'] ?? 9600) == 9600 ? 'selected' : '' ?>>9600</option>
                        <option value="19200" <?= ($opta_config['baudrate'] ?? 9600) == 19200 ? 'selected' : '' ?>>19200</option>
                        <option value="38400" <?= ($opta_config['baudrate'] ?? 9600) == 38400 ? 'selected' : '' ?>>38400</option>
                        <option value="57600" <?= ($opta_config['baudrate'] ?? 9600) == 57600 ? 'selected' : '' ?>>57600</option>
                    </select>
                </div>
            </div>
            <div class="col-md-6">
                <div class="opta-form-group">
                    <label for="opta_unit_id_rtu">Unit ID:</label>
                    <input type="number" name="opta_unit_id_rtu" id="opta_unit_id_rtu" class="form-control" 
                           value="<?= $opta_config['unit_id'] ?? 1 ?>" min="1" max="247">
                </div>
            </div>
        </div>
    </div>
    
    <!-- HTTP Settings -->
    <div id="http_settings" style="display: <?= $connection_type === 'http' ? 'block' : 'none' ?>;">
        <div class="opta-form-group">
            <label for="opta_url">OPTA URL: *</label>
            <input type="text" name="opta_url" id="opta_url" class="form-control" 
                   placeholder="http://192.168.1.100" value="<?= htmlspecialchars($opta_config['url'] ?? '') ?>">
            <small class="form-text text-muted">Full URL to OPTA Finder HTTP interface</small>
        </div>
        
        <div class="opta-form-group">
            <label for="opta_api_key">OPTA API Key:</label>
            <input type="text" name="opta_api_key" id="opta_api_key" class="form-control" 
                   placeholder="Optional" value="<?= htmlspecialchars($opta_config['api_key'] ?? '') ?>">
            <small class="form-text text-muted">If OPTA requires authentication</small>
        </div>
    </div>
    
    <!-- Common Settings -->
    <hr>
    <h5>Relay Settings</h5>
    
    <div class="row">
        <div class="col-md-6">
            <div class="opta-form-group">
                <label for="opta_relay_number">Relay Number: *</label>
                <input type="number" name="opta_relay_number" id="opta_relay_number" class="form-control" 
                       value="<?= $opta_config['relay_number'] ?? 1 ?>" min="1" max="4" required>
                <small class="form-text text-muted">Which relay on OPTA (1-4)</small>
            </div>
        </div>
        <div class="col-md-6">
            <div class="opta-form-group">
                <label for="opta_open_duration">Door Open Duration:</label>
                <input type="number" name="opta_open_duration" id="opta_open_duration" class="form-control" 
                       value="<?= $opta_config['open_duration'] ?? 3 ?>" min="1" max="30">
                <small class="form-text text-muted">Seconds to keep door unlocked</small>
            </div>
        </div>
    </div>
    
    <hr>
    <h5>Bridge Application</h5>
    
    <div class="opta-form-group">
        <label for="bridge_url">Bridge Application URL: *</label>
        <input type="text" name="bridge_url" id="bridge_url" class="form-control" 
               placeholder="http://localhost:8080" 
               value="<?= htmlspecialchars($opta_config['bridge_url'] ?? 'http://localhost:8080') ?>" required>
        <small class="form-text text-muted">URL where the bridge application is running (usually on local PC at gate)</small>
    </div>
    
    <div class="opta-form-group">
        <label for="bridge_api_key">Bridge API Key: *</label>
        <input type="text" name="bridge_api_key" id="bridge_api_key" class="form-control" 
               placeholder="Enter secure API key" 
               value="<?= htmlspecialchars($opta_config['bridge_api_key'] ?? '') ?>" required>
        <small class="form-text text-muted">API key configured in bridge config.json</small>
    </div>
    
    <!-- Test Section -->
    <div class="opta-test-section">
        <h5><i class="fa fa-bolt"></i> Test Configuration</h5>
        <p>Test if the bridge can communicate with OPTA Finder and open the relay.</p>
        
        <button type="button" id="test_opta_relay" class="btn btn-primary">
            <i class="fa fa-bolt"></i> Test Relay (Open Door)
        </button>
        
        <button type="button" id="check_opta_status" class="btn btn-info ml-2">
            <i class="fa fa-refresh"></i> Check Status
        </button>
        
        <div id="test_result" class="mt-3" style="display: none;">
            <!-- Results will be shown here -->
        </div>
    </div>
    
    <!-- Status Panel -->
    <div class="opta-status-panel">
        <h5><i class="fa fa-info-circle"></i> Status</h5>
        <p>
            <strong>Bridge:</strong> 
            <span id="bridge_status" class="status-badge status-unknown">Unknown</span>
        </p>
        <p>
            <strong>OPTA Connection:</strong> 
            <span id="opta_connection" class="status-badge status-unknown">Unknown</span>
        </p>
        <p>
            <strong>Last Check:</strong> 
            <span id="last_check">Never</span>
        </p>
    </div>
</div>

<script>
// Show/hide OPTA settings based on relay type
document.addEventListener('DOMContentLoaded', function() {
    const relayTypeSelect = document.getElementById('relay_type');
    const optaSettings = document.getElementById('opta_finder_settings');
    
    if (relayTypeSelect) {
        relayTypeSelect.addEventListener('change', function() {
            if (this.value === 'opta_finder') {
                optaSettings.style.display = 'block';
            } else {
                optaSettings.style.display = 'none';
            }
        });
    }
    
    // Show/hide connection type specific settings
    const connectionTypeSelect = document.getElementById('opta_connection_type');
    if (connectionTypeSelect) {
        connectionTypeSelect.addEventListener('change', toggleConnectionSettings);
        toggleConnectionSettings(); // Initial state
    }
});

function toggleConnectionSettings() {
    const type = document.getElementById('opta_connection_type').value;
    const modbusTcp = document.getElementById('modbus_tcp_settings');
    const modbusRtu = document.getElementById('modbus_rtu_settings');
    const http = document.getElementById('http_settings');
    
    modbusTcp.style.display = 'none';
    modbusRtu.style.display = 'none';
    http.style.display = 'none';
    
    if (type === 'modbus_tcp') {
        modbusTcp.style.display = 'block';
    } else if (type === 'modbus_rtu') {
        modbusRtu.style.display = 'block';
    } else if (type === 'http') {
        http.style.display = 'block';
    }
}

// Test relay button
document.getElementById('test_opta_relay')?.addEventListener('click', function() {
    const button = this;
    const resultDiv = document.getElementById('test_result');
    
    button.disabled = true;
    button.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Testing...';
    resultDiv.style.display = 'none';
    
    const bridgeUrl = document.getElementById('bridge_url').value;
    const bridgeApiKey = document.getElementById('bridge_api_key').value;
    const relayNumber = document.getElementById('opta_relay_number').value;
    
    if (!bridgeUrl || !bridgeApiKey) {
        alert('Please enter Bridge URL and API Key first');
        button.disabled = false;
        button.innerHTML = '<i class="fa fa-bolt"></i> Test Relay (Open Door)';
        return;
    }
    
    fetch('/api/test_opta_relay.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            bridge_url: bridgeUrl,
            bridge_api_key: bridgeApiKey,
            relay_number: parseInt(relayNumber)
        })
    })
    .then(response => response.json())
    .then(data => {
        button.disabled = false;
        button.innerHTML = '<i class="fa fa-bolt"></i> Test Relay (Open Door)';
        
        resultDiv.style.display = 'block';
        if (data.success) {
            resultDiv.className = 'alert alert-success mt-3';
            resultDiv.innerHTML = '<i class="fa fa-check-circle"></i> <strong>Success!</strong> Relay opened. Check if door opened.';
        } else {
            resultDiv.className = 'alert alert-danger mt-3';
            resultDiv.innerHTML = '<i class="fa fa-times-circle"></i> <strong>Failed:</strong> ' + (data.error || data.message);
        }
        
        setTimeout(() => {
            resultDiv.style.display = 'none';
        }, 10000);
    })
    .catch(error => {
        button.disabled = false;
        button.innerHTML = '<i class="fa fa-bolt"></i> Test Relay (Open Door)';
        resultDiv.style.display = 'block';
        resultDiv.className = 'alert alert-danger mt-3';
        resultDiv.innerHTML = '<i class="fa fa-times-circle"></i> <strong>Error:</strong> ' + error.message;
    });
});

// Check status button
document.getElementById('check_opta_status')?.addEventListener('click', function() {
    const bridgeUrl = document.getElementById('bridge_url').value;
    const bridgeApiKey = document.getElementById('bridge_api_key').value;
    
    if (!bridgeUrl || !bridgeApiKey) {
        alert('Please enter Bridge URL and API Key first');
        return;
    }
    
    const bridgeStatus = document.getElementById('bridge_status');
    const optaConnection = document.getElementById('opta_connection');
    
    bridgeStatus.textContent = 'Checking...';
    bridgeStatus.className = 'status-badge status-unknown';
    
    fetch('/api/check_opta_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            bridge_url: bridgeUrl,
            bridge_api_key: bridgeApiKey
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.bridge_running) {
            bridgeStatus.textContent = 'Running';
            bridgeStatus.className = 'status-badge status-success';
        } else {
            bridgeStatus.textContent = 'Not Running';
            bridgeStatus.className = 'status-badge status-danger';
        }
        
        if (data.opta_connected) {
            optaConnection.textContent = 'Connected (' + data.device_count + ' device(s))';
            optaConnection.className = 'status-badge status-success';
        } else {
            optaConnection.textContent = 'Disconnected';
            optaConnection.className = 'status-badge status-danger';
        }
        
        document.getElementById('last_check').textContent = new Date().toLocaleString();
    })
    .catch(error => {
        bridgeStatus.textContent = 'Error';
        bridgeStatus.className = 'status-badge status-danger';
        optaConnection.textContent = 'Unknown';
        optaConnection.className = 'status-badge status-unknown';
        alert('Error checking status: ' + error.message);
    });
});
</script>

