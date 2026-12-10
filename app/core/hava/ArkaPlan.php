<?php
declare(strict_types=1);

namespace App\Core\Hava;

use App\Core\Media;

/**
 * Hava durumuna göre statik arka plan: hangi sayfada, hangi hava/vakit, hangi katmanlar.
 * Ayarlar: arka_plan (yok | ana | tum), arka_plan_hava (otomatik ya da kategori; yönetici önizlemesi), arka_plan_vakit
 * (otomatik | gunduz | gece). Sonuç sunucuda <html data-hava data-vakit> niteliğine ve gövde sonundaki katmanlara yazılır:
 * JS yok, animasyon yok.
 */
final class ArkaPlan
{
    /** Katman → media anahtarı. Görseller maske olarak kullanılır: yalnız şekil, renk CSS'ten (tema ve kontrast için). */
    public const GORSELLER = ['gunes' => 'arka-plan-gunes', 'ay' => 'arka-plan-ay', 'yildiz' => 'arka-plan-yildiz',
        'bulut' => 'arka-plan-bulut', 'yagmur' => 'arka-plan-yagmur', 'kar' => 'arka-plan-kar', 'sis' => 'arka-plan-sis',
        'simsek' => 'arka-plan-simsek'];

    /** @return null|array{hava: string, vakit: string} Kapsam dışında null (sayfaya hiçbir şey eklenmez). */
    public static function sayfa(string $yol, ?int $simdi = null): ?array
    {
        $kapsam = setting('arka_plan', 'yok');
        if (!($kapsam === 'tum' || ($kapsam === 'ana' && $yol === '/'))) {
            return null;
        }
        $simdi ??= time();
        $hava = setting('arka_plan_hava', 'otomatik');
        if (!in_array($hava, [...Durum::KATEGORILER, 'notr'], true)) {
            $hava = Durum::hava($simdi);
            Durum::gerekirsePlanla($simdi);
        }
        $vakit = setting('arka_plan_vakit', 'otomatik');
        if ($vakit !== 'gunduz' && $vakit !== 'gece') {
            $vakit = Durum::vakit($simdi);
        }
        return ['hava' => $hava, 'vakit' => $vakit];
    }

    /**
     * Çizilecek katmanlar (sınıf adları; arkadan öne). Yalnız gereken öğeler basılır: inmeyen maske görseli indirilmez.
     * b4/b5 geniş ekranda içerik sütununun dışındaki kenar boşluklarındaki bulutlardır (dar ekranda CSS gizler; görsel aynı bulut).
     * @return list<string>
     */
    public static function katmanlar(string $hava, string $vakit): array
    {
        $cisim = $vakit === 'gece' ? ['yildiz', 'ay'] : ['gunes'];
        return match ($hava) {
            'acik' => $cisim,
            'parcali' => [...$cisim, 'bulut b1', 'bulut b2', 'bulut b4'],
            'kapali' => ['bulut b1', 'bulut b2', 'bulut b3', 'bulut b4', 'bulut b5'],
            'sis' => ['sis'],
            'yagmur' => ['yagmur', 'bulut b1', 'bulut b2', 'bulut b4', 'bulut b5'],
            'kar' => ['kar', 'bulut b1', 'bulut b2', 'bulut b4', 'bulut b5'],
            'firtina' => ['yagmur', 'simsek', 'bulut b1', 'bulut b2', 'bulut b3', 'bulut b4', 'bulut b5'],
            default => [],
        };
    }

    /**
     * Panelden değiştirilmiş görseller: CSS değişkeni → adres. Varsayılan yollar arka-plan.css'te yazılı olduğundan
     * değişmemiş görsel için çıktı yok.
     * @return array<string, string>
     */
    public static function ozelGorseller(): array
    {
        $ozel = [];
        foreach (self::GORSELLER as $katman => $key) {
            $varsayilan = 'assets/img/arka-plan/' . $katman . '.svg';
            if (Media::find($key) && Media::relPath($key) !== $varsayilan) {
                $ozel['--ap-m-' . $katman] = Media::url($key);
            }
        }
        return $ozel;
    }
}
