<?php
declare(strict_types=1);

use App\Controllers\Admin\PageCategoriesController;

/*
 * Yönetim paneli → Sayfa kategorileri (bölüm sayfalarının menü/dizin grupları; page_categories, migration 0067).
 * App.php'deki yönetim grubunun içinde yüklenir (Auth + CSRF). İzin: Yetki::YOLLAR 'sayfa-kategorileri' → icerik
 * ve controller'daki requirePermission('icerik').
 */
return static function (\App\Core\Router $r): void {
    $r->get('/sayfa-kategorileri', [PageCategoriesController::class, 'index']);
    $r->post('/sayfa-kategorileri/kaydet', [PageCategoriesController::class, 'save']);
    $r->post('/sayfa-kategorileri/{id}/sil', [PageCategoriesController::class, 'delete']);
};
