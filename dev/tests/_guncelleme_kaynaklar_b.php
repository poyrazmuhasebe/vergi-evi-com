<?php
declare(strict_types=1);

/**
 * Otomatik güncelleme — adaptör-b kaynakları (iş "OG"): Resmî Gazete fihristinden B sınıfı (YALNIZ ÖNERİ) gecikme zammı, tecil faizi,
 * yeniden değerleme ve C sınıfı değişiklik izleme (rg_izleme) + EVDS gizli ayarı. AĞ YOK: sahte İstemci + gerçek RG fikstürleri
 * (dev/tests/og-rg-fikstur/, windows-1254). dev/test-araclar.php yükler ($eq kullanılır). Test veritabanında değiştirilen değerler geri yüklenir.
 */

use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\GizliAyar;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\IzlemeKaynagi;
use App\Core\Guncelleme\KaynakKaydi;
use App\Core\Guncelleme\Kaynaklar\RgGecikmeZammi;
use App\Core\Guncelleme\Kaynaklar\RgIzleme;
use App\Core\Guncelleme\Kaynaklar\RgTecilFaizi;
use App\Core\Guncelleme\Kaynaklar\RgYenidenDegerleme;
use App\Core\Guncelleme\RgFihrist;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Yanit;
use App\Core\Guncelleme\Yonetici;
use App\Core\Settings;
use App\Core\Tools;

$db = Database::instance();
if (!Yonetici::tablolarHazir()) {
    $taslak = 'ozel-gelistirme-paketi/otomatik-guncelleme/altyapi/migration.php';
    if (!is_file($taslak)) {
        $eq('og-b: migration bulunamadı', false, true);
        return;
    }
    (require $taslak)['up']($db);
}
$fx = __DIR__ . '/og-rg-fikstur/';
$rgUrl = static fn (string $dosya): string => 'https://www.resmigazete.gov.tr/eskiler/' . substr($dosya, 0, 4) . '/' . substr($dosya, 4, 2) . '/' . $dosya;

/** Sahte istemci: yalnız verilen RG dosyaları (fikstür klasöründen) 200; RG'deki diğer adresler 404; $hata adresleri bağlantı hatası. */
$sahte = static function (array $dosyalar, array $hata = []) use ($fx, $rgUrl): Istemci {
    $harita = [];
    foreach ($dosyalar as $d) {
        $harita[$rgUrl($d)] = (string) file_get_contents($fx . $d);
    }
    return new class ($harita, array_map($rgUrl, $hata)) extends Istemci {
        public array $cagrilar = [];

        public function __construct(private array $harita, private array $hata)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            $this->cagrilar[] = $url;
            if (in_array($url, $this->hata, true)) {
                throw new IstemciHatasi('Bağlantı hatası (deneme).');
            }
            return isset($this->harita[$url]) ? new Yanit(200, $this->harita[$url], ['content-type' => 'text/html'], $url) : new Yanit(404, 'yok', [], $url);
        }
    };
};
$hazirla = static function (string $bugun): void {
    RgFihrist::$bugun = $bugun;
    RgFihrist::$onbellek = false;
    RgFihrist::sifirla();
};

try {
    // ------------------------------------------------------------ 1) Fihrist ayrıştırma (windows-1254, ilanlar atlanır, yalnız RG alanı)
    $k27 = RgFihrist::coz((string) file_get_contents($fx . '20261127.htm'), '2026-11-27');
    $basliklar = array_column($k27, 'baslik');
    $eq('og-b fihrist: 27.11.2026 → 27 düzenleme, ilan/döviz bağlantıları yok, Türkçe karakterler doğru', [
        count($k27), count(array_filter($k27, static fn ($k) => str_contains($k['url'], 'ilan'))),
        in_array('Tahsilat Genel Tebliği (Seri:C Sıra No:10)', $basliklar, true),
        $k27[0]['url'], $k27[0]['tarih'], str_starts_with($basliklar[0], 'Türkiye Cumhuriyeti, Pakistan İslam'),
    ], [27, 0, true, 'https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-4.pdf', '2026-11-27', true]);
    $eq('og-b fihrist: bağlantı denetimi (http→https, başka alan/.. /port reddedilir)', [
        RgFihrist::guvenliUrl('http://www.resmigazete.gov.tr/eskiler/2026/11/20261127-22.htm'),
        RgFihrist::guvenliUrl('https://evil.example/eskiler/x.htm'), RgFihrist::guvenliUrl('https://www.resmigazete.gov.tr/../etc/passwd'),
        RgFihrist::guvenliUrl('https://www.resmigazete.gov.tr:8443/x.htm'), RgFihrist::guvenliUrl('javascript:alert(1)'),
        RgFihrist::url('2026-11-27'),
    ], ['https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-22.htm', null, null, null, null, 'https://www.resmigazete.gov.tr/eskiler/2026/11/20261127.htm']);
    $sahteFihrist = '<html><body><a href="https://evil.example/x.htm">–– Gelir Vergisi Genel Tebliği (Seri No: 999)</a>'
        . '<a href="20261127-9.htm">–– Gelir Vergisi Genel Tebliği (Seri No: 340)</a><a href="20261127.pdf"><img src="x"></a></body></html>';
    $eq('og-b fihrist: başka alana bağlantı ve başlıksız bağlantı atlanır', array_column(RgFihrist::coz($sahteFihrist, '2026-11-27'), 'url'),
        ['https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-9.htm']);
    $eq('og-b izin listesi: RG alanı Istemci tarafından kabul edilir', (new Istemci())->dogrula(RgFihrist::url('2026-11-27')), 'resmigazete.gov.tr');

    // ------------------------------------------------------------ 2) Son günler: 404 boş, ağ hatası eksik, bütçe, istek içi önbellek
    $hazirla('2026-11-27');
    $h = $sahte(['20261127.htm'], ['20261125.htm']);
    $r = RgFihrist::sonGunler($h, 4);
    $eq('og-b son günler: bugün dolu, 404 gün boş, ağ hatası eksik', [array_keys($r['gunler']), count($r['gunler']['2026-11-27']), $r['gunler']['2026-11-26'], $r['eksik'],
        $r['hata'] !== ''], [['2026-11-27', '2026-11-26', '2026-11-24'], 27, [], ['2026-11-25'], true]);
    $once = count($h->cagrilar);
    RgFihrist::sonGunler($h, 4);
    $eq('og-b son günler: okunan günler yeniden istenmez (yalnız hatalı/404 gün)', count($h->cagrilar) - $once, 3);
    RgFihrist::sifirla();
    $r = RgFihrist::sonGunler($sahte(['20261127.htm']), 3, -1.0);
    $eq('og-b son günler: süre bütçesi dolunca yeni istek yapılmaz', [$r['gunler'], $r['eksik']], [[], ['2026-11-27', '2026-11-26', '2026-11-25']]);

    // ------------------------------------------------------------ 3) Kaynak kaydı ve sözleşme
    KaynakKaydi::ayarla(null);
    $hepsi = KaynakKaydi::hepsi();
    $bKodlar = ['rg_gecikme_zammi', 'rg_tecil_faizi', 'rg_yeniden_degerleme', 'rg_izleme'];
    $eksikArac = [];
    foreach ($bKodlar as $kod) {
        foreach (($hepsi[$kod] ?? null)?->araclar() ?? [] as $slug) {
            if (Tools::bySlug($slug) === null) {
                $eksikArac[] = $slug;
            }
        }
    }
    $eq('og-b kayıt: 4 kaynak bulunur, soyut taban listelenmez, hepsi yalnız öneri, araç slugları var', [
        array_values(array_intersect($bKodlar, array_keys($hepsi))), isset($hepsi['rg_kaynagi']),
        array_map(static fn ($k) => $hepsi[$k]->otomatikUygunMu(), $bKodlar), $eksikArac, $hepsi['rg_izleme'] instanceof IzlemeKaynagi, $hepsi['rg_izleme']->parametreler(),
    ], [$bKodlar, false, [false, false, false, false], [], true, []]);
    $parametreYok = [];
    foreach ($bKodlar as $kod) {
        foreach ($hepsi[$kod]->parametreler() as $p) {
            if ((new Depo())->tanim($p) === null) {
                $parametreYok[] = $p;
            }
        }
    }
    $eq('og-b kayıt: B kaynaklarının parametreleri Parametreler grubunda', $parametreYok, []);

    // ------------------------------------------------------------ 4) Gecikme zammı (başlıktan, öneri; onay/geri al; cron'da reddedilen yinelenmez)
    $eskiPv = $db->fetchAll("SELECT * FROM param_values WHERE skey IN ('gecikme_zammi_aylik', 'vergi_tecil_faizi', 'sgk_tecil_faizi') AND valid_from = '2026-11-27'");
    $eskiTar = (string) $db->value("SELECT svalue FROM settings WHERE skey = 'gecikmezammi_oran_tarihcesi'");
    $eskiYd = (string) $db->value("SELECT svalue FROM settings WHERE skey = 'yeniden_degerleme_oranlari'");
    $eskiYdPv = $db->fetchAll("SELECT * FROM param_values WHERE skey = 'yeniden_degerleme_oranlari'");
    $db->delete('param_values', "skey IN ('gecikme_zammi_aylik', 'vergi_tecil_faizi', 'sgk_tecil_faizi') AND valid_from = '2026-11-27'");
    $tar = json_decode($eskiTar, true);
    $tar = array_values(array_filter(is_array($tar) ? $tar : [], static fn ($s) => ($s[0] ?? '') < '2026-11-27'));
    $db->update('settings', ['svalue' => json_encode($tar)], "skey = 'gecikmezammi_oran_tarihcesi'", []);
    Depo::onbellekTemizle();
    $tarSimdi = static fn (): string => (string) $db->value("SELECT svalue FROM settings WHERE skey = 'gecikmezammi_oran_tarihcesi'");
    $tarOnce = $tarSimdi();

    $hazirla('2026-11-29');
    $gz = new RgGecikmeZammi();
    $y = new Yonetici($sahte(['20261127.htm']), [$gz], null, '2026-11-29');
    $r = $y->sorgula('rg_gecikme_zammi', true, 'panel', 0);
    $degs = array_column($r['degisiklikler'], null, 'param');
    $eq('og-b gecikme zammı: başlıktan %3,2 → iki öneri (dönem + tarihçe), uygula=true olsa da yazılmaz', [
        $r['durum'], $r['uygulandi'], $r['onay_bekliyor'], $degs['gecikme_zammi_aylik']['yeni'] ?? null, $degs['gecikme_zammi_aylik']['valid_from'] ?? null,
        $degs['gecikmezammi_oran_tarihcesi']['anahtar'] ?? null, $degs['gecikmezammi_oran_tarihcesi']['yeni'] ?? null,
        $degs['gecikme_zammi_aylik']['guvenli'] ?? null, str_contains($degs['gecikme_zammi_aylik']['neden'] ?? '', 'yürürlük'), str_contains($degs['gecikme_zammi_aylik']['aciklama'] ?? '', '12028'),
        $db->value("SELECT svalue FROM param_values WHERE skey = 'gecikme_zammi_aylik' AND valid_from = '2026-11-27'"), $tarSimdi() === $tarOnce,
    ], ['guncelleme_var', false, true, '3.2', '2026-11-27', '2026-11-27', '["2026-11-27",3.2]', false, true, true, null, true]);
    $o = $y->oneriOnayla((int) $r['gecmis_id'], 0);
    Depo::onbellekTemizle();
    $eq('og-b gecikme zammı: onay → dönem değeri + tarihçe satırı yazılır', [$o['onay_durumu'],
        (string) $db->value("SELECT svalue FROM param_values WHERE skey = 'gecikme_zammi_aylik' AND valid_from = '2026-11-27'"),
        array_slice((array) json_decode($tarSimdi(), true), -1)[0] ?? null], ['onaylandi', '3.2', ['2026-11-27', 3.2]]);
    $eq('og-b gecikme zammı: uygulandıktan sonra yeni sorgu → güncel', $y->sorgula('rg_gecikme_zammi', false, 'panel', 0)['durum'], 'guncel');
    $y->geriAl((int) $r['gecmis_id'], 0);
    Depo::onbellekTemizle();
    $eq('og-b gecikme zammı: geri al → önceki durum', [$db->value("SELECT svalue FROM param_values WHERE skey = 'gecikme_zammi_aylik' AND valid_from = '2026-11-27'"), $tarSimdi() === $tarOnce],
        [null, true]);
    $r = $y->sorgula('rg_gecikme_zammi', false, 'panel', 0);
    $y->oneriReddet((int) $r['gecmis_id'], 0);
    RgFihrist::sifirla();
    $rc = $y->sorgula('rg_gecikme_zammi', true, 'cron', 0);
    $eq('og-b gecikme zammı: cron reddedilen öneriyi yeniden onaya sunmaz', [$rc['durum'], $rc['onay_bekliyor'], str_contains($rc['mesaj'], 'reddedilen'),
        $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$rc['gecmis_id']])], ['guncelleme_var', false, true, 'yok']);
    $rp = $y->sorgula('rg_gecikme_zammi', false, 'panel', 0);
    $eq('og-b gecikme zammı: panelden elle sorgu yine önerir', [$rp['onay_bekliyor'], $rp['gecmis_id'] !== $rc['gecmis_id']], [true, true]);
    $y->oneriReddet((int) $rp['gecmis_id'], 0);
    $eq('og-b gecikme zammı: başlık kalıbı (karar sayısız, aralık dışı oran → öneri gerekçesi)', [
        RgGecikmeZammi::coz([['baslik' => 'Gecikme Zammı Oranının %4,5 Olarak Belirlenmesi Hakkında Karar', 'url' => 'https://www.resmigazete.gov.tr/x.pdf', 'tarih' => '2026-12-01']])->degisiklikler[0]['yeni'],
        RgGecikmeZammi::coz([['baslik' => 'Gecikme Faizi Hakkında Karar', 'url' => 'https://www.resmigazete.gov.tr/x.pdf', 'tarih' => '2026-12-01']])->durum,
    ], ['4.5', 'guncel']);
    $hazirla('2026-12-02');
    $eq('og-b gecikme zammı: karar 7 günlük pencerede değilse güncel', (new Yonetici($sahte(['20261202.htm']), [$gz], null, '2026-12-02'))->sorgula('rg_gecikme_zammi', false, 'panel', 0)['durum'], 'guncel');
    $hazirla('2026-12-02');
    $eq('og-b gecikme zammı: hiçbir gün okunamazsa hata, hiçbir şey yazılmaz', (new Yonetici($sahte([], array_map(static fn ($i) => date('Ymd', strtotime('2026-12-02 -' . $i . ' day')) . '.htm', range(0, 6))), [$gz], null, '2026-12-02'))
        ->sorgula('rg_gecikme_zammi', true, 'panel', 0)['durum'], 'hata');

    // ------------------------------------------------------------ 5) Tecil faizi (tebliğ metninden; SGK 5510 md. 88 gereği aynı oran, öneri)
    $hazirla('2026-11-29');
    $tf = new RgTecilFaizi();
    $h = $sahte(['20261127.htm', '20261127-22.htm']);
    $r = (new Yonetici($h, [$tf], null, '2026-11-29'))->sorgula('rg_tecil_faizi', true, 'panel', 0);
    $degs = array_column($r['degisiklikler'], null, 'param');
    $eq('og-b tecil: Seri C No 10 metninden %29, vergi + SGK öneri, SGK 5510 md. 88 notlu, yazılmaz', [
        $r['durum'], $r['uygulandi'], $degs['vergi_tecil_faizi']['yeni'] ?? null, $degs['vergi_tecil_faizi']['valid_from'] ?? null, $degs['vergi_tecil_faizi']['eski'] ?? null,
        $degs['sgk_tecil_faizi']['yeni'] ?? null, str_contains($degs['sgk_tecil_faizi']['neden'] ?? '', '5510 md. 88 gereği aynı oranı uygular'),
        str_contains($degs['vergi_tecil_faizi']['neden'] ?? '', 'aynı değil'), in_array('https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-22.htm', $h->cagrilar, true),
        $db->value("SELECT COUNT(*) FROM param_values WHERE skey IN ('vergi_tecil_faizi', 'sgk_tecil_faizi') AND valid_from = '2026-11-27'"),
    ], ['guncelleme_var', false, '29', '2026-11-27', '39', '29', true, false, true, 0]);
    $metin = RgFihrist::duzMetin(RgFihrist::utf8((string) file_get_contents($fx . '20261127-22.htm')));
    $kayit = ['baslik' => 'Tahsilat Genel Tebliği (Seri:C Sıra No:10)', 'url' => 'https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-22.htm', 'tarih' => '2026-11-27'];
    $s1 = RgTecilFaizi::coz([[$kayit, str_replace('yıllık %39 olarak uygulanmakta', 'yıllık %35 olarak uygulanmakta', $metin)]]);
    $s2 = RgTecilFaizi::coz([[$kayit, str_replace('yayımı tarihinde yürürlüğe girer', '1/1/2027 tarihinde yürürlüğe girer', $metin)]]);
    $s3 = RgTecilFaizi::coz([[$kayit, 'Bu Tebliğ gecikme zammı hakkındadır.'], [$kayit + ['url' => 'x.pdf'], null]]);
    $eq('og-b tecil: önceki oran tutmazsa / yürürlük farklıysa gerekçe; oran yoksa ve PDF ise güncel + not', [
        str_contains($s1->degisiklikler[0]['neden'], '%35'), str_contains($s2->degisiklikler[0]['neden'], 'teyit edin'),
        $s3->durum, str_contains($s3->mesaj, 'tecil faizi oranı içermiyor'), str_contains($s3->mesaj, 'PDF'),
    ], [true, true, 'guncel', true, true]);
    $hazirla('2026-11-29');
    $eq('og-b tecil: tebliğ metni okunamazsa hata', (new Yonetici($sahte(['20261127.htm'], ['20261127-22.htm']), [$tf], null, '2026-11-29'))->sorgula('rg_tecil_faizi', false, 'panel', 0)['durum'], 'hata');

    // ------------------------------------------------------------ 6) Yeniden değerleme (VUK GT 599; g1–g3 korunur)
    $hazirla('2026-11-26');
    $yd = new RgYenidenDegerleme();
    $h = $sahte(['20261124.htm', '20261124-3.htm']);
    $db->update('settings', ['svalue' => '{"2025": {"g1": 3.30, "g2": 9.23, "g3": 16.60, "yil": 25.49}, "2026": {"g1": 4.19, "g2": 11.51, "g3": 19.64, "yilDurum": "bekleniyor"}}'],
        "skey = 'yeniden_degerleme_oranlari'", []);
    $db->delete('param_values', "skey = 'yeniden_degerleme_oranlari'");
    Depo::onbellekTemizle();
    $y = new Yonetici($h, [$yd], null, '2026-11-26');
    $r = $y->sorgula('rg_yeniden_degerleme', true, 'panel', 0);
    $eq('og-b yeniden değerleme: 599 metninden 2026 %27,83 → yil önerisi, g1–g3 korunur, yilDurum kalkar, 598 (değişiklik tebliği) okunmaz', [
        $r['durum'], $r['uygulandi'], $r['degisiklikler'][0]['anahtar'] ?? null, json_decode($r['degisiklikler'][0]['yeni'] ?? 'null', true),
        in_array('https://www.resmigazete.gov.tr/eskiler/2026/11/20261124-2.htm', $h->cagrilar, true),
    ], ['guncelleme_var', false, '2026', ['g1' => 4.19, 'g2' => 11.51, 'g3' => 19.64, 'yil' => 27.83], false]);
    $y->oneriOnayla((int) $r['gecmis_id'], 0);
    Depo::onbellekTemizle();
    $eq('og-b yeniden değerleme: onay → tablo satırı güncellenir; sonra güncel', [json_decode((string) $db->value("SELECT svalue FROM settings WHERE skey = 'yeniden_degerleme_oranlari'"), true)['2026'] ?? null,
        $y->sorgula('rg_yeniden_degerleme', false, 'panel', 0)['durum']], [['g1' => 4.19, 'g2' => 11.51, 'g3' => 19.64, 'yil' => 27.83], 'guncel']);
    $v599 = ['baslik' => 'Vergi Usul Kanunu Genel Tebliği (Sıra No: 599)', 'url' => 'https://www.resmigazete.gov.tr/eskiler/2026/11/20261124-3.htm', 'tarih' => '2026-11-24'];
    $m599 = RgFihrist::duzMetin(RgFihrist::utf8((string) file_get_contents($fx . '20261124-3.htm')));
    RgFihrist::$bugun = '2027-11-25';
    $yeniYil = RgYenidenDegerleme::coz([[$v599, str_replace('2026 yılı için % 27,83', '2027 yılı için % 30,10', $m599)]], ['2026' => ['yil' => 27.83]]);
    RgFihrist::$bugun = '2029-01-10';
    $eski = RgYenidenDegerleme::coz([[$v599, $m599]], []);
    $eq('og-b yeniden değerleme: yeni yıl satırı yalnız yil; yıl penceresi dışı ilan yok sayılır; diğer kalıp', [
        $yeniYil->degisiklikler[0]['deger'] ?? null, $eski->durum,
        RgYenidenDegerleme::coz([[$v599, '2028 yılı için yeniden değerleme oranı %12,5 olarak tespit edilmiştir.']], [])->degisiklikler[0]['deger']['yil'] ?? null,
    ], [['yil' => 30.10], 'guncel', 12.5]);

    // ------------------------------------------------------------ 7) Değişiklik izleme (bildirim; parametreye dokunmaz; bir kez)
    $hazirla('2026-11-27');
    $iz = new RgIzleme();
    $y = new Yonetici($sahte(['20261127.htm', '20261124.htm']), [$iz], null, '2026-11-27');
    $sayPv = (int) $db->value('SELECT COUNT(*) FROM param_values');
    $db->delete('guncelleme_gecmis', "kod = 'rg_izleme'");
    $r = $y->sorgula('rg_izleme', true, 'cron', 0);
    $bil = $db->fetchAll("SELECT * FROM guncelleme_gecmis WHERE kod = 'rg_izleme' AND durum = 'izleme' ORDER BY id");
    $konular = array_map(static fn ($b) => json_decode($b['degisiklikler'], true)['bildirim']['konu'], $bil);
    $eq('og-b izleme: KKDF, Tahsilat (vergi tecili), VUK 598 ve 599 → 4 bildirim; ana kayıt güncel; parametre değişmez', [
        $r['durum'], $r['bildirim'], $r['degisiklikler'], $konular, array_unique(array_column($bil, 'onay_durumu')), (int) $db->value('SELECT COUNT(*) FROM param_values') === $sayPv,
        str_contains($r['mesaj'], '4 yeni düzenleme incelenmeli'),
    ], ['guncel', 4, [], ['KKDF / BSMV', 'Vergi tecili (teminat, taksit)', 'Vergi Usul Kanunu Genel Tebliği', 'Vergi Usul Kanunu Genel Tebliği'], ['incelenecek'], true, true]);
    $ilk = json_decode($bil[0]['degisiklikler'], true)['bildirim'];
    $eq('og-b izleme: bildirim içeriği (başlık, https bağlantı, RG tarihi, ilgili parametre ve araçlar)', [
        str_starts_with($ilk['baslik'], 'Kaynak Kullanımını Destekleme Fonu'), $ilk['url'], $ilk['tarih'], in_array('kkdf_tuketici', $ilk['parametreler'], true), $ilk['araclar'] !== [],
    ], [true, 'https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-14.pdf', '2026-11-27', true, true]);
    RgFihrist::sifirla();
    $r2 = $y->sorgula('rg_izleme', true, 'cron', 0);
    $eq('og-b izleme: aynı düzenleme ikinci kez bildirilmez', [$r2['bildirim'], (int) $db->value("SELECT COUNT(*) FROM guncelleme_gecmis WHERE kod = 'rg_izleme' AND durum = 'izleme'")], [0, 4]);
    $liste = $y->bildirimler();
    $eq('og-b izleme: bildirim listesi + geçmiş süzgeci (durum=izleme, onay=incelenecek)', [count($liste), $liste[0]['bildirim']['url'] !== '',
        $y->gecmis(1, ['durum' => 'izleme', 'onay' => 'incelenecek'])['toplam']], [4, true, 4]);
    $sonuc = $y->bildirimIncelendi((int) $bil[0]['id'], 0);
    $kod409 = 0;
    try {
        $y->bildirimIncelendi((int) $bil[0]['id'], 0);
    } catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
        $kod409 = $e->getCode();
    }
    $kodNormal = 0;
    try {
        $y->bildirimIncelendi((int) $r['gecmis_id'], 0);
    } catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
        $kodNormal = $e->getCode();
    }
    $eq('og-b izleme: incelendi işaretlenir; ikinci kez ve izleme olmayan kayıtta 409; audit', [$sonuc['onay_durumu'], $kod409, $kodNormal, count($y->bildirimler()),
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'otomatik_guncelleme_incelendi'") > 0], ['incelendi', 409, 409, 3, true]);
    $eq('og-b izleme: geçmiş satırında bildirim, geri alınamaz', [($y->gecmisSatiri($bil[1])['bildirim']['konu'] ?? null), $y->gecmisSatiri($bil[1])['geri_alinabilir']],
        ['Vergi tecili (teminat, taksit)', false]);
    $db->delete('guncelleme_gecmis', "kod = 'rg_izleme'");

    // Kural daraltma: geniş "Cumhurbaşkanı Kararı" / "Gümrük" / SGK SUT başlıkları düşmez; konuya özgü olanlar eşleşir
    $dene = static fn (string $b): string => implode('; ', array_column(RgIzleme::eslestir([['baslik' => $b, 'url' => 'https://www.resmigazete.gov.tr/x.pdf', 'tarih' => '2026-12-01']]), 'konu'));
    $eq('og-b izleme kuralları: ilgisiz başlıklar eşleşmez, ilgili olanlar doğru konuya düşer', [
        $dene('Türkiye Cumhuriyeti Hükümeti ile Gambiya Cumhuriyeti Hükümeti Arasında Enerji Alanında Mutabakat Zaptının Onaylanması Hakkında Karar (Karar Sayısı: 12023)'),
        $dene('AB-Türkiye Gümrük İşbirliği Komitesinin … Kararının Onaylanması Hakkında Karar (Karar Sayısı: 12025)'),
        $dene('Sosyal Güvenlik Kurumu Sağlık Uygulama Tebliğinde Değişiklik Yapılmasına Dair Tebliğ'),
        $dene('Bina Yangın Yönetmeliği (Karar Sayısı: 12041)'),
        $dene('Gelir Vergisi Kanununun 94 üncü Maddesinde Yer Alan Tevkifat Oranlarına İlişkin Kararda Değişiklik Yapılmasına Dair Karar (Karar Sayısı: 12100)'),
        $dene('Katma Değer Vergisi Oranlarının Tespitine İlişkin Kararda Değişiklik Yapılmasına Dair Karar'),
        $dene('Sosyal Sigorta İşlemleri Yönetmeliğinde Değişiklik Yapılmasına Dair Yönetmelik'),
        $dene('Harçlar Kanunu Genel Tebliği (Seri No: 90)'),
        $dene('Serbest Muhasebeci Mali Müşavirler ile Yeminli Mali Müşavirlerin 2027 Yılı Asgari Ücret Tarifesi'),
    ], ['', '', '', '', 'Stopaj / tevkifat oranları (Cumhurbaşkanı Kararı)', 'KDV oranları ve tevkifatı', 'SGK prim, teşvik, işsizlik ve emeklilik', 'Harçlar', 'SMMM / YMM asgari ücret tarifesi']);
    $kuralParam = [];
    foreach (RgIzleme::kurallar() as [$ad, $desen, $ps, $as]) {
        if (@preg_match('~' . $desen . '~iu', '') === false) {
            $kuralParam[] = 'desen: ' . $ad;
        }
        array_push($kuralParam, ...array_map(static fn ($p) => 'çift: ' . $p, array_keys(array_filter(array_count_values($ps), static fn ($n) => $n > 1))));
    }
    // 253 C sınıfı parametre + takvim izleme kuralının 2 ayarı (isgunu_dini_bayramlar, etebligat_mali_tatil; OG v2 T4)
    $eq('og-b izleme kuralları: geçerli desenler, 255 parametre kapsanır, kural içinde yineleme yok', [$kuralParam,
        count(array_unique(array_merge(...array_map(static fn ($k) => $k[2], RgIzleme::kurallar()))))], [[], 255]);
    $eq('og-b izleme kuralları: tatil / idari izin (T4)', [
        $dene('Ulusal Bayram ve Genel Tatiller Hakkında Kanunda Değişiklik Yapılmasına Dair Kanun'),
        $dene('2026/21 sayılı Cumhurbaşkanlığı Genelgesi'),
    ], ['Resmî tatil, mali tatil ve idari izin (beyanname takvimi)', 'Resmî tatil, mali tatil ve idari izin (beyanname takvimi)']);

    // ------------------------------------------------------------ 8) EVDS gizli ayarı (şifreli; boş = sil)
    if (App\Core\Crypto::appKeyValid((string) App\Core\Config::get('app_key', ''))) {
        $onceki = (string) $db->value('SELECT svalue FROM settings WHERE skey = ?', [GizliAyar::EVDS]);
        GizliAyar::yaz(GizliAyar::EVDS, 'AbC123xyZ9');
        $ham1 = (string) $db->value('SELECT svalue FROM settings WHERE skey = ?', [GizliAyar::EVDS]);
        GizliAyar::yaz(GizliAyar::EVDS, 'AbC123xyZ9');
        $ham2 = (string) $db->value('SELECT svalue FROM settings WHERE skey = ?', [GizliAyar::EVDS]);
        $eq('og-b gizli ayar: şifreli yazılır (her yazımda farklı nonce), çözülür, açık değer DB/önbellekte yok', [
            GizliAyar::evdsAnahtari(), str_contains($ham1, 'AbC123xyZ9'), $ham1 !== $ham2, preg_match('/^(s1|g1):/', $ham1) === 1,
            str_contains((string) json_encode(Settings::all()), 'AbC123xyZ9'), GizliAyar::varMi(GizliAyar::EVDS),
            (string) $db->value('SELECT label FROM settings WHERE skey = ?', [GizliAyar::EVDS]),
            App\Controllers\Admin\SettingsController::isSensitive(GizliAyar::EVDS),
        ], ['AbC123xyZ9', false, true, true, false, true, '', true]);
        $db->update('settings', ['svalue' => 's1:' . base64_encode(random_bytes(60))], 'skey = :k', ['k' => GizliAyar::EVDS]);
        Settings::flush();
        $eq('og-b gizli ayar: çözülemeyen değer → boş + "bozuk"', [GizliAyar::evdsAnahtari(), GizliAyar::bozukMu(GizliAyar::EVDS)], ['', true]);
        GizliAyar::yaz(GizliAyar::EVDS, '');
        $eq('og-b gizli ayar: boş yazım siler; biçim denetimi', [GizliAyar::varMi(GizliAyar::EVDS), GizliAyar::evdsGecerliMi('abc'), GizliAyar::evdsGecerliMi('AbC123xyZ9'),
            GizliAyar::evdsGecerliMi("Ab12345\n")], [false, false, true, false]);
        $db->update('settings', ['svalue' => $onceki], 'skey = :k', ['k' => GizliAyar::EVDS]);
        Settings::flush();
    }
} finally {
    // Test veritabanındaki değerleri geri yükle
    if (isset($eskiPv, $eskiTar, $eskiYd)) {
        $db->delete('param_values', "skey IN ('gecikme_zammi_aylik', 'vergi_tecil_faizi', 'sgk_tecil_faizi') AND valid_from = '2026-11-27'");
        foreach ($eskiPv as $pv) {
            $db->insert('param_values', $pv);
        }
        $db->update('settings', ['svalue' => $eskiTar], "skey = 'gecikmezammi_oran_tarihcesi'", []);
        $db->update('settings', ['svalue' => $eskiYd], "skey = 'yeniden_degerleme_oranlari'", []);
        $db->delete('param_values', "skey = 'yeniden_degerleme_oranlari'");
        foreach ($eskiYdPv ?? [] as $pv) {
            $db->insert('param_values', $pv);
        }
    }
    RgFihrist::$bugun = null;
    RgFihrist::$onbellek = true;
    RgFihrist::sifirla();
    KaynakKaydi::ayarla(null);
    Depo::onbellekTemizle();
}
