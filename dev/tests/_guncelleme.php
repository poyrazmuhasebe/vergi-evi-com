<?php
declare(strict_types=1);

/**
 * Otomatik güncelleme (App\Core\Guncelleme; iş "OG") testleri — AĞ YOK: sahte İstemci (gonder() ezilir) + fikstürler.
 * dev/test-araclar.php tarafından yüklenir ($eq kullanılır). Kapsam: güvenli HTTP istemcisi (SSRF/yönlendirme/XXE/boyut),
 * tablo ekleme, doğrulama (biçim/aralık/süreklilik), otomatik/öneri ayrımı, uygulama + geri alma, öneri onay/ret,
 * kilit, saat mantığı (İstanbul ≥ 03:00, günde bir), ayar kapalıyken hiçbir şey, panel uçlarında CSRF ve yetki.
 * Migration henüz numaralanmadıysa taslak (devir paketi altyapi/migration.php) test veritabanına uygulanır.
 */

use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Dogrulayici;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\KaynakKaydi;
use App\Core\Guncelleme\Kaynaklar\TuikKiraArtis;
use App\Core\Guncelleme\Kilit;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Tablo;
use App\Core\Guncelleme\Yanit;
use App\Core\Guncelleme\Yonetici;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\Yetki;

$db = Database::instance();
$root = dirname(__DIR__, 2);
if (!Yonetici::tablolarHazir()) {
    $taslak = 'ozel-gelistirme-paketi/otomatik-guncelleme/altyapi/migration.php';
    if (!is_file($taslak)) {
        $eq('otomatik güncelleme: migration bulunamadı', false, true);
        return;
    }
    (require $taslak)['up']($db);
}
$eq('og: tablolar hazır', Yonetici::tablolarHazir(), true);

/** Sahte istemci: url => Yanit|callable(): Yanit; adres/yönlendirme denetimi gerçek Istemci::get'te kalır. */
$sahte = static function (array $harita): Istemci {
    return new class ($harita) extends Istemci {
        public array $cagrilar = [];

        public function __construct(public array $harita)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            $this->cagrilar[] = $url;
            $y = $this->harita[$url] ?? null;
            if ($y === null) {
                throw new IstemciHatasi('Fikstür yok: ' . $url);
            }
            return is_callable($y) ? $y($url) : $y;
        }
    };
};
$hataMesaji = static function (callable $f): string {
    try {
        $f();
        return '';
    } catch (IstemciHatasi $e) {
        return $e->getMessage();
    }
};

// ---------------------------------------------------------------- 1) Güvenli HTTP istemcisi (SSRF)
$h = new Istemci();
$red = [];
foreach ([
    'http://data.tuik.gov.tr/x', 'https://127.0.0.1/x', 'https://[::1]/x', 'https://10.0.0.5/', 'https://2130706433/', 'https://0x7f000001/',
    'https://evil.com/', 'https://tuik.gov.tr.evil.com/', 'https://eviltuik.gov.tr/', 'https://user:pw@tuik.gov.tr/', 'https://tuik.gov.tr:8443/',
    'ftp://tuik.gov.tr/', 'file:///etc/passwd', 'gopher://tcmb.gov.tr/', 'https://localhost/', 'https:///x',
] as $u) {
    $red[$u] = $hataMesaji(static fn () => $h->dogrula($u)) !== '';
}
$eq('og istemci: izinsiz adreslerin hepsi reddedilir', array_keys(array_filter($red, static fn ($v) => !$v)), []);
$eq('og istemci: izinli alanlar ve alt alanlar kabul', [$h->dogrula('https://data.tuik.gov.tr/a?b=1'), $h->dogrula('https://EVDS3.tcmb.gov.tr/x'), $h->dogrula('https://www.resmigazete.gov.tr:443/')],
    ['tuik.gov.tr', 'tcmb.gov.tr', 'resmigazete.gov.tr']);
$eq('og istemci: özel/ayrılmış IP adresleri', array_map([Istemci::class, 'ozelIpMi'], ['127.0.0.1', '10.1.2.3', '172.16.0.1', '192.168.1.1', '169.254.169.254', '100.64.0.1', '0.0.0.0', '::1', 'fe80::1', 'fd00::1', '::ffff:127.0.0.1', '8.8.8.8', 'x']),
    [true, true, true, true, true, true, true, true, true, true, true, false, true]);

$tamam = new Yanit(200, '{"ok":1}', ['content-type' => 'application/json']);
$s = $sahte([
    'https://data.tuik.gov.tr/a' => new Yanit(302, '', ['location' => 'https://veriportali.tuik.gov.tr/b']),
    'https://veriportali.tuik.gov.tr/b' => new Yanit(301, '', ['location' => '/c']),
    'https://veriportali.tuik.gov.tr/c' => $tamam,
    'https://www.tcmb.gov.tr/k' => new Yanit(302, '', ['location' => 'https://evil.example/']),
    'https://www.tcmb.gov.tr/i' => new Yanit(302, '', ['location' => 'https://www.tuik.gov.tr/x']),
    'https://www.tcmb.gov.tr/ip' => new Yanit(302, '', ['location' => 'https://127.0.0.1/']),
    'https://www.tcmb.gov.tr/http' => new Yanit(302, '', ['location' => 'http://www.tcmb.gov.tr/x']),
    'https://www.tcmb.gov.tr/d' => static fn () => new Yanit(302, '', ['location' => 'https://www.tcmb.gov.tr/d']),
    'https://www.tcmb.gov.tr/404' => new Yanit(404, 'yok'),
    'https://www.tcmb.gov.tr/buyuk' => new Yanit(200, str_repeat('a', Istemci::AZAMI_BAYT + 1)),
]);
$eq('og istemci: aynı izinli alanda yönlendirme izlenir (göreli Location dahil)', [$s->get('https://data.tuik.gov.tr/a')->govde, $s->cagrilar],
    ['{"ok":1}', ['https://data.tuik.gov.tr/a', 'https://veriportali.tuik.gov.tr/b', 'https://veriportali.tuik.gov.tr/c']]);
$s->cagrilar = [];
$eq('og istemci: başka alana / IP\'ye / http\'ye yönlendirme reddedilir, istek yapılmaz', [
    str_contains($hataMesaji(static fn () => $s->get('https://www.tcmb.gov.tr/k')), 'Yönlendirme reddedildi') || str_contains($hataMesaji(static fn () => $s->get('https://www.tcmb.gov.tr/k')), 'izin listesinde'),
    $hataMesaji(static fn () => $s->get('https://www.tcmb.gov.tr/i')) !== '',
    $hataMesaji(static fn () => $s->get('https://www.tcmb.gov.tr/ip')) !== '',
    $hataMesaji(static fn () => $s->get('https://www.tcmb.gov.tr/http')) !== '',
    array_values(array_filter($s->cagrilar, static fn ($u) => !str_starts_with($u, 'https://www.tcmb.gov.tr/'))),
], [true, true, true, true, []]);
$eq('og istemci: yönlendirme döngüsü, HTTP 404, 5 MB üstü reddedilir', [
    $hataMesaji(static fn () => $s->get('https://www.tcmb.gov.tr/d')), $hataMesaji(static fn () => $s->get('https://www.tcmb.gov.tr/404')) !== '',
    str_contains($hataMesaji(static fn () => $s->get('https://www.tcmb.gov.tr/buyuk')), '5 MB'),
], ['Çok fazla yönlendirme.', true, true]);
$xxe = '<?xml version="1.0"?><!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/passwd">]><r>&x;</r>';
$eq('og istemci: XXE (DOCTYPE/ENTITY) reddedilir; düz XML ayrıştırılır; bozuk JSON hata', [
    str_contains($hataMesaji(static fn () => Istemci::xml($xxe)), 'DOCTYPE'), (string) Istemci::xml('<r><a>5</a></r>')->a,
    $hataMesaji(static fn () => Istemci::json('{bozuk')) !== '', Istemci::json("\xEF\xBB\xBF" . '{"a":1}'),
], [true, '5', true, ['a' => 1]]);
$utf16 = mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/passwd">]><r>&x;</r>', 'UTF-16LE', 'UTF-8');
$eq('og istemci: UTF-8 dışı XML (UTF-16 BOM\'lu/BOM\'suz, ISO-8859-9 bildirimi) reddedilir; UTF-8 BOM kabul', [
    str_contains($hataMesaji(static fn () => Istemci::xml("\xFF\xFE" . $utf16)), 'UTF-8 değil'), str_contains($hataMesaji(static fn () => Istemci::xml($utf16)), 'UTF-8 değil'),
    str_contains($hataMesaji(static fn () => Istemci::xml('<?xml version="1.0" encoding="ISO-8859-9"?><r>a</r>')), 'UTF-8 değil'),
    (string) Istemci::xml("\xEF\xBB\xBF" . '<?xml version="1.0" encoding="utf-8"?><r><a>7</a></r>')->a,
], [true, true, true, '7']);
$eq('og istemci: zaman aşımı mesajı bağlanma / yanıt ayrımı', [str_contains(Istemci::zamanAsimiMesaji(false, 5.01, 'data.tuik.gov.tr'), 'Bağlantı zaman aşımı'),
    str_contains(Istemci::zamanAsimiMesaji(false, 5.01, 'data.tuik.gov.tr'), 'bağlanma sınırı ' . Istemci::BAGLANTI_ZAMAN_ASIMI . ' sn'),
    str_contains(Istemci::zamanAsimiMesaji(true, 8.0, 'x.gov.tr'), 'yanıtı süresinde tamamlamadı'), str_contains(Istemci::zamanAsimiMesaji(true, 8.0, 'x.gov.tr'), 'Bağlantı zaman')],
    [true, true, true, false]);
$eq('og istemci: kullanıcı-ajanı genel (kişisel bilgi/alan adı yok)', [str_contains(Istemci::KULLANICI_AJANI, 'vergievi'), str_contains(Istemci::KULLANICI_AJANI, '@')], [false, false]);

// ---------------------------------------------------------------- 2) Tablo ekleme (biçim korunur)
$kira = "{\n\"2026-09\": [31.49, \"2026-10-05\"],\n\"2026-10\": [31.23, \"2026-11-03\"]\n}";
$eq('og tablo: satır başına kayıt biçimi korunur', Tablo::uygula($kira, ['2026-11' => [30.95, '2026-12-03']]),
    "{\n\"2026-09\": [31.49, \"2026-10-05\"],\n\"2026-10\": [31.23, \"2026-11-03\"],\n\"2026-11\": [30.95, \"2026-12-03\"]\n}");
$tufe = "{\"2025-11\":109.415936,\"2025-12\":110.386963,\n\"2026-01\":115.73,\"2026-02\":119.16}";
$eq('og tablo: yıl başına satır biçimi (aynı yıl aynı satır, yeni yıl yeni satır)', [Tablo::uygula($tufe, ['2026-03' => 121.47]), Tablo::uygula('{"2026-12":1.5}', ['2027-01' => 2.0])],
    ["{\"2025-11\":109.415936,\"2025-12\":110.386963,\n\"2026-01\":115.73,\"2026-02\":119.16,\"2026-03\":121.47}", '{"2026-12":1.5,"2027-01":2.0}']);
$eq('og tablo: liste (tarihçe) tabloya satır', Tablo::uygula('[["2025-09-17",41.25,42.25],["2025-12-20",38.75,39.75]]', ['2026-03-01' => ['2026-03-01', 37.5, 38.5]]),
    '[["2025-09-17",41.25,42.25],["2025-12-20",38.75,39.75],["2026-03-01",37.5,38.5]]');
$eq('og tablo: eşitlik (duyarlık, dizi) ve sonraki ay', [Tablo::esit(110.386963, 110.39), Tablo::esit(45, 45.4), Tablo::esit([31.23, '2026-11-03'], [31.23, '2026-11-03']),
    Tablo::esit([31.23, '2026-11-03'], [31.24, '2026-11-03']), Tablo::sonrakiAy('2026-12'), Tablo::sonrakiAy('2026-13')], [true, false, true, false, '2027-01', null]);

// ---------------------------------------------------------------- Ortak hazırlık: bilinen kira tablosu, fikstürler
$kiraOnceki = (string) $db->value("SELECT svalue FROM settings WHERE skey = 'kira_artis_tablosu'");
$kiraPv = $db->fetchAll("SELECT * FROM param_values WHERE skey IN ('kira_artis_tablosu', 'vergi_tecil_faizi')");
$ayarOnceki = [Settings::get('otomatik_guncelleme_aktif'), Settings::get('otomatik_guncelleme_son_calisma')];
$db->delete('param_values', "skey IN ('kira_artis_tablosu')");
$db->update('settings', ['svalue' => $kira], 'skey = :k', ['k' => 'kira_artis_tablosu']);
Depo::onbellekTemizle();

$fx = __DIR__ . '/og-fikstur/';
$bultenEkim = json_decode((string) @file_get_contents($fx . 'tuik_tufe_bulten_58291.json'), true);
$listeJson = (string) @file_get_contents($fx . 'tuik_press_liste.json');
if (!is_array($bultenEkim) || $listeJson === '') {
    // Fikstür yoksa en küçük eşdeğeri (gerçek bültenin yapısı)
    $bultenEkim = ['data' => ['id' => 58291, 'date' => '2026-11-03T10:00:00', 'title' => 'Tüketici Fiyat Endeksi', 'period' => 'Ekim 2026',
        'content' => "TÜFE'deki değişim on iki aylık ortalamalara göre %31,23 artış olarak gerçekleşti.<table><thead><tr><th></th><th>Ekim 2026</th><th>Ekim 2025</th></tr></thead><tbody><tr><td>On iki aylık ortalamalara göre değişim oranı</td><td>31,23</td><td>37,15</td></tr></tbody></table>"]];
    $listeJson = json_encode(['data' => [['id' => '58291', 'title' => 'Tüketici Fiyat Endeksi']]]);
}
/** Ekim bülteninden türetilmiş sahte bülten (yalnız test): dönem, tarih, tablo ve metin değerleri değiştirilir. */
$bulten = static function (string $donem, string $tarih, string $tablo, string $metin) use ($bultenEkim): string {
    $d = $bultenEkim['data'];
    $d['period'] = $donem;
    $d['date'] = $tarih . 'T10:00:00';
    $c = str_replace('Ekim 2026', $donem, (string) $d['content']);
    $c = preg_replace('#(On iki aylık ortalamalara göre değişim oranı</td>\s*<td[^>]*>)31,23#u', '${1}' . $tablo, $c);
    $c = str_replace('on iki aylık ortalamalara göre %31,23', 'on iki aylık ortalamalara göre %' . $metin, $c);
    $d['content'] = $c;
    return (string) json_encode(['data' => $d], JSON_UNESCAPED_UNICODE);
};
$tuikIstemci = static function (string $bultenJson) use ($sahte, $listeJson): Istemci {
    return $sahte([
        TuikKiraArtis::LISTE_URL => new Yanit(200, $listeJson),
        TuikKiraArtis::BULTEN_URL . '58291' => new Yanit(200, $bultenJson),
    ]);
};
$kiraSimdi = static fn (): string => (string) $db->value("SELECT svalue FROM settings WHERE skey = 'kira_artis_tablosu'");
$gecmisSay = static fn (): int => (int) $db->value('SELECT COUNT(*) FROM guncelleme_gecmis');
$tuik = new TuikKiraArtis();
$bugun = '2026-12-03';

try {
    // ---------------------------------------------------------------- 3) Referans adaptör (fikstür)
    $eq('og tuik: dönem çözümleme', [TuikKiraArtis::donemAy('Ekim 2026'), TuikKiraArtis::donemAy('Kasım 2026'), TuikKiraArtis::donemAy('ŞUBAT 2027'), TuikKiraArtis::donemAy('x')],
        ['2026-10', '2026-11', '2027-02', null]);
    $r = TuikKiraArtis::coz($bultenEkim['data']);
    $eq('og tuik: Ekim 2026 bülteni → 2026-10 = [31,23, 2026-11-03], tablo + metin uyumlu → güvenli',
        [$r->durum, $r->degisiklikler[0]['anahtar'] ?? null, $r->degisiklikler[0]['deger'] ?? null, $r->degisiklikler[0]['guvenli'] ?? null], ['guncelleme_var', '2026-10', [31.23, '2026-11-03'], true]);
    $r = TuikKiraArtis::coz(json_decode($bulten('Kasım 2026', '2026-12-03', '30,95', '30,90'), true)['data']);
    $eq('og tuik: tablo ile metin farklı → güvenli değil', [$r->degisiklikler[0]['guvenli'], $r->degisiklikler[0]['deger'][0]], [false, 30.95]);
    $bos = $bultenEkim['data'];
    $bos['content'] = '<p>içerik yok</p>';
    $eq('og tuik: değer bulunamazsa hata (uydurma yok)', TuikKiraArtis::coz($bos)->durum, 'hata');
    $eq('og kayıt: klasörden bulunur', [KaynakKaydi::bul('tuik_kira_artis') instanceof TuikKiraArtis, isset(KaynakKaydi::hepsi()['tuik_kira_artis'])], [true, true]);

    // ---------------------------------------------------------------- 4) Yonetici: güncel / öneri / uygulama / geri alma
    $y = new Yonetici($tuikIstemci((string) json_encode($bultenEkim, JSON_UNESCAPED_UNICODE)), [$tuik], null, $bugun);
    $r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
    $eq('og yönetici: tablo zaten güncel → guncel, hiçbir şey yazılmaz', [$r['durum'], $r['uygulandi'], $r['degisiklikler'], $kiraSimdi()], ['guncel', false, [], $kira]);

    $kasim = $bulten('Kasım 2026', '2026-12-03', '30,95', '30,95');
    $y = new Yonetici($tuikIstemci($kasim), [$tuik], null, $bugun);
    $r1 = $y->sorgula('tuik_kira_artis', false, 'panel', 0);
    $r2 = $y->sorgula('tuik_kira_artis', false, 'panel', 0);
    $eq('og yönetici: uygula=false → öneri (onay bekliyor), değer değişmez, aynı öneri yinelenmez', [
        $r1['durum'], $r1['uygulandi'], $r1['onay_bekliyor'], $r1['degisiklikler'][0]['anahtar'], $r1['degisiklikler'][0]['guvenli'], $r1['degisiklikler'][0]['eski'],
        $kiraSimdi() === $kira, $r2['gecmis_id'] === $r1['gecmis_id'], array_keys($r1),
    ], ['guncelleme_var', false, true, '2026-11', true, null, true, true, ['kod', 'durum', 'mesaj', 'degisiklikler', 'uygulandi', 'onay_bekliyor', 'gecmis_id', 'sure_ms']]);
    $y->oneriReddet($r1['gecmis_id'], 0);

    $auditOnce = (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'otomatik_guncelleme'");
    $r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
    $sonra = $kiraSimdi();
    $eq('og yönetici: panel uygula=true + güvenli → uygulanır (biçim korunur), audit + geçmiş', [
        $r['durum'], $r['uygulandi'], $r['onay_bekliyor'], $sonra, json_decode(Tax::get('kira_artis_tablosu'), true)['2026-11'] ?? null,
        (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'otomatik_guncelleme'") - $auditOnce,
        $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]), $y->kaynakAyar('tuik_kira_artis')['son_durum'],
    ], ['guncelleme_var', true, false, "{\n\"2026-09\": [31.49, \"2026-10-05\"],\n\"2026-10\": [31.23, \"2026-11-03\"],\n\"2026-11\": [30.95, \"2026-12-03\"]\n}",
        [30.95, '2026-12-03'], 1, 'yok', 'guncelleme_var']);
    $r2 = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
    $eq('og yönetici: ikinci sorgu → guncel (yinelenen satır yok)', [$r2['durum'], $kiraSimdi() === $sonra], ['guncel', true]);
    $g = $y->geriAl($r['gecmis_id'], 0);
    $eq('og geri al: önceki metin aynen döner, durum geri_alindi', [$g['ok'], $kiraSimdi(), $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]),
        isset(json_decode(Tax::get('kira_artis_tablosu'), true)['2026-11'])], [true, $kira, 'geri_alindi', false]);
    $kod = 0;
    try {
        $y->geriAl($r['gecmis_id'], 0);
    } catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
        $kod = $e->getCode();
    }
    $eq('og geri al: ikinci kez → 409', $kod, 409);
    // Arada elle değişmiş değer: geri alma reddedilir, hiçbir şey değişmez
    $r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
    $elle = str_replace('30.95', '30.96', $kiraSimdi());
    $db->update('settings', ['svalue' => $elle], 'skey = :k', ['k' => 'kira_artis_tablosu']);
    $kod = 0;
    try {
        $y->geriAl($r['gecmis_id'], 0);
    } catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
        $kod = $e->getCode();
    }
    $eq('og geri al: değer elle değiştiyse 409, dokunulmaz', [$kod, $kiraSimdi()], [409, $elle]);
    $db->update('settings', ['svalue' => $kira], 'skey = :k', ['k' => 'kira_artis_tablosu']);
    Depo::onbellekTemizle();

    // İleri tarihli dönem kopyası (denetim MINOR-3): bugünkü tabloya eklenen ay ileri tarihli kopyaya da eklenir; geri al ikisini de döndürür
    $ileri = '{"2026-10": [31.23, "2026-11-03"], "2027-01": [1, "2027-02-03"]}';
    $db->insert('param_values', ['skey' => 'kira_artis_tablosu', 'valid_from' => '2027-01-01', 'svalue' => $ileri, 'status' => 'taslak', 'note' => '', 'updated_at' => Database::now()]);
    try {
        $r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
        $ileriSimdi = static fn (): string => (string) $db->value("SELECT svalue FROM param_values WHERE skey = 'kira_artis_tablosu' AND valid_from = '2027-01-01'");
        $eq('og tablo: ileri tarihli dönem kopyasına da eklenir (yalnız eksik satır)', [$r['uygulandi'], json_decode($kiraSimdi(), true)['2026-11'] ?? null,
            json_decode($ileriSimdi(), true)['2026-11'] ?? null, json_decode($ileriSimdi(), true)['2027-01'] ?? null], [true, [30.95, '2026-12-03'], [30.95, '2026-12-03'], [1, '2027-02-03']]);
        $y->geriAl($r['gecmis_id'], 0);
        $eq('og tablo: geri al iki kopyayı da döndürür', [$kiraSimdi(), $ileriSimdi()], [$kira, $ileri]);
    } finally {
        $db->delete('param_values', "skey = 'kira_artis_tablosu' AND valid_from = '2027-01-01'");
        $db->update('settings', ['svalue' => $kira], 'skey = :k', ['k' => 'kira_artis_tablosu']);
        Depo::onbellekTemizle();
    }

    // Güvenli olmayan (tablo ≠ metin): uygula=true olsa da öneri; onay → uygulanır; ret ayrı kayıtta
    $y = new Yonetici($tuikIstemci($bulten('Kasım 2026', '2026-12-03', '30,95', '30,90')), [$tuik], null, $bugun);
    $r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
    $eq('og öneri: güvenli olmayan değişiklik uygula=true ile de yazılmaz', [$r['uygulandi'], $r['onay_bekliyor'], $r['degisiklikler'][0]['guvenli'], $r['degisiklikler'][0]['neden'] !== '', $kiraSimdi()],
        [false, true, false, true, $kira]);
    $o = $y->oneriOnayla($r['gecmis_id'], 0);
    $eq('og öneri onay: uygulanır, onaylandi, geri alınabilir', [$o['onay_durumu'], json_decode($kiraSimdi(), true)['2026-11'][0] ?? null,
        $y->gecmisSatiri($db->fetch('SELECT * FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]))['geri_alinabilir']], ['onaylandi', 30.95, true]);
    $y->geriAl($r['gecmis_id'], 0);
    $r = $y->sorgula('tuik_kira_artis', false, 'panel', 0);
    $kod = 0;
    $y->oneriReddet($r['gecmis_id'], 0);
    try {
        $y->oneriOnayla($r['gecmis_id'], 0);
    } catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
        $kod = $e->getCode();
    }
    $eq('og öneri ret: reddedilen kayıt onaylanamaz, değer değişmez', [$db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]), $kod, $kiraSimdi()],
        ['reddedildi', 409, $kira]);

    // ---------------------------------------------------------------- 5) Doğrulama: süreklilik, aralık, biçim
    $y = new Yonetici($tuikIstemci($bulten('Ocak 2027', '2027-02-03', '29,50', '29,50')), [$tuik], null, $bugun);
    $r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
    $eq('og süreklilik: ay atlanırsa (Kasım–Aralık yok) öneri', [$r['uygulandi'], $r['degisiklikler'][0]['guvenli'], str_contains($r['degisiklikler'][0]['neden'], 'Ay atlanmış'), $kiraSimdi()],
        [false, false, true, $kira]);
    $y->oneriReddet($r['gecmis_id'], 0);
    $y = new Yonetici($tuikIstemci($bulten('Ekim 2026', '2026-11-03', '31,30', '31,30')), [$tuik], null, $bugun);
    $r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
    $eq('og süreklilik: eski satır değişiyorsa öneri (eski değer gösterilir)', [$r['uygulandi'], $r['degisiklikler'][0]['guvenli'], $r['degisiklikler'][0]['eski'], $kiraSimdi()],
        [false, false, '[31.23,"2026-11-03"]', $kira]);
    $y->oneriReddet($r['gecmis_id'], 0);
    $y = new Yonetici($tuikIstemci($bulten('Kasım 2026', '2026-12-03', '350,00', '350,00')), [$tuik], null, $bugun);
    $r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
    // OG v2: kaynak aralığı (−50–300) içinde ama profilin mutlak aralığı (0–150) dışında → KARANTİNA (uygulanmaz, onaya da sunulmaz)
    $eq('og aralık: %350 → profil aralığı dışı, karantina (öneri değil)', [$r['durum'], $r['uygulandi'], $r['onay_bekliyor'], str_contains($r['degisiklikler'][0]['neden'], 'makul aralığın dışında'),
        $r['karantina']['kategori'] ?? null, $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$r['gecmis_id']]), $kiraSimdi()],
        ['karantina', false, false, true, 'D', 'yok', $kira]);

    /** Sahte kaynak: verilen değişiklikleri döndürür. */
    $kaynak = static function (string $kod, array $params, callable $sonuc, bool $oto = true): Kaynak {
        return new class ($kod, $params, $sonuc, $oto) implements Kaynak {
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
    $once = $kiraSimdi();
    $k1 = $kaynak('t_izinsiz', ['kira_artis_tablosu'], static fn () => Sonuc::veriler([Sonuc::deger('vergi_tecil_faizi', '30', '2027-01-01')]));
    $k2 = $kaynak('t_bicim', ['kira_artis_tablosu'], static fn () => Sonuc::veriler([Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', [30.95, '2026-12-03']),
        Sonuc::tabloSatiri('kira_artis_tablosu', 'bozuk', 'x')]));
    $k3 = $kaynak('t_istisna', ['kira_artis_tablosu'], static function (): Sonuc {
        throw new RuntimeException('beklenmeyen');
    });
    $k4 = $kaynak('t_ag', ['kira_artis_tablosu'], static fn (Istemci $h) => Istemci::json($h->get('https://127.0.0.1/x')) ? Sonuc::guncel() : Sonuc::guncel());
    $y = new Yonetici($sahte([]), [$k1, $k2, $k3, $k4], null, $bugun);
    $sonuclar = array_map(static fn ($k) => $y->sorgula($k, true, 'panel', 0), ['t_izinsiz', 't_bicim', 't_istisna', 't_ag']);
    // OG v2: biçim bozuk / izinsiz parametre → karantina (kategori B); istisna ve ağ (SSRF) → hata
    $eq('og biçim: izinsiz parametre / bozuk satır → karantina; istisna / SSRF → hata; HİÇBİR şey yazılmaz', [array_column($sonuclar, 'durum'), array_column($sonuclar, 'uygulandi'),
        $kiraSimdi() === $once, $db->value("SELECT COUNT(*) FROM param_values WHERE skey = 'vergi_tecil_faizi' AND valid_from = '2027-01-01'"),
        $sonuclar[1]['karantina']['kategori'] ?? null],
        [['karantina', 'karantina', 'hata', 'hata'], [false, false, false, false], true, 0, 'B']);

    // Dönemli tek değer (param_values): uygulanır, Tax tarih duyarlı okur; geri al satırı siler
    $kd = $kaynak('t_deger', ['vergi_tecil_faizi'], static fn () => Sonuc::veriler([Sonuc::deger('vergi_tecil_faizi', '30,5', '2027-01-01', 'test', true, [0, 100])]));
    $ky = $kaynak('t_yalniz_oneri', ['vergi_tecil_faizi'], static fn () => Sonuc::veriler([Sonuc::deger('vergi_tecil_faizi', '31', '2027-02-01', 'test', true, [0, 100])]), false);
    $y = new Yonetici($sahte([]), [$kd, $ky], null, $bugun);
    $r = $y->sorgula('t_deger', true, 'panel', 0);
    $eq('og değer: param_values satırı (normalleştirilmiş), Tax::getAt yeni tarihte okur', [$r['uygulandi'],
        $db->value("SELECT svalue FROM param_values WHERE skey = 'vergi_tecil_faizi' AND valid_from = '2027-01-01'"),
        Tax::getAt('vergi_tecil_faizi', new DateTimeImmutable('2027-01-02')), $r['degisiklikler'][0]['eski'] !== null], [true, '30.5', '30.5', true]);
    $y->geriAl($r['gecmis_id'], 0);
    $eq('og değer: geri al dönem satırını siler', $db->value("SELECT COUNT(*) FROM param_values WHERE skey = 'vergi_tecil_faizi' AND valid_from = '2027-01-01'"), 0);
    $r = $y->sorgula('t_yalniz_oneri', true, 'panel', 0);
    $eq('og değer: otomatikUygunMu=false kaynak → her zaman öneri', [$r['uygulandi'], $r['onay_bekliyor'], $r['degisiklikler'][0]['guvenli']], [false, true, false]);
    $y->oneriReddet($r['gecmis_id'], 0);
    $eq('og ayar: otomatik_uygula yapılandırılmamış kaynakta açılamaz', $y->kaynakAyarla('t_yalniz_oneri', true, true), ['aktif' => true, 'otomatik_uygula' => false]);

    // ---------------------------------------------------------------- 6) Saat mantığı, cron, kilit, ayar kapalı
    $utc = new DateTimeZone('UTC');
    $eq('og saat: İstanbul ≥ 03:00 ve bugün çalışmadıysa', [
        Yonetici::cronZamaniMi(new DateTimeImmutable('2026-12-01 23:30', $utc), ''),                    // İst. 02:30
        Yonetici::cronZamaniMi(new DateTimeImmutable('2026-12-02 00:00', $utc), ''),                    // İst. 03:00
        Yonetici::cronZamaniMi(new DateTimeImmutable('2026-12-02 00:00', $utc), '2026-12-02 03:00:01'), // bugün çalıştı
        Yonetici::cronZamaniMi(new DateTimeImmutable('2026-12-02 20:59', $utc), '2026-12-01 03:00:00'), // İst. 23:59, telafi
        Yonetici::cronZamaniMi(new DateTimeImmutable('2026-12-02 21:00', $utc), '2026-12-02 03:00:00'), // İst. ertesi gün 00:00 < 03
        Yonetici::cronZamaniMi(new DateTimeImmutable('2026-12-03 02:59', new DateTimeZone('Europe/Istanbul')), '2026-12-02'),
    ], [false, true, false, true, false, false]);

    $cronIstemci = $tuikIstemci($kasim);
    $y = new Yonetici($cronIstemci, [$tuik], null, $bugun);
    Settings::set('otomatik_guncelleme_aktif', '0');
    Settings::set('otomatik_guncelleme_son_calisma', '');
    $n = $gecmisSay();
    $c = $y->cron(true, null, new DateTimeImmutable('2026-12-03 04:00'));
    $eq('og cron: ayar kapalıyken HİÇBİR ŞEY (zorla dahil): istek yok, kayıt yok, son çalışma yazılmaz',
        [$c['calisti'], $c['neden'], $cronIstemci->cagrilar, $gecmisSay() - $n, Settings::get('otomatik_guncelleme_son_calisma'), $kiraSimdi() === $kira], [false, 'kapali', [], 0, '', true]);
    Settings::set('otomatik_guncelleme_aktif', '1');
    $c = $y->cron(false, null, new DateTimeImmutable('2026-12-03 02:10'));
    $eq('og cron: 03:00 öncesi çalışmaz', [$c['neden'], $cronIstemci->cagrilar], ['zamani_degil', []]);
    $y->kaynakAyarla('tuik_kira_artis', true, false);
    $c = $y->cron(false, null, new DateTimeImmutable('2026-12-03 03:00'));
    $eq('og cron: 03:00 çalışır; otomatik_uygula kapalı → öneri, yazılmaz; son çalışma işaretlenir',
        [$c['calisti'], $c['sonuclar'][0]['onay_bekliyor'] ?? null, $c['sonuclar'][0]['uygulandi'] ?? null, $kiraSimdi() === $kira, substr(Settings::get('otomatik_guncelleme_son_calisma'), 0, 10),
            $db->value('SELECT tetik FROM guncelleme_gecmis WHERE id = ?', [$c['sonuclar'][0]['gecmis_id'] ?? 0])],
        [true, true, false, true, '2026-12-03', 'cron']);
    $db->update('guncelleme_gecmis', ['onay_durumu' => 'reddedildi'], "onay_durumu = 'bekliyor'");
    $c = $y->cron(false, null, new DateTimeImmutable('2026-12-03 05:00'));
    $eq('og cron: aynı gün ikinci kez çalışmaz', $c['neden'], 'zamani_degil');
    $y->kaynakAyarla('tuik_kira_artis', true, true);
    $c = $y->cron(false, null, new DateTimeImmutable('2026-12-04 03:20'));
    $eq('og cron: ertesi gün, otomatik_uygula açık + güvenli → uygulanır', [$c['calisti'], $c['sonuclar'][0]['uygulandi'] ?? null, json_decode($kiraSimdi(), true)['2026-11'][0] ?? null],
        [true, true, 30.95]);
    $y->geriAl($c['sonuclar'][0]['gecmis_id'], 0);
    $y->kaynakAyarla('tuik_kira_artis', false, false);
    $cronIstemci->cagrilar = [];
    $c = $y->cron(true, null, new DateTimeImmutable('2026-12-04 10:00'));
    $eq('og cron: pasif kaynak sorgulanmaz; --kaynak ile elle sorgulanır', [$c['sonuclar'], $cronIstemci->cagrilar !== [],
        count($y->cron(true, 'tuik_kira_artis', new DateTimeImmutable('2026-12-04 10:00'))['sonuclar']), $y->cron(true, 'yok_boyle', null)['neden']], [[], false, 1, 'kaynak_yok']);
    $db->update('guncelleme_gecmis', ['onay_durumu' => 'reddedildi'], "onay_durumu = 'bekliyor'");
    $y->kaynakAyarla('tuik_kira_artis', true, false);

    $kilit = Kilit::al('guncelleme-cron');
    $c = $y->cron(true, null, new DateTimeImmutable('2026-12-05 03:00'));
    $eq('og kilit: koşu sürerken ikinci koşu çıkar; ikinci kilit alınamaz', [$kilit !== null, $c['neden'], Kilit::al('guncelleme-cron') === null], [true, 'kilitli', true]);
    $kilit?->birak();
    $k2 = Kilit::al('guncelleme-cron');
    $eq('og kilit: bırakılınca yeniden alınır', $k2 !== null, true);
    $k2?->birak();
    $ku = Kilit::al('guncelleme-uygula');
    $y2 = new Yonetici($tuikIstemci($kasim), [$tuik], null, $bugun);
    $t0 = microtime(true);
    $r = $y2->sorgula('tuik_kira_artis', true, 'panel', 0);
    $eq('og kilit: uygulama kilidi tutulurken yazılmaz (hata, değer aynı)', [$r['durum'], $r['uygulandi'], $kiraSimdi() === $kira, microtime(true) - $t0 < 8], ['hata', false, true, true]);
    $ku?->birak();
    // Kilit dosyası açılamıyor (ör. root ile elle çalıştırılınca root'a kalmış): ayrı neden + panel uyarısı (denetim MAJOR-2)
    $kilitYol = Kilit::yol('guncelleme-cron');
    @unlink($kilitYol);
    $kx = Kilit::al('guncelleme-cron');
    $eq('og kilit: yeni kilit dosyası 0664', [$kx !== null, decoct(fileperms($kilitYol) & 0777)], [true, '664']);
    $kx?->birak();
    @unlink($kilitYol);
    @mkdir($kilitYol); // fopen başarısız olsun (root'ta izinle denenemez)
    try {
        $c = $y->cron(true, null, new DateTimeImmutable('2026-12-06 03:00'));
        $eq('og kilit: dosya açılamazsa ayrı neden; mesaj ve panel sorunları', [$c['neden'], Kilit::sonNeden(), str_contains(Kilit::hataMesaji('guncelleme-cron'), 'Kilit dosyası yazılamıyor — sahibini/iznini düzeltin'),
            in_array(Kilit::gorunenYol('guncelleme-cron'), Kilit::sorunlar(), true)], ['kilit_yazilamiyor', 'yazilamiyor', true, true]);
    } finally {
        @rmdir($kilitYol);
    }
    $kuYol = Kilit::yol('guncelleme-uygula');
    @unlink($kuYol);
    @mkdir($kuYol);
    try {
        $r = (new Yonetici($tuikIstemci($kasim), [$tuik], null, $bugun))->sorgula('tuik_kira_artis', true, 'panel', 0);
        $eq('og kilit: uygulama kilidi yazılamıyorsa panel doğru nedeni gösterir', [$r['durum'], str_contains($r['mesaj'], 'Kilit dosyası yazılamıyor'), str_contains($r['mesaj'], 'Başka bir güncelleme'), $kiraSimdi() === $kira],
            ['hata', true, false, true]);
    } finally {
        @rmdir($kuYol);
    }
    $eq('og kilit: sorun yokken liste boş', Kilit::sorunlar(), []);

    // CLI betiği: web'de 404 korumalı, sözdizimi
    $cli = (string) file_get_contents($root . '/app/cli/guncelle.php');
    $eq('og cli: yalnız komut satırı; --zorla / --kaynak; günlük dosyası', [str_contains($cli, "PHP_SAPI !== 'cli'"), str_contains($cli, '--zorla'), str_contains($cli, '--kaynak='), str_contains($cli, 'guncelleme.log')],
        [true, true, true, true]);

    // ---------------------------------------------------------------- 7) Panel uçları: CSRF + yetki (alt süreç, uçtan uca)
    $eq('og yetki: parametre izni hesap rolünde var, içerik/seo rolünde yok', [Yetki::rolIzinli('hesap', 'parametre'), Yetki::rolIzinli('icerik', 'parametre'), Yetki::rolIzinli('seo', 'parametre'), Yetki::rolIzinli('admin', 'parametre')],
        [true, false, false, true]);
    $pid = getmypid();
    $yeniAdmin = static fn (string $rol) => $db->insert('admins', ['username' => 'og_' . $rol . $pid, 'name' => 'OG ' . $rol, 'email' => '',
        'password_hash' => password_hash('Og-Test-Parola-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
    $ids = ['admin' => $yeniAdmin('admin'), 'hesap' => $yeniAdmin('hesap'), 'icerik' => $yeniAdmin('icerik')];
    $sdir = sys_get_temp_dir() . '/og-oturum-' . $pid;
    @mkdir($sdir, 0700);
    $script = $sdir . '/istek.php';
    $kasimDosya = $sdir . '/kasim.json';
    file_put_contents($kasimDosya, $kasim);
    file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "192.0.2.66"; $_SERVER["HTTP_USER_AGENT"] = "og-testi";
foreach ($o["h"] as $k => $v) { $_SERVER[$k] = $v; }
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(' . var_export($sdir, true) . '); session_name("MA_OTURUM");
session_start();
if ($o["admin"]) { $_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "og-testi"); }
$_SESSION["_last"] = time();
$_SESSION["_csrf"] = "og-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST" && !isset($_POST["_csrf"])) { $_POST["_csrf"] = "og-belirteci"; }
register_shutdown_function(static function (): void {
    echo "\n@@FLASH:" . (string) ($_SESSION["_flash"]["msg"]["text"] ?? "") . "\n@@KOD:" . (int) http_response_code();
});
require ' . var_export($root . '/app/bootstrap.php', true) . ';
// Ağ yok: sahte istemci yalnız TÜİK fikstürünü verir
App\Core\Guncelleme\Yonetici::varsayilanIstemci(new class extends App\Core\Guncelleme\Istemci {
    protected function gonder(string $url, array $b, int $z): App\Core\Guncelleme\Yanit {
        $m = [' . var_export(TuikKiraArtis::LISTE_URL, true) . ' => ' . var_export($listeJson, true) . ', ' . var_export(TuikKiraArtis::BULTEN_URL . '58291', true) . ' => file_get_contents(' . var_export($kasimDosya, true) . ')];
        if (!isset($m[$url])) { throw new App\Core\Guncelleme\IstemciHatasi("fikstür yok"); }
        return new App\Core\Guncelleme\Yanit(200, $m[$url]);
    }
});
App\Core\App::instance()->run();
');
    $istek = static function (string $m, string $u, array $p = [], int $kim = 0, array $h = []) use ($script): array {
        $j = $script . '.' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'admin' => $kim, 'h' => (object) $h]));
        $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
        $out = (string) shell_exec($cmd);
        @unlink($j);
        preg_match('/@@FLASH:(.*)\n@@KOD:(\d+)\s*$/', $out, $mm);
        return [(int) ($mm[2] ?? 0), $mm ? substr($out, 0, (int) strrpos($out, "\n@@FLASH:")) : $out, (string) ($mm[1] ?? '')];
    };
    $admin = admin_path('otomatik-guncelleme');
    $admin = '/' . trim((string) App\Core\Config::get('admin_path', 'yonetim'), '/') . '/otomatik-guncelleme';
    $ajax = ['HTTP_X_REQUESTED_WITH' => 'fetch', 'HTTP_ACCEPT' => 'application/json'];
    try {
        [$k] = $istek('POST', $admin . '/sorgula', ['kod' => 'tuik_kira_artis', 'uygula' => '1', '_csrf' => 'yanlis'], $ids['admin'], $ajax);
        [$k2] = $istek('POST', $admin . '/ayar', ['aktif' => '0', '_csrf' => 'yanlis'], $ids['admin']);
        $eq('og panel: yanlış CSRF → 419 (sorgula, ayar), hiçbir şey değişmez', [$k, $k2, Settings::get('otomatik_guncelleme_aktif'), $kiraSimdi() === $kira], [419, 419, '1', true]);
        [$k, $o] = $istek('POST', $admin . '/sorgula', ['kod' => 'tuik_kira_artis', 'uygula' => '1'], $ids['icerik'], $ajax);
        [$kg] = $istek('GET', $admin, [], $ids['icerik']);
        [$kn] = $istek('GET', $admin, [], 0);
        $eq('og panel: içerik rolü / oturumsuz → reddedilir, değer değişmez', [in_array($k, [302, 403], true), $kg, $kn, $kiraSimdi() === $kira], [true, 302, 302, true]);
        $uyari = static fn (string $o): bool => (bool) preg_match('/Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:/', $o);
        [$ka, $oa] = $istek('GET', $admin, [], $ids['admin']);
        [$kb, $ob] = $istek('GET', $admin . '/gecmis', [], $ids['admin']);
        $eq('og panel: tam yönetici sayfa + geçmiş sayfası 200, uyarısız', [$ka, $uyari($oa), $kb, $uyari($ob)], [200, false, 200, false]);
        $hesapBek = Yetki::yolIzni('otomatik-guncelleme') === 'parametre' ? 200 : 302; // Yetki::YOLLAR satırı ortak istekte (altyapi/ortak-istekler.md)
        [$kh] = $istek('GET', $admin, [], $ids['hesap']);
        $eq('og panel: hesap rolü sayfaya ' . ($hesapBek === 200 ? 'erişir' : 'henüz erişemez (Yetki::YOLLAR bekleniyor)'), $kh, $hesapBek);
        [$k, $o] = $istek('POST', $admin . '/sorgula', ['kod' => 'tuik_kira_artis', 'uygula' => '0'], $ids['admin'], $ajax);
        $j = json_decode($o, true);
        $eq('og panel: sorgula JSON (uygula=0) → öneri, yazılmaz', [$k, $j['ok'] ?? null, $j['durum'] ?? null, $j['onay_bekliyor'] ?? null, $j['degisiklikler'][0]['anahtar'] ?? null, $kiraSimdi() === $kira],
            [200, true, 'guncelleme_var', true, '2026-11', true]);
        [$k, $o] = $istek('POST', $admin . '/oneri/' . (int) ($j['gecmis_id'] ?? 0) . '/onayla', [], $ids['admin'], $ajax);
        $oj = json_decode($o, true);
        $eq('og panel: öneri onayla JSON → uygulanır', [$k, $oj['onay_durumu'] ?? null, json_decode($kiraSimdi(), true)['2026-11'][0] ?? null], [200, 'onaylandi', 30.95]);
        [$k, $o] = $istek('POST', $admin . '/gecmis/' . (int) ($j['gecmis_id'] ?? 0) . '/geri-al', [], $ids['admin'], $ajax);
        $eq('og panel: geri al JSON', [$k, json_decode($o, true)['onay_durumu'] ?? null, $kiraSimdi()], [200, 'geri_alindi', $kira]);
        [$k, $o] = $istek('POST', $admin . '/gecmis/999999/geri-al', [], $ids['admin'], $ajax);
        [$k2, $o2] = $istek('POST', $admin . '/sorgula', ['kod' => 'Bozuk Kod'], $ids['admin'], $ajax);
        [$k3] = $istek('POST', $admin . '/sorgula', ['kod' => 'olmayan_kaynak'], $ids['admin'], $ajax);
        $eq('og panel: olmayan kayıt 404, geçersiz kod 422, bilinmeyen kaynak 404', [$k, $k2, $k3], [404, 422, 404]);
        [$k, $o] = $istek('POST', $admin . '/ayar', ['kaynak' => ['tuik_kira_artis' => ['aktif' => '1', 'otomatik_uygula' => '1']]], $ids['admin'], $ajax);
        $eq('og panel: kaynak ayarı JSON', [$k, json_decode($o, true)['kaynaklar']['tuik_kira_artis'] ?? null, $y->kaynakAyar('tuik_kira_artis')['otomatik_uygula']],
            [200, ['aktif' => true, 'otomatik_uygula' => true], true]);
        [$k, , $fl] = $istek('POST', $admin . '/ayar', ['islem' => 'genel', 'aktif' => '0'], $ids['admin']);
        Settings::flush();
        $eq('og panel: genel ayar formu → yönlendirme + flash, ayar kapandı', [$k, $fl, (new Yonetici($sahte([])))->cron(true)['neden']], [302, 'Ayarlar kaydedildi.', 'kapali']);
        [$k, $o] = $istek('GET', $admin . '/gecmis?sayfa=1', [], $ids['admin'], $ajax);
        $gj = json_decode($o, true);
        $eq('og panel: geçmiş JSON sayfalı', [$k, isset($gj['kayitlar'][0]['degisiklikler']), $gj['sayfa'] ?? null, $gj['sayfa_boyu'] ?? null], [200, true, 1, Yonetici::SAYFA_BOYU]);
        $cs = App\Controllers\Admin\OtomatikGuncellemeController::cronSatirlari();
        $eq('og panel: cron satırları gerçek yolla', [str_contains($cs['linux'], $root . '/app/cli/guncelle.php'), str_starts_with($cs['linux'], '0 * * * * ')], [true, true]);
        $og = App\Controllers\Admin\OtomatikGuncellemeController::class;
        $eq('og panel: PHP yolu sabit değil (crontab/cPanel aynı gerçek yol; elle deneme sudo -u)', [
            str_starts_with($cs['linux_komut'], '0 * * * * ' . $cs['php'] . ' '), str_starts_with($cs['cpanel'], $cs['php'] . ' '), $cs['php'] === 'php' || is_executable($cs['php']),
            str_starts_with($cs['elle'], 'sudo -u ' . $cs['linux_kullanici'] . ' ' . $cs['php'] . ' '), str_ends_with($cs['elle'], '--zorla'),
            str_contains($cs['cpanel'], '/usr/local/bin/php') === str_starts_with($cs['php'], '/usr/local/bin/php'),
            $og::phpYolu('/opt/x/bin/php8.9'), is_executable($og::phpYolu('/usr/sbin/php-fpm8.3', '')) || $og::phpYolu('/usr/sbin/php-fpm8.3', '') === 'php',
            $og::phpYolu('/yok/lsphp', '/yok') === 'php' || is_executable($og::phpYolu('/yok/lsphp', '/yok')),
        ], [true, true, true, true, true, true, '/opt/x/bin/php8.9', true, true]);
        // Genel aç/kapat + EVDS anahtarı 'ayar' izni ister (denetim MINOR-8); kaynak satırı ayarı parametre izniyle sürer
        Settings::set('otomatik_guncelleme_aktif', '1');
        [$k, $o] = $istek('POST', $admin . '/ayar', ['aktif' => '0'], $ids['hesap'], $ajax);
        [$k2, $o2] = $istek('POST', $admin . '/ayar', ['evds_api_anahtari' => 'AbC123xyZ9'], $ids['hesap'], $ajax);
        [$k3] = $istek('POST', $admin . '/ayar', ['kaynak' => ['tuik_kira_artis' => ['aktif' => '1']]], $ids['hesap'], $ajax);
        [$k4, $o4] = $istek('GET', $admin, [], $ids['hesap']);
        Settings::flush();
        $eq('og panel: hesap rolü genel anahtarı / EVDS\'yi değiştiremez (403), kaynak ayarı 200, formlar gizli', [$k, str_contains((string) (json_decode($o, true)['message'] ?? ''), 'Site ayarları yetkisi'),
            $k2, Settings::get('otomatik_guncelleme_aktif'), App\Core\Guncelleme\GizliAyar::varMi(App\Core\Guncelleme\GizliAyar::EVDS), $k3, $k4,
            str_contains($o4, 'name="aktif"'), str_contains($o4, 'name="evds_api_anahtari"'), str_contains($o4, 'yalnız Site ayarları yetkisi olan yönetici')],
            [403, true, 403, '1', false, 200, 200, false, false, true]);
        Settings::set('otomatik_guncelleme_aktif', '0');
        $eq('og yetki: ayar izni hesap rolünde yok, tam yöneticide var', [Yetki::rolIzinli('hesap', 'ayar'), Yetki::rolIzinli('admin', 'ayar')], [false, true]);
    } finally {
        foreach (glob($sdir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($sdir);
        $in = implode(',', array_map('intval', $ids));
        $db->query('DELETE FROM admin_sessions WHERE admin_id IN (' . $in . ')');
        $db->query('DELETE FROM admins WHERE id IN (' . $in . ')');
    }
} finally {
    $db->update('settings', ['svalue' => $kiraOnceki], 'skey = :k', ['k' => 'kira_artis_tablosu']);
    $db->delete('param_values', "skey IN ('kira_artis_tablosu', 'vergi_tecil_faizi')");
    foreach ($kiraPv as $r) {
        $db->insert('param_values', $r);
    }
    Settings::set('otomatik_guncelleme_aktif', $ayarOnceki[0] === '' ? '0' : $ayarOnceki[0]);
    Settings::set('otomatik_guncelleme_son_calisma', $ayarOnceki[1]);
    $db->query("DELETE FROM guncelleme_gecmis");
    $db->query("DELETE FROM guncelleme_kaynak");
    Depo::onbellekTemizle();
    KaynakKaydi::ayarla(null);
}

// ---------------------------------------------------------------- Adaptör-b altyapı eki: izleme bildirimleri (Sonuc::izleme → geçmiş)
// Yalnız https bağlantılı, başlıklı bildirim yazılır; parametre değişmez; aynı bildirim bir kez; izleme olmayan kaynak yanıtında 'bildirim' alanı yok.
$ogIzleme = new class implements App\Core\Guncelleme\IzlemeKaynagi {
    public function kod(): string { return 'test_izleme'; }
    public function ad(): string { return 'Test izleme'; }
    public function aciklama(): string { return ''; }
    public function kategori(): string { return 'İzleme'; }
    public function siklik(): string { return 'günlük'; }
    public function kaynakUrl(): string { return 'https://www.resmigazete.gov.tr/'; }
    public function parametreler(): array { return []; }
    public function araclar(): array { return []; }
    public function otomatikUygunMu(): bool { return false; }
    public function sorgula(Istemci $http): Sonuc
    {
        return Sonuc::izleme([
            Sonuc::bildirim('Gelir Vergisi Genel Tebliği (Seri No: 340)', 'https://www.resmigazete.gov.tr/eskiler/2026/12/20261202-3.htm', '2026-12-02', 'GVGT', ['gv_tarife_ucret'], []),
            Sonuc::bildirim('Kötü bağlantı', 'javascript:alert(1)', '2026-12-02', 'x', [], []),
            Sonuc::bildirim('', 'https://www.resmigazete.gov.tr/a.htm', '2026-12-02', 'x', [], []),
        ]);
    }
};
try {
    $y = new Yonetici(new Istemci(), [$ogIzleme], null, '2026-12-02');
    $r1 = $y->sorgula('test_izleme', false, 'panel', 0);
    $r2 = $y->sorgula('test_izleme', false, 'panel', 0);
    $eq('og-b altyapı: izleme bildirimi — yalnız geçerli olan, bir kez, durum izleme/incelenecek, ana kayıt güncel', [
        $r1['durum'], $r1['bildirim'], $r2['bildirim'], (int) $db->value("SELECT COUNT(*) FROM guncelleme_gecmis WHERE kod = 'test_izleme' AND durum = 'izleme' AND onay_durumu = 'incelenecek'"),
        in_array('incelenecek', Yonetici::ONAY, true), in_array('izleme', Yonetici::DURUMLAR, true),
    ], ['guncel', 1, 0, 1, true, true]);
} finally {
    $db->delete('guncelleme_gecmis', "kod = 'test_izleme'");
    $db->delete('guncelleme_kaynak', "kod = 'test_izleme'");
}
