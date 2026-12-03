<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\OranTablolari;
use App\Core\Yiufe;

/**
 * TÜFE (2025=100) ve Yİ-ÜFE (2003=100) endeks sayfaları: yıl satırları ("TÜFE 2026 aylık endeksleri" → #tufe-2026) ve son
 * 24 yayımlanmış ayın başlıkları ("Ekim 2026 TÜFE" → #tufe-2026). Endeks DEĞERLERİ dizinlenmez (rakamlar gürültü; değer
 * sayfada güncel kaynaktan okunur). Yayımlanmamış ay belge olmaz.
 */
final class Endeks implements Kaynak
{
    private const AY_SAYISI = 24;
    /** tablo => [kısa ad, arama anahtarı] */
    private const SERILER = [
        'tufe' => ['TÜFE', 'tüketici fiyat endeksi enflasyon tüfe'],
        'yiufe' => ['Yİ-ÜFE', 'yurt içi üretici fiyat endeksi yi-üfe üfe enflasyon'],
    ];

    public function kod(): string
    {
        return 'tablo_endeks';
    }

    public function grup(): string
    {
        return 'sayfalar';
    }

    /** @return array<string, float> "YYYY-AA" => endeks (yalnız yayımlanmış aylar, artan) */
    private function seri(string $tablo): array
    {
        return $tablo === 'tufe' ? OranTablolari::tufeTablosu() : Yiufe::all();
    }

    public function imza(): string
    {
        $s = [];
        foreach (array_keys(self::SERILER) as $t) {
            $seri = $this->seri($t);
            $s[] = (Y::tabloSayfasi($t)['imza'] ?? '-') . '|' . array_key_last($seri) . '|' . count($seri);
        }
        return Y::dosyaImza(__FILE__) . '|' . implode(',', $s);
    }

    public function belgeler(): iterable
    {
        $out = [];
        foreach (self::SERILER as $tablo => [$ad, $anahtar]) {
            $sayfa = Y::tabloSayfasi($tablo);
            $seri = $this->seri($tablo);
            if ($sayfa === null || !$seri) {
                continue;
            }
            $yillar = [];
            foreach (array_keys($seri) as $ay) {
                $yillar[(int) substr($ay, 0, 4)][] = Yiufe::AYLAR[(int) substr($ay, 5, 2) - 1];
            }
            krsort($yillar);
            foreach ($yillar as $yil => $aylar) {
                $out[] = [
                    'id' => $tablo . '-' . $yil,
                    'baslik' => $ad . ' ' . $yil . ' aylık endeksleri',
                    'url' => $sayfa['url'] . '#' . $tablo . '-' . $yil,
                    'alanlar' => [$ad . ' ' . $yil, $anahtar, '', $sayfa['baslik'], '', '', implode(' ', $aylar)],
                    'kodlar' => [],
                    'ozet' => Y::kisa($sayfa['baslik'] . ' · ' . $yil . ': ' . (count($aylar) === 12 ? '12 ay' : $aylar[0] . '–' . end($aylar))),
                    'ust' => $sayfa['baslik'],
                    'agirlik' => 0.7,
                ];
            }
            foreach (array_slice(array_reverse(array_keys($seri)), 0, self::AY_SAYISI) as $ay) {
                $yil = substr($ay, 0, 4);
                $etiket = Yiufe::label($ay);
                $out[] = [
                    'id' => $tablo . '-' . $ay,
                    'baslik' => $etiket . ' ' . $ad,
                    'url' => $sayfa['url'] . '#' . $tablo . '-' . $yil,
                    'alanlar' => [$etiket . ' ' . $ad, $anahtar, '', $sayfa['baslik']],
                    'kodlar' => [],
                    'ozet' => Y::kisa($sayfa['baslik'] . ' · ' . $etiket . ' endeksi (' . $yil . ' satırı)'),
                    'ust' => $sayfa['baslik'],
                    'agirlik' => 0.8,
                ];
            }
        }
        return $out;
    }
}
