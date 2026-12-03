<?php
declare(strict_types=1);

namespace App\Tools\Esnafmuaf;

use App\Core\Num;

/**
 * Esnaf muaflığı (GVK md. 9), basit usul (GVK md. 46–48, 51) ve 10380 sayılı Cumhurbaşkanı Kararı (10679 s. CBK ile değişik) kontrolü.
 * Saf fonksiyon: kontrol($girdi, $parametreler, $yil). Görünüm betiği (assets/js/tools/esnafmuaf.js) aynı karar ağacını birebir uygular.
 *
 * Sonuç kodları: muaf (esnaf muaflığı) · basit (basit usul) · gecis (bu yıl mevcut usul, izleyen yıl gerçek usul) · gercek (gerçek usul).
 */
final class Calculator
{
    public const FAALIYETLER = [
        'ev' => 'Evde el emeğiyle ürettiğim ürünleri (örgü, dikiş, nakış, tarhana, mantı vb.) satıyorum',
        'evnet' => 'Evde ürettiğim malları internet ve benzeri elektronik ortamlarda satıyorum',
        'gezici' => 'İşyeri açmadan gezici olarak perakende satış ya da küçük sanat işi (ayakkabı tamiri, bileycilik vb.) yapıyorum',
        'hurda' => 'İşyeri açmadan kapı kapı dolaşarak hurda topluyor ve satıyorum',
        'el' => 'Geleneksel el sanatlarında (bakır işlemeciliği, çini, keçecilik, yorgancılık vb.) kendi ürettiğim ürünleri satıyorum',
        'isyeri' => 'Sabit bir işyerinde ticaret, imalat veya hizmet faaliyeti yürütüyorum',
    ];

    /** 10380 s. CBK md. 1 (a)–(f) faaliyet grupları + listede olmayanlar. */
    public const GRUPLAR = [
        'alimsatim' => 'Emtia alım-satımı (bakkal, büfe, tuhafiye, manav vb.)',
        'imalat' => 'Emtia imalatı (fırın, mobilya, kuru temizleme dışı imalat vb.)',
        'insaat' => 'İnşaatla ilgili işler (boya, sıva, tesisat, tadilat vb.)',
        'oto' => 'Motorlu taşıtların bakım ve onarımı',
        'lokanta' => 'Lokanta ve benzeri hizmet işletmeleri (lokanta, kafe, pideci vb.)',
        'eglence' => 'Eğlence ve istirahat yerlerinin işletilmesi',
        'yolcu' => 'Şehir içi yolcu taşımacılığı (taksi, dolmuş, servis)',
        'hizmet' => 'Listede olmayan hizmet ve sanat işleri (berber, kuaför, terzi, ayakkabı tamiri vb.)',
    ];
    private const CBK_GRUPLARI = ['alimsatim', 'imalat', 'insaat', 'oto', 'lokanta', 'eglence', 'yolcu'];

    public const SONUCLAR = [
        'muaf' => 'Esnaf muaflığı kapsamındasınız',
        'basit' => 'Basit usulde vergilendirilirsiniz',
        'gecis' => 'Bu yıl basit usul, izleyen yıldan itibaren gerçek usul',
        'gercek' => 'Gerçek usulde vergilendirilirsiniz',
    ];

    /** meta.php 'settings' varsayılanları (2026; 332 Seri No.lu GVGT). Canlıda Tax::get('esnafmuaf_…') ile okunur. */
    public const VARSAYILAN = [
        'kira_bsb' => 99000.0,
        'kira_diger' => 60000.0,
        'alim' => 1200000.0,
        'satis' => 1900000.0,
        'hizmet' => 600000.0,
        'birlikte' => 1200000.0,
        'internet' => 1900000.0,
    ];

    /**
     * @param array $in faaliyet, gercek, bagli, isci, motor, pazar, inet, hasilat, makine, ayri, motorlu, istisnamal, atik,
     *                  bsb ('evet'|'hayir'), nufus ('buyuk'|'kucuk'), mahalle, grup, kira, alim, satis, hizmet, md51, bilfiil_degil, pazarci
     *                  (bayraklar bool, tutarlar ?float — boş = null)
     * @param array $p VARSAYILAN anahtarları + 'asgari' (brüt asgari ücret, aylık) + 'stopaj' (gider pusulası oranları, %)
     * @throws \InvalidArgumentException
     */
    public static function kontrol(array $in, array $p, int $yil): array
    {
        $f = (string) ($in['faaliyet'] ?? '');
        if (!isset(self::FAALIYETLER[$f])) {
            throw new \InvalidArgumentException('Faaliyetinizi seçin.');
        }
        foreach (['inet', 'hasilat', 'kira', 'alim', 'satis', 'hizmet'] as $k) {
            $v = $in[$k] ?? null;
            if ($v !== null && (!is_finite((float) $v) || $v < 0 || $v > 1e12)) {
                throw new \InvalidArgumentException(self::ALAN_ADLARI[$k] . ' için 0 veya daha büyük bir tutar girin (ör. 250.000).');
            }
        }
        $b = static fn (string $k): bool => !empty($in[$k]);
        if ($b('gercek')) {
            return self::sonuc('gercek', $p, $yil, ['Başka bir ticari, zirai veya mesleki faaliyetiniz nedeniyle gerçek usulde gelir vergisi mükellefi olduğunuz için esnaf muaflığından ve basit usulden yararlanamazsınız (GVK md. 9 üçüncü fıkra ve md. 47/3).'], 'GVK md. 9, 47');
        }
        $red = [];
        if ($b('bagli') && $f !== 'isyeri') {
            $red[] = 'İşi gelir veya kurumlar vergisi mükelleflerine bağlılık arz edecek şekilde yapanlar esnaf muaflığından yararlanamaz (GVK md. 9 üçüncü fıkra).';
        }
        $asgariYillik = Num::round2($p['asgari'] * 12);
        switch ($f) {
            case 'ev':
                if ($b('isci')) {
                    $red[] = 'GVK md. 9/6 muaflığı dışarıdan işçi almamak şartına bağlıdır.';
                }
                if ($b('motor')) {
                    $red[] = 'GVK md. 9/6 muaflığında evlerde kullanılan dikiş, nakış, mutfak robotu, ütü ve benzeri aletler dışında muharrik kuvvet kullanılamaz.';
                }
                if ($b('pazar')) {
                    $red[] = 'Ürünlerin pazar takibi suretiyle satılması GVK md. 9/6 muaflığına engeldir (kermes, festival, panayır ve kamu kurumlarınca geçici belirlenen yerler hariç).';
                }
                if ($red) {
                    return self::basit($in, $p, $yil, $red, false);
                }
                $inet = (float) ($in['inet'] ?? 0);
                if ($inet > $asgariYillik) {
                    $g = [
                        'İnternet satışınız (' . Num::tl($inet) . ' TL), ' . $yil . ' brüt asgari ücretin yıllık tutarını (' . Num::tl($asgariYillik) . ' TL) aştığı için GVK md. 9/6 muafiyeti kaybedilir; ' . ($yil + 1) . ' yılı başından itibaren gelir vergisi mükellefiyeti tesis edilir.',
                        self::not910($yil, (float) $p['internet']),
                    ];
                    $r = self::sonuc('muaf', $p, $yil, $g, 'GVK md. 9/6 ve 9/10; GİB Evlerde Üretilen Ürünlerin İnternet Üzerinden Satışında Esnaf Muaflığı Rehberi', 'ev');
                    $r['kod'] = 'gecis';
                    $r['baslik'] = 'Bu yıl muaf (GVK md. 9/6), ' . ($yil + 1) . ' başından gelir vergisi mükellefi';
                    $r['yukumlulukler'][] = 'GVK md. 9/6 ve 9/10 muafiyetlerinden aynı takvim yılında birlikte yararlanılamaz.';
                    return $r;
                }
                $g = ['Evde, dışarıdan işçi almadan ve muharrik kuvvet kullanmadan ürettiğiniz ürünleri işyeri açmadan satıyorsunuz (GVK md. 9/6).'];
                if ($inet > 0) {
                    $g[] = 'İnternet satışınız ' . Num::tl($inet) . ' TL; sınır ' . $yil . ' için brüt asgari ücretin yıllık tutarı olan ' . Num::tl($asgariYillik) . ' TL.';
                }
                return self::sonuc('muaf', $p, $yil, $g, 'GVK md. 9/6', 'ev');
            case 'evnet':
                if ($b('makine')) {
                    $red[] = 'GVK md. 9/10 muaflığı sanayi tipi veya seri üretim yapabilen makine ve alet kullanılmamasına bağlıdır.';
                }
                if ($b('ayri')) {
                    $red[] = 'GVK md. 9/10 muaflığı ayrı bir işyeri açılmamasına bağlıdır; üretim oturulan evde yapılmalıdır.';
                }
                if ($red) {
                    return self::basit($in, $p, $yil, $red, false);
                }
                if (($in['hasilat'] ?? null) === null) {
                    throw new \InvalidArgumentException('Bu yılki internet satış hasılatınızı girin (henüz yoksa 0 yazın).');
                }
                return self::evnet($in, $p, $yil, []);
            case 'gezici':
                if ($b('motorlu')) {
                    $red[] = 'Gezici perakende ticarette muaflık motorlu nakil vasıtası kullanmamak şartına bağlıdır (GVK md. 9/1).';
                }
                if ($b('istisnamal')) {
                    $red[] = 'Giyim eşyası, zati ve süs eşyası, değeri yüksek ev eşyası satanlar ile pazar takibiyle gıda, bakkaliye ve temizlik maddesi satanlar GVK md. 9/1 muaflığından yararlanamaz.';
                }
                if ($red) {
                    return self::basit(['kira' => 0.0] + $in, $p, $yil, $red, true);
                }
                return self::sonuc('muaf', $p, $yil, ['İşyeri açmadan ve motorlu taşıt kullanmadan gezici olarak çalışıyorsunuz (GVK md. 9/1 ve 9/2).'], 'GVK md. 9/1–2', 'gezici');
            case 'hurda':
                if ($b('atik')) {
                    $red[] = 'Ticari işletmelere ait atıkları mutat olarak veya belli aralıklarla satın alanlar GVK md. 9/7 muaflığından yararlanamaz.';
                }
                if ($red) {
                    return self::basit(['kira' => 0.0] + $in, $p, $yil, $red, true);
                }
                return self::sonuc('muaf', $p, $yil, ['İşyeri açmadan kapı kapı dolaşarak hurda topluyor ve satıyorsunuz (GVK md. 9/7).'], 'GVK md. 9/7', 'hurda');
            case 'el':
                if (!in_array($in['bsb'] ?? '', ['evet', 'hayir'], true)) {
                    throw new \InvalidArgumentException(self::HATA_BSB);
                }
                $limit = self::kiraSiniri($in, $p);
                if ($b('bilfiil_degil')) {
                    $red[] = 'GVK md. 9/8 muaflığı md. 47\'deki şartlara bağlıdır; kendi işinizde bilfiil çalışmanız gerekir.';
                }
                if ((float) ($in['kira'] ?? 0) > $limit) {
                    $red[] = 'GVK md. 9/8 muaflığı md. 47\'deki şartlara bağlıdır; yıllık kira bedeliniz (' . Num::tl((float) $in['kira']) . ' TL) sınırı (' . Num::tl($limit) . ' TL) aşıyor.';
                }
                if ($red) {
                    return self::basit($in, $p, $yil, $red, false);
                }
                return self::sonuc('muaf', $p, $yil, ['Geleneksel, kültürel ve sanatsal değeri olan bir meslek kolunda kendi ürettiğiniz ürünleri satıyorsunuz ve GVK md. 47\'deki genel şartları taşıyorsunuz (GVK md. 9/8).'], 'GVK md. 9/8, 47', 'el');
            default:
                return self::basit($in, $p, $yil, $red, $b('pazarci'));
        }
    }

    /** GVK md. 9/6 sınırı aşılınca izleyen yıl için 9/10 seçeneği (GİB rehberi). JS aynı metni basar. */
    public static function not910(int $yil, float $sinir): string
    {
        return ($yil + 1) . ' yılı Ocak ayı sonuna kadar GVK md. 9/10 şartlarını (yalnız internetten satış, Esnaf Vergi Muafiyeti Belgesi, banka ticari hesabı, ' . Num::tl($sinir) . ' TL hasılat sınırı) sağlarsanız ' . ($yil + 1) . ' yılında 9/10 kapsamında muaf olabilirsiniz; aksi hâlde basit veya gerçek usulde vergilendirilirsiniz.';
    }

    public const OZEL_HAD_NOTU = 'Milli piyango bileti, akaryakıt, şeker, çay, sigara ve alkollü içki gibi kâr haddi düşük mallarda GVK md. 48\'deki hadler yerine Gelir Vergisi Genel Tebliği ile belirlenen özel (daha yüksek) alım-satım hadleri uygulanır; bu mallarla çalışıyorsanız özel hadleri ayrıca kontrol edin.';

    public const HATA_BSB = 'İşyerinizin büyükşehir belediyesi olan bir ilde olup olmadığını seçin.';

    /** Hata metninden ilgili form alanı (görünümde aria-invalid; betikteki alanBul ile aynı). */
    public static function hataAlani(string $m): ?string
    {
        foreach (self::ALAN_ADLARI as $k => $ad) {
            if (str_starts_with($m, $ad . ' için')) {
                return $k;
            }
        }
        return match (true) {
            $m === 'Faaliyetinizi seçin.' => 'faaliyet',
            str_starts_with($m, 'Bu yılki internet satış') => 'hasilat',
            str_starts_with($m, 'Basit usul kontrolü için faaliyet grubunuzu') => 'grup',
            $m === self::HATA_BSB => 'bsb',
            str_starts_with($m, 'İlçenizin nüfusunun') => 'nufus',
            str_starts_with($m, 'Basit usul hadleri için') => 'alim',
            default => null,
        };
    }

    public const ALAN_ADLARI = [
        'inet' => 'Yıllık internet satış tutarı',
        'hasilat' => 'Yıllık internet satış hasılatı',
        'kira' => 'Yıllık kira bedeli',
        'alim' => 'Yıllık mal alımları',
        'satis' => 'Yıllık satışlar',
        'hizmet' => 'Yıllık hizmet hasılatı',
    ];

    /** İşyerinin bulunduğu yere göre GVK md. 47/2 kira sınırı. */
    public static function kiraSiniri(array $in, array $p): float
    {
        return ($in['bsb'] ?? '') === 'evet' ? (float) $p['kira_bsb'] : (float) $p['kira_diger'];
    }

    /** GVK md. 9/10: evde üretilen malların internetten satışı. */
    private static function evnet(array $in, array $p, int $yil, array $g): array
    {
        $h = (float) ($in['hasilat'] ?? 0);
        $oran = !empty($in['isci']) ? 2 : 4;
        if ($h > $p['internet']) {
            $g[] = 'Bu yılki hasılatınız (' . Num::tl($h) . ' TL) GVK md. 9/10\'daki ' . Num::tl((float) $p['internet']) . ' TL sınırını aşıyor. ' . ($yil + 1) . ' yılı başından itibaren gerçek usulde vergilendirilirsiniz ve bu muafiyetten bir daha yararlanamazsınız.';
            $r = self::sonuc('gercek', $p, $yil, $g, 'GVK md. 9/10');
            $r['kod'] = 'gecis';
            $r['baslik'] = 'Bu yıl muaf, ' . ($yil + 1) . ' yılından itibaren gerçek usul';
            array_unshift($r['yukumlulukler'], 'Bu yıl içinde muafiyet şartları devam ettiği sürece banka %' . $oran . ' tevkifat yapar; ' . ($yil + 1) . ' başından itibaren aşağıdaki gerçek usul yükümlülükleri başlar.');
            return $r;
        }
        $g[] = 'Evde ürettiğiniz malları internetten satıyorsunuz; bu yılki hasılatınız (' . Num::tl($h) . ' TL) ' . Num::tl((float) $p['internet']) . ' TL sınırının altında (GVK md. 9/10).';
        $r = self::sonuc('muaf', $p, $yil, $g, 'GVK md. 9/10', 'evnet');
        array_splice($r['yukumlulukler'], 1, 0, ['Banka, ticari hesaba aktarılan tutarlardan %' . $oran . ' gelir vergisi tevkifatı yapar' . ($oran === 2 ? ' (bir veya daha fazla işçi çalıştırdığınız için indirimli oran; ilgili ayda bir işçinin en az on gün çalıştırılması gerekir)' : ' (işçi çalıştırılırsa oran %2)') . '; bu hasılattan ayrıca GVK md. 94 tevkifatı yapılmaz.']);
        return $r;
    }

    /** Basit usul şartları (GVK md. 47, 48, 51; 10380 s. CBK). */
    private static function basit(array $in, array $p, int $yil, array $red, bool $gezici): array
    {
        $g = $red;
        $b = static fn (string $k): bool => !empty($in[$k]);
        $grup = (string) ($in['grup'] ?? '');
        if (!isset(self::GRUPLAR[$grup])) {
            throw new \InvalidArgumentException('Basit usul kontrolü için faaliyet grubunuzu seçin.');
        }
        if (!in_array($in['bsb'] ?? '', ['evet', 'hayir'], true)) {
            throw new \InvalidArgumentException(self::HATA_BSB);
        }
        if ($b('md51')) {
            $g[] = 'Faaliyetiniz GVK md. 51\'de basit usulden yararlanamayacaklar arasında sayılıyor.';
            return self::sonuc('gercek', $p, $yil, $g, 'GVK md. 51');
        }
        if ($b('bilfiil_degil')) {
            $g[] = 'Basit usul için kendi işinizde bilfiil çalışmanız veya bulunmanız gerekir (GVK md. 47/1).';
            return self::sonuc('gercek', $p, $yil, $g, 'GVK md. 47/1');
        }
        $limit = self::kiraSiniri($in, $p);
        $kira = (float) ($in['kira'] ?? 0);
        if ($kira > $limit) {
            $g[] = 'Yıllık kira bedeli (işyeri sizinse emsal kira bedeli) ' . Num::tl($kira) . ' TL; ' . (($in['bsb'] ?? '') === 'evet' ? 'büyükşehir belediye sınırları içinde' : 'büyükşehir dışında') . ' sınır ' . Num::tl($limit) . ' TL (GVK md. 47/2).';
            return self::sonuc('gercek', $p, $yil, $g, 'GVK md. 47/2');
        }
        if (($in['bsb'] ?? '') === 'evet' && in_array($grup, self::CBK_GRUPLARI, true)) {
            if (!in_array($in['nufus'] ?? '', ['buyuk', 'kucuk'], true)) {
                throw new \InvalidArgumentException('İlçenizin nüfusunun 30.000\'i aşıp aşmadığını seçin.');
            }
            $gezMuaf = $gezici && $grup === 'alimsatim';
            $mahalle = $b('mahalle') && $grup !== 'yolcu';
            if (($in['nufus'] ?? '') === 'buyuk' && !$gezMuaf && !$mahalle) {
                $g[] = 'Büyükşehir belediyesi olan ilde, nüfusu 30.000\'i aşan bir ilçede "' . self::GRUPLAR[$grup] . '" faaliyetinde bulunanlar 1.1.2026\'dan itibaren basit usulden yararlanamaz (10380 sayılı Cumhurbaşkanı Kararı, 10679 sayılı Kararla değişik).';
                return self::sonuc('gercek', $p, $yil, $g, '10380 ve 10679 sayılı Cumhurbaşkanı Kararları, GVK md. 51/12');
            }
            if (($in['nufus'] ?? '') === 'buyuk' && $gezMuaf) {
                $g[] = 'Münhasıran işyeri açmadan gezici olarak veya pazar takibiyle yapılan perakende alım-satım 10380 sayılı Kararın kapsamı dışındadır.';
            } elseif (($in['nufus'] ?? '') === 'buyuk' && $mahalle) {
                $g[] = 'İşyeriniz mahalleye dönüşen ve nüfusu 2.000\'i geçmeyen eski köy veya beldede olduğundan 10380 sayılı Karar uygulanmaz (10679 sayılı Karar).';
            } else {
                $g[] = 'İlçe nüfusu 30.000\'i aşmadığı için 10380 sayılı Karar faaliyetinize uygulanmaz.';
            }
        }
        $alim = $in['alim'] ?? null;
        $satis = $in['satis'] ?? null;
        $hizmet = $in['hizmet'] ?? null;
        if ($alim === null && $satis === null && $hizmet === null) {
            throw new \InvalidArgumentException('Basit usul hadleri için bu yılki mal alımı, satış veya hizmet hasılatı tutarlarından en az birini girin (yoksa 0 yazın).');
        }
        $alim = (float) $alim;
        $satis = (float) $satis;
        $hizmet = (float) $hizmet;
        $ticari = $alim > 0 || $satis > 0;
        $asim = null;
        if ($ticari && $hizmet > 0) {
            if ($satis + $hizmet > $p['birlikte']) {
                $asim = 'Satış ve hizmet işlerini birlikte yapıyorsunuz; yıllık satış ile hizmet hasılatı toplamı ' . Num::tl($satis + $hizmet) . ' TL, sınır ' . Num::tl((float) $p['birlikte']) . ' TL (GVK md. 48/3).';
            }
        } elseif ($ticari) {
            if ($alim > $p['alim']) {
                $asim = 'Yıllık mal alımlarınız ' . Num::tl($alim) . ' TL, sınır ' . Num::tl((float) $p['alim']) . ' TL (GVK md. 48/1).';
            } elseif ($satis > $p['satis']) {
                $asim = 'Yıllık satışlarınız ' . Num::tl($satis) . ' TL, sınır ' . Num::tl((float) $p['satis']) . ' TL (GVK md. 48/1).';
            }
        } elseif ($hizmet > $p['hizmet']) {
            $asim = 'Yıllık hizmet hasılatınız ' . Num::tl($hizmet) . ' TL, sınır ' . Num::tl((float) $p['hizmet']) . ' TL (GVK md. 48/2).';
        }
        if ($ticari) {
            $g[] = self::OZEL_HAD_NOTU;
        }
        if ($asim !== null) {
            $g[] = $asim . ' Şartlardan birini takvim yılı içinde kaybedenler ertesi takvim yılı başından itibaren gerçek usulde vergilendirilir (GVK md. 46).';
            $r = self::sonuc('gercek', $p, $yil, $g, 'GVK md. 46, 48');
            $r['kod'] = 'gecis';
            $r['baslik'] = 'Bu yıl basit usul, ' . ($yil + 1) . ' yılından itibaren gerçek usul';
            array_unshift($r['yukumlulukler'], 'Bu yıl basit usul yükümlülükleri devam eder; ' . ($yil + 1) . ' başından itibaren aşağıdaki gerçek usul yükümlülükleri başlar.');
            return $r;
        }
        $g[] = 'Kendi işinizde çalışıyorsunuz, kira bedeliniz ' . Num::tl($kira) . ' TL ile ' . Num::tl($limit) . ' TL sınırının altında ve iş hacminiz GVK md. 48 hadlerini aşmıyor.';
        return self::sonuc('basit', $p, $yil, $g, 'GVK md. 46–48');
    }

    private static function sonuc(string $kod, array $p, int $yil, array $gerekceler, string $dayanak, string $bent = ''): array
    {
        $s = $p['stopaj'] ?? [];
        $yuk = match ($kod) {
            'muaf' => match ($bent) {
                'evnet' => [
                    'Muafiyetten yararlanmak için vergi dairesinden Esnaf Vergi Muafiyeti Belgesi almanız, Türkiye\'de kurulu bir bankada ticari hesap açmanız ve tüm hasılatı yalnız bu hesap aracılığıyla tahsil etmeniz şarttır; satışlarınızın tamamı internet ve benzeri elektronik ortamlardan yapılmalıdır.',
                    'Defter tutmaz, yıllık beyanname vermezsiniz; fatura düzenleme zorunluluğunuz yoktur.',
                    'Hasılat şartı dışındaki şartlardan birinin ihlali tespit edilirse muafiyetten yararlanılamaz; tahakkuk ettirilmeyen vergiler vergi ziyaı cezası ve gecikme faiziyle istenir.',
                ],
                default => [
                    'Defter tutmaz, beyanname vermez ve fatura düzenlemezsiniz. Muaflığınızı belgelemek için vergi dairesinden Esnaf Vergi Muafiyeti Belgesi isteyebilirsiniz.',
                    'Mal ve hizmet sattığınız işletmeler sizin adınıza gider pusulası düzenler ve gelir vergisi kesintisi yapar: ' . self::stopajMetni($bent, $s) . ' Muaflık, GVK md. 94 uyarınca kesilen vergiyi kapsamaz.',
                    'Faaliyetinizle ilgili satın aldığınız mallara ve giderlere ait belgeleri saklamanız gerekir.',
                ],
            },
            'basit' => [
                'İşe başlamayı vergi dairesine bildirirsiniz; kazancınız GVK mükerrer md. 20/A uyarınca gelir vergisinden istisnadır.',
                'Defter tutmazsınız; alış, gider ve hasılat belgelerini ayrı dosyalarda saklarsınız. Belgeleriniz bağlı olduğunuz meslek odasının bürolarında kayda alınır (GVK md. 46).',
                'Kazancın tespiti ve defter tutma dışındaki bildirme, belge düzenleme, muhafaza ve ibraz ödevlerinde ikinci sınıf tüccar hükümlerine tabisiniz (GVK md. 46).',
                'Şartlardan birini yıl içinde kaybederseniz izleyen yıl başından itibaren gerçek usule geçersiniz.',
            ],
            default => [
                'Ticari kazancınız gerçek usulde tespit edilir: işletme hesabı esasına göre (sınıf hadlerini aşarsanız bilanço esasına göre) defter tutar, yıllık gelir vergisi beyannamesi verirsiniz.',
                'Üç aylık dönemler için geçici vergi beyannamesi ve KDV beyannamesi verir, işçi çalıştırıyor ya da stopajlı ödeme yapıyorsanız muhtasar ve prim hizmet beyannamesi verirsiniz.',
                'Satışlarınızı fatura, e-Arşiv fatura veya ödeme kaydedici cihaz fişiyle belgelersiniz; e-Belge zorunluluklarını ayrıca kontrol edin.',
            ],
        };
        return [
            'kod' => $kod,
            'baslik' => self::SONUCLAR[$kod],
            'gerekceler' => $gerekceler,
            'yukumlulukler' => $yuk,
            'dayanak' => $dayanak,
        ];
    }

    private static function stopajMetni(string $bent, array $s): string
    {
        $o = static fn (string $k, int $d): string => '%' . (string) ($s[$k] ?? $d);
        return match ($bent) {
            'ev' => 'evde üretilen ürünlerde ' . $o('esnaf_9_6', 2) . '.',
            'hurda' => 'hurda alımlarında ' . $o('esnaf_hurda', 2) . '.',
            default => 'mal alımlarında ' . $o('esnaf_mal', 5) . ', hizmet alımlarında ' . $o('esnaf_hizmet', 10) . '.',
        };
    }
}
