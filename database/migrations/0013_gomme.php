<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Gömülebilir araçlar (/gom/{slug}): yönetim ayarları. Var olan değerler değiştirilmez.
 *  - embed_aktif: 1 → /gom adresleri açık ve araç sayfalarında gömme kodu bölümü görünür
 *  - embed_izinli_alanlar: CSP frame-ancestors listesi; boşsa *
 */
return [
    'description' => 'Gömülebilir araç ayarları (embed_aktif, embed_izinli_alanlar)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $settings = [
            ['embed_aktif', '1', 'genel', 'Araçların başka sitelere gömülmesine izin ver (/gom adresleri ve araç sayfasındaki "Bu aracı sitenize ekleyin" bölümü)', 'bool', 30],
            ['embed_izinli_alanlar', '', 'genel', 'Gömmeye izin verilen alan adları (virgül ya da satırla ayırın, ör. ornekmusavirlik.com.tr, *.ornek.com). Boşsa tüm siteler gömebilir.', 'textarea', 31],
        ];
        foreach ($settings as [$k, $v, $g, $label, $type, $order]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$k])) {
                $db->insert('settings', ['skey' => $k, 'svalue' => $v, 'sgroup' => $g, 'label' => $label, 'stype' => $type, 'sort_order' => $order, 'updated_at' => $now]);
            }
        }
        Cache::clear();
    },
];
