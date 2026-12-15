<?php

$localMailConfigPath = __DIR__ . '/mail.local.php';
$localMailConfig = is_file($localMailConfigPath) ? require $localMailConfigPath : [];

return [
    'host'       => getenv('SMTP_HOST') ?: ($localMailConfig['host'] ?? 'smtp.gmail.com'),
    'port'       => (int)(getenv('SMTP_PORT') ?: ($localMailConfig['port'] ?? 587)),
    'encryption' => getenv('SMTP_ENCRYPTION') ?: ($localMailConfig['encryption'] ?? 'tls'), // 'tls' hoặc 'ssl'
    'username'   => getenv('SMTP_USERNAME') ?: ($localMailConfig['username'] ?? ''),
    'password'   => getenv('SMTP_PASSWORD') ?: ($localMailConfig['password'] ?? ''), // Mật khẩu ứng dụng (App Password)
    'from_email' => getenv('SMTP_FROM_EMAIL') ?: ($localMailConfig['from_email'] ?? ''),
    'from_name'  => getenv('SMTP_FROM_NAME') ?: ($localMailConfig['from_name'] ?? 'Computer Store'),
    'debug_mode' => (bool)(getenv('APP_DEBUG') !== false ? filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN) : ($localMailConfig['debug_mode'] ?? true)),
    'app_url'    => rtrim(getenv('APP_URL') ?: ($localMailConfig['app_url'] ?? ''), '/'),
];
