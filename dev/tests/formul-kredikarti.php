<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: kredikarti (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/kredikarti/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/kredikarti.php) formül yayındayken aynen geçer.
 *  3. 900 rastgele girdide (TCMB / banka oranı, limitten / elle asgari, tablo varyantları, dilim ve tarih kenarları, boş / geçersiz alanlar) + form
 *     girdilerinde formülle hesap = koddaki hesap, serialize ile bit düzeyinde (hata metni ve alan kodu dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü.
 */


use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Kredikarti\Calculator as Kk;

$fxM = 'kredikarti';
// --- Ortak: formülü test veritabanında yayına al (koddaki formul.json), sonunda eski durumuna döndür
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
// Plan/Kayıt nesneleri JSON biçimine (JS ile aynı): {"sutunlar": […], "satirlar": […]}
$fxJson = static fn (mixed $v): mixed => json_decode((string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION), true);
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
// −0 → 0 (dil −0'ı 0 yapar; ekranda fark yok — kabul ölçütü "±0 hariç"); ayrıca sayılır
$fxZ = static function (mixed $v) use (&$fxZ): mixed {
    return is_array($v) ? array_map($fxZ, $v) : (is_float($v) && $v == 0.0 ? 0.0 : $v);
};
// Formül = kod, serialize (bit düzeyinde; float/int farkı dahil) ile; $hesaplar[i] Calculator çağrısı, $fgirdi[i] formüle giden girdi
$fxKarsilastir = static function (array $hesaplar, array $fgirdi) use ($fxM, $fxIkiYol, $fxKarsilar, $fxZ, $eq): void {
    $fark = [];
    $kar = 0;
    $sifir = 0;
    $n = count($hesaplar);
    foreach ($hesaplar as $i => $h) {
        [$a, $b] = $fxIkiYol($h);
        if (serialize($fxZ($a)) !== serialize($fxZ($b))) {
            $fark[] = [$fgirdi[$i] ?? null, $a, $b];
        } elseif (serialize($a) !== serialize($b)) {
            $sifir++;
        }
        $kar += isset($fgirdi[$i]) && $fxKarsilar($fgirdi[$i]) ? 1 : 0;
    }
    $eq("formül-{$fxM}: {$n} rastgele girdide formül = koddaki hesap", array_slice($fark, 0, 2), []);
    $eq("formül-{$fxM}: formül girdilerin çoğunu kendisi karşılar", $kar >= (int) (count($fgirdi) * 0.9), true);
    echo "BİLGİ: formül-{$fxM}: {$n} rastgele girdi, " . count($fgirdi) . " tanesi formüle ulaştı, {$kar} tanesini formül karşıladı (gerisi yedek hesaba düştü), fark " . count($fark) . ", yalnız işaretli sıfır farkı {$sifir}.\n";
};
// JS (node) eşitliği: aynı formül girdilerinde Formul.calistir = Tanim::calistir (bit düzeyinde) + testler
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $fxJson, $eq): void {
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param, $fxJson): array {
        try {
            return ['ciktilar' => $fxJson(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'])];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $fxJson($r['ciktilar'])], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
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
    $eq("formül-{$fxM}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', array_slice($fark, 0, 1), []);
};
// Bütçe ölçümü: verilen (gerçekçi en kötü) girdilerde işlem sayısı ve süre; bütçenin %60'ını aşmamalı
$fxButce = static function (array $girdiler) use ($fxM, $fxDerli, $eq): void {
    $enCok = 0;
    $sure = 0.0;
    foreach ($girdiler as $g) {
        $t0 = microtime(true);
        $r = Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku']);
        $sure = max($sure, microtime(true) - $t0);
        $enCok = max($enCok, $r['islem']);
    }
    $oran = $enCok / $fxDerli['butce'] * 100;
    $eq("formül-{$fxM}: en kötü girdi bütçenin %60'ı içinde", $oran <= 60, true);
    echo "BİLGİ: formül-{$fxM}: bütçe — en kötü girdi {$enCok} işlem / " . $fxDerli['butce'] . ' (%' . round($oran, 1) . '), PHP süre ' . round($sure * 1000, 1) . " ms.\n";
};
$fxSonDurum = static function () use ($fxM, $fxOnce, $fxOnceSurum, $fxDb, $eq): void {
    $fxSon = Depo::formul($fxM);
    $eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
        [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
};


try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/kredikarti.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261211);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $pV = Kk::parametreler(static fn (string $k, string $v): string => $v);
    $pler = [$pV, $pV, [
        'oran' => array_merge($pV['oran'], [['2027-01-01', 25000.0, 150000.0, 3.0, 3.3, 3.5, 3.8, 4.0, 4.3], ['2027-01-15', 25000.0, 150000.0, 2.9, 3.2, 3.4, 3.7, 3.9, 4.2]]),
        'asgari' => array_merge($pV['asgari'], [['2026-12-15', [[80000.0, 25.0], [null, 35.0]]], ['2026-12-15', [[90000.0, 22.0], [150000.0, 28.0], [null, 38.0]]]]),
    ]];
    $sn = static fn (?float $x): float => $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    $sut = ['yururluk', 'alt', 'ust', 'akdi1', 'gecikme1', 'akdi2', 'gecikme2', 'akdi3', 'gecikme3'];
    $hesaplar = [];
    $fgirdi = [];
    for ($i = 0; $i < 900; $i++) {
        $p = $sec($pler);
        $vergi = $sec([['kkdf' => 15.0, 'bsmv' => 15.0], ['kkdf' => 0.0, 'bsmv' => 5.0]]);
        $borc = match ($R(0, 12)) {
            0 => $sec([null, NAN, 0.0, 0.01, 0.009, 1e11, 1e11 + 1, 29999.99, 30000.0, 180000.0, 180000.01, 25000.0, 150000.0]),
            default => $R(1, 50000000) / 100,
        };
        $odeme = match ($R(0, 6)) {
            0 => null,
            1 => $sec([-1.0, NAN, 0.0, 1e11 + 1]),
            2 => is_float($borc) && is_finite($borc) ? $borc : 100.0,
            default => $R(0, 50000000) / 100,
        };
        $kesim = $R(0, 15) ? $d('2025-12-01')->modify('+' . $R(0, 500) . ' days')->format('Y-m-d') : $sec(['', '2026-02-30', '26.11.2026', '2025-12-31', '2026-01-01', '2026-11-18', '2026-11-19', '2026-12-01', '2026-12-15']);
        $gun = static fn () => $R(0, 12) ? (float) $R(0, 62) : $sec([null, NAN, 63.0, -1.0, 10.5, 62.0, 0.0]);
        $g1 = $gun();
        $g2 = $gun();
        $mod = $R(0, 3) ? 'tcmb' : 'ozel';
        $akdi = $R(0, 10) ? $R(0, 2000) / 100 : $sec([null, NAN, 20.01, -0.1]);
        $gec = $R(0, 10) ? $R(0, 2000) / 100 : $sec([null, NAN, 20.01, -0.1]);
        $asgari = $R(0, 2) ? null : ($R(0, 10) ? $R(0, 10000) / 100 : $sec([NAN, 100.5, -1.0]));
        $limit = $R(0, 10) ? $sec([$R(100, 50000000) / 100, 50000.0, 50000.01, 100000.0, 100000.01, 200000.0, 200000.01]) : $sec([null, NAN, 0.5, 1e11 + 1]);
        $g = ['borc' => $borc, 'limit' => $limit, 'odeme' => $odeme, 'kesim' => $kesim, 'gun1' => $g1, 'gun2' => $g2, 'mod' => $mod, 'akdi' => $akdi, 'gecikme' => $gec, 'asgari' => $asgari];
        $hesaplar[] = static fn () => Kk::hesapla($g, $p, $vergi);
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $kesim);
        $dl = [];
        foreach ($p['asgari'] as $j => [$t, $rows]) {
            foreach ($rows as [$u, $o]) {
                $dl[] = ['grup' => (float) ($j + 1), 'yururluk' => $t, 'ust' => $u === null ? null : (float) $u, 'oran' => (float) $o];
            }
        }
        $fgirdi[] = ['borc' => $sn($borc), 'limit' => $sn($limit), 'odeme' => $sn($odeme ?? 0.0), 'kesim' => $kesim, 'kesim_gecerli' => $dt && $dt->format('Y-m-d') === $kesim ? 1.0 : 0.0,
            'gun1' => $sn($g1), 'gun2' => $sn($g2), 'mod' => $mod, 'akdi' => $sn($akdi), 'gecikme' => $sn($gec), 'asgari_otomatik' => $asgari === null ? 1.0 : 0.0, 'asgari' => $sn($asgari),
            'kkdf' => $vergi['kkdf'], 'bsmv' => $vergi['bsmv'], 'oranlar' => array_map(static fn (array $r): array => array_combine($sut, $r), $p['oran']), 'asgari_dilimleri' => $dl];
    }
    // Form yolu (sorgu): hata alanı formül doğrulamasının "alan" anahtarından
    foreach ([['borc' => '45.000,00', 'limit' => '120.000', 'odeme' => '10.000', 'kesim' => '2026-11-25'], ['borc' => '1000', 'kesim' => '2026-11-25'],
        ['borc' => '1000', 'kesim' => '2026-11-25', 'mod' => 'ozel', 'asgari' => '%20', 'akdi' => '3,1'], ['borc' => 'x', 'kesim' => '2026-11-25'],
        ['borc' => '1000', 'limit' => '5000', 'kesim' => '2025-11-25'], ['borc' => '1000', 'limit' => '5000', 'kesim' => '2026-12-05', 'gun1' => '70']] as $q) {
        $hesaplar[] = static fn () => Kk::sorgu($q, $pV, ['kkdf' => 15.0, 'bsmv' => 15.0], '2026-12-01');
    }
    // Denetim 3b-B: "Bankamın oranları" (ozel) kipinde formül çıktısı gerçekten kullanılır (yedeğe düşmez, günlüğe yazılmaz).
    // İşaretli sürüm: 'fazla' çıktısı sabit 12345 — yalnız formül yolu bu değeri verebilir.
    $kkLog = static function (): int {
        $n = 0;
        foreach (glob(App\Core\Logger::dir() . '/app-*.log') ?: [] as $f) {
            $n += substr_count((string) file_get_contents($f), '"arac":"kredikarti"');
        }
        return $n;
    };
    $kkT = $fxDerli['kaynak'];
    foreach ($kkT['ciktilar'] as &$kkC) {
        if ($kkC['ad'] === 'fazla') {
            $kkC['formul'] = '12345';
        }
    }
    unset($kkC);
    $kkNo = Depo::yeniSurum($fxM, $fxM, Tanim::derle($kkT, Arac::izinliParametreler())['kaynak'], 'kredikarti ozel kip denetimi', [], 'test', 0);
    Depo::yayinla($fxId, $kkNo);
    Arac::flush();
    $kkLog0 = $kkLog();
    $kkCagri = Arac::$cagriSayisi;
    $kkOzel = Kk::hesapla(['borc' => 45000.0, 'limit' => null, 'odeme' => 0.0, 'kesim' => '2026-11-25', 'gun1' => 10.0, 'gun2' => 20.0, 'mod' => 'ozel', 'akdi' => 3.0,
        'gecikme' => 3.3, 'asgari' => 20.0], $pV, ['kkdf' => 15.0, 'bsmv' => 15.0]);
    $kkTcmb = Kk::hesapla(['borc' => 45000.0, 'limit' => 120000.0, 'odeme' => 10000.0, 'kesim' => '2026-11-25', 'gun1' => 10.0, 'gun2' => 20.0, 'mod' => 'tcmb', 'akdi' => null,
        'gecikme' => null, 'asgari' => null], $pV, ['kkdf' => 15.0, 'bsmv' => 15.0]);
    $eq("formül-{$fxM}: banka oranı kipinde formül çıktısı kullanılır (yedeğe düşmez; iki çağrı formüle ulaştı)", [Arac::$cagriSayisi - $kkCagri, $kkOzel['fazla'], $kkOzel['kaynak'], $kkOzel['akdi1']], [2, 12345.0, null, 450.0]);
    $eq("formül-{$fxM}: TCMB kipinde formül çıktısı kullanılır", [$kkTcmb['fazla'], $kkTcmb['kaynak']], [12345.0, '2026-01-01']);
    $eq("formül-{$fxM}: iki kipte de hata günlüğüne yazılmaz", $kkLog() - $kkLog0, 0);
    Depo::yayinla($fxId, $fxNo);
    $fxDb->delete('formul_surumleri', 'formul_id = ? AND surum_no = ?', [$fxId, $kkNo]);
    Arac::flush();
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs($fgirdi);
    $fxButce([$fgirdi[0], ['mod' => 'tcmb', 'asgari_otomatik' => 1.0, 'kesim' => '2027-06-01', 'kesim_gecerli' => 1.0, 'borc' => 45000.0, 'limit' => 120000.0,
        'gun1' => 10.0, 'gun2' => 20.0, 'odeme' => 0.0] + end($fgirdi)]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
