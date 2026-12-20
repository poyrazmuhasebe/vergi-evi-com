<?php
declare(strict_types=1);

/**
 * Bilgi fişi (598 Sıra No.lu Tebliğ) ve mali müşavir e-dönüşüm bedeli rehberleri, görselleri ve bunları mevcut kurulumlara taşıyan
 * migration (0129); kâğıt fatura, şahıs ve limited şirket rehberlerindeki bilgi fişi cümlesi — dev/test-araclar.php tarafından yüklenir.
 */

use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\Database;

$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$rbDb = Database::instance();
$rbRehber = require ROOT_PATH . '/database/content/rehberler.php';
$rbSeo = require ROOT_PATH . '/database/content/seo.php';
$rbKd = require ROOT_PATH . '/database/content/kart-degerleri.php';
$rbYeni = [
    'bilgi-fisi-kalkiyor-2027' => ['Bilgi Fişi 2027\'de Kalkıyor mu? 598 Sıra No.lu Tebliğ', 'e-fatura-e-arsiv'],
    'mali-musavir-e-donusum-bedeli' => ['Mali Müşavirin Yıllık e-Dönüşüm Bedeli Neyi Karşılar?', 'defter-ve-muhasebe'],
];

// Tam istek alt süreçte (App::notFound exit eder): durum kodu + gövde
$rbDir = sys_get_temp_dir() . '/rb-istek-' . getmypid();
@mkdir($rbDir, 0700);
$rbScript = $rbDir . '/istek.php';
file_put_contents($rbScript, '<?php
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $argv[1]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "192.0.2.72"; $_SERVER["HTTP_USER_AGENT"] = "rehber-testi";
$_SERVER["QUERY_STRING"] = ""; $_GET = [];
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); });
require ' . var_export(ROOT_PATH . '/index.php', true) . ';
');
$rbRender = static function (string $slug) use ($rbScript): array {
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($rbScript)
        . ' ' . escapeshellarg('/rehber/' . $slug) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    preg_match('/@@KOD:(\d+)\s*$/', $out, $m);
    return [(int) ($m[1] ?? 0), $out];
};

Cache::clear();
foreach ($rbYeni as $slug => [$baslik]) {
    // Kurulumda sayfa ve seo_meta var (konu ataması aşağıda göç koşusunda denetlenir: önceki test dosyaları konuları değiştirebilir)
    $row = $rbDb->fetch("SELECT title, is_active FROM pages WHERE slug = ? AND section = 'rehber'", [$slug]);
    $seoRow = $rbDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['page:' . $slug]);
    $eq("rehber {$slug}: sayfa ve seo_meta kurulumda", [$row['title'] ?? null, (int) ($row['is_active'] ?? 0),
        $seoRow ? [(string) $seoRow['title'], (string) $seoRow['description']] : null],
        [$baslik, 1, $rbSeo['page:' . $slug]]);

    // Sayfa 200, H1, açıklama, iki görsel (ilki tembel değil, ikincisi tembel) ve dosyalar var
    [$kod, $html] = $rbRender($slug);
    preg_match('#<h1[^>]*>(.*?)</h1>#s', $html, $h1);
    preg_match('#<meta name="description" content="([^"]*)"#', $html, $desc);
    preg_match_all('#<img src="(/assets/img/rehber/[^"]+\.webp)" alt="([^"]+)" width="1200" height="675"( loading="lazy")?>#u', $html, $img, PREG_SET_ORDER);
    $eq("rehber {$slug}: 200, H1, seo açıklaması", [$kod, html_entity_decode(strip_tags($h1[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        html_entity_decode($desc[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8')], [200, $baslik, $rbSeo['page:' . $slug][1]]);
    $eq("rehber {$slug}: iki görsel figure içinde, ilki hemen yüklenir, dosyalar 1200x675", [
        count($img), substr_count($html, '<figure><img src="/assets/img/rehber/'),
        array_map(static fn ($m) => $m[1], $img), array_map(static fn ($m) => ($m[3] ?? '') !== '', $img),
        array_map(static fn ($m) => is_file(ROOT_PATH . $m[1]) ? array_slice((array) getimagesize(ROOT_PATH . $m[1]), 0, 2) : null, $img),
    ], [2, 2, ["/assets/img/rehber/{$slug}-foto-1.webp", "/assets/img/rehber/{$slug}-foto-2.webp"], [false, true], [[1200, 675], [1200, 675]]]);

    // İçerik dili: uzun tire yok, taslak yorumu gövdede yok, iç bağlantılar var olan rehber/araç/oran yollarına gider
    $govde = (string) $rbRehber[$slug][1];
    preg_match_all('#href="(/(?:rehber|araclar|oranlar)/[^"]+)"#', $govde, $lnk);
    $kirik = [];
    foreach (array_unique($lnk[1]) as $yol) {
        [, $bolum, $s] = explode('/', $yol);
        $var = $bolum === 'araclar'
            ? (bool) $rbDb->value('SELECT id FROM tools WHERE slug = ? AND is_active = 1', [$s])
            : (bool) $rbDb->value('SELECT id FROM pages WHERE section = ? AND slug = ? AND is_active = 1', [$bolum, $s]);
        if (!$var) {
            $kirik[] = $yol;
        }
    }
    $eq("rehber {$slug}: uzun tire, taslak yorumu ve kırık iç bağlantı yok", [str_contains($govde, '—'), str_contains($govde, '<!--'), $kirik],
        [false, false, []]);
}

// Sitemap ve rehber konusu (kart-degerleri.php)
$rbSitemap = SeoController::sitemapXml();
$eq('rehber: iki sayfa sitemap\'te', [str_contains($rbSitemap, '/rehber/bilgi-fisi-kalkiyor-2027</loc>'),
    str_contains($rbSitemap, '/rehber/mali-musavir-e-donusum-bedeli</loc>')], [true, true]);
$rbKonular = [];
foreach ($rbKd['rehber_konulari'] as [$k, , , $s]) {
    foreach ($s as $x) {
        $rbKonular[$x] = $k;
    }
}
$eq('rehber: konular kart-degerleri.php\'de', [$rbKonular['bilgi-fisi-kalkiyor-2027'] ?? null, $rbKonular['mali-musavir-e-donusum-bedeli'] ?? null],
    ['e-fatura-e-arsiv', 'defter-ve-muhasebe']);

// Kâğıt fatura ve şirket kuruluşu rehberleri: yazar kasa fişi kalkmıyor, yeni rehbere bağlantı var, eski "doğrulanamamıştır" cümlesi yok
$rbKagit = (string) $rbRehber['kagit-fatura-kalkiyor-2027'][1];
$eq('kâğıt fatura rehberi: bilgi fişi cümlesi yeni metinle', [
    str_contains($rbKagit, 'Perakende satışlarda verilen yazar kasa (ÖKC) fişi ve perakende satış fişi ise kaldırılmamıştır.'),
    str_contains($rbKagit, '<a href="/rehber/bilgi-fisi-kalkiyor-2027">bilgi fişi 2027</a> rehberindedir.'),
    str_contains($rbKagit, 'kaldırılacağına ilişkin iddialar resmî bir kaynakla doğrulanamamıştır'),
], [true, true, false]);
$eq('şirket kuruluşu rehberleri: bilgi fişi bağlantısı, "bilgi fişi kaldırılıyor" kalıbı yok', array_map(static fn (string $s) => [
    str_contains((string) $rbRehber[$s][1], '/rehber/bilgi-fisi-kalkiyor-2027'), str_contains((string) $rbRehber[$s][1], '"bilgi fişi" kaldırılıyor'),
], ['sahis-sirketi-nasil-kurulur', 'limited-sirket-nasil-kurulur']), [[true, false], [true, false]]);
$eq('kurulumda üç rehberin içeriği rehberler.php ile aynı', array_map(static fn (string $s) => rtrim(str_replace("\r\n", "\n",
    (string) $rbDb->value("SELECT content FROM pages WHERE section = 'rehber' AND slug = ?", [$s]))) === rtrim((string) $rbRehber[$s][1]),
    ['kagit-fatura-kalkiyor-2027', 'sahis-sirketi-nasil-kurulur', 'limited-sirket-nasil-kurulur']), [true, true, true]);

// 0129: eski varsayılanı taşıyan sayfa güncellenir; panelden düzenlenmiş sayfaya dokunulmaz ve not düşülür; ikinci koşu bir şey değiştirmez
$rbMig = require ROOT_PATH . '/database/migrations/0129_bilgi_fisi_ve_e_donusum_bedeli_rehberleri.php';
$rbSakla = $rbDb->fetchAll("SELECT id, slug, content, updated_at FROM pages WHERE section = 'rehber'
    AND slug IN ('kagit-fatura-kalkiyor-2027', 'sahis-sirketi-nasil-kurulur', 'limited-sirket-nasil-kurulur')");
$rbEskiCumle = '<p>598 Sıra No.lu VUK Genel Tebliği ile 1 Ocak 2027\'den itibaren e-Belge mevzuatındaki "bilgi fişi" tanımı ve bilgi fişinin e-Arşiv fatura çıktısı ya da sevk irsaliyesi yerine kullanılabildiği haller kaldırılmıştır. Perakende satışlarda verilen yazar kasa (ÖKC) fişi ve perakende satış fişi ise kaldırılmamıştır. Ayrıntılar <a href="/rehber/bilgi-fisi-kalkiyor-2027">bilgi fişi 2027</a> rehberindedir. Fatura';
// Eski varsayılan: yeni cümle geri alınır (sha256 özeti 0129'daki ile tutmalı); 0150 sadeleştirmesinden önceki dondurulmuş metinden kurulur
$rb0150Oncesi = require ROOT_PATH . '/database/migrations/veri/0150_onceki_metinler.php';
$rbKagitEski = str_replace($rbEskiCumle, '<p>Perakende satışlarda düzenlenen kâğıt fişlerin de kaldırılacağına ilişkin iddialar resmî bir kaynakla doğrulanamamıştır; bu konu netleşmemiştir. Fatura',
    (string) ($rb0150Oncesi['kagit-fatura-kalkiyor-2027'] ?? $rbKagit));
$eq('0129: geri kurulan eski kâğıt fatura metni göçteki özetle aynı', hash('sha256', rtrim($rbKagitEski)),
    '04b97b125b32141238e942a4e63d68ca57c310037f0a29155f3ab84bee3a2586');
$rbDb->query("UPDATE pages SET content = ? WHERE section = 'rehber' AND slug = 'kagit-fatura-kalkiyor-2027'", [$rbKagitEski]);
$rbDb->query("UPDATE pages SET content = ? WHERE section = 'rehber' AND slug = 'sahis-sirketi-nasil-kurulur'", ['<p>Panelden yazılmış metin; bilgi fişi kaldırılıyor.</p>']);
$rbDb->query("DELETE FROM pages WHERE section = 'rehber' AND slug = 'bilgi-fisi-kalkiyor-2027'");
$rbDb->query("UPDATE pages SET category_id = NULL WHERE section = 'rehber' AND slug = 'mali-musavir-e-donusum-bedeli'");
$rbDb->query("DELETE FROM seo_meta WHERE route_key = 'page:bilgi-fisi-kalkiyor-2027'");
$rbDb->query("DELETE FROM audit_log WHERE detail LIKE '0129:%'");
$rbKos = static function () use ($rbMig, $rbDb): void {
    ob_start();
    try {
        $rbMig['up']($rbDb);
    } finally {
        ob_end_clean();
    }
};
$rbKos();
$rbDurum = static fn (): array => [
    $rbDb->value("SELECT content FROM pages WHERE section = 'rehber' AND slug = 'kagit-fatura-kalkiyor-2027'") === $rbKagit,
    $rbDb->value("SELECT content FROM pages WHERE section = 'rehber' AND slug = 'sahis-sirketi-nasil-kurulur'"),
    array_map(static fn (string $s) => $rbDb->value("SELECT c.slug FROM pages p JOIN page_categories c ON c.id = p.category_id
        WHERE p.section = 'rehber' AND p.slug = ?", [$s]), array_keys($rbYeni)),
    (int) $rbDb->value("SELECT COUNT(*) FROM seo_meta WHERE route_key = 'page:bilgi-fisi-kalkiyor-2027'"),
    (int) $rbDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0129: /rehber/sahis-sirketi-nasil-kurulur%'"),
    (int) $rbDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0129:%'"),
];
$rbIlk = $rbDurum();
$eq('0129: eski varsayılan güncellenir, panel metni korunur ve not düşülür, silinen sayfa ve seo_meta yeniden eklenir',
    $rbIlk, [true, '<p>Panelden yazılmış metin; bilgi fişi kaldırılıyor.</p>', array_column($rbYeni, 1), 1, 1, 1]);
$rbKos();
$eq('0129: ikinci koşu bir şey değiştirmez (idempotent)', $rbDurum(), $rbIlk);

foreach ($rbSakla as $r) {
    $rbDb->update('pages', ['content' => $r['content'], 'updated_at' => $r['updated_at']], 'id = :id', ['id' => $r['id']]);
}
$rbDb->query("DELETE FROM audit_log WHERE detail LIKE '0129:%'");
@unlink($rbScript);
@rmdir($rbDir);
Cache::clear();
