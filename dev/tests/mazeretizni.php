<?php
declare(strict_types=1);

/**
 * Mazeret izni (app/tools/mazeretizni). Örnekler: docs/arastirma/yeni-araclar/mazeret-izni-hesaplama.md §4 (4857 ek md. 2;
 * 7578 s.K. babalık 10 gün; 657 md. 104). Dinî bayramlar İş Günü aracının varsayılan tablosundan.
 */

use App\Tools\Isgunu\Calculator as MzIg;
use App\Tools\Mazeretizni\Calculator as Mz;

$mzB = MzIg::bayramlar(MzIg::VARSAYILAN_BAYRAMLAR);
$mz = static fn (string $st, string $ol, string $bas, string $kip = 'takvim', bool $cmt = false, ?float $k = 0.0): array => Mz::hesapla($st, $ol, $bas, $kip, $cmt, $k, $mzB);
$mzT = static fn (array $r): array => [$r['baslangic'], $r['bitis'], $r['donus'], $r['sure']];

// Örnek 1: işçi evlenme Pzt 07.12.2026 → 07–09.12, dönüş 10.12 Per
$eq('mazeret ö1', $mzT($mz('isci', 'evlenme', '2026-12-07')), ['2026-12-07', '2026-12-09', '2026-12-10', 3.0]);
// Örnek 2: Cuma 11.12, takvim → 11–13, dönüş 14.12 Pzt
$eq('mazeret ö2', $mzT($mz('isci', 'evlenme', '2026-12-11')), ['2026-12-11', '2026-12-13', '2026-12-14', 3.0]);
// Örnek 3: iş günü (Cmt iş günü değil) → 11, 14, 15 → dönüş 16.12
$r = $mz('isci', 'evlenme', '2026-12-11', 'isgunu');
$eq('mazeret ö3: iş günü', [$r['bitis'], $r['donus'], $r['takvimGun'], $r['isGunuSayisi']], ['2026-12-15', '2026-12-16', 5.0, 3.0]);
// Örnek 4: işçi babalık 20.12.2026 → 10 gün, 20–29.12, dönüş 30.12
$eq('mazeret ö4: babalık 10 gün', $mzT($mz('isci', 'babalik', '2026-12-20')), ['2026-12-20', '2026-12-29', '2026-12-30', 10.0]);
// Örnek 5: işçi babalık 15.04.2026 → 5 gün (7578 öncesi); 01.05.2026 → 10 gün
$eq('mazeret ö5: babalık 7578 öncesi', [$mz('isci', 'babalik', '2026-04-15')['sure'], $mz('isci', 'babalik', '2026-04-30')['sure'], $mz('isci', 'babalik', '2026-05-01')['sure']], [5.0, 5.0, 10.0]);
// Örnek 6: memur anne ölümü 07.12.2026 → 7 gün, 07–13.12, dönüş 14.12
$eq('mazeret ö6: memur ölüm', $mzT($mz('memur', 'olum', '2026-12-07')), ['2026-12-07', '2026-12-13', '2026-12-14', 7.0]);
// Örnek 7: engelli çocuk, 6 gün kullanılmış → kalan 4
$r = $mz('isci', 'engelli_cocuk', '2026-12-07', 'takvim', false, 6.0);
$eq('mazeret ö7: engelli çocuk kalan', [$r['sure'], $r['yillikHak'], $r['bitis']], [4.0, 10.0, '2026-12-10']);
// Memur süreleri ve işçi evlat edinme
$eq('mazeret: memur süreleri', array_map(static fn (string $o): float => $mz('memur', $o, '2026-12-07')['sure'], ['babalik', 'evlenme', 'engelli_cocuk', 'amir_takdiri', 'koruyucu_aile']), [10.0, 7.0, 10.0, 10.0, 10.0]);
$eq('mazeret: işçi evlat edinme', $mz('isci', 'evlat_edinme', '2026-12-07')['sure'], 3.0);
// Kenar: iş günü kipi Kurban Bayramı'nı atlar (25.05.2026 Pzt, 7 gün): 25, 26 (arife iş günü), 1–5 Haziran
$r = $mz('memur', 'evlenme', '2026-05-25', 'isgunu');
$eq('mazeret: bayram atlanır', [$r['baslangic'], $r['bitis'], $r['donus']], ['2026-05-25', '2026-06-05', '2026-06-08']);
// Takvim kipinde dönüş bayramdan sonraki ilk iş günü (26.05.2026 başlangıç, 1 gün kalan engelli izni → dönüş 01.06)
$r = $mz('isci', 'engelli_cocuk', '2026-05-26', 'takvim', false, 9.0);
$eq('mazeret: dönüş bayram sonrası', [$r['bitis'], $r['donus']], ['2026-05-26', '2026-06-01']);
// Pazar başlangıç, iş günü kipi → ilk gün Pazartesi; Cumartesi iş günü
$eq('mazeret: Pazar başlangıç iş günü', [$mz('isci', 'olum', '2026-12-06', 'isgunu')['baslangic'], $mz('isci', 'olum', '2026-12-06', 'isgunu')['bitis']], ['2026-12-07', '2026-12-09']);
$eq('mazeret: Cumartesi iş günü', [$mz('isci', 'evlenme', '2026-12-11', 'isgunu', true)['bitis'], $mz('isci', 'evlenme', '2026-12-11', 'isgunu', true)['donus']], ['2026-12-14', '2026-12-15']);
// Yıl geçişi: 30.12.2026 başlangıç 3 gün iş günü → 30, 31 Aralık, (1 Ocak tatil) 4 Ocak 2027
$eq('mazeret: yılbaşı atlanır', $mz('isci', 'evlenme', '2026-12-30', 'isgunu')['bitis'], '2027-01-04');
// Form yolu
$s = Mz::sorgu(['statu' => 'memur', 'olay' => 'olum', 'bas' => '2026-12-07'], $mzB);
$eq('mazeret: form', [$s['hata'], $s['sonuc']['donus'], $s['in']['kip']], [null, '2026-12-14', 'takvim']);
$eq('mazeret: boş form', Mz::sorgu([], $mzB)['dolu'], false);
// Hatalar
// Koruyucu aile: işçiye 01.05.2026'dan 10 gün ücretsiz (7578 s.K. md. 15 → 4857 md. 74); öncesinde yok; memurda ücretli 10 gün
$r = $mz('isci', 'koruyucu_aile', '2026-12-07');
$eq('mazeret: işçi koruyucu aile', [$r['sure'], $r['ucretsiz'], $r['bitis'], $r['donus']], [10.0, 1.0, '2026-12-16', '2026-12-17']);
$eq('mazeret: memur koruyucu aile ücretli', [$mz('memur', 'koruyucu_aile', '2026-12-07')['sure'], $mz('memur', 'koruyucu_aile', '2026-12-07')['ucretsiz']], [10.0, 0.0]);
$eq('mazeret: işçi koruyucu aile 01.05.2026 öncesi yok', $err(fn () => $mz('isci', 'koruyucu_aile', '2026-04-20')), Mz::MESAJ['olay']);
// Babalık: belirleyici doğum tarihi (doğum 28.04.2026, izin 02.05.2026 → 5 gün; doğum 01.05.2026 → 10 gün)
$eq('mazeret: babalık doğum tarihine göre', [Mz::hesapla('isci', 'babalik', '2026-05-02', 'takvim', false, 0.0, $mzB, '2026-04-28')['sure'],
    Mz::hesapla('isci', 'babalik', '2026-05-02', 'takvim', false, 0.0, $mzB, '2026-05-01')['sure']], [5.0, 10.0]);
$s = Mz::sorgu(['olay' => 'babalik', 'bas' => '2026-05-02', 'olay_tarihi' => '2026-04-28'], $mzB);
$eq('mazeret: form olay tarihi', [$s['hata'], $s['sonuc']['sure'], $s['sonuc']['olayTarihi']], [null, 5.0, '2026-04-28']);
$s = Mz::sorgu(['olay' => 'babalik', 'bas' => '2026-05-02', 'olay_tarihi' => '2026-13-01'], $mzB);
$eq('mazeret: geçersiz olay tarihi', [$s['hata'], $s['hataAlan']], [Mz::MESAJ['olay_tarihi'], ['olay_tarihi']]);
$s = Mz::sorgu(['olay' => 'babalik', 'bas' => '2026-05-02', 'olay_tarihi' => '2015-01-01'], $mzB);
$eq('mazeret: olay tarihi 2016 öncesi', $s['hataAlan'], ['olay_tarihi']);
// JS kapalı: form gönderildi ama başlangıç boş → hata (sessiz kalmaz)
$s = Mz::sorgu(['statu' => 'isci', 'olay' => 'evlenme', 'bas' => ''], $mzB);
$eq('mazeret: boş başlangıç tarihi hata', [$s['dolu'], $s['hata'], $s['hataAlan']], [true, Mz::MESAJ['bas'], ['bas']]);
$s = Mz::sorgu(['statu' => 'isci', 'olay' => 'amir_takdiri', 'bas' => '2026-12-07'], $mzB);
$eq('mazeret: işçide amir izni yok', [$s['hata'], $s['hataAlan']], [Mz::MESAJ['olay'], ['olay']]);
$s = Mz::sorgu(['statu' => 'memur', 'olay' => 'evlat_edinme', 'bas' => '2026-12-07'], $mzB);
$eq('mazeret: memurda evlat edinme bu araçta yok', $s['hataAlan'], ['olay']);
$s = Mz::sorgu(['olay' => 'engelli_cocuk', 'bas' => '2026-12-07', 'kullanilan' => '10'], $mzB);
$eq('mazeret: engelli izni bitmiş', [$s['hata'], $s['hataAlan']], [Mz::MESAJ['kullanilan'], ['kullanilan']]);
$s = Mz::sorgu(['olay' => 'engelli_cocuk', 'bas' => '2026-12-07', 'kullanilan' => 'abc'], $mzB);
$eq('mazeret: kullanılan sayı değil', $s['hataAlan'], ['kullanilan']);
$s = Mz::sorgu(['olay' => 'evlenme', 'bas' => '2026-02-30'], $mzB);
$eq('mazeret: geçersiz tarih', [$s['hata'], $s['hataAlan']], [Mz::MESAJ['bas'], ['bas']]);
$s = Mz::sorgu(['olay' => 'evlenme', 'bas' => '2015-06-01'], $mzB);
$eq('mazeret: 2016 öncesi', $s['hata'], Mz::MESAJ['bas']);
$eq('mazeret: bayram tarihi eksik yıl', [$mz('isci', 'evlenme', '2026-12-07')['bayramEksik'], $mz('isci', 'evlenme', '2027-12-07')['bayramEksik'], $mz('isci', 'evlenme', '2030-12-07')['bayramEksik']], [false, false, true]); // 2031 tanımsız
