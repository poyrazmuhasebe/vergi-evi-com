<?php
declare(strict_types=1);

namespace App\Tools\Smmmucret;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * SMMM aylık asgari defter tutma ücreti (2026 Serbest Muhasebecilik / SMMM / YMM Asgari Ücret Tarifesi, RG 17.12.2025/33110).
 *
 *   taban   = tarife (Ek-1-A Tablo I; basit usul Ek-1-B Tablo II-4) [il grubu][işçi sayısı]   — aylık, KDV dahil (Ek-1-C Not 2)
 *   ilave % = Σ seçilen ilaveler (Not 3.2, 3.3, 3.5, 3.7, 3.8) + şube (Not 3.1: her şube %20, en fazla %60) + nüfus artırımı (Not 3.6)
 *   ara     = taban × (1 + ilave % / 100)
 *   asgari  = ara × Π indirim katsayıları (Not 4.2 gayrifaal ×0,40; 4.3 ilçe ×0,75; 4.4 ilk iki yıl ×0,50; 4.5 engelli ×0,75)
 *   KDV hariç (SMM brüt) = asgari / (1 + KDV / 100); KDV = asgari − brüt; stopaj = brüt × stopaj % (müşteri tevkifat yapıyorsa)
 * İlavelerin toplanarak tarife ücretine uygulanması ve indirimlerin sırayla çarpılması tarifede açıkça düzenlenmemiştir;
 * araç bu yorumu kullanır (içerikte belirtilir). Aynı formül assets/js/tools/smmmucret.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/smmmucret/formul.json; il ve
 * satır tabloları tanımda, tarife ücreti koddan girdi); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 * İlave/indirim döküm satırlarının metinleri kodda, oranlar ve tutarlar formülden.
 */
final class Calculator
{
    /** Tablo I satırları: anahtar => [etiket, optgroup, nüfus artırımı uygulanır mı (Not 3.6: 1. Kısım A-B, 3. Kısım A-B-C)] */
    public const SATIRLAR = [
        'isletme_ticari' => ['Taşımacılık, hizmet, alım-satım', 'İşletme defteri', true],
        'isletme_imalat' => ['İmalat-inşaat', 'İşletme defteri', true],
        'isletme_zirai' => ['Zirai kazançlar', 'İşletme defteri', false],
        'isletme_apartman' => ['Apartman ve site yönetimi', 'İşletme defteri', false],
        'isletme_dernek' => ['Dernek ve vakıflar', 'İşletme defteri', false],
        'serbest_meslek' => ['Serbest meslek kazanç defteri', 'Serbest meslek', false],
        'bilanco_sahis_hizmet' => ['Şahıs, adi ortaklık, kollektif, adi komandit — hizmet', 'Bilanço esası', true],
        'bilanco_sahis_alimsatim' => ['Şahıs, adi ortaklık, kollektif, adi komandit — alım-satım', 'Bilanço esası', true],
        'bilanco_sahis_imalat' => ['Şahıs, adi ortaklık, kollektif, adi komandit — imalat-inşaat', 'Bilanço esası', true],
        'bilanco_ltd_hizmet' => ['Limited ve hisseli komandit şirket — hizmet', 'Bilanço esası', true],
        'bilanco_ltd_alimsatim' => ['Limited ve hisseli komandit şirket — alım-satım', 'Bilanço esası', true],
        'bilanco_ltd_imalat' => ['Limited ve hisseli komandit şirket — imalat-inşaat', 'Bilanço esası', true],
        'bilanco_as_hizmet' => ['Anonim şirket — hizmet', 'Bilanço esası', true],
        'bilanco_as_alimsatim' => ['Anonim şirket — alım-satım', 'Bilanço esası', true],
        'bilanco_as_imalat' => ['Anonim şirket — imalat-inşaat', 'Bilanço esası', true],
        'koop_koy' => ['Kooperatif — köy kalkınma ve orman', 'Bilanço esası', false],
        'koop_esnaf' => ['Kooperatif — esnaf kefalet', 'Bilanço esası', false],
        'koop_turizm' => ['Kooperatif — turizm-tüketim', 'Bilanço esası', false],
        'koop_tasima' => ['Kooperatif — taşımacılık', 'Bilanço esası', false],
        'koop_ihale' => ['Kooperatif — üretim-satış ve yapı (ihale usulü)', 'Bilanço esası', false],
        'koop_emanet' => ['Kooperatif — yapı (emanet usulü)', 'Bilanço esası', false],
        'dernek_merkez' => ['Dernek ve vakıf (bilanço) — merkez', 'Bilanço esası', false],
        'dernek_sube' => ['Dernek ve vakıf (bilanço) — şube', 'Bilanço esası', false],
        'basit_iscisiz' => ['Basit usul (defter-beyan sistemi) — işçisiz', 'Basit usul', false],
        'basit_iscili' => ['Basit usul (defter-beyan sistemi) — işçili', 'Basit usul', false],
    ];
    public const ISCI = ['İşçisiz', '1–3 işçi', '4–9 işçi', '10–49 işçi', '50 ve daha fazla işçi'];
    /** Ek-1-C Not 3 ilaveleri: anahtar => [oran %, etiket] */
    public const ILAVELER = [
        'coklukdv' => [10, 'Çoklu KDV oranı uygulanıyor (Not 3.2)'],
        'isyeri' => [25, 'Hizmet müşterinin işyerinde veriliyor (Not 3.3)'],
        'disticaret' => [10, 'Dış ticaret işlemi var (Not 3.5)'],
        'enflasyon' => [25, 'Enflasyon düzeltmesi yapılıyor (Not 3.7)'],
        'teknokent' => [10, 'Teknoloji geliştirme bölgesinde (Not 3.8)'],
    ];
    public const SUBE_ORANI = 20;
    public const SUBE_TAVAN = 60;
    public const AZAMI_SUBE = 99;
    /** Not 3.6 — 1. grup illerde merkez nüfusuna göre artırım (yalnız 1. Kısım A-B ve 3. Kısım A-B-C) */
    public const NUFUS = [0 => 'Uygulanmaz', 5 => '%5 — merkez nüfusu 1 milyondan fazla', 10 => '%10 — 2 milyondan fazla', 20 => '%20 — 3 milyondan fazla', 35 => '%35 — 5 milyondan fazla'];
    /** Ek-1-C Not 4 indirimleri: anahtar => [ücretle çarpılan katsayı, etiket] */
    public const INDIRIMLER = [
        'gayrifaal' => [0.40, 'Gayrifaal işletme — tarifenin %40\'ı (Not 4.2)'],
        'ilce' => [0.75, 'Nüfusu 50.000\'in altındaki ilçe — %25 eksik (Not 4.3)'],
        'ilkiki' => [0.50, '2026\'da ilk kez gerçek usulde defter tutacak / 10380 sayılı CBK ile gerçek usule alınan, ilk iki yıl — %50 indirim (Not 4.4)'],
        'engelli' => [0.75, 'Müşteri engelli, ilk iki yıl — %25 indirim (Not 4.5)'],
        'yolcu' => [0.75, 'Şehir içi yolcu taşımacılığı, hasılat esaslı kazanç, bilanço usulü — %25 indirim (Not 4.6)'],
    ];
    /** Basit usul (defter-beyan) satırlarında seçilemeyen kalemler: enflasyon düzeltmesi (3.7) ve gerçek usule geçiş indirimi (4.4). */
    public const BASITTE_YOK = ['enflasyon', 'ilkiki'];
    /** Not 3.4: 50 üyeyi aşan kooperatiflerde her ilave 50 üye (kesir tama) için %10 */
    public const KOOP_TABAN_UYE = 50;
    public const KOOP_ORAN = 10;
    public const AZAMI_UYE = 1000000;

    /**
     * İlave oranlarıyla birlikte ilaveler (anahtar => [oran %, etiket]): oranlar Yıllık Parametreler → smmm_ilave_oranlari
     * (JSON [[anahtar, %], …]; formüldeki param.smmm_ilave_oranlari ile aynı); eksik/bozuk satırda ILAVELER'deki varsayılan.
     * @return array<string, array{0: float, 1: string}>
     */
    public static function ilaveler(): array
    {
        $out = [];
        foreach (self::ILAVELER as $k => [$o, $l]) {
            $out[$k] = [(float) $o, $l];
        }
        $t = json_decode(Tax::get('smmm_ilave_oranlari'), true);
        foreach (is_array($t) ? $t : [] as $r) {
            if (is_array($r) && isset($r[0], $r[1], $out[$r[0]]) && (is_int($r[1]) || is_float($r[1]))) {
                $out[$r[0]][0] = (float) $r[1];
            }
        }
        return $out;
    }

    /** @return array{subeOrani: float, subeTavan: float, koopTabanUye: float, koopOran: float} Not 3.1 ve 3.4 (Yıllık Parametreler; formülle aynı) */
    public static function oranlar(): array
    {
        return [
            'subeOrani' => Tax::sayiParam('smmm_sube_ilave_orani', self::SUBE_ORANI),
            'subeTavan' => Tax::sayiParam('smmm_sube_ilave_tavani', self::SUBE_TAVAN),
            'koopTabanUye' => Tax::sayiParam('smmm_koop_uye_basamagi', self::KOOP_TABAN_UYE),
            'koopOran' => Tax::sayiParam('smmm_koop_ilave_orani', self::KOOP_ORAN),
        ];
    }

    /** Şube ilavesi açıklaması (oranlar parametreden). */
    public static function subeEtiketi(int $sube): string
    {
        $o = self::oranlar();
        return $sube . ' şube — her biri %' . Num::format($o['subeOrani']) . ', en fazla %' . Num::format($o['subeTavan']) . ' (Not 3.1)';
    }

    /** Kooperatif üye ilavesi açıklaması (oranlar parametreden). */
    public static function koopEtiketi(int $uye): string
    {
        $o = self::oranlar();
        return $uye . ' üye — ' . Num::format($o['koopTabanUye']) . ' üyeyi aşan her ' . Num::format($o['koopTabanUye']) . ' üye için %' . Num::format($o['koopOran']) . ' (Not 3.4)';
    }

    /** Not 3.4 ilave oranı: max(0, ceil((üye − 50) / 50)) × 10 (50 ve 10 Yıllık Parametreler'den) */
    public static function koopIlave(int $uye): float
    {
        $o = self::oranlar();
        return max(0.0, ceil(($uye - $o['koopTabanUye']) / $o['koopTabanUye'])) * $o['koopOran'];
    }

    /** Not 4.6 yalnız bilanço esası satırlarında */
    public static function bilanco(string $satir): bool
    {
        return (self::SATIRLAR[$satir][1] ?? '') === 'Bilanço esası';
    }
    /** Ek-1 Not 9 il grupları (RG 17.12.2025/33110) */
    public const IL_GRUPLARI = [
        1 => ['Adana', 'Ankara', 'Antalya', 'Balıkesir', 'Bursa', 'Denizli', 'Eskişehir', 'Gaziantep', 'Mersin', 'İstanbul', 'İzmir', 'Kayseri', 'Kocaeli', 'Konya', 'Muğla', 'Sakarya', 'Samsun', 'Tekirdağ'],
        2 => ['Aydın', 'Bolu', 'Çanakkale', 'Diyarbakır', 'Edirne', 'Hatay', 'Kahramanmaraş', 'Kırklareli', 'Kütahya', 'Malatya', 'Manisa', 'Trabzon', 'Zonguldak', 'Kırıkkale', 'Bartın', 'Karabük', 'Yalova', 'Düzce', 'Osmaniye', 'Çorum', 'Şanlıurfa'],
        3 => ['Adıyaman', 'Afyonkarahisar', 'Ağrı', 'Amasya', 'Artvin', 'Batman', 'Bilecik', 'Burdur', 'Çankırı', 'Elazığ', 'Erzincan', 'Erzurum', 'Giresun', 'Isparta', 'Nevşehir', 'Van', 'Kars', 'Kastamonu', 'Kırşehir', 'Kilis', 'Niğde', 'Ordu', 'Rize', 'Sinop', 'Sivas', 'Tokat', 'Uşak', 'Yozgat', 'Aksaray', 'Karaman'],
        4 => ['Ardahan', 'Iğdır', 'Bingöl', 'Bitlis', 'Gümüşhane', 'Hakkari', 'Mardin', 'Muş', 'Siirt', 'Tunceli', 'Bayburt', 'Şırnak'],
    ];

    /** @return array<string, int> il => grup (Türkçe alfabetik) */
    public static function iller(): array
    {
        $out = [];
        foreach (self::IL_GRUPLARI as $g => $list) {
            foreach ($list as $il) {
                $out[$il] = $g;
            }
        }
        $abc = 'aâbcçdefgğhıiîjklmnoöprsştuüvyz';
        $key = static function (string $s) use ($abc): array {
            $s = mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $s));
            return array_map(static fn (string $c): int => (int) mb_strpos($abc, $c), mb_str_split($s));
        };
        uksort($out, static function (string $a, string $b) use ($key): int {
            [$x, $y] = [$key($a), $key($b)];
            for ($i = 0, $n = min(count($x), count($y)); $i < $n; $i++) {
                if ($x[$i] !== $y[$i]) {
                    return $x[$i] <=> $y[$i];
                }
            }
            return count($x) <=> count($y);
        });
        return $out;
    }

    /** Tarife parametresi (dönemli): satır => değerler. Geçersizse kod varsayılanı. */
    public static function tarife(): array
    {
        $def = require __DIR__ . '/tarife.php';
        $t = json_decode(Tax::get('smmmucret_tarife', $def), true);
        return is_array($t) && isset($t['isletme_ticari'], $t['basit_iscili']) ? $t : json_decode($def, true);
    }

    public static function kdvOrani(): float
    {
        $k = Tax::float('kdv_genel');
        return is_finite($k) && $k >= 0 && $k < 100 ? $k : (float) Tax::DEFAULTS['kdv_genel'];
    }

    public static function stopajOrani(): float
    {
        $s = Tax::float('stopaj_smm');
        return is_finite($s) && $s >= 0 && $s < 100 ? $s : (float) Tax::DEFAULTS['stopaj_smm'];
    }

    /**
     * @param string[] $ilaveler ILAVELER anahtarları
     * @param string[] $indirimler INDIRIMLER anahtarları
     * @param array<string, mixed>|null $tarife null = parametreden
     * @return array<string, mixed>
     * @throws \InvalidArgumentException
     */
    public static function hesap(string $il, string $satir, int $isci, int $sube = 0, int $nufus = 0, array $ilaveler = [], array $indirimler = [],
        bool $stopaj = true, ?array $tarife = null, ?float $kdv = null, ?float $stopajOrani = null, int $uye = 0): array
    {
        $f = self::formul($il, $satir, $isci, $sube, $nufus, $ilaveler, $indirimler, $stopaj, $tarife, $kdv, $stopajOrani, $uye);
        if ($f !== null) {
            return $f;
        }
        $iller = self::iller();
        if (!isset($iller[$il])) {
            throw new \InvalidArgumentException('İşletmenin bulunduğu ili seçin.');
        }
        if (!isset(self::SATIRLAR[$satir])) {
            throw new \InvalidArgumentException('Mükellef türünü seçin.');
        }
        $basit = str_starts_with($satir, 'basit_');
        if (!$basit && ($isci < 0 || $isci > 4)) {
            throw new \InvalidArgumentException('İşçi sayısı aralığını seçin.');
        }
        if ($sube < 0 || $sube > self::AZAMI_SUBE) {
            throw new \InvalidArgumentException('Şube sayısını 0 ile ' . self::AZAMI_SUBE . ' arasında tam sayı olarak girin.');
        }
        if (!array_key_exists($nufus, self::NUFUS)) {
            throw new \InvalidArgumentException('Nüfus artırımı %0, %5, %10, %20 veya %35 olmalıdır.');
        }
        foreach ($ilaveler as $x) {
            if (!isset(self::ILAVELER[$x])) {
                throw new \InvalidArgumentException('Geçersiz ilave seçimi.');
            }
        }
        foreach ($indirimler as $x) {
            if (!isset(self::INDIRIMLER[$x])) {
                throw new \InvalidArgumentException('Geçersiz indirim seçimi.');
            }
        }
        if ($basit && array_intersect(self::BASITTE_YOK, [...$ilaveler, ...$indirimler])) {
            throw new \InvalidArgumentException('Basit usulde enflasyon düzeltmesi ilavesi (Not 3.7) ve gerçek usule geçiş indirimi (Not 4.4) uygulanmaz.');
        }
        if (in_array('yolcu', $indirimler, true) && !self::bilanco($satir)) {
            throw new \InvalidArgumentException('Şehir içi yolcu taşımacılığı indirimi (Not 4.6) yalnızca bilanço esasındaki satırlarda uygulanır.');
        }
        $koop = str_starts_with($satir, 'koop_');
        if ($koop && ($uye < 0 || $uye > self::AZAMI_UYE)) {
            throw new \InvalidArgumentException('Üye sayısını 0 ile 1.000.000 arasında tam sayı olarak girin.');
        }
        $tarife ??= self::tarife();
        $kdv ??= self::kdvOrani();
        $stopajOrani ??= self::stopajOrani();
        $grup = $iller[$il];
        $taban = $basit ? $tarife[$satir][$grup - 1] ?? null : $tarife[$satir][$grup - 1][$isci] ?? null;
        if (!is_int($taban) && !is_float($taban)) {
            throw new \InvalidArgumentException('Seçilen hizmet ve il grubu için tarifede tutar yok; ücret hesaplanamadı. Bu eksiği Hata bildirin bağlantısından iletin.'); // tarife ayarında satır/il grubu yok
        }
        $taban = (float) $taban;
        $satirlar = [];
        $ilaveOran = 0.0;
        foreach (self::ilaveler() as $k => [$o, $l]) {
            if (in_array($k, $ilaveler, true)) {
                $ilaveOran += $o;
                $satirlar[] = [$l, $o, Num::round2($taban * $o / 100)];
            }
        }
        if ($sube > 0) {
            $so = self::oranlar();
            $o = (float) min($sube * $so['subeOrani'], $so['subeTavan']);
            $ilaveOran += $o;
            $satirlar[] = [self::subeEtiketi($sube), $o, Num::round2($taban * $o / 100)];
        }
        $koopOran = $koop ? self::koopIlave($uye) : 0.0;
        if ($koopOran > 0) {
            $ilaveOran += $koopOran;
            $satirlar[] = [self::koopEtiketi($uye), $koopOran, Num::round2($taban * $koopOran / 100)];
        }
        $nufusUygulandi = $nufus > 0 && $grup === 1 && self::SATIRLAR[$satir][2];
        if ($nufusUygulandi) {
            $ilaveOran += $nufus;
            $satirlar[] = ['Merkez nüfusuna göre artırım (Not 3.6)', (float) $nufus, Num::round2($taban * $nufus / 100)];
        }
        // Satır bazında kuruş (fatura/makbuz uygulaması): ilaveli ücret, her indirim sonrası tutar, KDV hariç tutar ve stopaj kuruşa;
        // KDV = aylık − brüt, tahsil = aylık − stopaj (toplamlar korunur). formul.json ile aynı işlem sırası (kuruş = Num::round2).
        $ara = Num::round2($taban * (1 + $ilaveOran / 100));
        $tutar = $ara;
        $indSatir = [];
        foreach (self::INDIRIMLER as $k => [$c, $l]) {
            if (in_array($k, $indirimler, true)) {
                $once = $tutar;
                $tutar = Num::round2($tutar * $c);
                $indSatir[] = [$l, Num::round2($once - $tutar)];
            }
        }
        $brut = Num::round2($tutar / (1 + $kdv / 100));
        $stopajVar = $stopaj && !$basit;
        $stop = Num::round2($stopajVar ? $brut * $stopajOrani / 100 : 0.0);
        return [
            'grup' => $grup, 'taban' => $taban, 'ilaveler' => $satirlar, 'ilaveOran' => $ilaveOran, 'ara' => $ara,
            'indirimler' => $indSatir, 'aylik' => $tutar, 'brut' => $brut, 'kdvOrani' => $kdv, 'kdv' => Num::round2($tutar - $brut),
            'stopajVar' => $stopajVar, 'stopajOrani' => $stopajOrani, 'stopaj' => $stop, 'tahsil' => Num::round2($tutar - $stop),
            'yillik' => Num::round2($tutar * 12), 'nufusUygulandi' => $nufusUygulandi, 'basit' => $basit, 'koopOran' => $koopOran,
            'apartman' => $satir === 'isletme_apartman',
        ];
    }

    /** Formül çıktı adları. */
    private const CIKTILAR = ['grup', 'taban', 'ilave_orani', 'sube_orani', 'koop_orani', 'nufus_uygulandi', 'ara', 'indirim_tutari_gayrifaal',
        'indirim_tutari_ilce', 'indirim_tutari_ilkiki', 'indirim_tutari_engelli', 'indirim_tutari_yolcu', 'aylik', 'brut', 'kdv', 'stopaj_var', 'stopaj',
        'tahsil', 'yillik'];

    /**
     * Yayındaki formülle hesap (hesap() ile aynı dönüş); formül yoksa/bozuksa null. Tarife ücreti, KDV ve stopaj oranı koddan girdi.
     * @param string[] $ilaveler
     * @param string[] $indirimler
     * @return array<string, mixed>|null
     */
    private static function formul(string $il, string $satir, int $isci, int $sube, int $nufus, array $ilaveler, array $indirimler, bool $stopaj,
        ?array $tarife, ?float $kdv, ?float $stopajOrani, int $uye): ?array
    {
        if (!Arac::etkin('smmmucret')) {
            return null;
        }
        $tarife ??= self::tarife();
        $kdv ??= self::kdvOrani();
        $stopajOrani ??= self::stopajOrani();
        $grup = self::iller()[$il] ?? null;
        $taban = null;
        if ($grup !== null && isset(self::SATIRLAR[$satir])) {
            $taban = str_starts_with($satir, 'basit_') ? $tarife[$satir][$grup - 1] ?? null : $tarife[$satir][$grup - 1][$isci] ?? null;
        }
        $tabanVar = is_int($taban) || is_float($taban);
        $g = ['il' => $il, 'satir' => $satir, 'isci' => (float) $isci, 'sube' => (float) $sube, 'nufus' => (float) $nufus, 'uye' => (float) $uye];
        foreach (array_keys(self::ILAVELER) as $k) {
            $g['ilave_' . $k] = in_array($k, $ilaveler, true) ? 1.0 : 0.0;
        }
        foreach (array_keys(self::INDIRIMLER) as $k) {
            $g['indirim_' . $k] = in_array($k, $indirimler, true) ? 1.0 : 0.0;
        }
        $g += [
            'ilave_gecersiz' => array_filter($ilaveler, static fn ($x): bool => !isset(self::ILAVELER[$x])) !== [] ? 1.0 : 0.0,
            'indirim_gecersiz' => array_filter($indirimler, static fn ($x): bool => !isset(self::INDIRIMLER[$x])) !== [] ? 1.0 : 0.0,
            'stopaj_istendi' => $stopaj ? 1.0 : 0.0, 'taban' => $tabanVar ? (float) $taban : 0.0, 'taban_var' => $tabanVar ? 1.0 : 0.0,
            'kdv_orani' => $kdv, 'stopaj_orani' => $stopajOrani,
        ];
        $f = Arac::sayilar('smmmucret', $g + self::ISLEM_BOS, self::CIKTILAR);
        if ($f === null) {
            return null;
        }
        $t = $f['taban'];
        $satirlar = [];
        foreach (self::ilaveler() as $k => [$o, $l]) {
            if (in_array($k, $ilaveler, true)) {
                $satirlar[] = [$l, $o, Num::round2($t * $o / 100)];
            }
        }
        if ($sube > 0) {
            $satirlar[] = [self::subeEtiketi($sube), $f['sube_orani'], Num::round2($t * $f['sube_orani'] / 100)];
        }
        if ($f['koop_orani'] > 0) {
            $satirlar[] = [self::koopEtiketi($uye), $f['koop_orani'], Num::round2($t * $f['koop_orani'] / 100)];
        }
        $nufusUygulandi = $f['nufus_uygulandi'] === 1.0;
        if ($nufusUygulandi) {
            $satirlar[] = ['Merkez nüfusuna göre artırım (Not 3.6)', (float) $nufus, Num::round2($t * $nufus / 100)];
        }
        $indSatir = [];
        foreach (self::INDIRIMLER as $k => [, $l]) {
            if (in_array($k, $indirimler, true)) {
                $indSatir[] = [$l, $f['indirim_tutari_' . $k]];
            }
        }
        return [
            'grup' => (int) $f['grup'], 'taban' => $t, 'ilaveler' => $satirlar, 'ilaveOran' => $f['ilave_orani'], 'ara' => $f['ara'],
            'indirimler' => $indSatir, 'aylik' => $f['aylik'], 'brut' => $f['brut'], 'kdvOrani' => $kdv, 'kdv' => $f['kdv'],
            'stopajVar' => $f['stopaj_var'] === 1.0, 'stopajOrani' => $stopajOrani, 'stopaj' => $f['stopaj'], 'tahsil' => $f['tahsil'],
            'yillik' => $f['yillik'], 'nufusUygulandi' => $nufusUygulandi, 'basit' => str_starts_with($satir, 'basit_'), 'koopOran' => $f['koop_orani'],
            'apartman' => $satir === 'isletme_apartman',
        ];
    }

    /**
     * Form değerleri (JS kapalı POST veya paylaşılan bağlantı). Girdi yoksa varsayılan seçimle hesaplanır.
     * @param array<string, mixed> $q il, satir, isci, sube, nufus, ilave[], indirim[], stopaj
     * @return array{in: array<string, mixed>, sonuc:?array, hata:?string, dolu:bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => array_key_exists($k, $q) ? (is_string($q[$k]) ? trim($q[$k]) : '') : $d;
        $arr = static fn (string $k): array => isset($q[$k]) && is_array($q[$k]) ? array_values(array_filter($q[$k], 'is_string')) : [];
        $dolu = $q !== [];
        $in = [
            'il' => $s('il', 'İstanbul'),
            'satir' => $s('satir', 'bilanco_ltd_hizmet'),
            'isci' => $s('isci', '0'),
            'sube' => $s('sube', '0'),
            'nufus' => $s('nufus', '0'),
            'ilave' => $arr('ilave'),
            'indirim' => $arr('indirim'),
            'uye' => $s('uye'),
            // İlk açılışta (varsayılan satır limited şirket) stopaj işaretli gelir; gönderilmiş formda kutunun durumu esastır.
            // Apartman yönetimi seçilince betik kutuyu kapatır; JS kapalıyken sonuç notu uyarır.
            'stopaj' => $dolu ? $s('stopaj') === '1' : true,
        ];
        $sonuc = null;
        $hata = null;
        try {
            $isci = preg_match('/^[0-4]$/', $in['isci']) ? (int) $in['isci'] : -1;
            $sube = $in['sube'] === '' ? 0 : (preg_match('/^\d{1,3}$/', $in['sube']) ? (int) $in['sube'] : -1);
            $nufus = preg_match('/^\d{1,2}$/', $in['nufus']) ? (int) $in['nufus'] : -1;
            $uye = $in['uye'] === '' ? 0 : (preg_match('/^\d{1,7}$/', $in['uye']) ? (int) $in['uye'] : -1);
            $sonuc = self::hesap($in['il'], $in['satir'], $isci, $sube, $nufus, $in['ilave'], $in['indirim'], $in['stopaj'], null, null, null, $uye);
        } catch (\InvalidArgumentException $e) {
            $hata = $e->getMessage();
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu];
    }

    /** Sonuç notu için: "2026 parametreleri: KDV %20, SMM stopajı %20" */
    public static function parametreNotu(): string
    {
        return Tax::period() . ' parametreleri: KDV %' . Num::format(self::kdvOrani()) . ', serbest meslek stopajı %' . Num::format(self::stopajOrani());
    }

    // ───────────── "Beyanname ve işlem ücretleri" kipi (Ek-1-B Tablo II, Tablo III, Ek-2) ─────────────

    /** Defter tutma kipinde formüle giden işlem kipi girdileri (etkisiz değerler). */
    public const ISLEM_BOS = ['kip' => 'defter', 'kalem' => '', 'miktar' => 1.0, 'matrah' => -1.0, 'matrah2' => -1.0, 'isci_yuzden_fazla' => 0.0,
        'ayni' => 0.0];
    /**
     * İşlem kipinde seçilebilen indirimler: anahtar => [etiket, formül girdisi] (Ek-1-C Not 4.3–4.6). Not 4.1 (Tablo I-1/I-2 mükellefinin II-1-A
     * beyanname ücreti %50 indirimli) seçim değildir: müşterinin defter türünden (satir) kendiliğinden uygulanır.
     */
    public const ISLEM_INDIRIMLER = [
        'ilce' => ['Nüfusu 50.000\'in altındaki ilçe — maktu ücretler %25 eksik (Not 4.3)', 'indirim_ilce'],
        'ilkiki' => ['2026\'da ilk kez gerçek usulde defter tutacak / 10380 sayılı CBK ile gerçek usule alınan, ilk iki yıl — Tablo II ücretleri %50 indirimli (Not 4.4)', 'indirim_ilkiki'],
        'engelli' => ['Müşteri engelli, ilk iki yıl — tüm ücretler %25 indirimli (Not 4.5)', 'indirim_engelli'],
        'yolcu' => ['Şehir içi yolcu taşımacılığı, hasılat esaslı kazanç, bilanço usulü — Tablo II ücretleri %25 indirimli (Not 4.6)', 'indirim_yolcu'],
    ];
    /** İşlem kipi skaler parametreleri (Yıllık Parametreler; formüldeki param.* ile aynı) ve kod varsayılanları */
    public const ISLEM_SKALER = ['smmm_danismanlik_yillik_saat' => 96.0, 'smmm_danismanlik_ilave_saat_ucreti' => 885.0, 'smmm_kredi_esik' => 26415.0,
        'smmm_spk_denetim_saat' => 96.0, 'smmm_spk_asan_saat_orani' => 50.0, 'smmm_ayni_sermaye_ilave_orani' => 50.0, 'smmm_beyanname_indirim_orani' => 50.0];
    public const ISLEM_DILIM = ['smmm_fizibilite_dilimleri' => 'fizibilite', 'smmm_kredi_aktif_dilimleri' => 'kredi_aktif', 'smmm_kredi_tutar_dilimleri' => 'kredi_tutar',
        'smmm_sgk_iliksizlik_dilimleri' => 'sgk', 'smmm_dernek_denetim_dilimleri' => 'dernek'];
    private const ISLEM_CIKTILAR = ['grup', 'islem_tur', 'islem_birim', 'islem_tutari', 'islem_asgari_uygulandi', 'ayni_ilave', 'islem_ind_isletme',
        'indirim_tutari_ilce', 'indirim_tutari_ilkiki', 'indirim_tutari_engelli', 'indirim_tutari_yolcu', 'danismanlik_aylik', 'kredi_a', 'kredi_b',
        'kredi_taraf_secimi', 'aylik', 'brut', 'kdv', 'stopaj_var', 'stopaj', 'tahsil'];

    /** @var array<string, mixed>|null */
    private static ?array $islemVeri = null;

    /** islem.php (kalem etiketleri ve parametre varsayılanları). @return array<string, mixed> */
    public static function islemVeri(): array
    {
        return self::$islemVeri ??= require __DIR__ . '/islem.php';
    }

    /** @return string[] işlem kipinin formülde okunan parametre anahtarları */
    public static function islemParametreAnahtarlari(): array
    {
        return ['smmm_islem_tarifesi', 'smmm_danismanlik_ucretleri', ...array_keys(self::ISLEM_DILIM), ...array_keys(self::ISLEM_SKALER)];
    }

    private static function sayiMi(mixed $x): bool
    {
        return (is_int($x) || is_float($x)) && is_finite((float) $x);
    }

    /** Dilim / basamak tablosu geçerli mi: [[üst sınır (artan), değer], …, [null, değer]] */
    private static function dilimGecerli(mixed $t): bool
    {
        if (!is_array($t) || $t === [] || !array_is_list($t)) {
            return false;
        }
        $onceki = -INF;
        foreach ($t as $i => $r) {
            if (!is_array($r) || count($r) < 2 || !self::sayiMi($r[1])) {
                return false;
            }
            $son = $i === count($t) - 1;
            if ($son ? $r[0] !== null : (!self::sayiMi($r[0]) || (float) $r[0] <= $onceki)) {
                return false;
            }
            $onceki = $son ? $onceki : (float) $r[0];
        }
        return true;
    }

    /**
     * İşlem kipi parametreleri (seçili dönem; bozuk değerde kod varsayılanı).
     * @return array<string, mixed>
     */
    public static function islemParams(): array
    {
        $v = self::islemVeri();
        $p = [];
        foreach (self::ISLEM_SKALER as $k => $d) {
            $p[$k] = Tax::sayiParam($k, $d);
        }
        $t = json_decode(Tax::get('smmm_islem_tarifesi', $v['tarife']), true);
        $ok = is_array($t) && $t !== [] && array_is_list($t);
        foreach ($ok ? $t : [] as $r) {
            if (!is_array($r) || count($r) < 8 || !is_string($r[0]) || !in_array($r[1], [1, 2, 3, 5, 6, 7, 8, 9], true)) {
                $ok = false;
                break;
            }
            for ($i = 2; $i <= 7; $i++) {
                if (!self::sayiMi($r[$i])) {
                    $ok = false;
                    break 2;
                }
            }
        }
        $p['smmm_islem_tarifesi'] = $ok ? $t : json_decode($v['tarife'], true);
        foreach (self::ISLEM_DILIM as $k => $vk) {
            $t = json_decode(Tax::get($k, $v['dilimler'][$vk]), true);
            $p[$k] = self::dilimGecerli($t) ? $t : json_decode($v['dilimler'][$vk], true);
        }
        $t = json_decode(Tax::get('smmm_danismanlik_ucretleri', $v['danismanlik']), true);
        $p['smmm_danismanlik_ucretleri'] = self::dilimGecerli($t) ? $t : json_decode($v['danismanlik'], true);
        return $p;
    }

    /** Formüldeki dilim() ile birebir (Degerlendirici::dilim). */
    public static function dilim(float $m, array $t): float
    {
        $vergi = 0.0;
        $onceki = 0.0;
        foreach ($t as [$limit, $oran]) {
            if ($m <= 0) {
                continue;
            }
            $limit = $limit === null ? null : (float) $limit;
            $ust = $limit === null ? $m : min($m, $limit);
            if ($ust > $onceki) {
                $vergi += ($ust - $onceki) * (float) $oran / 100;
            }
            if ($limit === null || $m <= $limit) {
                break;
            }
            $onceki = $limit;
        }
        return $vergi;
    }

    /** Not 4.1: müşteri Tablo I-1 (işletme defteri) ya da I-2 (serbest meslek) mükellefi mi (formüldeki isletme_serbest) */
    public static function isletmeSerbest(string $satir): bool
    {
        return isset(self::SATIRLAR[$satir]) && !str_starts_with($satir, 'basit_') && !str_starts_with($satir, 'koop_') && !self::bilanco($satir);
    }

    /** İşlem tarifesinde kalemin satırı (formüldeki tablo_tam) */
    private static function islemSatiri(array $tarife, string $kalem): ?array
    {
        foreach ($tarife as $r) {
            if ($r[0] === $kalem) {
                return $r;
            }
        }
        return null;
    }

    /**
     * İşlem kipi formül girdisi (defter alanları etkisiz).
     * @param string[] $iind ISLEM_INDIRIMLER anahtarları
     * @return array<string, float|string>
     */
    public static function islemGirdi(string $il, string $satir, string $kalem, float $miktar, float $matrah, float $matrah2, bool $isci100, bool $ayni, array $iind,
        bool $stopaj, ?float $kdv = null, ?float $stopajOrani = null): array
    {
        $g = ['il' => $il, 'satir' => $satir, 'isci' => 0.0, 'sube' => 0.0, 'nufus' => 0.0, 'uye' => 0.0];
        foreach (array_keys(self::ILAVELER) as $k) {
            $g['ilave_' . $k] = 0.0;
        }
        foreach (array_keys(self::INDIRIMLER) as $k) {
            // Not 4.6 yalnız bilanço usulünde defter tutanlara: başka defter türünde yolcu seçimi formüle 0 gider (eski formül sürümünde de doğru sonuç)
            $g['indirim_' . $k] = in_array($k, $iind, true) && isset(self::ISLEM_INDIRIMLER[$k]) && ($k !== 'yolcu' || self::bilanco($satir)) ? 1.0 : 0.0;
        }
        return $g + ['ilave_gecersiz' => 0.0, 'indirim_gecersiz' => array_filter($iind, static fn ($x): bool => !isset(self::ISLEM_INDIRIMLER[$x])) !== [] ? 1.0 : 0.0,
            'stopaj_istendi' => $stopaj ? 1.0 : 0.0, 'taban' => 0.0, 'taban_var' => 0.0, 'kdv_orani' => $kdv ?? self::kdvOrani(),
            'stopaj_orani' => $stopajOrani ?? self::stopajOrani(), 'kip' => 'islem', 'kalem' => $kalem, 'miktar' => $miktar, 'matrah' => $matrah,
            'matrah2' => $matrah2, 'isci_yuzden_fazla' => $isci100 ? 1.0 : 0.0, 'ayni' => $ayni ? 1.0 : 0.0];
    }

    /**
     * Beyanname ve işlem ücreti (formül ya da yedek kod). Dönüş: ISLEM_CIKTILAR sayıları.
     * @param array<string, float|string> $g islemGirdi()
     * @return array<string, float>
     * @throws \InvalidArgumentException
     */
    public static function islemHesap(array $g, ?array $p = null): array
    {
        // Yayındaki sürüm işlem kipinden önceki bir tanımsa ("kip" girdisi yoksa) formül kullanılmaz: koddaki hesap (Koddan içe aktar sonrası formül)
        $d = Arac::derli('smmmucret');
        if ($d !== null && in_array('kip', array_column($d['girdiler'] ?? [], 'ad'), true)) {
            $f = Arac::sayilar('smmmucret', $g, self::ISLEM_CIKTILAR);
            if ($f !== null) {
                return $f;
            }
        }
        return self::islemKod($g, $p ?? self::islemParams());
    }

    /**
     * Yedek hesap — formul.json'un işlem kipiyle aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float|string> $g
     * @param array<string, mixed> $p islemParams()
     * @return array<string, float>
     */
    public static function islemKod(array $g, array $p): array
    {
        $iller = self::iller();
        $il = (string) $g['il'];
        if (!isset($iller[$il])) {
            throw new \InvalidArgumentException('İşletmenin bulunduğu ili seçin.');
        }
        if ($g['ilave_gecersiz'] != 0) {
            throw new \InvalidArgumentException('Geçersiz ilave seçimi.');
        }
        if ($g['indirim_gecersiz'] != 0) {
            throw new \InvalidArgumentException('Geçersiz indirim seçimi.');
        }
        $kalem = (string) $g['kalem'];
        $row = self::islemSatiri($p['smmm_islem_tarifesi'], $kalem);
        if ($row === null || (float) $row[1] <= 0) {
            throw new \InvalidArgumentException('İşlem kalemini listeden seçin.');
        }
        $miktar = (float) $g['miktar'];
        if (!($miktar > 0 && $miktar <= 100000)) {
            throw new \InvalidArgumentException('Miktarı (adet, saat ya da ay) 0\'dan büyük ve en çok 100.000 olarak girin.');
        }
        $grup = $iller[$il];
        $tur = (float) $row[1];
        if (in_array($tur, [3.0, 5.0, 6.0, 7.0, 8.0], true) && !($g['matrah'] > 0 && $g['matrah'] <= 1e15)) {
            throw new \InvalidArgumentException('Hesaba esas tutarı girin (0\'dan büyük).');
        }
        if ($tur === 7.0 && !($g['matrah2'] > 0 && $g['matrah2'] <= 1e15)) {
            throw new \InvalidArgumentException('Kredi tutarını girin (0\'dan büyük).');
        }
        $r2 = [Num::class, 'round2'];
        $birim = (float) $row[$grup + 1];
        $asgari = (float) $row[6];
        $tablo = (float) $row[7];
        $m = max((float) $g['matrah'], 0.0);
        $dan = 0.0;
        if ($tur === 6.0) {
            $dt = $p['smmm_danismanlik_ucretleri'];
            if ($m == (float) $dt[0][0]) {
                $dan = (float) $dt[1][1];
            } else {
                foreach ($dt as $r) {
                    if ($r[0] === null || $m <= (float) $r[0]) {
                        $dan = (float) $r[1];
                        break;
                    }
                }
            }
        }
        $ka = $tur === 7.0 ? $r2(self::dilim($m, $p['smmm_kredi_aktif_dilimleri'])) : 0.0;
        $kb = $tur === 7.0 ? $r2(self::dilim(max((float) $g['matrah2'], 0.0), $p['smmm_kredi_tutar_dilimleri'])) : 0.0;
        $secim = $tur === 7.0 && $ka + $kb > $p['smmm_kredi_esik'];
        $dilimTablo = $kalem === 'EK2-7' ? $p['smmm_fizibilite_dilimleri'] : ($kalem === 'EK2-12' ? $p['smmm_sgk_iliksizlik_dilimleri'] : $p['smmm_dernek_denetim_dilimleri']);
        $spkSaat = $p['smmm_spk_denetim_saat'];
        $hesap = match ($tur) {
            1.0, 2.0 => $r2($birim * $miktar),
            3.0 => $r2($m * $birim / 100),
            5.0 => $r2($birim + self::dilim($m, $dilimTablo)),
            6.0 => $r2($dan * 12 + max(0, $miktar - $p['smmm_danismanlik_yillik_saat']) * $p['smmm_danismanlik_ilave_saat_ucreti']),
            7.0 => $secim ? min($ka, $kb) : max($ka, $kb),
            8.0 => $r2($m * $miktar),
            9.0 => $r2($birim * min($miktar, $spkSaat) + $birim * $p['smmm_spk_asan_saat_orani'] / 100 * max(0, $miktar - $spkSaat)),
            default => 0.0,
        };
        $asgariEsas = $kalem === 'III-4-A' && $g['isci_yuzden_fazla'] == 1 ? 0.0 : $asgari;
        $tutar = max($hesap, $asgariEsas);
        $ayni = $g['ayni'] == 1 && ($kalem === 'III-2-D-a' || $kalem === 'III-2-D-b') ? $r2($tutar * $p['smmm_ayni_sermaye_ilave_orani'] / 100) : 0.0;
        $ilaveli = $r2($tutar + $ayni);
        $tIs = $r2(self::isletmeSerbest((string) $g['satir']) && $kalem === 'II-1-A' ? $ilaveli * (1 - $p['smmm_beyanname_indirim_orani'] / 100) : $ilaveli);
        $k = static fn (string $x): float => self::INDIRIMLER[$x][0];
        $maktu = in_array($tur, [1.0, 2.0, 6.0, 8.0, 9.0], true);
        $tIlce = $r2($g['indirim_ilce'] == 1 && $maktu ? $tIs * $k('ilce') : $tIs);
        $tIlk = $r2($g['indirim_ilkiki'] == 1 && $tablo === 2.0 ? $tIlce * $k('ilkiki') : $tIlce);
        $tEng = $r2($g['indirim_engelli'] == 1 ? $tIlk * $k('engelli') : $tIlk);
        // Not 4.6: yalnız bilanço usulünde defter tutan mükellefler (RG 17.12.2025/33110 Ek-1-C)
        $tYol = $r2($g['indirim_yolcu'] == 1 && $tablo === 2.0 && self::bilanco((string) $g['satir']) ? $tEng * $k('yolcu') : $tEng);
        $brut = $r2($tYol / (1 + $g['kdv_orani'] / 100));
        $satir = (string) $g['satir'];
        $stopVar = $g['stopaj_istendi'] == 1 && !(isset(self::SATIRLAR[$satir]) && str_starts_with($satir, 'basit_')); // basit usul tevkifat yapmaz
        $stop = $r2($stopVar ? $brut * $g['stopaj_orani'] / 100 : 0.0);
        return ['grup' => (float) $grup, 'islem_tur' => $tur, 'islem_birim' => $birim, 'islem_tutari' => $tutar,
            'islem_asgari_uygulandi' => $hesap < $asgariEsas ? 1.0 : 0.0, 'ayni_ilave' => $ayni, 'islem_ind_isletme' => $r2($ilaveli - $tIs),
            'indirim_tutari_ilce' => $r2($tIs - $tIlce), 'indirim_tutari_ilkiki' => $r2($tIlce - $tIlk), 'indirim_tutari_engelli' => $r2($tIlk - $tEng),
            'indirim_tutari_yolcu' => $r2($tEng - $tYol), 'danismanlik_aylik' => $dan, 'kredi_a' => $ka, 'kredi_b' => $kb, 'kredi_taraf_secimi' => $secim ? 1.0 : 0.0,
            'aylik' => $tYol, 'brut' => $brut, 'kdv' => $r2($tYol - $brut), 'stopaj_var' => $stopVar ? 1.0 : 0.0, 'stopaj' => $stop,
            'tahsil' => $r2($tYol - $stop)];
    }

    /**
     * İşlem kipi sonucunun açıklama notları (uygulanmayan indirimler, asgari, kredi seçimi, Not 1/6/8).
     * @param string[] $iind
     * @param array<string, float> $r
     * @return string[]
     */
    public static function islemNotlari(string $kalem, array $iind, bool $ayni, array $r, array $p, string $satir = ''): array
    {
        $n = [];
        $tablo = (float) (self::islemSatiri($p['smmm_islem_tarifesi'], $kalem)[7] ?? 0);
        $kapsamDisi = [];
        foreach ($iind as $x) {
            $kapsam = match ($x) {
                'ilce' => in_array($r['islem_tur'], [1.0, 2.0, 6.0, 8.0, 9.0], true),
                'ilkiki', 'yolcu' => $tablo === 2.0,
                default => true,
            };
            if (!$kapsam && isset(self::ISLEM_INDIRIMLER[$x])) {
                $kapsamDisi[] = explode(' — ', self::ISLEM_INDIRIMLER[$x][0])[0];
            }
        }
        if ($kapsamDisi) {
            $n[] = 'Seçilen kalem şu indirimlerin kapsamında olmadığı için uygulanmadı: ' . implode('; ', $kapsamDisi) . '.';
        }
        if (in_array('yolcu', $iind, true) && $tablo === 2.0 && !self::bilanco($satir)) {
            $n[] = 'Şehir içi yolcu taşımacılığı indirimi (Not 4.6) yalnız bilanço usulünde defter tutan mükelleflere uygulanır; seçilen defter türünde uygulanmadı.';
        }
        if ($r['islem_ind_isletme'] > 0) {
            $n[] = 'Müşteri işletme defteri ya da serbest meslek kazanç defteri tuttuğu için yıllık gelir vergisi beyannamesi ücreti %'
                . Num::format($p['smmm_beyanname_indirim_orani']) . ' indirimli uygulandı (Not 4.1).';
        }
        if ($ayni && $r['ayni_ilave'] == 0.0) {
            $n[] = 'Ayni sermaye ilavesi (Not 3.9) yalnız sermaye artırımı kalemlerinde (III-2-D) uygulanır.';
        }
        if ($r['islem_asgari_uygulandi'] > 0) {
            $n[] = 'Hesaplanan tutar tarifedeki en az ücretin altında kaldığı için en az ücret (' . Num::tl($r['islem_tutari']) . ' TL) uygulandı.';
        }
        if ($r['islem_tur'] == 6.0) {
            $n[] = 'Sürekli danışmanlıkta aylık ücret ' . Num::tl($r['danismanlik_aylik']) . ' TL; sonuç yıllık tutardır (12 ay + yıllık '
                . Num::format($p['smmm_danismanlik_yillik_saat']) . ' saati aşan her saat için ' . Num::tl($p['smmm_danismanlik_ilave_saat_ucreti']) . ' TL; miktar = yıllık fiili çalışma saati).';
        }
        if ($r['islem_tur'] == 7.0) {
            $n[] = 'Kredi tespitinde A (aktif toplamı) ' . Num::tl($r['kredi_a']) . ' TL, B (kredi tutarı) ' . Num::tl($r['kredi_b']) . ' TL. '
                . ($r['kredi_taraf_secimi'] > 0
                    ? 'İkisinin toplamı ' . Num::tl($p['smmm_kredi_esik']) . ' TL\'yi aştığı için hangisinin uygulanacağını taraflar belirler; sonuçta tarifenin izin verdiği en düşük seçenek gösterildi.'
                    : 'Toplam ' . Num::tl($p['smmm_kredi_esik']) . ' TL\'yi aşmadığı için yüksek olan uygulandı.')
                . ' Aynı rapora dayanan her ilave kredi başvurusunda ücretin 1/5\'i alınır.';
        }
        if ($r['islem_tur'] == 9.0) {
            $n[] = Num::format($p['smmm_spk_denetim_saat']) . ' saatten sonraki saatler için standart saat ücretinin %' . ekli(Num::format($p['smmm_spk_asan_saat_orani']), 'si') . ' en az tutar olarak alındı (üstü serbestçe belirlenir).';
        }
        if ($tablo === 2.0) {
            $n[] = 'Gelir, kurumlar, muhtasar, ÖTV ve KDV beyannamelerini defterini tutan meslek mensubuna imzalatan mükellef, defter tutma ücreti dışında ayrıca beyanname imzalatma ücreti ödemez (Not 1). Çizelgede olmayan yeni beyanname ve bildirimlerin ücreti II-3-B\'deki tutarın altında olamaz (Not 6).';
        }
        return $n;
    }

    /**
     * İşlem kipi form sorgusu.
     * @param array<string, mixed> $q
     * @return array{in: array<string, mixed>, sonuc: ?array, hata: ?string}
     */
    public static function islemSorgu(array $q, bool $dolu): array
    {
        $s = static fn (string $k, string $d = ''): string => array_key_exists($k, $q) && is_string($q[$k]) ? trim($q[$k]) : $d;
        $sayi = static function (string $v, float $bos): float {
            if ($v === '') {
                return $bos;
            }
            $x = Num::parse($v);
            return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
        };
        $iind = isset($q['iind']) && is_array($q['iind']) ? array_values(array_filter($q['iind'], 'is_string')) : [];
        $in = ['kalem' => $s('kalem', 'III-1-D'), 'miktar' => $s('miktar', '1'), 'matrah' => $s('matrah'), 'matrah2' => $s('matrah2'),
            'isci100' => $s('isci100') === '1', 'ayni' => $s('ayni') === '1', 'iind' => $iind];
        $g = self::islemGirdi($s('il', 'İstanbul'), $s('satir', 'bilanco_ltd_hizmet'), $in['kalem'], $sayi($in['miktar'], 1.0), $sayi($in['matrah'], -1.0), $sayi($in['matrah2'], -1.0),
            $in['isci100'], $in['ayni'], $iind, $dolu ? $s('stopaj') === '1' : true);
        try {
            $p = self::islemParams();
            $r = self::islemHesap($g, $p);
            $k = self::islemVeri()['kalemler'][$in['kalem']] ?? ['', '', ''];
            $r += ['etiket' => $in['kalem'] . ' · ' . $k[0], 'birim' => $k[2], 'kdvOrani' => (float) $g['kdv_orani'], 'stopajOrani' => (float) $g['stopaj_orani'],
                'notlar' => self::islemNotlari($in['kalem'], $iind, $in['ayni'], $r, $p, (string) $g['satir'])];
            return ['in' => $in, 'sonuc' => $r, 'hata' => null];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'sonuc' => null, 'hata' => $e->getMessage()];
        }
    }
}
