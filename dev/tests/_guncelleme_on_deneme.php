<?php
declare(strict_types=1);

/**
 * OG v2 İP-4 ön deneme (canary) testleri (dev/test-araclar.php yükler; $eq kullanılır, AĞ YOK, alt süreç YOK):
 *  - kimlik / son durum özeti; karar dosyası yaz (atomik, 0640) / oku: yok, bozuk JSON, bilinmeyen sürüm, geçersiz özet, sembolik bağ,
 *    bayat (dün / 6 saatten eski), geçerli; kapsama: kapsandı, kimlik yok, son durum farklı, karantina/başarısız → veto
 *  - HttpDuman: yalnız döngü adresi; önce/sonra karşılaştırma (yalnız yeni sorun); PHP uyarı izi
 *  - Uçtan uca: geliştirme koşusu (OnDeneme::calistir: uygula + sahte HTTP + sahte test → dosya) → geri al → canlı cron:
 *    kapali (cPanel) dosyaya bakmaz; zorunlu + kapsandı → uygulanır; zorunlu + dosya yok / son durum farklı / başarısız → onaya;
 *    izle → davranış değişmez, not düşer; iki kaynaktan biri kapsanmazsa kalan küme yeniden gölgede denenir
 *  - Geliştirmede HTTP duman bozulursa uygulamalar geri alınır, karar karantina; test alt kümesi düşerse değer kalır, sonuç başarısız
 *  - M4: gölge ile uygulama arasında 'guncelleme-uygula' kilidi tutulur; koşu sonunda bırakılır
 */

use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Duman;
use App\Core\Guncelleme\Golge;
use App\Core\Guncelleme\HttpDuman;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Kilit;
use App\Core\Guncelleme\Notlar;
use App\Core\Guncelleme\OnDeneme;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Yonetici;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\Tools;

$db = Database::instance();
if (!Yonetici::tablolarHazir()) {
    $eq('og ön deneme: guncelleme tabloları yok', false, true);
    return;
}
$tzI = new DateTimeZone('Europe/Istanbul');
$simdi = new DateTimeImmutable('now', $tzI);
$klasor = sys_get_temp_dir() . '/og-on-deneme-test-' . getmypid() . '-' . bin2hex(random_bytes(3));
@mkdir($klasor, 0750, true);
$yol = $klasor . '/on-deneme.json';

// ---------------------------------------------------------------- 1) kimlik / son durum
$dA = Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', [30.95, '2026-12-03']);
$dB = Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', [30.96, '2026-12-03']);
$eq('og ön deneme kimlik: aynı değişiklik aynı kimlik; değer ya da kaynak farklıysa farklı; 64 hane',
    [OnDeneme::kimlik('k', $dA) === OnDeneme::kimlik('k', $dA + ['eski' => 'x', 'guvenli' => false]), OnDeneme::kimlik('k', $dA) === OnDeneme::kimlik('k', $dB),
        OnDeneme::kimlik('k', $dA) === OnDeneme::kimlik('z', $dA), strlen(OnDeneme::kimlik('k', $dA))],
    [true, false, false, 64]);
$son = ['settings|kira_artis_tablosu|' => 'aa', 'param_values|kira_artis_tablosu|2027-01-01' => 'bb', 'settings|tcmb_x|' => 'cc'];
$eq('og ön deneme son durum: yalnız parametrenin hedefleri, sıradan bağımsız; hedef yoksa boş',
    [OnDeneme::sonDurum($son, 'kira_artis_tablosu') === OnDeneme::sonDurum(array_reverse($son, true), 'kira_artis_tablosu'),
        OnDeneme::sonDurum($son, 'kira_artis_tablosu') === OnDeneme::sonDurum(['settings|kira_artis_tablosu|' => 'aa'], 'kira_artis_tablosu'),
        OnDeneme::sonDurum($son, 'olmayan')],
    [true, false, '']);

// ---------------------------------------------------------------- 2) karar dosyası yaz / oku
$k1 = OnDeneme::kimlik('k', $dA);
$s1 = hash('sha256', 'son');
$karar = static fn (array $ek = []): array => $ek + ['surum' => 1, 'kosu' => $simdi->format('Y-m-d'), 'baslangic' => $simdi->format(DATE_ATOM),
    'bitis' => $simdi->modify('-10 minutes')->format(DATE_ATOM), 'kod' => ['og_imza' => OnDeneme::kodImzasi()], 'sonuc' => 'gecti',
    'degisiklikler' => [['kimlik' => $k1, 'son_durum' => $s1, 'karar' => 'gecti']]];
$durum = static fn (): string => OnDeneme::dosyaOku($yol, $simdi)['durum'];
$d0 = $durum();
$yazildi = OnDeneme::dosyaYaz($yol, $karar());
$eq('og ön deneme dosya: yokken "yok"; atomik yazılır, izin 0640, geçici dosya kalmaz, geçerli',
    [$d0, $yazildi, decoct(fileperms($yol) & 0777), count(glob($klasor . '/.on-deneme-*') ?: []), $durum()], ['yok', true, '640', 0, 'gecerli']);
$bozuklar = [];
foreach ([
    'json' => '{"surum":1,',
    'surum' => json_encode($karar(['surum' => 2])),
    'ozet' => json_encode($karar(['degisiklikler' => [['kimlik' => 'DEGER=31', 'son_durum' => $s1, 'karar' => 'gecti']]])),
    'karar' => json_encode($karar(['degisiklikler' => [['kimlik' => $k1, 'son_durum' => $s1, 'karar' => 'uygula']]])),
    'sonuc' => json_encode($karar(['sonuc' => 'harika'])),
    'derinlik' => json_encode($karar(['ek' => [[[[[[[[1]]]]]]]]])),
] as $ad => $icerik) {
    file_put_contents($yol, (string) $icerik);
    $bozuklar[$ad] = $durum();
}
$eq('og ön deneme dosya: bozuk JSON / bilinmeyen sürüm / değer taşıyan ya da geçersiz özet / bilinmeyen karar / sonuç / aşırı derinlik → bozuk',
    $bozuklar, ['json' => 'bozuk', 'surum' => 'bozuk', 'ozet' => 'bozuk', 'karar' => 'bozuk', 'sonuc' => 'bozuk', 'derinlik' => 'bozuk']);
OnDeneme::dosyaYaz($yol, $karar(['kosu' => $simdi->modify('-1 day')->format('Y-m-d')]));
$dun = $durum();
OnDeneme::dosyaYaz($yol, $karar(['bitis' => $simdi->modify('-7 hours')->format(DATE_ATOM)]));
$eski = $durum();
OnDeneme::dosyaYaz($yol, $karar(['bitis' => $simdi->modify('+5 minutes')->format(DATE_ATOM)]));
$gelecek = $durum();
@unlink($yol);
OnDeneme::dosyaYaz($klasor . '/gercek.json', $karar());
@symlink($klasor . '/gercek.json', $yol);
$bag = $durum();
$bagaYaz = OnDeneme::dosyaYaz($yol, $karar());
@unlink($yol);
@unlink($klasor . '/gercek.json');
$eq('og ön deneme dosya: dünkü koşu / 6 saatten eski / gelecekte biten → bayat; sembolik bağ okunmaz ve üzerine yazılmaz',
    [$dun, $eski, $gelecek, $bag, $bagaYaz], ['bayat', 'bayat', 'bayat', 'bozuk', false]);

// m3: gün içi koşu (15:10) — aynı günün 02:40 dosyası günlük kuralla bayat, gün içi kuralla (86400) geçerli; dünkü koşu yine bayat
$ogle = $simdi->setTime(15, 10);
OnDeneme::dosyaYaz($yol, $karar(['kosu' => $ogle->format('Y-m-d'), 'bitis' => $ogle->setTime(2, 40)->format(DATE_ATOM)]));
$gi = [OnDeneme::dosyaOku($yol, $ogle)['durum'], OnDeneme::dosyaOku($yol, $ogle, 86400)['durum']];
OnDeneme::dosyaYaz($yol, $karar(['kosu' => $ogle->modify('-1 day')->format('Y-m-d'), 'bitis' => $ogle->modify('-1 day')->setTime(2, 40)->format(DATE_ATOM)]));
$gi[] = OnDeneme::dosyaOku($yol, $ogle, 86400)['durum'];
@unlink($yol);
$eq('og ön deneme dosya (m3): gün içi koşuda aynı günün dosyası yaş sınırsız geçerli; günlük kuralda bayat; dünkü koşu her iki kuralda bayat',
    $gi, ['bayat', 'gecerli', 'bayat']);
$bosListe = [];
App\Core\Guncelleme\Notlar::bellekSifirla();
OnDeneme::denetle($bosListe, $ogle, $klasor . '/olmayan.json', 'zorunlu', true);
$giNot = count(App\Core\Guncelleme\Notlar::bellek());
OnDeneme::denetle($bosListe, $ogle, $klasor . '/olmayan.json', 'zorunlu', false);
$eq('og ön deneme (m3): aday yokken "dosya kullanılamadı" uyarısı gün içi koşuda düşmez, günlük koşuda düşer',
    [$giNot, count(App\Core\Guncelleme\Notlar::bellek())], [0, 1]);
App\Core\Guncelleme\Notlar::bellekSifirla();

$gecerli = static fn (array $k): array => ['durum' => 'gecerli', 'neden' => '', 'karar' => $k];
$eq('og ön deneme kapsam: eşleşir → kapsandı; kimlik yok → kapsanmadı; son durum farklı; karantina / başarısız / zaman aşımı → veto; dosya yoksa kapsanmadı',
    [OnDeneme::kapsam($gecerli($karar()), $k1, $s1)['kapsam'], OnDeneme::kapsam($gecerli($karar()), OnDeneme::kimlik('k', $dB), $s1)['kapsam'],
        OnDeneme::kapsam($gecerli($karar()), $k1, hash('sha256', 'baska'))['kapsam'],
        OnDeneme::kapsam($gecerli($karar(['degisiklikler' => [['kimlik' => $k1, 'son_durum' => $s1, 'karar' => 'karantina']]])), $k1, $s1)['kapsam'],
        OnDeneme::kapsam($gecerli($karar(['sonuc' => 'basarisiz'])), $k1, $s1)['kapsam'], OnDeneme::kapsam($gecerli($karar(['sonuc' => 'zaman_asimi'])), $k1, $s1)['kapsam'],
        OnDeneme::kapsam($gecerli($karar(['sonuc' => 'kismi'])), $k1, $s1)['kapsam'], OnDeneme::kapsam(['durum' => 'yok', 'neden' => 'yok', 'karar' => null], $k1, $s1)['kapsam']],
    ['kapsandi', 'kapsanmadi', 'son_durum_farkli', 'veto', 'veto', 'veto', 'kapsandi', 'kapsanmadi']);

// ---------------------------------------------------------------- 3) HttpDuman
$sayfa = static fn (string $govde = '<h1>Başlık</h1>', int $kod = 200, bool $csp = true): array => ['kod' => $kod,
    'basliklar' => $csp ? "HTTP/1.1 200 OK\r\nContent-Security-Policy: default-src 'self'\r\n" : "HTTP/1.1 200 OK\r\n", 'govde' => $govde];
$site = static function (array $ozel = []) use ($sayfa): callable {
    return static function (string $y) use ($ozel, $sayfa): array {
        if ($y === '/sitemap.xml') {
            return $sayfa('<urlset><url><loc>http://127.0.0.1:8020/</loc></url><url><loc>http://127.0.0.1:8020/araclar/kira</loc></url>'
                . '<url><loc>http://127.0.0.1:8020/kurum-numaralari/x</loc></url><url><loc>http://127.0.0.1:8020/oranlar</loc></url></urlset>');
        }
        return isset($ozel[$y]) ? ($ozel[$y])() : $sayfa();
    };
};
$h = (new HttpDuman('http://127.0.0.1:8020', $site()))->tara();
$eq('og ön deneme http: sitemap yolları (kurum numaraları hariç) taranır, sağlam site geçer',
    [$h['durum'], $h['sayfa'], $h['sorunlar']], ['gecti', 3, []]);
$eq('og ön deneme http: yalnız döngü adresi (dış adres / https / kullanıcı bilgisi reddedilir)',
    [HttpDuman::tabanGecerli('http://127.0.0.1:8020'), HttpDuman::tabanGecerli('http://localhost:8020/'), HttpDuman::tabanGecerli('http://alanadi.com'),
        HttpDuman::tabanGecerli('http://127.0.0.1.evil.com'), HttpDuman::tabanGecerli('http://a@127.0.0.1:8020'), (new HttpDuman('http://10.0.0.1', $site()))->tara()['durum']],
    [true, true, false, false, false, 'yapilamadi']);
$eq('og ön deneme http denetle: 500 / CSP yok / h1 yok / PHP uyarı izi → sorun',
    [HttpDuman::denetle($sayfa('x', 500)), HttpDuman::denetle($sayfa('<h1>x', 200, false)), HttpDuman::denetle($sayfa('<p>x</p>')),
        HttpDuman::denetle($sayfa("<h1>x</h1><br />\n<b>Warning</b>:  Undefined variable \$a in <b>/x.php</b> on line <b>3</b>")), HttpDuman::denetle($sayfa())],
    ['HTTP 500', 'CSP başlığı yok', '<h1> yok', 'PHP hata/uyarı izi', '']);
$once = (new HttpDuman('http://127.0.0.1:8020', $site(['/oranlar' => static fn () => $sayfa('x', 500)])))->tara();
$sonra = (new HttpDuman('http://127.0.0.1:8020', $site(['/oranlar' => static fn () => $sayfa('x', 500), '/araclar/kira' => static fn () => $sayfa('<p>', 200)])))->tara();
$k = HttpDuman::karsilastir($once, $sonra);
$eq('og ön deneme http karşılaştır: tabanda zaten bozuk sayfa sayılmaz, yalnız yeni bozulan',
    [$k['durum'], $k['sorunlar'], $k['onceden'], HttpDuman::karsilastir($once, $once)['durum']], ['basarisiz', ['/araclar/kira: <h1> yok'], ['/oranlar: HTTP 500'], 'gecti']);

// ---------------------------------------------------------------- 4) Uçtan uca: geliştirme koşusu → canlı cron
$depo = new Depo();
$secili = array_values(array_filter(Tools::active(), static fn (array $t): bool => in_array($t['module'] ?? '', ['kiraartis', 'reeskont', 'kdv'], true)));
$hizli = static fn (array $ek = []) => new Duman($ek, $secili);
$sahteKaynak = static function (string $kod, array $param, callable $s): Kaynak {
    return new class ($kod, $param, $s) implements Kaynak {
        public function __construct(private string $k, private array $p, private $s)
        {
        }
        public function kod(): string { return $this->k; }
        public function ad(): string { return 'Test ' . $this->k; }
        public function aciklama(): string { return ''; }
        public function kategori(): string { return 'Test'; }
        public function siklik(): string { return 'günlük'; }
        public function kaynakUrl(): string { return 'https://www.tcmb.gov.tr/'; }
        public function parametreler(): array { return $this->p; }
        public function araclar(): array { return []; }
        public function otomatikUygunMu(): bool { return true; }
        public function sorgula(Istemci $http): Sonuc { return ($this->s)($http); }
    };
};
$kiraOku = static fn (): string => (string) $db->value("SELECT svalue FROM settings WHERE skey = 'kira_artis_tablosu'");
$reOku = static fn (): string => (string) $db->value("SELECT svalue FROM settings WHERE skey = 'tcmb_reeskont_avans_tarihcesi'");
$kira = $kiraOku();
$re = $reOku();
$kiraYeniMi = static fn (): bool => isset(json_decode(Tax::get('kira_artis_tablosu'), true)['2026-11']);
$kiraDeger = 30.95;
$kKira = $sahteKaynak('t_od_kira', ['kira_artis_tablosu'], static function () use (&$kiraDeger): Sonuc {
    return Sonuc::veriler([Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', [$kiraDeger, '2026-12-03'])]);
});
$kRe = $sahteKaynak('t_od_re', ['tcmb_reeskont_avans_tarihcesi'], static fn () => Sonuc::veriler([Sonuc::tabloSatiri('tcmb_reeskont_avans_tarihcesi', '2026-12-13', ['2026-12-13', 37.5, 38.5])]));
$aktifEski = Settings::get('otomatik_guncelleme_aktif', '0');
$sonCalismaEski = Settings::get('otomatik_guncelleme_son_calisma');
Settings::set('otomatik_guncelleme_aktif', '1');
$yon = static function (array $kaynaklar, ?Golge $g = null) use ($depo, $hizli, $yol): Yonetici {
    $y = (new Yonetici(null, $kaynaklar))->golgeKullan($g ?? new Golge($depo, null, $hizli()))->onDenemeDosyasi($yol);
    foreach ($kaynaklar as $k) {
        $y->kaynakAyarla($k->kod(), true, true);
    }
    return $y;
};
$testGecer = static fn (array $p): array => ['ok' => 10, 'hata' => 0, 'cikis' => 0, 'sure_sn' => 0.1, 'durum' => 'gecti', 'ozet' => ''];
$kilitArada = null;
$gelistirme = static function (array $kaynaklar, ?callable $getir = null, ?callable $test = null) use ($yon, $site, $yol, $testGecer, $db, &$kilitArada): array {
    // Geliştirme koşusu: uygular, karar dosyasını yazar; ardından "gece eşitlemesi" yerine uygulananlar geri alınır (canlı = taban)
    $y = $yon($kaynaklar);
    $getir ??= $site();
    $ilk = true;
    $http = new HttpDuman('http://127.0.0.1:8020', static function (string $yol) use ($getir, &$ilk, &$kilitArada) {
        if ($ilk) { // ilk istek: gölge sonrası, uygulamadan önce (M4: 'guncelleme-uygula' kilidi bu süreçte tutuluyor olmalı)
            $ilk = false;
            $k = Kilit::al('guncelleme-uygula');
            $kilitArada = $k === null;
            $k?->birak();
        }
        return $getir($yol);
    });
    $karar = (new OnDeneme($y, $http, $test ?? $testGecer, $yol))->calistir();
    foreach ($db->fetchAll("SELECT id FROM guncelleme_gecmis WHERE kod LIKE 't_od_%' AND uygulandi = 1 AND onay_durumu = 'yok' ORDER BY id DESC") as $r) {
        $y->geriAl((int) $r['id'], 0);
    }
    return $karar;
};
$temizle = static function () use ($db): void {
    $db->query("UPDATE guncelleme_gecmis SET onay_durumu = 'reddedildi' WHERE kod LIKE 't_od_%' AND onay_durumu = 'bekliyor'");
};
$canli = static function (array $kaynaklar, string $kip) use ($yon, $db, $temizle): array {
    OnDeneme::kipAyarla($kip);
    Notlar::bellekSifirla();
    $y = $yon($kaynaklar);
    $c = $y->cron(true);
    $d = [];
    foreach ($c['sonuclar'] as $s) {
        $satir = $db->fetch('SELECT degisiklikler FROM guncelleme_gecmis WHERE id = ?', [$s['gecmis_id']]);
        $j = json_decode((string) ($satir['degisiklikler'] ?? ''), true);
        $d[$s['kod']] = ['uygulandi' => $s['uygulandi'], 'onay' => $s['onay_bekliyor'], 'kapsam' => $j['on_deneme']['adaylar'][0]['kapsam'] ?? null,
            'neden' => (string) ($s['degisiklikler'][0]['neden'] ?? '')];
        if ($s['uygulandi']) {
            $y->geriAl((int) $s['gecmis_id'], 0);
        }
    }
    $temizle();
    $notlar = array_values(array_filter(Notlar::bellek(), static fn (array $n): bool => $n['tur'] === 'on_deneme'));
    return [$c, $d, $notlar];
};

// 4a) Geliştirme koşusu sağlam
$karar = $gelistirme([$kKira]);
$dosyadan = json_decode((string) file_get_contents($yol), true);
$eq('og ön deneme geliştirme: uygular, HTTP duman + test geçer, dosya yazılır (değer taşımaz), M4: gölge→uygulama arasında kilit tutulur',
    [$karar['sonuc'], $karar['yazildi'], count($karar['degisiklikler']), $karar['degisiklikler'][0]['karar'] ?? null, $karar['duman']['durum'] ?? null,
        $karar['testler']['alt_kume'] ?? null, str_contains((string) file_get_contents($yol), '30.95'), $dosyadan['kosu'] ?? null, $kilitArada,
        $kiraOku() === $kira, Kilit::al('guncelleme-uygula') !== null],
    ['gecti', true, 1, 'gecti', 'gecti', 'gecti', false, $simdi->format('Y-m-d'), true, true, true]);

// 4b) cPanel / kapalı kip: dosya varken bile bakılmaz, gölge geçerse uygulanır (bugünkü davranış)
Settings::flush();
$db->query("DELETE FROM settings WHERE skey = 'og_on_deneme'");
Settings::flush();
$eq('og ön deneme kip: ayar yoksa kapali (cPanel varsayılanı)', OnDeneme::kip(), 'kapali');
[$c, $d, $n] = $canli([$kKira], 'kapali');
$eq('og ön deneme canlı kapali: dosyaya bakılmaz, uygulanır, not yok', [$d['t_od_kira']['uygulandi'], $d['t_od_kira']['kapsam'], $c['on_deneme']['dosya'], count($n)], [true, null, '', 0]);

// 4c) zorunlu + kapsandı → uygulanır
[$c, $d, $n] = $canli([$kKira], 'zorunlu');
$eq('og ön deneme canlı zorunlu + kapsandı: uygulanır, geçmişte kapsam kaydı, tek gölge koşusu',
    [$d['t_od_kira']['uygulandi'], $d['t_od_kira']['kapsam'], $c['on_deneme']['cikarilan'], count($c['golge'])], [true, 'kapsandi', 0, 1]);

// 4d) zorunlu + son durum farklı (canlı verisi sapmış: tabloda başka bir satır var)
$db->update('settings', ['svalue' => (string) json_encode(json_decode($kira, true) + ['2001-01' => [1.0, '2001-02-03']]), 'updated_at' => Database::now()], 'skey = :k', ['k' => 'kira_artis_tablosu']);
$depo::onbellekTemizle();
[$c, $d, $n] = $canli([$kKira], 'zorunlu');
$db->update('settings', ['svalue' => $kira, 'updated_at' => Database::now()], 'skey = :k', ['k' => 'kira_artis_tablosu']);
$depo::onbellekTemizle();
$eq('og ön deneme canlı zorunlu + veri sapması: son durum farklı → uygulanmaz, onaya düşer, uyarı notu',
    [$d['t_od_kira']['uygulandi'], $d['t_od_kira']['onay'], $d['t_od_kira']['kapsam'], str_contains($d['t_od_kira']['neden'], 'Ön deneme'), $n[0]['onem'] ?? null, $kiraOku() === $kira],
    [false, true, 'son_durum_farkli', true, 'uyari', true]);

// 4e) zorunlu + farklı yeni değer (02:30 sonrası yayım) → kimlik yok → onaya
$kiraDeger = 30.97;
[$c, $d, $n] = $canli([$kKira], 'zorunlu');
$kiraDeger = 30.95;
$eq('og ön deneme canlı zorunlu + başka değer: kimlik yok → kapsanmadı, onaya', [$d['t_od_kira']['uygulandi'], $d['t_od_kira']['onay'], $d['t_od_kira']['kapsam']], [false, true, 'kapsanmadi']);

// 4f) izle: dosya yok → davranış değişmez (uygulanır) ama not düşer
rename($yol, $yol . '.yedek');
[$c, $d, $n] = $canli([$kKira], 'izle');
$eq('og ön deneme canlı izle + dosya yok: uygulanır (davranış değişmez), uyarı notu "zorunlu kipte onaya düşerdi"',
    [$d['t_od_kira']['uygulandi'], $d['t_od_kira']['kapsam'], $n[0]['onem'] ?? null, str_contains((string) ($n[0]['baslik'] ?? ''), 'Davranış değişmedi')], [true, 'kapsanmadi', 'uyari', true]);

// 4g) zorunlu + dosya yok → fail-closed
[$c, $d, $n] = $canli([$kKira], 'zorunlu');
rename($yol . '.yedek', $yol);
$eq('og ön deneme canlı zorunlu + dosya yok: otomatik uygulanmaz, onaya düşer (fail-closed)', [$d['t_od_kira']['uygulandi'], $d['t_od_kira']['onay'], $c['on_deneme']['dosya']], [false, true, 'yok']);

// 4h) iki kaynak: kira kapsandı, reeskont ön denemede yoktu → reeskont onaya, kira uygulanır; kalan küme yeniden gölgede denenir
[$c, $d, $n] = $canli([$kKira, $kRe], 'zorunlu');
$eq('og ön deneme canlı zorunlu + kısmi kapsam: kapsanan uygulanır, kapsanmayan onaya; küçülen küme yeniden gölgede (2 koşu)',
    [$d['t_od_kira']['uygulandi'], $d['t_od_re']['uygulandi'], $d['t_od_re']['onay'], $c['on_deneme']['cikarilan'], count($c['golge']), $reOku() === $re, $kiraOku() === $kira],
    [true, false, true, 1, 2, true, true]);

// 4i) Geliştirmede HTTP duman bozulur → geliştirme geri alınır, karar karantina, sonuç başarısız; canlı zorunlu → onaya (veto)
$kilitArada = null;
$bozuk = $site(['/araclar/kira' => static fn () => $kiraYeniMi() ? $sayfa('<p>bozuk</p>') : $sayfa()]);
$karar = $gelistirme([$kKira], $bozuk);
$gecmisGeriAlindi = (string) $db->value("SELECT onay_durumu FROM guncelleme_gecmis WHERE kod = 't_od_kira' ORDER BY id DESC LIMIT 1");
$eq('og ön deneme geliştirme: HTTP duman bozulursa uygulamalar geri alınır, karar karantina, sonuç başarısız',
    [$karar['sonuc'], $karar['degisiklikler'][0]['karar'] ?? null, $karar['duman']['durum'] ?? null, $kiraOku() === $kira, $gecmisGeriAlindi, $karar['testler']],
    ['basarisiz', 'karantina', 'basarisiz', true, 'geri_alindi', null]);
[$c, $d, $n] = $canli([$kKira], 'zorunlu');
$eq('og ön deneme canlı zorunlu + ön deneme başarısız: veto → onaya (canlıya dokunulmaz)', [$d['t_od_kira']['uygulandi'], $d['t_od_kira']['onay'], $d['t_od_kira']['kapsam']], [false, true, 'veto']);

// 4j) Test alt kümesi düşer (kod sinyali) → değer geliştirmede kalır, sonuç başarısız; süre aşımı → zaman_asimi
$karar = $gelistirme([$kKira], null, static fn (array $p): array => ['ok' => 5, 'hata' => 2, 'cikis' => 1, 'sure_sn' => 1.0, 'durum' => 'basarisiz', 'ozet' => 'x']);
$eq('og ön deneme geliştirme: test alt kümesi düşerse sonuç başarısız, ilgili değişiklik kararı gecti kalır (değer sorunu değil)',
    [$karar['sonuc'], $karar['degisiklikler'][0]['karar'] ?? null, $karar['testler']['hata'] ?? null], ['basarisiz', 'gecti', 2]);
$karar = $gelistirme([$kKira], null, static fn (array $p): array => ['ok' => 0, 'hata' => 0, 'cikis' => -1, 'sure_sn' => 9.0, 'durum' => 'zaman_asimi', 'ozet' => '']);
$eq('og ön deneme geliştirme: test süresi aşılırsa zaman_asimi (canlı veto)', [$karar['sonuc'], OnDeneme::kapsam(OnDeneme::dosyaOku($yol, new DateTimeImmutable('now', $tzI)), $k1, $s1)['kapsam']],
    ['zaman_asimi', 'veto']);

// 4k) Aday yoksa (kaynak güncel) duman/test koşmaz, sonuç gecti, liste boş
$kBos = $sahteKaynak('t_od_bos', ['kira_artis_tablosu'], static fn () => Sonuc::veriler([]));
$karar = $gelistirme([$kBos], static function (string $y): array {
    throw new RuntimeException('çağrılmamalı');
}, static function (array $p): array {
    throw new RuntimeException('çağrılmamalı');
});
$eq('og ön deneme geliştirme: aday yoksa duman/test yok, sonuç gecti', [$karar['sonuc'], $karar['degisiklikler'], $karar['duman'], $karar['testler']], ['gecti', [], null, null]);

// Temizlik
$db->query("DELETE FROM settings WHERE skey = 'og_on_deneme'");
Settings::set('otomatik_guncelleme_aktif', $aktifEski);
Settings::set('otomatik_guncelleme_son_calisma', $sonCalismaEski);
$db->query("DELETE FROM guncelleme_kaynak WHERE kod LIKE 't_od_%'");
$eq('og ön deneme: testler sonrası değerler eski hâlinde', [$kiraOku() === $kira, $reOku() === $re], [true, true]);
Notlar::bellekSifirla();
foreach (glob($klasor . '/{,.}*', GLOB_BRACE) ?: [] as $f) {
    if (is_file($f) || is_link($f)) {
        @unlink($f);
    }
}
@rmdir($klasor);
