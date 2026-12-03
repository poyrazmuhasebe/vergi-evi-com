<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\OranTablolari;
use App\Tools\Amortisman\Liste;

/**
 * Amortisman listesi kalemleri (VUK 333 vd.; app/tools/amortisman/data/liste.php — amortisman aracı ve oran sayfasıyla
 * aynı veri). Her satır (grup başlıkları dahil) bir belge: url <sayfa>#am-1-1-1. Faydalı ömür özette gösterilir (dosyadaki
 * sabit veri); oranlar dizinlenmez. Sıra no ("6.1", "1.1.1") yalnız noktalıysa kod sayılır (tek sayı "6" her şeye uyar).
 */
final class Amortisman implements Kaynak
{
    private const TABLO = 'amortisman';

    public function kod(): string
    {
        return 'tablo_amortisman';
    }

    public function grup(): string
    {
        return 'kayitlar';
    }

    public function imza(): string
    {
        return Y::dosyaImza(APP_PATH . '/tools/amortisman/data/liste.php', APP_PATH . '/tools/amortisman/Liste.php', __FILE__)
            . '|' . (Y::tabloSayfasi(self::TABLO)['imza'] ?? '-');
    }

    public function belgeler(): iterable
    {
        $sayfa = Y::tabloSayfasi(self::TABLO);
        if ($sayfa === null) {
            return [];
        }
        $ad = [];
        $out = [];
        foreach (Liste::satirlar() as $r) {
            $noHam = (string) $r['no'];
            $no = (string) preg_replace('/-\d+$/', '', $noHam);
            $ad[$no] ??= (string) $r['ad'];
            // Üst kalemler: "6.1.2" → "6.1", "6"
            $ust = [];
            for ($u = $no; str_contains($u, '.');) {
                $u = substr($u, 0, (int) strrpos($u, '.'));
                if (isset($ad[$u])) {
                    array_unshift($ust, Y::kisa($ad[$u], 70));
                }
            }
            $grup = $r['yil'] === null && $r['ozel'] === null;
            $ozet = $grup ? 'Amortisman listesi başlığı' : ($r['yil'] !== null ? 'Faydalı ömür ' . (int) $r['yil'] . ' yıl' : 'Yıllara göre özel oran');
            $out[] = [
                'id' => $noHam,
                'baslik' => Y::kisa($no . ' ' . $r['ad'], 110),
                'url' => $sayfa['url'] . '#' . OranTablolari::amortismanKimlik($noHam),
                'alanlar' => [(string) $r['ad'], 'amortisman faydalı ömür', '', implode(' ', $ust)],
                'kodlar' => str_contains($no, '.') ? [$no] : [],
                'ozet' => Y::kisa($ozet . ($ust ? ' · ' . implode(' › ', $ust) : '') . ' · VUK GT ' . $r['teblig']),
                'ust' => 'Amortisman listesi',
                'agirlik' => 0.5,
            ];
        }
        return $out;
    }
}
