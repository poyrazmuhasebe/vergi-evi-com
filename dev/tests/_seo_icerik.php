<?php
declare(strict_types=1);

/**
 * İçerik SEO (2026-12, migration 0036): araç ve kategori başlık/açıklamaları (≤ 60 / 140–155 karakter, benzersiz), her aktif aracın
 * seo_meta kaydı, ilgili araçlar listesinin (database/content/ilgili-araclar.php) geçerliliği ve önceliği, gövde içi bağlantılar,
 * kategori içerikleri, Hakkımızda "Hazırlayan" bölümü ve işleten için unvan geçmemesi, 0036'nın yalnız eski varsayılanı güncellemesi.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;
use App\Core\Tools;

$siRoot = ROOT_PATH;
$siSeo = require $siRoot . '/database/content/seo.php';
$siY = static fn (string $s): string => str_replace('{Yıl}', '2026', $s);

// Uzunluk ve benzersizlik (araç + kategori)
$siBad = [];
$siT = [];
$siD = [];
foreach ($siSeo as $k => [$t, $d]) {
    $siT[mb_strtolower($siY($t))][] = $k;
    if ($d !== '') { // kurum:<slug> kısa başlık kayıtlarında açıklama boş (KurumController üretir)
        $siD[$siY($d)][] = $k;
    }
    if ((str_starts_with($k, 'tool:') || str_starts_with($k, 'category:'))
        && (mb_strlen($siY($t)) > 60 || mb_strlen($siY($d)) < 140 || mb_strlen($siY($d)) > 155)) {
        $siBad[] = $k;
    }
}
$eq('içerik seo: araç/kategori başlık ≤ 60, açıklama 140–155', $siBad, []);
$eq('içerik seo: başlıklar benzersiz', array_values(array_filter($siT, static fn ($v) => count($v) > 1)), []);
$eq('içerik seo: açıklamalar benzersiz', array_values(array_filter($siD, static fn ($v) => count($v) > 1)), []);

// Açıklamalar kalıp cümleyle bitmez (her biri aracın kendi faydasıyla biter)
$eq('içerik seo: kalıp son cümle yok', array_keys(array_filter($siSeo, static fn ($v) => (bool) preg_match('/(Formül ve örnek sayfada|yasal dayanak sayfada|örnekle anlatılır|adımları sayfada)\.?$/u', $v[1]))), []);
// Kira artışı: araç hesap niyeti, oran sayfası TÜFE tablosu niyeti; birbirine bağlantı
$siKiraTool = (string) file_get_contents((string) (glob($siRoot . '/app/tools/kiraartis/meta.php')[0] ?? ''));
$siOranlar = (string) file_get_contents($siRoot . '/database/content/oranlar.php');
$eq('kira artışı: araç ve oran sayfası ayrışır, karşılıklı bağlantı', [
    str_starts_with($siSeo['tool:kira-artis-orani-hesaplama'][0], 'Kira Artış Oranı Hesaplama'),
    str_starts_with($siSeo['page:kira-artis-orani'][0], 'Kira Artış Oranı {{kira:uygulama-ay}}: %{{kira:oran}}'),
    str_contains($siSeo['page:kira-artis-orani'][0], 'Hesaplama'),
    str_contains($siKiraTool, 'href="/oranlar/kira-artis-orani"'),
    str_contains($siOranlar, 'href="/araclar/kira-artis-orani-hesaplama"'),
], [true, true, false, true, true]);

// Her meta.php'li aracın seo.php kaydı var
$siMetaSlugs = [];
foreach (glob($siRoot . '/app/tools/*/meta.php') ?: [] as $f) {
    $m = require $f;
    $siMetaSlugs[(string) $m['slug']] = $m;
}
$eq('içerik seo: her aracın seo.php kaydı var', array_values(array_filter(array_keys($siMetaSlugs), static fn ($s) => !isset($siSeo['tool:' . $s]))), []);

// Yamyamlaşma: araç başlıkları oran/rehber sayfalarının birincil sorgusuyla aynı kalıbı kullanmaz
$eq('içerik seo: dilimler aracı "hesaplama", e-Fatura aracı "kontrolü"', [
    str_contains($siSeo['tool:gelir-vergisi-dilimleri'][0], 'Hesaplama'),
    str_contains($siSeo['tool:e-fatura-e-arsiv-zorunluluk-kontrolu'][0], 'Kontrolü'),
], [true, true]);

// İlgili araçlar: liste geçerli slug'lardan oluşur, kendini içermez; related() listeyi önceler
$siRel = require $siRoot . '/database/content/ilgili-araclar.php';
$siRelBad = [];
foreach ($siRel as $s => $list) {
    foreach ($list as $x) {
        if ($x === $s || !isset($siMetaSlugs[$x]) || !isset($siMetaSlugs[$s])) {
            $siRelBad[] = "$s→$x";
        }
    }
}
$eq('ilgili araçlar listesi: geçerli ve kendini içermez', $siRelBad, []);
$siKdv = Tools::bySlug('kdv-hesaplama');
$eq('ilgili araçlar: konu yakınlığı sırası (kdv)', $siKdv ? array_column(Tools::related($siKdv), 'slug') : [],
    array_slice($siRel['kdv-hesaplama'], 0, 4));

// Gövde içi bağlantılar: her araç en az bir araca bağlantı verir ve en az birinden bağlantı alır
$siOut = [];
$siIn = [];
foreach ($siMetaSlugs as $s => $m) {
    preg_match_all('#href="/araclar/([a-z0-9-]+)#', (string) ($m['content'] ?? ''), $mm);
    $siOut[$s] = array_values(array_diff(array_unique($mm[1]), [$s]));
    foreach ($siOut[$s] as $x) {
        $siIn[$x] = true;
    }
}
foreach (['oranlar.php', 'rehberler.php'] as $c) {
    preg_match_all('#href="/araclar/([a-z0-9-]+)#', (string) file_get_contents($siRoot . '/database/content/' . $c), $mm);
    foreach ($mm[1] as $x) {
        $siIn[$x] = true;
    }
}
$eq('gövde bağlantısı: her araç bağlantı verir', array_keys(array_filter($siOut, static fn ($v) => $v === [])), []);
$eq('gövde bağlantısı: her araç bağlantı alır', array_values(array_diff(array_keys($siMetaSlugs), array_keys($siIn))), []);
$siDead = [];
foreach ($siOut as $s => $list) {
    foreach ($list as $x) {
        if (!isset($siMetaSlugs[$x])) {
            $siDead[] = "$s→$x";
        }
    }
}
$eq('gövde bağlantısı: hedef araçlar var', $siDead, []);

// Kategori içerikleri: her kategori için var, bağlantılar geçerli araç/oran sayfası, oran/tutar yok
$siCat = require $siRoot . '/database/content/kategori-icerikleri.php';
$siCatSlugs = array_column(Database::instance()->fetchAll('SELECT slug FROM tool_categories'), 'slug');
$eq('kategori içeriği: her kategori', array_values(array_diff($siCatSlugs, array_keys($siCat))), []);
$siCatBad = [];
foreach ($siCat as $s => $html) {
    preg_match_all('#href="/araclar/([a-z0-9-]+)"#', $html, $mm);
    foreach ($mm[1] as $x) {
        if (!isset($siMetaSlugs[$x])) {
            $siCatBad[] = "$s→$x";
        }
    }
    if (preg_match('#-20\d\d"#', $html) || preg_match('/%\s?\d|\d+[.,]\d{3}/u', $html)) {
        $siCatBad[] = "$s: yıllı adres ya da oran/tutar";
    }
}
$eq('kategori içeriği: bağlantılar geçerli, oran/tutar yok', $siCatBad, []);

// İşleten için unvan yok (içerik dosyaları, seed ve migration)
$siUnvan = [];
$siFiles = array_merge([$siRoot . '/database/content/seo.php', $siRoot . '/database/content/kurumsal-sayfalar.php',
    $siRoot . '/database/content/kategori-icerikleri.php', $siRoot . '/database/migrations/0036_icerik_seo.php'], glob($siRoot . '/app/tools/*/meta.php') ?: []);
foreach ($siFiles as $f) {
    $txt = (string) file_get_contents($f);
    if (preg_match('/(Ayşe Örnek)[^.\n]{0,60}(SMMM|mali müşavir|müşavir)|(SMMM|mali müşavir)[^.\n]{0,30}(Ayşe Örnek)/iu', $txt)) {
        $siUnvan[] = basename(dirname($f)) . '/' . basename($f);
    }
}
$siHk = require $siRoot . '/database/content/kurumsal-sayfalar.php';
$eq('işleten: hiçbir içerikte unvanla birlikte geçmez', $siUnvan, []);
$eq('hakkımızda: Hazırlayan bölümü ve iki SSS, unvan yok', [
    str_contains($siHk['hakkimizda'][1], '<h2 id="hazirlayan">Hazırlayan</h2>'),
    str_contains($siHk['hakkimizda'][1], 'sitesini kim hazırlıyor?'),
    str_contains($siHk['hakkimizda'][1], 'vergi dairesi mi?'),
    (bool) preg_match('#<h2 id="hazirlayan">Hazırlayan</h2>\s*<p>[^\n]*(SMMM|mali müşavir)#iu', $siHk['hakkimizda'][1]), // bölümde unvan yok
], [true, true, true, false]);

// Seed ayarları ile 0036'daki ayar değerleri aynı
$siSeed = require $siRoot . '/dev/seed-data.php';
$siSeedSet = array_column($siSeed['settings'], 1, 0);
$siMig = (string) file_get_contents($siRoot . '/database/migrations/0036_icerik_seo.php');
$eq('0036 ayarları seed ile aynı', array_map(static fn ($k) => str_contains($siMig, var_export($siSeedSet[$k] ?? '#yok#', true)),
    ['home_facts_not', 'home_trust_html']), [true, true]);
// home_tanim'in tanım cümlesi 0112 ile değişti: seed, 0112'nin yazdığı cümleyle başlar
$siMig112 = (string) file_get_contents($siRoot . '/database/migrations/0112_tecil_ve_fatura_sayfalari_site_tanimi_ve_kaynak_ayarlari.php');
$siTanim = strstr($siSeedSet['home_tanim'] ?? '', ' Resmî bir kurum', true);
$eq('home_tanim seed ile 0112 aynı', [is_string($siTanim) && str_contains($siMig112, var_export($siTanim, true))], [true]);
$eq('ana sayfa metinleri: "yayımlandığı gün" iddiası yok', [
    str_contains($siSeedSet['home_trust_html'] ?? '', 'yayımlandığı gün'), str_contains($siSeedSet['home_facts_not'] ?? '', 'yayımlandığı gün'),
], [false, false]);

// 0036: yalnız eski varsayılanı günceller (test veritabanında)
$siDb = Database::instance();
$siMigDef = require $siRoot . '/database/migrations/0036_icerik_seo.php';
$siDb->query('UPDATE seo_meta SET title = ?, description = ? WHERE route_key = ?',
    ['KDV Hesaplama {Yıl}: KDV Dahil ve Hariç Tutar', 'Panelde elle yazılmış açıklama', 'tool:kdv-hesaplama']);
$siDb->query('DELETE FROM seo_meta WHERE route_key = ?', ['tool:adat-hesaplama']);
$siDb->query("UPDATE tool_categories SET content = 'Panel içeriği' WHERE slug = ?", ['ticari-hesaplamalar']);
$siDb->query("UPDATE tool_categories SET content = NULL WHERE slug = ?", ['vergi-hesaplamalari']);
($siMigDef['up'])($siDb);
($siMigDef['up'])($siDb); // idempotent
$eq('0036: eski başlık güncellenir, panel açıklaması korunur, eksik kayıt eklenir', [
    $siDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['tool:kdv-hesaplama']),
    (int) $siDb->value('SELECT COUNT(*) FROM seo_meta WHERE route_key = ?', ['tool:adat-hesaplama']),
    $siDb->value('SELECT content FROM tool_categories WHERE slug = ?', ['ticari-hesaplamalar']),
    $siDb->value('SELECT content FROM tool_categories WHERE slug = ?', ['vergi-hesaplamalari']) === $siCat['vergi-hesaplamalari'],
], [['title' => $siSeo['tool:kdv-hesaplama'][0], 'description' => 'Panelde elle yazılmış açıklama'], 1, 'Panel içeriği', true]);
$siDb->query('UPDATE seo_meta SET description = ? WHERE route_key = ?', [$siSeo['tool:kdv-hesaplama'][1], 'tool:kdv-hesaplama']);
$siDb->query('UPDATE tool_categories SET content = ? WHERE slug = ?', [$siCat['ticari-hesaplamalar'], 'ticari-hesaplamalar']);
App\Core\Cache::clear();
