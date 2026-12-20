<?php
declare(strict_types=1);

/**
 * Site Adı Portal bağlantısı: alt bilgideki "Kurumsal" sütunu ve Hakkımızda bölümü; migration 0133'ün tekrarlanabilirliği ve
 * panelden düzenlenmiş Hakkımızda'ya dokunmaması — dev/test-araclar.php tarafından yüklenir.
 */

use App\Core\Database;

$pbDb = Database::instance();
$pbUrl = 'https://portal.alanadi.com/';
$pbKurumsal = require ROOT_PATH . '/database/content/kurumsal-sayfalar.php';
$pbKolon = (int) $pbDb->value("SELECT parent_id FROM menu_items WHERE location = 'footer' AND url = '/hakkimizda' ORDER BY id LIMIT 1");
$pbSatir = $pbDb->fetch("SELECT parent_id, label, new_tab, is_active FROM menu_items WHERE location = 'footer' AND url = ?", [$pbUrl]);
$eq('portal: alt bilgide Kurumsal sütununda, aynı sekmede, etkin', [$pbSatir['parent_id'] ?? null, $pbSatir['new_tab'] ?? null, $pbSatir['is_active'] ?? null,
    str_contains((string) ($pbSatir['label'] ?? ''), 'Site Adı Portal')], [$pbKolon, 0, 1, true]);
$pbHtml = (string) $pbKurumsal['hakkimizda'][1];
$eq('portal: Hakkımızda bölümü bağlantılı, reklam dili yok, araçların üyeliksiz kaldığı yazılı', [str_contains($pbHtml, 'href="https://portal.alanadi.com/"'),
    str_contains($pbHtml, 'üyeliksiz'), (bool) preg_match('/ücretsiz deneyin|hemen|kaçırmayın|%\d+ indirim/iu', $pbHtml),
    (string) $pbDb->value("SELECT content FROM pages WHERE slug = 'hakkimizda' AND section = ''") === $pbHtml], [true, true, false, true]);

$pbMig = require ROOT_PATH . '/database/migrations/0133_vergi_evi_portal_baglantisi.php';
$pbMig['up']($pbDb);
$eq('portal: 0133 ikinci kez çalışınca çoğaltmaz', (int) $pbDb->value("SELECT COUNT(*) FROM menu_items WHERE url = ?", [$pbUrl]), 1);
$pbId = (int) $pbDb->value("SELECT id FROM pages WHERE slug = 'hakkimizda' AND section = ''");
$pbDb->update('pages', ['content' => '<p>Panelden yazıldı.</p>'], 'id = :id', ['id' => $pbId]);
$pbMig['up']($pbDb);
$pbMig['up']($pbDb);
$eq('portal: panelden düzenlenmiş Hakkımızda değişmez, not bir kez düşer', [(string) $pbDb->value('SELECT content FROM pages WHERE id = ?', [$pbId]),
    (int) $pbDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0133:%'")], ['<p>Panelden yazıldı.</p>', 1]);
$pbDb->update('pages', ['content' => $pbHtml], 'id = :id', ['id' => $pbId]);
$pbDb->query("DELETE FROM audit_log WHERE detail LIKE '0133:%'");
App\Core\Cache::clear();
