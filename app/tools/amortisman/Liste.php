<?php
declare(strict_types=1);

namespace App\Tools\Amortisman;

/**
 * VUK 333 Sıra No.lu Genel Tebliğ ekindeki amortisman listesi (data/liste.php) üzerinde arama ve seçim yardımcıları.
 * Arama normalizasyonu ve sıralaması görünümün betiğinde (views/index.php) birebir tekrarlanır.
 */
final class Liste
{
    /** Arama sonucunda gösterilecek en fazla seçenek. */
    public const AZAMI_SONUC = 50;
    /** İstemciye gönderilen ad uzunluğu (karakter); uzun sektör tanımları kısaltılır. */
    public const ISTEMCI_AD = 160;

    /** Seçilince kullanıcıya gösterilen ek açıklamalar (listede yer almaz, mevzuattan özet). */
    public const NOTLAR = [
        '56' => 'Kira süresi belli olan özel maliyetlerde faydalı ömür kira süresidir (VUK md. 327); bu durumda türü seçmeden yılı girin.',
        '6.1' => 'Binek otomobillerde ilk yıl kıst amortisman uygulanır: "Kıst amortisman" bölümünü işaretleyin.',
    ];

    /** @var array<int, array{no:string, ad:string, yil:?int, oran:?float, teblig:string, ozel:?string}>|null */
    private static ?array $satirlar = null;
    /** @var array<string, int>|null */
    private static ?array $dizin = null;

    /** @return array<int, array{no:string, ad:string, yil:?int, oran:?float, teblig:string, ozel:?string}> */
    public static function satirlar(): array
    {
        if (self::$satirlar === null) {
            self::$satirlar = [];
            self::$dizin = [];
            foreach (require __DIR__ . '/data/liste.php' as $i => $r) {
                self::$satirlar[] = ['no' => $r[0], 'ad' => $r[1], 'yil' => $r[2], 'oran' => $r[3], 'teblig' => $r[4], 'ozel' => $r[5] ?? null];
                self::$dizin[$r[0]] = $i;
            }
        }
        return self::$satirlar;
    }

    /** Liste sıra numarasına göre satır (grup başlıkları dahil); yoksa null. */
    public static function bul(string $no): ?array
    {
        self::satirlar();
        return isset(self::$dizin[$no]) ? self::$satirlar[self::$dizin[$no]] : null;
    }

    /** Faydalı ömrü olan (seçilebilir) satır; yoksa null. */
    public static function secilebilir(string $no): ?array
    {
        $r = self::bul($no);
        return $r !== null && $r['yil'] !== null ? $r : null;
    }

    /** Üst satırın numarası ("1.1.1" → "1.1", "1" → null). "31.2.2.3-2" gibi ek anahtarlar için de çalışır. */
    public static function ustNo(string $no): ?string
    {
        $no = preg_replace('/-\d+$/', '', $no);
        $p = strrpos($no, '.');
        return $p === false ? null : substr($no, 0, $p);
    }

    /** @return array<int, array{no:string, ad:string, yil:?int, oran:?float, teblig:string, ozel:?string}> Kökten başlayarak üst satırlar. */
    public static function ustler(string $no): array
    {
        $u = [];
        for ($n = self::ustNo($no); $n !== null; $n = self::ustNo($n)) {
            $r = self::bul($n);
            if ($r !== null) {
                array_unshift($u, $r);
            }
        }
        return $u;
    }

    /** Uzun adı kelime sınırında kısaltır. */
    public static function kisalt(string $s, int $n): string
    {
        if (mb_strlen($s) <= $n) {
            return $s;
        }
        $k = mb_substr($s, 0, $n - 1);
        $b = mb_strrpos($k, ' ');
        if ($b !== false && $b > $n * 0.6) {
            $k = mb_substr($k, 0, $b);
        }
        return rtrim($k, ' ,;:(') . '…';
    }

    /** Grup başlığının kısa adı: iki noktadan önceki kısım (ör. "Madencilik: …" → "Madencilik"). */
    public static function kisaAd(string $ad, int $n = 60): string
    {
        $p = mb_strpos($ad, ':');
        return self::kisalt($p !== false && $p > 2 ? mb_substr($ad, 0, $p) : $ad, $n);
    }

    /** Listedeki yazım: 100 / yıl, iki ondalığa kesilmiş (15 yıl → 6,66). */
    public static function listeOrani(int $yil): float
    {
        return floor(10000 / $yil) / 100;
    }

    /** "%6,66" biçimi. */
    public static function oranMetni(float $oran): string
    {
        return '%' . str_replace('.', ',', rtrim(rtrim(number_format($oran, 2, '.', ''), '0'), '.'));
    }

    /**
     * Arama anahtarı: Türkçe küçük harf, aksansız (İ/ı/I → i, ş → s, ğ → g, ü → u, ö → o, ç → c, â/î/û → a/i/u),
     * harf ve rakam dışı karakterler boşluk. JS: norm().
     */
    public static function normalize(string $s): string
    {
        $s = strtr($s, ['İ' => 'i', 'I' => 'ı']);
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u', 'ê' => 'e', "\u{0307}" => '']);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? '';
        return trim($s);
    }

    /**
     * Arama: sorgudaki her kelime, satırın numarasında/adında ya da üst satırlarının adında bir kelimenin başı olarak
     * geçmelidir ("bilgisa" → "bilgisayarlar", "bina" → 1.1.1 "Beton, kargir…" üst satırı "…binalar" üzerinden).
     * Sıralama: önce genel sınıflar (1–6, her mükellefe uygulanır) liste sırasıyla; sonra sektörel satırlardan adında
     * eşleşenler, en son yalnızca üst satırıyla eşleşenler (her grupta liste sırası). Sorgu bir sıra numarasıysa
     * ("6.1", "6.1.") o numara ve alt satırları döner. Yalnızca seçilebilir satırlar. Boş sorgu: tüm seçilebilir satırlar.
     * JS: ara() (views/index.php) birebir aynıdır.
     * @return array<int, string> sıra numaraları
     */
    public static function ara(string $q, int $limit = self::AZAMI_SONUC): array
    {
        $q = trim($q);
        $noSorgu = preg_match('/^\d+(?:\.\d+)*\.?$/', $q) ? rtrim($q, '.') : null;
        $k = array_values(array_filter(explode(' ', self::normalize($q)), static fn (string $w): bool => $w !== ''));
        $genel = [];
        $kendi = [];
        $ust = [];
        foreach (self::satirlar() as $r) {
            if ($r['yil'] === null) {
                continue;
            }
            if ($noSorgu !== null) {
                $n = preg_replace('/-\d+$/', '', $r['no']);
                if ($n === $noSorgu || str_starts_with($n, $noSorgu . '.')) {
                    $genel[] = $r['no'];
                }
                continue;
            }
            if (!$k) {
                $genel[] = $r['no'];
                continue;
            }
            $hk = ' ' . self::normalize(self::kisalt($r['ad'], self::ISTEMCI_AD));
            $hu = '';
            foreach (self::ustler($r['no']) as $u) {
                $hu .= ' ' . self::normalize(self::kisalt($u['ad'], self::ISTEMCI_AD));
            }
            $tamKendi = true;
            foreach ($k as $w) {
                if (!str_contains($hk, ' ' . $w)) {
                    $tamKendi = false;
                    if (!str_contains($hu, ' ' . $w)) {
                        continue 2;
                    }
                }
            }
            if ((int) $r['no'] <= 6) {
                $genel[] = $r['no'];
            } elseif ($tamKendi) {
                $kendi[] = $r['no'];
            } else {
                $ust[] = $r['no'];
            }
        }
        return array_slice(array_merge($genel, $kendi, $ust), 0, $limit);
    }

    /**
     * Sayfaya JSON olarak basılan veri: [no, ad (kısaltılmış), yıl (grup başlığında 0)]. Oran istemcide listeOrani ile bulunur.
     * @return array<int, array{0:string, 1:string, 2:int}>
     */
    public static function istemciVerisi(): array
    {
        return array_map(static fn (array $r): array => [$r['no'], self::kisalt($r['ad'], self::ISTEMCI_AD), $r['yil'] ?? 0], self::satirlar());
    }

    /**
     * Select seçeneği / sonuç notu etiketi: "6.1 Otomobiller ve taksiler (…)"; kısa adlara üst satırın kısa adı eklenir.
     * İstemciye giden kısaltılmış adlardan üretilir; JS: etiket() aynı sonucu verir.
     */
    public static function etiket(array $r, int $n = 110): string
    {
        $ad = self::kisalt($r['ad'], self::ISTEMCI_AD);
        $ust = self::ustNo($r['no']);
        if (mb_strlen($ad) < 45 && $ust !== null && str_contains($ust, '.') && ($u = self::bul($ust)) !== null) {
            $ad .= ' – ' . self::kisaAd(self::kisalt($u['ad'], self::ISTEMCI_AD), 45);
        }
        return self::kisalt(preg_replace('/-\d+$/', '', $r['no']) . ' ' . $ad, $n);
    }

    /** Tür alanının altındaki bilgi satırı (JS: seciliBilgi()). */
    public static function seciliBilgi(array $r): string
    {
        $s = 'Seçilen tür: ' . $r['yil'] . ' yıl, ' . self::oranMetni(self::listeOrani((int) $r['yil'])) . ' (liste sıra no '
            . preg_replace('/-\d+$/', '', $r['no']) . ').';
        return isset(self::NOTLAR[$r['no']]) ? $s . ' ' . self::NOTLAR[$r['no']] : $s;
    }

    /** Sonuçtaki not (JS: turNotu()). */
    public static function sonucNotu(array $r): string
    {
        return 'Faydalı ömür seçilen türden alındı: ' . self::etiket($r, 140) . ' – ' . $r['yil'] . ' yıl, listedeki oran '
            . self::oranMetni(self::listeOrani((int) $r['yil'])) . '.';
    }

    /**
     * JS kapalıyken kullanılan select için ana gruplara (1., 2., … 69.) göre optgroup'lar.
     * @return array<int, array{etiket:string, secenekler: array<int, array{no:string, etiket:string, yil:int}>}>
     */
    public static function gruplar(): array
    {
        $g = [];
        foreach (self::satirlar() as $r) {
            $kok = explode('.', preg_replace('/-\d+$/', '', $r['no']))[0];
            if (!isset($g[$kok])) {
                $k = self::bul($kok);
                $g[$kok] = ['etiket' => $kok . '. ' . self::kisaAd($k['ad'] ?? $r['ad'], 50), 'secenekler' => []];
            }
            if ($r['yil'] !== null) {
                $g[$kok]['secenekler'][] = ['no' => $r['no'], 'etiket' => self::etiket($r, 80) . ' (' . $r['yil'] . ' yıl)', 'yil' => $r['yil']];
            }
        }
        return array_values(array_filter($g, static fn (array $x): bool => $x['secenekler'] !== []));
    }
}
