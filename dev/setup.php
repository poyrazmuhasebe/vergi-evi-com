<?php
declare(strict_types=1);

/**
 * Yerel geliştirme kurulumu (yalnızca CLI). Yerel veritabanı varsayılan olarak MariaDB/MySQL'dir (dev/mariadb-baslat.ps1).
 *   php -c dev/php-dev.ini dev/setup.php          -> config.php yoksa oluşturur (MariaDB 127.0.0.1:3307; parolayı siz yazarsınız);
 *                                                    veritabanı boşsa şemayı + başlangıç verisini canlıdaki kurulum sihirbazının
 *                                                    yoluyla (database.sql → Installer::import) yükler, bekleyen migration'ları uygular
 *   php -c dev/php-dev.ini dev/setup.php --fresh  -> TÜM tabloları silip baştan kurar (MySQL'de yalnız 127.0.0.1/localhost hedefe izin verilir;
 *                                                    SQLite'te dosyayı siler)
 *   php -c dev/php-dev.ini dev/setup.php --sqlite -> config.php yoksa eski SQLite kurulumuyla oluşturur (isteğe bağlı)
 *   php -c dev/php-dev.ini dev/setup.php --admin kullanici Parola123x  -> yerel yönetici oluşturur
 * Ayrıca database/database.sql dosyasını (schema + seed) yeniden üretir; cPanel'de içe aktarılan dosya budur.
 */
if (PHP_SAPI !== 'cli') {
    exit("Yalnızca komut satırından çalışır.\n");
}

$root = dirname(__DIR__);
$configFile = $root . '/app/config/config.php';

// 0) seed.sql üret (dev/seed-data.php → standart, MySQL ve SQLite uyumlu INSERT'ler)
$d = require __DIR__ . '/seed-data.php';

/*
 * Araç meta dosyaları (app/tools/<modul>/meta.php) seed verisinin üzerine yazılır.
 * Böylece her araç kendi klasöründe kayıt bilgisini taşır ve araçlar ortak dosyaya dokunmadan geliştirilir.
 * meta.php şunu döndürür:
 *   ['slug' => 'kdv-tevkifat-hesaplama', 'module' => 'kdvtevkifat', 'status' => 'live'|'beta', 'is_active' => 1,
 *    'name' => ?, 'menu_label' => ?, 'short_desc' => ?, 'intro' => ?, 'content' => '<h2>…', 'faq' => [['q'=>…,'a'=>…]],
 *    'settings' => [['anahtar', 'değer', 'Etiket', sıra], …]]   // Yıllık Parametreler grubuna eklenir
 */
$metas = [];
foreach (glob(dirname(__DIR__) . '/app/tools/*/meta.php') ?: [] as $mf) {
    $m = require $mf;
    if (is_array($m) && !empty($m['slug'])) {
        $metas[$m['slug']] = $m + ['module' => basename(dirname($mf))];
    }
}
foreach ($d['tools'] as &$t) {
    $m = $metas[$t[1]] ?? null;
    if ($m) {
        $t[2] = $m['module'];
        foreach (['name' => 3, 'menu_label' => 4, 'short_desc' => 5, 'icon' => 6, 'status' => 7, 'is_active' => 8] as $k => $idx) {
            if (isset($m[$k])) {
                $t[$idx] = $m[$k];
            }
        }
        $d['toolContent'][$t[1]] = [$m['content'] ?? '', $m['faq'] ?? []];
    }
}
unset($t);
// Arama anahtar kelimeleri (tools.keywords): database/content/arama-anahtar-kelimeleri.php; meta.php'deki 'keywords' önceliklidir.
$keywords = require $root . '/database/content/arama-anahtar-kelimeleri.php';
foreach ($metas as $slug => $m) {
    if (isset($m['keywords']) && (is_string($m['keywords']) || is_array($m['keywords']))) {
        $keywords[$slug] = is_array($m['keywords']) ? implode(', ', array_map('strval', array_filter($m['keywords'], 'is_scalar'))) : $m['keywords'];
    }
}
$knownSettings = array_column($d['settings'], 0);
foreach ($metas as $m) {
    foreach ($m['settings'] ?? [] as $s) {
        if (!in_array($s[0], $knownSettings, true)) {
            $d['settings'][] = [$s[0], (string) $s[1], 'parametreler', $s[2], 'text', (int) ($s[3] ?? 50)];
            $knownSettings[] = $s[0];
        }
    }
}
$q = static fn ($v): string => $v === null ? 'NULL' : (is_int($v) ? (string) $v : "'" . str_replace("'", "''", (string) $v) . "'");
// Şemadaki VARCHAR(n) sınırları: SQLite uzunluğu uygulamaz, MySQL strict modda "Data too long" ile içe aktarımı keser.
$limits = [];
$schemaText = (string) file_get_contents($root . '/database/schema.sql');
preg_match_all('/CREATE TABLE (\w+) \((.*?)\n\)/s', $schemaText, $tbls, PREG_SET_ORDER);
foreach ($tbls as [, $tname, $body]) {
    preg_match_all('/^\s*(\w+) (?:VAR)?CHAR\((\d+)\)/m', $body, $cm, PREG_SET_ORDER);
    foreach ($cm as [, $col, $n]) {
        $limits[$tname][$col] = (int) $n;
    }
}
$lengthErrors = [];
$ins = static function (string $table, array $cols, array $rows) use ($q, $limits, &$lengthErrors): string {
    $out = '';
    foreach ($rows as $r) {
        foreach ($cols as $i => $col) {
            $max = $limits[$table][$col] ?? null;
            if ($max !== null && is_string($r[$i] ?? null) && mb_strlen($r[$i]) > $max) {
                $lengthErrors[] = "{$table}.{$col} en fazla {$max} karakter, " . mb_strlen($r[$i]) . ' geldi: ' . mb_substr($r[$i], 0, 60) . '…';
            }
        }
        $out .= 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_map($q, $r)) . ");\n";
    }
    return $out . "\n";
};
$now = $d['now'];
$sql = "-- dev/seed-data.php'den üretildi. Elle düzenlemeyin; dev/setup.php ile yeniden üretin.\n\n";
// default_value = başlangıç değeri (panelde "Varsayılan: …" ve "Varsayılana dön"; migration 0041)
$sql .= $ins('settings', ['skey', 'svalue', 'sgroup', 'label', 'stype', 'sort_order', 'default_value', 'updated_at'], array_map(static fn ($s) => [...$s, $s[1], $now], $d['settings']));
// Kategori giriş içerikleri (database/content/kategori-icerikleri.php; mevcut kurulumlara migration 0036)
$katIcerik = require $root . '/database/content/kategori-icerikleri.php';
$sql .= $ins('tool_categories', ['id', 'slug', 'name', 'short_desc', 'icon', 'sort_order', 'is_active', 'content', 'updated_at'],
    array_map(static fn ($c) => [...$c, 1, (string) ($katIcerik[$c[1]] ?? ''), $now], $d['categories']));
$sql .= $ins('tools', ['category_id', 'slug', 'module', 'name', 'menu_label', 'short_desc', 'icon', 'status', 'is_active', 'is_featured', 'sort_order', 'content', 'faq_json', 'keywords', 'updated_at', 'created_at'],
    array_map(static function ($t) use ($d, $now, $keywords) {
        [$content, $faq] = $d['toolContent'][$t[1]] ?? ['', []];
        return [...$t, $content, json_encode($faq, JSON_UNESCAPED_UNICODE), (string) ($keywords[$t[1]] ?? ''), $now, $now];
    }, $d['tools']));
// Bölüm sayfası kategorileri (database/content/oran-kategorileri.php; mevcut kurulumlara migration 0067): sıralı id, sayfa → category_id.
$pcRows = [];
$pcOf = [];
foreach ($d['pageCategories']['kategoriler'] as $pcSec => $pcList) {
    foreach ($pcList as [$pcSlug, $pcName, $pcSort, $pcPages]) {
        $pcId = count($pcRows) + 1;
        $pcRows[] = [$pcId, $pcSec, $pcSlug, $pcName, $pcSort, $now, $now];
        foreach ($pcPages as $pcPage) {
            $pcOf[$pcSec . '/' . $pcPage] = $pcId;
        }
    }
}
// Rehber konuları + oran kart değerleri / öne çıkanlar (database/content/kart-degerleri.php; mevcut kurulumlara migration 0071)
$kd = require $root . '/database/content/kart-degerleri.php';
foreach ($kd['rehber_konulari'] as [$pcSlug, $pcName, $pcSort, $pcPages]) {
    $pcId = count($pcRows) + 1;
    $pcRows[] = [$pcId, 'rehber', $pcSlug, $pcName, $pcSort, $now, $now];
    foreach ($pcPages as $pcPage) {
        $pcOf['rehber/' . $pcPage] = $pcId;
    }
}
$sql .= $ins('page_categories', ['id', 'section', 'slug', 'name', 'sort_order', 'created_at', 'updated_at'], $pcRows);
// Sayfa satırı: [slug, başlık, içerik, sıra, bölüm?]; bölüm sayfaları alt bilgide gösterilmez.
$sql .= $ins('pages', ['slug', 'title', 'content', 'sort_order', 'section', 'is_active', 'show_in_footer', 'updated_at', 'category_id', 'show_in_menu', 'card_value', 'is_featured'],
    array_map(static fn ($p) => [$p[0], $p[1], $p[2], $p[3], $p[4] ?? '', 1, ($p[4] ?? '') === '' ? 1 : 0, $now,
        $pcOf[($p[4] ?? '') . '/' . $p[0]] ?? null,
        in_array($p[0], $d['pageCategories']['menu_gizli'][$p[4] ?? ''] ?? [], true) ? 0 : 1,
        ($p[4] ?? '') === 'oranlar' ? ($kd['kart'][$p[0]] ?? null) : null,
        ($p[4] ?? '') === 'oranlar' && in_array($p[0], $kd['one_cikan'], true) ? 1 : 0], $d['pages']));
$sql .= $ins('menu_items', ['id', 'location', 'parent_id', 'label', 'url', 'item_type', 'sort_order', 'is_active', 'new_tab'], array_map(static fn ($m) => [...$m, 1, 0], $d['menu']));
// Kurum numaraları rehberi (database/content/kurum-numaralari; App\Core\KurumRehberi ile birleştirilir)
require_once $root . '/app/core/KurumRehberi.php';
$kr = App\Core\KurumRehberi::build($root . '/database/content/kurum-numaralari');
$sql .= $ins('kurumlar', ['id', 'ad', 'tur', 'il', 'ilce', 'kod', 'adres', 'eposta', 'web', 'aciklama', 'kaynak_turu', 'kaynak', 'is_active', 'sort_order', 'updated_at'],
    array_map(static fn ($k) => [...array_values($k), $now], $kr['kurumlar']));
$sql .= $ins('kurum_numaralari', ['id', 'kurum_id', 'birim', 'telefon', 'dahili', 'aciklama', 'kaynak_turu', 'gizli', 'sort_order', 'updated_at'],
    array_map(static fn ($n) => [...array_values($n), $now], $kr['numaralar']));
// Aylık GİB kontrolünün başlangıç görüntüsü (migration 0141'in dondurulmuş verisi): yeni kurulum yükseltilmiş kurulumla aynı başlar.
$sql .= $ins('kurum_rehberi_kaynak', ['il', 'veri', 'birim_sayisi', 'kurum_sayisi', 'satir_sayisi', 'tarama', 'updated_at'],
    array_map(static function (string $il, string $json) use ($now): array {
        $g = json_decode($json, true);
        return [$il, $json, (int) $g['birim_sayisi'], count($g['kurumlar']),
            array_sum(array_map(static fn ($k) => count($k['satirlar']), $g['kurumlar'])), '2026-12-19 19:49:00', $now];
    }, array_keys($krk = require $root . '/database/migrations/veri/0141_kurum_rehberi_kaynak.php'), $krk));
// Beyanname ve ödeme takvimi (database/content/beyanname-takvimi-*.php: 2026-aralik, 2027 …; App\Core\Takvim/TakvimUretici ile hesaplanır;
// mevcut kurulumlara migration 0012 ve yeni dosya başına bir migration, ör. 0072 — Takvim::importMissing)
require_once $root . '/app/core/Takvim.php';
require_once $root . '/app/core/TakvimUretici.php';
$sql .= $ins('takvim', ['id', 'tarih', 'baslik', 'aciklama', 'tur', 'arac_slug', 'kaynak', 'is_active', 'sort_order', 'created_at', 'updated_at'],
    array_map(static fn ($r, $i) => [$i + 1, $r['tarih'], $r['baslik'], $r['aciklama'], $r['tur'], $r['arac_slug'], $r['kaynak'], 1, $r['sort_order'], $now, $now],
        $takvimRows = App\Core\Takvim::seedRows(), array_keys($takvimRows)));
// SEO başlık ve açıklamaları (database/content/seo.php; mevcut kurulumlara migration 0009). Yılsız adrese taşınan sayfaların
// (App\Core\Seo::MOVED_PAGES) eski anahtarı içerik dosyasında kalmışsa yeni anahtara çevrilir (yeni anahtar varsa o geçerli).
$seoMoved = static function (array $rows): array {
    foreach (App\Core\Seo::MOVED_PAGES as $map) {
        foreach ($map as $old => $new) {
            if (isset($rows['page:' . $old]) && !isset($rows['page:' . $new])) {
                $rows['page:' . $new] = $rows['page:' . $old];
            }
            unset($rows['page:' . $old]);
        }
    }
    return $rows;
};
$sql .= $ins('seo_meta', ['route_key', 'title', 'description', 'updated_at'],
    array_map(static fn ($k, $v) => [$k, $v[0], $v[1], $now], array_keys($seoRows = $seoMoved(require $root . '/database/content/seo.php')), $seoRows));
$sql .= $ins('media', ['mkey', 'title', 'mgroup', 'default_path', 'alt_text', 'width', 'height', 'usage_note', 'sort_order', 'updated_at'], array_map(static fn ($m) => [...$m, $now], $d['media']));
// Dönemli parametre değerleri (database/content/param-donemleri.php; mevcut kurulumlara migration 0015)
$sql .= $ins('param_values', ['skey', 'valid_from', 'svalue', 'status', 'note', 'updated_at'],
    array_map(static fn ($p) => [$p[0], $p[1], $p[2], $p[3], $p[4], $now], $d['paramValues'] ?? []));
// Pilot hesaplama formülleri (app/tools/<modul>/formul.json → sürüm 1, yayında; mevcut kurulumlara migration 0038).
// Tanım burada yalnız derlenir (veritabanı yok); test vakalarını dev/tests/formul.php doğrular.
foreach (['Hata', 'DogrulamaHatasi', 'Ayristirici', 'Degerlendirici', 'Tanim'] as $fc) {
    require_once $root . '/app/core/formul/' . $fc . '.php';
}
$formulRows = [];
$formulSurumRows = [];
$toolNames = array_column($d['tools'], 3, 2);
foreach (glob($root . '/app/tools/*/formul.json') ?: [] as $ff) {
    $fm = basename(dirname($ff));
    $fk = App\Core\Formul\Tanim::derle((array) json_decode((string) file_get_contents($ff), true))['kaynak'];
    $fid = count($formulRows) + 1;
    $formulRows[] = [$fid, $fm, (string) ($toolNames[$fm] ?? $fm), 1, $now, $now];
    $formulSurumRows[] = [$fid, $fid, 1, (string) json_encode($fk, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), 'Sistem', 0,
        'İlk sürüm: koddaki hesabın formül karşılığı (kurulum verisi).', 1, count($fk['testler']) . ' test (dev/tests/formul.php ile doğrulandı)', null, 1, $now];
}
$sql .= $ins('formuller', ['id', 'arac_slug', 'ad', 'yayindaki_surum', 'olusturma', 'guncelleme'], $formulRows);
$sql .= $ins('formul_surumleri', ['id', 'formul_id', 'surum_no', 'tanim', 'degistiren', 'admin_id', 'notu', 'testler_gecti', 'test_ozeti', 'test_sonucu', 'yayinda', 'olusturma'], $formulSurumRows);
// Otomatik güncelleme kaynak ayarları (migration 0080 ve 0085 ile aynı; satırı olmayan kaynak varsayılan aktif=1, otomatik_uygula=0):
// tuik_endeks otomatik, tcmb_evds_endeks pasif, gib_takvim öneri (otomatik kapalı), gib_takvim_teyit otomatik.
$sql .= $ins('guncelleme_kaynak', ['kod', 'aktif', 'otomatik_uygula', 'son_durum', 'son_mesaj', 'updated_at'], [
    ['tuik_endeks', 1, 1, '', '', $now], ['tcmb_evds_endeks', 0, 0, '', '', $now],
    ['gib_takvim', 1, 0, '', '', $now], ['gib_takvim_teyit', 1, 1, '', '', $now],
]);
// Sohbet asistanı içeriği (database/content/asistan.php; mevcut kurulumlara migration 0114 — App\Core\Asistan\Tohum::uygula).
// Dosya yoksa tablolar boş kalır; içerik gelince setup yeniden çalıştırılır (--sync geliştirme veritabanına eksikleri ekler).
require_once $root . '/app/core/asistan/Tohum.php';
$asistan = App\Core\Asistan\Tohum::satirlar(App\Core\Asistan\Tohum::oku(), $now);
$sql .= $ins('asistan_dugum', ['id', 'anahtar', 'mesajlar', 'aktif', 'sira', 'updated_at'], $asistan['dugum']);
$sql .= $ins('asistan_secenek', ['id', 'dugum_id', 'etiket', 'tur', 'hedef', 'sira'], $asistan['secenek']);
$sql .= $ins('asistan_niyet', ['id', 'anahtar', 'ifadeler', 'dugum_anahtar', 'oncelik', 'aktif', 'updated_at'], $asistan['niyet']);
// Şema zaten en güncel hâliyle oluşturulduğu için mevcut tüm migration'lar "uygulandı" sayılır.
$migs = [];
foreach (glob($root . '/database/migrations/*.php') ?: [] as $mf) {
    if (preg_match('/^(\d{4})_/', basename($mf), $mm)) {
        $md = require $mf;
        $migs[] = [$mm[1], (string) ($md['description'] ?? ''), $now];
    }
}
sort($migs);
$sql .= $ins('schema_migrations', ['version', 'description', 'applied_at'], $migs);
if ($lengthErrors) {
    fwrite(STDERR, "HATA: başlangıç verisi şema sınırlarını aşıyor (MySQL içe aktarımı başarısız olur):\n - " . implode("\n - ", $lengthErrors) . "\n");
    exit(1);
}
file_put_contents($root . '/database/seed.sql', $sql);
echo "database/seed.sql üretildi.\n";

// 1) database.sql üret
$schema = (string) file_get_contents($root . '/database/schema.sql');
$seed = (string) file_get_contents($root . '/database/seed.sql');
file_put_contents($root . '/database/database.sql',
    "-- Bu dosya dev/setup.php tarafından schema.sql + seed.sql birleştirilerek üretilir. Elle düzenlemeyin.\n" .
    "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n" .
    // Dizgeler standart SQL ile ('' kaçışı) yazılır; MySQL'in varsayılan modunda ters eğik çizgi kaçış sayılır ve
    // JSON içindeki \" dizileri bozulur. Bu oturum ayarı MySQL'i SQLite ile aynı (standart) davranışa getirir.
    // TRIM: sunucunun sql_mode'u boşsa (bazı paylaşımlı hostinglerde) değer ',NO_BACKSLASH_ESCAPES' diye başlamasın.
    "SET SESSION sql_mode = TRIM(BOTH ',' FROM CONCAT(@@SESSION.sql_mode, ',NO_BACKSLASH_ESCAPES'));\n\n" .
    $schema . "\n\n" . $seed . "\n\nSET FOREIGN_KEY_CHECKS = 1;\n");
echo "database/database.sql üretildi.\n";

// 2) Yerel config (yoksa): varsayılan yerel MariaDB (dev/mariadb-baslat.ps1); --sqlite ile eski SQLite kurulumu.
$useSqlite = in_array('--sqlite', $argv, true);
if (!is_file($configFile)) {
    $cfg = (string) file_get_contents($root . '/app/config/config.sample.php');
    $cfg = str_replace("'env' => 'production'", "'env' => 'development'", $cfg);
    if ($useSqlite) {
        $cfg = str_replace("'driver'   => 'mysql'", "'driver'   => 'sqlite'", $cfg);
    } else {
        $cfg = str_replace(["'host'     => 'localhost'", "'port'     => 3306", "'name'     => 'cpanelkullanici_muhasebe'", "'user'     => 'cpanelkullanici_dbuser'"],
            ["'host'     => '127.0.0.1'", "'port'     => 3307", "'name'     => 'muhasebe'", "'user'     => 'muhasebe'"], $cfg);
        $cfg = str_replace("'test_name' => ''", "'test_name' => 'muhasebe_test'", $cfg);
    }
    $cfg = str_replace('BURAYA-64-KARAKTERLIK-RASTGELE-DEGER', bin2hex(random_bytes(32)), $cfg);
    $cfg = str_replace('KURULUM-ANAHTARI-DEGISTIRIN', 'yerel-' . bin2hex(random_bytes(6)), $cfg);
    file_put_contents($configFile, $cfg);
    if ($useSqlite) {
        echo "app/config/config.php oluşturuldu (SQLite, development).\n";
    } else {
        echo "app/config/config.php oluşturuldu (MariaDB 127.0.0.1:3307, development). db.pass alanına yerel parolayı yazıp komutu tekrar çalıştırın.\n";
        exit(0);
    }
}

require $root . '/app/bootstrap.php';

use App\Core\Config;
use App\Core\Database;

$fresh = in_array('--fresh', $argv, true);
if (Config::get('db.driver') === 'sqlite') {
    $dbPath = $root . '/' . Config::get('db.sqlite_path', 'storage/database.sqlite');
    if ($fresh && is_file($dbPath)) {
        unlink($dbPath);
        @unlink($dbPath . '-wal');
        @unlink($dbPath . '-shm');
        echo "Eski SQLite veritabanı silindi.\n";
    }
    $isNew = !is_file($dbPath);
    $db = Database::instance();

    /** MySQL sözdizimini SQLite'a uyarlar (şema bilerek sade tutuldu). */
    function to_sqlite(string $sql): string
    {
        $sql = preg_replace('/--[^\n]*\n/', "\n", $sql) ?? $sql;
        $sql = preg_replace('/\)\s*ENGINE=[^;]+;/i', ');', $sql) ?? $sql;
        $sql = preg_replace('/(\w+)\s+INT UNSIGNED NOT NULL AUTO_INCREMENT/i', '$1 INTEGER PRIMARY KEY AUTOINCREMENT', $sql) ?? $sql;
        $sql = preg_replace('/,\s*PRIMARY KEY \(id\)/i', '', $sql) ?? $sql;
        $sql = preg_replace('/,\s*UNIQUE KEY (\w+) \(([^)]+)\)/i', ', UNIQUE ($2)', $sql) ?? $sql;
        $sql = preg_replace('/,\s*KEY \w+ \([^)]+\)/i', '', $sql) ?? $sql;
        $sql = str_ireplace(['INT UNSIGNED', 'TINYINT', 'MEDIUMTEXT', 'DATETIME'], ['INTEGER', 'INTEGER', 'TEXT', 'TEXT'], $sql);
        $sql = preg_replace('/SET (NAMES|FOREIGN_KEY_CHECKS)[^;]*;/i', '', $sql) ?? $sql;
        return $sql;
    }

    if ($isNew || $fresh) {
        $db->pdo()->exec(to_sqlite($schema));
        $db->pdo()->exec(to_sqlite($seed));
        echo "SQLite şeması ve başlangıç verisi yüklendi: {$dbPath}\n";
    } else {
        echo "Mevcut SQLite veritabanı korunuyor (sıfırlamak için --fresh).\n";
    }
} else {
    // MySQL/MariaDB: şema canlıdaki kurulum sihirbazının yoluyla (database.sql → Installer::import) kurulur.
    require __DIR__ . '/_mysql.php';
    $dbCfg = (array) Config::get('db', []);
    $pdo = dev_mysql_pdo($dbCfg);
    $tables = dev_mysql_tables($pdo);
    if ($fresh && $tables) {
        dev_mysql_assert_local($dbCfg, '--fresh (tüm tabloları silme)');
        echo dev_mysql_drop_all($pdo) . ' tablo silindi (' . $dbCfg['name'] . ").\n";
        $tables = [];
    }
    if (!$tables) {
        $r = dev_mysql_install($pdo, $root);
        echo "MySQL şeması ve başlangıç verisi yüklendi ({$dbCfg['name']}): {$r['tables']} tablo, {$r['inserts']} satır.\n";
    } else {
        echo 'Mevcut MySQL veritabanı korunuyor (' . $dbCfg['name'] . ', ' . count($tables) . " tablo; sıfırlamak için --fresh).\n";
    }
    unset($pdo);
    $db = Database::instance();
}

// Mevcut veritabanında bekleyen sürüm güncellemeleri (canlıda: Yönetim → Kod ile eşitle).
$mig = App\Core\Migrator::run();
if ($mig['applied']) {
    echo 'Veritabanı güncellemeleri uygulandı: ' . implode(', ', $mig['applied']) . "\n";
}
if ($mig['error'] !== null) {
    echo 'Veritabanı güncellemesi HATASI: ' . $mig['error'] . "\n";
    exit(1);
}

// --sync: mevcut veritabanına yalnızca EKSİK ayar, kategori, araç ve görsel kayıtlarını ekler (var olanlara dokunmaz).
if (in_array('--sync', $argv, true)) {
    $added = 0;
    $now = $d['now'];
    foreach ($d['settings'] as $s) {
        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$s[0]])) {
            $db->insert('settings', ['skey' => $s[0], 'svalue' => $s[1], 'sgroup' => $s[2], 'label' => $s[3], 'stype' => $s[4], 'sort_order' => $s[5], 'default_value' => $s[1], 'updated_at' => $now]);
            $added++;
        }
    }
    foreach ($d['categories'] as $c) {
        if (!$db->value('SELECT 1 FROM tool_categories WHERE slug = ?', [$c[1]])) {
            $db->insert('tool_categories', ['slug' => $c[1], 'name' => $c[2], 'short_desc' => $c[3], 'icon' => $c[4], 'sort_order' => $c[5], 'is_active' => 1, 'updated_at' => $now]);
            $added++;
        }
    }
    // meta.php'si olan araçların kod tarafı alanları (modül, durum, içerik, SSS) güncellenir.
    foreach ($metas as $slug => $m) {
        $upd = ['module' => $m['module'], 'updated_at' => date('Y-m-d H:i:s')];
        $before = $db->fetch('SELECT * FROM tools WHERE slug = ?', [$slug]) ?: null;
        foreach (['status', 'is_active', 'name', 'menu_label', 'short_desc', 'intro', 'content'] as $k) {
            if (isset($m[$k])) {
                $upd[$k] = $m[$k];
            }
        }
        if (isset($m['faq'])) {
            $upd['faq_json'] = json_encode($m['faq'], JSON_UNESCAPED_UNICODE);
        }
        if ($before) {
            // İçerik tarihi (sitemap lastmod, JSON-LD dateModified) yalnız içerik/SSS/açıklama gerçekten değiştiyse ilerler.
            if ($before['content_updated_at'] !== null && App\Core\Seo::contentChanged($before, $upd)) {
                $upd['content_updated_at'] = date('Y-m-d H:i:s');
            }
            $db->update('tools', $upd, 'slug = :s', ['s' => $slug]);
            $added++;
        }
    }
    foreach ($d['tools'] as $t) {
        if (!$db->value('SELECT 1 FROM tools WHERE slug = ?', [$t[1]])) {
            $catId = $db->value('SELECT id FROM tool_categories WHERE slug = ?', [$d['categories'][array_search($t[0], array_column($d['categories'], 0), true)][1]]);
            [$content, $faq] = $d['toolContent'][$t[1]] ?? ['', []];
            $db->insert('tools', ['category_id' => $catId, 'slug' => $t[1], 'module' => $t[2], 'name' => $t[3], 'menu_label' => $t[4], 'short_desc' => $t[5],
                'icon' => $t[6], 'status' => $t[7], 'is_active' => $t[8], 'is_featured' => $t[9], 'sort_order' => $t[10],
                'content' => $content, 'faq_json' => json_encode($faq, JSON_UNESCAPED_UNICODE), 'keywords' => (string) ($keywords[$t[1]] ?? ''),
                'updated_at' => $now, 'created_at' => $now]);
            $added++;
        }
    }
    // Sohbet asistanı: içerik dosyasındaki eksik düğüm ve niyetler (var olanlara dokunulmaz)
    $as = App\Core\Asistan\Tohum::uygula($db);
    $added += $as['dugum'] + $as['niyet'];
    // Arama anahtar kelimesi boş olan araçlar doldurulur (panelden girilmiş değerler korunur).
    foreach ($keywords as $slug => $kw) {
        $db->query("UPDATE tools SET keywords = ? WHERE slug = ? AND keywords = ''", [mb_substr((string) $kw, 0, 500), (string) $slug]);
    }
    foreach ($d['media'] as $m) {
        if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', [$m[0]])) {
            $db->insert('media', ['mkey' => $m[0], 'title' => $m[1], 'mgroup' => $m[2], 'default_path' => $m[3], 'alt_text' => $m[4], 'width' => $m[5], 'height' => $m[6], 'usage_note' => $m[7], 'sort_order' => $m[8], 'updated_at' => $now]);
            $added++;
        }
    }
    // seed-data.php'de satırı olmayan, meta.php'sinde name + category bulunan araçlar: panelin "Kod ile eşitle" kuralıyla PASİF eklenir.
    $missing = [];
    foreach ($metas as $slug => $m) {
        if (isset($m['name'], $m['category']) && !$db->value('SELECT 1 FROM tools WHERE slug = ?', [$slug])) {
            $missing[] = $slug;
        }
    }
    if ($missing) {
        $r = App\Core\CodeSync::apply([], [], $missing);
        $added += $r['tools'];
        echo 'Pasif eklenen araçlar (panelden yayına alın): ' . implode(', ', $missing) . "\n";
    }
    // Boş içerik tarihleri: meta.php'nin son commit tarihi (git), sayfaların ilk yayın tarihi (App\Core\Seo::backfillContentDates)
    $bf = App\Core\Seo::backfillContentDates($db);
    if ($bf) {
        echo "İçerik tarihi doldurulan kayıt: {$bf}\n";
    }
    App\Core\CodeSync::diff(); // kodla eşit alanların eşitleme geçmişini kaydeder (panelde "güvenli" ayrımı için)
    echo "Eşitleme: {$added} eksik kayıt eklendi.\n";
}

$i = array_search('--admin', $argv, true);
if ($i !== false && isset($argv[$i + 1], $argv[$i + 2])) {
    $db->query('DELETE FROM admins WHERE username = ?', [$argv[$i + 1]]);
    $db->insert('admins', [
        'username' => $argv[$i + 1], 'name' => 'Yerel Yönetici', 'email' => '',
        'password_hash' => password_hash($argv[$i + 2], PASSWORD_DEFAULT), 'role' => 'admin',
        'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now(),
    ]);
    echo "Yerel yönetici oluşturuldu: {$argv[$i + 1]}\n";
}
App\Core\Cache::clear();
echo "Tamam. Sunucu: php -c dev/php-dev.ini -S localhost:8020 router.php\n";
