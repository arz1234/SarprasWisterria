<?php
/**
 * Mail Configuration (SMTP)
 * SarprasONE
 */

// GMAIL SMTP CONFIGURATION
// PENTING: Untuk Gmail, Anda harus menggunakan "App Password" (Sandi Aplikasi), bukan password akun biasa.
// Cara buat App Password: https://myaccount.google.com/apppasswords
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 465); // 465 untuk SSL, 587 untuk TLS
define('SMTP_USERNAME', 'email_anda@gmail.com'); // Ganti dengan email Gmail Anda
define('SMTP_PASSWORD', 'xxxx xxxx xxxx xxxx'); // Ganti dengan 16 digit App Password Anda
define('SMTP_FROM_NAME', 'SarprasONE Notifications');
define('SMTP_FROM_EMAIL', 'no-reply@sarprasone.sch.id');
