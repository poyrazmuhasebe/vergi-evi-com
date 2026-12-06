<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Takvim;

/*
 * Beyanname takvimi kapsam ekleme (2026-12-06): 7440 sayılı Kanun yapılandırma taksitleri (md. 9/1-b: ilk taksit Haziran 2023, aylık en
 * çok 48 taksit; 43.–48. taksit Aralık 2026 – Mayıs 2027). İçerik dosyalarından (Takvim::seedRows) YALNIZ "yapilandirma" türünün
 * kayıtları Takvim::importMissing ile eklenir: aynı başlık aynı tarihte ya da ±15 gün içinde varsa eklenmez; var olan, panelden
 * eklenmiş, düzenlenmiş ya da pasifleştirilmiş kayıtlara ve diğer türlere dokunulmaz. Tekrar çalışması zararsız.
 */
return [
    'description' => 'Beyanname takvimi: 7440 sayılı Kanun yapılandırma taksitleri',
    'up' => static function (Database $db): void {
        $rows = array_values(array_filter(Takvim::seedRows(), static fn (array $r): bool => $r['tur'] === 'yapilandirma'));
        Takvim::importMissing($db, $rows);
        Takvim::flush();
        Cache::clear();
    },
];
