<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Web kurulum sihirbazının (/kurulum) mantığı: ön kontroller, kurulum anahtarı, SQL bölme ve içe aktarma,
 * config.php üretimi, cron satırı. İstek/yanıt işi App\Controllers\KurulumController'dadır.
 *
 * Kurulum anahtarı dev/paket.php tarafından her pakete ayrı üretilir; zip içinde yalnız parola özeti bulunur
 * (app/config/install.lock.php). Sihirbaz yalnız app/config/config.php YOKKEN çalışır; config yazılınca kalıcı kapanır.
 */
final class Installer
{
    /** Okunaklı alfabe: 0/O, 1/I/L karışmasın. */
    public const KEY_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** Yönetim paneli adresi olarak kullanılamayacak yollar (sitenin kendi adresleri ve klasörleri). */
    private const RESERVED_PATHS = ['araclar', 'kategori', 'gom', 'kurulum', 'arama', 'hata-bildir', 'kurum-numaralari',
        'beyanname-takvimi', 'assets', 'app', 'storage', 'uploads', 'database', 'docs', 'dev', 'index', 'sitemap', 'robots'];

    public static function lockPath(): string
    {
        return APP_PATH . '/config/install.lock.php';
    }

    public static function configPath(): string
    {
        return APP_PATH . '/config/config.php';
    }

    public static function sqlPath(): string
    {
        return ROOT_PATH . '/database/database.sql';
    }

    // ---------------------------------------------------------------- Kurulum anahtarı

    /** 4×4 okunaklı anahtar: ABCD-EFGH-JKMN-PQRS (≈ 79 bit). */
    public static function generateKey(): string
    {
        $a = self::KEY_ALPHABET;
        $parts = [];
        for ($p = 0; $p < 4; $p++) {
            $s = '';
            for ($i = 0; $i < 4; $i++) {
                $s .= $a[random_int(0, strlen($a) - 1)];
            }
            $parts[] = $s;
        }
        return implode('-', $parts);
    }

    /** Boşluk/tire/küçük harf farkı önemsiz: "abcd efgh..." da kabul edilir. */
    public static function normalizeKey(string $key): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper($key));
    }

    /** install.lock.php içeriği (yalnız özet; düz anahtar dosyada yok). */
    public static function lockFileContent(string $key, string $package = ''): string
    {
        $data = [
            'key_hash' => password_hash(self::normalizeKey($key), PASSWORD_DEFAULT),
            'package'  => $package,
            'created'  => date('Y-m-d H:i'),
        ];
        return "<?php\n// Web kurulum sihirbazı (/kurulum) anahtarının özeti. dev/paket.php üretir; kurulum bitince silinir.\n"
            . "// Bu dosya kurulu bir sitede bulunursa zararsızdır (config.php varken sihirbaz kapalıdır).\n"
            . 'return ' . var_export($data, true) . ";\n";
    }

    /** @return array{key_hash: string, package: string, created: string}|null */
    public static function readLock(): ?array
    {
        $f = self::lockPath();
        if (!is_file($f)) {
            return null;
        }
        $d = include $f;
        return is_array($d) && is_string($d['key_hash'] ?? null) && $d['key_hash'] !== '' && empty($d['used'])
            ? ['key_hash' => $d['key_hash'], 'package' => (string) ($d['package'] ?? ''), 'created' => (string) ($d['created'] ?? '')]
            : null;
    }

    public static function verifyKey(string $input): bool
    {
        $lock = self::readLock();
        $key = self::normalizeKey($input);
        return $lock !== null && strlen($key) === 16 && password_verify($key, $lock['key_hash']);
    }

    /** Kurulum bitince anahtar dosyası silinir; silinemezse geçersiz kılınır. */
    public static function consumeLock(): void
    {
        $f = self::lockPath();
        if (is_file($f) && !@unlink($f)) {
            @file_put_contents($f, "<?php\nreturn ['used' => true];\n");
        }
    }

    // ---------------------------------------------------------------- Ön kontroller

    /**
     * @return list<array{id: string, label: string, status: string, value: string, help: string}>
     *         status: ok | warn (kurulum yapılabilir) | fail (kurulum engellenir) | js (tarayıcıda denetlenir)
     */
    public static function checks(bool $rewriteKnownOk): array
    {
        $out = [];
        $add = static function (string $id, string $label, string $status, string $value, string $help = '') use (&$out): void {
            $out[] = compact('id', 'label', 'status', 'value', 'help');
        };
        $add('php', 'PHP sürümü', PHP_VERSION_ID >= 80100 ? 'ok' : 'fail', PHP_VERSION,
            'cPanel → "MultiPHP Yöneticisi" (bazı sunucularda "PHP Sürümünü Seç") ekranında alan adınız için PHP 8.1 veya üzerini (8.2/8.3 önerilir) seçin.');

        $extHelp = 'cPanel → "PHP Sürümünü Seç" → "Uzantılar" sekmesinden %s kutusunu işaretleyin (MultiPHP kullanan sunucularda hosting desteğinden isteyin).';
        $exts = [
            'pdo_mysql' => ['fail', 'MySQL bağlantısı'],
            'mbstring'  => ['fail', 'Türkçe metin işlemleri'],
            'openssl'   => ['fail', 'şifreleme ve güvenli bağlantılar'],
            'json'      => ['fail', 'veri biçimi'],
            'curl'      => ['warn', 'e-Arşiv ve dış servis bağlantıları'],
            'fileinfo'  => ['warn', 'görsel yükleme denetimi'],
            'intl'      => ['warn', 'yerel biçimlendirme'],
            'sodium'    => ['warn', 'ek şifreleme (isteğe bağlı)'],
        ];
        foreach ($exts as $ext => [$level, $why]) {
            $ok = extension_loaded($ext);
            $add('ext_' . $ext, 'PHP eklentisi: ' . $ext, $ok ? 'ok' : $level, $ok ? 'yüklü' : 'yok (' . $why . ')', sprintf($extHelp, $ext));
        }

        $dirs = [
            'app/config'       => ['warn', 'Yazılamazsa config.php içeriği ekranda gösterilir, dosyayı elle oluşturursunuz.'],
            'storage'          => ['fail', ''],
            'storage/cache'    => ['fail', ''],
            'storage/logs'     => ['fail', ''],
            'storage/sessions' => ['fail', ''],
            'uploads'          => ['warn', 'Görsel yükleme çalışmaz.'],
        ];
        foreach ($dirs as $d => [$level, $note]) {
            $full = ROOT_PATH . '/' . $d;
            if (!is_dir($full)) {
                @mkdir($full, 0755, true);
            }
            $ok = is_dir($full) && is_writable($full);
            $add('dir_' . $d, 'Yazılabilir klasör: ' . $d . '/', $ok ? 'ok' : $level, $ok ? 'yazılabilir' : (is_dir($full) ? 'yazılamıyor' : 'yok'),
                'cPanel → Dosya Yöneticisi → ' . $d . ' klasörüne sağ tıklayın → "İzinleri Değiştir" → 755 yapın (çalışmazsa 775). ' . $note);
        }

        $sql = self::sqlPath();
        $add('sql', 'Veritabanı dosyası (database/database.sql)', is_file($sql) && filesize($sql) > 1000 ? 'ok' : 'fail',
            is_file($sql) ? number_format((int) filesize($sql) / 1048576, 1, ',', '.') . ' MB' : 'yok',
            'Zip dosyasını yeniden yükleyip açın; database/ klasörü eksiksiz olmalı.');
        $lock = self::readLock();
        $add('lock', 'Kurulum anahtarı dosyası', $lock !== null ? 'ok' : 'fail', $lock !== null ? 'paket ' . ($lock['package'] ?: $lock['created']) : 'yok',
            'app/config/install.lock.php bulunamadı. Bu dosya kurulum paketiyle (zip) gelir; paketi yeniden yükleyip açın.');
        $add('htaccess', 'Kök .htaccess dosyası', is_file(ROOT_PATH . '/.htaccess') ? 'ok' : 'fail', is_file(ROOT_PATH . '/.htaccess') ? 'var' : 'yok',
            'Dosya Yöneticisi → sağ üstte "Ayarlar" → "Gizli dosyaları göster" işaretleyin; .htaccess görünmüyorsa zip\'i yeniden açın.');

        $https = Request::isHttps();
        $host = strtolower((string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST));
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
        $add('https', 'Güvenli bağlantı (HTTPS)', $https || $local ? 'ok' : 'warn', $https ? 'açık' : ($local ? 'yerel' : 'kapalı'),
            'cPanel → "SSL/TLS Durumu" → alan adınızı seçip "AutoSSL Çalıştır". Sertifika kurulunca https:// ile açın. '
            . 'Site Cloudflare arkasındaysa formda "Cloudflare arkasında" kutusunu işaretleyin.');

        $add('rewrite', 'Temiz adresler (mod_rewrite / .htaccess)', $rewriteKnownOk ? 'ok' : 'js', $rewriteKnownOk ? 'çalışıyor' : 'denetleniyor…',
            'Sunucuda mod_rewrite kapalı ya da .htaccess okunmuyor. Hosting desteğinden "mod_rewrite ve AllowOverride All" açılmasını isteyin.');
        $add('protect', 'Korumalı klasörler dışarıya kapalı', 'js', 'denetleniyor…',
            'app/ ve database/ klasörleri tarayıcıdan okunabiliyor. Bu klasörlerdeki .htaccess dosyaları eksik olabilir (zip\'i yeniden açın) '
            . 'ya da sunucu .htaccess okumuyor (hosting desteğine danışın). Bu düzelmeden siteyi yayına almayın.');
        return $out;
    }

    public static function hasBlocking(array $checks): bool
    {
        foreach ($checks as $c) {
            if ($c['status'] === 'fail') {
                return true;
            }
        }
        return false;
    }

    // ---------------------------------------------------------------- SQL

    /**
     * SQL betiğini ifadelere böler. Tek/çift tırnak ve ters tırnak içindeki ';' ve yorum işaretleri bölmez;
     * '' (ikilenmiş tırnak) kaçışı desteklenir. $backslashEscapes=false iken (database.sql NO_BACKSLASH_ESCAPES kullanır)
     * ters eğik çizgi sıradan karakterdir. "-- ", "#" ve "/* *\/" yorumları atılır. Sondaki ';' ifadeye dahil edilmez.
     *
     * @return list<string>
     */
    public static function splitSql(string $sql, bool $backslashEscapes = false): array
    {
        if (str_starts_with($sql, "\xEF\xBB\xBF")) {
            $sql = substr($sql, 3);
        }
        $out = [];
        $cur = '';
        $len = strlen($sql);
        $i = 0;
        while ($i < $len) {
            $n = strcspn($sql, "'\"`-#/;", $i);
            if ($n > 0) {
                $cur .= substr($sql, $i, $n);
                $i += $n;
                continue;
            }
            $c = $sql[$i];
            if ($c === "'" || $c === '"' || $c === '`') {
                $j = $i + 1;
                while (true) {
                    if ($j >= $len) {
                        throw new RuntimeException('SQL dosyasında kapanmamış tırnak (konum ' . $i . ').');
                    }
                    $ch = $sql[$j];
                    if ($backslashEscapes && $c !== '`' && $ch === '\\') {
                        $j += 2;
                        continue;
                    }
                    if ($ch === $c) {
                        if ($j + 1 < $len && $sql[$j + 1] === $c) {
                            $j += 2; // '' kaçışı
                            continue;
                        }
                        break;
                    }
                    $next = strcspn($sql, $backslashEscapes ? $c . '\\' : $c, $j);
                    $j += max(1, $next);
                }
                $cur .= substr($sql, $i, $j - $i + 1);
                $i = $j + 1;
                continue;
            }
            if ($c === '-' && ($sql[$i + 1] ?? '') === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                $e = strpos($sql, "\n", $i);
                $i = $e === false ? $len : $e + 1;
                $cur .= "\n";
                continue;
            }
            if ($c === '#') {
                $e = strpos($sql, "\n", $i);
                $i = $e === false ? $len : $e + 1;
                $cur .= "\n";
                continue;
            }
            if ($c === '/' && ($sql[$i + 1] ?? '') === '*') {
                $e = strpos($sql, '*/', $i + 2);
                if ($e === false) {
                    throw new RuntimeException('SQL dosyasında kapanmamış yorum (konum ' . $i . ').');
                }
                $i = $e + 2;
                $cur .= ' ';
                continue;
            }
            if ($c === ';') {
                $t = trim($cur);
                if ($t !== '') {
                    $out[] = $t;
                }
                $cur = '';
                $i++;
                continue;
            }
            $cur .= $c; // tek başına '-' veya '/'
            $i++;
        }
        $t = trim($cur);
        if ($t !== '') {
            $out[] = $t;
        }
        return $out;
    }

    /** @return list<string> CREATE TABLE ifadelerindeki tablo adları */
    public static function createdTables(array $statements): array
    {
        $names = [];
        foreach ($statements as $s) {
            if (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $s, $m)) {
                $names[] = $m[1];
            }
        }
        return $names;
    }

    // ---------------------------------------------------------------- Veritabanı

    /**
     * @param array{host: string, port: int, name: string, user: string, pass: string} $db
     * @throws RuntimeException kullanıcıya gösterilebilir Türkçe mesajla
     */
    public static function connect(array $db): PDO
    {
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Sunucuda pdo_mysql eklentisi yok. cPanel → "PHP Sürümünü Seç" → Uzantılar bölümünden açın.');
        }
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']);
        try {
            $pdo = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 10,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(self::dbErrorMessage($e, $db));
        }
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_turkish_ci, time_zone = '+03:00'");
        return $pdo;
    }

    /** PDO bağlantı hatasını anlaşılır Türkçe mesaja çevirir (parola asla mesaja girmez). */
    public static function dbErrorMessage(PDOException $e, array $db): string
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        if ($code === 0 && preg_match('/\[(\d{4})\]/', $e->getMessage(), $m)) {
            $code = (int) $m[1];
        }
        $user = e($db['user'] ?? '');
        $name = e($db['name'] ?? '');
        return match (true) {
            $code === 1045 => "Veritabanı kullanıcı adı ya da parolası yanlış (kullanıcı: <b>{$user}</b>). cPanel'de kullanıcı adı önekle birlikte yazılır "
                . '(ör. <code>hesapadi_dbkullanici</code>). Parolayı unuttuysanız cPanel → "MySQL Veritabanları" → "Geçerli Kullanıcılar" → "Parolayı Değiştir".',
            // MySQL/MariaDB, kullanıcının yetkisi olmayan bir adı (yazım hatası dahil) 1049 yerine 1044 ile reddeder; iki olasılık da söylenir.
            $code === 1044 || $code === 1142 => "Kullanıcı <b>{$user}</b>, <b>{$name}</b> veritabanına erişemiyor. İki olasılık var: (1) veritabanı adı yanlış yazıldı — "
                . 'adı önekle birlikte cPanel → "MySQL Veritabanları" → "Geçerli Veritabanları" listesinden aynen kopyalayın; (2) kullanıcı veritabanına eklenmedi — '
                . 'aynı ekranda "Veritabanına Kullanıcı Ekle" bölümünden kullanıcıyı ve veritabanını seçip "Ekle" deyin, sonraki ekranda "TÜM AYRICALIKLAR" kutusunu işaretleyip kaydedin.',
            $code === 1049 => "<b>{$name}</b> adında bir veritabanı bulunamadı. Adı önekle birlikte tam yazın (ör. <code>hesapadi_muhasebe</code>); "
                . 'cPanel → "MySQL Veritabanları" → "Geçerli Veritabanları" listesinden kopyalayabilirsiniz.',
            in_array($code, [2002, 2003, 2005, 2006, 2013], true) => 'Veritabanı sunucusuna bağlanılamadı. cPanel hostinglerde sunucu adı neredeyse her zaman '
                . '<code>localhost</code> olur; farklıysa hosting firmanızın bildirdiği adı yazın.',
            str_contains($e->getMessage(), 'could not find driver') => 'Sunucuda pdo_mysql eklentisi yok. cPanel → "PHP Sürümünü Seç" → Uzantılar bölümünden açın.',
            default => 'Veritabanına bağlanılamadı (hata kodu ' . ($code ?: e((string) $e->getCode())) . '). Bilgileri kontrol edip tekrar deneyin.',
        };
    }

    /**
     * İçe aktarmadan ÖNCE kullanıcının uygulamanın ihtiyaç duyduğu yetkileri deneme tablosuyla sınar (SHOW GRANTS rol ve
     * joker karakterlerle güvenilir okunamaz). Eksik yetki içe aktarma sonrasında (ör. UPDATE yoksa ayar kaydında) ya da
     * ileride veritabanı güncellemesinde (ALTER/INDEX) fark edilirse yarım kurulum kalırdı.
     *
     * @return list<string> eksik yetkiler (boşsa tamam)
     */
    public static function missingPrivileges(PDO $pdo): array
    {
        $t = 'ma_kurulum_yetki_' . bin2hex(random_bytes(3));
        $steps = [
            'CREATE' => "CREATE TABLE `{$t}` (id INT NOT NULL PRIMARY KEY, a VARCHAR(10) NOT NULL DEFAULT '') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci",
            'INSERT' => "INSERT INTO `{$t}` (id, a) VALUES (1, 'ş')",
            'SELECT' => "SELECT COUNT(*) FROM `{$t}`",
            'UPDATE' => "UPDATE `{$t}` SET a = 'ğ' WHERE id = 1",
            'DELETE' => "DELETE FROM `{$t}` WHERE id = 1",
            'ALTER'  => "ALTER TABLE `{$t}` ADD COLUMN b INT NULL",
            'INDEX'  => "CREATE INDEX ix_{$t} ON `{$t}` (a)",
            'DROP'   => "DROP TABLE `{$t}`",
        ];
        $missing = [];
        foreach ($steps as $priv => $sql) {
            try {
                $st = $pdo->query($sql);
                if ($st !== false) {
                    $st->closeCursor();
                }
            } catch (PDOException $e) {
                if ($priv === 'CREATE') {
                    return array_keys($steps); // tablo yoksa diğerleri sınanamaz
                }
                $missing[] = $priv;
            }
        }
        if (in_array('DROP', $missing, true)) {
            try {
                $pdo->exec("DELETE FROM `{$t}`"); // silinemeyen deneme tablosu boş kalsın
            } catch (\Throwable) {
            }
        }
        return $missing;
    }

    /** @return list<string> */
    public static function existingTables(PDO $pdo): array
    {
        return array_map('strval', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Bellek sınırını en az $bytes yapar; daha yüksek (ya da sınırsız) sınırı DÜŞÜRMEZ. */
    private static function raiseMemoryLimit(int $bytes): void
    {
        $cur = trim((string) ini_get('memory_limit'));
        if ($cur === '-1') {
            return;
        }
        $n = (int) $cur;
        $n *= match (strtolower(substr($cur, -1))) { 'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1 };
        if ($n < $bytes) {
            @ini_set('memory_limit', (string) $bytes);
        }
    }

    /**
     * database.sql ifadelerini sırayla çalıştırır. INSERT'ler tek transaction içindedir (MySQL'de CREATE TABLE örtük
     * commit yaptığından şema işlemleri transaction dışıdır). Hata olursa veri geri alınır ve bu çalıştırmada oluşturulan
     * tablolar silinir; böylece boş veritabanıyla yeniden denenebilir.
     *
     * @param list<string> $statements
     * @return array{statements: int, tables: int, inserts: int}
     */
    public static function import(PDO $pdo, array $statements): array
    {
        @set_time_limit(600);
        self::raiseMemoryLimit(256 * 1024 * 1024);
        $created = [];
        $inTx = false;
        $inserts = 0;
        $n = 0;
        try {
            foreach ($statements as $n => $s) {
                $isInsert = (bool) preg_match('/^INSERT\s/i', $s);
                if ($isInsert && !$inTx) {
                    $pdo->beginTransaction();
                    $inTx = true;
                } elseif (!$isInsert && $inTx) {
                    $pdo->commit();
                    $inTx = false;
                }
                $pdo->exec($s);
                if ($isInsert) {
                    $inserts++;
                } elseif (preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $s, $m)) {
                    $created[] = $m[1];
                }
            }
            if ($inTx) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                foreach (array_reverse($created) as $t) {
                    $pdo->exec('DROP TABLE IF EXISTS `' . $t . '`');
                }
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            } catch (\Throwable) {
                // temizlik başarısızsa kullanıcı mesajı yine verilir
            }
            $detail = $e instanceof PDOException ? (string) ($e->errorInfo[2] ?? $e->getMessage()) : $e->getMessage();
            throw new RuntimeException('Veritabanı içe aktarılırken hata oluştu (ifade ' . ($n + 1) . '/' . count($statements) . ': '
                . e(mb_substr(preg_replace('/\s+/', ' ', $statements[$n] ?? '') ?? '', 0, 70)) . '…). Sunucu yanıtı: ' . e(mb_substr($detail, 0, 200))
                . '. Oluşturulan tablolar geri silindi; sorunu giderip tekrar deneyebilirsiniz.');
        }
        return ['statements' => count($statements), 'tables' => count($created), 'inserts' => $inserts];
    }

    // ---------------------------------------------------------------- Doğrulama yardımcıları

    public static function validateAdminPath(string $p): ?string
    {
        if (!preg_match('/^[a-z0-9][a-z0-9-]{2,39}$/', $p)) {
            return 'Yönetim paneli adresi 3–40 karakter olmalı; yalnız küçük harf (Türkçe karakter olmadan), rakam ve tire içerebilir.';
        }
        $reserved = array_merge(self::RESERVED_PATHS, array_keys(\App\Controllers\PageController::SECTIONS));
        if (in_array($p, $reserved, true)) {
            return '"' . $p . '" sitenin kendi adreslerinden biri; yönetim paneli için başka bir ad seçin.';
        }
        return null;
    }

    /** @return array{0: ?string, 1: string} [hata, temizlenmiş adres] */
    public static function normalizeBaseUrl(string $url): array
    {
        $url = rtrim(trim($url), '/');
        $p = parse_url($url);
        if ($url === '' || $p === false || !isset($p['scheme'], $p['host']) || !in_array(strtolower($p['scheme']), ['http', 'https'], true)
            || isset($p['query']) || isset($p['fragment']) || isset($p['user'])) {
            return ['Site adresi geçersiz. Örnek: https://www.alanadiniz.com', $url];
        }
        $host = strtolower($p['host']);
        $local = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
        if (strtolower($p['scheme']) !== 'https' && !$local) {
            return ['Site adresi https:// ile başlamalı. SSL sertifikası yoksa önce cPanel → "SSL/TLS Durumu" → "AutoSSL Çalıştır" adımını yapın.', $url];
        }
        $clean = strtolower($p['scheme']) . '://' . $host . (isset($p['port']) ? ':' . $p['port'] : '') . rtrim($p['path'] ?? '', '/');
        return [null, $clean];
    }

    // ---------------------------------------------------------------- config.php

    /**
     * config.sample.php metnindeki değerleri değiştirerek config.php üretir (açıklama satırları korunur).
     * Sonuç eval ile geri okunup beklenen değerlerle karşılaştırılır; tutmazsa açıklamasız var_export biçimine düşülür.
     *
     * @param array{env: string, base_url: string, allowed_hosts: list<string>, trust_proxy: bool, trusted_proxies?: list<string>, app_key: string,
     *              install_key: string, admin_path: string, db: array{host: string, port: int, name: string, user: string, pass: string}} $v
     */
    public static function renderConfig(array $v): string
    {
        $sampleFile = APP_PATH . '/config/config.sample.php';
        $sample = (string) file_get_contents($sampleFile);
        $base = (array) (include $sampleFile);
        $expected = array_replace_recursive($base, $v);
        $expected['allowed_hosts'] = $v['allowed_hosts'];
        $v['trusted_proxies'] = array_values(array_map('strval', (array) ($v['trusted_proxies'] ?? [])));
        $expected['trusted_proxies'] = $v['trusted_proxies'];

        $lit = static fn (mixed $x): string => is_array($x)
            ? '[' . implode(', ', array_map(static fn ($s) => var_export((string) $s, true), $x)) . ']'
            : var_export($x, true);
        $valueRe = "(?:'(?:[^'\\\\]|\\\\.)*'|\\[[^\\]]*\\]|true|false|-?\\d+)";
        $set = static function (string $text, string $key, mixed $val) use ($lit, $valueRe): string {
            return (string) preg_replace_callback("/('" . preg_quote($key, '/') . "'\\s*=>\\s*)" . $valueRe . '/',
                static fn ($m) => $m[1] . $lit($val), $text, 1);
        };

        $text = $sample;
        $dbPos = strpos($text, "'db' =>");
        $sessPos = strpos($text, "'session' =>");
        if ($dbPos !== false && $sessPos !== false && $sessPos > $dbPos) {
            $head = substr($text, 0, $dbPos);
            $dbPart = substr($text, $dbPos, $sessPos - $dbPos);
            $tail = substr($text, $sessPos);
            foreach (['env', 'base_url', 'allowed_hosts', 'trust_proxy', 'trusted_proxies', 'app_key', 'install_key'] as $k) {
                $head = $set($head, $k, $v[$k]);
            }
            $dbPart = $set($dbPart, 'driver', 'mysql');
            foreach (['host', 'port', 'name', 'user', 'pass'] as $k) {
                $dbPart = $set($dbPart, $k, $v['db'][$k]);
            }
            $tail = $set($tail, 'admin_path', $v['admin_path']);
            $text = $head . $dbPart . $tail;
            $text = (string) preg_replace('#^/\*\*.*?\*/\s*#ms', '', preg_replace('/^<\?php\s*/', '', $text, 1) ?? '', 1);
            $text = "<?php\n/**\n * Kurulum sihirbazı (/kurulum) tarafından " . date('d.m.Y H:i') . " tarihinde üretildi.\n"
                . " * Bu dosyayı paylaşmayın ve yedeğini güvenli yerde tutun (veritabanı parolası içerir).\n */\n" . $text;
            try {
                $got = eval('?>' . $text);
            } catch (\Throwable) {
                $got = null;
            }
            if (is_array($got) && $got == $expected) {
                return $text;
            }
        }
        return "<?php\n// Kurulum sihirbazı tarafından " . date('d.m.Y H:i') . " tarihinde üretildi. Açıklamalar: config.sample.php\nreturn "
            . var_export($expected, true) . ";\n";
    }

    /** config.php'yi atomik yazar. Başarısızsa false (içerik ekranda gösterilir). */
    public static function writeConfig(string $content): bool
    {
        $file = self::configPath();
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $content, LOCK_EX) !== strlen($content)) {
            @unlink($tmp);
            return false;
        }
        @chmod($tmp, 0640);
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }
        clearstatcache(true, $file);
        // Bazı sunucularda (PHP farklı kullanıcıyla çalışıyorsa) 0640 okunamaz; o durumda 0644.
        if (!is_readable($file)) {
            @chmod($file, 0644);
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
        return is_readable($file);
    }

    // ---------------------------------------------------------------- Cron

    /** CLI PHP ikilisinin tahmini yolu (cPanel: /opt/cpanel/ea-phpXX/root/usr/bin/php, CloudLinux: /opt/alt/phpXX/usr/bin/php). */
    public static function phpCliGuess(): string
    {
        $bin = rtrim(str_replace('\\', '/', PHP_BINDIR), '/');
        if ($bin === '' || str_contains($bin, ':')) {
            return '/usr/local/bin/php';
        }
        return $bin . '/php';
    }

    public static function cronCommand(): string
    {
        $script = str_replace('\\', '/', ROOT_PATH) . '/app/cli/bakim.php';
        $q = static fn (string $s): string => preg_match('#^[A-Za-z0-9_./-]+$#', $s) ? $s : "'" . str_replace("'", "'\\''", $s) . "'";
        return $q(self::phpCliGuess()) . ' ' . $q($script);
    }
}
