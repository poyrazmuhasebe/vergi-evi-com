<?php
declare(strict_types=1);

/** Emekli maaşı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err). */

use App\Tools\Emeklimaasi\Calculator as EmMaas;

// İçerikteki örnek: 7200 gün, 65.000 TL → %40, 26.000 TL (tamamlama yok)
$r = EmMaas::hesapla(7200, 65000, 2, 90, 23552);
$eq('emeklimaasi örnek', [$r['abo'], $r['aylik'], $r['tamamlama'], $r['odenecek'], $r['yil']], [40.0, 26000.0, 0.0, 26000.0, 20.0]);
// İçerikteki ikinci örnek: 30.000 TL → 12.000, en düşük aylığa tamamlama
$r = EmMaas::hesapla(7200, 30000, 2, 90, 23552);
$eq('emeklimaasi tamamlama', [$r['aylik'], $r['tamamlama'], $r['odenecek']], [12000.0, 11552.0, 23552.0]);
// Kenar: %90 üst sınır (16.200 gün ve üzeri)
$eq('emeklimaasi üst sınır', [EmMaas::hesapla(16200, 50000, 2, 90, 0)['abo'], EmMaas::hesapla(20000, 50000, 2, 90, 0)['aylik']], [90.0, 45000.0]);
// Kenar: kesirli oran ve taban kapalı
$r = EmMaas::hesapla(5475, 33333.33, 2, 90, 0);
$eq('emeklimaasi kesirli', [$r['abo'], $r['aylik'], $r['odenecek']], [30.42, 10138.89, 10138.89]);
// Hatalar
$eq('emeklimaasi gün 0', $err(fn () => EmMaas::hesapla(0, 30000, 2, 90, 0)), 'Prim gün sayısı 1 ile 20.000 arasında olmalıdır.');
$eq('emeklimaasi kazanç', $err(fn () => EmMaas::hesapla(7200, 0, 2, 90, 0)), 'Ortalama aylık kazancı girin (0\'dan büyük olmalı).');
$eq('emeklimaasi taban', $err(fn () => EmMaas::hesapla(7200, 100, 2, 90, -1)), 'En düşük aylık tutarı 0 veya daha büyük olmalıdır.');
// Form girdisi (JS kapalı GET): boş kazanç, hatalı biçim, geçerli girdi
$eq('emeklimaasi girdi boş kazanç', $err(fn () => EmMaas::girdi('10000', '', '2', '23552')), 'Ortalama aylık kazancı girin.');
$eq('emeklimaasi girdi biçim', $err(fn () => EmMaas::girdi('10000', '12a', '2', '0')), 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
$eq('emeklimaasi girdi gün', $err(fn () => EmMaas::girdi('', '30.000', '2', '')), 'Prim gün sayısını tam sayı olarak girin (ör. 7200).');
$eq('emeklimaasi girdi geçerli', EmMaas::girdi('7200', '30.000,50', '2', '0'), ['gun' => 7200, 'kazanc' => 30000.5, 'oran' => 2.0, 'taban' => 0.0]);
// En düşük aylık boş bırakılırsa sessizce 0'a (tamamlama kapalı) dönmez, hata verir
$eq('emeklimaasi girdi boş taban', $err(fn () => EmMaas::girdi('7200', '30.000', '2', '')), 'En düşük emekli aylığını girin (uygulamamak için 0 yazın).');
$eq('emeklimaasi girdi taban biçim', $err(fn () => EmMaas::girdi('7200', '30.000', '2', 'abc')), 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
$eq('emeklimaasi girdi taban 23.552', EmMaas::girdi('7200', '30.000', '2', '23.552')['taban'], 23552.0);
// 5510 md. 29: %2 / 360 gün, en çok %90 (16.200 gün); 7590 s.K. en düşük aylık 23.552 TL
$eq('emeklimaasi 5400 gün kısmi', EmMaas::hesapla(5400, 40000, 2, 90, 23552)['abo'], 30.0);

// --- Kip: 4/b (Bağ-Kur) emekli aylığı, yalnız 2008 sonrası hizmet (docs/arastirma/yeni-araclar/kip-emeklimaasi-4b.md §4)
// 2008 sonrası formül 4/a ile aynı; fark gün şartı (4/b 9.000 gün, 5510 md. 28/2-a) uyarısı
$r = EmMaas::hesapla(9000, 40000, 2, 90, 23552, '4b');
$eq('emeklimaasi 4b 9000 gün taban', [$r['abo'], $r['aylik'], $r['odenecek'], $r['tamamlama'], $r['gunSarti'], $r['gunSartUyari']], [50.0, 20000.0, 23552.0, 3552.0, 9000.0, 0.0]);
$r = EmMaas::hesapla(7200, 65000, 2, 90, 23552, '4b');
$eq('emeklimaasi 4b 7200 gün uyarı', [$r['abo'], $r['odenecek'], $r['gunSartUyari']], [40.0, 26000.0, 1.0]);
$eq('emeklimaasi 4b = 4a tutar', array_slice(EmMaas::hesapla(7200, 65000, 2, 90, 23552, '4b'), 0, 6), array_slice(EmMaas::hesapla(7200, 65000, 2, 90, 23552), 0, 6));
$eq('emeklimaasi 4b 10800 gün', EmMaas::hesapla(10800, 60000, 2, 90, 23552, '4b')['odenecek'], 36000.0);
$eq('emeklimaasi 4b sınır 8999/9000', [EmMaas::hesapla(8999, 60000, 2, 90, 0, '4b')['gunSartUyari'], EmMaas::hesapla(9000, 60000, 2, 90, 0, '4b')['gunSartUyari']], [1.0, 0.0]);
$r = EmMaas::hesapla(100, 60000, 2, 90, 0);
$eq('emeklimaasi 4a gün şartı yok', [$r['gunSarti'], $r['gunSartUyari']], [0.0, 0.0]);
$eq('emeklimaasi statü 4c', $err(fn () => EmMaas::hesapla(7200, 65000, 2, 90, 23552, '4c')), 'Sigortalılık statüsünü seçin (4/a veya 4/b).');
// Form: boş statü 4/a (mevcut davranış), geçersiz değer hata
$eq('emeklimaasi form statü', [EmMaas::statu(''), EmMaas::statu('4a'), EmMaas::statu(' 4b ')], ['4a', '4a', '4b']);
$eq('emeklimaasi form statü geçersiz', $err(fn () => EmMaas::statu('4c')), 'Sigortalılık statüsünü seçin (4/a veya 4/b).');

// Denetim Y2-B m5: geçersiz statü (JS kapalı) → hataAlan = 'statu', seçim grubu aria-invalid
$emRender = static function (array $get): string {
    $keep = $_GET;
    $_GET = $get;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = '/araclar/emekli-maasi-hesaplama';
    ob_start();
    try {
        $tool = App\Core\Tools::bySlug('emekli-maasi-hesaplama');
        if ($tool) {
            (new App\Controllers\ToolController())->show(new App\Core\Request(), $tool);
        }
    } finally {
        $html = (string) ob_get_clean();
        $_GET = $keep;
    }
    return $html;
};
$h = $emRender(['gun' => '9000', 'kazanc' => '40.000', 'statu' => '4c']);
$eq('emeklimaasi form geçersiz statü: alan işaretli', [(bool) preg_match('/aria-labelledby="emeklimaasi-statu-lbl" aria-invalid="true"/', $h), str_contains($h, 'Sigortalılık statüsünü seçin')], [true, true]);
$h = $emRender(['gun' => '0', 'kazanc' => '40.000', 'statu' => '4b']);
$eq('emeklimaasi form gün hatası: gün işaretli, statü değil', [(bool) preg_match('/name="gun"[^>]*aria-invalid="true"|aria-invalid="true"[^>]*name="gun"/', $h), (bool) preg_match('/emeklimaasi-statu-lbl" aria-invalid/', $h)], [true, false]);
