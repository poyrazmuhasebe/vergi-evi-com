<?php
declare(strict_types=1);

/** Stok maliyeti testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err kullanılır). */

use App\Tools\Stokmaliyet\Calculator as Sm;

// İçerikteki ders kitabı örneği (5 hareket).
$h = Sm::satirlar(
    ['2026-01-02', '2026-01-10', '2026-01-15', '2026-01-20', '2026-01-25'],
    ['giris', 'giris', 'cikis', 'giris', 'cikis'],
    ['100', '200', '150', '150', '200'],
    ['10,00', '12', '', '13', '']
);
$eq('sm satır sayısı', count($h), 5);
$r = Sm::hesapla($h, 'hao');
$hao = $r['hepsi']['hao'];
$dsao = $r['hepsi']['dsao'];
$fifo = $r['hepsi']['fifo'];
$eq('sm seçili', $r['secili']['smm'], 4133.33);
$eq('sm hao çıkışlar', array_column(array_filter($hao['rows'], fn ($x) => $x['tur'] === 'cikis'), 'tutar'), [1700.0, 2433.33]);
$eq('sm hao sonuç', [$hao['smm'], $hao['kalanTutar'], $hao['kalanMiktar']], [4133.33, 1216.67, 100.0]);
$near('sm hao ortalama', $hao['rows'][3]['kalanTutar'] / $hao['rows'][3]['kalanMiktar'], 12.1667, 0.0001);
$eq('sm dsao sonuç', [$dsao['smm'], $dsao['kalanTutar'], $dsao['rows'][2]['tutar'], $dsao['rows'][4]['tutar']], [4161.11, 1188.89, 1783.33, 2377.78]);
$eq('sm dsao ara kalan yok', [$dsao['rows'][2]['kalanTutar'], $dsao['rows'][4]['kalanTutar']], [null, 1188.89]);
$eq('sm fifo sonuç', [$fifo['smm'], $fifo['kalanTutar'], $fifo['rows'][2]['tutar'], $fifo['rows'][4]['tutar']], [4050.0, 1300.0, 1600.0, 2450.0]);
$eq('sm fifo açıklama', $fifo['rows'][2]['aciklama'], '100 × 10,00 + 50 × 12,00');
$eq('sm fifo katman', $fifo['katman'], [['miktar' => 100.0, 'birim' => 13.0, 'tutar' => 1300.0]]);
// Üç yöntemde SMM + kalan = toplam giriş (kuruşu kuruşuna)
foreach ($r['hepsi'] as $k => $y) {
    $eq("sm tutarlılık $k", [$y['girisTutar'], round($y['smm'] + $y['kalanTutar'], 2)], [5350.0, 5350.0]);
}

// Kenar: kuruş artığı — 3 birim 10 TL (3,3333 ortalama), üç ayrı 1 birimlik çıkış; stok sıfırlanınca artık son çıkışa.
$h2 = Sm::satirlar(['', '', '', ''], ['giris', 'cikis', 'cikis', 'cikis'], ['3', '1', '1', '1'], ['3,333333', '', '', '']);
foreach (['hao', 'dsao', 'fifo'] as $k) {
    $y = Sm::hesapla($h2, $k)['secili'];
    $eq("sm kuruş artığı $k", [$y['girisTutar'], $y['smm'], $y['kalanTutar'], $y['kalanMiktar'], $y['kalanBirim']], [10.0, 10.0, 0.0, 0.0, null]);
}
$y = Sm::hao($h2);
// Hareketli ortalama, kuruşa yuvarlanmış kalan değerden yeniden hesaplanır: 6,67 / 2 = 3,335 → 3,34.
$eq('sm hao kuruş dağılımı', array_column($y['rows'], 'tutar'), [10.0, 3.33, 3.34, 3.33]);
$y = Sm::dsao($h2);
$eq('sm dsao kuruş dağılımı', array_column($y['rows'], 'tutar'), [10.0, 3.33, 3.33, 3.34]);

// Kenar: ondalık miktar, çok katmanlı FIFO, rastgele yuvarlama — tutarlılık her yöntemde korunur.
$h3 = Sm::satirlar(
    ['2026-03-01', '2026-03-02', '2026-03-02', '2026-03-05', '2026-03-09', '2026-03-10', '2026-03-31'],
    ['giris', 'giris', 'cikis', 'giris', 'cikis', 'giris', 'cikis'],
    ['12,5', '7,25', '15', '3', '6,75', '10', '4,333'],
    ['17,37', '18,111', '', '19,999', '', '16,4', '']
);
foreach (['hao', 'dsao', 'fifo'] as $k) {
    $y = Sm::hesapla($h3, $k)['secili'];
    $eq("sm ondalık tutarlılık $k", round($y['smm'] + $y['kalanTutar'], 2), $y['girisTutar']);
    $eq("sm ondalık kalan miktar $k", $y['kalanMiktar'], 6.667);
}
$y = Sm::fifo($h3);
$eq('sm fifo çok katman', [$y['rows'][2]['tutar'], $y['rows'][2]['aciklama']], [262.41, '12,5 × 17,37 + 2,5 × 18,111']);

// Boş satırlar atlanır; tarih isteğe bağlı
$eq('sm boş satır', count(Sm::satirlar(['', '2026-01-01', ''], ['giris', 'giris', 'cikis'], ['', '5', ''], ['', '2', ''])), 1);

// Hatalar
$eq('sm negatif stok', $err(fn () => Sm::satirlar(['', '', ''], ['giris', 'cikis', 'cikis'], ['10', '6', '5'], ['1', '', ''])),
    '3. satır: çıkış miktarı (5) eldeki stoktan (4) fazla. Stok eksiye düşemez; eksik girişi ekleyin veya hareketleri tarih sırasıyla girin.');
$eq('sm ilk hareket çıkış', $err(fn () => Sm::satirlar([''], ['cikis'], ['1'], [''])),
    '1. satır: çıkış miktarı (1) eldeki stoktan (0) fazla. Stok eksiye düşemez; eksik girişi ekleyin veya hareketleri tarih sırasıyla girin.');
$eq('sm birim eksik', $err(fn () => Sm::satirlar([''], ['giris'], ['10'], [''])), '1. satır: giriş için birim maliyeti girin (ör. 12,50).');
$eq('sm miktar geçersiz', $err(fn () => Sm::satirlar([''], ['giris'], ['0'], ['5'])), "1. satır: miktarı 0'dan büyük bir sayı olarak girin (ör. 150 veya 12,5).");
$eq('sm tarih sırası', $err(fn () => Sm::satirlar(['2026-02-01', '2026-01-31'], ['giris', 'giris'], ['1', '1'], ['1', '1'])),
    '2. satır: tarih bir önceki hareketten önce; hareketleri tarih sırasıyla girin.');
$eq('sm tarih geçersiz', $err(fn () => Sm::satirlar(['2026-02-30'], ['giris'], ['1'], ['1'])), '1. satır: tarih geçersiz.');
$eq('sm boş', $err(fn () => Sm::satirlar(['', ''], ['giris', 'giris'], ['', ''], ['', ''])), 'En az bir giriş hareketi girin (miktar ve birim maliyet).');

// JS kapalıyken sorgu
$q = ['yontem' => 'fifo', 'tarih' => ['', '', ''], 'tur' => ['giris', 'giris', 'cikis'], 'miktar' => ['100', '200', '150'], 'birim' => ['10', '12', '']];
$s = Sm::sorgu($q);
$eq('sm sorgu', [$s['hata'], $s['girdi'], $s['sonuc']['secili']['smm'], $s['in']['yontem']], [null, true, 1600.0, 'fifo']);
$s = Sm::sorgu(['yontem' => 'lifo'] + $q);
$eq('sm sorgu yöntem varsayılan', [$s['in']['yontem'], $s['sonuc']['secili']['smm']], ['hao', 1700.0]);
$s = Sm::sorgu(['tur' => ['cikis'], 'miktar' => ['5'], 'birim' => ['']]);
$eq('sm sorgu hata', [$s['sonuc'], str_starts_with((string) $s['hata'], '1. satır: çıkış miktarı')], [null, true]);
$eq('sm sorgu girdi yok', [Sm::sorgu([])['girdi'], Sm::sorgu([])['sonuc']], [false, null]);
// Sınır aşımı: kırpılmaz, hata verilir (JS ile aynı metin)
$uzun = '1' . str_repeat('0', 40); // 41 karakter
$eq('sm uzun miktar', $err(fn () => Sm::satirlar([''], ['giris'], [$uzun], ['1'])), '1. satır: miktarı en çok 40 karakterle girin.');
$eq('sm uzun birim', $err(fn () => Sm::satirlar(['', ''], ['giris', 'giris'], ['1', '1'], ['1', str_repeat('9', 41)])), '2. satır: giriş birim maliyetini en çok 40 karakterle girin.');
$eq('sm uzun tarih', $err(fn () => Sm::satirlar([str_repeat('x', 41)], ['giris'], ['1'], ['1'])), '1. satır: tarih en çok 40 karakter olabilir.');
$eq('sm uzun tür', $err(fn () => Sm::satirlar([''], [str_repeat('ç', 41)], ['1'], ['1'])), '1. satır: işlem türü en çok 40 karakter olabilir.');
$eq('sm 40 karakter geçerli', count(Sm::satirlar([''], ['giris'], ['  ' . str_repeat('0', 39) . '1  '], ['1'])), 1);
$eq('sm satır sınırı', $err(fn () => Sm::satirlar(array_fill(0, 81, ''), array_fill(0, 81, 'giris'), array_fill(0, 81, ''), array_fill(0, 81, ''))),
    'En fazla 80 satır gönderilebilir; boş satırları silin.');
$s = Sm::sorgu(['tur' => ['giris'], 'miktar' => [str_repeat('1', 100)], 'birim' => ['1']]);
$eq('sm sorgu uzun girdi', [$s['sonuc'], $s['hata']], [null, '1. satır: miktarı en çok 40 karakterle girin.']);
$q81 = ['tur' => array_fill(0, 90, 'giris'), 'miktar' => array_merge(['10'], array_fill(0, 88, ''), ['5']), 'birim' => array_merge(['1'], array_fill(0, 88, ''), ['2'])];
$s = Sm::sorgu($q81);
$eq('sm sorgu 80 satır sonrası atılmaz', [$s['sonuc'], $s['hata'], count($s['in']['satirlar'])], [null, 'En fazla 80 satır gönderilebilir; boş satırları silin.', 81]);
$eq('sm birim gösterimi', [Sm::birimTxt(12.0), Sm::birimTxt(11.333333), Sm::birimTxt(18.111)], ['12,00', '11,3333', '18,111']);
