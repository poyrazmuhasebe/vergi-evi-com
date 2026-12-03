<?php
declare(strict_types=1);

namespace App\Tools\Tatilmesai;

use App\Core\Num;
use App\Core\Takvim;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Formulden;

/**
 * Ulusal bayram ve genel tatilde çalışma ücreti (4857 md. 47; tatil günleri 2429 s.K., App\Core\Takvim::tatiller).
 *
 *   Günlük ücret         = aylık brüt / 30
 *   Tatil günü ek ücreti = günlük ücret × gün değeri   (tam gün 1; arife ve 28 Ekim yarım gün tatil olduğundan 0,5)
 *   Kısmi çalışma        = günlük ücret / günlük saat (7,5) × saat
 *   Brüt ek ücret        = yukarıdakilerin toplamı (kuruşa yuvarlanır)
 *   Kesintiler (marjinal): ek ücretin ödendiği ayın bordrosu ek ücretli ve ek ücretsiz iki kez hesaplanır (Bordro::ay);
 *     SGK, işsizlik, gelir vergisi (asgari ücret istisnası dahil) ve damga farkı ek ücretin kesintisidir.
 *     Bordro ayından önceki kümülatif GV matrahı girilmezse önceki aylarda aynı brüt ücretin alındığı varsayılır.
 * JS karşılığı: assets/js/tools/tatilmesai.js (birebir aynı). Yayındaki formül (formul.json) varsa hesap onunla (Formulden::tatilmesai).
 */
final class TatilMesai
{
    public const AZAMI_SAAT = 500;

    /**
     * Yılın resmî tatil günleri: tarih => [ad, gün değeri (1 | 0,5), haftanın günü adı].
     * @return array<string, array{0: string, 1: float, 2: string}>
     */
    public static function gunler(int $yil): array
    {
        $out = [];
        foreach (Takvim::tatiller($yil) as $tarih => [$ad, $yarim]) {
            $out[$tarih] = [$ad, $yarim ? 0.5 : 1.0, Takvim::gunAdi(new \DateTimeImmutable($tarih))];
        }
        return $out;
    }

    /**
     * Seçilen tatil günlerinin sayımı: [tam gün sayısı, yarım gün sayısı, sıralı geçerli tarihler]. Listede olmayan tarih yok sayılır, tekrar bir kez sayılır.
     * @return array{0: int, 1: int, 2: string[]}
     */
    private static function say(array $secili, array $gunler): array
    {
        $tam = 0;
        $yarim = 0;
        $liste = [];
        foreach (array_unique($secili) as $t) {
            if (!is_string($t) || !isset($gunler[$t])) {
                continue;
            }
            $gunler[$t][1] < 1 ? $yarim++ : $tam++;
            $liste[] = $t;
        }
        sort($liste);
        return [$tam, $yarim, $liste];
    }

    /**
     * @param string[] $secili seçilen tatil günleri (Y-m-d); listede olmayanlar yok sayılır
     * @param array<string, array{0: string, 1: float, 2: string}> $gunler gunler() çıktısı
     * @param array $p Bordro::params()
     * @param float|null $kumulatif bordro ayından önceki kümülatif GV matrahı (null: önceki aylar aynı brüt)
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $aylik, array $secili, float $saat, int $ay, ?float $kumulatif, array $gunler, array $p, float $gunlukSaat = 7.5): array
    {
        // Seçilen günlerin sayımı (liste dışı tarih yok sayılır, tekrar bir kez) kodda; hesap yayındaki formülle (app/tools/tatilmesai/formul.json),
        // formül yoksa / bozuksa aşağıdaki kod (yedek).
        [$tam, $yarim, $liste] = self::say($secili, $gunler);
        $f = Formulden::tatilmesai($aylik, $tam, $yarim, $saat, $ay, $kumulatif, $gunlukSaat, $p);
        if ($f !== null) {
            return $f + ['liste' => $liste];
        }
        if (!is_finite($aylik) || $aylik <= 0) {
            throw new \InvalidArgumentException('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
        }
        if ($aylik > 1e8) {
            throw new \InvalidArgumentException('Aylık brüt ücret en fazla 100.000.000 TL olabilir.');
        }
        if (!is_finite($saat) || $saat < 0 || $saat > self::AZAMI_SAAT) {
            throw new \InvalidArgumentException('Kısmi çalışma saati 0 ile 500 arasında olmalıdır.');
        }
        if ($ay < 1 || $ay > 12) {
            throw new \InvalidArgumentException('Ek ücretin ödendiği bordro ayını seçin.');
        }
        if ($kumulatif !== null && (!is_finite($kumulatif) || $kumulatif < 0 || $kumulatif > 1e10)) {
            throw new \InvalidArgumentException('Kümülatif matrah 0 ya da pozitif bir tutar olmalıdır.');
        }
        if (!($gunlukSaat > 0)) {
            throw new \InvalidArgumentException('Günlük çalışma saati 0\'dan büyük olmalıdır.');
        }
        if ($tam + $yarim === 0 && $saat <= 0) {
            throw new \InvalidArgumentException('Çalıştığınız tatil gününü seçin ya da kısmi çalışma saatini girin.');
        }
        $gunluk = $aylik / 30;
        $gunEk = Num::round2($gunluk * ($tam + 0.5 * $yarim));
        $saatEk = Num::round2($gunluk / $gunlukSaat * $saat);
        $brut = Num::round2($gunEk + $saatEk);

        $kum = $kumulatif ?? Num::round2(($ay - 1) * Bordro::ay($aylik, 1, 0.0, $p)['gvMatrah']);
        $once = Bordro::ay($aylik, $ay, $kum, $p);
        $sonra = Bordro::ay($aylik + $brut, $ay, $kum, $p);
        $fark = static fn (string $k): float => Num::round2($sonra[$k] - $once[$k]);
        return [
            'gunluk' => Num::round2($gunluk),
            'saatlik' => Num::round2($gunluk / $gunlukSaat),
            'tam' => $tam,
            'yarim' => $yarim,
            'gunSayisi' => $tam + 0.5 * $yarim,
            'saat' => $saat,
            'gunEk' => $gunEk,
            'saatEk' => $saatEk,
            'brut' => $brut,
            'kumulatif' => $kum,
            'sgk' => $fark('sgk'),
            'issizlik' => $fark('issizlik'),
            'gv' => $fark('gv'),
            'damga' => $fark('damga'),
            'net' => $fark('net'),
            'liste' => $liste,
        ];
    }
}
