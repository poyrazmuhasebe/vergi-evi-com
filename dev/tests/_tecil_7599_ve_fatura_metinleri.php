<?php
declare(strict_types=1);

/**
 * Migration 0111 (araç metinleri) ve 0112 (oran/rehber sayfaları, site tanımı, kaynak ayarları): eski varsayılanı taşıyan alan
 * güncellenir, panelden değiştirilmiş alana dokunulmaz ve not düşülür, ikinci koşu bir şey değiştirmez.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;
use App\Core\Settings;

$tkDb = Database::instance();
$tk111 = require ROOT_PATH . '/database/migrations/0111_aralik_2026_mevzuati_arac_metinleri.php';
$tk112 = require ROOT_PATH . '/database/migrations/0112_tecil_ve_fatura_sayfalari_site_tanimi_ve_kaynak_ayarlari.php';
$tk111Src = (string) file_get_contents(ROOT_PATH . '/database/migrations/0111_aralik_2026_mevzuati_arac_metinleri.php');
$tkMeta = static fn (string $m): array => (array) require APP_PATH . '/tools/' . $m . '/meta.php';
$tkNorm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
$tkSha = static fn (?string $s): string => hash('sha256', $tkNorm($s));

// Önceki varsayılan: yeni metinden geri kurulur, 0111'deki özetle aynı olmalı
$tkVergiYeni = (string) $tkMeta('vergitecil')['content'];
$tkIcraAd = (string) $tkMeta('icramasrafi')['name'];
$eq('0111: icra masrafı adının önceki özeti sabit yıllı addır; yeni ad yılsızdır', [
    str_contains($tk111Src, "'name' => '" . $tkSha('İcra Masrafı Hesaplama 2026 (Harç, Tahsil, Cezaevi Harcı)') . "'"),
    str_contains($tkIcraAd, '2026'),
], [true, false]);

$tkDb->pdo()->beginTransaction();
try {
    $tkDb->query('UPDATE tools SET name = ?, content_updated_at = ? WHERE slug = ?', ['İcra Masrafı Hesaplama 2026 (Harç, Tahsil, Cezaevi Harcı)', '2026-01-01 00:00:00', 'icra-masrafi-hesaplama']);
    $tkDb->query("DELETE FROM code_sync WHERE tool_slug IN ('icra-masrafi-hesaplama', 'tecil-faizi-hesaplama')");
    $tkDb->query('UPDATE tools SET content = ? WHERE module = ?', ['Panelde yazılmış içerik', 'vergitecil']);
    $tkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['6183 s.K. md. 48 (7582 s.K.), 11414 s. CK, SGK 2026/15 Genelgesi', 'sgk_tecil_kaynak']);
    $tkDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['Panelde yazılmış tanım', 'home_tanim']);
    $tkDb->query('UPDATE pages SET title = ? WHERE slug = ? AND section = ?', ['Ticaret Sicili Harçları 2026: Tescil Harcı, TTSG İlanı ve Oda Ücretleri', 'ticaret-sicili-harclari', 'oranlar']);
    $tkNot = (int) $tkDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0111:%' OR detail LIKE '0112:%'");

    ($tk111['up'])($tkDb);
    ($tk112['up'])($tkDb);
    Settings::flush();
    $tkIcra = $tkDb->fetch('SELECT name, content_updated_at FROM tools WHERE slug = ?', ['icra-masrafi-hesaplama']);
    $tkSonuc = [
        $tkIcra['name'] ?? null,
        ($tkIcra['content_updated_at'] ?? '') === '2026-01-01 00:00:00', // ad değişikliği tarih ilerletmez
        $tkDb->value('SELECT content FROM tools WHERE module = ?', ['vergitecil']),
        $tkDb->value('SELECT svalue FROM settings WHERE skey = ?', ['sgk_tecil_kaynak']),
        $tkDb->value('SELECT svalue FROM settings WHERE skey = ?', ['home_tanim']),
        $tkDb->value('SELECT title FROM pages WHERE slug = ? AND section = ?', ['ticaret-sicili-harclari', 'oranlar']),
        (int) $tkDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0111:%' OR detail LIKE '0112:%'") - $tkNot,
    ];
    ($tk111['up'])($tkDb);
    ($tk112['up'])($tkDb);
    $tkSonuc[] = $tkDb->value('SELECT name FROM tools WHERE slug = ?', ['icra-masrafi-hesaplama']) === $tkIcraAd;
    $eq('0111/0112: eski varsayılan güncellenir, panel değeri korunup not düşülür, idempotent', $tkSonuc, [
        $tkIcraAd, true, 'Panelde yazılmış içerik', '6183 s.K. md. 48 (7582 s.K.), 11414 s. CK, SGK 2026/15 ve 2026/24 Genelgeleri',
        'Panelde yazılmış tanım', 'Ticaret Sicili Harçları: Tescil Harcı, TTSG İlanı ve Oda Ücretleri', 2, true,
    ]);
} finally {
    $tkDb->pdo()->rollBack();
    Settings::flush();
    App\Core\Cache::clear();
}
$eq('0111: vergitecil içeriğinde %18 özel tecil (B-21) ve SGK 2026/24 var', [
    str_contains($tkVergiYeni, 'Seri: B Sıra No: 21'), str_contains($tkVergiYeni, '05.02.2027'), str_contains((string) $tkMeta('sgktecil')['content'], '2026/24'),
], [true, true, true]);
