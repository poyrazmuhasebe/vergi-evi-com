<?php
declare(strict_types=1);

/**
 * Panel listeleri ortak akıllı arama testi (dalga AA, 2026-12; App\Core\AdminListe::suz / sqlSuz / vurgu, assets/js/admin-liste.js).
 * Her liste: "kdv" / "KDV" / "kdv hesaplma" (yazım hatası) / "katma değer" (eş anlamlı, ortak sözlük) / "odeme" → "Ödeme"
 * (Türkçe karaktersiz); çok kelimede VE; işlem kaydı ve hata bildirimlerinde sayfalama doğruluğu; SQL ön süzgeç parametreli,
 * vurgu XSS'siz, sorgu uzunluk sınırı; JS eşleşmesi PHP ile aynı (node varsa). dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Core\AdminListe;
use App\Core\Config;
use App\Core\Database;

// ---------- 1) Birim: ortak kural ----------
$paSatir = ['KDV Hesaplama', 'KDV Tevkifatı Hesaplama', 'Katma değer vergisi iadesi', 'Kıdem Tazminatı', 'Kredi Ödeme Planı', 'Gelir vergisi', 'Bağ-Kur primi'];
$paSuz = static fn (string $q, array $rows = []): array => AdminListe::suz($rows ?: $paSatir, $q, static fn ($r) => [$r]);
$eq('panel arama: kdv / KDV / katma değer (eş anlamlı, iki yön)', [$paSuz('kdv'), $paSuz('KDV'), $paSuz('katma değer'), $paSuz('katma deger')], [
    ['KDV Hesaplama', 'KDV Tevkifatı Hesaplama', 'Katma değer vergisi iadesi'], ['KDV Hesaplama', 'KDV Tevkifatı Hesaplama', 'Katma değer vergisi iadesi'],
    ['KDV Hesaplama', 'KDV Tevkifatı Hesaplama', 'Katma değer vergisi iadesi'], ['KDV Hesaplama', 'KDV Tevkifatı Hesaplama', 'Katma değer vergisi iadesi'],
]);
$eq('panel arama: yazım hatası, karaktersiz, büyük harf, kök, VE, birleşik yazım', [$paSuz('kdv hesaplma'), $paSuz('odeme'), $paSuz('ODEME PLANI'),
    $paSuz('kıdem tazminatları'), $paSuz('kdv tevkifat'), $paSuz('bagkur'), $paSuz('kdv-hes')], [
    ['KDV Hesaplama', 'KDV Tevkifatı Hesaplama'], ['Kredi Ödeme Planı'], ['Kredi Ödeme Planı'], ['Kıdem Tazminatı'], ['KDV Tevkifatı Hesaplama'], ['Bağ-Kur primi'], ['KDV Hesaplama', 'KDV Tevkifatı Hesaplama'],
]);
$eq('panel arama: yazım hatası yalnız başka eşleşme yoksa; eski alt dize kuralı korunur; boş sorgu', [
    $paSuz('kira', ['Kira stopajı', 'Kara para']), $paSuz('amortsman', ['Amortisman oranları', 'Kira']), $paSuz('lama'), count($paSuz('  ')), $paSuz('zzqxwv'),
    $paSuz('kdv hesaplma', ['Hesap planı', 'KDV Hesaplama', 'Gelir vergisi']), $paSuz('kdv hesaplma', ['KDV Hesap özeti', 'KDV Hesaplama']), $paSuz('ğ'),
], [['Kira stopajı'], ['Amortisman oranları'], ['KDV Hesaplama', 'KDV Tevkifatı Hesaplama'], 7, [], ['KDV Hesaplama'], ['KDV Hesap özeti', 'KDV Hesaplama'], ['Katma değer vergisi iadesi', 'Gelir vergisi', 'Bağ-Kur primi']]);
$eq('panel arama: sıra korunur (puana göre yeniden dizilmez), anahtarlar sıfırlanır', AdminListe::suz([5 => 'b kdv', 9 => 'a KDV'], 'kdv', static fn ($r) => [$r]), ['b kdv', 'a KDV']);
$eq('panel arama: eslesir() tek satır', [AdminListe::eslesir('katma değer', 'KDV Hesaplama'), AdminListe::eslesir('odeme', 'Ödeme'), AdminListe::eslesir('kdv', 'Gelir vergisi')], [true, true, false]);

// Vurgu: kaçışlı HTML, yalnız <mark>; eş anlamlı terim de vurgulanır
$eq('panel arama: vurgu XSS\'siz', [
    AdminListe::vurgu('<script>alert(1)</script> KDV', 'kdv'),
    AdminListe::vurgu('Katma değer "x"', 'kdv'),
    AdminListe::vurgu('<b>a</b>', ''),
    preg_replace('/<\/?mark>/', '', AdminListe::vurgu('KDV <img src=x onerror=alert(1)>', '<img src=x onerror=alert(1)> kdv')),
], ['&lt;script&gt;alert(1)&lt;/script&gt; <mark>KDV</mark>', '<mark>Katma</mark> <mark>değer</mark> &quot;x&quot;', '&lt;b&gt;a&lt;/b&gt;',
    'KDV &lt;img src=x onerror=alert(1)&gt;']);

// SQL ön süzgeç: yalnız yer tutucu, desen katlanmış [a-z0-9_%], uzun sorgu kırpılır
[$paW, $paP] = AdminListe::sqlOnSuzgec("x' OR 1=1 -- %_\\ ödeme", 'alan');
$eq('panel arama: SQL ön süzgeç parametreli', [str_contains($paW, "'"), str_contains($paW, '1=1'), substr_count($paW, '?') === count($paP),
    array_filter($paP, static fn ($p) => !preg_match('/^%[a-z0-9_]+%$/', $p)), in_array('%_de%', $paP, true)], [false, false, true, [], true]);
$eq('panel arama: sorgu uzunluk sınırı (80)', [count(AdminListe::sqlOnSuzgec(str_repeat('abcde ', 100), 'a')[1]) <= 14, AdminListe::MAX_Q], [true, 80]);

// JS eşdeğerliği: admin-liste.js eslesenler() = AdminListe::suz (node varsa)
$paNode = trim((string) shell_exec('command -v node 2>/dev/null'));
$paJs = (string) file_get_contents(ROOT_PATH . '/assets/js/admin-liste.js');
$eq('panel arama: admin-liste.js ortak çekirdeği ve sözlük bloğunu kullanır', [str_contains($paJs, 'TM.filter('), str_contains($paJs, 'admin-liste-esanlam'),
    str_contains($paJs, 'highlightNode'), str_contains($paJs, '.innerHTML'), str_contains(AdminListe::betikler(), 'id="admin-liste-esanlam"')], [true, true, true, false, true]);
if ($paNode !== '' && preg_match('/  const zayifKelimeVar = .*?\n  const eslesenler = \(alanListesi, q\) => \{.*?\n  \};\n/s', $paJs, $paFn)) {
    $paSorgu = ['kdv', 'KDV', 'kdv hesaplma', 'katma değer', 'odeme', 'kdv tevkifat', 'bagkur', 'kdv-hes', 'lama', 'zzqxwv', '', 'kıdem tazminatları', 'ğ', 'amortsman'];
    $paTmp = tempnam(sys_get_temp_dir(), 'pa') . '.js';
    file_put_contents($paTmp, 'globalThis.window = globalThis;' . file_get_contents(ROOT_PATH . '/assets/js/textmatch.js')
        . "\nconst TM = window.TextMatch; const MAX_Q = 80; const fold = (s) => TM.fold(String(s)); const esAnlam = "
        . json_encode(AdminListe::esAnlam(), JSON_UNESCAPED_UNICODE) . ";\n" . $paFn[0]
        . 'const rows = ' . json_encode(array_map(static fn ($r) => [$r], $paSatir), JSON_UNESCAPED_UNICODE) . ';'
        . 'console.log(JSON.stringify(' . json_encode($paSorgu, JSON_UNESCAPED_UNICODE) . '.map((q) => [...eslesenler(rows, q)].sort((a, b) => a - b))));');
    $paOut = json_decode((string) shell_exec(escapeshellarg($paNode) . ' ' . escapeshellarg($paTmp) . ' 2>&1'), true);
    @unlink($paTmp);
    $paBek = array_map(static fn ($q) => array_keys(array_intersect($paSatir, $paSuz($q))), $paSorgu);
    $eq('panel arama: JS eslesenler = PHP suz (14 sorgu)', $paOut, $paBek);
}

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

// ---------- 2) Panel istekleri (dev/tests/_panel_liste.php kalıbı) ----------
$db = Database::instance();
$root = dirname(__DIR__, 2);
$admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$paAdmin = $db->insert('admins', ['username' => 'test_pa_' . getmypid(), 'name' => 'Test', 'email' => 'test@example.com',
    'password_hash' => password_hash('Arama-Parola-123', PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0, 'created_at' => Database::now()]);
$paScript = sys_get_temp_dir() . '/pa-istek-' . getmypid() . '.php';
file_put_contents($paScript, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "pa-testi";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "pa-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export($root . '/index.php', true) . ';
');
$paGet = static function (string $u) use ($paScript, $paAdmin, $admin): array {
    $j = $paScript . '.json';
    file_put_contents($j, json_encode(['u' => $admin . $u, 'admin' => $paAdmin]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($paScript) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m) ? (int) $m[1] : 0;
    return [$kod, (string) preg_replace('/\n@@KOD:\d+\s*$/', '', $out)];
};
$paSorun = static fn (string $o): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $o);
$simdi = Database::now();
$ekle = [];

try {
    // Deneme kayıtları: her listede "KDV Hesaplama Paneldenemesi" ve "Ödeme Paneldenemesi" (ayırt edici sözcük: paneldenemesi)
    $ekle[] = ['pages', $db->insert('pages', ['slug' => 'pa-kdv-deneme', 'title' => 'KDV Hesaplama Paneldenemesi', 'content' => '', 'is_active' => 0, 'show_in_footer' => 0, 'show_in_menu' => 0, 'updated_at' => $simdi])];
    $ekle[] = ['pages', $db->insert('pages', ['slug' => 'pa-odeme-deneme', 'title' => 'Ödeme Paneldenemesi', 'content' => '', 'is_active' => 0, 'show_in_footer' => 0, 'show_in_menu' => 0, 'updated_at' => $simdi])];
    $ekle[] = ['tool_categories', $db->insert('tool_categories', ['slug' => 'pa-kdv-deneme', 'name' => 'KDV Hesaplama Paneldenemesi', 'is_active' => 0, 'updated_at' => $simdi])];
    $ekle[] = ['tool_categories', $db->insert('tool_categories', ['slug' => 'pa-odeme-deneme', 'name' => 'Ödeme Paneldenemesi', 'is_active' => 0, 'updated_at' => $simdi])];
    $ekle[] = ['menu_items', $db->insert('menu_items', ['location' => 'footer', 'label' => 'KDV Hesaplama Paneldenemesi', 'url' => '/pa-kdv', 'is_active' => 0])];
    $ekle[] = ['menu_items', $db->insert('menu_items', ['location' => 'footer', 'label' => 'Ödeme Paneldenemesi', 'url' => '/pa-odeme', 'is_active' => 0])];
    $ekle[] = ['takvim', $db->insert('takvim', ['tarih' => '2030-01-15', 'baslik' => 'KDV Hesaplama Paneldenemesi', 'is_active' => 0, 'created_at' => $simdi])];
    $ekle[] = ['takvim', $db->insert('takvim', ['tarih' => '2030-01-16', 'baslik' => 'Ödeme Paneldenemesi', 'is_active' => 0, 'created_at' => $simdi])];
    $ekle[] = ['kurumlar', $db->insert('kurumlar', ['ad' => 'KDV Hesaplama Paneldenemesi', 'is_active' => 0, 'updated_at' => $simdi])];
    $ekle[] = ['kurumlar', $db->insert('kurumlar', ['ad' => 'Ödeme Paneldenemesi', 'is_active' => 0, 'updated_at' => $simdi])];
    $ekle[] = ['kurum_numara_talepleri', $db->insert('kurum_numara_talepleri', ['kurum_adi' => 'KDV Hesaplama Paneldenemesi', 'created_at' => $simdi])];
    $ekle[] = ['kurum_numara_talepleri', $db->insert('kurum_numara_talepleri', ['kurum_adi' => 'Ödeme Paneldenemesi', 'created_at' => $simdi])];
    $ekle[] = ['media', $db->insert('media', ['mkey' => 'pa_kdv_deneme', 'title' => 'KDV Hesaplama Paneldenemesi', 'default_path' => 'assets/img/logo.svg', 'updated_at' => $simdi])];
    $ekle[] = ['media', $db->insert('media', ['mkey' => 'pa_odeme_deneme', 'title' => 'Ödeme Paneldenemesi', 'default_path' => 'assets/img/logo.svg', 'updated_at' => $simdi])];
    $ekle[] = ['hata_bildirimleri', $db->insert('hata_bildirimleri', ['sayfa' => '/pa', 'aciklama' => 'KDV Hesaplama Paneldenemesi', 'created_at' => $simdi, 'updated_at' => $simdi])];
    $ekle[] = ['hata_bildirimleri', $db->insert('hata_bildirimleri', ['sayfa' => '/pa', 'aciklama' => 'Ödeme Paneldenemesi', 'created_at' => $simdi, 'updated_at' => $simdi])];
    $ekle[] = ['audit_log', $db->insert('audit_log', ['admin_id' => $paAdmin, 'action' => 'pa_test', 'detail' => 'KDV Hesaplama Paneldenemesi', 'target' => '', 'ip' => '127.0.0.1', 'created_at' => $simdi])];
    $ekle[] = ['audit_log', $db->insert('audit_log', ['admin_id' => $paAdmin, 'action' => 'pa_test', 'detail' => 'Ödeme Paneldenemesi', 'target' => '', 'ip' => '127.0.0.1', 'created_at' => $simdi])];
    foreach (['KDV Hesaplama Paneldenemesi', 'Ödeme Paneldenemesi'] as $i => $s) {
        $db->insert('settings', ['skey' => 'pa_ayar_' . $i, 'svalue' => '', 'sgroup' => 'genel', 'label' => $s, 'stype' => 'text', 'sort_order' => 999, 'updated_at' => $simdi]);
        $db->insert('settings', ['skey' => 'pa_param_' . $i, 'svalue' => '1', 'sgroup' => 'parametreler', 'label' => $s, 'stype' => 'text', 'sort_order' => 999, 'updated_at' => $simdi]);
    }
    $db->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => '2033-01-01', 'svalue' => '2033', 'status' => 'taslak', 'note' => 'pa testi']);
    foreach (['kdv hesaplama paneldenemesi', 'ödeme paneldenemesi'] as $s) {
        $db->insert('arama_kayitlari', ['gun' => date('Y-m-d'), 'yuzey' => 'sayfa', 'sorgu' => $s, 'sonuc' => 0, 'sayac' => 3]);
    }

    // [liste adresi, sorgu parametresi]
    $listeler = [
        'sayfalar' => ['/sayfalar', 'q'], 'kategoriler' => ['/kategoriler', 'q'], 'menü' => ['/menu', 'q'], 'takvim' => ['/beyanname-takvimi?bas=2030-01-01', 'q'], // 2030 deneme kayıtları: ek türlerle (0076) 'ödeme' sonuçları sayfayı aşar
        'kurumlar' => ['/kurum-numaralari', 'q'], 'kurum talepleri' => ['/kurum-talepleri?durum=tum', 'q'], 'görseller' => ['/gorseller', 'q'],
        'hata bildirimleri' => ['/hata-bildirimleri', 'q'], 'işlem kaydı' => ['/islem-kaydi', 'ara'], 'ayarlar' => ['/ayarlar', 'q'],
        'parametreler' => ['/parametreler', 'q'], 'arama kayıtları' => ['/arama-kayitlari', 'q'],
    ];
    // Görünen deneme kayıtları: yerel listelerde (görseller, ayarlar, parametreler) gizlenen öğe hidden ile kalır; onlar sunucuda süzülür
    $gorunen = static function (string $o): array {
        $o = str_contains($o, 'data-liste-sonuc') ? (string) strstr($o, 'data-liste-sonuc') : $o;
        $o = str_contains($o, 'class="ak-liste"') ? (string) strstr($o, 'class="ak-liste"') : $o; // arama kayıtları: özet kartlarından sonra liste
        $o = (string) preg_replace(['/<select\b.*?<\/select>/s', '/<(article|div|tr)\b[^>]*\bhidden\b[^>]*>.*?<\/\1>/s'], '', $o);
        $o = (string) preg_replace('/<input\b[^>]*\bvalue="([^"]*)"[^>]*>/', ' $1 ', $o); // menü: satırlar satır içi düzenleme formu
        $o = strip_tags($o);
        return ['kdv' => (bool) preg_match('/KDV\s+Hesaplama\s+Paneldenemesi/iu', $o), 'odeme' => (bool) preg_match('/Ödeme\s+Paneldenemesi/iu', $o)];
    };
    $sorgular = ['kdv' => ['kdv' => true, 'odeme' => false], 'KDV' => ['kdv' => true, 'odeme' => false], 'kdv hesaplma' => ['kdv' => true, 'odeme' => false],
        'katma değer' => ['kdv' => true, 'odeme' => false], 'odeme' => ['kdv' => false, 'odeme' => true], 'ODEME paneldenemesi' => ['kdv' => false, 'odeme' => true],
        'paneldenemesi' => ['kdv' => true, 'odeme' => true], 'zzqxwv' => ['kdv' => false, 'odeme' => false]];
    foreach ($listeler as $ad => [$yol, $param]) {
        $gelen = [];
        $bek = [];
        foreach ($sorgular as $q => $b) {
            [$k, $o] = $paGet($yol . (str_contains($yol, '?') ? '&' : '?') . $param . '=' . rawurlencode($q));
            $gelen[$q] = [$k, $paSorun($o)] + $gorunen($o);
            $bek[$q] = [200, false] + $b;
        }
        $eq('panel arama ' . $ad . ': kdv / KDV / kdv hesaplma / katma değer / odeme / VE / sonuçsuz', $gelen, $bek);
    }

    // Araçlar ve SEO: tohum verisi (KDV Hesaplama aracı; Kredi Hesaplama ve Ödeme Planı)
    foreach (['araçlar' => '/araclar', 'seo' => '/seo?tur=tool'] as $ad => $yol) {
        $gelen = [];
        foreach (['kdv', 'KDV', 'kdv hesaplma', 'katma değer', 'odeme'] as $q) {
            [$k, $o] = $paGet($yol . (str_contains($yol, '?') ? '&' : '?') . 'q=' . rawurlencode($q));
            $gelen[$q] = [$k, $paSorun($o), str_contains($o, '/kdv-hesaplama<'), str_contains($o, 'Ödeme Planı') || str_contains($o, '<mark>Ödeme</mark> Planı')];
        }
        $eq('panel arama ' . $ad . ' (tohum verisi)', $gelen, ['kdv' => [200, false, true, false], 'KDV' => [200, false, true, false],
            'kdv hesaplma' => [200, false, true, false], 'katma değer' => [200, false, true, false], 'odeme' => [200, false, false, true]]);
    }
    [, $o] = $paGet('/araclar?q=katma+de%C4%9Fer');
    $eq('panel arama: sunucu vurgusu (<mark>, eş anlamlı sorguda KDV)', str_contains($o, '<mark>KDV</mark>'), true);

    // Otomatik güncelleme kaynakları: ilk kaynağın adı karaktersiz ve büyük harfle bulunur
    [$k, $o] = $paGet('/otomatik-guncelleme');
    if ($k === 200 && preg_match('/data-og-ad="([^"]+)"/', $o, $m)) {
        $kaynak = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
        $q = strtoupper(App\Core\TextMatch::fold($kaynak));
        [$k2, $o2] = $paGet('/otomatik-guncelleme?q=' . rawurlencode($q));
        $eq('panel arama otomatik güncelleme: kaynak adı karaktersiz/BÜYÜK harfle', [$k2, $paSorun($o2), (bool) preg_match('/(\d+) kaynak bulundu/', $o2, $m2) && (int) $m2[1] >= 1,
            str_contains($o2, 'data-og-ad="' . $m[1] . '"')], [200, false, true, true]);
    }

    // ---------- 3) Sayfalama doğruluğu (sunucu tarafı listeler) ----------
    for ($i = 0; $i < 60; $i++) {
        $db->insert('audit_log', ['admin_id' => $paAdmin, 'action' => 'pa_sayfa', 'detail' => 'Katma değer ödeme kaydı ' . $i, 'target' => '', 'ip' => '127.0.0.1', 'created_at' => $simdi]);
    }
    [$k, $o] = $paGet('/islem-kaydi?islem=pa_sayfa&ara=' . rawurlencode('kdv odeme') . '&sayfa=2');
    $eq('panel arama işlem kaydı: 60 eşleşme, 2. sayfada 10 satır, sorgu sayfa bağlantısında', [$k, $paSorun($o), str_contains($o, '60 kayıt'), str_contains($o, 'Sayfa 2 / 2'),
        substr_count($o, '<code>pa_sayfa</code>'), str_contains($o, 'ara=kdv%20odeme'), str_contains($o, '<mark>Katma</mark>')], [200, false, true, true, 10, true, true]);
    [$k, $o] = $paGet('/islem-kaydi?islem=pa_sayfa&ara=' . rawurlencode('kdv odeme') . '&sayfa=99');
    $eq('panel arama işlem kaydı: aşan sayfa son sayfaya çekilir', [$k, str_contains($o, 'Sayfa 2 / 2')], [200, true]);
    [$k, $o] = $paGet('/islem-kaydi/disa-aktar?islem=pa_sayfa&ara=' . rawurlencode('katma deger'));
    $eq('panel arama işlem kaydı: CSV aynı akıllı aramayla (60 satır + başlık)', substr_count($o, "\r\n"), 61);

    for ($i = 0; $i < 30; $i++) {
        $db->insert('hata_bildirimleri', ['sayfa' => '/pa', 'aciklama' => 'Panel arama ödeme sayfalama denemesi ' . $i, 'created_at' => $simdi, 'updated_at' => $simdi]);
    }
    [$k, $o] = $paGet('/hata-bildirimleri?q=' . rawurlencode('ODEME sayfalma') . '&sayfa=2');
    $eq('panel arama hata bildirimleri: yazım hatalı sorguda sayfalama (30 → 25 + 5)', [$k, $paSorun($o), str_contains($o, '30 bildirim bulundu'), str_contains($o, 'Sayfa 2 / 2'),
        substr_count($o, 'class="card hb-kayit"'), str_contains($o, 'q=ODEME%20sayfalma')], [200, false, true, true, 5, true]);

    // ---------- 4) Güvenlik: XSS ve uzun sorgu ----------
    $kotu = '<script>alert(1)</script>"\'><img src=x onerror=alert(2)>';
    foreach (['/araclar?q=', '/islem-kaydi?ara=', '/arama-kayitlari?q=', '/ayarlar?q='] as $yol) {
        [$k, $o] = $paGet($yol . rawurlencode($kotu . ' kdv'));
        $eq('panel arama XSS: ' . $yol, [$k, $paSorun($o), str_contains($o, '<script>alert(1)'), str_contains($o, '<img src=x')], [200, false, false, false]);
    }
    [$k, $o] = $paGet('/islem-kaydi?ara=' . rawurlencode(str_repeat('kdv ', 200)));
    $eq('panel arama: 800 karakterlik sorgu kırpılır, hata yok', [$k, $paSorun($o), str_contains($o, 'value="' . trim(str_repeat('kdv ', 20)) . '"')], [200, false, true]);
} finally {
    @unlink($paScript);
    foreach ($ekle as [$t, $id]) {
        $db->delete($t, 'id = ?', [$id]);
    }
    $db->query("DELETE FROM audit_log WHERE action IN ('pa_test', 'pa_sayfa')");
    $db->query("DELETE FROM hata_bildirimleri WHERE sayfa = '/pa'");
    $db->query("DELETE FROM settings WHERE skey LIKE 'pa\\_ayar\\_%' OR skey LIKE 'pa\\_param\\_%'");
    $db->query("DELETE FROM param_values WHERE valid_from = '2033-01-01'");
    $db->query("DELETE FROM arama_kayitlari WHERE sorgu LIKE '%paneldenemesi'");
    $db->delete('admins', 'id = ?', [$paAdmin]);
}
