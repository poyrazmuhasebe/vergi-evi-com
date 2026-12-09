<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yönetim panelinden alınan sunucu yedekleri (storage/backups/, web'e kapalı). Şifrelenmemiş tam veritabanı kopyası taşıdıkları
 * için sunucuda RETENTION_DAYS gün kalır, sonra saatlik bakım görevi (app/cli/bakim.php) siler: gizlilik metnindeki "şifrelenmemiş
 * kopyalar sunucuda 14 gün" süresi bu yedekler için de geçerli. Daha uzun saklanacak yedek panelden indirilir.
 *
 * Türler:
 *  - sql   : yalnız veritabanı → yedek-sql-…-<rastgele>.sql.gz (zlib yoksa .sql)
 *  - dosya : yalnız dosyalar   → yedek-dosya-…-<rastgele>.zip (dosyalar/ + BILGI.txt)
 *  - tam   : ikisi birden      → yedek-tam-…-<rastgele>.zip (veritabani.sql + dosyalar/ + BILGI.txt)
 *
 * SQL dökümü saf PHP + PDO ile yapılır (paylaşımlı hostingde exec kapalı olabilir): ayrı ve tamponsuz bir bağlantı,
 * tutarlı anlık görüntü (REPEATABLE READ + CONSISTENT SNAPSHOT), tablo başına SHOW CREATE TABLE, satırlar parça parça
 * çok satırlı INSERT olarak doğrudan dosyaya akıtılır (bellekte tüm tablo tutulmaz). mysqldump/mariadb-dump varsa ve
 * exec açıksa isteğe bağlı hızlı yol kullanılabilir (parola komut satırına değil, 0600 izinli geçici bir
 * --defaults-extra-file dosyasına yazılır ve hemen silinir).
 *
 * Her yedeğin yanında <ad>.json bilgi dosyası tutulur (tür, tarih, boyut, içerik özeti). Liste dosya sisteminden okunur;
 * indirme/silme yalnız bu listede bulunan ve ad desenine uyan dosyalar için yapılır (yol geçişi koruması).
 * Hiçbir yerde parola, app_key ya da config içeriği günlüğe/bilgi dosyasına yazılmaz.
 */
final class Backup
{
    public const TYPES = ['sql' => 'Veritabanı (SQL)', 'dosya' => 'Dosyalar', 'tam' => 'Tam yedek (SQL + dosyalar)'];

    /** Yedek dosya adı deseni: tür, tarih-saat, 12 haneli rastgele onaltılık sonek. */
    public const NAME_RE = '/^yedek-(sql|dosya|tam)-(\d{4}-\d{2}-\d{2}-\d{4})-([a-f0-9]{12})\.(zip|sql\.gz|sql)\z/';

    /** Dosya yedeğinde hiçbir zaman alınmayan yollar (proje köküne göre, / ayraçlı). */
    private const EXCLUDE_DIRS = ['storage/backups', 'storage/cache', 'storage/sessions', 'storage/ziyaretci', '.git', 'node_modules', 'dist'];

    /**
     * Verisi yedeğe GİRMEYEN tablolar (yalnız şeması alınır): ziyaretçi ayrıntısı ve sınır aşımı sayacı tam IP/UA içerir; KVKK metnindeki
     * saklama süresi (tam IP 7 gün, ayrıntı 30 gün) yedekler yüzünden aşılmasın. Ziyaret özetleri
     * (ziyaretler: 30 gün günlük kimlik özeti, saniyelik zaman; 400 gün) da girmez (sunucu yedeği yedek-al.sh de
     * --ignore-table-data ile aynı üç tabloyu dışarıda bırakır). Kimliği doğrudan belirlemeyen toplamlar (ziyaretci_gunluk/saatlik) yedeğe
     * girer. Kuyruk ve günlük tuz dosyaları (storage/ziyaretci) dosya yedeğine girmez (tuz "gün bitince imha" edilir).
     */
    public const DATA_EXCLUDED_TABLES = ['ziyaretci_kayitlari', 'ziyaretci_asim', 'ziyaretler', 'ziyaretci_aktarilan'];

    /** Yapılandırma (veritabanı parolası, app_key): yalnız "yapılandırmayı dahil et" seçilirse alınır. */
    private const CONFIG_RE = '#^app/config/(config\.php|config\.php\..*|.*\.bak\.php|.*\.tmp)$#';

    /** Zaten sıkıştırılmış dosyalar zip'e sıkıştırmadan (STORE) eklenir. */
    private const STORE_EXT = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'woff', 'woff2', 'zip', 'gz', 'pdf', 'mp4', 'ico'];

    /** Tahmini boyutu bunu aşan yedek web isteğinde alınmaz, kuyruğa yazılır (php-fpm request_terminate_timeout 120 sn). */
    public const LARGE_BYTES = 300 * 1024 * 1024;
    /** Bu sayı/toplam boyut aşılınca panelde ve kurulum kontrollerinde uyarı (saklama süresi dolmadan silinmez). */
    public const WARN_COUNT = 20;
    public const WARN_TOTAL = 5 * 1024 * 1024 * 1024;
    /** Panel yedeğinin sunucuda kalacağı gün (yasal metindeki şifrelenmemiş yedek süresiyle aynı; testler metinle karşılaştırır). */
    public const RETENTION_DAYS = 14;
    /** Yedekten sonra diskte kalması gereken en az boş alan: max(1 GB, diskin %10'u). */
    private const MIN_RESERVE = 1024 * 1024 * 1024;
    /** Yarıda kalmış yedeklemenin artıkları (php-fpm süreci öldürürse finally çalışmaz). */
    private const LEFTOVER_RE = '/^(\.yapim-[a-f0-9]{12}\..*|\.my-[a-f0-9]{12}\.cnf|\.durum\.json)$/';
    private const QUEUE_RE = '/^\.kuyruk-\d{14}-[a-f0-9]{8}\.json$/';
    private const QUEUE_MAX = 3;

    private const INSERT_ROWS = 250;
    private const INSERT_BYTES = 512 * 1024;

    private static ?string $dirOverride = null;

    /** Klasördeki adlar; klasör yok ya da okunamıyorsa (ör. geliştirme kopyasında bilinçli ACL) uyarı üretmeden boş liste. */
    private static function dosyalar(string $dir): array
    {
        return is_dir($dir) && is_readable($dir) ? (scandir($dir) ?: []) : [];
    }

    /** Yedek klasörü. Test kipinde kanal önbelleğinin altında (geliştirme yedeklerine karışmaz). */
    public static function dir(): string
    {
        if (self::$dirOverride !== null) {
            return self::$dirOverride;
        }
        return Config::isTest() ? STORAGE_PATH . Config::testCacheDir() . '/backups' : STORAGE_PATH . '/backups';
    }

    /** Yalnız testler için: yedek klasörünü değiştir (null → varsayılan). */
    public static function useDir(?string $dir): void
    {
        self::$dirOverride = $dir;
    }

    /** Klasörü 0700 izinle oluşturur, web erişimine karşı .htaccess ve boş index.html koyar. */
    public static function ensureDir(): string
    {
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new \RuntimeException('Yedek klasörü oluşturulamadı (storage/backups). Klasör izinlerini kontrol edin.');
        }
        @chmod($dir, 0700);
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "# Yedekler yalnız yönetim panelinden (parola tekrarıyla) indirilebilir.\nRequire all denied\nDeny from all\n");
        }
        if (!is_file($dir . '/index.html')) {
            @file_put_contents($dir . '/index.html', '');
        }
        if (!is_writable($dir)) {
            throw new \RuntimeException('Yedek klasörü yazılabilir değil (storage/backups).');
        }
        return $dir;
    }

    public static function zipAvailable(): bool
    {
        return class_exists(\ZipArchive::class);
    }

    public static function execAvailable(): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', strtolower((string) ini_get('disable_functions'))));
        return !in_array('exec', $disabled, true);
    }

    /** mysqldump/mariadb-dump yolu (exec açık, MySQL sürücüsü ve program bulunursa), yoksa null. */
    public static function dumpBinary(): ?string
    {
        static $bin = false;
        if ($bin !== false) {
            return $bin;
        }
        $bin = null;
        if (Database::instance()->driver() !== 'mysql' || !self::execAvailable()) {
            return null;
        }
        foreach (['/usr/bin/mariadb-dump', '/usr/bin/mysqldump', '/usr/local/bin/mariadb-dump', '/usr/local/bin/mysqldump'] as $c) {
            if (@is_file($c) && @is_executable($c)) {
                return $bin = $c;
            }
        }
        return null;
    }

    /**
     * Kayıtlı yedekler (yeniden eskiye). Yalnız ad desenine uyan, gerçek (sembolik bağ olmayan) dosyalar.
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $dir = self::dir();
        if (!is_dir($dir)) {
            return [];
        }
        $out = [];
        foreach (self::dosyalar($dir) as $f) {
            if (!preg_match(self::NAME_RE, $f, $m) || is_link($dir . '/' . $f) || !is_file($dir . '/' . $f)) {
                continue;
            }
            $meta = [];
            if (is_file($dir . '/' . $f . '.json')) {
                $meta = json_decode((string) file_get_contents($dir . '/' . $f . '.json'), true) ?: [];
            }
            $out[] = [
                'name' => $f,
                'type' => $m[1],
                'size' => (int) filesize($dir . '/' . $f),
                'created_at' => (string) ($meta['created_at'] ?? date('Y-m-d H:i:s', (int) filemtime($dir . '/' . $f))),
                'meta' => $meta,
            ];
        }
        usort($out, static fn ($a, $b) => strcmp($b['created_at'], $a['created_at']) ?: strcmp($b['name'], $a['name']));
        return $out;
    }

    /** Listede kayıtlı yedeğin tam yolu; ad geçersiz, listede yok ya da klasör dışına çıkıyorsa null. */
    public static function path(string $name): ?string
    {
        if (!preg_match(self::NAME_RE, $name)) {
            return null;
        }
        foreach (self::all() as $b) {
            if (hash_equals($b['name'], $name)) {
                $dir = realpath(self::dir());
                $p = realpath(self::dir() . '/' . $b['name']);
                if ($dir !== false && $p !== false && dirname($p) === $dir) {
                    return $p;
                }
            }
        }
        return null;
    }

    public static function delete(string $name): bool
    {
        $p = self::path($name);
        if ($p === null) {
            return false;
        }
        $ok = @unlink($p);
        @unlink($p . '.json');
        return $ok;
    }

    /**
     * Saklama süresini dolduran yedekleri siler (saatlik bakım görevi). Yedeğin yaşı, bilgi dosyasındaki oluşturma anı ile dosya
     * zamanından eski olanına göre hesaplanır: bilgi dosyası bozuk ya da eksik olsa da yedek süresinden uzun kalmaz.
     * @return list<string> silinen yedeklerin adları
     */
    public static function pruneExpired(?int $now = null, int $days = self::RETENTION_DAYS): array
    {
        $limit = ($now ?? time()) - max(1, $days) * 86400;
        $dir = self::dir();
        $deleted = [];
        foreach (self::all() as $b) {
            $created = strtotime((string) $b['created_at']);
            $mtime = @filemtime($dir . '/' . $b['name']);
            $age = min($created === false ? PHP_INT_MAX : $created, $mtime === false ? PHP_INT_MAX : $mtime);
            if ($age <= $limit && self::delete((string) $b['name'])) {
                $deleted[] = (string) $b['name'];
            }
        }
        return $deleted;
    }

    /** Son yedeğin tarihi (Y-m-d H:i:s) ya da null. */
    public static function lastBackupAt(): ?string
    {
        $all = self::all();
        return $all ? (string) $all[0]['created_at'] : null;
    }

    /** Başka bir süreç şu anda yedek alıyor mu (.kilit dosyası flock ile tutuluyor mu)? */
    public static function isRunning(): bool
    {
        $f = self::dir() . '/.kilit';
        if (!is_file($f)) {
            return false;
        }
        $h = @fopen($f, 'r');
        if ($h === false) {
            return false;
        }
        $free = flock($h, LOCK_SH | LOCK_NB);
        if ($free) {
            flock($h, LOCK_UN);
        }
        fclose($h);
        return !$free;
    }

    /** Süren yedeklemenin ilerlemesi; yalnız kilit gerçekten tutuluyorsa (yoksa null). */
    public static function status(): ?array
    {
        $f = self::dir() . '/.durum.json';
        if (!is_file($f) || !self::isRunning()) {
            return null;
        }
        $s = json_decode((string) @file_get_contents($f), true);
        return is_array($s) ? $s : null;
    }

    /** Yarıda kalmış yedeklemenin artık dosyaları (yalnız ad listesi; yedek sürüyorsa boş). */
    public static function leftovers(): array
    {
        $dir = self::dir();
        if (!is_dir($dir) || self::isRunning()) {
            return [];
        }
        return array_values(array_filter(self::dosyalar($dir), static fn ($f) => (bool) preg_match(self::LEFTOVER_RE, $f)));
    }

    /** Yedek sürmüyorsa artıkları siler (kilit alınarak; yarışsız). Silinen dosya sayısı. */
    public static function cleanupIfIdle(): int
    {
        $dir = self::dir();
        if (!is_dir($dir)) {
            return 0;
        }
        $h = @fopen($dir . '/.kilit', 'c');
        if ($h === false || !flock($h, LOCK_EX | LOCK_NB)) {
            $h && fclose($h);
            return 0;
        }
        try {
            return self::cleanupLeftovers($dir);
        } finally {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }

    /** Kilit tutulurken çağrılır: başka yedek sürmediğinden .yapim-*, .my-*.cnf, .durum.json güvenle silinir. */
    private static function cleanupLeftovers(string $dir): int
    {
        $n = 0;
        foreach (self::dosyalar($dir) as $f) {
            if (preg_match(self::LEFTOVER_RE, $f) && (is_file($dir . '/' . $f) || is_link($dir . '/' . $f)) && @unlink($dir . '/' . $f)) {
                $n++;
            }
        }
        return $n;
    }

    /** Toplam yedek sayısı/boyutu eşiği aşıyorsa uyarı metni. */
    public static function storageWarning(): ?string
    {
        $all = self::all();
        $total = array_sum(array_column($all, 'size'));
        if (count($all) > self::WARN_COUNT || $total > self::WARN_TOTAL) {
            return sprintf('Sunucuda %d panel yedeği var (toplam %s). Yedekler %d gün sonra kendiliğinden silinir; gereksiz olanları Yönetim → Yedekleme ekranından daha önce silebilirsiniz.', count($all), self::human($total), self::RETENTION_DAYS);
        }
        return null;
    }

    /** Yedekten sonra diskte kalması gereken en az boş alan: max(1 GB, diskin %10'u). */
    public static function reserveBytes(?float $diskTotal): int
    {
        return (int) max(self::MIN_RESERVE, $diskTotal !== null && $diskTotal > 0 ? $diskTotal * 0.10 : 0);
    }

    /** Yedeğin tahmini ham boyutu (bayt): veritabanı + dosyalar; tam yedekte SQL geçici dosyası da sayılır. */
    public static function estimate(string $type, bool $withConfig = false, bool $withLogs = false): int
    {
        $db = $type === 'dosya' ? 0 : self::estimateDbBytes();
        $files = $type === 'sql' ? 0 : (int) array_sum(array_column(self::collectFiles($withConfig, $withLogs), 1));
        return ($type === 'tam' ? $db * 2 : $db) + $files;
    }

    /**
     * Büyük yedeği kuyruğa yazar; app/cli/yedek.php (cron, dakikada bir) alır. Web isteğinin 120 sn sınırına takılmaz.
     * @param array{config?: bool, logs?: bool, fast?: bool, by?: string, admin_id?: int} $opt
     */
    public static function queue(string $type, array $opt = []): string
    {
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Geçersiz yedek türü.');
        }
        $dir = self::ensureDir();
        if (count(self::queued()) >= self::QUEUE_MAX) {
            throw new \RuntimeException('Kuyrukta zaten ' . self::QUEUE_MAX . ' yedek bekliyor. Sunucudaki zamanlanmış görevin (app/cli/yedek.php) çalıştığını kontrol edin.');
        }
        $f = '.kuyruk-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.json';
        $old = umask(0077);
        file_put_contents($dir . '/' . $f, json_encode(['type' => $type, 'config' => !empty($opt['config']), 'logs' => !empty($opt['logs']),
            'fast' => !empty($opt['fast']), 'by' => (string) ($opt['by'] ?? ''), 'admin_id' => (int) ($opt['admin_id'] ?? 0),
            'queued_at' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE));
        umask($old);
        @chmod($dir . '/' . $f, 0600);
        return $f;
    }

    /** @return array<int, array<string, mixed>> kuyruktaki istekler (eskiden yeniye) */
    public static function queued(): array
    {
        $dir = self::dir();
        $out = [];
        foreach (self::dosyalar($dir) as $f) {
            if (preg_match(self::QUEUE_RE, $f) && !is_link($dir . '/' . $f)) {
                $j = json_decode((string) @file_get_contents($dir . '/' . $f), true);
                if (is_array($j) && isset(self::TYPES[$j['type'] ?? ''])) {
                    $out[] = $j + ['file' => $f];
                }
            }
        }
        return $out;
    }

    /**
     * Kuyruğu işler (yalnız CLI). Her istek önce kuyruktan silinir (başarısız istek döngüye girmesin), sonra yedek alınır.
     * @return array<int, string> sonuç satırları
     */
    public static function runQueue(): array
    {
        $out = [];
        if (self::isRunning()) {
            return ['bekliyor: başka bir yedekleme sürüyor'];
        }
        foreach (self::queued() as $q) {
            if (!@unlink(self::dir() . '/' . $q['file'])) {
                continue; // başka bir süreç aldı
            }
            $adminId = max(0, (int) $q['admin_id']);
            try {
                $m = self::create((string) $q['type'], $q);
                Audit::log('yedek_olustur', $m['name'] . ' (' . self::human((int) $m['size']) . ', kuyruk)' . ($m['config_included'] ? ' — yapılandırma dahil' : ''), $adminId);
                $out[] = 'tamam: ' . $m['name'] . ' (' . self::human((int) $m['size']) . ', ' . $m['seconds'] . ' sn)';
            } catch (\Throwable $e) {
                Logger::error('Kuyruktaki yedek alınamadı: ' . $e->getMessage());
                Audit::log('yedek_hata', (self::TYPES[$q['type']] ?? '') . ' (kuyruk): ' . mb_substr($e->getMessage(), 0, 200), $adminId);
                $out[] = 'hata: ' . $e->getMessage();
            }
        }
        return $out;
    }

    /**
     * Yedek oluşturur.
     * @param array{config?: bool, logs?: bool, fast?: bool, by?: string} $opt
     * @return array<string, mixed> bilgi (name, size, …)
     * Not: php-fpm request_terminate_timeout süreci öldürürse finally çalışmaz; artıklar bir sonraki kilit alımında silinir.
     */
    public static function create(string $type, array $opt = []): array
    {
        if (!isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Geçersiz yedek türü.');
        }
        $withConfig = !empty($opt['config']);
        $withLogs = !empty($opt['logs']);
        $fast = !empty($opt['fast']);
        if ($type !== 'sql' && !self::zipAvailable()) {
            throw new \RuntimeException('Sunucuda PHP zip eklentisi (ZipArchive) yok; dosya ve tam yedek alınamaz. Yalnız veritabanı yedeği alabilirsiniz.');
        }
        if ($type !== 'dosya' && Database::instance()->driver() !== 'mysql') {
            throw new \RuntimeException('Veritabanı yedeği yalnız MySQL/MariaDB için desteklenir.');
        }

        $dir = self::ensureDir();
        @set_time_limit(0);
        @ignore_user_abort(true);
        $oldUmask = umask(0077);

        // Aynı anda tek yedekleme
        $lock = fopen($dir . '/.kilit', 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            umask($oldUmask);
            throw new \RuntimeException('Şu anda başka bir yedekleme sürüyor. Bitmesini bekleyip tekrar deneyin.');
        }
        // Kilit bizde: başka yedek sürmüyor → önceki yarım kalmış yedeklemenin artıkları (düz SQL, parolalı .cnf) silinir.
        self::cleanupLeftovers($dir);

        $files = $type === 'sql' ? [] : self::collectFiles($withConfig, $withLogs);
        $filesBytes = array_sum(array_column($files, 1));
        $dbBytes = $type === 'dosya' ? 0 : self::estimateDbBytes();
        // Tam yedekte SQL önce geçici dosyaya yazılır, sonra zip'e eklenir: ikisi birden diskte durur.
        // Yedekten sonra diskte en az max(1 GB, %10) boş kalmalı (veritabanı, oturum ve günlükler etkilenmesin).
        $total = function_exists('disk_total_space') ? @disk_total_space($dir) : false;
        $need = ($type === 'tam' ? $dbBytes * 2 : $dbBytes) + $filesBytes + self::reserveBytes(is_float($total) ? $total : null);
        $free = function_exists('disk_free_space') ? @disk_free_space($dir) : false;
        if (is_float($free) && $free < $need) {
            flock($lock, LOCK_UN);
            fclose($lock);
            umask($oldUmask);
            throw new \RuntimeException(sprintf('Diskte yeterli boş alan yok: yedek ve güvenlik payıyla gereken %s, boş %s. Eski yedekleri silip tekrar deneyin.', self::human($need), self::human((int) $free)));
        }

        $stamp = date('Y-m-d-Hi');
        $rand = bin2hex(random_bytes(6));
        $ext = $type === 'sql' ? (($fast && self::dumpBinary() !== null) || !function_exists('gzopen') ? 'sql' : 'sql.gz') : 'zip';
        $name = "yedek-{$type}-{$stamp}-{$rand}.{$ext}";
        $final = $dir . '/' . $name;
        $part = $dir . '/.yapim-' . $rand . '.part';
        $tmpSql = $dir . '/.yapim-' . $rand . '.sql';
        $startedAt = date('Y-m-d H:i:s');
        $t0 = microtime(true);
        $meta = [
            'name' => $name,
            'type' => $type,
            'created_at' => $startedAt,
            'by' => (string) ($opt['by'] ?? ''),
            'config_included' => $type !== 'sql' && $withConfig,
            'logs_included' => $type !== 'sql' && $withLogs,
            'git_commit' => self::gitCommit(),
            'migration' => self::migrationVersion(),
            'php' => PHP_VERSION,
        ];

        try {
            self::progress(['name' => $name, 'stage' => 'basladi', 'started_at' => $startedAt, 'done' => 0, 'total' => count($files)]);
            $dbInfo = null;
            if ($type === 'sql') {
                $dbInfo = self::dumpDatabase($part, $ext === 'sql.gz', $fast, $meta);
            } else {
                if ($type === 'tam') {
                    $dbInfo = self::dumpDatabase($tmpSql, false, $fast, $meta);
                }
                $zip = new \ZipArchive();
                if ($zip->open($part, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                    throw new \RuntimeException('Zip dosyası oluşturulamadı.');
                }
                $meta['files'] = count($files);
                $meta['files_bytes'] = $filesBytes;
                if ($dbInfo !== null) {
                    $meta['tables'] = $dbInfo['tables'];
                    $meta['rows'] = $dbInfo['rows'];
                    $meta['method'] = $dbInfo['method'];
                }
                $zip->addFromString('BILGI.txt', self::infoText($meta, $dbInfo));
                if ($type === 'tam') {
                    $zip->addFile($tmpSql, 'veritabani.sql');
                }
                $i = 0;
                foreach ($files as [$rel, $size, $abs]) {
                    $zip->addFile($abs, 'dosyalar/' . $rel);
                    $e = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
                    if (in_array($e, self::STORE_EXT, true)) {
                        $zip->setCompressionName('dosyalar/' . $rel, \ZipArchive::CM_STORE);
                    }
                    if (++$i % 500 === 0) {
                        self::progress(['name' => $name, 'stage' => 'dosyalar', 'started_at' => $startedAt, 'done' => $i, 'total' => count($files)]);
                    }
                }
                self::progress(['name' => $name, 'stage' => 'sikistirma', 'started_at' => $startedAt, 'done' => $i, 'total' => count($files)]);
                if (!$zip->close()) {
                    throw new \RuntimeException('Zip dosyası yazılamadı (disk dolu olabilir).');
                }
            }
            if ($dbInfo !== null) {
                $meta['tables'] = $dbInfo['tables'];
                $meta['rows'] = $dbInfo['rows'];
                $meta['method'] = $dbInfo['method'];
            }
            if (!@rename($part, $final)) {
                throw new \RuntimeException('Yedek dosyası kaydedilemedi.');
            }
            @chmod($final, 0600);
            $meta['size'] = (int) filesize($final);
            $meta['seconds'] = round(microtime(true) - $t0, 1);
            file_put_contents($final . '.json', json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            @chmod($final . '.json', 0600);
            return $meta;
        } catch (\Throwable $e) {
            @unlink($part);
            @unlink($final);
            throw $e;
        } finally {
            @unlink($tmpSql);
            @unlink($dir . '/.durum.json');
            flock($lock, LOCK_UN);
            fclose($lock);
            umask($oldUmask);
        }
    }

    /**
     * Dosya yedeğine girecek dosyalar: [göreli yol, boyut, mutlak yol]. Sembolik bağlar izlenmez ve alınmaz.
     * @return array<int, array{0: string, 1: int, 2: string}>
     */
    public static function collectFiles(bool $withConfig = false, bool $withLogs = false): array
    {
        $root = rtrim(str_replace('\\', '/', ROOT_PATH), '/');
        $exclude = self::EXCLUDE_DIRS;
        if (!$withLogs) {
            $exclude[] = 'storage/logs';
        }
        $backupDir = str_replace('\\', '/', self::dir());
        $it = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::CURRENT_AS_FILEINFO),
            static function (\SplFileInfo $f) use ($root, $exclude, $backupDir): bool {
                $abs = str_replace('\\', '/', $f->getPathname());
                if ($f->isLink() || $abs === $backupDir || str_starts_with($abs, $backupDir . '/')) {
                    return false;
                }
                $rel = substr($abs, strlen($root) + 1);
                foreach ($exclude as $x) {
                    if ($rel === $x || str_starts_with($rel, $x . '/')) {
                        return false;
                    }
                }
                return true;
            }
        ), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD);
        $out = [];
        foreach ($it as $f) {
            /** @var \SplFileInfo $f */
            if (!$f->isFile() || !$f->isReadable()) {
                continue;
            }
            $abs = str_replace('\\', '/', $f->getPathname());
            $rel = substr($abs, strlen($root) + 1);
            if (!$withConfig && preg_match(self::CONFIG_RE, $rel)) {
                continue;
            }
            $out[] = [$rel, (int) $f->getSize(), $f->getPathname()];
        }
        usort($out, static fn ($a, $b) => strcmp($a[0], $b[0]));
        return $out;
    }

    /** Veritabanı boyutu tahmini (bayt; information_schema). */
    public static function estimateDbBytes(): int
    {
        try {
            return (int) Database::instance()->value('SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.TABLES WHERE table_schema = DATABASE()');
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Veritabanını $target dosyasına döker.
     * @return array{tables: int, rows: int, method: string, table_rows: array<string, int>}
     */
    public static function dumpDatabase(string $target, bool $gzip = false, bool $fast = false, array $meta = []): array
    {
        if ($fast && !$gzip && self::dumpBinary() !== null) {
            try {
                return self::dumpWithBinary($target, $meta);
            } catch (\Throwable $e) {
                Logger::error('mysqldump başarısız, PHP dökümüne geçiliyor: ' . $e->getMessage());
            }
        }
        return self::dumpWithPdo($target, $gzip, $meta);
    }

    /** Ayrı, tamponsuz bağlantı (büyük tablolar bellekte tutulmadan satır satır okunur). */
    private static function connection(): \PDO
    {
        $cfg = (array) Config::get('db', []);
        $charset = 'utf8mb4';
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $cfg['host'] ?? 'localhost', (int) ($cfg['port'] ?? 3306), $cfg['name'] ?? '', $charset);
        $pdo = new \PDO($dsn, (string) ($cfg['user'] ?? ''), (string) ($cfg['pass'] ?? ''), [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
            \PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
        ]);
        $pdo->exec("SET NAMES utf8mb4, time_zone = '+00:00'");
        return $pdo;
    }

    private static function ident(string $name): string
    {
        if (!preg_match('/^[A-Za-z0-9_$]+$/', $name)) {
            throw new \RuntimeException('Beklenmeyen tablo/sütun adı.');
        }
        return '`' . $name . '`';
    }

    /** @return array{tables: int, rows: int, method: string, table_rows: array<string, int>} */
    private static function dumpWithPdo(string $target, bool $gzip, array $meta): array
    {
        $pdo = self::connection();
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

        $fh = $gzip ? gzopen($target, 'wb6') : fopen($target, 'wb');
        if ($fh === false) {
            throw new \RuntimeException('SQL dosyası açılamadı.');
        }
        $write = static function (string $s) use ($fh, $gzip): void {
            $n = $gzip ? gzwrite($fh, $s) : fwrite($fh, $s);
            if ($n === false || ($n < strlen($s))) {
                throw new \RuntimeException('SQL dosyasına yazılamadı (disk dolu olabilir).');
            }
        };

        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $server = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $list = $pdo->query('SHOW FULL TABLES')->fetchAll(\PDO::FETCH_NUM);
        $tables = $views = [];
        foreach ($list as $r) {
            if (strtoupper((string) $r[1]) === 'VIEW') {
                $views[] = (string) $r[0];
            } else {
                $tables[] = (string) $r[0];
            }
        }
        sort($tables);

        $write("-- Site Adı veritabanı yedeği (saf PHP dökümü)\n"
            . '-- Tarih: ' . date('Y-m-d H:i:s') . "\n"
            . '-- Sunucu: ' . preg_replace('/[^\w.\-]/', '', $server) . "\n"
            . '-- Veritabanı: ' . preg_replace('/[^\w\-]/', '', $dbName) . "\n"
            . '-- Sürüm: ' . ($meta['git_commit'] ?? '') . ' / migration ' . ($meta['migration'] ?? '') . "\n"
            . "-- Geri yükleme: mysql -u KULLANICI -p VERITABANI < bu-dosya.sql (ayrıntı: BILGI.txt / docs/KURULUM_VDS.md)\n\n"
            . "/*!40101 SET NAMES utf8mb4 */;\n"
            . "SET FOREIGN_KEY_CHECKS = 0;\n"
            . "SET UNIQUE_CHECKS = 0;\n"
            . "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n"
            . "SET time_zone = '+00:00';\n\n");

        $totalRows = 0;
        $tableRows = [];
        foreach ($tables as $t) {
            $q = self::ident($t);
            $create = $pdo->query('SHOW CREATE TABLE ' . $q)->fetch(\PDO::FETCH_NUM);
            $write("--\n-- Tablo: {$t}\n--\nDROP TABLE IF EXISTS {$q};\n" . $create[1] . ";\n\n");
            if (in_array($t, self::DATA_EXCLUDED_TABLES, true)) {
                $write("-- Veri yedeğe alınmadı (kişisel veri; KVKK saklama süresi): {$t}\n\n");
                $tableRows[$t] = 0;
                continue;
            }

            $cols = $pdo->query('SHOW COLUMNS FROM ' . $q)->fetchAll();
            $names = [];
            $kinds = [];
            foreach ($cols as $c) {
                $ty = strtolower((string) $c['Type']);
                if (preg_match('/\b(VIRTUAL|STORED|PERSISTENT)\b/i', (string) ($c['Extra'] ?? ''))) {
                    continue; // hesaplanan sütunlar INSERT'e yazılmaz
                }
                $names[] = self::ident((string) $c['Field']);
                $kinds[] = match (true) {
                    (bool) preg_match('/^bit\b/', $ty) => 'bit',
                    (bool) preg_match('/^(tinyint|smallint|mediumint|int|integer|bigint|decimal|numeric|float|double|real)\b/', $ty) => 'num',
                    (bool) preg_match('/(blob|binary|geometry|point|polygon|linestring)/', $ty) => 'bin',
                    default => 'str',
                };
            }
            $head = 'INSERT INTO ' . $q . ' (' . implode(', ', $names) . ") VALUES\n";
            // BIT sütunları `c`+0 ile tam sayı olarak okunur ve sayı olarak yazılır (b'…' değeri korunur)
            $select = array_map(static fn ($n, $k) => $k === 'bit' ? $n . '+0' : $n, $names, $kinds);
            $stmt = $pdo->query('SELECT ' . implode(', ', $select) . ' FROM ' . $q);
            $buf = '';
            $n = 0;
            $count = 0;
            while (($row = $stmt->fetch(\PDO::FETCH_NUM)) !== false) {
                $vals = [];
                foreach ($row as $i => $v) {
                    if ($v === null) {
                        $vals[] = 'NULL';
                    } elseif (($kinds[$i] === 'num' || $kinds[$i] === 'bit') && is_numeric($v)) {
                        $vals[] = (string) $v;
                    } elseif ($kinds[$i] === 'bin') {
                        $vals[] = $v === '' ? "''" : '0x' . bin2hex((string) $v);
                    } else {
                        $vals[] = $pdo->quote((string) $v);
                    }
                }
                $buf .= ($n === 0 ? $head : ",\n") . '(' . implode(', ', $vals) . ')';
                $n++;
                $count++;
                if ($n >= self::INSERT_ROWS || strlen($buf) >= self::INSERT_BYTES) {
                    $write($buf . ";\n");
                    $buf = '';
                    $n = 0;
                }
            }
            $stmt->closeCursor();
            if ($n > 0) {
                $write($buf . ";\n");
            }
            $write("\n");
            $tableRows[$t] = $count;
            $totalRows += $count;
        }
        // Tetikleyiciler (DEFINER'sız; gövdedeki ; için mysqldump gibi DELIMITER ;;)
        $triggers = 0;
        foreach ($pdo->query('SHOW TRIGGERS')->fetchAll() as $tr) {
            $tn = self::ident((string) $tr['Trigger']);
            $row = $pdo->query('SHOW CREATE TRIGGER ' . $tn)->fetch();
            $sql = (string) preg_replace('/\sDEFINER=`[^`]*`@`[^`]*`/', '', (string) ($row['SQL Original Statement'] ?? ''));
            if ($sql === '') {
                continue;
            }
            $write("DROP TRIGGER IF EXISTS {$tn};\nDELIMITER ;;\n{$sql};;\nDELIMITER ;\n\n");
            $triggers++;
        }
        // Görünümler: başka görünüme dayanan görünüm, dayandığından sonra yazılır (basit bağımlılık sıralaması)
        $defs = [];
        foreach ($views as $v) {
            $create = $pdo->query('SHOW CREATE VIEW ' . self::ident($v))->fetch(\PDO::FETCH_NUM);
            $defs[$v] = (string) preg_replace('/\sDEFINER=`[^`]*`@`[^`]*`/', '', (string) $create[1]);
        }
        $done = [];
        while (count($done) < count($defs)) {
            $progress = false;
            foreach ($defs as $v => $sql) {
                if (isset($done[$v])) {
                    continue;
                }
                $deps = array_filter(array_keys($defs), static fn ($o) => $o !== $v && !isset($done[$o]) && str_contains($sql, '`' . $o . '`'));
                if ($deps) {
                    continue;
                }
                $q = self::ident($v);
                $write("DROP VIEW IF EXISTS {$q};\n{$sql};\n\n");
                $done[$v] = true;
                $progress = true;
            }
            if (!$progress) { // döngüsel ya da çözülemeyen bağımlılık: kalanlar olduğu sırayla
                foreach ($defs as $v => $sql) {
                    if (!isset($done[$v])) {
                        $write('DROP VIEW IF EXISTS ' . self::ident($v) . ";\n{$sql};\n\n");
                        $done[$v] = true;
                    }
                }
            }
        }
        $write("SET FOREIGN_KEY_CHECKS = 1;\nSET UNIQUE_CHECKS = 1;\n-- Döküm tamamlandı.\n");
        $gzip ? gzclose($fh) : fclose($fh);
        $pdo->exec('COMMIT');
        return ['tables' => count($tables), 'rows' => $totalRows, 'method' => 'php', 'table_rows' => $tableRows, 'views' => count($views), 'triggers' => $triggers];
    }

    /** mysqldump/mariadb-dump ile döküm (hızlı yol). Parola geçici 0600 dosyada; komut satırında görünmez. */
    private static function dumpWithBinary(string $target, array $meta): array
    {
        $bin = (string) self::dumpBinary();
        $cfg = (array) Config::get('db', []);
        $cnf = dirname($target) . '/.my-' . bin2hex(random_bytes(6)) . '.cnf';
        $esc = static fn (string $v): string => '"' . addcslashes($v, "\\\"") . '"';
        $old = umask(0077);
        file_put_contents($cnf, "[client]\nuser=" . $esc((string) ($cfg['user'] ?? '')) . "\npassword=" . $esc((string) ($cfg['pass'] ?? ''))
            . "\nhost=" . $esc((string) ($cfg['host'] ?? 'localhost')) . "\nport=" . (int) ($cfg['port'] ?? 3306) . "\n");
        umask($old);
        @chmod($cnf, 0600);
        $dbAdi = (string) ($cfg['name'] ?? '');
        $haric = array_values(array_filter(self::DATA_EXCLUDED_TABLES, static fn (string $t): bool => (bool) Database::instance()->value(
            "SELECT 1 FROM information_schema.TABLES WHERE table_schema = DATABASE() AND table_name = ? AND table_type = 'BASE TABLE'", [$t])));
        $sema = $target . '.sema';
        try {
            $ortak = escapeshellarg($bin) . ' --defaults-extra-file=' . escapeshellarg($cnf)
                . ' --single-transaction --quick --hex-blob --no-tablespaces --skip-lock-tables --default-character-set=utf8mb4 --add-drop-table';
            $cmd = $ortak . implode('', array_map(static fn (string $t): string => ' --ignore-table=' . escapeshellarg($dbAdi . '.' . $t), $haric))
                . ' --result-file=' . escapeshellarg($target) . ' ' . escapeshellarg($dbAdi) . ' 2>&1';
            $out = [];
            $code = 1;
            exec($cmd, $out, $code);
            if ($code !== 0 || !is_file($target) || filesize($target) === 0) {
                // Çıktıda parola olmaz (dosyadan okunur); yine de ilk satırı kısaltarak kaydet.
                throw new \RuntimeException('mysqldump çıkış kodu ' . $code . ': ' . mb_substr((string) ($out[0] ?? ''), 0, 200));
            }
            if ($haric) {
                // Kişisel veri tabloları: yalnız şema (veri KVKK saklama süresi gereği yedeğe girmez)
                $cmd = $ortak . ' --no-data --result-file=' . escapeshellarg($sema) . ' ' . escapeshellarg($dbAdi)
                    . implode('', array_map(static fn (string $t): string => ' ' . escapeshellarg($t), $haric)) . ' 2>&1';
                $out = [];
                exec($cmd, $out, $code);
                if ($code !== 0 || !is_file($sema)) {
                    throw new \RuntimeException('mysqldump (şema) çıkış kodu ' . $code . ': ' . mb_substr((string) ($out[0] ?? ''), 0, 200));
                }
                file_put_contents($target, "\n-- Veri yedeğe alınmadı (kişisel veri; KVKK saklama süresi): " . implode(', ', $haric) . "\n"
                    . (string) file_get_contents($sema), FILE_APPEND);
            }
        } finally {
            @unlink($cnf);
            @unlink($sema);
        }
        $tableRows = [];
        foreach (Database::instance()->fetchAll("SELECT table_name AS t FROM information_schema.TABLES WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name") as $r) {
            $tableRows[(string) $r['t']] = in_array((string) $r['t'], self::DATA_EXCLUDED_TABLES, true) ? 0
                : (int) Database::instance()->value('SELECT COUNT(*) FROM ' . self::ident((string) $r['t']));
        }
        return ['tables' => count($tableRows), 'rows' => array_sum($tableRows), 'method' => 'mysqldump', 'table_rows' => $tableRows];
    }

    /** BILGI.txt: tarih, sürüm, içerik listesi, elle geri yükleme adımları. Gizli değer içermez. */
    public static function infoText(array $meta, ?array $db): string
    {
        $tur = self::TYPES[$meta['type']] ?? $meta['type'];
        $t = "SİTE ADI — SUNUCU YEDEĞİ\n=========================\n\n"
            . 'Dosya         : ' . $meta['name'] . "\n"
            . 'Tür           : ' . $tur . "\n"
            . 'Tarih         : ' . $meta['created_at'] . " (Europe/Istanbul)\n"
            . 'Alan yönetici : ' . ($meta['by'] !== '' ? $meta['by'] : '—') . "\n"
            . 'Sürüm (git)   : ' . ($meta['git_commit'] ?: 'bilinmiyor') . "\n"
            . 'Migration     : ' . ($meta['migration'] ?: 'bilinmiyor') . "\n"
            . 'PHP           : ' . $meta['php'] . "\n\n"
            . "İÇERİK\n------\n";
        if ($db !== null) {
            $t .= '- veritabani.sql : ' . $db['tables'] . ' tablo, ' . $db['rows'] . ' satır'
                . (isset($db['views']) ? ', ' . $db['views'] . ' görünüm, ' . $db['triggers'] . ' tetikleyici' : '')
                . ' (yöntem: ' . $db['method'] . "; saklı yordam/olay alınmaz)\n";
            $t .= '  Yalnız şema    : ' . implode(', ', self::DATA_EXCLUDED_TABLES) . " (ziyaretçi ayrıntısı, ziyaret özetleri; KVKK saklama süresi)\n";
            foreach ($db['table_rows'] as $name => $n) {
                $t .= sprintf("    %-32s %d satır\n", $name, $n);
            }
        }
        if (isset($meta['files'])) {
            $t .= '- dosyalar/      : ' . $meta['files'] . ' dosya, ' . self::human((int) $meta['files_bytes']) . " (proje kökü)\n";
            $t .= '  Hariç          : storage/backups, storage/cache, storage/sessions, storage/ziyaretci, .git, node_modules, dist'
                . (empty($meta['logs_included']) ? ', storage/logs' : '') . "\n";
            $t .= '  Yapılandırma   : ' . (!empty($meta['config_included'])
                ? "app/config/config.php DAHİL — veritabanı parolası ve app_key içerir; bu dosyayı güvenli saklayın!\n"
                : "app/config/config.php HARİÇ (geri yüklemede yeniden oluşturun ya da eski sunucudan kopyalayın)\n");
        }
        $t .= "\nGİZLİLİK\n--------\n"
            . "Her veritabanı yedeği yönetici parola özetlerini ve kişisel veri (KVKK: talep e-postaları, IP adresleri vb.) içerir.\n"
            . "Yapılandırma dahil edilmişse veritabanı parolası ve app_key de vardır; app_key ile şifrelenmiş sırlar (ör. iki adımlı\n"
            . "doğrulama anahtarları) çözülebilir. Yedeği yalnız güvenli, erişimi kısıtlı bir yerde saklayın.\n";
        $t .= "\nELLE GERİ YÜKLEME (panelde geri yükleme yoktur)\n-----------------------------------------------\n"
            . "1. Siteyi bakıma alın / web sunucusunu durdurun; mevcut durumun ayrıca bir yedeğini alın.\n"
            . "2. Dosyalar: zip'i açın, dosyalar/ klasörünün İÇERİĞİNİ proje köküne kopyalayın\n"
            . "   (ör. rsync -a dosyalar/ /var/www/site/). config.php yedekte yoksa sunucudaki mevcut dosyayı koruyun.\n"
            . "   Ardından storage/cache, storage/sessions, storage/logs, storage/backups klasörlerini oluşturun;\n"
            . "   sahibi web kullanıcısı (ör. www-data) olsun: chown -R www-data: storage uploads\n"
            . "3. Veritabanı: boş (ya da üzerine yazılacak) veritabanına aktarın:\n"
            . "     mysql -u KULLANICI -p VERITABANI < veritabani.sql\n"
            . "   (.sql.gz ise: gunzip -c yedek.sql.gz | mysql -u KULLANICI -p VERITABANI)\n"
            . "   cPanel'de phpMyAdmin → İçe aktar da kullanılabilir. Döküm tabloları DROP TABLE IF EXISTS ile yeniden kurar.\n"
            . "4. Kod yedekteki migration'dan yeniyse yönetim paneli → Kod ile eşitle → Veritabanı güncellemesi.\n"
            . "5. Önbelleği temizleyin (Site Ayarları → Önbelleği temizle) ve siteyi kontrol edin.\n";
        return $t;
    }

    public static function gitCommit(): string
    {
        $git = ROOT_PATH . '/.git';
        $head = @file_get_contents($git . '/HEAD');
        if ($head === false) {
            return '';
        }
        $head = trim($head);
        if (!str_starts_with($head, 'ref: ')) {
            return substr($head, 0, 12);
        }
        $ref = substr($head, 5);
        if (!preg_match('#^refs/[A-Za-z0-9._/\-]+$#', $ref)) {
            return '';
        }
        $sha = @file_get_contents($git . '/' . $ref);
        if ($sha === false && is_file($git . '/packed-refs')) {
            foreach (file($git . '/packed-refs') ?: [] as $l) {
                if (str_ends_with(rtrim($l), ' ' . $ref)) {
                    $sha = strtok($l, ' ');
                    break;
                }
            }
        }
        $branch = basename($ref);
        return $sha ? substr(trim((string) $sha), 0, 12) . ' (' . $branch . ')' : '';
    }

    public static function migrationVersion(): string
    {
        try {
            return Migrator::currentVersion();
        } catch (\Throwable) {
            return '';
        }
    }

    public static function human(int $bytes): string
    {
        $u = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $v = (float) $bytes;
        while ($v >= 1024 && $i < count($u) - 1) {
            $v /= 1024;
            $i++;
        }
        return ($i === 0 ? (string) $bytes : number_format($v, 1, ',', '.')) . ' ' . $u[$i];
    }

    private static function progress(array $s): void
    {
        $s['updated_at'] = date('Y-m-d H:i:s');
        @file_put_contents(self::dir() . '/.durum.json', json_encode($s, JSON_UNESCAPED_UNICODE));
    }
}
