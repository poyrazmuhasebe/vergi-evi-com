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
    ['yunus emre yılmaz', true, 'ad'], ['Ayşe Demir', false, 'ad'], ['::1', false, 'ip'], ['fe80::1ff:fe23:4567:890a', false, 'ip'], ['10.0.0.5', false, 'ip'],
    ['10-0-0-5', false, 'ip'], ['ahmet (at) firma (dot) com', false, 'eposta'], ['mail at example', false, 'eposta'], ['hotmail giriş', false, 'eposta'],
    ['firma nokta com', false, 'url'], ['tc ١٢٣٤٥٦٧٨٩٠١', false, 'kisisel'], ['tc 123+456+789+01', false, 'kisisel'], ['tc (123) 456-789-01', false, 'kisisel'],
    ["tc 123\u{2012}456\u{2212}789\u{2010}01", false, 'yazi'], ["tc 123\u{00A0}456\u{2009}789 01", false, 'kisisel'],
    ['вергі', false, 'yazi'], ['كدف', false, 'yazi'], ['增值税', false, 'yazi'], ['kdv 😀', false, 'yazi'], ["kdv\u{200B}oranı", false, 'yazi'],
    ['bir iki üç dört beş altı', false, 'uzun'],
    // önceki örnekler
    ['ahmet@example.com', false, 'eposta'], ['12345678901', false, 'kisisel'], ['1234567890', false, 'kisisel'], ['tr33 0006 1005 1978 6457 8413 26', false, 'kisisel'],
    ['0532 123 45 67', false, 'kisisel'], ['1234567', false, 'rakam'], ['www.ornek.com', false, 'url'], ['ornek.com.tr fiyat', false, 'url'], ['https://x.y', false, 'url'],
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

// ---------- Bakım turu B1 (2026-12-06; D2.md "Bakım turu"): n3 biçim tanıma (kayıt anı), n1 ad süzgeci, n7 kalıntıları ----------
// Tüm numaralar UYDURMADIR (sağlaması tutacak biçimde üretildi; gerçek kişiye ait değil): TCKN 12345678950 / 10000000146,
// VKN 1234567890 / 9876543217, kart test numaraları (4111…, 5555…4444, 3782 822463 10005, Troy 9792…0011), örnek IBAN TR33 0006 1005 1978 6457 8413 26.
$rvB1Tur = static fn (string $q): ?string => App\Core\Arama\KisiselBicim::tur($q);
$rvB1Olumlu = [
    // TCKN: aralıksız, öbekli (3-3-3-2, 4-4-3), her ayırıcı, tam genişlik / Arap-Hint rakam, harfle bölünmüş (n7)
    ['12345678950', 'tckn'], ['123 456 789 50', 'tckn'], ['1234 5678 950', 'tckn'], ['kdv 123|456|789|50', 'tckn'], ['123;456;789;50', 'tckn'],
    ["123'456'789'50", 'tckn'], ['123\\456\\789\\50', 'tckn'], ['(123) 456-789-50', 'tckn'], ['123+456+789+50', 'tckn'],
    ["\u{FF11}\u{FF12}\u{FF13} \u{FF14}\u{FF15}\u{FF16} \u{FF17}\u{FF18}\u{FF19} \u{FF15}\u{FF10}", 'tckn'], ['١٢٣ ٤٥٦ ٧٨٩ ٥٠', 'tckn'],
    ['123x456x789x50', 'tckn'], ['1a2b3c4d5e6f7g8h9i5j0', 'tckn'], ['no 123x456x789x50', 'tckn'],
    // VKN (GİB sağlaması)
    ['123 456 7890', 'vkn'], ['987.654.32.17', 'vkn'], ['vergi 987-654-3217', 'vkn'],
    // telefon (TR cep/sabit; önekli, öneksiz, öbekli; yıl + telefon: ardışık öbek pencereleri)
    ['532 123 45 67', 'telefon'], ['0532 123 45 67', 'telefon'], ['90 532 123 4567', 'telefon'], ['+90 (532) 123-45-67', 'telefon'], ['00' . '90 532 123 45 67', 'telefon'],
    ['(0212) 999 00 00', 'telefon'], ['0 312 123 45 67', 'telefon'], ['212 999 00 00', 'telefon'], ['2026 0532 123 45 67', 'telefon'], ['0532.123.45.67', 'telefon'],
    // kart (Luhn + ağ öneki + öbek düzeni)
    ['4111 1111 1111 1111', 'kart'], ['5555-5555-5555-4444', 'kart'], ['3782 822463 10005', 'kart'], ['9792 0000 0000 0011', 'kart'],
    // IBAN (önekli her ayırıcıyla; öneksiz 24 hane mod 97)
    ['TR33 0006 1005 1978 6457 8413 26', 'iban'], ['iban tr 33-0006-1005-1978-6457-8413-26', 'iban'], ['33 0006 1005 1978 6457 8413 26', 'iban'],
    // e-posta (gizlenmiş dahil)
    ['a@b.co', 'eposta'], ["ahmet\u{FF20}gmail.com", 'eposta'], ["ahmet\u{FE6B}gmail com", 'eposta'], ['ahmet (at) firma (dot) com', 'eposta'],
    ['ahmet at gmail dot com', 'eposta'], ['ahmet at gmail', 'eposta'], ['ahmet et hotmail', 'eposta'], ['ahmet[at]firma[dot]com', 'eposta'],
    // aralıksız 10+ hane, IP
    ['12345678901234', 'uzun'], ['abone no 9999999999', 'uzun'], ['192.168.1.10', 'ip'], ['192 168 1 10', 'ip'], ['192,168,1,10', 'ip'],
    ['192nokta168nokta1nokta10', 'ip'], ['192 nokta 168 nokta 1 nokta 10', 'ip'], ['10.0.0.5', 'ip'], ['2001:db8::1', 'ip'], ['::1', 'ip'], ['fe80::1%eth0', 'ip'],
    // etiketli numara (sağlaması tutmasa da; "tckn 1 2 … 0 1" içindeki 1234567890 penceresi düzen dışı VKN sağlamasını da tutar)
    ['tc 123 456 789 01', 'tckn'], ['tckn 1 2 3 4 5 6 7 8 9 0 1', 'vkn'], ['tel 0532/123/45/67', 'telefon'], ['telefon 0 5 3 2 1 2 3 4 5 6 7', 'telefon'],
    ['abone 12,345,678', 'uzun'], ['sicil no 1234567', 'uzun'], ['müşteri no 12 345 678', 'uzun'],
];
$eq('B1 n3: kişisel veri biçimleri kayıt anında tanınır (sağlamalı TCKN/VKN, telefon, Luhn kart, IBAN, e-posta, 10+ hane, IP, etiketli numara)',
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export($rvB1Tur($r[0]), true), $rvB1Olumlu),
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export($r[1], true), $rvB1Olumlu));
$rvB1Olumsuz = [
    // sağlama tutmayan / biçime uymayan etiketsiz numaralar (kayıt anında kişisel veri sayılmaz; rapor 7+ haneyi yine gizler)
    '123 456 789 01', '123 456 7891', '4111 1111 1111 1112', '1234567', '12345 678', '0532 123 45', '2026 0532', '532 12 34 567 8',
    // olağan sayılı sorgular: yıl + tutar, binlik ayraç, tarih, oran, saat (QA n3 listesi aşağıda ayrıca)
    'asgari ücret 2026 22.104', 'kdv 1.000.000', 'yemek kartı 2026 300 tl', '2026 mtv 1600 cc', 'mtv 2026 1600 cc', 'kira geliri 2026 33.000',
    'kıdem tazminatı 2026 64.948,77', '2025 2026 asgari ücret', '01.01.2026 kira artışı', 'gecikme faizi 01.01.2025 31.12.2025', 'tevkifat 2/10 5/10 7/10',
    'damga vergisi binde 9,48 2026', 'kdv 1 8 10 20', '0,5 1 1,5 2', 'saat 10:30:45', 'kdv 87.446.125,50 2015', '2016 2.345.678', 'mtv 2026 50 1600',
    // e-posta sağlayıcı adı / "at" sözcüğü tek başına kayıt anında düşmez (raporda düşer)
    'hotmail giriş', 'gmail hesabı açma', 'at yarışı vergisi', 'e-posta adresi değişikliği', 'kdv', 'bsmv 2026',
];
$eq('B1 n3: olağan sayılı sorgular (ayrık yıl + tutar, tarih, oran) ve biçime uymayan numaralar KAYDEDİLİR',
    array_map(static fn (string $q): string => $q . ' => ' . var_export($rvB1Tur($q), true), $rvB1Olumsuz),
    array_map(static fn (string $q): string => $q . ' => NULL', $rvB1Olumsuz));
// QA yeniden denetim n3 listesi (49 sayılı olağan sorgu): kayıt anında hiçbiri düşmez (eski: 24/49); rapor yine 7+ haneyi gizler
$rvB1Qa = ['asgari ücret 2026 22.104', 'kdv 1.000.000', '2026 mtv 1600 cc', 'mtv 2026 1600 cc', 'asgari ücret 2026', 'kdv 20', 'kdv %20 1000 tl', '100.000 tl kdv dahil',
    '1.000.000 tl kdv', '1.500.000 tl konut tapu harcı', '2.500.000 değerli konut', '15.000.000 tl değerli konut vergisi', 'kira geliri 2026 33.000',
    'gelir vergisi 2026 158.000', 'kıdem tazminatı 2026 64.948,77', 'brüt 50.000 net', 'net 40.000 brüt', 'emekli maaşı 16.881', 'asgari ücret 2025 2026',
    '2025 2026 asgari ücret', '01.01.2026 kira artışı', 'tüfe 12 aylık ortalama 2026', 'yeniden değerleme oranı 2026 %25,49', 'ötv 1600 cc 2026', 'mtv 1.6 2026',
    '1600 cc mtv 2026 2. taksit', '5510 4/a', '193 sayılı gvk 94/6', 'tevkifat 2/10 5/10 7/10', 'kdv tevkifat 9/10', 'gecikme zammı %3,7',
    'damga vergisi binde 9,48 2026', 'harç 2026 pasaport 10 yıllık', '2026 yılı 1. dönem geçici vergi', '2026/1 kdv beyannamesi', '14.05.2026 tatil', '29 ekim 2026',
    'kira artışı 15.000 tl', 'e fatura 3.000.000 sınırı', 'e arşiv 30.000 tl', 'fatura sınırı 2026 12.000', 'yemek kartı 2026 300 tl', 'yol yardımı 2026 158 tl',
    '2026 kıdem tavanı', '125.000 tl emlak vergisi', '300.000 tl araç ötv', '1.250.000 tl ev kira', 'tapu harcı 4.000.000', 'veraset 2.000.000 istisna'];
$eq('B1 n3: QA\'nın 49 sayılı olağan sorgusunun hiçbiri kayıt anında düşmez; rapor süzgeci 7+ haneliyi yine gizler', [
    array_values(array_filter($rvB1Qa, [Gunluk::class, 'hassas'])),
    array_map(static fn (string $q): ?string => Gizlilik::sorguNedeni($q), ['asgari ücret 2026 22.104', 'kdv 1.000.000', 'kira geliri 2026 33.000', 'asgari ücret 2026', '2026 mtv 1600 cc'])],
    [[], ['rakam', 'rakam', 'rakam', null, null]]);
// Ayrık yıl + tutar birleşimleri: 8 yıl × 24 tutar × 4 düzen = 768 sorgu, kayıt anında yanlış pozitif 0 (VKN sağlaması rastgele %10 tutar;
// öbek düzeni + tutarın komşusuyla birleşmemesi bunu engeller)
$rvB1Tutar = ['22.104', '33.000', '158.000', '1.000.000', '64.948,77', '2.345.678', '87.446.125', '73.003.216,41', '300', '1600', '12.000', '4.000.000',
    '999.999', '25.223.389,66', '219.965', '468.293', '915.327', '104.415', '676.918', '97.713.784,70', '5.321.234', '446.125', '32.810.138,91', '54.313.090,98'];
$rvB1Fp = [];
foreach (range(2020, 2027) as $rvB1Y) {
    foreach ($rvB1Tutar as $rvB1T) {
        foreach (["asgari ücret {$rvB1Y} {$rvB1T}", "kdv {$rvB1T} {$rvB1Y}", "14.05.{$rvB1Y} {$rvB1T}", "{$rvB1Y} {$rvB1T} {$rvB1T}"] as $rvB1Q) {
            if (Gunluk::hassas($rvB1Q)) {
                $rvB1Fp[] = $rvB1Q;
            }
        }
    }
}
$eq('B1 n3: 768 yıl + tutar birleşiminde kayıt anı yanlış pozitif yok', $rvB1Fp, []);
$eq('B1 n3: Gunluk::hassas = KisiselBicim::tur (tek tanıyıcı); Gizlilik ek katman olarak kullanır', [Gunluk::hassas('0532 123 45 67'), Gunluk::hassas('asgari ücret 2026 22.104'),
    Gizlilik::sorguNedeni('0532 123 45 67'), Gizlilik::sorguNedeni('ahmet (at) firma (dot) com'), Gizlilik::sorguNedeni('192.168.1.10')], [true, false, 'kisisel', 'eposta', 'ip']);

// n1: olağan vergi/muhasebe terimleri ad sayılmaz; gerçek adlar (ASCII ya da büyük harf yazım dahil) yine düşer
$rvB1N1 = ['vergi ziyaı cezası', 'duran varlık', 'demirbaş', 'demirbaş sınırı 2026', 'eşinin emekliliği', 'eşin geliri', 'emeklilik yaşını hesapla', 'emeklilik yaşında',
    'yaşın', 'arife günü mesai', 'evrak aslı', 'asliye hukuk', 'öneri', 'kalkanı', 'er ve erbaş', 'tarhana', 'aslan payı', 'sona eren sözleşme',
    'fahrî konsolosluk', 'bilgine', 'çankaya vergi dairesi', 'cankaya', 'bayramlara', 'alımına', 'sultangazi'];
$eq('B1 n1: olağan terimler raporda görünür (ad süzgecine takılmaz)', array_map(static fn (string $q): string => $q . ' => ' . var_export(Gizlilik::sorguNedeni($q), true), $rvB1N1),
    array_map(static fn (string $q): string => $q . ' => NULL', $rvB1N1));
$rvB1Adlar = ['yasin', 'yasin yılmaz', 'YASIN', 'esin', 'arif', 'ziya yılmaz', 'aslı kaya', 'hakan', 'eren yılmaz', 'şükrü', 'sukru ozturk', 'ahmetin borcu',
    'ahmetyilmaz', 'ahmetyilmaz1985', 'ayseyilmaz', 'mehmetkaya', 'ahmet1985', 'yilmaz34', 'deniz umut'];
$eq('B1 n1/n7: gerçek adlar, bitişik ad + soyad ve rakamlı ad raporda düşer', array_map(static fn (string $q): string => $q . ' => ' . var_export(Gizlilik::sorguNedeni($q), true), $rvB1Adlar),
    array_map(static fn (string $q): string => $q . ' => \'ad\'', $rvB1Adlar));

// n7 rapor kalıntıları: iki noktasız IPv6, yazıyla IP, harfle bölünmüş numara, alan adında yerel/modem/tünel adları
$rvB1N7 = [['2001-db8--1', 'ip'], ['2001.db8.0.1', 'ip'], ['2001 db8 85a3 8a2e 7334', 'ip'], ['ip fe80 1', 'ip'], ['192nokta168nokta1nokta10', 'ip'],
    ['192 dot 168 dot 1 dot 10', 'ip'], ['ab 123x456x789x01', 'rakam'], ['a1b2c3d4e5f6g7', 'rakam'], ['info firmaadi com tr', 'url'],
    ['a4 a5 a3 kağıt', null], ['cafe kdv', null], ['e-fatura 2026', null], ['5510 4/a', 'anlamsiz']];
$eq('B1 n7: rapor süzgeci kalıntıları düşer; benzer olağan sorgular düşmez', array_map(static fn (array $r): string => $r[0] . ' => ' . var_export(Gizlilik::sorguNedeni($r[0]), true), $rvB1N7),
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export($r[1], true), $rvB1N7));
$rvB1Alan = ['2001-db8--1.ipv6-literal.net', 'myhost.fritz.box', 'fritz.box', 'abc.ngrok-free.app', 'x.loca.lt', 'nas.home.arpa', 'speedport.ip',
    'evim.duckdns.org', 'tplinkwifi.net', 'router.lan', 'nas.local', 'pc.internal', '2001.db8.0.1.ornek.net', 'google.com.tr', 'l.facebook.com', 'gib.gov.tr',
    't.co', 'cafe-babe.com', 'tr.linkedin.com', 'fe80.ornek.com'];
$eq('B1 n7: yönlendiren alan adında IPv6 gömülü ad, modem/router, yerel ağ, dinamik DNS ve tünel adları düşer', array_map([Gizlilik::class, 'alanAdi'], $rvB1Alan),
    [null, null, null, null, null, null, null, null, null, null, null, null, null, 'google.com.tr', 'l.facebook.com', 'gib.gov.tr', 't.co', 'cafe-babe.com',
     'tr.linkedin.com', 'fe80.ornek.com']);
// n5 + m6 metinleri
$rvB1Not = Gizlilik::notlar(Donem::coz(['donem' => 'son7'], $rvAn));
$eq('B1 n5: ortak gizlilik maddelerinde örtüşen rapor uyarısı', [count($rvB1Not), str_contains(implode(' ', $rvB1Not), 'aynı alıcıya aynı dönemi kapsayan çok sayıda rapor verilmemelidir')],
    [5, true]);

// ---------- Bakım turu QA düzeltmeleri (QA.md "Bakım turu denetimi" MAJOR-1, m4, m5) ----------
// Uydurma, sağlaması üretilmiş numaralar: TCKN 12345678950 / 19850000160 / 20261111116 / 19325555522, VKN 9876543217 / 1234567890,
// kart 4111 1111 1111 1111 / 4707 0000 0000 0008, IBAN gövdesi 0006 1005 1978 6457 8413 26 (TR33 ile).
$rvQ4Olumlu = [
    // (a) görünmez biçim karakteri (U+200B, U+00AD, U+FEFF, U+200C/D, U+2060, U+2063, LRM, U+034F) bitişik numaranın ortasında
    ["12345\u{200B}678950", 'tckn'], ["12345\u{00AD}678950", 'tckn'], ["\u{FEFF}12345678950", 'tckn'], ["123\u{200C}456\u{200D}78950", 'tckn'],
    ["12345678\u{2060}950", 'tckn'], ["1234\u{2063}5678950", 'tckn'], ["12345\u{200E}678950", 'tckn'], ["123\u{034F}45678950", 'tckn'],
    ["98765\u{200B}43217", 'vkn'], ["05321\u{00AD}234567", 'telefon'], ["4111111\u{200B}111111111", 'kart'], ["1\u{200B}2\u{200B}3\u{200B}4\u{200B}5\u{200B}6\u{200B}7\u{200B}8\u{200B}9\u{200B}5\u{200B}0", 'tckn'],
    // (b) düzen dışı öbekleme: TCKN ve önekli telefon her pencerede
    ['12 345 678 950', 'tckn'], ['123 4567 8950', 'tckn'], ['12345 678950', 'tckn'], ['1234 567 8950', 'tckn'], ['123 456 789 5 0', 'tckn'],
    ['1 2 3 4 5 6 7 8 9 5 0', 'tckn'], ['0532 12 34 567', 'telefon'], ['05 32 12 34 567', 'telefon'], ['0 5 3 2 1 2 3 4 5 6 7', 'telefon'],
    ['+90 532 12 34 567', 'telefon'],
    // yıl öbeğiyle başlayan sağlamalı TCKN (yıl engeli ve düzen kısıtı birlikte kaçırıyordu): 4-3-4, 4-3-2-2, 4-3-3-1, 4-2-3-2, 4-4-1-2
    ['1985 000 0160', 'tckn'], ['1985 000 01 60', 'tckn'], ['2026 111 111 6', 'tckn'], ['1932 55 555 22', 'tckn'], ['1932 5555 5 22', 'tckn'],
    // (c) yıl/tutar öbeği olmayan zincirde düzen dışı VKN ve kart; harfle bölünmüş kart/telefon
    ['98 765 43217', 'vkn'], ['9876 543 217', 'vkn'], ['41111111 11111111', 'kart'], ['5555 555 555 554 444', 'kart'], ['470 700 000 000 0008', 'kart'],
    ['4111x1111x1111x1111', 'kart'], ['0532x123x45x67', 'telefon'],
    // m4: TR ve kontrol hanesi atılmış 22 haneli IBAN gövdesi; gizlenmiş e-posta
    ['0006 1005 1978 6457 8413 26', 'iban'], ['00 0610 0519 7864 5784 1326', 'iban'],
    ['ahmet.yilmaz gmail.com', 'eposta'], ['ahmetyilmaz gmail com', 'eposta'], ['ahmet(a)gmail.com', 'eposta'], ['ahmet[a]firma.com.tr', 'eposta'],
    ['ahmet gmail', 'eposta'], ['ayse.kaya hotmail.com', 'eposta'],
    // m5: onaltılık IPv4
    ['0xc0a8010a', 'ip'], ['ip 0xC0A8010A', 'ip'],
];
$eq('QA bakım MAJOR-1/m4: görünmez karakterli, düzen dışı, yıl başlangıçlı numaralar ve gizlenmiş e-posta / IBAN gövdesi kayıt anında tanınır',
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export($rvB1Tur($r[0]), true), $rvQ4Olumlu),
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export($r[1], true), $rvQ4Olumlu));
$eq('QA bakım MAJOR-1: Gunluk::hassas görünmez karakterli numarada true (kayda girmez)', [Gunluk::hassas(Gunluk::normal("12345\u{200B}678950")),
    Gunluk::hassas(Gunluk::normal('22 355 718 744')), Gunluk::hassas(Gunluk::normal('0532 12 34 567'))], [true, Gunluk::hassas('22355718744'), true]);
$rvQ4Olumsuz = [
    // yıl ve tutar öbekleri: düzen dışı VKN/kart/IBAN denenmez; tutar ve tarih bölünmez ("harç 59.432.095 2025" → 432 0952025 telefon değil)
    'gelir vergisi 2026 158.000', 'kira 2026 1.200.000', 'vergi 2026 158 000', 'konut kira 2026 25 000', 'harç 59.432.095 2025', 'damga 2018 14,34 66.466.991',
    '05.02.2027 233', '28.11.2016 4.360.260', 'kira 5305 782922', 'kira 12 500 tl 2026', '2026 3 4 5 6', 'tevkifat 2/10 5/10 7/10',
    // (a) / sağlayıcı adı olağan kullanımda
    'gvk 94(a) bendi', 'madde 5 (a) fıkrası', 'excel outlook', 'outlook', 'hotmail giriş', 'gmail hesabı açma', 'saat 10:30',
];
$eq('QA bakım: olağan sayılı sorgular ve sağlayıcı adı geçen sorgular kaydedilir (yanlış pozitif yok)',
    array_map(static fn (string $q): string => $q . ' => ' . var_export($rvB1Tur($q), true), $rvQ4Olumsuz),
    array_map(static fn (string $q): string => $q . ' => NULL', $rvQ4Olumsuz));
// Kabul edilen kalıntı (karar: VKN sağlaması rastgele %10 tutar; yıl öbekli zincirde düzen dışı VKN denenmez, yoksa "vergi 2026 158 000"
// gibi yıl + tutar sorgularının %10'u düşerdi): yıl öbeğiyle başlayan VKN 4-3-3 yazımı kaydedilir; rapor süzgeci 7+ rakam olarak gizler.
$eq('QA bakım: yıl öbekli düzen dışı VKN (kabul edilen kalıntı) kayıt anında tanınmaz, raporda gizlenir',
    [$rvB1Tur('vergi 1985 123 456'), Gizlilik::sorguNedeni('vergi 1985 123 456'), App\Core\Search::kisiselTur('vergi 1985 123 456')], [null, 'rakam', null]);
// Yalnız numaradan oluşan girdi tek numara sayılır: Search 'vkn' → sorgu aranmaz, KAYDA GİRMEZ (Search::ara kişisel türde kaydetmez)
$eq('Search: yalnız numara girdisi "1985 123 456" VKN sayılır (kalıntının saf sayı biçimi kapandı)',
    [App\Core\Search::kisiselTur('1985 123 456'), Gizlilik::sorguNedeni('1985 123 456')], ['vkn', 'kisisel']);
// QA'nın 124 olağan sayılı sorgusu: KisiselBicim yalnız karar gereği aralıksız 10+ haneyi düşürür (GTİP, iki fatura no)
$rvQ4Liste = ['asgari ücret 2026 22.104','asgari ücret 2026 22104','kdv 1.000.000','kdv 1000000','mtv 2026 1600 cc','yemek kartı 2026 300 tl','gelir vergisi 2026 158.000','gelir vergisi 2026 158000','kira 2026 1.200.000','kira geliri 2026 33.000','06.12.2026','2026-12-06','06/12/2026','6 aralık 2026','01.01.2026 kira artışı','2025 2026 asgari ücret','e fatura 3.000.000 sınırı','saat 10:30','10:30:45','14.30 mesai','5510 sayılı kanun md. 81','5510 sayılı kanun 81. madde','193 sayılı gvk 94/1','gvk 94/1-a','vuk 359','kdvk 29/1','4857 sayılı iş kanunu 41','213 sayılı vuk 352','6183 sayılı kanun 48','34 abc 123','06 ab 1234','gtip 8471.30.00.00.00','gtip 847130000000','gtip 8703.23','posta kodu 34710','34710 kadıköy','fatura no ABC2026000000123','fatura no gib2026000000001','e arşiv fatura 2026 000 000 001','%20 kdv','%1 %10 %20','kdv %20 2026','tevkifat 2/10 5/10 7/10','damga vergisi binde 9,48 2026','kıdem tazminatı tavanı 2026 64.948,77','kıdem tazminatı 2026 64948,77','asgari ücret 2026 brüt 33.030 net 28.075,50','bağkur 2026 7.500 tl','sgk prim 2026 %14','2026 yılı 1. dönem geçici vergi','2026 1. geçici vergi','ötv 2026 1600 cc 1.500.000','ötv 2026 1.650.000 tl','2026 mtv 1600 cc','2026 2027 2028','enflasyon 2026 30,89','yiufe 2026 11','tüfe 2026 ekim 2,55','kdv 2026 20 1.000','emlak vergisi 2026 binde 2','harç 2026 2.000 tl','değerli konut 2026 12.000.000','değerli konut 2026 12000000','konut kira 2026 25 000','2026 asgari ücret 22104 tl','2026 22.104 tl asgari','vergi dilimi 2026 158.000 330.000 1.200.000','gelir vergisi dilimleri 2026 158000 330000','2026 01 15 ödeme','15 01 2026 ödeme','sgk 2026 4a 4b','ba bs 2026 5.000','5.000 tl üzeri','10.000 tl üstü fatura','1.000.000 üzeri','2026 2025 2024 asgari ücret','bordro 2026 22104 30 gün','2026 ocak 22104','hesap 2026 0001','1 ocak 2026','31.12.2025 kapanış','2025 yılı 12 ay','12345 sayılı','yüzde 20','1/1/2026','2026/1 tebliğ','2026/12 genelge','kdv genel uygulama tebliği 2026/1','gib 2026 12 34','2026 0 532 sonuç','istanbul 0212 vergi dairesi','444 hattı','alo 170','gib 189','0850 222 33 44','çağrı merkezi 444 0 486','hesap no 2026','sözleşme 2026 1.500.000','teminat 2026 150.000 250.000','damga 2026 0,00948','1.500.000 x 0,00948','2026 4.000 x 12','3.000.000 2026 e defter','kurumlar vergisi 2026 %25','yurt dışı 2026 5.000 euro','2026 1600 50 1000','asgari geçim 2026 1.234,56','2026 12 06 1200','2026 11 30 1900','2026 3 4 5 6','1985 doğumlu emeklilik','1985 2026 emeklilik yaşı','1999 öncesi sigortalı 5975','5975 gün 2026','7200 gün emeklilik','4500 gün 15 yıl','2026 22.104 + 1.500','ötv matrahı 2026 1.200.000 1.650.000','mtv 2026 1301 1600','vergi 2026 158 000','vergi 2026 158 000 330 000','kira 12 500 tl 2026','12 500 000 tl konut','2026 12 500 000'];
$eq('QA bakım: 124 olağan sayılı sorgudan KisiselBicim yalnız aralıksız 10+ haneli 3 sorguyu düşürür',
    array_values(array_filter($rvQ4Liste, static fn (string $q): bool => $rvB1Tur($q) !== null)),
    ['gtip 847130000000', 'fatura no ABC2026000000123', 'fatura no gib2026000000001']);
// Sentetik yanlış pozitif sınırı (sabit tohum; 5 desen × 2.000): her desende ≤ %3
mt_srand(20261207);
$rvQ4Terim = ['kdv', 'asgari ücret', 'gelir vergisi', 'kira', 'mtv', 'ötv', 'kıdem', 'bordro', 'damga', 'harç'];
$rvQ4Tutar = static fn (): string => (string) [mt_rand(1, 999), mt_rand(1000, 99999), mt_rand(100000, 9999999), number_format(mt_rand(1000, 99999999), 0, ',', '.'),
    mt_rand(10, 99) . ',' . mt_rand(10, 99)][mt_rand(0, 4)];
$rvQ4Oran = [];
foreach ([
    'yıl+tutar' => static fn (): string => $rvQ4Terim[array_rand($rvQ4Terim)] . ' ' . mt_rand(2015, 2027) . ' ' . $rvQ4Tutar(),
    'tutar+yıl' => static fn (): string => $rvQ4Terim[array_rand($rvQ4Terim)] . ' ' . $rvQ4Tutar() . ' ' . mt_rand(2015, 2027),
    'yıl+2 tutar' => static fn (): string => $rvQ4Terim[array_rand($rvQ4Terim)] . ' ' . mt_rand(2015, 2027) . ' ' . $rvQ4Tutar() . ' ' . $rvQ4Tutar(),
    'tarih+tutar' => static fn (): string => sprintf('%02d.%02d.%d ', mt_rand(1, 28), mt_rand(1, 12), mt_rand(2015, 2027)) . $rvQ4Tutar(),
    'tutar+tutar' => static fn (): string => $rvQ4Terim[array_rand($rvQ4Terim)] . ' ' . mt_rand(1000, 99999) . ' ' . mt_rand(100000, 999999),
] as $rvQ4Ad => $rvQ4F) {
    $rvQ4Say = 0;
    for ($rvQ4I = 0; $rvQ4I < 2000; $rvQ4I++) {
        $rvQ4Say += $rvB1Tur($rvQ4F()) !== null ? 1 : 0;
    }
    if ($rvQ4Say > 60) {
        $rvQ4Oran[] = $rvQ4Ad . ' %' . round($rvQ4Say / 20, 2);
    }
}
$eq('QA bakım: sentetik olağan sorgularda kayıt anı yanlış pozitif her desende ≤ %3', $rvQ4Oran, []);
// m5: rapor süzgeci — ASCII ad + ek, bitişik e-posta, onaltılık IP; "yaşın/eşin" (Türkçe harf) ad değil; arife/tarhana olağan sözcük
$rvQ4Rapor = [['yasinin maaşı', 'ad'], ['yasine', 'ad'], ['yasini', 'ad'], ['esinin geliri', 'ad'], ['arifin borcu', 'ad'], ['tarhanın evi', 'ad'],
    ['ahmetgmailcom', 'eposta'], ['ahmetyilmazhotmail', 'eposta'], ['c0a8:010a', 'ip'], ['0xc0a8010a', 'ip'], ['3232235786', 'kisisel'],
    ['yaşını', null], ['eşinin emekliliği', null], ['arife', null], ['tarhana', null], ['saat 10:30', null], ['cafe:babe', null]];
$eq('QA bakım m5: rapor süzgeci kalıntıları düşer; Türkçe yazımlı olağan sözcükler görünür',
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export(Gizlilik::sorguNedeni($r[0]), true), $rvQ4Rapor),
    array_map(static fn (array $r): string => $r[0] . ' => ' . var_export($r[1], true), $rvQ4Rapor));
$rvQ4Alan = ['ahmet-yilmaz.blogspot.com', 'ayse.kaya.wordpress.com', 'ahmetyilmaz.github.io', 'mehmet.blogspot.com.tr', 'yasin-yilmaz.medium.com',
    'muhasebe-notlari.blogspot.com', 'blog.firma.com.tr', 'yilmaz.com.tr', 'tr.linkedin.com', 'mail.google.com', 'deniz.blogspot.com'];
$eq('QA bakım m5: yönlendirende kişi adı içeren alt alan düşer (kayıtlı alan adı ve olağan alt alanlar kalır)', array_map([Gizlilik::class, 'alanAdi'], $rvQ4Alan),
    [null, null, null, null, null, 'muhasebe-notlari.blogspot.com', 'blog.firma.com.tr', 'yilmaz.com.tr', 'tr.linkedin.com', 'mail.google.com', 'deniz.blogspot.com']);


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
// (Bakım turu n3, 2026-12-06: kayıt anında yalnız kişisel veri BİÇİMİ düşer — etiketsiz 8 haneli tam genişlik sayı artık kaydedilir;
// etiketli numara "tc / vkn / tel / abone …" sağlamasız da düşer. Rapor süzgeci 7+ haneyi yine gizler.)
$eq('Arama kaydı: /, _, virgül ile bölünmüş etiketli numaralar ve tam genişlik TCKN kayda girmez; olağan sorgular girer', array_map(
    static fn (string $q): bool => App\Core\Arama\Gunluk::hassas($q),
    ['tc 123/456/789/01', 'vkn 123_456_7890', 'tel 0532/123/45/67', 'abone 12,345,678', "\u{FF11}\u{FF12}\u{FF13}\u{FF14}\u{FF15}\u{FF16}\u{FF17}\u{FF18}\u{FF19}\u{FF15}\u{FF10}",
     "\u{FF11}\u{FF12}\u{FF13}\u{FF14}\u{FF15}\u{FF16}\u{FF17}\u{FF18}", '2026 asgari ücret', 'kdv %20', 'kıdem tazminatı tavanı']),
    [true, true, true, true, true, false, false, false, false]);

// --- QA yeniden denetim n6: aynı yuvarlanmış değerdeki satırlar ham sayıya göre değil etikete göre sıralanır; n2: kayıt anı her ayırıcı
$rvSira = array_column(App\Core\Rapor\Gizlilik::birlestir([
    ['etiket' => 'Zeta', 'ziyaret' => 12], ['etiket' => 'Alfa', 'ziyaret' => 11], ['etiket' => 'Beta', 'ziyaret' => 10], ['etiket' => 'Gama', 'ziyaret' => 30],
], 'ziyaret', ['ziyaret'], 10), 'etiket');
$eq('Gizlilik n6: sıra yuvarlanmış değere göre, eşitlikte alfabetik (ham 12/11/10 sırası sızmaz)', $rvSira, ['Gama', 'Alfa', 'Beta', 'Zeta']);
$eq('Arama kaydı n2: | ; : * # = % ! ? ile bölünmüş kişisel biçimler kayda girmez (biçimsiz 7–9 haneli sayı n3 kararıyla kaydedilir)', array_map(
    static fn (string $q): bool => App\Core\Arama\Gunluk::hassas($q),
    ['tc 123|456|789|01', 'vkn 123;456;7890', 'tel 0532:123:45:67', '123*456*789*50', '0532#123#45#67', '123=456=789=50', 'no 123*456*789', 'x 12#34#56#78',
     'a 1=2=3=4=5=6=7', 'kdv %20', 'asgari ücret nedir?']),
    [true, true, true, true, true, true, false, true, false, false, false]); // 'x 12#34#56#78': aynı ayırıcılı 4 öbek, 8 hane → IP biçimi

// --- Bakım turu B1 (n1 bakım koruması): sitenin herkese açık içeriğindeki (araç adı/açıklama/içerik/SSS, sayfa, kurum) hiçbir sözcük
// tek başına "ad" sayılmaz — sayılırsa app/data/rapor/adlar.php 'belirsiz' / 'ekliSozcuk' / 'ifadeler' güncellenir (QA ölçümü: geliştirme
// DB'sinde 12.975 sözcükten 26'sı; bu turdan sonra 0). Gerçek kişi adı içeriğe girerse burada görünür: bilinçli karar verilir.
$rvB1Db = Database::instance();
$rvB1Metin = '';
foreach ($rvB1Db->fetchAll("SELECT TABLE_NAME t, COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME IN ('tools', 'pages', 'tool_faqs', 'kurumlar') AND DATA_TYPE IN ('varchar', 'text', 'mediumtext', 'longtext')
    AND COLUMN_NAME IN ('name', 'menu_label', 'short_desc', 'intro', 'content', 'faq_json', 'keywords', 'title', 'ad')") as $rvB1K) {
    foreach ($rvB1Db->fetchAll('SELECT `' . $rvB1K['t'] . '`.`' . $rvB1K['c'] . '` AS v FROM `' . $rvB1K['t'] . '`') as $rvB1R) {
        $rvB1Metin .= ' ' . strip_tags((string) $rvB1R['v']);
    }
}
$rvB1Sozcuk = array_unique(preg_split('/[^\p{L}]+/u', App\Core\TextMatch::lower($rvB1Metin), -1, PREG_SPLIT_NO_EMPTY) ?: []);
$rvB1AdOlan = array_values(array_filter($rvB1Sozcuk, static fn (string $w): bool => mb_strlen($w) >= 3 && Gizlilik::sorguNedeni($w) === 'ad'));
$eq('B1 n1: site içeriği sözcükleri (≥ 1.000 farklı) tek başına ad sayılmaz', [count($rvB1Sozcuk) >= 1000, $rvB1AdOlan], [true, []]);
// m6: arama raporu yöntem metni yeni kayıt kuralını doğru anlatır
$rvB1Yontem = implode(' ', AramaRaporu::veri(Donem::coz(['donem' => 'son7'], $rvAn), $rvB1Db)['yontem']);
$eq('B1 m6: arama raporu yöntem metni (kayıt anı biçimleri + rapor süzgeci)', [str_contains($rvB1Yontem, 'kart numarası ve IP adresi biçimli'),
    str_contains($rvB1Yontem, '10+ haneli bitişik sayılar kaydedilmez'), str_contains($rvB1Yontem, '7+ haneli'), str_contains($rvB1Yontem, 'hiç kaydedilmez'),
    str_contains($rvB1Yontem, 'görünmez karakterler atılarak'), str_contains($rvB1Yontem, 'yıl ya da tutarla yan yana yazılmış vergi no')],
    [true, true, true, false, true, true]);
