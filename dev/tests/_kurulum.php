<?php
declare(strict_types=1);

/**
 * Web kurulum sihirbazı (App\Core\Installer): SQL bölücü, database.sql bütünlüğü (bellekte SQLite'a içe aktarma),
 * kurulum anahtarı, config.php üretimi, doğrulama yardımcıları ve veritabanı hata mesajları.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir. Bellekte SQLite bölümü sürücüden bağımsız çalışır (isteğe bağlı
 * SQLite yerel kurulumu da bu dosyayı içe aktarır); test veritabanı MySQL/MariaDB iken dosyanın sonundaki bölüm aynı denetimleri
 * gerçek sunucuda yapar (içe aktarılmış şema/satırlar, JSON, harmanlama, yetki sınaması, hata sonrası geri alma).
 */

use App\Core\Installer;

// --- Bölücü: tırnak içindeki ';', '' kaçışı, yorumlar
$kq = Installer::splitSql("SET NAMES utf8mb4;\n-- yorum; burada\nINSERT INTO t (a) VALUES ('a;b'), ('it''s; ok -- değil');\n"
    . "# kare yorum;\nSELECT \"x;y\", `c;d` /* blok ; yorum */ FROM t;\nSELECT 1--1;\nSELECT 'son'");
$eq('kurulum: ifade sayısı', count($kq), 5);
$eq('kurulum: tırnak içi ; ve \'\' kaçışı', $kq[1], "INSERT INTO t (a) VALUES ('a;b'), ('it''s; ok -- değil')");
$eq('kurulum: çift/ters tırnak, blok yorum', $kq[2], 'SELECT "x;y", `c;d`   FROM t');
$eq('kurulum: --1 yorum değil', $kq[3], 'SELECT 1--1');
$eq('kurulum: sonda ; yok', $kq[4], "SELECT 'son'");
// NO_BACKSLASH_ESCAPES: ters eğik çizgi sıradan karakter (database.sql bu kipte)
$eq('kurulum: ters eğik çizgi kaçış değil', Installer::splitSql("INSERT INTO t VALUES ('C:\\'); SELECT 2;"), ["INSERT INTO t VALUES ('C:\\')", 'SELECT 2']);
$eq('kurulum: ters eğik çizgi kaçış kipi', Installer::splitSql("INSERT INTO t VALUES ('a\\';b'); SELECT 3", true), ["INSERT INTO t VALUES ('a\\';b')", 'SELECT 3']);
$eq('kurulum: JSON içinde \\" korunur', Installer::splitSql("INSERT INTO t VALUES ('{\"a\":\"x\\\"y;z\"}');")[0], "INSERT INTO t VALUES ('{\"a\":\"x\\\"y;z\"}')");
$kErr = '';
try {
    Installer::splitSql("INSERT INTO t VALUES ('kapanmadı);");
} catch (RuntimeException $e) {
    $kErr = $e->getMessage();
}
$eq('kurulum: kapanmamış tırnak hatası', str_contains($kErr, 'kapanmamış tırnak'), true);

// --- database.sql bütünlüğü
$kSql = (string) file_get_contents(ROOT_PATH . '/database/database.sql');
$kSt = Installer::splitSql($kSql);
$kCreate = array_values(array_filter($kSt, static fn ($s) => str_starts_with($s, 'CREATE TABLE ')));
$kInsert = array_values(array_filter($kSt, static fn ($s) => str_starts_with($s, 'INSERT INTO ')));
$kSet = array_values(array_filter($kSt, static fn ($s) => str_starts_with($s, 'SET ')));
$eq('kurulum: database.sql ifade türleri', count($kCreate) + count($kInsert) + count($kSet), count($kSt));
$eq('kurulum: CREATE TABLE sayısı', count($kCreate), preg_match_all('/^CREATE TABLE /m', $kSql));
$eq('kurulum: INSERT sayısı', count($kInsert), preg_match_all('/^INSERT INTO /m', $kSql));
$eq('kurulum: SET ifadeleri (başta 3, sonda 1)', [count($kSet), $kSt[0], end($kSt)], [4, 'SET NAMES utf8mb4', 'SET FOREIGN_KEY_CHECKS = 1']);
$eq('kurulum: her CREATE tam', count(array_filter($kCreate, static fn ($s) => str_ends_with($s, 'COLLATE=utf8mb4_turkish_ci'))), count($kCreate));
$eq('kurulum: her INSERT tam', count(array_filter($kInsert, static fn ($s) => str_ends_with($s, ')') && preg_match('/^INSERT INTO \w+ \([^)]+\) VALUES \(/', $s))), count($kInsert));
$eq('kurulum: iki ifade birleşmemiş', count(array_filter($kSt, static fn ($s) => preg_match('/;\s*\n(INSERT INTO|CREATE TABLE) /', $s))), 0);
$eq('kurulum: veride ; geçen INSERT var (bölücü vakası)', count(array_filter($kInsert, static fn ($s) => str_contains($s, ';'))) > 0, true);
$eq('kurulum: oluşturulan tablolar', in_array('tools', Installer::createdTables($kSt), true) && in_array('schema_migrations', Installer::createdTables($kSt), true), true);

// Bellekte SQLite'a içe aktarma: her ifade kendi başına çalışabilmeli; JSON sütunları bozulmamalı.
$kPdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$kToLite = static function (string $s): string {
    $s = preg_replace('/\)\s*ENGINE=.*$/is', ')', $s) ?? $s;
    $s = preg_replace('/(\w+)\s+INT UNSIGNED NOT NULL AUTO_INCREMENT/i', '$1 INTEGER PRIMARY KEY AUTOINCREMENT', $s) ?? $s;
    $s = preg_replace('/,\s*PRIMARY KEY \(id\)/i', '', $s) ?? $s;
    $s = preg_replace('/,\s*UNIQUE KEY (\w+) \(([^)]+)\)/i', ', UNIQUE ($2)', $s) ?? $s;
    $s = preg_replace('/,\s*KEY \w+ \([^)]+\)/i', '', $s) ?? $s;
    return str_ireplace(['INT UNSIGNED', 'TINYINT', 'MEDIUMTEXT', 'DATETIME'], ['INTEGER', 'INTEGER', 'TEXT', 'TEXT'], $s);
};
$kFailed = [];
$kPdo->beginTransaction();
foreach ($kSt as $i => $s) {
    if (str_starts_with($s, 'SET ')) {
        continue;
    }
    try {
        $kPdo->exec(str_starts_with($s, 'CREATE ') ? $kToLite($s) : $s);
    } catch (Throwable $e) {
        $kFailed[] = $i . ': ' . mb_substr($s, 0, 60) . ' → ' . $e->getMessage();
    }
}
$kPdo->commit();
$eq('kurulum: SQLite içe aktarma hatasız', array_slice($kFailed, 0, 3), []);
$kCount = static fn (string $t): int => (int) $kPdo->query("SELECT COUNT(*) FROM {$t}")->fetchColumn();
$kIns = static fn (string $t): int => count(array_filter($kInsert, static fn ($s) => str_starts_with($s, "INSERT INTO {$t} (")));
$eq('kurulum: satır sayıları', [$kCount('tools'), $kCount('settings'), $kCount('schema_migrations')], [$kIns('tools'), $kIns('settings'), $kIns('schema_migrations')]);
$eq('kurulum: migration kayıtları dosyalarla aynı', $kCount('schema_migrations'), count(App\Core\Migrator::files()));
$kBadJson = 0;
foreach ($kPdo->query('SELECT faq_json FROM tools')->fetchAll(PDO::FETCH_COLUMN) as $j) {
    if (!is_array(json_decode((string) $j, true))) {
        $kBadJson++;
    }
}
$eq('kurulum: SSS JSON\'ları geçerli', $kBadJson, 0);
$eq('kurulum: Türkçe karakter korunur', $kPdo->query("SELECT svalue FROM settings WHERE skey = 'home_title'")->fetchColumn(), 'Site Adı – Ücretsiz Vergi, Muhasebe ve Maaş Hesaplama Araçları');
$eq('kurulum: e-Arşiv deneme modu varsayılanı', $kPdo->query("SELECT svalue FROM settings WHERE skey = 'earsiv_test_mode'")->fetchColumn(), '0');
// Yalnız veri yazan migration'ların (0080, 0085; 0082 ayarı) seed karşılığı: seed onları "uygulandı" sayar, yeni kurulumda koşmazlar.
// Şema tarafını dev/test-db.php'deki şema koruması (dev_mysql_schema_guard) koşu başında denetler.
$eq('kurulum: OG kaynak satırları 0080/0085 ile aynı', $kPdo->query("SELECT kod, aktif, otomatik_uygula FROM guncelleme_kaynak ORDER BY kod")->fetchAll(PDO::FETCH_NUM),
    [['gib_takvim', 1, 0], ['gib_takvim_teyit', 1, 1], ['tcmb_evds_endeks', 0, 0], ['tuik_endeks', 1, 1]]);
$eq('kurulum: ziyaretçi sınıflama sürümü güncel (yeni kurulumda yeniden hesaplama beklemez)',
    $kPdo->query("SELECT svalue FROM settings WHERE skey = 'ziyaretci_siniflama_surum'")->fetchColumn(), (string) App\Core\Ziyaretci\Depo::SINIFLAMA_SURUM);
unset($kPdo);

// --- Kurulum anahtarı
$kKey = Installer::generateKey();
$eq('kurulum: anahtar biçimi', (bool) preg_match('/^([ABCDEFGHJKMNPQRSTUVWXYZ23456789]{4}-){3}[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{4}$/', $kKey), true);
$eq('kurulum: anahtarlar farklı', $kKey !== Installer::generateKey(), true);
$kLock = eval('?>' . Installer::lockFileContent($kKey, 'test.zip'));
$eq('kurulum: kilit dosyası düz anahtar içermez', str_contains(Installer::lockFileContent($kKey), $kKey) || str_contains(Installer::lockFileContent($kKey), str_replace('-', '', $kKey)), false);
$eq('kurulum: anahtar doğrulama (küçük harf, boşluk)', [
    password_verify(Installer::normalizeKey(strtolower(str_replace('-', ' ', $kKey))), $kLock['key_hash']),
    password_verify(Installer::normalizeKey('AAAA-BBBB-CCCC-DDDD'), $kLock['key_hash']),
    $kLock['package'],
], [true, false, 'test.zip']);
$eq('kurulum: kilit yokken anahtar reddedilir', is_file(Installer::lockPath()) ? 'atlandı' : Installer::verifyKey($kKey), is_file(Installer::lockPath()) ? 'atlandı' : false);

// --- config.php üretimi: açıklamalar korunur, değerler doğru, özel karakterli parola güvenli
$kCfgIn = [
    'env' => 'production', 'base_url' => 'https://www.ornek.com.tr', 'allowed_hosts' => ['www.ornek.com.tr'], 'trust_proxy' => true,
    'app_key' => str_repeat('ab', 32), 'install_key' => str_repeat('cd', 16), 'admin_path' => 'panel-x9',
    'db' => ['host' => 'localhost', 'port' => 3306, 'name' => 'hesap_muh', 'user' => 'hesap_kul', 'pass' => "p'a\\ss\$x\"; ?>"],
];
$kCfgText = Installer::renderConfig($kCfgIn);
$kCfg = eval('?>' . $kCfgText);
$eq('kurulum: config değerleri', [$kCfg['env'], $kCfg['base_url'], $kCfg['allowed_hosts'], $kCfg['trust_proxy'], $kCfg['app_key'], $kCfg['admin_path'],
    $kCfg['db']['driver'], $kCfg['db']['name'], $kCfg['db']['user'], $kCfg['db']['pass'], $kCfg['db']['charset'], $kCfg['session']['name']],
    ['production', 'https://www.ornek.com.tr', ['www.ornek.com.tr'], true, str_repeat('ab', 32), 'panel-x9',
     'mysql', 'hesap_muh', 'hesap_kul', "p'a\\ss\$x\"; ?>", 'utf8mb4', 'MA_OTURUM']);
$kCfgTp = eval('?>' . Installer::renderConfig($kCfgIn + ['trusted_proxies' => ['127.0.0.1', '2001:db8::/32']]));
$eq('kurulum (O2): üretilen config trusted_proxies içerir (boş = Cloudflare; verilen liste aynen yazılır)', [array_key_exists('trusted_proxies', $kCfg), $kCfg['trusted_proxies'] ?? null,
    $kCfgTp['trusted_proxies'] ?? null, str_contains($kCfgText, "'trusted_proxies' => []"), str_contains($kCfgText, 'Cloudflare\'in resmî IP aralıkları')],
    [true, [], ['127.0.0.1', '2001:db8::/32'], true, true]);
$eq('kurulum: config açıklamaları korunur', [str_contains($kCfgText, 'Yönetim paneli adresi'), str_contains($kCfgText, 'BURAYA-64'), str_contains($kCfgText, 'cpanelkullanici_')], [true, false, false]);

// --- Doğrulama yardımcıları
$eq('kurulum: yönetim adresi', [Installer::validateAdminPath('yonetim'), Installer::validateAdminPath('araclar') !== null, Installer::validateAdminPath('Yönetim') !== null,
    Installer::validateAdminPath('oranlar') !== null, Installer::validateAdminPath('ab') !== null], [null, true, true, true, true]);
$eq('kurulum: site adresi', [Installer::normalizeBaseUrl('https://Ornek.com/'), Installer::normalizeBaseUrl('http://localhost:8031')[1],
    Installer::normalizeBaseUrl('http://ornek.com')[0] !== null, Installer::normalizeBaseUrl('https://ornek.com/?a=1')[0] !== null,
    Installer::normalizeBaseUrl('https://ornek.com/site/')[1]],
    [[null, 'https://ornek.com'], 'http://localhost:8031', true, true, 'https://ornek.com/site']);

// --- Veritabanı hata mesajları (parola mesaja girmez)
$kDbErr = static function (int $code, string $msg): string {
    $e = new PDOException($msg);
    $e->errorInfo = ['HY000', $code, $msg];
    return Installer::dbErrorMessage($e, ['user' => 'hesap_kul', 'name' => 'hesap_muh', 'pass' => 'GizliParola1']);
};
$kM = [$kDbErr(1045, 'Access denied'), $kDbErr(1044, 'Access denied to database'), $kDbErr(1049, 'Unknown database'), $kDbErr(2002, 'Connection refused'), $kDbErr(9999, 'x')];
$eq('kurulum: hata mesajları', [str_contains($kM[0], 'parolası yanlış'), str_contains($kM[1], 'TÜM AYRICALIKLAR'), str_contains($kM[2], 'bulunamadı'),
    str_contains($kM[3], 'localhost'), str_contains($kM[4], '9999'), str_contains(implode('', $kM), 'GizliParola1')], [true, true, true, true, true, false]);
$eq('kurulum: cron komutu', str_ends_with(Installer::cronCommand(), '/app/cli/bakim.php') || str_ends_with(Installer::cronCommand(), "/app/cli/bakim.php'"), true);

// --- Gerçek MariaDB 10.11 testinden çıkan düzeltmeler
// Yetkisi olmayan (ya da yanlış yazılmış) veritabanı adı MySQL/MariaDB'de 1049 değil 1044 döner: mesaj iki olasılığı da söylemeli.
$eq('kurulum: 1044 mesajı ad + yazım hatası olasılığı', [str_contains($kM[1], 'hesap_muh'), str_contains($kM[1], 'yanlış yazıldı'), str_contains($kM[1], 'TÜM AYRICALIKLAR')], [true, true, true]);
// Boş sql_mode'da ',NO_BACKSLASH_ESCAPES' ile başlamasın
$eq('kurulum: sql_mode satırı TRIM ile', str_contains($kSql, "SET SESSION sql_mode = TRIM(BOTH ',' FROM CONCAT(@@SESSION.sql_mode, ',NO_BACKSLASH_ESCAPES'))"), true);
// Yetki ön sınaması: SQLite üzerinde, belirli komutları "yetki yok" diye reddeden sahte PDO ile
$kFakePdo = static function (array $deny): PDO {
    return new class ($deny) extends PDO {
        public function __construct(private array $deny)
        {
            parent::__construct('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        }
        public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
        {
            foreach ($this->deny as $d) {
                if (stripos($query, $d) === 0) {
                    $e = new PDOException("SQLSTATE[42000]: 1142 {$d} command denied");
                    $e->errorInfo = ['42000', 1142, "{$d} command denied"];
                    throw $e;
                }
            }
            return parent::query((string) preg_replace('/\)\s*ENGINE=.*$/i', ')', $query));
        }
        public function exec(string $statement): int|false
        {
            return parent::exec($statement);
        }
    };
};
$kP = $kFakePdo([]);
$eq('kurulum: yetki sınaması tam yetki', Installer::missingPrivileges($kP), []);
$eq('kurulum: yetki sınaması deneme tablosunu siler', (int) $kP->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table'")->fetchColumn(), 0);
$eq('kurulum: yetki sınaması UPDATE/ALTER yok', Installer::missingPrivileges($kFakePdo(['UPDATE', 'ALTER'])), ['UPDATE', 'ALTER']);
$eq('kurulum: yetki sınaması CREATE yok → hepsi', Installer::missingPrivileges($kFakePdo(['CREATE TABLE'])), ['CREATE', 'INSERT', 'SELECT', 'UPDATE', 'DELETE', 'ALTER', 'INDEX', 'DROP']);
unset($kP);

// --- Gerçek MySQL/MariaDB (yalnız test veritabanında; dev/test-db.php database.sql'i bu koşunun başında
//     Installer::splitSql + Installer::import ile içe aktardı — canlıdaki /kurulum sihirbazının yolu).
if (App\Core\Config::isTest()) {
    require_once ROOT_PATH . '/dev/_mysql.php';
    $kMy = dev_mysql_pdo((array) App\Core\Config::get('db', []));
    $kMyCount = static fn (string $t): int => (int) $kMy->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    $eq('kurulum MySQL: tablolar', count(Installer::existingTables($kMy)), count($kCreate));
    $eq('kurulum MySQL: satır sayıları', [$kMyCount('tools'), $kMyCount('schema_migrations'), $kMyCount('kurumlar')],
        [$kIns('tools'), $kIns('schema_migrations'), $kIns('kurumlar')]);
    $kBadJson = 0;
    foreach ($kMy->query('SELECT faq_json FROM tools')->fetchAll(PDO::FETCH_COLUMN) as $j) {
        $kBadJson += is_array(json_decode((string) $j, true)) ? 0 : 1;
    }
    $eq('kurulum MySQL: SSS JSON\'ları geçerli (NO_BACKSLASH_ESCAPES)', $kBadJson, 0);
    $eq('kurulum MySQL: Türkçe karakter korunur', $kMy->query("SELECT svalue FROM settings WHERE skey = 'home_title'")->fetchColumn(), 'Site Adı – Ücretsiz Vergi, Muhasebe ve Maaş Hesaplama Araçları');
    $eq('kurulum MySQL: tablo karşılaştırması utf8mb4_turkish_ci', (int) $kMy->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()
        AND (table_collation <> 'utf8mb4_turkish_ci' OR engine <> 'InnoDB')")->fetchColumn(), 0);
    $eq('kurulum MySQL: şema koruması tanımlı (dev/test-db.php koşu başında denetledi)', function_exists('dev_mysql_schema_guard'), true);
    // Yetki sınaması gerçek sunucuda: eksik yok, deneme tablosu kalmaz
    $eq('kurulum MySQL: yetki sınaması', Installer::missingPrivileges($kMy), []);
    $eq('kurulum MySQL: deneme tablosu silindi', count(array_filter(Installer::existingTables($kMy), static fn ($t) => str_starts_with($t, 'ma_kurulum_yetki_'))), 0);
    // İçe aktarma hatası (katı sql_mode: uzunluk aşımı) → veri geri alınır, bu çalıştırmada oluşturulan tablo silinir
    $kT = 'ma_kurulum_deneme_' . bin2hex(random_bytes(3));
    $kErr = '';
    try {
        Installer::import($kMy, ["CREATE TABLE {$kT} (id INT NOT NULL PRIMARY KEY, a VARCHAR(3) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci",
            "INSERT INTO {$kT} (id, a) VALUES (1, 'ab')", "INSERT INTO {$kT} (id, a) VALUES (2, 'çok uzun')"]);
    } catch (RuntimeException $e) {
        $kErr = $e->getMessage();
    }
    $eq('kurulum MySQL: içe aktarma hatası yakalanır', [str_contains($kErr, 'ifade 3/3'), str_contains($kErr, 'Data too long')], [true, true]);
    $eq('kurulum MySQL: hatada oluşturulan tablo silinir', in_array($kT, Installer::existingTables($kMy), true), false);
    unset($kMy);
}
