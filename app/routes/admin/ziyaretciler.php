<?php
declare(strict_types=1);

use App\Controllers\Admin\ZiyaretcilerController;

/*
 * Yönetim paneli → Ziyaretçiler (çerezsiz ziyaretçi kaydı; App\Core\Ziyaretci\*, migration 0074): bugünün özeti (açılış, Z3),
 * şu an sitede (canlı JSON), dönem raporu (geçmiş) + grafik, ziyaretçi ayrıntısı (oturum yolu), IP ayrıntısı, bot ve güvenlik, kayıt aç/kapa.
 * App.php'deki yönetim grubunun içinde yüklenir (Auth + CSRF). İzin: Yetki::YOLLAR 'ziyaretciler' → ayar ve controller'da
 * requirePermission('ayar'). IP içeren ekran açılışları audit_log'a yazılır. IP'yi dışa aktarma (CSV) yoktur.
 */
return static function (\App\Core\Router $r): void {
    $r->get('/ziyaretciler', [ZiyaretcilerController::class, 'ozet']);
    $r->get('/ziyaretciler/canli', [ZiyaretcilerController::class, 'canli']);
    // Uzantısız (dış denetim A2-ek): canlı sunucuda nginx `\.json$` istekleri PHP'ye ulaşmadan 403 ile keser; eski canli.json kaldırıldı
    $r->get('/ziyaretciler/canli-veri', [ZiyaretcilerController::class, 'canliJson']);
    $r->get('/ziyaretciler/gecmis', [ZiyaretcilerController::class, 'gecmis']);
    $r->get('/ziyaretciler/guvenlik', [ZiyaretcilerController::class, 'guvenlik']);
    $r->get('/ziyaretciler/ziyaretci/{z}', [ZiyaretcilerController::class, 'ziyaretci']);
    $r->get('/ziyaretciler/ip', [ZiyaretcilerController::class, 'ip']);
    $r->post('/ziyaretciler/ayar', [ZiyaretcilerController::class, 'ayar']);
};
