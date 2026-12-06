<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Takvim;

/*
 * Beyanname takvimi kapsam ekleme (2026-12-06): haberleşme vergisi (2464 s.K. md. 33; aylık, izleyen ayın sonu) ve yerel asgari
 * tamamlayıcı kurumlar vergisi (KVK ek md. 10/3; hesap dönemini izleyen 12. ay). İçerik dosyalarından (Takvim::seedRows) YALNIZ bu iki
 * türün kayıtları Takvim::importMissing ile eklenir: aynı başlık aynı tarihte ya da ±15 gün içinde varsa eklenmez; var olan, panelden
 * eklenmiş, düzenlenmiş ya da pasifleştirilmiş kayıtlara ve diğer türlere dokunulmaz. Tekrar çalışması zararsız.
 */
return [
    'description' => 'Beyanname takvimi: haberleşme vergisi ve yerel asgari tamamlayıcı kurumlar vergisi kayıtları',
    'up' => static function (Database $db): void {
        $rows = array_values(array_filter(Takvim::seedRows(), static fn (array $r): bool => in_array($r['tur'], ['haberlesme', 'yakv'], true)));
        Takvim::importMissing($db, $rows);
        Takvim::flush();
        Cache::clear();
    },
];
