<?php
declare(strict_types=1);

namespace App\Tools\Amortisman;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * VUK md. 315, mükerrer 315 ve 320 kapsamında yıllık amortisman tablosu.
 *
 * - Normal yöntem (md. 315): oran = 1 / faydalı ömür; her yıl maliyet × oran.
 * - Azalan bakiyeler (mükerrer 315): oran = normal oranın 2 katı, en fazla %50; her yıl kalan değer × oran;
 *   sürenin son yılına devreden bakiye değerin tamamı o yıl ayrılır.
 * - Kıst amortisman (binek otomobil, md. 320/2): her iki yöntemde ilk yılda yıllık tutar × ay / 12 (edinim ayı dahil
 *   kalan ay). Amortisman ayrılmayan süreye isabet eden bakiye "itfa süresinin son yılında" yok edilir; tablo uzamaz,
 *   ilk yıl ayrılmayan kısım faydalı ömrün son yılına eklenir (GİB Binek Otomobil Rehberi, Temmuz 2025, Örnek 9).
 * - Her yılın tutarı kuruşa yuvarlanır (kayda geçen tutar); yuvarlama farkı son satırda kapanır, toplam maliyete eşittir.
 * Aynı formül görünümün betiğinde birebir tekrarlanır (app/tools/amortisman/views/index.php).
 *
 * Formül sistemi: hesap önce yayındaki formülle (Yönetim → Hesaplama formülleri; ilk hâli app/tools/amortisman/formul.json) yapılır;
 * tablo satırlarının açıklama metni burada yazılır. Yayında sürüm yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const AZAMI_OMUR = 50;

    /** Azalan bakiyeler oranının üst sınırı (kesir): VUK mük. 315 (%50). Yıllık Parametreler → amortisman_azalan_azami_oran (formülle aynı). */
    public static function azalanAzamiOran(): float
    {
        return Tax::sayiParam('amortisman_azalan_azami_oran', 50.0) / 100;
    }

    /**
     * @return array{yontem:string, oran:float, rows: array<int, array{yil:int, bas:float, amortisman:float, birikmis:float, net:float, not:string}>,
     *               ilkYil:float, toplam:float, kistAy:int}
     * @throws \InvalidArgumentException
     */
    public static function tablo(float $maliyet, int $omur, string $yontem = 'normal', int $baslangicYili = 2026, bool $kist = false, int $ay = 1, int $azamiOmur = self::AZAMI_OMUR): array
    {
        $f = self::formul($maliyet, $omur, $yontem, $baslangicYili, $kist, $ay, $azamiOmur);
        if ($f !== null) {
            return $f;
        }
        if (!is_finite($maliyet) || $maliyet < 0.01 || $maliyet > 1e13) {
            throw new \InvalidArgumentException('Maliyet bedelini girin (0\'dan büyük olmalı).');
        }
        if ($omur < 1 || $omur > $azamiOmur) {
            throw new \InvalidArgumentException('Faydalı ömür 1 ile ' . $azamiOmur . ' yıl arasında olmalıdır.');
        }
        if (!in_array($yontem, ['normal', 'azalan'], true)) {
            throw new \InvalidArgumentException('Amortisman yöntemini seçin.');
        }
        if ($baslangicYili < 1900 || $baslangicYili > 2200) {
            throw new \InvalidArgumentException('Aktifleştirme yılı 1900 ile 2200 arasında olmalıdır.');
        }
        if ($kist && ($ay < 1 || $ay > 12)) {
            throw new \InvalidArgumentException('Edinim ayı 1 ile 12 arasında olmalıdır.');
        }

        $kurus = (int) round($maliyet * 100);
        $normalOran = 1 / $omur;
        $oran = $yontem === 'azalan' ? min(2 * $normalOran, self::azalanAzamiOran()) : $normalOran;
        $kistAy = $kist ? 13 - $ay : 12;
        $yillik = (int) round($kurus * $normalOran);

        $rows = [];
        $kalan = $kurus;
        $birikmis = 0;
        for ($i = 0; $i < $omur; $i++) {
            $not = '';
            if ($i === $omur - 1) {
                $a = $kalan;
                if ($omur > 1 && $kistAy < 12) {
                    $not = 'Kalan değer (ilk yıl ayrılmayan kıst tutar dahil)';
                } elseif ($yontem === 'azalan' && $omur > 1) {
                    $not = 'Kalan bakiyenin tamamı';
                }
            } else {
                $tam = $yontem === 'azalan' ? (int) round($kalan * $oran) : $yillik;
                if ($i === 0 && $kistAy < 12) {
                    $a = (int) round($tam * $kistAy / 12);
                    $not = "Kıst: {$kistAy}/12 ay";
                } else {
                    $a = $tam;
                }
            }
            $a = min($a, $kalan);
            $bas = $kalan;
            $kalan -= $a;
            $birikmis += $a;
            $rows[] = [
                'yil' => $baslangicYili + $i,
                'bas' => $bas / 100.0,
                'amortisman' => $a / 100.0,
                'birikmis' => $birikmis / 100.0,
                'net' => $kalan / 100.0,
                'not' => $not,
            ];
        }
        return [
            'yontem' => $yontem,
            'oran' => round($oran * 100, 4),
            'rows' => $rows,
            'ilkYil' => $rows[0]['amortisman'],
            'toplam' => $birikmis / 100.0,
            'kistAy' => $kistAy,
        ];
    }

    /**
     * Yayındaki formülle tablo; formül yoksa/bozuksa null (yedek hesap). Doğrulama hatası DogrulamaHatasi (InvalidArgumentException) fırlar.
     * Ömür hatası mesajı kodda dinamiktir ("1 ile {azami}"); azami 50 değilken (listeden tür) geçersiz ömür kodda kalır (sorgu yolunda oluşmaz).
     */
    private static function formul(float $maliyet, int $omur, string $yontem, int $yil, bool $kist, int $ay, int $azami): ?array
    {
        if ($azami !== self::AZAMI_OMUR && ($omur < 1 || $omur > $azami)) {
            return null;
        }
        $c = Arac::calistir('amortisman', ['maliyet' => $maliyet, 'omur' => (float) $omur, 'yontem' => $yontem, 'baslangic_yili' => (float) $yil,
            'kist' => $kist ? 1.0 : 0.0, 'edinim_ayi' => (float) $ay, 'azami_omur' => (float) $azami]);
        if ($c === null) {
            return null;
        }
        $p = $c['rows'] ?? null;
        $sayi = static fn (mixed $v): bool => is_float($v);
        if (!$p instanceof Plan || count($p->satirlar) !== $omur || !$sayi($c['oran'] ?? null) || !$sayi($c['ilkYil'] ?? null) || !$sayi($c['toplam'] ?? null)
            || !$sayi($c['kistAy'] ?? null)) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'amortisman']);
            return null;
        }
        $kistAy = (int) $c['kistAy'];
        $rows = [];
        foreach ($p->satirlar as $i => $r) {
            foreach (['yil', 'bas', 'amortisman', 'birikmis', 'net'] as $k) {
                if (!$sayi($r[$k] ?? null)) {
                    Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'amortisman', 'cikti' => 'rows.' . $k]);
                    return null;
                }
            }
            $not = '';
            if ($i === $omur - 1) {
                if ($omur > 1 && $kistAy < 12) {
                    $not = 'Kalan değer (ilk yıl ayrılmayan kıst tutar dahil)';
                } elseif ($yontem === 'azalan' && $omur > 1) {
                    $not = 'Kalan bakiyenin tamamı';
                }
            } elseif ($i === 0 && $kistAy < 12) {
                $not = "Kıst: {$kistAy}/12 ay";
            }
            $rows[] = ['yil' => (int) $r['yil'], 'bas' => $r['bas'], 'amortisman' => $r['amortisman'], 'birikmis' => $r['birikmis'], 'net' => $r['net'], 'not' => $not];
        }
        return ['yontem' => $yontem, 'oran' => $c['oran'], 'rows' => $rows, 'ilkYil' => $c['ilkYil'], 'toplam' => $c['toplam'], 'kistAy' => $kistAy];
    }

    /** Tam sayı alanı: yalnızca 1–4 haneli rakam kabul edilir; aksi halde null (JS: tam()). */
    public static function tamSayi(string $s): ?int
    {
        return preg_match('/^\d{1,4}$/', $s) ? (int) $s : null;
    }

    /** Amortisman türü geçersizse verilen hata (JS ile aynı metin). */
    public const TUR_HATA = 'Seçilen amortisman türü listede bulunamadı. Listeden bir tür seçin ya da türü boş bırakıp faydalı ömrü yazın.';

    /**
     * Sorgu parametrelerini (JS kapalıyken POST formu / paylaşılan bağlantı) okur ve tabloyu hesaplar. Geçersiz alanlar
     * sessizce varsayılana dönmez: Calculator::tablo ile aynı Türkçe hata verilir. Alan hiç gönderilmemişse varsayılan kullanılır.
     * `tur` (amortisman listesi sıra no) doluysa faydalı ömür listedeki değerle ezilir (kullanıcının yazdığı yıl yok sayılır);
     * listede olmayan ya da faydalı ömrü olmayan (grup başlığı) bir değer hata verir. Listedeki ömür 50 yılı aşabilir (37.10 tüneller 100 yıl).
     * @param array<string, mixed> $q
     * @return array{in: array{maliyet:string, omur:string, yontem:string, yil:string, kist:bool, ay:string, tur:string}, tablo: ?array, hata: ?string, dolu: bool, tur: ?array}
     */
    public static function sorgu(array $q, int $buYil): array
    {
        $s = static fn (string $k, string $d): string => array_key_exists($k, $q) ? (is_string($q[$k]) ? trim($q[$k]) : '') : $d;
        $in = [
            'maliyet' => $s('maliyet', ''),
            'omur' => $s('omur', '5'),
            'yontem' => $s('yontem', 'normal'),
            'yil' => $s('yil', (string) $buYil),
            'kist' => $s('kist', '') === '1',
            'ay' => $s('ay', '1'),
            'tur' => $s('tur', ''),
        ];
        $tablo = null;
        $hata = null;
        $tur = null;
        $azami = self::AZAMI_OMUR;
        $turVerildi = $in['tur'] !== '';
        if ($turVerildi) {
            $tur = Liste::secilebilir($in['tur']);
            // JS kapalıyken datalist alanına etiket yazılmış/yapıştırılmış olabilir ("6.1 Otomobiller…"): baştaki sıra no denenir.
            if ($tur === null && preg_match('/^(\d+(?:\.\d+)*(?:-\d+)?)\s/u', $in['tur'] . ' ', $m) && ($tur = Liste::secilebilir($m[1])) !== null) {
                $in['tur'] = $m[1];
            }
            if ($tur === null) {
                $hata = self::TUR_HATA;
                $in['tur'] = '';
            } else {
                $in['omur'] = (string) $tur['yil'];
                $azami = max(self::AZAMI_OMUR, (int) $tur['yil']);
            }
        }
        $dolu = $in['maliyet'] !== '';
        if ($dolu && $hata === null) {
            $m = Num::parse($in['maliyet']);
            if ($m === null || is_nan($m)) {
                $hata = 'Maliyet bedelini yalnızca rakam ve ondalık için virgülle girin (ör. 500.000,00).';
            } else {
                try {
                    $tablo = self::tablo($m, self::tamSayi($in['omur']) ?? 0, $in['yontem'], self::tamSayi($in['yil']) ?? 0, $in['kist'], self::tamSayi($in['ay']) ?? 0, $azami);
                } catch (\InvalidArgumentException $e) {
                    $hata = $e->getMessage();
                }
            }
        }
        if (!in_array($in['yontem'], ['normal', 'azalan'], true)) {
            $in['yontem'] = 'normal';
        }
        return ['in' => $in, 'tablo' => $tablo, 'hata' => $hata, 'dolu' => $dolu || $turVerildi, 'tur' => $tur];
    }
}
