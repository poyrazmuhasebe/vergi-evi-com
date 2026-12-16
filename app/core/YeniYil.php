<?php
declare(strict_types=1);

namespace App\Core;

use App\Tools\Maas\Bordro;

/**
 * Yeni yılın zam ve oran kalemleri: asgari ücret, SGK sınırları, gelir vergisi dilimleri, memur ve emekli zammı, kıdem tavanı, MTV, harçlar.
 *
 * Her kalemin durumu (açıklandı / kısmen / bekleniyor) yalnız yayındaki verilerden çıkar: parametre kalemlerinde yılın 1 Ocak'ında
 * yürürlüğe giren ve önceki yılın değerinden farklı yayındaki dönemli değer (yilDegeri), zam kalemlerinde TÜİK verisi ve katsayı
 * genelgesi (OranTablolari::zamDonemleri). Açıklanmamış yılın değeri hiçbir zaman hesaplanmaz ya da tahmin edilmez; tablo ve metin o yılın
 * değeri yayına alındığı istekte kendiliğinden değişir. Önceki yılın değeri yalnız "şu an geçerli" bilgisi olarak gösterilir.
 *
 * Değişiklik günlüğü yeni bir kayıt tutmaz: değerin siteye işlendiği an otomatik güncelleme geçmişinden (guncelleme_gecmis, uygulanan
 * değişiklikler) ve dönemli değerin yazılma zamanından (param_values.updated_at) okunur. Yönetici kimliği, not metni, IP gibi alanlar
 * okunmaz; dönem notundan yalnız Resmî Gazete tarihi alınır.
 *
 * Çıktı yalnız sabit metin ve e()'li değerlerdir (RateWidgets gibi HtmlSanitizer'dan önce uygulanır).
 */
final class YeniYil
{
    public const KALEMLER = ['asgari-ucret', 'sgk', 'gelir-vergisi', 'memur', 'emekli', 'kidem', 'mtv', 'harc'];

    /** Durum: açıklandı, kısmen açıklandı (çok anahtarlı kalemin bir bölümü), bekleniyor. */
    public const ACIKLANDI = 'aciklandi';
    public const KISMEN = 'kismen';
    public const BEKLENIYOR = 'bekleniyor';

    /** Yılın ikinci yarısından itibaren gündem bir sonraki yılın tutarlarıdır; ilk yarıda içinde bulunulan yılın. */
    private const GECIS_AYI = 7;

    /** Harç tablosunun satırları: [etiket, anahtar, JSON alanı ya da null]. Hepsi her yıl yeniden ilan edilen maktu tutarlardır. */
    private const HARC_SATIRLARI = [
        ['Pasaport harcı, 1 yıl', 'harc_pasaport', '1yil'],
        ['Pasaport harcı, 3 yıldan uzun', 'harc_pasaport', '3yilfazla'],
        ['Sürücü belgesi harcı, B sınıfı', 'harc_surucu', 'B'],
        ['Sürücü belgesi harcı, A sınıfları', 'harc_surucu', 'A'],
        ['Yurt dışından getirilen telefon (IMEI) kayıt harcı', 'harc_imei', null],
        ['Dava başvurma harcı, asliye mahkemesi', 'davaharci_tarife', 'basvurma_asliye'],
        ['Maktu karar ve ilam harcı', 'davaharci_tarife', 'maktu_karar'],
        ['İstinaf başvuru harcı', 'davaharci_tarife', 'istinaf_basvuru'],
        ['Temyiz başvuru harcı', 'davaharci_tarife', 'temyiz_basvuru'],
    ];

    /** Gündemdeki yıl: Temmuz'dan itibaren gelecek yıl, öncesinde içinde bulunulan yıl. */
    public static function hedefYil(?\DateTimeImmutable $bugun = null): int
    {
        $bugun ??= Saat::bugun();
        $y = (int) $bugun->format('Y');
        return (int) $bugun->format('n') >= self::GECIS_AYI ? $y + 1 : $y;
    }

    /**
     * Kalem tanımları. anahtarlar: durumu belirleyen parametreler (hepsi o yıl yayında → açıklandı); boşsa durum zam verisinden.
     * @return array<string, array{ad:string, baslik:string, anahtarlar:string[], sayfa:array{0:string,1:string}, kaynak:array{0:string,1:string}, nasil:string}>
     */
    private static function tanimlar(int $yil): array
    {
        $rg = 'https://www.resmigazete.gov.tr/';
        $gib = 'https://www.gib.gov.tr/';
        return [
            'asgari-ucret' => ['ad' => 'Asgari ücret', 'baslik' => $yil . ' asgari ücreti', 'anahtarlar' => ['asgari_ucret_brut'],
                'sayfa' => ['/oranlar/asgari-ucret', 'Asgari ücret'], 'kaynak' => [$rg, 'Resmî Gazete, Asgari Ücret Tespit Komisyonu kararı'],
                'nasil' => 'Asgari Ücret Tespit Komisyonu kararı Resmî Gazete\'de yayımlanınca bu tabloya ve bordro hesaplarına işlenir.'],
            'sgk' => ['ad' => 'SGK taban ve tavan', 'baslik' => $yil . ' SGK prime esas kazanç alt ve üst sınırı', 'anahtarlar' => ['asgari_ucret_brut'],
                'sayfa' => ['/oranlar/sgk-taban-tavan', 'SGK taban ve tavan'], 'kaynak' => ['https://www.sgk.gov.tr/', 'SGK; 5510 sayılı Kanun md. 82'],
                'nasil' => 'Taban brüt asgari ücrete, tavan bunun 9 katına eşit olduğundan ' . $yil . ' asgari ücretiyle aynı gün belli olur.'],
            'gelir-vergisi' => ['ad' => 'Gelir vergisi dilimleri', 'baslik' => $yil . ' gelir vergisi tarifesi', 'anahtarlar' => ['gv_tarife_ucret', 'gv_tarife_diger'],
                'sayfa' => ['/oranlar/gelir-vergisi-dilimleri', 'Gelir vergisi dilimleri'], 'kaynak' => [$gib, 'Gelir Vergisi Genel Tebliği, Resmî Gazete'],
                'nasil' => 'Dilim tutarları Gelir Vergisi Genel Tebliği ile Resmî Gazete\'de ilan edilince tabloya ve vergi hesaplarına işlenir.'],
            'memur' => ['ad' => 'Memur ve memur emeklisi zammı', 'baslik' => 'Ocak ' . $yil . ' memur zammı', 'anahtarlar' => [],
                'sayfa' => ['/oranlar/memur-ve-emekli-zam-oranlari', 'Memur ve emekli zam oranları'],
                'kaynak' => ['https://www.hmb.gov.tr/', 'Hazine ve Maliye Bakanlığı, Mali ve Sosyal Haklar genelgesi'],
                'nasil' => 'Toplu sözleşme artışına Aralık ' . ($yil - 1) . ' enflasyonuyla belli olan enflasyon farkı eklenir; katsayılar Hazine ve Maliye Bakanlığı genelgesiyle ilan edilince işlenir.'],
            'emekli' => ['ad' => 'SSK ve Bağ-Kur emekli zammı', 'baslik' => 'Ocak ' . $yil . ' SSK ve Bağ-Kur emekli zammı', 'anahtarlar' => [],
                'sayfa' => ['/oranlar/memur-ve-emekli-zam-oranlari', 'Memur ve emekli zam oranları'],
                'kaynak' => ['https://www.tuik.gov.tr/', 'TÜİK, Tüketici Fiyat Endeksi bülteni'],
                'nasil' => 'Temmuz–Aralık ' . ($yil - 1) . ' TÜFE değişimi kadardır; TÜİK Aralık enflasyonunu açıkladığı gün işlenir.'],
            'kidem' => ['ad' => 'Kıdem tazminatı tavanı', 'baslik' => 'Ocak ' . $yil . ' kıdem tazminatı tavanı', 'anahtarlar' => ['kidem_tavani_1'],
                'sayfa' => ['/oranlar/kidem-tazminati-tavani', 'Kıdem tazminatı tavanı'],
                'kaynak' => ['https://www.hmb.gov.tr/', 'Hazine ve Maliye Bakanlığı, memur katsayı genelgesi'],
                'nasil' => 'Memur katsayı genelgesiyle belli olur; genelge yayımlanınca işlenir.'],
            'mtv' => ['ad' => 'Motorlu taşıtlar vergisi', 'baslik' => $yil . ' MTV tarifesi',
                'anahtarlar' => ['mtv_tarife_1_2018_sonrasi', 'mtv_tarife_1_2018_oncesi', 'mtv_tarife_motosiklet', 'mtv_tarife_2'],
                'sayfa' => ['/oranlar/mtv-tutarlari', 'MTV tutarları'], 'kaynak' => [$gib, 'Motorlu Taşıtlar Vergisi Genel Tebliği, Resmî Gazete'],
                'nasil' => 'Tarife Motorlu Taşıtlar Vergisi Genel Tebliği ile Resmî Gazete\'de ilan edilince tabloya ve MTV hesabına işlenir.'],
            'harc' => ['ad' => 'Harçlar', 'baslik' => $yil . ' harç tutarları', 'anahtarlar' => ['harc_pasaport', 'harc_surucu', 'harc_imei', 'davaharci_tarife'],
                'sayfa' => ['/oranlar/harc-tutarlari', 'Harç tutarları'], 'kaynak' => [$gib, 'Harçlar Kanunu Genel Tebliği, Resmî Gazete'],
                'nasil' => 'Tutarlar Harçlar Kanunu Genel Tebliği ile Resmî Gazete\'de ilan edilince tabloya ve harç hesaplarına işlenir.'],
        ];
    }

    /**
     * Kalemin yıl için durumu ve değerleri.
     * @return array{kod:string, ad:string, baslik:string, durum:string, deger:?string, onceki:string, oncekiEtiket:string, aciklanma:?string,
     *               islenme:?string, eksik:string[], sayfa:array{0:string,1:string}, kaynak:array{0:string,1:string}, nasil:string}
     */
    public static function kalem(string $kod, int $yil): array
    {
        $t = self::tanimlar($yil)[$kod] ?? throw new \InvalidArgumentException('Bilinmeyen kalem: ' . $kod);
        $out = $t + ['kod' => $kod, 'durum' => self::BEKLENIYOR, 'deger' => null, 'onceki' => '', 'oncekiEtiket' => (string) ($yil - 1),
            'aciklanma' => null, 'islenme' => null, 'eksik' => []];
        $ilk = new \DateTimeImmutable($yil . '-01-01');
        $bugun = Saat::bugun();
        $oncekiGun = min($bugun, new \DateTimeImmutable(($yil - 1) . '-12-31'));

        if ($kod === 'memur' || $kod === 'emekli') {
            return self::zamKalemi($out, $yil);
        }

        $girilen = [];
        foreach ($t['anahtarlar'] as $k) {
            $satir = self::yilDegeri($k, $yil);
            if ($satir !== null) {
                $girilen[$k] = $satir['updated_at'];
            }
        }
        $hazir = array_keys($girilen);
        $out['eksik'] = array_values(array_diff($t['anahtarlar'], $hazir));
        if ($hazir !== []) {
            $out['durum'] = $out['eksik'] === [] ? self::ACIKLANDI : self::KISMEN;
            $out['deger'] = self::tarihte($ilk, static fn (): string => self::degerMetni($kod, $hazir));
            [$out['aciklanma'], $out['islenme']] = self::paramZamanlari($girilen, $yil);
        }
        $out['onceki'] = self::tarihte($oncekiGun, static fn (): string => self::degerMetni($kod, $t['anahtarlar']));
        return $out;
    }

    /**
     * Kalem yıl için açıklandı mı (kalem()'deki durum ACIKLANDI ile aynı kural). Yalnız evet/hayır gereken yerler (başlık yılı) için:
     * parametre kalemlerinde değer metni ve zamanlar üretilmez, her anahtar için yilDegeri bakılır.
     */
    public static function aciklandiMi(string $kod, int $yil): bool
    {
        $t = self::tanimlar($yil)[$kod] ?? throw new \InvalidArgumentException('Bilinmeyen kalem: ' . $kod);
        if ($t['anahtarlar'] === []) {
            return self::kalem($kod, $yil)['durum'] === self::ACIKLANDI;
        }
        foreach ($t['anahtarlar'] as $k) {
            if (self::yilDegeri($k, $yil) === null) {
                return false;
            }
        }
        return true;
    }

    /**
     * Kalemin durumunu belirleyen parametre anahtarları (memur ve emekli kaleminde boş: durum zam verisinden çıkar).
     * @return list<string>
     */
    public static function anahtarlar(string $kod): array
    {
        return (self::tanimlar(0)[$kod] ?? throw new \InvalidArgumentException('Bilinmeyen kalem: ' . $kod))['anahtarlar'];
    }

    /** Parametrenin yıl değeri yayında mı (yilDegeri kuralı: 1 Ocak'ta başlayan yayındaki kayıt, önceki yılın değerinden farklı). */
    public static function yilDegeriVar(string $key, int $yil): bool
    {
        return self::yilDegeri($key, $yil) !== null;
    }

    /** @return array<string, array> tüm kalemler (KALEMLER sırasıyla) */
    public static function kalemler(int $yil): array
    {
        $out = [];
        foreach (self::KALEMLER as $k) {
            $out[$k] = self::kalem($k, $yil);
        }
        return $out;
    }

    /**
     * Anahtarın yıl değeri gerçekten girilip yayına alınmış mı: yılın 1 Ocak'ında başlayan yayındaki dönemli kayıt var ve değeri önceki
     * yılın son gününde geçerli değerden farklı. Bu iki şart, değeri girilmemiş kalemi "açıklandı" gösteren iki yolu birlikte eler:
     *  - temel yıl (parametre_yili) yeni yıla çevrilince o yılda dönemli kayıt hiç olmayabilir; Tax::hasValueInYear temel yılı her
     *    anahtarda dolu sayar, burada kayıt aranır;
     *  - yıl devri (YilDevri) önceki yılın son dönem değerini yeni yılın 1 Ocak'ına aynen kopyalar.
     * Kopyayı not alanından tanımak yetmez: yönetici kopyalanan satırın değerini sonradan düzeltebilir, not aynı kalır. Değer
     * karşılaştırması her iki durumu da yakalar; bu sekiz kalemin tutarı her yıl yeniden ilan edilir. Değişmeden ilan edilen bir
     * tutar "bekleniyor" kalır; yanlış "açıklandı" demekten zararsızdır. Önceki değer olarak temel değer (Site Ayarları) de sayılır:
     * temel yıl ilerletilmişse önceki yılın tutarı dönemli kayıtta değil yalnız orada durur.
     * @return array{svalue:string, updated_at:?string}|null
     */
    private static function yilDegeri(string $key, int $yil): ?array
    {
        $key = Tax::ALIASES[$key] ?? $key;
        try {
            $r = Database::instance()->fetch("SELECT svalue, updated_at FROM param_values WHERE skey = ? AND status = 'yayinda' AND valid_from >= ? AND valid_from < ?",
                [$key, $yil . '-01-01', $yil . '-01-02']);
        } catch (\Throwable) {
            return null;
        }
        if (!$r || trim((string) $r['svalue']) === '') {
            return null;
        }
        $onceki = [Tax::getAt($key, new \DateTimeImmutable(($yil - 1) . '-12-31'))];
        $temel = Settings::get($key);
        if ($temel !== '') {
            $onceki[] = $temel;
        }
        foreach ($onceki as $o) {
            if (self::ayniDeger((string) $r['svalue'], $o)) {
                return null;
            }
        }
        return ['svalue' => (string) $r['svalue'], 'updated_at' => $r['updated_at'] !== null ? (string) $r['updated_at'] : null];
    }

    /** İki parametre değeri aynı mı: sayıda biçim farkı ("1000" / "1000.00"), JSON'da boşluk ve anahtar sırası farkı yok sayılır. */
    public static function ayniDeger(string $a, string $b): bool
    {
        $a = trim($a);
        $b = trim($b);
        if ($a === $b || (is_numeric($a) && is_numeric($b) && (float) $a === (float) $b)) {
            return true;
        }
        $ja = json_decode($a, true);
        $jb = json_decode($b, true);
        if (!is_array($ja) || !is_array($jb)) {
            return false;
        }
        $norm = static function (mixed $v) use (&$norm): mixed {
            if (is_array($v)) {
                $v = array_map($norm, $v);
                if (!array_is_list($v)) {
                    ksort($v);
                }
                return $v;
            }
            return is_numeric($v) ? (float) $v : $v;
        };
        return $norm($ja) === $norm($jb);
    }

    /** $fn'i verilen günün parametreleriyle çalıştırır (seçili dönem sonra bugüne döner; RateWidgets::render ile aynı kural). */
    private static function tarihte(\DateTimeImmutable $gun, callable $fn): string
    {
        Tax::setDate($gun);
        try {
            return (string) $fn();
        } finally {
            Tax::setDate(null);
        }
    }

    /** Kalemin seçili tarihteki değer metni; $anahtarlar yalnız açıklanmış alt kalemleri içerir (kısmen durumunda). */
    private static function degerMetni(string $kod, array $anahtarlar): string
    {
        $tl = static fn (float $v, int $d = 2): string => tl($v, $d) . ' TL';
        switch ($kod) {
            case 'asgari-ucret':
                $p = Bordro::params();
                $r = Bordro::ay($p['asgari'], 1, 0.0, $p, 0.0);
                return 'brüt ' . $tl((float) $p['asgari']) . ', net ' . $tl((float) $r['net']);
            case 'sgk':
                return 'taban ' . $tl(Tax::float('asgari_ucret_brut')) . ', tavan ' . $tl(Tax::sgkCeiling());
            case 'gelir-vergisi':
                $t = Tax::tariff('ucret');
                $ilk = $t[0] ?? null;
                $son = $t[count($t) - 2] ?? null;
                if ($ilk === null || $son === null) {
                    return '';
                }
                return 'ücrette ilk dilim ' . $tl((float) $ilk[0], 0) . '\'ye kadar %' . Num::format((float) $ilk[1]) . ', son dilim '
                    . $tl((float) $son[0], 0) . ' üzeri %' . Num::format((float) $t[count($t) - 1][1]);
            case 'kidem':
                return $tl(Tax::severanceCeiling(Tax::date()));
            case 'mtv':
                $p = \App\Tools\Mtv\Calculator::params();
                $v = $p['t1']['gruplar'][0]['satirlar'][0][0] ?? null;
                return $v === null ? '' : '1.300 cm³\'e kadar otomobil, 1–3 yaş, ilk değer dilimi: ' . $tl((float) $v, 0);
            case 'harc':
                $parca = [];
                foreach (self::HARC_SATIRLARI as [$ad, $k, $alan]) {
                    if (in_array($ad, ['Pasaport harcı, 1 yıl', 'Sürücü belgesi harcı, B sınıfı', 'Yurt dışından getirilen telefon (IMEI) kayıt harcı',
                        'Dava başvurma harcı, asliye mahkemesi'], true) && in_array($k, $anahtarlar, true)) {
                        $v = self::harcDegeri($k, $alan);
                        if ($v !== null) {
                            $parca[] = mb_strtolower(mb_substr($ad, 0, 1)) . mb_substr($ad, 1) . ' ' . $tl($v);
                        }
                    }
                }
                return implode('; ', $parca);
        }
        return '';
    }

    /** Harç parametresinin değeri (JSON alanı ya da tek sayı); okunamazsa null. */
    private static function harcDegeri(string $key, ?string $alan): ?float
    {
        $raw = Tax::get($key);
        if ($alan === null) {
            $v = str_replace(',', '.', trim($raw));
            return is_numeric($v) ? (float) $v : null;
        }
        $j = json_decode($raw, true);
        $v = is_array($j) ? ($j[$alan] ?? null) : null;
        return is_numeric($v) ? (float) $v : null;
    }

    /**
     * Memur ve emekli kalemleri: Ocak dönemi satırı (OranTablolari::zamDonemleri). Memurda katsayı genelgesi işlenmişse açıklandı;
     * yalnız TÜFE ve toplu sözleşmeden hesaplanabiliyorsa (kanuni hesap, tahmin değil) kısmen.
     */
    private static function zamKalemi(array $out, int $yil): array
    {
        $donemler = array_column(OranTablolari::zamDonemleri(), null, 'donem');
        $satir = $donemler[$yil . '-01'] ?? null;
        $once = $donemler[($yil - 1) . '-07'] ?? null;
        $pct = static fn (float $v): string => '%' . Num::tl($v);
        if ($out['kod'] === 'emekli') {
            $out['oncekiEtiket'] = 'Temmuz ' . ($yil - 1);
            $out['onceki'] = $once !== null && $once['ssk'] !== null ? 'Temmuz ' . ($yil - 1) . ': ' . $pct($once['ssk']) : '';
            if ($satir !== null && $satir['ssk'] !== null) {
                $out['durum'] = self::ACIKLANDI;
                $out['deger'] = $pct($satir['ssk']);
                $out['aciklanma'] = self::tuikBulteni(($yil - 1) . '-12');
                $out['islenme'] = self::sonZaman(self::gecmisZamanlari(['emeklizam_tufe_' . ($yil - 1) . '_2' => null, 'enflasyon_tufe_tablosu' => ($yil - 1) . '-12'])
                    ?: self::ayarZamani(['emeklizam_tufe_' . ($yil - 1) . '_2']));
            }
            return $out;
        }
        $out['oncekiEtiket'] = 'Temmuz ' . ($yil - 1);
        $out['onceki'] = $once !== null && $once['memur'] !== null ? 'Temmuz ' . ($yil - 1) . ': ' . $pct($once['memur']) : '';
        if ($satir !== null && $satir['memur'] !== null) {
            $katsayi = $satir['kaynak'] === 'katsayi';
            $out['durum'] = $katsayi ? self::ACIKLANDI : self::KISMEN;
            $out['deger'] = $pct($satir['memur']) . ($katsayi ? '' : ' (toplu sözleşme ve enflasyon farkıyla hesaplandı; katsayı genelgesi bekleniyor)');
            if ($katsayi) {
                foreach (OranTablolari::memurKatsayilari() as $r) {
                    if ($r[0] === $yil . '-01-01' && preg_match('/\b(\d{2})\.(\d{2})\.(\d{4})\b/', (string) $r[4], $m)) {
                        $out['aciklanma'] = $m[1] . '.' . $m[2] . '.' . $m[3];
                    }
                }
                $out['islenme'] = self::sonZaman(self::gecmisZamanlari(['memur_katsayi_tarihcesi' => $yil . '-01-01'])
                    ?: self::ayarZamani(['memur_katsayi_tarihcesi']));
            } else {
                $out['aciklanma'] = self::tuikBulteni(($yil - 1) . '-12');
                $out['islenme'] = self::sonZaman(self::gecmisZamanlari(['memurzam_enflasyon_' . ($yil - 1) . '_2' => null, 'enflasyon_tufe_tablosu' => ($yil - 1) . '-12'])
                    ?: self::ayarZamani(['memurzam_enflasyon_' . ($yil - 1) . '_2']));
            }
        }
        return $out;
    }

    /** Ayın TÜFE bülteninin yayım günü (kira artış tablosundaki aynı bülten kaydından; bilinmiyorsa null). "05.01.2027" */
    private static function tuikBulteni(string $ym): ?string
    {
        foreach (\App\Tools\Kiraartis\Calculator::table() as $r) {
            if ($r['veri'] === $ym && $r['bulten'] !== null) {
                return (new \DateTimeImmutable($r['bulten']))->format('d.m.Y');
            }
        }
        return null;
    }

    /**
     * Parametre kalemlerinin açıklanma (1 Ocak döneminin notundaki Resmî Gazete tarihi) ve siteye işlenme zamanı (gerçekten girilmiş
     * dönemli değerin son yazılışı ya da otomatik güncellemenin uyguladığı değişiklik). Site Ayarları satırının zamanı kullanılmaz:
     * o satır yıl değerinin değil, temel değerin ya da kurulumun zamanıdır.
     * @param array<string, ?string> $girilen anahtar => yayındaki 1 Ocak kaydının updated_at değeri (yilDegeri)
     * @return array{0:?string, 1:?string}
     */
    private static function paramZamanlari(array $girilen, int $yil): array
    {
        try {
            $not = Database::instance()->value("SELECT note FROM param_values WHERE skey = 'parametre_yili' AND status = 'yayinda' AND valid_from >= ? AND valid_from < ?",
                [$yil . '-01-01', $yil . '-01-02']);
        } catch (\Throwable) {
            $not = null;
        }
        $rg = is_string($not) ? self::rgTarihi($not) : null;
        $gecmis = self::sonZaman(self::gecmisZamanlari(array_fill_keys(array_keys($girilen), null), $yil));
        return [$rg, self::sonZaman(array_filter([...array_values($girilen), $gecmis]))];
    }

    /** Dönem notundan yalnız Resmî Gazete tarihi ("RG 24.12.2026", "Resmî Gazete 24.12.2026"); başka bir şey okunmaz. */
    public static function rgTarihi(string $not): ?string
    {
        return preg_match('/(?:\bRG|Resm[iî] Gazete)\D{0,3}(\d{2})\.(\d{2})\.(\d{4})/u', $not, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])
            ? $m[1] . '.' . $m[2] . '.' . $m[3] : null;
    }

    /**
     * Otomatik güncellemenin UYGULANAN değişikliklerinden kalemin parametrelerine düşenlerin zamanları (artan). $parametreler:
     * parametre => tablo satırı anahtarı (null: herhangi; parametre_yili'ndan bağımsız dönemli değerde valid_from yılı $yil olmalı).
     * Yalnız zaman ve parametre adı okunur; açıklama ve yönetici alanları okunmaz. Onayla uygulanan öneride siteye işlenme anı onay
     * zamanıdır (islem_zamani), kendiliğinden uygulanan değişiklikte sorgu zamanı.
     * @param array<string, ?string> $parametreler
     * @return string[]
     */
    private static function gecmisZamanlari(array $parametreler, ?int $yil = null): array
    {
        $out = [];
        try {
            $sartlar = [];
            $deg = [];
            foreach (array_keys($parametreler) as $p) {
                $sartlar[] = 'degisiklikler LIKE ?';
                $deg[] = '%"param":"' . $p . '"%';
            }
            $satirlar = Database::instance()->fetchAll('SELECT COALESCE(islem_zamani, zaman) AS zaman, degisiklikler FROM guncelleme_gecmis WHERE uygulandi = 1 AND ('
                . implode(' OR ', $sartlar) . ') ORDER BY id', $deg);
        } catch (\Throwable) {
            return [];
        }
        foreach ($satirlar as $r) {
            $j = json_decode((string) $r['degisiklikler'], true);
            foreach (is_array($j['degisiklikler'] ?? null) ? $j['degisiklikler'] : [] as $d) {
                if (!is_array($d) || !array_key_exists((string) ($d['param'] ?? ''), $parametreler) || ($d['uygulandi'] ?? true) === false) {
                    continue;
                }
                $anahtar = $parametreler[(string) $d['param']];
                if ($anahtar !== null && (string) ($d['anahtar'] ?? '') !== $anahtar) {
                    continue;
                }
                if ($yil !== null && !str_starts_with((string) ($d['valid_from'] ?? ''), (string) $yil)) {
                    continue;
                }
                $out[] = (string) $r['zaman'];
                break;
            }
        }
        sort($out);
        return array_values(array_unique($out));
    }

    /** @param string[] $anahtarlar @return string[] Site Ayarları satırlarının son yazılma zamanları (değeri boş olmayan) */
    private static function ayarZamani(array $anahtarlar): array
    {
        try {
            $yer = implode(',', array_fill(0, count($anahtarlar), '?'));
            $z = Database::instance()->fetchAll("SELECT updated_at FROM settings WHERE skey IN ($yer) AND updated_at IS NOT NULL AND svalue <> ''", $anahtarlar);
        } catch (\Throwable) {
            return [];
        }
        return array_map(static fn (array $r): string => (string) $r['updated_at'], $z);
    }

    /** @param string[] $z */
    private static function sonZaman(array $z): ?string
    {
        $z = array_filter($z, static fn ($v) => is_string($v) && $v !== '' && strtotime($v) !== false);
        return $z ? max($z) : null;
    }

    // ---------------------------------------------------------------- Görünüm

    private static function rozet(string $durum): string
    {
        return match ($durum) {
            self::ACIKLANDI => '<span class="badge badge-ok">Açıklandı</span>',
            self::KISMEN => '<span class="badge badge-warn">Kısmen açıklandı</span>',
            default => '<span class="badge badge-warn">Bekleniyor</span>',
        };
    }

    private static function zamanMetni(?string $z, bool $saat = true): string
    {
        return $z === null ? '' : (new \DateTimeImmutable($z))->format($saat ? 'd.m.Y H:i' : 'd.m.Y');
    }

    /**
     * Oran sayfasındaki tablonun üstünde kalemin yıl durumu: açıklanmadıysa bunu, nasıl ve nereden işleneceğini ve şu an geçerli
     * önceki yıl değerini; açıklandıysa yeni değeri söyler. Diğer kalemler için zam ve oran tablosu sayfasına bağlanır; bağlantı metni
     * sayfanın gösterdiği yıldır (sayfa yer tutucusundan): Temmuz'dan itibaren gündem gelecek yıla geçer ama sayfa yeni yılın içeriği
     * yazılana kadar önceki yılın tablosunu gösterir. Sayfa yoksa ya da yayında değilse bağlantı verilmez.
     */
    public static function durumHtml(string $kod, ?int $yil = null): string
    {
        $yil ??= self::hedefYil();
        $k = self::kalem($kod, $yil);
        $sayfaYili = self::tabloSayfasiYili();
        $tablo = match (true) {
            $sayfaYili === null => '',
            $sayfaYili === $yil => ' <a href="/oranlar/zam-ve-oran-tablosu">' . $yil . ' zam ve oran tablosu</a>: diğer kalemlerin durumu.',
            default => ' Diğer kalemlerin ' . $sayfaYili . ' durumu: <a href="/oranlar/zam-ve-oran-tablosu">' . $sayfaYili . ' zam ve oran tablosu</a>.',
        };
        if ($k['durum'] === self::ACIKLANDI) {
            $h = self::rozet($k['durum']) . ' <strong>' . e($k['baslik'] . ' açıklandı: ' . $k['deger']) . '</strong>'
                . e(($k['aciklanma'] !== null ? ' (Resmî Gazete ' . $k['aciklanma'] . ')' : '') . '.')
                . ($k['onceki'] !== '' ? ' ' . e(($yil - 1) . ' yılında: ' . $k['onceki'] . '.') : '');
        } elseif ($k['durum'] === self::KISMEN) {
            $h = self::rozet($k['durum']) . ' <strong>' . e($k['baslik'] . ': ' . $k['deger']) . '</strong>. '
                . e('Kalan tutarlar henüz açıklanmadı. ' . $k['nasil']);
        } else {
            $h = self::rozet($k['durum']) . ' <strong>' . e($k['baslik'] . ' henüz açıklanmadı.') . '</strong> ' . e($k['nasil'])
                . ($k['onceki'] !== '' ? ' ' . e('Şu an geçerli ' . ($yil - 1) . ' değeri: ' . $k['onceki'] . '.') : '');
        }
        return '<p class="yeni-yil-durum">' . $h . $tablo . '</p>';
    }

    /** /oranlar/zam-ve-oran-tablosu sayfasının gösterdiği yıl ({{tablo:zam-tablosu-YYYY}}); sayfa yoksa, yayında değilse ya da yer tutucu yoksa null. */
    private static function tabloSayfasiYili(): ?int
    {
        try {
            $icerik = Database::instance()->value("SELECT content FROM pages WHERE slug = 'zam-ve-oran-tablosu' AND section = 'oranlar' AND is_active = 1");
        } catch (\Throwable) {
            return null;
        }
        return is_string($icerik) && preg_match('/\{\{tablo:zam-tablosu-(\d{4})\}\}/', $icerik, $m) ? (int) $m[1] : null;
    }

    /** {{tablo:zam-tablosu-YYYY}}: yılın tüm kalemleri tek tabloda. */
    public static function tabloHtml(int $yil): string
    {
        $h = '<table class="tbl tbl-oran tbl-yeni-yil"><caption>' . $yil . ' zam ve oran tablosu</caption><thead><tr><th scope="col">Kalem</th>'
            . '<th scope="col">Durum</th><th scope="col">' . $yil . ' değeri</th><th scope="col">Önceki dönem</th><th scope="col">Açıklanma</th>'
            . '<th scope="col">Resmî kaynak</th></tr></thead><tbody>';
        $kalemler = self::kalemler($yil);
        foreach ($kalemler as $k) {
            $tarih = $k['aciklanma'] ?? '';
            if ($k['islenme'] !== null) {
                $tarih .= ($tarih !== '' ? '<br>' : '') . '<small>sitede ' . e(self::zamanMetni($k['islenme'])) . '</small>';
            }
            $h .= '<tr id="yy-' . e($k['kod']) . '"><th scope="row"><a href="' . e($k['sayfa'][0]) . '">' . e($k['ad']) . '</a></th><td>' . self::rozet($k['durum'])
                . '</td><td>' . ($k['deger'] !== null && $k['deger'] !== '' ? e($k['deger']) : '—') . '</td><td>' . ($k['onceki'] !== '' ? e($k['onceki']) : '—')
                . '</td><td>' . ($tarih !== '' ? $tarih : '—') . '</td><td><a href="' . e($k['kaynak'][0]) . '" rel="noopener">' . e($k['kaynak'][1]) . '</a></td></tr>';
        }
        $sayi = count(array_filter($kalemler, static fn (array $k): bool => $k['durum'] === self::ACIKLANDI));
        return $h . '</tbody></table><p class="meta-line">' . e(count(self::KALEMLER) . ' kalemden ' . $sayi . ' tanesi açıklandı. Açıklanmayan kalemde '
            . ($yil - 1) . ' değeri geçerli kalır ve hesaplama araçları onu kullanır; tahmini tutar gösterilmez. "Sitede" satırı değerin bu siteye işlendiği '
            . 'tarih ve saattir (Türkiye saati).') . '</p>';
    }

    /**
     * Değişiklik günlüğü olayları (yeniden eskiye): kalemin yıl değeri siteye her işlendiğinde bir satır. Aynı kalemde 5 dakika içindeki
     * yazımlar tek olay sayılır (dönem yayına alınırken tüm satırlar aynı anda yazılır).
     * @return array<int, array{zaman:string, kod:string, ad:string, metin:string}>
     */
    public static function gunluk(int $yil): array
    {
        $olaylar = [];
        foreach (self::kalemler($yil) as $k) {
            if ($k['durum'] === self::BEKLENIYOR) {
                continue;
            }
            $tanim = self::tanimlar($yil)[$k['kod']];
            $z = match ($k['kod']) {
                'emekli' => self::gecmisZamanlari(['emeklizam_tufe_' . ($yil - 1) . '_2' => null, 'enflasyon_tufe_tablosu' => ($yil - 1) . '-12']),
                'memur' => self::gecmisZamanlari(['memur_katsayi_tarihcesi' => $yil . '-01-01', 'memurzam_enflasyon_' . ($yil - 1) . '_2' => null,
                    'enflasyon_tufe_tablosu' => ($yil - 1) . '-12']),
                default => self::gecmisZamanlari(array_fill_keys($tanim['anahtarlar'], null), $yil),
            };
            if ($k['islenme'] !== null) {
                $z[] = $k['islenme'];
            }
            sort($z);
            $tekil = [];
            foreach ($z as $t) {
                if ($tekil === [] || strtotime($t) - strtotime($tekil[count($tekil) - 1]) > 300) {
                    $tekil[] = $t;
                }
            }
            foreach ($tekil as $i => $t) {
                $son = $i === count($tekil) - 1;
                $metin = $yil . ' değeri ' . ($i === 0 ? 'eklendi' : 'güncellendi');
                if ($son && $k['deger'] !== null && $k['deger'] !== '') {
                    $metin .= ': ' . $k['deger'];
                }
                $olaylar[] = ['zaman' => $t, 'kod' => $k['kod'], 'ad' => $k['ad'], 'metin' => $metin];
            }
        }
        usort($olaylar, static fn (array $a, array $b): int => [$b['zaman'], $a['kod']] <=> [$a['zaman'], $b['kod']]);
        return $olaylar;
    }

    /** {{tablo:zam-gunlugu-YYYY}} */
    public static function gunlukHtml(int $yil): string
    {
        $o = self::gunluk($yil);
        if ($o === []) {
            return '<p class="meta-line">' . e('Henüz ' . $yil . ' değeri işlenmedi. İlk değer resmî kaynakta yayımlanıp siteye işlendiğinde tarih ve saatiyle burada görünür.') . '</p>';
        }
        $h = '<table class="tbl tbl-oran"><caption>' . e($yil . ' değerlerinin siteye işlenişi (Türkiye saati)') . '</caption><thead><tr><th scope="col">Tarih ve saat</th>'
            . '<th scope="col">Kalem</th><th scope="col">Değişiklik</th></tr></thead><tbody>';
        foreach ($o as $r) {
            $h .= '<tr><td>' . e(self::zamanMetni($r['zaman'])) . '</td><th scope="row">' . e($r['ad']) . '</th><td>' . e($r['metin']) . '</td></tr>';
        }
        return $h . '</tbody></table>';
    }

    /**
     * Metin yer tutucusu {{yeniyil:aciklanan-YYYY|toplam-YYYY|durum-<kalem>-YYYY|ozet-<kalem>-YYYY}}; bilinmiyorsa null.
     * ozet: başlığında yeni yıl yazan oran sayfasının ilk cümlesi. Değer açıklanmadıysa önce bunu, sonra sayfadaki tutarların hangi
     * yıla ait olduğunu söyler; açıklanınca kendiliğinden yeni değeri verir. Başlık ve tablo yılı ile ilk cümle böylece çelişmez.
     */
    public static function metin(string $key): ?string
    {
        if (!preg_match('/^(aciklanan|toplam|(durum|ozet)-([a-z-]+))-(\d{4})$/', $key, $m) || (int) $m[4] < 2000 || (int) $m[4] > 2100) {
            return null;
        }
        $yil = (int) $m[4];
        if ($m[1] === 'toplam') {
            return (string) count(self::KALEMLER);
        }
        if ($m[1] === 'aciklanan') {
            return (string) count(array_filter(self::kalemler($yil), static fn (array $k): bool => $k['durum'] === self::ACIKLANDI));
        }
        if (!in_array($m[3], self::KALEMLER, true)) {
            return null;
        }
        $k = self::kalem($m[3], $yil);
        if ($m[2] === 'ozet') {
            return self::ozet($k, $yil);
        }
        return match ($k['durum']) {
            self::ACIKLANDI => 'açıklandı',
            self::KISMEN => 'kısmen açıklandı',
            default => 'bekleniyor',
        };
    }

    /** @param array{baslik:string, durum:string, deger:?string, onceki:string} $k */
    private static function ozet(array $k, int $yil): string
    {
        $baslik = mb_strtoupper(mb_substr($k['baslik'], 0, 1)) . mb_substr($k['baslik'], 1);
        $onceki = $k['onceki'] !== '' ? ' (' . $k['onceki'] . ')' : '';
        return match ($k['durum']) {
            self::ACIKLANDI => $baslik . ' açıklandı: ' . $k['deger'] . '.',
            self::KISMEN => $baslik . ' kısmen açıklandı: ' . $k['deger'] . '; açıklanmayan kalemlerde ' . ($yil - 1) . ' tutarları geçerlidir.',
            default => $baslik . ' henüz açıklanmadı; aşağıdaki tutarlar ' . ($yil - 1) . ' yılına aittir' . $onceki . '.',
        };
    }

    // ---------------------------------------------------------------- MTV ve harç tabloları (önceki yıl + yıl; satır satır "Bekleniyor")

    /** {{tablo:mtv-YYYY}}: durum + otomobil (I) sayılı tarifesi, 1–3 yaş, ilk değer dilimi, motor gruplarına göre. */
    public static function mtvHtml(int $yil): string
    {
        $etiket = static function (array $g, ?array $onceki): string {
            $alt = $onceki === null ? null : $onceki['cc'];
            $cc = static fn (int $v): string => tl($v, 0);
            if ($g['cc'] === null) {
                return $cc((int) $alt) . ' cm³ üzeri';
            }
            return ($alt === null ? '' : $cc((int) $alt + 1) . '–') . $cc((int) $g['cc']) . ' cm³' . ($alt === null ? '\'e kadar' : '');
        };
        $satirlar = [];
        $hazir = self::yilDegeri('mtv_tarife_1_2018_sonrasi', $yil) !== null;
        foreach ([$yil - 1 => self::oncekiGun($yil), $yil => new \DateTimeImmutable($yil . '-01-01')] as $y => $gun) {
            if ($y === $yil && !$hazir) {
                continue;
            }
            self::tarihte($gun, static function () use (&$satirlar, $y, $etiket): string {
                $g = \App\Tools\Mtv\Calculator::params()['t1']['gruplar'] ?? [];
                foreach ($g as $i => $grup) {
                    $satirlar[$i][0] = $etiket($grup, $g[$i - 1] ?? null);
                    $v = $grup['satirlar'][0][0] ?? null;
                    $satirlar[$i][1][$y] = $v === null ? '—' : tl((float) $v, 0) . ' TL';
                }
                return '';
            });
        }
        return self::durumHtml('mtv', $yil) . self::yillikTablo('Otomobil MTV\'si: 1–3 yaş, ilk değer dilimi, 2018 ve sonrası tescil (yıllık, TL)', 'Motor silindir hacmi',
            [$yil - 1, $yil], $satirlar) . '<p class="meta-line">' . e('İlk değer dilimi, taşıtın ilk tescil edildiği yılın sınırına göre belirlenir; diğer yaş ve değer dilimleri, '
            . 'motosiklet ve ticari taşıtlar MTV hesaplama aracındadır.') . '</p>';
    }

    /** {{tablo:harc-YYYY}}: durum + sık sorulan harç tutarları; her satır kendi parametresi yayına alınınca dolar. */
    public static function harcHtml(int $yil): string
    {
        $satirlar = [];
        foreach ([$yil - 1 => self::oncekiGun($yil), $yil => new \DateTimeImmutable($yil . '-01-01')] as $y => $gun) {
            self::tarihte($gun, static function () use (&$satirlar, $y, $yil): string {
                foreach (self::HARC_SATIRLARI as $i => [$ad, $k, $alan]) {
                    $satirlar[$i][0] = $ad;
                    if ($y === $yil && self::yilDegeri($k, $yil) === null) {
                        continue;
                    }
                    $v = self::harcDegeri($k, $alan);
                    $satirlar[$i][1][$y] = $v === null ? '—' : tl($v) . ' TL';
                }
                return '';
            });
        }
        return self::durumHtml('harc', $yil) . self::yillikTablo('Harç tutarları (492 sayılı Harçlar Kanunu tarifeleri, TL)', 'Harç', [$yil - 1, $yil], $satirlar)
            . '<p class="meta-line">' . e('Pasaport defteri, sürücü belgesi kartı ve kimlik kartı bedelleri harç değildir; harç hesaplama aracında ayrı gösterilir.') . '</p>';
    }

    private static function oncekiGun(int $yil): \DateTimeImmutable
    {
        return min(Saat::bugun(), new \DateTimeImmutable(($yil - 1) . '-12-31'));
    }

    /** @param int[] $yillar @param array<int, array{0:string, 1?:array<int,string>}> $satirlar */
    private static function yillikTablo(string $baslik, string $ilk, array $yillar, array $satirlar): string
    {
        $h = '<table class="tbl tbl-oran"><caption>' . e($baslik) . '</caption><thead><tr><th scope="col">' . e($ilk) . '</th>';
        foreach ($yillar as $y) {
            $h .= '<th scope="col">' . $y . '</th>';
        }
        $h .= '</tr></thead><tbody>';
        foreach ($satirlar as [$ad, $degerler]) {
            $h .= '<tr><th scope="row">' . e($ad) . '</th>';
            foreach ($yillar as $y) {
                $h .= isset($degerler[$y]) ? '<td>' . e($degerler[$y]) . '</td>' : '<td><span class="badge badge-warn">Bekleniyor</span></td>';
            }
            $h .= '</tr>';
        }
        return $h . '</tbody></table>';
    }
}
