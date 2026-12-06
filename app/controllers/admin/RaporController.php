<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Health;
use App\Core\Logger;
use App\Core\RateLimit;
use App\Core\Rapor\Donem;
use App\Core\Rapor\RaporPdf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Ziyaretci\Depo;

/**
 * Yönetim → anonim PDF rapor indirme (docs/planlar/pdf-rapor/D3.md). Üç uç, hepsi GET (yan etkisi yalnız işlem kaydı ve — ziyaretçi
 * verisinde — panelle aynı kuyruk aktarımı), uzantısız (canlı nginx .json/.md… uzantılı adresleri keser):
 *  - ziyaretciler/rapor-pdf          → ziyaretçi raporu  (izin 'ayar'; Yetki::YOLLAR 'ziyaretciler')
 *  - arama-kayitlari/rapor-pdf       → arama raporu      (izin 'seo';  Yetki::YOLLAR 'arama-kayitlari')
 *  - ziyaretciler/genel-rapor-pdf    → genel rapor       (izin 'ayar' VE 'seo'; yol izni 'ayar', 'seo' controller'da)
 * Sorgu: donem = son7|son30|son90|buay|gecenay|ozel (+ bas, bit YYYY-AA-GG); geçersiz dönemde PDF yerine panele dönüş + Türkçe uyarı
 * (girilen değerler formda korunur). Yönetici başına dakikada SINIR indirme (aşımda Türkçe 429 sayfası). Başarılı her indirme
 * audit_log 'rapor_pdf' (yalnız rapor türü + dönem; kişisel veri yok). CSRF yok: GET, durum değiştirmez.
 *
 * Veri tamlığı (QA m5, Faz D): dönem hiçbir zaman bugünü içermez (Donem), bu yüzden aktarım ZORLANMAZ (bu dakikanın dosyası bugüne
 * aittir). Ziyaretçi verisi gereken raporda önce bekleyen kuyruk aktarılır (aktarım kilidi için en çok KILIT_BEKLE sn beklenir; kilit
 * başkasındaysa — cron, panel, yeniden hesaplama — beklemeden geçilir), sonra ziyaretciBekliyor(): dönemin son gününe ait
 * aktarılmamış kuyruk dosyası varsa ya da o gün henüz özetlenmediyse PDF ÜRETİLMEZ, panelde "özetleniyor, birkaç dakika sonra deneyin"
 * denir. Böylece PDF'teki sayılar her zaman tamamlanmış günlerin kesin özetidir; "rapor anına kadar" gibi yanıltıcı ibare gerekmez.
 * Bakım turu (QA n4): bekleme nedeni sınıflandırılır (ziyaretciBekleme: aktarım sürüyor / kuyruk dosyası takılı ya da taşınamıyor /
 * gün henüz özetlenmedi / zaman damgası tutarsız). Kısa geçici durumda (< ESIK_DK) ileti yine "birkaç dakika"; kalıcı durumda neden,
 * gün ve "o güne kadar rapor" önerisi yazılır, panel Kurulum kontrolleri / Hata günlüğü bağlantısı gösterir. Neden kişisel veri
 * içermeden günlüğe yazılır (aynı neden + gün için SEYRELTME sn'de bir; kalıcı → ERROR, geçici → INFO).
 */
final class RaporController extends AdminController
{
    public const SINIR = 10;
    public const PENCERE = 60;
    /** Formda korunan girdinin oturum anahtarı (bir kez okunur). */
    public const GIRDI = 'rapor_pdf_girdi';
    /** Aktarım kilidi için en çok bekleme (sn): kısa bir panel/cron aktarımı bitsin; uzun iş (yeniden hesaplama) beklenmez. */
    public const KILIT_BEKLE = 3.0;
    public const BEKLIYOR = 'Ziyaretçi verileri şu an aktarılıp özetleniyor (seçilen dönemin son gününün kayıtları henüz işlenmedi). '
        . 'Birkaç dakika sonra yeniden deneyin.';
    /** Bekleme bu kadar dakikadan uzunsa (dosyanın dakikası / günün bitişi üzerinden) geçici değil kalıcı sayılır. */
    public const ESIK_DK = 30;
    /** Aynı bekleme nedeni (neden + gün) günlüğe en çok bu kadar saniyede bir yazılır. */
    public const SEYRELTME = 3600;
    /** Bekleme nedenleri (günlük ve testler için kısa Türkçe ad). */
    public const NEDENLER = [
        'aktarim' => 'aktarım sürüyor',
        'takili' => 'kuyruk dosyası takılı ya da taşınamıyor',
        'ozet' => 'gün henüz özetlenmedi',
        'zaman' => 'zaman damgası tutarsız',
    ];
    /** Tür => [gerekli izinler, dönüş sayfası, işlem kaydı adı] */
    public const TURLER = [
        'ziyaretci' => [['ayar'], 'ziyaretciler', 'Ziyaretçi raporu'],
        'arama' => [['seo'], 'arama-kayitlari', 'Arama raporu'],
        'genel' => [['ayar', 'seo'], 'ziyaretciler', 'Genel rapor'],
    ];

    public function ziyaretci(Request $req): void
    {
        $this->indir($req, 'ziyaretci');
    }

    public function arama(Request $req): void
    {
        $this->indir($req, 'arama');
    }

    public function genel(Request $req): void
    {
        $this->indir($req, 'genel');
    }

    /** Genel rapor formu iki sayfada da bulunur: hata olursa formun bulunduğu sayfaya dönülür (yalnız bu iki değer). */
    private static function geri(Request $req, string $tur): string
    {
        $yol = self::TURLER[$tur][1];
        if ($tur === 'genel' && $req->str('kaynak') === 'arama-kayitlari') {
            $yol = 'arama-kayitlari';
        }
        return admin_path($yol) . '#rapor-pdf';
    }

    private function indir(Request $req, string $tur): void
    {
        [$izinler, , $ad] = self::TURLER[$tur];
        foreach ($izinler as $izin) {
            $this->requirePermission($izin);
        }
        $girdi = ['donem' => $req->str('donem'), 'bas' => $req->str('bas'), 'bit' => $req->str('bit')];

        $u = Auth::user();
        if (!RateLimit::hit('rapor_pdf|' . (int) ($u['id'] ?? 0), self::SINIR, self::PENCERE)) {
            $this->view('admin/ziyaretciler/rapor-sinir', ['geri' => self::geri($req, $tur), 'sinir' => self::SINIR], 429);
            return;
        }

        try {
            $d = Donem::coz($girdi);
        } catch (\InvalidArgumentException $e) {
            $this->hata($req, $tur, $girdi, $e->getMessage());
        }

        if ($tur !== 'arama') {
            // Bekleyen kuyruk aktarılır (zorlamasız: dönem dünde biter). Aktarım hatası burada raporu durdurmaz; tamlık denetimi karar verir.
            $db = Database::instance();
            $denendi = false;
            try {
                $denendi = self::aktar($db);
            } catch (\Throwable $e) {
                $denendi = true; // kilit bizdeydi, aktarım hata verdi: kalan dosya/özetlenmemiş gün geçici sayılmaz
                Logger::error('PDF rapor: ziyaretçi kuyruğu aktarılamadı (' . Depo::hataOzeti($e) . ')');
            }
            try {
                $bekleme = self::ziyaretciBekleme($d, $db, $denendi);
            } catch (\Throwable $e) {
                $bekleme = null; // tablo yok vb.: rapor oluşturma aşağıda aynı hatayı yakalar ve Türkçe iletir
            }
            if ($bekleme !== null) {
                self::beklemeGunlugu($bekleme, $tur, $d);
                $this->hata($req, $tur, $girdi, self::beklemeIletisi($bekleme), $bekleme['kalici'] ? $bekleme['neden'] : '');
            }
        }

        try {
            $pdf = match ($tur) {
                'ziyaretci' => RaporPdf::ziyaretci($d),
                'arama' => RaporPdf::arama($d),
                default => RaporPdf::genel($d),
            };
        } catch (\Throwable $e) {
            Logger::error('PDF rapor oluşturulamadı (' . $tur . '): ' . $e->getMessage());
            $this->hata($req, $tur, $girdi, 'Rapor oluşturulamadı: veriler okunamadı. Veritabanı güncellemesini (Kod ile eşitle → Veritabanı) denetleyin.');
        }

        Audit::log('rapor_pdf', $ad . ' PDF: ' . $d->etiket, null, 'rapor: ' . $tur,
            [['dönem', '—', $d->ad() . ' (' . $d->bas . ' – ' . $d->bit . ')']]);
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow');
        Response::download($pdf, RaporPdf::dosyaAdi($tur, $d), 'application/pdf');
    }

    /**
     * Kuyruğu aktarır; aktarım kilidi başkasındaysa en çok KILIT_BEKLE sn yoklar (Depo::kilitle beklemeli kipinin süre sınırı yok).
     * @return bool kilit alındı ve aktarım bu istekte yapıldı (false: başka bir aktarım/yeniden hesaplama sürüyor)
     */
    private static function aktar(Database $db): bool
    {
        $son = microtime(true) + self::KILIT_BEKLE;
        while (!Depo::kilitle(false)) {
            if (microtime(true) >= $son) {
                return false;
            }
            usleep(200000);
        }
        try {
            Depo::aktar($db); // kilit bu süreçte: iç içe alınır (Depo::kilitle derinlik sayacı)
        } finally {
            Depo::birak();
        }
        return true;
    }

    /** Dönemin ziyaretçi verisi henüz kesinleşmedi mi? (ziyaretciBekleme !== null; eski imza, testler) */
    public static function ziyaretciBekliyor(Donem $d, Database $db): bool
    {
        return self::ziyaretciBekleme($d, $db) !== null;
    }

    /**
     * Dönemin ziyaretçi verisi henüz kesinleşmediyse nedeni, kesinse null. Bekleme: (1) dönemin son gününe ya da öncesine ait
     * aktarılmamış kuyruk dosyası (Health::ziyaretciKuyrugu: .hata ve Depo'nun artık beklemediği KUYRUK_EN_ESKI_GUN'den eski dosyalar
     * hariç) ya da (2) ayrıntı kaydı olan son gün henüz özetlenmemiş (günlük özet sırayla ilerler). Kayıt hiç yoksa ya da dönem ayrıntı
     * saklama süresinden eskiyse bekleme yok. Neden:
     *  - zaman:   yarım aktarım dosyasının (.isleniyor) değişiklik zamanı Health::KUYRUK_ILERI_SN'den fazla ileride (Depo onu o zamana dek
     *             yeniden denemez) — kalıcı;
     *  - aktarim: aktarım bu istekte yapılamadı (kilit başkasında: cron/panel/yeniden hesaplama sürüyor) ya da bekleyen dosya ESIK_DK'dan
     *             yeni (gece yarısından hemen sonra dünün son dakikaları) — geçici;
     *  - takili:  aktarım bu istekte yapıldı ama ESIK_DK'dan eski dosya kuyrukta kaldı (taşınamıyor: izin/sahiplik/değiştirilemez dosya,
     *             ya da silinemeyen yarım aktarım) — kalıcı;
     *  - ozet:    kuyruk boş ama gün özetlenmemiş (aktarım yapıldıysa ve gün ESIK_DK'dan önce bittiyse kalıcı: özet üretilemiyor;
     *             aktarım yapılamadıysa "aktarim").
     * $aktarimDenendi = false: aktarım kilidi alınamadı (yalnız indir() bilir; varsayılan true = dosyalar zaten aktarılmaya çalışıldı).
     * @return array{neden: string, kalici: bool, gun: string, sayi: int, dosya: string, yasDk: int}|null
     *   gun = takılan ilk gün (o gün ve sonrası özetlenmez), sayi/dosya = bekleyen kuyruk dosyası sayısı / en eskisinin adı, yasDk = bekleme süresi
     */
    public static function ziyaretciBekleme(Donem $d, Database $db, bool $aktarimDenendi = true): ?array
    {
        $simdi = $d->simdi;
        $esik = self::ESIK_DK * 60;
        $dosyalar = array_values(array_filter(Health::ziyaretciKuyrugu($simdi), static fn (array $k): bool => $k['gun'] <= $d->bit));
        if ($dosyalar) {
            $en = $dosyalar[0];
            $yas = max(0, $simdi - ($en['dk'] + 60)); // dosyanın dakikası bittiğinden beri
            $ileri = array_filter($dosyalar, static fn (array $k): bool => $k['isleniyor'] && $k['mtime'] > $simdi + Health::KUYRUK_ILERI_SN);
            $neden = $ileri ? 'zaman' : (!$aktarimDenendi || $yas < $esik ? 'aktarim' : 'takili');
            return ['neden' => $neden, 'kalici' => $neden !== 'aktarim', 'gun' => $en['gun'], 'sayi' => count($dosyalar), 'dosya' => $en['ad'],
                'yasDk' => intdiv($yas, 60)];
        }
        $ilk = $db->value('SELECT MIN(zaman) FROM ' . Depo::TABLO);
        if ($ilk === null || $ilk === false || substr((string) $ilk, 0, 10) > $d->bit) {
            return null;
        }
        $son = $db->value('SELECT MAX(gun) FROM ' . Depo::GUNLUK . " WHERE boyut = 'toplam'");
        if ($son !== null && $son !== false && (string) $son >= $d->bit) {
            return null;
        }
        $tz = new \DateTimeZone(Donem::SAAT_DILIMI);
        $gun = substr((string) $ilk, 0, 10);
        if ($son !== null && $son !== false && $son !== '') {
            $gun = max($gun, (new \DateTimeImmutable((string) $son, $tz))->modify('+1 day')->format('Y-m-d'));
        }
        $yas = max(0, $simdi - (new \DateTimeImmutable($gun, $tz))->modify('+1 day')->getTimestamp());
        $neden = !$aktarimDenendi ? 'aktarim' : 'ozet';
        return ['neden' => $neden, 'kalici' => $neden === 'ozet' && $yas >= $esik, 'gun' => $gun, 'sayi' => 0, 'dosya' => '', 'yasDk' => intdiv($yas, 60)];
    }

    /** "45 dakikadır", "9 saattir", "3 gündür" */
    private static function sureMetni(int $dk): string
    {
        return match (true) {
            $dk < 120 => $dk . ' dakikadır',
            $dk < 48 * 60 => intdiv($dk, 60) . ' saattir',
            default => intdiv($dk, 1440) . ' gündür',
        };
    }

    /**
     * Panel iletisi: geçici beklemede BEKLIYOR ("birkaç dakika sonra"); kalıcıda neden, takılan gün, ne yapılacağı ve o güne kadarki dönem
     * için özel aralık önerisi. Yönetim yolu metne yazılmaz: bağlantıları (Kurulum kontrolleri, Hata günlüğü) panel parçası url ile basar.
     */
    public static function beklemeIletisi(array $b): string
    {
        if (!$b['kalici']) {
            return self::BEKLIYOR;
        }
        $tz = new \DateTimeZone(Donem::SAAT_DILIMI);
        $gun = Donem::tarihMetni($b['gun']);
        $onceki = (new \DateTimeImmutable($b['gun'], $tz))->modify('-1 day')->format('d.m.Y');
        $kalkar = ' Giderilmezse bu dosya, tarihinden ' . Depo::KUYRUK_EN_ESKI_GUN . ' gün sonra beklenmez (o dakikanın kayıtları rapora girmez).';
        $metin = match ($b['neden']) {
            'zaman' => 'Ziyaretçi kuyruğunda ' . $gun . ' gününe ait yarım kalmış bir aktarım dosyasının değişiklik zamanı ileri bir tarihte '
                . '(sunucu saati kaymış olabilir); dosya o zamana kadar yeniden denenmez, bu gün özetlenmeden PDF üretilmez. Sunucu saatini denetleyin.' . $kalkar,
            'takili' => 'Ziyaretçi kuyruğunda ' . $gun . ' gününe ait, ' . self::sureMetni($b['yasDk']) . ' aktarılamayan kayıt dosyası var (dosya taşınamıyor '
                . 'ya da aktarımı yarıda kaldı); bu gün özetlenmeden PDF üretilmez. Ziyaretçi kuyruğu dosyalarının sahibini/yazma iznini kontrol edin.' . $kalkar,
            default => 'Ziyaretçi verisinin ' . $gun . ' günü ' . self::sureMetni($b['yasDk']) . ' özetlenemiyor (gün özeti üretilirken hata oluşuyor olabilir); '
                . 'bu gün özetlenmeden PDF üretilmez.',
        };
        return $metin . ' Bu bekleme sistem günlüğüne kaydedildi (dosya taşıma hatasının ayrıntısı günlükte yer almaz). O güne kadarki dönem için Özel aralıkta bitişi en geç ' . $onceki . ' seçebilirsiniz.';
    }

    /**
     * Bekleme nedenini günlüğe yazar (kalıcı → ERROR: panelin "Son 7 günde hata kaydı" sayısına girer; geçici → INFO). Kişisel veri yok:
     * yalnız neden, gün, kuyruk dosyası sayısı ve en eskisinin adı (dakika), süre, rapor türü, dönem. Aynı neden + gün SEYRELTME sn'de bir.
     */
    public static function beklemeGunlugu(array $b, string $tur, Donem $d): void
    {
        if (!RateLimit::hit('rapor_bekleme|' . $b['neden'] . '|' . $b['gun'], 1, self::SEYRELTME)) {
            return;
        }
        $ayrinti = $b['sayi'] > 0
            ? $b['sayi'] . ' kuyruk dosyası bekliyor (en eskisi ' . $b['dosya'] . ', ' . $b['yasDk'] . ' dakikadır)'
            : 'kuyruk boş, gün ' . $b['yasDk'] . ' dakika önce bitti';
        $metin = 'PDF rapor üretilmedi, ziyaretçi verisi bekleniyor — neden: ' . $b['neden'] . ' (' . (self::NEDENLER[$b['neden']] ?? '?') . ', '
            . ($b['kalici'] ? 'kalıcı' : 'geçici') . '); takılan gün ' . $b['gun'] . '; ' . $ayrinti . '; rapor ' . $tur . ', dönem ' . $d->bas . ' – ' . $d->bit
            . '. Aynı neden saatte en çok bir kez yazılır.';
        $b['kalici'] ? Logger::error($metin) : Logger::info($metin);
    }

    /**
     * Panele dönüş (#rapor-pdf): Türkçe uyarı ve girilen dönem tek seferlik oturum iletisiyle (Session::flash) taşınır; uyarı formun
     * hemen üstünde (role="alert") gösterilir — sayfa üstündeki genel ileti alanı, çapa formun yanına kaydırdığı için görünmezdi.
     * $neden (kalıcı bekleme nedeni) doluysa panel iletinin yanına Kurulum kontrolleri / Hata günlüğü bağlantılarını basar.
     */
    private function hata(Request $req, string $tur, array $girdi, string $mesaj, string $neden = ''): never
    {
        Session::flash(self::GIRDI, array_map(static fn (string $s): string => mb_substr($s, 0, 20), $girdi)
            + ['hata' => 'PDF rapor indirilemedi: ' . $mesaj, 'tur' => $tur, 'neden' => $neden]);
        $this->redirect(self::geri($req, $tur));
    }
}
