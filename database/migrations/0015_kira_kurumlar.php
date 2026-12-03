<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Tax;

/*
 * Kira Geliri Vergisi ve Kurumlar Vergisi araçları:
 *  - seo_meta: database/content/seo.php'deki iki araç başlığı/açıklaması (yalnız kaydı olmayan ya da boş olan rotalara)
 *  - param_values: 2025 gelir yılı değerleri (valid_from 2025-01-01, yayında): ücret ve ücret dışı GV tarifeleri (329 Seri No.
 *    GVGT), konut kira istisnası 47.000 TL, stopajsız kira beyan sınırı 18.000 TL. Kira geliri aracı 2025 yılını bu kayıtlarla
 *    hesaplar (Tax::getAt(…, 2025-12-31)). Değerler database/content/param-donemleri.php dosyasından okunur.
 *  - Aynı anahtarlar için temel yılın 1 Ocak tarihli koruyucu kaydı (ör. 2026-01-01 = Site Ayarları'ndaki güncel değer):
 *    dönemli değer, kendinden sonraki tarihlerde temel değerin önüne geçtiği için 2025 kaydı tek başına 2026'yı da
 *    etkilerdi. Koruyucu kayıt, mevcut araçların temel yıl sonuçlarını değiştirmez. (Tax::getAt artık temel yıldan önce
 *    başlayan kayıtları temel yılda uygulamadığı için bu kayıt gereksizdir; migration 0016 ayarla aynı değerli olanları siler.)
 * Var olan kayıtlara dokunulmaz.
 */
return [
    'description' => 'Kira geliri ve kurumlar vergisi araçları: SEO kayıtları, 2025 gelir yılı tarife ve kira parametreleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $seo = require dirname(__DIR__) . '/content/seo.php';
        foreach (['tool:kira-geliri-vergisi-hesaplama', 'tool:kurumlar-vergisi-hesaplama'] as $key) {
            if (!isset($seo[$key])) {
                continue;
            }
            [$title, $desc] = $seo[$key];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $title, 'description' => $desc, 'updated_at' => $now]);
            } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                $db->update('seo_meta', ['title' => $title, 'description' => $desc, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        $base = (int) ($db->value("SELECT svalue FROM settings WHERE skey = 'parametre_yili'") ?: Tax::DEFAULTS['parametre_yili']);
        if ($base <= 2025) {
            Cache::clear();
            return;
        }
        // 2025 değerleri tek kaynaktan: database/content/param-donemleri.php (taze kurulumun seed.sql'i de aynı dosyadan üretilir)
        $rows = array_values(array_filter(require dirname(__DIR__) . '/content/param-donemleri.php',
            static fn (array $r): bool => $r[1] === '2025-01-01'));
        $y2025 = [];
        foreach ($rows as [$k, , $v]) {
            if ($k !== 'parametre_yili') {
                $y2025[$k] = $v;
            }
        }
        $defaults = Tax::DEFAULTS + ['kirageliri_konut_istisna' => '58000', 'kirageliri_stopajsiz_sinir' => '22000'];
        $put = static function (string $key, string $from, string $value, string $note, string $status = 'yayinda') use ($db, $now): void {
            if (!$db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', [$key, $from])) {
                $db->insert('param_values', ['skey' => $key, 'valid_from' => $from, 'svalue' => $value, 'status' => $status, 'note' => $note, 'updated_at' => $now]);
            }
        };
        foreach ($rows as [$k, $from, $v, $status, $note]) {
            $put($k, $from, $v, $note, $status);
        }
        // Temel yılın koruyucu kaydı: 2025 kaydından sonra ve temel yıl başına kadar başka kayıt yoksa güncel temel değer yazılır.
        $guard = $base . '-01-01';
        $put('parametre_yili', $guard, (string) $base, 'Temel yıl değerleri (2025 dönem kaydının temel yılı etkilememesi için). Migration 0015');
        foreach (array_keys($y2025) as $k) {
            $between = $db->value("SELECT 1 FROM param_values WHERE skey = ? AND valid_from > '2025-01-01' AND valid_from <= ?", [$k, $guard]);
            if (!$between) {
                $cur = $db->value('SELECT svalue FROM settings WHERE skey = ?', [$k]);
                $put($k, $guard, (string) ($cur !== null && $cur !== false && $cur !== '' ? $cur : $defaults[$k]), '');
            }
        }
        Tax::flush();
        Cache::clear();
    },
];
