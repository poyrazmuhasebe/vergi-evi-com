<?php
declare(strict_types=1);

/**
 * Kurum numaraları rehberi: içerik dosyalarının birleştirilmesi (KurumRehberi::build) ve sayfa süzmesi (KurumController::filter).
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\KurumController as KC;
use App\Core\KurumRehberi as KR;

$dir = sys_get_temp_dir() . '/kurum-test-' . getmypid();
@mkdir($dir);
file_put_contents($dir . '/a.php', '<?php return ' . var_export([
    ['kurum' => 'Bakırköy Vergi Dairesi', 'tur' => 'vergi_dairesi', 'il' => 'İstanbul', 'ilce' => 'Bakırköy', 'kod' => '034284', 'adres' => '', 'eposta' => '', 'web' => '', 'not' => '',
        'kaynak_turu' => 'resmi', 'kaynak' => 'GİB PDF', 'numaralar' => [
            ['birim' => 'Santral', 'telefon' => '0212 453 82 00', 'dahili' => ''],
            ['birim' => 'Sicil Servisi', 'telefon' => '', 'dahili' => '8539'],
        ]],
], true) . ';');
file_put_contents($dir . '/b.php', '<?php return ' . var_export([
    // Aynı kurum, farklı yazımla: birleşmeli; aynı numara tekrar etmemeli; derleme numarası eklenmeli
    ['kurum' => 'BAKIRKÖY VERGİ DAİRESİ', 'tur' => 'vergi_dairesi', 'il' => 'istanbul', 'kaynak_turu' => 'derleme', 'kaynak' => 'Excel', 'numaralar' => [
        ['birim' => 'Sicil servisi', 'telefon' => '', 'dahili' => '8539'],
        ['birim' => 'Yoklama', 'telefon' => '0212 453 87 13', 'dahili' => ''],
    ]],
    ['kurum' => 'Beyoğlu SGK', 'tur' => 'sgk', 'il' => 'İstanbul', 'ilce' => 'Beyoğlu', 'kaynak_turu' => 'derleme', 'kaynak' => 'Excel', 'numaralar' => [
        ['birim' => 'İcra haciz takip', 'telefon' => '0535 000 00 00', 'dahili' => '', 'gizli' => true],
        ['birim' => 'İşveren', 'telefon' => '', 'dahili' => '12207'],
    ]],
    ['kurum' => 'Boş Kurum', 'tur' => 'bilinmeyen', 'il' => 'İstanbul', 'numaralar' => [['birim' => 'X', 'telefon' => '', 'dahili' => '']]],
], true) . ';');
file_put_contents($dir . '/_atlanir.php', '<?php return [["kurum" => "Atlanmalı", "numaralar" => [["telefon" => "1"]]]];');

$b = KR::build($dir);
array_map('unlink', glob($dir . '/*.php') ?: []);
@rmdir($dir);

$ad = array_column($b['kurumlar'], 'ad');
$eq('kurum: yazım farkıyla birleşir, _ dosyası atlanır', count(array_filter($ad, static fn ($a) => KR::norm($a) === KR::norm('Bakırköy Vergi Dairesi'))), 1);
$eq('kurum: atlanan dosya yok', in_array('Atlanmalı', $ad, true), false);
$bak = array_values(array_filter($b['kurumlar'], static fn ($k) => $k['kod'] === '034284'))[0];
$eq('kurum: resmî kaynak korunur', [$bak['kaynak_turu'], $bak['tur']], ['resmi', 'vergi_dairesi']);
$bakNums = array_values(array_filter($b['numaralar'], static fn ($n) => $n['kurum_id'] === $bak['id']));
$eq('kurum: tekrar eden dahili tek', count($bakNums), 3);
$eq('kurum: derleme numarası etiketli', array_column($bakNums, 'kaynak_turu'), ['resmi', 'resmi', 'derleme']);
$eq('kurum: bilinmeyen tür → diger', array_values(array_filter($b['kurumlar'], static fn ($k) => $k['ad'] === 'Boş Kurum'))[0]['tur'] ?? null, 'diger');
$eq('kurum: telefonu ve dahilisi boş numara atlanır', count(array_filter($b['numaralar'], static fn ($n) => $n['birim'] === 'X')), 0);
$eq('kurum: gizli işareti taşınır', array_values(array_filter($b['numaralar'], static fn ($n) => str_starts_with($n['telefon'], '0535')))[0]['gizli'] ?? null, 1);

// Sayfa verisi gibi: gizli numaralar çıkarılmış, servis grupları eklenmiş
$byK = [];
foreach ($b['numaralar'] as $n) {
    if ($n['gizli']) {
        continue;
    }
    $n['servis'] = KR::servisleri($n['birim']);
    $byK[$n['kurum_id']][] = $n;
}
$all = [];
foreach ($b['kurumlar'] as $k) {
    if (!empty($byK[$k['id']])) {
        $k['numaralar'] = $byK[$k['id']];
        $all[] = $k;
    }
}
$f0 = ['q' => '', 'tur' => '', 'ilce' => '', 'servis' => '', 'resmi' => false, 'aktif' => false];
$say = static fn (array $r): array => [count($r), array_sum(array_map(static fn ($k) => count($k['numaralar']), $r))];
$eq('süz: filtresiz', $say(KC::filter($all, $f0)), [2, 4]);
$eq('süz: gizli numara hiçbir aramada çıkmaz', $say(KC::filter($all, ['q' => '0535'] + $f0)), [0, 0]);
$eq('süz: servis sicil', $say(KC::filter($all, ['servis' => 'sicil'] + $f0)), [1, 1]);
$eq('süz: yalnız resmî', $say(KC::filter($all, ['resmi' => true] + $f0)), [1, 2]);
$eq('süz: tür sgk', $say(KC::filter($all, ['tur' => 'sgk'] + $f0)), [1, 1]);
$eq('süz: ilçe (normalize)', $say(KC::filter($all, ['ilce' => KR::norm('BEYOĞLU')] + $f0)), [1, 1]);
$eq('süz: kurum adıyla arama tüm numaraları getirir', $say(KC::filter($all, ['q' => 'bakırköy'] + $f0)), [1, 3]);
$eq('süz: kurum + birim sözcükleri', $say(KC::filter($all, ['q' => 'BAKIRKÖY yoklama'] + $f0)), [1, 1]);
$eq('süz: boşluksuz telefonla arama', $say(KC::filter($all, ['q' => '4538200'] + $f0)), [1, 1]);
$eq('süz: dahiliyle arama', $say(KC::filter($all, ['q' => '12207'] + $f0)), [1, 1]);
$eq('servis grubu: "Vergilendirme 1 Servisi"', KR::servisleri('Vergilendirme 1 Servisi'), ['vergilendirme']);
$eq('servis grubu: "İcra Satış Servisi"', KR::servisleri('İcra Satış Servisi'), ['icra']);
$eq('tel bağlantısı', [KR::telHref('0212 453 82 00'), KR::telHref('189')], ['+902124538200', '189']);
$eq('Ara düğmesi: href telHref ile aynı, numara kaçışlanır, rakamsızda yok', [
    (bool) preg_match('#^ <a class="kr-cagri" href="tel:\+903121891122" aria-label="0090 312 189 11 22 numarasını ara">#', KR::araDugme('0090 312 189 11 22')),
    str_contains(KR::araDugme('444 0 486 <b>'), 'aria-label="444 0 486 &lt;b&gt; numarasını ara"'), KR::araDugme(''), KR::araDugme('Santral'),
], [true, true, '', '']);
$faksHtml = (static function (): string {
    $k = ['numaralar' => [
        ['id' => 1, 'birim' => 'Santral', 'telefon' => '0212 453 82 00', 'dahili' => '', 'aciklama' => '', 'kaynak_turu' => 'resmi'],
        ['id' => 2, 'birim' => 'Faks', 'telefon' => '0212 453 82 99', 'dahili' => '', 'aciklama' => '', 'kaynak_turu' => 'resmi'],
    ]];
    ob_start();
    include dirname(__DIR__, 2) . '/app/views/partials/kurum-numaralar.php';
    return (string) ob_get_clean();
})();
$eq('Ara düğmesi faks hattında basılmaz, telefonda basılır', [
    str_contains($faksHtml, 'aria-label="0212 453 82 00 numarasını ara"'), str_contains($faksHtml, '0212 453 82 99 numarasını ara'),
    str_contains($faksHtml, 'href="tel:+902124538299" data-kr-tel'),
], [true, false, true]);

// "Bağcılar SGK" (derleme) + "Bağcılar Sosyal Güvenlik Merkezi" (resmî) → tek kurum, resmî ad, eski ad notta
$dir2 = sys_get_temp_dir() . '/kurum-test2-' . getmypid();
@mkdir($dir2);
file_put_contents($dir2 . '/a.php', '<?php return ' . var_export([['kurum' => 'Bağcılar SGK', 'tur' => 'sgk', 'il' => 'İstanbul', 'kaynak_turu' => 'derleme', 'kaynak' => 'Excel',
    'numaralar' => [['birim' => 'İcra', 'telefon' => '', 'dahili' => '12412']]]], true) . ';');
file_put_contents($dir2 . '/b.php', '<?php return ' . var_export([['kurum' => 'Bağcılar Sosyal Güvenlik Merkezi', 'tur' => 'sgk', 'il' => 'İstanbul', 'ilce' => 'Bağcılar',
    'kaynak_turu' => 'resmi', 'kaynak' => 'sgk.gov.tr', 'numaralar' => [['birim' => 'Santral', 'telefon' => '0212 630 61 00', 'dahili' => '']]]], true) . ';');
$b2 = KR::build($dir2);
array_map('unlink', glob($dir2 . '/*.php') ?: []);
@rmdir($dir2);
$eq('SGK kısaltması resmî adla birleşir', [count($b2['kurumlar']), $b2['kurumlar'][0]['ad'], $b2['kurumlar'][0]['aciklama'], $b2['kurumlar'][0]['kaynak_turu'], $b2['kurumlar'][0]['ilce']],
    [1, 'Bağcılar Sosyal Güvenlik Merkezi', 'Bağcılar SGK', 'resmi', 'Bağcılar']);
$eq('birleşen kurumda önce resmî sonra derleme', array_column($b2['numaralar'], 'kaynak_turu'), ['resmi', 'derleme']);

// --- Akıllı arama (KurumRehberi::ara, App\Core\TextMatch) gerçek içerik dosyalarıyla (veritabanından bağımsız)
$gb = KR::build();
$gn = [];
foreach ($gb['numaralar'] as $n) {
    if (!$n['gizli']) {
        $n['servis'] = KR::servisleri($n['birim']);
        $gn[$n['kurum_id']][] = $n;
    }
}
$gAll = [];
foreach ($gb['kurumlar'] as $k) {
    if (!empty($gn[$k['id']])) {
        $k['numaralar'] = $gn[$k['id']];
        $gAll[] = $k;
    }
}
$fa = ['q' => '', 'tur' => '', 'ilce' => '', 'servis' => '', 'resmi' => false, 'aktif' => true];
$ara = static fn (string $q, array $ek = []): array => KC::filter($gAll, ['q' => $q] + $ek + $fa);
$ilk = static fn (array $r): ?string => $r[0]['ad'] ?? null;
$turler = static fn (array $r): array => array_values(array_unique(array_column($r, 'tur')));
$r = $ara('ssk kadıköy');
$eq('kurum akıllı: ssk kadıköy', [$ilk($r), $turler($r)], ['Kadıköy Sosyal Güvenlik Merkezi', ['sgk']]);
$r = $ara('sgk');
$eq('kurum akıllı: sgk → tüm SGK kurumları', [$turler($r), count($r)], [['sgk'], count(array_filter($gAll, static fn ($k) => $k['tur'] === 'sgk'))]);
$eq('kurum akıllı: sosyal güvenlik merkezi = sgm', count($ara('sosyal güvenlik merkezi')) > 20 && $turler($ara('sgm')) === ['sgk'], true);
$r = $ara('vd beşiktaş');
$eq('kurum akıllı: vd beşiktaş', [$ilk($r), $turler($r)], ['Beşiktaş Vergi Dairesi', ['vergi_dairesi']]);
$eq('kurum akıllı: gelir idaresi / gib', [$ilk($ara('gelir idaresi')), $ilk($ara('gib')), $ilk($ara('GİB'))], ['Gelir İdaresi Başkanlığı', 'Gelir İdaresi Başkanlığı', 'Gelir İdaresi Başkanlığı']);
$eq('kurum akıllı: vimer / 189', [$ilk($ara('vimer')), $ilk($ara('189')), $ilk($ara('vergi iletişim merkezi'))], ['Vergi İletişim Merkezi (VİMER)', 'Vergi İletişim Merkezi (VİMER)', 'Vergi İletişim Merkezi (VİMER)']);
$eq('kurum akıllı: hmb', $ilk($ara('hmb')), 'Hazine ve Maliye Bakanlığı');
$r = $ara('kadıköy sicil');
$eq('kurum akıllı: kurum + birim', [$ilk($r), array_values(array_filter(array_merge(...array_map(static fn ($k) => array_column($k['numaralar'], 'birim'), $r)), static fn ($b) => stripos(KR::norm($b), 'sicil') === false))], ['Kadıköy Vergi Dairesi', []]);
$eq('kurum akıllı: icra ~ haciz ~ takip', [count($ara('haciz')) === count($ara('icra')), count($ara('icra')) > 30], [true, true]);
$eq('kurum akıllı: ihtilaf ~ uzlaşma', count($ara('uzlaşma')) === count($ara('ihtilaf')) && count($ara('ihtilaf')) > 30, true);
// Yazım hatası (yalnız hatasız arama boşsa) ve öneri
$eq('kurum akıllı: yazım hatası', [$ilk($ara('bakrköy')), $ilk($ara('kadıkoyy')), $ilk($ara('kadıköy sicl'))], ['Bakırköy Vergi Dairesi', 'Kadıköy Vergi Dairesi', 'Kadıköy Vergi Dairesi']);
$eq('kurum öneri', [KC::oneri($gAll, ['q' => 'bşktaş'] + $fa), KC::oneri($gAll, ['q' => 'bşktaş sicil'] + $fa), KC::oneri($gAll, ['q' => 'xqzw'] + $fa), KC::oneri($gAll, ['q' => ''] + $fa)],
    ['beşiktaş', 'beşiktaş sicil', null, null]);
// Telefon: bitişik rakam parçası, boşluklu yazım, dahili ve birimdeki sayı
$kad = static fn (array $r): array => array_column(array_values(array_filter($r, static fn ($k) => $k['ad'] === 'Kadıköy Vergi Dairesi'))[0]['numaralar'] ?? [], 'telefon');
$eq('kurum akıllı: telefon parçası', [$kad($ara('4145376')), $kad($ara('0216 414 53 76')), $kad($ara('414 53 76'))], [['0216 414 53 76'], ['0216 414 53 76'], ['0216 414 53 76']]);
$r = $ara('kadıköy 114');
$eq('kurum akıllı: dahili', [$ilk($r), array_column($r[0]['numaralar'] ?? [], 'birim')], ['Kadıköy Vergi Dairesi', ['Vergilendirme 1 Servisi']]);
$eq('kurum akıllı: birimdeki tek haneli sayı', array_values(array_unique(array_merge(...array_map(static fn ($k) => array_map(static fn ($n) => (bool) preg_match('/(?<!\d)1(?!\d)/', $n['birim'] . ' ' . $n['aciklama'] . ' ' . $n['telefon'] . ' ' . $n['dahili']), $k['numaralar']), $ara('vergilendirme 1'))))), [true]);
// Süzgeçler aramayla birlikte korunur
$eq('kurum akıllı: tür + arama', $turler($ara('kadıköy', ['tur' => 'sgk'])), ['sgk']);
$eq('kurum akıllı: servis + arama', array_values(array_unique(array_merge(...array_map(static fn ($k) => array_map(static fn ($n) => in_array('sicil', $n['servis'], true), $k['numaralar']), $ara('kadıköy', ['servis' => 'sicil']))))), [true]);
// XSS: sorgu ve vurgu kaçışlanır
$eq('kurum akıllı: XSS sorgusu', $ara('<script>alert(1)</script>'), []);
$parcaK = static function (string $q) use ($gAll, $fa): string {
    $f = ['q' => $q] + $fa;
    $r = KC::filter($gAll, $f);
    return App\Core\View::render('partials/kurum-sonuc', ['f' => $f, 'gorunen' => array_slice($r, 0, 10), 'sayfa' => 1, 'toplamSayfa' => 1, 'sayKurum' => count($r), 'sayNo' => 0,
        'vurgu' => $r ? KR::vurguTerimleri($q) : [], 'oneri' => $r ? null : KC::oneri($gAll, $f)]);
};
$h = $parcaK('"><i>kadıköy</i> sicil');
$eq('kurum parça vurgu + XSS', [str_contains($h, '<mark>Kadıköy</mark> Vergi Dairesi'), str_contains($h, '<mark>Sicil</mark>'), str_contains($h, '<i>')], [true, true, false]);
$h = $parcaK('4145376');
$eq('kurum parça telefon vurgu', str_contains($h, '><mark>0216 414 53 76</mark></a>'), true);
$h = $parcaK('bşktaş');
$eq('kurum parça öneri bağlantısı', [str_contains($h, 'Bunu mu demek istediniz?'), str_contains($h, 'data-kurum-oneri="beşiktaş"'), str_contains($h, '?q=be%C5%9Fikta%C5%9F"')], [true, true, true]);
// Yönetim listesi araması
$rows = array_map(static fn ($k) => array_diff_key($k, ['numaralar' => 1]), $gb['kurumlar']);
$eq('kurum yönetim araması', [KR::yonetimAra($rows, 'ssk kadıköy')[0]['ad'] ?? null, count(KR::yonetimAra($rows, '')), isset(KR::yonetimAra($rows, 'sgk')[0]['numaralar'])],
    ['Kadıköy Sosyal Güvenlik Merkezi', count($rows), false]);
// Hız: sorgu başına < 100 ms (81 il, 1.900+ kurum, 5.400+ numara; tek süreçte en yavaşı ~40 ms: "santral" neredeyse her kurumda
// numara satırı puanlatır, "vimer"in eş anlamlısı her vergi dairesini aday yapar)
// Paralel yük altında kararlı: her sorgu 5 kez, en iyi süre (sınır aynı: en yavaş sorgunun en iyisi < 50 ms)
$en = 0.0;
foreach (['ssk kadıköy', 'sgk', 'vd beşiktaş', 'vimer', 'santral', 'kadıköy sicil', '0216', '4538200', 'vergilendirme 1', 'bakrköy', '<script>alert(1)</script>', 'kdv iade'] as $sq) {
    $iyi = INF;
    for ($k = 0; $k < 5; $k++) {
        $t0 = hrtime(true);
        KC::filter($gAll, ['q' => $sq] + $fa) ?: KC::oneri($gAll, ['q' => $sq] + $fa);
        $iyi = min($iyi, (hrtime(true) - $t0) / 1e6);
    }
    $en = max($en, $iyi);
}
$eq('kurum hız < 100 ms', $en < 100, true);

// --- Doğal sorgular (genel sözcükler: telefon, numara, iletişim…)
$eq('kurum doğal: "kadıköy vd telefon"', $ilk($ara('kadıköy vd telefon')), 'Kadıköy Vergi Dairesi');
$eq('kurum doğal: "bakırköy vergi dairesi iletişim"', $ilk($ara('bakırköy vergi dairesi iletişim')), 'Bakırköy Vergi Dairesi');
$eq('kurum öneri: süzgeç tüm kurumları eliyorsa yok', KC::oneri($gAll, ['q' => 'bşktaş', 'ilce' => 'yokboyleilce'] + $fa), null);

// --- Resmî kaynakla düzeltilmiş kayıtlar: içerik dosyası ve veritabanı aynı değeri taşımalı (yeni kurulum dosyadan, mevcut kurulum
// migration'la gelir). Başakşehir kodu GİB Defterdarlık ve Vergi Daireleri Listesi'nden; Tuzla adresi GİB İstanbul adres-telefon rehberinden (0132).
$vdDuzeltme = ['Başakşehir Vergi Dairesi' => ['kod', '034299'], 'Tuzla Vergi Dairesi' => ['adres', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47/A B Blok Kat: 2-3 Kartal/İstanbul']];
$vdDosya = array_column($gb['kurumlar'], null, 'ad');
$vdDb = App\Core\Database::instance();
foreach ($vdDuzeltme as $vdAd => [$vdAlan, $vdDeger]) {
    $eq("kurum düzeltme dosya: {$vdAd} {$vdAlan}", $vdDosya[$vdAd][$vdAlan] ?? null, $vdDeger);
    $eq("kurum düzeltme veritabanı: {$vdAd} {$vdAlan}", $vdDb->value("SELECT {$vdAlan} FROM kurumlar WHERE ad = ? AND tur = ?", [$vdAd, 'vergi_dairesi']), $vdDeger);
}
$eq('kurum kod aramasında Başakşehir', $ilk($ara('034299')), 'Başakşehir Vergi Dairesi');
