<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Başlık ve açıklamadaki {Yıl} yer tutucusunun yılı (Seo::fill) ve oran kartı başlığındaki yıl (CardValue::donemBasligi).
 *
 * Sorun: varsayılan dönem (Tax::period) tek anahtardır; yeni yılın 1 Ocak döneminde tek bir değer yayına alınınca (ör. yalnız asgari
 * ücret) yılın ilk gününden itibaren bütün başlıklar yeni yılı söyler. Değeri henüz açıklanmamış bir araç "… 2027" başlığıyla 2026
 * tutarını gösterir; arama sonucunda yanlış yıl iddiası olur. Kart başlığı ise takvim yılına çekildiği için 1 Ocak'ta değer
 * girilmeden de yeni yılı söyler.
 *
 * Kural: eşlemesi olan sayfanın yılı, takvim yılının dayandığı TÜM kalemleri yayındaysa takvim yılı, değilse bir önceki yıldır.
 * Kısmen açıklanmış durumda da önceki yıl kalır: başlık hiçbir zaman sayfada henüz bulunmayan bir yılın tutarını vaat etmez;
 * eksik kalan tek kalem bile o yılın hesabı değildir. Eşlemesi olmayan sayfada davranış değişmez (Tax::period).
 *
 * Gereklilik türleri:
 *  - YeniYil kalem kodu ('asgari-ucret', 'gelir-vergisi', 'kidem', 'mtv', 'memur'): YeniYil::aciklandiMi;
 *  - 'yil:<anahtar>': yıla göre anahtarlanmış JSON parametresi ({"2026": …}); o yılın anahtarı varsa hazır;
 *  - parametre anahtarı: YeniYil::yilDegeriVar (yılın 1 Ocak'ında başlayan yayındaki değer, önceki yılın değerinden farklı).
 * Temel yıl (parametre_yili) öncesi hazırdır. Temel yıl da hazırdır, çünkü o yılın değerleri Site Ayarları'ndadır; tek istisna
 * kalemin KENDİ anahtarının 1 Ocak kaydının yıl devri kopyası olmasıdır (devirKopyasi). Başka anahtarların ya da parametre_yili
 * satırının 1 Ocak kaydı başlığı temel yılın gerisine düşürmez: o yılda girilmiş bir kur ya da faiz dönemi, değeri Site
 * Ayarları'nda duran maaş sayfasının yılını değiştirmemeli.
 * Eşlemeye yalnız her yıl 1 Ocak'ta yeni tutarla ilan edilen kalemler girer (asgari ücret, tarifeler, yeniden değerlemeyle artan
 * maktu tutarlar). Oranı yıllarca değişmeyen parametre eklenirse başlık o yılı hiç göstermez; bu yüzden oranlar eşlenmez.
 */
final class BaslikYili
{
    /** @var array<string, list<string>> rota anahtarı (tool:slug, page:slug, category:slug, section:oranlar) => gereklilikler */
    public const ESLEME = [
        // Bordro: asgari ücret (SGK tabanı/tavanı, istisna) ve ücret tarifesi
        'tool:maas-hesaplama' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:netten-brute-maas-hesaplama' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:asgari-ucret-hesaplama' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:isveren-maliyeti-hesaplama' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:huzur-hakki-hesaplama' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:fazla-mesai-hesaplama' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:saatlik-ucret-hesaplama' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:ihbar-tazminati-hesaplama' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:engellilik-indirimi-hesaplama' => ['asgari-ucret', 'gelir-vergisi', 'engelli_indirim_tutarlari'],
        'tool:sahis-limited-karsilastirma' => ['asgari-ucret', 'gelir-vergisi'],
        'tool:kidem-tazminati-hesaplama' => ['asgari-ucret', 'gelir-vergisi', 'kidem'],
        'tool:isten-cikis-hesaplama' => ['asgari-ucret', 'gelir-vergisi', 'kidem'],
        'tool:memur-maasi-hesaplama' => ['memur', 'asgari-ucret', 'gelir-vergisi'],
        'tool:emekli-ikramiyesi-hesaplama' => ['memur'],
        // SGK: prime esas kazanç sınırları asgari ücrete bağlı
        'tool:sgk-primi-hesaplama' => ['asgari-ucret'],
        'tool:bag-kur-primi-hesaplama' => ['asgari-ucret'],
        'tool:sgk-tesvik-hesaplama' => ['asgari-ucret'],
        'tool:borclanma-hesaplama' => ['asgari-ucret'],
        'tool:issizlik-maasi-hesaplama' => ['asgari-ucret'],
        'tool:kisa-calisma-odenegi-hesaplama' => ['asgari-ucret'],
        'tool:rapor-parasi-hesaplama' => ['asgari-ucret'],
        'tool:dogum-izni-hesaplama' => ['asgari-ucret'],
        'tool:gss-primi-hesaplama' => ['asgari-ucret'],
        'tool:yillik-izin-hesaplama' => ['asgari-ucret'],
        'tool:bes-devlet-katkisi-hesaplama' => ['asgari-ucret'],
        // Gelir vergisi tarifesi ve yeniden değerlemeyle artan maktu tutarlar
        'tool:gelir-vergisi-hesaplama' => ['gelir-vergisi'],
        'tool:gelir-vergisi-dilimleri' => ['gelir-vergisi'],
        'tool:ucret-geliri-beyan-kontrolu' => ['gelir-vergisi'],
        'tool:gecici-vergi-hesaplama' => ['gelir-vergisi'],
        'tool:kar-dagitimi-hesaplama' => ['gelir-vergisi'],
        'tool:kira-geliri-vergisi-hesaplama' => ['gelir-vergisi', 'kirageliri_konut_istisna'],
        'tool:esnaf-muafiyeti-kontrol' => ['asgari-ucret', 'esnafmuaf_satis'],
        'tool:yemek-ve-yol-istisnasi-hesaplama' => ['yemekyol_yemek_gunluk', 'yemekyol_yol_gunluk'],
        'tool:deger-artis-kazanci-hesaplama' => ['degerartis_istisna'],
        'tool:degerli-konut-vergisi-hesaplama' => ['degerlikonut_alt_sinir'],
        'tool:veraset-ve-intikal-vergisi-hesaplama' => ['veraset_istisna_es'],
        'tool:vergi-cezasi-hesaplama' => ['vergicezasi_usulsuzluk'],
        'tool:kdv-tevkifat-hesaplama' => ['kdvtevkifat_alt_sinir'],
        'tool:binek-oto-gider-kisitlamasi-hesaplama' => ['yil:binekoto_sinirlar'],
        'tool:mtv-hesaplama' => ['mtv'],
        // Harçlar ve tarifeler
        'tool:harc-hesaplama' => ['harc_pasaport', 'harc_surucu', 'harc_imei'],
        'tool:dava-harci-hesaplama' => ['davaharci_tarife'],
        'tool:icra-masrafi-hesaplama' => ['davaharci_tarife', 'icramasrafi_tarife'],
        'tool:sirket-kurulus-masrafi-hesaplama' => ['ts_harc_tescil_sermaye'],
        'tool:noter-ucreti-hesaplama' => ['noter_harc_tarifesi', 'noter_ucret_tarifesi'],
        'tool:defter-tasdik-ucreti-hesaplama' => ['defter_tasdik_harci', 'defter_onaylama_ucreti', 'noter_ucret_tarifesi'],
        'tool:harcirah-hesaplama' => ['harcirah_gundelikler'],
        'tool:damga-vergisi-hesaplama' => ['damga_ust_sinir'],
        // Meslek ücret tarifeleri her yıl Resmî Gazete'de yeniden yayımlanır; yeni tarife girilmeden başlık yeni yılı söylemez
        'tool:smmm-ucret-tarifesi-hesaplama' => ['smmmucret_tarife'],
        'tool:ymm-tasdik-ucreti-hesaplama' => ['ymm_tam_tasdik_dilimleri'],
        // Oran sayfaları ve liste sayfaları. Literal yıllı başlıklarda (ör. "2027 Asgari Ücret") yalnız /oranlar kartının başlığı etkilenir.
        'page:asgari-ucret' => ['asgari-ucret'],
        'page:sgk-taban-tavan' => ['asgari-ucret'],
        'page:gelir-vergisi-dilimleri' => ['gelir-vergisi'],
        'page:kidem-tazminati-tavani' => ['kidem'],
        'page:memur-maas-katsayilari' => ['memur'],
        'page:fatura-duzenleme-siniri' => ['kdvtevkifat_alt_sinir'],
        'page:damga-vergisi-oranlari' => ['damga_ust_sinir'],
        'page:ticaret-sicili-harclari' => ['ts_harc_tescil_sermaye'],
        'page:defter-tutma-hadleri' => ['yil:defterusulu_hadleri'],
        'page:parametre-merkezi' => ['asgari-ucret', 'gelir-vergisi'],
        'section:oranlar' => ['asgari-ucret', 'gelir-vergisi'],
        'category:bordro-sgk-tazminat' => ['asgari-ucret', 'gelir-vergisi'],
        'category:vergi-hesaplamalari' => ['gelir-vergisi'],
        'category:harc-ve-yargi-giderleri' => ['harc_pasaport', 'davaharci_tarife'],
    ];

    /** Bugünün tarihi yerine kullanılacak gün (yalnız testler: yıl dönümü sistem saatine dokunmadan sınanır). null = bugün. */
    public static ?\DateTimeImmutable $bugun = null;

    /** Rotanın eşlemesi var mı? */
    public static function eslemeli(?string $rota): bool
    {
        return $rota !== null && isset(self::ESLEME[$rota]);
    }

    /**
     * Rotanın başlık yılı. Açıkça seçilmiş dönem (?donem=) her zaman o dönemdir; eşlemesiz rotada varsayılan dönem (önceki davranış);
     * eşlemeli rotada takvim yılı, gereklilikleri eksikse bir önceki yıl.
     */
    public static function yil(?string $rota): int
    {
        $secili = Tax::selectedPeriod();
        if ($secili !== null) {
            return $secili;
        }
        $buYil = (int) (self::$bugun ?? Saat::bugun())->format('Y');
        if (!self::eslemeli($rota)) {
            return Tax::defaultPeriod($buYil);
        }
        return self::eksikler((string) $rota, $buYil) === [] ? $buYil : $buYil - 1;
    }

    /** Bordro parametrelerinin (asgari ücret, SGK tavanı, ücret tarifesi) gereklilikleri. */
    public const BORDRO = ['asgari-ucret', 'gelir-vergisi'];

    /**
     * Sayfa içindeki "{yıl} parametreleri", "{yıl} yılında yürürlükte" gibi etiketlerin yılı: hesapta kullanılan dönem (Tax::period),
     * gereklilikleri o yıl için hazır değilse bir önceki yıl (başlıkla aynı hazır olma kuralı). Başlıktan tek farkı açık dönem
     * seçiminde de değerlere bakmasıdır: yeni yılın dönemi kısmen yayındayken (ör. yalnız bir harç girilmişken) ya da o dönem
     * açıkça seçilmişken, değeri henüz girilmemiş tutar yeni yılın etiketiyle gösterilmez. Gereklilik verilmezse dönem yılıdır.
     * @param list<string> $gereklilikler ESLEME'deki türler
     */
    public static function degerYili(array $gereklilikler): int
    {
        $yil = Tax::period();
        if ($gereklilikler === [] || $yil < Tax::baseYear()) {
            return $yil;
        }
        foreach ($gereklilikler as $g) {
            if (!self::hazir($g, $yil)) {
                return $yil - 1;
            }
        }
        return $yil;
    }

    /** Aracın sayfa içi etiket yılı: ESLEME'deki gereklilikleriyle degerYili; eşlemesi yoksa dönem yılı. */
    public static function aracYili(string $slug): int
    {
        return self::degerYili(self::ESLEME['tool:' . $slug] ?? []);
    }

    /**
     * Aracın yıllık tarifelerini TEK yıldan okuyan okuyucu (Tax::get imzası). ESLEME'deki parametrelerden biri dönem yılı için girilmemişse
     * hepsi önceki yılın son gününün değerinden okunur: yeni noter ücretiyle eski harcın toplandığı karışık tutar çıkmaz ve tutar aracYili
     * etiketiyle aynı yıldan olur. ESLEME'de olmayan parametre (ör. KDV oranı) seçili dönemden okunur.
     * @return \Closure(string, string=): string
     */
    public static function aracOkuyucu(string $slug): \Closure
    {
        $anahtarlar = self::ESLEME['tool:' . $slug] ?? [];
        $yil = self::aracYili($slug);
        $gun = $yil < Tax::period() ? new \DateTimeImmutable($yil . '-12-31') : null;
        return static fn (string $k, string $d = ''): string => $gun !== null && in_array($k, $anahtarlar, true) ? Tax::getAt($k, $gun, $d) : Tax::get($k, $d);
    }

    /**
     * Rotanın yıl için eksik gereklilikleri (hazır olmayanlar; eşlemesiz rotada boş).
     * @return list<string>
     */
    public static function eksikler(string $rota, int $yil): array
    {
        $eksik = [];
        foreach (self::ESLEME[$rota] ?? [] as $g) {
            if (!self::hazir($g, $yil)) {
                $eksik[] = $g;
            }
        }
        return $eksik;
    }

    /**
     * Anahtarın yılın 1 Ocak'ındaki yayındaki kaydı yıl devri kopyası mı: temel yıl değer girilmeden çevrilince YilDevri önceki yılın
     * son dönem değerini bu tarihe aynen yazar; o kayıt yeni yılın değeri değildir. Not tek başına yetmez (yönetici kopyanın değerini
     * düzeltmiş olabilir, not aynı kalır): değer önceki yılın son gününde geçerli değerle hâlâ aynıysa kopya sayılır.
     */
    private static function devirKopyasi(string $key, int $yil): bool
    {
        $key = Tax::ALIASES[$key] ?? $key;
        if (!Tax::kayitVar($key, $yil . '-01-01')) {
            return false;
        }
        try {
            $r = Database::instance()->fetch("SELECT svalue, note FROM param_values WHERE skey = ? AND status = 'yayinda' AND valid_from >= ? AND valid_from < ?",
                [$key, $yil . '-01-01', $yil . '-01-02']);
        } catch (\Throwable) {
            return false;
        }
        if (!$r || !str_starts_with((string) $r['note'], YilDevri::NOT)) {
            return false;
        }
        return YeniYil::ayniDeger((string) $r['svalue'], Tax::getAt($key, new \DateTimeImmutable(($yil - 1) . '-12-31')));
    }

    private static function hazir(string $gereklilik, int $yil): bool
    {
        if (str_starts_with($gereklilik, 'yil:')) {
            $j = json_decode(Tax::get(substr($gereklilik, 4)), true);
            return is_array($j) && isset($j[(string) $yil]);
        }
        $temel = Tax::baseYear();
        if ($yil < $temel) {
            return true;
        }
        if ($yil === $temel) {
            foreach (in_array($gereklilik, YeniYil::KALEMLER, true) ? YeniYil::anahtarlar($gereklilik) : [$gereklilik] as $k) {
                if (self::devirKopyasi($k, $yil)) {
                    return false;
                }
            }
            return true;
        }
        return in_array($gereklilik, YeniYil::KALEMLER, true)
            ? YeniYil::aciklandiMi($gereklilik, $yil)
            : YeniYil::yilDegeriVar($gereklilik, $yil);
    }
}
