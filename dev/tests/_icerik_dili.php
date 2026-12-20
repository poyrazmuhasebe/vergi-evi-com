<?php
declare(strict_types=1);

/**
 * Kamuya açık araç metinlerinin dili.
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
    str_starts_with($idLeadMetin, "İstanbul'daki vergi daireleri") || (bool) preg_match("/^Türkiye'nin \d+ ilindeki vergi daireleri/u", $idLeadMetin),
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
    mb_strlen($idKT) <= 60, str_contains($idKT, '81 İl'), mb_strlen($idKD) >= 140 && mb_strlen($idKD) <= 160,
    str_contains($idKD, 'İstanbul') && str_contains($idKD, 'dahili') && str_contains($idKD, 'VİMER 189') && str_contains($idKD, 'ALO 170'),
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
// 0092'nin yazdığı metin: içerik dosyası sonraki migration'ların eklemeleri geri alınarak bulunur (0097: kıdem tavanı sayfasına
// dönem tablosu bölümü ve "Kaynaklar" listesinde resmî kaynak bağlantıları; 0105: kira artışı sayfasından çıkan özel gösterge rakamı).
$id0121Oncesi = require ROOT_PATH . '/dev/tests/veri/icerik-0121-oncesi.php';
$id0139Oncesi = require ROOT_PATH . '/dev/tests/veri/icerik-0139-oncesi.php';
$id0143Oncesi = require ROOT_PATH . '/database/migrations/veri/0143_onceki_metinler.php';
$id0150Oncesi = require ROOT_PATH . '/database/migrations/veri/0150_onceki_metinler.php';
$id92Metin = static function (string $slug) use ($idOranIcerik, $id0121Oncesi, $id0139Oncesi, $id0143Oncesi, $id0150Oncesi): string {
    // 0143 ve 0150 sadeleştirmelerinden önceki metin (dondurulmuş), sonra 0139: örnek, SSS ve dayanak eklemeleri
    $m = rtrim(substr(strtr("\n" . rtrim(str_replace("\r\n", "\n", (string) ($id0143Oncesi[$slug] ?? $id0150Oncesi[$slug] ?? $idOranIcerik[$slug][1]))) . "\n", $id0139Oncesi[$slug] ?? []), 1));
    // 0122: yıl durumu cümlesi ve kaynaklardaki resmî metin bağlantıları
    $m = strtr($m, $id0121Oncesi['oranlar'][$slug] ?? []);
    if ($slug === 'kira-artis-orani') {
        $m = str_replace('Bazı haberlerde bu değerler kira artış oranı gibi verilebilir. Kira artışında',
            "Bazı haberlerde bu değerler kira artış oranı gibi verilebilir; örneğin Ekim 2026 için özel kapsamlı B göstergesinin 12 aylık ortalaması %30,45'tir. Kira artışında", $m);
    }
    // 0112: gecikme zammı sayfasına %18 özel tecil, ceza ve SGK tecil düzeltmeleri; damga sayfasında "bugün yürürlükteki" kalıbı
    if ($slug === 'gecikme-zammi-ve-tecil-faizi-orani') {
        $m = (string) preg_replace(['# Bu genel orandan ayrı olarak, [^\n]*?\(SGK 2026/24 sayılı Genelge\)\.#u', '#\n<li><strong>Yıllık %18 özel tecil:</strong>[^\n]*</li>#u'], '', $m);
        $m = strtr($m, [
            'tecil faizi uygulandı. Tebliğde taksit sayısı' => 'tecil faizi uygulanır. Tebliğde taksit sayısı',
            'en fazla 12 olarak belirlenmişti. Başvuru süresi 31.08.2026\'da doldu.</li>' => 'en fazla 12 olarak belirlenmiştir. Başvuru süresi sona ermiştir.</li>',
            'Gecikme zammının kendisine yeniden zam hesaplanmaz. Cezalarda ayrım vardır (6183 md. 51/3): vergi ziyaı cezasına tam oranda, mahkemelerin verdiği ceza niteliğindeki amme alacaklarına oranın yarısıyla gecikme zammı uygulanır; usulsüzlük cezası ve idari para cezası gibi diğer ceza niteliğindeki alacaklara uygulanmaz.'
                => 'Gecikme zammı yalnızca asıl alacağa uygulanır; vergi cezalarına ve gecikme zammının kendisine yeniden zam hesaplanmaz.',
            'gecikme cezası ayrıca uygulanır. Tecilde 6183 md. 48 ve aynı tecil faizi oranı geçerlidir, ancak başvuru, süre ve teminat şartlarını SGK genelgeleri belirler (2026/15 ve 2026/24); bu borçlar için'
                => 'gecikme cezası ayrıca uygulanır ve taksitlendirme SGK\'nın kendi düzenlemelerine tabidir; bu borçlar için',
        ]);
    }
    if ($slug === 'damga-vergisi-oranlari') {
        $m = str_replace('Bugün yürürlükteki damga vergisi oranı sözleşmelerde binde {{deger:damga_sozlesme_binde}}, kira sözleşmelerinde binde {{deger:damga_kira_binde}}, ücret ödemelerinde binde {{deger:damga_ucret_binde}} olarak uygulanır. Beyannamelerdeki maktu tutar 2026\'da KDV',
            '2026\'da damga vergisi sözleşmelerde binde {{deger:damga_sozlesme_binde}}, kira sözleşmelerinde binde {{deger:damga_kira_binde}}, ücret ödemelerinde binde {{deger:damga_ucret_binde}}; KDV', $m);
    }
    // 0117: defter tutma hadleri sayfasında sınıf değiştirme cümlesi, madde atfı, mük. md. 414 kaynağı ve son kontrol tarihi
    if ($slug === 'defter-tutma-hadleri') {
        $m = (string) preg_replace('#<p>Hadler iş hacmine göre sınıf tespitine yarar\. İşletme hesabındaki tüccar[^\n]*</p>#u',
            '<p>Hadler iş hacmine göre sınıf tespitine yarar. Sınıf değiştirme (VUK md. 179–180) iş hacminin birden fazla yıl hadlerin üstünde ya da altında kalmasına bağlıdır ve izleyen yılın başından itibaren hüküm doğurur; kendi durumunuz için araçtaki adımları izleyebilirsiniz. Ticaret şirketleri ve kooperatifler gibi md. 176\'da sayılanlar iş hacminden bağımsız olarak birinci sınıf tüccardır.</p>', $m);
        $m = strtr($m, ['md. 176–181, mük. md. 298 ve mük. md. 414</li>' => 'md. 176–181 ve mük. md. 298</li>',
            'Resmî Gazete ekinden okunmuştur. Son kontrol: 15.12.2026</p>' => 'Resmî Gazete ekinden okunmuştur. Son kontrol: 02.12.2026</p>']);
    }
    if ($slug === 'kidem-tazminati-tavani') {
        $m = (string) preg_replace("#<h2>Çıkış tarihine göre tavan[^<]*</h2>\n<p>[^<]*</p>\n\{\{tablo:kidem-tavan-donem\}\}\n#u", '', $m);
        $m = (string) preg_replace('#<a href="https://www\.(?:mevzuat|resmigazete)\.gov\.tr/[^"]*">([^<]*)</a>#u', '$1', $m);
    }
    return $m;
};
$idOzetHata = [];
foreach ($idGeri as $slug => $ciftler) {
    $eski = strtr($id92Metin($slug), $ciftler);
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
// 0101 kategori açılışını (ilk başlık + ilk paragraf) değiştirdi: yeni açılış → önceki açılış, 0101 kaynağındaki çiftten
$id101Src = (string) file_get_contents(ROOT_PATH . '/database/migrations/0101_arac_kisa_aciklama_giris_metni_ve_kategori_acilislari.php');
$id101Geri = static function (string $slug) use ($id101Src): array {
    $lit = "'((?:[^'\\\\]|\\\\.)*)'";
    if (!preg_match("/'" . preg_quote($slug, '/') . "' => \\[\\n\\s*{$lit},\\n\\s*{$lit},/u", $id101Src, $m)) {
        return [];
    }
    $coz = static fn (string $s): string => strtr($s, ["\\'" => "'", '\\\\' => '\\']);
    return [$coz($m[2]) => $coz($m[1])];
};
foreach ($idKatGeri as $slug => $ciftler) {
    $ciftler += $id101Geri($slug);
    if (count($ciftler) < 2 || !str_contains($id92Src, "'" . $slug . "' => '" . $idSha(strtr((string) $idKatIcerik[$slug], $ciftler)) . "'")) {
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
$idSgkYeni = (string) $idOranIcerik['sgk-taban-tavan'][1];
$idSeoEski = $idDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['page:kurum-numaralari']);
$idDb->query('UPDATE pages SET content = ? WHERE slug = ? AND section = ?', [strtr($id92Metin('kidem-tazminati-tavani'), $idGeri['kidem-tazminati-tavani']), 'kidem-tazminati-tavani', 'oranlar']);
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

// Formül hata metinleri (0095): yayındaki sürüm koddaki tanım; eski metinlerden birini taşıyan sistem sürümü yayındaysa yeni sürüm
// eklenip yayına alınır; yönetici sürümü son sürümse dokunulmaz (not)
$id95 = require ROOT_PATH . '/database/migrations/0095_formul_hata_metinleri.php';
$idFormul = static function (string $modul): ?array {
    $k = App\Core\Formul\Depo::formul($modul);
    $y = $k ? App\Core\Formul\Depo::yayindakiSurum((int) $k['id']) : null;
    return $y ? json_decode((string) $y['tanim'], true) : null;
};
$idKod = static fn (string $modul): array => App\Core\Formul\Tanim::derle(App\Core\Formul\Arac::kodTanimi($modul), App\Core\Formul\Arac::izinliParametreler())['kaynak'];
$idModuller = ['smmmucret', 'memurmaasi', 'sgkprimi', 'ucretbeyan', 'sgktesvik'];
$eq('0095: yayındaki formüller yeni hata metinli koddaki tanım', array_map(static fn (string $m): bool => $idFormul($m) == $idKod($m), $idModuller),
    array_fill(0, count($idModuller), true));
$idEskiTanim = static fn (string $modul, string $yeni, string $eski): array => json_decode(strtr((string) json_encode($idKod($modul),
    JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), [$yeni => $eski]), true);
$idSistemSurumu = static function (string $modul, string $ad, array $tanim): void {
    $test = App\Core\Formul\Tanim::testler(App\Core\Formul\Tanim::derle($tanim, App\Core\Formul\Arac::izinliParametreler()), [App\Core\Formul\Arac::class, 'paramOku']);
    $no = App\Core\Formul\Depo::yeniSurum($modul, $ad, $tanim, 'test: eski metin', $test, 'Sistem', 0);
    App\Core\Formul\Depo::yayinla((int) App\Core\Formul\Depo::formul($modul)['id'], $no);
};
// sgkprimi: bir önceki metin ("…tanımlı değil; lütfen…"); ucretbeyan: ondan önceki yönetici dilli metin
$idEskiSgk = $idEskiTanim('sgkprimi', 'SGK prim oranları eksik ya da birbiriyle uyumsuz; prim hesaplanamadı. Sorunu Hata bildirin bağlantısından iletin.',
    'Bu hesap için gerekli SGK oranları tanımlı değil; lütfen daha sonra tekrar deneyin.');
$idEskiUb = $idEskiTanim('ucretbeyan', 'Gelir vergisi tarifesinin dilim sınırları eksik olduğu için beyan sınırı kontrol edilemedi; Hata bildirin bağlantısından haber verin.',
    'Ücret tarifesinde en az dört sınırlı gelir dilimi olmalı; parametreleri kontrol edin.');
$idSistemSurumu('sgkprimi', 'SGK Primi', $idEskiSgk);
$idSistemSurumu('ucretbeyan', 'Ücret Beyan', $idEskiUb);
$idEskiYayinda = [$idFormul('sgkprimi') == $idEskiSgk, $idFormul('ucretbeyan') == $idEskiUb, $idEskiSgk != $idKod('sgkprimi'), $idEskiUb != $idKod('ucretbeyan')];
// Yönetici sürümü (admin_id ≠ 0) son sürümse dokunulmaz
$idEskiMemur = $idEskiTanim('memurmaasi', 'Seçilen engellilik derecesinin indirim tutarı eksik; maaş hesaplanamadı. Hata bildirin bağlantısından haber verin.',
    'Bu engellilik derecesi için indirim tutarı tanımlı değil; lütfen daha sonra tekrar deneyin.');
$idAdminNo = App\Core\Formul\Depo::yeniSurum('memurmaasi', 'Memur Maaşı', $idEskiMemur, 'test: yönetici', [], 'Yönetici', 1);
$idMemurOnce = (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri s JOIN formuller f ON f.id = s.formul_id WHERE f.arac_slug = ?', ['memurmaasi']);
$idDb->query("DELETE FROM audit_log WHERE detail LIKE '0095:%'");
ob_start();
$id95['up']($idDb);
ob_end_clean();
$idSurum95 = (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri');
ob_start();
$id95['up']($idDb); // ikinci koşu: değişiklik yok
ob_end_clean();
$eq('0095: eski metinli sistem sürümleri güncellenir; yönetici sürümü son sürümse dokunulmaz; idempotent', [
    $idEskiYayinda, $idFormul('sgkprimi') == $idKod('sgkprimi'), $idFormul('ucretbeyan') == $idKod('ucretbeyan'),
    (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri s JOIN formuller f ON f.id = s.formul_id WHERE f.arac_slug = ?', ['memurmaasi']) - $idMemurOnce,
    (int) $idDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0095: memurmaasi formülü%'"),
    (int) $idDb->value('SELECT COUNT(*) FROM formul_surumleri') - $idSurum95,
], [[true, true, true, true], true, true, 0, 2, 0]);
$idDb->query('DELETE FROM formul_surumleri WHERE formul_id = ? AND surum_no = ?', [(int) App\Core\Formul\Depo::formul('memurmaasi')['id'], $idAdminNo]);
$idDb->query("DELETE FROM audit_log WHERE detail LIKE '0095:%'");
App\Core\Formul\Arac::flush();
App\Core\Cache::clear();

// ---------------------------------------------------------------- Görünür metinde şablon ve tanıtım kalıpları (YASAK: sıfır)
// Hazır metin izlenimi veren klişeler, özet bağlaçları, emoji/onay işareti, ünlem, kalıcı eksikte "daha sonra deneyin", işletene unvan
// ve art arda aynı sözcükle başlayan cümleler. Kaynak metinler taranır: araç meta.php, database/content, dev/seed-data.php, ön yüz
// görünümleri; hata metinleri için araç kodu, formul.json ve araç betikleri.
$idKurallar = [
    'klişe' => '/\b(kolayca|kolaylıkla|zahmetsiz|kullanıcı dostu|tek tıkla|saniyeler içinde|hızlı ve güvenli|sizin için|tek yerde|tek adres'
        . '|kapsamlı (bir )?(rehber|araç|platform|kaynak)|en güncel|güncel ve doğru|göz at(ın|abilirsiniz)|unutmayın|endişelenmeyin'
        . '|merak etmeyin|öğreneceksiniz|çevrimiçi platform|bir platformdur)\b/iu',
    'özet bağlacı' => '/(?:^|[.!?]\s+|>\s*)(Kısacası|Özetle|Sonuç olarak|Özetlemek gerekirse)\b/u',
    'emoji' => '/[\x{2705}\x{2714}\x{2713}\x{274C}\x{2600}-\x{27BF}\x{1F300}-\x{1FAFF}]/u',
    'ünlem' => '/\p{L}!(?=\s|$|<)/u',
    'unvan' => '/(Ayşe Örnek)[^.\n]{0,60}(SMMM|mali müşavir|müşavir)|(SMMM|mali müşavir)[^.\n]{0,30}(Ayşe Örnek)/iu',
];
$idTekrarDene = '/tanımlı değil;\s*lütfen daha sonra (tekrar|yeniden) deneyin/iu';
$idIkiz = '/(?:^|[.!?]\s+)(\p{Lu}\p{Ll}{3,})\b[^.!?]{3,}[.!?]\s+\1\b/u';
$idDuzle = static function ($v) use (&$idDuzle): array {
    if (is_string($v)) {
        return [$v];
    }
    $o = [];
    foreach (is_array($v) ? $v : [] as $x) {
        array_push($o, ...$idDuzle($x));
    }
    return $o;
};
// Görünüm kaynağından görünür metin: PHP blokları çıkar, blok öğeleri satıra ayrılır (ayrı öğelerin metni tek cümle sayılmasın)
$idGorunum = static fn (string $src): string => html_entity_decode(strip_tags((string) preg_replace('#</?(p|li|h[1-6]|div|td|th|dt|dd|label|button|ul|ol|section|figure|summary|option)\b[^>]*>#i',
    "\n", (string) preg_replace('/<\?(?:php|=).*?\?>/s', ' ', $src))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$idDerlem = [];
foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
    $m = require $f;
    foreach (['name', 'menu_label', 'short_desc', 'intro', 'content', 'faq', 'seo_title', 'seo_description'] as $k) {
        foreach ($idDuzle($m[$k] ?? null) as $s) {
            $idDerlem[] = [basename(dirname($f)) . '/meta.php ' . $k, $s];
        }
    }
}
foreach (glob(ROOT_PATH . '/database/content/*.php') ?: [] as $f) {
    foreach ($idDuzle(require $f) as $s) {
        $idDerlem[] = ['database/content/' . basename($f), $s];
    }
}
$idSeed = require ROOT_PATH . '/dev/seed-data.php';
foreach ($idSeed as $grup => $satirlar) {
    foreach ((array) $satirlar as $satir) {
        foreach ($idDuzle($satir) as $s) {
            $idDerlem[] = ['dev/seed-data.php ' . $grup, $s];
        }
    }
}
$idGorunumler = array_merge(glob(APP_PATH . '/views/pages/*.php') ?: [], glob(APP_PATH . '/views/partials/*.php') ?: [],
    glob(APP_PATH . '/views/layouts/*.php') ?: [], glob(APP_PATH . '/tools/*/views/*.php') ?: []);
foreach ($idGorunumler as $f) {
    $idDerlem[] = [substr($f, strlen(APP_PATH) + 1), $idGorunum((string) file_get_contents($f))];
}
$idIhlal = [];
foreach ($idKurallar as $ad => $re) {
    foreach ($idDerlem as [$yer, $metin]) {
        if (preg_match_all($re, $metin, $m)) {
            foreach ($m[0] as $t) {
                $idIhlal[] = "{$ad}: {$yer}: " . trim($t);
            }
        }
    }
}
$eq('yasak kalıplar: klişe, özet bağlacı, emoji, ünlem, unvan (meta, içerik, seed, görünümler)', $idIhlal, []);

$idIkizler = [];
foreach (array_merge(glob(APP_PATH . '/views/pages/*.php') ?: [], glob(APP_PATH . '/views/partials/*.php') ?: []) as $f) {
    foreach (explode("\n", $idGorunum((string) file_get_contents($f))) as $satir) {
        if (preg_match($idIkiz, trim((string) preg_replace('/\s+/u', ' ', $satir)), $m)) {
            $idIkizler[] = basename($f) . ': ' . $m[0];
        }
    }
}
$eq('yasak kalıplar: aynı sözcükle başlayan art arda cümleler (ön yüz sayfaları ve parçaları)', $idIkizler, []);

$idTekrar = [];
foreach (array_merge(glob(APP_PATH . '/tools/*/*.php') ?: [], glob(APP_PATH . '/tools/*/formul.json') ?: [], glob(ROOT_PATH . '/assets/js/tools/*.js') ?: [],
    glob(ROOT_PATH . '/assets/js/*.js') ?: [], $idGorunumler) as $f) {
    if (preg_match($idTekrarDene, (string) file_get_contents($f))) {
        $idTekrar[] = substr($f, strlen(ROOT_PATH) + 1);
    }
}
$eq('yasak kalıplar: kalıcı eksikte "lütfen daha sonra tekrar deneyin" yok (araç kodu, formul.json, betikler)', $idTekrar, []);
$eq('yasak kalıplar: denetim düzenekleri bilinen örnekleri yakalar', [
    (bool) preg_match($idKurallar['klişe'], 'Tüm hesaplar tek yerde.'), (bool) preg_match($idKurallar['klişe'], 'Kategorilere göz atın'),
    (bool) preg_match($idKurallar['klişe'], 'özel kapsamlı TÜFE'), (bool) preg_match($idKurallar['ünlem'], 'Hemen deneyin! '),
    (bool) preg_match($idKurallar['ünlem'], 'if (!$x)'), (bool) preg_match($idKurallar['unvan'], 'Ayşe Örnek, mali müşavir'),
    (bool) preg_match($idTekrarDene, 'X tanımlı değil; lütfen daha sonra tekrar deneyin.'),
    (bool) preg_match($idIkiz, 'Aradığınız sayfa yok. Aradığınız araç burada.'), (bool) preg_match($idIkiz, 'Bu adreste sayfa yok. Hesabın adını yazın.'),
    count($idDerlem) > 400,
], [true, true, false, true, false, true, true, true, false, true]);

// ---------------------------------------------------------------- Görünür metinde tekrar eden kalıplar (TAVAN: oran sınırı)
// Kısa açıklama (araç kartı, arama sonucu) ve giriş metni (araç sayfasının ilk paragrafı) yan yana okunur; aynı kalıpla biten ya da
// başlayan metinler listede birbirinden ayırt edilmez. Sınırlar bugünkü dağılımın biraz üstündedir: tek tek cümle serbest, yalnız
// kalıbın yeniden yayılması yakalanır. Kaynak: meta.php (yoksa dev/seed-data.php araç satırı).
$idKisa = [];
foreach ($idSeed['tools'] ?? [] as $satir) {
    $idKisa[(string) $satir[1]] = (string) $satir[5];
}
$idGiris = [];
foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
    $m = require $f;
    if (isset($m['slug'])) {
        if (isset($m['short_desc'])) {
            $idKisa[(string) $m['slug']] = (string) $m['short_desc'];
        }
        if (trim((string) ($m['intro'] ?? '')) !== '') {
            $idGiris[(string) $m['slug']] = (string) $m['intro'];
        }
    }
}
$idKisa = array_filter($idKisa, static fn (string $s): bool => trim($s) !== '');
$idSozcuk = static function (string $metin, bool $son): string {
    preg_match_all('/\p{L}[\p{L}\'’-]*/u', $metin, $m);
    $w = $m[0] ? ($son ? end($m[0]) : $m[0][0]) : '';
    return mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $w));
};
// Metin listesinin kalıp ölçüleri: [kalıp => adet], en sık ilk ve son sözcüğün payı, soru payı, uzunluk p90 ve en büyük
$idOlc = static function (array $metinler, array $kaliplar) use ($idSozcuk): array {
    $n = max(1, count($metinler));
    $say = array_map(static fn (string $re): int => count(array_filter($metinler, static fn (string $s): bool => (bool) preg_match($re, $s))), $kaliplar);
    $ilk = array_count_values(array_map(static fn (string $s): string => $idSozcuk($s, false), $metinler));
    $son = array_count_values(array_map(static fn (string $s): string => $idSozcuk($s, true), $metinler));
    $uz = array_map('mb_strlen', $metinler);
    sort($uz);
    return ['adet' => $say, 'ilk' => max($ilk ?: [0]) / $n, 'son' => max($son ?: [0]) / $n,
        'soru' => count(array_filter($metinler, static fn (string $s): bool => str_ends_with(rtrim($s), '?'))) / $n,
        'medyan' => $uz ? $uz[intdiv(count($uz), 2)] : 0, 'p90' => $uz ? $uz[(int) floor(0.9 * (count($uz) - 1))] : 0, 'max' => $uz ? end($uz) : 0];
};
$idKisaKalip = ['hesaplayın' => '/hesaplayın\.?\s*$/u'];
$idGirisKalip = [
    'girin…görün' => '/\bgirin\b.*\b(görün|hesaplayın|bulun)\.?\s*$/u',
    'görün.' => '/\bgörün\.?\s*$/u',
    'araç cümlesi' => '/(?:^|[.!?;:]\s+)(?:Bu )?[Aa]raç\b/u',
    'hesaplanır/bulunur sonu' => '/\b(hesaplanır|bulunur)\.\s*$/u',
    // yanıt cümlesi + girdilerden çıktıların edilgen listesi: iki cümle, ikincisi liste fiiliyle biter
    'yanıt + liste' => '/^[^.!?]+[.!?]\s+[^.!?]+\b(hesaplanır|bulunur|gösterilir|çıkar|verilir|listelenir|dökülür|yer alır|belli olur|toplanır|çıkarılır)\.\s*$/u',
    // ansiklopedik tanım açılışı ("Adat, …", "Gecikme zammı, …"): en çok dört sözcüklük terim ve virgül. Bilerek geniş tutuldu; kısa yan
    // cümleyle açılan metni de sayar, bu yüzden tavan gerçek tanım sayısının üstünde bir pay bırakır. İlk cümle okurun durumuyla başlamalı.
    'tanım açılışı' => '/^[^\s,.;:?]+(?:\s[^\s,.;:?]+){0,3},\s/u',
];
// Tavan denetimi: ihlal listesi (boşsa uygun)
$idTavan = static function (array $o, int $n, array $sinir): array {
    $ihlal = [];
    foreach ($sinir['adet'] ?? [] as $k => $pay) {
        if ($o['adet'][$k] > $pay * $n) {
            $ihlal[] = "{$k}: {$o['adet'][$k]}/{$n}";
        }
    }
    foreach (['ilk', 'son', 'soru'] as $k) {
        if (isset($sinir[$k]) && $o[$k] > $sinir[$k]) {
            $ihlal[] = $k . ' sözcük/soru payı %' . round(100 * $o[$k]);
        }
    }
    foreach (['medyan', 'p90', 'max'] as $k) {
        if (isset($sinir[$k]) && $o[$k] > $sinir[$k]) {
            $ihlal[] = "uzunluk {$k} {$o[$k]}";
        }
    }
    return $ihlal;
};
$idKisaSinir = ['adet' => ['hesaplayın' => 0.20], 'ilk' => 0.08, 'son' => 0.20, 'soru' => 0.12, 'p90' => 160, 'max' => 180];
$idGirisSinir = ['adet' => ['girin…görün' => 0.05, 'görün.' => 0.10, 'araç cümlesi' => 0.0, 'hesaplanır/bulunur sonu' => 0.30, 'yanıt + liste' => 0.45,
    'tanım açılışı' => 0.20],
    'ilk' => 0.08, 'son' => 0.25, 'medyan' => 250, 'max' => 380];
$eq('tavanlı kalıplar: araç kısa açıklamaları ("…hesaplayın." ≤ %20, aynı son sözcük ≤ %20, aynı ilk sözcük ≤ %8, soru ≤ %12, uzunluk p90 ≤ 160, en çok 180)',
    [count($idKisa) >= 100, $idTavan($idOlc(array_values($idKisa), $idKisaKalip), count($idKisa), $idKisaSinir)], [true, []]);
$eq('tavanlı kalıplar: araç giriş metinleri ("girin…görün" ≤ %5, "görün." sonu ≤ %10, "Araç …" cümlesi yok, "…hesaplanır/bulunur." sonu ≤ %30, yanıt + liste yapısı ≤ %45, "Terim, …" tanım açılışı ≤ %20, aynı son sözcük ≤ %25, aynı ilk sözcük ≤ %8, uzunluk medyan ≤ 250, en çok 380)',
    [count($idGiris) >= 100, $idTavan($idOlc(array_values($idGiris), $idGirisKalip), count($idGiris), $idGirisSinir)], [true, []]);
// Düzenek: eski kalıplı listeyi yakalar, karışık listeyi geçirir
$idEskiKisa = array_merge(array_fill(0, 8, 'Brüt ücreti girin ve net tutarı hesaplayın.'), ['Kıdem tazminatı kimlere ödenir?', 'Matrahtan KDV ayrıştırır.']);
$idKarisik = ['Brüt ücretten net maaş, ay ay.', 'Kaç gün yıllık izin hakkınız var?', 'Matrahı ayırır, KDV ekler.', 'Tevkifatlı faturada alıcının payı.', 'Faizi dönem dönem bulur.'];
$eq('tavanlı kalıplar: denetim düzeneği eski kalıbı yakalar, karışık listeyi geçirir', [
    $idTavan($idOlc($idEskiKisa, $idKisaKalip), count($idEskiKisa), $idKisaSinir) !== [],
    $idTavan($idOlc($idKarisik, $idKisaKalip), count($idKarisik), ['adet' => ['hesaplayın' => 0.20], 'son' => 0.25, 'soru' => 0.25]),
    $idTavan($idOlc(['Tutarı girin; sonucu görün.', 'Araç oranı seçer.'], $idGirisKalip), 2, ['adet' => ['girin…görün' => 0.05, 'araç cümlesi' => 0.0]]),
    (bool) preg_match($idGirisKalip['araç cümlesi'], 'Hesap yapılır; araç sonucu gösterir.'), (bool) preg_match($idGirisKalip['araç cümlesi'], 'Binek araç giderleri.'),
    (bool) preg_match($idGirisKalip['yanıt + liste'], 'Kıdem tazminatı her tam yıl için ödenir. Giriş tarihinden brüt ve net tutar hesaplanır.'),
    (bool) preg_match($idGirisKalip['yanıt + liste'], 'Kıdem tazminatı her tam yıl için ödenir; brüt ve net tutar hesaplanır.'),
    (bool) preg_match($idGirisKalip['hesaplanır/bulunur sonu'], 'Kıdem tazminatı her tam yıl için ödenir; brüt ve net tutar hesaplanır.'),
    (bool) preg_match($idGirisKalip['tanım açılışı'], 'Adat, cari hesaptaki bakiyenin gün sayısıyla çarpımıdır.'),
    (bool) preg_match($idGirisKalip['tanım açılışı'], 'Kıdem tazminatı karşılığı, işletmenin ileride ödeyebileceği tutardır.'),
    (bool) preg_match($idGirisKalip['tanım açılışı'], 'Cari hesaba faiz işletirken faiz adattan hesaplanır: adat, bakiye çarpı gündür.'),
    (bool) preg_match($idGirisKalip['tanım açılışı'], 'Amme alacağı vadesinde ödenmezse gecikme zammı işler; oran değişirse ayrı hesaplanır.'),
], [true, [], ['girin…görün: 1/2', 'araç cümlesi: 1/2'], true, false, true, false, true, true, true, false, false]);

// ---------------------------------------------------------------- Araç içeriğindeki H2 başlıkları (TAVAN)
// Aynı başlık metni birçok araçta tekrar edince sayfalar tek kalıptan çıkmış gibi okunur ve başlık arama sorgusunu taşımaz. Kural: bir
// H2 metni en çok 3 araçta. Eski kalıp başlıkların (iskelet) sayısı bugünkü değerinde tavanlıdır, yalnız azalabilir. "Yasal dayanak…"
// başlığı resmî kaynak bağlantılarının bölüm işaretidir (App\Core\ResmiKaynaklar), sayılmaz. En çok aranan araçlarda (konuya özgü
// başlıklara geçen 0103 listesi) kalıp başlık, kalın etiketli madde ve "-abilirsiniz" ayrıca sınırlıdır.
$idH2Norm = static fn (string $h): string => trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$idH2 = [];
$idIcerik = [];
foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
    $m = require $f;
    if (!isset($m['slug'])) {
        continue;
    }
    $idIcerik[(string) $m['slug']] = (string) ($m['content'] ?? '');
    preg_match_all('#<h2[^>]*>(.*?)</h2>#su', (string) ($m['content'] ?? ''), $mm);
    foreach (array_unique(array_map($idH2Norm, $mm[1])) as $h) {
        $idH2[$h][] = (string) $m['slug'];
    }
}
$idH2Eski = ['Dikkat edilmesi gerekenler' => 79, 'Örnek hesaplama' => 75, 'Formül' => 53, 'Sık yapılan hatalar' => 29, 'Örnek hesaplamalar' => 22,
    'Nasıl hesaplanır?' => 9, 'Formüller' => 4, 'Örnek' => 4, 'Dayanak' => 4];
$idH2Ihlal = [];
foreach ($idH2 as $h => $sluglar) {
    if (!preg_match('/^Yasal dayanak/u', $h) && count($sluglar) > ($idH2Eski[$h] ?? 3)) {
        $idH2Ihlal[] = $h . ': ' . count($sluglar);
    }
}
// Beş çekirdek başlığın (NASIL > FORMÜL > ÖRNEK > DİKKAT > DAYANAK) aynı sırayla tamamını taşıyan araç sayısı
$idCekirdek = static function (string $icerik) use ($idH2Norm): string {
    preg_match_all('#<h2[^>]*>(.*?)</h2>#su', $icerik, $mm);
    $d = [];
    foreach ($mm[1] as $h) {
        $h = mb_strtolower($idH2Norm($h));
        $k = match (true) {
            (bool) preg_match('/nasıl (hesaplan|yapılır)/u', $h) => 'NASIL', (bool) preg_match('/^formül/u', $h) => 'FORMUL',
            (bool) preg_match('/^örnek/u', $h) => 'ORNEK', (bool) preg_match('/^dikkat edilmesi/u', $h) => 'DIKKAT',
            (bool) preg_match('/^(yasal )?dayanak/u', $h) => 'DAYANAK', default => '',
        };
        if ($k !== '' && !in_array($k, $d, true)) {
            $d[] = $k;
        }
    }
    return implode('>', $d);
};
$idDizilim = array_count_values(array_map($idCekirdek, $idIcerik));
$idOncelikli = [];
preg_match_all("/'([a-z0-9-]+)' => \['[a-z0-9]+', '[0-9a-f]{64}'\]/", (string) file_get_contents(ROOT_PATH . '/database/migrations/0103_arac_icerik_basliklari_konuya_ozgu.php'), $mm);
$idOncelikIhlal = [];
foreach ($mm[1] as $slug) {
    $c = $idIcerik[$slug] ?? '';
    $kalip = preg_match_all('#<h2[^>]*>\s*(Formül|Formüller|Örnek|Örnek hesaplamalar?|Dikkat edilmesi gerekenler|Sık yapılan hatalar|Nasıl hesaplanır\?)\s*</h2>#u', $c);
    $li = preg_match_all('#<li>\s*<strong>#u', $c);
    $abil = preg_match_all('/\p{L}+(?:abilirsiniz|ebilirsiniz)\b/u', $idDuz($c));
    if ($kalip > 0 || $li > 3 || $abil > 3) {
        $idOncelikIhlal[] = "{$slug}: kalıp başlık {$kalip}, <li><strong> {$li}, -abilirsiniz {$abil}";
    }
}
$eq('tavanlı kalıplar: araç H2 başlıkları (aynı metin ≤ 3 araç, eski kalıp başlıklar bugünkü sayıda, 5 çekirdek başlıklı aynı dizilim ≤ 24 araç; öncelikli 20 araçta kalıp başlık 0, kalın etiketli madde ≤ 3, "-abilirsiniz" ≤ 3)',
    [$idH2Ihlal, ($idDizilim['NASIL>FORMUL>ORNEK>DIKKAT>DAYANAK'] ?? 0) <= 24, count($mm[1]), $idOncelikIhlal], [[], true, 20, []]);
// Düzenek: tekrar eden yeni başlığı ve öncelikli araçtaki kalıp başlığı yakalar
$eq('tavanlı kalıplar: H2 düzeneği', [
    $idCekirdek("<h2>KDV nasıl hesaplanır?</h2><h2>Formül</h2><h2>Örnek hesaplama</h2><h2>Dikkat edilmesi gerekenler</h2><h2>Yasal dayanak</h2>"),
    $idCekirdek("<h2>KDV nasıl hesaplanır?</h2><h2>KDV dahil ve hariç tutarda formül</h2><h2>Yasal dayanak</h2>"),
    preg_match('/^Yasal dayanak/u', $idH2Norm('<h2>Yasal dayanak ve kaynaklar</h2>')),
], ['NASIL>FORMUL>ORNEK>DIKKAT>DAYANAK', 'NASIL>DAYANAK', 1]);
