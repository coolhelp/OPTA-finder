-- Database Migration for OPTA Finder Integration
-- MovesBook Platform
-- Add OPTA configuration to existing card_readers table

-- Step 1: Add relay_type column if it doesn't exist
ALTER TABLE card_readers 
ADD COLUMN IF NOT EXISTS relay_type VARCHAR(50) DEFAULT 'standard' 
COMMENT 'Type of relay: standard, magnetic, rfid, opta_finder';

-- Step 2: Add OPTA configuration JSON column
ALTER TABLE card_readers 
ADD COLUMN IF NOT EXISTS opta_config JSON 
COMMENT 'OPTA Finder configuration in JSON format';

-- Alternative: Add individual columns (if you prefer not to use JSON)
-- Uncomment these if you prefer separate columns instead of JSON

/*
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_connection_type VARCHAR(20);
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_host VARCHAR(100);
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_port INT DEFAULT 502;
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_unit_id INT DEFAULT 1;
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_relay_number INT DEFAULT 1;
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_open_duration INT DEFAULT 3;
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_bridge_url VARCHAR(255);
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_bridge_api_key VARCHAR(255);
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_serial_port VARCHAR(50);
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_baudrate INT DEFAULT 9600;
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_url VARCHAR(255);
ALTER TABLE card_readers ADD COLUMN IF NOT EXISTS opta_api_key VARCHAR(255);
*/

-- Step 3: Create index on relay_type for faster queries
CREATE INDEX IF NOT EXISTS idx_relay_type ON card_readers(relay_type);

-- Step 4: Create relay test logs table (optional but recommended)
CREATE TABLE IF NOT EXISTS relay_test_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    reader_id INT UNSIGNED,
    relay_number INT NOT NULL,
    success TINYINT(1) NOT NULL,
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_user_created (user_id, created_at),
    INDEX idx_reader (reader_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
COMMENT='Logs of relay tests from admin interface';

-- Step 5: Update existing readers (optional - only if you want to set defaults)
-- UPDATE card_readers SET relay_type = 'standard' WHERE relay_type IS NULL;

-- Step 6: Example data for testing
-- Insert a test OPTA configuration (update reader_id to match your test reader)
/*
UPDATE card_readers 
SET relay_type = 'opta_finder',
    opta_config = JSON_OBJECT(
        'connection_type', 'modbus_tcp',
        'host', '192.168.1.100',
        'port', 502,
        'unit_id', 1,
        'relay_number', 1,
        'open_duration', 3,
        'bridge_url', 'http://localhost:8080',
        'bridge_api_key', 'your-api-key-here'
    )
WHERE id = 16;  -- Change 16 to your test reader ID
*/

-- Verification queries
-- Check if columns were added successfully
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    COLUMN_DEFAULT, 
    IS_NULLABLE, 
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_NAME = 'card_readers' 
AND COLUMN_NAME IN ('relay_type', 'opta_config')
ORDER BY ORDINAL_POSITION;

-- Check existing readers
SELECT 
    id,
    name,
    relay_type,
    opta_config
FROM card_readers
LIMIT 10;

-- Summary
SELECT 
    relay_type,
    COUNT(*) as reader_count
FROM card_readers
GROUP BY relay_type;

