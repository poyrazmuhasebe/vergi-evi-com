<?php
declare(strict_types=1);

namespace App\Tools\Ymmtasdik;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Smmmucret\Calculator as Sm;

/**
 * YMM asgari tasdik ücreti — 2026 Yılı Serbest Muhasebecilik, Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Asgari Ücret
 * Tarifesi (RG 17.12.2025/33110), Ek-3. Tutarlar KDV dahil (Ek-3 Not 4).
 *
 *   Tam tasdik (I-1):  nispi = dilim(net satış) [GV: × 0,90]; asgari KV 186.036 / GV 168.878 [inşaat-sanayi: asgari × 1,20 — lafzi okuma]
 *   KDV iadesi (II-1): nispi = dilim(iade tutarı); asgari 17.005; ücret = max(nispi, asgari) [sözleşmesiz × 1,20] [raporsuz × %25]
 *   Maktu kalemler:    birim tutar × miktar
 *   Not 12-A: listelenen sektörlerde ve gayrifaal kurumlarda hasılat %50; Not 12-B: il grubu indirimi (asgari dahil, en çok %10/15/20/25,
 *   Ankara-İstanbul-İzmir hariç), sonra yalnız nispi ücrete a) %20 / b) %35 / c) %35; Not 12: taban = asgari (il indirimli) ya da gayrifaalde
 *   asgarinin %50'si; Not 11: kıst (ay/12, yalnız tam tasdik).
 * Dilim tablolarında son sonlu dilimin üst sınırı tarifede yazılı "… TL'yi aşan kısım" eşiğidir (tarife.php açıklaması).
 *
 * Formül sistemi: yayında sürüm varsa doğrulama ve hesap onunla (app/tools/ymmtasdik/formul.json); yoksa ya da formül hata verirse kod()
 * (yedek) aynı işlem sırasıyla hesaplar. Aynı hesap assets/js/tools/ymmtasdik.js'te.
 */
final class Calculator
{
    public const KIPLER = ['tam' => 'Tam tasdik', 'kdv' => 'KDV iadesi', 'maktu' => 'Maktu kalemler'];
    public const MUKELLEF = ['kv' => 'Kurumlar vergisi', 'gv' => 'Gelir vergisi'];
    public const NISPI = [
        'yok' => 'Uygulanmıyor',
        'a' => '(a) Muhasebe SM/SMMM tarafından tutuluyor ve beyannameler onlarca imzalanıyor',
        'b' => '(b) Aynı kuruluşa birden fazla tasdik veya denetim hizmeti (GV/KV beyanname tasdiki hariç)',
        'c' => '(c) Grup şirketlerinin tasdik işlemleri aynı YMM tarafından yapılıyor',
    ];
    /** Not 12-B: il grubu indirimi bu illerde uygulanmaz. */
    public const BUYUK_UC = ['Ankara', 'İstanbul', 'İzmir'];
    public const SKALER = [
        'ymm_tam_tasdik_asgari_kv' => 186036.0, 'ymm_tam_tasdik_asgari_gv' => 168878.0, 'ymm_insaat_sanayi_artis_orani' => 20.0,
        'ymm_gv_nispi_indirim_orani' => 10.0, 'ymm_kdv_iade_asgari' => 17005.0, 'ymm_kdv_sozlesmesiz_artis_orani' => 20.0,
        'ymm_kdv_raporsuz_orani' => 25.0, 'ymm_hasilat_esasi_orani' => 50.0, 'ymm_gayrifaal_asgari_orani' => 50.0,
    ];
    public const IL_AZAMI = [[1, 10], [2, 15], [3, 20], [4, 25]];
    public const NISPI_ORAN = [['a', 20], ['b', 35], ['c', 35]];
    public const TABLOLAR = ['ymm_tam_tasdik_dilimleri', 'ymm_kdv_iade_dilimleri', 'ymm_il_indirim_azami', 'ymm_nispi_indirim_oranlari', 'ymm_maktu_kalemler'];
    public const CIKTILAR = ['grup', 'il_azami', 'esas_matrah', 'nispi_ham', 'gv_indirimi', 'nispi', 'asgari_baz', 'insaat_artisi', 'asgari',
        'il_indirim_nispi', 'nispi_il', 'nispi_indirim_orani', 'nispi_indirim_tutari', 'nispi_son', 'asgari_il_indirimi', 'asgari_taban',
        'asgari_uygulandi', 'maktu_birim', 'maktu_tutar', 'maktu_il_indirimi', 'tarife_ucreti', 'sozlesmesiz_artis', 'raporsuz_indirimi',
        'kist_oncesi', 'kist_indirimi', 'ucret', 'kdv_haric', 'kdv', 'stopaj', 'tahsil'];
    public const ALANLAR = ['matrah', 'kalem', 'adet', 'ay', 'il', 'il_indirim', 'nispi_indirim'];
    public const AZAMI_TUTAR = 1e15;

    /** @var array<string, mixed>|null */
    private static ?array $veri = null;

    /** tarife.php (etiketler ve parametre varsayılanları). @return array<string, mixed> */
    public static function veri(): array
    {
        return self::$veri ??= require __DIR__ . '/tarife.php';
    }

    /** Formülün okuduğu parametre anahtarları (Tax::clientParams). @return string[] */
    public static function parametreAnahtarlari(): array
    {
        return [...array_keys(self::SKALER), ...self::TABLOLAR];
    }

    /** @return array<string, mixed> tablo parametrelerinin kod varsayılanları */
    public static function tabloVarsayilan(): array
    {
        $v = self::veri();
        return [
            'ymm_tam_tasdik_dilimleri' => json_decode($v['tam_tasdik'], true),
            'ymm_kdv_iade_dilimleri' => json_decode($v['kdv_iade'], true),
            'ymm_il_indirim_azami' => self::IL_AZAMI,
            'ymm_nispi_indirim_oranlari' => self::NISPI_ORAN,
            'ymm_maktu_kalemler' => json_decode($v['maktu'], true),
        ];
    }

    /** Dilim tablosu geçerli mi: [[üst sınır (artan), oran], …, [null, oran]] */
    private static function dilimGecerli(mixed $t): bool
    {
        if (!is_array($t) || $t === [] || !array_is_list($t)) {
            return false;
        }
        $onceki = 0.0;
        foreach ($t as $i => $r) {
            if (!is_array($r) || count($r) < 2 || !self::sayiMi($r[1])) {
                return false;
            }
            $son = $i === count($t) - 1;
            if ($son ? $r[0] !== null : (!self::sayiMi($r[0]) || (float) $r[0] <= $onceki)) {
                return false;
            }
            $onceki = $son ? $onceki : (float) $r[0];
        }
        return true;
    }

    private static function sayiMi(mixed $x): bool
    {
        return (is_int($x) || is_float($x)) && is_finite((float) $x);
    }

    /** [[anahtar, sayı], …] tablosu geçerli mi (anahtar metin ya da sayı) */
    private static function ciftGecerli(mixed $t, bool $metinAnahtar): bool
    {
        if (!is_array($t) || $t === [] || !array_is_list($t)) {
            return false;
        }
        foreach ($t as $r) {
            if (!is_array($r) || count($r) < 2 || !self::sayiMi($r[1]) || ($metinAnahtar ? !is_string($r[0]) : !self::sayiMi($r[0]))) {
                return false;
            }
        }
        return true;
    }

    /**
     * Seçili dönemin parametreleri (Yıllık Parametreler; formüldeki param.ymm_* ile aynı). Bozuk değerde kod varsayılanı.
     * @return array<string, mixed>
     */
    public static function params(): array
    {
        $p = [];
        foreach (self::SKALER as $k => $d) {
            $p[$k] = Tax::sayiParam($k, $d);
        }
        foreach (self::tabloVarsayilan() as $k => $d) {
            $t = json_decode(Tax::get($k), true);
            $ok = match ($k) {
                'ymm_tam_tasdik_dilimleri', 'ymm_kdv_iade_dilimleri' => self::dilimGecerli($t),
                'ymm_il_indirim_azami' => self::ciftGecerli($t, false),
                default => self::ciftGecerli($t, true),
            };
            $p[$k] = $ok ? $t : $d;
        }
        return $p;
    }

    public static function kdvOrani(): float
    {
        $k = Tax::float('kdv_genel');
        return is_finite($k) && $k >= 0 && $k < 100 ? $k : (float) Tax::DEFAULTS['kdv_genel'];
    }

    public static function stopajOrani(): float
    {
        $s = Tax::float('stopaj_smm');
        return is_finite($s) && $s >= 0 && $s < 100 ? $s : (float) Tax::DEFAULTS['stopaj_smm'];
    }

    /** @return array<string, int> il => grup (Ek-1-C Not 9; SMMM aracıyla ortak liste) */
    public static function iller(): array
    {
        return Sm::iller();
    }

    private static function sayi(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * Form değerlerinden formül girdisi.
     * @param array<string, mixed> $q
     * @return array<string, float|string>
     */
    public static function girdi(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) && trim($q[$k]) !== '' ? trim($q[$k]) : $d;
        $b = static fn (string $k): float => $s($k) === '1' ? 1.0 : 0.0;
        return [
            'kip' => array_key_exists($s('kip'), self::KIPLER) ? $s('kip') : 'tam',
            'matrah' => self::sayi(Num::parse($s('matrah'))),
            'mukellef' => $s('mukellef') === 'gv' ? 'gv' : 'kv',
            'insaat' => $b('insaat'),
            'ay' => self::sayi(Num::parse($s('ay', '12'))),
            'hasilat' => $b('hasilat'),
            'gayrifaal' => $b('gayrifaal'),
            'il' => $s('il'),
            'il_indirim' => self::sayi(Num::parse($s('il_indirim', '0'))),
            'nispi_indirim' => array_key_exists($s('nispi_indirim'), self::NISPI) ? $s('nispi_indirim') : 'yok',
            'sozlesmesiz' => $b('sozlesmesiz'),
            'raporsuz' => $b('raporsuz'),
            'kalem' => $s('kalem'),
            'adet' => self::sayi(Num::parse($s('adet', '1'))),
            'stopaj_istendi' => $b('stopaj'),
            'kdv_orani' => self::kdvOrani(),
            'stopaj_orani' => self::stopajOrani(),
        ];
    }

    /**
     * @param array<string, float|string> $f
     * @return array<string, float>
     * @throws \InvalidArgumentException (kod = ALANLAR sırası)
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('ymmtasdik', $f);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        if ($c !== null) {
            $r = [];
            foreach (self::CIKTILAR as $k) {
                if (!is_float($c[$k] ?? null)) {
                    $r = null;
                    break;
                }
                $r[$k] = $c[$k];
            }
            if ($r !== null) {
                return $r;
            }
        }
        return self::kod($f, self::params());
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'matrah' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    /** Formüldeki dilim() ile birebir (Degerlendirici::dilim). @param array<int, array{0: int|float|null, 1: int|float}> $t */
    public static function dilim(float $m, array $t): float
    {
        $vergi = 0.0;
        $onceki = 0.0;
        foreach ($t as [$limit, $oran]) {
            if ($m <= 0) {
                continue;
            }
            $limit = $limit === null ? null : (float) $limit;
            $ust = $limit === null ? $m : min($m, $limit);
            if ($ust > $onceki) {
                $vergi += ($ust - $onceki) * (float) $oran / 100;
            }
            if ($limit === null || $m <= $limit) {
                break;
            }
            $onceki = $limit;
        }
        return $vergi;
    }

    /** Tablonun ilk sütunu $anahtar olan ilk satırın 2. sütunu (formüldeki tablo_tam); yoksa $yoksa. */
    private static function bul(array $t, string|float $anahtar, float $yoksa): float
    {
        foreach ($t as $r) {
            if (is_string($anahtar) ? $r[0] === $anahtar : is_numeric($r[0]) && (float) $r[0] === $anahtar) {
                return (float) $r[1];
            }
        }
        return $yoksa;
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float|string> $f
     * @param array<string, mixed> $p params()
     * @return array<string, float>
     */
    public static function kod(array $f, array $p): array
    {
        $kip = $f['kip'];
        $iller = self::iller();
        if (!($kip !== 'maktu' || self::bul($p['ymm_maktu_kalemler'], (string) $f['kalem'], -1.0) >= 0)) {
            self::hata('Hizmet kalemini listeden seçin.', 'kalem');
        }
        if (!($kip !== 'maktu' || ($f['adet'] > 0 && $f['adet'] <= 100000))) {
            self::hata('Miktarı 0\'dan büyük ve en çok 100.000 olarak girin.', 'adet');
        }
        if (!($kip !== 'tam' || ($f['matrah'] > 0 && $f['matrah'] <= self::AZAMI_TUTAR))) {
            self::hata('Önceki yılın net satış tutarını girin (0\'dan büyük).', 'matrah');
        }
        if (!($kip !== 'kdv' || ($f['matrah'] > 0 && $f['matrah'] <= self::AZAMI_TUTAR))) {
            self::hata('İade ve mahsup tutarını girin (0\'dan büyük).', 'matrah');
        }
        if (!($kip !== 'tam' || ($f['ay'] >= 1 && $f['ay'] <= 12 && $f['ay'] == floor($f['ay'])))) {
            self::hata('Faaliyet ay sayısını 1 ile 12 arasında tam sayı olarak girin.', 'ay');
        }
        $il = (string) $f['il'];
        if (!($il === '' || ($iller[$il] ?? 0) > 0)) {
            self::hata('İli listeden seçin.', 'il');
        }
        $grup = $il === '' ? 0.0 : (float) ($iller[$il] ?? 0);
        $ilAzami = $grup === 0.0 ? 0.0 : (in_array($il, self::BUYUK_UC, true) ? 0.0 : self::bul($p['ymm_il_indirim_azami'], $grup, 0.0));
        if (!($f['il_indirim'] >= 0 && $f['il_indirim'] <= $ilAzami)) {
            self::hata('İl grubu indirimi, ilin grubu için tarifedeki azami oranı aşamaz (Ankara, İstanbul ve İzmir\'de uygulanmaz; önce ili seçin).', 'il_indirim');
        }
        if ($kip === 'tam' && $f['nispi_indirim'] === 'b') {
            self::hata('Not 12-B (b) indirimi gelir ve kurumlar vergisi beyannamesi tasdik ücretine uygulanmaz.', 'nispi_indirim');
        }
        $r2 = [Num::class, 'round2'];
        $ii = (float) $f['il_indirim'];
        $hasilatPayi = $f['hasilat'] == 1 || $f['gayrifaal'] == 1 ? $p['ymm_hasilat_esasi_orani'] : 100.0;
        $esas = $kip === 'maktu' ? 0.0 : $r2($f['matrah'] * $hasilatPayi / 100);
        $nispiHam = match ($kip) {
            'tam' => $r2(self::dilim($esas, $p['ymm_tam_tasdik_dilimleri'])),
            'kdv' => $r2(self::dilim($esas, $p['ymm_kdv_iade_dilimleri'])),
            default => 0.0,
        };
        $gv = $kip === 'tam' && $f['mukellef'] === 'gv' ? $r2($nispiHam * $p['ymm_gv_nispi_indirim_orani'] / 100) : 0.0;
        $nispi = $r2($nispiHam - $gv);
        $asgariBaz = match ($kip) {
            'tam' => $f['mukellef'] === 'gv' ? $p['ymm_tam_tasdik_asgari_gv'] : $p['ymm_tam_tasdik_asgari_kv'],
            'kdv' => $p['ymm_kdv_iade_asgari'],
            default => 0.0,
        };
        $insaat = $kip === 'tam' && $f['insaat'] == 1 ? $r2($asgariBaz * $p['ymm_insaat_sanayi_artis_orani'] / 100) : 0.0;
        $asgari = $r2($asgariBaz + $insaat);
        $ilNispi = $r2($nispi * $ii / 100);
        $nispiIl = $r2($nispi - $ilNispi);
        $nOran = $kip === 'maktu' || $f['nispi_indirim'] === 'yok' ? 0.0 : self::bul($p['ymm_nispi_indirim_oranlari'], (string) $f['nispi_indirim'], 0.0);
        $nTutar = $r2($nispiIl * $nOran / 100);
        $nispiSon = $r2($nispiIl - $nTutar);
        $asgariIl = $r2($asgari * $ii / 100);
        $taban = $f['gayrifaal'] == 1 ? $r2($asgari * $p['ymm_gayrifaal_asgari_orani'] / 100) : $r2($asgari - $asgariIl);
        $maktuBirim = $kip === 'maktu' ? self::bul($p['ymm_maktu_kalemler'], (string) $f['kalem'], 0.0) : 0.0;
        $maktu = $r2($maktuBirim * ($kip === 'maktu' ? $f['adet'] : 0.0));
        $maktuIl = $r2($maktu * $ii / 100);
        $tarife = $kip === 'maktu' ? $r2($maktu - $maktuIl) : max($nispiSon, $taban);
        $soz = $kip === 'kdv' && $f['sozlesmesiz'] == 1 ? $r2($tarife * $p['ymm_kdv_sozlesmesiz_artis_orani'] / 100) : 0.0;
        $artisli = $r2($tarife + $soz);
        $rap = $kip === 'kdv' && $f['raporsuz'] == 1 ? $r2($artisli - $r2($artisli * $p['ymm_kdv_raporsuz_orani'] / 100)) : 0.0;
        $kistOnce = $r2($artisli - $rap);
        $kist = $kip === 'tam' && $f['ay'] < 12 ? $r2($kistOnce - $r2($kistOnce * $f['ay'] / 12)) : 0.0;
        $ucret = $r2($kistOnce - $kist);
        $haric = $r2($ucret / (1 + $f['kdv_orani'] / 100));
        $stopaj = $r2($f['stopaj_istendi'] == 1 ? $haric * $f['stopaj_orani'] / 100 : 0.0);
        return ['grup' => $grup, 'il_azami' => $ilAzami, 'esas_matrah' => $esas, 'nispi_ham' => $nispiHam, 'gv_indirimi' => $gv, 'nispi' => $nispi,
            'asgari_baz' => (float) $asgariBaz, 'insaat_artisi' => $insaat, 'asgari' => $asgari, 'il_indirim_nispi' => $ilNispi, 'nispi_il' => $nispiIl,
            'nispi_indirim_orani' => $nOran, 'nispi_indirim_tutari' => $nTutar, 'nispi_son' => $nispiSon, 'asgari_il_indirimi' => $asgariIl,
            'asgari_taban' => $taban, 'asgari_uygulandi' => $kip !== 'maktu' && $nispiSon < $taban ? 1.0 : 0.0, 'maktu_birim' => $maktuBirim,
            'maktu_tutar' => $maktu, 'maktu_il_indirimi' => $maktuIl, 'tarife_ucreti' => $tarife, 'sozlesmesiz_artis' => $soz,
            'raporsuz_indirimi' => $rap, 'kist_oncesi' => $kistOnce, 'kist_indirimi' => $kist, 'ucret' => $ucret, 'kdv_haric' => $haric,
            'kdv' => $r2($ucret - $haric), 'stopaj' => $stopaj, 'tahsil' => $r2($ucret - $stopaj)];
    }

    /**
     * Dilim dökümü (görünüm için): her dilime düşen tutar ve ücret (toplam formüldeki nispi_ham'dan önce, yuvarlamasız).
     * @param array<int, array{0: int|float|null, 1: int|float}> $t
     * @return array<int, array{alt: float, ust: ?float, oran: float, tutar: float, ucret: float}>
     */
    public static function dokum(float $m, array $t): array
    {
        $out = [];
        $onceki = 0.0;
        foreach ($t as [$limit, $oran]) {
            if ($m <= $onceki) {
                break;
            }
            $limit = $limit === null ? null : (float) $limit;
            $ust = $limit === null ? $m : min($m, $limit);
            $out[] = ['alt' => $onceki, 'ust' => $limit, 'oran' => (float) $oran, 'tutar' => $ust - $onceki, 'ucret' => ($ust - $onceki) * (float) $oran / 100];
            if ($limit === null || $m <= $limit) {
                break;
            }
            $onceki = $limit;
        }
        return $out;
    }

    /**
     * Sonuç notları: uygulanan yorumlar ve kurallar (kullanıcıya açıkça).
     * @param array<string, float|string> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $p = self::params();
        $tl = static fn (float $x): string => Num::tl($x) . ' TL';
        $pc = static fn (float $x): string => '%' . Num::format($x);
        $n = [];
        $kip = $f['kip'];
        if ($kip === 'tam') {
            $n[] = 'Tam tasdik asgari ücreti: kurumlar vergisi mükellefinde ' . $tl($p['ymm_tam_tasdik_asgari_kv']) . ', gelir vergisi mükellefinde '
                . $tl($p['ymm_tam_tasdik_asgari_gv']) . '.' . ($f['mukellef'] === 'gv' ? ' Gelir vergisi beyanname tasdikinde nispi ücrete ' . $pc($p['ymm_gv_nispi_indirim_orani']) . ' indirim uygulandı.' : '');
            if ($f['insaat'] == 1) {
                $n[] = 'Uygulanan yorum (lafzi okuma): tarifedeki "İnşaat ve sanayi işletmelerinde bu rakamlar %20 arttırılarak uygulanır" cümlesi, hemen önceki cümlede sayılan asgari tutarları ("bu rakamlar") gösterir. Bu yüzden ' . $pc($p['ymm_insaat_sanayi_artis_orani']) . ' artış asgari ücrete uygulandı (' . $tl($r['asgari']) . '); nispi ücret artırılmadı.';
            }
            if ($f['ay'] < 12) {
                $n[] = 'Yıl içinde işe başlayan mükellef: ücret ' . Num::format((float) $f['ay']) . '/12 oranında kıst uygulandı (Not 11; ay kesirleri tam sayılır).';
            }
        }
        if ($kip === 'kdv') {
            $n[] = 'KDV ve ÖTV iade tasdikinde asgari ücret ' . $tl($p['ymm_kdv_iade_asgari']) . '. Aynı sözleşme ve raporda yer alan iadeler tek dönem sayılır (Not 5).';
            if ($f['sozlesmesiz'] == 1 || $f['raporsuz'] == 1) {
                $n[] = 'Uygulanan yorum (lafzi okuma): tarife önce "bu suretle hesaplanacak ücret ' . Num::tl($p['ymm_kdv_iade_asgari']) . ' TL\'den az olamaz" der; sözleşmesizlik artışı ve rapor tanzimi gerektirmeyen iade "bu tarifeye göre bulunacak ücret" üzerinden tanımlanır. Bu yüzden sıra: dilimli ücret → asgari → '
                    . $pc($p['ymm_kdv_sozlesmesiz_artis_orani']) . ' artış → ücretin ' . ekli($pc($p['ymm_kdv_raporsuz_orani']), 'si') . '.';
            }
            if ($f['raporsuz'] == 1 && $r['ucret'] < $r['asgari']) {
                $n[] = 'Rapor tanzimi gerektirmeyen iadede ücret asgari tutarın (' . $tl($r['asgari']) . ') altına iner: tarife bu iadelerde "bu tarifeye göre bulunacak ücretin" ' . ekli($pc($p['ymm_kdv_raporsuz_orani']), 'sini') . ' öngörür; Not 12\'deki taban kuralı "aksi belirtilmedikçe" geçerli olduğundan bu özel hüküm uygulandı.';
            }
        }
        if ($kip !== 'maktu') {
            if ($f['hasilat'] == 1 || $f['gayrifaal'] == 1) {
                $n[] = 'Not 12-A: ücrete esas tutar olarak hasılatın ' . ekli($pc($p['ymm_hasilat_esasi_orani']), 'si') . ' alındı (' . $tl($r['esas_matrah']) . ').';
            }
            if ($f['gayrifaal'] == 1) {
                $n[] = 'Gayrifaal kurumda indirimli ücret asgari maktu ücretin ' . ekli($pc($p['ymm_gayrifaal_asgari_orani']), 'sinin') . ' altına inemez (Not 12).';
            }
            if ($r['asgari_uygulandi'] > 0) {
                $n[] = 'Nispi ücret (' . $tl($r['nispi_son']) . ') en az ücretin altında kaldığı için ' . $tl($r['asgari_taban']) . ' uygulandı.';
            }
            $esikNotu = self::esikNotu($kip, $r['esas_matrah'], $p);
            if ($esikNotu !== null) {
                $n[] = $esikNotu;
            }
        }
        if ($f['il_indirim'] > 0 || ($kip !== 'maktu' && $f['nispi_indirim'] !== 'yok')) {
            $n[] = 'Not 12-B indirimleri isteğe bağlıdır ("… kadar"). İl grubu indirimi asgari maktu ücretler dahil tüm ücrete, (a), (b) ve (c) indirimleri yalnız nispi ücrete uygulandı; (a) ile (b)\'den yalnız biri, (c) varsa hiçbiri uygulanabilir.';
        }
        if ($kip === 'maktu') {
            $k = self::veri()['kalemler'][$f['kalem']] ?? null;
            if ($k !== null && $k[2] === 'TL (en az)') {
                $n[] = 'Bu kalemde tarife yalnız en az tutarı belirler; ücret işin süresine göre taraflarca daha yüksek belirlenebilir (saat ücreti en az ' . $tl(self::bul($p['ymm_maktu_kalemler'], 'EK3-NOT-10', 3089.0)) . ', Not 10).';
            }
        }
        $n[] = 'Bu bir asgari ücret tarifesidir: taraflar daha yüksek ücret kararlaştırabilir, notlardaki indirimler dışında altına inilemez. Tutarlar KDV dahildir (Ek-3 Not 4).';
        return $n;
    }

    /**
     * Tarifenin kendi eşik tutarsızlığı notu: yalnız tablo 2026 varsayılanıysa ve tutar son sonlu dilime ulaştıysa.
     * @param array<string, mixed> $p
     */
    public static function esikNotu(string $kip, float $matrah, array $p): ?string
    {
        $v = self::tabloVarsayilan();
        $anahtar = $kip === 'tam' ? 'ymm_tam_tasdik_dilimleri' : 'ymm_kdv_iade_dilimleri';
        if ($p[$anahtar] != $v[$anahtar]) {
            return null;
        }
        // 2026 tarifesi: dilim genişlikleri toplamı / yazılı "aşan" eşiği
        [$toplam, $esik, $dilim] = $kip === 'tam' ? [4293103465.0, 4293103466.0, 'vi. dilim (%0,002)'] : [11476877.0, 11476897.0, 'v. dilim (%0,55)'];
        if ($matrah <= $toplam) {
            return null;
        }
        return 'Tarifede dilim genişliklerinin toplamı (' . Num::tl($toplam, 0) . ' TL) ile "' . Num::tl($esik, 0) . ' TL\'yi aşan kısım" eşiği arasında '
            . Num::tl($esik - $toplam, 0) . ' TL fark vardır. Araç tarifenin yazılı eşiğini esas aldı: ' . $dilim . ' ' . Num::tl($esik, 0) . ' TL\'ye kadar uygulanır (ücrete etkisi 1 TL\'nin altında).';
    }

    /**
     * Form değerleri (JS kapalı POST veya paylaşılan bağlantı).
     * @param array<string, mixed> $q
     * @return array{in: array<string, mixed>, f: array, sonuc: ?array, notlar: string[], dokum: array, hata: ?string, hataAlan: string, dolu: bool}
     */
    public static function sorgu(array $q): array
    {
        $q = array_filter($q, static fn ($v): bool => $v !== null);
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $dolu = $q !== [];
        $f = self::girdi($q);
        $in = ['kip' => $f['kip'], 'matrah' => $s('matrah'), 'mukellef' => $f['mukellef'], 'insaat' => $f['insaat'] == 1, 'ay' => $s('ay', '12'),
            'hasilat' => $f['hasilat'] == 1, 'gayrifaal' => $f['gayrifaal'] == 1, 'il' => $f['il'], 'il_indirim' => $s('il_indirim'),
            'nispi_indirim' => $f['nispi_indirim'], 'sozlesmesiz' => $f['sozlesmesiz'] == 1, 'raporsuz' => $f['raporsuz'] == 1,
            'kalem' => $f['kalem'], 'adet' => $s('adet', '1'),
            // İlk açılışta stopaj işaretli (müşteri çoğunlukla tevkifat yapan şirket); gönderilmiş formda kutunun durumu esastır.
            'stopaj' => $dolu ? $f['stopaj_istendi'] == 1 : true];
        if (!$dolu) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'dokum' => [], 'hata' => null, 'hataAlan' => '', 'dolu' => false];
        }
        if ($f['kip'] !== 'maktu' && $in['matrah'] === '') {
            $m = $f['kip'] === 'tam' ? 'Önceki yılın net satış tutarını girin (0\'dan büyük).' : 'İade ve mahsup tutarını girin (0\'dan büyük).';
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'dokum' => [], 'hata' => $m, 'hataAlan' => 'matrah', 'dolu' => true];
        }
        try {
            $r = self::hesapla($f);
            $p = self::params();
            $dokum = $f['kip'] === 'maktu' ? [] : self::dokum($r['esas_matrah'], $p[$f['kip'] === 'tam' ? 'ymm_tam_tasdik_dilimleri' : 'ymm_kdv_iade_dilimleri']);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'dokum' => $dokum, 'hata' => null, 'hataAlan' => '', 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'dokum' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'matrah', 'dolu' => true];
        }
    }

    /** Sonuç notu: "2026 parametreleri: KDV %20, serbest meslek stopajı %20" */
    public static function parametreNotu(): string
    {
        return Tax::period() . ' parametreleri: KDV %' . Num::format(self::kdvOrani()) . ', serbest meslek stopajı %' . Num::format(self::stopajOrani());
    }
}
