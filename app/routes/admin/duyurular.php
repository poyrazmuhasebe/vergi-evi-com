<?php
declare(strict_types=1);

use App\Controllers\Admin\DuyurularController;

/*
 * Yönetim paneli → Duyurular (üst bilginin altındaki zamanlı şerit; App\Core\Duyuru, tablo duyurular).
 * App.php'deki yönetim grubunun içinde yüklenir (Auth + CSRF). İzin: Yetki::YOLLAR 'duyurular' → icerik.
 */
return static function (\App\Core\Router $r): void {
    $r->get('/duyurular', [DuyurularController::class, 'index']);
    $r->match(['GET', 'POST'], '/duyurular/yeni', [DuyurularController::class, 'edit']);
    $r->post('/duyurular/{id}/durum', [DuyurularController::class, 'toggle']);
    $r->match(['GET', 'POST'], '/duyurular/{id}', [DuyurularController::class, 'edit']);
};
