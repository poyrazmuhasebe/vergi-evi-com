<?php
declare(strict_types=1);

namespace App\Tools\Dovizcevirici;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;

/**
 * Döviz çevirici — TCMB gösterge kurlarıyla, seçilen tarih ve kur türünde TL çapraz çevirme (bilgilendirme amaçlı).
 *
 *   birim kaynak kur = kaynak kuru / kaynak birimi (JPY gibi 100 birimlik kotasyonlar); TL için 1
 *   TL karşılığı      = kuruş(tutar × birim kaynak kur)
 *   sonuç             = kuruş(tutar × birim kaynak kur / birim hedef kur)
 *   çapraz kur        = yuvarla_tam(birim kaynak kur / birim hedef kur; 6), ters kur = tersi
 *
 * Kurlar TcmbKur ile sunucuda çekilir ve formüle `kaynak: kod` girdisi olarak verilir (formül ağ göremez). Kur yoksa/alınamazsa
 * hesap yapılmaz, açık hata gösterilir; kur uydurulmaz. Formül sistemi: yayında sürüm varsa doğrulama ve tutarlar formülden
 * (formul.json), yoksa/hata verirse kod() (yedek) aynı sırayla. assets/js/tools/dovizcevirici.js birebir tekrarlar.
 */
final class Calculator
{
    /** Kod → ad (TCMB'nin bugün yayımladığı liste + TL). */
    public const DOVIZLER = [
        'TRY' => 'Türk lirası', 'USD' => 'ABD doları', 'EUR' => 'Euro', 'GBP' => 'İngiliz sterlini', 'CHF' => 'İsviçre frangı',
        'JPY' => 'Japon yeni', 'CAD' => 'Kanada doları', 'AUD' => 'Avustralya doları', 'DKK' => 'Danimarka kronu', 'SEK' => 'İsveç kronu',
        'NOK' => 'Norveç kronu', 'SAR' => 'Suudi Arabistan riyali', 'KWD' => 'Kuveyt dinarı', 'AED' => 'BAE dirhemi', 'QAR' => 'Katar riyali',
        'RON' => 'Rumen leyi', 'RUB' => 'Rus rublesi', 'CNY' => 'Çin yuanı', 'PKR' => 'Pakistan rupisi', 'KRW' => 'Güney Kore wonu',
        'AZN' => 'Azerbaycan manatı', 'KZT' => 'Kazakistan tengesi', 'XDR' => 'Özel çekme hakkı (SDR)',
    ];
    public const CIKTILAR = ['tl_tutari', 'sonuc', 'capraz_kur', 'ters_kur'];
    /** Hata alanı → form alanı (getCode sırası). */
    public const ALANLAR = ['tutar', 'tarih', 'kaynak', 'hedef', 'tur'];
    public const AZAMI_TUTAR = 1e12;
    public const AZAMI_KUR = 1e6;

    /** Zorunlu sayı: boş, sayı olmayan, sonsuz ya da 10¹⁸'i aşan → −1 (doğrulama hatası). */
    private static function zorunlu(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * @param array<string, float> $f tutar, kaynak_kur, kaynak_birim, hedef_kur, hedef_birim
     * @return array<string, float>
     * @throws \InvalidArgumentException (kod: ALANLAR sırası)
     */
    public static function hesapla(array $f): array
    {
        try {
            $r = Arac::sayilar('dovizcevirici', $f, self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        return $r ?? self::kod($f);
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'tutar' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float> $f
     * @return array<string, float>
     */
    public static function kod(array $f): array
    {
        if (!($f['tutar'] > 0 && $f['tutar'] <= self::AZAMI_TUTAR)) {
            self::hata('Çevrilecek tutarı girin; 0\'dan büyük olmalı.', 'tutar');
        }
        if (!($f['kaynak_kur'] > 0 && $f['kaynak_kur'] <= self::AZAMI_KUR && $f['kaynak_birim'] >= 1 && $f['kaynak_birim'] <= 10000)) {
            self::hata('Kaynak döviz için geçerli bir TCMB kuru yok.', 'kaynak');
        }
        if (!($f['hedef_kur'] > 0 && $f['hedef_kur'] <= self::AZAMI_KUR && $f['hedef_birim'] >= 1 && $f['hedef_birim'] <= 10000)) {
            self::hata('Hedef döviz için geçerli bir TCMB kuru yok.', 'hedef');
        }
        $birimKaynak = $f['kaynak_kur'] / $f['kaynak_birim'];
        $birimHedef = $f['hedef_kur'] / $f['hedef_birim'];
        $tlHam = $f['tutar'] * $birimKaynak;
        return [
            'tl_tutari' => Num::round2($tlHam),
            'sonuc' => Num::round2($tlHam / $birimHedef),
            'capraz_kur' => round($birimKaynak / $birimHedef, 6),
            'ters_kur' => round($birimHedef / $birimKaynak, 6),
        ];
    }

    /**
     * Form değerleri (metin) → seçimler. Seçim dışı değerler varsayılana döner.
     * @param array<string, mixed> $q
     * @return array{tarih:string, esas:string, tutar:string, kaynak:string, hedef:string, tur:string}
     */
    public static function girdi(array $q, string $bugun): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $sec = static fn (string $k, array $liste, string $d): string => in_array($s($k), $liste, true) ? $s($k) : $d;
        return [
            'tarih' => ($q['tarih'] ?? null) === null ? $bugun : $s('tarih'),
            'esas' => $sec('esas', TcmbKur::ESASLAR, 'ilan'),
            'tutar' => $s('tutar'),
            'kaynak' => $sec('kaynak', array_keys(self::DOVIZLER), 'USD'),
            'hedef' => $sec('hedef', array_keys(self::DOVIZLER), 'TRY'),
            'tur' => $sec('tur', array_keys(TcmbKur::TURLER), 'doviz_alis'),
        ];
    }

    /**
     * Seçilen dövizin kuru: [kur, birim] ya da hata mesajı (metin).
     * @param array<string, array> $kurlar
     * @return array{0: float, 1: float}|string
     */
    public static function kurBul(array $kurlar, string $kod, string $tur, string $tarih): array|string
    {
        if ($kod === 'TRY') {
            return [1.0, 1.0];
        }
        $ad = self::DOVIZLER[$kod] ?? $kod;
        if (!isset($kurlar[$kod])) {
            return TcmbKur::dmy($tarih) . ' tarihli TCMB listesinde ' . $ad . ' (' . $kod . ') yok.';
        }
        $v = $kurlar[$kod][$tur] ?? null;
        if (!is_float($v)) {
            return 'TCMB, ' . TcmbKur::dmy($tarih) . ' tarihinde ' . $ad . ' için ' . mb_strtolower(TcmbKur::TURLER[$tur][1]) . ' kuru ilan etmedi; başka bir kur türü seçin.';
        }
        return [$v, (float) $kurlar[$kod]['birim']];
    }

    /**
     * Form sorgusu (JS kapalı yol ve paylaşılan bağlantı). Kur yalnız tutar gönderildiğinde çekilir.
     * @param array<string, mixed> $q
     * @return array{in: array, sonuc: ?array, gun: ?array, f: ?array, hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q, ?string $bugun = null): array
    {
        $in = self::girdi($q, $bugun ?? TcmbKur::bugun());
        $bos = ['in' => $in, 'sonuc' => null, 'gun' => null, 'f' => null, 'hata' => null, 'hataAlan' => ''];
        if (($q['tutar'] ?? null) === null) {
            return $bos;
        }
        $hata = static fn (string $m, string $alan, ?array $gun = null): array => ['hata' => $m, 'hataAlan' => $alan, 'gun' => $gun] + $bos;
        $tutar = Num::parse($in['tutar']);
        if ($tutar === null) {
            return $hata('Çevrilecek tutarı girin; 0\'dan büyük olmalı.', 'tutar');
        }
        $th = TcmbKur::tarihHatasi($in['tarih']);
        if ($th !== null) {
            return $hata($th, 'tarih');
        }
        $gun = null;
        $kurlar = [];
        $kurTarihi = $in['tarih'];
        if ($in['kaynak'] !== 'TRY' || $in['hedef'] !== 'TRY') {
            $gun = TcmbKur::gun($in['tarih'], $in['esas']);
            if ($gun['tarih'] === null) {
                return $hata((string) $gun['mesaj'], 'tarih', $gun);
            }
            $kurlar = $gun['kurlar'];
            $kurTarihi = $gun['tarih'];
        }
        $k = self::kurBul($kurlar, $in['kaynak'], $in['tur'], $kurTarihi);
        if (is_string($k)) {
            return $hata($k, isset($kurlar[$in['kaynak']]) || $in['kaynak'] === 'TRY' ? 'tur' : 'kaynak', $gun);
        }
        $h = self::kurBul($kurlar, $in['hedef'], $in['tur'], $kurTarihi);
        if (is_string($h)) {
            return $hata($h, isset($kurlar[$in['hedef']]) ? 'tur' : 'hedef', $gun);
        }
        $f = ['tutar' => self::zorunlu($tutar), 'kaynak_kur' => $k[0], 'kaynak_birim' => $k[1], 'hedef_kur' => $h[0], 'hedef_birim' => $h[1]];
        try {
            return ['sonuc' => self::hesapla($f), 'f' => $f, 'gun' => $gun] + $bos;
        } catch (\InvalidArgumentException $e) {
            return $hata($e->getMessage(), self::ALANLAR[$e->getCode()] ?? 'tutar', $gun);
        }
    }
}
