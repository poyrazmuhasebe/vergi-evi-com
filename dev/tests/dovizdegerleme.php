<?php
declare(strict_types=1);

/** Döviz değerleme testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err). */

use App\Tools\Dovizdegerleme\Calculator as Dd;

// İçerikteki örnek (31.12.2025 kurları: USD 42,8623, EUR 50,4532); ilk satır kayıt kuruyla, diğerleri kayıtlı TL ile
$r = Dd::sorgu([
    'kayit_turu' => 'tl', 'degerleme' => '2025-12-31',
    'tur' => ['banka', 'alacak', 'borc', 'kredi', 'banka'], 'doviz' => ['USD', 'EUR', 'USD', 'EUR', 'USD'],
    'tutar' => ['20.000', '15.000', '30.000', '40.000', ''], 'kayit' => ['830.000,00', '735.000', '1.290.000', '1.880.000', ''],
    'kur' => ['42,8623', '50,4532', '42,8623', '50,4532', ''],
], '2026-12-31');
$s = $r['sonuc'];
$near('döviz örnek yeni', array_column($s['rows'], 'yeni'), [857246, 756798, 1285869, 2018128]);
$near('döviz örnek fark', array_column($s['rows'], 'fark'), [27246, 21798, -4131, 138128]);
$eq('döviz örnek yön', array_column($s['rows'], 'sonuc'), ['gelir', 'gelir', 'gelir', 'gider']);
$near('döviz örnek toplam', [$s['gelir'], $s['gider'], $s['net']], [53175, 138128, -84953]);
$near('döviz varlık/kaynak ayrı', [$s['varlikEski'], $s['varlikYeni'], $s['kaynakEski'], $s['kaynakYeni']], [1565000, 1614044, 3170000, 3303997]);
$eq('döviz örnek kayıtlar', $s['kayitlar'], [
    ['102 Bankalar', '646 Kambiyo Kârları', 27246.0], ['120 Alıcılar', '646 Kambiyo Kârları', 21798.0],
    ['320 Satıcılar', '646 Kambiyo Kârları', 4131.0], ['656 Kambiyo Zararları', '300 Banka Kredileri', 138128.0],
]);

// Kenar: kayıt kuru girişi ve aynı hesap çiftinin toplanması; kasada kur düşüşü → 656
$k = Dd::hesapla([
    ['tur' => 'banka', 'doviz' => 'USD', 'tutar' => 20000.0, 'kayit' => 41.5, 'kur' => 42.8623],
    ['tur' => 'banka', 'doviz' => 'EUR', 'tutar' => 1000.0, 'kayit' => 49.0, 'kur' => 50.4532],
    ['tur' => 'kasa', 'doviz' => 'USD', 'tutar' => 500.0, 'kayit' => 43.10, 'kur' => 42.8323],
], true);
$near('döviz kayıt kuru', [$k['rows'][0]['eski'], $k['rows'][0]['fark'], $k['rows'][2]['fark']], [830000, 27246, -133.85]);
$eq('döviz kayıt toplama', $k['kayitlar'], [['102 Bankalar', '646 Kambiyo Kârları', 28699.2], ['656 Kambiyo Zararları', '100 Kasa', 133.85]]);
// Kenar: fark sıfır → kayıt yok
$z = Dd::hesapla([['tur' => 'alacak', 'doviz' => 'GBP', 'tutar' => 100.0, 'kayit' => 5781.59, 'kur' => 57.8159]], false);
$eq('döviz fark yok', [$z['rows'][0]['sonuc'], $z['kayitlar'], $z['net']], ['yok', [], 0.0]);

// Hatalar
$eq('döviz hata kur', Dd::sorgu(['tutar' => ['', '100'], 'kayit' => ['', '4000'], 'kur' => ['', ''], 'tur' => ['banka', 'banka'], 'doviz' => ['USD', 'USD']], '2026-12-31')['hata'], '2. satırın değerleme kurunu girin (0\'dan büyük, ör. 42,8623).');
$eq('döviz hata boş gönderim', Dd::sorgu(['tutar' => ['']], '2026-12-31')['hata'], 'En az bir dövizli hesabın tutarını, kayıtlı değerini ve değerleme kurunu girin.');
$eq('döviz hata tür', $err(fn () => Dd::hesapla([['tur' => 'x', 'doviz' => 'USD', 'tutar' => 1.0, 'kayit' => 1.0, 'kur' => 1.0]], false)), '1. satırın hesap türünü seçin.');
$eq('döviz varsayılan tarih', Dd::sorgu([], '2026-12-31')['in']['degerleme'], '2026-12-31');

// Dış denetim F2a: varsayılan değerleme günü = min(dönem yılının 31.12'si, bugün), Türkiye saati (Ocak–Mart önceki yıl sonu)
$ddV = static fn (string $s): string => Dd::varsayilanTarih(new DateTimeImmutable($s, new DateTimeZone('Europe/Istanbul')));
$eq('dd F2a varsayılan tarih: Aralık içi bugün, 31.12 kendisi, Ocak–Mart önceki yıl sonu, Nisan bugün', [$ddV('2026-12-06 10:00'), $ddV('2026-12-31 09:00'),
    $ddV('2027-02-15 12:00'), $ddV('2027-03-31 23:00'), $ddV('2027-04-01 00:30')], ['2026-12-06', '2026-12-31', '2026-12-31', '2026-12-31', '2027-04-01']);
$eq('dd F2a varsayılan tarih: UTC 21:30 (TR ertesi gün 00:30) Türkiye günüyle', Dd::varsayilanTarih(new DateTimeImmutable('2026-12-06 21:30', new DateTimeZone('UTC'))), '2026-12-07');
$eq('dd F2a varsayılan tarih hiçbir zaman gelecek değil (bugün, TR)', Dd::varsayilanTarih() <= (new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d'), true);

// F2b/F2c: araç sayfası — varsayılan tarih, Enter'ın tetiklediği ilk submit "Değerlemeyi hesapla", TCMB düğmesi JS'siz de submit, açıklama
if (class_exists(App\Controllers\ToolController::class) && App\Core\Tools::bySlug('doviz-degerleme-hesaplama')) {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = '/araclar/doviz-degerleme-hesaplama';
    $ddKeep = $_GET;
    $_GET = [];
    set_error_handler(static fn (int $no, string $msg): bool => str_contains($msg, 'header') || str_contains($msg, 'response code'));
    ob_start();
    try {
        (new App\Controllers\ToolController())->show(new App\Core\Request(), App\Core\Tools::bySlug('doviz-degerleme-hesaplama'));
    } finally {
        $ddHtml = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $ddKeep;
    }
    preg_match('#<form class="tool-form".*?</form>#s', $ddHtml, $ddForm);
    preg_match_all('#<button\b[^>]*\btype="submit"[^>]*>([^<]*)#', $ddForm[0] ?? '', $ddSub);
    $eq('dd F2b: formdaki ilk submit "Değerlemeyi hesapla" (Enter), ikinci TCMB doldur (JS kapalıyken tcmb=1 POST)', [$ddSub[1] ?? [],
        (bool) preg_match('#<button[^>]*type="submit"[^>]*name="tcmb" value="1"[^>]*data-tcmb#', $ddForm[0] ?? '')],
        [['Değerlemeyi hesapla', 'TCMB kurlarını değerleme gününe göre doldur'], true]);
    $eq('dd F2a: sayfada varsayılan değerleme günü bugün/dönem sonu (gelecek değil)', str_contains($ddHtml, 'name="degerleme" min="2000-01-01" max="2100-12-31" value="' . Dd::varsayilanTarih() . '"'), true);
    $eq('dd F2c: açıklama gerçek kullanımı anlatır', [str_contains($ddHtml, 'Yalnız kayıt tarihinde kullanılır'), str_contains($ddHtml, '"TCMB kurlarını doldur" bu günün geçerli kurlarını alır')], [false, true]);
}
