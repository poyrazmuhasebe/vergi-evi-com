<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\PageImages;

/*
 * Kurumsal, yasal ve liste sayfalarına sayfa fotoğrafları (App\Core\PageImages, tür "genel"). İdempotent; SQLite ve MySQL uyumlu.
 *  - Kurumsal sayfalar (hakkımızda, editoryal ilkeler, hesaplama yöntemi): bant, içerik uzunluğuna göre bir ya da iki figür, kapanış;
 *    değişiklik günlüğünde yalnız bant.
 *  - Yasal sayfalar ve iletişim: yalnız sakin bir başlık bandı.
 *  - Liste sayfaları (/araclar, kategoriler, beyanname takvimi, haberler, kurum numaraları, /oranlar, /rehber): yalnız ince başlık
 *    bandı; slug liste adıdır (ör. "kategori-vergi-hesaplamalari").
 * Kayıtlar üretim betiğinin yazdığı database/content/sayfa-gorselleri.php'den okunur; yalnız eksik kayıt eklenir, panelde
 * değiştirilmiş kayda dokunulmaz.
 */
return [
    'description' => 'Kurumsal, yasal ve liste sayfalarına sayfa fotoğrafları',
    'up' => static function (Database $db): void {
        if (PageImages::seed($db) > 0) {
            Cache::clear();
        }
    },
];
