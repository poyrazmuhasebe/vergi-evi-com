<?php
declare(strict_types=1);

/**
 * Başlık şablonu ({Yıl}, site adı eki), SEO içerik dosyası uzunlukları, hata bildirimi sayfa doğrulaması, ilgili araçlar.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Seo;
use App\Core\Tax;
use App\Core\Tools;

$seoY = (string) Tax::period();
$seoS = new Seo();
$seoS->title = 'KDV Hesaplama {Yıl}';
$eq('başlık: {Yıl} dolar, site adı sığıyorsa eklenir', $seoS->fullTitle(), 'KDV Hesaplama ' . $seoY . ' | ' . App\Core\Settings::get('site_name', 'Site Adı'));
$seoS->title = str_repeat('a', 50);
$eq('başlık: 60 karakteri aşacaksa site adı eklenmez', $seoS->fullTitle(), str_repeat('a', 50));
$eq('fill: yer tutucusuz metin aynı', Seo::fill('Asgari ücret'), 'Asgari ücret');

// SEO içerik dosyası: her başlık ≤ 60, açıklama 140–160 karakter ({Yıl} 4 karakter; {{ad:anahtar}} bugünkü değeriyle ölçülür,
// çözülemeyen yer tutucu hata sayılır)
$bad = [];
foreach (require ROOT_PATH . '/database/content/seo.php' as $seoK => [$seoT, $seoD]) {
    if (App\Core\CardValue::fill($seoT) === null || App\Core\CardValue::fill($seoD) === null) {
        $bad[] = $seoK . ' (çözülemeyen yer tutucu)';
        continue;
    }
    $seoT = str_replace('{Yıl}', '2026', (string) App\Core\CardValue::fill($seoT));
    $seoD = (string) App\Core\CardValue::fill($seoD);
    // Haberler: kurum adları koddaki kaynak listesinden (HaberController)
    $seoKurum = ['{kurumlar}' => App\Core\Duyurular::kurumMetni(true), '{kurumlar_tam}' => App\Core\Duyurular::kurumMetni()];
    $seoT = strtr($seoT, $seoKurum);
    $seoD = strtr($seoD, $seoKurum);
    $seoD = str_replace('{Yıl}', '2026', $seoD);
    // kurum:<slug> yalnız kısa başlık taşır (açıklama boş → KurumController üretir)
    if (mb_strlen($seoT) > 60 || (!(str_starts_with($seoK, 'kurum:') && $seoD === '') && (mb_strlen($seoD) < 140 || mb_strlen($seoD) > 160))) {
        $bad[] = $seoK . ' (' . mb_strlen($seoT) . '/' . mb_strlen($seoD) . ')';
    }
}
$eq('seo.php uzunlukları', $bad, []);

// Hata bildirimi: yalnız site içi yol
$seoM = new ReflectionMethod(App\Controllers\HataBildirController::class, 'sayfa');
$eq('hata bildir: site içi yol', $seoM->invoke(null, '/araclar/kdv-hesaplama'), '/araclar/kdv-hesaplama');
$eq('hata bildir: tam adres yola indirgenir', $seoM->invoke(null, 'http://localhost:8020/oranlar/asgari-ucret-2027'), '/oranlar/asgari-ucret-2027');
$eq('hata bildir: dış/zararlı değerler reddedilir', [$seoM->invoke(null, '//kotu.example/x'), $seoM->invoke(null, 'javascript:alert(1)'), $seoM->invoke(null, '/a"><script>')], ['', '', '']);

// İlgili araçlar: her aktif araçta en az 3, kendisi yok
$az = [];
foreach (Tools::active() as $seoTool) {
    $seoR = Tools::related($seoTool);
    if (count($seoR) < 3 || in_array($seoTool['id'], array_column($seoR, 'id'), true)) {
        $az[] = $seoTool['slug'];
    }
}
$eq('ilgili araçlar: her araçta ≥ 3', $az, []);

// Panel başlığındaki {{ad:anahtar}} parametreden çözülür (kira oranı ve ayı değişince başlık kendiliğinden güncellenir)
$eq('seo yer tutucu: kira başlığı ay ve oranla çözülür',
    (bool) preg_match('/^Kira Artış Oranı \p{Lu}\p{Ll}+ \d{4}: %\d+,\d{2}$/u', (string) App\Core\CardValue::fill('Kira Artış Oranı {{kira:uygulama-ay}}: %{{kira:oran}}')), true);
$eq('seo yer tutucu: bilinmeyen anahtar null', App\Core\CardValue::fill('X {{yok:yok}}'), null);

// Cümle içi küçük harf: yalnız cins sözcükler (santral, çağrı merkezi…) küçülür; kısaltma ve özel ad korunur, birleşik nokta (U+0307) oluşmaz
$seoKc = new ReflectionMethod(App\Controllers\KurumController::class, 'cumleIci');
$seoKcSonuc = [$seoKc->invoke(null, 'VİMER Çağrı Hattı'), $seoKc->invoke(null, 'İTO Çağrı Merkezi'), $seoKc->invoke(null, 'Dikmen Yerleşkesi Santral')];
$eq('kurum açıklaması: kısaltma ve özel ad korunur, birleşik nokta yok', [...$seoKcSonuc, str_contains(implode('', $seoKcSonuc), "\u{0307}")],
    ['VİMER çağrı hattı', 'İTO çağrı merkezi', 'Dikmen Yerleşkesi santral', false]);
