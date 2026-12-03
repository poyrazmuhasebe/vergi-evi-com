<?php
declare(strict_types=1);

namespace App\Tools\Raporparasi;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Geçici iş göremezlik ödeneği — rapor parası (5510 s.K. md. 17 ve 18; md. 17/1 7537 s.K. ile 21.12.2024'ten itibaren).
 *
 *   Günlük kazanç (GK) = son 12 aydaki prime esas kazançlar toplamı / prim ödeme gün sayısı
 *       · alt sınır: günlük PEK alt sınırı (brüt asgari ücret / 30); üst sınır: günlük PEK üst sınırı (SGK tavanı / 30) (md. 82)
 *       · son 12 ayda 180 günden az prim bildirilmişse GK, günlük PEK alt sınırının 2 katını geçemez (md. 17/1)
 *       · GK kuruşa yuvarlanır
 *   Günlük ödenek: yatarak tedavide GK × 1/2, ayakta tedavide (ve analıkta) GK × 2/3 (kuruşa yuvarlanır)
 *   Ödenecek gün:
 *       · iş kazası / meslek hastalığı: raporun her günü
 *       · hastalık: son 1 yılda en az 90 gün kısa vadeli prim şartıyla, iş göremezliğin 3. gününden itibaren
 *         (ilk 2 gün raporun başladığı tedavi türünden düşülür, yetmezse diğerinden)
 *       · analık: 90 gün prim şartıyla doğumdan önce 8, sonra 16 hafta (tekil 168 gün; çoğul gebelikte +2 hafta = 182 gün)
 *   Ödenek = günlük yatarak × yatarak gün + günlük ayakta × ayakta gün. Kesinti hesaplanmaz (GVK md. 25/6 istisnası).
 * JS karşılığı: assets/js/tools/raporparasi.js (birebir aynı).
 * Yayındaki formül (app/tools/raporparasi/formul.json; Yönetim → Hesaplama formülleri) varsa doğrulama ve tüm sayılar onunla
 * hesaplanır; yoksa / bozuksa aşağıdaki koddaki hesap (yedek) çalışır. Hak yokluğu gerekçesinin metni koddan üretilir.
 */
final class RaporParasi
{
    public const TURLER = [
        'hastalik' => 'Hastalık',
        'iskazasi' => 'İş kazası veya meslek hastalığı',
        'analik' => 'Analık (doğum)',
    ];

    /** Formül çıktı adları (sayısal). */
    public const CIKTILAR = ['hak', 'sinirKodu', 'ham', 'gk', 'alt', 'ust', 'gunlukYatarak', 'gunlukAyakta', 'raporGun', 'bekleme',
        'yatarakGun', 'ayaktaGun', 'yatarakTutar', 'ayaktaTutar', 'toplam'];

    /** Formül sinirKodu → koddaki 'sinir' değeri. */
    private const SINIR = [0 => null, 1 => 'alt', 2 => 'ust', 3 => '180'];

    /** Formül girdileri (parametreler girdi olarak; sonlu olmayan kazanç −1 → koddakiyle aynı hata). */
    public static function formulGirdisi(string $tur, float $kazanc, int $primGun, int $yatarak, int $ayakta, string $baslangic, bool $cogul, array $p): array
    {
        return [
            'tur' => $tur, 'kazanc' => is_finite($kazanc) ? $kazanc : -1.0, 'prim_gun' => (float) $primGun,
            'yatarak' => (float) $yatarak, 'ayakta' => (float) $ayakta, 'baslangic' => $baslangic, 'cogul' => $cogul ? 1.0 : 0.0,
            'asgari' => (float) $p['asgari'], 'tavan_katsayisi' => (float) $p['tavanKatsayi'], 'prim_sarti' => (float) $p['primSarti'],
            'sinir_gun' => (float) $p['sinirGun'], 'bekleme_gun' => (float) $p['beklemeGun'],
            'analik_tekil_gun' => (float) $p['analikTekil'], 'analik_cogul_gun' => (float) $p['analikCogul'],
        ];
    }

    /** Hak yoksa gerekçe metni (kod ve formül yolu aynı metni üretir). */
    private static function neden(string $tur, int $primGun, array $p): string
    {
        return ($tur === 'analik' ? 'Analık' : 'Hastalık') . ' ödeneği için iş göremezlikten (analıkta doğumdan) önceki 1 yılda en az ' . $p['primSarti']
            . ' gün kısa vadeli sigorta primi bildirilmiş olmalıdır (girilen: ' . $primGun . ' gün).';
    }

    /** @return array{asgari: float, tavanKatsayi: float, primSarti: int, sinirGun: int, beklemeGun: int, analikTekil: int, analikCogul: int} */
    public static function params(): array
    {
        $n = static fn (string $k, string $d): float => (float) str_replace(',', '.', Tax::get($k, $d));
        return [
            'asgari' => Tax::float('asgari_ucret_brut'),
            'tavanKatsayi' => Tax::float('sgk_tavan_katsayi'),
            'primSarti' => (int) $n('raporparasi_prim_sarti', '90'),
            'sinirGun' => (int) $n('raporparasi_sinir_gun', '180'),
            'beklemeGun' => (int) $n('raporparasi_bekleme_gun', '2'),
            'analikTekil' => (int) $n('raporparasi_analik_gun', '168'),
            'analikCogul' => (int) $n('raporparasi_analik_cogul_gun', '182'),
        ];
    }

    /**
     * @param string $tur hastalik | iskazasi | analik
     * @param string $baslangic hastalıkta raporun başladığı tedavi: 'ayakta' | 'yatarak'
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, float $kazanc, int $primGun, int $yatarak, int $ayakta, string $baslangic, bool $cogul, array $p): array
    {
        $f = Arac::sayilar('raporparasi', self::formulGirdisi($tur, $kazanc, $primGun, $yatarak, $ayakta, $baslangic, $cogul, $p), self::CIKTILAR);
        if ($f !== null) {
            $hak = $f['hak'] !== 0.0;
            return [
                'hak' => $hak,
                'neden' => $hak ? null : self::neden($tur, $primGun, $p),
                'ham' => $f['ham'],
                'gk' => $f['gk'],
                'sinir' => self::SINIR[(int) $f['sinirKodu']] ?? null,
                'alt' => $f['alt'],
                'ust' => $f['ust'],
                'gunlukYatarak' => $f['gunlukYatarak'],
                'gunlukAyakta' => $f['gunlukAyakta'],
                'raporGun' => (int) $f['raporGun'],
                'bekleme' => (int) $f['bekleme'],
                'yatarakGun' => (int) $f['yatarakGun'],
                'ayaktaGun' => (int) $f['ayaktaGun'],
                'yatarakTutar' => $f['yatarakTutar'],
                'ayaktaTutar' => $f['ayaktaTutar'],
                'toplam' => $f['toplam'],
            ];
        }
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException('Rapor türünü seçin.');
        }
        if (!is_finite($kazanc) || $kazanc <= 0 || $kazanc > 1e9) {
            throw new \InvalidArgumentException('Son 12 ayın prime esas kazanç toplamını girin (0\'dan büyük olmalı).');
        }
        if ($primGun < 1 || $primGun > 360) {
            throw new \InvalidArgumentException('Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.');
        }
        if ($tur !== 'analik') {
            if ($yatarak < 0 || $ayakta < 0 || $yatarak > 999 || $ayakta > 999) {
                throw new \InvalidArgumentException('Rapor gün sayıları 0 ile 999 arasında tam sayı olmalıdır.');
            }
            if ($yatarak + $ayakta === 0) {
                throw new \InvalidArgumentException('Yatarak ya da ayakta tedavi gün sayısını girin.');
            }
        } else {
            $yatarak = 0;
            $ayakta = $cogul ? $p['analikCogul'] : $p['analikTekil'];
        }

        $alt = $p['asgari'] / 30;
        $ust = $p['asgari'] * $p['tavanKatsayi'] / 30;
        $ham = $kazanc / $primGun;
        $gk = min(max($ham, $alt), $ust);
        $sinir = null;
        if ($ham < $alt) {
            $sinir = 'alt';
        } elseif ($ham > $ust) {
            $sinir = 'ust';
        }
        if ($primGun < $p['sinirGun'] && $gk > 2 * $alt) {
            $gk = 2 * $alt;
            $sinir = '180';
        }
        $gk = Num::round2($gk);

        $hak = true;
        $neden = null;
        if ($tur !== 'iskazasi' && $primGun < $p['primSarti']) {
            $hak = false;
            $neden = ($tur === 'analik' ? 'Analık' : 'Hastalık') . ' ödeneği için iş göremezlikten (analıkta doğumdan) önceki 1 yılda en az ' . $p['primSarti']
                . ' gün kısa vadeli sigorta primi bildirilmiş olmalıdır (girilen: ' . $primGun . ' gün).';
        }
        $yOd = $yatarak;
        $aOd = $ayakta;
        $bekleme = 0;
        if ($tur === 'hastalik') {
            $kalan = $p['beklemeGun'];
            $sira = $baslangic === 'yatarak' ? ['y', 'a'] : ['a', 'y'];
            foreach ($sira as $t) {
                $dus = min($kalan, $t === 'y' ? $yOd : $aOd);
                $t === 'y' ? $yOd -= $dus : $aOd -= $dus;
                $kalan -= $dus;
                $bekleme += $dus;
            }
        }
        $gY = Num::round2($gk / 2);
        $gA = Num::round2($gk * 2 / 3);
        $tY = $hak ? Num::round2($gY * $yOd) : 0.0;
        $tA = $hak ? Num::round2($gA * $aOd) : 0.0;
        return [
            'hak' => $hak,
            'neden' => $neden,
            'ham' => Num::round2($ham),
            'gk' => $gk,
            'sinir' => $sinir,
            'alt' => Num::round2($alt),
            'ust' => Num::round2($ust),
            'gunlukYatarak' => $gY,
            'gunlukAyakta' => $gA,
            'raporGun' => $yatarak + $ayakta,
            'bekleme' => $bekleme,
            'yatarakGun' => $hak ? $yOd : 0,
            'ayaktaGun' => $hak ? $aOd : 0,
            'yatarakTutar' => $tY,
            'ayaktaTutar' => $tA,
            'toplam' => Num::round2($tY + $tA),
        ];
    }
}
