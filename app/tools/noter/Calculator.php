<?php
declare(strict_types=1);

namespace App\Tools\Noter;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;

/**
 * Noter masrafı: harç (492 s. HK (2) sayılı tarife) + noter ücreti, yazı ve tescil ücreti (2026 Noterlik Ücret Tarifesi,
 * RG 30.12.2025/33123) + KDV (ücretler üzerinden) + damga vergisi (yalnız değer içeren sözleşmede, 488 s. DVK (1) s. tablo I/A-1).
 *
 * - Noter ücreti = harç × %30, işlem başına en az 58,82 TL (Tarife md. 1).
 * - Taşınmaz satış sözleşmesi: satış değerinin binde 1'i, 500–4.000 TL; başka ücret alınmaz (Tarife md. 1/4).
 * - Yazı ücreti: sayfa başına 80,68 TL (md. 3); dışarıda yazılıp onaya getirilen kâğıtta karşılaştırma ücreti aynı tutar (md. 5).
 * - Tescil ücreti: tescili gereken işlemde 25,21 TL (md. 6) — araç satışında uygulanır.
 * - Harçlar: araç satışı binde 2, en az 1.000 TL (I/5, 7566 s.K.); değer içeren sözleşme imza başına binde 1,13, toplam
 *   1.526,20–786.596,80 TL (I/1); vekâletname imza başına, belli meblağ içermeyen kâğıt imza başına, suret sayfa başına,
 *   ihtarname tebliğ nüshası başına maktu (II).
 * Aynı hesap assets/js/tools/noter.js'te birebir tekrarlanır.
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır
 * (ilk tanım app/tools/noter/formul.json; tarife tutarları parametreler()'den girdi olarak verilir); yoksa ya da formül hata
 * verirse aşağıdaki kod (yedek) çalışır. Formülün doğrulama hatası, hata alanı kodu (getCode) eklenerek yeniden fırlatılır.
 */
final class Calculator
{
    public const ISLEMLER = [
        'arac' => 'Araç satışı',
        'vaat' => 'Satış vaadi / bedelli sözleşme',
        'vekalet' => 'Vekâletname',
        'imza' => 'İmza onayı (bedelsiz belge)',
        'suret' => 'Onaylı suret (örnek)',
        'ihtar' => 'İhtarname',
        'tasinmaz' => 'Taşınmaz satış sözleşmesi',
    ];
    public const BEDELLI = ['arac', 'vaat', 'tasinmaz'];
    public const IMZALI = ['vaat', 'vekalet', 'imza'];

    public const VARSAYILAN_UCRET = ['oran' => 30.0, 'asgari' => 58.82, 'yazi' => 80.68, 'tescil' => 25.21,
        'tasinmaz_binde' => 1.0, 'tasinmaz_min' => 500.0, 'tasinmaz_max' => 4000.0];
    public const VARSAYILAN_HARC = ['sozlesme_binde' => 1.13, 'sozlesme_min' => 1526.20, 'sozlesme_max' => 786596.80,
        'arac_binde' => 2.0, 'arac_min' => 1000.0, 'vekalet' => 307.90, 'imza' => 233.80, 'suret' => 37.80, 'ihtar' => 411.60];
    public const ANAHTAR = ['ucret' => 'noter_ucret_tarifesi', 'harc' => 'noter_harc_tarifesi'];

    private const ALANLAR = [1 => 'bedel', 2 => 'imza', 3 => 'sayfa', 4 => 'nusha'];

    /** @return array{ucret: array<string, float>, harc: array<string, float>, kdv: float, damgaBinde: float, damgaUst: float} */
    public static function parametreler(callable $get): array
    {
        $json = static function (string $raw, array $def): array {
            $t = json_decode($raw, true);
            $out = $def;
            if (is_array($t)) {
                foreach ($def as $k => $v) {
                    if (isset($t[$k]) && is_numeric($t[$k]) && (float) $t[$k] >= 0) {
                        $out[$k] = (float) $t[$k];
                    }
                }
            }
            return $out;
        };
        $num = static function (string $raw, float $def, float $max): float {
            $raw = trim($raw);
            $v = preg_match('/^\d+\.\d{1,2}$/', $raw) ? (float) $raw : Num::parse($raw);
            return $v !== null && is_finite($v) && $v >= 0 && $v <= $max ? $v : $def;
        };
        return [
            'ucret' => $json((string) $get(self::ANAHTAR['ucret'], ''), self::VARSAYILAN_UCRET),
            'harc' => $json((string) $get(self::ANAHTAR['harc'], ''), self::VARSAYILAN_HARC),
            'kdv' => $num((string) $get('kdv_genel', '20'), 20.0, 100),
            'damgaBinde' => $num((string) $get('damga_sozlesme_binde', '9.48'), 9.48, 1000),
            'damgaUst' => $num((string) $get('damga_ust_sinir', '29115961.10'), 29115961.10, 1e12),
        ];
    }

    /**
     * @return array{islem: string, harc: float, ucret: float, yazi: float, tescil: float, kdv: float, damga: ?float, toplam: float,
     *   ucretAsgari: bool, harcSinir: ?string}
     * @throws \InvalidArgumentException (kod: ALANLAR anahtarı)
     */
    public static function hesapla(string $islem, ?float $bedel, ?float $imza, ?float $sayfa, ?float $nusha, array $p): array
    {
        if (!isset(self::ISLEMLER[$islem])) {
            throw new \InvalidArgumentException('İşlem türünü seçin.', 1);
        }
        $f = self::formul($islem, $bedel, $imza, $sayfa, $nusha, $p);
        if ($f !== null) {
            return [
                'islem' => $islem, 'harc' => $f['harc'], 'ucret' => $f['ucret'], 'yazi' => $f['yazi'], 'tescil' => $f['tescil'], 'kdv' => $f['kdv'],
                'damga' => $islem === 'vaat' ? $f['damga'] : null, 'toplam' => $f['toplam'], 'ucretAsgari' => $f['ucret_asgari'] !== 0.0,
                'harcSinir' => [1 => 'alt', 2 => 'ust'][(int) $f['harc_siniri']] ?? null,
            ];
        }
        $tam = static fn (?float $v, int $min, int $max): bool => $v !== null && is_finite($v) && floor($v) === $v && $v >= $min && $v <= $max;
        if (in_array($islem, self::BEDELLI, true) && ($bedel === null || !is_finite($bedel) || !($bedel > 0) || $bedel > 1e12)) {
            throw new \InvalidArgumentException('İşlem bedelini girin (0\'dan büyük, ör. 750.000,00).', 1);
        }
        if (in_array($islem, self::IMZALI, true) && !$tam($imza, 1, 50)) {
            throw new \InvalidArgumentException('İmza sayısı 1 ile 50 arasında tam sayı olmalı.', 2);
        }
        if ($islem !== 'tasinmaz' && !$tam($sayfa, $islem === 'suret' ? 1 : 0, 500)) {
            throw new \InvalidArgumentException($islem === 'suret' ? 'Suret sayfa sayısı 1 ile 500 arasında tam sayı olmalı.' : 'Sayfa sayısı 0 ile 500 arasında tam sayı olmalı.', 3);
        }
        if ($islem === 'ihtar' && !$tam($nusha, 1, 50)) {
            throw new \InvalidArgumentException('Tebliğ edilecek nüsha sayısı 1 ile 50 arasında tam sayı olmalı.', 4);
        }
        $h = $p['harc'];
        $u = $p['ucret'];
        $harcSinir = null;
        $harc = 0.0;
        switch ($islem) {
            case 'arac':
                $harc = Num::round2($bedel * $h['arac_binde'] / 1000);
                if ($harc < $h['arac_min']) {
                    $harc = $h['arac_min'];
                    $harcSinir = 'alt';
                }
                break;
            case 'vaat':
                $harc = Num::round2($bedel * $h['sozlesme_binde'] / 1000 * $imza);
                if ($harc < $h['sozlesme_min']) {
                    [$harc, $harcSinir] = [$h['sozlesme_min'], 'alt'];
                } elseif ($harc > $h['sozlesme_max']) {
                    [$harc, $harcSinir] = [$h['sozlesme_max'], 'ust'];
                }
                break;
            case 'vekalet':
                $harc = Num::round2($h['vekalet'] * $imza);
                break;
            case 'imza':
                $harc = Num::round2($h['imza'] * $imza);
                break;
            case 'suret':
                $harc = Num::round2($h['suret'] * $sayfa);
                break;
            case 'ihtar':
                $harc = Num::round2($h['ihtar'] * $nusha);
                break;
        }
        $ucretAsgari = false;
        if ($islem === 'tasinmaz') {
            $ucret = min($u['tasinmaz_max'], max($u['tasinmaz_min'], Num::round2($bedel * $u['tasinmaz_binde'] / 1000)));
            $yazi = 0.0;
        } else {
            $ucret = Num::round2($harc * $u['oran'] / 100);
            if ($ucret < $u['asgari']) {
                [$ucret, $ucretAsgari] = [$u['asgari'], true];
            }
            $yazi = Num::round2($u['yazi'] * $sayfa);
        }
        $tescil = $islem === 'arac' ? $u['tescil'] : 0.0;
        $kdv = Num::round2(($ucret + $yazi + $tescil) * $p['kdv'] / 100);
        $damga = $islem === 'vaat' ? min($p['damgaUst'], Num::round2($bedel * $p['damgaBinde'] / 1000)) : null;
        return [
            'islem' => $islem, 'harc' => $harc, 'ucret' => $ucret, 'yazi' => $yazi, 'tescil' => $tescil, 'kdv' => $kdv, 'damga' => $damga,
            'toplam' => Num::round2($harc + $ucret + $yazi + $tescil + $kdv + ($damga ?? 0.0)), 'ucretAsgari' => $ucretAsgari, 'harcSinir' => $harcSinir,
        ];
    }

    /** Formül çıktı adları. */
    private const CIKTILAR = ['harc', 'harc_siniri', 'ucret', 'ucret_asgari', 'yazi', 'tescil', 'kdv', 'damga', 'toplam'];

    /**
     * Yayındaki formülle hesap (yoksa null). Boş, sayı olmayan ya da sonlu olmayan değer formüle −1 olarak verilir
     * (koddaki denetimle aynı hata). Doğrulama hatası InvalidArgumentException olarak, hata alanı kodu (ALANLAR) ile fırlar.
     * @return array<string, float>|null
     */
    private static function formul(string $islem, ?float $bedel, ?float $imza, ?float $sayfa, ?float $nusha, array $p): ?array
    {
        $sn = static fn (?float $x): float => $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
        $h = $p['harc'];
        $u = $p['ucret'];
        try {
            return Arac::sayilar('noter', [
                'islem' => $islem, 'bedel' => $sn($bedel), 'imza' => $sn($imza), 'sayfa' => $sn($sayfa), 'nusha' => $sn($nusha),
                'ucret_orani' => $u['oran'], 'asgari_ucret' => $u['asgari'], 'yazi_ucreti' => $u['yazi'], 'tescil_ucreti' => $u['tescil'],
                'tasinmaz_binde' => $u['tasinmaz_binde'], 'tasinmaz_alt' => $u['tasinmaz_min'], 'tasinmaz_ust' => $u['tasinmaz_max'],
                'sozlesme_harc_binde' => $h['sozlesme_binde'], 'sozlesme_harc_alt' => $h['sozlesme_min'], 'sozlesme_harc_ust' => $h['sozlesme_max'],
                'arac_harc_binde' => $h['arac_binde'], 'arac_harc_alt' => $h['arac_min'], 'vekalet_harci' => $h['vekalet'], 'imza_harci' => $h['imza'],
                'suret_harci' => $h['suret'], 'ihtar_harci' => $h['ihtar'], 'kdv_orani' => $p['kdv'], 'damga_binde' => $p['damgaBinde'], 'damga_ust' => $p['damgaUst'],
            ], self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            // Hatalı alan: formül doğrulamasının "alan" anahtarı (kararlı); yoksa mesaj öneki
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod !== false ? (int) $kod : self::hataKodu($e->getMessage()), $e);
        }
    }

    /** Doğrulama mesajından hata alanı kodu (ALANLAR anahtarı; JS'teki alanBul ile aynı). */
    public static function hataKodu(string $m): int
    {
        return match (true) {
            str_starts_with($m, 'İmza') => 2,
            str_starts_with($m, 'Suret sayfa'), str_starts_with($m, 'Sayfa sayısı') => 3,
            str_starts_with($m, 'Tebliğ') => 4,
            default => 1,
        };
    }

    /** @return array{in: array<string,string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool} */
    public static function sorgu(array $q, array $p): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = ['islem' => isset(self::ISLEMLER[$s('islem')]) ? $s('islem') : 'arac', 'bedel' => $s('bedel'),
            'imza' => $s('imza'), 'sayfa' => $s('sayfa'), 'nusha' => $s('nusha')];
        $dolu = $s('islem') !== '' || $in['bedel'] !== '';
        if (!$dolu) {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        $n = static fn (string $v, ?float $d): ?float => $v === '' ? $d : Num::parse($v);
        try {
            $sonuc = self::hesapla($in['islem'], $n($in['bedel'], null), $n($in['imza'], self::varsayilanImza($in['islem'])),
                $n($in['sayfa'], 1.0), $n($in['nusha'], 1.0), $p);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'bedel'], 'dolu' => true];
        }
    }

    public static function varsayilanImza(string $islem): float
    {
        return $islem === 'vaat' ? 2.0 : 1.0;
    }
}
