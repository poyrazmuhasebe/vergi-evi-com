<?php
declare(strict_types=1);

/**
 * Kaynak şeffaflığı ve doğrudan yanıt:
 *  - Hesaplama yöntemi ve kaynaklar ile Değişiklik günlüğü sayfaları (alt bilgi bağlantısı, seo_meta, işleten unvansız); günlük
 *    tablosu kayıtlardan üretilir ve sayfa tarihi en son olayın tarihidir.
 *  - Hakkımızda: araç sayısı gerçek sayı ({{arac_sayisi}}), site ile WhatsApp bürosu ayrımı; İletişim'de aynı not.
 *  - "Son kontrol: GG.AA.YYYY" metinleri tek biçimde ("Kaynaklarla son karşılaştırma") ve makine okunur <time> ile gösterilir.
 *  - Başlığında 2027 yazan oran sayfalarının ilk cümlesi değer açıklanmadıysa bunu söyler, açıklanınca kendiliğinden değişir.
 *  - Girdisiz araç sayfasında sonuç kutusu "0,00 TL" göstermez; her aracın H1 altında kendi giriş cümlesi vardır.
 *  - Migration 0121–0123: önceki varsayılan güncellenir, panel değişikliği korunur (not), ikinci koşu değiştirmez.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;
use App\Core\DegisiklikGunlugu;
use App\Core\LegalText;
use App\Core\Request;
use App\Core\Tools;

$hyDb = Database::instance();
$hyKeepGet = $_GET;
$_GET = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$hyRender = static function (string $uri, callable $fn): string {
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
    }
    return $html;
};
$hySayfa = static fn (string $slug): string => $hyRender('/' . $slug, static fn () => (new App\Controllers\PageController())->resolve(new Request(), $slug));
$hyMetin = static fn (string $h): string => html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$hyUnvan = static fn (string $s): bool => (bool) preg_match('/\bsmmm\b(?!-)|serbest muhasebeci|mali müşavir \(|mali müşavir tarafından/iu', $s);
$hyKurumsal = require ROOT_PATH . '/database/content/kurumsal-sayfalar.php';

// ---------------------------------------------------------------- yeni sayfalar
$hyYontem = $hySayfa('hesaplama-yontemi-ve-kaynaklar');
$hyGunluk = $hySayfa('degisiklik-gunlugu');
$hySeo = require ROOT_PATH . '/database/content/seo.php';
$eq('yöntem ve günlük sayfaları: yayında, alt bilgide, seo_meta dolu, unvansız, yer tutucu kalmaz', [
    str_contains($hyYontem, '<h1') && str_contains($hyYontem, 'Hesaplama Yöntemi ve Kaynaklar'),
    str_contains($hyGunluk, '<h1') && str_contains($hyGunluk, 'Değişiklik Günlüğü'),
    (int) $hyDb->value("SELECT COUNT(*) FROM pages WHERE slug IN ('hesaplama-yontemi-ve-kaynaklar', 'degisiklik-gunlugu') AND is_active = 1 AND show_in_footer = 1"),
    (int) $hyDb->value("SELECT COUNT(*) FROM menu_items WHERE location = 'footer' AND url IN ('/hesaplama-yontemi-ve-kaynaklar', '/degisiklik-gunlugu') AND is_active = 1"),
    $hyDb->value('SELECT title FROM seo_meta WHERE route_key = ?', ['page:degisiklik-gunlugu']) === $hySeo['page:degisiklik-gunlugu'][0],
    $hyUnvan($hyKurumsal['hesaplama-yontemi-ve-kaynaklar'][1] . $hyKurumsal['degisiklik-gunlugu'][1]),
    str_contains($hyYontem . $hyGunluk, '{{'),
    str_contains($hyYontem, 'href="https://www.resmigazete.gov.tr/"') && str_contains($hyYontem, 'href="https://www.mevzuat.gov.tr/"'),
], [true, true, 2, 2, true, false, false, true]);
foreach (['page:hesaplama-yontemi-ve-kaynaklar', 'page:degisiklik-gunlugu'] as $hyK) {
    $eq("seo: {$hyK} başlık ≤ 60, açıklama 140–160", [mb_strlen($hySeo[$hyK][0]) <= 60, mb_strlen($hySeo[$hyK][1]) >= 140 && mb_strlen($hySeo[$hyK][1]) <= 160], [true, true]);
}
$eq('sitemap: iki yeni sayfa listelenir', [
    str_contains(App\Controllers\SeoController::sitemapXml(), '/hesaplama-yontemi-ve-kaynaklar</loc>'),
    str_contains(App\Controllers\SeoController::sitemapXml(), '/degisiklik-gunlugu</loc>'),
], [true, true]);

// ---------------------------------------------------------------- değişiklik günlüğü: kayıtlardan üretilir
$hyArac = $hyDb->fetch("SELECT id, slug, name, content_updated_at FROM tools WHERE slug = 'kdv-hesaplama'");
$hySayfaRow = $hyDb->fetch("SELECT id, updated_at FROM pages WHERE slug = 'asgari-ucret' AND section = 'oranlar'");
$hyBugun = App\Core\Saat::bugun();
$hyTaze = $hyBugun->format('Y-m-d') . ' 23:59:59'; // aynı gün koşan göçün yazdığı içerik tarihinden de yeni
$hyEski = $hyBugun->modify('-200 days')->format('Y-m-d') . ' 09:00:00';
$hyDb->query('UPDATE tools SET content_updated_at = ? WHERE id = ?', [$hyTaze, $hyArac['id']]);
$hyDb->query('UPDATE pages SET updated_at = ? WHERE id = ?', [$hyEski, $hySayfaRow['id']]);
$hyO = DegisiklikGunlugu::olaylar();
// Grup satırındaki sayfalar da aranır (aynı gün aynı türde birden çok değişiklik tek satırda toplanır)
$hyDuz = static fn (array $o): array => array_merge([], ...array_map(static fn (array $r): array => $r['ogeler'] !== [] ? $r['ogeler'] : [['ad' => $r['ad'], 'url' => $r['url']]], $o));
$hyAdlar = array_column($hyDuz($hyO), 'ad');
$hyH = DegisiklikGunlugu::html();
$eq('günlük: yeni araç içerik tarihi listede (en üstte), 90 günden eski sayfa yok, tablo erişilebilir, en çok 150 satır', [
    $hyO[0]['tarih'] ?? null, in_array((string) $hyArac['name'], $hyAdlar, true),
    in_array('Asgari Ücret 2027', $hyAdlar, true) || (bool) array_filter($hyDuz($hyO), static fn ($r) => $r['url'] === '/oranlar/asgari-ucret'),
    str_contains($hyH, '<caption>') && str_contains($hyH, '<th scope="col">Tarih</th>') && str_contains($hyH, '<time datetime="' . $hyBugun->format('Y-m-d') . '">'),
    str_contains($hyH, 'href="' . e(path('/araclar/kdv-hesaplama')) . '"'),
    count($hyO) <= DegisiklikGunlugu::SATIR,
    DegisiklikGunlugu::sonTarih(),
], [$hyTaze, true, false, true, true, true, $hyTaze]);
App\Core\Cache::clear();
$hyGunluk2 = $hySayfa('degisiklik-gunlugu');
$eq('günlük sayfası: tablo SSR, görünür tarih en son olay', [
    str_contains($hyGunluk2, '<table class="tbl tbl-oran">') && str_contains($hyGunluk2, e((string) $hyArac['name'])),
    str_contains($hyGunluk2, $hyBugun->format('d.m.Y')),
], [true, true]);
$hyDb->query('UPDATE tools SET content_updated_at = ? WHERE id = ?', [$hyArac['content_updated_at'], $hyArac['id']]);
$hyDb->query('UPDATE pages SET updated_at = ? WHERE id = ?', [$hySayfaRow['updated_at'], $hySayfaRow['id']]);
App\Core\Cache::clear();

// Gruplama: aynı gün dört araç → tek satır ("N araç" + açılır listede bağlantılar); beta araç (noindex) girmez
$hyGun = $hyBugun->modify('-5 days')->format('Y-m-d');
$hyDortlu = $hyDb->fetchAll("SELECT id, name, slug, content_updated_at FROM tools WHERE is_active = 1 AND status = 'live' AND slug <> 'kdv-hesaplama' ORDER BY id LIMIT 4");
$hyBeta = $hyDb->fetch("SELECT id, name, status, content_updated_at FROM tools WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
$hyBetaDurum = (string) $hyBeta['status'];
foreach ($hyDortlu as $i => $hyT) {
    $hyDb->query('UPDATE tools SET content_updated_at = ? WHERE id = ?', [$hyGun . ' 1' . $i . ':00:00', $hyT['id']]);
}
$hyDb->query("UPDATE tools SET status = 'beta', content_updated_at = ? WHERE id = ?", [$hyGun . ' 18:00:00', $hyBeta['id']]);
$hyO2 = DegisiklikGunlugu::olaylar();
$hyGrup = array_values(array_filter($hyO2, static fn (array $r): bool => $r['tur'] === 'Araç' && str_starts_with($r['tarih'], $hyGun)));
$hyGrupAd = array_column($hyGrup[0]['ogeler'] ?? [], 'ad');
$hyH2 = DegisiklikGunlugu::html();
$eq('günlük gruplama: aynı gün aynı tür tek satır, sayı + açılır liste, beta araç yok, başlık gruplamayı söyler', [
    count($hyGrup), (bool) preg_match('/^\d+ araç$/u', (string) ($hyGrup[0]['ad'] ?? '')),
    count($hyGrup[0]['ogeler'] ?? []) >= 4 && !array_diff(array_column($hyDortlu, 'name'), $hyGrupAd),
    ($hyGrup[0]['tarih'] ?? '') === $hyGun . ' 13:00:00',
    in_array((string) $hyBeta['name'], array_column($hyDuz($hyO2), 'ad'), true),
    str_contains($hyH2, '<details><summary>' . e((string) ($hyGrup[0]['ad'] ?? ''))) && str_contains($hyH2, 'href="' . e(path('/araclar/' . $hyDortlu[0]['slug'])) . '"'),
    str_contains($hyH2, 'tek satırda toplanır'),
], [1, true, true, true, false, true, true]);
foreach ($hyDortlu as $hyT) {
    $hyDb->query('UPDATE tools SET content_updated_at = ? WHERE id = ?', [$hyT['content_updated_at'], $hyT['id']]);
}
$hyDb->query('UPDATE tools SET status = ?, content_updated_at = ? WHERE id = ?', [$hyBetaDurum, $hyBeta['content_updated_at'], $hyBeta['id']]);
App\Core\Cache::clear();

// ---------------------------------------------------------------- Hakkımızda ve İletişim
$hyHk = $hyMetin($hySayfa('hakkimizda'));
$hySayi = count(Tools::yayindakiHesapAraclari());
$hyIl = $hyMetin($hySayfa('iletisim'));
$eq('hakkımızda: gerçek araç sayısı, büro ayrımı, yöntem ve günlük bağlantısı; iletişim: bağımsız site notu', [
    str_contains($hyHk, "Sitede {$hySayi} hesaplama aracı"), str_contains($hyHk, "100'ü aşkın"),
    str_contains($hyHk, 'Muhasebe bürosu değildir') && str_contains($hyHk, 'siteden ayrı bir mali müşavirlik bürosuna'),
    str_contains($hyHk, 'Hesaplama yöntemi ve kaynaklar') && str_contains($hyHk, 'Değişiklik günlüğü'),
    str_contains($hyIl, 'bağımsız bir bilgi sitesidir ve mali müşavirlik hizmeti vermez') && str_contains($hyIl, 'WhatsApp bağlantısı siteden ayrı bir mali müşavirlik bürosuna gider.') && !str_contains($hyIl, 'yönlendirdiği kişi'),
], [true, false, true, true, true]);

// ---------------------------------------------------------------- "Son kontrol" tek biçim
$eq('kaynak karşılaştırma tarihi: tek biçim, <time>, cümle içi ifade değişmez', [
    LegalText::kaynakKontrolu('<p>Son kontrol: 02.12.2026</p>'),
    LegalText::kaynakKontrolu('<li>(son kontrol tarihi 15.12.2026)</li>'),
    LegalText::kaynakKontrolu('<p>Dayanak eşlemesi son kontrol 02.12.2026 tarihinde yapıldı.</p>'),
], ['<p>Kaynaklarla son karşılaştırma: <time datetime="2026-12-02">02.12.2026</time></p>',
    '<li>(kaynaklarla son karşılaştırma: <time datetime="2026-12-15">15.12.2026</time>)</li>',
    '<p>Dayanak eşlemesi son kontrol 02.12.2026 tarihinde yapıldı.</p>']);
$hyKalan = [];
foreach ($hyDb->fetchAll("SELECT slug, content FROM pages WHERE is_active = 1 AND section IN ('oranlar', 'rehber')") as $hyP) {
    if (preg_match('/(?:^|>|\. )Son kontrol:? \d/u', LegalText::apply((string) $hyP['content']))) {
        $hyKalan[] = $hyP['slug'];
    }
}
foreach ($hyDb->fetchAll('SELECT slug, content FROM tools WHERE is_active = 1') as $hyT) {
    if (preg_match('/(?:^|>|\. )Son kontrol:? \d/u', LegalText::apply((string) $hyT['content']))) {
        $hyKalan[] = $hyT['slug'];
    }
}
$eq('kaynak karşılaştırma tarihi: oran, rehber ve araç sayfalarında eski "Son kontrol" biçimi kalmaz', $hyKalan, []);

// ---------------------------------------------------------------- 2027 başlıklı oran sayfalarının ilk cümlesi
$hyOzet = [];
foreach (['asgari-ucret', 'gelir-vergisi-dilimleri', 'sgk-taban-tavan', 'kidem-tazminati-tavani', 'mtv-tutarlari', 'harc-tutarlari'] as $hyS) {
    $hyC = (string) $hyDb->value("SELECT content FROM pages WHERE slug = ? AND section = 'oranlar'", [$hyS]);
    $hyIlk = '';
    if (preg_match('#<p>(.*?)</p>#su', App\Controllers\PageController::content(['content' => $hyC]), $hyM)) {
        $hyIlk = $hyMetin($hyM[1]);
    }
    $hyOzet[$hyS] = str_starts_with($hyC, '<p>{{yeniyil:ozet-') && ((bool) preg_match('/^.{3,80} (henüz açıklanmadı; aşağıdaki tutarlar 2026 yılına aittir|açıklandı:|kısmen açıklandı:)/u', $hyIlk));
}
$eq('2027 başlıklı oran sayfaları: ilk cümle 2027 durumunu söyler (yer tutucudan)', array_keys(array_filter($hyOzet, static fn ($v) => !$v)), []);
$eq('yeni yıl özet cümlesi: bilinmeyen kalem boş kalmaz, biçim', [
    App\Core\YeniYil::metin('ozet-yok-boyle-2027') === null || App\Core\YeniYil::metin('ozet-yok-boyle-2027') === '',
], [true]);

// ---------------------------------------------------------------- girdisiz araç sayfası: sonuç kutusunda 0,00 TL yok; giriş cümlesi
$hySifir = [];
$hyGirisYok = [];
foreach (['damga', 'giderpusulasi', 'smm', 'stopaj', 'kirastopaji', 'emlak', 'yemekyol', 'veraset', 'otv', 'degerlikonut', 'vergicezasi', 'kdv'] as $hyMod) {
    $hyTool = null;
    foreach (Tools::active() as $t) {
        if (($t['module'] ?? '') === $hyMod) {
            $hyTool = $t;
        }
    }
    if (!$hyTool) {
        continue;
    }
    $hyHtml = $hyRender('/araclar/' . $hyTool['slug'], static fn () => (new App\Controllers\ToolController())->show(new Request(), $hyTool));
    if (preg_match('#>\s*0,00(?:&nbsp;|\x{00A0}| )TL\s*<#u', $hyHtml)) {
        $hySifir[] = $hyMod;
    }
}
$eq('girdisiz sonuç kutusu "0,00 TL" yerine "—" (12 araç)', $hySifir, []);
$hyMetas = App\Core\CodeSync::metas();
foreach ($hyMetas as $hySlug => $hyM) {
    if (($hyM['status'] ?? '') !== 'planned' && trim((string) ($hyM['intro'] ?? '')) === '') {
        $hyGirisYok[] = $hySlug;
    }
}
$hyIntro = array_map(static fn ($m) => trim(strip_tags((string) ($m['intro'] ?? ''))), $hyMetas);
$hyAcilis = array_count_values(array_map(static fn ($s) => implode(' ', array_slice(preg_split('/\s+/u', $s) ?: [], 0, 3)), $hyIntro));
$eq('giriş cümlesi: her araçta var, aynı cümle iki araçta yok, "bilgilendirme amaçlıdır" kuyruğu yok, aynı üç kelimeyle açılan en çok 3 araç', [
    $hyGirisYok,
    count($hyIntro) - count(array_unique($hyIntro)),
    array_keys(array_filter($hyIntro, static fn ($s) => (bool) preg_match('/bilgilendirme amaçlıdır/iu', $s))),
    max($hyAcilis) <= 3,
], [[], 0, [], true]);

// ---------------------------------------------------------------- migration 0121–0123: önceki varsayılan, panel değişikliği, idempotent
$hyM21 = require ROOT_PATH . '/database/migrations/0121_arac_giris_metni_ve_resmi_kaynak_baglantilari.php';
$hyM22 = require ROOT_PATH . '/database/migrations/0122_oran_sayfalari_yil_durumu_ve_kaynak_baglantilari.php';
$hyM23 = require ROOT_PATH . '/database/migrations/0123_hesaplama_yontemi_ve_degisiklik_gunlugu_sayfalari.php';
$hyGeri = require ROOT_PATH . '/dev/tests/veri/icerik-0121-oncesi.php';
$hyOran = require ROOT_PATH . '/database/content/oranlar.php';
// 0150 sadeleştirmesinden önceki metin (dondurulmuş): önceki varsayılan ondan geri kurulur
$hy0150Oncesi = require ROOT_PATH . '/database/migrations/veri/0150_onceki_metinler.php';
$hyYasal = require ROOT_PATH . '/database/content/yasal-metinler.php';
$hyNot = static fn (string $m): int => (int) $hyDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE ?", [$m . ':%']);
$hySakla = [
    'asgari' => $hyDb->value("SELECT content FROM pages WHERE slug = 'asgari-ucret' AND section = 'oranlar'"),
    'gecikme' => $hyDb->value("SELECT content FROM pages WHERE slug = 'gecikme-zammi-ve-tecil-faizi-orani' AND section = 'oranlar'"),
    'hakkimizda' => $hyDb->value("SELECT content FROM pages WHERE slug = 'hakkimizda' AND section = ''"),
    'iletisim' => $hyDb->value("SELECT content FROM pages WHERE slug = 'iletisim' AND section = ''"),
];
// 0122: önceki varsayılan → yeni; panelden düzenlenmiş sayfa: yalnız bağlantı eklenir, not düşer
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'asgari-ucret' AND section = 'oranlar'", [strtr($hy0150Oncesi['asgari-ucret'] ?? $hyOran['asgari-ucret'][1], $hyGeri['oranlar']['asgari-ucret'])]);
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'gecikme-zammi-ve-tecil-faizi-orani' AND section = 'oranlar'",
    ['<p>Panelden yazılmış metin.</p><h2>Kaynaklar</h2><ul><li>6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun, md. 51</li></ul>']);
$hyN22 = $hyNot('0122');
$hyM22['up']($hyDb);
$hyGec = (string) $hyDb->value("SELECT content FROM pages WHERE slug = 'gecikme-zammi-ve-tecil-faizi-orani' AND section = 'oranlar'");
$hyA = [
    rtrim((string) $hyDb->value("SELECT content FROM pages WHERE slug = 'asgari-ucret' AND section = 'oranlar'")) === rtrim($hyOran['asgari-ucret'][1]),
    str_contains($hyGec, 'Panelden yazılmış metin.') && str_contains($hyGec, 'MevzuatNo=6183&amp;'),
    $hyNot('0122') - $hyN22,
];
$hyOnce = $hyDb->fetchAll("SELECT slug, content FROM pages ORDER BY id");
$hyM22['up']($hyDb);
$hyA[] = $hyDb->fetchAll("SELECT slug, content FROM pages ORDER BY id") === $hyOnce;
$eq('migration 0122: eski varsayılan güncellenir, düzenlenmiş sayfaya yalnız bağlantı, ilk cümle değişmeyen sayfada not yok, idempotent', $hyA, [true, true, 0, true]);
// İlk cümlesi bekleyen sayfa panelden düzenlenmişse not
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'asgari-ucret' AND section = 'oranlar'", ['<p>Panelden düzenlendi.</p>']);
$hyN22 = $hyNot('0122');
$hyM22['up']($hyDb);
$eq('migration 0122: ilk cümlesi bekleyen düzenlenmiş sayfa korunur, not düşer', [
    $hyDb->value("SELECT content FROM pages WHERE slug = 'asgari-ucret' AND section = 'oranlar'"), $hyNot('0122') - $hyN22,
], ['<p>Panelden düzenlendi.</p>', 1]);

// 0123: önceki varsayılan → yeni; düzenlenmiş sayfa korunur + not; yeni sayfalar ve menü tekrar eklenmez
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'iletisim' AND section = ''", [strtr($hyYasal['iletisim'][1], $hyGeri['yasal-metinler']['iletisim'])]);
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'hakkimizda' AND section = ''", ['<p>Panelden düzenlendi.</p>']);
$hyN23 = $hyNot('0123');
$hyMenu = (int) $hyDb->value('SELECT COUNT(*) FROM menu_items');
$hyM23['up']($hyDb);
$hyM23['up']($hyDb);
$eq('migration 0123: eski varsayılan güncellenir, düzenlenmiş korunur (not), sayfa ve menü tekrar eklenmez', [
    rtrim((string) $hyDb->value("SELECT content FROM pages WHERE slug = 'iletisim' AND section = ''")) === rtrim($hyYasal['iletisim'][1]),
    $hyDb->value("SELECT content FROM pages WHERE slug = 'hakkimizda' AND section = ''"),
    $hyNot('0123') - $hyN23,
    (int) $hyDb->value("SELECT COUNT(*) FROM pages WHERE slug IN ('hesaplama-yontemi-ve-kaynaklar', 'degisiklik-gunlugu')"),
    (int) $hyDb->value('SELECT COUNT(*) FROM menu_items') - $hyMenu,
], [true, '<p>Panelden düzenlendi.</p>', 2, 2, 0]);

// 0121: giriş metni boş araç (başka araçlarda giriş metni olan kurulum) doldurulur; düzenlenmiş içerikte künye eklenmez, bağlantı eklenir, not
$hyKdv = $hyDb->fetch("SELECT id, intro FROM tools WHERE slug = 'kdv-hesaplama'");
$hyKidem = $hyDb->fetch("SELECT id, content FROM tools WHERE slug = 'kidem-tazminati-hesaplama'");
$hyKodKdv = (string) ((require APP_PATH . '/tools/kdv/meta.php')['intro'] ?? '');
$hyDb->query('UPDATE tools SET intro = NULL WHERE id = ?', [$hyKdv['id']]);
$hyMaas = $hyDb->fetch("SELECT id, intro FROM tools WHERE slug = 'maas-hesaplama'");
$hyDb->query('UPDATE tools SET intro = ? WHERE id = ?', ['Başka bir aracın giriş metni.', $hyMaas['id']]); // giriş metni olan kurulum
$hyDb->query("DELETE FROM code_sync WHERE tool_slug = 'kdv-hesaplama' AND field = 'intro'");
$hyDb->query('UPDATE tools SET content = ? WHERE id = ?', ['<h2>Yasal dayanak</h2><ul><li>4857 sayılı İş Kanunu, md. 32</li></ul>', $hyKidem['id']]);
$hyN21 = $hyNot('0121');
$hyM21['up']($hyDb);
$hyKidemSon = (string) $hyDb->value('SELECT content FROM tools WHERE id = ?', [$hyKidem['id']]);
$hyB = [
    $hyDb->value('SELECT intro FROM tools WHERE id = ?', [$hyKdv['id']]) === $hyKodKdv && $hyKodKdv !== '',
    str_contains($hyKidemSon, 'MevzuatNo=4857&amp;') && !str_contains($hyKidemSon, '33119'),
    $hyNot('0121') - $hyN21,
];
$hyOnce = $hyDb->fetchAll('SELECT slug, intro, content FROM tools ORDER BY id');
$hyM21['up']($hyDb);
$hyB[] = $hyDb->fetchAll('SELECT slug, intro, content FROM tools ORDER BY id') === $hyOnce;
$eq('migration 0121: boş giriş metni dolar, düzenlenmiş içeriğe yalnız bağlantı + not, idempotent', $hyB, [true, true, 1, true]);
$hyDb->query('UPDATE tools SET intro = ? WHERE id = ?', [$hyKdv['intro'], $hyKdv['id']]);
$hyDb->query('UPDATE tools SET intro = ? WHERE id = ?', [$hyMaas['intro'], $hyMaas['id']]);
$hyDb->query('UPDATE tools SET content = ? WHERE id = ?', [$hyKidem['content'], $hyKidem['id']]);
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'asgari-ucret' AND section = 'oranlar'", [$hySakla['asgari']]);
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'gecikme-zammi-ve-tecil-faizi-orani' AND section = 'oranlar'", [$hySakla['gecikme']]);
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'hakkimizda' AND section = ''", [$hySakla['hakkimizda']]);
$hyDb->query("UPDATE pages SET content = ? WHERE slug = 'iletisim' AND section = ''", [$hySakla['iletisim']]);
App\Core\Cache::clear();
$_GET = $hyKeepGet;
