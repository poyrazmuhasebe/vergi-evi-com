<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\OranTablolari;

/**
 * Tek Düzen Hesap Planı satırları (app/data/hesap_plani.php; OranTablolari::hesapPlani ile aynı veri). Her sınıf, grup ve
 * büyük defter hesabı bir belge: url <sayfa>#hp-<kod> (çapa render anında üretilir), kodlar ['600'] (aralık satırı
 * 170–177 tüm kodları taşır; sınıf kodu tek hane olduğundan kod sayılmaz). Satır listesi sayfada gerçekten basılan
 * çapalardan alınır (aralık satırında tek çapa).
 */
final class HesapPlani implements Kaynak
{
    private const TABLO = 'hesap-plani';

    public function kod(): string
    {
        return 'tablo_hesap_plani';
    }

    public function grup(): string
    {
        return 'kayitlar';
    }

    public function imza(): string
    {
        return Y::dosyaImza(APP_PATH . '/data/hesap_plani.php', __FILE__) . '|' . (Y::tabloSayfasi(self::TABLO)['imza'] ?? '-');
    }

    public function belgeler(): iterable
    {
        $sayfa = Y::tabloSayfasi(self::TABLO);
        if ($sayfa === null) {
            return [];
        }
        $capalar = OranTablolari::satirBasliklari(OranTablolari::render(self::TABLO));
        $ad = [];
        foreach (OranTablolari::hesapPlaniSatirlari() as [$kod, $isim]) {
            $ad[$kod] = Y::trBaslik($isim);
        }
        $out = [];
        $son = null;
        foreach (OranTablolari::hesapPlaniSatirlari() as [$kod, $isim, $seviye, , $not]) {
            $id = 'hp-' . $kod;
            if (!isset($capalar[$id])) {
                // Aralık satırının (170–177) devamı: kod önceki belgeye eklenir
                if ($son !== null) {
                    $out[$son]['kodlar'][] = $kod;
                }
                continue;
            }
            $sinif = $ad[substr($kod, 0, 1)] ?? '';
            $grupKod = substr($kod, 0, 2);
            $baglam = $seviye === 'sinif' ? [] : array_values(array_filter([
                substr($kod, 0, 1) . '. sınıf ' . $sinif,
                $seviye === 'hesap' && isset($ad[$grupKod]) ? $grupKod . ' ' . $ad[$grupKod] : '',
            ]));
            $baslik = $seviye === 'sinif' ? $kod . '. sınıf: ' . $ad[$kod] : $capalar[$id] . ' ' . $ad[$kod];
            $notMetni = trim((string) preg_replace('/\[DOĞRULA:?\s*([^\]]*)\]/u', '', (string) $not));
            $out[$kod] = [
                'id' => $kod,
                'baslik' => $baslik,
                'url' => $sayfa['url'] . '#' . $id,
                'alanlar' => [$ad[$kod], 'hesap planı hesabı', '', implode(' ', $baglam), $notMetni],
                'kodlar' => $seviye === 'sinif' ? [] : [$kod],
                'ozet' => Y::kisa(implode(' › ', array_merge(['Tek Düzen Hesap Planı'], $baglam))),
                'ust' => 'Tek Düzen Hesap Planı',
                'agirlik' => $seviye === 'hesap' ? 0.6 : 0.7,
            ];
            $son = $kod;
        }
        return array_values($out);
    }
}
