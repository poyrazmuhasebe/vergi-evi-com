<?php
declare(strict_types=1);

/**
 * Site duyurusu (App\Core\Duyuru; partials/duyuru.php, assets/css/duyuru.css, Yönetim → Duyurular).
 *  - Seçim: zaman aralığı (başlangıç dahil, bitiş hariç), kapsam, pasif kayıt, en geç başlayan önce.
 *  - Tarayıcı önbellek süresi şeridin başlangıç/bitişine göre kısalır.
 *  - Bağlantı adresi süzgeci, saat ayrıştırma, kapatma jetonu (tema.js'in kabul ettiği karakterler).
 *  - Şerit: kaçışlama, betik ve style niteliği yok, kapat düğmesi betiksizken gizli, önizlemede düğme/gizleme kuralı yok.
 *  - Migration 0109: tablo, görseller, Regaip Kandili kaydı, Çerez Politikası satırı. Sayfa: şerit ve stil dosyası yalnız aralıkta.
 *  - Panel formu doğrulaması.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\Admin\DuyurularController;
use App\Core\Database;
use App\Core\Duyuru;
use App\Core\Media;
use App\Core\Request;
use App\Core\View;

$dyKayit = static fn (int $id, string $bas, string $bit, array $ek = []): array => $ek + [
    'id' => $id, 'baslik' => 'Duyuru ' . $id, 'ust_baslik' => '', 'metin' => '', 'link_url' => '', 'link_metni' => '',
    'tema' => 'kandil', 'kapsam' => 'tum', 'baslangic' => $bas, 'bitis' => $bit, 'kapatilabilir' => 1, 'is_active' => 1,
    'updated_at' => '2026-12-10 10:00:00',
];

// --- Seçim
$dyListe = [ // kayitlar() sırası: başlangıca göre azalan
    $dyKayit(3, '2026-12-10 12:00:00', '2026-12-10 13:00:00', ['kapsam' => 'ana']),
    $dyKayit(2, '2026-12-10 00:00:00', '2026-12-12 01:00:00'),
    $dyKayit(1, '2026-12-09 00:00:00', '2026-12-20 00:00:00', ['is_active' => 0]),
];
$dySec = static fn (string $yol, string $an): ?int => ($d = Duyuru::sayfa($yol, $an, $dyListe)) ? (int) $d['id'] : null;
$eq('duyuru: zaman aralığı, kapsam, pasif ve öncelik', [
    $dySec('/', '2026-12-09 23:59:59'),        // hiçbir aktif kayıt başlamadı (pasif 1 sayılmaz)
    $dySec('/', '2026-12-10 00:00:00'),        // başlangıç dahil
    $dySec('/', '2026-12-10 12:30:00'),        // ana sayfada daha geç başlayan 3 önce gelir
    $dySec('/araclar', '2026-12-10 12:30:00'), // 3 yalnız ana sayfada; diğer sayfada 2
    $dySec('/', '2026-12-12 00:59:59'),
    $dySec('/', '2026-12-12 01:00:00'),        // bitiş hariç: şerit tam bu anda kalkar
], [null, 2, 3, 2, 2, null]);
$eq('duyuru: durum etiketi', [
    Duyuru::durum($dyListe[1], '2026-12-09 10:00:00'), Duyuru::durum($dyListe[1], '2026-12-11 10:00:00'),
    Duyuru::durum($dyListe[1], '2026-12-12 01:00:00'), Duyuru::durum($dyListe[2], '2026-12-11 10:00:00'),
], ['zamanlandi', 'yayinda', 'bitti', 'pasif']);

// --- Tarayıcı önbellek süresi
$dyAn = strtotime('2026-12-12 00:58:00');
$eq('duyuru: önbellek süresi bitişe göre kısalır', [
    Duyuru::onbellekSuresi($dyAn, $dyListe),                              // bitişe 120 sn
    Duyuru::onbellekSuresi(strtotime('2026-12-11 10:00:00'), $dyListe),   // yakın sınır yok
    Duyuru::onbellekSuresi(strtotime('2026-12-10 11:59:00'), $dyListe),   // 3'ün başlangıcına 60 sn
    Duyuru::onbellekSuresi($dyAn, []),
    Duyuru::onbellekSuresi(strtotime('2026-12-13 00:00:00'), $dyListe),   // hepsi geçmişte
], [120, Duyuru::ONBELLEK_SN, 60, Duyuru::ONBELLEK_SN, Duyuru::ONBELLEK_SN]);

// --- Yardımcılar
$eq('duyuru: bağlantı adresi süzgeci', array_map([Duyuru::class, 'gecerliLink'], [
    '/beyanname-takvimi', 'https://www.diyanet.gov.tr/', '//kotu.example', 'javascript:alert(1)', 'http://example.com',
    '/a"onmouseover=x', ' /bosluklu ', '',
]), ['/beyanname-takvimi', 'https://www.diyanet.gov.tr/', '', '', '', '', '/bosluklu', '']);
$eq('duyuru: saat ayrıştırma', array_map([Duyuru::class, 'saat'], [
    '2026-12-10T16:00', '2026-12-12 01:00', '2026-12-12 01:00:30', '2026-13-01T00:00', '2026-02-30T10:00', 'yarın', '',
]), ['2026-12-10 16:00:00', '2026-12-12 01:00:00', '2026-12-12 01:00:30', null, null, null, null]);
$dyJeton = Duyuru::jeton($dyListe[1]);
$eq('duyuru: jeton tema.js biçiminde; saat/durum değişince aynı, metin değişince farklı', [
    (bool) preg_match('/^d2-[0-9a-f]{8}$/', $dyJeton),
    $dyJeton === Duyuru::jeton(['updated_at' => '2026-12-10 10:00:01', 'bitis' => '2026-12-11 01:00:00', 'is_active' => 0] + $dyListe[1]),
    $dyJeton === Duyuru::jeton(['metin' => 'Yeni metin'] + $dyListe[1]),
    str_contains((string) file_get_contents(ROOT_PATH . '/assets/js/tema.js'), "/^[a-z0-9 -]{1,200}$/"),
], [true, true, false, true]);

// --- Şerit
$dyCiz = static fn (array $d, bool $onizleme = false): string => View::render('partials/duyuru', ['duyuru' => $d, 'onizleme' => $onizleme]);
$dyHtml = $dyCiz($dyKayit(7, '2026-12-10 00:00:00', '2026-12-12 01:00:00', [
    'baslik' => 'Regaip <script>alert(1)</script>', 'ust_baslik' => 'Üç Aylar', 'metin' => 'Metin & "tırnak"',
    'link_url' => 'https://www.diyanet.gov.tr/', 'link_metni' => 'Diyanet',
]));
$eq('duyuru: şerit kaçışlı, betiksiz, style niteliksiz; kapat düğmesi betiksizken gizli', [
    str_contains($dyHtml, '<aside class="duyuru duyuru-kandil" aria-label="Duyuru" data-duyuru="' . Duyuru::jeton($dyKayit(7, '', '', [
        'baslik' => 'Regaip <script>alert(1)</script>', 'ust_baslik' => 'Üç Aylar', 'metin' => 'Metin & "tırnak"',
        'link_url' => 'https://www.diyanet.gov.tr/', 'link_metni' => 'Diyanet',
    ])) . '">'),
    str_contains($dyHtml, 'Regaip &lt;script&gt;alert(1)&lt;/script&gt;'),
    str_contains($dyHtml, 'Metin &amp; &quot;tırnak&quot;'),
    (bool) preg_match('/<script|\son[a-z]+=|\sstyle=/i', $dyHtml),
    (bool) preg_match('/<button class="duyuru-kapat" type="button" data-duyuru-kapat aria-label="Duyuruyu kapat" hidden>/', $dyHtml),
    str_contains($dyHtml, 'html[data-duyuru-kapali~="d7-'),
    str_contains($dyHtml, '<a class="duyuru-link" href="https://www.diyanet.gov.tr/" rel="noopener">Diyanet</a>'),
    str_contains($dyHtml, 'img/duyuru/kandil.svg'),
    (bool) preg_match('/<h[1-6]/', $dyHtml),
], [true, true, true, false, true, true, true, true, false]);
$dyOn = $dyCiz($dyKayit(8, '2026-12-10 00:00:00', '2026-12-12 01:00:00', ['tema' => 'genel', 'link_url' => 'javascript:x', 'kapatilabilir' => 1]), true);
$eq('duyuru: önizlemede kapat/gizleme yok; genel tema ikon; geçersiz bağlantı basılmaz', [
    str_contains($dyOn, 'data-duyuru-kapat'), str_contains($dyOn, '<style>'), str_contains($dyOn, 'data-duyuru='),
    str_contains($dyOn, 'duyuru-genel'), str_contains($dyOn, '#info"'), str_contains($dyOn, 'duyuru-link'),
], [false, false, false, true, true, false]);
$eq('duyuru: kapatılamaz duyuruda düğme ve gizleme kuralı yok', [
    str_contains($dyCiz($dyKayit(9, '2026-12-10 00:00:00', '2026-12-12 01:00:00', ['kapatilabilir' => 0])), 'data-duyuru'),
], [false]);
$eq('duyuru: kayıt yoksa hiçbir şey basılmaz', trim(View::render('partials/duyuru', ['duyuru' => null])), '');

// --- CSS ve betik
$dyCss = (string) file_get_contents(ROOT_PATH . '/assets/css/duyuru.css');
$dySite = (string) file_get_contents(ROOT_PATH . '/assets/js/site.js');
$eq('duyuru: css (hidden düğme, hareket azaltma, baskı, yüksek kontrast) ve kapatma betiği', [
    str_contains($dyCss, '.duyuru-kapat[hidden]{display:none}'),
    (bool) preg_match('/@media \(prefers-reduced-motion:no-preference\)\{\s*[^{}]*\{animation:dy-isik/', $dyCss),
    str_contains($dyCss, '@media print{.duyuru{display:none!important}}'),
    str_contains($dyCss, '@media (forced-colors:active)'),
    substr_count($dyCss, 'animation:'),
    str_contains($dySite, "localStorage.setItem('ve-duyuru-kapali'"),
    str_contains($dySite, "root.setAttribute('data-duyuru-kapali'"),
], [true, true, true, true, 1, true, true]);

// --- Migration 0109 (yeni kurulumun seed'inde duyuru kaydı yok: tarihli bir kandil duyurusu yeni kuruluma taşınmaz; migration
// mevcut kurulumlara ekler). Test kendi eklediği kaydı sonda siler: sonraki test dosyalarının sayfalarına şerit girmesin.
$dyDb = Database::instance();
$dyVarMiydi = (bool) $dyDb->value("SELECT 1 FROM duyurular WHERE baslik = 'Regaip Kandiliniz mübarek olsun'");
$dyMig = require ROOT_PATH . '/database/migrations/0109_site_duyurulari.php';
$dyMig['up']($dyDb);
$dyRegaip = $dyDb->fetch("SELECT * FROM duyurular WHERE baslik = 'Regaip Kandiliniz mübarek olsun'");
$eq('duyuru: Regaip Kandili kaydı', $dyRegaip ? [$dyRegaip['tema'], $dyRegaip['kapsam'], $dyRegaip['baslangic'], $dyRegaip['bitis'],
    (int) $dyRegaip['kapatilabilir'], (int) $dyRegaip['is_active'], $dyRegaip['ust_baslik']] : null,
    ['kandil', 'tum', '2026-12-10 00:00:00', '2026-12-11 01:00:00', 1, 1, 'Üç Aylar başladı']);
$eq('duyuru: görsel kayıtları ve dosyaları', array_map(static fn (string $k): array => [
    Media::find($k)['default_path'] ?? null, is_file(ROOT_PATH . '/' . (Media::find($k)['default_path'] ?? 'yok')),
], ['duyuru-kandil', 'duyuru-bayram', 'duyuru-desen']), [
    ['assets/img/duyuru/kandil.svg', true], ['assets/img/duyuru/bayram.svg', true], ['assets/img/duyuru/desen.svg', true],
]);
foreach (['kandil', 'bayram', 'desen'] as $dySvg) {
    $dyIc = (string) file_get_contents(ROOT_PATH . '/assets/img/duyuru/' . $dySvg . '.svg');
    $eq("duyuru: {$dySvg}.svg kendi içinde (betik, dış kaynak yok)", [
        (bool) preg_match('/<script|\son[a-z]+=|href=|url\((?!#)/i', $dyIc), str_starts_with($dyIc, '<svg xmlns="http://www.w3.org/2000/svg"'),
    ], [false, true]);
}
$dyCerez = (string) $dyDb->value("SELECT content FROM pages WHERE slug = 'cerez-politikasi' AND section = ''");
$eq('duyuru: Çerez Politikası tarayıcı deposu satırı (bir kez)', substr_count($dyCerez, '<strong>ve-duyuru-kapali:</strong>'), 1);
$dyMig['up']($dyDb);
$eq('duyuru: migration ikinci kez çalışınca yinelenmez', [
    (int) $dyDb->value("SELECT COUNT(*) FROM duyurular WHERE baslik = 'Regaip Kandiliniz mübarek olsun'"),
    substr_count((string) $dyDb->value("SELECT content FROM pages WHERE slug = 'cerez-politikasi' AND section = ''"), 've-duyuru-kapali'),
], [1, 1]);
if (!$dyVarMiydi) {
    $dyDb->delete('duyurular', 'baslik = ?', ['Regaip Kandiliniz mübarek olsun']);
}
Duyuru::flush();

// --- Sayfa: aralıktaki duyuru şeridi ve stil dosyası; aralık dışında hiçbir iz
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$dySayfa = static function (): string {
    $_SERVER['REQUEST_URI'] = '/';
    $_SERVER['QUERY_STRING'] = '';
    $keep = $_GET;
    $_GET = [];
    ob_start();
    try {
        (new App\Controllers\HomeController())->index(new Request());
    } finally {
        $html = (string) ob_get_clean();
        $_GET = $keep;
    }
    return $html;
};
$dyOnceki = $dyDb->fetchAll('SELECT id, is_active FROM duyurular');
$dyDb->pdo()->exec('UPDATE duyurular SET is_active = 0');
Duyuru::flush();
$dyYok = $dySayfa();
$dyId = $dyDb->insert('duyurular', [
    'baslik' => 'Deneme duyurusu', 'ust_baslik' => '', 'metin' => '', 'link_url' => '', 'link_metni' => '', 'tema' => 'kandil',
    'kapsam' => 'tum', 'baslangic' => date('Y-m-d H:i:s', time() - 60), 'bitis' => date('Y-m-d H:i:s', time() + 3600),
    'kapatilabilir' => 1, 'is_active' => 1, 'created_at' => Database::now(), 'updated_at' => Database::now(),
]);
Duyuru::flush();
$dyVar = $dySayfa();
$dyDb->update('duyurular', ['bitis' => date('Y-m-d H:i:s', time() - 1)], 'id = :id', ['id' => $dyId]);
Duyuru::flush();
$dyBitti = $dySayfa();
$dyDb->delete('duyurular', 'id = ?', [$dyId]);
foreach ($dyOnceki as $dyR) {
    $dyDb->update('duyurular', ['is_active' => $dyR['is_active']], 'id = :id', ['id' => $dyR['id']]);
}
Duyuru::flush();
$dyIz = static fn (string $h): array => [str_contains($h, 'css/duyuru.css'), str_contains($h, '<aside class="duyuru'), str_contains($h, 'Deneme duyurusu')];
$eq('duyuru: sayfada yalnız aralıktayken (stil dosyası head\'de, şerit üst bilgiyle içerik arasında)', [
    $dyIz($dyYok), $dyIz($dyVar), $dyIz($dyBitti),
    (bool) preg_match('~css/duyuru\.css[^>]*>.*</head>~s', $dyVar),
    (bool) preg_match('~</header>\s*(<style>[^<]*</style>\s*)?<aside class="duyuru[^>]*>.*?</aside>\s*<main id="icerik">~s', $dyVar),
], [[false, false, false], [true, true, true], [false, false, false], true, true]);

// --- Panel formu doğrulaması
$dyForm = static function (array $post): string {
    $keep = [$_POST, $_SERVER['REQUEST_METHOD']];
    $_POST = $post;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    try {
        $v = DuyurularController::veri(new Request());
        return $v['baslangic'] . ' ' . $v['bitis'] . ' ' . $v['tema'] . ' ' . $v['kapsam'] . ' ' . $v['kapatilabilir'] . $v['is_active'];
    } catch (InvalidArgumentException $e) {
        return 'HATA: ' . $e->getMessage();
    } finally {
        [$_POST, $_SERVER['REQUEST_METHOD']] = $keep;
    }
};
$dyTemel = ['baslik' => 'Bayramınız kutlu olsun', 'baslangic' => '2027-03-09T00:00', 'bitis' => '2027-03-12T01:00', 'tema' => 'bayram',
    'kapsam' => 'ana', 'kapatilabilir' => '1', 'is_active' => '1'];
$eq('duyuru: panel formu doğrulaması', [
    $dyForm($dyTemel),
    $dyForm(['tema' => 'olmayan', 'kapsam' => 'x', 'kapatilabilir' => '0'] + $dyTemel),
    $dyForm(['baslik' => '  '] + $dyTemel),
    $dyForm(['bitis' => '2027-03-09T00:00'] + $dyTemel),
    $dyForm(['baslangic' => '09.03.2027'] + $dyTemel),
    $dyForm(['link_url' => 'javascript:alert(1)'] + $dyTemel),
], [
    '2027-03-09 00:00:00 2027-03-12 01:00:00 bayram ana 11',
    '2027-03-09 00:00:00 2027-03-12 01:00:00 genel tum 01',
    'HATA: Başlık zorunludur.',
    'HATA: Bitiş, başlangıçtan sonra olmalıdır.',
    'HATA: Başlangıç ve bitiş için geçerli bir tarih ve saat girin.',
    'HATA: Bağlantı "/" ile başlayan bir site içi adres ya da https:// ile başlayan bir adres olmalıdır.',
]);

// --- Göç 0157: asgari ücret duyurusu kapanır, 2027 tutarları duyurusu fotoğraf zeminiyle tek şerit olur
$dyDb = Database::instance();
$dyTemizle = static function () use ($dyDb): void {
    $dyDb->query("DELETE FROM duyurular WHERE baslik IN ('2027 asgari ücreti net 36.521,10 TL oldu', '2027 tutarları sayfalarımıza eklendi')");
    Duyuru::flush();
};
$dyTemizle();
$dyDb->insert('duyurular', ['baslik' => '2027 asgari ücreti net 36.521,10 TL oldu', 'link_url' => '/rehber/asgari-ucret-2027-degisen-tutarlar', 'tema' => 'genel',
    'kapsam' => 'tum', 'baslangic' => '2026-12-22 00:00:00', 'bitis' => '2026-12-30 00:00:00', 'kapatilabilir' => 1, 'is_active' => 1,
    'created_at' => '2026-12-22 10:00:00', 'updated_at' => '2026-12-22 10:00:00']);
$dyMig = require ROOT_PATH . '/database/migrations/0157_2027_tutarlari_duyurusu.php';
$dyMig['up']($dyDb);
$dySatir = static fn (string $b): array => $dyDb->fetchAll('SELECT * FROM duyurular WHERE baslik = ?', [$b]);
$dyYeni = $dySatir('2027 tutarları sayfalarımıza eklendi');
$dyIki = [...$dyYeni, ...$dySatir('2027 asgari ücreti net 36.521,10 TL oldu')];
$eq('0157: önceki duyuru kapalı, yeni duyuru yılbaşına kadar', [count($dyYeni), (int) $dyIki[1]['is_active'],
    Duyuru::sayfa('/', '2026-12-24 12:00:00', $dyIki)['baslik'] ?? null, Duyuru::sayfa('/', '2026-12-31 00:00:00', $dyIki)],
    [1, 0, '2027 tutarları sayfalarımıza eklendi', null]);
$dyFon = View::render('partials/duyuru', ['duyuru' => $dyYeni[0]]);
$eq('0157: fotoğraf zemini, dosya ve bağlantı', [str_contains($dyFon, 'duyuru-fotografli'), str_contains($dyFon, 'assets/img/duyuru/2027-guncelleme.webp'),
    is_file(ROOT_PATH . '/assets/img/duyuru/2027-guncelleme.webp'),
    (bool) $dyDb->value("SELECT 1 FROM pages WHERE section = 'oranlar' AND slug = 'zam-ve-oran-tablosu' AND is_active = 1")], [true, true, true, true]);
$eq('0157: kapatılamaz: düğme ve gizleme kuralı yok', [str_contains($dyFon, 'data-duyuru-kapat'), str_contains($dyFon, 'data-duyuru='), str_contains($dyFon, 'display:none')], [false, false, false]);
(require ROOT_PATH . '/database/migrations/0163_2027_duyurusu_kapanir.php')['up']($dyDb);
$eq('0163: 2027 duyurusu kapanır, kayıt kalır', array_map('intval', array_column($dySatir('2027 tutarları sayfalarımıza eklendi'), 'is_active')), [0]);
$dyDb->query("UPDATE duyurular SET is_active = 1 WHERE baslik = '2027 asgari ücreti net 36.521,10 TL oldu'");
$dyMig['up']($dyDb);
$eq('0157: yeniden koşunca paneldeki seçim korunur', [(int) $dySatir('2027 tutarları sayfalarımıza eklendi')[0]['is_active'], count($dySatir('2027 tutarları sayfalarımıza eklendi')),
    (int) $dySatir('2027 asgari ücreti net 36.521,10 TL oldu')[0]['is_active']], [0, 1, 1]);
$dyTemizle();
