<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Memur maaş katsayıları oran sayfası (02.12.2026; kaynak docs/arastirma/yeni-araclar/oran-memur-maas-katsayilari.md). İdempotent.
 * İçerik database/content/oranlar.php ('memur-maas-katsayilari', sıra 76) ve database/content/seo.php'den; tablo
 * {{tablo:memur-katsayi}} → App\Core\OranTablolari::memurKatsayi().
 *  - settings memur_katsayi_tarihcesi (sgroup parametreler): HMB "Mali ve Sosyal Haklar" genelgeleriyle doğrulanmış 2024/1–2026/2
 *    katsayıları (JSON: [yürürlük, aylık, taban aylık, yan ödeme, genelge künyesi]). Satır yoksa eklenir; varsa yalnız değeri bir
 *    önceki varsayılanla (sha256) aynıysa güncellenir — panelden girilen değere dokunulmaz.
 *  - pages memur-maas-katsayilari (section oranlar): sayfa yoksa eklenir; varsa yalnız içeriği bir önceki varsayılanla (sha256, 0010
 *    kalıbı) aynıysa güncellenir.
 *  - seo_meta page:memur-maas-katsayilari: kayıt yoksa ya da başlık ve açıklaması boşsa.
 *  - pages parametre-merkezi: "Konuya göre oran sayfaları" listesine memur maaş katsayıları bağlantısı; yalnız içerik 0054
 *    varsayılanıyla (sha256) aynıysa güncellenir.
 */
return [
    'description' => 'Memur maaş katsayıları oran sayfası, memur_katsayi_tarihcesi parametresi (2024/1–2026/2, HMB genelgeleri), parametre merkezinden bağlantı',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';

        // 1) Parametre
        $key = 'memur_katsayi_tarihcesi';
        $deger = '[["2024-01-01",0.760871,11.909083,0.241297,"05.01.2024 tarihli, Sıra No 1, sayı 27998389-010.06.02-2774790"],'
            . '["2024-07-01",0.907796,14.208727,0.287892,"05.07.2024 tarihli, Sıra No 5, sayı 27998389-010.06.02-3248709"],'
            . '["2025-01-01",1.012556,15.848415,0.321115,"06.01.2025 tarihli, Sıra No 1, sayı 27998389-010.06.02-3676469"],'
            . '["2025-07-01",1.170211,18.316014,0.371113,"07.07.2025 tarihli, Sıra No 5, sayı 27998389-010.06.02-4098345 (ikincil kaynak; artış oranlarıyla doğrulandı)"],'
            . '["2026-01-01",1.387871,22.722793,0.440141,"06.01.2026 tarihli, Sıra No 1, sayı 27998389-010.06.02-4481518"],'
            . '["2026-07-01",1.575512,25.794915,0.499649,"03.07.2026 tarihli, Sıra No 5, sayı 27998389-010.06.02-4870801"]]';
        $etiket = 'Memur maaş katsayıları (JSON: [yürürlük, aylık, taban aylık, yan ödeme, HMB genelge künyesi]; 657 s.K. md. 154; '
            . 'her Ocak/Temmuz satır ekleyin, emekliikramiye_katsayilar ile birlikte)';
        $oncekiParam = []; // bir önceki varsayılan değerlerin sha256 özetleri (ilk sürüm: yok)
        $row = $db->fetch('SELECT svalue, default_value FROM settings WHERE skey = ?', [$key]);
        if (!$row) {
            $db->insert('settings', ['skey' => $key, 'svalue' => $deger, 'sgroup' => 'parametreler', 'label' => $etiket,
                'stype' => 'text', 'sort_order' => 64, 'default_value' => $deger, 'updated_at' => $now]);
        } else {
            $upd = [];
            if (in_array(hash('sha256', $norm($row['svalue'])), $oncekiParam, true)) {
                $upd['svalue'] = $deger;
            }
            if (in_array(hash('sha256', $norm($row['default_value'])), $oncekiParam, true)) {
                $upd['default_value'] = $deger;
            }
            if ($upd) {
                $db->update('settings', $upd + ['updated_at' => $now], 'skey = :k', ['k' => $key]);
            }
        }

        // 2) Sayfa
        $slug = 'memur-maas-katsayilari';
        $oncekiIcerik = []; // bir önceki varsayılan içeriklerin sha256 özetleri (ilk sürüm: yok)
        if (isset($oranlar[$slug])) {
            [$title, $html, $order] = $oranlar[$slug];
            $page = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if (!$page) {
                $db->insert('pages', ['slug' => $slug, 'section' => 'oranlar', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                    'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
            } elseif (in_array(hash('sha256', $norm($page['content'])), $oncekiIcerik, true)) {
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }

        // 3) SEO
        $sk = 'page:' . $slug;
        if (isset($seo[$sk])) {
            [$st, $sd] = $seo[$sk];
            $r = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$sk]);
            if (!$r) {
                $db->insert('seo_meta', ['route_key' => $sk, 'title' => $st, 'description' => $sd, 'updated_at' => $now]);
            } elseif (trim((string) $r['title']) === '' && trim((string) $r['description']) === '') {
                $db->update('seo_meta', ['title' => $st, 'description' => $sd, 'updated_at' => $now], 'id = :id', ['id' => $r['id']]);
            }
        }
        // 4) Parametre merkezi: gelen iç bağlantı (0054 varsayılanından)
        $pm = 'parametre-merkezi';
        $pmOnceki = ['85cd836ff7ba225060d5bc19831ddad0820a01c77ef2d730056edbc157842b5e'];
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$pm]);
        if ($row && isset($oranlar[$pm]) && in_array(hash('sha256', $norm($row['content'])), $pmOnceki, true)) {
            [$title, $html] = $oranlar[$pm];
            $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $pm]);
        }
        Cache::clear();
    },
];
