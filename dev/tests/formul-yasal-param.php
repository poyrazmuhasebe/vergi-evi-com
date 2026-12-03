<?php
declare(strict_types=1);

/**
 * Formüle gömülü yasal oranların Yıllık Parametreler'e taşınması (2026-12-02 temizlik turu; dalga 3b denetimi M1 / bulgu 2)
 * ve aynı turun kod düzeltmeleri (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. Taşınan her anahtar formül beyaz listesinde, settings satırı yokken meta.php varsayılanını verir ve koddaki formul.json'larda kullanılır.
 *  2. Parametre değişince koddaki formül (yayına alınmış) ile koddaki yedek hesap AYNI yeni sonucu verir; taban testleri param
 *     pinli olduğu için yayın kapısı engellenmez.
 *  3. kdvmatrah/toplukdv "-0" oran, smmmucret kuruş yuvarlaması, ortalamavade/proforma sınır aşımı, girdi kesilmesi tespiti.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Core\Settings;
use App\Core\Tax;

$ypDb = App\Core\Database::instance();
$ypAnahtarlar = [
    'erkenkapama' => ['erken_odeme_tazminat_esik' => '36', 'erken_odeme_tazminat_kisa' => '1', 'erken_odeme_tazminat_uzun' => '2'],
    'amortisman' => ['amortisman_azalan_azami_oran' => '50'],
    'binekoto' => ['amortisman_azalan_azami_oran' => '50'],
    'kirageliri' => ['kira_goturu_gider_orani' => '15'],
    'kardagitimi' => ['kira_goturu_gider_orani' => '15', 'kar_payi_istisna_orani' => '50', 'ttk_birinci_tertip_orani' => '5',
        'ttk_yedek_akce_siniri' => '20', 'ttk_ilk_kar_payi_orani' => '5', 'ttk_ikinci_tertip_orani' => '10'],
    'mtv' => ['mtv_kasko_payi_orani' => '5'],
    'gyzarar' => ['gecmis_yil_zarari_suresi' => '5'],
    'pismanlik' => ['pismanlik_odeme_suresi' => '15'],
    'harcirah' => ['harcirah_tam_gundelik_gun' => '90', 'harcirah_azalan_gundelik_pay' => '2', 'harcirah_azalan_gundelik_payda' => '3'],
    'veraset' => ['veraset_sabit_oran' => '1', 'veraset_taksit_sayisi' => '6'],
    'smmmucret' => ['smmm_sube_ilave_orani' => '20', 'smmm_sube_ilave_tavani' => '60', 'smmm_koop_uye_basamagi' => '50', 'smmm_koop_ilave_orani' => '10',
        'smmm_ilave_oranlari' => '[["coklukdv",10],["isyeri",25],["disticaret",10],["enflasyon",25],["teknokent",10]]'],
];
$ypIzinli = Arac::izinliParametreler();
$ypEksik = [];
foreach ($ypAnahtarlar as $modul => $ks) {
    $kaynak = (string) file_get_contents(APP_PATH . '/tools/' . $modul . '/formul.json');
    $kod = Arac::kodTanimi($modul);
    foreach ($ks as $k => $vars) {
        if (!in_array($k, $ypIzinli, true)) {
            $ypEksik[] = "$modul: $k beyaz listede yok";
        }
        if (Tax::metaDefault($k) !== $vars) {
            $ypEksik[] = "$modul: $k meta varsayılanı " . var_export(Tax::metaDefault($k), true);
        }
        if (!str_contains($kaynak, 'param.' . $k)) {
            $ypEksik[] = "$modul: formul.json param.$k kullanmıyor";
        }
        // Taban testlerinin hepsi bu anahtarı pinler (parametre değişince yayın kapısı engellenmez)
        foreach ($kod['testler'] ?? [] as $t) {
            if (!array_key_exists($k, (array) ($t['param'] ?? []))) {
                $ypEksik[] = "$modul: test '{$t['ad']}' $k pinlemiyor";
                break;
            }
        }
    }
}
$eq('yasal parametre: beyaz liste, meta varsayılanı, formülde kullanım, taban test pini', $ypEksik, []);

// settings satırı yokken Tax::get meta.php varsayılanını döndürür (kod eşitlemesi/migration öncesi kurulum)
$ypDb->delete('settings', 'skey = ?', ['erken_odeme_tazminat_uzun']);
Settings::flush();
Tax::flush();
$eq('yasal parametre: satır yokken meta varsayılanı', [Tax::get('erken_odeme_tazminat_uzun'), Tax::sayiParam('erken_odeme_tazminat_uzun', 9.0)], ['2', 2.0]);

// --- Parametre değişince formül = kod (yeni değerle). Koddaki formul.json'u yayına al, sonunda eski durumuna döndür.
$ypYayinla = static function (string $m): callable {
    $once = Depo::formul($m);
    $onceSurum = $once !== null && $once['yayindaki_surum'] !== null ? (int) $once['yayindaki_surum'] : null;
    $derli = Tanim::derle(Arac::kodTanimi($m), Arac::izinliParametreler());
    $no = Depo::yeniSurum($m, $m, $derli['kaynak'], 'yasal param testi', Tanim::testler($derli, [Arac::class, 'paramOku']), 'test', 0);
    $id = (int) Depo::formul($m)['id'];
    Depo::yayinla($id, $no);
    Arac::flush();
    return static function () use ($m, $id, $no, $once, $onceSurum): void {
        $db = App\Core\Database::instance();
        $onceSurum !== null ? Depo::yayinla($id, $onceSurum) : Depo::kapat($id);
        $db->delete('formul_surumleri', 'formul_id = ? AND surum_no = ?', [$id, $no]);
        if ($once === null) {
            $db->delete('formuller', 'id = ?', [$id]);
        }
        Arac::flush();
    };
};
$ypIki = static function (callable $f): array {
    $s = static function () use ($f): mixed {
        try {
            return $f();
        } catch (InvalidArgumentException $e) {
            return 'HATA: ' . $e->getMessage();
        }
    };
    Arac::kodYolunaZorla(false);
    $a = $s();
    Arac::kodYolunaZorla(true);
    $b = $s();
    Arac::kodYolunaZorla(false);
    return [$a, $b];
};
$ypParam = static function (array $kv): void {
    foreach ($kv as $k => $v) {
        Settings::set($k, (string) $v);
    }
    Settings::flush();
    Tax::flush();
};
$ypTemizle = static function (array $ks) use ($ypDb): void {
    foreach ($ks as $k) {
        $ypDb->delete('settings', 'skey = ?', [$k]);
    }
    Settings::flush();
    Tax::flush();
};
$ypDurum = [];
$ypSenaryo = static function (string $ad, string $m, array $kv, callable $hesap, callable $ozet) use ($ypYayinla, $ypIki, $ypParam, $ypTemizle, &$ypDurum): void {
    $geri = $ypYayinla($m);
    try {
        [$a0] = $ypIki($hesap);
        $ypParam($kv);
        [$a1, $b1] = $ypIki($hesap);
        $ypDurum[$ad] = [
            'formül = kod (yeni değer)' => serialize($ozet($a1)) === serialize($ozet($b1)),
            'sonuç değişti' => serialize($ozet($a0)) !== serialize($ozet($a1)),
            'yeni' => $ozet($a1),
        ];
    } finally {
        $ypTemizle(array_keys($kv));
        $geri();
    }
};

$ypSenaryo('erkenkapama tazminat %2 → %3', 'erkenkapama', ['erken_odeme_tazminat_uzun' => '3'],
    static fn () => App\Tools\Erkenkapama\Calculator::hesapla(2000000, 2.5, 120, 24, 0, 'konut', true, 'sabit', true, 15, 15),
    static fn ($r) => is_array($r) ? [$r['tazminatOran'], $r['tazminat'], $r['kapama']] : $r);
$ypSenaryo('amortisman azalan %50 → %40', 'amortisman', ['amortisman_azalan_azami_oran' => '40'],
    static fn () => App\Tools\Amortisman\Calculator::tablo(90000, 3, 'azalan'),
    static fn ($r) => is_array($r) ? array_map(static fn ($x) => is_array($x) ? array_values(array_filter($x, 'is_float')) : $x, $r['rows'] ?? $r) : $r);
$ypSenaryo('gyzarar süre 5 → 6', 'gyzarar', ['gecmis_yil_zarari_suresi' => '6'],
    static fn () => App\Tools\Gyzarar\Calculator::hesapla(2026, 1000000, [['yil' => 2021, 'zarar' => 400000, 'kullanilan' => 0], ['yil' => 2022, 'zarar' => 300000, 'kullanilan' => 0]]),
    static fn ($r) => is_array($r) ? [$r['matrah'], $r['mahsup'], array_column($r['rows'], 'sonYil')] : $r);
$ypSenaryo('veraset sabit %1 → %2, 6 → 4 taksit', 'veraset', ['veraset_sabit_oran' => '2', 'veraset_taksit_sayisi' => '4'],
    static fn () => App\Tools\Veraset\Calculator::hesapla('veraset', 'fer', 12000000, 0, true, App\Tools\Veraset\Calculator::params()),
    static fn ($r) => is_array($r) ? [$r['vergi'], $r['taksit'], $r['sonTaksit']] : $r);
$ypSenaryo('smmmucret şube %20 → %25, çoklu KDV %10 → %15', 'smmmucret',
    ['smmm_sube_ilave_orani' => '25', 'smmm_ilave_oranlari' => '[["coklukdv",15],["isyeri",25],["disticaret",10],["enflasyon",25],["teknokent",10]]'],
    static fn () => App\Tools\Smmmucret\Calculator::hesap('İstanbul', 'bilanco_ltd_hizmet', 1, 1, 0, ['coklukdv']),
    static fn ($r) => is_array($r) ? [$r['ilaveOran'], $r['aylik'], $r['brut'], $r['kdv'], $r['ilaveler']] : $r);
$eq('yasal parametre: değişince formül = kod ve sonuç değişir', array_map(static fn ($x) => [$x['formül = kod (yeni değer)'], $x['sonuç değişti']], $ypDurum),
    array_map(static fn () => [true, true], $ypDurum));
$near('yasal parametre: erkenkapama %3 tazminat', $ypDurum['erkenkapama tazminat %2 → %3']['yeni'][0] ?? null, 3);
$near('yasal parametre: smmmucret yeni oranlar (15 + 25 = %40)', $ypDurum['smmmucret şube %20 → %25, çoklu KDV %10 → %15']['yeni'][0] ?? null, 40);

// --- Madde 1: "-0" oran (yedek yol): kdvmatrah 500 yerine anlamlı hata; toplukdv tek %0 grubu
Arac::kodYolunaZorla(true);
$eq('kdvmatrah -0 ve 0 oran: bölmeden önce doğrulama', $err(static fn () => App\Tools\Kdvmatrah\Calculator::split2(100.0, 0.0, -0.0, 0.0)), 'KDV oranları birbirinden farklı olmalı.');
$eq('kdvmatrah 0 ve 0 oran', $err(static fn () => App\Tools\Kdvmatrah\Calculator::split2(100.0, 0.0, 0.0, 0.0)), 'KDV oranları birbirinden farklı olmalı.');
$tkd = App\Tools\Toplukdv\Calculator::hesapla("A;100;%0\nB;200;%-0\nC;300;-0", 'haric', 20.0, true);
$eq('toplukdv -0 oran tek grup', [count($tkd['gruplar'] ?? []), array_values(array_map(static fn ($g) => $g['adet'], $tkd['gruplar'] ?? []))], [1, [3]]);
Arac::kodYolunaZorla(false);

// --- Madde 2: smmmucret satır bazında kuruş (brüt + KDV = aylık; formül = kod)
[$sma, $smb] = $ypIki(static fn () => App\Tools\Smmmucret\Calculator::hesap('Ankara', 'bilanco_ltd_hizmet', 0, 0, 0, ['disticaret'], ['ilce'], true, null, 20.0, 20.0));
$eq('smmmucret kuruş: formül = kod', serialize($sma), serialize($smb));
$eq('smmmucret kuruş: brüt/KDV kuruşta, toplam korunur', [$sma['aylik'], $sma['brut'], $sma['kdv'], round($sma['brut'] + $sma['kdv'], 2) === $sma['aylik']], [2974.95, 2479.13, 495.82, true]);

// --- Madde 3: sınırı aşan satır sessizce kesilmez
$eq('ortalamavade 201 satır: açık hata', $err(static fn () => App\Tools\Ortalamavade\Calculator::satirlar(array_fill(0, 201, '100'), array_fill(0, 201, '2026-12-31'))),
    App\Tools\Ortalamavade\Calculator::AZAMI_HATA);

// --- Madde 4: girdi kesilmesi tespiti (max_input_vars / dizi sınırı)
$eq('girdi kesilmesi: normal form', App\Controllers\ToolController::girdiKesildi(['tutar' => array_fill(0, 200, '1'), 'vade' => array_fill(0, 200, '2026-01-01')]), false);
$eq('girdi kesilmesi: dizi sınırı', App\Controllers\ToolController::girdiKesildi(['tutar' => array_fill(0, 301, '1')]), true);
$eq('girdi kesilmesi: max_input_vars', App\Controllers\ToolController::girdiKesildi(['a' => array_fill(0, 250, '1'), 'b' => array_fill(0, 250, '1'), 'c' => array_fill(0, 250, '1'),
    'd' => array_fill(0, 250, '1')]), (int) ini_get('max_input_vars') <= 1000);

// --- Y1 denetimi B (M2): binekoto amortOran çıktısı da parametreden (param 40, ömür 4, azalan → %40; formül = kod)
$ypBo = static function (): array {
    $in = ['yil' => '2026', 'muaf' => '', 'kiraya' => '', 'kira_tur' => 'aylik', 'ay_sayisi' => '12', 'gun' => '', 'kira_ay' => '1', 'kdv_orani' => '20',
        'kdv_istisna' => '', 'edinim' => '2026-01-10', 'vergi' => 'gider', 'ikinci_el' => '', 'omur' => '4', 'yontem' => 'azalan', 'kira' => '',
        'maliyet' => '2.000.000', 'otv' => '500.000', 'kdv' => '500.000', 'yakit' => '', 'bakim' => '', 'sigorta' => '', 'otopark' => '', 'otoyol' => '',
        'faiz' => '', 'diger' => '', 'mtv' => ''];
    return App\Tools\Binekoto\Calculator::form($in, App\Tools\Binekoto\Calculator::table(App\Tools\Binekoto\Calculator::defaultJson()), 70.0);
};
$ypGeriBo = $ypYayinla('binekoto');
try {
    $ypParam(['amortisman_azalan_azami_oran' => '40']);
    [$boA1, $boB1] = $ypIki($ypBo);
} finally {
    $ypTemizle(['amortisman_azalan_azami_oran']);
    $ypGeriBo();
}
$boOran = static fn (array $f): mixed => $f['sonuc']['amort']['oran'] ?? ($f['sonuc']['amort']['hesap']['oran'] ?? null);
$eq('binekoto amortOran param 40: formül = kod', serialize($boA1), serialize($boB1));
$near('binekoto amortOran param 40 → %40', $boOran($boA1), 40);
