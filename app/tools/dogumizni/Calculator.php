<?php
declare(strict_types=1);

namespace App\Tools\Dogumizni;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Ihbar\Calculator as Ihbar;
use App\Tools\Raporparasi\RaporParasi;

/**
 * Doğum (analık) izni planı ve ödenekler — 4857 md. 74, ek md. 2; 5510 md. 17–18 (7578 s.K., RG 01.05.2026/33240); 4447 ek md. 5.
 *
 *   Doğum öncesi süre P = 8 hafta (çoğulda 10); izin başlangıcı = tahmini doğum − P (doktor onayıyla en geç doğumdan 2 hafta önce).
 *   Doğumdan önce kullanılan gün U = başlangıç → doğum (en az 0); doğum sonrasına aktarılan = max(0, P − U).
 *   Doğum sonrası = 16 hafta + aktarılan (doğum günü 1. gün); bitiş = doğum + sonrası − 1; işe dönüş = bitiş + 1.
 *   Geç doğumda doğum öncesi süre uzar, doğum sonrası kısalmaz.
 *   Yarım çalışma: 1./2./3.+ doğumda 60/120/180 gün, çoğulda +30, engelli çocukta 360 gün. Ücretsiz izin: işe dönüşten 6 aya kadar.
 *   Analık ödeneği: rapor parası motoru (App\Tools\Raporparasi\RaporParasi, analık türü) — tek motor.
 *   Yarım çalışma ödeneği = (yarım çalışma günü / 2) × günlük brüt asgari ücret − damga vergisi.
 * Yayındaki formül (formul.json) varsa hesap onunla; yoksa aşağıdaki kod (yedek). JS: assets/js/tools/dogumizni.js (yalnız formül).
 */
final class Calculator
{
    public const ALANLAR = ['tahmini', 'gercek', 'cogul', 'baslama', 'sira', 'engelli', 'pek', 'prim'];

    private const TARIHLER = ['planliBaslama', 'dogum', 'izinBaslangic', 'izinBitis', 'iseDonus', 'yarimBitis', 'ucretsizBitis'];
    private const SAYILAR = ['oncesiGun', 'kullanilanOncesi', 'aktarilan', 'uzayan', 'sonrasiGun', 'toplamGun', 'yarimGun', 'babalikGun', 'eskiKural',
        'gunlukKazanc', 'odenekHakki', 'gunlukOdenek', 'odenekGun', 'analikOdenegi', 'yarimOdenekGun', 'yarimOdenekBrut', 'yarimOdenekDamga', 'yarimOdenekNet'];

    public static function tarihGecerli(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && (int) $m[1] >= 1900 && (int) $m[1] <= 2200;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $in = [];
        foreach (self::ALANLAR as $k) {
            $in[$k] = $s($k);
        }
        $in['cogul'] = $in['cogul'] === '1' ? '1' : '0';
        $in['sira'] = $in['sira'] !== '' ? $in['sira'] : '1';
        $in['engelli'] = $in['engelli'] === '1' ? '1' : '0';
        if ($in['tahmini'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            $n = ['sira' => Num::parse($in['sira']), 'pek' => Num::parse($in['pek']), 'prim' => Num::parse($in['prim'])];
            $bozuk = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
            if ($bozuk) {
                throw new DogrulamaHatasi('Sayıları yalnızca rakamla girin (ondalık için virgül).', implode(',', $bozuk));
            }
            foreach (['tahmini' => 'Tahmini doğum tarihini seçin.', 'gercek' => 'Gerçekleşen doğum tarihini geçerli bir tarih olarak girin ya da boş bırakın.',
                'baslama' => 'İzne başlama tarihini geçerli bir tarih olarak girin ya da boş bırakın.'] as $k => $m) {
                if (($k === 'tahmini' || $in[$k] !== '') && !self::tarihGecerli($in[$k])) {
                    throw new DogrulamaHatasi($m, $k);
                }
            }
            $sonuc = self::hesapla(['tahmini' => $in['tahmini'], 'gercek' => $in['gercek'] !== '' ? $in['gercek'] : null, 'cogul' => $in['cogul'] === '1',
                'baslama' => $in['baslama'] !== '' ? $in['baslama'] : null, 'sira' => $n['sira'] ?? 1.0, 'engelli' => $in['engelli'] === '1',
                'pek' => $n['pek'], 'prim' => $n['prim'] ?? 0.0]);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : ['pek'];
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    private static function sn(float $x): float
    {
        return is_finite($x) ? $x : -1.0;
    }

    /**
     * @param array{tahmini: string, gercek: ?string, cogul: bool, baslama: ?string, sira: float, engelli: bool, pek: ?float, prim: float} $g
     *        pek null → analık ödeneği hesaplanmaz
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $g): array
    {
        $f = Arac::calistir('dogumizni', self::formulGirdisi($g));
        if ($f !== null && array_reduce(self::TARIHLER, static fn (bool $c, string $k): bool => $c && is_string($f[$k] ?? null), true)
            && array_reduce(self::SAYILAR, static fn (bool $c, string $k): bool => $c && is_float($f[$k] ?? null), true)) {
            $r = [];
            foreach ([...self::TARIHLER, ...self::SAYILAR] as $k) {
                $r[$k] = $f[$k];
            }
            return $r;
        }
        return self::kod($g);
    }

    /** Calculator girdisi → formül girdisi (testler de kullanır). */
    public static function formulGirdisi(array $g): array
    {
        return ['tahmini' => $g['tahmini'], 'gercek_var' => $g['gercek'] === null ? 0.0 : 1.0, 'gercek' => $g['gercek'] ?? $g['tahmini'],
            'cogul' => $g['cogul'] ? 1.0 : 0.0, 'baslama_var' => $g['baslama'] === null ? 0.0 : 1.0, 'baslama' => $g['baslama'] ?? $g['tahmini'],
            'dogum_sirasi' => self::sn($g['sira']), 'engelli' => $g['engelli'] ? 1.0 : 0.0, 'odenek_var' => $g['pek'] === null ? 0.0 : 1.0,
            'pek' => $g['pek'] === null ? 0.0 : self::sn($g['pek']), 'prim_gun' => self::sn($g['prim'])];
    }

    private static function p(string $k, string $d): float
    {
        return (float) str_replace(',', '.', Tax::get($k, $d));
    }

    private static function gun(string $t, int $n): string
    {
        return (new \DateTimeImmutable($t))->modify(($n >= 0 ? '+' : '') . $n . ' days')->format('Y-m-d');
    }

    private static function fark(string $a, string $b): int
    {
        return (int) round(((new \DateTimeImmutable($b . ' UTC'))->getTimestamp() - (new \DateTimeImmutable($a . ' UTC'))->getTimestamp()) / 86400);
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı sıra ve mesaj. */
    private static function kod(array $g): array
    {
        $cogul = $g['cogul'];
        $sira = self::sn($g['sira']);
        $prim = self::sn($g['prim']);
        $odenek = $g['pek'] !== null;
        $pek = $odenek ? self::sn($g['pek']) : 0.0;
        if (!($sira >= 1 && $sira <= 20 && floor($sira) === $sira)) {
            throw new DogrulamaHatasi('Kaçıncı doğum olduğunu seçin.', 'sira');
        }
        if ($g['gercek'] !== null && abs(self::fark($g['tahmini'], $g['gercek'])) > 210) {
            throw new DogrulamaHatasi('Gerçekleşen doğum tarihi tahmini doğum tarihinden en çok 30 hafta farklı olabilir.', 'gercek');
        }
        $oncesi = (self::p('dogumizni_oncesi_hafta', '8') + ($cogul ? self::p('dogumizni_cogul_ek_hafta', '2') : 0.0)) * 7;
        if ($g['baslama'] !== null && !(self::fark($g['baslama'], $g['tahmini']) <= $oncesi)) {
            throw new DogrulamaHatasi('İzne başlama tarihi tahmini doğumdan en çok 8 hafta (çoğul gebelikte 10 hafta) önce olabilir.', 'baslama');
        }
        if ($g['baslama'] !== null && !(self::fark($g['baslama'], $g['tahmini']) >= self::p('dogumizni_calisma_sinir_hafta', '2') * 7)) {
            throw new DogrulamaHatasi('Doktor onayıyla en geç tahmini doğumdan 2 hafta önce izne çıkılır.', 'baslama');
        }
        // Analık ödeneği: rapor parası motoru (doğrulama mesajları ve sırası formülle aynı)
        $rp = RaporParasi::params();
        if ($odenek) {
            if (!($prim >= 1 && $prim <= 360 && floor($prim) === $prim) && $pek > 0 && $pek <= 1e9) {
                throw new DogrulamaHatasi('Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.', 'prim');
            }
            try {
                $o = RaporParasi::hesapla('analik', $pek, $prim >= 1 && $prim <= 360 ? (int) $prim : 0, 0, 0, 'ayakta', $cogul, $rp);
            } catch (\InvalidArgumentException $e) {
                throw new DogrulamaHatasi($e->getMessage(), str_starts_with($e->getMessage(), 'Son 12 ayın') ? 'pek' : 'prim');
            }
            [$gk, $hak, $gunluk, $toplam] = [$o['gk'], $o['hak'], $o['gunlukAyakta'], $o['toplam']];
        } else {
            $alt = $rp['asgari'] / 30;
            $sinirli = min(max(0.0, $alt), $rp['asgari'] * $rp['tavanKatsayi'] / 30);
            $gk = Num::round2($prim < $rp['sinirGun'] && $sinirli > 2 * $alt ? 2 * $alt : $sinirli);
            [$hak, $gunluk, $toplam] = [false, Num::round2($gk * 2 / 3), 0.0];
        }
        $sonrasiTemel = self::p('dogumizni_sonrasi_hafta', '16') * 7;
        $planli = $g['baslama'] ?? self::gun($g['tahmini'], (int) -$oncesi);
        $dogum = $g['gercek'] ?? $g['tahmini'];
        $u = self::fark($planli, $dogum);
        $kullanilan = (float) max(0, $u);
        $aktarilan = max(0.0, $oncesi - $kullanilan);
        $sonrasi = $sonrasiTemel + $aktarilan;
        $bitis = self::gun($dogum, (int) $sonrasi - 1);
        $donus = self::gun($bitis, 1);
        $yt = json_decode(Tax::get('dogumizni_yarim_calisma', '[[1,60],[2,120],[null,180]]'), true);
        $yarim = 0.0;
        foreach (is_array($yt) ? $yt : [] as $r) {
            if ($r[0] === null || $sira <= $r[0]) {
                $yarim = (float) $r[1];
                break;
            }
        }
        $yarim = $g['engelli'] ? self::p('dogumizni_yarim_engelli_gun', '360') : $yarim + ($cogul ? self::p('dogumizni_yarim_cogul_ek_gun', '30') : 0.0);
        $ucretsiz = self::gun(Ihbar::addMonths(new \DateTimeImmutable($donus), (int) self::p('dogumizni_ucretsiz_ay', '6'))->format('Y-m-d'), -1);
        $yGun = $yarim / 2;
        $yBrut = Num::round2($yGun * ($rp['asgari'] / 30));
        $yDamga = Num::round2($yBrut * Tax::float('damga_ucret_binde') / 1000);
        return ['planliBaslama' => $planli, 'dogum' => $dogum, 'izinBaslangic' => $u < 0 ? $dogum : $planli, 'izinBitis' => $bitis, 'iseDonus' => $donus,
            'yarimBitis' => self::gun($donus, (int) $yarim - 1), 'ucretsizBitis' => $ucretsiz,
            'oncesiGun' => $oncesi, 'kullanilanOncesi' => $kullanilan, 'aktarilan' => $aktarilan, 'uzayan' => max(0.0, $kullanilan - $oncesi),
            'sonrasiGun' => $sonrasi, 'toplamGun' => $kullanilan + $sonrasi, 'yarimGun' => $yarim, 'babalikGun' => self::p('dogumizni_babalik_gun', '10'),
            'eskiKural' => $dogum < Tax::get('dogumizni_gecis_tarihi', '2026-05-01') ? 1.0 : 0.0,
            'gunlukKazanc' => $gk, 'odenekHakki' => $hak ? 1.0 : 0.0, 'gunlukOdenek' => $gunluk, 'odenekGun' => (float) ($cogul ? $rp['analikCogul'] : $rp['analikTekil']),
            'analikOdenegi' => $toplam, 'yarimOdenekGun' => $yGun, 'yarimOdenekBrut' => $yBrut, 'yarimOdenekDamga' => $yDamga,
            'yarimOdenekNet' => Num::round2($yBrut - $yDamga)];
    }
}
