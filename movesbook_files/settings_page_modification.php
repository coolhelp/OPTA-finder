<?php
/**
 * Modifications for clubSettings/club_cardreader_sporthalls_settings/16
 * 
 * SIMPLE INTEGRATION - Uses existing fields!
 */

// ============================================================================
// STEP 1: Add "OPTA Finder" to "Type of relay card" dropdown
// ============================================================================

// FIND this code (the Type of relay card dropdown):
?>
<select name="relay_type" id="relay_type">
    <option value="PHS">PHS</option>
    <!-- ADD THIS LINE: -->
    <option value="OPTA_FINDER" <?= ($reader['relay_type'] == 'OPTA_FINDER') ? 'selected' : '' ?>>
        OPTA Finder
    </option>
</select>

<?php
// ============================================================================
// STEP 2: Add Bridge API Key field (only new field needed)
// ============================================================================

// ADD this after the IP fields section:
?>

<!-- Show Bridge API Key field when OPTA Finder is selected -->
<div id="opta_bridge_key_field" style="display: none;">
    <label>Bridge API Key:</label>
    <input type="text" 
           name="bridge_api_key" 
           id="bridge_api_key"
           value="<?= htmlspecialchars($reader['bridge_api_key'] ?? '') ?>"
           placeholder="Enter bridge API key"
           class="form-control">
    <small class="form-text text-muted">
        API key from bridge config.json (e.g., movesbook-secure-key-2025)
    </small>
</div>

<script>
// Show/hide Bridge API Key field based on relay type selection
document.getElementById('relay_type').addEventListener('change', function() {
    const bridgeKeyField = document.getElementById('opta_bridge_key_field');
    
    if (this.value === 'OPTA_FINDER') {
        bridgeKeyField.style.display = 'block';
    } else {
        bridgeKeyField.style.display = 'none';
    }
});

// Initialize on page load
if (document.getElementById('relay_type').value === 'OPTA_FINDER') {
    document.getElementById('opta_bridge_key_field').style.display = 'block';
}
</script>

<?php
// ============================================================================
// STEP 3: Update Save Handler
// ============================================================================

// In the form save handler, ADD this:

if ($_POST['relay_type'] === 'OPTA_FINDER') {
    // Map existing fields to OPTA configuration
    $opta_config = [
        'connection_type' => 'modbus_tcp',  // Default to Modbus TCP
        'host' => $_POST['ip_public'],      // OPTA IP from existing field
        'port' => 502,                       // Standard Modbus port
        'unit_id' => 1,                      // Standard unit ID
        'relay_number' => intval($_POST['relay']),  // From existing relay dropdown!
        'open_duration' => intval($_POST['closing_time_relay']) / 1000,  // Convert ms to seconds
        'bridge_url' => 'http://' . ($_POST['ip_local'] ?: 'localhost') . ':8080',  // Bridge URL
        'bridge_api_key' => $_POST['bridge_api_key']
    ];
    
    $stmt = $db->prepare("
        UPDATE card_readers 
        SET relay_type = 'opta_finder',
            opta_config = ?,
            ip_public = ?,
            ip_local = ?,
            closing_time_relay = ?,
            relay = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        json_encode($opta_config),
        $_POST['ip_public'],
        $_POST['ip_local'],
        $_POST['closing_time_relay'],
        $_POST['relay'],
        $reader_id
    ]);
}

// ============================================================================
// THAT'S IT! The existing fields do all the work!
// ============================================================================
?>

