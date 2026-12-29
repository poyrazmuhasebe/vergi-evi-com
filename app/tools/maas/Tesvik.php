<?php
declare(strict_types=1);

namespace App\Tools\Maas;

use App\Core\Num;

/**
 * Hazine teşviki seçimi (5510 md. 81/1-ı; imalat için geçici md. 108) — bordro araçlarının ortak kuralı:
 * asgariucret, maas, nettenbrute ve isverenmaliyeti aynı üç seçeneği, aynı varsayılanı ve aynı metinleri kullanır.
 *
 *   imalat → Yıllık Parametreler sgk_tesvik_imalat (2026 ve 2027: 5 puan; geçici md. 108, süre 12145 sayılı CK ile 31.12.2027'ye uzatıldı)
 *   diger  → sgk_tesvik_diger (2026: 2 puan; 7566 s.K. md. 23)   ← VARSAYILAN (işletmelerin çoğu imalat dışı)
 *   yok    → 0 (teşviksiz)
 * Puanlar Bordro::params() içinde (puanImalat, puanDiger); kodda sabit puan yoktur. Teşvik yalnız işveren SGK payını düşürür,
 * çalışanın net ücretini değiştirmez. Görünüm parçası: views/tesvik-secimi.php. JS karşılığı: window.Bordro.tesvik* (maas-bordro.js).
 */
final class Tesvik
{
    public const SECENEKLER = ['imalat', 'diger', 'yok'];
    public const VARSAYILAN = 'diger';
    public const HATA = 'İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).';

    /** Seçeneğin puanı (Bordro::params: puanImalat, puanDiger). */
    public static function puan(string $isyeri, array $p): float
    {
        return match ($isyeri) {
            'imalat' => (float) $p['puanImalat'],
            'diger' => (float) $p['puanDiger'],
            default => 0.0,
        };
    }

    /**
     * Sorgu/POST değerlerinden seçim. isyeri verilmişse o (geçersizse null → çağıran HATA verir).
     * isyeri yoksa eski bağlantılar (tesvik=1|0, puan=…; Aralık 2026 öncesi) eşlenir: tesvik=0 ya da puan 0 → yok,
     * puan imalat/imalat dışı puanına eşitse o seçenek; diğer her durumda varsayılan.
     * @param array<string, mixed> $q
     */
    public static function secim(array $q, array $p): ?string
    {
        $s = static fn (string $k): ?string => is_string($q[$k] ?? null) ? trim($q[$k]) : null;
        $isyeri = $s('isyeri');
        if ($isyeri !== null) {
            return in_array($isyeri, self::SECENEKLER, true) ? $isyeri : null;
        }
        if ($s('tesvik') === '0') {
            return 'yok';
        }
        $puan = $s('puan') === null ? null : Num::parse($s('puan'));
        if ($puan !== null && !is_nan($puan)) {
            foreach (self::SECENEKLER as $k) {
                if (abs(self::puan($k, $p) - $puan) < 1e-9) {
                    return $k;
                }
            }
        }
        return self::VARSAYILAN;
    }

    /** Puanın kısa gösterimi: 5 → "5", 2.5 → "2,5". */
    public static function puanMetni(float $v): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
    }

    /** Seçenek etiketi: "İmalat (5 puan)", "İmalat dışı (2 puan)", "Teşviksiz". */
    public static function etiket(string $isyeri, array $p): string
    {
        return match ($isyeri) {
            'imalat' => 'İmalat (' . self::puanMetni(self::puan('imalat', $p)) . ' puan)',
            'diger' => 'İmalat dışı (' . self::puanMetni(self::puan('diger', $p)) . ' puan)',
            default => 'Teşviksiz',
        };
    }

    /** Sonuçta gösterilen cümle: hangi teşvikin uygulandığı ve işveren SGK oranı (PHP ve JS aynı metni basar). */
    public static function uygulanan(string $isyeri, array $p): string
    {
        $tam = (float) $p['sgkIsveren'];
        $puan = self::puan($isyeri, $p);
        if ($isyeri === 'yok' || $puan <= 0) {
            return 'Hazine teşviki uygulanmadı (teşviksiz): işveren SGK payı %' . self::puanMetni($tam) . '. Teşvik net ücreti değiştirmez.';
        }
        return 'Uygulanan Hazine teşviki: ' . self::etiket($isyeri, $p) . '. İşveren SGK payı %' . self::puanMetni($tam) . ' yerine %'
            . self::puanMetni(max(0.0, $tam - $puan)) . ' alındı; teşvik net ücreti değiştirmez.';
    }
}
