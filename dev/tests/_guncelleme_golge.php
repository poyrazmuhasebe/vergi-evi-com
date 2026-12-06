<?php
declare(strict_types=1);

/**
 * OG v2 İP-1 gölge altyapısı testleri (dev/test-araclar.php yükler; $eq kullanılır, AĞ YOK):
 *  - Database iç içe işlem (SAVEPOINT), açık işlemde begin reddi
 *  - Cache gölge kipi: dosya okunmaz/yazılmaz/silinmez; Arama\Dizin ve RateLimit gölgede dosyaya dokunmaz
 *  - Tax::izle (çalışma anı izi; clientParams ortak paketi "taşıma" sayılır)
 *  - Golge::dene: geçen paket → canlı DB ve önbellek klasörü birebir aynı; gölgede aracın patlaması (ek denetim) → başarısız;
 *    örtük commit → alarm + geri alındı; süre aşımı / açık işlem → yapılamadı
 *  - Yonetici: gölge başarısız → karantina (uygulanmaz, onaya sunulmaz, not düşer); yapılamadı → onaya düşer;
 *    gece paketi (cron) tek gölge; bozulursa kaynak kaynak ayrıştırma (bozan karantina, diğeri uygulanır; birlikte bozan ikili yakalanır)
 */

use App\Core\Cache;
use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Duman;
use App\Core\Guncelleme\Golge;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Notlar;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Yonetici;
use App\Core\RateLimit;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\Tools;

$db = Database::instance();
if (!Yonetici::tablolarHazir()) {
    $eq('og gölge: guncelleme tabloları yok', false, true);
    return;
}

// ---------------------------------------------------------------- 1) Database: iç içe işlem (SAVEPOINT)
$db->query("DELETE FROM settings WHERE skey LIKE 'og_golge_t%'");
$db->transaction(static function (Database $db): void {
    $db->insert('settings', ['skey' => 'og_golge_t1', 'svalue' => 'dis', 'sgroup' => 'genel', 'updated_at' => Database::now()]);
    try {
        $db->transaction(static function (Database $db): void {
            $db->insert('settings', ['skey' => 'og_golge_t2', 'svalue' => 'ic', 'sgroup' => 'genel', 'updated_at' => Database::now()]);
            throw new RuntimeException('iç hata');
        });
    } catch (RuntimeException) {
    }
    $db->transaction(static function (Database $db): void {
        $db->insert('settings', ['skey' => 'og_golge_t3', 'svalue' => 'ic2', 'sgroup' => 'genel', 'updated_at' => Database::now()]);
    });
});
$eq('og gölge db: iç hata yalnız kendi SAVEPOINT\'ine döner, dış ve diğer iç işlem kalır',
    array_column($db->fetchAll("SELECT skey FROM settings WHERE skey LIKE 'og_golge_t%' ORDER BY skey"), 'skey'), ['og_golge_t1', 'og_golge_t3']);
$db->begin();
$db->transaction(static fn (Database $db) => $db->insert('settings', ['skey' => 'og_golge_t4', 'svalue' => 'x', 'sgroup' => 'genel', 'updated_at' => Database::now()]));
$reddedildi = false;
try {
    $db->begin();
} catch (LogicException) {
    $reddedildi = true;
}
$eq('og gölge db: dış işlem içinde iç transaction RELEASE edilir ama dış ROLLBACK hepsini geri alır; ikinci begin reddedilir',
    [$reddedildi, $db->inTransaction(), $db->rollBack(), $db->rollBack(), (int) $db->value("SELECT COUNT(*) FROM settings WHERE skey = 'og_golge_t4'")], [true, true, true, false, 0]);
$db->query("DELETE FROM settings WHERE skey LIKE 'og_golge_t%'");

// ---------------------------------------------------------------- 2) Cache gölge kipi + yan etkili bileşenler
$klasorOzeti = static function (): array {
    $out = [];
    $k = Cache::klasor();
    if (!is_dir($k)) {
        return [];
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($k, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile()) {
            $out[substr($f->getPathname(), strlen($k))] = md5_file($f->getPathname());
        }
    }
    ksort($out);
    return $out;
};
Cache::set('og_golge_canli', 'canli', 600);
$dosya = Cache::klasor() . '/og_golge_canli.cache.php';
$once = $klasorOzeti();
Cache::golgeKipi(true);
$g1 = [Cache::get('og_golge_canli'), Cache::golgede()];
Cache::set('og_golge_canli', 'golge', 600);
Cache::set('og_golge_yeni', 'golge', 600);
$g2 = [Cache::get('og_golge_canli'), Cache::remember('og_golge_hesap', 60, static fn () => 'uretildi')];
Cache::forget('og_golge_canli');
Cache::clear();
App\Core\Search::flush(); // Dizin::gecersiz → gölgede manifest silinmez
App\Core\Arama\Dizin::parcalar(); // gölgede bellekte üretilir, diske yazılmaz
$rl = RateLimit::hit('og-golge-test', 1, 60) && RateLimit::hit('og-golge-test', 1, 60);
Cache::golgeKipi(false);
App\Core\Arama\Dizin::sifirla();
$eq('og gölge cache: dosya okunmaz (null), yazılan yalnız bellekte; forget/clear/arama/hız sınırı dosyaya dokunmaz',
    [$g1, $g2, $rl, $klasorOzeti() === $once, is_file($dosya), Cache::get('og_golge_canli'), Cache::golgede()],
    [[null, true], ['golge', 'uretildi'], true, true, true, 'canli', false]);
Cache::forget('og_golge_canli');

// ---------------------------------------------------------------- 3) Tax::izle
$iz = [];
$disIz = [];
Tax::izle(static function () use (&$iz): void {
    Tax::izle(static function (): void {
        Tax::get('kira_artis_tablosu');
        Tax::get('kredi_kkdf_tuketici'); // eski anahtar → ortak anahtar
    }, $iz);
    Tax::clientParams(['kiraartis_ozel_yok']);
    Tax::getAt('asgari_ucret_brut', new DateTimeImmutable('2026-06-01'));
}, $disIz);
$eq('og gölge iz: iç iz okunanları (takma ad çözülmüş) verir; dışa eklenir; clientParams ortak paketi taşıma, ek anahtar kullanım sayılır',
    [$iz, $disIz], [['kira_artis_tablosu', 'kkdf_tuketici'], ['asgari_ucret_brut', 'kira_artis_tablosu', 'kiraartis_ozel_yok', 'kkdf_tuketici']]);
$eq('og gölge iz: iz kapalıyken okuma iz bırakmaz (iç içe sonrası sıfır)', [Tax::izle(static fn () => 5), Tax::izle(static fn () => null, $bos), $bos], [5, null, []]);

// ---------------------------------------------------------------- 4) Golge::dene
$depo = new Depo();
$kiraOku = static fn (): string => (string) $db->value("SELECT svalue FROM settings WHERE skey = 'kira_artis_tablosu'");
$kira = $kiraOku();
$kiraSatir = static function (float $oran = 30.95): array {
    return Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', [$oran, '2026-12-03']) + ['param_adi' => 'Kira', 'kategori' => null, 'karantina' => false];
};
// Az sayıda araçla hızlı Duman (tam liste yalnız ilk koşuda)
$secili = array_values(array_filter(Tools::active(), static fn (array $t): bool => in_array($t['module'] ?? '', ['kiraartis', 'reeskont', 'kdv', 'gecikmezammi'], true)));
$hizli = static fn (array $ek = []) => new Duman($ek, $secili);
$kiraYeniMi = static fn (): bool => isset(json_decode(Tax::get('kira_artis_tablosu'), true)['2026-11']);

Tax::get('kira_artis_tablosu'); // param_values / settings önbellek dosyaları dolsun (canlı durum)
Settings::all();
$once = $klasorOzeti();
$gorulen = null;
$g = (new Golge($depo, null, new Duman([static function () use (&$gorulen, $kiraYeniMi): array {
    $gorulen = $kiraYeniMi(); // gölgede yeni değer görünür olmalı (eski dosya önbelleği gizlememeli)
    return [];
}])))->dene([$kiraSatir()]);
$eq('og gölge: tam duman geçer (tüm araç sayfaları + taban vakaları), gölgede yeni değer görünür, etkilenen araç izden bulunur',
    [$g['durum'], $g['alarm'], $gorulen, $g['sayfa'] > 100, $g['vaka'] > 500, in_array('kira-artis-orani-hesaplama', $g['etkilenen'], true), $g['yazim'], count($g['son_durum'])],
    ['gecti', false, true, true, true, true, 1, 1]);
$eq('og gölge: ROLLBACK sonrası canlı DB ve önbellek klasörü birebir aynı, gölge kapalı, işlem yok',
    [$kiraOku() === $kira, $klasorOzeti() === $once, Cache::golgede(), Golge::aktif(), $db->inTransaction(), $kiraYeniMi()], [true, true, false, false, false, false]);

// Gölgede bir aracın patlaması (yalnız yeni değerle hata veren denetim) → başarısız (F), canlı aynı
$once = $klasorOzeti();
$g = (new Golge($depo, null, $hizli([static function () use ($kiraYeniMi): array {
    if ($kiraYeniMi()) {
        throw new RuntimeException('kira aracı yeni tabloyla patladı');
    }
    return [];
}])))->dene([$kiraSatir()]);
$eq('og gölge: araç gölgede patlarsa başarısız; neden yazılır; canlı DB ve önbellek değişmez',
    [$g['durum'], $g['alarm'], str_contains($g['neden'], 'patladı'), $kiraOku() === $kira, $klasorOzeti() === $once, Cache::golgede()], ['basarisiz', false, true, true, true, false]);

// Örtük commit (render yolunda DDL benzeri): nöbetçi yakalar, yazılan değer GERİ ALINIR, alarm
$g = (new Golge($depo, null, $hizli([static function () use ($db): array {
    $db->pdo()->commit();
    return [];
}])))->dene([$kiraSatir()]);
$eq('og gölge: örtük commit → alarm + başarısız; yazılan değer geri alındı',
    [$g['durum'], $g['alarm'], str_contains($g['neden'], 'örtük commit'), $kiraOku() === $kira, $db->inTransaction()], ['basarisiz', true, true, true, false]);

// Süre aşımı ve açık işlem → yapılamadı (onaya düşürülecek)
$g = (new Golge($depo, null, $hizli(), 0.0001))->dene([$kiraSatir()]);
$eq('og gölge: süre sınırı aşılırsa yapılamadı, canlı aynı', [$g['durum'], str_contains($g['neden'], 'süre'), $kiraOku() === $kira], ['yapilamadi', true, true]);
$db->begin();
$g = (new Golge($depo, null, $hizli()))->dene([$kiraSatir()]);
$db->rollBack();
$eq('og gölge: açık işlem varken başlamaz', [$g['durum'], str_contains($g['neden'], 'Açık bir veritabanı işlemi')], ['yapilamadi', true]);
// Uygulamada biçim hatası (ör. tablo yok) → başarısız, ROLLBACK
$g = (new Golge($depo, null, $hizli()))->dene([Sonuc::tabloSatiri('og_olmayan_tablo', '2026-11', 1.0) + ['param_adi' => 'x']]);
$eq('og gölge: gölgede uygulama hatası → başarısız (hiçbir şey kalmaz)', [$g['durum'], str_contains($g['neden'], 'uygulama başarısız'), $db->inTransaction()], ['basarisiz', true, false]);

// ---------------------------------------------------------------- 5) Yonetici: karantina / onaya düşme / paket
$sahteKaynak = static function (string $kod, array $param, callable $s, bool $oto = true): Kaynak {
    return new class ($kod, $param, $s, $oto) implements Kaynak {
        public function __construct(private string $k, private array $p, private $s, private bool $o)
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
        public function otomatikUygunMu(): bool { return $this->o; }
        public function sorgula(Istemci $http): Sonuc { return ($this->s)($http); }
    };
};
$kKira = $sahteKaynak('t_golge_kira', ['kira_artis_tablosu'], static fn () => Sonuc::veriler([Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', [30.95, '2026-12-03'])]));
$reOku = static fn (): string => (string) $db->value("SELECT svalue FROM settings WHERE skey = 'tcmb_reeskont_avans_tarihcesi'");
$re = $reOku();
$kRe = $sahteKaynak('t_golge_re', ['tcmb_reeskont_avans_tarihcesi'], static fn () => Sonuc::veriler([Sonuc::tabloSatiri('tcmb_reeskont_avans_tarihcesi', '2026-12-13', ['2026-12-13', 37.5, 38.5])]));
$reYeniMi = static fn (): bool => str_contains(Tax::get('tcmb_reeskont_avans_tarihcesi'), '2026-12-13');
$patlayan = static fn (callable $kosul) => new Golge($depo, null, $hizli([static function () use ($kosul): array {
    if ($kosul()) {
        throw new RuntimeException('araç bozuldu');
    }
    return [];
}]));

Notlar::bellekSifirla();
$y = (new Yonetici(null, [$kKira, $kRe]))->golgeKullan($patlayan($kiraYeniMi));
$r = $y->sorgula('t_golge_kira', true, 'panel', 0);
$satir = $db->fetch('SELECT durum, onay_durumu, uygulandi, degisiklikler FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]);
$json = json_decode((string) $satir['degisiklikler'], true);
$notlar = array_values(array_filter(Notlar::bellek(), static fn ($n) => $n['kod'] === 't_golge_kira'));
$eq('og gölge yönetici: gölge başarısız → karantina (F), uygulanmaz, onaya sunulmaz, geçmişte golge+karantina, uyarı notu',
    [$r['durum'], $r['uygulandi'], $r['onay_bekliyor'], $r['karantina']['kategori'] ?? null, $satir['durum'], $satir['onay_durumu'], (int) $satir['uygulandi'],
        $json['golge']['durum'] ?? null, $json['degisiklikler'][0]['kategori'] ?? null, $kiraOku() === $kira, $notlar[0]['tur'] ?? null, $notlar[0]['onem'] ?? null,
        $notlar[0]['gecmis_id'] ?? null, $y->kaynakAyar('t_golge_kira')['son_durum']],
    ['karantina', false, false, 'F', 'karantina', 'yok', 0, 'basarisiz', 'F', true, 'karantina', 'uyari', $r['gecmis_id'], 'karantina']);

$y = (new Yonetici(null, [$kKira]))->golgeKullan(new Golge($depo, null, $hizli(), 0.0001));
$r = $y->sorgula('t_golge_kira', true, 'panel', 0);
$eq('og gölge yönetici: gölge yapılamadı → otomatik uygulanmaz, onaya düşer (fail-closed) + not',
    [$r['durum'], $r['uygulandi'], $r['onay_bekliyor'], $r['degisiklikler'][0]['guvenli'], str_contains($r['degisiklikler'][0]['neden'], 'Gölge denetimi yapılamadı'), $kiraOku() === $kira,
        in_array('golge_yapilamadi', array_column(Notlar::bellek(), 'tur'), true)],
    ['guncelleme_var', false, true, false, true, true, true]);
$y->oneriReddet((int) $r['gecmis_id'], 0);

$y = (new Yonetici(null, [$kKira]))->golgeKullan(new Golge($depo, null, $hizli()));
$r = $y->sorgula('t_golge_kira', true, 'panel', 0);
$eq('og gölge yönetici: gölge geçerse uygulanır; geçmişte gölge kanıtı; geri alınabilir',
    [$r['durum'], $r['uygulandi'], $r['golge']['durum'] ?? null, $kiraYeniMi(), ($y->gecmisSatiri($db->fetch('SELECT * FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]))['golge']['durum'] ?? null)],
    ['guncelleme_var', true, 'gecti', true, 'gecti']);
$y->geriAl((int) $r['gecmis_id'], 0);
$eq('og gölge yönetici: geri alındı', $kiraOku(), $kira);

// Yönetici onayı da gölgeden geçer: gölge başarısızsa onay reddedilir, değer yazılmaz
$y = (new Yonetici(null, [$kKira]))->golgeKullan($patlayan($kiraYeniMi));
$r = $y->sorgula('t_golge_kira', false, 'panel', 0);
$kodH = 0;
try {
    $y->oneriOnayla((int) $r['gecmis_id'], 0);
} catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
    $kodH = $e->getCode();
}
$eq('og gölge yönetici: öneri onayı gölgede bozulursa 422, değer yazılmaz, öneri bekler',
    [$kodH, $kiraOku() === $kira, $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']])], [422, true, 'bekliyor']);
$y->oneriReddet((int) $r['gecmis_id'], 0);

// Gece paketi (cron): iki yapılandırılmış kaynak tek gölgede; bozulursa ayrıştırma
$aktifEski = Settings::get('otomatik_guncelleme_aktif', '0');
$sonCalismaEski = Settings::get('otomatik_guncelleme_son_calisma');
Settings::set('otomatik_guncelleme_aktif', '1');
$paket = static function (Golge $golge) use ($kKira, $kRe): array {
    $y = (new Yonetici(null, [$kKira, $kRe]))->golgeKullan($golge);
    $y->kaynakAyarla('t_golge_kira', true, true);
    $y->kaynakAyarla('t_golge_re', true, true);
    $c = $y->cron(true);
    return [$y, $c, array_column($c['sonuclar'], 'durum', 'kod')];
};
$geriAlHepsi = static function (Yonetici $y, array $c): void {
    foreach ($c['sonuclar'] as $s) {
        if ($s['uygulandi']) {
            $y->geriAl((int) $s['gecmis_id'], 0);
        }
    }
};
[$y, $c, $d] = $paket(new Golge($depo, null, $hizli()));
$eq('og gölge paket: sorunsuz gece → TEK gölge koşusu, iki kaynak birlikte uygulanır',
    [count($c['golge']), $c['golge'][0]['kodlar'] ?? null, $d, $kiraYeniMi(), $reYeniMi()],
    [1, ['t_golge_kira', 't_golge_re'], ['t_golge_kira' => 'guncelleme_var', 't_golge_re' => 'guncelleme_var'], true, true]);
$geriAlHepsi($y, $c);

[$y, $c, $d] = $paket($patlayan($kiraYeniMi));
$eq('og gölge paket: kira bozuyor → paket başarısız, ayrıştırma: kira karantina, reeskont uygulanır (3 koşu)',
    [count($c['golge']), array_column($c['golge'], 'durum'), $d, $kiraOku() === $kira, $reYeniMi()],
    [3, ['basarisiz', 'basarisiz', 'gecti'], ['t_golge_kira' => 'karantina', 't_golge_re' => 'guncelleme_var'], true, true]);
$geriAlHepsi($y, $c);

[$y, $c, $d] = $paket($patlayan(static fn (): bool => $kiraYeniMi() && $reYeniMi()));
$eq('og gölge paket: ikisi ayrı ayrı zararsız ama BİRLİKTE bozuyor → yalnız ilki uygulanır, ikincisi karantina (canlıya giden küme bütün olarak denendi)',
    [array_column($c['golge'], 'durum'), $d, $kiraYeniMi(), $reOku() === $re],
    [['basarisiz', 'gecti', 'basarisiz'], ['t_golge_kira' => 'guncelleme_var', 't_golge_re' => 'karantina'], true, true]);
$geriAlHepsi($y, $c);
$eq('og gölge paket: testler sonrası canlı değerler eski hâlinde', [$kiraOku() === $kira, $reOku() === $re], [true, true]);

Settings::set('otomatik_guncelleme_aktif', $aktifEski);
Settings::set('otomatik_guncelleme_son_calisma', $sonCalismaEski);
$db->query("DELETE FROM guncelleme_kaynak WHERE kod IN ('t_golge_kira', 't_golge_re')");
Notlar::bellekSifirla();
