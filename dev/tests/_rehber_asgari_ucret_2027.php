<?php
declare(strict_types=1);

/**
 * 2027 asgari ücret rehberi, duyurusu ve açıklanan tutarın metinleri (göç 0154) — dev/test-araclar.php tarafından yüklenir.
 */

use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Duyuru;
use App\Core\YeniYil;
use App\Tools\Maas\Bordro;

$auDb = Database::instance();
$auSlug = 'asgari-ucret-2027-degisen-tutarlar';
$auR = (require ROOT_PATH . '/database/content/rehberler.php')[$auSlug];
$auG = (string) $auR[1];
$auSeo = (require ROOT_PATH . '/database/content/seo.php')['page:' . $auSlug];
$eq('2027 asgari ücret: başlık, açıklama uzunluğu, uzun tire yok', [mb_strlen($auR[0]) <= 60, mb_strlen($auSeo[1]) >= 140 && mb_strlen($auSeo[1]) <= 160,
    (bool) preg_match('/[–—]/u', $auG)], [true, true, false]);

// Yazıdaki her tutar formülden yeniden bulunur
$auP = Bordro::params();
$auP['asgari'] = 42966.0;
$auP['tavan'] = 42966.0 * 9;
$auM = static fn (float $puan): array => Bordro::ay(42966.0, 1, 0.0, $auP, $puan);
$auNet = (float) $auM(0.0)['net'];
$auB = 42966.0;
$auBekle = [$auNet, $auM(0.0)['maliyet'], $auM(2.0)['maliyet'], $auM(5.0)['maliyet'], $auM(2.0)['maliyet'] - 2270, $auM(5.0)['maliyet'] - 2270, $auB / 30, $auB / 225,
    round($auB / 225, 2) * 1.5, $auB * 9, $auB * .3575, $auB * .3075, $auB * .06, $auB * .8, $auNet * .3, $auNet * .15, $auNet * .5, $auNet - 28075.5, $auM(0.0)['gvIstisna'], $auM(0.0)['dvIstisna'],
    $auM(0.0)['gvIstisna'] + $auM(0.0)['dvIstisna'] - 4211.33 - 250.70];
$eq('2027 asgari ücret: net Bakanlık tablosuyla aynı', round($auNet, 2), 36521.10);
$eq('2027 asgari ücret: yazıdaki tutarlar formülle aynı', array_values(array_filter(array_map(static fn (float $v): string => tl(App\Core\Num::round2($v)) . ' TL', $auBekle),
    static fn (string $s): bool => !str_contains($auG, $s))), []);

$auKirik = [];
preg_match_all('#href="/(rehber|araclar|oranlar)/([^"]+)"#', $auG, $auL, PREG_SET_ORDER);
foreach ($auL as $m) {
    $var = $m[1] === 'araclar' ? $auDb->value('SELECT id FROM tools WHERE slug = ? AND is_active = 1', [$m[2]])
        : $auDb->value('SELECT id FROM pages WHERE section = ? AND slug = ? AND is_active = 1', [$m[1], $m[2]]);
    if (!$var) {
        $auKirik[] = $m[0];
    }
}
$eq('2027 asgari ücret: kırık bağlantı yok, sitemap\'te', [$auKirik, str_contains(SeoController::sitemapXml(), '/rehber/' . $auSlug . '</loc>')], [[], true]);

// Duyuru: aralıkta görünür, bitişte kalkar (yeni kurulumun başlangıç verisinde duyuru yoktur; göç ekler)
$auMig = require ROOT_PATH . '/database/migrations/0154_asgari_ucret_2027_rehberi_ve_duyurusu.php';
$auMig['up']($auDb);
$auD = $auDb->fetchAll("SELECT * FROM duyurular WHERE link_url = ?", ['/rehber/' . $auSlug]);
$eq('2027 asgari ücret: tek duyuru, 30 Aralık\'ta kalkar', [count($auD), Duyuru::sayfa('/', '2026-12-23 10:00:00', $auD)['link_url'] ?? null,
    Duyuru::sayfa('/', '2026-12-30 00:00:00', $auD)], [1, '/rehber/' . $auSlug, null]);

// Durum metinleri: karar yayımlandı, dönem yayına alınmadı; hesap parametresi 2026'da kalır
$eq('2027 asgari ücret: özet cümlesi ve durum kutusu', [str_contains((string) YeniYil::metin('ozet-asgari-ucret-2027'), 'açıklandı: brüt 42.966,00 TL, net 36.521,10 TL'),
    str_contains((string) YeniYil::metin('ozet-sgk-2027'), 'tavan 386.694,00 TL'), str_contains(YeniYil::durumHtml('asgari-ucret', 2027), 'Hesaplama araçları şimdilik 2026 tutarıyla hesap yapar'),
    YeniYil::aciklandiMi('asgari-ucret', 2027)], [true, true, true, false]);

// 0154 yeniden koşunca: önceki varsayılan güncellenir, panel metni korunur, duyuru çoğalmaz
$auSakla = $auDb->fetch("SELECT content, updated_at FROM pages WHERE slug = 'asgari-ucret' AND section = 'oranlar'");
$auDb->query("UPDATE pages SET content = '<p>Panelden.</p>' WHERE slug = 'asgari-ucret' AND section = 'oranlar'");
$auMig['up']($auDb);
$auMig['up']($auDb);
$eq('0154: panel metni korunur, tek not; duyuru tek', [$auDb->value("SELECT content FROM pages WHERE slug = 'asgari-ucret' AND section = 'oranlar'"),
    (int) $auDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0154:%'"), (int) $auDb->value('SELECT COUNT(*) FROM duyurular WHERE link_url = ?', ['/rehber/' . $auSlug])],
    ['<p>Panelden.</p>', 1, 1]);
$auDb->query("UPDATE pages SET content = ?, updated_at = ? WHERE slug = 'asgari-ucret' AND section = 'oranlar'", [$auSakla['content'], $auSakla['updated_at']]);
$auDb->query("DELETE FROM audit_log WHERE detail LIKE '0154:%'");
$auDb->query('DELETE FROM duyurular WHERE link_url = ?', ['/rehber/' . $auSlug]);
Cache::clear();
