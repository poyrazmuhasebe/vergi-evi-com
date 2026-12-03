<?php
declare(strict_types=1);

namespace App\Tools\Iban;

/**
 * IBAN biçimsel doğrulama (ISO 13616, ISO 7064 MOD 97-10). İstemci karşılığı views/index.php içindeki betiktir (birebir aynı).
 * TR IBAN yapısı: TR + 2 kontrol + 5 banka kodu + 1 rezerv (0) + 16 hesap numarası = 26 karakter.
 */
final class IbanCheck
{
    /**
     * Ülke kodu → IBAN uzunluğu (SWIFT IBAN Registry, 89 ülke). swift.com bakımda olduğundan registry'nin metin kopyası
     * (git.gnunet.org taler/iban-tools registry.txt, ülke güncellemeleri Eylül 2026'ya kadar) ve iban.com ülke tablosuyla
     * karşılaştırıldı; iki kaynak birebir aynı. Kaynak ve kontrol tarihi: 22.11.2026.
     * @var array<string, int>
     */
    public const LENGTHS = [
        'AD' => 24, 'AE' => 23, 'AL' => 28, 'AT' => 20, 'AZ' => 28, 'BA' => 20, 'BE' => 16, 'BG' => 22, 'BH' => 22, 'BI' => 27,
        'BR' => 29, 'BY' => 28, 'CH' => 21, 'CR' => 22, 'CY' => 28, 'CZ' => 24, 'DE' => 22, 'DJ' => 27, 'DK' => 18, 'DO' => 28,
        'EE' => 20, 'EG' => 29, 'ES' => 24, 'FI' => 18, 'FK' => 18, 'FO' => 18, 'FR' => 27, 'GB' => 22, 'GE' => 22, 'GI' => 23,
        'GL' => 18, 'GR' => 27, 'GT' => 28, 'HN' => 28, 'HR' => 21, 'HU' => 28, 'IE' => 22, 'IL' => 23, 'IQ' => 23, 'IS' => 26,
        'IT' => 27, 'JO' => 30, 'KW' => 30, 'KZ' => 20, 'LB' => 28, 'LC' => 32, 'LI' => 21, 'LT' => 20, 'LU' => 20, 'LV' => 21,
        'LY' => 25, 'MC' => 27, 'MD' => 24, 'ME' => 22, 'MK' => 19, 'MN' => 20, 'MR' => 27, 'MT' => 31, 'MU' => 30, 'NI' => 28,
        'NL' => 18, 'NO' => 15, 'OM' => 23, 'PK' => 24, 'PL' => 28, 'PS' => 29, 'PT' => 25, 'QA' => 29, 'RO' => 24, 'RS' => 22,
        'RU' => 33, 'SA' => 24, 'SC' => 31, 'SD' => 18, 'SE' => 24, 'SI' => 19, 'SK' => 24, 'SM' => 27, 'SO' => 23, 'ST' => 25,
        'SV' => 28, 'TL' => 23, 'TN' => 24, 'TR' => 26, 'UA' => 29, 'VA' => 22, 'VG' => 24, 'XK' => 20, 'YE' => 30,
    ];

    /** Boşluk ve tireyi kaldırır, yalnızca ASCII harfleri büyük harfe çevirir (JS ile aynı); baştaki "IBAN" yazısını atar. */
    public static function normalize(string $v): string
    {
        // Ayırıcı kümesi JS ile birebir aynı: ASCII boşluklar, bölünmez boşluk (U+00A0, U+202F) ve tire.
        $s = strtoupper((string) preg_replace('/[ \t\n\r\f\x0B\x{00A0}\x{202F}\-]+/u', '', $v));
        return str_starts_with($s, 'IBAN') ? substr($s, 4) : $s;
    }

    /** 4'lü gruplar: "TR330006100519786457841326" → "TR33 0006 1005 1978 6457 8413 26" */
    public static function format(string $iban): string
    {
        return trim(implode(' ', str_split($iban, 4)));
    }

    /** İlk 4 karakter sona alınır, harfler sayıya çevrilir (A=10 … Z=35). */
    public static function numeric(string $iban): string
    {
        $r = substr($iban, 4) . substr($iban, 0, 4);
        $out = '';
        foreach (str_split($r) as $ch) {
            $out .= ctype_alpha($ch) ? (string) (ord($ch) - 55) : $ch;
        }
        return $out;
    }

    /** Büyük sayının 97'ye bölümünden kalan (hane hane; büyük sayı kütüphanesi gerekmez). */
    public static function mod97(string $digits): int
    {
        $r = 0;
        $len = strlen($digits);
        for ($i = 0; $i < $len; $i++) {
            $r = ($r * 10 + (int) $digits[$i]) % 97;
        }
        return $r;
    }

    /**
     * @return array{iban:string, bicimli:string, gecerli:bool, mesaj:string, uyari:?string, ulke:?string, uzunluk:int,
     *   beklenenUzunluk:?int, kalan:?int, sayisal:?string, bankaKodu:?string, banka:?string, rezerv:?string, hesapNo:?string, bic:?string, bic11:?string}
     * bic / bic11: yalnız geçerli TR IBAN'ında ve banka kodu Banks::BIC listesindeyse (genel müdürlük kodu; bic11 = bic + "XXX").
     * Geçersiz ya da yabancı IBAN'da gösterilmez (yanlış eşleme riski).
     */
    public static function check(string $raw): array
    {
        $n = self::normalize(trim($raw));
        $o = ['iban' => $n, 'bicimli' => self::format($n), 'gecerli' => false, 'mesaj' => '', 'uyari' => null, 'ulke' => null,
            'uzunluk' => strlen($n), 'beklenenUzunluk' => null, 'kalan' => null, 'sayisal' => null,
            'bankaKodu' => null, 'banka' => null, 'rezerv' => null, 'hesapNo' => null, 'bic' => null, 'bic11' => null];
        if ($n === '') {
            $o['mesaj'] = 'IBAN girin.';
            return $o;
        }
        if (!preg_match('/^[A-Z0-9]+$/', $n)) {
            $o['mesaj'] = 'IBAN yalnızca harf ve rakamlardan oluşur; Türkçe karakter veya noktalama içeremez.';
            return $o;
        }
        if (!preg_match('/^[A-Z]{2}\d{2}/', $n)) {
            $o['mesaj'] = 'IBAN iki harfli ülke kodu ve iki haneli kontrol numarasıyla başlamalı (ör. TR12).';
            return $o;
        }
        $ulke = substr($n, 0, 2);
        $o['ulke'] = $ulke;
        $bek = self::LENGTHS[$ulke] ?? null;
        $o['beklenenUzunluk'] = $bek;
        if ($bek === null) {
            $o['mesaj'] = $ulke . ' ülke kodu, aracın kullandığı SWIFT IBAN ülke listesinde yok. Ülke kodunu kontrol edin.';
            return $o;
        }
        if (strlen($n) !== $bek) {
            $o['mesaj'] = ($ulke === 'TR' ? 'IBAN' : $ulke . ' IBAN\'ı') . ' ' . $bek . ' karakter olmalı. Girdiğiniz değer ' . strlen($n) . ' karakter.';
            return $o;
        }
        if ($ulke === 'TR' && !preg_match('/^TR\d{24}$/', $n)) {
            $o['mesaj'] = 'TR IBAN\'ında ülke kodundan sonra yalnızca rakam bulunur.';
            return $o;
        }
        $o['sayisal'] = self::numeric($n);
        $o['kalan'] = self::mod97($o['sayisal']);
        $o['gecerli'] = $o['kalan'] === 1;
        if ($ulke === 'TR') {
            $o['bankaKodu'] = substr($n, 4, 5);
            $o['banka'] = Banks::name($o['bankaKodu']);
            $o['rezerv'] = $n[9];
            $o['hesapNo'] = substr($n, 10);
            if ($o['gecerli'] && ($bic = Banks::bic($o['bankaKodu'])) !== null) {
                $o['bic'] = $bic;
                $o['bic11'] = $bic . 'XXX';
            }
            if ($o['rezerv'] !== '0') {
                $o['uyari'] = 'TR IBAN\'ında 10. karakter (rezerv alanı) normalde 0\'dır; burada ' . $o['rezerv'] . ' yazılmış.';
            }
        }
        $o['mesaj'] = $o['gecerli']
            ? 'IBAN kontrol basamakları doğru.'
            : 'Kontrol basamakları tutmuyor (mod 97 sonucu ' . $o['kalan'] . ', 1 olmalı). IBAN\'da yazım hatası olabilir.';
        return $o;
    }
}
