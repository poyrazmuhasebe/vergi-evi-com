<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Tax;

/*
 * Migration 0015'in temel yılın 1 Ocak'ına (ör. 2026-01-01) eklediği "koruyucu" param_values kayıtlarını kaldırır.
 * Tax::getAt artık temel yıldan önce başlayan dönemli kayıtları (2025-01-01) temel yılda uygulamadığından bu kayıtlar
 * gereksizdir; üstelik yerinde kalırlarsa Site Ayarları'ndaki ortak değerleri (GV tarifeleri, kira istisnası/sınırı)
 * etkisiz bırakırlar ve temel yıl ilerlediğinde eski değerde takılı kalırlar.
 * Yalnız değeri Site Ayarları'ndaki (ayar yoksa kod varsayılanı) değerle AYNI olan satırlar silinir; yönetimden farklı
 * bir değer girilmişse kayıt korunur. parametre_yili koruyucu satırı, o tarihte başka kayıt kalmadıysa silinir.
 */
return [
    'description' => 'Migration 0015 koruyucu dönem kayıtlarının (temel yıl 1 Ocak) kaldırılması',
    'up' => static function (Database $db): void {
        $keys = [];
        foreach (require dirname(__DIR__) . '/content/param-donemleri.php' as [$k, $from]) {
            if ($from === '2025-01-01' && $k !== 'parametre_yili') {
                $keys[] = $k;
            }
        }
        $defaults = Tax::DEFAULTS + ['kirageliri_konut_istisna' => '58000', 'kirageliri_stopajsiz_sinir' => '22000'];
        $same = static function (string $a, string $b): bool {
            $a = trim($a);
            $b = trim($b);
            if ($a === $b) {
                return true;
            }
            $ja = json_decode($a, true);
            $jb = json_decode($b, true);
            if (is_array($ja) && is_array($jb)) {
                return json_encode($ja) === json_encode($jb);
            }
            $na = str_replace(',', '.', $a);
            $nb = str_replace(',', '.', $b);
            return is_numeric($na) && is_numeric($nb) && (float) $na === (float) $nb;
        };
        $setting = static function (string $k) use ($db, $defaults): string {
            $v = $db->value('SELECT svalue FROM settings WHERE skey = ?', [$k]);
            return ($v !== null && $v !== false && $v !== '') ? (string) $v : (string) ($defaults[$k] ?? '');
        };

        $dates = $db->fetchAll("SELECT valid_from FROM param_values WHERE skey = 'parametre_yili' AND valid_from <> '2025-01-01' AND note LIKE ?",
            ['%Migration 0015%']);
        foreach ($dates as $row) {
            $date = substr((string) $row['valid_from'], 0, 10);
            foreach ($keys as $k) {
                $v = $db->value('SELECT svalue FROM param_values WHERE skey = ? AND valid_from = ?', [$k, $date]);
                if ($v !== null && $v !== false && $same((string) $v, $setting($k))) {
                    $db->delete('param_values', 'skey = ? AND valid_from = ?', [$k, $date]);
                }
            }
            $others = $db->value("SELECT COUNT(*) FROM param_values WHERE valid_from = ? AND skey <> 'parametre_yili'", [$date]);
            $year = $db->value("SELECT svalue FROM param_values WHERE skey = 'parametre_yili' AND valid_from = ?", [$date]);
            if ((int) $others === 0 && $same((string) $year, $setting('parametre_yili'))) {
                $db->delete('param_values', "skey = 'parametre_yili' AND valid_from = ?", [$date]);
            }
        }
        Tax::flush();
        Cache::clear();
    },
];
