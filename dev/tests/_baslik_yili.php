<?php
declare(strict_types=1);

/**
 * Başlıktaki yılın yeni yıl geçişi (App\Core\BaslikYili, Seo::fill, oran kartı başlığı) — dev/test-araclar.php tarafından yüklenir.
 *  - Gün BaslikYili::$bugun ile verilir; sistem saati değiştirilmez.
 *  - 31.12.2026 ve 01.01.2027 değer yokken başlıklar 2026; yalnız asgari ücret girilince yalnız yalnızca asgari ücrete dayanan araçlar
 *    2027; hepsi girilince eşlemeli tüm sayfalar 2027. Eşlemesiz araç önceki davranışı (varsayılan dönem) korur.
 *  - Kısmen açıklanmış araç önceki yılda kalır; temel yıl değer girilmeden çevrilirse yalnız kendi anahtarı yıl devri kopyası olan
 *    kalem yeni yılı göstermez.
 *  - Temel yılın 1 Ocak'ında başka anahtarların (parametre_yili dahil) yayındaki kaydı başlığı temel yılın gerisine düşürmez.
 *  - Başlık yılı sitemap lastmod'unu ve JSON-LD dateModified'ı değiştirmez; H1 (araç adı) değişmez.
 */

use App\Controllers\PageController;
use App\Controllers\SeoController;
use App\Controllers\ToolController;
use App\Core\BaslikYili;
use App\Core\Cache;
use App\Core\CardValue;
use App\Core\Database;
use App\Core\Request;
use App\Core\Seo;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\Tools;
use App\Core\YeniYil;

$byDb = Database::instance();
$byGun = static fn (string $s): DateTimeImmutable => new DateTimeImmutable($s);
$byYenile = static function (): void {
    Settings::flush();
    Tax::flush();
    Cache::clear();
    Tax::setDate(null);
};
// Yalnız değer sütunu yazılır: satırın updated_at'i (sayfa veri tarihi) değişmesin, sonunda aynen geri yüklensin
$byAyar = static function (string $k, string $v) use ($byDb, $byYenile): void {
    $byDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$v, $k]);
    $byYenile();
};
$bySakla = [];
foreach (['parametre_yili', 'memur_katsayi_tarihcesi', 'binekoto_sinirlar', 'defterusulu_hadleri'] as $k) {
    $bySakla[$k] = (string) $byDb->value('SELECT svalue FROM settings WHERE skey = ?', [$k]);
}
// Testin 2026 tarihli kayıtları bu notla yazılır; temizlik yalnız onları siler (kurulumdaki 2026 kayıtlarına dokunulmaz)
$byNot = 'başlık yılı testi kaydı';
$byTemizle = static function () use ($byDb, $byAyar, $bySakla, $byNot): void {
    $byDb->delete('param_values', "valid_from = '2027-01-01'");
    $byDb->query('DELETE FROM param_values WHERE note = ?', [$byNot]);
    foreach ($bySakla as $k => $v) {
        $byAyar($k, $v);
    }
};
$byTemizle();
$eq('başlık yılı: test temel yılı 2026, 2027 dönemi yok', [Tax::baseYear(), Tax::periods()], [2026, [2026]]);

// Yeni değer: sayıların %30 fazlası (JSON içindeki sayılar dahil); önceki yılın değerinden farklı olduğu için "açıklandı" sayılır
$byArtir = static function (mixed $v) use (&$byArtir): mixed {
    if (is_array($v)) {
        return array_map($byArtir, $v);
    }
    return is_int($v) || is_float($v) ? round($v * 1.3, 2) : $v;
};
$byYeniDeger = static function (string $k) use ($byArtir): string {
    $v = Tax::getAt($k, new DateTimeImmutable('2026-12-31'));
    $j = json_decode($v, true);
    return is_array($j) ? (string) json_encode($byArtir($j)) : (string) round((float) $v * 1.3, 2);
};
$byYayinla = static function (array $anahtarlar) use ($byDb, $byYeniDeger, $byYenile): void {
    if (!$byDb->value("SELECT 1 FROM param_values WHERE skey = 'parametre_yili' AND valid_from = '2027-01-01'")) {
        $byDb->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => '2027-01-01', 'svalue' => '2027', 'status' => 'yayinda', 'note' => '', 'updated_at' => Database::now()]);
    }
    foreach ($anahtarlar as $k) {
        $byDb->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $byYeniDeger($k), 'status' => 'yayinda', 'note' => '', 'updated_at' => Database::now()]);
    }
    $byYenile();
};
// Gerekliliği karşılar: kalem → anahtarları; memur → katsayı genelgesi satırı; yil:x → yılın anahtarı; diğerleri → dönemli değer
$byGir = static function (array $gereklilikler) use ($byYayinla, $byAyar): void {
    $anahtar = [];
    foreach (array_unique($gereklilikler) as $g) {
        if ($g === 'memur') {
            $t = json_decode(Tax::get('memur_katsayi_tarihcesi'), true);
            $son = end($t);
            $t[] = ['2027-01-01', round($son[1] * 1.2, 6), round($son[2] * 1.2, 6), round($son[3] * 1.2, 6), '05.01.2027 tarihli genelge'];
            $byAyar('memur_katsayi_tarihcesi', (string) json_encode($t));
        } elseif (str_starts_with($g, 'yil:')) {
            $j = json_decode(Tax::get(substr($g, 4)), true);
            $j['2027'] = end($j);
            $byAyar(substr($g, 4), (string) json_encode($j));
        } elseif (in_array($g, YeniYil::KALEMLER, true)) {
            array_push($anahtar, ...YeniYil::anahtarlar($g));
        } else {
            $anahtar[] = $g;
        }
    }
    $byYayinla(array_values(array_unique($anahtar)));
};

// {Yıl} geçen tüm rotalar (seo_meta başlık ya da açıklama) ve yılları
$byRotalar = array_column($byDb->fetchAll("SELECT route_key FROM seo_meta WHERE title LIKE '%{Yıl}%' OR description LIKE '%{Yıl}%' ORDER BY route_key"), 'route_key');
$byYillar = static function (string $gun) use ($byRotalar): array {
    BaslikYili::$bugun = new DateTimeImmutable($gun);
    $out = [];
    foreach ($byRotalar as $r) {
        $out[$r] = BaslikYili::yil($r);
    }
    BaslikYili::$bugun = null;
    return $out;
};
$byOzet = static fn (array $yillar): array => array_count_values(array_map('strval', $yillar));
$byEsleme = static fn (array $yillar, bool $eslemeli): array => array_filter($yillar, static fn ($r) => BaslikYili::eslemeli($r) === $eslemeli, ARRAY_FILTER_USE_KEY);
$eq('başlık yılı: {Yıl} geçen rota sayısı makul ve eşlemelilerin hepsi listede', [count($byRotalar) > 90,
    array_values(array_diff(array_filter(array_keys(BaslikYili::ESLEME), static fn ($r) => str_starts_with($r, 'tool:')), $byRotalar))], [true, []]);

// Tam sayfa: <title>, açıklama, H1, JSON-LD dateModified ve sitemap lastmod
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$byGetSakla = $_GET;
$_GET = [];
$bySayfa = static function (string $slug, string $gun): array {
    $_SERVER['REQUEST_URI'] = '/araclar/' . $slug;
    BaslikYili::$bugun = new DateTimeImmutable($gun);
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new ToolController())->show(new Request(), Tools::bySlug($slug));
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        BaslikYili::$bugun = null;
        Tax::setDate(null);
    }
    preg_match('#<title>(.*?)</title>#s', $html, $t);
    preg_match('#<meta name="description" content="([^"]*)"#', $html, $d);
    preg_match('#<h1[^>]*>(.*?)</h1>#s', $html, $h);
    preg_match_all('#"dateModified":"([^"]+)"#', $html, $m);
    return ['title' => html_entity_decode($t[1] ?? ''), 'desc' => html_entity_decode($d[1] ?? ''), 'h1' => html_entity_decode($h[1] ?? ''),
        'mod' => array_values(array_unique($m[1]))];
};
$byLastmod = static function (): array {
    Cache::clear();
    preg_match_all('#<loc>([^<]+)</loc>\s*<lastmod>([^<]+)</lastmod>#', SeoController::sitemapXml(), $m);
    return array_combine($m[1], $m[2]);
};
$byKart = static function (string $gun): string {
    $_SERVER['REQUEST_URI'] = '/oranlar';
    BaslikYili::$bugun = new DateTimeImmutable($gun);
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new PageController())->hub(new Request());
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        BaslikYili::$bugun = null;
    }
    // Yalnız kart başlıkları (sayfanın kendi başlığı JSON-LD listesinde literal yılıyla ayrıca geçer)
    preg_match_all('#class="rcard-h"><a href="[^"]*">([^<]*)</a>#', $html, $m);
    return implode("\n", array_map('html_entity_decode', $m[1]));
};

try {
    // 1) 31.12.2026: 2027 değeri yok → her başlık 2026
    $by1 = $byYillar('2026-12-31');
    $eq('başlık yılı 31.12.2026: tüm {Yıl} başlıkları 2026', $byOzet($by1), ['2026' => count($byRotalar)]);
    $byMaas1 = $bySayfa('maas-hesaplama', '2026-12-31');
    $byKdv1 = $bySayfa('kdv-hesaplama', '2026-12-31');
    $byLm1 = $byLastmod();
    $eq('başlık yılı 31.12.2026: maaş ve KDV sayfa başlığı/açıklaması 2026', [str_contains($byMaas1['title'], 'Hesaplama 2026'),
        str_contains($byKdv1['title'], 'KDV Hesaplama 2026'), str_contains($byMaas1['desc'], '2027')], [true, true, false]);

    // 2) 01.01.2027, değer yok: başlıklar 2026 kalır (eşlemeli ve eşlemesiz); kart başlığı da değerin yılı (2026)
    $by2 = $byYillar('2027-01-01');
    $eq('başlık yılı 01.01.2027 değer yok: tüm {Yıl} başlıkları 2026', $byOzet($by2), ['2026' => count($byRotalar)]);
    $byMaas2 = $bySayfa('maas-hesaplama', '2027-01-01');
    $eq('başlık yılı 01.01.2027 değer yok: sayfa başlığı, H1 ve dateModified 31.12 ile aynı', [$byMaas2['title'], $byMaas2['h1'], $byMaas2['mod']],
        [$byMaas1['title'], $byMaas1['h1'], $byMaas1['mod']]);
    $eq('başlık yılı 01.01.2027 değer yok: sitemap lastmod değişmez', $byLastmod(), $byLm1);
    $byHub = $byKart('2027-01-01');
    $eq('başlık yılı 01.01.2027 değer yok: /oranlar kartı "2026 Asgari Ücret" (değer 2026), eski kural "2027" derdi', [
        str_contains($byHub, '2026 Asgari Ücret'), str_contains($byHub, '2027 Asgari Ücret'), str_contains($byHub, '2026 Gelir Vergisi Dilimleri'),
        str_contains($byHub, '2026 Kıdem Tazminatı Tavanı'),
        CardValue::donemBasligi('2027 Asgari Ücret', $byGun('2027-01-01'))], [true, false, true, true, '2027 Asgari Ücret']);

    // 2b) Boş 2027 dönemi yayında (yalnız dönem satırı): eşlemesizler eski davranışla 2027, eşlemeliler 2026
    $byYayinla([]);
    $by2b = $byYillar('2027-01-01');
    $eq('başlık yılı boş 2027 dönemi: eşlemesizler 2027 (önceki davranış), eşlemeliler 2026', [
        array_unique(array_values($byEsleme($by2b, false))), array_unique(array_values($byEsleme($by2b, true))), Tax::defaultPeriod(2027)], [[2027], [2026], 2027]);
    $byTemizle();

    // 3) Yalnız asgari ücret girildi: yalnız asgari ücrete dayananlar 2027; tarife, tavan, MTV, harç bekleyenler 2026
    $byGir(['asgari-ucret']);
    BaslikYili::$bugun = $byGun('2027-01-01');
    $eq('başlık yılı yalnız asgari ücret: araç bazında yıl', [
        BaslikYili::yil('tool:sgk-primi-hesaplama'), BaslikYili::yil('tool:issizlik-maasi-hesaplama'), BaslikYili::yil('page:asgari-ucret'),
        BaslikYili::yil('tool:maas-hesaplama'), BaslikYili::yil('tool:kidem-tazminati-hesaplama'), BaslikYili::yil('tool:mtv-hesaplama'),
        BaslikYili::yil('tool:harc-hesaplama'), BaslikYili::yil('tool:gelir-vergisi-hesaplama'), BaslikYili::yil('tool:kdv-hesaplama'),
        BaslikYili::eksikler('tool:maas-hesaplama', 2027), BaslikYili::eksikler('tool:kidem-tazminati-hesaplama', 2027)],
        [2027, 2027, 2027, 2026, 2026, 2026, 2026, 2026, 2027, ['gelir-vergisi'], ['gelir-vergisi', 'kidem']]);
    BaslikYili::$bugun = null;
    $byMaas3 = $bySayfa('maas-hesaplama', '2027-01-01');
    $bySgk3 = $bySayfa('sgk-primi-hesaplama', '2027-01-01');
    $eq('başlık yılı yalnız asgari ücret: maaş sayfası 2026 (tarife bekleniyor), SGK primi 2027; H1 ve dateModified değişmez', [
        str_contains($byMaas3['title'], '2026'), str_contains($byMaas3['title'], '2027'), str_contains($bySgk3['title'], '2027'),
        $byMaas3['h1'], $byMaas3['mod']], [true, false, true, $byMaas1['h1'], $byMaas1['mod']]);
    $byHub3 = $byKart('2027-01-01');
    $eq('başlık yılı yalnız asgari ücret: kartlar "2027 Asgari Ücret" ve "2026 Gelir Vergisi Dilimleri"', [
        str_contains($byHub3, '2027 Asgari Ücret'), str_contains($byHub3, '2026 Gelir Vergisi Dilimleri')], [true, true]);
    $byLm3 = $byLastmod();
    $byAracLm = static fn (array $lm): array => array_filter($lm, static fn ($u) => str_contains($u, '/araclar/'), ARRAY_FILTER_USE_KEY);
    $eq('başlık yılı yalnız asgari ücret: araç sayfalarının lastmod\'u değişmez', $byAracLm($byLm3), $byAracLm($byLm1));
    $byTemizle();

    // 3b) Meslek ücret tarifeleri: asgari ücret girilip 2027 dönemi açılsa da tarife girilmeden başlık 2026; yalnız SMMM tarifesi
    //     girilince SMMM aracı 2027, YMM tarifesi bekleyen araç 2026 kalır
    $byGir(['asgari-ucret']);
    BaslikYili::$bugun = $byGun('2027-01-01');
    $eq('başlık yılı tarifeler: 2027 dönemi açık, tarife yok → SMMM, YMM ve damga başlığı 2026', [
        BaslikYili::yil('tool:smmm-ucret-tarifesi-hesaplama'), BaslikYili::yil('tool:ymm-tasdik-ucreti-hesaplama'),
        BaslikYili::yil('tool:damga-vergisi-hesaplama'), Tax::defaultPeriod(2027)], [2026, 2026, 2026, 2027]);
    BaslikYili::$bugun = null;
    $byTemizle();
    $byGir(['smmmucret_tarife']);
    BaslikYili::$bugun = $byGun('2027-01-01');
    $eq('başlık yılı tarifeler: yalnız SMMM tarifesi girildi → SMMM 2027, YMM 2026', [
        BaslikYili::yil('tool:smmm-ucret-tarifesi-hesaplama'), BaslikYili::yil('tool:ymm-tasdik-ucreti-hesaplama'),
        Seo::fill('SMMM Ücret Tarifesi {Yıl}', 'tool:smmm-ucret-tarifesi-hesaplama')], [2027, 2026, 'SMMM Ücret Tarifesi 2027']);
    BaslikYili::$bugun = null;
    $byTemizle();

    // 4) Hepsi girildi: eşlemeli tüm rotalar 2027; ?donem=2026 seçimi başlığı 2026 yapar
    $byTum = [];
    foreach (BaslikYili::ESLEME as $g) {
        array_push($byTum, ...$g);
    }
    $byGir($byTum);
    $by4 = $byYillar('2027-01-01');
    $eq('başlık yılı hepsi girildi: eşlemeli rotalarda eksik yok, hepsi 2027', [
        array_filter(array_map(static fn ($r) => BaslikYili::eksikler($r, 2027), array_keys(BaslikYili::ESLEME))),
        array_unique(array_values($byEsleme($by4, true)))], [[], [2027]]);
    $byMaas4 = $bySayfa('maas-hesaplama', '2027-01-01');
    $eq('başlık yılı hepsi girildi: maaş sayfası 2027, H1 ve dateModified 31.12 ile aynı', [str_contains($byMaas4['title'], 'Hesaplama 2027'),
        $byMaas4['h1'], $byMaas4['mod']], [true, $byMaas1['h1'], $byMaas1['mod']]);
    $eq('başlık yılı hepsi girildi: araç lastmod\'u değişmez', $byAracLm($byLastmod()), $byAracLm($byLm1));
    Tax::setPeriod('2026');
    $eq('başlık yılı: açıkça seçilen dönem (?donem=2026) başlıkta o yıl', Seo::fill('Maaş {Yıl}', 'tool:maas-hesaplama'), 'Maaş 2026');
    Tax::setPeriod(null);
    BaslikYili::$bugun = $byGun('2026-12-31');
    $eq('başlık yılı: 2027 değerleri Aralık\'ta yayında olsa da 31.12.2026 başlığı 2026', BaslikYili::yil('tool:maas-hesaplama'), 2026);
    BaslikYili::$bugun = null;
    $byTemizle();

    // 5) Temel yıl değer girilmeden 2027'ye çevrildi; yıl ortasında değişen asgari ücret yıl devriyle 1 Ocak 2027'ye kopyalandı.
    //    Kendi anahtarı kopya olan kalem 2026'da kalır; kopyası olmayan kalemin değeri Site Ayarları'nda sayılır (temel yıl).
    $byDb->insert('param_values', ['skey' => 'asgari_ucret_brut', 'valid_from' => '2026-07-01', 'svalue' => $byYeniDeger('asgari_ucret_brut'),
        'status' => 'yayinda', 'note' => $byNot, 'updated_at' => Database::now()]);
    $byYenile();
    $byDevir = App\Core\YilDevri::tasi(2026, 2027);
    $byAyar('parametre_yili', '2027');
    BaslikYili::$bugun = $byGun('2027-01-02');
    $eq('başlık yılı: temel yıl erken çevrilince kopyası olan kalem 2026, kopyası olmayan ve eşlemesiz 2027', [
        in_array('asgari_ucret_brut', array_column($byDevir, 'skey'), true), BaslikYili::yil('tool:sgk-primi-hesaplama'),
        BaslikYili::yil('page:asgari-ucret'), BaslikYili::yil('tool:mtv-hesaplama'), BaslikYili::yil('tool:kdv-hesaplama')], [true, 2026, 2026, 2027, 2027]);
    // Yönetici kopyanın değerini düzeltti (not aynı kaldı): artık yeni yılın değeri
    $byDb->query("UPDATE param_values SET svalue = ? WHERE skey = 'asgari_ucret_brut' AND valid_from = '2027-01-01'",
        [(string) round((float) Tax::getAt('asgari_ucret_brut', $byGun('2026-12-31')) * 1.2, 2)]);
    $byYenile();
    $eq('başlık yılı: düzeltilen yıl devri kopyası kopya sayılmaz', BaslikYili::yil('tool:sgk-primi-hesaplama'), 2027);
    BaslikYili::$bugun = null;
    $byTemizle();

    // 5b) 2027 değerleri yalnız taslakta: başlık ve dönem listesi etkilenmez
    foreach (['parametre_yili', 'asgari_ucret_brut', 'gv_tarife_ucret', 'gv_tarife_diger'] as $k) {
        $byDb->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $k === 'parametre_yili' ? '2027' : $byYeniDeger($k),
            'status' => 'taslak', 'note' => '', 'updated_at' => Database::now()]);
    }
    $byYenile();
    BaslikYili::$bugun = $byGun('2027-01-02');
    $eq('başlık yılı: taslaktaki 2027 değerleri başlığı ve dönemleri değiştirmez', [BaslikYili::yil('tool:maas-hesaplama'),
        BaslikYili::yil('tool:sgk-primi-hesaplama'), Tax::periods()], [2026, 2026, [2026]]);
    BaslikYili::$bugun = null;
    $byTemizle();

    // 6) Temel yıl 2026 ve 1 Ocak 2026'da başka anahtarların yayındaki kaydı var (boş parametre_yili dönem satırı, eşlenmemiş bir
    //    oran, eşlenmiş anahtarın Site Ayarları ile aynı değerdeki kaydı): Aralık'ta eşlemeli başlıklar 2025'e düşmez
    $byOcak = static function (string $k, string $v) use ($byDb, $byNot, $byYenile): void {
        $byDb->insert('param_values', ['skey' => $k, 'valid_from' => '2026-01-01', 'svalue' => $v, 'status' => 'yayinda', 'note' => $byNot,
            'updated_at' => Database::now()]);
        $byYenile();
    };
    $byOcak('parametre_yili', '2026');
    $byE1 = $byYillar('2026-12-09');
    BaslikYili::$bugun = $byGun('2026-12-09');
    $eq('başlık yılı: 1 Ocak 2026 tarihli parametre_yili satırı varken 09.12.2026 başlıkları 2026', [$byOzet($byE1),
        $byE1['tool:maas-hesaplama'], $byE1['tool:sgk-primi-hesaplama'], $byE1['tool:kidem-tazminati-hesaplama'], BaslikYili::yil('page:asgari-ucret'),
        BaslikYili::yil('section:oranlar')], [['2026' => count($byRotalar)], 2026, 2026, 2026, 2026, 2026]);
    BaslikYili::$bugun = null;
    $byOcak('gecikme_zammi_aylik', (string) Tax::getAt('gecikme_zammi_aylik', $byGun('2026-01-01')));
    $byOcak('asgari_ucret_brut', (string) Settings::get('asgari_ucret_brut'));
    $eq('başlık yılı: 1 Ocak 2026 tarihli başka ve aynı değerli kayıtlarla da başlıklar 2026', $byOzet($byYillar('2026-12-09')),
        ['2026' => count($byRotalar)]);
    $byTemizle();
    // Temel yıl 2026 ve 1 Ocak 2026 dönemi yok: temel yılın değerleri Site Ayarları'nda, eşlemeli başlık 2026
    BaslikYili::$bugun = $byGun('2026-06-15');
    $eq('başlık yılı: temel yıl içinde eşlemeli başlık temel yıl', BaslikYili::yil('tool:kidem-tazminati-hesaplama'), 2026);
    BaslikYili::$bugun = null;
} finally {
    BaslikYili::$bugun = null;
    $_GET = $byGetSakla;
    $byTemizle();
}

// Eşlemenin kendisi: her gereklilik bilinen bir kalem, yıla göre anahtarlanmış JSON ya da tanımlı parametre; her rota sitede var
$byBilinmeyen = [];
foreach (BaslikYili::ESLEME as $rota => $gerek) {
    foreach ($gerek as $g) {
        $k = str_starts_with($g, 'yil:') ? substr($g, 4) : $g;
        $tanimli = in_array($g, YeniYil::KALEMLER, true) || Settings::get($k) !== '' || isset(Tax::DEFAULTS[$k]) || Tax::metaDefault($k) !== null;
        if (!$tanimli || (str_starts_with($g, 'yil:') && !is_array(json_decode(Tax::get($k), true)))) {
            $byBilinmeyen[] = $rota . ' → ' . $g;
        }
    }
    [$tur, $slug] = explode(':', $rota, 2) + [1 => ''];
    $var = match ($tur) {
        'tool' => Tools::bySlug($slug) !== null,
        'page' => (bool) $byDb->value("SELECT 1 FROM pages WHERE slug = ? AND is_active = 1", [$slug]),
        'category' => (bool) $byDb->value('SELECT 1 FROM tool_categories WHERE slug = ?', [$slug]),
        'section' => isset(PageController::SECTIONS[$slug]),
        default => false,
    };
    if (!$var) {
        $byBilinmeyen[] = $rota . ' (rota yok)';
    }
}
$eq('başlık yılı: eşlemedeki gereklilik ve rotalar tanımlı', $byBilinmeyen, []);

// Kapsam: başlığında {Yıl} olan ve yeni yıl kalemlerinin anahtarını okuyan her araç eşlemede (yeni araç eklenince unutulmasın)
$byKalemAnahtari = ['memur_katsayi_tarihcesi', 'emekliikramiye_katsayilar'];
foreach (YeniYil::KALEMLER as $k) {
    array_push($byKalemAnahtari, ...YeniYil::anahtarlar($k));
}
$byEksikEsleme = [];
foreach (Tools::active() as $t) {
    $rota = 'tool:' . $t['slug'];
    $m = Tools::manifest((string) $t['module']);
    if (!in_array($rota, $byRotalar, true) || BaslikYili::eslemeli($rota) || !$m || !isset($m['render']) || $t['module'] === 'earsiv') {
        continue;
    }
    $_SERVER['REQUEST_URI'] = '/araclar/' . $t['slug'];
    $byOkunan = [];
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        Tax::izle(static function () use ($t): void {
            (new ToolController())->show(new Request(), Tools::bySlug((string) $t['slug']) ?? $t);
        }, $byOkunan);
    } catch (Throwable) {
    } finally {
        ob_end_clean();
        restore_error_handler();
        Tax::setDate(null);
    }
    if ($h = array_intersect($byOkunan, $byKalemAnahtari)) {
        $byEksikEsleme[] = $t['slug'] . ': ' . implode(', ', $h);
    }
}
$eq('başlık yılı: yeni yıl kalemi okuyan {Yıl} başlıklı her araç eşlemede', $byEksikEsleme, []);
