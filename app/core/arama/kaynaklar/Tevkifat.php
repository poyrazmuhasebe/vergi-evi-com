<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Tools\Tevkifatkodu\Rehber;

/**
 * KDV tevkifat kodları (601–627 kısmi, 801–825 tam; App\Tools\Tevkifatkodu\Rehber::liste — KDV Tevkifatı aracıyla aynı
 * kaynak). Her kod bir belge: kodlar ['601'], url aracın sonuç adresi /araclar/<slug>?q=<kod> (sayı kod öneki: tam kod tek
 * satır). Araç pasifse boş.
 */
final class Tevkifat implements Kaynak
{
    public function kod(): string
    {
        return 'tevkifat';
    }

    public function grup(): string
    {
        return 'kayitlar';
    }

    public function imza(): string
    {
        return Y::dosyaImza(APP_PATH . '/tools/tevkifatkodu/Rehber.php', APP_PATH . '/tools/kdvtevkifat/Calculator.php', __FILE__)
            . '|' . (Y::aracAdresi('tevkifatkodu')['imza'] ?? '-');
    }

    public function belgeler(): iterable
    {
        $arac = Y::aracAdresi('tevkifatkodu');
        if ($arac === null) {
            return [];
        }
        $out = [];
        foreach (Rehber::liste() as $r) {
            $tur = $r['tam'] ? 'Tam tevkifat' : 'Kısmi tevkifat';
            $out[] = [
                'id' => $r['kod'],
                'baslik' => Y::kisa($r['kod'] . ' ' . $r['aciklama'], 110),
                'url' => $arac['url'] . '?q=' . rawurlencode($r['kod']),
                'alanlar' => [$r['aciklama'], 'kdv tevkifat kodu ' . $r['soz'], '', $tur, $r['kisa']],
                'kodlar' => [$r['kod']],
                'ozet' => Y::kisa($tur . ' ' . $r['oran'] . '/10' . ($r['bolum'] !== '' ? ' · KDV GUT ' . $r['bolum'] : '') . ($r['kisa'] !== '' ? ' · ' . $r['kisa'] : '')),
                'ust' => 'KDV tevkifat kodları',
                'agirlik' => 0.8,
            ];
        }
        return $out;
    }
}
