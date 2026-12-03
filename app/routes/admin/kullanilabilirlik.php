<?php
declare(strict_types=1);

use App\Controllers\Admin\ParamsController;
use App\Controllers\Admin\SettingsController;

/*
 * Yönetim paneli → kullanılabilirlik (2026-12): tek ayarı uygulama ve varsayılana döndürme.
 * App.php'deki yönetim grubunun içinde yüklenir (Auth + CSRF). İzinler App\Core\Yetki::YOLLAR önekleriyle
 * ('ayarlar' → ayar, 'parametreler' → parametre) ve controller'daki requirePermission ile denetlenir.
 */
return static function (\App\Core\Router $r): void {
    $r->post('/ayarlar/uygula', [SettingsController::class, 'apply']);
    $r->post('/ayarlar/varsayilan', [SettingsController::class, 'resetDefault']);
    $r->post('/parametreler/uygula', [ParamsController::class, 'applyOne']);
    $r->post('/parametreler/varsayilan', [ParamsController::class, 'resetOne']);
};
