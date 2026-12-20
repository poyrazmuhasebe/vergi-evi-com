<?php
declare(strict_types=1);

/**
 * Kurum rehberinin aylık GİB kontrolü (App\Core\KurumKontrol; migration 0141; app/cli/kurum-rehberi-kontrol.php). Ağ yok: GİB uçları
 * sahte taşıyıcıyla, beklemeler sayılarak (uyumadan) çalışır.
 *  - Ayrıştırma (telefon yazımları), dönüşümün 0137 il içerik dosyalarıyla ve 0141 başlangıç görüntüsüyle aynılığı (Bayburt).
 *  - İstemci: yavaşlık kuralı (4–9 sn, 40 istekte 60–120 sn mola), 403/429/5xx/CAPTCHA/JSON olmayan/biçim dışı yanıtta durma.
 *  - Fark ve sınıflandırma: güvenli/güvensiz, panelden değişmiş satır koruması, kişisel satır, eşikler (oran, il başına düşüş, eksik tarama).
 *  - Uçtan uca (sahte 81 il): değişiklik yok, ayda bir, güvenli uygulama + sağlık denetimi (gerçek sayfa üretimi), geri alma, sağlık
 *    denetimi başarısızsa ROLLBACK, eşik aşımı, kuru deneme, tek il, tarama durması ve --devam, bildirim (panel notu + e-posta) içerikleri.
 * Testin eklediği kurum, not ve görüntü kayıtları sonunda geri alınır (sonraki kurum testlerinin sayıları değişmesin).
 */

use App\Core\Database;
use App\Core\KurumKontrol\Donusturucu as KkD;
use App\Core\KurumKontrol\GibIstemci as KkI;
use App\Core\KurumKontrol\Karsilastirici as KkK;
use App\Core\KurumKontrol\Kontrol as KkC;
use App\Core\KurumKontrol\TaramaDurdu as KkT;
use App\Core\KurumKontrol\Uygulama as KkU;
use App\Core\KurumRehberi as KkR;

$kkDb = Database::instance();

// ---------------------------------------------------------------- ayrıştırma
$eq('telefon: "/ 33" ikinci hat, "/1414" dahili, "/ 138 - 142" dahili aralığı, artık rakam çözülemeyen', [
    KkD::telParcala('+90 212 422 00 32 / 33'), KkD::telParcala('+90 212 453 82 00/1414'), KkD::telParcala('+90 216 999 22 33 / 138 - 142'),
    KkD::telParcala('0212 999 22 33 ek 5')[1][0] ?? null, KkD::telParcala(null)],
    [[['0212 422 00 32', ''], ['0212 422 00 33', '']], [['0212 453 82 00', '1414']], [['0216 999 22 33', '138–142']], '?0212 999 22 33 ek 5', []]);
$eq('taşra yazımları: "1354-55" iki hat, alan kodsuz 7 hane kurum santralinin alan koduyla, "pbx" çözülemez', [
    KkD::telGenis('+90 446 223 1354-55'), KkD::telGenis('+90 211 21 45', '458'), KkD::telGenis('+90 324 999 42 05 - 9 pbx')[0][0]],
    [[['0446 223 13 54', '', ''], ['0446 223 13 55', '', '']], [['0458 211 21 45', '', 'alan kodu kurum santralinden']], '?+90 324 999 42 05 - 9 pbx']);
$eq('e-posta: kişi adı biçimli yayımlanmaz, kurum kısaltmalı yayımlanır', [KkD::epostaUygun('ahmet.yilmaz@gelirler.gov.tr'),
    KkD::epostaUygun('meis.bayburtvd@gelirler.gov.tr'), KkD::epostaUygun('<null>')], ['', 'meis.bayburtvd@gelirler.gov.tr', '']);
$eq('satır denetimi: geçerli, cep, kişi adı, biçim', [KkK::satirSorunu(['Santral', '0458 999 00 10', '', '']), KkK::satirSorunu(['Santral', '0532 123 45 67', '', '']),
    KkK::satirSorunu(['Ali Bey', '0458 999 00 10', '', '']), KkK::satirSorunu(['Santral', '458 999 00 10', '', '']), KkK::satirSorunu(['Santral', '0458 999 00 10', '1a', ''])],
    [null, 'kişisel veri olabilir', 'kişisel veri olabilir', 'telefon biçimi geçersiz', 'dahili biçimi geçersiz']);

// Araştırma ham verisi depodaysa (geliştirme kopyası): dönüşüm = il içerik dosyası = 0141 başlangıç görüntüsü
$kkHamDosya = ROOT_PATH . '/docs/arastirma/gib-il-telefon-rehberi/ham/BAYBURT.json';
if (is_file($kkHamDosya)) {
    $kkHam = json_decode((string) file_get_contents($kkHamDosya), true);
    $kkG = KkD::il($kkHam, KkD::adSayaci(KkD::normalize($kkHam)));
    $kkIcerik = require KkR::dir() . '/iller/bayburt.php';
    $kkBek = [];
    foreach ($kkIcerik as $k) {
        $kkBek[$k['kurum']] = [$k['tur'], $k['ilce'], $k['adres'], $k['eposta'], $k['kod'], array_map(static fn ($n) => [$n['birim'], $n['telefon'], $n['dahili'], $n['not']], $k['numaralar'])];
    }
    $kkBen = [];
    foreach ($kkG['kurumlar'] as $k) {
        $kkBen[$k['ad']] = [$k['tur'], $k['ilce'], $k['adres'], $k['eposta'], $k['kod'], $k['satirlar']];
    }
    ksort($kkBek);
    ksort($kkBen);
    $kkSeed = json_decode((require ROOT_PATH . '/database/migrations/veri/0141_kurum_rehberi_kaynak.php')['Bayburt'], true);
    $eq('Bayburt: dönüşüm il içerik dosyasıyla (0137) ve 0141 başlangıç görüntüsüyle aynı', [$kkBen === $kkBek, $kkSeed['kurumlar'] === $kkG['kurumlar'],
        $kkG['birim_sayisi'], count($kkG['kurumlar'])], [true, true, 8, 6]);
}
$eq('0141: 81 ilin başlangıç görüntüsü yüklendi', [(int) $kkDb->value('SELECT COUNT(*) FROM kurum_rehberi_kaynak'),
    (int) $kkDb->value("SELECT kurum_sayisi FROM kurum_rehberi_kaynak WHERE il = 'Bayburt'")], [81, 6]);

// ---------------------------------------------------------------- istemci
$kkUyku = [];
$kkUyu = static function (float $s) use (&$kkUyku): void {
    $kkUyku[] = $s;
};
$kkYanit = static fn (mixed $rc): array => [200, 'application/json', (string) json_encode(['status' => 200, 'resultContainer' => $rc], JSON_UNESCAPED_UNICODE)];
$kkI = new KkI(static fn () => $kkYanit([['title' => 'Vergi Daireleri']]), $kkUyu);
for ($i = 0; $i < 45; $i++) {
    $kkI->katmanlar('BAYBURT');
}
$kkKisa = array_values(array_filter($kkUyku, static fn ($s) => $s < 10));
$kkMola = array_values(array_filter($kkUyku, static fn ($s) => $s >= 10));
$eq('yavaşlık: ilk istekten önce bekleme yok, sonra her istekte 4–9 sn, 40. istekten sonra bir kez 60–120 sn mola', [count($kkKisa),
    min($kkKisa) >= 4.0 && max($kkKisa) <= 9.0, count($kkMola), ($kkMola[0] ?? 0) >= 60.0 && ($kkMola[0] ?? 0) <= 120.0, $kkI->istekSayisi()], [44, true, 1, true, 45]);
$kkDur = static function (callable $tasiyici, string $yontem = 'katmanlar'): string {
    try {
        $i = new KkI($tasiyici, static function (float $s): void {
        });
        $yontem === 'adres' ? $i->adres('BAYBURT', 'X') : $i->katmanlar('BAYBURT');
        return '';
    } catch (KkT $e) {
        return $e->getMessage();
    }
};
$eq('durma: 403, 429, 503, CAPTCHA, JSON olmayan, beklenmeyen biçim, ağ hatası (yeniden deneme yok)', [
    str_starts_with($kkDur(static fn () => [403, 'text/html', 'yasak']), 'HTTP 403'), str_starts_with($kkDur(static fn () => [429, '', '']), 'HTTP 429'),
    str_starts_with($kkDur(static fn () => [503, '', '']), 'HTTP 503'), str_starts_with($kkDur(static fn () => [200, 'text/html', '<div class="g-recaptcha">captcha</div>']), 'CAPTCHA'),
    str_starts_with($kkDur(static fn () => [200, 'text/html', '<html>bakım</html>']), 'JSON olmayan'),
    str_contains($kkDur(static fn () => [200, 'application/json', '{"durum":"ok"}']), 'beklenen biçimde değil'),
    str_contains($kkDur(static fn () => [200, 'application/json', '{"resultContainer":"metin"}'], 'adres'), 'beklenen biçimde değil'),
    str_starts_with($kkDur(static function (): array {
        throw new RuntimeException('Could not resolve host');
    }), 'ağ hatası')], [true, true, true, true, true, true, true, true]);
$eq('adres yanıtı: kayıt yoksa null; yalnız ayrıştırmanın kullandığı alanlar (kayıt kimliği alınmaz)', [
    (new KkI(static fn () => $kkYanit(null), $kkUyu))->adres('BAYBURT', 'X'),
    array_keys((new KkI(static fn () => $kkYanit(['userid' => 790, 'id' => 1, 'adres' => 'A', 'telefon' => 'T', 'birimAdresDetayList' => [['title' => 'S', 'telefon' => 'x', 'userid' => 5]]]), $kkUyu))
        ->adres('BAYBURT', 'X'))], [null, ['adres', 'telefon', 'birimAdresDetayList', 'subeAdresList']]);

// ---------------------------------------------------------------- fark ve eşikler (saf)
$kkKurum = static fn (array $satirlar, string $ad = 'Deneme Vergi Dairesi', string $adres = 'A Mah./Bayburt'): array => ['ad' => $ad, 'tur' => 'vergi_dairesi',
    'il' => 'Bayburt', 'ilce' => '', 'kod' => '', 'adres' => $adres, 'eposta' => '', 'kaynak' => '', 'ek' => false, 'satirlar' => $satirlar];
$kkEski = ['Bayburt' => ['il' => 'Bayburt', 'birim_sayisi' => 10, 'kurumlar' => [
    'A' => $kkKurum([['Santral', '0458 999 00 10', '', ''], ['Faks', '0458 999 00 11', '', ''], ['Servis', '0458 999 00 12', '', '']]),
    'B' => $kkKurum([['Santral', '0458 999 00 50', '', '']], 'Öteki Vergi Dairesi')], 'supheli' => [], 'kisisel' => []]];
$kkYeni = ['Bayburt' => ['il' => 'Bayburt', 'birim_sayisi' => 10, 'kurumlar' => [
    'A' => $kkKurum([['Santral', '0458 999 00 20', '', ''], ['Faks', '0458 999 00 11', '', 'not'], ['Servis 2', '0458 999 00 12', '', ''],
        ['Yeni Servis', '0458 999 00 13', '', '']], 'Deneme Vergi Dairesi', 'B Mah./Bayburt'),
    'C' => $kkKurum([['Santral', '0458 999 00 60', '', '']], 'Yeni Vergi Dairesi')], 'supheli' => [['birim' => 'X', 'ham' => '?1', 'neden' => 'n', 'kimlik' => 'A']],
    'kisisel' => ['A' => 1]]];
$kkF = KkK::farklar($kkEski, $kkYeni);
$kkTurler = array_map(static fn ($f) => $f['tur'] . ($f['tur'] === 'alan_degisti' ? ':' . $f['alan'] : ''), $kkF);
sort($kkTurler);
$eq('farklar: numara değişti, yeni numara, birim adı, not, adres, yeni ve kaybolan kurum, şüpheli, kişisel', $kkTurler,
    ['alan_degisti:adres', 'birim_adi_degisti', 'kaybolan_kurum', 'kisisel', 'not_degisti', 'numara_degisti', 'numara_eklendi', 'supheli', 'yeni_kurum']);
$kkE = KkK::esikler($kkEski, $kkYeni, $kkF, true);
$eq('eşik: tam olmayan tarama + oran (yeni kurum/kaybolan kurum satır sayısıyla) ', [$kkE['gecti'], $kkE['etkilenen'], $kkE['toplam'],
    count(array_filter($kkE['nedenler'], static fn ($n) => str_contains($n, 'taranan il sayısı'))), count(array_filter($kkE['nedenler'], static fn ($n) => str_contains($n, 'oranı')))],
    [false, 8, 4, 1, 1]);
$kkDusus = ['Bayburt' => ['il' => 'Bayburt', 'birim_sayisi' => 7, 'kurumlar' => $kkEski['Bayburt']['kurumlar']]];
$eq('eşik: il başına GİB birim sayısı %20\'den fazla düşerse (10 → 7) uygulanmaz; %20 (10 → 8) geçer', [
    KkK::esikler($kkEski, $kkDusus, [], false)['nedenler'],
    KkK::esikler($kkEski, ['Bayburt' => ['birim_sayisi' => 8] + $kkDusus['Bayburt']], [], false)['nedenler']],
    [['tarama tüm illeri kapsamıyor', 'Bayburt: GİB birim sayısı 10 → 7 (%30 düşüş)'], ['tarama tüm illeri kapsamıyor']]);
$kkIs = KkK::goruntuyeIsle($kkEski, $kkF);
$eq('görüntüye işleme: eski + tüm farklar = yeni; ters işleme eskiye döner', [$kkIs['Bayburt']['kurumlar']['A']['satirlar'] == $kkYeni['Bayburt']['kurumlar']['A']['satirlar']
    || count(array_diff(array_map('json_encode', $kkIs['Bayburt']['kurumlar']['A']['satirlar']), array_map('json_encode', $kkYeni['Bayburt']['kurumlar']['A']['satirlar']))) === 0,
    array_keys($kkIs['Bayburt']['kurumlar']), $kkIs['Bayburt']['kurumlar']['A']['adres'],
    KkK::goruntuyeIsle($kkIs, $kkF, true)['Bayburt']['kurumlar']['A']['satirlar'] === $kkEski['Bayburt']['kurumlar']['A']['satirlar']],
    [true, ['A', 'C'], 'B Mah./Bayburt', true]);
$eq('ad uyumu: yalnız "(İl)" eki farkı ad değişikliği sayılmaz', [
    KkK::adlariUyumla(['kurumlar' => ['A' => ['ad' => 'X Saymanlık Müdürlüğü (Bayburt)']]], ['kurumlar' => ['A' => ['ad' => 'X Saymanlık Müdürlüğü', 'il' => 'Bayburt']]])['kurumlar']['A']['ad'],
    KkK::adlariUyumla(['kurumlar' => ['A' => ['ad' => 'X Saymanlık Müdürlüğü']]], ['kurumlar' => ['A' => ['ad' => 'Y Saymanlık Müdürlüğü', 'il' => 'Bayburt']]])['kurumlar']['A']['ad']],
    ['X Saymanlık Müdürlüğü (Bayburt)', 'Y Saymanlık Müdürlüğü']);

// ---------------------------------------------------------------- uçtan uca (sahte 81 il)
$kkGibAdi = static fn (string $il): string => strtoupper(str_replace(' ', '', KkD::sade($il)));
$kkIller = [];
foreach (KkR::IL_ADLARI as $i => $il) {
    $kkIller[] = ['ilkod' => sprintf('%02d', $i + 1), 'il' => $kkGibAdi($il), 'ilDisplayName' => $il];
}
$kkBirim = static fn (string $gib): array => ['vdKodu' => '069999', 'vdAdi' => 'DENEMEKONTROL', 'vdUzunAdi' => 'DENEMEKONTROL VERGİ DAİRESİ MÜD.', 'vdIlAdi' => $gib];
$kkDunyaV1 = [];
foreach ($kkIller as $x) {
    $kkDunyaV1[$x['il']] = ['adres' => 'Deneme Mah. No:1 Merkez - ' . $x['il'], 'telefon' => '+90 458 999 00 10', 'fax' => '+90 458 999 00 11', 'eposta' => null,
        'birimAdresDetayList' => null, 'subeAdresList' => null, 'title' => 'DENEMEKONTROL VERGİ DAİRESİ MÜD.', 'updated_at' => '2026-02-23T13:48:29'];
}
$kkDunya = $kkDunyaV1;
$kkSayac = 0;
$kkHataAt = [];
$kkTasiyici = static function (string $yontem, string $url, array $b, ?string $govde) use (&$kkDunya, &$kkSayac, &$kkHataAt, $kkIller, $kkBirim, $kkYanit): array {
    $kkSayac++;
    if (isset($kkHataAt[$kkSayac])) {
        return [$kkHataAt[$kkSayac], 'text/html', 'engellendi'];
    }
    $g = $govde !== null ? json_decode($govde, true) : [];
    return match (true) {
        str_contains($url, 'map/listIlBilgi') => $kkYanit($kkIller),
        str_contains($url, 'katman/listAll') => $kkYanit([['title' => 'Vergi Daireleri', 'shortName' => 'vergidairesi']]),
        str_contains($url, 'birim/listWithSicil') => $kkYanit(isset($kkDunya[$g['ilkodu']]) ? [$kkBirim($g['ilkodu'])] : []),
        default => $kkYanit($kkDunya[$g['ilkodu']] ?? null),
    };
};
$kkHamUret = static function (array $dunya) use ($kkIller, $kkBirim): array {
    $out = [];
    foreach ($kkIller as $x) {
        $b = $kkBirim($x['il']);
        $y = $dunya[$x['il']] ?? null;
        $out[] = ['il' => $x, 'katmanlar' => ['Vergi Daireleri'], 'birimler' => ['Vergi Daireleri' => $y !== null ? [$b] : []],
            'adresler' => $y !== null ? [$b['vdUzunAdi'] => ['katmanlar' => ['Vergi Daireleri'], 'birim' => $b, 'yanit' => $y]] : []];
    }
    return $out;
};
$kkGoruntuKur = static function (array $dunya) use ($kkDb, $kkHamUret): void {
    $kkDb->delete('kurum_rehberi_kaynak', '1 = 1');
    $g = [];
    foreach ($kkHamUret($dunya) as $h) {
        $x = KkD::il($h);
        $g[$x['il']] = $x;
    }
    KkC::goruntuYaz($kkDb, $g, Database::now());
};
$kkEposta = [];
$kkGonder = static function (string $to, string $konu, string $baslik, string $govde) use (&$kkEposta): bool {
    $kkEposta[] = ['to' => $to, 'konu' => $konu, 'govde' => $govde];
    return true;
};
$kkKontrol = static function (?callable $denetle = null) use (&$kkSayac, $kkTasiyici, $kkGonder, $kkDb): KkC {
    $kkSayac = 0;
    return new KkC($kkDb, new KkI($kkTasiyici, static function (float $s): void {
    }), null, $kkGonder, $denetle);
};
$kkSatir = static fn (int $kid): array => array_map(static fn ($r) => $r['birim'] . '|' . $r['telefon'] . '|' . $r['aciklama'],
    $kkDb->fetchAll('SELECT birim, telefon, aciklama FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$kid]));
$kkSonNot = static fn (): ?array => $kkDb->fetch("SELECT onem, baslik, ayrinti FROM guncelleme_not WHERE kod = 'kurum_rehberi' ORDER BY id DESC LIMIT 1");
$kkGoruntuSatir = static function () use ($kkDb): array {
    $g = json_decode((string) $kkDb->value("SELECT veri FROM kurum_rehberi_kaynak WHERE il = 'Bayburt'"), true);
    return array_map(static fn ($r) => implode('|', $r), $g['kurumlar']['DENEMEKONTROL VERGİ DAİRESİ MÜD.']['satirlar'] ?? []);
};

$kkSeedYedek = $kkDb->fetchAll('SELECT * FROM kurum_rehberi_kaynak');
$kkEpostaAyar = App\Core\Settings::get('nobetci_eposta');
$kkKid = 0;
try {
    App\Core\Settings::set('nobetci_eposta', 'yonetici@example.com');
    $kkGoruntuKur($kkDunyaV1);
    $kkDerived = KkD::il($kkHamUret($kkDunyaV1)[array_search('BAYBURT', array_column($kkIller, 'il'), true)]);
    $kkKid = $kkDb->insert('kurumlar', ['ad' => 'Denemekontrol Vergi Dairesi', 'tur' => 'vergi_dairesi', 'il' => 'Bayburt', 'ilce' => 'Merkez', 'kod' => '',
        'adres' => $kkDerived['kurumlar']['DENEMEKONTROL VERGİ DAİRESİ MÜD.']['adres'], 'eposta' => '', 'web' => '', 'aciklama' => '', 'kaynak_turu' => 'resmi',
        'kaynak' => 'GİB', 'is_active' => 1, 'sort_order' => 99999, 'updated_at' => Database::now()]);
    foreach ([['Santral', '0458 999 00 10'], ['Faks', '0458 999 00 11']] as $i => [$b, $t]) {
        $kkDb->insert('kurum_numaralari', ['kurum_id' => $kkKid, 'birim' => $b, 'telefon' => $t, 'dahili' => '', 'aciklama' => '', 'kaynak_turu' => 'resmi',
            'gizli' => 0, 'sort_order' => ($i + 1) * 10, 'updated_at' => Database::now()]);
    }
    App\Core\Cache::forget('kurum_rehberi');

    // 0) Görüntü bu ay taranmışsa (başlangıç taraması) aynı ay tam koşu yapılmaz
    $kkDb->pdo()->exec("UPDATE kurum_rehberi_kaynak SET tarama = '" . date('Y-m') . "-01 00:00:00'");
    $r = $kkKontrol()->calistir();
    $eq('başlangıç görüntüsü bu ay taranmışsa GİB\'e istek atılmadan çıkılır', [$r['calisti'], $r['neden'], $kkSayac], [false, 'bu_ay_yapildi', 0]);
    $kkDb->pdo()->exec("UPDATE kurum_rehberi_kaynak SET tarama = '2000-01-01 00:00:00'");

    // 1) Değişiklik yok; ayda bir
    $r = $kkKontrol()->calistir();
    $n = $kkSonNot();
    $eq('uçtan uca: değişiklik yok — 244 istek (il listesi + 81 × 3), bilgi notu ve e-posta', [$r['durum'], $kkSayac, $n['onem'] ?? null,
        $n['baslik'] ?? null, count($kkEposta), $kkEposta[0]['to'] ?? null, str_contains($kkEposta[0]['govde'] ?? '', 'etkileyen bir değişiklik yok')],
        ['tamam', 244, 'bilgi', 'Kurum rehberi GİB kontrolü: değişiklik yok', 1, 'yonetici@example.com', true]);
    $r = $kkKontrol()->calistir();
    $eq('ayda bir: bu ayın tam koşusu bittiyse GİB\'e istek atılmadan çıkılır', [$r['calisti'], $r['neden'], $kkSayac], [false, 'bu_ay_yapildi', 0]);

    // 2) Güvenli değişiklikler uygulanır (gerçek sayfa denetimiyle); adres değişikliği onaya düşer
    $kkDunya['BAYBURT']['telefon'] = '+90 458 999 00 20';
    $kkDunya['BAYBURT']['birimAdresDetayList'] = [['title' => 'Mükellef Hizmetleri', 'telefon' => '+90 458 999 00 30', 'telefon2' => null, 'fax' => null]];
    $kkDunya['BAYBURT']['adres'] = 'Yeni Mah. No:5 Merkez - BAYBURT';
    $kkEposta = [];
    $r = $kkKontrol()->calistir(['zorla' => true]);
    $kkB = $kkDb->fetch('SELECT * FROM kurum_rehberi_kosu WHERE id = ?', [$r['kosu_id']]);
    $kkA = json_decode((string) $kkB['ayrinti'], true);
    $n = $kkSonNot();
    $eq('uygulandı: santral güncellendi, yeni servis eklendi; adres değişmedi (onay bekliyor); kayıt eski/yeni değerli; görüntüde yeni numaralar, eski adres', [
        $r['durum'], $kkSatir($kkKid), (string) $kkDb->value('SELECT adres FROM kurumlar WHERE id = ?', [$kkKid]) === $kkDerived['kurumlar']['DENEMEKONTROL VERGİ DAİRESİ MÜD.']['adres'],
        (int) $kkB['uygulanan'], (int) $kkB['bekleyen'], array_column($kkA['uygulama']['kayit'], 'islem'), $kkA['uygulama']['kayit'][0]['eski']['telefon'] ?? null,
        $kkGoruntuSatir(), str_contains((string) $kkDb->value("SELECT veri FROM kurum_rehberi_kaynak WHERE il = 'Bayburt'"), 'Deneme Mah.')],
        ['tamam', ['Santral|0458 999 00 20|', 'Faks|0458 999 00 11|', 'Mükellef Hizmetleri|0458 999 00 30|'], true, 2, 1, ['guncelle', 'ekle'], '0458 999 00 10',
            ['Santral|0458 999 00 20||', 'Faks|0458 999 00 11||', 'Mükellef Hizmetleri|0458 999 00 30||'], true]);
    $kkNa = json_decode((string) ($n['ayrinti'] ?? ''), true);
    $eq('bildirim: uyarı notu "2 güvenli değişiklik uygulandı, 1 değişiklik onay bekliyor"; satırlarda uygulanan ve bekleyen; e-postada aynı', [$n['onem'] ?? null,
        $n['baslik'] ?? null, count(array_filter($kkNa['satirlar'] ?? [], static fn ($s) => str_starts_with($s, 'Uygulandı: Bayburt / Denemekontrol Vergi Dairesi — numara değişti: Santral: 0458 999 00 10 → 0458 999 00 20'))),
        count(array_filter($kkNa['satirlar'] ?? [], static fn ($s) => str_starts_with($s, 'Onay bekliyor: Bayburt / Denemekontrol Vergi Dairesi — adres:'))),
        $kkEposta[0]['konu'] ?? null, str_contains($kkEposta[0]['govde'] ?? '', 'yeni numara: Mükellef Hizmetleri: 0458 999 00 30')],
        ['uyari', 'Kurum rehberi GİB kontrolü: 2 güvenli değişiklik uygulandı, 1 değişiklik onay bekliyor',
            1, 1, 'Kurum rehberi GİB kontrolü: 2 güvenli değişiklik uygulandı, 1 değişiklik onay bekliyor', true]);
    App\Core\Cache::forget('kurum_rehberi');
    $kkSayfa = (new KkU($kkDb))->sayfaDenetle($kkKid, [['yeni' => ['telefon' => '0458 999 00 30']]]);
    $eq('kurum sayfası yeni numarayla üretiliyor (sağlık denetimi)', $kkSayfa, ['ok' => true, 'sorun' => '']);

    // 3) Geri alma: site ve görüntü eski hâline; ikinci geri alma reddedilir
    $g = $kkKontrol()->geriAl((int) $r['kosu_id']);
    $eq('geri alma: iki değişiklik geri alındı, site ve görüntü eski hâlinde, ikinci kez yapılmaz', [$g['geri'], $g['cakisma'], $kkSatir($kkKid), $kkGoruntuSatir(),
        $kkKontrol()->geriAl((int) $r['kosu_id'])['neden']],
        [2, [], ['Santral|0458 999 00 10|', 'Faks|0458 999 00 11|'], ['Santral|0458 999 00 10||', 'Faks|0458 999 00 11||'], 'Bu koşu zaten geri alındı']);

    // 4) Panelden değiştirilmiş satır korunur (yeni satır yine eklenir)
    $kkDb->update('kurum_numaralari', ['aciklama' => 'Panelden düzeltildi'], "kurum_id = :k AND birim = 'Santral'", ['k' => $kkKid]);
    $r = $kkKontrol()->calistir(['zorla' => true]);
    $kkA = json_decode((string) $kkDb->value('SELECT ayrinti FROM kurum_rehberi_kosu WHERE id = ?', [$r['kosu_id']]), true);
    $kkDeg = array_values(array_filter($kkA['farklar'], static fn ($f) => $f['tur'] === 'numara_degisti'))[0] ?? [];
    $eq('panel koruması: aynı birimde panelden düzeltilmiş satır değişmez, onaya düşer; yeni servis eklenir', [$r['durum'], $kkSatir($kkKid), $kkDeg['sinif'] ?? null,
        $kkDeg['neden'] ?? null], ['tamam', ['Santral|0458 999 00 10|Panelden düzeltildi', 'Faks|0458 999 00 11|', 'Mükellef Hizmetleri|0458 999 00 30|'], 'bekliyor',
        'Satır panelden değiştirilmiş (kaynak değerle aynı değil)']);
    $kkKontrol()->geriAl((int) $r['kosu_id']);
    $kkDb->update('kurum_numaralari', ['aciklama' => ''], "kurum_id = :k AND birim = 'Santral'", ['k' => $kkKid]);

    // 5) Sağlık denetimi başarısız → ROLLBACK (site ve görüntü değişmez), alarm
    $kkOnce = $kkGoruntuSatir();
    $r = $kkKontrol(static fn (int $kid, array $k): array => ['ok' => false, 'sorun' => 'sayfa üretilemedi (deneme)'])->calistir(['zorla' => true]);
    $n = $kkSonNot();
    $eq('sağlık denetimi başarısız: işlem geri alındı, site ve görüntü değişmedi, ALARM; otomatik adaylar onaya düştü', [$r['durum'], $kkSatir($kkKid), $kkGoruntuSatir() === $kkOnce,
        $n['onem'] ?? null, $n['baslik'] ?? null, (int) $kkDb->value('SELECT bekleyen FROM kurum_rehberi_kosu WHERE id = ?', [$r['kosu_id']])],
        ['uygulama_hatasi', ['Santral|0458 999 00 10|', 'Faks|0458 999 00 11|'], true, 'alarm',
            'Kurum rehberi GİB kontrolü: uygulama geri alındı, site değişmedi (3 değişiklik onay bekliyor)', 3]);

    // 6) Kuru deneme: yalnız bildirim
    $r = $kkKontrol()->calistir(['zorla' => true, 'kuru' => true]);
    $eq('kuru deneme: siteye ve görüntüye yazmaz; başlıkta uygulanabilir sayısı', [$r['durum'], $kkSatir($kkKid), $kkGoruntuSatir() === $kkOnce, $r['baslik']],
        ['kuru', ['Santral|0458 999 00 10|', 'Faks|0458 999 00 11|'], true,
            'Kurum rehberi GİB kontrolü (kuru deneme): 2 güvenli değişiklik uygulanabilir (uygulanmadı), 1 değişiklik onay bekliyor']);

    // 7) Tek il: her zaman kuru, aylık koşuyu etkilemez
    $r = $kkKontrol()->calistir(['il' => 'BAYBURT']);
    $eq('tek il (--il=BAYBURT): 4 istek, kuru, siteye yazmaz', [$r['durum'], $kkSayac, $kkSatir($kkKid), str_contains($r['baslik'], '(tek il) (kuru deneme)')],
        ['kuru', 4, ['Santral|0458 999 00 10|', 'Faks|0458 999 00 11|'], true]);

    // 8) Eşik: bir ilde birim kayboldu (GİB kesintisi) → hiçbir şey uygulanmaz
    unset($kkDunya['ANKARA']);
    $r = $kkKontrol()->calistir(['zorla' => true]);
    $n = $kkSonNot();
    $eq('eşik: Ankara\'da birim sayısı 1 → 0; hiçbir değişiklik uygulanmadı, ALARM', [$r['durum'], $kkSatir($kkKid), $n['onem'] ?? null,
        str_contains((string) $kkDb->value('SELECT mesaj FROM kurum_rehberi_kosu WHERE id = ?', [$r['kosu_id']]), 'Ankara: GİB birim sayısı 1 → 0'), $kkGoruntuSatir() === $kkOnce],
        ['esik_asildi', ['Santral|0458 999 00 10|', 'Faks|0458 999 00 11|'], 'alarm', true, true]);
    $kkDunya['ANKARA'] = $kkDunyaV1['ANKARA'];
    // Oran: 8 ilin santrali değişti (8 + Bayburt'un 3 farkı / 162 satır ≥ %3)
    foreach (array_slice(array_column($kkIller, 'il'), 0, 8) as $gi) {
        $kkDunya[$gi]['telefon'] = '+90 458 999 00 99';
    }
    $r = $kkKontrol()->calistir(['zorla' => true]);
    $eq('eşik: değişen satır oranı ≥ %3 → uygulanmaz', [$r['durum'], $kkSatir($kkKid)], ['esik_asildi', ['Santral|0458 999 00 10|', 'Faks|0458 999 00 11|']]);
    foreach (array_slice(array_column($kkIller, 'il'), 0, 8) as $gi) {
        $kkDunya[$gi]['telefon'] = $kkDunyaV1[$gi]['telefon'];
    }

    // 9) Tarama durması (429) → değişiklik yok, bildirim; kendiliğinden yeniden başlamaz; --devam kaldığı yerden sürer
    $kkHataAt = [50 => 429];
    $r = $kkKontrol()->calistir(['zorla' => true]);
    $n = $kkSonNot();
    $kkHataAt = [];
    $eq('durma: 50. istekte 429 → durdu, site değişmedi, uyarı notu', [$r['durum'], $kkSayac, $kkSatir($kkKid), $n['onem'] ?? null,
        str_starts_with((string) ($n['baslik'] ?? ''), 'Kurum rehberi GİB kontrolü: tarama durdu, değişiklik yapılmadı — HTTP 429')],
        ['durdu', 50, ['Santral|0458 999 00 10|', 'Faks|0458 999 00 11|'], 'uyari', true]);
    $r2 = $kkKontrol()->calistir();
    $eq('durdurulan koşu kendiliğinden yeniden başlamaz (GİB\'e istek yok)', [$r2['calisti'], $r2['neden'], $kkSayac], [false, 'durdu', 0]);
    $r3 = $kkKontrol()->calistir(['devam' => true]);
    $eq('--devam: aynı koşu kaldığı yerden sürer (yalnız kalan istekler), uygular', [$r3['durum'], $r3['kosu_id'] === $r['kosu_id'], $kkSayac, $kkSatir($kkKid)],
        ['tamam', true, 244 - 49, ['Santral|0458 999 00 20|', 'Faks|0458 999 00 11|', 'Mükellef Hizmetleri|0458 999 00 30|']]);

    // Panel sayfası
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $kkHtml = (string) App\Core\View::render('admin/kurumlar/gib-kontrol', ['kosular' => $kkDb->fetchAll('SELECT * FROM kurum_rehberi_kosu ORDER BY id DESC LIMIT 24'),
        'secili' => ['ayrinti' => json_decode((string) $kkDb->value('SELECT ayrinti FROM kurum_rehberi_kosu WHERE id = ?', [$r3['kosu_id']]), true)]
            + $kkDb->fetch('SELECT * FROM kurum_rehberi_kosu WHERE id = ?', [$r3['kosu_id']])]);
    $eq('panel: koşu listesi ve seçili koşunun farkları (uygulanan + onay bekleyen)', [str_contains($kkHtml, 'GİB rehberi kontrolü'), str_contains($kkHtml, 'Onay bekleyen (elle işlenir) (1)'),
        str_contains($kkHtml, 'numara değişti: Santral: 0458 999 00 10 → 0458 999 00 20'), str_contains($kkHtml, 'Tamamlandı')], [true, true, true, true]);
    $kkKontrol()->geriAl((int) $r3['kosu_id']);
} finally {
    if ($kkKid > 0) {
        $kkDb->delete('kurum_numaralari', 'kurum_id = ?', [$kkKid]);
        $kkDb->delete('kurumlar', 'id = ?', [$kkKid]);
        $kkDb->delete('kurum_slug_gecmisi', 'kurum_id = ?', [$kkKid]);
    }
    $kkDb->delete('kurum_rehberi_kaynak', '1 = 1');
    foreach ($kkSeedYedek as $row) {
        $kkDb->insert('kurum_rehberi_kaynak', $row);
    }
    $kkDb->delete('kurum_rehberi_kosu', '1 = 1');
    $kkDb->delete('guncelleme_not', 'kod = ?', [KkC::KOD]);
    App\Core\Settings::set('nobetci_eposta', $kkEpostaAyar);
    App\Core\Cache::clear();
    App\Core\Search::flush();
}
