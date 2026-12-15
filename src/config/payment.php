<?php

$localPaymentPath = __DIR__ . '/payment.local.php';
$localPayment = is_file($localPaymentPath) ? require $localPaymentPath : [];

$paymentConfig = [
    'mode' => getenv('PAYMENT_MODE') ?: ($localPayment['mode'] ?? 'demo'), // 'demo' | 'production'
    'provider' => getenv('PAYMENT_PROVIDER') ?: ($localPayment['provider'] ?? 'sepay'), // 'sepay' | 'payos'
    'bank_code' => getenv('SEPAY_BANK_CODE') ?: ($localPayment['bank_code'] ?? ''),
    'account_number' => getenv('SEPAY_ACCOUNT_NUMBER') ?: ($localPayment['account_number'] ?? ''),
    'account_name' => getenv('SEPAY_ACCOUNT_NAME') ?: ($localPayment['account_name'] ?? ''),
    'sepay_webhook_token' => getenv('SEPAY_WEBHOOK_TOKEN') ?: ($localPayment['sepay_webhook_token'] ?? ''),
    'payos_client_id' => getenv('PAYOS_CLIENT_ID') ?: ($localPayment['payos_client_id'] ?? ''),
    'payos_api_key' => getenv('PAYOS_API_KEY') ?: ($localPayment['payos_api_key'] ?? ''),
    'payos_checksum_key' => getenv('PAYOS_CHECKSUM_KEY') ?: ($localPayment['payos_checksum_key'] ?? ''),
    'qr_expire_minutes' => 15,
];

if (!function_exists('isPaymentDemoMode')) {
    function isPaymentDemoMode(array $cfg): bool
    {
        return strtolower((string)($cfg['mode'] ?? 'demo')) === 'demo';
    }
}

if (!function_exists('isQrPaymentConfigured')) {
    function isQrPaymentConfigured(array $cfg): bool
    {
        if (($cfg['provider'] ?? '') === 'payos') {
            return ($cfg['payos_client_id'] ?? '') !== ''
                && ($cfg['payos_api_key'] ?? '') !== ''
                && ($cfg['payos_checksum_key'] ?? '') !== '';
        }
        return ($cfg['bank_code'] ?? '') !== ''
            && ($cfg['account_number'] ?? '') !== ''
            && ($cfg['account_name'] ?? '') !== '';
    }
}

return $paymentConfig;
