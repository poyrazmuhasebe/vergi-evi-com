<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Eksik oran sayfaları (dalga AA, eleştiri 3; docs/planlar/dalga-aa.md). İdempotent; SQLite ve MySQL uyumlu.
 *  - pages (section oranlar): yasal-faiz-orani, reeskont-ve-avans-faiz-orani, kredi-karti-azami-faiz-oranlari, tcmb-doviz-kurlari,
 *    memur-ve-emekli-zam-oranlari — database/content/oranlar.php'den, YALNIZ sayfa yoksa (0057 kalıbı). Var olan (panelden açılmış ya da
 *    düzenlenmiş) sayfaya dokunulmaz.
 *  - Kategori: database/content/oran-kategorileri.php'deki (section, slug) kategorisi panelde hâlâ varsa ve sayfanın category_id'si
 *    boşsa atanır (0067 kuralı); kategori panelden silinmişse sayfa kategorisiz kalır (menüde "Diğer").
 *  - Gelen iç bağlantılar (içerik değişikliği, sha256 korumalı; 0064 kalıbı): ilgili araçların (döviz çevirici, reeskont, yasal faiz,
 *    kredi kartı, emekli zammı, memur zammı) content alanı ve parametre merkezi / memur maaş katsayıları sayfaları YALNIZ mevcut metin
 *    bir önceki varsayılanla birebir aynıysa yeni metne güncellenir; panelden düzenlenmişse audit_log'a not düşülür.
 *  - Sitemap (SeoController: pages tablosundan, is_active; lastmod = içerik tarihi) ve IndexNow (yayinla.sh: son bildirimden sonra
 *    lastmod'u ilerleyen URL'ler; yeni sayfalar ve content_updated_at'i ilerleyen araçlar) ayrıca kayıt gerektirmez; site araması
 *    Sayfalar sağlayıcısıyla (pages imzası) ve OranSatirlari ile (tablo satırları) kendiliğinden yeniden dizinler. Önbellek temizlenir.
 */
return [
    'description' => 'Eksik oran sayfaları: yasal faiz, reeskont/avans, kredi kartı azami faiz, TCMB döviz kurları, memur ve emekli zam oranları',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        $kat = require dirname(__DIR__) . '/content/oran-kategorileri.php';

        // 1) Sayfalar (yalnız yoksa) + kategori
        $yeni = ['yasal-faiz-orani', 'reeskont-ve-avans-faiz-orani', 'kredi-karti-azami-faiz-oranlari', 'tcmb-doviz-kurlari', 'memur-ve-emekli-zam-oranlari'];
        $katOf = [];
        foreach ($kat['kategoriler']['oranlar'] ?? [] as [$kslug, , , $sayfalar]) {
            foreach ($sayfalar as $s) {
                $katOf[$s] = $kslug;
            }
        }
        foreach ($yeni as $slug) {
            if (!isset($oranlar[$slug])) {
                continue;
            }
            [$title, $html, $order] = $oranlar[$slug];
            if (!$db->fetch('SELECT id FROM pages WHERE slug = ?', [$slug])) {
                $db->insert('pages', ['slug' => $slug, 'section' => 'oranlar', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                    'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
            }
            if (isset($katOf[$slug])) {
                $cid = (int) $db->value('SELECT id FROM page_categories WHERE section = ? AND slug = ?', ['oranlar', $katOf[$slug]]);
                if ($cid > 0) {
                    $db->query('UPDATE pages SET category_id = ? WHERE slug = ? AND section = ? AND category_id IS NULL', [$cid, $slug, 'oranlar']);
                }
            }
        }

        // 2) Oran sayfalarında gelen bağlantı: slug => bir önceki varsayılan içeriğin sha256 özeti
        $sayfalar = [
            'parametre-merkezi' => 'e12cab9057c102ab9b512dea290c5bd827a34e1ac8ea9964b97c974ef6962989',
            'memur-maas-katsayilari' => 'af49031f90a734ec3a7bf421795c2a40a37cb5f064f600d1fd7241dc8a018f6a',
        ];
        foreach ($sayfalar as $slug => $onceki) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ? AND section = ?', [$slug, 'oranlar']);
            if (!$row || !isset($oranlar[$slug])) {
                continue;
            }
            $yeniMetin = (string) $oranlar[$slug][1];
            $cur = $sha($row['content']);
            if ($cur === $sha($yeniMetin)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('pages', ['content' => $yeniMetin, 'updated_at' => $now], 'slug = :s AND section = :sec', ['s' => $slug, 'sec' => 'oranlar']);
            } else {
                $notlar[] = "/oranlar/{$slug} içeriği panelden değiştirilmiş; yeni oran sayfalarına bağlantıyı elle ekleyin (database/content/oranlar.php)";
            }
        }

        // 3) Araç içeriklerinde gelen bağlantı: slug => [modül, bir önceki varsayılan content sha256]
        $araclar = [
            'doviz-cevirici' => ['dovizcevirici', 'd87f75532c51b5e952ad3df48046e664f715c41bc68fb79c26d62d0eb36f53cb'],
            'reeskont-hesaplama' => ['reeskont', '35afa717e389b4bc13105a4b06f9711eb420f8f92262e3b28efbcbfe72686ab3'],
            'yasal-faiz-hesaplama' => ['yasalfaiz', 'c2cbbfed73b4a23eba9678b68e95b86f974a0ce8263285047470bbe08651e6dc'],
            'kredi-karti-gecikme-faizi-hesaplama' => ['kredikarti', '7cacb1803dbae6b24dbf9dac16747aec871f6dad38f3dced48f242a4eacc6a62'],
            'emekli-zammi-hesaplama' => ['emeklizam', '702d9e965f149f68e11c337a0d703cd8ff72cd3a41fd9858d317d97d10b04735'],
            'memur-maas-zammi-hesaplama' => ['memurzam', '78c57a669fbe98058aaf37280b6ebb133e96a84437c34368a48c6e33a5df251c'],
        ];
        foreach ($araclar as $slug => [$modul, $onceki]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT content FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $yeniMetin = (string) ((require $f)['content'] ?? '');
            $cur = $sha($row['content']);
            if ($yeniMetin === '' || $cur === $sha($yeniMetin)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('tools', ['content' => $yeniMetin, 'updated_at' => $now, 'content_updated_at' => $now], 'slug = :s', ['s' => $slug]);
            } else {
                $notlar[] = "{$slug} içeriği panelden değiştirilmiş; ilgili oran sayfası bağlantısını elle ekleyin (Kod ile eşitle)";
            }
        }

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0070: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0070 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
