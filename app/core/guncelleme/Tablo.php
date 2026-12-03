<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * JSON tablo parametreleri (nesne: {"2026-10": 140.77, …}; liste/tarihçe: [["2025-12-20", 38.75, 39.75], …]) için yardımcılar.
 * Satır ekleme metni korur: mevcut biçim (satır başına bir kayıt / yıl başına satır / tek satır) bozulmadan sona eklenir;
 * var olan bir satırın değiştirilmesi (yalnız yönetici onayıyla) tabloyu yeniden yazar. Her işlem sonunda çözülen sonuç
 * beklenen diziyle karşılaştırılır; tutmazsa yazılmaz.
 */
final class Tablo
{
    /** @return array{0: array, 1: bool} [çözülmüş tablo, liste mi] */
    public static function coz(string $metin): array
    {
        $d = json_decode($metin, true);
        if (!is_array($d)) {
            throw new GuncellemeHatasi('Mevcut tablo geçerli JSON değil; otomatik güncelleme yapılamaz.', 422);
        }
        return [$d, $d === [] ? false : array_is_list($d)];
    }

    /**
     * Satır anahtarı => değer haritası (liste tabloda anahtar = satırın ilk öğesi).
     * @return array<string, mixed>
     */
    public static function harita(array $tablo, bool $liste): array
    {
        if (!$liste) {
            return array_combine(array_map('strval', array_keys($tablo)), array_values($tablo));
        }
        $out = [];
        foreach ($tablo as $r) {
            if (is_array($r) && isset($r[0]) && is_scalar($r[0])) {
                $out[(string) $r[0]] = $r;
            }
        }
        return $out;
    }

    /**
     * Satırları uygular ve yeni metni döndürür.
     * @param array<string, mixed> $satirlar anahtar => değer (liste tabloda değer satırın tamamı)
     */
    public static function uygula(string $metin, array $satirlar): string
    {
        [$tablo, $liste] = self::coz($metin);
        $harita = self::harita($tablo, $liste);
        $beklenen = $tablo;
        $yeniler = [];
        $degisen = false;
        foreach ($satirlar as $k => $v) {
            $k = (string) $k;
            if (array_key_exists($k, $harita)) {
                $degisen = true;
                if ($liste) {
                    foreach ($beklenen as $i => $r) {
                        if (is_array($r) && (string) ($r[0] ?? '') === $k) {
                            $beklenen[$i] = $v;
                        }
                    }
                } else {
                    $beklenen[$k] = $v;
                }
            } else {
                $yeniler[$k] = $v;
                if ($liste) {
                    $beklenen[] = $v;
                } else {
                    $beklenen[$k] = $v;
                }
            }
        }
        if ($liste) {
            usort($beklenen, static fn ($a, $b) => strcmp((string) ($a[0] ?? ''), (string) ($b[0] ?? '')));
        }
        $yeni = $degisen ? self::yenidenYaz($beklenen, $liste, $metin) : self::sonaEkle($metin, $yeniler, $liste);
        if (json_decode($yeni, true) != $beklenen) {
            throw new GuncellemeHatasi('Tablo güncellemesi doğrulanamadı; hiçbir şey yazılmadı.', 422);
        }
        return $yeni;
    }

    /** @param array<string, mixed> $yeniler */
    private static function sonaEkle(string $metin, array $yeniler, bool $liste): string
    {
        if ($yeniler === []) {
            return $metin;
        }
        ksort($yeniler, SORT_STRING);
        $kapanis = $liste ? ']' : '}';
        $p = strrpos($metin, $kapanis);
        if ($p === false) {
            throw new GuncellemeHatasi('Tablo biçimi tanınmadı.', 422);
        }
        $govde = rtrim(substr($metin, 0, $p));
        $son = substr($metin, strlen($govde)); // kapanıştan önceki boşluk/satır sonu korunur
        $bos = str_ends_with($govde, $liste ? '[' : '{');
        $satirSayisi = substr_count($govde, "\n");
        [$tablo] = self::coz($metin);
        $tekSatir = $satirSayisi > 0 && $satirSayisi >= count($tablo) - 1; // her kayıt kendi satırında
        $boslukluAnahtar = str_contains($govde, '": ');
        $sonAnahtar = $liste ? (string) (end($tablo)[0] ?? '') : (string) array_key_last($tablo);
        $ek = '';
        foreach ($yeniler as $k => $v) {
            $ayirici = $bos ? '' : ',';
            $yeniSatir = $tekSatir || ($satirSayisi > 0 && substr($k, 0, 4) !== substr($sonAnahtar, 0, 4));
            $deger = self::kodla($v, $boslukluAnahtar);
            $ek .= $ayirici . ($yeniSatir ? "\n" : '') . ($liste ? $deger : json_encode((string) $k, JSON_UNESCAPED_UNICODE) . ($boslukluAnahtar ? ': ' : ':') . $deger);
            $bos = false;
            $sonAnahtar = $k;
        }
        return $govde . $ek . $son;
    }

    private static function kodla(mixed $v, bool $bosluklu): string
    {
        $s = (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        if (is_array($v) && $bosluklu) {
            $s = (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $s = preg_replace('/,(?=(?:[^"]*"[^"]*")*[^"]*$)/', ', ', $s) ?? $s;
        }
        return $s;
    }

    private static function yenidenYaz(array $tablo, bool $liste, string $eski): string
    {
        $satirli = str_contains($eski, "\n");
        $f = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if (!$satirli) {
            return (string) json_encode($tablo, $f);
        }
        $parca = [];
        foreach ($tablo as $k => $v) {
            $parca[] = $liste ? json_encode($v, $f) : json_encode((string) $k, $f) . ': ' . json_encode($v, $f);
        }
        return ($liste ? "[\n" : "{\n") . implode(",\n", $parca) . ($liste ? "\n]" : "\n}");
    }

    /**
     * İki değer aynı mı? Sayılar daha az basamaklı olanın duyarlığında karşılaştırılır (110.386963 ≈ 110.39);
     * diziler öğe öğe.
     */
    public static function esit(mixed $a, mixed $b): bool
    {
        if (is_array($a) || is_array($b)) {
            if (!is_array($a) || !is_array($b) || count($a) !== count($b) || array_keys($a) !== array_keys($b)) {
                return false;
            }
            foreach ($a as $k => $v) {
                if (!self::esit($v, $b[$k])) {
                    return false;
                }
            }
            return true;
        }
        if (is_numeric($a) && is_numeric($b) && !is_bool($a) && !is_bool($b)) {
            $basamak = min(self::basamak($a), self::basamak($b));
            // En az 2 ondalıkta yuvarlama farkı tolere edilir (endeks tabloları); daha kaba değerlerde birebir eşitlik aranır.
            return abs((float) $a - (float) $b) < ($basamak >= 2 ? 0.5 * 10 ** (-$basamak) : 0) + 1e-9;
        }
        return $a === $b;
    }

    private static function basamak(mixed $v): int
    {
        $s = is_string($v) ? trim($v) : Sonuc::sayi($v);
        $p = strpos($s, '.');
        return $p === false ? 0 : strlen($s) - $p - 1;
    }

    /** "YYYY-AA" sonraki ay; biçim değilse null. */
    public static function sonrakiAy(string $ay): ?string
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $ay, $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
            return null;
        }
        $y = (int) $m[1];
        $a = (int) $m[2] + 1;
        if ($a > 12) {
            $a = 1;
            $y++;
        }
        return sprintf('%04d-%02d', $y, $a);
    }
}
