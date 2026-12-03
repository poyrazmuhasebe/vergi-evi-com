<?php
declare(strict_types=1);

namespace App\Tools\Borclanma;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Borçlanma tutarı: doğum, askerlik ve 5510 md. 41'deki diğer türler; yurt dışı borçlanması (3201 sayılı Kanun md. 4).
 *
 *   borçlanma tutarı = borçlanılan gün × seçilen günlük kazanç × prim oranı / 100
 *
 * Prim oranı (5510 md. 41/1; 7566 s.K. md. 21 ile 01.01.2026'dan itibaren): doğum (41/1-a) %32, askerlik (41/1-b) ve
 * diğer borçlanmalar %45. Formda oran boş bırakılırsa türün varsayılan oranı kullanılır.
 * - Doğum: her doğum için en fazla 720 gün, en fazla 3 doğum (toplam 2.160 gün).
 * - Askerlik: er/erbaş olarak silah altında (veya yedek subay okulunda) geçen süre kadar gün.
 * - Yurt dışı (3201 md. 1, 4): 18 yaşından sonra yurt dışında geçen sigortalılık, araya/sona düşen işsizlik ve ev kadınlığı süreleri;
 *   oran %45 (borclanma_prim_orani_yurtdisi), ödeme süresi tebliğden 3 ay (borclanma_odeme_suresi_yurtdisi_ay). Kanunda toplam gün sınırı
 *   yoktur; araç 18.000 günle sınırlar (teknik sınır).
 * - Doktora / tıpta uzmanlık (41/1-d; teknik sınır 2.520 gün), avukatlık stajı (41/1-e; staj süresi 1 yıl = 360 gün), kısmi süreli çalışma
 *   (41/1-i; GSS primi ödenmiş süreler için %39: borclanma_prim_orani_kismi_gss) ve diğer md. 41 bentleri (%45; 18.000 gün).
 *   Diğer türlerin ödeme süresi tebliğden 1 ay (borclanma_odeme_suresi_ay).
 * - Günlük kazanç, prime esas günlük kazancın alt (asgari ücret / 30) ve üst (alt × tavan katsayısı) sınırı arasındadır.
 * Aynı formül görünüm betiğinde birebir tekrarlanır (app/tools/borclanma/views/index.php).
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır
 * (ilk hâli app/tools/borclanma/formul.json); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 * Günlük kazanç sınır uyarısı tutarları metne yazdığı için kodda üretilir (formül 'kazancAralikDisi' işaretini verir).
 */
final class Calculator
{
    public const DOGUM_AZAMI_GUN = 720;
    public const DOGUM_AZAMI_SAYI = 3;
    public const ASKERLIK_AZAMI_GUN = 2190;
    /** Borçlanma türleri (form değeri => etiket). */
    public const TURLER = [
        'dogum' => 'Doğum (md. 41/1-a)',
        'askerlik' => 'Askerlik (md. 41/1-b)',
        'yurtdisi' => 'Yurt dışı (3201 s.K.)',
        'doktora' => 'Doktora / tıpta uzmanlık (md. 41/1-d)',
        'avukatlik' => 'Avukatlık stajı (md. 41/1-e)',
        'kismi' => 'Kısmi süreli çalışma (md. 41/1-i)',
        'diger' => 'Diğer md. 41 borçlanmaları',
    ];
    /** Türe göre azami gün (doğumda doğum başına) ve aşıldığında verilen mesaj. */
    public const GUN_SINIRI = [
        'dogum' => [720, 'Her doğum için borçlanılacak gün 1 ile 720 arasında olmalıdır.'],
        'askerlik' => [2190, 'Askerlik süresi 1 ile 2.190 gün arasında olmalıdır.'],
        'yurtdisi' => [18000, 'Yurt dışı borçlanmasında gün 1 ile 18.000 arasında olmalıdır.'],
        'doktora' => [2520, 'Doktora / tıpta uzmanlık borçlanmasında gün 1 ile 2.520 arasında olmalıdır.'],
        'avukatlik' => [360, 'Avukatlık stajı borçlanmasında gün 1 ile 360 arasında olmalıdır.'],
        'kismi' => [18000, 'Kısmi süreli çalışma borçlanmasında gün 1 ile 18.000 arasında olmalıdır.'],
        'diger' => [18000, 'Borçlanılacak gün 1 ile 18.000 arasında olmalıdır.'],
    ];
    public const TUR_HATA = 'Borçlanma türünü listeden seçin.';
    /** Ödeme süresi (ay) kod varsayılanları: yurt dışı 3 ay (3201 md. 4), diğerleri 1 ay (5510 md. 41). */
    public const ODEME_SURESI = 1;
    public const ODEME_SURESI_YURTDISI = 3;

    /**
     * Form (GET) değerlerini doğrular ve hesapla() argümanlarına çevirir. JS kapalı istekte geçersiz değer sessizce
     * varsayılana çevrilmez, Türkçe hata verilir. Oran boşsa türün varsayılan oranı alınır: doğum $oranDogum; yurt dışı $ekOran['yurtdisi'];
     * kısmi süreli çalışmada GSS primi ödenmiş süre ($q['gss'] = 1) $ekOran['kismi_gss']; diğer türler $oranAskerlik (md. 41 genel oranı).
     *
     * @param array<string, mixed> $q
     * @param array{yurtdisi?:float, kismi_gss?:float} $ekOran
     * @return array{tur:string, dogum:int, gun:int, kazanc:float, oran:float}
     * @throws \InvalidArgumentException
     */
    public static function formdan(array $q, float $oranDogum, float $oranAskerlik, float $alt, array $ekOran = []): array
    {
        $tur = (string) ($q['tur'] ?? 'dogum');
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        $dogum = trim((string) ($q['dogum'] ?? '1'));
        if ($tur === 'dogum' && !preg_match('/^[1-3]$/', $dogum)) {
            throw new \InvalidArgumentException('Doğum sayısı 1 ile 3 arasında olmalıdır.');
        }
        $gun = trim((string) ($q['gun'] ?? ''));
        if (!preg_match('/^\d{1,5}$/', $gun)) {
            throw new \InvalidArgumentException('Gün sayısını tam sayı olarak girin (ör. 720).');
        }
        $ktip = (string) ($q['ktip'] ?? 'asgari');
        if (!in_array($ktip, ['asgari', 'ozel'], true)) {
            throw new \InvalidArgumentException('Günlük kazanç seçeneğini belirtin (alt sınır veya kendim belirleyeyim).');
        }
        $oranS = trim((string) ($q['oran'] ?? ''));
        $oran = $oranS === '' ? self::varsayilanOran($tur, (string) ($q['gss'] ?? '') === '1', $oranDogum, $oranAskerlik, $ekOran) : Num::parse($oranS);
        $kazanc = $ktip === 'ozel' ? Num::parse((string) ($q['kazanc'] ?? '')) : $alt;
        if ($kazanc === null) {
            throw new \InvalidArgumentException('"Kendim belirleyeyim" seçiliyken günlük kazancı girin.');
        }
        if (is_nan($oran) || is_nan($kazanc)) {
            throw new \InvalidArgumentException('Günlük kazanç ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 2.500,00).');
        }
        return ['tur' => $tur, 'dogum' => $tur === 'dogum' ? (int) $dogum : 1, 'gun' => (int) $gun, 'kazanc' => $kazanc, 'oran' => $oran];
    }

    /** Türün varsayılan prim oranı (oran alanı boşken). */
    public static function varsayilanOran(string $tur, bool $gss, float $oranDogum, float $oranAskerlik, array $ekOran = []): float
    {
        return match (true) {
            $tur === 'dogum' => $oranDogum,
            $tur === 'yurtdisi' => (float) ($ekOran['yurtdisi'] ?? 45.0),
            $tur === 'kismi' && $gss => (float) ($ekOran['kismi_gss'] ?? 39.0),
            default => $oranAskerlik,
        };
    }

    /** Yayındaki formül yurt dışı / md. 41 türleri kipini (02.12.2026) tanıyor mu? (harc/gecikmezammi/kredi ile aynı koruma) */
    public static function formulKipli(): bool
    {
        $d = Arac::derli('borclanma');
        return $d !== null && in_array('odemeSuresiAy', array_column($d['ciktilar'], 'ad'), true);
    }

    /** Borç tebliğinden itibaren ödeme süresi (ay): yurt dışı 3201 md. 4, diğerleri 5510 md. 41 (Yıllık Parametreler; formülle aynı değer). */
    public static function odemeSuresi(string $tur): float
    {
        return $tur === 'yurtdisi'
            ? floor(Tax::sayiParam('borclanma_odeme_suresi_yurtdisi_ay', self::ODEME_SURESI_YURTDISI))
            : floor(Tax::sayiParam('borclanma_odeme_suresi_ay', self::ODEME_SURESI));
    }

    /**
     * @return array{tur:string, toplamGun:int, gunlukKazanc:float, gunlukPrim:float, toplam:float,
     *               asgariToplam:float, azamiToplam:float, aylikPrim:float, yil:float, odemeSuresiAy:float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, int $dogumSayisi, int $gun, float $gunlukKazanc, float $oran, float $alt, float $ust): array
    {
        // Yayındaki formül yurt dışı / md. 41 türleri kipinden önceki sürümse (odemeSuresiAy çıktısı yok): yeni türler koddaki hesapla
        // (eski tanım "doğum veya askerlik" hatası verirdi); doğum ve askerlik eski formülle, ödeme süresi koddan.
        $kipli = self::formulKipli();
        $f = $kipli || in_array($tur, ['dogum', 'askerlik'], true) ? Arac::sayilar('borclanma', [
            'tur' => $tur, 'dogum_sayisi' => (float) $dogumSayisi, 'gun' => (float) $gun, 'gunluk_kazanc' => $gunlukKazanc,
            'prim_orani' => $oran, 'kazanc_alt_siniri' => $alt, 'kazanc_ust_siniri' => $ust,
        ], ['toplamGun', 'gunlukKazanc', 'gunlukPrim', 'toplam', 'asgariToplam', 'azamiToplam', 'aylikPrim', 'yil', 'kazancAralikDisi', ...($kipli ? ['odemeSuresiAy'] : [])]) : null;
        if ($f !== null) {
            $f['odemeSuresiAy'] ??= self::odemeSuresi($tur);
            if ($f['kazancAralikDisi'] !== 0.0) {
                throw new \InvalidArgumentException(self::kazancHatasi($alt, $ust));
            }
            return ['tur' => $tur, 'toplamGun' => (int) $f['toplamGun'], 'gunlukKazanc' => $f['gunlukKazanc'], 'gunlukPrim' => $f['gunlukPrim'],
                'toplam' => $f['toplam'], 'asgariToplam' => $f['asgariToplam'], 'azamiToplam' => $f['azamiToplam'], 'aylikPrim' => $f['aylikPrim'], 'yil' => $f['yil'],
                'odemeSuresiAy' => $f['odemeSuresiAy']];
        }
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        if ($tur === 'dogum') {
            if ($dogumSayisi < 1 || $dogumSayisi > self::DOGUM_AZAMI_SAYI) {
                throw new \InvalidArgumentException('Doğum sayısı 1 ile 3 arasında olmalıdır.');
            }
            if ($gun < 1 || $gun > self::DOGUM_AZAMI_GUN) {
                throw new \InvalidArgumentException('Her doğum için borçlanılacak gün 1 ile 720 arasında olmalıdır.');
            }
            $toplamGun = $dogumSayisi * $gun;
        } else {
            [$azami, $mesaj] = self::GUN_SINIRI[$tur];
            if ($gun < 1 || $gun > $azami) {
                throw new \InvalidArgumentException($mesaj);
            }
            $toplamGun = $gun;
        }
        if ($oran <= 0 || $oran > 100) {
            throw new \InvalidArgumentException('Prim oranı 0 ile 100 arasında olmalıdır.');
        }
        if ($alt <= 0 || $ust < $alt) {
            throw new \InvalidArgumentException('Günlük kazanç alt ve üst sınırı geçersiz.');
        }
        if (!is_finite($gunlukKazanc) || $gunlukKazanc < $alt - 0.005 || $gunlukKazanc > $ust + 0.005) {
            throw new \InvalidArgumentException(self::kazancHatasi($alt, $ust));
        }
        return [
            'tur' => $tur,
            'toplamGun' => $toplamGun,
            'gunlukKazanc' => Num::round2($gunlukKazanc),
            'gunlukPrim' => Num::round2($gunlukKazanc * $oran / 100),
            'toplam' => Num::round2($toplamGun * $gunlukKazanc * $oran / 100),
            'asgariToplam' => Num::round2($toplamGun * $alt * $oran / 100),
            'azamiToplam' => Num::round2($toplamGun * $ust * $oran / 100),
            'aylikPrim' => Num::round2(30 * $gunlukKazanc * $oran / 100),
            'yil' => Num::round2($toplamGun / 360),
            'odemeSuresiAy' => self::odemeSuresi($tur),
        ];
    }

    /** Günlük kazanç sınır dışı uyarısı (tutarlar metinde; formül ve yedek hesap ortak). */
    private static function kazancHatasi(float $alt, float $ust): string
    {
        return 'Günlük kazanç ' . Num::tl($alt) . "\u{00A0}TL ile " . Num::tl($ust) . "\u{00A0}TL arasında olmalıdır.";
    }
}
