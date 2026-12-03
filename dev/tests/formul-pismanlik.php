<?php
declare(strict_types=1);

/**
 * Formül geçişi eşitlik testi: pismanlik (dev/test-araclar.php yükler: $eq, $near, $err, $d, $tz).
 *  1. app/tools/pismanlik/formul.json derlenir ve testleri geçer (12028 s. CK: 27.11.2026 öncesi / aynı gün / sonrası dönem başı vakaları dahil);
 *     test veritabanında yayına alınır (sonunda eski durumuna döner).
 *  2. Mevcut araç testi (dev/tests/pismanlik.php) formül yayındayken aynen geçer.
 *  3. 900 rastgele girdide (iki mod, VUK md. 18 kaydırması, 50 yıl sınırı, tarihçe varyantları, kenar durumları) + form girdilerinde formülle
 *     hesap = koddaki hesap, serialize ile bit düzeyinde (dönem satırları, erken ödeme bilgisi ve hata metni — son gün tarihi dahil).
 *  4. node varsa aynı formül girdilerinde JS (assets/js/formul.js) = PHP; bütçe ölçümü (600 aylık en uzun süre).
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Tanim;
use App\Tools\Gecikmezammi\Calculator as GzP;
use App\Tools\Pismanlik\Calculator as Pz;

$fxM = 'pismanlik';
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
        require __DIR__ . '/pismanlik.php'; // mevcut araç testleri, formül açıkken
    })();
    mt_srand(20261208);
    $R = static fn (int $a, int $b): int => mt_rand($a, $b);
    $sec = static fn (array $l): mixed => $l[mt_rand(0, count($l) - 1)];
    $pzR = GzP::rates();
    $pzEski = array_slice($pzR, 0, -1); // 12028 s. CK satırı eklenmeden önceki tarihçe
    $pzSonra = array_merge($pzR, [['2027-03-01', 2.9]]);
    $pzSik = array_merge($pzR, [['2026-12-05', 3.0], ['2026-12-20', 2.8], ['2027-01-03', 2.7], ['2027-03-01', 2.9]]); // bir ay içinde birden çok değişiklik
    $liste = static fn (array $rates): array => array_map(static fn (array $r): array => ['baslangic' => $r[0], 'oran' => (float) $r[1]], $rates);
    $taban = $d('2009-11-17');
    $hesaplar = [];
    $fgirdi = [];
    for ($i = 0; $i < 900; $i++) {
        $rates = $sec([$pzR, $pzR, $pzR, $pzEski, $pzSonra, $pzSik]);
        $mod = $R(0, 2) ? 'pismanlik' : 'faiz';
        $tutar = match ($R(0, 14)) {
            0 => $sec([0.0, -5.0, 0.01, 0.009, 1e13, 1e13 + 0.01, NAN, INF]),
            1 => $R(1, 999) * 1e9,
            default => $R(1, 100000000) / 100,
        };
        $vade = match ($R(0, 6)) {
            0 => $d($sec(['2009-11-17', '2009-11-18', '2009-11-19', '2025-10-12', '2025-10-13', '2026-10-25', '2026-10-26', '2026-10-27', '2026-11-26', '2026-01-31', '2024-01-29'])),
            1 => $taban->modify('-' . $R(1, 3000) . ' days'),
            default => $taban->modify('+' . $R(0, 6600) . ' days'),
        };
        if ($mod === 'pismanlik') {
            $beyan = $R(0, 12) ? $vade->modify('+' . $sec([$R(1, 60), $R(1, 900), $R(1, 20000)]) . ' days') : $vade->modify('-' . $R(0, 5) . ' days');
            $odeme = match ($R(0, 4)) {
                0, 1 => null,
                2 => $beyan->modify('+' . $R(0, 15) . ' days'),
                3 => $beyan->modify('+' . $R(14, 45) . ' days'),
                default => $beyan->modify('-' . $R(0, 3) . ' days'),
            };
            $hesaplar[] = static fn () => Pz::pismanlik($tutar, $vade, $beyan, $odeme, $rates);
            $y = (int) $beyan->format('Y');
            $fgirdi[] = ['mod' => 'pismanlik', 'tutar' => $tutar, 'vade' => $vade->format('Y-m-d'), 'beyan' => $beyan->format('Y-m-d'), 'odeme' => $odeme?->format('Y-m-d') ?? '',
                'bitis' => '', 'oranlar' => $liste($rates), 'tatiller' => array_map(static fn (string $t): array => ['tarih' => $t], Pz::tatilListesi($y, $y + 1))];
        } else {
            $bitis = match ($R(0, 6)) {
                0 => $vade->modify('-' . $R(0, 10) . ' days'),
                1 => $vade->modify('+' . $R(600, 700) . ' months'),
                2 => $vade->modify('+' . $R(1, 40) . ' days'),
                default => $vade->modify('+' . $R(1, 4000) . ' days'),
            };
            $bt = $sec(['tahakkuk', 'yargi', 'vazgecme', 'x']);
            $hesaplar[] = static fn () => Pz::gecikmeFaizi($tutar, $vade, $bitis, $bt, $rates);
            $fgirdi[] = ['mod' => 'faiz', 'tutar' => $tutar, 'vade' => $vade->format('Y-m-d'), 'beyan' => '', 'odeme' => '', 'bitis' => $bitis->format('Y-m-d'),
                'oranlar' => $liste($rates), 'tatiller' => []];
        }
    }
    // Form yolu (sorgu): koddaki ön denetim (tür, biçim) + formül
    $pzQ = ['mod' => 'pismanlik', 'tutar' => '100.000,00', 'vade' => '2026-10-26', 'beyan' => '2026-11-25', 'odeme' => '', 'bitis' => '', 'bitistur' => 'tahakkuk'];
    foreach ([[], ['odeme' => '2026-12-05'], ['odeme' => '2026-12-11'], ['odeme' => '2026-12-31'], ['mod' => 'faiz', 'vade' => '2026-09-26', 'bitis' => '2026-12-26'], ['mod' => 'x'],
        ['tutar' => 'abc'], ['beyan' => ''], ['odeme' => '2026-02-30'], ['mod' => 'faiz', 'bitistur' => 'x'], ['mod' => 'faiz', 'bitis' => ''], ['beyan' => '2026-03-06', 'vade' => '2026-02-26']] as $q) {
        $hesaplar[] = static fn () => Pz::sorgu($q + $pzQ, $pzR);
    }
    $fxKarsilastir($hesaplar, $fgirdi);
    $fxJs(array_values(array_filter($fgirdi, static fn (array $g): bool => is_finite($g['tutar'])))); // NaN/sonsuz JSON'a yazılamaz (PHP'de sessiz yedek)
    // En kötü gerçekçi girdi: 600 aylık (50 yıl) süre, uzatılmış tarihçe; pişmanlıkta aynı uzunluk + kaydırma
    $y = 2059;
    $fxButce([['mod' => 'faiz', 'tutar' => 1e13, 'vade' => '2009-11-30', 'beyan' => '', 'odeme' => '', 'bitis' => '2059-11-30', 'oranlar' => $liste($pzSonra), 'tatiller' => []],
        ['mod' => 'pismanlik', 'tutar' => 123456.78, 'vade' => '2009-12-31', 'beyan' => '2059-12-01', 'odeme' => '', 'bitis' => '', 'oranlar' => $liste($pzSonra),
            'tatiller' => array_map(static fn (string $t): array => ['tarih' => $t], Pz::tatilListesi($y, $y + 1))]]);
} finally {
    $fxGeriAl();
}
$fxSonDurum();
