<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Sonuc;

/**
 * B SINIFI (YALNIZ ÖNERİ) — Gecikme zammı oranı (6183 s.K. md. 51) → gecikme_zammi_aylik (yeni dönem) + gecikmezammi_oran_tarihcesi (yeni satır).
 * Kaynak: RG günlük fihristi (windows-1254); oran Cumhurbaşkanı Kararı BAŞLIĞINDAN okunur, örn. (27.11.2026, 12028 s. CK):
 *   "… Gecikme Zammı Oranının, Her Ay İçin Ayrı Ayrı Uygulanmak Üzere %3,2 Olarak Belirlenmesi Hakkında Karar (Karar Sayısı: 12028)"
 * Yürürlük tarihi kararın PDF metnindedir (ayrıştırılmaz): RG tarihi önerilir, yönetici karar metninden teyit eder → her zaman öneri.
 */
final class RgGecikmeZammi extends RgKaynagi
{
    public const PARAM = 'gecikme_zammi_aylik';
    public const TARIHCE = 'gecikmezammi_oran_tarihcesi';
    public const DESEN = '/Gecikme Zammı Oranının.{0,200}?%\s*(\d{1,2}(?:,\d{1,4})?)\s*Olarak Belirlenmesi Hakkında Karar(?:\s*\(Karar Sayısı:\s*(\d+)\))?/iu';
    public const ARALIK = [0.5, 10.0];

    public function kod(): string
    {
        return 'rg_gecikme_zammi';
    }

    public function ad(): string
    {
        return 'Gecikme zammı oranı (Resmî Gazete)';
    }

    public function aciklama(): string
    {
        return 'Resmî Gazete fihristinde gecikme zammı oranını belirleyen Cumhurbaşkanı Kararı başlığını arar; oranı yeni dönem olarak önerir. Yürürlük tarihi karar metninden teyit edilmelidir.';
    }

    public function kategori(): string
    {
        return 'Faiz';
    }

    public function parametreler(): array
    {
        return [self::PARAM, self::TARIHCE];
    }

    public function araclar(): array
    {
        return ['gecikme-zammi-hesaplama', 'pismanlik-zammi-hesaplama'];
    }

    public function sorgula(Istemci $http): Sonuc
    {
        [$kayitlar, $not, $hicYok] = self::tara($http);
        if ($hicYok) {
            return Sonuc::hata('Resmî Gazete fihristi okunamadı. ' . $not);
        }
        return self::coz($kayitlar, $not);
    }

    /** @param array<int, array{baslik: string, url: string, tarih: string}> $kayitlar */
    public static function coz(array $kayitlar, string $not = ''): Sonuc
    {
        $degs = [];
        foreach ($kayitlar as $k) {
            if (!preg_match(self::DESEN, $k['baslik'], $m)) {
                continue;
            }
            $oran = self::oran($m[1]);
            if ($oran === null) {
                continue;
            }
            $kaynak = ($m[2] ?? '') !== '' ? $m[2] . ' sayılı Cumhurbaşkanı Kararı' : 'Cumhurbaşkanı Kararı';
            $acik = $kaynak . ' (RG ' . self::trTarih($k['tarih']) . '), 6183 md. 51 — ' . $k['url'];
            $neden = 'Oran RG fihrist başlığından okundu; yürürlük tarihi (önerilen: RG tarihi) karar metninden teyit edilmeli.';
            $d = Sonuc::deger(self::PARAM, Sonuc::sayi($oran), $k['tarih'], $acik, false, self::ARALIK);
            $d['neden'] = $neden;
            $t = Sonuc::tabloSatiri(self::TARIHCE, $k['tarih'], [$k['tarih'], $oran], $acik, false, self::ARALIK);
            $t['neden'] = $neden;
            $degs[] = $d;
            $degs[] = $t;
        }
        if ($degs === []) {
            return Sonuc::guncel('Yeni gecikme zammı kararı yok. ' . $not);
        }
        return Sonuc::veriler($degs, trim($not));
    }
}
