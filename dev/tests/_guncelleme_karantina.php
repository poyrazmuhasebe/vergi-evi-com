<?php
declare(strict_types=1);

/**
 * OG v2 İP-2 karantina hattı ve politika testleri — hata enjeksiyonu (dev/test-araclar.php yükler; $eq kullanılır, AĞ YOK):
 *  - Profiller: mutlak aralık (D → karantina), birim/ölçek (B → karantina), sıçrama (D → onay), biçim (sayı yok → B), 6 aylık zam
 *  - Yonetici uçtan uca (sahte kaynak, panel uygula=true ve cron): bozuk değer / aralık dışı / 0,32 birim hatası → karantina, canlı aynı;
 *    sıçrama → onaya; profili olmayan parametre cron'da otomatik uygulanmaz; RG (otomatikUygunMu=false) değeri onaya
 *  - Y5 (önceki yıla ait dönemli değer → onay, C), Sonuc yeni durumları, Notlar temizliği, Tax gecikme zammı varsayılanı
 */

use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Dogrulayici;
use App\Core\Guncelleme\Duman;
use App\Core\Guncelleme\Golge;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Notlar;
use App\Core\Guncelleme\Profiller;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Yonetici;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\Tools;

$db = Database::instance();
if (!Yonetici::tablolarHazir()) {
    $eq('og karantina: guncelleme tabloları yok', false, true);
    return;
}

// ---------------------------------------------------------------- 1) Profiller (birim)
$karar = static fn (array $b): array => array_map(static fn ($x) => $x['kategori'] . ':' . $x['karar'], $b);
$eq('og profil: kira normal / aralık dışı / ölçek hatası (0,32) / sıçrama (+6 puan) / sayı yok', [
    $karar(Profiller::denetle('kira_artis_tablosu', [30.95, '2026-12-03'], [31.23, '2026-11-03'])),
    $karar(Profiller::denetle('kira_artis_tablosu', [180.0, '2026-12-03'], [31.23, '2026-11-03'])),
    $karar(Profiller::denetle('kira_artis_tablosu', [0.32, '2026-12-03'], [31.23, '2026-11-03'])),
    $karar(Profiller::denetle('kira_artis_tablosu', [37.5, '2026-12-03'], [31.23, '2026-11-03'])),
    $karar(Profiller::denetle('kira_artis_tablosu', ['otuz', '2026-12-03'], [31.23, '2026-11-03'])),
], [[], ['D:karantina'], ['B:karantina'], ['D:onay'], ['B:karantina']]);
$eq('og profil: TÜFE endeksi aylık ±%15 (baz yılı ipucu), kredi kartı konumları, tekil değer (metin), 6 aylık zam ×2/÷3', [
    $karar(Profiller::denetle('enflasyon_tufe_tablosu', 142.33, 140.77)),
    $karar(Profiller::denetle('enflasyon_tufe_tablosu', 170.0, 140.77)),
    str_contains(Profiller::denetle('enflasyon_tufe_tablosu', 170.0, 140.77)[0]['neden'] ?? '', 'Baz yılı'),
    $karar(Profiller::denetle('kredikarti_oran_tarihcesi', ['2027-01-01', 30000, 180000, 3.08, 3.38, 3.58, 3.88, 4.08, 4.38], ['2026-12-01', 30000, 180000, 3.08, 3.38, 3.58, 3.88, 4.08, 4.38])),
    $karar(Profiller::denetle('kredikarti_oran_tarihcesi', ['2027-01-01', 30000, 180000, 3.08, 33.8, 3.58, 3.88, 4.08, 4.38], null)),
    $karar(Profiller::denetle('gecikme_zammi_aylik', '3.2', '3.7')),
    $karar(Profiller::denetle('gecikme_zammi_aylik', '12', '3.2')),
    $karar(Profiller::denetle('emeklizam_tufe_2027_1', '17', '16.67')),
    $karar(Profiller::denetle('emeklizam_tufe_2027_1', '40', '16.67')),
    Profiller::oncekiAnahtar('emeklizam_tufe_2027_1'), Profiller::oncekiAnahtar('memurzam_enflasyon_2027_2'), Profiller::oncekiAnahtar('kdv_genel'),
], [[], ['D:onay'], true, [], ['D:karantina'], [], ['D:karantina'], [], ['D:onay'], 'emeklizam_tufe_2026_2', 'memurzam_enflasyon_2027_1', null]);
$eq('og profil: TÜFE/Yİ-ÜFE aylık 0,95–1,15 kat (TuikEndeks ile aynı sınır)', [
    $karar(Profiller::denetle('yiufe_tablosu', 6900.0, 6000.0)), $karar(Profiller::denetle('yiufe_tablosu', 6950.0, 6000.0)),
    $karar(Profiller::denetle('enflasyon_tufe_tablosu', 134.0, 140.77)), $karar(Profiller::denetle('enflasyon_tufe_tablosu', 133.0, 140.77)),
], [[], ['D:onay'], [], ['D:onay']]);
$eq('og profil: otomatik izin yalnız profili olan parametrede', [Profiller::otomatikIzinli('kira_artis_tablosu'), Profiller::otomatikIzinli('emeklizam_tufe_2030_2'),
    Profiller::otomatikIzinli('kdv_genel')], [true, true, false]);

// ---------------------------------------------------------------- 2) Sonuc, Notlar, Tax varsayılanı
$eq('og sonuç: yeni durumlar (eksik, okunamadı) kaynaktan dönebilir; karantina dönemez', [Sonuc::eksik('x')->durum, Sonuc::okunamadi('y')->durum,
    (static function (): string {
        try {
            new Sonuc(Sonuc::KARANTINA);
            return 'kabul';
        } catch (InvalidArgumentException) {
            return 'red';
        }
    })()], ['eksik', 'okunamadi', 'red']);
Notlar::bellekSifirla();
Notlar::ekle('kritik', 'kar<antina', "Başlık\r\n[2026-12-05] ALARM sahte \x1b[31mkırmızı", ['ham' => '<script>'], 'kod;drop');
$n = Notlar::bellek()[0] ?? [];
$eq('og not: geçersiz önem uyarıya; tür/kod süzülür; başlık tek satır, kontrol karakterleri temizlenir; ham dış metin yalnız ayrıntıda',
    [$n['onem'] ?? null, $n['tur'] ?? null, $n['kod'] ?? null, str_contains($n['baslik'] ?? '', "\n"), str_contains($n['baslik'] ?? '', "\x1b"), $n['ayrinti']['ham'] ?? null],
    ['uyari', 'karantina', 'koddrop', false, false, '<script>']);
Notlar::bellekSifirla();
$eq('og tax: gecikme zammı kod varsayılanı güncel oran (%3,2; 12028 s. CK)', Tax::DEFAULTS['gecikme_zammi_aylik'], '3.2');

// ---------------------------------------------------------------- 3) Uçtan uca hata enjeksiyonu (sahte kaynak)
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
$depo = new Depo();
$secili = array_values(array_filter(Tools::active(), static fn (array $t): bool => in_array($t['module'] ?? '', ['kiraartis', 'gecikmezammi', 'kdv'], true)));
$golge = static fn () => new Golge($depo, null, new Duman([], $secili));
$kiraOku = static fn (): string => (string) $db->value("SELECT svalue FROM settings WHERE skey = 'kira_artis_tablosu'");
$kira = $kiraOku();
$kiraKaynak = static fn (string $kod, mixed $satir, bool $oto = true) => $sahteKaynak($kod, ['kira_artis_tablosu'],
    static fn () => Sonuc::veriler([Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', $satir)]), $oto);
$y = (new Yonetici(null, [
    $kiraKaynak('t_k_bozuk', ['otuz', '2026-12-03']),
    $kiraKaynak('t_k_aralik', [180.0, '2026-12-03']),
    $kiraKaynak('t_k_birim', [0.3095, '2026-12-03']),
    $kiraKaynak('t_k_sicrama', [37.5, '2026-12-03']),
    $kiraKaynak('t_k_rg', [30.95, '2026-12-03'], false),
]))->golgeKullan($golge());
Notlar::bellekSifirla();
$r = [];
foreach (['t_k_bozuk', 't_k_aralik', 't_k_birim', 't_k_sicrama', 't_k_rg'] as $k) {
    $r[$k] = $y->sorgula($k, true, 'panel', 0);
}
$eq('og karantina: bozuk değer / aralık dışı / birim hatası → karantina (B/D/B), canlı aynı, onaya sunulmaz',
    [array_map(static fn ($x) => [$x['durum'], $x['karantina']['kategori'] ?? null, $x['uygulandi'], $x['onay_bekliyor']], array_slice($r, 0, 3)), $kiraOku() === $kira],
    [['t_k_bozuk' => ['karantina', 'B', false, false], 't_k_aralik' => ['karantina', 'D', false, false], 't_k_birim' => ['karantina', 'B', false, false]], true]);
$eq('og karantina: sıçrama (+6 puan) → onaya (güvensiz, D), uygulanmaz; RG/metin kaynağı güvenli değeri bile onaya',
    [$r['t_k_sicrama']['durum'], $r['t_k_sicrama']['uygulandi'], $r['t_k_sicrama']['onay_bekliyor'], $r['t_k_sicrama']['degisiklikler'][0]['guvenli'],
        str_contains($r['t_k_sicrama']['degisiklikler'][0]['neden'], 'puan değişim'), $r['t_k_rg']['uygulandi'], $r['t_k_rg']['onay_bekliyor'], $kiraOku() === $kira],
    ['guncelleme_var', false, true, false, true, false, true, true]);
$eq('og karantina: her karantina için not (uyarı) ve onay bekleyen için not',
    [count(array_filter(Notlar::bellek(), static fn ($n) => $n['tur'] === 'karantina' && $n['onem'] === 'uyari')),
        count(array_filter(Notlar::bellek(), static fn ($n) => $n['tur'] === 'onay_bekliyor'))], [3, 2]);
$eq('og karantina: geçmişte durum + JSON karantina (kategori, nedenler); karantina kaydı onaylanamaz',
    [(static function () use ($db, $r, $y): array {
        $s = $db->fetch('SELECT durum, onay_durumu, degisiklikler FROM guncelleme_gecmis WHERE id = ?', [$r['t_k_aralik']['gecmis_id']]);
        $j = json_decode((string) $s['degisiklikler'], true);
        try {
            $y->oneriOnayla((int) $r['t_k_aralik']['gecmis_id'], 0);
            $kod = 0;
        } catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
            $kod = $e->getCode();
        }
        return [$s['durum'], $s['onay_durumu'], $j['karantina']['kategori'] ?? null, count($j['karantina']['nedenler'] ?? []) > 0, $kod];
    })()], [['karantina', 'yok', 'D', true, 409]]);
foreach (['t_k_sicrama', 't_k_rg'] as $k) {
    $y->oneriReddet((int) $r[$k]['gecmis_id'], 0);
}
$eq('og karantina: geçmiş süzgeci yeni durumları tanır', [in_array('karantina', Yonetici::DURUMLAR, true), in_array('eksik', Yonetici::DURUMLAR, true),
    $y->gecmis(1, ['durum' => 'karantina'])['toplam'] >= 3], [true, true, true]);

// Dönemli tek değer: mutlak aralık dışı → karantina; sıçrama → onay; Y5 önceki yıl → onay (C)
$tecil = static fn (string $kod, string $v, string $vf) => $sahteKaynak($kod, ['vergi_tecil_faizi'], static fn () => Sonuc::veriler([Sonuc::deger('vergi_tecil_faizi', $v, $vf)]));
$y = (new Yonetici(null, [$tecil('t_t_aralik', '150', '2027-01-01'), $tecil('t_t_sicrama', '60', '2027-01-01'), $tecil('t_t_y5', '30', '2025-12-15')], null, '2026-12-05'))
    ->golgeKullan($golge());
$a = $y->sorgula('t_t_aralik', true, 'panel', 0);
$b = $y->sorgula('t_t_sicrama', true, 'panel', 0);
$c = $y->sorgula('t_t_y5', true, 'panel', 0);
$eq('og karantina dönemli: %150 → karantina D; 29→60 → onay D; önceki yıl (2025) → onay C; hiçbiri yazılmaz',
    [$a['durum'], $a['karantina']['kategori'] ?? null, $b['durum'], $b['onay_bekliyor'], $b['degisiklikler'][0]['guvenli'], $c['onay_bekliyor'],
        str_contains($c['degisiklikler'][0]['neden'], 'Önceki yıla ait'), (int) $db->value("SELECT COUNT(*) FROM param_values WHERE skey = 'vergi_tecil_faizi' AND valid_from IN ('2027-01-01', '2025-12-15')")],
    ['karantina', 'D', 'guncelleme_var', true, false, true, true, 0]);
$y->oneriReddet((int) $b['gecmis_id'], 0);
$y->oneriReddet((int) $c['gecmis_id'], 0);
$dg = (new Dogrulayici($depo, '2026-12-05'))->dogrula($tecil('t_t_y5b', '30', '2025-12-15'), [Sonuc::deger('vergi_tecil_faizi', '30', '2025-12-15')])[0][0] ?? [];
$eq('og karantina dönemli: Dogrulayici kategori alanı (Y5 → C)', [$dg['kategori'] ?? null, $dg['karantina'] ?? null], ['C', false]);

// Cron + profili olmayan parametre: güvenli ve yapılandırılmış olsa da otomatik uygulanmaz (onaya)
$aktifEski = Settings::get('otomatik_guncelleme_aktif', '0');
Settings::set('otomatik_guncelleme_aktif', '1');
$kdvEski = Tax::get('kdv_genel');
$yk = (new Yonetici(null, [$sahteKaynak('t_k_profilsiz', ['kdv_genel'], static fn () => Sonuc::veriler([Sonuc::deger('kdv_genel', '21', '2027-01-01', '', true, [1, 30])]))]))
    ->golgeKullan($golge());
$yk->kaynakAyarla('t_k_profilsiz', true, true);
$cr = $yk->cron(true);
$s0 = $cr['sonuclar'][0] ?? [];
$eq('og politika: cron + profili olmayan parametre → otomatik uygulanmaz, onaya; gölge koşusu yok',
    [$s0['durum'] ?? null, $s0['uygulandi'] ?? null, $s0['onay_bekliyor'] ?? null, str_contains($s0['degisiklikler'][0]['neden'] ?? '', 'profili'), $cr['golge'],
        Tax::getAt('kdv_genel', new DateTimeImmutable('2027-01-02')) === $kdvEski],
    ['guncelleme_var', false, true, true, [], true]);
$yk->oneriReddet((int) $s0['gecmis_id'], 0);
// Cron + profilli + kaynak otomatik_uygula kapalı → gölge yok, öneri
$yk = (new Yonetici(null, [$kiraKaynak('t_k_oto_kapali', [30.95, '2026-12-03'])]))->golgeKullan($golge());
$yk->kaynakAyarla('t_k_oto_kapali', true, false);
$cr = $yk->cron(true);
$eq('og politika: cron + kaynakta otomatik kapalı → öneri, gölge koşusu yok, canlı aynı',
    [$cr['sonuclar'][0]['onay_bekliyor'] ?? null, $cr['sonuclar'][0]['uygulandi'] ?? null, $cr['golge'], $kiraOku() === $kira], [true, false, [], true]);
$yk->oneriReddet((int) $cr['sonuclar'][0]['gecmis_id'], 0);
Settings::set('otomatik_guncelleme_aktif', $aktifEski);

// 'eksik' (yeni dönem yayımlandı ama okunamadı) hiçbir yerde "güncel"e dönüşmez; geçmişte ve kaynak durumunda eksik kalır
$ye = new Yonetici(null, [$sahteKaynak('t_k_eksik', ['kira_artis_tablosu'], static fn () => Sonuc::eksik('Kasım 2026 yayımlandı, okunamadı.'))]);
$re = $ye->sorgula('t_k_eksik', true, 'panel', 0);
$eq('og eksik: eksik durumu korunur (güncel değil), not düşer, hiçbir şey yazılmaz',
    [$re['durum'], $re['uygulandi'], $ye->kaynakAyar('t_k_eksik')['son_durum'], $db->value('SELECT durum FROM guncelleme_gecmis WHERE id = ?', [$re['gecmis_id']]),
        in_array('eksik', array_column(Notlar::bellek(), 'tur'), true), in_array(Sonuc::EKSIK, Sonuc::BASARISIZ, true), $kiraOku() === $kira],
    ['eksik', false, 'eksik', 'eksik', true, true, true]);

// Eskimiş öneri: bekleyen (türetilmiş/metin) öneri, sonradan uygulanan kesin değeri EZMEZ
$yo = (new Yonetici(null, [$kiraKaynak('t_k_turetilmis', [30.90, '2026-12-03'], false), $kiraKaynak('t_k_kesin', [30.95, '2026-12-03'])]))->golgeKullan($golge());
$oneri = $yo->sorgula('t_k_turetilmis', true, 'panel', 0);
$kesin = $yo->sorgula('t_k_kesin', true, 'panel', 0);
$eq('og eskimiş: aynı satıra kesin değer uygulanınca bekleyen öneri kendiliğinden kapanır; onaylanamaz, değer ezilmez',
    [$oneri['onay_bekliyor'], $kesin['uygulandi'], $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$oneri['gecmis_id']]),
        str_contains((string) $db->value('SELECT mesaj FROM guncelleme_gecmis WHERE id = ?', [$oneri['gecmis_id']]), 'Eskimiş'),
        (static function () use ($yo, $oneri): int {
            try {
                $yo->oneriOnayla((int) $oneri['gecmis_id'], 0);
                return 0;
            } catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
                return $e->getCode();
            }
        })(), json_decode($kiraOku(), true)['2026-11'][0] ?? null],
    [true, true, 'reddedildi', true, 409, 30.95]);
$yo->geriAl((int) $kesin['gecmis_id'], 0);
// Onay anında eskimiş denetimi: öneri bekliyorken değer başka yoldan (panelden elle) değişti → onay ezmez, öneri kapanır
$oneri = $yo->sorgula('t_k_turetilmis', true, 'panel', 0);
$elle = App\Core\Guncelleme\Tablo::uygula($kira, ['2026-11' => [30.99, '2026-12-03']]);
$db->update('settings', ['svalue' => $elle], "skey = 'kira_artis_tablosu'", []);
Depo::onbellekTemizle();
$kodO = 0;
try {
    $yo->oneriOnayla((int) $oneri['gecmis_id'], 0);
} catch (App\Core\Guncelleme\GuncellemeHatasi $e) {
    $kodO = $e->getCode();
}
$eq('og eskimiş: onay anında değer değişmişse 409, öneri kapanır, elle girilen değer korunur',
    [$kodO, $db->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$oneri['gecmis_id']]), $kiraOku() === $elle], [409, 'reddedildi', true]);
$db->update('settings', ['svalue' => $kira], "skey = 'kira_artis_tablosu'", []);
Depo::onbellekTemizle();

$db->query("DELETE FROM guncelleme_kaynak WHERE kod LIKE 't\\_k\\_%' OR kod LIKE 't\\_t\\_%'");
Notlar::bellekSifirla();
