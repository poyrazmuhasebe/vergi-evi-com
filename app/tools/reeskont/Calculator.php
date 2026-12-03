<?php
declare(strict_types=1);

namespace App\Tools\Reeskont;

use App\Core\Num;
use App\Core\Tcmb;

/**
 * Senet reeskontu (VUK md. 281 alacak senetleri, md. 285 borç senetleri).
 *
 * - Dış iskonto: R = A × n × t / (esas × 100)            (esas 360 → 36.000)
 * - İç iskonto:  R = A × n × t / (esas × 100 + n × t)
 *   A senet nominal değeri, n yıllık oran (%), t değerleme günü ile vade arasındaki gün (vade − değerleme günü).
 * - Oran: senette faiz oranı yazılıysa o oran; yazılı değilse TCMB resmî iskonto haddi (reeskont oranı). Oran tarihçesi
 *   ortak "tcmb_reeskont_avans_tarihcesi" parametresinden (App\Core\Tcmb) okunur ([tarih, reeskont %, avans %]);
 *   değerleme gününde yürürlükte olan satır kullanılır. Avans oranı seçeneği bilgi amaçlıdır (VUK iskonto haddini öngörür).
 * - Her senedin reeskontu kuruşa yuvarlanır; toplam, yuvarlanmış satırların toplamıdır.
 * Aynı hesap assets/js/tools/reeskont.js'te birebir tekrarlanır.
 */
final class Calculator
{
    public const AZAMI_SENET = 50;
    public const ORAN_TURLERI = ['reeskont', 'avans', 'ozel'];

    /**
     * Değerleme gününde yürürlükte olan oran satırı.
     * @param array<int, array{0:string,1:float,2:float}> $tarihce
     * @return array{0:string,1:float,2:float}|null
     */
    public static function oranSatiri(array $tarihce, string $tarih): ?array
    {
        return Tcmb::satirAt($tarih, $tarihce);
    }

    public static function gecerliTarih(string $s): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4));
    }

    public static function gun(string $a, string $b): int
    {
        $tz = new \DateTimeZone('UTC');
        return (int) round(((new \DateTimeImmutable($b, $tz))->getTimestamp() - (new \DateTimeImmutable($a, $tz))->getTimestamp()) / 86400);
    }

    public static function dmy(string $iso): string
    {
        return substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
    }

    /**
     * @param array<int, array{tutar: float, vade: string, satir?: int}> $senetler
     * @return array{rows: array, nominal: float, reeskont: float, deger: float, oran: float, yontem: string, tur: string, esas: int, ortGun: float}
     */
    public static function hesapla(array $senetler, string $degerleme, float $oran, string $yontem, int $esas = 360, string $tur = 'alacak'): array
    {
        if (!self::gecerliTarih($degerleme)) {
            throw new \InvalidArgumentException('Değerleme gününü seçin.');
        }
        if (is_nan($oran) || !($oran > 0) || $oran > 1000) {
            throw new \InvalidArgumentException('Yıllık iskonto oranı 0\'dan büyük ve en fazla 1.000 olmalıdır.');
        }
        if ($senetler === []) {
            throw new \InvalidArgumentException('En az bir senedin tutarını ve vadesini girin.');
        }
        if (count($senetler) > self::AZAMI_SENET) {
            throw new \InvalidArgumentException('En fazla ' . self::AZAMI_SENET . ' senet girilebilir.');
        }
        $esas = $esas === 365 ? 365 : 360;
        $yontem = $yontem === 'ic' ? 'ic' : 'dis';
        $rows = [];
        foreach ($senetler as $i => $s) {
            $no = $s['satir'] ?? $i + 1;
            if (is_nan($s['tutar']) || !($s['tutar'] > 0) || $s['tutar'] > 1e13) {
                throw new \InvalidArgumentException($no . '. senedin tutarını girin (0\'dan büyük, ör. 250.000,00).');
            }
            if (!self::gecerliTarih($s['vade'])) {
                throw new \InvalidArgumentException($no . '. senedin vade tarihini seçin.');
            }
            $t = self::gun($degerleme, $s['vade']);
            if ($t <= 0) {
                throw new \InvalidArgumentException($no . '. senedin vadesi değerleme gününden sonra olmalıdır; vadesi gelmiş senet reeskonta konu olmaz.');
            }
            $pay = $s['tutar'] * $oran * $t;
            $r = Num::round2($yontem === 'ic' ? $pay / ($esas * 100 + $oran * $t) : $pay / ($esas * 100));
            $rows[] = ['no' => $no, 'tutar' => $s['tutar'], 'vade' => $s['vade'], 'gun' => $t, 'reeskont' => $r, 'deger' => Num::round2($s['tutar'] - $r)];
        }
        $nom = array_sum(array_column($rows, 'tutar'));
        $re = Num::round2(array_sum(array_column($rows, 'reeskont')));
        $agirlik = 0.0;
        foreach ($rows as $r) {
            $agirlik += $r['tutar'] * $r['gun'];
        }
        // Vadesi değerleme gününden itibaren 365 günü aşan senetlerin reeskontu (uzun vadeli: 222 / 422 hesaplar)
        $uzun = Num::round2(array_sum(array_map(static fn (array $r): float => $r['gun'] > 365 ? $r['reeskont'] : 0.0, $rows)));
        return ['uzun' => $uzun, 'rows' => $rows, 'nominal' => $nom, 'reeskont' => $re, 'deger' => Num::round2($nom - $re), 'oran' => $oran,
            'yontem' => $yontem, 'tur' => $tur === 'borc' ? 'borc' : 'alacak', 'esas' => $esas, 'ortGun' => $nom > 0 ? $agirlik / $nom : 0.0];
    }

    /**
     * Önerilen yevmiye kayıtları (metin satırları). [açıklama, borçlu hesap, alacaklı hesap, tutar]
     * @return array<int, array{0:string,1:string,2:string,3:float}>
     */
    public static function kayitlar(string $tur, float $tutar, string $degerleme): array
    {
        $ertesi = self::dmy((new \DateTimeImmutable($degerleme, new \DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d'));
        if ($tur === 'borc') {
            return [
                ['Değerleme günü (' . self::dmy($degerleme) . ')', '322 Borç Senetleri Reeskontu', '647 Reeskont Faiz Gelirleri', $tutar],
                ['İzleyen dönem başı ters kayıt (' . $ertesi . ')', '657 Reeskont Faiz Giderleri', '322 Borç Senetleri Reeskontu', $tutar],
            ];
        }
        return [
            ['Değerleme günü (' . self::dmy($degerleme) . ')', '657 Reeskont Faiz Giderleri', '122 Alacak Senetleri Reeskontu', $tutar],
            ['İzleyen dönem başı ters kayıt (' . $ertesi . ')', '122 Alacak Senetleri Reeskontu', '647 Reeskont Faiz Gelirleri', $tutar],
        ];
    }

    /**
     * Form girdilerini çözer ve hesaplar.
     * @param array<string, mixed> $q tur, yontem, oranTuru, oran, degerleme, esas, tutar[], vade[]
     * @param array<int, array{0:string,1:float,2:float}> $tarihce
     * @return array{in: array, sonuc: ?array, hata: ?string, oranSatiri: ?array, kayitlar: array}
     */
    public static function sorgu(array $q, array $tarihce, string $varsayilanTarih): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $tutarlar = is_array($q['tutar'] ?? null) ? array_values($q['tutar']) : [];
        $vadeler = is_array($q['vade'] ?? null) ? array_values($q['vade']) : [];
        $in = [
            'tur' => $s('tur') === 'borc' ? 'borc' : 'alacak',
            'yontem' => $s('yontem') === 'ic' ? 'ic' : 'dis',
            'oranTuru' => in_array($s('oranTuru'), self::ORAN_TURLERI, true) ? $s('oranTuru') : 'reeskont',
            'oran' => $s('oran'),
            // Parametre hiç yoksa varsayılan tarih; gönderilmiş ama boşsa boş kalır ve "Değerleme gününü seçin." hatası verilir.
            'degerleme' => ($q['degerleme'] ?? null) === null ? $varsayilanTarih : $s('degerleme'),
            'esas' => $s('esas') === '365' ? '365' : '360',
            'senetler' => [],
        ];
        $n = min(self::AZAMI_SENET + 1, max(count($tutarlar), count($vadeler)));
        for ($i = 0; $i < $n; $i++) {
            $in['senetler'][] = [
                'tutar' => is_string($tutarlar[$i] ?? null) ? trim($tutarlar[$i]) : '',
                'vade' => is_string($vadeler[$i] ?? null) ? trim($vadeler[$i]) : '',
            ];
        }
        $satir = self::gecerliTarih($in['degerleme']) ? self::oranSatiri($tarihce, $in['degerleme']) : null;
        $bos = ['in' => $in, 'sonuc' => null, 'hata' => null, 'oranSatiri' => $satir, 'kayitlar' => []];
        $dolu = array_filter($in['senetler'], static fn (array $x): bool => $x['tutar'] !== '' || $x['vade'] !== '');
        if ($dolu === []) {
            // Parametresiz açılışta sonuç yok; form gönderilmiş ama hiç senet girilmemişse hata.
            return ($q['tutar'] ?? null) !== null ? ['hata' => 'En az bir senedin tutarını ve vadesini girin.'] + $bos : $bos;
        }
        try {
            if ($in['oranTuru'] === 'ozel') {
                $oran = Num::parse($in['oran']);
                if ($oran === null || is_nan($oran)) {
                    throw new \InvalidArgumentException('Senetteki faiz oranını girin (ör. 42,5).');
                }
            } else {
                if (!self::gecerliTarih($in['degerleme'])) {
                    throw new \InvalidArgumentException('Değerleme gününü seçin.');
                }
                if ($satir === null) {
                    throw new \InvalidArgumentException('Değerleme günü için TCMB oran tablosunda kayıt yok; "Senetteki / özel oran" seçeneğiyle oranı girin.');
                }
                $oran = $in['oranTuru'] === 'avans' ? $satir[2] : $satir[1];
            }
            $senetler = [];
            foreach ($dolu as $i => $x) {
                $t = Num::parse($x['tutar']);
                $senetler[] = ['tutar' => $t ?? NAN, 'vade' => $x['vade'], 'satir' => $i + 1];
            }
            $sonuc = self::hesapla($senetler, $in['degerleme'], $oran, $in['yontem'], (int) $in['esas'], $in['tur']);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'oranSatiri' => $satir, 'kayitlar' => self::kayitlar($in['tur'], $sonuc['reeskont'], $in['degerleme'])];
        } catch (\InvalidArgumentException $e) {
            return ['hata' => $e->getMessage()] + $bos;
        }
    }
}
