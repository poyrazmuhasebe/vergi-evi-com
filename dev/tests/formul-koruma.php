<?php
declare(strict_types=1);

/**
 * Formül koruma (nöbet) testi — formüllü TÜM araçlar (dev/test-araclar.php yükler: $eq).
 * Her araç için test veritabanında iki "nöbetçi" sürüm yayına alınır ve sayfa (girdisiz GET + formdan doldurulmuş GET) üretilir:
 *   A) red:   her girdiyi reddeden doğrulama (yönetici kuralı sıkılaştırdı) → sayfa istisnasız/uyarısız açılmalı (HTTP 500 yok);
 *   B) kusur: çalışırken formül hatası veren doğrulama → koddaki hesaba düşmeli; HTML, formül kapalıyken üretilen HTML ile aynı.
 * Dolu GET'te nöbetin gerçekten formüle ulaştığı (Arac::$cagriSayisi) her araç için doğrulanır; formdan türetilen örnek girdi koddaki
 * ön doğrulamada kalan araçlara geçerli örnek verilir ($fkOrnek).
 * Sonunda yayın durumu eski hâline döner.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Core\Request;
use App\Core\Tools;

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$fkGetEski = $_GET;
$fkDb = App\Core\Database::instance();
$fkSayfa = static function (array $tool, array $get): array {
    $_GET = $get;
    $_SERVER['REQUEST_URI'] = '/araclar/' . $tool['slug'];
    $sorun = [];
    set_error_handler(static function (int $no, string $msg, string $file, int $line) use (&$sorun): bool {
        if (str_contains($msg, 'headers already sent') || str_contains($msg, 'Cannot modify header') || str_contains($msg, 'Cannot set response code')) {
            return true;
        }
        $sorun[] = $msg . ' (' . basename($file) . ':' . $line . ')';
        return true;
    });
    ob_start();
    try {
        App\Core\Tax::setPeriod(null);
        (new App\Controllers\ToolController())->show(new Request(), $tool);
    } catch (Throwable $e) {
        $sorun[] = get_class($e) . ': ' . $e->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
    }
    // Karşılaştırma için değişken parçalar: betik blokları (formül tanımı), CSRF, saat
    $html = (string) preg_replace(['#<script\b[^>]*>.*?</script>\s*#s', '#name="_csrf" value="[^"]*"#', '#\d{2}\.\d{2}\.\d{4} \d{2}:\d{2}#'], '', $html);
    return [$sorun, $html];
};
// Girdisiz sayfanın formundan örnek sorgu: dolu değerler korunur, boş metin alanına 1000, boş tarihe 2025-01-15
$fkForm = static function (string $html): array {
    $q = [];
    if (!preg_match('#<form class="tool-form".*?</form>#s', $html, $m)) {
        return $q;
    }
    // Dizi alanları (matrah[], tutar[] … — liste girdili araçlar): her öğe sırayla listeye eklenir; boş metin/tarih yalnız İLK satırda
    // doldurulur (yer tutucu örnek değeri varsa o, yoksa 1000 / 2025-01-15), diğer satırlar boş kalır (araçlar boş satırı atlar).
    $dizi = static function (array &$q, string $ad, string $deger): void {
        $k = substr($ad, 0, -2);
        $q[$k] = isset($q[$k]) && is_array($q[$k]) ? $q[$k] : [];
        $q[$k][] = $deger;
    };
    preg_match_all('#<input\b([^>]*)>#', $m[0], $ins);
    foreach ($ins[1] as $a) {
        if (!preg_match('/name="([^"]+)"/', $a, $n) || str_starts_with($n[1], '_')) {
            continue;
        }
        $tip = preg_match('/type="([^"]+)"/', $a, $t) ? $t[1] : 'text';
        $deger = preg_match('/value="([^"]*)"/', $a, $v) ? html_entity_decode($v[1], ENT_QUOTES) : '';
        $dizim = str_ends_with($n[1], '[]');
        if ($tip === 'radio' || $tip === 'checkbox') {
            if (str_contains($a, 'checked')) {
                $dizim ? $dizi($q, $n[1], $deger) : $q[$n[1]] = $deger;
            }
            continue;
        }
        if ($dizim) {
            $ilk = !isset($q[substr($n[1], 0, -2)]);
            if ($deger === '' && $ilk && $tip !== 'hidden') {
                $yer = preg_match('/placeholder="([^"]*)"/', $a, $y) ? html_entity_decode($y[1], ENT_QUOTES) : '';
                $yer = (string) preg_replace('/^(Örn\.|ör\.)\s*/u', '', $yer);
                $deger = $tip === 'date' ? '2025-01-15' : (preg_match('/^[\d.,]+$/', $yer) ? $yer : '1000');
            }
            $dizi($q, $n[1], $deger);
            continue;
        }
        $q[$n[1]] = $deger !== '' ? $deger : ($tip === 'date' ? '2025-01-15' : ($tip === 'hidden' ? '' : '1000'));
    }
    // Çok satırlı liste girdisi (yapıştırılan satırlar): boşsa yer tutucudaki örnek satırlar
    preg_match_all('#<textarea\b([^>]*)>(.*?)</textarea>#s', $m[0], $tas, PREG_SET_ORDER);
    foreach ($tas as $ta) {
        if (preg_match('/name="([^"]+)"/', $ta[1], $n) && !str_starts_with($n[1], '_')) {
            $deger = html_entity_decode($ta[2], ENT_QUOTES);
            if (trim($deger) === '' && preg_match('/placeholder="([^"]*)"/', $ta[1], $y)) {
                $deger = html_entity_decode($y[1], ENT_QUOTES | ENT_HTML5);
            }
            $q[$n[1]] = $deger;
        }
    }
    preg_match_all('#<select\b[^>]*name="([^"]+)"[^>]*>(.*?)</select>#s', $m[0], $ss, PREG_SET_ORDER);
    foreach ($ss as $s) {
        if (preg_match('#<option[^>]*value="([^"]*)"[^>]*selected#', $s[2], $o) || preg_match('#<option[^>]*value="([^"]*)"#', $s[2], $o)) {
            $v = html_entity_decode($o[1], ENT_QUOTES);
            str_ends_with($s[1], '[]') ? $dizi($q, $s[1], $v) : $q[$s[1]] = $v;
        }
    }
    return $q;
};

// Formdan türetilen örneğin (tarihler eşit, alanlar 1000) koddaki ön doğrulamada kaldığı araçlar için geçerli örnek
$fkOrnek = [
    'ihbar' => ['giris' => '2018-03-01', 'cikis' => '2025-06-30', 'brut' => '45.000', 'ekler' => '', 'kum' => '', 'hafta' => ''],
    'raporparasi' => ['tur' => 'hastalik', 'kazanc' => '60.000', 'prim' => '300', 'yatarak' => '0', 'ayakta' => '10', 'baslangic' => 'ayakta'],
    // Liste girdili araçlar (dizi alanları genel çıkarıcı da doldurur; bu örnekler geçerli değerle kesinleştirir)
    'proforma' => ['m' => ['2'], 'f' => ['1.250,00'], 'i' => [''], 'k' => ['20']],
    'toplukdv' => ['satirlar' => "Kalem 1\tTL 1.250,50\nKalem 2\t99,90\t%10"],
    'iskonto' => ['mod' => 'zincir', 'liste' => '1.000', 'oranlar' => '10+5'],
    'besdevlet' => ['katki' => '5.000', 'ay' => '1', 'sure' => '', 'devir' => ''],
    'amortisman' => ['tur' => '', 'maliyet' => '500.000'],
    'vergitecil' => ['oran' => ''],
    'degerlikonut' => ['deger_1' => '25.000.000'] + array_fill_keys(array_merge(...array_map(static fn (int $i): array => ['deger_' . $i, 'hisse_' . $i, 'onceki_' . $i], range(1, 6))), '')
        + ['hisse_1' => '', 'onceki_1' => ''],
    'yenidendegerleme' => ['brut1' => '200000', 'bir1' => '70000', 'aor1' => '5', 'giris1' => '2015'] + array_fill_keys(array_map(static fn (int $i): string => 'aor' . $i, range(2, 10)), ''),
    'mtv' => ['tur' => 'otomobil', 'motor' => 'icten', 'cc' => '1.598', 'model' => '2024', 'tescil' => '2024-05-10', 'deger' => '450.000'],
    'ortalamavade' => ['baz' => '2026-12-01', 'tutar' => ['1.000', '2.000'], 'vade' => ['2027-01-15', '2027-03-01']],
    'adat' => ['hareketler' => "01.01.2026;1000\n15.02.2026;;400", 'oran' => '36', 'kapanis' => '2026-03-31', 'esas' => '365'],
    'asgariiscilik' => ['oran1' => '', 'oran2' => '', 'oran3' => ''],
    // Kur tarihi bugünden gelir; fikstür (dev/tests/dovizcevirici-fikstur) dışına çıkmasın diye sabit tarih
    'dovizcevirici' => ['tarih' => '2025-12-31', 'tutar' => '1.000'],
    // Hizmet yılı 0–50 tamsayı, engelli çocuk ≤ çocuk sayısı; ay Temmuz (2026 katsayısı kayıtlı)
    'memurmaasi' => ['ay' => '7', 'hizmet' => '10', 'ec06' => '', 'ec6' => '', 'kumulatif' => ''],
];
$fkUlasmayan = [];
$fkModuller = array_map(static fn ($f) => basename(dirname($f)), glob(dirname(__DIR__, 2) . '/app/tools/*/formul.json') ?: []);
$fkRed = [];
$fkKusur = [];
foreach ($fkModuller as $m) {
    $tool = Tools::byModule($m);
    if (!$tool || (int) $tool['is_active'] !== 1) {
        continue;
    }
    $once = Depo::formul($m);
    $onceSurum = $once !== null && $once['yayindaki_surum'] !== null ? (int) $once['yayindaki_surum'] : null;
    $kaynak = Tanim::derle(Arac::kodTanimi($m), Arac::izinliParametreler())['kaynak'];
    // Formül kapalı (kod) sayfaları
    Arac::kodYolunaZorla(true);
    [, $bosHtml] = $fkSayfa($tool, []);
    $q = array_merge($fkForm($bosHtml), $fkOrnek[$m] ?? []);
    $kod = [$fkSayfa($tool, [])[1], $fkSayfa($tool, $q)[1]];
    Arac::kodYolunaZorla(false);
    $yeniler = [];
    foreach (['red' => ['kosul' => 'yanlış', 'mesaj' => 'NÖBET: yönetici kuralı reddetti.'], 'kusur' => ['kosul' => '1 / 0 = 1', 'mesaj' => 'olmamalı']] as $tur => $dog) {
        $t = $kaynak;
        array_unshift($t['dogrulamalar'], $dog);
        $no = Depo::yeniSurum($m, $m, Tanim::derle($t)['kaynak'], 'formul-koruma ' . $tur, [], 'test', 0);
        $yeniler[] = $no;
        Depo::yayinla((int) Depo::formul($m)['id'], $no);
        foreach ([[], $q] as $i => $get) {
            $cagriOnce = Arac::$cagriSayisi;
            [$sorun, $html] = $fkSayfa($tool, $get);
            if ($tur === 'kusur' && $i === 1 && Arac::$cagriSayisi === $cagriOnce) {
                $fkUlasmayan[] = $m;
                if (getenv('FORMUL_KORUMA_RAPOR')) { // teşhis: hangi örnek girdiyle formüle ulaşılamadı, sayfadaki hata
                    preg_match('#class="[^"]*(?:alert|hata)[^"]*"[^>]*>(.*?)</#s', $html, $hm);
                    echo 'ULAŞMAYAN ', $m, ': ', json_encode($get, JSON_UNESCAPED_UNICODE), ' → ', trim(strip_tags($hm[1] ?? '(hata yok)')), "\n";
                }
            }
            if ($tur === 'red' && $sorun !== []) {
                $fkRed[] = $m . ($i ? ' (dolu)' : ' (boş)') . ': ' . implode(' | ', $sorun);
            }
            if ($tur === 'kusur' && ($sorun !== [] || $html !== $kod[$i])) {
                $fkKusur[] = $m . ($i ? ' (dolu)' : ' (boş)') . ': ' . ($sorun ? implode(' | ', $sorun) : 'HTML koddaki hesaptan farklı');
            }
        }
    }
    // Eski duruma dön
    $id = (int) Depo::formul($m)['id'];
    if ($onceSurum !== null) {
        Depo::yayinla($id, $onceSurum);
    } else {
        Depo::kapat($id);
    }
    foreach ($yeniler as $no) {
        $fkDb->delete('formul_surumleri', 'formul_id = ? AND surum_no = ?', [$id, $no]);
    }
    if ($once === null) {
        $fkDb->delete('formuller', 'id = ?', [$id]);
    }
    Arac::flush();
}
$_GET = $fkGetEski;
$eq('formül koruma: ' . count($fkModuller) . ' araç, formül reddedince sayfa istisnasız', $fkRed, []);
$eq('formül koruma: kusur nöbeti her araçta formüle ulaşır (' . count($fkModuller) . '/' . count($fkModuller) . ')', $fkUlasmayan, []);
$eq('formül koruma: formül kusurunda koddaki hesap (HTML aynı)', $fkKusur, []);

// Kip koruması (denetim Y2-B m3): yayındaki formül kipten ÖNCEKİ sürümse (canlı main db6d98e'deki tanım) kip girdileri koddaki hesaba gider,
// eski türler eski formülle çalışır; sonuç koddaki hesapla aynı ve doğrulama hatası yok. git yoksa atlanır.
$fkEskiTanim = static function (string $m): ?array {
    $j = @shell_exec('git -C ' . escapeshellarg(ROOT_PATH) . ' show db6d98e:app/tools/' . $m . '/formul.json 2>/dev/null');
    $t = is_string($j) ? json_decode($j, true) : null;
    return is_array($t) ? $t : null;
};
$fkKip = [
    'borclanma' => static fn (): array => [App\Tools\Borclanma\Calculator::formulKipli(),
        App\Tools\Borclanma\Calculator::hesapla('yurtdisi', 1, 1800, 2000.0, 45.0, 1100.85, 8256.38),
        App\Tools\Borclanma\Calculator::hesapla('kismi', 1, 137, 3456.78, 39.0, 1100.85, 8256.38),
        App\Tools\Borclanma\Calculator::hesapla('dogum', 2, 720, 1100.85, 32.0, 1100.85, 8256.38)],
    'emeklimaasi' => static fn (): array => [App\Tools\Emeklimaasi\Calculator::formulKipli(),
        App\Tools\Emeklimaasi\Calculator::hesapla(7200, 40000.0, 2.0, 90.0, 23552.0, '4b'),
        App\Tools\Emeklimaasi\Calculator::hesapla(9000, 40000.0, 2.0, 90.0, 23552.0, '4a')],
    'maas' => static fn (): array => [App\Tools\Maas\Formulden::maasKipli(),
        App\Tools\Maas\Zam::hesapla(50000.0, 7, 'oran', 20.0, 0.0, App\Tools\Maas\Bordro::params())['ozet']],
];
foreach ($fkKip as $m => $fkHesap) {
    $t = $fkEskiTanim($m);
    if ($t === null) {
        echo "BİLGİ: formül koruma kip ({$m}): eski tanım okunamadı (git yok), atlandı.\n";
        continue;
    }
    $once = Depo::formul($m);
    $onceSurum = $once !== null && $once['yayindaki_surum'] !== null ? (int) $once['yayindaki_surum'] : null;
    $d = Tanim::derle($t, Arac::izinliParametreler());
    $no = Depo::yeniSurum($m, $m, $d['kaynak'], 'kip koruma testi (eski sürüm)', Tanim::testler($d, [Arac::class, 'paramOku']), 'test', 0);
    $id = (int) Depo::formul($m)['id'];
    try {
        Depo::yayinla($id, $no);
        Arac::flush();
        $fkCagri = Arac::$cagriSayisi;
        try {
            $a = $fkHesap();
        } catch (InvalidArgumentException $e) {
            $a = 'HATA: ' . $e->getMessage();
        }
        $eskiKullanildi = Arac::$cagriSayisi > $fkCagri;
        Arac::kodYolunaZorla(true);
        $b = $fkHesap();
        Arac::kodYolunaZorla(false);
        $eq("formül koruma kip ({$m}): eski sürüm yayında → kipli=hayır, sonuç = koddaki hesap, eski türler formülle",
            [is_array($a) ? $a[0] : $a, is_array($a) ? serialize(array_slice($a, 1)) : $a, $eskiKullanildi], [false, serialize(array_slice($b, 1)), $m !== 'maas']);
    } finally {
        Arac::kodYolunaZorla(false);
        if ($onceSurum !== null) {
            Depo::yayinla($id, $onceSurum);
        } else {
            Depo::kapat($id);
        }
        $fkDb->delete('formul_surumleri', 'formul_id = ? AND surum_no = ?', [$id, $no]);
        if ($once === null) {
            $fkDb->delete('formuller', 'id = ?', [$id]);
        }
        Arac::flush();
    }
}
