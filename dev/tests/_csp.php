<?php
declare(strict_types=1);

/**
 * Faz 5 teknik backlog: CSP (satır içi betik yok), yönetim rotalarının yöntemleri, Yİ-ÜFE son veri yer tutucuları, kurum sayfalama.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\KurumController;
use App\Core\RateWidgets;
use App\Core\Response;
use App\Core\Router;
use App\Core\Yiufe;

// --- CSP politikası
$cspP = Response::csp("'self'");
$eq('csp: temel yönergeler', [
    str_starts_with($cspP, "default-src 'self'; script-src 'self'"), str_contains($cspP, "object-src 'none'"), str_contains($cspP, "base-uri 'self'"),
    str_contains($cspP, "form-action 'self'"), str_ends_with($cspP, "frame-ancestors 'self'"),
], [true, true, true, true, true]);
preg_match('/script-src [^;]*;/', $cspP, $cspM);
$eq('csp: script-src satır içi/eval izinsiz', [str_contains($cspM[0] ?? 'x', 'unsafe-inline'), str_contains($cspM[0] ?? 'x', 'unsafe-eval')], [false, false]);
$eq('csp: gömme frame-ancestors birleşir', str_ends_with(Response::csp("'self' ornek.com.tr"), "frame-ancestors 'self' ornek.com.tr"), true);

// Yönetici ham kodu (head_code / body_end_code): dış betik kökeni, satır içi betik özeti (CRLF → LF), iframe kökeni; JSON blok özetlenmez
[$cspS, $cspF] = Response::codeSources("<script async src=\"https://cdn.ornek.com/a.js?x=1\"></script>\r\n<script>var a=1;\r\nvar b=2;</script>"
    . '<script type="application/ld+json">{"a":1}</script><script src="http://duz.example/x.js"></script><iframe src="https://www.youtube-nocookie.com/embed/x"></iframe>');
$eq('csp: ham kod kaynakları', [$cspS, $cspF], [
    ['https://cdn.ornek.com', "'sha256-" . base64_encode(hash('sha256', "var a=1;\nvar b=2;", true)) . "'"],
    ['https://www.youtube-nocookie.com'],
]);

// Satır içi çalıştırılabilir betik kalmadı: ön yüz görünümleri ve araç görünümleri (JSON veri blokları hariç)
$cspInline = [];
$cspFiles = array_merge(glob(ROOT_PATH . '/app/views/*/*.php') ?: [], glob(ROOT_PATH . '/app/views/*/*/*.php') ?: [], glob(ROOT_PATH . '/app/tools/*/views/*.php') ?: []);
foreach ($cspFiles as $cspFile) {
    if (preg_match_all('#<script\b([^>]*)>#i', (string) file_get_contents($cspFile), $cspTags)) {
        foreach ($cspTags[1] as $cspAttrs) {
            if (!preg_match('/\bsrc\s*=/i', $cspAttrs) && !preg_match('#type="application/(ld\+)?json"#i', $cspAttrs)) {
                $cspInline[] = str_replace(ROOT_PATH . '/', '', $cspFile);
            }
        }
    }
}
$eq('csp: görünümlerde satır içi betik yok', array_values(array_unique($cspInline)), []);

// --- Router::match: yalnız verilen yöntemler
$rtR = new Router();
$rtHit = [];
$rtR->match(['GET', 'POST'], '/x', static function () use (&$rtHit): void { $rtHit[] = $_SERVER['REQUEST_METHOD']; });
$eq('router: match iki yöntem kaydeder', (function () use ($rtR): array {
    $p = (new ReflectionProperty(Router::class, 'routes'));
    return array_column($p->getValue($rtR), 'method');
})(), ['GET', 'POST']);
$eq('router: App rotalarında any() kalmadı', substr_count((string) file_get_contents(ROOT_PATH . '/app/core/App.php'), '->any('), 0);

// --- Yİ-ÜFE son veri yer tutucuları (tablodaki son satırdan)
$yiSon = Yiufe::son();
$yiNext = Yiufe::addMonths($yiSon['ay'], 1);
$eq('yiufe: yer tutucular', RateWidgets::apply('{{yiufe:son-ay}}|{{yiufe:son-deger}}|{{yiufe:sonraki-ay}}|{{yiufe:sonraki-tarih}}|{{yiufe:yok}}'),
    Yiufe::label($yiSon['ay']) . '|' . App\Core\Num::tl($yiSon['endeks']) . '|' . Yiufe::label($yiNext) . '|'
    . (new DateTimeImmutable(Yiufe::beklenenYayim($yiNext)))->format('d.m.Y') . '|');
$eq('yiufe: içerik dosyasında sabit son veri yok', [
    str_contains((string) file_get_contents(ROOT_PATH . '/database/content/oranlar.php'), "Ekim 2026'da 5.998,51"),
    str_contains((string) file_get_contents(ROOT_PATH . '/database/content/oranlar.php'), '{{yiufe:son-ay}}'),
], [false, true]);

// --- Kurum numaraları: sayı metni ve sayfa boyutu
$eq('kurum: sayı metni', [
    KurumController::sayiMetni(['aktif' => false], 112, 1733, 1, 12),
    KurumController::sayiMetni(['aktif' => true], 2, 35, 1, 1),
], ['112 kurum, 1.733 numara. Sayfa 1 / 12.', '2 kurum, 35 numara bulundu.']);
$eq('kurum: sayfa boyutu makul', KurumController::SAYFA_BOYUTU >= 5 && KurumController::SAYFA_BOYUTU <= 25, true);
