<?php
declare(strict_types=1);

/**
 * Formül dili dalga 3a ekleri (docs/panel/formul-dil-ekleri.md) — dev/test-araclar.php yükler ($eq).
 *  1. Örnek tanımlar (dev/tests/formul-dil-ornekler.json: plan, işlevler, kayıt, ikili_ara, kök_bul, bugünkü_değer, liste, grupla, sırala,
 *     tarih işlevleri, boş değer, doğrulamada "sonra"): derlenir, testleri geçer, kaynak gidiş-dönüşü sabit; rastgele girdilerde JS = PHP.
 *  2. Tanım hataları (derleme mesajları) PHP = JS; güvenlik sınırları (satır, işlem bütçesi, özyineleme yok).
 *  3. Tarih işlevleri PHP DateTime / mktime kurallarıyla (Ihbar::addMonths, gecikmezammi ay farkı) aynı.
 *  4. ≥ 1 milyon rastgele tarih/tablo ifadesi ve 1 milyon üs() girdisinde PHP = JS (bit düzeyinde); üs() = doğru yuvarlanmış değer örneklemi.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Ayristirici;
use App\Core\Formul\Degerlendirici;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Core\Formul\Us;

$fdRoot = dirname(__DIR__, 2);
$fdJson = static fn (mixed $v): mixed => json_decode((string) json_encode($v, JSON_PRESERVE_ZERO_FRACTION), true);
$fdNorm = static function (mixed $v) use (&$fdNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fdNorm, $v) : $v;
};
$fdCalis = static function (array $d, array $g) use ($fdJson): array {
    try {
        return ['ciktilar' => $fdJson(Tanim::calistir($d, $g, static fn () => null)['ciktilar'])];
    } catch (DogrulamaHatasi $e) {
        return ['dogrulama' => $e->getMessage()];
    } catch (Hata $e) {
        return ['hata' => $e->getMessage()];
    }
};
// $girdi: metin ya da satırları parça parça yazan işlev (milyonlarca satır belleğe toplanmaz — formul.php bellek testi tepe değeri ölçer)
$fdNode = static function (string $betik, string|callable $girdi) use ($fdRoot): ?array {
    $pr = @proc_open(['node', $fdRoot . '/dev/' . $betik], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pp);
    if (!is_resource($pr)) {
        return null;
    }
    if (is_string($girdi)) {
        fwrite($pp[0], $girdi);
    } else {
        $girdi(static function (string $s) use ($pp): void {
            fwrite($pp[0], $s);
        });
    }
    fclose($pp[0]);
    $o = stream_get_contents($pp[1]);
    $e = stream_get_contents($pp[2]);
    fclose($pp[1]);
    fclose($pp[2]);
    $k = proc_close($pr);
    $j = $k === 0 ? json_decode((string) $o, true) : null;
    if (!is_array($j)) {
        echo "UYARI: node ({$betik}) sonucu okunamadı (çıkış {$k}): " . substr((string) $e, 0, 300) . "\n";
    }
    return is_array($j) ? $j : null;
};

// --- 1. Örnek tanımlar
$fdOrnek = json_decode((string) file_get_contents(__DIR__ . '/formul-dil-ornekler.json'), true);
mt_srand(20261204);
$fdR = static fn (array $s): float => round(mt_rand((int) ($s[0] * 100), (int) ($s[1] * 100)) / 100, $s[2]);
$fdTarih = static fn (int $y0 = 2024, int $y1 = 2028): string => sprintf('%04d-%02d-%02d', mt_rand($y0, $y1), $m = mt_rand(1, 12), mt_rand(1, [31, 29, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][$m - 1] - ($m === 2 ? 1 : 0)));
$fdGirdi = static function (array $o) use ($fdR, $fdTarih): array {
    $r = $o['rastgele'];
    if (is_array($r)) {
        $g = [];
        foreach ($r as $k => $s) {
            $g[$k] = mt_rand(0, 25) === 0 ? -1.0 : $fdR($s);
        }
        return $g;
    }
    return match ($r) {
        'liste' => ['yon' => ['haric', 'dahil'][mt_rand(0, 1)], 'kalemler' => array_map(static fn (): array => ['ad' => 'Kalem ' . mt_rand(1, 99),
            'tutar' => mt_rand(0, 12) ? mt_rand(1, 9999999) / 100 : -5.0, 'oran' => [0, 1, 10, 20, 18.00001, 8, 20][mt_rand(0, 6)]], range(1, mt_rand(0, 30)) ?: [])],
        'tarih' => ['bas' => $fdTarih(), 'bit' => $fdTarih(), 'n' => (float) (mt_rand(0, 20) ? mt_rand(1, 60) : 61)],
        default => ['matrah' => (float) mt_rand(0, 60000000), 'yari' => (float) mt_rand(0, 1),
            'tarife' => [['gen' => 3000000.0, 'oran' => 1.0], ['gen' => 4000000.0, 'oran' => 3.0], ['gen' => (float) mt_rand(1, 9000000), 'oran' => 5.0], ['gen' => null, 'oran' => 10.0]]],
    };
};
$fdTanimlar = [];
$fdPhp = [];
foreach ($fdOrnek as $o) {
    $m = $o['ad'];
    $d = Tanim::derle($o['tanim']);
    $eq("formül dil: {$m} derlenir, kaynak gidiş-dönüşü sabit, döngü bütçesi", [Tanim::derle($d['kaynak'])['kaynak'] === $d['kaynak'], $d['butce']],
        [true, Degerlendirici::MAKS_ISLEM_DONGU]);
    $tr = Tanim::testler($d, static fn () => null);
    $eq("formül dil: {$m} testleri", [count($tr) >= 2, array_values(array_filter(array_map(static fn ($r) => $r['gecti'] ? null : $r['ad'] . ': ' . $r['mesaj'], $tr)))], [true, []]);
    $gl = [];
    for ($i = 0; $i < 300; $i++) {
        $gl[] = $fdGirdi($o);
    }
    $fdTanimlar[$m] = ['tanim' => $d['kaynak'], 'param' => (object) [], 'girdiler' => $gl];
    $fdPhp[$m] = ['testler' => array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $fdJson($r['ciktilar'])], $tr),
        'sonuclar' => array_map(static fn (array $g) => $fdCalis($d, $g), $gl)];
    $say = array_count_values(array_map(static fn ($r) => array_key_first($r), $fdPhp[$m]['sonuclar']));
    $eq("formül dil: {$m} rastgele girdilerin çoğu hesaplanır", ($say['ciktilar'] ?? 0) >= 150 && !isset($say['hata']), true);
}

// --- 2. Tanım hataları: PHP = JS (mesaj metni ve sırası)
$fdTb = ['bicim' => 1, 'girdiler' => [['ad' => 'a', 'tur' => 'sayi']], 'ciktilar' => [['ad' => 'x', 'formul' => 'a']]];
$fdP = static fn (array $satirlar, string $satir = '3', ?string $dur = null): array => ['ad' => 'p', 'plan' => ['satir' => $satir] + ($dur !== null ? ['dur' => $dur] : []) + ['adimlar' => $satirlar]];
$fdDerle = [
    ['adimlar' => [['ad' => 'y', 'formul' => 'satır()']]],
    ['adimlar' => [['ad' => 'y', 'formul' => 'önceki(y; 0)']]],
    ['adimlar' => [$fdP([['ad' => 'c', 'formul' => 'önceki(b; 0)']])]],
    ['adimlar' => [$fdP([['ad' => 'c', 'formul' => 'önceki((c); 0)']])]],
    ['adimlar' => [$fdP([['ad' => 'q', 'plan' => ['satir' => '1', 'adimlar' => [['ad' => 'z', 'formul' => '1']]]]])]],
    ['adimlar' => [['ad' => 'p', 'formul' => '1', 'plan' => ['satir' => '1', 'adimlar' => [['ad' => 'z', 'formul' => '1']]]]]],
    ['adimlar' => [['ad' => 'p', 'plan' => ['satir' => 3, 'adimlar' => []]]]],
    ['adimlar' => [['ad' => 'p', 'plan' => ['satir' => '1', 'adimlar' => [['ad' => 'z', 'formul' => '1']], 'baska' => 1]]]],
    ['adimlar' => [$fdP([['ad' => 'z', 'formul' => 'satır() * a']], 'satır()')]],
    ['adimlar' => [$fdP([['ad' => 'z', 'formul' => 'satır()']], '3', 'z > ')]],
    ['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [['ad' => 'y', 'formul' => 'f(x)']]]]],
    ['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'g(x)'], ['ad' => 'g', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'f(x)']]],
    ['islevler' => [['ad' => 'eğer', 'parametreler' => [], 'adimlar' => [], 'sonuc' => '1']]],
    ['islevler' => [['ad' => 'a', 'parametreler' => [], 'adimlar' => [], 'sonuc' => '1']]],
    ['islevler' => [['ad' => 'f', 'parametreler' => ['x', 'x'], 'adimlar' => [], 'sonuc' => '1']]],
    ['islevler' => [['ad' => 'f', 'parametreler' => [1], 'adimlar' => [], 'sonuc' => '1']]],
    ['islevler' => [['ad' => 'f', 'parametreler' => [], 'adimlar' => []]]],
    ['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'x']], 'adimlar' => [['ad' => 'y', 'formul' => 'f(1; 2)']]],
    ['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'x > 0']], 'adimlar' => [['ad' => 'y', 'formul' => 'ikili_ara(0; 10; f; 5)']]],
    ['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'x > 0']], 'adimlar' => [['ad' => 'y', 'formul' => 'kök_bul(0; 10; 5; g)']]],
    ['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'x > 0']], 'adimlar' => [['ad' => 'y', 'formul' => 'kök_bul(0; 10; 5; f + 1)']]],
    ['islevler' => array_fill(0, 11, ['ad' => 'f', 'adimlar' => [], 'sonuc' => '1'])],
    ['islevler' => [['ad' => 'f', 'adimlar' => [], 'sonuc' => '1', 'kod' => 'x']]],
    ['dogrulamalar' => [['kosul' => 'q > 0', 'mesaj' => 'x', 'sonra' => 'zz']], 'adimlar' => [['ad' => 'q', 'formul' => '1']]],
    ['dogrulamalar' => [['kosul' => 'r > 0', 'mesaj' => 'x', 'sonra' => 'q']], 'adimlar' => [['ad' => 'q', 'formul' => '1'], ['ad' => 'r', 'formul' => '1']]],
    ['dogrulamalar' => [['kosul' => 'q > 0', 'mesaj' => 'x', 'sonra' => 5]], 'adimlar' => [['ad' => 'q', 'formul' => '1']]],
    ['dogrulamalar' => [['kosul' => 'q > 0', 'mesaj' => 'x', 'sonra' => 'q']], 'adimlar' => [['ad' => 'q', 'formul' => '1']]],
    ['girdiler' => [['ad' => 'a', 'tur' => 'liste']]],
    ['girdiler' => [['ad' => 'a', 'tur' => 'liste', 'sutunlar' => [['ad' => 'b', 'tur' => 'secim']]]]],
    ['girdiler' => [['ad' => 'a', 'tur' => 'liste', 'sutunlar' => [['ad' => 'b'], ['ad' => 'b']]]]],
    ['girdiler' => [['ad' => 'a', 'tur' => 'liste', 'sutunlar' => [['ad' => 'b', 'tur' => 'tarih', 'x' => 1]]]]],
    ['girdiler' => [['ad' => 'a', 'tur' => 'baska']]],
    ['adimlar' => [['ad' => 'k', 'formul' => 'a'], ['ad' => 'y', 'formul' => 'k.net + b.net']]],
    ['adimlar' => [['ad' => 'y', 'formul' => 'grupla(a)']]],
    ['adimlar' => [['ad' => 'y', 'formul' => 'üs(a)']]],
];
$fdDerlemeler = array_map(static fn (array $x): array => ['tanim' => $x + $fdTb], $fdDerle);
$fdPhpDerleme = array_map(static function (array $x): string {
    try {
        Tanim::derle($x['tanim']);
        return 'tamam';
    } catch (Hata $e) {
        return $e->getMessage();
    }
}, $fdDerlemeler);
$eq('formül dil: tanım hataları yakalanır', [count(array_filter($fdPhpDerleme, static fn ($m) => $m === 'tamam')), $fdPhpDerleme[0], $fdPhpDerleme[10], $fdPhpDerleme[11]], [1,
    "Adım 'y': Konum 1: 'satır' yalnız plan satırında kullanılabilir.", "İşlev 'f', adım 'y': Konum 1: Bilinmeyen işlev 'f'.",
    "İşlev 'f', sonuç: Konum 1: Bilinmeyen işlev 'g'."]);

// Çalışma sınırları (sonsuz döngü imkânsız; bütçe; satır)
$fdHata = static function (array $t, array $g = ['a' => 1.0]): string {
    try {
        Tanim::calistir(Tanim::derle($t), $g, static fn () => null);
        return 'tamam';
    } catch (Hata $e) {
        return $e->getMessage();
    }
};
$fdUzun = str_repeat(' + 1', 120);
$eq('formül dil: sınırlar', [
    $fdHata(['adimlar' => [$fdP([['ad' => 'z', 'formul' => '1']], '10001')]] + $fdTb),
    $fdHata(['adimlar' => [$fdP([['ad' => 'z', 'formul' => '1']], '2,5')]] + $fdTb),
    $fdHata(['adimlar' => [$fdP([['ad' => 'z', 'formul' => 'önceki(z; 0)' . $fdUzun]], '10000')]] + $fdTb),
    $fdHata(['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'x > 0']], 'adimlar' => [['ad' => 'y', 'formul' => 'ikili_ara(0; 1e16; f)']]] + $fdTb),
    $fdHata(['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'x > 0']], 'adimlar' => [['ad' => 'y', 'formul' => 'kök_bul(0; 1; 201; f)']]] + $fdTb),
    $fdHata(['islevler' => [['ad' => 'f', 'parametreler' => ['x'], 'adimlar' => [], 'sonuc' => 'x']], 'adimlar' => [['ad' => 'y', 'formul' => 'kök_bul(0; 1; 5; f)']]] + $fdTb),
    $fdHata(['adimlar' => [['ad' => 'y', 'formul' => 'hücre(tablo.t; 3; 1)']], 'tablolar' => ['t' => [[1, 2]]]] + $fdTb),
    $fdHata(['adimlar' => [['ad' => 'y', 'formul' => 'son(p; "z")'], ], 'girdiler' => [['ad' => 'a', 'tur' => 'sayi'], ['ad' => 'p', 'tur' => 'liste', 'sutunlar' => [['ad' => 'z']]]]] + $fdTb, ['a' => 1.0, 'p' => []]),
    $fdHata(['girdiler' => [['ad' => 'a', 'tur' => 'sayi'], ['ad' => 'p', 'tur' => 'liste', 'sutunlar' => [['ad' => 'z']]]]] + $fdTb, ['a' => 1.0, 'p' => [['z' => 'x']]]),
    $fdHata(['girdiler' => [['ad' => 'a', 'tur' => 'sayi'], ['ad' => 'p', 'tur' => 'liste', 'sutunlar' => [['ad' => 'z']]]]] + $fdTb, ['a' => 1.0, 'p' => array_fill(0, 5001, ['z' => 1])]),
], [
    "Adım 'p': Konum 1: Plan satır sayısı 0 ile 10000 arasında bir tam sayı olmalıdır.",
    "Adım 'p': Konum 1: Plan satır sayısı 0 ile 10000 arasında bir tam sayı olmalıdır.",
    "Adım 'p': Satır 2075, 'z': Konum 188: İşlem sınırı aşıldı.",
    "Adım 'y': Konum 14: Arama sınırları en çok 2^52 olan tam sayılar olmalıdır.",
    "Adım 'y': Konum 15: Adım sayısı 1 ile 200 arasında bir tam sayı olmalıdır.",
    "Adım 'y': Konum 18: Doğru/yanlış değer bekleniyordu, sayı geldi.",
    "Adım 'y': Konum 16: Satır numarası 1 ile 1 arasında bir tam sayı olmalıdır.",
    "Adım 'y': Konum 1: Plan boş.",
    "Girdi 'p', satır 1, 'z': sayı olmalıdır.",
    "Girdi 'p' satır listesi olmalıdır (en çok 5000 satır).",
]);
// Döngüsüz tanımların bütçesi ve anlamı değişmez (mevcut 35 tanım)
$eq('formül dil: döngüsüz tanım bütçesi 20 000', [Tanim::derle($fdTb)['butce'], Degerlendirici::MAKS_ISLEM], [20000, 20000]);
$fdKodlu = 0;
foreach (glob($fdRoot . '/app/tools/*/formul.json') ?: [] as $f) {
    $fdKodlu += Tanim::derle(json_decode((string) file_get_contents($f), true), Arac::izinliParametreler())['butce'] === Degerlendirici::MAKS_ISLEM ? 1 : 0;
}
$eq('formül dil: yayındaki tanımların hepsi döngüsüz bütçede', $fdKodlu >= 35, true);

// --- 3. Tarih işlevleri = koddaki DateTime kuralları (Ihbar::addMonths, gecikmezammi ay farkı, mktime, modify)
$fdAdd = static function (DateTimeImmutable $d, int $n): DateTimeImmutable {
    $b = $d->modify('first day of this month')->modify(($n >= 0 ? '+' : '') . $n . ' months');
    return $b->setDate((int) $b->format('Y'), (int) $b->format('n'), min((int) $d->format('j'), (int) $b->format('t')));
};
$fdA = array_map(static fn (string $f): array => Ayristirici::ayristir($f), ['ay_ekle(t1; n)', 'ay_farkı(t1; t2)', 'gün_farkı(ay_ekle(t1; ay_farkı(t1; t2)); t2)',
    'gün_ekle(t1; n)', 'tarih(y; a; g)', 'haftanın_günü(t1)', 'günü(ay_sonu(t1))', 'tarih(yılı(t1) + n; ayı(t1); günü(t1))']);
$fdFark = array_fill(0, 8, 0);
$fdUtc = new DateTimeZone('UTC');
mt_srand(5);
for ($k = 0; $k < 50000; $k++) {
    $t1 = $fdTarih(1950, 2150);
    $t2 = $fdTarih(1950, 2150);
    [$nn, $y, $a, $g] = [mt_rand(-600, 600), mt_rand(1950, 2150), mt_rand(-30, 30), mt_rand(-400, 400)];
    $d1 = new DateTimeImmutable($t1, $fdUtc);
    $d2 = new DateTimeImmutable($t2, $fdUtc);
    $n2 = ((int) $d2->format('Y') - (int) $d1->format('Y')) * 12 + (int) $d2->format('n') - (int) $d1->format('n');
    while ($n2 > 0 && $fdAdd($d1, $n2) > $d2) {
        $n2--;
    }
    $n2 = max(0, $n2);
    $bek = [$fdAdd($d1, $nn)->format('Y-m-d'), (float) $n2, $d2 >= $d1 ? (float) $fdAdd($d1, $n2)->diff($d2)->days : null,
        $d1->modify(($nn >= 0 ? '+' : '') . $nn . ' days')->format('Y-m-d'), gmdate('Y-m-d', gmmktime(0, 0, 0, $a, $g, $y)), (float) $d1->format('N'),
        (float) $d1->format('t'), $d1->modify(($nn >= 0 ? '+' : '') . $nn . ' years')->format('Y-m-d')];
    $v = ['t1' => $t1, 't2' => $t2, 'n' => (float) $nn, 'y' => (float) $y, 'a' => (float) $a, 'g' => (float) $g];
    foreach ($bek as $i => $b) {
        if ($b === null || (is_string($b) && ((int) $b < 1900 || (int) $b > 2200))) {
            continue;
        }
        try {
            $r = (new Degerlendirici($v, [], static fn () => null))->deger($fdA[$i]);
        } catch (Hata $e) {
            $r = $e->getMessage();
        }
        $fdFark[$i] += $r === $b ? 0 : 1;
    }
}
$eq('formül dil: tarih işlevleri = PHP DateTime kuralları (50 bin × 8)', $fdFark, array_fill(0, 8, 0));

// --- 4. JS = PHP: örnek tanımlar, tanım hataları, ≥ 1 milyon tarih/tablo ifadesi + 1 milyon üs()
$fdJs = $fdNode('formul-js-calistir.js', (string) json_encode(['vektorler' => [], 'tanimlar' => $fdTanimlar, 'derlemeler' => $fdDerlemeler], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
if ($fdJs !== null) {
    $eq('formül dil: JS tanım hataları = PHP (' . count($fdDerlemeler) . ')', $fdJs['derlemeler'] ?? null, $fdPhpDerleme);
    foreach ($fdTanimlar as $m => $_) {
        $j = $fdJs['tanimlar'][$m] ?? [];
        $sf = [];
        foreach ($fdPhp[$m]['sonuclar'] as $i => $r) {
            if ($fdNorm($j['sonuclar'][$i] ?? null) !== $fdNorm($r)) {
                $sf[] = [$fdTanimlar[$m]['girdiler'][$i], $r, $j['sonuclar'][$i] ?? null];
            }
        }
        $eq("formül dil: JS {$m} derleme + testler + 300 rastgele girdi = PHP", [$j['derleme'] ?? null, $fdNorm($j['testler'] ?? null) === $fdNorm($fdPhp[$m]['testler']), array_slice($sf, 0, 1)],
            [null, true, []]);
    }
    // Rastgele ifadeler: tarih/tablo işlevleri, üs
    ini_set('serialize_precision', '-1');
    $fdIf = ['ay_ekle(t1; n)', 'ay_farkı(t1; t2)', 'gün_ekle(t1; n)', 'tarih(y; a; g)', 'ay_sonu(t1)', 'haftanın_günü(t1)', 'gün_farkı(ay_ekle(t1; ay_farkı(t1; t2)); t2)',
        'üs(x; e)', 'tablo_bul_alt(x; tablo.b)', 'tablo_tam(t1; tablo.t; 2; 0)', 'tarih(yılı(t1); ayı(t1) + n; günü(t1))'];
    $fdTab = ['b' => [[40762.28, 900.0], [40478.69, 890.0], [37957.87, 880.0], [0.0, 850.0]], 't' => [['2026-01-01', 1.0], ['2026-04-23', 1.0], ['2026-05-01', 0.5]]];
    $fdAst = array_map(static fn (string $x): array => Ayristirici::ayristir($x), $fdIf);
    $fdT = static function (): string {
        $y = mt_rand(0, 20) === 0 ? mt_rand(1890, 2210) : mt_rand(1990, 2060);
        $m = mt_rand(0, 50) === 0 ? mt_rand(0, 13) : mt_rand(1, 12);
        return sprintf('%04d-%02d-%02d', $y, $m, mt_rand(0, 3) === 0 ? [28, 29, 30, 31][mt_rand(0, 3)] : mt_rand(1, 31));
    };
    $fdSay = 0;
    $fdK = $fdNode('formul-dil-karsilastir.js', static function (callable $yaz) use ($fdIf, $fdTab, $fdAst, $fdT, &$fdSay): void {
    mt_srand(20261203);
    $fdBuf = json_encode(['ifadeler' => $fdIf, 'tablolar' => $fdTab], JSON_UNESCAPED_UNICODE) . "\n";
    for ($k = 0; $k < 1000000; $k++) {
        if (strlen($fdBuf) > 1000000) {
            $yaz($fdBuf);
            $fdBuf = '';
        }
        $i = $k % count($fdIf);
        $v = ['t1' => $fdT(), 't2' => $fdT(), 'n' => (float) (mt_rand(0, 9) ? mt_rand(-240, 240) : mt_rand(-20000, 20000)) + (mt_rand(0, 40) ? 0 : 0.5),
            'y' => (float) mt_rand(1795, 2305), 'a' => (float) mt_rand(-30, 30), 'g' => (float) mt_rand(-400, 400),
            'x' => (float) match (mt_rand(0, 5)) { 0 => 1 + mt_rand(0, 300000) / 1e6, 1 => mt_rand(0, 4000000) / 100, 2 => -mt_rand(1, 1000) / 10, 3 => mt_rand(1, 1000), 4 => 0, default => mt_rand() / mt_getrandmax() * 10 ** mt_rand(-5, 5) },
            'e' => (float) match (mt_rand(0, 4)) { 0 => -mt_rand(1, 480), 1 => mt_rand(1, 3650) / 365, 2 => mt_rand(-62, 62), 3 => mt_rand(-1000, 1000) / 7, default => 12 }];
        try {
            $r = ['sonuc' => (new Degerlendirici($v, $fdTab, static fn () => null))->deger($fdAst[$i])];
        } catch (Hata $e) {
            $r = ['hata' => $e->getMessage()];
        }
        $fdSay += isset($r['sonuc']) ? 1 : 0;
        $fdBuf .= json_encode([$i, $v, $r], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) . "\n";
    }
    // üs(): 1 milyon gerçekçi + kenar girdi (kredi (1+i)^−n, bileşik ^12, mevduat ^(g/365), genel, tam sayı üs, negatif taban)
    $fdUs = static fn (float $x, float $y): string => 'u ' . json_encode($x) . ' ' . json_encode($y) . ' ' . (is_nan($r = Us::us($x, $y)) ? 'NAN' : (is_infinite($r) ? ($r > 0 ? 'INF' : '-INF') : json_encode($r))) . "\n";
    mt_srand(7);
    for ($k = 0; $k < 1000000; $k++) {
        if (strlen($fdBuf) > 1000000) {
            $yaz($fdBuf);
            $fdBuf = '';
        }
        $q = mt_rand() / mt_getrandmax();
        [$x, $y] = match ($k % 7) {
            0 => [1 + mt_rand(0, 200000) / 1e6 * 1.15, (float) -mt_rand(1, 480)],
            1 => [1 + $q, 12.0],
            2 => [1 + mt_rand(0, 100000) / 1e5, mt_rand(1, 3650) / 365],
            3 => [$q * 1000, ($q - 0.5) * 20],
            4 => [mt_rand(1, 1000000) / 100, mt_rand(-100, 100) / 7],
            5 => [(mt_rand(0, 1) ? -1 : 1) * mt_rand(1, 99999) / 4, (float) mt_rand(-62, 62)],
            default => [$q * 10 ** mt_rand(-300, 300), ($q - 0.5) * 2],
        };
        $fdBuf .= $fdUs((float) $x, (float) $y);
    }
    foreach ([[2.0, 10.0], [4.0, 0.5], [2483.25, 4.0], [1.47394, 13.0], [-3.0, 3.0], [-8.0, 1 / 3], [0.0, -1.0], [0.0, 0.0], [1.0, 1e300], [10.0, 308.0], [10.0, 309.0], [5e-324, 0.5], [2.0, -1074.0], [2.0, -1080.0], [1e-300, -1.5]] as [$x, $y]) {
        $fdBuf .= $fdUs($x, $y);
    }
    $yaz($fdBuf);
    });
    $eq('formül dil: 1 milyon tarih/tablo ifadesi + 1 milyon üs() girdisinde JS = PHP (bit düzeyinde)', [($fdK['n'] ?? 0) >= 2000000, $fdSay > 700000, $fdK['fark'] ?? null, $fdK['ornek'] ?? null], [true, true, 0, []]);
} else {
    echo "BİLGİ: node bulunamadı; formül dil JS eşitlik testleri atlandı (sunucuda node gerekmez).\n";
}
// üs(): özel değerler ve tam (orta nokta) durumlar
$eq('formül dil: üs() özel değerler', [Us::us(2483.25, 4.0), Us::us(2.0, 10.0), Us::us(4.0, 0.5), Us::us(-2.0, 3.0), is_nan(Us::us(-8.0, 1 / 3)), Us::us(0.0, -1.0), Us::us(1.47394, 13.0)],
    [38026099178246.56, 1024.0, 2.0, -8.0, true, INF, 154.96637158776062]);
