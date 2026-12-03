<?php
declare(strict_types=1);

namespace App\Tools\Isgunu;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;

/**
 * İki tarih arası iş günü (başlangıç ve bitiş günü dahil).
 *
 * - Pazar her zaman tatil; Cumartesi seçeneğe göre iş günü veya tatil.
 * - Sabit tarihli resmî tatiller (2429 sayılı Kanun) her yıl için kodda üretilir; 28 Ekim yarım gündür.
 * - Dinî bayramlar parametre listesinden gelir (yıl → Ramazan ve Kurban Bayramı 1. günü). Arife yarım gün,
 *   Ramazan Bayramı 3 gün, Kurban Bayramı 4 gün tatildir.
 * - Arife ve 28 Ekim seçeneğe göre 0,5 iş günü (yarım) ya da tam iş günü sayılır.
 * - Tatil hafta sonuna denk gelirse ayrıca düşülmez.
 * Aynı kurallar görünümün betiğinde birebir tekrarlanır.
 */
final class Calculator
{
    public const AZAMI_GUN = 7400; // ~20 yıl
    public const VARSAYILAN_BAYRAMLAR = '{"2026":{"ramazan":"2026-03-20","kurban":"2026-05-27"},"2027":{"ramazan":"2027-03-09","kurban":"2027-05-16"}}';
    public const HATA_TARIH = 'Başlangıç ve bitiş tarihlerini geçerli biçimde seçin.';
    private const GUNLER = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];

    /**
     * Parametre metnini çözer: {"2026":{"ramazan":"2026-03-20","kurban":"2026-05-27"}, …}. Geçersiz kayıtlar atlanır.
     * @return array<int, array{ramazan?: string, kurban?: string}>
     */
    public static function bayramlar(string $json): array
    {
        $raw = json_decode($json, true);
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $yil => $v) {
            if (!is_array($v) || !preg_match('/^\d{4}$/', (string) $yil)) {
                continue;
            }
            foreach (['ramazan', 'kurban'] as $k) {
                $s = $v[$k] ?? null;
                if (is_string($s) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                    $out[(int) $yil][$k] = $s;
                }
            }
        }
        return $out;
    }

    /**
     * Bir yılın tatil günleri: tarih => [ad, değer]. Değer 0 = tam gün tatil, 0.5 = yarım gün.
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @return array<string, array{0: string, 1: float}>
     */
    public static function tatiller(int $yil, array $bayramlar): array
    {
        $t = [];
        $ekle = static function (string $tarih, string $ad, float $deger) use (&$t): void {
            if (isset($t[$tarih])) {
                $t[$tarih] = [$t[$tarih][0] . ' / ' . $ad, min($t[$tarih][1], $deger)];
            } else {
                $t[$tarih] = [$ad, $deger];
            }
        };
        $y = sprintf('%04d', $yil);
        $ekle("{$y}-01-01", 'Yılbaşı', 0);
        $ekle("{$y}-04-23", 'Ulusal Egemenlik ve Çocuk Bayramı', 0);
        $ekle("{$y}-05-01", 'Emek ve Dayanışma Günü', 0);
        $ekle("{$y}-05-19", 'Atatürk\'ü Anma, Gençlik ve Spor Bayramı', 0);
        if ($yil >= 2017) {
            $ekle("{$y}-07-15", 'Demokrasi ve Millî Birlik Günü', 0);
        }
        $ekle("{$y}-08-30", 'Zafer Bayramı', 0);
        $ekle("{$y}-10-28", 'Cumhuriyet Bayramı arifesi (öğleden sonra)', 0.5);
        $ekle("{$y}-10-29", 'Cumhuriyet Bayramı', 0);
        $b = $bayramlar[$yil] ?? [];
        foreach (['ramazan' => ['Ramazan Bayramı', 3], 'kurban' => ['Kurban Bayramı', 4]] as $k => [$ad, $sure]) {
            if (empty($b[$k])) {
                continue;
            }
            $ilk = new \DateTimeImmutable($b[$k], new \DateTimeZone('UTC'));
            $ekle($ilk->modify('-1 day')->format('Y-m-d'), $ad . ' arifesi (öğleden sonra)', 0.5);
            for ($i = 0; $i < $sure; $i++) {
                $ekle($ilk->modify("+{$i} days")->format('Y-m-d'), $ad . ' ' . ($i + 1) . '. gün', 0);
            }
        }
        ksort($t);
        return $t;
    }

    /** Y-m-d biçimli, takvimde var olan ve 1950–2100 arasındaki tarih; aksi halde null (JS: dnum). */
    public static function tarih(mixed $v): ?\DateTimeImmutable
    {
        $s = is_string($v) ? trim($v) : '';
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[1] >= 1950 && (int) $m[1] <= 2100
            ? new \DateTimeImmutable($s, new \DateTimeZone('Europe/Istanbul')) : null;
    }

    /**
     * Sorgu parametrelerini (JS kapalıyken GET formu) okur ve hesaplar. Sorguda tarih yoksa içinde bulunulan ay hesaplanır;
     * tarih gönderilmiş ama geçersizse (ör. 2026-02-30) varsayılana dönülmez, JS ile aynı Türkçe hata verilir.
     * @param array<string, mixed> $q
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @return array{in: array{bas: string, bit: string, cumartesi: bool, tatil: bool, arife: bool}, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function sorgu(array $q, \DateTimeImmutable $today, array $bayramlar): array
    {
        $girdi = array_key_exists('bas', $q) || array_key_exists('bit', $q);
        $str = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $bas = $girdi ? self::tarih($q['bas'] ?? null) : $today->modify('first day of this month');
        $bit = $girdi ? self::tarih($q['bit'] ?? null) : $today->modify('last day of this month');
        $in = [
            'bas' => $bas ? $bas->format('Y-m-d') : $str('bas'),
            'bit' => $bit ? $bit->format('Y-m-d') : $str('bit'),
            'cumartesi' => ($q['cumartesi'] ?? '') === '1',
            'tatil' => ($q['tatil'] ?? ($girdi ? '' : '1')) === '1',
            'arife' => ($q['arife'] ?? ($girdi ? '' : '1')) === '1',
        ];
        $sonuc = null;
        $hata = null;
        if ($bas === null || $bit === null) {
            $hata = self::HATA_TARIH;
        } else {
            try {
                $sonuc = self::hesap($bas, $bit, $in['cumartesi'], $in['tatil'], $in['arife'], $bayramlar);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /**
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @return array{isGunu: float, takvim: int, haftaSonu: int, tatil: int, yarim: int, eksikYillar: int[],
     *               liste: array<int, array{tarih: string, gun: string, ad: string, etki: string}>}
     * @throws \InvalidArgumentException
     */
    public static function hesap(\DateTimeImmutable $bas, \DateTimeImmutable $bit, bool $cumartesi, bool $tatilDus, bool $arifeYarim, array $bayramlar): array
    {
        $utc = new \DateTimeZone('UTC');
        $bas = new \DateTimeImmutable($bas->format('Y-m-d'), $utc);
        $bit = new \DateTimeImmutable($bit->format('Y-m-d'), $utc);
        if ($bit < $bas) {
            throw new \InvalidArgumentException('Bitiş tarihi başlangıç tarihinden önce olamaz.');
        }
        // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki koddaki hesap (yedek).
        $f = self::formul($bas, $bit, $cumartesi, $tatilDus, $arifeYarim, $bayramlar);
        if ($f !== null) {
            return $f;
        }
        $takvim = intdiv($bit->getTimestamp() - $bas->getTimestamp(), 86400) + 1;
        if ($takvim > self::AZAMI_GUN) {
            throw new \InvalidArgumentException('Tarih aralığı en fazla 20 yıl olabilir.');
        }
        $yillar = [];
        $eksik = [];
        if ($tatilDus) {
            for ($y = (int) $bas->format('Y'); $y <= (int) $bit->format('Y'); $y++) {
                $yillar[$y] = self::tatiller($y, $bayramlar);
                if (empty($bayramlar[$y]['ramazan']) || empty($bayramlar[$y]['kurban'])) {
                    $eksik[] = $y;
                }
            }
        }
        $is = 0.0;
        $hs = 0;
        $tatil = 0;
        $yarim = 0;
        $liste = [];
        for ($i = 0, $g = $bas; $i < $takvim; $i++, $g = $g->modify('+1 day')) {
            $dow = (int) $g->format('N');
            $haftaIci = $dow <= 5 || ($dow === 6 && $cumartesi);
            $key = $g->format('Y-m-d');
            $h = $tatilDus ? ($yillar[(int) $g->format('Y')][$key] ?? null) : null;
            if (!$haftaIci) {
                $hs++;
            }
            $deger = $haftaIci ? 1.0 : 0.0;
            $etki = 'Hafta sonuna denk geliyor';
            if ($h !== null && $haftaIci) {
                if ($h[1] < 0.5) {
                    $deger = 0.0;
                    $tatil++;
                    $etki = 'İş günü düşüldü';
                } elseif ($arifeYarim) {
                    $deger = 0.5;
                    $yarim++;
                    $etki = 'Yarım gün sayıldı';
                } else {
                    $etki = 'Tam iş günü sayıldı';
                }
            }
            $is += $deger;
            if ($h !== null) {
                $liste[] = ['tarih' => $g->format('d.m.Y'), 'gun' => self::GUNLER[$dow], 'ad' => $h[0], 'etki' => $etki];
            }
        }
        return [
            'isGunu' => $is,
            'takvim' => $takvim,
            'haftaSonu' => $hs,
            'tatil' => $tatil,
            'yarim' => $yarim,
            'eksikYillar' => $eksik,
            'liste' => $liste,
        ];
    }

    /**
     * Yayındaki formülle hesap (app/tools/isgunu/formul.json); formül yoksa, bozuksa ya da beklenen türde çıktı vermezse null.
     * Tatiller kodda üretilip liste girdisi olarak verilir; tatil listesi (döküm) formülün tatil satırlarından, adlarıyla kodda kurulur.
     * Doğrulama hatası (tarih sırası, 20 yıl) DogrulamaHatasi olarak fırlar.
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     */
    private static function formul(\DateTimeImmutable $bas, \DateTimeImmutable $bit, bool $cumartesi, bool $tatilDus, bool $arifeYarim, array $bayramlar): ?array
    {
        $yillar = [];
        $eksik = [];
        $liste = [];
        if ($tatilDus && $bit >= $bas && (int) $bit->format('Y') - (int) $bas->format('Y') <= 25) {
            for ($y = (int) $bas->format('Y'); $y <= (int) $bit->format('Y'); $y++) {
                $yillar[$y] = self::tatiller($y, $bayramlar);
                if (empty($bayramlar[$y]['ramazan']) || empty($bayramlar[$y]['kurban'])) {
                    $eksik[] = $y;
                }
                foreach ($yillar[$y] as $t => $h) {
                    $liste[] = ['tarih' => $t, 'deger' => (float) $h[1]];
                }
            }
        }
        $c = Arac::calistir('isgunu', ['bas' => $bas->format('Y-m-d'), 'bit' => $bit->format('Y-m-d'), 'cumartesi' => $cumartesi ? 1.0 : 0.0,
            'tatil_dus' => $tatilDus ? 1.0 : 0.0, 'arife_yarim' => $arifeYarim ? 1.0 : 0.0, 'tatiller' => $liste]);
        if ($c === null || !(($c['tatilGunleri'] ?? null) instanceof Plan)) {
            return null;
        }
        foreach (['isGunu', 'takvim', 'haftaSonu', 'tatil', 'yarim'] as $k) {
            if (!is_float($c[$k] ?? null)) {
                return null;
            }
        }
        $dokum = [];
        foreach ($c['tatilGunleri']->satirlar as $r) {
            if (($r['aralikta'] ?? null) !== true) {
                continue;
            }
            $t = is_string($r['tarih'] ?? null) ? $r['tarih'] : '';
            $h = $yillar[(int) substr($t, 0, 4)][$t] ?? null;
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $t, new \DateTimeZone('UTC'));
            if ($h === null || $d === false || !is_bool($r['hafta_ici'] ?? null)) {
                return null;
            }
            $etki = !$r['hafta_ici'] ? 'Hafta sonuna denk geliyor'
                : ($h[1] < 0.5 ? 'İş günü düşüldü' : ($arifeYarim ? 'Yarım gün sayıldı' : 'Tam iş günü sayıldı'));
            $dokum[] = ['tarih' => $d->format('d.m.Y'), 'gun' => self::GUNLER[(int) $d->format('N')], 'ad' => $h[0], 'etki' => $etki];
        }
        return [
            'isGunu' => $c['isGunu'],
            'takvim' => (int) $c['takvim'],
            'haftaSonu' => (int) $c['haftaSonu'],
            'tatil' => (int) $c['tatil'],
            'yarim' => (int) $c['yarim'],
            'eksikYillar' => $eksik,
            'liste' => $dokum,
        ];
    }
}
