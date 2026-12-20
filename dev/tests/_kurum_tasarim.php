<?php
declare(strict_types=1);

/**
 * /kurum-numaralari "telefon rehberi" tasarımı (Tasarım B, 2026-12): kısa hat şeridi (veriden), öne çıkan numaralar, dizin/ayrıntı
 * görünümü, il ve tek kurum süzgeci, eski ?sayfa= adreslerinin yönlendirmesi, derin bağlantılar, erişilebilirlik ve CSP işaretleri,
 * DOM bütçesi. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\KurumController as KtKC;
use App\Core\KurumRehberi as KtKR;
use App\Core\Request;

App\Core\Cache::forget('kurum_rehberi');
$ktAll = KtKR::publicData();
$ktBul = static function (string $ad) use ($ktAll): ?array {
    foreach ($ktAll as $k) {
        if ($k['ad'] === $ad) {
            return $k;
        }
    }
    return null;
};

// ---------------------------------------------------------------- yardımcılar
$eq('kısa hat tanımı', [KtKR::kisaHatMi('170'), KtKR::kisaHatMi('189'), KtKR::kisaHatMi('444 0 486'), KtKR::kisaHatMi('0850 123 45 67'),
    KtKR::kisaHatMi('0212 453 82 00'), KtKR::kisaHatMi('12'), KtKR::kisaHatMi('4440486 1')], [true, true, true, true, false, false, false]);
$ktKisa = KtKR::kisaHatlar($ktAll);
$ktKisaNo = array_map(static fn ($h) => preg_replace('/\D/', '', $h['telefon']), $ktKisa);
$eq('kısa hatlar veriden: ALO 170, VİMER 189, 444 hatları; tekrar yok; kısa hane önce', [
    in_array('170', $ktKisaNo, true), in_array('189', $ktKisaNo, true), (bool) array_filter($ktKisaNo, static fn ($d) => str_starts_with($d, '444')),
    count($ktKisaNo) === count(array_unique($ktKisaNo)), $ktKisaNo[0] ?? null,
], [true, true, true, true, '170']);
$eq('kısa hat kaydı kuruma bağlı', array_values(array_filter($ktKisa, static fn ($h) => $h['telefon'] === '189'))[0]['kurum'] ?? null, 'Vergi İletişim Merkezi (VİMER)');
$eq('telefon ayrıştırma', [KtKR::telParcala('0212 453 82 00, 0212 453 82 01'), KtKR::telParcala('0212 1 / 0212 2'), KtKR::telParcala('')],
    [['0212 453 82 00', '0212 453 82 01'], ['0212 1', '0212 2'], []]);
$eq('tel bağlantısı: 00 uluslararası önek', [KtKR::telHref('0090 312 189 11 22'), KtKR::telHref('444 0 486')], ['+903121891122', '4440486']);
$ktOrnek = ['numaralar' => [
    ['birim' => 'Faks', 'telefon' => '0212 000 00 01', 'servis' => ['faks']],
    ['birim' => 'Sicil', 'telefon' => '', 'dahili' => '12', 'servis' => ['sicil']],
    ['birim' => 'Müdür', 'telefon' => '0212 000 00 02', 'servis' => ['mudur']],
    ['birim' => 'Santral', 'telefon' => '0212 000 00 03, 0212 000 00 04', 'servis' => ['santral']],
]];
$eq('öne çıkan: santral önce, faks yok, en çok 2', array_column(KtKR::oneCikan($ktOrnek), 'telefon'), ['0212 000 00 03', '0212 000 00 04']);
$eq('öne çıkan: tek', array_column(KtKR::oneCikan($ktOrnek, 1), 'birim'), ['Santral']);
$eq('öne çıkan: yalnız dahili → boş', KtKR::oneCikan(['numaralar' => [['birim' => 'Sicil', 'telefon' => '', 'servis' => []]]]), []);
$ktBes = $ktBul('Beşiktaş Vergi Dairesi');
$eq('öne çıkan (gerçek veri): Beşiktaş VD santrali', array_column(KtKR::oneCikan($ktBes ?? []), 'birim'), ['Santral', 'Santral']);

// ---------------------------------------------------------------- süzgeçler
$ktF = static function (array $get): array {
    $keep = $_GET;
    $_GET = $get;
    try {
        return KtKC::filters(new Request());
    } finally {
        $_GET = $keep;
    }
};
$eq('süzgeç: dizin / ayrıntı ayrımı', [$ktF([])['detay'], $ktF(['tur' => 'sgk'])['detay'], $ktF(['resmi' => '1'])['detay'], $ktF(['q' => 'sicil'])['detay'],
    $ktF(['servis' => 'sicil'])['detay'], $ktF(['kurum' => '13'])['detay']], [false, false, false, true, true, true]);
$eq('süzgeç: ?kurum= talep formunda liste süzgeci değil; geçersiz değer yok sayılır', [$ktF(['talep' => 'yeni_numara', 'kurum' => '13'])['kurum'],
    $ktF(['kurum' => '13x'])['kurum'], $ktF(['kurum' => ['13']])['kurum'], $ktF(['kurum' => '13'])['kurum']], [0, 0, 0, 13]);
$ktSay = static fn (array $f) => count(KtKC::filter($ktAll, $f + ['q' => '', 'tur' => '', 'ilce' => '', 'servis' => '', 'resmi' => false]));
$ktIller = array_count_values(array_map(static fn ($k) => KtKR::norm($k['il']), $ktAll));
$eq('süzgeç: il (normalize) ve tek kurum', [$ktSay(['il' => KtKR::norm('ANKARA')]), $ktSay(['kurum' => (int) ($ktBes['id'] ?? 0)]), $ktSay(['kurum' => 999999])],
    [$ktIller[KtKR::norm('Ankara')] ?? -1, 1, 0]);
$eq('süzgeç: tek kurum + arama birlikte', array_column(KtKC::filter($ktAll, ['q' => 'sicil', 'tur' => '', 'ilce' => '', 'servis' => '', 'resmi' => false, 'kurum' => (int) ($ktBes['id'] ?? 0)]), 'ad'),
    ['Beşiktaş Vergi Dairesi']);

// ---------------------------------------------------------------- sayfa (süreç içi render)
$ktRender = static function (array $get, ?callable $eylem = null, string $yol = '/kurum-numaralari'): string {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = $yol . ($get ? '?' . http_build_query($get) : '');
    $_SERVER['QUERY_STRING'] = http_build_query($get);
    $keep = $_GET;
    $_GET = $get;
    $sorun = [];
    set_error_handler(static function (int $no, string $msg) use (&$sorun): bool {
        if (!str_contains($msg, 'header')) {
            $sorun[] = $msg;
        }
        return true;
    });
    ob_start();
    try {
        $eylem ? $eylem() : (new KtKC())->index(new Request());
    } catch (Throwable $e) {
        $sorun[] = $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $sorun ? 'HATA: ' . implode(' | ', $sorun) : $html;
};
$ktSonuc = static function (string $h): string {
    $a = strpos($h, 'data-kurum-sonuc');
    $b = strpos($h, 'id="numara-talebi"');
    return $a !== false && $b !== false ? substr($h, $a, $b - $a) : '';
};
// Her numara bağlantısının (a[data-kr-tel]) hemen ardında aynı href'li "Ara" (.kr-cagri) ve "{numara} numarasını ara" etiketi
$ktAraDenetle = static function (string $h): array {
    // Faks satırlarında Ara basılmaz (sesli arama işe yaramaz): onları ayır, kalanlarda her numaranın ardında Ara olmalı
    preg_match_all('#<li class="kr-no">\s*<span class="kr-birim"><span class="kb">[^<]*Faks.*?</li>#si', $h, $fm);
    $faksTemiz = !str_contains(implode('', $fm[0]), 'kr-cagri');
    $h = str_replace($fm[0], '', $h);
    $tel = preg_match_all('/<a class="kr-tel[^"]*" href="tel:[^"]*" data-kr-tel>/', $h);
    $esles = preg_match_all('#<a class="kr-tel[^"]*" href="tel:([^"]+)" data-kr-tel>(?:<mark>)?([^<]+)(?:</mark>)?</a> <a class="kr-cagri" href="tel:\1" aria-label="\2 numarasını ara"><svg class="kr-cagri-ico"[^>]*aria-hidden="true"[^>]*>.*?</svg>Ara</a>#s', $h);
    return [$tel > 0, $esles === $tel, $faksTemiz && preg_match_all('/class="kr-cagri"/', $h) === $tel];
};
$eq('Ara düğmesi: tel: bağlantısı, erişilebilir ad, simge gizli; rakamsız metinde basılmaz', [
    KtKR::araDugme('0212 453 82 00'), KtKR::araDugme(' 189 ') !== '' && str_contains(KtKR::araDugme(' 189 '), 'href="tel:189" aria-label="189 numarasını ara"'), KtKR::araDugme('—'),
], [' <a class="kr-cagri" href="tel:+902124538200" aria-label="0212 453 82 00 numarasını ara"><svg class="kr-cagri-ico" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
    . '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>Ara</a>', true, '']);
$h = $ktRender([]);
$s = $ktSonuc($h);
// Süzgeçsiz dizin İstanbul dışındaki illerin vergi daireleri ve defterdarlık birimlerini göstermez (il sayfalarında; KurumRehberi::dizindeMi)
$ktDizin = array_values(array_filter($ktAll, [KtKR::class, 'dizindeMi']));
$ktIdler = array_map(static fn ($k) => (int) $k['id'], $ktDizin);
$ktEksik = array_values(array_filter($ktIdler, static fn ($id) => !str_contains($s, 'id="kurum-' . $id . '"')));
preg_match_all('/<([a-z][a-z0-9]*)\b/i', $s, $ktEt);
$eq('dizin: tüm kurumlar tek sayfada (#kurum-N), türe göre h2, tablo/sayfalama yok', [
    str_starts_with($h, 'HATA') ? $h : 'ok', $ktEksik, substr_count($s, '<h2 class="kr-grup-bas"') === count(array_unique(array_column($ktDizin, 'tur'))),
    str_contains($s, '<table'), str_contains($s, 'class="pager"'),
], ['ok', [], true, false, false]);
$eq('dizin: DOM bütçesi (sonuç bölümü < 18 öğe/kurum, öne çıkan numara başına Ara + simge dahil; tüm numaralar basılsaydı ≈ 12/numara)', count($ktEt[0]) < 18 * count($ktDizin), true);
$eq('dizin: "Tüm numaralar (N)" → kurum sayfası (JS kapalıyken çalışır; JS kartta açar)', (bool) preg_match('#<a class="kr-tumu" href="/kurum-numaralari/[a-z0-9-]+" data-kr-ac="\d+">Tüm numaralar \(\d+\)</a>#', $s), true);
$eq('dizin: kart başlığı kurum sayfasına bağlı; bina ilçesi farklıysa "Bina:"', [
    (bool) preg_match('#<h3 class="kr-ad" id="kr-ad-(\d+)"><a href="/kurum-numaralari/[a-z0-9-]+">#', $s),
    substr_count($s, '<h3 class="kr-ad"') === substr_count($s, '<h3 class="kr-ad" id="kr-ad-') && !preg_match('#<h3 class="kr-ad"[^>]*>(?!<a )#', $s),
    (bool) preg_match('#id="kurum-' . (int) ($ktBul('Bakırköy Vergi Dairesi')['id'] ?? 0) . '".*?<p class="kr-meta">Bina: Fatih#s', $s),
], [true, true, true]);
$eq('dizin: telefonlar tel: bağlantısı; kopyala düğmesi sunucuda basılmaz (JS ekler)', [substr_count($s, 'href="tel:+90') > count($ktDizin), str_contains($h, 'kr-kopyala')], [true, false]);
$eq('dizin + kısa hatlar: her numaranın ardında aynı href\'li Ara (sunucuda basılır, JS\'siz çalışır)', $ktAraDenetle($h), [true, true, true]);
$eq('dizin: başlık sırası h1 > h2 (grup) > h3 (kurum)', [substr_count($h, '<h1'), (bool) preg_match('/<h2 class="kr-grup-bas"[^>]*>.*?<\/h2>\s*<div class="kr-dizin">\s*<article[^>]*>\s*<h3/s', $s)], [1, true]);
$eq('sayfa: kısa hat şeridi, arama ARIA, tür bölümlü seçim, canlı bölgeler', [
    str_contains($h, 'Sık aranan kısa hatlar'), str_contains($h, 'href="tel:170"'), str_contains($h, 'href="tel:189"'),
    (bool) preg_match('/<form class="kr-ara"[^>]*role="search"[^>]*aria-label=/', $h), str_contains($h, 'aria-controls="kr-sonuc"'), str_contains($h, 'id="kr-sonuc"'),
    (bool) preg_match('/<fieldset class="kr-tur">\s*<legend[^>]*>Kurum türü<\/legend>/', $h), substr_count($h, 'name="tur"') >= 3,
    (bool) preg_match('/id="kr-sayi" aria-live="polite"/', $h), str_contains($h, 'aria-live="polite" data-kr-duyuru'),
    str_contains($h, '<label class="kr-ara-etiket" for="kq">'), str_contains($h, 'href="#numara-talebi"'),
], array_fill(0, 12, true));
$eq('sayfa: CSP — satır içi betik ve on* niteliği yok; betikler dosyadan', [
    (bool) preg_match('/<script(?![^>]*(src=|type="application\/(ld\+)?json"))[^>]*>/i', $h), (bool) preg_match('/\son[a-z]+=/i', $h), (bool) preg_match('/\sstyle="/i', $s),
    str_contains($h, 'js/kurumlar.js'), str_contains($h, 'js/derin-baglanti.js'),
], [false, false, false, true, true]);
$eq('sayfa: dizin dizinlenir (canonical sayfasız), JSON-LD kurum listesi', [str_contains($h, 'noindex'), str_contains($h, '"@type":"CollectionPage"'),
    substr_count($h, '"@type":"GovernmentOffice"') > 50, str_contains($h, '"address"')], [false, true, true, false]);

// Ayrıntı: arama, derin bağlantı (tek kurum ?kurum=ID artık kurum sayfasına 301: aşağıda)
$bid = (int) ($ktBes['id'] ?? 0);
$h = $ktRender(['q' => 'kadıköy sicil']);
$s = $ktSonuc($h);
$eq('ayrıntı arama: santral başlığı ve numara listesinde her numaranın ardında Ara; numara + Ara grup içinde', [...$ktAraDenetle($s),
    preg_match_all('#<span class="kr-tel-grup"><a class="kr-tel"#', $s) === preg_match_all('/data-kr-tel>/', $s)], [true, true, true, true]);
$eq('ayrıntı arama: yalnız dahili dönse de santral başlıkta; vurgu; "Santral üzerinden"', [
    str_contains($s, 'class="kr-santral-bas"'), str_contains($s, '<mark>Sicil</mark>'), str_contains($s, 'Santral üzerinden'), str_contains($h, 'value="kadıköy sicil"'),
], [true, true, true, true]);
$h = $ktRender(['q' => 'Beşiktaş Vergi Dairesi']);
$eq('derin bağlantı ?q=<kurum adı>: kurum ilk kart (#kurum-N)', (bool) preg_match('/<div class="kr-liste">\s*<article class="kurum kr-kart kr-kart-detay" id="kurum-' . $bid . '"/', $ktSonuc($h)), true);
$h = $ktRender(['ara' => 'vimer']);
$eq('derin bağlantı ?ara=: süzgeç dolar', [str_contains($h, 'value="vimer"'), str_contains($ktSonuc($h), 'VİMER')], [true, true]);
$h = $ktRender(['q' => 'xqzwvb']);
$eq('boş sonuç: uyarı görünür, temizle ve talep bağlantısı', [(bool) preg_match('/<p class="kr-bos" data-kurum-bos>/', $h), str_contains($ktSonuc($h), 'href="#numara-talebi"')], [true, true]);
$h = $ktRender(['q' => '"><script>alert(1)</script>']);
$eq('XSS: sorgu kaçışlanır', [str_contains($h, '<script>alert(1)'), str_contains($h, '&quot;&gt;&lt;script&gt;')], [false, true]);

// ---------------------------------------------------------------- eski adresler (ayrı süreç: yönlendirme exit eder)
$ktRoot = dirname(__DIR__, 2);
$ktScript = sys_get_temp_dir() . '/kurum-tasarim-istek-' . getmypid() . '.php';
file_put_contents($ktScript, '<?php
$_SERVER["REQUEST_METHOD"] = "GET"; $_SERVER["REQUEST_URI"] = $argv[1]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "198.51.100.78";
parse_str((string) parse_url($argv[1], PHP_URL_QUERY), $_GET);
register_shutdown_function(static function (): void { $l = ""; foreach (headers_list() as $h) { if (stripos($h, "Location:") === 0) { $l = trim(substr($h, 9)); } } echo "\n@@KOD:" . http_response_code() . "|" . $l; });
require ' . var_export($ktRoot . '/index.php', true) . ';
');
$ktIstek = static function (string $u) use ($ktScript): array {
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($ktScript) . ' ' . escapeshellarg($u) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    return preg_match('/@@KOD:(\d+)\|(\S*)\s*$/', $out, $m) ? [(int) $m[1], parse_url($m[2], PHP_URL_PATH) . (parse_url($m[2], PHP_URL_QUERY) ? '?' . parse_url($m[2], PHP_URL_QUERY) : ''), $out] : [0, $out, $out];
};
try {
    $eq('eski ?sayfa=N: dizinde 301 (CLI başlık listesi tutmaz; hedef aşağıda eskiSayfaAdresi ile)', [$ktIstek('/kurum-numaralari?sayfa=3')[0], $ktIstek('/kurum-numaralari?tur=sgk&sayfa=2')[0]], [301, 301]);
    $ktEski = static fn (array $get): ?string => KtKC::eskiSayfaAdresi($ktF($get), $get);
    $eq('eski ?sayfa=N hedefi: sayfasız, süzgeçler korunur; ayrıntıda ve sayfasız adreste yönlenmez', [
        $ktEski(['sayfa' => '3']), $ktEski(['tur' => 'sgk', 'sayfa' => '2']), $ktEski(['sayfa' => '2', 'x' => ['dizi']]), $ktEski(['q' => 'vergi', 'sayfa' => '2']), $ktEski(['tur' => 'sgk']),
    ], [path('/kurum-numaralari'), path('/kurum-numaralari') . '?tur=sgk', path('/kurum-numaralari'), null, null]);
    $eq('ayrıntıda ?sayfa= çalışır; talep adresi yönlenmez; JSON ucu', [$ktIstek('/kurum-numaralari?q=vergi&sayfa=2')[0], $ktIstek('/kurum-numaralari?talep=yeni_numara&sayfa=2')[0],
        $ktIstek('/kurum-numaralari/numaralar?kurum=' . $bid)[0]], [200, 200, 200]);
    [$kod, , $h] = $ktIstek('/kurum-numaralari?tur=sgk&parca=1');
    $eq('parça yanıtı: yalnız sonuç bölümü, dizin süzülür', [$kod, str_contains($h, '<html'), str_contains($h, 'data-kurum-sonuc'), substr_count($h, '<h2 class="kr-grup-bas"')], [200, false, true, 1]);
    $eq('parça yanıtı (dizin): her numaranın ardında Ara', $ktAraDenetle($h), [true, true, true]);
    $eq('?kurum=ID → 301 (kurum sayfası); ?kurum=ID&parca=1 ve talep yönlenmez; bilinmeyen slug 404', [$ktIstek('/kurum-numaralari?kurum=' . $bid)[0],
        $ktIstek('/kurum-numaralari?talep=yeni_numara&kurum=' . $bid)[0], $ktIstek('/kurum-numaralari/yok-boyle-bir-kurum')[0],
        $ktIstek('/kurum-numaralari/' . $ktBes['slug'])[0]], [301, 200, 404, 200]);
    $ktKa = static fn (array $get): ?string => KtKC::kurumAdresi($ktAll, $ktF($get), $get);
    $eq('?kurum=ID hedefi: kurum sayfası; bilinmeyen kurum dizine; arama/parça ile yönlenmez', [
        $ktKa(['kurum' => (string) $bid]), $ktKa(['kurum' => '999999']), $ktKa(['kurum' => (string) $bid, 'q' => 'sicil']), $ktKa(['kurum' => (string) $bid, 'parca' => '1']), $ktKa([]),
    ], [path('/kurum-numaralari/' . $ktBes['slug']), path('/kurum-numaralari'), null, null, null]);
    [$kod, , $h] = $ktIstek('/kurum-numaralari?kurum=' . $bid . '&parca=1');
    $eq('parça yanıtı ?kurum=: kartın numaraları (JS kartta açar)', [$kod, str_contains($h, 'id="kurum-' . $bid . '"'), str_contains($h, 'data-kr-numaralar')], [200, true, true]);
    $eq('parça yanıtı ?kurum=: her numaranın ardında Ara', $ktAraDenetle($h), [true, true, true]);
} catch (Throwable $e) {
    @unlink($ktScript);
    throw $e;
}

// ---------------------------------------------------------------- kurum sayfası /kurum-numaralari/{slug}
$eq('slug: Türkçe dönüşüm, uzun ad kelime sınırında, boş ad', [KtKR::slugUret('Beşiktaş Vergi Dairesi'), KtKR::slugUret("İstanbul II No'lu Çağrı Şube Müdürlüğü"),
    strlen(KtKR::slugUret(str_repeat('Uzunkelime ', 20))) <= 80 && !str_ends_with(KtKR::slugUret(str_repeat('Uzunkelime ', 20)), '-'), KtKR::slugUret('—')],
    ['besiktas-vergi-dairesi', 'istanbul-ii-no-lu-cagri-sube-mudurlugu', true, 'kurum']);
$ktSluglar = array_map(static fn ($k) => (string) ($k['slug'] ?? ''), $ktAll);
$eq('slug: her yayındaki kurumda dolu, benzersiz, ayrılmış alt yol değil, rota deseni', [
    in_array('', $ktSluglar, true), count($ktSluglar) === count(array_unique($ktSluglar)), (bool) array_intersect($ktSluglar, KtKR::AYRILMIS_SLUGLAR),
    (bool) array_filter($ktSluglar, static fn ($x) => !preg_match('/^[a-z0-9-]+$/', $x)), $ktBes['slug'] ?? null,
], [false, true, false, false, 'besiktas-vergi-dairesi']);

// Çakışma, ad değişimi (eski slug kalıcı → 301), ayrılmış ad, ad kısalması: test veritabanında, sonra eski hâline döner
$ktDb = App\Core\Database::instance();
$ktYeniId = 0;
$ktAdEski = (string) $ktBes['ad'];
try {
    $ktYeniId = (int) $ktDb->insert('kurumlar', ['ad' => 'Beşiktaş Vergi Dairesi', 'tur' => 'vergi_dairesi', 'il' => 'Ankara', 'ilce' => 'Çankaya', 'is_active' => 1, 'sort_order' => 9999]);
    $ktIkinci = (int) $ktDb->insert('kurumlar', ['ad' => 'Beşiktaş Vergi Dairesi', 'tur' => 'vergi_dairesi', 'il' => 'Ankara', 'is_active' => 0, 'sort_order' => 9999]);
    $ktUcuncu = (int) $ktDb->insert('kurumlar', ['ad' => 'Talep', 'tur' => 'diger', 'is_active' => 0, 'sort_order' => 9999]);
    KtKR::slugEsitle($ktDb);
    $ktSlug = static fn (int $id): string => (string) $ktDb->value('SELECT slug FROM kurumlar WHERE id = ?', [$id]);
    $eq('slug çakışması: ilk kurum tabanı korur, sonra il eki, sonra -2; ayrılmış "talep" kullanılmaz', [
        $ktSlug((int) $ktBes['id']), $ktSlug($ktYeniId), $ktSlug($ktIkinci), $ktSlug($ktUcuncu)],
        ['besiktas-vergi-dairesi', 'besiktas-vergi-dairesi-ankara', 'besiktas-vergi-dairesi-2', 'talep-2']);
    $ktDb->query('UPDATE kurumlar SET ad = ? WHERE id = ?', ['Beşiktaş Vergi Dairesi Müdürlüğü', (int) $ktBes['id']]);
    KtKR::slugEsitle($ktDb);
    $eq('ad değişti: yeni slug, eski slug geçmişte (kalıcı); tekrar eşitleme değiştirmez', [
        $ktSlug((int) $ktBes['id']), (int) $ktDb->value('SELECT kurum_id FROM kurum_slug_gecmisi WHERE slug = ?', ['besiktas-vergi-dairesi']), KtKR::slugEsitle($ktDb)],
        ['besiktas-vergi-dairesi-mudurlugu', (int) $ktBes['id'], 0]);
    $eq('eski slug başka kuruma verilmez (geçmişte kayıtlı): sonraki eşitlemede de', $ktSlug($ktYeniId), 'besiktas-vergi-dairesi-ankara');
    App\Core\Cache::forget('kurum_rehberi');
} finally {
    $ktDb->query('UPDATE kurumlar SET ad = ? WHERE id = ?', [$ktAdEski, (int) $ktBes['id']]);
    foreach (array_filter([$ktYeniId, $ktIkinci ?? 0, $ktUcuncu ?? 0]) as $x) {
        $ktDb->query('DELETE FROM kurumlar WHERE id = ?', [$x]);
        $ktDb->query('DELETE FROM kurum_slug_gecmisi WHERE kurum_id = ?', [$x]);
    }
    KtKR::slugEsitle($ktDb);
    App\Core\Cache::forget('kurum_rehberi');
}
$eq('ad eski hâline döndü: slug geri gelir, geçmişten silinir', [(string) $ktDb->value('SELECT slug FROM kurumlar WHERE id = ?', [(int) $ktBes['id']]),
    (int) $ktDb->value('SELECT COUNT(*) FROM kurum_slug_gecmisi WHERE slug = ?', ['besiktas-vergi-dairesi'])], ['besiktas-vergi-dairesi', 0]);
$eq('ad kısaldı ("X Ek" → "X"): eski önek slug korunmaz, geçmişe yazılır', (static function () use ($ktDb): array {
    $id = (int) $ktDb->insert('kurumlar', ['ad' => 'Deneme Kısalma Kurumu Ek', 'tur' => 'diger', 'is_active' => 0, 'sort_order' => 9999]);
    try {
        KtKR::slugEsitle($ktDb);
        $ktDb->query('UPDATE kurumlar SET ad = ? WHERE id = ?', ['Deneme Kısalma Kurumu', $id]);
        KtKR::slugEsitle($ktDb);
        return [(string) $ktDb->value('SELECT slug FROM kurumlar WHERE id = ?', [$id]), (int) $ktDb->value('SELECT kurum_id FROM kurum_slug_gecmisi WHERE slug = ?', ['deneme-kisalma-kurumu-ek']) === $id];
    } finally {
        $ktDb->query('DELETE FROM kurumlar WHERE id = ?', [$id]);
        $ktDb->query('DELETE FROM kurum_slug_gecmisi WHERE kurum_id = ?', [$id]);
    }
})(), ['deneme-kisalma-kurumu', true]);

// Kurum sayfası içeriği ve SEO (süreç içi render)
$ktSayfa = static fn (array $k): string => $ktRender([], static fn () => (new KtKC())->goster(new Request(), (string) $k['slug']), '/kurum-numaralari/' . $k['slug']);
$h = $ktSayfa($ktBes);
$ktLd = [];
preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $h, $ktM);
foreach ($ktM[1] as $j) {
    $d = json_decode($j, true);
    foreach ((isset($d['@graph']) ? $d['@graph'] : [$d]) as $n) {
        $ktLd[is_array($n['@type'] ?? null) ? implode(',', $n['@type']) : (string) ($n['@type'] ?? '')][] = $n;
    }
}
$ktOrg = $ktLd['GovernmentOrganization'][0] ?? [];
$eq('kurum sayfası: başlık, H1, canonical, açıklama benzersiz kalıp, dizinlenir', [
    str_starts_with($h, 'HATA') ? $h : 'ok', str_contains($h, '<title>Beşiktaş Vergi Dairesi Telefon Numaraları'), str_contains($h, '<h1 id="kr-h1">Beşiktaş Vergi Dairesi Telefon Numaraları</h1>'),
    (bool) preg_match('#<link rel="canonical" href="[^"]*/kurum-numaralari/besiktas-vergi-dairesi">#', $h),
    (bool) preg_match('#<meta name="description" content="Beşiktaş Vergi Dairesi \(kod 034251\) santral 0212[^"]{10,}">#', $h), str_contains($h, 'noindex'), substr_count($h, '<h1'),
], ['ok', true, true, true, true, false, 1]);
$eq('kurum sayfası: tüm numaralar tel: + düzeltme öner; santral kutusu; adres; kaynak; son güncelleme; talep bağlantıları', [
    substr_count($h, 'class="kr-no"'), str_contains($h, 'class="kr-one"'), str_contains($h, 'href="tel:+902122124541"'), str_contains($h, '<dt>Adres</dt>'),
    str_contains($h, 'Kaynak: '), (bool) preg_match('#en son <time datetime="\d{4}-\d{2}-\d{2}">#', $h),
    str_contains($h, 'href="/kurum-numaralari?talep=yeni_numara&amp;kurum=' . $bid . '#numara-talebi"'), str_contains($h, 'talep=duzeltme&amp;kurum=' . $bid),
    str_contains($h, 'js/kurumlar.js'), str_contains($h, 'aria-live="polite" data-kr-duyuru'),
], [count($ktBes['numaralar']), true, true, true, true, true, true, true, true, true]);
$eq('kurum sayfası: santral kutusu, tüm numaralar ve yakın kurumlarda her numaranın ardında Ara', [...$ktAraDenetle($h),
    (bool) preg_match('#<ul class="kr-one-liste">\s*<li><span class="kr-etiket">[^<]+</span> <a class="kr-tel kr-one-no" href="tel:([^"]+)" data-kr-tel>[^<]+</a> <a class="kr-cagri" href="tel:\1"#', $h),
    (bool) preg_match('#<span class="kr-meta">(<span>[^<]*</span>)?<span class="kr-tel-grup"><a class="kr-tel" href="tel:([^"]+)" data-kr-tel>[^<]+</a> <a class="kr-cagri" href="tel:\2"#', $h)],
    [true, true, true, true, true]);
$eq('kurum sayfası: yakın kurumlar aynı tür ve ilden, kendisi yok, sayfalarına bağlı', [
    (bool) preg_match('#<section class="kr-yakin"#', $h), substr_count($h, 'class="kr-yakin-ad"') > 0 && substr_count($h, 'class="kr-yakin-ad"') <= 6,
    str_contains($h, 'class="kr-yakin-ad" href="/kurum-numaralari/besiktas-vergi-dairesi"'),
    array_values(array_unique(array_map(static fn ($y) => $y['tur'] . '|' . $y['il'], KtKR::yakinKurumlar($ktAll, $ktBes)))),
], [true, true, false, [$ktBes['tur'] . '|' . $ktBes['il']]]);
$eq('kurum sayfası JSON-LD: GovernmentOrganization (ad, telefon, adres, contactPoint), BreadcrumbList 4 halka (il sayfası üzerinden)', [
    $ktOrg['name'] ?? null, isset($ktOrg['telephone']), ($ktOrg['address']['@type'] ?? '') === 'PostalAddress', count($ktOrg['contactPoint'] ?? []) > 1 && count($ktOrg['contactPoint']) <= 10,
    count($ktLd['BreadcrumbList'][0]['itemListElement'] ?? []), ($ktLd['BreadcrumbList'][0]['itemListElement'][2]['name'] ?? ''),
    ($ktLd['BreadcrumbList'][0]['itemListElement'][2]['item'] ?? ''), ($ktLd['BreadcrumbList'][0]['itemListElement'][3]['name'] ?? ''),
], ['Beşiktaş Vergi Dairesi', true, true, true, 4, 'İstanbul', url('/kurum-numaralari/il/istanbul'), 'Beşiktaş Vergi Dairesi']);
$ktDogrulanmamis = array_column(array_filter($ktBes['numaralar'], static fn ($n) => $n['kaynak_turu'] !== 'resmi' && trim((string) $n['telefon']) !== ''), 'telefon');
$eq('JSON-LD: doğrulanmamış numara şemaya girmez', array_values(array_intersect($ktDogrulanmamis, array_column($ktOrg['contactPoint'] ?? [], 'telephone'))), []);
$eq('kurum sayfası CSP: satır içi betik/on* yok; sayfa gövdesinde style yok', [(bool) preg_match('/<script(?![^>]*(src=|type="application\/(ld\+)?json"))[^>]*>/i', $h),
    (bool) preg_match('/\son[a-z]+=/i', $h), (bool) preg_match('/\sstyle="/i', (string) strstr($h, '<div class="container kr-sayfa kr-kurum-sayfa">'))], [false, false, false]);
$ktBak = $ktBul('Bakırköy Vergi Dairesi');
$h = $ktBak ? $ktSayfa($ktBak) : '';
$eq('bina notu: yalnız adında başka ilçe geçen kurumda (Bakırköy VD → Fatih); adında ilçe yoksa ya da aynıysa yok', [
    str_contains($h, 'Hizmet binası Fatih ilçesindedir (adındaki Bakırköy ilçesinde değil).'), str_contains($h, 'Hizmet binası: Fatih, İstanbul'),
    KtKR::binaNotu(['ad' => 'Beşiktaş Vergi Dairesi', 'il' => 'İstanbul', 'ilce' => 'Beşiktaş']), KtKR::binaNotu(['ad' => 'Boğaziçi Kurumlar VD', 'il' => 'İstanbul', 'ilce' => 'Fatih']),
    KtKR::binaNotu(['ad' => 'Kadıköy VD', 'il' => 'İstanbul', 'ilce' => 'Kadıköy']),
], [true, true, null, null, null]);
// İnce içerik: < 3 numara ve resmî değil → noindex + sitemap dışı
$ktInce = array_values(array_filter($ktAll, [KtKR::class, 'inceMi']));
$eq('ince içerik: <3 numaralı VE resmî olmayan ya da yalnız defterdarlığın ortak santralini veren birim', [
    array_values(array_filter($ktInce, static fn ($k) => !(count($k['numaralar']) < 3 && $k['kaynak_turu'] !== 'resmi') && empty($k['ortak_santral']))),
    KtKR::inceMi(['numaralar' => [1, 2], 'kaynak_turu' => 'resmi']), KtKR::inceMi(['numaralar' => [1, 2], 'kaynak_turu' => 'derleme']), KtKR::inceMi(['numaralar' => [1, 2, 3], 'kaynak_turu' => 'derleme']),
    KtKR::inceMi(['numaralar' => [1, 2, 3], 'kaynak_turu' => 'resmi', 'ortak_santral' => true])],
    [[], false, true, false, true]);
if ($ktInce) {
    $h = $ktSayfa($ktInce[0]);
    $eq('ince kurum sayfası: noindex,follow; yine de 200 ve numaralar', [str_contains($h, 'content="noindex,follow"'), substr_count($h, 'class="kr-no"') > 0], [true, true]);
}
$ktXml = App\Controllers\SeoController::sitemapXml();
$ktBekl = array_values(array_filter($ktAll, static fn ($k) => !KtKR::inceMi($k)));
$eq('sitemap: dizinlenen her kurum sayfası (ince olanlar ve il sayfaları dışında), lastmod ile', [
    substr_count($ktXml, '/kurum-numaralari/') - substr_count($ktXml, '/kurum-numaralari/numaralar') - substr_count($ktXml, '/kurum-numaralari/il/'), str_contains($ktXml, '/kurum-numaralari/besiktas-vergi-dairesi</loc>'),
    $ktInce ? str_contains($ktXml, '/kurum-numaralari/' . $ktInce[0]['slug'] . '</loc>') : false,
    (bool) preg_match('#/kurum-numaralari/besiktas-vergi-dairesi</loc>\s*<lastmod>\d{4}-\d{2}-\d{2}#', $ktXml),
], [count($ktBekl), true, false, true]);

// Eski slug (ad değişti) → 301 yeni adres; pasif kurum → 301 dizin (404/410 değil); ayrı süreç
$ktPasif = (int) $ktDb->insert('kurumlar', ['ad' => 'Deneme Pasif Kurum', 'tur' => 'diger', 'is_active' => 0, 'sort_order' => 9999]);
try {
    KtKR::slugEsitle($ktDb);
    $ktDb->query('INSERT INTO kurum_slug_gecmisi (slug, kurum_id, created_at) VALUES (?, ?, ?)', ['eski-besiktas-adi', $bid, App\Core\Database::now()]);
    App\Core\Cache::forget('kurum_rehberi');
    $eq('eski slug → 301; pasif kurum slug\'ı → 301 (dizin); geçerli slug 200', [$ktIstek('/kurum-numaralari/eski-besiktas-adi')[0],
        $ktIstek('/kurum-numaralari/deneme-pasif-kurum')[0], $ktIstek('/kurum-numaralari/besiktas-vergi-dairesi')[0]], [301, 301, 200]);
} finally {
    $ktDb->query('DELETE FROM kurumlar WHERE id = ?', [$ktPasif]);
    $ktDb->query('DELETE FROM kurum_slug_gecmisi WHERE kurum_id = ? OR slug = ?', [$ktPasif, 'eski-besiktas-adi']);
    App\Core\Cache::forget('kurum_rehberi');
    @unlink($ktScript);
}

// ---------------------------------------------------------------- CSS/JS sözleşmesi
$ktCss = (string) file_get_contents(ROOT_PATH . '/assets/css/main.css');
$ktJs = (string) file_get_contents(ROOT_PATH . '/assets/js/kurumlar.js');
$eq('CSS: eski .kurum-tbl/.kurum-filtre kuralları kaldırıldı, .kr-* önekli; çapa kuralları ortak', [
    str_contains($ktCss, '.kurum-tbl'), str_contains($ktCss, '.kurum-filtre'), str_contains($ktCss, '.kr-ara{'), str_contains($ktCss, '.kurum:is(:target,.capa-hedef)'),
], [false, false, true, true]);
$eq('CSS: Ara düğmesi Kopyala ile aynı aile (odak halkası, dokunmatikte ≥40 px), ızgarada ayrı sütun, masaüstünde gizli (Kopyala yerine geçer); JS Kopyala\'yı Ara\'dan sonra ekler', [
    str_contains($ktCss, '.kr-kopyala:focus-visible,.kr-cagri:focus-visible'), str_contains($ktCss, '@media (pointer:coarse){.kr-kopyala,.kr-cagri{min-height:40px'),
    str_contains($ktCss, '.kr-hizli .kr-cagri{grid-column:3}') && str_contains($ktCss, '.kr-hizli .kr-kopyala{grid-column:4'),
    str_contains($ktCss, '.kr-one-liste .kr-cagri{grid-column:3}') && str_contains($ktCss, '.kr-one-liste .kr-kopyala{grid-column:4'),
    str_contains($ktCss, '.kr-kisa-liste .kr-cagri{grid-area:ara'), str_contains($ktCss, "@media (hover:hover) and (pointer:fine){\n  .kr-cagri{display:none}\n  .kr-hizli .kr-kopyala,.kr-one-liste .kr-kopyala{grid-column:3}\n  .kr-kisa-liste .kr-kopyala{grid-area:ara}"), str_contains($ktJs, "classList.contains('kr-cagri') ? a.nextElementSibling : a"), str_contains($ktJs, 'yer.after(b)'),
], array_fill(0, 8, true));
$eq('JS: kopyala aria-live bildirimi, aria-expanded, parça isteği, innerHTML yalnız şablonda', [
    str_contains($ktJs, 'data-kr-duyuru'), str_contains($ktJs, "'aria-expanded'"), str_contains($ktJs, "'&parca=1'"), substr_count($ktJs, '.innerHTML ='),
    str_contains($ktJs, 'eval('),
], [true, true, true, 2, false]);
