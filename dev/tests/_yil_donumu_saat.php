<?php
declare(strict_types=1);

/**
 * Yıl dönümü: ortak saat kaynağı (App\Core\Saat) ve 2 Ocak 2027 tarihli davranış — dev/test-araclar.php tarafından yüklenir.
 *  - Saat yalnız test kipinde sabitlenir (sabitle() ya da MUHASEBE_TEST_BUGUN); test dışında sabitleme hata verir / yok sayılır.
 *  - Tatil mesaisi Ocak'ta yeni yılın tatillerini listeler (bordro parametreleri yürürlükteki dönemden).
 *  - Memur maaşı katsayısı yayımlanmamış Ocak'ı önceki yılın katsayısıyla hesaplamaz; önceki yılın Aralık'ı yıl seçiciyle hesaplanır.
 *  - Sayfa içi "{yıl} parametreleri" etiketleri değerlerin yılını söyler: yeni yılın dönemi kısmen yayındayken (ör. yalnız pasaport harcı)
 *    ya da açıkça seçilmişken asgari ücret girilmeden "2027" denmez; değerler girilince 2027 olur.
 *  - Ana sayfa temel değer bandı yürürlükteki parametrelerden gelir (elle kip ayarı ve ayar yedeği).
 *  - Harcırah özel sektör dönemi, binek oto eksik yıl ve emekli ikramiyesi katsayı notları.
 *  - Gecikme zammı ve tecil faizinin 27.11.2026 dönemi (3,2 / 29 / 29; temel değer 3,7 / 39 / 39) 2027 tarihli hesaplarda ve
 *    parametre yılı 2027'ye ilerletildikten sonra (YilDevri) araçlarda ve ana sayfada sürer.
 * Testin yazdığı 2027 kayıtları ve ayarlar sonunda geri alınır; gün sistem saatine döner.
 */

use App\Controllers\HomeController;
use App\Controllers\ToolController;
use App\Core\BaslikYili;
use App\Core\Cache;
use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Saat;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\TemelDegerler;
use App\Core\Tools;
use App\Core\YilDevri;
use App\Tools\Binekoto\Calculator as Binek;
use App\Tools\Emekliikramiye\Calculator as Ikramiye;
use App\Tools\Gecikmezammi\Calculator as Gz;
use App\Tools\Harcirah\Harcirah;
use App\Tools\Maas\Bordro;
use App\Tools\Memurmaasi\Calculator as Memur;
use App\Tools\Tatilmesai\TatilMesai;

$ysDb = Database::instance();
$ysYenile = static function (): void {
    Settings::flush();
    Tax::flush();
    Cache::clear();
    Tax::setDate(null);
};
$ysSakla = [];
foreach (['parametre_yili', 'home_facts_elle', 'fact_1_value', 'fact_1_label'] as $k) {
    $ysSakla[$k] = $ysDb->fetch('SELECT svalue, updated_at FROM settings WHERE skey = ?', [$k]) ?: null;
}
$ysGetSakla = $_GET;
$ysUriSakla = $_SERVER['REQUEST_URI'] ?? null;
$ysEnvSakla = getenv('MUHASEBE_TEST_BUGUN');
$ysTemizle = static function () use ($ysDb, $ysSakla, $ysYenile): void {
    $ysDb->delete('param_values', "valid_from = '2027-01-01'");
    $ysDb->delete('audit_log', "action = 'parametre_yil_devri'");
    foreach ($ysSakla as $k => $r) {
        if ($r === null) {
            $ysDb->delete('settings', 'skey = ?', [$k]);
        } else {
            $ysDb->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', [$r['svalue'], $r['updated_at'], $k]);
        }
    }
    $ysYenile();
};
// Araç sayfası: ToolController::show çıktısı (GET; $get hesap girdileri)
$ysSayfa = static function (string $slug, array $get = []): string {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/araclar/' . $slug;
    $_GET = $get;
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new ToolController())->show(new Request(), Tools::bySlug($slug));
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = [];
        Tax::setDate(null);
    }
    return $html;
};
// Yeni yıl değeri: önceki yılın değerinin %30 fazlası (JSON içindeki sayılar dahil); önceki yıldan farklı olduğu için "girilmiş" sayılır
$ysArtir = static function (mixed $v) use (&$ysArtir): mixed {
    if (is_array($v)) {
        return array_map($ysArtir, $v);
    }
    return is_int($v) || is_float($v) ? round($v * 1.3, 2) : $v;
};
$ysYayinla = static function (array $anahtarlar) use ($ysDb, $ysArtir, $ysYenile): void {
    if (!$ysDb->value("SELECT 1 FROM param_values WHERE skey = 'parametre_yili' AND valid_from = '2027-01-01'")) {
        $ysDb->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => '2027-01-01', 'svalue' => '2027', 'status' => 'yayinda', 'note' => '', 'updated_at' => Database::now()]);
    }
    foreach ($anahtarlar as $k) {
        $v = Tax::getAt($k, new DateTimeImmutable('2026-12-31'));
        $j = json_decode($v, true);
        $yeni = is_array($j) ? (string) json_encode($ysArtir($j)) : (string) round((float) str_replace(',', '.', $v) * 1.3, 2);
        $ysDb->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $yeni, 'status' => 'yayinda', 'note' => '', 'updated_at' => Database::now()]);
    }
    $ysYenile();
};

$ysTemizle();
$eq('yıl dönümü: başlangıç temel yılı 2026, 2027 dönemi yok', [Tax::baseYear(), Tax::periods()], [2026, [2026]]);

try {
    // ---------- Saat: sabitleme, ortam değişkeni, test dışı koruma
    $ysGercek = (new DateTimeImmutable('today'))->format('Y-m-d');
    putenv('MUHASEBE_TEST_BUGUN');
    Saat::sabitle(null);
    $eq('saat: sabitlenmemişken sistem günü', Saat::bugun()->format('Y-m-d'), $ysGercek);
    putenv('MUHASEBE_TEST_BUGUN=2027-03-04');
    $eq('saat: MUHASEBE_TEST_BUGUN test kipinde günü verir', [Saat::bugun()->format('Y-m-d'), Saat::yil(), Saat::simdi()->format('Y-m-d')], ['2027-03-04', 2027, '2027-03-04']);
    putenv('MUHASEBE_TEST_BUGUN=2027-02-30');
    $eq('saat: geçersiz MUHASEBE_TEST_BUGUN yok sayılır', Saat::bugun()->format('Y-m-d'), $ysGercek);
    putenv('MUHASEBE_TEST_BUGUN=2027-03-04');
    Saat::sabitle(new DateTimeImmutable('2027-01-02 15:30'));
    $eq('saat: sabitle() ortam değişkeninin önüne geçer, saat 00:00', Saat::bugun()->format('Y-m-d H:i'), '2027-01-02 00:00');
    putenv('MUHASEBE_TEST_BUGUN');
    // Test dışı: Config::$test kapatılınca sabit gün okunmaz ve sabitle() hata verir
    $ysTestBayragi = new ReflectionProperty(Config::class, 'test');
    $ysTestBayragi->setValue(null, false);
    try {
        $ysTestDisi = Saat::bugun()->format('Y-m-d');
        $ysHata = '';
        try {
            Saat::sabitle(new DateTimeImmutable('2030-01-01'));
        } catch (LogicException $e) {
            $ysHata = $e->getMessage();
        }
    } finally {
        $ysTestBayragi->setValue(null, true);
    }
    $eq('saat: test kipi dışında sabit gün yok sayılır, sabitle() hata verir', [$ysTestDisi, $ysHata], [$ysGercek, 'Saat yalnız test kipinde sabitlenebilir.']);
    $eq('saat: Tax ve başlık yılı ortak saati kullanır (2027-01-02, 2027 dönemi yok)', [Tax::date()->format('Y-m-d'), Tax::defaultPeriod(), Tax::period(),
        BaslikYili::yil('tool:maas-hesaplama')], ['2027-01-02', 2026, 2026, 2026]);

    // ---------- Tatil mesaisi: 2027 tatilleri Ocak'ta listede, bordro parametreleri 2026
    $ys2027 = TatilMesai::gunler(2027);
    $ysTatil = $ysSayfa('resmi-tatil-mesaisi-hesaplama');
    $ysTatilSecenek = [];
    preg_match_all('/name="g\[\]" value="(\d{4}-\d{2}-\d{2})"/', $ysTatil, $m);
    $ysTatilSecenek = $m[1];
    $eq('tatil mesaisi 02.01.2027: 2027 tatilleri (yılbaşı ve bayramlar) seçilebilir, 2026 yok', [str_contains($ysTatil, '2027 yılında çalıştığınız resmî tatil günleri'),
        $ysTatilSecenek === array_keys($ys2027), in_array('2027-01-01', $ysTatilSecenek, true),
        count(array_filter($ysTatilSecenek, static fn (string $t): bool => str_starts_with($t, '2027-03'))) >= 3, str_contains($ysTatil, 'value="2026-')],
        [true, true, true, true, false]);
    $eq('tatil mesaisi 02.01.2027: parametre notu 2026 (2027 asgari ücreti yok)', [str_contains($ysTatil, '2026 parametreleri: brüt asgari ücret 33.030,00'),
        str_contains($ysTatil, '2027 parametreleri')], [true, false]);
    $ysTatil = $ysSayfa('resmi-tatil-mesaisi-hesaplama', ['brut' => '45.000', 'g' => ['2027-01-01']]);
    $eq('tatil mesaisi 02.01.2027: 01.01.2027 mesaisi hesaplanır (Ocak bordrosu)', [str_contains($ysTatil, '1.500,00 TL'), str_contains($ysTatil, 'data-o="ay">Ocak')], [true, true]);

    // ---------- Memur maaşı: Ocak 2027 katsayısı yok → açık hata; Aralık 2026 yıl seçiciyle hesaplanır
    $ysMq = ['ay' => '1', 'rejim' => '5510', 'derece' => '9', 'kademe' => '1', 'ek' => '3600', 'hizmet' => '12', 'yan' => '800', 'oht' => '40', 'ekodeme' => '85'];
    $eq('memur maaşı 02.01.2027: hesap yılı 2027, seçilebilir yıllar 2026–2027', [Memur::hesapYili(), Memur::yillar()], [2027, [2026, 2027]]);
    $ysM = Memur::sorgu($ysMq, 1);
    $eq('memur maaşı 02.01.2027 Ocak: Ocak 2026 katsayısıyla hesaplamaz, "henüz yayımlanmadı" + son katsayı dönemi', [$ysM['sonuc'], str_starts_with((string) $ysM['hata'], Memur::YAYIMLANMADI),
        str_contains((string) $ysM['hata'], 'Kayıtlı son katsayılar Temmuz–Aralık 2026 aylarına aittir'), $ysM['hataAlan']], [null, true, true, ['ay']]);
    Tax::setPeriod(2026);
    $ysM = Memur::sorgu(['ay' => '12'] + $ysMq, 1);
    Tax::setPeriod(null);
    $eq('memur maaşı 02.01.2027, yıl 2026 seçili: Aralık 2026 Temmuz 2026 katsayılarıyla', [$ysM['hata'], $ysM['sonuc']['donemBaslangic'] ?? null], [null, '2026-07-01']);
    $ysMemur = $ysSayfa('memur-maasi-hesaplama', $ysMq);
    preg_match('/<script type="application\/json" id="memurmaasi-veri">(.*?)<\/script>/s', $ysMemur, $m);
    $ysVeri = json_decode($m[1] ?? '', true);
    $eq('memur maaşı 02.01.2027 sayfa: hata, yıl seçici 2027 seçili, istemci yılı 2027 (JS aynı dönemi kurar)', [str_contains($ysMemur, 'role="alert">' . Memur::YAYIMLANMADI),
        (bool) preg_match('/<option value="2027" selected>2027<\/option>/', $ysMemur), str_contains($ysMemur, '<option value="2026">2026</option>'),
        $ysVeri['yil'] ?? null, str_contains($ysMemur, 'data-katsayi-ipucu="Kayıtlı son katsayılar Temmuz–Aralık 2026')], [true, true, true, 2027, true]);
    $ysMemur = $ysSayfa('memur-maasi-hesaplama', ['donem' => '2026', 'ay' => '12'] + $ysMq);
    $eq('memur maaşı 02.01.2027 sayfa, donem=2026: Aralık 2026 hesaplanır', [str_contains($ysMemur, 'role="alert">' . Memur::YAYIMLANMADI), str_contains($ysMemur, '01.07.2026 itibarıyla')], [false, true]);

    // ---------- Emekli ikramiyesi: varsayılan tarih (bugün) katsayısız → yol gösteren hata
    $ysE = Ikramiye::sorgu(['tarih' => Saat::bugun()->format('Y-m-d'), 'derece' => '1', 'kademe' => '4', 'yil' => '25', 'ay' => '', 'onceki' => '', 'kidem' => '', 'ek' => ''], Saat::bugun()->format('Y-m-d'));
    $eq('emekli ikramiyesi 02.01.2027: katsayı hatasına son geçerli gün eklenir', [$ysE['in']['tarih'], str_starts_with((string) $ysE['hata'], Ikramiye::YAYIMLANMADI),
        str_contains((string) $ysE['hata'], '31.12.2026 tarihine kadar geçerlidir; emeklilik tarihi olarak 31.12.2026 ya da daha önceki')], ['2027-01-02', true, true]);
    $eq('emekli ikramiyesi: başka hatalara ek yapılmaz', Ikramiye::hataMetni('Dereceyi seçin.'), 'Dereceyi seçin.');

    // ---------- Harcırah ve binek oto
    $eq('harcırah: özel sektör dönemi bitişi', [Harcirah::donemBitti('1.7.2026–31.12.2026', new DateTimeImmutable('2027-01-02')),
        Harcirah::donemBitti('1.7.2026–31.12.2026', new DateTimeImmutable('2026-12-31')), Harcirah::donemBitti('2026 ikinci yarı', new DateTimeImmutable('2027-01-02'))], [true, false, false]);
    $ysHarc = $ysSayfa('harcirah-hesaplama');
    $eq('harcırah 02.01.2027: süresi geçen dönem "son ilan edilen" diye belirtilir', [str_contains($ysHarc, 'son ilan edilen 1.7.2026–31.12.2026 dönemine aittir'),
        str_contains($ysHarc, 'yeni dönemin basamakları henüz eklenmedi')], [true, true]);
    $ysBinek = $ysSayfa('binek-oto-gider-kisitlamasi-hesaplama');
    $eq('binek oto 02.01.2027: 2027 sınırı yoksa açık not, seçili yıl 2026', [isset(Binek::table()[2027]), str_contains($ysBinek, '2027 yılının binek oto sınırları henüz eklenmedi'),
        (bool) preg_match('/<option value="2026" selected>/', $ysBinek)], [false, true, true]);

    // ---------- Ana sayfa temel değerleri (2027 değeri yok): parametrelerden, gecikme zammı 27.11.2026 dönemi
    $ysF = TemelDegerler::liste();
    // Etiketteki 2027 eki: açıklanmış ama Resmî Gazete'de yayımlanmamış 2027 tutarı
    $eq('ana sayfa 02.01.2027: bant parametrelerden (asgari 2026, gecikme %3,2, kıdem Temmuz–Aralık 2026, SGK üst sınırı)', array_map(static fn (array $f): array => [$f['deger'], $f['etiket'], $f['kaynak']], $ysF), [
        ['33.030,00 TL', '2026 brüt asgari ücret; 2027 (açıklandı): 42.966,00 TL', 'parametre'], ['%3,2', 'Aylık gecikme zammı oranı', 'parametre'],
        ['73.729,87 TL', 'Kıdem tazminatı tavanı (Temmuz–Aralık 2026)', 'parametre'], ['297.270,00 TL', '2026 SGK prime esas kazanç üst sınırı; 2027 (açıklandı): 386.694,00 TL', 'parametre']]);
    // Elle kip: ayarlar (yer tutucu çözülür); yer tutucu çözülemezse çiğ metin değil kod varsayılanı
    Settings::set('home_facts_elle', '1');
    Settings::set('fact_1_value', '{{asgari:brut}} TL');
    Settings::set('fact_1_label', 'Elle girilen etiket');
    $ysF = TemelDegerler::liste();
    $eq('ana sayfa elle kip: ayarlardan, yer tutucu çözülür', [$ysF[0], $ysF[1]['kaynak']], [['deger' => '33.030,00 TL', 'etiket' => 'Elle girilen etiket', 'kaynak' => 'ayar'], 'ayar']);
    Settings::set('fact_1_value', '{{yok:boyle}}');
    $eq('ana sayfa elle kip: çözülemeyen yer tutucu basılmaz', TemelDegerler::liste()[0]['deger'], '33.030,00 TL');
    Settings::set('home_facts_elle', '0');
    $_SERVER['REQUEST_URI'] = '/';
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new HomeController())->index(new Request());
    } finally {
        $ysAna = (string) ob_get_clean();
        restore_error_handler();
    }
    $eq('ana sayfa: band otomatik değerleri basar', [str_contains($ysAna, '<b>%3,2</b><span>Aylık gecikme zammı oranı</span>'),
        str_contains($ysAna, '<b>297.270,00 TL</b><span>2026 SGK prime esas kazanç üst sınırı; 2027 (açıklandı): 386.694,00 TL</span>'), str_contains($ysAna, 'Elle girilen etiket')], [true, true, false]);

    // ---------- Kısmi 2027 dönemi (yalnız pasaport harcı): etiketler 2026'da kalır
    $ysYayinla(['harc_pasaport']);
    $eq('kısmi 2027 dönemi: dönem yılı 2027, bordro etiket yılı 2026', [Tax::period(), Bordro::params()['yil'], BaslikYili::aracYili('bag-kur-primi-hesaplama'),
        BaslikYili::aracYili('harc-hesaplama'), BaslikYili::degerYili([])], [2027, '2026', 2026, 2026, 2027]);
    $ysMaas = $ysSayfa('maas-hesaplama');
    $ysBagkur = $ysSayfa('bag-kur-primi-hesaplama');
    $ysKidem = $ysSayfa('kidem-tazminati-hesaplama');
    $ysTatil = $ysSayfa('resmi-tatil-mesaisi-hesaplama');
    $eq('kısmi 2027 dönemi: 2026 tutarları "2027" diye etiketlenmez', [
        str_contains($ysMaas, '2026 parametreleri: brüt asgari ücret 33.030,00'), str_contains($ysMaas, '2027 parametreleri'),
        str_contains($ysBagkur, '2026 parametreleri: taban'), str_contains($ysBagkur, '2027 parametreleri'),
        str_contains($ysKidem, 'Oran ve tutarlar 2026 yılında yürürlükte'), str_contains($ysKidem, '2027 yılında yürürlükte'),
        str_contains($ysTatil, '2027 yılında çalıştığınız'), str_contains($ysTatil, '2026 parametreleri')], [true, false, true, false, true, false, true, true]);
    Tax::setPeriod(2027);
    $eq('kısmi 2027 dönemi açıkça seçilince de etiket değerin yılı (başlık seçili dönemi söyler)', [Bordro::params()['yil'], BaslikYili::yil('tool:maas-hesaplama')], ['2026', 2027]);
    Tax::setPeriod(null);
    $eq('kısmi 2027 dönemi: ana sayfa asgari ücret 2026', TemelDegerler::liste()[0]['etiket'], '2026 brüt asgari ücret; 2027 (açıklandı): 42.966,00 TL');

    // ---------- 2027 asgari ücret ve tarifeler girilince etiketler 2027
    $ysYayinla(['asgari_ucret_brut', 'gv_tarife_ucret', 'gv_tarife_diger']);
    $ysMaas = $ysSayfa('maas-hesaplama');
    $ysBagkur = $ysSayfa('bag-kur-primi-hesaplama');
    $eq('2027 değerleri girilince: etiketler 2027 (kıdem tavanı girilmeden kıdem 2026)', [Bordro::params()['yil'], str_contains($ysMaas, '2027 parametreleri: brüt asgari ücret 42.939,00'),
        str_contains($ysBagkur, '2027 parametreleri: taban'), BaslikYili::aracYili('kidem-tazminati-hesaplama')], ['2027', true, true, 2026]);
    $ysF = TemelDegerler::liste();
    $eq('2027 değerleri girilince: ana sayfa asgari ücret ve SGK üst sınırı 2027', [$ysF[0]['deger'], $ysF[0]['etiket'], $ysF[3]['deger'], $ysF[3]['etiket']],
        ['42.939,00 TL', '2027 brüt asgari ücret', '386.451,00 TL', '2027 SGK prime esas kazanç üst sınırı']);
    $ysTemizle();

    // ---------- Gecikme zammı ve tecil faizi: 27.11.2026 dönemi 2027'de ve yıl devrinden sonra sürer
    Saat::sabitle(new DateTimeImmutable('2027-01-02'));
    $ysOranlar = static function (): array {
        $gz = Gz::rates(Tax::get('gecikmezammi_oran_tarihcesi', Gz::DEFAULT_TARIHCE));
        $vt = Tax::timeline('vergi_tecil_faizi', '29');
        return [Tax::get('gecikme_zammi_aylik'), Tax::get('vergi_tecil_faizi'), Tax::get('sgk_tecil_faizi'), Gz::uyumlu($gz, Tax::float('gecikme_zammi_aylik')),
            $vt[count($vt) - 1][1], App\Core\RateWidgets::metin('deger', 'gecikme_zammi_aylik'), TemelDegerler::liste()[1]['deger']];
    };
    $eq('oranlar: temel değerler 3,7 / 39 / 39, 27.11.2026 dönemi yayında', [Settings::get('gecikme_zammi_aylik'), Settings::get('vergi_tecil_faizi'), Settings::get('sgk_tecil_faizi'),
        (int) $ysDb->value("SELECT COUNT(*) FROM param_values WHERE valid_from = '2026-11-27' AND status = 'yayinda' AND skey IN ('gecikme_zammi_aylik', 'vergi_tecil_faizi', 'sgk_tecil_faizi')")],
        ['3.7', '39', '39', 3]);
    $ysBeklenen = ['3.2', '29', '29', true, '29', '3,2', '%3,2'];
    $eq('oranlar 02.01.2027 (temel yıl 2026): 3,2 / 29 / 29; gecikme tablosu uyumlu; ana sayfa %3,2', $ysOranlar(), $ysBeklenen);
    $ysGzSayfa = $ysSayfa('gecikme-zammi-hesaplama');
    $eq('oranlar 02.01.2027: gecikme zammı sayfasında oran uyumsuzluğu uyarısı yok', str_contains($ysGzSayfa, 'sitenin genel gecikme zammı parametresiyle'), false);
    // Parametre yılı 2027'ye ilerletilir (Site Ayarları → Uygula'nın yaptığı: önce yıl devri taşıması, sonra temel yıl)
    $eq('oranlar: yıl devri engeli yok', YilDevri::engel(2026, 2027), null);
    $ysTasinan = array_column(YilDevri::tasi(2026, 2027), 'skey');
    Settings::set('parametre_yili', '2027');
    $ysYenile();
    $eq('oranlar: yıl devri üç oranı 2027-01-01 dönemine taşır', array_values(array_intersect(['gecikme_zammi_aylik', 'sgk_tecil_faizi', 'vergi_tecil_faizi'], $ysTasinan)),
        ['gecikme_zammi_aylik', 'sgk_tecil_faizi', 'vergi_tecil_faizi']);
    $eq('oranlar 02.01.2027 (temel yıl 2027): araçlar 3,2 / 29 / 29 ile devam eder', [Tax::baseYear(), ...$ysOranlar()], [2027, ...$ysBeklenen]);
    $eq('oranlar (temel yıl 2027): 27.11.2026 öncesi günler eski oranla (geçmiş hesap değişmez)', [Tax::getAt('vergi_tecil_faizi', new DateTimeImmutable('2026-11-20')),
        Tax::getAt('gecikme_zammi_aylik', new DateTimeImmutable('2026-11-20')), Tax::getAt('gecikme_zammi_aylik', new DateTimeImmutable('2026-12-31'))], ['39', '3.7', '3.2']);
    // Vergi tecili: aracın oran tablosuyla (tool.php ile aynı kurulum) plan, %29 elle girilmiş planla aynı faizi verir
    $ysVp = ['oran' => (float) Tax::get('vergi_tecil_faizi', '29'), 'oranlar' => App\Tools\Vergitecil\Plan::oranlar(Tax::timeline('vergi_tecil_faizi', '29')),
        'azami' => 72, 'sinir' => 10000000.0, 'teminatOrani' => 50.0];
    $ysVq = ['borc' => '100.000', 'taksit' => '12', 'basvuru' => '2027-01-02', 'ilk' => '2027-02-01'];
    $ysV1 = App\Tools\Vergitecil\Plan::sorgu($ysVq, Saat::bugun(), $ysVp);
    $ysV2 = App\Tools\Vergitecil\Plan::sorgu($ysVq + ['oran' => '29'], Saat::bugun(), $ysVp);
    $ysV3 = App\Tools\Vergitecil\Plan::sorgu($ysVq + ['oran' => '39'], Saat::bugun(), $ysVp);
    $eq('oranlar (temel yıl 2027): vergi tecil planı %29 ile', [$ysV1['hata'], $ysV1['plan']['toplamFaiz'] ?? null, ($ysV1['plan']['toplamFaiz'] ?? 0) < ($ysV3['plan']['toplamFaiz'] ?? 0)],
        [null, $ysV2['plan']['toplamFaiz'] ?? -1, true]);
    $ysVt = $ysSayfa('tecil-faizi-hesaplama', $ysVq);
    $eq('oranlar (temel yıl 2027): vergi tecil sayfası planı hesaplar', [str_contains($ysVt, 'id="vergitecil-hata"'), str_contains($ysVt, tl($ysV1['plan']['toplamFaiz'] ?? 0))], [false, true]);
} finally {
    Saat::sabitle(null);
    if ($ysEnvSakla === false) {
        putenv('MUHASEBE_TEST_BUGUN');
    } else {
        putenv('MUHASEBE_TEST_BUGUN=' . $ysEnvSakla);
    }
    $_GET = $ysGetSakla;
    if ($ysUriSakla === null) {
        unset($_SERVER['REQUEST_URI']);
    } else {
        $_SERVER['REQUEST_URI'] = $ysUriSakla;
    }
    $ysTemizle();
}
$eq('yıl dönümü: sonunda durum geri yüklendi', [Tax::baseYear(), Tax::periods(), Saat::bugun()->format('Y-m-d'), Settings::get('home_facts_elle')],
    [2026, [2026], (new DateTimeImmutable('today'))->format('Y-m-d'), (string) ($ysSakla['home_facts_elle']['svalue'] ?? '')]);
