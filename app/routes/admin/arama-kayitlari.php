<?php
declare(strict_types=1);

use App\Controllers\Admin\AramaKayitlariController;
use App\Controllers\Admin\RaporController;

/*
 * Yönetim paneli → Arama kayıtları (anonim site araması günlüğü; arama_kayitlari, migration 0068): liste, CSV, silme.
 * App.php'deki yönetim grubunun içinde yüklenir (Auth + CSRF). İzin: Yetki::YOLLAR 'arama-kayitlari' → seo (SEO sorumlusu ve
 * tam yönetici) ve controller'daki requirePermission('seo'); toplu silme (aralık, tümü) ayrıca 'admin' (yalnız tam yönetici).
 */
return static function (\App\Core\Router $r): void {
    $r->get('/arama-kayitlari', [AramaKayitlariController::class, 'index']);
    $r->get('/arama-kayitlari/disa-aktar', [AramaKayitlariController::class, 'export']);
    $r->post('/arama-kayitlari/sil', [AramaKayitlariController::class, 'delete']);
    // Anonim PDF rapor (docs/planlar/pdf-rapor/D3.md; uzantısız)
    $r->get('/arama-kayitlari/rapor-pdf', [RaporController::class, 'arama']);
};
