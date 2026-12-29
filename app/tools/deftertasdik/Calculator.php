<?php
declare(strict_types=1);

namespace App\Tools\Deftertasdik;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;

/**
 * Noterde defter tasdik ücreti (defter başına):
 *
 *   harç     = tasdik harcı (deftere göre; 492 s. HK (2) sayılı tarife II-4/a)
 *              + açılışta mühürleme (II-4/b): 100 sayfaya kadar bir tutar, 100'den yukarı her 50 sayfa ve fazlası için bir tutar daha
 *   noter    = harç × %30, en az tutar (Noterlik Ücret Tarifesi md. 1)
 *   yazı     = sayfa ücreti × tasdik şerhinin yazı sayfası (md. 3; TNB fiyat tablosunda açılış ve ara tasdikte 4, kapanışta 2 sayfa)
 *   onaylama = açılışta ilk 100 sayfa + üstündeki her 100 sayfa; küsur 50'den azsa alınmaz, 50 ve fazlaysa alınır; ara ve kapanışta maktu (md. 9)
 *   KDV      = (noter + yazı + onaylama) × oran; harca KDV yok
 *
 * Kooperatif defteri harçtan muaftır (1163 s.K. md. 93/1-b): yazı ve onaylama ücreti ile KDV. Harca bağlı ücretin
 * alınmayacağı Adalet Bakanlığı Teftiş Kurulu tavsiyeleri md. 99'da, muaf işlemde yazı ücreti alınacağı tarife md. 3'te.
 *
 * 2026 bilanço esası tutarları Türkiye Noterler Birliği'nin 25.11.2026 tarihli tablosunun 898 satırıyla aynıdır (dev/tests/deftertasdik.php).
 * Birden çok defterde her defter ayrı işlemdir: kalemler defter başına yuvarlanır, sonra adetle çarpılır.
 * Yayında formül sürümü varsa defter başına hesap onunla yapılır (formul.json); yoksa buradaki kod çalışır.
 * assets/js/tools/deftertasdik.js aynı hesabı yapar.
 */
final class Calculator
{
    /** Harç tarifesinin üç satırı ("İşletme defteri ve diğer her türlü defterler" dahil) ve harçtan muaf kooperatif. 375 px'te kesilmeyecek uzunlukta. */
    public const TURLER = [
        'bilanco' => 'Yevmiye, kebir, envanter',
        'serbest' => 'Serbest meslek kazanç',
        'isletme' => 'İşletme, karar, pay ve diğer',
        'kooperatif' => 'Kooperatif (harçtan muaf)',
    ];
    public const TUR_KISA = ['bilanco' => 'Bilanço esası', 'serbest' => 'Serbest meslek kazanç', 'isletme' => 'İşletme, karar, pay ve diğer', 'kooperatif' => 'Kooperatif'];
    /** Fiyat tablolarındaki türler. */
    public const TABLO_TURLERI = ['bilanco', 'serbest', 'isletme'];
    /** Tür seçilince alanın altında görünen not. */
    public const TUR_NOTU = [
        'serbest' => 'Serbest meslek kazanç defteri Defter Beyan Sistemi\'nde tutuluyorsa onayı elektroniktir; notere gitmeniz gerekmez.',
        'isletme' => 'Genel kurul ve site yönetimi karar defteri de buradadır. Noterlik, bilanço esasına göre defter tutan şirketin bu defterlerinde bilanço harcını uygulayabilir. Yalnız işletme defteri için: Defter Beyan Sistemi\'nde tutuluyorsa onayı elektroniktir, notere gidilmez.',
        'kooperatif' => 'Harç ve harca bağlı noter ücreti alınmaz. Yazı ücreti dahildir; noterlik almazsa tutar düşer.',
    ];
    public const TASDIKLER = ['acilis' => 'Açılış tasdiki', 'ara' => 'Ara tasdik', 'kapanis' => 'Kapanış tasdiki'];

    public const AZAMI_SAYFA = 30000;
    public const AZAMI_ADET = 100;
    public const AZAMI_SATIR = 20;
    /** Tasdik şerhinin yazı ücreti alınan sayfası. */
    public const YAZI_SAYFA = ['acilis' => 4, 'ara' => 4, 'kapanis' => 2];
    /** Formun ilk satırı ve eklenen satırın varsayılanı. */
    public const VARSAYILAN_SATIR = ['tur' => 'bilanco', 'tasdik' => 'acilis', 'sayfa' => '100', 'adet' => '1'];

    public const VARSAYILAN_HARC = ['isletme' => 587.40, 'serbest' => 732.0, 'bilanco' => 732.0, 'muhur' => 187.40];
    public const VARSAYILAN_ONAY = ['ilk' => 25.21, 'ek' => 9.45, 'ara' => 9.45];
    public const VARSAYILAN_UCRET = ['oran' => 30.0, 'asgari' => 58.82, 'yazi' => 80.68];
    public const ANAHTAR = ['harc' => 'defter_tasdik_harci', 'onay' => 'defter_onaylama_ucreti', 'ucret' => 'noter_ucret_tarifesi', 'kdv' => 'kdv_genel'];

    public const HATA_SAYFA = 'Sayfa sayısı 1 ile 30.000 arasında tam sayı olmalı.';
    public const HATA_ADET = 'Defter adedi 1 ile 100 arasında tam sayı olmalı.';
    public const HATA_SATIR = 'En fazla 20 satır girilebilir. Aynı türdeki defterleri adetle birleştirin.';

    /** Kalemler (sonuç anahtarları); harc mühürlemeyi içerir. */
    public const KALEMLER = ['harc', 'muhur', 'ucret', 'yazi', 'onay', 'kdv', 'toplam'];

    /** @return array{harc: array<string, float>, onay: array<string, float>, ucret: array<string, float>, kdv: float} */
    public static function parametreler(callable $get): array
    {
        $json = static function (string $raw, array $def): array {
            $t = json_decode($raw, true);
            foreach ($def as $k => $v) {
                if (is_array($t) && isset($t[$k]) && is_numeric($t[$k]) && (float) $t[$k] >= 0) {
                    $def[$k] = (float) $t[$k];
                }
            }
            return $def;
        };
        $raw = trim((string) $get(self::ANAHTAR['kdv'], '20'));
        $kdv = preg_match('/^\d+\.\d{1,2}$/', $raw) ? (float) $raw : Num::parse($raw);
        return [
            'harc' => $json((string) $get(self::ANAHTAR['harc'], ''), self::VARSAYILAN_HARC),
            'onay' => $json((string) $get(self::ANAHTAR['onay'], ''), self::VARSAYILAN_ONAY),
            'ucret' => $json((string) $get(self::ANAHTAR['ucret'], ''), self::VARSAYILAN_UCRET),
            'kdv' => $kdv !== null && is_finite($kdv) && $kdv >= 0 && $kdv <= 100 ? $kdv : 20.0,
        ];
    }

    /**
     * Bir defterin tasdik ücreti. Sayfa yalnız açılışta kullanılır.
     * @return array{harc: float, muhur: float, ucret: float, yazi: float, onay: float, kdv: float, toplam: float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, string $tasdik, ?float $sayfa, array $p): array
    {
        if (!isset(self::TURLER[$tur], self::TASDIKLER[$tasdik])) {
            throw new \InvalidArgumentException('Defter ve tasdik türünü seçin.');
        }
        $acilis = $tasdik === 'acilis';
        $s = !$acilis ? 0.0 : ($sayfa !== null && is_finite($sayfa) && abs($sayfa) <= 1e18 ? $sayfa : -1.0);
        $f = self::formul($tur, $tasdik, $s, $p);
        if ($f !== null) {
            return $f;
        }
        if ($acilis && !self::tam($s, self::AZAMI_SAYFA)) {
            throw new \InvalidArgumentException(self::HATA_SAYFA);
        }
        $h = $p['harc'];
        $o = $p['onay'];
        $u = $p['ucret'];
        $muaf = $tur === 'kooperatif';
        $muhur = $acilis && !$muaf ? Num::round2($h['muhur'] * max(1.0, ceil($s / 50) - 1)) : 0.0;
        $harc = $muaf ? 0.0 : Num::round2($h[$tur] + $muhur);
        $ucret = $muaf ? 0.0 : max($u['asgari'], Num::round2($harc * $u['oran'] / 100));
        $yazi = Num::round2($u['yazi'] * self::YAZI_SAYFA[$tasdik]);
        $onay = $acilis ? Num::round2($o['ilk'] + $o['ek'] * floor((max(0.0, $s - 100) + 50) / 100)) : $o['ara'];
        $kdv = Num::round2(($ucret + $yazi + $onay) * $p['kdv'] / 100);
        return ['harc' => $harc, 'muhur' => $muhur, 'ucret' => $ucret, 'yazi' => $yazi, 'onay' => $onay, 'kdv' => $kdv,
            'toplam' => Num::round2($harc + $ucret + $yazi + $onay + $kdv)];
    }

    private static function tam(?float $v, int $max): bool
    {
        return $v !== null && is_finite($v) && floor($v) === $v && $v >= 1 && $v <= $max;
    }

    /** Yayındaki formülle hesap; yoksa null. @return array<string, float>|null */
    private static function formul(string $tur, string $tasdik, float $sayfa, array $p): ?array
    {
        try {
            return Arac::sayilar('deftertasdik', self::formulGirdisi($tur, $tasdik, $sayfa, $p), self::KALEMLER);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), 0, $e);
        }
    }

    /** formul.json girdileri (testler de kullanır). */
    public static function formulGirdisi(string $tur, string $tasdik, float $sayfa, array $p): array
    {
        return [
            'tur' => $tur, 'tasdik' => $tasdik, 'sayfa' => $sayfa,
            'harc_isletme' => $p['harc']['isletme'], 'harc_serbest' => $p['harc']['serbest'], 'harc_bilanco' => $p['harc']['bilanco'], 'harc_muhur' => $p['harc']['muhur'],
            'ucret_orani' => $p['ucret']['oran'], 'asgari_ucret' => $p['ucret']['asgari'], 'yazi_ucreti' => $p['ucret']['yazi'],
            'onay_ilk' => $p['onay']['ilk'], 'onay_ek' => $p['onay']['ek'], 'onay_ara' => $p['onay']['ara'], 'kdv_orani' => $p['kdv'],
        ];
    }

    /** Açılışta aynı tutarın ödendiği sayfa aralığı: 1–100, sonra her yüzlükte 01–49, 50, 51–00; kooperatifte 1–149, 150–249… @return array{0:int, 1:int} */
    public static function basamak(int $sayfa, string $tur = 'bilanco'): array
    {
        if ($tur === 'kooperatif') {
            $alt = intdiv($sayfa - 50, 100) * 100 + 50;
            return $sayfa < 150 ? [1, 149] : [$alt, $alt + 99];
        }
        if ($sayfa <= 100) {
            return [1, 100];
        }
        $yuz = intdiv($sayfa - 1, 100) * 100;
        $k = $sayfa - $yuz;
        return $k < 50 ? [$yuz + 1, $yuz + 49] : ($k === 50 ? [$sayfa, $sayfa] : [$yuz + 51, $yuz + 100]);
    }

    /** Sayfa sayısı ipucu (yalnız açılış): bir alt basamağın farkı ve aynı tutarla gidilebilecek sayfa. */
    public static function ipucu(string $tur, int $sayfa, int $adet, array $p): string
    {
        [$alt, $ust] = self::basamak($sayfa, $tur);
        if ($alt === 1) {
            return $sayfa < $ust ? $ust . ' sayfaya kadar (' . $ust . ' dahil) tutar aynıdır.' : '';
        }
        $fark = Num::round2(self::hesapla($tur, 'acilis', (float) $sayfa, $p)['toplam'] - self::hesapla($tur, 'acilis', (float) ($alt - 1), $p)['toplam']);
        return Num::format($sayfa) . ' sayfa yerine ' . Num::format($alt - 1) . ' sayfalık defterde ' . ($adet > 1 ? 'defter başına ' : '') . tl($fark) . ' TL daha az ödenir.'
            . ($ust > $sayfa ? ' Aynı tutarla ' . Num::format($ust) . ' sayfaya kadar tasdik yapılır.' : '');
    }

    /** Satırın kısa adı: "Bilanço esası, açılış, 300 sayfa". */
    public static function satirAdi(string $tur, string $tasdik, ?int $sayfa): string
    {
        return self::TUR_KISA[$tur] . ', ' . ['acilis' => 'açılış', 'ara' => 'ara', 'kapanis' => 'kapanış'][$tasdik] . ($tasdik === 'acilis' ? ', ' . Num::format((float) $sayfa) . ' sayfa' : '');
    }

    /**
     * Defter listesinin toplamı.
     * @param list<array{tur: string, tasdik: string, sayfa: string, adet: string}> $satirlar form satırları
     * @return array{satirlar: list<array>, toplam: array<string, float>, adet: int, ipuclari: string[]}
     * @throws \InvalidArgumentException kod: satır sırası × 2 + (0 sayfa, 1 adet) + 1; satırdan bağımsız hatada 0
     */
    public static function liste(array $satirlar, array $p): array
    {
        if (count($satirlar) > self::AZAMI_SATIR) {
            throw new \InvalidArgumentException(self::HATA_SATIR);
        }
        $cok = count($satirlar) > 1;
        $det = [];
        $ipuclari = [];
        $top = array_fill_keys(self::KALEMLER, 0.0);
        $adetTop = 0;
        foreach ($satirlar as $i => $r) {
            $on = $cok ? ($i + 1) . '. defter: ' : '';
            $sayfa = Num::parse($r['sayfa']);
            try {
                $b = self::hesapla($r['tur'], $r['tasdik'], $sayfa, $p);
            } catch (\InvalidArgumentException $e) {
                throw new \InvalidArgumentException($on . $e->getMessage(), $i * 2 + 1, $e);
            }
            $adet = Num::parse($r['adet']);
            if (!self::tam($adet, self::AZAMI_ADET)) {
                throw new \InvalidArgumentException($on . self::HATA_ADET, $i * 2 + 2);
            }
            $adet = (int) $adet;
            $acilis = $r['tasdik'] === 'acilis';
            foreach (self::KALEMLER as $k) {
                $top[$k] = Num::round2($top[$k] + Num::round2($b[$k] * $adet));
            }
            $adetTop += $adet;
            $det[] = ['ad' => self::satirAdi($r['tur'], $r['tasdik'], $acilis ? (int) $sayfa : null), 'adet' => $adet, 'birim' => $b, 'tutar' => Num::round2($b['toplam'] * $adet)];
            $ip = $acilis ? self::ipucu($r['tur'], (int) $sayfa, $adet, $p) : '';
            if ($ip !== '') {
                $ipuclari[] = $on . $ip;
            }
        }
        return ['satirlar' => $det, 'toplam' => $top, 'adet' => $adetTop, 'ipuclari' => $ipuclari];
    }

    /**
     * Form girdisi (tur[], tasdik[], sayfa[], adet[]; "ekle" JS kapalıyken satır ekler). Girdi yoksa varsayılan tek defter hesaplanır.
     * @return array{satirlar: list<array>, sonuc: ?array, hata: ?string, hataAlan: string, dolu: bool}
     */
    public static function sorgu(array $q, array $p): array
    {
        $dizi = static fn (string $k): array => is_array($q[$k] ?? null) ? array_values($q[$k]) : [];
        $al = ['tur' => $dizi('tur'), 'tasdik' => $dizi('tasdik'), 'sayfa' => $dizi('sayfa'), 'adet' => $dizi('adet')];
        $n = max(array_map('count', $al));
        $satirlar = [];
        for ($i = 0; $i < min($n, self::AZAMI_SATIR + 1); $i++) {
            $m = static fn (string $k): string => is_string($al[$k][$i] ?? null) ? trim($al[$k][$i]) : self::VARSAYILAN_SATIR[$k];
            $satirlar[] = [
                'tur' => isset(self::TURLER[$m('tur')]) ? $m('tur') : self::VARSAYILAN_SATIR['tur'],
                'tasdik' => isset(self::TASDIKLER[$m('tasdik')]) ? $m('tasdik') : self::VARSAYILAN_SATIR['tasdik'],
                'sayfa' => mb_substr($m('sayfa'), 0, 20), 'adet' => mb_substr($m('adet'), 0, 20),
            ];
        }
        $satirlar = $satirlar ?: [self::VARSAYILAN_SATIR];
        if (isset($q['ekle']) && count($satirlar) < self::AZAMI_SATIR) {
            $satirlar[] = self::VARSAYILAN_SATIR;
        }
        $sonuc = $hata = null;
        $alan = '';
        try {
            $sonuc = self::liste($satirlar, $p);
        } catch (\InvalidArgumentException $e) {
            $hata = $e->getMessage();
            $kod = (int) $e->getCode();
            $alan = $kod > 0 ? ($kod % 2 ? 'sayfa:' : 'adet:') . intdiv($kod - 1, 2) : '';
        }
        return ['satirlar' => array_slice($satirlar, 0, self::AZAMI_SATIR), 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $alan, 'dolu' => $n > 0];
    }
}
