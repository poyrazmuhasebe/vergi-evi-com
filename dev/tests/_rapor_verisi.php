<?php
declare(strict_types=1);

/**
 * Anonim PDF rapor verisi (D2; docs/planlar/pdf-rapor/D2.md): Donem (hazır dönemler, özel aralık doğrulaması, Türkçe etiketler, yıl
 * geçişi, ham veri kapsamı), Gizlilik (küçük sayı, oran, sorgu süzgeci, yol süzgeci, alan adı, "Diğer" birleştirme), ZiyaretciRaporu ve
 * AramaRaporu (sahte veriyle: IP, şehir, UA, kimlik, yönetim yolu, kişisel veri biçimli aramalar, 1 ziyaretli ülke — hiçbiri çıktıda yok;
 * küçük sayılar '<5'; toplamlar panelle aynı). Fikstür IP'leri belgelenmiş örnek adresler (203.0.113.x). dev/test-araclar.php yükler.
 */

use App\Core\Arama\Gunluk;
use App\Core\Config;
use App\Core\Database;
use App\Core\Rapor\AramaRaporu;
use App\Core\Rapor\Donem;
use App\Core\Rapor\Gizlilik;
use App\Core\Rapor\ZiyaretciRaporu;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\Rapor;

$rvTz = new DateTimeZone('Europe/Istanbul');
$rvAn = new DateTimeImmutable('2026-11-20 15:00:00', $rvTz);
$rvD = static fn (array $g, ?DateTimeImmutable $an = null): Donem => Donem::coz($g, $an ?? $rvAn);
$rvHata = static function (array $g) use ($rvD): string {
    try {
        $rvD($g);
        return '';
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
};

// ---------- 1) Donem: hazır dönemler (bugün 20 Kasım 2026; HİÇBİR dönem bugünü içermez — kullanıcı kararı 5) ----------
$rvOzet = static fn (Donem $d): array => [$d->bas, $d->bit, $d->etiket, $d->gunSayisi()];
$eq('rapor dönem: son7/son30/son90 ve bu ay dün biter, geçen ay tam ay', [
    $rvOzet($rvD(['donem' => 'son7'])), $rvOzet($rvD(['donem' => 'son30'])), $rvOzet($rvD(['donem' => 'son90'])),
    $rvOzet($rvD(['donem' => 'buay'])), $rvOzet($rvD(['donem' => 'gecenay']))], [
    ['2026-11-13', '2026-11-19', '13–19 Kasım 2026', 7], ['2026-10-21', '2026-11-19', '21 Ekim – 19 Kasım 2026', 30],
    ['2026-08-22', '2026-11-19', '22 Ağustos – 19 Kasım 2026', 90], ['2026-11-01', '2026-11-19', '1–19 Kasım 2026', 19],
    ['2026-10-01', '2026-10-31', '1–31 Ekim 2026', 31]]);
$eq('rapor dönem: yıl geçişi, ay başı (bu ay = ilk 7 tam gün), şubat etiketleri', [
    $rvD(['donem' => 'son30'], new DateTimeImmutable('2027-01-05 09:00', $rvTz))->etiket,
    $rvD(['donem' => 'gecenay'], new DateTimeImmutable('2027-01-05 09:00', $rvTz))->etiket,
    $rvD(['donem' => 'buay'], new DateTimeImmutable('2027-01-08 00:30', $rvTz))->etiket,
    $rvD(['donem' => 'son7'], new DateTimeImmutable('2027-01-01 00:30', $rvTz))->etiket,
    $rvD(['donem' => 'gecenay'], new DateTimeImmutable('2028-03-31 12:00', $rvTz))->etiket,
    $rvD(['donem' => 'gecenay'], new DateTimeImmutable('2026-03-31 12:00', $rvTz))->etiket,
    $rvD(['donem' => 'ozel', 'bas' => '2025-12-15', 'bit' => '2026-01-13'])->etiket,
    $rvD(['donem' => 'ozel', 'bas' => '2026-11-13', 'bit' => '2026-11-19'])->etiket,
    $rvD(['donem' => 'ozel', 'bas' => '2026-02-01', 'bit' => '2026-02-07'])->etiket, Donem::etiketYap('2026-11-20', '2026-11-20')],
    ['6 Aralık 2026 – 4 Ocak 2027', '1–31 Aralık 2026', '1–7 Ocak 2027', '25–31 Aralık 2026', '1–29 Şubat 2028', '1–28 Şubat 2026',
     '15 Aralık 2025 – 13 Ocak 2026', '13–19 Kasım 2026', '1–7 Şubat 2026', '20 Kasım 2026']);
$rvOz = $rvD(['donem' => 'ozel', 'bas' => '2025-11-19', 'bit' => '2026-11-19']);
$eq('rapor dönem: özel aralık 366 gün sınırda kabul, bugün hiçbir dönemde yok, gün listesi, dizi', [$rvOz->gunSayisi(), $rvOz->bugunuIcerir(),
    $rvD(['donem' => 'son7'])->bugunuIcerir(), $rvD(['donem' => 'buay'])->bugunuIcerir(),
    $rvD(['donem' => 'ozel', 'bas' => '2026-02-25', 'bit' => '2026-03-03'])->gunler(), $rvD(['donem' => 'son7'])->dizi()],
    [366, false, false, false, ['2026-02-25', '2026-02-26', '2026-02-27', '2026-02-28', '2026-03-01', '2026-03-02', '2026-03-03'],
     ['tur' => 'son7', 'ad' => 'Son 7 gün', 'bas' => '2026-11-13', 'bit' => '2026-11-19', 'etiket' => '13–19 Kasım 2026', 'gunSayisi' => 7, 'bugunDahil' => false]]);
$eq('rapor dönem: doğrulama hataları Türkçe', [
    $rvHata(['donem' => 'son365']), $rvHata([]), $rvHata(['donem' => ['son7']]), $rvHata(['donem' => 'ozel', 'bit' => '2026-11-01']),
    $rvHata(['donem' => 'ozel', 'bas' => '2026-02-30', 'bit' => '2026-03-01']), $rvHata(['donem' => 'ozel', 'bas' => '2026-13-01', 'bit' => '2026-11-01']),
    $rvHata(['donem' => 'ozel', 'bas' => '20261101', 'bit' => '2026-11-02']), $rvHata(['donem' => 'ozel', 'bas' => ['x'], 'bit' => '2026-11-02']),
    $rvHata(['donem' => 'ozel', 'bas' => '2026-11-10', 'bit' => '2026-11-01']), $rvHata(['donem' => 'ozel', 'bas' => '2026-11-10', 'bit' => '2026-11-21']),
    $rvHata(['donem' => 'ozel', 'bas' => '2025-11-18', 'bit' => '2026-11-19']), $rvHata(['donem' => 'ozel', 'bas' => '1999-12-31', 'bit' => '2000-01-05'])], [
    'Geçersiz dönem. Son 7 gün, son 30 gün, son 90 gün, bu ay, geçen ay ya da özel aralık seçin.',
    'Geçersiz dönem. Son 7 gün, son 30 gün, son 90 gün, bu ay, geçen ay ya da özel aralık seçin.',
    'Geçersiz dönem. Son 7 gün, son 30 gün, son 90 gün, bu ay, geçen ay ya da özel aralık seçin.',
    'Başlangıç tarihi geçersiz (YYYY-AA-GG biçiminde bir tarih girin).',
    'Başlangıç tarihi geçersiz (takvimde olmayan bir gün).', 'Başlangıç tarihi geçersiz (takvimde olmayan bir gün).',
    'Başlangıç tarihi geçersiz (YYYY-AA-GG biçiminde bir tarih girin).', 'Başlangıç tarihi geçersiz (YYYY-AA-GG biçiminde bir tarih girin).',
    'Başlangıç tarihi bitiş tarihinden sonra olamaz.', 'Bitiş tarihi en geç dün olabilir (rapor bugünü içermez).',
    'Dönem en çok 366 gün olabilir (seçilen: 367 gün).', 'Başlangıç tarihi 2000 yılından önce olamaz.']);
// Kullanıcı kararı 5: bugün yok (bit = bugün ret), özel aralık en az 7 gün, ayın 1'inde "bu ay" yok; QA m7: boşluk/satır sonu kırpılır
$eq('rapor dönem (karar 5): bit=bugün ret, 6 gün ret / 7 gün kabul, ayın 1\'inde bu ay ret (geçen ay kabul), tarih kırpma', [
    $rvHata(['donem' => 'ozel', 'bas' => '2026-11-14', 'bit' => '2026-11-20']), $rvHata(['donem' => 'ozel', 'bas' => '2026-11-14', 'bit' => '2026-11-19']),
    $rvHata(['donem' => 'ozel', 'bas' => '2026-11-13', 'bit' => '2026-11-19']),
    (static function () use ($rvD, $rvTz): string {
        try {
            $rvD(['donem' => 'buay'], new DateTimeImmutable('2026-12-01 23:59', $rvTz));
            return '';
        } catch (InvalidArgumentException $e) {
            return $e->getMessage();
        }
    })(),
    $rvD(['donem' => 'gecenay'], new DateTimeImmutable('2026-12-01 00:01', $rvTz))->etiket,
    $rvD(['donem' => 'buay'], new DateTimeImmutable('2026-12-08 10:00', $rvTz))->etiket,
    $rvD(['donem' => 'ozel', 'bas' => " 2026-11-01\n", 'bit' => "2026-11-10\r\n"])->etiket,
    $rvHata(['donem' => 'ozel', 'bas' => "2026-11-01\nx", 'bit' => '2026-11-10']), $rvHata(['donem' => 'ozel', 'bas' => '2026-11-01', 'bit' => "2026-11-10\n2026-11-11"])], [
    'Bitiş tarihi en geç dün olabilir (rapor bugünü içermez).', 'Özel aralık en az 7 gün olmalı (seçilen: 6 gün).', '',
    'Bu ay henüz 7 tam gün dolmadı; Geçen ay\'ı seçin.', '1–30 Kasım 2026', '1–7 Aralık 2026', '1–10 Kasım 2026',
    'Başlangıç tarihi geçersiz (YYYY-AA-GG biçiminde bir tarih girin).', 'Bitiş tarihi geçersiz (YYYY-AA-GG biçiminde bir tarih girin).']);
$eq('rapor dönem: ham veri (ayrıntı 30 gün) — dönemin tamamı saklama süresinde mi', [
    $rvD(['donem' => 'son7'])->hamVeriVar(), $rvD(['donem' => 'son30'])->hamVeriVar(), $rvD(['donem' => 'son90'])->hamVeriVar(),
    $rvD(['donem' => 'ozel', 'bas' => '2026-10-22', 'bit' => '2026-11-19'])->hamVeriVar(), $rvD(['donem' => 'ozel', 'bas' => '2026-10-21', 'bit' => '2026-10-27'])->hamVeriVar()],
    [true, false, false, true, false]);

// ---------- 2) Gizlilik (saf) ----------
// Kullanıcı kararı 5: 0 → 0, 1–4 → '<5', ≥ 5 → en yakın 5'in katı; oranlar yalnız yuvarlanmış sayılardan
$eq('rapor gizlilik: yuvarlama tablosu (0,1,4,5,7,8,12,13,2213) ve sayi() = yuvarla()', [
    array_map([Gizlilik::class, 'yuvarla'], [0, 1, 4, 5, 7, 8, 12, 13, 2213, -3]), array_map([Gizlilik::class, 'sayi'], [4, 7, 1234])],
    [[0, '<5', '<5', 5, 5, 10, 10, 15, 2215, 0], ['<5', 5, 1235]]);
$eq('rapor gizlilik: yüzde/oran/süre yuvarlanmış sayılardan (pay "<5" ya da payda küçükse null)', [
    Gizlilik::oran(3, 100), Gizlilik::oran(4, 4), Gizlilik::oran(5, 10), Gizlilik::oran(0, 10), Gizlilik::oran(1, 3), Gizlilik::oran(7, 12),
    Gizlilik::oran(12, 13), Gizlilik::oran(13, 100), Gizlilik::genelOran(8, 8), Gizlilik::bolum(164, 36), Gizlilik::bolum(9, 4), Gizlilik::sure(73), Gizlilik::sure(75)],
    [null, null, 50.0, 0.0, null, 50.0, 66.7, 15.0, 100.0, 4.7, null, 70, 80]);
// MAJOR-2 (tek PDF, tamamlayıcı satır): QA'nın örneği — toplam 90, Türkiye 83, Almanya 6, gizli satır 1..4. Yuvarlamadan önce
// 90 − 83 − 6 = gizli değerdi; şimdi yayımlanan dizi gizli değerin 1, 2 ve 3 olduğu durumlarda AYNI → toplamdan geri hesaplanamaz.
$rvYayin = static function (int $gizli): string {
    $b = Gizlilik::birlestir([['etiket' => 'Türkiye', 'n' => 83], ['etiket' => 'Almanya', 'n' => 6], ['etiket' => 'Fransa', 'n' => $gizli]], 'n', ['n'], 10);
    return json_encode([Gizlilik::yuvarla(89 + $gizli), Gizlilik::satirlar($b, ['n'], 'n', 89 + $gizli)], JSON_UNESCAPED_UNICODE);
};
$rvY = array_map($rvYayin, [1, 2, 3, 4]);
$eq('rapor gizlilik (MAJOR-2): toplamdan geri hesaplama yok — gizli 1/2/3 aynı yayın; toplam − görünen satırlar ≠ gizli değer', [
    $rvY[0] === $rvY[1] && $rvY[1] === $rvY[2], json_decode($rvY[0], true), 90 - 85 - 5],
    [true, [90, [['Türkiye', 85, 94.4], ['Almanya', 5, 5.6], ['Diğer', '<5', null]]], 0]);
// MAJOR-2 (iki örtüşen özel aralık): 3–9 Aralık Almanya 6, 4–9 Aralık 5 → ham fark 1 (3 Aralık'ta tek kişi). Yayımlanan fark 0.
// Genel: gerçek fark 1 olan her çift için yayımlanan fark yalnız 0 ya da 5; yayımlanan 5 ise gerçek fark 1..9 olabilir (tek kişi seçilemez).
$rvFark = static function (int $gercek): array {
    $out = [];
    for ($b = 5; $b <= 200; $b++) {
        $out[Gizlilik::yuvarla($b + $gercek) - Gizlilik::yuvarla($b)] = true;
    }
    ksort($out);
    return array_keys($out);
};
$rvBesVeren = [];
for ($g = 1; $g <= 12; $g++) {
    if (in_array(5, $rvFark($g), true)) {
        $rvBesVeren[] = $g;
    }
}
$eq('rapor gizlilik (MAJOR-2): örtüşen aralık farkı tek kişiyi göstermez (6 vs 5 → 0; fark 1 → {0,5}; yayımlanan 5 ← gerçek 1..9)', [
    Gizlilik::yuvarla(6) - Gizlilik::yuvarla(5), $rvFark(1), $rvBesVeren], [0, [0, 5], [1, 2, 3, 4, 5, 6, 7, 8, 9]]);

// Sorgu süzgeci: QA.md MAJOR-1'deki TÜM sızan örnekler (uydurma) + yeni sınıflar; ad/soyad sonuçlu sorguda da düşer
$rvSorgu = [
    // [sorgu, sonuç var mı, beklenen neden]
    ['kdv hesaplama', true, null], ['kdv', false, null], ['bsmv', false, null], ['mtv 2026', false, null], ['gelir vergisi dilimleri 2026', true, null],
    ['fatih vergi dairesi', true, null], ['aydın vergi dairesi', true, null], ['yunus emre vergi dairesi', true, null], ['tunceli vergi dairesi', true, null],
    ['kasım beyannamesi', false, null], ['yurt dışı hizmet kdv', false, null], ['bayram ikramiyesi', false, null], ['ada parsel sorgulama', false, null],
    ['altın gümüş kdv', false, null], ['sinema bileti kdv', false, null], ['saat 10:30:45', false, null], ['kdv oranı %20', false, null], ['e-mail adresi', false, null],
    ['açık rıza metni', false, null], ['kıdem tazminatı hakkı', false, null], ['ｋｄｖ', false, null],
    // QA MAJOR-1 tablosu
    ['tc 123/456/789/01', false, 'kisisel'], ['vkn 123_456_7890', false, 'kisisel'], ['tc 123,456,789,01', false, 'kisisel'], ['tel 0532/123/45/67', false, 'kisisel'],
    ['tckn １２３４５６７８９０１', false, 'kisisel'], ['2001:db8::1', false, 'ip'], ['ahmet[at]gmail[dot]com', false, 'eposta'],
    ['ahmet.yilmaz at gmail com', false, 'eposta'], ['ayse yilmaz', false, 'ad'], ['sahin kaya', false, 'ad'], ['tuncer can aydın', false, 'ad'],
    ['mehmet yılmaz vergi borcu sorgulama', false, 'ad'], ['zeynep kaya\'nın vergi borcu', false, 'ad'], ['mehmet yılmaz 1985', false, 'ad'],
    ['mehmet yılmaz kdv', true, 'ad'], ['ayşe kaya vergi borcu', true, 'ad'],
    // ek sınıflar
    ['ahmet', true, 'ad'], ['ahmetin borcu', false, 'ad'], ['hasanın', false, 'ad'], ['emre eser', true, 'ad'], ['deniz umut', false, 'ad'], ['fatih aydın', true, 'ad'],
    ['yunus emre yılmaz', true, 'ad'], ['Ayşe Demir', false, 'ad'], ['::1', false, 'ip'], ['fe80::1ff:fe23:4567:890a', false, 'kisisel'], ['10.0.0.5', false, 'ip'],
    ['10-0-0-5', false, 'ip'], ['ahmet (at) firma (dot) com', false, 'eposta'], ['mail at example', false, 'eposta'], ['hotmail giriş', false, 'eposta'],
    ['firma nokta com', false, 'url'], ['tc ١٢٣٤٥٦٧٨٩٠١', false, 'kisisel'], ['tc 123+456+789+01', false, 'kisisel'], ['tc (123) 456-789-01', false, 'kisisel'],
    ["tc 123\u{2012}456\u{2212}789\u{2010}01", false, 'yazi'], ["tc 123\u{00A0}456\u{2009}789 01", false, 'kisisel'],
    ['вергі', false, 'yazi'], ['كدف', false, 'yazi'], ['增值税', false, 'yazi'], ['kdv 😀', false, 'yazi'], ["kdv\u{200B}oranı", false, 'yazi'],
    ['bir iki üç dört beş altı', false, 'uzun'],
    // önceki örnekler
    ['ahmet@example.com', false, 'kisisel'], ['12345678901', false, 'kisisel'], ['1234567890', false, 'kisisel'], ['tr33 0006 1005 1978 6457 8413 26', false, 'kisisel'],
    ['0532 123 45 67', false, 'kisisel'], ['1234567', false, 'kisisel'], ['www.ornek.com', false, 'url'], ['ornek.com.tr fiyat', false, 'url'], ['https://x.y', false, 'url'],
    ['kdv.gov.tr', false, 'url'], ['sdfghjk', false, 'anlamsiz'], ['a', false, 'anlamsiz'], ['!!', false, 'anlamsiz'], ['aaaa vergi', false, 'anlamsiz'],
    ['2026', false, 'anlamsiz'], [str_repeat('vergi ', 11), false, 'uzun'], ['atatürk mah. 12. sokak no 5', false, 'adres'], ['34 abc 123', false, 'plaka'],
];
$eq('rapor gizlilik: sorgu süzgeci (QA MAJOR-1 örneklerinin tümü düşer; NFKC, ayırıcılı rakam, IP, e-posta kaçamakları, ad/soyad, Latin dışı, 5+ sözcük)',
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export(Gizlilik::sorguNedeni($r[0], $r[1]), true), $rvSorgu),
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export($r[2], true), $rvSorgu));
$eq('rapor gizlilik: sorgu metni NFKC + ASCII rakam (PDF\'te tam genişlik/Arapça rakam yok)', [Gizlilik::sorguMetni('ＫＤＶ  Oranı'), Gizlilik::sorguMetni('mtv ٢٠٢٦')],
    ['kdv oranı', 'mtv 2026']);
// Bakım koruması: hiçbir vergi dairesi / il adı ad süzgecine takılmaz (takılırsa app/data/rapor/adlar.php 'belirsiz' ya da 'ifadeler')
$rvVd = [];
foreach (require dirname(__DIR__, 2) . '/app/tools/vergidairesi/data.php' as $rvR) {
    foreach ([trim(str_replace('Vergi Dairesi', '', (string) $rvR[1])), (string) $rvR[2]] as $rvAd) {
        $rvN = Gizlilik::sorguNedeni($rvAd . ' vergi dairesi', true);
        if ($rvN !== null && $rvN !== 'uzun') {
            $rvVd[] = $rvAd . ':' . $rvN;
        }
    }
}
$eq('rapor gizlilik: vergi dairesi ve il adları ("X vergi dairesi") süzgece takılmaz', array_values(array_unique($rvVd)), []);
$rvAdlar = require dirname(__DIR__, 2) . '/app/data/rapor/adlar.php';
$eq('rapor gizlilik: ad sözlüğü boyutu (≥ 400 ad, ≥ 200 soyad)', [count(array_unique(array_merge($rvAdlar['erkek'], $rvAdlar['kadin']))) >= 400,
    count(array_unique($rvAdlar['soyad'])) >= 200], [true, true]);
$rvYon = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
$eq('rapor gizlilik: yol süzgeci (sorgu dizgesi atılır; yönetim, /gom, /api, iç yollar, uzantı, kimlik/rastgele parça yok)', array_map([Gizlilik::class, 'yolTemiz'], [
    '/', '/araclar/kdv-hesaplama?tutar=100&kdv=20', '/araclar/kdv/', $rvYon . '/giris', $rvYon, '/yonetim/ziyaretciler', '/gom/kdv', '/api/x', '/kurulum',
    '/hata-bildir', '/arama/oneri', '/sitemap.xml', '/wp-login.php', '/a/5f3e9c2ab1d4', '/kurum-numaralari/123456', '//evil.com', '/Araclar', '/x%20y',
    '/oranlar/asgari-ucret', 'araclar', '/a b', '/..', '/kurum-numaralari/talep']),
    ['/', '/araclar/kdv-hesaplama', '/araclar/kdv', null, null, null, null, null, null, null, null, null, null, null, null, null, null, null,
     '/oranlar/asgari-ucret', null, null, null, null]);
$eq('rapor gizlilik: alan adı (IP, IP gömülü ad, nip.io/sslip.io/xip.io, yerel/iç ad, tek etiket, kendi site ve alt alanı yok), ülke yalnız ad, OS ailesi, cihaz', [
    Gizlilik::alanAdi('www.Google.com'), Gizlilik::alanAdi('192.168.1.5'), Gizlilik::alanAdi('[2001:db8::1]'), Gizlilik::alanAdi('2001:db8::1'),
    Gizlilik::alanAdi('localhost'), Gizlilik::alanAdi('nas.local'), Gizlilik::alanAdi('alanadi.com'), Gizlilik::alanAdi('ornek'), Gizlilik::alanAdi('ornek-blog.com'),
    Gizlilik::alanAdi('10.0.0.5.nip.io'), Gizlilik::alanAdi('10-0-0-5.sslip.io'), Gizlilik::alanAdi('dsl88-230-1-2.ttnet.net.tr'), Gizlilik::alanAdi('intranet.corp'),
    Gizlilik::alanAdi('app.xip.io'), Gizlilik::alanAdi('nas.internal'), Gizlilik::alanAdi('router.lan'), Gizlilik::alanAdi('pc.home'), Gizlilik::alanAdi('srv.intranet'),
    Gizlilik::alanAdi('www.alanadi.com'), Gizlilik::alanAdi('m.alanadi.com'), Gizlilik::alanAdi('abone1234567.isp.net'), Gizlilik::alanAdi('google.com.tr.'),
    Gizlilik::ulkeAdi('DE'), Gizlilik::ulkeAdi('--'), Gizlilik::ulkeAdi(''), Gizlilik::ulkeAdi('x1'),
    Gizlilik::osAilesi('Windows'), Gizlilik::osAilesi('BeOS'), Gizlilik::osAilesi(''), Gizlilik::cihazAdi('mobil'), Gizlilik::cihazAdi('bot')],
    ['google.com', null, null, null, null, null, null, null, 'ornek-blog.com', null, null, null, null, null, null, null, null, null, null, null, null,
     'google.com.tr', 'Almanya', 'Yerel ağ', 'Bilinmiyor', 'Bilinmiyor',
     'Windows', 'Diğer', 'Bilinmiyor', 'Mobil', 'Diğer']);
$rvB = Gizlilik::birlestir([['etiket' => 'A', 'n' => 10, 'g' => 30], ['etiket' => 'B', 'n' => 4, 'g' => 50], ['etiket' => 'A', 'n' => 2, 'g' => 1],
    ['etiket' => 'C', 'n' => 7, 'g' => 7], ['etiket' => 'Diğer', 'n' => 6, 'g' => 6], ['etiket' => 'gizli', 'n' => 90, 'g' => 90, 'gizli' => true],
    ['etiket' => 'D', 'n' => 5, 'g' => 5]], 'n', ['n', 'g'], 2);
$eq('rapor gizlilik: birleştirme (eşik ham sayıyla; aynı ad toplanır; eşik altı, gizli, "Diğer" adlı, limit dışı → tek "Diğer") ve yuvarlanmış satırlar', [
    $rvB, Gizlilik::satirlar($rvB, ['n', 'g'], 'n', 124), Gizlilik::birlestir([['etiket' => 'x', 'n' => 0, 'g' => 0]], 'n', ['n', 'g'], 5)], [
    [['etiket' => 'A', 'diger' => false, 'n' => 12, 'g' => 31], ['etiket' => 'C', 'diger' => false, 'n' => 7, 'g' => 7],
     ['etiket' => 'Diğer', 'diger' => true, 'n' => 105, 'g' => 151]],
    [['A', 10, 30, 8.0], ['C', 5, 5, 4.0], ['Diğer', 105, 150, 84.0]], []]);

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

// ---------- 3) Veri: sahte ziyaretçi ve arama kayıtları (şimdi = 21 Kasım 2026 15:00; 20 Kasım tamamlanmış ama özetlenmemiş gün) ----------
$rvAn = new DateTimeImmutable('2026-11-21 15:00:00', $rvTz);
$rvD = static fn (array $g, ?DateTimeImmutable $an = null): Donem => Donem::coz($g, $an ?? $rvAn);
$db = Database::instance();
$rvSil = static function () use ($db): void {
    foreach ([Depo::ZIYARET, Depo::TABLO, Depo::GUNLUK, Depo::SAATLIK, Gunluk::TABLO] as $t) {
        $db->query('DELETE FROM ' . $t);
    }
};
$rvSil();
$rvGl = static function (string $gun, string $boyut, string $deger, int $bot, int $g, int $z) use ($db): void {
    $db->insert(Depo::GUNLUK, ['gun' => $gun, 'boyut' => $boyut, 'deger' => $deger, 'bot' => $bot, 'goruntuleme' => $g, 'ziyaretci' => $z]);
};
$rvZn = 0;
$rvZiyaret = static function (int $adet, string $bas, string $giris, string $kanal, int $gor = 1, int $sn = 0, string $sinif = 'i', int $ic = 0) use ($db, &$rvZn): void {
    for ($i = 0; $i < $adet; $i++) {
        $rvZn++;
        $db->insert(Depo::ZIYARET, ['gun' => substr($bas, 0, 10), 'kimlik' => sprintf('aaaaaaaaaaaa%04x', $rvZn), 'bas' => $bas,
            'son' => date('Y-m-d H:i:s', strtotime($bas) + $sn), 'goruntuleme' => $gor, 'istek' => $gor, 'giris_yol' => $giris, 'cikis_yol' => $giris,
            'kanal' => $kanal, 'motor' => $kanal === 'organik' ? 'Google' : '', 'kaynak_alan' => $kanal === 'yonlendiren' ? 'kisi-adi-soyadi.net' : '',
            'cihaz' => 'masaustu', 'ulke' => 'DE', 'sinif' => $sinif, 'bot_puan' => 0, 'ic' => $ic, 'sure' => $sn]);
    }
};
$rvAra = static function (string $gun, string $yuzey, string $sorgu, int $sonuc, int $sayac) use ($db): void {
    $db->insert(Gunluk::TABLO, ['gun' => $gun, 'yuzey' => $yuzey, 'sorgu' => $sorgu, 'sonuc' => $sonuc, 'sayac' => $sayac]);
};
$rvSimdi = $rvAn->getTimestamp();
try {
    $rvKdv = (string) $db->value("SELECT name FROM tools WHERE slug = 'kdv-hesaplama' AND is_active = 1");
    $rvSayfa = $db->fetch("SELECT section, title FROM pages WHERE slug = 'asgari-ucret' AND is_active = 1") ?: ['section' => '', 'title' => ''];
    $rvSayfaYol = '/' . ($rvSayfa['section'] !== '' ? $rvSayfa['section'] . '/' : '') . 'asgari-ucret';
    $rvKat = $db->fetch('SELECT slug, name FROM tool_categories WHERE is_active = 1 ORDER BY id LIMIT 1') ?: ['slug' => 'yok', 'name' => ''];

    // Günlük özetler (tamamlanmış günler 17 ve 18 Kasım; 5 Kasım: ziyaret kaydı olmayan eski gün)
    foreach ([['2026-11-17', [[100, 30], [500, 40], [10, 3], [4, 1]]], ['2026-11-18', [[60, 20], [200, 10], [0, 0], [0, 0]]], ['2026-11-05', [[50, 10], [0, 0], [0, 0], [0, 0]]]] as [$gun, $kv]) {
        foreach ($kv as $b => [$g, $z]) {
            $rvGl($gun, 'toplam', '', $b, $g, $z);
        }
    }
    foreach ([['ulke', 'TR', 90, 28, 55, 19], ['ulke', 'DE', 10, 1, 0, 0], ['ulke', 'FR', 0, 0, 5, 1],
        ['cihaz', 'masaustu', 70, 20, 40, 12], ['cihaz', 'mobil', 25, 8, 20, 8], ['cihaz', 'tablet', 5, 2, 0, 0],
        ['os', 'Windows', 60, 18, 60, 20], ['os', 'Android', 25, 8, 0, 0], ['os', 'Linux', 15, 3, 0, 0],
        ['motor', 'Google', 30, 10, 0, 0], ['motor', 'Bing', 3, 2, 0, 0],
        ['kaynak', 'google.com', 30, 10, 0, 0], ['kaynak', 'ornek-blog.com', 12, 6, 0, 0], ['kaynak', '192.168.1.5', 20, 9, 0, 0], ['kaynak', 'kisi-adi-soyadi.net', 2, 1, 0, 0],
        ['sayfa', '/araclar/kdv-hesaplama', 50, 15, 30, 12], ['sayfa', '/gom/kdv-hesaplama', 6, 3, 0, 0], ['sayfa', $rvYon . '/giris', 10, 6, 0, 0],
        ['sayfa', '/araclar/olmayan-arac-xyz', 8, 6, 0, 0]] as [$b, $v, $g17, $z17, $g18, $z18]) {
        if ($g17 > 0) {
            $rvGl('2026-11-17', $b, $v, 0, $g17, $z17);
        }
        if ($g18 > 0) {
            $rvGl('2026-11-18', $b, $v, 0, $g18, $z18);
        }
    }
    // Ziyaretler (insan 36; şüpheli ve iç birer — sayılmaz)
    $rvZiyaret(6, '2026-11-17 10:00:00', '/araclar/kdv-hesaplama', 'organik', 3, 120);
    $rvZiyaret(5, '2026-11-17 11:00:00', $rvYon . '/giris', 'dogrudan');
    $rvZiyaret(7, '2026-11-17 12:00:00', '/wp-login.php', 'dogrudan');
    $rvZiyaret(5, '2026-11-18 10:00:00', '/', 'dogrudan');
    $rvZiyaret(5, '2026-11-18 11:00:00', '/araclar/kdv-hesaplama/5f3e9c2ab1d4e7f0', 'dogrudan', 2, 60);
    $rvZiyaret(2, '2026-11-18 12:00:00', '/hakkimizda', 'dogrudan');
    $rvZiyaret(1, '2026-11-18 13:00:00', '/', 'sosyal');
    $rvZiyaret(5, '2026-11-20 09:00:00', $rvSayfaYol, 'yonlendiren', 2, 30);
    $rvZiyaret(1, '2026-11-20 09:30:00', '/', 'dogrudan', 1, 0, 's');
    $rvZiyaret(1, '2026-11-20 09:40:00', '/', 'dogrudan', 1, 0, 'i', 1);
    // Özetlenmemiş günün (20 Kasım) ayrıntısı: tam IP, şehir, bölge, UA, kimlik — rapora HİÇBİRİ girmemeli
    foreach (['10:00:00', '10:01:00', '10:02:00'] as $s) {
        $db->insert(Depo::TABLO, ['zaman' => '2026-11-20 ' . $s, 'ziyaretci' => 'abcdef0123456789', 'ip' => '203.0.113.77', 'yontem' => 'G', 'yol' => '/araclar/kdv-hesaplama',
            'durum' => 200, 'cihaz' => 'masaustu', 'tarayici' => 'Firefox', 'os' => 'Linux', 'bot' => '', 'ulke' => 'DE', 'bolge' => 'İç Anadolu', 'sehir' => 'Eskişehir',
            'kaynak' => 'kisi-adi-soyadi.net', 'motor' => '', 'ua' => 'Mozilla/5.0 (X11; Linux x86_64) TestUA/9.9 Firefox/123.0', 'sinif' => 'i']);
    }
    $db->insert(Depo::TABLO, ['zaman' => '2026-11-20 10:03:00', 'ziyaretci' => 'abcdef0123456789', 'ip' => '203.0.113.77', 'yontem' => 'G', 'yol' => '/', 'durum' => 200,
        'cihaz' => 'masaustu', 'tarayici' => 'Firefox', 'os' => 'Linux', 'bot' => '', 'ulke' => 'DE', 'bolge' => 'İç Anadolu', 'sehir' => 'Eskişehir', 'kaynak' => '',
        'motor' => '', 'ua' => 'Mozilla/5.0 (X11; Linux x86_64) TestUA/9.9 Firefox/123.0', 'sinif' => 'i']);
    // Arama kayıtları
    foreach ([['2026-11-17', 'sayfa', 'kdv hesaplama', 5, 3], ['2026-11-18', 'sayfa', 'kdv hesaplama', 5, 2], ['2026-11-19', 'sayfa', 'kdv hesaplama', 5, 1],
        ['2026-11-17', 'sayfa', 'damga vergisi oranı', 0, 3], ['2026-11-18', 'sayfa', 'damga vergisi oranı', 0, 3],
        ['2026-11-17', 'sayfa', 'ahmet yılmaz', 0, 2], ['2026-11-18', 'sayfa', 'ahmet yılmaz', 0, 2],
        ['2026-11-17', 'sayfa', 'ahmet@example.com', 0, 5], ['2026-11-17', 'sayfa', '12345678901', 0, 4], ['2026-11-17', 'sayfa', 'atatürk mah 12 sokak no 5', 0, 3],
        ['2026-11-17', 'sayfa', 'nadir sorgu', 1, 2],
        ['2026-11-17', 'sayfa', 'tek kisi sorgusu', 0, 1], ['2026-11-18', 'sayfa', 'tek kisi sorgusu', 0, 1], ['2026-11-19', 'sayfa', 'tek kisi sorgusu', 0, 1],
        ['2026-11-20', 'sayfa', 'tek kisi sorgusu', 0, 1],
        ['2026-11-17', 'oneri', 'ebys', 0, 2], ['2026-11-18', 'oneri', 'ebys', 0, 1], ['2026-08-01', 'sayfa', 'eski sorgu', 0, 9]] as $r) {
        $rvAra(...$r);
    }
    // QA MAJOR-1: eşikleri geçen (dönemde 3 arama, bir günde 2 istemci) kişisel veri biçimli sorgular — hiçbiri rapora girmemeli
    $rvQa = ['tc 123/456/789/01', 'vkn 123_456_7890', 'tc 123,456,789,01', 'tel 0532/123/45/67', 'tckn １２３４５６７８９０１', '2001:db8::1',
        'ahmet[at]gmail[dot]com', 'ahmet.yilmaz at gmail com', 'ayse yilmaz', 'sahin kaya', 'tuncer can aydın', 'mehmet yılmaz vergi borcu sorgulama',
        'zeynep kaya\'nın vergi borcu', 'mehmet yılmaz 1985', 'mehmet yılmaz kdv', 'ayşe kaya vergi borcu', 'вергі', 'كدف', '增值税', 'kdv 😀'];
    foreach ($rvQa as $q) {
        $sonuc = in_array($q, ['mehmet yılmaz kdv', 'ayşe kaya vergi borcu'], true) ? 4 : 0;
        $rvAra('2026-11-12', 'sayfa', Gunluk::normal($q), $sonuc, 2);
        $rvAra('2026-11-13', 'sayfa', Gunluk::normal($q), $sonuc, 1);
    }

    $rvP = $rvD(['donem' => 'ozel', 'bas' => '2026-11-10', 'bit' => '2026-11-20']);
    $rvZ = ZiyaretciRaporu::veri($rvP, $db);
    $rvA = AramaRaporu::veri($rvP, $db);
    $rvJson = json_encode([$rvZ, $rvA], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    // Sızıntı: çıktının hiçbir yerinde
    $rvYasak = ['203.0.113', 'Eskişehir', '123', '0532', '１２３', '2001:db8', 'gmail', 'yilmaz', ' yılmaz', 'mehmet', 'kaya', 'sahin', 'tuncer', 'zeynep', 'вергі',
        'كدف', '增值税', '😀', 'Yönetici', '"ic"', 'İç Anadolu', 'TestUA', 'Firefox', 'Mozilla', 'abcdef0123456789', 'aaaaaaaaaaaa', '192.168.1.5', 'kisi-adi-soyadi',
        'ahmet', '@', '12345678901', 'atatürk', 'sokak', 'nadir sorgu', 'tek kisi', 'eski sorgu', $rvYon . '/', '"' . $rvYon . '"', 'wp-login', '5f3e9c2ab1d4',
        'olmayan-arac', '/gom', 'Almanya', 'Fransa', 'Linux', 'Tablet', 'Bing', 'Sosyal medya', 'Hakkımızda', 'hakkimizda'];
    $eq('rapor sızıntı: IP, şehir/bölge, UA/tarayıcı, kimlik, IP yönlendiren, kişisel aramalar, yönetim yolu, iç/rastgele yol, 1–4 kişilik ülke/OS/cihaz/motor/sayfa yok',
        array_values(array_filter($rvYasak, static fn (string $s): bool => str_contains((string) $rvJson, $s))), []);
    $eq('rapor sızıntı: IPv4/IPv6 deseni ve 7+ haneli sayı yok', [preg_match('/\b\d{1,3}(?:\.\d{1,3}){3}\b/', (string) $rvJson), preg_match('/\b[0-9a-f]{1,4}(?::[0-9a-f]{0,4}){2,}\b/i', (string) $rvJson),
        preg_match('/\d{7,}/', (string) $rvJson)], [0, 0, 0]);
    // Yuvarlama: sayım alanlarında 5'in katı olmayan tamsayı hiç yok (1–4 dahil; ortSureSn 10 sn'ye yuvarlı, yüzdeler float)
    $rvKucuk = [];
    $rvTara = static function (mixed $v, string $yol) use (&$rvTara, &$rvKucuk): void {
        if (is_array($v)) {
            foreach ($v as $k => $x) {
                if ($k !== 'ortSureSn' && $k !== 'sutunlar') {
                    $rvTara($x, $yol . '.' . $k);
                }
            }
        } elseif (is_int($v) && ($v < 0 || $v % Gizlilik::YUVARLAMA !== 0)) {
            $rvKucuk[] = $yol . '=' . $v;
        }
    };
    foreach ([$rvZ, $rvA] as $i => $r) {
        foreach (['ozet', 'gunluk', 'bolumler'] as $b) {
            $rvTara($r[$b], $i . '.' . $b);
        }
    }
    $eq('rapor yuvarlama: hiçbir sayımda 5\'in katı olmayan tamsayı yok (1–4 "<5"), süre 10 sn katı', [$rvKucuk, $rvZ['ozet']['ortSureSn'] % 10], [[], 0]);

    // Ziyaretçi raporu: değerler ve panelle tutarlılık
    $rvGc = Rapor::gecmis($rvP->bas, $rvP->bit, $db, $rvSimdi, [0]);
    $rvZo = Rapor::ziyaretOzeti($rvP->bas, $rvP->bit, [0], $db, null, $rvSimdi);
    $eq('rapor ziyaretçi özet: panelle aynı (görüntüleme, günlük tekil toplamı, ziyaret) ve beklenen', [
        $rvZ['ozet']['goruntuleme'] === Gizlilik::yuvarla($rvGc['secili']['toplam'][0]),
        $rvZ['ozet']['gunlukTekilToplami'] === Gizlilik::yuvarla(Rapor::tekil($rvP->bas, $rvP->bit, [0], $db, null, $rvSimdi)),
        $rvZ['ozet']['ziyaret'] === Gizlilik::yuvarla($rvZo['ziyaret']), [$rvGc['secili']['toplam'][0], $rvZo['ziyaret'], $rvZo['ortSure']], $rvZ['ozet']], [true, true, true,
        [164, 36, 73], [
        'ziyaret' => 35, 'gunlukTekilToplami' => 50, 'goruntuleme' => 165, 'sayfaZiyaret' => 1.7, 'ortSureSn' => 70, 'cokSayfaZiyaret' => 15, 'tekSayfaOrani' => 57.1,
        'ayriTutulanOrani' => 81.1, 'ayriTutulan' => ['bot' => 700, 'supheli' => 10]]]);
    $eq('rapor ziyaretçi: kaynak/veri/dönem/kutular', [$rvZ['kaynak'], $rvZ['veriVar'], $rvZ['donem']['etiket'], $rvZ['olusturma'], array_column($rvZ['kutular'], 'deger')],
        ['ham', true, '10–20 Kasım 2026', '21.11.2026 15:00', ['35', '50', '165', '1,7', '1 dk 10 sn', '%57,1', '%81,1']]);
    $eq('rapor ziyaretçi günlük seri: boş gün 0, küçük "<5"', array_slice($rvZ['gunluk']['satirlar'], 6), [
        ['2026-11-16', '16 Kas', 0, 0], ['2026-11-17', '17 Kas', 20, 100], ['2026-11-18', '18 Kas', 15, 60], ['2026-11-19', '19 Kas', 0, 0], ['2026-11-20', '20 Kas', 5, '<5']]);
    $rvSat = static fn (string $b): array => $rvZ['bolumler'][$b]['satirlar'];
    $eq('rapor ziyaretçi kanallar: eşik altı kanal "Diğer" ("<5", yüzdesiz)', $rvSat('kanallar'),
        [['Doğrudan', 25, 30, 71.4], ['Arama motoru', 5, 20, 14.3], ['Yönlendiren site', 5, 10, 14.3], ['Diğer', '<5', '<5', null]]);
    $eq('rapor ziyaretçi giriş sayfaları: yalnız herkese açık ve adı çözülen; yönetim, uzantılı, kimlikli, eşik altı → Diğer', $rvSat('giris'),
        (static function () use ($rvKdv, $rvSayfa): array {
            // QA n6: aynı yuvarlanmış değerde (5) sıra etikete göre (Türkçe olmayan bayt sırası: usort <=>)
            $s = [['Ana sayfa', 5, 14.3, 100.0], [$rvKdv, 5, 14.3, 0.0], [$rvSayfa['title'], 5, 14.3, 0.0]];
            usort($s, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
            return array_merge($s, [['Diğer', 20, 57.1, 75.0]]);
        })());
    // Not: 20 Kasım özetlenmemiş (ayrıntıdan okunan) gün — araç ve dağılım tabloları panel gibi yalnız günlük özetlerden okur; üretimde
    // RaporController rapordan önce Depo::aktar → ozetle çağırdığı için kapalı gün özetlenmiş olur (D2.md "Faz D düzeltmeleri").
    $eq('rapor ziyaretçi araçlar: etkin araç adıyla, bilinmeyen araç Diğer; gömülü ayrı sütun', [$rvKdv !== '', $rvSat('araclar')],
        [true, [[$rvKdv, 80, 5, 88.9], ['Diğer', 10, 0, 11.1]]]);
    $eq('rapor ziyaretçi dağılımlar: ülke (1 ziyaretçili Almanya/Fransa Diğer), cihaz, OS ailesi, motor, alan adı (IP yönlendiren gizli)', [
        $rvSat('ulke'), $rvSat('cihaz'), $rvSat('os'), $rvSat('motorlar'), $rvSat('yonlendirenler')], [
        [[Gizlilik::ulkeAdi('TR'), 45, 145, 90.0], ['Diğer', '<5', 15, null]],
        [['Masaüstü', 30, 110, 60.0], ['Mobil', 15, 45, 30.0], ['Diğer', '<5', 5, null]],
        [['Windows', 40, 120, 80.0], ['Android', 10, 25, 20.0], ['Diğer', '<5', 15, null]],
        [['Google', 10, 30, 100.0], ['Diğer', '<5', '<5', null]],
        [['google.com', 10, 30, 40.0], ['ornek-blog.com', 5, 10, 20.0], ['Diğer', 10, 20, 40.0]]]);
    $eq('rapor ziyaretçi yöntem notları: eşik, bot hariç, tekil tanımı, saat dilimi, bugün', [count($rvZ['yontem']) >= 5,
        str_contains(implode(' ', $rvZ['yontem']), 'TOPLAMIDIR'), str_contains(implode(' ', $rvZ['gizlilik']), 'Rapor bugünü içermez'),
        str_contains(implode(' ', $rvZ['gizlilik']), 'Türkiye saati'), str_contains(implode(' ', $rvZ['gizlilik']), '"<5"')], [true, true, true, true, true]);
    $eq('rapor ortak gizlilik notu: iki raporda aynı (genel raporda bir kez basılır), yontem\'de tekrar yok; yuvarlama ve "bugünü içermez" metni', [
        $rvZ['gizlilik'] === $rvA['gizlilik'], $rvZ['gizlilik'] === Gizlilik::notlar($rvP),
        array_values(array_filter(array_merge($rvZ['yontem'], $rvA['yontem']), static fn (string $s): bool => str_starts_with($s, 'Dönem:') || str_starts_with($s, 'Gizlilik:'))),
        str_contains(implode(' ', $rvZ['gizlilik']), '5\'in katına yuvarlanmıştır'), str_contains(implode(' ', $rvZ['gizlilik']), 'satırların toplamından farklı olabilir')],
        [true, true, [], true, true]);
    $eq('rapor sayfa adları: sabit, araç (alt yol dahil), bölüm sayfası, kategori; bilinmeyen/yönetim/rastgele null', ZiyaretciRaporu::sayfaAdlari([
        '/', '/araclar', '/araclar/kdv-hesaplama/pdf', $rvSayfaYol, '/kategori/' . $rvKat['slug'], '/olmayan-sayfa-qq', $rvYon . '/giris', '/araclar/kdv-hesaplama/5f3e9c2ab1d4e7f0'], $db),
        ['/' => 'Ana sayfa', '/araclar' => 'Tüm araçlar', '/araclar/kdv-hesaplama/pdf' => $rvKdv, $rvSayfaYol => $rvSayfa['title'],
         '/kategori/' . $rvKat['slug'] => $rvKat['name'] . ' (kategori)', '/olmayan-sayfa-qq' => null, $rvYon . '/giris' => null, '/araclar/kdv-hesaplama/5f3e9c2ab1d4e7f0' => null]);

    // Ziyaret ayrıntısı olmayan eski dönem ve boş dönem
    $rvEski = ZiyaretciRaporu::veri($rvD(['donem' => 'ozel', 'bas' => '2026-11-01', 'bit' => '2026-11-07']), $db);
    $eq('rapor ziyaretçi eski dönem: görüntüleme var, ziyaret ayrıntısı yok → ziyaret null, ziyaret bölümleri boş + not, uydurma yok', [
        $rvEski['kaynak'], $rvEski['ozet']['ziyaret'], $rvEski['ozet']['goruntuleme'], $rvEski['bolumler']['kanallar']['satirlar'], $rvEski['bolumler']['giris']['satirlar'],
        str_contains((string) $rvEski['bolumler']['kanallar']['not'], 'saklanmıyor'), $rvEski['gunluk']['satirlar'][0], $rvEski['gunluk']['satirlar'][4],
        str_contains((string) $rvEski['gunluk']['not'], 'Ziyaretçi kaydı 5 Kasım 2026 tarihinde başladı; öncesi için veri yok')],
        ['ham', null, 50, [], [], true, ['2026-11-01', '1 Kas', null, null], ['2026-11-05', '5 Kas', null, 50], true]);
    $rvBos = ZiyaretciRaporu::veri($rvD(['donem' => 'ozel', 'bas' => '2001-01-01', 'bit' => '2001-01-31']), $db);
    $rvBosA = AramaRaporu::veri($rvD(['donem' => 'ozel', 'bas' => '2001-01-01', 'bit' => '2001-01-31']), $db);
    $rvBos2 = ZiyaretciRaporu::veri($rvD(['donem' => 'ozel', 'bas' => '2026-11-07', 'bit' => '2026-11-13']), $db);
    $eq('rapor boş dönem (kayıt başladıktan sonra): veri yok, bölümler boş "Bu dönemde kayıt yok.", seri 0', [$rvBos2['veriVar'],
        array_values(array_unique(array_map(static fn (array $b): string => count($b['satirlar']) . '|' . $b['not'], $rvBos2['bolumler']))), $rvBos2['gunluk']['satirlar'][1],
        $rvBos2['gunluk']['not']], [false, ['0|Bu dönemde kayıt yok.'], ['2026-11-08', '8 Kas', 0, 0], null]);
    $eq('rapor boş dönem (kayıt başlamadan önce): veri yok, not "kayıt başladı", seri 31 gün boş (0 değil)', [$rvBos['veriVar'], $rvBos['ozet']['ziyaret'], $rvBos['ozet']['goruntuleme'],
        array_values(array_unique(array_map(static fn (array $b): string => count($b['satirlar']) . '|' . $b['not'], $rvBos['bolumler']))),
        array_values(array_unique(array_map(static fn (array $r): string => json_encode([$r[2], $r[3]]), $rvBos['gunluk']['satirlar']))),
        $rvBosA['veriVar'], $rvBosA['ozet']['toplamArama'], array_map(static fn (array $b): int => count($b['satirlar']), $rvBosA['bolumler']),
        str_contains(implode(' ', $rvBosA['yontem']), '90 gün saklanır')],
        [false, null, null, ['0|Ziyaretçi kaydı 5 Kasım 2026 tarihinde başladı; bu dönem için veri yok.'], ['[null,null]'], false, 0, ['populer' => 0, 'sonucsuz' => 0, 'yuzey' => 0], true]);

    // Arama raporu
    $eq('rapor arama özet: toplam panelle aynı; sonuçsuz oranı arama sayfasında; eşik üstü/gösterilmeyen/süzgeçten düşen', [
        $rvA['ozet']['toplamArama'] === Gizlilik::yuvarla(Gunluk::kartlar(['aralik' => 'ozel', 'bas' => $rvP->bas, 'bit' => $rvP->bit, 'yuzey' => '', 'sonucsuz' => ''])['toplam']),
        $rvA['ozet']],
        [true, ['toplamArama' => 95, 'sayfaArama' => 95, 'oneriSonucsuz' => '<5', 'sonucsuzOrani' => 84.2, 'farkliSorgu' => 30, 'esikUstuFarkliSorgu' => '<5',
            'gosterilmeyenFarkliSorgu' => 25, 'suzgectenDusen' => 25]]);
    $eq('rapor arama listeleri: en çok aranan, sonuçsuz (ürün fırsatı), yüzey; günlük seri', [$rvA['bolumler']['populer']['satirlar'], $rvA['bolumler']['sonucsuz']['satirlar'],
        $rvA['bolumler']['yuzey']['satirlar'], array_slice($rvA['gunluk']['satirlar'], 7)], [
        [['damga vergisi oranı', 5, 5.3, 'Yok'], ['kdv hesaplama', 5, 5.3, 'Var'], ['ebys', '<5', null, 'Yok']],
        [['damga vergisi oranı', 5, 5.9], ['ebys', '<5', null]],
        [['Arama sayfası', 95, 100.0], ['Öneri kutusu (yalnız sonuçsuz sorgular)', '<5', null]],
        [['2026-11-17', '17 Kas', 25, 20], ['2026-11-18', '18 Kas', 10, 5], ['2026-11-19', '19 Kas', '<5', '<5'], ['2026-11-20', '20 Kas', '<5', '<5']]]);
    $eq('rapor arama: 90 günden eski dönem notu', [AramaRaporu::veri($rvD(['donem' => 'son90']), $db)['gunluk']['not'],
        AramaRaporu::veri($rvD(['donem' => 'ozel', 'bas' => '2026-08-01', 'bit' => '2026-08-07']), $db)['gunluk']['not']],
        [null, 'Arama kayıtları 90 gün saklanır; 23 Ağustos 2026 öncesine ait kayıt yoktur (bu dönemin tamamı saklama süresinin dışında).']);
} finally {
    $rvSil();
}

// --- Ana oturum (2026-12-06): "bu ay" en az 7 tam gün; kayıt anı süzgeci (Gunluk::hassas) her ayırıcıyla bölünmüş / tam genişlik rakam
$rvBuay = static function (string $bugun): string {
    try {
        $d = App\Core\Rapor\Donem::coz(['donem' => 'buay'], new DateTimeImmutable($bugun, new DateTimeZone('Europe/Istanbul')));
        return $d->bas . '..' . $d->bit;
    } catch (InvalidArgumentException $e) {
        return 'HATA';
    }
};
$eq('Dönem: "bu ay" ayın 1–7\'sinde reddedilir, 8\'inde 1–7 gün', [$rvBuay('2026-12-01'), $rvBuay('2026-12-02'), $rvBuay('2026-12-07'), $rvBuay('2026-12-08')],
    ['HATA', 'HATA', 'HATA', '2026-12-01..2026-12-07']);
$eq('Arama kaydı: /, _, virgül ile bölünmüş ve tam genişlik numaralar kayda girmez; olağan sorgular girer', array_map(
    static fn (string $q): bool => App\Core\Arama\Gunluk::hassas($q),
    ['tc 123/456/789/01', 'vkn 123_456_7890', 'tel 0532/123/45/67', 'abone 12,345,678', "\u{FF11}\u{FF12}\u{FF13}\u{FF14}\u{FF15}\u{FF16}\u{FF17}\u{FF18}", '2026 asgari ücret', 'kdv %20', 'kıdem tazminatı tavanı']),
    [true, true, true, true, true, false, false, false]);

// --- QA yeniden denetim n6: aynı yuvarlanmış değerdeki satırlar ham sayıya göre değil etikete göre sıralanır; n2: kayıt anı her ayırıcı
$rvSira = array_column(App\Core\Rapor\Gizlilik::birlestir([
    ['etiket' => 'Zeta', 'ziyaret' => 12], ['etiket' => 'Alfa', 'ziyaret' => 11], ['etiket' => 'Beta', 'ziyaret' => 10], ['etiket' => 'Gama', 'ziyaret' => 30],
], 'ziyaret', ['ziyaret'], 10), 'etiket');
$eq('Gizlilik n6: sıra yuvarlanmış değere göre, eşitlikte alfabetik (ham 12/11/10 sırası sızmaz)', $rvSira, ['Gama', 'Alfa', 'Beta', 'Zeta']);
$eq('Arama kaydı n2: | ; : * # = % ! ? ile bölünmüş numaralar kayda girmez', array_map(
    static fn (string $q): bool => App\Core\Arama\Gunluk::hassas($q),
    ['tc 123|456|789|01', 'vkn 123;456;7890', 'tel 0532:123:45:67', 'no 123*456*789', 'x 12#34#56#78', 'a 1=2=3=4=5=6=7', 'kdv %20', 'asgari ücret nedir?']),
    [true, true, true, true, true, true, false, false]);
