<?php
declare(strict_types=1);

namespace App\Tools\Pazaryeri;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Pazaryeri (e-ticaret) birim kâr ve hedef kârdan satış fiyatı.
 *
 *  KDV hariç satış M = kuruş(S / (1 + satış KDV oranı)); komisyon C = kuruş(S × c) (KDV dahil fiyattan; seçenek: M × c), komisyon KDV'si kdv_genel.
 *  Ödenecek KDV payı = satış KDV'si − (alış + komisyon + kargo + hizmet + diğer gider KDV'leri).
 *  E-ticaret stopajı T = kuruş(M × eticaret_stopaj_orani) yalnız gerçek usul / kurum satıcıda (GVK 94/1-19, KVK 15/1-h; CK 9284;
 *  GV GT Seri 330): gider değildir, mahsup edilir; kâra girmez.
 *  Kâr = M − alış (KDV hariç) − C − kargo − hizmet − diğer. Esnaf muafiyetindeki / 20/B satıcı KDV mükellefi değildir: fiyat KDV'sizdir,
 *  ödenen KDV'ler maliyettir. Hesaba geçen = S − C − komisyon KDV'si − kargo ve hizmet (KDV dahil) − stopaj.
 *  Ters hesap: S = (hedef + sabit giderler) / (1/(1+r) − c'), marj hedefinde S = giderler / (k(1 − m) − c').
 *
 * Formül sistemi: yayında sürüm varsa doğrulamalar ve tutarlar onunla (app/tools/pazaryeri/formul.json); yoksa ya da formül hata
 * verirse kod() (yedek) aynı girdi eşlemesi ve işlem sırasıyla hesaplar. Aynı hesap assets/js/tools/pazaryeri.js'te.
 */
final class Calculator
{
    public const KIPLER = ['kar', 'fiyat'];
    public const SATICILAR = ['gercek' => 'Gerçek usul / şirket', 'basit' => 'Basit usul', 'muaf' => 'Esnaf muafiyeti / 20/B'];
    public const PARAMETRELER = ['eticaret_stopaj_orani'];
    public const CIKTILAR = ['satis_fiyati', 'satis_matrahi', 'satis_kdv_tutari', 'komisyon_tutari', 'komisyon_kdv', 'alis_haric', 'alis_kdv_tutari',
        'kargo_kdv', 'hizmet_kdv', 'diger_kdv_tutari', 'odenecek_kdv', 'stopaj', 'toplam_gider', 'kar', 'kar_marji', 'maliyet_uzeri', 'hesaba_gecen'];
    /** Boş olabilen (tanımsız oran) çıktılar. */
    public const BOS_OLABILIR = ['kar_marji', 'maliyet_uzeri'];
    public const ALANLAR = ['satis', 'satis_kdv', 'alis', 'alis_kdv', 'komisyon', 'kargo', 'hizmet', 'diger', 'diger_kdv', 'hedef'];

    /** @return array<int, int|float> */
    public static function satisKdvleri(): array
    {
        return Tax::kdvOranlari();
    }

    /** Alış ve gider KDV oranları: %0 + ortak liste. @return array<int, int|float> */
    public static function giderKdvleri(): array
    {
        return [0, ...Tax::kdvOranlari()];
    }

    /** @return array<string, float> */
    public static function params(): array
    {
        return ['eticaret_stopaj_orani' => Tax::float('eticaret_stopaj_orani'), 'kdv_genel' => Tax::float('kdv_genel')];
    }

    private static function zorunlu(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    private static function istege(?float $x): float
    {
        return $x === null ? 0.0 : self::zorunlu($x);
    }

    /** @param array<int, int|float> $liste */
    private static function oran(string $v, array $liste): float
    {
        $x = Num::parse($v);
        return $x !== null && is_finite($x) && in_array($x, array_map('floatval', $liste), true) ? $x : -1.0;
    }

    /**
     * @param array<string, mixed> $q
     * @return array<string, float|string>
     */
    public static function girdi(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $kdvG = (string) Tax::get('kdv_genel', '20'); // gönderilmemiş oran alanı: genel oran (form seçimi her zaman gelir)
        return [
            'kip' => $s('kip') === 'fiyat' ? 'fiyat' : 'kar',
            'satici' => array_key_exists($s('satici'), self::SATICILAR) ? $s('satici') : 'gercek',
            'satis' => self::zorunlu(Num::parse($s('satis'))),
            'hedef_tur' => $s('hedef_tur') === 'marj' ? 'marj' : 'tutar',
            'hedef' => self::zorunlu(Num::parse($s('hedef'))),
            'satis_kdv' => self::oran($s('satis_kdv', $kdvG), self::satisKdvleri()),
            'alis' => self::zorunlu(Num::parse($s('alis'))),
            'alis_kdv_durumu' => $s('alis_kdv_durumu') === 'dahil' ? 'dahil' : 'haric',
            'alis_kdv' => self::oran($s('alis_kdv', $kdvG), self::giderKdvleri()),
            'komisyon' => self::zorunlu(Num::parse($s('komisyon'))),
            'komisyon_baz' => $s('komisyon_baz') === 'haric' ? 'haric' : 'dahil',
            'kargo' => self::istege(Num::parse($s('kargo'))),
            'hizmet' => self::istege(Num::parse($s('hizmet'))),
            'diger' => self::istege(Num::parse($s('diger'))),
            'diger_kdv' => self::oran($s('diger_kdv', $kdvG), self::giderKdvleri()),
        ];
    }

    /**
     * @param array<string, float|string> $f
     * @return array<string, ?float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('pazaryeri', $f);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        if ($c !== null) {
            $r = [];
            foreach (self::CIKTILAR as $k) {
                $v = $c[$k] ?? false;
                if (!is_float($v) && !($v === null && in_array($k, self::BOS_OLABILIR, true))) {
                    $r = null; // beklenmeyen çıktı türü: koddaki hesap
                    break;
                }
                $r[$k] = $v;
            }
            if ($r !== null) {
                return $r;
            }
        }
        return self::kod($f, self::params());
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'satis' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float|string> $f
     * @param array<string, float> $p
     * @return array<string, ?float>
     */
    public static function kod(array $f, array $p): array
    {
        $fiyatKipi = $f['kip'] === 'fiyat';
        $marj = $f['hedef_tur'] === 'marj';
        if (!($fiyatKipi || ($f['satis'] > 0 && $f['satis'] <= 1e13))) {
            self::hata('Satış fiyatını girin (KDV dahil, 0\'dan büyük).', 'satis');
        }
        if (!($f['satici'] === 'muaf' || $f['satis_kdv'] >= 0)) {
            self::hata('Satış KDV oranını listeden seçin.', 'satis_kdv');
        }
        if (!($f['alis'] >= 0 && $f['alis'] <= 1e13)) {
            self::hata('Ürün alış maliyetini girin (0 veya daha büyük).', 'alis');
        }
        if (!($f['alis_kdv'] >= 0)) {
            self::hata('Alış KDV oranını listeden seçin.', 'alis_kdv');
        }
        if (!($f['komisyon'] >= 0 && $f['komisyon'] < 100)) {
            self::hata('Komisyon oranını girin; %0 ile %100 arasında olmalı.', 'komisyon');
        }
        if (!($f['kargo'] >= 0 && $f['kargo'] <= 1e13 && $f['hizmet'] >= 0 && $f['hizmet'] <= 1e13 && $f['diger'] >= 0 && $f['diger'] <= 1e13)) {
            self::hata('Kargo, hizmet bedeli ve diğer giderler 0 veya daha büyük olmalı.', 'kargo');
        }
        if (!($f['diger_kdv'] >= 0)) {
            self::hata('Diğer gider KDV oranını listeden seçin.', 'diger_kdv');
        }
        if (!(!$fiyatKipi || $marj || ($f['hedef'] >= 0 && $f['hedef'] <= 1e13))) {
            self::hata('Hedef kârı TL olarak girin (0 veya daha büyük).', 'hedef');
        }
        if (!(!$fiyatKipi || !$marj || ($f['hedef'] >= 0 && $f['hedef'] < 100))) {
            self::hata('Hedef kâr marjı %0 ile %100 arasında olmalı.', 'hedef');
        }
        $kdvli = $f['satici'] !== 'muaf';
        $g = $p['kdv_genel'];
        $rs = $kdvli ? $f['satis_kdv'] : 0.0;
        $alisHaric = $f['alis_kdv_durumu'] === 'dahil' ? Num::round2($f['alis'] / (1 + $f['alis_kdv'] / 100)) : $f['alis'];
        $alisKdv = $f['alis_kdv_durumu'] === 'dahil' ? Num::round2($f['alis'] - $alisHaric) : Num::round2($f['alis'] * $f['alis_kdv'] / 100);
        $kargoKdv = Num::round2($f['kargo'] * $g / 100);
        $hizmetKdv = Num::round2($f['hizmet'] * $g / 100);
        $digerKdv = Num::round2($f['diger'] * $f['diger_kdv'] / 100);
        $sabit = $kdvli ? $alisHaric + $f['kargo'] + $f['hizmet'] + $f['diger']
            : $alisHaric + $alisKdv + $f['kargo'] + $kargoKdv + $f['hizmet'] + $hizmetKdv + $f['diger'] + $digerKdv;
        $k = 1 / (1 + $rs / 100);
        $komKat = $f['komisyon'] / 100 * ($f['komisyon_baz'] === 'haric' && $kdvli ? $k : 1) * ($kdvli ? 1 : 1 + $g / 100);
        $payda = $marj ? $k * (1 - $f['hedef'] / 100) - $komKat : $k - $komKat;
        if (!(!$fiyatKipi || $payda > 0)) {
            self::hata('Bu komisyon ve hedefle satış fiyatı bulunamaz: komisyon ile hedef marj fiyatın tamamını aşıyor.', 'komisyon');
        }
        $satis = $fiyatKipi ? Num::round2(($marj ? $sabit : $sabit + $f['hedef']) / $payda) : $f['satis'];
        if (!($satis > 0 && $satis <= 1e13)) {
            self::hata('Satış fiyatı hesaplanamadı; hedef kâr, gider ve komisyon değerlerini kontrol edin.', 'hedef');
        }
        $matrah = $kdvli ? Num::round2($satis / (1 + $rs / 100)) : $satis;
        $satisKdv = Num::round2($satis - $matrah);
        $kom = Num::round2(($f['komisyon_baz'] === 'haric' && $kdvli ? $matrah : $satis) * $f['komisyon'] / 100);
        $komKdv = Num::round2($kom * $g / 100);
        $odenecek = $kdvli ? Num::round2($satisKdv - $alisKdv - $komKdv - $kargoKdv - $hizmetKdv - $digerKdv) : 0.0;
        $stopaj = $f['satici'] === 'gercek' ? Num::round2($matrah * $p['eticaret_stopaj_orani'] / 100) : 0.0;
        $gider = $kdvli ? Num::round2($sabit + $kom) : Num::round2($sabit + $kom + $komKdv);
        $kar = Num::round2($matrah - $gider);
        $taban = $kdvli ? $alisHaric : Num::round2($alisHaric + $alisKdv);
        return ['satis_fiyati' => $satis, 'satis_matrahi' => $matrah, 'satis_kdv_tutari' => $satisKdv, 'komisyon_tutari' => $kom, 'komisyon_kdv' => $komKdv,
            'alis_haric' => $alisHaric, 'alis_kdv_tutari' => $alisKdv, 'kargo_kdv' => $kargoKdv, 'hizmet_kdv' => $hizmetKdv, 'diger_kdv_tutari' => $digerKdv,
            'odenecek_kdv' => $odenecek, 'stopaj' => $stopaj, 'toplam_gider' => $gider, 'kar' => $kar,
            'kar_marji' => $matrah > 0 ? $kar / $matrah * 100 : null, 'maliyet_uzeri' => $taban > 0 ? $kar / $taban * 100 : null,
            'hesaba_gecen' => Num::round2($satis - $kom - $komKdv - $f['kargo'] - $kargoKdv - $f['hizmet'] - $hizmetKdv - $stopaj)];
    }

    /**
     * @param array<string, float|string> $f
     * @param array<string, ?float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $n = [];
        if ($f['satici'] === 'gercek') {
            $n[] = 'E-ticaret stopajı (' . Num::tl($r['stopaj']) . ' TL) gider değildir; geçici vergi ve yıllık beyannamede hesaplanan vergiden mahsup edilir.';
        } else {
            $n[] = 'Basit usul, esnaf muafiyeti ve 20/B kapsamındaki satıcılardan e-ticaret stopajı kesilmez.';
        }
        if ($f['satici'] === 'muaf') {
            $n[] = 'Esnaf muafiyetindeki satıcı KDV mükellefi değildir: satış KDV\'siz değerlendirilir, ödenen KDV\'ler maliyete eklenir.';
        } elseif (($r['odenecek_kdv'] ?? 0) < 0) {
            $n[] = 'Yüklenilen KDV satış KDV\'sini aşıyor; fark devreden KDV olarak sonraki dönemlere aktarılır.';
        }
        if ($f['kip'] === 'fiyat') {
            $n[] = 'Satış fiyatı kuruşa yuvarlandığı için hesaplanan kâr hedeften birkaç kuruş farklı olabilir.';
        }
        return $n;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array, sonuc: ?array, notlar: string[], hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $f = self::girdi($q);
        $kdvG = (string) Tax::get('kdv_genel', '20');
        $in = ['kip' => $f['kip'], 'satici' => $f['satici'], 'satis' => $s('satis'), 'hedef_tur' => $f['hedef_tur'], 'hedef' => $s('hedef'),
            'satis_kdv' => $s('satis_kdv', $kdvG), 'alis' => $s('alis'), 'alis_kdv_durumu' => $f['alis_kdv_durumu'], 'alis_kdv' => $s('alis_kdv', $kdvG),
            'komisyon' => $s('komisyon'), 'komisyon_baz' => $f['komisyon_baz'], 'kargo' => $s('kargo'), 'hizmet' => $s('hizmet'), 'diger' => $s('diger'),
            'diger_kdv' => $s('diger_kdv', $kdvG)];
        $ana = $f['kip'] === 'fiyat' ? 'hedef' : 'satis';
        if ($in[$ana] === '') {
            $gonderildi = array_key_exists($ana, $q) && $q[$ana] !== null;
            $m = $ana === 'satis' ? 'Satış fiyatını girin (KDV dahil, 0\'dan büyük).'
                : ($f['hedef_tur'] === 'marj' ? 'Hedef kâr marjı %0 ile %100 arasında olmalı.' : 'Hedef kârı TL olarak girin (0 veya daha büyük).');
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $gonderildi ? $m : null, 'hataAlan' => $ana];
        }
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'satis'];
        }
    }
}
