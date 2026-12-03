<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Şirket kuruluşu rehberleri (2026-12): /rehber/sahis-sirketi-nasil-kurulur ve /rehber/limited-sirket-nasil-kurulur
 * (database/content/rehberler.php; SSS içerikte "Sık sorulan sorular" bölümünde, FAQPage PageController::faqFrom ile üretilir).
 *  - pages: sayfa YOKSA eklenir (bölüm, sıra, içerik); var olana (panelden düzenlenmiş olabilir) dokunulmaz.
 *  - seo_meta: page:<slug> kaydı yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den yazılır.
 *  - Mevcut iki rehbere (kâğıt fatura, e-Fatura zorunluluğu) birer bağlantı cümlesi: yalnız içerik bir önceki
 *    varsayılan metinle birebir aynıysa güncellenir (0010 kalıbı); section:rehber SEO metni de yalnız eski varsayılansa.
 * İdempotent.
 */
return [
    'description' => 'Şahıs şirketi ve limited şirket kuruluş rehberleri (sayfa, SEO, iç bağlantılar)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';

        foreach (['sahis-sirketi-nasil-kurulur', 'limited-sirket-nasil-kurulur'] as $slug) {
            if (!isset($rehber[$slug])) {
                continue;
            }
            [$title, $html, $order] = $rehber[$slug];
            if (!$db->value('SELECT 1 FROM pages WHERE slug = ?', [$slug])) {
                $db->insert('pages', ['slug' => $slug, 'section' => 'rehber', 'title' => $title, 'content' => $html,
                    'sort_order' => $order, 'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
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

        // Mevcut rehberlere bağlantı cümlesi: yalnız panelden düzenlenmemişse (önceki varsayılan metnin sha256 özeti).
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $oncekiler = [
            'kagit-fatura-kalkiyor-2027' => ['db7f50491429f7b9447304017ddb9eca1aa75777455a2a97f6dadd6b68dcd708'],
            'e-fatura-e-arsiv-zorunlulugu' => ['e0eefa80ea2cbebdd2ea71221ec6b8cf366bea6744951dffcb8e0acc15643dac'],
        ];
        foreach ($oncekiler as $slug => $hashes) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if ($row && isset($rehber[$slug]) && in_array(hash('sha256', $norm($row['content'])), $hashes, true)) {
                $db->update('pages', ['content' => $rehber[$slug][1], 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }

        // Rehber bölümü SEO metni: eski varsayılan duruyorsa yenisi (şirket kuruluşu eklendi).
        $eski = ['Muhasebe Rehberleri: e-Fatura, e-Arşiv ve Mevzuat',
            'e-Fatura ve e-Arşiv zorunluluğu, e-Arşiv Portal başvurusu ve kâğıt faturanın kalkması gibi konularda mevzuat dayanaklı, tarihli ve adım adım açıklamalar.'];
        if (isset($seo['section:rehber'])) {
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', ['section:rehber']);
            if ($row && (string) $row['title'] === $eski[0] && (string) $row['description'] === $eski[1]) {
                $db->update('seo_meta', ['title' => $seo['section:rehber'][0], 'description' => $seo['section:rehber'][1], 'updated_at' => $now],
                    'id = :id', ['id' => $row['id']]);
            }
        }
        Cache::clear();
    },
];
