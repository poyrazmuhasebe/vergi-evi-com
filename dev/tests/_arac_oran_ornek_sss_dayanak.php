<?php
declare(strict_types=1);

/**
 * Emekli ikramiyesi, doğum izni, leasing, SGK borcu taksitlendirme, yapılandırma ve SGK taban-tavan, amortisman oranları, defter tutma
 * hadleri sayfalarına eklenen örnek, SSS ve dayanak metinleri; örnek rakamların araçların kendi hesabıyla tutarlılığı; FAQPage JSON-LD;
 * mevcut kurulumlara taşıyan migration (0139) — dev/test-araclar.php tarafından yüklenir.
 */

use App\Controllers\PageController;
use App\Controllers\ToolController;
use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\Request;
use App\Core\Tax;
use App\Core\Tools;
use App\Tools\Amortisman\Calculator as AoAm;
use App\Tools\Defterusulu\Calculator as AoDu;
use App\Tools\Dogumizni\Calculator as AoDi;
use App\Tools\Emekliikramiye\Calculator as AoEi;
use App\Tools\Nbd\Calculator as AoNbd;
use App\Tools\Sgktecil\Calculator as AoSgk;
use App\Tools\Vergitecil\Plan as AoVt;

$aoDb = Database::instance();
$aoTl = static fn (float $v): string => number_format($v, 2, ',', '.');
$aoAraclar = ['emekli-ikramiyesi-hesaplama' => 'emekliikramiye', 'dogum-izni-hesaplama' => 'dogumizni',
    'leasing-kredi-karsilastirma' => 'leasing', 'sgk-borcu-taksitlendirme-hesaplama' => 'sgktecil', 'yapilandirma-hesaplama' => 'yapilandirma'];
$aoMeta = [];
foreach ($aoAraclar as $aoSlug => $aoModul) {
    $aoMeta[$aoSlug] = (array) require ROOT_PATH . '/app/tools/' . $aoModul . '/meta.php';
}
$aoOran = require ROOT_PATH . '/database/content/oranlar.php';
$aoSayfalar = ['sgk-taban-tavan', 'amortisman-oranlari-faydali-omur', 'defter-tutma-hadleri'];
$aoMetin = static fn (string $slug): string => (string) $aoMeta[$slug]['content'];
$aoSorular = static fn (string $slug): array => array_column($aoMeta[$slug]['faq'], 'q');
$aoD = static fn (string $s): DateTimeImmutable => new DateTimeImmutable($s);

// --- Örnek rakamlar aracın hesabıyla aynı
// Emekli ikramiyesi: 35 tam yıl öğretmen (1/4, 3600), Temmuz 2026; 30 yılla fark
$aoEi = AoEi::hesapla(['tarih' => '2026-08-01', 'derece' => 1, 'kademe' => 4, 'ek' => 3600, 'yil' => 35, 'ay' => 0, 'onceki' => 0, 'kidem' => null]);
$aoEi30 = AoEi::hesapla(['tarih' => '2026-08-01', 'derece' => 1, 'kademe' => 4, 'ek' => 3600, 'yil' => 30, 'ay' => 0, 'onceki' => 0, 'kidem' => null]);
$eq('örnek: emekli ikramiyesi 35 yıl metinde ve hesapla aynı', [
    $aoEi['ikramiye'], $aoEi30['ikramiye'],
    str_contains($aoMetin('emekli-ikramiyesi-hesaplama'), $aoTl($aoEi['yillik']) . ' × 35 = ' . $aoTl($aoEi['ikramiye']) . ' TL'),
    str_contains($aoMetin('emekli-ikramiyesi-hesaplama'), 'aradaki ' . $aoTl($aoEi['ikramiye'] - $aoEi30['ikramiye']) . ' TL'),
], [1971216.1, 1689613.8, true, true]);

// Doğum izni: 60.000 TL × 12 ay ve üst sınır
$aoDi = static fn (string $pek): array => AoDi::sorgu(['tahmini' => '2027-03-15', 'pek' => $pek, 'prim' => '360'])['sonuc'];
$aoDi1 = $aoDi('720000');
$aoDi2 = $aoDi('4000000');
$eq('örnek: doğum parası 60.000 TL ve üst sınır hesapla aynı, metinde', [
    [$aoDi1['gunlukKazanc'], $aoDi1['gunlukOdenek'], $aoDi1['analikOdenegi']], [$aoDi2['gunlukKazanc'], $aoDi2['gunlukOdenek'], $aoDi2['analikOdenegi']],
    str_contains($aoMetin('dogum-izni-hesaplama'), '168 günlük analık ödeneği ' . $aoTl($aoDi1['analikOdenegi']) . ' TL'),
    str_contains($aoMetin('dogum-izni-hesaplama'), 'günlük ' . $aoTl($aoDi2['gunlukOdenek']) . ' TL, 168 gün için ' . $aoTl($aoDi2['analikOdenegi']) . ' TL'),
], [[2000.0, 1333.33, 223999.44], [9909.0, 6606.0, 1109808.0], true, true]);

// Leasing: teklifin iç verim oranı NBD aracıyla; ilk ay faiz/anapara ayrımı
$aoNbd = AoNbd::hesapla(1000000, array_fill(0, 24, 60000), 3, 'ay');
$aoIvo = (float) $aoNbd['ivo'][0];
$aoFaiz1 = round(1000000 * $aoIvo / 100, 2);
$eq('örnek: leasing örtük faizi NBD aracının iç verim oranı, ilk ay ayrımı metinde', [
    number_format($aoIvo, 3, ',', '.'), number_format(((1 + $aoIvo / 100) ** 12 - 1) * 100, 2, ',', '.'),
    str_contains($aoMetin('leasing-kredi-karsilastirma'), 'aylık %3,149, yıllık bileşik yaklaşık %45,07'),
    str_contains($aoMetin('leasing-kredi-karsilastirma'), $aoTl($aoFaiz1) . ' TL\'si faiz gideri, ' . $aoTl(60000 - $aoFaiz1) . ' TL\'si anapara'),
    str_contains($aoMetin('leasing-kredi-karsilastirma'), '(VUK mük. md. 290) vergi kalkanı'),
], ['3,149', '45,07', true, true, true]);

// SGK borcu: 120.000 TL Bağ-Kur, %18, 12 ve 24 taksit
$aoP = AoSgk::plan(120000, 12, 18, $aoD('2027-01-15'), $aoD('2027-02-01'), 10000000, 50, false);
$aoP24 = AoSgk::plan(120000, 24, 18, $aoD('2027-01-15'), $aoD('2027-02-01'), 10000000, 50, false);
$aoSon = end($aoP['rows']);
$eq('örnek: SGK %18 Bağ-Kur planı hesapla aynı, metinde', [
    [(float) $aoP['anaTaksit'], $aoP['rows'][0]['gun'], $aoP['rows'][0]['faiz'], $aoSon['tarih'], $aoSon['gun'], $aoSon['faiz'], $aoP['toplamFaiz'], $aoP['toplamOdeme'], $aoP24['toplamFaiz']],
    str_contains($aoMetin('sgk-borcu-taksitlendirme-hesaplama'), 'Toplam tecil faizi ' . $aoTl($aoP['toplamFaiz']) . ' TL, toplam ödeme ' . $aoTl($aoP['toplamOdeme']) . ' TL'),
    str_contains($aoMetin('sgk-borcu-taksitlendirme-hesaplama'), 'toplam faiz ' . $aoTl($aoP24['toplamFaiz']) . ' TL'),
], [[10000.0, 17, 85.0, '01.01.2028', 351, 1755.0, 10975.0, 130975.0, 21952.5], true, true]);

// Yapılandırma: 145.000 TL için %18 vergi tecili (tecil faizi hesaplama aracının varsayılan gün hesabıyla)
$aoMetinY = $aoMetin('yapilandirma-hesaplama');
$aoVtSatir = [];
foreach ([12, 24] as $aoN) {
    $aoV = AoVt::hesapla(145000, $aoN, 18, $aoD('2027-01-15'), $aoD('2027-02-15'));
    $aoVtSatir[] = str_contains($aoMetinY, "<tr><td>{$aoN} taksit, %18 tecil</td><td>" . $aoTl($aoV['toplamFaiz']) . ' TL</td><td>'
        . $aoTl($aoV['toplamOdeme']) . ' TL</td><td>' . $aoTl($aoV['ortalama']) . ' TL</td></tr>');
}
$eq('örnek: yapılandırma %18 tecil tablosu tecil aracıyla aynı', $aoVtSatir, [true, true]);

// Amortisman: 100.000 TL bilgisayar, 4 yıl
$aoAmN = array_column(AoAm::tablo(100000, 4, 'normal', 2026)['rows'], 'amortisman');
$aoAmA = array_column(AoAm::tablo(100000, 4, 'azalan', 2026)['rows'], 'amortisman');
$eq('örnek: amortisman bilgisayar tablosu hesapla aynı', [$aoAmN, $aoAmA], [[25000.0, 25000.0, 25000.0, 25000.0], [50000.0, 25000.0, 12500.0, 12500.0]]);

// Defter tutma hadleri: üç geçiş örneği (= %20 aşım, 3 = iki yıl üst üste, 4 = işletme hesabı devam)
$aoH = AoDu::parse(AoDu::varsayilan());
$aoY = static fn (float $s): array => ['girildi' => true, 'alis' => 0.0, 'satis' => $s, 'hasilat' => 0.0];
$aoN0 = ['girildi' => false, 'alis' => 0.0, 'satis' => 0.0, 'hasilat' => 0.0];
$aoDu = static fn (array $y): array => AoDu::hesapla('gercek', 'isletme', 'alimsatim', 2026, $y, $aoH);
$eq('örnek: defter hadleri geçiş örnekleri hesapla aynı', [
    [$aoDu([$aoY(4300000), $aoN0, $aoN0])['karar'], $aoDu([$aoY(3800000), $aoY(3000000), $aoN0])['karar'], $aoDu([$aoY(3800000), $aoY(2700000), $aoN0])['karar']],
    $aoDu([$aoY(4300000), $aoN0, $aoN0])['uygulamaYili'], [$aoH[2023]['alis'], $aoH[2023]['satis'], $aoH[2023]['hasilat']],
], [[2, 3, 4], 2027, [890000.0, 1270000.0, 440000.0]]);

// SGK taban-tavan: tavan devri tablosu ve eksik gün tavanı güncel 2026 tavanıyla
$aoTavan = round(round((float) Tax::getAt('asgari_ucret_brut', new DateTimeImmutable('2026-06-15')) / 30, 2) * 9, 2);
$aoAylik = $aoTavan * 30;
$aoSgk = (string) $aoOran['sgk-taban-tavan'][1];
$eq('örnek: SGK tavan devri ve eksik gün tavanı 2026 tavanıyla', [
    $aoTavan, str_contains($aoSgk, '<td>' . number_format($aoAylik, 0, ',', '.') . ' TL</td><td>' . number_format(350000 - $aoAylik, 0, ',', '.') . ' TL</td>'),
    str_contains($aoSgk, number_format(350000 - $aoAylik - ($aoAylik - 250000), 0, ',', '.') . ' TL</td></tr>'),
    str_contains($aoSgk, $aoTl($aoTavan) . ' × 20 = ' . $aoTl($aoTavan * 20) . ' TL'),
], [9909.0, true, true, true]);

// --- Metin: yeni SSS'ler, resmî dayanak bağlantıları yalnız resmî alan adlarında, tanıtım/unvan dili yok
$eq('içerik: yeni SSS soruları meta.php\'de', [
    in_array('SSK ya da Bağ-Kur\'dan emekli olana emekli ikramiyesi ödenir mi?', $aoSorular('emekli-ikramiyesi-hesaplama'), true),
    in_array('Bağ-Kur\'lu kadın doğum parası alabilir mi?', $aoSorular('dogum-izni-hesaplama'), true),
    in_array('Leasing kirasının tamamı gider yazılır mı?', $aoSorular('leasing-kredi-karsilastirma'), true),
    in_array('Bağ-Kur borcu için yapılandırma var mı?', $aoSorular('sgk-borcu-taksitlendirme-hesaplama'), true),
    in_array('Yapılandırmanın faiz oranı nedir?', $aoSorular('yapilandirma-hesaplama'), true),
], [true, true, true, true, true]);
$aoTumMetin = implode("\n", array_map(static fn (array $m): string => $m['content'] . json_encode($m['faq'], JSON_UNESCAPED_UNICODE), $aoMeta))
    . implode("\n", array_map(static fn (string $s): string => (string) $aoOran[$s][1], $aoSayfalar));
preg_match_all('#href="(https?://[^"/]+)#', $aoTumMetin, $aoHost);
$aoResmiDisi = array_values(array_filter(array_unique($aoHost[1]), static fn (string $h): bool => !preg_match('#\.gov\.tr$#', $h)));
$aoKucuk = mb_strtolower($aoTumMetin);
$eq('içerik: dış bağlantılar yalnız .gov.tr; mali müşavir unvanı ve tanıtım kalıbı yok', [$aoResmiDisi,
    str_contains($aoKucuk, 'mali müşavir'), str_contains($aoKucuk, 'smmm'), str_contains($aoKucuk, 'kolayca'), str_contains($aoKucuk, 'göz atın')],
    [[], false, false, false, false]);
$eq('içerik: 7566 künyesi ve md. 24, VUK 313/320 dayanağı oran sayfalarında', [
    str_contains($aoSgk, '7566 sayılı Kanun md. 23 (işveren payı), md. 24 (tavanın 9 kat olması)'),
    str_contains($aoSgk, 'https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm'),
    str_contains((string) $aoOran['amortisman-oranlari-faydali-omur'][1], 'md. 313 (doğrudan gider yazma sınırı)'),
    str_contains((string) $aoOran['defter-tutma-hadleri'][1], 'https://www.resmigazete.gov.tr/eskiler/2022/12/20221230M2.htm'),
], [true, true, true, true]);
// Oran sayfalarındaki SSS bölümü FAQPage'e dönüşecek biçimde (her soru <h3>, cevap <p>)
$eq('içerik: oran sayfası SSS\'leri ayrıştırılıyor', array_map(static fn (string $s): int => count(PageController::faqFrom((string) $aoOran[$s][1])), $aoSayfalar), [4, 4, 3]);

// --- Kurulum: test veritabanında tools ve pages kaynakla aynı
$aoNorm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
$aoDbAyni = [];
foreach ($aoAraclar as $aoSlug => $aoModul) {
    $aoKod = CodeSync::codeValues($aoMeta[$aoSlug] + ['module' => $aoModul]);
    $aoRow = $aoDb->fetch('SELECT content, faq_json FROM tools WHERE slug = ?', [$aoSlug]);
    $aoDbAyni[] = $aoNorm($aoRow['content']) === $aoNorm($aoKod['content']) && $aoNorm($aoRow['faq_json']) === $aoNorm($aoKod['faq_json']);
}
foreach ($aoSayfalar as $aoS) {
    $aoDbAyni[] = $aoNorm((string) $aoDb->value("SELECT content FROM pages WHERE section = 'oranlar' AND slug = ?", [$aoS])) === $aoNorm($aoOran[$aoS][1]);
}
$eq('kurulum: beş araç ve üç oran sayfası kaynakla aynı', $aoDbAyni, array_fill(0, 8, true));

// --- Sayfa çıktısı: FAQPage JSON-LD geçerli ve yeni soruları içerir
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$aoGetSakla = $_GET;
$_GET = [];
$aoCiktisi = static function (string $yol, callable $calistir): string {
    $_SERVER['REQUEST_URI'] = $yol;
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        $calistir();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        Tax::setDate(null);
    }
    return $html;
};
$aoFaqSorulari = static function (string $html): ?array {
    preg_match_all('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
    $sorular = null;
    foreach ($m[1] as $blok) {
        $j = json_decode($blok, true);
        if (!is_array($j)) {
            return ['GEÇERSİZ JSON'];
        }
        $dugumler = $j['@graph'] ?? [$j];
        foreach ($dugumler as $n) {
            if (($n['@type'] ?? '') === 'FAQPage') {
                $sorular = array_map(static fn (array $q): string => (string) $q['name'], $n['mainEntity']);
            }
        }
    }
    return $sorular;
};
Cache::clear();
Tools::flush();
$aoJson = [];
foreach (['emekli-ikramiyesi-hesaplama' => 'SSK ya da Bağ-Kur\'dan emekli olana emekli ikramiyesi ödenir mi?',
    'dogum-izni-hesaplama' => 'Doğum izninde işveren maaş öder mi?', 'leasing-kredi-karsilastirma' => 'Leasing kirasının tamamı gider yazılır mı?',
    'sgk-borcu-taksitlendirme-hesaplama' => 'Bağ-Kur borcu için yapılandırma var mı?',
    'yapilandirma-hesaplama' => 'Banka kredisi ya da kredi kartı borcu bu araçla yapılandırılır mı?'] as $aoSlug => $aoSoru) {
    $aoHtml = $aoCiktisi('/araclar/' . $aoSlug, static fn () => (new ToolController())->show(new Request(), Tools::bySlug($aoSlug)));
    $aoQ = $aoFaqSorulari($aoHtml) ?? [];
    $aoJson[] = in_array($aoSoru, $aoQ, true) && count($aoQ) === count($aoMeta[$aoSlug]['faq']);
}
foreach (['sgk-taban-tavan' => 'SSK tavanı ile SGK tavanı aynı şey mi?', 'amortisman-oranlari-faydali-omur' => 'Bina amortisman oranı kaçtır?',
    'defter-tutma-hadleri' => 'e-Defter için ayrı bir had var mı?'] as $aoS => $aoSoru) {
    $aoHtml = $aoCiktisi('/oranlar/' . $aoS, static fn () => (new PageController())->inSection(new Request(), $aoS));
    $aoQ = $aoFaqSorulari($aoHtml) ?? [];
    $aoJson[] = in_array($aoSoru, $aoQ, true) && str_contains($aoHtml, '<h3>' . htmlspecialchars($aoSoru, ENT_QUOTES) . '</h3>');
}
$_GET = $aoGetSakla;
$eq('sayfa: FAQPage JSON-LD geçerli, yeni sorular araç ve oran sayfalarında', $aoJson, array_fill(0, 8, true));

// --- 0139: kodla eşitlenmiş alan güncellenir, panel metni korunur ve tek not düşülür; ikinci koşu değiştirmez
$aoMig = require ROOT_PATH . '/database/migrations/0139_arac_ve_oran_sayfalarinda_ornek_sss_ve_dayanak.php';
$aoKos = static function () use ($aoMig, $aoDb): void {
    ob_start();
    try {
        $aoMig['up']($aoDb);
    } finally {
        ob_end_clean();
    }
};
$aoSakla = [
    'tool' => $aoDb->fetch("SELECT content, faq_json, content_updated_at, updated_at FROM tools WHERE slug = 'leasing-kredi-karsilastirma'"),
    'tool2' => $aoDb->fetch("SELECT content FROM tools WHERE slug = 'dogum-izni-hesaplama'"),
    'page' => $aoDb->value("SELECT content FROM pages WHERE section = 'oranlar' AND slug = 'defter-tutma-hadleri'"),
    'sync' => $aoDb->fetchAll("SELECT * FROM code_sync WHERE tool_slug IN ('leasing-kredi-karsilastirma', 'dogum-izni-hesaplama')"),
];
$aoEsitlenen = '<p>Kodla son eşitlenmiş eski leasing metni.</p>';
$aoDb->query("UPDATE tools SET content = ? WHERE slug = 'leasing-kredi-karsilastirma'", [$aoEsitlenen]);
$aoDb->query("DELETE FROM code_sync WHERE tool_slug = 'leasing-kredi-karsilastirma' AND field = 'content'");
$aoDb->insert('code_sync', ['tool_slug' => 'leasing-kredi-karsilastirma', 'field' => 'content', 'hash' => hash('sha256', $aoEsitlenen), 'synced_at' => Database::now()]);
$aoDb->query("UPDATE tools SET content = ? WHERE slug = 'dogum-izni-hesaplama'", ['<p>Panelden yazılmış doğum izni metni.</p>']);
$aoDb->query("DELETE FROM code_sync WHERE tool_slug = 'dogum-izni-hesaplama' AND field = 'content'");
$aoDb->query("UPDATE pages SET content = ? WHERE section = 'oranlar' AND slug = 'defter-tutma-hadleri'", ['<p>Panelden yazılmış hadler metni.</p>']);
$aoDb->query("DELETE FROM audit_log WHERE detail LIKE '0139:%'");
$aoDurum = static fn (): array => [
    $aoNorm((string) $aoDb->value("SELECT content FROM tools WHERE slug = 'leasing-kredi-karsilastirma'")) === $aoNorm((string) $aoMeta['leasing-kredi-karsilastirma']['content']),
    $aoDb->value("SELECT hash FROM code_sync WHERE tool_slug = 'leasing-kredi-karsilastirma' AND field = 'content'") === hash('sha256', $aoNorm((string) $aoMeta['leasing-kredi-karsilastirma']['content'])),
    $aoDb->value("SELECT content FROM tools WHERE slug = 'dogum-izni-hesaplama'"),
    $aoDb->value("SELECT content FROM pages WHERE section = 'oranlar' AND slug = 'defter-tutma-hadleri'"),
    (int) $aoDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0139:%'"),
    (string) $aoDb->value("SELECT detail FROM audit_log WHERE detail LIKE '0139:%'"),
];
$aoKos();
$aoIlk = $aoDurum();
$aoKos();
$aoIkinci = $aoDurum();
$eq('0139: eşitlenmiş alan güncellenir, panel metinleri korunur, tek not; ikinci koşu not eklemez', [
    array_slice($aoIlk, 0, 5), str_contains($aoIlk[5], 'dogum-izni-hesaplama content') && str_contains($aoIlk[5], '/oranlar/defter-tutma-hadleri'),
    $aoIkinci[4], $aoIkinci[0], $aoIkinci[2],
], [[true, true, '<p>Panelden yazılmış doğum izni metni.</p>', '<p>Panelden yazılmış hadler metni.</p>', 1], true, 1, true,
    '<p>Panelden yazılmış doğum izni metni.</p>']);
// Eski varsayılan (sha256) yolu: üç oran sayfasının 0139 öncesi metni (veri dosyasıyla geri kurulur) göçteki özetle aynı; SGK sayfası güncellenir
$ao0139Oncesi = require ROOT_PATH . '/dev/tests/veri/icerik-0139-oncesi.php';
// 0143 ya da 0150 sadeleştirmesinden önceki metin (dondurulmuş) varsa ondan geri kurulur
$ao0143Oncesi = require ROOT_PATH . '/database/migrations/veri/0143_onceki_metinler.php';
$ao0150Oncesi = require ROOT_PATH . '/database/migrations/veri/0150_onceki_metinler.php';
$aoEskiMetin = static fn (string $slug): string => rtrim(substr(strtr("\n" . rtrim((string) ($ao0143Oncesi[$slug] ?? $ao0150Oncesi[$slug] ?? $aoOran[$slug][1])) . "\n", $ao0139Oncesi[$slug]), 1));
$aoMigKaynak = (string) file_get_contents(ROOT_PATH . '/database/migrations/0139_arac_ve_oran_sayfalarinda_ornek_sss_ve_dayanak.php');
$eq('0139: üç oran sayfasının geri kurulan eski metni göçteki özetle aynı', array_map(static fn (string $s): bool
    => str_contains($aoMigKaynak, "'{$s}' => '" . hash('sha256', $aoEskiMetin($s)) . "'"), $aoSayfalar), [true, true, true]);
$aoSgkEski = $aoEskiMetin('sgk-taban-tavan');
$aoSgkSakla = $aoDb->fetch("SELECT content, updated_at FROM pages WHERE section = 'oranlar' AND slug = 'sgk-taban-tavan'");
$aoDb->query("UPDATE pages SET content = ? WHERE section = 'oranlar' AND slug = 'sgk-taban-tavan'", [$aoSgkEski]);
$aoKos();
$eq('0139: SGK sayfasının eski varsayılanı yeni metne geçer',
    $aoNorm((string) $aoDb->value("SELECT content FROM pages WHERE section = 'oranlar' AND slug = 'sgk-taban-tavan'")) === $aoNorm($aoSgk), true);

// Geri yükle
// Tarihler de geri yazılır: 0139 eşitlenmiş alanı güncellerken ilerletir, değişiklik günlüğü testleri bugünün olayını arar
$aoDb->query("UPDATE tools SET content = ?, faq_json = ?, content_updated_at = ?, updated_at = ? WHERE slug = 'leasing-kredi-karsilastirma'",
    [$aoSakla['tool']['content'], $aoSakla['tool']['faq_json'], $aoSakla['tool']['content_updated_at'], $aoSakla['tool']['updated_at']]);
$aoDb->query("UPDATE tools SET content = ? WHERE slug = 'dogum-izni-hesaplama'", [$aoSakla['tool2']['content']]);
$aoDb->query("UPDATE pages SET content = ? WHERE section = 'oranlar' AND slug = 'defter-tutma-hadleri'", [$aoSakla['page']]);
$aoDb->query("UPDATE pages SET content = ?, updated_at = ? WHERE section = 'oranlar' AND slug = 'sgk-taban-tavan'", [$aoSgkSakla['content'], $aoSgkSakla['updated_at']]);
$aoDb->query("DELETE FROM code_sync WHERE tool_slug IN ('leasing-kredi-karsilastirma', 'dogum-izni-hesaplama')");
foreach ($aoSakla['sync'] as $aoR) {
    $aoDb->insert('code_sync', $aoR);
}
$aoDb->query("DELETE FROM audit_log WHERE detail LIKE '0139:%'");
Cache::clear();
Tools::flush();
