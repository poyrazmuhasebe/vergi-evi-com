<?php
declare(strict_types=1);

/**
 * Kurum rehberi: eski hizmet binası hatları, aynı birimin iki kaydının birleşmesi (migration 0135), eski bina hatlarından GİB'de başka kuruma
 * ait olanların kaldırılması (migration 0136) ve il sayfaları (/kurum-numaralari/il/{il}).
 *  - İçerik: taşınmış 8 vergi dairesinde GİB rehberinde olmayan satırlar silinmemiş, notu KurumRehberi::ESKI_BINA_NOTU; GİB'in verdiği yeni bina
 *    numaraları notsuz. Derlemedeki iki grup müdürlüğü ('birlesti') yayımlanmaz, numarası GİB kurumunun altında doğrulanmamış; dizin sırasındaki
 *    yeri boş kalır (sonraki kurumların sort_order'ı kaymaz).
 *  - Görünüm: eski bina hattı listenin sonunda, soluk ve "Eski bina" etiketli; öne çıkan numara ve JSON-LD dışında.
 *  - Migration: eski hâle döndürülüp 0135 koşturulunca ilk hâl; ikinci koşu değişiklik yapmaz; panelden açıklaması yazılmış satıra ve panelden
 *    değiştirilmiş derleme kurumuna dokunmaz, birer not düşer (bir kez). Birleşen kurumun eski adresi GİB kurumuna 301.
 *  - 0136: kaldırılan 15 satırın her biri GİB rehberinde (gib-normal.json) başka bir kurumun numarası; kalan eski bina satırlarının hiçbiri
 *    GİB'de yok (kendi dairesinde olsa 0135 işaretlemezdi). Migration yalnız notu ESKI_BINA_NOTU olan satırı siler; panelden değişmişse not düşer.
 *  - İl sayfası: yalnız 81 ilden biri ve kurumu varsa (İstanbul, Ankara); kurumsuz il ve "Türkiye geneli" 404; başlık ≤ 60 (81 ilin hepsinde),
 *    açıklama ≤ 155, canonical, BreadcrumbList, türe göre gruplar, sitemap ve dizinden bağlantı.
 * dev/test-araclar.php yükler; $eq kullanılabilir. Kanal örneği: MUHASEBE_TEST_KANAL=k5 TEST_DOSYA=_kurum_eski_bina_ve_il_sayfasi
 */

use App\Controllers\KurumController as EbKC;
use App\Core\Database;
use App\Core\KurumRehberi as EbKR;
use App\Core\Request;

$ebDb = Database::instance();
$ebMig = require ROOT_PATH . '/database/migrations/0135_kurum_eski_bina_hatlari_ve_grup_mudurlukleri_birlestirme.php';
$ebVeri = ($ebMig['veri'])();
$ebMig36 = require ROOT_PATH . '/database/migrations/0136_kurum_eski_bina_baska_kurum_numaralari.php';
$ebVeri36 = ($ebMig36['veri'])();
$ebKaldirilan = array_map(static fn ($x) => implode('|', array_slice($x, 0, 4)), $ebVeri36);
$ebBuild = EbKR::build();
$ebKurum = [];
foreach ($ebBuild['kurumlar'] as $k) {
    $ebKurum[$k['ad']] = $k + ['numaralar' => []];
}
$ebAdById = array_column($ebBuild['kurumlar'], 'ad', 'id');
foreach ($ebBuild['numaralar'] as $n) {
    $ebKurum[$ebAdById[$n['kurum_id']]]['numaralar'][] = $n;
}
$ebNot = EbKR::ESKI_BINA_NOTU;

// ---------------------------------------------------------------- içerik dosyası
$ebSay = [];
foreach ($ebKurum as $ad => $k) {
    foreach ($k['numaralar'] as $n) {
        if (EbKR::eskiBinaMi($n)) {
            $ebSay[$ad] = ($ebSay[$ad] ?? 0) + 1;
        }
    }
}
ksort($ebSay);
$eq('eski bina: yalnız taşınmış 8 dairede, daire başına beklenen satır (toplam 149), not metni tek tip', [$ebSay, array_sum($ebSay),
    count(array_unique(array_map(static fn ($n) => $n['aciklama'], array_filter($ebBuild['numaralar'], static fn ($n) => EbKR::eskiBinaMi($n)))))], [[
        'Bayrampaşa Vergi Dairesi' => 8, 'Beyoğlu Vergi Dairesi' => 14, 'Esenyurt Vergi Dairesi' => 18, 'Göztepe Vergi Dairesi' => 31,
        'Hisar Veraset ve Harçlar Vergi Dairesi' => 16, 'Kadıköy Vergi Dairesi' => 29, 'Sarıyer Vergi Dairesi' => 12, 'Silivri Vergi Dairesi' => 21,
    ], 149, 1]);
$ebIsaretli = static fn (string $ad, string $birim, string $tel, string $dah = ''): ?bool => ($x = array_values(array_filter($ebKurum[$ad]['numaralar'],
    static fn ($n) => $n['birim'] === $birim && $n['telefon'] === $tel && $n['dahili'] === $dah))) ? EbKR::eskiBinaMi($x[0]) : null;
$eq('eski bina: GİB yeni bina numaraları notsuz; eski santral, müdür ve dahililer işaretli', [
    $ebIsaretli('Göztepe Vergi Dairesi', 'Santral', '0216 655 06 00'), $ebIsaretli('Göztepe Vergi Dairesi', 'Faks', '0216 570 10 27'),
    $ebIsaretli('Göztepe Vergi Dairesi', 'Santral', '0216 414 53 76'), $ebIsaretli('Göztepe Vergi Dairesi', 'Sicil Servisi', '', '167'),
    $ebIsaretli('Bayrampaşa Vergi Dairesi', 'Santral', '0212 440 81 00'), $ebIsaretli('Bayrampaşa Vergi Dairesi', 'Özlük', '0212 453 85 03'),
    $ebIsaretli('Beyoğlu Vergi Dairesi', 'Sekreterlik', '0212 453 84 92'), $ebIsaretli('Beyoğlu Vergi Dairesi', 'Santral', '0212 293 91 17'),
    $ebIsaretli('Sarıyer Vergi Dairesi', 'Vergilendirme 1', '0212 453 60 14'), $ebIsaretli('Sarıyer Vergi Dairesi', 'Müdür', '0212 218 35 77'),
    $ebIsaretli('Silivri Vergi Dairesi', 'Santral', '0212 727 39 27'), $ebIsaretli('Silivri Vergi Dairesi', 'Santral', '0212 728 51 95'),
    $ebIsaretli('Hisar Veraset ve Harçlar Vergi Dairesi', 'Santral', '0212 402 61 00'), $ebIsaretli('Esenyurt Vergi Dairesi', 'Santral', '0212 620 14 41'),
    $ebIsaretli('Esenyurt Vergi Dairesi', 'Müdür', '0212 620 14 44'), $ebIsaretli('Kadıköy Vergi Dairesi', 'Müdür', '0216 330 97 57'),
    $ebIsaretli('Atışalanı Vergi Dairesi', 'Santral', '0212 440 80 00') ?? false,
], [false, false, true, true, false, true, false, true, false, true, false, true, false, false, true, true, false]);

$ebSira = array_column($ebBuild['kurumlar'], 'sort_order');
$ebAvc = $ebKurum['Avcılar Uygulama Denetim Müdürlüğü']['numaralar'];
$ebEsn = $ebKurum['Esenler Uygulama Denetim Müdürlüğü Büyük Mükellef']['numaralar'];
$eq('birleşme: derleme kurumları yayımlanmaz, numarası GİB kurumunun sonunda doğrulanmamış; dizin sırasında iki boş yer (sonraki sıralar kaymaz)', [
    isset($ebKurum['Avcılar Grup Müdürlüğü']), isset($ebKurum['Esenler Uygulama Grup Müdürlüğü']),
    [end($ebAvc)['birim'], end($ebAvc)['telefon'], end($ebAvc)['kaynak_turu'], end($ebAvc)['aciklama']],
    [end($ebEsn)['birim'], end($ebEsn)['telefon'], end($ebEsn)['kaynak_turu']], $ebAvc[0]['kaynak_turu'],
    max($ebSira) / 10 - count($ebSira), count(array_unique(array_column($ebBuild['kurumlar'], 'id'))) === count($ebSira)],
    [false, false, ['Yoklama', '0212 422 00 33', 'derleme', 'Santralde 3 → 1 tuşlayın'], ['Birim belirtilmemiş', '0212 440 79 19', 'derleme'], 'resmi', 2, true]);
$ebGecici = sys_get_temp_dir() . '/kurum-birlesti-' . getmypid();
@mkdir($ebGecici);
file_put_contents($ebGecici . '/a.php', '<?php return [["kurum" => "X Grup", "birlesti" => "Olmayan Kurum", "tur" => "diger", "il" => "İstanbul", "numaralar" => [["birim" => "Santral", "telefon" => "0212 000 00 00"]]]];');
try {
    EbKR::build($ebGecici);
    $ebHata = '';
} catch (RuntimeException $e) {
    $ebHata = $e->getMessage();
} finally {
    @unlink($ebGecici . '/a.php');
    @rmdir($ebGecici);
}
$eq('birleşme: hedefi bulunamayan birleşme aktarımı durdurur (sessizce kaybolmaz)', str_contains($ebHata, 'Olmayan Kurum'), true);

// Migration verisi = içerik dosyası
$ebUyumsuz = [];
foreach ($ebVeri['eski_bina'] as $ad => $satirlar) {
    foreach ($satirlar as [$birim, $tel, $dah]) {
        if (in_array("{$ad}|{$birim}|{$tel}|{$dah}", $ebKaldirilan, true)) {
            continue; // 0136 kaldırdı
        }
        if ($ebIsaretli($ad, $birim, $tel, $dah) !== true) {
            $ebUyumsuz[] = "{$ad} {$birim} {$tel} {$dah}";
        }
    }
}
foreach ($ebVeri['birlestir'] as [$eskiAd, $hedefAd, , $beklenen]) {
    foreach ($beklenen as [$birim, $tel, $dah, $not]) {
        $x = array_filter($ebKurum[$hedefAd]['numaralar'], static fn ($n) => [$n['birim'], $n['telefon'], $n['dahili'], $n['aciklama'], $n['kaynak_turu']] === [$birim, $tel, $dah, $not, 'derleme']);
        if (!$x || isset($ebKurum[$eskiAd])) {
            $ebUyumsuz[] = $eskiAd;
        }
    }
}
$eq('0135 verisi içerik dosyasıyla aynı (164 eski bina satırı, 0136 kaldırdıkları hariç; 2 birleşme)', [$ebUyumsuz, array_sum(array_map('count', $ebVeri['eski_bina'])), count($ebVeri['birlestir'])], [[], 164, 2]);

// ---------------------------------------------------------------- yayın verisi ve görünüm
$ebAll = EbKR::publicData();
$ebBul = static function (string $ad) use (&$ebAll): ?array {
    foreach ($ebAll as $k) {
        if ($k['ad'] === $ad) {
            return $k;
        }
    }
    return null;
};
$ebGoz = $ebBul('Göztepe Vergi Dairesi');
$ebEskiSira = array_map(static fn ($n) => (int) $n['eski'], $ebGoz['numaralar']);
$eq('görünüm verisi: eski bina hatları listenin sonunda; öne çıkan numara yalnız GİB santrali', [
    $ebEskiSira === array_merge(array_filter($ebEskiSira, static fn ($x) => $x === 0), array_filter($ebEskiSira, static fn ($x) => $x === 1)), array_sum($ebEskiSira),
    EbKR::oneCikan($ebGoz, 3), EbKR::oneCikan($ebBul('Silivri Vergi Dairesi'), 3)],
    [true, 31, [['birim' => 'Santral', 'telefon' => '0216 655 06 00']], [['birim' => 'Santral', 'telefon' => '0212 727 39 27']]]);
$ebSayfa = static function (string $metot, string $arg, string $uri): string {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = $uri;
    $_SERVER['QUERY_STRING'] = '';
    $keep = $_GET;
    $_GET = [];
    ob_start();
    try {
        (new EbKC())->{$metot}(new Request(), $arg);
    } finally {
        $html = (string) ob_get_clean();
        $_GET = $keep;
    }
    return $html;
};
$h = $ebSayfa('goster', (string) $ebGoz['slug'], '/kurum-numaralari/' . $ebGoz['slug']);
preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $h, $ebLd);
$ebLdMetin = implode("\n", $ebLd[1]);
$eq('kurum sayfası: eski bina satırı soluk sınıf + rozet + not; açıklama satırı; JSON-LD\'de eski hat yok; içerik haritası il üzerinden', [
    substr_count($h, '<li class="kr-no kr-no-eski">'), substr_count($h, 'kr-eski-rozet">Eski bina</span>') >= 31, substr_count($h, e($ebNot)),
    str_contains($h, 'etiketli 31 numara'), str_contains($ebLdMetin, '0216 655 06 00'), str_contains($ebLdMetin, '0216 414 53 76'),
    str_contains($ebLdMetin, '"name":"İstanbul","item":"' . url('/kurum-numaralari/il/istanbul') . '"')],
    [31, true, 31, true, true, false, true]);
$h = $ebSayfa('goster', (string) $ebBul('Atışalanı Vergi Dairesi')['slug'], '/kurum-numaralari/x');
$eq('kurum sayfası: taşınmamış dairede eski bina etiketi ve açıklaması yok', [str_contains($h, 'kr-no-eski'), str_contains($h, 'Eski bina')], [false, false]);

// ---------------------------------------------------------------- il sayfası
$ebIller = EbKR::iller($ebAll);
$ebUzun = [];
foreach (EbKR::IL_ADLARI as $il) {
    foreach ([['vergi_dairesi' => [1]], ['sgk' => [1]]] as $g) {
        if (mb_strlen(EbKC::ilBaslik($il, $g)) > 60) {
            $ebUzun[] = EbKC::ilBaslik($il, $g);
        }
    }
}
$eq('il: 81 il, benzersiz adres parçası; il olmayan değer ve bilinmeyen il sayfa almaz; kurumu olan iller 81 ilin hepsi (GİB il rehberi); başlık ≤ 60 (81 il)', [
    count(EbKR::IL_ADLARI), count(array_unique(array_map('slugify', EbKR::IL_ADLARI))), EbKR::ilSlug('İSTANBUL'), EbKR::ilSlug('Türkiye geneli'), EbKR::ilSlug('Kadıköy'),
    EbKR::ilAdi('istanbul'), EbKR::ilAdi('turkiye-geneli'), count($ebIller), array_values(array_diff(array_map('slugify', EbKR::IL_ADLARI), array_keys($ebIller))), $ebUzun, in_array('il', EbKR::AYRILMIS_SLUGLAR, true)],
    [81, 81, 'istanbul', null, null, 'İstanbul', null, 81, [], [], true]);
$ebIst = $ebIller['istanbul']['kurumlar'];
$ebGr = EbKC::ilGruplari($ebIst);
$eq('il grupları: vergi daireleri önce, defterdarlık birimleri ikinci; grup içinde doğal sıra; her kurum bir kez', [array_keys($ebGr), array_sum(array_map('count', $ebGr)) === count($ebIst),
    array_search('2 No\'lu Daimi Takdir Komisyonu', array_column($ebGr['defterdarlik'], 'ad'), true) < array_search('10 No\'lu Daimi Takdir Komisyonu', array_column($ebGr['defterdarlik'], 'ad'), true)],
    [['vergi_dairesi', 'defterdarlik', 'sgk', 'diger'], true, true]);
$h = $ebSayfa('il', 'istanbul', '/kurum-numaralari/il/istanbul');
preg_match('#<title>(.*?)</title>#s', $h, $ebT);
preg_match('#<meta name="description" content="([^"]*)"#', $h, $ebD);
$ebDesc = html_entity_decode($ebD[1] ?? '', ENT_QUOTES, 'UTF-8');
$eq('il sayfası (İstanbul): başlık, açıklama ≤ 155, canonical, BreadcrumbList, H1, gruplar, her kurum kartı kurum sayfasına bağlı, dizine geri bağlantı', [
    html_entity_decode($ebT[1] ?? '', ENT_QUOTES, 'UTF-8'), mb_strlen($ebDesc) <= 155 && str_starts_with($ebDesc, 'İstanbul resmî kurumları: ') && str_contains($ebDesc, 'vergi dairesi'),
    str_contains($h, '<link rel="canonical" href="' . url('/kurum-numaralari/il/istanbul') . '">'), str_contains($h, '"BreadcrumbList"'),
    str_contains($h, '<h1>İstanbul Vergi Daireleri ve Kurum Telefonları</h1>'), substr_count($h, '<h2 class="kr-grup-bas"'),
    substr_count($h, 'class="kurum kr-kart"') === count($ebIst), str_contains($h, 'href="' . e(path(EbKR::sayfaYolu($ebGoz))) . '"'),
    str_contains($h, 'href="' . e(path('/kurum-numaralari/il/ankara')) . '"'), str_contains($h, 'noindex'), str_contains($h, '0216 414 53 76')],
    ['İstanbul Vergi Daireleri ve Kurum Telefonları | Site Adı', true, true, true, true, 4, true, true, true, false, false]);
$h = $ebSayfa('il', 'ankara', '/kurum-numaralari/il/ankara');
preg_match('#<meta name="description" content="([^"]*)"#', $h, $ebD);
$eq('il sayfası (Ankara): vergi daireleri olan il başlığı; açıklama ≤ 155', [str_contains($h, '<h1>Ankara Vergi Daireleri ve Kurum Telefonları</h1>'),
    mb_strlen(html_entity_decode($ebD[1] ?? '', ENT_QUOTES, 'UTF-8')) <= 155, substr_count($h, 'class="kurum kr-kart"')], [true, true, count($ebIller['ankara']['kurumlar'])]);
$eq('il açıklaması: tek grup ve çok gruplu uzun liste ≤ 155, tam cümle', [
    EbKC::ilAciklama('Ankara', ['bakanlik' => [['ad' => 'X']]]),
    mb_strlen(EbKC::ilAciklama('Afyonkarahisar', ['vergi_dairesi' => array_fill(0, 120, ['ad' => 'Y VD']), 'defterdarlik' => array_fill(0, 300, ['ad' => 'Z']),
        'sgk' => array_fill(0, 40, ['ad' => 'S']), 'bakanlik' => [['ad' => 'B']], 'belediye' => [['ad' => 'C']], 'diger' => [['ad' => 'D']]])) <= 155],
    ['Ankara resmî kurumları: 1 bakanlık ve başkanlık. Adres, santral; servis ve dahili numaralar kurum sayfalarında.', true]);

// Dizinden ve site haritasından bağlantı
$ebDizin = (static function (): string {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/kurum-numaralari';
    $keep = $_GET;
    $_GET = [];
    ob_start();
    try {
        (new EbKC())->index(new Request());
    } finally {
        $h = (string) ob_get_clean();
        $_GET = $keep;
    }
    return $h;
})();
$ebHarita = App\Controllers\SeoController::sitemapXml();
$eq('dizinde il bağlantıları; site haritasında il sayfaları (İstanbul, Ankara; Türkiye geneli yok)', [
    str_contains($ebDizin, 'href="' . e(path('/kurum-numaralari/il/istanbul')) . '"'), str_contains($ebDizin, 'href="' . e(path('/kurum-numaralari/il/ankara')) . '"'),
    str_contains($ebHarita, '<loc>' . url('/kurum-numaralari/il/istanbul') . '</loc>'), str_contains($ebHarita, '<loc>' . url('/kurum-numaralari/il/ankara') . '</loc>'),
    str_contains($ebHarita, '/kurum-numaralari/il/turkiye-geneli')], [true, true, true, true, false]);

// 404 ve yönlendirme (ayrı süreç: yanıt exit eder)
$ebScript = sys_get_temp_dir() . '/kurum-il-istek-' . getmypid() . '.php';
file_put_contents($ebScript, '<?php
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $argv[1]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "198.51.100.79";
register_shutdown_function(static function (): void { $l = ""; foreach (headers_list() as $h) { if (stripos($h, "Location:") === 0) { $l = trim(substr($h, 9)); } } echo "\n@@KOD:" . http_response_code() . "|" . $l; });
require ' . var_export(ROOT_PATH . '/index.php', true) . ';
');
$ebIstek = static function (string $u) use ($ebScript): int {
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($ebScript) . ' ' . escapeshellarg($u) . ' 2>&1';
    return preg_match('/@@KOD:(\d+)\|/', (string) shell_exec($cmd), $m) ? (int) $m[1] : 0;
};
try {
    $eq('il adresi: kurumu olan il 200; il olmayan değer (Türkiye geneli, ilçe adı) ve boş il 404; büyük harfli adres küçük harfe 301 (sitenin genel kuralı)', [$ebIstek('/kurum-numaralari/il/istanbul'), $ebIstek('/kurum-numaralari/il/ankara'),
        $ebIstek('/kurum-numaralari/il/kadikoy'), $ebIstek('/kurum-numaralari/il/turkiye-geneli'), $ebIstek('/kurum-numaralari/il/Istanbul'), $ebIstek('/kurum-numaralari/il')],
        [200, 200, 404, 404, 301, 404]);
} finally {
    @unlink($ebScript);
}

// ---------------------------------------------------------------- migration: eski hâlden içerik dosyasına
$ebOrnek = ['Göztepe Vergi Dairesi', 'Beyoğlu Vergi Dairesi', 'Silivri Vergi Dairesi', 'Avcılar Uygulama Denetim Müdürlüğü', 'Esenler Uygulama Denetim Müdürlüğü Büyük Mükellef'];
$ebNotSay = static fn (): int => (int) $ebDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0135:%'");
$ebDurum = static function () use ($ebDb, $ebOrnek): array {
    $out = [];
    foreach ([...$ebOrnek, 'Avcılar Grup Müdürlüğü', 'Esenler Uygulama Grup Müdürlüğü'] as $ad) {
        $k = $ebDb->fetch('SELECT id, ad, tur, il, ilce, adres, aciklama, kaynak_turu, is_active, sort_order FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        if (!$k) {
            $out[$ad] = null;
            continue;
        }
        $n = $ebDb->fetchAll('SELECT birim, telefon, dahili, aciklama, kaynak_turu FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$k['id']]);
        unset($k['id']);
        $out[$ad] = [$k, array_map(static fn ($r) => implode('|', $r), $n)];
    }
    return $out;
};
// Eski hâl: eski bina notları silinir, derleme kurumları geri eklenir ve numaraları onlara taşınır
$ebEskiyeDon = static function (array $degistir = []) use ($ebDb, $ebVeri, $ebNot): void {
    foreach ($ebVeri['eski_bina'] as $ad => $satirlar) {
        $id = (int) $ebDb->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        $ebDb->query('UPDATE kurum_numaralari SET aciklama = ? WHERE kurum_id = ? AND aciklama = ?', ['', $id, $ebNot]);
    }
    foreach ($ebVeri['birlestir'] as $i => [$eskiAd, $hedefAd, $ilce, $beklenen]) {
        if ($ebDb->value('SELECT id FROM kurumlar WHERE ad = ?', [$eskiAd])) {
            continue;
        }
        $hedef = (int) $ebDb->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$hedefAd, 'İstanbul']);
        $eid = (int) $ebDb->insert('kurumlar', ['ad' => $eskiAd, 'tur' => 'diger', 'il' => 'İstanbul', 'ilce' => $ilce, 'kod' => '', 'adres' => $degistir['adres'][$i] ?? '',
            'eposta' => '', 'web' => '', 'aciklama' => '', 'kaynak_turu' => 'derleme', 'kaynak' => 'Kullanıcı derlemesi', 'is_active' => 1, 'sort_order' => 990 + $i,
            'updated_at' => Database::now()]);
        foreach ($beklenen as [$birim, $tel, $dah, $not]) {
            $ebDb->query('UPDATE kurum_numaralari SET kurum_id = ?, sort_order = 10 WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ?', [$eid, $hedef, $birim, $tel, $dah]);
        }
        $ebDb->query('DELETE FROM kurum_slug_gecmisi WHERE kurum_id = ? AND slug = ?', [$hedef, EbKR::slugUret($eskiAd)]);
    }
};
$ebOnce = $ebDurum();
$ebNot0 = $ebNotSay();
$ebGecmis0 = $ebDb->fetchAll("SELECT slug, kurum_id FROM kurum_slug_gecmisi WHERE slug IN ('avcilar-grup-mudurlugu', 'esenler-uygulama-grup-mudurlugu') ORDER BY slug");
$ebGozId = (int) $ebDb->value('SELECT id FROM kurumlar WHERE ad = ?', ['Göztepe Vergi Dairesi']);
$ebAvcId = (int) $ebDb->value('SELECT id FROM kurumlar WHERE ad = ?', ['Avcılar Uygulama Denetim Müdürlüğü']);
try {
    $ebEskiyeDon();
    $eq('0135 öncesi: notsuz eski hatlar, derleme kurumları ayrı', [
        (int) $ebDb->value('SELECT COUNT(*) FROM kurum_numaralari WHERE aciklama = ?', [$ebNot]), $ebDurum()['Avcılar Grup Müdürlüğü'][1] ?? null],
        [0, ['Yoklama|0212 422 00 33||Santralde 3 → 1 tuşlayın|derleme']]);
    ($ebMig['up'])($ebDb);
    $eq('0135: eski kurulum içerik dosyasıyla aynı sonuca varır (149 not; 0136 satırları zaten yok, iki birleşme, eski adres GİB kurumuna), not düşmez', [$ebDurum(), $ebNotSay(),
        (int) $ebDb->value('SELECT COUNT(*) FROM kurum_numaralari WHERE aciklama = ?', [$ebNot]),
        (int) $ebDb->value('SELECT kurum_id FROM kurum_slug_gecmisi WHERE slug = ?', ['avcilar-grup-mudurlugu'])], [$ebOnce, $ebNot0, 149, $ebAvcId]);
    ($ebMig['up'])($ebDb);
    $eq('0135 idempotent: ikinci koşu değişiklik yapmaz', [$ebDurum(), $ebNotSay()], [$ebOnce, $ebNot0]);

    // Panel düzenlemesi: eski hattın açıklaması panelden yazılmış, derleme kurumuna panelden adres girilmiş → dokunulmaz, iki not, diğerleri yine yapılır
    $ebEskiyeDon(['adres' => [0 => 'Panelden adres']]);
    $ebDb->query("UPDATE kurum_numaralari SET aciklama = 'Panel notu' WHERE kurum_id = ? AND telefon = '0216 414 53 76'", [$ebGozId]);
    ($ebMig['up'])($ebDb);
    $eq('0135: panelden açıklaması yazılmış satır ve değiştirilmiş derleme kurumu korunur, iki not; diğer satırlar ve Esenler birleşmesi yapılır', [
        (string) $ebDb->value("SELECT aciklama FROM kurum_numaralari WHERE kurum_id = ? AND telefon = '0216 414 53 76'", [$ebGozId]),
        (int) $ebDb->value('SELECT COUNT(*) FROM kurum_numaralari WHERE aciklama = ?', [$ebNot]),
        (bool) $ebDb->value("SELECT id FROM kurumlar WHERE ad = 'Avcılar Grup Müdürlüğü'"), $ebDurum()['Esenler Uygulama Grup Müdürlüğü'], $ebNotSay() - $ebNot0],
        ['Panel notu', 148, true, null, 2]);
    ($ebMig['up'])($ebDb);
    $eq('0135: aynı not ikinci kez düşmez', $ebNotSay() - $ebNot0, 2);
} finally {
    $ebDb->query("UPDATE kurum_numaralari SET aciklama = '' WHERE kurum_id = ? AND aciklama = 'Panel notu'", [$ebGozId]);
    $ebDb->query("UPDATE kurumlar SET adres = '' WHERE ad = 'Avcılar Grup Müdürlüğü'");
    ($ebMig['up'])($ebDb);
    $ebDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0135:%'");
    // Yeni kurulumda derleme kurumu hiç olmadığından eski adres kaydı yoktur; test öncesi hâle dönülür
    $ebDb->query("DELETE FROM kurum_slug_gecmisi WHERE slug IN ('avcilar-grup-mudurlugu', 'esenler-uygulama-grup-mudurlugu')");
    foreach ($ebGecmis0 as $g) {
        $ebDb->query('INSERT INTO kurum_slug_gecmisi (slug, kurum_id, created_at) VALUES (?, ?, ?)', [$g['slug'], $g['kurum_id'], Database::now()]);
    }
    App\Core\Cache::forget('kurum_rehberi');
}
$eq('0135 testi sonrası veritabanı ilk hâlinde', $ebDurum(), $ebOnce);

// ---------------------------------------------------------------- 0136: GİB'de başka kuruma ait eski bina hatları
// docs/ dışa aktarılmadıysa GİB karşılaştırma verisi yoktur: sahiplik denetimi atlanır, satır sayıları yine denetlenir
$ebGibDosya = ROOT_PATH . '/docs/arastirma/gib-istanbul-telefon-rehberi/gib-normal.json';
$ebGibVar = is_file($ebGibDosya) || is_dir(ROOT_PATH . '/docs/arastirma');
$ebGib = $ebGibVar ? json_decode((string) file_get_contents($ebGibDosya), true) : [];
if (!$ebGibVar) {
    echo "BİLGİ: GİB İstanbul rehberi verisi yok; 0136 numara sahipliği denetimi atlandı.\n";
}
$ebRakam = static fn (string $s): string => (string) preg_replace('/\D/', '', $s);
$ebGibNo = []; // telefon/dahili (rakam) → GİB kurum adları
foreach ($ebGib as $g) {
    foreach ($g['numaralar'] as $n) {
        $ebGibNo[$ebRakam($n['telefon']) . '/' . $ebRakam($n['dahili'])][] = $g['ad'];
    }
    foreach ($g['subeler'] as $sb) {
        foreach ($sb['telefon'] as $t) {
            $ebGibNo[$ebRakam((string) $t[0]) . '/' . $ebRakam((string) ($t[1] ?? ''))][] = $g['ad'];
        }
    }
}
$ebAnahtarlar = static fn (string $tel, string $dah): array => $dah === '' ? [$ebRakam($tel) . '/']
    : array_map(static fn ($d) => $ebRakam($tel) . '/' . $ebRakam($d), explode(',', $dah));
$ebGibSahip = static function (string $tel, string $dah) use ($ebGibNo, $ebAnahtarlar): array {
    $out = [];
    foreach ($ebAnahtarlar($tel, $dah) as $a) {
        array_push($out, ...($ebGibNo[$a] ?? []));
    }
    return array_values(array_unique($out));
};
$ebYanlis = [];
foreach ($ebVeri36 as [$ad, $birim, $tel, $dah]) {
    $ilk = mb_strtoupper(explode(' ', $ad)[0], 'UTF-8');
    $sahip = $ebGibSahip($tel, $dah);
    // GİB'de var ve sahiplerinin hiçbiri satırın kendi dairesi değil; içerikte satır yok
    if (($ebGibVar && !$sahip) || array_filter($sahip, static fn ($x) => str_starts_with($x, $ilk . ' ')) || $ebIsaretli($ad, $birim, $tel, $dah) !== null) {
        $ebYanlis[] = "{$ad} {$birim} {$tel}";
    }
}
$ebKalanGibde = [];
foreach ($ebBuild['numaralar'] as $n) {
    if (EbKR::eskiBinaMi($n) && $n['telefon'] !== '' && $ebGibSahip($n['telefon'], $n['dahili'])) {
        $ebKalanGibde[] = $ebAdById[$n['kurum_id']] . ' ' . $n['birim'] . ' ' . $n['telefon'];
    }
}
$eq('0136 verisi: 15 satırın her biri GİB\'de başka kurumun numarası ve içerikte yok; kalan eski bina satırlarının hiçbiri GİB\'de yok', [
    count($ebVeri36), $ebYanlis, $ebKalanGibde, count(array_filter($ebVeri36, static fn ($x) => $x[0] === 'Bayrampaşa Vergi Dairesi'))], [15, [], [], 13]);

$ebNotSay36 = static fn (): int => (int) $ebDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0136:%'");
$ebDurum36 = static function () use ($ebDb): array {
    $out = [];
    foreach (['Bayrampaşa Vergi Dairesi', 'Beyoğlu Vergi Dairesi', 'Kadıköy Vergi Dairesi'] as $ad) {
        $id = (int) $ebDb->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        $out[$ad] = array_map(static fn ($r) => implode('|', $r),
            $ebDb->fetchAll('SELECT birim, telefon, dahili, aciklama, kaynak_turu FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$id]));
    }
    return $out;
};
$ebGeriEkle = static function () use ($ebDb, $ebVeri36, $ebNot): void {
    foreach ($ebVeri36 as [$ad, $birim, $tel, $dah]) {
        $id = (int) $ebDb->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        $ebDb->insert('kurum_numaralari', ['kurum_id' => $id, 'birim' => $birim, 'telefon' => $tel, 'dahili' => $dah, 'aciklama' => $ebNot,
            'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => 5000, 'updated_at' => Database::now()]);
    }
};
$ebOnce36 = $ebDurum36();
$ebNot36 = $ebNotSay36();
$ebBayId = (int) $ebDb->value('SELECT id FROM kurumlar WHERE ad = ?', ['Bayrampaşa Vergi Dairesi']);
try {
    $ebGeriEkle();
    $eq('0136 öncesi: 15 satır eski bina notuyla duruyor', (int) $ebDb->value('SELECT COUNT(*) FROM kurum_numaralari WHERE aciklama = ?', [$ebNot]), 164);
    ($ebMig36['up'])($ebDb);
    $eq('0136: eski kurulum içerik dosyasıyla aynı sonuca varır (15 satır silinir), not düşmez', [$ebDurum36(), $ebNotSay36() - $ebNot36,
        (int) $ebDb->value('SELECT COUNT(*) FROM kurum_numaralari WHERE aciklama = ?', [$ebNot])], [$ebOnce36, 0, 149]);
    ($ebMig36['up'])($ebDb);
    $eq('0136 idempotent: ikinci koşu değişiklik yapmaz', [$ebDurum36(), $ebNotSay36() - $ebNot36], [$ebOnce36, 0]);

    // Panelden açıklaması değiştirilmiş satır silinmez, not düşer; diğerleri silinir; not bir kez
    $ebGeriEkle();
    $ebDb->query("UPDATE kurum_numaralari SET aciklama = 'Panel notu' WHERE kurum_id = ? AND birim = 'Müdür' AND telefon = '0212 453 84 92'", [$ebBayId]);
    ($ebMig36['up'])($ebDb);
    ($ebMig36['up'])($ebDb);
    $eq('0136: panelden değiştirilmiş satır korunur, tek not; diğer 14 satır silinir', [
        (string) $ebDb->value("SELECT aciklama FROM kurum_numaralari WHERE kurum_id = ? AND telefon = '0212 453 84 92'", [$ebBayId]),
        (int) $ebDb->value('SELECT COUNT(*) FROM kurum_numaralari WHERE aciklama = ?', [$ebNot]), $ebNotSay36() - $ebNot36,
        str_contains((string) $ebDb->value("SELECT detail FROM audit_log WHERE detail LIKE '0136:%' ORDER BY id DESC"), 'Bayrampaşa Vergi Dairesi Müdür 0212 453 84 92')],
        ['Panel notu', 149, 1, true]);
} finally {
    $ebDb->query("DELETE FROM kurum_numaralari WHERE kurum_id = ? AND aciklama = 'Panel notu' AND telefon = '0212 453 84 92'", [$ebBayId]);
    ($ebMig36['up'])($ebDb);
    $ebDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0136:%'");
    App\Core\Cache::forget('kurum_rehberi');
}
$eq('0136 testi sonrası veritabanı ilk hâlinde', $ebDurum36(), $ebOnce36);
