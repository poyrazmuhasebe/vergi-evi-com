<?php
declare(strict_types=1);

use App\Controllers\Admin\AsistanController;

/*
 * Yönetim paneli → Yardım penceresi (sohbet asistanı; App\Core\Asistan). App.php'deki yönetim grubunun içinde yüklenir (Auth + CSRF).
 * İzin: Yetki::YOLLAR 'asistan' → icerik.
 */
return static function (\App\Core\Router $r): void {
    $r->get('/asistan', [AsistanController::class, 'index']);
    $r->get('/asistan/dugumler', [AsistanController::class, 'dugumler']);
    $r->match(['GET', 'POST'], '/asistan/dugumler/yeni', [AsistanController::class, 'dugum']);
    $r->match(['GET', 'POST'], '/asistan/dugumler/{id}', [AsistanController::class, 'dugum']);
    $r->get('/asistan/niyetler', [AsistanController::class, 'niyetler']);
    $r->match(['GET', 'POST'], '/asistan/niyetler/yeni', [AsistanController::class, 'niyet']);
    $r->match(['GET', 'POST'], '/asistan/niyetler/{id}', [AsistanController::class, 'niyet']);
    $r->get('/asistan/bulunamayan', [AsistanController::class, 'bulunamayan']);
    $r->post('/asistan/bulunamayan/{id}/ekle', [AsistanController::class, 'bulunamayaniEkle']);
    $r->post('/asistan/bulunamayan/{id}/sil', [AsistanController::class, 'bulunamayaniSil']);
};
