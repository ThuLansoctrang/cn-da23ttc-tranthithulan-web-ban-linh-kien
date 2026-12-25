<?php
date_default_timezone_set('Asia/Ho_Chi_Minh');

function cs_backup_default_dir(): string
{
    $dir = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

function cs_backup_meta_file(): string
{
    $metaDir = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR . 'storage';
    if (!is_dir($metaDir)) {
        @mkdir($metaDir, 0755, true);
    }
    return $metaDir . DIRECTORY_SEPARATOR . 'backup_meta.json';
}

function cs_backup_load_meta(): array
{
    $file = cs_backup_meta_file();
    $default = [
        'backup_dir'        => cs_backup_default_dir(),
        'auto_enabled'      => true,
        'schedule_freq'     => 'daily',
        'schedule_time'     => '02:00',
        'timezone'          => 'Asia/Ho_Chi_Minh',
        'updated_at'        => null,
        'updated_by'        => null,
        'history'           => [],
    ];
    if (!is_file($file)) {
        return $default;
    }
    $data = json_decode((string)file_get_contents($file), true);
    return is_array($data) ? array_merge($default, $data) : $default;
}

function cs_backup_save_meta(array $meta): void
{
    file_put_contents(cs_backup_meta_file(), json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function cs_backup_validate_dir(string $path, bool $createIfMissing = false): array
{
    $path = trim($path);
    if ($path === '' || strpos($path, '..') !== false) {
        return ['ok' => false, 'error' => 'Đường dẫn không hợp lệ hoặc chứa ký tự điều hướng (..).'];
    }

    $norm = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, rtrim($path, "/\\"));
    $lower = strtolower($norm);

    $blocked = [
        'c:\\windows', 'c:\\program files', 'c:\\program files (x86)', 'c:\\users',
        '/etc', '/usr', '/bin', '/sbin', '/boot', '/root', '/var/log',
    ];
    foreach ($blocked as $b) {
        if ($lower === $b || strpos($lower, $b . DIRECTORY_SEPARATOR) === 0) {
            return ['ok' => false, 'error' => 'Không được phép lưu sao lưu vào thư mục hệ thống: ' . $b];
        }
    }

    // Không cho phép lưu sao lưu vào các thư mục web công khai (uploads, assets, admin, ...)
    $projectRoot = strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string)realpath(__DIR__ . '/../../')));
    $allowedStoragePrefix = $projectRoot . DIRECTORY_SEPARATOR . 'storage';
    if (strpos($lower, $projectRoot . DIRECTORY_SEPARATOR) === 0
        && $lower !== $allowedStoragePrefix
        && strpos($lower, $allowedStoragePrefix . DIRECTORY_SEPARATOR) !== 0) {
        return ['ok' => false, 'error' => 'Không được phép lưu sao lưu trong thư mục web công khai. Hãy chọn storage/backups hoặc thư mục ngoài webroot.'];
    }

    if (!is_dir($norm)) {
        if (!$createIfMissing) {
            return ['ok' => false, 'exists' => false, 'error' => 'Thư mục chưa tồn tại trên máy chủ.'];
        }
        if (!@mkdir($norm, 0755, true)) {
            return ['ok' => false, 'error' => 'Không thể tạo thư mục: ' . $norm];
        }
    }

    $testFile = $norm . DIRECTORY_SEPARATOR . '.write_test_' . uniqid();
    if (@file_put_contents($testFile, 'ok') === false) {
        return ['ok' => false, 'error' => 'Thư mục không có quyền ghi (writable).'];
    }
    @unlink($testFile);

    $freeBytes = @disk_free_space($norm);
    return [
        'ok'         => true,
        'path'       => $norm,
        'exists'     => true,
        'free_bytes' => $freeBytes !== false ? (float)$freeBytes : null,
    ];
}

function cs_backup_find_mysqldump(): ?string
{
    $candidates = [
        'C:\\xampp\\mysql\\bin\\mysqldump.exe',
        'C:\\xampp\\mariadb\\bin\\mysqldump.exe',
        '/usr/bin/mysqldump',
        '/usr/local/bin/mysqldump',
    ];
    foreach ($candidates as $c) {
        if (is_file($c)) return $c;
    }
    return null;
}

function cs_backup_run(PDO $conn, string $triggeredBy = 'manual', string $actor = 'System'): array
{
    $start = date('Y-m-d H:i:s');
    $meta  = cs_backup_load_meta();
    $dir   = $meta['backup_dir'] ?: cs_backup_default_dir();

    $check = cs_backup_validate_dir($dir, true);
    if (!$check['ok']) {
        $entry = [
            'id'           => uniqid('bk_'),
            'file'         => '',
            'path'         => $dir,
            'size'         => 0,
            'status'       => 'failed',
            'triggered_by' => $triggeredBy,
            'actor'        => $actor,
            'started_at'   => $start,
            'finished_at'  => date('Y-m-d H:i:s'),
            'error'        => $check['error'],
        ];
        array_unshift($meta['history'], $entry);
        $meta['history'] = array_slice($meta['history'], 0, 50);
        cs_backup_save_meta($meta);
        return ['ok' => false, 'error' => $check['error'], 'entry' => $entry];
    }

    $dumpBin = cs_backup_find_mysqldump();
    if ($dumpBin === null) {
        return ['ok' => false, 'error' => 'Không tìm thấy công cụ mysqldump trên máy chủ.'];
    }

    $stamp   = date('Ymd_His');
    $sqlFile = $check['path'] . DIRECTORY_SEPARATOR . "backup_{$stamp}.sql";
    $zipFile = $check['path'] . DIRECTORY_SEPARATOR . "backup_{$stamp}.zip";

    // Read DB credentials from config/database.local.php safely
    $localDbPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.local.php';
    $localDbCfg  = is_file($localDbPath) ? (array)(require $localDbPath) : [];
    $host = getenv('DB_HOST') ?: ($localDbCfg['host'] ?? '127.0.0.1');
    $user = getenv('DB_USER') ?: ($localDbCfg['username'] ?? 'root');
    $pass = getenv('DB_PASSWORD');
    if ($pass === false) {
        $pass = (string)($localDbCfg['password'] ?? '');
    }
    $name = getenv('DB_NAME') ?: ($localDbCfg['dbname'] ?? 'chuyennganh');

    $passArg = $pass !== '' ? (' -p' . escapeshellarg($pass)) : '';
    $cmd = escapeshellarg($dumpBin)
        . ' --single-transaction --routines --triggers'
        . ' -h ' . escapeshellarg($host)
        . ' -u ' . escapeshellarg($user)
        . $passArg
        . ' ' . escapeshellarg($name)
        . ' > ' . escapeshellarg($sqlFile) . ' 2>&1';

    exec($cmd, $out, $ret);

    if ($ret !== 0 || !is_file($sqlFile) || filesize($sqlFile) < 512) {
        @unlink($sqlFile);
        $errMsg = 'Sao lưu thất bại (mã lỗi ' . $ret . ').';
        $entry = [
            'id'           => uniqid('bk_'),
            'file'         => '',
            'path'         => $check['path'],
            'size'         => 0,
            'status'       => 'failed',
            'triggered_by' => $triggeredBy,
            'actor'        => $actor,
            'started_at'   => $start,
            'finished_at'  => date('Y-m-d H:i:s'),
            'error'        => $errMsg,
        ];
        array_unshift($meta['history'], $entry);
        $meta['history'] = array_slice($meta['history'], 0, 50);
        cs_backup_save_meta($meta);
        return ['ok' => false, 'error' => $errMsg, 'entry' => $entry];
    }

    $finalFile = $sqlFile;
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $zip->addFile($sqlFile, basename($sqlFile));
            $zip->close();
            @unlink($sqlFile);
            $finalFile = $zipFile;
        }
    }

    $size = filesize($finalFile);
    $entry = [
        'id'           => uniqid('bk_'),
        'file'         => basename($finalFile),
        'path'         => $finalFile,
        'size'         => $size,
        'status'       => 'success',
        'triggered_by' => $triggeredBy,
        'actor'        => $actor,
        'started_at'   => $start,
        'finished_at'  => date('Y-m-d H:i:s'),
        'error'        => null,
    ];
    array_unshift($meta['history'], $entry);
    $meta['history'] = array_slice($meta['history'], 0, 50);
    cs_backup_save_meta($meta);

    return ['ok' => true, 'entry' => $entry];
}
