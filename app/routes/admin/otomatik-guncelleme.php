<?php
declare(strict_types=1);

use App\Controllers\Admin\OtomatikGuncellemeController as OG;

/*
 * Yönetim paneli → Otomatik güncelleme (iş "OG"; izin 'parametre': tam yönetici ve Hesaplama sorumlusu — controller'da
 * requirePermission; Yetki::YOLLAR eşlemesi ortak istekte). App.php'deki yönetim grubunun içinde yüklenir: Auth ve CSRF uygulanır.
 * JSON uçları: sorgula, ayar (fetch), oneri/{id}/onayla|reddet, gecmis/{id}/geri-al, bildirim/{id}/incelendi, gecmis (fetch), notlar/okundu (fetch ya da form).
 */
return static function (\App\Core\Router $r): void {
    $r->get('/otomatik-guncelleme', [OG::class, 'index']);
    $r->post('/otomatik-guncelleme/ayar', [OG::class, 'ayar']);
    $r->post('/otomatik-guncelleme/sorgula', [OG::class, 'sorgula']);
    $r->post('/otomatik-guncelleme/oneri/{id}/onayla', [OG::class, 'onayla']);
    $r->post('/otomatik-guncelleme/oneri/{id}/reddet', [OG::class, 'reddet']);
    $r->get('/otomatik-guncelleme/gecmis', [OG::class, 'gecmis']);
    $r->post('/otomatik-guncelleme/gecmis/{id}/geri-al', [OG::class, 'geriAl']);
    $r->post('/otomatik-guncelleme/bildirim/{id}/incelendi', [OG::class, 'incelendi']);
    // Güncelleme notları (İP-7): liste + okundu (tek / seçilen / karantina kaydı / süzgece uyan tümü)
    $r->get('/otomatik-guncelleme/notlar', [OG::class, 'notlar']);
    $r->post('/otomatik-guncelleme/notlar/okundu', [OG::class, 'okundu']);
};
