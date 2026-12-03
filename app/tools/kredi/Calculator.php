<?php
declare(strict_types=1);

namespace App\Tools\Kredi;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Formul\Us;
use App\Core\Logger;
use App\Core\Num;

/**
 * Eşit taksitli (anüite) kredi hesabı ve ödeme planı.
 *
 * - Vergili aylık oran: i = r × (1 + (KKDF + BSMV) / 100); r aylık akdi faiz (ondalık). Bankaların taksit hesabında
 *   kullandığı yöntemdir: KKDF ve BSMV faiz tutarı üzerinden alındığı için faize eklenmiş gibi işler.
 * - Taksit = P × i / (1 − (1 + i)^−n) (i = 0 ise P / n); kuruşa yuvarlanır.
 * - Her ay: faiz = kalan × r, KKDF = faiz × KKDF oranı, BSMV = faiz × BSMV oranı (her biri kuruşa yuvarlanır);
 *   anapara = taksit − faiz − KKDF − BSMV; son taksitte kalan anaparanın tamamı ödenir (kuruş farkı son taksitte).
 * - Oranlar kredi türüne göre parametreden gelir: tüketici (ihtiyaç, taşıt) KKDF ve BSMV; konut (konut finansmanı,
 *   kullanıcı adına kayıtlı başka konut yoksa) vergisiz; ticari TL kredi KKDF ve BSMV; özel: kullanıcı girer.
 * - Tahsis ücreti (isteğe bağlı) peşin ödenen tutardır; toplam maliyete ve yıllık maliyet oranına BSMV dahil ödenen tutarla
 *   girer. Kullanıcı tutarı BSMV dahil (varsayılan; ödenen) ya da BSMV hariç (ücret) girer; oran tüketici kredisinde bsmv_tuketici
 *   (%15 — 98/11591 s. BKK eki md. 1/1-ğ, 7345 s. CK: tüketici kredisi kapsamında lehe alınan paraların tamamı), ticari ve özel türde kredi_tahsis_bsmv (%5).
 *   Konut kredisi: kullanıcının üzerine kayıtlı konutu yoksa (varsayılan) faiz ve tahsis ücreti dahil lehe alınan paralar BSMV'den müstesna
 *   (6802 md. 29/1-y; 6362 md. 57/2) → bsmv_konut (0); kayıtlı konutu varsa istisna yok, tüketici kredisi oranı bsmv_tuketici (%15) hem faize hem
 *   tahsis ücretine uygulanır. KKDF konut kredisinde her iki durumda kkdf_konut.
 *   Tüketici ve konut kredisinde azami tutar kredi anaparasının binde kredi_tahsis_binde'sidir ve sınıra BSMV dahil değildir
 *   (TCMB 2020/7 md. 10/1; Uygulama Talimatı md. 3/e): karşılaştırma BSMV hariç tutarla yapılır, aşılırsa uyarı verilir.
 * - Maliyet oranı: (P − tahsis) = Σ taksit_k / (1 + m)^k denklemini sağlayan aylık m (ikiye bölme yöntemi);
 *   yıllık bileşik = (1 + m)^12 − 1.
 * - Ödeme planı türü (kip, 02.12.2026; docs/arastirma/yeni-araclar/kip-kredi-esitanapara-balon.md):
 *   · anuite (varsayılan): yukarıdaki eşit taksit.
 *   · esit_anapara (azalan taksit): her ay anapara = tutar / vade (kuruşa; son ayda kalanın tamamı), taksit = anapara + faiz + KKDF + BSMV
 *     (kuruşa); vergiler yine faiz üzerinden. "taksit" çıktısı ilk taksittir (ilkTaksit), sonTaksit ayrıca verilir.
 *   · balon: vade boyunca eşit taksit, son taksite ek olarak balon tutarı B: taksit = (P − B / (1 + i)^n) × i / (1 − (1 + i)^−n)
 *     (i = 0 ise (P − B) / n); son ayda kalanın tamamı (≈ taksit + B). 0 ≤ B < P ve vade ≥ 2; B = 0 eşit taksitle aynıdır.
 *     Mevzuatta formül tanımı yoktur (piyasa uygulaması); tüketici kredisinde bankanın sunmayabileceği görünümde belirtilir.
 * Aynı hesap assets/js/tools/kredi.js'te birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar, ödeme planı (plan adımı), toplamlar ve maliyet oranı (genişletme planı +
 * kök_bul) onunla hesaplanır (ilk tanım app/tools/kredi/formul.json; KKDF/BSMV ve tahsis parametrelerini bu sınıf girdi olarak verir);
 * yoksa ya da formül hata verirse / sınır dışına çıkarsa aşağıdaki kod (yedek) çalışır. Üsler iki yolda da App\Core\Formul\Us::us.
 * maliyetOrani() kodda kalır (yedek hesap ve testler için).
 */
final class Calculator
{
    public const TURLER = ['tuketici' => 'İhtiyaç / taşıt (tüketici)', 'konut' => 'Konut kredisi', 'ticari' => 'Ticari (TL)', 'ozel' => 'Oranları ben gireceğim'];
    public const VARSAYILAN = ['kkdfTuketici' => 15.0, 'bsmvTuketici' => 15.0, 'kkdfTicari' => 0.0, 'bsmvTicari' => 5.0, 'tahsisBinde' => 5.0, 'kkdfKonut' => 0.0, 'bsmvKonut' => 0.0, 'tahsisBsmv' => 5.0];
    /** KKDF/BSMV ortak kredi parametreleridir (App\Core\Tax::kreditVergileri ile aynı anahtarlar; eski kredi_* anahtarları bunlara eşlenir). */
    public const ANAHTAR = ['kkdfTuketici' => 'kkdf_tuketici', 'bsmvTuketici' => 'bsmv_tuketici', 'kkdfTicari' => 'kkdf_ticari', 'bsmvTicari' => 'bsmv_ticari', 'tahsisBinde' => 'kredi_tahsis_binde', 'kkdfKonut' => 'kkdf_konut', 'bsmvKonut' => 'bsmv_konut', 'tahsisBsmv' => 'kredi_tahsis_bsmv'];
    public const AZAMI_VADE = 360;
    public const AZAMI_ORAN = 20.0;
    /** Tahsis ücreti girişi: BSMV dahil (ödenen tutar) ya da hariç (bankanın ücreti). */
    public const TAHSIS_GIRIS = ['dahil' => 'BSMV dahil', 'haric' => 'BSMV hariç'];
    /** Ödeme planı türü (kip): eşit taksit (anüite), eşit anaparalı (azalan taksit), balon ödemeli. */
    public const PLAN_TURLERI = ['anuite' => 'Eşit taksit', 'esit_anapara' => 'Eşit anapara', 'balon' => 'Balon ödemeli'];

    private const ALANLAR = [1 => 'tutar', 2 => 'oran', 3 => 'vade', 4 => 'kkdf', 5 => 'bsmv', 6 => 'tahsis', 7 => 'balon'];

    /** @return array<string, float> */
    public static function parametreler(callable $get): array
    {
        $out = [];
        foreach (self::ANAHTAR as $k => $key) {
            // "17.5" (nokta + en çok 2 hane) ondalık; "2.227" gibi değerler binlik ayırıcılı Türkçe sayı olarak okunur.
            $raw = trim((string) $get($key, (string) self::VARSAYILAN[$k]));
            $v = preg_match('/^\d+\.\d{1,2}$/', $raw) ? (float) $raw : Num::parse($raw);
            $out[$k] = $v !== null && is_finite($v) && $v >= 0 && $v <= 100 ? $v : self::VARSAYILAN[$k];
        }
        return $out;
    }

    /** Tahsis ücretine eklenen BSMV oranı (%): tüketici kredisinde bsmv_tuketici (98/11591 md. 1/1-ğ), diğerlerinde kredi_tahsis_bsmv. */
    public static function tahsisBsmvOrani(string $tur, array $p, bool $konutVar = false): float
    {
        return match ($tur) {
            'tuketici' => (float) $p['bsmvTuketici'],
            'konut' => (float) self::vergiler('konut', $p, $konutVar)[1], // faizle aynı: kayıtlı konut yoksa istisna (md. 29/1-y), varsa %15
            default => (float) ($p['tahsisBsmv'] ?? self::VARSAYILAN['tahsisBsmv']),
        };
    }

    /** Kredi türüne göre [KKDF, BSMV] oranları (%); özel türde null. Konutta $konutVar = kullanıcının üzerine kayıtlı konut var (istisna yok). */
    public static function vergiler(string $tur, array $p, bool $konutVar = false): ?array
    {
        return match ($tur) {
            'tuketici' => [$p['kkdfTuketici'], $p['bsmvTuketici']],
            'konut' => [$p['kkdfKonut'] ?? 0.0, $konutVar ? $p['bsmvTuketici'] : ($p['bsmvKonut'] ?? 0.0)],
            'ticari' => [$p['kkdfTicari'], $p['bsmvTicari']],
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $q tutar, oran, vade, tur, kkdf, bsmv, tahsis
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $p): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = ['tutar' => $s('tutar'), 'oran' => $s('oran'), 'vade' => $s('vade'), 'tur' => isset(self::TURLER[$s('tur')]) ? $s('tur') : 'tuketici',
            'kkdf' => $s('kkdf'), 'bsmv' => $s('bsmv'), 'tahsis' => $s('tahsis'),
            'tahsis_bsmv' => isset(self::TAHSIS_GIRIS[$s('tahsis_bsmv')]) ? $s('tahsis_bsmv') : 'dahil',
            'plan' => isset(self::PLAN_TURLERI[$s('plan')]) ? $s('plan') : 'anuite', 'balon' => $s('balon'),
            'konut_var' => $s('konut_var') === '1' ? '1' : ''];
        if ($in['tutar'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $v = preg_match('/^\d{1,4}$/', $in['vade']) ? (int) $in['vade'] : ($in['vade'] === '' ? null : -1);
        $konutVar = $in['tur'] === 'konut' && $in['konut_var'] === '1';
        $vg = self::vergiler($in['tur'], $p, $konutVar);
        try {
            $kk = $vg === null ? Num::parse($in['kkdf']) : $vg[0];
            $bs = $vg === null ? Num::parse($in['bsmv']) : $vg[1];
            $sonuc = self::plan(Num::parse($in['tutar']), Num::parse($in['oran']), $v, $kk, $bs, Num::parse($in['tahsis']), $in['tur'], $p['tahsisBinde'],
                $in['tahsis_bsmv'] === 'dahil', self::tahsisBsmvOrani($in['tur'], $p, $konutVar), $in['plan'], $in['plan'] === 'balon' ? Num::parse($in['balon']) : null);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'tutar'], 'dolu' => true];
        }
    }

    /** Boş, sonlu olmayan ya da dilin sayı sınırını (10¹⁸) aşan sayı formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(int|float|null $x): float
    {
        return $x !== null && is_finite((float) $x) && abs((float) $x) <= 1e18 ? (float) $x : -1.0;
    }

    /** Formülün sayısal çıktıları. */
    private const SAYILAR = ['vergiliOran', 'taksit', 'faiz', 'kkdfT', 'bsmvT', 'odeme', 'tahsis', 'tahsisNet', 'tahsisBsmvT', 'maliyet', 'ilkTaksit', 'sonTaksit'];

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa null). Doğrulama hatası InvalidArgumentException olarak, alan koduyla fırlar.
     * @return array<string, mixed>|null
     */
    private static function formul(?float $tutar, ?float $oran, ?int $vade, ?float $kkdf, ?float $bsmv, ?float $tahsis, string $tur, float $tahsisBinde, bool $tahsisBsmvDahil, float $tahsisBsmv, string $planTuru, ?float $balon): ?array
    {
        if ($planTuru !== 'anuite' && !self::formulKipli()) {
            return null; // yayındaki sürüm plan türü kipinden önceki tanım: eşit anapara / balon koddaki hesapla (yanlış sonuç vermesin)
        }
        try {
            $c = Arac::calistir('kredi', ['tutar' => self::sn($tutar), 'oran' => self::sn($oran), 'vade' => self::sn($vade), 'kkdf' => self::sn($kkdf), 'bsmv' => self::sn($bsmv),
                'tahsis' => $tahsis === null ? 0.0 : self::sn($tahsis), 'tahsis_bos' => $tahsis === null ? 1.0 : 0.0, 'tur' => $tur, 'tahsis_dahil' => $tahsisBsmvDahil ? 1.0 : 0.0,
                'tahsis_binde' => $tahsisBinde, 'tahsis_bsmv' => $tahsisBsmv, 'plan_turu' => $planTuru, 'balon_tutari' => $planTuru === 'balon' ? self::sn($balon) : 0.0]);
        } catch (DogrulamaHatasi $e) {
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod === false ? 1 : $kod);
        }
        if ($c === null) {
            return null;
        }
        $ok = ($c['rows'] ?? null) instanceof Plan && is_bool($c['tahsisAsim'] ?? null) && ($c['tahsisSinir'] === null || is_float($c['tahsisSinir']))
            && ($c['aylikMaliyet'] === null || is_float($c['aylikMaliyet'])) && ($c['yillikMaliyet'] === null || is_float($c['yillikMaliyet']));
        foreach (self::SAYILAR as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        if ($ok) {
            foreach ($c['rows']->satirlar as $r) {
                $x = ['no' => $r['no'] ?? null, 'taksit' => $r['taksit_tutari'] ?? null, 'faiz' => $r['faiz'] ?? null, 'kkdf' => $r['kkdf_tutari'] ?? null,
                    'bsmv' => $r['bsmv_tutari'] ?? null, 'anapara' => $r['anapara'] ?? null, 'kalan' => $r['kalan_gosterim'] ?? null];
                if (count(array_filter($x, 'is_float')) !== 7) {
                    $ok = false;
                    break;
                }
                $x['no'] = (int) $x['no'];
                $rows[] = $x;
            }
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'kredi']);
            return null;
        }
        $c['rows'] = $rows;
        return $c;
    }

    /** Yayındaki formül plan türü girdisini (kip, 02.12.2026) tanıyor mu? Eski sürüm yayındaysa kip istekleri koddaki hesaba gider. */
    public static function formulKipli(): bool
    {
        $d = Arac::derli('kredi');
        return $d !== null && in_array('plan_turu', array_column($d['girdiler'], 'ad'), true);
    }

    /**
     * @return array{tutar:float, oran:float, vade:int, kkdf:float, bsmv:float, tur:string, vergiliOran:float, taksit:float,
     *   rows:array, faiz:float, kkdfT:float, bsmvT:float, odeme:float, tahsis:float, tahsisNet:float, tahsisBsmvT:float, tahsisSinir:?float, tahsisAsim:bool,
     *   maliyet:float, aylikMaliyet:?float, yillikMaliyet:?float}
     */
    public static function plan(?float $tutar, ?float $oran, ?int $vade, ?float $kkdf, ?float $bsmv, ?float $tahsis, string $tur, float $tahsisBinde, bool $tahsisBsmvDahil = true, float $tahsisBsmv = 5.0,
        string $planTuru = 'anuite', ?float $balon = null): array
    {
        $planTuru = isset(self::PLAN_TURLERI[$planTuru]) ? $planTuru : 'anuite';
        $r = self::planHesapla($tutar, $oran, $vade, $kkdf, $bsmv, $tahsis, $tur, $tahsisBinde, $tahsisBsmvDahil, $tahsisBsmv, $planTuru, $balon);
        if ($planTuru === 'anuite') {
            return $r;
        }
        // Kip bilgisi: aynı kredinin eşit taksitli planıyla karşılaştırma (eşit taksitli plan da aynı yoldan — formül ya da yedek kod)
        $a = self::planHesapla($tutar, $oran, $vade, $kkdf, $bsmv, $tahsis, $tur, $tahsisBinde, $tahsisBsmvDahil, $tahsisBsmv, 'anuite', null);
        $r['anuiteTaksit'] = $a['taksit'];
        $r['anuiteOdeme'] = $a['odeme'];
        $r['taksitFarki'] = Num::round2($a['taksit'] - $r['taksit']);
        $r['odemeFarki'] = Num::round2($r['odeme'] - $a['odeme']);
        return $r;
    }

    /** @return array<string, mixed> plan() çıktısı (karşılaştırma alanları hariç) */
    private static function planHesapla(?float $tutar, ?float $oran, ?int $vade, ?float $kkdf, ?float $bsmv, ?float $tahsis, string $tur, float $tahsisBinde, bool $tahsisBsmvDahil, float $tahsisBsmv,
        string $planTuru, ?float $balon): array
    {
        $f = self::formul($tutar, $oran, $vade, $kkdf, $bsmv, $tahsis, $tur, $tahsisBinde, $tahsisBsmvDahil, $tahsisBsmv, $planTuru, $balon);
        if ($f !== null) {
            return [
                'tutar' => $tutar, 'oran' => $oran, 'vade' => $vade, 'kkdf' => $kkdf, 'bsmv' => $bsmv, 'tur' => isset(self::TURLER[$tur]) ? $tur : 'ozel',
                'planTuru' => $planTuru, 'balon' => $planTuru === 'balon' ? $balon : null, 'ilkTaksit' => $f['ilkTaksit'], 'sonTaksit' => $f['sonTaksit'],
                'vergiliOran' => $f['vergiliOran'], 'taksit' => $f['taksit'], 'rows' => $f['rows'],
                'faiz' => $f['faiz'], 'kkdfT' => $f['kkdfT'], 'bsmvT' => $f['bsmvT'], 'odeme' => $f['odeme'],
                'tahsis' => $f['tahsis'], 'tahsisNet' => $f['tahsisNet'], 'tahsisBsmvT' => $f['tahsisBsmvT'], 'tahsisSinir' => $f['tahsisSinir'], 'tahsisAsim' => $f['tahsisAsim'],
                'maliyet' => $f['maliyet'], 'aylikMaliyet' => $f['aylikMaliyet'], 'yillikMaliyet' => $f['yillikMaliyet'],
            ];
        }
        if ($tutar === null || is_nan($tutar) || !($tutar > 0) || $tutar > 1e12) {
            throw new \InvalidArgumentException('Kredi tutarını girin (0\'dan büyük, ondalık için virgül: 100.000,00).', 1);
        }
        if ($oran === null || is_nan($oran) || $oran < 0 || $oran > self::AZAMI_ORAN) {
            throw new \InvalidArgumentException('Aylık faiz oranını 0 ile 20 arasında girin (ör. 3,5).', 2);
        }
        if ($vade === null || $vade < 1 || $vade > self::AZAMI_VADE) {
            throw new \InvalidArgumentException('Vadeyi 1 ile 360 ay arasında tam sayı olarak girin.', 3);
        }
        if ($kkdf === null || is_nan($kkdf) || $kkdf < 0 || $kkdf > 100) {
            throw new \InvalidArgumentException('KKDF oranını 0 ile 100 arasında girin.', 4);
        }
        if ($bsmv === null || is_nan($bsmv) || $bsmv < 0 || $bsmv > 100) {
            throw new \InvalidArgumentException('BSMV oranını 0 ile 100 arasında girin.', 5);
        }
        if ($tahsis !== null && (is_nan($tahsis) || $tahsis < 0 || $tahsis >= $tutar)) {
            throw new \InvalidArgumentException('Tahsis ücreti 0 veya daha büyük ve kredi tutarından küçük olmalıdır (boş bırakılabilir).', 6);
        }
        $b = $planTuru === 'balon' ? ($balon !== null && is_finite($balon) && abs($balon) <= 1e18 ? $balon : -1.0) : 0.0;
        if ($planTuru === 'balon' && !($b >= 0 && $b < $tutar)) {
            throw new \InvalidArgumentException('Balon tutarı kredi tutarından küçük olmalıdır.', 7);
        }
        if ($planTuru === 'balon' && $vade < 2) {
            throw new \InvalidArgumentException('Balon ödemeli planda vade en az 2 ay olmalıdır.', 3);
        }
        $tur = isset(self::TURLER[$tur]) ? $tur : 'ozel';
        $esit = $planTuru === 'esit_anapara';
        $r = $oran / 100;
        $i = $r * (1 + ($kkdf + $bsmv) / 100);
        if ($esit) {
            $taksit = 0.0; // eşit anaparada sabit taksit yok (ilk taksit aşağıda)
        } elseif ($planTuru === 'balon') {
            $taksit = Num::round2($i > 0 ? ($tutar - $b / Us::us(1 + $i, $vade)) * $i / (1 - Us::us(1 + $i, -$vade)) : ($tutar - $b) / $vade);
        } else {
            $taksit = Num::round2($i > 0 ? $tutar * $i / (1 - Us::us(1 + $i, -$vade)) : $tutar / $vade);
        }
        $rows = [];
        $kalan = $tutar;
        for ($k = 1; $k <= $vade; $k++) {
            $faiz = Num::round2($kalan * $r);
            $kk = Num::round2($faiz * $kkdf / 100);
            $bs = Num::round2($faiz * $bsmv / 100);
            $ana = $k === $vade ? Num::round2($kalan) : ($esit ? Num::round2($tutar / $vade) : Num::round2($taksit - $faiz - $kk - $bs));
            $tk = $k === $vade || $esit ? Num::round2($ana + $faiz + $kk + $bs) : $taksit;
            $kalan = Num::round2($kalan - $ana);
            $rows[] = ['no' => $k, 'taksit' => $tk, 'faiz' => $faiz, 'kkdf' => $kk, 'bsmv' => $bs, 'anapara' => $ana, 'kalan' => max(0.0, $kalan)];
        }
        // Ödenen (BSMV dahil) ve BSMV hariç tahsis tutarı; binde sınırı BSMV hariç tutarla karşılaştırılır.
        $giris = $tahsis ?? 0.0;
        $th = $tahsisBsmvDahil ? $giris : Num::round2($giris * (1 + $tahsisBsmv / 100));
        $thNet = $tahsisBsmvDahil ? Num::round2($giris / (1 + $tahsisBsmv / 100)) : $giris;
        $sinir = in_array($tur, ['tuketici', 'konut'], true) ? Num::round2($tutar * $tahsisBinde / 1000) : null;
        $odeme = Num::round2(array_sum(array_column($rows, 'taksit')));
        $m = self::maliyetOrani($tutar - $th, array_column($rows, 'taksit'));
        return [
            'tutar' => $tutar, 'oran' => $oran, 'vade' => $vade, 'kkdf' => $kkdf, 'bsmv' => $bsmv, 'tur' => $tur,
            'planTuru' => $planTuru, 'balon' => $planTuru === 'balon' ? $balon : null, 'ilkTaksit' => $rows[0]['taksit'], 'sonTaksit' => $rows[$vade - 1]['taksit'],
            'vergiliOran' => $i * 100, 'taksit' => $esit ? $rows[0]['taksit'] : $taksit, 'rows' => $rows,
            'faiz' => Num::round2(array_sum(array_column($rows, 'faiz'))), 'kkdfT' => Num::round2(array_sum(array_column($rows, 'kkdf'))),
            'bsmvT' => Num::round2(array_sum(array_column($rows, 'bsmv'))), 'odeme' => $odeme,
            'tahsis' => $th, 'tahsisNet' => $thNet, 'tahsisBsmvT' => Num::round2($th - $thNet), 'tahsisSinir' => $sinir, 'tahsisAsim' => $sinir !== null && $thNet > $sinir + 0.004,
            'maliyet' => Num::round2($odeme - $tutar + $th), 'aylikMaliyet' => $m === null ? null : $m * 100, 'yillikMaliyet' => $m === null ? null : (Us::us(1 + $m, 12) - 1) * 100,
        ];
    }

    /** Net kullanılan tutar ve taksitlerden aylık iç verim oranı (ikiye bölme); bulunamazsa null. */
    public static function maliyetOrani(float $net, array $taksitler): ?float
    {
        $bd = static function (float $m) use ($taksitler): float {
            $t = 0.0;
            $d = 1.0;
            foreach ($taksitler as $x) {
                $d /= 1 + $m;
                $t += $x * $d;
            }
            return $t;
        };
        if ($bd(0.0) <= $net) {
            return 0.0;
        }
        // Üst sınır aylık %100'den başlar; gerekirse aylık %100.000'e kadar genişletilir, yine bulunamazsa null (hesaplanamadı).
        [$lo, $hi] = [0.0, 1.0];
        while ($bd($hi) > $net) {
            if ($hi >= 1000.0) {
                return null;
            }
            [$lo, $hi] = [$hi, $hi * 2];
        }
        for ($k = 0; $k < 100; $k++) {
            $mid = ($lo + $hi) / 2;
            if ($bd($mid) > $net) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        return ($lo + $hi) / 2;
    }
}
