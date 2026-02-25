<?php

/**
 * AFRITRAVEL - Mail Configuration
 * Uses PHPMailer (recommended) or PHP's mail() as fallback.
 *
 * To install PHPMailer via Composer:
 *   composer require phpmailer/phpmailer
 */

// ─────────────────────────────────────────────
// Mail Driver: 'smtp' | 'sendmail' | 'mail'
// ─────────────────────────────────────────────
define('MAIL_DRIVER', 'smtp');

// ─────────────────────────────────────────────
// SMTP Credentials
// For Gmail: use App Password (not your real password)
// For Mailtrap: use your Mailtrap inbox credentials (dev only)
// ─────────────────────────────────────────────
define('MAIL_HOST', 'smtp.mailtrap.io'); // Change to your SMTP host
define('MAIL_PORT', 587); // 587 (TLS) | 465 (SSL) | 25
define('MAIL_ENCRYPTION', 'tls'); // 'tls' | 'ssl' | ''
define('MAIL_USERNAME', 'your_smtp_username'); // SMTP username
define('MAIL_PASSWORD', 'your_smtp_password'); // SMTP password

// ─────────────────────────────────────────────
// Sender Identity
// ─────────────────────────────────────────────
define('MAIL_FROM_ADDRESS', 'noreply@afritravel.com');
define('MAIL_FROM_NAME', 'AfriTravel');
define('MAIL_REPLY_TO', 'support@afritravel.com');

// ─────────────────────────────────────────────
// Admin / Support Email
// ─────────────────────────────────────────────
define('MAIL_ADMIN', 'admin@afritravel.com');
define('MAIL_SUPPORT', 'support@afritravel.com');

// ─────────────────────────────────────────────
// Debug Mode (PHPMailer debug level)
// 0 = Off | 1 = Client | 2 = Client + Server
// ─────────────────────────────────────────────
define('MAIL_DEBUG', APP_DEBUG ? 0 : 0);

// ─────────────────────────────────────────────
// Email Templates Path
// ─────────────────────────────────────────────
define('MAIL_TEMPLATE_PATH', ROOT_PATH . '/views/emails');

// ─────────────────────────────────────────────
// Queue: send emails async via cron job
// ─────────────────────────────────────────────
define('MAIL_QUEUE_ENABLED', false); // Set true when cron job is ready

// ─────────────────────────────────────────────
// Notification Types & their subjects
// ─────────────────────────────────────────────
define('MAIL_SUBJECTS', [
    'booking_confirmed' => 'Your Booking is Confirmed! 🎉 — AfriTravel',
    'booking_cancelled' => 'Booking Cancellation Notice — AfriTravel',
    'payment_received' => 'Payment Received — AfriTravel',
    'payment_failed' => 'Payment Failed — AfriTravel',
    'refund_processed' => 'Your Refund Has Been Processed — AfriTravel',
    'password_reset' => 'Reset Your Password — AfriTravel',
    'email_verification' => 'Verify Your Email Address — AfriTravel',
    'operator_approved' => 'Your Operator Account is Approved! — AfriTravel',
    'operator_rejected' => 'Operator Application Update — AfriTravel',
    'new_review' => 'You Have a New Review — AfriTravel',
    'new_message' => 'New Message on AfriTravel',
    'welcome' => 'Welcome to AfriTravel! 🌍',
]);