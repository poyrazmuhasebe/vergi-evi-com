<?php
declare(strict_types=1);

/**
 * Dış denetim D4 C2-risk (Aşama 3b): sayıdan sonra gelen Türkçe ek yardımcısı.
 *  - app/helpers.php sayi_son_sozcuk() / ek() / ekli(): okunuşun son sözcüğü (tamsayı, ondalık, yüzde, tarih yılı, kesir, büyük sayı, 0)
 *    ve ek türleri (de, den, e, i, si, sini, sinin, in, le, ler, dir) — ünlü uyumu, ünsüz sertleşmesi, kaynaştırma ünsüzü.
 *  - assets/js/calc-kit.js Calc.sonSozcuk / Calc.ek / Calc.ekli aynı vakalarda birebir aynı (node varsa).
 *  - Kaynak taraması: ayarla değişen sayının arkasına elle yazılmış ek kalmadı (araç görünümleri, Calculator'lar, araç JS'leri);
 *    yalnız kapsam dışı bilinen yerler (kardagitimi: başka ekibin dosyası) izinli listede.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

// [sayı, tür, beklenen son sözcük, beklenen ek]
$tekVakalar = [
    // tamsayı: birler, onlar, yüz, bin, milyon, milyar, trilyon, sıfır
    [1, 'de', 'bir', "'de"], [2, 'de', 'iki', "'de"], [3, 'de', 'üç', "'te"], [4, 'den', 'dört', "'ten"], [5, 'e', 'beş', "'e"],
    [6, 'e', 'altı', "'ya"], [7, 'i', 'yedi', "'yi"], [8, 'si', 'sekiz', "'i"], [9, 'si', 'dokuz', "'u"], [10, 'de', 'on', "'da"],
    [20, 'den', 'yirmi', "'den"], [30, 'e', 'otuz', "'a"], [40, 'i', 'kırk', "'ı"], [50, 'si', 'elli', "'si"], [60, 'de', 'altmış', "'ta"],
    [70, 'den', 'yetmiş', "'ten"], [80, 'si', 'seksen', "'i"], [90, 'e', 'doksan', "'a"], [100, 'si', 'yüz', "'ü"], [1000, 'de', 'bin', "'de"],
    [1000000, 'in', 'milyon', "'un"], [2000000000, 'de', 'milyar', "'da"], [1000000000000, 'de', 'trilyon', "'da"], [0, 'e', 'sıfır', "'a"],
    [0, 'si', 'sıfır', "'ı"], [150, 'si', 'elli', "'si"], [25, 'i', 'beş', "'i"], [-3, 'den', 'üç', "'ten"], [1001, 'e', 'bir', "'e"],
    [1100, 'de', 'yüz', "'de"], [10000, 'den', 'bin', "'den"], [1500000, 'de', 'bin', "'de"], ['3.000.000', 'i', 'milyon', "'u"],
    [1.0E15, 'de', 'katrilyon', "'da"], ['1 000', 'de', 'bin', "'de"], ["1\u{00A0}000", 'den', 'bin', "'den"],
    // ondalık: virgülden sonraki kısım okunur
    ['12,5', 'de', 'beş', "'te"], [12.5, 'de', 'beş', "'te"], ['0,25', 'si', 'beş', "'i"], ['1,05', 'den', 'beş', "'ten"],
    ['4,50', 'i', 'elli', "'yi"], ['1,00', 'e', 'sıfır', "'a"], [7.59, 'i', 'dokuz', "'u"], ['1.234,6', 'e', 'altı', "'ya"],
    ['12.5', 'de', 'beş', "'te"], ['1.500', 'e', 'yüz', "'e"], [0.1 + 0.2, 'si', 'üç', "'ü"], ['21,75', 'si', 'beş', "'i"],
    // yüzde
    ['%50', 'si', 'elli', "'si"], ['%40', 'i', 'kırk', "'ı"], ['%3,2', 'dir', 'iki', "'dir"], ['%25', 'sini', 'beş', "'ini"],
    ['%50', 'sinin', 'elli', "'sinin"], ['%3', 'sini', 'üç', "'ünü"], ['%160', 'si', 'altmış', "'ı"], ['%0,5', 'i', 'beş', "'i"],
    // tarih (yıl okunur) ve yıl
    ['31.12.2026', 'de', 'altı', "'da"], ['01.01.2026', 'den', 'altı', "'dan"], ['15.01.2023', 'den', 'üç', "'ten"],
    ['01.07.2030', 'e', 'otuz', "'a"], ['1.1.2000', 'de', 'bin', "'de"], ['02.12.2040', 'den', 'kırk', "'tan"], [2026, 'e', 'altı', "'ya"],
    [1990, 'ler', 'doksan', "'lar"], [2000, 'ler', 'bin', "'ler"],
    // kesir: son sözcük pay (dörtte bir)
    ['1/4', 'si', 'bir', "'i"], ['3/4', 'si', 'üç', "'ü"], ['1/5', 'i', 'bir', "'i"], ['2/3', 'sini', 'iki', "'sini"],
    // diğer ek türleri
    [2, 'le', 'iki', "'yle"], [3, 'le', 'üç', "'le"], [6, 'in', 'altı', "'nın"], [9, 'in', 'dokuz', "'un"], [5, 'dir', 'beş', "'tir"],
    [20, 'dir', 'yirmi', "'dir"], [40, 'dir', 'kırk', "'tır"], [6, 'sinin', 'altı', "'sının"], [100, 'sini', 'yüz', "'ünü"],
    [5, 'sidir', 'beş', "'idir"], [6, 'sidir', 'altı', "'sıdır"], [3, 'sidir', 'üç', "'üdür"], ['%10', 'dir', 'on', "'dur"],
    [30, 'le', 'otuz', "'la"], [7, 'e', 'yedi', "'ye"], [4, 'i', 'dört', "'ü"], [80, 'in', 'seksen', "'in"],
    // sayı olmayan: ünlüsüz kısaltmada ekin yazıldığı biçim
    ['TL', 'den', 'tl', "'den"],
];
$tekGercek = [];
$tekBeklenen = [];
foreach ($tekVakalar as [$sayi, $tur, $sozcuk, $ekBek]) {
    $anahtar = var_export($sayi, true) . ' ' . $tur;
    $tekGercek[$anahtar] = [sayi_son_sozcuk($sayi), ek($sayi, $tur)];
    $tekBeklenen[$anahtar] = [$sozcuk, $ekBek];
}
$eq('ek(): ' . count($tekVakalar) . ' vaka (tamsayı, ondalık, yüzde, tarih yılı, kesir, büyük sayı, 0)', $tekGercek, $tekBeklenen);
$eq('ekli(): sayı + ek', [ekli('%50', 'si'), ekli(50, 'si'), ekli('31.12.2026', 'de'), ekli('1/4', 'si'), ekli('12,5', 'e')],
    ["%50'si", "50'si", "31.12.2026'da", "1/4'i", "12,5'e"]);
$tekHata = null;
try {
    ek(5, 'ye');
} catch (InvalidArgumentException $e) {
    $tekHata = $e->getMessage();
}
$eq('ek(): bilinmeyen tür hata verir', $tekHata, 'Bilinmeyen ek türü: ye');

// D4 doğrulama yardımcısıyla (dev/tests/_icerik_dili.php ile aynı kural) tutarlılık: bugünkü ve olası parametre değerleri
$tekUyum = [];
foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 15, 20, 25, 30, 40, 50, 60, 70, 75, 80, 90, 100, 150, 200, 1000] as $n) {
    $tekUyum[] = '%' . ekli($n, 'si');
}
$eq('ek(): %N\'si biçimleri', implode(' ', $tekUyum),
    "%1'i %2'si %3'ü %4'ü %5'i %6'sı %7'si %8'i %9'u %10'u %15'i %20'si %25'i %30'u %40'ı %50'si %60'ı %70'i %75'i %80'i %90'ı %100'ü %150'si %200'ü %1000'i");

// ---------------------------------------------------------------- JS (calc-kit.js) = PHP
$tekNode = trim((string) shell_exec('command -v node 2>/dev/null'));
if ($tekNode !== '') {
    $tekGirdi = array_map(static fn (array $v): array => [$v[0], $v[1]], $tekVakalar);
    $tekProc = proc_open([$tekNode, __DIR__ . '/ek-node.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tekPipes);
    $tekJs = null;
    if (is_resource($tekProc)) {
        fwrite($tekPipes[0], (string) json_encode($tekGirdi, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
        fclose($tekPipes[0]);
        $tekJs = json_decode((string) stream_get_contents($tekPipes[1]), true);
        fclose($tekPipes[1]);
        fclose($tekPipes[2]);
        proc_close($tekProc);
    }
    $tekPhp = array_map(static fn (array $v): array => [sayi_son_sozcuk($v[0]), ek($v[0], $v[1]), ekli($v[0], $v[1])], $tekVakalar);
    $tekFark = [];
    foreach ($tekPhp as $i => $p) {
        $js = $tekJs[$i] ?? null;
        if (is_float($tekVakalar[$i][0]) && is_array($js)) {
            [$p[2], $js[2]] = ['', '']; // ekli(): ham float metne çevrilişi dile göre farklı (1.0E+15 / 1000000000000000); biçimli metin verilir
        }
        if ($js !== $p) {
            $tekFark[] = var_export($tekVakalar[$i][0], true) . ' ' . $tekVakalar[$i][1] . ': PHP ' . json_encode($p, JSON_UNESCAPED_UNICODE)
                . ' / JS ' . json_encode($js, JSON_UNESCAPED_UNICODE);
        }
    }
    $eq('Calc.ek (calc-kit.js) = ek() (PHP): ' . count($tekVakalar) . ' vaka', [is_array($tekJs) ? count($tekJs) : -1, $tekFark], [count($tekVakalar), []]);
}

// ---------------------------------------------------------------- Kaynak: değişken sayının arkasına elle yazılmış ek yok
// Kalıp: PHP kapanış etiketi + "'si", ") . '\'si", JS ") + '\'si" (ek; ardından harf gelmez). "TL'yi" gibi birim ekleri kapsam dışı (önceki ") yok).
$tekKalip = <<<'RE'
/(?:\?>|\)\s*[.+]\s*)(?:'\\'|\\'|')(?:s?[ıiuü]d[ıiuü]r|[dt][ıiuü]r|s?[ıiuü](?:n[ıiuü]n?)?|n?[ıiuü]n|[dt][ae]n?|y?[ae]|y?l[ae])(?![\p{L}])/u
RE;
$tekIzinli = ['app/tools/kardagitimi/', 'assets/js/tools/kardagitimi.js']; // D4 C2-risk; başka ekibin dosyası (Aşama 3b raporu: açık konu)
$tekBulunan = [];
$tekDosyalar = array_merge(glob(APP_PATH . '/tools/*/views/*.php') ?: [], glob(APP_PATH . '/tools/*/*.php') ?: [], glob(ROOT_PATH . '/assets/js/tools/*.js') ?: []);
foreach ($tekDosyalar as $f) {
    $rel = substr($f, strlen(ROOT_PATH) + 1);
    foreach ($tekIzinli as $iz) {
        if (str_starts_with($rel, $iz)) {
            continue 2;
        }
    }
    foreach (file($f) ?: [] as $no => $satir) {
        if (preg_match('/^\s*(\/\/|\*|\/\*|#)/', $satir)) {
            continue;
        }
        if (preg_match_all($tekKalip, $satir, $m)) {
            foreach ($m[0] as $x) {
                $tekBulunan[] = $rel . ':' . ($no + 1) . ' ' . trim($x);
            }
        }
    }
}
$eq('C2-risk: araç kodunda değişken sayıya elle yazılmış ek yok (ek()/Calc.ek kullanılır)', $tekBulunan, []);
// Düzeltilen yerler yardımcıyı kullanıyor (örnekler; kalıp taramasının boş geçmesi tek başına yetmez)
$tekKullanim = static fn (string $rel, string $alt): bool => str_contains((string) @file_get_contents(ROOT_PATH . '/' . explode('#', $rel)[0]), $alt);
$eq('C2-risk: düzeltilen yerler ekli() / Calc.ekli kullanır', array_values(array_filter([
    'app/tools/issizlik/views/index.php' => "ekli(Num::format((float) \$p['tavanOrani']), 'si')",
    'app/tools/memurmaasi/views/index.php' => "'si')) ?> kendiliğinden",
    'app/tools/emlakci/views/index.php' => "ekli(Num::format(\$p['emlak_komisyon_satis_azami']), 'si')",
    'app/tools/smmmucret/Calculator.php' => "ekli(Num::format(\$p['smmm_spk_asan_saat_orani']), 'si')",
    'assets/js/tools/smmmucret.js' => "C.ekli(nf(p.smmm_spk_asan_saat_orani), 'si')",
    'app/tools/ymmtasdik/Calculator.php' => "ekli(\$pc(\$p['ymm_gayrifaal_asgari_orani']), 'sinin')",
    'assets/js/tools/ymmtasdik.js' => "C.ekli(pc(p.ymm_kdv_raporsuz_orani), 'sini')",
    'app/tools/ymmtasdik/views/index.php' => "ekli(Num::format(\$p['ymm_hasilat_esasi_orani']), 'si')",
    'app/tools/kirageliri/views/index.php' => "ekli(App\\Core\\Num::format(\$p['stopajOran']), 'si')",
    'app/tools/icramasrafi/views/index.php' => "ekli(Num::format(\$p['mts_yuzde']), 'si')",
    'app/tools/noter/views/index.php' => "ekli(Num::format(\$u['oran']), 'si')",
    'app/tools/mtv/Calculator.php' => "ekli(self::n(\$oran), 'si')",
    'assets/js/tools/mtv.js' => "window.Calc.ekli(n(oran), 'si')",
    'app/tools/mtv/views/index.php' => "'sini')) ?> aşarsa",
    'app/tools/davaharci/views/index.php' => "ekli('1/' . Num::format(\$p['pesin_bolen']), 'si')",
    'app/tools/harcirah/views/index.php' => "ekli(Num::format(\$p['konaklama'][2][1] ?? 0), 'si')",
    'app/tools/kredi/views/index.php' => "ekli(Num::format(\$p['tahsisBinde']), 'sini')",
    'app/tools/kisacalisma/views/index.php' => "ekli(Num::format(\$p['tavanOrani']), 'si')",
    'app/tools/vergitecil/views/index.php' => "ekli(\$sayi(\$p['teminatOrani']), 'si')",
    'app/tools/kredi/views/index.php#2' => "ekli(Num::format(\$p['tahsisBinde']), 'sidir')",
    'app/tools/gumruk/Calculator.php' => "ekli(Num::format(\$r['ilac_orani']), 'dir')",
    'assets/js/tools/gumruk.js' => "C.ekli(C.fmt(r.ilac_orani), 'dir')",
], static fn (string $alt, string $rel): bool => !$tekKullanim($rel, $alt), ARRAY_FILTER_USE_BOTH)), []);

// Değer değişince ek de değişir (ör. emlak komisyonu %4'ten %2'ye, işsizlik tavanı %80'den %60'a, kısa çalışma %150'den %140'a)
$eq('C2-risk: değer değişince ek kendiliğinden uyar', [
    '%' . ekli(App\Core\Num::format(2.0), 'si'), '%' . ekli(App\Core\Num::format(60.0), 'si'), '%' . ekli(App\Core\Num::format(140.0), 'si'),
    '%' . ekli(App\Core\Num::format(12.5), 'si'), 'binde ' . ekli(App\Core\Num::format(6.0), 'sini'), ekli('1/' . App\Core\Num::format(3.0), 'si'),
], ["%2'si", "%60'ı", "%140'ı", "%12,5'i", "binde 6'sını", "1/3'i"]);
