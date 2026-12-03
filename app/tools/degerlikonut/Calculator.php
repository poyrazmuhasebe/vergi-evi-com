<?php
declare(strict_types=1);

namespace App\Tools\Degerlikonut;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Değerli konut vergisi (1319 sayılı Emlak Vergisi Kanunu, Dördüncü Kısım, md. 42–49).
 *
 * - md. 42: bina vergi değeri (md. 29) 2026 için 17.711.000 TL'nin üzerinde olan mesken nitelikli taşınmazlar vergiye tabidir.
 * - md. 44: matrah, bina vergi değerinin bu tutarı aşan kısmıdır. Tarife (2026, EVK Genel Tebliği Seri No: 88):
 *   17.711.000–26.567.000 TL (dahil) aşan kısım binde 3; 35.425.000 TL'ye kadar (dahil) 26.567.000'i için 26.568 TL, fazlası binde 6;
 *   35.425.000 TL'den fazla olanlarda 35.425.000'i için 79.716 TL, fazlası binde 10. Paylı ve elbirliği mülkiyette matrah için
 *   taşınmazın toplam değeri esas alınır; paydaş hissesi oranında mükelleftir (md. 45).
 * - md. 46/b: Türkiye'de tek meskeni olanların bu meskeni ile birden fazla meskeni olanların vergiye tabi en düşük değerli tek
 *   meskeni muaftır (hisseli sahiplikte hisseye ait kısım). Araç listedeki vergiye tabi konutlardan bina vergi değeri en düşük
 *   olanı (eşitlikte ilki) muaf sayar; kullanıcı muafiyeti listede olmayan bir konutta kullanıyorsa "uygulama" seçeneği vardır.
 * - md. 45/3-a: mükellefiyet bina vergi değerinin eşiği aştığı yılı İZLEYEN yıl başlar. 2026'da vergiye tabi olmak için 2025 bina vergi
 *   değerinin 2025 eşiği 15.709.000 TL'yi (GİB DKV Rehberi) aşmış olması gerekir. Önceki yıl değeri girilmezse aşıldığı varsayılır;
 *   girilen değer eşiği aşmıyorsa konut o yıl vergiye tabi sayılmaz ve muafiyet seçimine girmez (GİB rehberi Örnek 2).
 * - md. 47: beyan 20 Şubat'a kadar; vergi Şubat ve Ağustos sonuna kadar iki eşit taksitte ödenir.
 * Aynı hesap assets/js/tools/degerlikonut.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: hesapla() önce yayındaki formülle (Yönetim → Hesaplama formülleri; ilk hâli app/tools/degerlikonut/formul.json)
 * çalışır; sınır ve oranlar params() ile okunup girdi olarak verilir. Yayında sürüm yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const SATIR = 6;
    public const VARSAYILAN = ['alt' => 17711000.0, 's2' => 26567000.0, 's3' => 35425000.0, 'o1' => 3.0, 'o2' => 6.0, 'o3' => 10.0, 'oncekiAlt' => 15709000.0];
    public const ANAHTAR = ['alt' => 'degerlikonut_alt_sinir', 's2' => 'degerlikonut_sinir_2', 's3' => 'degerlikonut_sinir_3',
        'o1' => 'degerlikonut_oran_1', 'o2' => 'degerlikonut_oran_2', 'o3' => 'degerlikonut_oran_3', 'oncekiAlt' => 'degerlikonut_onceki_alt_sinir'];

    public const BICIM_HATA = 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 25.000.000).';
    public const BOS_HATA = 'En az bir konutun bina vergi değerini girin.';
    public const DEGER_HATA = 'Bina vergi değeri 0\'dan büyük olmalıdır (en fazla 1.000.000.000.000 TL).';
    public const HISSE_HATA = 'Hisse oranı 0\'dan büyük, en fazla 100 olmalıdır (ör. 50 veya 1/3).';
    public const HISSESIZ_HATA = 'Hisse oranı veya önceki yıl değeri girilen satırda bina vergi değeri de girilmelidir.';
    public const ONCEKI_HATA = 'Önceki yıl bina vergi değeri 0\'dan büyük olmalıdır (boş bırakılabilir).';

    /** @return array{alt: float, s2: float, s3: float, o1: float, o2: float, o3: float, oncekiAlt: float} */
    public static function params(?callable $get = null): array
    {
        $get ??= static fn (string $k, string $d): string => Tax::get($k, $d);
        $out = [];
        foreach (self::ANAHTAR as $k => $key) {
            $raw = trim((string) $get($key, (string) self::VARSAYILAN[$k]));
            $v = is_numeric($raw) ? (float) $raw : Num::parse($raw); // "17711000", "1.5" veya "17.711.000"
            $out[$k] = $v !== null && is_finite($v) && $v > 0 ? $v : self::VARSAYILAN[$k];
        }
        if (!($out['alt'] < $out['s2'] && $out['s2'] < $out['s3'])) {
            $out = self::VARSAYILAN; // bozuk sınır sırası: yasal 2026 değerleri
        }
        return $out;
    }

    /** Konutun tamamı için hesaplanan değerli konut vergisi (md. 44 tarifesi; dilim geçiş tutarları sınırlardan türetilir). */
    public static function vergi(float $deger, array $p): float
    {
        if ($deger <= $p['alt']) {
            return 0.0;
        }
        $v1 = ($p['s2'] - $p['alt']) * $p['o1'] / 1000;
        $v2 = $v1 + ($p['s3'] - $p['s2']) * $p['o2'] / 1000;
        if ($deger <= $p['s2']) {
            return ($deger - $p['alt']) * $p['o1'] / 1000;
        }
        if ($deger <= $p['s3']) {
            return $v1 + ($deger - $p['s2']) * $p['o2'] / 1000;
        }
        return $v2 + ($deger - $p['s3']) * $p['o3'] / 1000;
    }

    /** Uygulanan dilim oranı (binde); vergi dışında 0. */
    public static function oran(float $deger, array $p): float
    {
        return $deger <= $p['alt'] ? 0.0 : ($deger <= $p['s2'] ? $p['o1'] : ($deger <= $p['s3'] ? $p['o2'] : $p['o3']));
    }

    /**
     * "50", "%50", "33,33" veya "1/3" → yüzde. Boş → 100. Geçersiz → NAN.
     */
    public static function hisse(string $s): float
    {
        $s = trim(str_replace('%', '', $s));
        if ($s === '') {
            return 100.0;
        }
        if (preg_match('~^(\d+)\s*/\s*(\d+)$~', $s, $m)) {
            return (int) $m[2] > 0 ? (int) $m[1] / (int) $m[2] * 100 : NAN;
        }
        $v = Num::parse($s);
        return $v === null ? NAN : $v;
    }

    /**
     * @param array<int, array{0: float, 1: float, 2?: ?float}> $konutlar [bina vergi değeri (tamamı), hisse %, önceki yıl değeri|null]
     * @param bool $muafiyet md. 46/b muafiyeti listedeki en düşük değerli vergiye tabi konuta uygulanır
     * @return array{satirlar: list<array<string, mixed>>, toplam: float, taksit1: float, taksit2: float, tabiSayisi: int, muafIndex: ?int}
     */
    public static function hesapla(array $konutlar, bool $muafiyet, array $p): array
    {
        $f = self::formul($konutlar, $muafiyet, $p);
        if ($f !== null) {
            return $f;
        }
        if ($konutlar === []) {
            throw new \InvalidArgumentException(self::BOS_HATA);
        }
        $basladi = [];
        foreach ($konutlar as $i => $k) {
            [$d, $h] = $k;
            $o = $k[2] ?? null;
            if (!Num::valid($d, 1e-9, 1e12)) {
                throw new \InvalidArgumentException(self::DEGER_HATA);
            }
            if (!is_finite($h) || $h <= 0 || $h > 100) {
                throw new \InvalidArgumentException(self::HISSE_HATA);
            }
            if ($o !== null && !Num::valid($o, 1e-9, 1e12)) {
                throw new \InvalidArgumentException(self::ONCEKI_HATA);
            }
            // md. 45/3-a: mükellefiyet, önceki yıl değeri önceki yıl eşiğini aştıysa bu yıl başlar (girilmemişse aşıldı sayılır)
            $basladi[$i] = $o === null || $o > $p['oncekiAlt'];
        }
        $tabiMi = static fn (int $i, float $d): bool => $d > $p['alt'] && $basladi[$i];
        $muafIndex = null;
        if ($muafiyet) {
            foreach ($konutlar as $i => [$d]) {
                if ($tabiMi($i, $d) && ($muafIndex === null || $d < $konutlar[$muafIndex][0])) {
                    $muafIndex = $i;
                }
            }
        }
        $satirlar = [];
        $toplam = 0.0;
        $tabi = 0;
        foreach ($konutlar as $i => [$d, $h]) {
            $t = $tabiMi($i, $d);
            $vergi = $t ? self::vergi($d, $p) : 0.0;
            $pay = $vergi * $h / 100;
            $muaf = $i === $muafIndex;
            $odenecek = $muaf ? 0.0 : Num::round2($pay);
            $tabi += $t ? 1 : 0;
            $toplam += $odenecek;
            $satirlar[] = ['deger' => $d, 'hisse' => $h, 'tabi' => $t, 'baslamadi' => $d > $p['alt'] && !$basladi[$i],
                'matrah' => $t ? max(0.0, $d - $p['alt']) : 0.0, 'oran' => $t ? self::oran($d, $p) : 0.0, 'vergi' => Num::round2($vergi), 'pay' => Num::round2($pay), 'muaf' => $muaf, 'odenecek' => $odenecek];
        }
        $toplam = Num::round2($toplam);
        $t1 = floor($toplam * 100 / 2 + 1e-6) / 100;
        return ['satirlar' => $satirlar, 'toplam' => $toplam, 'taksit1' => $t1, 'taksit2' => Num::round2($toplam - $t1),
            'tabiSayisi' => $tabi, 'muafIndex' => $muafIndex];
    }

    /**
     * Yayındaki formülle hesap; formül yoksa/bozuksa ya da girdide sayı olmayan (NaN/sonsuz) değer varsa null (yedek hesap).
     * Doğrulama hatası DogrulamaHatasi (InvalidArgumentException) fırlar; mesajlar koddakilerle aynı.
     */
    private static function formul(array $konutlar, bool $muafiyet, array $p): ?array
    {
        if (!array_is_list($konutlar)) {
            return null; // muafIndex koddaki dizi anahtarıdır
        }
        $liste = [];
        foreach ($konutlar as $k) {
            $o = $k[2] ?? null;
            foreach ([$k[0], $k[1], $o ?? 0.0] as $x) {
                if (!is_finite((float) $x)) {
                    return null; // formül listesi yalnız sonlu sayı alır; kod aynı mesajı verir
                }
            }
            $liste[] = ['deger' => $k[0], 'hisse' => $k[1], 'onceki' => $o];
        }
        $c = Arac::calistir('degerlikonut', ['konutlar' => $liste, 'muafiyet' => $muafiyet ? 1.0 : 0.0, 'alt_sinir' => (float) $p['alt'],
            'sinir_2' => (float) $p['s2'], 'sinir_3' => (float) $p['s3'], 'oran_1' => (float) $p['o1'], 'oran_2' => (float) $p['o2'],
            'oran_3' => (float) $p['o3'], 'onceki_alt_sinir' => (float) $p['oncekiAlt']]);
        if ($c === null) {
            return null;
        }
        $pl = $c['satirlar'] ?? null;
        $ok = $pl instanceof Plan && count($pl->satirlar) === count($konutlar);
        foreach (['toplam', 'taksit1', 'taksit2', 'tabiSayisi', 'muafSatir'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $satirlar = [];
        foreach ($ok ? array_values($konutlar) : [] as $i => [$d, $h]) {
            $r = $pl->satirlar[$i];
            foreach (['tabi' => 'is_bool', 'baslamadi' => 'is_bool', 'muaf' => 'is_bool', 'matrah' => 'is_float', 'oran' => 'is_float',
                'vergi' => 'is_float', 'pay' => 'is_float', 'odenecek' => 'is_float'] as $s => $tur) {
                $ok = $ok && $tur($r[$s] ?? null);
            }
            $satirlar[] = ['deger' => $d, 'hisse' => $h, 'tabi' => $r['tabi'] ?? null, 'baslamadi' => $r['baslamadi'] ?? null, 'matrah' => $r['matrah'] ?? null,
                'oran' => $r['oran'] ?? null, 'vergi' => $r['vergi'] ?? null, 'pay' => $r['pay'] ?? null, 'muaf' => $r['muaf'] ?? null, 'odenecek' => $r['odenecek'] ?? null];
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'degerlikonut']);
            return null;
        }
        $muaf = (int) $c['muafSatir'];
        return ['satirlar' => $satirlar, 'toplam' => $c['toplam'], 'taksit1' => $c['taksit1'], 'taksit2' => $c['taksit2'],
            'tabiSayisi' => (int) $c['tabiSayisi'], 'muafIndex' => $muaf > 0 ? $muaf - 1 : null];
    }

    /**
     * JS kapalıyken gelen form değerlerini çözer.
     * @param array<string, string> $q deger_1..6, hisse_1..6, onceki_1..6, muafiyet (1|0)
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: list<string>, girdi: bool}
     */
    public static function form(array $q, array $p): array
    {
        $in = ['muafiyet' => ($q['muafiyet'] ?? '1') === '0' ? '0' : '1'];
        $girdi = false;
        for ($i = 1; $i <= self::SATIR; $i++) {
            $in['deger_' . $i] = trim((string) ($q['deger_' . $i] ?? ''));
            $in['hisse_' . $i] = trim((string) ($q['hisse_' . $i] ?? ''));
            $in['onceki_' . $i] = trim((string) ($q['onceki_' . $i] ?? ''));
            $girdi = $girdi || $in['deger_' . $i] !== '';
        }
        $out = ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'girdi' => $girdi];
        if (!$girdi) {
            return $out;
        }
        $konutlar = [];
        $satirNo = [];
        for ($i = 1; $i <= self::SATIR; $i++) {
            $ds = $in['deger_' . $i];
            $hs = $in['hisse_' . $i];
            $os = $in['onceki_' . $i];
            if ($ds === '') {
                if ($hs !== '' || $os !== '') {
                    return ['hata' => self::HISSESIZ_HATA, 'hataAlan' => ['deger_' . $i]] + $out;
                }
                continue;
            }
            $d = Num::parse($ds);
            if ($d !== null && is_nan($d)) {
                return ['hata' => self::BICIM_HATA, 'hataAlan' => ['deger_' . $i]] + $out;
            }
            $h = self::hisse($hs);
            if (is_nan($h)) {
                return ['hata' => self::HISSE_HATA, 'hataAlan' => ['hisse_' . $i]] + $out;
            }
            if (!Num::valid($d, 1e-9, 1e12)) {
                return ['hata' => self::DEGER_HATA, 'hataAlan' => ['deger_' . $i]] + $out;
            }
            if ($h <= 0 || $h > 100) {
                return ['hata' => self::HISSE_HATA, 'hataAlan' => ['hisse_' . $i]] + $out;
            }
            $o = Num::parse($os);
            if ($o !== null && is_nan($o)) {
                return ['hata' => self::BICIM_HATA, 'hataAlan' => ['onceki_' . $i]] + $out;
            }
            if ($o !== null && !Num::valid($o, 1e-9, 1e12)) {
                return ['hata' => self::ONCEKI_HATA, 'hataAlan' => ['onceki_' . $i]] + $out;
            }
            $konutlar[] = [$d, $h, $o];
            $satirNo[] = $i;
        }
        try {
            $sonuc = self::hesapla($konutlar, $in['muafiyet'] === '1', $p);
        } catch (\InvalidArgumentException $e) {
            // Yayındaki formülün doğrulaması (yönetici kuralı); alan varsa o işaretlenir
            return ['hata' => $e->getMessage(), 'hataAlan' => $e instanceof \App\Core\Formul\DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : []] + $out;
        }
        foreach ($sonuc['satirlar'] as $k => &$s) {
            $s['no'] = $satirNo[$k];
        }
        unset($s);
        $out['sonuc'] = $sonuc;
        return $out;
    }
}
