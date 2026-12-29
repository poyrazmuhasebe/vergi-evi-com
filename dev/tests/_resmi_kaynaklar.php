<?php
declare(strict_types=1);

/**
 * Resmî kaynak bağlantıları (App\Core\ResmiKaynaklar) ve bunları veritabanı içeriğine uygulayan migration.
 * - Yalnız doğrulanmış adresler (kanun numarası + tertip listesi, Resmî Gazete gün listesi) üretilir; listede olmayan numara/tarih düz kalır.
 * - Yalnız kaynak bölümü (h2 "Yasal dayanak…"/"Kaynaklar") bağlanır; var olan bağlantıya dokunulmaz; dönüşüm idempotenttir.
 * - Kaynak dosyalar (meta.php, oranlar.php) dönüşümden geçmiş hâldedir; veritabanı içeriği migration sonrası aynıdır.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;
use App\Core\ResmiKaynaklar as RK;

$rkIzinli = [];
foreach (RK::KANUNLAR as $rkNo => $rkTertip) {
    $rkIzinli[(string) RK::kanunUrl((int) $rkNo)] = true;
}
foreach (RK::RESMI_GAZETE as $rkGun) {
    [$rkIso, $rkM] = array_pad(explode('/M', $rkGun), 2, '0');
    $rkIzinli[RK::resmiGazeteUrl($rkIso, (int) $rkM)] = true;
}
// Sayı sayfası yerine doğrudan karar metnine giden, açılıp okunmuş adres: Asgari Ücret Tespit Komisyonu Kararı 2026/1 (göç 0159)
$rkIzinli['https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf'] = true;
// 12107 sayılı Cumhurbaşkanı Kararı, RG 10.12.2026/33456: Bahamalar ve Curaçao'ya ödemelerde vergi kesintisi (göç 0160)
$rkIzinli['https://www.resmigazete.gov.tr/eskiler/2026/12/20261210-3.pdf'] = true;
$rkDisAdresler = static function (string $html): array {
    preg_match_all('#href="(https://www\.(?:mevzuat|resmigazete)\.gov\.tr/[^"]*)"#', $html, $m);
    return array_map(static fn (string $u): string => html_entity_decode($u, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $m[1]);
};

// Birim: bölüm sınırı, var olan bağlantı, bilinmeyen numara/tarih, kısaltma, tek bağlantı kuralı
$rkGirdi = '<p>4857 sayılı İş Kanunu</p><h2>Yasal dayanak</h2><p><a href="/x">4857 sayılı İş Kanunu</a> ve 4857 sayılı İş Kanunu md. 17, '
    . '9999 sayılı Kanun, Resmî Gazete 01.01.2020, 193 sayılı GVK ve 193 sayılı Gelir Vergisi Kanunu; 27.08.2025 tarihli ve 33000 sayılı Resmî Gazete</p>'
    . '<h2>Diğer</h2><p>213 sayılı VUK</p>';
$rkCikti = RK::bagla($rkGirdi);
$eq('resmî kaynak: bölüm dışı düz, var olan bağlantı korunur, bilinmeyen numara/tarih bağlanmaz, her adres bir kez', [
    str_starts_with($rkCikti, '<p>4857 sayılı İş Kanunu</p>'),
    str_contains($rkCikti, '<a href="/x">4857 sayılı İş Kanunu</a>'),
    substr_count($rkCikti, 'MevzuatNo=4857&amp;'), substr_count($rkCikti, 'MevzuatNo=193&amp;'),
    str_contains($rkCikti, 'MevzuatNo=9999'), str_contains($rkCikti, '2020/01/20200101'),
    str_contains($rkCikti, 'href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm"'),
    str_ends_with($rkCikti, '<h2>Diğer</h2><p>213 sayılı VUK</p>'),
    RK::bagla($rkCikti) === $rkCikti,
], [true, true, 1, 1, false, false, true, true, true]);
$eq('resmî kaynak: kaynak bölümü yoksa metin aynen döner', RK::bagla('<h2>Formül</h2><p>4857 sayılı İş Kanunu</p>'), '<h2>Formül</h2><p>4857 sayılı İş Kanunu</p>');

// Kaynak dosyalar: dönüşümden geçmiş (idempotent), yalnız beyaz listedeki adresler, kaynak bölümünde en az bir bağlantı
$rkModuller = ['kidem', 'ihbar', 'istencikis', 'maas', 'nettenbrute', 'asgariucret', 'yillikizin', 'fazlamesai', 'issizlik', 'kdv', 'kdvtevkifat',
    'gelirvergisi', 'tapuharci', 'harc', 'otv', 'mtv', 'stopaj', 'kiraartis', 'emeklilik', 'bagkurprimi', 'emeklimaasi', 'sgkcikis'];
$rkSorun = [];
$rkSluglar = [];
foreach ($rkModuller as $rkMod) {
    $rkMeta = require ROOT_PATH . '/app/tools/' . $rkMod . '/meta.php';
    $rkSluglar[$rkMod] = (string) $rkMeta['slug'];
    $rkC = (string) ($rkMeta['content'] ?? '');
    if (RK::bagla($rkC) !== $rkC) {
        $rkSorun[] = $rkMod . ': dönüşüm uygulanmamış';
    }
    $rkAdr = $rkDisAdresler($rkC);
    if (!$rkAdr) {
        $rkSorun[] = $rkMod . ': resmî kaynak bağlantısı yok';
    }
    foreach ($rkAdr as $rkU) {
        if (!isset($rkIzinli[$rkU])) {
            $rkSorun[] = $rkMod . ': doğrulanmamış adres ' . $rkU;
        }
    }
}
$rkOranlar = require ROOT_PATH . '/database/content/oranlar.php';
$rkOran = '';
array_walk_recursive($rkOranlar, static function ($v, $k) use (&$rkOran): void {
    if (is_string($v) && str_contains($v, '{{tablo:kidem-tavan-donem}}')) {
        $rkOran = $v;
    }
});
foreach ($rkDisAdresler($rkOran) as $rkU) {
    if (!isset($rkIzinli[$rkU])) {
        $rkSorun[] = 'oranlar: doğrulanmamış adres ' . $rkU;
    }
}
$eq('resmî kaynak: 22 araç ve kıdem tavanı sayfası kaynak dosyası bağlı, adresler beyaz listede', [$rkSorun, $rkOran !== '', RK::bagla($rkOran, ['Kaynaklar']) === $rkOran], [[], true, true]);

// Veritabanı (test kurulumu migration'ları uyguladı): içerik bağlı; migration tekrar koşunca değişmez
$rkDb = Database::instance();
$rkDbOku = static function () use ($rkDb, $rkSluglar): array {
    $out = [];
    foreach ($rkSluglar as $rkS) {
        $out[$rkS] = (string) $rkDb->value('SELECT content FROM tools WHERE slug = ?', [$rkS]);
    }
    $out['oran'] = (string) $rkDb->value("SELECT content FROM pages WHERE slug = 'kidem-tazminati-tavani' AND section = 'oranlar'");
    return $out;
};
$rkOnce = $rkDbOku();
$rkBagsiz = array_keys(array_filter($rkOnce, static fn (string $c): bool => $c !== '' && !$rkDisAdresler($c)));
$rkMig = require ROOT_PATH . '/database/migrations/0097_resmi_kaynak_baglantilari_ve_kidem_tavan_donemleri.php';
$rkMig['up']($rkDb);
$eq('migration 0097: veritabanında bağlantılar ve dönem tablosu var, ikinci koşu değiştirmez', [
    $rkBagsiz, substr_count($rkOnce['oran'], '{{tablo:kidem-tavan-donem}}'), $rkDbOku() === $rkOnce,
], [[], 1, true]);

// Panelden değiştirilmiş sayfa: hedef başlık yoksa yer tutucu eklenmez, not düşülür; bağlantılar yine eklenir
$rkDb->query("UPDATE pages SET content = ? WHERE slug = 'kidem-tazminati-tavani' AND section = 'oranlar'",
    ['<h2>Özet</h2><p>Metin.</p><h2>Kaynaklar</h2><ul><li>1475 sayılı İş Kanunu md. 14</li></ul>']);
$rkNotOnce = (int) $rkDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0097:%'");
$rkMig['up']($rkDb);
$rkSon = (string) $rkDb->value("SELECT content FROM pages WHERE slug = 'kidem-tazminati-tavani' AND section = 'oranlar'");
$eq('migration 0097: düzenlenmiş sayfada yer tutucu eklenmez, not düşülür, kaynak bağlanır', [
    str_contains($rkSon, '{{tablo:kidem-tavan-donem}}'), (int) $rkDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0097:%'") - $rkNotOnce,
    str_contains($rkSon, 'MevzuatNo=1475&amp;'),
], [false, 1, true]);
$rkDb->query("UPDATE pages SET content = ? WHERE slug = 'kidem-tazminati-tavani' AND section = 'oranlar'", [$rkOnce['oran']]);
App\Core\Cache::clear();
