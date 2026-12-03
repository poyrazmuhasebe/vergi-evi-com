<?php
declare(strict_types=1);

namespace App\Tools\Gssprimi;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Genel sağlık sigortası primi — yalnız GSS'li (5510 md. 60/1-g: başka hiçbir kapsamda sigortalı ya da bakmakla yükümlü olunan kişi
 * olmayan vatandaş).
 *
 *   prime esas kazanç = o ayın brüt asgari ücreti (md. 80: prime esas günlük kazanç alt sınırının 30 katı; 6824 s.K., 23.02.2017)
 *   oran              = o aydaki 60/1-g oranı (md. 81/1-f: %3; 10602 s. CK ile 01.12.2025'ten %6) — gssprimi_oran_tarihcesi
 *   aylık prim        = kuruş(asgari ücret × oran / 100); dönem toplamı = aylık primlerin toplamı
 *   gelir testi (isteğe bağlı ön değerlendirme): hane geliri / hane kişi sayısı < asgari ücret / 3 (gssprimi_gelir_testi_payda) ise
 *                     prim devletçe ödenir (md. 60/1-c-1), aylık prim 0. Eşitlik "az değil" sayılır.
 *
 * Asgari ücret: temel yıl ve sonrası Yıllık Parametreler / Parametre dönemleri → asgari_ucret_brut (ayın 1'inde yürürlükteki değer),
 * temel yıldan önceki aylar gssprimi_gecmis_asgari_ucret tablosundan. En geç ay: yayındaki en son parametre döneminin Aralık ayı
 * (yayımlanmamış yılın asgari ücreti uydurulmaz). Ay listesi kodda üretilip formüle liste girdisi olarak verilir.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla (ilk tanım app/tools/gssprimi/formul.json); yoksa ya da formül
 * hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const ALANLAR = ['bas_yil', 'bas_ay', 'ay_sayisi', 'gelir_testi', 'hane_kisi', 'hane_gelir'];
    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    public const VARSAYILAN_ORAN = '[["2017-02-23",3],["2025-12-01",6]]';
    public const VARSAYILAN_GECMIS = '[["2025-01-01",26005.5]]';
    public const AZAMI_AY = 120;
    public const MESAJ = [
        'bas' => 'Başlangıç ayını ve yılını listeden seçin.',
        'ay_sayisi' => 'Ay sayısı 1 ile 120 arasında tam sayı olmalıdır.',
        'kapsam' => 'Seçilen dönemin bazı aylarında asgari ücret tanımlı değil (yayımlanmamış yıl ya da tablo dışındaki geçmiş dönem); dönemi değiştirin.',
        'hane_kisi' => 'Hanedeki kişi sayısı 1 ile 30 arasında tam sayı olmalıdır.',
        'hane_gelir' => 'Hanenin aylık toplam gelirini girin (0 veya daha büyük, ondalık için virgül).',
    ];
    public const SAYILAR = ['toplam', 'ilkPrim', 'sonPrim', 'ilkEsik', 'kisiBasi', 'devletAy', 'aySayisi'];

    /** [[YYYY-AA-GG, değer], …] tablo parametresi; bozuksa varsayılan. @return array<int, array{0:string,1:float}> */
    private static function tarihTablosu(string $raw, string $varsayilan): array
    {
        $j = json_decode($raw, true);
        $out = [];
        foreach (is_array($j) ? $j : [] as $r) {
            if (!is_array($r) || !isset($r[0], $r[1]) || !is_string($r[0]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $r[0]) || !(is_int($r[1]) || is_float($r[1]))) {
                return $varsayilan === '' ? [] : self::tarihTablosu($varsayilan, '');
            }
            $out[] = [$r[0], (float) $r[1]];
        }
        return $out === [] && $varsayilan !== '' ? self::tarihTablosu($varsayilan, '') : $out;
    }

    /** Tarihte yürürlükteki satır değeri (ilk sütun ≤ tarih olan son satır); yoksa null. */
    private static function tarihte(array $tablo, string $tarih): ?float
    {
        $v = null;
        foreach ($tablo as [$t, $x]) {
            if ($t <= $tarih) {
                $v = $x;
            }
        }
        return $v;
    }

    /**
     * Hesaplanabilen aylar ve asgari ücretleri: ['YYYY-AA-01' => brüt asgari ücret]. İlk ay geçmiş tablonun (ya da temel yılın) ilk ayı
     * ve oran tarihçesinin başladığı aydan sonrası; son ay yayındaki en son parametre döneminin Aralık ayı.
     * @return array<string, float>
     */
    public static function asgariTablosu(): array
    {
        $oran = self::tarihTablosu(Tax::get('gssprimi_oran_tarihcesi', self::VARSAYILAN_ORAN), self::VARSAYILAN_ORAN);
        $gecmis = self::tarihTablosu(Tax::get('gssprimi_gecmis_asgari_ucret', self::VARSAYILAN_GECMIS), '');
        $temel = sprintf('%04d-01-01', Tax::baseYear());
        $son = sprintf('%04d-12-01', max(Tax::periods()));
        $ilk = $gecmis !== [] ? min($gecmis[0][0], $temel) : $temel;
        $ay = substr($ilk, 0, 8) . '01';
        $out = [];
        for ($i = 0; $ay <= $son && $i < 1200; $i++) {
            $a = $ay < $temel ? self::tarihte($gecmis, $ay) : (float) str_replace(',', '.', Tax::getAt('asgari_ucret_brut', new \DateTimeImmutable($ay)));
            if ($a !== null && $a > 0 && self::tarihte($oran, $ay) !== null) {
                $out[$ay] = $a;
            }
            $ay = self::ayEkle($ay, 1);
        }
        return $out;
    }

    private static function ayEkle(string $ay, int $n): string
    {
        $k = (int) substr($ay, 0, 4) * 12 + (int) substr($ay, 5, 2) - 1 + $n;
        return sprintf('%04d-%02d-01', intdiv($k, 12), $k % 12 + 1);
    }

    /**
     * @param array<string, mixed> $q
     * @param array<string, float> $tablo asgariTablosu()
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $tablo): array
    {
        $dolu = false;
        foreach (self::ALANLAR as $k) {
            $dolu = $dolu || is_string($q[$k] ?? null);
        }
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $bugun = Tax::date();
        $in = ['bas_yil' => $s('bas_yil') !== '' ? $s('bas_yil') : $bugun->format('Y'), 'bas_ay' => $s('bas_ay') !== '' ? $s('bas_ay') : $bugun->format('n'),
            'ay_sayisi' => $s('ay_sayisi') !== '' ? $s('ay_sayisi') : '1', 'gelir_testi' => $s('gelir_testi') === '1' ? '1' : '0',
            'hane_kisi' => $s('hane_kisi'), 'hane_gelir' => $s('hane_gelir')];
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            if (!preg_match('/^\d{4}$/D', $in['bas_yil']) || !preg_match('/^(1[0-2]|[1-9])$/D', $in['bas_ay'])) {
                throw new DogrulamaHatasi(self::MESAJ['bas'], 'bas_ay,bas_yil');
            }
            $sonuc = self::hesapla(sprintf('%04d-%02d-01', (int) $in['bas_yil'], (int) $in['bas_ay']), Num::parse($in['ay_sayisi']), $in['gelir_testi'] === '1',
                Num::parse($in['hane_kisi']), Num::parse($in['hane_gelir']), $tablo);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : [];
            if ($alan === []) {
                $k = array_search($e->getMessage(), self::MESAJ, true);
                $alan = [is_string($k) && in_array($k, self::ALANLAR, true) ? $k : 'ay_sayisi'];
            }
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * Calculator girdisi → formül girdisi (testler de kullanır). Ay listesi yalnız ay sayısı geçerliyse kurulur; tabloda olmayan aylar
     * kapsam_disi olarak sayılır.
     * @param array<string, float> $tablo
     */
    public static function formulGirdisi(string $bas, ?float $aySayisi, bool $gelirTesti, ?float $kisi, ?float $gelir, array $tablo): array
    {
        $n = self::sn($aySayisi);
        $aylar = [];
        $disi = 0.0;
        if ($n >= 1 && $n <= self::AZAMI_AY && floor($n) === $n) {
            for ($i = 0; $i < (int) $n; $i++) {
                $ay = self::ayEkle($bas, $i);
                if (isset($tablo[$ay])) {
                    $aylar[] = ['ay' => $ay, 'asgari' => $tablo[$ay]];
                } else {
                    $disi++;
                }
            }
        }
        return ['ay_sayisi' => $n, 'aylar' => $aylar, 'kapsam_disi' => $disi, 'gelir_testi' => $gelirTesti ? 1.0 : 0.0,
            'hane_kisi' => $gelirTesti ? self::sn($kisi) : 0.0, 'hane_gelir' => $gelirTesti ? self::sn($gelir) : 0.0];
    }

    /**
     * @param array<string, float> $tablo
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $bas, ?float $aySayisi, bool $gelirTesti, ?float $kisi, ?float $gelir, array $tablo): array
    {
        $g = self::formulGirdisi($bas, $aySayisi, $gelirTesti, $kisi, $gelir, $tablo);
        $r = self::formul($g) ?? self::kod($g);
        return $r + ['bas' => $bas, 'gelirTesti' => $gelirTesti];
    }

    /** @return array<string, mixed>|null */
    private static function formul(array $g): ?array
    {
        $c = Arac::calistir('gssprimi', $g);
        if ($c === null) {
            return null;
        }
        $ok = ($c['rows'] ?? null) instanceof Plan;
        foreach (self::SAYILAR as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        foreach ($ok ? $c['rows']->satirlar : [] as $r) {
            $x = ['ay' => $r['ay'] ?? null, 'asgari' => $r['asgari'] ?? null, 'oran' => $r['oran'] ?? null, 'prim' => $r['prim'] ?? null, 'devlet' => $r['devlet'] ?? null];
            if (!is_string($x['ay']) || !is_float($x['asgari']) || !is_float($x['oran']) || !is_float($x['prim']) || !is_float($x['devlet'])) {
                $ok = false;
                break;
            }
            $rows[] = $x;
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'gssprimi']);
            return null;
        }
        $out = ['rows' => $rows];
        foreach (self::SAYILAR as $k) {
            $out[$k] = $c[$k];
        }
        return $out;
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesaj ve işlem sırası. */
    private static function kod(array $g): array
    {
        if (!($g['ay_sayisi'] >= 1 && $g['ay_sayisi'] <= self::AZAMI_AY && floor($g['ay_sayisi']) === $g['ay_sayisi'])) {
            throw new DogrulamaHatasi(self::MESAJ['ay_sayisi'], 'ay_sayisi');
        }
        if (!($g['kapsam_disi'] == 0)) {
            throw new DogrulamaHatasi(self::MESAJ['kapsam'], 'bas_ay,bas_yil,ay_sayisi');
        }
        if (!($g['gelir_testi'] == 0 || ($g['hane_kisi'] >= 1 && $g['hane_kisi'] <= 30 && floor($g['hane_kisi']) === $g['hane_kisi']))) {
            throw new DogrulamaHatasi(self::MESAJ['hane_kisi'], 'hane_kisi');
        }
        if (!($g['gelir_testi'] == 0 || ($g['hane_gelir'] >= 0 && $g['hane_gelir'] <= 10000000000))) {
            throw new DogrulamaHatasi(self::MESAJ['hane_gelir'], 'hane_gelir');
        }
        $payda = Tax::sayiParam('gssprimi_gelir_testi_payda', 3.0);
        $oranT = self::tarihTablosu(Tax::get('gssprimi_oran_tarihcesi', self::VARSAYILAN_ORAN), self::VARSAYILAN_ORAN);
        $kisiBasi = $g['gelir_testi'] == 1 ? $g['hane_gelir'] / $g['hane_kisi'] : 0.0;
        $rows = [];
        foreach ($g['aylar'] as $a) {
            $oran = self::tarihte($oranT, $a['ay']) ?? 0.0;
            $esik = $a['asgari'] / $payda;
            $devlet = $g['gelir_testi'] == 1 && $kisiBasi < $esik ? 1.0 : 0.0;
            $rows[] = ['ay' => $a['ay'], 'asgari' => $a['asgari'], 'oran' => $oran, 'esik' => $esik, 'devlet' => $devlet,
                'prim' => $devlet == 1 ? 0.0 : Num::round2($a['asgari'] * $oran / 100)];
        }
        $prim = array_column($rows, 'prim');
        $toplam = 0.0;
        foreach ($prim as $p) {
            $toplam += $p;
        }
        $devletAy = 0.0;
        foreach ($rows as $r) {
            $devletAy += $r['devlet'];
        }
        return ['rows' => array_map(static fn (array $r): array => ['ay' => $r['ay'], 'asgari' => $r['asgari'], 'oran' => $r['oran'], 'prim' => $r['prim'], 'devlet' => $r['devlet']], $rows),
            'toplam' => Num::round2($toplam), 'ilkPrim' => $rows[0]['prim'], 'sonPrim' => $rows[count($rows) - 1]['prim'], 'ilkEsik' => Num::round2($rows[0]['esik']),
            'kisiBasi' => $kisiBasi, 'devletAy' => $devletAy, 'aySayisi' => (float) count($rows)];
    }

    /** Sonuç satırları → Plan (Arac::planTablosu ile basmak için). */
    public static function plan(array $rows): Plan
    {
        return new Plan(['ay', 'asgari', 'oran', 'prim', 'devlet'], $rows);
    }
}
