<?php
declare(strict_types=1);

namespace App\Tools\Mazeretizni;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Tax;
use App\Tools\Isgunu\Calculator as Isgunu;

/**
 * Mazeret izni süresi ve tarihleri.
 *
 *   İşçi (4857 ek md. 2): evlenme, evlat edinme, ana/baba/eş/kardeş/çocuk ölümü 3 gün; eşin doğumu (babalık) 01.05.2026'dan 10 gün
 *     (7578 s.K. md. 16; önce 5 gün — mazeretizni_isci_babalik_tarihce, başlangıç tarihine göre); ≥%70 engelli ya da süreğen
 *     hastalıklı çocuğun tedavisi yılda 10 güne kadar; koruyucu aile 01.05.2026'dan 10 gün ücretsiz (4857 md. 74, 7578 s.K. md. 15).
 *     Babalık ve koruyucu aile süresi olay (doğum / çocuğun teslimi) tarihine göre (boşsa izin başlangıcı).
 *   Memur (657 md. 104): eşin doğumu 10 gün; kendisinin ya da çocuğunun evlenmesi, eşinin, çocuğunun, kendisinin ya da eşinin ana,
 *     baba ve kardeşinin ölümü 7 gün; engelli/süreğen hastalıklı çocuk yılda 10 gün (104/E); amir izni yılda 10 gün (104/C);
 *     koruyucu aile 10 gün (104/A).
 *   Süreler Yıllık Parametreler'dedir (mazeretizni_isci_sureler, mazeretizni_memur_sureler). Engelli çocuk izninde kalan = yıllık hak −
 *   bu yıl kullanılan.
 *   Gün sayımı: takvim günü (varsayılan; kanun lafzı "gün") ya da iş günü (hafta sonu — Cumartesi seçime göre — ve tam gün resmî
 *   tatiller atlanır). İzin başlangıç tarihinden sayılır (iş günü kipinde ilk iş gününden); işe dönüş, son izin gününden sonraki ilk
 *   iş günüdür. Resmî tatiller başlangıç yılı ve ertesi yıl için İş Günü aracının tatil motorundan liste girdisi olarak gelir.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla (ilk tanım app/tools/mazeretizni/formul.json); yoksa ya da
 * formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const ALANLAR = ['statu', 'olay', 'bas', 'olay_tarihi', 'kip', 'cumartesi', 'kullanilan'];
    public const STATULER = ['isci' => 'İşçi (4857)', 'memur' => 'Memur (657)'];
    public const OLAYLAR = [
        'evlenme' => 'Evlenme (memurda çocuğun evlenmesi dahil)',
        'olum' => 'Yakının ölümü',
        'babalik' => 'Eşin doğum yapması (babalık izni)',
        'evlat_edinme' => 'Evlat edinme (işçi)',
        'engelli_cocuk' => 'Engelli ya da süreğen hastalıklı çocuğun tedavisi',
        'amir_takdiri' => 'Amir izni (memur, 657 md. 104/C)',
        'koruyucu_aile' => 'Koruyucu aile (çocuğun teslimi)',
    ];
    public const KIPLER = ['takvim' => 'Takvim günü', 'isgunu' => 'İş günü'];
    public const VARSAYILAN_ISCI = '[["evlenme",3],["evlat_edinme",3],["olum",3],["engelli_cocuk",10]]';
    public const VARSAYILAN_BABALIK = '[["2015-04-23",5],["2026-05-01",10]]';
    public const VARSAYILAN_KORUYUCU = '[["2015-04-23",0],["2026-05-01",10]]';
    public const VARSAYILAN_MEMUR = '[["babalik",10],["evlenme",7],["olum",7],["engelli_cocuk",10],["amir_takdiri",10],["koruyucu_aile",10]]';
    public const MESAJ = [
        'bas' => 'İzin başlangıç tarihini 2016 ile 2100 yılları arasında geçerli bir tarih olarak seçin.',
        'olay_tarihi' => 'Olay tarihini (doğum ya da çocuğun teslimi) 2016 ile 2100 yılları arasında geçerli bir tarih olarak girin ya da boş bırakın.',
        'olay' => 'Seçilen olay için bu statüde kanunda mazeret izni süresi yok (işçi ve memurda olaylar farklıdır).',
        'kullanilan' => 'Bu yıl kullanılan gün, yıllık haktan az ve 0 veya daha büyük bir tam sayı olmalıdır (hak bittiyse bu yıl izin kalmaz).',
    ];
    private const TARIHLER = ['baslangic', 'bitis', 'donus'];
    private const SAYILAR = ['sure', 'yillikHak', 'takvimGun', 'isGunuSayisi', 'ucretsiz'];

    /** @return array<int, array{ramazan?: string, kurban?: string}> */
    public static function bayramlar(): array
    {
        $b = Isgunu::bayramlar(Tax::get('isgunu_dini_bayramlar', Isgunu::VARSAYILAN_BAYRAMLAR));
        return $b !== [] ? $b : Isgunu::bayramlar(Isgunu::VARSAYILAN_BAYRAMLAR);
    }

    public static function tarihGecerli(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && (int) $m[1] >= 1900 && (int) $m[1] <= 2200;
    }

    /**
     * @param array<string, mixed> $q
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $bayramlar): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $in = ['statu' => isset(self::STATULER[$s('statu')]) ? $s('statu') : 'isci', 'olay' => isset(self::OLAYLAR[$s('olay')]) ? $s('olay') : 'evlenme',
            'bas' => $s('bas'), 'olay_tarihi' => $s('olay_tarihi'), 'kip' => isset(self::KIPLER[$s('kip')]) ? $s('kip') : 'takvim', 'cumartesi' => $s('cumartesi') === '1' ? '1' : '0',
            'kullanilan' => $s('kullanilan')];
        $dolu = false;
        foreach (self::ALANLAR as $k) {
            $dolu = $dolu || is_string($q[$k] ?? null);
        }
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            if (!self::tarihGecerli($in['bas'])) {
                throw new DogrulamaHatasi(self::MESAJ['bas'], 'bas');
            }
            if ($in['olay_tarihi'] !== '' && !self::tarihGecerli($in['olay_tarihi'])) {
                throw new DogrulamaHatasi(self::MESAJ['olay_tarihi'], 'olay_tarihi');
            }
            $k = $in['kullanilan'] === '' ? 0.0 : \App\Core\Num::parse($in['kullanilan']);
            $sonuc = self::hesapla($in['statu'], $in['olay'], $in['bas'], $in['kip'], $in['cumartesi'] === '1', $k, $bayramlar, $in['olay_tarihi'] !== '' ? $in['olay_tarihi'] : null);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : ['bas'];
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    /**
     * Başlangıç yılı ve ertesi yılın tam gün resmî tatilleri (yarım gün arifeler iş günü sayılır).
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @return array<int, array{tarih: string}>
     */
    public static function tatiller(string $bas, array $bayramlar): array
    {
        $y = (int) substr($bas, 0, 4);
        $out = [];
        foreach ([$y, $y + 1] as $yil) {
            foreach (Isgunu::tatiller($yil, $bayramlar) as $t => $h) {
                if ($h[1] < 0.5) {
                    $out[] = ['tarih' => $t];
                }
            }
        }
        return $out;
    }

    /** Başlangıç yılı ya da ertesi yıl için dinî bayram tarihi tanımlı değil mi (iş günü sayımı eksik tatille yapılır)? */
    public static function bayramEksik(string $bas, array $bayramlar): bool
    {
        $y = (int) substr($bas, 0, 4);
        return empty($bayramlar[$y]['ramazan']) || empty($bayramlar[$y]['kurban']) || empty($bayramlar[$y + 1]['ramazan']) || empty($bayramlar[$y + 1]['kurban']);
    }

    /**
     * Tarayıcıya giden veri: bu yıldan 2 önce ile 3 sonrası arasındaki yılların tam gün resmî tatilleri ve bayram tarihi tanımlı yıllar.
     * Aralık dışındaki yıllarda betik hesabı sunucuya bırakır.
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @return array{TATIL: array<string, string[]>, BAYRAM: string[]}
     */
    public static function istemciVerisi(array $bayramlar): array
    {
        $y = (int) Tax::date()->format('Y');
        $tatil = [];
        for ($i = $y - 2; $i <= $y + 3; $i++) {
            $tatil[(string) $i] = array_keys(array_filter(Isgunu::tatiller($i, $bayramlar), static fn (array $h): bool => $h[1] < 0.5));
        }
        $bayram = [];
        foreach ($bayramlar as $yil => $b) {
            if (!empty($b['ramazan']) && !empty($b['kurban'])) {
                $bayram[] = (string) $yil;
            }
        }
        return ['TATIL' => $tatil, 'BAYRAM' => $bayram];
    }

    /** Calculator girdisi → formül girdisi (testler de kullanır). */
    public static function formulGirdisi(string $statu, string $olay, string $bas, string $kip, bool $cumartesi, ?float $kullanilan, array $bayramlar, ?string $olayTarihi = null): array
    {
        return ['statu' => isset(self::STATULER[$statu]) ? $statu : 'isci', 'olay' => $olay, 'bas' => $bas, 'olay_tarihi' => $olayTarihi ?? $bas, 'kip' => isset(self::KIPLER[$kip]) ? $kip : 'takvim',
            'cumartesi' => $cumartesi ? 1.0 : 0.0, 'kullanilan' => $kullanilan !== null && is_finite($kullanilan) && abs($kullanilan) <= 1e18 ? $kullanilan : -1.0,
            'tatiller' => self::tatiller($bas, $bayramlar)];
    }

    /**
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $statu, string $olay, string $bas, string $kip, bool $cumartesi, ?float $kullanilan, array $bayramlar, ?string $olayTarihi = null): array
    {
        $g = self::formulGirdisi($statu, $olay, $bas, $kip, $cumartesi, $kullanilan, $bayramlar, $olayTarihi);
        $r = self::formul($g) ?? self::kod($g);
        return $r + ['statu' => $g['statu'], 'olay' => $olay, 'kip' => $g['kip'], 'bas' => $bas, 'olayTarihi' => $g['olay_tarihi'], 'cumartesi' => $cumartesi,
            'bayramEksik' => self::bayramEksik($bas, $bayramlar)];
    }

    /** @return array<string, mixed>|null */
    private static function formul(array $g): ?array
    {
        $c = Arac::calistir('mazeretizni', $g);
        if ($c === null) {
            return null;
        }
        $out = [];
        foreach (self::TARIHLER as $k) {
            if (!is_string($c[$k] ?? null)) {
                return null;
            }
            $out[$k] = $c[$k];
        }
        foreach (self::SAYILAR as $k) {
            if (!is_float($c[$k] ?? null)) {
                return null;
            }
            $out[$k] = $c[$k];
        }
        return $out;
    }

    /** [[anahtar, değer], …] tablo parametresi; bozuksa varsayılan. @return array<int, array{0:string,1:float}> */
    private static function tablo(string $key, string $varsayilan): array
    {
        $j = json_decode(Tax::get($key, $varsayilan), true);
        $out = [];
        foreach (is_array($j) ? $j : [] as $r) {
            if (!is_array($r) || !isset($r[0], $r[1]) || !is_string($r[0]) || !(is_int($r[1]) || is_float($r[1]))) {
                return $varsayilan === '' ? [] : self::tabloCoz($varsayilan);
            }
            $out[] = [$r[0], (float) $r[1]];
        }
        return $out === [] ? self::tabloCoz($varsayilan) : $out;
    }

    private static function tabloCoz(string $json): array
    {
        return array_map(static fn (array $r): array => [(string) $r[0], (float) $r[1]], (array) json_decode($json, true));
    }

    private static function gun(string $t, int $n): string
    {
        return (new \DateTimeImmutable($t . ' 00:00:00', new \DateTimeZone('UTC')))->modify(($n >= 0 ? '+' : '') . $n . ' days')->format('Y-m-d');
    }

    private static function hg(string $t): int
    {
        return (int) (new \DateTimeImmutable($t . ' 00:00:00', new \DateTimeZone('UTC')))->format('N');
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesaj ve işlem sırası. */
    private static function kod(array $g): array
    {
        $yil = (int) substr($g['bas'], 0, 4);
        if (!($yil >= 2016 && $yil <= 2100)) {
            throw new DogrulamaHatasi(self::MESAJ['bas'], 'bas');
        }
        $oy = (int) substr($g['olay_tarihi'], 0, 4);
        if (!($oy >= 2016 && $oy <= 2100)) {
            throw new DogrulamaHatasi(self::MESAJ['olay_tarihi'], 'olay_tarihi');
        }
        $tarihte = static function (array $t, string $tarih): float {
            $v = null;
            foreach ($t as [$x, $y]) {
                if ($x <= $tarih) {
                    $v = $y;
                }
            }
            return $v ?? 0.0;
        };
        $bul = static function (array $t, string $k): float {
            foreach ($t as $r) {
                if ($r[0] === $k) {
                    return $r[1];
                }
            }
            return 0.0;
        };
        if ($g['statu'] === 'isci') {
            if ($g['olay'] === 'babalik') {
                $sureTablo = $tarihte(self::tablo('mazeretizni_isci_babalik_tarihce', self::VARSAYILAN_BABALIK), $g['olay_tarihi']);
            } elseif ($g['olay'] === 'koruyucu_aile') {
                $sureTablo = $tarihte(self::tablo('mazeretizni_isci_koruyucu_tarihce', self::VARSAYILAN_KORUYUCU), $g['olay_tarihi']);
            } else {
                $sureTablo = $bul(self::tablo('mazeretizni_isci_sureler', self::VARSAYILAN_ISCI), $g['olay']);
            }
        } else {
            $sureTablo = $bul(self::tablo('mazeretizni_memur_sureler', self::VARSAYILAN_MEMUR), $g['olay']);
        }
        if (!($sureTablo > 0)) {
            throw new DogrulamaHatasi(self::MESAJ['olay'], 'olay');
        }
        $k = $g['kullanilan'];
        if (!($g['olay'] !== 'engelli_cocuk' || ($k >= 0 && $k < $sureTablo && floor($k) === $k))) {
            throw new DogrulamaHatasi(self::MESAJ['kullanilan'], 'kullanilan');
        }
        $sure = $g['olay'] === 'engelli_cocuk' ? $sureTablo - $k : $sureTablo;
        $tatil = array_flip(array_column($g['tatiller'], 'tarih'));
        $isGunu = static function (string $t) use ($g, $tatil): bool {
            $h = self::hg($t);
            return ($h <= 5 || ($h === 6 && $g['cumartesi'] == 1)) && !isset($tatil[$t]);
        };
        $satir = $g['kip'] === 'takvim' ? $sure : $sure * 2 + 30;
        $sayilan = 0.0;
        $ilk = null;
        $son = $g['bas'];
        $isSay = 0.0;
        for ($i = 1; $i <= $satir; $i++) {
            $t = self::gun($g['bas'], $i - 1);
            $ig = $isGunu($t) ? 1.0 : 0.0;
            $say = $g['kip'] === 'takvim' ? 1.0 : $ig;
            $sayilan += $say;
            $isSay += $ig;
            if ($say == 1 && $ilk === null) {
                $ilk = $t;
            }
            $son = $t;
            if ($sayilan >= $sure) {
                break;
            }
        }
        $ilk ??= $g['bas'];
        $donus = $son;
        for ($i = 1; $i <= 30; $i++) {
            $donus = self::gun($son, $i);
            if ($isGunu($donus)) {
                break;
            }
        }
        $fark = (int) round(((new \DateTimeImmutable($son . ' UTC'))->getTimestamp() - (new \DateTimeImmutable($ilk . ' UTC'))->getTimestamp()) / 86400);
        return ['baslangic' => $ilk, 'bitis' => $son, 'donus' => $donus, 'sure' => $sure, 'yillikHak' => $sureTablo, 'takvimGun' => (float) ($fark + 1), 'isGunuSayisi' => $isSay,
            'ucretsiz' => $g['statu'] === 'isci' && $g['olay'] === 'koruyucu_aile' ? 1.0 : 0.0];
    }
}
