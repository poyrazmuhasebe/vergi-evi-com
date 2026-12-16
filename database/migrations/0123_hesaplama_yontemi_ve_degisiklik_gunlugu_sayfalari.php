<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kurumsal sayfalar (database/content/kurumsal-sayfalar.php, yasal-metinler.php). İdempotent; SQLite ve MySQL uyumlu.
 *  - /hesaplama-yontemi-ve-kaynaklar ve /degisiklik-gunlugu YALNIZ yoksa eklenir (alt bilgide görünür); var olan, panelden kapatılmış
 *    ya da düzenlenmiş sayfaya dokunulmaz. Değişiklik günlüğünün tablosu {{tablo:degisiklik-gunlugu}} ile her istekte kayıtlardan üretilir.
 *  - Alt bilgi menüsünün "Kurumsal" sütununa iki bağlantı (yoksa) eklenir.
 *  - /hakkimizda: araç sayısı {{arac_sayisi}} ile gerçek sayıyı söyler; "Muhasebe bürosu değildir" bölümü (WhatsApp bağlantısının
 *    siteden ayrı bir büroya gittiği) ve yeni iki sayfaya bağlantı. /iletisim: WhatsApp bölümüne aynı ayrımın kısa notu.
 *    İkisi de YALNIZ mevcut metin bir önceki varsayılanla birebir aynıysa güncellenir; panelden düzenlenmişse audit_log'a not düşülür.
 *  - seo_meta: page:<slug> kaydı yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den yazılır.
 *  - Sitemap pages tablosundan kendiliğinden üretilir; önbellek temizlenir.
 */
return [
    'description' => 'Hesaplama yöntemi ve kaynaklar ile değişiklik günlüğü sayfaları; Hakkımızda ve İletişim sayfalarında site ile büro ayrımı',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $kurumsal = require dirname(__DIR__) . '/content/kurumsal-sayfalar.php';
        $yasal = require dirname(__DIR__) . '/content/yasal-metinler.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';

        $yeniSayfalar = ['hesaplama-yontemi-ve-kaynaklar', 'degisiklik-gunlugu'];
        foreach ($yeniSayfalar as $slug) {
            if (!isset($kurumsal[$slug])) {
                continue;
            }
            [$title, $html, $order] = $kurumsal[$slug];
            if (!$db->fetch("SELECT id FROM pages WHERE slug = ? AND section = ''", [$slug])) {
                $db->insert('pages', ['slug' => $slug, 'section' => '', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                    'is_active' => 1, 'show_in_footer' => 1, 'updated_at' => $now, 'published_at' => $now]);
            }
            $key = 'page:' . $slug;
            if (isset($seo[$key])) {
                [$st, $sd] = $seo[$key];
                $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
                if (!$row) {
                    $db->insert('seo_meta', ['route_key' => $key, 'title' => $st, 'description' => $sd, 'updated_at' => $now]);
                } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                    $db->update('seo_meta', ['title' => $st, 'description' => $sd, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                }
            }
        }

        // Alt bilgi: Hakkımızda'nın bulunduğu sütun; Editoryal ilkeler (20) ile İletişim (30) arasına
        $kolon = (int) $db->value("SELECT parent_id FROM menu_items WHERE location = 'footer' AND url = '/hakkimizda' ORDER BY id LIMIT 1");
        if ($kolon > 0) {
            foreach ([['Hesaplama yöntemi ve kaynaklar', '/hesaplama-yontemi-ve-kaynaklar', 24], ['Değişiklik günlüğü', '/degisiklik-gunlugu', 26]] as [$label, $url, $sira]) {
                if (!$db->value("SELECT 1 FROM menu_items WHERE location = 'footer' AND url = ?", [$url])) {
                    $db->insert('menu_items', ['location' => 'footer', 'parent_id' => $kolon, 'label' => $label, 'url' => $url, 'item_type' => 'link',
                        'new_tab' => 0, 'sort_order' => $sira, 'is_active' => 1]);
                }
            }
        }

        // [slug, yeni metin, önceki varsayılanın özeti, panelden değiştirilmişse yapılacak]
        $guncel = [
            ['hakkimizda', (string) ($kurumsal['hakkimizda'][1] ?? ''), 'b8aeddbe508dc7921d6b8119d0cb7d500da19e2984236aedaec38507ff07f848',
                "\"100'ü aşkın\" yerine {{arac_sayisi}}, \"Muhasebe bürosu değildir\" bölümü ve yeni iki sayfaya bağlantı"],
            ['iletisim', (string) ($yasal['iletisim'][1] ?? ''), 'a424ffb2f6eb268c5fc12b4aa5d5ee685984c20d0f7d3a74374953b0c177cf2b',
                'WhatsApp bölümünün başına bağımsız bilgi sitesi ve ayrı mali müşavirlik bürosu notu'],
        ];
        foreach ($guncel as [$slug, $yeni, $eski, $ne]) {
            $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = ''", [$slug]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            if ($sha($row['content']) === $eski) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $notlar[] = "/{$slug} içeriği panelden değiştirilmiş; elle ekleyin: {$ne} (database/content/)";
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0123: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0123 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
