<?php
declare(strict_types=1);

namespace App\Tools\Sahislimited;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Bagkurprimi\Calculator as Bagkur;

/**
 * Şahıs işletmesi mi limited şirket mi: aynı vergi öncesi yıllık kârda vergi yükü (sade model; indirim/istisna, geçmiş yıl zararı,
 * ortağa ücret ve başka gelir yok; ortaklar eşit paylı).
 *   Şahıs: GV = kuruş(Tax::incomeTax(kâr, 'diger')) — GVK 103 (gv_tarife_diger).
 *   Limited: KV = kuruş(kâr × kurumlarvergisi_genel_oran); dağıtılan = kuruş((kâr − KV) × d); ortak brütü = kuruş(dağıtılan / n);
 *   stopaj = kuruş(brüt × kardagitimi_stopaj_orani) (GVK 94/6-b-i); istisna sonrası = kuruş(brüt × (100 − kar_payi_istisna_orani)) (GVK 22/3);
 *   istisna sonrası > tarifenin 2. dilim tutarı (GVK 86/1-c) → beyan: nihai vergi = kuruş(tarife(istisna sonrası)), stopaj mahsup; değilse stopaj nihai.
 *   Bağ-Kur (5510 md. 4/1-b): kişi başı aylık prim × 12; limitedde her ortak; vergiye katılmaz, ayrı satır.
 *
 * Formül sistemi: yayında sürüm varsa doğrulamalar ve tutarlar onunla (app/tools/sahislimited/formul.json); yoksa ya da formül hata
 * verirse kod() (yedek) aynı işlem sırasıyla hesaplar. Aynı hesap assets/js/tools/sahislimited.js'te.
 */
final class Calculator
{
    public const PARAMETRELER = ['kurumlarvergisi_genel_oran', 'kardagitimi_stopaj_orani', 'kar_payi_istisna_orani'];
    public const CIKTILAR = ['sahis_gv', 'sahis_net', 'sahis_efektif', 'kv', 'dagitilabilir', 'dagitilan', 'sirkette_kalan', 'ortak_brut', 'ortak_stopaj',
        'ortak_istisna_sonrasi', 'beyan_siniri', 'beyan', 'ortak_beyan_gv', 'ortak_nihai', 'ortak_fark', 'toplam_stopaj', 'ortaklar_vergi', 'limited_toplam',
        'limited_efektif', 'ortaklara_net', 'fark', 'bagkur_yillik', 'limited_bagkur', 'sahis_toplam_bk', 'limited_toplam_bk'];
    public const ALANLAR = ['kar', 'ortak', 'dagitim', 'bagkur'];

    /** @return array<string, float> */
    public static function params(): array
    {
        return ['kurumlarvergisi_genel_oran' => Tax::sayiParam('kurumlarvergisi_genel_oran', 25.0),
            'kardagitimi_stopaj_orani' => Tax::sayiParam('kardagitimi_stopaj_orani', 15.0),
            'kar_payi_istisna_orani' => Tax::sayiParam('kar_payi_istisna_orani', 50.0)];
    }

    /** Ön dolu Bağ-Kur: asgari prime esas kazançla zorunlu 4/b, 5 puan indirimli aylık prim (bagkur-primi-hesaplama motoru). */
    public static function bagkurVarsayilan(): float
    {
        $p = Bagkur::params();
        try {
            return (float) Bagkur::hesapla($p['taban'], 1, 'zorunlu', true, $p)['aylik'];
        } catch (\InvalidArgumentException) {
            return 0.0;
        }
    }

    private static function sayi(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array<string, float>}
     */
    public static function oku(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        // Gönderilmemiş Bağ-Kur alanı (ilk açılış, paylaşılan bağlantı) ön doludur; gönderilmiş boş alan 0 (Bağ-Kur yok) sayılır.
        $bk = is_string($q['bagkur'] ?? null) ? $s('bagkur') : Num::format(self::bagkurVarsayilan());
        $in = ['kar' => $s('kar'), 'ortak' => $s('ortak') !== '' ? $s('ortak') : '1', 'dagitim' => $s('dagitim') !== '' ? $s('dagitim') : '100', 'bagkur' => $bk];
        $f = ['kar' => self::sayi(Num::parse($in['kar'])), 'ortak' => self::sayi(Num::parse($in['ortak'])), 'dagitim' => self::sayi(Num::parse($in['dagitim'])),
            'bagkur' => $bk === '' ? 0.0 : self::sayi(Num::parse($bk))];
        return ['in' => $in, 'f' => $f];
    }

    /**
     * @param array<string, float> $f
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('sahislimited', $f);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        if ($c !== null) {
            $r = [];
            foreach (self::CIKTILAR as $k) {
                if (!is_float($c[$k] ?? null)) {
                    $r = null;
                    break;
                }
                $r[$k] = $c[$k];
            }
            if ($r !== null) {
                return $r;
            }
        }
        return self::kod($f, self::params());
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'kar' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float> $f
     * @param array<string, float> $p
     * @return array<string, float>
     */
    public static function kod(array $f, array $p): array
    {
        if (!($f['kar'] > 0 && $f['kar'] <= 1e13)) {
            self::hata('Yıllık vergi öncesi kârı girin (0\'dan büyük; zararda vergi yükü doğmaz).', 'kar');
        }
        if (!($f['ortak'] >= 1 && $f['ortak'] <= 50 && floor($f['ortak']) == $f['ortak'])) {
            self::hata('Ortak sayısı 1 ile 50 arasında tam sayı olmalı.', 'ortak');
        }
        if (!($f['dagitim'] >= 0 && $f['dagitim'] <= 100)) {
            self::hata('Dağıtım oranı %0 ile %100 arasında olmalı.', 'dagitim');
        }
        if (!($f['bagkur'] >= 0 && $f['bagkur'] <= 1e9)) {
            self::hata('Aylık Bağ-Kur primi 0 veya daha büyük olmalı.', 'bagkur');
        }
        $n = $f['ortak'];
        $sahisGv = Num::round2(Tax::incomeTax($f['kar'], 'diger'));
        $kv = Num::round2($f['kar'] * $p['kurumlarvergisi_genel_oran'] / 100);
        $dagitilabilir = Num::round2($f['kar'] - $kv);
        $dagitilan = Num::round2($dagitilabilir * $f['dagitim'] / 100);
        $brut = Num::round2($dagitilan / $n);
        $stopaj = Num::round2($brut * $p['kardagitimi_stopaj_orani'] / 100);
        $istisnaSonrasi = Num::round2($brut * (100 - $p['kar_payi_istisna_orani']) / 100);
        $sinir = Tax::tariff('diger')[1][0] ?? 1e18; // tarifede ikinci dilim yoksa beyan sınırı yok
        $beyan = $istisnaSonrasi > $sinir;
        $beyanGv = $beyan ? Num::round2(Tax::incomeTax($istisnaSonrasi, 'diger')) : 0.0;
        $nihai = $beyan ? $beyanGv : $stopaj;
        $ortaklarVergi = Num::round2($nihai * $n);
        $limited = Num::round2($kv + $ortaklarVergi);
        $bkYil = Num::round2($f['bagkur'] * 12);
        $ltdBk = Num::round2($bkYil * $n);
        return ['sahis_gv' => $sahisGv, 'sahis_net' => Num::round2($f['kar'] - $sahisGv), 'sahis_efektif' => $sahisGv / $f['kar'] * 100, 'kv' => $kv,
            'dagitilabilir' => $dagitilabilir, 'dagitilan' => $dagitilan, 'sirkette_kalan' => Num::round2($dagitilabilir - $dagitilan), 'ortak_brut' => $brut,
            'ortak_stopaj' => $stopaj, 'ortak_istisna_sonrasi' => $istisnaSonrasi, 'beyan_siniri' => (float) $sinir, 'beyan' => $beyan ? 1.0 : 0.0,
            'ortak_beyan_gv' => $beyanGv, 'ortak_nihai' => $nihai, 'ortak_fark' => $beyan ? Num::round2($beyanGv - $stopaj) : 0.0,
            'toplam_stopaj' => Num::round2($stopaj * $n), 'ortaklar_vergi' => $ortaklarVergi, 'limited_toplam' => $limited,
            'limited_efektif' => $limited / $f['kar'] * 100, 'ortaklara_net' => Num::round2($dagitilan - $ortaklarVergi), 'fark' => Num::round2($limited - $sahisGv),
            'bagkur_yillik' => $bkYil, 'limited_bagkur' => $ltdBk, 'sahis_toplam_bk' => Num::round2($sahisGv + $bkYil), 'limited_toplam_bk' => Num::round2($limited + $ltdBk)];
    }

    /**
     * @param array<string, float> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $n = [];
        $n[] = $r['fark'] > 0
            ? 'Bu varsayımlarla limited yapının vergi yükü ' . Num::tl($r['fark']) . ' TL daha yüksek.'
            : ($r['fark'] < 0 ? 'Bu varsayımlarla limited yapının vergi yükü ' . Num::tl(-$r['fark']) . ' TL daha düşük.' : 'Bu varsayımlarla iki yapının vergi yükü eşit.');
        if ($r['beyan'] > 0) {
            $n[] = $r['ortak_fark'] < 0
                ? 'Ortak başına istisna sonrası kâr payı beyan sınırını (' . Num::tl($r['beyan_siniri']) . ' TL) aşıyor; beyannamede kesilen stopaj mahsup edilir, ' . Num::tl(-$r['ortak_fark']) . ' TL fazla stopaj iade ya da mahsup konusu olur.'
                : 'Ortak başına istisna sonrası kâr payı beyan sınırını (' . Num::tl($r['beyan_siniri']) . ' TL) aşıyor; beyannamede stopaj mahsup edildikten sonra ortak başına ' . Num::tl($r['ortak_fark']) . ' TL ödenir.';
        } elseif ($r['dagitilan'] > 0) {
            $n[] = 'Ortak başına istisna sonrası kâr payı beyan sınırının (' . Num::tl($r['beyan_siniri']) . ' TL) altında; kesilen stopaj nihai vergidir (ortakların başka geliri olmadığı varsayımıyla).';
        }
        if ($r['sirkette_kalan'] > 0) {
            $n[] = 'Şirkette bırakılan ' . Num::tl($r['sirkette_kalan']) . ' TL kâr ileride dağıtıldığında stopaj ve beyan doğar.';
        }
        $n[] = 'Bağ-Kur primi şahıs işletmesinin sahibi ve limited şirketin her ortağı için ödenir; vergi hesabına katılmadan ayrı satırda gösterilir.';
        return $n;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array, sonuc: ?array, notlar: string[], hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q): array
    {
        ['in' => $in, 'f' => $f] = self::oku($q);
        if ($in['kar'] === '') {
            $gonderildi = array_key_exists('kar', $q) && $q['kar'] !== null;
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [],
                'hata' => $gonderildi ? 'Yıllık vergi öncesi kârı girin (0\'dan büyük; zararda vergi yükü doğmaz).' : null, 'hataAlan' => 'kar'];
        }
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'kar'];
        }
    }
}
