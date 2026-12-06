<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Core\RateLimit;
use App\Core\Rapor\Donem;
use App\Core\Rapor\RaporPdf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\Kayit;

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
            try {
                self::aktar($db);
            } catch (\Throwable $e) {
                Logger::error('PDF rapor: ziyaretçi kuyruğu aktarılamadı (' . Depo::hataOzeti($e) . ')');
            }
            try {
                $bekliyor = self::ziyaretciBekliyor($d, $db);
            } catch (\Throwable $e) {
                $bekliyor = false; // tablo yok vb.: rapor oluşturma aşağıda aynı hatayı yakalar ve Türkçe iletir
            }
            if ($bekliyor) {
                $this->hata($req, $tur, $girdi, self::BEKLIYOR);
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

    /** Kuyruğu aktarır; aktarım kilidi başkasındaysa en çok KILIT_BEKLE sn yoklar (Depo::kilitle beklemeli kipinin süre sınırı yok). */
    private static function aktar(Database $db): void
    {
        $son = microtime(true) + self::KILIT_BEKLE;
        while (!Depo::kilitle(false)) {
            if (microtime(true) >= $son) {
                return;
            }
            usleep(200000);
        }
        try {
            Depo::aktar($db); // kilit bu süreçte: iç içe alınır (Depo::kilitle derinlik sayacı)
        } finally {
            Depo::birak();
        }
    }

    /**
     * Dönemin ziyaretçi verisi henüz kesinleşmedi mi? (1) Dönemin son gününe ya da öncesine ait aktarılmamış kuyruk dosyası (.hata ve
     * Depo'nun artık beklemediği KUYRUK_EN_ESKI_GUN'den eski dosyalar hariç) ya da (2) ayrıntı kaydı olan son gün henüz özetlenmemiş
     * (günlük özet sırayla ilerler: son özetlenen gün < dönemin son günü ve o güne kadar ayrıntı var). Kayıt hiç yoksa ya da dönem
     * ayrıntı saklama süresinden eskiyse bekleme yok. Dosya adları Depo/Kayit gibi uygulama saat dilimiyle (Europe/Istanbul) okunur.
     */
    public static function ziyaretciBekliyor(Donem $d, Database $db): bool
    {
        $tz = new \DateTimeZone(Donem::SAAT_DILIMI);
        foreach (glob(Kayit::dizin() . '/kuyruk-*') ?: [] as $f) {
            if (!preg_match('/kuyruk-(\d{12})\.jsonl(?:\.isleniyor)?$/', $f, $m)) {
                continue; // .hata (kenara alınmış) ya da tanınmayan ad
            }
            $t = \DateTimeImmutable::createFromFormat('!YmdHi', $m[1], $tz);
            if ($t !== false && $t->getTimestamp() >= $d->simdi - Depo::KUYRUK_EN_ESKI_GUN * 86400 && $t->format('Y-m-d') <= $d->bit) {
                return true;
            }
        }
        $ilk = $db->value('SELECT MIN(zaman) FROM ' . Depo::TABLO);
        if ($ilk === null || $ilk === false || substr((string) $ilk, 0, 10) > $d->bit) {
            return false;
        }
        $son = $db->value('SELECT MAX(gun) FROM ' . Depo::GUNLUK . " WHERE boyut = 'toplam'");
        return $son === null || $son === false || (string) $son < $d->bit;
    }

    /**
     * Panele dönüş (#rapor-pdf): Türkçe uyarı ve girilen dönem tek seferlik oturum iletisiyle (Session::flash) taşınır; uyarı formun
     * hemen üstünde (role="alert") gösterilir — sayfa üstündeki genel ileti alanı, çapa formun yanına kaydırdığı için görünmezdi.
     */
    private function hata(Request $req, string $tur, array $girdi, string $mesaj): never
    {
        Session::flash(self::GIRDI, array_map(static fn (string $s): string => mb_substr($s, 0, 20), $girdi)
            + ['hata' => 'PDF rapor indirilemedi: ' . $mesaj, 'tur' => $tur]);
        $this->redirect(self::geri($req, $tur));
    }
}
