<?php
declare(strict_types=1);

namespace App\Tools\Harcirah;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Yurt içi geçici görev yolluğu (6245 s. Harcırah K. md. 14, 33, 42, 43) ve özel sektörde gündelik istisnası (GVK md. 24).
 *
 * Kamu (Harcırah Kanunu):
 *   Gündelik G             = (H) cetvelindeki tutar (2026: 7567 s. Merkezi Yönetim Bütçe Kanunu)
 *   Gündelik ödemesi       = G × ilk 90 gün + G × 2/3 × 91–180. günler (md. 42; aynı yerde en çok 180 gün)
 *   Konaklama (md. 33/d)   = her gece için min(belgeli gecelik ücret, sınır); sınır (H) cetveli dipnotuna göre
 *                            ilk 10 gün G × %160 (%60 artırımlı), 11–90. gün G × %50, 91–180. gün müstehak gündeliğin
 *                            (md. 42 ile G × 2/3) %40'ı
 *   Yol gideri             = belgeli gerçek tutar (md. 14)
 * Özel sektör (GVK md. 24):
 *   İstisna gündelik       = brüt aylık ücretin düştüğü basamaktaki tutar (HMB genelgesindeki katsayılarla eşleştirilen
 *                            memur gündeliği); ödenen gündeliğin aşan kısmı ücret olarak vergilendirilir.
 * Tutarlar kuruşa yuvarlanır. JS karşılığı: assets/js/tools/harcirah.js (birebir aynı).
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/harcirah/formul.json; mod = kamu |
 * ozel; gece planı, dönem dökümü sırala + grupla); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Harcirah
{
    public const AZAMI_GUN = 180;

    /** (H) cetveli satırları: kod => etiket. Tutarlar harcirah_gundelikler parametresinde. */
    public const GRUPLAR = [
        'a1' => 'TBMM Başkanı ve Cumhurbaşkanı Yardımcıları',
        'a2' => 'Bakanlar, milletvekilleri, yüksek yargı başkanları ve (H) cetvelinin A-b satırında sayılanlar',
        'b1' => 'Ek göstergesi 8000 ve daha yüksek olan kadrolar',
        'b2' => 'Ek göstergesi 6400 (dahil) – 8000 (hariç)',
        'b3' => 'Ek göstergesi 3600 (dahil) – 6400 (hariç)',
        'b4' => 'Aylık/kadro derecesi 1–4',
        'b5' => 'Aylık/kadro derecesi 5–15',
    ];

    /** @return array{gundelik: array<string, float>, konaklama: array<int, array{0:int,1:float}>, basamaklar: array<int, array{0:float,1:float}>, donem: string} */
    public static function params(): array
    {
        $j = static function (string $k, string $d): array {
            $v = json_decode(Tax::get($k, $d), true);
            return is_array($v) ? $v : (json_decode($d, true) ?: []);
        };
        $g = $j('harcirah_gundelikler', '{"a1":925,"a2":900,"b1":890,"b2":880,"b3":870,"b4":860,"b5":850}');
        $gundelik = [];
        foreach (self::GRUPLAR as $k => $_) {
            $gundelik[$k] = (float) ($g[$k] ?? 0);
        }
        $kon = [];
        foreach ($j('harcirah_konaklama_oranlari', '[[10,160],[90,50],[180,40]]') as $r) {
            if (is_array($r) && isset($r[0], $r[1])) {
                $kon[] = [(int) $r[0], (float) $r[1]];
            }
        }
        $bas = [];
        foreach ($j('harcirah_ozel_basamaklar', '[[40762.28,900],[40478.69,890],[37957.87,880],[33546.43,870],[27236.51,860],[0,850]]') as $r) {
            if (is_array($r) && isset($r[0], $r[1])) {
                $bas[] = [(float) $r[0], (float) $r[1]];
            }
        }
        usort($bas, static fn (array $a, array $b): int => $b[0] <=> $a[0]);
        // md. 42: ilk 90 gün tam, sonrası gündeliğin 2/3'ü (formüldeki param.harcirah_* ile aynı değerler)
        $donem = Tax::get('harcirah_ozel_donem', '1.7.2026–31.12.2026');
        return ['gundelik' => $gundelik, 'konaklama' => $kon, 'basamaklar' => $bas, 'donem' => $donem, 'donemBitti' => self::donemBitti($donem, Tax::date()),
            'tamGun' => (int) floor(Tax::sayiParam('harcirah_tam_gundelik_gun', 90.0)), 'azPay' => Tax::sayiParam('harcirah_azalan_gundelik_pay', 2.0),
            'azPayda' => Tax::sayiParam('harcirah_azalan_gundelik_payda', 3.0)];
    }

    private const CIKTILAR = ['gundelik', 'tam_gun', 'az_gun', 'gundelik_tutari', 'konaklama_tutari', 'yol_tutari', 'toplam', 'istisna_gunluk',
        'toplam_odenen', 'istisna', 'vergili'];

    /**
     * Yayındaki formülle hesap; formül yoksa/bozuksa null. Parametreler (gündelik, konaklama oranları, basamaklar) koddan girdi.
     * @return array<string, mixed>|null çıktılar (donemler: Plan)
     */
    private static function formul(string $mod, string $grup, int $gun, int $gece, float $otel, float $yol, float $brut, float $odenen, array $p): ?array
    {
        $c = Arac::calistir('harcirah', ['mod' => $mod, 'grup' => $grup, 'gundelik' => (float) ($mod === 'kamu' ? ($p['gundelik'][$grup] ?? 0.0) : 0.0),
            'gun' => (float) $gun, 'gece' => (float) $gece, 'otel' => $otel, 'yol' => $yol, 'brut' => $brut, 'odenen' => $odenen,
            'konaklama' => array_map(static fn (array $r): array => ['son' => $r[0], 'oran' => $r[1]], $p['konaklama'] ?? []),
            'basamaklar' => array_map(static fn (array $r): array => ['alt' => $r[0], 'tutar' => $r[1]], $p['basamaklar'] ?? [])]);
        if ($c === null) {
            return null;
        }
        foreach (self::CIKTILAR as $k) {
            if (!isset($c[$k]) || !is_float($c[$k])) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'harcirah', 'cikti' => $k]);
                return null;
            }
        }
        if (!($c['donemler'] ?? null) instanceof Plan) {
            Logger::error('Formül beklenen plan çıktısını vermedi; koddaki hesap kullanılıyor.', ['arac' => 'harcirah', 'cikti' => 'donemler']);
            return null;
        }
        return $c;
    }

    /**
     * Basamak tablosunun dönemi ("1.7.2026–31.12.2026") hesap gününden önce bitti mi? Dönem metninin son tarihi bitiş sayılır;
     * tarih okunamazsa false (not eski davranışla gösterilir).
     */
    public static function donemBitti(string $donem, \DateTimeInterface $gun): bool
    {
        if (!preg_match('/(\d{1,2})\.(\d{1,2})\.(\d{4})\s*$/u', trim($donem), $m) || !checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return false;
        }
        return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]) < $gun->format('Y-m-d');
    }

    /** n. gün (1'den başlar) için konaklama sınırı oranı (% gündelik). */
    public static function konaklamaOrani(int $gun, array $kon): float
    {
        foreach ($kon as [$son, $oran]) {
            if ($gun <= $son) {
                return $oran;
            }
        }
        return 0.0;
    }

    /**
     * Kamu personeli geçici görev yolluğu.
     * @throws \InvalidArgumentException
     */
    public static function kamu(string $grup, int $gun, int $gece, float $otel, float $yol, array $p): array
    {
        $f = self::formul('kamu', $grup, $gun, $gece, $otel, $yol, 0.0, 0.0, $p);
        if ($f !== null) {
            return [
                'gundelik' => $f['gundelik'], 'tamGun' => (int) $f['tam_gun'], 'azGun' => (int) $f['az_gun'], 'gundelikTutar' => $f['gundelik_tutari'],
                'konaklama' => $f['konaklama_tutari'],
                'donemler' => array_map(static fn (array $r): array => ['oran' => $r['oran'], 'sinir' => $r['sinir'], 'gece' => (int) $r['adet'], 'tutar' => $r['tutar']],
                    $f['donemler']->satirlar),
                'yol' => $f['yol_tutari'], 'toplam' => $f['toplam'],
            ];
        }
        if (!isset(self::GRUPLAR[$grup]) || !($p['gundelik'][$grup] > 0)) {
            throw new \InvalidArgumentException('Kadro ve ek gösterge grubunu seçin.');
        }
        if ($gun < 1 || $gun > self::AZAMI_GUN) {
            throw new \InvalidArgumentException('Görev gün sayısı 1 ile 180 arasında tam sayı olmalıdır.');
        }
        if ($gece < 0 || $gece > $gun) {
            throw new \InvalidArgumentException('Konaklama gecesi 0 ile görev gün sayısı arasında olmalıdır.');
        }
        if (!is_finite($otel) || $otel < 0 || $otel > 1e6) {
            throw new \InvalidArgumentException('Gecelik konaklama ücreti 0 ile 1.000.000 TL arasında olmalıdır.');
        }
        if (!is_finite($yol) || $yol < 0 || $yol > 1e8) {
            throw new \InvalidArgumentException('Yol gideri 0 ile 100.000.000 TL arasında olmalıdır.');
        }
        $g = $p['gundelik'][$grup];
        [$tamEsik, $azPay, $azPayda] = [$p['tamGun'] ?? 90, $p['azPay'] ?? 2.0, $p['azPayda'] ?? 3.0];
        $tamGun = min($gun, $tamEsik);
        $azGun = max(0, $gun - $tamEsik);
        $gundelikTutar = Num::round2($g * $tamGun + $g * $azPay / $azPayda * $azGun);
        $konaklama = 0.0;
        $donemler = [];
        for ($i = 1; $i <= $gece; $i++) {
            $oran = self::konaklamaOrani($i, $p['konaklama']);
            $sinir = Num::round2(($i > $tamEsik ? $g * $azPay / $azPayda : $g) * $oran / 100); // 91. günden sonra müstehak gündelik G × 2/3
            $odenen = min($otel, $sinir);
            $konaklama += $odenen;
            $key = (string) $oran;
            $donemler[$key] ??= ['oran' => $oran, 'sinir' => $sinir, 'gece' => 0, 'tutar' => 0.0];
            $donemler[$key]['gece']++;
            $donemler[$key]['tutar'] = Num::round2($donemler[$key]['tutar'] + $odenen);
        }
        $konaklama = Num::round2($konaklama);
        return [
            'gundelik' => $g,
            'tamGun' => $tamGun,
            'azGun' => $azGun,
            'gundelikTutar' => $gundelikTutar,
            'konaklama' => $konaklama,
            'donemler' => array_values($donemler),
            'yol' => Num::round2($yol),
            'toplam' => Num::round2($gundelikTutar + $konaklama + Num::round2($yol)),
        ];
    }

    /** Brüt aylık ücrete göre vergiden istisna gündelik. */
    public static function istisnaGundelik(float $brut, array $basamaklar): float
    {
        foreach ($basamaklar as [$alt, $tutar]) {
            if ($brut >= $alt) {
                return $tutar;
            }
        }
        return $basamaklar ? (float) end($basamaklar)[1] : 0.0;
    }

    /**
     * Özel sektör: ödenen gündeliğin istisna ve vergiye tabi kısmı.
     * @throws \InvalidArgumentException
     */
    public static function ozel(float $brut, float $odenen, int $gun, array $p): array
    {
        $f = self::formul('ozel', 'b5', $gun, 0, 0.0, 0.0, $brut, $odenen, $p);
        if ($f !== null) {
            return ['istisnaGunluk' => $f['istisna_gunluk'], 'toplamOdenen' => $f['toplam_odenen'], 'istisna' => $f['istisna'], 'vergili' => $f['vergili']];
        }
        if (!is_finite($brut) || $brut <= 0 || $brut > 1e8) {
            throw new \InvalidArgumentException('Çalışanın brüt aylık ücretini girin (0\'dan büyük olmalı).');
        }
        if (!is_finite($odenen) || $odenen <= 0 || $odenen > 1e6) {
            throw new \InvalidArgumentException('İşverenin ödediği günlük gündeliği girin (0\'dan büyük olmalı).');
        }
        if ($gun < 1 || $gun > 366) {
            throw new \InvalidArgumentException('Gündelik ödenen gün sayısı 1 ile 366 arasında tam sayı olmalıdır.');
        }
        $ist = self::istisnaGundelik($brut, $p['basamaklar']);
        $gIst = min($odenen, $ist);
        return [
            'istisnaGunluk' => $ist,
            'toplamOdenen' => Num::round2($odenen * $gun),
            'istisna' => Num::round2($gIst * $gun),
            'vergili' => Num::round2(($odenen - $gIst) * $gun),
        ];
    }
}
