<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Tools\Sgkcikis\Kodlar;

/**
 * SGK işten çıkış (ayrılış) kodları (App\Tools\Sgkcikis\Kodlar::liste). Her kod bir belge: kodlar ['04'] + dayanaktaki
 * mevzuat atfı ('4857 17'), url aracın sonuç adresi /araclar/<slug>?q=<kod>. Araç pasifse boş.
 */
final class SgkCikis implements Kaynak
{
    public function kod(): string
    {
        return 'sgk_cikis';
    }

    public function grup(): string
    {
        return 'kayitlar';
    }

    public function imza(): string
    {
        return Y::dosyaImza(APP_PATH . '/tools/sgkcikis/Kodlar.php', __FILE__) . '|' . (Y::aracAdresi('sgkcikis')['imza'] ?? '-');
    }

    public function belgeler(): iterable
    {
        $arac = Y::aracAdresi('sgkcikis');
        if ($arac === null) {
            return [];
        }
        $out = [];
        foreach (Kodlar::liste() as $r) {
            $kaldirildi = !empty($r['kaldirildi']);
            $out[] = [
                'id' => (string) $r['kod'],
                'baslik' => Y::kisa($r['kod'] . ' ' . $r['baslik'] . ($kaldirildi ? ' (kaldırıldı)' : ''), 110),
                'url' => $arac['url'] . '?q=' . rawurlencode((string) $r['kod']),
                'alanlar' => [(string) $r['baslik'], 'sgk işten çıkış kodu ' . $r['soz'], '', '', (string) $r['aciklama']],
                'kodlar' => array_values(array_unique(array_merge([(string) $r['kod']], Y::mevzuatKodlari((string) $r['dayanak'])))),
                'ozet' => Y::kisa((string) $r['aciklama'] . ($r['dayanak'] !== '' ? ' · ' . $r['dayanak'] : '')),
                'ust' => 'SGK işten çıkış kodları',
                'agirlik' => 0.8,
            ];
        }
        return $out;
    }
}
