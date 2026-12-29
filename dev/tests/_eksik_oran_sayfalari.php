<?php
declare(strict_types=1);

/**
 * Eksik oran sayfaları (migration 0070): yasal faiz, reeskont/avans, kredi kartı azami faiz, TCMB döviz kurları,
 * memur ve emekli zam oranları.
 *  - beş sayfa render olur, kategorisi doğru, çiğ yer tutucu kalmaz, güncel değerler parametreyle aynı, SSS 3–5 soru, "Son güncelleme"
 *  - sahte OG güncellemesi (TcmbReeskont, ağ yok) reeskont ve yasal faiz sayfalarının metnini değiştirir; geri alınınca eski hâline döner
 *  - zam parametresi değişince (TÜİK ilanı) zam sayfası yeni dönemi gösterir
 *  - döviz sayfası TCMB'ye ulaşılamazken (sahte istemci, ağ yok) çalışır: önbellekteki son tablo + uyarı ya da hata notu, kısa önbellek
 *  - migration 0070 idempotent, panelden düzenlenmiş sayfa/araç içeriğine dokunmaz (audit notu)
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\PageController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Kaynaklar\TcmbReeskont;
use App\Core\Guncelleme\Yanit;
use App\Core\Guncelleme\Yonetici;
use App\Core\RateWidgets;
use App\Core\Request;
use App\Core\Tcmb;
use App\Tools\Dovizcevirici\TcmbKur;

$eoDb = Database::instance();
$eoSlug = ['yasal-faiz-orani' => 'enflasyon-endeks-faiz', 'reeskont-ve-avans-faiz-orani' => 'enflasyon-endeks-faiz',
    'kredi-karti-azami-faiz-oranlari' => 'enflasyon-endeks-faiz', 'tcmb-doviz-kurlari' => 'enflasyon-endeks-faiz',
    'memur-ve-emekli-zam-oranlari' => 'ucret-sgk'];
$eoSay = static fn (float|int|string $v): string => str_replace('.', ',', (string) (0 + $v));

// Döviz kurları: sabit saat (02.12.2026 16:00, ilan saatinden sonra) + fikstür → ağ yok
TcmbKur::simdiAyarla((new DateTimeImmutable('2026-12-02 16:00', new DateTimeZone('Europe/Istanbul')))->getTimestamp());
$eoKurTemizle = static function (): void {
    foreach (['tcmbkur_g_20261202', 'tcmbkur_y_20261202', 'tcmbkur_h_20261202', 'tcmbkur_b_20261202'] as $k) {
        Cache::forget($k);
    }
    @unlink(TcmbKur::yedekDosyasi()); // kalıcı son kur yedeği (Cache::clear silmez)
    for ($i = 1; $i <= 14; $i++) {
        $k = date('Ymd', strtotime('2026-12-02 -' . $i . ' days'));
        foreach (['g', 'y', 'h', 'b'] as $o) {
            Cache::forget('tcmbkur_' . $o . '_' . $k);
        }
    }
};
$eoKurTemizle();

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$eoRender = static function (string $slug): string {
    $_SERVER['REQUEST_URI'] = '/oranlar/' . $slug;
    $_SERVER['QUERY_STRING'] = '';
    $keep = $_GET;
    $_GET = [];
    $problems = [];
    set_error_handler(static function (int $no, string $msg) use (&$problems): bool {
        if (!str_contains($msg, 'header')) {
            $problems[] = $msg;
        }
        return true;
    });
    ob_start();
    try {
        (new PageController())->inSection(new Request(), $slug);
    } catch (Throwable $e) {
        $problems[] = $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $problems ? 'HATA: ' . implode(' | ', $problems) : $html;
};
$eoIcerik = static function (string $slug) use ($eoDb): string {
    $p = $eoDb->fetch("SELECT * FROM pages WHERE slug = ? AND section = 'oranlar'", [$slug]);
    return $p ? PageController::content($p) : '';
};

// ---------------------------------------------------------------- 1) Kayıt, kategori, sayı
$eoKat = [];
foreach ($eoSlug as $s => $k) {
    $eoKat[$s] = (string) $eoDb->value('SELECT c.slug FROM pages p JOIN page_categories c ON c.id = p.category_id WHERE p.slug = ? AND p.section = ?', [$s, 'oranlar']);
}
$eq('eksik oranlar: beş sayfa aktif ve doğru kategoride', $eoKat, $eoSlug);
$eq('eksik oranlar: oranlar bölümünde 25 aktif sayfa (17 + 5 + zam tablosu, MTV ve harç)', (int) $eoDb->value("SELECT COUNT(*) FROM pages WHERE section = 'oranlar' AND is_active = 1"), 25);

// ---------------------------------------------------------------- 2) Render: hata yok, çiğ yer tutucu yok, SSS, kaynak, güncelleme tarihi
$eoSayfa = [];
$eoDurum = [];
foreach (array_keys($eoSlug) as $s) {
    $h = $eoRender($s);
    $eoSayfa[$s] = $h;
    preg_match('#<h2[^>]*>Sık sorulan sorular</h2>(.*?)<h2#s', $h, $faq);
    $sss = substr_count($faq[1] ?? '', '<h3');
    $eoDurum[$s] = [
        str_starts_with($h, 'HATA') ? $h : 'ok',
        (bool) preg_match("/\{\{\s*[a-z_]+:[a-z0-9_-]+\s*\}\}/", $h),
        $sss >= 3 && $sss <= 5,
        str_contains($h, 'Son güncelleme'),
        (bool) preg_match('#<a href="https://www\.(tcmb|mevzuat)\.gov\.tr#', $h),
        (bool) preg_match('#<a href="[^"]*/araclar/#', $h),
        (bool) preg_match('#örneği</h3>#u', $h),
        // Yasal faiz ve kredi kartı sayfaları 24.12.2026'da yenilendi (2027 oran koşulu ve dilim sınırları)
        // içerikteki "Son kontrol: GG.AA.YYYY" tek biçimde ve makine okunur tarihle gösterilir (LegalText::kaynakKontrolu)
        str_contains($h, 'aynaklarla son karşılaştırma: ' . (in_array($s, ['yasal-faiz-orani', 'kredi-karti-azami-faiz-oranlari'], true)
            ? '<time datetime="2026-12-24">24.12.2026</time>' : '<time datetime="2026-12-02">02.12.2026</time>')),
    ];
}
$eq('eksik oranlar: render, yer tutucu yok, 3–5 SSS, güncelleme tarihi, resmî kaynak linki, araç linki, tarihli örnek',
    $eoDurum, array_fill_keys(array_keys($eoSlug), ['ok', false, true, true, true, true, true, true]));

// ---------------------------------------------------------------- 3) Değerler parametreyle aynı
$eoBugun = date('Y-m-d');
$eoTc = array_values(array_filter(Tcmb::oranlar(), static fn (array $r): bool => $r[0] <= $eoBugun));
$eoTcSon = end($eoTc);
$eoRe = $eoIcerik('reeskont-ve-avans-faiz-orani');
$eq('eksik oranlar: reeskont sayfası güncel reeskont/avans oranını parametreden gösterir', [
    str_contains($eoRe, 'TCMB reeskont (iskonto) oranı bugün yıllık %' . App\Core\Num::tl($eoTcSon[1]) . ', avans faiz oranı yıllık %' . App\Core\Num::tl($eoTcSon[2])),
    str_contains($eoRe, date('d.m.Y', strtotime($eoTcSon[0])) . ' tarihinden beri'),
    str_contains($eoRe, '<th scope="row">' . date('d.m.Y', strtotime($eoTcSon[0]))),
], [true, true, true]);

$eoKk = json_decode((string) $eoDb->value("SELECT svalue FROM settings WHERE skey = 'kredikarti_oran_tarihcesi'"), true) ?: [];
$eoKkSon = end($eoKk);
$eoKkH = $eoIcerik('kredi-karti-azami-faiz-oranlari');
$eq('eksik oranlar: kredi kartı sayfası güncel azami oranları parametreden gösterir', [
    is_array($eoKkSon),
    str_contains($eoKkH, 'akdi %' . $eoSay($eoKkSon[3] ?? 0) . ', gecikme %' . $eoSay($eoKkSon[4] ?? 0)),
    str_contains($eoKkH, 'akdi %' . $eoSay($eoKkSon[7] ?? 0) . ', gecikme %' . $eoSay($eoKkSon[8] ?? 0)),
], [true, true, true]);

$eoYf = App\Core\OranTablolari::yasalFaizDonemleri();
$eoYfBilinen = array_values(array_filter($eoYf, static fn (array $d): bool => $d[1] !== null && $d[0] <= $eoBugun));
$eoYfSon = end($eoYfBilinen);
$eoYfH = $eoIcerik('yasal-faiz-orani');
$eq('eksik oranlar: yasal faiz sayfası güncel kanuni faizi gösterir; 7589 kuralı (31.12 reeskont × %80) parametreyle tutarlı', [
    str_contains($eoYfH, 'kanuni (yasal) faiz oranı yıllık %' . $eoSay($eoYfSon[1])),
    // 2026 ikinci yarı: önceki yıl 31.12 reeskont oranının %80'i
    $eoYfSon[0] >= '2026-07-31' ? abs($eoYfSon[1] - round(0.8 * (float) Tcmb::oranAt('2025-12-31'), 2)) < 0.001 : true,
], [true, true]);

$eoZam = App\Core\OranTablolari::zamDonemleri();
$eoZamBilinen = array_values(array_filter($eoZam, static fn (array $d): bool => $d['ssk'] !== null && $d['memur'] !== null));
$eoZamSon = end($eoZamBilinen);
$eoZamH = $eoIcerik('memur-ve-emekli-zam-oranlari');
$eq('eksik oranlar: zam sayfası son dönemi ve SSK oranını parametreden (emeklizam_tufe_*) gösterir', [
    $eoZamSon['ad'],
    str_contains($eoZamH, $eoZamSon['ad'] . ' döneminde SSK ve Bağ-Kur emeklileri %' . $eoSay($eoZamSon['ssk'])),
    (float) str_replace(',', '.', (string) $eoDb->value("SELECT svalue FROM settings WHERE skey = 'emeklizam_tufe_2026_1'")) === (float) $eoZamSon['ssk'],
], ['Temmuz 2026', true, true]);

// ---------------------------------------------------------------- 4) Sahte OG güncellemesi: TCMB yeni reeskont oranı → sayfa metni değişir → geri al
$eoTarih = date('Y-m-d', strtotime($eoBugun . ' +10 days'));
$eoSatirlar = '';
foreach (Tcmb::oranlar() as [$t, $r, $a]) {
    $eoSatirlar .= '<tr><td>' . date('d.m.Y', strtotime($t)) . '</td><td>' . $eoSay($r) . '</td><td>' . $eoSay($a) . '</td></tr>';
}
$eoSatirlar .= '<tr><td>' . date('d.m.Y', strtotime($eoTarih)) . '</td><td>36,5</td><td>37,5</td></tr>';
$eoHtml = '<table><tr><th>Yürürlük Tarihi</th><th>Reeskont İşlemlerinde Uygulanan İskonto Oranı (%) (Yıllık)</th>'
    . '<th>Avans İşlemlerinde Uygulanan Faiz Oranı (%) (Yıllık)</th></tr>' . $eoSatirlar . '</table>';
$eoIstemci = new class ([TcmbReeskont::URL => new Yanit(200, $eoHtml)]) extends Istemci {
    public function __construct(public array $harita)
    {
    }

    protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
    {
        return $this->harita[$url] ?? throw new IstemciHatasi('Fikstür yok: ' . $url);
    }
};
$eoOnceki = (string) $eoDb->value('SELECT svalue FROM settings WHERE skey = ?', [Tcmb::KEY]);
$eoY = new Yonetici($eoIstemci, [new TcmbReeskont()], null, $eoBugun);
$eoR = $eoY->sorgula('tcmb_reeskont', true, 'panel', 0);
try {
    $eq('eksik oranlar e2e: OG yeni TCMB satırını uyguladı', [$eoR['durum'] ?? null, $eoR['uygulandi'] ?? null], ['guncelleme_var', true]);
    // Yürürlük günü gelmeden güncel oran değişmez; tarihçede "yürürlüğe girecek" satır görünür
    $eoRe2 = $eoIcerik('reeskont-ve-avans-faiz-orani');
    $eq('eksik oranlar e2e: ileri tarihli satır tarihçede, güncel oran henüz eski', [
        str_contains($eoRe2, date('d.m.Y', strtotime($eoTarih))),
        str_contains($eoRe2, 'oranı bugün yıllık %' . App\Core\Num::tl($eoTcSon[1])),
    ], [true, true]);
} finally {
    if (!empty($eoR['uygulandi'])) {
        $eoY->geriAl((int) $eoR['gecmis_id'], 0);
    } else {
        $eoDb->update('settings', ['svalue' => $eoOnceki], 'skey = :k', ['k' => Tcmb::KEY]);
        Depo::onbellekTemizle();
    }
}
// Yürürlüğe girmiş yeni oran (bugünlü satır doğrudan parametreye yazılır; OG 30 gün sınırıyla aynı yol: Depo::onbellekTemizle)
$eoListe = json_decode($eoOnceki, true);
$eoListe[] = [$eoBugun, 36.5, 37.5];
$eoDb->update('settings', ['svalue' => json_encode($eoListe)], 'skey = :k', ['k' => Tcmb::KEY]);
Depo::onbellekTemizle();
try {
    $eoRe3 = $eoIcerik('reeskont-ve-avans-faiz-orani');
    $eq('eksik oranlar: parametre değişince reeskont sayfası metni ve önceki oran cümlesi değişir, tarihli örnek sabit kalır', [
        str_contains($eoRe3, 'oranı bugün yıllık %36,50, avans faiz oranı yıllık %37,50'),
        str_contains($eoRe3, 'reeskont oranı %' . App\Core\Num::tl($eoTcSon[1]) . ', avans oranı %' . App\Core\Num::tl($eoTcSon[2]) . ' idi'),
        str_contains($eoRe3, '100.000 × 38,75 × 92 / 36.000'),
    ], [true, true, true]);
} finally {
    $eoDb->update('settings', ['svalue' => $eoOnceki], 'skey = :k', ['k' => Tcmb::KEY]);
    Depo::onbellekTemizle();
}
$eq('eksik oranlar: geri alındı, reeskont sayfası yine eski oranı gösterir',
    str_contains($eoIcerik('reeskont-ve-avans-faiz-orani'), 'oranı bugün yıllık %' . App\Core\Num::tl($eoTcSon[1])), true);

// Zam: TÜİK Temmuz–Aralık 2026 değişimi açıklandı (parametre) → sayfa Ocak 2027'yi gösterir
$eoZamK = 'emeklizam_tufe_2026_2';
$eoZamOnceki = $eoDb->value('SELECT svalue FROM settings WHERE skey = ?', [$eoZamK]);
$eoDb->update('settings', ['svalue' => '12.34'], 'skey = :k', ['k' => $eoZamK]);
Depo::onbellekTemizle();
try {
    $eoZamH2 = $eoIcerik('memur-ve-emekli-zam-oranlari');
    $eq('eksik oranlar: zam parametresi değişince sayfa yeni dönemi gösterir', [
        $eoZamOnceki !== false && $eoZamOnceki !== null,
        str_contains($eoZamH2, 'Ocak 2027 döneminde SSK ve Bağ-Kur emeklileri %12,34'),
        str_contains($eoZamH2, '{{'),
    ], [true, true, false]);
} finally {
    $eoDb->update('settings', ['svalue' => (string) $eoZamOnceki], 'skey = :k', ['k' => $eoZamK]);
    Depo::onbellekTemizle();
}

// ---------------------------------------------------------------- 5) Döviz kurları: normal, TCMB'ye ulaşılamaz (önbellekte son kur / hiç yok)
$eoKurTemizle();
TcmbKur::istemciAyarla(null); // test kipi: fikstür klasörü
RateWidgets::$onbellekSiniri = null;
$eoDv = $eoRender('tcmb-doviz-kurlari');
$eq('eksik oranlar döviz: bugünkü tablo (fikstür 02.12.2026), normal önbellek süresi', [
    str_contains($eoDv, '02.12.2026'), str_contains($eoDv, '<tr id="kur-usd">'), str_contains($eoDv, '50,7677'), str_contains($eoDv, '55,2432'),
    str_contains($eoDv, 'ulaşılamadı'), RateWidgets::$onbellekSiniri,
], [true, true, true, true, false, null]);

// İlk çizim kalıcı yedeği (son kontrol anıyla) yazdı; sonraki çizimler TCMB'ye ÇIKMAZ, yalnız yedekten okur
$eoYedek = TcmbKur::yedek();
$eq('eksik oranlar döviz F1: ilk başarılı çizim kalıcı yedeği önbellek klasörü dışında yazar (tarih, son kontrol)', [
    is_array($eoYedek), $eoYedek['tablo']['tarih'] ?? null, ($eoYedek['kontrol'] ?? 0) === TcmbKur::simdi(), str_contains(TcmbKur::yedekDosyasi(), '/kur/tcmb-son.json'),
    is_file(TcmbKur::yedekDosyasi()), glob(dirname(TcmbKur::yedekDosyasi()) . '/*.tmp') ?: [],
], [true, '2026-12-02', true, true, true, []]);

// TCMB'ye ulaşılamıyor ama son kontrol taze (< YEDEK_TAZE): tablo uyarısız, ağa çıkılmaz (eski hata: TCMB çalışırken "ulaşılamadı")
$eoIstek = 0;
TcmbKur::istemciAyarla(static function (string $url) use (&$eoIstek): array {
    $eoIstek++;
    return [0, ''];
});
foreach (['g', 'y', 'h', 'b'] as $o) {
    Cache::forget('tcmbkur_' . $o . '_20261202');
}
RateWidgets::$onbellekSiniri = null;
$eoDv2 = $eoRender('tcmb-doviz-kurlari');
$eq('eksik oranlar döviz F1: taze yedek → tablo, "ulaşılamadı" yok, son kontrol notu, TCMB isteği yok, normal önbellek', [
    str_starts_with($eoDv2, 'HATA'), str_contains($eoDv2, 'ulaşılamadı'), str_contains($eoDv2, 'alınamadı'), str_contains($eoDv2, '50,7677'),
    str_contains($eoDv2, 'son kontrol 02.12.2026 16:00'), $eoIstek, RateWidgets::$onbellekSiniri,
], [false, false, false, true, true, 0, null]);

// Önbellek temizliği (yayın, OG, panel kaydı: Cache::clear) yedeği silmez; sayfa yine yedekten, ağsız
Cache::clear();
$eoDvTemiz = $eoRender('tcmb-doviz-kurlari');
$eq('eksik oranlar döviz F1: Cache::clear sonrası yedek okunur, tablo var, TCMB isteği yok', [
    is_file(TcmbKur::yedekDosyasi()), str_contains($eoDvTemiz, '<tr id="kur-usd">'), str_contains($eoDvTemiz, '50,7677'), str_contains($eoDvTemiz, 'alınamadı'), $eoIstek,
], [true, true, true, false, 0]);

// Son kontrol bayat (cron TCMB'ye 2 saattir ulaşamıyor): tablo tarihli uyarıyla, kısa önbellek; yanıltıcı "henüz ilan edilmedi" notu yok
TcmbKur::simdiAyarla((new DateTimeImmutable('2026-12-03 18:30', new DateTimeZone('Europe/Istanbul')))->getTimestamp());
RateWidgets::$onbellekSiniri = null;
$eoDvBayat = $eoRender('tcmb-doviz-kurlari');
$eq('eksik oranlar döviz F1: bayat yedek → tablo + tarihli uyarı (tablo tarihi, son kontrol), kısa önbellek, TCMB isteği yok', [
    str_starts_with($eoDvBayat, 'HATA'), str_contains($eoDvBayat, '50,7677'),
    str_contains($eoDvBayat, "TCMB'den güncel kur alınamadı (son başarılı kontrol 02.12.2026 16:00). Son başarılı kur tablosu (02.12.2026 tarihli) gösteriliyor"),
    str_contains($eoDvBayat, 'henüz ilan edilmedi'), RateWidgets::$onbellekSiniri, $eoIstek,
], [false, true, true, false, RateWidgets::KISA_ONBELLEK, 0]);
// Tazelik sınırı: tam YEDEK_TAZE − 1 sn taze, YEDEK_TAZE bayat
$eoKontrol = TcmbKur::yedek()['kontrol'];
TcmbKur::simdiAyarla($eoKontrol + TcmbKur::YEDEK_TAZE - 1);
$eoS1 = TcmbKur::sayfa()['durum'];
TcmbKur::simdiAyarla($eoKontrol + TcmbKur::YEDEK_TAZE);
$eq('eksik oranlar döviz F1: YEDEK_TAZE sınırı (taze → ok, sınırda → eski)', [$eoS1, TcmbKur::sayfa()['durum'], $eoIstek], ['ok', 'eski', 0]);
TcmbKur::simdiAyarla((new DateTimeImmutable('2026-12-02 16:00', new DateTimeZone('Europe/Istanbul')))->getTimestamp());

// Yedek yokken (eski davranış) TCMB'ye ulaşılamazsa: önbellekteki gün yine ağsız, bugünün negatif önbelleği ardışık çizimde ağa çıkmaz
@unlink(TcmbKur::yedekDosyasi());
$eoRender('tcmb-doviz-kurlari');
$eoIstek = 0;
$eoRender('tcmb-doviz-kurlari');
$eq('eksik oranlar döviz: 60 sn negatif önbellek, ikinci görüntülemede TCMB isteği yok', $eoIstek, 0);

// Hiç başarılı kur yok (soğuk önbellek) + TCMB yok → hata notu, tablo yok, sayfa yine açılır
$eoKurTemizle();
$eoDv3 = $eoRender('tcmb-doviz-kurlari');
$eq('eksik oranlar döviz: soğuk önbellek + TCMB yok → not, sayfa diğer içerikle açılır, kur uydurulmaz', [
    str_starts_with($eoDv3, 'HATA'), str_contains($eoDv3, "TCMB'ye şu an ulaşılamadı."), str_contains($eoDv3, '<tr id="kur-usd">'),
    str_contains($eoDv3, 'Döviz ve efektif kur farkı'), RateWidgets::$onbellekSiniri,
], [false, true, false, true, RateWidgets::KISA_ONBELLEK]);
TcmbKur::istemciAyarla(null);
TcmbKur::simdiAyarla(null);
$eoKurTemizle();
RateWidgets::$onbellekSiniri = null;

// ---------------------------------------------------------------- 6) Arama: tablo satırları OranSatirlari'nda
$eoAk = iterator_to_array((static fn () => yield from (new App\Core\Arama\Kaynaklar\OranSatirlari())->belgeler())(), false);
$eoUrl = array_column($eoAk, 'url');
$eq('eksik oranlar arama: tarihçe satırları dizinde (reeskont, kredi kartı, kanuni/ticari faiz, zam), döviz tablosu yok', [
    (bool) preg_grep('#^/oranlar/reeskont-ve-avans-faiz-orani\#ra-#', $eoUrl), (bool) preg_grep('#^/oranlar/kredi-karti-azami-faiz-oranlari\#kk-#', $eoUrl),
    (bool) preg_grep('#^/oranlar/yasal-faiz-orani\#yf-#', $eoUrl), (bool) preg_grep('#^/oranlar/yasal-faiz-orani\#tf-#', $eoUrl),
    (bool) preg_grep('#^/oranlar/memur-ve-emekli-zam-oranlari\#zm-#', $eoUrl), (bool) preg_grep('#tcmb-doviz-kurlari#', $eoUrl),
], [true, true, true, true, true, false]);

// ---------------------------------------------------------------- 7) Migration 0070: idempotent, panel düzenlemesine dokunmaz
$eoMig = require ROOT_PATH . '/database/migrations/0070_eksik_oran_sayfalari.php';
$eoAnlik = static fn (): array => [
    $eoDb->fetchAll("SELECT slug, content, category_id, updated_at FROM pages WHERE section = 'oranlar' ORDER BY slug"),
    $eoDb->fetchAll('SELECT slug, content FROM tools ORDER BY slug'),
];
$eoA = $eoAnlik();
$eoMig['up']($eoDb);
$eq('eksik oranlar 0070: ikinci çalıştırma hiçbir şeyi değiştirmez', $eoAnlik() === $eoA, true);

$eoPanel = '<p>Panelden düzenlendi.</p>';
$eoDb->update('pages', ['content' => $eoPanel, 'category_id' => null], 'slug = :s', ['s' => 'yasal-faiz-orani']);
$eoDb->update('pages', ['content' => $eoPanel], 'slug = :s', ['s' => 'parametre-merkezi']);
$eoDb->update('tools', ['content' => $eoPanel], 'slug = :s', ['s' => 'reeskont-hesaplama']);
// Yalnız bu testte panelden düzenlenen iki kaydın notu sayılır: araç içeriği meta.php'de sonradan (Kod ile eşitle yoluyla) değişen
// araçlar (ör. 0077 denetim düzeltmeleri: kredikarti, memurzam, emeklizam) 0070'in tekrar çalıştırılmasında da "değiştirilmiş" notu üretir.
$eoNotSql = "SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND (detail LIKE '0070: /oranlar/parametre-merkezi%' OR detail LIKE '0070: reeskont-hesaplama%')";
$eoNot = (int) $eoDb->value($eoNotSql);
ob_start();
$eoMig['up']($eoDb);
ob_end_clean();
$eq('eksik oranlar 0070: panelden düzenlenmiş sayfa/araç içeriği korunur, kategorisi boş sayfaya kategori atanır, not düşülür', [
    (string) $eoDb->value("SELECT content FROM pages WHERE slug = 'yasal-faiz-orani'"),
    (string) $eoDb->value("SELECT content FROM pages WHERE slug = 'parametre-merkezi'"),
    (string) $eoDb->value("SELECT content FROM tools WHERE slug = 'reeskont-hesaplama'"),
    (string) $eoDb->value('SELECT c.slug FROM pages p JOIN page_categories c ON c.id = p.category_id WHERE p.slug = ?', ['yasal-faiz-orani']),
    (int) $eoDb->value($eoNotSql) - $eoNot,
], [$eoPanel, $eoPanel, $eoPanel, 'enflasyon-endeks-faiz', 2]);

// Sayfa panelden silinmişse yeniden eklenir; panelden pasif yapılmışsa dokunulmaz
$eoDb->update('pages', ['is_active' => 0], 'slug = :s', ['s' => 'tcmb-doviz-kurlari']);
$eoMig['up']($eoDb);
$eq('eksik oranlar 0070: pasif sayfaya dokunulmaz', (int) $eoDb->value("SELECT is_active FROM pages WHERE slug = 'tcmb-doviz-kurlari'"), 0);

// Test veritabanını eski hâline getir
$eoOranlar = require ROOT_PATH . '/database/content/oranlar.php';
$eoDb->update('pages', ['content' => $eoOranlar['yasal-faiz-orani'][1]], 'slug = :s', ['s' => 'yasal-faiz-orani']);
$eoDb->update('pages', ['content' => $eoOranlar['parametre-merkezi'][1]], 'slug = :s', ['s' => 'parametre-merkezi']);
$eoDb->update('pages', ['is_active' => 1], 'slug = :s', ['s' => 'tcmb-doviz-kurlari']);
$eoDb->update('tools', ['content' => (require ROOT_PATH . '/app/tools/reeskont/meta.php')['content']], 'slug = :s', ['s' => 'reeskont-hesaplama']);
Cache::clear();
