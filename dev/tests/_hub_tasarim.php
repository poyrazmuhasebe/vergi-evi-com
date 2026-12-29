<?php
declare(strict_types=1);

/**
 * /oranlar canlı gösterge paneli ve /rehber okuma listesi (Tasarım A; migration 0071):
 *  - CardValue: biçim (1/2/3 parça), ek ad alanları, çözülemeyen/tablo yer tutucusu → null (kartta özet), sayısız metin bayrağı.
 *  - /oranlar: öne çıkan kartlar = is_featured + çözülen kart değeri (sort_order), değerler parametreden (çiğ "{{" yok), kategori
 *    çapaları ve h3 sırası menüyle aynı, her kartta tarih, başlık sırası, ItemList; bozuk kart değeri özete düşer; 0071 idempotent.
 *  - /rehber: tek öne çıkan, konu etiketi, okuma süresi, çip yalnız ≥2 yazılı konu, ?konu süzgeci, ?sayfa sayfalama (noindex),
 *    geçersiz konu/sayfa 404, 3+ konuda menü mega + başlık ?konu adresi.
 *  - Panel: kart değeri + öne çıkan kaydı, canlı önizleme ucu (yetki), site haritası.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Cache;
use App\Core\CardValue;
use App\Core\Config;
use App\Core\Database;
use App\Core\Menu;

$htRoot = dirname(__DIR__, 2);
$htDb = Database::instance();
$htMig = require $htRoot . '/database/migrations/0071_sayfa_kart_degeri.php';
$htPid = getmypid();
$htDir = sys_get_temp_dir() . '/ht-oturum-' . $htPid;
@mkdir($htDir, 0700);
$htScript = $htDir . '/istek.php';
// Tam istek alt süreçte (App::notFound exit eder): durum kodu + gövde. admin > 0 ise panel oturumu açılır.
file_put_contents($htScript, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "192.0.2.71"; $_SERVER["HTTP_USER_AGENT"] = "hub-tasarim-testi";
$_SERVER["QUERY_STRING"] = (string) parse_url($o["u"], PHP_URL_QUERY);
parse_str($_SERVER["QUERY_STRING"], $_GET);
$_POST = $o["p"];
if ($o["admin"] > 0) {
  session_save_path(' . var_export($htDir, true) . '); session_name("MA_OTURUM"); session_start();
  $_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "hub-tasarim-testi"); $_SESSION["_last"] = time();
  $_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
  if ($o["m"] === "POST") { $_POST["_csrf"] = "deneme-belirteci"; }
}
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); if (session_status() === PHP_SESSION_ACTIVE) { session_destroy(); } });
require ' . var_export($htRoot . '/index.php', true) . ';
');
$htIstek = static function (string $m, string $u, array $p = [], int $admin = 0) use ($htScript): array {
    $j = $htScript . '.' . bin2hex(random_bytes(4)) . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'admin' => $admin]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($htScript) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    preg_match('/@@KOD:(\d+)\s*$/', $out, $mm);
    return [(int) ($mm[1] ?? 0), $out];
};
$htXp = static function (string $html): DOMXPath {
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8">' . $html);
    libxml_clear_errors();
    return new DOMXPath($doc);
};
$htUyari = static fn (string $o): bool => (bool) preg_match('/Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:/', $o);
$htMain = static fn (string $o): string => preg_match('#<main\b.*?</main>#s', $o, $m) ? $m[0] : '';
$htTemizle = static function (): void {
    Menu::forgetSections();
    Cache::clear();
};
$htBasliklar = static function (DOMXPath $xp): array {
    $out = [];
    foreach ($xp->query('//main//*[self::h1 or self::h2 or self::h3 or self::h4]') as $h) {
        $out[] = (int) substr($h->nodeName, 1);
    }
    return $out;
};
$htSirali = static function (array $lv): bool {
    $prev = 0;
    foreach ($lv as $l) {
        if ($l > $prev + 1) {
            return false;
        }
        $prev = $l;
    }
    return $lv !== [] && $lv[0] === 1 && count(array_keys($lv, 1)) === 1;
};
$htLd = static function (string $html): ?array {
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    foreach ($m[1] as $j) {
        $d = json_decode($j, true);
        foreach ((array) ($d['@graph'] ?? [$d]) as $n) {
            if (($n['@type'] ?? '') === 'CollectionPage') {
                return $n['mainEntity'] ?? null;
            }
        }
    }
    return null;
};
$htPath = static fn (string $u): string => '/' . ltrim((string) preg_replace('#^https?://[^/]+#', '', $u), '/');

// ---------- 1) CardValue ----------
$eq('kart değeri: 1/2/3 parça, boşluk kırpılır, sayısız metin', [
    CardValue::resolve(' 12 TL '), CardValue::resolve('12 TL | açıklama'), CardValue::resolve('Etiket | 12 | not | fazlası'),
    CardValue::resolve('Faydalı ömür listesi | not')['numeric'] ?? null,
], [
    ['label' => '', 'value' => '12 TL', 'note' => '', 'numeric' => true], ['label' => '', 'value' => '12 TL', 'note' => 'açıklama', 'numeric' => true],
    ['label' => 'Etiket', 'value' => '12', 'note' => 'not', 'numeric' => true], false,
]);
$eq('kart değeri: boş, bilinmeyen/boş yer tutucu, tablo yer tutucusu, boş değer parçası → null (özet)', [
    CardValue::resolve(''), CardValue::resolve(null), CardValue::resolve('%{{yok:oran}}'), CardValue::resolve('{{kira:yok}}'),
    CardValue::resolve('{{tablo:asgari-ucret}}'), CardValue::resolve('Etiket |  | not'), CardValue::resolve('{{ kira:oran }} | x') !== null,
], [null, null, null, null, null, null, true]);
$htNs = [];
foreach (['asgari:brut', 'asgari:net', 'asgari:maliyet', 'sgk:taban', 'sgk:tavan', 'kidem:tavan', 'ydo:oran', 'ydo:yil', 'gv:en-dusuk', 'gv:en-yuksek',
    'memur:aylik', 'memur:taban', 'memur:yan-odeme', 'memur:baslangic', 'defter:alis', 'defter:satis', 'defter:hasilat', 'defter:yil', 'yiufe:yillik'] as $k) {
    [$a, $b] = explode(':', $k);
    $v = App\Core\RateWidgets::metin($a, $b);
    if ($v === null || $v === '' || !preg_match('/\d/', $v)) {
        $htNs[] = $k . '=' . var_export($v, true);
    }
}
$eq('kart değeri: ek ad alanlarının tümü çözülür (rakam içerir)', $htNs, []);
$eq('kart değeri: bilinmeyen anahtar null; asgari brüt = parametre; SGK tavanı = brüt × katsayı', [
    App\Core\RateWidgets::metin('asgari', 'yok'), App\Core\RateWidgets::metin('sgk', 'yok'),
    App\Core\RateWidgets::metin('asgari', 'brut') === App\Core\Num::tl(App\Core\Tax::float('asgari_ucret_brut')),
    App\Core\RateWidgets::metin('sgk', 'tavan') === App\Core\Num::tl(App\Core\Tax::sgkCeiling()),
    (bool) preg_match('/^%\d+(,\d+)?$/', (string) App\Core\RateWidgets::metin('yiufe', 'yillik')),
], [null, null, true, true, true]);

// ---------- 2) Migration 0071 varsayılanları ----------
$htOran = $htDb->fetchAll("SELECT slug, card_value, is_featured FROM pages WHERE section = 'oranlar' AND is_active = 1 ORDER BY sort_order, title");
$htBos = [];
foreach ($htOran as $r) {
    if ($r['slug'] !== 'parametre-merkezi' && CardValue::resolve($r['card_value']) === null
        && !in_array($r['slug'], ['reeskont-ve-avans-faiz-orani', 'kredi-karti-azami-faiz-oranlari', 'yasal-faiz-orani', 'memur-ve-emekli-zam-oranlari', 'tcmb-doviz-kurlari'], true)) {
        $htBos[] = $r['slug'];
    }
}
$eq('0071: parametre merkezi dışındaki her oran sayfasının varsayılan kart değeri çözülür', $htBos, []);
$htYeni = [];
foreach (['reeskont-ve-avans-faiz-orani', 'kredi-karti-azami-faiz-oranlari', 'yasal-faiz-orani', 'memur-ve-emekli-zam-oranlari', 'tcmb-doviz-kurlari'] as $s) {
    $r = $htDb->fetch("SELECT card_value FROM pages WHERE slug = ?", [$s]);
    if ($r !== null && trim((string) $r['card_value']) === '') {
        $htYeni[] = $s;
    }
}
$eq('0071: 0070 oran sayfaları (varsa) kart değeri alır', $htYeni, []);
$eq('0071: öne çıkan 6 oran sayfası', array_column(array_filter($htOran, static fn ($r) => (int) $r['is_featured'] === 1), 'slug'),
    array_values(array_intersect(array_column($htOran, 'slug'), ['asgari-ucret', 'sgk-taban-tavan', 'kira-artis-orani', 'gecikme-zammi-ve-tecil-faizi-orani', 'yeniden-degerleme-orani', 'tufe-endeksi-tablosu'])));
$htDb->query("UPDATE pages SET card_value = 'Panel | 1 | elle' WHERE slug = 'asgari-ucret'");
$htDb->query("UPDATE pages SET is_featured = 0 WHERE slug = 'sgk-taban-tavan'");
$htDb->query("UPDATE pages SET card_value = '' WHERE slug = 'kidem-tazminati-tavani'");
$htOnce = $htDb->fetchAll("SELECT slug, card_value, is_featured, category_id FROM pages ORDER BY slug");
($htMig['up'])($htDb);
($htMig['up'])($htDb);
$htSonra = $htDb->fetchAll("SELECT slug, card_value, is_featured, category_id FROM pages ORDER BY slug");
$htFark = [];
foreach ($htSonra as $i => $r) {
    if ($r != $htOnce[$i]) {
        $htFark[] = $r['slug'];
    }
}
$eq('0071: idempotent — panel değerine/öne çıkan tercihine dokunmaz, yalnız boş kart değerini doldurur; rehber konusu çoğalmaz', [
    $htFark, (string) $htDb->value("SELECT card_value FROM pages WHERE slug = 'kidem-tazminati-tavani'") !== '',
    (int) $htDb->value("SELECT COUNT(*) FROM page_categories WHERE section = 'rehber'"),
], [['kidem-tazminati-tavani'], true, 8]);
$htDb->query("UPDATE pages SET card_value = 'Asgari ücret (brüt) | {{asgari:brut}} TL | net {{asgari:net}} TL' WHERE slug = 'asgari-ucret'");
$htDb->query("UPDATE pages SET is_featured = 1 WHERE slug = 'sgk-taban-tavan'");
$htTemizle();

// ---------- 3) /oranlar gösterge paneli ----------
[$k, $o] = $htIstek('GET', '/oranlar');
$xp = $htXp($o);
$htMainHtml = $htMain($o);
$htFeat = array_values(array_filter($htDb->fetchAll("SELECT slug, title, card_value, is_featured FROM pages WHERE section = 'oranlar' AND is_active = 1 ORDER BY sort_order, title"),
    static fn ($r) => (int) $r['is_featured'] === 1 && CardValue::resolve($r['card_value']) !== null));
$htRb = iterator_to_array($xp->query('//section[@class="rb"]//a[@class="rb-card"]'));
$eq('oranlar: 200, uyarısız, ana içerikte çiğ yer tutucu yok', [$k, $htUyari($o), str_contains($htMainHtml, '{{')], [200, false, false]);
$eq('oranlar: öne çıkan kartlar = is_featured + çözülen kart değeri, sort_order sırası', array_map(static fn ($a) => $htPath($a->getAttribute('href')), $htRb),
    array_map(static fn ($r) => '/oranlar/' . $r['slug'], $htFeat));
$htKartlar = [];
foreach ($htRb as $i => $a) {
    $c = CardValue::resolve($htFeat[$i]['card_value']);
    $htKartlar[] = [trim((string) $xp->query('.//span[@class="rb-label"]', $a)->item(0)?->textContent), trim((string) $xp->query('.//span[contains(@class,"rb-value")]', $a)->item(0)?->textContent),
        $xp->query('.//span[@class="rb-date"]/time[@datetime]', $a)->length];
    $htBek[] = [$c['label'] !== '' ? $c['label'] : $htFeat[$i]['title'], $c['value'], 1];
}
$eq('oranlar: büyük kart etiket + canlı değer + tarih', $htKartlar, $htBek ?? []);
$eq('oranlar: asgari ücret kartı parametredeki brüt tutarı gösterir', str_contains($htMainHtml, App\Core\Num::tl(App\Core\Tax::float('asgari_ucret_brut')) . ' TL'), true);
$htCols = Menu::sectionColumns('oranlar', true);
$eq('oranlar: kategori h2 id = menü çapaları; kart başlıkları h3, menü sırasıyla', [
    array_map(static fn ($h) => $h->getAttribute('id'), iterator_to_array($xp->query('//main//section[contains(@class,"sec-group")]/h2[@id]'))),
    array_map(static fn ($a) => $htPath($a->getAttribute('href')), iterator_to_array($xp->query('//main//ul[@class="rate-list"]/li/h3/a'))),
], [array_column($htCols, 'slug'), array_merge(...array_map(static fn ($c) => array_column($c['pages'], 'url'), $htCols))]);
$htLi = iterator_to_array($xp->query('//main//ul[@class="rate-list"]/li'));
$eq('oranlar: her kompakt kartta tek bağlantı, değer ya da özet, güncellenme tarihi', [
    count(array_filter($htLi, static fn ($li) => $xp->query('.//a', $li)->length === 1)),
    count(array_filter($htLi, static fn ($li) => $xp->query('./p[contains(@class,"rcard-v") or @class="rcard-s"]', $li)->length === 1)),
    count(array_filter($htLi, static fn ($li) => $xp->query('./p[@class="rcard-d"]/time[@datetime]', $li)->length === 1)),
], [count($htLi), count($htLi), count($htLi)]);
$eq('oranlar: başlık sırası (tek h1, atlama yok); Parametre Merkezi girişi; kategori çipleri çapaya', [
    $htSirali($htBasliklar($xp)), $xp->query('//main//a[contains(@class,"sec-feature")][contains(@href,"/oranlar/parametre-merkezi")]')->length,
    array_map(static fn ($a) => $a->getAttribute('href'), iterator_to_array($xp->query('//main//nav[@aria-label="Kategoriler"]//a'))),
], [true, 1, array_map(static fn ($c) => '#' . $c['slug'], $htCols)]);
$htAktif = (int) $htDb->value("SELECT COUNT(*) FROM pages WHERE section = 'oranlar' AND is_active = 1");
$htList = $htLd($o);
$eq('oranlar: ItemList tüm aktif sayfalar (öne çıkan kartlar tekrar sayılmaz)', [$htList['numberOfItems'] ?? null, count(array_unique(array_column($htList['itemListElement'] ?? [], 'url')))], [$htAktif, $htAktif]);
$eq('oranlar: satır içi betik/olay niteliği yok (CSP)', [preg_match('#<script(?![^>]*(src=|type="application/(ld\+)?json"))[^>]*>#', $htMainHtml), preg_match('#\son[a-z]+=#', $htMainHtml)], [0, 0]);
// Bozuk kart değeri → özet; öne çıkan kapalı → büyük kartlarda yok
$htDb->query("UPDATE pages SET card_value = '{{kira:yok}} | x' WHERE slug = 'kira-artis-orani'");
$htDb->query("UPDATE pages SET is_featured = 0 WHERE slug = 'tufe-endeksi-tablosu'");
$htTemizle();
[$k, $o] = $htIstek('GET', '/oranlar');
$xp = $htXp($o);
$htKira = $xp->query('//main//ul[@class="rate-list"]/li[h3/a[contains(@href,"/oranlar/kira-artis-orani")]]')->item(0);
$eq('oranlar: çözülemeyen kart değeri → kartta özet, büyük kartlardan düşer; öne çıkan kapalı sayfa büyük kartta yok', [
    $k, $htKira ? $xp->query('./p[@class="rcard-s"]', $htKira)->length : null, $htKira ? $xp->query('./p[contains(@class,"rcard-v")]', $htKira)->length : null,
    $xp->query('//section[@class="rb"]//a[contains(@href,"/oranlar/kira-artis-orani")]')->length, $xp->query('//section[@class="rb"]//a[contains(@href,"/oranlar/tufe-endeksi-tablosu")]')->length,
    str_contains($htMain($o), '{{'),
], [200, 1, 0, 0, 0, false]);
$htDb->query("UPDATE pages SET card_value = 'Kira artış oranı | %{{kira:oran}} | {{kira:veri-ay}} verisi, {{kira:uygulama-ay}} kiraları' WHERE slug = 'kira-artis-orani'");
$htDb->query("UPDATE pages SET is_featured = 1 WHERE slug = 'tufe-endeksi-tablosu'");
// Hiç öne çıkan yoksa pano bölümü basılmaz
$htDb->query("UPDATE pages SET is_featured = 0 WHERE section = 'oranlar'");
$htTemizle();
[$k, $o] = $htIstek('GET', '/oranlar');
$eq('oranlar: öne çıkan yoksa pano bölümü yok, dizin çalışır', [$k, str_contains($o, 'class="rb"'), $htXp($o)->query('//main//ul[@class="rate-list"]/li')->length], [200, false, $htAktif - 1]);
foreach (array_column($htFeat, 'slug') as $s) {
    $htDb->query('UPDATE pages SET is_featured = 1 WHERE slug = ?', [$s]);
}
$htTemizle();

// ---------- 4) /rehber okuma listesi ----------
$htRehber = $htDb->fetchAll("SELECT slug, title FROM pages WHERE section = 'rehber' AND is_active = 1 ORDER BY sort_order, title");
[$k, $o] = $htIstek('GET', '/rehber');
$xp = $htXp($o);
$htItems = iterator_to_array($xp->query('//main//ul[@class="rd-list"]/li'));
$eq('rehber: 200, tek öne çıkan (ilk yazı), diğerleri listede, sıra = sort_order', [
    $k, $htUyari($o), $xp->query('//main//article[@class="rd-hero"]')->length,
    array_map(static fn ($a) => $htPath($a->getAttribute('href')), iterator_to_array($xp->query('//main//article[@class="rd-hero"]//h2/a | //main//ul[@class="rd-list"]/li/h3/a'))),
], [200, false, 1, array_map(static fn ($r) => '/rehber/' . $r['slug'], $htRehber)]);
$eq('rehber: her yazıda konu etiketi + okuma süresi + tarih; başlık sırası', [
    count(array_filter($htItems, static fn ($li) => $xp->query('.//span[@class="rd-topic"]', $li)->length === 1
        && preg_match('/(^|\D)\d+ dk okuma/u', $li->textContent) && $xp->query('.//time[@datetime]', $li)->length === 1)),
    $htSirali($htBasliklar($xp)),
], [count($htItems), true]);
$eq('rehber: çipler Tümü + ≥2 yazılı konular, Tümü aria-current', [
    array_map(static fn ($a) => [$htPath($a->getAttribute('href')), $a->getAttribute('aria-current')], iterator_to_array($xp->query('//main//nav[@aria-label="Konular"]//a'))),
], [[['/rehber', 'page'], ['/rehber?konu=e-fatura-e-arsiv', ''], ['/rehber?konu=sirket-kurulusu', ''], ['/rehber?konu=defter-ve-muhasebe', ''],
    ['/rehber?konu=vergi-ve-mevzuat', ''], ['/rehber?konu=gelir-vergisi-beyannamesi', '']]]);
$htList = $htLd($o);
$eq('rehber: ItemList görünen yazılar; sayfa dizine açık', [$htList['numberOfItems'] ?? null, str_contains($o, 'content="index,follow"')], [count($htRehber), true]);
$eq('rehber: okuma süresi içerikten (uzun yazı > kısa yazı)', App\Controllers\PageController::readingMinutes(str_repeat('<p>kelime </p>', 2000)) > App\Controllers\PageController::readingMinutes('<p>kısa</p>'), true);
[$k, $o] = $htIstek('GET', '/rehber?konu=sirket-kurulusu');
$xp = $htXp($o);
$eq('rehber ?konu: yalnız o konunun yazıları, öne çıkan yok, çip aria-current, noindex + kendi canonical', [
    $k, $xp->query('//main//article[@class="rd-hero"]')->length,
    array_map(static fn ($a) => $htPath($a->getAttribute('href')), iterator_to_array($xp->query('//main//ul[@class="rd-list"]/li/h3/a'))),
    $xp->query('//main//nav[@aria-label="Konular"]//a[@aria-current="page"]')->item(0)?->getAttribute('href') === path('/rehber?konu=sirket-kurulusu'),
    str_contains($o, 'content="noindex,follow"'), (bool) preg_match('#<link rel="canonical" href="[^"]*/rehber\?konu=sirket-kurulusu"#', $o),
], [200, 0, ['/rehber/sahis-sirketi-nasil-kurulur', '/rehber/limited-sirket-nasil-kurulur'], true, true, true]);
$htKod = [];
foreach (['/rehber?konu=yok', '/rehber?sayfa=2', '/rehber?sayfa=0', '/rehber?sayfa=abc', '/rehber?konu[]=x'] as $u) {
    $htKod[] = $htIstek('GET', $u)[0];
}
$eq('rehber: geçersiz konu / olmayan sayfa → 404', $htKod, [404, 404, 404, 404, 404]);

// 1 yazılı konu: etiket görünür, çip yok; ek yazılarla toplam 40 yazı → iki sayfa; 3 konu → mega menü, başlık ?konu adresi
$htNow = Database::now();
$htCid = $htDb->insert('page_categories', ['section' => 'rehber', 'slug' => 'ht-tek-konu', 'name' => 'Tek konu', 'sort_order' => 90, 'created_at' => $htNow, 'updated_at' => $htNow]);
$htIds = [];
$htEk = 40 - count($htRehber);
try {
    for ($i = 1; $i <= $htEk; $i++) {
        $htIds[] = $htDb->insert('pages', ['slug' => 'ht-rehber-' . $i, 'section' => 'rehber', 'title' => 'Deneme rehberi ' . $i,
            'content' => '<p>' . str_repeat('sözcük ', 50 * $i) . '</p>', 'is_active' => 1, 'show_in_footer' => 0, 'sort_order' => 1000 + $i,
            'updated_at' => $htNow, 'published_at' => $htNow, 'category_id' => $i === 1 ? $htCid : null, 'show_in_menu' => 1]);
    }
    $htDb->query("UPDATE pages SET is_featured = 1 WHERE slug = 'ht-rehber-3'");
    $htTemizle();
    $htN = count($htRehber) + $htEk;
    [$k, $o] = $htIstek('GET', '/rehber');
    $xp = $htXp($o);
    $eq('rehber 40 yazı: öne çıkan = is_featured, sayfa başına ' . App\Controllers\PageController::REHBER_SAYFA . ', sonraki bağlantısı; 1 yazılı konuya çip yok ama etiket var', [
        $k, $htPath((string) $xp->query('//main//article[@class="rd-hero"]//h2/a')->item(0)?->getAttribute('href')),
        $xp->query('//main//ul[@class="rd-list"]/li')->length, $htPath((string) $xp->query('//nav[@class="sr-pager"]/a[@rel="next"]')->item(0)?->getAttribute('href')),
        $xp->query('//main//nav[@aria-label="Konular"]//a[contains(@href,"ht-tek-konu")]')->length,
        $xp->query('//main//li[h3/a[contains(@href,"/rehber/ht-rehber-1")]]//span[@class="rd-topic"][.="Tek konu"]')->length,
        trim((string) $xp->query('//main//nav[@aria-label="Konular"]//a[@aria-current]')->item(0)?->textContent),
    ], [200, '/rehber/ht-rehber-3', App\Controllers\PageController::REHBER_SAYFA, '/rehber?sayfa=2', 0, 1, 'Tümü (' . $htN . ')']);
    [$k, $o] = $htIstek('GET', '/rehber?sayfa=2');
    $xp = $htXp($o);
    $eq('rehber ?sayfa=2: kalan yazılar, öne çıkan yok, önceki bağlantısı, noindex', [
        $k, $xp->query('//main//ul[@class="rd-list"]/li')->length, $xp->query('//main//article[@class="rd-hero"]')->length,
        $htPath((string) $xp->query('//nav[@class="sr-pager"]/a[@rel="prev"]')->item(0)?->getAttribute('href')), str_contains($o, 'content="noindex,follow"'),
        ($htLd($o)['numberOfItems'] ?? null),
    ], [200, $htN - 1 - App\Controllers\PageController::REHBER_SAYFA, 0, '/rehber', true, $htN - 1 - App\Controllers\PageController::REHBER_SAYFA]);
    $eq('rehber ?sayfa=3 → 404; 1 yazılı konu ?konu ile açılır (menü başlığı)', [$htIstek('GET', '/rehber?sayfa=3')[0], $htIstek('GET', '/rehber?konu=ht-tek-konu')[0]], [404, 200]);
    // 3 konu: menü mega, kategori başlığı /rehber?konu=… (çapa değil)
    $htDb->query("INSERT INTO menu_items (location, label, url, item_type, parent_id, sort_order, is_active, new_tab) VALUES ('header', 'Rehber bölümü', '/rehber', 'section', 0, 99, 1, 0)");
    $htMid = (int) $htDb->value("SELECT MAX(id) FROM menu_items WHERE label = 'Rehber bölümü'");
    $htTemizle();
    [$k, $o] = $htIstek('GET', '/hakkimizda');
    $xp = $htXp($o);
    $htMega = $xp->query('//li[contains(@class,"dd-mega")][a[@aria-controls="dd-' . $htMid . '"]]//p[@class="mega-h"]/a');
    $eq('menü: 3 konulu rehber mega; başlıklar /rehber?konu= (sayfası olan konu; Diğer → /rehber)', [$k, array_map(static fn ($a) => $htPath($a->getAttribute('href')), iterator_to_array($htMega))],
        [200, ['/rehber?konu=e-fatura-e-arsiv', '/rehber?konu=sirket-kurulusu', '/rehber?konu=bordro-ve-ucret', '/rehber?konu=takvim-ve-tatiller', '/rehber?konu=defter-ve-muhasebe', '/rehber?konu=vergi-ve-mevzuat', '/rehber?konu=gelir-vergisi-beyannamesi', '/rehber?konu=vergi-ve-sgk-borclari', '/rehber?konu=ht-tek-konu', '/rehber']]);
} finally {
    $htDb->query("DELETE FROM pages WHERE slug LIKE 'ht-rehber-%'");
    $htDb->query('DELETE FROM page_categories WHERE id = ?', [$htCid]);
    $htDb->query("DELETE FROM menu_items WHERE label = 'Rehber bölümü'");
    $htTemizle();
}

// ---------- 5) Panel: kart değeri + öne çıkan kaydı, canlı önizleme ucu; site haritası ----------
$htAdmin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$htYeni = static fn (string $rol): int => $htDb->insert('admins', ['username' => 'ht_' . $rol . '_' . $htPid, 'name' => 'Hub ' . $rol,
    'email' => 'ht-' . $rol . '@example.com', 'password_hash' => password_hash('Test-Parola-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1,
    'must_change_password' => 0, 'created_at' => Database::now()]);
$htIcerik = $htYeni('icerik');
$htSeo = $htYeni('seo');
$htSayfa = $htDb->fetch("SELECT * FROM pages WHERE slug = 'kidem-tazminati-tavani'");
try {
    [$k, $o] = $htIstek('GET', $htAdmin . '/sayfalar/' . $htSayfa['id'], [], $htIcerik);
    $xp = $htXp($o);
    $eq('panel: sayfa düzenlemede kart değeri alanı (etiketli, açıklamalı), sunucu önizlemesi, öne çıkan kutusu', [
        $k, $htUyari($o), $xp->query('//label[@for="card_value"]')->length, $xp->query('//input[@id="card_value"][@aria-describedby="card_value_h card_value_p"][@data-kart-onizleme]')->length,
        trim((string) $xp->query('//output[@data-kart-cikti]/strong')->item(0)?->textContent) === CardValue::resolve($htSayfa['card_value'])['value'],
        $xp->query('//input[@type="checkbox"][@name="is_featured"]')->length,
    ], [200, false, 1, 1, true, 1]);
    $htForm = ['title' => $htSayfa['title'], 'slug' => $htSayfa['slug'], 'section' => 'oranlar', 'content' => $htSayfa['content'], 'is_active' => '1',
        'show_in_footer' => (string) $htSayfa['show_in_footer'], 'sort_order' => (string) $htSayfa['sort_order'], 'category_id' => (string) $htSayfa['category_id'],
        'show_in_menu' => '1', 'card_value' => "  Kıdem   tavanı |\n{{kidem:tavan}} TL | not  ", 'is_featured' => '1'];
    [$k, $o] = $htIstek('POST', $htAdmin . '/sayfalar/' . $htSayfa['id'], $htForm, $htIcerik);
    $r = $htDb->fetch('SELECT card_value, is_featured FROM pages WHERE id = ?', [$htSayfa['id']]);
    $eq('panel: kart değeri (boşluk sadeleşir) + öne çıkan kaydedilir', [$k, $r['card_value'], (int) $r['is_featured']], [302, 'Kıdem tavanı | {{kidem:tavan}} TL | not', 1]);
    $htTemizle();
    [$k, $o] = $htIstek('GET', '/oranlar');
    $eq('panel → dizin: yeni öne çıkan kart etiketiyle görünür', $htXp($o)->query('//section[@class="rb"]//a[contains(@href,"/oranlar/kidem-tazminati-tavani")]/span[@class="rb-label"][.="Kıdem tavanı"]')->length, 1);
    [$k] = $htIstek('POST', $htAdmin . '/sayfalar/' . $htSayfa['id'], ['card_value' => '', 'is_featured' => ''] + $htForm, $htIcerik);
    $r = $htDb->fetch('SELECT card_value, is_featured FROM pages WHERE id = ?', [$htSayfa['id']]);
    $eq('panel: boş kart değeri NULL, öne çıkan kapanır', [$k, $r['card_value'], (int) $r['is_featured']], [302, null, 0]);
    $htDb->query('UPDATE pages SET card_value = ?, is_featured = ? WHERE id = ?', [$htSayfa['card_value'], $htSayfa['is_featured'], $htSayfa['id']]);
    // Canlı önizleme ucu (JSON, yan etkisiz); seo rolü (sayfalar yetkisi yok) erişemez
    [$k, $o] = $htIstek('GET', $htAdmin . '/sayfalar/kart-onizleme?v=' . rawurlencode('Etiket | %{{kira:oran}} | not'), [], $htIcerik);
    $j = json_decode(trim((string) preg_replace('/@@KOD:\d+\s*$/', '', $o)), true);
    [$k2, $o2] = $htIstek('GET', $htAdmin . '/sayfalar/kart-onizleme?v=' . rawurlencode('{{yok:x}}'), [], $htIcerik);
    $j2 = json_decode(trim((string) preg_replace('/@@KOD:\d+\s*$/', '', $o2)), true);
    $eq('panel: önizleme ucu çözer / çözülemeyeni bildirir; yetkisiz rol yönlenir', [$k, $j['ok'] ?? null, $j['value'] ?? null, $j['label'] ?? null, $k2, $j2,
        $htIstek('GET', $htAdmin . '/sayfalar/kart-onizleme?v=x', [], $htSeo)[0]],
        [200, true, '%' . App\Core\RateWidgets::metin('kira', 'oran'), 'Etiket', 200, ['ok' => false, 'empty' => false], 302]);
} finally {
    $htDb->query('DELETE FROM admins WHERE username LIKE ?', ['ht\_%\_' . $htPid]);
    foreach (glob($htDir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($htDir);
    $htTemizle();
}
$htSm = App\Controllers\SeoController::sitemapXml();
$eq('site haritası: /oranlar ve /rehber var, süzgeç/sayfa adresi yok', [str_contains($htSm, url('/oranlar') . '<'), str_contains($htSm, url('/rehber') . '<'), str_contains($htSm, '?konu='), str_contains($htSm, '?sayfa=')],
    [true, true, false, false]);
