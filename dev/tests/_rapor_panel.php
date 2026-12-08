<?php
declare(strict_types=1);

/**
 * Anonim PDF rapor — panel ve düzen (D3): App\Core\Rapor\RaporPdf (fikstür diziyle saf düzen: başlık,
 * dönem, anonim ibaresi + kısa yuvarlama notu, KPI, seri, bölümler, yöntem; boş dönem tek sayfa; genel raporda 'gizlilik' maddeleri bir
 * kez; "yönetici (iç)" yok) ve
 * App\Controllers\Admin\RaporController (her istek ayrı PHP sürecinde index.php ile — _arama_kayitlari_panel.php kalıbı): üç uç × her
 * dönem türü 200 + %PDF- + başlıklar/dosya adı, yetki (rol × uç), hatalı dönem → panele dönüş + Türkçe uyarı, hız sınırı (429),
 * işlem kaydı, boş dönem, dönem kuralları (bitişi bugün olan özel aralık, 7 günden kısa aralık, ayın 1–7'sinde "bu ay" → ret),
 * kuyruk aktarımı ve veri tamlığı (aktarım kilidi başkasındayken dünün kuyruğu / özetlenmemiş gün → "özetleniyor" uyarısı, PDF yok;
 * kilit boşalınca aktarılıp özetlenir), PDF metninde yönetim yolu / IP / kişisel veri / sunucu yolu yok ve sayımlar 5'in katı ya da '<5',
 * panel formu (izne göre genel rapor düğmesi, JS'siz tarih alanları, en büyük tarih dün, "bu ay" devre dışı/açıklamalı, CSP). CLI'da headers_list() boş olduğundan alt süreç
 * App\Core ve App\Controllers\Admin ad alanlarına header() sarmalayıcısı tanımlar (gönderilen başlıklar kaydedilir, sonra asıl
 * header() çağrılır). dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Controllers\Admin\RaporController;
use App\Core\Arama\Gunluk;
use App\Core\Config;
use App\Core\Database;
use App\Core\Health;
use App\Core\Rapor\Donem;
use App\Core\Rapor\Gizlilik;
use App\Core\Rapor\RaporPdf;
use App\Core\Yetki;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\Kayit;

$rpTz = new DateTimeZone('Europe/Istanbul');
$rpAn = new DateTimeImmutable('2026-12-06 14:30:00', $rpTz);
$rpArac = static fn (string $a): bool => trim((string) shell_exec('command -v ' . escapeshellarg($a) . ' 2>/dev/null')) !== '';
$rpPoppler = $rpArac('pdftotext') && $rpArac('pdfinfo');
if (!$rpPoppler) {
    echo "BİLGİ: pdftotext/pdfinfo yok — PDF metin denetimleri atlandı (yapısal denetimler koşar).\n";
}
/** PDF baytları → [metin (pdftotext -layout değil, okuma sırası), sayfa sayısı]; araç yoksa ['', 0]. */
$rpMetin = static function (string $pdf) use ($rpPoppler): array {
    if (!$rpPoppler) {
        return ['', 0];
    }
    $f = tempnam(sys_get_temp_dir(), 'rp') . '.pdf';
    file_put_contents($f, $pdf);
    $metin = (string) shell_exec('pdftotext -enc UTF-8 ' . escapeshellarg($f) . ' - 2>&1');
    $bilgi = (string) shell_exec('pdfinfo ' . escapeshellarg($f) . ' 2>&1');
    @unlink($f);
    return [$metin, preg_match('/^Pages:\s+(\d+)/m', $bilgi, $m) ? (int) $m[1] : -1];
};

// ---------------------------------------------------------------- 1) Saf düzen (fikstür; veritabanı yok)
$rpD = Donem::coz(['donem' => 'gecenay'], $rpAn); // 1–30 Kasım 2026
$rpGunluk = [];
foreach ($rpD->gunler() as $i => $g) {
    $rpGunluk[] = [$g, Donem::kisaTarih($g), $i % 7 === 3 ? '<5' : ($i < 2 ? null : 5 * (2 + $i)), $i % 7 === 3 ? '<5' : ($i < 2 ? null : 10 * (3 + $i))];
}
$rpSut = static fn (array $b): array => array_map(static fn (int $i, string $s): array => ['baslik' => $s, 'hiza' => $i === 0 ? 'sol' : 'sag'], array_keys($b), $b);
$rpZ = [
    'tur' => 'ziyaretci', 'baslik' => 'Ziyaretçi raporu', 'donem' => $rpD->dizi(), 'olusturma' => '06.12.2026 14:30', 'kaynak' => 'ozet', 'veriVar' => true,
    'ozet' => ['ayriTutulan' => ['bot' => 1200, 'supheli' => 15]],
    'kutular' => [
        ['etiket' => 'Ziyaret', 'deger' => '1.235', 'alt' => '30 dk hareketsizlikle biter'], ['etiket' => 'Günlük tekil ziyaretçi toplamı', 'deger' => '985', 'alt' => ''],
        ['etiket' => 'Sayfa görüntüleme', 'deger' => '3.455', 'alt' => ''], ['etiket' => 'Ziyaret başına sayfa', 'deger' => '2,8', 'alt' => ''],
        ['etiket' => 'Ortalama ziyaret süresi', 'deger' => '1 dk 10 sn', 'alt' => ''], ['etiket' => 'Tek sayfalık ziyaret oranı', 'deger' => '%55,6', 'alt' => 'hemen çıkma'],
        ['etiket' => 'Ayrı tutulan trafik', 'deger' => '%81,3', 'alt' => ''],
    ],
    'gunluk' => ['baslik' => 'Günlük ziyaret ve sayfa görüntüleme', 'sutunlar' => $rpSut(['Gün', 'Etiket', 'Ziyaret', 'Görüntüleme']), 'satirlar' => $rpGunluk,
        'not' => 'Ziyaretçi kaydı 3 Kasım 2026 tarihinde başladı; öncesi için veri yok (grafikte boş).'],
    'bolumler' => [
        'kanallar' => ['baslik' => 'Kanallar', 'sutunlar' => $rpSut(['Kanal', 'Ziyaret', 'Görüntüleme', 'Yüzde']),
            'satirlar' => [['Doğrudan', 700, 1500, 56.7], ['Arama motoru', 400, 1400, 32.4], ['Diğer', '<5', '<5', null]], 'not' => 'Kanal notu.'],
        'giris' => ['baslik' => 'En çok giriş yapılan sayfalar', 'sutunlar' => $rpSut(['Sayfa', 'Ziyaret', 'Yüzde', 'Hemen çıkma']),
            'satirlar' => array_map(static fn (int $i): array => ['Örnek sayfa ' . $i . ' — çok uzun bir sayfa adı ki kaydırma denensin, ğüşıöç ĞÜŞİÖÇ ₺', 5 * (20 - $i), 5.0 + $i, 40.5], range(1, 15)), 'not' => null],
        'ulke' => ['baslik' => 'Ülke', 'sutunlar' => $rpSut(['Ülke', 'Ziyaretçi', 'Görüntüleme', 'Yüzde']), 'satirlar' => [], 'not' => 'Bu dönemde kayıt yok.'],
    ],
    'gizlilik' => Gizlilik::notlar($rpD),
    'yontem' => ['Yalnız insan trafiği (fikstür).', 'Kaynak: günlük özetler (fikstür).'],
];
$rpA = [
    'tur' => 'arama', 'baslik' => 'Site araması raporu', 'donem' => $rpD->dizi(), 'olusturma' => '06.12.2026 14:30', 'kaynak' => 'ozet', 'veriVar' => true,
    'ozet' => ['sayfaArama' => 30, 'oneriSonucsuz' => '<5', 'farkliSorgu' => 10, 'suzgectenDusen' => '<5'],
    'kutular' => [['etiket' => 'Toplam arama', 'deger' => '35', 'alt' => ''], ['etiket' => 'Sonuçsuz arama oranı', 'deger' => '%76,5', 'alt' => '']],
    'gunluk' => ['baslik' => 'Günlük arama sayısı', 'sutunlar' => $rpSut(['Gün', 'Etiket', 'Arama', 'Sonuçsuz']),
        'satirlar' => array_map(static fn (array $r): array => [$r[0], $r[1], $r[2] === null ? 0 : ($r[2] === '<5' ? '<5' : 5), 0], $rpGunluk), 'not' => null],
    'bolumler' => [
        'populer' => ['baslik' => 'En çok aranan sorgular', 'sutunlar' => $rpSut(['Sorgu', 'Arama', 'Yüzde', 'Sonuç']),
            'satirlar' => [['kdv hesaplama', 10, 28.6, 'Var'], ['damga vergisi oranı', 5, 14.3, 'Yok'], ['ebys', '<5', null, 'Yok']], 'not' => 'Eşik notu.'],
        'yuzey' => ['baslik' => 'Aramanın yapıldığı yer', 'sutunlar' => $rpSut(['Yer', 'Arama', 'Yüzde']), 'satirlar' => [['Arama sayfası', 30, 81.1]], 'not' => null],
    ],
    'gizlilik' => Gizlilik::notlar($rpD),
    'yontem' => ['Arama günlüğü anonimdir (fikstür).'],
];
$rpPdfZ = RaporPdf::olustur('ziyaretci', $rpD, $rpZ, null);
$rpPdfG = RaporPdf::olustur('genel', $rpD, $rpZ, $rpA);
$rpPdfBos = RaporPdf::olustur('genel', $rpD, ['veriVar' => false, 'gunluk' => ['not' => null], 'bolumler' => [], 'gizlilik' => Gizlilik::notlar($rpD), 'yontem' => []],
    ['veriVar' => false, 'gunluk' => ['not' => 'Arama kayıtları 90 gün saklanır; 7 Eylül 2026 öncesine ait kayıt yoktur.'], 'bolumler' => [], 'gizlilik' => Gizlilik::notlar($rpD), 'yontem' => []]);
$eq('rapor pdf düzen: %PDF- başlığı, %%EOF, belirlenimci (aynı girdi + aynı an → aynı bayt)', [str_starts_with($rpPdfZ, '%PDF-'), str_ends_with(rtrim($rpPdfZ), '%%EOF'),
    $rpPdfZ === RaporPdf::olustur('ziyaretci', $rpD, $rpZ, null), str_starts_with($rpPdfBos, '%PDF-')], [true, true, true, true]);
$eq('rapor pdf: hücre biçimi (int binlik, float yüzde, null —, <5 aynen) ve dosya adı', [RaporPdf::hucre(12345), RaporPdf::hucre(12.34), RaporPdf::hucre(null),
    RaporPdf::hucre('<5'), RaporPdf::hucre(0), RaporPdf::dosyaAdi('ziyaretci', $rpD), RaporPdf::dosyaAdi('arama', $rpD), RaporPdf::dosyaAdi('genel', $rpD)],
    ['12.345', '%12,3', '—', '<5', '0', 'vergievi-ziyaretci-raporu-2026-11-01_2026-11-30.pdf', 'vergievi-arama-raporu-2026-11-01_2026-11-30.pdf',
     'vergievi-genel-rapor-2026-11-01_2026-11-30.pdf']);
$eq('rapor pdf: bilinmeyen tür reddedilir', (static function () use ($rpD): string {
    try {
        RaporPdf::olustur('x', $rpD, null, null);
        return '';
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
})(), 'Bilinmeyen rapor türü.');
$eq('rapor pdf: ham baytlarda sunucu yolu / unvan yok; Info Title UTF-16 (Türkçe)', [str_contains($rpPdfG, ROOT_PATH), stripos($rpPdfG, 'SMMM') !== false,
    str_contains($rpPdfG, '/Title <FEFF'), str_contains($rpPdfG, '/Producer')], [false, false, true, true]);
if ($rpPoppler) {
    [$t, $s] = $rpMetin($rpPdfZ);
    $tek = preg_replace('/\s+/u', ' ', $t);   // pdftotext satır kaydırması: ibareler tek satırda aranır
    $eq('rapor pdf metin (ziyaretçi): başlık, dönem, oluşturma (İstanbul, tamamlanmış günler), anonim + kısa yuvarlama ibaresi, KPI, <5, kayıt notu, bölümler, yöntem, alt bilgi', [
        str_contains($t, 'Site Adı — Ziyaretçi raporu'), str_contains($t, 'Dönem: 1–30 Kasım 2026 · Geçen ay · 30 gün'), str_contains($t, 'Oluşturma: 6 Aralık 2026, 14:30 (Türkiye saati)'),
        str_contains($tek, 'Yalnız tamamlanmış günler; bugün dahil değildir.'), str_contains($t, 'Anonim rapor — kişisel veri içermez'),
        str_contains($tek, preg_replace('/\s+/u', ' ', RaporPdf::yuvarlamaKisa())), str_contains($t, '1.235'), str_contains($t, '%55,6'), str_contains($t, '<5'),
        str_contains($t, 'Ziyaretçi kaydı 3 Kasım 2026'), str_contains($t, 'Kanallar'), str_contains($t, 'Doğrudan'), str_contains($t, '%56,7'), str_contains($t, 'ĞÜŞİÖÇ'),
        str_contains($t, 'Ülke'), str_contains($t, 'Bu dönemde kayıt yok.'), str_contains($t, 'Yöntem ve gizlilik'), str_contains($t, 'Site Adı · alanadi.com · Ziyaretçi raporu'),
        (bool) preg_match('/Sayfa 1 \/ ' . $s . '/', $t), $s >= 2, str_contains($tek, 'bot 1.200 · şüpheli 15 — sayılara katılmadı'),
        str_contains($t, 'Bugünün verisi'), str_contains($t, 'rapor anına kadar'), str_contains($t, '(iç)'), str_contains($t, '5’ten küçük sayılar yer almaz'),
        substr_count($t, '• Dönem:'), substr_count($tek, '• Sayılar ' . Gizlilik::YUVARLAMA . '\'in katına yuvarlanmıştır'), str_contains($t, 'Dönem ve gizlilik (tüm bölümler için)')],
        array_merge(array_fill(0, 21, true), [false, false, false, false, 1, 1, false]));
    [$t, $s] = $rpMetin($rpPdfG);
    $tek = preg_replace('/\s+/u', ' ', $t);
    $gizlilikSayisi = static fn (string $tek): array => array_map(static fn (string $m): int => substr_count($tek, '• ' . mb_substr(preg_replace('/\s+/u', ' ', $m), 0, 40)),
        Gizlilik::notlar($rpD));
    $eq('rapor pdf metin (genel): iki parça, tek alt bilgi türü, ortak "gizlilik" maddelerinin HER BİRİ bir kez (ortak alt başlık), rapora özgü yöntem alt başlıkları', [
        str_contains($t, 'Site Adı — Genel rapor'), str_contains($t, '1. Ziyaretçiler'), str_contains($t, '2. Site araması'), str_contains($t, '3. Yöntem ve gizlilik'),
        $gizlilikSayisi($tek), str_contains($t, 'Dönem ve gizlilik (tüm bölümler için)'), str_contains($t, 'Ziyaretçi verisi'), str_contains($t, 'Site araması'),
        str_contains($t, 'Yalnız insan trafiği (fikstür).'), str_contains($t, 'Arama günlüğü anonimdir (fikstür).'),
        str_contains($t, 'kdv hesaplama'), str_contains($t, 'damga vergisi oranı'), substr_count($t, 'Genel rapor (ziyaretçi ve site araması) · 1–30 Kasım 2026') === $s,
        str_contains($t, 'Ziyaretçi raporu ·')], [true, true, true, true, array_fill(0, count(Gizlilik::notlar($rpD)), 1), true, true, true, true, true, true, true, true, false]);
    // 'gizlilik' anahtarı olmayan (eski biçim) dizi: ortak maddeler Gizlilik::notlar'dan, yine bir kez
    $eski = $rpZ;
    unset($eski['gizlilik']);
    $eskiA = $rpA;
    unset($eskiA['gizlilik']);
    [$t] = $rpMetin(RaporPdf::olustur('genel', $rpD, $eski, $eskiA));
    $eq('rapor pdf metin (genel, gizlilik anahtarı yok): ortak maddeler Gizlilik::notlar\'dan, her biri bir kez', $gizlilikSayisi(preg_replace('/\s+/u', ' ', $t)),
        array_fill(0, count(Gizlilik::notlar($rpD)), 1));
    [$t, $s] = $rpMetin($rpPdfBos);
    $eq('rapor pdf metin (boş dönem): tek sayfa "Bu dönemde veri yok", kapsam notu', [$s, str_contains($t, 'Bu dönemde veri yok.'), str_contains($t, 'Arama kayıtları 90 gün saklanır'),
        str_contains($t, 'Yöntem ve gizlilik'), str_contains(preg_replace('/\s+/u', ' ', $t), RaporPdf::yuvarlamaKisa(false))], [1, true, true, false, true]);
}

$eq('rapor yetki: yeni yollar doğru izne eşli (Yetki::YOLLAR değişmeden)', [Yetki::yolIzni('ziyaretciler/rapor-pdf'), Yetki::yolIzni('ziyaretciler/genel-rapor-pdf'),
    Yetki::yolIzni('arama-kayitlari/rapor-pdf'), Yetki::rolIzinli('seo', Yetki::yolIzni('arama-kayitlari/rapor-pdf')), Yetki::rolIzinli('seo', Yetki::yolIzni('ziyaretciler/genel-rapor-pdf')),
    Yetki::rolIzinli('icerik', Yetki::yolIzni('arama-kayitlari/rapor-pdf'))], ['ayar', 'ayar', 'seo', true, false, false]);

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

// ---------------------------------------------------------------- 2) Controller (alt süreç)
$db = Database::instance();
$rpRoot = dirname(__DIR__, 2);
$rpYon = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$rpAd = 'Raporcu Testyöneticisi';
$rpYeni = static fn (string $rol, string $ek) => $db->insert('admins', ['username' => 'test_rp_' . $ek . getmypid(), 'name' => $rpAd, 'email' => 'rapor-test@example.com',
    'password_hash' => password_hash('Rapor-Panel-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
// Hız sınırı yönetici başınadır: her grup ayrı yönetici (dakikada 10'u aşmasın)
$rpId = ['z' => $rpYeni('admin', 'z'), 'a' => $rpYeni('admin', 'a'), 'g' => $rpYeni('admin', 'g'), 'h' => $rpYeni('admin', 'h'), 'h2' => $rpYeni('admin', 'h2'),
    'k' => $rpYeni('admin', 'k'), 'n4' => $rpYeni('admin', 'n4'), 'rl' => $rpYeni('admin', 'rl'), 'seo' => $rpYeni('seo', 'seo'), 'icerik' => $rpYeni('icerik', 'ic')];
$rpKullanici = (string) $db->value('SELECT username FROM admins WHERE id = ?', [$rpId['z']]);
$rpScript = sys_get_temp_dir() . '/rp-istek-' . getmypid() . '.php';
$rpSar = 'function header(string $h, bool $r = true, int $c = 0): void { $GLOBALS["__rp_h"][] = $h; \header($h, $r, $c); }';
file_put_contents($rpScript, '<?php
namespace App\Core { ' . $rpSar . ' }
namespace App\Controllers\Admin { ' . $rpSar . ' }
namespace {
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "rp-testi";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "rp-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["flash"]) { $_SESSION["_flash"] = $o["flash"]; }
register_shutdown_function(static function (): void {
    echo "\n@@SON:" . json_encode(["kod" => http_response_code() ?: 200, "h" => $GLOBALS["__rp_h"] ?? [], "flash" => $_SESSION["_flash"] ?? []], JSON_UNESCAPED_UNICODE);
    session_destroy();
});
require ' . var_export($rpRoot . '/index.php', true) . ';
}
');
/** @return array{0: int, 1: string, 2: array<string, string>, 3: array} [kod, gövde, başlıklar (küçük harf ad => değer), oturum iletileri] */
$rpIstek = static function (string $u, string $kim = 'z', array $flash = []) use ($rpScript, $rpId, $rpYon): array {
    $j = $rpScript . '.' . $kim . '.json';
    file_put_contents($j, json_encode(['u' => $rpYon . $u, 'admin' => $rpId[$kim], 'flash' => $flash]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($rpScript) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $son = strrpos($out, "\n@@SON:");
    if ($son === false) {
        return [0, $out, [], []];
    }
    $s = json_decode(substr($out, $son + 7), true) ?: [];
    $h = [];
    foreach ((array) ($s['h'] ?? []) as $satir) {
        [$ad, $deger] = array_map('trim', explode(':', (string) $satir, 2) + [1 => '']);
        $h[strtolower($ad)] = $deger;
    }
    return [(int) ($s['kod'] ?? 0), substr($out, 0, $son), $h, (array) ($s['flash'] ?? [])];
};
$rpSorun = static fn (string $o): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $o);
$rpAudit = static fn (): array => array_map('strval', array_column($db->fetchAll("SELECT detail FROM audit_log WHERE action = 'rapor_pdf' AND admin_id IN (" . implode(',', array_map('intval', $rpId)) . ') ORDER BY id'), 'detail'));
$rpTablolar = [Depo::ZIYARET, Depo::TABLO, Depo::GUNLUK, Depo::SAATLIK, Depo::ASIM, Gunluk::TABLO];
$rpBosalt = static function () use ($db, $rpTablolar): void {
    foreach ($rpTablolar as $t) {
        $db->query('DELETE FROM ' . $t);
    }
};

// Aktarım idempotentlik kaydı (Depo::AKTARILAN): yalnız bu dosyanın eklediği satırlar silinir (yedekleme testi satır sayısını denetler)
$rpAktarilan = static fn (): array => array_column($db->fetchAll('SELECT anahtar FROM ' . Depo::AKTARILAN), 'anahtar');
$rpAktarilanOnce = $rpAktarilan();
try {
    $rpBosalt();
    $bugun = (new DateTimeImmutable('now', $rpTz))->format('Y-m-d');
    $dun = (new DateTimeImmutable('now', $rpTz))->modify('-1 day')->format('Y-m-d');
    $once = (new DateTimeImmutable('now', $rpTz))->modify('-2 days')->format('Y-m-d');
    // Günlük özet (tamamlanmış günler): toplam + boyutlar; 1 kişilik ülke/OS (Diğer'e gitmeli)
    foreach ([$once, $dun] as $g) {
        foreach ([[120, 40], [800, 50], [10, 3], [3, 1]] as $kova => [$gor, $z]) {
            $db->insert(Depo::GUNLUK, ['gun' => $g, 'boyut' => 'toplam', 'deger' => '', 'bot' => $kova, 'goruntuleme' => $gor, 'ziyaretci' => $z]);
        }
        foreach ([['ulke', 'TR', 110, 38], ['ulke', 'IS', 10, 1], ['cihaz', 'masaustu', 80, 25], ['cihaz', 'mobil', 40, 15], ['os', 'Windows', 90, 30], ['os', 'Haiku', 30, 1],
            ['kaynak', '192.168.1.5', 20, 9], ['kaynak', 'google.com', 30, 10], ['sayfa', $rpYon . '/giris', 10, 6], ['sayfa', '/araclar/kdv-hesaplama', 50, 15]] as [$b, $v, $gor, $z]) {
            $db->insert(Depo::GUNLUK, ['gun' => $g, 'boyut' => $b, 'deger' => $v, 'bot' => 0, 'goruntuleme' => $gor, 'ziyaretci' => $z]);
        }
    }
    $zn = 0;
    foreach ([[$dun . ' 10:00:00', '/araclar/kdv-hesaplama', 'organik', 12], [$dun . ' 11:00:00', $rpYon . '/giris', 'dogrudan', 6], [$once . ' 12:00:00', '/', 'yonlendiren', 7]] as [$bas, $giris, $kanal, $adet]) {
        for ($i = 0; $i < $adet; $i++) {
            $zn++;
            $db->insert(Depo::ZIYARET, ['gun' => substr($bas, 0, 10), 'kimlik' => sprintf('bbbbbbbbbbbb%04x', $zn), 'bas' => $bas, 'son' => date('Y-m-d H:i:s', strtotime($bas) + 90),
                'goruntuleme' => 2, 'istek' => 2, 'giris_yol' => $giris, 'cikis_yol' => $giris, 'kanal' => $kanal, 'motor' => $kanal === 'organik' ? 'Google' : '',
                'kaynak_alan' => $kanal === 'yonlendiren' ? 'kisi-adi-soyadi.net' : '', 'cihaz' => 'masaustu', 'ulke' => 'TR', 'sinif' => 'i', 'bot_puan' => 0, 'ic' => 0, 'sure' => 90]);
        }
    }
    // Bugünün ayrıntısı: tam IP, şehir, bölge, UA, kimlik — PDF'e HİÇBİRİ girmemeli
    foreach (['00:00:01', '00:00:02'] as $s) {
        $db->insert(Depo::TABLO, ['zaman' => $bugun . ' ' . $s, 'ziyaretci' => 'fedcba9876543210', 'ip' => '203.0.113.99', 'yontem' => 'G', 'yol' => '/araclar/kdv-hesaplama',
            'durum' => 200, 'cihaz' => 'masaustu', 'tarayici' => 'Firefox', 'os' => 'Linux', 'bot' => '', 'ulke' => 'IS', 'bolge' => 'Höfuðborgarsvæðið', 'sehir' => 'Reykjavík',
            'kaynak' => 'kisi-adi-soyadi.net', 'motor' => '', 'ua' => 'Mozilla/5.0 RpTestUA/7.7', 'sinif' => 'i']);
    }
    foreach ([[$dun, 'kdv hesaplama', 5, 3], [$once, 'kdv hesaplama', 5, 2], [$dun, 'ahmet@example.com', 0, 5], [$once, 'ahmet@example.com', 0, 4],
        [$dun, 'mehmet yılmaz', 0, 3], [$once, 'mehmet yılmaz', 0, 3], [$dun, '05321234567', 0, 4], [$dun, 'tek kisi sorgusu', 0, 1]] as [$g, $q, $sonuc, $n]) {
        $db->insert(Gunluk::TABLO, ['gun' => $g, 'yuzey' => 'sayfa', 'sorgu' => $q, 'sonuc' => $sonuc, 'sayac' => $n]);
    }
    $rpYasak = [$rpYon . '/', 'yonetim', $rpKullanici, $rpAd, 'rapor-test@example.com', ROOT_PATH, '203.0.113', '192.168', 'Reykjavík', 'Höfuðborgar', 'RpTestUA', 'Mozilla',
        'Firefox', 'fedcba9876', 'bbbbbbbbbbbb', 'kisi-adi-soyadi', 'ahmet', '@', '0532', 'mehmet', 'tek kisi', 'İzlanda', 'Haiku', 'SMMM', 'mali müşavir', 'Mali Müşavir',
        '(iç)', 'Yönetici (iç)', 'rapor anına kadar'];
    $rpSizinti = static function (string $t) use ($rpYasak): array {
        $bul = array_values(array_filter($rpYasak, static fn (string $s): bool => $s !== '' && str_contains($t, $s)));
        if (preg_match('/\b\d{1,3}(?:\.\d{1,3}){3}\b/', $t) || preg_match('/\d{7,}/', $t)) {
            $bul[] = 'IPv4/7+ rakam deseni';
        }
        return $bul;
    };
    /**
     * Kabul: PDF metninde her SAYIM 5'in katı ya da "<5". Sayım dışı sayılar ayıklanır: "Yöntem ve gizlilik" bölümü (son bölüm;
     * sabit yöntem metni "1–4", "2.213 → 2.215", "30 dakika"… içerir), kapak satırları (Dönem/Oluşturma/İçerik/kısa yuvarlama ibaresi),
     * alt bilgi, tarihler (uzun ve kısa), saat, yüzde, ondalık, süre ("1 dk 10 sn", "30 dk"), "N gün", sayfa ve bölüm numaraları, bölüm
     * notlarındaki eşikler ("en az 3 kez", "en çok 10").
     * Kalan her tam sayı (binlik noktalı) 5'e bölünmeli. @return list<string> kurala uymayan sayılar
     */
    $rpSayimDisi = static function (string $t): array {
        $t = (string) preg_replace('/^(?:\d\. )?Yöntem ve gizlilik$.*\z/msu', '', $t);
        $t = (string) preg_replace('/^(?:Dönem:|Oluşturma:|İçerik:|Site Adı · alanadi\.com).*$/mu', '', $t);
        $t = str_replace(preg_split('/\R/u', (string) preg_replace('/\s+/u', "\n", RaporPdf::yuvarlamaKisa())) ?: [], '', $t);
        $ay = 'Ocak|Şubat|Mart|Nisan|Mayıs|Haziran|Temmuz|Ağustos|Eylül|Ekim|Kasım|Aralık';
        foreach (['/Sayfa \d+ \/ \d+/u', '/\d{1,2}(?:–\d{1,2})?\s+(?:' . $ay . ')(?:\s+\d{4})?/u', '/\b\d{1,2}\s+(?:Oca|Şub|Mar|Nis|May|Haz|Tem|Ağu|Eyl|Eki|Kas|Ara)\b/u',
            '/\d{1,2}:\d{2}/', '/%\d+(?:,\d+)?/', '/\d+,\d+/', '/\d+\s+(?:dk|sn|sa|gün|saat)\b/u', '/<5/', '/^\d+\.\s/mu', '/\d+\)/', '/\ben (?:az|çok) \d+/u'] as $desen) {
            $t = (string) preg_replace($desen, ' ', $t);
        }
        preg_match_all('/(?<![\w.,])\d{1,3}(?:\.\d{3})+(?![\w,])|(?<![\w.,])\d+(?![\w.,])/u', $t, $m);
        return array_values(array_filter($m[0], static fn (string $n): bool => (int) str_replace('.', '', $n) % Gizlilik::YUVARLAMA !== 0));
    };

    // ---------- Her dönem türü × üç uç: 200, %PDF-, başlıklar, dosya adı, işlem kaydı ----------
    $rpUclar = ['ziyaretci' => ['/ziyaretciler/rapor-pdf', 'z', 'Ziyaretçi raporu'], 'arama' => ['/arama-kayitlari/rapor-pdf', 'a', 'Arama raporu'],
        'genel' => ['/ziyaretciler/genel-rapor-pdf', 'g', 'Genel rapor']];
    // Özel aralık en az 7 gün ve bitiş en geç dün; "bu ay" ayın 1–7'sinde reddedilir (bu dosya her gün koşar: beklenti bugünün tarihine göre)
    $rpOzel = ['donem' => 'ozel', 'bas' => (new DateTimeImmutable('now', $rpTz))->modify('-10 days')->format('Y-m-d'), 'bit' => $dun];
    $rpBuayHata = (static function (): string {
        try {
            Donem::coz(['donem' => 'buay']);
            return '';
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }
    })();
    // 'ozel' en sonda: aşağıdaki işlem kaydı denetimi son satırın özel aralık olmasına dayanır (ayın 8'inden sonra 'buay' da listeye girer)
    $rpDonemler = ['son7' => ['donem' => 'son7'], 'son30' => ['donem' => 'son30'], 'son90' => ['donem' => 'son90'], 'gecenay' => ['donem' => 'gecenay']]
        + ($rpBuayHata === '' ? ['buay' => ['donem' => 'buay']] : []) + ['ozel' => $rpOzel];
    $rpAuditOnce = count($rpAudit());
    $rpMetinler = [];
    foreach ($rpUclar as $tur => [$yol, $kim, $ad]) {
        $sonuc = $beklenen = [];
        foreach ($rpDonemler as $dk => $q) {
            $d = Donem::coz($q);
            [$k, $o, $h] = $rpIstek($yol . '?' . http_build_query($q), $kim);
            $sonuc[$dk] = [$k, str_starts_with($o, '%PDF-'), $h['content-type'] ?? '', $h['content-disposition'] ?? '', $h['cache-control'] ?? '',
                $h['x-content-type-options'] ?? '', (int) ($h['content-length'] ?? -1) === strlen($o)];
            $beklenen[$dk] = [200, true, 'application/pdf', 'attachment; filename="' . RaporPdf::dosyaAdi($tur, $d) . '"', 'no-store', 'nosniff', true];
            if ($dk === 'ozel' || $dk === 'son7') {
                $rpMetinler[$tur . '-' . $dk] = $o;
            }
        }
        $eq('rapor uç ' . $tur . ': her dönem türü 200 + %PDF- + Content-Type/Disposition (dosya adı)/no-store/nosniff/Length', $sonuc, $beklenen);
    }
    $rpKayit = array_slice($rpAudit(), $rpAuditOnce);
    $rpOzelD = Donem::coz($rpOzel);
    $eq('rapor işlem kaydı: başarılı her indirme bir satır (3 uç × başarılı dönem), biçim "<Tür> PDF: <dönem etiketi>", kişisel veri yok', [count($rpKayit),
        in_array('Ziyaretçi raporu PDF: ' . $rpOzelD->etiket, $rpKayit, true), in_array('Arama raporu PDF: ' . $rpOzelD->etiket, $rpKayit, true),
        in_array('Genel rapor PDF: ' . $rpOzelD->etiket, $rpKayit, true), $rpSizinti(implode("\n", $rpKayit))], [3 * count($rpDonemler), true, true, true, []]);
    $rpAyrinti = $db->fetch("SELECT target, changes FROM audit_log WHERE action = 'rapor_pdf' AND admin_id = ? ORDER BY id DESC LIMIT 1", [$rpId['g']]) ?: [];
    $eq('rapor işlem kaydı: hedef = rapor türü, değişiklik = dönem (tür + tarih)', [$rpAyrinti['target'] ?? '', str_contains((string) ($rpAyrinti['changes'] ?? ''), $rpOzelD->bas . ' – ' . $rpOzelD->bit)],
        ['rapor: genel', true]);

    if ($rpPoppler) {
        $t = [];
        foreach ($rpMetinler as $an => $pdf) {
            [$t[$an]] = $rpMetin($pdf);
        }
        $eq('rapor PDF metni: yönetim yolu, yönetici adı/kullanıcı adı/e-posta, sunucu yolu, IP, şehir/bölge, UA, kimlik, kişisel aramalar, 1 kişilik ülke/OS, unvan YOK',
            array_map($rpSizinti, $t), array_fill_keys(array_keys($t), []));
        $eq('rapor PDF metni: içerik (ziyaretçi KPI + Diğer; arama "kdv hesaplama", gösterilmeyen sayısı; genel iki parça)', [
            str_contains($t['ziyaretci-ozel'], 'Site Adı — Ziyaretçi raporu'), str_contains($t['ziyaretci-ozel'], 'Anonim rapor — kişisel veri içermez'),
            str_contains($t['ziyaretci-ozel'], 'Diğer'), str_contains($t['ziyaretci-ozel'], 'Türkiye'), str_contains($t['ziyaretci-ozel'], 'Yöntem ve gizlilik'),
            str_contains($t['arama-ozel'], 'kdv hesaplama'), str_contains($t['arama-ozel'], 'Gösterilmeyen farklı sorgu'),
            str_contains($t['genel-ozel'], '1. Ziyaretçiler'), str_contains($t['genel-ozel'], '2. Site araması'),
            str_contains(preg_replace('/\s+/u', ' ', $t['genel-son7']), 'Yalnız tamamlanmış günler; bugün dahil değildir.'),
            substr_count($t['genel-ozel'], '• Dönem:') === 1 && substr_count(preg_replace('/\s+/u', ' ', $t['genel-ozel']), '• Sayılar ' . Gizlilik::YUVARLAMA . '\'in katına') === 1,
            !str_contains($t['genel-son7'], 'Bugünün verisi') && !str_contains($t['ziyaretci-son7'], 'yönetici (iç)')],
            array_fill(0, 12, true));
        $eq('rapor PDF sayım denetimi kendini sınar: 5\'in katı olmayan sayımı yakalar, sayım dışı sayıları ayıklar', $rpSayimDisi(
            "Türkiye 83\nDiğer 3 · bot 1.234\nDönem: 1–30 Kasım 2026 · 30 gün\n%12,3 2,8 5 Ara 6 Aralık 2026 14:30 Sayfa 1 / 3 1.235 1 dk 10 sn <5 en az 3 kez\n2. Site araması\nYöntem ve gizlilik\n• 1–4 arası 7"),
            ['83', '3', '1.234']);
        $eq('rapor PDF metni: sayımlar yalnız 5\'in katı ya da "<5" (tarih, saat, yüzde, ondalık, süre, sayfa no, bölüm no ve yöntem metni ayıklanarak)',
            array_map($rpSayimDisi, $t), array_fill_keys(array_keys($t), []));
    }

    // ---------- Boş dönem (eski özel aralık) ----------
    [$k, $o, $h] = $rpIstek('/ziyaretciler/genel-rapor-pdf?donem=ozel&bas=2024-01-01&bit=2024-01-31', 'h');
    [$t, $s] = $rpMetin($o);
    $eq('rapor boş dönem: 200, PDF, dosya adı', [$k, str_starts_with($o, '%PDF-'), $h['content-disposition'] ?? ''],
        [200, true, 'attachment; filename="vergievi-genel-rapor-2024-01-01_2024-01-31.pdf"']);
    if ($rpPoppler) {
        $eq('rapor boş dönem: tek sayfa "Bu dönemde veri yok"', [$s, str_contains($t, 'Bu dönemde veri yok.')], [1, true]);
    }

    // ---------- Hatalı dönem → panele dönüş + Türkçe uyarı (PDF yok, işlem kaydı yok) ----------
    $rpAuditOnce = count($rpAudit());
    $hatalar = [];
    $rpKisaBas = (new DateTimeImmutable('now', $rpTz))->modify('-' . (Donem::EN_KISA_OZEL - 1) . ' days')->format('Y-m-d'); // … dün = 6 gün
    $rpHataListe = [['/ziyaretciler/rapor-pdf?donem=ozel&bas=2026-13-40&bit=2026-01-01', 'ziyaretciler', 'Başlangıç tarihi geçersiz', 'h'],
        ['/arama-kayitlari/rapor-pdf?donem=ozel&bas=' . $bugun . '&bit=2099-01-01', 'arama-kayitlari', 'Bitiş tarihi en geç dün olabilir (rapor bugünü içermez).', 'h'],
        ['/ziyaretciler/rapor-pdf?donem=ozel&bas=' . $rpOzel['bas'] . '&bit=' . $bugun, 'ziyaretciler', 'Bitiş tarihi en geç dün olabilir (rapor bugünü içermez).', 'h2'],
        ['/ziyaretciler/genel-rapor-pdf?donem=ozel&bas=' . $rpKisaBas . '&bit=' . $dun, 'ziyaretciler', 'Özel aralık en az ' . Donem::EN_KISA_OZEL . ' gün olmalı (seçilen: '
            . (Donem::EN_KISA_OZEL - 1) . ' gün).', 'h2'],
        ['/arama-kayitlari/rapor-pdf?donem=ozel&bas=' . $bugun . '&bit=' . $dun, 'arama-kayitlari', 'Başlangıç tarihi bitiş tarihinden sonra olamaz.', 'h'],
        ['/ziyaretciler/rapor-pdf?donem=ozel&bas=2020-01-01&bit=2022-01-01', 'ziyaretciler', 'Dönem en çok 366 gün olabilir', 'h'],
        ['/ziyaretciler/rapor-pdf?donem=hepsi', 'ziyaretciler', 'Geçersiz dönem.', 'h'],
        ['/ziyaretciler/rapor-pdf', 'ziyaretciler', 'Geçersiz dönem.', 'h'],
        ['/ziyaretciler/genel-rapor-pdf?donem=ozel&kaynak=arama-kayitlari', 'arama-kayitlari', 'Başlangıç tarihi geçersiz', 'h'],
        ['/ziyaretciler/genel-rapor-pdf?donem=ozel&kaynak=' . rawurlencode('https://kotu.example'), 'ziyaretciler', 'Başlangıç tarihi geçersiz', 'h2']];
    if ($rpBuayHata !== '') {
        // Ayın 1–7'si: "bu ay" henüz yeterli tam gün içermez (Donem) — panelde seçenek devre dışı, sunucu yine reddeder
        $rpHataListe[] = ['/arama-kayitlari/rapor-pdf?donem=buay', 'arama-kayitlari', 'Bu ay henüz ' . Donem::EN_KISA_OZEL . ' tam gün dolmadı', 'h2'];
    }
    foreach ($rpHataListe as [$u, $geri, $mesaj, $kim]) {
        [$k, $o, $h, $f] = $rpIstek($u, $kim);
        $g = $f[RaporController::GIRDI] ?? [];
        $hatalar[] = [$k, str_starts_with($o, '%PDF-'), str_ends_with((string) ($h['location'] ?? ''), $rpYon . '/' . $geri . '#rapor-pdf'),
            str_starts_with((string) ($g['hata'] ?? ''), 'PDF rapor indirilemedi: ') && str_contains((string) $g['hata'], $mesaj)];
    }
    $eq('rapor hatalı dönem (biçim, gelecek, bitiş bugün, 6 gün, ters, 366+, bilinmeyen, eksik, [ayın 1–7\'sinde bu ay]; genel → formun sayfası): 302 → panel#rapor-pdf + Türkçe uyarı, PDF yok',
        $hatalar, array_fill(0, count($rpHataListe), [302, false, true, true]));
    $eq('rapor hatalı dönem: işlem kaydı yazılmaz', count($rpAudit()) - $rpAuditOnce, 0);

    // ---------- Yetki ----------
    $yetki = [];
    foreach ([['/ziyaretciler/rapor-pdf?donem=son7', 'seo'], ['/ziyaretciler/genel-rapor-pdf?donem=son7', 'seo'], ['/ziyaretciler/rapor-pdf?donem=son7', 'icerik'],
        ['/arama-kayitlari/rapor-pdf?donem=son7', 'icerik'], ['/ziyaretciler/genel-rapor-pdf?donem=son7', 'icerik']] as [$u, $kim]) {
        [$k, $o, $h] = $rpIstek($u, $kim);
        $yetki[] = [in_array($k, [302, 403], true), str_starts_with($o, '%PDF-'), str_ends_with((string) ($h['location'] ?? ''), $rpYon)];
    }
    [$k, $o] = $rpIstek('/arama-kayitlari/rapor-pdf?donem=son7', 'seo');
    $eq('rapor yetki: SEO sorumlusu ziyaretçi/genel raporu, içerik editörü hiçbirini alamaz (Özet\'e yönlendirme, PDF yok); SEO arama raporunu alır',
        [$yetki, $k, str_starts_with($o, '%PDF-')], [array_fill(0, 5, [true, false, true]), 200, true]);

    // ---------- Hız sınırı (yönetici başına dakikada 10; aşımda Türkçe 429) ----------
    $kodlar = [];
    for ($i = 0; $i < RaporController::SINIR; $i++) {
        $kodlar[] = $rpIstek('/arama-kayitlari/rapor-pdf?donem=son7', 'rl')[0];
    }
    [$k, $o] = $rpIstek('/arama-kayitlari/rapor-pdf?donem=son7', 'rl');
    [$k2] = $rpIstek('/arama-kayitlari/rapor-pdf?donem=son7', 'a');
    $eq('rapor hız sınırı: 10 indirme, 11. → 429 Türkçe sayfa (PDF yok); başka yönecinin sınırı ayrı', [array_count_values($kodlar), $k, str_starts_with($o, '%PDF-'),
        str_contains($o, 'Çok fazla rapor isteği'), str_contains($o, 'bir dakika'), $rpSorun($o), $k2], [[200 => 10], 429, false, true, true, false, 200]);

    // ---------- Veri tamlığı: aktarım kilidi başkasındayken dünün kuyruğu / özetlenmemiş gün → PDF yok, "özetleniyor" ----------
    // Dünün son dakikasının kuyruk dosyası elle yazılır (Kayit::yaz değil: tuz süreç belleğinde tutulur, sonraki test dosyaları etkilenmesin)
    // ve dünün günlük özeti silinir. Kilidi bu süreç tutar (flock; alt süreçteki rapor isteği alamaz → KILIT_BEKLE kadar bekler).
    $rpKuyruk = Kayit::dizin() . '/kuyruk-' . (new DateTimeImmutable($dun . ' 23:59:00', $rpTz))->format('YmdHi') . '.jsonl';
    @mkdir(Kayit::dizin(), 0770, true);
    file_put_contents($rpKuyruk, json_encode(['t' => (new DateTimeImmutable($dun . ' 23:59:30', $rpTz))->getTimestamp(), 'ip' => '198.51.100.23',
        'z' => '0123456789abcdef', 'm' => 'G', 'y' => '/araclar/kdv-hesaplama', 'd' => 200,
        'ua' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36', 'k' => '', 's' => '', 'l' => 1, 'dl' => 'tr', 'r' => '']) . "\n");
    $db->query('DELETE FROM ' . Depo::GUNLUK . ' WHERE gun = ?', [$dun]);
    $rpAuditOnce = count($rpAudit());
    /** Bu dosyanın ürettiği "bekleme" günlük satırları (test günlüğü: Logger::dir() test önbelleğinde; alt süreç de aynısına yazar) */
    $rpGunlukSatir = static fn (): array => array_values(array_filter(preg_split('/\R/u', (string) @file_get_contents(App\Core\Logger::dir() . '/app-' . date('Y-m') . '.log')) ?: [],
        static fn (string $l): bool => str_contains($l, 'PDF rapor üretilmedi, ziyaretçi verisi bekleniyor')));
    $rpGunlukOnce = count($rpGunlukSatir());
    $kilit = Depo::kilitle(false);
    try {
        $t0 = microtime(true);
        [$k, $o, $h, $f] = $rpIstek('/ziyaretciler/rapor-pdf?donem=son7', 'k');
        $sure = microtime(true) - $t0;
        [$k2, $o2] = $rpIstek('/arama-kayitlari/rapor-pdf?donem=son7', 'k');
        $bekliyor = RaporController::ziyaretciBekliyor(Donem::coz(['donem' => 'son7']), $db);
    } finally {
        if ($kilit) {
            Depo::birak();
        }
    }
    $g = $f[RaporController::GIRDI] ?? [];
    $eq('rapor veri tamlığı: kilit başkasında + dünün kuyruğu/özeti eksik → ~' . RaporController::KILIT_BEKLE . ' sn bekler, PDF yok, 302 panel + "özetleniyor" uyarısı; arama raporu etkilenmez', [
        $kilit, $k, str_starts_with($o, '%PDF-'), str_ends_with((string) ($h['location'] ?? ''), $rpYon . '/ziyaretciler#rapor-pdf'),
        (string) ($g['hata'] ?? '') === 'PDF rapor indirilemedi: ' . RaporController::BEKLIYOR, $sure >= RaporController::KILIT_BEKLE - 0.3, $bekliyor, is_file($rpKuyruk),
        $k2, str_starts_with($o2, '%PDF-')], [true, 302, false, true, true, true, true, true, 200, true]);
    $eq('rapor veri tamlığı: bekleyen ziyaretçi raporu işlem kaydına yazılmaz (yalnız arama raporu)', count($rpAudit()) - $rpAuditOnce, 1);

    // Kilit boşaldı: aynı istek kuyruğu (zorlamasız: dakika bitmiş) aktarır, dünü özetler ve PDF verir
    [$k, $o] = $rpIstek('/ziyaretciler/rapor-pdf?donem=son7', 'k');
    $eq('rapor veri tamlığı: kilit boşken dünün kuyruğu aktarılır + gün özetlenir → 200 PDF; artık bekleme yok', [$k, str_starts_with($o, '%PDF-'), is_file($rpKuyruk),
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE ip = ?', ['198.51.100.23']),
        (bool) $db->value('SELECT 1 FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'toplam'", [$dun]),
        RaporController::ziyaretciBekliyor(Donem::coz(['donem' => 'son7']), $db)], [200, true, false, 1, true, false]);

    // Veri tamken kilit başkasında: kısa bekleme sonrası rapor yine üretilir (bayat veri riski yok); bugünün kuyruğu (dönem dışı) beklenmez
    $rpBugunKuyruk = Kayit::dizin() . '/kuyruk-' . (new DateTimeImmutable('now', $rpTz))->format('YmdHi') . '.jsonl';
    file_put_contents($rpBugunKuyruk, '');
    $kilit = Depo::kilitle(false);
    try {
        [$k, $o] = $rpIstek('/ziyaretciler/genel-rapor-pdf?donem=son7', 'k');
    } finally {
        if ($kilit) {
            Depo::birak();
        }
    }
    @unlink($rpBugunKuyruk);
    $eq('rapor veri tamlığı: kilit başkasında ama dönem günleri tam (yalnız bugünün kuyruğu var) → 200 PDF', [$kilit, $k, str_starts_with($o, '%PDF-')], [true, 200, true]);
    $eq('rapor veri tamlığı: .hata dosyası ve 7 günden eski kuyruk beklenmez; dönemin içindeki .isleniyor beklenir', (static function () use ($dun, $rpTz): array {
        $d = Donem::coz(['donem' => 'son30']);
        $db = Database::instance();
        $ad = static fn (string $g, string $ek): string => Kayit::dizin() . '/kuyruk-' . (new DateTimeImmutable($g . ' 10:00:00', $rpTz))->format('YmdHi') . '.jsonl' . $ek;
        $out = [];
        foreach ([[$dun, '.hata'], [(new DateTimeImmutable('now', $rpTz))->modify('-20 days')->format('Y-m-d'), ''], [$dun, '.isleniyor']] as [$g, $ek]) {
            file_put_contents($ad($g, $ek), '');
            $out[] = RaporController::ziyaretciBekliyor($d, $db);
            @unlink($ad($g, $ek));
        }
        return $out;
    })(), [false, false, true]);

    // ---------- bekleme nedeni, ileti, günlük (seyreltme, kişisel veri yok), panel bağlantıları, sağlık uyarısı ----------
    $rpYasakGunluk = ['198.51.100', '203.0.113', 'Mozilla', 'Chrome', 'RpTestUA', 'kdv hesaplama', 'fedcba', '0123456789abcdef', $rpYon . '/', ROOT_PATH, '/araclar/'];
    $rpGunlukTemiz = static fn (array $satirlar): array => array_values(array_filter($rpYasakGunluk, static fn (string $y): bool => str_contains(implode("\n", $satirlar), $y)));
    $rpYeniSatir = array_slice($rpGunlukSatir(), $rpGunlukOnce);
    $eq('n4 günlük: kilit başkasındayken bekleme "aktarim" (geçici) INFO olarak bir kez yazılır; IP/UA/sorgu/yol yok', [count($rpYeniSatir),
        str_contains($rpYeniSatir[0] ?? '', '] INFO: '), str_contains($rpYeniSatir[0] ?? '', 'neden: aktarim (aktarım sürüyor, geçici); takılan gün ' . $dun),
        str_contains($rpYeniSatir[0] ?? '', 'rapor ziyaretci, dönem '), $rpGunlukTemiz($rpYeniSatir)], [1, true, true, true, []]);

    $rpKuyrukAd = static fn (string $g, string $saat, string $ek = ''): string => Kayit::dizin() . '/kuyruk-' . (new DateTimeImmutable($g . ' ' . $saat, $rpTz))->format('YmdHi') . '.jsonl' . $ek;
    $rpSatirJson = json_encode(['t' => (new DateTimeImmutable($dun . ' 10:00:30', $rpTz))->getTimestamp(), 'ip' => '198.51.100.24', 'z' => '0123456789abcdef', 'm' => 'G',
        'y' => '/araclar/kdv-hesaplama', 'd' => 200, 'ua' => 'Mozilla/5.0 RpTestUA/7.7', 'k' => '', 's' => '', 'l' => 1, 'dl' => 'tr', 'r' => '']) . "\n";
    $rpOnceki = (new DateTimeImmutable($dun, $rpTz))->modify('-1 day')->format('d.m.Y');
    $rpYolYok = static fn (string $m): bool => !str_contains($m, $rpYon . '/') && !str_contains($m, 'yonetim') && !str_contains($m, ROOT_PATH);

    // Uçtan uca "takili": dünün 10:00 dosyası taşınamıyor (chattr +i). Aktarım bu istekte yapılır, dosya kalır, yaşı ≥ ESIK_DK.
    $rpTakiliGirdi = null;
    $rpChattr = function_exists('posix_geteuid') && posix_geteuid() === 0 && $rpArac('chattr');
    if ($rpChattr) {
        $f = $rpKuyrukAd($dun, '10:00');
        file_put_contents($f, $rpSatirJson);
        exec('chattr +i ' . escapeshellarg($f) . ' 2>&1', $rpCikti, $rpRc);
        if ($rpRc === 0) {
            $once1 = count($rpGunlukSatir());
            try {
                [$k, $o, $h, $fl] = $rpIstek('/ziyaretciler/rapor-pdf?donem=son7', 'n4');
                [$k2, , , $fl2] = $rpIstek('/ziyaretciler/genel-rapor-pdf?donem=son30', 'n4');
                $kaldi = is_file($f);
            } finally {
                exec('chattr -i ' . escapeshellarg($f) . ' 2>&1');
                @unlink($f);
            }
            $g = $fl[RaporController::GIRDI] ?? [];
            $rpTakiliGirdi = $g;
            $hm = (string) ($g['hata'] ?? '');
            $yeni = array_slice($rpGunlukSatir(), $once1);
            $eq('n4 uçtan uca (taşınamayan kuyruk dosyası, chattr +i): 302 panel, PDF yok, neden "takili", kalıcı ileti (gün, süre, taşınamıyor, 7 gün, önceki güne kadar öneri), "birkaç dakika" yok, yönetim yolu yok', [
                $k, str_starts_with($o, '%PDF-'), str_ends_with((string) ($h['location'] ?? ''), $rpYon . '/ziyaretciler#rapor-pdf'), $kaldi, $g['neden'] ?? null,
                str_starts_with($hm, 'PDF rapor indirilemedi: Ziyaretçi kuyruğunda ' . Donem::tarihMetni($dun) . ' gününe ait, '), (bool) preg_match('/, \d+ (saattir|dakikadır) aktarılamayan/u', $hm),
                str_contains($hm, 'taşınamıyor'), str_contains($hm, Depo::KUYRUK_EN_ESKI_GUN . ' gün sonra beklenmez'), str_contains($hm, 'bitişi en geç ' . $rpOnceki . ' seçebilirsiniz'),
                str_contains($hm, 'sistem günlüğüne kaydedildi') && str_contains($hm, 'yazma iznini kontrol edin'), str_contains($hm, 'Birkaç dakika'), $rpYolYok($hm), $k2, ($fl2[RaporController::GIRDI]['neden'] ?? null)],
                [302, false, true, true, 'takili', true, true, true, true, true, true, false, true, 302, 'takili']);
            $eq('n4 günlük (takili): iki istekte tek ERROR satırı (seyreltme: aynı neden + gün saatte bir), neden/gün/dosya adı/süre/rapor yazılı, kişisel veri yok', [
                count($yeni), str_contains($yeni[0] ?? '', '] ERROR: '), str_contains($yeni[0] ?? '', 'neden: takili (kuyruk dosyası takılı ya da taşınamıyor, kalıcı); takılan gün ' . $dun),
                str_contains($yeni[0] ?? '', 'en eskisi ' . basename($f) . ', '), $rpGunlukTemiz($yeni)], [1, true, true, true, []]);
        } else {
            @unlink($f);
            $rpChattr = false;
        }
    }
    if (!$rpChattr) {
        echo "BİLGİ: chattr kullanılamıyor (root/ext4 değil) — taşınamayan dosyanın uçtan uca denemesi atlandı (sınıflama doğrudan sınanır).\n";
    }

    // Uçtan uca "zaman": dünün yarım aktarım dosyasının değişiklik zamanı 3 gün ileride (Depo o zamana dek yeniden denemez)
    $f = $rpKuyrukAd($dun, '10:00', '.isleniyor');
    file_put_contents($f, $rpSatirJson);
    touch($f, time() + 3 * 86400);
    $once1 = count($rpGunlukSatir());
    try {
        [$k, $o, , $fl] = $rpIstek('/ziyaretciler/rapor-pdf?donem=son7', 'n4');
        $kaldi = is_file($f);
    } finally {
        @unlink($f);
    }
    $hm = (string) ($fl[RaporController::GIRDI]['hata'] ?? '');
    $yeni = array_slice($rpGunlukSatir(), $once1);
    $eq('n4 uçtan uca (gelecek tarihli .isleniyor): 302, PDF yok, neden "zaman", ileti "sunucu saati" + öneri; tek ERROR satırı, kişisel veri yok', [$k, str_starts_with($o, '%PDF-'), $kaldi,
        $fl[RaporController::GIRDI]['neden'] ?? null, str_contains($hm, 'değişiklik zamanı ileri bir tarihte (sunucu saati kaymış olabilir)'), str_contains($hm, 'bitişi en geç ' . $rpOnceki),
        $rpYolYok($hm), count($yeni), str_contains($yeni[0] ?? '', '] ERROR: ') && str_contains($yeni[0] ?? '', 'neden: zaman (zaman damgası tutarsız, kalıcı)'), $rpGunlukTemiz($yeni)],
        [302, false, true, 'zaman', true, true, true, 1, true, []]);

    // Sınıflama (doğrudan; "şimdi" denetimli): dünün 23:59 dosyası gece 00:10'da geçici, 05:00'te kalıcı; kilit alınamadıysa hep geçici
    $rpSon7 = static fn (string $saat): Donem => Donem::coz(['donem' => 'son7'], new DateTimeImmutable($bugun . ' ' . $saat, $rpTz));
    $rpSinif = static fn (?array $b): ?array => $b === null ? null : [$b['neden'], $b['kalici'], $b['gun'], $b['sayi'], $b['yasDk']];
    $sonuc = [];
    $f = $rpKuyrukAd($dun, '23:59');
    file_put_contents($f, '');
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('00:10'), $db));
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('05:00'), $db));
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('05:00'), $db, false));
    $rpB = ['takili' => RaporController::ziyaretciBekleme($rpSon7('05:00'), $db), 'gecici' => RaporController::ziyaretciBekleme($rpSon7('00:10'), $db)];
    $f2 = $rpKuyrukAd($once, '12:00');
    file_put_contents($f2, '');
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('05:00'), $db));   // en eski dosya belirler: gün = önceki gün, 2 dosya
    @unlink($f2);
    @unlink($f);
    $f3 = $rpKuyrukAd($dun, '10:00', '.isleniyor');
    file_put_contents($f3, '');
    touch($f3, $rpSon7('00:10')->simdi + 86400);
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('00:10'), $db, false));   // ileri zaman: kilit alınamasa da "zaman"
    $rpB['zaman'] = RaporController::ziyaretciBekleme($rpSon7('00:10'), $db);
    @unlink($f3);
    file_put_contents($rpKuyrukAd($dun, '10:00', '.hata'), '');
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('05:00'), $db));   // .hata beklenmez, dün özetli → null
    @unlink($rpKuyrukAd($dun, '10:00', '.hata'));
    // Kuyruk boş, dün özetlenmemiş (ham kayıt var)
    $rpOzetYedek = $db->fetchAll('SELECT * FROM ' . Depo::GUNLUK . ' WHERE gun = ?', [$dun]);
    $db->query('DELETE FROM ' . Depo::GUNLUK . ' WHERE gun = ?', [$dun]);
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('00:10'), $db));
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('05:00'), $db));
    $sonuc[] = $rpSinif(RaporController::ziyaretciBekleme($rpSon7('05:00'), $db, false));
    $rpB['ozet'] = RaporController::ziyaretciBekleme($rpSon7('05:00'), $db);
    $rpB['ozetGecici'] = RaporController::ziyaretciBekleme($rpSon7('00:10'), $db);
    foreach ($rpOzetYedek as $r) {
        $db->insert(Depo::GUNLUK, $r);
    }
    $eq('n4 sınıflama: aktarım (<' . RaporController::ESIK_DK . ' dk ya da kilit alınamadı) geçici; takılı dosya, ileri zaman, özetlenemeyen gün (≥ eşik) kalıcı; en eski dosyanın günü; .hata beklenmez', $sonuc, [
        ['aktarim', false, $dun, 1, 10], ['takili', true, $dun, 1, 300], ['aktarim', false, $dun, 1, 300], ['takili', true, $once, 2, 2459], ['zaman', true, $dun, 1, 849],
        null, ['ozet', false, $dun, 0, 10], ['ozet', true, $dun, 0, 300], ['aktarim', false, $dun, 0, 300]]);

    $iletiler = array_map([RaporController::class, 'beklemeIletisi'], $rpB);
    $eq('n4 ileti: geçici (aktarım, kısa özet) = "birkaç dakika" iletisi; kalıcılar nedene göre (takılı: 5 saattir + taşınamıyor; zaman: sunucu saati; özet: özetlenemiyor), hepsinde önceki güne kadar öneri, yönetim yolu yok', [
        $iletiler['gecici'] === RaporController::BEKLIYOR, $iletiler['ozetGecici'] === RaporController::BEKLIYOR,
        str_contains($iletiler['takili'], Donem::tarihMetni($dun) . ' gününe ait, 5 saattir aktarılamayan kayıt dosyası var (dosya taşınamıyor'),
        str_contains($iletiler['zaman'], 'sunucu saati kaymış olabilir'), str_contains($iletiler['ozet'], 'günü 5 saattir özetlenemiyor'),
        array_map(static fn (string $m): bool => str_contains($m, 'bitişi en geç ' . $rpOnceki . ' seçebilirsiniz.'), [$iletiler['takili'], $iletiler['zaman'], $iletiler['ozet']]),
        array_map($rpYolYok, $iletiler), array_map(static fn (string $m): bool => str_contains($m, 'Birkaç dakika'), [$iletiler['takili'], $iletiler['zaman'], $iletiler['ozet']])],
        [true, true, true, true, true, [true, true, true], array_fill_keys(array_keys($iletiler), true), [false, false, false]]);

    // Günlük: özet (kalıcı) ilk kez → ERROR; aynısı ikinci kez → yazılmaz; IP/UA yok
    $once1 = count($rpGunlukSatir());
    RaporController::beklemeGunlugu($rpB['ozet'], 'genel', $rpSon7('05:00'));
    RaporController::beklemeGunlugu($rpB['ozet'], 'genel', $rpSon7('05:00'));
    $yeni = array_slice($rpGunlukSatir(), $once1);
    $eq('n4 günlük (özet, kalıcı): tek ERROR satırı (ikinci çağrı seyreltilir), "kuyruk boş, gün N dakika önce bitti", kişisel veri yok', [count($yeni),
        str_contains($yeni[0] ?? '', '] ERROR: ') && str_contains($yeni[0] ?? '', 'neden: ozet (gün henüz özetlenmedi, kalıcı); takılan gün ' . $dun . '; kuyruk boş, gün 300 dakika önce bitti; rapor genel'),
        $rpGunlukTemiz($yeni)], [1, true, []]);

    // Panel: kalıcı beklemede uyarının altında Kurulum kontrolleri + Hata günlüğü bağlantıları (url ile); geçicide yok
    $rpKaliciGirdi = $rpTakiliGirdi ?? ['donem' => 'son7', 'bas' => '', 'bit' => '', 'hata' => 'PDF rapor indirilemedi: ' . $iletiler['takili'], 'tur' => 'ziyaretci', 'neden' => 'takili'];
    [$k, $o] = $rpIstek('/ziyaretciler', 'h', [RaporController::GIRDI => $rpKaliciGirdi]);
    [$k2, $o2] = $rpIstek('/ziyaretciler', 'h', [RaporController::GIRDI => ['donem' => 'son7', 'bas' => '', 'bit' => '', 'hata' => 'PDF rapor indirilemedi: ' . RaporController::BEKLIYOR, 'tur' => 'ziyaretci', 'neden' => '']]);
    $eq('n4 panel: kalıcı beklemede uyarı + "Bakın:" Kurulum kontrolleri (Özet#kurulum-kontrolleri) · Hata günlüğü bağlantıları; geçici beklemede bağlantı yok; CSP', [$k,
        (bool) preg_match('/role="alert">PDF rapor indirilemedi: Ziyaretçi kuyruğunda/u', $o), str_contains($o, 'class="rp-baglanti"'),
        str_contains($o, '<a href="' . path($rpYon) . '#kurulum-kontrolleri">Kurulum kontrolleri</a>'), str_contains($o, '<a href="' . path($rpYon . '/gunluk') . '">Hata günlüğü</a>'),
        (bool) preg_match('/\son[a-z]+\s*=/i', $o), $k2, str_contains($o2, 'role="alert">PDF rapor indirilemedi: ' . RaporController::BEKLIYOR), str_contains($o2, 'rp-baglanti')],
        [200, true, true, true, true, false, 200, true, false]);
    $f = $rpKuyrukAd($once, '12:00');
    file_put_contents($f, '');   // kurulum kontrolleri listesi boş olmasın (takılı kuyruk uyarısı)
    [$k, $o] = $rpIstek('', 'h');
    @unlink($f);
    $eq('n4 panel: Özet sayfasındaki kurulum kontrolleri bölümünün çapası var (bağlantının hedefi) ve takılı kuyruk uyarısı listede', [$k, str_contains($o, 'id="kurulum-kontrolleri"'),
        str_contains($o, 'Ziyaretçi kuyruğu takılı: 1 kuyruk dosyası')], [200, true, true]);

    // Sağlık uyarısı (Health::ziyaretciKuyrukUyarisi; Kurulum kontrolleri listesinde 'warning')
    $eq('n4 sağlık: takılı ziyaretçi kuyruğu uyarısı (yalnız eski ya da ileri zamanlı dosyada; genç, .hata ve 7 günden eski dosyada yok), Health::checks içinde warning', (static function () use ($rpTz): array {
        $simdi = time();
        $ad = static fn (int $t, string $ek = ''): string => Kayit::dizin() . '/kuyruk-' . (new DateTimeImmutable('@' . $t))->setTimezone($rpTz)->format('YmdHi') . '.jsonl' . $ek;
        $out = [Health::ziyaretciKuyrukUyarisi($simdi)];
        foreach ([[$simdi - 300, ''], [$simdi - 3 * 86400, '.hata'], [$simdi - 20 * 86400, '']] as [$t, $ek]) {
            file_put_contents($ad($t, $ek), '');
        }
        $out[] = Health::ziyaretciKuyrukUyarisi($simdi);
        file_put_contents($ad($simdi - 3 * 3600 - 60), '');
        $m = (string) Health::ziyaretciKuyrukUyarisi($simdi);
        $out[] = [str_starts_with($m, 'Ziyaretçi kuyruğu takılı: 1 kuyruk dosyası ' . (Health::KUYRUK_UYARI_SN / 3600) . ' saatten uzun süredir aktarılmadı'),
            str_contains($m, '3 saat önce'), str_contains($m, 'aktarımı bu dosyaları taşıyamıyordur') && str_contains($m, 'yazma iznini kontrol edin'), !str_contains($m, 'Hata günlüğünde') && !preg_match('#(storage/|app/|/yonetim|' . preg_quote(ROOT_PATH, '#') . ')#', $m), str_contains($m, 'ileri bir tarihte')];
        $c = array_values(array_filter(Health::checks(), static fn (array $h): bool => str_starts_with($h['message'], 'Ziyaretçi kuyruğu takılı')));
        $out[] = [count($c), $c[0]['level'] ?? ''];
        $ileri = $ad($simdi - 600, '.isleniyor');
        file_put_contents($ileri, '');
        touch($ileri, $simdi + 86400);
        $m = (string) Health::ziyaretciKuyrukUyarisi($simdi);
        $out[] = [str_contains($m, '1 yarım kalmış aktarım dosyasının değişiklik zamanı ileri bir tarihte'), str_contains($m, '1 kuyruk dosyası')];
        foreach (glob(Kayit::dizin() . '/kuyruk-*') ?: [] as $f) {
            @unlink($f);
        }
        $out[] = Health::ziyaretciKuyrukUyarisi($simdi);
        return $out;
    })(), [null, null, [true, true, true, true, false], [1, 'warning'], [true, true], null]);

    // ---------- Panel formu ----------
    [$k, $o] = $rpIstek('/ziyaretciler', 'h');
    $eq('panel özet: PDF rapor bölümü (fieldset/legend, 6 dönem, özel tarih alanları JS\'siz görünür, genel düğme, ayrı betik), CSP', [$k, $rpSorun($o),
        str_contains($o, 'id="rapor-pdf"'), substr_count($o, 'name="donem"'), str_contains($o, '<legend>Dönem</legend>'), (bool) preg_match('/<fieldset[^>]*data-rapor-ozel[^>]*>/', $o),
        (bool) preg_match('/data-rapor-ozel[^>]*hidden/', $o), str_contains($o, 'value="son30" checked'), str_contains($o, 'action="' . path($rpYon . '/ziyaretciler/rapor-pdf') . '"'),
        str_contains($o, 'formaction="' . path($rpYon . '/ziyaretciler/genel-rapor-pdf') . '"'), str_contains($o, 'js/admin-rapor-pdf.js'),
        (bool) preg_match('/<script(?![^>]*\bsrc=)(?![^>]*type="application\/(?:ld\+)?json")[^>]*>/i', $o), (bool) preg_match('/\son[a-z]+\s*=/i', $o),
        str_contains($o, 'href="' . path($rpYon . '/ziyaretciler') . '#rapor-pdf"')],
        [200, false, true, 6, true, true, false, true, true, true, true, false, false, true]);
    $basEnGec = (new DateTimeImmutable('now', $rpTz))->modify('-' . Donem::EN_KISA_OZEL . ' days')->format('Y-m-d');
    $duz = preg_replace('/\s+/u', ' ', $o);
    $eq('panel formu (Faz D): bitişin en büyüğü dün, başlangıcın dün − 6, en az 7 gün ipucu; metin "1–4 arası <5, 5\'e yuvarlanır", "cihaz/bağlantı"; eski yanıltıcı metinler yok', [
        (bool) preg_match('/name="bit" value="" max="' . $dun . '" min="2000-01-01"[^>]*data-gun="' . Donem::EN_KISA_OZEL . '"/', $o),
        (bool) preg_match('/name="bas" value="" max="' . $basEnGec . '"/', $o),
        str_contains($duz, 'En az ' . Donem::EN_KISA_OZEL . ', en çok ' . Donem::EN_UZUN_GUN . ' gün (iki uç dahil); bitiş en geç dün (' . implode('.', array_reverse(explode('-', $dun))) . ')'),
        str_contains($duz, 'tüm sayılar ' . Gizlilik::YUVARLAMA . '\'in katına yuvarlanır, 1–4 arası sayılar “&lt;5” yazılır'),
        str_contains($duz, 'en az bir günde ' . Gizlilik::ARAMA_EN_AZ_ISTEMCI . ' farklı cihaz/bağlantıdan'), str_contains($duz, '“Son N gün” dün biter'),
        str_contains($duz, 'Rapor hiçbir zaman bugünü içermez'),
        str_contains($duz, 'birden çok kişice'), str_contains($duz, 'küçük sayılar raporda yok'), str_contains($duz, 'bitiş en geç bugün'), str_contains($duz, 'bugüne kadar')],
        [true, true, true, true, true, true, true, false, false, false, false]);
    $buayKapali = (bool) preg_match('/<label class="rp-kapali"><input type="radio" name="donem" value="buay" disabled aria-describedby="rapor-pdf-buay">/', $o);
    $eq('panel formu: "Bu ay" yalnız ayın 1–7\'sinde devre dışı ve nedeni yazılı (Donem::coz ile aynı karar; bugün ' . $bugun . ')', [$buayKapali,
        str_contains($o, 'id="rapor-pdf-buay"'), $rpBuayHata === '' || str_contains($duz, '“Bu ay” şu an seçilemez: ' . e($rpBuayHata)),
        (bool) preg_match('/value="buay"[^>]*>/', $o)], [$rpBuayHata !== '', $rpBuayHata !== '', true, true]);
    [$k, $o] = $rpIstek('/arama-kayitlari', 'seo');
    $eq('panel arama kayıtları (SEO sorumlusu): PDF rapor bölümü var, genel rapor düğmesi YOK (iki izin gerekir)', [$k, str_contains($o, 'id="rapor-pdf"'),
        str_contains($o, 'action="' . path($rpYon . '/arama-kayitlari/rapor-pdf') . '"'), str_contains($o, 'genel-rapor-pdf'), str_contains($o, 'name="kaynak" value="arama-kayitlari"')],
        [200, true, true, false, true]);
    [$k, $o] = $rpIstek('/arama-kayitlari', 'h');
    $eq('panel arama kayıtları (tam yönetici): genel rapor düğmesi var; form [data-liste-sonuc] dışında', [$k, str_contains($o, 'genel-rapor-pdf'),
        strpos($o, 'id="rapor-pdf"') > strpos($o, 'data-liste-sonuc')], [200, true, true]);
    $rpN5 = 'Aynı kişiye aynı dönemi kapsayan çok sayıda (örtüşen) rapor vermeyin; birlikte değerlendirilince küçük sayılar daraltılabilir.';
    [, $oz] = $rpIstek('/ziyaretciler', 'h');
    [, $oa] = $rpIstek('/arama-kayitlari', 'seo');
    $eq('n5 panel notu (örtüşen raporlar): Ziyaretçiler ve Arama kayıtları rapor kutusunda (tek parça), birer kez', [substr_count($oz, $rpN5), substr_count($oa, $rpN5),
        substr_count($o, $rpN5)], [1, 1, 1]);
    [$k, $o] = $rpIstek('/ziyaretciler', 'h', [RaporController::GIRDI => ['donem' => 'ozel', 'bas' => '2026-11-01', 'bit' => '2099-01-01', 'hata' => 'PDF rapor indirilemedi: Bitiş tarihi en geç dün olabilir (rapor bugünü içermez).', 'tur' => 'ziyaretci']]);
    $eq('panel: hatalı dönemden dönüşte uyarı formun yanında (role=alert) ve girilen değerler korunur', [$k, (bool) preg_match('/role="alert">PDF rapor indirilemedi: Bitiş tarihi en geç dün olabilir \(rapor bugünü içermez\)\./', $o),
        str_contains($o, 'value="ozel" checked'), str_contains($o, 'name="bas" value="2026-11-01"'), str_contains($o, 'name="bit" value="2099-01-01"')], [200, true, true, true, true]);
} finally {
    @unlink($rpScript);
    $rpBosalt();
    foreach (array_diff($rpAktarilan(), $rpAktarilanOnce) as $a) {
        $db->query('DELETE FROM ' . Depo::AKTARILAN . ' WHERE anahtar = ?', [$a]);
    }
    foreach (glob(Kayit::dizin() . '/kuyruk-*') ?: [] as $f) {
        @unlink($f);
    }
    $db->query("DELETE FROM audit_log WHERE admin_id IN (" . implode(',', array_map('intval', $rpId)) . ')');
    $db->query('DELETE FROM admins WHERE id IN (' . implode(',', array_map('intval', $rpId)) . ')');
}
