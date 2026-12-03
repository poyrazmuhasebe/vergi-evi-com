<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\OranTablolari;

/**
 * Parametre merkezi parametreleri (app/data/parametre_dayanak.php beyaz listesi; sayfada gerçekten basılan satırlar —
 * başka ayar grubundaki anahtar OranTablolari::parametreler'de zaten elenir). Etiket → <sayfa>#p-<anahtar>.
 * DEĞER DİZİNLENMEZ ve özette de yer almaz (OG/panel değişince bayatlamasın; değer sayfada güncel). Dayanaktaki mevzuat
 * atıfları kod olarak ('gvk 103', '6183 51'); dayanak metni sayılardan arındırılır (RG sayısı/tarihi gürültü).
 */
final class Parametre implements Kaynak
{
    private const TABLO = 'parametreler';

    public function kod(): string
    {
        return 'parametre';
    }

    public function grup(): string
    {
        return 'sayfalar';
    }

    public function imza(): string
    {
        return Y::dosyaImza(APP_PATH . '/data/parametre_dayanak.php', __FILE__) . '|' . (Y::tabloSayfasi(self::TABLO)['imza'] ?? '-');
    }

    public function belgeler(): iterable
    {
        $sayfa = Y::tabloSayfasi(self::TABLO);
        if ($sayfa === null) {
            return [];
        }
        $basilan = OranTablolari::satirBasliklari(OranTablolari::render(self::TABLO));
        $out = [];
        foreach (OranTablolari::parametreListesi() as $key => [$konu, $ad, , $dayanak, $guncelleme]) {
            $id = OranTablolari::parametreKimlik((string) $key);
            if (!isset($basilan[$id])) {
                continue;
            }
            $out[] = [
                'id' => (string) $key,
                'baslik' => (string) $ad,
                'url' => $sayfa['url'] . '#' . $id,
                'alanlar' => [(string) $ad, 'parametre', '', (string) $konu,
                    trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[\d\/.,;:()–-]+/u', ' ', (string) $dayanak)))],
                'kodlar' => Y::mevzuatKodlari((string) $dayanak),
                'ozet' => Y::kisa($konu . ' · Dayanak: ' . $dayanak . ' · Güncelleme: ' . $guncelleme),
                'ust' => $sayfa['baslik'],
                'agirlik' => 0.7,
            ];
        }
        return $out;
    }
}
