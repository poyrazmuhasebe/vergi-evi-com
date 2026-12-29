<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;

/*
 * /rehber/elektronik-pay-ve-karar-defteri-etds sayfası (database/content/rehberler.php). İdempotent; SQLite ve MySQL uyumlu.
 *  - Sayfa YALNIZ yoksa eklenir; var olan, panelden kapatılmış ya da düzenlenmiş sayfaya dokunulmaz.
 *  - Rehber konusu (kart-degerleri.php rehber_konulari): konu yoksa açılır; sayfanın category_id'si yalnız boşsa atanır.
 *  - seo_meta: page:<slug> kaydı yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den yazılır.
 *  - Limited şirket ve e-dönüşüm bedeli rehberleri: 1.1.2026'dan itibaren kurulan şirketlerde pay ve genel kurul defterinin kâğıt
 *    tutulamadığı yazılır, yeni rehbere bağlanır. Sayfa YALNIZ bir önceki varsayılanla birebir aynıysa güncellenir; panelden
 *    düzenlenmişse audit_log'a not düşülür.
 *  - Şirket kuruluş masrafı aracı: içerik ve SSS'ye defter tasdik uyarısı (meta.php). Alan yalnız önceki varsayılanı ya da kodla son
 *    eşitlenen değeri (code_sync) taşıyorsa değişir; panelden yazılmışsa not düşer.
 *  - Sitemap pages tablosundan kendiliğinden üretilir; önbellek temizlenir.
 */
return [
    'description' => 'Elektronik pay ve karar defteri (ETDS) rehberi; limited şirket ve e-dönüşüm bedeli rehberlerinde defter cümleleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        $kd = require dirname(__DIR__) . '/content/kart-degerleri.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $slug = 'elektronik-pay-ve-karar-defteri-etds';

        if (isset($rehber[$slug])) {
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

        // slug => bir önceki varsayılanın sha256'sı (satır sonu normalleştirilmiş, sondaki boşluk kırpılmış)
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));
        $not = static function (string $detay) use ($db, $now): void {
            $detay = mb_substr($detay, 0, 500);
            // Göç yeniden çalışırsa aynı not ikinci kez düşülmez
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
                if (PHP_SAPI === 'cli') {
                    fwrite(STDERR, $detay . "\n");
                }
            }
        };
        $oncekiler = [
            'limited-sirket-nasil-kurulur' => '99aa7c374b860513d3438cf69421310480216ca8385d385abad6fb5d2c932a84',
            'mali-musavir-e-donusum-bedeli' => 'b77677796b0759feb52be05535a3e72c9c57ad546f2913afa77c7232d1e1d6d8',
        ];
        foreach ($oncekiler as $s => $eski) {
            $yeni = (string) ($rehber[$s][1] ?? '');
            $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = 'rehber'", [$s]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            if (hash('sha256', $norm($row['content'])) === $eski) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                continue;
            }
            $not("0152: /rehber/{$s} içeriği panelden değiştirilmiş; 1.1.2026'dan itibaren kurulan şirketlerde pay ve genel kurul "
                . "defterinin elektronik tutulduğunu yazıp /rehber/{$slug} bağlantısını elle ekleyin (database/content/rehberler.php)");
        }

        $arac = 'sirket-kurulus-masrafi-hesaplama';
        $f = ROOT_PATH . '/app/tools/sirketkurulus/meta.php';
        $row = $db->fetch('SELECT id, content, faq_json FROM tools WHERE slug = ?', [$arac]);
        if ($row && is_file($f)) {
            $kod = CodeSync::codeValues(((array) require $f) + ['module' => 'sirketkurulus']);
            $alanlar = [
                'content' => 'ab9bd79b85ae610a43e8bc51b78b875afd3c3fbd56d998686ba2e518d70c035e',
                'faq_json' => '5a57d7b757cec087c762bcbbcece55c83c15d9040cb1977b304456c9dda3fee8',
            ];
            foreach ($alanlar as $alan => $eski) {
                $yeni = (string) ($kod[$alan] ?? '');
                if ($yeni === '' || $norm($row[$alan]) === $norm($yeni)) {
                    continue;
                }
                $ozet = hash('sha256', $norm($row[$alan]));
                $eslenen = $db->value('SELECT hash FROM code_sync WHERE tool_slug = ? AND field = ?', [$arac, $alan]);
                if ($ozet !== $eski && $eslenen !== $ozet) {
                    $not("0152: {$arac} aracının " . CodeSync::FIELDS[$alan] . ' alanı panelden değiştirilmiş; defter tasdik uyarısı uygulanmadı. '
                        . 'Önerilen metin aracın meta.php dosyasında (Kod ile eşitle).');
                    continue;
                }
                $db->update('tools', [$alan => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$arac, $alan]);
                $db->insert('code_sync', ['tool_slug' => $arac, 'field' => $alan, 'hash' => hash('sha256', $norm($yeni)), 'synced_at' => $now]);
            }
        }
        Cache::clear();
    },
];
