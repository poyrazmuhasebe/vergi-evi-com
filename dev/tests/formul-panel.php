<?php
declare(strict_types=1);

/**
 * Panel gidiş-dönüş testi (dev/test-araclar.php yükler: $eq). Formüllü TÜM araçların tanımı yönetim düzenleyicisinde (edit.php, alan
 * kipi) üretilir; formun alanları (şablon satırları hariç) bir POST gövdesi gibi okunur, FormulController'ın form çözümleyicisinden
 * geçirilip yeniden derlenir. Kaydedilen tanım özgün tanımla BİREBİR aynı olmalı: girdi kaynak/açıklama, doğrulama alanı, adım
 * açıklaması, çıktı etiketi, tablolar, testler dahil hiçbir anahtar düşmemeli (panelde "Kaydet" bilgiyi silmesin).
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Tanim;

$fpCoz = new ReflectionMethod(App\Controllers\Admin\FormulController::class, 'formdan');
// HTML formundan PHP'nin $_POST'una denk dizi (ad[alt][] biçimli adlar; <template> içi atlanır)
$fpPost = static function (string $html): array {
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    $xp = new DOMXPath($dom);
    $form = $xp->query('//form[@data-formul-form]')->item(0);
    $post = [];
    if (!$form) {
        return $post;
    }
    foreach ($xp->query('.//input|.//select|.//textarea', $form) as $el) {
        /** @var DOMElement $el */
        if ($xp->query('ancestor::template', $el)->length > 0 || !$el->hasAttribute('name')) {
            continue;
        }
        $ad = $el->getAttribute('name');
        $tip = strtolower($el->getAttribute('type'));
        if (in_array($tip, ['submit', 'button'], true) || (in_array($tip, ['checkbox', 'radio'], true) && !$el->hasAttribute('checked'))) {
            continue;
        }
        if ($el->nodeName === 'select') {
            $deger = null;
            foreach ($el->getElementsByTagName('option') as $o) {
                $deger ??= $o->getAttribute('value');
                if ($o->hasAttribute('selected')) {
                    $deger = $o->getAttribute('value');
                    break;
                }
            }
            $deger ??= '';
        } elseif ($el->nodeName === 'textarea') {
            $deger = $el->textContent;
        } else {
            $deger = $el->getAttribute('value');
        }
        if (preg_match('/^([a-z_]+)\[([a-z_]+)\]\[\]$/', $ad, $m)) {
            $post[$m[1]][$m[2]][] = $deger;
        } else {
            $post[$ad] = $deger;
        }
    }
    return $post;
};
$fpFark = [];
$fpSayi = 0;
// Koddaki tüm formul.json'lar + dalga 3a dil örnekleri (plan adımı, işlevler, liste girdisi, doğrulamada "sonra")
$fpTanimlar = [];
foreach (glob(dirname(__DIR__, 2) . '/app/tools/*/formul.json') ?: [] as $fpDosya) {
    $fpTanimlar[basename(dirname($fpDosya))] = [basename(dirname($fpDosya)), Arac::kodTanimi(basename(dirname($fpDosya)))];
}
foreach (json_decode((string) file_get_contents(__DIR__ . '/formul-dil-ornekler.json'), true) as $fpO) {
    $fpTanimlar['dil:' . $fpO['ad']] = ['kdv', $fpO['tanim']];
}
$fpDil = 0;
$fpEskiBicim = [];
$fpPlanli = 0;
$fpIslevli = 0;
foreach ($fpTanimlar as $fpAd => [$m, $fpT]) {
    $tool = App\Core\Tools::byModule($m);
    if (!$tool) {
        continue;
    }
    $kaynak = Tanim::derle($fpT, Arac::izinliParametreler())['kaynak'];
    $fpDil += str_starts_with((string) $fpAd, 'dil:') ? 1 : 0;
    set_error_handler(static fn (int $no, string $msg): bool => str_contains($msg, 'header') || str_contains($msg, 'session'));
    try {
        $html = App\Core\View::render('admin/formul/edit', ['tool' => $tool, 'modul' => $m, 'formul' => null, 'kaynak' => $kaynak, 'surumler' => [],
            'yayinda' => null, 'kodda' => true, 'param' => ['izinli' => [], 'deger' => (object) []], 'jsonMetin' => '{}']);
    } finally {
        restore_error_handler();
    }
    $fpGovde = $fpPost($html);
    $geri = Tanim::derle($fpCoz->invoke(null, $fpGovde), Arac::izinliParametreler())['kaynak'];
    $fpSayi++;
    // Plan ve işlevler okunur alanlarla (ham JSON metin kutusu yok); formun son alanı kesilme bekçisi
    if (str_contains($html, 'name="islevler"') || str_contains($html, 'name="adim[plan][]"') || array_key_last($fpGovde) !== 'form_tamam') {
        $fpEskiBicim[] = $fpAd;
    }
    $fpPlanli += isset($fpGovde['adim']['plan_satir']) && array_filter($fpGovde['adim']['plan_satir'], static fn ($x) => $x !== '') !== [] ? 1 : 0;
    $fpIslevli += isset($fpGovde['islev']['ad']) ? 1 : 0;
    if ($geri !== $kaynak) {
        $fark = [];
        foreach (array_unique(array_merge(array_keys($kaynak), array_keys($geri))) as $k) {
            if (($kaynak[$k] ?? null) !== ($geri[$k] ?? null)) {
                $fark[] = $k;
            }
        }
        $fpFark[$fpAd] = $fark;
    }
}
$eq("formül panel: {$fpSayi} tanım panelden kaydedilince birebir korunur (kaynak, açıklama, alan; plan, işlev, liste, sonra dahil)",
    [$fpSayi >= 40, $fpDil >= 5, $fpFark], [true, true, []]);
$eq('formül panel: plan adımları ve işlevler alan alan (ham JSON kutusu yok), form kesilme bekçisi son alan',
    [$fpEskiBicim, $fpPlanli >= 10, $fpIslevli >= 10], [[], true, true]);

// Eski biçim (plan JSON metni, islevler JSON) hâlâ okunur; kendine bağlı alt adım sonsuz döngü yapmaz
$fpEski = $fpCoz->invoke(null, ['adim' => ['ad' => ['p'], 'formul' => [''], 'aciklama' => [''], 'plan' => ['{"satir": "3", "adimlar": [{"ad": "x", "formul": "satır()"}]}']],
    'islevler' => '[{"ad": "f", "parametreler": ["a"], "sonuc": "a * 2"}]', 'testler' => '[]', 'form_tamam' => '1']);
$fpDongu = $fpCoz->invoke(null, ['adim' => ['anahtar' => ['k1'], 'ad' => ['p'], 'formul' => [''], 'aciklama' => [''], 'plan_satir' => ['2'], 'plan_dur' => ['']],
    'altadim' => ['sahip' => ['k1', 'k2'], 'anahtar' => ['k2', 'k2'], 'ad' => ['a', 'b'], 'formul' => ['1', '2'], 'aciklama' => ['', ''], 'plan_satir' => ['', ''], 'plan_dur' => ['', '']]]);
$eq('formül panel: eski biçim ve döngü koruması', [$fpEski['adimlar'][0]['plan']['satir'] ?? null, $fpEski['islevler'][0]['ad'] ?? null,
    array_column($fpDongu['adimlar'][0]['plan']['adimlar'] ?? [], 'ad')], ['3', 'f', ['a']]);

// Bordro işlevi kopyaları (ortak tanım yok — docs/panel/formul-sistemi.md §5): dört araçta birebir aynı olmalı; panel diğerlerini uyarır
$fpBordro = array_map(static function (string $m): ?string {
    foreach (Arac::kodTanimi($m)['islevler'] ?? [] as $f) {
        if (($f['ad'] ?? '') === 'bordro') {
            return json_encode($f, JSON_UNESCAPED_UNICODE);
        }
    }
    return null;
}, ['maas', 'nettenbrute', 'isverenmaliyeti', 'tatilmesai']);
$fpKopya = App\Controllers\Admin\FormulController::islevKopyalari('maas', Arac::kodTanimi('maas'));
$fpKopyaMod = array_column($fpKopya['bordro'] ?? [], 'ayni', 'modul');
$eq('formül panel: bordro işlevi 4 araçta aynı; düzenleyici kopyaları listeler', [count(array_unique($fpBordro)), $fpBordro[0] !== null,
    $fpKopyaMod['nettenbrute'] ?? null, $fpKopyaMod['isverenmaliyeti'] ?? null, $fpKopyaMod['tatilmesai'] ?? null, array_key_exists('huzurhakki', $fpKopyaMod)],
    [1, true, true, true, true, true]);

// Yayın reddi nedeni: kalan test, beklenen/gelen ve taban testinin açıklaması
$fpRed = App\Controllers\Admin\FormulController::redMesaji(2, [['ad' => 'Taban (kod): %50 sınırı', 'mesaj' => "'oran': beklenen 50, gelen 40"]]);
$eq('formül panel: yayın reddi nedeni açık', [str_contains($fpRed, "Taban (kod): %50 sınırı — 'oran': beklenen 50, gelen 40"), str_contains($fpRed, 'Yıllık Parametreler'),
    str_contains(App\Controllers\Admin\FormulController::redMesaji(2, [['ad' => 'Panel testi', 'mesaj' => 'x']]), 'Yıllık Parametreler')], [true, true, false]);
