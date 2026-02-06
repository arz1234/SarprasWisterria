<?php
/**
 * Telegram Bot Configuration
 * SarprasONE - School Infrastructure Management System
 */

// Telegram Bot Configuration
define('TELEGRAM_BOT_TOKEN', '8319765518:AAELJ5QvsZdCg1bi5iWKhkg5j2I175w4p-s');
define('TELEGRAM_API_URL', 'https://api.telegram.org/bot' . TELEGRAM_BOT_TOKEN . '/');

// Bot Settings
define('TELEGRAM_BOT_NAME', 'SarprasONE Bot');
define('TELEGRAM_BOT_USERNAME', '@SarprasONE_Bot');

// Webhook URL (update this with your domain when deploying)
define('TELEGRAM_WEBHOOK_URL', 'https://yourdomain.com/SarprasONE/Aplikasi/public/api/telegram/webhook.php');

// Enable/Disable Telegram Notifications
define('TELEGRAM_NOTIFICATIONS_ENABLED', true);

// Default notification settings
define('TELEGRAM_NOTIFY_BORROWING', true);
define('TELEGRAM_NOTIFY_RETURNS', true);
define('TELEGRAM_NOTIFY_COMPLAINTS', true);
define('TELEGRAM_NOTIFY_MAINTENANCE', true);
define('TELEGRAM_NOTIFY_APPROVALS', true);

/**
 * Get Telegram API URL
 */
function getTelegramApiUrl($method)
{
    return TELEGRAM_API_URL . $method;
}
