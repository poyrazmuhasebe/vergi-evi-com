<?php
declare(strict_types=1);

/**
 * Dış denetim D4 (C1, C1-ek, C2, C3, C4): kamuya açık araç metinlerinin dili.
 *  - C1: araç sayfalarında iç sistem jargonu yok ("yönetim paneli", "panelden", "Yıllık Parametreler", "Parametre dönemleri" …).
 *    Hem kaynak (meta.php intro/content/faq → DB'ye "Kod ile eşitle" ile gider) hem işlenmiş sayfa (views + DB içeriği) denetlenir.
 *    Yönetim görünümleri (app/views/admin), JS'teki yapılandırma hata metinleri ve oran sayfaları (C1-B, onay bekliyor) kapsam dışı.
 *  - C2: tarih (gg.aa.yyyy) ve yüzde (%N) sonrasındaki elle yazılmış eklerin okunuşa uyumu (yalnız bu iki kalıp; yanlış pozitif
 *    vermemesi için ek, sayının okunuşundaki son sözcükten hesaplanır) + düzeltilen dört yer.
 *  - C3: {{earsiv_dakika}} / {{oturum_dakika}} gerçek süreleri söyler (alt sınır 30 yok).
 *  - C1-ek: iş günü içeriğindeki tanımlı bayram yılları Takvim::bayramlar()'dan gelir.
 *  - C4: /kurum-numaralari alt başlığı kapsamı (İstanbul + Ankara + ülke geneli) söyler.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\LegalText;
use App\Core\Request;
use App\Core\Takvim;
use App\Core\Tools;

// Kullanıcıya görünen metinde yasak iç sistem ifadeleri (büyük/küçük harf duyarsız).
$idYasak = '/yönetim panel|panelden|panelindeki|yönetimden|yıllık parametreler|parametre dönemler|stopaj_smm|stopaj_kira|stopaj_oranlar/iu';
$idBul = static function (string $metin) use ($idYasak): array {
    preg_match_all('/.{0,40}(?:' . substr($idYasak, 1, -3) . ').{0,20}/iu', $metin, $m);
    return $m[0];
};
// HTML → görünür düz metin (script/style hariç; gizli öğeler dahil, çünkü koşula göre görünürler).
$idDuz = static function (string $html): string {
    $s = (string) preg_replace('/<(script|style)\b.*?<\/\1>/is', ' ', $html);
    $s = html_entity_decode(strip_tags(str_replace('<', ' <', $s)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string) preg_replace('/\s+/u', ' ', $s));
};

// ---------------------------------------------------------------- C1: kaynak (meta.php)
$idKaynak = [];
foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
    $m = require $f;
    $metin = (string) ($m['intro'] ?? '') . ' ' . (string) ($m['content'] ?? '') . ' ' . json_encode($m['faq'] ?? [], JSON_UNESCAPED_UNICODE);
    foreach ($idBul($metin) as $parca) {
        $idKaynak[] = basename(dirname($f)) . ': ' . $parca;
    }
}
$eq('C1 jargon: meta.php intro/içerik/SSS', $idKaynak, []);

// ---------------------------------------------------------------- C2 yardımcıları: sayının okunuşundaki son sözcük ve ek
$idSonSozcuk = static function (int $n): string {
    $birler = ['', 'bir', 'iki', 'üç', 'dört', 'beş', 'altı', 'yedi', 'sekiz', 'dokuz'];
    $onlar = ['', 'on', 'yirmi', 'otuz', 'kırk', 'elli', 'altmış', 'yetmiş', 'seksen', 'doksan'];
    if ($n === 0) {
        return 'sıfır';
    }
    if ($n % 10) {
        return $birler[$n % 10];
    }
    if (intdiv($n, 10) % 10) {
        return $onlar[intdiv($n, 10) % 10];
    }
    if (intdiv($n, 100) % 10) {
        return 'yüz';
    }
    if (intdiv($n, 1000) % 1000) {
        return 'bin';
    }
    return 'milyon';
};
$idSonUnlu = static function (string $s): string {
    preg_match_all('/[aeıioöuü]/u', $s, $m);
    return (string) end($m[0]);
};
// Bulunma/ayrılma: 'de/'da/'te/'ta, 'den/'dan/'ten/'tan
$idBulunma = static function (string $sozcuk, bool $ayrilma) use ($idSonUnlu): string {
    $u = in_array($idSonUnlu($sozcuk), ['a', 'ı', 'o', 'u'], true) ? 'a' : 'e';
    $c = preg_match('/[fstkçşhp]$/u', $sozcuk) ? 't' : 'd';
    return $c . $u . ($ayrilma ? 'n' : '');
};
// İyelik (3. tekil) ya da belirtme: ünlüyle bitende 'si / 'yi, ünsüzle bitende 'i (dört yönlü uyum)
$idIyelik = static function (string $sozcuk) use ($idSonUnlu): array {
    $u = ['a' => 'ı', 'ı' => 'ı', 'e' => 'i', 'i' => 'i', 'o' => 'u', 'u' => 'u', 'ö' => 'ü', 'ü' => 'ü'][$idSonUnlu($sozcuk)];
    return preg_match('/[aeıioöuü]$/u', $sozcuk) ? ['s' . $u, 'y' . $u] : [$u];
};
$idEkDenetle = static function (string $metin) use ($idSonSozcuk, $idBulunma, $idIyelik): array {
    $hata = [];
    preg_match_all("/\\b\\d{1,2}\\.\\d{1,2}\\.(\\d{4})'(de|da|te|ta|den|dan|ten|tan)\\b/u", $metin, $m, PREG_SET_ORDER);
    foreach ($m as $x) {
        $bek = $idBulunma($idSonSozcuk((int) $x[1]), strlen($x[2]) === 3);
        if ($x[2] !== $bek) {
            $hata[] = $x[0] . ' → ' . $bek;
        }
    }
    // %N'i, %N'si, %N,M'ü … (yalnız tek ünlülü iyelik/belirtme ekleri; 'in/'ine gibi uzun ekler kapsam dışı)
    preg_match_all("/%(\\d+)(?:,(\\d+))?'(s?[ıiuü]|y[ıiuü])(?![\\p{L}])/u", $metin, $m, PREG_SET_ORDER);
    foreach ($m as $x) {
        $okunan = isset($x[2]) && $x[2] !== '' ? (int) $x[2] : (int) $x[1];
        $izinli = $idIyelik($idSonSozcuk($okunan));
        if (!in_array($x[3], $izinli, true)) {
            $hata[] = $x[0] . ' → ' . implode(' / ', $izinli);
        }
    }
    return $hata;
};
$eq('C2 yardımcı: okunuş ve ek', [
    $idBulunma($idSonSozcuk(2026), false), $idBulunma($idSonSozcuk(2023), true), $idBulunma($idSonSozcuk(2030), false),
    $idBulunma($idSonSozcuk(2040), true), $idBulunma($idSonSozcuk(2000), false), $idIyelik($idSonSozcuk(150)), $idIyelik($idSonSozcuk(50)),
    $idIyelik($idSonSozcuk(25)), $idIyelik($idSonSozcuk(80)), $idIyelik($idSonSozcuk(3)), $idIyelik($idSonSozcuk(4)), $idIyelik($idSonSozcuk(100)),
], ['da', 'ten', 'da', 'tan', 'de', ['si', 'yi'], ['si', 'yi'], ['i'], ['i'], ['ü'], ['ü'], ['ü']]);
$eq('C2 denetim: bilinen hatalı kalıpları yakalar, doğruları geçirir', $idEkDenetle(
    "31.12.2026'de sona erdi; 01.01.2026'ten aylık; %150'i; %50'i kadar. 31.12.2026'da; 15.01.2023'ten; %150'si; %80'i; %3'ü; %4,5'i; 02.12.2026'da"
), ["31.12.2026'de → da", "01.01.2026'ten → dan", "%150'i → si / yi", "%50'i → si / yi"]);

$idKaynakEk = [];
foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
    $m = require $f;
    foreach ($idEkDenetle((string) ($m['content'] ?? '') . ' ' . json_encode($m['faq'] ?? [], JSON_UNESCAPED_UNICODE)) as $h) {
        $idKaynakEk[] = basename(dirname($f)) . ': ' . $h;
    }
}
$eq('C2 ek uyumu: meta.php içerik/SSS', $idKaynakEk, []);

// ---------------------------------------------------------------- C1 + C2: işlenmiş araç sayfaları
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$idKeepGet = $_GET;
$_GET = [];
$idMetas = App\Core\CodeSync::metas();
$idSayfa = static function (string $slug) use ($idMetas): string {
    $_SERVER['REQUEST_URI'] = '/araclar/' . $slug;
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        $tool = Tools::bySlug($slug);
        // Test veritabanı database.sql'den kurulur; meta.php metni oraya "Kod ile eşitle" (canlıda yayinla.sh) ile gider.
        // Sayfa, eşitleme sonrası hâliyle işlenir: meta.php'deki intro/içerik/SSS satırın üzerine yazılır.
        $meta = $tool ? ($idMetas[$slug] ?? null) : null;
        if ($tool && $meta) {
            $tool = array_intersect_key(App\Core\CodeSync::codeValues($meta), ['intro' => 1, 'content' => 1, 'faq_json' => 1]) + $tool;
        }
        if ($tool) {
            (new App\Controllers\ToolController())->show(new Request(), $tool);
        }
    } catch (Throwable) {
        // sayfa hatası _render.php'de raporlanır
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    return $html;
};
$idJargon = [];
$idEk = [];
$idMetin = [];
foreach (Tools::active() as $tool) {
    if (($tool['module'] ?? '') === 'earsiv' || !Tools::manifest((string) $tool['module'])) {
        continue; // e-Arşiv: dev/test-earsiv.php; modülsüz araç "hazırlanıyor" sayfası
    }
    $duz = $idDuz($idSayfa((string) $tool['slug']));
    $idMetin[(string) $tool['slug']] = $duz;
    foreach ($idBul($duz) as $parca) {
        $idJargon[] = $tool['slug'] . ': ' . $parca;
    }
    foreach ($idEkDenetle($duz) as $h) {
        $idEk[] = $tool['slug'] . ': ' . $h;
    }
}
$_GET = $idKeepGet;
$eq('C1 jargon: işlenmiş araç sayfaları (görünür + gizli metin)', $idJargon, []);
$eq('C2 ek uyumu: işlenmiş araç sayfaları', $idEk, []);
$eq('C1 denetim kapsamı: 38 yerden örnek araçlar işlendi', array_values(array_filter(
    ['gecikme-zammi-hesaplama', 'stopaj-hesaplama', 'is-gunu-hesaplama', 'kidem-tazminati-hesaplama', 'sgk-tesvik-hesaplama', 'emekli-ikramiyesi-hesaplama'],
    static fn ($s) => !isset($idMetin[$s]) || strlen($idMetin[$s]) < 500
)), []);

// Düzeltilen dört C2 yeri (doğru biçim sayfada)
$idVar = static fn (string $slug, string $alt) => str_contains($idMetin[$slug] ?? '', $alt);
$eq('C2 düzeltilen yerler', [
    $idVar('sgk-tesvik-hesaplama', 'Asgari ücret desteği 31.12.2026 tarihinde sona erdi; süre uzatılırsa araç güncellenir.'),
    $idVar('emekli-ikramiyesi-hesaplama', '01.01.2026 tarihinden itibaren aylık') && $idVar('emekli-ikramiyesi-hesaplama', '01.07.2026 tarihinden itibaren aylık'),
    (bool) preg_match("/brüt asgari ücretin %150'si \\(/u", $idMetin['kisa-calisma-odenegi-hesaplama'] ?? ''),
    (bool) preg_match("/aşan kısmın %50'si kadar teminat/u", $idMetin['tecil-faizi-hesaplama'] ?? ''),
], [true, true, true, true]);

// ---------------------------------------------------------------- C1-ek: iş günü bayram yılları koddan
$idYillar = LegalText::bayramYillari();
$idTanimli = array_values(array_filter(array_keys(Takvim::bayramlar()), static fn ($y) => Takvim::bayramTanimli((int) $y)));
$eq('C1-ek: bayram yılları Takvim::bayramlar()\'dan', $idYillar, min($idTanimli) . '–' . max($idTanimli));
$eq('C1-ek: iş günü içeriği', [
    str_contains($idMetin['is-gunu-hesaplama'] ?? '', 'Araçta ' . $idYillar . ' yıllarının bayram tarihleri tanımlıdır'),
    str_contains($idMetin['is-gunu-hesaplama'] ?? '', '2028 ve sonraki yıllar henüz tanımlı değildir'),
    str_contains($idMetin['is-gunu-hesaplama'] ?? '', '{{'),
], [true, false, false]);

// ---------------------------------------------------------------- C3: oturum süreleri tek kaynaktan, gerçek değerle
$idEarsivMeta = require APP_PATH . '/tools/earsiv/meta.php';
$eq('C3: e-Arşiv içeriğinde sabit dakika yok, yer tutucu var', [
    str_contains((string) $idEarsivMeta['content'], '{{earsiv_dakika}} dakika işlem yapmadığınızda'),
    (bool) preg_match('/\b\d+ dakika işlem yapma/u', (string) $idEarsivMeta['content']),
], [true, false]);
$idConfig = new ReflectionProperty(App\Core\Config::class, 'items');
$idEskiConfig = $idConfig->getValue();
$idEskiDakika = App\Core\Settings::get('earsiv_idle_minutes', '');
$idSure = static function (int $idle, string $earsiv) use ($idConfig, $idEskiConfig): array {
    $c = $idEskiConfig;
    $c['session']['idle_timeout'] = $idle;
    $idConfig->setValue(null, $c);
    App\Core\Settings::set('earsiv_idle_minutes', $earsiv);
    return [LegalText::earsivDakika(), LegalText::oturumDakika(), LegalText::apply('{{earsiv_dakika}}/{{oturum_dakika}}')];
};
try {
    $eq('C3: süreler gerçek değeri söyler (alt sınır 30 yok)', [
        $idSure(1800, '20'), $idSure(1200, '20'), $idSure(600, '20'), $idSure(3600, '45'), $idSure(1800, '2'),
    ], [[20, 30, '20/30'], [20, 20, '20/20'], [10, 10, '10/10'], [45, 60, '45/60'], [5, 30, '5/30']]);
} finally {
    $idConfig->setValue(null, $idEskiConfig);
    App\Core\Settings::set('earsiv_idle_minutes', $idEskiDakika);
}
$eq('C3: giriş ekranı aynı kaynağı kullanır', str_contains((string) file_get_contents(APP_PATH . '/tools/earsiv/views/login.php'), 'LegalText::earsivDakika()'), true);

// ---------------------------------------------------------------- C4: kurum numaraları alt başlığı
App\Core\Cache::forget('kurum_rehberi');
$_SERVER['REQUEST_URI'] = '/kurum-numaralari';
$_SERVER['QUERY_STRING'] = '';
$idKeepGet = $_GET;
$_GET = [];
set_error_handler(static fn (): bool => true);
ob_start();
try {
    (new App\Controllers\KurumController())->index(new Request());
} catch (Throwable) {
} finally {
    $idKurum = (string) ob_get_clean();
    restore_error_handler();
    $_GET = $idKeepGet;
}
preg_match('/<p class="lead">(.*?)<\/p>/s', $idKurum, $idLead);
$idLeadMetin = $idDuz($idLead[1] ?? '');
$eq('C4: alt başlık kapsamı söyler', [
    str_starts_with($idLeadMetin, "İstanbul'daki vergi daireleri") || str_contains($idLeadMetin, ' illerindeki vergi daireleri'),
    (bool) preg_match('/\d kurum, [\d.]+ numara\./u', $idLeadMetin),
], [true, true]);

// ================================================================ Aşama 3b (D4 C1-B, C4 başlık, migration 0092)
// C1-B: hafif iç sistem dili ("sitedeki parametrelerden üretilir", "sisteme işlenene kadar", yapılandırma hata metinlerinde
// "Yıllık Parametreler ekranını kontrol edin" …). "2026 parametreleri:" gibi sonuç notu kullanımları kapsam dışı (kasıtlı).
$idYasakB = '/sisteme işlen|sitedeki[^.<]{0,40}parametre|parametre olarak girildiğinde|parametre yılından|parametrelerde tanımlı'
    . '|parametreleri tutarsız|parametreleri geçersiz|parametreleri kontrol|tarife parametresinde|yıllık parametreler'
    . '|otomatik güncelleme(?:yle)? yeni satır|parametre dönemi|parametrelerinden okunur|parametrelerden (?:okunur|üretilir|gelir)'
    . '|parametreden üretilir|parametresinden üretilir|parametre güncellenir/iu';
$idBulB = static function (string $metin) use ($idYasakB): array {
    preg_match_all('/.{0,40}(?:' . substr($idYasakB, 1, -3) . ').{0,20}/iu', $metin, $m);
    return $m[0];
};
$eq('C1-B denetim: bilinen eski ifadeleri yakalar', array_values(array_filter([
    'Tablo sitedeki SGK parametrelerinden üretilir.', 'yayımlanıp sisteme işlenene kadar', 'SGK oran parametreleri tutarsız;',
    'Yıllık Parametreler ekranını kontrol edin.', 'parametre olarak girildiğinde alan otomatik dolar', 'Çıkış tarihi 2026 parametre yılından sonra',
    'dilimi olmalı; parametreleri kontrol edin.', 'Tarife parametresinde bu satır bulunamadı', 'otomatik güncelleme yeni satırı ekler',
    'formdaki "Parametre dönemi" alanından', 'tarifeler sitenin ortak bordro parametrelerinden okunur', 'Tablo sitedeki oran parametresinden üretilir',
], static fn (string $s): bool => $idBulB($s) === [])), []);

// Kaynaklar: oran sayfaları (Parametre Merkezi hariç: konusu parametre listesi), kategori içerikleri, meta.php, hub, tablo notları
$idB = [];
foreach (require ROOT_PATH . '/database/content/oranlar.php' as $slug => [, $html]) {
    if ($slug !== 'parametre-merkezi') {
        foreach ($idBulB($idDuz((string) $html)) as $p) {
            $idB[] = 'oranlar.php ' . $slug . ': ' . $p;
        }
    }
}
foreach (require ROOT_PATH . '/database/content/kategori-icerikleri.php' as $slug => $html) {
    foreach ($idBulB($idDuz((string) $html)) as $p) {
        $idB[] = 'kategori-icerikleri.php ' . $slug . ': ' . $p;
    }
}
foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
    $m = require $f;
    $metin = (string) ($m['intro'] ?? '') . ' ' . (string) ($m['content'] ?? '') . ' ' . json_encode($m['faq'] ?? [], JSON_UNESCAPED_UNICODE);
    foreach ($idBulB($idDuz($metin)) as $p) {
        $idB[] = basename(dirname($f)) . '/meta.php: ' . $p;
    }
}
$idYorumsuz = static fn (string $satir): string => (string) preg_replace('~\s//\s.*$~', '', $satir); // satır sonu yorumu atılır
foreach (['app/views/pages/section.php', 'app/core/RateWidgets.php', 'app/core/OranTablolari.php', 'app/helpers.php'] as $rel) {
    foreach (array_map($idYorumsuz, file(ROOT_PATH . '/' . $rel) ?: []) as $no => $satir) {
        if (!preg_match('/^\s*(\/\/|\*|\/\*)/', $satir)) {
            foreach ($idBulB($satir) as $p) {
                $idB[] = $rel . ':' . ($no + 1) . ': ' . trim($p);
            }
        }
    }
}
// Yapılandırma hata metinleri: araç JS'leri, Calculator'lar ve formül tanımlarındaki doğrulama mesajları (yorum satırları ve
// meta.php ayar etiketleri — yönetim ekranında görünür — hariç)
foreach (array_merge(glob(ROOT_PATH . '/assets/js/tools/*.js') ?: [], glob(APP_PATH . '/tools/*/*.php') ?: [], glob(APP_PATH . '/tools/*/views/*.php') ?: []) as $f) {
    if (basename($f) === 'meta.php') {
        continue;
    }
    foreach (array_map($idYorumsuz, file($f) ?: []) as $no => $satir) {
        if (!preg_match('/^\s*(\/\/|\*|\/\*|#)/', $satir)) {
            foreach ($idBulB($satir) as $p) {
                $idB[] = substr($f, strlen(ROOT_PATH) + 1) . ':' . ($no + 1) . ': ' . trim($p);
            }
        }
    }
}
foreach (glob(APP_PATH . '/tools/*/formul.json') ?: [] as $f) {
    $j = (string) file_get_contents($f);
    preg_match_all('/"(?:mesaj|hata)"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/u', $j, $m);
    foreach ($m[1] as $msg) {
        foreach ($idBulB((string) json_decode('"' . $msg . '"')) as $p) {
            $idB[] = substr($f, strlen(ROOT_PATH) + 1) . ': ' . $p;
        }
    }
}
$eq('C1-B: kaynaklarda iç sistem dili yok (oran sayfaları, kategori, meta, hub, tablo notları, hata metinleri, formül mesajları)', $idB, []);
$eq('C1-B: işlenmiş araç sayfalarında iç sistem dili yok', array_merge(...array_map(
    static fn (string $slug, string $metin): array => array_map(static fn (string $p): string => $slug . ': ' . $p, $idBulB($metin)),
    array_keys($idMetin), array_values($idMetin)
)), []);
$eq('C1-B: dönem seçici varsayılan etiketi "Hesap yılı"', (new ReflectionFunction('donem_field'))->getParameters()[0]->getDefaultValue(), 'Hesap yılı');

// İşlenmiş oran sayfaları ve kategori sayfaları (test veritabanı = database.sql + bekleyen migration'lar → 0092 uygulanmış hâl)
$idDb = App\Core\Database::instance();
$idOranB = [];
foreach ($idDb->fetchAll("SELECT * FROM pages WHERE section = 'oranlar' AND slug <> 'parametre-merkezi'") as $pg) {
    set_error_handler(static fn (): bool => true);
    try {
        $html = App\Controllers\PageController::content($pg);
    } catch (Throwable) {
        $html = (string) $pg['content'];
    } finally {
        restore_error_handler();
    }
    foreach ($idBulB($idDuz($html)) as $p) {
        $idOranB[] = $pg['slug'] . ': ' . $p;
    }
}
foreach ($idDb->fetchAll('SELECT slug, content FROM tool_categories') as $kt) {
    foreach ($idBulB($idDuz((string) $kt['content'])) as $p) {
        $idOranB[] = 'kategori ' . $kt['slug'] . ': ' . $p;
    }
}
$eq('C1-B: işlenmiş oran ve kategori sayfalarında iç sistem dili yok (0092 sonrası)', $idOranB, []);

// ---------------------------------------------------------------- C4: /kurum-numaralari başlık ve açıklaması
$idSeo = require ROOT_PATH . '/database/content/seo.php';
[$idKT, $idKD] = $idSeo['page:kurum-numaralari'];
$eq('C4: kurum numaraları başlığı ≤ 60 ve kapsamı söyler; açıklama 140–160', [
    mb_strlen($idKT) <= 60, str_contains($idKT, 'İstanbul'), mb_strlen($idKD) >= 140 && mb_strlen($idKD) <= 160,
    str_contains($idKD, 'İstanbul') && str_contains($idKD, 'Ankara') && str_contains($idKD, 'VİMER 189') && str_contains($idKD, 'ALO 170'),
    $idDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['page:kurum-numaralari']),
], [true, true, true, true, ['title' => $idKT, 'description' => $idKD]]);
$eq('C4: <title> ve meta açıklama sayfada; H1 korunur', [
    str_contains($idKurum, '<title>' . e($idKT)), str_contains($idKurum, '<meta name="description" content="' . e($idKD) . '">'),
    (bool) preg_match('/<h1[^>]*>\s*Resmî Kurum Numaraları\s*<\/h1>/u', $idKurum),
], [true, true, true]);

// ---------------------------------------------------------------- 0092: önceki varsayılan özetleri, koruma, idempotent, formüller
$id92 = require ROOT_PATH . '/database/migrations/0092_dis_denetim_icerik.php';
$id92Src = (string) file_get_contents(ROOT_PATH . '/database/migrations/0092_dis_denetim_icerik.php');
$idNorm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
$idSha = static fn (?string $s): string => hash('sha256', $idNorm($s));
// Yeni metinden eski metni geri kur (yalnız bu turdaki değişiklikler) → migration'daki "önceki" özetle aynı olmalı
$idGeri = [
    'asgari-ucret' => ['Aşağıdaki tablo, bordro hesaplama araçlarının kullandığı güncel değerlerden üretilir.' => 'Aşağıdaki tablo sitedeki bordro parametrelerinden üretilir.',
        "yayımlanıp siteye eklenene kadar" => 'yayımlanıp sisteme işlenene kadar'],
    'gelir-vergisi-dilimleri' => ['Tablolar, gelir vergisi hesaplama araçlarının kullandığı güncel tarifeden üretilir.' => 'Tablolar sitedeki vergi parametrelerinden üretilir.'],
    'sgk-taban-tavan' => ['Tablo, SGK ve bordro hesaplama araçlarının kullandığı güncel değerlerden üretilir.' => 'Tablo sitedeki SGK parametrelerinden üretilir.',
        'yayımlanıp siteye eklenene kadar' => 'yayımlanıp sisteme işlenene kadar'],
    'kidem-tazminati-tavani' => ['Tablo, kıdem tazminatı hesaplama aracının kullandığı güncel değerlerden üretilir.' => 'Tablo sitedeki parametrelerden üretilir.',
        'açıklanıp siteye eklenene kadar' => 'açıklanıp sisteme işlenene kadar'],
    'gecikme-zammi-ve-tecil-faizi-orani' => ['Tablo, hesaplama araçlarının kullandığı güncel oranlardan üretilir. Oran bir Cumhurbaşkanı Kararı ile değiştiğinde tablo yeni oranla güncellenir.'
        => 'Tablo sitedeki parametrelerden üretilir. Oran bir Cumhurbaşkanı Kararı ile değiştiğinde parametre güncellenir ve tablo kendiliğinden yeni oranı gösterir.'],
    'kira-artis-orani' => ['Tablo, kira artış hesaplama aracının kullandığı verilerden üretilir' => 'Tablo sitedeki parametreden üretilir'],
    'yi-ufe-endeksi' => ['Tablo, hesaplama araçlarının kullandığı Yİ-ÜFE verilerinden üretilir' => 'Tablo sitedeki parametreden üretilir'],
    'tufe-endeksi-tablosu' => ["Tablo, TÜİK'in açıkladığı TÜFE verilerinden üretilir;" => 'Tablo sitedeki parametreden üretilir;'],
    'defter-tutma-hadleri' => ['aracının kullandığı güncel hadlerden üretilir.' => 'aracının kullandığı parametreden üretilir.'],
    'damga-vergisi-oranlari' => ['aracının kullandığı güncel oranlardan gelir.' => 'aracının kullandığı parametrelerden gelir.'],
    'ticaret-sicili-harclari' => ['aracının kullandığı güncel tutarlardan üretilir.' => 'aracının kullandığı parametrelerden üretilir.'],
    'reeskont-ve-avans-faiz-orani' => ['Tablo, hesaplama araçlarının kullandığı güncel orandan üretilir. TCMB yeni oran ilan ettiğinde tabloya yeni satır eklenir ve'
        => 'Tablo sitedeki oran parametresinden üretilir. TCMB yeni oran ilan ettiğinde otomatik güncelleme yeni satırı ekler ve'],
    'memur-ve-emekli-zam-oranlari' => ['Tablo, hesaplama araçlarının kullandığı güncel değerlerden üretilir:' => 'Tablo sitedeki parametrelerden üretilir:',
        'TÜİK yeni veriyi açıkladığında tablo ve bu sayfadaki cümleler kendiliğinden güncellenir.' => 'TÜİK yeni veriyi açıkladığında otomatik güncellemeyle tablo ve bu sayfadaki cümleler kendiliğinden değişir.'],
];
$idOranIcerik = require ROOT_PATH . '/database/content/oranlar.php';
$idOzetHata = [];
foreach ($idGeri as $slug => $ciftler) {
    $eski = strtr((string) $idOranIcerik[$slug][1], $ciftler);
    if (!str_contains($id92Src, "'" . $slug . "' => '" . $idSha($eski) . "'")) {
        $idOzetHata[] = $slug;
    }
}
$idKatIcerik = require ROOT_PATH . '/database/content/kategori-icerikleri.php';
$idKatGeri = [
    'vergi-hesaplamalari' => ['Yeni yılın oranları yayımlandıktan sonra bazı araçlarda formdaki "Hesap yılı" alanından başka bir yıl seçilebilir.'
        => 'Bazı araçlarda formdaki "Parametre dönemi" alanından başka bir dönem seçilebilir.'],
    'bordro-sgk-tazminat' => ['hangi yılın tutarlarını kullanır?' => 'hangi yılın parametrelerini kullanır?'],
];
foreach ($idKatGeri as $slug => $ciftler) {
    if (!str_contains($id92Src, "'" . $slug . "' => '" . $idSha(strtr((string) $idKatIcerik[$slug], $ciftler)) . "'")) {
        $idOzetHata[] = 'kategori ' . $slug;
    }
}
$eq('0092: önceki varsayılan özetleri eski metinle aynı (13 oran sayfası + 2 kategori)', [$idOzetHata, count($idGeri)], [[], 13]);

$idSayfaYeni = static fn (string $slug): bool => $idSha((string) $idDb->value('SELECT content FROM pages WHERE slug = ? AND section = ?', [$slug, 'oranlar']))
    === $idSha((string) $idOranIcerik[$slug][1]);
$eq('0092: test veritabanında yeni metinler yazılmış', [
    array_values(array_filter(array_keys($idGeri), static fn (string $s): bool => !$idSayfaYeni($s))),
    array_values(array_filter(array_keys($idKatGeri), static fn (string $s): bool => $idSha((string) $idDb->value('SELECT content FROM tool_categories WHERE slug = ?', [$s])) !== $idSha((string) $idKatIcerik[$s]))),
], [[], []]);

// Koruma: eski varsayılan → güncellenir; panelden değişmiş → dokunulmaz + not; seo_meta alan alan; idempotent
$idKidemYeni = (string) $idOranIcerik['kidem-tazminati-tavani'][1];
$idSgkYeni = (string) $idOranIcerik['sgk-taban-tavan'][1];
$idSeoEski = $idDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['page:kurum-numaralari']);
$idDb->query('UPDATE pages SET content = ? WHERE slug = ? AND section = ?', [strtr($idKidemYeni, $idGeri['kidem-tazminati-tavani']), 'kidem-tazminati-tavani', 'oranlar']);
$idDb->query('UPDATE pages SET content = ? WHERE slug = ? AND section = ?', [$idSgkYeni . "\n<p>Panel notu</p>", 'sgk-taban-tavan', 'oranlar']);
$idDb->query('UPDATE seo_meta SET title = ?, description = ? WHERE route_key = ?', ['Panelden Başlık',
    'İstanbul vergi daireleri, SGK il ve sosyal güvenlik merkezleri ile diğer resmî kurumların santral, servis ve dahili numaraları; kuruma ve ilçeye göre arama.',
    'page:kurum-numaralari']);
$idNot0 = (int) $idDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0092:%'");
$idSurum0 = (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri');
ob_start();
$id92['up']($idDb);
ob_end_clean();
$idSonra = [
    $idSayfaYeni('kidem-tazminati-tavani'),
    str_ends_with((string) $idDb->value('SELECT content FROM pages WHERE slug = ? AND section = ?', ['sgk-taban-tavan', 'oranlar']), '<p>Panel notu</p>'),
    $idDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['page:kurum-numaralari']),
    (int) $idDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0092:%'") - $idNot0,
    (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri') - $idSurum0,
];
$idDb->query('UPDATE pages SET content = ? WHERE slug = ? AND section = ?', [$idSgkYeni, 'sgk-taban-tavan', 'oranlar']);
$idDb->query('UPDATE seo_meta SET title = ?, description = ? WHERE route_key = ?', [$idSeoEski['title'], $idSeoEski['description'], 'page:kurum-numaralari']);
$idDb->query("DELETE FROM audit_log WHERE detail LIKE '0092:%'");
$id92['up']($idDb); // değişiklik yok
$eq('0092: eski varsayılan güncellenir, panel değişikliği korunur (not), seo alan alan, idempotent', [...$idSonra,
    (int) $idDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0092:%'"), (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri') - $idSurum0,
], [true, true, ['title' => 'Panelden Başlık', 'description' => $idKD], 2, 0, 0, 0]);

// Formüller: yayındaki sürüm koddaki (yeni metinli) tanım; eski metinli sistem sürümü yayındaysa yeni sürüm eklenip yayına alınır
$idFormul = static function (string $modul): ?array {
    $k = App\Core\Formul\Depo::formul($modul);
    $y = $k ? App\Core\Formul\Depo::yayindakiSurum((int) $k['id']) : null;
    return $y ? json_decode((string) $y['tanim'], true) : null;
};
$idKod = static fn (string $modul): array => App\Core\Formul\Tanim::derle(App\Core\Formul\Arac::kodTanimi($modul), App\Core\Formul\Arac::izinliParametreler())['kaynak'];
$idModuller = ['smmmucret', 'memurmaasi', 'sgkprimi', 'ucretbeyan', 'sgktesvik'];
$eq('0092: yayındaki formüller yeni hata metinli koddaki tanım', array_map(static fn (string $m): bool => $idFormul($m) == $idKod($m), $idModuller),
    array_fill(0, count($idModuller), true));
$idEskiSgk = json_decode(strtr((string) json_encode($idKod('sgkprimi'), JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
    ['Bu hesap için gerekli SGK oranları tanımlı değil; lütfen daha sonra tekrar deneyin.' => 'SGK oran parametreleri tutarsız; Yıllık Parametreler ekranını kontrol edin.']), true);
$idTest = App\Core\Formul\Tanim::testler(App\Core\Formul\Tanim::derle($idEskiSgk, App\Core\Formul\Arac::izinliParametreler()), [App\Core\Formul\Arac::class, 'paramOku']);
$idNo = App\Core\Formul\Depo::yeniSurum('sgkprimi', 'SGK Primi', $idEskiSgk, 'test: eski metin', $idTest, 'Sistem', 0);
App\Core\Formul\Depo::yayinla((int) App\Core\Formul\Depo::formul('sgkprimi')['id'], $idNo);
$idEskiYayinda = $idFormul('sgkprimi') == $idEskiSgk;
// Yönetici sürümü (admin_id ≠ 0) son sürümse dokunulmaz
$idEskiMemur = json_decode(strtr((string) json_encode($idKod('memurmaasi'), JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
    ['Bu engellilik derecesi için indirim tutarı tanımlı değil; lütfen daha sonra tekrar deneyin.' => 'Engellilik indirimi tutarı geçersiz (Yıllık Parametreler: engelli_indirim_tutarlari).']), true);
$idAdminNo = App\Core\Formul\Depo::yeniSurum('memurmaasi', 'Memur Maaşı', $idEskiMemur, 'test: yönetici', [], 'Yönetici', 1);
$idMemurOnce = (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri s JOIN formuller f ON f.id = s.formul_id WHERE f.arac_slug = ?', ['memurmaasi']);
ob_start();
$id92['up']($idDb);
ob_end_clean();
$eq('0092: eski metinli sistem sürümü güncellenir; yönetici sürümü son sürümse dokunulmaz', [
    $idEskiYayinda, $idFormul('sgkprimi') == $idKod('sgkprimi'),
    (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri s JOIN formuller f ON f.id = s.formul_id WHERE f.arac_slug = ?', ['memurmaasi']) - $idMemurOnce,
    (int) $idDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0092: memurmaasi formülü%'"), $idFormul('memurmaasi') == $idKod('memurmaasi'),
], [true, true, 0, 1, true]);
$idDb->query('DELETE FROM formul_surumleri WHERE formul_id = ? AND surum_no = ?', [(int) App\Core\Formul\Depo::formul('memurmaasi')['id'], $idAdminNo]);
$idDb->query("DELETE FROM audit_log WHERE detail LIKE '0092:%'");
App\Core\Formul\Arac::flush();
App\Core\Cache::clear();
