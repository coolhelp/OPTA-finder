# MovesBook Platform - OPTA Finder Integration
## Installation Instructions

---

## 📋 Overview

This guide shows how to integrate OPTA Finder relay support into your existing MovesBook platform.

**Integration Point:** Card Reader Advanced Settings  
**URL:** https://movesbook.net/clubSettings/club_cardreader_sporthalls_settings/[ID]

---

## 🚀 Quick Installation

### Step 1: Upload PHP Files

Upload these files to your MovesBook server:

```
movesbook/
├── api/
│   ├── test_opta_relay.php          ← NEW FILE
│   └── check_opta_status.php        ← NEW FILE
│
└── includes/
    ├── AccessControlBridge.php      ← NEW FILE
    └── opta_settings_form.php       ← NEW FILE
```

**Files to upload:**
- `movesbook_files/api/test_opta_relay.php` → `/api/test_opta_relay.php`
- `movesbook_files/api/check_opta_status.php` → `/api/check_opta_status.php`
- `php_integration/AccessControlBridge.php` → `/includes/AccessControlBridge.php`
- `movesbook_files/includes/opta_settings_form.php` → `/includes/opta_settings_form.php`

---

### Step 2: Update Database

Run the migration SQL:

```bash
mysql -u username -p movesbook < movesbook_files/database_migration.sql
```

Or manually execute the SQL in phpMyAdmin/MySQL console.

This adds:
- `relay_type` column to `card_readers` table
- `opta_config` column (JSON) for OPTA settings
- `relay_test_logs` table for logging tests

---

### Step 3: Modify Card Reader Settings Page

**File to modify:** `ClubSettings/club_cardreader_sporthalls_settings.php`

#### 3.1 Add OPTA Option to Dropdown

Find the relay type dropdown (around line with "Type of relay card"):

```php
<!-- FIND THIS SECTION -->
<select name="relay_type" id="relay_type" class="form-control">
    <option value="standard">Standard Relay</option>
    <option value="magnetic">Magnetic Card</option>
    <option value="rfid">RFID Reader</option>
    
    <!-- ADD THIS LINE: -->
    <option value="opta_finder" <?= ($reader['relay_type'] ?? '') == 'opta_finder' ? 'selected' : '' ?>>
        OPTA Finder Relay
    </option>
</select>
```

#### 3.2 Include OPTA Settings Form

Add this line after the relay type dropdown section (before closing the form):

```php
<?php
// Include OPTA Finder settings form
include __DIR__ . '/../includes/opta_settings_form.php';
?>
```

#### 3.3 Update Save Handler

Find the form save/submit handler and add OPTA configuration save logic:

```php
// FIND THE SAVE SECTION (when form is submitted)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reader_id = $_POST['reader_id'] ?? 0;
    $relay_type = $_POST['relay_type'] ?? 'standard';
    
    // ADD THIS CODE:
    $opta_config = null;
    
    if ($relay_type === 'opta_finder') {
        $connection_type = $_POST['opta_connection_type'] ?? 'modbus_tcp';
        
        $opta_config = [
            'connection_type' => $connection_type,
            'relay_number' => intval($_POST['opta_relay_number'] ?? 1),
            'open_duration' => intval($_POST['opta_open_duration'] ?? 3),
            'bridge_url' => trim($_POST['bridge_url'] ?? ''),
            'bridge_api_key' => trim($_POST['bridge_api_key'] ?? '')
        ];
        
        if ($connection_type === 'modbus_tcp') {
            $opta_config['host'] = trim($_POST['opta_host'] ?? '');
            $opta_config['port'] = intval($_POST['opta_port'] ?? 502);
            $opta_config['unit_id'] = intval($_POST['opta_unit_id'] ?? 1);
            
        } elseif ($connection_type === 'modbus_rtu') {
            $opta_config['serial_port'] = trim($_POST['opta_serial_port'] ?? '');
            $opta_config['baudrate'] = intval($_POST['opta_baudrate'] ?? 9600);
            $opta_config['unit_id'] = intval($_POST['opta_unit_id_rtu'] ?? 1);
            
        } elseif ($connection_type === 'http') {
            $opta_config['url'] = trim($_POST['opta_url'] ?? '');
            $opta_config['api_key'] = trim($_POST['opta_api_key'] ?? '');
        }
    }
    
    // Update the database UPDATE query to include these fields:
    $stmt = $db->prepare("
        UPDATE card_readers 
        SET relay_type = ?,
            opta_config = ?,
            updated_at = NOW()
        WHERE id = ?
    ");
    
    $stmt->execute([
        $relay_type,
        $opta_config ? json_encode($opta_config) : null,
        $reader_id
    ]);
    
    // ... rest of your save logic ...
}
```

---

### Step 4: Update Access Control Logic

**File:** Your existing access control handler (e.g., `api/access_control.php`)

Add OPTA Finder support to the door opening logic:

```php
<?php
// In your access control function where you open doors

// After successful access checks...
if ($access_granted) {
    // Get reader configuration
    $stmt = $db->prepare("SELECT * FROM card_readers WHERE id = ?");
    $stmt->execute([$reader_id]);
    $reader = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Check if reader uses OPTA Finder
    if ($reader && $reader['relay_type'] === 'opta_finder') {
        require_once __DIR__ . '/../includes/AccessControlBridge.php';
        
        $opta_config = json_decode($reader['opta_config'] ?? '{}', true);
        
        if (!empty($opta_config['bridge_url']) && !empty($opta_config['bridge_api_key'])) {
            // Initialize bridge
            $bridge = new AccessControlBridge(
                $opta_config['bridge_url'],
                $opta_config['bridge_api_key']
            );
            
            // Open relay
            $result = $bridge->openRelay(
                $opta_config['relay_number'] ?? 1,
                $opta_config['open_duration'] ?? 3
            );
            
            if ($result['success']) {
                // Log success
                logAccess($member_id, $reader_id, true, 'OPTA door opened');
                return [
                    'success' => true,
                    'message' => 'Access granted - door opened',
                    'relay_type' => 'OPTA Finder'
                ];
            } else {
                // Log failure
                logAccess($member_id, $reader_id, false, 'OPTA relay failed: ' . $result['error']);
                return [
                    'success' => false,
                    'message' => 'Access granted but door failed to open',
                    'error' => $result['error']
                ];
            }
        }
    }
    
    // Handle other relay types (existing logic)
    // ...
}
?>
```

---

## ✅ Verification

### 1. Check Database

```sql
-- Verify columns added
DESCRIBE card_readers;

-- Should show relay_type and opta_config columns
```

### 2. Test Admin Interface

1. Login to MovesBook: https://movesbook.net
   - Username: `magiw`
   - Password: `7221`

2. Go to: **Club Settings** → **Card Readers**

3. Select a reader and click **Advanced Settings**

4. In "Type of relay card" dropdown, you should see: **OPTA Finder Relay**

5. Select "OPTA Finder Relay" - OPTA settings panel should appear

### 3. Configure OPTA

Fill in the settings:
- **Connection Type:** Modbus TCP
- **OPTA IP Address:** 192.168.1.100 (your OPTA IP)
- **Modbus Port:** 502
- **Unit ID:** 1
- **Relay Number:** 1
- **Door Open Duration:** 3
- **Bridge URL:** http://localhost:8080
- **Bridge API Key:** (from bridge config.json)

### 4. Test Relay

Click **"Test Relay (Open Door)"** button

Expected result:
- ✅ Success message
- ✅ Door physically opens (if connected)

### 5. Check Status

Click **"Check Status"** button

Expected results:
- Bridge: **Running** (green)
- OPTA Connection: **Connected** (green)

---

## 🐛 Troubleshooting

### OPTA Option Not Showing

**Problem:** Dropdown doesn't show "OPTA Finder Relay"

**Solution:**
```php
// Make sure this code is in the dropdown:
<option value="opta_finder">OPTA Finder Relay</option>
```

---

### Settings Panel Not Appearing

**Problem:** OPTA settings don't show when selecting "OPTA Finder Relay"

**Solution:**
1. Check if `opta_settings_form.php` is included
2. Check browser console for JavaScript errors
3. Verify the file path in the include statement

---

### Test Button Not Working

**Problem:** Test button shows error

**Possible causes:**
1. **Bridge not running**
   - Start bridge application on gate PC
   - Check: http://localhost:8080/status

2. **Wrong API key**
   - Must match `api_key` in bridge `config.json`

3. **Wrong bridge URL**
   - Use `http://localhost:8080` (not https)
   - Make sure port 8080 is accessible

4. **PHP file not found**
   - Verify `/api/test_opta_relay.php` is uploaded
   - Check file permissions (755 for directories, 644 for files)

---

### Database Error

**Problem:** SQL error when saving

**Solution:**
```bash
# Re-run migration
mysql -u root -p movesbook < database_migration.sql

# Check if columns exist
mysql -u root -p movesbook -e "DESCRIBE card_readers;"
```

---

### Door Not Opening

**Problem:** Test succeeds but door doesn't open

**Checklist:**
1. ✅ Bridge application running
2. ✅ OPTA connected to network
3. ✅ Correct OPTA IP address
4. ✅ Correct relay number (1-4)
5. ✅ Door lock connected to correct relay output
6. ✅ Door lock has power

**Test manually:**
```bash
# From gate PC, test bridge directly:
curl -X POST http://localhost:8080/relay/open \
  -H "Authorization: Bearer YOUR-API-KEY" \
  -H "Content-Type: application/json" \
  -d '{"relay_id": 1}'
```

---

## 📁 File Checklist

After installation, verify these files exist:

```bash
# On MovesBook server
/api/test_opta_relay.php                    ✓
/api/check_opta_status.php                  ✓
/includes/AccessControlBridge.php           ✓
/includes/opta_settings_form.php            ✓

# Modified files
/ClubSettings/club_cardreader_sporthalls_settings.php    ✓ (modified)
/api/access_control.php                                  ✓ (modified)

# Database
card_readers table - relay_type column      ✓
card_readers table - opta_config column     ✓
relay_test_logs table                       ✓
```

---

## 🎯 Next Steps

After successful installation:

1. **Install Bridge Application** on gate PC
   - See: `bridge_app/install.bat` or `install.sh`
   - Configure: `bridge_app/config.json`
   - Start: `bridge_app/start_bridge.bat`

2. **Configure OPTA Devices**
   - Set static IP addresses
   - Enable Modbus TCP
   - Test connection

3. **Configure Each Reader**
   - Go to Card Reader Advanced Settings
   - Select "OPTA Finder Relay"
   - Enter OPTA configuration
   - Test relay

4. **Deploy to Production**
   - Run bridge as service
   - Monitor logs
   - Test access control flow

---

## 📞 Support

**Documentation:**
- Complete guide: `GUIDE.md`
- Quick start: `QUICKSTART.md`
- Architecture: `ARCHITECTURE.md`
- Integration: `MOVESBOOK_INTEGRATION.md`

**Testing:**
```bash
# Test PHP integration
php php_integration/test_integration.php

# Check bridge status
curl http://localhost:8080/status
```

---

## ✨ Summary

You've successfully integrated OPTA Finder relay support into MovesBook! 

Now administrators can:
- ✅ Select "OPTA Finder Relay" in card reader settings
- ✅ Configure OPTA connection through web interface
- ✅ Test relays directly from admin panel
- ✅ Monitor bridge and OPTA status
- ✅ Use OPTA relays for access control

**Result:** Professional, integrated access control system! 🎉

---

*For technical details, see [MOVESBOOK_INTEGRATION.md](../MOVESBOOK_INTEGRATION.md)*

