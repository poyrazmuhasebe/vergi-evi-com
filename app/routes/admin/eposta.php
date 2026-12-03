<?php
declare(strict_types=1);

use App\Controllers\Admin\EpostaController;

/*
 * Yönetim paneli → E-posta ayarları ve test (yalnız tam yönetici; yetki kontrolü controller'da). App.php'deki yönetim
 * grubunun içinde yüklenir: Auth ve CSRF ara katmanları uygulanır.
 */
return static function (\App\Core\Router $r): void {
    $r->get('/eposta', [EpostaController::class, 'index']);
    $r->post('/eposta/ayarlar', [EpostaController::class, 'save']);
    $r->post('/eposta/test', [EpostaController::class, 'test']);
};
