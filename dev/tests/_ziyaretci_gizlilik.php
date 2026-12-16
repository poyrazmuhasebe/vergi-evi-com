<?php
declare(strict_types=1);

/**
 * Gizlilik regresyon testleri.
 * KVKK Aydınlatma Metni, Gizlilik ve Çerez politikalarının söz verdiği davranışı uçtan uca ölçer:
 *  1) Metin ↔ kod tutarlılığı (7 gün kısaltma, 30 gün silme, 400 gün ziyaret özeti, VE_IC 90 gün; "anonim"/unvan yok) ve migration 0083
 *     (önceki varsayılan → yeni metin; panelde düzenlenmiş metinde yalnız ilgili parça; parça yoksa denetim notu; etiket).
 *  2) Günlük kimlik ertesi gün değişir; tuz silindikten sonra eski kimlik (yeni süreçte) yeniden üretilemez; tuz başka yerde kalmaz.
 *  3) 7 gün maskeleme ve 30 gün silme gerçekten çalışır (ayrıntı, sınır aşımı sayacı, ziyaret özeti kimliği); bakım cron'u çağırır.
 *  4) Uygulama yedeği (Backup: PDO ve mysqldump yolları, dosya yedeği) ziyaretçi verisini ve tuz/kuyruk dosyalarını içermez.
 *  5) Gerçek istekler (alt süreç, index.php): arama kaydında IP yok, sorgu ziyaret kaydına girmez; ziyaretçiye VE_IC konmaz;
 *     oturumsuz sayfalarda oturum (dolayısıyla Set-Cookie) açılmaz.
 *  6) Yerel geliştirme sunucusu (http://127.0.0.1:8020) çalışıyorsa gerçek HTTP yanıt başlıklarında Set-Cookie ölçülür.
 * Fikstürler yalnız belgelenmiş örnek adresler kullanır (192.0.2.x, 198.51.100.x, 203.0.113.x, 2001:db8::). dev/test-araclar.php yükler.
 */

use App\Core\Backup;
use App\Core\Cache;
use App\Core\Config;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\IcTrafik;
use App\Core\Ziyaretci\Kayit;
use App\Core\Ziyaretci\Kimlik;

$zgRoot = dirname(__DIR__, 2);
$zgYasal = require $zgRoot . '/database/content/yasal-metinler.php';
$zgKvkk = $zgYasal['kvkk-aydinlatma-metni'][1];
$zgGiz = $zgYasal['gizlilik-politikasi'][1];
$zgCerez = $zgYasal['cerez-politikasi'][1];

// ---------- 1) Metin ↔ kod tutarlılığı ----------
preg_match('#<tr><td>Ziyaret istatistiği ve site güvenliği \(çerezsiz\)</td>.*?</tr>#s', $zgKvkk, $zgSatir);
preg_match('#<h2>Ziyaret istatistiği \(çerezsiz\)</h2>.*?(?=<h2>)#s', $zgGiz, $zgBolum);
$zgSatir = $zgSatir[0] ?? '';
$zgBolum = $zgBolum[0] ?? '';
$eq('gizlilik metni: saklama süreleri koddaki sabitlerle aynı (7 gün kısaltma, 30 gün silme, 400 gün özet, VE_IC 90 gün)', [
    Depo::IP_TAM_GUN, Depo::SAKLAMA_GUN, Depo::ZIYARET_SAKLAMA_GUN, IcTrafik::GECERLILIK_GUN,
    str_contains($zgSatir, 'ilk ' . Depo::IP_TAM_GUN . ' gün'), str_contains($zgSatir, 'Ayrıntı kayıtları ' . Depo::SAKLAMA_GUN . ' gün; ardından otomatik silinir'),
    str_contains($zgSatir, Depo::ZIYARET_SAKLAMA_GUN . ' gün'), str_contains($zgBolum, Depo::IP_TAM_GUN . ' gün sonra kısaltılır'),
    str_contains($zgBolum, Depo::SAKLAMA_GUN . ' gün sonra otomatik silinir'), str_contains($zgBolum, '(' . Depo::ZIYARET_SAKLAMA_GUN . ' gün)'),
    str_contains($zgCerez, '<tr><td>' . IcTrafik::CEREZ . '</td>'), str_contains($zgCerez, IcTrafik::GECERLILIK_GUN . ' gün; panelden çıkışta silinir'),
], [7, 30, 400, 90, true, true, true, true, true, true, true, true]);
$eq('gizlilik metni: dil, site içi önceki sayfa yolu, dış kaynak alan adı, çerezsiz, yedek hariç ve eski şifreli yedekler yazılı', [
    str_contains($zgSatir, 'yalnızca ilk dil'), str_contains($zgSatir, 'o sayfanın yalnızca yolu'), str_contains($zgSatir, 'o sitenin yalnızca alan adı'),
    str_contains($zgSatir, 'Ziyaretçilere çerez konmaz'), str_contains($zgSatir, 'site yedeklerine alınmaz'), str_contains($zgSatir, 'şifreli yedeklerde eski kayıtlar'),
    str_contains($zgBolum, 'Ziyaretçilere bu amaçla çerez konmaz'), str_contains($zgBolum, 'site yedeklerine alınmaz'),
    str_contains($zgCerez, 'Sitenin kendi ziyaret istatistiği çerez kullanmaz'),
], [true, true, true, true, true, true, true, true, true]);
// Abartılı vaat ve unvan yok: değişen bölümlerde "anonim", "geri döndürülemez", "kişiyle ilişkilendirilemeyen" ve işleten unvanı geçmez
$zgDegisen = $zgSatir . $zgBolum . $zgCerez;
$eq('gizlilik metni: değişen bölümlerde "anonim" / "geri döndürülemez" / "ilişkilendirilemeyen" / mali müşavir / SMMM yok', [
    (bool) preg_match('/anonim|geri döndürülemez|ilişkilendirilemeyen|mali müşavir|SMMM/iu', $zgDegisen),
    str_contains($zgSatir, 'kimliği doğrudan belirlemeyen'), str_contains($zgBolum, 'kimliği doğrudan belirlemeyen'),
], [false, true, true]);

// Migration 0083 (yalnız veritabanında)
$zgDb = Database::instance();
$zgMig = require $zgRoot . '/database/migrations/0083_ziyaretci_kvkk_metinleri.php';
$zgSlug = ['kvkk-aydinlatma-metni', 'gizlilik-politikasi', 'cerez-politikasi'];
$zgSakla = [];
foreach ($zgSlug as $s) {
    $zgSakla[$s] = $zgDb->fetch('SELECT title, content FROM pages WHERE slug = ?', [$s]);
}
$zgEtiket = (string) $zgDb->value('SELECT label FROM settings WHERE skey = ?', ['ziyaretci_kaydi']);
$zgEskiEtiket = 'Çerezsiz ziyaretçi kaydı (Yönetim → Ziyaretçiler): IP, sayfa, cihaz, konum 30 gün tutulur; kapalıyken hiçbir istek kaydedilmez';
// Eski varsayılan metinler: yeni metinden 0083'ün parçaları geri çevrilerek kurulur (önceki sha256 ile birebir aynı olmalı)
$zgMigKaynak = (string) file_get_contents($zgRoot . '/database/migrations/0083_ziyaretci_kvkk_metinleri.php');
$zgParca = (static function (string $kaynak): array {
    // Migration dosyasındaki $metinler dizisini değerlendirmeden okumak yerine migration'ı sahte bir DB ile çalıştırmak gerekmez:
    // dizi, dosyadaki "$metinler = [ ... ];" bloğudur ve yalnız sabit dizgelerden oluşur.
    if (!preg_match('/\$metinler = (\[.*?\n        \]);/s', $kaynak, $m)) {
        return [];
    }
    return (array) eval('return ' . $m[1] . ';');
})($zgMigKaynak);
// 0108 (barındırma yeri, şifreli yedekler, VE_TC çerezi) sonradan eklendi: önceki metin kurulurken 0108'in parçaları da geri çevrilir
$zg108 = preg_match('/\$metinler = (\[.*?\n        \]);/s', (string) file_get_contents(ROOT_PATH . '/database/migrations/0108_yasal_metinler_yedek_barindirma_ve_cihaz_cerezi.php'), $zgM108)
    ? (array) eval('return ' . $zgM108[1] . ';') : [];
// 0109 (site duyuruları) Çerez Politikası'na bir tarayıcı deposu satırı ekledi: o da geri çevrilir
$zgSatir0109 = preg_match('/\$satir = \'(.*?)\';/', (string) file_get_contents(ROOT_PATH . '/database/migrations/0109_site_duyurulari.php'), $zgM109)
    ? stripslashes($zgM109[1]) : '';
$zgGeri108 = static function (string $slug, string $c) use ($zg108, $zgSatir0109): string {
    if ($slug === 'cerez-politikasi' && $zgSatir0109 !== '') {
        $c = str_replace("\n" . $zgSatir0109, '', $c);
    }
    // 0115 (yardım penceresi satırı, paragrafı ve bölümü) sonradan eklendi: önceki metinden çıkarılır
    $c = (string) preg_replace(['#<tr><td>Yardım penceresi</td>.*?</tr>\n#s', '#<p><strong>Yardım penceresi:</strong>.*?</p>\n#s', '#<h2>Yardım penceresi</h2>\n<p>.*?</p>\n#s'], '', $c);
    foreach ($zg108[$slug]['parcalar'] ?? [] as [, $capa, $parca]) {
        $c = str_replace($parca, $capa, $c);
    }
    return $c;
};
$zgOnce = array_combine($zgSlug, array_map(static fn (string $s): string => $zgGeri108($s, $zgYasal[$s][1]), $zgSlug));
$zgEski = [];
foreach ($zgParca as $s => $m) {
    $c = $zgOnce[$s];
    foreach ($m['parcalar'] as [, $eskiP, $yeniP]) {
        $c = str_replace($yeniP, $eskiP, $c);
    }
    $zgEski[$s] = $c;
}
$eq('migration 0083: eski parçalar yeni metinde birer kez; geri çevrilen metin önceki varsayılanın sha256\'sına eşit', array_map(
    static fn (string $s): bool => isset($zgParca[$s], $zgEski[$s]) && hash('sha256', rtrim($zgEski[$s])) === $zgParca[$s]['onceki']
        && !array_filter($zgParca[$s]['parcalar'], static fn (array $p): bool => substr_count($zgYasal[$s][1], $p[2]) !== 1),
    $zgSlug), [true, true, true]);
try {
    // a) Önceki varsayılan → yeni metin; eski etiket → yeni etiket
    foreach ($zgEski as $s => $c) {
        $zgDb->query('UPDATE pages SET content = ? WHERE slug = ?', [$c, $s]);
    }
    $zgDb->query('UPDATE settings SET label = ? WHERE skey = ?', [$zgEskiEtiket, 'ziyaretci_kaydi']);
    $zgMig['up']($zgDb);
    $zgYeniEtiket = (string) $zgDb->value('SELECT label FROM settings WHERE skey = ?', ['ziyaretci_kaydi']);
    $eq('migration 0083: önceki varsayılan metinler yeniye döner; etiket "7 gün … 30 gün" olur', [
        array_map(static fn (string $s): bool => $zgDb->value('SELECT content FROM pages WHERE slug = ?', [$s]) === $zgYasal[$s][1], $zgSlug),
        str_contains($zgYeniEtiket, '7 gün sonra kısaltılır') && str_contains($zgYeniEtiket, '30 gün sonra silinir'), str_contains($zgYeniEtiket, '30 gün tutulur'),
    ], [[true, true, true], true, false]);
    // b) Panelde düzenlenmiş metin (başka paragraf eklenmiş, CRLF): yalnız ilgili parçalar değişir, eklenen paragraf korunur
    $zgEk = "\r\n<p>Panelden eklenen paragraf.</p>";
    foreach ($zgEski as $s => $c) {
        $zgDb->query('UPDATE pages SET content = ? WHERE slug = ?', [str_replace("\n", "\r\n", $c) . $zgEk, $s]);
    }
    $zgDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0083:%'");
    $zgMig['up']($zgDb);
    $zgMig['up']($zgDb); // ikinci koşu: değişiklik/not yok
    $eq('migration 0083: düzenlenmiş metinde yalnız ziyaretçi parçaları değişir, panel eklemesi kalır; idempotent, not yok', [
        // parça güncellemesi yalnız 0083'ün parçalarını değiştirir: sonuç 0108 öncesi metin + panel eklemesi
        array_map(static fn (string $s): bool => $zgDb->value('SELECT content FROM pages WHERE slug = ?', [$s]) === $zgOnce[$s] . "\n<p>Panelden eklenen paragraf.</p>", $zgSlug),
        (int) $zgDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0083:%'"),
    ], [[true, true, true], 0]);
    // c) Parça bulunamayan düzenlenmiş metin: içeriğe dokunulmaz, parça başına tek denetim notu
    foreach ($zgSlug as $s) {
        $zgDb->query('UPDATE pages SET content = ? WHERE slug = ?', ['<p>Panelden baştan yazıldı.</p>', $s]);
    }
    $zgDb->query('UPDATE settings SET label = ? WHERE skey = ?', ['Elle yazılmış etiket', 'ziyaretci_kaydi']);
    $zgMig['up']($zgDb);
    $zgMig['up']($zgDb);
    $eq('migration 0083: parçası olmayan düzenlenmiş metne dokunulmaz; 6 parça için birer not (yinelenmez); elle etiket korunur', [
        array_map(static fn (string $s): string => (string) $zgDb->value('SELECT content FROM pages WHERE slug = ?', [$s]), $zgSlug),
        (int) $zgDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0083:%'"),
        $zgDb->value('SELECT label FROM settings WHERE skey = ?', ['ziyaretci_kaydi']),
    ], [array_fill(0, 3, '<p>Panelden baştan yazıldı.</p>'), 6, 'Elle yazılmış etiket']);
} finally {
    foreach ($zgSakla as $s => $r) {
        if ($r) {
            $zgDb->update('pages', ['title' => $r['title'], 'content' => $r['content']], 'slug = :s', ['s' => $s]);
        }
    }
    $zgDb->query('UPDATE settings SET label = ? WHERE skey = ?', [$zgEtiket, 'ziyaretci_kaydi']);
    $zgDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0083:%'");
    Cache::clear();
}
$eq('migration 0083 test ortamında uygulanmış: etiket ve sayfalar yeni', [
    str_contains($zgEtiket, '7 gün sonra kısaltılır'),
    array_map(static fn (string $s): bool => $zgDb->value('SELECT content FROM pages WHERE slug = ?', [$s]) === $zgYasal[$s][1], $zgSlug),
], [true, [true, true, true]]);

// ---------- 2) Günlük kimlik ve tuz imhası ----------
$zgDizin = Kayit::dizin();
@mkdir($zgDizin, 0770, true);
$zgTuzSil = static function () use ($zgDizin): void {
    foreach (glob($zgDizin . '/tuz-*') ?: [] as $f) {
        @unlink($f);
    }
};
$zgTuzSil();
$zgIp = '203.0.113.41';
$zgUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
$zgBugun = date('Y-m-d');
// Kayit::tuz süreç içinde günü önbelleğe alır (önceki test dosyaları bugünü doldurmuş olabilir): kimlik karşılaştırması hiç
// kullanılmamış iki ardışık günle, tuz imhası ise iki ayrı alt süreçle (canlıdaki gibi her istek yeni süreç) ölçülür.
$zgG1 = '2099-03-0' . random_int(1, 4);
$zgG2 = date('Y-m-d', strtotime($zgG1 . ' +1 day'));
$zgO1 = Kayit::ozet($zgIp, $zgUa, $zgG1, 'tr');
$zgT1 = (string) @file_get_contents($zgDizin . '/tuz-' . $zgG1);
$eq('gizlilik kimlik: aynı gün aynı; ertesi gün (aynı IP, tarayıcı, dil) farklı; IP ve UA özetten okunmaz; tuz 32 bayt, yalnız sahibine okunur', [
    $zgO1 === Kayit::ozet($zgIp, $zgUa, $zgG1, 'tr'), $zgO1 === Kayit::ozet($zgIp, $zgUa, $zgG2, 'tr'),
    $zgO1 === substr(hash('sha256', Kimlik::ipAnahtari($zgIp) . '|' . Kimlik::aile($zgUa) . '|tr'), 0, 16),
    $zgO1 === substr(hash_hmac('sha256', Kimlik::ipAnahtari($zgIp) . '|' . Kimlik::aile($zgUa) . '|tr', ''), 0, 16),
    strlen($zgT1), is_file($zgDizin . '/tuz-' . $zgG1) ? decoct(fileperms($zgDizin . '/tuz-' . $zgG1) & 0777) : '',
], [true, false, false, false, 32, '600']);
$zgTuzSil();
// Tuz imhası: 1. süreç bugünün özetini üretir (tuz dosyası oluşur); gün biter, bakım tuzu siler; 2. süreç aynı girdiyle eski özeti üretemez
$zgAlt = sys_get_temp_dir() . '/zg-ozet-' . getmypid() . '.php';
file_put_contents($zgAlt, '<?php require ' . var_export($zgRoot . '/app/bootstrap.php', true) . ';
echo App\Core\Ziyaretci\Kayit::ozet($argv[1], $argv[2], $argv[3], "tr");');
$zgCmd = static fn (array $a): string => trim((string) shell_exec(escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '')
    . ' ' . implode(' ', array_map('escapeshellarg', $a)) . ' 2>&1'));
$zgS1 = $zgCmd([$zgAlt, $zgIp, $zgUa, $zgBugun]);
$zgTuz = (string) @file_get_contents($zgDizin . '/tuz-' . $zgBugun);
$zgS1b = $zgCmd([$zgAlt, $zgIp, $zgUa, $zgBugun]); // aynı gün, tuz duruyor: aynı özet
Depo::tuzTemizle(strtotime(date('Y-m-d', strtotime('+1 day')) . ' 00:00:05'));
$zgKalan = array_map('basename', glob($zgDizin . '/tuz-*') ?: []);
$zgS2 = $zgCmd([$zgAlt, $zgIp, $zgUa, $zgBugun]);
@unlink($zgAlt);
// Tuz başka bir yere kopyalanmadı: ziyaretçi dizini, test önbelleği ve veritabanının ayar tablosu
$zgTuzIz = static function (string $tuz) use ($zgDizin): bool {
    foreach ([dirname($zgDizin), $zgDizin] as $d) {
        foreach (glob($d . '/*') ?: [] as $f) {
            if (is_file($f) && filesize($f) < 4 * 1024 * 1024 && str_contains((string) file_get_contents($f), $tuz)) {
                return true;
            }
        }
    }
    return false;
};
$eq('gizlilik tuz: gün bitince silinir; yeni süreç aynı IP/tarayıcı/dil/gün için ESKİ özeti üretemez; eski tuz dosyada/ayarda kalmaz', [
    strlen($zgTuz), (bool) preg_match('/^[0-9a-f]{16}$/', $zgS1), $zgS1b === $zgS1, $zgKalan, (bool) preg_match('/^[0-9a-f]{16}$/', $zgS2), $zgS2 === $zgS1,
    $zgTuz !== '' && $zgTuzIz($zgTuz), (int) $zgDb->value('SELECT COUNT(*) FROM settings WHERE svalue = ? OR svalue = ?', [$zgTuz, bin2hex($zgTuz)]),
], [32, true, true, [], true, false, false, 0]);
$zgTuzSil();

if (!Config::isTest() || $zgDb->driver() !== 'mysql') {
    return;
}

// ---------- 3) 7 gün maskeleme ve 30 gün silme ----------
$zgSurum = $zgDb->value('SELECT svalue FROM settings WHERE skey = ?', ['ziyaretci_siniflama_surum']);
$zgDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [(string) Depo::SINIFLAMA_SURUM, 'ziyaretci_siniflama_surum']);
foreach ([Depo::TABLO, Depo::ASIM, Depo::ZIYARET] as $t) {
    $zgDb->query('DELETE FROM ' . $t);
}
$zgSimdi = time();
$zgGun = static fn (int $n): string => date('Y-m-d', $zgSimdi - $n * 86400);
$zgSatirEkle = static function (int $gun, string $ip) use ($zgDb, $zgGun, $zgUa): int {
    return (int) $zgDb->insert(Depo::TABLO, ['zaman' => $zgGun($gun) . ' 12:00:00', 'ziyaretci' => substr(hash('sha256', $ip . $gun), 0, 16), 'ip' => $ip,
        'yol' => '/araclar/kdv-hesaplama', 'ua' => $zgUa, 'tarayici' => 'Chrome', 'os' => 'Windows', 'cihaz' => 'masaustu', 'ulke' => 'TR', 'aile' => Kimlik::aile($zgUa)]);
};
$zgId = ['6' => $zgSatirEkle(6, '203.0.113.61'), '8' => $zgSatirEkle(8, '203.0.113.81'), '8v6' => $zgSatirEkle(8, '2001:db8:1:2:3::5'),
    '29' => $zgSatirEkle(29, '203.0.113.29'), '31' => $zgSatirEkle(31, '203.0.113.31'), '45' => $zgSatirEkle(45, '203.0.113.45')];
foreach ([6, 8, 31] as $g) {
    $zgDb->insert(Depo::ASIM, ['gun' => $zgGun($g), 'ip' => '198.51.100.' . $g, 'adet' => 5, 'tepe' => 2, 'son' => $zgGun($g) . ' 13:00:00']);
}
foreach ([29 => 'aaaaaaaaaaaaaaaa', 31 => 'bbbbbbbbbbbbbbbb', 401 => 'cccccccccccccccc'] as $g => $k) {
    $zgDb->insert(Depo::ZIYARET, ['gun' => $zgGun($g), 'kimlik' => $k, 'bas' => $zgGun($g) . ' 12:00:00', 'son' => $zgGun($g) . ' 12:05:00', 'goruntuleme' => 2, 'istek' => 2]);
}
try {
    Depo::temizle($zgDb, $zgSimdi);
    $zgR = static fn (string $k): ?array => $zgDb->fetch('SELECT ip, ua, aile, maskeli, yol, ulke FROM ' . Depo::TABLO . ' WHERE id = ?', [$zgId[$k]]) ?: null;
    $zgR6 = $zgR('6');
    $zgR8 = $zgR('8');
    $eq('gizlilik saklama: 7 günden yeni satırda tam IP/UA durur; 8 günlükte IPv4 son oktet ve IPv6 /48 sonrası silinir, UA aile özetine iner', [
        [$zgR6['ip'] ?? null, $zgR6['ua'] ?? null, (int) ($zgR6['maskeli'] ?? -1)],
        [$zgR8['ip'] ?? null, $zgR8['ua'] ?? null, (int) ($zgR8['maskeli'] ?? -1), $zgR8['yol'] ?? null, $zgR8['ulke'] ?? null],
        $zgR('8v6')['ip'] ?? null, $zgR('29')['ip'] ?? null, (int) ($zgR('29')['maskeli'] ?? -1),
    ], [['203.0.113.61', $zgUa, 0], ['203.0.113.0', Kimlik::aile($zgUa), 1, '/araclar/kdv-hesaplama', 'TR'], '2001:db8:1::', '203.0.113.0', 1]);
    $zgSinir = $zgGun(Depo::IP_TAM_GUN) . ' 00:00:00';
    $eq('gizlilik saklama: 30 günden eski ayrıntı silinir; sınırdan eski maskesiz satır ve tam IP kalmaz; ham UA yalnız 7 günden yeni satırda', [
        $zgR('31'), $zgR('45'),
        (int) $zgDb->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE maskeli = 0 AND zaman < ?', [$zgSinir]),
        (int) $zgDb->value('SELECT COUNT(*) FROM ' . Depo::TABLO . " WHERE ip IN ('203.0.113.81', '2001:db8:1:2:3::5', '203.0.113.29')"),
        (int) $zgDb->value('SELECT COUNT(*) FROM ' . Depo::TABLO . " WHERE ua LIKE 'Mozilla/%' AND zaman < ?", [$zgSinir]),
        (int) $zgDb->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE zaman < ?', [$zgGun(Depo::SAKLAMA_GUN) . ' 00:00:00']),
    ], [null, null, 0, 0, 0, 0]);
    $eq('gizlilik saklama: sınır aşımı sayacı 7 gün sonra maskeli, 30 gün sonra silinir; ziyaret özeti kimliği 30 gün sonra boşalır, satır 400 günde silinir', [
        $zgDb->fetchAll('SELECT gun, ip, maskeli FROM ' . Depo::ASIM . ' ORDER BY gun'),
        $zgDb->fetchAll('SELECT gun, kimlik FROM ' . Depo::ZIYARET . ' ORDER BY gun'),
    ], [
        [['gun' => $zgGun(8), 'ip' => '198.51.100.0', 'maskeli' => 1], ['gun' => $zgGun(6), 'ip' => '198.51.100.6', 'maskeli' => 0]],
        [['gun' => $zgGun(31), 'kimlik' => ''], ['gun' => $zgGun(29), 'kimlik' => 'aaaaaaaaaaaaaaaa']],
    ]);
    // Toplamlar kalır (silinen gün özetlenmiş olmalı) ve toplam tablolarında IP/UA sütunu yok
    $zgSutun = static fn (string $t): array => array_map(static fn (array $r): string => (string) $r['Field'], $zgDb->fetchAll('SHOW COLUMNS FROM ' . $t));
    $eq('gizlilik saklama: silinen günün toplamı üretilmiş; toplam ve ziyaret özeti tablolarında IP/UA sütunu yok', [
        (bool) $zgDb->value('SELECT 1 FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'toplam'", [$zgGun(31)]),
        array_values(array_intersect(array_merge($zgSutun(Depo::GUNLUK), $zgSutun(Depo::SAATLIK), $zgSutun(Depo::ZIYARET)), ['ip', 'ua'])),
    ], [true, []]);
    // Bakım cron'u (saatlik) maskeleme + silmeyi çağırır; yeniden hesaplama beklenirken maskeleme durur (bkz. kalan risk notu)
    $zgBakim = (string) file_get_contents($zgRoot . '/app/cli/bakim.php');
    $zgDb->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', ['0', date('Y-m-d H:i:s', $zgSimdi - 3600), 'ziyaretci_siniflama_surum']);
    $zgYeni9 = $zgSatirEkle(9, '203.0.113.9');
    $zgBekle = Depo::maskele($zgDb, $zgSimdi);
    $zgUyariYok = Depo::uyari($zgDb);
    $zgDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [(string) Depo::SINIFLAMA_SURUM, 'ziyaretci_siniflama_surum']);
    $eq('gizlilik saklama: bakim.php Depo::temizle çağırır; yeniden hesaplama (48 saatten kısa) beklerken maskeleme yapılmaz, uyarı yok; bitince yapılır', [
        str_contains($zgBakim, 'App\Core\Ziyaretci\Depo::temizle(Database::instance())'), $zgBekle, $zgUyariYok, Depo::maskele($zgDb, $zgSimdi),
        $zgDb->value('SELECT ip FROM ' . Depo::TABLO . ' WHERE id = ?', [$zgYeni9]),
    ], [true, 0, null, 1, '203.0.113.0']);
    // M2: bekleme YENIDEN_EN_COK_SAAT'i aşınca (ayar 3 gün önce '0' oldu, hesaplama hiç bitmedi) maskeleme yine yapılır; günlük + panel uyarısı
    $zgDb->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', ['0', date('Y-m-d H:i:s', $zgSimdi - 3 * 86400), 'ziyaretci_siniflama_surum']);
    $zgYeni8 = $zgSatirEkle(8, '203.0.113.88');
    $zgGunluk = App\Core\Logger::dir() . '/app-' . date('Y-m') . '.log';
    $zgGunlukOnce = is_file($zgGunluk) ? (int) filesize($zgGunluk) : 0;
    $zgGecikti = [Depo::yenidenGecikti($zgDb, $zgSimdi), Depo::maskele($zgDb, $zgSimdi), $zgDb->value('SELECT ip FROM ' . Depo::TABLO . ' WHERE id = ?', [$zgYeni8]),
        Depo::uyari($zgDb) !== null, str_contains((string) @file_get_contents($zgGunluk, false, null, $zgGunlukOnce), 'yeniden hesaplanamadı')];
    clearstatcache();
    $zgDb->query('UPDATE settings SET updated_at = NULL WHERE skey = ?', ['ziyaretci_siniflama_surum']);
    $zgTarihsiz = Depo::yenidenGecikti($zgDb, $zgSimdi);
    $zgDb->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', [(string) Depo::SINIFLAMA_SURUM, date('Y-m-d H:i:s', $zgSimdi), 'ziyaretci_siniflama_surum']);
    $zgPanel = (string) file_get_contents($zgRoot . '/app/views/admin/ziyaretciler/_ust.php') . (string) file_get_contents($zgRoot . '/app/core/Health.php');
    $eq('gizlilik saklama (M2): 3 gündür bekleyen yeniden hesaplamada 8 günlük satır yine maskelenir; günlüğe yazılır; panel uyarısı; tarihsiz bekleme gecikmiş sayılır', [
        $zgGecikti, $zgTarihsiz, Depo::uyari($zgDb), substr_count($zgPanel, 'Depo::uyari()')],
        [[true, 1, '203.0.113.0', true, true], true, null, 2]);

    // ---------- 4) Uygulama yedeği ziyaretçi verisini içermez ----------
    $zgDb->query('DELETE FROM ' . Depo::TABLO);
    $zgDb->query('DELETE FROM ' . Depo::ASIM);
    $zgIz = 'ZgYedekIzi' . bin2hex(random_bytes(4));
    $zgDb->insert(Depo::TABLO, ['zaman' => date('Y-m-d H:i:s'), 'ziyaretci' => 'eeeeeeeeeeeeeeee', 'ip' => '192.0.2.231', 'yol' => '/' . strtolower($zgIz),
        'ua' => 'Mozilla/5.0 ' . $zgIz]);
    $zgDb->insert(Depo::ASIM, ['gun' => date('Y-m-d'), 'ip' => '192.0.2.232', 'adet' => 1, 'tepe' => 1, 'son' => date('Y-m-d H:i:s')]);
    $zgDosya = sys_get_temp_dir() . '/zg-yedek-' . getmypid();
    $zgYedek = [];
    foreach (['pdo' => [false, false], 'pdo-gz' => [true, false], 'mysqldump' => [false, true]] as $ad => [$gz, $hizli]) {
        if ($ad === 'mysqldump' && Backup::dumpBinary() === null) {
            continue;
        }
        $f = $zgDosya . '-' . $ad . ($gz ? '.sql.gz' : '.sql');
        $sonuc = Backup::dumpDatabase($f, $gz, $hizli);
        $icerik = $gz ? (string) gzdecode((string) file_get_contents($f)) : (string) file_get_contents($f);
        @unlink($f);
        $zgYedek[$ad] = [$sonuc['method'], str_contains($icerik, $zgIz), str_contains($icerik, '192.0.2.231'), str_contains($icerik, '192.0.2.232'),
            (bool) preg_match('/CREATE TABLE `?ziyaretci_kayitlari`?/', $icerik), (bool) preg_match('/CREATE TABLE `?ziyaretci_asim`?/', $icerik),
            (bool) preg_match('/INSERT INTO `?ziyaretci_kayitlari`?/', $icerik), $sonuc['table_rows'][Depo::TABLO] ?? -1,
            strlen($icerik) > 10000 && (bool) preg_match('/INSERT INTO `?settings`?/', $icerik)];
    }
    $zgBek = ['pdo' => ['php', false, false, false, true, true, false, 0, true], 'pdo-gz' => ['php', false, false, false, true, true, false, 0, true]];
    if (Backup::dumpBinary() !== null) {
        $zgBek['mysqldump'] = ['mysqldump', false, false, false, true, true, false, 0, true];
    }
    $eq('gizlilik yedek: SQL dökümü (PDO, gzip, mysqldump) ziyaretçi ayrıntısı ve aşım sayacının yalnız şemasını içerir, verisini içermez', $zgYedek, $zgBek);
    // Dosya yedeği: üretim kuyruk/tuz dizini (storage/ziyaretci) ve test dizini (storage/cache altı) alınmaz
    $zgUretimDizin = STORAGE_PATH . '/ziyaretci';
    $zgOlustur = !is_dir($zgUretimDizin);
    @mkdir($zgUretimDizin, 0770, true);
    $zgSahte = $zgUretimDizin . '/zg-gizlilik-test-' . getmypid() . '.jsonl';
    file_put_contents($zgSahte, '{}');
    file_put_contents($zgDizin . '/tuz-' . $zgBugun, random_bytes(32));
    $zgDosyalar = array_column(Backup::collectFiles(true, true), 0);
    @unlink($zgSahte);
    if ($zgOlustur) {
        @rmdir($zgUretimDizin);
    }
    $zgTuzSil();
    $eq('gizlilik yedek: dosya yedeğinde storage/ziyaretci ve tuz/kuyruk dosyası yok (yapılandırma ve günlükler dahil seçilse bile)', [
        count($zgDosyalar) > 100,
        array_values(array_filter($zgDosyalar, static fn (string $p): bool => str_starts_with($p, 'storage/ziyaretci') || (bool) preg_match('#/(tuz-\d|kuyruk-\d)#', $p))),
    ], [true, []]);
    $eq('gizlilik yedek: hariç tablolar listesi (ziyaret özetleri ve aktarım kaydı da; denetim M3.3)', Backup::DATA_EXCLUDED_TABLES, [Depo::TABLO, Depo::ASIM, Depo::ZIYARET, Depo::AKTARILAN]);
} finally {
    foreach ([Depo::TABLO, Depo::ASIM, Depo::ZIYARET] as $t) {
        $zgDb->query('DELETE FROM ' . $t);
    }
    $zgDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [(string) $zgSurum, 'ziyaretci_siniflama_surum']);
}

// ---------- 5) Gerçek istekler (alt süreç, index.php): arama kaydı, VE_IC, oturum ----------
$zgKuyrukSil = static function () use ($zgDizin): void {
    foreach (glob($zgDizin . '/kuyruk-*') ?: [] as $f) {
        @unlink($f);
    }
};
$zgKuyrukSil();
$zgAyar = Settings::get('ziyaretci_kaydi', '1');
Settings::set('ziyaretci_kaydi', '1');
$zgScript = sys_get_temp_dir() . '/zg-istek-' . getmypid() . '.php';
file_put_contents($zgScript, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "vergievi.test"; $_SERVER["REMOTE_ADDR"] = $o["ip"];
foreach ($o["h"] as $k => $v) { $_SERVER[$k] = $v; }
$_COOKIE = $o["c"];
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
register_shutdown_function(static function (): void {
    echo "\n@@DURUM:" . json_encode(["kod" => http_response_code(), "oturum" => session_status() === PHP_SESSION_ACTIVE || session_id() !== "",
        "ve_ic" => $_COOKIE["VE_IC"] ?? null]);
});
require ' . var_export($zgRoot . '/index.php', true) . ';
');
$zgIstek = static function (string $u, array $o = []) use ($zgScript, $zgUa): array {
    $j = $zgScript . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['u' => $u, 'm' => $o['m'] ?? 'GET', 'ip' => $o['ip'] ?? '203.0.113.77', 'c' => $o['c'] ?? [], 'p' => $o['p'] ?? [],
        'h' => ($o['h'] ?? []) + ['HTTP_USER_AGENT' => $zgUa, 'HTTP_ACCEPT_LANGUAGE' => 'tr-TR,tr;q=0.9', 'HTTP_REFERER' => 'https://vergievi.test/']]));
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' '
        . escapeshellarg($zgScript) . ' ' . escapeshellarg($j) . ' 2>&1');
    @unlink($j);
    $d = preg_match('/@@DURUM:(\{.*\})\s*$/', $out, $m) ? (array) json_decode($m[1], true) : ['kod' => 0, 'oturum' => null, 've_ic' => null];
    $d['sorun'] = (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', (string) preg_replace('/@@DURUM:.*$/s', '', $out));
    return $d;
};
$zgKuyruk = static function () use ($zgDizin): array {
    $s = [];
    foreach (glob($zgDizin . '/kuyruk-*.jsonl') ?: [] as $f) {
        foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
            $s[] = json_decode($l, true);
        }
    }
    return $s;
};
try {
    // a) Arama: sorgu arama_kayitlari'na IP'siz yazılır; ziyaret kaydına yalnız "/arama" yolu girer (sorgu yok)
    $zgDb->query('DELETE FROM arama_kayitlari');
    $zgAramaIp = '192.0.2.57';
    $zgA = $zgIstek('/arama?q=' . rawurlencode('Gizlilik Kdv Hesaplama'), ['ip' => $zgAramaIp]);
    $zgArama = $zgDb->fetchAll('SELECT * FROM arama_kayitlari');
    $zgAramaHam = json_encode($zgArama, JSON_UNESCAPED_UNICODE);
    $zgK = $zgKuyruk();
    $zgKuyrukHam = json_encode($zgK, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $zgRl = '';
    foreach (glob(STORAGE_PATH . Config::testCacheDir() . '/rl_*.json') ?: [] as $f) {
        $zgRl .= basename($f) . (string) file_get_contents($f);
    }
    $eq('gizlilik arama: kayıt sütunları IP/kimlik/saat içermez; satırda IP yok; ziyaret kaydında sorgu yok, yalnız yol; hız sayacında açık IP yok', [
        $zgA['kod'], $zgA['sorun'], array_map(static fn (array $r): string => (string) $r['Field'], $zgDb->fetchAll('SHOW COLUMNS FROM arama_kayitlari')),
        count($zgArama), $zgArama[0]['sorgu'] ?? null, str_contains($zgAramaHam, $zgAramaIp), str_contains($zgAramaHam, (string) ($zgK[0]['z'] ?? 'yok')),
        array_column($zgK, 'y'), stripos($zgKuyrukHam, 'gizlilik') !== false, str_contains($zgRl, $zgAramaIp),
    ], [200, false, ['id', 'gun', 'yuzey', 'sorgu', 'sonuc', 'sayac'], 1, 'gizlilik kdv hesaplama', false, false, ['/arama'], false, false]);
    $zgKuyrukSil();

    // b) Oturumsuz ön yüz sayfaları: oturum açılmaz (Set-Cookie yok), VE_IC konmaz; sahte VE_IC ne yenilenir ne iç trafik sayılır
    $zgKat = (string) $zgDb->value('SELECT slug FROM tool_categories ORDER BY id LIMIT 1');
    $zgSayfalar = ['/', '/araclar', '/araclar/kdv-hesaplama', '/araclar/kdv-hesaplama?tutar=1000&oran=20', '/kategori/' . $zgKat, '/oranlar',
        '/kvkk-aydinlatma-metni', '/gizlilik-politikasi', '/cerez-politikasi', '/arama?q=kdv', '/kurum-numaralari', '/beyanname-takvimi',
        '/gom/kdv-hesaplama', '/olmayan-sayfa-gizlilik-testi'];
    $zgSonuc = [];
    foreach ($zgSayfalar as $u) {
        $r = $zgIstek($u);
        $zgSonuc[$u] = [$r['oturum'], $r['ve_ic'], $r['sorun']];
    }
    $r = $zgIstek('/araclar/kdv-hesaplama', ['m' => 'POST', 'p' => ['tutar' => '1000', 'oran' => '20']]);
    $zgSonuc['POST /araclar/kdv-hesaplama'] = [$r['oturum'], $r['ve_ic'], $r['sorun']];
    $eq('gizlilik çerez: oturumsuz ön yüz sayfalarında (hesap GET/POST, 404, gömme dahil) oturum açılmaz ve VE_IC konmaz',
        $zgSonuc, array_fill_keys(array_keys($zgSonuc), [false, null, false]));
    $zgSahteVe = 'v1.1.' . (time() + 86400) . '.' . str_repeat('0', 32);
    $zgKuyrukSil();
    $r1 = $zgIstek('/', ['c' => ['VE_IC' => $zgSahteVe]]);
    $zgK = $zgKuyruk();
    $r2 = $zgIstek('/hata-bildir');
    $eq('gizlilik çerez: sahte VE_IC ön yüzde yenilenmez ve iç trafik sayılmaz; kontrol: form sayfası (hata bildir) oturum açar', [
        $r1['ve_ic'], $r1['oturum'], count($zgK), $zgK[0]['ic'] ?? 0, str_contains(json_encode($zgK), $zgSahteVe), $r2['kod'], $r2['oturum'],
    ], [$zgSahteVe, false, 1, 0, false, 200, true]);
    // VE_IC yalnız yönetim girişi / ara katmanı / çıkışta (Auth) değiştirilir; ön yüz kodu çerezi koymaz
    $zgCagiran = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($zgRoot . '/app', FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() === 'php' && preg_match_all('/IcTrafik::(koy|yenile|sil)\(/', (string) file_get_contents($f->getPathname()), $m)) {
            $zgCagiran[substr($f->getPathname(), strlen($zgRoot) + 1)] = $m[1];
        }
    }
    ksort($zgCagiran);
    $eq('gizlilik çerez: VE_IC koy/yenile/sil yalnız Auth (giriş, panel ara katmanı, çıkış)', $zgCagiran, ['app/core/Auth.php' => ['koy', 'sil', 'yenile']]);
    // Ön yüzde çerez yazabilen PHP noktaları bilinen listede (yenisi eklenirse Çerez Politikası gözden geçirilmeli)
    $zgSetcookie = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($zgRoot . '/app', FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() === 'php' && preg_match('/\bsetcookie\s*\(/', (string) file_get_contents($f->getPathname()))) {
            $zgSetcookie[] = substr($f->getPathname(), strlen($zgRoot) + 1);
        }
    }
    sort($zgSetcookie);
    $eq('gizlilik çerez: setcookie yalnız oturum (MA_OTURUM), e-Arşiv anahtarı (MA_K), kurulum sihirbazı, VE_IC ve yönetim yolundaki VE_TC', $zgSetcookie,
        ['app/controllers/KurulumController.php', 'app/core/Crypto.php', 'app/core/Session.php', 'app/core/TaninanCihaz.php', 'app/core/ziyaretci/IcTrafik.php']);
} finally {
    @unlink($zgScript);
    $zgKuyrukSil();
    $zgDb->query('DELETE FROM ' . Depo::TABLO);
    $zgDb->query('DELETE FROM arama_kayitlari');
    Settings::set('ziyaretci_kaydi', $zgAyar);
}

// ---------- 6) Gerçek HTTP başlıkları (yerel geliştirme sunucusu varsa) ----------
$zgHttp = static function (string $u, string $m = 'GET', string $govde = '', string $cerez = ''): ?array {
    $ctx = stream_context_create(['http' => ['method' => $m, 'timeout' => 15, 'ignore_errors' => true, 'follow_location' => 0,
        'header' => "User-Agent: Mozilla/5.0 (X11; Linux x86_64) Gizlilik-Testi\r\nAccept-Language: tr\r\n"
            . ($govde !== '' ? "Content-Type: application/x-www-form-urlencoded\r\n" : '') . ($cerez !== '' ? 'Cookie: ' . $cerez . "\r\n" : ''),
        'content' => $govde]]);
    $body = @file_get_contents('http://127.0.0.1:8020' . $u, false, $ctx);
    if ($body === false || !isset($http_response_header)) {
        return null;
    }
    $c = array_values(array_filter($http_response_header, static fn (string $h): bool => stripos($h, 'Set-Cookie:') === 0));
    return [(int) (explode(' ', $http_response_header[0])[1] ?? 0), array_map(static fn (string $h): string => trim(explode('=', substr($h, 11), 2)[0]), $c)];
};
$zgKontrol = $zgHttp('/hata-bildir');
if ($zgKontrol === null) {
    echo "Bilgi: http://127.0.0.1:8020 yanıt vermiyor; gizlilik Set-Cookie HTTP ölçümü atlandı.\n";
    return;
}
$zgHttpSonuc = [];
foreach (['/', '/araclar', '/araclar/kdv-hesaplama', '/araclar/kdv-hesaplama?tutar=1000&oran=20', '/oranlar', '/kvkk-aydinlatma-metni',
    '/gizlilik-politikasi', '/cerez-politikasi', '/arama?q=kdv', '/arama/oneri?q=kd', '/kurum-numaralari', '/beyanname-takvimi', '/gom/kdv-hesaplama',
    '/olmayan-sayfa-gizlilik-testi', '/sitemap.xml', '/robots.txt'] as $u) {
    $zgHttpSonuc[$u] = ($zgHttp($u) ?? [0, ['yanıt yok']])[1];
}
$zgHttpSonuc['POST /araclar/kdv-hesaplama'] = ($zgHttp('/araclar/kdv-hesaplama', 'POST', 'tutar=1000&oran=20') ?? [0, ['yanıt yok']])[1];
$zgHttpSonuc['/ (sahte VE_IC)'] = ($zgHttp('/', 'GET', '', 'VE_IC=' . 'v1.1.' . (time() + 86400) . '.' . str_repeat('0', 32)) ?? [0, ['yanıt yok']])[1];
$eq('gizlilik HTTP: oturumsuz ön yüz yanıtlarında Set-Cookie yok (gerçek sunucu başlıkları); kontrol: hata bildir MA_OTURUM koyar', [
    $zgHttpSonuc, $zgKontrol[1]], [array_fill_keys(array_keys($zgHttpSonuc), []), [(string) Config::get('session.name', 'MA_OTURUM')]]);
