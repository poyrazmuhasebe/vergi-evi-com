<?php
declare(strict_types=1);

namespace App\Tools\Tckn;

/**
 * TC kimlik numarası (TCKN) algoritma kontrolü.
 * KİŞİSEL VERİ: araç sayfasında hesap yalnızca tarayıcıda yapılır (views/index.php içindeki betik bu sınıfla birebir aynıdır);
 * sunucu kullanıcı TCKN'sini almaz, işlemez, loglamaz. Bu sınıf testler ve formülün tek kaynağı olarak tutulur.
 * Kurallar: 11 hane, ilk hane 0 değil; 10. hane = ((1,3,5,7,9. haneler toplamı × 7) − (2,4,6,8. haneler toplamı)) mod 10;
 * 11. hane = (ilk 10 hanenin toplamı) mod 10.
 */
final class TcknCheck
{
    /** Boşlukları kaldırır. */
    public static function normalize(string $v): string
    {
        return (string) preg_replace('/\s+/u', '', $v);
    }

    /**
     * @return array{tckn:string, gecerli:bool, mesaj:string, kurallar:array<string, ?bool>, tek:?int, cift:?int, h10:?int, h11:?int}
     *   kurallar: uzunluk, ilkHane, hane10, hane11 (null = denetlenemedi)
     */
    public static function check(string $raw): array
    {
        $n = self::normalize(trim($raw));
        $o = ['tckn' => $n, 'gecerli' => false, 'mesaj' => '', 'kurallar' => ['uzunluk' => null, 'ilkHane' => null, 'hane10' => null, 'hane11' => null],
            'tek' => null, 'cift' => null, 'h10' => null, 'h11' => null];
        if ($n === '') {
            $o['mesaj'] = 'TCKN girin.';
            return $o;
        }
        if (!preg_match('/^\d+$/', $n)) {
            $o['mesaj'] = 'TCKN yalnızca rakamlardan oluşur; harf veya başka işaret içeremez.';
            return $o;
        }
        $o['kurallar']['uzunluk'] = strlen($n) === 11;
        if (!$o['kurallar']['uzunluk']) {
            $o['mesaj'] = 'TCKN 11 haneli olmalı. Girdiğiniz değer ' . strlen($n) . ' hane' . (strlen($n) === 10 ? '; 10 haneli numaralar vergi kimlik numarasıdır.' : '.');
            return $o;
        }
        $d = array_map('intval', str_split($n));
        $o['kurallar']['ilkHane'] = $d[0] !== 0;
        $o['tek'] = $d[0] + $d[2] + $d[4] + $d[6] + $d[8];
        $o['cift'] = $d[1] + $d[3] + $d[5] + $d[7];
        $o['h10'] = ((($o['tek'] * 7 - $o['cift']) % 10) + 10) % 10;
        $o['h11'] = array_sum(array_slice($d, 0, 10)) % 10;
        $o['kurallar']['hane10'] = $o['h10'] === $d[9];
        $o['kurallar']['hane11'] = $o['h11'] === $d[10];
        $o['gecerli'] = $o['kurallar']['ilkHane'] && $o['kurallar']['hane10'] && $o['kurallar']['hane11'];
        if ($o['gecerli']) {
            $o['mesaj'] = 'Numara TCKN algoritmasına uygun.';
        } elseif (!$o['kurallar']['ilkHane']) {
            $o['mesaj'] = 'TCKN 0 ile başlayamaz.';
        } elseif (!$o['kurallar']['hane10']) {
            $o['mesaj'] = '10. hane kuralı tutmuyor: 10. hane ' . $o['h10'] . ' olmalıydı, ' . $d[9] . ' girildi.';
        } else {
            $o['mesaj'] = '11. hane kuralı tutmuyor: 11. hane ' . $o['h11'] . ' olmalıydı, ' . $d[10] . ' girildi.';
        }
        return $o;
    }
}
