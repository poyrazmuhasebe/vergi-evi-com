<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\OranTablolari;

/**
 * Damga Vergisi Kanunu (1) sayılı tablo kalemleri (app/data/damga_tablo_1.php; oran sayfasıyla aynı veri). Her kâğıt bir
 * belge: url <sayfa>#dv-i-a-2; bağlam bölüm başlıkları. Oran/tutar dizinlenmez (nispi oranlar parametreden değişir).
 */
final class Damga implements Kaynak
{
    private const TABLO = 'damga-1';

    public function kod(): string
    {
        return 'tablo_damga';
    }

    public function grup(): string
    {
        return 'kayitlar';
    }

    public function imza(): string
    {
        return Y::dosyaImza(APP_PATH . '/data/damga_tablo_1.php', __FILE__) . '|' . (Y::tabloSayfasi(self::TABLO)['imza'] ?? '-');
    }

    public function belgeler(): iterable
    {
        $sayfa = Y::tabloSayfasi(self::TABLO);
        if ($sayfa === null) {
            return [];
        }
        $basliklar = [];
        $out = [];
        foreach (OranTablolari::damgaVerisi()['satirlar'] as $r) {
            if ($r[0] === 'b') {
                // "I. …" ana bölüm, "A. …" alt bölüm: ana bölüm gelince alt bölüm sıfırlanır
                $basliklar = preg_match('/^[IVX]+\./u', (string) $r[1]) ? [(string) $r[1]] : [$basliklar[0] ?? '', (string) $r[1]];
                $basliklar = array_values(array_filter($basliklar));
                continue;
            }
            [$no, $ad] = $r;
            $out[] = [
                'id' => (string) $no,
                'baslik' => Y::kisa((string) $ad, 110),
                'url' => $sayfa['url'] . '#' . OranTablolari::damgaKimlik((string) $no),
                'alanlar' => [(string) $ad, 'damga vergisi', '', implode(' ', $basliklar)],
                'kodlar' => [],
                'ozet' => Y::kisa('Damga vergisi (1) sayılı tablo ' . $no . ($basliklar ? ' · ' . implode(' › ', $basliklar) : '')),
                'ust' => 'Damga vergisi oranları',
                'agirlik' => 0.6,
            ];
        }
        return $out;
    }
}
