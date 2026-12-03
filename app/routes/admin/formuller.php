<?php
declare(strict_types=1);

use App\Controllers\Admin\FormulController;

/*
 * Yönetim paneli → Hesaplama formülleri (izin 'formul': tam yönetici ve Hesaplama sorumlusu; denetim controller'da requirePermission + Yetki yol eşlemesi). App.php'deki yönetim grubunun
 * içinde yüklenir: Auth ve CSRF ara katmanları uygulanır. {modul} = araç modül (klasör) adı.
 */
return static function (\App\Core\Router $r): void {
    $r->get('/formuller', [FormulController::class, 'index']);
    $r->get('/formuller/{modul}', [FormulController::class, 'edit']);
    $r->post('/formuller/{modul}', [FormulController::class, 'save']);
    $r->post('/formuller/{modul}/yayinla', [FormulController::class, 'publish']);
    $r->post('/formuller/{modul}/kapat', [FormulController::class, 'close']);
    $r->post('/formuller/{modul}/ice-aktar', [FormulController::class, 'import']);
    $r->get('/formuller/{modul}/surum/{no}', [FormulController::class, 'version']);
};
