<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\GuncellemeHatasi;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\RgFihrist;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Tablo;

/**
 * B SINIFI (YALNIZ ÖNERİ) — Yeniden değerleme oranı (VUK mük. 298/B) → yeniden_degerleme_oranlari["YYYY"].yil.
 * Oran hukuken GİB'in VUK Genel Tebliğiyle RG'de ilan edilir (2026: Sıra No 599, RG 24.11.2026/33440):
 *   fihrist başlığı tam "Vergi Usul Kanunu Genel Tebliği (Sıra No: N)" olan .htm bağlantısı (…'nde Değişiklik… başlıkları atlanır) →
 *   metin: "… yeniden değerleme oranı 2026 yılı için % 27,83 (yirmi yedi virgül seksen üç) olarak tespit edilmiştir."
 * Yıl satırının geçici dönem oranları (g1–g3) korunur, yalnız 'yil' önerilir; "yilDurum" (tebliğ bekleniyor) işareti kaldırılır.
 */
final class RgYenidenDegerleme extends RgKaynagi
{
    public const PARAM = 'yeniden_degerleme_oranlari';
    public const BASLIK = '/^Vergi Usul Kanunu Genel Tebliği\s*\(\s*Sıra\s+No\s*:\s*(\d+)\s*\)$/iu';
    public const DESENLER = [
        '/yeniden değerleme oranı,?\s*(\d{4})\s*yılı için\s*%\s*(\d{1,3}(?:,\d{1,2})?)\s*(?:\([^)]{1,80}\)\s*)?olarak tespit edilmiştir/iu',
        '/(\d{4})\s*yılı için yeniden değerleme oranı\s*%\s*(\d{1,3}(?:,\d{1,2})?)\s*(?:\([^)]{1,80}\)\s*)?olarak tespit edilmiştir/iu',
    ];
    public const ARALIK = [0.0, 300.0];
    private const AZAMI_METIN = 3;

    public function kod(): string
    {
        return 'rg_yeniden_degerleme';
    }

    public function ad(): string
    {
        return 'Yeniden değerleme oranı (VUK Genel Tebliği)';
    }

    public function aciklama(): string
    {
        return 'Resmî Gazete fihristinde Vergi Usul Kanunu Genel Tebliği arar; metinde yılın yeniden değerleme oranı ilan edilmişse yeniden değerleme tablosunun o yılına öneri olarak ekler (geçici dönem oranları korunur).';
    }

    public function kategori(): string
    {
        return 'Endeks';
    }

    public function siklik(): string
    {
        return 'günlük';
    }

    public function parametreler(): array
    {
        return [self::PARAM];
    }

    public function araclar(): array
    {
        return ['yeniden-degerleme-hesaplama'];
    }

    public function sorgula(Istemci $http): Sonuc
    {
        [$kayitlar, $not, $hicYok] = self::tara($http);
        if ($hicYok) {
            return Sonuc::hata('Resmî Gazete fihristi okunamadı. ' . $not);
        }
        $adaylar = array_values(array_filter($kayitlar, static fn ($k) => preg_match(self::BASLIK, $k['baslik']) === 1
            && str_ends_with(strtolower($k['url']), '.htm')));
        if ($adaylar === []) {
            return Sonuc::guncel('Yeni Vergi Usul Kanunu Genel Tebliği yok. ' . $not);
        }
        $metinler = [];
        foreach (array_slice($adaylar, 0, self::AZAMI_METIN) as $k) {
            try {
                $metinler[] = [$k, RgFihrist::metin($http, $k['url'])];
            } catch (IstemciHatasi $e) {
                return Sonuc::hata('VUK Genel Tebliği metni okunamadı: ' . $e->getMessage());
            }
        }
        return self::coz($metinler, self::mevcutTablo(), $not);
    }

    /** Bugün yürürlükteki tablo (Dogrulayici'nin karşılaştırdığı yer); okunamazsa []. */
    public static function mevcutTablo(): array
    {
        try {
            $depo = new Depo();
            $metin = $depo->oku($depo->tabloHedefi(self::PARAM));
            return $metin === null ? [] : Tablo::harita(...Tablo::coz($metin));
        } catch (GuncellemeHatasi) {
            return [];
        }
    }

    /**
     * @param array<int, array{0: array{baslik: string, url: string, tarih: string}, 1: string}> $metinler
     * @param array<string, mixed> $tablo mevcut tablo (yıl => satır)
     */
    public static function coz(array $metinler, array $tablo, string $not = ''): Sonuc
    {
        $degs = [];
        $yilBugun = (int) substr(RgFihrist::bugun(), 0, 4);
        foreach ($metinler as [$k, $metin]) {
            $m = null;
            foreach (self::DESENLER as $desen) {
                if (preg_match($desen, $metin, $m)) {
                    break;
                }
                $m = null;
            }
            if ($m === null || ($oran = self::oran($m[2])) === null) {
                continue;
            }
            $yil = (int) $m[1];
            if ($yil < $yilBugun - 1 || $yil > $yilBugun) {
                continue;
            }
            preg_match(self::BASLIK, $k['baslik'], $b);
            $satir = is_array($tablo[(string) $yil] ?? null) ? $tablo[(string) $yil] : [];
            unset($satir['yilDurum']);
            $satir['yil'] = $oran;
            $acik = 'VUK Genel Tebliği (Sıra No: ' . ($b[1] ?? '?') . '), RG ' . self::trTarih($k['tarih']) . ' — ' . $k['url'];
            $d = Sonuc::tabloSatiri(self::PARAM, (string) $yil, $satir, $acik, false, self::ARALIK);
            $d['neden'] = 'Oran tebliğ metninden düzenli ifadeyle okundu; yalnız yıl sonu oranı (yil) önerilir, geçici dönem oranları korunur.';
            $degs[(string) $yil] = $d;
        }
        if ($degs === []) {
            return Sonuc::guncel('Tebliğlerde yeniden değerleme oranı ilanı yok. ' . $not);
        }
        return Sonuc::veriler(array_values($degs), trim($not));
    }
}
