<?php
declare(strict_types=1);

/**
 * Araç metinlerindeki 2027 tutarları: açıklanan brüt asgari ücretle (yayımlanmadıysa YeniYil::bekleyenle, yayındaysa 2027 dönemi) aracın
 * kendi hesap sınıfından yeniden üretilir ve metinde aynen aranır; elle yazılmış ya da eskiyen tutar burada yakalanır.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Num;
use App\Core\Tax;
use App\Core\YeniYil;
use App\Tools\Bagkurprimi\Calculator as AyBagkur;
use App\Tools\Besdevlet\Calculator as AyBes;
use App\Tools\Borclanma\Calculator as AyBorc;
use App\Tools\Fazlamesai\FazlaMesai as AyFm;
use App\Tools\Issizlik\Calculator as AyIss;
use App\Tools\Kisacalisma\KisaCalisma as AyKisa;
use App\Tools\Maas\Bordro;
use App\Tools\Sgkprimi\Prim as AyPrim;

/** @return array<string, float[]> modül => aracın metninde geçmesi gereken 2027 tutarları */
$ayTutarlar = static function (): array {
    $a = Tax::float('asgari_ucret_brut');
    $p = Bordro::params();
    $ay = static fn (float $puan): array => Bordro::ay($a, 1, 0.0, $p, $puan);
    $m = [0 => $ay(0.0), 2 => $ay((float) $p['puanDiger']), 5 => $ay((float) $p['puanImalat'])];
    $net = (float) $m[0]['net'];
    $tavan = Tax::sgkCeiling();
    $gun = Num::round2($a / 30);
    $gunTavan = Num::round2($tavan / 30);
    $saat = Num::round2($a / 225);
    $damga = static fn (float $v): float => Num::round2($v - Num::round2(Tax::stampOnWage($v)));

    $bkP = AyBagkur::params();
    $bk = static fn (float $k, string $statu, bool $ind): float => (float) AyBagkur::hesapla($k, 1, $statu, $ind, $bkP)['aylik'];
    $pr = AyPrim::hesapla($a, 30, 'diger', AyPrim::params());
    $ks = AyKisa::hesapla(3000000.0, 360, 45.0, 0.0, 1, 600, true, AyKisa::params());
    $bes = AyBes::paket(2027, array_fill(0, 12, $a), array_fill(0, 12, Tax::float('besdevlet_oran') ?: 20.0));
    $borc = static fn (string $tur, int $g, float $k, float $oran): array => AyBorc::hesapla($tur, 1, $g, $k, $oran, $gun, $gunTavan);
    $askerlik = $borc('askerlik', 180, $gun, 45.0);
    $fm = static fn (float $s50, float $s25): float => (float) AyFm::hesapla($a, $s50, $s25, null, $p)['brut'];
    $issP = AyIss::params();
    $issTavan = Num::round2($a * $issP['tavanOrani'] / 100);
    $issAsgari = Num::round2($a * $issP['oran'] / 100);
    $gss = Num::round2($a * 6 / 100);

    return [
        'asgariucret' => [$a, $m[0]['sgk'], $m[0]['issizlik'], $net, $gun, $saat, Num::round2($net / 225), $m[0]['maliyet'], $m[2]['maliyet'], $m[5]['maliyet']],
        'maas' => [$a, $net, $tavan, $m[0]['gvIstisna'], $m[0]['dvIstisna'], $m[0]['gvIstisna'] + $m[0]['dvIstisna']],
        'nettenbrute' => [$a, $net, (float) Bordro::nettenAy($net, 1, 0.0, $p)['brut']],
        'isverenmaliyeti' => [$a, $m[0]['maliyet'], $m[2]['maliyet'], $m[5]['maliyet'], $m[2]['maliyet'] - $m[5]['maliyet'], $tavan],
        'sgkprimi' => [$gun, $a, $gunTavan, $tavan, $pr['isci'], $pr['isveren'], $pr['toplam']],
        'sgktesvik' => [Num::round2($a * $p['puanDiger'] / 100), Num::round2($a * $p['puanImalat'] / 100)],
        'bagkurprimi' => [$a, $tavan, $bk($a, 'zorunlu', false), $bk($a, 'zorunlu', true), $bk($a, 'istege', false),
            $bk($tavan, 'zorunlu', false), $bk($tavan, 'zorunlu', true), $bk($tavan, 'istege', false)],
        'borclanma' => [$gun, $gunTavan, $askerlik['gunlukPrim'], $askerlik['toplam'], $borc('dogum', 720, $gun, 32.0)['gunlukPrim'],
            $borc('dogum', 720, $gun, 32.0)['toplam'], $borc('askerlik', 720, $gun, 45.0)['toplam'], $borc('askerlik', 720, $gunTavan, 45.0)['toplam']],
        'gssprimi' => [$gss, Num::round2($gss * 12), Num::round2($a / 3)],
        'issizlik' => [$issTavan, $damga($issTavan), $issAsgari, $damga($issAsgari)],
        'kisacalisma' => [$ks['aylikBrut'], $ks['aylikNet'], $ks['gunluk']],
        'besdevlet' => [$bes['sinir'], (float) $bes['sinirKatki']],
        'damga' => [$a, $m[0]['dvIstisna'], Num::round2(Num::round2(Tax::stampOnWage(50000.0)) - $m[0]['dvIstisna'])],
        'dogumizni' => [$gunTavan, Num::round2($gunTavan * 2 / 3), Num::round2($gunTavan * 2 / 3) * 168, $gun, Num::round2($gun * 2 / 3), Num::round2($gun * 2 / 3) * 168],
        'esnafmuaf' => [$a * 12],
        'fazlamesai' => [$saat, $fm(1, 0), $fm(0, 1), $tavan],
        'istencikis' => [$gunTavan, $gunTavan * 10],
        'saatlikucret' => [$a, $gun, $saat, $net, Num::round2($net / 225)],
        'raporparasi' => [$gun, $gunTavan, $gun * 2],
        'huzurhakki' => [$m[0]['gvIstisna'], $m[0]['dvIstisna']],
        'sirketkurulus' => [Num::round2($a * .1), Num::round2($a * .5)],
        'tatilmesai' => [$gun, $tavan],
    ];
};
$ayBeklenen = YeniYil::bekleyenle(2027, $ayTutarlar);
$ayBicim = static fn (float $v): array => array_values(array_unique([tl($v), (string) preg_replace('/,00$/', '', tl($v))]));
$ayEksik = [];
foreach ($ayBeklenen as $modul => $tutarlar) {
    $m = (array) require APP_PATH . '/tools/' . $modul . '/meta.php';
    $metin = (string) $m['content'] . ' ' . json_encode($m['faq'] ?? [], JSON_UNESCAPED_UNICODE);
    foreach ($tutarlar as $v) {
        // Tutar, daha uzun bir sayının parçası olarak sayılmaz
        $var = false;
        foreach ($ayBicim((float) $v) as $b) {
            $var = $var || preg_match('/(?<![\d.,])' . preg_quote($b, '/') . '(?!\d|[.,]\d)/u', $metin) === 1;
        }
        if (!$var) {
            $ayEksik[] = $modul . ': ' . tl((float) $v);
        }
    }
}
$eq('2027 tutarları: araç metinleri hesap sınıfıyla aynı (' . count($ayBeklenen) . ' araç)', $ayEksik, []);
$eq('2027 tutarları: brüt asgari ücret 42.966,00, net 36.521,10', [$ayBeklenen['maas'][0], $ayBeklenen['maas'][1]], [42966.0, 36521.1]);

// Oran sayfaları ve rehber: ana tutarlar aynı hesaptan (tablodaki tutar metinde yinelenmez; sayfa tablosuyla birlikte okunur)
$aySayfa = (require ROOT_PATH . '/database/content/oranlar.php') + [];
$ayRehber = (require ROOT_PATH . '/database/content/rehberler.php')['asgari-ucret-2027-degisen-tutarlar'][1];
$ayYok = static fn (string $metin, array $tutarlar): array => array_values(array_filter(array_map(static fn ($v): string => tl((float) $v), $tutarlar),
    static fn (string $t): bool => !str_contains($metin, $t)));
$eq('2027 tutarları: /oranlar/asgari-ucret', $ayYok($aySayfa['asgari-ucret'][1] . App\Core\RateWidgets::render('asgari-ucret'), array_merge(array_slice($ayBeklenen['asgariucret'], 0, 6), array_slice($ayBeklenen['asgariucret'], 7), $ayBeklenen['sgktesvik'])), []);
$eq('2027 tutarları: /oranlar/sgk-taban-tavan', $ayYok($aySayfa['sgk-taban-tavan'][1] . App\Core\RateWidgets::render('sgk-sinirlar'), [$ayBeklenen['sgkprimi'][0], $ayBeklenen['sgkprimi'][2], $ayBeklenen['sgkprimi'][3],
    $ayBeklenen['bagkurprimi'][2], $ayBeklenen['bagkurprimi'][3], $ayBeklenen['bagkurprimi'][5]]), []);
$eq('2027 tutarları: 2027 asgari ücret rehberi', $ayYok($ayRehber, array_merge($ayBeklenen['asgariucret'] === [] ? [] : array_slice($ayBeklenen['asgariucret'], 0, 6),
    array_slice($ayBeklenen['isverenmaliyeti'], 1, 3), [$ayBeklenen['bagkurprimi'][2], $ayBeklenen['bagkurprimi'][3], $ayBeklenen['gssprimi'][0], $ayBeklenen['issizlik'][0], $ayBeklenen['fazlamesai'][1]])), []);

// Şirket kuruluş rehberleri: Bağ-Kur primi, kazanç üst sınırı ve oda kayıt ücreti aralığı 2026 tutarının yanında 2027 ile
$ayBk = $ayBeklenen['bagkurprimi'];
$ayOda = $ayBeklenen['sirketkurulus'];
$ayKurulus = require ROOT_PATH . '/database/content/rehberler.php';
$ayKisalt = static fn (float $v): string => (string) preg_replace('/,00$/', '', tl($v));
$ayVar = static fn (string $metin, array $l): array => array_values(array_filter($l, static fn (string $t): bool => !str_contains($metin, $t)));
$ayAralik = $ayKisalt($ayOda[0]) . '–' . $ayKisalt($ayOda[1]) . ' TL';
$eq('2027 tutarları: şahıs şirketi rehberi', $ayVar($ayKurulus['sahis-sirketi-nasil-kurulur'][1], [tl($ayBk[2]), tl($ayBk[3]), $ayKisalt($ayBk[1]), $ayAralik, '11.808,23', '10.156,73', '3.303–16.515']), []);
$eq('2027 tutarları: limited şirket rehberi', $ayVar($ayKurulus['limited-sirket-nasil-kurulur'][1], [tl($ayBk[2]), tl($ayBk[3]), $ayAralik, '11.808,23', '10.156,73', '3.303–16.515']), []);

// İmalattaki 5 puan 31.12.2027'ye uzatıldı: "uzatılmazsa 2 puan" ifadesi hiçbir metinde kalmaz
$ayEskiler = [];
foreach (array_merge(glob(APP_PATH . '/tools/*/meta.php') ?: [], glob(ROOT_PATH . '/database/content/*.php') ?: [], [APP_PATH . '/data/parametre_dayanak.php', APP_PATH . '/tools/maas/Tesvik.php']) as $f) {
    if (preg_match('/uzatma kararı (yayımlanmazsa|yoksa)|uzatma kararına bağlı|uzatılmazsa imalat/u', (string) file_get_contents($f))) {
        $ayEskiler[] = str_replace(ROOT_PATH . '/', '', $f);
    }
}
$eq('imalat 5 puan: uzatma belirsizliği cümlesi kalmadı', $ayEskiler, []);
foreach (['isverenmaliyeti', 'sgktesvik'] as $m) {
    $eq('imalat 5 puan: ' . $m . ' 12145 sayılı Kararı anar', str_contains((string) ((array) require APP_PATH . '/tools/' . $m . '/meta.php')['content'], '12145 sayılı Cumhurbaşkanı Kararı'), true);
}

// Dönem yayına alınana kadar (YeniYil::RG_BEKLEYEN): açıklanan tutar görünür, araçlarda 2027 dönemi açılmaz
if (YeniYil::bekleyenYil('asgari_ucret_brut') === 2027) {
    $eq('2027 bekleyen: araçlarda yürürlükteki asgari ücret değişmedi', Tax::float('asgari_ucret_brut'), 33030.0);
    $eq('2027 bekleyen: dönem seçiminde 2027 yok', in_array(2027, Tax::periods(), true), false);
    $eq('2027 bekleyen: geçici değer kapatmadan sonra kalmaz', [Tax::float('asgari_ucret_brut'), (float) YeniYil::bekleyenle(2027, static fn (): float => Tax::float('asgari_ucret_brut')),
        Tax::float('asgari_ucret_brut')], [33030.0, 42966.0, 33030.0]);
    $t = App\Core\TutarTablolari::tablo('maas')['satirlar'];
    $eq('2027 bekleyen: maaş tablosunda 2027 asgari ücreti satırı', [$t[1]['id'], $t[1]['degerler']['ocak'], $t[1]['degerler']['aralik']], ['maas-asgari-2027', 36521.1, 36521.1]);
    $t = App\Core\TutarTablolari::tablo('netten-brute')['satirlar'];
    $eq('2027 bekleyen: netten brüte tablosunda 2027 asgari ücreti satırı', [$t[0]['id'], $t[0]['degerler']['net'], $t[0]['degerler']['ocak']], ['netten-brute-asgari-2027', 36521.1, 42966.0]);
    $eq('2027 bekleyen: oran kartları', [App\Core\CardValue::metin('asgari', 'not'), App\Core\CardValue::metin('sgk', 'not')],
        ['net 28.075,50 TL; 2027 (açıklandı): brüt 42.966,00 TL', 'aylık; taban 33.030,00 TL; 2027 (açıklandı): tavan 386.694,00 TL']);
    $eq('2027 bekleyen: ana sayfa kutuları', array_map(static fn (int $i): string => App\Core\TemelDegerler::liste()[$i]['etiket'], [0, 3]),
        ['2026 brüt asgari ücret; 2027 (açıklandı): 42.966,00 TL', '2026 SGK prime esas kazanç üst sınırı; 2027 (açıklandı): 386.694,00 TL']);
    $eq('2027 bekleyen: oda kayıt ücreti aralığı ayrı satırda', $ayYok(App\Core\OranTablolari::ticaretSicili('ts-oda'), [$ayOda[0], $ayOda[1], 3303.0, 16515.0]), []);
    $eq('2027 bekleyen: araç cümlesi', YeniYil::metin('arac-asgari-ucret-2027'),
        'Hesaplama araçları şimdilik 2026 tutarıyla hesap yapar: yeni tutar 1 Ocak 2027 tarihinde yürürlüğe girer, 2027 gelir vergisi dilimleri ise bekleniyor.');
    // Yıl dönümü: 2027 başlayıp değer hâlâ yayına alınmadıysa 2026 tutarına "şu an geçerli" denmez
    $ayKutu = [];
    foreach (['2026-12-31', '2027-01-02'] as $g) {
        App\Core\Saat::sabitle(new DateTimeImmutable($g));
        try {
            $h = YeniYil::durumHtml('asgari-ucret', 2027);
        } finally {
            App\Core\Saat::sabitle(null);
        }
        $ayKutu[] = [str_contains($h, 'Şu an geçerli 2026 değeri: brüt 33.030,00'), str_contains($h, '2026 değeri: brüt 33.030,00')];
    }
    $eq('2027 bekleyen: durum kutusu 2027 başlayınca "şu an geçerli" demez', $ayKutu, [[true, true], [false, true]]);
    foreach (['asgari-ucret' => ['42.966,00', '36.521,10', '53.170,43'], 'sgk-sinirlar' => ['386.694,00', '12.889,80']] as $ad => $ara) {
        $h = html_entity_decode(App\Core\RateWidgets::render($ad), ENT_QUOTES);
        $eq('2027 bekleyen: ' . $ad . ' tablosu açıklanan tutarı ve notu gösterir', array_values(array_filter([...$ara, '25.12.2026 tarihli ve 33471 sayılı Resmî Gazete\'de yayımlanan karara göre'],
            static fn (string $x): bool => !str_contains($h, $x))), []);
    }
}

// Üç durum: künyesiz bekleyen, künyeli bekleyen (yılbaşından önce ve sonra), yayında. Yayına alınınca bekleyen kayıt devreden çıkar.
$ayDurum = static function (): array {
    $h = App\Core\RateWidgets::render('asgari-ucret') . YeniYil::tabloHtml(2027) . App\Core\OranTablolari::ticaretSicili('ts-oda') . YeniYil::durumHtml('sgk', 2027);
    foreach (['kayit', 'arac', 'ozet'] as $t) {
        $h .= "\n" . YeniYil::metin($t . '-asgari-ucret-2027');
    }
    return [preg_match_all('/Resmî Gazete (?:yayımı )?bekleniyor|karar yayımlanınca|henüz yayımlanmadı|yayımlanana kadar/u', $h) > 0, str_contains($h, '33471'), str_contains($h, 'yürürlüğe girer'),
        str_contains($h, 'yürürlüğe girdi'), str_contains($h, '20261225-6-1.pdf'), str_contains($h, '42.966,00'), YeniYil::bekleyenYil('asgari_ucret_brut')];
};
$ayDbD = App\Core\Database::instance();
$ayDbD->pdo()->beginTransaction();
try {
    $ayDbD->delete('param_values', "valid_from = '2027-01-01'");
    Tax::flush();
    App\Core\Saat::sabitle(new DateTimeImmutable('2026-12-26'));
    YeniYil::bekleyenSabitle([2027 => ['asgari_ucret_brut' => ['22 Aralık 2026', '42966.00', null]]]);
    $eq('2027 durumları: künyesiz bekleyen', $ayDurum(), [true, false, false, false, false, true, 2027]);
    $eq('2027 durumları: künyesiz araç cümlesi ve künye', [YeniYil::metin('arac-asgari-ucret-2027'), YeniYil::metin('kayit-asgari-ucret-2027'), YeniYil::bekleyenKunye(['asgari_ucret_brut'], 2027)],
        ['Hesaplama araçları karar Resmî Gazete\'de yayımlanana kadar 2026 tutarıyla hesap yapar.', 'açıklandı, Resmî Gazete yayımı bekleniyor', null]);
    YeniYil::bekleyenSabitle(null);
    $eq('2027 durumları: künyeli bekleyen', $ayDurum(), [false, true, true, false, true, true, 2027]);
    $eq('2027 durumları: künyeli kayıt cümlesi', YeniYil::metin('kayit-asgari-ucret-2027'),
        '25.12.2026 tarihli ve 33471 sayılı Resmî Gazete\'de yayımlandı, 1 Ocak 2027 tarihinde yürürlüğe girer');
    App\Core\Saat::sabitle(new DateTimeImmutable('2027-01-02'));
    $eq('2027 durumları: künyeli bekleyen, yıl başladı', $ayDurum(), [false, true, false, true, true, true, 2027]);
    App\Core\Saat::sabitle(new DateTimeImmutable('2026-12-26'));
    foreach (require ROOT_PATH . '/database/content/param-donemleri.php' as $p) {
        if ($p[1] === '2027-01-01' && in_array($p[0], ['parametre_yili', 'asgari_ucret_brut'], true)) {
            $ayDbD->insert('param_values', ['skey' => $p[0], 'valid_from' => $p[1], 'svalue' => $p[2], 'status' => 'yayinda', 'note' => $p[4], 'updated_at' => App\Core\Database::now()]);
        }
    }
    Tax::flush();
    $eq('2027 durumları: yayında', $ayDurum(), [false, false, false, false, false, true, null]);
    $eq('2027 durumları: yayında metinler; açıklanma tarihi kalemin kendi notundan', [YeniYil::metin('kayit-asgari-ucret-2027'), YeniYil::metin('arac-asgari-ucret-2027'), YeniYil::kalem('sgk', 2027)['aciklanma']],
        ['Resmî Gazete\'de yayımlandı', 'Hesaplama araçları 2027 tutarıyla hesap yapar.', '25.12.2026']);
} finally {
    $ayDbD->pdo()->rollBack();
    YeniYil::bekleyenSabitle(null);
    App\Core\Saat::sabitle(null);
    Tax::flush();
    App\Core\Cache::clear();
}

// Göç 0159: künye metinleri ve taslak notları; panel metnine ve elle yazılmış nota dokunmaz, ikinci koşu değişiklik yapmaz
$ayGoc9 = (require ROOT_PATH . '/database/migrations/0159_asgari_ucret_2027_resmi_gazete.php')['up'];
$ayDbD->pdo()->beginTransaction();
try {
    $ayDbD->delete('audit_log', "detail LIKE '0159:%'");
    $ayDbD->delete('param_values', "valid_from = '2027-01-01'");
    foreach ([['parametre_yili', '2027', 'elle yazılmış not'], ['asgari_ucret_brut', '42966.00', 'Asgari Ücret Tespit Komisyonu kararı (22.12.2026, ÇSGB tablosu); Resmî Gazete yayımı bekleniyor']] as [$k, $v, $n]) {
        $ayDbD->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $v, 'status' => 'taslak', 'note' => $n, 'updated_at' => App\Core\Database::now()]);
    }
    $ayDbD->update('tools', ['content' => 'kodla eşit eski metin', 'content_updated_at' => '2026-01-01 00:00:00'], 'slug = :s', ['s' => 'sgk-primi-hesaplama']);
    $ayDbD->delete('code_sync', "tool_slug = 'sgk-primi-hesaplama' AND field = 'content'");
    $ayDbD->insert('code_sync', ['tool_slug' => 'sgk-primi-hesaplama', 'field' => 'content', 'hash' => hash('sha256', 'kodla eşit eski metin'), 'synced_at' => App\Core\Database::now()]);
    $ayDbD->update('tools', ['content' => 'panel metni'], 'slug = :s', ['s' => 'rapor-parasi-hesaplama']);
    $ayDbD->update('pages', ['content' => 'panel sayfası'], "slug = :s AND section = 'oranlar'", ['s' => 'sgk-taban-tavan']);
    $ayOku = static fn (): array => [
        str_contains((string) $ayDbD->value("SELECT content FROM tools WHERE slug = 'sgk-primi-hesaplama'"), '20261225-6-1.pdf'),
        $ayDbD->value("SELECT content_updated_at FROM tools WHERE slug = 'sgk-primi-hesaplama'") > '2026-01-01 00:00:00',
        $ayDbD->value("SELECT content FROM tools WHERE slug = 'rapor-parasi-hesaplama'"), $ayDbD->value("SELECT content FROM pages WHERE slug = 'sgk-taban-tavan' AND section = 'oranlar'"),
        array_map('array_values', $ayDbD->fetchAll("SELECT skey, svalue, status, SUBSTR(note, 1, 17) FROM param_values WHERE valid_from = '2027-01-01' ORDER BY skey")),
        (int) $ayDbD->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0159:%'"),
    ];
    $ayGoc9($ayDbD);
    $ayIlk = $ayOku();
    $ayGoc9($ayDbD);
    $eq('0159: kodla eşit metin güncellenir, panel metni ve elle yazılmış not korunur, değer taslak kalır; ikinci koşu aynı', [$ayIlk, $ayOku() === $ayIlk], [[true, true, 'panel metni', 'panel sayfası',
        [['asgari_ucret_brut', '42966.00', 'taslak', 'Asgari Ücret Tesp'], ['parametre_yili', '2027', 'taslak', 'elle yazılmış not']], 2], true]);
    $eq('0159: asgari ücret notu künyeyi taşır', str_contains((string) $ayDbD->value("SELECT note FROM param_values WHERE skey = 'asgari_ucret_brut' AND valid_from = '2027-01-01'"), 'RG 25.12.2026, sayı 33471'), true);
} finally {
    $ayDbD->pdo()->rollBack();
    Tax::flush();
    App\Core\Cache::clear();
}

// Asgari ücret kararı bütün metinlerde yayımlanmış sayılır
$ayBekleyenMetin = [];
foreach (array_merge(glob(APP_PATH . '/tools/*/meta.php') ?: [], glob(ROOT_PATH . '/database/content/*.php') ?: []) as $f) {
    if (preg_match('/asgari ücret[^.<]{0,80}(Resmî Gazete yayımı bekleniyor|henüz yayımlanmadı)/iu', (string) file_get_contents($f))) {
        $ayBekleyenMetin[] = basename(dirname($f)) . '/' . basename($f);
    }
}
$eq('2027 asgari ücreti: "yayımlanmadı" diyen sabit metin yok', $ayBekleyenMetin, []);
$eq('gider avansı 2027: araç metninde 700 TL, hesap 2026 tarifesiyle', [str_contains((string) ((array) require APP_PATH . '/tools/davaharci/meta.php')['content'], '530 TL yerine 700 TL'),
    json_decode((string) Tax::get('davaharci_tarife'), true)['avans_sabit']], [true, 530]);

// Göç 0156: panel metnine dokunmaz, kodla eşit metni günceller, taslak dönemi düzenler; ikinci koşu değişiklik yapmaz
$ayDb = App\Core\Database::instance();
$ayGoc = (require ROOT_PATH . '/database/migrations/0156_2027_belli_olan_tutarlar.php')['up'];
$aySatir = static fn (string $k): array => array_map(static fn (array $r): array => [$r['svalue'], $r['status']],
    $ayDb->fetchAll("SELECT svalue, status FROM param_values WHERE skey = ? AND valid_from = '2027-01-01'", [$k]));
$ayNotlar = static fn (): int => (int) $ayDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0156:%'");
$ayDb->pdo()->beginTransaction();
try {
    $ayDb->delete('audit_log', "detail LIKE '0156:%'");
    $ayDb->delete('param_values', "valid_from = '2027-01-01'");
    foreach ([['parametre_yili', '2027'], ['sgk_tesvik_imalat', '2'], ['emlak_sinir_kat', '0']] as [$k, $v]) {
        $ayDb->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $v, 'status' => 'taslak', 'note' => '', 'updated_at' => App\Core\Database::now()]);
    }
    $ayDb->update('tools', ['content' => 'kodla eşit eski metin'], 'slug = :s', ['s' => 'maas-hesaplama']);
    $ayDb->delete('code_sync', "tool_slug = 'maas-hesaplama' AND field = 'content'");
    $ayDb->insert('code_sync', ['tool_slug' => 'maas-hesaplama', 'field' => 'content', 'hash' => hash('sha256', 'kodla eşit eski metin'), 'synced_at' => App\Core\Database::now()]);
    $ayDb->update('tools', ['content' => 'panel metni'], 'slug = :s', ['s' => 'gss-primi-hesaplama']);
    $ayDb->update('pages', ['content' => 'panel sayfası'], "slug = :s AND section = 'oranlar'", ['s' => 'asgari-ucret']);
    $ayDb->update('pages', ['card_value' => 'panel kartı'], "slug = :s AND section = 'oranlar'", ['s' => 'sgk-taban-tavan']);
    $ayGoc($ayDb);
    $eq('0156: taslak dönem', [$aySatir('sgk_tesvik_imalat'), $aySatir('asgari_ucret_brut'), $aySatir('emlak_sinir_kat'), $aySatir('noter_ucret_tarifesi')[0][1] ?? null],
        [[], [['42966.00', 'taslak']], [['0', 'taslak']], 'taslak']);
    $eq('0156: kodla eşit metin güncellenir, panel metni korunur', [
        str_contains((string) $ayDb->value("SELECT content FROM tools WHERE slug = 'maas-hesaplama'"), '42.966,00'), $ayDb->value("SELECT content FROM tools WHERE slug = 'gss-primi-hesaplama'"),
        $ayDb->value("SELECT content FROM pages WHERE slug = 'asgari-ucret' AND section = 'oranlar'"), $ayDb->value("SELECT card_value FROM pages WHERE slug = 'sgk-taban-tavan' AND section = 'oranlar'"),
    ], [true, 'panel metni', 'panel sayfası', 'panel kartı']);
    $n = $ayNotlar();
    $ayDb->update('param_values', ['svalue' => '43000'], "skey = :k AND valid_from = '2027-01-01'", ['k' => 'asgari_ucret_brut']);
    $ayGoc($ayDb);
    $eq('0156: ikinci koşu yeni not düşmez, elle girilen asgari ücreti değiştirmez', [$n, $ayNotlar(), $aySatir('asgari_ucret_brut')], [2, 2, [['43000', 'taslak']]]);

    // Dönem yayındaysa: imalat satırı silinmez, eksik değer eklenmez, not düşer
    $ayDb->delete('param_values', "valid_from = '2027-01-01' AND skey IN ('asgari_ucret_brut', 'noter_ucret_tarifesi')");
    $ayDb->insert('param_values', ['skey' => 'sgk_tesvik_imalat', 'valid_from' => '2027-01-01', 'svalue' => '2', 'status' => 'yayinda', 'note' => '', 'updated_at' => App\Core\Database::now()]);
    $ayDb->update('param_values', ['status' => 'yayinda'], "skey = :k AND valid_from = '2027-01-01'", ['k' => 'parametre_yili']);
    $ayGoc($ayDb);
    $eq('0156: yayındaki döneme dokunulmaz', [$aySatir('sgk_tesvik_imalat'), $aySatir('asgari_ucret_brut'), $aySatir('noter_ucret_tarifesi'), $ayNotlar()], [[['2', 'yayinda']], [], [], 4]);
} finally {
    $ayDb->pdo()->rollBack();
    Tax::flush();
    App\Core\Cache::clear();
}

// Noter 2027 taslağı: aracın beklediği yapıda, tarifedeki tutarlarla; metindeki tablo aynı değerleri gösterir
$ayNoter = null;
foreach (require ROOT_PATH . '/database/content/param-donemleri.php' as $p) {
    if ($p[0] === 'noter_ucret_tarifesi' && $p[1] === '2027-01-01') {
        $ayNoter = [$p[3], json_decode($p[2], true)];
    }
}
$ayNoterMetin = (string) ((array) require APP_PATH . '/tools/noter/meta.php')['content'];
$eq('noter 2027: taslak ve metin', [$ayNoter[0], $ayYok($ayNoterMetin, [$ayNoter[1]['asgari'], $ayNoter[1]['yazi'], $ayNoter[1]['tescil']]),
    array_keys($ayNoter[1])], ['taslak', [], array_keys((array) json_decode((string) Tax::get('noter_ucret_tarifesi'), true))]);

// Asgari ücret dışında 2027'yi etkileyen, yayımlanmış tutarlar: metinde var, oran tarihçesi parametresine satır eklenmemiş
$ayMeta = static fn (string $m): array => (array) require APP_PATH . '/tools/' . $m . '/meta.php';
$eq('2027 yasal faiz: %36,75 değişmezse %29,40 koşuluyla yazılır', array_map(static fn (string $t): bool => str_contains($t, 'değişmezse') && str_contains($t, '%' . number_format(36.75 * 0.8, 2, ',', '.')),
    [(string) $ayMeta('yasalfaiz')['content'], $aySayfa['yasal-faiz-orani'][1]]), [true, true]);
$ayKart = json_decode((string) array_column($ayMeta('kredikarti')['settings'], 1, 0)['kredikarti_oran_tarihcesi'], true);
$eq('2027 kredi kartı dilimleri: metinde 40.000 ve 200.000, tarihçede 2027 satırı yok', [
    str_contains((string) $ayMeta('kredikarti')['content'], '1 Ocak 2027\'den itibaren 40.000 ve 200.000 TL'),
    str_contains($aySayfa['kredi-karti-azami-faiz-oranlari'][1], '30.000 TL\'den 40.000 TL\'ye'), max(array_column($ayKart, 0)) < '2027-01-01'], [true, true, true]);
$ayTumRehber = require ROOT_PATH . '/database/content/rehberler.php';
$eq('600 Sıra No.lu Tebliğ bilgi fişi rehberinde', substr_count($ayTumRehber['bilgi-fisi-kalkiyor-2027'][1], '600 Sıra No.lu') >= 3, true);
$ayAu = $ayTumRehber['asgari-ucret-2027-degisen-tutarlar'][1];
$eq('2027 rehberi: kısa çalışma, gelir testi eşiği, esnaf sınırı satırları ve stajyer notu', $ayYok($ayAu, [42966 * 1.5, 42966 / 3, 42966 * 12, 33030 * 1.5, 33030 / 3, 33030 * 12])
    + (str_contains($ayAu, 'geçici 12. maddesi') ? [] : ['not yok']), []);
