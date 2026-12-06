<?php
declare(strict_types=1);

/**
 * D1 — App\Core\Pdf\Belge (kendi PDF yazıcımız) ve App\Core\Pdf\YaziTipi (TrueType okuyucu/alt küme).
 * Yapısal denetim (xref ofsetleri, trailer, akışlar, yasak anahtarlar), gömülü alt küme TTF'in yeniden okunması,
 * ölçüm/kaydırma, sınır durumları; poppler araçları varsa (pdfinfo/pdftotext/pdffonts/pdftoppm) dış doğrulama.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir. Kanal: MUHASEBE_TEST_KANAL=k13 TEST_DOSYA=_pdf_yazici
 */

use App\Core\Pdf\Belge;
use App\Core\Pdf\YaziTipi;

$pyTarih = new DateTimeImmutable('2026-12-06 16:50:00', new DateTimeZone('Europe/Istanbul'));
$pyTr = 'ğüşıöçĞÜŞİÖÇ ₺ – — … “alıntı” ‘tek’';

// --- 1. Yapısal denetleyici: xref ofsetleri gerçekten "N 0 obj"e işaret ediyor mu, startxref → xref, trailer, akış uzunlukları.
$pyYapi = static function (string $pdf): array {
    $hata = [];
    if (!str_starts_with($pdf, '%PDF-1.')) {
        $hata[] = 'başlık';
    }
    if (!str_ends_with($pdf, "%%EOF\n")) {
        $hata[] = 'EOF';
    }
    if (!preg_match('/startxref\n(\d+)\n%%EOF\n$/', $pdf, $m)) {
        return ['startxref yok'];
    }
    $xref = (int) $m[1];
    if (substr($pdf, $xref, 5) !== "xref\n") {
        return ['startxref xref\'e işaret etmiyor'];
    }
    if (!preg_match('/\Gxref\n0 (\d+)\n/', $pdf, $m2, 0, $xref)) {
        return ['xref başlığı'];
    }
    $n = (int) $m2[1];
    $bas = $xref + strlen($m2[0]);
    if (substr($pdf, $bas, 20) !== "0000000000 65535 f \n") {
        $hata[] = 'xref 0 girdisi';
    }
    for ($i = 1; $i < $n; $i++) {
        $satir = substr($pdf, $bas + $i * 20, 20);
        if (!preg_match('/^(\d{10}) 00000 n \n$/', $satir, $s)) {
            $hata[] = "xref satırı {$i} biçimi";
            continue;
        }
        if (!str_starts_with(substr($pdf, (int) $s[1], 20), "{$i} 0 obj\n")) {
            $hata[] = "xref {$i} yanlış ofset";
        }
    }
    $trailer = substr($pdf, $bas + $n * 20);
    if (!preg_match('/^trailer\n<< \/Size ' . $n . ' \/Root (\d+) 0 R \/Info (\d+) 0 R \/ID \[<[0-9a-f]{32}> <[0-9a-f]{32}>\] >>\n/', $trailer)) {
        $hata[] = 'trailer';
    }
    // Her akış: /Length gerçek bayt sayısı, FlateDecode açılabiliyor.
    $akis = 0;
    if (preg_match_all('/\/Length (\d+) \/Filter \/FlateDecode[^>]*>>\nstream\n/', $pdf, $mm, PREG_OFFSET_CAPTURE)) {
        foreach ($mm[0] as $k => [$bulunan, $ofs]) {
            $uz = (int) $mm[1][$k][0];
            $veri = substr($pdf, $ofs + strlen($bulunan), $uz);
            if (substr($pdf, $ofs + strlen($bulunan) + $uz, 10) !== "\nendstream" || @gzuncompress($veri) === false) {
                $hata[] = "akış {$k} uzunluk/sıkıştırma";
            }
            $akis++;
        }
    }
    if (substr_count($pdf, "\nstream\n") !== $akis) {
        $hata[] = 'sıkıştırılmamış ya da biçimsiz akış';
    }
    return $hata;
};
// Akışları açıp birleştir (içerik/ToUnicode/yazı tipi denetimleri için).
$pyAkislar = static function (string $pdf): array {
    $sonuc = [];
    preg_match_all('/<<([^\n]*?)\/Length (\d+) \/Filter \/FlateDecode([^\n]*?)>>\nstream\n/', $pdf, $mm, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
    foreach ($mm as $m) {
        $sonuc[] = [$m[1][0] . $m[3][0], (string) gzuncompress(substr($pdf, $m[0][1] + strlen($m[0][0]), (int) $m[2][0]))];
    }
    return $sonuc;
};

// --- 2. YaziTipi
$pyR = YaziTipi::yukle(APP_PATH . '/data/fonts/onest/Onest-Regular.ttf');
$pyB = YaziTipi::yukle(APP_PATH . '/data/fonts/onest/Onest-Bold.ttf');
$eq('pdf: yazı tipi metrikleri (upem, glif, ps adı, ağırlık)', [$pyR->birimEm, $pyR->glifSayisi > 500, $pyR->psAdi, $pyB->psAdi, $pyR->agirlik, $pyB->agirlik],
    [1000, true, 'Onest-Regular', 'Onest-Bold', 400, 700]);
$pyEksikGlif = [];
foreach (mb_str_split($pyTr . 'AZaz09%.,:;!?()/-+<>=•·€', 1) as $ch) {
    if ($pyR->glif(mb_ord($ch)) === null || $pyB->glif(mb_ord($ch)) === null) {
        $pyEksikGlif[] = $ch;
    }
}
$eq('pdf: Türkçe harfler, ₺, tireler, üç nokta, tırnaklar yazı tipinde var', $pyEksikGlif, []);
$eq('pdf: glifi olmayan karakter null (漢, 😀)', [$pyR->glif(0x6F22), $pyR->glif(0x1F600)], [null, null]);
$eq('pdf: kalın glif daha geniş (m)', $pyB->genislik((int) $pyB->glif(ord('m'))) > $pyR->genislik((int) $pyR->glif(ord('m'))), true);
$pyHata = '';
try {
    YaziTipi::yukle(__FILE__);
} catch (RuntimeException $e) {
    $pyHata = $e->getMessage();
}
$eq('pdf: TrueType olmayan dosya Türkçe hata', str_starts_with($pyHata, 'Desteklenmeyen yazı tipi biçimi'), true);

// --- 3. Ölçüm ve biçim
$pyBel = new Belge('Ölçüm', $pyTarih);
$near('pdf: genişlik doğrusal (ii = 2 × i)', $pyBel->metinGenisligi('ii', 10), 2 * $pyBel->metinGenisligi('i', 10), 1e-9);
$near('pdf: genişlik puntoyla orantılı', $pyBel->metinGenisligi('Site Adı', 20), 2 * $pyBel->metinGenisligi('Site Adı', 10), 1e-9);
$near('pdf: "M" genişliği hmtx\'ten (mm)', $pyBel->metinGenisligi('M', 10), $pyR->genislik((int) $pyR->glif(ord('M'))) / 1000 * 10 * 25.4 / 72, 1e-9);
$eq('pdf: boş metin genişliği 0', $pyBel->metinGenisligi(''), 0.0);
$eq('pdf: bicimle', [Belge::bicimle(1234567), Belge::bicimle(1234.5), Belge::bicimle(-0.125), Belge::bicimle('<5'), Belge::bicimle(null), Belge::bicimle(0)],
    ['1.234.567', '1.234,50', '-0,13', '<5', '', '0']);

// --- 4. Boş belge
$pyBos = (new Belge('Boş', $pyTarih))->cikti();
$eq('pdf: boş belge yapısı geçerli', $pyYapi($pyBos), []);
$eq('pdf: boş belge tek sayfa', substr_count($pyBos, '/Type /Page '), 1);
$eq('pdf: aynı girdi + tarih → aynı baytlar', (new Belge('Boş', $pyTarih))->cikti(), $pyBos);

// --- 5. Kapsamlı örnek belge
$pyOrnek = static function () use ($pyTarih, $pyTr): Belge {
    $b = new Belge('Ziyaretçi raporu — 1–30 Kasım 2026', $pyTarih);
    $b->altBilgi('Site Adı · alanadi.com · Anonim rapor');
    $b->baslik('Ziyaretçi raporu');
    $b->metin('1–30 Kasım 2026 · Kaynak: ham kayıtlar', ['renk' => Belge::RENK_SOLUK, 'punto' => 9]);
    $b->metin('');
    $b->kutular([['etiket' => 'Toplam ziyaret', 'deger' => 48213, 'alt' => '+%12'], ['etiket' => 'Tekil', 'deger' => '<5'], ['etiket' => 'Ortalama', 'deger' => 1607.1]]);
    $seri = [];
    for ($i = 1; $i <= 30; $i++) {
        $seri[] = ["{$i} Kas", $i % 7 === 0 ? '<5' : 1000 + $i * 37];
    }
    $b->sutunGrafik($seri, ['baslik' => 'Günlük ziyaret']);
    $b->cubukGrafik([['/araclar/kdv-hesaplama', 8123], ['/hakkimizda', '<5'], ['/bos', null], ['/sifir', 0]], ['baslik' => 'Sayfalar']);
    $b->metin("Türkçe: {$pyTr}\nDesteksiz: 漢😀 son", ['punto' => 10]);
    $b->metin(str_repeat('Çokuzunsözcük', 40), ['hiza' => 'sag']);
    $b->metin('Ortada kalın', ['hiza' => 'orta', 'kalin' => true]);
    $satirlar = [];
    for ($i = 1; $i <= 400; $i++) {
        $satirlar[] = ["Satır {$i} — " . ($i % 50 === 0 ? str_repeat('uzun hücre metni ', 30) : 'kısa'), $i * 37, $i % 5 === 0 ? '<5' : $i];
    }
    $b->tablo([['baslik' => 'TABLOBAŞLIĞI', 'oran' => 3], ['baslik' => 'Ziyaret', 'oran' => 1], ['baslik' => 'Tekil', 'oran' => 1]], $satirlar);
    $b->tablo([['baslik' => 'Sorgu'], ['baslik' => 'Adet']], [], ['bos' => 'Eşiği aşan sorgu yok.']);
    $b->tablo([['baslik' => 'K', 'oran' => 1], ['baslik' => 'B', 'oran' => 1]], [[str_repeat('kısaltılacak ', 20), 'x']], ['tasma' => 'kisalt']);
    $b->sayfaSonu();
    $b->sayfaSonu(); // ikinci kez: boş sayfa üretmez
    $s366 = [];
    $g = new DateTimeImmutable('2025-12-06');
    for ($i = 0; $i < 366; $i++) {
        $s366[] = [$g->modify("+{$i} day")->format('d.m'), $i % 40 === 0 ? '<5' : 2000 + ($i % 30) * 50];
    }
    $b->sutunGrafik($s366, ['baslik' => '366 gün']);
    $b->sutunGrafik(array_slice($s366, 1, 7), ['baslik' => '7 gün']);
    $b->sutunGrafik([], ['baslik' => 'Boş']);
    $b->sutunGrafik([['a', 0], ['b', 0]], ['baslik' => 'Hep sıfır']);
    $b->cubukGrafik([]);
    $b->bosluk(500);
    $b->metin('SONMETİN');
    return $b;
};
$pyBelge = $pyOrnek();
$pyPdf = $pyBelge->cikti();
$pySayfa = $pyBelge->sayfaSayisi();
$eq('pdf: örnek belge yapısı geçerli', $pyYapi($pyPdf), []);
$eq('pdf: örnek belge çok sayfa (400 satırlık tablo)', $pySayfa >= 8, true);
$eq('pdf: /Count = sayfa sayısı', str_contains($pyPdf, "/Count {$pySayfa} >>"), true);
$eq('pdf: boyut makul (< 150 KB)', strlen($pyPdf) < 150000, true);
$eq('pdf: cikti() tekrar çağrılabilir, aynı sonuç', $pyBelge->cikti(), $pyPdf);
$eq('pdf: JS / dış bağlantı / gömülü dosya / form yok', preg_match('#/(JavaScript|JS|URI|Launch|EmbeddedFile|EmbeddedFiles|AcroForm|OpenAction|AA|GoToR|SubmitForm)\b#', $pyPdf), 0);
$eq('pdf: Info (Producer, Creator, CreationDate +03\'00\')', [str_contains($pyPdf, '/Producer (Site Adı)'), str_contains($pyPdf, "/CreationDate (D:20261206165000+03'00')")], [true, true]);
$eq('pdf: Info Title UTF-16BE (BOM)', str_contains($pyPdf, '/Title <FEFF' . strtoupper(bin2hex(mb_convert_encoding('Ziyaretçi raporu — 1–30 Kasım 2026', 'UTF-16BE', 'UTF-8'))) . '>'), true);
$eq('pdf: iki yazı tipi CIDFontType2 + Identity-H + ToUnicode', [substr_count($pyPdf, '/Subtype /CIDFontType2'), substr_count($pyPdf, '/Encoding /Identity-H'), substr_count($pyPdf, '/ToUnicode ')], [2, 2, 2]);
$eq('pdf: alt küme adı (ABCDEF+Onest-…)', preg_match_all('#/BaseFont /[A-P]{6}\+Onest-(Regular|Bold)#', $pyPdf), 4);
$eq('pdf: eksik glif → CIDToGIDMap akışı (Regular)', str_contains($pyPdf, '/CIDToGIDMap ') && preg_match('#/CIDToGIDMap \d+ 0 R#', $pyPdf) === 1, true);

$pyAk = $pyAkislar($pyPdf);
$pyCmapMetni = '';
$pyTtf = [];
foreach ($pyAk as [$sozluk, $veri]) {
    if (str_contains($veri, 'begincmap')) {
        $pyCmapMetni .= $veri;
    }
    if (str_contains($sozluk, '/Length1 ')) {
        preg_match('#/Length1 (\d+)#', $sozluk, $l1);
        $pyTtf[] = [(int) $l1[1], $veri];
    }
}
$eq('pdf: ToUnicode ğ, İ, ₺, …, 漢 (eksik glif özgün karakterle), 😀 (vekil çift)', [
    str_contains($pyCmapMetni, '<011F>'), str_contains($pyCmapMetni, '<0130>'), str_contains($pyCmapMetni, '<20BA>'), str_contains($pyCmapMetni, '<2026>'),
    str_contains($pyCmapMetni, '<6F22>'), str_contains($pyCmapMetni, '<D83DDE00>'),
], [true, true, true, true, true, true]);
$eq('pdf: iki gömülü TTF, Length1 = gerçek uzunluk', [count($pyTtf), count(array_filter($pyTtf, static fn ($t) => $t[0] === strlen($t[1])))], [2, 2]);
// Alt küme TTF yeniden okunabilir mi, sağlama toplamı doğru mu, glif numaraları korunmuş mu, kullanılmayan glif boşaltılmış mı?
$pyAltKume = [];
foreach ($pyTtf as [, $ttf]) {
    $pyTmp = (string) tempnam(sys_get_temp_dir(), 'pdfttf');
    file_put_contents($pyTmp, $ttf);
    $yt = YaziTipi::yukle($pyTmp);
    @unlink($pyTmp);
    $toplam = 0;
    foreach (unpack('N*', $ttf . str_repeat("\0", (4 - strlen($ttf) % 4) % 4)) as $v) {
        $toplam = ($toplam + $v) & 0xFFFFFFFF;
    }
    $pyAltKume[] = [$yt->glifSayisi === $pyR->glifSayisi, $yt->glif(0x011F) === $pyR->glif(0x011F), $toplam === 0xB1B0AFBA, strlen($ttf) < 60000];
}
$eq('pdf: alt küme TTF okunur; GID korunur; checkSumAdjustment doğru; küçültülmüş', $pyAltKume, [[true, true, true, true], [true, true, true, true]]);

// İçerik akışları: sayfa içi tüm metin/çizim koordinatları sayfa sınırında mı (taşma yok)?
$pyTasma = 0;
foreach ($pyAk as [$sozluk, $veri]) {
    if (str_contains($sozluk, '/Length1') || str_contains($veri, 'begincmap') || !str_contains($veri, ' Tf ')) {
        continue;
    }
    preg_match_all('/1 0 0 1 (-?[\d.]+) (-?[\d.]+) Tm/', $veri, $tm);
    foreach ($tm[1] as $k => $x) {
        if ((float) $x < 51.0 || (float) $x > 545 || (float) $tm[2][$k] < 20 || (float) $tm[2][$k] > 800) {
            $pyTasma++;
        }
    }
}
$eq('pdf: metin başlangıç noktaları kenar boşlukları içinde', $pyTasma, 0);

// --- 5b. Faz D: sütun grafik değer etiketleri (seyrek/çok noktalı seri), 5'in katı ekseni, '<5' yüksekliği, KPI satır kaydırma.
// İçerik akışı (alt bilgi hariç) — değer etiketi 6 pt (punto 6,5 − 0,5), eksen etiketleri 6,5 pt, '<5' açıklaması 7 pt.
$pyIcerik = static function (Belge $b) use ($pyAkislar): string {
    $ic = '';
    foreach ($pyAkislar($b->cikti()) as [$sozluk, $veri]) {
        if (!str_contains($sozluk, '/Length1') && !str_contains($veri, 'begincmap') && str_contains($veri, ' re ')) {
            $ic .= $veri;
        }
    }
    return $ic;
};
$pyGrafik = static function (array $veri, array $o = []) use ($pyTarih, $pyIcerik): string {
    return $pyIcerik((new Belge('Grafik', $pyTarih))->sutunGrafik($veri, $o));
};
$pyEtiket = static fn (string $ic): int => substr_count($ic, '/F1 6 Tf');
$pySeyrek = [];   // 30 gün: 24 sıfır, 3 sayı (5, 15, 10), 2 '<5', 1 null
for ($i = 1; $i <= 30; $i++) {
    $pySeyrek[] = [sprintf('%02d.11', $i), match ($i) { 4 => 5, 11 => 15, 19 => 10, 7, 23 => '<5', 28 => null, default => 0 }];
}
$pyIcS = $pyGrafik($pySeyrek);
$eq('sutunGrafik otomatik (seyrek 30 gün): yalnız > 0 sütunlara etiket (0/null/<5 yok); <5 açıklaması korunur',
    [$pyEtiket($pyIcS), substr_count($pyIcS, '/F1 7 Tf')], [3, 1]);
$eq('sutunGrafik hepsi: 0 ve <5 dahil her dolu sütun (Faz A davranışı); yok: hiç', [
    $pyEtiket($pyGrafik($pySeyrek, ['etiketler' => 'hepsi'])), $pyEtiket($pyGrafik($pySeyrek, ['etiketler' => 'yok'])),
    substr_count($pyGrafik($pySeyrek, ['etiketler' => 'yok']), '/F1 7 Tf'), $pyEtiket($pyGrafik($pySeyrek, ['etiketler' => 'tuhaf'])),
], [29, 0, 1, 3]);
$pySeri = static function (int $n): array {
    $s = [];
    for ($i = 0; $i < $n; $i++) {
        $s[] = ["g{$i}", ($i * 7) % 11 === 0 ? '<5' : 5 * (1 + ($i * 7) % 11)];
    }
    return $s;
};
$eq('sutunGrafik otomatik: 31 noktada tüm > 0 sütunlar, 32/90/366 noktada yalnız en yüksek; hepsi > 62 noktada hiç', [
    $pyEtiket($pyGrafik($pySeri(31))), $pyEtiket($pyGrafik($pySeri(32))), $pyEtiket($pyGrafik($pySeri(90))), $pyEtiket($pyGrafik($pySeri(366))),
    $pyEtiket($pyGrafik($pySeri(90), ['etiketler' => 'hepsi'])), count(array_filter($pySeri(31), static fn ($r) => is_int($r[1]))),
], [28, 1, 1, 1, 0, 28]);
// Sığmayan etiketler (31 nokta × 6 haneli) → yalnız en yüksek; hep sıfır / hep '<5' → etiket yok.
$pyGenis = [];
for ($i = 0; $i < 31; $i++) {
    $pyGenis[] = ["{$i}", 100000 + $i * 5];
}
$eq('sutunGrafik otomatik: etiket sütuna sığmıyorsa yalnız en yüksek; hep 0 / hep <5 → etiket yok', [
    $pyEtiket($pyGrafik($pyGenis)), $pyEtiket($pyGrafik([['a', 0], ['b', 0]])), $pyEtiket($pyGrafik([['a', '<5'], ['b', 0], ['c', '<5']])),
], [1, 0, 0]);
// En yüksek etiket grafik alanının içinde kalır (son sütun en yüksek, 6 haneli): Tm x + genişlik ≤ sağ kenar.
$pySonTepe = $pySeri(90);
$pySonTepe[89] = ['son', 123455];
preg_match('#/F1 6 Tf 1 0 0 1 ([\d.]+) ([\d.]+) Tm <([0-9A-F]+)> Tj#', $pyGrafik($pySonTepe), $pyTm);
$pyOlc = new Belge('Ölçüm', $pyTarih);
$near('sutunGrafik: en yüksek etiketi sağ kenara kenetlenir (taşmaz; 0,001 pt yuvarlama payı)',
    isset($pyTm[1]) ? (Belge::KENAR + Belge::ICERIK_GENISLIK) - ((float) $pyTm[1] / (72 / 25.4) + $pyOlc->metinGenisligi('123.455', 6)) : -1.0, 0.0, 1e-3);
// '<5' sütunu büyük ölçekte 5 değerli sütundan uzun değil (ikisi de en az 0,3 mm); küçük ölçekte 0,9 mm.
$pyYuk = static function (string $ic, string $renk): array {
    preg_match_all('#' . preg_quote($renk, '#') . ' rg [\d.]+ [\d.]+ [\d.]+ ([\d.]+) re f#', $ic, $m);
    return array_map('floatval', $m[1]);
};
$pyIcB = $pyGrafik([['a', 5000], ['b', 5], ['c', '<5']]);
$pyIcK = $pyGrafik([['a', 15], ['b', 5], ['c', '<5']]);
$pyAna = '0.122 0.231 0.38';      // RENK_ANA
$pySoluk = '0.784 0.824 0.878';   // RENK_ANA_SOLUK (sütun + açıklama örneği 2 mm = 5,67 pt)
$eq("sutunGrafik: '<5' yüksekliği ≤ 5 değerli sütun (büyük ölçek); küçük ölçekte 0,9 mm", [
    min($pyYuk($pyIcB, $pySoluk)) <= min($pyYuk($pyIcB, $pyAna)) + 1e-9, round(min($pyYuk($pyIcK, $pySoluk)) / (72 / 25.4), 2),
], [true, 0.9]);

$pyIcC = $pyIcerik((new Belge('C', $pyTarih))->cubukGrafik([['a', 8000], ['b', 5], ['c', '<5']]));
preg_match_all('#' . preg_quote($pySoluk, '#') . ' rg [\d.]+ [\d.]+ ([\d.]+) [\d.]+ re f#', $pyIcC, $pyCs);
preg_match_all('#' . preg_quote($pyAna, '#') . ' rg [\d.]+ [\d.]+ ([\d.]+) [\d.]+ re f#', $pyIcC, $pyCa);
$eq("cubukGrafik: '<5' çubuğu ≤ 5 değerli çubuk (büyük ölçek)", [count($pyCs[1]), (float) ($pyCs[1][0] ?? 99) <= min(array_map('floatval', $pyCa[1] ?: [0])) + 1e-9], [1, true]);

// KPI kutuları: satır başına en çok 4 (varsayılan), dengeli dağılım, aynı genişlik; ≤ 4 kutu ve enCokSutun değişmez.
$pyKutuSatir = static function (int $n, array $o = []) use ($pyTarih, $pyIcerik): array {
    $k = [];
    for ($i = 0; $i < $n; $i++) {
        $k[] = ['etiket' => "Kutu {$i}", 'deger' => $i % 3 === 0 ? '<5' : 1000 * $i, 'alt' => $i === 2 ? 'alt satır' : null];
    }
    preg_match_all('# RG 0.25 w ([\d.]+) ([\d.]+) ([\d.]+) [\d.]+ re B#', $pyIcerik((new Belge('K', $pyTarih))->kutular($k, $o)), $m, PREG_SET_ORDER);
    $satir = [];
    foreach ($m as $r) {
        $satir[$r[2]] = ($satir[$r[2]] ?? 0) + 1;
    }
    krsort($satir);   // PDF y aşağıdan yukarı: üst satır önce
    return [array_values($satir), count(array_unique(array_column($m, 3)))];
};
$eq('kutular: 1–4 tek satır; 5 → 3+2, 7 → 4+3, 8 → 4+4, 9 → 3+3+3; tüm kutular aynı genişlik', [
    $pyKutuSatir(4), $pyKutuSatir(5), $pyKutuSatir(7), $pyKutuSatir(8), $pyKutuSatir(9),
], [[[4], 1], [[3, 2], 1], [[4, 3], 1], [[4, 4], 1], [[3, 3, 3], 1]]);
$eq('kutular: enCokSutun 6 → 7 kutu 4+3, 6 kutu tek satır; enCokSutun 1 → alt alta; geçersiz → 4', [
    $pyKutuSatir(7, ['enCokSutun' => 6])[0], $pyKutuSatir(6, ['enCokSutun' => 6])[0], $pyKutuSatir(3, ['enCokSutun' => 1])[0], $pyKutuSatir(5, ['enCokSutun' => 'x'])[0],
], [[4, 3], [6], [1, 1, 1], [3, 2]]);
$pyK3 = [['etiket' => 'A', 'deger' => 5], ['etiket' => 'B', 'deger' => '<5'], ['etiket' => 'C', 'deger' => 120]];
$eq('kutular: ≤ 4 kutuda seçenek çıktıyı değiştirmez (geriye uyumlu)',
    (new Belge('K', $pyTarih))->kutular($pyK3)->cikti(), (new Belge('K', $pyTarih))->kutular($pyK3, ['enCokSutun' => 8])->cikti());
$pyKutuSayfa = new Belge('K', $pyTarih);
$pyKutuSayfa->bosluk(225);
$pyKutuSayfa->kutular(array_fill(0, 8, ['etiket' => 'Uzun etiket metni iki satıra taşar mı bakalım', 'deger' => 12345, 'alt' => 'alt bilgi satırı']));
$eq('kutular: sayfa dibinde ikinci satır yeni sayfaya geçer (satır bölünmez)', [$pyKutuSayfa->sayfaSayisi(), $pyYapi($pyKutuSayfa->cikti())], [2, []]);

// --- 6. Dış araçlar (poppler) — cPanel'de yok; geliştirmede zorunlu doğrulama.
$pyArac = static function (string $ad): ?string {
    if (!function_exists('shell_exec')) {
        return null;
    }
    $yol = trim((string) @shell_exec('command -v ' . escapeshellarg($ad) . ' 2>/dev/null'));
    return $yol !== '' ? $yol : null;
};
if ($pyArac('pdfinfo') && $pyArac('pdftotext') && $pyArac('pdffonts') && $pyArac('pdftoppm')) {
    $pyDosya = tempnam(sys_get_temp_dir(), 'pdfd1') . '.pdf';
    file_put_contents($pyDosya, $pyPdf);
    $pyKos = static function (string $komut): array {
        $p = proc_open($komut, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $borular);
        $out = stream_get_contents($borular[1]);
        $err = stream_get_contents($borular[2]);
        fclose($borular[1]);
        fclose($borular[2]);
        return [proc_close($p), (string) $out, (string) $err];
    };
    $q = escapeshellarg($pyDosya);
    [$kod, $info, $err] = $pyKos("pdfinfo {$q}");
    $eq('pdfinfo: hatasız', [$kod, trim($err)], [0, '']);
    $eq('pdfinfo: sayfa sayısı, A4, başlık, üretici, JS yok', [
        preg_match('/^Pages:\s+(\d+)$/m', $info, $m) ? (int) $m[1] : -1,
        str_contains($info, '595.276 x 841.89 pts (A4)'),
        str_contains($info, 'Title:           Ziyaretçi raporu — 1–30 Kasım 2026'),
        str_contains($info, 'Producer:        Site Adı'),
        (bool) preg_match('/^JavaScript:\s+no$/m', $info),
    ], [$pySayfa, true, true, true, true]);
    [$kod, $fonts, $err] = $pyKos("pdffonts {$q}");
    $eq('pdffonts: Onest Regular + Bold gömülü, alt küme, Unicode eşlemli', [
        $kod, preg_match_all('/^[A-P]{6}\+Onest-(Regular|Bold)\s+CID TrueType\s+Identity-H\s+yes yes yes/m', $fonts),
    ], [0, 2]);
    [$kod, $metin, $err] = $pyKos("pdftotext -enc UTF-8 {$q} -");
    $eq('pdftotext: hatasız', [$kod, trim($err)], [0, '']);
    $eq('pdftotext: Türkçe metin birebir geri çıkıyor', str_contains($metin, "Türkçe: {$pyTr}"), true);
    $eq('pdftotext: glifi olmayan karakterler kopyalamada korunur', str_contains($metin, 'Desteksiz: 漢😀 son'), true);
    $eq('pdftotext: başlık, KPI, <5, boş tablo metni, kısaltma, son metin', [
        str_contains($metin, 'Ziyaretçi raporu'), str_contains($metin, '48.213'), str_contains($metin, '1.607,10'), str_contains($metin, '<5'),
        str_contains($metin, 'Eşiği aşan sorgu yok.'), str_contains($metin, 'kısaltılacak kısaltılacak'), str_contains($metin, '…'), str_contains($metin, 'SONMETİN'),
        str_contains($metin, 'Gösterilecek veri yok.'),
    ], array_fill(0, 9, true));
    // Her sayfada "Sayfa X / Y" ve alt bilgi; tablo başlığı tablonun geçtiği her sayfada tekrar.
    $pyAltBilgi = [];
    $pyBaslikTekrar = 0;
    $pyTabloSayfa = 0;
    for ($s = 1; $s <= $pySayfa; $s++) {
        [, $st] = $pyKos("pdftotext -enc UTF-8 -f {$s} -l {$s} {$q} -");
        $pyAltBilgi[] = str_contains($st, "Sayfa {$s} / {$pySayfa}") && str_contains($st, 'Site Adı · alanadi.com · Anonim rapor');
        if (preg_match('/Satır \d+ —/', $st)) {
            $pyTabloSayfa++;
            $pyBaslikTekrar += str_contains($st, 'TABLOBAŞLIĞI') ? 1 : 0;
        }
    }
    $eq('pdftotext: her sayfada alt bilgi + "Sayfa X / Y"', $pyAltBilgi, array_fill(0, $pySayfa, true));
    $eq('pdftotext: tablo başlığı bölünen her sayfada tekrar', [$pyTabloSayfa > 3, $pyBaslikTekrar === $pyTabloSayfa], [true, true]);
    $eq('pdftotext: 400 satırın hepsi var (sıra korunur)', [preg_match_all('/Satır (\d+) —/', $metin, $sm), $sm[1][0] ?? '', $sm[1][399] ?? ''], [400, '1', '400']);
    // Sözcük kutuları: hiçbir sözcük kenar boşluğundan taşmıyor (18 mm = 51,02 pt; 1 pt tolerans).
    [, $bbox] = $pyKos("pdftotext -enc UTF-8 -bbox {$q} -");
    $pyTasan = [];
    preg_match_all('/<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">([^<]*)<\/word>/u', $bbox, $wm, PREG_SET_ORDER);
    foreach ($wm as $w) {
        if ((float) $w[1] < 50.0 || (float) $w[3] > 545.3 || (float) $w[2] < 40 || (float) $w[4] > 830) {
            $pyTasan[] = $w[5];
        }
    }
    $eq('pdftotext -bbox: taşan sözcük yok', [count($wm) > 1000, array_slice($pyTasan, 0, 5)], [true, []]);
    // Faz D: 5'in katı veride Y ekseni etiketleri 5'in katı; yalnız 0/'<5' seride 0–5. Y etiketleri grafiğin solundaki sütunda (x < 70 pt).
    $pyYEksen = static function (array $veri) use ($pyTarih, $pyKos): array {
        $f = tempnam(sys_get_temp_dir(), 'pdfd1y');
        file_put_contents($f, (new Belge('Y', $pyTarih))->sutunGrafik($veri)->cikti());
        [, $bb] = $pyKos('pdftotext -enc UTF-8 -bbox ' . escapeshellarg($f) . ' -');
        @unlink($f);
        preg_match_all('/<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="[\d.]+">([^<]*)<\/word>/u', $bb, $m, PREG_SET_ORDER);
        $y = [];
        foreach ($m as $w) {
            if ((float) $w[3] < 70 && (float) $w[2] < 780) {
                $y[] = [(float) $w[2], $w[4]];
            }
        }
        usort($y, static fn (array $a, array $b): int => $b[0] <=> $a[0]);   // aşağıdan yukarı
        return array_column($y, 1);
    };
    $eq("pdftotext: 5'in katı seride Y ekseni 0/5/10/15 (2/4 yok); yalnız 0 ve '<5' → 0/5; 5'in katı olmayan seri eskisi gibi", [
        $pyYEksen($pySeyrek), $pyYEksen([['a', '<5'], ['b', 0], ['c', '<5']]), $pyYEksen([['a', 0], ['b', 0]]), $pyYEksen([['a', 10], ['b', 3]]),
    ], [['0', '5', '10', '15'], ['0', '5'], ['0', '1', '2', '3'], ['0', '2', '4', '6', '8', '10']]);
    $pyPng = sys_get_temp_dir() . '/pdfd1-' . getmypid();
    [$kod, , $err] = $pyKos('pdftoppm -r 20 -png ' . $q . ' ' . escapeshellarg($pyPng));
    $eq('pdftoppm: tüm sayfalar uyarısız çizilir', [$kod, trim($err), count(glob($pyPng . '*.png') ?: [])], [0, '', $pySayfa]);
    foreach (glob($pyPng . '*.png') ?: [] as $f) {
        @unlink($f);
    }
    @unlink($pyDosya);
    @unlink(substr($pyDosya, 0, -4));
} else {
    echo "BİLGİ: pdfinfo/pdftotext/pdffonts/pdftoppm bulunamadı; PDF dış araç doğrulaması atlandı.\n";
}
