<?php
declare(strict_types=1);

/**
 * Araç kısa açıklaması, giriş metni ve kategori açılışının yeni metne taşınması (0101):
 *  - önceki varsayılanı taşıyan alan yeni metne geçer (giriş metninin meta.php'deki ve eski veritabanındaki iki önceki hâli de tanınır);
 *  - panelden değiştirilmiş alan korunur, audit_log'a not düşer; boş giriş metni doldurulmaz;
 *  - kategori açılışı yerinde değişir, içeriğin geri kalanındaki panel düzenlemesi korunur; boş kategori içeriği dosyadakiyle dolar;
 *  - content_updated_at değişmez; ikinci koşu hiçbir şeyi değiştirmez.
 * Test sonunda satırlar ilk hâline döner. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;

$kaDb = Database::instance();
$kaMig = require ROOT_PATH . '/database/migrations/0101_arac_kisa_aciklama_giris_metni_ve_kategori_acilislari.php';
$kaMeta = static fn (string $modul): array => (array) require APP_PATH . '/tools/' . $modul . '/meta.php';
$kaKat = require ROOT_PATH . '/database/content/kategori-icerikleri.php';
$kaAraclar = ['maas-hesaplama', 'kira-stopaji-hesaplama', 'stopaj-hesaplama', 'tevkifat-kodu-bul', 'gelir-vergisi-hesaplama'];
$kaKategoriler = ['vergi-hesaplamalari', 'dogrulama-araclari', 'harc-ve-yargi-giderleri', 'ticari-hesaplamalar'];
$kaIn = static fn (array $l): string => implode(', ', array_fill(0, count($l), '?'));
$kaYedekArac = $kaDb->fetchAll('SELECT slug, short_desc, intro, updated_at, content_updated_at FROM tools WHERE slug IN (' . $kaIn($kaAraclar) . ')', $kaAraclar);
$kaYedekKat = $kaDb->fetchAll('SELECT slug, content FROM tool_categories WHERE slug IN (' . $kaIn($kaKategoriler) . ')', $kaKategoriler);
$kaArac = static fn (string $slug): array => (array) $kaDb->fetch('SELECT short_desc, intro, content_updated_at FROM tools WHERE slug = ?', [$slug]);
$kaKatIcerik = static fn (string $slug): string => str_replace("\r\n", "\n", (string) $kaDb->value('SELECT content FROM tool_categories WHERE slug = ?', [$slug]));
$kaNotSay = static fn (): int => (int) $kaDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0101:%'");

// Önceki varsayılanlar (kaynak dosyalarda değişiklikten önceki metin)
$kaDb->query('UPDATE tools SET short_desc = ?, intro = ?, content_updated_at = ? WHERE slug = ?', [
    'Brüt ücretten SGK, işsizlik, gelir ve damga vergisi kesintileriyle net maaşı aylık hesaplayın.',
    'Brüt ücretten SGK, işsizlik sigortası, gelir vergisi ve damga vergisi kesintilerini düşerek net maaşı 12 ay için kümülatif olarak hesaplayın; işveren maliyetini teşvikli ve teşviksiz görün.',
    '2026-01-02 10:00:00', 'maas-hesaplama']);
// Panelden değiştirilmiş kısa açıklama; giriş metni önceki varsayılan
$kaDb->query('UPDATE tools SET short_desc = ?, intro = ? WHERE slug = ?', ['Panelden yazılmış kısa açıklama.',
    'İşyeri kirasında brüt kira, %20 stopaj ve kiralayana ödenecek net tutarı brütten nete ya da netten brüte hesaplayın; aylık ve dönem toplamlarını görün.', 'kira-stopaji-hesaplama']);
// Boş giriş metni doldurulmaz; kısa açıklama önceki varsayılan
$kaDb->query('UPDATE tools SET short_desc = ?, intro = NULL WHERE slug = ?', [
    'Serbest meslek, kira, telif, inşaat hakedişi, kâr payı ve internet reklam ödemelerinde gelir vergisi stopajını brütten nete ve netten brüte hesaplayın.', 'stopaj-hesaplama']);
// Giriş metninin eski veritabanındaki hâli (meta.php'deki önceki hâlden farklı)
$kaDb->query('UPDATE tools SET intro = ? WHERE slug = ?', [
    'İşin, hizmetin ya da malın adını yazın; e-faturada kullanılacak KDV tevkifat kodunu, tevkifat oranını ve KDV Genel Uygulama Tebliği\'ndeki bölümünü bulun, tek tıkla tevkifat hesabına geçin.', 'tevkifat-kodu-bul']);
// Panelden değiştirilmiş giriş metni
$kaDb->query('UPDATE tools SET intro = ? WHERE slug = ?', ['Panelden yazılmış giriş.', 'gelir-vergisi-hesaplama']);

// Kategoriler: önceki açılış + sonda panel eklemesi; açılışı silinmiş içerik; boş içerik; zaten yeni metin
$kaEskiAcilis = "<h2>Vergi hesaplama araçları hakkında</h2>\n<p>Bu bölümdeki araçlar katma değer vergisi, gelir ve kurumlar vergisi, stopaj, damga vergisi, gayrimenkul ve taşıt vergileri ile vergi cezaları gibi konularda tutarı adım adım hesaplar. Her araç seçilen dönemde yürürlükte olan oran ve tarifeyi kullanır; kullanılan değer, formül ve mevzuat dayanağı aracın sayfasında yazılıdır.</p>";
preg_match('/^<h2>[^\n]*<\/h2>\n<p>[^\n]*<\/p>/u', (string) $kaKat['vergi-hesaplamalari'], $kaYeniAcilis);
$kaDb->query('UPDATE tool_categories SET content = ? WHERE slug = ?', [str_replace($kaYeniAcilis[0], $kaEskiAcilis, (string) $kaKat['vergi-hesaplamalari']) . "\n<p>Panel eki.</p>", 'vergi-hesaplamalari']);
$kaDb->query('UPDATE tool_categories SET content = ? WHERE slug = ?', ["<h2>Panelden başlık</h2>\n<p>Panelden paragraf.</p>", 'dogrulama-araclari']);
$kaDb->query('UPDATE tool_categories SET content = ? WHERE slug = ?', ['', 'harc-ve-yargi-giderleri']);
$kaDb->query('UPDATE tool_categories SET content = ? WHERE slug = ?', [(string) $kaKat['ticari-hesaplamalar'], 'ticari-hesaplamalar']);

$kaNot0 = $kaNotSay();
ob_start();
$kaMig['up']($kaDb);
ob_end_clean();
$kaMaas = $kaArac('maas-hesaplama');
$kaKira = $kaArac('kira-stopaji-hesaplama');
$kaStopaj = $kaArac('stopaj-hesaplama');
$kaSonuc = [
    [$kaMaas['short_desc'] === 'Brüt ücretten SGK, işsizlik sigortası, gelir ve damga vergisi kesintileri düşülmüş net maaş, ay ay.',
        $kaMaas['intro'] === $kaMeta('maas')['intro'], $kaMaas['content_updated_at']],
    [$kaKira['short_desc'], $kaKira['intro'] === $kaMeta('kirastopaji')['intro']],
    [$kaStopaj['short_desc'] === $kaMeta('stopaj')['short_desc'], $kaStopaj['intro']],
    $kaArac('tevkifat-kodu-bul')['intro'] === $kaMeta('tevkifatkodu')['intro'],
    $kaArac('gelir-vergisi-hesaplama')['intro'],
    [str_starts_with($kaKatIcerik('vergi-hesaplamalari'), $kaYeniAcilis[0]), str_ends_with($kaKatIcerik('vergi-hesaplamalari'), '<p>Panel eki.</p>'),
        str_contains($kaKatIcerik('vergi-hesaplamalari'), 'araçları hakkında')],
    $kaKatIcerik('dogrulama-araclari'),
    rtrim($kaKatIcerik('harc-ve-yargi-giderleri')) === rtrim((string) $kaKat['harc-ve-yargi-giderleri']),
    rtrim($kaKatIcerik('ticari-hesaplamalar')) === rtrim((string) $kaKat['ticari-hesaplamalar']),
    $kaNotSay() - $kaNot0,
];
$kaAnlik = static fn (): array => [
    $kaDb->fetchAll('SELECT slug, short_desc, intro, content_updated_at FROM tools WHERE slug IN (' . $kaIn($kaAraclar) . ') ORDER BY slug', $kaAraclar),
    $kaDb->fetchAll('SELECT slug, content FROM tool_categories WHERE slug IN (' . $kaIn($kaKategoriler) . ') ORDER BY slug', $kaKategoriler),
];
$kaIlk = $kaAnlik();
ob_start();
$kaMig['up']($kaDb);
ob_end_clean();
$eq('0101: önceki varsayılan güncellenir, panel değişikliği korunur (not), boş giriş doldurulmaz, kategori açılışı yerinde değişir, idempotent', [
    ...$kaSonuc, $kaAnlik() === $kaIlk, $kaNotSay() - $kaNot0,
], [
    [true, true, '2026-01-02 10:00:00'],
    ['Panelden yazılmış kısa açıklama.', true],
    [true, null],
    true,
    'Panelden yazılmış giriş.',
    [true, true, false],
    "<h2>Panelden başlık</h2>\n<p>Panelden paragraf.</p>",
    true, true,
    3,
    true, 6,
]);

// Geri yükleme
$kaDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0101:%'");
foreach ($kaYedekArac as $r) {
    $kaDb->query('UPDATE tools SET short_desc = ?, intro = ?, updated_at = ?, content_updated_at = ? WHERE slug = ?',
        [$r['short_desc'], $r['intro'], $r['updated_at'], $r['content_updated_at'], $r['slug']]);
}
foreach ($kaYedekKat as $r) {
    $kaDb->query('UPDATE tool_categories SET content = ? WHERE slug = ?', [$r['content'], $r['slug']]);
}
App\Core\Cache::clear();
