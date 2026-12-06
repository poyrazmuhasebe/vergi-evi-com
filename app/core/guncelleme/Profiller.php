<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Parametre profilleri: otomatik güncellemenin "makul değer" eşikleri parametre başına TEK yerde (OG v2 mimari §3.2). Kod içindedir,
 * panelden değişmez — eşik değişikliği kod incelemesinden geçsin. Kaynağın Sonuc::deger/tabloSatiri ile verdiği 'aralik' ayrıca
 * uygulanır (kaynak daha dar aralık verebilir; profil her zaman geçerlidir, yani kaynak daha geniş aralık veremez).
 *
 * Her profil bir ya da birkaç ÖLÇÜM içerir: değerin hangi sayıları denetlenir ('yol'), mutlak aralık ('min', 'max') ve önceki değere
 * göre sıçrama eşiği ('sicrama'):
 *  - 'yol' null → değerin kendisi (tekil sayı / nesne tablonun satır değeri sayı); int listesi → satır dizisindeki konumlar
 *    (tarihçe [tarih, a, b, …] ya da kira [oran, tarih]); string listesi → nesne değerin alanları (ör. {"g1":…, "yil":…}).
 *  - 'sicrama' ['oran', x] → |yeni/önceki − 1| > x; ['puan', x] → |yeni − önceki| > x; ['carpan', üst, alt] → oran > üst ya da < alt.
 *
 * Kararlar (Yapıyı bozan bilgi, kategori kodları mimari §3.1):
 *  - B (biçim/ölçek): beklenen konumda sayı yok ya da önceki değerle oran ≥ 50 ya da ≤ 1/50 (ör. %32 yerine 0,32) → KARANTİNA.
 *  - D (mutlak aralık dışı) → KARANTİNA. D (sıçrama eşiği aşıldı, aralık içinde) → ONAY (makul olabilir: ör. TÜİK baz yılı değişimi;
 *    insan görmeli). Tasarım tablosunda D'nin tamamı karantinaydı; dalga 1'de sıçrama onaya düşürüldü (bkz. og-v2-mimari "Uygulama durumu").
 *  - Profili OLMAYAN parametre otomatik uygulanmaz (onaya düşer); sayısal değerde eski genel kural (±%50 → onay) sürer.
 */
final class Profiller
{
    public const KARANTINA = 'karantina';
    public const ONAY = 'onay';
    /** Önceki değere göre bu kat ve üstü (ya da 1/kat ve altı) fark birim/ölçek hatası sayılır (kategori B). */
    public const OLCEK_KAT = 50.0;

    /** @var array<string, array{birim: string, olcumler: array<int, array{yol: ?array, min: float, max: float, sicrama: ?array}>}> */
    public const PROFILLER = [
        // TÜİK TÜFE / Yİ-ÜFE endeksleri (aylık): önceki aya göre 0,95–1,15 kat (TuikEndeks kaynağının kendi sınırıyla aynı).
        // 2022'nin en yüksek aylık TÜFE değişimi ~%13,6 idi; %5'ten büyük aylık düşüş görülmedi.
        'enflasyon_tufe_tablosu' => ['birim' => 'endeks', 'olcumler' => [['yol' => null, 'min' => 1.0, 'max' => 100000.0, 'sicrama' => ['carpan', 1.15, 0.95]]]],
        'yiufe_tablosu' => ['birim' => 'endeks', 'olcumler' => [['yol' => null, 'min' => 1.0, 'max' => 100000.0, 'sicrama' => ['carpan', 1.15, 0.95]]]],
        // Kira artış üst sınırı: TÜFE 12 aylık ortalama %, satır [oran, yayım tarihi]. Ölçülen aylık değişimler < 0,4 puan.
        'kira_artis_tablosu' => ['birim' => 'yuzde', 'olcumler' => [['yol' => [0], 'min' => 0.0, 'max' => 150.0, 'sicrama' => ['puan', 5.0]]]],
        // TCMB azami kredi kartı faizi: [tarih, alt sınır TL, üst sınır TL, akdi1, gecikme1, akdi2, gecikme2, akdi3, gecikme3] (aylık %).
        'kredikarti_oran_tarihcesi' => ['birim' => 'yuzde', 'olcumler' => [
            ['yol' => [1, 2], 'min' => 1000.0, 'max' => 100000000.0, 'sicrama' => ['oran', 1.0]],
            ['yol' => [3, 4, 5, 6, 7, 8], 'min' => 0.5, 'max' => 15.0, 'sicrama' => ['puan', 1.5]],
        ]],
        // TCMB reeskont / avans: [tarih, reeskont %, avans %] (yıllık).
        'tcmb_reeskont_avans_tarihcesi' => ['birim' => 'yuzde', 'olcumler' => [['yol' => [1, 2], 'min' => 1.0, 'max' => 100.0, 'sicrama' => ['puan', 10.0]]]],
        // RG kaynaklı (her zaman onay; profil yine biçim/aralık korumasıdır)
        'gecikme_zammi_aylik' => ['birim' => 'yuzde', 'olcumler' => [['yol' => null, 'min' => 0.5, 'max' => 10.0, 'sicrama' => ['oran', 0.5]]]],
        'gecikmezammi_oran_tarihcesi' => ['birim' => 'yuzde', 'olcumler' => [['yol' => [1], 'min' => 0.5, 'max' => 10.0, 'sicrama' => ['oran', 0.5]]]],
        'vergi_tecil_faizi' => ['birim' => 'yuzde', 'olcumler' => [['yol' => null, 'min' => 5.0, 'max' => 100.0, 'sicrama' => ['oran', 0.5]]]],
        'sgk_tecil_faizi' => ['birim' => 'yuzde', 'olcumler' => [['yol' => null, 'min' => 5.0, 'max' => 100.0, 'sicrama' => ['oran', 0.5]]]],
        'yeniden_degerleme_oranlari' => ['birim' => 'yuzde', 'olcumler' => [['yol' => ['g1', 'g2', 'g3', 'yil'], 'min' => 0.0, 'max' => 300.0, 'sicrama' => null]]],
    ];

    /** Adı desene uyan parametreler (yıla bağlı anahtarlar). Önceki değer: bir önceki 6 aylık anahtar (oncekiAnahtar). */
    public const DESENLER = [
        '/^(emeklizam_tufe|memurzam_enflasyon)_(19|20)\d{2}_[12]$/' => ['birim' => 'yuzde', 'olcumler' => [
            ['yol' => null, 'min' => 0.0, 'max' => 100.0, 'sicrama' => ['carpan', 2.0, 1 / 3]],
        ]],
    ];

    /** @return array{birim: string, olcumler: array}|null */
    public static function bul(string $param): ?array
    {
        if (isset(self::PROFILLER[$param])) {
            return self::PROFILLER[$param];
        }
        foreach (self::DESENLER as $desen => $p) {
            if (preg_match($desen, $param)) {
                return $p;
            }
        }
        return null;
    }

    /** Otomatik uygulamaya izin var mı: profil var ve her ölçümün mutlak aralığı tanımlı. */
    public static function otomatikIzinli(string $param): bool
    {
        if ($param === 'takvim') {
            // Takvim kaydı (OG v2 T3): sayısal profil yok. Dogrulayici yalnız TARİHİ DEĞİŞMEYEN "teyit edilmeli" ibaresi kaldırma
            // değişikliğini güvenli bırakır (karar 2026-12-05); tarih değişen her takvim değişikliği güvenli değildir → onay.
            return true;
        }
        $p = self::bul($param);
        if ($p === null || $p['olcumler'] === []) {
            return false;
        }
        foreach ($p['olcumler'] as $o) {
            if (!isset($o['min'], $o['max'])) {
                return false;
            }
        }
        return true;
    }

    /** Yıla bağlı 6 aylık anahtarın bir önceki dönemi (…_2026_1 → …_2025_2, …_2026_2 → …_2026_1); değilse null. */
    public static function oncekiAnahtar(string $param): ?string
    {
        if (!preg_match('/^(.+)_((?:19|20)\d{2})_([12])$/', $param, $m)) {
            return null;
        }
        return $m[3] === '2' ? $m[1] . '_' . $m[2] . '_1' : $m[1] . '_' . ((int) $m[2] - 1) . '_2';
    }

    /**
     * Yeni değeri profile göre denetler.
     * @param mixed $yeni Dogrulayici'nın değişiklikteki 'deger'i (tekil değerde metin, tablo satırında satır değeri)
     * @param mixed $onceki karşılaştırılacak önceki değer (aynı biçimde) ya da null
     * @return array<int, array{kategori: string, karar: string, neden: string}> bulgular (boş = sorun yok)
     */
    public static function denetle(string $param, mixed $yeni, mixed $onceki): array
    {
        $p = self::bul($param);
        if ($p === null) {
            return [];
        }
        $out = [];
        foreach ($p['olcumler'] as $o) {
            $yol = $o['yol'];
            $yeniS = self::sayilar($yeni, $yol);
            if ($yeniS === null) {
                $out[] = ['kategori' => 'B', 'karar' => self::KARANTINA, 'neden' => 'Beklenen konumda sayı yok (kaynak biçimi değişmiş olabilir).'];
                continue;
            }
            $oncekiS = $onceki === null || $onceki === '' ? null : self::sayilar($onceki, $yol);
            foreach ($yeniS as $i => $y) {
                if ($y < $o['min'] || $y > $o['max']) {
                    $out[] = ['kategori' => 'D', 'karar' => self::KARANTINA, 'neden' => 'Değer (' . Sonuc::sayi($y) . ') makul aralığın dışında ('
                        . Sonuc::sayi($o['min']) . ' – ' . Sonuc::sayi($o['max']) . ').'];
                    continue;
                }
                $e = $oncekiS[$i] ?? null;
                if ($e === null) {
                    continue;
                }
                if ($e > 0 && $y > 0 && ($y / $e >= self::OLCEK_KAT || $y / $e <= 1 / self::OLCEK_KAT)) {
                    $out[] = ['kategori' => 'B', 'karar' => self::KARANTINA, 'neden' => 'Önceki değere (' . Sonuc::sayi($e) . ') göre ' . Sonuc::sayi(round(max($y / $e, $e / $y), 1))
                        . ' kat fark: birim/ölçek hatası olabilir (ör. %32 yerine 0,32).'];
                    continue;
                }
                if (($n = self::sicramaNedeni($o['sicrama'], $y, $e)) !== null) {
                    $out[] = ['kategori' => 'D', 'karar' => self::ONAY, 'neden' => $n . ($p['birim'] === 'endeks' ? ' Baz yılı değişmiş olabilir.' : '')];
                }
            }
        }
        // Aynı neden birden çok konumda yinelenmesin
        $tekil = [];
        foreach ($out as $b) {
            $tekil[$b['karar'] . '|' . $b['neden']] = $b;
        }
        return array_values($tekil);
    }

    private static function sicramaNedeni(?array $s, float $y, float $e): ?string
    {
        if ($s === null) {
            return null;
        }
        return match ($s[0]) {
            'oran' => $e != 0.0 && abs($y / $e - 1) > $s[1]
                ? 'Önceki değere (' . Sonuc::sayi($e) . ') göre %' . Sonuc::sayi(round(abs($y / $e - 1) * 100, 1)) . ' değişim; eşik %' . Sonuc::sayi($s[1] * 100) . '.' : null,
            'puan' => abs($y - $e) > $s[1]
                ? 'Önceki değere (' . Sonuc::sayi($e) . ') göre ' . Sonuc::sayi(round(abs($y - $e), 2)) . ' puan değişim; eşik ' . Sonuc::sayi($s[1]) . ' puan.' : null,
            'carpan' => $e > 0 && ($y / $e > $s[1] || $y / $e < $s[2])
                ? 'Önceki döneme (' . Sonuc::sayi($e) . ') göre ' . Sonuc::sayi(round($y / $e, 2)) . ' kat; izin ' . Sonuc::sayi(round($s[2], 2)) . '–' . Sonuc::sayi($s[1]) . ' kat.' : null,
            default => null,
        };
    }

    /**
     * Değerden ölçülecek sayılar. null = beklenen konumda sayı yok.
     * @param array<int, int|string>|null $yol
     * @return array<int, float>|null
     */
    public static function sayilar(mixed $v, ?array $yol): ?array
    {
        if (is_string($v) && $yol !== null) {
            $j = json_decode($v, true);
            $v = is_array($j) ? $j : $v;
        }
        if ($yol === null) {
            $f = self::sayi($v);
            return $f === null ? null : [$f];
        }
        if (!is_array($v)) {
            return null;
        }
        $out = [];
        foreach ($yol as $k) {
            $f = array_key_exists($k, $v) ? self::sayi($v[$k]) : null;
            if ($f === null) {
                return null;
            }
            $out[] = $f;
        }
        return $out;
    }

    private static function sayi(mixed $x): ?float
    {
        if (is_int($x) || is_float($x)) {
            $f = (float) $x;
        } elseif (is_string($x) && is_numeric(trim($x))) {
            $f = (float) trim($x);
        } else {
            return null;
        }
        return is_finite($f) ? $f : null;
    }
}
