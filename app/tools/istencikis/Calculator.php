<?php
declare(strict_types=1);

namespace App\Tools\Istencikis;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Ihbar\Calculator as Ihbar;
use App\Tools\Kidem\Calculator as Kidem;
use App\Tools\Maas\Bordro;

/**
 * İşten çıkışta ödenecekler: kıdem + ihbar + kullanılmamış izin ücreti + çıkış ayının kıst (son) ücreti.
 *
 *   Kıdem, hizmet süresi, ihbar süresi ve çıkış nedenleri kıdem/ihbar araçlarının motorlarından (Kidem\Calculator, Ihbar\Calculator).
 *   Ücret niteliğindeki kalemler (kıst ücret + diğer ödemeler + izin + ihbar) TEK çıkış ayı bordrosunda:
 *     SGK matrahı = min(kıst ücret + izin, günlük PEK üst sınırı × çalışılan gün)   (5510 md. 82 günlük esaslı; ihbar SGK'ya tabi değil)
 *     GV = tarife(kümülatif + matrah) − tarife(kümülatif) − çıkış ayının asgari ücret GV istisnası (Bordro::asgariIstisna; vergiyi aşamaz)
 *     DV = ücret kalemleri × binde 7,59 − asgari ücret DV istisnası
 *   Kümülatif girilmezse önceki aylar aynı çıplak ücretle varsayılır: (ücret − SGK − işsizlik) × (çıkış ayı − 1).
 * Yayındaki formül (formul.json) varsa hesap onunla; yoksa aşağıdaki kod (yedek). JS: assets/js/tools/istencikis.js (yalnız formül).
 */
final class Calculator
{
    public const ALANLAR = ['giris', 'cikis', 'brut', 'ekler', 'neden', 'izin', 'gun', 'sonek', 'kum', 'tavan'];

    private const CIKTILAR = ['hizmetYil', 'hizmetAy', 'hizmetGun', 'kidemHak', 'kidemTavan', 'kidemEsas', 'kidemBrut', 'kidemDamga', 'kidemNet',
        'ihbarHafta', 'ihbarBrut', 'izinBrut', 'ayGun', 'sonMaas', 'sgkUstSinir', 'sgkMatrah', 'sgkIsci', 'issizlikIsci', 'ucretBrut', 'gvMatrah',
        'kumulatif', 'hesaplananGv', 'gvIstisna', 'gv', 'hesaplananDv', 'dvIstisna', 'dv', 'ucretNet', 'toplamBrut', 'toplamNet'];

    public static function tarihGecerli(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && (int) $m[1] >= 1900 && (int) $m[1] <= 2200;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, string $bugun): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : '';
        $in = [];
        foreach (self::ALANLAR as $k) {
            $in[$k] = $s($k);
        }
        if ($in['brut'] === '') {
            // Boş form: görünür varsayılanlar (bugün, işverenin bildirimsiz feshi). Hesap istendiğinde boş alan varsayılana dönmez, hata verir.
            $in['cikis'] = $in['cikis'] !== '' ? $in['cikis'] : $bugun;
            $in['neden'] = $in['neden'] !== '' ? $in['neden'] : 'isveren';
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            $n = [];
            foreach (['brut', 'ekler', 'izin', 'gun', 'sonek', 'kum', 'tavan'] as $k) {
                $n[$k] = Num::parse($in[$k]);
            }
            $bozuk = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
            if ($bozuk) {
                throw new DogrulamaHatasi('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).', implode(',', $bozuk));
            }
            $bozukT = array_keys(array_filter(['giris' => !self::tarihGecerli($in['giris']), 'cikis' => !self::tarihGecerli($in['cikis'])]));
            if ($bozukT) {
                throw new DogrulamaHatasi('Giriş ve çıkış tarihlerini seçin.', implode(',', $bozukT));
            }
            $sonuc = self::hesapla(['giris' => $in['giris'], 'cikis' => $in['cikis'], 'neden' => $in['neden'], 'brut' => (float) $n['brut'],
                'ekler' => $n['ekler'] ?? 0.0, 'izin' => $n['izin'] ?? 0.0, 'gun' => $n['gun'], 'sonek' => $n['sonek'] ?? 0.0, 'kum' => $n['kum'], 'tavan' => $n['tavan']]);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : ['brut'];
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    private static function sn(float $x): float
    {
        return is_finite($x) ? $x : -1e6;
    }

    /**
     * @param array{giris: string, cikis: string, neden: string, brut: float, ekler: float, izin: float, gun: ?float, sonek: float, kum: ?float, tavan: ?float} $g
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $g): array
    {
        if (!isset(Kidem::NEDENLER[$g['neden']])) {
            throw new DogrulamaHatasi('Geçerli bir çıkış nedeni seçin.', 'neden');
        }
        $f = Arac::calistir('istencikis', self::formulGirdisi($g));
        if ($f !== null && array_reduce(self::CIKTILAR, static fn (bool $c, string $k): bool => $c && is_float($f[$k] ?? null), true)) {
            $r = [];
            foreach (self::CIKTILAR as $k) {
                $r[$k] = $f[$k];
            }
            return $r;
        }
        return self::kod($g);
    }

    /** Calculator girdisi → formül girdisi (testler de kullanır). Çıkış nedeni önceden doğrulanmış olmalı. */
    public static function formulGirdisi(array $g): array
    {
        [, $kidemHak, $ihbarHak] = Kidem::NEDENLER[$g['neden']];
        $tz = new \DateTimeZone('Europe/Istanbul');
        return ['giris' => $g['giris'], 'cikis' => $g['cikis'], 'neden_kidem_hakki' => $kidemHak ? 1.0 : 0.0, 'neden_ihbar_hakki' => $ihbarHak ? 1.0 : 0.0,
            'brut_ucret' => self::sn($g['brut']), 'ekler' => self::sn($g['ekler']), 'izin_gun' => self::sn($g['izin']),
            'calisilan_var' => $g['gun'] === null ? 0.0 : 1.0, 'calisilan_gun' => $g['gun'] === null ? 0.0 : self::sn($g['gun']), 'son_ek' => self::sn($g['sonek']),
            'kum_var' => $g['kum'] === null ? 0.0 : 1.0, 'kumulatif_matrah' => $g['kum'] === null ? 0.0 : self::sn($g['kum']),
            'tavan_elle_var' => $g['tavan'] === null ? 0.0 : 1.0, 'tavan_elle' => $g['tavan'] === null ? 0.0 : self::sn($g['tavan']),
            'cikis_tavani' => $g['tavan'] === null ? Tax::severanceCeiling(new \DateTimeImmutable($g['cikis'], $tz)) : 0.0];
    }

    /** Koddaki (yedek) hesap: kıdem/ihbar/bordro motorlarıyla; formul.json ile aynı sıra ve mesaj. */
    private static function kod(array $g): array
    {
        $x = self::formulGirdisi($g);
        $brut = $x['brut_ucret'];
        $ekler = $x['ekler'];
        $izin = $x['izin_gun'];
        if (!($brut > 0 && $brut <= 1e9)) {
            throw new DogrulamaHatasi('Aylık brüt ücreti girin (0\'dan büyük olmalı).', 'brut');
        }
        if (!($ekler >= 0 && $ekler <= 1e9)) {
            throw new DogrulamaHatasi('Düzenli ek ödemeler 0 veya pozitif olmalıdır.', 'ekler');
        }
        if (!($izin >= 0 && $izin <= 365)) {
            throw new DogrulamaHatasi('Kullanılmamış izin günü 0 ile 365 arasında olmalıdır.', 'izin');
        }
        $gun = $x['calisilan_gun'];
        if ($g['gun'] !== null && !($gun >= 0 && $gun <= 30 && floor($gun) === $gun)) {
            throw new DogrulamaHatasi('Çıkış ayında çalışılan gün 0 ile 30 arasında tam sayı olmalıdır.', 'gun');
        }
        if (!($x['son_ek'] >= 0 && $x['son_ek'] <= 1e9)) {
            throw new DogrulamaHatasi('Çıkış ayındaki diğer ücret ödemeleri 0 veya pozitif olmalıdır.', 'sonek');
        }
        if ($g['kum'] !== null && !($x['kumulatif_matrah'] >= 0 && $x['kumulatif_matrah'] <= 1e11)) {
            throw new DogrulamaHatasi('Kümülatif gelir vergisi matrahı 0 veya pozitif olmalıdır.', 'kum');
        }
        if ($g['tavan'] !== null && !($x['tavan_elle'] > 0 && $x['tavan_elle'] <= 1e9)) {
            throw new DogrulamaHatasi('Kıdem tavanı 0\'dan büyük olmalıdır.', 'tavan');
        }
        $tz = new \DateTimeZone('Europe/Istanbul');
        $giris = new \DateTimeImmutable($g['giris'], $tz);
        $cikis = new \DateTimeImmutable($g['cikis'], $tz);
        if ($cikis < $giris) {
            throw new DogrulamaHatasi('Çıkış tarihi giriş tarihinden önce olamaz.', 'giris,cikis');
        }
        // Kıdem: kıdem aracının motoru (ek kalemsiz)
        $k = Kidem::hesapla(['giris' => $giris, 'cikis' => $cikis, 'brut' => $brut, 'ekler' => $ekler, 'neden' => $g['neden'],
            'tavan' => $g['tavan'] === null ? null : $x['tavan_elle']]);
        $sure = $k['sure'];
        $hafta = Ihbar::hafta($sure);
        $ihbarBrut = $x['neden_ihbar_hakki'] === 1.0 ? Num::round2(($brut + $ekler) / 30 * $hafta * 7) : 0.0;
        $izinBrut = Num::round2($brut / 30 * $izin);
        // Çıkış ayında çalışılan gün (girilmediyse; ay 30 gün kabul)
        $ay = (int) $cikis->format('n');
        $ayniAy = $giris->format('Y-m') === $cikis->format('Y-m');
        $aySonu = $cikis->format('j') === $cikis->format('t');
        $varsayilan = $aySonu && (!$ayniAy || $giris->format('j') === '1') ? 30.0
            : (float) min(30, (int) $cikis->format('j') - ($ayniAy ? (int) $giris->format('j') - 1 : 0));
        $ayGun = $g['gun'] === null ? $varsayilan : $gun;
        $p = Bordro::params();
        $sonMaas = Num::round2(Num::round2($brut / 30 * $ayGun) + $x['son_ek']);
        $ustSinir = Num::round2($p['asgari'] * Tax::float('sgk_tavan_katsayi') / 30 * $ayGun);
        $sgkMatrah = min($sonMaas + $izinBrut, $ustSinir);
        $sgk = Num::round2($sgkMatrah * $p['sgkIsci'] / 100);
        $iss = Num::round2($sgkMatrah * $p['issizlikIsci'] / 100);
        $ucretBrut = Num::round2($sonMaas + $izinBrut + $ihbarBrut);
        $gvMatrah = Num::round2($ucretBrut - $sgk - $iss);
        $aylikTam = min($brut, $p['asgari'] * Tax::float('sgk_tavan_katsayi'));
        $kum = $g['kum'] !== null ? $x['kumulatif_matrah']
            : ($brut - Num::round2($aylikTam * $p['sgkIsci'] / 100) - Num::round2($aylikTam * $p['issizlikIsci'] / 100)) * ($ay - 1);
        $hesGv = Num::round2(Tax::incomeTaxCumulative($kum, max(0.0, $gvMatrah), 'ucret'));
        $ist = Bordro::asgariIstisna($ay, $p);
        $gvIst = min($hesGv, $ist['gv']);
        $gv = Num::round2($hesGv - $gvIst);
        $hesDv = Num::round2($ucretBrut * $p['damgaBinde'] / 1000);
        $dvIst = min($hesDv, $ist['dv']);
        $dv = Num::round2($hesDv - $dvIst);
        $ucretNet = Num::round2($ucretBrut - $sgk - $iss - $gv - $dv);
        return ['hizmetYil' => (float) $sure['yil'], 'hizmetAy' => (float) $sure['ay'], 'hizmetGun' => (float) $sure['gun'], 'kidemHak' => $k['hak'] ? 1.0 : 0.0,
            'kidemTavan' => $k['tavan'], 'kidemEsas' => $k['esas'], 'kidemBrut' => $k['kidemBrut'], 'kidemDamga' => $k['kidemDamga'], 'kidemNet' => $k['kidemNet'],
            'ihbarHafta' => (float) $hafta, 'ihbarBrut' => $ihbarBrut, 'izinBrut' => $izinBrut, 'ayGun' => $ayGun, 'sonMaas' => $sonMaas, 'sgkUstSinir' => $ustSinir,
            'sgkMatrah' => $sgkMatrah, 'sgkIsci' => $sgk, 'issizlikIsci' => $iss, 'ucretBrut' => $ucretBrut, 'gvMatrah' => $gvMatrah, 'kumulatif' => $kum,
            'hesaplananGv' => $hesGv, 'gvIstisna' => $gvIst, 'gv' => $gv, 'hesaplananDv' => $hesDv, 'dvIstisna' => $dvIst, 'dv' => $dv, 'ucretNet' => $ucretNet,
            'toplamBrut' => Num::round2($ucretBrut + $k['kidemBrut']), 'toplamNet' => Num::round2($ucretNet + $k['kidemNet'])];
    }
}
