<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Takvim;

/*
 * Beyanname takvimi ek türleri (ÖTV (I)–(IV), BSMV, KKDF, ÖİV, şans oyunları, konaklama vergisi, turizm payı, dijital hizmet vergisi,
 * geri kazanım katılım payı, değerli konut vergisi, veraset ve intikal vergisi taksitleri, defter açılış tasdiki) — Aralık 2026 ve 2027.
 * Tüm içerik dosyalarını (Takvim::seedRows) Takvim::importMissing ile yükler: aynı başlık aynı tarihte ya da ±15 gün içinde varsa
 * eklemez; var olan, panelden eklenmiş ya da düzenlenmiş kayıtlara dokunmaz (mevcut 101 kayıt aynen kalır). Tekrar çalışması zararsız.
 */
return [
    'description' => 'Beyanname takvimi: sektörel ek yükümlülükler (ÖTV, BSMV, KKDF, ÖİV, ŞOV, konaklama, turizm payı, DHV, GKKP, DKV, VİV, defter tasdiki)',
    'up' => static function (Database $db): void {
        Takvim::importMissing($db, Takvim::seedRows());
        Takvim::flush();
        Cache::clear();
    },
];
