<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Uygulamanın tek "bugün" kaynağı. Tarihe bağlı kararlar (varsayılan dönem, başlık yılı, tatil listesi, memur katsayı dönemi,
 * oran kartları) günü buradan okur; böylece yıl dönümü davranışı sistem saatine dokunmadan sınanabilir.
 *
 * Gün yalnız test kipinde (Config::isTest: komut satırı + MUHASEBE_TEST_DB=1) sabitlenebilir: sabitle() ya da
 * MUHASEBE_TEST_BUGUN=YYYY-AA-GG ortam değişkeni (testlerin başlattığı alt PHP süreçleri de devralır). Web isteklerinde ve test
 * dışı komut satırında ikisi de yok sayılır; canlıda gün her zaman sistem saatidir. Saat dilimi uygulamanınkidir (Europe/Istanbul).
 */
final class Saat
{
    private static ?\DateTimeImmutable $sabit = null;

    /** Bugün, 00:00. */
    public static function bugun(): \DateTimeImmutable
    {
        return self::sabitGun() ?? new \DateTimeImmutable('today');
    }

    /** Şu an. Gün sabitlenmişse o günün şimdiki saati. */
    public static function simdi(): \DateTimeImmutable
    {
        $gun = self::sabitGun();
        $simdi = new \DateTimeImmutable('now');
        return $gun === null ? $simdi : $gun->setTime((int) $simdi->format('G'), (int) $simdi->format('i'), (int) $simdi->format('s'));
    }

    /** İçinde bulunulan takvim yılı. */
    public static function yil(): int
    {
        return (int) self::bugun()->format('Y');
    }

    /**
     * Günü sabitler (null: sistem saatine döner). Yalnız test kipinde; başka yerde çağrılırsa hata verir ki canlı kod yanlışlıkla
     * sabit bir güne bağlanmasın.
     */
    public static function sabitle(?\DateTimeImmutable $gun): void
    {
        if (!Config::isTest()) {
            throw new \LogicException('Saat yalnız test kipinde sabitlenebilir.');
        }
        self::$sabit = $gun?->setTime(0, 0);
    }

    private static function sabitGun(): ?\DateTimeImmutable
    {
        if (!Config::isTest()) {
            return null;
        }
        if (self::$sabit !== null) {
            return self::$sabit;
        }
        $env = getenv('MUHASEBE_TEST_BUGUN');
        if (is_string($env) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $env)) {
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $env);
            return $d !== false && $d->format('Y-m-d') === $env ? $d : null;
        }
        return null;
    }
}
