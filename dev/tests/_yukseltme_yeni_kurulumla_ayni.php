<?php
declare(strict_types=1);

/**
 * Güncellenen kurulum = yeni kurulum: yayındaki sürümün database.sql'i (git'ten) üzerine bekleyen migration'lar uygulanınca araç, SEO, ayar,
 * kurum, araç kategorisi, sayfa ve sayfa kategorisi satırları bugünkü database.sql ile aynı olmalı. Kaynak dosyada (seed-data.php, meta.php, içerik dosyaları) yapılıp migration'a
 * taşınmamış değişikliği (ör. yalnız seed'de değişen menü sırası) bu test yakalar.
 *  1. Eski satırlar test veritabanının satırlarının yerine yazılır, bekleyen migration'lar sırayla koşar, sonuç bugünkü satırlarla karşılaştırılır;
 *     hiç audit notu düşmemeli. İkinci koşu hiçbir şeyi değiştirmemeli (idempotent).
 *  2. Panelden değiştirilmiş alanlar (0096 sıra, ad ve SEO başlığı; 0098 kurum adresi; 0099 ana sayfa başlığı; 0100 sıra ve iki içerik
 *     parçası) korunur, her biri için not düşer; değiştirilmeyen alanlar yine güncellenir.
 *  3. 0100: önceki sürümün yanlış Resmî Gazete bağlantılı içeriği de (geliştirmede uygulanmış ara hâl) doğru bağlantıya döner.
 *  4. Giriş metinleri: database.sql'de araç giriş metni boştur (kurulu sitede "Kod ile eşitle" doldurur), 1. adım bu yüzden giriş metni
 *     güncellemesini sınamaz. Eski satırlara yayındaki sürümün meta.php giriş metinleri yazılıp migration'lar koşturulur; sonuç bugünkü
 *     meta.php giriş metni olmalı, not düşmemeli.
 * Test sonunda tüm satırlar ilk hâline döner. git ya da yayındaki commit yoksa 1 ve 2 atlanır.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;
use App\Core\Installer;
use App\Core\Migrator;

$ykDb = Database::instance();
// Yayındaki (canlı) sürümün commit'i: canlıya yeni sürüm çıkınca güncellenir.
$ykYayindaki = '6d9da69';
// Karşılaştırılan tablolar: tablo => [anahtar ifadesi, karşılaştırılan sütunlar (ad => SQL ifadesi ya da sütun adı)]
$ykTablolar = [
    'tools' => ['slug', ['name', 'menu_label', 'short_desc', 'intro', 'content', 'faq_json', 'icon', 'status', 'is_active', 'is_featured', 'sort_order', 'reviewed_by', 'keywords']],
    'seo_meta' => ['route_key', ['title', 'description', 'canonical', 'robots', 'og_title', 'og_description', 'og_image_key', 'schema_json', 'in_sitemap']],
    'settings' => ['skey', ['svalue', 'default_value']],
    // kurumlar.slug boştur (NULL); satır türü, il, ilçe ve adla tanınır
    'kurumlar' => ["CONCAT(tur, '|', il, '|', COALESCE(ilce, ''), '|', ad)", ['ad', 'tur', 'il', 'ilce', 'kod', 'adres', 'eposta', 'web', 'aciklama', 'kaynak_turu', 'kaynak', 'is_active', 'sort_order']],
    'tool_categories' => ['slug', ['name', 'short_desc', 'content', 'icon', 'sort_order', 'is_active']],
    'page_categories' => ["CONCAT(section, '/', slug)", ['name', 'sort_order']],
    // Sayfanın kategorisi kimlik numarasıyla değil slug'ıyla karşılaştırılır (iki kurulumda kategori kimlikleri farklı olabilir)
    'pages' => ['slug', ['section', 'title', 'content', 'is_active', 'show_in_footer', 'show_in_menu', 'sort_order', 'card_value', 'is_featured',
        'kategori' => '(SELECT CONCAT(c.section, \'/\', c.slug) FROM {onek}page_categories c WHERE c.id = t.category_id)']],
];
// Satırları bütünüyle değiştirilen tablolar: migration'ların eklediği satır (0102'nin sayfaları, rehber konusu) eski kurulumda yoktur; yalnız
// var olan satırı güncellemek eklemeyi sınamaz. Bu tablolarda yeni database.sql'de olup eskide olmayan satırlar da karşılaştırılır.
$ykTamTablo = ['kurumlar', 'tool_categories', 'page_categories', 'pages'];
$ykNotSay = static fn (): int => (int) $ykDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not'");
// Anlık görüntü: $onek boşsa canlı tablolar, değilse aynı yapıdaki geçici tablo (yk_yeni_: bugünkü database.sql, yk_yedek_: test öncesi).
// Yalnız $ykAnahtarlar'daki satırlar karşılaştırılır (eski kurulumdakiler; tam tablolarda yeni database.sql'dekiler de): sonuçları eski satır +
// migration'lar belirler, önceki testlerin bıraktığı satırlar karışmaz.
$ykAnahtarlar = [];
$ykAnlik = static function (string $onek = '') use ($ykDb, $ykTablolar, &$ykAnahtarlar): array {
    $out = [];
    foreach ($ykTablolar as $t => [$anahtar, $sutunlar]) {
        $secim = [];
        foreach ($sutunlar as $ad => $ifade) {
            $secim[] = is_int($ad) ? "t.{$ifade}" : str_replace('{onek}', $onek, $ifade) . " AS {$ad}";
        }
        $anahtarT = preg_replace('/\b(section|slug)\b/', 't.$1', $anahtar);
        foreach ($ykDb->fetchAll("SELECT {$anahtarT} AS yk_anahtar, " . implode(', ', $secim) . " FROM {$onek}{$t} t") as $r) {
            $k = (string) $r['yk_anahtar'];
            if (!isset($ykAnahtarlar[$t][$k])) {
                continue;
            }
            foreach ($sutunlar as $ad => $ifade) {
                $s = is_int($ad) ? $ifade : $ad;
                $v = $r[$s] === null ? null : rtrim(str_replace("\r\n", "\n", (string) $r[$s]));
                $out[$t . ':' . $k . ':' . $s] = $v !== null && strlen($v) > 200 ? 'sha256:' . hash('sha256', $v) : $v;
            }
        }
    }
    return $out;
};
$ykFark = static function (array $a, array $b): array {
    $out = [];
    foreach (array_unique([...array_keys($a), ...array_keys($b)]) as $k) {
        $x = array_key_exists($k, $a) ? $a[$k] : '∅';
        $y = array_key_exists($k, $b) ? $b[$k] : '∅';
        if ($x !== $y) {
            $out[] = $k . ': ' . mb_substr(var_export($x, true), 0, 90) . ' → ' . mb_substr(var_export($y, true), 0, 90);
        }
    }
    return $out;
};
// Bekleyen migration'lar (eski kurulumun schema_migrations listesinde olmayanlar) sürüm sırasıyla; notlar STDERR'e de yazılır
$ykKos = static function (array $surumler) use ($ykDb): void {
    foreach ($surumler as $v) {
        $m = require Migrator::files()[$v];
        ob_start();
        ($m['up'])($ykDb);
        ob_end_clean();
    }
    App\Core\Cache::clear();
    App\Core\Settings::flush();
};

$ykEskiSql = $ykYayindaki !== '' ? (string) @shell_exec('git -C ' . escapeshellarg(ROOT_PATH) . ' show ' . $ykYayindaki . ':database/database.sql 2>/dev/null') : '';
if (!str_contains($ykEskiSql, 'INSERT INTO tools (')) {
    echo "BİLGİ: yükseltme testi: {$ykYayindaki} sürümünün database.sql'i okunamadı (git yok), eski kurulumdan geçiş atlandı.\n";
} else {
    $ykEskiSurum = [];
    foreach (array_keys($ykTablolar) as $t) {
        $ykDb->query("CREATE TEMPORARY TABLE yk_eski_{$t} LIKE {$t}");
        $ykDb->query("CREATE TEMPORARY TABLE yk_yeni_{$t} LIKE {$t}");
        $ykDb->query("CREATE TEMPORARY TABLE yk_yedek_{$t} AS SELECT * FROM {$t}");
    }
    // database.sql ters eğik çizgiyi kaçış saymaz (NO_BACKSLASH_ESCAPES); JSON'daki \" ve \/ olduğu gibi kalsın
    $ykKip = (string) $ykDb->value('SELECT @@SESSION.sql_mode');
    $ykDb->pdo()->exec("SET SESSION sql_mode = TRIM(BOTH ',' FROM CONCAT(@@SESSION.sql_mode, ',NO_BACKSLASH_ESCAPES'))");
    foreach (Installer::splitSql($ykEskiSql) as $st) {
        $st = ltrim($st);
        foreach (array_keys($ykTablolar) as $t) {
            if (str_starts_with($st, "INSERT INTO {$t} (")) {
                $ykDb->pdo()->exec('INSERT INTO yk_eski_' . substr($st, strlen('INSERT INTO ')));
            }
        }
        if (preg_match("/^INSERT INTO schema_migrations \\(version[^)]*\\) VALUES \\('(\\d+)'/", $st, $m)) {
            $ykEskiSurum[] = $m[1];
        }
    }
    foreach (Installer::splitSql((string) file_get_contents(ROOT_PATH . '/database/database.sql')) as $st) {
        $st = ltrim($st);
        foreach (array_keys($ykTablolar) as $t) {
            if (str_starts_with($st, "INSERT INTO {$t} (")) {
                $ykDb->pdo()->exec('INSERT INTO yk_yeni_' . substr($st, strlen('INSERT INTO ')));
            }
        }
    }
    $ykDb->query('SET SESSION sql_mode = ?', [$ykKip]);
    // Karşılaştırılan anahtarlar: eski kurulumdaki satırlar (önceki testlerin bıraktığı satırlar karışmaz); tam tablolarda yeni database.sql'dekiler de
    foreach ($ykTablolar as $t => [$anahtar]) {
        foreach (in_array($t, $ykTamTablo, true) ? ['yk_eski_', 'yk_yeni_'] : ['yk_eski_'] as $onek) {
            foreach ($ykDb->fetchAll("SELECT {$anahtar} AS k FROM {$onek}{$t}") as $r) {
                $ykAnahtarlar[$t][(string) $r['k']] = true;
            }
        }
    }
    $ykBekleyen = array_values(array_diff(array_keys(Migrator::files()), $ykEskiSurum));
    sort($ykBekleyen);

    $ykGeriYukle = static function (string $kaynak) use ($ykDb, $ykTablolar, $ykTamTablo): void {
        foreach ($ykTablolar as $t => [$anahtar, $sutunlar]) {
            if (in_array($t, $ykTamTablo, true)) {
                $ykDb->query("DELETE FROM {$t}");
                $ykDb->query("INSERT INTO {$t} SELECT * FROM {$kaynak}_{$t}");
                continue;
            }
            $on = "k.{$anahtar} = t.{$anahtar}";
            $set = implode(', ', array_map(static fn (string $s): string => "t.{$s} = k.{$s}", $sutunlar));
            $ykDb->query("UPDATE {$t} t JOIN {$kaynak}_{$t} k ON {$on} SET {$set}");
        }
        App\Core\Cache::clear();
        App\Core\Settings::flush();
    };
    $ykYeni = $ykAnlik('yk_yeni_');
    $ykYedek = $ykAnlik('yk_yedek_');
    $ykNot0 = $ykNotSay();

    // 1. Eski satırlar + bekleyen migration'lar = bugünkü database.sql; not yok; ikinci koşu değiştirmez
    $ykGeriYukle('yk_eski');
    $ykEskiAnlik = $ykAnlik();
    $ykKos($ykBekleyen);
    $ykSonra = $ykAnlik();
    $ykNotlar = array_column($ykDb->fetchAll("SELECT detail FROM audit_log WHERE action = 'veritabani_guncelle_not' ORDER BY id DESC LIMIT " . max(1, $ykNotSay() - $ykNot0)), 'detail');
    $ykKos($ykBekleyen);
    $eq("yükseltme ({$ykYayindaki} + " . implode(',', $ykBekleyen) . "): araç, SEO, ayar, kurum, kategori ve sayfa satırları yeni database.sql ile aynı, not yok, idempotent", [
        count($ykEskiAnlik) > 1000, $ykEskiAnlik !== $ykYeni, $ykFark($ykYeni, $ykSonra), $ykNotSay() - $ykNot0 === 0 ? [] : $ykNotlar, $ykFark($ykSonra, $ykAnlik()),
    ], [true, true, [], [], []]);

    // 2. Panelden değiştirilmiş alanlar korunur ve not düşer; değiştirilmeyenler güncellenir
    $ykGeriYukle('yk_eski');
    $ykPanel = [
        ['UPDATE tools SET sort_order = 5 WHERE slug = ?', 'mtv-hesaplama', 'tools:mtv-hesaplama:sort_order', '5'],
        ['UPDATE tools SET name = \'Panelden İşten Çıkış\' WHERE slug = ?', 'isten-cikis-hesaplama', 'tools:isten-cikis-hesaplama:name', 'Panelden İşten Çıkış'],
        ['UPDATE seo_meta SET title = \'Panelden Maaş Başlığı\' WHERE route_key = ?', 'tool:maas-hesaplama', 'seo_meta:tool:maas-hesaplama:title', 'Panelden Maaş Başlığı'],
        ['UPDATE kurumlar SET adres = \'Panelden adres\' WHERE ad = ?', 'Tuzla Vergi Dairesi', null, null],
        ['UPDATE settings SET svalue = \'Panelden ana başlık\' WHERE skey = ?', 'home_h1', 'settings:home_h1:svalue', 'Panelden ana başlık'],
        ['UPDATE tools SET sort_order = 7 WHERE slug = ?', 'adat-hesaplama', 'tools:adat-hesaplama:sort_order', '7'],
        ['UPDATE tools SET content = REPLACE(content, \'eklemeyi unutmayın\', \'eklenmeli\') WHERE slug = ?', 'tecil-faizi-hesaplama', null, null],
        ['UPDATE tools SET content = REPLACE(content, \'RG 01.04.2022/31816\', \'RG 31816\') WHERE slug = ?', 'kdv-tevkifat-hesaplama', null, null],
    ];
    foreach ($ykPanel as [$sql, $p]) {
        $ykDb->query($sql, [$p]);
    }
    $ykPanelOnce = $ykAnlik();
    $ykNot0 = $ykNotSay();
    $ykKos($ykBekleyen);
    $ykSonra = $ykAnlik();
    $ykKorundu = [];
    foreach ($ykPanel as [, , $alan, $deger]) {
        if ($alan !== null && ($ykSonra[$alan] ?? null) !== $deger) {
            $ykKorundu[] = $alan;
        }
    }
    // Tecil içeriği yalnız 0100'ün kapsamında: aynen kalır. KDV tevkifat içeriğine 0097 kanun bağlantılarını ekler; panel metni ve
    // eski atıf korunur, 0100 yeni bağlantıyı eklemez.
    $ykIcerikKorundu = static fn (string $slug): bool => $ykSonra["tools:{$slug}:content"] === $ykPanelOnce["tools:{$slug}:content"];
    $ykKdvSon = (string) $ykDb->value('SELECT content FROM tools WHERE slug = ?', ['kdv-tevkifat-hesaplama']);
    $ykNotAdet = static fn (string $onek): int => (int) $ykDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE ? AND id > (SELECT MAX(id) - ? FROM audit_log)",
        [$onek . '%', $ykNotSay() - $ykNot0]);
    $ykDigerFark = array_values(array_filter($ykFark($ykYeni, $ykSonra), static fn (string $f): bool => !preg_match(
        '/^(tools:(mtv-hesaplama|adat-hesaplama):sort_order|tools:isten-cikis-hesaplama:name|seo_meta:tool:maas-hesaplama:title|settings:home_h1:svalue|kurumlar:[^:]*\|Tuzla Vergi Dairesi:adres|tools:(tecil-faizi|kdv-tevkifat)-hesaplama:content):/u', $f)));
    $eq('yükseltme: panelden değiştirilmiş alanlar korunur, her biri için not; diğer alanlar güncellenir', [
        $ykKorundu, $ykIcerikKorundu('tecil-faizi-hesaplama'), [str_contains($ykKdvSon, 'Seri No: 41 Tebliğ, RG 31816)'), str_contains($ykKdvSon, '20220421.htm')],
        (string) $ykDb->value("SELECT adres FROM kurumlar WHERE ad = 'Tuzla Vergi Dairesi'"),
        [$ykNotAdet('0096:'), $ykNotAdet('0098:'), $ykNotAdet('0099:'), $ykNotAdet('0100:')],
        $ykDigerFark,
    ], [[], true, [true, false], 'Panelden adres', [3, 1, 1, 3], []]);
    $ykDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND id > (SELECT m FROM (SELECT MAX(id) - ? AS m FROM audit_log) x)", [$ykNotSay() - $ykNot0]);

    // 4. Giriş metinleri: eski satırlara yayındaki sürümün meta.php giriş metni yazılır (kurulu sitenin "Kod ile eşitle" sonrası hâli).
    // Önce test öncesi hâl: 2. adımın eski kurulumda olmayan satıra yaptığı panel değişikliği (Tuzla adresi) eski hâle dönüşle silinmez.
    $ykGeriYukle('yk_yedek');
    $ykGeriYukle('yk_eski');
    $ykGirisBekle = [];
    foreach ($ykDb->fetchAll("SELECT slug, module FROM yk_eski_tools WHERE module <> ''") as $r) {
        $eskiMeta = (string) @shell_exec('git -C ' . escapeshellarg(ROOT_PATH) . ' show ' . escapeshellarg($ykYayindaki . ':app/tools/' . $r['module'] . '/meta.php') . ' 2>/dev/null');
        $yeniDosya = APP_PATH . '/tools/' . $r['module'] . '/meta.php';
        // Eski meta.php çalıştırılmaz (__DIR__'e göre dosya yükler); giriş metni tek tırnaklı PHP dizgesi olarak okunur
        if (!is_file($yeniDosya) || !preg_match("/'intro'\\s*=>\\s*'((?:[^'\\\\]|\\\\.)*)'/s", $eskiMeta, $ykM)) {
            continue;
        }
        $eskiGiris = trim(strtr($ykM[1], ["\\\\" => "\\", "\\'" => "'"]));
        $yeniGiris = trim((string) (((array) require $yeniDosya)['intro'] ?? ''));
        if ($eskiGiris === '' || $yeniGiris === '') {
            continue;
        }
        $ykDb->query('UPDATE tools SET intro = ? WHERE slug = ?', [$eskiGiris, $r['slug']]);
        $ykGirisBekle[(string) $r['slug']] = [$eskiGiris !== $yeniGiris, $yeniGiris];
    }
    $ykNot0 = $ykNotSay();
    $ykKos($ykBekleyen);
    $ykGirisFark = [];
    foreach ($ykGirisBekle as $slug => [, $yeniGiris]) {
        if (rtrim(str_replace("\r\n", "\n", (string) $ykDb->value('SELECT intro FROM tools WHERE slug = ?', [$slug]))) !== rtrim($yeniGiris)) {
            $ykGirisFark[] = $slug;
        }
    }
    $eq('yükseltme: yayındaki meta.php giriş metinleri bugünkü meta.php giriş metnine taşınır (en az 100 değişen), not yok', [
        count(array_filter(array_column($ykGirisBekle, 0))) >= 100, $ykGirisFark,
        $ykNotSay() === $ykNot0 ? [] : array_column($ykDb->fetchAll("SELECT detail FROM audit_log WHERE action = 'veritabani_guncelle_not' ORDER BY id DESC LIMIT " . ($ykNotSay() - $ykNot0)), 'detail'),
    ], [true, [], []]);
    $ykDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND id > (SELECT m FROM (SELECT MAX(id) - ? AS m FROM audit_log) x)", [$ykNotSay() - $ykNot0]);

    $ykGeriYukle('yk_yedek');
    $eq('yükseltme: test sonunda satırlar ilk hâlinde', $ykFark($ykYedek, $ykAnlik()), []);
    foreach (array_keys($ykTablolar) as $t) {
        $ykDb->query("DROP TEMPORARY TABLE yk_eski_{$t}");
        $ykDb->query("DROP TEMPORARY TABLE yk_yeni_{$t}");
        $ykDb->query("DROP TEMPORARY TABLE yk_yedek_{$t}");
    }
}

// 3. 0100: önceki sürümün yanlış bağlantılı içeriği (bağlantı eklenmiş ara hâl) doğru gazete sayısına döner; düz metin hâli de
$ykMig = require ROOT_PATH . '/database/migrations/0100_mega_menu_disi_arac_sirasi_tecil_metni_resmi_gazete_baglantilari.php';
$ykRg = 'https://www.resmigazete.gov.tr/eskiler/';
$ykIcerik = static fn (string $slug): string => (string) $ykDb->value('SELECT content FROM tools WHERE slug = ?', [$slug]);
$ykKdv = $ykIcerik('kdv-tevkifat-hesaplama');
$ykFm = $ykIcerik('fazla-mesai-hesaplama');
$ykDb->query('UPDATE tools SET content = ? WHERE slug = ?', [strtr($ykKdv, ['<a href="' . $ykRg . '2022/04/20220421.htm">RG 21.04.2022/31816</a>' => '<a href="' . $ykRg . '2022/04/20220401.htm">RG 01.04.2022/31816</a>']), 'kdv-tevkifat-hesaplama']);
$ykDb->query('UPDATE tools SET content = ? WHERE slug = ?', [strtr($ykFm, ['<a href="' . $ykRg . '2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>' => 'Resmî Gazete 31.12.2025']), 'fazla-mesai-hesaplama']);
$ykNot0 = $ykNotSay();
$ykMig['up']($ykDb);
$eq('0100: yanlış bağlantılı ve bağlantısız Resmî Gazete atfı doğru sayıya bağlanır, not yok', [
    $ykIcerik('kdv-tevkifat-hesaplama') === $ykKdv, $ykIcerik('fazla-mesai-hesaplama') === $ykFm, $ykNotSay() - $ykNot0,
    str_contains($ykKdv, '20220421.htm">RG 21.04.2022/31816</a>'), str_contains($ykFm, '20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>'),
], [true, true, 0, true, true]);
App\Core\Cache::clear();
