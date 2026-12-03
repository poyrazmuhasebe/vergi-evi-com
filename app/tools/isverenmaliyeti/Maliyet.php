<?php
declare(strict_types=1);

namespace App\Tools\Isverenmaliyeti;

use App\Core\Num;
use App\Core\Tax;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Formulden;

/**
 * İşveren maliyeti (tek ay). Bordro hesabı maaş aracının motorundan gelir (App\Tools\Maas\Bordro::ay / nettenAy);
 * bu sınıf yalnızca girdi doğrulaması, işyeri türüne göre Hazine teşviki puanı ve teşvik tutarı dökümünü ekler.
 *
 *   Teşvik puanı      = imalat → sgk_tesvik_imalat (5) · imalat dışı → sgk_tesvik_diger (2) · teşviksiz → 0
 *   Kümülatif matrah  = girilmişse o tutar; boşsa Ocak'tan seçilen aya kadar her ay aynı ücretin ödendiği varsayılır
 *                       (Bordro::yil / Bordro::nettenYil ile önceki aylar hesaplanır)
 *   Teşviksiz işveren SGK = SGK matrahı × işveren oranı (kuruş)
 *   Teşvik tutarı     = teşviksiz işveren SGK − Bordro'nun teşvikli işveren SGK tutarı
 *   Toplam maliyet    = brüt + işveren SGK (teşvik sonrası) + işveren işsizlik       (Bordro 'maliyet')
 * Asgari ücret desteği (5510 geçici md. 112) hesaba katılmaz. JS karşılığı: assets/js/tools/isverenmaliyeti.js (window.Bordro ile aynı adımlar).
 * Yayındaki formül (formul.json; Yönetim → Hesaplama formülleri) varsa hesapla() onunla çalışır (Formulden::isverenmaliyeti), yoksa koddaki hesap.
 */
final class Maliyet
{
    public const ISYERI = ['imalat', 'diger', 'yok'];

    /** Bordro parametreleri + işyeri türüne göre teşvik puanları. */
    public static function params(): array
    {
        $f = static fn (string $k, string $d): float => (float) str_replace(',', '.', Tax::get($k, $d));
        return Bordro::params() + [
            'puanImalat' => $f('sgk_tesvik_imalat', '5'),
            'puanDiger' => $f('sgk_tesvik_diger', '2'),
        ];
    }

    public static function puan(string $isyeri, array $p): float
    {
        return match ($isyeri) {
            'imalat' => $p['puanImalat'],
            'diger' => $p['puanDiger'],
            default => 0.0,
        };
    }

    /**
     * Form değerlerini doğrular ve hesaplar.
     * @param array<string, mixed> $q tip (brut|net), tutar, ay (1–12), kum (boş olabilir), isyeri (imalat|diger|yok)
     * @throws \InvalidArgumentException
     */
    public static function formdan(array $q, array $p): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $tip = $s('tip', 'brut');
        if (!in_array($tip, ['brut', 'net'], true)) {
            throw new \InvalidArgumentException('Ücret türünü seçin (brüt ya da net).');
        }
        $ayS = $s('ay', '1');
        if (!preg_match('/^\d{1,2}$/', $ayS) || (int) $ayS < 1 || (int) $ayS > 12) {
            throw new \InvalidArgumentException('Ayı Ocak ile Aralık arasından seçin.');
        }
        $isyeri = $s('isyeri', 'diger');
        if (!in_array($isyeri, self::ISYERI, true)) {
            throw new \InvalidArgumentException('İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).');
        }
        $tutar = Num::parse($s('tutar'));
        if ($tutar === null) {
            throw new \InvalidArgumentException($tip === 'net' ? 'Net ücreti girin (0\'dan büyük olmalı).' : 'Brüt ücreti girin (0\'dan büyük olmalı).');
        }
        $kumS = $s('kum');
        $kum = $kumS === '' ? null : Num::parse($kumS);
        if (is_nan($tutar) || ($kum !== null && is_nan($kum))) {
            throw new \InvalidArgumentException('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
        }
        return self::hesapla($tip, $tutar, (int) $ayS, $kum, $isyeri, $p);
    }

    /**
     * @param ?float $kumulatif bu aydan önceki kümülatif GV matrahı; null = önceki aylarda aynı ücret
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tip, float $tutar, int $ay, ?float $kumulatif, string $isyeri, array $p): array
    {
        // Yayındaki formül (app/tools/isverenmaliyeti/formul.json) varsa doğrulama ve hesap onunla; yoksa / bozuksa aşağıdaki kod (yedek).
        $f = Formulden::isverenmaliyeti($tip, $tutar, $ay, $kumulatif, $isyeri, $p);
        if ($f !== null) {
            return $f;
        }
        if ($ay < 1 || $ay > 12) {
            throw new \InvalidArgumentException('Ayı Ocak ile Aralık arasından seçin.');
        }
        if (!in_array($isyeri, self::ISYERI, true)) {
            throw new \InvalidArgumentException('İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).');
        }
        if ($kumulatif !== null && (!is_finite($kumulatif) || $kumulatif < 0 || $kumulatif > 1e10)) {
            throw new \InvalidArgumentException('Önceki ayların kümülatif matrahı 0 ile 10.000.000.000 TL arasında olmalıdır.');
        }
        $puan = self::puan($isyeri, $p);
        if ($puan < 0 || $puan > $p['sgkIsveren']) {
            throw new \InvalidArgumentException('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
        }
        if ($tip === 'net') {
            $r = $kumulatif === null
                ? Bordro::nettenYil(array_fill(0, $ay, $tutar), $p, $puan)['rows'][$ay - 1]
                : self::nettenAy($tutar, $ay, $kumulatif, $p, $puan);
        } elseif ($tip === 'brut') {
            $r = $kumulatif === null
                ? Bordro::yil(array_fill(0, $ay, $tutar), $p, $puan)['rows'][$ay - 1]
                : (static function () use ($tutar, $ay, $kumulatif, $p, $puan): array {
                    Bordro::check($tutar);
                    return Bordro::ay($tutar, $ay, $kumulatif, $p, $puan);
                })();
        } else {
            throw new \InvalidArgumentException('Ücret türünü seçin (brüt ya da net).');
        }
        $sgkTam = Num::round2($r['sgkMatrah'] * $p['sgkIsveren'] / 100);
        return $r + [
            'tip' => $tip,
            'isyeri' => $isyeri,
            'puan' => $puan,
            'oncekiKumulatif' => Num::round2($r['kumulatif'] - $r['gvMatrah']),
            'sgkIsverenTesviksiz' => $sgkTam,
            'tesvik' => Num::round2($sgkTam - $r['sgkIsveren']),
            'kesinti' => Num::round2($r['sgk'] + $r['issizlik'] + $r['gv'] + $r['damga']),
            'isverenPrim' => Num::round2($r['sgkIsveren'] + $r['issizlikIsveren']),
            'tavanAsimi' => $r['brut'] > $p['tavan'] ? Num::round2($r['brut'] - $p['tavan']) : 0.0,
            'tabanAlti' => $r['brut'] < $p['asgari'],
        ];
    }

    /** SGK tavanı aşım uyarısı (PHP ve JS aynı metni basar). */
    public static function tavanUyari(float $asim, array $p): string
    {
        return 'Brüt ücret SGK prime esas kazanç üst sınırını (' . Num::tl($p['tavan']) . ' TL) aşıyor. Aşan ' . Num::tl($asim)
            . ' TL için SGK ve işsizlik primi hesaplanmaz; gelir vergisi ve damga vergisi brütün tamamı üzerinden hesaplanır.';
    }

    /** Bordro::nettenYil ile aynı net doğrulaması, verilen kümülatifle tek ay. */
    private static function nettenAy(float $net, int $ay, float $kum, array $p, float $puan): array
    {
        if (!is_finite($net) || $net <= 0) {
            throw new \InvalidArgumentException('Net ücreti girin (0\'dan büyük olmalı).');
        }
        if ($net > 1e8) {
            throw new \InvalidArgumentException('Net ücret en fazla 100.000.000 TL olabilir.');
        }
        return Bordro::nettenAy($net, $ay, $kum, $p, $puan);
    }
}
