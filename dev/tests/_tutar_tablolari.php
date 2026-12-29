<?php
declare(strict_types=1);

/**
 * Araç sayfalarındaki tutar tabloları (App\Core\TutarTablolari) ve değer şeridi (App\Core\DegerSeridi).
 *  1. Her hücre aracın hesabıyla birebir: kıdem (Kidem\Calculator), ihbar (Ihbar\Calculator), maaş (yayındaki formül = Bordro::yil),
 *     netten brüte (gereken en küçük brüt), kira (Kiraartis\Calculator); ayrıca bağımsız aritmetikle (tam yıl × ücret, kuruş yuvarlama).
 *  2. Tarih kenarları: artık gün, yarıyıl sınırı, yeni yılın değerleri girilmeden önceki günler (dönem etiketi, not).
 *  3. node varsa aynı girdiler istemcideki formül yorumlayıcısında (assets/js/formul.js) tablo değerlerini verir.
 *  4. İşaretleme: caption, th scope, satır çapası, kaydırılabilir kap; araç sayfasında var, gömmede yok; oran sayfası yer tutucusu.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Core\DegerSeridi;
use App\Core\Formul\Arac;
use App\Core\Formul\Tanim;
use App\Core\Num;
use App\Core\RateWidgets;
use App\Core\Request;
use App\Core\Tax;
use App\Core\TutarTablolari as TT;
use App\Tools\Ihbar\Calculator as Ih;
use App\Tools\Kidem\Calculator as Kd;
use App\Tools\Kiraartis\Calculator as Kira;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Formulden;
use App\Tools\Maas\Tesvik;

$ttDamga = static fn (float $b): float => Num::round2($b - Num::round2($b * Tax::float('damga_ucret_binde') / 1000));

// ---------------------------------------------------------------- 1. hücre = aracın hesabı
$ttKidemKontrol = static function (string $etiket) use ($eq, $near, $ttDamga): void {
    $t = TT::tablo('kidem-yil');
    $cikis = TT::referansGunu();
    $asgari = Tax::float('asgari_ucret_brut');
    $tavan = Tax::severanceCeiling($cikis);
    $eq("tutar tablosu kıdem ({$etiket}): satır sayısı ve çapalar", array_column($t['satirlar'], 'id'), array_map(static fn (int $y): string => 'kidem-yil-' . $y, TT::KIDEM_YILLARI));
    $sureHata = [];
    $hesapHata = [];
    foreach ($t['satirlar'] as $i => $r) {
        $yil = TT::KIDEM_YILLARI[$i];
        $v = $r['degerler'];
        $giris = new DateTimeImmutable($v['giris']);
        $s = Ih::sure($giris, $cikis);
        if ([$s['yil'], $s['ay'], $s['gun']] !== [$yil, 0, 0]) {
            $sureHata[] = [$yil, $v['giris'], $v['cikis'], $s];
        }
        $a = Kd::hesapla(['giris' => $giris, 'cikis' => $cikis, 'brut' => $asgari, 'neden' => 'isveren']);
        $b = Kd::hesapla(['giris' => $giris, 'cikis' => $cikis, 'brut' => $tavan, 'neden' => 'isveren']);
        $bek = [$a['kidemBrut'], $a['kidemNet'], $b['kidemBrut'], $b['kidemNet']];
        $bag = [Num::round2($asgari * $yil), $ttDamga(Num::round2($asgari * $yil)), Num::round2($tavan * $yil), $ttDamga(Num::round2($tavan * $yil))];
        $gel = [$v['asgariBrut'], $v['asgariNet'], $v['tavanBrut'], $v['tavanNet']];
        $hucre = array_map(static fn (float $x): string => tl($x) . ' TL', $bek);
        if ($gel !== $bek || $bag !== $bek || array_slice($r['hucreler'], 1) !== $hucre || $r['hucreler'][0] !== $yil . ' yıl') {
            $hesapHata[] = [$yil, $gel, $bek, $bag];
        }
    }
    $eq("tutar tablosu kıdem ({$etiket}): her satır tam yıl hizmet", $sureHata, []);
    $eq("tutar tablosu kıdem ({$etiket}): hücreler = Kidem\\Calculator = yıl × ücret", $hesapHata, []);
};
$ttKidemKontrol('bugün');

// Bilinen değerler: 2026 parametreleriyle elle hesaplanmış tutarlar (çıkış 2. yarıyıl)
Tax::setDate(new DateTimeImmutable('2026-11-30'));
if (Tax::baseYear() === 2026) {
    $ttK = TT::tablo('kidem-yil');
    $ttBes = $ttK['satirlar'][array_search(5, TT::KIDEM_YILLARI, true)]['degerler'];
    $eq('tutar tablosu kıdem: 5 yıl asgari ve tavan (30.11.2026)', [$ttBes['asgariBrut'], $ttBes['asgariNet'], $ttBes['tavanBrut'], $ttBes['tavanNet']],
        [165150.0, 163896.51, 368649.35, 365851.3]);
    $eq('tutar tablosu kıdem: dönem başlığı', $ttK['caption'], 'Hizmet yılına göre kıdem tazminatı (çıkış tarihi: 1 Temmuz – 31 Aralık 2026)');
    $eq('tutar tablosu ihbar: 2/4/6/8 hafta asgari ücret brütleri', array_map(static fn ($r) => [$r['degerler']['hafta'], $r['degerler']['brut']], TT::tablo('ihbar')['satirlar']),
        [[2, 15414.0], [4, 30828.0], [6, 46242.0], [8, 61656.0]]);
}
// Kenar tarihler: artık gün (2028-02-29 → giriş 2027-03-01), yarıyıl sınırları, ay sonu
foreach (['2028-02-29', '2026-06-30', '2026-07-01', '2026-01-31', '2026-03-31'] as $ttGun) {
    Tax::setDate(new DateTimeImmutable($ttGun));
    $ttKidemKontrol($ttGun);
}
Tax::setDate(new DateTimeImmutable('2026-06-30'));
$eq('tutar tablosu kıdem: 30.06 çıkışı Ocak dönemi', [TT::tavanDonemi(TT::referansGunu()), Tax::severanceCeiling(TT::referansGunu())],
    [['2026-01-01', '2026-06-30'], Tax::severanceCeiling(new DateTimeImmutable('2026-01-01'))]);
// Yeni yılın değerleri girilmeden: bitiş günü söylenmez, not okura eski yıl tutarını kullandığını söyler
$ttIleri = Tax::baseYear() + 1;
if (!Tax::hasValueInYear('asgari_ucret_brut', $ttIleri) && !Tax::hasValueInYear('kidem_tavani_1', $ttIleri)) {
    Tax::setDate(new DateTimeImmutable($ttIleri . '-01-15'));
    $ttK = TT::tablo('kidem-yil');
    // Tutar açıklanmış, yalnız Resmî Gazete yayımı bekleniyorsa not "yayımlanana kadar" der; karar yayımlandıysa beklenen vergi dilimleridir
    $ttBekle = App\Core\YeniYil::bekleyenGun(['asgari_ucret_brut'], $ttIleri) !== null ? 'Resmî Gazete\'de yayımlanana kadar' : 'açıklanana kadar';
    $ttKunye = App\Core\YeniYil::bekleyenKunye(['asgari_ucret_brut'], $ttIleri) !== null;
    $ttAsgariNotu = $ttKunye ? $ttIleri . ' vergi dilimleri yayımlanıp yeni tutarlar birlikte işlenene kadar tablo ' . ($ttIleri - 1) . ' asgari ücretiyle' : $ttBekle;
    $eq('tutar tablosu kıdem: yeni yıl değeri yokken', [str_contains($ttK['caption'], 'itibarıyla'), str_contains($ttK['not'], $ttKunye ? $ttAsgariNotu : $ttIleri . ' asgari ücreti ' . $ttBekle),
        str_contains($ttK['not'], 'Ocak ' . $ttIleri . ' tavanı açıklanana kadar tavan sütunları Temmuz ' . ($ttIleri - 1) . ' tavanıyla'),
        str_contains(TT::tablo('maas')['not'], $ttAsgariNotu)], [true, true, true, true]);
    $ttKidemKontrol('yeni yıl, değer yok');
}
Tax::setDate(null);

// Yıl sınırı: yeni yılın yalnız Ocak tavanı girildiğinde (Temmuz tavanı henüz açıklanmamış) ve Ocak + Temmuz girildiğinde tavan dönemleri.
// Son kayıtlı dönemden sonra eski bir Temmuz tavanına dönen satır olmamalı; bitiş günü yalnız referans günü o yarıyılın içindeyse söylenir.
if (!Tax::hasValueInYear('kidem_tavani_1', $ttIleri)) {
    $ttDb = App\Core\Database::instance();
    $ttParam = static function (array $kayitlar) use ($ttDb): void {
        $ttDb->query("DELETE FROM param_values WHERE note = 'tutar-tablosu-testi'");
        foreach ($kayitlar as [$k, $from, $v]) {
            $ttDb->query("INSERT INTO param_values (skey, valid_from, svalue, status, note, updated_at) VALUES (?, ?, ?, 'yayinda', 'tutar-tablosu-testi', NOW())", [$k, $from, $v]);
        }
        Tax::flush();
        App\Core\Cache::clear();
    };
    $ttTemmuz = Tax::severanceCeiling(new DateTimeImmutable(($ttIleri - 1) . '-12-31'));
    $ttDonem = static function (string $gun): array {
        Tax::setDate(new DateTimeImmutable($gun));
        return array_map(static fn (array $r): array => [$r['hucreler'][0], $r['degerler']['tavan']], array_slice(TT::tablo('kidem-tavan-donem')['satirlar'], -3));
    };
    $ttY = (string) $ttIleri;
    $ttOnceki = (string) ($ttIleri - 1);

    $ttParam([['kidem_tavani_1', $ttY . '-01-01', '80000']]);
    $eq('tavan yıl sınırı (yalnız Ocak): 15 Ocak tablosu', $ttDonem($ttY . '-01-15'), [
        ['1 Temmuz – 31 Aralık ' . $ttOnceki, $ttTemmuz], ['1 Ocak – 30 Haziran ' . $ttY, 80000.0], ['1 Temmuz ' . $ttY . ' itibarıyla', null],
    ]);
    $ttK = TT::tablo('kidem-yil');
    $eq('tavan yıl sınırı (yalnız Ocak): 15 Ocak başlık, not, şerit', [$ttK['caption'], str_contains($ttK['not'], 'tavanı açıklanana kadar'),
        DegerSeridi::metin('kidem')], ['Hizmet yılına göre kıdem tazminatı (çıkış tarihi: 1 Ocak – 30 Haziran ' . $ttY . ')', false,
        "Kıdem tazminatı tavanı 1 Ocak – 30 Haziran {$ttY} arası çıkışlarda 80.000,00\u{00a0}TL (1 Temmuz – 31 Aralık {$ttOnceki}: " . tl($ttTemmuz)
        . "\u{00a0}TL). Tavan, işten çıkış tarihine göre seçilir."]);
    $eq('tavan yıl sınırı (yalnız Ocak): 2 Temmuz tablosu', $ttDonem($ttY . '-07-02'), [
        ['1 Temmuz – 31 Aralık ' . $ttOnceki, $ttTemmuz], ['1 Ocak ' . $ttY . ' itibarıyla', 80000.0], ['1 Temmuz ' . $ttY . ' itibarıyla', null],
    ]);
    $ttK = TT::tablo('kidem-yil');
    $eq('tavan yıl sınırı (yalnız Ocak): 2 Temmuz başlık ve not', [$ttK['caption'], str_contains($ttK['not'], 'Temmuz ' . $ttY . ' tavanı açıklanana kadar tavan sütunları Ocak ' . $ttY . ' tavanıyla')],
        ['Hizmet yılına göre kıdem tazminatı (çıkış tarihi: 1 Ocak ' . $ttY . ' itibarıyla)', true]);
    $ttKidemKontrol('yalnız Ocak tavanı, 2 Temmuz');
    // Kök neden: sonraki yılların 1 Ocak'ında da en son bilinen tavan (Ocak) geçerli; önceki yılın Temmuz tavanına dönülmez.
    $ttTablo = Tax::severanceTable();
    $eq('tavan yıl sınırı (yalnız Ocak): tablo son satırı ve sonraki yıllar', [$ttTablo[count($ttTablo) - 1], Tax::severanceCeiling(new DateTimeImmutable(($ttIleri + 1) . '-01-01')),
        Tax::severanceCeiling(new DateTimeImmutable(($ttIleri + 2) . '-08-01')), Tax::severanceCeiling(new DateTimeImmutable($ttOnceki . '-12-31'))],
        [[$ttY . '-01-01', 80000.0], 80000.0, 80000.0, $ttTemmuz]);

    $ttParam([['kidem_tavani_1', $ttY . '-01-01', '80000'], ['kidem_tavani_2', $ttY . '-01-01', '90000'], ['kidem_tavani_2_baslangic', $ttY . '-01-01', $ttY . '-07-01']]);
    $eq('tavan yıl sınırı (Ocak + Temmuz): 2 Temmuz tablosu', $ttDonem($ttY . '-07-02'), [
        ['1 Ocak – 30 Haziran ' . $ttY, 80000.0], ['1 Temmuz – 31 Aralık ' . $ttY, 90000.0], ['1 Ocak ' . ($ttIleri + 1) . ' itibarıyla', null],
    ]);
    $eq('tavan yıl sınırı (Ocak + Temmuz): 30 Haziran, 1 Temmuz ve sonraki yıl', [Tax::severanceCeiling(new DateTimeImmutable($ttY . '-06-30')),
        Tax::severanceCeiling(new DateTimeImmutable($ttY . '-07-01')), Tax::severanceCeiling(new DateTimeImmutable(($ttIleri + 1) . '-03-01')),
        str_contains(TT::tablo('kidem-yil')['not'], 'tavanı açıklanana kadar')], [80000.0, 90000.0, 90000.0, false]);
    $ttKidemKontrol('Ocak + Temmuz tavanı, 2 Temmuz');

    $ttParam([]);
    Tax::setDate(null);
}

// Tavan dönemleri: her satırın başı ve sonu o tavanı verir; satırlar bitişik; son satır sonraki yarıyıl "Bekleniyor"
$ttD = TT::tablo('kidem-tavan-donem');
$ttDHata = [];
$ttDS = array_values(array_filter($ttD['satirlar'], static fn ($r) => $r['degerler']['tavan'] !== null));
foreach ($ttDS as $i => $r) {
    $v = $r['degerler'];
    $bas = new DateTimeImmutable($v['baslangic']);
    $tavanHesap = Kd::hesapla(['giris' => $bas->modify('-2 years'), 'cikis' => $bas, 'brut' => 1e8, 'neden' => 'isveren'])['tavan'];
    $ok = $tavanHesap === $v['tavan'] && Tax::severanceCeiling($bas) === $v['tavan'] && $v['net'] === $ttDamga($v['tavan']);
    if ($v['bitis'] !== null) {
        $ok = $ok && Tax::severanceCeiling(new DateTimeImmutable($v['bitis'])) === $v['tavan'];
        $ok = $ok && (!isset($ttDS[$i + 1]) || (new DateTimeImmutable($v['bitis']))->modify('+1 day')->format('Y-m-d') === $ttDS[$i + 1]['degerler']['baslangic']);
    }
    if (!$ok) {
        $ttDHata[] = $v;
    }
}
$eq('tutar tablosu tavan dönemleri: her dönem = aracın çıkış tarihindeki tavanı', [count($ttDS) >= 2, $ttDHata], [true, []]);
$ttDSon = $ttD['satirlar'][count($ttD['satirlar']) - 1];
$eq('tutar tablosu tavan dönemleri: sonraki yarıyıl bekleniyor', [$ttDSon['degerler']['tavan'], substr($ttDSon['degerler']['baslangic'], 5), str_contains(TT::tabloHtml('kidem-tavan-donem'), 'Bekleniyor')],
    [null, substr($ttDS[count($ttDS) - 1]['degerler']['baslangic'], 5) === '07-01' ? '01-01' : '07-01', true]);

// İhbar: bant başına aracın bildirim süresi ve brüt; bantlar 2, 4, 6, 8 hafta
$ttI = TT::tablo('ihbar');
$ttIHata = [];
$ttCikis = TT::referansGunu();
$ttAsgari = Tax::float('asgari_ucret_brut');
foreach ($ttI['satirlar'] as $r) {
    $v = $r['degerler'];
    $h = Ih::hesapla(TT::girisGunu($ttCikis, $v['ay']), $ttCikis, $ttAsgari);
    if ([$v['hafta'], $v['gun'], $v['brut']] !== [$h['hafta'], $h['gun'], $h['brut']] || $v['brut'] !== Num::round2($ttAsgari / 30 * $v['hafta'] * 7)) {
        $ttIHata[] = [$v, $h];
    }
}
$eq('tutar tablosu ihbar: hücreler = Ihbar\\Calculator', [array_column(array_column($ttI['satirlar'], 'degerler'), 'hafta'), $ttIHata], [[2, 4, 6, 8], []]);

// Maaş: tablo = aracın yolu (yayındaki formül) = koddaki Bordro::yil; Ocak ≥ Aralık neti
$ttP = Bordro::params();
$ttPuan = Tesvik::puan(Tesvik::VARSAYILAN, $ttP);
$ttM = TT::tablo('maas');
$ttMHata = [];
// Açıklanan yeni yıl asgari ücreti satırı ('yil' anahtarı) o yılın bekleyen değeriyle, öteki satırlar yürürlükteki parametreyle
$ttPrm = static fn (array $v): array => isset($v['yil']) ? App\Core\YeniYil::bekleyenle($v['yil'], static fn (): array => Bordro::params()) : $ttP;
foreach ($ttM['satirlar'] as $r) {
    $v = $r['degerler'];
    $p = $ttPrm($v);
    $kod = Bordro::yil(array_fill(0, 12, $v['brut']), $p, $ttPuan);
    $arac = Formulden::maas($v['brut'], 0, null, $ttPuan, $p) ?? $kod;
    $bek = [$arac['rows'][0]['net'], $arac['rows'][11]['net'], $arac['toplam']['net']];
    if ([$v['ocak'], $v['aralik'], $v['yillik']] !== $bek || [$kod['rows'][0]['net'], $kod['rows'][11]['net'], $kod['toplam']['net']] !== $bek || $v['ocak'] < $v['aralik']) {
        $ttMHata[] = [$v, $bek];
    }
}
$eq('tutar tablosu maaş: hücreler = maaş aracı = Bordro::yil', [$ttM['satirlar'][0]['degerler']['brut'], $ttMHata], [$ttP['asgari'], []]);

// Netten brüte: Ocak brütünün neti hedefe eşit, bir kuruş eksiği hedefin altında (en küçük brüt); aracın yolu = kod
$ttN = TT::tablo('netten-brute');
$ttNHata = [];
foreach ($ttN['satirlar'] as $r) {
    $v = $r['degerler'];
    $p = $ttPrm($v);
    $kod = Bordro::nettenYil(array_fill(0, 12, $v['net']), $p, $ttPuan);
    $ocakNet = Bordro::ay($v['ocak'], 1, 0.0, $p, $ttPuan)['net'];
    $eksik = Bordro::ay(Num::round2($v['ocak'] - 0.01), 1, 0.0, $p, $ttPuan)['net'];
    if ($ocakNet !== $v['net'] || !($eksik < $v['net']) || [$kod['rows'][0]['brut'], $kod['rows'][11]['brut'], $kod['toplam']['brut']] !== [$v['ocak'], $v['aralik'], $v['yillik']]) {
        $ttNHata[] = [$v, $ocakNet, $eksik];
    }
}
$eq('tutar tablosu netten brüte: en küçük brüt ve araçla aynı', [count($ttN['satirlar']), $ttNHata], [count(TT::NETLER) + (App\Core\YeniYil::bekleyenYil('asgari_ucret_brut') === null ? 0 : 1), []]);

// Kira: son açıklanan ayın oranıyla Kiraartis\Calculator::calc; yeni = kira × (1 + oran)
$ttKT = Kira::table();
$ttKS = $ttKT[count($ttKT) - 1];
$ttR = TT::tablo('kira');
$ttRHata = [];
foreach ($ttR['satirlar'] as $r) {
    $v = $r['degerler'];
    $c = Kira::calc($v['kira'], $ttKS['kira'], (float) $ttKS['oran']);
    $art = Num::round2($v['kira'] * $ttKS['oran'] / 100);
    if ([$v['artis'], $v['yeni']] !== [$c['artis'], $c['yeni']] || $v['yeni'] !== Num::round2($v['kira'] + $art)) {
        $ttRHata[] = [$v, $c];
    }
}
$eq('tutar tablosu kira: hücreler = Kiraartis\\Calculator', [str_contains($ttR['baslik'], Kira::label($ttKS['kira'])), $ttRHata], [true, []]);

// ---------------------------------------------------------------- 3. istemci formül yorumlayıcısı (node)
// Plan çıktıları (aylar) JSON'da {sutunlar, satirlar} biçimindedir (formul.js Plan = PHP Plan).
$ttJs = static function (string $m, array $girdiler): ?array {
    $t = Arac::kodTanimi($m);
    if ($t === null) {
        return null;
    }
    $derli = Tanim::derle($t, Arac::izinliParametreler());
    $param = Arac::cozulmusParametreler($derli['parametreler']);
    $proc = @proc_open(['node', dirname(__DIR__) . '/formul-js-calistir.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        return null;
    }
    fwrite($pipes[0], (string) json_encode(['vektorler' => [], 'tanimlar' => [$m => ['tanim' => $derli['kaynak'], 'param' => (object) $param,
        'girdiler' => $girdiler, 'izinli' => Arac::izinliParametreler()]]], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $js = proc_close($proc) === 0 ? json_decode((string) $out, true) : null;
    return is_array($js) ? array_map(static fn ($r) => $r['ciktilar'] ?? $r, $js['tanimlar'][$m]['sonuclar'] ?? []) : null;
};
$ttKy = TT::tablo('kidem-yil');
$ttCikis = TT::referansGunu();
$ttTavan = Tax::severanceCeiling($ttCikis);
$ttG = [];
foreach ($ttKy['satirlar'] as $r) {
    $g = new DateTimeImmutable($r['degerler']['giris']);
    $s = Ih::sure($g, $ttCikis);
    foreach ([$ttAsgari, $ttTavan] as $u) {
        $ttG[] = ['giris' => $g->format('Y-m-d'), 'cikis' => $ttCikis->format('Y-m-d'), 'hizmet_ay' => (float) $s['aylar'], 'kalan_gun' => (float) $s['gun'],
            'brut_ucret' => $u, 'ekler' => 0.0, 'neden' => 'isveren', 'ek_kalemler' => 0.0, 'izin_gun' => 0.0, 'kumulatif_matrah' => 0.0,
            'tavan_elle_var' => 0.0, 'tavan_elle' => 0.0, 'cikis_tavani' => $ttTavan, 'sgk_ay_matrahi' => 0.0, 'sgk_gun' => (float) Kd::primGunu($g, $ttCikis)];
    }
}
$ttJk = $ttJs('kidem', $ttG);
if ($ttJk === null) {
    echo "BİLGİ: node bulunamadı; tutar tablosu JS karşılaştırması atlandı.\n";
} else {
    $gel = [];
    foreach ($ttJk as $i => $c) {
        $gel[] = [$c['kidemBrut'] ?? null, $c['kidemNet'] ?? null];
    }
    $bek = [];
    foreach ($ttKy['satirlar'] as $r) {
        $bek[] = [$r['degerler']['asgariBrut'], $r['degerler']['asgariNet']];
        $bek[] = [$r['degerler']['tavanBrut'], $r['degerler']['tavanNet']];
    }
    $near('tutar tablosu kıdem: JS formülü aynı tutarları verir', $gel, $bek, 0.0);

    $ttG = [];
    foreach ($ttI['satirlar'] as $r) {
        $g = TT::girisGunu($ttCikis, $r['degerler']['ay']);
        $s = Ih::sure($g, $ttCikis);
        $ttG[] = ['giris' => $g->format('Y-m-d'), 'cikis' => $ttCikis->format('Y-m-d'), 'hizmet_ay' => (float) $s['aylar'], 'kalan_gun' => (float) $s['gun'],
            'brut_ucret' => $ttAsgari, 'ekler' => 0.0, 'kumulatif_matrah' => 0.0, 'hafta_elle_var' => 0.0, 'hafta_elle' => 0.0];
    }
    $near('tutar tablosu ihbar: JS formülü aynı tutarları verir', array_map(static fn ($c) => [$c['hafta'] ?? null, $c['brut'] ?? null], $ttJs('ihbar', $ttG) ?? []),
        array_map(static fn ($r) => [$r['degerler']['hafta'], $r['degerler']['brut']], $ttI['satirlar']), 0.0);

    $ttG = array_map(static fn ($r) => ['kira' => $r['degerler']['kira'], 'yil' => (float) substr($ttKS['kira'], 0, 4), 'ay' => (float) substr($ttKS['kira'], 5, 2),
        'yasal' => (float) $ttKS['oran'], 'karar_var' => 0.0, 'karar' => 0.0, 'baslangic_var' => 0.0, 'baslangic' => '2000-01-01'], $ttR['satirlar']);
    $near('tutar tablosu kira: JS formülü aynı tutarları verir', array_map(static fn ($c) => [$c['artis'] ?? null, $c['yeni'] ?? null], $ttJs('kiraartis', $ttG) ?? []),
        array_map(static fn ($r) => [$r['degerler']['artis'], $r['degerler']['yeni']], $ttR['satirlar']), 0.0);

    $ttG = array_map(static fn ($r) => ['aylik_brut' => $r['degerler']['brut'], 'zam_ay' => 0.0, 'zamli_brut' => 0.0, 'zam_girildi' => 0.0, 'puan' => $ttPuan]
        + Formulden::parametreler($ttPrm($r['degerler'])) + ['karsilastir' => 0.0, 'zam_tipi' => 'brut', 'zam_orani' => 0.0, 'zam_tutari' => 0.0], $ttM['satirlar']);
    $near('tutar tablosu maaş: JS formülü aynı netleri verir', array_map(static fn ($c) => [$c['aylar']['satirlar'][0]['net'] ?? null, $c['aylar']['satirlar'][11]['net'] ?? null, $c['toplam_net'] ?? null], $ttJs('maas', $ttG) ?? []),
        array_map(static fn ($r) => [$r['degerler']['ocak'], $r['degerler']['aralik'], $r['degerler']['yillik']], $ttM['satirlar']), 0.0);

    $ttG = array_map(static fn ($r) => ['hedef_net' => $r['degerler']['net'], 'puan' => $ttPuan] + Formulden::parametreler($ttPrm($r['degerler'])), $ttN['satirlar']);
    $near('tutar tablosu netten brüte: JS formülü aynı brütleri verir', array_map(static fn ($c) => [$c['aylar']['satirlar'][0]['brut'] ?? null, $c['aylar']['satirlar'][11]['brut'] ?? null, $c['toplam_brut'] ?? null], $ttJs('nettenbrute', $ttG) ?? []),
        array_map(static fn ($r) => [$r['degerler']['ocak'], $r['degerler']['aralik'], $r['degerler']['yillik']], $ttN['satirlar']), 0.0);
}

// ---------------------------------------------------------------- 4. işaretleme ve sayfa
$ttH = TT::bolumHtml('kidem-yil');
$eq('tutar tablosu: erişilebilir işaretleme', [
    str_contains($ttH, '<caption>'), substr_count($ttH, '<th scope="col"'), substr_count($ttH, '<th scope="row">'), str_contains($ttH, '<tr id="kidem-yil-5">'),
    str_contains($ttH, 'class="table-wrap" role="region" tabindex="0"'), str_contains($ttH, 'aria-labelledby="kidem-yil-tablosu-baslik"'), str_contains($ttH, '<script'),
], [true, 5, count(TT::KIDEM_YILLARI), true, true, true, false]);
$eq('tutar tablosu: bilinmeyen ad', (static function (): string {
    try {
        TT::tablo('yok');
        return '';
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
})(), 'Bilinmeyen tutar tablosu: yok');
$ttRw = RateWidgets::apply('<p>x</p>{{tablo:kidem-tavan-donem}}');
$eq('oran sayfası yer tutucusu: tavan dönemleri', [str_contains($ttRw, '<table class="tbl tbl-tutar">'), str_contains($ttRw, '{{'), str_contains($ttRw, 'tutar-tablosu-not')],
    [true, false, false]);

// Değer şeridi: modül başına bir satır, sayı içerir; tanımsız modülde yok
$ttSeritHata = [];
foreach (array_keys(DegerSeridi::MODUL) as $ttMod) {
    $m = DegerSeridi::metin($ttMod);
    if ($m === null || !preg_match('/\d/', $m) || str_contains($m, "\n") || mb_strlen($m) > 220) {
        $ttSeritHata[] = [$ttMod, $m];
    }
}
$eq('değer şeridi: her modülde tek satır, değerli', $ttSeritHata, []);
$eq('değer şeridi: kıdemde güncel tavan', str_contains((string) DegerSeridi::metin('kidem'), tl(Tax::severanceCeiling(TT::referansGunu())) . "\u{00a0}TL"), true);
$eq('değer şeridi: tanımsız modül', DegerSeridi::metin('kdv'), null);

// Araç sayfası: şerit + tablolar; gömmede ikisi de yok
$keepGetT = $_GET;
$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$ttRender = static function (string $slug, bool $embed): string {
    $_SERVER['REQUEST_URI'] = ($embed ? '/gom/' : '/araclar/') . $slug;
    set_error_handler(static fn () => true);
    ob_start();
    try {
        $c = new App\Controllers\ToolController();
        $embed ? $c->embed(new Request(), $slug) : $c->showBySlug(new Request(), $slug);
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        (new ReflectionProperty(App\Core\Embed::class, 'active'))->setValue(null, false);
    }
    return $html;
};
foreach (['kidem-tazminati-hesaplama' => ['kidem-yil-tablosu', 'kidem-tavan-donemleri'], 'ihbar-tazminati-hesaplama' => ['ihbar-tutar-tablosu'],
    'maas-hesaplama' => ['maas-net-tablosu'], 'netten-brute-maas-hesaplama' => ['netten-brute-tablosu'], 'kira-artis-orani-hesaplama' => ['kira-tutar-tablosu']] as $ttSlug => $ttIdler) {
    $ttSayfa = $ttRender($ttSlug, false);
    $ttGom = $ttRender($ttSlug, true);
    $ttVar = array_map(static fn (string $id): bool => str_contains($ttSayfa, 'id="' . $id . '"'), $ttIdler);
    $ttGomVar = array_map(static fn (string $id): bool => str_contains($ttGom, 'id="' . $id . '"'), $ttIdler);
    // Şerit formdan önce, tablolar formdan sonra ve makaleden önce
    $ttSira = strpos($ttSayfa, 'class="deger-seridi"') < strpos($ttSayfa, 'class="tool-form"')
        && strpos($ttSayfa, 'id="' . $ttIdler[0] . '"') > strpos($ttSayfa, 'class="tool-form"');
    $eq("araç sayfası {$ttSlug}: şerit ve tablolar (gömmede yok)", [$ttVar, $ttGomVar, $ttSira, str_contains($ttGom, 'deger-seridi')],
        [array_fill(0, count($ttIdler), true), array_fill(0, count($ttIdler), false), true, false]);
}
$_GET = $keepGetT;
