<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

/**
 * "Bugünün özeti" ekranının karşılaştırma metinleri ve kurallı öngörü satırları (Z3; saf PHP, veritabanına dokunmaz, test edilebilir).
 * Kurallar bilinçli olarak basittir; "yapay zekâ" yorumu yoktur. Düşük trafikte (AZ_VERI'den az ziyaret) yüzde verilmez: küçük sayılarda
 * %50 gibi oranlar yanıltıcıdır (2 → 3 ziyaret "%50 artış" olur). O durumda sayı farkı ve "az veri" notu yazılır.
 * Bugün yarım gündür: karşılaştırmalar dünün ve geçen haftanın AYNI SAATİNE KADAR başlamış ziyaretlerle yapılır (Rapor::ziyaretOzeti $basKadar).
 * Dönen metinler düz metindir (HTML değil); görünüm e() ile kaçışlar (giriş yolu ziyaretçiden gelir).
 */
final class Ongoru
{
    /** Bu sayıdan az ziyarette yüzde yerine sayı farkı ve "az veri" notu. */
    public const AZ_VERI = 20;

    /** Yüzde değişimin "hemen hemen aynı" sayıldığı eşik (mutlak, yüzde puanı). */
    public const AYNI_ESIK = 5;

    /**
     * Karşılaştırma farkı. $tur: sayi (adet; yeterli veride yüzde, az veride sayı farkı), ondalik (sayfa/ziyaret), oran (0–1; yüzde puanı),
     * sure (saniye). Önceki değer yoksa ya da karşılaştırılamıyorsa '—'.
     * @return array{metin: string, yon: int, aciklama: string}
     */
    public static function fark(float $simdi, float $once, string $tur = 'sayi', bool $az = false): array
    {
        $d = $simdi - $once;
        $yon = abs($d) < 1e-9 ? 0 : ($d > 0 ? 1 : -1);
        $isaret = $yon > 0 ? '+' : ($yon < 0 ? '−' : '');
        $metin = match ($tur) {
            'oran' => $isaret . self::sayi(abs($d) * 100) . ' puan',
            'sure' => $isaret . self::sure((int) round(abs($d))),
            'ondalik' => $isaret . number_format(abs($d), 1, ',', '.'),
            default => ($az || $once <= 0) ? $isaret . self::sayi(abs($d)) : $isaret . '%' . self::sayi(abs($d) / $once * 100),
        };
        if ($yon === 0) {
            $metin = 'aynı';
        }
        $aciklama = $yon === 0 ? 'değişmedi' : ($yon > 0 ? 'artış' : 'azalış');
        return ['metin' => $metin, 'yon' => $yon, 'aciklama' => $aciklama];
    }

    /**
     * Öngörü satırları. Girdi:
     *  bugun, dun, hafta: Rapor::ziyaretOzeti dizileri (dun/hafta: aynı saate kadar başlamış ziyaretler)
     *  saat: 'HH:MM' (şimdiki saat), giris: Rapor::girisSayfalari, girisAd: ilk giriş sayfasının okunur adı,
     *  kanallar: Rapor::kanallar, araclar: Rapor::araclar, supheli: bugünkü şüpheli ziyaret sayısı, supheliDahil: süzgeçte dahil mi
     * @return list<string>
     */
    public static function uret(array $v): array
    {
        $b = $v['bugun'] ?? [];
        $n = (int) ($b['ziyaret'] ?? 0);
        $saat = (string) ($v['saat'] ?? '');
        $az = $n < self::AZ_VERI;
        $out = [];
        $supheli = (int) ($v['supheli'] ?? 0);
        $supheliDahil = (bool) ($v['supheliDahil'] ?? false);
        if ($n === 0) {
            $out[] = 'Bugün saat ' . $saat . ' itibarıyla seçili süzgeçte ziyaret yok.';
            if ($supheli > 0 && !$supheliDahil) {
                $out[] = self::sayi($supheli) . ' şüpheli ziyaret ayrı tutuldu (insan sayılarına katılmadı).';
            }
            return $out;
        }
        foreach (['dun' => 'dünün', 'hafta' => 'geçen haftanın aynı gününün'] as $k => $ad) {
            $o = (int) (($v[$k] ?? [])['ziyaret'] ?? 0);
            if ($az || $o < self::AZ_VERI) {
                $out[] = 'Bugün şu ana kadar ' . self::sayi($n) . ' ziyaret; ' . $ad . ' aynı saatine kadar ' . self::sayi($o) . ' ziyaret vardı (az veri: yüzde verilmedi).';
                continue;
            }
            $p = (int) round(($n - $o) / $o * 100);
            $out[] = abs($p) < self::AYNI_ESIK
                ? 'Ziyaret sayısı ' . $ad . ' aynı saatiyle hemen hemen aynı (' . self::sayi($n) . ' / ' . self::sayi($o) . ').'
                : 'Bugün ziyaret ' . $ad . ' aynı saatine göre %' . self::sayi(abs($p)) . ' ' . ($p > 0 ? 'fazla' : 'az') . ' (' . self::sayi($n) . ' / ' . self::sayi($o) . ').';
        }
        $giris = ($v['giris'] ?? [])[0] ?? null;
        if ($giris !== null && (int) $giris['ziyaret'] > 0) {
            $ad = (string) ($v['girisAd'] ?? '') !== '' ? (string) $v['girisAd'] : (string) $giris['yol'];
            $out[] = 'En çok giriş: ' . $ad . ' (' . self::sayi((int) $giris['ziyaret']) . ' ziyaret'
                . ($az ? '' : ', %' . self::sayi((int) $giris['ziyaret'] / $n * 100)) . ').';
        }
        $kanal = array_column($v['kanallar'] ?? [], 'ziyaret', 'kanal');
        $org = (int) ($kanal['organik'] ?? 0);
        $out[] = $az
            ? 'Arama motorlarından ' . self::sayi($org) . ' ziyaret (toplam ' . self::sayi($n) . '; az veri).'
            : 'Organik arama payı %' . self::sayi($org / $n * 100) . ' (' . self::sayi($org) . ' / ' . self::sayi($n) . ' ziyaret).';
        if (($kanal['asistan'] ?? 0) > 0) {
            $out[] = 'Yapay zekâ asistanlarından ' . self::sayi((int) $kanal['asistan']) . ' ziyaret geldi.';
        }
        $arac = ($v['araclar'] ?? [])[0] ?? null;
        if ($arac !== null && (int) $arac['g'] > 0) {
            $out[] = 'En çok görüntülenen araç: ' . ((string) $arac['ad'] !== '' ? (string) $arac['ad'] : (string) $arac['slug']) . ' (' . self::sayi((int) $arac['g']) . ' görüntüleme).';
        }
        if (!$az && (float) ($b['hemenCikma'] ?? 0) >= 0.7) {
            $out[] = 'Hemen çıkma oranı yüksek: ziyaretlerin %' . self::sayi((float) $b['hemenCikma'] * 100) . ' kadarı tek sayfada bitti.';
        }
        if ($supheli > 0 && !$supheliDahil) {
            $out[] = $supheli >= $n
                ? 'Şüpheli ziyaret (' . self::sayi($supheli) . ') insan ziyaretinden (' . self::sayi($n) . ') fazla; ayrıntı "Bot ve güvenlik" ekranında.'
                : self::sayi($supheli) . ' şüpheli ziyaret ayrı tutuldu (insan sayılarına katılmadı).';
        }
        return $out;
    }

    /** Saniye → "45 sn", "2 dk 5 sn". */
    public static function sure(int $s): string
    {
        $s = max(0, $s);
        return $s < 60 ? $s . ' sn' : intdiv($s, 60) . ' dk' . ($s % 60 > 0 ? ' ' . ($s % 60) . ' sn' : '');
    }

    private static function sayi(float $n): string
    {
        return number_format(round($n), 0, ',', '.');
    }
}
