<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\OranTablolari;

/**
 * Ticaret sicili harçları sayfasının tablo kalemleri ({{tablo:ts-harclar|ts-belge|ts-ttsg|ts-oda}}; şirket kuruluş masrafı
 * aracının parametreleri). Kalemler sayfada basılan satırlardan okunur (çapa = satır kimliği, ör. #tsh-kurulus); tutar
 * dizinlenmez.
 */
final class TicaretSicili implements Kaynak
{
    /** tablo => [belge adı eki, arama anahtarı] */
    private const TABLOLAR = [
        'ts-harclar' => ['ticaret sicili tescil harcı', 'ticaret sicili harcı tescil harç'],
        'ts-belge' => ['ticaret sicili belge harcı', 'ticaret sicili belge harcı'],
        'ts-ttsg' => ['TTSG ilan ücreti', 'ticaret sicili gazetesi ilan ücreti'],
        'ts-oda' => ['İTO hizmet ücreti', 'istanbul ticaret odası oda ücreti'],
    ];

    public function kod(): string
    {
        return 'tablo_ticaret_sicili';
    }

    public function grup(): string
    {
        return 'kayitlar';
    }

    public function imza(): string
    {
        $s = [];
        foreach (array_keys(self::TABLOLAR) as $t) {
            $s[] = Y::tabloSayfasi($t)['imza'] ?? '-';
        }
        return Y::dosyaImza(APP_PATH . '/core/OranTablolari.php', __FILE__) . '|' . implode(',', $s);
    }

    public function belgeler(): iterable
    {
        $out = [];
        foreach (self::TABLOLAR as $tablo => [$ek, $anahtar]) {
            $sayfa = Y::tabloSayfasi($tablo);
            if ($sayfa === null) {
                continue;
            }
            foreach (OranTablolari::satirBasliklari(OranTablolari::render($tablo)) as $id => $etiket) {
                $out[] = [
                    'id' => $id,
                    'baslik' => Y::kisa($etiket, 90) . ' · ' . $ek,
                    'url' => $sayfa['url'] . '#' . $id,
                    'alanlar' => [$etiket, $anahtar, '', $sayfa['baslik']],
                    'kodlar' => [],
                    'ozet' => Y::kisa($sayfa['baslik'] . ' · ' . $ek),
                    'ust' => $sayfa['baslik'],
                    'agirlik' => 0.7,
                ];
            }
        }
        return $out;
    }
}
