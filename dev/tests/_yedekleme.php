<?php
declare(strict_types=1);

/**
 * Yedekleme modülü testi (App\Core\Backup + Yönetim → Yedekleme). Yalnız MySQL/MariaDB test veritabanında.
 *  - SQL dökümü (saf PHP) ayrı bir bağlantıyla test veritabanına geri yüklenir: tablo listesi, satır sayıları ve
 *    CHECKSUM TABLE değerleri birebir eşleşmeli.
 *  - Zip içeriği: BILGI.txt + veritabani.sql + dosyalar/; config.php varsayılan HARİÇ, seçilirse DAHİL; hariç klasörler yok.
 *  - Yol geçişi ve sembolik bağ reddi; dosya izinleri 0600.
 *  - Panel: yetkisiz (editör) ve parolasız/hatalı parolalı indirme/silme reddi, CSRF'siz istek reddi, doğru parolayla indirme.
 * Yedekler test kipinde storage/cache/test[-kanal]/backups altına yazılır ve test sonunda silinir.
 */

use App\Core\Backup;
use App\Core\Config;
use App\Core\Database;

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

$db = Database::instance();
$root = dirname(__DIR__, 2);
$bdir = Backup::dir();
$temizle = static function () use ($bdir): void {
    foreach (array_merge(glob($bdir . '/*') ?: [], glob($bdir . '/.*') ?: []) as $f) {
        if (is_file($f) || is_link($f)) {
            @unlink($f);
        }
    }
};
$temizle();

// ---------- 1) SQL dökümü → geri yükleme → sayım/checksum eşleşmesi ----------
// Şemada bugün olmayan nesneler de denensin: BIT sütunu, gövdesinde ; olan tetikleyici, birbirine dayanan görünümler
// (a, b'ye dayanır: alfabetik sıra yanlış olurdu). Test sonunda (bölüm 1 bitince) silinir.
$pdo = $db->pdo();
$pdo->exec('DROP VIEW IF EXISTS _yedek_a_view, _yedek_b_view');
$pdo->exec('DROP TABLE IF EXISTS _yedek_bit');
$pdo->exec('CREATE TABLE _yedek_bit (id INT NOT NULL PRIMARY KEY, b BIT(5) NULL, t VARCHAR(20) NULL) ENGINE=InnoDB');
$pdo->exec("CREATE TRIGGER _yedek_tr BEFORE INSERT ON _yedek_bit FOR EACH ROW BEGIN SET NEW.t = CONCAT('tr;', NEW.id); SET NEW.t = CONCAT(NEW.t, ';'); END");
$pdo->exec("INSERT INTO _yedek_bit (id, b) VALUES (1, b'10101'), (2, b'00000'), (3, NULL)");
$pdo->exec('CREATE VIEW _yedek_b_view AS SELECT id, b + 0 AS bn FROM _yedek_bit');
$pdo->exec('CREATE VIEW _yedek_a_view AS SELECT id, bn FROM _yedek_b_view WHERE bn > 0');
$tablolar = static fn (): array => array_map('strval', $db->pdo()->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN));
$durum = static function () use ($db, $tablolar): array {
    $o = [];
    foreach ($tablolar() as $t) {
        $q = '`' . str_replace('`', '', $t) . '`';
        $o[$t] = [(int) $db->value('SELECT COUNT(*) FROM ' . $q), (string) $db->pdo()->query('CHECKSUM TABLE ' . $q)->fetch(PDO::FETCH_NUM)[1]];
    }
    ksort($o);
    return $o;
};
$once = $durum();
$sql = Backup::create('sql', ['by' => 'test']);
$eq('yedek: SQL adı deseni ve .sql.gz', [(bool) preg_match(Backup::NAME_RE, $sql['name']), str_ends_with($sql['name'], '.sql.gz')], [true, true]);
$eq('yedek: SQL tablo/satır sayısı', [$sql['tables'], $sql['rows']], [count($once), array_sum(array_column($once, 0))]);
$sqlYol = (string) Backup::path($sql['name']);
$eq('yedek: dosya izni 0600, klasör 0700', [fileperms($sqlYol) & 0777, fileperms($bdir) & 0777, is_file($bdir . '/.htaccess')], [0600, 0700, true]);
$dokum = (string) gzdecode((string) file_get_contents($sqlYol));
$eq('yedek: döküm başlık/son', [str_contains($dokum, 'SET FOREIGN_KEY_CHECKS = 0;'), str_contains($dokum, 'CREATE TABLE `settings`'), str_ends_with($dokum, "-- Döküm tamamlandı.\n")], [true, true, true]);
$eq('yedek: BIT sayı olarak, tetikleyici ve görünüm sırası', [str_contains($dokum, '(1, 21, '), str_contains($dokum, "DELIMITER ;;\nCREATE TRIGGER _yedek_tr "),
    strpos($dokum, 'DROP VIEW IF EXISTS `_yedek_b_view`') < strpos($dokum, 'DROP VIEW IF EXISTS `_yedek_a_view`'),
    str_contains($dokum, 'DEFINER=')], [true, true, true, false]);
$eq('yedek: dökümde parola/anahtar yok', [str_contains($dokum, (string) Config::get('db.pass', 'yok-yok')) && (string) Config::get('db.pass', '') !== '', str_contains($dokum, (string) Config::get('app_key'))], [false, false]);

// Basit ama tırnak/kaçış farkında SQL bölücü (yalnız test için; panelde geri yükleme yok)
$bol = static function (string $s): array {
    $out = [];
    $cur = '';
    $q = null;
    $delim = ';';
    $n = strlen($s);
    for ($i = 0; $i < $n; $i++) {
        $c = $s[$i];
        $satirBasi = $i === 0 || $s[$i - 1] === "\n";
        if ($q === null && $c === '-' && ($s[$i + 1] ?? '') === '-' && $satirBasi) {
            $j = strpos($s, "\n", $i);
            $i = $j === false ? $n : $j;
            continue;
        }
        if ($q === null && $satirBasi && trim($cur) === '' && strncmp(substr($s, $i, 10), 'DELIMITER ', 10) === 0) {
            $j = strpos($s, "\n", $i);
            $delim = trim(substr($s, $i + 10, ($j === false ? $n : $j) - $i - 10));
            $i = $j === false ? $n : $j;
            $cur = '';
            continue;
        }
        if ($q === null && $c === $delim[0] && substr($s, $i, strlen($delim)) === $delim) {
            if (trim($cur) !== '') {
                $out[] = trim($cur);
            }
            $cur = '';
            $i += strlen($delim) - 1;
            continue;
        }
        $cur .= $c;
        if ($q !== null) {
            if ($c === '\\') {
                $cur .= $s[++$i] ?? '';
            } elseif ($c === $q) {
                $q = null;
            }
        } elseif ($c === "'" || $c === '"' || $c === '`') {
            $q = $c;
        }
    }
    if (trim($cur) !== '') {
        $out[] = trim($cur);
    }
    return $out;
};
$cfg = (array) Config::get('db');
$geri = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['host'], (int) $cfg['port'], $cfg['name']), (string) $cfg['user'], (string) ($cfg['pass'] ?? ''),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
// Geri yüklemenin gerçekten yapıldığı görülsün: önce bir tabloyu boşalt, bir satırı boz
$geri->exec('DELETE FROM takvim');
$geri->exec("UPDATE settings SET svalue = 'BOZUK' WHERE skey = 'site_name'");
$geri->exec('DROP VIEW _yedek_a_view, _yedek_b_view');
$geri->exec('DROP TABLE _yedek_bit');
$hataGeri = '';
try {
    foreach ($bol($dokum) as $st) {
        $geri->exec($st);
    }
} catch (Throwable $e) {
    $hataGeri = $e->getMessage();
}
$geri = null;
$eq('yedek: döküm hatasız geri yüklenir', $hataGeri, '');
$sonra = $durum();
$eq('yedek: geri yükleme sonrası tablo listesi', array_keys($sonra), array_keys($once));
$farkli = [];
foreach ($once as $t => $v) {
    if (($sonra[$t] ?? null) !== $v) {
        $farkli[] = $t;
    }
}
$eq('yedek: geri yükleme sonrası satır sayısı + CHECKSUM eşleşir', $farkli, []);
$pdo->exec('INSERT INTO _yedek_bit (id, b) VALUES (4, b\'00011\')');
$eq('yedek: BIT, tetikleyici ve görünümler geri geldi', [
    array_map('intval', $pdo->query('SELECT b + 0 FROM _yedek_bit WHERE id IN (1, 2) ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)),
    (string) $db->value('SELECT t FROM _yedek_bit WHERE id = 4'),
    (int) $db->value('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE trigger_schema = DATABASE() AND trigger_name = ?', ['_yedek_tr']),
    array_map('intval', $pdo->query('SELECT bn FROM _yedek_a_view ORDER BY id')->fetchAll(PDO::FETCH_COLUMN))], [[21, 0], 'tr;4;', 1, [21, 3]]);
$pdo->exec('DROP VIEW IF EXISTS _yedek_a_view, _yedek_b_view');
$pdo->exec('DROP TABLE IF EXISTS _yedek_bit');
App\Core\Cache::clear();

// ---------- 1b) Yarıda kalan yedekleme artıkları, kilit, boş alan payı ----------
foreach (['.yapim-aaaaaaaaaaaa.sql', '.yapim-aaaaaaaaaaaa.part.wb643h', '.my-bbbbbbbbbbbb.cnf', '.durum.json'] as $f) {
    file_put_contents($bdir . '/' . $f, 'artik');
}
$kilit = fopen($bdir . '/.kilit', 'c');
flock($kilit, LOCK_EX);
$kilitliHata = '';
try {
    Backup::create('sql');
} catch (RuntimeException $e) {
    $kilitliHata = $e->getMessage();
}
$eq('yedek: kilit tutulurken süren sayılır, artık silinmez, ikinci yedek reddedilir', [Backup::isRunning(), Backup::leftovers(), Backup::cleanupIfIdle(), is_file($bdir . '/.yapim-aaaaaaaaaaaa.sql'),
    str_contains($kilitliHata, 'başka bir yedekleme sürüyor')], [true, [], 0, true, true]);
flock($kilit, LOCK_UN);
fclose($kilit);
$eq('yedek: kilit yokken durum "süren" değil, artıklar listelenir', [Backup::isRunning(), Backup::status(), count(Backup::leftovers())], [false, null, 4]);
$saglik = implode(' | ', array_column(App\Core\Health::checks(), 'message'));
$eq('yedek: kurulum kontrolü artığı bildirir', str_contains($saglik, 'Yarıda kalmış bir panel yedeğinin 4 geçici dosyası'), true);
$eq('yedek: artıklar temizlenir', [Backup::cleanupIfIdle(), Backup::leftovers()], [4, []]);
file_put_contents($bdir . '/.yapim-cccccccccccc.sql', 'artik');
$ara = Backup::create('sql');
$eq('yedek: yeni yedek önceki artığı siler', is_file($bdir . '/.yapim-cccccccccccc.sql'), false);
Backup::delete($ara['name']);
$eq('yedek: boş alan payı max(1 GB, %10)', [Backup::reserveBytes(null), Backup::reserveBytes(100.0 * 1024 ** 3), Backup::reserveBytes(5.0 * 1024 ** 3)],
    [1024 ** 3, (int) (10 * 1024 ** 3), 1024 ** 3]);
$eq('yedek: ad deseni sonda satır sonu kabul etmez', (bool) preg_match(Backup::NAME_RE, "yedek-sql-2026-01-01-0000-aaaaaaaaaaaa.sql\n"), false);

// ---------- 2) Zip içerikleri ----------
$zipAdlari = static function (string $p): array {
    $z = new ZipArchive();
    $z->open($p);
    $o = [];
    for ($i = 0; $i < $z->numFiles; $i++) {
        $o[] = (string) $z->getNameIndex($i);
    }
    $z->close();
    return $o;
};
$tam = Backup::create('tam', ['by' => 'test']);
$adlar = $zipAdlari((string) Backup::path($tam['name']));
$hariç = array_values(array_filter($adlar, static fn ($a) => (bool) preg_match('#^dosyalar/(\.git/|storage/(cache|sessions|logs|backups)/|node_modules/|dist/|app/config/config\.php$)#', $a)));
$eq('yedek: tam zip içeriği', [in_array('BILGI.txt', $adlar, true), in_array('veritabani.sql', $adlar, true), in_array('dosyalar/index.php', $adlar, true),
    in_array('dosyalar/app/core/Backup.php', $adlar, true), $hariç, $tam['config_included']], [true, true, true, true, [], false]);
$z = new ZipArchive();
$z->open((string) Backup::path($tam['name']));
$bilgi = (string) $z->getFromName('BILGI.txt');
$tamSql = (string) $z->getFromName('veritabani.sql');
$z->close();
$eq('yedek: BILGI.txt içeriği', [str_contains($bilgi, 'Migration     : ' . App\Core\Migrator::currentVersion()), str_contains($bilgi, 'config.php HARİÇ'), str_contains($bilgi, 'ELLE GERİ YÜKLEME')], [true, true, true]);
$eq('yedek: tam zip SQL eksiksiz', [str_contains($tamSql, 'CREATE TABLE `tools`'), str_ends_with($tamSql, "-- Döküm tamamlandı.\n")], [true, true]);
$eq('yedek: geçici dosya kalmaz', array_values(array_filter(scandir($bdir) ?: [], static fn ($f) => str_starts_with($f, '.yapim-') || str_starts_with($f, '.my-'))), []);

if (is_file($root . '/app/config/config.php')) {
    $dosya = Backup::create('dosya', ['config' => true, 'by' => 'test']);
    $adlar = $zipAdlari((string) Backup::path($dosya['name']));
    $eq('yedek: yapılandırma dahil seçeneği', [in_array('dosyalar/app/config/config.php', $adlar, true), in_array('veritabani.sql', $adlar, true), $dosya['config_included']], [true, false, true]);
    Backup::delete($dosya['name']);
}

// ---------- 3) Yol geçişi / sembolik bağ ----------
$eq('yedek: yol geçişi reddedilir', [Backup::path('../../app/config/config.php'), Backup::path($tam['name'] . '/../../x'), Backup::path('/etc/passwd'),
    Backup::path('yedek-tam-2026-01-01-0000-aaaaaaaaaaaa.zip'), Backup::path(''), Backup::delete('../index.php')], [null, null, null, null, null, false]);
$bag = $bdir . '/yedek-sql-2026-01-01-0000-bbbbbbbbbbbb.sql';
@symlink($root . '/index.php', $bag);
$eq('yedek: sembolik bağ listelenmez', [Backup::path(basename($bag)), in_array(basename($bag), array_column(Backup::all(), 'name'), true)], [null, false]);
@unlink($bag);

// ---------- 4) Panel (alt süreçte index.php; dev/tests/yonetim.php kalıbı) ----------
$admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$yeni = static fn (string $rol): int => $db->insert('admins', ['username' => 'test_yedek_' . $rol . getmypid(), 'name' => 'Test', 'email' => 'test@example.com',
    'password_hash' => password_hash('Yedek-Parola-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$adminId = $yeni('admin');
$editorId = $yeni('editor');
$script = sys_get_temp_dir() . '/yedek-istek-' . getmypid() . '.php';
file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "192.0.2.77"; $_SERVER["HTTP_USER_AGENT"] = "yedek-testi";
$_POST = $o["p"];
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "yedek-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST" && $o["csrf"]) { $_POST["_csrf"] = "deneme-belirteci"; }
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export($root . '/index.php', true) . ';
');
$istek = static function (string $m, string $u, array $p = [], ?int $kim = null, bool $csrf = true) use ($script, $adminId): array {
    $j = $script . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'admin' => $kim ?? $adminId, 'csrf' => $csrf]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m2) ? (int) $m2[1] : 0;
    return [$kod, $out];
};
$zipMi = static fn (string $out): bool => str_starts_with($out, "PK\x03\x04");
$hatalar = static fn (): int => (int) $db->value("SELECT COUNT(*) FROM login_attempts WHERE ip = '192.0.2.77' AND success = 0");
try {
    [$k, $o] = $istek('GET', $admin . '/yedekleme');
    $eq('yedek panel: liste 200, yedek görünür', [$k, str_contains($o, $tam['name']), str_contains($o, 'name="parola"'), (bool) preg_match('/Warning|Fatal error|SQLSTATE/', $o)], [200, true, true, false]);
    [$k, $o] = $istek('GET', $admin . '/yedekleme', [], $editorId);
    $eq('yedek panel: editör erişemez', [$k, str_contains($o, $tam['name'])], [302, false]);
    [$k, $o] = $istek('POST', $admin . '/yedekleme/indir', ['ad' => $tam['name'], 'parola' => 'Yedek-Parola-123'], $editorId);
    $eq('yedek panel: editör indiremez', [$k, $zipMi($o)], [302, false]);
    [$k, $o] = $istek('POST', $admin . '/yedekleme/indir', ['ad' => $tam['name'], 'parola' => 'Yedek-Parola-123'], null, false);
    $eq('yedek panel: CSRF\'siz indirme reddedilir', [$k, $zipMi($o)], [419, false]);
    $h0 = $hatalar();
    [$k, $o] = $istek('POST', $admin . '/yedekleme/indir', ['ad' => $tam['name']]);
    $eq('yedek panel: parolasız indirme reddedilir', [$k, $zipMi($o)], [302, false]);
    [$k, $o] = $istek('POST', $admin . '/yedekleme/indir', ['ad' => $tam['name'], 'parola' => 'yanlis-parola']);
    $eq('yedek panel: hatalı parola reddedilir ve sayılır', [$k, $zipMi($o), $hatalar() - $h0], [302, false, 2]);
    $db->query("DELETE FROM login_attempts WHERE ip = '192.0.2.77'"); // kilide takılmasın
    [$k, $o] = $istek('POST', $admin . '/yedekleme/indir', ['ad' => $tam['name'], 'parola' => ['Yedek-Parola-123']]);
    $eq('yedek panel: dizi biçimli parola uyarısız reddedilir', [$k, $zipMi($o), (bool) preg_match('/Warning|Notice|Array to string/', $o)], [302, false, false]);
    [$k, $o] = $istek('POST', $admin . '/yedekleme/indir', ['ad' => '../../app/config/config.php', 'parola' => 'Yedek-Parola-123']);
    $eq('yedek panel: yol geçişi reddedilir', [$k, str_contains($o, "'app_key'"), $zipMi($o)], [302, false, false]);
    [$k, $o] = $istek('POST', $admin . '/yedekleme/indir', ['ad' => $tam['name'], 'parola' => 'Yedek-Parola-123']);
    $govde = substr($o, 0, (int) strrpos($o, "\n@@KOD:"));
    $eq('yedek panel: doğru parolayla indirilir (birebir)', [$k, $zipMi($o), strlen($govde) === filesize((string) Backup::path($tam['name'])), $govde === file_get_contents((string) Backup::path($tam['name']))], [200, true, true, true]);
    [$k] = $istek('POST', $admin . '/yedekleme/sil', ['ad' => $tam['name'], 'parola' => 'yanlis-parola']);
    $eq('yedek panel: hatalı parolayla silinmez', [$k, Backup::path($tam['name']) !== null], [302, true]);
    [$k] = $istek('POST', $admin . '/yedekleme/sil', ['ad' => $tam['name'], 'parola' => 'Yedek-Parola-123'], $editorId);
    $eq('yedek panel: editör silemez', [$k, Backup::path($tam['name']) !== null], [302, true]);
    [$k] = $istek('POST', $admin . '/yedekleme/sil', ['ad' => $tam['name'], 'parola' => 'Yedek-Parola-123']);
    $eq('yedek panel: doğru parolayla silinir (bilgi dosyası dahil)', [$k, Backup::path($tam['name']), is_file($bdir . '/' . $tam['name'] . '.json')], [302, null, false]);
    $sayi = count(Backup::all());
    [$k, $o] = $istek('POST', $admin . '/yedekleme/olustur', ['tur' => 'sql']);
    $eq('yedek panel: oluştur (SQL)', [$k, count(Backup::all()) - $sayi, (bool) preg_match('/Warning|Fatal error|SQLSTATE/', $o)], [302, 1, false]);
    [$k] = $istek('POST', $admin . '/yedekleme/olustur', ['tur' => 'gecersiz']);
    $eq('yedek panel: geçersiz tür reddedilir', [$k, count(Backup::all()) - $sayi], [302, 1]);
    // Arka plan: istek kuyruğa yazılır (0600), CLI (app/cli/yedek.php; cron) alır
    [$k, $o] = $istek('POST', $admin . '/yedekleme/olustur', ['tur' => 'dosya', 'arka' => '1']);
    $kuyruk = Backup::queued();
    $eq('yedek panel: arka planda → kuyruk', [$k, count($kuyruk), $kuyruk[0]['type'] ?? '', isset($kuyruk[0]) ? fileperms($bdir . '/' . $kuyruk[0]['file']) & 0777 : 0, count(Backup::all()) - $sayi], [302, 1, 'dosya', 0600, 1]);
    [$k, $o] = $istek('GET', $admin . '/yedekleme');
    $eq('yedek panel: kuyruk sayfada görünür', [$k, str_contains($o, 'Kuyrukta bekleyen 1 yedek')], [200, true]);
    $cli = (string) shell_exec(escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($root . '/app/cli/yedek.php') . ' 2>&1');
    $eq('yedek CLI: kuyruğu işler', [str_contains($cli, 'tamam: yedek-dosya-'), Backup::queued(), count(Backup::all()) - $sayi], [true, [], 2]);
    $cli = (string) shell_exec(escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($root . '/app/cli/yedek.php') . ' 2>&1');
    $eq('yedek CLI: kuyruk boşken sessiz', $cli, '');
    $eq('yedek: sayı/boyut uyarısı eşik altında yok', Backup::storageWarning(), null);
    $denetim = array_map('strval', $db->pdo()->query("SELECT action FROM audit_log WHERE action LIKE 'yedek%'")->fetchAll(PDO::FETCH_COLUMN));
    $eq('yedek panel: denetim kaydı', array_values(array_intersect(['yedek_olustur', 'yedek_indir', 'yedek_sil', 'yedek_parola_hatali', 'yedek_gecersiz_ad', 'yedek_kuyruk'], array_unique($denetim))),
        ['yedek_olustur', 'yedek_indir', 'yedek_sil', 'yedek_parola_hatali', 'yedek_gecersiz_ad', 'yedek_kuyruk']);
    $eq('yedek panel: denetimde parola yok', (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '%Yedek-Parola%' OR detail LIKE '%yanlis-parola%'"), 0);
} finally {
    @unlink($script);
    $db->query("DELETE FROM login_attempts WHERE ip = '192.0.2.77'");
    $db->query('DELETE FROM admins WHERE id IN (?, ?)', [$adminId, $editorId]);
    $temizle();
}

// ---------- Saklama süresi: RETENTION_DAYS günden eski panel yedekleri bakım görevinde silinir ----------
// Yaş, bilgi dosyasındaki oluşturma anı ile dosya zamanından eski olanıdır; ad desenine uymayan dosyaya ve kuyruğa dokunulmaz.
$ssNow = time();
$ssGun = Backup::RETENTION_DAYS * 86400;
$ssYaz = static function (string $tur, int $olusma, ?int $metaZaman, string $uz) use ($bdir): string {
    $ad = 'yedek-' . $tur . '-' . date('Y-m-d-Hi', $olusma) . '-' . bin2hex(random_bytes(6)) . '.' . $uz;
    file_put_contents($bdir . '/' . $ad, 'x');
    touch($bdir . '/' . $ad, $olusma);
    if ($metaZaman !== null) {
        file_put_contents($bdir . '/' . $ad . '.json', json_encode(['created_at' => date('Y-m-d H:i:s', $metaZaman)]));
    }
    return $ad;
};
try {
    Backup::ensureDir();
    $ssEski = $ssYaz('tam', $ssNow - $ssGun - 3600, $ssNow - $ssGun - 3600, 'zip');
    $ssTaze = $ssYaz('sql', $ssNow - $ssGun + 3600, $ssNow - $ssGun + 3600, 'sql.gz');
    $ssMetaYeni = $ssYaz('dosya', $ssNow - 20 * 86400, $ssNow - 60, 'zip');   // bilgi dosyası "yeni" dese de dosya eski
    $ssMetasiz = $ssYaz('sql', $ssNow - $ssGun - 60, null, 'sql');
    $ssBugun = $ssYaz('tam', $ssNow - 120, $ssNow - 120, 'zip');
    file_put_contents($bdir . '/notlar.txt', 'x');
    touch($bdir . '/notlar.txt', $ssNow - 40 * 86400);
    file_put_contents($bdir . '/.kuyruk-20260101000000-abcdef01.json', '{}');
    touch($bdir . '/.kuyruk-20260101000000-abcdef01.json', $ssNow - 40 * 86400);
    $ssSilinen = Backup::pruneExpired($ssNow);
    sort($ssSilinen);
    $ssBek = [$ssEski, $ssMetaYeni, $ssMetasiz];
    sort($ssBek);
    $eq('yedek saklama: süresi dolan silinir (bilgi dosyasıyla), taze ve ad desenine uymayan kalır', [
        $ssSilinen === $ssBek,
        array_map(static fn ($b) => $b['name'], Backup::all()) === [$ssBugun, $ssTaze],
        is_file($bdir . '/' . $ssEski . '.json'), is_file($bdir . '/notlar.txt'), is_file($bdir . '/.kuyruk-20260101000000-abcdef01.json'),
        Backup::pruneExpired($ssNow),
    ], [true, true, false, true, true, []]);
    $eq('yedek saklama: bakım görevi siler, panel metni süreyi söyler', [
        str_contains((string) file_get_contents($root . '/app/cli/bakim.php'), 'Backup::pruneExpired('),
        str_contains((string) file_get_contents($root . '/app/views/admin/backup/index.php'), 'Backup::RETENTION_DAYS ?> gün saklanır'),
    ], [true, true]);
} finally {
    $temizle();
}
