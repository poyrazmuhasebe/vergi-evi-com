<?php
declare(strict_types=1);

use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\ProfileController;

/*
 * Yönetim paneli → hesap kurtarma ve işlem kaydı (oturum açmış yönetici; App.php'deki yönetim grubunun içinde: Auth + CSRF).
 * Giriş öncesi rotalar (/parola-unuttum, /parola-yenile, /eposta-onay) App.php'de Auth ara katmanı dışında tanımlıdır.
 * İzinler: App\Core\Yetki::YOLLAR ('profil' herkes; 'islem-kaydi/disa-aktar' ve 'islem-kaydi/saklama' yalnız tam yönetici).
 */
return static function (\App\Core\Router $r): void {
    $r->post('/profil/eposta', [ProfileController::class, 'emailChange']);
    $r->post('/profil/eposta/iptal', [ProfileController::class, 'emailCancel']);

    $r->get('/islem-kaydi/disa-aktar', [AuditController::class, 'export']);
    $r->post('/islem-kaydi/saklama', [AuditController::class, 'retention']);
};
