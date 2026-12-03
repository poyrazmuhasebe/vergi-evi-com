<?php
declare(strict_types=1);

/**
 * Ortak eşleştirme çekirdeği (App\Core\TextMatch) testleri. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 * Ortak vektörler (dev/tests/textmatch-vectors.json) JS tarafında dev/textmatch-test.html ile aynen koşulur.
 */

use App\Core\TextMatch;

// --- Vektörlerdeki adlı sayısal kurallar (JS: dev/textmatch-test.js içinde birebir aynı)
$tmKodUyar = static function (string $kod, string $t): bool {
    $n = strlen($t);
    if ($n <= 3) {
        return str_starts_with($kod, $t) || str_ends_with($kod, $t) || ($n <= 2 && str_starts_with($kod, str_pad($t, 3, '0', STR_PAD_LEFT)));
    }
    return str_starts_with($kod, $t);
};
$tmNumeric = [
    'vdKod' => static fn (string $t, string $raw, int $fi): ?bool => $fi === 2 ? $tmKodUyar($raw, $t) : null,
    'telefon' => static fn (string $t, string $raw, int $fi): ?bool => $fi === 3 ? str_contains((string) preg_replace('/\D+/', '', $raw), $t) : null,
    'sgkKod' => static fn (string $t, string $raw, int $fi): bool => $fi === 0 && $raw === $t,
    'onek' => static fn (string $t, string $raw, int $fi): ?bool => $fi === 0 ? str_starts_with($raw, $t) : null,
    'icerir' => static fn (string $t, string $raw, int $fi): ?bool => $fi === 2 ? str_contains($raw, $t) : null,
];

$tmV = json_decode((string) file_get_contents(__DIR__ . '/textmatch-vectors.json'), true);
$eq('textmatch: vektör dosyası okunur', is_array($tmV) && isset($tmV['filter'], $tmV['sets']), true);
$tmV = is_array($tmV) ? $tmV : ['fold' => [], 'tokens' => [], 'stem' => [], 'stemKey' => [], 'suggest' => [], 'highlight' => [], 'filter' => [], 'sets' => [], 'synonyms' => []];

foreach ($tmV['fold'] as [$in, $out]) {
    $eq('textmatch vektör fold: ' . $in, TextMatch::fold($in), $out);
}
foreach ($tmV['tokens'] as [$in, $out]) {
    $eq('textmatch vektör tokens: ' . $in, TextMatch::tokens($in), $out);
}
foreach ($tmV['stemKey'] as [$in, $out]) {
    $eq('textmatch vektör stemKey: ' . $in, TextMatch::stemKey($in), $out);
}
foreach ($tmV['stem'] as [$in, $out]) {
    $eq('textmatch vektör stem: ' . $in, TextMatch::stem($in), $out);
}
foreach ($tmV['suggest'] as $v) {
    $eq('textmatch vektör suggest: ' . $v['q'], TextMatch::suggest($v['q'], $v['vocab'], $v['opts'] ?? []), $v['expect']);
}
foreach ($tmV['highlight'] as $v) {
    $c = TextMatch::compile($v['q'], $v['synonyms']);
    $marks = array_values(array_map(static fn ($p) => $p[0], array_filter(TextMatch::highlightParts($v['text'], TextMatch::terms($c)), static fn ($p) => $p[1])));
    $eq('textmatch vektör highlight: ' . $v['text'], $marks, $v['expect']);
}
foreach ($tmV['filter'] as $v) {
    $opts = $v['opts'] ?? [];
    if (isset($opts['numeric'])) {
        $opts['numeric'] = $tmNumeric[$opts['numeric']];
    }
    $rows = $tmV['sets'][$v['set']];
    $syn = isset($v['syn']) ? $tmV['synonyms'][$v['syn']] : [];
    $got = array_column(TextMatch::filter($rows, $v['q'], static fn (array $r): array => $r['f'], $syn, $opts), 'id');
    $eq('textmatch vektör filter [' . $v['set'] . '] "' . $v['q'] . '"' . ($opts ? ' ' . implode(',', array_keys($opts)) : ''), $got, $v['expect']);
    if (isset($v['scores'])) {
        $c = TextMatch::compile($v['q'], $syn, $opts);
        $byId = array_column($rows, 'f', 'id');
        $eq('textmatch vektör puan [' . $v['set'] . '] "' . $v['q'] . '"', array_map(static fn ($id) => TextMatch::score($c, $byId[$id]), $v['expect']), array_map('floatval', $v['scores']));
    }
}

// --- Puan türleri (tek alan, ağırlık 1)
$tmS = static fn (string $q, string $text, array $syn = [], array $o = []): float => TextMatch::score(TextMatch::compile($q, $syn, $o), [[$text, 1]]);
$eq('textmatch: tam', $tmS('kadikoy', 'Kadıköy'), 1.0);
$eq('textmatch: kök', $tmS('vergileri', 'Vergisi'), 0.9);
$eq('textmatch: önek', $tmS('kadi', 'Kadıköy'), 0.8);
$eq('textmatch: ters önek', $tmS('brüte', 'Brüt'), 0.7);
$eq('textmatch: yazım hatası 1', $tmS('kidm', 'Kıdem'), 0.5);
$eq('textmatch: yazım hatası 2 (7+ harf)', $tmS('emeklilk', 'Emeklilik'), 0.5);
$eq('textmatch: yazım hatası 2 harf', $tmS('emekllk', 'Emeklilik'), 0.4);
$eq('textmatch: 3 harfte yazım hatası yok', $tmS('kdm', 'Kıdem'), 0.0);
$eq('textmatch: eş anlamlı ×0.75', $tmS('ssk', 'Sosyal Güvenlik Merkezi', [['sgk', 'ssk', 'sosyal güvenlik']]), 0.75);
$eq('textmatch: eş anlamlı öbek (çok kelimeli sorgu)', $tmS('sosyal güvenlik', 'SGK', [['sgk', 'sosyal güvenlik']]), 0.75);
$eq('textmatch: önek kapalı', $tmS('taksit', 'Taksitlendirme', [], ['prefix' => false]), 0.9);
$eq('textmatch: önek ve kök kapalıyken yok', $tmS('kadi', 'Kadıköy', [], ['prefix' => false]), 0.0);
$eq('textmatch: yazım hatası kapalı', $tmS('kidm', 'Kıdem', [], ['typo' => false]), 0.0);
$eq('textmatch: "altın" → "alt" kökü eşleşmez', $tmS('altın', 'Alt sınır'), 0.0);
$eq('textmatch: minStem 3 değil 4 (kod ← kodları)', $tmS('kodları', 'Kod'), 0.9);
$eq('textmatch: Bağ-Kur birleşik', $tmS('bagkur', 'Bağ-Kur primi'), 1.0);
$eq('textmatch: "kur" Bağ-Kur parçasına eşleşmez', $tmS('kur', 'Bağ-Kur'), 0.0);
$eq('textmatch: 4/B', $tmS('4b', 'SGK 4/B sigortalısı'), 1.0);

// --- AND / gevşek mod
$tmRows = [['id' => 1, 't' => 'Kadıköy Vergi Dairesi'], ['id' => 2, 't' => 'Kadıköy SGK'], ['id' => 3, 't' => 'Ulus Vergi Dairesi']];
$tmF = static fn (string $q, array $o = []): array => array_column(TextMatch::filter($tmRows, $q, static fn ($r) => [[$r['t'], 1]], [], $o), 'id');
$eq('textmatch: AND tüm terimler', $tmF('kadıköy vergi'), [1]);
$eq('textmatch: gevşek mod, tümü önce', $tmF('kadıköy vergi', ['mode' => 'or']), [1, 2, 3]);
$eq('textmatch: boş sorgu tüm satırlar', $tmF('  '), [1, 2, 3]);
$eq('textmatch: durak kelime atılır', $tmF('kadıköy ve vergi'), [1]);
$eq('textmatch: yalnız durak kelime', $tmF('ve'), []);
$eq('textmatch: anahtarlı dizi, değerler döner', TextMatch::filter(['x' => 'Ulus', 'y' => 'Kadıköy'], 'kadi', static fn ($r) => [[$r, 1]]), ['Kadıköy']);
$eq('textmatch: fieldsOf anahtarı alır', TextMatch::filter(['034272' => 'Kadıköy'], '034', static fn ($r, $k) => [[$k . ' ' . $r, 1]]), ['Kadıköy']);
// Yazım hatası yalnız listede başka eşleşme yoksa: "ulas" Ulus'a bulanık eşleşmez çünkü listede tam "ulas" var
$tmTy = [['id' => 1, 't' => 'Ulus'], ['id' => 2, 't' => 'Ulaş']];
$eq('textmatch: başka satırda tam eşleşme varken yazım hatası yok', array_column(TextMatch::filter($tmTy, 'ulas', static fn ($r) => [[$r['t'], 1]]), 'id'), [2]);
$eq('textmatch: tek satırda yazım hatası', $tmS('ulas', 'Ulus'), 0.5);

// --- Sayısal kural
$eq('textmatch: sayısal kural true/false/null', [
    $tmS('272', '034272', [], ['numeric' => static fn ($t, $raw) => str_ends_with($raw, $t)]),
    $tmS('272', '034272', [], ['numeric' => static fn () => false]),
    $tmS('034', '034272', [], ['numeric' => static fn () => null]),
    $tmS('034', '034272', [], ['numeric' => static fn () => 0.6]),
], [1.0, 0.0, 0.8, 0.6]);
$eq('textmatch: rakamlı ve harfli terimde kural çağrılmaz', $tmS('4b', '4/B', [], ['numeric' => static fn () => false]), 1.0);

// --- Derleme ve terimler
$tmC = TextMatch::compile('Bağ-Kur  katma değer', [['kdv', 'katma değer']]);
$eq('textmatch: derleme birimleri', array_map(static fn ($u) => $u['label'], $tmC['units']), ['bag kur', 'katma deger']);
$eq('textmatch: terimler', TextMatch::terms($tmC), ['bagkur', 'bag kur', 'katma deger', 'kdv', 'katmadeger']);
$eq('textmatch: 80 karakter', mb_strlen(implode('', array_map(static fn ($u) => $u['label'], TextMatch::compile(str_repeat('ğ', 200))['units']))), 80);

// --- Vurgu (XSS güvenli)
$eq('textmatch: vurgu kaçışlı', TextMatch::highlight('<b>KDV</b> & "x"', TextMatch::compile('kdv')), '&lt;b&gt;<mark>KDV</mark>&lt;/b&gt; &amp; &quot;x&quot;');
$eq('textmatch: vurgu terimi HTML üretmez', TextMatch::highlight('<script>alert(1)</script>', TextMatch::compile('<script>')),
    '&lt;<mark>script</mark>&gt;alert(1)&lt;/<mark>script</mark>&gt;');
$eq('textmatch: vurgu boş sorgu', TextMatch::highlight('A<b>', TextMatch::compile('')), 'A&lt;b&gt;');
$eq('textmatch: vurgu eş anlamlı', TextMatch::highlight('Bağcılar Sosyal Güvenlik Merkezi', TextMatch::compile('sgk', [['sgk', 'sosyal güvenlik']])),
    'Bağcılar <mark>Sosyal</mark> <mark>Güvenlik</mark> Merkezi');
$eq('textmatch: vurgu geçersiz UTF-8 güvenli', TextMatch::highlightTerms("ab\xC3", ['ab']), "ab\u{FFFD}"); // /u ifadesi geçersiz baytta çalışmaz: vurgusuz, kaçışlı

// --- Öneri
$eq('textmatch: öneri boş sözlük', TextMatch::suggest('kidm', []), null);
$eq('textmatch: öneri yazım', TextMatch::suggest('kıdm tazminat', ['Kıdem Tazminatı']), 'kıdem tazminat');

// --- Hız: 900 satır × 3 alan süzme
$tmBig = [];
for ($i = 0; $i < 900; $i++) {
    $tmBig[] = ['k' => sprintf('%06d', $i), 'a' => 'Örnek' . $i . ' Vergi Dairesi', 'il' => $i % 2 ? 'İstanbul' : 'Ankara'];
}
$tmT = microtime(true);
TextMatch::filter($tmBig, 'ornek12 istanbul', static fn ($r) => [[$r['a'], 10], [$r['il'], 4], [$r['k'], 6]]);
$eq('textmatch: 900 satır < 150 ms', microtime(true) - $tmT < 0.15, true);
