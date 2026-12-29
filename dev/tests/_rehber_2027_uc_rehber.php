<?php
declare(strict_types=1);

/**
 * 2027 değişiklikleri, yıl sonu kontrol listesi ve taksi hasılat usulü rehberleri (göç 0161) — dev/test-araclar.php tarafından yüklenir.
 */

use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\Database;

$ucDb = Database::instance();
$ucSlug = ['2027de-neler-degisiyor', 'yil-sonu-ve-yil-basi-muhasebe-islemleri-2027', 'taksi-hasilat-esasli-vergilendirme-2027'];
$ucR = require ROOT_PATH . '/database/content/rehberler.php';
$ucSeo = require ROOT_PATH . '/database/content/seo.php';
$ucHarita = SeoController::sitemapXml();
foreach ($ucSlug as $s) {
    [$b, $h] = $ucR[$s];
    [$sb, $sa] = $ucSeo['page:' . $s];
    $eq("$s: SEO başlığı ≤60, açıklama ≤155, uzun tire yok", [mb_strlen($sb) <= 60, mb_strlen($sa) <= 155, (bool) preg_match('/[–—]/u', $h . $b . $sb . $sa)], [true, true, false]);
    $kirik = [];
    preg_match_all('#href="/(rehber|araclar|oranlar)/([^"]+)"#', $h, $l, PREG_SET_ORDER);
    foreach ($l as $m) {
        $var = $m[1] === 'araclar' ? $ucDb->value('SELECT id FROM tools WHERE slug = ? AND is_active = 1', [$m[2]])
            : $ucDb->value('SELECT id FROM pages WHERE section = ? AND slug = ? AND is_active = 1', [$m[1], $m[2]]);
        if (!$var) {
            $kirik[] = $m[0];
        }
    }
    $eq("$s: kırık bağlantı yok, site haritasında, kaynakları var", [$kirik, str_contains($ucHarita, '/rehber/' . $s . '</loc>'),
        str_contains($h, '<h2>Kaynaklar</h2>')], [[], true, true]);
    preg_match_all('#<img src="([^"]+)" alt="([^"]+)" width="1200" height="675"( loading="lazy")?>#', $h, $f);
    $eq("$s: iki fotoğraf, ikincisi lazy, alt metinleri dolu ve ayrı", [$f[1], $f[3], count(array_unique($f[2]))],
        [["/assets/img/rehber/$s-foto-1.webp", "/assets/img/rehber/$s-foto-2.webp"], ['', ' loading="lazy"'], 2]);
}

// Yıl sonu rehberindeki tarih tablosu sitenin beyanname takvimiyle aynı
$ucTakvim = array_merge(require ROOT_PATH . '/database/content/beyanname-takvimi-2026-aralik.php', require ROOT_PATH . '/database/content/beyanname-takvimi-2027.php');
$ucGun = static function (string $desen, string $ay) use ($ucTakvim): array {
    $t = [];
    foreach ($ucTakvim as $r) {
        if (str_starts_with((string) $r['tarih'], $ay) && preg_match($desen, $r['baslik'] . ' ' . $r['aciklama'])) {
            $t[] = $r['tarih'];
        }
    }
    return array_values(array_unique($t));
};
$ucAylar = [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
$ucSatir = [
    ['~^Muhtasar ve prim~u', '2027-01', 'Aralık 2026 muhtasar'],
    ['~^KDV beyannamesi~u', '2027-01', 'Aralık 2026 KDV beyannamesi'],
    ['~SGK.*prim.*Aralık 2026~iu', '2027-02', 'Aralık 2026 SGK primi'],
    ['~geçici vergi.*(4\.|dördüncü|IV)~iu', '2027-02', '2026 dördüncü dönem geçici vergi'],
    ['~^2026 yılı gelir vergisi~u', '2027-03', '2026 yıllık gelir vergisi beyanı'],
    ['~^e-Defter berat yükleme \(gelir~u', '2027-04', 'Aralık 2026 e-Defter beratı</td><td>Gelir'],
    ['~^2026 hesap dönemi kurumlar~u', '2027-04', '2026 kurumlar vergisi beyanı'],
    ['~^e-Defter berat yükleme \(kurumlar~u', '2027-05', 'Aralık 2026 e-Defter beratı</td><td>Kurumlar'],
    ['~^Geçici vergi~iu', '2027-05', '2027 birinci dönem geçici vergi'],
    ['~^Emlak~u', '2027-05', 'Emlak vergisi birinci taksit'],
];
foreach ($ucSatir as [$desen, $ay, $is]) {
    $t = $ucGun($desen, $ay);
    $g = isset($t[0]) ? (int) substr($t[0], 8, 2) . ' ' . $ucAylar[(int) substr($t[0], 5, 2)] . ' 2027' : '';
    $eq("yıl sonu rehberi: $is takvimle aynı", [count($t), str_contains($ucR[$ucSlug[1]][1], "<tr><td>$g</td><td>$is")], [1, true]);
}

// Taksi örneği: tutarlar formülden yeniden bulunur
$ucT = $ucR[$ucSlug[2]][1];
$ucBrut = 1800000.0;
$ucNet = $ucBrut / 1.2;
$ucTutar = [$ucNet, $ucBrut - $ucNet, $ucBrut - $ucNet - 120000, $ucBrut * .015, $ucNet - 900000, $ucBrut * .10, $ucNet * .10];
$eq('taksi örneği: tutarlar formülle aynı', array_values(array_filter(array_map(static fn (float $v): string => number_format(round($v), 0, ',', '.') . ' TL', $ucTutar),
    static fn (string $s): bool => !str_contains($ucT, $s))), []);
$near('taksi: başabaş oranları %12 ve %1,8', [$ucBrut * .10 / $ucNet, $ucBrut * .015 / $ucNet], [.12, .018], 1e-9);

$eq('yıl sonu rehberi: kâğıt yevmiye olağan seçenek gibi sunulmaz, e-Defter zorunluluğu yazılı', [substr_count($ucR[$ucSlug[1]][1], 'e-Defter kapsamı dışında kalıp yevmiyesini kâğıt'),
    str_contains($ucR[$ucSlug[1]][1], '<td>Kâğıt yevmiye'), str_contains($ucR[$ucSlug[1]][1], "1 Ocak 2025'ten beri bilanço esasında defter tutan herkes için zorunludur")], [1, false, true]);

// 0161 yeniden koşunca: önceki varsayılan bağlantıyı alır, panel metni korunur, kayıt çoğalmaz
$ucMig = require ROOT_PATH . '/database/migrations/0161_2027_uc_rehber.php';
$ucEski = 'bilanco-esasina-gecis-2027';
$ucSakla = $ucDb->fetch("SELECT content, updated_at FROM pages WHERE slug = ? AND section = 'rehber'", [$ucEski]);
$ucOnce = preg_replace('~<a href="/rehber/' . $ucSlug[1] . '">([^<]*)</a>~', '$1', $ucR[$ucEski][1]);
$ucYaz = static fn (string $c) => $ucDb->query("UPDATE pages SET content = ? WHERE slug = ? AND section = 'rehber'", [$c, $ucEski]);
$ucYaz($ucOnce);
$ucMig['up']($ucDb);
$ucSonra = rtrim((string) $ucDb->value("SELECT content FROM pages WHERE slug = ? AND section = 'rehber'", [$ucEski]));
$ucYaz('<p>Panelden.</p>');
$ucMig['up']($ucDb);
$ucMig['up']($ucDb);
$eq('0161: önceki varsayılan güncellenir, panel metni korunur, tek not, rehberler tek', [$ucSonra === rtrim($ucR[$ucEski][1]),
    $ucDb->value("SELECT content FROM pages WHERE slug = ? AND section = 'rehber'", [$ucEski]), (int) $ucDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0161:%'"),
    (int) $ucDb->value('SELECT COUNT(*) FROM pages WHERE slug IN (?, ?, ?)', $ucSlug)], [true, '<p>Panelden.</p>', 1, 3]);
// Önceki testler konuları kaldırmış olabilir; göç eksik konuyu açıp boş olanı atar
$eq('0161: rehberler konularına atanır', array_column($ucDb->fetchAll("SELECT p.slug, c.slug AS konu FROM pages p JOIN page_categories c ON c.id = p.category_id
    WHERE p.slug IN (?, ?, ?) ORDER BY p.slug", $ucSlug), 'konu', 'slug'),
    [$ucSlug[0] => 'vergi-ve-mevzuat', $ucSlug[2] => 'vergi-ve-mevzuat', $ucSlug[1] => 'defter-ve-muhasebe']);
$ucDb->query("UPDATE pages SET content = ?, updated_at = ? WHERE slug = ? AND section = 'rehber'", [$ucSakla['content'], $ucSakla['updated_at'], $ucEski]);
$ucDb->query("DELETE FROM audit_log WHERE detail LIKE '0161:%'");
Cache::clear();
