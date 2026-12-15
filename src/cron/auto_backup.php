<?php
// CLI auto-backup script for Windows Task Scheduler / Linux Cron
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../manager/includes/backup_service.php';

$meta = cs_backup_load_meta();
if (empty($meta['auto_enabled'])) {
    echo "Auto backup is disabled.\n";
    exit(0);
}

$res = cs_backup_run($conn, 'auto', 'TaskScheduler/Cron');
if ($res['ok']) {
    echo "Backup OK: " . $res['entry']['path'] . " (" . $res['entry']['size'] . " bytes)\n";
    exit(0);
} else {
    echo "Backup FAILED: " . $res['error'] . "\n";
    exit(1);
}
