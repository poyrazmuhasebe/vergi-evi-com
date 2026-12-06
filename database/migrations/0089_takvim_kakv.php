<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Takvim;

/*
 * Beyanname takvimi kapsam ekleme (2026-12-06): küresel asgari tamamlayıcı kurumlar vergisi (KVK ek md. 8/4: hesap dönemini izleyen
 * 15. ay; geçici md. 17/1-b: ilk kez beyanname verenler 18. ay). İçerik dosyalarından (Takvim::seedRows) YALNIZ "kakv" türünün kayıtları
 * Takvim::importMissing ile eklenir: aynı başlık aynı tarihte ya da ±15 gün içinde varsa eklenmez; var olan, panelden eklenmiş,
 * düzenlenmiş ya da pasifleştirilmiş kayıtlara ve diğer türlere dokunulmaz. Tekrar çalışması zararsız.
 */
return [
    'description' => 'Beyanname takvimi: küresel asgari tamamlayıcı kurumlar vergisi kayıtları',
    'up' => static function (Database $db): void {
        $rows = array_values(array_filter(Takvim::seedRows(), static fn (array $r): bool => $r['tur'] === 'kakv'));
        Takvim::importMissing($db, $rows);
        Takvim::flush();
        Cache::clear();
    },
];
