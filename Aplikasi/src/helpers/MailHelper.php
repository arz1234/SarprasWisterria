<?php
/**
 * Mail Helper Class
 * Simple wrapper for PHP mail() function
 * SarprasONE
 */

require_once __DIR__ . '/../config/mail_config.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

class MailHelper
{
    /**
     * Send email using PHPMailer
     *
     * @param string $to Recipient email
     * @param string $subject Subject
     * @param string $message Message body (HTML)
     * @param string $fromName Sender name (optional)
     * @return bool Success status
     */
    public static function send($to, $subject, $message, $fromName = 'SarprasONE System')
    {
        if (empty($to)) {
            return false;
        }

        try {
            $mail = new PHPMailer(true);

            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Gunakan SSL
            $mail->Port = SMTP_PORT;

            // Sender & Recipient
            $mail->setFrom(SMTP_USERNAME, $fromName); // Gmail biasanya menimpa 'From' dengan akun auth
            $mail->addAddress($to);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = self::getHtmlTemplate($subject, $message);
            $mail->AltBody = strip_tags(str_replace(['<br>', '</p>'], ["\n", "\n\n"], $message));

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
            return false;
        }
    }

    /**
     * Get HTML Email Template
     */
    private static function getHtmlTemplate($title, $content)
    {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px; }
                .header { background: #ff7300; color: white; padding: 15px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { padding: 20px; background: #fff; }
                .footer { text-align: center; font-size: 12px; color: #999; margin-top: 20px; border-top: 1px solid #eee; padding-top: 10px; }
                .btn { display: inline-block; padding: 10px 20px; background: #ff7300; color: white; text-decoration: none; border-radius: 5px; margin-top: 15px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2>' . htmlspecialchars($title) . '</h2>
                </div>
                <div class="content">
                    ' . $content . '
                </div>
                <div class="footer">
                    &copy; ' . date('Y') . ' SarprasONE - Infrastructure Management System<br>
                    <small>Email ini dikirim otomatis, mohon tidak membalas.</small>
                </div>
            </div>
        </body>
        </html>
        ';
    }
}
