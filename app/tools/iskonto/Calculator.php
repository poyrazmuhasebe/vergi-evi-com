<?php
declare(strict_types=1);

namespace App\Tools\Iskonto;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * İskonto (indirim) hesabı: tek veya zincir iskonto, toplam etkin iskonto oranı, isteğe bağlı KDV ve
 * hedef net fiyattan gereken iskonto oranı.
 *
 *   zincir: kalan_i = kalan_(i−1) × (1 − r_i / 100); net = liste × Π(1 − r_i / 100)
 *   etkin oran = (1 − net / liste) × 100
 *   hedef: gereken (ek) oran = (1 − hedef / (liste × Π(1 − r_i / 100))) × 100
 *   KDV iskonto sonrası tutar üzerinden: KDV = net × k / 100
 *
 * Yuvarlama yalnızca gösterimde yapılır. Aynı formül assets/js/tools/iskonto.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar, zincir adımları ve sonuçlar onunla hesaplanır (ilk tanım
 * app/tools/iskonto/formul.json; oran listesi bu sınıfta ayrıştırılıp liste girdisi olarak verilir); yoksa ya da formül hata
 * verirse aşağıdaki kod (yedek) çalışır. KDV oranı denetimi (mesajı yürürlükteki genel orana göre değişir) kodda kalır ve koddaki
 * sırayla — tür ve liste fiyatı geçerliyse, formülün kalan doğrulamalarından önce — yapılır.
 */
final class Calculator
{
    public const MODLAR = ['zincir', 'hedef'];
    public const INDIRIMLI_KDV = [0, 1, 10];
    public const AZAMI_ORAN_SAYISI = 10;
    public const ORAN_HATA = 'İskonto oranlarını 10+5+2 biçiminde girin; her oran 0 ile 100 arasında olmalı, ondalık için virgül kullanın (ör. 2,5).';

    /** @return int[] indirimli oranlar + ortak parametre kdv_genel */
    public static function kdvOranlari(): array
    {
        $o = array_values(array_unique([...self::INDIRIMLI_KDV, self::genelOran()]));
        sort($o);
        return $o;
    }

    public static function genelOran(): int
    {
        $g = Tax::float('kdv_genel');
        return is_finite($g) && $g >= 1 && $g < 100 && floor($g) === $g ? (int) $g : (int) Tax::DEFAULTS['kdv_genel'];
    }

    private static function oranMetni(): string
    {
        $p = array_map(static fn (int $o): string => '%' . $o, self::kdvOranlari());
        $son = array_pop($p);
        return ($p ? implode(', ', $p) . ' veya ' : '') . $son;
    }

    /**
     * "10+5+2", "%10 + %5", "10; 5; 2,5" → [10, 5, 2.5]. Boş → []. Ayırıcılar: + ; / boşluk (virgül ondalıktır).
     * @return float[]
     * @throws \InvalidArgumentException
     */
    public static function oranlar(string $s): array
    {
        $s = trim(str_replace('%', ' ', $s));
        if ($s === '') {
            return [];
        }
        $out = [];
        foreach (preg_split('/[+;\/\s]+/u', $s, -1, PREG_SPLIT_NO_EMPTY) as $p) {
            $n = Num::parse($p);
            if ($n === null || is_nan($n) || $n < 0 || $n > 100) {
                throw new \InvalidArgumentException(self::ORAN_HATA);
            }
            $out[] = $n;
        }
        if (count($out) > self::AZAMI_ORAN_SAYISI) {
            throw new \InvalidArgumentException('En fazla ' . self::AZAMI_ORAN_SAYISI . ' iskonto oranı girilebilir.');
        }
        return $out;
    }

    /** Boş, sonlu olmayan ya da dilin sayı sınırını (10¹⁸) aşan sayı formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa null); doğrulama hatası DogrulamaHatasi (InvalidArgumentException) olarak fırlar.
     * @param array<int, int|float> $oranlar
     * @return array<string, mixed>|null
     */
    private static function formul(string $mod, ?float $liste, array $oranlar, ?float $hedef, ?int $kdv): ?array
    {
        $satirlar = [];
        foreach (array_values($oranlar) as $r) {
            if (!is_finite((float) $r) || abs((float) $r) > 1e18) {
                return null; // ayrıştırılmamış geçersiz oran (yalnız doğrudan çağrıda): koddaki hesap
            }
            $satirlar[] = ['oran' => (float) $r];
        }
        $c = Arac::calistir('iskonto', ['mod' => $mod, 'liste' => self::sn($liste), 'oranlar' => $satirlar, 'hedef' => self::sn($hedef),
            'kdv_var' => $kdv === null ? 0.0 : 1.0, 'kdv_orani' => (float) ($kdv ?? 0)]);
        if ($c === null) {
            return null;
        }
        $hedefli = $mod === 'hedef';
        $ok = ($c['adimlar'] ?? null) instanceof Plan && count($c['adimlar']->satirlar) === count($satirlar)
            && ($hedefli ? is_float($c['gereken'] ?? null) && is_float($c['hedef_iskonto'] ?? null) : true);
        foreach (['net', 'iskonto', 'etkin', 'kdv', 'kdvDahil'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $adimlar = [];
        if ($ok) {
            foreach ($c['adimlar']->satirlar as $i => $r) {
                if (!is_float($r['iskonto'] ?? null) || !is_float($r['kalan'] ?? null)) {
                    $ok = false;
                    break;
                }
                $adimlar[] = ['oran' => $oranlar[$i], 'iskonto' => $r['iskonto'], 'kalan' => $r['kalan']];
            }
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'iskonto']);
            return null;
        }
        if ($hedefli) {
            $adimlar[] = ['oran' => $c['gereken'], 'iskonto' => $c['hedef_iskonto'], 'kalan' => $hedef];
        }
        return [
            'liste' => $liste, 'adimlar' => $adimlar, 'net' => $c['net'], 'iskonto' => $c['iskonto'], 'etkin' => $c['etkin'],
            'gereken' => $hedefli ? $c['gereken'] : null, 'hedef' => $hedefli ? $hedef : null, 'kdvOrani' => $kdv, 'kdv' => $c['kdv'], 'kdvDahil' => $c['kdvDahil'],
        ];
    }

    /**
     * @param float[] $oranlar zincir iskonto oranları (%)
     * @param ?int $kdv KDV oranı; null = KDV eklenmez
     * @return array{liste:float, adimlar:array<int, array{oran:float, iskonto:float, kalan:float}>, net:float, iskonto:float,
     *               etkin:float, gereken:?float, hedef:?float, kdvOrani:?int, kdv:float, kdvDahil:float}
     * @throws \InvalidArgumentException
     */
    public static function hesap(string $mod, ?float $liste, array $oranlar, ?float $hedef = null, ?int $kdv = null): array
    {
        // KDV oranı denetimi koddaki sırasıyla: tür ve liste fiyatı geçerliyse, kalan denetimlerden önce (formül yolunda da)
        if ($kdv !== null && !in_array($kdv, self::kdvOranlari(), true) && in_array($mod, self::MODLAR, true)
            && $liste !== null && is_finite($liste) && $liste > 0 && $liste <= 1e13) {
            throw new \InvalidArgumentException('KDV oranı ' . self::oranMetni() . ' olmalıdır.');
        }
        $f = self::formul($mod, $liste, $oranlar, $hedef, $kdv);
        if ($f !== null) {
            return $f;
        }
        if (!in_array($mod, self::MODLAR, true)) {
            throw new \InvalidArgumentException('Hesaplama türünü seçin.');
        }
        if ($liste === null || !is_finite($liste) || $liste <= 0 || $liste > 1e13) {
            throw new \InvalidArgumentException('Liste fiyatını girin (0\'dan büyük olmalı).');
        }
        if ($kdv !== null && !in_array($kdv, self::kdvOranlari(), true)) {
            throw new \InvalidArgumentException('KDV oranı ' . self::oranMetni() . ' olmalıdır.');
        }
        if ($mod === 'zincir' && !$oranlar) {
            throw new \InvalidArgumentException('En az bir iskonto oranı girin (ör. 10 veya 10+5+2).');
        }
        $adimlar = [];
        $kalan = $liste;
        foreach ($oranlar as $r) {
            $isk = $kalan * $r / 100;
            $kalan -= $isk;
            $adimlar[] = ['oran' => $r, 'iskonto' => $isk, 'kalan' => $kalan];
        }
        $gereken = null;
        if ($mod === 'hedef') {
            if ($hedef === null || !is_finite($hedef) || $hedef <= 0 || $hedef > 1e13) {
                throw new \InvalidArgumentException('Hedef net fiyatı girin (0\'dan büyük olmalı).');
            }
            if ($kalan <= 0) {
                throw new \InvalidArgumentException('Uygulanmış iskontolar fiyatı sıfırlıyor; hedef fiyat için ek iskonto hesaplanamaz.');
            }
            if ($hedef > $kalan) {
                throw new \InvalidArgumentException($oranlar
                    ? 'Hedef net fiyat, uygulanmış iskontolardan sonraki fiyattan büyük olamaz.'
                    : 'Hedef net fiyat liste fiyatından büyük olamaz.');
            }
            $gereken = (1 - $hedef / $kalan) * 100;
            $isk = $kalan - $hedef;
            $adimlar[] = ['oran' => $gereken, 'iskonto' => $isk, 'kalan' => $hedef];
            $kalan = $hedef;
        }
        $kdvTutar = $kdv === null ? 0.0 : $kalan * $kdv / 100;
        return [
            'liste' => $liste,
            'adimlar' => $adimlar,
            'net' => $kalan,
            'iskonto' => $liste - $kalan,
            'etkin' => (1 - $kalan / $liste) * 100,
            'gereken' => $gereken,
            'hedef' => $mod === 'hedef' ? $hedef : null,
            'kdvOrani' => $kdv,
            'kdv' => $kdvTutar,
            'kdvDahil' => $kalan + $kdvTutar,
        ];
    }

    /**
     * JS kapalıyken gelen form değerlerini okur ve hesaplar (betikle aynı kurallar).
     * @param array<string, mixed> $q mod, liste, oranlar, hedef, kdv ('yok'|'ekle'), oran
     * @return array{in: array{mod:string, liste:string, oranlar:string, hedef:string, kdv:string, oran:int}, sonuc:?array, hata:?string, dolu:bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => array_key_exists($k, $q) ? (is_string($q[$k]) ? trim($q[$k]) : '') : $d;
        $modRaw = $s('mod', 'zincir');
        $modOk = in_array($modRaw, self::MODLAR, true);
        $oranRaw = $s('oran', (string) self::genelOran());
        $oran = preg_match('/^\d{1,3}$/', $oranRaw) ? (int) $oranRaw : -1;
        $in = [
            'mod' => $modOk ? $modRaw : 'zincir',
            'liste' => $s('liste'),
            'oranlar' => $s('oranlar'),
            'hedef' => $s('hedef'),
            'kdv' => $s('kdv') === 'ekle' ? 'ekle' : 'yok',
            'oran' => in_array($oran, self::kdvOranlari(), true) ? $oran : self::genelOran(),
        ];
        $hedefKullan = $in['mod'] === 'hedef';
        $dolu = $in['liste'] !== '' || $in['oranlar'] !== '' || ($hedefKullan && $in['hedef'] !== '');
        $sonuc = null;
        $hata = null;
        if ($dolu) {
            $l = Num::parse($in['liste']);
            $h = $hedefKullan ? Num::parse($in['hedef']) : null;
            try {
                if (!$modOk) {
                    throw new \InvalidArgumentException('Hesaplama türünü seçin.');
                }
                if (($l !== null && is_nan($l)) || ($h !== null && is_nan($h))) {
                    throw new \InvalidArgumentException('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).');
                }
                $sonuc = self::hesap($in['mod'], $l, self::oranlar($in['oranlar']), $h, $in['kdv'] === 'ekle' ? $oran : null);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu];
    }
}
