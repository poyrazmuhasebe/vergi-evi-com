<?php
declare(strict_types=1);

use App\Controllers\Admin\ResmiDuyurularController;

/*
 * Yönetim paneli → Haberler (resmî kaynaklar; App\Core\Duyurular, tablolar resmi_duyurular ve resmi_duyuru_kaynak).
 * App.php'deki yönetim grubunun içinde yüklenir (Auth + CSRF). İzin: Yetki::YOLLAR 'resmi-duyurular' → icerik.
 */
return static function (\App\Core\Router $r): void {
    $r->get('/resmi-duyurular', [ResmiDuyurularController::class, 'index']);
    $r->post('/resmi-duyurular/cek', [ResmiDuyurularController::class, 'cek']);
    $r->post('/resmi-duyurular/{id}/gizle', [ResmiDuyurularController::class, 'gizle']);
};
