<?php
declare(strict_types=1);

/**
 * Kurum sayfaları: otomatik açıklama (santral → kod → servisler → sokak adresi), sabit başlıklı sayfalar ve karşılaştırma sayfalarının
 * değişmemesi, H1 altındaki cevap cümlesi ve bağımsızlık satırı, kaynak bağlantısı, "Haritada aç", ilgili hatlar ve ilgili hesaplar
 * kutusu, HMB'nin birimi belirsiz numaralarının kalkması, 0127 migration'ının idempotentliği. dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Controllers\KurumController as KsKC;
use App\Core\KurumRehberi as KsKR;
use App\Core\Request;

App\Core\Cache::forget('kurum_rehberi');
$ksAll = KsKR::publicData();
$ksBul = static function (string $slug) use ($ksAll): ?array {
    foreach ($ksAll as $k) {
        if ((string) $k['slug'] === $slug) {
            return $k;
        }
    }
    return null;
};
$ksSayfa = static function (string $slug): string {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = '/kurum-numaralari/' . $slug;
    $_SERVER['QUERY_STRING'] = '';
    $keep = $_GET;
    $_GET = [];
    $sorun = [];
    set_error_handler(static function (int $no, string $msg) use (&$sorun): bool {
        if (!str_contains($msg, 'header')) {
            $sorun[] = $msg;
        }
        return true;
    });
    ob_start();
    try {
        (new KsKC())->goster(new Request(), $slug);
    } catch (Throwable $e) {
        $sorun[] = $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $sorun ? 'HATA: ' . implode(' | ', $sorun) : $html;
};
$ksMeta = static function (string $h): array {
    preg_match('#<title>(.*?)</title>#s', $h, $t);
    preg_match('#<meta name="description" content="([^"]*)"#', $h, $d);
    return [html_entity_decode($t[1] ?? '', ENT_QUOTES, 'UTF-8'), html_entity_decode($d[1] ?? '', ENT_QUOTES, 'UTF-8')];
};
// Sayfanın düz metni (arama motorunun özet çıkardığı biçime yakın): betik ve simgeler atılır, etiketler kaldırılır
$ksDuz = static function (string $h): string {
    $h = (string) preg_replace(['#<script.*?</script>#s', '#<svg.*?</svg>#s', '#<head>.*?</head>#s'], '', $h);
    return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8')));
};

// ---------------------------------------------------------------- açıklama üreteci (birim)
$ksOrnek = ['ad' => 'Hazine ve Maliye Bakanlığı', 'tur' => 'bakanlik', 'kod' => '', 'il' => 'Ankara', 'ilce' => 'Çankaya', 'eposta' => '',
    'adres' => 'Devlet Mah. Dikmen Cad. No:12 06420 Çankaya / Ankara (Dikmen Yerleşkesi)', 'numaralar' => [
        ['birim' => 'Dikmen Yerleşkesi santral', 'telefon' => '0312 415 29 00', 'dahili' => '', 'servis' => ['santral']],
        ['birim' => 'Birim belirtilmemiş', 'telefon' => '0212 999 61 91', 'dahili' => '', 'servis' => []],
        ['birim' => 'Faks', 'telefon' => '0212 999 00 00', 'dahili' => '', 'servis' => ['faks']],
        ['birim' => 'Telefon', 'telefon' => '0212 999 00 01', 'dahili' => '', 'servis' => []],
    ]];
$ksD = KsKC::aciklamaUret($ksOrnek);
$eq('açıklama: özel ad küçülmez, "Birim belirtilmemiş" / "Telefon" / faks servis listesine girmez, sokak adresi, ≤155', [
    $ksD, str_contains($ksD, 'dikmen yerleşkesi'), str_contains($ksD, 'Birim belirtilmemiş'), mb_strlen($ksD) <= 155,
], ['Hazine ve Maliye Bakanlığı Dikmen Yerleşkesi santral 0312 415 29 00, faks; adres Dikmen Cad. No:12 Çankaya.', false, false, true]);
$ksVd = ['ad' => 'Örnek Vergi Dairesi', 'tur' => 'vergi_dairesi', 'kod' => '034999', 'il' => 'İstanbul', 'ilce' => 'Ataşehir', 'eposta' => '',
    'adres' => 'Barbaros Mah. Ardıç Sk. No:10 34746 Ataşehir/İstanbul', 'numaralar' => [
        ['birim' => 'Santral', 'telefon' => '0216 000 00 00', 'dahili' => '', 'servis' => ['santral']],
        ['birim' => 'Müdür', 'telefon' => '0216 000 00 01', 'dahili' => '', 'servis' => ['mudur']],
        ['birim' => 'Vergilendirme 1 Servisi', 'telefon' => '', 'dahili' => '12', 'servis' => ['vergilendirme']],
        ['birim' => 'Vergilendirme 2 Servisi', 'telefon' => '', 'dahili' => '13', 'servis' => ['vergilendirme']],
        ['birim' => 'Özlük', 'telefon' => '', 'dahili' => '14', 'servis' => ['evrak']],
        ['birim' => 'Takip', 'telefon' => '', 'dahili' => '15', 'servis' => ['icra']],
    ]];
$eq('açıklama: santral → vergi dairesi kodu → en çok 3 servis (numarasız tekrar tek) → sokak adresi', KsKC::aciklamaUret($ksVd),
    'Örnek Vergi Dairesi (kod 034999) santral 0216 000 00 00, Müdür, Vergilendirme Servisi, Özlük dahili numaraları; adres Ardıç Sk. No:10 Ataşehir.');
$ksUzun = $ksVd;
$ksUzun['adres'] = 'Maliye Kompleksi Bostancı Sanayi Sitesi Değirmen Yolu Sok. No:18 İçerenköy/Ataşehir/İstanbul';
$ksUzunD = KsKC::aciklamaUret($ksUzun);
$eq('açıklama: sığmayan uzun adres önce servisleri kısaltır, yine sığmazsa ilçe düzeyine iner; yarım cümle yok', [mb_strlen($ksUzunD) <= 155, str_ends_with($ksUzunD, '.'),
    str_contains($ksUzunD, '(kod 034999) santral 0216 000 00 00')], [true, true, true]);
$eq('açıklama: kod yalnız vergi dairesinde', str_contains(KsKC::aciklamaUret(['tur' => 'sgk'] + $ksVd), '(kod'), false);
$eq('cümle içi: yalnız cins sözcükler küçülür, özel ad ve kısaltma korunur', [KsKC::cumleIci('Çağrı merkezi'), KsKC::cumleIci('Dikmen Yerleşkesi santral'),
    KsKC::cumleIci('İTO Çağrı Merkezi'), KsKC::cumleIci('Santral')], ['çağrı merkezi', 'Dikmen Yerleşkesi santral', 'İTO çağrı merkezi', 'santral']);
$eq('sokak adresi: mahalle, posta kodu, il ve parantez notu atılır; cadde yoksa mahalle kalır; ilçe eklenir', [
    KsKR::sokakAdresi(['adres' => 'Maltepe Mah. Gümüşsuyu Cad. No:60 34010 Zeytinburnu / İstanbul', 'il' => 'İstanbul', 'ilce' => 'Zeytinburnu']),
    KsKR::sokakAdresi(['adres' => 'Barbaros Caddesi Siyavuşpaşa Mah. No:13 Bahçelievler/İstanbul', 'il' => 'İstanbul', 'ilce' => 'Bahçelievler']),
    KsKR::sokakAdresi(['adres' => 'Devlet Mah. Merasim Cad. No:9/1 06450 Çankaya / Ankara', 'il' => 'Ankara', 'ilce' => 'Çankaya']),
    KsKR::sokakAdresi(['adres' => 'Karagümrük Mah. Adnan Menderes Bulvarı (Vatan Cad.) No:68-70 Fatih / İstanbul', 'il' => 'İstanbul', 'ilce' => 'Fatih']),
    KsKR::sokakAdresi(['adres' => 'Halitağa Caddesi No:31', 'il' => 'İstanbul', 'ilce' => 'Kadıköy']), KsKR::sokakAdresi(['adres' => '', 'il' => '', 'ilce' => '']),
], ['Gümüşsuyu Cad. No:60 Zeytinburnu', 'Barbaros Caddesi Siyavuşpaşa Mah. No:13 Bahçelievler', 'Merasim Cad. No:9/1 Çankaya',
    'Adnan Menderes Bulvarı (Vatan Cad.) No:68-70 Fatih', 'Halitağa Caddesi No:31 Kadıköy', '']);
$ksUzunluk = [];
foreach ($ksAll as $k) {
    $d = KsKC::aciklamaUret($k);
    if (mb_strlen($d) > 155 || str_contains($d, 'Birim belirtilmemiş') || !str_ends_with($d, '.') || str_contains($d, '  ')) {
        $ksUzunluk[] = $k['slug'] . ': ' . $d;
    }
}
$eq('açıklama (gerçek veri): her kurumda ≤155, "Birim belirtilmemiş" yok, tam cümle', array_slice($ksUzunluk, 0, 5), []);

// ---------------------------------------------------------------- kaynak, harita, tür etiketi
$eq('kaynak ayrıştırma: ad + adres, gezinme parantezi atılır, " ; " ile birden çok kaynak; adressiz kaynak tek parça', [
    KsKR::kaynakParcala('GİB — Adres ve Telefon Bilgileri (Ankara › Merkez): https://www.gib.gov.tr/iletisim/adres?il=06'),
    KsKR::kaynakParcala('İTO — İletişim Bilgileri: https://www.ito.org.tr/tr/iletisim ; Müdürlükler: https://www.ito.org.tr/tr/iletisim/mudurlukler'),
    KsKR::kaynakParcala('Kullanıcı derlemesi (Excel / notlar) — resmî kaynakla doğrulanmamış'), KsKR::kaynakParcala(''),
], [[['ad' => 'GİB — Adres ve Telefon Bilgileri', 'url' => 'https://www.gib.gov.tr/iletisim/adres?il=06']],
    [['ad' => 'İTO — İletişim Bilgileri', 'url' => 'https://www.ito.org.tr/tr/iletisim'], ['ad' => 'Müdürlükler', 'url' => 'https://www.ito.org.tr/tr/iletisim/mudurlukler']],
    [['ad' => 'Kullanıcı derlemesi (Excel / notlar) — resmî kaynakla doğrulanmamış', 'url' => null]], []]);
$eq('kaynak bağlantısı yalnız kamu alanına: .gov.tr ve İTO evet; başka alan, sahte alt alan, javascript: hayır', [
    KsKR::resmiAdresMi('https://www.gib.gov.tr/x'), KsKR::resmiAdresMi('https://ebelge.gib.gov.tr'), KsKR::resmiAdresMi('https://www.ito.org.tr/tr'),
    KsKR::resmiAdresMi('https://example.com'), KsKR::resmiAdresMi('https://gov.tr.example.com'), KsKR::resmiAdresMi('javascript:alert(1)//.gov.tr'), KsKR::resmiAdresMi(null),
], [true, true, true, false, false, false, false]);
$eq('harita bağlantısı: Google Haritalar arama adresi, adres urlencode ile', KsKR::haritaAdresi('Merasim Cad. No:9/1 Çankaya / Ankara'),
    'https://www.google.com/maps/search/?api=1&query=Merasim+Cad.+No%3A9%2F1+%C3%87ankaya+%2F+Ankara');
$eq('tür etiketi: defterdarlık vergi dairesi rozeti almaz', [KsKR::turEtiketi(['ad' => 'İstanbul Defterdarlığı', 'tur' => 'vergi_dairesi']),
    KsKR::turEtiketi(['ad' => 'Fatih Vergi Dairesi', 'tur' => 'vergi_dairesi']), KsKR::turEtiketi(['ad' => 'X', 'tur' => 'sgk'])], ['Defterdarlık', 'Vergi dairesi', 'SGK']);

// ---------------------------------------------------------------- başlıklar: en çok aranan 10 sayfa ve karşılaştırma sayfaları
$ksSeo = require ROOT_PATH . '/database/content/seo.php';
$ksOn = ['istanbul-defterdarligi', 'gelir-idaresi-baskanligi', 'topkapi-saglik-sosyal-guvenlik-merkezi', 'hazine-ve-maliye-bakanligi', 'istanbul-ticaret-odasi',
    'rihtim-veraset-ve-harclar-vergi-dairesi', 'istanbul-ticaret-sicili-mudurlugu', 'fatih-sosyal-guvenlik-merkezi', 'tuna-vergi-dairesi'];
$ksBaslikHata = [];
$ksBasliklar = [];
foreach ($ksOn as $slug) {
    $k = $ksBul($slug);
    [$t, $d] = $k ? $ksMeta($ksSayfa($slug)) : ['', ''];
    $beklenen = $ksSeo['kurum:' . $slug][0] ?? '?';
    $ksBasliklar[] = $t;
    if (!$k || !str_starts_with($t, $beklenen) || mb_strlen($beklenen) > 60 || mb_strlen($d) > 155 || mb_strlen($d) < 100 || str_contains($t, 'Telefon Numaraları')) {
        $ksBaslikHata[] = "{$slug}: {$t} / {$d}";
    }
}
$eq('en çok aranan sayfalar: seo.php başlığı (≤60, eski "Telefon Numaraları" kalıbı yok), açıklama 100–155, başlıklar farklı', [
    $ksBaslikHata, count(array_unique($ksBasliklar)) === count($ksBasliklar)], [[], true]);
$eq('rehber dizini başlığı ve açıklaması seo.php\'den', (static function () use ($ksSeo): array {
    $r = App\Core\Database::instance()->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['page:kurum-numaralari']);
    return [$r['title'] ?? null, $r['description'] ?? null];
})(), $ksSeo['page:kurum-numaralari']);
// Karşılaştırma sayfaları: başlık ve açıklama açıklama üreteci değişmeden önceki metindir; kalıp değişikliği bunlara yansımaz
$ksKontrol = [
    'bakirkoy-vergi-dairesi' => ['Bakırköy Vergi Dairesi Telefon Numaraları | Site Adı',
        'Bakırköy Vergi Dairesi telefon numaraları: santral 0212 453 82 00, Müdür, Özlük, Vergilendirme Servisi ve diğer servislerin dahili numaraları.'],
    'buyukcekmece-vergi-dairesi' => ['Büyükçekmece Vergi Dairesi Telefon Numaraları | Site Adı',
        'Büyükçekmece Vergi Dairesi telefon numaraları: santral 0212 881 33 65, Müdür, Çatalca Dış Vezne — Müdür, Özlük ve diğer servislerin dahili numaraları.'],
    // Site adı eki yalnız toplam 60 karakteri aşmıyorsa basılır (Seo::fullTitle ile aynı sınır); kısa site adında ek görünür
    'nakil-vasitalari-vergi-dairesi' => ['Nakil Vasıtaları Vergi Dairesi Telefon Numaraları'
        . (mb_strlen('Nakil Vasıtaları Vergi Dairesi Telefon Numaraları | Site Adı') <= 60 ? ' | Site Adı' : ''), null],
];
foreach ($ksKontrol as $slug => [$bt, $bd]) {
    $h = $ksSayfa($slug);
    [$t, $d] = $ksMeta($h);
    $eq("karşılaştırma sayfası değişmez: {$slug}", [$t, $bd === null ? true : $d, str_contains($h, '<h1 id="kr-h1">' . e($ksBul($slug)['ad'] ?? '?') . ' Telefon Numaraları</h1>')],
        [$bt, $bd ?? true, true]);
}
$eq('karşılaştırma sayfası açıklaması üreteçten gelmez (üreteç farklı metin üretir)', KsKC::aciklamaUret($ksBul('bakirkoy-vergi-dairesi') ?? $ksVd) !== $ksKontrol['bakirkoy-vergi-dairesi'][1], true);

// ---------------------------------------------------------------- GİB sayfası
$h = $ksSayfa('gelir-idaresi-baskanligi');
preg_match('#<p class="kr-cevap">(.*?)</p>#s', $h, $ksCevap);
$ksCevap = html_entity_decode($ksCevap[1] ?? '', ENT_QUOTES, 'UTF-8');
$eq('GİB: H1 altında doğrulanmış alanlardan cevap (hizmet binası adresi, santral, VİMER 189); "merkez" denmez', [
    $ksCevap, (bool) preg_match('/\bmerkez/iu', str_replace('İletişim Merkezi', '', $ksCevap)),
    (bool) preg_match('#<h1 id="kr-h1">[^<]+</h1>\s*<p class="kr-cevap">#', $h),
], ['Gelir İdaresi Başkanlığı hizmet binasının adresi Devlet Mah. Merasim Cad. No:9/1 06450 Çankaya / Ankara; santral numarası 0312 415 30 00. Vergi soruları için Vergi İletişim Merkezi (VİMER) numarası 189.',
    false, true]);
$eq('GİB: VİMER ve e-Belge ilgili hatlar bölümünde, VİMER sayfasına bağlı, Ara düğmeli', [
    str_contains($h, '<h2 id="kr-hatlar-bas">Sık aranan ilgili hatlar</h2>'), str_contains($h, 'class="kr-hat-ad" href="/kurum-numaralari/vergi-iletisim-merkezi-vimer">Vergi İletişim Merkezi (VİMER)</a>'),
    str_contains($h, 'href="/kurum-numaralari/gelir-idaresi-baskanligi-e-belge-uygulamalari"'), (bool) preg_match('#data-kr-tel>189</a> <a class="kr-cagri" href="tel:189"#', $h),
], [true, true, true, true]);
$eq('GİB: bağımsızlık satırı H1 altında; kaynak gib.gov.tr bağlantısı (noopener), tarih', [
    (bool) preg_match('#<p class="kr-bagimsiz">Site Adı bağımsız bir bilgi sitesidir; Gelir İdaresi Başkanlığı ile bağlantısı yoktur\. Bilgiler <a href="https://www\.gib\.gov\.tr/[^"]+" rel="noopener">GİB — Adres ve Telefon Bilgileri</a> sayfasından <time datetime="\d{4}-\d{2}-\d{2}">[^<]+</time> tarihinde alınmıştır\.</p>#u', $h),
    str_contains($h, 'Kaynak: <a href="https://www.gib.gov.tr/'), str_contains($h, 'Kaynak: GİB — Adres ve Telefon Bilgileri (Ankara'),
], [true, true, false]);
$eq('GİB: "Haritada aç" adres yanında, yeni sekme, noopener noreferrer; gömme harita ve harita betiği yok', [
    str_contains($h, '<a class="kr-harita" href="' . e(KsKR::haritaAdresi('Devlet Mah. Merasim Cad. No:9/1 06450 Çankaya / Ankara')) . '" target="_blank" rel="noopener noreferrer">Haritada aç'),
    str_contains($h, '<iframe'), (bool) preg_match('#<script[^>]+src="https?://#', $h), (bool) preg_match('/\son[a-z]+=/i', $h),
], [true, false, false, false]);
$eq('GİB: ilgili hesaplar kutusu (en çok 4, e-Belge araçları), talep bölümünün altında', [
    substr_count((string) strstr((string) strstr($h, 'class="kr-hesaplar-liste"'), '</ul>', true), '<li>'),
    str_contains($h, 'href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu"'), str_contains($h, 'href="/beyanname-takvimi"'),
    strpos($h, 'id="kr-talep-bas"') < strpos($h, 'id="kr-hesaplar-bas"'),
], [4, true, true, true]);
$eq('GİB: düz metinde numara ile "Ara" bitişmez', (bool) preg_match('/\dAra\b/u', $ksDuz($h)), false);

// ---------------------------------------------------------------- İstanbul Defterdarlığı ve HMB
$h = $ksSayfa('istanbul-defterdarligi');
$eq('Defterdarlık: rozet "Defterdarlık", iç not yerine ziyaretçi cümlesi, santral olduğu gibi (ortak santral notu yok)', [
    str_contains($h, '<span class="badge">Defterdarlık</span>'), str_contains($h, '<span class="badge">Vergi dairesi</span>'), str_contains($h, 'katmanında'),
    str_contains($h, 'taşra birimi'), str_contains(mb_strtolower($ksDuz($h)), 'ortak santral'), str_contains($h, 'data-kr-tel>0212 453 82 00</a>'),
    str_contains($h, 'href="/araclar/vergi-dairesi-kodlari"'),
], [true, false, false, true, false, true, true]);
$ksHmb = $ksBul('hazine-ve-maliye-bakanligi');
$h = $ksSayfa('hazine-ve-maliye-bakanligi');
$eq('HMB: birimi belirsiz ve doğrulanmamış numaralar kalktı; resmî iki santral kaldı; ilgili hesap kutusu yok', [
    count($ksHmb['numaralar'] ?? []), str_contains($h, 'Birim belirtilmemiş'), str_contains($h, '204 61 91'), str_contains($h, 'Doğrulanmamış derleme'),
    str_contains($h, 'kr-hesaplar'),
], [2, false, false, false, false]);

// ---------------------------------------------------------------- ilgili hesaplar eşlemesi
$ksUrl = static fn (string $slug): array => array_column(($k = $ksBul($slug)) ? KsKC::ilgiliHesaplar($k) : [], 'url');
$eq('ilgili hesaplar: özel kural genel tür kuralından önce (veraset, nakil), SGK, İTO; bakanlıkta yok; en çok 4', [
    $ksUrl('rihtim-veraset-ve-harclar-vergi-dairesi')[0] ?? null, $ksUrl('nakil-vasitalari-vergi-dairesi')[0] ?? null, $ksUrl('fatih-sosyal-guvenlik-merkezi')[0] ?? null,
    $ksUrl('istanbul-ticaret-odasi'), $ksUrl('hazine-ve-maliye-bakanligi'), count($ksUrl('tuna-vergi-dairesi')),
], ['/araclar/veraset-ve-intikal-vergisi-hesaplama', '/araclar/mtv-hesaplama', '/araclar/sgk-borcu-taksitlendirme-hesaplama',
    ['/araclar/sirket-kurulus-masrafi-hesaplama', '/araclar/sermaye-artirimi-hesaplama', '/oranlar/ticaret-sicili-harclari'], [], 4]);
$ksDb = App\Core\Database::instance();
$ksDb->query('UPDATE tools SET is_active = 0 WHERE slug = ?', ['tecil-faizi-hesaplama']);
App\Core\Tools::flush();
try {
    $eq('ilgili hesaplar: pasif araç listelenmez', in_array('/araclar/tecil-faizi-hesaplama', $ksUrl('tuna-vergi-dairesi'), true), false);
} finally {
    $ksDb->query('UPDATE tools SET is_active = 1 WHERE slug = ?', ['tecil-faizi-hesaplama']);
    App\Core\Tools::flush();
}

// ---------------------------------------------------------------- derleme kaynaklı kurum: bağımsızlık satırı kısalır, bağlantı yok
$ksDerleme = array_values(array_filter($ksAll, static fn ($k) => $k['kaynak_turu'] !== 'resmi'))[0] ?? null;
if ($ksDerleme) {
    $h = $ksSayfa((string) $ksDerleme['slug']);
    $eq('derleme kurumu: cevap cümlesi yok, bağımsızlık satırı doğrulanmamış der, kaynak bağlantısız', [
        str_contains($h, 'class="kr-cevap"'), str_contains($h, 'ile bağlantısı yoktur. Bu sayfadaki numaralar resmî kaynakla doğrulanmamış bir derlemeden gelir.</p>'),
        (bool) preg_match('#Kaynak: <a #', $h)], [false, true, false]);
}

// ---------------------------------------------------------------- migration 0127: ikinci koşu değişiklik yapmaz; panel metnine dokunmaz
$ksMig = require ROOT_PATH . '/database/migrations/0127_kurum_sayfasi_basliklari_ve_hmb_numaralari.php';
$ksSay = static fn (): int => (int) $ksDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0127:%'");
$ksOnce = [$ksSay(), $ksDb->fetchAll("SELECT route_key, title, description FROM seo_meta WHERE route_key LIKE 'kurum:%' OR route_key = 'page:kurum-numaralari' ORDER BY route_key")];
$ksMig['up']($ksDb);
$eq('0127 idempotent: ikinci koşuda seo_meta aynı, not yok', [$ksSay(), $ksDb->fetchAll("SELECT route_key, title, description FROM seo_meta WHERE route_key LIKE 'kurum:%' OR route_key = 'page:kurum-numaralari' ORDER BY route_key")], $ksOnce);
$ksEski = $ksDb->fetch('SELECT id, title FROM seo_meta WHERE route_key = ?', ['kurum:tuna-vergi-dairesi']);
$ksDb->update('seo_meta', ['title' => 'Panelden Yazılmış Başlık'], 'id = :id', ['id' => $ksEski['id']]);
try {
    $ksMig['up']($ksDb);
    $eq('0127: panelden değiştirilmiş başlık korunur, not düşülür', [$ksDb->value('SELECT title FROM seo_meta WHERE id = ?', [$ksEski['id']]), $ksSay() === $ksOnce[0] + 1],
        ['Panelden Yazılmış Başlık', true]);
} finally {
    $ksDb->update('seo_meta', ['title' => $ksEski['title']], 'id = :id', ['id' => $ksEski['id']]);
    $ksDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0127:%'");
    App\Core\Cache::forget('kurum_rehberi');
}
