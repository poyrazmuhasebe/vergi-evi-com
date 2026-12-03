<?php
declare(strict_types=1);

namespace App\Tools\Vkn;

use App\Tools\Earsiv\Validator;

/**
 * Vergi kimlik numarası (VKN) biçimsel doğrulama: 10 hane + kontrol basamağı.
 * Kontrol algoritması e-Arşiv modülündeki Validator::vkn ile aynıdır (o sınıf salt okunur kullanılır).
 * İstemci karşılığı: app/tools/vkn/views/index.php içindeki betik (birebir aynı kurallar).
 * Bu sınıf GİB mükellef sorgusu yapmaz; numaranın gerçekten kayıtlı olduğunu göstermez.
 */
final class VknCheck
{
    /** Toplu kontrolde işlenecek en fazla satır. */
    public const MAX_SATIR = 200;

    /** Boşluk, tire ve nokta ayırıcıları kaldırır: "123 456-7890" → "1234567890". */
    public static function normalize(string $v): string
    {
        return (string) preg_replace('/[\s.\-]+/u', '', $v);
    }

    /**
     * İlk 9 haneden kontrol basamağını hesaplar.
     * k = 1..9 sıra için: x = (rakam + 10 − k) mod 10; x ≠ 0 ise p = (x × 2^(10−k)) mod 9, p = 0 ise 9; x = 0 ise p = 0.
     * Kontrol basamağı = (10 − (Σp mod 10)) mod 10.
     */
    public static function checkDigit(string $first9): int
    {
        if (!preg_match('/^\d{9}$/', $first9)) {
            throw new \InvalidArgumentException('Kontrol basamağı için 9 rakam gerekir.');
        }
        $t = 0;
        foreach (self::steps($first9) as $s) {
            $t += $s['p'];
        }
        return (10 - ($t % 10)) % 10;
    }

    /** @return list<array{sira:int, rakam:int, x:int, us:int, p:int}> hesap adımları (içerik ve sonuç tablosu için) */
    public static function steps(string $first9): array
    {
        $rows = [];
        for ($i = 0; $i < 9; $i++) {
            $d = (int) $first9[$i];
            $x = ($d + (9 - $i)) % 10;
            $p = 0;
            if ($x !== 0) {
                $p = ($x * (2 ** (9 - $i))) % 9;
                if ($p === 0) {
                    $p = 9;
                }
            }
            $rows[] = ['sira' => $i + 1, 'rakam' => $d, 'x' => $x, 'us' => 9 - $i, 'p' => $p];
        }
        return $rows;
    }

    /**
     * Tek bir girdiyi denetler.
     * @return array{girdi:string, vkn:string, gecerli:bool, mesaj:string, beklenen:?int}
     */
    public static function check(string $raw): array
    {
        $raw = trim($raw);
        $n = self::normalize($raw);
        $out = ['girdi' => $raw, 'vkn' => $n, 'gecerli' => false, 'mesaj' => '', 'beklenen' => null];
        if ($n === '') {
            $out['mesaj'] = 'VKN girin.';
        } elseif (!preg_match('/^\d+$/', $n)) {
            $out['mesaj'] = 'VKN yalnızca rakamlardan oluşur; harf veya başka işaret içeremez.';
        } elseif (strlen($n) === 11) {
            $out['mesaj'] = 'VKN 10 haneli olmalı. Girdiğiniz değer 11 hane; 11 haneli numaralar TC kimlik numarasıdır.';
        } elseif (strlen($n) !== 10) {
            $out['mesaj'] = 'VKN 10 haneli olmalı. Girdiğiniz değer ' . strlen($n) . ' hane.';
        } else {
            $out['beklenen'] = self::checkDigit(substr($n, 0, 9));
            $out['gecerli'] = Validator::vkn($n);
            $out['mesaj'] = $out['gecerli']
                ? 'Kontrol basamağı algoritmaya uygun.'
                : 'Kontrol basamağı tutmuyor: son hane ' . $out['beklenen'] . ' olmalıydı, ' . $n[9] . ' girildi.';
        }
        return $out;
    }

    /**
     * Çok satırlı metni (her satırda bir VKN; virgül veya noktalı virgülle de ayrılabilir) denetler. Boş satırlar atlanır.
     * @return array{satirlar:list<array>, gecerli:int, gecersiz:int, kirpildi:bool}
     */
    public static function bulk(string $text): array
    {
        $parts = preg_split('/[\r\n;,]+/', $text) ?: [];
        $items = array_values(array_filter(array_map('trim', $parts), static fn (string $s): bool => $s !== ''));
        $kirpildi = count($items) > self::MAX_SATIR;
        $rows = array_map([self::class, 'check'], array_slice($items, 0, self::MAX_SATIR));
        $ok = count(array_filter($rows, static fn (array $r): bool => $r['gecerli']));
        return ['satirlar' => $rows, 'gecerli' => $ok, 'gecersiz' => count($rows) - $ok, 'kirpildi' => $kirpildi];
    }
}
