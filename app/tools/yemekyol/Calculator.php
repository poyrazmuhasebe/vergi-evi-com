<?php
declare(strict_types=1);

namespace App\Tools\Yemekyol;

use App\Core\Formul\Arac;
use App\Core\Num;

/**
 * Yemek ve yol (işyerine gidiş-geliş) istisnası — aylık hesap.
 *
 * Gelir vergisi (GVK md. 23/1-8 ve 23/1-10; 332 Seri No.lu GV Genel Tebliği, RG 31.12.2025 5. mük.):
 * - Yemek: işyerinde/müştemilatında verilen yemek tutar sınırı olmadan istisna. Yemek verilmeyen çalışılan günlerde günlük
 *   yemek bedelinin 300 TL'yi (KDV hariç) aşmayan kısmı istisna. Kart/kupon yüklemesi: kullanıcı tutarı KDV dahil girdiyse
 *   (kartKdvDahil, varsayılan) sınır 300 × (1 + yemek KDV oranı) = 330 TL, KDV hariç girdiyse 300 TL ile karşılaştırılır;
 *   nakit (banka) ödemede 300 TL.
 * - Yol: işverenin servis/toplu taşıma hizmeti satın alması tutarsız istisna; toplu taşıma kartı, bilet vb. ödeme
 *   araçlarıyla sağlanan günlük tutarın 158 TL'yi aşmayan kısmı istisna; nakit yol parasına istisna uygulanmaz.
 * SGK (5510 md. 80/1-b-9, 7577 s.K. ile 17.04.2026'dan itibaren; SGK 2026/12 Genelgesi):
 * - Yemek: işyerinde verilen yemek prim dışı; yemek verilmeyen çalışılan günler için nakit, kart, kupon, çek ile sağlanan
 *   yemek bedelinin günlük 300 TL'ye kadar kısmı prim dışı. 16.04.2026'ya kadar (SGK 2024/17 Genelgesi): yalnız yemekte kullanılabilen
 *   kart/kupon/çekin tamamı prim dışı; nakit ve başka amaçla da kullanılabilen kartta günlük 158 TL.
 * - Yol: servis prim dışı. Toplu taşıma kartı/bileti için ayni yardım görüşü tartışmalı: varsayılan (tutucu) prime tabi;
 *   kullanıcı yolKartSgk anahtarını açarsa tamamı prim dışı. Nakit yol parası kesin prime tabi (5510 md. 80/1-c; SGK 2020/20 Genelgesi).
 * İstisnayı aşan kısım ücrete eklenir; GV'ye tabi kısım için ücret damga vergisi (binde 7,59) hesaplanır.
 * Hesap kuruş (tam sayı) üzerinden yapılır. Aynı hesap assets/js/tools/yemekyol.js içinde birebir tekrarlanır.
 * Yayındaki formül (app/tools/yemekyol/formul.json; Yönetim → Hesaplama formülleri) varsa doğrulama ve tüm tutarlar onunla
 * hesaplanır; yoksa / bozuksa aşağıdaki koddaki hesap (yedek) çalışır.
 */
final class Calculator
{
    public const YEMEK_TURLER = ['yok' => 'Yok', 'isyeri' => 'İşyerinde', 'kart' => 'Kart', 'nakit' => 'Nakit'];
    public const YOL_TURLER = ['yok' => 'Yok', 'servis' => 'Servis', 'kart' => 'Kart/bilet', 'nakit' => 'Nakit'];
    public const VARSAYILAN = ['yemek' => 300.0, 'kdv' => 10.0, 'sgkYemek' => 300.0, 'sgkYemekEski' => 158.0, 'yol' => 158.0, 'damga' => 7.59];

    public const BICIM_HATA = 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 350,00).';
    public const GUN_HATA = 'Aylık çalışılan gün sayısı 1 ile 31 arasında bir tam sayı olmalıdır.';
    public const YEMEK_TUR_HATA = 'Yemek ödeme şeklini seçin.';
    public const YOL_TUR_HATA = 'Yol ödeme şeklini seçin.';
    public const YEMEK_HATA = 'Günlük yemek bedelini girin (0\'dan büyük olmalı).';
    public const YOL_HATA = 'Günlük yol bedelini girin (0\'dan büyük olmalı).';

    public const HATA_ALAN = [
        'Tutarları' => ['yemek', 'yol'],
        'Aylık çalışılan' => ['gun'],
        'Yemek ödeme' => ['yemekTur'],
        'Yol ödeme' => ['yolTur'],
        'Günlük yemek' => ['yemek'],
        'Günlük yol' => ['yol'],
    ];

    /** Formül çıktı adları (sayısal): yemek / yol satırları, toplamlar, damga ve günlük sınırlar. */
    public const CIKTILAR = ['yemekAylik', 'yemekGvIst', 'yemekGvTabi', 'yemekSgkIst', 'yemekSgkTabi', 'yemekGunluk',
        'yolAylik', 'yolGvIst', 'yolGvTabi', 'yolSgkIst', 'yolSgkTabi', 'yolGunluk',
        'toplamAylik', 'toplamGvIst', 'toplamGvTabi', 'toplamSgkIst', 'toplamSgkTabi', 'damga', 'limitGvYemek', 'limitSgkYemek', 'limitGvYol'];

    /** Formül girdileri (parametreler girdi olarak; sonlu olmayan tutar −1 → koddakiyle aynı hata). */
    public static function formulGirdisi(int $gun, string $yemekTur, float $yemek, string $yolTur, float $yol, bool $sgkEski, array $p, bool $yolKartSgk = false, bool $kartKdvDahil = true): array
    {
        return [
            'gun' => (float) $gun, 'yemek_tur' => $yemekTur, 'yemek' => is_finite($yemek) ? $yemek : -1.0,
            'yol_tur' => $yolTur, 'yol' => is_finite($yol) ? $yol : -1.0,
            'sgk_eski_donem' => $sgkEski ? 1.0 : 0.0, 'yol_kart_sgk_istisna' => $yolKartSgk ? 1.0 : 0.0, 'kart_kdv_dahil' => $kartKdvDahil ? 1.0 : 0.0,
            'gv_yemek_siniri' => (float) $p['yemek'], 'yemek_kdv_orani' => (float) $p['kdv'], 'sgk_yemek_siniri' => (float) $p['sgkYemek'],
            'sgk_yemek_siniri_eski' => (float) $p['sgkYemekEski'], 'gv_yol_siniri' => (float) $p['yol'], 'damga_binde' => (float) $p['damga'],
        ];
    }

    /** @return array{yemek: float, kdv: float, sgkYemek: float, sgkYemekEski: float, yol: float, damga: float} */
    public static function parametreler(callable $get): array
    {
        $keys = ['yemek' => 'yemekyol_yemek_gunluk', 'kdv' => 'yemekyol_yemek_kdv', 'sgkYemek' => 'yemekyol_sgk_yemek',
            'sgkYemekEski' => 'yemekyol_sgk_yemek_eski', 'yol' => 'yemekyol_yol_gunluk', 'damga' => 'damga_ucret_binde'];
        $out = [];
        foreach ($keys as $k => $key) {
            $v = Num::parse(str_replace('.', ',', (string) $get($key, (string) self::VARSAYILAN[$k])));
            $out[$k] = $v !== null && is_finite($v) && $v >= 0 ? $v : self::VARSAYILAN[$k];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $q gun, yemekTur, yemek, yolTur, yol, sgkDonem
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q, array $p): array
    {
        $s = static fn (string $k, string $d = ''): string => trim((string) ($q[$k] ?? $d));
        $in = [
            'gun' => $s('gun', '22'),
            'yemekTur' => $s('yemekTur', 'kart'),
            'yemek' => $s('yemek'),
            'yolTur' => $s('yolTur', 'yok'),
            'yol' => $s('yol'),
            'sgkDonem' => $s('sgkDonem', 'yeni') === 'eski' ? 'eski' : 'yeni',
            // Anahtarlar: toplu taşıma kartını SGK'da prim dışı say (varsayılan kapalı); kart yemek yüklemesi KDV dahil/hariç (varsayılan dahil).
            'yolSgk' => $s('yolSgk') === '1' ? '1' : '',
            'kartKdv' => $s('kartKdv', 'dahil') === 'haric' ? 'haric' : 'dahil',
        ];
        $girdi = $in['yemek'] !== '' || $in['yol'] !== '' || $in['yemekTur'] === 'isyeri' && array_key_exists('yemekTur', $q)
            || $in['yolTur'] === 'servis' && array_key_exists('yolTur', $q);
        $sonuc = null;
        $hata = null;
        if ($girdi) {
            try {
                $sonuc = self::coz($in, $p);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /** Metin girdilerini çözer (hata sırası JS ile aynı). */
    public static function coz(array $in, array $p): array
    {
        $yemek = Num::parse($in['yemek']);
        $yol = Num::parse($in['yol']);
        if (($yemek !== null && is_nan($yemek)) || ($yol !== null && is_nan($yol))) {
            throw new \InvalidArgumentException(self::BICIM_HATA);
        }
        if (preg_match('/^\d{1,2}$/', $in['gun']) !== 1) {
            throw new \InvalidArgumentException(self::GUN_HATA);
        }
        return self::hesapla((int) $in['gun'], $in['yemekTur'], $yemek ?? 0.0, $in['yolTur'], $yol ?? 0.0, $in['sgkDonem'] === 'eski', $p, $in['yolSgk'] === '1', $in['kartKdv'] !== 'haric');
    }

    /**
     * @return array{gun: int, yemek: array, yol: array, toplam: array, damga: float,
     *               limit: array{gvYemek: float, sgkYemek: float, gvYol: float}}
     *   satırlar: aylik, gvIst, gvTabi, sgkIst, sgkTabi (TL)
     * @throws \InvalidArgumentException
     */
    public static function hesapla(int $gun, string $yemekTur, float $yemek, string $yolTur, float $yol, bool $sgkEski, array $p, bool $yolKartSgk = false, bool $kartKdvDahil = true): array
    {
        $f = Arac::sayilar('yemekyol', self::formulGirdisi($gun, $yemekTur, $yemek, $yolTur, $yol, $sgkEski, $p, $yolKartSgk, $kartKdvDahil), self::CIKTILAR);
        if ($f !== null) {
            $satir = static fn (string $g): array => ['aylik' => $f[$g . 'Aylik'], 'gvIst' => $f[$g . 'GvIst'], 'gvTabi' => $f[$g . 'GvTabi'],
                'sgkIst' => $f[$g . 'SgkIst'], 'sgkTabi' => $f[$g . 'SgkTabi']];
            return [
                'gun' => $gun,
                'yemekTur' => $yemekTur,
                'yolTur' => $yolTur,
                'yemek' => $satir('yemek') + ['gunluk' => $f['yemekGunluk']],
                'yol' => $satir('yol') + ['gunluk' => $f['yolGunluk']],
                'toplam' => $satir('toplam'),
                'damga' => $f['damga'],
                'limit' => ['gvYemek' => $f['limitGvYemek'], 'sgkYemek' => $f['limitSgkYemek'], 'gvYol' => $f['limitGvYol']],
            ];
        }
        if ($gun < 1 || $gun > 31) {
            throw new \InvalidArgumentException(self::GUN_HATA);
        }
        if (!isset(self::YEMEK_TURLER[$yemekTur])) {
            throw new \InvalidArgumentException(self::YEMEK_TUR_HATA);
        }
        if (!isset(self::YOL_TURLER[$yolTur])) {
            throw new \InvalidArgumentException(self::YOL_TUR_HATA);
        }
        if (in_array($yemekTur, ['kart', 'nakit'], true) && !Num::valid($yemek, 0.01, 1e7)) {
            throw new \InvalidArgumentException(self::YEMEK_HATA);
        }
        if ($yolTur === 'kart' || $yolTur === 'nakit') {
            if (!Num::valid($yol, 0.01, 1e7)) {
                throw new \InvalidArgumentException(self::YOL_HATA);
            }
        }
        if (!is_finite($yemek) || $yemek < 0 || $yemek > 1e7) {
            throw new \InvalidArgumentException(self::YEMEK_HATA);
        }
        if (!is_finite($yol) || $yol < 0 || $yol > 1e7) {
            throw new \InvalidArgumentException(self::YOL_HATA);
        }
        $gvYemekK = self::rk($p['yemek'] * 100 * ($yemekTur === 'kart' && $kartKdvDahil ? 1 + $p['kdv'] / 100 : 1));
        $sgkYemekK = self::rk(($sgkEski ? $p['sgkYemekEski'] : $p['sgkYemek']) * 100);
        $gvYolK = self::rk($p['yol'] * 100);

        $yK = $yemekTur === 'yok' ? 0 : self::rk($yemek * 100);
        $yemekS = match ($yemekTur) {
            'yok' => [0, 0, 0],
            'isyeri' => [$yK, $yK, $yK],
            // 01.01–16.04.2026: yalnız yemekte kullanılabilen kart/kupon tamamen prim dışı (SGK 2024/17 Genelgesi)
            'kart' => [$yK, min($yK, $gvYemekK), $sgkEski ? $yK : min($yK, $sgkYemekK)],
            default => [$yK, min($yK, $gvYemekK), min($yK, $sgkYemekK)],
        };
        $oK = $yolTur === 'yok' ? 0 : self::rk($yol * 100);
        $yolS = match ($yolTur) {
            'yok' => [0, 0, 0],
            'servis' => [$oK, $oK, $oK],
            // Kart/bilet: SGK'da varsayılan prime tabi (tutucu); anahtar açıksa ayni yardım olarak prim dışı.
            'kart' => [$oK, min($oK, $gvYolK), $yolKartSgk ? $oK : 0],
            default => [$oK, 0, 0], // nakit yol parası: GV istisnası yok, prime tabi (5510 md. 80/1-c; SGK 2020/20 Genelgesi)
        };
        $satir = static fn (array $d): array => [
            'aylik' => $d[0] * $gun / 100.0,
            'gvIst' => $d[1] * $gun / 100.0,
            'gvTabi' => ($d[0] - $d[1]) * $gun / 100.0,
            'sgkIst' => $d[2] * $gun / 100.0,
            'sgkTabi' => ($d[0] - $d[2]) * $gun / 100.0,
            'gunluk' => $d[0] / 100.0,
        ];
        $ye = $satir($yemekS);
        $yo = $satir($yolS);
        $top = [];
        foreach (['aylik', 'gvIst', 'gvTabi', 'sgkIst', 'sgkTabi'] as $k) {
            $top[$k] = (self::rk($ye[$k] * 100) + self::rk($yo[$k] * 100)) / 100.0;
        }
        $damga = self::rk($top['gvTabi'] * 100 * $p['damga'] / 1000) / 100.0;
        return [
            'gun' => $gun,
            'yemekTur' => $yemekTur,
            'yolTur' => $yolTur,
            'yemek' => $ye,
            'yol' => $yo,
            'toplam' => $top,
            'damga' => $damga,
            'limit' => ['gvYemek' => $gvYemekK / 100.0, 'sgkYemek' => $sgkYemekK / 100.0, 'gvYol' => $gvYolK / 100.0],
        ];
    }

    /** Kuruş cinsinden değeri tam kuruşa yuvarlar (JS: Math.floor(x + 0.5 + 1e-6)). */
    private static function rk(float $x): int
    {
        return (int) floor($x + 0.5 + 1e-6);
    }
}
