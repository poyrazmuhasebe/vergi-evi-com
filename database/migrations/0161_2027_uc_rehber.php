<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\PageImages;

/*
 * 2027 hazırlığı: üç yeni rehber (2027'de değişenler, yıl sonu ve yıl başı kontrol listesi, taksilerde hasılat esaslı vergilendirme).
 * İdempotent; SQLite ve MySQL uyumlu.
 *  - Rehberler YALNIZ yoksa eklenir; konu (rehber_konulari) yoksa açılır; seo_meta yoksa yazılır; bant ve kapanış media kayıtları eklenir.
 *  - Üç eski rehbere eklenen iç bağlantı YALNIZ önceki varsayılan metne uygulanır; panelden yazılmışsa dokunulmaz, audit_log'a tek not
 *    düşer. Yalnız bağlantı eklendiği için "Son güncelleme" tarihi ilerlemez.
 */
return [
    'description' => '2027 değişiklikleri, yıl sonu kontrol listesi ve taksi hasılat usulü rehberleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $icerik = dirname(__DIR__) . '/content/';
        $rehberler = require $icerik . 'rehberler.php';
        $konular = (require $icerik . 'kart-degerleri.php')['rehber_konulari'] ?? [];
        $seolar = require $icerik . 'seo.php';
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));

        foreach (['2027de-neler-degisiyor', 'yil-sonu-ve-yil-basi-muhasebe-islemleri-2027', 'taksi-hasilat-esasli-vergilendirme-2027'] as $slug) {
            if (!isset($rehberler[$slug])) {
                continue;
            }
            [$title, $html, $order] = $rehberler[$slug];
            if (!$db->fetch("SELECT id FROM pages WHERE slug = ? AND section = 'rehber'", [$slug])) {
                $db->insert('pages', ['slug' => $slug, 'section' => 'rehber', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                    'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
            }
            foreach ($konular as [$kslug, $kad, $ksira, $sayfalar]) {
                if (!in_array($slug, $sayfalar, true)) {
                    continue;
                }
                $cid = (int) $db->value("SELECT id FROM page_categories WHERE section = 'rehber' AND slug = ?", [$kslug]);
                if ($cid === 0) {
                    $cid = (int) $db->insert('page_categories', ['section' => 'rehber', 'slug' => $kslug, 'name' => $kad, 'sort_order' => $ksira,
                        'created_at' => $now, 'updated_at' => $now]);
                }
                $db->query("UPDATE pages SET category_id = ? WHERE slug = ? AND section = 'rehber' AND category_id IS NULL", [$cid, $slug]);
                break;
            }
            $seo = $seolar['page:' . $slug] ?? null;
            if ($seo !== null && !$db->fetch('SELECT id FROM seo_meta WHERE route_key = ?', ['page:' . $slug])) {
                $db->insert('seo_meta', ['route_key' => 'page:' . $slug, 'title' => $seo[0], 'description' => $seo[1], 'updated_at' => $now]);
            }
        }

        // Önceki varsayılan metinlerin özetleri: iç bağlantı eklenen rehberler
        $onceki = [
            'asgari-ucret-2027-degisen-tutarlar' => 'a780e860a3d890e696d149b072c57138b91f28038520e8755d1c360ebdfaca47',
            'bilanco-esasina-gecis-2027' => '9957563b0d113ecb71af67861427a118ba6093a29a1bb8fda252da649bbdde7c',
            'kagit-fatura-kalkiyor-2027' => '6737e253f59b63f60af549702d41871de8450e45a2cff04c95961795c5f89f7f',
        ];
        foreach ($onceki as $slug => $ozet) {
            $yeni = (string) ($rehberler[$slug][1] ?? '');
            $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = 'rehber'", [$slug]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            if (hash('sha256', $norm($row['content'])) === $ozet) {
                $db->update('pages', ['content' => $yeni], 'id = :id', ['id' => $row['id']]);
                continue;
            }
            $detay = '0161: /rehber/' . $slug . ' içeriği panelden değiştirilmiş; yeni 2027 rehberlerine iç bağlantıyı elle ekleyin';
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
        }
        PageImages::seed($db);
        Cache::clear();
    },
];
