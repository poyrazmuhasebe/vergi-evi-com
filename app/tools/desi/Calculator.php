<?php
declare(strict_types=1);

namespace App\Tools\Desi;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Desi (hacimsel ağırlık) hesabı. Resmî bir standart yoktur; kargo şirketlerinin sözleşme ve tarifelerinde kullandığı ticari ölçüdür.
 *
 *   hacim (cm³)      = en × boy × yükseklik
 *   desi (koli başı) = hacim / bölen            (bölen: yurt içi yaygın 3000, uluslararası ekspres 5000, hava kargo 6000 ya da özel)
 *   yuvarlama        : yukarı tam sayıya (varsayılan), yukarı 0,5'e ya da yuvarlamasız; koli başına uygulanır
 *                      (kayan nokta artığı yukarı yuvarlamayı bozmasın diye önce 6 basamağa yuvarlanır)
 *   IATA kuralı      : "Hava kargo (IATA)" seçeneğinde (seçenek türü "iata") kullanıcının yuvarlama seçimi yerine IATA TACT Rules
 *                      3.9.4 uygulanır: ölçüler en yakın tam cm'ye (0,5 ve üstü yukarı), hacim/bölen 3 ondalığa, sonra bir üst 0,5 kg'a
 *                      (40×30×21 → 4,2 → 4,5 kg). Türü "kg" ya da "iata" olan seçeneklerde sonuç kg (hacimsel ağırlık) gösterilir.
 *   toplam desi      = koli başı desi × koli adedi;  toplam ağırlık = koli başı ağırlık × adet
 *   ücrete esas      = max(toplam desi, toplam ağırlık)  ("desi/kg hangisi büyükse" uygulaması)
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla (ilk tanım app/tools/desi/formul.json); yoksa ya da formül
 * hata verirse aşağıdaki kod (yedek) çalışır. Boş ya da sayı olmayan ölçü, adet ve bölen formüle −1 olarak verilir (aynı hata).
 */
final class Calculator
{
    public const ALANLAR = ['en', 'boy', 'yukseklik', 'agirlik', 'adet', 'bolen', 'ozel_bolen', 'yuvarlama'];
    public const YUVARLAMA = ['tam' => 'Yukarı tam sayıya', 'yarim' => 'Yukarı 0,5\'e', 'yok' => 'Yuvarlamasız'];
    /** Formüle giden yuvarlama kuralları: kullanıcı seçimleri + yalnız IATA seçeneğinin getirdiği kural. */
    public const KURALLAR = ['tam', 'yarim', 'yok', 'iata'];
    /** Seçenek türleri: desi (sonuç desi), kg (sonuç kg; hacimsel ağırlık), iata (sonuç kg + IATA TACT 3.9.4 yuvarlaması). */
    public const TURLER = ['desi', 'kg', 'iata'];
    public const VARSAYILAN_SECENEKLER = '[["Yurt içi kargo (yaygın)",3000],["Uluslararası ekspres",5000,"kg"],["Hava kargo (IATA)",6000,"iata"]]';
    public const AZAMI_OLCU = 10000.0;
    public const UYARI_OLCU = 1000.0;
    public const AZAMI_ADET = 1000.0;
    public const AZAMI_AGIRLIK = 100000.0;
    public const AZAMI_BOLEN = 100000.0;
    public const SAYILAR = ['hacim', 'hacimM3', 'desiHam', 'desiKoli', 'toplamDesi', 'toplamKg', 'esas', 'desiEsas', 'buyukOlcu'];
    public const MESAJ = [
        'en' => 'Koli enini girin (0\'dan büyük, en fazla 10.000 cm).',
        'boy' => 'Koli boyunu girin (0\'dan büyük, en fazla 10.000 cm).',
        'yukseklik' => 'Koli yüksekliğini girin (0\'dan büyük, en fazla 10.000 cm).',
        'agirlik' => 'Koli ağırlığı 0 ile 100.000 kg arasında olmalıdır (boş bırakılabilir).',
        'adet' => 'Koli adedi 1 ile 1.000 arasında tam sayı olmalıdır.',
        'ozel_bolen' => 'Desi bölenini girin (0\'dan büyük, en fazla 100.000; ör. 3000).',
    ];

    /**
     * Bölen seçenekleri (Yıllık Parametreler → desi_bolen_secenekleri; JSON [[ad, bölen, tür?], …]; tür desi | kg | iata, yoksa desi).
     * Bozuk satır atlanır; hiç geçerli satır yoksa kod varsayılanı.
     * @return array<int, array{0: string, 1: float, 2: string}>
     */
    public static function secenekler(?string $raw = null): array
    {
        $parse = static function (string $s): array {
            $out = [];
            $j = json_decode($s, true);
            foreach (is_array($j) ? $j : [] as $r) {
                if (is_array($r) && isset($r[0], $r[1]) && is_string($r[0]) && (is_int($r[1]) || is_float($r[1])) && $r[1] > 0 && $r[1] <= self::AZAMI_BOLEN) {
                    $tur = isset($r[2]) && is_string($r[2]) && in_array($r[2], self::TURLER, true) ? $r[2] : 'desi';
                    $out[] = [mb_substr($r[0], 0, 60), (float) $r[1], $tur];
                }
            }
            return $out;
        };
        $out = $parse($raw ?? Tax::get('desi_bolen_secenekleri', self::VARSAYILAN_SECENEKLER));
        return $out !== [] ? array_slice($out, 0, 8) : $parse(self::VARSAYILAN_SECENEKLER);
    }

    /** Seçenek değeri (form): "3000" gibi tam sayı metni. */
    public static function deger(float $b): string
    {
        return Num::format($b, 4) === (string) (int) $b ? (string) (int) $b : str_replace('.', ',', (string) $b);
    }

    public static function yuvarlamaVarsayilan(): string
    {
        $v = trim(Tax::get('desi_yuvarlama_varsayilan', 'tam'));
        return isset(self::YUVARLAMA[$v]) ? $v : 'tam';
    }

    /**
     * @param array<string, mixed> $q
     * @param array<int, array{0: string, 1: float, 2?: string}> $secenekler
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $secenekler): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $in = [];
        foreach (self::ALANLAR as $k) {
            $in[$k] = $s($k);
        }
        $degerler = array_map(static fn (array $o): string => self::deger($o[1]), $secenekler);
        if ($in['bolen'] !== 'ozel' && !in_array($in['bolen'], $degerler, true)) {
            $in['bolen'] = $degerler[0] ?? 'ozel';
        }
        $in['yuvarlama'] = isset(self::YUVARLAMA[$in['yuvarlama']]) ? $in['yuvarlama'] : self::yuvarlamaVarsayilan();
        $in['adet'] = $in['adet'] !== '' ? $in['adet'] : '1';
        if ($in['en'] === '' && $in['boy'] === '' && $in['yukseklik'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $secili = $in['bolen'] === 'ozel' ? null : $secenekler[array_search($in['bolen'], $degerler, true)];
        $bolen = $secili === null ? Num::parse($in['ozel_bolen']) : $secili[1];
        $tur = $secili[2] ?? 'desi';
        try {
            $sonuc = self::hesapla(Num::parse($in['en']), Num::parse($in['boy']), Num::parse($in['yukseklik']), Num::parse($in['agirlik']),
                Num::parse($in['adet']), $bolen, $tur === 'iata' ? 'iata' : $in['yuvarlama']);
            $sonuc['birim'] = $tur === 'desi' ? 'desi' : 'kg';
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : [];
            if ($alan === []) {
                $k = array_search($e->getMessage(), self::MESAJ, true);
                $alan = [$k === false ? 'en' : $k];
            }
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    /** Boş, sayı olmayan ya da sonlu olmayan sayı → −1 (doğrulamada aynı hata). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /** Calculator girdisi → formül girdisi (testler de kullanır). Boş ağırlık 0. */
    public static function formulGirdisi(?float $en, ?float $boy, ?float $yuk, ?float $agirlik, ?float $adet, ?float $bolen, string $yuvarlama): array
    {
        return ['en' => self::sn($en), 'boy' => self::sn($boy), 'yukseklik' => self::sn($yuk), 'agirlik' => $agirlik === null ? 0.0 : self::sn($agirlik),
            'adet' => self::sn($adet), 'bolen' => self::sn($bolen), 'yuvarlama' => in_array($yuvarlama, self::KURALLAR, true) ? $yuvarlama : 'tam'];
    }

    /**
     * @return array<string, float|string>
     * @throws \InvalidArgumentException
     */
    public static function hesapla(?float $en, ?float $boy, ?float $yuk, ?float $agirlik, ?float $adet, ?float $bolen, string $yuvarlama): array
    {
        $g = self::formulGirdisi($en, $boy, $yuk, $agirlik, $adet, $bolen, $yuvarlama);
        // IATA kuralını tanımayan (eski ya da panelde değiştirilmiş) yayındaki formül "iata"yı yuvarlamasız sayardı: o durumda koddaki hesap
        $f = $g['yuvarlama'] === 'iata' && !self::formulIataBilir() ? null : Arac::sayilar('desi', $g, self::SAYILAR);
        return ($f ?? self::kod($g)) + ['bolen' => $g['bolen'], 'adet' => $g['adet'], 'yuvarlama' => $g['yuvarlama'], 'agirlikVar' => $agirlik !== null];
    }

    /** Yayındaki formülün yuvarlama girdisi "iata" seçeneğini tanıyor mu (formül yoksa true: zaten koddaki hesap çalışır). */
    public static function formulIataBilir(): bool
    {
        $d = Arac::derli('desi');
        if ($d === null) {
            return true;
        }
        foreach ($d['girdiler'] as $g) {
            if ($g['ad'] === 'yuvarlama') {
                return in_array('iata', (array) ($g['secenekler'] ?? []), true);
            }
        }
        return false;
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesaj ve işlem sırası. */
    private static function kod(array $g): array
    {
        foreach (['en', 'boy', 'yukseklik'] as $k) {
            if (!($g[$k] > 0 && $g[$k] <= self::AZAMI_OLCU)) {
                throw new DogrulamaHatasi(self::MESAJ[$k], $k);
            }
        }
        if (!($g['agirlik'] >= 0 && $g['agirlik'] <= self::AZAMI_AGIRLIK)) {
            throw new DogrulamaHatasi(self::MESAJ['agirlik'], 'agirlik');
        }
        if (!($g['adet'] >= 1 && $g['adet'] <= self::AZAMI_ADET && floor($g['adet']) === $g['adet'])) {
            throw new DogrulamaHatasi(self::MESAJ['adet'], 'adet');
        }
        if (!($g['bolen'] > 0 && $g['bolen'] <= self::AZAMI_BOLEN)) {
            throw new DogrulamaHatasi(self::MESAJ['ozel_bolen'], 'ozel_bolen');
        }
        // IATA: ölçüler en yakın tam cm'ye (TACT 3.9.4); diğer kurallarda girilen ölçü
        $olcu = static fn (float $x): float => $g['yuvarlama'] === 'iata' ? round($x, 0) : $x;
        $hacim = $olcu($g['en']) * $olcu($g['boy']) * $olcu($g['yukseklik']);
        $ham = $hacim / $g['bolen'];
        $koli = match ($g['yuvarlama']) {
            'tam' => ceil(round($ham, 6)),
            'yarim' => ceil(round($ham * 2, 6)) / 2,
            'iata' => ceil(round(round($ham, 3) * 2, 6)) / 2,
            default => $ham,
        };
        $toplam = $koli * $g['adet'];
        $kg = $g['agirlik'] * $g['adet'];
        return ['hacim' => $hacim, 'hacimM3' => $hacim / 1000000, 'desiHam' => $ham, 'desiKoli' => $koli, 'toplamDesi' => $toplam, 'toplamKg' => $kg,
            'esas' => max($toplam, $kg), 'desiEsas' => $toplam >= $kg ? 1.0 : 0.0,
            'buyukOlcu' => max($g['en'], $g['boy'], $g['yukseklik']) > self::UYARI_OLCU ? 1.0 : 0.0];
    }
}
