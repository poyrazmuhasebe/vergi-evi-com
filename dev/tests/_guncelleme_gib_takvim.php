<?php
declare(strict_types=1);

/**
 * OG v2 dalga 2 — GİB vergi takvimi kaynağı (gib_takvim), Istemci::post, takvim hedefi (Uygulayici/Dogrulayici), gün içi ek kontrol,
 * T4 duyuru/RG izleme, M7. AĞ YOK: sahte İstemci + dev/tests/gib-takvim-fikstur (GİB API yanıtları, 05.12.2026; duyuru HTML gövdeleri
 * boşaltılmış). Test veritabanında değiştirilen takvim kayıtları, ayarlar ve geçmiş satırları sonunda geri yüklenir.
 */

use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Dogrulayici;
use App\Core\Guncelleme\Duman;
use App\Core\Guncelleme\Golge;
use App\Core\Guncelleme\GuncellemeHatasi;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\KaynakKaydi;
use App\Core\Guncelleme\Kaynaklar\GibTakvimTeyit;
use App\Core\Guncelleme\Kaynaklar\GibVergiTakvimi;
use App\Core\Guncelleme\Notlar;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\TakvimKaynagi;
use App\Core\Guncelleme\Uygulayici;
use App\Core\Guncelleme\Yanit;
use App\Core\Guncelleme\Yonetici;
use App\Core\Settings;
use App\Core\Takvim;
use App\Core\Tools;

$db = Database::instance();
if (!Yonetici::tablolarHazir()) {
    $eq('gib-takvim: güncelleme tabloları yok', false, true);
    return;
}
$fx = __DIR__ . '/gib-takvim-fikstur/';
$takvimJson = (string) file_get_contents($fx . 'takvim-2026-12-05.json');
$duyuruJson = (string) file_get_contents($fx . 'duyuru-2026-12-05.json');
$BUGUN = '2026-12-05';
$K = GibVergiTakvimi::KOD;

/** Sahte istemci: POST adresine göre fikstür (callable olabilir); GET yasak. */
$sahte = static function (mixed $takvim, mixed $duyuru = null): Istemci {
    return new class ($takvim, $duyuru) extends Istemci {
        public array $cagrilar = [];

        public function __construct(public mixed $takvim, public mixed $duyuru)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            throw new IstemciHatasi('GET beklenmiyordu: ' . $url);
        }

        protected function gonderPost(string $url, string $govde, array $basliklar, int $zamanAsimi): Yanit
        {
            $this->cagrilar[] = [$url, $govde, $basliklar];
            $y = str_contains($url, '/duyuru/') ? $this->duyuru : $this->takvim;
            if ($y === null) {
                throw new IstemciHatasi('Fikstür yok: ' . $url);
            }
            $y = is_callable($y) ? $y($url, $govde) : $y;
            return $y instanceof Yanit ? $y : new Yanit(200, (string) $y, [], $url);
        }
    };
};
/** GİB takvim fikstürünü değiştirir: $f(array &$kayit) her kayda uygulanır. */
$degistir = static function (callable $f) use ($takvimJson): string {
    $d = json_decode($takvimJson, true);
    foreach ($d['resultContainer']['content'] as &$g) {
        $f($g);
    }
    unset($g);
    return (string) json_encode($d, JSON_UNESCAPED_UNICODE);
};
$hata = static function (callable $f): string {
    try {
        $f();
        return '';
    } catch (\Throwable $e) {
        return $e->getMessage();
    }
};
$satir = static fn (string $baslik): ?array => $db->fetch('SELECT id, tarih, aciklama, kaynak FROM takvim WHERE baslik = ? AND is_active = 1', [$baslik]) ?: null;

// ------------------------------------------------------------------ 1) Istemci::post (T1)
$h = $sahte('{"ok":1}');
$y = $h->post('https://gib.gov.tr/api/x', ['a' => 'ç']);
$eq('post: JSON gövde, Content-Type zorunlu application/json (çağıranınki yok sayılır), yanıt', [
    $y->govde, $h->cagrilar[0][1], $h->cagrilar[0][2],
], ['{"ok":1}', '{"a":"ç"}', ['Content-Type' => 'application/json']]);
$h->post('https://gib.gov.tr/api/x', '{"b":2}', ['content-type' => 'text/plain', 'X-A' => '1']);
$eq('post: metin gövde + ek başlık; content-type ezilir', $h->cagrilar[1][2], ['X-A' => '1', 'Content-Type' => 'application/json']);
$red = [
    'izinsiz alan' => $hata(static fn () => $sahte('{}')->post('https://evil.com/api', [])),
    'http' => $hata(static fn () => $sahte('{}')->post('http://gib.gov.tr/api', [])),
    'IP' => $hata(static fn () => $sahte('{}')->post('https://127.0.0.1/api', [])),
    'port' => $hata(static fn () => $sahte('{}')->post('https://gib.gov.tr:8443/api', [])),
    'büyük gövde' => $hata(static fn () => $sahte('{}')->post('https://gib.gov.tr/api', ['x' => str_repeat('a', Istemci::AZAMI_ISTEK_GOVDESI)])),
    'geçersiz JSON metni' => $hata(static fn () => $sahte('{}')->post('https://gib.gov.tr/api', '{bozuk')),
    'yönlendirme' => $hata(static fn () => $sahte(new Yanit(302, '', ['location' => 'https://gib.gov.tr/baska'], ''))->post('https://gib.gov.tr/api', [])),
    'HTTP 500' => $hata(static fn () => $sahte(new Yanit(500, 'x', [], ''))->post('https://gib.gov.tr/api', [])),
    'büyük yanıt' => $hata(static fn () => $sahte(new Yanit(200, str_repeat('a', Istemci::AZAMI_BAYT + 1), [], ''))->post('https://gib.gov.tr/api', [])),
];
$eq('post: SSRF/boyut/yönlendirme/HTTP denetimleri (hepsi reddedilir)', array_keys(array_filter($red, static fn ($m) => $m === '')), []);
$eq('post: yönlendirme mesajı açık', str_contains($red['yönlendirme'], 'yönlendirme izlenmez'), true);
$sinif = new \ReflectionClass(Istemci::class);
$eq('post: geriye uyum — gonder() imzası değişmedi, gonderPost ayrı', [
    $sinif->getMethod('gonder')->getNumberOfParameters(), $sinif->getMethod('gonderPost')->isProtected(),
], [3, true]);

// ------------------------------------------------------------------ 2) Saf yardımcılar
$eq('dönem: GİB periodDescription ve site başlığı aynı biçime', [
    GibVergiTakvimi::gibDonemi('Kasım 2026 Dönemi'), GibVergiTakvimi::gibDonemi('16-30 Kasım 2026 Dönemi'), GibVergiTakvimi::gibDonemi('1-15 Aralık 2026 Dönemi'),
    GibVergiTakvimi::gibDonemi('2025 Yılı'), GibVergiTakvimi::siteDonemi('KDV beyannamesi ve ödemesi (Kasım 2026)'),
    GibVergiTakvimi::siteDonemi('ÖTV (I) sayılı liste beyannamesi (16–30 Kasım 2026)'), GibVergiTakvimi::siteDonemi('ÖTV (I) sayılı liste beyannamesi (1–15 Aralık 2026)'),
    GibVergiTakvimi::siteDonemi('Geri kazanım katılım payı beyannamesi (Ekim–Aralık 2026)'), GibVergiTakvimi::siteDonemi('SGK prim ödemesi (Kasım 2026 primleri)'),
], ['2026-11', '2026-11/2', '2026-12/1', null, '2026-11', '2026-11/2', '2026-12/1', null, '2026-11']);
$ist = static fn (string $s) => new \DateTimeImmutable($s, new \DateTimeZone('Europe/Istanbul'));
$eq('gün içi dilim: 12:00/15:00/17:30, bir kez; kaçırılan dilimler tek koşuda', [
    GibVergiTakvimi::gunIciDilim($ist('2026-12-08 11:59'), ''), GibVergiTakvimi::gunIciDilim($ist('2026-12-08 12:05'), ''),
    GibVergiTakvimi::gunIciDilim($ist('2026-12-08 12:50'), '2026-12-08 12:00'), GibVergiTakvimi::gunIciDilim($ist('2026-12-08 16:10'), '2026-12-08 12:00'),
    GibVergiTakvimi::gunIciDilim($ist('2026-12-08 23:00'), '2026-12-07 17:30'), GibVergiTakvimi::gunIciDilim($ist('2026-12-08 23:00'), '2026-12-08 17:30'),
    GibVergiTakvimi::gunIciDilim(new \DateTimeImmutable('2026-12-08 09:10', new \DateTimeZone('UTC')), ''),
], [null, '2026-12-08 12:00', null, '2026-12-08 15:00', '2026-12-08 17:30', null, '2026-12-08 12:00']);
$eq('kaynak kaydı: klasörden bulunur, takvim kaynağı, otomatik değil, parametre yok', [
    KaynakKaydi::bul($K) instanceof TakvimKaynagi, KaynakKaydi::bul($K)?->otomatikUygunMu(), KaynakKaydi::bul($K)?->parametreler(),
], [true, false, []]);

// ------------------------------------------------------------------ 3) Fark yok (05.12.2026 gerçek GİB yanıtı, test veritabanı takvimi)
$tumTakvim = $db->fetchAll('SELECT id, tarih, aciklama, kaynak, updated_at FROM takvim ORDER BY id');
$geriYukle = static function () use ($db, $tumTakvim): void {
    foreach ($tumTakvim as $r) {
        $db->update('takvim', ['tarih' => $r['tarih'], 'aciklama' => $r['aciklama'], 'kaynak' => $r['kaynak'], 'updated_at' => $r['updated_at']], 'id = :id', ['id' => $r['id']]);
    }
    Takvim::flush();
};
$maxGecmis = (int) $db->value('SELECT COALESCE(MAX(id), 0) FROM guncelleme_gecmis');
$KT = GibTakvimTeyit::KOD;
$kaynakSatirlari = [];
foreach ([$K, $KT] as $kk) {
    $kaynakSatirlari[$kk] = $db->fetch('SELECT * FROM guncelleme_kaynak WHERE kod = ?', [$kk]) ?: null;
}
// 0085'in kurduğu ayar: gib_takvim otomatik kapalı, gib_takvim_teyit otomatik açık
$kaynakAyarla = static function (string $kod, int $aktif, int $otomatik) use ($db): void {
    if ($db->value('SELECT 1 FROM guncelleme_kaynak WHERE kod = ?', [$kod])) {
        $db->update('guncelleme_kaynak', ['aktif' => $aktif, 'otomatik_uygula' => $otomatik], 'kod = :k', ['k' => $kod]);
    } else {
        $db->insert('guncelleme_kaynak', ['kod' => $kod, 'aktif' => $aktif, 'otomatik_uygula' => $otomatik, 'son_durum' => '', 'son_mesaj' => '', 'updated_at' => Database::now()]);
    }
};
$kaynakAyarla($K, 1, 0);
$kaynakAyarla($KT, 1, 1);
$m0085 = require dirname(__DIR__, 2) . '/database/migrations/0085_gib_takvim_kaynagi.php';
$ayarlar = [];
foreach (['otomatik_guncelleme_aktif', 'otomatik_guncelleme_son_calisma', GibVergiTakvimi::GUN_ICI_AYARI] as $a) {
    $ayarlar[$a] = $db->value('SELECT svalue FROM settings WHERE skey = ?', [$a]);
}
$secili = array_values(array_filter(Tools::active(), static fn (array $t): bool => ($t['module'] ?? '') === 'kdv'));
$hizliGolge = static fn () => new Golge(new Depo(), $BUGUN, new Duman([], $secili));
$yon = static fn (Istemci $h) => (new Yonetici($h, [new GibVergiTakvimi($BUGUN), new GibTakvimTeyit($BUGUN)], null, $BUGUN))->golgeKullan($hizliGolge());

$gib = GibVergiTakvimi::cek($sahte($takvimJson), $BUGUN, '2027-01-19');
$site = GibVergiTakvimi::siteKayitlari($BUGUN, '2027-01-19');
$k = GibVergiTakvimi::karsilastir(is_array($gib) ? $gib : [], $site, $BUGUN);
$eq('fark yok: 43 pencere içi GİB kaydı (8 pencere dışı e-Defter atılır), 24 site kaydı (haberleşme + YAKV + 7440 dahil) eşleşir ve hepsi uyumlu, uzatma yok', [
    is_array($gib) ? count($gib) : $gib->mesaj, $k['eslesen'], $k['uyumlu'], $k['uzatma'],
], [43, 24, 24, 0]);
$eq('fark yok: öneri yok; teyit ibaresi değişiklikleri AYRI listede (4, e-Defter, tarih aynı); tek not = kapsam dışı türler', [
    $k['degisiklikler'], $k['teyit'], count($k['teyit_degisiklikler']),
    count(array_filter($k['teyit_degisiklikler'], static fn ($d) => str_contains($d['deger']['aciklama'], GibVergiTakvimi::TEYIT_IBARESI))),
    count(array_filter($k['teyit_degisiklikler'], static fn ($d) => $d['guvenli'])),
    count($k['bildirimler']), str_starts_with($k['bildirimler'][0]['baslik'] ?? '', 'Sitenin takviminde bulunmayan GİB türleri'),
    in_array('Haberleşme Vergisi Beyan ve Ödemesi', $k['kapsam_disi'], true),
    in_array('Yerel Asgari Tamamlayıcı Kurumlar Vergisi Beyan ve Ödemesi', $k['kapsam_disi'], true), count($k['kapsam_disi']),
    str_contains($k['bildirimler'][0]['baslik'] ?? '', 'Haberleşme') || str_contains($k['bildirimler'][0]['baslik'] ?? '', 'Yerel Asgari')
        || str_contains($k['bildirimler'][0]['baslik'] ?? '', '7440'),
], [[], 4, 4, 0, 4, 1, true, false, false, 13, false]);
// Kapsam ekleme (06.12.2026): haberleşme (Kasım 2026) ve 2025 YAKV GİB kayıtlarıyla birebir (31.12.2026), sınıf eşlemesi iki yönlü
$kBul = static function (string $tur) use ($site): array {
    foreach ($site as $s) {
        if ($s['tur'] === $tur && substr($s['tarih'], 0, 7) === '2026-12') {
            return $s;
        }
    }
    return [];
};
$gBul = static function (string $baslik) use ($gib): array {
    foreach (is_array($gib) ? $gib : [] as $g) {
        if ($g['title'] === $baslik) {
            return $g;
        }
    }
    return [];
};
$eq('kapsam ekleme: GİB ↔ site sınıfı haberlesme/yakv, aynı son gün (31.12.2026), dönem okuma (Kasım 2026 / YAKV ±15 gün)', [
    GibVergiTakvimi::gibSinifi($gBul('Haberleşme Vergisi Beyan ve Ödemesi')), GibVergiTakvimi::siteSinifi($kBul('haberlesme')),
    GibVergiTakvimi::gibSinifi($gBul('Yerel Asgari Tamamlayıcı Kurumlar Vergisi Beyan ve Ödemesi')), GibVergiTakvimi::siteSinifi($kBul('yakv')),
    GibVergiTakvimi::siteSinifi(['tur' => 'kurumlar', 'baslik' => '2026 hesap dönemi kurumlar vergisi beyannamesi ve ödemesi']),
    $gBul('Haberleşme Vergisi Beyan ve Ödemesi')['stop'] ?? null, $kBul('haberlesme')['tarih'] ?? null, $kBul('yakv')['tarih'] ?? null,
    GibVergiTakvimi::siteDonemi($kBul('haberlesme')['baslik'] ?? ''), GibVergiTakvimi::siteDonemi($kBul('yakv')['baslik'] ?? ''),
], ['haberlesme', 'haberlesme', 'yakv', 'yakv', 'kurumlar', '2026-12-31', '2026-12-31', '2026-12-31', '2026-11', null]);
// Site kaydı tarihi kaydırılırsa (ör. panelden yanlış girildi) GİB farkı not olarak düşer — eşleme gerçekten bu kayıtları karşılaştırıyor
$kHab = $kBul('haberlesme');
$kFark = GibVergiTakvimi::karsilastir(is_array($gib) ? $gib : [], array_map(static fn ($s) => $s['id'] === ($kHab['id'] ?? 0) ? ['tarih' => '2027-01-04'] + $s : $s, $site), $BUGUN);
$eq('kapsam ekleme: haberleşme site tarihi 04.01.2027 → "GİB son günü sitedekinden ERKEN" notu, uyumlu 23 (7440 dahil)', [
    $kFark['uyumlu'], (bool) array_filter($kFark['bildirimler'], static fn ($b) => str_contains($b['baslik'], 'ERKEN') && str_contains($b['baslik'], 'Haberleşme vergisi'))], [23, true]);
// 7440 taksitleri (06.12.2026): GİB "7440 Sayılı Kanunun Taksit Ödemesi" (dönem "43. Taksit", okunmaz → ±15 gün) ↔ site 43. taksit, aynı son gün
$g7440 = $gBul('7440 Sayılı Kanunun Taksit Ödemesi');
$k7440 = $kBul('yapilandirma');
$eq('7440: GİB ↔ site sınıfı y7440, 43. taksit, aynı son gün 31.12.2026, dönem okunmaz (±15 gün), kapsam dışı listesinde değil', [
    GibVergiTakvimi::gibSinifi($g7440), GibVergiTakvimi::siteSinifi($k7440), $g7440['period'] ?? null, $k7440['baslik'] ?? null,
    $g7440['stop'] ?? null, $k7440['tarih'] ?? null, GibVergiTakvimi::gibDonemi($g7440['period'] ?? ''), GibVergiTakvimi::siteDonemi($k7440['baslik'] ?? ''),
    in_array('7440 Sayılı Kanunun Taksit Ödemesi', $k['kapsam_disi'], true)],
    ['y7440', 'y7440', '43. Taksit', '7440 sayılı Kanun yapılandırması 43. taksit ödemesi', '2026-12-31', '2026-12-31', null, null, false]);
// GİB bir sonraki taksiti (44., 01.02.2027) yayımladığında ±15 gün içinde yalnız 44. taksit kaydı aday: 43. taksite yanlış eşleşmez
$k7440b = GibVergiTakvimi::karsilastir([['id' => 1, 'title' => '7440 Sayılı Kanunun Taksit Ödemesi', 'description' => '7440 Sayılı Kanun Uyarınca Ödenmesi Gereken 44. Taksit Ödemesi',
    'period' => '44. Taksit', 'stop' => '2027-02-01', 'priority' => 1]], GibVergiTakvimi::siteKayitlari('2026-12-20', '2027-02-10'), '2026-12-20');
$eq('7440: 44. taksit (01.02.2027) site kaydıyla uyumlu; 43. taksit (31.12.2026, ufuk içinde) GİB listesinde yoksa ters denetim notu düşer', [
    $k7440b['uyumlu'], (bool) array_filter($k7440b['bildirimler'], static fn ($b) => str_contains($b['baslik'], 'Sitede var') && str_contains($b['baslik'], '43. taksit'))], [1, true]);
// Küresel ATV (06.12.2026): GİB fikstüründe bu tür yok → eşleme satırı eklenmedi. GİB'in 2024 dönemi için kullandığı başlıklar
// (canlı API, 06.12.2026) sınıfsız kalır ve "kapsam dışı" notuna düşer; site kaydı da sınıfsız (ters denetime girmez).
$kKakv = ['id' => 0, 'title' => 'Küresel Asgari Tamamlayıcı Kurumlar Vergisi Beyan ve Ödemesi', 'description' => '2025 Yılına İlişkin Küresel Asgari Tamamlayıcı Kurumlar Vergisinin Beyanı ve Ödemesi',
    'period' => '2025 Yılı', 'stop' => '2027-03-31'];
$kKakvK = GibVergiTakvimi::karsilastir([$kKakv], [['id' => 1, 'tarih' => '2027-03-31', 'baslik' => '2025 hesap dönemi küresel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi (genel süre)',
    'aciklama' => '', 'kaynak' => '', 'tur' => 'kakv']], '2027-03-01');
$eq('küresel ATV: eşleme yok — GİB kaydı kapsam dışı, site kaydı sınıfsız, "sitede var GİB\'de yok" notu çıkmaz', [
    GibVergiTakvimi::gibSinifi($kKakv), GibVergiTakvimi::siteSinifi(['tur' => 'kakv', 'baslik' => '2025 hesap dönemi küresel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi (genel süre)']),
    $kKakvK['kapsam_disi'], $kKakvK['eslesen'], (bool) array_filter($kKakvK['bildirimler'], static fn ($b) => str_contains($b['baslik'], 'Sitede var'))],
    [null, null, ['Küresel Asgari Tamamlayıcı Kurumlar Vergisi Beyan ve Ödemesi'], 0, false]);

Notlar::bellekSifirla();
$h = $sahte($takvimJson, $duyuruJson);
$yh = $yon($h);
$r = $yh->sorgula($K, true, 'cron', 0);
$tarihlerAyni = static fn (): bool => $db->fetchAll('SELECT id, tarih FROM takvim ORDER BY id') === array_map(static fn ($x) => ['id' => $x['id'], 'tarih' => $x['tarih']], $tumTakvim);
$eq('yonetici fark yok (gib_takvim): 2 POST (takvim + duyuru), "GİB\'le uyumlu", öneri yok, hiçbir tarih değişmez, 1 not', [
    count($h->cagrilar), $r['durum'], $r['uygulandi'], $r['onay_bekliyor'], str_contains($r['mesaj'], "24'i GİB'le uyumlu"), $tarihlerAyni(), $r['bildirim'] ?? null,
], [2, 'guncel', false, false, true, true, 1]);
$govde = json_decode($h->cagrilar[0][1], true);
$eq('yonetici: GİB isteği pencere [bugün, bugün+45] ve sayfa 0', [$govde['searchRequestListDTOS'][0]['value'] ?? null, str_contains($h->cagrilar[0][0], 'page=0&size=100')],
    ['2026-12-05T00:00:00,2027-01-19T23:59:59', true]);
// Teyit kaynağı aynı istemciyle: GİB yeniden çağrılmaz; otomatik uygulanır (gölgeden geçer), ayrı geçmiş kaydı, "bilgi" notu
$rt = $yh->sorgula($KT, true, 'cron', 0);
$teyitIdler = array_map(static fn ($d) => (int) $d['anahtar'], $rt['degisiklikler']);
$aciklamalar = static fn () => array_map(static fn ($i) => (string) $db->value('SELECT aciklama FROM takvim WHERE id = ?', [$i]), $teyitIdler);
$bilgi = array_values(array_filter(Notlar::bellek(), static fn ($n) => $n['kod'] === $KT && $n['tur'] === 'uygulandi'));
$eq('teyit (karar 1): ek GİB isteği yok, otomatik uygulandı, gölge geçti, ayrı geçmiş kaydı, tarih aynı, ibare kalktı, bilgi notu', [
    count($h->cagrilar), $rt['durum'], $rt['uygulandi'], $rt['onay_bekliyor'], $rt['golge']['durum'] ?? null, $rt['gecmis_id'] !== $r['gecmis_id'],
    count($teyitIdler), $tarihlerAyni(), count(array_filter($aciklamalar(), static fn ($a) => str_contains($a, GibVergiTakvimi::TEYIT_IBARESI))),
    Takvim::teyitGerekli($db->fetch('SELECT * FROM takvim WHERE id = ?', [$teyitIdler[0] ?? 0]) ?: []), $bilgi[0]['onem'] ?? null,
], [2, 'guncelleme_var', true, false, 'gecti', true, 4, true, 0, false, Notlar::BILGI]);
$rt2 = $yon($sahte($takvimJson))->sorgula($KT, true, 'cron', 0);
$eq('teyit: ikinci koşuda değişiklik yok (güncel)', [$rt2['durum'], $rt2['degisiklikler']], ['guncel', []]);
(new Yonetici(null, [new GibTakvimTeyit($BUGUN)], null, $BUGUN))->geriAl((int) $rt['gecmis_id'], 0);
$eq('teyit: geri alınabilir (ibare geri gelir)', count(array_filter($aciklamalar(), static fn ($a) => str_contains($a, GibVergiTakvimi::TEYIT_IBARESI))), 4);
$kaynakAyarla($KT, 1, 0);
$rt3 = $yon($sahte($takvimJson))->sorgula($KT, true, 'cron', 0);
$eq('teyit: kaynak ayarı otomatik_uygula=0 ise uygulanmaz, öneri olur', [$rt3['uygulandi'], $rt3['onay_bekliyor']], [false, true]);
$db->query("UPDATE guncelleme_gecmis SET onay_durumu = 'reddedildi' WHERE kod = ? AND onay_durumu = 'bekliyor'", [$KT]);
$kaynakAyarla($KT, 1, 1);
$r2 = $yon($sahte($takvimJson, $duyuruJson))->sorgula($K, true, 'cron', 0);
$eq('yonetici: aynı bildirim yinelenmez', $r2['bildirim'] ?? null, 0);
// Teyit istisnası dar: tarih aynı ama açıklamaya başka bir şey de eklenirse güvenli değil (onay)
$dog0 = new Dogrulayici(new Depo(), $BUGUN);
$tk0 = $rt['degisiklikler'][0];
$e0 = $db->fetch('SELECT tarih, aciklama FROM takvim WHERE id = ?', [$tk0['anahtar']]);
[$o1] = $dog0->dogrula(new GibTakvimTeyit($BUGUN), [Sonuc::takvimKaydi((int) $tk0['anahtar'], $e0['tarih'], GibVergiTakvimi::ibareKaldir($e0['aciklama']), null, '', true)]);
[$o2] = $dog0->dogrula(new GibTakvimTeyit($BUGUN), [Sonuc::takvimKaydi((int) $tk0['anahtar'], $e0['tarih'], GibVergiTakvimi::ibareKaldir($e0['aciklama']) . ' Ek.', null, '', true)]);
[$o3] = $dog0->dogrula(new GibTakvimTeyit($BUGUN), [Sonuc::takvimKaydi((int) $tk0['anahtar'], date('Y-m-d', strtotime($e0['tarih'] . ' +1 day')), GibVergiTakvimi::ibareKaldir($e0['aciklama']), null, '', true)]);
$eq('doğrulayıcı teyit istisnası: yalnız ibare kalkarsa güvenli; ek metin ya da tarih değişimi → onay', [$o1[0]['guvenli'] ?? null, $o2[0]['guvenli'] ?? null, $o3[0]['guvenli'] ?? null],
    [true, false, false]);
$geriYukle();
// Migration 0085: iki satır, var olan ayara dokunmaz, idempotent
$db->query('DELETE FROM guncelleme_kaynak WHERE kod IN (?, ?)', [$K, $KT]);
$m0085['up']($db);
$kaynakAyarla($K, 0, 0);
$m0085['up']($db);
$eq('0085: gib_takvim aktif/otomatik kapalı, gib_takvim_teyit aktif/otomatik açık; var olan satıra dokunmaz', [
    $db->fetch('SELECT aktif, otomatik_uygula FROM guncelleme_kaynak WHERE kod = ?', [$K]), $db->fetch('SELECT aktif, otomatik_uygula FROM guncelleme_kaynak WHERE kod = ?', [$KT]),
], [['aktif' => 0, 'otomatik_uygula' => 0], ['aktif' => 1, 'otomatik_uygula' => 1]]);
$kaynakAyarla($K, 1, 0);

// ------------------------------------------------------------------ 4) Sirkülerli süre uzatımı → öneri → onay → takvim değişti → geri al
$kdv = $satir('KDV beyannamesi ve ödemesi (Kasım 2026)');
$uzat = $degistir(static function (array &$g): void {
    if (str_starts_with($g['title'], 'Katma Değer Vergisinin Beyan') && $g['periodDescription'] === 'Kasım 2026 Dönemi') {
        $g['stopdate'] = '2026-12-30T00:00:00';
        $g['description'] .= ' (203 Sayılı Vergi Usul Kanunu Sirküleri)';
    }
});
$hu = $sahte($uzat, $duyuruJson);
$yu = $yon($hu);
$r = $yu->sorgula($K, true, 'cron', 0);
$ru = $yu->sorgula($KT, true, 'cron', 0);
$eq('karar 2: uzatım önerisi ile teyit ayrı geçmiş kayıtlarında; uzatım satırı yalnız uzatımı taşır, teyit kendiliğinden uygulandı, takvim tarihi değişmedi', [
    $r['gecmis_id'] !== $ru['gecmis_id'], array_column($r['degisiklikler'], 'anahtar'), $ru['uygulandi'], $ru['onay_bekliyor'],
    $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]), $satir('KDV beyannamesi ve ödemesi (Kasım 2026)')['tarih'], count($hu->cagrilar),
], [true, [(string) $kdv['id']], true, false, 'bekliyor', '2026-12-28', 2]);
$oneri = array_values(array_filter($r['degisiklikler'], static fn ($d) => $d['anahtar'] === (string) $kdv['id']))[0] ?? [];
$eq('uzatım: öneri (güvenli değil, uygulanmadı), eski/yeni tarih, sirküler no + GİB bağlantısı, takvim değişmedi', [
    $r['durum'], $r['onay_bekliyor'], $r['uygulandi'], $oneri['eski'] ?? null, $oneri['yeni'] ?? null, $oneri['guvenli'] ?? null,
    str_contains($oneri['aciklama'] ?? '', '203 Sayılı VUK Sirküleri'), str_contains($oneri['aciklama'] ?? '', 'https://gib.gov.tr/vergi-takvimi'),
    str_contains($oneri['neden'] ?? '', 'onay'), $satir('KDV beyannamesi ve ödemesi (Kasım 2026)')['tarih'], str_contains($r['mesaj'], '1 süre uzatımı'),
], ['guncelleme_var', true, false, '2026-12-28', '2026-12-30', false, true, true, true, '2026-12-28', true]);
$sayfaOnce = array_values(array_filter(Takvim::active(), static fn ($x) => (int) $x['id'] === (int) $kdv['id']))[0]['tarih'] ?? null;
$sonuc = (new Yonetici($sahte($uzat), [new GibVergiTakvimi($BUGUN)], null, $BUGUN))->golgeKullan($hizliGolge())->oneriOnayla((int) $r['gecmis_id'], 0);
$sonra = $satir('KDV beyannamesi ve ödemesi (Kasım 2026)');
$sayfaSonra = array_values(array_filter(Takvim::active(), static fn ($x) => (int) $x['id'] === (int) $kdv['id']))[0]['tarih'] ?? null;
$eq('uzatım onayı (tek tık): takvim 30.12.2026, açıklama ve dayanakta sirküler, sayfa önbelleği yenilendi', [
    $sonuc['ok'], $sonra['tarih'], str_contains($sonra['aciklama'], '203 Sayılı Vergi Usul Kanunu Sirküleri ile 30 Aralık 2026'),
    str_contains($sonra['kaynak'], '203 Sayılı VUK Sirküleri'), $sayfaOnce, $sayfaSonra,
    $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]),
], [true, '2026-12-30', true, true, '2026-12-28', '2026-12-30', 'onaylandi']);
$r3 = $yon($sahte($uzat, $duyuruJson))->sorgula($K, true, 'cron', 0);
$eq('uzatım uygulandıktan sonra: aynı kayıt artık GİB\'le uyumlu (yeni öneri yok)', [
    count(array_filter($r3['degisiklikler'], static fn ($d) => $d['anahtar'] === (string) $kdv['id'])), str_contains($r3['mesaj'], '0 süre uzatımı'),
], [0, true]);
(new Yonetici(null, [new GibVergiTakvimi($BUGUN)], null, $BUGUN))->geriAl((int) $r['gecmis_id'], 0);
$geri = $satir('KDV beyannamesi ve ödemesi (Kasım 2026)');
$eq('geri al: tarih, açıklama ve dayanak eski hâline döner', [$geri['tarih'], $geri['aciklama'] === $kdv['aciklama'], $geri['kaynak'] === $kdv['kaynak'],
    $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']])], ['2026-12-28', true, true, 'geri_alindi']);

// Eskimiş öneri: öneri bekliyorken kayıt panelden değişti → onay ezmez
$db->query("UPDATE guncelleme_gecmis SET onay_durumu = 'reddedildi' WHERE kod = ? AND onay_durumu = 'bekliyor'", [$K]);
$r = $yon($sahte($uzat))->sorgula($K, true, 'panel', 0);
$db->update('takvim', ['aciklama' => 'Elle düzeltildi.'], 'id = :id', ['id' => $kdv['id']]);
$m = $hata(static fn () => (new Yonetici($sahte($uzat), [new GibVergiTakvimi($BUGUN)], null, $BUGUN))->golgeKullan($hizliGolge())->oneriOnayla((int) $r['gecmis_id'], 0));
$eq('eskimiş öneri: kayıt öneriden sonra değiştiyse onay reddedilir, elle düzeltme korunur', [
    str_contains($m, 'öneri eskimiş'), $satir('KDV beyannamesi ve ödemesi (Kasım 2026)')['aciklama'], $satir('KDV beyannamesi ve ödemesi (Kasım 2026)')['tarih'],
], [true, 'Elle düzeltildi.', '2026-12-28']);
// Geri alma çakışması: uygulandıktan sonra elle değişti → 409, hiçbir şey değişmez
$geriYukle();
$db->query("UPDATE guncelleme_gecmis SET onay_durumu = 'reddedildi' WHERE kod = ? AND onay_durumu = 'bekliyor'", [$K]);
$r = $yon($sahte($uzat))->sorgula($K, true, 'panel', 0);
(new Yonetici($sahte($uzat), [new GibVergiTakvimi($BUGUN)], null, $BUGUN))->golgeKullan($hizliGolge())->oneriOnayla((int) $r['gecmis_id'], 0);
$db->update('takvim', ['tarih' => '2026-12-31'], 'id = :id', ['id' => $kdv['id']]);
$m = $hata(static fn () => (new Yonetici(null, [new GibVergiTakvimi($BUGUN)], null, $BUGUN))->geriAl((int) $r['gecmis_id'], 0));
$eq('geri al çakışması: kayıt arada değiştiyse geri alınmaz (409 mesajı), elle değer korunur', [
    str_contains($m, 'bu güncellemeden sonra değiştirilmiş'), $satir('KDV beyannamesi ve ödemesi (Kasım 2026)')['tarih'],
], [true, '2026-12-31']);
$geriYukle();
$db->query("UPDATE guncelleme_gecmis SET onay_durumu = 'reddedildi' WHERE kod = ? AND onay_durumu = 'bekliyor'", [$K]);

// ------------------------------------------------------------------ 5) Sirkülersiz fark / GİB erken / sitede yok → yalnız not
$fark = $degistir(static function (array &$g): void {
    if (str_starts_with($g['title'], 'Gelir ve Kurumlar Vergisi Tevkifatlarının') && $g['periodDescription'] === 'Kasım 2026 Dönemi') {
        $g['stopdate'] = '2026-12-29T00:00:00'; // sirküler yok
    }
    if (str_starts_with($g['title'], 'Sürekli Mükellefiyette Makbuz') && $g['periodDescription'] === 'Kasım 2026 Dönemi') {
        $g['stopdate'] = '2026-12-24T00:00:00'; // GİB erken (sirküler olsa bile öneri olmaz)
        $g['description'] .= ' (204 Sayılı Vergi Usul Kanunu Sirküleri)';
    }
    if (str_starts_with($g['title'], 'Konaklama Vergisi')) {
        $g['periodDescription'] = 'Ekim 2026 Dönemi'; // sitede bu dönem yok
    }
});
$r = $yon($sahte($fark, $duyuruJson))->sorgula($K, true, 'cron', 0);
$notlar = array_column($yon($sahte($fark))->bildirimler(200), 'mesaj');
$has = static fn (string $p) => count(array_filter($notlar, static fn ($n) => str_contains($n, $p)));
$eq('sirkülersiz fark / GİB erken / sitede eksik / GİB\'de yok: yalnız not; tarih önerisi yok, takvim değişmedi', [
    $has('GİB ile tarih farkı (sirküler yok): #' . $satir('Muhtasar ve prim hizmet beyannamesi (Kasım 2026)')['id']),
    $has('GİB son günü sitedekinden ERKEN: #' . $satir('Damga vergisi beyanı ve ödemesi (Kasım 2026)')['id']),
    $has('GİB takviminde var, sitede karşılığı yok: Konaklama Vergisi'), $has('Sitede var, GİB takviminde karşılığı yok: #' . $satir('Konaklama vergisi beyannamesi (Kasım 2026)')['id']),
    count(array_filter($r['degisiklikler'], static fn ($d) => $d['eski'] !== $d['yeni'])),
    $satir('Muhtasar ve prim hizmet beyannamesi (Kasım 2026)')['tarih'], $satir('Damga vergisi beyanı ve ödemesi (Kasım 2026)')['tarih'],
], [1, 1, 1, 1, 0, '2026-12-28', '2026-12-28']);
// e-Defter: tek site kaydına düşen GİB kayıtları farklı tarih gösterirse öneri yerine not
$cok = $degistir(static function (array &$g): void {
    if ($g['title'] === 'Elektronik Defter Beratları' && $g['periodDescription'] === 'Temmuz 2026 Dönemi' && str_starts_with($g['stopdate'], '2026-12-10')) {
        $g['stopdate'] = '2026-12-11T00:00:00';
        $g['description'] .= ' (205 Sayılı Vergi Usul Kanunu Sirküleri)';
    }
});
$kc = GibVergiTakvimi::karsilastir((array) GibVergiTakvimi::cek($sahte($cok), $BUGUN, '2027-01-19'), $site, $BUGUN);
$eq('çok dönemli site kaydı (e-Defter): GİB tarihleri ayrışırsa öneri yok, not var', [
    $kc['uzatma'], count(array_filter($kc['bildirimler'], static fn ($b) => str_starts_with($b['baslik'], 'GİB bu site kaydı için farklı son günler'))),
], [0, 1]);
// Uzatım öneri sınırı: sirküler var ama 30 günden fazla → not
$uzak = $degistir(static function (array &$g): void {
    if (str_starts_with($g['title'], 'Özel İletişim') && $g['periodDescription'] === 'Kasım 2026 Dönemi') {
        $g['stopdate'] = '2027-01-19T00:00:00';
        $g['description'] .= ' (206 Sayılı Vergi Usul Kanunu Sirküleri)';
    }
});
$ku = GibVergiTakvimi::karsilastir((array) GibVergiTakvimi::cek($sahte($uzak), $BUGUN, '2027-01-19'), $site, $BUGUN);
$eq('uzatım > 30 gün: öneri değil not', [$ku['uzatma'], count(array_filter($ku['bildirimler'], static fn ($b) => str_contains($b['baslik'], 'öneri sınırı dışında')))], [0, 1]);

// ------------------------------------------------------------------ 6) GİB yanıtı bozuk / boş → hata, hiçbir şey yazılmaz
$bos = $degistir(static fn () => null);
$bos = json_decode($bos, true);
$bos['resultContainer']['content'] = [];
$durumlar = [];
foreach ([
    'boş liste' => json_encode($bos),
    'JSON değil' => '<html>bakım</html>',
    'yapı değişti' => '{"status":200,"result":[]}',
    'stopdate yok' => $degistir(static function (array &$g): void { unset($g['stopdate']); }),
    'çoğu pencere dışı' => $degistir(static function (array &$g): void { $g['stopdate'] = '2028-01-01T00:00:00'; }),
    'HTTP 500' => new Yanit(500, '', [], ''),
    'yönlendirme' => new Yanit(301, '', ['location' => 'https://gib.gov.tr/x'], ''),
] as $ad => $yanit) {
    $once = (int) $db->value("SELECT COUNT(*) FROM guncelleme_gecmis WHERE kod = ? AND durum = 'izleme'", [$K]);
    $x = $yon($sahte($yanit, $duyuruJson))->sorgula($K, true, 'cron', 0);
    $durumlar[$ad] = [$x['durum'], $x['degisiklikler'], (int) $db->value("SELECT COUNT(*) FROM guncelleme_gecmis WHERE kod = ? AND durum = 'izleme'", [$K]) - $once];
}
$eq('bozuk/boş GİB yanıtı: hata ya da okunamadı, değişiklik ve bildirim yok', $durumlar, [
    'boş liste' => ['hata', [], 0], 'JSON değil' => ['hata', [], 0], 'yapı değişti' => ['okunamadi', [], 0], 'stopdate yok' => ['okunamadi', [], 0],
    'çoğu pencere dışı' => ['okunamadi', [], 0], 'HTTP 500' => ['hata', [], 0], 'yönlendirme' => ['hata', [], 0],
]);
$eq('bozuk yanıt mesajı "0 kayıt" der', str_contains($yon($sahte(json_encode($bos)))->sorgula($K, true, 'cron', 0)['mesaj'], '0 kayıt'), true);
$sayfa = 0;
$x = $yon($sahte(static function () use (&$sayfa): string {
    $sayfa++;
    return (string) json_encode(['status' => 200, 'resultContainer' => ['content' => [], 'last' => false, 'totalElements' => 500]]);
}))->sorgula($K, true, 'cron', 0);
$eq('sayfalama: boş sayfa döngüye girmez', [$x['durum'], $sayfa], ['hata', 1]);
$x = $yon($sahte($takvimJson, '<bozuk>'))->sorgula($K, true, 'cron', 0);
$eq('duyuru isteği bozuksa karşılaştırma korunur (hata değil), mesajda belirtilir', [$x['durum'], str_contains($x['mesaj'], 'GİB duyuruları okunamadı')], ['guncel', true]);

// ------------------------------------------------------------------ 7) Dogrulayici: geçmişe kaydırma reddi, pencere, yalnız TakvimKaynagi
$sahteKaynak = static function (array $degs, bool $takvim = true): Kaynak {
    $k = $takvim ? new class ($degs) implements TakvimKaynagi {
        public function __construct(private array $d) {}
        public function kod(): string { return 't_takvim'; }
        public function ad(): string { return 'Test takvim'; }
        public function aciklama(): string { return ''; }
        public function kategori(): string { return 'Takvim'; }
        public function siklik(): string { return 'günlük'; }
        public function kaynakUrl(): string { return 'https://gib.gov.tr/'; }
        public function parametreler(): array { return []; }
        public function araclar(): array { return []; }
        public function otomatikUygunMu(): bool { return false; }
        public function sorgula(Istemci $http): Sonuc { return new Sonuc(Sonuc::GUNCELLEME_VAR, '', $this->d); }
    } : new class ($degs) implements Kaynak {
        public function __construct(private array $d) {}
        public function kod(): string { return 't_takvimsiz'; }
        public function ad(): string { return 'Test'; }
        public function aciklama(): string { return ''; }
        public function kategori(): string { return 'x'; }
        public function siklik(): string { return 'günlük'; }
        public function kaynakUrl(): string { return 'https://gib.gov.tr/'; }
        public function parametreler(): array { return []; }
        public function araclar(): array { return []; }
        public function otomatikUygunMu(): bool { return true; }
        public function sorgula(Istemci $http): Sonuc { return new Sonuc(Sonuc::GUNCELLEME_VAR, '', $this->d); }
    };
    return $k;
};
$dog = new Dogrulayici(new Depo(), $BUGUN);
$id = (int) $kdv['id'];
$tk = static fn (string $t, int $i = 0) => Sonuc::takvimKaydi($i ?: $id, $t, 'x', null, 'test', true);
$sonucu = static function (array $d) use ($dog, $sahteKaynak): array {
    [$out, $hat] = $dog->dogrula($sahteKaynak([$d]), [$d]);
    return [$out[0]['karantina'] ?? null, $out[0]['guvenli'] ?? null, $hat !== []];
};
$eq('doğrulayıcı: geçmişe kaydırma / bugünden önce / +30 gün üstü → karantina; makul uzatma → onay', [
    'öne kaydırma' => $sonucu($tk('2026-12-27')),
    '+31 gün' => $sonucu($tk('2027-01-29')),
    '+30 gün (iş günü)' => $sonucu($tk('2027-01-27')),
    '+2 gün' => $sonucu($tk('2026-12-30')),
], ['öne kaydırma' => [true, false, false], '+31 gün' => [true, false, false], '+30 gün (iş günü)' => [false, false, false], '+2 gün' => [false, false, false]]);
$gecmisKayit = $db->fetch("SELECT id, tarih FROM takvim WHERE is_active = 1 AND tarih < ? ORDER BY tarih DESC LIMIT 1", [$BUGUN]);
$eq('doğrulayıcı: önerilen gün bugünden önce → karantina', $gecmisKayit ? $sonucu($tk(date('Y-m-d', strtotime($gecmisKayit['tarih'] . ' +1 day')) < $BUGUN ? date('Y-m-d', strtotime($gecmisKayit['tarih'] . ' +1 day')) : '2026-12-04', (int) $gecmisKayit['id']))[0] : true, true);
[, $hat] = $dog->dogrula($sahteKaynak([], false), [$tk('2026-12-30')]);
[, $hat2] = $dog->dogrula($sahteKaynak([]), [$tk('2026-12-30', 999999), Sonuc::takvimKaydi($id, '2026-13-40', 'x', null, ''), Sonuc::takvimKaydi($id, '2026-12-30', str_repeat('a', 1001), null, '')]);
$eq('doğrulayıcı: takvim kaynağı olmayan yazamaz; olmayan kayıt, geçersiz tarih, uzun açıklama biçim hatası', [
    str_contains($hat[0] ?? '', 'kaynak takvim kaydı değiştiremez'), count($hat2),
], [true, 3]);
[$ayni] = $dog->dogrula($sahteKaynak([]), [Sonuc::takvimKaydi($id, $kdv['tarih'], $kdv['aciklama'], null, '')]);
$eq('doğrulayıcı: değişmeyen takvim kaydı atılır', $ayni, []);
// Yonetici üzerinden: geri kaydırma önerisi → kaynak karantinada, takvim değişmez
$y = new Yonetici(null, [$sahteKaynak([$tk('2026-12-20')])], null, $BUGUN);
$x = $y->sorgula('t_takvim', true, 'cron', 0);
$eq('yonetici: geçmişe kaydırma → karantina, onaya sunulmaz, takvim aynı', [$x['durum'], $x['onay_bekliyor'], $satir('KDV beyannamesi ve ödemesi (Kasım 2026)')['tarih']],
    ['karantina', false, '2026-12-28']);
// Uygulayici doğrudan: kayıt yoksa ve bozuk değerde hiçbir şey yazılmaz
$u = new Uygulayici(new Depo(), $BUGUN);
$eq('uygulayıcı: olmayan kayıt / geçersiz tarih → hata, işlem geri', [
    str_contains($hata(static fn () => $u->uygula([Sonuc::takvimKaydi(999999, '2026-12-30', 'x', null, '')])), 'bulunamadı'),
    str_contains($hata(static fn () => $u->uygula([Sonuc::takvimKaydi($id, '30.12.2026', 'x', null, ''), Sonuc::takvimKaydi((int) $satir('Damga vergisi beyanı ve ödemesi (Kasım 2026)')['id'], '2026-12-30', 'y', null, '')])), 'geçersiz takvim tarihi'),
    $satir('Damga vergisi beyanı ve ödemesi (Kasım 2026)')['tarih'],
], [true, true, '2026-12-28']);

// ------------------------------------------------------------------ 8) T4: GİB duyuruları (süre uzatım başlığı, son 14 gün)
$d1 = GibVergiTakvimi::duyurular($sahte('{}', $duyuruJson), '2026-11-20');
$d2 = GibVergiTakvimi::duyurular($sahte('{}', $duyuruJson), $BUGUN);
$eq('duyuru: 13.11.2026 "Süre Uzatım Duyurusu" 20.11\'de bildirilir (14 gün), 05.12\'de bildirilmez; bağlantı gib.gov.tr alt alanı', [
    count($d1), $d1[0]['baslik'] ?? null, str_starts_with($d1[0]['url'] ?? '', 'https://dijital.gib.gov.tr/'), $d1[0]['yayin'] ?? null, count($d2),
], [1, 'GİB duyurusu (süre/son gün): 591 Sıra No.lu Vergi Usul Kanunu Genel Tebliğine İlişkin Süre Uzatım Duyurusu', true, 'GİB duyuruları', 0]);
$buyuk = json_decode($duyuruJson, true);
$buyuk['resultContainer']['content'][0]['title'] = 'KDV BEYANNAMESİ VERME SÜRESİNİN UZATILDIĞINA İLİŞKİN DUYURU';
$buyuk['resultContainer']['content'][0]['url'] = 'https://evil.example/x';
$d3 = GibVergiTakvimi::duyurular($sahte('{}', json_encode($buyuk)), $BUGUN);
$eq('duyuru: Türkçe büyük harf başlık eşleşir; GİB dışı bağlantı GİB duyuru sayfasıyla değiştirilir', [count($d3), $d3[0]['url'] ?? null],
    [1, GibVergiTakvimi::DUYURU_SAYFA_URL]);

// ------------------------------------------------------------------ 9) Gün içi ek kontrol (Yonetici::cron)
Settings::set('otomatik_guncelleme_aktif', '1');
Settings::set('otomatik_guncelleme_son_calisma', '2026-12-08 03:00:01');
Settings::set(GibVergiTakvimi::GUN_ICI_AYARI, '');
$hg = $sahte($takvimJson, $duyuruJson);
$yg = (new Yonetici($hg, [new GibVergiTakvimi($BUGUN), $sahteKaynak([])], null, $BUGUN))->golgeKullan($hizliGolge());
$c1 = $yg->cron(false, null, $ist('2026-12-08 11:30'));
$c2 = $yg->cron(false, null, $ist('2026-12-08 12:10'));
$c3 = $yg->cron(false, null, $ist('2026-12-08 12:40'));
// m2: cron kilidi meşgulken dilim TÜKETİLMEZ (işaret kilitten sonra); kilit bırakılınca aynı dilim koşar
$tutKilit = App\Core\Guncelleme\Kilit::al('guncelleme-cron');
$c3k = $yg->cron(false, null, $ist('2026-12-08 15:05'));
$c3kAyar = Settings::get(GibVergiTakvimi::GUN_ICI_AYARI);
$tutKilit?->birak();
$c3b = $yg->cron(false, null, $ist('2026-12-08 15:20'));
$eq('gün içi (m2): kilit meşgulse dilim tüketilmez, kilit bırakılınca 15:00 dilimi koşar',
    [$tutKilit !== null, $c3k['neden'], $c3kAyar, $c3b['gun_ici'] ?? null, Settings::get(GibVergiTakvimi::GUN_ICI_AYARI)],
    [true, 'kilitli', '2026-12-08 12:00', '2026-12-08 15:00', '2026-12-08 15:00']);
$c4 = $yg->cron(false, null, $ist('2026-12-08 17:35'));
$eq('gün içi: 12:00 öncesi yok; 12:10 yalnız gib_takvim (10.12 e-Defter ≤2 gün); aynı dilim bir kez; 17:30 dilimi', [
    $c1['neden'], $c2['calisti'], $c2['gun_ici'] ?? null, array_column($c2['sonuclar'], 'kod'), $c3['neden'], $c4['gun_ici'] ?? null,
    count($hg->cagrilar), Settings::get('otomatik_guncelleme_son_calisma'),
], ['zamani_degil', true, '2026-12-08 12:00', [$K], 'zamani_degil', '2026-12-08 17:30', 4, '2026-12-08 03:00:01']); // aynı istemci: takvim 1 kez (bellek) + 3 duyuru (12:00, 15:00, 17:30)
Settings::set('otomatik_guncelleme_son_calisma', '2026-12-02 03:00:01');
Settings::set(GibVergiTakvimi::GUN_ICI_AYARI, '');
$c5 = $yg->cron(false, null, $ist('2026-12-02 12:10'));
$eq('gün içi: son güne ≤2 gün kalan kayıt yoksa (02.12 → 04.12 boş) koşmaz', [$c5['neden'], Settings::get(GibVergiTakvimi::GUN_ICI_AYARI)], ['zamani_degil', '']);
$db->update('guncelleme_kaynak', ['aktif' => 0], 'kod = :k', ['k' => $K]);
Settings::set('otomatik_guncelleme_son_calisma', '2026-12-08 03:00:01');
$c6 = $yg->cron(false, null, $ist('2026-12-08 15:10'));
$eq('gün içi: kaynak pasifse koşmaz', $c6['neden'], 'zamani_degil');

// ------------------------------------------------------------------ 10) M7: kısmi bayram kaydı PHP/JS aynı
$js = (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/gecikmezammi.js');
$eq('M7: gecikmezammi.js "tanımlı" için ramazan VE kurban ister; pismanlik bayramTanimli ile süzer', [
    str_contains($js, 'TK.bayramlar[y].ramazan && TK.bayramlar[y].kurban'),
    str_contains((string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/pismanlik/tool.php'), 'Takvim::bayramTanimli'),
], [true, true]);

// ------------------------------------------------------------------ Temizlik
$geriYukle();
$db->query('DELETE FROM guncelleme_gecmis WHERE id > ?', [$maxGecmis]);
$db->query('DELETE FROM guncelleme_kaynak WHERE kod IN (?, ?)', ['t_takvim', 't_takvimsiz']);
foreach ($kaynakSatirlari as $kk => $ks) {
    $db->query('DELETE FROM guncelleme_kaynak WHERE kod = ?', [$kk]);
    if ($ks) {
        $db->insert('guncelleme_kaynak', $ks);
    }
}
foreach ($ayarlar as $a => $v) {
    if ($v === null || $v === false) {
        $db->query('DELETE FROM settings WHERE skey = ?', [$a]);
    } else {
        Settings::set($a, (string) $v);
    }
}
Settings::flush();
Notlar::bellekSifirla();
