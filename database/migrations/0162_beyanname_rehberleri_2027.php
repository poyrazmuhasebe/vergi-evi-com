<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\PageImages;

/*
 * Mart 2027 beyannamesi için iki rehber (2026 gelirleri): /rehber/kira-geliri-beyannamesi-2027 ve /rehber/ucretli-yillik-beyanname-2027.
 * İdempotent; SQLite ve MySQL uyumlu.
 *  - Rehber YALNIZ yoksa eklenir; konu (rehber_konulari) yoksa açılır, konusu olmayan sayfaya atanır; seo_meta yoksa yazılır.
 *    Var olan sayfaya, konuya ve SEO kaydına dokunulmaz.
 *  - Başlık bandı ve kapanış fotoğraflarının media kayıtları eklenir (App\Core\PageImages; dosyası olmayan yer basılmaz).
 *  - Kira geliri aracının içeriği: "istisna için beyanın süresinde yapılması gerekir" cümlesi düzeltilir (idare tespit etmeden kendiliğinden
 *    geç beyan eden istisnadan yararlanır). Yalnız önceki varsayılanı ya da kodla son eşitlenen değeri taşıyorsa; panelden yazılmışsa
 *    dokunulmaz, audit_log'a tek not düşer.
 *  - Araç sayfalarından bağlantı database/content/ilgili-sayfalar.php'den okunur, göç gerektirmez.
 */
return [
    'description' => 'Mart 2027 beyannamesi: kira geliri ve ücretli rehberleri, kira aracında istisna cümlesi',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $icerik = dirname(__DIR__) . '/content/';
        $rehberler = require $icerik . 'rehberler.php';
        $seolar = require $icerik . 'seo.php';
        $konular = (require $icerik . 'kart-degerleri.php')['rehber_konulari'] ?? [];
        foreach (['kira-geliri-beyannamesi-2027', 'ucretli-yillik-beyanname-2027'] as $slug) {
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
        PageImages::seed($db);

        $arac = 'kira-geliri-vergisi-hesaplama';
        $f = ROOT_PATH . '/app/tools/kirageliri/meta.php';
        $row = $db->fetch('SELECT id, content FROM tools WHERE slug = ?', [$arac]);
        if ($row && is_file($f)) {
            $ozet = static fn (?string $t): string => hash('sha256', rtrim(str_replace("\r\n", "\n", (string) $t)));
            $yeni = (string) (CodeSync::codeValues(((array) require $f) + ['module' => 'kirageliri'])['content'] ?? '');
            $simdi = $ozet($row['content']);
            if ($yeni !== '' && $simdi !== $ozet($yeni)) {
                if ($simdi === 'a2793885543f2ca82f092be0e717a7b37e4f77e5e9f41b3d9696db016ae653e8'
                    || $db->value("SELECT hash FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$arac]) === $simdi) {
                    $db->update('tools', ['content' => $yeni, 'updated_at' => $now, 'content_updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                    $db->delete('code_sync', "tool_slug = ? AND field = 'content'", [$arac]);
                    $db->insert('code_sync', ['tool_slug' => $arac, 'field' => 'content', 'hash' => $ozet($yeni), 'synced_at' => $now]);
                } else {
                    $detay = '0162: ' . $arac . ' içeriği panelden değiştirilmiş; geç beyan edenin konut istisnası cümlesini elle düzeltin (Kod ile eşitle)';
                    if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                        $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
                    }
                }
            }
        }
        Cache::clear();
    },
];
