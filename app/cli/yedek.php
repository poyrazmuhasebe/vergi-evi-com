<?php
declare(strict_types=1);

/**
 * Panel yedek kuyruğu (Yönetim → Yedekleme) ve komut satırından yedek.
 *   php app/cli/yedek.php                 → kuyruktaki istekleri işler (cron: dakikada bir, web kullanıcısıyla)
 *   php app/cli/yedek.php --tur=tam [--yapilandirma] [--gunlukler]   → doğrudan yedek alır
 * Neden: üretimde php-fpm request_terminate_timeout = 120 sn; büyük yedek web isteğinde yarıda kalır. CLI'da süre sınırı yoktur.
 * VDS cron örneği (/etc/cron.d/vergievi):  * * * * * www-data php /var/www/site/app/cli/yedek.php >> /var/www/site/storage/logs/yedek.log 2>&1
 * cPanel: Cron İşleri → her dakika: php /home/KULLANICI/public_html/app/cli/yedek.php
 * Kuyruk boşsa hiçbir şey yazmaz ve hemen çıkar. Yedekler storage/backups/ altında Backup::RETENTION_DAYS gün kalır; saatlik bakım görevi (app/cli/bakim.php) sonra siler.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Backup;

umask(0077);
$opts = getopt('', ['tur:', 'yapilandirma', 'gunlukler']);
try {
    if (isset($opts['tur'])) {
        $m = Backup::create((string) $opts['tur'], ['config' => isset($opts['yapilandirma']), 'logs' => isset($opts['gunlukler']), 'by' => 'komut satırı']);
        App\Core\Audit::log('yedek_olustur', $m['name'] . ' (' . Backup::human((int) $m['size']) . ', komut satırı)', 0);
        echo date('Y-m-d H:i:s') . ' tamam: ' . $m['name'] . ' (' . Backup::human((int) $m['size']) . ")\n";
        exit(0);
    }
    if (!Backup::queued()) {
        exit(0);
    }
    foreach (Backup::runQueue() as $line) {
        echo date('Y-m-d H:i:s') . ' ' . $line . "\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, date('Y-m-d H:i:s') . ' hata: ' . $e->getMessage() . "\n");
    exit(1);
}
