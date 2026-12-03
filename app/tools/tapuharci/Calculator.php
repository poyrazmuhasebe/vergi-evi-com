<?php
declare(strict_types=1);

namespace App\Tools\Tapuharci;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;

/**
 * Tapu harcı (alım-satım) ve döner sermaye ücreti hesabı.
 *
 * - 492 sayılı Harçlar Kanunu (4) sayılı tarife I-20/a: gayrimenkul satışında devreden (satıcı) ve devralan (alıcı)
 *   için ayrı ayrı binde tapuharci_binde (2026: binde 20). Matrah, emlak vergisi değerinden az olmamak üzere beyan
 *   edilen devir ve iktisap bedelidir (HK md. 63; 7566 s. K. ile tarifeye işlenen ifade): matrah = max(bedel, EVD).
 * - Harçlar kuruşa yuvarlanır (her taraf ayrı).
 * - Döner sermaye işlem ücreti = gösterge (tapuharci_doner_gosterge) × tapu müdürlüğünün yöresel katsayısı; katsayı
 *   girilmezse döner sermaye hesaplanmaz. Uygulamada alıcı öder (taraflar aksini kararlaştırabilir).
 * Aynı hesap assets/js/tools/tapuharci.js'te birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır (ilk tanım app/tools/tapuharci/formul.json;
 * boş alanlar evd_var / katsayi_var = 0, oran ve gösterge girdi); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const VARSAYILAN = ['binde' => 20.0, 'gosterge' => 2227.0];
    public const ANAHTAR = ['binde' => 'tapuharci_binde', 'gosterge' => 'tapuharci_doner_gosterge'];
    public const AZAMI_KATSAYI = 5.0;

    private const ALANLAR = [1 => 'bedel', 2 => 'evd', 3 => 'katsayi'];

    /** @return array<string, float> */
    public static function parametreler(callable $get): array
    {
        $out = [];
        foreach (self::ANAHTAR as $k => $key) {
            // "17.5" (nokta + en çok 2 hane) ondalık; "2.227" gibi değerler binlik ayırıcılı Türkçe sayı olarak okunur.
            $raw = trim((string) $get($key, (string) self::VARSAYILAN[$k]));
            $v = preg_match('/^\d+\.\d{1,2}$/', $raw) ? (float) $raw : Num::parse($raw);
            $out[$k] = $v !== null && is_finite($v) && $v >= 0 && $v <= 1e7 ? $v : self::VARSAYILAN[$k];
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $q bedel, evd, katsayi
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $p): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = ['bedel' => $s('bedel'), 'evd' => $s('evd'), 'katsayi' => $s('katsayi')];
        if ($in['bedel'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            $sonuc = self::hesapla(Num::parse($in['bedel']), Num::parse($in['evd']), Num::parse($in['katsayi']), $p);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'bedel'], 'dolu' => true];
        }
    }

    /**
     * @param array<string, float> $p parametreler()
     * @return array{bedel:float, evd:?float, matrah:float, evdEsas:bool, binde:float, alici:float, satici:float, harc:float,
     *   katsayi:?float, gosterge:float, doner:?float, aliciToplam:float, toplam:float}
     */
    public static function hesapla(?float $bedel, ?float $evd, ?float $katsayi, array $p): array
    {
        // Formül girdisi sonlu sayı olmalı: boş / NaN / sonsuz / çok büyük değer, aynı doğrulama mesajını verecek değere çevrilir.
        $gecerli = static fn (?float $x): bool => $x !== null && is_finite($x) && abs($x) <= 1e18;
        try {
            $f = Arac::sayilar('tapuharci', [
                'bedel' => $gecerli($bedel) ? $bedel : 0.0,
                'evd_var' => $evd === null ? 0 : 1, 'evd' => $evd === null ? 0.0 : ($gecerli($evd) ? $evd : -1.0),
                'katsayi_var' => $katsayi === null ? 0 : 1, 'katsayi' => $katsayi === null ? 0.0 : ($gecerli($katsayi) ? $katsayi : 0.0),
                'binde' => $p['binde'], 'gosterge' => $p['gosterge'],
            ], ['matrah', 'evdEsas', 'alici', 'satici', 'harc', 'doner', 'aliciToplam', 'toplam']);
        } catch (DogrulamaHatasi $e) {
            // Hatalı alan (sorgu() hataAlan): koddaki kuralların ilk sağlanmayanı; hiçbiri değilse satış bedeli.
            $alan = match (true) {
                $bedel === null || is_nan($bedel) || !($bedel > 0) || $bedel > 1e13 => 1,
                $evd !== null && (is_nan($evd) || $evd < 0 || $evd > 1e13) => 2,
                $katsayi !== null && (is_nan($katsayi) || !($katsayi > 0) || $katsayi > self::AZAMI_KATSAYI) => 3,
                default => 1,
            };
            throw new \InvalidArgumentException($e->getMessage(), $alan, $e);
        }
        if ($f !== null) {
            return [
                'bedel' => $bedel, 'evd' => $evd, 'matrah' => $f['matrah'], 'evdEsas' => $f['evdEsas'] !== 0.0, 'binde' => $p['binde'],
                'alici' => $f['alici'], 'satici' => $f['satici'], 'harc' => $f['harc'],
                'katsayi' => $katsayi, 'gosterge' => $p['gosterge'], 'doner' => $katsayi === null ? null : $f['doner'],
                'aliciToplam' => $f['aliciToplam'], 'toplam' => $f['toplam'],
            ];
        }
        if ($bedel === null || is_nan($bedel) || !($bedel > 0) || $bedel > 1e13) {
            throw new \InvalidArgumentException('Satış bedelini girin (0\'dan büyük, ondalık için virgül: 3.000.000,00).', 1);
        }
        if ($evd !== null && (is_nan($evd) || $evd < 0 || $evd > 1e13)) {
            throw new \InvalidArgumentException('Emlak vergisi değeri 0 veya daha büyük olmalıdır (boş bırakılabilir).', 2);
        }
        if ($katsayi !== null && (is_nan($katsayi) || !($katsayi > 0) || $katsayi > self::AZAMI_KATSAYI)) {
            throw new \InvalidArgumentException('Yöresel katsayı 0\'dan büyük ve en fazla 5 olmalıdır (boş bırakılabilir).', 3);
        }
        $evdEsas = $evd !== null && $evd > $bedel;
        $matrah = $evdEsas ? $evd : $bedel;
        $taraf = Num::round2($matrah * $p['binde'] / 1000);
        $doner = $katsayi === null ? null : Num::round2($p['gosterge'] * $katsayi);
        return [
            'bedel' => $bedel, 'evd' => $evd, 'matrah' => $matrah, 'evdEsas' => $evdEsas, 'binde' => $p['binde'],
            'alici' => $taraf, 'satici' => $taraf, 'harc' => $taraf * 2,
            'katsayi' => $katsayi, 'gosterge' => $p['gosterge'], 'doner' => $doner,
            'aliciToplam' => $taraf + ($doner ?? 0.0), 'toplam' => $taraf * 2 + ($doner ?? 0.0),
        ];
    }
}
