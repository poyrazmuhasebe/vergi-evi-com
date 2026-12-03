<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Yeni araçlar Y1 (14 araç + "Harç ve Yargı Giderleri" kategorisi) için SEO ve iç bağlantılar. İdempotent.
 *  - seo_meta: tool:<slug> ve category:harc-ve-yargi-giderleri kaydı yoksa ya da başlığı ve açıklaması boşsa
 *    database/content/seo.php'den yazılır (0009 yalnız ilk kurulumda koştuğu için yeni anahtarlar buradan gelir; CodeSync seo_meta'ya yazmaz).
 *  - tool_categories.content: dört kategorinin giriş metnine yeni araç bağlantıları; yalnız içerik bir önceki varsayılan metinle
 *    birebir aynıysa güncellenir (0010 kalıbı; panelden düzenlenmiş metne dokunulmaz).
 *  - Şahıs ve limited şirket kuruluş rehberleri: defter tutma usulü ve KDV beyannamesi araçlarına bağlantı cümlesi; aynı kural
 *    (0046 ve 0048 dönemindeki iki varsayılan sürüm kabul edilir).
 * Diğer araçların gövdesindeki bağlantılar (meta.php) CodeSync / esitle ile gelir; ilgili araçlar listesi dosyadan okunur.
 */
return [
    'description' => 'Yeni araçlar Y1: SEO başlık/açıklamaları, kategori ve rehber metinlerine iç bağlantılar',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));

        $seo = require dirname(__DIR__) . '/content/seo.php';
        $anahtarlar = ['category:harc-ve-yargi-giderleri'];
        foreach (['enflasyon-hesaplama', 'kdv-beyannamesi-hesaplama', 'defter-tutma-usulu-tespiti', 'saatlik-ucret-hesaplama',
            'finansal-oran-analizi', 'pazaryeri-kar-hesaplama', 'gumruk-vergisi-hesaplama', 'isten-cikis-hesaplama',
            'dogum-izni-hesaplama', 'emekli-ikramiyesi-hesaplama', 'asgari-iscilik-hesaplama', 'dava-harci-hesaplama',
            'vekalet-ucreti-hesaplama', 'icra-masrafi-hesaplama'] as $slug) {
            $anahtarlar[] = 'tool:' . $slug;
        }
        foreach ($anahtarlar as $key) {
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

        // Kategori giriş metinleri: slug => bir önceki varsayılan metnin sha256 özeti
        $kategoriOnceki = [
            'vergi-hesaplamalari' => ['0cc098c6a1e9bdb6a297c5c0b71c4f25bbb3550c8d27a8f729c94a3ad018fc0a'],
            'bordro-sgk-tazminat' => ['64bce2d13be41a361266cd7b0e3c63e2df6e996e6b735e2f31491608a28f3de5'],
            'donem-sonu-ve-degerleme' => ['aefcdc7273bfeddbcaae35ff4a2493715f596fa5d7d81860c541b1f3f621b97b'],
            'ticari-hesaplamalar' => ['3ebdec69b0925474957baa0dd929956bc4a841769e8779a4c0349b9febba4795'],
        ];
        $kategori = require dirname(__DIR__) . '/content/kategori-icerikleri.php';
        foreach ($kategoriOnceki as $slug => $hashes) {
            $row = $db->fetch('SELECT content FROM tool_categories WHERE slug = ?', [$slug]);
            if ($row && isset($kategori[$slug]) && in_array(hash('sha256', $norm($row['content'])), $hashes, true)) {
                $db->update('tool_categories', ['content' => $kategori[$slug], 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }

        // Rehberler: slug => kabul edilen önceki varsayılan sürümlerin özeti (0046 ilk sürüm, rehber denetimi sonrası sürüm)
        $rehberOnceki = [
            'sahis-sirketi-nasil-kurulur' => ['3049ecc63c234ac350bd093a8f9a202092a400ca5b35c6125dc444d5b369f343',
                '98aaa7d30983cc8c6bf48f91c5a559526b06ec294423f733686e118c055065f6'],
            'limited-sirket-nasil-kurulur' => ['00be512bd3edc41b534314e47f8c98bc59056d3d813f3575141c64d21787de76',
                '8c0ff07b558af23898f9d699ead1b8af7dfca637ac31b5133794293d126d54aa'],
        ];
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        foreach ($rehberOnceki as $slug => $hashes) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if ($row && isset($rehber[$slug]) && in_array(hash('sha256', $norm($row['content'])), $hashes, true)) {
                [$title, $html] = $rehber[$slug];
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }
        Cache::clear();
    },
];
