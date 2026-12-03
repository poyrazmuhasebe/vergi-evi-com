<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Yasal sayfalar ve veri sorumlusu ayarları (Faz 1.4–1.5).
 * Sayfa içeriği yalnızca hâlâ ilk kurulumdaki varsayılan metinse güncellenir; panelden düzenlenmiş sayfalara dokunulmaz.
 */
return [
    'description' => 'Veri sorumlusu ayarları, yasal metinler, çerez politikası ve alt menü bağlantıları',
    'up' => static function (Database $db): void {
        $now = Database::now();

        // 1) Ayarlar (var olan değerler değiştirilmez)
        $settings = [
            ['vs_ad_soyad', '', 'yasal', 'Veri sorumlusu ad soyad (KVKK, iletişim ve kullanım koşulları sayfalarında görünür)', 'text', 1],
            ['vs_unvan', 'Serbest Muhasebeci Mali Müşavir', 'yasal', 'Unvan', 'text', 2],
            ['vs_oda', '', 'yasal', 'Bağlı olduğu oda ve sicil numarası (isteğe bağlı)', 'text', 3],
            ['vs_kep', '', 'yasal', 'KEP adresi (isteğe bağlı)', 'text', 4],
        ];
        foreach ($settings as [$k, $v, $g, $label, $type, $order]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$k])) {
                $db->insert('settings', ['skey' => $k, 'svalue' => $v, 'sgroup' => $g, 'label' => $label, 'stype' => $type, 'sort_order' => $order, 'updated_at' => $now]);
            }
        }
        $labels = [
            'ga_id' => 'Google Analytics 4 ölçüm kimliği (G-XXXXXXX) — doluysa çerez onay bandı gösterilir, GA4 yalnızca onaydan sonra yüklenir',
            'head_code' => '<head> içine eklenecek ek kod (yalnızca güvendiğiniz kod; çerez kullanan izleme kodu eklemeyin, onay bandı bunları yönetmez)',
        ];
        foreach ($labels as $k => $label) {
            $db->update('settings', ['label' => $label], 'skey = :k', ['k' => $k]);
        }

        // 2) Sayfalar: ilk kurulum metninin SHA-256 özeti (satır sonu normalleştirilmiş, sondaki boşluk kırpılmış)
        $oldDefaults = [
            'iletisim' => '56872f2744f7088ad9c3ddb4711837c311fe11e56dceab1e0795688980471162',
            'gizlilik-politikasi' => 'a8e0daf981bb55c9b8538dc15048c5f134e5eb75cb644912604206acf3eb10c0',
            'kvkk-aydinlatma-metni' => 'dabad2a3ec87427c27178746e11db457eb238019ddafd656a4cb5be4921549f3',
            'kullanim-kosullari' => 'bb618c042c3a7ad6ef93c2d1e4604ec2cf6e6af4823bba557bb9bf928d27b638',
        ];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        foreach (require dirname(__DIR__) . '/content/yasal-metinler.php' as $slug => [$title, $html, $order]) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if (!$row) {
                $db->insert('pages', ['slug' => $slug, 'title' => $title, 'content' => $html, 'sort_order' => $order, 'is_active' => 1, 'show_in_footer' => 1, 'updated_at' => $now]);
            } elseif (isset($oldDefaults[$slug]) && hash('sha256', $norm($row['content'])) === $oldDefaults[$slug]) {
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }

        // 3) Alt menü: "Yasal" sütununa çerez bağlantıları
        $parent = $db->value("SELECT parent_id FROM menu_items WHERE location = 'footer' AND url = '/kullanim-kosullari'");
        if ($parent) {
            foreach ([['Çerez politikası', '/cerez-politikasi', 40], ['Çerez tercihleri', '/cerez-politikasi#cerez-tercihleri', 50]] as [$label, $url, $order]) {
                if (!$db->value("SELECT 1 FROM menu_items WHERE location = 'footer' AND url = ?", [$url])) {
                    $db->insert('menu_items', ['location' => 'footer', 'parent_id' => (int) $parent, 'label' => $label, 'url' => $url,
                        'item_type' => 'link', 'sort_order' => $order, 'is_active' => 1, 'new_tab' => 0]);
                }
            }
        }
        Cache::clear();
    },
];
