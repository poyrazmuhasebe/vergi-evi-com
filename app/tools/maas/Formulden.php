<?php
declare(strict_types=1);

namespace App\Tools\Maas;

use App\Core\Formul\Arac;
use App\Core\Formul\Kayit;
use App\Core\Formul\Plan;
use App\Core\Logger;

/**
 * Bordro araçlarının (maas, nettenbrute, isverenmaliyeti, huzurhakki, engelli, tatilmesai) formül köprüsü.
 * Yayındaki formül (app/tools/<modul>/formul.json; Yönetim → Hesaplama formülleri) Arac::calistir ile çalıştırılır; çıktıların türü
 * denetlenir (sayılar float, planlar beklenen sayısal sütunları taşıyan satırlar). Formül yoksa / bozuksa / beklenmeyen tür verirse null
 * döner ve araç koddaki hesabı (Bordro) kullanır. Doğrulama kuralı sağlanmazsa DogrulamaHatasi (InvalidArgumentException) fırlar.
 * Bordro sınıfının davranışı değişmez; bu sınıf yalnız formül yolunu ekler.
 */
final class Formulden
{
    /** Bordro::ay satırının sayısal anahtarları (aynı sırayla). */
    public const SATIR = ['ay', 'brut', 'sgkMatrah', 'sgk', 'issizlik', 'gvMatrah', 'kumulatif', 'hesGv', 'gvIstisna', 'gv', 'hesDv', 'dvIstisna',
        'damga', 'net', 'sgkIsveren', 'issizlikIsveren', 'maliyet'];
    /** Bordro::yil / nettenYil 'toplam' anahtarları. */
    public const TOPLAM = ['brut', 'sgk', 'issizlik', 'gvMatrah', 'hesGv', 'gvIstisna', 'gv', 'hesDv', 'dvIstisna', 'damga', 'net', 'sgkIsveren',
        'issizlikIsveren', 'maliyet'];

    /** Bordro parametreleri (Bordro::params) formül girdisi olarak. */
    public static function parametreler(array $p): array
    {
        return [
            'asgari' => (float) $p['asgari'], 'sgk_isci_orani' => (float) $p['sgkIsci'], 'issizlik_isci_orani' => (float) $p['issizlikIsci'],
            'sgk_isveren_orani' => (float) $p['sgkIsveren'], 'issizlik_isveren_orani' => (float) $p['issizlikIsveren'],
            'sgk_tavani' => (float) $p['tavan'], 'damga_binde' => (float) $p['damgaBinde'],
        ];
    }

    /**
     * Arac::calistir + tür denetimi.
     * @param string[] $sayilar float olması gereken çıktılar
     * @param array<string, string[]> $planlar plan çıktısı => satırlarında float olması gereken sütunlar (satırlar bu sütunlarla döner)
     * @param string[] $digerleri türü denetlenmeden alınan çıktılar (mantıksal, boş …)
     * @return array<string, mixed>|null
     */
    public static function cikti(string $modul, array $girdi, array $sayilar, array $planlar = [], array $digerleri = []): ?array
    {
        $c = Arac::calistir($modul, $girdi);
        if ($c === null) {
            return null;
        }
        $out = [];
        foreach ($sayilar as $k) {
            if (!isset($c[$k]) || !is_float($c[$k])) {
                return self::kusur($modul, $k);
            }
            $out[$k] = $c[$k];
        }
        foreach ($planlar as $k => $sutunlar) {
            if (!isset($c[$k]) || !$c[$k] instanceof Plan) {
                return self::kusur($modul, $k);
            }
            $rows = [];
            foreach ($c[$k]->satirlar as $r) {
                $row = [];
                foreach ($sutunlar as $s) {
                    if (!isset($r[$s]) || !is_float($r[$s])) {
                        return self::kusur($modul, $k . '.' . $s);
                    }
                    $row[$s] = $r[$s];
                }
                $rows[] = $row;
            }
            $out[$k] = $rows;
        }
        foreach ($digerleri as $k) {
            if (!array_key_exists($k, $c) || $c[$k] instanceof Plan || $c[$k] instanceof Kayit) {
                return self::kusur($modul, $k);
            }
            $out[$k] = $c[$k];
        }
        return $out;
    }

    /** Formül satırını Bordro::ay satırına çevirir (ay tam sayı). */
    public static function bordroSatiri(array $r): array
    {
        $r['ay'] = (int) $r['ay'];
        return $r;
    }

    /** Toplamlar: formülün toplam_<anahtar> çıktılarından Bordro::yil 'toplam' dizisi. */
    public static function toplam(array $c): array
    {
        $t = [];
        foreach (self::TOPLAM as $k) {
            $t[$k] = $c['toplam_' . $k];
        }
        return $t;
    }

    /** @return string[] toplam_<anahtar> çıktı adları */
    public static function toplamAdlari(): array
    {
        return array_map(static fn (string $k): string => 'toplam_' . $k, self::TOPLAM);
    }

    /**
     * Brütten nete 12 aylık bordro (maas aracı): formülle ['rows' => …, 'toplam' => …]; formül yoksa null (araç Bordro::yil kullanır).
     * @param ?float $zamBrut zam ayından (2–12) itibaren brüt; null = zam yok
     * @throws \InvalidArgumentException doğrulama
     */
    public static function maas(float $brut, int $zamAy, ?float $zamBrut, float $puan, array $p): ?array
    {
        $c = self::cikti('maas', [
            'aylik_brut' => $brut, 'zam_ay' => (float) $zamAy, 'zamli_brut' => $zamBrut ?? 0.0, 'zam_girildi' => $zamBrut === null ? 0.0 : 1.0,
            'puan' => $puan,
        ] + self::parametreler($p) + self::ZAMSIZ, self::toplamAdlari(), ['aylar' => self::SATIR]);
        if ($c === null || count($c['aylar']) !== 12) {
            return null;
        }
        return ['rows' => array_map([self::class, 'bordroSatiri'], $c['aylar']), 'toplam' => self::toplam($c)];
    }

    /** Yayındaki maas formülü maaş zammı kipini (karsilastir girdisi, 02.12.2026) tanıyor mu? (harc/gecikmezammi/kredi ile aynı koruma) */
    public static function maasKipli(): bool
    {
        $d = Arac::derli('maas');
        return $d !== null && in_array('karsilastir', array_column($d['girdiler'], 'ad'), true);
    }

    /** Maaş zammı karşılaştırması kapalıyken formülün zam kipi girdileri (Formulden::maas). */
    private const ZAMSIZ = ['karsilastir' => 0.0, 'zam_tipi' => 'brut', 'zam_orani' => 0.0, 'zam_tutari' => 0.0];

    /** Maaş zammı özetinin anahtarları (formül çıktısı => Zam::hesapla 'ozet' anahtarı). */
    public const ZAM_OZET = ['yeni_brut' => 'yeniBrut', 'eski_net_zam_ayi' => 'eskiNet', 'yeni_net_zam_ayi' => 'yeniNet', 'net_fark_zam_ayi' => 'netFark',
        'net_zam_orani' => 'netZamOrani', 'brut_zam_orani' => 'brutZamOrani', 'kesinti_farki_zam_ayi' => 'kesintiFark', 'maliyet_fark_zam_ayi' => 'maliyetFark',
        'yillik_net_fark' => 'yillikNetFark', 'yillik_maliyet_fark' => 'yillikMaliyetFark'];

    /**
     * Maaş zammı karşılaştırması (maas aracı, kip): formülle Zam::hesapla ile aynı yapı; formül yoksa null.
     * @param string $tip oran | tutar | brut
     * @param float $deger zam oranı (%), zam tutarı (TL) ya da zamlı brüt (TL)
     * @throws \InvalidArgumentException doğrulama
     */
    public static function maasZam(float $brut, int $zamAy, string $tip, float $deger, float $puan, array $p): ?array
    {
        if (!self::maasKipli()) {
            return null; // yayındaki sürüm maaş zammı kipinden önceki tanım: karşılaştırma koddaki hesapla (Zam::hesapla)
        }
        $c = self::cikti('maas', [
            'aylik_brut' => $brut, 'zam_ay' => (float) $zamAy, 'zamli_brut' => $tip === 'brut' ? $deger : 0.0, 'zam_girildi' => 0.0, 'puan' => $puan,
        ] + self::parametreler($p) + ['karsilastir' => 1.0, 'zam_tipi' => $tip, 'zam_orani' => $tip === 'oran' ? $deger : 0.0,
            'zam_tutari' => $tip === 'tutar' ? $deger : 0.0], [...self::toplamAdlari(), ...array_keys(self::ZAM_OZET)],
            ['aylar' => self::SATIR, 'zamsiz_aylar' => ['ay', 'net', 'maliyet', 'yeni_net', 'net_fark']]);
        if ($c === null || count($c['aylar']) !== 12 || count($c['zamsiz_aylar']) !== 12) {
            return null;
        }
        $ozet = [];
        foreach (self::ZAM_OZET as $k => $a) {
            $ozet[$a] = $c[$k];
        }
        $aylar = array_map(static fn (array $r): array => ['ay' => (int) $r['ay'], 'eskiNet' => $r['net'], 'yeniNet' => $r['yeni_net'], 'netFark' => $r['net_fark'],
            'eskiMaliyet' => $r['maliyet']], $c['zamsiz_aylar']);
        return ['rows' => array_map([self::class, 'bordroSatiri'], $c['aylar']), 'toplam' => self::toplam($c), 'ozet' => $ozet, 'karsilastirma' => $aylar];
    }

    /**
     * Netten brüte 12 aylık tablo (nettenbrute aracı): formülle Bordro::nettenYil ile aynı yapı; formül yoksa null.
     * @throws \InvalidArgumentException doğrulama
     */
    public static function nettenbrute(float $net, float $puan, array $p): ?array
    {
        $c = self::cikti('nettenbrute', ['hedef_net' => $net, 'puan' => $puan] + self::parametreler($p), self::toplamAdlari(),
            ['aylar' => [...self::SATIR, 'hedef']]);
        if ($c === null || count($c['aylar']) !== 12) {
            return null;
        }
        return ['rows' => array_map([self::class, 'bordroSatiri'], $c['aylar']), 'toplam' => self::toplam($c)];
    }

    /**
     * İşveren maliyeti (isverenmaliyeti aracı, tek ay): formülle Maliyet::hesapla ile aynı dizi; formül yoksa null.
     * @param array $p Maliyet::params() (Bordro parametreleri + puanImalat, puanDiger)
     * @throws \InvalidArgumentException doğrulama
     */
    public static function isverenmaliyeti(string $tip, float $tutar, int $ay, ?float $kumulatif, string $isyeri, array $p): ?array
    {
        $ek = ['puan', 'oncekiKumulatif', 'sgkIsverenTesviksiz', 'tesvik', 'kesinti', 'isverenPrim', 'tavanAsimi'];
        $c = self::cikti('isverenmaliyeti', [
            'tip' => $tip, 'tutar' => $tutar, 'ay' => (float) $ay, 'kum' => $kumulatif ?? 0.0, 'kum_bos' => $kumulatif === null ? 1.0 : 0.0, 'isyeri' => $isyeri,
            'puan_imalat' => (float) $p['puanImalat'], 'puan_diger' => (float) $p['puanDiger'],
        ] + self::parametreler($p), [...self::SATIR, ...$ek], [], ['tabanAlti']);
        if ($c === null || !is_bool($c['tabanAlti'])) {
            return $c === null ? null : self::kusur('isverenmaliyeti', 'tabanAlti');
        }
        $r = [];
        foreach (self::SATIR as $k) {
            $r[$k] = $c[$k];
        }
        $r = self::bordroSatiri($r);
        if ($tip === 'net' && $kumulatif === null) {
            $r['hedef'] = $tutar; // Bordro::nettenYil satırı gibi
        }
        $r += ['tip' => $tip, 'isyeri' => $isyeri];
        foreach ($ek as $k) {
            $r[$k] = $c[$k];
        }
        return $r + ['tabanAlti' => $c['tabanAlti']];
    }

    /**
     * Huzur hakkı (huzurhakki aracı): formülle Huzurhakki\Calculator::hesapla ile aynı dizi (Bordro::ay satırı + tavanKalan, puan); formül yoksa null.
     * @throws \InvalidArgumentException doğrulama
     */
    public static function huzurhakki(string $yon, float $tutar, int $ay, float $kum, array $bp, bool $sgk, bool $istisna, float $diger, bool $tesvik): ?array
    {
        $c = self::cikti('huzurhakki', [
            'yon' => $yon, 'tutar' => $tutar, 'ay' => (float) $ay, 'kum' => $kum, 'sgk_var' => $sgk ? 1.0 : 0.0, 'istisna_var' => $istisna ? 1.0 : 0.0,
            'diger' => $diger, 'tesvik_var' => $tesvik ? 1.0 : 0.0, 'tesvik_puani' => (float) $bp['tesvikPuani'],
        ] + self::parametreler($bp), [...self::SATIR, 'tavanKalan', 'puan']);
        return $c === null ? null : self::bordroSatiri($c);
    }

    /**
     * Engellilik indirimi (engelli aracı): formülle Engelli\Calculator::hesapla ile aynı dizi; formül yoksa null.
     * @param array $brutler 12 ayın brüt ücreti (kod ayrıştırır; sayı olmayan / sonlu olmayan değerde formül denenmez, koddaki hata verilir)
     * @param array $p Engelli\Calculator::params()
     * @throws \InvalidArgumentException doğrulama
     */
    public static function engelli(array $brutler, int $derece, int $baslangic, array $p): ?array
    {
        $liste = [];
        foreach (array_values($brutler) as $b) {
            if ((!is_float($b) && !is_int($b)) || !is_finite((float) $b) || count($liste) >= 5000) {
                return null;
            }
            $liste[] = ['brut' => (float) $b];
        }
        $satir = ['ay', 'brut', 'gvMatrah', 'indirim', 'indirimliMatrah', 'kumA', 'kumB', 'hesA', 'hesB', 'istisna', 'gvA', 'gvB', 'avantaj'];
        $toplam = ['brut', 'gvMatrah', 'indirim', 'indirimliMatrah', 'gvA', 'gvB', 'avantaj'];
        $c = self::cikti('engelli', [
            'aylik_brutler' => $liste, 'derece' => (float) $derece, 'baslangic' => (float) $baslangic,
            'tutar_1' => (float) ($p['tutarlar']['1'] ?? 0.0), 'tutar_2' => (float) ($p['tutarlar']['2'] ?? 0.0), 'tutar_3' => (float) ($p['tutarlar']['3'] ?? 0.0),
            'asgari' => (float) $p['asgari'], 'sgk_isci_orani' => (float) $p['sgkIsci'], 'issizlik_isci_orani' => (float) $p['issizlikIsci'], 'sgk_tavani' => (float) $p['tavan'],
        ], ['tutar', 'ortalama', 'indirimliAy', ...array_map(static fn (string $k): string => 'toplam_' . $k, $toplam)], ['aylar' => $satir]);
        if ($c === null) {
            return null;
        }
        $t = [];
        foreach ($toplam as $k) {
            $t[$k] = $c['toplam_' . $k];
        }
        return [
            'derece' => $derece, 'tutar' => $c['tutar'], 'baslangic' => $baslangic, 'rows' => array_map([self::class, 'bordroSatiri'], $c['aylar']),
            'toplam' => $t, 'ortalama' => $c['ortalama'], 'indirimliAy' => (int) $c['indirimliAy'],
        ];
    }

    /**
     * Resmî tatil mesaisi (tatilmesai aracı): formülle TatilMesai::hesapla ile aynı dizi ('liste' hariç; onu kod ekler); formül yoksa null.
     * @throws \InvalidArgumentException doğrulama
     */
    public static function tatilmesai(float $aylik, int $tam, int $yarim, float $saat, int $ay, ?float $kumulatif, float $gunlukSaat, array $p): ?array
    {
        $c = self::cikti('tatilmesai', [
            'aylik' => $aylik, 'tam' => (float) $tam, 'yarim' => (float) $yarim, 'saat' => $saat, 'ay' => (float) $ay, 'kum' => $kumulatif ?? 0.0,
            'kum_bos' => $kumulatif === null ? 1.0 : 0.0, 'gunluk_saat' => $gunlukSaat,
        ] + self::parametreler($p), ['gunluk', 'saatlik', 'tam', 'yarim', 'gunSayisi', 'saat', 'gunEk', 'saatEk', 'brut', 'kumulatif', 'sgk', 'issizlik', 'gv', 'damga', 'net']);
        if ($c === null) {
            return null;
        }
        $c['tam'] = (int) $c['tam'];
        $c['yarim'] = (int) $c['yarim'];
        return $c;
    }

    private static function kusur(string $modul, string $cikti): ?array
    {
        Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => $modul, 'cikti' => $cikti]);
        return null;
    }
}
