<?php
declare(strict_types=1);

namespace App\Tools\Sirketkurulus;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Şirket kuruluşu ve ticaret sicili işlemlerinin masrafı (kaynak: docs/arastirma/yeni-araclar/p2-ito-harc.md).
 *   Harç: 492 s. HK (1) sayılı tarife C-I (2026: HKGT Seri No 98, RG 31.12.2025/33124 5. Mük.); grup a) gerçek kişi ve kooperatif,
 *   b) kollektif / adi komandit, c) limited / anonim. Kuruluş (limited, anonim, kooperatif), sermaye artırımı ve pay devri HK md. 123/2
 *   ile müstesna. Belge: tasdikname C-II-2. TTSG: kelime × birim (İTO 2026 tablosu; dayanak 5174 md. 71). Rekabet: 4054 md. 39/1-c.
 *   Oda: İTO 2026 hizmet tarifesi (5174 md. 26) ya da "diğer oda" toplam girdisi. Kayıt ücreti aralığı: 5174 md. 24/2.
 * Formül sistemi: yayında sürüm varsa formul.json, yoksa ya da formül hata verirse kod() (yedek) aynı işlem sırasıyla hesaplar.
 * Aynı hesap assets/js/tools/sirketkurulus.js'te.
 */
final class Calculator
{
    public const TURLER = ['gercek' => 'Şahıs işletmesi (gerçek kişi)', 'limited' => 'Limited şirket', 'anonim' => 'Anonim şirket',
        'kollektif' => 'Kollektif şirket', 'komandit' => 'Komandit şirket (adi)', 'kooperatif' => 'Kooperatif'];
    public const ISLEMLER = ['kurulus' => 'Kuruluş (ilk tescil)', 'degisiklik' => 'Değişiklik (adres, unvan, faaliyet konusu, sözleşme)',
        'sermaye_artirimi' => 'Sermaye artırımı', 'temsilci' => 'Müdür / temsilci (yetkili) tescili', 'pay_devri' => 'Pay (hisse) devri — limited',
        'sube' => 'Şube açılışı', 'merkez_nakli' => 'Merkez nakli (başka ilden gelen)', 'tasfiye' => 'Tasfiyeye giriş', 'terkin' => 'Kayıt silme (kapanış, terkin)'];
    /** Araca özgü yıllık parametreler => kod varsayılanı (2026; meta.php settings ile aynı). */
    public const VARSAYILAN = [
        'ts_harc_tescil_gercek' => 5466.10, 'ts_harc_tescil_sahis' => 15688.40, 'ts_harc_tescil_sermaye' => 35354.50,
        'ts_harc_temsilci_gercek' => 2707.50, 'ts_harc_temsilci_sahis' => 3881.60, 'ts_harc_temsilci_sermaye' => 8598.80,
        'ts_harc_degisiklik_gercek' => 2707.50, 'ts_harc_degisiklik_sahis' => 3881.60, 'ts_harc_degisiklik_sermaye' => 8598.80,
        'ts_harc_terkin_gercek' => 1053.00, 'ts_harc_terkin_sahis' => 1526.20, 'ts_harc_terkin_sermaye' => 2707.50,
        'ts_harc_tasdikname' => 895.80, 'ts_harc_suret' => 266.30,
        'ttsg_kelime_sirket' => 5.53, 'ttsg_kelime_sirket_kurulus' => 2.48, 'ttsg_kelime_koop' => 2.85, 'ttsg_kelime_koop_kurulus' => 1.78,
        'ttsg_gercek_baslama' => 708.00,
        'ito_kurulus_tasdik' => 2160.00, 'ito_defter_tasdik' => 2760.00, 'ito_islem_ucreti' => 3440.00, 'ito_ilan_gideri' => 250.00,
        'ito_imza_beyani' => 1720.00,
        'oda_kayit_alt_orani' => 10.0, 'oda_kayit_ust_orani' => 50.0,
        // ortak / başka araçta tanımlı
        'rekabet_payi_onbinde' => 4.0, 'asgari_sermaye_limited' => 50000.0, 'asgari_sermaye_anonim' => 250000.0, 'asgari_ucret_brut' => 33030.0,
    ];
    public const CIKTILAR = ['istisna_123', 'harc_tescil', 'temsilci_uygulanan', 'harc_temsilci', 'harc_degisiklik', 'harc_terkin', 'harc_toplam',
        'tasdikname', 'ttsg_birim', 'ttsg_ilan', 'rekabet_matrah', 'rekabet_payi', 'resmi_toplam', 'oda_kurulus_tasdik', 'oda_defter_tasdik',
        'oda_islem_ucreti', 'oda_ilan_gideri', 'oda_imza', 'oda_hizmet', 'oda_kayit_ucreti', 'genel_toplam', 'oda_kayit_alt', 'oda_kayit_ust',
        'asgari_sermaye', 'asgari_alti', 'damga_istisna'];
    public const ALANLAR = ['islem', 'sermaye', 'kelime', 'temsilci', 'imza', 'oda_ucret', 'oda_kayit', 'tur'];

    /** @return string[] istemci paketine girecek parametre anahtarları */
    public static function parametreler(): array
    {
        return array_keys(self::VARSAYILAN);
    }

    /** @return array<string, float> */
    public static function params(): array
    {
        $p = [];
        foreach (self::VARSAYILAN as $k => $v) {
            $p[$k] = Tax::sayiParam($k, $v);
        }
        return $p;
    }

    private static function zorunlu(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    private static function istege(?float $x): float
    {
        return $x === null ? 0.0 : self::zorunlu($x);
    }

    /** Sermaye gerekli mi: limited/anonim kuruluşu ya da sermaye artırımı (Rekabet payı matrahı; kooperatifte pay yok). */
    public static function sermayeGerekli(string $tur, string $islem): bool
    {
        return ($islem === 'sermaye_artirimi' || $islem === 'kurulus') && ($tur === 'limited' || $tur === 'anonim');
    }

    /**
     * @param array<string, mixed> $q
     * @return array<string, float|string>
     */
    public static function girdi(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        return [
            'tur' => array_key_exists($s('tur'), self::TURLER) ? $s('tur') : 'limited',
            'islem' => array_key_exists($s('islem'), self::ISLEMLER) ? $s('islem') : 'kurulus',
            'sermaye' => self::zorunlu(Num::parse($s('sermaye'))),
            'kelime' => self::istege(Num::parse($s('kelime'))),
            // alan hiç gönderilmemişse (paylaşılan bağlantı) formdaki varsayılan 1; boş bırakılmışsa 0
            'temsilci' => ($q['temsilci'] ?? null) === null ? 1.0 : self::istege(Num::parse($s('temsilci'))),
            'imza' => self::istege(Num::parse($s('imza'))),
            'oda' => $s('oda') === 'diger' ? 'diger' : 'ito',
            'oda_ucret' => self::istege(Num::parse($s('oda_ucret'))),
            'oda_kayit' => self::istege(Num::parse($s('oda_kayit'))),
            'kadin_koop' => $s('kadin_koop') === '1' ? 1.0 : 0.0,
        ];
    }

    /**
     * @param array<string, float|string> $f
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('sirketkurulus', $f);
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
        $i = array_search($alan === null ? 'islem' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    private static function tamSayi(float $x, float $ust): bool
    {
        return $x >= 0 && $x <= $ust && floor($x) == $x;
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float|string> $f
     * @param array<string, float> $p
     * @return array<string, float>
     */
    public static function kod(array $f, array $p): array
    {
        $tur = (string) $f['tur'];
        $islem = (string) $f['islem'];
        if (!($islem !== 'sermaye_artirimi' || $tur === 'limited' || $tur === 'anonim' || $tur === 'kooperatif')) {
            self::hata('Sermaye artırımı hesabı limited, anonim şirket ve kooperatif içindir; kollektif, komandit şirket ve şahıs işletmesinde "Değişiklik" işlemini seçin.', 'islem');
        }
        if (!($islem !== 'pay_devri' || $tur === 'limited')) {
            self::hata('Pay devri tescili limited şirket içindir; anonim şirkette pay devri ticaret siciline tescil edilmez.', 'islem');
        }
        if (!($islem !== 'tasfiye' || $tur !== 'gercek')) {
            self::hata('Tasfiye şirket ve kooperatifler içindir; şahıs işletmesinin kapanışı için "Kayıt silme (terkin)" işlemini seçin.', 'islem');
        }
        if (self::sermayeGerekli($tur, $islem) && !($f['sermaye'] > 0 && $f['sermaye'] <= 1e13)) {
            self::hata('Sermaye tutarını girin (kuruluşta esas sermaye, artırımda artırılan tutar).', 'sermaye');
        }
        if (!self::tamSayi((float) $f['kelime'], 1000000)) {
            self::hata('İlan kelime sayısı 0 veya daha büyük bir tam sayı olmalı (en çok 1.000.000).', 'kelime');
        }
        if (!self::tamSayi((float) $f['temsilci'], 1000)) {
            self::hata('Temsilci sayısı 0 ile 1.000 arasında bir tam sayı olmalı.', 'temsilci');
        }
        if (!self::tamSayi((float) $f['imza'], 1000)) {
            self::hata('İmza beyanı verecek kişi sayısı 0 ile 1.000 arasında bir tam sayı olmalı.', 'imza');
        }
        if (!($f['oda_ucret'] >= 0 && $f['oda_ucret'] <= 1e13 && $f['oda_kayit'] >= 0 && $f['oda_kayit'] <= 1e13)) {
            self::hata('Oda ücretleri 0 veya daha büyük olmalı.', 'oda_ucret');
        }
        $grup = ($tur === 'gercek' || $tur === 'kooperatif') ? 'gercek' : (($tur === 'kollektif' || $tur === 'komandit') ? 'sahis' : 'sermaye');
        $sermayeSirketi = $tur === 'limited' || $tur === 'anonim';
        $istisna = ($islem === 'kurulus' && ($sermayeSirketi || $tur === 'kooperatif')) || $islem === 'sermaye_artirimi' || $islem === 'pay_devri';
        $tescilVar = ($islem === 'kurulus' && !$istisna) || $islem === 'sube' || $islem === 'merkez_nakli';
        $harcTescil = $tescilVar ? $p['ts_harc_tescil_' . $grup] : 0.0;
        $temsilciSayi = ($islem === 'temsilci' || $islem === 'tasfiye' || ($islem === 'sube' && $tur !== 'gercek') || ($islem === 'kurulus' && $grup === 'sahis'))
            ? (float) $f['temsilci'] : 0.0;
        $harcTemsilci = Num::round2($p['ts_harc_temsilci_' . $grup] * $temsilciSayi);
        $harcDegisiklik = ($islem === 'degisiklik' || $islem === 'tasfiye') ? $p['ts_harc_degisiklik_' . $grup] : 0.0;
        $harcTerkin = $islem === 'terkin' ? $p['ts_harc_terkin_' . $grup] : 0.0;
        $harcToplam = Num::round2($harcTescil + $harcTemsilci + $harcDegisiklik + $harcTerkin);
        $tasdikname = $tescilVar ? $p['ts_harc_tasdikname'] : 0.0;
        if ($tur === 'kooperatif' && $f['kadin_koop'] == 1) {
            $birim = 0.0;
        } elseif ($tur === 'gercek' && ($islem === 'kurulus' || $islem === 'terkin')) {
            $birim = 0.0;
        } elseif ($tur === 'kooperatif') {
            $birim = $islem === 'kurulus' ? $p['ttsg_kelime_koop_kurulus'] : $p['ttsg_kelime_koop'];
        } else {
            $birim = $islem === 'kurulus' ? $p['ttsg_kelime_sirket_kurulus'] : $p['ttsg_kelime_sirket'];
        }
        $ttsg = ($tur === 'gercek' && $islem === 'kurulus') ? $p['ttsg_gercek_baslama'] : Num::round2($f['kelime'] * $birim);
        $rekabetMatrah = ($sermayeSirketi && ($islem === 'kurulus' || $islem === 'sermaye_artirimi')) ? (float) $f['sermaye'] : 0.0;
        $rekabet = Num::round2($rekabetMatrah * $p['rekabet_payi_onbinde'] / 10000);
        $resmi = Num::round2($harcToplam + $tasdikname + $ttsg + $rekabet);
        $ito = $f['oda'] === 'ito';
        $kurulusTasdikli = $islem === 'kurulus' && $istisna;
        $odaKurulus = $ito && $kurulusTasdikli ? $p['ito_kurulus_tasdik'] : 0.0;
        $odaDefter = $ito && $kurulusTasdikli ? $p['ito_defter_tasdik'] : 0.0;
        $odaIslem = $ito && ($islem === 'sermaye_artirimi' || $islem === 'pay_devri') ? $p['ito_islem_ucreti'] : 0.0;
        $odaIlan = $ito ? $p['ito_ilan_gideri'] : 0.0;
        $odaImza = $ito ? Num::round2($f['imza'] * $p['ito_imza_beyani']) : 0.0;
        $odaHizmet = $ito ? Num::round2($odaKurulus + $odaDefter + $odaIslem + $odaIlan + $odaImza) : (float) $f['oda_ucret'];
        $asgari = $tur === 'anonim' ? $p['asgari_sermaye_anonim'] : ($tur === 'limited' ? $p['asgari_sermaye_limited'] : 0.0);
        return [
            'istisna_123' => $istisna ? 1.0 : 0.0, 'harc_tescil' => (float) $harcTescil, 'temsilci_uygulanan' => $temsilciSayi,
            'harc_temsilci' => $harcTemsilci, 'harc_degisiklik' => (float) $harcDegisiklik, 'harc_terkin' => (float) $harcTerkin,
            'harc_toplam' => $harcToplam, 'tasdikname' => (float) $tasdikname, 'ttsg_birim' => (float) $birim, 'ttsg_ilan' => (float) $ttsg,
            'rekabet_matrah' => $rekabetMatrah, 'rekabet_payi' => $rekabet, 'resmi_toplam' => $resmi,
            'oda_kurulus_tasdik' => (float) $odaKurulus, 'oda_defter_tasdik' => (float) $odaDefter, 'oda_islem_ucreti' => (float) $odaIslem,
            'oda_ilan_gideri' => (float) $odaIlan, 'oda_imza' => $odaImza, 'oda_hizmet' => $odaHizmet, 'oda_kayit_ucreti' => (float) $f['oda_kayit'],
            'genel_toplam' => Num::round2($resmi + $odaHizmet + $f['oda_kayit']),
            'oda_kayit_alt' => Num::round2($p['asgari_ucret_brut'] * $p['oda_kayit_alt_orani'] / 100),
            'oda_kayit_ust' => Num::round2($p['asgari_ucret_brut'] * $p['oda_kayit_ust_orani'] / 100),
            'asgari_sermaye' => (float) $asgari,
            'asgari_alti' => ($islem === 'kurulus' && $sermayeSirketi && $f['sermaye'] < $asgari) ? 1.0 : 0.0,
            // DVK (2) sayılı tablo IV-16: yalnız anonim, (eshamlı komandit) ve limited şirketin kuruluş, pay devri, sermaye artırımı kâğıtları
            'damga_istisna' => ($sermayeSirketi && ($islem === 'kurulus' || $islem === 'sermaye_artirimi' || $islem === 'pay_devri')) ? 1.0 : 0.0,
        ];
    }

    /**
     * Sonuç notları (JS'te aynı metinler).
     * @param array<string, float|string> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $tur = (string) $f['tur'];
        $islem = (string) $f['islem'];
        $n = [];
        if ($r['asgari_alti'] > 0) {
            $n[] = 'Sermaye, ' . ($tur === 'anonim' ? 'anonim' : 'limited') . ' şirketin asgari sermayesinin (' . Num::tl($r['asgari_sermaye'])
                . ' TL) altında; bu sermayeyle kuruluş tescil edilmez.';
        }
        if ($r['istisna_123'] > 0) {
            $n[] = $islem === 'kurulus'
                ? 'Kuruluş işlemleri Harçlar Kanunu md. 123/2 uyarınca ticaret sicili harcından müstesnadır; İstanbul Ticaret Odası kuruluşta müdür (temsilci) tescili için de harç almaz.'
                : 'Bu işlem Harçlar Kanunu md. 123/2 uyarınca ticaret sicili harcından müstesnadır; yalnız ilan ve oda ücretleri ödenir.';
        }
        $ilanli = !($tur === 'gercek' && ($islem === 'kurulus' || $islem === 'terkin')) && !($tur === 'kooperatif' && $f['kadin_koop'] == 1);
        if ($ilanli && $f['kelime'] == 0) {
            $n[] = 'İlan kelime sayısını girmediğiniz için TTSG ilan ücreti 0 hesaplandı. Kelime sayısını ilan metninden ya da sicil müdürlüğünün ön incelemesinden öğrenin.';
        }
        if ($r['temsilci_uygulanan'] == 0 && ($islem === 'temsilci' || $islem === 'tasfiye' || ($islem === 'sube' && $tur !== 'gercek')
            || ($islem === 'kurulus' && ($tur === 'kollektif' || $tur === 'komandit')))) {
            $n[] = 'Temsilci sayısı 0 girildi; bu işlemde en az bir temsilci (müdür, şube müdürü ya da tasfiye memuru) tescil edilir ve kişi başına temsilci harcı alınır.';
        }
        if ($tur === 'gercek' && $islem === 'terkin') {
            $n[] = 'İşin bırakılmasına ilişkin terk ilanı TTSG\'de ücretsiz yayımlanır (5174 sayılı Kanun md. 10).';
        } elseif ($tur === 'gercek' && $islem !== 'kurulus') {
            $n[] = 'Gerçek kişinin ticarete başlama dışındaki ilanları için İTO tablosunda ayrı birim fiyat yoktur; şirket ilanı birim fiyatı uygulandı. Sicil müdürlüğünden teyit edin.';
        }
        if ($islem === 'kurulus' && ($tur === 'kollektif' || $tur === 'komandit')) {
            $n[] = 'Kollektif ve komandit şirket sözleşmesi Damga Vergisi Kanunu (2) sayılı tablo IV-16 istisnasının kapsamında değildir; sermaye tutarı içeren sözleşme (1) sayılı tablodaki nispi damga vergisine tabi olabilir. Bu araç damga vergisini hesaplamaz; vergi dairesinden teyit edin.';
            $n[] = 'Kollektif ve komandit şirket kuruluş ilanına şirket kuruluş ilanı birim fiyatı uygulandı. Sermayesi paylara bölünmüş komandit şirketin kuruluşu harçtan müstesnadır; bu hesap adi komandit şirket içindir.';
        }
        if ($islem === 'tasfiye') {
            $n[] = 'Tasfiyeye giriş, değişiklik harcı ve tasfiye memuru başına temsilci harcıyla hesaplandı (İTO tablosunda ayrı satır yok). Alacaklılara çağrı ilanının kelimelerini ilan kelime sayısına ekleyin; ilan ücreti bir kez alınır, ilan üç kez yayımlanır.';
        }
        if ($f['oda'] === 'diger') {
            $n[] = 'Oda hizmet ücretleri odadan odaya değişir; girdiğiniz tutar kullanıldı. Harç, belge harcı, TTSG ilan ücreti ve Rekabet Kurumu payı tüm Türkiye\'de aynıdır.';
        }
        return $n;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array, sonuc: ?array, notlar: string[], hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $f = self::girdi($q);
        $in = ['tur' => $f['tur'], 'islem' => $f['islem'], 'sermaye' => $s('sermaye'), 'kelime' => $s('kelime'),
            'temsilci' => array_key_exists('temsilci', $q) && $q['temsilci'] !== null ? $s('temsilci') : '1', 'imza' => $s('imza'),
            'oda' => $f['oda'], 'oda_ucret' => $s('oda_ucret'), 'oda_kayit' => $s('oda_kayit'), 'kadin_koop' => $f['kadin_koop'] > 0 ? '1' : ''];
        if (($q['islem'] ?? null) === null) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => null, 'hataAlan' => ''];
        }
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'islem'];
        }
    }
}
