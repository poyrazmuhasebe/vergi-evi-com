<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yılın resmî tatil tablosu ({{tablo:resmi-tatiller-YYYY}}): 2429 sayılı Kanun'daki sabit günler ve dinî bayramlar, Takvim::tatiller()
 * ile aynı veriden (bayram günleri isgunu_dini_bayramlar ayarı + Takvim::BAYRAMLAR yedeği). Beyanname takvimi ve iş günü aracı da bu
 * veriyi kullandığından sayfa ile hesaplar ayrışmaz. Bayram tarihi tanımlı olmayan yılda tablo yerine açıklama basılır.
 * Aynı güne düşen iki tatil (ör. 19 Mayıs ile bayram günü) tek satırdır; hafta sonuna denk gelen gün işaretlenir.
 */
final class ResmiTatiller
{
    /**
     * Yılın tatil satırları ve özet sayıları.
     * @return array{satirlar: array<int, array{tarih:string, gun:string, ad:string, yarim:bool, hafta_sonu:bool}>, tam:int, yarim:int, tam_hafta_ici:int, yarim_hafta_ici:int}
     */
    public static function ozet(int $yil): array
    {
        $satirlar = [];
        $sayac = ['tam' => 0, 'yarim' => 0, 'tam_hafta_ici' => 0, 'yarim_hafta_ici' => 0];
        foreach (Takvim::tatiller($yil) as $tarih => [$ad, $yarim]) {
            $d = new \DateTimeImmutable($tarih);
            $hs = (int) $d->format('N') >= 6;
            $satirlar[] = ['tarih' => $tarih, 'gun' => Takvim::GUNLER[(int) $d->format('N')], 'ad' => $ad, 'yarim' => $yarim, 'hafta_sonu' => $hs];
            $sayac[$yarim ? 'yarim' : 'tam']++;
            if (!$hs) {
                $sayac[$yarim ? 'yarim_hafta_ici' : 'tam_hafta_ici']++;
            }
        }
        return ['satirlar' => $satirlar] + $sayac;
    }

    public static function tabloHtml(int $yil): string
    {
        if (!Takvim::bayramTanimli($yil)) {
            return '<p class="meta-line">' . e($yil . ' Ramazan ve Kurban Bayramı tarihleri Diyanet İşleri Başkanlığı takviminden işlenince tablo burada görünür.') . '</p>';
        }
        $o = self::ozet($yil);
        $h = '<table class="tbl tbl-oran tbl-tatil"><caption>' . $yil . ' resmî tatilleri (2429 sayılı Kanun)</caption><thead><tr><th scope="col">Tarih</th>'
            . '<th scope="col">Gün</th><th scope="col">Tatil</th><th scope="col">Süre</th></tr></thead><tbody>';
        foreach ($o['satirlar'] as $r) {
            $d = new \DateTimeImmutable($r['tarih']);
            $h .= '<tr id="tatil-' . $d->format('m-d') . '"><td>' . e($d->format('d.m.Y')) . '</td><td>' . e($r['gun']) . ($r['hafta_sonu'] ? ' <small>(hafta sonu)</small>' : '')
                . '</td><th scope="row">' . e($r['ad']) . '</th><td>' . ($r['yarim'] ? 'Yarım gün (13.00\'ten sonra)' : 'Tam gün') . '</td></tr>';
        }
        return $h . '</tbody></table><p class="meta-line">' . e($o['tam'] . ' tam gün ve ' . $o['yarim'] . ' yarım gün resmî tatil var; tam günlerin '
            . $o['tam_hafta_ici'] . ' tanesi, yarım günlerin ' . $o['yarim_hafta_ici'] . ' tanesi hafta içine denk geliyor.') . '</p>';
    }
}
