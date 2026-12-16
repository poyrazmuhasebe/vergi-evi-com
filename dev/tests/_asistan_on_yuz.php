<?php
declare(strict_types=1);

/**
 * "Site Adı Yardım" ön yüzü: partials/asistan.php (asistan_aktif açık/kapalı, WhatsApp açık/kapalı, JS'siz bağlantı),
 * düzen yerleşimi, CSP (satır içi betik/olay/stil yok), asistan.js güvenlik kuralları (innerHTML/eval yok, yalnız site içi ve wa.me
 * bağlantısı), site.js yükleyicisi ve CSS kuralları (düğme ölçüleri, 380 × 560 pencere, telefon tam ekran, 44 px dokunma hedefleri,
 * gradyan ve sabit renk yok). Tarayıcı akışı: Playwright ile ayrıca denetlenir. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Request;
use App\Core\Settings;

$aoKeepGet = $_GET;
$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$aoEmbed = new ReflectionProperty(App\Core\Embed::class, 'active');
$aoRender = static function (string $uri, callable $fn) use ($aoEmbed): string {
    $_SERVER['REQUEST_URI'] = $uri;
    set_error_handler(static fn () => true);
    ob_start();
    try {
        $fn();
    } catch (Throwable) {
        // yönlendirme/çıkış istisnaları: üretilen çıktı yine denetlenir
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $aoEmbed->setValue(null, false);
    }
    return $html;
};
$aoProp = new ReflectionProperty(Settings::class, 'cache');
$aoKeep = $aoProp->getValue();
$aoAyar = ['asistan_aktif' => '1', 'whatsapp_aktif' => '1', 'whatsapp_numara' => '905990000001', 'whatsapp_mesaj' => '', 'asistan_baslik' => ''];
$aoWith = static function (array $over, string $uri, callable $fn) use ($aoProp, $aoKeep, $aoRender, $aoAyar): string {
    $aoProp->setValue(null, array_merge($aoKeep ?? Settings::all(), $aoAyar, $over));
    $h = $aoRender($uri, $fn);
    $aoProp->setValue(null, $aoKeep);
    return $h;
};
$aoAna = static fn () => (new App\Controllers\HomeController())->index(new Request());
$aoArac = static fn () => (new App\Controllers\ToolController())->showBySlug(new Request(), 'kdv-hesaplama');
$aoDugme = static fn (string $h): ?string => preg_match('#<(a|button) class="as-dugme"[^>]*>#', $h, $m) ? $m[0] : null;

// --- Asistan kapalı: eski WhatsApp düğmesi, asistan düğmesi yok
$aoH = $aoWith(['asistan_aktif' => '0'], '/', $aoAna);
$eq('asistan ön yüz: kapalıyken WhatsApp düğmesi basılır', [strlen($aoH) > 500, substr_count($aoH, 'class="wa-float"'), str_contains($aoH, 'as-dugme'), str_contains($aoH, 'data-asistan')],
    [true, 1, false, false]);
$aoH = $aoWith(['asistan_aktif' => ''], '/', $aoAna);
$eq('asistan ön yüz: ayar yoksa (boş) WhatsApp düğmesi', [str_contains($aoH, 'class="wa-float"'), str_contains($aoH, 'as-dugme')], [true, false]);

// --- Asistan açık, WhatsApp açık: JS'siz çalışan wa.me bağlantısı + uç adresleri
foreach (['ana sayfa' => ['/', $aoAna], 'araç sayfası' => ['/araclar/kdv-hesaplama', $aoArac]] as $aoAd => [$aoUri, $aoFn]) {
    $aoH = $aoWith([], $aoUri, $aoFn);
    $aoD = (string) $aoDugme($aoH);
    $eq('asistan ön yüz: ' . $aoAd . ' JS\'siz WhatsApp bağlantısı', [
        substr_count($aoH, 'class="as-dugme"'), str_contains($aoH, 'class="wa-float"'),
        str_starts_with($aoD, '<a class="as-dugme" href="https://wa.me/905990000001" target="_blank" rel="noopener noreferrer"'),
        str_contains($aoD, 'aria-label="' . e('Site Adı Yardım (WhatsApp yeni sekmede açılır)') . '"'),
        str_contains($aoD, ' hidden'),
    ], [1, false, true, true, false]);
    $eq('asistan ön yüz: ' . $aoAd . ' uç ve dosya adresleri data-*', [
        str_contains($aoD, 'data-veri="' . e(path('/asistan/veri')) . '"'), str_contains($aoD, 'data-sor="' . e(path('/asistan/sor')) . '"'),
        str_contains($aoD, 'data-olay="' . e(path('/asistan/olay')) . '"'), str_contains($aoD, 'data-js="' . e(asset('js/asistan.js')) . '"'),
        str_contains($aoD, 'data-css="' . e(asset('css/asistan.css')) . '"'), str_contains($aoD, 'data-baslik="' . e('Site Adı Yardım') . '"'),
    ], [true, true, true, true, true, true]);
    // Pencere dosyaları sayfayla yüklenmez (yalnız ilk tıklamada)
    $eq('asistan ön yüz: ' . $aoAd . ' asistan.js/.css sayfada yüklenmez', [
        (bool) preg_match('#<script[^>]+src="[^"]*asistan\.js#', $aoH), (bool) preg_match('#<link[^>]+href="[^"]*asistan\.css#', $aoH),
    ], [false, false]);
}
$aoH = $aoWith([], '/', $aoAna);
$eq('asistan ön yüz: simge aria-hidden, görünür "Yardım", düğme alt bilgiden önce', [
    (bool) preg_match('#class="as-dugme"[^>]*><svg class="as-ico"[^>]*aria-hidden="true" focusable="false"#', $aoH),
    str_contains($aoH, '<span class="as-dugme-yazi" aria-hidden="true">Yardım</span>'),
    strpos($aoH, 'class="as-dugme"') < strpos($aoH, '<footer class="site-footer"'),
    strpos($aoH, '</main>') < strpos($aoH, 'class="as-dugme"'),
], [true, true, true, true]);
$aoH = $aoWith(['whatsapp_mesaj' => 'Merhaba & "soru"'], '/', $aoAna);
$eq('asistan ön yüz: JS\'siz bağlantıda hazır WhatsApp mesajı korunur', str_contains((string) $aoDugme($aoH), 'href="https://wa.me/905990000001?text=' . rawurlencode('Merhaba & "soru"') . '"'), true);
$aoH = $aoWith(['asistan_baslik' => 'Yardım <b>"x"</b>'], '/', $aoAna);
$eq('asistan ön yüz: başlık ayarı kaçışlı', [str_contains($aoH, 'data-baslik="Yardım &lt;b&gt;&quot;x&quot;&lt;/b&gt;"'), str_contains($aoH, '<b>"x"</b>')], [true, false]);

// --- Asistan açık, WhatsApp kapalı ya da numara geçersiz: JS'siz işe yaramayan düğme gizli <button>
foreach (['WhatsApp kapalı' => ['whatsapp_aktif' => '0'], 'numara geçersiz' => ['whatsapp_numara' => '05990000001']] as $aoAd => $aoOver) {
    $aoD = (string) $aoDugme($aoWith($aoOver, '/', $aoAna));
    $eq('asistan ön yüz: ' . $aoAd . ' → gizli düğme, wa.me yok', [
        str_starts_with($aoD, '<button class="as-dugme" type="button"'), str_contains($aoD, ' hidden'), str_contains($aoD, 'wa.me'), str_contains($aoD, 'href='),
        str_contains($aoD, 'data-veri="'), str_contains($aoD, 'aria-label="' . e('Site Adı Yardım') . '"'),
    ], [true, true, false, false, true, true]);
}

// --- Gömme ve yönetim düzenlerinde yok
$aoH = $aoWith([], '/gom/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->embed(new Request(), 'kdv-hesaplama'));
$eq('asistan ön yüz: gömme sayfasında yok', [strlen($aoH) > 500, str_contains($aoH, 'as-dugme'), str_contains($aoH, 'data-asistan')], [true, false, false]);
$aoH = $aoWith([], '/yonetim/giris', static function (): void { echo App\Core\View::render('admin/login', ['error' => null]); });
$eq('asistan ön yüz: yönetim girişinde yok', [strlen($aoH) > 500, str_contains($aoH, 'as-dugme')], [true, false]);
$_GET = $aoKeepGet;

$aoOku = static fn (string $f): string => (string) file_get_contents(ROOT_PATH . '/' . $f);
$aoMain = $aoOku('app/views/layouts/main.php');
$aoPartial = $aoOku('app/views/partials/asistan.php');
$eq('asistan ön yüz: düzende WhatsApp yerine asistan parçası', [
    substr_count($aoMain, "insert('partials/asistan')"), str_contains($aoMain, "partials/whatsapp"),
    str_contains($aoPartial, "insert('partials/whatsapp')"),
    str_contains($aoOku('app/views/layouts/embed.php'), 'asistan'), str_contains($aoOku('app/views/layouts/admin.php'), 'asistan'),
], [1, false, true, false, false]);

// --- CSP: parçada satır içi betik, olay niteliği, stil niteliği yok
$eq('asistan ön yüz: parça CSP uyumlu', [
    (bool) preg_match('/<script\b/i', $aoPartial), (bool) preg_match('/\son[a-z]+\s*=/i', $aoPartial), (bool) preg_match('/\sstyle\s*=/i', $aoPartial),
], [false, false, false]);

// --- asistan.js: güvenli DOM, yalnız site içi/wa.me bağlantısı, erişilebilirlik ve durum kuralları
$aoJs = $aoOku('assets/js/asistan.js');
$aoKod = (string) preg_replace(['#/\*.*?\*/#s', '#(?<![:\'"])//[^\n]*#'], '', $aoJs);   // yorumlar çıkarılır
$eq('asistan ön yüz: JS\'de HTML enjeksiyonu ve eval yok', [
    (bool) preg_match('/\binnerHTML\b|\bouterHTML\b|insertAdjacentHTML|document\.write|\beval\s*\(|new Function\s*\(|setTimeout\s*\(\s*[\'"`]/', $aoKod),
    substr_count($aoKod, 'textContent') + substr_count($aoKod, "el('") >= 10,
], [false, true]);
$eq('asistan ön yüz: bağlantı süzgeci (site içi yol, wa.me)', [
    str_contains($aoKod, "/^\\/(?!\\/)/.test(h)"), str_contains($aoKod, 'new URL(h, location.origin).origin === location.origin'),
    str_contains($aoKod, "/^https:\\/\\/wa\\.me\\/\\d{8,15}$/"), str_contains($aoKod, "x.rel = 'noopener noreferrer'"),
    (bool) preg_match('/location\.(href|assign)\s*[=(]/', $aoKod),
], [true, true, true, true, false]);
$eq('asistan ön yüz: pencere erişilebilirliği', [
    str_contains($aoKod, "setAttribute('role', 'dialog')"), str_contains($aoKod, "setAttribute('aria-labelledby', 'as-baslik')"),
    str_contains($aoKod, "setAttribute('aria-modal', 'true')"), str_contains($aoKod, "setAttribute('role', 'log')"),
    str_contains($aoKod, "setAttribute('aria-live', 'polite')"), str_contains($aoKod, "e.key === 'Escape'"), str_contains($aoKod, "e.key !== 'Tab'"),
    str_contains($aoKod, 'dugme.focus()'), str_contains($aoKod, "matchMedia('(max-width:640px)')"),
], [true, true, true, true, true, true, true, true, true]);
$eq('asistan ön yüz: durum ve davranış kuralları', [
    str_contains($aoKod, 'sessionStorage'), str_contains($aoKod, 'const EN_COK = 30;'), str_contains($aoKod, 'giris.maxLength = 120;'),
    str_contains($aoKod, "prefers-reduced-motion: reduce"), str_contains($aoKod, '300 + Math.floor(Math.random() * 400)'),
    str_contains($aoKod, 'r.status === 429'), str_contains($aoKod, 'keepalive: true'), str_contains($aoKod, "Hazır yanıtlarla çalışır; WhatsApp\\'tan da yazabilirsiniz."),
    str_contains($aoKod, "join(' → ')"), str_contains($aoKod, 'visualViewport'), str_contains($aoKod, 'localStorage'),
], [true, true, true, true, true, true, true, true, true, true, false]);

// --- site.js yükleyicisi: yalnız tıklamada (ya da önceki sayfada açık bırakıldıysa) yükler, değiştirici tuşlu tık bağlantı olarak kalır
$aoSite = $aoOku('assets/js/site.js');
$eq('asistan ön yüz: site.js yükleyicisi', [
    str_contains($aoSite, "document.querySelector('[data-asistan]')"), str_contains($aoSite, "e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey"),
    str_contains($aoSite, "dosya('script', { src: asd.dataset.js"), str_contains($aoSite, "dosya('link', { rel: 'stylesheet', href: asd.dataset.css })"),
    str_contains($aoSite, "asd.hidden = false;"), str_contains($aoSite, "setAttribute('aria-haspopup', 'dialog')"),
    str_contains($aoSite, "querySelector('.wa-float,.as-dugme')"), str_contains($aoSite, "getElementById('as-pencere')"),
], [true, true, true, true, true, true, true, true]);
// Yardım düğmesi kaydırmada ve altında tıklanabilir öğe varken gizlenmez (yalnız alana yazarken); eski WhatsApp düğmesi eskisi gibi
$eq('asistan ön yüz: yardım düğmesi her zaman görünür, WhatsApp düğmesi eski davranışta', [
    str_contains($aoSite, "const hepGorunur = wa.classList.contains('as-dugme');"),
    str_contains($aoSite, "set(isField(document.activeElement) || (!hepGorunur && (down || covers())));"),
    str_contains($aoSite, "set(!hepGorunur && (down || covers()))"), str_contains($aoSite, "set(isField(document.activeElement) || down || covers());"),
    str_contains($aoOku('assets/js/asistan.js'), "fetch(uc.sor, { method: 'POST', body: new URLSearchParams("),
], [true, true, true, false, true]);
$eq('asistan ön yüz: layout\'ta asistan.js/.css doğrudan yüklenmez', [str_contains($aoMain, 'asistan.js'), str_contains($aoMain, 'asistan.css')], [false, false]);

// --- CSS: düğme (main.css) ve pencere (asistan.css)
$aoCss = (string) preg_replace('#/\*.*?\*/#s', '', $aoOku('assets/css/main.css'));
$aoPcss = (string) preg_replace('#/\*.*?\*/#s', '', $aoOku('assets/css/asistan.css'));
$aoKural = static function (string $css, string $sec): string {
    preg_match_all('/(?:^|[}\s])' . preg_quote($sec, '/') . '\{([^}]*)\}/', $css, $m);
    return implode(';', $m[1]);
};
$aoDug = $aoKural($aoCss, '.as-dugme');
$eq('asistan ön yüz: düğme konumu ve ölçüsü (.wa-float ile aynı yer)', [
    str_contains($aoDug, 'position:fixed'), str_contains($aoDug, 'z-index:30'), str_contains($aoDug, 'height:56px'), str_contains($aoDug, 'min-width:56px'),
    str_contains($aoDug, 'env(safe-area-inset-bottom'), str_contains($aoDug, 'background:var(--color-primary)'), str_contains($aoDug, 'color:var(--color-on-primary)'),
], [true, true, true, true, true, true, true]);
$eq('asistan ön yüz: telefonda yalnız simge, masaüstünde yazı; 320 px\'te 48 px', [
    str_contains($aoKural($aoCss, '.as-dugme-yazi'), 'display:none'),
    (bool) preg_match('/@media \(min-width:768px\)\{\s*\.as-dugme\{[^}]*\}\s*\.as-dugme-yazi\{display:inline\}/', $aoCss),
    (bool) preg_match('/@media \(max-width:359\.98px\)\{\s*\.as-dugme\{[^}]*height:48px;min-width:48px\}/', $aoCss),
    str_contains($aoCss, '.as-dugme:focus-visible{outline:3px solid var(--color-focus)'),
    str_contains($aoCss, '.as-dugme.is-hidden{'), str_contains($aoCss, '@media print{.as-dugme{display:none!important}}'),
], [true, true, true, true, true, true]);
$aoPen = $aoKural($aoPcss, '.as-pencere');
$eq('asistan ön yüz: pencere masaüstü 380 × 560, telefonda tam ekran', [
    str_contains($aoPen, 'width:380px'), str_contains($aoPen, 'height:560px'), str_contains($aoPen, 'max-height:calc(100dvh - 32px)'),
    (bool) preg_match('/@media \(max-width:640px\)\{\s*\.as-pencere\{[^}]*height:var\(--as-vv-h,100dvh\)/', $aoPcss),
    substr_count($aoPcss, 'env(safe-area-inset-') >= 6, str_contains($aoPcss, 'html.as-kipli{overflow:hidden'),
], [true, true, true, true, true, true]);
$aoHedef = [];
foreach (['.as-cip', '.as-gonder', '.as-giris'] as $aoS) {
    $aoHedef[] = str_contains($aoKural($aoPcss, $aoS), 'min-height:44px');
}
$eq('asistan ön yüz: dokunma hedefleri ≥ 44 px', [$aoHedef, str_contains($aoPcss, '.as-yeni,.as-kapat{display:inline-flex;align-items:center;justify-content:center;min-height:44px;min-width:44px')],
    [[true, true, true], true]);
$eq('asistan ön yüz: odak halkası, hareket azaltma, giriş 16 px (iOS yakınlaştırmaz)', [
    substr_count($aoPcss, ':focus-visible{outline:2px solid var(--color-focus)') >= 4, str_contains($aoPcss, '@media (prefers-reduced-motion:reduce)'),
    str_contains($aoKural($aoPcss, '.as-giris'), 'font-size:16px'),
], [true, true, true]);
// Tek istisna WhatsApp marka yeşili: yalnız --as-wa-* değişken tanımlarında sabit renk olabilir
$aoPcssWasiz = (string) preg_replace('/--as-wa-[a-z-]+:#[0-9a-f]{3,8}\b/i', '', $aoPcss);
$eq('asistan ön yüz: gradyan ve sabit renk yok (yalnız tema değişkenleri; WhatsApp yeşili --as-wa-*)', [
    (bool) preg_match('/gradient\(/i', $aoPcss . $aoDug), (bool) preg_match('/#[0-9a-f]{3,8}\b/i', $aoPcssWasiz), (bool) preg_match('/#[0-9a-f]{3,8}\b/i', $aoDug),
    substr_count($aoPcss, '--as-wa-zemin:#') >= 3, str_contains($aoKural($aoPcss, '.as-cip-wa'), 'background:var(--as-wa-zemin)'),
], [false, false, false, true, true]);

// --- HTTP: yalnız yerel sunucu çalışıyorsa (ayara göre asistan ya da WhatsApp düğmesi; pencere dosyaları sayfada yok)
$aoHttp = @file_get_contents('http://localhost:8020/', false, stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true]]));
if ($aoHttp === false) {
    echo "Bilgi: http://localhost:8020 yanıt vermiyor; asistan ön yüz HTTP testi atlandı.\n";
} else {
    $eq('asistan ön yüz: HTTP ana sayfada tek düğme, pencere dosyaları yok', [
        substr_count($aoHttp, 'class="as-dugme"') + substr_count($aoHttp, 'class="wa-float"'), (bool) preg_match('#<script[^>]+asistan\.js#', $aoHttp),
    ], [1, false]);
}
