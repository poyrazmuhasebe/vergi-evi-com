<?php
declare(strict_types=1);

/**
 * GİB il rehberi (İstanbul dışındaki 80 il; migration 0137):
 *  - İçerik: il dosyaları (kurum-numaralari/iller/*.php) dizinin sonunda, mevcut kurumların sırası değişmez; il başına kurum sayısı;
 *    kişisel veri yok; telefon biçimi; kaynak www.gib.gov.tr (≤300); ilçe boşsa adres "İl" ile biter, uydurma ilçe yok.
 *  - Sayfa kuralları: slug benzersiz (aynı adlı vergi daireleri il ekiyle), başlık ≤ 60, açıklama ≤ 155, ortak santral birimleri
 *    noindex + site haritası dışı (il sayfasında listelenir), vergi daireleri dizinlenir; süzgeçsiz dizin bu illeri göstermez.
 *  - Migration verisi = içerik dosyaları; 0137 silinen kurumları ve satırları geri ekler, ikinci koşu değişiklik yapmaz, aynı adla
 *    panelden eklenmiş başka türde kuruma dokunmaz ve not düşer (bir kez).
 * dev/test-araclar.php yükler; $eq kullanılabilir. Kanal örneği: MUHASEBE_TEST_KANAL=k5 TEST_DOSYA=_kurum_gib_iller
 */

use App\Controllers\KurumController as GiKC;
use App\Core\Database;
use App\Core\KurumRehberi as GiKR;

$giDb = Database::instance();
$giMig = require ROOT_PATH . '/database/migrations/0137_gib_il_rehberi_kurumlari.php';
$giVeri = ($giMig['veri'])();
$giBuild = GiKR::build();
$giIlDosyalari = glob(GiKR::dir() . '/iller/*.php') ?: [];
$giYeni = array_values(array_filter($giBuild['kurumlar'], static fn ($k) => !GiKR::dizindeMi($k)));
$giNum = [];
foreach ($giBuild['numaralar'] as $n) {
    $giNum[$n['kurum_id']][] = $n;
}

// ---------------------------------------------------------------- içerik
$giIlSay = [];
foreach ($giYeni as $k) {
    $giIlSay[$k['il']] = ($giIlSay[$k['il']] ?? 0) + 1;
}
$giEskiMax = max(array_map(static fn ($k) => $k['sort_order'], array_filter($giBuild['kurumlar'], [GiKR::class, 'dizindeMi'])));
$eq('il dosyaları: 80 il (İstanbul yok), 1.731 kurum (838 vergi dairesi ve defterdarlık, 893 defterdarlık birimi), mevcut kurumlardan sonra', [
    count($giIlDosyalari), count($giIlSay), isset($giIlSay['İstanbul']), count($giYeni),
    count(array_filter($giYeni, static fn ($k) => $k['tur'] === 'vergi_dairesi')), count(array_filter($giYeni, static fn ($k) => $k['tur'] === 'defterdarlik')),
    $giEskiMax, min(array_column($giYeni, 'sort_order')), array_sum(array_map(static fn ($k) => count($giNum[$k['id']] ?? []), $giYeni))],
    [80, 80, false, 1731, 838, 893, 2040, 2050, 3363]);
$eq('il başına yeni kurum sayısı (örnek iller; Ankara\'da Gelir İdaresi Başkanlığı mevcut kayıtla birleşir)', [$giIlSay['Ankara'], $giIlSay['İzmir'], $giIlSay['Eskişehir'], $giIlSay['Bayburt'], min($giIlSay) > 0],
    [98, 78, 48, 6, true]);
$giDefter = array_values(array_filter($giYeni, [GiKR::class, 'defterdarlikMi']));
$eq('her ilin defterdarlığı vergi dairesi türünde, numarası var (77 il; Ardahan, Van, Yozgat defterdarlığının GİB\'de telefonu yok)', [
    count($giDefter), array_values(array_unique(array_column($giDefter, 'tur')))], [77, ['vergi_dairesi']]);

$giSorun = [];
foreach ($giYeni as $k) {
    $url = GiKR::kaynakParcala($k['kaynak'])[0]['url'] ?? '';
    $nums = $giNum[$k['id']] ?? [];
    if ($k['kaynak_turu'] !== 'resmi' || !str_starts_with($url, 'https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=') || mb_strlen($k['kaynak']) > 300
        || !$nums || ($k['adres'] !== '' && !str_ends_with($k['adres'], $k['il'])) || ($k['kod'] !== '' && !preg_match('/^\d{6}$/', $k['kod']))
        || ($k['eposta'] !== '' && !filter_var($k['eposta'], FILTER_VALIDATE_EMAIL))) {
        $giSorun[] = $k['il'] . ' / ' . $k['ad'];
    }
}
$eq('kurum alanları: kaynak www.gib.gov.tr (≤300), en az bir numara, adres ille biter (ilçe adresteki semtten ya da boş), kod 6 hane, e-posta geçerli', $giSorun, []);
$giYeniNum = array_merge(...array_map(static fn ($k) => $giNum[$k['id']] ?? [], $giYeni));
$eq('numaralar: kişi unvanı, cep numarası, gizli satır yok; biçim 0XXX XXX XX XX; dahili yalnız rakam (virgüllü aralık); yarım "?" satırı yok', [
    array_values(array_map(static fn ($n) => $n['birim'] . ' ' . $n['telefon'], array_filter($giYeniNum, static fn ($n) =>
        preg_match('/\b(bey|hanım|bay|bayan)\b/iu', $n['birim']) === 1 || str_starts_with($n['telefon'], '05') || $n['gizli'] !== 0
        || preg_match('/^0\d{3} \d{3} \d{2} \d{2}$/', $n['telefon']) !== 1 || preg_match('/^(\d+(, \d+)*)?$/', $n['dahili']) !== 1
        || str_contains($n['birim'] . $n['telefon'], '?'))))], [[]]);
$eq('kişisel e-posta (ad.soyad@) yok; büyük harfli adres kalmadı (kısaltmalar dışında)', [
    array_values(array_filter(array_column($giYeni, 'eposta'), static fn ($e) => preg_match('/^[a-z]{3,}\.[a-z]{3,}@/', $e) === 1
        && !preg_match('/dft|vb\b|vd|vergi|defter|mud|md|sayman|meis|denko|hukuk|hiz|strateji|egitim|bilgi|ozel|kalem|personel|takdir|muh/', $e))),
    array_values(array_filter(array_column($giYeni, 'adres'), static fn ($a) => preg_match('/\b(?!OSB|TOKİ|MSB|PTT|SGK|TSK|DSİ|TCDD|İETT|AA)\p{Lu}{4,}\b/u', $a) === 1))],
    [[], []]);

// ---------------------------------------------------------------- birleştirme (Ankara: Gelir İdaresi Başkanlığı)
$giGib = array_values(array_filter($giBuild['kurumlar'], static fn ($k) => $k['ad'] === 'Gelir İdaresi Başkanlığı'));
$eq('Gelir İdaresi Başkanlığı tek kayıt (Ankara, bakanlık, sırası değişmedi); GİB\'deki Santral/Faks aynı, 3 Engellilik İndirimi hattı eklendi', [
    count($giGib), $giGib[0]['il'] ?? null, $giGib[0]['tur'] ?? null, ($giGib[0]['sort_order'] ?? 0) <= 2040,
    array_map(static fn ($n) => $n['birim'] . '|' . $n['telefon'], $giNum[$giGib[0]['id'] ?? 0] ?? [])],
    [1, 'Ankara', 'bakanlik', true, ['Santral|0312 415 30 00', 'Faks|0312 415 28 21', 'Engellilik İndirimi|0312 415 32 94', 'Engellilik İndirimi|0312 415 32 95',
        'Engellilik İndirimi|0312 415 32 97']]);

// ---------------------------------------------------------------- sayfa kuralları (publicData)
App\Core\Cache::forget('kurum_rehberi');
$giAll = GiKR::publicData();
$giSlug = array_column($giAll, 'slug');
$giUzun = [];
foreach ($giAll as $k) {
    if (mb_strlen(GiKC::sayfaBasligi($k)) > 60 || mb_strlen(GiKC::aciklamaUret($k)) > 155) {
        $giUzun[] = $k['slug'];
    }
}
$giBul = static function (string $ad, string $il) use ($giAll): ?array {
    foreach ($giAll as $k) {
        if ($k['ad'] === $ad && $k['il'] === $il) {
            return $k;
        }
    }
    return null;
};
$giKaleD = $giBul('Kale Vergi Dairesi', 'Denizli');
$giKaleS = $giBul('Kale Vergi Dairesi', 'Sivas');
$eq('slug benzersiz; aynı adlı vergi daireleri il ekiyle; başlığa il eklenir; başlık ≤ 60, açıklama ≤ 155', [
    count($giSlug) === count(array_unique($giSlug)), $giKaleD['slug'] ?? null, $giKaleS['slug'] ?? null, GiKC::sayfaBasligi($giKaleS ?? []),
    $giBul('Jandarma Saymanlık Müdürlüğü', 'İstanbul')['slug'] ?? null, $giUzun],
    [true, 'kale-vergi-dairesi-denizli', 'kale-vergi-dairesi-sivas', 'Kale Vergi Dairesi (Sivas) Telefon Numaraları', 'jandarma-saymanlik-mudurlugu', []]);
$eq('başlık kısaltma kuralı: önce "Telefonları", sonra "Defterdarlığı" ve unvan kısaltmaları; bağlaçla ya da açık parantezle bitmez', [
    GiKC::sayfaBasligi(['ad' => 'Ankara Defterdarlığı Tahsilat Takip Koordinasyon ve Değerlendirme Müdürlüğü', 'il' => 'Ankara']),
    GiKC::sayfaBasligi(['ad' => 'Kahramanmaraş Defterdarlığı Hukuk İşleri Müdürlüğü', 'il' => 'Kahramanmaraş']),
    GiKC::sayfaBasligi(['ad' => 'Milli Savunma Bakanlığı Tedarik Bölge Başkanlığı Saymanlık Müdürlüğü (Ankara)', 'il' => 'Ankara']),
    GiKC::sayfaBasligi(['ad' => str_repeat('Uzun Ad ', 6) . 've (Parantez İçi Açıklama)', 'il' => ''])],
    ["Ankara Tahsilat Takip Koord. ve Değerlendirme Telefonları", 'Kahramanmaraş Hukuk İşleri Müdürlüğü Telefonları',
        'MSB Tedarik Bölge Başkanlığı Saymanlığı (Ankara) Telefonları', 'Uzun Ad Uzun Ad Uzun Ad Uzun Ad Uzun Ad Uzun Ad Telefonları']);

$giOrtak = array_values(array_filter($giAll, static fn ($k) => !empty($k['ortak_santral'])));
$giHarita = App\Controllers\SeoController::sitemapXml();
$giOrtakHaritada = array_values(array_filter($giOrtak, static fn ($k) => str_contains($giHarita, '/kurum-numaralari/' . $k['slug'] . '</loc>')));
$giVdHaritada = array_filter($giAll, static fn ($k) => $k['tur'] === 'vergi_dairesi' && !GiKR::dizindeMi($k) && !GiKR::inceMi($k)
    && !str_contains($giHarita, '/kurum-numaralari/' . $k['slug'] . '</loc>'));
$eq('ortak santral: yalnız defterdarlık birimi, her satırı ilin defterdarlık numarası (dahilisiz); noindex, site haritası dışı; vergi daireleri haritada', [
    count($giOrtak) > 150, array_values(array_unique(array_column($giOrtak, 'tur'))), $giOrtakHaritada, count($giVdHaritada),
    GiKR::inceMi($giOrtak[0] ?? []), substr_count($giHarita, '/kurum-numaralari/il/')],
    [true, ['defterdarlik'], [], 0, true, 81]);
$giEgitim = $giBul('Adana Defterdarlığı Eğitim Müdürlüğü', 'Adana');
$eq('ortak santral örneği: satırlar "Defterdarlık santrali/faksı", sayfada açıklama, il sayfasında listelenir', [
    !empty($giEgitim['ortak_santral']), array_values(array_unique(array_column($giEgitim['numaralar'] ?? [], 'birim')))],
    [true, ['Defterdarlık santrali', 'Defterdarlık faksı']]);

// Sayfalar (ön yüz)
$giSayfa = static function (string $uri, array $get = []) {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = $uri;
    $keep = $_GET;
    $_GET = $get;
    ob_start();
    try {
        $c = new GiKC();
        $p = explode('/', trim($uri, '/'));
        if (($p[1] ?? '') === 'il') {
            $c->il(new App\Core\Request(), $p[2]);
        } elseif (isset($p[1])) {
            $c->goster(new App\Core\Request(), $p[1]);
        } else {
            $c->index(new App\Core\Request());
        }
    } finally {
        $h = (string) ob_get_clean();
        $_GET = $keep;
    }
    return $h;
};
$h = $giSayfa('/kurum-numaralari/' . $giEgitim['slug']);
$giVdK = $giBul('Alaaddin Vergi Dairesi', 'Konya');
$h2 = $giSayfa('/kurum-numaralari/' . $giVdK['slug']);
$h3 = $giSayfa('/kurum-numaralari/il/adana');
$h4 = $giSayfa('/kurum-numaralari');
$eq('sayfalar: ortak santral birimi noindex ve açıklamalı; vergi dairesi dizinlenir; il sayfası birimi listeler; süzgeçsiz dizin yalnız İstanbul ve ülke geneli', [
    str_contains($h, 'content="noindex,follow"'), str_contains($h, 'Defterdarlığı\'nın ortak santrali yazılı'),
    str_contains($h2, 'noindex'), str_contains($h2, '<title>Alaaddin Vergi Dairesi Telefon Numaraları'),
    str_contains($h3, 'id="kurum-' . $giEgitim['id'] . '"'), str_contains($h4, 'id="kurum-' . $giVdK['id'] . '"'), str_contains($h4, 'class="kr-il-not"'),
    str_contains($h4, 'href="' . e(path('/kurum-numaralari/il/konya')) . '"')],
    [true, true, false, true, true, false, true, true]);
$h5 = $giSayfa('/kurum-numaralari', ['q' => 'alaaddin vergi dairesi']);
$h6 = $giSayfa('/kurum-numaralari', ['il' => 'konya']);
$eq('arama ve il süzgeci il rehberini kapsar; il süzgecinde ilçe seçenekleri o ilin', [
    str_contains($h5, 'id="kurum-' . $giVdK['id'] . '"'), str_contains($h6, 'id="kurum-' . $giVdK['id'] . '"'),
    str_contains($h6, '>Selçuklu</option>'), str_contains($h6, '>Kadıköy</option>')], [true, true, true, false]);

// ---------------------------------------------------------------- migration 0137
$giDonmus = [];
foreach ($giVeri['kurumlar'] as [$ad, $tur, $il, $ilce, $kod, $adres, $eposta, $kaynak, $sira, $nums]) {
    $giDonmus[] = [$ad, $tur, $il, $ilce, $kod, $adres, $eposta, $kaynak, $sira, $nums];
}
$giIcerik = array_map(static fn ($k) => [$k['ad'], $k['tur'], $k['il'], $k['ilce'], $k['kod'], $k['adres'], $k['eposta'], $k['kaynak'], $k['sort_order'],
    array_map(static fn ($n) => [$n['birim'], $n['telefon'], $n['dahili'], $n['aciklama']], $giNum[$k['id']] ?? [])], $giYeni);
$eq('0137 verisi içerik dosyalarıyla aynı (1.731 kurum alan alan, Gelir İdaresi Başkanlığı\'na 3 satır)', [$giDonmus === $giIcerik, count($giVeri['ekle']),
    $giVeri['ekle'][0][0] ?? null, count($giVeri['ekle'][0][2] ?? [])], [true, 1, 'Gelir İdaresi Başkanlığı', 3]);

$giOrnek = ['Adana Defterdarlığı', 'Kale Vergi Dairesi', 'Adana Defterdarlığı Eğitim Müdürlüğü', 'Jandarma Saymanlık Müdürlüğü (Ankara)'];
$giNotSay = static fn (): int => (int) $giDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0137:%'");
$giGibId = (int) $giDb->value("SELECT id FROM kurumlar WHERE ad = 'Gelir İdaresi Başkanlığı' AND il = 'Ankara'");
$giDurum = static function () use ($giDb, $giGibId): array {
    $out = ['kurum' => []];
    foreach ($giDb->fetchAll("SELECT id, ad, tur, il, ilce, kod, adres, eposta, kaynak, kaynak_turu, is_active, sort_order FROM kurumlar
        WHERE ad IN ('Adana Defterdarlığı', 'Kale Vergi Dairesi', 'Adana Defterdarlığı Eğitim Müdürlüğü', 'Jandarma Saymanlık Müdürlüğü (Ankara)') ORDER BY ad, il") as $k) {
        $n = $giDb->fetchAll('SELECT birim, telefon, dahili, aciklama, kaynak_turu, gizli FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$k['id']]);
        unset($k['id']);
        $out['kurum'][] = [$k, array_map(static fn ($r) => implode('|', $r), $n)];
    }
    $out['gib'] = array_map(static fn ($r) => implode('|', $r),
        $giDb->fetchAll('SELECT birim, telefon, dahili, aciklama, kaynak_turu FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$giGibId]));
    $out['kurumSay'] = (int) $giDb->value('SELECT COUNT(*) FROM kurumlar');
    $out['numaraSay'] = (int) $giDb->value('SELECT COUNT(*) FROM kurum_numaralari');
    return $out;
};
$giEskiyeDon = static function () use ($giDb, $giOrnek, $giGibId): void {
    foreach ($giOrnek as $ad) {
        foreach ($giDb->fetchAll('SELECT id FROM kurumlar WHERE ad = ? AND il <> ?', [$ad, 'İstanbul']) as $r) {
            $giDb->query('DELETE FROM kurum_numaralari WHERE kurum_id = ?', [$r['id']]);
            $giDb->query('DELETE FROM kurumlar WHERE id = ?', [$r['id']]);
        }
    }
    $giDb->query("DELETE FROM kurum_numaralari WHERE kurum_id = ? AND birim = 'Engellilik İndirimi'", [$giGibId]);
};
$giOnce = $giDurum();
$giNot0 = $giNotSay();
try {
    $giEskiyeDon();
    $giOnceSay = $giDurum();
    $eq('0137 öncesi: örnek kurumlar ve Engellilik İndirimi satırları yok', [count($giOnceSay['kurum']), count($giOnceSay['gib'])], [0, 2]);
    ($giMig['up'])($giDb);
    $giSonra = $giDurum();
    $eq('0137: eksik kurumlar (sıra numarasıyla) ve satırlar eklenir, yeni kurulumla aynı; not düşmez', [$giSonra, $giNotSay()], [$giOnce, $giNot0]);
    ($giMig['up'])($giDb);
    $eq('0137 idempotent: ikinci koşu değişiklik yapmaz', [$giDurum(), $giNotSay()], [$giOnce, $giNot0]);

    // Panel: Kale VD (Sivas) silinmiş, aynı adla başka türde kurum eklenmiş; Gelir İdaresi Başkanlığı'nın birimi panelden yeniden adlandırılmış
    $giEskiyeDon();
    $giPanel = (int) $giDb->insert('kurumlar', ['ad' => 'Kale Vergi Dairesi', 'tur' => 'diger', 'il' => 'Sivas', 'is_active' => 1, 'sort_order' => 9999]);
    $giDb->insert('kurum_numaralari', ['kurum_id' => $giGibId, 'birim' => 'Engellilik (panel)', 'telefon' => '0312 415 32 94', 'dahili' => '', 'aciklama' => '',
        'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => 25, 'updated_at' => Database::now()]);
    ($giMig['up'])($giDb);
    $eq('0137: aynı adla panelden eklenmiş başka türde kurum korunur (numara eklenmez), bir not; diğer kurumlar yine eklenir', [
        $giDb->value('SELECT tur FROM kurumlar WHERE id = ?', [$giPanel]), (int) $giDb->value('SELECT COUNT(*) FROM kurum_numaralari WHERE kurum_id = ?', [$giPanel]),
        (int) $giDb->value("SELECT COUNT(*) FROM kurumlar WHERE ad = 'Kale Vergi Dairesi' AND il = 'Denizli'"),
        (int) $giDb->value("SELECT COUNT(*) FROM kurum_numaralari WHERE kurum_id = ? AND birim = 'Engellilik İndirimi'", [$giGibId]), $giNotSay() - $giNot0],
        ['diger', 0, 1, 3, 1]);
    ($giMig['up'])($giDb);
    $eq('0137: aynı not ikinci kez düşmez', $giNotSay() - $giNot0, 1);

    // Dizin SEO kaydı: önceki varsayılan (İstanbul kapsamlı) yenisiyle değişir; panel metnine dokunulmaz, not düşer
    $giSeo = static fn (): array => $giDb->fetch("SELECT title, description FROM seo_meta WHERE route_key = 'page:kurum-numaralari'") ?: [];
    $giSeo0 = $giSeo();
    $giDb->query("UPDATE seo_meta SET title = ?, description = ? WHERE route_key = 'page:kurum-numaralari'", ['İstanbul Vergi Dairesi ve SGK Telefonları, Dahili Numaralar',
        'İstanbul vergi daireleri ve SGK merkezlerinin santral ve servis dahili numaraları; VİMER 189 ve ALO 170. Kurum, ilçe ya da servise göre arayın.']);
    ($giMig['up'])($giDb);
    $giSeo1 = $giSeo();
    $giDb->query("UPDATE seo_meta SET title = 'Panel başlığı' WHERE route_key = 'page:kurum-numaralari'");
    ($giMig['up'])($giDb);
    $eq('0137 SEO: önceki varsayılan güncellenir (≤ 60 / ≤ 155, seo.php ile aynı); panel başlığı korunur, not düşer', [
        $giSeo1, $giSeo0 === $giSeo1, mb_strlen($giSeo1['title'] ?? '') <= 60, mb_strlen($giSeo1['description'] ?? '') <= 155, $giSeo()['title'] ?? null, $giNotSay() - $giNot0],
        [array_combine(['title', 'description'], (require ROOT_PATH . '/database/content/seo.php')['page:kurum-numaralari']), true, true, true, 'Panel başlığı', 2]);
    $giDb->query("UPDATE seo_meta SET title = ? WHERE route_key = 'page:kurum-numaralari'", [$giSeo0['title'] ?? '']);
} finally {
    $giDb->query("DELETE FROM kurumlar WHERE ad = 'Kale Vergi Dairesi' AND tur = 'diger'");
    $giDb->query("DELETE FROM kurum_numaralari WHERE kurum_id = ? AND birim = 'Engellilik (panel)'", [$giGibId]);
    $giEskiyeDon();
    ($giMig['up'])($giDb);
    $giDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0137:%'");
    App\Core\Cache::forget('kurum_rehberi');
}
$eq('0137 testi sonrası veritabanı ilk hâlinde', $giDurum(), $giOnce);
