<?php
declare(strict_types=1);

namespace App\Tools\Vergicezasi;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Vergi cezaları (213 sayılı VUK).
 *
 * Vergi ziyaı (md. 344): ziyaa uğratılan verginin 1 katı; 359. maddedeki fiillerle (kaçakçılık) 3 katı, bu fiillere iştirak
 * edenlere 1 katı. İnceleme/takdir sevkinden önce kendiliğinden süresinden sonra verilen beyannamelerde ceza %50 oranında
 * uygulanır (md. 344/3). Mükellefiyet tesis ettirmeden faaliyette bulunularak ziya: ceza %50 artırılır (md. 344/5, 7524 s.K.).
 * Usulsüzlük (md. 352, 1 sayılı cetvel 2026, VUK GT Sıra No: 588): mükellef grubu × derece; re'sen takdiri gerektiren fiilde 2 kat;
 * aynı takvim yılında aynı nevi usulsüzlük tekrarında sonraki her biri için ilk cezanın 1/4'ü (md. 337).
 * Özel usulsüzlük (md. 353): 1. bent belge başına meblağın %10'u, ilk tespitte 17.000 TL'den, sonraki tespitlerde 2 sayılı cetvelden
 * az olmamak üzere, yıllık her belge nevi için 17.000.000 TL'yi geçemez; 2. bent belge başına cetvel tutarı, tespit başına
 * 1.700.000, yıllık 17.000.000 TL üst sınır; 3. bent belge başına 8.700 TL, yıllık 87.000 TL; 4. bent tespit başına 3.000 TL.
 * 7524 s.K. katları: alıcının 5 iş günü içinde bildirmesi hâlinde düzenleyene 3 kat, VUK dışı belge 2 kat, ikisi birlikte 6 kat.
 * Tekerrür (md. 339): vergi ziyaı cezası %50, usulsüzlük cezası %25 artırılır; artırım kesinleşen önceki cezayı aşamaz.
 * En az ceza haddi (md. 343): damga vergisinde ceza her kâğıt için 150 TL'den az olamaz (araç tek kâğıt varsayar); diğer vergilerde
 * 300 TL'ye ulaşmayan ceza kesilmez.
 * İndirim (md. 376, 7524 s.K. sonrası tek bent): vergi ve cezanın kalan yarısı 30 gün içinde başvurulup vadesinde ödenirse cezanın
 * yarısı indirilir. Ek md. 1: fiil bazında toplamı 40.000 TL'yi aşmayan usulsüzlük ve özel usulsüzlük cezalarında indirim oranı
 * %50 artırımlı (yani %75) uygulanır; 40.000 TL'yi aşanlar uzlaşmaya konu edilebilir. Vergi ziyaı cezası uzlaşmaya konu edilebilir
 * (359. madde fiilleri hariç).
 * Aynı hesap assets/js/tools/vergicezasi.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa üç hesap da onunla yapılır (ilk tanım app/tools/vergicezasi/formul.json; girdi `mod`);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır. Cetvel ve sınır tutarları ($p) formüle girdi olarak verilir.
 */
final class Calculator
{
    public const GRUPLAR = [
        'sermaye' => 'Sermaye şirketleri',
        'birinci' => 'Birinci sınıf tüccar ve serbest meslek erbabı (sermaye şirketi dışı)',
        'ikinci' => 'İkinci sınıf tüccarlar',
        'beyan' => 'Beyanname usulüyle gelir vergisine tabi diğerleri',
        'basit' => 'Kazancı basit usulde tespit edilenler',
        'muaf' => 'Gelir vergisinden muaf esnaf',
    ];
    public const FIILLER = ['normal' => 'Vergi ziyaı (1 kat)', 'kacakcilik' => 'VUK 359 fiilleri – kaçakçılık (3 kat)', 'istirak' => 'VUK 359 fiillerine iştirak (1 kat)'];
    public const BENTLER = [
        '1' => '353/1 – Fatura, gider pusulası, müstahsil veya serbest meslek makbuzu vermeme/almama',
        '2' => '353/2 – Perakende satış fişi, ÖKC fişi, sevk irsaliyesi vb. düzenlememe',
        '3' => '353/3 – Vergi mükellefi olmayanın belge almaması',
        '4' => '353/4 – Defteri bulundurmama, günü gününe kayıt yapmama, levha asmama',
    ];
    public const KATLAR = ['1' => 'Normal', '3' => 'Alıcı 5 iş günü içinde bildirdi (düzenleyene 3 kat)', '2' => 'VUK kapsamı dışında belge düzenlendi (2 kat)', '6' => 'VUK dışı belge ve alıcı bildirdi (6 kat)'];

    public const V_USUL = '{"sermaye":[35000,17000],"birinci":[17000,8700],"ikinci":[8700,6000],"beyan":[6000,4000],"basit":[4000,2600],"muaf":[2600,1700]}';
    public const V_CETVEL = '[17000,35000,53000,70000,87000,170000]';
    public const VARSAYILAN = ['ozelYillik' => 17000000.0, 'ozelTespit' => 1700000.0, 'ozel3' => 8700.0, 'ozel3Yillik' => 87000.0,
        'ozel4' => 3000.0, 'uzlasma' => 40000.0, 'enAz' => 300.0, 'enAzDamga' => 150.0];
    public const ANAHTAR = ['ozelYillik' => 'vergicezasi_ozel_yillik_ust', 'ozelTespit' => 'vergicezasi_ozel_tespit_ust', 'ozel3' => 'vergicezasi_ozel_3',
        'ozel3Yillik' => 'vergicezasi_ozel_3_yillik', 'ozel4' => 'vergicezasi_ozel_4', 'uzlasma' => 'vergicezasi_uzlasma_siniri',
        'enAz' => 'vergicezasi_en_az', 'enAzDamga' => 'vergicezasi_en_az_damga'];

    public const BICIM_HATA = 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 100.000).';
    public const VERGI_HATA = 'Ziyaa uğratılan vergiyi girin (0\'dan büyük olmalı).';
    public const ONCEKI_HATA = 'Önceki kesinleşen ceza tutarı 0\'dan büyük olmalıdır.';
    public const ADET_HATA = 'Adet 1 ile 100.000 arasında bir tam sayı olmalıdır.';
    public const MEBLAG_HATA = 'Belgeye yazılması gereken tutarı girin (0\'dan büyük olmalı).';
    public const SECIM_HATA = 'Geçersiz seçim; formu yeniden doldurun.';

    /** @return array<string, mixed> */
    public static function params(?callable $get = null): array
    {
        $get ??= static fn (string $k, string $d): string => Tax::get($k, $d);
        $out = [];
        foreach (self::ANAHTAR as $k => $key) {
            $raw = trim((string) $get($key, (string) self::VARSAYILAN[$k]));
            $v = is_numeric($raw) ? (float) $raw : Num::parse($raw);
            $out[$k] = $v !== null && is_finite($v) && $v >= 0 ? $v : self::VARSAYILAN[$k];
        }
        $u = json_decode((string) $get('vergicezasi_usulsuzluk', self::V_USUL), true);
        $ok = is_array($u);
        foreach (array_keys(self::GRUPLAR) as $g) {
            $ok = $ok && isset($u[$g]) && is_array($u[$g]) && count($u[$g]) === 2 && is_numeric($u[$g][0]) && is_numeric($u[$g][1]);
        }
        $u = $ok ? $u : json_decode(self::V_USUL, true);
        $out['usul'] = [];
        foreach (array_keys(self::GRUPLAR) as $g) {
            $out['usul'][$g] = [(float) $u[$g][0], (float) $u[$g][1]];
        }
        $c = json_decode((string) $get('vergicezasi_ozel_cetvel', self::V_CETVEL), true);
        $ok = is_array($c) && count($c) === 6 && count(array_filter($c, 'is_numeric')) === 6;
        $out['cetvel'] = array_map('floatval', $ok ? array_values($c) : json_decode(self::V_CETVEL, true));
        return $out;
    }

    /** İndirim ve uzlaşma bilgisi (md. 376, ek md. 1). */
    private static function indirim(float $ceza, bool $usulsuzluk, bool $uzlasmaVar, array $p): array
    {
        $oran = $usulsuzluk && $ceza <= $p['uzlasma'] ? 75.0 : 50.0;
        $indirim = Num::round2($ceza * $oran / 100);
        $uzlasma = $usulsuzluk ? $ceza > $p['uzlasma'] : $uzlasmaVar && $ceza > 0;
        return ['indirimOran' => $oran, 'indirim' => $indirim, 'indirimli' => Num::round2($ceza - $indirim), 'uzlasma' => $uzlasma];
    }

    /**
     * Yayındaki formülle hesap: $g moda özgü girdiler (diğerleri 0), $p tutarları eklenir. Formül yoksa/bozuksa ya da
     * $p'de sonlu olmayan tutar varsa null (koddaki hesap). Doğrulama hatası InvalidArgumentException olarak fırlar.
     * @param array<string, float|string> $g
     * @param string[] $anahtarlar
     * @return array<string, float>|null
     */
    private static function formul(array $g, array $p, array $anahtarlar): ?array
    {
        $girdi = $g + ['vergi' => 0.0, 'fiil' => 'normal', 'gec_beyan' => 0.0, 'kayit_disi' => 0.0, 'damga' => 0.0, 'tekerrur' => 0.0,
            'onceki_ceza_var' => 0.0, 'onceki_ceza' => 0.0, 'grup' => 'sermaye', 'derece' => 1.0, 'resen' => 0.0, 'cetvel_tutari' => 0.0, 'adet' => 0.0,
            'bent' => '1', 'meblag' => 0.0, 'tespit' => 0.0, 'katsayi' => 0.0, 'tespit_asgari' => 0.0];
        foreach (['en_az_ceza' => 'enAz', 'en_az_damga' => 'enAzDamga', 'uzlasma_siniri' => 'uzlasma', 'ozel_yillik_ust' => 'ozelYillik',
            'ozel_tespit_ust' => 'ozelTespit', 'ozel3_tutari' => 'ozel3', 'ozel3_yillik_ust' => 'ozel3Yillik', 'ozel4_tutari' => 'ozel4'] as $ad => $k) {
            $v = $p[$k] ?? null;
            if (!is_int($v) && !is_float($v) || !is_finite((float) $v)) {
                return null;
            }
            $girdi[$ad] = (float) $v;
        }
        foreach ($girdi as $v) {
            if (is_float($v) && !is_finite($v)) {
                return null;
            }
        }
        return Arac::sayilar('vergicezasi', $girdi, $anahtarlar);
    }

    /** Sonlu olmayan kullanıcı tutarı formüle −1 olarak verilir (koddaki denetimle aynı hata metni). */
    private static function sn(?float $x): float
    {
        return $x !== null && is_finite($x) ? $x : -1.0;
    }

    /** Uygun tam sayı değilse (formül sayı sınırı dışında) null; formül yerine koddaki hesap çalışır. */
    private static function tamSayi(int $x): ?float
    {
        return abs($x) <= 1e15 ? (float) $x : null;
    }

    /**
     * Vergi ziyaı cezası (md. 344).
     * @param ?float $onceki tekerrürde kesinleşen önceki ceza (artırım üst sınırı); null: sınırsız
     */
    public static function vergiZiyai(float $vergi, string $fiil, bool $gecBeyan, bool $kayitDisi, bool $tekerrur, ?float $onceki, bool $damga, array $p): array
    {
        $f = self::formul(['mod' => 'vz', 'vergi' => self::sn($vergi), 'fiil' => $fiil, 'gec_beyan' => $gecBeyan ? 1.0 : 0.0, 'kayit_disi' => $kayitDisi ? 1.0 : 0.0,
            'damga' => $damga ? 1.0 : 0.0, 'tekerrur' => $tekerrur ? 1.0 : 0.0, 'onceki_ceza_var' => $onceki !== null ? 1.0 : 0.0, 'onceki_ceza' => $onceki !== null ? self::sn($onceki) : 0.0],
            $p, ['kat', 'temel', 'gecIndirim', 'kayitArtis', 'tekerrurArtis', 'ceza', 'kesilmez', 'asgariUyg', 'enAz', 'toplam', 'toplamIndirimli', 'indirimOran', 'indirim', 'indirimli', 'uzlasma']);
        if ($f !== null) {
            return ['tur' => 'vz', 'vergi' => $vergi, 'kat' => (int) $f['kat'], 'temel' => $f['temel'], 'gecIndirim' => $f['gecIndirim'], 'kayitArtis' => $f['kayitArtis'],
                'tekerrurArtis' => $f['tekerrurArtis'], 'ceza' => $f['ceza'], 'kesilmez' => $f['kesilmez'] !== 0.0, 'asgariUyg' => $f['asgariUyg'] !== 0.0, 'enAz' => $f['enAz'],
                'toplam' => $f['toplam'], 'toplamIndirimli' => $f['toplamIndirimli'], 'indirimOran' => $f['indirimOran'], 'indirim' => $f['indirim'],
                'indirimli' => $f['indirimli'], 'uzlasma' => $f['uzlasma'] !== 0.0];
        }
        if (!isset(self::FIILLER[$fiil])) {
            throw new \InvalidArgumentException(self::SECIM_HATA);
        }
        if (!Num::valid($vergi, 0.01, 1e13)) {
            throw new \InvalidArgumentException(self::VERGI_HATA);
        }
        if ($tekerrur && $onceki !== null && !Num::valid($onceki, 0.01, 1e13)) {
            throw new \InvalidArgumentException(self::ONCEKI_HATA);
        }
        $kat = $fiil === 'kacakcilik' ? 3 : 1;
        $temel = $vergi * $kat;
        $gec = $gecBeyan ? $temel * 0.5 : $temel;
        $kayit = $kayitDisi ? $gec * 1.5 : $gec;
        $artis = 0.0;
        if ($tekerrur) {
            $artis = $kayit * 0.5;
            if ($onceki !== null) {
                $artis = min($artis, $onceki);
            }
        }
        $ceza = Num::round2($kayit + $artis);
        $enAz = $damga ? $p['enAzDamga'] : $p['enAz'];
        $kesilmez = !$damga && $ceza > 0 && $ceza < $enAz;
        $asgariUyg = $damga && $ceza < $enAz;
        if ($kesilmez) {
            $ceza = 0.0;
        } elseif ($asgariUyg) {
            $ceza = $enAz; // damga vergisi: kâğıt başına en az ceza (1 kâğıt)
        }
        $ind = self::indirim($ceza, false, $fiil === 'normal', $p);
        return ['tur' => 'vz', 'vergi' => $vergi, 'kat' => $kat, 'temel' => Num::round2($temel), 'gecIndirim' => Num::round2($temel - $gec),
            'kayitArtis' => Num::round2($kayit - $gec), 'tekerrurArtis' => Num::round2($artis), 'ceza' => $ceza, 'kesilmez' => $kesilmez, 'asgariUyg' => $asgariUyg, 'enAz' => $enAz,
            'toplam' => Num::round2($vergi + $ceza), 'toplamIndirimli' => Num::round2($vergi + $ind['indirimli'])] + $ind;
    }

    /** Genel usulsüzlük cezası (md. 352, 337, 339). */
    public static function usulsuzluk(string $grup, int $derece, int $adet, bool $resen, bool $tekerrur, ?float $onceki, array $p): array
    {
        $adetF = self::tamSayi($adet);
        $cetvel = isset(self::GRUPLAR[$grup]) && ($derece === 1 || $derece === 2) ? ($p['usul'][$grup][$derece - 1] ?? null) : 0.0;
        $f = $adetF === null || !is_float($cetvel) ? null : self::formul(['mod' => 'usul', 'grup' => $grup, 'derece' => (float) max(-9, min(9, $derece)), 'adet' => $adetF, 'resen' => $resen ? 1.0 : 0.0,
            'cetvel_tutari' => $cetvel,
            'tekerrur' => $tekerrur ? 1.0 : 0.0, 'onceki_ceza_var' => $onceki !== null ? 1.0 : 0.0, 'onceki_ceza' => $onceki !== null ? self::sn($onceki) : 0.0],
            $p, ['birim', 'sonraki', 'tekerrurArtis', 'ceza', 'indirimOran', 'indirim', 'indirimli', 'uzlasma']);
        if ($f !== null) {
            return ['tur' => 'usul', 'birim' => $f['birim'], 'adet' => $adet, 'sonraki' => $f['sonraki'], 'tekerrurArtis' => $f['tekerrurArtis'], 'ceza' => $f['ceza'],
                'toplamIndirimli' => 0.0, 'indirimOran' => $f['indirimOran'], 'indirim' => $f['indirim'], 'indirimli' => $f['indirimli'], 'uzlasma' => $f['uzlasma'] !== 0.0];
        }
        if (!isset(self::GRUPLAR[$grup]) || ($derece !== 1 && $derece !== 2)) {
            throw new \InvalidArgumentException(self::SECIM_HATA);
        }
        if ($adet < 1 || $adet > 100000) {
            throw new \InvalidArgumentException(self::ADET_HATA);
        }
        if ($tekerrur && $onceki !== null && !Num::valid($onceki, 0.01, 1e13)) {
            throw new \InvalidArgumentException(self::ONCEKI_HATA);
        }
        $birim = $p['usul'][$grup][$derece - 1] * ($resen ? 2 : 1);
        $sonraki = ($adet - 1) * $birim / 4;
        $ceza0 = $birim + $sonraki;
        $artis = 0.0;
        if ($tekerrur) {
            $artis = $ceza0 * 0.25;
            if ($onceki !== null) {
                $artis = min($artis, $onceki);
            }
        }
        $ceza = Num::round2($ceza0 + $artis);
        return ['tur' => 'usul', 'birim' => $birim, 'adet' => $adet, 'sonraki' => Num::round2($sonraki), 'tekerrurArtis' => Num::round2($artis),
            'ceza' => $ceza, 'toplamIndirimli' => 0.0] + self::indirim($ceza, true, true, $p);
    }

    /** Özel usulsüzlük cezası (md. 353/1-4). $tespit: 1–6 (6 = 6. ve sonraki). */
    public static function ozel(string $bent, int $adet, float $meblag, int $tespit, int $katsayi, array $p): array
    {
        $adetF = self::tamSayi($adet);
        $asgari = $tespit >= 1 && $tespit <= 6 ? ($p['cetvel'][$tespit - 1] ?? null) : 0.0;
        $f = $adetF === null || !is_float($asgari) ? null : self::formul(['mod' => 'ozel', 'bent' => $bent, 'adet' => $adetF, 'meblag' => self::sn($meblag),
            'tespit' => (float) max(-9, min(9, $tespit)), 'katsayi' => (float) max(-9, min(9, $katsayi)), 'tespit_asgari' => $asgari],
            $p, ['kat', 'yuzde', 'belge', 'hesap', 'ust', 'sinirlandi', 'ceza', 'indirimOran', 'indirim', 'indirimli', 'uzlasma']);
        if ($f !== null) {
            return ['tur' => 'ozel', 'bent' => $bent, 'adet' => $adet, 'asgari' => $asgari, 'yuzde' => $f['yuzde'], 'kat' => (int) $f['kat'], 'belge' => $f['belge'],
                'hesap' => $f['hesap'], 'ust' => $bent === '4' ? null : $f['ust'], 'sinirlandi' => $f['sinirlandi'] !== 0.0, 'ceza' => $f['ceza'], 'toplamIndirimli' => 0.0,
                'indirimOran' => $f['indirimOran'], 'indirim' => $f['indirim'], 'indirimli' => $f['indirimli'], 'uzlasma' => $f['uzlasma'] !== 0.0];
        }
        if (!isset(self::BENTLER[$bent]) || !isset(self::KATLAR[(string) $katsayi]) || $tespit < 1 || $tespit > 6) {
            throw new \InvalidArgumentException(self::SECIM_HATA);
        }
        if ($adet < 1 || $adet > 100000) {
            throw new \InvalidArgumentException(self::ADET_HATA);
        }
        if ($bent === '1' && !Num::valid($meblag, 0.01, 1e13)) {
            throw new \InvalidArgumentException(self::MEBLAG_HATA);
        }
        $kat = $bent === '1' || $bent === '2' ? $katsayi : 1;
        $asgari = $p['cetvel'][$tespit - 1];
        $ust = null;
        $yuzde = 0.0;
        switch ($bent) {
            case '1':
                $yuzde = $meblag * 0.10;
                $belge = max($yuzde, $asgari) * $kat;
                $ust = $p['ozelYillik'];
                break;
            case '2':
                $belge = $asgari * $kat;
                $ust = min($p['ozelTespit'], $p['ozelYillik']);
                break;
            case '3':
                $belge = $p['ozel3'];
                $ust = $p['ozel3Yillik'];
                break;
            default:
                $belge = $p['ozel4'];
        }
        $hesap = $belge * $adet;
        $ceza = Num::round2($ust !== null ? min($hesap, $ust) : $hesap);
        return ['tur' => 'ozel', 'bent' => $bent, 'adet' => $adet, 'asgari' => $asgari, 'yuzde' => Num::round2($yuzde), 'kat' => $kat,
            'belge' => Num::round2($belge), 'hesap' => Num::round2($hesap), 'ust' => $ust, 'sinirlandi' => $ust !== null && $hesap > $ust,
            'ceza' => $ceza, 'toplamIndirimli' => 0.0] + self::indirim($ceza, true, true, $p);
    }

    /**
     * Sonuç tablosu satırları [etiket, değer, sınıf] (JS'deki satirlar() ile aynı metinler). Sınıf: '' | 'total'.
     * @return list<array{0: string, 1: string, 2: string}>
     */
    public static function satirlar(array $r): array
    {
        $T = static fn (float $n): string => Num::tl($n) . ' TL';
        $E = static fn (float $n): string => '−' . Num::tl($n) . ' TL';
        $A = static fn (float $n): string => '+' . Num::tl($n) . ' TL';
        $o = [];
        if ($r['tur'] === 'vz') {
            $o[] = ['Ziyaa uğratılan vergi', $T($r['vergi']), ''];
            $o[] = ['Temel ceza (' . $r['kat'] . ' kat)', $T($r['temel']), ''];
            if ($r['gecIndirim'] > 0) {
                $o[] = ['Süresinden sonra kendiliğinden beyan (%50 uygulanır)', $E($r['gecIndirim']), ''];
            }
            if ($r['kayitArtis'] > 0) {
                $o[] = ['Mükellefiyetsiz faaliyet artırımı (%50)', $A($r['kayitArtis']), ''];
            }
            if ($r['tekerrurArtis'] > 0) {
                $o[] = ['Tekerrür artırımı (%50)', $A($r['tekerrurArtis']), ''];
            }
            $o[] = ['Vergi ziyaı cezası' . ($r['kesilmez'] ? ' (en az ceza haddinin altında, kesilmez)' : ($r['asgariUyg'] ? ' (damga vergisinde kâğıt başına en az ' . Num::tl($r['enAz'], 0) . ' TL; 1 kâğıt varsayıldı)' : '')), $T($r['ceza']), 'total'];
        } elseif ($r['tur'] === 'usul') {
            $o[] = ['Cetvel tutarı (ilk usulsüzlük)', $T($r['birim']), ''];
            if ($r['adet'] > 1) {
                $o[] = ['Aynı nevi sonraki ' . ($r['adet'] - 1) . ' usulsüzlük (her biri 1/4)', $A($r['sonraki']), ''];
            }
            if ($r['tekerrurArtis'] > 0) {
                $o[] = ['Tekerrür artırımı (%25)', $A($r['tekerrurArtis']), ''];
            }
            $o[] = ['Usulsüzlük cezası', $T($r['ceza']), 'total'];
        } else {
            if ($r['bent'] === '1') {
                $o[] = ['Belge tutarının %10\'u', $T($r['yuzde']), ''];
                $o[] = ['Tespit sırasına göre asgari tutar', $T($r['asgari']), ''];
            } elseif ($r['bent'] === '2') {
                $o[] = ['Tespit sırasına göre belge başına tutar', $T($r['asgari']), ''];
            }
            $o[] = ['Belge başına ceza' . ($r['kat'] > 1 ? ' (' . $r['kat'] . ' kat)' : ''), $T($r['belge']), ''];
            $o[] = [($r['bent'] === '4' ? 'Tespit' : 'Belge') . ' sayısı', (string) $r['adet'], ''];
            if ($r['sinirlandi']) {
                $o[] = ['Hesaplanan (üst sınır uygulanmadan)', $T($r['hesap']), ''];
                $o[] = ['Üst sınır' . ($r['kat'] > 1 ? ' (kat sonrası uygulandı; yorum)' : ''), $T((float) $r['ust']), ''];
            }
            $o[] = ['Özel usulsüzlük cezası', $T($r['ceza']), 'total'];
        }
        $o[] = ['376. madde indirimi (%' . Num::format($r['indirimOran']) . ')', $E($r['indirim']), ''];
        $o[] = ['İndirimli ödenecek ceza', $T($r['indirimli']), 'total'];
        if ($r['tur'] === 'vz') {
            $o[] = ['Vergi aslı + indirimli ceza (gecikme faizi hariç)', $T($r['toplamIndirimli']), ''];
        }
        $o[] = ['Uzlaşma başvurusu', $r['uzlasma'] ? 'Yapılabilir' : 'Yapılamaz', ''];
        return $o;
    }

    /**
     * JS kapalıyken form.
     * @param array<string, string> $q
     */
    public static function form(array $q, array $p): array
    {
        $s = static fn (string $k, string $d = ''): string => trim((string) ($q[$k] ?? $d));
        $in = [
            'mod' => in_array($s('mod'), ['usul', 'ozel'], true) ? $s('mod') : 'vz',
            'vergi' => $s('vergi'), 'fiil' => $s('fiil', 'normal'), 'gec' => $s('gec') === '1' ? '1' : '', 'kayitdisi' => $s('kayitdisi') === '1' ? '1' : '',
            'damga' => $s('damga') === '1' ? '1' : '', 'tekerrur' => $s('tekerrur') === '1' ? '1' : '', 'onceki' => $s('onceki'),
            'grup' => $s('grup', 'sermaye'), 'derece' => $s('derece', '1') === '2' ? '2' : '1', 'adet' => $s('adet', '1'), 'resen' => $s('resen') === '1' ? '1' : '',
            'bent' => $s('bent', '1'), 'oadet' => $s('oadet', '1'), 'meblag' => $s('meblag'), 'tespit' => $s('tespit', '1'), 'katsayi' => $s('katsayi', '1'),
        ];
        $girdi = match ($in['mod']) { 'vz' => $in['vergi'] !== '', 'usul' => $s('grup') !== '', default => $s('bent') !== '' };
        $out = ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'girdi' => $girdi];
        if (!$girdi) {
            return $out;
        }
        $num = static function (string $v, string $alan) use ($out): float|array|null {
            $n = Num::parse($v);
            return $n !== null && is_nan($n) ? ['hata' => self::BICIM_HATA, 'hataAlan' => [$alan]] + $out : $n;
        };
        $tam = static fn (string $v): int => preg_match('~^\d{1,6}$~', $v) ? (int) $v : -1;
        try {
            if ($in['mod'] === 'vz') {
                $v = $num($in['vergi'], 'vergi');
                $o = $in['tekerrur'] === '1' ? $num($in['onceki'], 'onceki') : null;
                foreach ([$v, $o] as $x) {
                    if (is_array($x)) {
                        return $x;
                    }
                }
                $out['sonuc'] = self::vergiZiyai((float) ($v ?? 0), $in['fiil'], $in['gec'] === '1', $in['kayitdisi'] === '1', $in['tekerrur'] === '1', $o, $in['damga'] === '1', $p);
            } elseif ($in['mod'] === 'usul') {
                $o = $in['tekerrur'] === '1' ? $num($in['onceki'], 'onceki') : null;
                if (is_array($o)) {
                    return $o;
                }
                $out['sonuc'] = self::usulsuzluk($in['grup'], (int) $in['derece'], $tam($in['adet']), $in['resen'] === '1', $in['tekerrur'] === '1', $o, $p);
            } else {
                $m = $in['bent'] === '1' ? $num($in['meblag'], 'meblag') : 0.0;
                if (is_array($m)) {
                    return $m;
                }
                $out['sonuc'] = self::ozel($in['bent'], $tam($in['oadet']), (float) ($m ?? 0), $tam($in['tespit']), $tam($in['katsayi']), $p);
            }
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof \App\Core\Formul\DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : match ($e->getMessage()) {
                self::VERGI_HATA => ['vergi'], self::ONCEKI_HATA => ['onceki'], self::MEBLAG_HATA => ['meblag'],
                self::ADET_HATA => [$in['mod'] === 'usul' ? 'adet' : 'oadet'], default => [],
            };
            return ['hata' => $e->getMessage(), 'hataAlan' => $alan] + $out;
        }
        return $out;
    }
}
