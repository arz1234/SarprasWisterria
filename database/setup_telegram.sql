-- Quick Setup: Run this in phpMyAdmin or MySQL command line
-- This will add all necessary fields and tables for Telegram integration

USE sarpras_db;

-- Step 1: Add Telegram fields to users table
ALTER TABLE users 
ADD COLUMN telegram_chat_id VARCHAR(100) DEFAULT NULL,
ADD COLUMN telegram_username VARCHAR(100) DEFAULT NULL,
ADD COLUMN telegram_verification_code VARCHAR(20) DEFAULT NULL,
ADD COLUMN telegram_linked_at DATETIME DEFAULT NULL;

-- Step 2: Add indexes for performance
CREATE INDEX idx_telegram_chat_id ON users(telegram_chat_id);
CREATE INDEX idx_telegram_verification ON users(telegram_verification_code);

-- Step 3: Create notification queue table (optional, for reliability)
CREATE TABLE IF NOT EXISTS telegram_notification_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    chat_id VARCHAR(100) NOT NULL,
    message_type VARCHAR(50) NOT NULL COMMENT 'borrowing_approved, borrowing_rejected, return_reminder, complaint_update, maintenance_due',
    message_content TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'pending' COMMENT 'pending, sent, failed',
    sent_at DATETIME DEFAULT NULL,
    error_message TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Queue for Telegram notifications';

-- Step 4: Create bot settings table
CREATE TABLE IF NOT EXISTS telegram_bot_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description VARCHAR(255),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Telegram bot configuration';

-- Step 5: Insert default settings
INSERT INTO telegram_bot_settings (setting_key, setting_value, description) VALUES
('notifications_enabled', '1', 'Enable/disable all Telegram notifications'),
('notify_borrowing', '1', 'Send notifications for borrowing events'),
('notify_returns', '1', 'Send notifications for return reminders'),
('notify_complaints', '1', 'Send notifications for complaint updates'),
('notify_maintenance', '1', 'Send notifications for maintenance schedules'),
('webhook_url', '', 'Current webhook URL'),
('bot_username', '@SarprasONE_Bot', 'Telegram bot username'),
('welcome_message', 'Selamat datang di SarprasONE Bot!', 'Welcome message for new users')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Step 6: Create function to generate verification code
DELIMITER $$
DROP FUNCTION IF EXISTS generate_telegram_code$$
CREATE FUNCTION generate_telegram_code() 
RETURNS VARCHAR(20)
DETERMINISTIC
BEGIN
    DECLARE code VARCHAR(20);
    SET code = CONCAT(
        CHAR(65 + FLOOR(RAND() * 26)),
        CHAR(65 + FLOOR(RAND() * 26)),
        CHAR(65 + FLOOR(RAND() * 26)),
        LPAD(FLOOR(100 + RAND() * 900), 3, '0')
    );
    RETURN code;
END$$
DELIMITER ;

-- Step 7: Create trigger for auto-generate verification code
DELIMITER $$
DROP TRIGGER IF EXISTS before_user_telegram_link$$
CREATE TRIGGER before_user_telegram_link
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
    -- If telegram_verification_code is being set to 'GENERATE', generate a code
    IF NEW.telegram_verification_code = 'GENERATE' THEN
        SET NEW.telegram_verification_code = generate_telegram_code();
    END IF;
    
    -- If telegram_chat_id is being set (account linked), record the time
    IF NEW.telegram_chat_id IS NOT NULL AND (OLD.telegram_chat_id IS NULL OR OLD.telegram_chat_id = '') THEN
        SET NEW.telegram_linked_at = NOW();
        -- Clear verification code after successful link
        SET NEW.telegram_verification_code = NULL;
    END IF;
    
    -- If telegram_chat_id is being cleared (unlink), clear the timestamp
    IF NEW.telegram_chat_id IS NULL AND OLD.telegram_chat_id IS NOT NULL THEN
        SET NEW.telegram_linked_at = NULL;
    END IF;
END$$
DELIMITER ;

-- Verification Query: Check if everything is set up correctly
SELECT 'Telegram Integration Setup Complete!' as Status;

-- Show users table structure
DESCRIBE users;

-- Show bot settings
SELECT * FROM telegram_bot_settings;

-- Generate a sample verification code for testing
SELECT generate_telegram_code() as sample_verification_code;
