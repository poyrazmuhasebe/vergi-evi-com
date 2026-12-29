<?php
declare(strict_types=1);

namespace App\Core;

use App\Tools\Deftertasdik\Calculator as Defter;
use App\Tools\Ihbar\Calculator as Ihbar;
use App\Tools\Kidem\Calculator as Kidem;
use App\Tools\Kiraartis\Calculator as Kira;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Formulden;
use App\Tools\Maas\Tesvik;
use App\Tools\Vergicezasi\Calculator as VergiCezasi;

/**
 * Araç sayfalarındaki "sık aranan tutarlar" tabloları. Her hücre aracın kendi hesap sınıfıyla (formül yayındaysa formülle) üretilir;
 * elle yazılmış tutar yoktur. Parametre ya da dönem değişince tablo bir sonraki istekte kendiliğinden yenilenir.
 * Ayrı sayfa açılmaz: "5 yıllık kıdem ne kadar" gibi tutar sorguları aracın kendi sayfasında, satır çapasıyla (#kidem-yil-5) karşılanır.
 *
 * Veri (satirlar()) ve görünüm (bolumHtml()/tabloHtml()) ayrıdır; testler satırları doğrudan aracın hesabıyla karşılaştırır.
 * Görünümde yalnız sabit metin ve e()'li değerler basılır.
 */
final class TutarTablolari
{
    /** Araç modülü => sayfada gösterilecek tablolar (sırasıyla). */
    public const MODUL = [
        'kidem' => ['kidem-yil', 'kidem-tavan-donem'],
        'ihbar' => ['ihbar'],
        'maas' => ['maas'],
        'nettenbrute' => ['netten-brute'],
        'kiraartis' => ['kira'],
        'deftertasdik' => ['defter-acilis', 'defter-ara-kapanis', 'defter-ceza'],
    ];

    /** Kıdem tablosunun hizmet yılları: tek tek sorulan ilk on yıl ve uzun hizmetin yuvarlak yılları. */
    public const KIDEM_YILLARI = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 15, 20, 25];
    /** Maaş tablosu: asgari ücretin yanında en çok aranan yuvarlak brütler. */
    public const MAAS_BRUTLERI = [40000, 50000, 60000, 75000, 100000, 150000];
    /** Netten brüte tablosu: en çok aranan yuvarlak netler. */
    public const NETLER = [30000, 40000, 50000, 75000, 100000];
    /** Defter açılış tasdiki tablosu: sık kullanılan sayfa sayıları. */
    public const DEFTER_SAYFALARI = [100, 150, 200, 250, 300, 400, 500, 750, 1000, 2000, 3000, 5000, 10000];
    /** Kira tablosu: mevcut kira tutarları. */
    public const KIRALAR = [10000, 15000, 20000, 25000, 30000, 40000];
    /**
     * İhbar bantları: [etiket, örnek hizmet süresi (ay)]. Örnek süre bandın içinde kalan herhangi bir süredir; bildirim süresini
     * aracın kendi kuralı (Ihbar\Calculator::hafta) belirler, burada hafta yazılmaz.
     */
    public const IHBAR_BANTLARI = [
        ['6 aydan az', 3],
        ['6 ay – 1,5 yıldan az', 12],
        ['1,5 yıl – 3 yıl', 24],
        ['3 yıldan fazla', 60],
    ];

    private const AYLAR = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    /** @return string[] modülün tablo adları */
    public static function modulTablolari(string $module): array
    {
        return self::MODUL[$module] ?? [];
    }

    /**
     * Tablonun verisi.
     * @return array{id:string, baslik:string, giris:string, caption:string, sutunlar:string[], satirlar:array<int, array{id:string, hucreler:string[], degerler:array}>, not:string, baglanti?:array{0:string,1:string,2:string}}
     */
    public static function tablo(string $ad): array
    {
        return match ($ad) {
            'kidem-yil' => self::kidemYil(),
            'kidem-tavan-donem' => self::kidemTavanDonem(),
            'ihbar' => self::ihbar(),
            'maas' => self::maas(),
            'netten-brute' => self::nettenBrute(),
            'kira' => self::kira(),
            'defter-acilis' => self::defterAcilis(),
            'defter-ara-kapanis' => self::defterAraKapanis(),
            'defter-ceza' => self::defterCeza(),
            default => throw new \InvalidArgumentException('Bilinmeyen tutar tablosu: ' . $ad),
        };
    }

    /** Hesabın referans günü: seçili dönemin tarihi (bugün; ileri yıl seçiliyse 1 Ocak, geçmiş yıl seçiliyse 31 Aralık). */
    public static function referansGunu(): \DateTimeImmutable
    {
        return Tax::date()->setTime(0, 0);
    }

    /** Tam $ay ay hizmetin giriş günü (giriş ve çıkış günü dahil sayıldığı için çıkıştan $ay ay önceki günün ertesi). */
    public static function girisGunu(\DateTimeImmutable $cikis, int $ay): \DateTimeImmutable
    {
        // Ihbar::addMonths yalnız ileri ay içindir ("+-12 months" ileri sayar); geri sayım burada, ay sonu gününe kırparak yapılır.
        $b = $cikis->modify('first day of this month')->modify('-' . $ay . ' months');
        return $b->setDate((int) $b->format('Y'), (int) $b->format('n'), min((int) $cikis->format('j'), (int) $b->format('t')))->modify('+1 day');
    }

    /**
     * Çıkış gününü içeren kıdem tavanı dönemi: [başlangıç, bitiş|null] (Y-m-d). Bitiş, bir sonraki kayıtlı dönemin bir gün öncesidir;
     * sonraki dönem henüz yoksa null.
     * @return array{0:string, 1:?string}
     */
    public static function tavanDonemi(\DateTimeImmutable $gun): array
    {
        $d = $gun->format('Y-m-d');
        $rows = self::tavanSatirlari();
        $bas = $rows[0][0] ?? $d;
        $bit = null;
        foreach ($rows as $i => [$from]) {
            if ($from <= $d) {
                $bas = $from;
                $bit = self::donemSonu($rows, $i);
            }
        }
        return [$bas, $bit];
    }

    /**
     * $i. tavan döneminin son günü: sonraki kaydın bir gün öncesi. Sonraki kayıt yoksa dönemin yarıyıl sonu (tavan Ocak ve Temmuz
     * katsayılarıyla belirlendiği için Ocak dönemi 30 Haziran'da, Temmuz dönemi 31 Aralık'ta biter), ama yalnız referans günü o yarıyılı
     * geçmemişse. Referans günü yarıyılı geçmiş ve sonraki tutar henüz girilmemişse null: bitiş günü söylenmez, tavan "itibarıyla" yazılır.
     */
    private static function donemSonu(array $rows, int $i): ?string
    {
        if (isset($rows[$i + 1])) {
            return (new \DateTimeImmutable($rows[$i + 1][0]))->modify('-1 day')->format('Y-m-d');
        }
        $from = (string) $rows[$i][0];
        $yariYilSonu = substr($from, 0, 4) . ((int) substr($from, 5, 2) >= 7 ? '-12-31' : '-06-30');
        return self::referansGunu()->format('Y-m-d') <= $yariYilSonu ? $yariYilSonu : null;
    }

    /** Son kayıtlı tavan döneminden sonraki yarıyılın ilk günü: tutarı henüz girilmemiş ("Bekleniyor") dönem. */
    private static function sonrakiTavanDonemi(array $rows): ?string
    {
        if (!$rows) {
            return null;
        }
        $son = new \DateTimeImmutable($rows[count($rows) - 1][0]);
        return (int) $son->format('n') >= 7 ? ((int) $son->format('Y') + 1) . '-01-01' : $son->format('Y') . '-07-01';
    }

    /** Kayıtlı tavan dönemleri (Tax::severanceTable'ın kayıt öncesi yer tutucu satırı hariç): [[başlangıç, tavan], …] artan. */
    public static function tavanSatirlari(): array
    {
        $rows = Tax::severanceTable();
        $ilk = Kidem::ilkTavanKaydi();
        return array_values(array_filter($rows, static fn (array $r): bool => $r[0] >= $ilk));
    }

    /** "1 Temmuz – 31 Aralık 2026"; bitiş yoksa "1 Ocak 2027 itibarıyla". */
    public static function donemEtiketi(string $bas, ?string $bit): string
    {
        $b = new \DateTimeImmutable($bas);
        if ($bit === null) {
            return (int) $b->format('j') . ' ' . self::AYLAR[(int) $b->format('n')] . ' ' . $b->format('Y') . ' itibarıyla';
        }
        $s = new \DateTimeImmutable($bit);
        $sol = (int) $b->format('j') . ' ' . self::AYLAR[(int) $b->format('n')] . ($b->format('Y') !== $s->format('Y') ? ' ' . $b->format('Y') : '');
        return $sol . ' – ' . (int) $s->format('j') . ' ' . self::AYLAR[(int) $s->format('n')] . ' ' . $s->format('Y');
    }

    /** Seçili dönemin yılı için parametre henüz girilmemişse (yeni yılın ilk günleri) okura gösterilecek not; yoksa boş. */
    private static function yeniYilNotu(string $anahtar, string $ne): string
    {
        $y = (int) self::referansGunu()->format('Y');
        if ($y > Tax::baseYear() && !Tax::hasValueInYear($anahtar, $y)) {
            // Tutar açıklanmış, yalnız Resmî Gazete yayımı bekleniyorsa "açıklanana kadar" denmez; karar yayımlandıysa beklenen vergi dilimleridir.
            $bekleyen = YeniYil::bekleyenGun([$anahtar], $y) !== null;
            if (YeniYil::bekleyenKunye([$anahtar], $y) !== null) {
                return ' ' . $y . ' vergi dilimleri yayımlanıp yeni tutarlar birlikte işlenene kadar tablo ' . Tax::baseYear() . ' asgari ücretiyle hesaplanır.';
            }
            return ' ' . $y . ' ' . $ne . ($bekleyen ? ' Resmî Gazete\'de yayımlanana kadar tablo ' : ' açıklanana kadar tablo ') . Tax::baseYear() . ' tutarıyla hesaplanır.';
        }
        return '';
    }

    /** Açıklanmış ama dönemi yayına alınmamış yeni yıl asgari ücreti: [yıl, brüt]; yoksa null. */
    private static function yeniAsgari(): ?array
    {
        $yil = YeniYil::bekleyenYil('asgari_ucret_brut');
        return $yil === null ? null : [$yil, (float) YeniYil::bekleyenle($yil, static fn (): float => Tax::float('asgari_ucret_brut'))];
    }

    private static function tutar(float $v): string
    {
        return tl($v) . ' TL';
    }

    // ---------------------------------------------------------------- tablolar

    private static function kidemYil(): array
    {
        $cikis = self::referansGunu();
        $asgari = Tax::float('asgari_ucret_brut');
        $tavan = Tax::severanceCeiling($cikis);
        [$bas, $bit] = self::tavanDonemi($cikis);
        $donem = self::donemEtiketi($bas, $bit);
        $damga = Num::format(Tax::float('damga_ucret_binde'));
        $satirlar = [];
        foreach (self::KIDEM_YILLARI as $yil) {
            $giris = self::girisGunu($cikis, 12 * $yil);
            $a = Kidem::hesapla(['giris' => $giris, 'cikis' => $cikis, 'brut' => $asgari, 'neden' => 'isveren']);
            $t = Kidem::hesapla(['giris' => $giris, 'cikis' => $cikis, 'brut' => $tavan, 'neden' => 'isveren']);
            $satirlar[] = [
                'id' => 'kidem-yil-' . $yil,
                'hucreler' => [$yil . ' yıl', self::tutar($a['kidemBrut']), self::tutar($a['kidemNet']), self::tutar($t['kidemBrut']), self::tutar($t['kidemNet'])],
                'degerler' => ['giris' => $giris->format('Y-m-d'), 'cikis' => $cikis->format('Y-m-d'), 'asgariBrut' => $a['kidemBrut'], 'asgariNet' => $a['kidemNet'],
                    'tavanBrut' => $t['kidemBrut'], 'tavanNet' => $t['kidemNet']],
            ];
        }
        $yeni = self::yeniAsgari();
        return [
            'id' => 'kidem-yil-tablosu',
            'baslik' => 'Kaç yıl çalışan ne kadar kıdem tazminatı alır?',
            'giris' => 'İşveren tarafından çıkarılan ve tam yıl çalışmış işçi için hesaplandı. Sol sütunlarda giydirilmiş ücret brüt asgari ücret ('
                . self::tutar($asgari) . '), sağ sütunlarda ücret tavanın üzerinde olduğu için tavan (' . self::tutar($tavan) . ') esas alındı. '
                . 'Net tutar, brütten binde ' . $damga . ' damga vergisi düşülerek bulunur; gelir vergisi kesilmez.',
            'caption' => 'Hizmet yılına göre kıdem tazminatı (çıkış tarihi: ' . $donem . ')',
            'sutunlar' => ['Hizmet süresi', 'Asgari ücretle brüt', 'Asgari ücretle net', 'Tavandan brüt', 'Tavandan net'],
            'satirlar' => $satirlar,
            'not' => 'Ücretiniz iki tutar arasındaysa ya da artan ay ve gün varsa yukarıdaki formla hesaplayın.'
                . ($yeni === null ? '' : ' 1 Ocak ' . $yeni[0] . ' ve sonrasındaki çıkışlarda brüt asgari ücret ' . self::tutar($yeni[1])
                    . ' olur; asgari ücretli işçiye her tam hizmet yılı için bu tutarda brüt kıdem hesaplanır.')
                . self::yeniYilNotu('asgari_ucret_brut', 'asgari ücreti') . self::tavanBeklemeNotu($cikis),
        ];
    }

    /**
     * Çıkış gününün yarıyılı için tavan henüz girilmemişse (Ocak'ta yeni yılın, Temmuz'da ikinci dönemin tutarı) okura tavan sütunlarının
     * en son bilinen tavanla hesaplandığını söyleyen not; yoksa boş.
     */
    private static function tavanBeklemeNotu(\DateTimeImmutable $gun): string
    {
        [$bas, $bit] = self::tavanDonemi($gun);
        $sonraki = self::sonrakiTavanDonemi(self::tavanSatirlari());
        if ($bit !== null || $sonraki === null || $sonraki > $gun->format('Y-m-d')) {
            return '';
        }
        $ayYil = static fn (string $iso): string => self::AYLAR[(int) substr($iso, 5, 2)] . ' ' . substr($iso, 0, 4);
        return ' ' . $ayYil($sonraki) . ' tavanı açıklanana kadar tavan sütunları ' . $ayYil($bas) . ' tavanıyla hesaplanır.';
    }

    private static function kidemTavanDonem(): array
    {
        $rows = self::tavanSatirlari();
        $damga = Tax::float('damga_ucret_binde');
        $satirlar = [];
        $onceki = null;
        foreach ($rows as $i => [$from, $tavan]) {
            $bit = self::donemSonu($rows, $i);
            $net = Num::round2($tavan - Num::round2(Tax::stampOnWage($tavan)));
            $degisim = $onceki !== null && $onceki > 0 ? '%' . Num::format(($tavan / $onceki - 1) * 100) : '—';
            $satirlar[] = [
                'id' => 'kidem-tavan-' . $from,
                'hucreler' => [self::donemEtiketi($from, $bit), self::tutar($tavan), self::tutar($net), $degisim],
                'degerler' => ['baslangic' => $from, 'bitis' => $bit, 'tavan' => $tavan, 'net' => $net],
            ];
            $onceki = $tavan;
        }
        // Son dönemden sonraki yarıyıl "Bekleniyor" satırıyla gösterilir: tavan Ocak ve Temmuz'da değişir.
        $sonraki = self::sonrakiTavanDonemi($rows);
        if ($sonraki !== null) {
            $satirlar[] = [
                'id' => 'kidem-tavan-' . $sonraki,
                'hucreler' => [self::donemEtiketi($sonraki, null), null, null, null],
                'degerler' => ['baslangic' => $sonraki, 'bitis' => null, 'tavan' => null, 'net' => null],
            ];
        }
        return [
            'id' => 'kidem-tavan-donemleri',
            'baslik' => 'Kıdem tazminatı tavanı: son dönemler',
            'giris' => 'Hangi tavanın uygulanacağını iş sözleşmesinin sona erdiği gün belirler; işe giriş tarihinin önemi yoktur. '
                . 'Tavan bir hizmet yılı için brüt üst sınırdır; damga vergisi sonrası tutar da yanında.',
            'caption' => 'Kıdem tazminatı tavanı, çıkış tarihine göre (en yeni altta)',
            'sutunlar' => ['Çıkış tarihi', 'Tavan (brüt)', 'Damga vergisi sonrası', 'Önceki döneme göre'],
            'satirlar' => $satirlar,
            'not' => 'Tavan yılda iki kez, Ocak ve Temmuz katsayılarıyla belirlenir; yeni dönemin tutarı genelge yayımlanınca tabloya eklenir.',
            'baglanti' => ['/oranlar/kidem-tazminati-tavani', 'Tavanın nasıl belirlendiği ve yeni dönemin ne zaman açıklanacağı: ', 'kıdem tazminatı tavanı'],
        ];
    }

    private static function ihbar(): array
    {
        $cikis = self::referansGunu();
        $asgari = Tax::float('asgari_ucret_brut');
        $satirlar = [];
        foreach (self::IHBAR_BANTLARI as [$etiket, $ay]) {
            $r = Ihbar::hesapla(self::girisGunu($cikis, $ay), $cikis, $asgari);
            $satirlar[] = [
                'id' => 'ihbar-' . $r['hafta'] . '-hafta',
                'hucreler' => [$etiket, $r['hafta'] . ' hafta', (string) $r['gun'], self::tutar($r['brut'])],
                'degerler' => ['ay' => $ay, 'hafta' => $r['hafta'], 'gun' => $r['gun'], 'brut' => $r['brut']],
            ];
        }
        $yeni = self::yeniAsgari();
        return [
            'id' => 'ihbar-tutar-tablosu',
            'baslik' => 'Hizmet süresine göre ihbar süresi ve asgari ücretle tutar',
            'giris' => 'Tutarlar ek ödemesi olmayan, brüt asgari ücretle (' . self::tutar($asgari) . ', günlük ' . self::tutar(Num::round2($asgari / 30))
                . ') çalışan işçi içindir. Ücret yüksekse tutar aynı oranda artar; ihbar tazminatında tavan yoktur.',
            'caption' => 'İhbar süresi ve asgari ücretle brüt ihbar tazminatı',
            'sutunlar' => ['Hizmet süresi', 'Bildirim süresi', 'Gün', 'Brüt ihbar tazminatı'],
            'satirlar' => $satirlar,
            'not' => 'Gelir vergisi yıl içindeki kümülatif matraha göre değiştiği için tabloda yalnız brüt tutar var; neti formda kümülatif matrahla bulursunuz.'
                . ($yeni === null ? '' : ' ' . $yeni[0] . ' asgari ücretinin günlük karşılığı ' . self::tutar(Num::round2($yeni[1] / 30)) . '; yeni yıldaki çıkışlarda gün sayısı bu tutarla çarpılır.')
                . self::yeniYilNotu('asgari_ucret_brut', 'asgari ücreti'),
        ];
    }

    /** Maaş ve netten brüte tablolarının ortak parametreleri (araçla aynı: Bordro::params + varsayılan Hazine teşviki seçimi). */
    private static function bordroParametreleri(): array
    {
        $p = Bordro::params();
        return [$p, Tesvik::puan(Tesvik::VARSAYILAN, $p)];
    }

    /** Brütten nete 12 aylık bordro: maaş aracının kullandığı yol (yayındaki formül, yoksa Bordro::yil). */
    public static function maasYili(float $brut): array
    {
        [$p, $puan] = self::bordroParametreleri();
        return Formulden::maas($brut, 0, null, $puan, $p) ?? Bordro::yil(array_fill(0, 12, $brut), $p, $puan);
    }

    /** Netten brüte 12 aylık tablo: netten brüte aracının kullandığı yol (yayındaki formül, yoksa Bordro::nettenYil). */
    public static function nettenYili(float $net): array
    {
        [$p, $puan] = self::bordroParametreleri();
        return Formulden::nettenbrute($net, $puan, $p) ?? Bordro::nettenYil(array_fill(0, 12, $net), $p, $puan);
    }

    private static function maas(): array
    {
        [$p] = self::bordroParametreleri();
        $yil = self::referansGunu()->format('Y');
        $satirlar = [];
        foreach ([$p['asgari'], ...self::MAAS_BRUTLERI] as $i => $brut) {
            $s = self::maasYili((float) $brut);
            $etiket = self::tutar((float) $brut) . ($i === 0 ? ' (asgari ücret)' : '');
            $satirlar[] = [
                'id' => $i === 0 ? 'maas-asgari' : 'maas-brut-' . (int) $brut,
                'hucreler' => [$etiket, self::tutar($s['rows'][0]['net']), self::tutar($s['rows'][11]['net']), self::tutar($s['toplam']['net'])],
                'degerler' => ['brut' => (float) $brut, 'ocak' => $s['rows'][0]['net'], 'aralik' => $s['rows'][11]['net'], 'yillik' => $s['toplam']['net']],
            ];
        }
        // Açıklanan yeni yıl asgari ücreti ayrı satırdır: vergisi istisna olduğu için neti yeni gelir vergisi dilimlerini beklemez.
        if ($yeni = self::yeniAsgari()) {
            $s = YeniYil::bekleyenle($yeni[0], static fn (): array => self::maasYili($yeni[1]));
            array_splice($satirlar, 1, 0, [[
                'id' => 'maas-asgari-' . $yeni[0],
                'hucreler' => [self::tutar($yeni[1]) . ' (' . $yeni[0] . ' asgari ücreti)', self::tutar($s['rows'][0]['net']), self::tutar($s['rows'][11]['net']), self::tutar($s['toplam']['net'])],
                'degerler' => ['brut' => $yeni[1], 'ocak' => $s['rows'][0]['net'], 'aralik' => $s['rows'][11]['net'], 'yillik' => $s['toplam']['net'], 'yil' => $yeni[0]],
            ]]);
        }
        return [
            'id' => 'maas-net-tablosu',
            'baslik' => 'Sık aranan brüt maaşların neti (' . $yil . ')',
            'giris' => 'Yıl boyu aynı brüt ücreti alan, tam ay çalışan işçi için; SGK ve işsizlik payı, gelir ve damga vergisi kesildikten sonra, asgari ücret istisnası uygulanarak.',
            'caption' => 'Brüt maaşa göre aylık net ücret (' . $yil . ')',
            'sutunlar' => ['Brüt maaş', 'Ocak neti', 'Aralık neti', 'Yıllık net toplam'],
            'satirlar' => $satirlar,
            'not' => 'Kümülatif gelir vergisi matrahı üst dilime geçtikçe net yıl içinde düşer; ay ay dökümü formda görürsünüz.'
                . self::yeniYilNotu('asgari_ucret_brut', 'asgari ücreti ve vergi dilimleri'),
        ];
    }

    private static function nettenBrute(): array
    {
        $yil = self::referansGunu()->format('Y');
        $satirlar = [];
        foreach (self::NETLER as $net) {
            $s = self::nettenYili((float) $net);
            $satirlar[] = [
                'id' => 'netten-brute-' . $net,
                'hucreler' => [self::tutar((float) $net), self::tutar($s['rows'][0]['brut']), self::tutar($s['rows'][11]['brut']), self::tutar($s['toplam']['brut'])],
                'degerler' => ['net' => (float) $net, 'ocak' => $s['rows'][0]['brut'], 'aralik' => $s['rows'][11]['brut'], 'yillik' => $s['toplam']['brut']],
            ];
        }
        if ($yeni = self::yeniAsgari()) {
            [$net, $s] = YeniYil::bekleyenle($yeni[0], static function () use ($yeni): array {
                $net = (float) self::maasYili($yeni[1])['rows'][0]['net'];
                return [$net, self::nettenYili($net)];
            });
            array_unshift($satirlar, [
                'id' => 'netten-brute-asgari-' . $yeni[0],
                'hucreler' => [self::tutar($net) . ' (' . $yeni[0] . ' asgari ücreti)', self::tutar($s['rows'][0]['brut']), self::tutar($s['rows'][11]['brut']), self::tutar($s['toplam']['brut'])],
                'degerler' => ['net' => $net, 'ocak' => $s['rows'][0]['brut'], 'aralik' => $s['rows'][11]['brut'], 'yillik' => $s['toplam']['brut'], 'yil' => $yeni[0]],
            ]);
        }
        return [
            'id' => 'netten-brute-tablosu',
            'baslik' => 'Sık aranan net maaşların brütü (' . $yil . ')',
            'giris' => 'Her ay aynı net ücreti almak için gereken brüt; tam ay çalışma ve asgari ücret istisnasıyla hesaplandı.',
            'caption' => 'Net maaşa göre gereken aylık brüt ücret (' . $yil . ')',
            'sutunlar' => ['Net maaş', 'Ocak brütü', 'Aralık brütü', 'Yıllık brüt toplam'],
            'satirlar' => $satirlar,
            'not' => 'Vergi dilimi yükseldikçe aynı net için gereken brüt artar; ay ay dökümü ve işveren maliyetini formda görürsünüz.'
                . self::yeniYilNotu('asgari_ucret_brut', 'asgari ücreti ve vergi dilimleri'),
        ];
    }

    private static function kira(): array
    {
        $t = Kira::table();
        if (!$t) {
            throw new \RuntimeException('Kira artış tablosu boş');
        }
        $son = $t[count($t) - 1];
        $ay = Kira::label($son['kira']);
        $satirlar = [];
        foreach (self::KIRALAR as $kira) {
            $r = Kira::calc((float) $kira, $son['kira'], (float) $son['oran']);
            $satirlar[] = [
                'id' => 'kira-' . $kira,
                'hucreler' => [self::tutar((float) $kira), self::tutar($r['artis']), self::tutar($r['yeni'])],
                'degerler' => ['kira' => (float) $kira, 'artis' => $r['artis'], 'yeni' => $r['yeni']],
            ];
        }
        return [
            'id' => 'kira-tutar-tablosu',
            'baslik' => $ay . ' yenilemesinde yeni kira tutarları',
            'giris' => $ay . ' ayında yenilenen konut ve işyeri kiralarında artış, ' . Kira::label($son['veri']) . ' itibarıyla TÜFE 12 aylık ortalamasındaki değişimle, yani %'
                . Num::tl((float) $son['oran']) . ' ile sınırlıdır (TBK md. 344).',
            'caption' => $ay . ' kira yenilemesinde en fazla artış (%' . Num::tl((float) $son['oran']) . ')',
            'sutunlar' => ['Mevcut kira', 'En fazla artış', 'En fazla yeni kira'],
            'satirlar' => $satirlar,
            'not' => 'Taraflar daha düşük bir artış kararlaştırabilir. Beş yılı dolduran kira ilişkisinde yeni bedeli hâkim belirleyebilir; başlangıç tarihini formda girerseniz araç bunu da kontrol eder.',
        ];
    }

    /** Defter tasdik parametreleri (seçili dönem) ve tutarların ait olduğu yıl: tarife ve harç birlikte girilene kadar önceki yıl. */
    private static function defterParametreleri(): array
    {
        return [Defter::parametreler(BaslikYili::aracOkuyucu('defter-tasdik-ucreti-hesaplama')), BaslikYili::aracYili('defter-tasdik-ucreti-hesaplama')];
    }

    private static function defterAcilis(): array
    {
        [$p, $yil] = self::defterParametreleri();
        $satirlar = [];
        foreach (self::DEFTER_SAYFALARI as $sayfa) {
            $v = [];
            foreach (Defter::TABLO_TURLERI as $tur) {
                $v[$tur] = Defter::hesapla($tur, 'acilis', (float) $sayfa, $p)['toplam'];
            }
            $satirlar[] = ['id' => 'defter-acilis-' . $sayfa, 'hucreler' => [Num::format((float) $sayfa) . ' sayfa', ...array_map(self::tutar(...), array_values($v))],
                'degerler' => ['sayfa' => $sayfa] + $v];
        }
        return [
            'id' => 'defter-acilis-tablosu',
            'baslik' => 'Sayfa sayısına göre açılış tasdiki ücreti (' . $yil . ')',
            'giris' => 'Bir defterin açılış tasdikinde noterde ödenen toplam: harç, noter ücreti, yazı ve onaylama ücreti ile KDV dahil.',
            'caption' => 'Defter açılış tasdiki ücreti, defter başına (' . $yil . ')',
            'sutunlar' => ['Sayfa', ...array_map(static fn (string $t): string => Defter::TUR_KISA[$t], Defter::TABLO_TURLERI)],
            'satirlar' => $satirlar,
            'not' => '100 sayfaya kadar olan defterlerde 100 sayfalık defterin tutarı ödenir. Ara sayfa sayıları için formu kullanın.'
                . (Tax::period() > $yil ? ' ' . Tax::period() . ' harç ve noter ücretlerinin tamamı işlenene kadar tablo ' . $yil . ' tutarlarıyla hesaplanır.' : ''),
        ];
    }

    private static function defterAraKapanis(): array
    {
        [$p, $yil] = self::defterParametreleri();
        $satirlar = [];
        foreach (Defter::TABLO_TURLERI as $tur) {
            $ad = Defter::TUR_KISA[$tur];
            $ara = Defter::hesapla($tur, 'ara', null, $p)['toplam'];
            $kapanis = Defter::hesapla($tur, 'kapanis', null, $p)['toplam'];
            $satirlar[] = ['id' => 'defter-ara-kapanis-' . $tur, 'hucreler' => [$ad, self::tutar($ara), self::tutar($kapanis)],
                'degerler' => ['tur' => $tur, 'ara' => $ara, 'kapanis' => $kapanis]];
        }
        return [
            'id' => 'defter-ara-kapanis-tablosu',
            'baslik' => 'Ara tasdik ve kapanış tasdiki ücreti (' . $yil . ')',
            'giris' => 'Bu iki tasdikte mühürleme harcı alınmaz ve onaylama ücreti maktudur; defterin sayfa sayısı tutarı değiştirmez.',
            'caption' => 'Ara tasdik ve kapanış tasdiki ücreti, defter başına (' . $yil . ')',
            'sutunlar' => ['Defter türü', 'Ara tasdik', 'Kapanış tasdiki'],
            'satirlar' => $satirlar,
            'not' => 'Kapanış, tasdik şerhi daha kısa olduğu için ara tasdikten ucuzdur.',
        ];
    }

    /** Geç ya da hiç yapılmayan defter tasdikinin usulsüzlük cezası (VUK 352, 1 sayılı cetvel; vergi cezası aracının parametresi). */
    private static function defterCeza(): array
    {
        $u = VergiCezasi::params()['usul'];
        $yil = BaslikYili::aracYili('vergi-cezasi-hesaplama');
        $satirlar = [];
        foreach (['sermaye' => 'Sermaye şirketi', 'birinci' => 'Diğer birinci sınıf tüccar, serbest meslek erbabı', 'ikinci' => 'İkinci sınıf tüccar'] as $g => $ad) {
            $satirlar[] = ['id' => 'defter-ceza-' . $g, 'hucreler' => [$ad, self::tutar((float) $u[$g][1]), self::tutar((float) $u[$g][0]), self::tutar(2 * (float) $u[$g][0])],
                'degerler' => ['grup' => $g, 'ikinci' => (float) $u[$g][1], 'birinci' => (float) $u[$g][0], 'resen' => 2 * (float) $u[$g][0]]];
        }
        return [
            'id' => 'defter-ceza-tablosu',
            'baslik' => 'Defter tasdikini geciktirmenin cezası (' . $yil . ')',
            'giris' => 'Süreden sonraki bir ay içinde yaptırılan tasdik ikinci derece, daha geç yaptırılan ya da hiç yaptırılmayan tasdik birinci derece usulsüzlüktür.',
            'caption' => 'Defter tasdikinde usulsüzlük cezası (' . $yil . ')',
            'sutunlar' => ['Mükellef', 'Bir ay içinde tasdik', 'Daha geç ya da hiç', 'Re\'sen takdirde (iki kat)'],
            'satirlar' => $satirlar,
            'not' => 'Tutarlar Vergi Usul Kanunu\'nun 352. maddesindeki cetveldendir ve her yıl değişir.' . self::yeniYilNotu('vergicezasi_usulsuzluk', 'ceza tutarları'),
            'baglanti' => ['/araclar/vergi-cezasi-hesaplama', 'Re\'sen takdir, indirim ve uzlaşma dahil hesap: ', 'vergi cezası hesaplama'],
        ];
    }

    // ---------------------------------------------------------------- görünüm

    /** Yalnız tablo ve altındaki not (oran sayfalarındaki {{tablo:…}} yer tutucusu için; başlık ve bağlantı içerikte yazılıdır). */
    public static function tabloHtml(string $ad): string
    {
        $t = self::tablo($ad);
        return self::tabloIsaretlemesi($t) . ($t['not'] !== '' ? '<p class="meta-line">' . e($t['not']) . '</p>' : '');
    }

    /** Araç sayfasındaki bölüm: başlık, kısa açıklama, tablo, not ve (varsa) ilgili sayfa bağlantısı. */
    public static function bolumHtml(string $ad): string
    {
        $t = self::tablo($ad);
        $h = '<section class="prose tutar-tablosu" id="' . e($t['id']) . '" aria-labelledby="' . e($t['id']) . '-baslik">'
            . '<h2 id="' . e($t['id']) . '-baslik">' . e($t['baslik']) . '</h2>'
            . '<p>' . e($t['giris']) . '</p>'
            . '<div class="table-wrap" role="region" tabindex="0" aria-label="' . e($t['caption'] . ' (yatay kaydırılabilir)') . '">'
            . self::tabloIsaretlemesi($t) . '</div>';
        if ($t['not'] !== '') {
            $h .= '<p class="tutar-tablosu-not">' . e($t['not']) . '</p>';
        }
        if (isset($t['baglanti'])) {
            [$yol, $once, $metin] = $t['baglanti'];
            $h .= '<p>' . e($once) . '<a href="' . e(path($yol)) . '">' . e($metin) . '</a>.</p>';
        }
        return $h . '</section>';
    }

    /**
     * bolumHtml'in kısa süreli önbellekli hâli (araç sayfası her istekte netten brüteyi 60 kez ikili aramayla çözmesin). Anahtar hesap
     * gününü içerir: dönem değişince tablo o gün yenilenir; panelden ya da otomatik güncellemeyle değişen parametre en geç süre sonunda
     * (otomatik güncelleme tüm önbelleği temizlediği için çoğunlukla hemen) yansır. Üretilemeyen tablo sayfayı bozmaz: boş + günlük.
     */
    public static function bolumOnbellekli(string $ad): string
    {
        try {
            $anahtar = 'tutar_tablosu_' . $ad . '_' . self::referansGunu()->format('Ymd') . '_' . Tax::period();
            return (string) Cache::remember($anahtar, self::ONBELLEK_SN, static fn (): string => self::bolumHtml($ad));
        } catch (\Throwable $e) {
            Logger::error('Tutar tablosu üretilemedi', ['tablo' => $ad, 'hata' => $e->getMessage()]);
            return '';
        }
    }

    /** Önbellek süresi (sn). */
    public const ONBELLEK_SN = 600;

    private static function tabloIsaretlemesi(array $t): string
    {
        $h = '<table class="tbl tbl-tutar"><caption>' . e($t['caption']) . '</caption><thead><tr>';
        foreach ($t['sutunlar'] as $i => $s) {
            $h .= '<th scope="col"' . ($i > 0 ? ' class="r"' : '') . '>' . e($s) . '</th>';
        }
        $h .= '</tr></thead><tbody>';
        foreach ($t['satirlar'] as $r) {
            $h .= '<tr id="' . e($r['id']) . '"><th scope="row">' . e($r['hucreler'][0]) . '</th>';
            $bos = count(array_filter(array_slice($r['hucreler'], 1), static fn ($v) => $v !== null)) === 0;
            if ($bos) {
                // Tutarı henüz açıklanmamış dönem: tek hücrede durum etiketi (boş hücre dizisi okuyucuyu yanıltmasın).
                $h .= '<td colspan="' . (count($t['sutunlar']) - 1) . '"><span class="badge badge-warn">Bekleniyor</span></td>';
            } else {
                foreach (array_slice($r['hucreler'], 1) as $v) {
                    $h .= '<td class="r">' . e((string) $v) . '</td>';
                }
            }
            $h .= '</tr>';
        }
        return $h . '</tbody></table>';
    }
}
