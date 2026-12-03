<?php
declare(strict_types=1);

namespace App\Tools\Binekoto;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Binek otomobil gider kısıtlaması (GVK md. 40/1 bent 1, 5 ve 7, md. 68/1 bent 4 ve 5; KDVK md. 30/b, 30/d; VUK md. 320; 197 s. MTV Kanunu;
 * 311 Seri No.lu GV Genel Tebliği; GİB "Binek Otomobillerin Giderleri ve Amortismanlarının Vergi Matrahından İndirilmesi", Yayın 566).
 *
 * 1) Kira: araç başına aylık kira (KDV hariç) sınırına kadar gider; aşan kısım ve aşan kısmın KDV'si KKEG, bu KDV indirilemez.
 *    %70 kiraya uygulanmaz. Günlük kiralamada sınır = aylık sınır × gün ÷ kiralamanın yapıldığı ayın gün sayısı, kuruşa aşağı
 *    yuvarlanır (Yayın 566 Örnek 5: 37.000 × 20 ÷ 30 = 24.666,66). KDV indirimi yapamayanlarda (banka, sigorta) sınır KDV dahil
 *    bedele uygulanır (Örnek 2). Kira sınırı kiranın ait olduğu yılın (hesap dönemi) tutarıdır.
 * 2) ÖTV+KDV (iktisap): maliyete eklenir ya da gider yazılır; gider yazılırsa edinim yılı sınırına kadar gider, aşan KKEG (Örnek 7).
 * 3) Amortisman: ÖTV+KDV hariç bedelde `amort`, vergiler maliyete eklenmiş ya da ikinci el araçta `amortVergili` sınırı (edinim
 *    yılının tutarı). Gider yazılabilir amortisman = sınır tutar üzerinden ayrılan amortisman (%70 YOK; Örnek 9: 2.100.000 × %20).
 *    Kıst amortisman (VUK 320): ilk yıl edinim ayı dahil kalan ay kadar; ayrılamayan kısım faydalı ömrün son yılında. Tablo
 *    hesabı app/tools/amortisman/Calculator::tablo ile aynı algoritmadır (kuruş tam sayı, son yıl kalan değer).
 * 4) Cari giderler (yakıt, bakım, sigorta-kasko, otopark, köprü-otoyol, kredi faizi, diğer): en fazla %70 gider, %30 KKEG.
 *    MTV tamamen KKEG (197 s. MTV Kanunu md. 14).
 * Faaliyeti binek otomobil kiralama/işletme olanların bu amaçla kullandıkları araçlarda (muaf) GVK kısıtlamaları ve kıst yoktur;
 * MTV ise muafta da KKEG kalır. MTV yasağının tek istisnası taşıt kiralama işletmesinin kiraya verdiği araçtır (`kiraya`, rent a car;
 * işaretliyse muaf da sayılır ve MTV gider yazılır). Taksi, sürücü kursu vb. muaf faaliyetlerde MTV KKEG'dir.
 * Hesap dönemi: sınır tablosunun ilk yılından son yılından EK_YIL sonrasına kadar. Kira sınırı hesap yılının tutarı olduğundan kira
 * bölümü yalnız tablodaki yıllarda; amortisman edinim yılının sınırıyla çalıştığından edinim yılı tablodaysa her hesap yılında çalışır.
 * Aynı hesap views/index.php betiğinde birebir tekrarlanır.
 *
 * Formül sistemi: hesapla() önce yayındaki formülle (Yönetim → Hesaplama formülleri; ilk hâli app/tools/binekoto/formul.json) çalışır;
 * sınırlar ve gider oranı burada okunup girdi olarak verilir, form denetimi ve notlar burada kalır. Yayında sürüm yoksa ya da formül
 * hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const KEY = 'binekoto_sinirlar';
    public const KEY_ORAN = 'binekoto_gider_orani';
    public const PARA = ['kira', 'maliyet', 'otv', 'kdv', 'yakit', 'bakim', 'sigorta', 'otopark', 'otoyol', 'faiz', 'diger', 'mtv'];
    public const CARI = [
        'yakit' => 'Yakıt',
        'bakim' => 'Bakım ve onarım',
        'sigorta' => 'Sigorta ve kasko',
        'otopark' => 'Otopark',
        'otoyol' => 'Köprü ve otoyol geçişleri',
        'faiz' => 'Kredi faizi',
        'diger' => 'Diğer cari giderler',
        'mtv' => 'Motorlu taşıtlar vergisi',
    ];
    /** Hesap dönemi listesi, tablonun son yılından bu kadar yıl sonrasına uzar (son edinim yılı + 5 yıllık ömrün son yılı). */
    public const EK_YIL = 4;
    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    public static function defaultJson(): string
    {
        return require __DIR__ . '/sinirlar.php';
    }

    /**
     * Yıllara göre sınırlar (Tax::get ile Site Ayarları'ndan); tablo bozuksa kod varsayılanı.
     * @return array<int, array{kira:float, otvkdv:float, amort:float, amortVergili:float}>
     */
    public static function table(?string $json = null): array
    {
        $rows = self::parse($json ?? Tax::get(self::KEY, self::defaultJson()));
        return $rows ?: self::parse(self::defaultJson());
    }

    /** @return array<int, array{kira:float, otvkdv:float, amort:float, amortVergili:float}> eksik/bozuk yıllar atlanır */
    public static function parse(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }
        $out = [];
        foreach ($data as $y => $v) {
            if (!preg_match('/^\d{4}$/', (string) $y) || !is_array($v)) {
                continue;
            }
            $row = [];
            foreach (['kira', 'otvkdv', 'amort', 'amortVergili'] as $k) {
                $n = $v[$k] ?? null;
                if (!is_int($n) && !is_float($n) && !(is_string($n) && is_numeric($n))) {
                    continue 2;
                }
                $n = (float) $n;
                if ($n <= 0 || $n > 1e12) {
                    continue 2;
                }
                $row[$k] = $n;
            }
            $out[(int) $y] = $row;
        }
        ksort($out);
        return $out;
    }

    /**
     * Seçilebilir hesap dönemleri: tablonun ilk yılından son yılı + EK_YIL'a kadar (JS: P.yillar).
     * @param array<int, array> $table
     * @return list<int>
     */
    public static function yillar(array $table): array
    {
        $ys = array_keys($table);
        return $ys ? range(min($ys), max($ys) + self::EK_YIL) : [];
    }

    /** Cari giderlerde gider yazılabilecek oran (%); geçersizse 70. */
    public static function giderOrani(): float
    {
        $n = Num::parse(Tax::get(self::KEY_ORAN, '70'));
        return $n !== null && is_finite($n) && $n >= 0 && $n <= 100 ? $n : 70.0;
    }

    public static function ayGun(int $yil, int $ay): int
    {
        return (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $yil, $ay)))->format('t');
    }

    /** Kuruşa aşağı yuvarlama (sınır tutarı aşılmasın; JS: floor2). */
    public static function floor2(float $n): float
    {
        return floor($n * 100 + 1e-6) / 100;
    }

    /**
     * @param array{tur:string, tutar:float, ay:int, gun:int, ayGun:int, kdv:float, kdvIstisna:bool, muaf:bool} $g
     * @param array{kira:float} $s hesap yılının sınırları
     * @return array<string, mixed>
     */
    public static function kira(array $g, array $s): array
    {
        $birim = $g['kdvIstisna'] ? $g['tutar'] * (1 + $g['kdv'] / 100) : $g['tutar'];
        if ($g['tur'] === 'gunluk') {
            $adet = $g['gun'];
            $sinirGunluk = self::floor2($s['kira'] / $g['ayGun']);
            $sinir = self::floor2($s['kira'] * $g['gun'] / $g['ayGun']);
        } else {
            $adet = $g['ay'];
            $sinirGunluk = 0.0;
            $sinir = $s['kira'] * $g['ay'];
        }
        $toplam = $birim * $adet;
        $gider = $g['muaf'] ? $toplam : min($toplam, $sinir);
        $asan = $toplam - $gider;
        $indKdv = $g['kdvIstisna'] ? 0.0 : $gider * $g['kdv'] / 100;
        $kdvKkeg = $g['kdvIstisna'] ? 0.0 : $asan * $g['kdv'] / 100;
        return [
            'tur' => $g['tur'],
            'adet' => $adet,
            'aylikSinir' => $s['kira'],
            'sinirGunluk' => $sinirGunluk,
            'ayGun' => $g['ayGun'],
            'toplam' => $toplam,
            'sinir' => $g['muaf'] ? 0.0 : $sinir,
            'gider' => $gider,
            'asan' => $asan,
            'indKdv' => $indKdv,
            'kdvKkeg' => $kdvKkeg,
            'kkeg' => $asan + $kdvKkeg,
        ];
    }

    /**
     * Amortisman tablosu (kuruş): app/tools/amortisman/Calculator::tablo ile aynı algoritma.
     * @return list<array{yil:int, kurus:int}>
     */
    public static function plan(float $esas, int $omur, string $yontem, int $yil, int $kistAy): array
    {
        $kurus = (int) round($esas * 100);
        $normalOran = 1 / $omur;
        $oran = $yontem === 'azalan' ? min(2 * $normalOran, \App\Tools\Amortisman\Calculator::azalanAzamiOran()) : $normalOran;
        $yillik = (int) round($kurus * $normalOran);
        $kalan = $kurus;
        $rows = [];
        for ($i = 0; $i < $omur; $i++) {
            if ($i === $omur - 1) {
                $a = $kalan;
            } else {
                $tam = $yontem === 'azalan' ? (int) round($kalan * $oran) : $yillik;
                $a = $i === 0 && $kistAy < 12 ? (int) round($tam * $kistAy / 12) : $tam;
            }
            $a = min($a, $kalan);
            $kalan -= $a;
            $rows[] = ['yil' => $yil + $i, 'kurus' => $a];
        }
        return $rows;
    }

    /**
     * @param array{yil:int, ay:int, maliyet:float, otv:float, kdv:float, vergi:string, ikinciEl:bool, omur:int, yontem:string, muaf:bool} $g
     *        yil/ay: edinim yılı ve ayı; vergi: maliyet | gider
     * @param array{otvkdv:float, amort:float, amortVergili:float} $s edinim yılının sınırları
     * @return array<string, mixed>
     */
    public static function amortisman(array $g, array $s, int $hesapYili): array
    {
        $vergiTop = $g['otv'] + $g['kdv'];
        $maliyeteEkle = $g['vergi'] === 'maliyet';
        $esas = $g['maliyet'] + ($maliyeteEkle ? $vergiTop : 0.0);
        $vergili = $maliyeteEkle || $g['ikinciEl'];
        $sinirTutar = $vergili ? $s['amortVergili'] : $s['amort'];
        $sinirEsas = $g['muaf'] ? $esas : min($esas, $sinirTutar);
        $kistAy = $g['muaf'] ? 12 : 13 - $g['ay'];
        $tam = self::plan($esas, $g['omur'], $g['yontem'], $g['yil'], $kistAy);
        $sin = self::plan($sinirEsas, $g['omur'], $g['yontem'], $g['yil'], $kistAy);
        $rows = [];
        $hesap = null;
        foreach ($tam as $i => $r) {
            $row = ['yil' => $r['yil'], 'amortisman' => $r['kurus'] / 100, 'gider' => $sin[$i]['kurus'] / 100, 'kkeg' => ($r['kurus'] - $sin[$i]['kurus']) / 100];
            $rows[] = $row;
            if ($r['yil'] === $hesapYili) {
                $hesap = $row;
            }
        }
        $vergiGider = $maliyeteEkle ? 0.0 : ($g['muaf'] ? $vergiTop : min($vergiTop, $s['otvkdv']));
        return [
            'edinimYili' => $g['yil'],
            'vergiTop' => $vergiTop,
            'maliyeteEkle' => $maliyeteEkle,
            'esas' => $esas,
            'sinirTutar' => $g['muaf'] ? 0.0 : $sinirTutar,
            'vergili' => $vergili,
            'sinirEsas' => $sinirEsas,
            'kistAy' => $kistAy,
            'oran' => ($g['yontem'] === 'azalan' ? min(2 / $g['omur'], \App\Tools\Amortisman\Calculator::azalanAzamiOran()) : 1 / $g['omur']) * 100,
            'rows' => $rows,
            'toplamAmortisman' => array_sum(array_column($tam, 'kurus')) / 100,
            'toplamGider' => array_sum(array_column($sin, 'kurus')) / 100,
            'toplamKkeg' => (array_sum(array_column($tam, 'kurus')) - array_sum(array_column($sin, 'kurus'))) / 100,
            'hesap' => $hesap,
            'otvkdvSinir' => $s['otvkdv'],
            'vergiGider' => $vergiGider,
            'vergiKkeg' => $maliyeteEkle ? 0.0 : $vergiTop - $vergiGider,
        ];
    }

    /**
     * @param array<string, float> $c CARI anahtarlarıyla tutarlar
     * @param bool $kiraya araç kiralama işletmesince kiraya veriliyor: yalnız bu durumda MTV gider (197 s. Kanun md. 14)
     * @return array{satirlar: array<string, array{tutar:float, gider:float, kkeg:float}>, tutar:float, gider:float, kkeg:float}
     */
    public static function cari(array $c, float $oran, bool $muaf, bool $kiraya = false): array
    {
        $satirlar = [];
        $t = ['tutar' => 0.0, 'gider' => 0.0, 'kkeg' => 0.0];
        foreach (array_keys(self::CARI) as $k) {
            $x = $c[$k] ?? 0.0;
            $gider = $k === 'mtv' ? ($kiraya ? $x : 0.0) : ($muaf ? $x : $x * $oran / 100);
            $satirlar[$k] = ['tutar' => $x, 'gider' => $gider, 'kkeg' => $x - $gider];
            $t['tutar'] += $x;
            $t['gider'] += $gider;
            $t['kkeg'] += $x - $gider;
        }
        return ['satirlar' => $satirlar] + $t;
    }

    /**
     * Tüm bölümler ve hesap yılı özeti. Kullanılmayan bölüm null verilir.
     * @param array{yil:int, muaf:bool, kiraya?:bool, kira:?array, amort:?array, cari:?array} $g kiraya işaretliyse muaf da sayılır
     * @param array<int, array> $table
     * @return array<string, mixed>
     */
    public static function hesapla(array $g, array $table, float $oran): array
    {
        $f = self::formul($g, $table, $oran);
        if ($f !== null) {
            return $f;
        }
        $hy = $g['yil'];
        $kiraya = (bool) ($g['kiraya'] ?? false);
        $muaf = $g['muaf'] || $kiraya;
        $kira = null;
        if ($g['kira'] !== null) {
            $kira = self::kira($g['kira'] + ['muaf' => $muaf], $table[$hy]);
        }
        $amort = null;
        if ($g['amort'] !== null) {
            $amort = self::amortisman($g['amort'] + ['muaf' => $muaf], $table[$g['amort']['yil']], $hy);
        }
        $cari = null;
        if ($g['cari'] !== null) {
            $cari = self::cari($g['cari'], $oran, $muaf, $kiraya);
        }
        $vergiYilda = $amort !== null && !$amort['maliyeteEkle'] && $amort['edinimYili'] === $hy;
        $ozet = [
            'kira' => ['gider' => $kira['gider'] ?? 0.0, 'kkeg' => $kira['kkeg'] ?? 0.0],
            'vergi' => ['gider' => $vergiYilda ? $amort['vergiGider'] : 0.0, 'kkeg' => $vergiYilda ? $amort['vergiKkeg'] : 0.0],
            'amort' => ['gider' => $amort['hesap']['gider'] ?? 0.0, 'kkeg' => $amort['hesap']['kkeg'] ?? 0.0],
            'cari' => ['gider' => $cari['gider'] ?? 0.0, 'kkeg' => $cari['kkeg'] ?? 0.0],
        ];
        $ozet['toplam'] = [
            'gider' => array_sum(array_column($ozet, 'gider')),
            'kkeg' => array_sum(array_column($ozet, 'kkeg')),
        ];
        return ['yil' => $hy, 'muaf' => $muaf, 'kiraya' => $kiraya, 'kira' => $kira, 'amort' => $amort, 'cari' => $cari, 'ozet' => $ozet,
            'notlar' => self::notlar($g, $muaf, $kiraya, $kira, $amort, $cari)];
    }

    /** Sonuç notları (bölüm sonuçlarından; formül ve yedek hesap ortak). */
    private static function notlar(array $g, bool $muaf, bool $kiraya, ?array $kira, ?array $amort, ?array $cari): array
    {
        $hy = $g['yil'];
        $T = static fn (float $n): string => Num::tl($n) . ' TL';
        $notlar = [];
        if ($muaf) {
            $notlar[] = 'Faaliyeti binek otomobil kiralama veya işletme olan işletmenin bu amaçla kullandığı araç seçildi: kira, ÖTV ve KDV, amortisman ve cari gider kısıtlamaları ile kıst amortisman uygulanmadı.';
        }
        if ($kira !== null && $kira['asan'] > 0) {
            $notlar[] = $g['kira']['kdvIstisna']
                ? 'KDV indirimi yapılamadığı için kira sınırı KDV dahil bedele uygulandı; sınırı aşan ' . $T($kira['asan']) . ' kanunen kabul edilmeyen giderdir.'
                : 'Kira sınırını aşan ' . $T($kira['asan']) . ' ile buna ait ' . $T($kira['kdvKkeg']) . ' KDV kanunen kabul edilmeyen gidere eklendi; bu KDV indirim konusu yapılamaz.';
        }
        if ($amort !== null) {
            $ey = $g['amort']['yil'];
            if (!$muaf && $amort['sinirEsas'] < $amort['esas']) {
                $notlar[] = 'Amortismana esas tutar ' . $T($amort['esas']) . ', ' . $ey . ' yılı sınırı ' . $T($amort['sinirTutar'])
                    . ': her yıl ayrılan amortismanın sınıra isabet eden kısmı gider yazılır, kalanı kanunen kabul edilmeyen giderdir.';
            }
            if ($amort['vergiKkeg'] > 0) {
                $notlar[] = 'ÖTV ve KDV toplamı ' . $T($amort['vergiTop']) . ' ' . $ey . ' yılı sınırını (' . $T($amort['otvkdvSinir']) . ') aştı; aşan '
                    . $T($amort['vergiKkeg']) . ' kanunen kabul edilmeyen giderdir.';
            }
            if (!$amort['maliyeteEkle'] && $amort['vergiTop'] > 0 && $ey !== $hy) {
                $notlar[] = 'ÖTV ve KDV gideri edinim yılı olan ' . $ey . ' hesap döneminde dikkate alınır; ' . $hy . ' özetine eklenmedi.';
            }
            $son = $amort['rows'][count($amort['rows']) - 1]['yil'];
            if ($amort['hesap'] === null) {
                $notlar[] = $hy < $ey
                    ? 'Araç ' . $ey . ' yılında edinildiği için ' . $hy . ' hesap döneminde amortisman yok.'
                    : 'Amortisman ' . $son . ' yılında tamamlandı; ' . $hy . ' hesap döneminde amortisman yok.';
            }
            if ($amort['kistAy'] < 12 && count($amort['rows']) > 1) {
                $notlar[] = 'Kıst amortisman: ' . $ey . ' yılında ' . $amort['kistAy'] . '/12 ay ayrıldı; ayrılamayan kısım faydalı ömrün son yılı olan ' . $son . ' yılında gider yazılır.';
            }
        }
        if ($cari !== null && $cari['satirlar']['mtv']['tutar'] > 0) {
            $notlar[] = $kiraya
                ? 'Araç kiralama işletmesinin kiraya verdiği araç seçildi: motorlu taşıtlar vergisi gider yazıldı (197 sayılı Kanun md. 14).'
                : ($muaf
                    ? 'Kısıtlama uygulanmayan faaliyette de motorlu taşıtlar vergisi gider yazılamaz; tamamı kanunen kabul edilmeyen giderdir. Yalnız araç kiralama işletmesinin kiraya verdiği araçların vergisi gider yazılır.'
                    : 'Motorlu taşıtlar vergisi binek otomobillerde gider yazılamaz; tamamı kanunen kabul edilmeyen giderdir.');
        }
        return $notlar;
    }

    /**
     * Yayındaki formülle hesap; formül yoksa/bozuksa ya da girdi kodun beklediği biçimde değilse (tabloda olmayan yıl, sonlu olmayan sayı)
     * null (yedek hesap). Kuruş amortisman tutarları koddaki gibi tam liraysa int, değilse float döner (kuruş tam sayısı ÷ 100).
     */
    private static function formul(array $g, array $table, float $oran): ?array
    {
        $hy = $g['yil'];
        $kiraya = (bool) ($g['kiraya'] ?? false);
        $muaf = $g['muaf'] || $kiraya;
        $k = $g['kira'];
        $a = $g['amort'];
        $cg = $g['cari'];
        if (($k !== null && !isset($table[$hy]['kira'])) || ($a !== null && (!isset($table[$a['yil']]['amort']) || $a['omur'] < 1))) {
            return null;
        }
        $s = $a !== null ? $table[$a['yil']] : null;
        $cariListe = [];
        foreach ($cg === null ? [] : array_keys(self::CARI) as $key) {
            $cariListe[] = ['kalem' => $key, 'tutar' => (float) ($cg[$key] ?? 0.0)];
        }
        $girdi = ['hesap_yili' => (float) $hy, 'muaf' => $g['muaf'] ? 1.0 : 0.0, 'kiraya' => $kiraya ? 1.0 : 0.0,
            'kira_var' => $k === null ? 0.0 : 1.0, 'kira_gunluk' => ($k['tur'] ?? '') === 'gunluk' ? 1.0 : 0.0, 'kira_tutari' => (float) ($k['tutar'] ?? 0.0),
            'kira_ay_sayisi' => (float) ($k['ay'] ?? 0), 'kira_gun' => (float) ($k['gun'] ?? 0), 'kira_ay_gunu' => (float) ($k['ayGun'] ?? 0),
            'kira_kdv' => (float) ($k['kdv'] ?? 0.0), 'kdv_istisna' => !empty($k['kdvIstisna']) ? 1.0 : 0.0, 'kira_siniri' => $k !== null ? (float) $table[$hy]['kira'] : 0.0,
            'amort_var' => $a === null ? 0.0 : 1.0, 'edinim_yili' => (float) ($a['yil'] ?? 0), 'edinim_ayi' => (float) ($a['ay'] ?? 0),
            'maliyet' => (float) ($a['maliyet'] ?? 0.0), 'otv' => (float) ($a['otv'] ?? 0.0), 'kdv' => (float) ($a['kdv'] ?? 0.0),
            'vergi_maliyete' => ($a['vergi'] ?? 'maliyet') === 'maliyet' ? 1.0 : 0.0, 'ikinci_el' => !empty($a['ikinciEl']) ? 1.0 : 0.0,
            'omur' => (float) ($a['omur'] ?? 0), 'yontem' => ($a['yontem'] ?? 'normal') === 'azalan' ? 'azalan' : 'normal',
            'otvkdv_siniri' => (float) ($s['otvkdv'] ?? 0.0), 'amort_siniri' => (float) ($s['amort'] ?? 0.0), 'amort_vergili_siniri' => (float) ($s['amortVergili'] ?? 0.0),
            'cari_var' => $cg === null ? 0.0 : 1.0, 'cari_giderler' => $cariListe, 'gider_orani' => $oran];
        foreach ([...array_values($girdi), ...array_column($cariListe, 'tutar')] as $v) {
            if (is_float($v) && !is_finite($v)) {
                return null; // formül girdisi yalnız sonlu sayı alır; kod aynı girdiyle çalışır
            }
        }
        $c = Arac::calistir('binekoto', $girdi);
        if ($c === null) {
            return null;
        }
        $sayi = ['kiraSinirGunluk', 'kiraToplam', 'kiraSinir', 'kiraGider', 'kiraAsan', 'kiraIndKdv', 'kiraKdvKkeg', 'kiraKkeg', 'vergiTop', 'esas', 'sinirTutar',
            'sinirEsas', 'kistAy', 'amortOran', 'toplamAmortisman', 'toplamGider', 'toplamKkeg', 'vergiGider', 'vergiKkeg', 'cariTutar', 'cariGider', 'cariKkeg',
            'ozetVergiGider', 'ozetVergiKkeg', 'toplamOzetGider', 'toplamOzetKkeg'];
        $ok = is_bool($c['vergili'] ?? null) && ($c['amortRows'] ?? null) instanceof Plan && ($c['cariRows'] ?? null) instanceof Plan;
        foreach ($sayi as $x) {
            $ok = $ok && is_float($c[$x] ?? null);
        }
        // Kuruş tam sayısı ÷ 100: koddaki int / 100 tam bölünürse int kalır
        $kurus = static fn (float $v): int|float => floor($v) === $v ? (int) $v : $v;
        $kira = null;
        $amort = null;
        $cari = null;
        if ($ok && $k !== null) {
            $kira = ['tur' => $k['tur'], 'adet' => $k['tur'] === 'gunluk' ? $k['gun'] : $k['ay'], 'aylikSinir' => $table[$hy]['kira'],
                'sinirGunluk' => $c['kiraSinirGunluk'], 'ayGun' => $k['ayGun'], 'toplam' => $c['kiraToplam'], 'sinir' => $c['kiraSinir'],
                'gider' => $c['kiraGider'], 'asan' => $c['kiraAsan'], 'indKdv' => $c['kiraIndKdv'], 'kdvKkeg' => $c['kiraKdvKkeg'], 'kkeg' => $c['kiraKkeg']];
        }
        if ($ok && $a !== null) {
            $rows = [];
            $hesap = null;
            $ok = count($c['amortRows']->satirlar) === $a['omur'];
            foreach ($ok ? $c['amortRows']->satirlar : [] as $r) {
                $ok = $ok && is_float($r['yil'] ?? null) && is_float($r['amortisman'] ?? null) && is_float($r['gider'] ?? null) && is_float($r['kkeg'] ?? null);
                if (!$ok) {
                    break;
                }
                $row = ['yil' => (int) $r['yil'], 'amortisman' => $kurus($r['amortisman']), 'gider' => $kurus($r['gider']), 'kkeg' => $kurus($r['kkeg'])];
                $rows[] = $row;
                if ($row['yil'] === $hy) {
                    $hesap = $row;
                }
            }
            $maliyeteEkle = $a['vergi'] === 'maliyet';
            $amort = [
                'edinimYili' => $a['yil'], 'vergiTop' => $c['vergiTop'], 'maliyeteEkle' => $maliyeteEkle, 'esas' => $c['esas'], 'sinirTutar' => $c['sinirTutar'],
                'vergili' => $c['vergili'], 'sinirEsas' => $c['sinirEsas'], 'kistAy' => (int) $c['kistAy'],
                // Koddaki 1 / ömür (int / int) ömür 1'de int kalır: oran türü aynen korunur
                'oran' => $a['yontem'] !== 'azalan' && $a['omur'] === 1 ? (int) $c['amortOran'] : $c['amortOran'],
                'rows' => $rows, 'toplamAmortisman' => $kurus($c['toplamAmortisman']), 'toplamGider' => $kurus($c['toplamGider']), 'toplamKkeg' => $kurus($c['toplamKkeg']),
                'hesap' => $hesap, 'otvkdvSinir' => $s['otvkdv'], 'vergiGider' => $c['vergiGider'], 'vergiKkeg' => $c['vergiKkeg'],
            ];
        }
        if ($ok && $cg !== null) {
            $satirlar = [];
            $ok = count($c['cariRows']->satirlar) === count($cariListe);
            foreach ($ok ? array_keys(self::CARI) : [] as $i => $key) {
                $r = $c['cariRows']->satirlar[$i];
                $ok = $ok && is_float($r['gider'] ?? null) && is_float($r['kkeg'] ?? null);
                $satirlar[$key] = ['tutar' => $cg[$key] ?? 0.0, 'gider' => $r['gider'] ?? null, 'kkeg' => $r['kkeg'] ?? null];
            }
            $cari = ['satirlar' => $satirlar, 'tutar' => $c['cariTutar'], 'gider' => $c['cariGider'], 'kkeg' => $c['cariKkeg']];
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'binekoto']);
            return null;
        }
        $ozet = [
            'kira' => ['gider' => $kira['gider'] ?? 0.0, 'kkeg' => $kira['kkeg'] ?? 0.0],
            'vergi' => ['gider' => $c['ozetVergiGider'], 'kkeg' => $c['ozetVergiKkeg']],
            'amort' => ['gider' => $amort['hesap']['gider'] ?? 0.0, 'kkeg' => $amort['hesap']['kkeg'] ?? 0.0],
            'cari' => ['gider' => $cari['gider'] ?? 0.0, 'kkeg' => $cari['kkeg'] ?? 0.0],
            'toplam' => ['gider' => $c['toplamOzetGider'], 'kkeg' => $c['toplamOzetKkeg']],
        ];
        return ['yil' => $hy, 'muaf' => $muaf, 'kiraya' => $kiraya, 'kira' => $kira, 'amort' => $amort, 'cari' => $cari, 'ozet' => $ozet,
            'notlar' => self::notlar($g, $muaf, $kiraya, $kira, $amort, $cari)];
    }

    /**
     * Tarih alanını desteklemeyen tarayıcının ya da elle yazılmış bağlantının "GG.AA.YYYY" değerini "YYYY-AA-GG"ye çevirir
     * (tool.php alanı bu biçimle basar; böylece tarayıcının tarih alanı ve betik aynı değeri okur). Diğer değerler olduğu gibi döner.
     */
    public static function isoTarih(string $s): string
    {
        $s = trim($s);
        return preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $s, $t) ? sprintf('%04d-%02d-%02d', (int) $t[3], (int) $t[2], (int) $t[1]) : $s;
    }

    /** 1–4 haneli tam sayı, aksi halde null (JS: tam()). */
    public static function tamSayi(string $s): ?int
    {
        return preg_match('/^\d{1,4}$/', $s) ? (int) $s : null;
    }

    /**
     * Form girdilerini doğrular ve hesaplar (tool.php; görünüm betiğiyle aynı sıra ve metinler).
     * @param array<string, string> $in
     * @param array<int, array> $table
     * @return array{sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function form(array $in, array $table, float $oran): array
    {
        $hata = static fn (string $m, array $alan): array => ['sonuc' => null, 'hata' => $m, 'hataAlan' => $alan];
        $n = [];
        foreach (self::PARA as $k) {
            $n[$k] = Num::parse($in[$k] ?? '');
        }
        $bad = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
        if ($bad) {
            return $hata('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', $bad);
        }
        $neg = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x < 0));
        if ($neg) {
            return $hata('Tutarlar negatif olamaz.', $neg);
        }
        $big = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x > 1e13));
        if ($big) {
            return $hata('Tutar en fazla 10.000.000.000.000 TL olabilir.', $big);
        }
        $yil = self::tamSayi((string) ($in['yil'] ?? '')) ?? 0;
        if (!in_array($yil, self::yillar($table), true)) {
            return $hata('Hesap dönemini listeden seçin.', ['yil']);
        }
        $g = ['yil' => $yil, 'muaf' => ($in['muaf'] ?? '') === '1', 'kiraya' => ($in['kiraya'] ?? '') === '1', 'kira' => null, 'amort' => null, 'cari' => null];

        if ($n['kira'] !== null) {
            if (!isset($table[$yil])) {
                $ys = array_keys($table);
                return $hata($yil . ' yılı kira sınırı sınır tablosunda yok; kira bölümü yalnız ' . min($ys) . '–' . max($ys) . ' hesap dönemlerinde hesaplanır. Kira bedelini boş bırakın ya da bu yıllardan birini seçin.', ['kira', 'yil']);
            }
            $kdv = Num::parse($in['kdv_orani'] ?? '');
            if ($kdv === null || is_nan($kdv) || $kdv < 0 || $kdv > 100) {
                return $hata('KDV oranını 0 ile 100 arasında girin (ör. 20).', ['kdv_orani']);
            }
            $tur = ($in['kira_tur'] ?? '') === 'gunluk' ? 'gunluk' : 'aylik';
            $ay = 0;
            $gun = 0;
            $kiraAy = 1;
            if ($tur === 'aylik') {
                $ay = self::tamSayi($in['ay_sayisi'] ?? '') ?? 0;
                if ($ay < 1 || $ay > 12) {
                    return $hata('Kira ödenen ay sayısı 1 ile 12 arasında bir tam sayı olmalıdır.', ['ay_sayisi']);
                }
            } else {
                $gun = self::tamSayi($in['gun'] ?? '') ?? 0;
                if ($gun < 1 || $gun > 366) {
                    return $hata('Kiralama gün sayısı 1 ile 366 arasında bir tam sayı olmalıdır.', ['gun']);
                }
                $kiraAy = self::tamSayi($in['kira_ay'] ?? '') ?? 0;
                if ($kiraAy < 1 || $kiraAy > 12) {
                    return $hata('Kiralamanın yapıldığı ayı seçin.', ['kira_ay']);
                }
            }
            $g['kira'] = ['tur' => $tur, 'tutar' => $n['kira'], 'ay' => $ay, 'gun' => $gun, 'ayGun' => self::ayGun($yil, $kiraAy),
                'kdv' => $kdv, 'kdvIstisna' => ($in['kdv_istisna'] ?? '') === '1'];
        }

        if ($n['maliyet'] !== null || $n['otv'] !== null || $n['kdv'] !== null) {
            if ($n['maliyet'] === null || $n['maliyet'] <= 0) {
                return $hata('ÖTV ve KDV hariç maliyet bedelini girin (0\'dan büyük olmalı).', ['maliyet']);
            }
            $e = self::isoTarih((string) ($in['edinim'] ?? ''));
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $e, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return $hata('Edinim tarihini GG.AA.YYYY biçiminde girin.', ['edinim']);
            }
            $ey = (int) $m[1];
            if (!isset($table[$ey])) {
                $ys = array_keys($table);
                return $hata($ey . ' yılında edinilen araçlar için sınır tablosunda değer yok; tablodaki yıllar: ' . min($ys) . '–' . max($ys) . '.', ['edinim']);
            }
            $omur = self::tamSayi($in['omur'] ?? '') ?? 0;
            if ($omur < 1 || $omur > 50) {
                return $hata('Faydalı ömür 1 ile 50 yıl arasında bir tam sayı olmalıdır.', ['omur']);
            }
            $g['amort'] = ['yil' => $ey, 'ay' => (int) $m[2], 'maliyet' => $n['maliyet'], 'otv' => $n['otv'] ?? 0.0, 'kdv' => $n['kdv'] ?? 0.0,
                'vergi' => ($in['vergi'] ?? '') === 'gider' ? 'gider' : 'maliyet', 'ikinciEl' => ($in['ikinci_el'] ?? '') === '1',
                'omur' => $omur, 'yontem' => ($in['yontem'] ?? '') === 'azalan' ? 'azalan' : 'normal'];
        }

        $cariVar = false;
        $c = [];
        foreach (array_keys(self::CARI) as $k) {
            $c[$k] = $n[$k] ?? 0.0;
            $cariVar = $cariVar || $n[$k] !== null;
        }
        if ($cariVar) {
            $g['cari'] = $c;
        }
        if ($g['kira'] === null && $g['amort'] === null && $g['cari'] === null) {
            return ['sonuc' => null, 'hata' => null, 'hataAlan' => []];
        }
        try {
            return ['sonuc' => self::hesapla($g, $table, $oran), 'hata' => null, 'hataAlan' => []];
        } catch (\InvalidArgumentException $e) {
            // Yayındaki formülün doğrulaması (yönetici kuralı; kodda doğrulama yok); alan varsa o işaretlenir
            return $hata($e->getMessage(), $e instanceof \App\Core\Formul\DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : []);
        }
    }
}
