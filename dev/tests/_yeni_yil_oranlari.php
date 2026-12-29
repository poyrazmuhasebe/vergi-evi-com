<?php
declare(strict_types=1);

/**
 * Yeni yılın zam ve oran kalemleri (App\Core\YeniYil), 2027 resmî tatil tablosu (App\Core\ResmiTatiller) ve bu sayfaların SEO,
 * bağlantı ve sitemap kayıtları — dev/test-araclar.php tarafından yüklenir.
 *  - Açıklanmamış kalem "Bekleniyor" der, önceki yılın değerini "şu an geçerli" olarak verir; yıl sütununda hiçbir tutar yoktur.
 *  - Yayındaki dönemli değer girilince aynı istekte durum, tablo, kart değeri ve değişiklik günlüğü değişir; taslak değer görünmez.
 *  - Günlükte zaman ve kalem dışında bilgi yok: dönem notundaki ad ve yönetici bilgisi sayfaya sızmaz.
 *  - Tatil tarihleri Diyanet İşleri Başkanlığının 2027 Yılı Resmi Tatiller listesiyle (vakithesaplama.diyanet.gov.tr, icerik=159) aynı.
 */

use App\Controllers\SeoController;
use App\Core\Cache;
use App\Core\CardValue;
use App\Core\Database;
use App\Core\RateWidgets;
use App\Core\ResmiTatiller;
use App\Core\Tax;
use App\Core\Tools;
use App\Core\YeniYil;

$yyDb = Database::instance();
$yyTemizle = static function () use ($yyDb): void {
    $yyDb->delete('param_values', "valid_from = '2027-01-01'");
    Tax::flush();
    Cache::clear();
};
$yyTemizle();

// 1) Bekleniyor: test veritabanında 2027 değeri yok
$yyK = YeniYil::kalemler(2027);
$eq('yeni yıl: 8 kalem, hepsi bekleniyor', [count($yyK), array_unique(array_column($yyK, 'durum'))], [8, [YeniYil::BEKLENIYOR]]);
$eq('yeni yıl: bekleyen kalemde 2027 değeri yok, önceki değer var', [
    array_filter(array_column($yyK, 'deger')),
    count(array_filter(array_column($yyK, 'onceki'), static fn ($v) => $v !== '')),
], [[], 8]);
$yyAsg = RateWidgets::apply('{{tablo:asgari-ucret}}');
$yyBrut = tl(Tax::float('asgari_ucret_brut')) . ' TL';
$eq('yeni yıl: asgari ücret tablosunun üstünde durum kutusu (açıklandı, Resmî Gazete künyesi, araçlar neden 2026 ile hesaplar, şu an geçerli 2026 değeri, tabloya bağlantı)', [
    str_contains($yyAsg, '2027 asgari ücreti açıklandı: brüt 42.966,00 TL'),
    str_contains($yyAsg, 'Resmî Gazete'),
    str_contains($yyAsg, 'Şu an geçerli 2026 değeri: brüt ' . $yyBrut),
    str_contains($yyAsg, 'href="/oranlar/zam-ve-oran-tablosu"'),
], [true, true, true, true]);
$eq('yeni yıl: SGK ve gelir vergisi tablolarında da durum kutusu', [
    str_contains(RateWidgets::apply('{{tablo:sgk-sinirlar}}'), '2027 SGK prime esas kazanç alt ve üst sınırı açıklandı: taban 42.966,00 TL'),
    str_contains(RateWidgets::apply('{{tablo:gv-ucret}}'), '2027 gelir vergisi tarifesi henüz açıklanmadı.'),
], [true, true]);

// Tahmin sızmaz: 2027 sütunlarında yalnız "Bekleniyor" ya da tire; taslak değer görünmez
$yyYil2027Hucreleri = static function (string $html): array {
    $out = [];
    preg_match_all('#<tr[^>]*>(.*?)</tr>#s', $html, $rows);
    foreach ($rows[1] as $r) {
        preg_match_all('#<t[hd][^>]*>(.*?)</t[hd]>#s', $r, $c);
        if (count($c[1]) === 3 && !str_contains($c[1][2], '2027')) {
            $out[] = $c[1][2];
        }
    }
    return $out;
};
// Taslak dönemli değerler yayındaki sayfayı etkilememeli
$yyTaslak = static function (string $anahtar, string $deger) use ($yyDb): void {
    $yyDb->insert('param_values', ['skey' => $anahtar, 'valid_from' => '2027-01-01', 'svalue' => $deger, 'status' => 'taslak', 'note' => '', 'updated_at' => Database::now()]);
};
$yyTaslak('parametre_yili', '2027');
$yyTaslak('mtv_tarife_1_2018_sonrasi', Tax::get('mtv_tarife_1_2018_sonrasi'));
$yyTaslak('harc_imei', '99999.99');
Tax::flush();
$yyMtv = RateWidgets::apply('{{tablo:mtv-2027}}');
$yyHarc = RateWidgets::apply('{{tablo:harc-2027}}');
$yyMtv27 = $yyYil2027Hucreleri($yyMtv);
$yyHarc27 = $yyYil2027Hucreleri($yyHarc);
$yyBadge = '<span class="badge badge-warn">Bekleniyor</span>';
$eq('yeni yıl: taslak 2027 değeri varken MTV ve harç 2027 sütunu tamamen "Bekleniyor" (9 + 9 satır)', [
    count($yyMtv27), array_unique($yyMtv27), count($yyHarc27), array_unique($yyHarc27), str_contains($yyHarc, '99.999,99'),
    YeniYil::kalem('mtv', 2027)['durum'],
], [9, [$yyBadge], 9, [$yyBadge], false, YeniYil::BEKLENIYOR]);
$yyTablo = RateWidgets::apply('{{tablo:zam-tablosu-2027}}');
preg_match_all('#<tr id="yy-[a-z-]+">(?:.*?</t[hd]>){2}<td[^>]*>(.*?)</td>#s', $yyTablo, $yyDegerler);
$eq('yeni yıl: zam tablosunda 8 satır, 2027 değeri yalnız dönemi yayına alınmayı bekleyen iki kalemde dolu', [
    count($yyDegerler[1]), array_unique($yyDegerler[1]), str_contains($yyTablo, '8 kalemden 2 tanesi açıklandı'),
], [8, ['brüt 42.966,00 TL, net 36.521,10 TL', 'taban 42.966,00 TL, tavan 386.694,00 TL', '—'], true]);
$eq('yeni yıl: sayfa kaynaklarında tahmin dili yok', array_values(array_filter(['zam-ve-oran-tablosu', 'mtv-tutarlari', 'harc-tutarlari'],
    static fn (string $s): bool => (bool) preg_match('/tahmin(?:i|en) (?:\d|%)|beklenen (?:zam|artış|tutar) %?\d|senaryo(?:su)? ?:|olması bekleniyor|öngörül/iu',
        (string) ((require ROOT_PATH . '/database/content/oranlar.php')[$s][1] ?? '')))), []);
$eq('yeni yıl: değişiklik günlüğü boşken açıklama', str_contains(RateWidgets::apply('{{tablo:zam-gunlugu-2027}}'), 'Henüz 2027 değeri işlenmedi.'), true);

// 2) Değer girilince: yayındaki dönemli değer → açıklandı, tablo ve günlük kendiliğinden değişir
$yyTemizle();
$yyNot = 'RG 24.12.2026 sayı 33449, giren: Deneme Yönetici';
foreach ([['parametre_yili', '2027'], ['asgari_ucret_brut', '40000'], ['harc_imei', '64000']] as [$k, $v]) {
    $yyDb->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $v, 'status' => 'yayinda',
        'note' => $k === 'parametre_yili' ? $yyNot : '', 'updated_at' => '2026-12-24 14:05:00']);
}
Tax::flush();
$yyA = YeniYil::kalem('asgari-ucret', 2027);
$eq('yeni yıl: asgari ücret girilince açıklandı; değer 2027 parametresinden, RG tarihi dönem notundan, sitede işlenme zamanı', [
    $yyA['durum'], str_starts_with((string) $yyA['deger'], 'brüt 40.000,00 TL, net '), $yyA['aciklanma'], $yyA['islenme'],
    YeniYil::kalem('sgk', 2027)['durum'], str_contains((string) YeniYil::kalem('sgk', 2027)['deger'], 'tavan 360.000,00 TL'),
], [YeniYil::ACIKLANDI, true, '24.12.2026', '2026-12-24 14:05:00', YeniYil::ACIKLANDI, true]);
$eq('yeni yıl: harçta tek anahtar girilince kısmen; harç tablosunda yalnız IMEI satırı dolu', [
    YeniYil::kalem('harc', 2027)['durum'],
    array_count_values($yyYil2027Hucreleri(RateWidgets::apply('{{tablo:harc-2027}}'))),
], [YeniYil::KISMEN, [$yyBadge => 8, '64.000,00 TL' => 1]]);
$yyAsg2 = RateWidgets::apply('{{tablo:asgari-ucret}}');
$eq('yeni yıl: asgari ücret tablosu 2027 sütunu ve durum kutusu güncellendi', [
    str_contains($yyAsg2, '2027 asgari ücreti açıklandı: brüt 40.000,00 TL'),
    str_contains($yyAsg2, '(Resmî Gazete 24.12.2026)'),
    str_contains($yyAsg2, '<td class="n">40.000,00 TL</td>'),
    str_contains($yyAsg2, 'henüz açıklanmadı'),
], [true, true, true, false]);
$yyT2 = RateWidgets::apply('{{tablo:zam-tablosu-2027}}');
$eq('yeni yıl: zam tablosu sayımı, kart değeri ve metin yer tutucusu', [
    str_contains($yyT2, '8 kalemden 2 tanesi açıklandı'),
    str_contains($yyT2, 'sitede 24.12.2026 14:05'),
    CardValue::fill('{{yeniyil:aciklanan-2027}}/{{yeniyil:toplam-2027}} {{yeniyil:durum-harc-2027}} {{yeniyil:durum-memur-2027}}'),
    RateWidgets::metin('yeniyil', 'durum-yok-2027'),
], [true, true, '2/8 kısmen açıklandı bekleniyor', null]);
$yyG = YeniYil::gunluk(2027);
$yyGH = RateWidgets::apply('{{tablo:zam-gunlugu-2027}}');
$eq('yeni yıl: günlükte üç kalem, tarih-saat ve değer; dönem notundaki ad ve yönetici bilgisi yok', [
    array_column($yyG, 'kod'), array_unique(array_column($yyG, 'zaman')),
    str_contains($yyGH, '24.12.2026 14:05'), str_contains($yyGH, '2027 değeri eklendi: brüt 40.000,00 TL'),
    str_contains($yyGH, 'Deneme'), str_contains($yyGH, 'Yönetici'), str_contains($yyGH, '33449'),
], [['asgari-ucret', 'harc', 'sgk'], ['2026-12-24 14:05:00'], true, true, false, false, false]);
$yyAdmin = (string) $yyDb->value('SELECT username FROM admins ORDER BY id LIMIT 1');
$eq('yeni yıl: günlük ve tablo yönetici adı içermez', $yyAdmin !== '' && (str_contains($yyGH, $yyAdmin) || str_contains($yyT2, $yyAdmin)), false);
// Değer düzeltilince ikinci satır "güncellendi"
$yyDb->query("UPDATE param_values SET svalue = '41000', updated_at = '2026-12-26 09:30:00' WHERE skey = 'asgari_ucret_brut' AND valid_from = '2027-01-01'");
Tax::flush();
$yyG2 = array_values(array_filter(YeniYil::gunluk(2027), static fn ($r) => $r['kod'] === 'asgari-ucret'));
$eq('yeni yıl: son yazım günlükte en üstte, değerle', [count($yyG2) >= 1, $yyG2[0]['zaman'], str_contains($yyG2[0]['metin'], '41.000,00 TL')],
    [true, '2026-12-26 09:30:00', true]);
// Emekli ve memur: Temmuz–Aralık TÜFE değişimi girilince emekli açıklandı; memurda katsayı genelgesi yokken kısmen (hesaplanan oran, genelge bekleniyor)
$yyEski = (string) $yyDb->value("SELECT svalue FROM settings WHERE skey = 'emeklizam_tufe_2026_2'");
$yyEskiM = (string) $yyDb->value("SELECT svalue FROM settings WHERE skey = 'memurzam_enflasyon_2026_2'");
$yyDb->query("UPDATE settings SET svalue = '12.34' WHERE skey IN ('emeklizam_tufe_2026_2', 'memurzam_enflasyon_2026_2')");
Cache::clear();
App\Core\Settings::flush();
Tax::flush();
$yyE = YeniYil::kalem('emekli', 2027);
$yyM = YeniYil::kalem('memur', 2027);
$eq('yeni yıl: emekli zammı TÜFE girilince açıklandı, memur kısmen (genelge bekleniyor)', [
    $yyE['durum'], $yyE['deger'], $yyM['durum'], str_contains((string) $yyM['deger'], 'katsayı genelgesi bekleniyor'),
], [YeniYil::ACIKLANDI, '%12,34', YeniYil::KISMEN, true]);
$yyDb->query("UPDATE settings SET svalue = ? WHERE skey = 'emeklizam_tufe_2026_2'", [$yyEski]);
$yyDb->query("UPDATE settings SET svalue = ? WHERE skey = 'memurzam_enflasyon_2026_2'", [$yyEskiM]);
Cache::clear();
App\Core\Settings::flush();
$yyTemizle();
$eq('yeni yıl: değerler geri alınınca yeniden bekleniyor', YeniYil::kalem('asgari-ucret', 2027)['durum'], YeniYil::BEKLENIYOR);

// 2b) Temel yıl ve yıl devri: 2027 değeri girilmeden "açıklandı" denmez, günlüğe satır düşmez; yalnız gerçek giriş sayılır
$yyTemelYil = static function (string $yil): void {
    App\Core\Settings::set('parametre_yili', $yil);
    App\Core\Settings::flush();
    Tax::flush();
    Cache::clear();
};
$yyOzet = static function (): array {
    $k = YeniYil::kalemler(2027);
    return [
        array_map(static fn (array $x): string => $x['durum'], array_intersect_key($k, array_flip(['asgari-ucret', 'sgk', 'gelir-vergisi', 'kidem', 'mtv', 'harc']))),
        CardValue::fill('{{yeniyil:aciklanan-2027}}/{{yeniyil:toplam-2027}}'),
        count(YeniYil::gunluk(2027)),
    ];
};
$yyBekleyen = array_fill_keys(['asgari-ucret', 'sgk', 'gelir-vergisi', 'kidem', 'mtv', 'harc'], YeniYil::BEKLENIYOR);
$yyEskiYil = (string) $yyDb->value("SELECT svalue FROM settings WHERE skey = 'parametre_yili'");
try {
    // Temel yıl 2027, hiçbir 2027 değeri yok
    $yyTemelYil('2027');
    $yyC = $yyOzet();
    $yyCMtv = $yyYil2027Hucreleri(RateWidgets::apply('{{tablo:mtv-2027}}'));
    $yyCHarc = $yyYil2027Hucreleri(RateWidgets::apply('{{tablo:harc-2027}}'));
    $eq('yeni yıl: temel yıl 2027, değer girilmeden → 2/8 (yayına alınmayı bekleyenler), günlük boş, MTV ve harç 2027 sütunu "Bekleniyor"', [
        $yyC, array_unique($yyCMtv), array_unique($yyCHarc), str_contains(RateWidgets::apply('{{tablo:zam-gunlugu-2027}}'), 'Henüz 2027 değeri işlenmedi.'),
        str_contains(RateWidgets::apply('{{tablo:asgari-ucret}}'), 'Hesaplama araçları şimdilik 2026 tutarıyla hesap yapar'),
    ], [[$yyBekleyen, '2/8', 0], [$yyBadge], [$yyBadge], true, true]);

    // Yıl devri: 2026'da dönem içinde değişen değerler 2027'nin 1 Ocak'ına kopyalanır; kopya "açıklandı" sayılmaz
    $yyTemelYil('2026');
    foreach ([['asgari_ucret_brut', '35000'], ['harc_imei', '50000'], ['kidem_tavani_1', '70000']] as [$k, $v]) {
        $yyDb->insert('param_values', ['skey' => $k, 'valid_from' => '2026-07-01', 'svalue' => $v, 'status' => 'yayinda', 'note' => 'test', 'updated_at' => '2026-07-01 09:00:00']);
    }
    Tax::flush();
    $yyTemelYil('2027');
    $yyTasinan = array_column(App\Core\YilDevri::tasi(2026, 2027), 'deger', 'skey');
    $yyD = $yyOzet();
    $eq('yeni yıl: yıl devri kopyası (2026 son dönem değeri 2027\'ye taşındı) → yine 2/8, günlük boş', [
        [$yyTasinan['asgari_ucret_brut'] ?? null, $yyTasinan['harc_imei'] ?? null, $yyTasinan['kidem_tavani_1'] ?? null], $yyD,
        array_unique($yyYil2027Hucreleri(RateWidgets::apply('{{tablo:harc-2027}}'))),
    ], [['35000', '50000', '70000'], [$yyBekleyen, '2/8', 0], [$yyBadge]]);

    // Gerçek giriş: kopyalanan satırın değeri düzeltilir (not aynı kalır) → açıklandı; işlenme zamanı düzeltmenin zamanı
    $yyDb->query("UPDATE param_values SET svalue = '40000', updated_at = '2026-12-24 14:05:00' WHERE skey = 'asgari_ucret_brut' AND valid_from = '2027-01-01'");
    // Kısmi giriş: harçta yalnız pasaport, gelir vergisinde yalnız ücret tarifesi
    $yyPas = json_decode(Tax::get('harc_pasaport'), true);
    $yyPas['1yil'] = (float) $yyPas['1yil'] + 1000;
    $yyGv = json_decode(Tax::get('gv_tarife_ucret'), true);
    $yyGv[0][0] = (float) $yyGv[0][0] + 10000;
    foreach ([['harc_pasaport', json_encode($yyPas)], ['gv_tarife_ucret', json_encode($yyGv)]] as [$k, $v]) {
        $yyDb->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $v, 'status' => 'yayinda', 'note' => '', 'updated_at' => '2026-12-30 10:00:00']);
    }
    // Aynı değerin farklı yazımı (JSON boşluğu, sayı biçimi) yeni değer sayılmaz
    $yyAnahtar = 'harc_surucu';
    $yyDb->insert('param_values', ['skey' => $yyAnahtar, 'valid_from' => '2027-01-01', 'status' => 'yayinda', 'note' => '', 'updated_at' => '2026-12-30 10:00:00',
        'svalue' => json_encode(json_decode(Tax::get($yyAnahtar), true), JSON_PRETTY_PRINT)]);
    Tax::flush();
    $yyE2 = $yyOzet();
    $eq('yeni yıl: asgari ücret yayına alınınca araç cümlesi ve bekleyen tutar kendiliğinden döner', [YeniYil::metin('arac-asgari-ucret-2027'), YeniYil::metin('kayit-asgari-ucret-2027'),
        YeniYil::bekleyenYil('asgari_ucret_brut')], ['Hesaplama araçları 2027 tutarıyla hesap yapar.', 'Resmî Gazete\'de yayımlandı', null]);
    $yyEG = YeniYil::gunluk(2027);
    $eq('yeni yıl: gerçek ve kısmi giriş (temel yıl 2027) → asgari ücret ve SGK açıklandı, harç ve gelir vergisi kısmen, kopyalar bekleniyor; günlük yalnız girilenlerden', [
        $yyE2[0], $yyE2[1], array_values(array_unique(array_column($yyEG, 'kod'))), array_values(array_unique(array_column($yyEG, 'zaman'))),
        YeniYil::kalem('asgari-ucret', 2027)['islenme'], YeniYil::kalem('harc', 2027)['eksik'],
    ], [
        ['asgari-ucret' => YeniYil::ACIKLANDI, 'sgk' => YeniYil::ACIKLANDI, 'gelir-vergisi' => YeniYil::KISMEN, 'kidem' => YeniYil::BEKLENIYOR,
            'mtv' => YeniYil::BEKLENIYOR, 'harc' => YeniYil::KISMEN],
        '2/8', ['gelir-vergisi', 'harc', 'asgari-ucret', 'sgk'], ['2026-12-30 10:00:00', '2026-12-24 14:05:00'],
        '2026-12-24 14:05:00', ['harc_surucu', 'harc_imei', 'davaharci_tarife'],
    ]);
} finally {
    $yyDb->query("DELETE FROM param_values WHERE valid_from = '2026-07-01' AND note = 'test' AND skey IN ('asgari_ucret_brut', 'harc_imei', 'kidem_tavani_1')");
    $yyDb->query("DELETE FROM audit_log WHERE action = 'parametre_yil_devri'");
    $yyTemelYil($yyEskiYil);
    $yyTemizle();
}
$eq('yeni yıl: Resmî Gazete tarihi yalnız RG kalıbından', [YeniYil::rgTarihi('27.11.2026 oranları (RG 33443)'), YeniYil::rgTarihi('Resmî Gazete 31.12.2025, 5. mükerrer'),
    YeniYil::rgTarihi('RG 31.02.2026')], [null, '31.12.2025', null]);
// Temmuz'dan sonra gündem 2028'e geçer; tablo sayfası hâlâ 2027'yi gösterir: bağlantı metni sayfanın yılını söyler, sayfa kapalıysa bağlantı yok
$yyD28 = YeniYil::durumHtml('asgari-ucret', 2028);
$yyDb->query("UPDATE pages SET is_active = 0 WHERE slug = 'zam-ve-oran-tablosu'");
$yyDKapali = YeniYil::durumHtml('asgari-ucret', 2027);
$yyDb->query("UPDATE pages SET is_active = 1 WHERE slug = 'zam-ve-oran-tablosu'");
$eq('yeni yıl: durum kutusu tablo sayfasına sayfanın yılıyla bağlanır; sayfa yayında değilse bağlantı yok', [
    str_contains($yyD28, '2028 asgari ücreti henüz açıklanmadı.'), str_contains($yyD28, 'Diğer kalemlerin 2027 durumu: <a href="/oranlar/zam-ve-oran-tablosu">2027 zam ve oran tablosu</a>.'),
    str_contains($yyD28, '2028 zam ve oran tablosu'), str_contains($yyDKapali, 'zam-ve-oran-tablosu'),
], [true, true, false, false]);
$eq('yeni yıl: gündemdeki yıl Temmuz\'da değişir', [YeniYil::hedefYil(new DateTimeImmutable('2026-06-30')), YeniYil::hedefYil(new DateTimeImmutable('2026-07-01')),
    YeniYil::hedefYil(new DateTimeImmutable('2027-01-05'))], [2026, 2027, 2027]);

// 3) 2027 resmî tatilleri: Diyanet 2027 Yılı Resmi Tatiller listesi
$yyR = ResmiTatiller::ozet(2027);
$eq('resmî tatil 2027: tarihler, yarım günler ve hafta sonları (Diyanet listesi)', [
    array_column($yyR['satirlar'], 'tarih'),
    array_column(array_filter($yyR['satirlar'], static fn ($r) => $r['yarim']), 'tarih'),
    array_column(array_filter($yyR['satirlar'], static fn ($r) => $r['hafta_sonu']), 'tarih'),
    [$yyR['tam'], $yyR['yarim'], $yyR['tam_hafta_ici'], $yyR['yarim_hafta_ici']],
], [
    ['2027-01-01', '2027-03-08', '2027-03-09', '2027-03-10', '2027-03-11', '2027-04-23', '2027-05-01', '2027-05-15', '2027-05-16', '2027-05-17',
        '2027-05-18', '2027-05-19', '2027-07-15', '2027-08-30', '2027-10-28', '2027-10-29'],
    ['2027-03-08', '2027-05-15', '2027-10-28'],
    ['2027-05-01', '2027-05-15', '2027-05-16'],
    [13, 3, 11, 2],
]);
$yyRH = RateWidgets::apply('{{tablo:resmi-tatiller-2027}}');
$eq('resmî tatil 2027: tablo gün adı, hafta sonu işareti, 19 Mayıs çakışması tek satır', [
    str_contains($yyRH, '<td>09.03.2027</td><td>Salı</td>') || (bool) preg_match('#09\.03\.2027</td><td>Salı</td>#', $yyRH),
    (bool) preg_match('#16\.05\.2027</td><td>Pazar <small>\(hafta sonu\)</small>#', $yyRH),
    substr_count($yyRH, '19.05.2027'),
    str_contains($yyRH, 'Kurban Bayramı 4. gün'),
], [true, true, 1, true]);
$eq('resmî tatil: bayram tarihi tanımsız yılda tablo yerine açıklama', str_contains(RateWidgets::apply('{{tablo:resmi-tatiller-2090}}'), 'Diyanet'), true);
$yyRehber = (string) ((require ROOT_PATH . '/database/content/rehberler.php')['resmi-tatiller-2027'][1] ?? '');
$eq('resmî tatil rehberi: Diyanet kaynak adresi, tatil mesaisi ve fazla mesai araçlarına bağlantı, köprü gün kararı yok', [
    str_contains($yyRehber, 'https://vakithesaplama.diyanet.gov.tr/icerik.php?icerik=159'),
    str_contains($yyRehber, 'href="/araclar/resmi-tatil-mesaisi-hesaplama"'),
    str_contains($yyRehber, 'href="/araclar/fazla-mesai-hesaplama"'),
    str_contains($yyRehber, 'href="/araclar/maas-hesaplama"') || str_contains($yyRehber, 'href="/araclar/is-gunu-hesaplama"'),
    str_contains($yyRehber, 'idari izin kararı henüz yayımlanmadı'),
], [true, true, true, true, true]);

// 4) Sayfalar: başlık ve açıklama uzunluğu, veritabanı kaydı, sitemap, en az 3 gelen bağlantı
$yySeo = require ROOT_PATH . '/database/content/seo.php';
$yySayfalar = ['oranlar/zam-ve-oran-tablosu', 'oranlar/mtv-tutarlari', 'oranlar/harc-tutarlari', 'rehber/resmi-tatiller-2027'];
$yyUzun = [];
foreach ($yySayfalar as $yol) {
    [, $slug] = explode('/', $yol);
    [$t, $d] = $yySeo['page:' . $slug] ?? ['', ''];
    if ($t === '' || mb_strlen($t) > 60 || $d === '' || mb_strlen($d) > 160) {
        $yyUzun[] = $slug;
    }
}
$eq('yeni sayfalar: SEO başlığı ≤60, açıklama ≤160', $yyUzun, []);
$yyKayit = [];
foreach ($yySayfalar as $yol) {
    [$sec, $slug] = explode('/', $yol);
    $yyKayit[] = (int) $yyDb->value('SELECT COUNT(*) FROM pages WHERE slug = ? AND section = ? AND is_active = 1', [$slug, $sec])
        + (int) $yyDb->value("SELECT COUNT(*) FROM seo_meta WHERE route_key = ? AND title <> '' AND in_sitemap = 1", ['page:' . $slug]);
}
$eq('yeni sayfalar: etkin, seo_meta kaydı var', $yyKayit, [2, 2, 2, 2]);
$eq('yeni sayfalar: oran kategorileri (Ücret ve SGK; Vergi ve harçlar)', array_column($yyDb->fetchAll("SELECT p.slug, c.slug AS k FROM pages p
    JOIN page_categories c ON c.id = p.category_id WHERE p.slug IN ('zam-ve-oran-tablosu', 'mtv-tutarlari', 'harc-tutarlari') ORDER BY p.sort_order"), 'k', 'slug'),
    ['zam-ve-oran-tablosu' => 'ucret-sgk', 'mtv-tutarlari' => 'vergi-harclar', 'harc-tutarlari' => 'vergi-harclar']);
$yyXml = SeoController::sitemapXml();
$eq('yeni sayfalar: sitemap\'te', array_map(static fn ($y) => str_contains($yyXml, '<loc>' . url('/' . $y) . '</loc>'), $yySayfalar), [true, true, true, true]);
// Gelen bağlantı: diğer sayfaların işlenmiş içeriği (durum kutuları dahil) + araç sayfalarının ilgili sayfa listesi
$yyGelen = array_fill_keys($yySayfalar, []);
foreach ($yyDb->fetchAll("SELECT slug, section, content FROM pages WHERE is_active = 1") as $p) {
    $kaynak = ($p['section'] !== '' ? $p['section'] . '/' : '') . $p['slug'];
    $html = RateWidgets::apply((string) $p['content']);
    foreach ($yySayfalar as $y) {
        if ($y !== $kaynak && str_contains($html, 'href="/' . $y . '"')) {
            $yyGelen[$y][$kaynak] = true;
        }
    }
}
foreach ($yyDb->fetchAll('SELECT id, slug FROM tools WHERE is_active = 1') as $t) {
    foreach (Tools::ilgiliSayfalar($t) as $s) {
        if (isset($yyGelen[ltrim($s['url'], '/')])) {
            $yyGelen[ltrim($s['url'], '/')]['araclar/' . $t['slug']] = true;
        }
    }
}
$eq('yeni sayfalar: her birine en az 3 sayfadan bağlantı', array_map(static fn (array $k): bool => count($k) >= 3, $yyGelen), array_fill_keys($yySayfalar, true));
// Giden bağlantı: yeni sayfaların işlenmiş içeriğindeki her site içi adres bir rotaya ve etkin kayda gider (yazım hatalı /takvim gibi 404 olmaz).
// Sabit rotalar App.php'deki GET tanımlarından okunur; parametreli rotalarda kaydın etkin olduğu aranır.
preg_match_all("#->get\\('(/[^'{]*)'#", (string) file_get_contents(APP_PATH . '/core/App.php'), $yySabit);
$yySabit = array_flip($yySabit[1]);
$yyBolumler = App\Controllers\PageController::SECTIONS;
$yyRota = static function (string $yol) use ($yyDb, $yySabit, $yyBolumler): bool {
    $p = explode('/', trim($yol, '/'));
    return match (true) {
        isset($yySabit[$yol]) => true,
        count($p) === 2 && $p[0] === 'araclar' => (bool) $yyDb->value('SELECT 1 FROM tools WHERE slug = ? AND is_active = 1', [$p[1]]),
        count($p) === 2 && $p[0] === 'kategori' => (bool) $yyDb->value('SELECT 1 FROM tool_categories WHERE slug = ? AND is_active = 1', [$p[1]]),
        count($p) === 2 && isset($yyBolumler[$p[0]]) => (bool) $yyDb->value('SELECT 1 FROM pages WHERE section = ? AND slug = ? AND is_active = 1', [$p[0], $p[1]]),
        count($p) === 1 => isset($yyBolumler[$p[0]]) || (bool) $yyDb->value("SELECT 1 FROM pages WHERE section = '' AND slug = ? AND is_active = 1", [$p[0]]),
        default => false,
    };
};
$yyKirik = [];
foreach ($yySayfalar as $y) {
    [$sec, $slug] = explode('/', $y);
    preg_match_all('#href="(/[^"\#?]*)#', RateWidgets::apply((string) $yyDb->value('SELECT content FROM pages WHERE slug = ? AND section = ?', [$slug, $sec])), $yyH);
    foreach (array_unique($yyH[1]) as $h) {
        if (!$yyRota($h)) {
            $yyKirik[] = $y . ' → ' . $h;
        }
    }
}
$eq('yeni sayfalar: giden site içi bağlantıların hepsi etkin bir sayfaya gider; denetim yanlış adresi yakalar', [$yyKirik, $yyRota('/takvim'), $yyRota('/beyanname-takvimi')], [[], false, true]);
$eq('araç sayfası: ilgili oran ve rehber sayfaları yalnız etkin sayfadan', [
    array_column(Tools::ilgiliSayfalar(['slug' => 'mtv-hesaplama']), 'url'),
    Tools::ilgiliSayfalar(['slug' => 'yok-hesaplama']),
], [['/oranlar/mtv-tutarlari', '/oranlar/zam-ve-oran-tablosu'], []]);
$yyEd = (string) $yyDb->value("SELECT content FROM pages WHERE slug = 'editoryal-ilkeler' AND section = ''");
$eq('editoryal ilkeler: güncelleme süreci ve düzeltme günlüğü (4 kayıt, tarihli)', [
    str_contains($yyEd, 'id="oranlar-nasil-guncellenir"'), str_contains($yyEd, 'id="duzeltme-gunlugu"'),
    preg_match_all('#<li><strong>0[78]\.12\.2026, #u', $yyEd), str_contains($yyEd, '034299'), str_contains($yyEd, 'No:47/A B Blok'),
    str_contains($yyEd, '21.04.2022, sayı 31816'), str_contains($yyEd, '5. mükerrer'),
], [true, true, 4, true, true, true, true]);
unset($yyDb, $yyK, $yyAsg, $yyMtv, $yyHarc, $yyTablo, $yyT2, $yyG, $yyGH, $yyXml, $yyGelen, $yyEd);
