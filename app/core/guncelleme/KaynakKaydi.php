<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Kaynak (adaptör) listesi. app/core/guncelleme/kaynaklar/*.php klasörü taranır: her dosya App\Core\Guncelleme\Kaynaklar\<DosyaAdı>
 * sınıfını tanımlar ve Kaynak arayüzünü uygular. YENİ KAYNAK = o klasöre tek dosya; başka hiçbir yere kayıt gerekmez.
 * Soyut sınıflar ve adı "_" ile başlayan dosyalar (yardımcılar) atlanır. Kod çakışması → ilk bulunan kalır, hata günlüğe yazılır.
 */
final class KaynakKaydi
{
    /** @var array<string, Kaynak>|null */
    private static ?array $kaynaklar = null;

    /** @return array<string, Kaynak> kod => kaynak (kategori, ad sırasıyla) */
    public static function hepsi(): array
    {
        if (self::$kaynaklar !== null) {
            return self::$kaynaklar;
        }
        $out = [];
        foreach (glob(__DIR__ . '/kaynaklar/*.php') ?: [] as $f) {
            $ad = basename($f, '.php');
            if (str_starts_with($ad, '_') || !preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $ad)) {
                continue;
            }
            $sinif = __NAMESPACE__ . '\\Kaynaklar\\' . $ad;
            if (!class_exists($sinif)) {
                continue;
            }
            $r = new \ReflectionClass($sinif);
            if ($r->isAbstract() || !$r->implementsInterface(Kaynak::class)) {
                continue;
            }
            /** @var Kaynak $k */
            $k = $r->newInstance();
            $kod = $k->kod();
            if (!preg_match('/^[a-z0-9_]{2,60}$/', $kod) || isset($out[$kod])) {
                \App\Core\Logger::error('Otomatik güncelleme: geçersiz ya da yinelenen kaynak kodu ' . $kod . ' (' . $ad . ')');
                continue;
            }
            $out[$kod] = $k;
        }
        return self::$kaynaklar = self::sirala($out);
    }

    public static function bul(string $kod): ?Kaynak
    {
        return self::hepsi()[$kod] ?? null;
    }

    /**
     * Testler için: listeyi elle verir (null → klasörü yeniden tara).
     * @param Kaynak[]|null $kaynaklar
     */
    public static function ayarla(?array $kaynaklar): void
    {
        if ($kaynaklar === null) {
            self::$kaynaklar = null;
            return;
        }
        $out = [];
        foreach ($kaynaklar as $k) {
            $out[$k->kod()] = $k;
        }
        self::$kaynaklar = self::sirala($out);
    }

    /** @param array<string, Kaynak> $k */
    private static function sirala(array $k): array
    {
        uasort($k, static fn (Kaynak $a, Kaynak $b) => [$a->kategori(), $a->ad()] <=> [$b->kategori(), $b->ad()]);
        return $k;
    }
}
