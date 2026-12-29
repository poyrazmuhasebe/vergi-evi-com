<?php
declare(strict_types=1);

/**
 * %18 tecil faiziyle taksitlendirme rehberi (/rehber/vergi-sgk-borcu-yuzde-18-tecil), görselleri, oran sayfasındaki bağlantı cümlesi
 * ve bunları mevcut kurulumlara taşıyan migration (0130); üç rehberde çizimler yerine fotoğraflar (0131) — dev/test-araclar.php tarafından yüklenir.
 */

use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Tools;

$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$tcDb = Database::instance();
$tcRehber = require ROOT_PATH . '/database/content/rehberler.php';
$tcSeo = require ROOT_PATH . '/database/content/seo.php';
$tcKd = require ROOT_PATH . '/database/content/kart-degerleri.php';
$tcOranlar = require ROOT_PATH . '/database/content/oranlar.php';
$tcSlug = 'vergi-sgk-borcu-yuzde-18-tecil';
$tcBaslik = 'Vergi ve SGK Borcuna %18 Tecil Faizi: 72 Ay Taksit 2027';
$tcOranSlug = 'gecikme-zammi-ve-tecil-faizi-orani';
$tcBag = '<a href="/rehber/vergi-sgk-borcu-yuzde-18-tecil">%18 tecil faiziyle taksitlendirme</a>';

// Tam istek alt süreçte (App::notFound exit eder): durum kodu + gövde
$tcDir = sys_get_temp_dir() . '/tc-istek-' . getmypid();
@mkdir($tcDir, 0700);
$tcScript = $tcDir . '/istek.php';
file_put_contents($tcScript, '<?php
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $argv[1]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "192.0.2.73"; $_SERVER["HTTP_USER_AGENT"] = "rehber-testi";
$_SERVER["QUERY_STRING"] = ""; $_GET = [];
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); });
require ' . var_export(ROOT_PATH . '/index.php', true) . ';
');
$tcRender = static function (string $yol) use ($tcScript): array {
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($tcScript)
        . ' ' . escapeshellarg($yol) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    preg_match('/@@KOD:(\d+)\s*$/', $out, $m);
    return [(int) ($m[1] ?? 0), $out];
};

Cache::clear();
$eq('tecil %18 rehberi: başlık en çok 60 karakter, seo açıklaması 140-160', [mb_strlen($tcRehber[$tcSlug][0] ?? ''),
    mb_strlen($tcSeo['page:' . $tcSlug][0] ?? '') <= 60, ($l = mb_strlen($tcSeo['page:' . $tcSlug][1] ?? '')) >= 140 && $l <= 160],
    [mb_strlen($tcBaslik), true, true]);

$row = $tcDb->fetch("SELECT title, is_active FROM pages WHERE slug = ? AND section = 'rehber'", [$tcSlug]);
$seoRow = $tcDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['page:' . $tcSlug]);
$eq('tecil %18 rehberi: sayfa ve seo_meta kurulumda', [$row['title'] ?? null, (int) ($row['is_active'] ?? 0),
    $seoRow ? [(string) $seoRow['title'], (string) $seoRow['description']] : null], [$tcBaslik, 1, $tcSeo['page:' . $tcSlug]]);

[$kod, $html] = $tcRender('/rehber/' . $tcSlug);
preg_match('#<h1[^>]*>(.*?)</h1>#s', $html, $h1);
preg_match('#<meta name="description" content="([^"]*)"#', $html, $desc);
preg_match_all('#<img src="(/assets/img/rehber/[^"]+\.webp)" alt="([^"]+)" width="1200" height="675"( loading="lazy")?>#u', $html, $img, PREG_SET_ORDER);
$eq('tecil %18 rehberi: 200, H1, seo açıklaması', [$kod, html_entity_decode(strip_tags($h1[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    html_entity_decode($desc[1] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8')], [200, $tcBaslik, $tcSeo['page:' . $tcSlug][1]]);
$eq('tecil %18 rehberi: iki görsel figure içinde, ilki hemen yüklenir, dosyalar 1200x675', [
    count($img), substr_count($html, '<figure><img src="/assets/img/rehber/'),
    array_map(static fn ($m) => $m[1], $img), array_map(static fn ($m) => ($m[3] ?? '') !== '', $img),
    array_map(static fn ($m) => is_file(ROOT_PATH . $m[1]) ? array_slice((array) getimagesize(ROOT_PATH . $m[1]), 0, 2) : null, $img),
], [2, 2, ["/assets/img/rehber/{$tcSlug}-foto-1.webp", "/assets/img/rehber/{$tcSlug}-foto-2.webp"], [false, true], [[1200, 675], [1200, 675]]]);

// İçerik: uzun tire yok, izinli etiketler, kırık iç bağlantı yok, ana tarih ve oranlar yerinde, 900-1300 kelime
$govde = (string) $tcRehber[$tcSlug][1];
preg_match_all('#href="(/(?:rehber|araclar|oranlar)/[^"]+)"#', $govde, $lnk);
$kirik = [];
foreach (array_unique($lnk[1]) as $yol) {
    [, $bolum, $s] = explode('/', $yol);
    $var = $bolum === 'araclar'
        ? (bool) $tcDb->value('SELECT id FROM tools WHERE slug = ? AND is_active = 1', [$s])
        : (bool) $tcDb->value('SELECT id FROM pages WHERE section = ? AND slug = ? AND is_active = 1', [$bolum, $s]);
    if (!$var) {
        $kirik[] = $yol;
    }
}
preg_match_all('#<([a-z0-9]+)[\s>]#', $govde, $etk);
$izinli = ['p', 'h2', 'h3', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'strong', 'a', 'figure', 'img', 'figcaption'];
$kelime = count(preg_split('/\s+/u', trim(strip_tags($govde))) ?: []);
$eq('tecil %18 rehberi: uzun tire, taslak yorumu, izinsiz etiket ve kırık iç bağlantı yok', [str_contains($govde, '—'), str_contains($govde, '–'),
    str_contains($govde, '<!--'), array_values(array_diff(array_unique($etk[1]), $izinli)), $kirik, $kelime >= 900 && $kelime <= 1300],
    [false, false, false, [], [], true]);
$eq('tecil %18 rehberi: tarihler, oranlar ve örnek hesap sonuçları', array_map(static fn (string $s) => str_contains($govde, $s), [
    '05.02.2027', '01.02.2027', 'Yıllık %18', '19.813,88 TL', '31.922,33 TL', '<h2>Netleşmemiş konular</h2>', '<h2>Kaynaklar</h2>',
    'https://www.resmigazete.gov.tr/eskiler/2026/12/20261203-4.htm',
]), array_fill(0, 8, true));

// Örnek hesap tablosu: lira kesirleri ilk taksitte, her ayın son günü, gün = başvuru ve ödeme günü dahil, faiz = taksit × oran × gün / 36.000
$tcOrnek = static function (float $oran): float {
    $basvuru = new DateTimeImmutable('2027-01-15');
    $t = 0.0;
    for ($i = 0; $i < 24; $i++) {
        $tarih = (new DateTimeImmutable('2027-02-01'))->modify("+{$i} month")->modify('last day of this month');
        $t += round(($i === 0 ? 4182 : 4166) * $oran * ($basvuru->diff($tarih)->days + 1) / 36000, 2);
    }
    return round($t, 2);
};
$eq('tecil %18 rehberi: örnek hesap yeniden üretilir', [$tcOrnek(18), $tcOrnek(29), 4182 + 23 * 4166], [19813.88, 31922.33, 100000]);

$tcSitemap = SeoController::sitemapXml();
$tcKonu = null;
foreach ($tcKd['rehber_konulari'] as [$k, , , $s]) {
    if (in_array($tcSlug, $s, true)) {
        $tcKonu = $k;
    }
}
$eq('tecil %18 rehberi: sitemap, konu, tecil araçlarından bağlantı', [str_contains($tcSitemap, '/rehber/' . $tcSlug . '</loc>'), $tcKonu,
    in_array('/rehber/' . $tcSlug, array_column(Tools::ilgiliSayfalar(['slug' => 'tecil-faizi-hesaplama']), 'url'), true)],
    [true, 'vergi-ve-sgk-borclari', true]);

// Oran sayfası varsayılanı ve kurulum: tek bağlantı cümlesi
$tcOranVars = (string) $tcOranlar[$tcOranSlug][1];
$eq('oran sayfası: %18 rehberine tek bağlantı, kurulumdaki içerik varsayılanla aynı', [substr_count($tcOranVars, $tcBag),
    rtrim(str_replace("\r\n", "\n", (string) $tcDb->value("SELECT content FROM pages WHERE section = 'oranlar' AND slug = ?", [$tcOranSlug])))
        === rtrim($tcOranVars)], [1, true]);

// 0130: eski varsayılanı taşıyan oran sayfası güncellenir; panelden düzenlenmiş sayfaya dokunulmaz ve not düşülür; ikinci koşu bir şey değiştirmez
$tcMig = require ROOT_PATH . '/database/migrations/0130_yuzde_18_tecil_rehberi.php';
$tcSakla = $tcDb->fetch("SELECT id, content, updated_at FROM pages WHERE section = 'oranlar' AND slug = ?", [$tcOranSlug]);
// 0150 sadeleştirmesinden önceki dondurulmuş metinden geri kurulur
$tc0150Oncesi = require ROOT_PATH . '/database/migrations/veri/0150_onceki_metinler.php';
$tcEski = str_replace(' Başvuru adımları ve örnek hesap ' . $tcBag . ' rehberindedir.', '', (string) ($tc0150Oncesi[$tcOranSlug] ?? $tcOranVars));
$eq('0130: geri kurulan eski oran sayfası metni göçteki özetle aynı', hash('sha256', rtrim($tcEski)),
    '820db8b7de79b8559a99461efbcc0b9291f96bbd95515dee545a76b459ae9a33');
$tcKos = static function () use ($tcMig, $tcDb): void {
    ob_start();
    try {
        $tcMig['up']($tcDb);
    } finally {
        ob_end_clean();
    }
};
$tcDurum = static fn (): array => [
    $tcDb->value("SELECT content FROM pages WHERE section = 'oranlar' AND slug = ?", [$tcOranSlug]),
    (int) $tcDb->value("SELECT COUNT(*) FROM pages WHERE section = 'rehber' AND slug = ?", [$tcSlug]),
    $tcDb->value("SELECT c.slug FROM pages p JOIN page_categories c ON c.id = p.category_id WHERE p.section = 'rehber' AND p.slug = ?", [$tcSlug]),
    (int) $tcDb->value('SELECT COUNT(*) FROM seo_meta WHERE route_key = ?', ['page:' . $tcSlug]),
    (int) $tcDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0130:%'"),
];

// a) Eski varsayılan: güncellenir; silinen sayfa, konu ataması ve seo_meta yeniden kurulur
$tcDb->query("UPDATE pages SET content = ? WHERE section = 'oranlar' AND slug = ?", [$tcEski, $tcOranSlug]);
$tcDb->query("DELETE FROM pages WHERE section = 'rehber' AND slug = ?", [$tcSlug]);
$tcDb->query('DELETE FROM seo_meta WHERE route_key = ?', ['page:' . $tcSlug]);
$tcDb->query("DELETE FROM audit_log WHERE detail LIKE '0130:%'");
$tcKos();
$tcIlk = $tcDurum();
$eq('0130: eski varsayılan güncellenir, sayfa, konu ve seo_meta yeniden eklenir, not yok', $tcIlk,
    [$tcOranVars, 1, 'vergi-ve-sgk-borclari', 1, 0]);
$tcKos();
$eq('0130: ikinci koşu bir şey değiştirmez (idempotent)', $tcDurum(), $tcIlk);

// b) Panelden düzenlenmiş oran sayfası: dokunulmaz, tek not düşülür; panelden değiştirilmiş seo_meta korunur
$tcPanel = '<p>Panelden yazılmış oran metni.</p>';
$tcDb->query("UPDATE pages SET content = ? WHERE section = 'oranlar' AND slug = ?", [$tcPanel, $tcOranSlug]);
$tcDb->query('UPDATE seo_meta SET title = ? WHERE route_key = ?', ['Panel başlığı', 'page:' . $tcSlug]);
$tcKos();
$tcKos();
$eq('0130: panelden düzenlenmiş oran sayfasına ve seo_meta\'ya dokunulmaz, not bir kez düşülür', [$tcDurum()[0], $tcDurum()[4],
    $tcDb->value('SELECT title FROM seo_meta WHERE route_key = ?', ['page:' . $tcSlug])], [$tcPanel, 1, 'Panel başlığı']);

$tcDb->update('pages', ['content' => $tcSakla['content'], 'updated_at' => $tcSakla['updated_at']], 'id = :id', ['id' => $tcSakla['id']]);
$tcDb->update('seo_meta', ['title' => $tcSeo['page:' . $tcSlug][0]], 'route_key = :k', ['k' => 'page:' . $tcSlug]);
$tcDb->query("DELETE FROM audit_log WHERE detail LIKE '0130:%'");
// 0131: çizim görselleri yerine fotoğraflar. Eski varsayılanı taşıyan sayfa güncellenir; panelden düzenlenmiş sayfaya dokunulmaz
// ve not bir kez düşülür; ikinci koşu bir şey değiştirmez
$fgMig = require ROOT_PATH . '/database/migrations/0131_rehber_gorselleri_fotograf.php';
$fgEskiAlt = [
    'bilgi-fisi-kalkiyor-2027' => [
        'Dükkân tezgâhında yazar kasadan çıkan fişin telefon ekranında dijital belgeye dönüşmesini anlatan çizim',
        'Bir yanda eski kâğıt fiş koçanları, öbür yanda dijital belgeler; ortada esnaf ile müşteri tokalaşıyor',
    ],
    'mali-musavir-e-donusum-bedeli' => [
        'Masanın kenarında kâğıt defter; dizüstü bilgisayarda defterin mühürlü dosyaya, sunucuya ve buluta gidişi, yanında yazıcı, dosyalar ve zımba',
        'Firma sahibi ile muhasebeci masada; tablette yıllık maliyet dağılımı ve takvim görünüyor',
    ],
    $tcSlug => [
        'Dükkânının önünde rahatlamış esnaf; büyük taş blok küçük eşit parçalara bölünerek ufka uzanıyor, üstte yüzde oranının düştüğünü gösteren rozet',
        'Atölye sahibi işveren ile muhasebecisi dizüstü bilgisayarda taksit planına bakıyor; duvarda işaretli kış takvimi, masada kum saati, vergi ve SGK dosyaları',
    ],
];
$fgOzet = [
    'bilgi-fisi-kalkiyor-2027' => '5ce4cafbe74a2d705ddbdbc898a7d6de341e36f4fe4c6628c3f9ed175bd83797',
    'mali-musavir-e-donusum-bedeli' => '7e4fb0b3772659d77921297d315bb37ea3269cb74ce2c2176e52ae7679938fb6',
    $tcSlug => '0ab91ceb74a5c7eaafe5b52307b71eb977c4f7c507b5d1259b9d4f7a5f054d30',
];
// Yeni varsayılandan eski varsayılanı geri kur: fotoğraf etiketleri eski çizim etiketlerine döner (0143 ve 0150 sadeleştirmelerinden önceki dondurulmuş metinlerden)
$tc0143Oncesi = require ROOT_PATH . '/database/migrations/veri/0143_onceki_metinler.php';
$fgEski = [];
foreach ($fgEskiAlt as $slug => $altlar) {
    $fgEski[$slug] = preg_replace_callback('#<img src="/assets/img/rehber/' . preg_quote($slug, '#') . '-foto-([12])\.webp" alt="[^"]+" width="1200" height="675"#u',
        static fn (array $m): string => '<img src="/assets/img/rehber/' . $slug . '-' . $m[1] . '.webp" alt="' . $altlar[(int) $m[1] - 1]
            . '" width="1200" height="671"', (string) ($tc0143Oncesi[$slug] ?? $tc0150Oncesi[$slug] ?? $tcRehber[$slug][1]));
}
$eq('0131: geri kurulan eski rehber metinleri göçteki özetlerle aynı',
    array_map(static fn (string $t): string => hash('sha256', rtrim($t)), $fgEski), $fgOzet);

$fgSakla = [];
foreach (array_keys($fgOzet) as $slug) {
    $fgSakla[$slug] = $tcDb->fetch("SELECT id, content, updated_at FROM pages WHERE section = 'rehber' AND slug = ?", [$slug]);
}
$fgKos = static function () use ($fgMig, $tcDb): void {
    ob_start();
    try {
        $fgMig['up']($tcDb);
    } finally {
        ob_end_clean();
    }
};
$fgIcerik = static fn (string $slug): string => (string) $tcDb->value("SELECT content FROM pages WHERE section = 'rehber' AND slug = ?", [$slug]);
$fgNot = static fn (): int => (int) $tcDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0131:%'");

// a) Üç sayfa da eski varsayılanda: hepsi güncellenir, not yok; ikinci koşu bir şey değiştirmez
$tcDb->query("DELETE FROM audit_log WHERE detail LIKE '0131:%'");
foreach ($fgEski as $slug => $t) {
    $tcDb->query("UPDATE pages SET content = ?, updated_at = ? WHERE section = 'rehber' AND slug = ?", [$t, '2026-01-01 00:00:00', $slug]);
}
$fgKos();
$fgIlk = [array_map($fgIcerik, array_keys($fgOzet)), $fgNot()];
$eq('0131: eski varsayılan fotoğraflı yeni varsayılanla değişir, not yok', $fgIlk,
    [array_map(static fn (string $s): string => (string) $tcRehber[$s][1], array_keys($fgOzet)), 0]);
$fgGuncel = array_map(static fn (string $s): string => (string) $tcDb->value("SELECT updated_at FROM pages WHERE section = 'rehber' AND slug = ?", [$s]),
    array_keys($fgOzet));
$fgKos();
$eq('0131: ikinci koşu bir şey değiştirmez (içerik, updated_at, not)', [array_map($fgIcerik, array_keys($fgOzet)), $fgNot(),
    array_map(static fn (string $s): string => (string) $tcDb->value("SELECT updated_at FROM pages WHERE section = 'rehber' AND slug = ?", [$s]),
        array_keys($fgOzet))], [$fgIlk[0], 0, $fgGuncel]);

// b) Panelden düzenlenmiş sayfa (eski görselle): dokunulmaz, not bir kez; öbür sayfalar eski varsayılandaysa yine güncellenir
$fgPanel = $fgEski[$tcSlug] . "\n<p>Panelden eklenen paragraf.</p>";
$tcDb->query("UPDATE pages SET content = ? WHERE section = 'rehber' AND slug = ?", [$fgPanel, $tcSlug]);
$tcDb->query("UPDATE pages SET content = ? WHERE section = 'rehber' AND slug = ?", [$fgEski['bilgi-fisi-kalkiyor-2027'], 'bilgi-fisi-kalkiyor-2027']);
$fgKos();
$fgKos();
$eq('0131: panelden düzenlenmiş sayfaya dokunulmaz, not bir kez düşülür; eski varsayılandaki sayfa güncellenir', [$fgIcerik($tcSlug), $fgNot(),
    (int) $tcDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE ?", ['0131: /rehber/' . $tcSlug . ' %']),
    $fgIcerik('bilgi-fisi-kalkiyor-2027') === (string) $tcRehber['bilgi-fisi-kalkiyor-2027'][1]], [$fgPanel, 1, 1, true]);

foreach ($fgSakla as $slug => $r) {
    if ($r) {
        $tcDb->update('pages', ['content' => $r['content'], 'updated_at' => $r['updated_at']], 'id = :id', ['id' => $r['id']]);
    }
}
$tcDb->query("DELETE FROM audit_log WHERE detail LIKE '0131:%'");
@unlink($tcScript);
@rmdir($tcDir);
Cache::clear();

// Paylaşım önizlemesi: fotoğraflı üç rehberde og:image sayfanın ilk fotoğrafından kırpılmış 1200×630 JPEG'dir.
// Sayfa kartları dışa aktarılmadıysa (klasörde hiç page-* yok) denetim atlanır; tek kart eksikse hata verir.
$ogKartVar = (glob(ROOT_PATH . '/assets/img/og/page-*') ?: []) !== [];
$ogSonuc = [];
foreach (!$ogKartVar ? [] : ['bilgi-fisi-kalkiyor-2027', 'mali-musavir-e-donusum-bedeli', $tcSlug] as $slug) {
    $dosya = ROOT_PATH . '/assets/img/og/page-' . $slug . '.jpg';
    $boyut = is_file($dosya) ? getimagesize($dosya) : false;
    $head = \App\Core\Seo::for('page:' . $slug, ['title' => 'x'])->render();
    $ogSonuc[] = [$boyut ? [$boyut[0], $boyut[1], $boyut['mime']] : null, filesize($dosya) < 300000,
        (bool) preg_match('~og:image" content="[^"]*/assets/img/og/page-' . preg_quote($slug, '~') . '\.jpg\?v=\d+"~', $head),
        str_contains($head, 'og:image:type" content="image/jpeg"')];
}
$eq('Fotoğraflı rehberlerin paylaşım görseli ilk fotoğraftan kırpılmış JPEG', $ogSonuc,
    $ogKartVar ? array_fill(0, 3, [[1200, 630, 'image/jpeg'], true, true, true]) : []);
