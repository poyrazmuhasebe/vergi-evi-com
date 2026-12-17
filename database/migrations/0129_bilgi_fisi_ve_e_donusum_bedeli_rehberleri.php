<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * /rehber/bilgi-fisi-kalkiyor-2027 ve /rehber/mali-musavir-e-donusum-bedeli sayfaları (database/content/rehberler.php). İdempotent;
 * SQLite ve MySQL uyumlu.
 *  - Sayfa YALNIZ yoksa eklenir; var olan, panelden kapatılmış ya da düzenlenmiş sayfaya dokunulmaz.
 *  - Rehber konusu (kart-degerleri.php rehber_konulari): konu yoksa açılır; sayfanın category_id'si yalnız boşsa atanır.
 *  - seo_meta: page:<slug> kaydı yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den yazılır.
 *  - Kâğıt fatura, şahıs şirketi ve limited şirket rehberlerindeki bilgi fişi cümleleri: 598 Sıra No.lu Tebliğ yazar kasa fişini
 *    kaldırmaz, kalkan bilgi fişinin e-Belge yerine geçme halleridir; cümleler buna göre düzelir ve yeni rehbere bağlanır.
 *    Sayfa YALNIZ bir önceki varsayılanla birebir aynıysa güncellenir; panelden düzenlenmişse audit_log'a not düşülür.
 *  - Sitemap pages tablosundan kendiliğinden üretilir; önbellek temizlenir.
 */
return [
    'description' => 'Bilgi fişi (598 Sıra No.lu Tebliğ) ve mali müşavir e-dönüşüm bedeli rehberleri; üç rehberde bilgi fişi cümlesi düzeltmesi',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        $kd = require dirname(__DIR__) . '/content/kart-degerleri.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $notlar = [];

        foreach (['bilgi-fisi-kalkiyor-2027', 'mali-musavir-e-donusum-bedeli'] as $slug) {
            if (!isset($rehber[$slug])) {
                continue;
            }
            [$title, $html, $order] = $rehber[$slug];
            if (!$db->fetch("SELECT id FROM pages WHERE slug = ? AND section = 'rehber'", [$slug])) {
                $db->insert('pages', ['slug' => $slug, 'section' => 'rehber', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                    'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
            }

            foreach ($kd['rehber_konulari'] ?? [] as [$kslug, $kad, $ksira, $sayfalar]) {
                if (!in_array($slug, $sayfalar, true)) {
                    continue;
                }
                $cid = (int) $db->value("SELECT id FROM page_categories WHERE section = 'rehber' AND slug = ?", [$kslug]);
                if ($cid === 0) {
                    $cid = (int) $db->insert('page_categories', ['section' => 'rehber', 'slug' => $kslug, 'name' => $kad, 'sort_order' => $ksira,
                        'created_at' => $now, 'updated_at' => $now]);
                }
                if ($cid > 0) {
                    $db->query("UPDATE pages SET category_id = ? WHERE slug = ? AND section = 'rehber' AND category_id IS NULL", [$cid, $slug]);
                }
                break;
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

        // Bilgi fişi cümlesi düzelen rehberler: slug => bir önceki varsayılanın sha256'sı (satır sonu normalleştirilmiş, sondaki boşluk kırpılmış)
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));
        $sha = static fn (?string $t): string => hash('sha256', $norm($t));
        $oncekiler = [
            'kagit-fatura-kalkiyor-2027' => '04b97b125b32141238e942a4e63d68ca57c310037f0a29155f3ab84bee3a2586',
            'sahis-sirketi-nasil-kurulur' => 'da6d455a12c903bffbed89529234553a005a324582e6bf6ffb33e19270765893',
            'limited-sirket-nasil-kurulur' => '37bcfa35f4cb6fe6f2a5d36de143af4e9cfe974a74ec1ebdd62db293c04f5876',
        ];
        foreach ($oncekiler as $slug => $eski) {
            $yeni = (string) ($rehber[$slug][1] ?? '');
            $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = 'rehber'", [$slug]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            if ($sha($row['content']) === $eski) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $notlar[] = "/rehber/{$slug} içeriği panelden değiştirilmiş; bilgi fişi cümlesini (yazar kasa fişi kalkmıyor, kalkan bilgi fişinin "
                    . 'e-Belge yerine geçme halleri) düzeltip /rehber/bilgi-fisi-kalkiyor-2027 bağlantısını elle ekleyin (database/content/rehberler.php)';
            }
        }

        foreach ($notlar as $not) {
            $detay = mb_substr('0129: ' . $not, 0, 500);
            // Göç yeniden çalışırsa aynı not ikinci kez düşülmez
            if ($db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                continue;
            }
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay,
                'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0129 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
