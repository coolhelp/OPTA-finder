<?php
/**
 * INTEGRATION SNIPPET
 * Add this code to the Access Control panel that appears when clicking the washer button
 * 
 * Location: The popup/panel that appears at:
 * https://movesbook.net/clubs/clubindex → Access Control tab → ⚙️ (washer button)
 */

// ============================================================================
// STEP 1: Include this at the top of the Access Control options panel file
// ============================================================================
require_once __DIR__ . '/../../includes/AccessControlBridge.php';

// ============================================================================
// STEP 2: Add this code in the options panel where you want the TEST button
// ============================================================================

// Get current reader configuration
$current_reader_id = $_GET['reader_id'] ?? $_SESSION['active_reader_id'] ?? 0;

if ($current_reader_id) {
    $stmt = $db->prepare("SELECT * FROM card_readers WHERE id = ?");
    $stmt->execute([$current_reader_id]);
    $reader = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if this is an OPTA Finder relay
    if ($reader && $reader['relay_type'] === 'opta_finder') {
        $opta_config = json_decode($reader['opta_config'] ?? '{}', true);
        ?>
        
        <!-- OPTA Finder TEST Button -->
        <div style="margin: 15px 0; padding: 15px; background: #e7f3ff; border-left: 4px solid #007bff; border-radius: 5px;">
            <h5 style="margin: 0 0 10px 0; color: #007bff;">
                <i class="fa fa-bolt"></i> Test OPTA Relay
            </h5>
            
            <p style="margin: 0 0 10px 0; font-size: 13px;">
                Reader: <strong><?= htmlspecialchars($reader['name']) ?></strong><br>
                Relay: <strong>#<?= $opta_config['relay_number'] ?? 1 ?></strong> 
                | Duration: <strong><?= $opta_config['open_duration'] ?? 3 ?>s</strong>
            </p>
            
            <button type="button" 
                    id="test_opta_relay_btn" 
                    class="btn btn-primary btn-block"
                    style="font-weight: bold;">
                <i class="fa fa-bolt"></i> OPEN DOOR NOW
            </button>
            
            <div id="opta_test_result" style="display: none; margin-top: 10px;"></div>
        </div>
        
        <script>
        document.getElementById('test_opta_relay_btn').addEventListener('click', function() {
            const btn = this;
            const result = document.getElementById('opta_test_result');
            
            btn.disabled = true;
            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Opening...';
            result.style.display = 'none';
            
            fetch('/api/test_opta_relay.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    bridge_url: '<?= $opta_config['bridge_url'] ?>',
                    bridge_api_key: '<?= $opta_config['bridge_api_key'] ?>',
                    relay_number: <?= $opta_config['relay_number'] ?? 1 ?>
                })
            })
            .then(r => r.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-bolt"></i> OPEN DOOR NOW';
                result.style.display = 'block';
                
                if (data.success) {
                    result.className = 'alert alert-success';
                    result.innerHTML = '<i class="fa fa-check"></i> <strong>SUCCESS!</strong> Door opened.';
                } else {
                    result.className = 'alert alert-danger';
                    result.innerHTML = '<i class="fa fa-times"></i> <strong>FAILED:</strong> ' + (data.error || 'Unknown error');
                }
                
                setTimeout(() => result.style.display = 'none', 5000);
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-bolt"></i> OPEN DOOR NOW';
                alert('Error: ' + err.message);
            });
        });
        </script>
        
        <?php
    }
}

// ============================================================================
// THAT'S IT! This adds the TEST button to the Access Control panel
// ============================================================================
?>

