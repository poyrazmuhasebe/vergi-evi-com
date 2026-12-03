<?php
declare(strict_types=1);

namespace App\Tools\Yaziyla;

/**
 * Para tutarını Türkçe yazıya çevirir: "Yalnız bin iki yüz otuz dört Türk lirası elli kuruş".
 *
 * - Tutar metin olarak çözümlenir (kayan nokta kullanılmaz): en fazla 999.999.999.999.999,99 TL.
 * - Kuruş iki haneye yuvarlanır (üçüncü hane 5 ve üzeri yukarı); 0,995 → 1 Türk lirası.
 * - TDK yazımı: sayılar ayrı yazılır ("iki yüz", "bin iki yüz"); 100 "yüz", 1.000 "bin" (bir bin değil).
 * - Lira kısmı sıfırsa yalnızca kuruş yazılır ("elli kuruş"); kuruş sıfırsa kuruş yazılmaz.
 * Seçenekler: yalniz (önek), bitisik (kelimeler bitişik, her kelime büyük harfle), buyuk (tümü büyük harf),
 * birim 'uzun' (Türk lirası / kuruş) | 'kisa' (TL / Kr.).
 * Aynı kurallar app/tools/yaziyla/views/index.php içindeki betikte birebir tekrarlanır.
 */
final class Converter
{
    private const BIRLER = ['', 'bir', 'iki', 'üç', 'dört', 'beş', 'altı', 'yedi', 'sekiz', 'dokuz'];
    private const ONLAR = ['', 'on', 'yirmi', 'otuz', 'kırk', 'elli', 'altmış', 'yetmiş', 'seksen', 'doksan'];
    private const OLCEK = ['', 'bin', 'milyon', 'milyar', 'trilyon'];
    public const AZAMI_HANE = 15;
    public const AZAMI_UZUNLUK = 40;
    public const UZUNLUK_HATA = 'Tutar en fazla 40 karakter olabilir.';

    /**
     * Türkçe biçimli tutarı [lira, kuruş] olarak çözer. "1.234,5" → [1234, 50] · "1234.50" → [1234, 50]
     * @return array{0:int, 1:int}
     * @throws \InvalidArgumentException
     */
    public static function parse(string $girdi): array
    {
        $s = preg_replace('/\s+/u', '', $girdi) ?? '';
        $s = preg_replace('/(₺|TL|tl)$/u', '', $s) ?? '';
        if ($s === '') {
            throw new \InvalidArgumentException('Yazıya çevrilecek tutarı girin.');
        }
        if (str_starts_with($s, '-')) {
            throw new \InvalidArgumentException('Negatif tutar yazıya çevrilemez.');
        }
        if (str_contains($s, ',')) {
            $s = str_replace(',', '.', str_replace('.', '', $s));
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }
        if (!preg_match('/^(\d*)(?:\.(\d*))?$/', $s, $m) || !preg_match('/\d/', $s)) {
            throw new \InvalidArgumentException('Tutarı yalnızca rakam, binlik için nokta ve kuruş için virgülle girin (ör. 1.234,50).');
        }
        $tam = ltrim($m[1], '0');
        $ond = ($m[2] ?? '') . '000';
        if (strlen($tam) > self::AZAMI_HANE) {
            throw new \InvalidArgumentException('En fazla 999 trilyon TL\'ye kadar tutarlar yazıya çevrilebilir.');
        }
        $lira = $tam === '' ? 0 : (int) $tam;
        $kurus = (int) substr($ond, 0, 2) + ((int) $ond[2] >= 5 ? 1 : 0);
        if ($kurus === 100) {
            $kurus = 0;
            $lira++;
        }
        if ($lira > 999999999999999) {
            throw new \InvalidArgumentException('En fazla 999 trilyon TL\'ye kadar tutarlar yazıya çevrilebilir.');
        }
        return [$lira, $kurus];
    }

    /** 0–999.999.999.999.999 arası tam sayının kelimeleri. 0 → ['sıfır'] */
    public static function kelimeler(int $n): array
    {
        if ($n < 0 || $n > 999999999999999) {
            throw new \InvalidArgumentException('Sayı aralık dışında.');
        }
        if ($n === 0) {
            return ['sıfır'];
        }
        $gruplar = [];
        while ($n > 0) {
            $gruplar[] = $n % 1000;
            $n = intdiv($n, 1000);
        }
        $out = [];
        for ($i = count($gruplar) - 1; $i >= 0; $i--) {
            $g = $gruplar[$i];
            if ($g === 0) {
                continue;
            }
            if (!($i === 1 && $g === 1)) {      // 1.000 → "bin", "bir bin" değil
                array_push($out, ...self::uclu($g));
            }
            if ($i > 0) {
                $out[] = self::OLCEK[$i];
            }
        }
        return $out;
    }

    /** @return list<string> 1–999 */
    private static function uclu(int $g): array
    {
        $out = [];
        $y = intdiv($g, 100);
        $o = intdiv($g % 100, 10);
        $b = $g % 10;
        if ($y > 0) {
            if ($y > 1) {
                $out[] = self::BIRLER[$y];
            }
            $out[] = 'yüz';
        }
        if ($o > 0) {
            $out[] = self::ONLAR[$o];
        }
        if ($b > 0) {
            $out[] = self::BIRLER[$b];
        }
        return $out;
    }

    /**
     * @param array{yalniz?:bool, bitisik?:bool, buyuk?:bool, birim?:string} $opt
     */
    public static function yaz(int $lira, int $kurus, array $opt = []): string
    {
        if ($kurus < 0 || $kurus > 99) {
            throw new \InvalidArgumentException('Kuruş 0 ile 99 arasında olmalıdır.');
        }
        $kisa = ($opt['birim'] ?? 'uzun') === 'kisa';
        $t = ($opt['yalniz'] ?? true) ? ['Yalnız'] : [];
        if ($lira > 0 || $kurus === 0) {
            array_push($t, ...self::kelimeler($lira));
            array_push($t, ...($kisa ? ['TL'] : ['Türk', 'lirası']));
        }
        if ($kurus > 0) {
            array_push($t, ...self::kelimeler($kurus));
            $t[] = $kisa ? 'Kr.' : 'kuruş';
        }
        if (!empty($opt['bitisik'])) {
            $s = implode('', array_map([self::class, 'ilkBuyuk'], $t));
        } else {
            $s = self::ilkBuyuk(implode(' ', $t));
        }
        return !empty($opt['buyuk']) ? self::buyuk($s) : $s;
    }

    /** Girdi metnini doğrudan yazıya çevirir. */
    public static function cevir(string $girdi, array $opt = []): string
    {
        [$lira, $kurus] = self::parse($girdi);
        return self::yaz($lira, $kurus, $opt);
    }

    /** Türkçe büyük harf: i → İ, ı → I. */
    public static function buyuk(string $s): string
    {
        return mb_strtoupper(strtr($s, ['i' => 'İ', 'ı' => 'I']), 'UTF-8');
    }

    private static function ilkBuyuk(string $s): string
    {
        return $s === '' ? '' : self::buyuk(mb_substr($s, 0, 1, 'UTF-8')) . mb_substr($s, 1, null, 'UTF-8');
    }
}
