<?php
declare(strict_types=1);

use App\Controllers\Admin\BackupController;

/*
 * Yönetim paneli → Yedekleme (yalnız tam yetkili; yetki kontrolü controller'da). App.php'deki yönetim grubunun içinde
 * yüklenir: Auth ve CSRF ara katmanları uygulanır. İndirme ve silme POST + parola tekrarı ister.
 */
return static function (\App\Core\Router $r): void {
    $r->get('/yedekleme', [BackupController::class, 'index']);
    $r->post('/yedekleme/olustur', [BackupController::class, 'create']);
    $r->post('/yedekleme/indir', [BackupController::class, 'download']);
    $r->post('/yedekleme/sil', [BackupController::class, 'delete']);
};
