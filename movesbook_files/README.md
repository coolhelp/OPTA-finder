# MovesBook Integration Files
## Ready-to-Upload Files for OPTA Finder Integration

---

## 📦 What's in This Folder

These files integrate OPTA Finder relay support directly into your existing MovesBook platform at:
- **URL:** https://movesbook.net/clubSettings/club_cardreader_sporthalls_settings/[ID]
- **Login:** Username: `magiw` / Password: `7221`

---

## 📁 File Structure

```
movesbook_files/
├── api/
│   ├── test_opta_relay.php          # Tests relay from admin interface
│   └── check_opta_status.php        # Checks bridge & OPTA status
│
├── includes/
│   └── opta_settings_form.php       # OPTA configuration form UI
│
├── database_migration.sql            # SQL to add OPTA columns
├── INSTALLATION_INSTRUCTIONS.md      # Step-by-step installation guide
└── README.md                         # This file
```

---

## 🚀 Quick Upload Guide

### 1. Upload PHP Files

Upload to your MovesBook server:

| Local File | Upload To |
|------------|-----------|
| `api/test_opta_relay.php` | `/api/test_opta_relay.php` |
| `api/check_opta_status.php` | `/api/check_opta_status.php` |
| `includes/opta_settings_form.php` | `/includes/opta_settings_form.php` |

**Also upload from `php_integration/`:**

| Local File | Upload To |
|------------|-----------|
| `../php_integration/AccessControlBridge.php` | `/includes/AccessControlBridge.php` |

### 2. Run Database Migration

```bash
mysql -u username -p movesbook < database_migration.sql
```

### 3. Modify Existing Files

Edit: `/ClubSettings/club_cardreader_sporthalls_settings.php`

**Add to relay type dropdown:**
```php
<option value="opta_finder">OPTA Finder Relay</option>
```

**Include OPTA settings form:**
```php
<?php include __DIR__ . '/../includes/opta_settings_form.php'; ?>
```

---

## 📄 File Descriptions

### api/test_opta_relay.php

**Purpose:** Tests relay from admin interface  
**Called by:** AJAX from "Test Relay" button  
**Requires:** AccessControlBridge.php

**What it does:**
1. Receives relay configuration from admin form
2. Connects to bridge application
3. Sends command to open relay
4. Returns success/failure

**API:**
```javascript
POST /api/test_opta_relay.php
{
  "bridge_url": "http://localhost:8080",
  "bridge_api_key": "your-key",
  "relay_number": 1
}
```

---

### api/check_opta_status.php

**Purpose:** Checks bridge and OPTA connection status  
**Called by:** AJAX from "Check Status" button  
**Requires:** AccessControlBridge.php

**What it does:**
1. Connects to bridge application
2. Gets bridge status
3. Gets connected devices
4. Returns status information

**API:**
```javascript
POST /api/check_opta_status.php
{
  "bridge_url": "http://localhost:8080",
  "bridge_api_key": "your-key"
}
```

---

### includes/opta_settings_form.php

**Purpose:** Complete UI for OPTA configuration  
**Included in:** Card reader advanced settings page  
**Requires:** jQuery, Bootstrap (already in MovesBook)

**What it includes:**
- Connection type selector (Modbus TCP/RTU/HTTP)
- OPTA device settings (IP, port, etc.)
- Relay configuration (number, duration)
- Bridge settings (URL, API key)
- Test buttons (test relay, check status)
- Status indicators (bridge, OPTA connection)

**Features:**
- ✅ Show/hide fields based on connection type
- ✅ AJAX test functionality
- ✅ Real-time status checking
- ✅ Input validation
- ✅ Styled with Bootstrap

---

### database_migration.sql

**Purpose:** Adds OPTA support to database  
**Run:** Once during installation  
**Affects:** `card_readers` table

**What it adds:**
1. `relay_type` column (VARCHAR) - Stores relay type
2. `opta_config` column (JSON) - Stores OPTA configuration
3. `relay_test_logs` table - Logs test attempts
4. Indexes for performance

**Safe to run:** Uses `IF NOT EXISTS` - won't break existing data

---

## 🎯 Installation Steps

### Complete Installation (5-10 minutes)

**1. Upload Files (2 min)**
```bash
# Via FTP/SFTP
# Upload all files from this folder to MovesBook server
```

**2. Update Database (1 min)**
```bash
mysql -u root -p movesbook < database_migration.sql
```

**3. Modify Settings Page (3 min)**
```php
// In club_cardreader_sporthalls_settings.php

// Add to dropdown
<option value="opta_finder">OPTA Finder Relay</option>

// Include form
<?php include __DIR__ . '/../includes/opta_settings_form.php'; ?>

// Update save handler (see INSTALLATION_INSTRUCTIONS.md)
```

**4. Test (2 min)**
- Login to MovesBook
- Go to Card Reader → Advanced Settings
- Select "OPTA Finder Relay"
- Configuration panel should appear ✓

---

## ✅ Verification Checklist

After installation:

- [ ] Files uploaded to correct locations
- [ ] Database migration executed successfully
- [ ] "OPTA Finder Relay" shows in dropdown
- [ ] OPTA settings panel appears when selected
- [ ] Test relay button works
- [ ] Check status button works
- [ ] Configuration saves correctly
- [ ] Access control uses OPTA for opening doors

---

## 🔧 Configuration Example

**After installation, configure like this:**

1. **Select Reader:** Go to card reader #16 advanced settings
2. **Relay Type:** Select "OPTA Finder Relay"
3. **Connection Type:** Modbus TCP
4. **OPTA IP:** 192.168.1.100
5. **Port:** 502
6. **Unit ID:** 1
7. **Relay Number:** 1
8. **Duration:** 3 seconds
9. **Bridge URL:** http://localhost:8080
10. **Bridge Key:** (from bridge config.json)
11. **Click:** "Test Relay" → Should open door!

---

## 📊 What Admins Will See

### Before Integration
```
Type of relay card: [Standard Relay ▼]
```

### After Integration
```
Type of relay card: [OPTA Finder Relay ▼]

┌──────────────────────────────────────┐
│ OPTA Finder Configuration            │
├──────────────────────────────────────┤
│ Connection Type: [Modbus TCP ▼]     │
│ OPTA IP: [192.168.1.100]            │
│ Port: [502]                          │
│ Unit ID: [1]                         │
│ Relay Number: [1]                    │
│ Duration: [3] seconds                │
│ Bridge URL: [http://localhost:8080] │
│ Bridge Key: [***************]        │
│                                      │
│ [Test Relay] [Check Status]         │
│                                      │
│ Status:                              │
│ Bridge: ● Running                    │
│ OPTA: ● Connected                    │
└──────────────────────────────────────┘
```

---

## 🐛 Common Issues

### File Not Found

**Error:** `test_opta_relay.php not found`

**Fix:**
```bash
# Check file exists
ls -la /var/www/movesbook/api/test_opta_relay.php

# Check permissions
chmod 644 /var/www/movesbook/api/test_opta_relay.php
```

---

### Database Error

**Error:** `Unknown column 'relay_type'`

**Fix:**
```bash
# Re-run migration
mysql -u root -p movesbook < database_migration.sql

# Verify
mysql -u root -p movesbook -e "DESCRIBE card_readers;"
```

---

### Settings Don't Show

**Error:** OPTA panel doesn't appear

**Fix:**
```php
// Make sure this is included in settings page:
<?php include __DIR__ . '/../includes/opta_settings_form.php'; ?>

// Check file path is correct
echo __DIR__ . '/../includes/opta_settings_form.php';
```

---

### Test Fails

**Error:** Test button returns error

**Fix:**
1. Check bridge is running: http://localhost:8080/status
2. Verify API key matches bridge config
3. Check bridge URL (use http, not https)
4. Ensure port 8080 is accessible

---

## 💡 Tips

### Tip 1: Test Locally First
Before going live, test on staging server:
```bash
# Point to test bridge
Bridge URL: http://test-pc:8080
```

### Tip 2: Use Separate API Keys
Different keys for different locations:
```json
// Building A bridge
"api_key": "building-a-key-2025"

// Building B bridge
"api_key": "building-b-key-2025"
```

### Tip 3: Monitor Test Logs
```sql
-- View recent tests
SELECT * FROM relay_test_logs 
ORDER BY created_at DESC 
LIMIT 20;

-- Failed tests
SELECT * FROM relay_test_logs 
WHERE success = 0 
ORDER BY created_at DESC;
```

---

## 📚 Additional Documentation

**For complete setup:**
- `../GUIDE.md` - Complete bridge setup guide
- `../QUICKSTART.md` - 15-minute quick start
- `../MOVESBOOK_INTEGRATION.md` - Detailed integration guide
- `INSTALLATION_INSTRUCTIONS.md` - Step-by-step instructions

**For development:**
- `../php_integration/` - PHP classes and examples
- `../bridge_app/` - Bridge application source
- `../ARCHITECTURE.md` - System architecture

---

## 🎉 Summary

This folder contains everything needed to add OPTA Finder relay support to MovesBook platform:

- ✅ **2 API endpoints** (test, status check)
- ✅ **1 UI form component** (complete configuration interface)
- ✅ **1 database migration** (adds required columns)
- ✅ **Complete documentation** (installation guide)

**Result:** Professional OPTA integration directly in MovesBook admin interface!

Upload → Configure → Test → Done! 🚀

---

*For detailed installation steps, see [INSTALLATION_INSTRUCTIONS.md](INSTALLATION_INSTRUCTIONS.md)*

