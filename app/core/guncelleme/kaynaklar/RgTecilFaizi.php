<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\RgFihrist;
use App\Core\Guncelleme\Sonuc;
use App\Core\Tax;

/**
 * B SINIFI (YALNIZ ÖNERİ) — Tecil faizi (6183 s.K. md. 48) → vergi_tecil_faizi (yeni dönem); sgk_tecil_faizi aynı oranla öneri:
 * 5510 md. 88 gereği SGK alacaklarında 6183 uygulanır ve md. 48 (tecil) istisna değildir — Kurum aynı oranı uygular (Seri: C No: 9'daki
 * 48 → 39 indirimi ve Seri: B No: 20'deki geçici %29 da SGK'da uygulandı). Yine de yönetici Kurum duyurusuyla karşılaştırıp onaylar.
 * Kaynak: RG fihristindeki "Tahsilat Genel Tebliği (Seri: C Sıra No: N)" bağlantısı (.htm) → tebliğ metni:
 *   "… yıllık %39 olarak uygulanmakta olan tecil faizi oranı bu Tebliğin yayımı tarihinden itibaren yıllık %29 olarak belirlenmiştir."
 *   "Bu Tebliğ yayımı tarihinde yürürlüğe girer." → valid_from = RG tarihi (bulunamazsa yine RG tarihi, gerekçeye not düşülür).
 * Metindeki "uygulanmakta olan" oran o günkü parametre değeriyle karşılaştırılır; tutmazsa gerekçeye eklenir.
 */
final class RgTecilFaizi extends RgKaynagi
{
    public const VERGI = 'vergi_tecil_faizi';
    public const SGK = 'sgk_tecil_faizi';
    public const BASLIK = '/Tahsilat Genel Tebliği\s*\(\s*Seri\s*:\s*C\s+Sıra\s+No\s*:\s*(\d+)\s*\)/iu';
    public const YENI = '/tecil faizi oranı\b.{0,250}?yıllık\s*%\s*(\d{1,3}(?:,\d{1,2})?)\s*(?:\([^)]{1,60}\)\s*)?olarak belirlenmiştir/iu';
    public const ESKI = '/yıllık\s*%\s*(\d{1,3}(?:,\d{1,2})?)\s*(?:\([^)]{1,60}\)\s*)?olarak uygulanmakta olan tecil faizi/iu';
    public const ARALIK = [5.0, 100.0];
    private const AZAMI_METIN = 2;

    public function kod(): string
    {
        return 'rg_tecil_faizi';
    }

    public function ad(): string
    {
        return 'Tecil faizi oranı (Tahsilat Genel Tebliği)';
    }

    public function aciklama(): string
    {
        return 'Resmî Gazete fihristinde Tahsilat Genel Tebliği (Seri: C) arar, tebliğ metninden yeni tecil faizi oranını okur ve vergi dairesi tecil faizine yeni dönem önerir. SGK tecil faizi aynı oranla önerilir; SGK duyurusuyla teyit edilmeden onaylanmamalıdır.';
    }

    public function kategori(): string
    {
        return 'Faiz';
    }

    public function parametreler(): array
    {
        return [self::VERGI, self::SGK];
    }

    public function araclar(): array
    {
        return ['tecil-faizi-hesaplama', 'sgk-borcu-taksitlendirme-hesaplama'];
    }

    public function sorgula(Istemci $http): Sonuc
    {
        [$kayitlar, $not, $hicYok] = self::tara($http);
        if ($hicYok) {
            return Sonuc::hata('Resmî Gazete fihristi okunamadı. ' . $not);
        }
        $adaylar = array_values(array_filter($kayitlar, static fn ($k) => preg_match(self::BASLIK, $k['baslik']) === 1));
        if ($adaylar === []) {
            return Sonuc::guncel('Yeni Tahsilat Genel Tebliği (Seri: C) yok. ' . $not);
        }
        $metinler = [];
        foreach (array_slice($adaylar, 0, self::AZAMI_METIN) as $k) {
            if (!str_ends_with(strtolower($k['url']), '.htm')) {
                $metinler[] = [$k, null];
                continue;
            }
            try {
                $metinler[] = [$k, RgFihrist::metin($http, $k['url'])];
            } catch (IstemciHatasi $e) {
                return Sonuc::hata('Tahsilat Genel Tebliği metni okunamadı: ' . $e->getMessage());
            }
        }
        return self::coz($metinler, $not);
    }

    /**
     * @param array<int, array{0: array{baslik: string, url: string, tarih: string}, 1: ?string}> $metinler [fihrist kaydı, düz metin|null]
     */
    public static function coz(array $metinler, string $not = ''): Sonuc
    {
        $degs = [];
        $notlar = [];
        foreach ($metinler as [$k, $metin]) {
            preg_match(self::BASLIK, $k['baslik'], $b);
            $ad = 'Tahsilat Genel Tebliği (Seri: C Sıra No: ' . ($b[1] ?? '?') . ')';
            if ($metin === null) {
                $notlar[] = $ad . ' metni PDF; elle incelenmeli (' . $k['url'] . ').';
                continue;
            }
            if (!preg_match(self::YENI, $metin, $m) || ($oran = self::oran($m[1])) === null) {
                $notlar[] = $ad . ' tecil faizi oranı içermiyor.';
                continue;
            }
            $neden = ['Oran tebliğ metninden düzenli ifadeyle okundu.'];
            if (!preg_match('/yayımı tarihinde yürürlüğe girer/iu', $metin)) {
                $neden[] = 'Yürürlük hükmü "yayımı tarihinde" değil ya da okunamadı; önerilen tarih RG tarihi, metinden teyit edin.';
            }
            if (preg_match(self::ESKI, $metin, $e) && ($eski = self::oran($e[1])) !== null) {
                $onceki = (new \DateTimeImmutable($k['tarih']))->modify('-1 day');
                $mevcut = Tax::getAt(self::VERGI, $onceki);
                if ($mevcut !== '' && abs((float) $mevcut - $eski) > 0.0001) {
                    $neden[] = 'Tebliğdeki önceki oran (%' . Sonuc::sayi($eski) . ') parametredeki önceki değerle (%' . $mevcut . ') aynı değil.';
                }
            }
            $acik = $ad . ', RG ' . self::trTarih($k['tarih']) . ', 6183 md. 48 — ' . $k['url'];
            $d = Sonuc::deger(self::VERGI, Sonuc::sayi($oran), $k['tarih'], $acik, false, self::ARALIK);
            $d['neden'] = implode(' ', $neden);
            $s = Sonuc::deger(self::SGK, Sonuc::sayi($oran), $k['tarih'], $acik . ' (vergi dairesi oranı)', false, self::ARALIK);
            $s['neden'] = 'SGK, 5510 md. 88 gereği aynı oranı uygular; Kurum duyurusuyla karşılaştırın.';
            $degs[] = $d;
            $degs[] = $s;
        }
        $mesaj = trim(implode(' ', $notlar) . ' ' . $not);
        return $degs === [] ? Sonuc::guncel('Yeni tecil faizi oranı yok. ' . $mesaj) : Sonuc::veriler($degs, $mesaj);
    }
}
