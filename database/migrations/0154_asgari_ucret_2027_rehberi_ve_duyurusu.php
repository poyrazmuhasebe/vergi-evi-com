<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;

/*
 * 2027 asgari ücreti açıklandı: rehber sayfası, site duyurusu ve eski "henüz açıklanmadı" metinleri. İdempotent; SQLite ve MySQL uyumlu.
 *  - /rehber/asgari-ucret-2027-degisen-tutarlar YALNIZ yoksa eklenir; konu (rehber_konulari) yoksa açılır; seo_meta yoksa yazılır.
 *  - Duyuru şeridi: aynı başlık ve başlangıçla kayıt yoksa eklenir; bitiş saatinde kendiliğinden kalkar.
 *  - /oranlar/asgari-ucret içeriği ve asgari ücret aracının SSS'si YALNIZ önceki varsayılanı taşıyorsa güncellenir; panelden
 *    yazılmışsa dokunulmaz, audit_log'a tek not düşer.
 *  - Hesap parametresi değişmez: bordro araçları 2027 tutarını karar Resmî Gazete'de yayımlanınca alır.
 */
return [
    'description' => '2027 asgari ücret rehberi, site duyurusu ve asgari ücret sayfalarında açıklanan tutar',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $slug = 'asgari-ucret-2027-degisen-tutarlar';
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));
        $not = static function (string $detay) use ($db, $now): void {
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
        };

        $rehber = (require dirname(__DIR__) . '/content/rehberler.php')[$slug] ?? null;
        if ($rehber !== null) {
            [$title, $html, $order] = $rehber;
            if (!$db->fetch("SELECT id FROM pages WHERE slug = ? AND section = 'rehber'", [$slug])) {
                $db->insert('pages', ['slug' => $slug, 'section' => 'rehber', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                    'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
            }
            foreach ((require dirname(__DIR__) . '/content/kart-degerleri.php')['rehber_konulari'] ?? [] as [$kslug, $kad, $ksira, $sayfalar]) {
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
            $seo = (require dirname(__DIR__) . '/content/seo.php')['page:' . $slug] ?? null;
            if ($seo !== null && !$db->fetch('SELECT id FROM seo_meta WHERE route_key = ?', ['page:' . $slug])) {
                $db->insert('seo_meta', ['route_key' => 'page:' . $slug, 'title' => $seo[0], 'description' => $seo[1], 'updated_at' => $now]);
            }
        }

        $duyuru = ['baslik' => '2027 asgari ücreti net 36.521,10 TL oldu', 'baslangic' => '2026-12-22 00:00:00'];
        if (!$db->value('SELECT 1 FROM duyurular WHERE baslik = ? AND baslangic = ?', [$duyuru['baslik'], $duyuru['baslangic']])) {
            $db->insert('duyurular', $duyuru + ['ust_baslik' => 'Yeni açıklandı',
                'metin' => 'Brüt 42.966,00 TL, artış %30,08. 1 Ocak 2027\'de başlıyor. Şartları sağlayan işverene çalışan başına aylık 2.270 TL destek açıklandı.',
                'link_url' => '/rehber/' . $slug, 'link_metni' => 'Maliyet ve değişen tutarlar', 'tema' => 'genel', 'kapsam' => 'tum',
                'bitis' => '2026-12-30 00:00:00', 'kapatilabilir' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        $yeni = (string) ((require dirname(__DIR__) . '/content/oranlar.php')['asgari-ucret'][1] ?? '');
        $row = $db->fetch("SELECT id, content FROM pages WHERE slug = 'asgari-ucret' AND section = 'oranlar'");
        if ($row && $yeni !== '' && $norm($row['content']) !== $norm($yeni)) {
            if (hash('sha256', $norm($row['content'])) === 'a821e721974b54769cd080101c0453ac6df3ee96f0cc795e6f41f33e2d6aebc9') {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $not('0154: /oranlar/asgari-ucret içeriği panelden değiştirilmiş; açıklanan 2027 tutarını ve /rehber/' . $slug . ' bağlantısını elle ekleyin');
            }
        }

        $arac = 'asgari-ucret-hesaplama';
        $f = ROOT_PATH . '/app/tools/asgariucret/meta.php';
        $row = $db->fetch('SELECT id, faq_json FROM tools WHERE slug = ?', [$arac]);
        if ($row && is_file($f)) {
            $sss = (string) (CodeSync::codeValues(((array) require $f) + ['module' => 'asgariucret'])['faq_json'] ?? '');
            $ozet = hash('sha256', $norm($row['faq_json']));
            if ($sss !== '' && $norm($row['faq_json']) !== $norm($sss)) {
                if ($ozet === '077ec928c5dd77a7a530affb29547dea7df1693467e85efad476438539d235d2'
                    || $db->value("SELECT hash FROM code_sync WHERE tool_slug = ? AND field = 'faq_json'", [$arac]) === $ozet) {
                    $db->update('tools', ['faq_json' => $sss, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                    $db->delete('code_sync', "tool_slug = ? AND field = 'faq_json'", [$arac]);
                    $db->insert('code_sync', ['tool_slug' => $arac, 'field' => 'faq_json', 'hash' => hash('sha256', $norm($sss)), 'synced_at' => $now]);
                } else {
                    $not('0154: ' . $arac . ' aracının SSS alanı panelden değiştirilmiş; 2027 asgari ücret yanıtını elle güncelleyin (Kod ile eşitle)');
                }
            }
        }
        Cache::clear();
    },
];
