<?php
declare(strict_types=1);

/**
 * Elektronik pay ve karar defteri rehberi (/rehber/elektronik-pay-ve-karar-defteri-etds), limited şirket ve e-dönüşüm bedeli
 * rehberlerindeki defter cümleleri ve bunları mevcut kurulumlara taşıyan migration (0152) — dev/test-araclar.php tarafından yüklenir.
 */

use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Tools;

$edDb = Database::instance();
$edRehber = require ROOT_PATH . '/database/content/rehberler.php';
$edSeo = require ROOT_PATH . '/database/content/seo.php';
$edSlug = 'elektronik-pay-ve-karar-defteri-etds';
$edYol = '/rehber/' . $edSlug;
$edG = (string) $edRehber[$edSlug][1];
Cache::clear();

$edL = mb_strlen($edSeo['page:' . $edSlug][1]);
$eq('ETDS rehberi: başlık en çok 60, açıklama 140-160 karakter', [mb_strlen($edRehber[$edSlug][0]) <= 60, $edL >= 140 && $edL <= 160], [true, true]);
// Konu ataması aşağıda, göç yeniden koşunca denetlenir: oran kategorileri testi page_categories'i silip yalnız oran kategorilerini geri kurar
$edRow = $edDb->fetch("SELECT title, content, is_active FROM pages WHERE section = 'rehber' AND slug = ?", [$edSlug]);
$eq('ETDS rehberi: sayfa, sitemap ve araç bağlantısı kurulumda', [$edRow['title'] ?? null, rtrim((string) ($edRow['content'] ?? '')) === rtrim($edG),
    (int) ($edRow['is_active'] ?? 0), str_contains(SeoController::sitemapXml(), $edYol . '</loc>'),
    in_array($edYol, array_column(Tools::ilgiliSayfalar(['slug' => 'sirket-kurulus-masrafi-hesaplama']), 'url'), true)],
    [$edRehber[$edSlug][0], true, 1, true, true]);

preg_match_all('#href="/(rehber|araclar|oranlar)/([^"]+)"#', $edG, $edLnk, PREG_SET_ORDER);
$edKirik = array_values(array_filter($edLnk, static fn (array $m): bool => !($m[1] === 'araclar'
    ? $edDb->value('SELECT id FROM tools WHERE slug = ? AND is_active = 1', [$m[2]])
    : $edDb->value('SELECT id FROM pages WHERE section = ? AND slug = ? AND is_active = 1', [$m[1], $m[2]]))));
preg_match_all('#<img src="(/[^"]+)"#', $edG, $edImg);
$eq('ETDS rehberi: uzun tire ve kırık bağlantı yok, içerikteki her görselin dosyası var', [(bool) preg_match('/[–—]/u', $edG), $edKirik,
    array_values(array_filter($edImg[1], static fn (string $f): bool => !is_file(ROOT_PATH . $f)))], [false, [], []]);
$eq('ETDS rehberi: zorunluluk ayrımı, süreler ve ceza tutarları', array_map(static fn (string $s): bool => str_contains($edG, $s), [
    '<tr><td>Pay defteri</td><td>Evet</td>', '<tr><td>Genel kurul toplantı ve müzakere defteri</td><td>Evet</td>',
    '<tr><td>Yönetim kurulu karar defteri (anonim şirket, kooperatif)</td><td>Hayır, tercihe bağlı</td>', 'altı aydır', '88.997 TL', '113.764 TL',
    '20250920-4.htm', '20250814-4.htm']), array_fill(0, 8, true));

// 0152: önceki varsayılan güncellenir; panelden yazılmış metne dokunulmaz, tek not düşer; ikinci koşu bir şey değiştirmez
$edMig = require ROOT_PATH . '/database/migrations/0152_elektronik_pay_ve_karar_defteri_rehberi.php';
// Göçün güncellediği metinlerin dondurulmuş hâli: rehberler ileride değişse de önceki varsayılan yeniden kurulabilir
$edOnce = require ROOT_PATH . '/database/migrations/veri/0152_onceki_metinler.php';
$eq('0152: dondurulmuş önceki metinler göçteki özetlerle aynı', array_map(static fn (string $t): bool => str_contains(
    (string) file_get_contents(ROOT_PATH . '/database/migrations/0152_elektronik_pay_ve_karar_defteri_rehberi.php'), hash('sha256', rtrim($t))),
    array_values($edOnce)), [true, true]);
$edOku = static fn (string $s): string => (string) $edDb->value("SELECT content FROM pages WHERE section = 'rehber' AND slug = ?", [$s]);
$edNot = static fn (): int => (int) $edDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0152:%'");
$edKos = static function () use ($edMig, $edDb): void {
    $edMig['up']($edDb);
};
$edSakla = $edDb->fetchAll("SELECT id, content, updated_at FROM pages WHERE section = 'rehber' AND slug IN ('limited-sirket-nasil-kurulur', 'mali-musavir-e-donusum-bedeli')");
foreach ($edOnce as $s => $metin) {
    $edDb->query("UPDATE pages SET content = ? WHERE section = 'rehber' AND slug = ?", [$metin, $s]);
}
$edDb->query("DELETE FROM pages WHERE section = 'rehber' AND slug = ?", [$edSlug]);
$edDb->query('DELETE FROM seo_meta WHERE route_key = ?', ['page:' . $edSlug]);
$edKos();
$edKos();
$eq('0152: önceki varsayılan güncellenir, sayfa, konu ve seo_meta yeniden eklenir, not yok', [
    rtrim($edOku('limited-sirket-nasil-kurulur')) === rtrim((string) $edRehber['limited-sirket-nasil-kurulur'][1]),
    rtrim($edOku('mali-musavir-e-donusum-bedeli')) === rtrim((string) $edRehber['mali-musavir-e-donusum-bedeli'][1]),
    rtrim($edOku($edSlug)) === rtrim($edG), $edNot(),
    $edDb->value("SELECT c.slug FROM pages p JOIN page_categories c ON c.id = p.category_id WHERE p.section = 'rehber' AND p.slug = ?", [$edSlug]),
    $edDb->value('SELECT title FROM seo_meta WHERE route_key = ?', ['page:' . $edSlug])],
    [true, true, true, 0, 'defter-ve-muhasebe', $edSeo['page:' . $edSlug][0]]);
$edDb->query("UPDATE pages SET content = '<p>Panelden.</p>' WHERE section = 'rehber' AND slug IN (?, ?)", ['limited-sirket-nasil-kurulur', $edSlug]);
$edKos();
$edKos();
$eq('0152: panelden yazılmış sayfalara dokunulmaz, tek not düşer', [$edOku('limited-sirket-nasil-kurulur'), $edOku($edSlug), $edNot()],
    ['<p>Panelden.</p>', '<p>Panelden.</p>', 1]);
$edDb->query("DELETE FROM audit_log WHERE detail LIKE '0152:%'");

// Masraf aracı: panel metni korunur, kodla son eşitlenen değer güncellenir
$edArac = 'sirket-kurulus-masrafi-hesaplama';
$edT = static fn (): array => (array) $edDb->fetch('SELECT content, faq_json FROM tools WHERE slug = ?', [$edArac]);
$edGuncel = $edT();
$eq('0152: masraf aracında rehber bağlantısı ve odaya sorma uyarısı kurulumda', [str_contains($edGuncel['content'], 'href="' . $edYol . '"'),
    str_contains($edGuncel['faq_json'], 'defter tasdik kalemini odaya sorun')], [true, true]);
$edDb->query("UPDATE tools SET content = '<p>Panelden.</p>', faq_json = '[]' WHERE slug = ?", [$edArac]);
$edKos();
$edKos();
$eq('0152: masraf aracında panel metni korunur, alan başına tek not', [$edT(), $edNot()], [['content' => '<p>Panelden.</p>', 'faq_json' => '[]'], 3]);
foreach (['content' => '<p>Panelden.</p>', 'faq_json' => '[]'] as $a => $v) {
    $edDb->query('DELETE FROM code_sync WHERE tool_slug = ? AND field = ?', [$edArac, $a]);
    $edDb->insert('code_sync', ['tool_slug' => $edArac, 'field' => $a, 'hash' => hash('sha256', $v), 'synced_at' => Database::now()]);
}
$edKos();
$eq('0152: kodla eşitlenmiş alan güncellenir', $edT(), $edGuncel);
$edDb->query("DELETE FROM audit_log WHERE detail LIKE '0152:%'");
$edDb->query("UPDATE pages SET content = ? WHERE section = 'rehber' AND slug = ?", [$edG, $edSlug]);

// 0153: fotoğrafsız önceki metin fotoğraflı hâline geçer; panel metnine dokunulmaz, tek not
$edFoto = require ROOT_PATH . '/database/migrations/0153_elektronik_defter_rehberi_fotograflari.php';
$edSade = (string) preg_replace(['#<figure>.*?</figure>\n\n(?=<h2>Kısa cevap)#s', '#<figure>.*?</figure>\n#s'], '', $edG);
$edSonuc = [count($edImg[1])];
foreach ([$edSade, '<p>Panelden.</p>'] as $m) {
    $edDb->query("UPDATE pages SET content = ? WHERE section = 'rehber' AND slug = ?", [$m, $edSlug]);
    $edFoto['up']($edDb);
    $edFoto['up']($edDb);
    $edSonuc[] = rtrim($edOku($edSlug)) === rtrim($edG);
    $edSonuc[] = (int) $edDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0153:%'");
}
$edSonuc[] = (int) $edDb->value("SELECT COUNT(*) FROM media WHERE mkey IN (?, ?)", ["sayfa-rehber-$edSlug-baslik", "sayfa-rehber-$edSlug-kapanis"]);
$eq('0153: iki fotoğraf, bant ve kapanış; önceki metin güncellenir, panel metni korunur', $edSonuc, [2, true, 0, false, 1, 2]);
$edDb->query("DELETE FROM audit_log WHERE detail LIKE '0153:%'");
$edDb->query("UPDATE pages SET content = ? WHERE section = 'rehber' AND slug = ?", [$edG, $edSlug]);
foreach ($edSakla as $r) {
    $edDb->update('pages', ['content' => $r['content'], 'updated_at' => $r['updated_at']], 'id = :id', ['id' => $r['id']]);
}
Cache::clear();
