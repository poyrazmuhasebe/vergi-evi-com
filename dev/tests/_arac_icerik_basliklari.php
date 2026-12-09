<?php
declare(strict_types=1);

/**
 * Öncelikli 20 aracın içeriğinde konuya özgü başlıklar (0103) ve başlık tavanları ile metin düzeltmeleri (0105):
 *  - migration'daki her araç meta.php'deki slug'la eşleşir; önceki içerik özeti bugünkü metnin özeti değildir;
 *  - test veritabanında (database.sql + bekleyen migration'lar) 20 aracın içeriği meta.php'dekiyle aynıdır;
 *  - kodla son eşitlenen değeri (code_sync) taşıyan içerik güncellenir; panelden değiştirilmiş içerik korunur, audit_log'a not düşer;
 *  - zaten yeni olan içerik ve content_updated_at değişmez; ikinci koşu hiçbir şeyi değiştirmez.
 * Test sonunda satırlar ilk hâline döner. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;

$aiDb = Database::instance();
$aiDosya = ROOT_PATH . '/database/migrations/0103_arac_icerik_basliklari_konuya_ozgu.php';
$aiMig = require $aiDosya;
$aiNorm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
$aiMeta = static fn (string $modul): array => (array) require APP_PATH . '/tools/' . $modul . '/meta.php';

// Migration'daki slug => [modül, önceki özet] listesi kaynaktan okunur (up() içindeki dizi)
preg_match_all("/'([a-z0-9-]+)' => \['([a-z0-9]+)', '([0-9a-f]{64})'\]/", (string) file_get_contents($aiDosya), $aiM, PREG_SET_ORDER);
$aiListe = [];
foreach ($aiM as [, $slug, $modul, $ozet]) {
    $aiListe[$slug] = [$modul, $ozet];
}
$aiUyumsuz = [];
foreach ($aiListe as $slug => [$modul, $ozet]) {
    $m = $aiMeta($modul);
    if (($m['slug'] ?? '') !== $slug || hash('sha256', $aiNorm($m['content'] ?? '')) === $ozet) {
        $aiUyumsuz[] = $slug;
    }
}
$aiFarkli = [];
foreach ($aiListe as $slug => [$modul]) {
    if ($aiNorm($aiDb->value('SELECT content FROM tools WHERE slug = ?', [$slug])) !== $aiNorm($aiMeta($modul)['content'] ?? '')) {
        $aiFarkli[] = $slug;
    }
}
$aiEditoryal = (string) $aiDb->value("SELECT content FROM pages WHERE slug = 'editoryal-ilkeler' AND section = ''");
$eq('0103: 20 araç, slug ve modül eşleşir, önceki özet yeni metnin değil; test veritabanında içerik meta.php ile aynı; editoryal ilkeler kalıp başlık vaat etmiyor', [
    count($aiListe), $aiUyumsuz, $aiFarkli, str_contains($aiEditoryal, 'Dikkat edilmesi gerekenler'), str_contains($aiEditoryal, 'konusunu adlandıran ayrı bir başlık altında'),
], [20, [], [], false, true]);

$aiSluglar = ['kidem-tazminati-hesaplama', 'ihbar-tazminati-hesaplama', 'kdv-hesaplama'];
$aiIn = implode(', ', array_fill(0, count($aiSluglar), '?'));
$aiYedek = $aiDb->fetchAll("SELECT slug, content, updated_at, content_updated_at FROM tools WHERE slug IN ({$aiIn})", $aiSluglar);
$aiYedekCs = $aiDb->fetchAll("SELECT tool_slug, field, hash, synced_at FROM code_sync WHERE field = 'content' AND tool_slug IN ({$aiIn})", $aiSluglar);
$aiNotSay = static fn (): int => (int) $aiDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0103:%'");
$aiIcerik = static fn (string $slug): array => (array) $aiDb->fetch('SELECT content, content_updated_at FROM tools WHERE slug = ?', [$slug]);

// Panelden değiştirilmiş içerik (code_sync son eşitlenen değeri başka)
$aiPanel = "<h2>Panelden başlık</h2>\n<p>Panelden yazılmış içerik.</p>";
$aiDb->query('UPDATE tools SET content = ?, content_updated_at = ? WHERE slug = ?', [$aiPanel, '2026-01-02 10:00:00', 'kidem-tazminati-hesaplama']);
// Kodla son eşitlenen değeri taşıyan içerik (önceki sürümün metni; panelde değişmemiş)
$aiKodlu = "<h2>Formül</h2>\n<p>Kodla eşitlenmiş önceki metin.</p>";
$aiDb->query('UPDATE tools SET content = ?, content_updated_at = ? WHERE slug = ?', [$aiKodlu, '2026-01-03 10:00:00', 'ihbar-tazminati-hesaplama']);
$aiDb->query("DELETE FROM code_sync WHERE field = 'content' AND tool_slug IN ({$aiIn})", $aiSluglar);
$aiDb->insert('code_sync', ['tool_slug' => 'ihbar-tazminati-hesaplama', 'field' => 'content', 'hash' => hash('sha256', $aiNorm($aiKodlu)), 'synced_at' => Database::now()]);
$aiDb->insert('code_sync', ['tool_slug' => 'kidem-tazminati-hesaplama', 'field' => 'content', 'hash' => hash('sha256', 'başka bir metin'), 'synced_at' => Database::now()]);
$aiKdvOnce = $aiIcerik('kdv-hesaplama');

$aiNot0 = $aiNotSay();
ob_start();
$aiMig['up']($aiDb);
ob_end_clean();
$aiSonuc = [
    $aiIcerik('kidem-tazminati-hesaplama'),
    [$aiNorm($aiIcerik('ihbar-tazminati-hesaplama')['content']) === $aiNorm($aiMeta('ihbar')['content']), $aiIcerik('ihbar-tazminati-hesaplama')['content_updated_at']],
    $aiIcerik('kdv-hesaplama') === $aiKdvOnce,
    $aiNotSay() - $aiNot0,
];
$aiAnlik = static fn (): array => $aiDb->fetchAll("SELECT slug, content, content_updated_at FROM tools WHERE slug IN ({$aiIn}) ORDER BY slug", $aiSluglar);
$aiIlk = $aiAnlik();
ob_start();
$aiMig['up']($aiDb);
ob_end_clean();
$eq('0103: kodla eşitlenmiş içerik güncellenir, panel değişikliği korunur (not), yeni içerik ve content_updated_at aynı kalır, idempotent', [
    ...$aiSonuc, $aiAnlik() === $aiIlk,
], [
    ['content' => $aiPanel, 'content_updated_at' => '2026-01-02 10:00:00'],
    [true, '2026-01-03 10:00:00'],
    true,
    1,
    true,
]);

// Geri yükleme
$aiDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0103:%'");
foreach ($aiYedek as $r) {
    $aiDb->query('UPDATE tools SET content = ?, updated_at = ?, content_updated_at = ? WHERE slug = ?', [$r['content'], $r['updated_at'], $r['content_updated_at'], $r['slug']]);
}
$aiDb->query("DELETE FROM code_sync WHERE field = 'content' AND tool_slug IN ({$aiIn})", $aiSluglar);
foreach ($aiYedekCs as $r) {
    $aiDb->insert('code_sync', $r);
}
App\Core\Cache::clear();

// Başlık tavanları (yazım kılavuzu): bu 20 araçta bir aracın H2'lerinde "… ve …" en çok 1, iki soruyu birleştiren başlık yok;
// sitedeki tüm araç H2'lerinde "A: B" yapısı en çok %15.
$aiH2 = static fn (string $html): array => preg_match_all('~<h2[^>]*>(.*?)</h2>~su', $html, $m) ? array_map(static fn ($b) => trim(strip_tags($b)), $m[1]) : [];
$aiSoruSozu = '/(^|\s)(ne|neden|nasıl|kim|kimler|hangi|kaç|nereden|nerede|nedir|mi|mı|mu|mü|ne zaman)(\s|$)|\?/u';
$aiCiftSoru = static function (string $b) use ($aiSoruSozu): bool {
    $p = preg_split('/[,;]\s/u', $b);
    return str_ends_with($b, '?') && count($p) > 1 && preg_match($aiSoruSozu, $p[0]) === 1;
};
$aiVeFazla = [];
$aiCift = [];
foreach ($aiListe as $slug => [$modul]) {
    $bas = $aiH2((string) ($aiMeta($modul)['content'] ?? ''));
    $ve = array_values(array_filter($bas, static fn ($b) => preg_match('/(^|\s)ve\s/u', $b) === 1));
    if (count($ve) > 1) {
        $aiVeFazla[$slug] = $ve;
    }
    foreach ($bas as $b) {
        if ($aiCiftSoru($b)) {
            $aiCift[] = "{$slug}: {$b}";
        }
    }
}
$aiTum = 0;
$aiIkiNokta = 0;
foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
    foreach ($aiH2((string) (((array) require $f)['content'] ?? '')) as $b) {
        $aiTum++;
        $aiIkiNokta += preg_match('/\S: \S/u', $b) === 1 ? 1 : 0;
    }
}
$eq('Başlık tavanları: 20 araçta araç başına en çok bir "… ve …" H2, çift soru yok; sitede "A: B" H2 oranı ≤ %15; denetim örnekleri yakalanır', [
    $aiVeFazla, $aiCift, $aiTum > 500 && $aiIkiNokta / $aiTum <= 0.15,
    $aiCiftSoru('Tevkifatı kim uygular, hangi tutarın altında uygulanmaz?'), $aiCiftSoru('Kira artışında hangi TÜFE geçerli, %25 sınırı sürüyor mu?'),
    $aiCiftSoru('Örnek: 30 gün, 50.000 TL brüt; kim ne kadar prim öder?'), $aiCiftSoru('Tevkifatı kim uygular?'),
], [[], [], true, true, true, false, false]);

// 0105: yalnız ilgili parçalar yerinde değişir; panelden değişmiş araca dokunulmaz (not); SSS ve oran sayfası da düzelir; idempotent
$bdDosya = ROOT_PATH . '/database/migrations/0105_arac_baslik_tavanlari_gecikme_zammi_ornegi_ve_kaynak_notlari.php';
$bdMig = require $bdDosya;
$bdSluglar = ['gecikme-zammi-hesaplama', 'kdv-hesaplama', 'mtv-hesaplama'];
$bdIn = implode(', ', array_fill(0, count($bdSluglar), '?'));
$bdYedek = $aiDb->fetchAll("SELECT slug, content, faq_json, updated_at, content_updated_at FROM tools WHERE slug IN ({$bdIn})", $bdSluglar);
$bdSayfaYedek = $aiDb->fetch("SELECT content, updated_at FROM pages WHERE slug = 'kira-artis-orani' AND section = 'oranlar'");
$bdNotSay = static fn (): int => (int) $aiDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0105:%'");
$bdSatir = static fn (string $slug): array => (array) $aiDb->fetch('SELECT content, faq_json, content_updated_at FROM tools WHERE slug = ?', [$slug]);
$bdGz = $aiMeta('gecikmezammi');
$bdKdv = $aiMeta('kdv');
$bdOranlar = require ROOT_PATH . '/database/content/oranlar.php';
$bdSss = static fn (array $m): string => (string) json_encode($m['faq'], JSON_UNESCAPED_UNICODE);
$eq('0105: test veritabanında gecikme zammı SSS\'si meta.php ile, kira artışı oran sayfası oranlar.php ile aynı; %30,45 yok', [
    $bdSatir('gecikme-zammi-hesaplama')['faq_json'] === $bdSss($bdGz), $aiNorm($bdSayfaYedek['content'] ?? '') === $aiNorm($bdOranlar['kira-artis-orani'][1]),
    str_contains((string) ($bdSayfaYedek['content'] ?? ''), '30,45'),
], [true, true, false]);

// Eski hâl (canlıdaki metin): başlık ve ecrimisil notu eski, SSS örneği eski, satır sonları CRLF
$bdGzEski = str_replace(["<h2>Alacak türüne göre gecikme zammı</h2>", '<td>2886 sayılı Kanun md. 75</td>'],
    ["<h2>Belediye alacakları ve alacak türüne göre gecikme zammı</h2>", '<td>2886 sayılı Kanun md. 75 (madde atfı ayrıca teyit edilmelidir)</td>'], (string) $bdGz['content']);
$bdGzSssEski = str_replace(
    'Örneğin 2026 birinci taksitinin son günü 31.05.2026 Pazar olduğundan süre 01.06.2026 Pazartesi biter; 10.000 TL taksit 15.12.2026\'da ödenirse zam 2.361,23 TL olur (5 ay 25 gün %3,7, 19 gün %3,2 oranıyla).',
    'Örneğin vadesi 31.10.2026 olan 10.000 TL taksit 15.12.2026\'da ödenirse zam 523,57 TL olur (26 gün %3,7, 19 gün %3,2 oranıyla).',
    $bdSss($bdGz)
);
$aiDb->query('UPDATE tools SET content = ?, faq_json = ?, content_updated_at = ? WHERE slug = ?', [str_replace("\n", "\r\n", $bdGzEski), $bdGzSssEski, '2026-01-04 10:00:00', 'gecikme-zammi-hesaplama']);
// Panelden değiştirilmiş: bir başlık eski, bir başlık panelde yeniden yazılmış
$bdKdvPanel = str_replace(['<h2>KDV oranlarına göre örnek tutarlar</h2>', '<h2>Ödenecek KDV nasıl bulunur?</h2>'],
    ['<h2>%20, %10 ve %1 KDV ile örnek tutarlar</h2>', '<h2>Panelden yazılmış başlık</h2>'], (string) $bdKdv['content']);
$aiDb->query('UPDATE tools SET content = ?, content_updated_at = ? WHERE slug = ?', [$bdKdvPanel, '2026-01-05 10:00:00', 'kdv-hesaplama']);
$bdMtvOnce = $bdSatir('mtv-hesaplama');
$aiDb->query("UPDATE pages SET content = ? WHERE slug = 'kira-artis-orani' AND section = 'oranlar'", [str_replace(
    'Bazı haberlerde bu değerler kira artış oranı gibi verilebilir. Kira artışında',
    'Bazı haberlerde bu değerler kira artış oranı gibi verilebilir; örneğin Ekim 2026 için özel kapsamlı B göstergesinin 12 aylık ortalaması %30,45\'tir. Kira artışında',
    (string) $bdOranlar['kira-artis-orani'][1]
)]);
$bdNot0 = $bdNotSay();
ob_start();
$bdMig['up']($aiDb);
ob_end_clean();
$bdGzSonra = $bdSatir('gecikme-zammi-hesaplama');
$bdNotFark = $bdNotSay() - $bdNot0;
$bdAnlik = static fn (): array => [
    $aiDb->fetchAll("SELECT slug, content, faq_json, content_updated_at FROM tools WHERE slug IN ({$bdIn}) ORDER BY slug", $bdSluglar),
    $aiDb->value("SELECT content FROM pages WHERE slug = 'kira-artis-orani' AND section = 'oranlar'"),
];
$bdIlk = $bdAnlik();
ob_start();
$bdMig['up']($aiDb);
ob_end_clean();
$eq('0105: eski metin (CRLF) düzelir ve tarihi ilerler, SSS düzelir; panel değişikliği korunur (not); yeni metne dokunulmaz; oran sayfası düzelir; idempotent', [
    $bdGzSonra['content'] === $aiNorm($bdGz['content']), $bdGzSonra['faq_json'] === $bdSss($bdGz), $bdGzSonra['content_updated_at'] !== '2026-01-04 10:00:00',
    $bdSatir('kdv-hesaplama'), $bdSatir('mtv-hesaplama') === $bdMtvOnce, $bdNotFark,
    $aiNorm($bdIlk[1]) === $aiNorm($bdOranlar['kira-artis-orani'][1]), $bdAnlik() === $bdIlk,
], [
    true, true, true,
    ['content' => $bdKdvPanel, 'faq_json' => $bdSatir('kdv-hesaplama')['faq_json'], 'content_updated_at' => '2026-01-05 10:00:00'], true, 1,
    true, true,
]);

$aiDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0105:%'");
foreach ($bdYedek as $r) {
    $aiDb->query('UPDATE tools SET content = ?, faq_json = ?, updated_at = ?, content_updated_at = ? WHERE slug = ?', [$r['content'], $r['faq_json'], $r['updated_at'], $r['content_updated_at'], $r['slug']]);
}
if ($bdSayfaYedek) {
    $aiDb->query("UPDATE pages SET content = ?, updated_at = ? WHERE slug = 'kira-artis-orani' AND section = 'oranlar'", [$bdSayfaYedek['content'], $bdSayfaYedek['updated_at']]);
}
App\Core\Cache::clear();
