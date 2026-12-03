<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Takvim;

/*
 * Beyanname takvimi — Aralık 2026 son günleri ve dinamik yıl başlığı (mevcut kurulumlar; taze kurulumda dev/setup.php seed'i aynı dosyayı yükler):
 *  - database/content/beyanname-takvimi-2026-aralik.php kayıtlarını EKSİKSE ekler (Takvim::importMissing: aynı başlık aynı tarihte
 *    ya da ±15 gün içinde varsa eklenmez); var olan, panelden eklenmiş ya da düzenlenmiş kayıtlara dokunmaz. Tekrar çalışması zararsız.
 *  - seo_meta 'takvim' başlık/açıklaması hâlâ eski sabit "2027" varsayılanıysa {yil} yer tutuculu metne çevrilir
 *    (panelden değiştirilmiş metne dokunulmaz).
 */
return [
    'description' => 'Beyanname takvimi: Aralık 2026 son günleri (eksikse) ve {yil} yer tutuculu SEO metni',
    'up' => static function (Database $db): void {
        $rows = require dirname(__DIR__) . '/content/beyanname-takvimi-2026-aralik.php';
        Takvim::importMissing($db, is_array($rows) ? $rows : []);

        $eski = ['2027 Beyanname ve Ödeme Takvimi: KDV, Muhtasar, SGK',
            '2027 vergi beyanname ve ödeme son günleri: KDV, muhtasar ve prim hizmet, damga, geçici vergi, gelir ve kurumlar vergisi, SGK ve e-Defter; takvime ekleyin.'];
        $seo = require dirname(__DIR__) . '/content/seo.php';
        if (isset($seo['takvim'])) {
            foreach (['title' => 0, 'description' => 1] as $alan => $i) {
                $db->update('seo_meta', [$alan => $seo['takvim'][$i], 'updated_at' => Database::now()],
                    "route_key = 'takvim' AND {$alan} = :eski", ['eski' => $eski[$i]]);
            }
        }
        Takvim::flush();
        Cache::clear();
    },
];
