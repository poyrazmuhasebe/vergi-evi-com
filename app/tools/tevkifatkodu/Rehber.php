<?php
declare(strict_types=1);

namespace App\Tools\Tevkifatkodu;

use App\Core\TextMatch;
use App\Tools\Kdvtevkifat\Calculator as Kdvtevkifat;

/**
 * KDV tevkifat kodu arama rehberi.
 *
 * Kod listesi ve oranlar KDV Tevkifatı Hesaplama aracından okunur (App\Tools\Kdvtevkifat\Calculator::kodlar(), kaynağı
 * e-Arşiv sabitleri); burada yalnızca her kodun KDV Genel Uygulama Tebliği bölümü, kısa açıklaması ve arama için eş
 * anlamlı sözcükler tutulur. 8xx (tam tevkifat) kodları aynı iş türünün 6xx kodunun bölümüne bağlanır (KARSILIK).
 * Bölüm numaraları: KDV GUT I/C-2.1.3.2 (hizmetler) ve I/C-2.1.3.3 (teslimler); 35 Seri No.lu KDV GUT Değişiklik Tebliği
 * (RG 16.02.2021) ile 2.1.3.2.11 taşımacılık, 2.1.3.2.13 diğer hizmetler, 2.1.3.2.15 ticari reklam, 2.1.3.3.7 diğer teslimler;
 * 41 Seri No.lu Tebliğ (RG 21.04.2022, 31816) ile 2.1.3.3.8 demir-çelik (oran 43 Seri No. ile 01.11.2022'den itibaren 5/10).
 * Arama ortak eşleştirme çekirdeğiyle (App\Core\TextMatch; JS: assets/js/textmatch.js) yapılır: sunucuda (JS kapalıyken)
 * ara(), tarayıcıda assets/js/tools/tevkifatkodu.js. Alanlar (alanlar()), eş anlamlılar (esAnlam(); ortak sözlük) ve sözlük istemciye
 * görünümdeki JSON veri bloğuyla aynen geçirilir; tek kaynak burasıdır. Sayısal kural (kod öneki) JS'te aynı tanımlıdır.
 */
final class Rehber
{
    /** kod => [tebliğ bölümü, kısa açıklama, arama sözcükleri] */
    public const BILGI = [
        '601' => ['I/C-2.1.3.2.1', 'Bina, yol, köprü, altyapı gibi her türlü inşaat işi ile bunlarla birlikte verilen mimarlık, mühendislik ve proje hizmetleri; bina tadilatı, tesisat, boya, restorasyon dahil.', 'insaat yapim taahhut muteahhit tadilat tamirat restorasyon boya badana tesisat dekorasyon santiye altyapi yol kopru hafriyat yikim montaj alt yuklenici'],
        '602' => ['I/C-2.1.3.2.2', 'Yapım işinden bağımsız verilen etüt, plan-proje, danışmanlık, denetim, ekspertiz, harita ve benzeri hizmetler.', 'danismanlik musavirlik proje etut ekspertiz denetim harita kadastro mimarlik muhendislik hukuki danismanlik mali danismanlik piyasa arastirmasi'],
        '603' => ['I/C-2.1.3.2.3', 'Makine, teçhizat, demirbaş ve taşıtların tadil, bakım ve onarımı; asansör, klima, ses ve ışık sistemlerinin bakımı dahil.', 'bakim onarim tamir servis makine arac tasit oto asansor klima jenerator demirbas teknik servis yedek parca'],
        '604' => ['I/C-2.1.3.2.4', 'Personel, öğrenci, hasta veya misafirlerin yemek ihtiyacı için alınan yemek servis hizmeti.', 'yemek catering tabldot kantin yemekhane ikram'],
        '605' => ['I/C-2.1.3.2.4', 'Konser, fuar, kongre, seminer, kokteyl, davet, tanıtım ve benzeri organizasyon hizmetleri.', 'organizasyon etkinlik fuar kongre seminer davet kokteyl toplanti lansman parti kutlama'],
        '606' => ['I/C-2.1.3.2.5', 'Hizmeti alanın sevk, idare ve kontrolü altında çalışan, başka işverenden temin edilen işgücü.', 'isgucu personel temini eleman kiralama taseron alt isveren personel kiralama'],
        '607' => ['I/C-2.1.3.2.5', 'Özel güvenlik, koruma, alarm izleme, değerli eşya transferi gibi güvenlik hizmetleri (işgücü temin hizmeti kapsamında).', 'guvenlik koruma bekci alarm izleme ozel guvenlik para nakil'],
        '608' => ['I/C-2.1.3.2.6', 'Yapı denetim kuruluşlarının verdiği yapı denetim hizmetleri.', 'yapi denetim denetim firmasi'],
        '609' => ['I/C-2.1.3.2.7', 'Fason yaptırılan tekstil ve konfeksiyon işleri, çanta ve ayakkabı dikimi ile bu işlere aracılık.', 'fason tekstil konfeksiyon dikim ayakkabi canta hazir giyim'],
        '610' => ['I/C-2.1.3.2.8', 'Turistik mağazalara verilen müşteri bulma ve götürme hizmetleri.', 'turistik magaza musteri getirme rehber komisyon turizm'],
        '611' => ['I/C-2.1.3.2.9', 'Spor kulüplerinin yayın, reklam ve isim hakkı gelirlerine konu işlemler.', 'spor kulubu sponsorluk yayin hakki isim hakki reklam'],
        '612' => ['I/C-2.1.3.2.10', 'Bina, sokak, hastane temizliği, çöp toplama, araç temizliği; havlu, çarşaf yıkatma dahil.', 'temizlik hijyen cop toplama camasir yikama hali yikama ilaclama'],
        '613' => ['I/C-2.1.3.2.10', 'Park, bahçe ve çevre bakım hizmetleri ile haşere mücadelesi.', 'bahce peyzaj cevre bakim park cim ilaclama hasere'],
        '614' => ['I/C-2.1.3.2.11', 'Personel, öğrenci veya müşterilerin belirli güzergâhta taşınması için alınan servis taşımacılığı.', 'servis tasimaciligi personel servisi ogrenci servisi minibus otobus kiralama'],
        '615' => ['I/C-2.1.3.2.12', 'Her türlü baskı ve basım hizmetleri; afiş, broşür, kitap, form baskısı ve ciltleme dahil.', 'baski basim matbaa afis brosur kartvizit kitap ciltleme etiket'],
        '616' => ['I/C-2.1.3.2.13', 'Kamu idarelerine (5018 s.K. cetvelleri) verilen ve başka bölümde sayılmayan diğer hizmetler.', 'kamu belediye bakanlik devlet kurumu 5018 diger hizmet'],
        '617' => ['I/C-2.1.3.3.1', 'Hurda metalden elde edilen külçe teslimleri.', 'kulce hurda metal'],
        '618' => ['I/C-2.1.3.3.1', 'Hurda dışından elde edilen bakır, çinko ve alüminyum külçe teslimleri.', 'kulce bakir cinko aluminyum'],
        '619' => ['I/C-2.1.3.3.2', 'Bakır, çinko ve alüminyum ürünlerinin teslimi.', 'bakir cinko aluminyum profil levha kablo urun'],
        '620' => ['I/C-2.1.3.3.3', 'KDV istisnasından vazgeçenlerin hurda ve atık teslimleri.', 'hurda atik istisnadan vazgecen geri donusum'],
        '621' => ['I/C-2.1.3.3.4', 'Metal, plastik, lastik, kauçuk, kâğıt ve cam hurda ve atıklarından elde edilen hammadde teslimi.', 'geri donusum hammadde granul plastik kagit cam lastik kaucuk'],
        '622' => ['I/C-2.1.3.3.5', 'Pamuk, tiftik, yün, yapağı ile ham post ve deri teslimleri.', 'pamuk yun tiftik yapagi deri post'],
        '623' => ['I/C-2.1.3.3.6', 'Ağaç ve orman ürünleri teslimi (tomruk, odun, kereste vb.).', 'agac orman kereste tomruk odun'],
        '624' => ['I/C-2.1.3.2.11', 'Karayoluyla yapılan yük taşımacılığı hizmeti (kargo lisanslı posta taşımaları hariç).', 'nakliye nakliyat yuk tasimaciligi lojistik kamyon tir kargo navlun'],
        '625' => ['I/C-2.1.3.2.15', 'Reklama ilişkin danışmanlık, planlama, içerik hazırlama ve tasarım ile reklamın yayımlanması dahil ticari reklam hizmetleri; tasarımı yapılmış reklamın baskısı 615 kapsamındadır.', 'reklam ilan tanitim pazarlama dijital reklam reklam ajansi reklam tasarimi reklam yayini produksiyon'],
        '626' => ['I/C-2.1.3.3.7', 'Devlet Malzeme Ofisine yapılan diğer teslimler.', 'dmo devlet malzeme ofisi diger teslim'],
        '627' => ['I/C-2.1.3.3.8', 'Demir-çelik ürünlerinin teslimi (inşaat demiri, profil, sac vb.).', 'demir celik insaat demiri profil sac boru filmasin'],
    ];

    /** 8xx tam tevkifat kodu => aynı iş türünün kısmi tevkifat (6xx) kodu */
    public const KARSILIK = [
        '801' => '601', '802' => '602', '803' => '603', '804' => '604', '805' => '605', '806' => '606', '807' => '607', '808' => '608',
        '809' => '609', '810' => '610', '811' => '611', '812' => '612', '813' => '613', '814' => '614', '815' => '615', '816' => '617',
        '817' => '618', '818' => '619', '819' => '620', '820' => '621', '821' => '622', '822' => '623', '823' => '624', '824' => '625',
        '825' => '627',
    ];

    /** Kullanım kısıtı olan kodlar => kod kartında ve aramada gösterilecek uyarı. */
    public const UYARI = [
        '802' => 'Yalnız 31.10.2024 öncesi işlemler: bu tarihten itibaren etüt, plan-proje, danışmanlık ve denetim hizmetlerinde isteğe bağlı tam tevkifat uygulanamaz (52 Seri No.lu KDV GUT Değişiklik Tebliği md. 2, RG 31.10.2024/32708); bu hizmetlerde 602 (9/10) kullanılır.',
    ];

    /**
     * Bölüme özgü eş anlamlı öbekleri (öbekteki terimler birbirinin yerine aranır; eş anlamlıdan gelen eşleşme ×0,75).
     * Kayıtlara göre ayarlı: "denetim" danışmanlık öbeğine konmadı (608 yapı denetimi danışmanlık aramasına karışmasın;
     * 602 metninde "denetim" zaten var); "etüt proje" öbek olarak aranır (tek başına "proje" 601'e de uyar).
     * Tek kaynak: ortak sözlük app/data/es_anlamlilar.php 'tevkifat'.
     */
    public static function esAnlam(): array
    {
        return TextMatch::esAnlamlilar('tevkifat');
    }

    /** Alan ağırlıkları (alanlar() sırası): kod, GİB açıklaması, kısa açıklama, arama sözcükleri, bölüm/oran/tür/uyarı. */
    public const AGIRLIK = [12, 10, 6, 8, 3];

    public const TURLER = ['tumu' => 'Tümü', 'kismi' => 'Kısmi (6xx)', 'tam' => 'Tam (8xx)'];
    public const AZAMI_SORGU = 80;
    public const TUR_HATA = 'Tevkifat türünü seçin.';

    /**
     * Tüm kodlar, kodlar listesinin sırasıyla.
     * @return list<array{kod:string, oran:int, aciklama:string, bolum:string, kisa:string, tam:bool, karsilik:?string, uyari:string, soz:string, hay:string}>
     */
    public static function liste(): array
    {
        $out = [];
        foreach (Kdvtevkifat::kodlar() as $kod => $r) {
            $kod = (string) $kod;
            $karsilik = self::KARSILIK[$kod] ?? null;
            $b = self::BILGI[$karsilik ?? $kod] ?? ['', '', ''];
            $tam = (int) $r['oran'] >= 10;
            $out[] = [
                'kod' => $kod,
                'oran' => (int) $r['oran'],
                'aciklama' => (string) $r['aciklama'],
                'bolum' => $b[0],
                'kisa' => $b[1],
                'tam' => $tam,
                'karsilik' => $karsilik,
                'uyari' => self::UYARI[$kod] ?? '',
                'soz' => $b[2],
                'hay' => self::norm($kod . ' ' . $r['aciklama'] . ' ' . $b[1] . ' ' . $b[2] . ' ' . $b[0] . ' ' . ($tam ? 'tam tevkifat 10/10' : 'kismi tevkifat ' . $r['oran'] . '/10') . ' ' . (self::UYARI[$kod] ?? '')),
            ];
        }
        return $out;
    }

    /**
     * Türkçe büyük/küçük harf ve şapka/çengel farkını kaldırır: "İnşaat Çelik" → "insaat celik".
     * JS karşılığı tevkifatkodu.js → norm().
     */
    public static function norm(string $s): string
    {
        $s = strtr($s, ['İ' => 'i', 'I' => 'ı', 'Â' => 'a', 'Î' => 'i', 'Û' => 'u']);
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u', 'i̇' => 'i']);
        $s = preg_replace('/[^a-z0-9\/.]+/', ' ', $s) ?? '';
        return trim($s);
    }

    /** @return list<string> sorgunun aranacak parçaları (tek harfli parçalar atılır) */
    public static function parcalar(string $q): array
    {
        $q = self::norm(mb_substr($q, 0, self::AZAMI_SORGU));
        return array_values(array_filter(explode(' ', $q), static fn (string $t): bool => strlen($t) >= 2));
    }

    /**
     * Bir kodun TextMatch alanları [[metin, ağırlık], …] (sıra AGIRLIK ile aynı; 0. alan koddur, sayısal kural ona bakar).
     * @param array<string, mixed> $r
     * @return list<array{0: string, 1: int}>
     */
    public static function alanlar(array $r): array
    {
        $a = self::AGIRLIK;
        $ek = $r['bolum'] . ' ' . ($r['tam'] ? 'tam tevkifat 10/10' : 'kısmi tevkifat ' . $r['oran'] . '/10') . ' ' . $r['uyari'];
        return [[(string) $r['kod'], $a[0]], [(string) $r['aciklama'], $a[1]], [(string) $r['kisa'], $a[2]], [(string) $r['soz'], $a[3]], [trim($ek), $a[4]]];
    }

    /**
     * Sayısal kural: yalnız rakamdan oluşan terim kod alanında kod öneki olarak aranır ("6" → tüm 6xx, "60" → 601–609,
     * "627" → 627); diğer alanlarda çekirdeğin varsayılan kuralı (tam sayı ya da 3+ hanede önek). JS: tevkifatkodu.js → numeric.
     */
    public static function sayisal(string $t, string $raw, int $fi): ?bool
    {
        return $fi === 0 ? str_starts_with($raw, $t) : null;
    }

    /** Tebliğ bölüm numarası sorgusu mu ("I/C-2.1.3.2.10", "2.1.3.3")? Bunlar birebir içerme kuralıyla aranır (eski kural). */
    public static function bolumSorgusu(string $q): bool
    {
        return preg_match('/\d\.\d/', $q) === 1;
    }

    /**
     * TextMatch seçenekleri. minStem 5: 4 harfli köklerde "baskı" ile "başka" aynı köke (bask) düşüyordu (606/616 baskı
     * aramasına karışıyordu); kısa sözcükler önek eşleşmesiyle yine bulunur. JS: tevkifatkodu.js → OPTS (aynı değerler).
     * @return array<string, mixed>
     */
    public static function secenekler(): array
    {
        return ['numeric' => [self::class, 'sayisal']] + self::istemciSecenekleri();
    }

    /**
     * Zorunlu sayılmayan genel sözcükler (katlanmış): her kayıt bir KDV tevkifat kodudur; "temizlik hizmeti tevkifat kodu",
     * "yapı denetim tevkifat oranı" gibi doğal sorgularda bu sözcükler eşleşmese de sonuç elenmez. Yalnız bunlardan oluşan
     * sorgu normal aranır. JS aynı listeyi #tk-veri bloğundan (opts.generic) alır.
     */
    public const GENEL = ['kod', 'kodu', 'kodlari', 'kodlar', 'oran', 'orani', 'oranlari', 'tevkifat', 'tevkifati', 'kdv',
        'hizmet', 'hizmeti', 'hizmetleri'];

    /** Sayısal kural dışındaki seçenekler (PHP ve JS ortak; JSON bloğuyla istemciye gider). @return array<string, mixed> */
    public static function istemciSecenekleri(): array
    {
        return ['maxQuery' => self::AZAMI_SORGU, 'minStem' => 5, 'generic' => self::GENEL];
    }

    /**
     * Türe uyan ve sorguyla eşleşen kodlar, puana göre sıralı (eşit puanda liste sırası). Kelime sırası, Türkçe karakter,
     * ek, önek ve yazım hatası farkı tolere edilir; eş anlamlılar esAnlam(). Bölüm numarası sorgusu birebir içermeyle aranır.
     * @param list<array<string, mixed>> $liste
     * @return list<array<string, mixed>>
     */
    public static function ara(array $liste, string $q, string $tur = 'tumu'): array
    {
        $liste = array_values(array_filter($liste, static fn (array $r): bool => !(($tur === 'kismi' && $r['tam']) || ($tur === 'tam' && !$r['tam']))));
        if (self::bolumSorgusu($q)) {
            $p = self::parcalar($q);
            return array_values(array_filter($liste, static function (array $r) use ($p): bool {
                foreach ($p as $t) {
                    if (!str_contains(' ' . $r['hay'], $t)) {
                        return false;
                    }
                }
                return true;
            }));
        }
        return TextMatch::filter($liste, $q, static fn (array $r): array => self::alanlar($r), self::esAnlam(), self::secenekler());
    }

    /**
     * "Bunu mu demek istediniz?" sözlüğü: açıklamalar ve eş anlamlılar (Türkçe yazımlı aday kaynağı). Katlanmış arama
     * sözcükleri (soz) yalnız "bilinen" sayılır, öneri olarak sunulmaz (bkz. bilinenler()).
     * @param list<array<string, mixed>> $liste
     * @return list<string>
     */
    public static function sozluk(array $liste): array
    {
        $v = [];
        foreach ($liste as $r) {
            $v[] = $r['aciklama'] . ' ' . $r['kisa'];
        }
        return array_merge($v, ...self::esAnlam());
    }

    /** @param list<array<string, mixed>> $liste @return list<string> öneride yalnız bilinen sayılan metinler (arama sözcükleri) */
    public static function bilinenler(array $liste): array
    {
        return array_values(array_map(static fn (array $r): string => (string) $r['soz'], $liste));
    }

    /**
     * Sonuç bulunamayan sorgu için öneri; öneri de (aynı tür süzgeciyle) sonuç vermiyorsa null.
     * @param list<array<string, mixed>> $liste
     */
    public static function oneri(array $liste, string $q, string $tur = 'tumu'): ?string
    {
        if (trim($q) === '' || self::bolumSorgusu($q)) {
            return null;
        }
        $s = TextMatch::suggest($q, self::sozluk($liste), ['known' => self::bilinenler($liste)]);
        return $s !== null && self::ara($liste, $s, $tur) !== [] ? $s : null;
    }

    /**
     * İstemci verisi (görünümdeki JSON bloğu): eş anlamlılar ve liste sırasıyla [kod, alanlar]. Öneri sözlüğü JS'te
     * sozluk() ile aynı biçimde (1–3. alanlar + eş anlamlılar) kurulur.
     * @param list<array<string, mixed>> $liste
     * @return array{syn: list<list<string>>, rows: list<array{k: string, f: list<array{0: string, 1: int}>}>}
     */
    public static function istemciVerisi(array $liste): array
    {
        $rows = [];
        foreach ($liste as $r) {
            $rows[] = ['k' => (string) $r['kod'], 'f' => self::alanlar($r)];
        }
        return ['syn' => self::esAnlam(), 'opts' => self::istemciSecenekleri(), 'rows' => $rows];
    }
}
