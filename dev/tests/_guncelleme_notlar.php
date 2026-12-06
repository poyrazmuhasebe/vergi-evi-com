<?php
declare(strict_types=1);

/**
 * OG v2 İP-3 güncelleme notları (dev/test-araclar.php yükler; $eq kullanılır, AĞ YOK):
 *  - migration 0081 (guncelleme_not, guncelleme_kaynak.ardisik_hata/son_basari), Notlar → NotDeposu varsayılan hedef
 *  - yineleme önleme, başlık/dosya enjeksiyonu (satır sonu, ANSI, HTML), gölge kipinde yazım yok, not dosyası test klasöründe
 *  - rozet (açık uyarı + alarm), okundu (tek / seçilen / süzgeç), sistem kapatması, bakım temizliği (180 gün, yalnız okunmuş bilgi)
 *  - Yonetici: panel hatası bilgi, cron hatası uyarı; art arda 3 koşu → tek ALARM, düzelince "düzeldi" + alarm kapanır; gece özeti günde tek;
 *    onay bekleyen öneri notu → ret/onayda kapanır; örtük commit alarmı (golge_alarm) ALARM önemiyle
 */

use App\Core\Cache;
use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\GeceNotlari;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\NotDeposu;
use App\Core\Guncelleme\Notlar;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Yonetici;
use App\Core\Settings;

$gnDb = Database::instance();
if (!Yonetici::tablolarHazir() || !NotDeposu::tabloHazir()) {
    $eq('og notlar: guncelleme_not tablosu yok (0081 uygulanmamış)', false, true);
    return;
}
Notlar::varsayilanHedef();
$gnDb->query('DELETE FROM guncelleme_not');
$gnSay = static fn (string $w = '1=1', array $p = []): int => (int) $gnDb->value('SELECT COUNT(*) FROM guncelleme_not WHERE ' . $w, $p);
$gnSutun = static fn (string $s): bool => (bool) $gnDb->value('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['guncelleme_kaynak', $s]);
$eq('og notlar: 0081 şeması (tablo, UNIQUE ozet, kaynak sayaç sütunları); migration ikinci kez sorunsuz', [
    $gnDb->driver() !== 'mysql' || $gnSutun('ardisik_hata'), $gnDb->driver() !== 'mysql' || $gnSutun('son_basari'),
    (static function () use ($gnDb): bool {
        (require ROOT_PATH . '/database/migrations/0081_og_notlar.php')['up']($gnDb);
        return true;
    })(),
], [true, true, true]);

// ---------------------------------------------------------------- 1) Yazım, yineleme, enjeksiyon, dosya
$gnDosya = NotDeposu::dosyaYolu();
@unlink($gnDosya);
Notlar::bellekSifirla();
Notlar::ekle(Notlar::UYARI, 'karantina', "Test <script>x</script>\r\n[2026-12-05] ALARM sahte \x1b[31m", ['mesaj' => '"><img src=x onerror=1>', 'karantina' => ['kategori' => 'D', 'nedenler' => ['<b>n</b>']]], 't_n_a', 901);
Notlar::ekle(Notlar::UYARI, 'karantina', "Test <script>x</script>\r\n[2026-12-05] ALARM sahte \x1b[31m", ['mesaj' => 'ikinci'], 't_n_a', 901);
$gnR = $gnDb->fetch("SELECT * FROM guncelleme_not WHERE kod = 't_n_a'");
$gnSatirlar = is_file($gnDosya) ? file($gnDosya, FILE_IGNORE_NEW_LINES) : [];
$eq('og notlar: tabloya yazılır, aynı not aynı gün yinelenmez, başlık tek satır / ANSI yok, dış metin yalnız ayrıntıda', [
    $gnSay("kod = 't_n_a'"), (string) ($gnR['onem'] ?? ''), (string) ($gnR['durum'] ?? ''), (int) ($gnR['gecmis_id'] ?? 0),
    str_contains((string) ($gnR['baslik'] ?? ''), "\n"), str_contains((string) ($gnR['baslik'] ?? ''), "\x1b"),
    json_decode((string) ($gnR['ayrinti'] ?? ''), true)['mesaj'] ?? null, count(Notlar::bellek()),
], [1, 'uyari', 'acik', 901, false, false, '"><img src=x onerror=1>', 2]);
$eq('og notlar: not dosyası test klasöründe, tek satır "[zaman] UYARI kod: başlık", sahte satır enjekte edilemez', [
    str_contains($gnDosya, '/cache/test'), count($gnSatirlar), (bool) preg_match('/^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\] UYARI t_n_a: Test <script>/', $gnSatirlar[0] ?? ''),
    count(array_filter($gnSatirlar, static fn ($s) => str_starts_with($s, '[2026-12-05] ALARM'))), str_contains(implode("\n", $gnSatirlar), "\x1b"),
], [true, 1, true, 0, false]);
Cache::golgeKipi(true);
try {
    Notlar::ekle(Notlar::ALARM, 'golge_alarm', 'Gölgede yazılmamalı', [], 't_n_golge');
} finally {
    Cache::golgeKipi(false);
}
$gnBellek = Notlar::bellek();
$eq('og notlar: gölge kipinde tabloya ve dosyaya yazılmaz (bellekte kalır)', [$gnSay("kod = 't_n_golge'"), count(is_file($gnDosya) ? file($gnDosya) : []),
    end($gnBellek)['tur'] ?? null], [0, 1, 'golge_alarm']);
Notlar::hedef(null);
Notlar::ekle(Notlar::UYARI, 'hata', 'Hedefsiz', [], 't_n_hedefsiz');
Notlar::varsayilanHedef();
$eq('og notlar: Notlar::hedef(null) kalıcı yazımı kapatır; varsayilanHedef geri açar', $gnSay("kod = 't_n_hedefsiz'"), 0);

// ---------------------------------------------------------------- 2) Rozet, okundu, kapatma, temizlik
$gnDb->query('DELETE FROM guncelleme_not');
NotDeposu::rozetSifirla();
foreach ([['alarm', 'ardisik_hata', 't_n_b'], ['uyari', 'karantina', 't_n_b'], ['uyari', 'onay_bekliyor', 't_n_c'], ['bilgi', 'uygulandi', 't_n_c'], ['bilgi', 'ozet', null]] as $i => [$o, $t, $k]) {
    Notlar::ekle($o, $t, 'Rozet notu ' . $i, [], $k, 950 + $i);
}
$gnRozet = NotDeposu::rozet();
$eq('og notlar: rozet yalnız açık uyarı + alarm (bilgi sayılmaz)', $gnRozet, ['uyari' => 2, 'alarm' => 1, 'toplam' => 3]);
$gnDepo = new NotDeposu();
$gnListe = $gnDepo->liste(['onem' => 'uyari']);
$eq('og notlar: liste süzgeci (önem, kaynak, okunmamış) ve sayfalama', [$gnListe['toplam'], $gnDepo->liste(['kod' => 't_n_c'])['toplam'],
    $gnDepo->liste(['okunmamis' => '1'])['toplam'], $gnDepo->liste([], 1, 2)['sayfa_sayisi'], $gnDepo->liste(['kod' => "x' OR 1=1 --"])['toplam']], [2, 2, 5, 3, 5]);
$gnIlk = (int) $gnDb->value("SELECT id FROM guncelleme_not WHERE tur = 'karantina'");
$eq('og notlar: tek okundu → okuyan ve zaman yazılır; ikinci kez 0', [$gnDepo->okundu([$gnIlk], 77), $gnDepo->okundu([$gnIlk], 77),
    (int) $gnDb->value('SELECT okuyan_id FROM guncelleme_not WHERE id = ?', [$gnIlk]), $gnDb->value('SELECT okunma FROM guncelleme_not WHERE id = ?', [$gnIlk]) !== null,
    NotDeposu::rozet()['toplam']], [1, 0, 77, true, 2]);
$eq('og notlar: sistem kapatması (geçmiş kaydı + tür) rozeti düşürür, okuyan yok', [NotDeposu::kapat(952, ['onay_bekliyor']), NotDeposu::kapat(952, ['onay_bekliyor']),
    (string) $gnDb->value('SELECT durum FROM guncelleme_not WHERE gecmis_id = 952'), $gnDb->value('SELECT okuyan_id FROM guncelleme_not WHERE gecmis_id = 952'), NotDeposu::rozet()['toplam']],
    [1, 0, 'kapatildi', null, 1]);
$eq('og notlar: süzgece uyan tümü okundu (yalnız süzgeçteki), boş seçim hiçbir şey yapmaz', [$gnDepo->okundu([], 5, ['onem' => 'bilgi']), $gnDepo->okundu([], 5),
    NotDeposu::rozet()['toplam'], $gnSay("durum = 'acik'")], [2, 0, 1, 1]);
// Temizlik: 181 gün önceki okunmuş bilgi silinir; okunmuş uyarı, okunmamış bilgi ve yeni okunmuş bilgi kalır
$gnEski = date('Y-m-d H:i:s', strtotime('-181 days'));
foreach ([['bilgi', 'okundu', 'e1'], ['uyari', 'okundu', 'e2'], ['bilgi', 'acik', 'e3'], ['alarm', 'kapatildi', 'e4'], ['bilgi', 'kapatildi', 'e5']] as [$o, $d, $oz]) {
    $gnDb->insert('guncelleme_not', ['zaman' => $gnEski, 'onem' => $o, 'tur' => 'test', 'kod' => 't_n_eski', 'baslik' => $oz, 'ozet' => hash('sha256', 'gn-eski-' . $oz), 'durum' => $d]);
}
$eq('og notlar: bakım 180 gün — yalnız okunmuş/kapatılmış BİLGİ silinir (uyarı/alarm kalıcı)', [NotDeposu::temizle(), $gnDb->fetchAll("SELECT baslik FROM guncelleme_not WHERE kod = 't_n_eski' ORDER BY baslik")],
    [2, [['baslik' => 'e2'], ['baslik' => 'e3'], ['baslik' => 'e4']]]);
$eq('og notlar: bakim.php not temizliğini çağırır', str_contains((string) file_get_contents(ROOT_PATH . '/app/cli/bakim.php'), 'NotDeposu::temizle('), true);

// ---------------------------------------------------------------- 3) Yonetici olayları (sahte kaynak, ağ yok)
$gnDb->query('DELETE FROM guncelleme_not');
$gnDurum = ['t_n_k' => 'hata'];
$gnKaynak = static function (string $kod, array $param, callable $s, bool $oto = true): Kaynak {
    return new class ($kod, $param, $s, $oto) implements Kaynak {
        public function __construct(private string $k, private array $p, private $s, private bool $o)
        {
        }
        public function kod(): string { return $this->k; }
        public function ad(): string { return 'Not ' . $this->k; }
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
$gnK = $gnKaynak('t_n_k', [], static function () use (&$gnDurum): Sonuc {
    return match ($gnDurum['t_n_k']) {
        'hata' => Sonuc::hata('Bağlantı zaman aşımı.'),
        'eksik' => Sonuc::eksik('Kasım yayımlandı ama alınamadı.'),
        default => Sonuc::veriler([]),
    };
});
$gnY = new Yonetici(null, [$gnK]);
$gnP = $gnY->sorgula('t_n_k', false, 'panel', 0);
$eq('og notlar: panel elle sorgusunda kaynak hatası BİLGİ (rozeti şişirmez); sayaç artmaz', [$gnP['durum'], (string) $gnDb->value("SELECT onem FROM guncelleme_not WHERE kod = 't_n_k' AND tur = 'hata'"),
    (int) $gnDb->value("SELECT ardisik_hata FROM guncelleme_kaynak WHERE kod = 't_n_k'")], ['hata', 'bilgi', 0]);
$gnAktif = Settings::get('otomatik_guncelleme_aktif', '0');
Settings::set('otomatik_guncelleme_aktif', '1');
try {
    $gnKos = static fn (string $gun) => $gnY->cron(true, null, new DateTimeImmutable($gun . ' 03:05', new DateTimeZone('Europe/Istanbul')));
    $gnKos('2026-12-01');
    $gnDurum['t_n_k'] = 'eksik';
    $gnKos('2026-12-02');
    $eq('og notlar: cron hatası UYARI; 2 koşuda alarm yok, sayaç 2', [(int) $gnDb->value("SELECT ardisik_hata FROM guncelleme_kaynak WHERE kod = 't_n_k'"),
        $gnSay("kod = 't_n_k' AND tur = 'ardisik_hata'"), $gnSay("kod = 't_n_k' AND onem = 'uyari' AND tur IN ('hata', 'eksik')")], [2, 0, 2]);
    $gnDurum['t_n_k'] = 'hata';
    $gnKos('2026-12-03');
    $gnKos('2026-12-04');
    $eq('og notlar: art arda 3 koşu → TEK alarm (4. koşu yeni alarm üretmez)', [(int) $gnDb->value("SELECT ardisik_hata FROM guncelleme_kaynak WHERE kod = 't_n_k'"),
        $gnSay("kod = 't_n_k' AND tur = 'ardisik_hata' AND onem = 'alarm' AND durum = 'acik'"), (string) $gnDb->value("SELECT kosu FROM guncelleme_not WHERE tur = 'ardisik_hata' AND kod = 't_n_k'"),
        NotDeposu::rozet()['alarm'] >= 1], [4, 1, '2026-12-03', true]);
    $gnDurum['t_n_k'] = 'ok';
    $gnKos('2026-12-05');
    $eq('og notlar: kaynak düzelince sayaç 0 + son_basari, "düzeldi" bilgi notu, alarm sistemce kapanır', [(int) $gnDb->value("SELECT ardisik_hata FROM guncelleme_kaynak WHERE kod = 't_n_k'"),
        $gnDb->value("SELECT son_basari FROM guncelleme_kaynak WHERE kod = 't_n_k'") !== null, $gnSay("kod = 't_n_k' AND tur = 'duzeldi' AND onem = 'bilgi'"),
        (string) $gnDb->value("SELECT durum FROM guncelleme_not WHERE kod = 't_n_k' AND tur = 'ardisik_hata'")], [0, true, 1, 'kapatildi']);
    $gnKos('2026-12-05');
    $gnOzet = $gnDb->fetchAll("SELECT kosu, baslik, ayrinti FROM guncelleme_not WHERE tur = 'ozet' ORDER BY kosu");
    $eq('og notlar: her koşuda gece özeti — günde TEK satır (aynı gün yeniden koşu günceller), bilgi önemi, sayılar ayrıntıda', [count($gnOzet),
        array_column($gnOzet, 'kosu'), str_starts_with((string) ($gnOzet[0]['baslik'] ?? ''), 'Gece özeti 01.12.2026: 1 kaynak;'),
        str_contains((string) ($gnOzet[0]['baslik'] ?? ''), '1 hata'), str_contains((string) ($gnOzet[2]['baslik'] ?? ''), 'Ardışık hata alarmı: 1'),
        json_decode((string) ($gnOzet[4]['ayrinti'] ?? ''), true)['sayilar']['guncel'] ?? null, $gnSay("tur = 'ozet' AND onem <> 'bilgi'")],
        [5, ['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05'], true, true, true, 1, 0]);
    $gnTek = $gnY->cron(true, 't_n_k', new DateTimeImmutable('2026-12-06 03:05', new DateTimeZone('Europe/Istanbul')));
    $eq('og notlar: --kaynak= tek kaynak koşusu özet/sayaç üretmez', [$gnTek['calisti'], $gnSay("tur = 'ozet' AND kosu = '2026-12-06'")], [true, 0]);
    $eq('og notlar: not dosyasında özet ve alarm satırı', [str_contains((string) @file_get_contents($gnDosya), 'BILGI -: Gece özeti 05.12.2026'),
        str_contains((string) @file_get_contents($gnDosya), 'ALARM t_n_k: Not t_n_k: art arda 3 koşudur')], [true, true]);
} finally {
    Settings::set('otomatik_guncelleme_aktif', $gnAktif);
}

// Onay bekleyen öneri notu → ret/onayla kapanır (RG kaynağı: yapılandırılmamış, değer onaya düşer; gölge gerekmez)
$gnKiraOku = static fn (): string => (string) $gnDb->value("SELECT svalue FROM settings WHERE skey = 'kira_artis_tablosu'");
$gnKira = $gnKiraOku();
$gnRg = $gnKaynak('t_n_rg', ['kira_artis_tablosu'], static fn () => Sonuc::veriler([Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', [30.95, '2026-12-03'])]), false);
$gnY2 = new Yonetici(null, [$gnRg]);
$gnO = $gnY2->sorgula('t_n_rg', true, 'panel', 0);
$gnOid = (int) ($gnO['gecmis_id'] ?? 0);
$eq('og notlar: onaya düşen öneri → UYARI notu (geçmiş kaydına bağlı)', [$gnO['onay_bekliyor'], (string) $gnDb->value("SELECT onem FROM guncelleme_not WHERE tur = 'onay_bekliyor' AND gecmis_id = ?", [$gnOid]),
    (string) $gnDb->value("SELECT durum FROM guncelleme_not WHERE tur = 'onay_bekliyor' AND gecmis_id = ?", [$gnOid])], [true, 'uyari', 'acik']);
if ($gnO['onay_bekliyor']) {
    $gnY2->oneriReddet($gnOid, 0);
    $eq('og notlar: öneri reddedilince notu kapanır, değer değişmez', [(string) $gnDb->value("SELECT durum FROM guncelleme_not WHERE tur = 'onay_bekliyor' AND gecmis_id = ?", [$gnOid]),
        $gnKiraOku() === $gnKira], ['kapatildi', true]);
}

// Örtük commit / geri okuma alarmı: Yonetici karantina F + alarm → golge_alarm (ALARM) — sahte gölge sonucuyla
$gnSecili = array_values(array_filter(App\Core\Tools::active(), static fn (array $t): bool => ($t['module'] ?? '') === 'kiraartis'));
$gnGolgeAlarm = new App\Core\Guncelleme\Golge(new Depo(), null, new App\Core\Guncelleme\Duman([static function () use ($gnDb): array {
    $gnDb->pdo()->commit(); // örtük commit benzetimi (dalga 1 _guncelleme_golge kalıbı)
    return [];
}], $gnSecili));
$gnOto = $gnKaynak('t_n_oto', ['kira_artis_tablosu'], static fn () => Sonuc::veriler([Sonuc::tabloSatiri('kira_artis_tablosu', '2026-11', [30.95, '2026-12-03'])]), true);
$gnA = (new Yonetici(null, [$gnOto]))->golgeKullan($gnGolgeAlarm)->sorgula('t_n_oto', true, 'panel', 0);
$gnAn = $gnDb->fetch("SELECT onem, baslik, ayrinti FROM guncelleme_not WHERE kod = 't_n_oto' AND tur = 'golge_alarm'");
$eq('og notlar: örtük commit (M5) → karantina + ALARM notu "elle denetleyin", gölge kanıtı ayrıntıda, değer aynı', [$gnA['durum'], !empty($gnA['karantina']['alarm']),
    (string) ($gnAn['onem'] ?? ''), str_starts_with((string) ($gnAn['baslik'] ?? ''), 'ALARM: '), is_array(json_decode((string) ($gnAn['ayrinti'] ?? ''), true)['golge'] ?? null),
    $gnKiraOku() === $gnKira], ['karantina', true, 'alarm', true, true, true]);
$eq('og notlar: GeceNotlari eşiği 3', GeceNotlari::ESIK, 3);
$gnDb->query("DELETE FROM guncelleme_not WHERE kod LIKE 't\\_n\\_%' OR tur = 'ozet'");
$gnDb->query("DELETE FROM guncelleme_kaynak WHERE kod LIKE 't\\_n\\_%'");
NotDeposu::rozetSifirla();
@unlink($gnDosya);
