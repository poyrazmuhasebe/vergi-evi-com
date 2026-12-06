<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Beyanname takvimi üreticisi: kanuni sürelerden (App\Core\Takvim ile VUK md. 18 kaydırması) son günü verilen tarih aralığına düşen
 * yükümlülükleri üretir. Kapsam ve metinler database/content/beyanname-takvimi-2027.php ile birebir aynıdır (dev/tests/_takvim_2026.php
 * 2027 yılı için iki çıktının eşitliğini denetler). Kullanım: içerik dosyaları (beyanname-takvimi-YYYY*.php) ve app/cli/takvim-uret.php.
 *
 * Kurallar (dayanaklar 2027 dosyasının başlığında):
 *  - 1 No.lu KDV izleyen ayın 28'i; 2 No.lu KDV 25'i; muhtasar ve prim hizmet + damga 26'sı; SGK 4/a primi izleyen ayın sonu
 *  - Geçici vergi dönemi izleyen ikinci ayın 17'si (Şubat: önceki yılın 4. dönemi, 7566 s.K.)
 *  - Yıllık gelir vergisi Mart sonu (1. taksit) ve Temmuz sonu (2. taksit); kurumlar vergisi Nisan sonu
 *  - MTV Ocak ve Temmuz sonu; emlak vergisi Mayıs ve Kasım sonu
 *  - e-Defter berat: gelir vergisi mükellefleri ayın 10'u, diğerleri 14'ü; aylık yüklemede dönemi izleyen 4. ay, Aralık dönemi yıllık
 *    beyanname ayını izleyen ay (gelir: Nisan, diğer: Mayıs); geçici vergi dönemi bazında beyan ayını izleyen ay
 *
 * Ek türler (ÖTV, BSMV, KKDF, ÖİV, ŞOV, konaklama, turizm payı, DHV, GKKP, DKV, VİV, defter tasdiki, haberleşme vergisi, yerel ve
 * küresel asgari tamamlayıcı KV, 7440 sayılı Kanun taksitleri): ekTurler(); dayanaklar 2027 dosyasında.
 * Dinî bayram tarihi Takvim::bayramlar()'da tanımlı olmayan bir yıl aralığa girerse üretim reddedilir (kaydırma eksik kalır).
 */
final class TakvimUretici
{
    public const TEYIT = 'GİB takvimi yayımlanınca teyit edilmelidir.';
    public const MALI_TATIL = 'Ödeme süresi mali tatil nedeniyle GİB duyurusuyla teyit edilmelidir.'; // migration 0017 ile aynı metin
    public const EDEFTER_DAYANAK = '1 Sıra No.lu Elektronik Defter Genel Tebliği md. 4.3.4 (5 Sıra No.lu Tebliğle değişik, RG 8.11.2024';

    /** Aralıktaki yıllar için bayram tarihleri tanımlı mı; eksik yılların listesi. @return int[] */
    public static function eksikBayramYillari(string $bas, string $bit): array
    {
        $eksik = [];
        for ($y = (int) substr($bas, 0, 4); $y <= (int) substr($bit, 0, 4); $y++) {
            if (!Takvim::bayramTanimli($y)) {
                $eksik[] = $y;
            }
        }
        return $eksik;
    }

    /**
     * Son günü [$bas, $bit] (Y-m-d, iki uç dahil) aralığına düşen kayıtlar, Takvim::sirala sırasıyla.
     * @return array<int, array{tarih:string, baslik:string, aciklama:string, tur:string, arac_slug:string, kaynak:string, sort_order:int}>
     */
    public static function uret(string $bas, string $bit): array
    {
        if (!Takvim::gecerliTarih($bas) || !Takvim::gecerliTarih($bit) || $bas > $bit) {
            throw new \InvalidArgumentException('Geçersiz tarih aralığı: ' . $bas . ' – ' . $bit);
        }
        if ($eksik = self::eksikBayramYillari($bas, $bit)) {
            throw new \RuntimeException('Dinî bayram tarihleri tanımlı değil: ' . implode(', ', $eksik)
                . ' (isgunu_dini_bayramlar ayarı / App\Core\Takvim::BAYRAMLAR yedeği — Diyanet Dinî Günler takviminden ekleyin).');
        }
        $rows = [];
        $add = static function (\DateTimeImmutable $asil, \DateTimeImmutable $son, string $baslik, string $aciklama, string $tur, string $arac,
            string $kaynak, int $sira, array $notlar = []) use (&$rows, $bas, $bit): void {
            $t = $son->format('Y-m-d');
            if ($t < $bas || $t > $bit) {
                return;
            }
            $not = Takvim::kaymaNotu($asil, $son);
            $metin = trim($aciklama . ($not !== '' ? ' ' . $not : '') . ($notlar ? ' ' . implode(' ', $notlar) : ''));
            $rows[] = ['tarih' => $t, 'baslik' => $baslik, 'aciklama' => $metin, 'tur' => $tur, 'arac_slug' => $arac, 'kaynak' => $kaynak, 'sort_order' => $sira];
        };
        $ayEkle = static fn (int $y, int $m, int $n): array => [intdiv($y * 12 + $m - 1 + $n, 12), ($y * 12 + $m - 1 + $n) % 12 + 1];
        [$by, $bm] = [(int) substr($bas, 0, 4), (int) substr($bas, 5, 2)];
        [$ey, $em] = [(int) substr($bit, 0, 4), (int) substr($bit, 5, 2)];

        // Aylık yükümlülükler: son günü izleyen ayda olan dönemler (bir önceki ayın dönemi, kaydırma payıyla iki önceki)
        for ([$y, $m] = $ayEkle($by, $bm, -2); $y * 12 + $m <= $ey * 12 + $em; [$y, $m] = $ayEkle($y, $m, 1)) {
            [$sy, $sm] = $ayEkle($y, $m, 1);
            $don = Takvim::donem($y, $m);
            $ucAy = in_array($m, [3, 6, 9, 12], true);

            $g = Takvim::sonGun($sy, $sm, 25);
            $add($g['asil'], $g['son'], "2 No.lu KDV beyannamesi ({$don})", "Sorumlu sıfatıyla (tevkifat, yurt dışından hizmet vb.) beyan edilen KDV'nin beyanı ve ödemesi için son gün.",
                'kdv', 'kdv-tevkifat-hesaplama', 'KDV Genel Uygulama Tebliği (sorumlu sıfatıyla beyan: izleyen ayın 25\'i); VUK md. 18', 20,
                $m === 6 ? [self::MALI_TATIL] : []);

            $g = Takvim::sonGun($sy, $sm, 26);
            $ek = $ucAy ? ' Üç aylık muhtasar verenler (GVK md. 98/3) ' . Takvim::donem($y, $m - 2) . '–' . $don . ' kesintilerini de bu tarihte beyan eder.' : '';
            $add($g['asil'], $g['son'], "Muhtasar ve prim hizmet beyannamesi ({$don})", 'Gelir vergisi kesintilerinin (ücret, serbest meslek, kira stopajı vb.) ve SGK prim hizmet bilgilerinin beyanı; kesilen vergilerin ödemesi.' . $ek,
                'muhtasar', 'maas-hesaplama', 'GVK md. 98 ve 119; 5510 sayılı Kanun md. 86 (izleyen ayın 26\'sı); VUK md. 18', 30);
            $add($g['asil'], $g['son'], "Damga vergisi beyanı ve ödemesi ({$don})", 'Sürekli damga vergisi mükelleflerinin muhtasar ve prim hizmet beyannamesiyle birlikte beyan ettiği damga vergisinin ödemesi.',
                'damga', 'damga-vergisi-hesaplama', 'Damga Vergisi Kanunu md. 22 (muhtasar beyannameyle, izleyen ayın 26\'sı); VUK md. 18', 40);

            $g = Takvim::sonGun($sy, $sm, 28);
            $add($g['asil'], $g['son'], "KDV beyannamesi ve ödemesi ({$don})", '1 No.lu KDV beyannamesinin verilmesi ve beyan edilen katma değer vergisinin ödenmesi için son gün.',
                'kdv', 'kdv-hesaplama', 'KDVK md. 41 ve 46 (vergilendirme dönemini izleyen ayın 28\'i); VUK md. 18', 10);

            $g = Takvim::sonGun($sy, $sm, 0);
            $add($g['asil'], $g['son'], "SGK prim ödemesi ({$don} primleri)", "4/a (SSK) kapsamındaki sigortalıların {$don} ayına ait prim ve işsizlik sigortası primlerinin ödenmesi için son gün. "
                . '4/b (Bağ-Kur) sigortalılarının içinde bulunulan aya ait primi de bu ayın sonunda ödenir (SGK duyurusuyla teyit edilmelidir).',
                'sgk', 'sgk-primi-hesaplama', '5510 sayılı Kanun md. 88 (ait olduğu ayı izleyen ayın sonu); son gün tatile rastlarsa izleyen ilk iş günü', 50);
        }

        // Yıllık yükümlülükler (son günü $Y yılında olanlar)
        for ($Y = $by; $Y <= $ey; $Y++) {
            $o = $Y - 1;
            foreach ([[2, "{$o} yılı 4. dönem (Ekim–Aralık)"], [5, "{$Y} yılı 1. dönem (Ocak–Mart)"], [8, "{$Y} yılı 2. dönem (Nisan–Haziran)"], [11, "{$Y} yılı 3. dönem (Temmuz–Eylül)"]] as [$ay, $ad]) {
                $g = Takvim::sonGun($Y, $ay, 17);
                $add($g['asil'], $g['son'], "Geçici vergi beyannamesi ve ödemesi — {$ad}", 'Gelir ve kurumlar vergisi mükelleflerinin üç aylık kazançları üzerinden geçici vergi beyanı ve ödemesi.',
                    'gecici', '', 'GVK mük. md. 120, KVK md. 32 (dönemi izleyen ikinci ayın 17\'si); 4. dönem 7566 sayılı Kanun (RG 19.12.2025); VUK md. 18', 15,
                    $ay === 2 ? ['4. dönem beyannamesi 7566 sayılı Kanunla 2025 kazançlarından itibaren yeniden verilmektedir.'] : []);
            }
            $g = Takvim::sonGun($Y, 3, 31);
            $add($g['asil'], $g['son'], "{$o} yılı gelir vergisi beyannamesi ve 1. taksit", 'Yıllık gelir vergisi beyannamesinin (ticari, mesleki, kira, menkul sermaye geliri vb.) verilmesi ve tahakkuk eden verginin ilk taksitinin ödenmesi için son gün. Beyan süresi 1 Mart\'ta başlar.',
                'gelir', 'gelir-vergisi-hesaplama', 'GVK md. 92 (Mart ayının 1–31\'i) ve md. 117 (1. taksit Mart); VUK md. 18', 20);
            $g = Takvim::sonGun($Y, 7, 0);
            $add($g['asil'], $g['son'], "{$o} yılı gelir vergisi 2. taksit", 'Mart ayında beyan edilen yıllık gelir vergisinin ikinci taksitinin ödenmesi için son gün.',
                'gelir', 'gelir-vergisi-hesaplama', 'GVK md. 117 (2. taksit Temmuz ayı); VUK md. 18', 20);
            $g = Takvim::sonGun($Y, 4, 30);
            $add($g['asil'], $g['son'], "{$o} hesap dönemi kurumlar vergisi beyannamesi ve ödemesi", 'Takvim yılı hesap dönemi olan kurumların yıllık kurumlar vergisi beyannamesinin verilmesi ve verginin ödenmesi için son gün (özel hesap dönemi olanlarda süre farklıdır).',
                'kurumlar', '', 'KVK md. 14 (hesap döneminin kapandığı ayı izleyen dördüncü ay) ve md. 21; VUK md. 18', 20);
            foreach ([[1, '1. taksit'], [7, '2. taksit']] as [$ay, $tk]) {
                $g = Takvim::sonGun($Y, $ay, 0);
                $add($g['asil'], $g['son'], "Motorlu taşıtlar vergisi (MTV) {$tk}", "{$Y} yılı motorlu taşıtlar vergisinin " . ($ay === 1 ? 'ilk' : 'ikinci') . ' yarısının ödenmesi için son gün.',
                    'diger', 'mtv-hesaplama', '197 sayılı Motorlu Taşıtlar Vergisi Kanunu md. 10 (Ocak ve Temmuz ayları); VUK md. 18', 60);
            }
            foreach ([[5, '1. taksit'], [11, '2. taksit']] as [$ay, $tk]) {
                $g = Takvim::sonGun($Y, $ay, 0);
                $add($g['asil'], $g['son'], "Emlak vergisi {$tk}", "{$Y} yılı bina ve arazi vergisinin " . ($ay === 5 ? 'birinci' : 'ikinci') . ' taksitinin ilgili belediyeye ödenmesi için son gün.',
                    'diger', '', '1319 sayılı Emlak Vergisi Kanunu md. 30 (Mart–Mayıs ve Kasım ayları); VUK md. 18', 60);
            }
        }

        // e-Defter berat yükleme: her ay için o ayın 10'unda/14'ünde sona eren dönemler
        $ceyrek = [1 => 'Ocak–Mart', 'Nisan–Haziran', 'Temmuz–Eylül', 'Ekim–Aralık'];
        for ([$y, $m] = $ayEkle($by, $bm, -1); $y * 12 + $m <= $ey * 12 + $em; [$y, $m] = $ayEkle($y, $m, 1)) {
            foreach (['gelir' => [10, 4], 'diger' => [14, 5]] as $grup => [$gun, $yillikAy]) {
                $aylik = [];
                if ($m === $yillikAy) {
                    $aylik[] = Takvim::donem($y - 1, 12); // hesap döneminin son ayı: yıllık beyanname ayını izleyen ay
                }
                [$py, $pm] = $ayEkle($y, $m, -4);
                if ($pm !== 12) {
                    $aylik[] = Takvim::donem($py, $pm);
                }
                $ucAylik = [];
                if ($m === $yillikAy) {
                    $ucAylik[] = $ceyrek[4] . ' ' . ($y - 1);
                }
                if (in_array($m, [6, 9, 12], true)) {
                    $ucAylik[] = $ceyrek[intdiv($m, 3) - 1] . ' ' . $y; // geçici vergi beyan ayını (Mayıs/Ağustos/Kasım) izleyen ay
                }
                if (!$aylik && !$ucAylik) {
                    continue; // ör. Nisan'da diğer mükelleflerin yüklemesi yok (Aralık dönemi Mayıs'ta)
                }
                $parca = [];
                if ($aylik) {
                    $parca[] = 'aylık yükleme tercih edenlerde ' . implode(' ve ', $aylik) . ' dönemi';
                }
                if ($ucAylik) {
                    $parca[] = 'geçici vergi dönemi bazında yükleme tercih edenlerde ' . implode(' ve ', $ucAylik) . ' dönemi';
                }
                $g = Takvim::sonGun($y, $m, $gun);
                $kim = $grup === 'gelir' ? 'gelir vergisi mükellefleri' : 'kurumlar vergisi ve diğer mükellefler';
                $add($g['asil'], $g['son'], 'e-Defter berat yükleme (' . $kim . ')', 'Elektronik defter ve beratların oluşturulup GİB sistemine yüklenmesi için son gün: ' . implode('; ', $parca) . '.',
                    'edefter', '', self::EDEFTER_DAYANAK . '; ' . ($grup === 'gelir' ? 'gelir vergisi mükelleflerinde ayın 10\'u' : 'diğer mükelleflerde ayın 14\'ü') . '); VUK md. 18',
                    $grup === 'gelir' ? 70 : 71, [self::TEYIT]);
            }
        }

        self::ekTurler($add, $ayEkle, $by, $bm, $ey, $em);

        return Takvim::sirala($rows);
    }

    /**
     * Sektörel ve özel yükümlülükler (2026-12-02 kullanıcı kararı; kitle süzgeci Takvim::KITLELER). Süreler GİB "Beyanname Verme ve
     * Ödeme Süreleri" tablosu (15.01.2026) ile aynı (adres: 2027 içerik dosyasının başlığı); mali tatil ÖTV, BSMV, ÖİV, ŞOV ve KKDF'ye uygulanmaz (Maliye sirküleri), diğerlerinin
     * son günü 1–20 Temmuz'a düşmez.
     */
    private static function ekTurler(callable $add, callable $ayEkle, int $by, int $bm, int $ey, int $em): void
    {
        $V18 = '; VUK md. 18';
        $ceyrek = [1 => 'Ocak–Mart', 'Nisan–Haziran', 'Temmuz–Eylül', 'Ekim–Aralık'];
        for ([$y, $m] = $ayEkle($by, $bm, -2); $y * 12 + $m <= $ey * 12 + $em; [$y, $m] = $ayEkle($y, $m, 1)) {
            [$sy, $sm] = $ayEkle($y, $m, 1);
            $don = Takvim::donem($y, $m);
            $ayAd = Takvim::AYLAR[$m];
            $sonGunNo = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');

            // ÖTV (I) sayılı liste: 1–15 dönemi aynı ayın 25'i, 16–ay sonu dönemi izleyen ayın 10'u (4760 s.K. md. 14 ve 15)
            $otvKaynak = '4760 sayılı ÖTV Kanunu md. 14 (vergilendirme dönemi ve beyan) ve md. 15 (ödeme)' . $V18;
            $g = Takvim::sonGun($y, $m, 25);
            $add($g['asil'], $g['son'], "ÖTV (I) sayılı liste beyannamesi (1–15 {$ayAd} {$y})", 'Akaryakıt, LPG ve doğal gaz gibi (I) sayılı listedeki malların ayın ilk 15 günlük dönemine ait özel tüketim vergisinin beyanı ve ödemesi için son gün.',
                'otv', 'otv-hesaplama', $otvKaynak, 80);
            $g = Takvim::sonGun($sy, $sm, 10);
            $add($g['asil'], $g['son'], "ÖTV (I) sayılı liste beyannamesi (16–{$sonGunNo} {$ayAd} {$y})", 'Akaryakıt, LPG ve doğal gaz gibi (I) sayılı listedeki malların ayın 16\'sından son gününe kadarki dönemine ait özel tüketim vergisinin beyanı ve ödemesi için son gün.',
                'otv', 'otv-hesaplama', $otvKaynak, 80);

            // İzleyen ayın 15'i: ÖTV (II) tescile tabi olmayan, (III), (IV); BSMV; ÖİV; KKDF
            $g = Takvim::sonGun($sy, $sm, 15);
            $add($g['asil'], $g['son'], "ÖTV (II) sayılı liste beyannamesi — kayıt ve tescile tabi olmayan araçlar ({$don})", 'Kayıt ve tescile tabi olmayan (II) sayılı listedeki taşıtların (ör. iş makineleri) özel tüketim vergisinin beyanı ve ödemesi. Tescile tabi araçlarda vergi tescilden önce ödenir; takvimde yer almaz.',
                'otv', 'otv-hesaplama', $otvKaynak, 81);
            $add($g['asil'], $g['son'], "ÖTV (III) sayılı liste beyannamesi ({$don})", 'Alkollü ve alkolsüz içecekler ile tütün mamullerinin özel tüketim vergisinin beyanı ve ödemesi için son gün.',
                'otv', 'otv-hesaplama', $otvKaynak, 82);
            $add($g['asil'], $g['son'], "ÖTV (IV) sayılı liste beyannamesi ({$don})", 'Dayanıklı tüketim malları ve diğer (IV) sayılı listedeki malların özel tüketim vergisinin beyanı ve ödemesi için son gün.',
                'otv', 'otv-hesaplama', $otvKaynak, 83);
            $add($g['asil'], $g['son'], "Banka ve sigorta muameleleri vergisi (BSMV) ({$don})", 'Bankalar, sigorta şirketleri ve sarraflar gibi BSMV mükelleflerinin beyanı ve ödemesi için son gün.',
                'bsmv', '', '6802 sayılı Gider Vergileri Kanunu md. 28–33 (BSMV; izleyen ayın 15\'i)' . $V18, 84);
            $add($g['asil'], $g['son'], "KKDF kesinti bildirimi ve ödemesi ({$don})", 'Kredi kullandıran bankalar ve finansman şirketlerinin kesinti yaptıkları Kaynak Kullanımını Destekleme Fonu tutarlarının bildirimi ve ödemesi için son gün.',
                'kkdf', '', '88/12944 sayılı Bakanlar Kurulu Kararı (KKDF; bildirim izleyen ayın 15\'i)' . $V18, 85);
            $add($g['asil'], $g['son'], "Özel iletişim vergisi (ÖİV) ({$don})", 'Elektronik haberleşme hizmeti verenlerin özel iletişim vergisinin beyanı ve ödemesi için son gün.',
                'oiv', '', '6802 sayılı Gider Vergileri Kanunu md. 39 (ÖİV; izleyen ayın 15\'i)' . $V18, 86);

            // Şans oyunları vergisi: izleyen ayın 20'si
            $g = Takvim::sonGun($sy, $sm, 20);
            $add($g['asil'], $g['son'], "Şans oyunları vergisi beyannamesi ({$don})", 'Şans oyunu düzenleyenlerin (5602 sayılı Kanun kapsamı) şans oyunları vergisinin beyanı ve ödemesi için son gün.',
                'sov', '', '5602 sayılı Kanun (şans oyunları vergisi; izleyen ayın 20\'si)' . $V18, 87);

            // Konaklama vergisi: izleyen ayın 26'sı
            $g = Takvim::sonGun($sy, $sm, 26);
            $add($g['asil'], $g['son'], "Konaklama vergisi beyannamesi ({$don})", 'Otel, pansiyon ve benzeri konaklama tesislerinin konaklama vergisinin beyanı ve ödemesi için son gün.',
                'konaklama', 'konaklama-vergisi-hesaplama', '6802 sayılı Gider Vergileri Kanunu md. 34 (7194 s.K. ile eklenen konaklama vergisi; izleyen ayın 26\'sı)' . $V18, 88);

            // İzleyen ayın son günü: dijital hizmet vergisi, turizm payı (aylık; üç aylık dönem verenler çeyrek sonrası ay)
            $g = Takvim::sonGun($sy, $sm, 0);
            $add($g['asil'], $g['son'], "Dijital hizmet vergisi beyannamesi ({$don})", 'Dijital hizmet sağlayıcılarının (reklam, içerik, aracılık platformları) dijital hizmet vergisinin beyanı ve ödemesi için son gün.',
                'dhv', '', '7194 sayılı Kanun md. 6 (dijital hizmet vergisi; izleyen ayın son günü)' . $V18, 89);
            // Haberleşme vergisi (belediye vergisi): bir ayda tahsil edilen ücretlere isabet eden vergi, izleyen ayın sonuna kadar
            $add($g['asil'], $g['son'], "Haberleşme vergisi beyannamesi ({$don})", 'Belediye sınırları içinde tahsil edilen telefon, teleks, faks ve data ücretleri üzerinden alınan haberleşme vergisinin ilgili belediyeye beyanı ve ödemesi için son gün. Kanuna göre mükellef bu ücretleri tahsil eden Posta Telgraf Telefon İdaresidir; aboneler ve diğer işletmeler beyan etmez.',
                'haberlesme', '', '2464 sayılı Belediye Gelirleri Kanunu md. 29–33 (tahsilatı izleyen ayın sonu)' . $V18, 92);
            $ucAy = in_array($m, [3, 6, 9, 12], true);
            $add($g['asil'], $g['son'], "Turizm payı beyannamesi ({$don})", 'Kurumlar vergisi mükelleflerinin aylık turizm payı beyanı ve ödemesi için son gün.'
                . ($ucAy ? ' Üç aylık beyan eden diğer mükellefler ' . $ceyrek[intdiv($m, 3)] . ' ' . $y . ' dönemini de bu tarihte beyan eder.' : ''),
                'turizm', '', '7183 sayılı Kanun md. 6 (turizm payı; aylık ya da üç aylık dönemi izleyen ayın son günü)' . $V18, 90);
            if ($ucAy) {
                $add($g['asil'], $g['son'], 'Geri kazanım katılım payı beyannamesi (' . $ceyrek[intdiv($m, 3)] . ' ' . $y . ')', 'Plastik poşet, ambalaj, lastik, pil, elektrikli eşya ve benzeri ürünleri piyasaya sürenlerin üç aylık geri kazanım katılım payı beyanı ve ödemesi için son gün.',
                    'gkkp', '', '2872 sayılı Çevre Kanunu ek md. 11 (üç aylık dönemi izleyen ayın son günü)' . $V18, 91);
            }
        }

        // Yerel asgari tamamlayıcı kurumlar vergisi (KVK ek md. 10/3; 7524 s.K.): takvim yılı hesap dönemi için izleyen yılın Aralık ayı
        // (1–31 Aralık). İlk hesap dönemi 2024 (son gün 31.12.2025). Geçici md. 17/1-b'deki 18 aylık ilk yıl süresi yalnız KÜRESEL vergi
        // (ek md. 8) içindir. Bir önceki yıldan başlanır: 31 Aralık tatile denk gelirse son gün Ocak'a kayabilir.
        for ($Y = max($by - 1, 2025); $Y <= $ey; $Y++) {
            $hd = $Y - 1;
            $g = Takvim::sonGun($Y, 12, 0);
            $add($g['asil'], $g['son'], "{$hd} hesap dönemi yerel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi",
                'Yalnız konsolide hasılatı, önceki dört hesap döneminin en az ikisinde 750 milyon avro karşılığı Türk lirasını aşan çok uluslu işletme gruplarının Türkiye\'deki bağlı işletmelerini ilgilendirir; diğer kurumların bu beyannameyle yükümlülüğü yoktur. '
                . "Takvim yılı hesap döneminde beyan ve ödeme 1–31 Aralık {$Y} arasında yapılır; özel hesap döneminde süre farklıdır.",
                'yakv', '', '5520 sayılı KVK ek md. 1, 9 ve 10/3 (7524 s.K.; hesap döneminin kapandığı ayı izleyen on ikinci ayın son günü)' . $V18, 64);
        }

        // Küresel asgari tamamlayıcı kurumlar vergisi (KVK ek md. 7–8; Yerel ve Küresel ATV Uygulama Genel Tebliği, RG 26.12.2025/33119,
        // bölüm 10.1.4 ve 12.2): hesap dönemini izleyen 15. ayın son günü (takvim yılında iki yıl sonrasının 31 Mart'ı). Geçici md. 17/1-b:
        // 2024 hesap dönemi ve ilk kez beyanname verecek mükellefler için 18. ayın son günü (30 Haziran). Bilgi beyannamesi beyannamenin
        // ekidir (ek md. 8/5) — ayrı tarih yok. Aynı dönem için iki kayıt: başlıklar "(genel süre)" / "(ilk kez beyanname verenler)".
        $kakvKim = 'Yalnız konsolide hasılatı önceki dört hesap döneminin en az ikisinde 750 milyon avroyu aşan çok uluslu grupların Türkiye\'deki ana ve bağlı işletmelerini ilgilendirir; diğer kurumların yükümlülüğü yoktur. ';
        $kakvEk = 'Bilgi beyannamesi bu beyannamenin ekinde verilir. Takvim yılı hesap dönemine göredir; özel hesap döneminde süre farklıdır.';
        $kakvKaynak = '5520 sayılı KVK ek md. 1, 7, 8/4–5 ve geçici md. 17/1-b (7524 s.K.); Yerel ve Küresel Asgari Tamamlayıcı KV Uygulama Genel Tebliği (RG 26.12.2025) 10.1.4' . $V18;
        // Mali tatil (1–20 Temmuz) bu vergiye uygulanıp uygulanmadığı doğrulanmadı: 30 Haziran hafta sonuna düşüp Temmuz'a kayarsa teyit notu
        $kakvTatil = static fn (array $g): array => $g['son']->format('m-d') >= '07-01' && $g['son']->format('m-d') <= '07-20' ? [self::MALI_TATIL] : [];
        for ($Y = max($by, 2026); $Y <= $ey; $Y++) {
            $hd = $Y - 2;
            $ilk = Takvim::sonGun($Y, 6, 0);
            if ($hd === 2024) {
                $add($ilk['asil'], $ilk['son'], '2024 hesap dönemi küresel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi',
                    $kakvKim . 'İlk hesap dönemi 2024 için tüm mükelleflere 18 ay süre tanınmıştır (KVK geçici md. 17/1-b). ' . $kakvEk,
                    'kakv', '', $kakvKaynak, 65, $kakvTatil($ilk));
                continue;
            }
            $gen = Takvim::sonGun($Y, 3, 0);
            $add($gen['asil'], $gen['son'], "{$hd} hesap dönemi küresel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi (genel süre)",
                $kakvKim . 'Hesap dönemini izleyen 15. ayın son günü. Bu vergi için ilk kez beyanname verecek mükelleflerin son günü '
                . Takvim::tarihKisa($ilk['son']) . ' (ayrı kayıt). ' . $kakvEk,
                'kakv', '', $kakvKaynak, 65);
            $add($ilk['asil'], $ilk['son'], "{$hd} hesap dönemi küresel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi (ilk kez beyanname verenler)",
                $kakvKim . 'Bu vergi için ilk kez beyanname verecek mükellefler: hesap dönemini izleyen 18. ayın son günü (KVK geçici md. 17/1-b). Daha önce beyanname vermiş olanlar için son gün '
                . Takvim::tarihKisa($gen['son']) . '. ' . $kakvEk,
                'kakv', '', $kakvKaynak, 65, $kakvTatil($ilk));
        }

        // 7440 sayılı Kanun yapılandırma taksitleri (md. 9/1-b): ilk taksit 30.6.2023, diğerleri bu tarihi izleyen aylık dönemlerde, en çok
        // 48 eşit taksit → n. taksit Haziran 2023 + (n − 1). ayın son günü; 48. (son) taksit Mayıs 2027. Cumhurbaşkanı Kararı 7300 (RG
        // 26.5.2023) YALNIZ ilk taksiti 31.7.2023'e uzattı (diğer taksitler değişmedi). Son gün resmî tatile rastlarsa izleyen ilk iş günü
        // (md. 9/2; GİB hafta sonunu da kaydırıyor: 31.05.2025 Cumartesi → 24. taksit 02.06.2025). GİB vergi takvimi numaralandırması aynı
        // (20. taksit Ocak 2025, 43. taksit Aralık 2026). Deprem bölgesi (md. 9/19, mücbir sebep) ve 120 taksitli planlar ayrı takvimdedir.
        $y7440Kaynak = '7440 sayılı Kanun md. 9/1-b (ilk taksit 30.6.2023, aylık dönemlerde en çok 48 taksit), 9/2 ve 9/6; Cumhurbaşkanı Kararı 7300 (RG 26.5.2023)';
        $y7440Ek = Takvim::tarihKisa(Takvim::sonGun(2027, 6, 0)['son']);
        for ($n = 1; $n <= 48; $n++) {
            [$ty, $tm] = $n === 1 ? [2023, 7] : $ayEkle(2023, 6, $n - 1);
            if ($ty * 12 + $tm < $by * 12 + $bm - 1 || $ty * 12 + $tm > $ey * 12 + $em) {
                continue; // aralık dışı ay (kaydırma payıyla bir önceki ay dahil); bayramı tanımsız yıllara dokunulmaz
            }
            $g = Takvim::sonGun($ty, $tm, 0);
            // Kaydırma notu kanunun kendi hükmüyle (md. 9/2); asil = son verilerek genel VUK md. 18 notu bastırılır (yarım gün notu kalır)
            $kay = $g['asil'] != $g['son'] ? [str_replace('(VUK md. 18)', '(7440 s.K. md. 9/2)', Takvim::kaymaNotu($g['asil'], $g['son']))] : [];
            $add($g['son'], $g['son'], '7440 sayılı Kanun yapılandırması ' . $n . '. ' . ($n === 48 ? '(son) ' : '') . 'taksit ödemesi',
                '7440 sayılı Kanunla yapılandırılan borçlarını (vergi, SGK primi, idari para cezası vb.) 48 taksitle ödeyenlerin ' . $n . '. taksiti için son gün'
                . ($n === 1 ? ' (Cumhurbaşkanı Kararıyla 31 Temmuz 2023\'e uzatıldı)' : '') . ($n > 36 ? '; daha az taksit seçenlerin ödemeleri bitmiştir' : '') . '. '
                . 'Bir takvim yılında üçten fazla taksit süresinde ödenmezse ya da süresinde ödenmeyen taksitler son taksiti izleyen ayın sonuna ('
                . $y7440Ek . ') kadar geç ödeme zammıyla ödenmezse yapılandırmadan yararlanma hakkı kaybedilir. '
                . 'Deprem nedeniyle mücbir sebep kapsamındaki mükelleflerin ve 120 taksit seçebilen belediye ve spor kulüplerinin ödeme tarihleri farklıdır; ödeme planına bakın.',
                'yapilandirma', '', $y7440Kaynak, 55, $kay);
        }

        for ($Y = $by; $Y <= $ey; $Y++) {
            // Değerli konut vergisi: beyan Şubat 20, taksitler Şubat ve Ağustos sonu
            $dkKaynak = '1319 sayılı Emlak Vergisi Kanunu mükerrer md. 42–49 (7194 s.K. ile eklenen değerli konut vergisi)' . $V18;
            $g = Takvim::sonGun($Y, 2, 20);
            $add($g['asil'], $g['son'], "{$Y} yılı değerli konut vergisi beyannamesi", 'Bina vergi değeri yılı eşiğini aşan konutların (tek konut muafiyeti dışındakiler) değerli konut vergisi beyannamesinin verilmesi için son gün.',
                'diger', 'degerli-konut-vergisi-hesaplama', $dkKaynak, 61);
            foreach ([[2, '1. taksit'], [8, '2. taksit']] as [$ay, $tk]) {
                $g = Takvim::sonGun($Y, $ay, 0);
                $add($g['asil'], $g['son'], "{$Y} yılı değerli konut vergisi {$tk}", 'Beyan edilen değerli konut vergisinin ' . ($ay === 2 ? 'birinci' : 'ikinci') . ' taksitinin ödenmesi için son gün.',
                    'diger', 'degerli-konut-vergisi-hesaplama', $dkKaynak, 61);
            }
            // Veraset ve intikal vergisi taksitleri: Mayıs ve Kasım
            foreach ([[5, 'Mayıs'], [11, 'Kasım']] as [$ay, $ad]) {
                $g = Takvim::sonGun($Y, $ay, 0);
                $add($g['asil'], $g['son'], "Veraset ve intikal vergisi taksiti ({$ad} {$Y})", 'Tahakkuk eden veraset ve intikal vergisinin üç yılda altı taksitle ödenen taksitlerinden ' . $ad . ' dönemine ait olanın ödenmesi için son gün.',
                    'diger', 'veraset-ve-intikal-vergisi-hesaplama', '7338 sayılı Veraset ve İntikal Vergisi Kanunu md. 18 (her yıl Mayıs ve Kasım)' . $V18, 62);
            }
            // Defter tasdiki: kullanılacağı yıldan önceki son ay (Aralık)
            $g = Takvim::sonGun($Y, 12, 31);
            $sonraki = $Y + 1;
            $add($g['asil'], $g['son'], "{$sonraki} yılında kullanılacak defterlerin açılış tasdiki", 'Kâğıt ortamda tutulan yevmiye, envanter, işletme ve serbest meslek kazanç defterleri gibi tasdike tabi defterlerin notere (ya da ilgili kuruma) açılış onayı için son gün. e-Defter kullananlar bu yükümlülük dışındadır.',
                'defter', '', 'VUK md. 220–221 (kullanılacağı yıldan önce gelen son ay); 6102 sayılı TTK md. 64/3' . $V18, 63);
        }
    }
}
