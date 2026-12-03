<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: otv — ÖTV (87.03 otomobil sınıf/dilim seçimi, hibrit istisnası, asgari maktu ÖTV, ileri ve ters hesap,
 * şarj edilebilir hibrit boşlukları, sıçrama aralığı; 87.11 motosiklet) (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/otv/formul.json derlenir ve testleri geçer; test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/otv.php) formül yayındayken aynen geçer.
 *  3. Rastgele + kenar girdilerde (form) formülle hesap = koddaki hesap, bit düzeyinde (serialize; grup metni, dilimler ve hata metni dahil; yalnız −0/0).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü (en çok işlem).
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Core\Num;
use App\Tools\Otv\Calculator as Otv;

$fxM = 'otv';
$fxNorm = static function (mixed $v) use (&$fxNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    return is_array($v) ? array_map($fxNorm, $v) : $v;
};
$fxSifir = static function (mixed $v) use (&$fxSifir): mixed {
    if (is_float($v) && $v === 0.0) {
        return 0.0;
    }
    return is_array($v) ? array_map($fxSifir, $v) : $v;
};
$fxAnahtar = static fn (mixed $v): string => serialize($fxSifir($v));
$fxDb = App\Core\Database::instance();
$fxOnce = Depo::formul($fxM);
$fxOnceSurum = $fxOnce !== null && $fxOnce['yayindaki_surum'] !== null ? (int) $fxOnce['yayindaki_surum'] : null;
$fxDerli = Tanim::derle(Arac::kodTanimi($fxM), Arac::izinliParametreler());
$fxTestler = Tanim::testler($fxDerli, [Arac::class, 'paramOku']);
$eq("formül-{$fxM}: formul.json testleri", [count($fxTestler) >= 20, array_values(array_filter(array_map(static fn ($r) => $r['gecti'] ? null : $r['ad'] . ': ' . $r['mesaj'], $fxTestler)))], [true, []]);
$fxNo = Depo::yeniSurum($fxM, $fxM, $fxDerli['kaynak'], 'formul-' . $fxM . ' eşitlik testi', $fxTestler, 'test', 0);
$fxId = (int) Depo::formul($fxM)['id'];
Depo::yayinla($fxId, $fxNo);
Arac::flush();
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
$fxIkiYol = static function (callable $hesap): array {
    Arac::kodYolunaZorla(false);
    $a = $hesap();
    Arac::kodYolunaZorla(true);
    $b = $hesap();
    Arac::kodYolunaZorla(false);
    return [$a, $b];
};
$fxIslem = static function (array $girdiler) use ($fxDerli): int {
    $m = 0;
    foreach ($girdiler as $g) {
        try {
            $m = max($m, Tanim::calistir($fxDerli, $g, [Arac::class, 'paramOku'])['islem']);
        } catch (App\Core\Formul\Hata | App\Core\Formul\DogrulamaHatasi) {
        }
    }
    return $m;
};
$fxJs = static function (array $girdiler) use ($fxM, $fxDerli, $fxNorm, $eq): void {
    $girdiler = array_values(array_filter($girdiler, static fn (array $g): bool => json_encode($g) !== false));
    $param = Arac::cozulmusParametreler($fxDerli['parametreler']);
    $php = array_map(static function (array $g) use ($fxDerli, $param): array {
        try {
            return ['ciktilar' => json_decode((string) json_encode(Tanim::calistir($fxDerli, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar'], JSON_PRESERVE_ZERO_FRACTION), true)];
        } catch (App\Core\Formul\DogrulamaHatasi $e) {
            return ['dogrulama' => $e->getMessage()];
        } catch (App\Core\Formul\Hata $e) {
            return ['hata' => $e->getMessage()];
        }
    }, $girdiler);
    $phpT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti']], Tanim::testler($fxDerli, [Arac::class, 'paramOku']));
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
    $jsT = array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti']], $j['testler'] ?? []);
    $eq("formül-{$fxM}: JS derleme + testler = PHP", [$j['derleme'] ?? null, $jsT], [null, $phpT]);
    $fark = [];
    foreach ($php as $i => $r) {
        if ($fxNorm($j['sonuclar'][$i] ?? null) !== $fxNorm($r)) {
            $fark[] = [$girdiler[$i], $r, $j['sonuclar'][$i] ?? null];
        }
    }
    $eq("formül-{$fxM}: JS " . count($girdiler) . ' girdi = PHP (bit düzeyinde)', array_slice($fark, 0, 2), []);
};

try {
    $eq("formül-{$fxM}: yayında", Arac::etkin($fxM), true);
    (static function () use ($eq, $near, $err, $d, $tz): void {
        require __DIR__ . '/otv.php'; // mevcut araç testleri, formül açıkken
    })();
    $eq("formül-{$fxM}: yayında (araç testi sonrası)", Arac::etkin($fxM), true);

    mt_srand(20261202);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $kod = static fn (string $k, string $dv): string => $dv;
    // Parametre kümeleri: 2026 (asgari 100.000), 2027 (127.800), asgari kapalı, KDV %10 / %1, panelden değişmiş tarife ve motosiklet tarifesi
    $pp = [
        Otv::params($kod, new DateTimeImmutable('2026-12-02')),
        Otv::params($kod, new DateTimeImmutable('2027-03-01')),
        ['asgari' => 0.0] + Otv::params($kod, new DateTimeImmutable('2026-12-02')),
        ['kdv' => 10.0] + Otv::params($kod, new DateTimeImmutable('2026-12-02')),
        ['kdv' => 1.0, 'asgari' => 250000.0] + Otv::params($kod, new DateTimeImmutable('2026-12-02')),
        Otv::params(static fn (string $k, string $dv): string => match ($k) {
            'otv_tarife' => '{"icten":[{"cc":"1400","d":[["500000",60],[900000,"75.5"],[null,90]]},{"cc":2000,"d":[[1000000,150],[null,170]],"h":{"kw":"40","cc":1700,"d":[[1000000,60],[null,70]]}},{"cc":null,"d":[[null,250]]}],"phev":[{"cc":1500,"d":[[1000000,40],[null,70]]},{"cc":1700,"d":[[1000000,80]]},{"cc":1900,"d":[[1200000,90],[1500000,95]]}],"ev":[{"kw":100,"d":[[1000000,10],[null,40]]},{"kw":200,"d":[[1500000,30],[null,60]]},{"kw":null,"d":[[null,80]]}]}',
            'otv_tarife_motosiklet' => '{"icten":[[125,5],[250,8],[500,20],[null,40]],"ev":[[20,3],[50,10],[null,37]],"pedal":0}',
            default => $dv,
        }, new DateTimeImmutable('2026-12-02')),
    ];
    $eq("formül-{$fxM}: panel tarifesi geçerli (rastgele küme)", [Otv::gecerli($pp[5]['tarife']), $pp[5]['moto']['pedal']], [true, 0]);
    $tl = static fn (float $x): string => Num::format($x, 2);
    // Kenar fiyatlar: her tarifenin dilim sınırları ±0,01 ve sınırdaki anahtar teslim fiyatlar ±0,01
    $kenarlar = static function (array $p) use ($tl): array {
        $m = [];
        $f = [];
        $k = 1 + $p['kdv'] / 100;
        foreach (Otv::tarifeListesi($p) as $r) {
            if ($r['matrah_ust'] === null) {
                continue;
            }
            $u = $r['matrah_ust'];
            array_push($m, $u, $u + 0.01, $u - 0.01);
            foreach ([$r['oran'], $r['oran'] + 5] as $o) {
                $x = ($u + max($u * $o / 100, $p['asgari'])) * $k;
                array_push($f, $x, round($x, 2), round($x, 2) + 0.01, round($x, 2) - 0.01);
            }
        }
        foreach ([0.0, 0.01, 1.0, 100000.0, 127800.0, 250000.0] as $a) {
            array_push($m, $a, $a + 0.01, $a * 4, $a * 4 + 0.01, $a * 4 - 0.01);
            array_push($f, ($a + 0.01) * $k, $a * $k, $a * $k + 0.01, $a * 5 * $k);
        }
        return [array_values(array_filter($m, static fn (float $x): bool => $x >= 0)), array_values(array_filter($f, static fn (float $x): bool => $x >= 0))];
    };
    $kenar = array_map($kenarlar, $pp);
    $ccler = ['1.400', '1.401', '1.600', '1.601', '1.800', '1.801', '2.000', '2.001', '2.500', '2.501', '50', '49', '49,9', '10.000', '10.001', '20', '19', '3.000', '3.001',
        '250', '251', '125', '126', '500', '501', '1.500', '1.700', '1.900', '1.901', '0', '-5', '', '1,6', '2.0', '16', '1a', '1.598', '1.998'];
    $kwler = ['50', '50,01', '100', '100,01', '160', '160,01', '200', '200,01', '20', '20,01', '0', '0,01', '0,005', '2.000', '2.000,01', '500', '500,01', '40', '40,01', '', 'x', '-1'];
    $fxForm = [];
    for ($i = 0; $i < 2400; $i++) {
        $pi = $R(0, 9) < 6 ? $R(0, 1) : $R(2, 5);
        $p = $pp[$pi];
        [$km, $kf] = $kenar[$pi];
        $geri = $R(0, 1) === 1;
        $fiyat = match ($R(0, 9)) {
            0, 1, 2 => $tl($geri ? $sec($kf) : $sec($km)),
            3 => $sec(['', '0', '0,001', '-5', '1a', '1.000.000.000.000', '1.000.000.000.000,01', '10.000.000.000.000', '10.000.000.000.001', '1e5', '999.999.999.999.999.999']),
            4 => $tl((float) $R(1, 50000) + $R(0, 99) / 100),
            default => $tl((float) $R(10000, $geri ? 15000000 : 6000000) + $R(0, 99) / 100),
        };
        $q = ['yon' => $geri ? 'geri' : $sec(['ileri', 'ileri', 'x']), 'arac' => $sec(['otomobil', 'otomobil', 'motosiklet', 'x']),
            'tip' => $sec(['icten', 'hibrit', 'phev', 'ev', 'icten', 'hibrit', 'phev', 'x']), 'mtip' => $sec(['icten', 'ev', 'pedal', 'icten', 'hibrit']),
            'cc' => $R(0, 2) ? $sec($ccler) : (string) $R(1, 4000), 'kw' => $R(0, 2) ? $sec($kwler) : (string) $R(1, 300), 'fiyat' => $fiyat];
        foreach (['tip', 'mtip', 'cc', 'kw'] as $k) {
            if ($R(0, 12) === 0) {
                unset($q[$k]);
            }
        }
        $fxForm[] = [$q, $pi];
    }
    // Ters hesap gidiş-dönüş: ileri sonucunun anahtar teslim fiyatı (±0,01) geri hesaba
    foreach (array_slice($fxForm, 0, 900) as [$q, $pi]) {
        $f = Otv::form(['yon' => 'ileri'] + $q, $pp[$pi]);
        if ($f['sonuc'] !== null) {
            foreach ([0.0, 0.01, -0.01] as $e) {
                $fxForm[] = [['yon' => 'geri', 'fiyat' => $tl($f['sonuc']['toplam'] + $e)] + $q, $pi];
            }
        }
    }
    $fxN = count($fxForm);
    $fxFark = [];
    $fxSonuclu = 0;
    $fxHatalar = [];
    $fxFormulGirdi = [];
    foreach ($fxForm as [$q, $pi]) {
        [$a, $b] = $fxIkiYol(static fn () => Otv::form($q, $pp[$pi]));
        if ($fxAnahtar($a) !== $fxAnahtar($b)) {
            $fxFark[] = [$q, $pi, array_keys(array_filter($a, static fn ($v, $k) => $fxAnahtar($v) !== $fxAnahtar($b[$k] ?? null), ARRAY_FILTER_USE_BOTH)), $a, $b];
        }
        $fxSonuclu += $a['sonuc'] !== null ? 1 : 0;
        if ($a['hata'] !== null) {
            $fxHatalar[preg_replace('/[:].*$/su', '', (string) $a['hata'])] = true;
        }
        $in = $a['in'];
        $n = ['fiyat' => Num::parse($in['fiyat']), 'cc' => Num::parse($in['cc']), 'kw' => Num::parse($in['kw'])];
        if ($in['fiyat'] !== '' && !is_nan((float) $n['fiyat']) && !is_nan((float) $n['cc']) && !is_nan((float) $n['kw'])) {
            $fxFormulGirdi[] = Otv::formulGirdisi($in, $n, $pp[$pi]);
        }
    }
    $eq("formül-{$fxM}: {$fxN} rastgele + kenar girdide formül = koddaki hesap (serialize; grup, dilimler, hata metni dahil)", array_slice($fxFark, 0, 2), []);
    // Kapsama: tüm hata türleri ve yeterli sonuç
    $beklenen = [Otv::TIP_HATA, Otv::CC_HATA, Otv::CC_LITRE_HATA, Otv::KW_HATA, Otv::MOTO_CC_HATA, Otv::MOTO_CC_LITRE_HATA, Otv::MOTO_KW_HATA, Otv::BICIM_HATA,
        Otv::FIYAT_HATA, Otv::DUSUK_HATA, Otv::ARALIK_HATA, Otv::BOSLUK_CC_HATA, Otv::BOSLUK_MATRAH_HATA];
    $eq("formül-{$fxM}: kapsama (tüm hata türleri, ≥%40 sonuçlu)", [array_values(array_diff($beklenen, array_keys($fxHatalar))), $fxSonuclu >= $fxN * 0.4], [[], true]);
    // Formül gerçekten çalışıyor: sonuçlu girdilerde Arac::calistir null değil
    $fxCagri = Arac::$cagriSayisi;
    Otv::form(['tip' => 'icten', 'cc' => '1.598', 'fiyat' => '1.000.000'], $pp[0]);
    $eq("formül-{$fxM}: form formüle ulaşır", Arac::$cagriSayisi > $fxCagri, true);
    $fxEnCok = $fxIslem($fxFormulGirdi);
    $eq("formül-{$fxM}: bütçe (en çok işlem %60 altında)", $fxEnCok < (int) ($fxDerli['butce'] * 0.6), true);
    echo "BİLGİ: formül-{$fxM}: {$fxN} rastgele + kenar girdi, fark " . count($fxFark) . "; {$fxSonuclu} sonuçlu; " . count($fxFormulGirdi)
        . " formül girdisi; en çok {$fxEnCok} işlem / bütçe {$fxDerli['butce']}.\n";
    $fxJs($fxFormulGirdi);
} finally {
    $fxGeriAl();
}
$fxSon = Depo::formul($fxM);
$eq("formül-{$fxM}: test sonrası eski durum", [Arac::etkin($fxM), $fxSon === null ? null : $fxSon['yayindaki_surum'], $fxSon === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxSon['id']])],
    [$fxOnceSurum !== null, $fxOnce === null ? null : $fxOnce['yayindaki_surum'], $fxOnce === null ? null : (int) $fxDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fxOnce['id']])]);
