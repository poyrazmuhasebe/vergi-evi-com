<?php
declare(strict_types=1);

/**
 * Panel → Yardım penceresi (App\Controllers\Admin\AsistanController, App\Core\Asistan\Panel): düğüm kaydı (mesaj, seçenek ekle/sil/sırala,
 * tür + hedef doğrulama, anahtar değişmez, zorunlu düğüm kapatılamaz/silinemez, kullanılan düğüm silinemez), niyet kaydı (satır satır ifade,
 * düğüm, öncelik, aktif), kayıttan sonra niyet dizininin yenilenmesi, anlaşılamayan soruyu niyete ekleme, olay özeti; uçlar: yetki (icerik
 * izni; seo rolü giremez), CSRF, işlem kaydı, "Bu soruyu dene" (sayaç yazmaz), menü bağlantısı.
 * Kendi 'tp-' önekli kayıtlarıyla çalışır ve sonunda siler. dev/test-araclar.php yükler ($eq).
 */

use App\Core\Asistan\Eslestirici;
use App\Core\Asistan\Kayit;
use App\Core\Asistan\Panel;
use App\Core\Asistan\Veri;
use App\Core\Config;
use App\Core\Database;

if (!Config::isTest()) {
    return;
}
$db = Database::instance();
$tpTemizle = static function () use ($db): void {
    $db->query("DELETE FROM asistan_secenek WHERE dugum_id IN (SELECT id FROM asistan_dugum WHERE anahtar LIKE 'tp-%')");
    $db->query("DELETE FROM asistan_dugum WHERE anahtar LIKE 'tp-%'");
    $db->query("DELETE FROM asistan_niyet WHERE anahtar LIKE 'tp-%'");
    $db->query("DELETE FROM asistan_bulunamayan WHERE metin LIKE 'tp %'");
    $db->query("DELETE FROM asistan_olay WHERE dugum_anahtar LIKE 'tp-%'");
    Veri::gecersiz();
};
$tpHata = static function (callable $f): string {
    try {
        $f();
        return '';
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
};
$tpTemizle();
if (!$db->value("SELECT 1 FROM asistan_dugum WHERE anahtar = 'baslangic'")) {
    // İçerik dosyası olmayan kurulumda da zorunlu düğüm kuralları sınansın
    Panel::dugumKaydet($db, null, ['anahtar' => 'baslangic', 'mesajlar' => ['Merhaba'], 'aktif' => '1']);
}

try {
    // ---------------------------------------------------------------- düğüm kaydı
    $eq('asistan panel: geçersiz anahtar / boş mesaj / yinelenen', [
        $tpHata(fn () => Panel::dugumKaydet($db, null, ['anahtar' => 'TP Büyük', 'mesajlar' => ['x']])) !== '',
        $tpHata(fn () => Panel::dugumKaydet($db, null, ['anahtar' => 'tp-bos', 'mesajlar' => ['', '  ']])),
        $tpHata(fn () => Panel::dugumKaydet($db, null, ['anahtar' => 'baslangic', 'mesajlar' => ['x']])),
    ], [true, 'En az bir mesaj yazın.', 'Bu anahtarla bir düğüm zaten var.']);
    $hedefId = Panel::dugumKaydet($db, null, ['anahtar' => 'tp-hedef', 'mesajlar' => ['Hedef düğüm'], 'aktif' => '1']);
    $id = Panel::dugumKaydet($db, null, ['anahtar' => 'tp-kaynak', 'mesajlar' => ['Birinci', '', 'İkinci'], 'aktif' => '1', 'sira' => 5, 'secenekler' => [
        ['etiket' => 'Sonra', 'tur' => 'baglanti', 'hedef' => '/araclar/kdv-hesaplama#sss-1', 'sira' => 30],
        ['etiket' => 'Önce', 'tur' => 'dugum', 'hedef' => 'tp-hedef', 'sira' => 10],
        ['etiket' => '', 'tur' => 'baglanti', 'hedef' => ''],
        ['etiket' => 'Silinecek', 'tur' => 'cozuldu', 'hedef' => '', 'sil' => '1'],
        ['etiket' => 'Yazın', 'tur' => 'whatsapp', 'hedef' => 'Kaynak düğümden', 'sira' => 20],
        ['etiket' => 'Bitti', 'tur' => 'cozuldu', 'hedef' => 'yok sayılır', 'sira' => 40],
    ]]);
    $eq('asistan panel: düğüm eklenir; boş mesaj/satır ve silinen seçenek atlanır, seçenekler sıralanır', [Panel::mesajlar((string) $db->value('SELECT mesajlar FROM asistan_dugum WHERE id = ?', [$id])),
        array_map(static fn ($s) => [$s['etiket'], $s['tur'], $s['hedef'], $s['sira']], Panel::secenekler($db, $id))],
        [['Birinci', 'İkinci'], [['Önce', 'dugum', 'tp-hedef', 10], ['Yazın', 'whatsapp', 'Kaynak düğümden', 20], ['Sonra', 'baglanti', '/araclar/kdv-hesaplama#sss-1', 30], ['Bitti', 'cozuldu', '', 40]]]);
    $d = $db->fetch('SELECT * FROM asistan_dugum WHERE id = ?', [$id]);
    $eq('asistan panel: seçenek doğrulaması (olmayan düğüm, dış bağlantı, //, bilinmeyen tür, boş etiket)', [
        $tpHata(fn () => Panel::dugumKaydet($db, $d, ['mesajlar' => ['x'], 'secenekler' => [['etiket' => 'A', 'tur' => 'dugum', 'hedef' => 'tp-yok']]])),
        $tpHata(fn () => Panel::dugumKaydet($db, $d, ['mesajlar' => ['x'], 'secenekler' => [['etiket' => 'A', 'tur' => 'baglanti', 'hedef' => 'https://ornek.com']]])),
        $tpHata(fn () => Panel::dugumKaydet($db, $d, ['mesajlar' => ['x'], 'secenekler' => [['etiket' => 'A', 'tur' => 'baglanti', 'hedef' => '//ornek.com']]])) !== '',
        $tpHata(fn () => Panel::dugumKaydet($db, $d, ['mesajlar' => ['x'], 'secenekler' => [['etiket' => 'A', 'tur' => 'telefon', 'hedef' => '1']]])),
        $tpHata(fn () => Panel::dugumKaydet($db, $d, ['mesajlar' => ['x'], 'secenekler' => [['etiket' => '', 'tur' => 'baglanti', 'hedef' => '/x']]])),
    ], ['1. seçeneğin hedef düğümü ("tp-yok") yok.', '1. seçenek geçersiz: bağlantı "/" ile başlayan site içi bir adres olmalı (ör. /araclar/kdv-hesaplama).', true,
        '1. seçeneğin türü geçersiz.', '1. seçenek geçersiz: etiket boş.']);
    $eq('asistan panel: hatalı kayıt var olan seçenekleri bozmaz', count(Panel::secenekler($db, $id)), 4);
    Panel::dugumKaydet($db, $d, ['anahtar' => 'tp-yeni-ad', 'mesajlar' => ['Güncel'], 'aktif' => '0', 'secenekler' => [['etiket' => 'Tek', 'tur' => 'cozuldu', 'hedef' => '']]]);
    $eq('asistan panel: güncellemede anahtar değişmez, seçenekler yenilenir', [$db->value('SELECT anahtar FROM asistan_dugum WHERE id = ?', [$id]),
        (int) $db->value('SELECT aktif FROM asistan_dugum WHERE id = ?', [$id]), array_column(Panel::secenekler($db, $id), 'etiket')], ['tp-kaynak', 0, ['Tek']]);
    $bas = $db->fetch("SELECT * FROM asistan_dugum WHERE anahtar = 'baslangic'");
    $eq('asistan panel: zorunlu düğüm kapatılamaz ve silinemez', [
        $tpHata(fn () => Panel::dugumKaydet($db, $bas, ['mesajlar' => ['x'], 'aktif' => '0'])) !== '', $tpHata(fn () => Panel::dugumSil($db, $bas)) !== ''], [true, true]);

    // Kullanılan düğüm silinemez
    Panel::dugumKaydet($db, $db->fetch('SELECT * FROM asistan_dugum WHERE id = ?', [$id]), ['mesajlar' => ['Güncel'], 'aktif' => '1',
        'secenekler' => [['etiket' => 'Hedefe', 'tur' => 'dugum', 'hedef' => 'tp-hedef']]]);
    $hedef = $db->fetch('SELECT * FROM asistan_dugum WHERE id = ?', [$hedefId]);
    $eq('asistan panel: seçenekle gidilen düğüm silinemez', str_contains($tpHata(fn () => Panel::dugumSil($db, $hedef)), 'tp-kaynak'), true);

    // ---------------------------------------------------------------- niyet kaydı
    $eq('asistan panel: niyet doğrulaması', [
        $tpHata(fn () => Panel::niyetKaydet($db, null, ['anahtar' => 'tp-n', 'ifadeler' => "\n  \n", 'dugum' => 'tp-hedef'])),
        $tpHata(fn () => Panel::niyetKaydet($db, null, ['anahtar' => 'tp-n', 'ifadeler' => 'x', 'dugum' => 'tp-yok'])),
        $tpHata(fn () => Panel::niyetKaydet($db, null, ['anahtar' => 'tp-n', 'ifadeler' => str_repeat('a', 121), 'dugum' => 'tp-hedef'])) !== '',
    ], ['En az bir ifade yazın (her satıra bir ifade).', 'Hedef düğüm seçin.', true]);
    $eq('asistan panel: yeni niyet öncesi soru eşleşmez', Eslestirici::niyetBul('zümrüt kuşu yuvası')['niyet'] ?? null, null);
    $nid = Panel::niyetKaydet($db, null, ['anahtar' => 'tp-n', 'ifadeler' => "zümrüt kuşu yuvası\r\n  zümrüt kuşu yuvası \n\nzumrut kusu", 'dugum' => 'tp-hedef',
        'oncelik' => 50, 'aktif' => '1']);
    $n = $db->fetch('SELECT * FROM asistan_niyet WHERE id = ?', [$nid]);
    $eq('asistan panel: ifadeler satır satır, yinelenen/boş atlanır; öncelik -9…9', [$n['ifadeler'], (int) $n['oncelik']], ["zümrüt kuşu yuvası\nzumrut kusu", 9]);
    $eq('asistan panel: kayıttan sonra niyet dizini yenilenir', Eslestirici::niyetBul('zümrüt kuşu yuvası nerede')['niyet'] ?? null, 'tp-n');
    $eq('asistan panel: hedef düğümün niyeti varken silinemez', str_contains($tpHata(fn () => Panel::dugumSil($db, $hedef)), 'tp-n'), true);
    Panel::niyetKaydet($db, $n, ['anahtar' => 'baska', 'ifadeler' => 'zümrüt', 'dugum' => 'tp-hedef', 'oncelik' => 0, 'aktif' => '0']);
    Veri::yeniIstek();
    $eq('asistan panel: kapatılan niyet eşleşmez, anahtar değişmez', [Eslestirici::niyetBul('zümrüt kuşu')['niyet'] ?? null,
        $db->value('SELECT anahtar FROM asistan_niyet WHERE id = ?', [$nid])], [null, 'tp-n']);
    Panel::niyetKaydet($db, $db->fetch('SELECT * FROM asistan_niyet WHERE id = ?', [$nid]), ['ifadeler' => 'zümrüt kuşu', 'dugum' => 'tp-hedef', 'aktif' => '1']);

    // ---------------------------------------------------------------- anlaşılamayan soruyu niyete ekleme
    $db->insert('asistan_bulunamayan', ['metin' => 'tp yakut serçe', 'sayi' => 3, 'ilk_gorulme' => date('Y-m-d'), 'son_gorulme' => date('Y-m-d')]);
    $bid = (int) $db->value("SELECT id FROM asistan_bulunamayan WHERE metin = 'tp yakut serçe'");
    $eq('asistan panel: bulunamayan → niyet ifadesi, kayıt silinir, dizin yenilenir', [Panel::bulunamayaniEkle($db, $bid, $nid),
        $db->value('SELECT ifadeler FROM asistan_niyet WHERE id = ?', [$nid]), (int) $db->value('SELECT COUNT(*) FROM asistan_bulunamayan WHERE id = ?', [$bid]),
        Eslestirici::niyetBul('tp yakut serçe')['niyet'] ?? null], [true, "zümrüt kuşu\ntp yakut serçe", 0, 'tp-n']);
    $db->insert('asistan_bulunamayan', ['metin' => 'tp yakut serçe', 'sayi' => 1, 'ilk_gorulme' => date('Y-m-d'), 'son_gorulme' => date('Y-m-d')]);
    $bid = (int) $db->value("SELECT id FROM asistan_bulunamayan WHERE metin = 'tp yakut serçe'");
    $eq('asistan panel: ifade zaten varsa yalnız kayıt silinir; olmayan kayıt hata', [Panel::bulunamayaniEkle($db, $bid, $nid),
        $tpHata(fn () => Panel::bulunamayaniEkle($db, $bid, $nid))], [false, 'Kayıt bulunamadı (silinmiş olabilir).']);

    // ---------------------------------------------------------------- olay özeti
    $db->query("DELETE FROM asistan_olay WHERE gun >= ?", [date('Y-m-d', strtotime('-40 days'))]);
    Kayit::olay('tp-kaynak', 'whatsapp');
    Kayit::olay('tp-kaynak', 'whatsapp');
    Kayit::olay('tp-hedef', 'whatsapp');
    Kayit::olay('tp-hedef', 'baglanti');
    $db->insert('asistan_olay', ['gun' => date('Y-m-d', strtotime('-31 days')), 'dugum_anahtar' => 'tp-hedef', 'olay' => 'whatsapp', 'sayi' => 50]);
    $oz = Panel::olayOzeti($db, 30);
    $eq('asistan panel: olay özeti (30 gün; eskisi sayılmaz)', [$oz['toplam']['whatsapp'], $oz['toplam']['baglanti'], $oz['toplam']['acildi'], $oz['whatsapp']],
        [3, 1, 0, [['dugum' => 'tp-kaynak', 'sayi' => 2], ['dugum' => 'tp-hedef', 'sayi' => 1]]]);

    // ---------------------------------------------------------------- uçlar (ayrı süreç, oturum açılmış yönetici)
    if ($db->driver() === 'mysql') {
        $root = dirname(__DIR__, 2);
        $adminYol = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
        $yeni = static fn (string $rol): int => $db->insert('admins', ['username' => 'test_tp_' . $rol . getmypid(), 'name' => 'Test', 'email' => 'tp@example.com',
            'password_hash' => password_hash('Asistan-Panel-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0,
            'created_at' => Database::now()]);
        $tpId = ['icerik' => $yeni('icerik'), 'seo' => $yeni('seo')];
        $script = sys_get_temp_dir() . '/tp-istek-' . getmypid() . '.php';
        file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "tp-testi";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "tp-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST" && $o["csrf"]) { $_POST["_csrf"] = "deneme-belirteci"; }
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code() . "\n@@FLASH:" . (string) ($_SESSION["_flash"]["msg"]["text"] ?? ""); session_destroy(); });
require ' . var_export($root . '/index.php', true) . ';
');
        $istek = static function (string $m, string $u, array $p = [], string $kim = 'icerik', bool $csrf = true) use ($script, $tpId, $adminYol): array {
            $j = $script . '.json';
            file_put_contents($j, json_encode(['m' => $m, 'u' => $adminYol . $u, 'p' => (object) $p, 'admin' => $tpId[$kim], 'csrf' => $csrf]));
            $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
            $out = (string) shell_exec($cmd);
            @unlink($j);
            $kod = preg_match('/\n@@KOD:(\d+)\n@@FLASH:(.*)$/s', $out, $mm) ? (int) $mm[1] : 0;
            return [$kod, $mm ? substr($out, 0, (int) strrpos($out, "\n@@KOD:")) : $out, trim($mm[2] ?? '')];
        };
        $sorun = static fn (string $o): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $o);

        $sayfalar = [];
        foreach (['/asistan', '/asistan/dugumler', '/asistan/dugumler/yeni', '/asistan/dugumler/' . $id, '/asistan/niyetler', '/asistan/niyetler/yeni',
            '/asistan/niyetler/' . $nid, '/asistan/bulunamayan'] as $u) {
            [$k, $o] = $istek('GET', $u);
            $sayfalar[$u] = [$k, $sorun($o)];
        }
        $eq('asistan panel uç: sayfalar açılır (icerik rolü), hata yok', array_values(array_unique(array_map('json_encode', $sayfalar))), [json_encode([200, false])]);
        [$k, $o] = $istek('GET', '/asistan');
        $eq('asistan panel uç: menüde bağlantı ve özet kartları', [str_contains($o, 'href="' . $adminYol . '/asistan"'), str_contains($o, 'Bu soruyu dene')], [true, true]);
        [$k] = $istek('GET', '/asistan', [], 'seo');
        $eq('asistan panel uç: seo rolü giremez', $k === 200, false);

        $bulOnce = (int) $db->value('SELECT COUNT(*) FROM asistan_bulunamayan');
        [, $o] = $istek('GET', '/asistan?q=' . rawurlencode('zümrüt kuşu') . '&d=tp-kaynak');
        [, $o2] = $istek('GET', '/asistan?q=' . rawurlencode('qxzv plorkt bambam'));
        $eq('asistan panel uç: "Bu soruyu dene" niyeti/puanı gösterir, sayaca yazmaz', [str_contains($o, 'tp-n'), str_contains($o, 'puan'), str_contains($o2, 'Anlaşılamadı'),
            (int) $db->value('SELECT COUNT(*) FROM asistan_bulunamayan')], [true, true, true, $bulOnce]);

        [$k, , $fl] = $istek('POST', '/asistan/dugumler/yeni', ['anahtar' => 'tp-uc', 'mesajlar' => ['Uçtan eklendi', ''], 'aktif' => '1', 'sira' => '7',
            'secenekler' => [['etiket' => 'Hedef', 'tur' => 'dugum', 'hedef' => 'tp-hedef', 'sira' => '10'], ['etiket' => '', 'tur' => 'baglanti', 'hedef' => '', 'sira' => '']]]);
        $ucId = (int) $db->value("SELECT id FROM asistan_dugum WHERE anahtar = 'tp-uc'");
        $eq('asistan panel uç: düğüm POST → yönlendirme, kayıt, işlem kaydı', [$k, $fl, $ucId > 0, count(Panel::secenekler($db, $ucId)),
            $db->value("SELECT detail FROM audit_log WHERE action = 'asistan_dugum_kaydet' ORDER BY id DESC LIMIT 1")], [302, 'Düğüm kaydedildi.', true, 1, 'tp-uc']);
        [$k, $o] = $istek('POST', '/asistan/dugumler/' . $ucId, ['mesajlar' => ['x'], 'aktif' => '1', 'secenekler' => [['etiket' => 'Dış', 'tur' => 'baglanti', 'hedef' => 'http://x.com']]]);
        $eq('asistan panel uç: hatalı POST formu hata iletisiyle yeniden gösterir, girilen değer korunur', [$k, str_contains($o, 'site içi bir adres'), str_contains($o, 'http://x.com'),
            count(Panel::secenekler($db, $ucId))], [200, true, true, 1]);
        [$k] = $istek('POST', '/asistan/dugumler/' . $ucId, ['_action' => 'delete'], 'icerik', false);
        $eq('asistan panel uç: CSRF belirteçsiz POST reddedilir', [$k, (int) $db->value('SELECT COUNT(*) FROM asistan_dugum WHERE id = ?', [$ucId])], [419, 1]);
        [$k, , $fl] = $istek('POST', '/asistan/dugumler/' . $ucId, ['_action' => 'delete']);
        $eq('asistan panel uç: düğüm silinir', [$k, $fl, (int) $db->value('SELECT COUNT(*) FROM asistan_dugum WHERE id = ?', [$ucId]),
            $db->value("SELECT detail FROM audit_log WHERE action = 'asistan_dugum_sil' ORDER BY id DESC LIMIT 1")], [302, 'Düğüm silindi.', 0, 'tp-uc']);

        [$k, , $fl] = $istek('POST', '/asistan/niyetler/yeni', ['anahtar' => 'tp-uc-n', 'ifadeler' => "lacivert baykuş\nlacivert", 'dugum' => 'tp-hedef', 'oncelik' => '2', 'aktif' => '1']);
        $eq('asistan panel uç: niyet POST, işlem kaydı', [$k, $fl, $db->value("SELECT ifadeler FROM asistan_niyet WHERE anahtar = 'tp-uc-n'"),
            $db->value("SELECT detail FROM audit_log WHERE action = 'asistan_niyet_kaydet' ORDER BY id DESC LIMIT 1")],
            [302, 'Niyet kaydedildi.', "lacivert baykuş\nlacivert", 'tp-uc-n → tp-hedef']);

        $db->insert('asistan_bulunamayan', ['metin' => 'tp mor kirpi', 'sayi' => 2, 'ilk_gorulme' => date('Y-m-d'), 'son_gorulme' => date('Y-m-d')]);
        $db->insert('asistan_bulunamayan', ['metin' => 'tp gri tilki', 'sayi' => 1, 'ilk_gorulme' => date('Y-m-d'), 'son_gorulme' => date('Y-m-d')]);
        [, $o] = $istek('GET', '/asistan/bulunamayan');
        $eq('asistan panel uç: anlaşılamayanlar sayıya göre listelenir', strpos($o, 'tp mor kirpi') !== false && strpos($o, 'tp mor kirpi') < strpos($o, 'tp gri tilki'), true);
        $b1 = (int) $db->value("SELECT id FROM asistan_bulunamayan WHERE metin = 'tp mor kirpi'");
        $b2 = (int) $db->value("SELECT id FROM asistan_bulunamayan WHERE metin = 'tp gri tilki'");
        [$k, , $fl] = $istek('POST', '/asistan/bulunamayan/' . $b1 . '/ekle', ['niyet_id' => (string) $nid]);
        [$k2, , $fl2] = $istek('POST', '/asistan/bulunamayan/' . $b2 . '/sil');
        $eq('asistan panel uç: tek tıkla niyete ekle / sil', [$k, $fl, str_contains((string) $db->value('SELECT ifadeler FROM asistan_niyet WHERE id = ?', [$nid]), 'tp mor kirpi'),
            $k2, $fl2, (int) $db->value("SELECT COUNT(*) FROM asistan_bulunamayan WHERE metin LIKE 'tp %'"),
            $db->value("SELECT detail FROM audit_log WHERE action = 'asistan_ifade_ekle' ORDER BY id DESC LIMIT 1")],
            [302, '"tp mor kirpi" ifadesi "tp-n" niyetine eklendi.', true, 302, 'Kayıt silindi.', 0, 'tp-n ← tp mor kirpi']);
        [$k, , $fl] = $istek('POST', '/asistan/bulunamayan/' . $b1 . '/ekle', ['niyet_id' => '0']);
        $eq('asistan panel uç: olmayan kayıt → hata iletisi', [$k, $fl], [302, 'Kayıt bulunamadı (silinmiş olabilir).']);

        $db->query("DELETE FROM admins WHERE username LIKE 'test_tp_%'");
        @unlink($script);
    }
} finally {
    $tpTemizle();
}
