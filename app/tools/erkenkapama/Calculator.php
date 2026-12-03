<?php
declare(strict_types=1);

namespace App\Tools\Erkenkapama;

use App\Core\Formul\Arac;
use App\Core\Formul\Us;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Kredi erken kapama hesabı (6502 s.K. md. 27 ve 37; Tüketici Kredisi Sözleşmeleri Yönetmeliği md. 15–17).
 *
 * Ödeme planı eşit taksitli (anüite) kabul edilir. KKDF ve BSMV faiz üzerinden alınır ve taksite dahildir, bu yüzden taksit
 * brüt aylık oranla bulunur: r' = r × (1 + KKDF + BSMV).
 *   taksit = A × r'(1+r')^n / ((1+r')^n − 1)   (r = 0 ise A / n), kuruşa yuvarlanır
 *   her ay: faiz = kalan × r; KKDF = faiz × k; BSMV = faiz × b (kuruşa); anapara = taksit − faiz − KKDF − BSMV;
 *           son taksitte anapara = kalan (taksit buna göre düzelir)
 * Erken kapama (Yönetmelik md. 16): ödenen taksitlerden sonraki kalan anapara + son taksit tarihinden ödeme gününe kadar
 * işleyen faiz (kalan × r × gün / 30) ve vergileri. Gelecek taksitlerin faizi alınmaz (faiz indirimi).
 * Erken ödeme tazminatı yalnız sabit faizli konut finansmanında ve sözleşmede yer alıyorsa: kalan vade ≤ 36 ay %1, > 36 ay %2
 * (6502 md. 37/2). Matrah, md. 37/2 lafzındaki "gerekli faiz indirimi yapılarak hesaplanan ve erken ödenen tutar"dır:
 * kalan anapara + ödeme gününe kadar işleyen faiz ve vergileri (tazminatın kendisi hariç). Tüketici kredisinde tazminat
 * öngörülmemiştir (md. 27). Tavan: sabit faizli konut kredisinde tazminat, erken ödeme nedeniyle yapılacak faiz indirimini
 * (kalan taksitler toplamı − tazminatsız erken ödenen tutar) aşamaz (TCMB 2020/7 sayılı Tebliğ md. 10/4): tazminat = min(oran × matrah, faiz indirimi).
 * Bu sınıf kredi-hesaplama aracından bağımsızdır; aynı hesap assets/js/tools/erkenkapama.js içinde tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar, plan simülasyonu ve tüm tutarlar onunla hesaplanır (ilk tanım
 * app/tools/erkenkapama/formul.json; KKDF/BSMV oranlarını bu sınıf girdi olarak verir); yoksa ya da formül hata verirse aşağıdaki
 * kod (yedek) çalışır. Doğrulama hatası (DogrulamaHatasi) InvalidArgumentException'dır; form akışı değişmez. Taksitteki üs iki
 * yolda da App\Core\Formul\Us::us.
 */
final class Calculator
{
    public const TURLER = ['tuketici', 'konut'];
    public const FAIZ_TURLERI = ['sabit', 'degisken'];
    public const AZAMI_VADE = 480;
    /** Kanun sabitlerinin kod varsayılanları (6502 md. 37/2): kalan vadesi 36 ayı aşmayan kredilerde en fazla %1, aşanlarda en fazla %2.
     * Değerler Yıllık Parametreler'den okunur (erken_odeme_tazminat_esik / _kisa / _uzun; formüldeki param.* ile aynı) — tazminat(). */
    public const TAZMINAT_ESIK = 36;
    public const TAZMINAT_KISA = 1.0;
    public const TAZMINAT_UZUN = 2.0;

    /** @return array{esik: float, kisa: float, uzun: float} seçili dönemin erken ödeme tazminatı parametreleri */
    public static function tazminat(): array
    {
        return ['esik' => Tax::sayiParam('erken_odeme_tazminat_esik', self::TAZMINAT_ESIK), 'kisa' => Tax::sayiParam('erken_odeme_tazminat_kisa', self::TAZMINAT_KISA),
            'uzun' => Tax::sayiParam('erken_odeme_tazminat_uzun', self::TAZMINAT_UZUN)];
    }

    public const BICIM_HATA = 'Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 200.000,00).';
    public const TUTAR_HATA = 'Kredi tutarını girin (0\'dan büyük olmalı).';
    public const FAIZ_HATA = 'Aylık faiz oranı %0 ile %20 arasında olmalıdır.';
    public const VADE_HATA = 'Vade 1 ile 480 ay arasında tam sayı olmalıdır.';
    public const ODENEN_HATA = 'Ödenen taksit sayısı 0 ile vadeden bir eksik arasında tam sayı olmalıdır.';
    public const GUN_HATA = 'Son taksitten bu yana geçen gün 0 ile 31 arasında tam sayı olmalıdır.';
    public const TUR_HATA = 'Kredi türünü seçin.';
    public const FAIZ_TURU_HATA = 'Faiz türünü (sabit veya değişken) seçin.';

    public const HATA_ALAN = [
        'Tutarı ve oranı' => ['tutar', 'faiz'],
        'Kredi tutarını' => ['tutar'],
        'Aylık faiz' => ['faiz'],
        'Vade' => ['vade'],
        'Ödenen taksit' => ['odenen'],
        'Son taksitten' => ['gun'],
        'Kredi türünü' => ['tur'],
        'Faiz türünü' => ['faizturu'],
    ];
    public const ALANLAR = ['tutar', 'faiz', 'vade', 'odenen', 'gun', 'tur', 'vergi', 'faizturu', 'tazminat'];

    /** Yıllık parametre değerini yüzde olarak okur (geçersizse varsayılan). */
    public static function oran(string $v, float $varsayilan): float
    {
        $x = Num::parse($v);
        return $x !== null && is_finite($x) && $x >= 0 && $x < 100 ? $x : $varsayilan;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q, float $kkdf, float $bsmv): array
    {
        $s = static fn (string $k, string $d = ''): string => is_scalar($q[$k] ?? null) ? mb_substr(trim((string) $q[$k]), 0, 40) : $d;
        $girdi = $s('tutar') !== '';
        $in = [
            'tutar' => $s('tutar'),
            'faiz' => $s('faiz'),
            'vade' => $s('vade'),
            'odenen' => $s('odenen'),
            'gun' => $s('gun', '0'),
            'tur' => $s('tur', 'tuketici'),
            // Kutular: sorgu yoksa varsayılan işaretli; form gönderildiyse kutunun durumu geçerli.
            'vergi' => !$girdi || $s('vergi') === '1' ? '1' : '',
            'faizturu' => $s('faizturu', 'sabit'),
            'tazminat' => !$girdi || $s('tazminat') === '1' ? '1' : '',
        ];
        $sonuc = null;
        $hata = null;
        if ($girdi) {
            try {
                $tutar = Num::parse($in['tutar']);
                $faiz = Num::parse($in['faiz']);
                if (($tutar !== null && is_nan($tutar)) || ($faiz !== null && is_nan($faiz))) {
                    throw new \InvalidArgumentException(self::BICIM_HATA);
                }
                $int = static fn (string $v): ?int => preg_match('/^\d{1,4}$/', $v) ? (int) $v : null;
                $vade = $int($in['vade']);
                $odenen = $int($in['odenen'] === '' ? '0' : $in['odenen']);
                $gun = $int($in['gun'] === '' ? '0' : $in['gun']);
                if ($vade === null) {
                    throw new \InvalidArgumentException(self::VADE_HATA);
                }
                if ($odenen === null) {
                    throw new \InvalidArgumentException(self::ODENEN_HATA);
                }
                if ($gun === null) {
                    throw new \InvalidArgumentException(self::GUN_HATA);
                }
                $sonuc = self::hesapla((float) $tutar, $faiz ?? NAN, $vade, $odenen, $gun, $in['tur'], $in['vergi'] === '1', $in['faizturu'], $in['tazminat'] === '1', $kkdf, $bsmv);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /** Formülün sayısal çıktıları (tazminatTavan mantıksal). */
    private const CIKTILAR = ['taksit', 'brutOran', 'kkdfOran', 'bsmvOran', 'odenenFaiz', 'kalanVade', 'kalanAnapara', 'isleyenFaiz', 'isleyenVergi',
        'tazminatOran', 'tazminat', 'tazminatHam', 'faizIndirimi', 'tazminatTavan', 'kapama', 'kalanTaksitToplam', 'indirim'];

    /** Sonlu olmayan ya da dilin sayı sınırını (10¹⁸) aşan sayı formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(int|float $x): float
    {
        return is_finite((float) $x) && abs((float) $x) <= 1e18 ? (float) $x : -1.0;
    }

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa null); doğrulama hatası DogrulamaHatasi (InvalidArgumentException) olarak fırlar.
     * @return array<string, mixed>|null
     */
    private static function formul(float $tutar, float $faiz, int $vade, int $odenen, int $gun, string $tur, bool $vergi, string $faizTuru, bool $tazminatVar, float $kkdf, float $bsmv): ?array
    {
        $c = Arac::calistir('erkenkapama', ['tutar' => self::sn($tutar), 'faiz' => self::sn($faiz), 'vade' => self::sn($vade), 'odenen' => self::sn($odenen), 'gun' => self::sn($gun),
            'tur' => $tur, 'vergi' => $vergi ? 1.0 : 0.0, 'faiz_turu' => $faizTuru, 'tazminat_var' => $tazminatVar ? 1.0 : 0.0, 'kkdf' => $kkdf, 'bsmv' => $bsmv]);
        if ($c === null) {
            return null;
        }
        $out = [];
        foreach (self::CIKTILAR as $k) {
            if ($k === 'tazminatTavan' ? !is_bool($c[$k] ?? null) : !is_float($c[$k] ?? null)) {
                Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'erkenkapama', 'cikti' => $k]);
                return null;
            }
            $out[$k] = $c[$k];
        }
        $out['kalanVade'] = (int) $out['kalanVade'];
        return $out;
    }

    /**
     * @return array<string, mixed>
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $tutar, float $faiz, int $vade, int $odenen, int $gun, string $tur, bool $vergi, string $faizTuru, bool $tazminatVar, float $kkdf, float $bsmv): array
    {
        $f = self::formul($tutar, $faiz, $vade, $odenen, $gun, $tur, $vergi, $faizTuru, $tazminatVar, $kkdf, $bsmv);
        if ($f !== null) {
            return $f;
        }
        if (!in_array($tur, self::TURLER, true)) {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        if (!is_finite($tutar) || $tutar <= 0 || $tutar > 1e11) {
            throw new \InvalidArgumentException(self::TUTAR_HATA);
        }
        if (!is_finite($faiz) || $faiz < 0 || $faiz > 20) {
            throw new \InvalidArgumentException(self::FAIZ_HATA);
        }
        if ($vade < 1 || $vade > self::AZAMI_VADE) {
            throw new \InvalidArgumentException(self::VADE_HATA);
        }
        if ($odenen < 0 || $odenen >= $vade) {
            throw new \InvalidArgumentException(self::ODENEN_HATA);
        }
        if ($gun < 0 || $gun > 31) {
            throw new \InvalidArgumentException(self::GUN_HATA);
        }
        if ($tur === 'konut' && !in_array($faizTuru, self::FAIZ_TURLERI, true)) {
            throw new \InvalidArgumentException(self::FAIZ_TURU_HATA);
        }
        $r2 = Num::round2(...);
        // Konut finansmanında KKDF ve BSMV alınmaz; tüketici kredisinde kullanıcı seçimine bağlı.
        $k = $tur === 'tuketici' && $vergi ? $kkdf / 100 : 0.0;
        $b = $tur === 'tuketici' && $vergi ? $bsmv / 100 : 0.0;
        $r = $faiz / 100;
        $rb = $r * (1 + $k + $b);
        $taksit = $r2($rb > 0 ? $tutar * $rb * Us::us(1 + $rb, $vade) / (Us::us(1 + $rb, $vade) - 1) : $tutar / $vade);

        $kalan = $r2($tutar);
        $kalanTaksitToplam = 0.0;
        $kalanAnapara = $kalan;
        $odenenFaiz = 0.0;
        for ($i = 1; $i <= $vade; $i++) {
            if ($i === $odenen + 1) {
                $kalanAnapara = $kalan;
            }
            $fz = $r2($kalan * $r);
            $kk = $r2($fz * $k);
            $bs = $r2($fz * $b);
            $ana = $i === $vade ? $kalan : $r2($taksit - $fz - $kk - $bs);
            $ta = $i === $vade ? $r2($ana + $fz + $kk + $bs) : $taksit;
            if ($i <= $odenen) {
                $odenenFaiz += $fz + $kk + $bs;
            } else {
                $kalanTaksitToplam += $ta;
            }
            $kalan = $r2($kalan - $ana);
        }
        $kalanVade = $vade - $odenen;
        $isleyen = $r2($kalanAnapara * $r * $gun / 30);
        $isleyenKkdf = $r2($isleyen * $k);
        $isleyenBsmv = $r2($isleyen * $b);
        $tazminatOran = 0.0;
        if ($tur === 'konut' && $faizTuru === 'sabit' && $tazminatVar) {
            $tz = self::tazminat();
            $tazminatOran = $kalanVade <= $tz['esik'] ? $tz['kisa'] : $tz['uzun'];
        }
        // Matrah: faiz indirimi yapılmış erken ödenen tutar (kalan anapara + işleyen faiz ve vergileri; md. 37/2).
        $erkenOdenen = $r2($kalanAnapara + $isleyen + $isleyenKkdf + $isleyenBsmv);
        $tazminatHam = $r2($erkenOdenen * $tazminatOran / 100);
        $kalanTaksitToplam = $r2($kalanTaksitToplam);
        // Tavan (TCMB 2020/7 md. 10/4): tazminat yapılacak faiz indirimini aşamaz.
        $faizIndirimi = max(0.0, $r2($kalanTaksitToplam - $erkenOdenen));
        $tazminat = min($tazminatHam, $faizIndirimi);
        $kapama = $r2($erkenOdenen + $tazminat);
        return [
            'taksit' => $taksit,
            'brutOran' => $rb * 100,
            'kkdfOran' => $k * 100,
            'bsmvOran' => $b * 100,
            'odenenFaiz' => $r2($odenenFaiz),
            'kalanVade' => $kalanVade,
            'kalanAnapara' => $kalanAnapara,
            'isleyenFaiz' => $isleyen,
            'isleyenVergi' => $r2($isleyenKkdf + $isleyenBsmv),
            'tazminatOran' => $tazminatOran,
            'tazminat' => $tazminat,
            'tazminatHam' => $tazminatHam,
            'faizIndirimi' => $faizIndirimi,
            'tazminatTavan' => $tazminatHam > $tazminat,
            'kapama' => $kapama,
            'kalanTaksitToplam' => $kalanTaksitToplam,
            'indirim' => $r2($kalanTaksitToplam - $kapama),
        ];
    }
}
