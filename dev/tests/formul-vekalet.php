<?php
declare(strict_types=1);

/**
 * Formül eşitlik testi: vekalet (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz). Dava, kira, icra ve maktu iş tek tanımda; dilim genişlikli nispi ücret (liste girdisi + plan).
 *  1. app/tools/vekalet/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Araç testi (dev/tests/vekalet.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde formülle hesap = koddaki hesap, bit düzeyinde (serialize; yalnız −0 = 0; hata metni ve alan kodu dahil);
 *     form yolu (sorgu) iki yolda aynı.
 *  4. İşlem bütçesi ölçümü; node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;

$fxM = 'vekalet';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    if ($v instanceof Plan) {
        return ['sutunlar' => $v->sutunlar, 'satirlar' => $fxNorm($v->satirlar)];
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
$fxDb = App\Core\Database::instance();
$fxOnce = Depo::formul($fxM);
$fxOnceSurum = $fxOnce !== null && $fxOnce['yayindaki_surum'] !== null ? (int) $fxOnce['yayindaki_surum'] : null;
$fxDerli = Tanim::derle(Arac::kodTanimi($fxM), Arac::izinliParametreler());
$fxTestler = Tanim::testler($fxDerli, [Arac::class, 'paramOku']);
$eq("formül-{$fxM}: formul.json testleri", [count($fxTestler) >= 8, array_values(array_filter(array_map(static fn ($r) => $r['gecti'] ? null : $r['ad'] . ': ' . $r['mesaj'], $fxTestler)))], [true, []]);
$fxNo = Depo::yeniSurum($fxM, $fxM, $fxDerli['kaynak'], 'formul-' . $fxM . ' eşitlik testi', $fxTestler, 'test', 0);
$fxId = (int) Depo::formul($fxM)['id'];
Depo::yayinla($fxId, $fxNo);
$fxGeriAl = static function () use ($fxDb, $fxM, $fxId, $fxNo, $fxOnce, $fxOnceSurum): void {
    Arac::kodYolunaZorla(false);
    if ($fxOnceSurum !== null) {
        Depo::yayinla($fxId, $fxOnceSurum);
    } else {
        Depo::kapat($fxId);
    }
    $fxDb->delete('formul_surumleri', 'formul_id = ? AND surum_no = ?', [$fxId, $fxNo]);
    if ($fxOnce === null) {
        $fxDb->delete('formuller', 'id = ?', [$fxId]);
    }
    Arac::flush();
};
// İki yol: yayındaki formül ve koddaki (yedek) hesap; hata metni (ve kodu) dahil
$fxIkiYol = static function (callable $hesap): array {
    $sonuc = static function () use ($hesap): mixed {
        try {
            return $hesap();
        } catch (InvalidArgumentException $e) {
            return 'HATA[' . $e->getCode() . ']: ' . $e->getMessage();
        }
    };
    Arac::kodYolunaZorla(false);
    $a = $sonuc();
    Arac::kodYolunaZorla(true);
    $b = $sonuc();
    Arac::kodYolunaZorla(false);
    return [$a, $b];
};
// Formül bu girdiyi kendisi mi karşıladı (sonuç ya da doğrulama hatası), yoksa yedeğe mi düştü?
$fxKarsilar = static function (array $g) use ($fxM): bool {
    try {
        return Arac::calistir($fxM, $g) !== null;
    } catch (App\Core\Formul\DogrulamaHatasi) {
        return true;
    }
};
// İşlem bütçesi ölçümü: en çok işlem harcayan girdi (döngülü tanımda bütçe 500 000; %60 = 300 000 aşılmamalı)
$fxButce = static function (array $girdiler) use ($fxDerli, $fxM, $eq): void {
    $en = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        try {
            $t = microtime(true);
            $r = Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku']);
            $sure = max($sure, microtime(true) - $t);
            $en = max($en, $r['islem']);
        } catch (App\Core\Formul\Hata|App\Core\Formul\DogrulamaHatasi) {
            // doğrulama / sınır
        }
    }
    $eq("formül-{$fxM}: en kötü girdi bütçenin %60'ını aşmaz", $en <= (int) ($fxDerli['butce'] * 0.6), true);
    echo "BİLGİ: formül-{$fxM}: bütçe ölçümü — en çok {$en} işlem / " . $fxDerli['butce'] . ' (%' . round($en / $fxDerli['butce'] * 100, 1) . '), en uzun ' . round($sure * 1000, 1) . " ms.\n";
};
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (bit düzeyinde) + testler
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $eq): void {
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param, $fxNorm): array {
        try {
            return ['ciktilar' => $fxNorm(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'])];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $fxNorm($r['ciktilar'])], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
    $proc = @proc_open(['node', dirname(__DIR__) . '/formul-js-calistir.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $js = null;
    if (is_resource($proc)) {
        fwrite($pipes[0], (string) json_encode(['vektorler' => [], 'tanimlar' => [$fxM => ['tanim' => $fxDerli['kaynak'], 'param' => (object) $param,
            'girdiler' => $girdiler, 'izinli' => Arac::izinliParametreler()]]], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $js = proc_close($proc) === 0 ? json_decode((string) $out, true) : null;
    }
    if (!is_array($js)) {
        echo "BİLGİ: node bulunamadı; formül-{$fxM} JS eşitlik testi atlandı.\n";
        return;
    }
    $j = $js['tanimlar'][$fxM] ?? [];
    $eq("formül-{$fxM}: JS derleme + testler = PHP", [$j['derleme'] ?? null, $fxNorm($j['testler'] ?? null)], [null, $fxNorm($phpT)]);
    $fark = [];
    foreach ($php as $i => $r) {
        if ($fxNorm($j['sonuclar'][$i] ?? null) !== $fxNorm($r)) {
            $fark[] = [$girdiler[$i], $r, $j['sonuclar'][$i] ?? null];
        }
    }
    $eq("formül-{$fxM}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', array_slice($fark, 0, 2), []);
};
$fxSifir = static function (mixed $v) use (&$fxSifir): mixed {
    return is_array($v) ? array_map($fxSifir, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
};
use App\Tools\Vekalet\Calculator as Vk;

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/vekalet.php'; // araç testleri, formül açıkken
    })();
    mt_srand(20261203);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $tutarG = static fn (): ?float => match ($R(0, 9)) {
        0 => $sec([null, 0.0, -1.0, -0.0, NAN, INF, 0.005, 0.01, 1e12, 1e12 + 1, 1e15, 1e16, 5000.0, 10716.2, 78125.0, 78125.01, 56250.0, 800000.0, 24800000.0]),
        1, 2 => $R(1, 99999999) / 100,
        3 => (float) $R(1, 1000000000000),
        default => (float) $R(1, 5000000),
    };
    $adetG = static fn (int $ust): ?float => $R(0, 5) ? (float) $R(0, $ust) : $sec([null, -1.0, 0.0, 0.5, 1.5, 2.0, 100.0, 101.0, NAN, 1e20]);
    $vkT = Vk::tarifeler(Vk::varsayilanJson());
    $vkK = Vk::katsayilar('');
    $maktuAnahtar = array_keys(Vk::IKINCI_BOLUM + Vk::BIRINCI_BOLUM);
    // Panelden değişmiş tarife (kod doğrular): rastgele dilimler ve maktu tutarlar
    $rastTarife = static function () use ($R, $vkT, $maktuAnahtar): array {
        $n = $R(1, 12);
        $rows = [];
        for ($j = 0; $j < $n; $j++) {
            $rows[] = [$j === $n - 1 ? null : $R(1, 30000000) / $R(1, 7), $R(0, 400) / 10];
        }
        $t = $vkT[1];
        $t['nispi'] = $R(0, 9) ? $rows : [[1, 2]];
        $t['icra_esik'] = (float) $R(1, 200000);
        foreach ($maktuAnahtar as $k) {
            $t['maktu'][$k] = (float) $R(1, 200000);
        }
        return Vk::tarifeler(json_encode([$t]))[0];
    };
    $fxGirdiler = [];
    for ($i = 0; $i < 1500; $i++) {
        $kabul = $tutarG();
        $takip = $tutarG();
        $aylik = $tutarG();
        $t = $R(0, 4) ? $vkT[$R(0, 1)] : $rastTarife();
        $k = $R(0, 4) ? $vkK : ['erken' => $R(1, 100) / 100, 'odeme_suresi' => $R(1, 100) / 100, 'ust_kat' => (float) $R(1, 5)];
        $fxGirdiler[] = [[
            'tur' => $R(0, 25) ? $sec(array_keys(Vk::TURLER)) : $sec(['', 'x']),
            'mahkeme' => $R(0, 20) ? $sec($maktuAnahtar) : $sec(['', 'x']),
            'kira_tur' => $R(0, 15) ? $sec(array_keys(Vk::KIRA_TURLERI)) : $sec(['', 'x']),
            'kabul' => $R(0, 4) ? $kabul : 0.0, 'red' => $R(0, 2) ? 0.0 : $tutarG(), 'aylik' => $aylik,
            'eski_kira' => $R(0, 2) && $aylik !== null && is_finite($aylik) ? $aylik * $R(0, 110) / 100 : $tutarG(),
            'takip' => $takip, 'kesinlesen' => $R(0, 1) ? null : ($R(0, 2) && $takip !== null && is_finite($takip) ? $takip * $R(0, 110) / 100 : $tutarG()),
            'odeme' => (bool) $R(0, 1), 'tahliye' => !$R(0, 5), 'erken' => !$R(0, 3), 'maddi' => !$R(0, 3),
        ], $t, $k];
    }
    $fxHesap = static fn (array $g): Closure => static fn () => Vk::hesapla($g[0], $g[1], $g[2]);
    $fxGirdi = static fn (array $g): array => Vk::formulGirdisi($g[0], $g[1], $g[2]);
    foreach ([['tur' => 'dava', 'kabul' => '1.000.000'], ['tur' => 'icra', 'takip' => '300.000', 'odeme' => '1'], ['tur' => 'kira', 'mahkeme' => 'sulh_hukuk', 'aylik' => 'x'],
        ['tur' => 'maktu', 'mahkeme' => 'yok'], ['tur' => 'dava', 'tarih' => '2026-10-20', 'kabul' => '200.000', 'red' => '50.000']] as $q) {
        [$a, $b] = $fxIkiYol(static fn () => Vk::sorgu($q, $vkT, $vkK, '2026-12-02'));
        $eq("formül-{$fxM}: sorgu " . json_encode($q, JSON_UNESCAPED_UNICODE) . ' iki yolda aynı', $a, $b);
    }
    $fxN = count($fxGirdiler);
    $fxFark = [];
    $fxKar = 0;
    $fxFormulGirdi = [];
    foreach ($fxGirdiler as $g) {
        [$a, $b] = $fxIkiYol($fxHesap($g));
        if (serialize($fxSifir($a)) !== serialize($fxSifir($b))) { // serialize: tür ve anahtar sırası dahil bit düzeyinde (yalnız −0 = 0)
            $fxFark[] = [$g, $a, $b];
        }
        $fg = $fxGirdi($g);
        $fxFormulGirdi[] = $fg;
        $fxKar += $fxKarsilar($fg) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$fxN} rastgele girdide formül = koddaki hesap", array_slice($fxFark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $fxKar >= (int) ($fxN * 0.85), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele girdi, {$fxKar} tanesi formülle (gerisi yedek hesaba düştü), fark " . count($fxFark) . ".\n";
    // En kötü durum: 30 dilimli (kodun kabul ettiği en uzun) tarife, tutar ve red son dilimde
    $uzunT = $vkT[1];
    $uzunT['nispi'] = array_map(static fn (int $j): array => [$j === 29 ? null : 1000.0, 1.0], range(0, 29));
    $uzun = Vk::formulGirdisi(['tur' => 'dava', 'mahkeme' => 'asliye', 'kabul' => 1e12, 'red' => 1e12], Vk::tarifeler(json_encode([$uzunT]))[0], $vkK);
    $fxButce([...$fxFormulGirdi, $uzun]);
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
