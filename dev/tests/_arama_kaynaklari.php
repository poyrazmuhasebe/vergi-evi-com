<?php
declare(strict_types=1);

/**
 * Site araması kaynak sağlayıcıları:
 * app/core/arama/kaynaklar/{HesapPlani, Amortisman, Damga, TicaretSicili, OranSatirlari, Endeks, VergiDairesi, Kurum,
 * Tevkifat, SgkCikis, Parametre, Sss}. Denetlenen: sözleşme biçimi, belge sayısı (verinin kaynağıyla), url çapasının sayfada
 * GERÇEKTEN bulunması (sayfa render edilip id aranır), gizli/kişisel veri yokluğu, tablo değerlerinin dizinlenmemesi, ?ara=
 * derin bağlantısı, ortak eş anlamlı sözlük. dev/test-araclar.php tarafından yüklenir ($eq).
 */

use App\Controllers\KurumController as AkKC;
use App\Controllers\PageController;
use App\Controllers\ToolController;
use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as AkY;
use App\Core\Database;
use App\Core\KurumRehberi;
use App\Core\OranTablolari as AkOt;
use App\Core\Request;
use App\Core\TextMatch as AkTm;
use App\Core\Tools;

$akDb = Database::instance();
$akSiniflar = ['HesapPlani', 'Amortisman', 'Damga', 'TicaretSicili', 'OranSatirlari', 'Endeks', 'VergiDairesi', 'Kurum', 'Tevkifat',
    'SgkCikis', 'Parametre', 'Sss'];
$akYukle = static function () use ($akSiniflar): array {
    AkY::sifirla();
    Tools::flush();
    App\Core\Cache::forget('kurum_rehberi');
    $out = [];
    foreach ($akSiniflar as $s) {
        $c = 'App\\Core\\Arama\\Kaynaklar\\' . $s;
        $k = new $c();
        $b = $k->belgeler();
        $out[$s] = ['k' => $k, 'b' => is_array($b) ? $b : iterator_to_array($b, false), 'imza' => $k->imza()];
    }
    return $out;
};
$akRender = static function (string $uri, array $get, callable $fn): string {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = $uri . ($get ? '?' . http_build_query($get) : '');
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
        $fn();
    } catch (Throwable $e) {
        $sorun[] = $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $sorun ? 'HATA: ' . implode(' | ', $sorun) : $html;
};
$akSayfa = static fn (string $yol): string => $akRender($yol, [], static fn () => (new PageController())->inSection(new Request(), basename($yol)));
$akArac = static fn (string $slug, array $get = []): string => $akRender('/araclar/' . $slug, $get,
    static fn () => (new ToolController())->show(new Request(), Tools::bySlug($slug) ?? []));

$ak = $akYukle();

// ---------------------------------------------------------------- sözleşme biçimi
$akBicim = [];
$akKodlar = [];
foreach ($ak as $s => ['k' => $k, 'b' => $belgeler]) {
    if (!$k instanceof Kaynak) {
        $akBicim[] = "$s Kaynak değil";
    }
    if (!preg_match('/^[a-z0-9_]{1,40}$/', $k->kod()) || isset($akKodlar[$k->kod()])) {
        $akBicim[] = "$s kod";
    }
    $akKodlar[$k->kod()] = true;
    if (!in_array($k->grup(), ['araclar', 'sayfalar', 'takvim', 'kayitlar', 'sorular'], true)) {
        $akBicim[] = "$s grup";
    }
    if ($k->imza() === '' || $k->imza() !== $k->imza()) {
        $akBicim[] = "$s imza boş/kararsız";
    }
    $idler = [];
    foreach ($belgeler as $i => $d) {
        $n = "$s#$i";
        if (!is_string($d['id'] ?? null) || $d['id'] === '' || isset($idler[$d['id']])) {
            $akBicim[] = "$n id";
        }
        $idler[$d['id'] ?? ''] = true;
        if (!is_string($d['baslik'] ?? null) || trim($d['baslik']) === '' || mb_strlen($d['baslik']) > 140) {
            $akBicim[] = "$n başlık";
        }
        if (!is_string($d['url'] ?? null) || !preg_match('~^/[a-z0-9/-]*(\?[^#\s]*)?(#[A-Za-z0-9_-]+)?$~', $d['url'])) {
            $akBicim[] = "$n url " . ($d['url'] ?? '');
        }
        $al = $d['alanlar'] ?? [];
        if (!is_array($al) || count($al) > 7 || array_keys($al) !== range(0, count($al) - 1) || array_filter($al, static fn ($v) => !is_string($v))) {
            $akBicim[] = "$n alanlar";
        }
        if (!is_array($d['kodlar'] ?? []) || array_filter($d['kodlar'] ?? [], static fn ($v) => !is_string($v) || $v === '')) {
            $akBicim[] = "$n kodlar";
        }
        if (mb_strlen((string) ($d['ozet'] ?? '')) > 160) {
            $akBicim[] = "$n özet uzun";
        }
        $metin = implode(' ', [$d['baslik'], $d['ozet'] ?? '', $d['ust'] ?? '', ...$al]);
        if (preg_match('/<[a-z\/!]|\{\{|&(amp|lt|gt|quot|#\d+);/i', $metin)) {
            $akBicim[] = "$n HTML/yer tutucu/varlık";
        }
        if (!is_float($d['agirlik'] ?? 1.0) || ($d['agirlik'] ?? 1.0) <= 0 || ($d['agirlik'] ?? 1.0) > 1) {
            $akBicim[] = "$n ağırlık";
        }
    }
}
$eq('arama kaynakları: sözleşme biçimi (id tekil, url kök göreli, alanlar ≤7 düz metin, özet ≤160)', array_slice($akBicim, 0, 8), []);
$eq('arama kaynakları: Çekirdek Dizin hepsini keşfeder', array_values(array_diff(array_map(static fn ($x) => $x['k']->kod(), $ak),
    array_keys(App\Core\Arama\Dizin::kaynaklar()))), []);

// ---------------------------------------------------------------- belge sayıları (verinin kaynağıyla)
$akSay = array_map(static fn (array $x): int => count($x['b']), $ak);
$akFaq = 0;
foreach (Tools::active() as $t) {
    $f = json_decode((string) ($t['faq_json'] ?? ''), true);
    $akFaq += is_array($f) ? count(array_filter(App\Core\RateWidgets::faq($f), static fn ($x) => trim(strip_tags((string) $x['q'])) !== '')) : 0;
}
$akParam = substr_count(AkOt::render('parametreler'), '<tr id="p-');
$akTufe = AkOt::tufeTablosu();
$akYiufe = App\Core\Yiufe::all();
$akYil = static fn (array $t): int => count(array_unique(array_map(static fn ($k) => substr((string) $k, 0, 4), array_keys($t))));
$eq('arama kaynakları: belge sayıları', $akSay, [
    'HesapPlani' => substr_count(AkOt::render('hesap-plani'), '<tr id="hp-'),
    'Amortisman' => count(App\Tools\Amortisman\Liste::satirlar()),
    'Damga' => count(array_filter(AkOt::damgaVerisi()['satirlar'], static fn ($r) => $r[0] !== 'b')),
    // Açıklanmış ama yayımlanmamış yeni yıl asgari ücreti varsa oda kayıt ücreti o yıl için ayrı satırdır
    'TicaretSicili' => 22 + (App\Core\YeniYil::bekleyenYil('asgari_ucret_brut') === null ? 0 : 1),
    'OranSatirlari' => count(AkOt::satirBasliklari(AkOt::render('defter-hadleri'))) + count(AkOt::satirBasliklari(AkOt::render('fatura-siniri')))
        + count(AkOt::satirBasliklari(AkOt::render('memur-katsayi')))
        // 0070 eksik oran sayfaları: reeskont/avans, kredi kartı, kanuni faiz, ticari faiz, emekli/memur zam tarihçeleri (döviz tablosu dizinlenmez)
        + array_sum(array_map(static fn (string $t): int => count(AkOt::satirBasliklari(AkOt::render($t))),
            ['reeskont-tarihce', 'kredikarti-tarihce', 'yasal-faiz', 'ticari-faiz', 'zam-tarihce'])),
    'Endeks' => $akYil($akTufe) + $akYil($akYiufe) + min(24, count($akTufe)) + min(24, count($akYiufe)),
    'VergiDairesi' => count(require APP_PATH . '/tools/vergidairesi/data.php'),
    'Kurum' => count(KurumRehberi::publicData()),
    'Tevkifat' => count(App\Tools\Tevkifatkodu\Rehber::liste()),
    'SgkCikis' => count(App\Tools\Sgkcikis\Kodlar::liste()),
    'Parametre' => $akParam,
    'Sss' => $akFaq,
]);
$eq('arama kaynakları: beklenen büyüklükler (hesap planı ≥330, VD 860, SSS ≥800, parametre ≥300)', [$akSay['HesapPlani'] >= 330, $akSay['VergiDairesi'],
    $akSay['Sss'] >= 800, $akSay['Parametre'] >= 300, $akSay['Kurum'] >= 100], [true, 860, true, true, true]);

// Örnek belgeler: kod ve çapa
$akBul = static function (array $b, string $id): ?array {
    foreach ($b as $d) {
        if ($d['id'] === $id) {
            return $d;
        }
    }
    return null;
};
$akHp600 = $akBul($ak['HesapPlani']['b'], '600');
$akHp170 = $akBul($ak['HesapPlani']['b'], '170');
$eq('hesap planı: 600 belgesi (kod, çapa, başlık biçimi, bağlam)', [$akHp600['kodlar'] ?? null, $akHp600['url'] ?? null, $akHp600['baslik'] ?? null,
    str_contains($akHp600['alanlar'][3] ?? '', '60 Brüt Satışlar')],
    [['600'], '/oranlar/tek-duzen-hesap-plani#hp-600', '600 Yurtiçi Satışlar', true]);
$eq('hesap planı: aralık satırı 170–177 tek belge, tüm kodlar', [$akHp170['kodlar'] ?? null, $akBul($ak['HesapPlani']['b'], '171')],
    [['170', '171', '172', '173', '174', '175', '176', '177'], null]);
$akVd254 = $akBul($ak['VergiDairesi']['b'], '034254') ?? [];
$eq('vergi dairesi: 034254 belgesi', [$akVd254['kodlar'] ?? null, $akVd254['url'] ?? null, $akVd254['ust'] ?? null, $akVd254['baslik'] ?? null],
    [['034254'], '/araclar/vergi-dairesi-kodlari?q=034254', 'İstanbul', 'Kasımpaşa Vergi Dairesi (034254)']);
$eq('tevkifat / sgk: kod belgeleri', [$akBul($ak['Tevkifat']['b'], '601')['kodlar'] ?? null, $akBul($ak['Tevkifat']['b'], '601')['url'] ?? null,
    $akBul($ak['SgkCikis']['b'], '04')['kodlar'][0] ?? null, in_array('4857 17', $akBul($ak['SgkCikis']['b'], '04')['kodlar'] ?? [], true)],
    [['601'], '/araclar/tevkifat-kodu-bul?q=601', '04', true]);
$eq('oran satırları: fatura sınırı 2026 (mevzuat kodu vuk 232)', array_intersect_key($akBul($ak['OranSatirlari']['b'], 'fs-2026') ?? [],
    ['baslik' => 1, 'url' => 1, 'kodlar' => 1]), ['baslik' => 'Fatura düzenleme sınırı 2026', 'url' => '/oranlar/fatura-duzenleme-siniri#fs-2026', 'kodlar' => ['vuk 232']]);
$eq('endeks: "Ekim 2026 TÜFE" ay başlığı → 2026 satırı', array_intersect_key($akBul($ak['Endeks']['b'], 'tufe-2026-10') ?? [], ['baslik' => 1, 'url' => 1]),
    ['baslik' => 'Ekim 2026 TÜFE', 'url' => '/oranlar/tufe-endeksi-tablosu#tufe-2026']);
$eq('parametre: etiket → #p-<anahtar>', ($akBul($ak['Parametre']['b'], 'asgari_ucret_brut') ?? [])['url'] ?? null, '/oranlar/parametre-merkezi#p-asgari_ucret_brut');
$eq('sss: soru → /araclar/<slug>#sss-1, grup sorular', [($akBul($ak['Sss']['b'], 'kdv-hesaplama#1') ?? [])['url'] ?? null, $ak['Sss']['k']->grup()],
    ['/araclar/kdv-hesaplama#sss-1', 'sorular']);

// ---------------------------------------------------------------- çapalar sayfada gerçekten var (render edip id ara)
$akCapaEksik = [];
$akSayfalar = [];
foreach (['HesapPlani', 'Amortisman', 'Damga', 'TicaretSicili', 'OranSatirlari', 'Endeks', 'Parametre'] as $s) {
    foreach ($ak[$s]['b'] as $d) {
        [$yol, $capa] = explode('#', $d['url'], 2) + [1 => ''];
        $akSayfalar[$yol] ??= $akSayfa($yol);
        if ($capa === '' || !str_contains($akSayfalar[$yol], ' id="' . $capa . '"')) {
            $akCapaEksik[] = $d['url'];
        }
    }
}
$eq('çapalar: tablo/parametre belgelerinin hepsi sayfada id olarak var', array_slice($akCapaEksik, 0, 5), []);
$eq('çapalar: render hatasız ve sayfa başına id tekil', array_values(array_filter(array_map(static function (string $h): string {
    preg_match_all('/ id="([^"]+)"/', $h, $m);
    return str_starts_with($h, 'HATA') ? $h : implode(',', array_keys(array_filter(array_count_values($m[1]), static fn ($n) => $n > 1)));
}, $akSayfalar))), []);
$akHpSayfa = $akSayfalar['/oranlar/tek-duzen-hesap-plani'] ?? '';
$eq('tablo sayfası: süzgeç betikleri sırası ve ortak sözlük bloğu (CSP: yalnız JSON veri bloğu)', [
    (int) strpos($akHpSayfa, 'id="tablo-suzgec-esanlam"') < (int) strpos($akHpSayfa, 'js/textmatch.js'),
    (int) strpos($akHpSayfa, 'js/textmatch.js') < (int) strpos($akHpSayfa, 'js/tablo-suzgec.js'),
    str_contains($akHpSayfa, 'js/derin-baglanti.js'),
    preg_match('~<script type="application/json" id="tablo-suzgec-esanlam">(.*?)</script>~s', $akHpSayfa, $akM) === 1
        && json_decode($akM[1], true) === AkTm::esAnlamlilar('genel'),
], [true, true, true, true]);

// SSS: her araç sayfasındaki #sss-N sayısı belge sayısıyla aynı (örnek: SSS'si olan ilk 12 araç + earsiv hariç)
$akSssEksik = [];
$akSssAraclar = [];
foreach ($ak['Sss']['b'] as $d) {
    [$yol, $capa] = explode('#', $d['url'], 2);
    $akSssAraclar[basename($yol)][] = $capa;
}
foreach (array_slice(array_filter(array_keys($akSssAraclar), static fn ($s) => (Tools::bySlug($s)['module'] ?? '') !== 'earsiv'), 0, 12) as $slug) {
    $h = $akArac($slug);
    foreach ($akSssAraclar[$slug] as $capa) {
        if (!str_contains($h, '<details id="' . $capa . '">')) {
            $akSssEksik[] = $slug . '#' . $capa;
        }
    }
    if (substr_count($h, '<details id="sss-') !== count($akSssAraclar[$slug])) {
        $akSssEksik[] = $slug . ' sayı';
    }
    if (!str_contains($h, 'js/derin-baglanti.js')) {
        $akSssEksik[] = $slug . ' betik';
    }
}
$eq('çapalar: araç SSS #sss-N sayfada (12 araç) + derin bağlantı betiği', $akSssEksik, []);

// Kurum: belge adresi kurum sayfası /kurum-numaralari/{slug} (0075); tümü slug'la eşleşir, 5 örnek render ile (sayfa kurumun kendisi)
$akKurumYok = [];
$akTum = KurumRehberi::publicData();
$akSlug = [];
foreach ($akTum as $k) {
    $akSlug[(string) $k['id']] = (string) ($k['slug'] ?? '');
}
foreach ($ak['Kurum']['b'] as $d) {
    if (($akSlug[$d['id']] ?? '') === '' || $d['url'] !== '/kurum-numaralari/' . $akSlug[$d['id']]) {
        $akKurumYok[] = $d['baslik'];
    }
}
foreach (array_slice($ak['Kurum']['b'], 0, 5) as $d) {
    $h = $akRender($d['url'], [], static fn () => (new AkKC())->goster(new Request(), substr($d['url'], strlen('/kurum-numaralari/'))));
    if (!str_contains($h, '<h1 id="kr-h1">' . e($d['baslik']) . ' Telefon Numaraları</h1>')) {
        $akKurumYok[] = 'render ' . $d['baslik'];
    }
}
$eq('çapalar: kurum belgesinin adresi kurum sayfası (/kurum-numaralari/{slug})', array_slice($akKurumYok, 0, 5), []);

// Araç sonuç adresleri (?q=<kod>) ve ?ara= derin bağlantısı: aynı sonuç; kişisel veri biçimi doldurulmaz
$akVd = $akArac('vergi-dairesi-kodlari', ['q' => '034254']);
$akVdAra = $akArac('vergi-dairesi-kodlari', ['ara' => '034254']);
$akTk = $akArac('tevkifat-kodu-bul', ['ara' => '601']);
$akSc = $akArac('sgk-isten-cikis-kodlari', ['ara' => '04']);
$akVdKisisel = $akArac('vergi-dairesi-kodlari', ['ara' => '12345678901']);
$eq('?ara=: araç süzgeçleri doldurulur, sonuç ?q= ile aynı, noindex; TCKN biçimi doldurulmaz', [
    str_contains($akVd, 'Kasımpaşa'), $akVdAra === $akVd, str_contains($akVdAra, 'value="034254"'), str_contains($akVdAra, 'noindex'),
    str_contains($akTk, 'value="601"'), str_contains($akSc, 'value="04"'),
    str_contains($akVdKisisel, '12345678901'), str_contains($akVdKisisel, 'noindex'),
], [true, true, true, true, true, true, false, true]);
$akKu = $akRender('/kurum-numaralari', ['ara' => 'vimer'], static fn () => (new AkKC())->index(new Request()));
$akKuKisisel = $akRender('/kurum-numaralari', ['ara' => 'TR33 0006 1005 1978 6457 8413 26'], static fn () => (new AkKC())->index(new Request()));
$eq('?ara=: kurum numaraları doldurulur; IBAN biçimi doldurulmaz', [str_contains($akKu, 'value="vimer"'), str_contains($akKu, 'VİMER'),
    str_contains($akKuKisisel, '0006 1005')], [true, true, false]);
$eq('adres sorgusu: ?q= önce, ?ara= kişisel biçim süzgeci', [
    AkTm::adresSorgusu(' 601 ', null), AkTm::adresSorgusu(null, ' 601 '), AkTm::adresSorgusu('a', 'b'), AkTm::adresSorgusu(null, '1234567890'),
    AkTm::adresSorgusu(null, ['x']), AkTm::adresSorgusu(['x'], 'kasa'), AkTm::adresSorgusu(null, str_repeat('ş', 100), 80) === str_repeat('ş', 80),
], ['601', '601', 'a', '', '', 'kasa', true]);
$eq('kişisel veri biçimi', array_map([AkTm::class, 'kisiselVeri'], ['12345678901', '123 456 7890', 'TR33 0006 1005 1978 6457 8413 26', '034254',
    '601', 'kasa 100', '1234567890123']), ['tckn', 'vkn', 'iban', null, null, null, null]);
$akJs = (string) file_get_contents(ROOT_PATH . '/assets/js/tablo-suzgec.js');
$akJs2 = (string) file_get_contents(ROOT_PATH . '/assets/js/derin-baglanti.js');
$eq('tablo-suzgec.js: ?ara= okur, kişisel biçimi atar, TextMatch + sözlük kullanır; innerHTML/eval yok', [
    str_contains($akJs, "get('ara')"), str_contains($akJs, 'personalKind(adresSorgu)'), str_contains($akJs, 'TM.filter('), str_contains($akJs, 'tablo-suzgec-esanlam'),
    (bool) preg_match('/innerHTML|eval\(|new Function/', $akJs . $akJs2),
], [true, true, true, true, false]);

// ---------------------------------------------------------------- gizli / kişisel veri yok
$akHepsi = json_encode(array_map(static fn ($x) => $x['b'], $ak), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$akAdmin = (string) ($akDb->value("SELECT svalue FROM settings WHERE skey = 'admin_path'") ?? '');
$akEposta = array_filter(array_column($akDb->fetchAll('SELECT eposta FROM kurumlar'), 'eposta'));
$eq('gizli veri: e-posta, yönetim yolu, smtp, kurum e-postaları yok', [str_contains($akHepsi, '@'), $akAdmin !== '' && str_contains($akHepsi, '/' . $akAdmin),
    stripos($akHepsi, 'smtp') !== false, array_values(array_filter($akEposta, static fn ($e) => str_contains($akHepsi, (string) $e)))], [false, false, false, []]);
// Talep, gizli numara, pasif kurum ve pasif araç dizine girmez
$akKurumId = (int) $akDb->value('SELECT id FROM kurumlar WHERE is_active = 1 ORDER BY id LIMIT 1');
$akKurumAd = (string) $akDb->value('SELECT ad FROM kurumlar WHERE id = ?', [$akKurumId]);
$akDb->query("INSERT INTO kurum_numara_talepleri (kurum_id, birim, telefon, eposta, aciklama, durum, ip_hash, created_at) VALUES (?, 'Zqxtalepbirimi', '0212 000 00 00', 'talep@ornek.test', 'Zqxtalepnotu', 'bekliyor', 'x', NOW())", [$akKurumId]);
$akDb->query("INSERT INTO kurum_numaralari (kurum_id, birim, telefon, gizli, sort_order) VALUES (?, 'Zqxgizlibirim', '0212 111 11 11', 1, 999)", [$akKurumId]);
$akDb->query('UPDATE kurumlar SET is_active = 0 WHERE id = ?', [$akKurumId + 1]);
$akPasifAd = (string) $akDb->value('SELECT ad FROM kurumlar WHERE id = ?', [$akKurumId + 1]);
$akDb->query("UPDATE tools SET is_active = 0 WHERE module = 'vergidairesi'");
$akDb->query("UPDATE tools SET is_active = 0 WHERE slug = 'kdv-hesaplama'");
$akGeriAl = static function () use ($akDb, $akKurumId): void {
    $akDb->query("DELETE FROM kurum_numara_talepleri WHERE birim = 'Zqxtalepbirimi'");
    $akDb->query("DELETE FROM kurum_numaralari WHERE birim = 'Zqxgizlibirim'");
    $akDb->query('UPDATE kurumlar SET is_active = 1 WHERE id = ?', [$akKurumId + 1]);
    $akDb->query("UPDATE tools SET is_active = 1 WHERE module = 'vergidairesi' OR slug = 'kdv-hesaplama'");
    $akDb->query("UPDATE pages SET is_active = 1 WHERE slug = 'tek-duzen-hesap-plani'");
};
try {
    $ak2 = $akYukle();
} finally {
    $akGeriAl();
}
$akHepsi2 = json_encode(array_map(static fn ($x) => $x['b'], $ak2), JSON_UNESCAPED_UNICODE);
$eq('gizli veri: kurum talebi, gizli numara, pasif kurum, pasif araç (VD kaynağı, SSS) dizinde yok', [
    str_contains($akHepsi2, 'Zqxtalep'), str_contains($akHepsi2, 'Zqxgizli'), in_array($akPasifAd, array_column($ak2['Kurum']['b'], 'baslik'), true),
    count($ak2['VergiDairesi']['b']), $akBul($ak2['Sss']['b'], 'kdv-hesaplama#1'), in_array($akKurumAd, array_column($ak2['Kurum']['b'], 'baslik'), true),
    $ak2['Kurum']['imza'] !== $ak['Kurum']['imza'], $ak2['VergiDairesi']['imza'] !== $ak['VergiDairesi']['imza'],
], [false, false, false, 0, null, true, true, true]);
// Pasif oran sayfası: kaynağı boşalır (adres sabit yazılmaz, yayındaki sayfadan)
$akDb->query("UPDATE pages SET is_active = 0 WHERE slug = 'tek-duzen-hesap-plani'");
try {
    $ak3 = $akYukle();
} finally {
    $akGeriAl();
}
$eq('pasif sayfa: hesap planı kaynağı boş, imza değişir', [count($ak3['HesapPlani']['b']), $ak3['HesapPlani']['imza'] !== $ak['HesapPlani']['imza']], [0, true]);
$ak = $akYukle();
App\Core\Cache::clear();

// ---------------------------------------------------------------- değerler dizinlenmiyor
$akAlan = static fn (array $b): string => implode(' | ', array_map(static fn (array $d): string => implode(' ', array_merge($d['alanlar'], $d['kodlar'])), $b));
$akAsgari = App\Core\OranTablolari::parametreDegeri(App\Core\Tax::get('asgari_ucret_brut'), 'TL');
$akTufeSon = App\Core\Num::format(end($akTufe), 6);
// Damga: her satırın sayfadaki vergi hücresi ("binde 9,48", "791,00 TL") o satırın belgesinde geçmez
$akDamgaDeger = [];
preg_match_all('~<tr id="(dv-[^"]+)"><td>[^<]*</td><td>[^<]*</td><td>([^<]*)</td>~u', AkOt::render('damga-1'), $akDm, PREG_SET_ORDER);
foreach ($akDm as [, $akDid, $akDval]) {
    foreach ($ak['Damga']['b'] as $d) {
        if (str_ends_with($d['url'], '#' . $akDid) && str_contains($akAlan([$d]) . ' ' . $d['ozet'], html_entity_decode($akDval))) {
            $akDamgaDeger[] = $akDid;
        }
    }
}
$eq('değer dizinlenmez: parametre değeri ne alanda ne özette; TÜFE/Yİ-ÜFE endeksi yok; tablo rakamı (oran, tutar) yok', [
    str_contains($akAlan($ak['Parametre']['b']) . json_encode(array_column($ak['Parametre']['b'], 'ozet'), JSON_UNESCAPED_UNICODE), rtrim($akAsgari, ' TL')),
    str_contains(json_encode($ak['Endeks']['b'], JSON_UNESCAPED_UNICODE), $akTufeSon),
    (bool) preg_match('/\d,\d|\d\.\d{3}|%|\bTL\b/u', $akAlan($ak['Endeks']['b']) . $akAlan($ak['OranSatirlari']['b']) . $akAlan($ak['TicaretSicili']['b'])),
    str_contains($akAlan($ak['Amortisman']['b']), '%') || $akDamgaDeger !== [],
    array_values(array_filter(array_merge(...array_map(static fn ($x) => array_column($x['b'], 'kodlar'), array_values($ak))),
        static fn (array $k): bool => (bool) array_filter($k, static fn ($v) => (bool) preg_match('/^\d{4,}$/', $v) && strlen($v) !== 6))),
], [false, false, false, false, []]);
// Yalnız kısa kamu hatları ("alo 189", "444 0 486") kod olur; normal telefon numarası kodlarda ve alanlarda yok
$eq('kurum: telefon numarası kodlarda ve alanlarda yok (kısa hatlar hariç)', [
    array_values(array_filter(array_merge(...array_column($ak['Kurum']['b'], 'kodlar')), static fn ($k) => !preg_match('/^(alo \d{3}|444 \d \d{3})$/', (string) $k))),
    (bool) preg_match('/\d{3} \d{3} \d{2}/', $akAlan($ak['Kurum']['b'])), in_array('alo 189', array_merge(...array_column($ak['Kurum']['b'], 'kodlar')), true)],
    [[], false, true]);

// ---------------------------------------------------------------- ortak eş anlamlı sözlük (tek kaynak)
$eq('ortak sözlük: araç/rehber sözlükleri tek dosyadan, davranış aynı', [
    App\Tools\Vergidairesi\Rehber::esAnlamlilar() === AkTm::esAnlamlilar('vergi_dairesi'), KurumRehberi::esAnlamlilar() === AkTm::esAnlamlilar('kurum'),
    App\Tools\Tevkifatkodu\Rehber::esAnlam() === AkTm::esAnlamlilar('tevkifat'), App\Tools\Sgkcikis\Kodlar::esAnlam() === AkTm::esAnlamlilar('sgk_cikis'),
    count(AkTm::esAnlamlilar('kurum', 'genel')) === count(AkTm::esAnlamlilar('kurum')) + count(AkTm::esAnlamlilar('genel')),
    array_keys(require APP_PATH . '/data/es_anlamlilar.php'),
    // Site araması sözlüğü: Search::SYNONYMS ortak dosyanın 'genel' bölümüyle aynı kalmalı (Çekirdek dosyadan okuyana dek ayrışma bekçisi)
    !defined(App\Core\Search::class . '::SYNONYMS') || constant(App\Core\Search::class . '::SYNONYMS') === AkTm::esAnlamlilar('genel'),
], [true, true, true, true, true, ['genel', 'vergi_dairesi', 'kurum', 'tevkifat', 'sgk_cikis'], true]);
$eq('ortak sözlük: bilinmeyen bölüm hata', (static function (): string {
    try {
        AkTm::esAnlamlilar('yok');
        return '';
    } catch (InvalidArgumentException $e) {
        return 'hata';
    }
})(), 'hata');
$akSyn = [];
foreach (require APP_PATH . '/data/es_anlamlilar.php' as $bol => $gruplar) {
    foreach ($gruplar as $gi => $g) {
        if (!is_array($g) || count($g) < 2 || array_filter($g, static fn ($t) => !is_string($t) || trim($t) === '')) {
            $akSyn[] = "$bol#$gi";
        }
    }
}
$eq('ortak sözlük: her grup ≥2 dolu terim', $akSyn, []);
// Mevzuat atfı ayrıştırma
$eq('mevzuat kodları', array_map([AkY::class, 'mevzuatKodlari'], ['GVK md. 103; GVGT Seri 332', '4857 s.K. md. 17', 'VUK 232', 'GVK geç. 67/4',
    'RG 31.12.2025/33124', '5510 md. 81–82; 4447 md. 49']),
    [['gvk 103'], ['4857 17'], ['vuk 232'], ['gvk gec 67'], [], ['5510 81', '4447 49']]);
$eq('başlık biçimi', [AkY::trBaslik('İNDİRİLECEK KATMA DEĞER VERGİSİ'), AkY::trBaslik('KASA'), AkY::trBaslik('Yurt içi'), AkY::kisa(str_repeat('abc ', 60), 20)],
    ['İndirilecek Katma Değer Vergisi', 'Kasa', 'Yurt içi', 'abc abc abc abc…']);
unset($ak, $ak2, $ak3, $akSayfalar, $akHepsi, $akHepsi2);
