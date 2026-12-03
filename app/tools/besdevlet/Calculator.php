<?php
declare(strict_types=1);

namespace App\Tools\Besdevlet;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Num;
use App\Core\Tax;

/**
 * BES devlet katkısı (4632 s. Bireysel Emeklilik Tasarruf ve Yatırım Sistemi Kanunu ek md. 1).
 * Her ay: devlet katkısı = katılımcının ödediği katkı payı × o ay yürürlükteki oran (`bes_devlet_katki_orani`).
 * Yıllık üst sınır: ilgili yıldaki aylık brüt asgari ücretlerin yıllık toplamı × oran (ay ay Σ asgari(m) × oran(m); oran ve
 * asgari ücret yıl içinde değişmiyorsa asgari × 12 × oran; 2026: 33.030 × 12 × %20 = 79.272 TL). Sınıra ulaşıldıktan sonraki
 * aylarda o yıl için devlet katkısı yatmaz (aşan katkı payı sözleşme sürüyorsa izleyen yıla devreder; araç yalnız seçilen yılı hesaplar). Değerler ayın 1'inde yürürlükteki parametrelerden okunur (Tax::getAt).
 * Aynı hesap assets/js/tools/besdevlet.js'de birebir tekrarlanır.
 */
final class Calculator
{
    public const ILK_YIL = 2025;
    /** Temel yıl dışındaki yıllar için o yıl başlayan yayındaki dönemli kaydı zorunlu anahtarlar. */
    public const YIL_ANAHTARLARI = ['bes_devlet_katki_orani', 'asgari_ucret_brut'];
    public const VARSAYILAN_ORAN = '20';
    public const AZAMI = 1000000000.0;
    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    public const H_BOS = 'Aylık katkı payını girin (0\'dan büyük olmalı).';
    public const H_BICIM = 'Katkı payını yalnızca rakam ve ondalık için virgülle girin (ör. 5.000,00).';
    public const H_AZAMI = 'Aylık katkı payı en fazla 1.000.000.000 TL olabilir.';
    public const H_AY = 'Başlangıç ayını Ocak ile Aralık arasında seçin.';
    public const H_SURE = 'Ödeme yapılan ay sayısı en az 1 olmalı ve seçilen yılın sonunu aşmamalıdır.';
    public const H_DEVIR = 'Önceki yıldan devreden katkı payını yalnızca rakam ve ondalık için virgülle girin (boş bırakılabilir; en fazla 1.000.000.000 TL).';
    /** Hata mesajı → hatalı alanlar (calc-kit markErrors haritası). */
    public const HATA_ALAN = [
        self::H_BOS => ['katki'], self::H_BICIM => ['katki'], self::H_AZAMI => ['katki'],
        self::H_AY => ['ay'], self::H_SURE => ['ay', 'sure'], self::H_DEVIR => ['devir'],
    ];

    /** @return int[] Seçilebilir yıllar (temel yıl her zaman; diğerleri için tüm YIL_ANAHTARLARI'nın o yıl kaydı olmalı). */
    public static function yillar(): array
    {
        $base = Tax::baseYear();
        $max = max(array_merge([$base], Tax::periods()));
        $out = [];
        for ($y = self::ILK_YIL; $y <= $max; $y++) {
            $ok = $y === $base;
            if (!$ok) {
                $ok = true;
                foreach (self::YIL_ANAHTARLARI as $k) {
                    if (!Tax::hasValueInYear($k, $y)) {
                        $ok = false;
                        break;
                    }
                }
            }
            if ($ok) {
                $out[] = $y;
            }
        }
        return $out ?: [$base];
    }

    /** Varsayılan yıl: içinde bulunulan yıl; listede yoksa ondan önceki en yakın yıl (yoksa ilk yıl). */
    public static function varsayilanYil(?\DateTimeImmutable $bugun = null): int
    {
        $y = (int) ($bugun ?? new \DateTimeImmutable('today'))->format('Y');
        $yillar = self::yillar();
        $pick = $yillar[0];
        foreach ($yillar as $v) {
            if ($v <= $y) {
                $pick = $v;
            }
        }
        return $pick;
    }

    /**
     * Yılın ay ay parametreleri.
     * @return array{yil:int, asgari:float[], oran:float[], sinir:float, sabit:bool, sinirKatki:?float}
     */
    public static function params(int $yil): array
    {
        $asgari = [];
        $oran = [];
        for ($m = 1; $m <= 12; $m++) {
            $at = new \DateTimeImmutable(sprintf('%04d-%02d-01', $yil, $m));
            $a = (float) str_replace(',', '.', Tax::getAt('asgari_ucret_brut', $at, Tax::DEFAULTS['asgari_ucret_brut']));
            $o = (float) str_replace(',', '.', Tax::getAt('bes_devlet_katki_orani', $at, self::VARSAYILAN_ORAN));
            $asgari[] = $a;
            $oran[] = ($o >= 0 && $o <= 100) ? $o : (float) self::VARSAYILAN_ORAN;
        }
        return self::paket($yil, $asgari, $oran);
    }

    /**
     * Ay dizilerinden parametre paketi (testlerde doğrudan kullanılır).
     * @param float[] $asgari 12 ay  @param float[] $oran 12 ay (%)
     */
    public static function paket(int $yil, array $asgari, array $oran): array
    {
        $sinir = 0.0;
        for ($i = 0; $i < 12; $i++) {
            $sinir += $asgari[$i] * $oran[$i] / 100;
        }
        $sabit = count(array_unique(array_map('strval', $oran))) === 1;
        return [
            'yil' => $yil,
            'asgari' => array_values($asgari),
            'oran' => array_values($oran),
            'sinir' => Num::round2($sinir),
            'sabit' => $sabit,
            // Oran yıl boyunca sabitse devlet katkısının tamamını alan yıllık katkı payı = yıllık brüt asgari ücret toplamı
            'sinirKatki' => $sabit && $oran[0] > 0 ? Num::round2($sinir / ($oran[0] / 100)) : null,
        ];
    }

    /**
     * @param int $ay başlangıç ayı (1–12) @param int $sure ödeme yapılan ay sayısı (1..13−ay)
     * @return array{rows: array<int, array{ay:int, katki:float, oran:float, hesaplanan:float, yatan:float, kumulatif:float}>,
     *   toplamKatki:float, hesaplanan:float, devlet:float, kesilen:float, sinir:float, kalanSinir:float, sinirAyi:?int,
     *   sinirAylik:?float, ay:int, sure:int, yil:int}
     */
    public static function hesapla(float $katki, int $ay, int $sure, array $p, float $devir = 0.0): array
    {
        // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki koddaki hesap (yedek).
        $f = self::formul($katki, $ay, $sure, $p, $devir);
        if ($f !== null) {
            return $f;
        }
        if (!is_finite($katki)) {
            throw new \InvalidArgumentException(self::H_BICIM);
        }
        if ($katki <= 0) {
            throw new \InvalidArgumentException(self::H_BOS);
        }
        if ($katki > self::AZAMI) {
            throw new \InvalidArgumentException(self::H_AZAMI);
        }
        if ($ay < 1 || $ay > 12) {
            throw new \InvalidArgumentException(self::H_AY);
        }
        if ($sure < 1 || $ay + $sure - 1 > 12) {
            throw new \InvalidArgumentException(self::H_SURE);
        }
        if (!is_finite($devir) || $devir < 0 || $devir > self::AZAMI) {
            throw new \InvalidArgumentException(self::H_DEVIR);
        }
        // Yönetmelik md. 7/1: devreden katkı payı yılın ilk günü (1 Ocak) ödenmiş sayılır; yıllık sınırı önce o kullanır.
        $devir = Num::round2($devir);
        $devirHes = Num::round2($devir * $p['oran'][0] / 100);
        $devirYatan = min($devirHes, $p['sinir']);
        $rows = [];
        $kum = $devirYatan;
        $hes = $devirHes;
        $sinirAyi = $devirYatan < $devirHes ? 1 : null;
        for ($m = $ay; $m < $ay + $sure; $m++) {
            $o = $p['oran'][$m - 1];
            $h = Num::round2($katki * $o / 100);
            $kalan = Num::round2($p['sinir'] - $kum);
            $yatan = min($h, max(0.0, $kalan));
            if ($yatan < $h && $sinirAyi === null) {
                $sinirAyi = $m;
            }
            $kum = Num::round2($kum + $yatan);
            $hes = Num::round2($hes + $h);
            $rows[] = ['ay' => $m, 'katki' => Num::round2($katki), 'oran' => $o, 'hesaplanan' => $h, 'yatan' => $yatan, 'kumulatif' => $kum];
        }
        return [
            'rows' => $rows,
            'toplamKatki' => Num::round2($katki * $sure),
            'hesaplanan' => $hes,
            'devlet' => $kum,
            'kesilen' => Num::round2($hes - $kum),
            'sinir' => $p['sinir'],
            'kalanSinir' => Num::round2($p['sinir'] - $kum),
            'sinirAyi' => $sinirAyi,
            // Seçilen süreyle yıllık sınıra tam ulaşan aylık katkı (oran sabitse)
            'sinirAylik' => $p['sinirKatki'] !== null ? Num::round2(max(0.0, $p['sinirKatki'] - $devir) / $sure) : null,
            'devir' => $devir,
            'devirHesaplanan' => $devirHes,
            'devirYatan' => $devirYatan,
            'ay' => $ay,
            'sure' => $sure,
            'yil' => $p['yil'],
        ];
    }

    /**
     * Yayındaki formülle hesap (app/tools/besdevlet/formul.json); formül yoksa, bozuksa ya da beklenen türde çıktı vermezse null.
     * Ay ay oran ve asgari ücret formüle liste girdisi (12 satır) olarak verilir; dönüş dizisi hesapla() ile aynı biçimdedir.
     */
    private static function formul(float $katki, int $ay, int $sure, array $p, float $devir): ?array
    {
        if (!isset($p['asgari'], $p['oran']) || count($p['asgari']) !== 12 || count($p['oran']) !== 12) {
            return null;
        }
        $aylar = [];
        foreach (array_values($p['asgari']) as $i => $a) {
            $aylar[] = ['asgari' => (float) $a, 'oran' => (float) array_values($p['oran'])[$i]];
        }
        $c = Arac::calistir('besdevlet', ['katki' => $katki, 'ilk_ay' => (float) $ay, 'sure' => (float) $sure, 'devir' => $devir, 'aylar' => $aylar]);
        if ($c === null || !(($c['rows'] ?? null) instanceof Plan)) {
            return null;
        }
        foreach (['toplamKatki', 'hesaplanan', 'devlet', 'kesilen', 'sinir', 'kalanSinir', 'devir', 'devirHesaplanan', 'devirYatan'] as $k) {
            if (!is_float($c[$k] ?? null)) {
                return null;
            }
        }
        foreach (['sinirAyi', 'sinirAylik'] as $k) {
            if (!array_key_exists($k, $c) || ($c[$k] !== null && !is_float($c[$k]))) {
                return null;
            }
        }
        $rows = [];
        foreach ($c['rows']->satirlar as $r) {
            foreach (['ay', 'katki_payi', 'oran', 'hesaplanan', 'yatan', 'kumulatif'] as $k) {
                if (!is_float($r[$k] ?? null)) {
                    return null;
                }
            }
            $rows[] = ['ay' => (int) $r['ay'], 'katki' => $r['katki_payi'], 'oran' => $r['oran'], 'hesaplanan' => $r['hesaplanan'], 'yatan' => $r['yatan'], 'kumulatif' => $r['kumulatif']];
        }
        return [
            'rows' => $rows,
            'toplamKatki' => $c['toplamKatki'],
            'hesaplanan' => $c['hesaplanan'],
            'devlet' => $c['devlet'],
            'kesilen' => $c['kesilen'],
            'sinir' => $c['sinir'],
            'kalanSinir' => $c['kalanSinir'],
            'sinirAyi' => $c['sinirAyi'] === null ? null : (int) $c['sinirAyi'],
            'sinirAylik' => $c['sinirAylik'],
            'devir' => $c['devir'],
            'devirHesaplanan' => $c['devirHesaplanan'],
            'devirYatan' => $c['devirYatan'],
            'ay' => $ay,
            'sure' => $sure,
            'yil' => $p['yil'],
        ];
    }

    /** "Sınır nedeniyle bu yıl yatmayan" satırı: 0 ise eksi işaretsiz. (JS: besdevlet.js kesilenMetin) */
    public static function kesilenMetin(float $kesilen): string
    {
        return ($kesilen > 0 ? '−' : '') . Num::tl($kesilen) . ' TL';
    }

    /**
     * Sınır notu. Yönetmelik md. 3/1-ğ, 7: sınırı aşan katkı payı sözleşme sürüyorsa izleyen yılın ilk günü ödenmiş sayılır ve o yılın
     * limiti içinde devlet katkısına konu olur; sözleşme/sertifika sona ererse devreden katkı payı için hesaplama yapılmaz.
     * (JS: besdevlet.js sinirMesaj — metin aynı)
     */
    public static function sinirMesaj(array $s): string
    {
        $T = static fn (float $n): string => Num::tl($n) . ' TL';
        $devir = ($s['devir'] ?? 0.0) > 0
            ? ' Önceki yıldan devreden ' . $T($s['devir']) . ' katkı payı 1 Ocak\'ta ödenmiş sayıldı ve yıllık sınırı önce o kullandı ('
                . $T($s['devirYatan']) . ' devlet katkısı).'
            : ' Önceki yıldan devreden katkı payı 1 Ocak\'ta ödenmiş sayılır ve yıllık sınırı önce o kullanır; devreden tutarınız varsa '
                . 'ilgili alana girmezseniz araç onu hesaba katmaz.';
        if ($s['sinirAyi'] !== null) {
            return 'Yıllık üst sınıra ' . self::AYLAR[$s['sinirAyi'] - 1] . ' ayında ulaşılıyor; sınırı aşan katkı paylarına karşılık '
                . $T($s['kesilen']) . ' devlet katkısı bu yıl yatmaz. Sözleşmeniz sürüyorsa sınırı aşan katkı payları izleyen yılın ilk günü '
                . 'ödenmiş sayılır ve o yılın oranı ve sınırı içinde devlet katkısına konu olur; sözleşme sona ererse devretmez.' . $devir;
        }
        return 'Yıllık üst sınıra ulaşılmadı; bu yıl için kalan devlet katkısı hakkı ' . $T($s['kalanSinir']) . '.' . $devir;
    }

    /**
     * Form girdileri (ham metin) → sonuç / hata.
     * @param array{katki:string, ay:string, sure:string, devir?:string} $in
     * @return array{sonuc:?array, hata:?string, hataAlan:string[]}
     */
    public static function form(array $in, array $p): array
    {
        try {
            $k = Num::parse($in['katki']);
            if ($k === null) {
                throw new \InvalidArgumentException(self::H_BOS);
            }
            if (!Num::valid($k)) {
                throw new \InvalidArgumentException(self::H_BICIM);
            }
            if (!preg_match('/^\d{1,2}$/', $in['ay'])) {
                throw new \InvalidArgumentException(self::H_AY);
            }
            $ay = (int) $in['ay'];
            if ($in['sure'] === '') {
                $sure = $ay >= 1 && $ay <= 12 ? 13 - $ay : 0;
            } elseif (preg_match('/^\d{1,2}$/', $in['sure'])) {
                $sure = (int) $in['sure'];
            } else {
                throw new \InvalidArgumentException(self::H_SURE);
            }
            $dv = Num::parse((string) ($in['devir'] ?? ''));
            if ($dv !== null && (!Num::valid($dv) || $dv < 0)) {
                throw new \InvalidArgumentException(self::H_DEVIR);
            }
            return ['sonuc' => self::hesapla($k, $ay, $sure, $p, $dv ?? 0.0), 'hata' => null, 'hataAlan' => []];
        } catch (\InvalidArgumentException $e) {
            // Formül doğrulaması hatalı alanı "alan" anahtarıyla bildirir (mesaj panelden değişse de doğru alan işaretlenir).
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : (self::HATA_ALAN[$e->getMessage()] ?? []);
            return ['sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $alan];
        }
    }
}
