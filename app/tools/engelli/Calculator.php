<?php
declare(strict_types=1);

namespace App\Tools\Engelli;

use App\Core\Num;
use App\Core\Tax;
use App\Tools\Maas\Formulden;

/**
 * Engellilik indirimi (GVK md. 31) ile ücretin gelir vergisi avantajı. Yalnız Tax ve Num ortak altyapısını kullanır.
 *
 * Her takvim ayı m (1–12) için, brüt B:
 *   SGK matrahı      = min(B, SGK tavanı)
 *   SGK + işsizlik   = SGK matrahı × %14 ve × %1 (ayrı ayrı kuruşa yuvarlanır)
 *   GV matrahı       = B − SGK işçi − işsizlik işçi
 *   İndirim          = m ≥ başlangıç ayı ise min(derece tutarı, GV matrahı), değilse 0   (matrah negatife düşmez)
 *   İki senaryo ayrı kümülatifle yürür: indirimsiz (matrah) ve indirimli (matrah − indirim).
 *   Hesaplanan GV    = tarife(K + matrah) − tarife(K)   (ücret tarifesi, Tax::incomeTaxCumulative)
 *   Asgari ücret GV istisnası (GVK 23/18) = tarife(A × (m−1) + A) − tarife(A × (m−1)), A = asgari ücretin GV matrahı;
 *                      istisna hesaplanan vergiyi aşamaz.  Ödenecek GV = hesaplanan − istisna.
 *   Avantaj          = indirimsiz GV − indirimli GV.
 * Kesintiler bordrodaki gibi kuruşa yuvarlanır (Num::round2). JS karşılığı: assets/js/tools/engelli.js (birebir aynı).
 * Yayındaki formül (formul.json; Yönetim → Hesaplama formülleri) varsa hesapla() onunla çalışır (App\Tools\Maas\Formulden::engelli).
 */
final class Calculator
{
    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    /** 2026 tutarları (332 Seri No.lu GV Genel Tebliği) — Yıllık Parametreler'deki engelli_indirim_tutarlari ile değiştirilebilir. */
    public const VARSAYILAN_TUTARLAR = ['1' => 12000.0, '2' => 7000.0, '3' => 3000.0];
    public const AZAMI = 1e9;

    public const BICIM_HATA = 'Brüt ücreti yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).';
    public const BRUT_HATA = 'Aylık brüt ücreti girin (0\'dan büyük, 1 milyar TL\'den küçük olmalı).';
    public const AY_HATA = 'En az bir ay için brüt ücret girin; her ay 0 ile 1 milyar TL arasında olmalı.';
    public const DERECE_HATA = 'Engellilik derecesini seçin (1, 2 veya 3).';
    public const BASLANGIC_HATA = 'İndirimin başladığı ay Ocak ile Aralık arasında olmalıdır.';

    /** Hata mesajı öneki => işaretlenecek alanlar (biçim hatasında yalnız bozuk alanlar işaretlenir). */
    public const HATA_ALAN = [
        'Brüt ücreti yalnızca' => ['brut', 'b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'b7', 'b8', 'b9', 'b10', 'b11', 'b12'],
        'Aylık brüt ücreti' => ['brut'],
        'En az bir ay' => ['b1', 'b2', 'b3', 'b4', 'b5', 'b6', 'b7', 'b8', 'b9', 'b10', 'b11', 'b12'],
        'Engellilik derecesini' => ['derece'],
        'İndirimin başladığı ay' => ['baslangic'],
    ];

    /**
     * Parametre JSON'unu ({"1":12000,"2":7000,"3":3000}) varsayılanlarla birleştirir; geçersiz değer yok sayılır.
     * @return array<string, float>
     */
    public static function tutarlar(string $json): array
    {
        $out = self::VARSAYILAN_TUTARLAR;
        $d = json_decode($json, true);
        if (is_array($d)) {
            foreach ($d as $k => $v) {
                $k = (string) $k;
                if (isset($out[$k]) && is_numeric($v) && (float) $v >= 0) {
                    $out[$k] = (float) $v;
                }
            }
        }
        return $out;
    }

    /** Hesap parametreleri (Yıllık Parametreler). */
    public static function params(): array
    {
        return [
            'asgari' => Tax::float('asgari_ucret_brut'),
            'sgkIsci' => Tax::float('sgk_isci_orani'),
            'issizlikIsci' => Tax::float('issizlik_isci_orani'),
            'tavan' => Tax::sgkCeiling(),
            'tutarlar' => self::tutarlar(Tax::get('engelli_indirim_tutarlari', '')),
            'yil' => (string) \App\Core\BaslikYili::degerYili([...\App\Core\BaslikYili::BORDRO, 'engelli_indirim_tutarlari']),
        ];
    }

    /** Asgari ücretin aylık GV matrahı. */
    public static function asgariMatrah(array $p): float
    {
        $a = $p['asgari'];
        return $a - Num::round2($a * $p['sgkIsci'] / 100) - Num::round2($a * $p['issizlikIsci'] / 100);
    }

    /**
     * @param float[] $brutler 12 ayın brüt ücreti (Ocak–Aralık; çalışılmayan ay 0)
     * @param int $derece 1, 2 veya 3
     * @param int $baslangic indirimin uygulandığı ilk takvim ayı (1–12)
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $brutler, int $derece, int $baslangic, array $p): array
    {
        // Yayındaki formül (app/tools/engelli/formul.json) varsa doğrulama ve hesap onunla; yoksa / bozuksa aşağıdaki kod (yedek).
        $f = Formulden::engelli($brutler, $derece, $baslangic, $p);
        if ($f !== null) {
            return $f;
        }
        $brutler = array_values($brutler);
        if (count($brutler) !== 12) {
            throw new \InvalidArgumentException(self::AY_HATA);
        }
        $pozitif = false;
        foreach ($brutler as $b) {
            if (!is_float($b) && !is_int($b) || !is_finite((float) $b) || $b < 0 || $b >= self::AZAMI) {
                throw new \InvalidArgumentException(self::AY_HATA);
            }
            $pozitif = $pozitif || $b > 0;
        }
        if (!$pozitif) {
            throw new \InvalidArgumentException(self::AY_HATA);
        }
        if (!isset($p['tutarlar'][(string) $derece])) {
            throw new \InvalidArgumentException(self::DERECE_HATA);
        }
        if ($baslangic < 1 || $baslangic > 12) {
            throw new \InvalidArgumentException(self::BASLANGIC_HATA);
        }
        $tutar = (float) $p['tutarlar'][(string) $derece];
        $am = self::asgariMatrah($p);
        $kumA = 0.0;
        $kumB = 0.0;
        $rows = [];
        $top = ['brut' => 0.0, 'gvMatrah' => 0.0, 'indirim' => 0.0, 'indirimliMatrah' => 0.0, 'gvA' => 0.0, 'gvB' => 0.0, 'avantaj' => 0.0];
        foreach ($brutler as $i => $b) {
            $ay = $i + 1;
            $b = (float) $b;
            $sgkMatrah = min($b, $p['tavan']);
            $sgk = Num::round2($sgkMatrah * $p['sgkIsci'] / 100);
            $iss = Num::round2($sgkMatrah * $p['issizlikIsci'] / 100);
            $matrah = Num::round2($b - $sgk - $iss);
            $indirim = $ay >= $baslangic ? Num::round2(min($tutar, max(0.0, $matrah))) : 0.0;
            $matrahB = Num::round2($matrah - $indirim);
            $ist = Num::round2(Tax::incomeTaxCumulative($am * ($ay - 1), $am, 'ucret'));
            $hesA = Num::round2(Tax::incomeTaxCumulative($kumA, $matrah, 'ucret'));
            $hesB = Num::round2(Tax::incomeTaxCumulative($kumB, $matrahB, 'ucret'));
            $gvA = Num::round2($hesA - min($hesA, $ist));
            $gvB = Num::round2($hesB - min($hesB, $ist));
            $kumA = Num::round2($kumA + $matrah);
            $kumB = Num::round2($kumB + $matrahB);
            $r = [
                'ay' => $ay, 'brut' => $b, 'gvMatrah' => $matrah, 'indirim' => $indirim, 'indirimliMatrah' => $matrahB,
                'kumA' => $kumA, 'kumB' => $kumB, 'hesA' => $hesA, 'hesB' => $hesB, 'istisna' => $ist,
                'gvA' => $gvA, 'gvB' => $gvB, 'avantaj' => Num::round2($gvA - $gvB),
            ];
            foreach ($top as $k => $v) {
                $top[$k] = Num::round2($v + $r[$k]);
            }
            $rows[] = $r;
        }
        // Ortalama yalnız indirimin fiilen uygulandığı aylara bölünür (başlangıç öncesi ve ücretsiz/0 aylar sayılmaz).
        $aySay = count(array_filter($rows, static fn (array $r): bool => $r['indirim'] > 0));
        return [
            'derece' => $derece,
            'tutar' => $tutar,
            'baslangic' => $baslangic,
            'rows' => $rows,
            'toplam' => $top,
            'ortalama' => $aySay > 0 ? Num::round2($top['avantaj'] / $aySay) : 0.0,
            'indirimliAy' => $aySay,
        ];
    }

    /**
     * Form girdisi (JS kapalı yol / paylaşılan bağlantı).
     * @param array<string, mixed> $q mod, brut, b1..b12, derece, baslangic
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q, array $p): array
    {
        $s = static fn (string $k, string $d = ''): string => is_scalar($q[$k] ?? null) ? trim((string) $q[$k]) : $d;
        $in = [
            'mod' => $s('mod', 'tek') === 'aylik' ? 'aylik' : 'tek',
            'brut' => $s('brut'),
            'derece' => $s('derece', '1'),
            'baslangic' => $s('baslangic', '1'),
        ];
        for ($i = 1; $i <= 12; $i++) {
            $in['b' . $i] = $s('b' . $i);
        }
        $aylik = $in['mod'] === 'aylik';
        $girdi = $aylik
            ? array_filter(array_map(static fn (int $i): string => $in['b' . $i], range(1, 12)), static fn (string $v): bool => $v !== '') !== []
            : $in['brut'] !== '';
        $sonuc = null;
        $hata = null;
        if ($girdi) {
            try {
                $brutler = [];
                if ($aylik) {
                    for ($i = 1; $i <= 12; $i++) {
                        $v = Num::parse($in['b' . $i]);
                        if ($v !== null && is_nan($v)) {
                            throw new \InvalidArgumentException(self::BICIM_HATA);
                        }
                        $brutler[] = $v ?? 0.0;
                    }
                } else {
                    $v = Num::parse($in['brut']);
                    if ($v === null || is_nan($v)) {
                        throw new \InvalidArgumentException(self::BICIM_HATA);
                    }
                    if ($v <= 0 || $v >= self::AZAMI) {
                        throw new \InvalidArgumentException(self::BRUT_HATA);
                    }
                    $brutler = array_fill(0, 12, $v);
                }
                if (!preg_match('/^[123]$/', $in['derece'])) {
                    throw new \InvalidArgumentException(self::DERECE_HATA);
                }
                if (!preg_match('/^(?:[1-9]|1[0-2])$/', $in['baslangic'])) {
                    throw new \InvalidArgumentException(self::BASLANGIC_HATA);
                }
                $sonuc = self::hesapla($brutler, (int) $in['derece'], (int) $in['baslangic'], $p);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }
}
