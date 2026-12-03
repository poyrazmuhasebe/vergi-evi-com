<?php
declare(strict_types=1);

namespace App\Tools\Huzurhakki;

use App\Core\Tax;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Formulden;

/**
 * Huzur hakkı (GVK md. 61/4: ücret sayılır) brütten nete ve netten brüte. Hesap ortak bordro motorundadır (App\Tools\Maas\Bordro::ay /
 * nettenAy; JS: window.Bordro); bu sınıf yalnız huzur hakkına özgü parametre uyarlamasını yapar:
 *   - SGK primine tabi değilse SGK tavanı 0 alınır (prime esas kazanç 0 → işçi/işveren payı yok).
 *   - SGK primine tabiyse tavan, aynı ay başka prime esas kazancı düşülerek kalan tutardır.
 *   - İşveren SGK teşviki (5510 md. 81/1-ı): yok / imalat dışı (sgk_tesvik_diger, 2026: 2 puan) / imalat (sgk_tesvik_imalat, 5 puan);
 *     seçilen puan Bordro parametresi tesvikPuani olarak verilir (formülde tesvik_puani girdisi).
 *   - Asgari ücret GV ve DV istisnası uygulanmayacaksa istisna tabanı (asgari ücret) 0 alınır; tavan önceden hesaplandığından etkilenmez.
 * JS karşılığı: assets/js/tools/huzurhakki.js (aynı uyarlama). Yayındaki formül (formul.json) varsa hesapla() onunla çalışır (Formulden::huzurhakki).
 */
final class Calculator
{
    public const AZAMI = 1e8;
    /** Teşvik seçimi (form değeri => etiket); puanlar Yıllık Parametreler'den (tesvikPuanlari). */
    public const TESVIK = ['yok' => 'Uygulanmaz', 'diger' => 'İmalat dışı', 'imalat' => 'İmalat sanayii'];

    /** @return array{diger: float, imalat: float} teşvik puanları (Yıllık Parametreler: sgk_tesvik_diger, sgk_tesvik_imalat) */
    public static function tesvikPuanlari(): array
    {
        $f = static fn (string $k, string $d): float => (float) str_replace(',', '.', Tax::get($k, $d));
        return ['diger' => $f('sgk_tesvik_diger', '2'), 'imalat' => $f('sgk_tesvik_imalat', '5')];
    }

    /** Form değeri ('yok' | 'diger' | 'imalat'; eski bağlantılardaki '1' = imalat) → teşvik seçimi. */
    public static function tesvikSecimi(?string $v, bool $gonderildi): string
    {
        if (!$gonderildi) {
            return 'yok'; // ilk açılış: teşvik uygulanmaz (kullanıcı kararı 2026-12-02); teşvik şartları işverene göre değişir
        }
        return $v === '1' ? 'imalat' : (isset(self::TESVIK[(string) $v]) ? (string) $v : 'yok');
    }

    /**
     * Seçilen teşvikin puanını Bordro parametresine yazar: hesapla(..., $bp, ..., tesvik: $secim !== 'yok') ile kullanılır.
     * @param array{diger: float, imalat: float}|null $puanlar
     */
    public static function tesvikliParametre(array $bp, string $secim, ?array $puanlar = null): array
    {
        $puanlar ??= self::tesvikPuanlari();
        return ['tesvikPuani' => $puanlar[$secim] ?? 0.0] + $bp;
    }

    /** Bordro parametrelerini huzur hakkı seçimlerine göre uyarlar. */
    public static function params(array $bp, bool $sgk, bool $istisna, float $digerKazanc): array
    {
        $p = $bp;
        $p['tavan'] = $sgk ? max(0.0, (float) $bp['tavan'] - $digerKazanc) : 0.0;
        if (!$istisna) {
            $p['asgari'] = 0.0;
        }
        return $p;
    }

    /**
     * @param string $yon 'brut' (brütten nete) | 'net' (netten brüte)
     * @param int $ay ödeme ayı 1–12 (asgari ücret istisnası kümülatif tarifeye göre aya bağlıdır)
     * @param float $kum bu ödemeden önce aynı yıl içinde bu işverenden alınan ücretlerin kümülatif GV matrahı
     * @return array Bordro::ay satırı + 'tavanKalan', 'puan'
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $yon, float $tutar, int $ay, float $kum, array $bp, bool $sgk, bool $istisna, float $diger = 0.0, bool $tesvik = false): array
    {
        // Yayındaki formül (app/tools/huzurhakki/formul.json) varsa doğrulama ve hesap onunla; yoksa / bozuksa aşağıdaki kod (yedek).
        $f = Formulden::huzurhakki($yon, $tutar, $ay, $kum, $bp, $sgk, $istisna, $diger, $tesvik);
        if ($f !== null) {
            return $f;
        }
        if (!in_array($yon, ['brut', 'net'], true)) {
            throw new \InvalidArgumentException('Hesap yönünü seçin.');
        }
        if (!is_finite($tutar) || $tutar <= 0) {
            throw new \InvalidArgumentException(($yon === 'net' ? 'Net' : 'Brüt') . ' huzur hakkı tutarını girin (0\'dan büyük olmalı).');
        }
        if ($tutar > self::AZAMI) {
            throw new \InvalidArgumentException('Huzur hakkı en fazla 100.000.000 TL olabilir.');
        }
        if ($ay < 1 || $ay > 12) {
            throw new \InvalidArgumentException('Ödeme ayını seçin.');
        }
        if (!is_finite($kum) || $kum < 0 || $kum > 1e10) {
            throw new \InvalidArgumentException('Önceki kümülatif matrah 0 veya daha büyük olmalıdır.');
        }
        if (!is_finite($diger) || $diger < 0 || $diger > 1e10) {
            throw new \InvalidArgumentException('Aynı aydaki diğer prime esas kazanç 0 veya daha büyük olmalıdır.');
        }
        $p = self::params($bp, $sgk, $istisna, $diger);
        $puan = $sgk && $tesvik ? (float) $bp['tesvikPuani'] : 0.0;
        $r = $yon === 'net' ? Bordro::nettenAy($tutar, $ay, $kum, $p, $puan) : Bordro::ay($tutar, $ay, $kum, $p, $puan);
        return $r + ['tavanKalan' => $p['tavan'], 'puan' => $puan];
    }
}
