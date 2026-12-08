<?php
declare(strict_types=1);

namespace App\Tools\Sgktesvik;

use App\Core\Formul\Arac;
use App\Core\Num;

/**
 * İşveren SGK teşvik tutarı (aylık).
 *
 * Kişi başı:
 *   PEK              = brüt kazancın, gün orantılı taban (asgari / 30 × gün) ile tavan (taban × katsayı) arasına çekilmiş hâli
 *   işveren SGK      = PEK × işveren SGK oranı            (yuvarlama: kuruş)
 *   işveren işsizlik = PEK × işveren işsizlik oranı       (yuvarlama: kuruş)
 *   hazine indirimi  = PEK × teşvik puanı / 100           (5510 md. 81/1-ı)
 *   asgari destek    = destek tutarı × gün / 30           (seçilirse; 2026: günlük 42,33 TL — SGK 2026/8 Genelgesi;
 *                      hesap tarihi sgktesvik_destek_bitis'ten sonraysa 0 — bkz. destekSonaErdi)
 *   teşvik sonrası   = işveren SGK + işsizlik − hazine − destek (en az 0)
 * Hazine indirimi puanı 2026'da imalat (NACE C) için 5, diğer sektörler için 2'dir (7566 s.K., SGK 2026/1 Genelgesi).
 * Asgari ücret desteğinin işyeri düzeyindeki gün sınırı (2025 aynı ayında günlük PEK'i 1.300 TL / TİS'te 2.600 TL ve
 * altında bildirilenlerin gün sayısı) hesaba katılmaz; içerikte bilgi olarak verilir.
 * Toplamlar = kişi başı (kuruşa yuvarlanmış) × çalışan sayısı.
 * Aynı formül görünüm betiğinde birebir tekrarlanır (app/tools/sgktesvik/views/index.php).
 *
 * Formül sistemi: yayında bir sürüm varsa hesap onunla yapılır (ilk tanım app/tools/sgktesvik/formul.json);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** Formül çıktıları (hesapla() dönüşündeki sırayla). */
    public const CIKTILAR = ['pek', 'isverenSgk', 'issizlik', 'maliyet', 'hazine', 'destek', 'sonra',
        'toplamMaliyet', 'toplamHazine', 'toplamDestek', 'toplamTesvik', 'toplamSonra'];

    /**
     * Form (GET) değerlerini doğrular. JS kapalı istekte geçersiz değer sessizce varsayılana çevrilmez, Türkçe hata verilir.
     * Puan boşsa sektörün varsayılan puanı ($puanImalat / $puanDiger) alınır; dtutar hiç gönderilmemişse $destekVarsayilan.
     *
     * @param array<string, mixed> $q
     * @return array{kisi:int, brut:float, gun:int, sektor:string, puan:float, destek:float}
     * @throws \InvalidArgumentException
     */
    public static function formdan(array $q, float $puanImalat, float $puanDiger, float $destekVarsayilan = 0.0): array
    {
        $s = static fn (string $k, string $def = ''): string => trim((string) ($q[$k] ?? $def));
        $kisi = $s('kisi', '1');
        $gun = $s('gun', '30');
        if (!preg_match('/^\d{1,6}$/', $kisi) || !preg_match('/^\d{1,2}$/', $gun)) {
            throw new \InvalidArgumentException('Çalışan sayısını ve prim gününü tam sayı olarak girin.');
        }
        $sektor = $s('sektor', 'diger');
        if (!in_array($sektor, ['imalat', 'diger'], true)) {
            throw new \InvalidArgumentException('Sektörü seçin (imalat veya diğer).');
        }
        $brut = Num::parse($s('brut'));
        if ($brut === null) {
            throw new \InvalidArgumentException('Kişi başı aylık brüt ücreti girin (0\'dan büyük olmalı).');
        }
        $puanS = $s('puan');
        $puan = $puanS === '' ? ($sektor === 'imalat' ? $puanImalat : $puanDiger) : Num::parse($puanS);
        $destekVar = $s('destek') === '1';
        $dt = $destekVar ? (array_key_exists('dtutar', $q) ? Num::parse($s('dtutar')) : $destekVarsayilan) : 0.0;
        if ($dt === null) {
            throw new \InvalidArgumentException('Asgari ücret desteği seçiliyken destek tutarını girin.');
        }
        if (is_nan($brut) || is_nan($puan) || is_nan($dt)) {
            throw new \InvalidArgumentException('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 33.030,00).');
        }
        return ['kisi' => (int) $kisi, 'brut' => $brut, 'gun' => (int) $gun, 'sektor' => $sektor, 'puan' => $puan, 'destek' => $dt];
    }

    /**
     * Asgari ücret desteği hesap tarihinde sona ermiş mi? Bitiş günü dahil geçerlidir (2026: 31.12.2026, 7573 s.K.).
     * Bitiş boş ya da YYYY-AA-GG değilse süre sınırı yok sayılır. Görünüm betiğinde aynı kural tekrarlanır.
     */
    public static function destekSonaErdi(\DateTimeInterface $tarih, string $bitis): bool
    {
        $bitis = trim($bitis);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bitis)) {
            return false;
        }
        return $tarih->format('Y-m-d') > $bitis;
    }

    /**
     * @return array{pek:float, isverenSgk:float, issizlik:float, maliyet:float, hazine:float, destek:float, sonra:float,
     *               toplamMaliyet:float, toplamHazine:float, toplamDestek:float, toplamTesvik:float, toplamSonra:float, kisi:int}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(
        int $kisi,
        float $brut,
        int $gun,
        float $puan,
        float $destekTutar,
        float $asgari,
        float $tavanKatsayi,
        float $isverenOran,
        float $issizlikOran,
    ): array {
        // Formül yalnız sonlu sayılarla çalışır; sonlu olmayan girdi koddaki hesaba (aynı hata metinleri) bırakılır.
        $sayilar = [$brut, $puan, $destekTutar, $asgari, $tavanKatsayi, $isverenOran, $issizlikOran];
        $f = count(array_filter($sayilar, 'is_finite')) === count($sayilar) ? Arac::sayilar('sgktesvik', [
            'kisi' => (float) $kisi, 'brut' => $brut, 'gun' => (float) $gun, 'puan' => $puan, 'destek_tutari' => $destekTutar,
            'asgari_ucret' => $asgari, 'tavan_katsayisi' => $tavanKatsayi, 'isveren_orani' => $isverenOran, 'issizlik_orani' => $issizlikOran,
        ], self::CIKTILAR) : null;
        if ($f !== null) {
            return ['kisi' => $kisi] + $f;
        }
        if ($kisi < 1 || $kisi > 100000) {
            throw new \InvalidArgumentException('Çalışan sayısı 1 ile 100.000 arasında olmalıdır.');
        }
        if (!is_finite($brut) || $brut <= 0 || $brut > 1e9) {
            throw new \InvalidArgumentException('Kişi başı aylık brüt ücreti girin (0\'dan büyük olmalı).');
        }
        if ($gun < 1 || $gun > 30) {
            throw new \InvalidArgumentException('Prim gün sayısı 1 ile 30 arasında olmalıdır.');
        }
        if ($puan < 0 || $puan > $isverenOran) {
            throw new \InvalidArgumentException('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
        }
        if ($destekTutar < 0 || $destekTutar > 1e6) {
            throw new \InvalidArgumentException('Asgari ücret desteği tutarı 0 veya daha büyük olmalıdır.');
        }
        if ($asgari <= 0 || $tavanKatsayi < 1) {
            throw new \InvalidArgumentException('Asgari ücret ya da SGK tavan tutarı eksik olduğu için teşvik hesaplanamadı; sayfanın altındaki Hata bildirin bağlantısından haber verin.');
        }
        $taban = $asgari / 30 * $gun;
        $pek = Num::round2(min(max($brut, $taban), $taban * $tavanKatsayi));
        $isverenSgk = Num::round2($pek * $isverenOran / 100);
        $issizlik = Num::round2($pek * $issizlikOran / 100);
        $maliyet = Num::round2($isverenSgk + $issizlik);
        $hazine = Num::round2($pek * $puan / 100);
        $destek = Num::round2($destekTutar * $gun / 30);
        $sonra = Num::round2(max(0.0, $maliyet - $hazine - $destek));
        return [
            'kisi' => $kisi,
            'pek' => $pek,
            'isverenSgk' => $isverenSgk,
            'issizlik' => $issizlik,
            'maliyet' => $maliyet,
            'hazine' => $hazine,
            'destek' => $destek,
            'sonra' => $sonra,
            'toplamMaliyet' => Num::round2($maliyet * $kisi),
            'toplamHazine' => Num::round2($hazine * $kisi),
            'toplamDestek' => Num::round2($destek * $kisi),
            'toplamTesvik' => Num::round2(($maliyet - $sonra) * $kisi),
            'toplamSonra' => Num::round2($sonra * $kisi),
        ];
    }
}
