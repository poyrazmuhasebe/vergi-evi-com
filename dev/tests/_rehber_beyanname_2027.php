<?php
declare(strict_types=1);

/**
 * Mart 2027 beyanname rehberleri (2026 gelirleri; göç 0162) — dev/test-araclar.php tarafından yüklenir.
 * Yazıdaki örnek sonuçlar sitenin araçlarından, sınırlar 2026 parametrelerinden, son günler beyanname takviminden yeniden bulunur.
 */

use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Tax;
use App\Tools\Kirageliri\Calculator as Kira;
use App\Tools\Ucretbeyan\Calculator as Ub;

$byDb = Database::instance();
$byK = 'kira-geliri-beyannamesi-2027';
$byU = 'ucretli-yillik-beyanname-2027';
$byR = require ROOT_PATH . '/database/content/rehberler.php';
$bySeo = require ROOT_PATH . '/database/content/seo.php';
$byMig = require ROOT_PATH . '/database/migrations/0162_beyanname_rehberleri_2027.php';
$byMig['up']($byDb);
$byTl = static fn (float $v): string => (round($v, 2) === round($v) ? number_format($v, 0, ',', '.') : number_format($v, 2, ',', '.')) . ' TL';
/** Tablo satırı: ilk hücre => ikinci hücre (biçim etiketleri atılır). */
$bySatir = static function (string $bolum): array {
    preg_match_all('#<tr><td>(.*?)</td><td>(.*?)</td></tr>#u', $bolum, $m, PREG_SET_ORDER);
    return array_column(array_map(static fn (array $r): array => [strip_tags($r[1]), strip_tags($r[2])], $m), 1, 0);
};
$byBolum = static function (string $html, string $bas): string {
    $i = strpos($html, '<h3>' . $bas);
    if ($i === false) {
        return '';
    }
    $son = preg_match('#<h[23]>#', $html, $m, PREG_OFFSET_CAPTURE, $i + 4) ? $m[0][1] : strlen($html);
    return substr($html, $i, $son - $i);
};

foreach ([$byK, $byU] as $slug) {
    [$bas, $html] = $byR[$slug];
    [$sb, $sa] = $bySeo['page:' . $slug];
    $eq($slug . ': SEO uzunlukları, uzun tire yok, unvan yok', [mb_strlen($bas) <= 60, mb_strlen($sb) <= 60, mb_strlen($sa) >= 120 && mb_strlen($sa) <= 155,
        (bool) preg_match('/[–—]/u', $html . $sb . $sa), (bool) preg_match('/SMMM/u', $html)], [true, true, true, false, false]);
    preg_match_all('#<figure><img src="([^"]+)" alt="([^"]+)" width="1200" height="675"( loading="lazy")?></figure>#u', $html, $img, PREG_SET_ORDER);
    $eq($slug . ': iki figür etiketi, alt metin, ilki hemen ikincisi geç yüklenir', [array_column($img, 1), array_map(static fn (array $m): bool => isset($m[3]), $img)],
        [["/assets/img/rehber/{$slug}-foto-1.webp", "/assets/img/rehber/{$slug}-foto-2.webp"], [false, true]]);
    $kirik = [];
    preg_match_all('#href="/([^"]*)"#', $html, $l);
    foreach ($l[1] as $u) {
        [$b, $s] = array_pad(explode('/', $u, 2), 2, '');
        $var = match ($b) {
            'araclar' => $byDb->value('SELECT id FROM tools WHERE slug = ? AND is_active = 1', [$s]),
            'rehber', 'oranlar' => $byDb->value('SELECT id FROM pages WHERE section = ? AND slug = ? AND is_active = 1', [$b, $s]),
            default => $u === 'beyanname-takvimi',
        };
        if (!$var) {
            $kirik[] = $u;
        }
    }
    $eq($slug . ': kırık iç bağlantı yok, sitemap\'te', [$kirik, count($l[1]) >= 4, str_contains(SeoController::sitemapXml(), '/rehber/' . $slug . '</loc>')], [[], true, true]);
    $eq($slug . ': konu ve SEO kaydı', [$byDb->value("SELECT c.slug FROM pages p JOIN page_categories c ON c.id = p.category_id WHERE p.section = 'rehber' AND p.slug = ?", [$slug]),
        (int) $byDb->value('SELECT COUNT(*) FROM seo_meta WHERE route_key = ?', ['page:' . $slug]),
        (int) $byDb->value('SELECT COUNT(*) FROM media WHERE mkey LIKE ?', ['sayfa-rehber-' . $slug . '-%'])], ['gelir-vergisi-beyannamesi', 1, 2]);
}
$byHk = (string) $byR[$byK][1];
$byHu = (string) $byR[$byU][1];

// Sınırlar: 2026 parametreleri
$byP = Kira::params(2026);
$bySn = Ub::sinirlar(json_decode(Tax::getAt('gv_tarife_ucret', new DateTimeImmutable('2026-12-31')), true));
$byAsgari = (float) Tax::getAt('asgari_ucret_brut', new DateTimeImmutable('2026-12-31'));
$byTabK = $bySatir($byHk);
$byTabU = $bySatir($byHu);
$eq('beyanname 2027: sınırlar araçların 2026 parametreleriyle aynı', array_map(static fn (array $x): bool => str_contains($x[0], $x[1]), [
    [$byHk, 'Konut kirası</td><td>' . $byTl($byP['konutIstisna'])], [$byHk, 'stopaj kesiyor</td><td>Brüt ' . $byTl($byP['stopajliSinir'])],
    [$byHk, 'stopaj kesilmiyor</td><td>' . $byTl($byP['stopajsizSinir'])], [$byHk, 'gayrisafi toplamı ' . $byTl($byP['gelirSiniri'])],
    [$byTabU['Tek işveren'] ?? '', $byTl($bySn['s4'])], [$byHu, 'matrah toplamı ' . $byTl($bySn['s2'])], [$byHu, 'yıllık matrahını, yani ' . $byTl($byAsgari * 12 * .85)],
    [$byHk, '2026 için ' . $byTl($byAsgari * 12)], [$byHu, '2026 için ' . $byTl($byAsgari * 12)],
]), array_fill(0, 9, true));

// Kira örnekleri = araç
$byKira = static fn (array $g): array => Kira::hesapla($g + ['konut' => 0.0, 'isyeri' => 0.0, 'stopajli' => true, 'stopaj' => null, 'gider' => 'goturu', 'gercekGider' => 0.0,
    'ticari' => false, 'digerGayrisafi' => 0.0, 'digerBeyan' => 0.0, 'digerKesinti' => 0.0], $byP);
$r = $byKira(['konut' => 360000.0]);
$s = $bySatir($byBolum($byHk, 'Örnek 1'));
$eq('kira örnek 1 = araç', [$r['beyan'], $s['Konut istisnası'] ?? '', $s['Kalan'] ?? '', $s['Götürü gider (%15)'] ?? '', $s['Vergi matrahı'] ?? '', $s['Ödenecek gelir vergisi'] ?? '', $s['Her taksit'] ?? ''],
    [true, $byTl($r['istisna']), $byTl($r['vergiyeTabi']), $byTl($r['gider']), $byTl($r['matrah']), $byTl($r['odenecek']), $byTl($r['taksit1'])]);
$g = $byKira(['konut' => 360000.0, 'gider' => 'gercek', 'gercekGider' => 90000.0]);
$eq('kira gerçek gider payı = araç, götürüden avantajlı', [str_contains($byHk, '90.000 × 302.000 / 360.000 = ' . $byTl($g['gider'])), $g['odenecek'] < $r['odenecek']], [true, true]);
$r = $byKira(['konut' => 240000.0, 'isyeri' => 540000.0]);
$s = $bySatir($byBolum($byHk, 'Örnek 2'));
$eq('kira örnek 2 = araç', [$s['Konut kirasının istisnayı aşan kısmı (240.000 - 58.000)'] ?? '', $s['400.000 TL sınırı için toplam (182.000 + 540.000)'] ?? '', $s['Götürü gider (%15)'] ?? '',
    $s['Vergi matrahı'] ?? '', $s['Hesaplanan vergi'] ?? '', $s['Mahsup edilen stopaj'] ?? '', $s['Ödenecek gelir vergisi'] ?? ''],
    [$byTl(240000 - $r['istisna']), $byTl($r['kontrol']) . ', sınır aşıldı', $byTl($r['gider']), $byTl($r['matrah']), $byTl($r['hesaplanan']), $byTl($r['mahsup']), $byTl($r['odenecek'])]);
$r = $byKira(['konut' => 300000.0, 'digerGayrisafi' => 1300000.0]);
$eq('kira: 1.600.000 TL toplamda istisna yok', [$r['istisna'], $r['toplamGayrisafi']], [0.0, 1600000.0]);
$eq('kira: 50.000 TL hisse beyan edilmez', $byKira(['konut' => 50000.0])['beyan'], false);

// Ücret örnekleri = araç
$byT = json_decode(Tax::getAt('gv_tarife_ucret', new DateTimeImmutable('2026-12-31')), true);
$byIsv = static fn (float ...$m): array => array_map(static fn (int $i): array => ['no' => $i + 1, 'matrah' => $m[$i], 'vergi' => Ub::tarifeVergisi($m[$i], $byT)], array_keys($m));
$l = $byIsv(1100000.0, 450000.0);
$r = Ub::hesapla($l, 1, $byT);
$s = $bySatir($byBolum($byHu, 'Örnek 1'));
$eq('ücret örnek 1 = araç', [$r['beyan'], $r['asim2'], $s['Toplam matrah'] ?? '', $s['Beyannamede hesaplanan vergi'] ?? '', $s['Birinci işyerinde hesaplanan vergi (istisna öncesi)'] ?? '',
    $s['İkinci işyerinde hesaplanan vergi (istisna öncesi)'] ?? '', $s['Mahsup edilen toplam'] ?? '', $s['Ödenecek gelir vergisi'] ?? '', $s['Her taksit'] ?? ''],
    [true, true, $byTl($r['toplam']), $byTl($r['vergi']), $byTl($l[0]['vergi']), $byTl($l[1]['vergi']), $byTl($r['mahsup']), $byTl($r['fark']), $byTl($r['fark'] / 2)]);
$r1 = Ub::hesapla($byIsv(700000.0, 380000.0), 1, $byT);
$r2 = Ub::hesapla($byIsv(700000.0, 380000.0), 2, $byT);
$eq('ücret örnek 2 = araç', [$r1['beyan'], $r2['beyan'], str_contains($byBolum($byHu, 'Örnek 2'), 'toplam ' . $byTl($r1['toplam']))], [false, true, true]);

// Denetimde düzeltilen kurallar metinde durur
$eq('beyanname 2027: dar mükellef, istisna, işveren ve beyan süresi dayanağı', array_map(static fn (array $x): bool => str_contains($x[0], $x[1]), [
    [$byHk, '2026_darmukellefkirageliri.pdf'], [$byHu, '2026_darmukellefkirageliri.pdf'], [$byHk, '/kanun/434/sirkuler/726'], [$byHu, '/kanun/434/sirkuler/726'],
    [$byHk, "58.000 TL'nin altında kalsa da istisna uygulanmaz"], [$byHu, 'İş değiştirende ise her işveren istisnayı kendi çalıştırdığı aylar için uygular'],
    [$byHu, '/kanun/433/sirkuler/582'],
]), array_fill(0, 7, true));

// Son günler = beyanname takvimi ve kira aracı
$byTk = array_values(array_filter((array) require ROOT_PATH . '/database/content/beyanname-takvimi-2027.php', static fn (array $x): bool => $x['tur'] === 'gelir'));
$byGun = static fn (string $n): string => (string) (array_values(array_filter($byTk, static fn (array $x): bool => str_contains($x['baslik'], $n)))[0]['tarih'] ?? '');
$eq('beyanname 2027: son günler takvimle ve araçla aynı', [$byGun('beyannamesi'), $byGun('2. taksit'), Kira::taksitTarihleri(2026)], ['2027-03-31', '2027-08-02', ['31.03.2027', '02.08.2027']]);
foreach ([$byK => $byTabK, $byU => $byTabU] as $slug => $t) {
    $eq($slug . ': son gün tablosu', [$t['Beyannamenin verilmesi'] ?? '', $t['1. taksit ve beyannamenin damga vergisi'] ?? '', $t['2. taksit'] ?? ''],
        ['31 Mart 2027 Çarşamba, saat 23.59', '31 Mart 2027 Çarşamba', '2 Ağustos 2027 Pazartesi']);
}

// Araçlardan bağlantı
$byIl = require ROOT_PATH . '/database/content/ilgili-sayfalar.php';
$eq('beyanname 2027: araçlardan rehbere bağlantı', [in_array('rehber/' . $byK, $byIl['kira-geliri-vergisi-hesaplama'] ?? [], true), in_array('rehber/' . $byU, $byIl['ucret-geliri-beyan-kontrolu'] ?? [], true)], [true, true]);

// 0162 yeniden koşunca: panel metni ve konusu korunur, kayıt çoğalmaz
$bySakla = $byDb->fetch("SELECT id, title, content, category_id, updated_at FROM pages WHERE section = 'rehber' AND slug = ?", [$byK]);
$bySay = static fn (): array => [(int) $byDb->value('SELECT COUNT(*) FROM pages'), (int) $byDb->value('SELECT COUNT(*) FROM page_categories'), (int) $byDb->value('SELECT COUNT(*) FROM seo_meta'),
    (int) $byDb->value('SELECT COUNT(*) FROM media')];
$byOnce = $bySay();
$byDiger = (int) $byDb->value("SELECT id FROM page_categories WHERE section = 'rehber' AND slug <> 'gelir-vergisi-beyannamesi' ORDER BY id");
$byDb->update('pages', ['title' => 'Panel', 'content' => '<p>Panelden.</p>', 'category_id' => $byDiger], 'id = :id', ['id' => $bySakla['id']]);
$byMig['up']($byDb);
$byMig['up']($byDb);
$x = $byDb->fetch('SELECT title, content, category_id FROM pages WHERE id = ?', [$bySakla['id']]);
$eq('0162: idempotent, panel değişikliği korunur', [$bySay(), $x['title'], $x['content'], (int) $x['category_id']], [$byOnce, 'Panel', '<p>Panelden.</p>', $byDiger]);

// 0162: kira aracının istisna cümlesi önceki varsayılanda düzelir, panel metninde not düşer
$byArac = 'kira-geliri-vergisi-hesaplama';
$byYeni = (string) (require ROOT_PATH . '/app/tools/kirageliri/meta.php')['content'];
$byEski = str_replace('<li>Konut kirasını süresinde beyan etmeyen ya da eksik beyan eden, istisnadan yararlanamaz. İdare bir tespit yapmadan önce kendiliğinden geç beyan eden ise istisnadan yararlanır.</li>',
    '<li>Konut kirasını hiç ya da eksik beyan edenler istisnadan yararlanamaz; istisna için beyanın süresinde yapılması gerekir.</li>', $byYeni);
$byT0 = $byDb->fetch('SELECT id, content, updated_at, content_updated_at FROM tools WHERE slug = ?', [$byArac]);
$byCs = $byDb->fetchAll("SELECT * FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$byArac]);
$byKos = static function (string $icerik) use ($byDb, $byMig, $byArac): string {
    $byDb->query("DELETE FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$byArac]);
    $byDb->query('UPDATE tools SET content = ? WHERE slug = ?', [$icerik, $byArac]);
    $byMig['up']($byDb);
    $byMig['up']($byDb);
    return rtrim((string) $byDb->value('SELECT content FROM tools WHERE slug = ?', [$byArac]));
};
$byNot = static fn (): int => (int) $byDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0162:%'");
$eq('0162: önceki varsayılan araç metni düzelir, not düşmez', [$byEski !== $byYeni, $byKos($byEski) === rtrim($byYeni), $byNot()], [true, true, 0]);
$eq('0162: panelden yazılmış araç metni korunur, tek not', [$byKos('<p>Panelden.</p>'), $byNot()], ['<p>Panelden.</p>', 1]);
$byDb->query("DELETE FROM audit_log WHERE detail LIKE '0162:%'");
$byDb->query("DELETE FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$byArac]);
foreach ($byCs as $c) {
    $byDb->insert('code_sync', $c);
}
$byDb->update('tools', array_diff_key($byT0, ['id' => 1]), 'id = :id', ['id' => $byT0['id']]);

$byDb->update('pages', array_diff_key($bySakla, ['id' => 1]), 'id = :id', ['id' => $bySakla['id']]);
Cache::clear();
