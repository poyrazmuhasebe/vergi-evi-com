<?php
declare(strict_types=1);

/** Değer artış kazancı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err, $d kullanılır). */

use App\Core\Yiufe;
use App\Tools\Degerartis\Calculator as Dak;

// İçerikteki örnek
$r = Dak::hesapla(2000000, 6000000, $d('2023-03-15'), $d('2026-06-10'), 1900, 4180, 40000, 90000, 150000);
$eq('dak içerik örneği', [$r['muaf'], $r['dolum'], $r['endekslendi'], round($r['endeksArtis'], 2), $r['endeksliMaliyet'], $r['kazanc'], $r['istisna'], $r['matrah'], $r['vergi']],
    [false, '15.03.2028', true, 120.0, 4488000.0, 1422000.0, 150000.0, 1272000.0, 327700.0]);
// VUK md. 18: süre yıldönümü günü biter; yıldönümündeki satış vergiye tabi, ertesi gün muaf
$r = Dak::hesapla(1000000, 3000000, $d('2021-03-15'), $d('2026-03-15'));
$eq('dak dolum günü vergiye tabi', [$r['muaf'], $r['dolum'], $r['muafIlkGun']], [false, '15.03.2026', '16.03.2026']);
// Yıldönümü uyarısı: yalnız satış tam dolum gününe denk geldiğinde
$eq('dak yıldönümü uyarısı', [$r['yildonumu'], Dak::hesapla(1000000, 3000000, $d('2021-03-15'), $d('2026-03-16'))['yildonumu'], Dak::hesapla(1000000, 3000000, $d('2021-03-15'), $d('2026-03-14'))['yildonumu']], [true, false, false]);
$eq('dak yıldönümü 29 Şubat', Dak::hesapla(1000000, 3000000, $d('2024-02-29'), $d('2029-02-28'))['yildonumu'], true);
$eq('dak yıldönümü 4 yıl', Dak::hesapla(100000, 200000, $d('2006-06-01'), $d('2010-06-01'))['yildonumu'], true);
$eq('dak dolum ertesi muaf', Dak::hesapla(1000000, 3000000, $d('2021-03-15'), $d('2026-03-16'))['muaf'], true);
$r = Dak::hesapla(1000000, 3000000, $d('2021-03-15'), $d('2026-03-14'), null, null, 0, 0, 150000);
$eq('dak dolumdan önce', [$r['muaf'], $r['kazanc'], $r['matrah']], [false, 2000000.0, 1850000.0]);
$eq('dak muafta vergi yok', Dak::hesapla(1000000, 3000000, $d('2020-01-01'), $d('2026-01-01'))['vergi'], 0.0);
// 2007 öncesi edinimde süre 4 yıl
$r = Dak::hesapla(100000, 200000, $d('2006-06-01'), $d('2010-06-01'));
$eq('dak 2007 öncesi', [$r['sureYil'], $r['muaf']], [4, false]);
$eq('dak 2007 öncesi ertesi', Dak::hesapla(100000, 200000, $d('2006-06-01'), $d('2010-06-02'))['muaf'], true);
// Endeks artışı %10 eşiği: tam %10 endekslenir, altı endekslenmez
$eq('dak eşik %10', Dak::hesapla(1000000, 1500000, $d('2025-01-10'), $d('2026-01-10'), 100, 110)['endekslendi'], true);
$r = Dak::hesapla(1000000, 1500000, $d('2025-01-10'), $d('2026-01-10'), 100, 109.99);
$eq('dak eşik altı', [$r['endekslendi'], $r['endeksliMaliyet']], [false, 1000000.0]);
// Kazanç istisnanın altında: vergi yok; zarar sıfırlanır
$r = Dak::hesapla(1000000, 1100000, $d('2025-01-10'), $d('2026-01-10'), null, null, 0, 0, 150000);
$eq('dak istisna altı', [$r['kazanc'], $r['istisna'], $r['matrah'], $r['vergi']], [100000.0, 100000.0, 0.0, 0.0]);
$eq('dak zarar', Dak::hesapla(1000000, 900000, $d('2025-01-10'), $d('2026-01-10'))['kazanc'], 0.0);
// Diğer gelirlerle birlikte: 500.000 diğer matrah + 100.000 kazanç matrahı → %27 diliminden 27.000
$eq('dak diğer gelir', Dak::hesapla(1000000, 1250000, $d('2025-01-10'), $d('2026-01-10'), null, null, 0, 0, 150000, 500000)['vergi'], 27000.0);
// Hatalar
$eq('dak tarih sırası', $err(fn () => Dak::hesapla(1, 2, $d('2026-02-01'), $d('2026-01-01'))), 'Satış tarihi alış tarihinden önce olamaz.');
$eq('dak tek endeks', $err(fn () => Dak::hesapla(1, 2, $d('2025-01-01'), $d('2026-01-01'), 100, null)), 'Endekslemeyi kullanmak için iki endeks değerini birlikte girin.');
$eq('dak alış bedeli', $err(fn () => Dak::hesapla(0, 2, $d('2025-01-01'), $d('2026-01-01'))), 'Alış bedelini girin (0\'dan büyük olmalı).');
// 29 Şubat alışı: VUK md. 18 gereği süre son yılın Şubat ayının son günü (28.02.2029) biter; 01.03.2029 vergisiz
$r = Dak::hesapla(1000000, 3000000, $d('2024-02-29'), $d('2029-02-28'));
$eq('dak 29 Şubat dolum', [$r['dolum'], $r['muafIlkGun'], $r['muaf']], ['28.02.2029', '01.03.2029', false]);
$eq('dak 29 Şubat ertesi muaf', Dak::hesapla(1000000, 3000000, $d('2024-02-29'), $d('2029-03-01'))['muaf'], true);
$eq('dak dolum yardımcı', Dak::dolum($d('2021-03-15'), 5)->format('Y-m-d'), '2026-03-15');
// 4 yıllık sürede 29 Şubat artık yıla denk gelir: 29.02.2004 + 4 yıl = 29.02.2008
$eq('dak 29 Şubat 4 yıl', Dak::dolum($d('2004-02-29'), 4)->format('Y-m-d'), '2008-02-29');

// Yİ-ÜFE otomatik doldurma (Calculator::endeksler + App\Core\Yiufe): boş alan → işlem ayından önceki ayın tablo değeri
$e = Dak::endeksler(null, null, $d('2023-03-15'), $d('2026-06-10'));
$eq('dak endeks tablodan', [$e['alis'], $e['satis'], $e['kaynak'], $e['ay'], $e['uyari']],
    [2138.04, 5454.58, ['alis' => 'tablo', 'satis' => 'tablo'], ['alis' => '2023-02', 'satis' => '2026-05'], []]);
// İçerikteki örnek (gerçek tablo değerleriyle)
$r = Dak::hesapla(2000000, 6000000, $d('2023-03-15'), $d('2026-06-10'), $e['alis'], $e['satis'], 40000, 90000, 150000);
$near('dak içerik örneği (tablo)', [round($r['endeksArtis'], 2), $r['endeksliMaliyet'], $r['kazanc'], $r['matrah'], $r['vergi']],
    [155.12, 5204459.79, 705540.21, 555540.21, 112495.86]);
// Kullanıcının girdiği değer önceliklidir; diğer taraf tablodan
$e = Dak::endeksler(2000.0, null, $d('2023-03-15'), $d('2026-06-10'));
$eq('dak endeks kullanıcı önceliği', [$e['alis'], $e['satis'], $e['kaynak']], [2000.0, 5454.58, ['alis' => 'kullanici', 'satis' => 'tablo']]);
// Ocak işlemi → önceki yılın Aralık değeri
$eq('dak endeks Ocak → Aralık', Dak::endeksler(null, null, $d('2021-01-05'), $d('2026-01-20'))['ay'], ['alis' => '2020-12', 'satis' => '2025-12']);
// Henüz yayımlanmamış ay (Aralık 2026 satışı → Kasım 2026): uyarı, öbür taraf tablodan geldiği için endekslemesiz
$e = Dak::endeksler(null, null, $d('2024-05-10'), $d('2026-12-05'));
$eq('dak endeks yayımlanmamış ay', [$e['alis'], $e['satis'], $e['kaynak'], $e['uyari']], [null, null, ['alis' => null, 'satis' => null], [
    'Satış ayından önceki ayın (Kasım 2026) Yİ-ÜFE değeri henüz yayımlanmadı (son veri: Ekim 2026); endeksleme için değeri elle girin.',
    'Endeksleme yapılmadan hesaplandı.',
]]);
// Eksik ay elle girilirse diğer taraf tablodan tamamlanır
$e = Dak::endeksler(null, 6100.0, $d('2024-05-10'), $d('2026-12-05'));
$eq('dak endeks eksik ay elle', [$e['alis'], $e['satis'], $e['kaynak'], $e['uyari']], [Yiufe::get('2024-04'), 6100.0, ['alis' => 'tablo', 'satis' => 'kullanici'], []]);
// 2006 öncesi alış (Ocak 2006 alışı → Aralık 2005)
$e = Dak::endeksler(null, null, $d('2006-01-20'), $d('2009-03-01'));
$eq('dak endeks 2006 öncesi', [$e['alis'], $e['satis'], $e['uyari'][0]], [null, null,
    'Alış ayından önceki ayın (Aralık 2005) Yİ-ÜFE değeri tabloda yok (tablo Ocak 2006 ayından başlar); endeksleme için değeri elle girin.']);
// Eksik taraf + kullanıcının girdiği öbür taraf: değer korunur, hesap "iki endeks birlikte" hatası verir
$e = Dak::endeksler(3000.0, null, $d('2024-05-10'), $d('2026-12-05'));
$eq('dak endeks eksik + kullanıcı', [$e['alis'], $e['satis'], count($e['uyari'])], [3000.0, null, 1]);
$eq('dak endeks eksik + kullanıcı hata', $err(fn () => Dak::hesapla(1, 2, $d('2024-05-10'), $d('2026-12-05'), $e['alis'], $e['satis'])), 'Endekslemeyi kullanmak için iki endeks değerini birlikte girin.');
// Tarih yoksa doldurma yapılmaz
$eq('dak endeks tarih yok', Dak::endeksler(null, null, null, $d('2026-06-10'))['alis'], null);
// Verilen tablo kullanılır (ayar değişince araç da değişir)
$eq('dak endeks özel tablo', Dak::endeksler(null, null, $d('2020-02-10'), $d('2020-03-10'), ['2020-01' => 100.0, '2020-02' => 120.0])['satis'], 120.0);

// Sunucu yolu (JS kapalı): boş endeks alanlarıyla form, tablo değerleriyle hesaplanır; tablo sayfaya JSON olarak gömülür
$dakRender = static function (array $get): string {
    $keep = [$_GET, $_SERVER['REQUEST_URI'] ?? null];
    $_GET = $get;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = '/araclar/deger-artis-kazanci-hesaplama';
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new App\Controllers\ToolController())->show(new App\Core\Request(), App\Core\Tools::bySlug('deger-artis-kazanci-hesaplama') ?? []);
    } catch (Throwable $ex) {
        echo 'ISTISNA: ' . $ex->getMessage();
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        [$_GET, $_SERVER['REQUEST_URI']] = $keep;
    }
    return $html;
};
$dakHtml = $dakRender(['alis_bedel' => '2.000.000', 'satis_bedel' => '6.000.000', 'alis_tarih' => '2023-03-15', 'satis_tarih' => '2026-06-10', 'alis_gider' => '40.000', 'satis_gider' => '90.000']);
$eq('dak sunucu: tablo değerleriyle sonuç', [
    str_contains($dakHtml, '112.495,86 TL'), str_contains($dakHtml, '2.138,04 (tablodan) / 5.454,58 (tablodan)'),
    str_contains($dakHtml, 'placeholder="2.138,04"'), str_contains($dakHtml, 'Mayıs 2026 endeksi: 5.454,58 (Yİ-ÜFE tablosu)'),
    str_contains($dakHtml, '<script type="application/json" id="yiufe-data">{"2006-01":123.51,'), str_contains($dakHtml, '/oranlar/yi-ufe-endeksi'),
], [true, true, true, true, true, true]);
$dakHtml = $dakRender(['alis_bedel' => '2.000.000', 'satis_bedel' => '6.000.000', 'alis_tarih' => '2023-03-15', 'satis_tarih' => '2026-06-10', 'alis_endeks' => '2.000', 'satis_endeks' => '5.000']);
$eq('dak sunucu: girilen değer önceliği', str_contains($dakHtml, '2.000,00 (girilen) / 5.000,00 (girilen)'), true);
$dakHtml = $dakRender(['alis_bedel' => '2.000.000', 'satis_bedel' => '6.000.000', 'alis_tarih' => '2024-05-10', 'satis_tarih' => '2026-12-05']);
$eq('dak sunucu: yayımlanmamış ay uyarısı', [str_contains($dakHtml, 'Kasım 2026) Yİ-ÜFE değeri henüz yayımlanmadı'), str_contains($dakHtml, 'Endeksleme yapılmadan hesaplandı.'), str_contains($dakHtml, 'Girilmedi')], [true, true, true]);
