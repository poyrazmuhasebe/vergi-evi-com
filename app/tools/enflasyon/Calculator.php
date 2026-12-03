<?php
declare(strict_types=1);

namespace App\Tools\Enflasyon;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Us;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;
use App\Core\Yiufe;

/**
 * Enflasyon hesabı (paranın bugünkü değeri): iki ay arasındaki fiyat endeksi oranıyla tutar güncelleme.
 *
 * TCMB "Enflasyon Hesaplayıcı" yöntemi: aynı serinin aylık endeks DÜZEYLERİ oranlanır (aylık yüzde değişimler zincirlenmez —
 * TÜİK bülteni oranları 2 haneye yuvarladığı için zincir sapar).
 *   katsayı           k = E(bitiş) / E(başlangıç)                       (ara hesapta yuvarlama yok)
 *   güncel tutar        = yuvarla(tutar × k, 2)                          (kuruş; Num::round2)
 *   dönem enflasyonu    = (k − 1) × 100
 *   alım gücü kaybı     = (1 − 1 / k) × 100
 *   yıllık ortalama     = (k^(12 / ay sayısı) − 1) × 100                 (yalnız ay sayısı ≥ 12; gerçel üs Us::us)
 *   reel değişim        = ((1 + oran / 100) / k − 1) × 100               (Fisher; oran = zam ya da nominal getiri, isteğe bağlı)
 * Başlangıç bitişten sonra olabilir (geçmiş değere indirgeme, k < 1).
 *
 * Endeksler: TÜFE (2025=100; Yıllık Parametreler → enflasyon_tufe_tablosu, kod varsayılanı tufe.php) ve Yİ-ÜFE (2003=100; ortak
 * yiufe_tablosu, App\Core\Yiufe). İkisi de "YYYY-AA": endeks JSON'u, Yiufe::parse ile okunur.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/enflasyon/formul.json; seçilen
 * ayların endeks değerlerini bu sınıf tablodan okuyup "parametre" girdisi olarak verir, ay tabloda yoksa 0); yoksa ya da formül hata
 * verirse aşağıdaki kod (yedek) çalışır. Aynı hesap assets/js/tools/enflasyon.js'te.
 */
final class Calculator
{
    public const ENDEKSLER = ['tufe' => 'TÜFE (tüketici fiyatları)', 'yiufe' => 'Yİ-ÜFE (yurt içi üretici fiyatları)'];
    public const ENDEKS_KISA = ['tufe' => 'TÜFE (2025=100)', 'yiufe' => 'Yİ-ÜFE (2003=100)'];
    public const TUFE_KEY = 'enflasyon_tufe_tablosu';
    public const AZAMI_TUTAR = 1e13;
    /** 1 YTL = 1.000.000 TL (5083 s. Kanun, 01.01.2005): bu aydan önceki tutarlar YTL/TL cinsinden girilmeli. */
    public const YTL_AYI = '2005-01';
    /** Hata alanı kodu → form alanı. */
    public const ALANLAR = [1 => 'tutar', 2 => 'bas_ay', 3 => 'bit_ay', 4 => 'getiri'];

    public static function tufeVarsayilan(): string
    {
        return require __DIR__ . '/tufe.php';
    }

    /** @return array<string, float> "YYYY-AA" => endeks (aya göre artan); TÜFE ayarı bozuk/boşsa kod varsayılanı */
    public static function tufe(?string $json = null): array
    {
        $json ??= Tax::get(self::TUFE_KEY, self::tufeVarsayilan());
        return Yiufe::parse($json) ?: Yiufe::parse(self::tufeVarsayilan());
    }

    /** @return array{tufe: array<string, float>, yiufe: array<string, float>} */
    public static function tablolar(): array
    {
        return ['tufe' => self::tufe(), 'yiufe' => Yiufe::all()];
    }

    /** Yıl ve ay alanlarından "YYYY-AA" (geçersizse null). */
    public static function ayKodu(string $yil, string $ay): ?string
    {
        if (!preg_match('/^\d{4}$/D', $yil) || !preg_match('/^\d{1,2}$/D', $ay) || (int) $ay < 1 || (int) $ay > 12) {
            return null;
        }
        $ym = sprintf('%04d-%02d', (int) $yil, (int) $ay);
        return Yiufe::validYm($ym) ? $ym : null;
    }

    /**
     * Form/sorgu girdisi → sonuç.
     * @param array<string, mixed> $q tutar, endeks, bas_ay, bas_yil, bit_ay, bit_yil, getiri
     * @param array{tufe: array<string, float>, yiufe: array<string, float>} $tablolar
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool, bilgi: ?string}
     */
    public static function sorgu(array $q, array $tablolar): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $endeks = isset(self::ENDEKSLER[$s('endeks')]) ? $s('endeks') : 'tufe';
        $son = (string) array_key_last($tablolar['tufe']);
        $onceki = Yiufe::addMonths($son, -12);
        $in = [
            'tutar' => $s('tutar'), 'endeks' => $endeks, 'getiri' => $s('getiri'),
            'bas_ay' => $s('bas_ay') !== '' ? $s('bas_ay') : (string) (int) substr($onceki, 5, 2),
            'bas_yil' => $s('bas_yil') !== '' ? $s('bas_yil') : substr($onceki, 0, 4),
            'bit_ay' => $s('bit_ay') !== '' ? $s('bit_ay') : (string) (int) substr($son, 5, 2),
            'bit_yil' => $s('bit_yil') !== '' ? $s('bit_yil') : substr($son, 0, 4),
        ];
        if ($in['tutar'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false, 'bilgi' => null];
        }
        $tablo = $tablolar[$endeks];
        // Hesapta gönderilen değerler kullanılır (varsayılan aylar yalnız boş formun gösterimi içindir): eksik ay/yıl → endeks yok hatası
        $bas = self::ayKodu($s('bas_yil'), $s('bas_ay'));
        $bit = self::ayKodu($s('bit_yil'), $s('bit_ay'));
        $getiri = $in['getiri'] === '' ? null : Num::parse($in['getiri']);
        $bilgi = self::yayimBilgisi($bit, $tablo);
        try {
            $sonuc = self::hesapla(Num::parse($in['tutar']), $bas, $bit, $endeks, $getiri, $tablo);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true, 'bilgi' => null];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'tutar'], 'dolu' => true,
                'bilgi' => $e->getCode() === 3 ? $bilgi : null];
        }
    }

    /** Bitiş ayı tablonun son ayından sonraysa beklenen yayım bilgisi ("Kasım 2026 verisi 03.12.2026 tarihinde (beklenen) yayımlanır."). */
    public static function yayimBilgisi(?string $ym, array $tablo): ?string
    {
        $son = (string) array_key_last($tablo);
        if ($ym === null || $son === '' || strcmp($ym, $son) <= 0) {
            return null;
        }
        $sonraki = Yiufe::addMonths($son, 1);
        $t = Yiufe::beklenenYayim($sonraki);
        return 'Tablodaki son veri ' . Yiufe::label($son) . '. ' . Yiufe::label($sonraki) . ' verisi ' . substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.'
            . substr($t, 0, 4) . ' tarihinde (beklenen) yayımlanır.';
    }

    /** Boş, sonlu olmayan ya da dilin sayı sınırını aşan sayı formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /** Formülün sayısal çıktıları. */
    public const CIKTILAR = ['katsayi', 'guncel', 'fark', 'enflasyon', 'alimGucuKaybi', 'aySayisi', 'yillik', 'reel'];

    /**
     * Calculator::hesapla'nın formüle verdiği girdi (testler de kullanır).
     * @param array<string, float> $tablo
     * @return array<string, float>
     */
    public static function formulGirdisi(?float $tutar, ?string $bas, ?string $bit, ?float $getiri, array $tablo): array
    {
        return [
            'tutar' => self::sn($tutar),
            'bas_yil' => $bas === null ? 0.0 : (float) substr($bas, 0, 4), 'bas_ay' => $bas === null ? 0.0 : (float) substr($bas, 5, 2),
            'bit_yil' => $bit === null ? 0.0 : (float) substr($bit, 0, 4), 'bit_ay' => $bit === null ? 0.0 : (float) substr($bit, 5, 2),
            'endeks_bas' => $bas !== null ? ($tablo[$bas] ?? 0.0) : 0.0,
            'endeks_bit' => $bit !== null ? ($tablo[$bit] ?? 0.0) : 0.0,
            'getiri_var' => $getiri === null ? 0.0 : 1.0,
            // sayı olmayan oran aralık dışı bir sayıya çevrilir (aynı hata); sonsuz oran da aralık dışı
            'getiri' => $getiri === null ? 0.0 : (is_nan($getiri) ? -1000.0 : (is_finite($getiri) ? max(-1e15, min(1e15, $getiri)) : -1000.0)),
        ];
    }

    /** @return array<string, float>|null */
    private static function formul(array $girdi): ?array
    {
        try {
            $c = Arac::calistir('enflasyon', $girdi);
        } catch (DogrulamaHatasi $e) {
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod === false ? 1 : $kod);
        }
        if ($c === null) {
            return null;
        }
        $out = [];
        foreach (self::CIKTILAR as $k) {
            if (!is_float($c[$k] ?? null)) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'enflasyon', 'cikti' => $k]);
                return null;
            }
            $out[$k] = $c[$k];
        }
        return $out;
    }

    /**
     * @param array<string, float> $tablo seçilen endeksin tablosu
     * @return array{tutar: float, endeks: string, bas: string, bit: string, endeksBas: float, endeksBit: float, getiri: ?float,
     *   katsayi: float, guncel: float, fark: float, enflasyon: float, alimGucuKaybi: float, aySayisi: int, yillik: ?float, reel: ?float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(?float $tutar, ?string $bas, ?string $bit, string $endeks, ?float $getiri, array $tablo): array
    {
        $g = self::formulGirdisi($tutar, $bas, $bit, $getiri, $tablo);
        $f = self::formul($g);
        if ($f === null) {
            if (!($g['tutar'] > 0) || $g['tutar'] > self::AZAMI_TUTAR) {
                throw new \InvalidArgumentException('Tutarı girin (0\'dan büyük, ondalık için virgül: 10.000,00).', 1);
            }
            if (!($g['endeks_bas'] > 0)) {
                throw new \InvalidArgumentException('Başlangıç ayının endeksi tabloda yok; yayımlanmış bir ay seçin.', 2);
            }
            if (!($g['endeks_bit'] > 0)) {
                throw new \InvalidArgumentException('Bitiş ayının endeksi tabloda yok (henüz yayımlanmamış olabilir); yayımlanmış bir ay seçin.', 3);
            }
            if ($g['getiri_var'] === 1.0 && !($g['getiri'] > -100 && $g['getiri'] <= 10000)) {
                throw new \InvalidArgumentException('Zam ya da getiri oranı -100 ile 10.000 arasında olmalıdır (%-100 hariç).', 4);
            }
            $k = $g['endeks_bit'] / $g['endeks_bas'];
            $guncel = Num::round2($g['tutar'] * $k);
            $ay = ($g['bit_yil'] - $g['bas_yil']) * 12 + $g['bit_ay'] - $g['bas_ay'];
            $f = [
                'katsayi' => $k,
                'guncel' => $guncel,
                'fark' => $guncel - $g['tutar'],
                'enflasyon' => ($k - 1) * 100,
                'alimGucuKaybi' => (1 - 1 / $k) * 100,
                'aySayisi' => $ay,
                'yillik' => $ay >= 12 ? (Us::us($k, 12 / $ay) - 1) * 100 : 0.0,
                'reel' => $g['getiri_var'] === 1.0 ? ((1 + $g['getiri'] / 100) / $k - 1) * 100 : 0.0,
            ];
        }
        return [
            'tutar' => (float) $tutar, 'endeks' => $endeks, 'bas' => (string) $bas, 'bit' => (string) $bit,
            'endeksBas' => $g['endeks_bas'], 'endeksBit' => $g['endeks_bit'], 'getiri' => $getiri,
            'katsayi' => $f['katsayi'], 'guncel' => $f['guncel'], 'fark' => $f['fark'], 'enflasyon' => $f['enflasyon'],
            'alimGucuKaybi' => $f['alimGucuKaybi'], 'aySayisi' => (int) $f['aySayisi'],
            'yillik' => $f['aySayisi'] >= 12 ? $f['yillik'] : null, 'reel' => $getiri === null ? null : $f['reel'],
        ];
    }
}
