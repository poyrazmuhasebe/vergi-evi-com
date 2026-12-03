<?php
declare(strict_types=1);

namespace App\Tools\Saatlikucret;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Maas\Bordro;

/**
 * Saatlik, günlük ve haftalık ücret (4857 s. İş Kanunu md. 46, 49, 63; Yargıtay 9. HD uygulaması: aylık ücret 225'e bölünür).
 *
 *   aylık bölen   = aylık çalışma saati × haftalık süre / 45     (225 × 45 / 45 = 225; yer altı 37,5 saat → 187,5)
 *                   aylık çalışma saati = 30 gün × 7,5 saat (parametre fazlamesai_aylik_saat; haftalık 45 saat 6 iş gününe bölünür)
 *   günlük ücret  = aylık / 30                                    (aylık ücret hafta tatili dahil 30 günü karşılar)
 *   saatlik ücret = aylık / aylık bölen
 *   haftalık      = aylık / 30 × 7
 *   ters yön      : aylık = saatlik × aylık bölen
 * Tutarlar kuruşa yuvarlanır, ara bölmeler yuvarlanmaz. Brüt aylık girilirse net karşılık maaş aracının bordro motoruyla (Maas\Bordro, seçili
 * dönemin parametreleri) bulunur: Ocak ayı neti ve 12 aylık ortalama net; net aylık girilirse Ocak ayı brüt karşılığı (Bordro::nettenAy).
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/saatlikucret/formul.json; bordro netleri
 * "kod" girdisi, aylık çalışma saati "parametre" girdisi); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const YONLER = ['aylik' => 'Aylık ücretten', 'saatlik' => 'Saat ücretinden'];
    public const TURLER = ['brut' => 'Brüt', 'net' => 'Net'];
    public const AZAMI = 1e8;
    public const ALANLAR = [1 => 'tutar', 2 => 'hafta'];
    public const MESAJ = [
        1 => 'Ücreti girin (0\'dan büyük, en fazla 100.000.000 TL; ondalık için virgül).',
        2 => 'Haftalık çalışma süresi 0\'dan büyük ve en fazla 45 saat olmalıdır (45 saati aşan süre fazla çalışmadır).',
    ];
    public const SAYILAR = ['aylik', 'gunluk', 'saatlik', 'haftalik', 'aylikBolen', 'gunlukSaat', 'ocakNetSaatlik', 'ocakNetGunluk', 'ortNetSaatlik', 'brutSaatlik'];

    /** Aylık çalışma saati parametresi (fazlamesai_aylik_saat; geçersizse 225). */
    public static function aylikSaat(?string $raw = null): float
    {
        $raw ??= Tax::get('fazlamesai_aylik_saat', '225');
        $v = Num::parse(str_replace('.', ',', trim($raw)));
        return $v !== null && is_finite($v) && $v > 0 && $v <= 1000 ? $v : 225.0;
    }

    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * @param array<string, mixed> $q yon, tur, tutar, hafta
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, array $p, float $aylikSaat): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = [
            'yon' => isset(self::YONLER[$s('yon')]) ? $s('yon') : 'aylik',
            'tur' => isset(self::TURLER[$s('tur')]) ? $s('tur') : 'brut',
            'tutar' => $s('tutar'),
            'hafta' => $s('hafta') !== '' ? $s('hafta') : '45',
        ];
        if ($in['tutar'] === '') {
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            $sonuc = self::hesapla($in['yon'], $in['tur'], Num::parse($in['tutar']), Num::parse($in['hafta']), $p, $aylikSaat);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'tutar'], 'dolu' => true];
        }
    }

    /**
     * Bordro karşılıkları (kod girdisi): aylık brütte Ocak neti ve 12 aylık ortalama net; aylık nette Ocak brütü. Yalnız aylık yönde ve
     * geçerli tutarda; aksi hâlde 0.
     * @return array{ocak_net: float, ortalama_net: float, ocak_brut: float, ocakSatir: ?array}
     */
    public static function bordro(string $yon, string $tur, float $tutar, array $p): array
    {
        $out = ['ocak_net' => 0.0, 'ortalama_net' => 0.0, 'ocak_brut' => 0.0, 'ocakSatir' => null];
        if ($yon !== 'aylik' || !($tutar > 0) || $tutar > self::AZAMI) {
            return $out;
        }
        if ($tur === 'brut') {
            $y = Bordro::yil(array_fill(0, 12, $tutar), $p);
            $out['ocak_net'] = $y['rows'][0]['net'];
            $out['ortalama_net'] = $y['toplam']['net'] / 12;
            $out['ocakSatir'] = $y['rows'][0];
        } else {
            $r = Bordro::nettenAy($tutar, 1, 0.0, $p);
            $out['ocak_brut'] = $r['brut'];
            $out['ocakSatir'] = $r;
        }
        return $out;
    }

    /** Formül girdisi (testler de kullanır). */
    public static function formulGirdisi(string $yon, string $tur, ?float $tutar, ?float $hafta, float $aylikSaat, array $bordro): array
    {
        return ['yon' => $yon, 'tur' => $tur, 'tutar' => self::sn($tutar), 'hafta' => self::sn($hafta), 'aylik_saat' => $aylikSaat,
            'ocak_net' => $bordro['ocak_net'], 'ortalama_net' => $bordro['ortalama_net'], 'ocak_brut' => $bordro['ocak_brut']];
    }

    /** @return array<string, float>|null */
    private static function formul(array $g): ?array
    {
        try {
            $c = Arac::calistir('saatlikucret', $g);
        } catch (DogrulamaHatasi $e) {
            $kod = array_search($e->getMessage(), self::MESAJ, true);
            if ($kod === false && $e->alan !== null) {
                $kod = array_search($e->alan, self::ALANLAR, true);
            }
            throw new \InvalidArgumentException($e->getMessage(), $kod === false ? 1 : $kod);
        }
        if ($c === null) {
            return null;
        }
        $out = [];
        foreach (self::SAYILAR as $k) {
            if (!is_float($c[$k] ?? null)) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'saatlikucret', 'cikti' => $k]);
                return null;
            }
            $out[$k] = $c[$k];
        }
        return $out;
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $yon, string $tur, ?float $tutar, ?float $hafta, array $p, float $aylikSaat): array
    {
        $yon = isset(self::YONLER[$yon]) ? $yon : 'aylik';
        $tur = isset(self::TURLER[$tur]) ? $tur : 'brut';
        $t = self::sn($tutar);
        $h = self::sn($hafta);
        $b = $t > 0 && $t <= self::AZAMI && $h > 0 && $h <= 45 ? self::bordro($yon, $tur, $t, $p)
            : ['ocak_net' => 0.0, 'ortalama_net' => 0.0, 'ocak_brut' => 0.0, 'ocakSatir' => null];
        $g = self::formulGirdisi($yon, $tur, $tutar, $hafta, $aylikSaat, $b);
        $f = self::formul($g);
        if ($f === null) {
            $f = self::kod($g);
        }
        return $f + ['yon' => $yon, 'tur' => $tur, 'tutar' => $t, 'hafta' => $h, 'aylikSaatParam' => $aylikSaat, 'ocakSatir' => $b['ocakSatir'],
            'tabanAlti' => $tur === 'brut' && $yon === 'aylik' && $t < $p['asgari']];
    }

    /** Koddaki (yedek) hesap — formül tanımıyla aynı doğrulama sırası, mesaj ve işlem sırası. */
    private static function kod(array $g): array
    {
        if (!($g['tutar'] > 0) || $g['tutar'] > self::AZAMI) {
            throw new \InvalidArgumentException(self::MESAJ[1], 1);
        }
        $azami = 45.0;
        if (!($g['hafta'] > 0) || $g['hafta'] > $azami) {
            throw new \InvalidArgumentException(self::MESAJ[2], 2);
        }
        $bolen = $g['aylik_saat'] * $g['hafta'] / $azami;
        $aylik = $g['yon'] === 'saatlik' ? Num::round2($g['tutar'] * $bolen) : $g['tutar'];
        $netVar = $g['ocak_net'] > 0;
        return [
            'aylik' => $aylik,
            'gunluk' => Num::round2($aylik / 30),
            'saatlik' => $g['yon'] === 'saatlik' ? $g['tutar'] : Num::round2($aylik / $bolen),
            'haftalik' => Num::round2($aylik / 30 * 7),
            'aylikBolen' => $bolen,
            'gunlukSaat' => $bolen / 30,
            'ocakNetSaatlik' => $netVar ? Num::round2($g['ocak_net'] / $bolen) : 0.0,
            'ocakNetGunluk' => $netVar ? Num::round2($g['ocak_net'] / 30) : 0.0,
            'ortNetSaatlik' => $netVar ? Num::round2($g['ortalama_net'] / $bolen) : 0.0,
            'brutSaatlik' => $g['ocak_brut'] > 0 ? Num::round2($g['ocak_brut'] / $bolen) : 0.0,
        ];
    }
}
