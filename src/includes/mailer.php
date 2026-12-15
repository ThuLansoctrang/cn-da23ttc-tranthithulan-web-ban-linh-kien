<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

/**
 * Lấy cấu hình email
 */
function get_mail_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/mail.php';
    }
    return $config;
}

/**
 * Che một phần email để ghi log an toàn (ví dụ: lan288005@gmail.com -> l***5@gmail.com)
 */
function mask_email_for_log(string $email): string
{
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2) {
        return '***';
    }
    $name = $parts[0];
    $domain = $parts[1];
    $len = strlen($name);
    if ($len <= 2) {
        $maskedName = substr($name, 0, 1) . '***';
    } else {
        $maskedName = substr($name, 0, 1) . '***' . substr($name, -1);
    }
    return $maskedName . '@' . $domain;
}

/**
 * Ghi log email an toàn, không bao giờ ghi mật khẩu, app password hoặc token
 */
function log_mail_event(string $level, string $message, string $recipientEmail = '', array $context = []): void
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    $logFile = $logDir . '/mail.log';
    $timestamp = date('Y-m-d H:i:s');
    $recipientStr = $recipientEmail !== '' ? ' [recipient: ' . mask_email_for_log($recipientEmail) . ']' : '';

    // Loại bỏ mọi trường nhạy cảm trong context nếu có
    $sensitiveKeys = ['password', 'app_password', 'token', 'token_hash', 'csrf_token', 'auth'];
    foreach ($sensitiveKeys as $key) {
        if (isset($context[$key])) {
            unset($context[$key]);
        }
    }

    $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    $entry = sprintf("[%s] [%s]%s %s%s\n", $timestamp, strtoupper($level), $recipientStr, $message, $contextStr);

    @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

/**
 * Tự động xác định URL gốc của website
 */
function get_site_base_url(): string
{
    $config = get_mail_config();
    if (!empty($config['app_url'])) {
        return rtrim($config['app_url'], '/');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (preg_match('~/(admin|auth|manager)$~', $scriptDir)) {
        $scriptDir = dirname($scriptDir);
    }
    $basePath = trim(str_replace('\\', '/', $scriptDir), '/');

    return $scheme . '://' . $host . ($basePath === '' ? '' : '/' . $basePath);
}

/**
 * Gửi email đặt lại mật khẩu bằng PHPMailer qua SMTP
 * 
 * @param string $recipientEmail Địa chỉ email người nhận
 * @param string $recipientName Tên người nhận
 * @param string $resetUrl Liên kết đặt lại mật khẩu
 * @param string|null $errorMessage Biến lưu thông báo lỗi kỹ thuật nếu gửi thất bại
 * @return bool True nếu PHPMailer gửi thành công, False nếu thất bại
 */
function send_password_reset_email(string $recipientEmail, string $recipientName, string $resetUrl, ?string &$errorMessage = null): bool
{
    $config = get_mail_config();

    // Kiểm tra cấu hình bắt buộc
    $smtpHost = trim($config['host'] ?? '');
    $smtpPort = (int)($config['port'] ?? 587);
    $smtpUser = trim($config['username'] ?? '');
    $smtpPass = trim($config['password'] ?? '');
    $fromEmail = trim($config['from_email'] ?? '');
    $fromName = trim($config['from_name'] ?? 'Computer Store');

    if ($smtpHost === '' || $smtpUser === '' || $smtpPass === '' || $fromEmail === '') {
        $errorMessage = "Hệ thống SMTP chưa được cấu hình. Vui lòng cập nhật thông tin email và Mật khẩu ứng dụng trong file config/mail.local.php.";
        log_mail_event('ERROR', 'SMTP credentials not configured', $recipientEmail, [
            'host' => $smtpHost,
            'port' => $smtpPort,
            'missing' => array_keys(array_filter([
                'host' => $smtpHost === '',
                'username' => $smtpUser === '',
                'password' => $smtpPass === '',
                'from_email' => $fromEmail === '',
            ])),
        ]);
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        // Cấu hình máy chủ SMTP
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 15;

        $encryption = strtolower($config['encryption'] ?? 'tls');
        if ($encryption === 'ssl' || $smtpPort === 465) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = $smtpPort ?: 465;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $smtpPort ?: 587;
        }

        // Người gửi & Người nhận
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($recipientEmail, $recipientName ?: 'Khách hàng');
        $mail->addReplyTo($fromEmail, $fromName);

        // Nội dung email
        $mail->isHTML(true);
        $mail->Subject = 'Đặt lại mật khẩu tài khoản - Computer Store';

        $safeResetUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
        $safeName = htmlspecialchars($recipientName ?: 'Quý khách', ENT_QUOTES, 'UTF-8');

        $mail->Body = <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f6f8; margin: 0; padding: 20px; color: #333333; }
        .container { max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0; }
        .header { background: #1261a8; padding: 24px; text-align: center; color: #ffffff; }
        .header h1 { margin: 0; font-size: 20px; letter-spacing: 0.5px; }
        .content { padding: 32px 24px; }
        .content p { font-size: 15px; line-height: 1.6; margin: 0 0 16px; }
        .btn-wrapper { text-align: center; margin: 28px 0; }
        .btn { display: inline-block; background-color: #1261a8; color: #ffffff !important; padding: 12px 28px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 15px; }
        .note { font-size: 13px; color: #64748b; line-height: 1.5; border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 24px; }
        .break-link { word-break: break-all; color: #1261a8; font-size: 13px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>COMPUTER STORE</h1>
        </div>
        <div class="content">
            <p>Xin chào <strong>{$safeName}</strong>,</p>
            <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản liên kết với địa chỉ email này tại <strong>Computer Store</strong>.</p>
            <p>Vui lòng nhấn vào nút bên dưới để tiến hành tạo mật khẩu mới:</p>
            
            <div class="btn-wrapper">
                <a href="{$safeResetUrl}" class="btn" target="_blank">Đặt lại mật khẩu</a>
            </div>

            <p class="note">
                • Liên kết này chỉ có hiệu lực trong vòng <strong>1 giờ</strong> và chỉ được sử dụng <strong>1 lần</strong> duy nhất.<br>
                • Nếu nút bấm không hoạt động, bạn có thể sao chép và mở liên kết sau trong trình duyệt:<br>
                <a href="{$safeResetUrl}" class="break-link">{$safeResetUrl}</a><br><br>
                • Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này. Mật khẩu hiện tại của bạn vẫn được giữ an toàn.
            </p>
        </div>
    </div>
</body>
</html>
HTML;

        $mail->AltBody = "Xin chào {$recipientName},\n\n"
            . "Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản Computer Store của bạn.\n"
            . "Vui lòng mở liên kết sau để tạo mật khẩu mới (có hiệu lực trong 1 giờ và chỉ dùng một lần):\n\n"
            . $resetUrl . "\n\n"
            . "Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email.\n";

        // Thực hiện gửi
        $mail->send();

        log_mail_event('INFO', 'Password reset email sent successfully', $recipientEmail, [
            'host' => $smtpHost,
            'port' => $smtpPort,
        ]);

        return true;

    } catch (Exception $e) {
        $errorMessage = $mail->ErrorInfo ?: $e->getMessage();
        log_mail_event('ERROR', 'PHPMailer error: ' . $errorMessage, $recipientEmail, [
            'host' => $smtpHost,
            'port' => $smtpPort,
            'error_code' => $e->getCode(),
        ]);
        return false;
    } catch (\Throwable $e) {
        $errorMessage = $e->getMessage();
        log_mail_event('ERROR', 'System error during email delivery: ' . $errorMessage, $recipientEmail, [
            'error_code' => $e->getCode(),
        ]);
        return false;
    }
}
