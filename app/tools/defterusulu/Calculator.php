<?php
declare(strict_types=1);

namespace App\Tools\Defterusulu;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Defter tutma usulü ve sınıf tespiti (VUK md. 176–181).
 *
 * İş hacmi oranı q (yıl y, o yılın hadleriyle; VUK md. 177):
 *   alım satım (177/1): q = max(alış / alış haddi, satış / satış haddi)
 *   diğer işler (177/2): q = gayrisafi iş hasılatı / hasılat haddi
 *   karma (177/3):      q = (5 × iş hasılatı + satış) / karma haddi
 * "Aşmak" kesin büyüktür (q > 1); eşitlik aşmaz.
 * Karar (yalnız gerçek kişi tüccar / adi ortaklık; ticaret şirketi ve kurumlar her durumda bilanço, 177/4–5):
 *   işletme hesabındaysa (md. 180, zorunlu): q(y) > 1,20 → izleyen yıldan bilanço; q(y) > 1 ve q(y−1) > 1 → izleyen yıldan bilanço;
 *   bilanço esasındaysa (md. 179, ihtiyari): q(y) < 0,80 → izleyen yıldan işletme hesabına geçebilir; q(y), q(y−1), q(y−2) < 1 → geçebilir.
 * Karar kodları: 1 şirket/kurum bilanço, 2 bilanço (tek yılda %20 üzeri aşım), 3 bilanço (iki yıl üst üste aşım), 4 işletme hesabı devam,
 * 5 serbest meslek (kapsam dışı), 6 basit usul / esnaf muaflığı (kapsam dışı), 7 işletme hesabına geçebilir (tek yılda %20'den fazla düşük),
 * 8 işletme hesabına geçebilir (üç yıl had altı), 9 bilanço esası devam.
 * Hadler: Yıllık Parametreler → defterusulu_hadleri (JSON {"YYYY": {alis, satis, hasilat, karma, teyit}}; VUK mük. 298 ile her yıl güncellenir).
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve karar onunla yapılır (ilk tanım app/tools/defterusulu/formul.json; yılların hadlerini
 * bu sınıf tablodan okuyup "parametre" girdisi olarak verir); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const TURLER = ['gercek' => 'Gerçek kişi tüccar / adi ortaklık', 'sirket' => 'Ticaret şirketi ya da kurum', 'serbest' => 'Serbest meslek erbabı',
        'basit' => 'Basit usul / esnaf muaflığı'];
    public const SINIFLAR = ['isletme' => 'İşletme hesabı (II. sınıf)', 'bilanco' => 'Bilanço esası (I. sınıf)'];
    public const FAALIYETLER = ['alimsatim' => 'Alım satım / imalat', 'hizmet' => 'Hizmet ve diğer işler', 'karma' => 'Karma (ikisi birlikte)'];
    public const KEY = 'defterusulu_hadleri';
    public const AZAMI = 1e13;
    public static function varsayilan(): string
    {
        return require __DIR__ . '/hadler.php';
    }

    public const KARAR = [
        1 => 'Bilanço esası (zorunlu): ticaret şirketleri ve kurumlar iş hacminden bağımsız olarak I. sınıf tüccardır (VUK 177/4–5).',
        2 => 'Bilanço esası (zorunlu): iş hacmi hadleri %20\'yi aşan oranda geçti (VUK 180/1).',
        3 => 'Bilanço esası (zorunlu): iş hacmi arka arkaya iki yıl hadleri aştı (VUK 180/2).',
        4 => 'İşletme hesabı devam eder: geçiş şartı oluşmadı (VUK 178, 180).',
        5 => 'Kapsam dışı: serbest meslek erbabı serbest meslek kazanç defteri tutar (VUK 210); bilanço esasını isteğe bağlı seçebilir.',
        6 => 'Kapsam dışı: basit usul ve esnaf muaflığı için esnaf muafiyeti kontrolü aracına bakın.',
        7 => 'İşletme hesabına geçebilirsiniz (isteğe bağlı): iş hacmi hadlerin %20\'sinden fazla altında kaldı (VUK 179/1).',
        8 => 'İşletme hesabına geçebilirsiniz (isteğe bağlı): iş hacmi arka arkaya üç yıl hadlerin altında kaldı (VUK 179/2).',
        9 => 'Bilanço esası devam eder: işletme hesabına geçiş şartı oluşmadı (VUK 179).',
    ];
    /** Hata alanı kodu → form alanı. */
    public const HATA_ALAN = [1 => 'alis_0', 2 => 'alis_0', 3 => 'alis_1', 4 => 'alis_2', 5 => 'yil', 6 => 'alis_1', 7 => 'alis_2'];
    public const MESAJ = [
        1 => 'Hesap yılının iş hacmini (alış, satış ya da hasılat) girin.',
        2 => 'Hesap yılı tutarları 0 veya daha büyük olmalıdır.',
        3 => 'Önceki yıl tutarları 0 veya daha büyük olmalıdır.',
        4 => 'İki önceki yıl tutarları 0 veya daha büyük olmalıdır.',
        5 => 'Seçilen yılın hadleri tabloda yok (henüz yayımlanmamış olabilir).',
        6 => 'Önceki yılın hadleri tabloda yok; o yılın tutarlarını boş bırakın.',
        7 => 'İki önceki yılın hadleri tabloda yok; o yılın tutarlarını boş bırakın.',
    ];
    public const SAYILAR = ['karar', 'oran0', 'oran1', 'oran2', 'uygulamaYili'];

    /** @return array<int, array{alis: float, satis: float, hasilat: float, karma: float, teyit: bool}> yıl => hadler (artan) */
    public static function hadler(?string $json = null): array
    {
        $json ??= Tax::get(self::KEY, self::varsayilan());
        $out = self::parse($json);
        return $out ?: self::parse(self::varsayilan());
    }

    /** @return array<int, array{alis: float, satis: float, hasilat: float, karma: float, teyit: bool}> */
    public static function parse(string $json): array
    {
        $d = json_decode($json, true);
        if (!is_array($d)) {
            return [];
        }
        $out = [];
        foreach ($d as $y => $r) {
            if (!preg_match('/^\d{4}$/D', (string) $y) || !is_array($r)) {
                continue;
            }
            $row = [];
            foreach (['alis', 'satis', 'hasilat', 'karma'] as $k) {
                $v = $r[$k] ?? null;
                if (!is_int($v) && !is_float($v) || $v <= 0 || $v > self::AZAMI) {
                    continue 2;
                }
                $row[$k] = (float) $v;
            }
            $row['teyit'] = !empty($r['teyit']);
            $out[(int) $y] = $row;
        }
        ksort($out);
        return $out;
    }

    /** Boş → 0; sayı olmayan, negatif ya da sonsuz → −1 (hata). */
    private static function tutar(string $s): float
    {
        if ($s === '') {
            return 0.0;
        }
        $v = Num::parse($s);
        return $v !== null && is_finite($v) && abs($v) <= 1e18 ? $v : -1.0;
    }

    /**
     * @param array<string, mixed> $q tur, sinif, faaliyet, yil, alis_0..2, satis_0..2, hasilat_0..2
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $hadler): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $sonYil = (int) array_key_last($hadler);
        $in = [
            'tur' => isset(self::TURLER[$s('tur')]) ? $s('tur') : 'gercek',
            'sinif' => isset(self::SINIFLAR[$s('sinif')]) ? $s('sinif') : 'isletme',
            'faaliyet' => isset(self::FAALIYETLER[$s('faaliyet')]) ? $s('faaliyet') : 'alimsatim',
            'yil' => preg_match('/^\d{4}$/D', $s('yil')) ? $s('yil') : (string) $sonYil,
        ];
        $dolu = $s('tur') !== '';
        for ($i = 0; $i < 3; $i++) {
            foreach (['alis', 'satis', 'hasilat'] as $k) {
                $in[$k . '_' . $i] = $s($k . '_' . $i);
                $dolu = $dolu || $in[$k . '_' . $i] !== '';
            }
        }
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $yillar = [];
        for ($i = 0; $i < 3; $i++) {
            $girildi = $in['alis_' . $i] !== '' || $in['satis_' . $i] !== '' || $in['hasilat_' . $i] !== '';
            $yillar[] = ['girildi' => $girildi, 'alis' => self::tutar($in['alis_' . $i]), 'satis' => self::tutar($in['satis_' . $i]), 'hasilat' => self::tutar($in['hasilat_' . $i])];
        }
        try {
            $sonuc = self::hesapla($in['tur'], $in['sinif'], $in['faaliyet'], (int) $in['yil'], $yillar, $hadler);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::HATA_ALAN[$e->getCode()] ?? 'alis_0'], 'dolu' => true];
        }
    }

    /**
     * Formül girdisi (testler de kullanır).
     * @param array<int, array{girildi: bool, alis: float, satis: float, hasilat: float}> $yillar [y, y−1, y−2]
     */
    public static function formulGirdisi(string $tur, string $sinif, string $faaliyet, int $yil, array $yillar, array $hadler): array
    {
        $g = ['tur' => $tur, 'sinif' => $sinif, 'faaliyet' => $faaliyet, 'yil' => (float) $yil];
        for ($i = 0; $i < 3; $i++) {
            $y = $yillar[$i] ?? ['girildi' => false, 'alis' => 0.0, 'satis' => 0.0, 'hasilat' => 0.0];
            $h = $hadler[$yil - $i] ?? null;
            $g += ['girildi_' . $i => $y['girildi'] ? 1.0 : 0.0, 'alis_' . $i => $y['alis'], 'satis_' . $i => $y['satis'], 'hasilat_' . $i => $y['hasilat'],
                'had_alis_' . $i => $h['alis'] ?? 0.0, 'had_satis_' . $i => $h['satis'] ?? 0.0, 'had_hasilat_' . $i => $h['hasilat'] ?? 0.0, 'had_karma_' . $i => $h['karma'] ?? 0.0];
        }
        return $g;
    }

    /** @return array<string, float>|null */
    private static function formul(array $g): ?array
    {
        try {
            $c = Arac::calistir('defterusulu', $g);
        } catch (DogrulamaHatasi $e) {
            $kod = array_search($e->getMessage(), self::MESAJ, true);
            if ($kod === false && $e->alan !== null) {
                $kod = array_search($e->alan, self::HATA_ALAN, true);
            }
            throw new \InvalidArgumentException($e->getMessage(), $kod === false ? 1 : $kod);
        }
        if ($c === null) {
            return null;
        }
        $out = [];
        foreach (self::SAYILAR as $k) {
            if (!is_float($c[$k] ?? null)) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'defterusulu', 'cikti' => $k]);
                return null;
            }
            $out[$k] = $c[$k];
        }
        if (!isset(self::KARAR[(int) $out['karar']]) || (float) (int) $out['karar'] !== $out['karar']) {
            Logger::error('Formül tanımsız karar kodu verdi; koddaki hesap kullanılıyor.', ['arac' => 'defterusulu']);
            return null;
        }
        return $out;
    }

    /** Faaliyete göre iş hacmi oranı (VUK 177/1–3). */
    private static function oran(string $faaliyet, array $g, int $i): float
    {
        return match ($faaliyet) {
            'alimsatim' => max($g['alis_' . $i] / $g['had_alis_' . $i], $g['satis_' . $i] / $g['had_satis_' . $i]),
            'hizmet' => $g['hasilat_' . $i] / $g['had_hasilat_' . $i],
            default => (5 * $g['hasilat_' . $i] + $g['satis_' . $i]) / $g['had_karma_' . $i],
        };
    }

    /**
     * @param array<int, array{girildi: bool, alis: float, satis: float, hasilat: float}> $yillar [y, y−1, y−2]
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, string $sinif, string $faaliyet, int $yil, array $yillar, array $hadler): array
    {
        $tur = isset(self::TURLER[$tur]) ? $tur : 'gercek';
        $sinif = isset(self::SINIFLAR[$sinif]) ? $sinif : 'isletme';
        $faaliyet = isset(self::FAALIYETLER[$faaliyet]) ? $faaliyet : 'alimsatim';
        $g = self::formulGirdisi($tur, $sinif, $faaliyet, $yil, $yillar, $hadler);
        $f = self::formul($g);
        if ($f === null) {
            $f = self::kod($g);
        }
        $teyitsiz = [];
        for ($i = 0; $i < 3; $i++) {
            if ($tur === 'gercek' && $g['girildi_' . $i] === 1.0 && isset($hadler[$yil - $i]) && !$hadler[$yil - $i]['teyit']) {
                $teyitsiz[] = $yil - $i;
            }
        }
        return [
            'tur' => $tur, 'sinif' => $sinif, 'faaliyet' => $faaliyet, 'yil' => $yil, 'karar' => (int) $f['karar'], 'uygulamaYili' => (int) $f['uygulamaYili'],
            'oranlar' => [$f['oran0'], $f['oran1'], $f['oran2']], 'girildi' => [$g['girildi_0'] === 1.0, $g['girildi_1'] === 1.0, $g['girildi_2'] === 1.0],
            'hadler' => [$hadler[$yil] ?? null, $hadler[$yil - 1] ?? null, $hadler[$yil - 2] ?? null], 'teyitsiz' => $teyitsiz,
        ];
    }

    /** Koddaki (yedek) hesap — formül tanımıyla aynı doğrulama sırası, mesaj ve işlem sırası. */
    private static function kod(array $g): array
    {
        $gercek = $g['tur'] === 'gercek';
        $hata = static fn (int $k) => new \InvalidArgumentException(self::MESAJ[$k], $k);
        $tutarOk = static fn (int $i): bool => $g['alis_' . $i] >= 0 && $g['satis_' . $i] >= 0 && $g['hasilat_' . $i] >= 0
            && max($g['alis_' . $i], $g['satis_' . $i], $g['hasilat_' . $i]) <= self::AZAMI;
        if ($gercek && $g['girildi_0'] !== 1.0) {
            throw $hata(1);
        }
        foreach ([2 => 0, 3 => 1, 4 => 2] as $k => $i) {
            if ($gercek && $g['girildi_' . $i] === 1.0 && !$tutarOk($i)) {
                throw $hata($k);
            }
        }
        foreach ([5 => 0, 6 => 1, 7 => 2] as $k => $i) {
            if ($gercek && $g['girildi_' . $i] === 1.0 && !($g['had_alis_' . $i] > 0)) {
                throw $hata($k);
            }
        }
        $q = [];
        for ($i = 0; $i < 3; $i++) {
            $q[$i] = $gercek && $g['girildi_' . $i] === 1.0 ? self::oran($g['faaliyet'], $g, $i) : 0.0;
        }
        $iki = $g['girildi_1'] === 1.0;
        $uc = $iki && $g['girildi_2'] === 1.0;
        $karar = match (true) {
            $g['tur'] === 'sirket' => 1,
            $g['tur'] === 'serbest' => 5,
            $g['tur'] === 'basit' => 6,
            $g['sinif'] === 'isletme' => $q[0] > 1.2 ? 2 : ($q[0] > 1 && $iki && $q[1] > 1 ? 3 : 4),
            default => $q[0] < 0.8 ? 7 : ($q[0] < 1 && $uc && $q[1] < 1 && $q[2] < 1 ? 8 : 9),
        };
        return ['karar' => (float) $karar, 'oran0' => $q[0], 'oran1' => $q[1], 'oran2' => $q[2], 'uygulamaYili' => $g['yil'] + 1];
    }
}
