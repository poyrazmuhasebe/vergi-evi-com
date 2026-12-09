<?php
declare(strict_types=1);

/**
 * Hava durumuna göre statik arka plan (App\Core\Hava: Durum, OpenMeteo, ArkaPlan; partials/arka-plan.php, assets/css/arka-plan.css).
 *  - WMO kodu → kategori, gündüz/gece yerel hesap, sağlayıcı yanıtının çözümü.
 *  - Saklanan durum: 1 saatlik yenileme, 6 saatte "notr"a düşme, kilit, ağ hatasında son iyi durumu koruma. Gerçek ağ yok: sahte sağlayıcı.
 *  - Sayfa: kapalıyken hiçbir iz yok; açıkken <html data-hava data-vakit>, yalnız gereken katmanlar, betik ve style niteliği yok; CSP aynı.
 *  - Animasyon ve eski hareketli sürüm/kütüphane kalıntısı yok.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;
use App\Core\Hava\ArkaPlan;
use App\Core\Hava\Durum;
use App\Core\Hava\OpenMeteo;
use App\Core\Hava\Saglayici;
use App\Core\Media;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Core\Tools;

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$apRender = static function (string $uri): string {
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['QUERY_STRING'] = '';
    $keep = $_GET;
    $_GET = [];
    $problems = [];
    set_error_handler(static function (int $no, string $msg) use (&$problems): bool {
        if (!str_contains($msg, 'header') && !str_contains($msg, 'response code')) {
            $problems[] = $msg;
        }
        return true;
    });
    ob_start();
    try {
        if ($uri === '/') {
            (new App\Controllers\HomeController())->index(new Request());
        } else {
            (new App\Controllers\ToolController())->show(new Request(), Tools::bySlug(substr($uri, strlen('/araclar/'))) ?? []);
        }
    } catch (Throwable $e) {
        $problems[] = $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $problems ? 'HATA: ' . implode(' | ', $problems) : $html;
};
$apIz = static function (string $html): array {
    $iz = [];
    foreach (['data-hava=', 'data-vakit=', 'class="arka-plan"', 'css/arka-plan.css', 'img/arka-plan/', '--ap-m-'] as $s) {
        if (str_contains($html, $s)) {
            $iz[] = $s;
        }
    }
    return $iz;
};
/** Sahte sağlayıcı: sıradaki yanıtı döndürür, çağrıları sayar (gerçek ağ isteği yok). */
$apSahte = new class implements Saglayici {
    public ?int $yanit = null;
    public int $cagri = 0;
    public function kod(): ?int
    {
        $this->cagri++;
        return $this->yanit;
    }
};
$apSlug = 'kidem-tazminati-hesaplama';
$apCspBeklenen = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self'; "
    . "connect-src 'self'; frame-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";
$apDb = Database::instance();
$apAyarlar = ['arka_plan', 'arka_plan_hava', 'arka_plan_vakit'];
$apOnceki = array_map(static fn ($k) => (string) $apDb->value('SELECT svalue FROM settings WHERE skey = ?', [$k]), $apAyarlar);
$apDosya = Durum::dosya();
$apTemizle = static function () use ($apDosya): void {
    if (is_dir($apDosya)) {
        @chmod($apDosya, 0775);
        @rmdir($apDosya);
    }
    @unlink($apDosya);
    @unlink(dirname($apDosya) . '/.kilit');
    @chmod(dirname($apDosya), 0775);
};
$apTemizle();

// --- Ayar satırları (migration 0104 = seed), stype genişliği, media kayıtları ve SVG'ler
$apSatir = $apDb->fetchAll("SELECT skey, default_value, stype, sgroup FROM settings WHERE skey IN ('arka_plan', 'arka_plan_hava', 'arka_plan_vakit') ORDER BY sort_order");
$eq('arka plan: ayarlar ve varsayılanlar', array_map(static fn ($r) => [$r['skey'], $r['default_value'], $r['stype'], $r['sgroup']], $apSatir), [
    ['arka_plan', 'tum', 'select:yok,ana,tum', 'tasarim'],
    ['arka_plan_hava', 'otomatik', 'select:otomatik,acik,parcali,kapali,sis,yagmur,kar,firtina,notr', 'tasarim'],
    ['arka_plan_vakit', 'otomatik', 'select:otomatik,gunduz,gece', 'tasarim'],
]);
$eq('arka plan: önizleme seçenekleri kategorilerle aynı', explode(',', substr((string) $apSatir[1]['stype'], 7)), ['otomatik', ...Durum::KATEGORILER, 'notr']);
// Hava verisinin lisansı (CC BY 4.0) atıf ister: Editoryal İlkeler'de kaynak ve lisans bağlantısı bulunmalı.
$apEditoryal = (string) $apDb->value("SELECT content FROM pages WHERE slug = 'editoryal-ilkeler' AND section = ''");
$eq('arka plan: Open-Meteo atfı editoryal ilkelerde', [
    str_contains($apEditoryal, '<h2>Dış veri kaynakları</h2>'),
    str_contains($apEditoryal, 'href="https://open-meteo.com/"'),
    str_contains($apEditoryal, 'creativecommons.org/licenses/by/4.0'),
], [true, true, true]);
if ($apDb->driver() !== 'sqlite') {
    $eq('arka plan: settings.stype 255 karakter', (string) ($apDb->fetchAll("SHOW COLUMNS FROM settings LIKE 'stype'")[0]['Type'] ?? ''), 'varchar(255)');
}
$eq('arka plan: sekiz katman media kaydı ve dosyası', array_map(static fn ($k, $key) => [$key, (string) (Media::find($key)['default_path'] ?? ''),
    is_file(ROOT_PATH . '/assets/img/arka-plan/' . $k . '.svg')], array_keys(ArkaPlan::GORSELLER), ArkaPlan::GORSELLER),
    array_map(static fn ($k, $key) => [$key, 'assets/img/arka-plan/' . $k . '.svg', true], array_keys(ArkaPlan::GORSELLER), ArkaPlan::GORSELLER));
$eq('arka plan: SVG\'ler kendi içinde (betik, olay, bağlantı yok)', array_values(array_filter(array_keys(ArkaPlan::GORSELLER), static function (string $k): bool {
    $svg = (string) file_get_contents(ROOT_PATH . '/assets/img/arka-plan/' . $k . '.svg');
    return (bool) preg_match('/<script|\son[a-z]+=|href=|url\(/i', $svg) || substr_count($svg, 'http') !== 1;
})), []);

// --- WMO eşlemesi ve sağlayıcı yanıtı
$apKodlar = [0 => 'acik', 1 => 'acik', 2 => 'parcali', 3 => 'kapali', 45 => 'sis', 48 => 'sis', 51 => 'yagmur', 61 => 'yagmur', 67 => 'yagmur',
    80 => 'yagmur', 82 => 'yagmur', 71 => 'kar', 77 => 'kar', 85 => 'kar', 86 => 'kar', 95 => 'firtina', 96 => 'firtina', 99 => 'firtina',
    4 => 'notr', 44 => 'notr', 50 => 'notr', 68 => 'notr', 70 => 'notr', 78 => 'notr', 83 => 'notr', 84 => 'notr', 87 => 'notr', 94 => 'notr'];
$eq('arka plan: WMO kodu → kategori', array_map(static fn ($k) => Durum::kategori($k), array_keys($apKodlar)), array_values($apKodlar));
$eq('arka plan: kod yoksa notr', Durum::kategori(null), 'notr');
$eq('arka plan: Open-Meteo yanıtı çözülür, bozuk/aralık dışı reddedilir', [
    OpenMeteo::coz('{"current":{"time":"2026-12-09T08:30","interval":900,"weather_code":61}}'),
    OpenMeteo::coz('{"current":{"weather_code":3.0}}'), OpenMeteo::coz('{"current":{"weather_code":3.5}}'),
    OpenMeteo::coz('{"current":{"weather_code":120}}'), OpenMeteo::coz('{"current":{}}'), OpenMeteo::coz('<html>'), OpenMeteo::coz(''),
    OpenMeteo::coz('{"current":{"weather_code":"61"}}'),
], [61, 3, null, null, null, null, null, null]);

// --- Gündüz/gece: yerel gün doğumu/batımı (İstanbul)
$apTs = static fn (string $t): int => (new DateTimeImmutable($t, new DateTimeZone('Europe/Istanbul')))->getTimestamp();
$eq('arka plan: vakit yerel hesap (gün doğumu/batımı)', array_map(static fn ($t) => Durum::vakit($apTs($t)),
    ['2026-12-09 12:00', '2026-12-09 08:00', '2026-12-09 08:30', '2026-12-09 17:30', '2026-12-09 17:45', '2026-06-21 05:45', '2026-06-21 20:45', '2026-12-09 00:30']),
    ['gunduz', 'gece', 'gunduz', 'gunduz', 'gece', 'gunduz', 'gece', 'gece']);

// --- Saklanan durum: veri yok → notr; başarılı yenileme; 1 saat; 6 saat; ağ hatası; kilit; bozuk dosya
$t0 = $apTs('2026-12-09 12:00');
$eq('arka plan durum: dosya yokken notr ve yenileme gerekli', [Durum::hava($t0), Durum::yenilemeGerekli($t0)], ['notr', true]);
$apSahte->yanit = 61;
$eq('arka plan durum: başarılı yenileme yazılır', [Durum::yenile($apSahte, $t0), Durum::oku(), Durum::hava($t0), $apSahte->cagri],
    [true, ['kod' => 61, 'alindi' => $t0, 'denendi' => $t0], 'yagmur', 1]);
$eq('arka plan durum: 1 saat dolmadan yeniden sorulmaz', [Durum::yenilemeGerekli($t0 + 3599), Durum::yenile($apSahte, $t0 + 3599), $apSahte->cagri,
    Durum::yenilemeGerekli($t0 + 3600)], [false, null, 1, true]);
$eq('arka plan durum: 6 saatten eski veri notr', [Durum::hava($t0 + 6 * 3600), Durum::hava($t0 + 6 * 3600 + 1)], ['yagmur', 'notr']);
$apSahte->yanit = null;
$eq('arka plan durum: ağ hatasında son iyi durum korunur, deneme anı yazılır', [Durum::yenile($apSahte, $t0 + 3600), Durum::oku(),
    Durum::hava($t0 + 3600), Durum::yenilemeGerekli($t0 + 7199), Durum::yenilemeGerekli($t0 + 7200)],
    [false, ['kod' => 61, 'alindi' => $t0, 'denendi' => $t0 + 3600], 'yagmur', false, true]);
$apKilit = fopen(dirname($apDosya) . '/.kilit', 'c');
flock($apKilit, LOCK_EX);
$apSahte->yanit = 0;
$apCagri = $apSahte->cagri;
$eq('arka plan durum: kilit başka işçideyken istek atılmaz', [Durum::yenile($apSahte, $t0 + 9000), $apSahte->cagri - $apCagri, Durum::oku()['kod']], [null, 0, 61]);
flock($apKilit, LOCK_UN);
fclose($apKilit);
$eq('arka plan durum: kilit bırakılınca yenilenir', [Durum::yenile($apSahte, $t0 + 9000), Durum::hava($t0 + 9000)], [true, 'acik']);
file_put_contents($apDosya, '{bozuk');
$eq('arka plan durum: bozuk dosyada notr, yenileme gerekli', [Durum::hava($t0), Durum::yenilemeGerekli($t0 + 9000 + 3600)], ['notr', true]);
$apTemizle();

// --- Yazılamayan durum dosyası: sağlayıcıya her istekte değil, en çok saatte bir gidilir
// Dosyanın yerinde klasör var: geçici dosya yazılır ama rename başarısız olur (root için de)
mkdir($apDosya, 0775, true);
$apSahte->yanit = 3;
$apCagri = $apSahte->cagri;
$apSonuc = [];
foreach ([0, 1, 60, 1800, 3599] as $apSn) {
    $apSonuc[] = Durum::yenile($apSahte, $t0 + $apSn);
}
$eq('arka plan durum: yazım başarısızken bir saat içinde tek istek', [$apSahte->cagri - $apCagri, $apSonuc, Durum::yenilemeGerekli($t0 + 3599),
    Durum::yenilemeGerekli($t0 + 3600), Durum::hava($t0)], [1, [true, null, null, null, null], false, true, 'notr']);
$eq('arka plan durum: yazım başarısızken bir saat sonra yeniden tek istek', [Durum::yenile($apSahte, $t0 + 3600), Durum::yenile($apSahte, $t0 + 3700),
    $apSahte->cagri - $apCagri], [true, null, 2]);
$eq('arka plan durum: başarısız yazımda geçici dosya kalmaz', glob(dirname($apDosya) . '/*.tmp') ?: [], []);
$apTemizle();
// Klasör yazılamıyorsa istek hiç atılmaz (root izinleri aştığından yalnız root olmayan kullanıcıda sınanabilir)
if (function_exists('posix_geteuid') && posix_geteuid() !== 0) {
    @mkdir(dirname($apDosya), 0775, true);
    chmod(dirname($apDosya), 0555);
    $apCagri = $apSahte->cagri;
    $eq('arka plan durum: klasör yazılamıyorsa istek atılmaz', [Durum::yenilemeGerekli($t0), Durum::yenile($apSahte, $t0), $apSahte->cagri - $apCagri],
        [false, null, 0]);
    $apTemizle();
}

// --- Katmanlar
$eq('arka plan: katmanlar (gündüz güneş, gece ay+yıldız, notr boş)', [ArkaPlan::katmanlar('acik', 'gunduz'), ArkaPlan::katmanlar('acik', 'gece'),
    ArkaPlan::katmanlar('firtina', 'gece'), ArkaPlan::katmanlar('notr', 'gunduz')],
    [['gunes'], ['yildiz', 'ay'], ['yagmur', 'simsek', 'bulut b1', 'bulut b2', 'bulut b3'], []]);

// --- Sayfa: kapalı → iz yok
Settings::set('arka_plan', 'yok');
$eq('arka plan kapalı: ana ve araç sayfasında iz yok', [$apIz($apRender('/')), $apIz($apRender('/araclar/' . $apSlug))], [[], []]);
$eq('arka plan kapalı: CSP aynı', Response::csp("'self'"), $apCspBeklenen);

// --- Tüm site, önizleme ayarıyla: <html> nitelikleri, yalnız gereken katmanlar, betik/style niteliği yok, kanca altbilgiden sonra
Settings::set('arka_plan', 'tum');
Settings::set('arka_plan_hava', 'yagmur');
Settings::set('arka_plan_vakit', 'gece');
$apHtml = $apRender('/araclar/' . $apSlug);
$eq('arka plan tum: <html> niteliği', (bool) preg_match('/<html lang="tr" data-hava="yagmur" data-vakit="gece">/', $apHtml), true);
$eq('arka plan tum: yalnız gereken katmanlar', (string) (preg_match('#<div class="arka-plan" aria-hidden="true">(.*?)</div>#', $apHtml, $apM) ? $apM[1] : ''),
    '<span class="ap-yagmur"><i></i></span><span class="ap-bulut ap-b1"><i></i></span><span class="ap-bulut ap-b2"><i></i></span>');
$eq('arka plan tum: betik yok, gövdede style niteliği ve bloğu yok, stil altbilgiden sonra', [
    (bool) preg_match('#<script[^>]*arka-plan#', $apHtml), (bool) preg_match('/\sstyle="/i', (string) strstr($apHtml, '</footer>')),
    str_contains($apHtml, '--ap-m-'), strpos($apHtml, 'css/arka-plan.css') > strpos($apHtml, '</footer>')], [false, false, false, true]);
$eq('arka plan tum: CSP aynı', Response::csp("'self'"), $apCspBeklenen);
// Otomatik: kaydedilmiş durum okunur (testte yenileme planlanmaz); veri yoksa notr
Settings::set('arka_plan_hava', 'otomatik');
Settings::set('arka_plan_vakit', 'gunduz');
$eq('arka plan otomatik: veri yokken notr, katman yok', [(bool) preg_match('/<html lang="tr" data-hava="notr" data-vakit="gunduz">/', $apHtml = $apRender('/')),
    str_contains($apHtml, '<div class="arka-plan" aria-hidden="true"></div>'), is_file($apDosya)], [true, true, false]);
$apSahte->yanit = 71;
Durum::yenile($apSahte, time());
$eq('arka plan otomatik: kaydedilmiş hava (kar) sayfaya yansır', str_contains($apRender('/'), 'data-hava="kar"'), true);
$apTemizle();
// Panelden değiştirilen görsel: tek <style> bloğunda CSS değişkeni
$apDb->update('media', ['file_path' => 'assets/img/arka-plan/sis.svg'], 'mkey = :k', ['k' => 'arka-plan-bulut']);
Media::flush();
Settings::set('arka_plan_hava', 'kapali');
$eq('arka plan: panelden değişen görsel --ap-m-bulut ile', str_contains($apRender('/'), '<style>.arka-plan{--ap-m-bulut:url("' . Media::url('arka-plan-bulut') . '");}</style>'), true);
$apDb->update('media', ['file_path' => ''], 'mkey = :k', ['k' => 'arka-plan-bulut']);
Media::flush();
// Yalnız ana sayfa
Settings::set('arka_plan', 'ana');
$eq('arka plan ana: ana sayfada var, araç sayfasında yok', [str_contains($apRender('/'), 'data-hava="kapali"'), $apIz($apRender('/araclar/' . $apSlug))], [true, []]);
foreach ($apAyarlar as $i => $k) {
    Settings::set($k, $apOnceki[$i] !== '' ? $apOnceki[$i] : ['yok', 'otomatik', 'otomatik'][$i]);
}

// --- CSS: statik (animasyon/geçiş yok), varsayılan maske yolları media kaydıyla aynı, iki tema seçicisi, baskıda gizli
$apCss = (string) file_get_contents(ROOT_PATH . '/assets/css/arka-plan.css');
$eq('arka plan css: animasyon ve geçiş yok', (bool) preg_match('/@keyframes|animation|transition|will-change/i', $apCss), false);
$eq('arka plan css: varsayılan maske yolları', array_values(array_filter(array_keys(ArkaPlan::GORSELLER),
    static fn ($k) => !str_contains($apCss, 'var(--ap-m-' . $k . ',url(../img/arka-plan/' . $k . '.svg))'))), []);
$eq('arka plan css: koyu tema iki seçiciyle, baskıda ve yüksek kontrastta gizli', [
    str_contains($apCss, ':root[data-theme="dark"] .arka-plan{'), str_contains($apCss, ':root:not([data-theme="light"]) .arka-plan{'),
    str_contains($apCss, '@media print{.arka-plan{display:none!important}}'), str_contains($apCss, '@media (forced-colors:active){.arka-plan{display:none}}'),
], [true, true, true, true]);

// --- Sağlayıcı isteği: sitenin adı/alan adı yok, kısa zaman aşımı, yalnız koordinat
$apKaynak = (string) file_get_contents(APP_PATH . '/core/hava/OpenMeteo.php');
$eq('arka plan: Open-Meteo isteğinde site kimliği yok, zaman aşımı ≤ 3 sn', [
    (bool) preg_match('/vergi|vergievi|@|mailto/i', (string) preg_replace('#/\*.*?\*/#s', '', $apKaynak)),
    str_contains($apKaynak, "CURLOPT_USERAGENT => 'hava-istemcisi/1.0'"), str_contains($apKaynak, 'private const ZAMAN_ASIMI = 3;'),
    str_contains($apKaynak, "'https://api.open-meteo.com/v1/forecast?latitude=41.01&longitude=28.98&current=weather_code&timezone=Europe%2FIstanbul'"),
], [false, true, true, true]);

// --- Eski hareketli sürüm ve kütüphane kalıntısı yok
$eq('arka plan: Vanta/three, betik ve durdurma düğmesi kalıntısı yok', [is_dir(ROOT_PATH . '/assets/vendor'), is_file(ROOT_PATH . '/assets/js/arka-plan.js'),
    (bool) preg_match('/vanta|three\.min|arka-plan-dugme|prefers-reduced-motion/i', $apCss . (string) file_get_contents(APP_PATH . '/views/partials/arka-plan.php')),
    stripos((string) file_get_contents(ROOT_PATH . '/docs/MIMARI_VE_VERITABANI.md'), 'vanta') !== false], [false, false, false, false]);
