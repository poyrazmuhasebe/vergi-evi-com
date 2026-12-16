<?php
declare(strict_types=1);

/**
 * Vergi dairesi kodu sayfasının kısa cevabı, SSS'si ve telefon bağlantısı; SMMM tarifesinde il grubu tablosu; altı aracın sorgu diliyle
 * örtüşen başlık/açıklaması ve bunları mevcut kurulumlara taşıyan migration (0128) — dev/test-araclar.php tarafından yüklenir.
 */

use App\Controllers\ToolController;
use App\Core\BaslikYili;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Request;
use App\Core\Tax;
use App\Core\Tools;

$vkDb = Database::instance();
$vkSeo = require ROOT_PATH . '/database/content/seo.php';
$vkAnahtarlar = ['tool:vergi-dairesi-kodlari', 'tool:smmm-ucret-tarifesi-hesaplama', 'tool:harcirah-hesaplama', 'tool:sirket-kurulus-masrafi-hesaplama',
    'tool:emekli-ikramiyesi-hesaplama', 'page:sgk-taban-tavan', 'tool:gun-hesaplama'];

// seo.php metinleri: istenen sözcükler başlıkta, harcırahta yalnız "Memur" eklendi, SGK sayfası sorgu sırasıyla
$eq('sorgu dili: başlıklar', [
    $vkSeo['tool:vergi-dairesi-kodlari'][0], $vkSeo['tool:smmm-ucret-tarifesi-hesaplama'][0], $vkSeo['tool:harcirah-hesaplama'][0],
    $vkSeo['tool:sirket-kurulus-masrafi-hesaplama'][0], $vkSeo['page:sgk-taban-tavan'][0], $vkSeo['tool:gun-hesaplama'][0],
], [
    'Vergi Dairesi Kodu Nedir, Nerede Yazar? İl İl Kod Listesi', 'SMMM Ücret Tarifesi {Yıl}: Defter Tutma ve Beyanname Ücreti',
    'Memur Harcırahı Hesaplama {Yıl}: Gündelik ve Yolluk', 'Şirket Kuruluş Masrafı Hesaplama {Yıl}: Ticaret Sicil Harcı',
    'SGK Tavanı ve Tabanı 2027: Prime Esas Kazanç Sınırları', 'Gün Hesaplama: İki Tarih Arası Kaç Gün? Tarihe Gün Ekle',
]);
// SMMM sayfası tarife bilgisidir: başlık ve açıklamada hizmet ya da teklif dili yok
$vkSmmmMetin = mb_strtolower(implode(' ', $vkSeo['tool:smmm-ucret-tarifesi-hesaplama']));
$eq('sorgu dili: SMMM başlık/açıklamasında hizmet dili yok', [str_contains($vkSmmmMetin, 'teklif'), str_contains($vkSmmmMetin, 'hizmetimiz'),
    str_contains($vkSmmmMetin, 'bize ')], [false, false, false]);

// Kurulumda (database.sql + migration'lar) seo_meta, tools.intro ve faq_json kodla aynı
$vkSeoDb = [];
foreach ($vkAnahtarlar as $k) {
    $r = $vkDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', [$k]);
    $vkSeoDb[$k] = $r ? [(string) $r['title'], (string) $r['description']] : null;
}
$vkBeklenen = [];
foreach ($vkAnahtarlar as $k) {
    $vkBeklenen[$k] = $vkSeo[$k];
}
$eq('0128: seo_meta seo.php ile aynı', $vkSeoDb, $vkBeklenen);
$vkVd = require ROOT_PATH . '/app/tools/vergidairesi/meta.php';
$vkSm = require ROOT_PATH . '/app/tools/smmmucret/meta.php';
$vkVdRow = $vkDb->fetch('SELECT intro, faq_json FROM tools WHERE slug = ?', ['vergi-dairesi-kodlari']);
$vkSmRow = $vkDb->fetch('SELECT faq_json FROM tools WHERE slug = ?', ['smmm-ucret-tarifesi-hesaplama']);
$vkSorular = static fn (string $j): array => array_column((array) json_decode($j, true), 'q');
$eq('0128: vergi dairesi giriş metni kodla aynı (eşitlenmemiş yeni kurulumda boş) ve SSS kodla aynı, "ile göre" yok, SMMM SSS\'sinde Kocaeli', [
    in_array((string) $vkVdRow['intro'], ['', $vkVd['intro']], true), str_contains((string) $vkVdRow['intro'], 'ile göre'),
    array_slice($vkSorular((string) $vkVdRow['faq_json']), 0, 4), in_array('Kocaeli hangi il grubunda?', $vkSorular((string) $vkSmRow['faq_json']), true),
    $vkSorular((string) $vkSmRow['faq_json']) === array_column($vkSm['faq'], 'q'),
], [true, false, ['Vergi dairesi kodu ne demek?', 'Şirketimin vergi dairesi kodu nedir?', 'Vergi dairesi kodu nerede yazar?',
    'Vergi dairesi kodu sorgulama nasıl yapılır?'], true, true]);
// Kısa cevap iki cümle: kod daireye aittir, şirketin kodu bağlı olduğu dairenin kodudur; daire adı vergi levhasında yazar
$vkIntro = (string) $vkVd['intro'];
$eq('vergi dairesi: kısa cevap iki cümle ve gerekli bilgiler', [preg_match_all('/[.?!](\s|$)/u', $vkIntro), str_contains($vkIntro, 'daireye verir'),
    str_contains($vkIntro, 'şirketinizin kodu bağlı olduğu vergi dairesinin kodudur'), str_contains($vkIntro, 'vergi levhasında')], [2, true, true, true]);

// 0128 koruma: panelden değiştirilmiş başlık korunur ve not düşülür; eski varsayılanı taşıyan alan güncellenir; ikinci koşu değiştirmez
$vkMig = require ROOT_PATH . '/database/migrations/0128_vergi_dairesi_kodu_ve_arac_basliklari.php';
$vkHarcSakla = $vkDb->fetch('SELECT title FROM seo_meta WHERE route_key = ?', ['tool:harcirah-hesaplama']);
$vkDb->query('UPDATE seo_meta SET title = ? WHERE route_key = ?', ['Panelden Harcırah Başlığı', 'tool:harcirah-hesaplama']);
$vkDb->query('UPDATE seo_meta SET title = ? WHERE route_key = ?', ['Gün Hesaplama: İki Tarih Arası Kaç Gün?', 'tool:gun-hesaplama']);
$vkDb->query('UPDATE tools SET intro = ? WHERE slug = ?', ['Vergi dairesi kodu altı hanelidir ve ilk üç hanesi ilin plaka numarasıdır; daire adı, il ya da kodun bir kısmıyla aranabilir, sonuçlar ile göre süzülür.', 'vergi-dairesi-kodlari']);
$vkDb->query("DELETE FROM code_sync WHERE tool_slug = 'vergi-dairesi-kodlari' AND field = 'intro'");
$vkDb->query("DELETE FROM audit_log WHERE detail LIKE '0128:%'");
ob_start();
$vkMig['up']($vkDb);
ob_end_clean();
$vkSonra = [
    $vkDb->value('SELECT title FROM seo_meta WHERE route_key = ?', ['tool:harcirah-hesaplama']),
    $vkDb->value('SELECT title FROM seo_meta WHERE route_key = ?', ['tool:gun-hesaplama']),
    $vkDb->value('SELECT intro FROM tools WHERE slug = ?', ['vergi-dairesi-kodlari']) === $vkVd['intro'],
    (int) $vkDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0128: seo_meta tool:harcirah-hesaplama title%'"),
];
$vkDb->query('UPDATE seo_meta SET title = ? WHERE route_key = ?', [$vkHarcSakla['title'] ?? $vkSeo['tool:harcirah-hesaplama'][0], 'tool:harcirah-hesaplama']);
$vkDb->query("DELETE FROM audit_log WHERE detail LIKE '0128:%'");
ob_start();
$vkMig['up']($vkDb);
ob_end_clean();
$eq('0128: panel başlığı korunur ve not düşülür, eski varsayılan güncellenir; ikinci koşu not düşmez', [...$vkSonra,
    (int) $vkDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0128:%'")],
    ['Panelden Harcırah Başlığı', $vkSeo['tool:gun-hesaplama'][0], true, 1, 0]);

// Tam sayfa çıktısı
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$vkGetSakla = $_GET;
$_GET = [];
$vkSayfa = static function (string $slug): string {
    $_SERVER['REQUEST_URI'] = '/araclar/' . $slug;
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new ToolController())->show(new Request(), Tools::bySlug($slug));
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        Tax::setDate(null);
    }
    return $html;
};
Cache::clear();
Tools::flush(); // araç satırları istek içinde önbellekte; migration sonrası güncel giriş metni okunsun
$vkHtml = $vkSayfa('vergi-dairesi-kodlari');
preg_match('#<title>(.*?)</title>#s', $vkHtml, $vkT);
preg_match('#<p class="lead">(.*?)</p>#s', $vkHtml, $vkLead);
$eq('vergi dairesi sayfası: başlık, H1 altı kısa cevap, telefon arayana kurum rehberi bağlantısı, yeni SSS JSON-LD\'de', [
    html_entity_decode($vkT[1] ?? ''), str_contains(html_entity_decode($vkLead[1] ?? ''), 'kendine ait bir vergi dairesi kodu yoktur'),
    (bool) preg_match('#telefon numarasını mı arıyorsunuz\? <a href="[^"]*/kurum-numaralari">#u', $vkHtml),
    str_contains($vkHtml, '"name":"Vergi dairesi kodu nerede yazar?"') || str_contains($vkHtml, '"name": "Vergi dairesi kodu nerede yazar?"'),
], ['Vergi Dairesi Kodu Nedir, Nerede Yazar? İl İl Kod Listesi', true, true, true]);

// SMMM: il grubu tablosu tarife parametresinden; Kocaeli 1. grupta; tutar ve yıl sayfada, form doldurulmadan
$vkSmHtml = $vkSayfa('smmm-ucret-tarifesi-hesaplama');
$vkTarife = App\Tools\Smmmucret\Calculator::tarife();
preg_match('#<section class="plan-wrap" id="il-gruplari">(.*?)</section>#s', $vkSmHtml, $vkBolum);
$vkBolum = html_entity_decode($vkBolum[1] ?? '');
preg_match('#<li><strong>1\. grup \((\d+) il\):</strong> ([^<]*)</li>#u', $vkBolum, $vkG1);
// Tutar ile "TL" arasında bölünmez boşluk olabilir
$vkTutar = static fn (float $n): bool => (bool) preg_match('/<td class="r">' . preg_quote(tl($n), '/') . '\\s*TL<\/td>/u', $vkBolum);
$eq('SMMM il grubu tablosu: başlıkta yıl, Kocaeli 1. grupta, 81 il, basit usul tutarı tarifeden', [
    str_contains($vkBolum, 'İl grupları ve aylık defter tutma ücreti (' . BaslikYili::aracYili('smmm-ucret-tarifesi-hesaplama') . ')'),
    in_array('Kocaeli', explode(', ', $vkG1[2] ?? ''), true), (int) ($vkG1[1] ?? 0),
    count(App\Tools\Smmmucret\Calculator::iller()), $vkTutar((float) $vkTarife['basit_iscisiz'][0]),
    $vkTutar((float) $vkTarife['isletme_ticari'][0][0]), str_contains(mb_strtolower($vkBolum), 'teklif'),
], [true, true, 18, 81, true, true, false]);

$_GET = $vkGetSakla;
Cache::clear();
