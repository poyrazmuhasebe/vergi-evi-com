<?php
declare(strict_types=1);

namespace App\Tools\Gyzarar;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Geçmiş yıl zararlarının mahsubu (KVK md. 9/1-a, GVK md. 88).
 *
 * - Bir yılın zararı izleyen beş yılın kazancından indirilebilir; beş yıldan fazla nakledilemez: Y yılı zararının son
 *   mahsup yılı Y + 5'tir. Cari yıl > Y + 5 ise zararın kalan kısmı süresi dolmuş sayılır.
 * - Mahsup en eski yıldan başlar (süresi önce dolacak zarar önce kullanılır), cari dönem kazancıyla sınırlıdır.
 * - Satır kalanı = zarar − önceki yıllarda mahsup edilen − bu yıl mahsup edilen. Son mahsup yılı cari yıl olan satırın kalanı
 *   bu yıl sonunda süresi dolan tutardır; diğerleri devreder.
 * - Cari dönem zararı (kazanç yerine) girilirse tabloya cari yıl satırı olarak eklenir (son mahsup yılı cari yıl + 5).
 * Tutarlar kuruşa yuvarlanmadan toplanır; gösterim kuruşludur. Aynı hesap assets/js/tools/gyzarar.js'te tekrarlanır.
 */
final class Calculator
{
    public const SURE = 5;

    /** Zararın nakil süresi (yıl): Yıllık Parametreler → gecmis_yil_zarari_suresi (formüldeki aşağı(param.*) ile aynı); SURE kod varsayılanı. */
    public static function sure(): int
    {
        return (int) floor(Tax::sayiParam('gecmis_yil_zarari_suresi', self::SURE));
    }
    public const AZAMI = 15;

    /**
     * @param array<int, array{yil:int, zarar:float, kullanilan:float, satir?:int}> $zararlar
     * @return array{rows: array<int, array<string, mixed>>, kazanc: float, cariZarar: float, mahsup: float, matrah: float,
     *               dolan: float, buYilDolan: float, devreden: float, toplamZarar: float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(int $cariYil, float $kazanc, array $zararlar, float $cariZarar = 0.0): array
    {
        // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/gyzarar/formul.json): ilk üç doğrulama ve hesap formülde,
        // satır denetimleri (mesajları satır numarası / yıl içerir) kodda, formülün doğrulamalarından sonra; formül yoksa koddaki hesap.
        $f = self::formul($cariYil, $kazanc, $zararlar, $cariZarar);
        if ($f !== null) {
            self::satirDenetimi($cariYil, $zararlar);
            $rows = [];
            foreach ($f['satirlar'] as $x) {
                $sonYil = (int) $x['son_yil'];
                $rows[] = [
                    'yil' => (int) $x['yil'], 'zarar' => $x['zarar'], 'kullanilan' => $x['kullanilan'], 'mahsup' => $x['mahsup'],
                    'dolan' => $x['dolan'], 'devreden' => $x['devreden'], 'sonYil' => $sonYil, 'durum' => $x['durum'], 'cari' => false,
                ];
            }
            if ($cariZarar > 0) {
                $rows[] = [
                    'yil' => $cariYil, 'zarar' => $cariZarar, 'kullanilan' => 0.0, 'mahsup' => 0.0, 'dolan' => 0.0,
                    'devreden' => $cariZarar, 'sonYil' => $cariYil + self::sure(), 'durum' => 'cari', 'cari' => true,
                ];
            }
            return ['rows' => $rows, 'kazanc' => $kazanc, 'cariZarar' => $cariZarar, 'mahsup' => $f['mahsup'], 'matrah' => $f['matrah'], 'dolan' => $f['dolan'],
                'buYilDolan' => $f['buYilDolan'], 'devreden' => $f['devreden'], 'toplamZarar' => $f['toplamZarar']];
        }
        if ($cariYil < 2000 || $cariYil > 2100) {
            throw new \InvalidArgumentException('Cari hesap dönemini 2000 ile 2100 arasında bir yıl olarak girin.');
        }
        if (is_nan($kazanc) || $kazanc < 0 || $kazanc > 1e13 || is_nan($cariZarar) || $cariZarar < 0 || $cariZarar > 1e13) {
            throw new \InvalidArgumentException('Cari dönem sonucunu 0 veya pozitif bir tutar olarak girin (en fazla 10.000.000.000.000 TL).');
        }
        if (count($zararlar) > self::AZAMI) {
            throw new \InvalidArgumentException('En fazla ' . self::AZAMI . ' zarar yılı girilebilir.');
        }
        self::satirDenetimi($cariYil, $zararlar);
        usort($zararlar, static fn (array $a, array $b): int => $a['yil'] <=> $b['yil']);

        $kalanKazanc = $kazanc;
        $rows = [];
        $t = ['mahsup' => 0.0, 'dolan' => 0.0, 'buYilDolan' => 0.0, 'devreden' => 0.0, 'toplamZarar' => 0.0];
        foreach ($zararlar as $z) {
            $sonYil = $z['yil'] + self::sure();
            $acik = $z['zarar'] - $z['kullanilan'];
            $mahsup = 0.0;
            $dolan = 0.0;
            $buYilDolan = 0.0;
            $devreden = 0.0;
            if ($sonYil < $cariYil) {
                $dolan = $acik;                                    // beş yıllık süre önceki yıllarda doldu
            } else {
                $mahsup = min($acik, $kalanKazanc);
                $kalanKazanc -= $mahsup;
                $kalan = $acik - $mahsup;
                if ($sonYil === $cariYil) {
                    $buYilDolan = $kalan;                          // son mahsup yılı bu yıl: kalan devretmez
                } else {
                    $devreden = $kalan;
                }
            }
            $rows[] = [
                'yil' => $z['yil'], 'zarar' => $z['zarar'], 'kullanilan' => $z['kullanilan'], 'mahsup' => $mahsup,
                'dolan' => $dolan + $buYilDolan, 'devreden' => $devreden, 'sonYil' => $sonYil,
                'durum' => $sonYil < $cariYil ? 'suresi_doldu' : ($sonYil === $cariYil ? 'son_yil' : 'devam'),
                'cari' => false,
            ];
            $t['mahsup'] += $mahsup;
            $t['dolan'] += $dolan;
            $t['buYilDolan'] += $buYilDolan;
            $t['devreden'] += $devreden;
            $t['toplamZarar'] += $z['zarar'];
        }
        if ($cariZarar > 0) {
            $rows[] = [
                'yil' => $cariYil, 'zarar' => $cariZarar, 'kullanilan' => 0.0, 'mahsup' => 0.0, 'dolan' => 0.0,
                'devreden' => $cariZarar, 'sonYil' => $cariYil + self::sure(), 'durum' => 'cari', 'cari' => true,
            ];
            $t['devreden'] += $cariZarar;
            $t['toplamZarar'] += $cariZarar;
        }
        return [
            'rows' => $rows,
            'kazanc' => $kazanc,
            'cariZarar' => $cariZarar,
            'mahsup' => $t['mahsup'],
            'matrah' => $kazanc - $t['mahsup'],
            'dolan' => $t['dolan'],
            'buYilDolan' => $t['buYilDolan'],
            'devreden' => $t['devreden'],
            'toplamZarar' => $t['toplamZarar'],
        ];
    }

    /** Zarar satırlarının denetimi (sırayla; mesajlar satır numarası ve yılı içerir). */
    private static function satirDenetimi(int $cariYil, array $zararlar): void
    {
        $gorulen = [];
        foreach ($zararlar as $i => $z) {
            $no = $z['satir'] ?? $i + 1;
            if ($z['yil'] < 1990 || $z['yil'] >= $cariYil) {
                throw new \InvalidArgumentException($no . '. satırın zarar yılı cari dönemden (' . $cariYil . ') önce olmalıdır.');
            }
            if (isset($gorulen[$z['yil']])) {
                throw new \InvalidArgumentException($z['yil'] . ' yılı birden fazla satırda girildi; aynı yılın zararını tek satırda toplayın.');
            }
            $gorulen[$z['yil']] = true;
            if (is_nan($z['zarar']) || !($z['zarar'] > 0) || $z['zarar'] > 1e13) {
                throw new \InvalidArgumentException($no . '. satırın zarar tutarını girin (0\'dan büyük, ör. 1.250.000,00).');
            }
            if (is_nan($z['kullanilan']) || $z['kullanilan'] < 0 || $z['kullanilan'] > $z['zarar']) {
                throw new \InvalidArgumentException($no . '. satırda önceki yıllarda mahsup edilen tutar 0 ile zarar tutarı arasında olmalıdır.');
            }
        }
    }

    /** Formül çıktıları ve plan satırı sütunları (app/tools/gyzarar/formul.json). */
    private const CIKTILAR = ['mahsup', 'matrah', 'dolan', 'buYilDolan', 'devreden', 'toplamZarar'];
    private const SATIR_SUTUNLARI = ['yil', 'zarar', 'kullanilan', 'mahsup', 'dolan', 'devreden', 'son_yil'];

    /** Formül girdileri: cari yıl, kazanç, cari zarar ve zarar satırları (liste; kaynak: kod). */
    public static function formulGirdisi(int $cariYil, float $kazanc, array $zararlar, float $cariZarar): array
    {
        return ['cari_yil' => (float) $cariYil, 'kazanc' => $kazanc, 'cari_zarar' => $cariZarar,
            'zararlar' => array_map(static fn (array $z): array => ['yil' => (float) $z['yil'], 'zarar' => (float) $z['zarar'], 'kullanilan' => (float) $z['kullanilan']], array_values($zararlar))];
    }

    /**
     * Yayındaki formülle toplamlar ve satırlar; formül yoksa/bozuksa null (koddaki hesap). Doğrulama → DogrulamaHatasi.
     * @return array<string, mixed>|null
     */
    private static function formul(int $cariYil, float $kazanc, array $zararlar, float $cariZarar): ?array
    {
        $g = self::formulGirdisi($cariYil, $kazanc, $zararlar, $cariZarar);
        foreach ($g['zararlar'] as $z) {
            foreach ($z as $x) {
                if (!is_finite($x) || abs($x) > 1e15) {
                    return null; // sınır dışı satır tutarı: koddaki hesap (satır denetimi hata verir)
                }
            }
        }
        $c = Arac::calistir('gyzarar', $g);
        if ($c === null) {
            return null;
        }
        $tamam = ($c['satirlar'] ?? null) instanceof Plan && count($c['satirlar']->satirlar) === count($zararlar);
        foreach (self::CIKTILAR as $k) {
            $tamam = $tamam && is_float($c[$k] ?? null);
        }
        foreach ($tamam ? $c['satirlar']->satirlar : [] as $x) {
            foreach (self::SATIR_SUTUNLARI as $k) {
                $tamam = $tamam && is_float($x[$k] ?? null);
            }
            $tamam = $tamam && in_array($x['durum'] ?? null, ['suresi_doldu', 'son_yil', 'devam'], true);
        }
        if (!$tamam) {
            Logger::error('Formül beklenen çıktıları vermedi; koddaki hesap kullanılıyor.', ['arac' => 'gyzarar']);
            return null;
        }
        return ['satirlar' => $c['satirlar']->satirlar] + $c;
    }

    /** Satır durumunun kısa açıklaması (görünüm ve betikle aynı). */
    public static function durumMetni(array $r, int $cariYil): string
    {
        return match ($r['durum']) {
            'suresi_doldu' => 'Süresi doldu (' . $r['sonYil'] . ')',
            'son_yil' => 'Son mahsup yılı ' . $cariYil,
            'cari' => 'Cari dönem zararı, son ' . $r['sonYil'],
            default => 'Son mahsup yılı ' . $r['sonYil'],
        };
    }

    /**
     * Form girdilerini çözer ve hesaplar (tool.php; görünüm betiğiyle aynı sıra ve metinler).
     * @param array<string, mixed> $q cari_yil, sonuc_turu, sonuc, yil[], zarar[], kullanilan[]
     * @return array{in: array, sonuc: ?array, hata: ?string}
     */
    public static function sorgu(array $q, int $varsayilanYil): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : $d;
        $arr = static fn (string $k): array => is_array($q[$k] ?? null) ? array_values($q[$k]) : [];
        [$yillar, $zararlar, $kullanilan] = [$arr('yil'), $arr('zarar'), $arr('kullanilan')];
        $in = [
            'cari_yil' => ($q['cari_yil'] ?? null) === null ? (string) $varsayilanYil : $s('cari_yil'),
            'sonuc_turu' => $s('sonuc_turu') === 'zarar' ? 'zarar' : 'kar',
            'sonuc' => $s('sonuc'),
            'satirlar' => [],
        ];
        $n = min(self::AZAMI + 1, max(count($yillar), count($zararlar), count($kullanilan)));
        $str = static fn (array $a, int $i): string => is_string($a[$i] ?? null) ? mb_substr(trim($a[$i]), 0, 40) : '';
        for ($i = 0; $i < $n; $i++) {
            $in['satirlar'][] = ['yil' => $str($yillar, $i), 'zarar' => $str($zararlar, $i), 'kullanilan' => $str($kullanilan, $i)];
        }
        $bos = ['in' => $in, 'sonuc' => null, 'hata' => null];
        if ($in['sonuc'] === '') {
            // Ana alan boş ama zarar satırı doluysa hata; hepsi boşsa sonuç yok.
            $satirDolu = array_filter($in['satirlar'], static fn (array $x): bool => implode('', $x) !== '');
            return $satirDolu ? ['hata' => 'Zarar mahsubundan önceki kazancı (veya dönem zararını) girin.'] + $bos : $bos;
        }
        try {
            $cari = preg_match('/^\d{4}$/', $in['cari_yil']) ? (int) $in['cari_yil'] : 0;
            $tutar = Num::parse($in['sonuc']);
            if ($tutar === null || is_nan($tutar)) {
                throw new \InvalidArgumentException('Cari dönem sonucunu yalnızca rakam ve ondalık için virgülle girin (ör. 3.000.000,00).');
            }
            $liste = [];
            foreach ($in['satirlar'] as $i => $x) {
                if ($x['yil'] === '' && $x['zarar'] === '' && $x['kullanilan'] === '') {
                    continue;
                }
                $no = $i + 1;
                if (!preg_match('/^\d{4}$/', $x['yil'])) {
                    throw new \InvalidArgumentException($no . '. satırın zarar yılını dört haneli yazın (ör. 2023).');
                }
                $z = Num::parse($x['zarar']);
                $k = Num::parse($x['kullanilan']);
                if ($z === null || is_nan($z) || ($k !== null && is_nan($k))) {
                    throw new \InvalidArgumentException($no . '. satırın tutarlarını yalnızca rakam ve ondalık için virgülle girin.');
                }
                $liste[] = ['yil' => (int) $x['yil'], 'zarar' => $z, 'kullanilan' => $k ?? 0.0, 'satir' => $no];
            }
            $zarar = $in['sonuc_turu'] === 'zarar';
            $sonuc = self::hesapla($cari, $zarar ? 0.0 : $tutar, $liste, $zarar ? $tutar : 0.0);
            return ['in' => $in, 'sonuc' => $sonuc + ['cariYil' => $cari], 'hata' => null];
        } catch (\InvalidArgumentException $e) {
            return ['hata' => $e->getMessage()] + $bos;
        }
    }
}
