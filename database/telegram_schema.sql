-- Telegram Bot Integration Schema
-- SarprasONE - Add Telegram support to users table

-- Add Telegram fields to users table
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS telegram_chat_id VARCHAR(100) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS telegram_username VARCHAR(100) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS telegram_verification_code VARCHAR(20) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS telegram_linked_at DATETIME DEFAULT NULL;

-- Create index for faster lookup
CREATE INDEX IF NOT EXISTS idx_telegram_chat_id ON users(telegram_chat_id);
CREATE INDEX IF NOT EXISTS idx_telegram_verification ON users(telegram_verification_code);

-- Create table for Telegram notification queue (optional, for batch sending)
CREATE TABLE IF NOT EXISTS telegram_notification_queue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    chat_id VARCHAR(100) NOT NULL,
    message_type VARCHAR(50) NOT NULL,
    message_content TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    sent_at DATETIME DEFAULT NULL,
    error_message TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create table for Telegram bot settings
CREATE TABLE IF NOT EXISTS telegram_bot_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description VARCHAR(255),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default settings
INSERT INTO telegram_bot_settings (setting_key, setting_value, description) VALUES
('notifications_enabled', '1', 'Enable/disable all Telegram notifications'),
('notify_borrowing', '1', 'Send notifications for borrowing events'),
('notify_returns', '1', 'Send notifications for return reminders'),
('notify_complaints', '1', 'Send notifications for complaint updates'),
('notify_maintenance', '1', 'Send notifications for maintenance schedules'),
('webhook_url', '', 'Current webhook URL')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

-- Create function to generate verification code
DELIMITER $$
CREATE FUNCTION IF NOT EXISTS generate_telegram_code() 
RETURNS VARCHAR(20)
DETERMINISTIC
BEGIN
    RETURN CONCAT(
        CHAR(65 + FLOOR(RAND() * 26)),
        CHAR(65 + FLOOR(RAND() * 26)),
        CHAR(65 + FLOOR(RAND() * 26)),
        FLOOR(100 + RAND() * 900)
    );
END$$
DELIMITER ;

-- Trigger to generate verification code when user requests link
DELIMITER $$
CREATE TRIGGER IF NOT EXISTS before_user_telegram_link
BEFORE UPDATE ON users
FOR EACH ROW
BEGIN
    -- If telegram_verification_code is being set to 'GENERATE'
    IF NEW.telegram_verification_code = 'GENERATE' THEN
        SET NEW.telegram_verification_code = generate_telegram_code();
    END IF;
    
    -- If telegram_chat_id is being set (account linked)
    IF NEW.telegram_chat_id IS NOT NULL AND OLD.telegram_chat_id IS NULL THEN
        SET NEW.telegram_linked_at = NOW();
        SET NEW.telegram_verification_code = NULL;
    END IF;
END$$
DELIMITER ;
