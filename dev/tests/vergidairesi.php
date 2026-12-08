<?php
declare(strict_types=1);

/** Vergi dairesi kodları testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Core\View;
use App\Tools\Vergidairesi\Rehber as Vd;

$vl = Vd::liste();
$kodlar = static fn (array $r): array => array_column($r, 'kod');

// Veri bütünlüğü: 6 haneli tekil kodlar, ilk üç hane her ilde aynı (plaka), ad/il dolu
$eq('vd kayıt sayısı', count($vl), 860);
$eq('vd kod biçimi', array_values(array_filter($kodlar($vl), static fn (string $k): bool => !preg_match('/^\d{6}$/', $k))), []);
$eq('vd kod tekil', count(array_unique($kodlar($vl))), count($vl));
$plaka = [];
foreach ($vl as $r) {
    $plaka[$r['il']][substr($r['kod'], 0, 3)] = true;
}
$eq('vd il başına tek plaka', array_keys(array_filter($plaka, static fn (array $p): bool => count($p) !== 1)), []);
$eq('vd il sayısı (81 il, Eskişehir dahil)', [count(Vd::iller()), in_array('Eskişehir', Vd::iller(), true), Vd::EKSIK_ILLER], [81, true, []]);
$eq('vd Eskişehir Defterdarlığı', array_map(static fn ($r) => [$r['kod'], $r['ad']], Vd::ara($vl, '', 'Eskişehir')), [['026250', 'Eskişehir Defterdarlığı']]);
// Resmî listedeki tam adlar (kısaltma yok) ve aynı adlı dairelerde ayırt edici not
$ad = static fn (string $k): string => Vd::ara($vl, $k)[0]['ad'];
$eq('vd resmî adlar', [$ad('006269'), $ad('006270'), $ad('021282'), $ad('006261')], ['Yahya Galip Vergi Dairesi', 'Muhammet Karagüzel Vergi Dairesi', 'Cahit Sıtkı Tarancı Vergi Dairesi', 'Yıldırım Beyazıt Vergi Dairesi']);
$eq('vd aynı ad notlu', [count(Vd::ara($vl, 'selcuk')), Vd::ara($vl, '042251')[0]['not'] !== '', Vd::ara($vl, '067261')[0]['not'] !== ''], [2, true, true]);
$eq('vd resmî listede olan notsuz', Vd::ara($vl, '034299')[0]['not'], '');
// Kocamustafapaşa resmî listede müdürlük olarak duruyor ama tasfiye sürecinde; kodu arayan bunu satırda görmeli
$eq('vd Kocamustafapaşa tasfiye notu', [Vd::ara($vl, '034273')[0]['ad'], str_contains(Vd::ara($vl, '034273')[0]['not'], '01.07.2016 itibarıyla tasfiye sürecine girdi')], ['Kocamustafapaşa Vergi Dairesi', true]);
$eq('vd boş alan yok', array_values(array_filter($vl, static fn (array $r): bool => $r['ad'] === '' || $r['il'] === '')), []);
// İl sırası Türkçe alfabeye göre (Çanakkale C'den sonra, İstanbul I/ı'dan sonra, Şanlıurfa S'den sonra)
$iller = Vd::iller();
$sira = static fn (string $il): int => (int) array_search($il, $iller, true);
$eq('vd il sırası', [$sira('Bursa') < $sira('Çanakkale'), $sira('Çorum') < $sira('Denizli'), $sira('Iğdır') < $sira('İstanbul'), $sira('Sivas') < $sira('Şanlıurfa'), $iller[0], end($iller)], [true, true, true, true, 'Adana', 'Zonguldak']);

// İçerikteki örnekler
$eq('vd kadikoy', array_map(static fn ($r) => [$r['kod'], $r['ad'], $r['il']], Vd::ara($vl, 'kadikoy')), [['034272', 'Kadıköy Vergi Dairesi', 'İstanbul']]);
$eq('vd Çankaya', $kodlar(Vd::ara($vl, 'Çankaya')), ['006257']);
$eq('vd kod ile', $kodlar(Vd::ara($vl, '034272')), ['034272']);
$eq('vd istanbul kurumlar', $kodlar(Vd::ara($vl, 'kurumlar', 'İstanbul')), ['034231', '034232', '034244']);
// Resmî İstanbul listesindeki yazım (derlemedeki "Boğaziçi Kur." kısaltması yerine)
$eq('vd resmî ad', Vd::ara($vl, '034231')[0]['ad'], 'Boğaziçi Kurumlar Vergi Dairesi');

// Türkçe karakter / büyük-küçük harf
$eq('vd ÇANKAYA = cankaya', $kodlar(Vd::ara($vl, 'ÇANKAYA')), $kodlar(Vd::ara($vl, 'cankaya')));
$eq('vd İZMİR = izmir = IZMIR', [$kodlar(Vd::ara($vl, 'İZMİR')) === $kodlar(Vd::ara($vl, 'izmir')), $kodlar(Vd::ara($vl, 'IZMIR')) === $kodlar(Vd::ara($vl, 'izmir')), count(Vd::ara($vl, 'izmir'))], [true, true, 37]);
$eq('vd norm', Vd::norm('İSTANBUL Kadıköy ŞİŞLİ ığdır'), 'istanbul kadikoy sisli igdir');
// Kelime başından eşleşme: "kadi" Kadıköy'ü bulur; kelime ortası ("dikoy") eşleşmez
$eq('vd önek', [$kodlar(Vd::ara($vl, 'kadi', 'İstanbul')), Vd::ara($vl, 'dikoy')], [['034272'], []]);
// Rakam parçası kodun içinde aranır; plaka öneki ilin tüm dairelerini verir
$eq('vd plaka 034', count(Vd::ara($vl, '034')), count(Vd::ara($vl, '', 'İstanbul')));
// Plaka araması kodun ortasına bakmaz: "062" yalnız Tunceli (Ankara 006 2xx değil), "026" yalnız Eskişehir, "012" yalnız Bingöl
$eq('vd plaka 062', array_values(array_unique(array_column(Vd::ara($vl, '062'), 'il'))), ['Tunceli']);
$eq('vd plaka 026', $kodlar(Vd::ara($vl, '026')), ['026250']);
$eq('vd plaka 012', array_values(array_unique(array_column(Vd::ara($vl, '012'), 'il'))), ['Bingöl']);
// 1–2 haneli sayı plaka olarak da okunur; 3 hane kodun sonunda da aranır; 4–6 hane yalnız önek
$eq('vd plaka 34', count(array_filter(Vd::ara($vl, '34'), static fn ($r) => $r['il'] === 'İstanbul')), count(Vd::ara($vl, '', 'İstanbul')));
$eq('vd son üç hane 272', array_values(array_filter($kodlar(Vd::ara($vl, '272')), static fn ($k) => !str_ends_with($k, '272'))), []);
$eq('vd 4+ hane önek', [$kodlar(Vd::ara($vl, '0342')) === array_values(array_filter($kodlar($vl), static fn ($k) => str_starts_with($k, '0342'))), Vd::ara($vl, '4272')], [true, []]);
$eq('vd çok sözcük', $kodlar(Vd::ara($vl, 'ihtisas izmir')), ['035250', '035270']);

// İl süzgeci: yazım farkı tolere edilir, listede olmayan il null
$eq('vd il eşleme', [Vd::il('istanbul'), Vd::il('ISPARTA'), Vd::il('canakkale'), Vd::il('ESKISEHIR'), Vd::il('Atlantis')], ['İstanbul', 'Isparta', 'Çanakkale', 'Eskişehir', null]);
$eq('vd il süzgeci', array_values(array_unique(array_column(Vd::ara($vl, '', 'Kilis'), 'il'))), ['Kilis']);

// Sayfalama: 50'lik sayfalar, aralık dışı/geçersiz sayfa en yakın geçerli sayfaya
[$g, $s, $t] = Vd::sayfa($vl, '2');
$eq('vd sayfa 2', [count($g), $s, $t, $g[0]['kod'] === $vl[50]['kod']], [50, 2, 18, true]);
[$g, $s] = Vd::sayfa($vl, '18');
$eq('vd son sayfa', [count($g), $s], [10, 18]);
$eq('vd sayfa sınırı', [Vd::sayfa($vl, '999')[1], Vd::sayfa($vl, '0')[1], Vd::sayfa($vl, 'abc')[1], Vd::sayfa($vl, '-3')[1], Vd::sayfa($vl, null)[1], Vd::sayfa($vl, ['2'])[1], Vd::sayfa($vl, '99999999999999999999')[1], Vd::sayfa($vl, '0000002')[1]], [18, 1, 1, 1, 1, 1, 18, 2]);
$eq('vd boş sonuç sayfası', array_slice(Vd::sayfa([], '3'), 1), [1, 1]);
$eq('vd sayfa dizisi', [Vd::sayfaDizisi(1, 18), Vd::sayfaDizisi(9, 18), Vd::sayfaDizisi(1, 1)], [[1, 2, 3, null, 18], [1, null, 7, 8, 9, 10, 11, null, 18], [1]]);

// Boş ve olumsuz sonuçlar
$eq('vd boş sorgu', count(Vd::ara($vl, '   ')), 860);
$eq('vd sonuç yok', Vd::ara($vl, 'uzay üssü'), []);
$eq('vd il + uymayan ad', Vd::ara($vl, 'kadikoy', 'Ankara'), []);
$eq('vd sorgu sınırı', count(Vd::parcalar(str_repeat('ab ', 100))), 27);
$eq('vd işaretler', $kodlar(Vd::ara($vl, '  "Kadıköy"!! ')), ['034272']);

// Sonuç bölümü (JS'in ?parca=1 ile aldığı parça): en fazla 50 satır, kaçışlanmış sorgu, sayfa bağlantıları
$tool = ['slug' => 'vergi-dairesi-kodlari'];
$parca = static function (string $q, string $il, mixed $sayfa, ?string $hata = null) use ($vl, $tool): string {
    $sonuc = Vd::ara($vl, $q, $il);
    [$gorunen, $s, $t] = Vd::sayfa($sonuc, $sayfa);
    return View::render('tool:vergidairesi/sonuc', ['tool' => $tool, 'q' => $q, 'il' => $il, 'hata' => $hata, 'gorunen' => $gorunen,
        'sayfa' => $s, 'toplamSayfa' => $t, 'say' => count($sonuc), 'toplam' => count($vl)]);
};
$h = $parca('', '', '1');
$eq('vd parça satır', substr_count($h, '<tr>') - 1, 50);
$eq('vd parça sayfa bağlantısı', [str_contains($h, 'sayfa=2'), str_contains($h, 'data-vd-sayfa="18"'), str_contains($h, '860 kayıt · Sayfa 1 / 18')], [true, true, true]);
$eq('vd parça boyutu < 20 KB', strlen($h) < 20000, true);
$h = $parca('<b>x</b>', '', '1');
$eq('vd parça kaçış + boş', [str_contains($h, '<b>x</b>'), str_contains($h, 'Aramanıza uyan vergi dairesi yok')], [false, true]);
$h = $parca('', 'İstanbul', '2', Vd::IL_HATA);
$eq('vd parça il + hata', [str_contains($h, '?il=%C4%B0stanbul" data-vd-sayfa="1" rel="prev"'), str_contains($h, Vd::IL_HATA)], [true, true]);
$eq('vd parça not', str_contains($parca('adalar', '', '1'), 'tasfiye hâlinde'), true);
$eq('vd parça not Kocamustafapaşa', str_contains($parca('034273', '', '1'), 'tasfiye sürecine girdi'), true);

// --- Akıllı arama (App\Core\TextMatch): eş anlamlılar, gürültü sözcükleri, yazım hatası, sıralama, vurgu, öneri
$eq('vd akıllı: Türkçe/büyük harf/ek', [$kodlar(Vd::ara($vl, 'kadikoy')), $kodlar(Vd::ara($vl, 'KADIKÖY')), $kodlar(Vd::ara($vl, 'kadıköyde'))], [['034272'], ['034272'], ['034272']]);
$eq('vd akıllı: "vd" / "vergi dairesi" gürültü', [$kodlar(Vd::ara($vl, 'kadıköy vd')), $kodlar(Vd::ara($vl, 'beşiktaş vergi dairesi')), $kodlar(Vd::ara($vl, 'Beşiktaş Vergi Dairesi Müdürlüğü')), $kodlar(Vd::ara($vl, 'besiktas'))],
    [['034272'], ['034251'], ['034251'], ['034251']]);
$eq('vd akıllı: yalnız gürültü → tüm liste', [count(Vd::ara($vl, 'vd')), count(Vd::ara($vl, 'vergi dairesi'))], [860, 860]);
$eq('vd akıllı: Eskişehir Defterdarlığı "vergi dairesi" ile', [$kodlar(Vd::ara($vl, 'eskişehir vergi dairesi')), $kodlar(Vd::ara($vl, 'defterdarlık'))], [['026250'], ['026250']]);
$eq('vd akıllı: mtv / nakil vasıtaları', [$kodlar(Vd::ara($vl, 'nakil vasitalari')), $kodlar(Vd::ara($vl, 'mtv istanbul')), $kodlar(Vd::ara($vl, 'motorlu taşıtlar vergisi'))], [['034287'], ['034287'], ['034287']]);
$eq('vd akıllı: büyük mükellef', $kodlar(Vd::ara($vl, 'büyük mükellef')), ['034207']);
$eq('vd akıllı: yazım hatası', [$kodlar(Vd::ara($vl, 'kadıkoyy')), $kodlar(Vd::ara($vl, 'kadkoy')), $kodlar(Vd::ara($vl, 'cankya'))], [['034272'], ['034272'], ['006257']]);
$eq('vd akıllı: hatasız sonuç varken yazım hatası yok', count(Vd::ara($vl, 'kale')) === count(array_filter($vl, static fn ($r) => (bool) preg_grep('/^kale/', array_keys($r['tok'])))), true);
$harc = $kodlar(Vd::ara($vl, 'harç'));
$eq('vd akıllı: harç ~ veraset', [in_array('006282', $harc, true), in_array('034253', $harc, true), in_array('006252', $harc, true), $kodlar(Vd::ara($vl, 'veraset ve intikal'))[0]], [true, true, true, '006252']);
$eq('vd akıllı: sayılı adlar', [$kodlar(Vd::ara($vl, '19 mayıs')), $kodlar(Vd::ara($vl, 'ondokuz mayıs')), $kodlar(Vd::ara($vl, 'dokuz eylül')), $kodlar(Vd::ara($vl, '9 eylül')), $kodlar(Vd::ara($vl, 'dört eylül')), $kodlar(Vd::ara($vl, 'beş ocak'))],
    [['055251', '055254'], ['055251', '055254'], ['035251'], ['035251'], ['058268'], ['001251']]);
$ank = Vd::ara($vl, 'ankara');
$eq('vd akıllı: ad il\'den önce', [$ank[0]['il'], str_contains($ank[0]['ad'], 'Ankara'), count($ank)], ['Ankara', true, 44]);
$eq('vd akıllı: il süzgeci + arama', [$kodlar(Vd::ara($vl, 'kurumlar', 'Ankara')), Vd::ara($vl, 'mtv', 'Ankara')], [['006283'], []]);
// Öneri: yalnız sonuç yokken ve öneri sonuç veriyorsa
$eq('vd öneri', [Vd::oneri($vl, 'bşktaş'), Vd::oneri($vl, 'kadıköy'), Vd::oneri($vl, 'uzay üssü'), Vd::oneri($vl, 'bşktaş', 'Ankara')], ['beşiktaş', null, null, null]);
// Vurgu: gürültü sözcükleri işaretlenmez; kodda eşleşen baş/son haneler
$eq('vd vurgu terimleri', [Vd::vurguTerimleri('kadıköy vd'), Vd::vurguTerimleri('vergi dairesi')], [['kadikoy'], []]);
$eq('vd kod vurgu', [Vd::kodVurgu('034272', ['034']), Vd::kodVurgu('034272', ['272']), Vd::kodVurgu('034272', ['34']), Vd::kodVurgu('034272', ['kadikoy'])],
    ['<mark>034</mark>272', '034<mark>272</mark>', '<mark>034</mark>272', '034272']);
$parca2 = static function (string $q, string $il = '') use ($vl, $tool): string {
    $sonuc = Vd::ara($vl, $q, $il);
    [$gorunen, $s, $t] = Vd::sayfa($sonuc, '1');
    return View::render('tool:vergidairesi/sonuc', ['tool' => $tool, 'q' => $q, 'il' => $il, 'hata' => null, 'gorunen' => $gorunen, 'sayfa' => $s,
        'toplamSayfa' => $t, 'say' => count($sonuc), 'toplam' => count($vl), 'vurgu' => $sonuc ? Vd::vurguTerimleri($q) : [], 'oneri' => $sonuc ? null : Vd::oneri($vl, $q, $il)]);
};
$h = $parca2('kadıköy vd');
$eq('vd parça vurgu', [str_contains($h, '<mark>Kadıköy</mark> Vergi Dairesi'), str_contains($h, '<mark>Vergi'), substr_count($h, '<tr>') - 1], [true, false, 1]);
$h = $parca2('034');
$eq('vd parça kod vurgu', [str_contains($h, '<code><mark>034</mark>272</code>'), substr_count($h, '<mark>')], [true, 50]);
$h = $parca2('<b>kadıköy</b><script>alert(1)</script>');
$eq('vd parça XSS', [str_contains($h, '<b>kad'), str_contains($h, '<script'), str_contains($h, 'alert(1)')], [false, false, false]);
$h = $parca2('"><i>kadıköy</i>');
$eq('vd parça XSS + sonuç', [str_contains($h, '<i>'), str_contains($h, '<mark>Kadıköy</mark>')], [false, true]);
$h = $parca2('bşktaş');
$eq('vd parça öneri bağlantısı', [str_contains($h, 'Bunu mu demek istediniz?'), str_contains($h, 'data-vd-oneri="beşiktaş"'), str_contains($h, '?q=be%C5%9Fikta%C5%9F"')], [true, true, true]);
$h = $parca2('bşktaş', 'İstanbul');
$eq('vd parça öneri il korunur', str_contains($h, '?q=be%C5%9Fikta%C5%9F&amp;il=%C4%B0stanbul"'), true);
// Hız: sorgu başına < 50 ms (önbellekli liste)
// Paralel yük altında kararlı: her sorgu 5 kez ölçülür, en iyi süresi alınır (sınır aynı: en yavaş sorgunun en iyisi < 50 ms)
$en = 0.0;
foreach (['kadikoy', 'kadıköy vd', 'mtv istanbul', 'kadıkoyy', 'büyük mükellef', 'harç', '034', 'ankara', 'uzay üssü', 'bşktaş', 'a b c d e f'] as $sq) {
    $iyi = INF;
    for ($k = 0; $k < 5; $k++) {
        $t0 = hrtime(true);
        Vd::ara($vl, $sq) ?: Vd::oneri($vl, $sq);
        $iyi = min($iyi, (hrtime(true) - $t0) / 1e6);
    }
    $en = max($en, $iyi);
}
$eq('vd hız < 50 ms', $en < 50, true);

// --- Doğal sorgular (genel sözcükler: kod, kodu, numara…), 5 haneli kod, plaka önceliği
$vdKod = static fn (string $q): array => array_column(Vd::ara($vl, $q), 'kod');
$eq('vd doğal: "kadıköy vergi dairesi kodu"', $vdKod('kadıköy vergi dairesi kodu'), ['034272']);
$eq('vd doğal: "istanbul vergi dairesi kodları" yalnız İstanbul', [count($vdKod('istanbul vergi dairesi kodları')) > 30,
    array_unique(array_map(static fn ($k) => substr($k, 0, 3), $vdKod('istanbul vergi dairesi kodları')))], [true, ['034']]);
$eq('vd doğal: yalnız genel sözcük → tüm liste', count($vdKod('vergi dairesi kodu')), count($vl));
$eq('vd: 5 haneli kod (baştaki 0 yazılmadan)', $vdKod('34272'), ['034272']);
$eq('vd: plaka önce, kod sonu arkada ("35")', [substr($vdKod('35')[0], 0, 3), array_slice($vdKod('35'), -1)[0] ?? null, Vd::kodPuan('035201', '35'), Vd::kodPuan('034235', '35'), Vd::kodPuan('062035', '20')], ['035', '034235', 1.0, 0.6, 0.0]);
