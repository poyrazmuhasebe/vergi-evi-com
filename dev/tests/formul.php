<?php
declare(strict_types=1);

/**
 * Formül sistemi testleri (dev/test-araclar.php yükler: $eq, $err).
 *  1. Ortak vektörler (dev/tests/formul-vektorler.json): PHP yorumlayıcı beklenen değeri / hata metnini verir.
 *  2. JS yorumlayıcı (node dev/formul-js-calistir.js) aynı vektörlerde, pilot tanımların testlerinde ve rastgele girdilerde
 *     PHP ile BİREBİR aynı sonucu verir (node yoksa bu bölüm atlanır ve bildirilir).
 *  3. Pilot araçlar (kdv, kirastopaji, gelirvergisi): yayındaki formülle hesap = koddaki (yedek) hesap, rastgele girdilerde bit düzeyinde.
 *  4. Geri dönüş güvenliği: bozuk/hatalı formül yayındayken araç koddaki hesapla doğru sonuç verir.
 *  5. Sürüm akışı (kaydet → yayına al → geri al → kapat) ve güvenlik denetimleri.
 */

use App\Core\Formul\Arac;
use App\Core\Formul\Ayristirici;
use App\Core\Formul\Degerlendirici;
use App\Core\Formul\Depo;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Tools\Gelirvergisi\Calculator as FGv;
use App\Tools\Kdv\Calculator as FKdv;
use App\Tools\Kirastopaji\Calculator as FKira;

$fRoot = dirname(__DIR__, 2);
// JSON sayılarını karşılaştırmak için: tam sayılar float'a (PHP json_decode 25000 → int, 25000.5 → float)
$fNorm = static function (mixed $v) use (&$fNorm): mixed {
    if (is_int($v)) {
        return (float) $v;
    }
    if (is_array($v)) {
        return array_map($fNorm, $v);
    }
    return $v;
};
$fPr = static fn (array $p): Closure => static fn (string $k): mixed => array_key_exists($k, $p) ? $p[$k] : null;
$fCalis = static function (array $v) use ($fNorm, $fPr): array {
    try {
        $ev = new Degerlendirici($fNorm($v['degiskenler'] ?? []), $fNorm($v['tablolar'] ?? []), $fPr($v['param'] ?? []));
        return ['deger' => $ev->deger(Ayristirici::ayristir($v['ifade']))];
    } catch (Hata $e) {
        return ['hata' => $e->getMessage()];
    }
};

// --- 1. Ortak vektörler (PHP)
$fVek = json_decode((string) file_get_contents(__DIR__ . '/formul-vektorler.json'), true);
$eq('formül: vektör dosyası', is_array($fVek) && count($fVek) > 100, true);
$fPhp = [];
$fYanlis = [];
foreach ($fVek as $i => $v) {
    $r = $fCalis($v);
    $fPhp[$i] = $r;
    $ok = array_key_exists('hata', $v) ? ($r['hata'] ?? null) === $v['hata']
        : (array_key_exists('deger', $r) && Tanim::esit($r['deger'], $fNorm($v['beklenen'])));
    if (!$ok) {
        $fYanlis[] = $v['ifade'] . ' → ' . json_encode($r, JSON_UNESCAPED_UNICODE);
    }
}
$eq('formül: PHP vektörleri (' . count($fVek) . ')', $fYanlis, []);

// --- 2./3. Pilot tanımlar: derlenir, testleri geçer, yayındadır (migration 0038)
$fPilot = ['kdv', 'kirastopaji', 'gelirvergisi'];
foreach ($fPilot as $m) {
    $t = Arac::kodTanimi($m);
    $d = $t ? Tanim::derle($t, Arac::izinliParametreler()) : null;
    $tr = $d ? Tanim::testler($d, [Arac::class, 'paramOku']) : [];
    $eq("formül: {$m} testleri", [count($tr) > 3, array_values(array_filter(array_map(static fn ($r) => $r['gecti'] ? null : $r['ad'] . ': ' . $r['mesaj'], $tr)))], [true, []]);
    $eq("formül: {$m} yayında (migration 0038)", [Arac::etkin($m), Arac::yayindakiler()[$m]['surum'] ?? null], [true, 1]);
}

// Rastgele girdiler (sabit tohum): formülle hesap = koddaki hesap (bit düzeyinde; hata metinleri dahil)
mt_srand(20261201);
$fRnd = static fn (int $a, int $b): int => mt_rand($a, $b);
$fKiraG = [];
$fKdvG = [];
$fGvG = [];
for ($i = 0; $i < 300; $i++) {
    $fKiraG[] = ['yon' => $fRnd(0, 9) ? ['brut', 'net'][$fRnd(0, 1)] : 'x', 'tutar' => $fRnd(0, 30) ? $fRnd(1, 9999999) / ($fRnd(0, 1) ? 100 : 1) : -$fRnd(0, 5),
        'oran' => [0.0, 10.0, 15.0, 17.5, 20.0, 22.0, 99.0, 100.0][$fRnd(0, 7)], 'ay' => $fRnd(0, 13)];
    $fKdvG[] = ['tutar' => $fRnd(0, 999999999) / [1, 100, 7][$fRnd(0, 2)], 'oran' => [0, 1, 10, 20][$fRnd(0, 3)], 'tip' => ['haric', 'dahil'][$fRnd(0, 1)]];
    $fGvG[] = ['matrah' => $fRnd(0, 20) ? $fRnd(1, 900000000) / ($fRnd(0, 1) ? 100 : 1) * [1, 10, 100][$fRnd(0, 2)] : 0.0, 'tarife' => ['ucret', 'diger', 'x'][$fRnd(0, 2)]];
}
$fIkiYol = static function (callable $hesap): array {
    $sonuc = static function () use ($hesap): mixed {
        try {
            return $hesap();
        } catch (InvalidArgumentException $e) {
            return 'HATA: ' . $e->getMessage();
        }
    };
    Arac::kodYolunaZorla(false);
    $a = $sonuc();
    Arac::kodYolunaZorla(true);
    $b = $sonuc();
    Arac::kodYolunaZorla(false);
    return [$a, $b];
};
$fFark = ['kirastopaji' => [], 'kdv' => [], 'gelirvergisi' => []];
foreach ($fKiraG as $g) {
    [$a, $b] = $fIkiYol(static fn () => FKira::hesapla($g['yon'], (float) $g['tutar'], $g['oran'], $g['ay']));
    if ($a !== $b) {
        $fFark['kirastopaji'][] = [$g, $a, $b];
    }
}
foreach ($fKdvG as $g) {
    [$a, $b] = $fIkiYol(static fn () => FKdv::hesapla((float) $g['tutar'], $g['oran'], $g['tip']));
    if ($a !== $b) {
        $fFark['kdv'][] = [$g, $a, $b];
    }
}
foreach ($fGvG as $g) {
    [$a, $b] = $fIkiYol(static fn () => FGv::hesapla((float) $g['matrah'], $g['tarife']));
    if ($a !== $b) {
        $fFark['gelirvergisi'][] = [$g, $a, $b];
    }
}
$eq('formül: 3×300 rastgele girdide formül = koddaki hesap', array_map(static fn ($x) => array_slice($x, 0, 2), $fFark), ['kirastopaji' => [], 'kdv' => [], 'gelirvergisi' => []]);
// Kenar: 1e11 sınırı, kuruş taşmaları, en büyük matrah
$eq('formül: kenar değerler', array_map(static fn ($f) => ($r = $fIkiYol($f))[0] === $r[1], [
    static fn () => FKira::hesapla('net', 1e11, 99.0, 12), static fn () => FKira::hesapla('brut', 0.005, 20.0, 1), static fn () => FKira::hesapla('net', 0.01, 33.33, 7),
    static fn () => FGv::hesapla(1e12, 'diger'), static fn () => FGv::hesapla(1e12 + 1, 'ucret'), static fn () => FGv::hesapla(0.01, 'ucret'), static fn () => FGv::hesapla(NAN, 'ucret'),
    static fn () => FKdv::hesapla(1e13, 20, 'dahil'), static fn () => FKdv::hesapla(0.0, 1, 'dahil'),
]), array_fill(0, 9, true));

// JS (node) eşitliği: vektörler + pilot testleri + aynı rastgele girdiler (formül çıktıları)
$fGirdiler = [
    'kirastopaji' => array_map(static fn ($g) => ['yon' => $g['yon'], 'tutar' => (float) $g['tutar'], 'oran' => $g['oran'], 'ay' => (float) $g['ay']], $fKiraG),
    'kdv' => array_map(static fn ($g) => ['tutar' => (float) $g['tutar'], 'oran' => (float) $g['oran'], 'tip' => $g['tip']], $fKdvG),
    'gelirvergisi' => array_map(static fn ($g) => ['matrah' => (float) $g['matrah'], 'tarife' => $g['tarife'] === 'diger' ? 'diger' : 'ucret'], $fGvG),
];
$fTanimlar = [];
$fPhpT = [];
foreach ($fPilot as $m) {
    $d = Tanim::derle(Arac::kodTanimi($m), Arac::izinliParametreler());
    $param = Arac::cozulmusParametreler($d['parametreler']); // istemciye giden çözülmüş değerler (ham metin değil)
    $fTanimlar[$m] = ['tanim' => $d['kaynak'], 'param' => (object) $param, 'girdiler' => $fGirdiler[$m], 'izinli' => Arac::izinliParametreler()];
    $fPhpT[$m] = [
        'testler' => array_map(static fn ($r) => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'ciktilar' => $r['ciktilar']], Tanim::testler($d, [Arac::class, 'paramOku'])),
        'sonuclar' => array_map(static function (array $g) use ($d, $param): array {
            try {
                return ['ciktilar' => Tanim::calistir($d, $g, static fn (string $k): mixed => $param[$k] ?? null)['ciktilar']];
            } catch (DogrulamaHatasi $e) {
                return ['dogrulama' => $e->getMessage()];
            } catch (Hata $e) {
                return ['hata' => $e->getMessage()];
            }
        }, $fGirdiler[$m]),
    ];
}
// Tanım fuzz'ı (denetim 2026-12-01): PHP ve JS derleme sonucu aynı olmalı
$fTb = ['bicim' => 1, 'girdiler' => [['ad' => 'a', 'tur' => 'sayi']], 'ciktilar' => [['ad' => 'x', 'formul' => 'a * 2']]];
$fIz = Arac::izinliParametreler();
$fDerlemeler = [
    ['tanim' => ['girdiler' => [['ad' => "x\n", 'tur' => 'sayi']]] + $fTb],
    ['tanim' => ['bicim' => 1.0] + $fTb],
    ['tanim' => ['testler' => [['girdi' => ['a' => 1], 'beklenen' => ['x' => 2]]]] + $fTb],
    ['tanim' => ['testler' => [['ad' => 't', 'girdi' => ['a' => [1, 2]], 'beklenen' => ['x' => 2]]]] + $fTb],
    ['tanim' => ['testler' => [['ad' => 't', 'girdi' => ['a' => str_repeat('x', 201)], 'beklenen' => ['x' => 2]]]] + $fTb],
    ['tanim' => ['ciktilar' => [['ad' => 'x', 'formul' => 'eğer(yanlış; param.contact_email; a)']]] + $fTb, 'izinli' => $fIz],
    ['tanim' => ['ciktilar' => [['ad' => 'x', 'formul' => 'param.app_key + param.mail_from + param.smtp_sifre + a']]] + $fTb, 'izinli' => $fIz],
    ['tanim' => ['ciktilar' => [['ad' => 'x', 'formul' => 'param.kdv_genel * a']]] + $fTb, 'izinli' => $fIz],
    ['tanim' => ['aciklama' => str_repeat('a', 1000), 'testler' => array_fill(0, 100, ['ad' => str_repeat('t', 100), 'girdi' => ['a' => str_repeat('ğ', 200)], 'hata' => str_repeat('h', 500)])] + $fTb],
    ['tanim' => ['adimlar' => [['ad' => 'y', 'formul' => str_repeat('1+', 5000) . '1']]] + $fTb],
];
// Dalga 2 denetimi: girdi kaynağı ve doğrulama alanı (PHP = JS derleme)
$fTk = $fTb;
$fTk['girdiler'] = [['ad' => 'a', 'tur' => 'sayi', 'kaynak' => 'kod', 'aciklama' => 'kodda hesaplanır'], ['ad' => 'b', 'tur' => 'sayi', 'kaynak' => 'parametre']];
$fTk['dogrulamalar'] = [['kosul' => 'a > 0', 'mesaj' => 'A pozitif', 'alan' => 'giris,cikis']];
$fDerlemeler[] = ['tanim' => $fTk];
$fDerlemeler[] = ['tanim' => ['girdiler' => [['ad' => 'a', 'tur' => 'sayi', 'kaynak' => 'baska']]] + $fTb];
$fDerlemeler[] = ['tanim' => ['dogrulamalar' => [['kosul' => 'a > 0', 'mesaj' => 'x', 'alan' => 'ali;veli']]] + $fTb];
$fPhpDerleme = array_map(static function (array $x): string {
    try {
        Tanim::derle($x['tanim'], $x['izinli'] ?? null);
        return 'tamam';
    } catch (Hata $e) {
        return $e->getMessage();
    }
}, $fDerlemeler);
$eq('formül denetim: PHP tanım fuzz sonuçları', [
    str_starts_with($fPhpDerleme[0], 'Girdi 1: Ad geçersiz'), $fPhpDerleme[1], $fPhpDerleme[2], str_starts_with($fPhpDerleme[3], 'Test 1:'), str_starts_with($fPhpDerleme[4], 'Test 1:'),
    $fPhpDerleme[5], str_contains($fPhpDerleme[6], "Bilinmeyen parametre 'param.app_key'"), $fPhpDerleme[7], $fPhpDerleme[8], $fPhpDerleme[9],
], [true, 'tamam', 'tamam', true, true,
    "Çıktı 'x': Konum 14: Bilinmeyen parametre 'param.contact_email' (yalnız vergi/hesap parametreleri kullanılabilir).", true, 'tamam',
    'Tanım çok büyük (en çok 100 KB).', "Adım 'y': Formül çok uzun (en çok 2000 karakter)."]);
$fJs = null;
$fProc = @proc_open(['node', $fRoot . '/dev/formul-js-calistir.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $fPipes);
if (is_resource($fProc)) {
    fwrite($fPipes[0], (string) json_encode(['vektorler' => $fVek, 'tanimlar' => $fTanimlar, 'derlemeler' => $fDerlemeler], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
    fclose($fPipes[0]);
    $fOut = stream_get_contents($fPipes[1]);
    $fErr = stream_get_contents($fPipes[2]);
    fclose($fPipes[1]);
    fclose($fPipes[2]);
    $fKod = proc_close($fProc);
    $fJs = $fKod === 0 ? json_decode((string) $fOut, true) : null;
    if ($fJs === null) {
        echo "UYARI: node çalıştı ama sonuç okunamadı (çıkış {$fKod}): " . substr((string) $fErr, 0, 300) . "\n";
    }
}
if (is_array($fJs)) {
    $fVFark = [];
    foreach ($fVek as $i => $v) {
        if ($fNorm($fJs['vektorler'][$i] ?? null) !== $fNorm($fPhp[$i])) {
            $fVFark[] = $v['ifade'] . ' PHP=' . json_encode($fPhp[$i], JSON_UNESCAPED_UNICODE) . ' JS=' . json_encode($fJs['vektorler'][$i] ?? null, JSON_UNESCAPED_UNICODE);
        }
    }
    $eq('formül: JS = PHP (' . count($fVek) . ' vektör)', $fVFark, []);
    $eq('formül: JS tanım fuzz = PHP (' . count($fDerlemeler) . ')', $fJs['derlemeler'] ?? null, $fPhpDerleme);
    foreach ($fPilot as $m) {
        $j = $fJs['tanimlar'][$m] ?? [];
        $eq("formül: JS {$m} derleme + testler = PHP", [$j['derleme'] ?? null, $fNorm($j['testler'] ?? null)], [null, $fNorm($fPhpT[$m]['testler'])]);
        $fSF = [];
        foreach ($fPhpT[$m]['sonuclar'] as $i => $r) {
            if ($fNorm($j['sonuclar'][$i] ?? null) !== $fNorm($r)) {
                $fSF[] = [$fGirdiler[$m][$i], $r, $j['sonuclar'][$i] ?? null];
            }
        }
        $eq("formül: JS {$m} 300 rastgele girdi = PHP (bit düzeyinde)", array_slice($fSF, 0, 2), []);
    }
} else {
    echo "BİLGİ: node bulunamadı; formül JS eşitlik testleri atlandı (sunucuda node gerekmez).\n";
}

// --- 4. Geri dönüş güvenliği: yayındaki formül bozuk / hata veriyor / sayı döndürmüyor → koddaki hesap
$fDb = App\Core\Database::instance();
$fKiraId = (int) Depo::formul('kirastopaji')['id'];
$fBeklenen = (static function () {
    Arac::kodYolunaZorla(true);
    $r = FKira::hesapla('net', 18000, 20, 1);
    Arac::kodYolunaZorla(false);
    return $r;
})();
$fBozuk = static function (string $tanimJson) use ($fDb, $fKiraId): void {
    $fDb->update('formul_surumleri', ['tanim' => $tanimJson], 'formul_id = :f AND yayinda = 1', ['f' => $fKiraId]);
    Arac::flush();
};
$fAsil = (string) $fDb->value('SELECT tanim FROM formul_surumleri WHERE formul_id = ? AND yayinda = 1', [$fKiraId]);
$fT = json_decode($fAsil, true);
$fT1 = $fT;
$fT1['adimlar'][0]['formul'] = 'oran / 0';
$fT2 = $fT;
$fT2['ciktilar'][0]['formul'] = '"metin"';
$fGeri = [];
foreach (['{bozuk json', json_encode(['bicim' => 1, 'girdiler' => []]), json_encode($fT1, JSON_UNESCAPED_UNICODE), json_encode($fT2, JSON_UNESCAPED_UNICODE)] as $bj) {
    $fBozuk((string) $bj);
    $fGeri[] = FKira::hesapla('net', 18000, 20, 1) === $fBeklenen;
}
$fBozuk($fAsil);
$eq('formül: bozuk/hatalı formülde koddaki hesap (4 durum)', $fGeri, [true, true, true, true]);
$eq('formül: geri yüklenince yine formülle', [Arac::etkin('kirastopaji'), FKira::hesapla('net', 18000, 20, 1) === $fBeklenen], [true, true]);
// Doğrulama mesajı formülden gelir (yönetici değiştirebilir); kullanıcıya InvalidArgumentException olarak ulaşır
$fT3 = $fT;
$fT3['dogrulamalar'][3]['mesaj'] = 'Ay sayısı en çok 12 olabilir (formül).';
$fBozuk((string) json_encode($fT3, JSON_UNESCAPED_UNICODE));
$eq('formül: doğrulama mesajı formülden', $err(fn () => FKira::hesapla('brut', 1000, 20, 13)), 'Ay sayısı en çok 12 olabilir (formül).');
$fBozuk($fAsil);

// --- 5. Sürüm akışı: yeni sürüm (taslak) yayına alınmadıkça kullanılmaz; yayına al / geri al / kapat
$fT4 = $fT;
$fT4['ciktilar'][0]['formul'] = 'brut_k / 100 + 1';
$fD4 = Tanim::derle($fT4);
$fOnceki = (int) $fDb->value('SELECT MAX(surum_no) FROM formul_surumleri WHERE formul_id = ?', [$fKiraId]);
$fNo = Depo::yeniSurum('kirastopaji', 'Kira stopajı', $fD4['kaynak'], 'test', Tanim::testler($fD4, [Arac::class, 'paramOku']), 'test', 0);
$eq('formül: taslak sürüm kullanılmaz', [$fNo, FKira::hesapla('brut', 1000, 20, 1)['brut']], [$fOnceki + 1, 1000.0]);
$eq('formül: taslağın testleri başarısız kaydedildi', (int) $fDb->value('SELECT testler_gecti FROM formul_surumleri WHERE formul_id = ? AND surum_no = ?', [$fKiraId, $fNo]), 0);
Depo::yayinla($fKiraId, $fNo);
$eq('formül: yayına alınan sürüm kullanılır', [FKira::hesapla('brut', 1000, 20, 1)['brut'], Arac::yayindakiler()['kirastopaji']['surum']], [1001.0, $fNo]);
Depo::yayinla($fKiraId, 1);
$eq('formül: geri al (sürüm 1)', [FKira::hesapla('brut', 1000, 20, 1)['brut'], (int) $fDb->value('SELECT COUNT(*) FROM formul_surumleri WHERE formul_id = ? AND yayinda = 1', [$fKiraId])], [1000.0, 1]);
Depo::kapat($fKiraId);
$eq('formül: kapatınca koddaki hesap', [Arac::etkin('kirastopaji'), Arac::istemciBlogu('kirastopaji'), FKira::hesapla('brut', 1000, 20, 1)['brut']], [false, '', 1000.0]);
Depo::yayinla($fKiraId, 1);
$eq('formül: istemci bloğu (JSON veri bloğu + formul.js)', [str_starts_with(Arac::istemciBlogu('kirastopaji'), '<script type="application/json" id="formul-tanim">'),
    str_contains(Arac::istemciBlogu('kirastopaji'), 'js/formul.js'), str_contains(Arac::istemciBlogu('kirastopaji'), '</script><script')], [true, true, false]);
$eq('formül: gelir vergisi bloğu parametreleri taşır', str_contains(Arac::istemciBlogu('gelirvergisi'), '"gv_tarife_ucret":[[190000'), true);
$eq('formül: fark', Depo::fark("a\nb\nc", "a\nx\nc"), [['=', 'a'], ['-', 'b'], ['+', 'x'], ['=', 'c']]);

// --- Tanım denetimi
$fTh = static fn (array $t): array => Tanim::hatalar($t);
$fTemel = ['bicim' => 1, 'girdiler' => [['ad' => 'a', 'tur' => 'sayi']], 'ciktilar' => [['ad' => 'x', 'formul' => 'a * 2']]];
$eq('formül tanım: geçerli', $fTh($fTemel), []);
$eq('formül tanım: hatalar', [
    $fTh(['bicim' => 2] + $fTemel)[0],
    $fTh($fTemel + ['kod' => 'system("id")'])[0],
    $fTh(['girdiler' => [['ad' => 'param', 'tur' => 'sayi']]] + $fTemel)[0],
    $fTh(['girdiler' => [['ad' => '__proto__', 'tur' => 'sayi']]] + $fTemel)[0],
    $fTh(['adimlar' => [['ad' => 'b', 'formul' => 'c + 1'], ['ad' => 'c', 'formul' => '1']]] + $fTemel)[0],
    $fTh(['adimlar' => [['ad' => 'a', 'formul' => '1']]] + $fTemel)[0],
    $fTh(['dogrulamalar' => [['kosul' => 'b > 0', 'mesaj' => 'x']], 'adimlar' => [['ad' => 'b', 'formul' => '1']]] + $fTemel)[0],
    $fTh(['ciktilar' => [['ad' => 'x', 'formul' => 'system("ls")']]] + $fTemel)[0],
    $fTh(['tablolar' => ['t' => [[1, ['iç' => 'içe']]]]] + $fTemel)[0],
    $fTh(['testler' => [['ad' => 't', 'girdi' => ['a' => 1]]]] + $fTemel)[0],
], [
    'Tanım biçimi 1 olmalıdır ("bicim": 1).',
    "Bilinmeyen alan 'kod'.",
    'Girdi 1: Ad geçersiz (harfle başlamalı; harf, rakam ve _ içerebilir; ayrılmış sözcük olamaz).',
    'Girdi 1: Ad geçersiz (harfle başlamalı; harf, rakam ve _ içerebilir; ayrılmış sözcük olamaz).',
    "Adım 'b': Konum 1: Tanımsız ad 'c'.",
    "Adım 'a': Bu ad zaten bir girdi ya da önceki adım için kullanılmış.",
    "Doğrulama 1: Konum 1: Tanımsız ad 'b'.",
    "Çıktı 'x': Konum 1: Bilinmeyen işlev 'system'.",
    "Tablo 't': Ad ya da içerik geçersiz (satır listesi; en çok 500 satır, 10 sütun; hücre sayı, metin ya da boş).",
    'Test 1: {"ad", "girdi": {…}, "beklenen": {…} ya da "hata": "…", isteğe bağlı "param", "tolerans" (0–1)} olmalıdır; girdiler sayı ya da en çok 200 karakterlik metin.',
]);
$eq('formül tanım: çok büyük JSON', $err(fn () => throw new InvalidArgumentException((static function (): string {
    try {
        Tanim::derleJson(str_repeat(' ', 100001));
        return '';
    } catch (Hata $e) {
        return $e->getMessage();
    }
})())), 'Tanım çok büyük (en çok 100 KB).');
$eq('formül tanım: eksik girdi / tür', [
    (static function () use ($fTemel): string { try { Tanim::calistir(Tanim::derle($fTemel), [], static fn () => null); return ''; } catch (Hata $e) { return $e->getMessage(); } })(),
    (static function () use ($fTemel): string { try { Tanim::calistir(Tanim::derle($fTemel), ['a' => '5'], static fn () => null); return ''; } catch (Hata $e) { return $e->getMessage(); } })(),
], ["Girdi eksik: 'a'.", "Girdi 'a' sayı olmalıdır."]);

// --- Güvenlik: yorumlayıcı kodunda çalıştırma yolu yok; yönetim ekranı yalnız tam yetkili; CSP uyumlu dosyalar
$fKaynak = implode("\n", array_map('file_get_contents', glob($fRoot . '/app/core/formul/*.php') ?: []));
$eq('formül güvenlik: PHP yorumlayıcıda eval/exec/dinamik çağrı yok', array_values(array_filter(
    ['eval(', 'exec(', 'system(', 'passthru', 'shell_exec', 'proc_open', 'popen', 'call_user_func', 'create_function', 'unserialize', '$$', '`', 'include ', 'require ', 'assert('],
    static fn (string $s): bool => str_contains($fKaynak, $s)
)), []);
$fJsKaynak = (string) file_get_contents($fRoot . '/assets/js/formul.js') . (string) file_get_contents($fRoot . '/assets/js/admin-formul.js');
$eq('formül güvenlik: JS yorumlayıcıda eval/Function/innerHTML yok', array_values(array_filter(
    ['eval(', 'new Function', 'Function(', 'setInterval(', 'innerHTML', 'outerHTML', 'insertAdjacentHTML', 'document.write'],
    static fn (string $s): bool => str_contains($fJsKaynak, $s)
)), []);
// setTimeout yalnız işlevle (dalga 3a: döngülü tanımda giriş gecikmesi); metin bağımsız değişkeni (= eval) yasak
// "setTimeout" sözcüğü geçen HER yer doğrudan ok işleviyle çağrı olmalı (setTimeout.call(…, "…"), window['setTimeout'], takma ad yakalanır)
$eq('formül güvenlik: JS setTimeout yalnız işlev bağımsız değişkeniyle', [preg_match_all('/setTimeout\(\(\) => \{/', $fJsKaynak), substr_count($fJsKaynak, 'setTimeout'),
    substr_count(strtolower($fJsKaynak), 'settimeout'), preg_match('/[\'"`]set[\'"`]?\s*\+|\[\s*[\'"`]set/i', $fJsKaynak)], [1, 1, 1, 0]);
$fCtl = (string) file_get_contents($fRoot . '/app/controllers/admin/FormulController.php');
$eq('formül güvenlik: her yönetim eylemi formul izni ister', substr_count($fCtl, 'public function ') === substr_count($fCtl, "\$this->requirePermission('formul');"), true);
$eq('formül güvenlik: rota ve menü dosyaları', [is_callable(require $fRoot . '/app/routes/admin/formuller.php'), (require $fRoot . '/app/routes/admin-nav/formuller.php')[0][3] ?? null], [true, 'formul']);
$eq('formül yetki: yol eşlemesi ve roller', [App\Core\Yetki::yolIzni('formuller'), App\Core\Yetki::yolIzni('formuller/kdv/surum/2'),
    App\Core\Yetki::rolIzinli('admin', 'formul'), App\Core\Yetki::rolIzinli('hesap', 'formul'), App\Core\Yetki::rolIzinli('icerik', 'formul'), App\Core\Yetki::rolIzinli('seo', 'formul')],
    ['formul', 'formul', true, true, false, false]);

// --- Denetim düzeltmeleri (2026-12-01)
// ORTA-1: param.* yalnız vergi/hesap parametreleri; diğer Site Ayarları okunamaz ve sayfaya basılmaz
$eq('formül denetim: beyaz liste', [in_array('kdv_genel', $fIz, true), in_array('gv_tarife_ucret', $fIz, true), in_array('contact_email', $fIz, true),
    in_array('app_key', $fIz, true), in_array('mail_from', $fIz, true), in_array('head_code', $fIz, true), in_array('vs_ad_soyad', $fIz, true)],
    [true, true, false, false, false, false, false]);
$eq('formül denetim: izinsiz ayar okunmaz', [Arac::paramOku('contact_email'), Arac::paramOku('app_key'), Arac::paramOku('mail_from'), Arac::paramOku('site_name')], ['', '', '', '']);
$eq('formül denetim: istemci bloğunda ham metin yok', [str_contains(Arac::istemciBlogu('gelirvergisi'), '"param":{"gv_tarife_diger":[['),
    str_contains(Arac::istemciBlogu('gelirvergisi'), (string) App\Core\Settings::get('site_name', 'Site Adı'))], [true, false]);
$eq('formül denetim: çözülmüş parametreler yalnız sayı/tarih/tablo', array_map('get_debug_type', Arac::cozulmusParametreler(['kdv_genel', 'contact_email', 'gv_tarife_ucret'])),
    ['kdv_genel' => 'float', 'gv_tarife_ucret' => 'array']);
// ORTA-2: dev metin bölünmeden reddedilir (bellek)
memory_reset_peak_usage(); // önceki testlerin tepe belleği ölçüme karışmasın (yük/sıra bağımsız)
$fBellek = memory_get_usage();
$fDev = (static function (): string { try { Ayristirici::ayristir(str_repeat('1-', 4700000)); return ''; } catch (Hata $e) { return $e->getMessage(); } })();
$eq('formül denetim: 9,4 MB formül hızlı ret', [$fDev, memory_get_peak_usage() - $fBellek < 40 * 1024 * 1024], ['Formül çok uzun (en çok 2000 karakter).', true]);
// DÜŞÜK-a: taban testleri (koddaki formul.json) aday tanımda koşar
$fTaban = Arac::tabanTestleri('kirastopaji', Tanim::derle($fT4, $fIz));
$eq('formül denetim: taban testleri değişikliği yakalar', [count($fTaban), count(array_filter($fTaban, static fn ($r) => !$r['gecti'])) > 0, str_starts_with($fTaban[0]['ad'], 'Taban (kod): ')], [11, true, true]);
$eq('formül denetim: taban testleri asıl tanımda geçer', array_values(array_filter(Arac::tabanTestleri('gelirvergisi', Tanim::derle(Arac::kodTanimi('gelirvergisi'), $fIz)), static fn ($r) => !$r['gecti'])), []);
$fCtl2 = (string) file_get_contents($fRoot . '/app/controllers/admin/FormulController.php');
$eq('formül denetim: yayın kapısı testsiz sürümü ve taban testini denetler', [str_contains($fCtl2, "testsiz sürüm yayına alınamaz"), substr_count($fCtl2, 'Arac::tabanTestleri(')], [true, 3]); // kaydet, yayına al, red ayrıntısı (?red=1)
// DÜŞÜK-c: satır sonu kabul edilmez (PHP = JS)
$eq('formül denetim: sondaki \\n', [Tanim::hatalar(['girdiler' => [['ad' => "a\n", 'tur' => 'sayi']], 'ciktilar' => [['ad' => 'x', 'formul' => '1']]] + ['bicim' => 1]) !== [],
    (static function (): string { try { Degerlendirici::gunNo("2026-01-01\n", 1); return ''; } catch (Hata $e) { return $e->getMessage(); } })()],
    [true, 'Konum 1: Geçersiz tarih (YYYY-AA-GG bekleniyordu).']);
// DÜŞÜK-e: ad'sız test vakası uyarı üretmez
$fUyari = [];
set_error_handler(static function (int $no, string $m) use (&$fUyari): bool { $fUyari[] = $m; return true; });
$fAdsiz = Tanim::testler(Tanim::derle(['testler' => [['girdi' => ['a' => 1], 'beklenen' => ['x' => 2]]]] + $fTb), static fn () => null);
restore_error_handler();
$eq('formül denetim: ad\'sız test', [$fUyari, $fAdsiz[0]['ad'], $fAdsiz[0]['gecti']], [[], '', true]);

// --- kurus() / yuvarla_tam(): PHP round() (8.3, ön yuvarlamalı) ve Num::round2 ile JS kopyası BİREBİR — 2 milyon rastgele + kenar değer
$fRoundProc = @proc_open(['node', $fRoot . '/dev/formul-round-karsilastir.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $fRp);
if (is_resource($fRoundProc)) {
    $fSp = ini_get('serialize_precision');
    ini_set('serialize_precision', '-1');
    $fYaz = static function (float $x, int $n) use ($fRp): void {
        fwrite($fRp[0], json_encode($x) . ' ' . $n . ' ' . json_encode(round($x, $n)) . ' ' . json_encode(App\Core\Num::round2($x)) . "\n");
    };
    mt_srand(20261202);
    $fR = static fn (): float => mt_rand() / mt_getrandmax();
    $fBuf = '';
    for ($i = 0; $i < 2000000; $i++) {
        $n = [2, 2, 2, 0, 1, 3, 4, mt_rand(0, 10)][mt_rand(0, 7)];
        $x = match ($i % 8) {
            0 => mt_rand(0, 99999999) / 1000,                                  // x.xx5 sınırları
            1 => (mt_rand(0, 9999999) + 0.5) / 100,                            // yarım kuruş
            2 => mt_rand(1, 999999) * mt_rand(1, 9999) / 100 * $fR(),
            3 => $fR() * 10 ** mt_rand(-12, 20),                               // büyük/küçük üsler
            4 => mt_rand(0, 99999999) / 100 * (mt_rand(1, 2000) / 100) / 100,  // tutar × oran
            5 => (mt_rand(0, 999999999) + 0.5) / 10 ** mt_rand(0, 6),
            6 => mt_rand(1000000000000000, 9000000000000000) + $fR(),          // 1e15 üstü
            default => mt_rand(0, 9999999) / 100 * 7.59 / 1000,               // damga (binde 7,59)
        };
        $fYaz(mt_rand(0, 3) === 0 ? -$x : $x, $n);
    }
    // 10^k komşuları (php_intlog10abs ikili araması; JS aynı tabloyu kullanır)
    for ($k = -10; $k <= 17; $k++) {
        $b = unpack('q', pack('d', 10.0 ** $k))[1];
        for ($u = -60; $u <= 60; $u += 3) {
            $x = unpack('d', pack('q', $b + $u))[1];
            foreach ([0, 2, 4, 9] as $n) {
                $fYaz($x, $n);
                $fYaz(-$x, $n);
            }
        }
    }
    foreach ([1e15, 1e15 - 0.5, 999999999999999.5, 4503599627370495.5, 9007199254740993, 1e16, 1e17, 1e20, 1e300, 1e-300, 5e-324, 0.5, 1.5, 2.5,
        0.49999999999999994, 0.285, 1.005, 1.955, 5.015, 8.345, 10.005, 1.45, 2.675, 0.1 + 0.2, 1234567.895, 0.045, 999.995, 99999999999999.995] as $x) {
        for ($n = 0; $n <= 10; $n++) {
            $fYaz($x, $n);
            $fYaz(-$x, $n);
        }
    }
    ini_set('serialize_precision', (string) $fSp);
    fclose($fRp[0]);
    $fRs = json_decode((string) stream_get_contents($fRp[1]), true);
    fclose($fRp[1]);
    fclose($fRp[2]);
    proc_close($fRoundProc);
    $eq('formül kurus/yuvarla_tam: 2 milyon + kenar değerde JS = PHP round()/Num::round2', [($fRs['n'] ?? 0) >= 2000000, $fRs['fark'] ?? null, $fRs['ornek'] ?? null], [true, 0, []]);
} else {
    echo "BİLGİ: node bulunamadı; round eşitlik testi atlandı.\n";
}
$eq('formül kurus: Num::round2 ile aynı', array_map(static fn (float $x) => (new Degerlendirici(['x' => $x], [], static fn () => null))->deger(Ayristirici::ayristir('kuruş(x)')),
    [0.285, 1.005, 2.675, -1.005, 1234.565, 0.0049999]), array_map([App\Core\Num::class, 'round2'], [0.285, 1.005, 2.675, -1.005, 1234.565, 0.0049999]));

// --- Dalga 1 denetimi (2026-12-01)
// Taban testleri: hata vakasında mesaj metni değil hatanın varlığı (yönetici mesajı panelden değiştirebilir); sayısal sonuçlar birebir
$fTm = json_decode((string) $fDb->value('SELECT tanim FROM formul_surumleri WHERE formul_id = ? AND yayinda = 1', [$fKiraId]), true);
$fTm['dogrulamalar'][3]['mesaj'] = 'Ay sayısı en fazla 12 olabilir.';
$fTabanM = Arac::tabanTestleri('kirastopaji', Tanim::derle($fTm, $fIz));
$fTm2 = $fTm;
$fTm2['dogrulamalar'][3]['kosul'] = 'ay >= 1 ve ay <= 13';
$fTabanK = Arac::tabanTestleri('kirastopaji', Tanim::derle($fTm2, $fIz));
$eq('formül taban: mesaj değişikliği geçer, kural gevşetme kalır', [array_values(array_filter($fTabanM, static fn ($r) => !$r['gecti'])),
    array_column(array_filter($fTabanK, static fn ($r) => !$r['gecti']), 'ad')], [[], ['Taban (kod): 13 ay hatası']]);
$eq('formül taban: panel testleri mesajı hâlâ birebir denetler', count(array_filter(Tanim::testler(Tanim::derle($fTm, $fIz), [Arac::class, 'paramOku']), static fn ($r) => !$r['gecti'])), 1);
$eq('formül denetim: reddedilen yayına alma kaydı', substr_count((string) file_get_contents($fRoot . '/app/controllers/admin/FormulController.php'), "Audit::log('formul_yayinla_red'"), 2);
if (PHP_VERSION_ID >= 80400) {
    echo "UYARI: PHP " . PHP_VERSION . " — round() 8.4'te değişti; formul.js phpRound PHP 8.3 kopyasıdır (docs/panel/formul-sistemi.md §4). Sürümü 8.3'e sabitleyin ya da round taramasını yeniden koşturun.\n";
}

// --- Dalga 2 denetimi (2026-12-01)
// Girdi kaynağı (panel rozeti) ve doğrulama alanı: kaynağa yazılır, DogrulamaHatasi alanı taşır
$fDk = Tanim::derle($fTk);
$eq('formül: girdi kaynağı ve açıklaması korunur', [$fDk['kaynak']['girdiler'][0]['kaynak'], $fDk['kaynak']['girdiler'][0]['aciklama'], $fDk['kaynak']['girdiler'][1]['kaynak'],
    $fDk['kaynak']['dogrulamalar'][0]['alan']], ['kod', 'kodda hesaplanır', 'parametre', 'giris,cikis']);
$eq('formül: doğrulama hatası alanı taşır', (static function () use ($fDk): array {
    try {
        Tanim::calistir($fDk, ['a' => -1.0, 'b' => 0.0], static fn () => null);
        return [];
    } catch (DogrulamaHatasi $e) {
        return [$e->getMessage(), $e->alan];
    }
})(), ['A pozitif', 'giris,cikis']);
$eq('formül: hatalı kaynak / alan reddedilir', [count($fPhpDerleme) >= 13, $fPhpDerleme[11], $fPhpDerleme[12]], [true,
    "Girdi 1 ('a'): Kaynak form, kod ya da parametre olmalıdır; açıklama en çok 300 karakter.\nÇıktı 'x': Konum 1: Tanımsız ad 'a'.",
    'Doğrulama 1: Alan adı geçersiz (harf, rakam, _ - [ ] ve virgül; en çok 60 karakter).']);
// Beklenen sınır dışı durumlar SinirHatasi (sessiz yedek); gerçek kusurlar Hata (günlüğe yazılır)
$fSinir = static function (string $f, array $v = []): string {
    try {
        (new Degerlendirici($v, [], static fn () => null))->deger(Ayristirici::ayristir($f));
        return 'yok';
    } catch (App\Core\Formul\SinirHatasi) {
        return 'sınır';
    } catch (Hata) {
        return 'kusur';
    }
};
$eq('formül: sınır dışı / kusur ayrımı', [$fSinir('1e17 * 100'), $fSinir('gün_farkı("1899-12-31"; "2026-01-01")'), $fSinir('yılı("2201-01-01")'),
    $fSinir('gün_farkı("2026-02-30"; "2026-03-01")'), $fSinir('1 / 0'), $fSinir('x + 1')], ['sınır', 'sınır', 'sınır', 'kusur', 'kusur', 'kusur']);
$eq('formül: sonsuz girdi sınır dışı', (static function () use ($fDk): string {
    try {
        Tanim::calistir($fDk, ['a' => INF, 'b' => 0.0], static fn () => null);
        return 'yok';
    } catch (App\Core\Formul\SinirHatasi $e) {
        return $e->getMessage();
    }
})(), "Girdi 'a' sayı olmalıdır.");
