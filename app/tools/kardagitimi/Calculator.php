<?php
declare(strict_types=1);

namespace App\Tools\Kardagitimi;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Kâr dağıtımı ve temettü stopajı. İki bağımsız hesap:
 *
 * A) Şirket tarafı (TTK 519, 610; GVK 94/6-b-i; KVK 15/2, 30/3, 5/1-a):
 *    net kâr = ticari bilanço kârı − kurumlar vergisi (girilen ya da genel oranla tahmini);
 *    1. tertip yedek akçe = (net kâr − geçmiş yıl zararı) × %5, ödenmiş sermayenin %20'sine kadar (kalan sınırla);
 *    dağıtılabilir kâr = (net kâr − geçmiş yıl zararı) − 1. tertip;
 *    2. tertip yedek akçe = (brüt kâr payı − ödenmiş sermayenin %5'i) × %10 (TTK 519/2-c; birinci kâr payı aşan kısım);
 *    "tamamı" seçiminde brüt kâr payı, kâr payı + 2. tertip = dağıtılabilir kâr olacak şekilde çözülür;
 *    stopaj ortak türüne göre: gerçek kişi ve dar mükellef → dağıtım tarihindeki oran, tam mükellef kurum → %0.
 * B) Gerçek kişi ortak (GVK 22/3, 86/1-c, 103, 94/6-b-i):
 *    brüt kâr payının yarısı istisna; 86/1-c sınırı (ücret dışı tarifenin 2. dilimi) "vergiye tâbi gelir toplamına" uygulanır:
 *    kalan yarı + tevkif suretiyle vergilendirilmiş diğer menkul/gayrimenkul sermaye iratları (ör. stopajlı işyeri kirası; BRÜT,
 *    GİB kira rehberi Örnek 3) + beyana tabi diğer gelirler (serbest meslek, ticari kazanç vb.; safi; ücret hariç — GİB kira ve
 *    MSİ rehberleri). Sınır aşılırsa kâr payı (yarısı), bu iratlar ve diğer gelirler beyana girer, kesilen stopajların tamamı
 *    mahsup edilir (diğer gelirlerin kesintisiyle birlikte). Beyana giren irat gider yöntemine göre matraha eklenir: götürü
 *    (varsayılan; brüt × %85, GVK 74/4), girilen safi tutar (gerçek gider) ya da gider yok (menkul sermaye iradı, brüt).
 *    Sınır kontrolü her yöntemde brüt tutarla yapılır.
 *    Sınır aşılmazsa kâr payı ve tevkifatlı iratlar beyana girmez, stopaj nihai vergidir ve matrah 0'dır (diğer gelirlerin vergisi
 *    bu bölümde hesaplanmaz). Fark ödenecek ya da iade/mahsup alacağıdır.
 *
 * Aynı hesap ve aynı metinler views/index.php betiğinde birebir tekrarlanır.
 * Stopaj oranı dağıtım (nakden ya da hesaben ödeme) tarihine göre: 22.12.2021–21.12.2024 %10 (4936 s. CK), 22.12.2024'ten
 * itibaren `kardagitimi_stopaj_orani` parametresi (9286 s. CK: %15). 22.12.2021 öncesi dağıtımlar desteklenmez.
 */
final class Calculator
{
    /** GVK 22/3: tam mükellef kurumlardan elde edilen kâr paylarının istisna oranı (%). */
    public const ISTISNA = 50.0;
    /** GVK 74/4: gayrimenkul sermaye iradında götürü gider oranı (hasılatın %'si). */
    public const GOTURU = 15.0;
    /** B bölümü: stopajlı iratların beyana giriş yöntemi (götürü gider | girilen safi tutar | gider yok). */
    public const IRAT_GIDER = ['goturu', 'safi', 'yok'];
    /** TTK 519/1: 1. tertip oranı ve sınırı (ödenmiş sermayeye oran), TTK 519/2-c: birinci kâr payı ve 2. tertip oranı (%). */
    public const BIRINCI_TERTIP = 5.0;
    public const YEDEK_SINIRI = 20.0;
    public const ILK_TEMETTU = 5.0;
    public const IKINCI_TERTIP = 10.0;
    /** Desteklenen ilk dağıtım tarihi ve o tarihten 22.12.2024'e kadarki oran (4936 s. CK, RG 22.12.2021). */
    public const ILK_TARIH = '2021-12-22';
    public const ESKI_ORAN = 10.0;
    public const YENI_TARIH = '2024-12-22';
    /** B bölümü: desteklenen ilk gelir yılı ve yıl kaydı zorunlu anahtarlar (temel yıl hariç). */
    public const ILK_YIL = 2025;
    public const YIL_ANAHTARLARI = ['gv_tarife_diger'];
    /** Ortak satırı sayısı (form). */
    public const ORTAK_SAYISI = 4;
    public const TURLER = ['gercek', 'dar', 'kurum'];

    /** Görünüm betiğine (kd-params JSON) aktarılan sınıf sabitleri; JS bu değerleri kendisi yazmaz. */
    /**
     * Yasal oranların seçili dönemdeki değeri (Yıllık Parametreler; formüldeki param.* ile aynı). Sabitler kod varsayılanıdır.
     * @return array{istisna: float, goturu: float, birinci: float, sinir: float, ilk: float, ikinci: float}
     */
    public static function oranlar(): array
    {
        return [
            'istisna' => Tax::sayiParam('kar_payi_istisna_orani', self::ISTISNA),
            'goturu' => Tax::sayiParam('kira_goturu_gider_orani', self::GOTURU),
            'birinci' => Tax::sayiParam('ttk_birinci_tertip_orani', self::BIRINCI_TERTIP),
            'sinir' => Tax::sayiParam('ttk_yedek_akce_siniri', self::YEDEK_SINIRI),
            'ilk' => Tax::sayiParam('ttk_ilk_kar_payi_orani', self::ILK_TEMETTU),
            'ikinci' => Tax::sayiParam('ttk_ikinci_tertip_orani', self::IKINCI_TERTIP),
        ];
    }

    public static function sabitler(): array
    {
        $o = self::oranlar();
        return [
            'ISTISNA' => $o['istisna'],
            'GOTURU' => $o['goturu'],
            'IRAT_GIDER' => self::IRAT_GIDER,
            'BIRINCI' => $o['birinci'],
            'SINIR' => $o['sinir'],
            'ILK' => $o['ilk'],
            'IKINCI' => $o['ikinci'],
            'ILK_TARIH' => self::ILK_TARIH,
            'ESKI_ORAN' => self::ESKI_ORAN,
            'YENI_TARIH' => self::YENI_TARIH,
            'ORTAK' => self::ORTAK_SAYISI,
            'ALANLAR_A' => self::ALANLAR_A,
            'ALANLAR_B' => self::ALANLAR_B,
        ];
    }

    /** @return int[] B bölümünde seçilebilir gelir yılları (kirageliri aracıyla aynı kural). */
    public static function yillar(): array
    {
        $base = Tax::baseYear();
        $max = max(array_merge([$base], Tax::periods()));
        $out = [];
        for ($y = self::ILK_YIL; $y <= $max; $y++) {
            $ok = $y === $base;
            if (!$ok) {
                $ok = true;
                foreach (self::YIL_ANAHTARLARI as $k) {
                    if (!Tax::hasValueInYear($k, $y)) {
                        $ok = false;
                        break;
                    }
                }
            }
            if ($ok) {
                $out[] = $y;
            }
        }
        return $out ?: [$base];
    }

    /** Varsayılan gelir yılı: Ocak–Mart (beyan dönemi) bir önceki yıl, diğer aylarda içinde bulunulan yıl; listede yoksa en yakın. */
    public static function varsayilanYil(?\DateTimeImmutable $bugun = null): int
    {
        $bugun ??= new \DateTimeImmutable('today');
        $y = (int) $bugun->format('Y') - ((int) $bugun->format('n') <= 3 ? 1 : 0);
        $yillar = self::yillar();
        $pick = $yillar[0];
        foreach ($yillar as $v) {
            if ($v <= $y) {
                $pick = $v;
            }
        }
        return $pick;
    }

    /**
     * A bölümü parametreleri: tahmini kurumlar vergisi oranı, stopaj oranı dönemleri ve sunucu tarihi.
     * Dönemler: [başlangıç, oran] artan sırada; 22.12.2024 ve sonrası parametreden (yayındaki dönem yıllarının 1 Ocak'ı dahil).
     * @return array{kvOran: float, donemler: array<int, array{0:string,1:float}>, bugun: string}
     */
    public static function paramsA(?\DateTimeImmutable $bugun = null): array
    {
        $num = static fn (string $k, \DateTimeImmutable $at, string $def): float => (float) str_replace(',', '.', Tax::getAt($k, $at, $def));
        $donemler = [[self::ILK_TARIH, self::ESKI_ORAN], [self::YENI_TARIH, $num('kardagitimi_stopaj_orani', new \DateTimeImmutable(self::YENI_TARIH), '15')]];
        foreach (Tax::periods() as $y) {
            $from = sprintf('%04d-01-01', $y);
            if ($from > self::YENI_TARIH) {
                $donemler[] = [$from, $num('kardagitimi_stopaj_orani', new \DateTimeImmutable($from), '15')];
            }
        }
        return [
            'kvOran' => (float) str_replace(',', '.', Tax::get('kurumlarvergisi_genel_oran', '25')),
            'donemler' => $donemler,
            'bugun' => ($bugun ?? new \DateTimeImmutable('today'))->format('Y-m-d'),
        ];
    }

    /** Dağıtım tarihindeki stopaj oranı (YYYY-AA-GG); desteklenen ilk tarihten önceyse null. */
    public static function stopajOrani(string $tarih, array $donemler): ?float
    {
        $oran = null;
        foreach ($donemler as [$from, $r]) {
            if ($from <= $tarih) {
                $oran = (float) $r;
            }
        }
        return $oran;
    }

    /**
     * B bölümü: gelir yılının parametreleri (31 Aralık itibarıyla).
     * @return array{yil:int, tarife: array<int, array{0:?float,1:float}>, sinir: float, stopajOran: float, istisna: float}
     */
    public static function paramsB(int $yil): array
    {
        $at = new \DateTimeImmutable($yil . '-12-31');
        $t = json_decode(Tax::getAt('gv_tarife_diger', $at), true);
        if (!is_array($t) || $t === []) {
            $t = json_decode(Tax::DEFAULTS['gv_tarife_diger'], true);
        }
        $tarife = array_map(static fn ($r) => [$r[0] === null ? null : (float) $r[0], (float) $r[1]], $t);
        return [
            'yil' => $yil,
            'tarife' => $tarife,
            'sinir' => (float) ($tarife[1][0] ?? 0), // ücret dışı tarife 2. dilim üst sınırı (GVK 86/1-c)
            'stopajOran' => (float) str_replace(',', '.', Tax::getAt('kardagitimi_stopaj_orani', $at, '15')),
            'istisna' => self::oranlar()['istisna'],
        ];
    }

    /** Artan oranlı tarifeye göre vergi (Tax::incomeTax ile aynı algoritma; gelir yılının tarifesiyle). */
    public static function vergi(float $matrah, array $tarife): float
    {
        if ($matrah <= 0) {
            return 0.0;
        }
        $tax = 0.0;
        $prev = 0.0;
        foreach ($tarife as [$limit, $rate]) {
            $upper = $limit === null ? $matrah : min($matrah, $limit);
            if ($upper > $prev) {
                $tax += ($upper - $prev) * $rate / 100;
            }
            if ($limit === null || $matrah <= $limit) {
                break;
            }
            $prev = $limit;
        }
        return $tax;
    }

    /**
     * A) Şirket tarafı.
     * @param array{ticari:float, kvTahmini:bool, kv:float, gecmisZarar:float, sermaye:float, yedek:float, tamami:bool, tutar:float,
     *              oran:float, tarih:string, ortaklar: array<int, array{0:float,1:string}>} $g ortaklar: [[pay %, tür], ...]; boşsa tek gerçek kişi
     * @param array $p self::paramsA()
     * @return array<string, mixed>
     */
    public static function hesaplaA(array $g, array $p): array
    {
        // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/kardagitimi/formul.json, bölüm a); yoksa koddaki hesap.
        $f = self::formulA($g, $p);
        $o = self::oranlar(); // not metinleri de parametredeki oranlarla
        if ($f !== null) {
            [$kv, $net, $esas, $birinciHam, $birinci] = [$f['kv'], $f['net'], $f['esas'], $f['birinciHam'], $f['birinci']];
            $yedekSiniri = $g['sermaye'] * self::oranlar()['sinir'] / 100;     // yalnız not metni için
            $kalanSinir = max(0.0, $yedekSiniri - $g['yedek']);
            [$dagitilabilir, $ilkTemettu, $azami, $brut, $ikinci, $kalan, $asim] = [$f['dagitilabilir'], $f['ilkTemettu'], $f['azami'], $f['brut'], $f['ikinci'], $f['kalanHam'], $f['asim'] === 1.0];
            $varsayilan = $g['ortaklar'] === [];
            $ortaklar = $varsayilan ? [[100.0, 'gercek']] : $g['ortaklar'];
            $satirlar = [];
            foreach ($f['satirlar'] as $x) {
                $satirlar[] = ['no' => (int) $x['no'], 'pay' => $x['pay'], 'tur' => $x['tur'], 'oran' => $x['stopaj_orani'], 'brut' => $x['brut_pay'], 'stopaj' => $x['stopaj'], 'net' => $x['net_pay']];
            }
            $topStopaj = $f['stopaj'];
        } else {
            $kv = $g['kvTahmini'] ? max(0.0, $g['ticari']) * $p['kvOran'] / 100 : $g['kv'];
            $net = $g['ticari'] - $kv;
            $esas = max(0.0, $net - $g['gecmisZarar']);
            $o = self::oranlar();
            $yedekSiniri = $g['sermaye'] * $o['sinir'] / 100;
            $kalanSinir = max(0.0, $yedekSiniri - $g['yedek']);
            $birinciHam = $esas * $o['birinci'] / 100;
            $birinci = min($birinciHam, $kalanSinir);
            $dagitilabilir = $esas - $birinci;
            $ilkTemettu = $g['sermaye'] * $o['ilk'] / 100;
            $k = $o['ikinci'] / 100;
            $azami = $dagitilabilir <= $ilkTemettu ? $dagitilabilir : ($dagitilabilir + $k * $ilkTemettu) / (1 + $k);
            $brut = $g['tamami'] ? $azami : $g['tutar'];
            $ikinci = max(0.0, ($brut - $ilkTemettu) * $k);
            $kalan = $dagitilabilir - $brut - $ikinci;
            $asim = !$g['tamami'] && $kalan < -0.005;

            $varsayilan = $g['ortaklar'] === [];
            $ortaklar = $varsayilan ? [[100.0, 'gercek']] : $g['ortaklar'];
            $satirlar = [];
            $topStopaj = 0.0;
            foreach ($ortaklar as $i => [$pay, $tur]) {
                $oran = $tur === 'kurum' ? 0.0 : $g['oran'];
                $b = $brut * $pay / 100;
                $s = $b * $oran / 100;
                $satirlar[] = ['no' => $varsayilan ? 0 : $i + 1, 'pay' => $pay, 'tur' => $tur, 'oran' => $oran, 'brut' => $b, 'stopaj' => $s, 'net' => $b - $s];
                $topStopaj += $s;
            }
        }

        $tl = static fn (float $n): string => Num::tl($n) . ' TL';
        $pct = static fn (float $n): string => '%' . Num::format($n);
        $turler = array_column($ortaklar, 1);
        $notlar = [];
        if ($g['kvTahmini']) {
            $notlar[] = 'Kurumlar vergisi ticari bilanço kârı üzerinden ' . $pct($p['kvOran']) . ' oranıyla tahmin edildi. Kanunen kabul edilmeyen giderler, istisnalar ve geçmiş yıl zararları matrahı değiştirir; kesin tutarı kurumlar vergisi hesabından alın.';
        }
        if ($net - $g['gecmisZarar'] <= 0) {
            $notlar[] = 'Vergi sonrası kâr geçmiş yıl zararlarını karşılamadığı için dağıtılabilir kâr yoktur.';
        } elseif ($birinci < $birinciHam) {
            $notlar[] = $kalanSinir > 0
                ? '1. tertip yedek akçe, ödenmiş sermayenin %' . Num::format($o['sinir']) . '\'si olan ' . $tl($yedekSiniri) . ' sınırına kadar kalan ' . $tl($kalanSinir) . ' ile sınırlandı.'
                : 'Mevcut 1. tertip yedek akçe ödenmiş sermayenin %' . Num::format($o['sinir']) . '\'sine (' . $tl($yedekSiniri) . ') ulaştığı için bu yıl 1. tertip yedek akçe ayrılmaz.';
        }
        if ($brut > 0 && $brut <= $ilkTemettu) {
            $notlar[] = 'Brüt kâr payı ödenmiş sermayenin %' . Num::format($o['ilk']) . '\'ini (' . $tl($ilkTemettu) . ') aşmadığı için 2. tertip yedek akçe ayrılmaz.';
        }
        if ($varsayilan) {
            $notlar[] = 'Ortak payı girilmediği için kâr payının tamamı gerçek kişi ortağa dağıtılmış kabul edildi.';
        }
        if ($g['tarih'] < self::YENI_TARIH) {
            $notlar[] = 'Dağıtım tarihi (' . self::tarihTr($g['tarih']) . ') 22.12.2024 öncesinde olduğu için stopaj oranı ' . $pct($g['oran']) . ' uygulandı (4936 sayılı Cumhurbaşkanı Kararı).';
        }
        if (in_array('dar', $turler, true)) {
            $notlar[] = 'Dar mükellef ortakta çifte vergilendirmeyi önleme anlaşmasındaki oran daha düşükse, mukimlik belgesi ibraz edilmesi koşuluyla anlaşma oranı uygulanır.';
        }
        if (in_array('kurum', $turler, true)) {
            $notlar[] = 'Tam mükellef kurum ortağa dağıtılan kâr payından stopaj yapılmaz; kurum bu kazancı iştirak kazancı istisnasıyla kurumlar vergisinden müstesna tutar (KVK md. 5/1-a).';
        }
        if (!$g['tamami'] && !$asim && $kalan > 0.005) {
            $notlar[] = 'Dağıtılmayan ' . $tl($kalan) . ' olağanüstü yedek akçe ya da geçmiş yıl kârı olarak şirkette kalır.';
        }

        return [
            'kv' => $kv,
            'net' => $net,
            'gecmisZarar' => $g['gecmisZarar'],
            'esas' => $esas,
            'birinci' => $birinci,
            'dagitilabilir' => $dagitilabilir,
            'ilkTemettu' => $ilkTemettu,
            'azami' => $azami,
            'brut' => $brut,
            'ikinci' => $ikinci,
            'kalan' => max(0.0, $kalan),
            'asim' => $asim,
            'oran' => $g['oran'],
            'satirlar' => $satirlar,
            'stopaj' => $topStopaj,
            'netKarPayi' => $brut - $topStopaj,
            'notlar' => $notlar,
        ];
    }

    /**
     * B) Gerçek kişi ortağın beyanı.
     * @param array{brut:float, stopaj:?float, irat?:float, iratStopaj?:float, iratGider?:string, iratSafi?:float, diger:float, digerKesinti:float} $g
     *        stopaj null → brüt × oran; irat: stopajı kesilmiş diğer MSİ/GMSİ (brüt); iratGider: goturu (varsayılan) | safi | yok;
     *        iratSafi: safi yönteminde beyana girecek tutar; diger: beyana tabi diğer gelirler (ücret hariç, safi)
     * @param array $p self::paramsB()
     * @return array<string, mixed>
     */
    public static function hesaplaB(array $g, array $p): array
    {
        // Yayındaki formül (bölüm b); yoksa koddaki hesap.
        $f = self::formulB($g, $p);
        if ($f !== null) {
            [$brut, $irat] = [$g['brut'], (float) ($g['irat'] ?? 0.0)];
            [$iratStopaj, $istisna, $tabi, $stopaj, $iratSafi, $kontrol] = [$f['ortakIratStopaj'], $f['ortakIstisna'], $f['ortakTabi'], $f['ortakStopaj'],
                $f['ortakIratSafi'], $f['ortakKontrol']];
            $iratGider = in_array($g['iratGider'] ?? '', self::IRAT_GIDER, true) ? $g['iratGider'] : 'goturu';
            [$beyan, $beyanKarPayi, $beyanIrat, $beyanDiger, $matrah, $hesaplanan] = [$f['ortakBeyan'] === 1.0, $f['ortakBeyanKarPayi'], $f['ortakBeyanIrat'],
                $f['ortakBeyanDiger'], $f['ortakMatrah'], $f['ortakHesaplanan']];
            [$mahsupStopaj, $mahsup, $odenecek, $alacak] = [$f['ortakMahsupStopaj'], $f['ortakMahsup'], $f['ortakOdenecek'], $f['ortakAlacak']];
        } else {
            $brut = $g['brut'];
            $irat = (float) ($g['irat'] ?? 0.0);
            $iratStopaj = $irat > 0 ? (float) ($g['iratStopaj'] ?? 0.0) : 0.0;
            $istisna = $brut * $p['istisna'] / 100;
            $tabi = $brut - $istisna;
            $stopaj = $g['stopaj'] ?? $brut * $p['stopajOran'] / 100;
            $iratGider = in_array($g['iratGider'] ?? '', self::IRAT_GIDER, true) ? $g['iratGider'] : 'goturu';
            $iratSafi = match ($iratGider) {
                'goturu' => $irat * (100 - self::oranlar()['goturu']) / 100,
                'safi' => min($irat, max(0.0, (float) ($g['iratSafi'] ?? 0.0))),
                default => $irat,
            };
            // GVK 86/1-c: sınır "vergiye tâbi gelir toplamına" uygulanır: kâr payının kalan yarısı + tevkifatlı iratlar (brüt) +
            // beyana tabi diğer gelirler (ücret hariç). İrat sınır kontrolünde brüt tutarla yer alır (GİB kira rehberi Örnek 3).
            $kontrol = $tabi + $irat + $g['diger'];
            $beyan = $kontrol > $p['sinir'];
            $beyanKarPayi = $beyan ? $tabi : 0.0;
            $beyanIrat = $beyan ? $iratSafi : 0.0;
            $beyanDiger = $beyan ? $g['diger'] : 0.0;
            $matrah = $beyanKarPayi + $beyanIrat + $beyanDiger;
            $hesaplanan = self::vergi($matrah, $p['tarife']);
            $mahsupStopaj = $beyan ? $stopaj + $iratStopaj : 0.0;
            $mahsup = $mahsupStopaj + ($beyanDiger > 0 ? $g['digerKesinti'] : 0.0);
            $fark = $hesaplanan - $mahsup;
            $odenecek = max(0.0, $fark);
            $alacak = max(0.0, -$fark);
        }

        $tl = static fn (float $n): string => Num::tl($n) . ' TL';
        $y = (string) $p['yil'];
        $ekler = array_values(array_filter([$irat > 0 ? 'stopajı kesilmiş diğer iratların' : '', $g['diger'] > 0 ? 'beyana tabi diğer gelirlerin' : '']));
        $parca = 'Kâr payının istisna sonrası kalan ' . $tl($tabi) . ' tutarı'
            . ($ekler ? ' ile ' . implode(' ve ', $ekler) . ' toplamı (' . $tl($kontrol) . ')' : '');
        $sinir = ' ' . $y . ' beyan sınırı olan ' . $tl($p['sinir']) . ' tutarını';
        $notlar = [];
        $notlar[] = $beyan
            ? $parca . $sinir . ' aştığı için ' . ($irat > 0
                ? 'kâr payı ve bu iratlar beyan edilir; kesilen stopajların tamamı (' . $tl($mahsupStopaj) . ') hesaplanan vergiden mahsup edilir.'
                : 'beyan edilir; kesilen stopajın tamamı (' . $tl($stopaj) . ') hesaplanan vergiden mahsup edilir.')
            : $parca . $sinir . ' aşmadığı için ' . ($irat > 0
                ? 'kâr payı ve bu iratlar beyan edilmez; kesilen stopajlar nihai vergidir.'
                : 'kâr payı beyan edilmez; kesilen ' . $tl($stopaj) . ' stopaj nihai vergidir.');
        if ($alacak > 0) {
            $notlar[] = 'Mahsup edilecek stopaj hesaplanan vergiyi ' . $tl($alacak) . ' aşıyor. Bu tutarın iadesi ya da diğer vergi borçlarına mahsubu vergi dairesine başvuruya ve iade usulüne bağlıdır; başvurmadan önce güncel GİB düzenlemesini ve istenen belgeleri kontrol edin.';
        }
        if ($g['diger'] > 0) {
            $notlar[] = $beyan
                ? 'Beyana tabi diğer gelirler (serbest meslek, ticari kazanç vb.; ücret hariç) beyan sınırının hesabına katıldı (GVK md. 86/1-c: vergiye tâbi gelir toplamı) ve matraha eklendi; vergi toplam matrah üzerinden hesaplandı.'
                : 'Beyana tabi diğer gelirler (serbest meslek, ticari kazanç vb.; ücret hariç) beyan sınırının hesabına katıldı; toplam sınırı aşmadığı için kâr payı beyannameye dahil edilmez (GVK md. 86/1-c). Diğer gelirlerin vergisi bu bölümde hesaplanmadı.';
        }
        if ($beyan && $irat > 0) {
            $notlar[] = match ($iratGider) {
                'goturu' => 'Beyana giren kira gelirinden %' . Num::format(self::oranlar()['goturu']) . ' götürü gider düşüldü (GVK md. 74): brüt ' . $tl($irat) . ', matraha giren ' . $tl($iratSafi) . '. Sınır kontrolünde brüt tutar kullanıldı. İrat menkul sermaye iradıysa "Gider yok" seçeneğini kullanın.',
                'safi' => 'Beyana giren iratlar girilen safi tutarla (' . $tl($iratSafi) . ') matraha eklendi; sınır kontrolünde brüt tutar (' . $tl($irat) . ') kullanıldı.',
                default => 'İratlar gider düşülmeden brüt tutarıyla (' . $tl($irat) . ') matraha eklendi.',
            };
        }
        $mesaj = $beyan
            ? 'Beyan gerekir: ' . $y . ' yılında elde ettiğiniz kâr payını' . ($irat > 0 ? ' ve stopajlı diğer iratları' : '') . ' ' . ($p['yil'] + 1) . ' yılı Mart ayında yıllık gelir vergisi beyannamesiyle beyan etmeniz gerekir.'
            : 'Kâr payı için beyan gerekmez: ' . $y . ' yılında elde ettiğiniz kâr payı beyan sınırının altında kalıyor.';

        return [
            'brut' => $brut,
            'istisna' => $istisna,
            'tabi' => $tabi,
            'stopaj' => $stopaj,
            'netKarPayi' => $brut - $stopaj,
            'irat' => $irat,
            'iratStopaj' => $iratStopaj,
            'iratGider' => $iratGider,
            'iratSafi' => $iratSafi,
            'kontrol' => $kontrol,
            'beyan' => $beyan,
            'beyanKarPayi' => $beyanKarPayi,
            'beyanIrat' => $beyanIrat,
            'diger' => $g['diger'],
            'beyanDiger' => $beyanDiger,
            'matrah' => $matrah,
            'hesaplanan' => $hesaplanan,
            'mahsup' => $mahsup,
            'odenecek' => $odenecek,
            'alacak' => $alacak,
            'mesaj' => $mesaj,
            'notlar' => $notlar,
        ];
    }

    /** Formül çıktıları (app/tools/kardagitimi/formul.json): A bölümü sayıları ve B bölümü (ortak…) sayıları. */
    private const CIKTILAR_A = ['kv', 'net', 'esas', 'birinci', 'dagitilabilir', 'ilkTemettu', 'azami', 'brut', 'ikinci', 'asim', 'stopaj', 'kalanHam', 'birinciHam'];
    private const CIKTILAR_B = ['ortakIstisna', 'ortakTabi', 'ortakStopaj', 'ortakIratStopaj', 'ortakIratSafi', 'ortakKontrol', 'ortakBeyan', 'ortakBeyanKarPayi',
        'ortakBeyanIrat', 'ortakBeyanDiger', 'ortakMatrah', 'ortakHesaplanan', 'ortakMahsup', 'ortakOdenecek', 'ortakAlacak', 'ortakMahsupStopaj'];
    private const ORTAK_SUTUNLARI = ['no', 'pay', 'stopaj_orani', 'brut_pay', 'stopaj', 'net_pay'];

    /** Bölüm a ve b girdilerinin boş (0) değerleri; formül çağrısında yalnız seçilen bölüm doldurulur. */
    private static function bosGirdi(string $bolum): array
    {
        return ['bolum' => $bolum, 'ticari' => 0.0, 'kv_tahmini' => 0.0, 'kv' => 0.0, 'gecmis_zarar' => 0.0, 'sermaye' => 0.0, 'yedek' => 0.0, 'tamami' => 0.0,
            'tutar' => 0.0, 'oran' => 0.0, 'kv_oran' => 0.0, 'ortaklar' => [], 'b_brut' => 0.0, 'b_stopaj_girildi' => 0.0, 'b_stopaj' => 0.0, 'b_irat' => 0.0,
            'b_irat_stopaj' => 0.0, 'b_irat_gider' => 'goturu', 'b_irat_safi' => 0.0, 'b_diger' => 0.0, 'b_diger_kesinti' => 0.0, 'b_stopaj_orani' => 0.0,
            'b_sinir' => 0.0, 'b_tarife' => []];
    }

    /** A bölümü formül girdileri (hesaplaA girdisi + parametreler). */
    public static function formulGirdisiA(array $g, array $p): array
    {
        return [
            'ticari' => (float) $g['ticari'], 'kv_tahmini' => $g['kvTahmini'] ? 1.0 : 0.0, 'kv' => (float) $g['kv'], 'gecmis_zarar' => (float) $g['gecmisZarar'],
            'sermaye' => (float) $g['sermaye'], 'yedek' => (float) $g['yedek'], 'tamami' => $g['tamami'] ? 1.0 : 0.0, 'tutar' => (float) $g['tutar'],
            'oran' => (float) $g['oran'], 'kv_oran' => (float) $p['kvOran'],
            'ortaklar' => array_map(static fn (array $o): array => ['pay' => (float) $o[0], 'tur' => (string) $o[1]], array_values($g['ortaklar'])),
        ] + self::bosGirdi('a');
    }

    /** B bölümü formül girdileri (hesaplaB girdisi + gelir yılının parametreleri). */
    public static function formulGirdisiB(array $g, array $p): array
    {
        return [
            'b_brut' => (float) $g['brut'], 'b_stopaj_girildi' => ($g['stopaj'] ?? null) === null ? 0.0 : 1.0, 'b_stopaj' => (float) ($g['stopaj'] ?? 0.0),
            'b_irat' => (float) ($g['irat'] ?? 0.0), 'b_irat_stopaj' => (float) ($g['iratStopaj'] ?? 0.0),
            'b_irat_gider' => in_array($g['iratGider'] ?? '', self::IRAT_GIDER, true) ? $g['iratGider'] : 'goturu', 'b_irat_safi' => (float) ($g['iratSafi'] ?? 0.0),
            'b_diger' => (float) $g['diger'], 'b_diger_kesinti' => (float) $g['digerKesinti'], 'b_stopaj_orani' => (float) $p['stopajOran'], 'b_sinir' => (float) $p['sinir'],
            'b_tarife' => array_map(static fn (array $r): array => ['ust' => $r[0] === null ? null : (float) $r[0], 'oran' => (float) $r[1]], array_values($p['tarife'])),
        ] + self::bosGirdi('b');
    }

    /** A bölümü yayındaki formülle; formül yoksa/bozuksa null. @return array<string, mixed>|null */
    private static function formulA(array $g, array $p): ?array
    {
        $girdi = self::formulGirdisiA($g, $p);
        foreach ($girdi['ortaklar'] as $o) {
            if (!is_finite($o['pay']) || abs($o['pay']) > 1e15) {
                return null;
            }
        }
        $c = Arac::calistir('kardagitimi', $girdi);
        if ($c === null) {
            return null;
        }
        $tamam = ($c['ortaklar'] ?? null) instanceof Plan && count($c['ortaklar']->satirlar) === max(1, count($g['ortaklar']));
        foreach (self::CIKTILAR_A as $k) {
            $tamam = $tamam && is_float($c[$k] ?? null);
        }
        foreach ($tamam ? $c['ortaklar']->satirlar : [] as $x) {
            foreach (self::ORTAK_SUTUNLARI as $k) {
                $tamam = $tamam && is_float($x[$k] ?? null);
            }
            $tamam = $tamam && is_string($x['tur'] ?? null);
        }
        if (!$tamam) {
            Logger::error('Formül beklenen çıktıları vermedi; koddaki hesap kullanılıyor.', ['arac' => 'kardagitimi', 'bolum' => 'a']);
            return null;
        }
        return ['satirlar' => $c['ortaklar']->satirlar] + array_intersect_key($c, array_flip(self::CIKTILAR_A));
    }

    /** B bölümü yayındaki formülle; formül yoksa/bozuksa ya da istisna oranı yasal oran değilse null. @return array<string, float>|null */
    private static function formulB(array $g, array $p): ?array
    {
        if ((float) ($p['istisna'] ?? self::oranlar()['istisna']) !== self::oranlar()['istisna']) {
            return null; // formülde istisna oranı yasal sabit (adım istisna_orani)
        }
        return Arac::sayilar('kardagitimi', self::formulGirdisiB($g, $p), self::CIKTILAR_B);
    }

    /** "2026-11-23" → "23.11.2026" */
    public static function tarihTr(string $iso): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $m) ? $m[3] . '.' . $m[2] . '.' . $m[1] : $iso;
    }

    /** A bölümü tutar alanları (tool.php ve görünüm betiğiyle aynı sıra). */
    public const ALANLAR_A = ['ticari', 'kv', 'gecmis_zarar', 'sermaye', 'yedek', 'dagitim_tutar'];
    /** B bölümü tutar alanları. */
    public const ALANLAR_B = ['b_brut', 'b_stopaj', 'b_irat', 'b_irat_stopaj', 'b_irat_safi', 'b_diger', 'b_diger_kesinti'];

    /** @return array{sonuc: null, hata: string, hataAlan: string[]} */
    private static function hata(string $m, array $alan): array
    {
        return ['sonuc' => null, 'hata' => $m, 'hataAlan' => array_values($alan)];
    }

    /**
     * Ortak tutar doğrulaması (biçim, negatif, üst sınır).
     * @param array<string, ?float> $n
     */
    private static function tutarHatasi(array $n): ?array
    {
        $bad = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
        if ($bad) {
            return self::hata('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.000.000,00).', $bad);
        }
        $neg = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x < 0));
        if ($neg) {
            return self::hata('Tutarlar negatif olamaz.', $neg);
        }
        $big = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x > 1e12));
        if ($big) {
            return self::hata('Tutar en fazla 1.000.000.000.000 TL olabilir.', $big);
        }
        return null;
    }

    /**
     * A bölümü form girdileri (görünüm betiğiyle aynı sıra ve aynı hata metinleri).
     * @param array<string, string> $in
     * @return array{sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function formA(array $in, array $p): array
    {
        $n = [];
        foreach (self::ALANLAR_A as $k) {
            $n[$k] = Num::parse($in[$k] ?? '');
        }
        for ($i = 1; $i <= self::ORTAK_SAYISI; $i++) {
            $n['pay' . $i] = Num::parse($in['pay' . $i] ?? '');
        }
        if ($h = self::tutarHatasi($n)) {
            return $h;
        }
        $tahmini = ($in['kv_yontem'] ?? 'tahmini') !== 'girilen';
        $tamami = ($in['dagitim'] ?? 'tamami') !== 'tutar';
        if (!(($n['ticari'] ?? 0.0) > 0)) {
            return self::hata('Ticari bilanço kârını girin (0\'dan büyük olmalı). Zarar eden şirket kâr dağıtamaz.', ['ticari']);
        }
        if (!$tahmini && $n['kv'] === null) {
            return self::hata('Kurumlar vergisi tutarını girin ya da tahmini hesap seçeneğini işaretleyin.', ['kv']);
        }
        if (!(($n['sermaye'] ?? 0.0) > 0)) {
            return self::hata('Ödenmiş sermayeyi girin (0\'dan büyük olmalı).', ['sermaye']);
        }
        if (!$tamami && !(($n['dagitim_tutar'] ?? 0.0) > 0)) {
            return self::hata('Dağıtılacak brüt kâr payını girin (0\'dan büyük olmalı).', ['dagitim_tutar']);
        }
        $tarih = trim((string) ($in['tarih'] ?? ''));
        if ($tarih === '') {
            $tarih = $p['bugun'];
        } elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tarih, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return self::hata('Geçerli bir dağıtım tarihi girin.', ['tarih']);
        }
        $oran = self::stopajOrani($tarih, $p['donemler']);
        if ($oran === null) {
            return self::hata('Araç 22.12.2021 ve sonrasında yapılan dağıtımları hesaplar.', ['tarih']);
        }
        $ortaklar = [];
        $payAlan = [];
        $payHatali = [];
        for ($i = 1; $i <= self::ORTAK_SAYISI; $i++) {
            $pay = $n['pay' . $i];
            if ($pay === null) {
                continue;
            }
            $payAlan[] = 'pay' . $i;
            if (!($pay > 0) || $pay > 100) {
                $payHatali[] = 'pay' . $i;
            }
            $tur = in_array($in['tur' . $i] ?? '', self::TURLER, true) ? $in['tur' . $i] : 'gercek';
            $ortaklar[] = [$pay, $tur];
        }
        if ($payHatali) {
            return self::hata('Ortak payı 0\'dan büyük ve en fazla %100 olmalı.', $payHatali);
        }
        $toplam = array_sum(array_column($ortaklar, 0));
        if ($ortaklar && abs($toplam - 100) > 0.01) {
            return self::hata('Ortak payları toplamı %100 olmalı (şu an %' . Num::format($toplam) . ').', $payAlan);
        }
        try {
            $sonuc = self::hesaplaA([
                'ticari' => $n['ticari'],
                'kvTahmini' => $tahmini,
                'kv' => $n['kv'] ?? 0.0,
                'gecmisZarar' => $n['gecmis_zarar'] ?? 0.0,
                'sermaye' => $n['sermaye'],
                'yedek' => $n['yedek'] ?? 0.0,
                'tamami' => $tamami,
                'tutar' => $n['dagitim_tutar'] ?? 0.0,
                'oran' => $oran,
                'tarih' => $tarih,
                'ortaklar' => $ortaklar,
            ], $p);
        } catch (\App\Core\Formul\DogrulamaHatasi $e) {   // yayındaki formülün doğrulaması (alan: formülün "alan" anahtarı)
            return self::hata($e->getMessage(), $e->alan !== null ? explode(',', $e->alan) : []);
        }
        if ($sonuc['asim']) {
            return self::hata('Brüt kâr payı ile 2. tertip yedek akçenin toplamı dağıtılabilir kârı aşıyor; en fazla ' . Num::tl($sonuc['azami']) . ' TL brüt kâr payı dağıtılabilir.', ['dagitim_tutar']);
        }
        return ['sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
    }

    /**
     * B bölümü form girdileri.
     * @param array<string, string> $in
     * @return array{sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function formB(array $in, array $p): array
    {
        $n = [];
        foreach (self::ALANLAR_B as $k) {
            $n[$k] = Num::parse($in[$k] ?? '');
        }
        if ($h = self::tutarHatasi($n)) {
            return $h;
        }
        if (!(($n['b_brut'] ?? 0.0) > 0)) {
            return self::hata('Brüt kâr payını girin (0\'dan büyük olmalı).', ['b_brut']);
        }
        if ($n['b_stopaj'] !== null && $n['b_stopaj'] > $n['b_brut']) {
            return self::hata('Kesilen stopaj brüt kâr payından büyük olamaz.', ['b_stopaj']);
        }
        if (($n['b_irat_stopaj'] ?? 0.0) > 0 && !(($n['b_irat'] ?? 0.0) > 0)) {
            return self::hata('İratlardan kesilen stopaj yalnız stopajı kesilmiş irat tutarı girildiğinde mahsup edilir.', ['b_irat_stopaj']);
        }
        if ($n['b_irat_stopaj'] !== null && $n['b_irat'] !== null && $n['b_irat_stopaj'] > $n['b_irat']) {
            return self::hata('İratlardan kesilen stopaj irat tutarından büyük olamaz.', ['b_irat_stopaj']);
        }
        $iratGider = in_array($in['b_irat_gider'] ?? '', self::IRAT_GIDER, true) ? $in['b_irat_gider'] : 'goturu';
        if ($iratGider === 'safi' && ($n['b_irat'] ?? 0.0) > 0 && $n['b_irat_safi'] === null) {
            return self::hata('Gerçek gider yönteminde iradın beyana girecek safi tutarını girin.', ['b_irat_safi']);
        }
        if ($iratGider === 'safi' && $n['b_irat_safi'] !== null && $n['b_irat_safi'] > ($n['b_irat'] ?? 0.0)) {
            return self::hata('Safi tutar brüt irat tutarından büyük olamaz.', ['b_irat_safi']);
        }
        if (($n['b_diger_kesinti'] ?? 0.0) > 0 && !(($n['b_diger'] ?? 0.0) > 0)) {
            return self::hata('Diğer gelirlerden kesilen vergi yalnız diğer gelir girildiğinde mahsup edilir.', ['b_diger_kesinti']);
        }
        try {
            $sonuc = self::hesaplaB([
                'brut' => $n['b_brut'],
                'stopaj' => $n['b_stopaj'],
                'irat' => $n['b_irat'] ?? 0.0,
                'iratStopaj' => $n['b_irat_stopaj'] ?? 0.0,
                'iratGider' => $iratGider,
                'iratSafi' => $n['b_irat_safi'] ?? 0.0,
                'diger' => $n['b_diger'] ?? 0.0,
                'digerKesinti' => $n['b_diger_kesinti'] ?? 0.0,
            ], $p);
        } catch (\App\Core\Formul\DogrulamaHatasi $e) {   // yayındaki formülün doğrulaması (alan: formülün "alan" anahtarı)
            return self::hata($e->getMessage(), $e->alan !== null ? explode(',', $e->alan) : []);
        }
        return ['sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
    }
}
