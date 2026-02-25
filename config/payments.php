<?php

/**
 * AFRITRAVEL - Payment Gateways Configuration
 * Supports: Paystack, Flutterwave, Stripe, M-Pesa
 */

// ─────────────────────────────────────────────
// Active Gateway: 'paystack' | 'flutterwave' | 'stripe' | 'mpesa'
// ─────────────────────────────────────────────
define('DEFAULT_PAYMENT_GATEWAY', 'paystack');

// ─────────────────────────────────────────────
// Currency for Payments
// ─────────────────────────────────────────────
define('PAYMENT_CURRENCY', 'USD');

// ─────────────────────────────────────────────
// Paystack (Best for Nigeria, Ghana, Kenya, South Africa)
// https://dashboard.paystack.com/#/settings/developer
// ─────────────────────────────────────────────
define('PAYSTACK_PUBLIC_KEY', 'pk_test_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
define('PAYSTACK_SECRET_KEY', 'sk_test_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
define('PAYSTACK_BASE_URL', 'https://api.paystack.co');
define('PAYSTACK_WEBHOOK_SECRET', 'your_paystack_webhook_secret');

// ─────────────────────────────────────────────
// Flutterwave (Pan-African — 30+ African countries)
// https://dashboard.flutterwave.com/settings/apis
// ─────────────────────────────────────────────
define('FLUTTERWAVE_PUBLIC_KEY', 'FLWPUBK_TEST-XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX-X');
define('FLUTTERWAVE_SECRET_KEY', 'FLWSECK_TEST-XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX-X');
define('FLUTTERWAVE_ENCRYPTION_KEY', 'FLWSECK_TESTXxxxxxxxxxxxxxxxx');
define('FLUTTERWAVE_BASE_URL', 'https://api.flutterwave.com/v3');
define('FLUTTERWAVE_WEBHOOK_SECRET', 'your_flutterwave_webhook_secret');

// ─────────────────────────────────────────────
// Stripe (International Cards)
// https://dashboard.stripe.com/apikeys
// ─────────────────────────────────────────────
define('STRIPE_PUBLIC_KEY', 'pk_test_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
define('STRIPE_SECRET_KEY', 'sk_test_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
define('STRIPE_WEBHOOK_SECRET', 'whsec_XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX');
define('STRIPE_BASE_URL', 'https://api.stripe.com/v1');

// ─────────────────────────────────────────────
// M-Pesa (Safaricom — Kenya)
// https://developer.safaricom.co.ke
// ─────────────────────────────────────────────
define('MPESA_ENV', 'sandbox'); // 'sandbox' | 'production'
define('MPESA_CONSUMER_KEY', 'your_mpesa_consumer_key');
define('MPESA_CONSUMER_SECRET', 'your_mpesa_consumer_secret');
define('MPESA_SHORTCODE', '174379'); // Paybill / Till number
define('MPESA_PASSKEY', 'your_mpesa_passkey');
define('MPESA_CALLBACK_URL', APP_URL . '/webhooks/mpesa');
define('MPESA_SANDBOX_URL', 'https://sandbox.safaricom.co.ke');
define('MPESA_PRODUCTION_URL', 'https://api.safaricom.co.ke');
define('MPESA_BASE_URL', MPESA_ENV === 'production' ? MPESA_PRODUCTION_URL : MPESA_SANDBOX_URL);

// ─────────────────────────────────────────────
// Webhook Callback URLs (auto-built from APP_URL)
// Register these URLs in your gateway dashboards
// ─────────────────────────────────────────────
define('PAYMENT_CALLBACKS', [
    'paystack' => APP_URL . '/webhooks/paystack',
    'flutterwave' => APP_URL . '/webhooks/flutterwave',
    'stripe' => APP_URL . '/webhooks/stripe',
    'mpesa' => APP_URL . '/webhooks/mpesa',
]);

// ─────────────────────────────────────────────
// Redirect URLs after payment
// ─────────────────────────────────────────────
define('PAYMENT_SUCCESS_URL', APP_URL . '/bookings/success');
define('PAYMENT_CANCEL_URL', APP_URL . '/bookings/cancel');
define('PAYMENT_FAILED_URL', APP_URL . '/bookings/failed');

// ─────────────────────────────────────────────
// Platform Commission & Payout
// ─────────────────────────────────────────────
define('PAYMENT_COMMISSION_RATE', DEFAULT_COMMISSION_RATE); // from app.php (10%)
define('PAYMENT_MIN_AMOUNT', 1.00); // Minimum chargeable (USD)
define('PAYMENT_MAX_AMOUNT', 50000.00); // Maximum per transaction (USD)

// ─────────────────────────────────────────────
// Supported Gateways list
// ─────────────────────────────────────────────
define('SUPPORTED_GATEWAYS', [
    'paystack' => 'Paystack',
    'flutterwave' => 'Flutterwave',
    'stripe' => 'Stripe',
    'mpesa' => 'M-Pesa',
]);