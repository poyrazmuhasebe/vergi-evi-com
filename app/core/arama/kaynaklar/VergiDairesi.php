<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;

/**
 * Vergi daireleri (app/tools/vergidairesi/data.php, GİB listesi; Vergi Dairesi Kodları aracıyla aynı veri). Her daire bir
 * belge: kodlar ['034254'], url aracın mevcut sonuç adresi /araclar/<slug>?q=<kod> (tam kod tek daireyi getirir). Araç pasifse
 * kaynak boştur. Telefon/adres yok (kurum numaraları ayrı kaynak: Kurum).
 */
final class VergiDairesi implements Kaynak
{
    public function kod(): string
    {
        return 'vergi_dairesi';
    }

    public function grup(): string
    {
        return 'kayitlar';
    }

    public function imza(): string
    {
        return Y::dosyaImza(APP_PATH . '/tools/vergidairesi/data.php', __FILE__) . '|' . (Y::aracAdresi('vergidairesi')['imza'] ?? '-');
    }

    public function belgeler(): iterable
    {
        $arac = Y::aracAdresi('vergidairesi');
        if ($arac === null) {
            return [];
        }
        $out = [];
        foreach (require APP_PATH . '/tools/vergidairesi/data.php' as [$kod, $ad, $il, $not]) {
            $out[] = [
                'id' => (string) $kod,
                'baslik' => $ad . ' (' . $kod . ')',
                'url' => $arac['url'] . '?q=' . rawurlencode((string) $kod),
                'alanlar' => [(string) $ad, 'vergi dairesi kodu', '', (string) $il, (string) $not],
                'kodlar' => [(string) $kod],
                'ozet' => Y::kisa($il . ' · vergi dairesi kodu ' . $kod . ($not !== '' ? ' · ' . $not : '')),
                'ust' => (string) $il,
                'agirlik' => 0.7,
            ];
        }
        return $out;
    }

}
