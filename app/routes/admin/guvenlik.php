<?php
declare(strict_types=1);

use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\ProfileController;

/*
 * Yönetim paneli → güvenlik: iki adımlı doğrulama (giriş ikinci adımı + profil), açık oturumlar, işlem kaydı.
 * App.php'deki yönetim grubunun içinde yüklenir (Auth + CSRF). /giris/dogrulama oturum açılmadan önce çalışır:
 * Auth::middleware yalnız parolası doğrulanmış, ikinci adımı bekleyen istek için bu yolu açar. İzinler: App\Core\Yetki::YOLLAR.
 */
return static function (\App\Core\Router $r): void {
    $r->match(['GET', 'POST'], '/giris/dogrulama', [AuthController::class, 'verify']);

    $r->get('/profil', [ProfileController::class, 'index']);
    $r->get('/profil/iki-adimli', [ProfileController::class, 'setup']);
    $r->post('/profil/iki-adimli/ac', [ProfileController::class, 'enable']);
    $r->post('/profil/iki-adimli/kapat', [ProfileController::class, 'disable']);
    $r->post('/profil/iki-adimli/kodlar', [ProfileController::class, 'regenerateCodes']);
    $r->get('/profil/kurtarma-kodlari', [ProfileController::class, 'codes']);
    $r->post('/profil/kurtarma-kodlari/tamam', [ProfileController::class, 'codesDone']);
    $r->post('/profil/iki-adimli/yeni', [ProfileController::class, 'newSecret']);
    $r->post('/profil/oturumlar/digerleri', [ProfileController::class, 'closeOthers']);
    $r->post('/profil/oturumlar/{id}/kapat', [ProfileController::class, 'closeSession']);

    $r->get('/islem-kaydi', [AuditController::class, 'index']);
};
