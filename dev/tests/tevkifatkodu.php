<?php
declare(strict_types=1);

/** KDV tevkifat kodu bulma testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Kdvtevkifat\Calculator as Kt;
use App\Tools\Tevkifatkodu\Rehber as Tk;

$tl = Tk::liste();
$kodlar = static fn (array $r): array => array_column($r, 'kod');

// Liste KDV tevkifatı aracının kod listesiyle birebir (oran tekrar yazılmaz)
$eq('tk liste = kdvtevkifat', array_combine($kodlar($tl), array_column($tl, 'oran')), array_map(static fn ($r) => (int) $r['oran'], array_combine(array_map('strval', array_keys(Kt::kodlar())), Kt::kodlar())));
// Her 6xx kodunun bölümü var; her 8xx kodu bir 6xx karşılığına bağlı
$eq('tk bölüm eksiksiz', array_values(array_filter($tl, static fn (array $r): bool => $r['bolum'] === '')), []);
$eq('tk 8xx karşılık', array_values(array_filter($tl, static fn (array $r): bool => $r['tam'] && $r['karsilik'] === null)), []);

// İçerikteki örnek: "temizlik" → 612 (9/10, I/C-2.1.3.2.10)
$r = Tk::ara($tl, 'temizlik', 'kismi');
// 613 (çevre bakımı) eş anlamlı "ilaçlama" üzerinden, 612'nin arkasında gelir
$eq('tk temizlik', [$kodlar($r), $r[0]['oran'], $r[0]['bolum']], [['612', '613'], 9, 'I/C-2.1.3.2.10']);
$eq('tk nakliye', $kodlar(Tk::ara($tl, 'Nakliye', 'kismi')), ['624']);
$eq('tk reklam 3/10', $kodlar(Tk::ara($tl, 'reklam 3/10')), ['625']);
$eq('tk yapım tam', $kodlar(Tk::ara($tl, 'yapım işleri', 'tam')), ['801']);
$eq('tk 801 bölümü 601 ile aynı', array_column(Tk::ara($tl, '801'), 'bolum'), ['I/C-2.1.3.2.1']);

// Kenar durumlar: Türkçe karakter ve büyük harf farkı yok sayılır; boş sorgu tüm listeyi verir
$eq('tk İNŞAAT = insaat', $kodlar(Tk::ara($tl, 'İNŞAAT')), $kodlar(Tk::ara($tl, 'insaat')));
$eq('tk norm', Tk::norm('İŞGÜCÜ Çelik ığdır'), 'isgucu celik igdir');
$eq('tk boş sorgu', count(Tk::ara($tl, '  ')), count($tl));
$eq('tk tek harf yok sayılır', count(Tk::ara($tl, 'a', 'tam')), 25);

// Hata/olumsuz: eşleşme yok
$eq('tk sonuç yok', Tk::ara($tl, 'uzay gemisi'), []);
// Sorgu uzunluğu sınırlı
$eq('tk sorgu sınırı', count(Tk::parcalar(str_repeat('ab ', 100))), 27);
// Tebliğ bölüm numarasıyla arama
$eq('tk bölüm araması', $kodlar(Tk::ara($tl, 'I/C-2.1.3.2.10')), ['612', '613', '812', '813']);

// 802: 31.10.2024'ten beri isteğe bağlı tam tevkifatta kullanılamaz (52 Seri KDV GUT md. 2) — listede uyarıyla kalır
$r = Tk::ara($tl, '802');
$eq('tk 802 uyarılı', [$kodlar($r), str_starts_with($r[0]['uyari'] ?? '', 'Yalnız 31.10.2024 öncesi işlemler')], [['802'], true]);
$eq('tk danışmanlık tam → 802 uyarılı', array_column(array_map(static fn (array $x): array => [$x['kod'], $x['uyari'] !== ''], Tk::ara($tl, 'danışmanlık', 'tam')), 1, 0), ['802' => true, '801' => false, '824' => false]); // 801: GİB adı "etüt-proje hizmetleri" içerir
$eq('tk yalnız 802 uyarılı', array_column(array_filter($tl, static fn (array $x): bool => $x['uyari'] !== ''), 'kod'), ['802']);
// 2.1.3.2.13 (616) ve 2.1.3.3.7 (626) isteğe bağlı tam tevkifat kapsamı dışında: 8xx karşılığı yok
$eq('tk 616/626 8xx yok', array_values(array_intersect(['616', '626'], Tk::KARSILIK)), []);

// --- Akıllı arama (App\Core\TextMatch): eş anlamlılar, sıralama, sayısal kural, yazım hatası, öneri, sunucu sayfası
// Eş anlamlı listesi geçerli: her öbek ≥2 terim, terim boş değil, aynı terim iki öbekte yok, her terim en az bir kod bulur,
// her öbekte en az bir terim eş anlamlısız da bir koda uyar (öbek gerçek kayıtlara bağlı).
$tkTerim = [];
$tkSorun = [];
foreach (Tk::esAnlam() as $gi => $g) {
    if (count($g) < 2) {
        $tkSorun[] = "öbek $gi kısa";
    }
    $kayitta = false;
    foreach ($g as $t) {
        $n = \App\Core\TextMatch::fold($t);
        if ($n === '' || isset($tkTerim[$n])) {
            $tkSorun[] = "terim '$t' boş/tekrar";
        }
        $tkTerim[$n] = true;
        $kayitta = $kayitta || \App\Core\TextMatch::filter($tl, $t, static fn (array $r): array => Tk::alanlar($r), [], Tk::secenekler()) !== [];
        if (Tk::ara($tl, $t) === []) {
            $tkSorun[] = "terim '$t' sonuçsuz";
        }
    }
    if (!$kayitta) {
        $tkSorun[] = "öbek $gi kayıtta yok";
    }
}
$eq('tk eş anlamlı listesi geçerli', $tkSorun, []);
$eq('tk alanlar: ağırlıklar', array_map(static fn (array $f): int => $f[1], Tk::alanlar($tl[0])), Tk::AGIRLIK);
$tkV = Tk::istemciVerisi($tl);
$eq('tk istemci verisi', [$tkV['syn'] === Tk::esAnlam(), array_column($tkV['rows'], 'k') === $kodlar($tl), $tkV['rows'][0]['f'] === Tk::alanlar($tl[0])], [true, true, true]);

$ilk3 = static fn (string $q, string $tur = 'tumu'): array => array_slice($kodlar(Tk::ara($tl, $q, $tur)), 0, 3);
$eq('tk inşaat → 601 önde', $ilk3('inşaat'), ['601', '627', '801']);
$eq('tk insaat (karaktersiz) = İNŞAAT', $kodlar(Tk::ara($tl, 'insaat')), $kodlar(Tk::ara($tl, 'İNŞAAT')));
$eq('tk müteahhit (eş anlamlı) → 601', $ilk3('müteahhit', 'kismi')[0] ?? '', '601');
$eq('tk temizlik → 612 önde', $ilk3('temizlik'), ['612', '812', '613']);
$eq('tk kargo → 624', $kodlar(Tk::ara($tl, 'kargo')), ['624', '823']);
$eq('tk lojistik (nakliye öbeği)', $kodlar(Tk::ara($tl, 'lojistik', 'kismi')), ['624']);
$eq('tk catering → 604', $kodlar(Tk::ara($tl, 'catering')), ['604', '804']);
$eq('tk taşeron → 606 önde', $ilk3('taşeron', 'kismi')[0] ?? '', '606');
$eq('tk matbaa → 615 (başka ≠ baskı)', $kodlar(Tk::ara($tl, 'matbaa', 'kismi')), ['615', '625']);
$eq('tk kelime sırası bağımsız', $ilk3('işleri yapım', 'tam')[0] ?? '', '801');
$eq('tk 601 tam kod', $kodlar(Tk::ara($tl, '601')), ['601']);
$eq('tk 60 kod öneki', $kodlar(Tk::ara($tl, '60')), ['601', '602', '603', '604', '605', '606', '607', '608', '609']);
$eq('tk 627', $kodlar(Tk::ara($tl, '627')), ['627']);
$eq('tk 6 → tüm 6xx', count(Tk::ara($tl, '6')), 27);
$eq('tk 8 + kısmi → yok', Tk::ara($tl, '8', 'kismi'), []);
$eq('tk yazım hatası temizlk', $ilk3('temizlk')[0] ?? '', '612');
$eq('tk yazım hatası yemkhane', $kodlar(Tk::ara($tl, 'yemkhane')), ['604', '804']);
$eq('tk öneri', [Tk::oneri($tl, 'yemeği'), Tk::oneri($tl, 'temizlik'), Tk::oneri($tl, ''), Tk::oneri($tl, 'I/C-2.1')], ['yemek', null, null, null]);
$eq('tk uzun sorgu', is_array(Tk::ara($tl, str_repeat('inşaat ', 50))), true);

// Sunucu sayfası (JS kapalı GET yolu): sıralama, vurgu, öneri bağlantısı, JSON veri bloğu, betik sırası, kaçış
$tkSayfa = static function (array $get): string {
    $keep = $_GET;
    $_GET = $get;
    $tool = App\Core\Tools::bySlug('tevkifat-kodu-bul');
    if ($tool === null) {
        $_GET = $keep;
        return '';
    }
    ob_start();
    try {
        (new App\Controllers\ToolController())->show(new App\Core\Request(), $tool);
    } finally {
        $html = (string) ob_get_clean();
        $_GET = $keep;
    }
    return $html;
};
$h = $tkSayfa(['q' => 'kargo']);
if ($h !== '') {
    preg_match_all('#<li data-kod="(\d+)"[^>]*?( hidden)?>#', $h, $m);
    $eq('tk sayfa sıralı + gizli', [array_slice($m[1], 0, 2), $m[2][0] ?? '?', $m[2][1] ?? '?', $m[2][2] ?? '?', count($m[1])], [['624', '823'], '', '', ' hidden', 52]);
    $eq('tk sayfa vurgu + sayı', [str_contains($h, '<mark>kargo</mark>'), preg_match('#data-o="sayi">(\d+)<#', $h, $mm) ? $mm[1] : ''], [true, '2']);
    $eq('tk sayfa veri + betikler', [str_contains($h, '<script type="application/json" id="tk-veri">'), strpos($h, 'js/textmatch.js') < strpos($h, 'js/tools/tevkifatkodu.js')], [true, true]);
    $h = $tkSayfa(['q' => 'yemeği', 'tur' => 'tam']);
    $eq('tk sayfa öneri bağlantısı', [str_contains($h, '?q=yemek&amp;tur=tam">yemek</a>'), preg_match('#data-o="oneri"\s*>#', $h) === 1], [true, true]);
    $h = $tkSayfa(['q' => '60']);
    $eq('tk sayfa kod vurgusu', [str_contains($h, '<mark>601</mark>'), str_contains($h, '<mark>612</mark>')], [true, false]);
    $h = $tkSayfa(['q' => '<img src=x onerror=alert(1)>']);
    $eq('tk sayfa XSS', [str_contains($h, '<img src=x'), str_contains($h, '&lt;img')], [false, true]);
}

// --- Doğal sorgular (genel sözcükler: kod, oran, tevkifat, kdv, hizmet), öneri yalnız sonuç veriyorsa
$tkKod = static fn (string $q): array => array_column(Tk::ara($tl, $q), 'kod');
$eq('tevkifat doğal: "temizlik hizmeti tevkifat kodu"', in_array('612', $tkKod('temizlik hizmeti tevkifat kodu'), true), true);
$eq('tevkifat doğal: "nakliye kodu"', in_array('624', $tkKod('nakliye kodu'), true), true);
$eq('tevkifat doğal: "yapı denetim tevkifat oranı"', in_array('608', $tkKod('yapı denetim tevkifat oranı'), true), true);
$eq('tevkifat doğal: yalnız genel sözcük → tüm liste', count($tkKod('tevkifat kodu')), count($tl));
$eq('tevkifat öneri: anlamsız sorguda yok; önerinin sonucu var', [Tk::oneri($tl, 'qqxzzv'), ($o = Tk::oneri($tl, 'temzlik nakliyee')) === null || $tkKod($o) !== []], [null, true]);
$eq('tevkifat istemci seçenekleri', Tk::istemciVerisi($tl)['opts']['generic'], Tk::GENEL);
