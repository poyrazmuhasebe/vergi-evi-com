<?php
declare(strict_types=1);

/**
 * Sabit WhatsApp düğmesi (App\Core\WhatsApp, partials/whatsapp): ana sayfa, araç sayfası, yasal sayfa ve 404'te var;
 * gömme sayfası ve yönetim girişinde yok; ayar kapalıyken / numara geçersizken yok; hazır mesaj ?text= ile kodlanır;
 * numara biçimi; migration 0032 (eksik ayar, gizlilik metni yalnız önceki varsayılansa). Yerel sunucu açıksa HTTP denetimi.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Request;
use App\Core\Settings;
use App\Core\WhatsApp;

// Numara biçimi
$eq('whatsapp: numara temizleme', [
    WhatsApp::normalize('+90 599 000-00-01'), WhatsApp::normalize('0090 (599) 000 00 01'), WhatsApp::normalize('905990000001'),
], ['905990000001', '905990000001', '905990000001']);
$eq('whatsapp: numara geçerliliği', [
    WhatsApp::isValid('905990000001'), WhatsApp::isValid('05990000001'), WhatsApp::isValid('90599abc0001'),
    WhatsApp::isValid('1234567'), WhatsApp::isValid('1234567890123456'), WhatsApp::isValid(''),
], [true, false, false, false, false, false]);
$eq('whatsapp: varsayılan ayarlar', [Settings::get('whatsapp_aktif'), Settings::get('whatsapp_numara'), Settings::get('whatsapp_metin'), Settings::get('whatsapp_mesaj')],
    ['1', '', 'Mali müşavire WhatsApp ile danışın', '']);
// Açık repo: başlangıç verisinde numara boştur; düğme testleri için kurgusal numara yazılır.
Settings::set('whatsapp_numara', '905990000001');

$waKeepGet = $_GET;
$_GET = [];
// Bu dosya eski WhatsApp düğmesini sınar: düğme yardım penceresi (asistan_aktif) kapalıyken basılır (açık hâli: _asistan_on_yuz.php)
(new ReflectionProperty(Settings::class, 'cache'))->setValue(null, array_merge(Settings::all(), ['asistan_aktif' => '0']));
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$waEmbed = new ReflectionProperty(App\Core\Embed::class, 'active');
$waRender = static function (string $uri, callable $fn) use ($waEmbed): string {
    $_SERVER['REQUEST_URI'] = $uri;
    set_error_handler(static fn () => true);
    ob_start();
    try {
        $fn();
    } catch (Throwable) {
        // yönlendirme/çıkış istisnaları: üretilen çıktı yine denetlenir
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $waEmbed->setValue(null, false);
    }
    return $html;
};
$waPages = [
    'ana sayfa' => ['/', static fn () => (new App\Controllers\HomeController())->index(new Request())],
    'araç sayfası' => ['/araclar/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->showBySlug(new Request(), 'kdv-hesaplama')],
    'yasal sayfa' => ['/gizlilik-politikasi', static fn () => (new App\Controllers\PageController())->resolve(new Request(), 'gizlilik-politikasi')],
    '404' => ['/olmayan-sayfa', static function (): void { echo App\Core\View::render('pages/404', ['seo' => App\Core\Seo::for('404', ['title' => 'Sayfa bulunamadı'])]); }],
];
$waNone = [
    'gömme sayfası' => ['/gom/kdv-hesaplama', static fn () => (new App\Controllers\ToolController())->embed(new Request(), 'kdv-hesaplama')],
    'yönetim girişi' => ['/yonetim/giris', static function (): void { echo App\Core\View::render('admin/login', ['error' => null]); }],
];
$waLink = static function (string $h): ?string {
    return preg_match('#<a class="wa-float" href="([^"]*)" target="_blank" rel="noopener noreferrer" aria-label="([^"]*)">#', $h, $m) ? $m[1] . '|' . $m[2] : null;
};
$waExpect = 'https://wa.me/905990000001|' . e('Mali müşavire WhatsApp ile danışın') . ' (WhatsApp yeni sekmede açılır)';
foreach ($waPages as $waAd => [$waUri, $waFn]) {
    $waH = $waRender($waUri, $waFn);
    $eq('whatsapp: ' . $waAd . ' düğme ve adres', [strlen($waH) > 500, $waLink($waH), substr_count($waH, 'class="wa-float"'),
        str_contains($waH, '<span class="wa-txt">' . e('Mali müşavire WhatsApp ile danışın') . '</span>')], [true, $waExpect, 1, true]);
}
foreach ($waNone as $waAd => [$waUri, $waFn]) {
    $waH = $waRender($waUri, $waFn);
    $eq('whatsapp: ' . $waAd . ' düğme yok', [strlen($waH) > 500, str_contains($waH, 'wa-float'), str_contains($waH, 'wa.me')], [true, false, false]);
}

// Ayar senaryoları: önbelleğe geçici değer enjekte edilir
$waProp = new ReflectionProperty(Settings::class, 'cache');
$waKeep = $waProp->getValue();
$waWith = static function (array $over) use ($waProp, $waKeep, $waRender, $waPages): string {
    $waProp->setValue(null, array_merge($waKeep ?? Settings::all(), $over));
    [$uri, $fn] = $waPages['ana sayfa'];
    $h = $waRender($uri, $fn);
    $waProp->setValue(null, $waKeep);
    return $h;
};
$eq('whatsapp: kapalıyken yok', str_contains($waWith(['whatsapp_aktif' => '0']), 'wa-float'), false);
$eq('whatsapp: geçersiz numarada yok', [
    str_contains($waWith(['whatsapp_numara' => '05990000001']), 'wa-float'),
    str_contains($waWith(['whatsapp_numara' => '90599abc']), 'wa-float'),
    str_contains($waWith(['whatsapp_numara' => '']), 'wa-float'),
], [false, false, false]);
$eq('whatsapp: biçimli numara temizlenir', $waLink($waWith(['whatsapp_numara' => '+90 599 000 00 01'])), $waExpect);
$waMsgH = $waWith(['whatsapp_mesaj' => 'Merhaba, KDV & tevkifat "soru" 1/2?', 'whatsapp_metin' => 'Bize <yazın>']);
$eq('whatsapp: hazır mesaj ?text= kodlu, yazı kaçışlı', [
    str_contains($waMsgH, 'href="https://wa.me/905990000001?text=' . rawurlencode('Merhaba, KDV & tevkifat "soru" 1/2?') . '"'),
    str_contains($waMsgH, '<span class="wa-txt">Bize &lt;yazın&gt;</span>'), str_contains($waMsgH, '<yazın>'),
], [true, true, false]);
$eq('whatsapp: boş mesajda ?text= yok', str_contains($waWith(['whatsapp_mesaj' => '  ']), 'wa.me/905990000001?'), false);
$_GET = $waKeepGet;

// Görünüm: satır içi betik ya da on* niteliği yok
$waPartial = (string) file_get_contents(ROOT_PATH . '/app/views/partials/whatsapp.php');
$eq('whatsapp: partial CSP uyumlu', [(bool) preg_match('/<script\b/i', $waPartial), (bool) preg_match('/\son[a-z]+\s*=/i', $waPartial)], [false, false]);
$eq('whatsapp: yalnız ana düzende (yardım parçası üzerinden)', [
    str_contains((string) file_get_contents(ROOT_PATH . '/app/views/layouts/main.php'), "partials/asistan")
        && str_contains((string) file_get_contents(ROOT_PATH . '/app/views/partials/asistan.php'), "partials/whatsapp"),
    str_contains((string) file_get_contents(ROOT_PATH . '/app/views/layouts/embed.php'), 'whatsapp'),
    str_contains((string) file_get_contents(ROOT_PATH . '/app/views/layouts/admin.php'), 'whatsapp'),
], [true, false, false]);

// Migration 0032: eksik ayarlar eklenir, var olan değer korunur; gizlilik metni yalnız önceki varsayılansa güncellenir
$waDb = App\Core\Database::instance();
$waMig = require ROOT_PATH . '/database/migrations/0032_whatsapp.php';
$waDb->query("DELETE FROM settings WHERE skey IN ('whatsapp_numara', 'whatsapp_mesaj')");
$waDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['0', 'whatsapp_aktif']);
$waGiz = (string) $waDb->value('SELECT content FROM pages WHERE slug = ?', ['gizlilik-politikasi']);
$waYeni = (require ROOT_PATH . '/database/content/yasal-metinler.php')['gizlilik-politikasi'][1];
// 0108 (barındırma yeri, şifreli yedekler, VE_TC çerezi) sonradan eklendi: önceki metin kurulurken 0108'in parçaları da geri çevrilir
$wa108 = preg_match('/\$metinler = (\[.*?\n        \]);/s', (string) file_get_contents(ROOT_PATH . '/database/migrations/0108_yasal_metinler_yedek_barindirma_ve_cihaz_cerezi.php'), $waM108)
    ? (array) eval('return ' . $waM108[1] . ';') : [];
$waGeri108 = static function (string $slug, string $c) use ($wa108): string {
    foreach ($wa108[$slug]['parcalar'] ?? [] as [, $capa, $parca]) {
        $c = str_replace($parca, $capa, $c);
    }
    return $c;
};
// 0083 "Sunucu kayıtları" bölümünü ve KVKK "Siteyi ziyaret" satırını da değiştirdi: önceki metin kurulurken
// bu parçalar 0083'ün bildiği eski hâline geri çevrilir (parçalar migration dosyasındaki sabit diziden okunur)
$wa83 = preg_match('/\$metinler = (\[.*?\n        \]);/s', (string) file_get_contents(ROOT_PATH . '/database/migrations/0083_ziyaretci_kvkk_metinleri.php'), $waM83)
    ? (array) eval('return ' . $waM83[1] . ';') : [];
$waGeri83 = static function (string $slug, string $ad, string $c) use ($wa83): string {
    foreach ($wa83[$slug]['parcalar'] ?? [] as [$pAd, $eskiP, $yeniP]) {
        if ($pAd === $ad) {
            return str_replace($yeniP, $eskiP, $c);
        }
    }
    return $c;
};
// Sonraki eklemeler (0074 "Ziyaret istatistiği", 0115 "Yardım penceresi" bölümleri) 0032'nin bildiği önceki metinde yoktu: önceki
// varsayılandan çıkarılır
$waOnceki = preg_replace(['#<h2>WhatsApp ile iletişim</h2>\n<p>.*?</p>\n#s', '#<h2>Ziyaret istatistiği \(çerezsiz\)</h2>\n(?:<p>.*?</p>\n)+(?=<h2>)#s',
    '#<h2>Yardım penceresi</h2>\n<p>.*?</p>\n#s'], '',
    $waGeri83('gizlilik-politikasi', '"Sunucu kayıtları" bölümü', $waGeri108('gizlilik-politikasi', $waYeni)), 1); // 0083: bölüm iki paragraf
$waOncekiSunucu = $waGeri83('gizlilik-politikasi', '"Sunucu kayıtları" bölümü', $waYeni) !== $waYeni;
$waDb->query('UPDATE pages SET content = ? WHERE slug = ?', [$waOnceki, 'gizlilik-politikasi']);
$waMig['up']($waDb);
$waVal = static fn (string $k) => $waDb->value('SELECT svalue FROM settings WHERE skey = ?', [$k]);
$eq('migration 0032: ayarlar ve gizlilik metni', [
    $waVal('whatsapp_numara'), $waVal('whatsapp_mesaj'), $waVal('whatsapp_aktif'),
    $waDb->value('SELECT sgroup FROM settings WHERE skey = ?', ['whatsapp_numara']),
    // 0032 güncel varsayılanı yazar ($waYeni); önceki metindeki "Sunucu kayıtları" farkı (0083) bu karşılaştırmayı etkilemez
    $waDb->value('SELECT content FROM pages WHERE slug = ?', ['gizlilik-politikasi']) === $waYeni && $waOncekiSunucu,
], ['', '', '0', 'iletisim', true]);
$waDb->query('UPDATE pages SET content = ? WHERE slug = ?', ['<p>Panelden düzenlendi.</p>', 'gizlilik-politikasi']);
$waMig['up']($waDb);
$eq('migration 0032: düzenlenmiş gizlilik metnine dokunulmaz', $waDb->value('SELECT content FROM pages WHERE slug = ?', ['gizlilik-politikasi']), '<p>Panelden düzenlendi.</p>');
$waDb->query('UPDATE pages SET content = ? WHERE slug = ?', [$waGiz, 'gizlilik-politikasi']);
$waDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['1', 'whatsapp_aktif']);
App\Core\Cache::clear();
Settings::flush();

// Renk kontrastı (WCAG 1.4.11 ≥ 3:1): düğme zeminleri beyaz simgeyle ve açık/koyu sayfa zeminiyle
$waLum = static function (string $hex): float {
    $c = array_map(static function (string $h): float {
        $v = hexdec($h) / 255;
        return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    }, str_split(ltrim($hex, '#'), 2));
    return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
};
$waCr = static fn (string $a, string $b): float => (max($waLum($a), $waLum($b)) + 0.05) / (min($waLum($a), $waLum($b)) + 0.05);
$waCss = (string) file_get_contents(ROOT_PATH . '/assets/css/main.css');
preg_match_all('/\.wa-(?:float|ico)[^{]*\{[^}]*background:(#[0-9a-fA-F]{6})/', $waCss, $waBgs);
$waBgs = array_values(array_unique($waBgs[1]));
$eq('whatsapp: simge zemini var', count($waBgs) >= 1, true);
foreach ($waBgs as $waBg) {
    $eq('whatsapp: ' . $waBg . ' kontrast ≥ 3 (beyaz simge, açık zemin #F7F8FA, koyu zemin #11161D)',
        [$waCr($waBg, '#FFFFFF') >= 3, $waCr($waBg, '#F7F8FA') >= 3, $waCr($waBg, '#11161D') >= 3], [true, true, true]);
}
$eq('whatsapp: düşük kontrastlı #25D366 zemin yok', stripos($waCss, 'background:#25D366'), false);

// İletişim ve KVKK metinleri: yanıtlayan ayarı doluyken adı, boşken genel ifade; işleten için unvan yok
$waPage = static function (string $slug, array $over) use ($waProp, $waKeep, $waRender): string {
    $waProp->setValue(null, array_merge($waKeep ?? Settings::all(), $over));
    App\Core\Cache::clear();
    $h = $waRender('/' . $slug, static fn () => (new App\Controllers\PageController())->resolve(new Request(), $slug));
    $waProp->setValue(null, $waKeep);
    return $h;
};
$waIsleten = ['vs_ad_soyad' => 'Ayşe Örnek', 'vs_unvan' => ''];
$waIlD = $waPage('iletisim', $waIsleten + ['whatsapp_yanitlayan' => 'SMMM Örnek Kişi']);
$waIlB = $waPage('iletisim', $waIsleten + ['whatsapp_yanitlayan' => '']);
$waKvD = $waPage('kvkk-aydinlatma-metni', $waIsleten + ['whatsapp_yanitlayan' => 'SMMM Örnek Kişi']);
$waKvB = $waPage('kvkk-aydinlatma-metni', $waIsleten + ['whatsapp_yanitlayan' => '']);
$eq('whatsapp: iletişim metni (ayar dolu / boş)', [
    str_contains($waIlD, 'Mesajlarınız WhatsApp üzerinden SMMM Örnek Kişi tarafından yanıtlanır; bu yazışma Site Adı sitesinin hesaplama araçlarından'),
    str_contains($waIlD, 'mesaj içerikleri Site Adı sitesine iletilmez ve sitede saklanmaz'),
    str_contains($waIlB, 'Mesajlarınız WhatsApp üzerinden bir mali müşavir tarafından yanıtlanır'),
    str_contains($waIlB, 'Örnek Kişi'), str_contains($waIlD . $waIlB, '{{'),
    str_contains($waIlD, 'E-posta yoluyla kişiye özel vergi, muhasebe ya da bordro danışmanlığı verilmez'),
], [true, true, true, false, false, true]);
$eq('whatsapp: KVKK metni (ayar dolu / boş)', [
    str_contains($waKvD, 'mesajlarınızı yanıtlayan SMMM Örnek Kişi tarafından'),
    str_contains($waKvB, 'mesajlarınızı yanıtlayan bir mali müşavir tarafından'),
    str_contains($waKvD, 'WhatsApp (Meta Platforms) altyapısında'), str_contains($waKvD . $waKvB, '{{'),
], [true, true, true, false]);
// İşleten (veri sorumlusu) satırında unvan yok; SMMM yalnız yanıtlayan mali müşavirin adıyla geçer
$waIsletenUnvan = static function (string $h): bool {
    return (bool) preg_match('/Ayşe Örnek[^<]{0,40}(SMMM|[Mm]ali [Mm]üşavir)/u', $h) || (bool) preg_match('/(SMMM|[Mm]ali [Mm]üşavir)[^<]{0,5}Ayşe Örnek/u', $h);
};
$eq('whatsapp: işleten için unvan yok', [
    str_contains($waIlD, '<strong>Sorumlu kişi:</strong> Ayşe Örnek</li>'), $waIsletenUnvan($waIlD), $waIsletenUnvan($waKvD),
    substr_count(strip_tags($waIlD), 'SMMM') === substr_count(strip_tags($waIlD), 'SMMM Örnek Kişi'),
    substr_count(strip_tags($waKvD), 'SMMM') === substr_count(strip_tags($waKvD), 'SMMM Örnek Kişi'),
], [true, false, false, true, true]);
$waLblH = $waWith(['whatsapp_yanitlayan' => 'SMMM Örnek Kişi']);
$eq('whatsapp: etiket yanıtlayan adını içerir, görünen yazı aynı', [
    $waLink($waLblH), str_contains($waLblH, '<span class="wa-txt">' . e('Mali müşavire WhatsApp ile danışın') . '</span>'),
], ['https://wa.me/905990000001|' . e('Mali müşavire WhatsApp ile danışın — SMMM Örnek Kişi (WhatsApp yeni sekmede açılır)'), true]);
App\Core\Cache::clear();

// Migration 0033: whatsapp_yanitlayan eksikse boş eklenir; İletişim ve KVKK yalnız önceki varsayılansa güncellenir
$waMig33 = require ROOT_PATH . '/database/migrations/0033_whatsapp_metinler.php';
$waYasal = require ROOT_PATH . '/database/content/yasal-metinler.php';
// 0033'ün yazdığı İletişim metni: 0123'ün eklediği bağımsız site notu geri alınmış içerik dosyası
$waIletisim = strtr($waYasal['iletisim'][1], (require ROOT_PATH . '/dev/tests/veri/icerik-0121-oncesi.php')['yasal-metinler']['iletisim'] ?? []);
$waEski = [
    'iletisim' => preg_replace('#<h2>WhatsApp ile mali müşavire danışma</h2>\n<p>.*?</p>\n#s', '', $waIletisim, 1),
    'kvkk-aydinlatma-metni' => preg_replace('#<p><strong>WhatsApp ile yazışma:</strong>.*?</p>\n#s', '', $waGeri108('kvkk-aydinlatma-metni', $waYasal['kvkk-aydinlatma-metni'][1]), 1),
];
// Sonraki KVKK eklemeleri (0068 "Site araması" satırı, 0115 "Yardım penceresi" satırı ve paragrafı) 0033'ün bildiği metinde yoktu:
// iki yönden de çıkarılır
$waSonraki = static fn (string $c): string => str_replace('sitenin kendi çerezsiz ziyaret kayıtları, ', '', (string) preg_replace(
    ['#<tr><td>Site araması</td>.*?</tr>\n#s', '#<tr><td>Ziyaret istatistiği ve site güvenliği \(çerezsiz\)</td>.*?</tr>\n#s',
        '#<tr><td>Yardım penceresi</td>.*?</tr>\n#s', '#<p><strong>Yardım penceresi:</strong>.*?</p>\n#s'], '', $c, 1)); // + 0074 satırları
$waEski['kvkk-aydinlatma-metni'] = $waSonraki($waGeri83('kvkk-aydinlatma-metni', '"Siteyi ziyaret" satırı', $waEski['kvkk-aydinlatma-metni']));
$waSakla = [];
foreach ($waEski as $waSlug => $waC) {
    $waSakla[$waSlug] = (string) $waDb->value('SELECT content FROM pages WHERE slug = ?', [$waSlug]);
    $waDb->query('UPDATE pages SET content = ? WHERE slug = ?', [$waC, $waSlug]);
}
$waDb->query("DELETE FROM settings WHERE skey = 'whatsapp_yanitlayan'");
$waMig33['up']($waDb);
$eq('migration 0033: metinler güncellenir, ayar boş eklenir', [
    rtrim((string) $waDb->value('SELECT content FROM pages WHERE slug = ?', ['iletisim'])) === rtrim($waIletisim),
    $waDb->value('SELECT content FROM pages WHERE slug = ?', ['kvkk-aydinlatma-metni']) === $waYasal['kvkk-aydinlatma-metni'][1],
    $waVal('whatsapp_yanitlayan'), $waDb->value('SELECT sgroup FROM settings WHERE skey = ?', ['whatsapp_yanitlayan']),
], [true, true, '', 'iletisim']);
$waDb->query('UPDATE pages SET content = ? WHERE slug = ?', ['<p>Panelden düzenlendi.</p>', 'iletisim']);
$waDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['SMMM Örnek', 'whatsapp_yanitlayan']);
$waMig33['up']($waDb);
$eq('migration 0033: düzenlenmiş sayfa ve dolu ayar korunur', [$waDb->value('SELECT content FROM pages WHERE slug = ?', ['iletisim']), $waVal('whatsapp_yanitlayan')],
    ['<p>Panelden düzenlendi.</p>', 'SMMM Örnek']);
foreach ($waSakla as $waSlug => $waC) {
    $waDb->query('UPDATE pages SET content = ? WHERE slug = ?', [$waC, $waSlug]);
}
$waDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['', 'whatsapp_yanitlayan']);
App\Core\Cache::clear();
Settings::flush();

// HTTP: yalnız yerel sunucu çalışıyorsa
$waHttp = @file_get_contents('http://localhost:8020/', false, stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true]]));
if ($waHttp === false) {
    echo "Bilgi: http://localhost:8020 yanıt vermiyor; WhatsApp HTTP testi atlandı.\n";
} else {
    // Geliştirme sitesinde yardım penceresi açık olabilir: JS'siz düğme yine wa.me bağlantısıdır
    $eq('whatsapp: HTTP ana sayfada düğme', (bool) preg_match('#class="(wa-float|as-dugme)" href="https://wa\.me/#', $waHttp), false); // açık repo: başlangıç verisinde WhatsApp numarası yok, düğme görünmez
}
