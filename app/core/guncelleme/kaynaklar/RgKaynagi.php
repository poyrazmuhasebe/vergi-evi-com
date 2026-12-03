<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\RgFihrist;

/**
 * Resmî Gazete fihristinden okuyan B sınıfı (YALNIZ ÖNERİ) kaynakların ortak tabanı (soyut: KaynakKaydi listelemez).
 * Değer fihrist BAŞLIĞINDAN ya da .htm tebliğ metninden düzenli ifadeyle alınır → otomatikUygunMu() false; her değişiklik
 * "onay bekliyor" önerisidir. Son RgFihrist::GUN gün taranır (kaçırılan günler yakalanır); değişmeyen değerleri Dogrulayici atar.
 */
abstract class RgKaynagi implements Kaynak
{
    public function otomatikUygunMu(): bool
    {
        return false;
    }

    public function siklik(): string
    {
        return 'günlük';
    }

    public function kaynakUrl(): string
    {
        return 'https://www.resmigazete.gov.tr/';
    }

    /**
     * Son günlerin fihrist kayıtları (yeniden eskiye) + tarama notu.
     * @return array{0: array<int, array{baslik: string, url: string, tarih: string}>, 1: string, 2: bool} [kayıtlar, not, hiç okunamadı mı]
     */
    protected static function tara(Istemci $http): array
    {
        $r = RgFihrist::sonGunler($http);
        $kayitlar = [];
        foreach ($r['gunler'] as $liste) {
            array_push($kayitlar, ...$liste);
        }
        $not = 'Resmî Gazete son ' . count($r['gunler']) . ' gün tarandı';
        if ($r['eksik'] !== []) {
            $not .= ' (' . count($r['eksik']) . ' gün okunamadı: ' . implode(', ', array_map([self::class, 'trTarih'], $r['eksik'])) . ')';
        }
        return [$kayitlar, $not . '.', $r['gunler'] === []];
    }

    /** "3,2" / "29" → float; geçersizse null. */
    protected static function oran(string $s): ?float
    {
        $s = trim($s);
        return preg_match('/^\d{1,3}(,\d{1,4})?$/', $s) ? (float) str_replace(',', '.', $s) : null;
    }

    protected static function trTarih(string $ymd): string
    {
        return substr($ymd, 8, 2) . '.' . substr($ymd, 5, 2) . '.' . substr($ymd, 0, 4);
    }
}
