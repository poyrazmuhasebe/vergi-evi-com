<?php
declare(strict_types=1);

/**
 * Panel → Arama kayıtları (App\Controllers\Admin\AramaKayitlariController, App\Core\Arama\Gunluk): sayfalama ve sayfa boyu, tarih
 * aralığı / yüzey / sonuçsuz / akıllı arama süzgeçleri, sıralama, özet kartları, CSV (formül enjeksiyonu kaçışı), silme türleri
 * (tek, seçili, aralık, tümü) + onay adımı + CSRF + yetki + işlem kaydı. Yalnız MySQL/MariaDB test veritabanında; her istek ayrı
 * PHP sürecinde index.php ile (dev/tests/_panel_liste.php kalıbı). dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Core\Arama\Gunluk;
use App\Core\Config;
use App\Core\Database;

$eq('arama kayıtları: tarih aralıkları (bugün dahil)', [Gunluk::tarihler(['aralik' => 'bugun'])[0], Gunluk::tarihler(['aralik' => '7'])[0],
    Gunluk::tarihler(['aralik' => 'ozel', 'bas' => '2026-01-01', 'bit' => '2026-01-31'])], [date('Y-m-d'), date('Y-m-d', strtotime('-6 days')), ['2026-01-01', '2026-01-31']]);

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

$db = Database::instance();
$root = dirname(__DIR__, 2);
$admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$yeni = static fn (string $rol): int => $db->insert('admins', ['username' => 'test_ak_' . $rol . getmypid(), 'name' => 'Test', 'email' => 'test@example.com',
    'password_hash' => password_hash('Arama-Kayit-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$akId = ['admin' => $yeni('admin'), 'seo' => $yeni('seo'), 'icerik' => $yeni('icerik')];
$script = sys_get_temp_dir() . '/ak-istek-' . getmypid() . '.php';
file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "ak-testi";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "ak-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST" && $o["csrf"]) { $_POST["_csrf"] = "deneme-belirteci"; }
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export($root . '/index.php', true) . ';
');
$istek = static function (string $m, string $u, array $p = [], array $o = []) use ($script, $akId, $admin): array {
    $j = $script . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $admin . $u, 'p' => $p, 'admin' => $akId[$o['kim'] ?? 'admin'], 'csrf' => $o['csrf'] ?? true]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m2) ? (int) $m2[1] : 0;
    return [$kod, (string) preg_replace('/\n@@KOD:\d+\s*$/', '', $out)];
};
$sorun = static fn (string $o): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $o);
$secimler = static function (string $o): array {
    preg_match_all('/name="sorgular\[\]" value="([^"]*)"/', $o, $m);
    return array_map(static fn ($v) => html_entity_decode($v, ENT_QUOTES, 'UTF-8'), $m[1]);
};
$adet = static fn (string $where = '1 = 1', array $p = []): int => (int) $db->value('SELECT COUNT(*) FROM arama_kayitlari WHERE ' . $where, $p);
$sonSil = static fn (): string => (string) $db->value("SELECT detail FROM audit_log WHERE action = 'arama_kayit_sil' ORDER BY id DESC LIMIT 1");

try {
    $db->query('DELETE FROM arama_kayitlari');
    $bugun = date('Y-m-d');
    $ekle = static fn (string $gun, string $yuzey, string $sorgu, int $sonuc, int $sayac) => $db->insert('arama_kayitlari',
        ['gun' => $gun, 'yuzey' => $yuzey, 'sorgu' => $sorgu, 'sonuc' => $sonuc, 'sayac' => $sayac]);
    for ($i = 0; $i < 60; $i++) {
        $ekle($bugun, 'sayfa', sprintf('ak deneme %02d', $i), 2, $i + 1);
    }
    for ($i = 1; $i <= 5; $i++) {
        $ekle(date('Y-m-d', strtotime('-40 days')), 'sayfa', 'ak eski ' . $i, 1, 1);
    }
    $ekle($bugun, 'oneri', 'ak sonucsuz a', 0, 3);
    $ekle($bugun, 'oneri', 'ak sonucsuz b', 0, 2);
    foreach (['=cmd|1', '+toplam', '-eksi', '@at', '<script>alert(1)</script>', 'katma değer iadesi'] as $s) {
        $ekle($bugun, 'sayfa', $s, 1, 1);
    }
    // Bugün: 60 + 2 + 6 = 68 tekil; 90 gün: 73

    // ---------- Liste, sayfalama, sayfa boyu ----------
    [$k, $o] = $istek('GET', '/arama-kayitlari');
    $eq('arama kayıtları: varsayılan (30 gün, 25/sayfa) sayfalama ve kartlar', [$k, $sorun($o), str_contains($o, 'Sayfa 1 / 3'), count($secimler($o)),
        str_contains($o, '<strong>68</strong>'), str_contains($o, 'Sonuçsuz oranı'), str_contains($o, 'En çok aranan 10'), str_contains($o, 'Tümünü sil')],
        [200, false, true, 25, true, true, true, true]);
    [, $o] = $istek('GET', '/arama-kayitlari?sayfa=3');
    $eq('arama kayıtları: 3. sayfa 18 satır', [count($secimler($o)), str_contains($o, 'Sayfa 3 / 3')], [18, true]);
    [, $o] = $istek('GET', '/arama-kayitlari?boyut=50&sayfa=2');
    $eq('arama kayıtları: 50/sayfa, bağlantılar boyutu korur', [count($secimler($o)), str_contains($o, 'Sayfa 2 / 2'), str_contains($o, 'boyut=50')], [18, true, true]);
    [, $o] = $istek('GET', '/arama-kayitlari?boyut=100&sayfa=9');
    $eq('arama kayıtları: 100/sayfa tek sayfa; aşan sayfa çekilir', [count($secimler($o)), str_contains($o, 'Sayfa 1 /')], [68, false]);
    [, $o] = $istek('GET', '/arama-kayitlari?boyut=7');
    $eq('arama kayıtları: geçersiz sayfa boyu → 25', count($secimler($o)), 25);

    // ---------- Süzgeçler ----------
    $say = static function (string $u) use ($istek): int {
        [, $o] = $istek('GET', '/arama-kayitlari?boyut=100&' . $u);
        preg_match_all('/name="sorgular\[\]"/', $o, $m);
        return count($m[0]);
    };
    $eski = date('Y-m-d', strtotime('-45 days'));
    $eq('arama kayıtları: aralık (bugün/7/90/özel/eski ?gun=), yüzey, sonuçsuz', [$say('aralik=bugun'), $say('aralik=7'), $say('aralik=90'),
        $say('aralik=ozel&bas=' . $eski . '&bit=' . date('Y-m-d', strtotime('-35 days'))), $say('bas=' . $eski . '&bit=' . date('Y-m-d', strtotime('-35 days'))),
        $say('gun=90'), $say('yuzey=oneri'), $say('yuzey=sayfa'), $say('sonucsuz=1'), $say('aralik=ozel&bas=2026-13-40')], [68, 68, 73, 5, 5, 73, 2, 66, 2, 73]);
    [, $o] = $istek('GET', '/arama-kayitlari?q=' . rawurlencode('kdv'));
    $eq('arama kayıtları: akıllı arama ("kdv" → "katma değer iadesi", vurgulu)', [$secimler($o), str_contains($o, '<mark>katma</mark>')], [['katma değer iadesi'], true]);
    $eq('arama kayıtları: arama + sonuçsuz + yazım hatası', [$say('q=deneme'), $say('q=sonucsuz&sonucsuz=1'), $say('q=denemee'), $say('q=zzqxwv')], [60, 2, 60, 0]);

    // ---------- Sıralama ----------
    [, $o] = $istek('GET', '/arama-kayitlari?boyut=100&aralik=90');
    $adetSira = $secimler($o);
    [, $o] = $istek('GET', '/arama-kayitlari?boyut=100&aralik=90&sira=son');
    $sonSira = $secimler($o);
    [, $o] = $istek('GET', '/arama-kayitlari?boyut=100&aralik=90&sira=sorgu&q=deneme');
    $sorguSira = $secimler($o);
    $eq('arama kayıtları: sıralama (sayı, son tarih, sorgu)', [$adetSira[0], str_starts_with((string) end($sonSira), 'ak eski'), $sorguSira[0], $sorguSira[59]],
        ['ak deneme 59', true, 'ak deneme 00', 'ak deneme 59']);

    // ---------- XSS ----------
    [, $o] = $istek('GET', '/arama-kayitlari?q=' . rawurlencode('<script>alert(1)</script>'));
    $eq('arama kayıtları: sorgu ve arama kutusu kaçışlı', [str_contains($o, '<script>alert(1)'), str_contains($o, '&lt;script&gt;')], [false, true]);

    // ---------- CSV ----------
    [, $o] = $istek('GET', '/arama-kayitlari/disa-aktar?aralik=bugun&sira=sorgu');
    // Yalnız CSV satırları (alt süreç çıktısının sonundaki çıkış kodu işareti sayılmaz)
    $csv = static fn (string $o): array => array_values(array_filter(explode("\r\n", $o), static fn ($s) => str_starts_with(ltrim($s, "\xEF\xBB\xBF"), '"')));
    $satirlar = $csv($o);
    $eq('arama kayıtları CSV: süzgeçli satırlar, formül hücreleri kaçışlı', [count($satirlar), str_contains($o, "\"'=cmd|1\""), str_contains($o, "\"'+toplam\""),
        str_contains($o, "\"'-eksi\""), str_contains($o, "\"'@at\""), (bool) preg_match('/(^|;|\n)"[=+\-@]/', $o)], [69, true, true, true, true, false]);
    [, $o] = $istek('GET', '/arama-kayitlari/disa-aktar?sonucsuz=1');
    $eq('arama kayıtları CSV: yalnız sonuçsuz', count($csv($o)), 3);

    // ---------- Silme: tek ----------
    $kapsam = ['aralik' => '30'];
    [$k, $o] = $istek('POST', '/arama-kayitlari/sil', $kapsam + ['tur' => 'secili', 'tek' => 'ak deneme 00'], ['kim' => 'seo']);
    $eq('sil tek: onaysız → onay sayfası, silinmez', [$k, $sorun($o), str_contains($o, 'Evet, 1 kaydı sil'), $adet('sorgu = ?', ['ak deneme 00'])], [200, false, true, 1]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', $kapsam + ['tur' => 'secili', 'sorgular' => ['ak deneme 00'], 'onay' => '1'], ['kim' => 'seo']);
    $eq('sil tek: onaylı (SEO sorumlusu) → silinir, işlem kaydı', [$k, $adet('sorgu = ?', ['ak deneme 00']), str_contains($sonSil(), '1 arama kaydı silindi')], [302, 0, true]);

    // ---------- Silme: seçili ----------
    [$k, $o] = $istek('POST', '/arama-kayitlari/sil', $kapsam + ['tur' => 'secili', 'sorgular' => ['ak deneme 01', 'ak deneme 02']]);
    $eq('sil seçili: onay sayfası 2 kayıt', [$k, str_contains($o, 'Evet, 2 kaydı sil'), str_contains($o, 'name="sorgular[]" value="ak deneme 02"')], [200, true, true]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', $kapsam + ['tur' => 'secili', 'sorgular' => ['ak deneme 01', 'ak deneme 02'], 'onay' => '1']);
    $eq('sil seçili: onaylı → 2 silinir', [$k, $adet("sorgu IN ('ak deneme 01', 'ak deneme 02')"), str_contains($sonSil(), '2 arama kaydı silindi')], [302, 0, true]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', $kapsam + ['tur' => 'secili', 'onay' => '1']);
    $eq('sil seçili: seçim yoksa yönlendirme, silinmez', [$k, $adet()], [302, 70]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', ['aralik' => 'bugun', 'tur' => 'secili', 'sorgular' => ['ak eski 1'], 'onay' => '1']);
    $eq('sil seçili: süzgeç dışı (eski) kayıt silinmez', [$k, $adet('sorgu = ?', ['ak eski 1'])], [302, 1]);

    // ---------- CSRF ve yetki ----------
    [$k] = $istek('POST', '/arama-kayitlari/sil', $kapsam + ['tur' => 'secili', 'sorgular' => ['ak deneme 03'], 'onay' => '1'], ['csrf' => false]);
    $eq('sil: CSRF belirteci yok → reddedilir', [$k, $adet('sorgu = ?', ['ak deneme 03'])], [419, 1]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', $kapsam + ['tur' => 'secili', 'sorgular' => ['ak deneme 03'], 'onay' => '1'], ['kim' => 'icerik']);
    $eq('sil: arama kaydı izni olmayan (içerik) reddedilir', [in_array($k, [302, 403], true), $adet('sorgu = ?', ['ak deneme 03'])], [true, 1]);
    [$k] = $istek('GET', '/arama-kayitlari', [], ['kim' => 'icerik']);
    $eq('liste: içerik rolü göremez', in_array($k, [302, 403], true), true);
    [$k] = $istek('POST', '/arama-kayitlari/sil', ['aralik' => 'ozel', 'bas' => $eski, 'tur' => 'aralik', 'onay' => '1'], ['kim' => 'seo']);
    $eq('sil aralık: SEO sorumlusu (tam yönetici değil) reddedilir', [in_array($k, [302, 403], true), $adet()], [true, 70]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', ['tur' => 'tumu', 'onay' => '1', 'onay_metni' => 'SİL'], ['kim' => 'seo']);
    $eq('sil tümü: SEO sorumlusu reddedilir', [in_array($k, [302, 403], true), $adet()], [true, 70]);
    [, $o] = $istek('GET', '/arama-kayitlari', [], ['kim' => 'seo']);
    $eq('liste: SEO sorumlusunda toplu silme düğmeleri yok', [str_contains($o, 'Tümünü sil'), str_contains($o, 'Seçili sorguları sil')], [false, true]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', ['tur' => 'bilinmeyen', 'onay' => '1']);
    $eq('sil: geçersiz tür → yönlendirme', [$k, $adet()], [302, 70]);

    // ---------- Silme: aralık (tam yönetici) ----------
    $aralik = ['aralik' => 'ozel', 'bas' => $eski, 'bit' => date('Y-m-d', strtotime('-35 days')), 'tur' => 'aralik'];
    [$k, $o] = $istek('POST', '/arama-kayitlari/sil', $aralik);
    $eq('sil aralık: onay sayfası (5 kayıt, kapsam)', [$k, str_contains($o, 'Evet, 5 kaydı sil'), str_contains($o, 'Seçili aralık')], [200, true, true]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', $aralik + ['onay' => '1']);
    $eq('sil aralık: onaylı → yalnız aralık silinir', [$k, $adet("sorgu LIKE 'ak eski%'"), $adet(), str_contains($sonSil(), '5 arama kaydı silindi (Seçili aralık)')], [302, 0, 65, true]);

    // ---------- Silme: tümü (SİL yazarak) ----------
    [$k, $o] = $istek('POST', '/arama-kayitlari/sil', ['tur' => 'tumu']);
    $eq('sil tümü: onay sayfası, SİL kutusu', [$k, str_contains($o, 'name="onay_metni"'), str_contains($o, 'Evet, 65 kaydı sil')], [200, true, true]);
    [$k, $o] = $istek('POST', '/arama-kayitlari/sil', ['tur' => 'tumu', 'onay' => '1', 'onay_metni' => 'evet']);
    $eq('sil tümü: yanlış onay metni → silinmez', [$k, str_contains($o, 'Onay metni eşleşmedi'), $adet()], [200, true, 65]);
    [$k] = $istek('POST', '/arama-kayitlari/sil', ['tur' => 'tumu', 'onay' => '1', 'onay_metni' => 'sil']);
    $eq('sil tümü: SİL ile → tablo boş, işlem kaydı', [$k, $adet(), str_contains($sonSil(), '65 arama kaydı silindi (Tüm kayıtlar)')], [302, 0, true]);
    [$k, $o] = $istek('GET', '/arama-kayitlari');
    $eq('liste: boş tabloda hata yok', [$k, $sorun($o), str_contains($o, 'Kayıt yok')], [200, false, true]);
} finally {
    @unlink($script);
    $db->query('DELETE FROM arama_kayitlari');
    $db->query("DELETE FROM audit_log WHERE action IN ('arama_kayit_sil', 'arama_kayit_disa_aktar')");
    $db->delete('admins', 'id IN (?, ?, ?)', array_values($akId));
}
