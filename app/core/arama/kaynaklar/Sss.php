<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\RateWidgets;
use App\Core\Tools;

/**
 * Araç SSS'leri (aktif araçların tools.faq_json'u). Her soru bir belge: url /araclar/<slug>#sss-<n> (n: araç sayfasındaki
 * sıra, app/views/pages/tool.php ile aynı — RateWidgets::faq çıktısı, 1'den). Soru başlığı sayfadakiyle aynı (yer tutucu
 * çözülmüş); dizinlenen soru/cevap metninde yer tutucu DEĞERLERİ yoktur (rakam gürültüsü, bayatlama). Cevap ilk 600
 * karakteriyle düşük ağırlıklı alana, ilk cümlesi özete girer.
 */
final class Sss implements Kaynak
{
    public function kod(): string
    {
        return 'sss';
    }

    public function grup(): string
    {
        return 'sorular';
    }

    public function imza(): string
    {
        $h = hash_init('md5');
        hash_update($h, Y::dosyaImza(__FILE__));
        foreach (Tools::active() as $t) {
            hash_update($h, $t['id'] . '|' . $t['slug'] . '|' . ($t['updated_at'] ?? '') . '|' . md5((string) ($t['faq_json'] ?? '')) . "\n");
        }
        return hash_final($h);
    }

    public function belgeler(): iterable
    {
        $out = [];
        foreach (Tools::active() as $t) {
            $ham = json_decode((string) ($t['faq_json'] ?? ''), true);
            if (!is_array($ham) || !$ham) {
                continue;
            }
            // Sayfadaki sıra: RateWidgets::faq dizi olmayan öğeyi atlar; ham öğe aynı sırayla eşlenir
            $hamlar = array_values(array_filter($ham, 'is_array'));
            foreach (array_values(RateWidgets::faq($ham)) as $i => $f) {
                $soru = Y::duz((string) $f['q']);
                if ($soru === '') {
                    continue;
                }
                $cevapHam = Y::duz((string) ($hamlar[$i]['a'] ?? ''));
                $ilkCumle = preg_match('/^(.{20,}?[.!?])(\s|$)/u', $cevapHam, $m) ? $m[1] : $cevapHam;
                $out[] = [
                    'id' => $t['slug'] . '#' . ($i + 1),
                    'baslik' => $soru,
                    'url' => '/araclar/' . $t['slug'] . '#sss-' . ($i + 1),
                    'alanlar' => [Y::duz((string) ($hamlar[$i]['q'] ?? $soru)), '', '', (string) $t['name'], Y::kisa($cevapHam, 600)],
                    'kodlar' => [],
                    'ozet' => Y::kisa($ilkCumle),
                    'ust' => (string) $t['name'],
                    'agirlik' => 0.5,
                ];
            }
        }
        return $out;
    }
}
