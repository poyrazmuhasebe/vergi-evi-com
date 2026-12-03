<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Seo;
use App\Core\Tools;

/*
 * Teknik SEO (2026-12, docs/seo/SEO_PLANI.md Departman A):
 *  - tools.content_updated_at: yalnız içerik/SSS/açıklama değişince güncellenen tarih (sitemap lastmod, JSON-LD dateModified);
 *    tools.updated_at her satır güncellemesinde (sıra, menü etiketi, toplu içe aktarma) değiştiği için güvenilir değildi.
 *  - pages.published_at: Article datePublished.
 *    İlk değerler koda gömülmez: Seo::backfillContentDates() o ortamın git geçmişinden okur (meta.php'nin son commit tarihi;
 *    sayfa slug'ının içerik dosyasına ilk eklendiği commit), git yoksa dosya zamanı / updated_at. Yalnız boş olanlar doldurulur.
 *  - Yıllı oran adresleri yılsız kalıcı adrese (Seo::MOVED_PAGES): pages.slug ve seo_meta route_key taşınır (yeni slug zaten
 *    varsa dokunulmaz), sayfa içeriklerindeki iç bağlantılar yeni adrese çevrilir. Eski adres PageController'da 301 verir.
 *  - org_same_as ayarı (Organization sameAs; boş — profiller açılınca satır başına bir adres).
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Teknik SEO: tools.content_updated_at, pages.published_at, yılsız oran adresleri, org_same_as ayarı',
    'up' => static function (Database $db): void {
        $has = static function (string $table, string $col) use ($db): bool {
            try {
                $db->value('SELECT ' . $col . ' FROM ' . $table . ' LIMIT 1');
                return true;
            } catch (\Throwable) {
                return false;
            }
        };
        if (!$has('tools', 'content_updated_at')) {
            $db->pdo()->exec('ALTER TABLE tools ADD COLUMN content_updated_at DATETIME NULL');
        }
        if (!$has('pages', 'published_at')) {
            $db->pdo()->exec('ALTER TABLE pages ADD COLUMN published_at DATETIME NULL');
        }

        foreach (Seo::MOVED_PAGES as $sec => $map) {
            foreach ($map as $old => $new) {
                $oldId = $db->value('SELECT id FROM pages WHERE slug = ? AND section = ?', [$old, $sec]);
                if ($oldId && !$db->value('SELECT 1 FROM pages WHERE slug = ?', [$new])) {
                    $db->query('UPDATE pages SET slug = ? WHERE id = ?', [$new, (int) $oldId]);
                }
                if ($db->value('SELECT 1 FROM seo_meta WHERE route_key = ?', ['page:' . $old])
                    && !$db->value('SELECT 1 FROM seo_meta WHERE route_key = ?', ['page:' . $new])) {
                    $db->query('UPDATE seo_meta SET route_key = ? WHERE route_key = ?', ['page:' . $new, 'page:' . $old]);
                }
                // Sayfa içeriklerindeki iç bağlantılar (araç içerikleri meta.php'den eşitlenir; orada kodda düzeltilir)
                foreach ($db->fetchAll('SELECT id, content FROM pages WHERE content LIKE ?', ['%/' . $sec . '/' . $old . '%']) as $p) {
                    $c = (string) preg_replace('#(["\'])/' . preg_quote($sec, '#') . '/' . preg_quote($old, '#') . '(?=["\'\#?])#',
                        '$1/' . $sec . '/' . $new, (string) $p['content']);
                    if ($c !== $p['content']) {
                        $db->query('UPDATE pages SET content = ? WHERE id = ?', [$c, (int) $p['id']]);
                    }
                }
            }
        }

        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', ['org_same_as'])) {
            $db->insert('settings', ['skey' => 'org_same_as', 'svalue' => '', 'sgroup' => 'genel',
                'label' => 'Kurumsal profil adresleri (Organization sameAs; satır başına bir https:// adres; boşsa basılmaz)',
                'stype' => 'textarea', 'sort_order' => 2, 'updated_at' => Database::now()]);
        }

        Seo::backfillContentDates($db);
        Tools::flush();
        Cache::clear();
    },
];
