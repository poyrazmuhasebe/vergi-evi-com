<?php
declare(strict_types=1);

/**
 * Dış denetim F4 (Aşama 3b): bordro araçlarında Hazine teşviki açık üç seçenek — İmalat / İmalat dışı (VARSAYILAN) / Teşviksiz.
 * Ortak kural App\Tools\Maas\Tesvik (+ views/tesvik-secimi.php, window.Bordro.tesvik*). Araçlar: asgariucret, maas, nettenbrute,
 * isverenmaliyeti. Kontroller:
 *  1. Puanlar Parametre Merkezi'nden (sgk_tesvik_imalat / sgk_tesvik_diger), sabit değil; eski bağlantı eşlemesi.
 *  2. 33.030 TL brüt (D1.md, elle hesap): maliyet 5 puan 39.223,13 / 2 puan 40.214,03 / teşviksiz 40.874,63; net her üçünde 28.075,50.
 *  3. Dört aracın sayfası × üç seçenek: JS kapalı POST yolu (ve GET), varsayılan seçim, uygulanan teşvik cümlesi, eski ?puan= bağlantısı.
 *  4. Formül yolu = kod yolu (yayındaki formul.json, üç seçenek, dört araç).
 *  5. node varsa JS (calc-kit.js + maas-bordro.js) = PHP.
 *  6. Parametre notları (migration 0094), Parametre Merkezi beyaz listesi, OG RG izleme kuralı (geçici md. 108 uzatma kararı).
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Core\Tax;
use App\Tools\Asgariucret\Asgari;
use App\Tools\Isverenmaliyeti\Maliyet;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Formulden;
use App\Tools\Maas\Tesvik;

$btP = Bordro::params();
$btBeklenen = ['imalat' => 39223.13, 'diger' => 40214.03, 'yok' => 40874.63];

// --- 1. Parametreler ve seçim kuralı
$eq('F4 puanlar Parametre Merkezi\'nden (imalat 5, imalat dışı 2, varsayılan = imalat dışı)',
    [$btP['puanImalat'], $btP['puanDiger'], $btP['tesvikPuani'], Tesvik::VARSAYILAN, Tesvik::SECENEKLER],
    [Tax::float('sgk_tesvik_imalat'), Tax::float('sgk_tesvik_diger'), Tax::float('sgk_tesvik_diger'), 'diger', ['imalat', 'diger', 'yok']]);
$eq('F4 2026 puan değerleri', [$btP['puanImalat'], $btP['puanDiger'], $btP['sgkIsveren']], [5.0, 2.0, 21.75]);
$eq('F4 etiketler', array_map(static fn ($s) => Tesvik::etiket($s, $btP), Tesvik::SECENEKLER), ['İmalat (5 puan)', 'İmalat dışı (2 puan)', 'Teşviksiz']);
$eq('F4 uygulanan teşvik cümlesi', array_map(static fn ($s) => Tesvik::uygulanan($s, $btP), Tesvik::SECENEKLER), [
    'Uygulanan Hazine teşviki: İmalat (5 puan). İşveren SGK payı %21,75 yerine %16,75 alındı; teşvik net ücreti değiştirmez.',
    'Uygulanan Hazine teşviki: İmalat dışı (2 puan). İşveren SGK payı %21,75 yerine %19,75 alındı; teşvik net ücreti değiştirmez.',
    'Hazine teşviki uygulanmadı (teşviksiz): işveren SGK payı %21,75. Teşvik net ücreti değiştirmez.',
]);
$eq('F4 seçim: isyeri, varsayılan, geçersiz, eski tesvik/puan bağlantıları', [
    Tesvik::secim(['isyeri' => 'imalat'], $btP), Tesvik::secim([], $btP), Tesvik::secim(['isyeri' => 'x'], $btP), Tesvik::secim(['isyeri' => ['diger']], $btP),
    Tesvik::secim(['tesvik' => '0', 'puan' => '5'], $btP), Tesvik::secim(['tesvik' => '1', 'puan' => '5'], $btP), Tesvik::secim(['puan' => '2,0'], $btP),
    Tesvik::secim(['puan' => '0'], $btP), Tesvik::secim(['puan' => '3'], $btP), Tesvik::secim(['puan' => 'abc'], $btP),
    Tesvik::secim(['isyeri' => 'yok', 'tesvik' => '1', 'puan' => '5'], $btP),
], ['imalat', 'diger', null, 'diger', 'yok', 'imalat', 'diger', 'yok', 'diger', 'diger', 'yok']);
// Panelde değer değişince etiket ve hesap onu izler (sabit puan yok)
$btDb = App\Core\Database::instance();
$btEski = (string) $btDb->value('SELECT svalue FROM settings WHERE skey = ?', ['sgk_tesvik_diger']);
$btDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', ['3', 'sgk_tesvik_diger']);
App\Core\Settings::flush();
Tax::flush();
try {
    $btP3 = Bordro::params();
    $eq('F4 parametre değişince: etiket ve maliyet yeni puanla (imalat dışı 3 puan)', [Tesvik::etiket('diger', $btP3), Maliyet::hesapla('brut', 33030, 1, null, 'diger', $btP3)['maliyet']],
        ['İmalat dışı (3 puan)', 39883.73]);
} finally {
    $btDb->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$btEski, 'sgk_tesvik_diger']);
    App\Core\Settings::flush();
    Tax::flush();
}

// --- 2. 33.030 TL brüt: dört aracın motoru, üç seçenek (D1.md örneği; elle: işveren SGK 33.030 × (21,75 − puan) % + işsizlik %2 660,60)
$btElle = static fn (float $puan): float => round(33030 + round(33030 * (21.75 - $puan) / 100, 2) + 660.60, 2);
$eq('F4 elle hesap = D1.md', [$btElle(5), $btElle(2), $btElle(0)], array_values($btBeklenen));
$btSatir = [];
foreach (Tesvik::SECENEKLER as $s) {
    $puan = Tesvik::puan($s, $btP);
    $im = Maliyet::hesapla('brut', 33030, 1, null, $s, $btP);
    $as = Asgari::dokum($btP, $puan);
    $ma = Bordro::yil(array_fill(0, 12, 33030.0), $btP, $puan)['rows'][0];
    $nb = Bordro::nettenYil(array_fill(0, 12, 28075.5), $btP, $puan)['rows'][0];
    $btSatir[$s] = [$im['maliyet'], $as['maliyetTesvikli'], $ma['maliyet'], $nb['maliyet'], $nb['brut'], $im['net'], $as['net'], $ma['net']];
    $near("F4 33.030 maliyet ({$s}): işveren maliyeti / asgari / maaş / netten brüte; brüt; net teşvikten bağımsız", $btSatir[$s],
        [$btBeklenen[$s], $btBeklenen[$s], $btBeklenen[$s], $btBeklenen[$s], 33030, 28075.5, 28075.5, 28075.5]);
}
$eq('F4 teşvik yalnız işveren payını değiştirir (net, GV, damga üç seçenekte aynı; 50.000 TL Haziran)', count(array_unique(array_map(static function ($s) use ($btP) {
    $r = Bordro::yil(array_fill(0, 6, 50000.0), $btP, Tesvik::puan($s, $btP))['rows'][5];
    return serialize([$r['net'], $r['gv'], $r['damga'], $r['sgk'], $r['issizlik']]);
}, Tesvik::SECENEKLER))), 1);
$eq('F4 imalat − imalat dışı farkı 33.030\'da 990,90 TL/ay', round($btBeklenen['diger'] - $btBeklenen['imalat'], 2), 990.9);

// --- 3. Sayfalar: JS kapalı POST yolu, GET, varsayılan, uygulanan teşvik cümlesi
$btSayfa = static function (string $slug, array $girdi, string $yontem = 'POST'): string {
    $keep = [$_GET, $_POST, $_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/'];
    $_SERVER['REQUEST_METHOD'] = $yontem;
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = '/araclar/' . $slug;
    $_GET = $yontem === 'GET' ? $girdi : [];
    $_POST = $yontem === 'POST' ? $girdi : [];
    set_error_handler(static fn (int $no, string $msg): bool => str_contains($msg, 'header') || str_contains($msg, 'response code'));
    ob_start();
    try {
        (new App\Controllers\ToolController())->showBySlug(new App\Core\Request(), $slug);
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        [$_GET, $_POST, $_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']] = $keep;
    }
    return $html;
};
$btHucre = static fn (string $html, string $o): ?string => preg_match('#data-o="' . preg_quote($o, '#') . '"(?: hidden)?>([^<]*)<#u', $html, $m) ? trim(str_replace("\u{a0}", ' ', $m[1])) : null;
$btSecili = static fn (string $html): array => preg_match_all('#name="isyeri" value="(\w+)" checked#', $html, $m) ? $m[1] : [];
$btTl = static fn (float $v): string => App\Core\Num::tl($v) . ' TL';
$btAraclar = [
    // slug => [girdi, maliyet hücresi, net hücresi]
    'asgari-ucret-hesaplama' => [[], 'maliyetTesvikli', 'net'],
    'maas-hesaplama' => [['brut' => '33.030,00'], 'maliyet', 'net'],
    'netten-brute-maas-hesaplama' => [['net' => '28.075,50'], 'maliyet', 'net'],
    'isveren-maliyeti-hesaplama' => [['tip' => 'brut', 'tutar' => '33.030,00', 'ay' => '1'], 'maliyet', 'net'],
];
if (class_exists(App\Controllers\ToolController::class)) {
    foreach ($btAraclar as $slug => [$girdi, $hMal, $hNet]) {
        if (!App\Core\Tools::bySlug($slug)) {
            echo "BİLGİ: {$slug} test veritabanında yok; F4 sayfa testi atlandı.\n";
            continue;
        }
        // Varsayılan (seçim gönderilmeden): İmalat dışı, açık radyo grubu (kapalı <details> içinde değil)
        $h = $btSayfa($slug, $girdi);
        $eq("F4 {$slug}: varsayılan imalat dışı, üç seçenek açık, sonuç 2 puanla", [
            $btSecili($h), substr_count($h, 'name="isyeri"'), (bool) preg_match('#<details[^>]*>(?:(?!</details>).)*name="isyeri"#s', $h),
            $btHucre($h, $hMal), str_contains($h, e(Tesvik::uygulanan('diger', $btP))), str_contains($h, 'name="puan"'), str_contains($h, 'name="tesvik"'),
        ], [['diger'], 3, false, $btTl($btBeklenen['diger']), true, false, false]);
        foreach (Tesvik::SECENEKLER as $s) {
            $h = $btSayfa($slug, $girdi + ['isyeri' => $s]);
            $eq("F4 {$slug} POST (JS kapalı) {$s}: seçim, maliyet, net, uygulanan teşvik cümlesi", [
                $btSecili($h), $btHucre($h, $hMal), $btHucre($h, $hNet), str_contains($h, e(Tesvik::uygulanan($s, $btP))), (bool) preg_match('#id="[\w]+-hata" role="alert"#', $h),
            ], [[$s], $btTl($btBeklenen[$s]), $btTl(28075.5), true, false]);
        }
        $h = $btSayfa($slug, $girdi + ['isyeri' => 'imalat'], 'GET');
        $eq("F4 {$slug} GET imalat", [$btSecili($h), $btHucre($h, $hMal)], [['imalat'], $btTl($btBeklenen['imalat'])]);
        $h = $btSayfa($slug, $girdi + ['isyeri' => 'bilinmeyen']);
        $eq("F4 {$slug} geçersiz seçim: açık hata, radyo grubu işaretli", [str_contains($h, e(Tesvik::HATA)), (bool) preg_match('#role="radiogroup" aria-labelledby="[\w-]+-isyeri-lbl" aria-invalid="true"#', $h)], [true, true]);
    }
    // Eski bağlantılar (?tesvik=0, ?puan=5) yeni seçeneğe eşlenir
    if (App\Core\Tools::bySlug('maas-hesaplama')) {
        $eq('F4 maaş eski bağlantı ?tesvik=0 → teşviksiz, ?puan=5 → imalat', [
            $btSecili($btSayfa('maas-hesaplama', ['brut' => '33.030,00', 'tesvik' => '0', 'puan' => '5'], 'GET')),
            $btHucre($btSayfa('maas-hesaplama', ['brut' => '33.030,00', 'tesvik' => '1', 'puan' => '5'], 'GET'), 'maliyet'),
        ], [['yok'], $btTl($btBeklenen['imalat'])]);
    }
    if (App\Core\Tools::bySlug('asgari-ucret-hesaplama')) {
        $h = $btSayfa('asgari-ucret-hesaplama', ['puan' => '5'], 'GET');
        $eq('F4 asgari eski ?puan=5 → imalat; teşvikli sütun başlığı seçimi yazar', [$btSecili($h), $btHucre($h, 'maliyetTesvikli'), str_contains($h, '<span data-tesvik-ad>İmalat (5 puan)</span>')],
            [['imalat'], $btTl($btBeklenen['imalat']), true]);
        $h = $btSayfa('asgari-ucret-hesaplama', ['isyeri' => 'yok']);
        $eq('F4 asgari teşviksiz: teşvikli sütun gizli (iki sütun aynı olurdu), teşviksiz sütun 40.874,63', [
            (bool) preg_match('#data-tesvikli data-o="maliyetTesvikli" hidden>#', $h), $btHucre($h, 'maliyetTesviksiz')], [true, $btTl($btBeklenen['yok'])]);
        $h = $btSayfa('isveren-maliyeti-hesaplama', ['tip' => 'brut', 'tutar' => '33.030,00', 'ay' => '1', 'isyeri' => 'yok']);
        $eq('F4 işveren maliyeti teşviksiz: Hazine teşviki "0,00 TL" (eksi işaretsiz)', $btHucre($h, 'tesvik'), '0,00 TL');
    }
}

// --- 4. Formül yolu = kod yolu (yayındaki formul.json; dört araç, üç seçenek)
$btYayin = [];
foreach (['maas', 'nettenbrute', 'asgariucret', 'isverenmaliyeti'] as $m) {
    $once = Depo::formul($m);
    $onceSurum = $once !== null && $once['yayindaki_surum'] !== null ? (int) $once['yayindaki_surum'] : null;
    $derli = Tanim::derle(Arac::kodTanimi($m), Arac::izinliParametreler());
    $no = Depo::yeniSurum($m, $m, $derli['kaynak'], 'F4 teşvik seçimi eşitlik testi', Tanim::testler($derli, [Arac::class, 'paramOku']), 'test', 0);
    $id = (int) Depo::formul($m)['id'];
    Depo::yayinla($id, $no);
    $btYayin[$m] = [$id, $no, $once, $onceSurum];
}
Arac::flush();
try {
    $btIki = static function (callable $f): array {
        $formul = serialize($f());
        Arac::kodYolunaZorla(true);
        try {
            $kod = serialize($f());
        } finally {
            Arac::kodYolunaZorla(false);
        }
        return [$formul, $kod];
    };
    $eq('F4 formül yayında (maas, nettenbrute)', [Formulden::maas(33030, 0, null, 2.0, $btP) !== null, Formulden::nettenbrute(28075.5, 2.0, $btP) !== null], [true, true]);
    foreach (Tesvik::SECENEKLER as $s) {
        $puan = Tesvik::puan($s, $btP);
        foreach ([
            'maas' => static fn () => Formulden::maas(33030, 0, null, $puan, $btP) ?? Bordro::yil(array_fill(0, 12, 33030.0), $btP, $puan),
            'maas zamlı 50.000→60.000 (Temmuz)' => static fn () => Formulden::maas(50000, 7, 60000.0, $puan, $btP) ?? Bordro::yil(array_merge(array_fill(0, 6, 50000.0), array_fill(0, 6, 60000.0)), $btP, $puan),
            'nettenbrute' => static fn () => Formulden::nettenbrute(28075.5, $puan, $btP) ?? Bordro::nettenYil(array_fill(0, 12, 28075.5), $btP, $puan),
            'asgariucret' => static fn () => Asgari::dokum($btP, $puan),
            'isverenmaliyeti brüt' => static fn () => Maliyet::hesapla('brut', 33030, 1, null, $s, $btP),
            'isverenmaliyeti net Mart' => static fn () => Maliyet::hesapla('net', 40000, 3, null, $s, $btP),
        ] as $ad => $f) {
            [$fx, $kd] = $btIki($f);
            $eq("F4 formül = kod: {$ad} ({$s})", $fx, $kd);
        }
    }
    $eq('F4 formül yolu D1 sayıları (maaş Ocak maliyeti, üç seçenek)', array_map(static fn ($s) => Formulden::maas(33030, 0, null, Tesvik::puan($s, $btP), $btP)['rows'][0]['maliyet'], Tesvik::SECENEKLER),
        array_values($btBeklenen));
} finally {
    foreach ($btYayin as $m => [$id, $no, $once, $onceSurum]) {
        if ($onceSurum !== null) {
            Depo::yayinla($id, $onceSurum);
        } else {
            Depo::kapat($id);
        }
        $btDb->delete('formul_surumleri', 'formul_id = ? AND surum_no = ?', [$id, $no]);
        if ($once === null) {
            $btDb->delete('formuller', 'id = ?', [$id]);
        }
    }
    Arac::flush();
}

// --- 5. JS (node): calc-kit.js + maas-bordro.js aynı parametre paketiyle = PHP
$btJs = <<<'JS'
const fs = require('fs');
const [kit, bordro, paket] = process.argv.slice(1);
globalThis.window = globalThis;
globalThis.document = { getElementById: (id) => (id === 'calc-params' ? { textContent: paket } : null), querySelector: () => null, addEventListener: () => {} };
(0, eval)(fs.readFileSync(kit, 'utf8'));
(0, eval)(fs.readFileSync(bordro, 'utf8'));
const B = window.Bordro, p = B.params(), out = {};
for (const s of B.TESVIK) {
  const puan = B.tesvikPuan(s, p), r = B.ay(33030, 1, 0, p, puan), n = B.nettenAy(28075.5, 1, 0, p, puan);
  out[s] = [puan, r.maliyet, r.net, n.brut, n.maliyet, B.tesvikEtiket(s, p), B.tesvikUygulanan(s, p)];
}
const form = (v) => ({ querySelector: () => (v === null ? null : { value: v }) });
out.secim = [B.tesvikSecim(form(null)), B.tesvikSecim(form('imalat')), B.tesvikSecim(form('yok')), B.tesvikSecim(form('x'))];
out.hata = B.TESVIK_HATA;
process.stdout.write(JSON.stringify(out));
JS;
$btKok = dirname(__DIR__, 2);
$btProc = @proc_open(['node', '-e', $btJs, $btKok . '/assets/js/calc-kit.js', $btKok . '/assets/js/tools/maas-bordro.js',
    json_encode(Tax::clientParams(['sgk_tesvik_imalat', 'sgk_tesvik_diger']), JSON_UNESCAPED_UNICODE)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $btBoru);
if (is_resource($btProc)) {
    $btOut = stream_get_contents($btBoru[1]);
    $btHata = stream_get_contents($btBoru[2]);
    fclose($btBoru[1]);
    fclose($btBoru[2]);
    proc_close($btProc);
    $btJ = json_decode((string) $btOut, true);
    if (!is_array($btJ)) {
        $eq('F4 JS çalıştı', trim((string) $btHata), '');
    } else {
        $btPhp = [];
        foreach (Tesvik::SECENEKLER as $s) {
            $puan = Tesvik::puan($s, $btP);
            $r = Bordro::ay(33030, 1, 0, $btP, $puan);
            $n = Bordro::nettenAy(28075.5, 1, 0, $btP, $puan);
            $btPhp[$s] = [$puan, $r['maliyet'], $r['net'], $n['brut'], $n['maliyet'], Tesvik::etiket($s, $btP), Tesvik::uygulanan($s, $btP)];
        }
        $btPhp['secim'] = ['diger', 'imalat', 'yok', null];
        $btPhp['hata'] = Tesvik::HATA;
        $near('F4 JS = PHP (puan, maliyet, net, netten brüt, etiket, uygulanan cümlesi, seçim, hata metni)', $btJ, $btPhp);
    }
} else {
    echo "BİLGİ: node bulunamadı; F4 JS eşitlik testi atlandı.\n";
}

// --- 6. Parametre notları (0094), Parametre Merkezi listesi, OG RG izleme (geçici md. 108 uzatma kararı)
$btDayanak = require APP_PATH . '/data/parametre_dayanak.php';
$eq('F4 Parametre Merkezi: kullanılmayan sgk_isveren_tesvik_puani listede yok; imalat dayanağında geçici md. 108 ve 2027 uzatma kararı', [
    isset($btDayanak['sgk_isveren_tesvik_puani']), str_contains($btDayanak['sgk_tesvik_imalat'][3], 'geçici md. 108'), str_contains($btDayanak['sgk_tesvik_imalat'][3], 'uzatma kararına bağlı'),
    str_contains($btDayanak['sgk_tesvik_diger'][1], 'varsayılan'),
], [false, true, true, true]);
$btEtiket = static fn (string $k): string => (string) $btDb->value('SELECT label FROM settings WHERE skey = ?', [$k]);
$eq('F4 0094: parametre notları (imalat uzatma kararına bağlı, imalat dışı varsayılan, eski anahtar kullanılmıyor)', [
    str_contains($btEtiket('sgk_tesvik_imalat'), 'uzatma kararına bağlı'), str_contains($btEtiket('sgk_tesvik_diger'), 'varsayılan'), str_starts_with($btEtiket('sgk_isveren_tesvik_puani'), 'KULLANILMIYOR'),
    (string) $btDb->value('SELECT svalue FROM settings WHERE skey = ?', ['sgk_tesvik_imalat']),
], [true, true, true, '5']);
if (App\Core\Guncelleme\NotDeposu::tabloHazir($btDb)) {
    // database.sql 0094'ü "uygulandı" sayar ama guncelleme_not (çalışma verisi) dökümde yoktur: test DB'si nereden kurulursa kurulsun
    // migration idempotent olarak iki kez daha koşulur → not yoksa eklenir, varsa tekrar eklenmez ("tek").
    $bt0094 = require ROOT_PATH . '/database/migrations/0094_hazine_tesviki_secimi.php';
    ($bt0094['up'])($btDb);
    ($bt0094['up'])($btDb);
    $eq('F4 0094: panelde 2027 uzatma kararı hatırlatması (uyarı, tek)', $btDb->fetchAll('SELECT onem, tur FROM guncelleme_not WHERE baslik LIKE ?', ['Hatırlatma: imalat Hazine teşviki%']),
        [['onem' => 'uyari', 'tur' => 'hatirlatma']]);
}
$btIzleme = App\Core\Guncelleme\Kaynaklar\RgIzleme::eslestir([['baslik' => 'Sosyal Sigortalar ve Genel Sağlık Sigortası Kanununun Geçici 108 inci Maddesinde Yer Alan Sürenin Uzatılmasına Dair Karar (Karar Sayısı: 12345)',
    'url' => 'https://www.resmigazete.gov.tr/eskiler/2026/12/20261230-5.pdf', 'tarih' => '2026-12-30']]);
$eq('F4 OG RG izleme: geçici md. 108 uzatma kararı sgk_tesvik_imalat için bildirim üretir', [count($btIzleme), str_contains((string) json_encode($btIzleme, JSON_UNESCAPED_UNICODE), 'sgk_tesvik_imalat')], [1, true]);
