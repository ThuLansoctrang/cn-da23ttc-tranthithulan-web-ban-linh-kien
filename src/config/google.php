<?php
/**
 * Google OAuth 2.0 configuration loader.
 * Credentials are loaded from environment variables or config/google.local.php.
 * NEVER hardcode Client Secret in this file.
 */
$localPath = __DIR__ . '/google.local.php';
$local = is_file($localPath) ? require $localPath : [];

if (!is_array($local)) {
    $local = [];
}

$clientId = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ($local['client_id'] ?? '')));
$clientSecret = trim((string)(getenv('GOOGLE_CLIENT_SECRET') ?: ($local['client_secret'] ?? '')));
$redirectUri = trim((string)(getenv('GOOGLE_REDIRECT_URI') ?: ($local['redirect_uri'] ?? 'http://localhost:8080/chuyennghanh/auth/google-callback.php')));

return [
    'client_id'     => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri'  => $redirectUri,
    'configured'    => ($clientId !== '' && $clientSecret !== '' && $redirectUri !== ''),
];
