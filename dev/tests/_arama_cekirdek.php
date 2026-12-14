<?php
declare(strict_types=1);

/**
 * Site araması çekirdeği: Search::ara sözleşmesi, gruplama ve sınırlar, kod/kanun atfı türü,
 * kişisel veri yönlendirme + günlüğe yazılmama, anonim arama günlüğü, gizli/taslak veri sızmaması, parçalı dizin ve
 * geçersizleşme, XSS (vurgu, URL), uzun sorgu. dev/test-araclar.php yükler ($eq). Test veritabanında koşar (yazar).
 */

use App\Core\Arama\Dizin;
use App\Core\Arama\Gunluk;
use App\Core\Arama\Kaynak;
use App\Core\Arama\Metin;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Request;
use App\Core\Search;
use App\Core\TextMatch;
use App\Core\Yetki;
use App\Controllers\ToolController;

$ac = Database::instance();
$acSimdi = Database::now();
Dizin::sil();
Search::flush();
$acP = Dizin::parcalar();

// --- Keşif: kendi sağlayıcılar + kaynak sağlayıcıları otomatik; grup kodları sözleşmede
$eq('arama çekirdek: temel kaynaklar keşfedildi', array_values(array_intersect(['arac', 'kategori', 'sayfa', 'takvim'], array_keys($acP))),
    ['arac', 'kategori', 'sayfa', 'takvim']);
$eq('arama çekirdek: tüm parçaların grubu sözleşmede', array_values(array_filter($acP, static fn ($p) => !in_array($p['grup'], Dizin::GRUPLAR, true))), []);
$eq('arama çekirdek: manifest + parça dosyaları', [is_file(Cache::klasor() . '/arama_dizin.cache.php'), count(glob(Dizin::klasor() . '/*.{php,ser}', GLOB_BRACE) ?: []) === count($acP)],
    [true, true]);

// --- Sözleşme biçimi
$acR = Search::ara('sgk taksit', 'oneri');
$eq('arama çekirdek: sonuç anahtarları', array_keys($acR), ['q', 'tur', 'en_iyi', 'gruplar', 'oneri', 'yonlendir']);
$eq('arama çekirdek: Oge anahtarları', array_keys($acR['en_iyi'] ?? []), ['baslik', 'url', 'ozet', 'ust', 'grup', 'kaynak', 'vurgu']);
$eq('arama çekirdek: en iyi araç', [$acR['tur'], $acR['en_iyi']['url'] ?? null, $acR['en_iyi']['grup'] ?? null],
    ['metin', path('/araclar/sgk-borcu-taksitlendirme-hesaplama'), 'araclar']);
$acGrupAnahtar = true;
$acUrlOk = true;
foreach (['kdv', 'muhtasar son gün', '600', 'vergi dairesi', 'kıdem tazminatı'] as $acQ) {
    foreach (['oneri' => 3, 'sayfa' => 5] as $acY => $acSinir) {
        $acS = Search::ara($acQ, $acY);
        foreach ($acS['gruplar'] as $g) {
            $acGrupAnahtar = $acGrupAnahtar && array_keys($g) === ['kod', 'ad', 'ogeler', 'toplam', 'kart'] && isset(Search::GRUP_ADLARI[$g['kod']])
                && count($g['ogeler']) <= $acSinir && $g['toplam'] >= count($g['ogeler']);
            foreach ($g['ogeler'] as $o) {
                $acUrlOk = $acUrlOk && str_starts_with($o['url'], path('/')) && !str_starts_with($o['url'], '//') && $o['grup'] === $g['kod']
                    && ($acS['en_iyi'] === null || $o['url'] !== $acS['en_iyi']['url']);
            }
        }
    }
}
$eq('arama çekirdek: grup biçimi, grup başına sınır (öneri 3, sayfa 5), toplam', $acGrupAnahtar, true);
// Grup sekmesi: bir grubun tüm öğeleri sayfalı (ara(q, 'sayfa', grup: …, offset, limit))
$acG1 = Search::ara('kdv son gün', 'sayfa', false, 'takvim', 0, 100)['gruplar'];
$acG2 = Search::ara('kdv son gün', 'sayfa', false, 'takvim', 5, 5)['gruplar'][0]['ogeler'] ?? [];
$eq('arama çekirdek: grup kipi tüm öğeler + sayfalama', [count($acG1), ($acG1[0]['toplam'] ?? 0) > 5, count($acG1[0]['ogeler'] ?? []) === ($acG1[0]['toplam'] ?? -1),
    array_column($acG2, 'url') === array_column(array_slice($acG1[0]['ogeler'] ?? [], 5, 5), 'url'), count($acG2)], [1, true, true, true, 5]);
$eq('arama çekirdek: geçersiz grup kodu normal sonuç', count(Search::ara('kdv', 'sayfa', false, 'yok')['gruplar']) > 1, true);
// Eş anlamlı kayması yok: "gün" kök üzerinden "gündelik" (harcırah) grubunu tetiklemez; çekimli biçim tetikler ("kıdemi")
$eq('arama çekirdek: "kdv son gün" vurgusunda harcırah eş anlamlıları yok', array_values(array_intersect(Search::ara('kdv son gün')['en_iyi']['vurgu'] ?? [],
    ['harcirah', 'yolluk', 'gundelik'])), []);
$eq('arama çekirdek: çekimli biçim eş anlamlı ("kıdemi" → kıdem tazminatı)', in_array('kidem tazminati', Search::parse('kıdemi')[0]['alts'] ? array_map(static fn ($a) => implode(' ', $a[0]), Search::parse('kıdemi')[0]['alts']) : [], true), true);
// Yazım hatası tüm kaynaklarda tek düzeltmeyle: "kidm" → kıdem (SSS'de "kim" değil)
$acKidm = Search::ara('kidm', 'sayfa');
$acKidmYanlis = [];
foreach ($acKidm['gruplar'] as $g) {
    foreach ($g['kod'] === 'sorular' || $g['kod'] === 'araclar' ? $g['ogeler'] : [] as $o) {
        if (!str_contains(TextMatch::fold($o['baslik'] . ' ' . $o['ozet'] . ' ' . $o['ust']), 'kidem')) {
            $acKidmYanlis[] = $o['baslik'];
        }
    }
}
$eq('arama çekirdek: "kidm" araç ve soru sonuçları kıdem (yazım hatası tutarlı, "kim" değil)', [$acKidm['oneri'], array_slice($acKidmYanlis, 0, 3)], ['kıdem', []]);
$eq('arama çekirdek: URL path() ile, kök göreli; en iyi eşleşme grupta tekrar etmez', $acUrlOk, true);
$acO = Search::ara('kdv', 'oneri');
$acS = Search::ara('kdv', 'sayfa');
$eq('arama çekirdek: öneri ve sayfa aynı sıralama', [$acO['en_iyi']['url'] ?? null, array_column($acO['gruplar'], 'kod'),
    array_column(array_slice($acO['gruplar'][0]['ogeler'] ?? [], 0, 3), 'url')],
    [$acS['en_iyi']['url'] ?? null, array_column($acS['gruplar'], 'kod'), array_column(array_slice($acS['gruplar'][0]['ogeler'] ?? [], 0, 3), 'url')]);
$eq('arama çekirdek: "kdv" araç önceliği', [$acO['en_iyi']['url'] ?? null, $acO['gruplar'][0]['kod'] ?? null], [path('/araclar/kdv-hesaplama'), 'araclar']);
$eq('arama çekirdek: boş / tek harf', [Search::ara('')['gruplar'], Search::ara('x')['en_iyi'], Search::ara('   ')['q']], [[], null, '']);

// --- Kod türü ve kanun atfı
$eq('arama çekirdek: Metin::kod kanun atfı', array_map([Metin::class, 'kod'], ['VUK md. 232', "213 sayılı VUK'nun 232. maddesi", 'Vergi Usul Kanunu 232. madde',
    "4857 sayılı İş Kanunu'nun 17. maddesi", '4857 17. madde', 'GVK m.40', '034254', 'ALO 189']),
    ['vuk 232', 'vuk 232', 'vuk 232', '4857 17', '4857 17', 'gvk 40', '034254', 'alo 189']);
$eq('arama çekirdek: metinden atıflar', Metin::kanunAtiflari("333 Sıra No'lu VUK Genel Tebliği; 6183 sayılı Kanun'un 51. maddesi ve KDVK md. 9"),
    ['6183 51', 'kdvk 9', 'vuk 333']);
$acK = Search::ara('vuk 232');
$eq('arama çekirdek: "vuk 232" kod türü, fatura düzenleme sınırı', [$acK['tur'], parse_url($acK['en_iyi']['url'] ?? '', PHP_URL_PATH)],
    ['kod', path('/oranlar/fatura-duzenleme-siniri')]);
$eq('arama çekirdek: atfın madde numarası ayrı kod sayılmaz (232 hesap kodu değil)', array_filter(Search::ara('vuk 232', 'sayfa')['gruplar'],
    static fn ($g) => (bool) array_filter($g['ogeler'], static fn ($o) => str_contains($o['url'], '#hp-232'))), []);
if (isset($acP['tablo_hesap_plani'])) {
    $acK = Search::ara('600');
    $eq('arama çekirdek: "600" tam kod en iyi (hesap planı)', [$acK['tur'], str_ends_with($acK['en_iyi']['url'] ?? '', '#hp-600')], ['kod', true]);
    $acK = Search::ara('100 kasa');
    $eq('arama çekirdek: "100 kasa" kod + metin', str_ends_with($acK['en_iyi']['url'] ?? '', '#hp-100'), true);
}
if (isset($acP['vergi_dairesi'])) {
    $acK = Search::ara('001201');
    $eq('arama çekirdek: 6 haneli VD kodu', [$acK['tur'], $acK['en_iyi']['kaynak'] ?? null], ['kod', 'vergi_dairesi']);
    $acK = Search::ara('kadıköy vergi dairesi', 'oneri');
    $acKart = null;
    $acVdSatir = 0;
    foreach ($acK['gruplar'] as $g) {
        if ($g['kod'] === 'kayitlar') {
            $acKart = $g['kart'];
            $acVdSatir = count(array_filter($g['ogeler'], static fn ($o) => $o['kaynak'] === 'vergi_dairesi'));
        }
    }
    $eq('arama çekirdek: kart kaynağı en çok 2 satır + kart', [$acVdSatir <= 2, is_array($acKart), str_contains((string) ($acKart['url'] ?? ''), '?q=')], [true, true, true]);
}

// --- Niyet: takvim / kurum / soru
$acT = Search::ara('muhtasar son gün');
$eq('arama çekirdek: takvim niyeti', [$acT['tur'], $acT['en_iyi']['grup'] ?? null, $acT['gruplar'][0]['kod'] ?? null, ($acT['en_iyi']['tarih'] ?? '') >= date('Y-m-d')],
    ['takvim', 'takvim', 'takvim', true]);
$acT = Search::ara('kurumlar vergisi beyannamesi ne zaman verilir');
$eq('arama çekirdek: soru + takvim niyeti takvime gider', $acT['en_iyi']['grup'] ?? null, 'takvim');
$acKn = Search::ara('ankara bilinmeyen kurum telefon');
$acKurumKart = array_values(array_filter($acKn['gruplar'], static fn ($g) => $g['kod'] === 'kayitlar'))[0]['kart'] ?? null;
$eq('arama çekirdek: kurum niyeti eşleşme yoksa da rehber kartı', str_starts_with((string) ($acKurumKart['url'] ?? ''), path('/kurum-numaralari?q=')), true);
// Geçmiş olay geri planda: aynı başlıklı geçmiş ve gelecek olay
$acGecmisId = $ac->insert('takvim', ['tarih' => date('Y-m-d', strtotime('-20 days')), 'baslik' => 'Zqtakvimolay beyannamesi', 'aciklama' => 'geçmiş', 'tur' => 'diger',
    'is_active' => 1, 'created_at' => $acSimdi, 'updated_at' => $acSimdi]);
$acGelecekId = $ac->insert('takvim', ['tarih' => date('Y-m-d', strtotime('+200 days')), 'baslik' => 'Zqtakvimolay beyannamesi', 'aciklama' => 'gelecek',
    'tur' => 'diger', 'is_active' => 1, 'created_at' => $acSimdi, 'updated_at' => date('Y-m-d H:i:s', time() + 5)]);
App\Core\Takvim::flush();
Cache::clear();
Dizin::sifirla();
Search::flush();
$acZq = Search::ara('zqtakvimolay');
$acZqUrl = [];
foreach ($acZq['gruplar'] as $g) {
    foreach ($g['ogeler'] ?? [] as $o) {
        $acZqUrl[] = (string) ($o['url'] ?? '');
    }
}
$eq('arama çekirdek: geçmiş takvim olayı sonuçlarda yok, gelecek olay en iyi sonuç', [
    $acZq['en_iyi']['url'] ?? null, in_array(path('/beyanname-takvimi#t-' . $acGecmisId), $acZqUrl, true),
], [path('/beyanname-takvimi#t-' . $acGelecekId), false]);

// --- Kişisel veri: aranmaz, yönlendirilir, günlüğe yazılmaz, değer URL'ye konmaz
$ac->delete('arama_kayitlari', '1 = 1');
foreach (['10000000146' => 'tckn', '123 456 789 0' => 'vkn', 'TR33 0006 1005 1978 6457 8413 26' => 'iban', 'tckn 10000000146 sorgula' => 'tckn'] as $acQ => $acTur) {
    $acQ = (string) $acQ;
    $acKs = Search::ara($acQ, 'sayfa', true);
    $eq('arama çekirdek: kişisel (' . $acTur . ') yönlendirme', [$acKs['tur'], $acKs['gruplar'], $acKs['en_iyi'], $acKs['yonlendir']['url'] ?? null,
        str_contains(json_encode($acKs['yonlendir']) ?: '', (string) preg_replace('/\D/', '', $acQ))],
        ['kisisel', [], null, path('/araclar/' . ['tckn' => 'tckn-dogrulama', 'vkn' => 'vkn-dogrulama', 'iban' => 'iban-dogrulama'][$acTur]), false]);
}
foreach (['ali.veli@example.com', '0532 123 45 67', '+90 212 453 00 00', '1234567 abone'] as $acQ) {
    Search::ara($acQ, 'sayfa', true);
}
Search::ara('qqxzzv sonuçsuz', 'oneri', true);
$eq('arama çekirdek: kişisel/e-posta/telefon sorguları günlükte yok', (int) $ac->value('SELECT COUNT(*) FROM arama_kayitlari WHERE sorgu <> ?', ['qqxzzv sonuçsuz']), 0);
$eq('arama çekirdek: Gunluk::hassas', array_map([Gunluk::class, 'hassas'], ['10000000146', 'a@b.co', '05321234567', '(0212) 453 00 00', 'kdv 2026', 'vuk 232', '001201']),
    [true, true, true, true, false, false, false]);
// Biçim tanıma: uçtan uca kayıt — ayrık yıl + tutar kaydedilir; Search::kisiselTur'a takılmayan öbekli kart,
// gizlenmiş e-posta, etiketli numara ve yazıyla IP kaydedilmez (Gunluk::hassas = KisiselBicim::tur). Numaralar uydurmadır (test kartı).
foreach (['asgari ücret 2026 22.104', 'kdv 1.000.000', '4111 1111 1111 1111', 'ahmet (at) firma (dot) com', 'tc 123|456|789|01', '192nokta168nokta1nokta10'] as $acQ) {
    Search::ara($acQ, 'sayfa', true);
}
$eq('arama çekirdek: n3 — yıl + tutar kaydedilir, kart/e-posta/etiketli numara/IP kaydedilmez',
    array_column($ac->fetchAll('SELECT sorgu FROM arama_kayitlari WHERE sorgu <> ? ORDER BY sorgu', ['qqxzzv sonuçsuz']), 'sorgu'),
    ['asgari ücret 2026 22.104', 'kdv 1.000.000']);
$ac->delete('arama_kayitlari', 'sorgu <> ?', ['qqxzzv sonuçsuz']);
// Gerçek kaydet yolu: görünmez karakterli, düzen dışı ve yıl öbeğiyle başlayan sağlamalı TCKN, önekli telefon,
// gizlenmiş e-posta ve TR'siz IBAN gövdesi kaydedilmez; yıl + tutar kaydedilir. Numaralar uydurmadır (sağlaması üretildi).
foreach (["12345\u{200B}678950", "98765\u{00AD}43217", '12 345 678 950', '1 2 3 4 5 6 7 8 9 5 0', '1985 000 0160', '2026 111 111 6', '0532 12 34 567',
    'ahmet.yilmaz gmail.com', 'ahmet(a)gmail.com', '0006 1005 1978 6457 8413 26', 'vergi 2026 158 000', 'kira 2026 1.200.000'] as $acQ) {
    Search::ara($acQ, 'sayfa', true);
}
$eq('arama çekirdek: görünmez karakter / düzen dışı / yıllı kimlik, telefon, gizlenmiş e-posta, IBAN gövdesi kaydedilmez',
    array_column($ac->fetchAll('SELECT sorgu FROM arama_kayitlari WHERE sorgu <> ? ORDER BY sorgu', ['qqxzzv sonuçsuz']), 'sorgu'),
    ['kira 2026 1.200.000', 'vergi 2026 158 000']);
$ac->delete('arama_kayitlari', 'sorgu <> ?', ['qqxzzv sonuçsuz']);

// --- Arama günlüğü: sayfa her sorguyu, öneri yalnız sonuçsuz; aynı gün + sorgu sayaç
Search::ara('KDV  Hesaplama', 'sayfa', true);
Search::ara('kdv hesaplama', 'sayfa', true);
Search::ara('kdv hesaplama', 'oneri', true);
$eq('arama çekirdek: günlük (normalleştirilmiş, sayaç, yüzey)', $ac->fetchAll('SELECT gun, yuzey, sorgu, sonuc > 0 AS dolu, sayac FROM arama_kayitlari ORDER BY sorgu'),
    [['gun' => date('Y-m-d'), 'yuzey' => 'sayfa', 'sorgu' => 'kdv hesaplama', 'dolu' => 1, 'sayac' => 2],
        ['gun' => date('Y-m-d'), 'yuzey' => 'oneri', 'sorgu' => 'qqxzzv sonuçsuz', 'dolu' => 0, 'sayac' => 1]]);
$eq('arama çekirdek: günlük sütunları (IP/oturum yok)', array_keys($ac->fetch('SELECT * FROM arama_kayitlari LIMIT 1') ?? []),
    ['id', 'gun', 'yuzey', 'sorgu', 'sonuc', 'sayac']);
$ac->insert('arama_kayitlari', ['gun' => date('Y-m-d', strtotime('-91 days')), 'yuzey' => 'sayfa', 'sorgu' => 'eski sorgu', 'sonuc' => 1, 'sayac' => 1]);
$ac->insert('arama_kayitlari', ['gun' => date('Y-m-d', strtotime('-89 days')), 'yuzey' => 'sayfa', 'sorgu' => 'yeni sorgu', 'sonuc' => 1, 'sayac' => 1]);
$eq('arama çekirdek: 90 günden eski silinir', [Gunluk::temizle($ac), (int) $ac->value("SELECT COUNT(*) FROM arama_kayitlari WHERE sorgu = 'yeni sorgu'")], [1, 1]);
$acOz = Gunluk::ozet(30);
$eq('arama çekirdek: panel özeti', [$acOz['sonucsuz'][0]['sorgu'] ?? null, $acOz['populer'][0]['sorgu'] ?? null, $acOz['toplam'], $acOz['tekil']],
    ['qqxzzv sonuçsuz', 'kdv hesaplama', 3, 2]);
$eq('arama çekirdek: panel yetkisi (seo; içerik editörü göremez)', [Yetki::yolIzni('arama-kayitlari'), Yetki::rolIzinli('seo', 'seo'),
    Yetki::rolIzinli('icerik', Yetki::yolIzni('arama-kayitlari')), Yetki::rolIzinli('admin', 'seo')], ['seo', true, false, true]);
// Bakım betiği temizliği çağırıyor
$eq('arama çekirdek: bakım betiği arama kaydı temizliği', str_contains((string) file_get_contents(APP_PATH . '/cli/bakim.php'), 'Gunluk::temizle'), true);
$ac->delete('arama_kayitlari', '1 = 1');

// --- Gizli / taslak / pasif veri dizine girmez
$acGizli = 'zqgizlibelirtec';
$ac->insert('hata_bildirimleri', ['sayfa' => '/x', 'aciklama' => $acGizli . ' hata', 'eposta' => 'gizli@example.com', 'created_at' => $acSimdi]);
$ac->insert('kurum_numara_talepleri', ['kurum_adi' => $acGizli . ' kurum', 'telefon' => '02124530000', 'aciklama' => $acGizli, 'eposta' => 'gizli@example.com', 'created_at' => $acSimdi]);
$ac->insert('pages', ['slug' => 'zq-pasif-sayfa', 'title' => $acGizli . ' pasif sayfa', 'content' => '<p>' . $acGizli . '</p>', 'is_active' => 0, 'updated_at' => $acSimdi]);
$ac->insert('takvim', ['tarih' => date('Y-m-d', strtotime('+30 days')), 'baslik' => $acGizli . ' pasif olay', 'is_active' => 0, 'created_at' => $acSimdi, 'updated_at' => $acSimdi]);
try {
    $ac->insert('param_values', ['skey' => 'kdv_genel', 'valid_from' => '2099-01-01', 'svalue' => '99', 'status' => 'taslak', 'note' => $acGizli, 'updated_at' => $acSimdi]);
} catch (\Throwable) {
}
$ac->insert('audit_log', ['admin_id' => 0, 'action' => 'test', 'detail' => $acGizli, 'ip' => '127.0.0.1', 'created_at' => $acSimdi]);
Search::flush();
Dizin::sil();
Dizin::sifirla();
$acP = Dizin::parcalar();
$acSizinti = [];
foreach ($acP as $acKod => $p) {
    $ham = serialize($p);
    foreach ([$acGizli, 'gizli@example.com', '/yonetim', '02124530000'] as $iz) {
        if (stripos($ham, $iz) !== false) {
            $acSizinti[] = $acKod . ':' . $iz;
        }
    }
}
$eq('arama çekirdek: gizli/taslak/pasif veri ve panel yolu dizinde yok', $acSizinti, []);
$eq('arama çekirdek: gizli belirteç aranınca sonuç yok', [Search::ara($acGizli, 'sayfa')['en_iyi'], Search::ara($acGizli, 'sayfa')['gruplar']], [null, []]);

// --- Geçersizleşme: yalnız değişen parça yeniden üretilir; Search::flush ve Cache::clear (OG Depo::onbellekTemizle, panel kayıtları)
// Manifest başlığı: 15 baytlık exit satırı + 64 haneli mühür + satır sonu (toplam 80 bayt), ardından serialize
$acMan = static fn (): array => (unserialize(substr((string) file_get_contents(Cache::klasor() . '/arama_dizin.cache.php'), 80), ['allowed_classes' => false]) ?: [])['parca'] ?? [];
$acOnce = $acMan();
$ac->insert('pages', ['slug' => 'zq-yeni-sayfa', 'title' => 'Zqyenisayfa başlığı', 'content' => '<h2>Zqbolum başlığı</h2><p>zqicerikkelime metni</p>',
    'is_active' => 1, 'updated_at' => date('Y-m-d H:i:s', time() + 10)]);
$eq('arama çekirdek: flush öncesi yeni sayfa yok (istek içi dizin)', Search::ara('zqyenisayfa')['en_iyi'], null);
Search::flush();
$acYeni = Search::ara('zqyenisayfa');
$acSonra = $acMan();
$eq('arama çekirdek: Search::flush sonrası yeni sayfa bulunur', $acYeni['en_iyi']['url'] ?? null, path('/zq-yeni-sayfa'));
$eq('arama çekirdek: yalnız değişen parça yeniden üretildi', [($acOnce['sayfa']['dosya'] ?? 'a') !== ($acSonra['sayfa']['dosya'] ?? 'a'),
    ($acOnce['arac']['dosya'] ?? 'a') === ($acSonra['arac']['dosya'] ?? 'b')], [true, true]);
$eq('arama çekirdek: sayfa içeriği ve bölüm çapası', [Search::ara('zqicerikkelime')['en_iyi']['url'] ?? null, Search::ara('zqbolum')['en_iyi']['url'] ?? null],
    [path('/zq-yeni-sayfa'), path('/zq-yeni-sayfa#zqbolum-basligi')]);
$ac->update('pages', ['is_active' => 0, 'updated_at' => date('Y-m-d H:i:s', time() + 20)], 'slug = :s', ['s' => 'zq-yeni-sayfa']);
App\Core\guncelleme\Depo::onbellekTemizle();
Dizin::sifirla();
$eq('arama çekirdek: OG önbellek temizliği (Cache::clear) pasifleşen sayfayı düşürür', Search::ara('zqyenisayfa', 'sayfa')['en_iyi'], null);
$ac->delete('pages', 'slug = ?', ['zq-yeni-sayfa']);
$ac->delete('pages', 'slug = ?', ['zq-pasif-sayfa']);
Search::flush();
// Bozuk/kaybolan parça dosyası kendiliğinden yeniden üretilir
foreach (glob(Dizin::klasor() . '/kategori-*') ?: [] as $f) {
    @unlink($f);
}
Dizin::sifirla();
$eq('arama çekirdek: kaybolan parça yeniden üretilir', isset(Dizin::parcalar()['kategori']), true);

// --- Sağlayıcı girdisi süzülür: yalnız kök göreli URL, özet ≤ 160
$acSahte = new class implements Kaynak {
    public function kod(): string { return 'zq_sahte'; }
    public function grup(): string { return 'kayitlar'; }
    public function imza(): string { return '1'; }
    public function belgeler(): iterable
    {
        yield ['id' => 'a', 'baslik' => 'A', 'url' => 'javascript:alert(1)'];
        yield ['id' => 'b', 'baslik' => 'B', 'url' => '//kotu.example/x'];
        yield ['id' => 'c', 'baslik' => 'C', 'url' => 'https://kotu.example/'];
        yield ['id' => 'd', 'baslik' => 'D', 'url' => "/x\n/y"];
        yield ['id' => 'e', 'baslik' => '', 'url' => '/bos-baslik'];
        yield ['id' => 'f', 'baslik' => 'F <b>', 'url' => '/iyi#capa', 'ozet' => str_repeat('uzun özet ', 40), 'kodlar' => ['VUK md. 232', '']];
    }
};
$acPr = Search::parcaUret($acSahte);
$eq('arama çekirdek: parcaUret URL süzgeci + özet + kod', [array_column($acPr['belge'], 'url'), mb_strlen($acPr['belge'][0]['ozet']) <= 160, array_keys($acPr['kodlar'])],
    [['/iyi#capa'], true, ['vuk 232']]);

// --- XSS: başlıkta HTML; JSON kaçışlı, vurgu yalnız <mark>
$ac->insert('pages', ['slug' => 'zq-xss', 'title' => '<img src=x onerror=alert(1)> Zqxsssayfa', 'content' => '<script>zqscriptici()</script><p>zqxss</p>',
    'is_active' => 1, 'updated_at' => date('Y-m-d H:i:s', time() + 30)]);
Search::flush();
$acX = Search::ara('zqxsssayfa');
$eq('arama çekirdek: başlık ham (görünüm kaçışlar), vurgu güvenli', [$acX['en_iyi']['baslik'] ?? null,
    TextMatch::highlightTerms((string) ($acX['en_iyi']['baslik'] ?? ''), $acX['en_iyi']['vurgu'] ?? [])],
    ['<img src=x onerror=alert(1)> Zqxsssayfa', '&lt;img src=x onerror=alert(1)&gt; <mark>Zqxsssayfa</mark>']);
$eq('arama çekirdek: script içeriği dizinlenmez', Search::ara('zqscriptici')['en_iyi']['url'] ?? null, null);
$_SERVER['REQUEST_METHOD'] = 'GET';
$acKeepGet = $_GET;
$acJson = static function (string $q): string {
    $_GET = ['q' => $q];
    set_error_handler(static fn (): bool => true);
    ob_start();
    try {
        (new App\Controllers\ToolController())->suggest(new Request());
    } finally {
        $out = (string) ob_get_clean();
        restore_error_handler();
    }
    return $out;
};
$acJ = $acJson('zqxsssayfa');
$eq('arama çekirdek: öneri JSON HTML karakteri içermez', [str_contains($acJ, '<'), str_contains($acJ, '>'), json_decode($acJ, true)['en_iyi']['baslik'] ?? null],
    [false, false, '<img src=x onerror=alert(1)> Zqxsssayfa']);
$acJ = json_decode($acJson('10000000146'), true);
$eq('arama çekirdek: öneri JSON kişisel (değer yansıtılmaz)', [$acJ['tur'] ?? null, $acJ['items'] ?? null, str_contains(json_encode($acJ) ?: '', '10000000146') ? 'q' : 'yok'],
    ['kisisel', [], 'yok']);
$_GET = $acKeepGet;
$ac->delete('pages', 'slug = ?', ['zq-xss']);
Search::flush();

// --- Uzun sorgu, kontrol karakteri, geçersiz UTF-8, hız
$acL = Search::ara(str_repeat('zqyok kelime ', 30), 'sayfa');
$eq('arama çekirdek: MAX_QUERY kırpma', mb_strlen($acL['q']) <= Search::MAX_QUERY, true);
$eq('arama çekirdek: kontrol karakteri + geçersiz UTF-8', [Search::temizle("kd\x00v\x1F"), Search::temizle("k\xC3dv")], ['kd v', 'k?dv']);
Search::ara('ısınma', 'oneri');
$acT0 = hrtime(true);
foreach (['vergi dairesi kadıköy', 'kdv beyannamesi son gün', '600', 'qwrtyzxcvbnmasdfghjklpoiuytrewqzxcvbnmasdfghjklqwertyuiopasdfghjklzxcvbnmqwert', 'kidem tazminati nasil hesaplanir'] as $acQ) {
    Search::ara($acQ, 'oneri');
}
$eq('arama çekirdek: sorgu başına < 60 ms (dizin yüklü)', (hrtime(true) - $acT0) / 1e6 / 5 < 60, true);
// Manifest silinince (Cache::clear) parçalar yeniden ÜRETİLMEZ, diskten tanınır: soğuk yükleme hızlı kalır
Cache::clear();
Dizin::sifirla();
$acT0 = hrtime(true);
Search::ara('kdv', 'oneri');
$eq('arama çekirdek: Cache::clear sonrası ilk sorgu < 500 ms (yeniden üretim yok)', (hrtime(true) - $acT0) / 1e6 < 500, true);
$eq('arama çekirdek: yazım önerisi', Search::ara('beyanname takvmi')['oneri'] ?? Search::ara('kıdm tazminatı')['oneri'], 'beyanname takvimi');

// ================================================================ denetim düzeltmeleri

// --- MAJOR 1: dizin klasörü yazılamazsa hızlı başarısızlık; sonuç yine döner; günlüğe saatte bir uyarı
$acLog = static fn (): int => substr_count((string) @file_get_contents(App\Core\Logger::dir() . '/app-' . date('Y-m') . '.log'), 'Arama dizini');
foreach (glob(rtrim(sys_get_temp_dir(), '/') . '/vergievi-arama-uyari-*') ?: [] as $f) {
    @unlink($f);
}
$acLog0 = $acLog();
$acAsil = Dizin::klasor();
$acYedek = Dizin::yedekKlasor();
$acBosalt = static function (string $k): void {
    if (is_dir($k)) {
        foreach (glob($k . '/{,.}[!.]*', GLOB_BRACE) ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($k);
    } else {
        @unlink($k);
    }
};
Dizin::sil();
$acBosalt($acAsil);
file_put_contents($acAsil, 'yazilamaz'); // klasör yerine dosya: mkdir ve yazım başarısız (root'ta chmod engel olmaz)
Dizin::sifirla();
Search::flush();
$acT0 = hrtime(true);
$acR = Search::ara('kdv hesaplama', 'oneri');
$acMs = (hrtime(true) - $acT0) / 1e6;
$eq('denetim M1: asıl klasör yazılamaz → yedek klasör, sonuç var, hızlı', [Dizin::calismaKlasoru() === $acYedek, $acR['en_iyi']['url'] ?? null, $acMs < 5000],
    [true, path('/araclar/kdv-hesaplama'), true]);
Dizin::sifirla();
$acT0 = hrtime(true);
Search::ara('sgk taksit', 'oneri');
$eq('denetim M1: yedek klasörde ılık istek hızlı', (hrtime(true) - $acT0) / 1e6 < 500, true);
// Yedek klasör 0700 ve parçalar yalnız serialize (include edilmez); başkasına açık klasör kabul edilmez
$eq('denetim N1: yedek klasör izni 0700, PHP parçası yok', [(fileperms($acYedek) & 0777) === 0700, array_values(array_filter(glob($acYedek . '/*.php') ?: [], static fn ($f) => basename($f) !== 'arama_dizin.cache.php'))], [true, []]); // manifest serialize, include edilmez
$acBosalt($acYedek);
mkdir($acYedek, 0777);
chmod($acYedek, 0777);
Dizin::sifirla();
Search::flush();
$acR = Search::ara('kdv hesaplama', 'oneri');
$eq('denetim N1: herkese yazılabilir yedek klasör reddedilir → bellek kipi', [Dizin::calismaKlasoru(), $acR['en_iyi']['url'] ?? null],
    [false, path('/araclar/kdv-hesaplama')]);
$acBosalt($acYedek);
// Yedek de yazılamaz → bellek kipi (süre bütçeli), öncelikli kaynaklar önce
$acBosalt($acYedek);
file_put_contents($acYedek, 'yazilamaz');
Dizin::sifirla();
Search::flush();
$acT0 = hrtime(true);
$acR = Search::ara('kdv hesaplama', 'oneri');
$acMs = (hrtime(true) - $acT0) / 1e6;
$eq('denetim M1: hiçbir klasör yazılamaz → bellek kipi, sonuç var, süre bütçesi', [Dizin::calismaKlasoru(), $acR['en_iyi']['url'] ?? null, $acMs < 4000],
    [false, path('/araclar/kdv-hesaplama'), true]);
Dizin::sifirla();
Search::ara('kıdem', 'oneri');
$eq('denetim M1: uyarı günlüğe yalnız bir kez (iki durum = 2 satır, tekrar istekte artmaz)', $acLog() - $acLog0, 2);
@unlink($acYedek);
@unlink($acAsil);
@mkdir($acAsil, 0775, true);
Dizin::sifirla();
Search::flush();
$eq('denetim M1: klasör düzelince asıl klasöre dönülür', [Dizin::calismaKlasoru() === $acAsil, Search::ara('kdv')['en_iyi'] !== null], [true, true]);

// --- MAJOR 2: /arama hız sınırı; günlük kötüye kullanıma dayanıklı (IP saklanmaz)
$acTc = (string) file_get_contents(APP_PATH . '/controllers/ToolController.php');
$eq('denetim M2: /arama hız sınırı (RateLimit arama-sayfa, 429)', [str_contains($acTc, "'arama-sayfa:'"), ToolController::ARAMA_SINIRI <= 120], [true, true]);
$ac->delete('arama_kayitlari', '1 = 1');
$eq('denetim M2: aynı istemci aynı sorguyu günde bir kez saydırır; başka istemci sayar', [
    Gunluk::kaydet('zqsel sorgu', 1, 'sayfa', 'test-istemci-a'), Gunluk::kaydet('zqsel sorgu', 1, 'sayfa', 'test-istemci-a'),
    Gunluk::kaydet('zqsel sorgu', 1, 'sayfa', 'test-istemci-b'), (int) $ac->value('SELECT sayac FROM arama_kayitlari WHERE sorgu = ?', ['zqsel sorgu'])],
    [true, false, true, 2]);
$acYazilan = 0;
for ($i = 0; $i < Gunluk::ISTEMCI_SAAT + 10; $i++) {
    $acYazilan += Gunluk::kaydet('zqsel ' . $i, 1, 'sayfa', 'test-istemci-c') ? 1 : 0;
}
$eq('denetim M2: istemci başına saatlik kayıt kotası', $acYazilan, Gunluk::ISTEMCI_SAAT);
$acGun = date('Y-m-d');
$acDegerler = [];
$acParam = [];
for ($i = 0; $i < Gunluk::GUNLUK_SATIR; $i++) {
    $acDegerler[] = '(?, ?, ?, 1, 1)';
    array_push($acParam, $acGun, 'oneri', 'zqdoldur ' . $i);
}
foreach (array_chunk($acDegerler, 500, true) as $parca) {
    $ac->query('INSERT INTO arama_kayitlari (gun, yuzey, sorgu, sonuc, sayac) VALUES ' . implode(',', $parca),
        array_slice($acParam, array_key_first($parca) * 3, count($parca) * 3));
}
$eq('denetim M2: günlük satır üst sınırı (yeni satır yok, var olan sayaç artar)', [Gunluk::kaydet('zqyeni sinir', 1, 'sayfa', 'test-istemci-d'),
    Gunluk::kaydet('zqsel sorgu', 1, 'sayfa', 'test-istemci-e')], [false, true]);
$ac->delete('arama_kayitlari', '1 = 1');
$eq('denetim M2: öneri yüzeyinde salt rakamlı sorgu (kimlik/telefon öneki) yazılmaz', [Gunluk::kaydet('12345', 0, 'oneri', 'test-istemci-f'),
    Gunluk::kaydet('0532 12', 0, 'oneri', 'test-istemci-f'), (int) $ac->value('SELECT COUNT(*) FROM arama_kayitlari')], [false, false, 0]);
$eq('denetim M2: panel popüler listesinde gün sayısı', array_key_exists('gun_sayisi', Gunluk::ozet(30)['populer'][0] ?? ['gun_sayisi' => 0]), true);

// --- MAJOR 3: tablo süzgeci sözcük araması (node; hücreler boşlukla birleşir) + kişisel ?ara=
$acNode = trim((string) shell_exec('command -v node 2>/dev/null'));
if ($acNode !== '') {
    $acTs = static function (array $girdi) use ($acNode): ?array {
        return json_decode((string) shell_exec(escapeshellarg($acNode) . ' ' . escapeshellarg(ROOT_PATH . '/dev/tests/tablo-suzgec-node.js') . ' '
            . escapeshellarg((string) json_encode($girdi, JSON_UNESCAPED_UNICODE)) . ' 2>&1'), true);
    };
    $acHp = [['grup' => true, 'h' => ['1', 'DÖNEN VARLIKLAR']], ['grup' => true, 'h' => ['10', 'HAZIR DEĞERLER']], ['100', 'Kasa'], ['101', 'Alınan Çekler'],
        ['102', 'Bankalar'], ['120', 'Alıcılar'], ['320', 'Satıcılar'], ['400', 'Kısa vadeli banka kredileri']];
    $eq('denetim M3: ?ara=kasa → 100 Kasa (üst satırlarıyla), kısa vadeli satır yok', ($acTs(['sinif' => 'tbl-hesap-plani', 'ara' => 'kasa', 'satirlar' => $acHp]) ?? [])['gorunur'] ?? null,
        ['1', '10', '100']);
    $eq('denetim M3: bankalar / satıcılar / alıcılar bulunur', array_map(static fn ($x) => in_array($x[1], ($acTs(['sinif' => 'tbl-hesap-plani', 'ara' => $x[0],
        'satirlar' => $acHp]) ?? [])['gorunur'] ?? [], true), [['bankalar', '102'], ['satıcılar', '320'], ['alıcılar', '120']]), [true, true, true]);
    $eq('denetim M3/17: kişisel biçimli ?ara= kutuya yazılmaz (TCKN ekli, e-posta, telefon)', array_map(static fn ($q) => ($acTs(['ara' => $q, 'satirlar' => $acHp]) ?? [])['kutu'] ?? null,
        ['kasa 12345678901', 'kasa a@b.com', 'kasa 0532 123 45 67', 'kasa']), ['', '', '', 'kasa']);
}

// --- MINOR 4: takvim — son gün niyetinde en yakın gelecek olay önde; ay adı son gün ayı olarak da okunur
$acTk = Search::ara('muhtasar son gün', 'sayfa');
$acTkTarih = array_filter(array_merge([$acTk['en_iyi']['tarih'] ?? ''], array_column(array_merge(...array_column($acTk['gruplar'], 'ogeler')), 'tarih')));
$acEnYakin = (string) $ac->value("SELECT MIN(tarih) FROM takvim WHERE is_active = 1 AND tur = 'muhtasar' AND tarih >= ?", [date('Y-m-d')]);
$eq('denetim m4: "muhtasar son gün" → en yakın gelecek muhtasar', [$acTk['en_iyi']['tarih'] ?? null, min($acTkTarih ?: [''])], [$acEnYakin, $acEnYakin]);
$acAyOlay = $ac->fetch("SELECT tarih FROM takvim WHERE is_active = 1 AND tarih >= ? ORDER BY tarih LIMIT 1", [date('Y-m-d')]);
if ($acAyOlay) {
    $acAyAd = ['ocak', 'şubat', 'mart', 'nisan', 'mayıs', 'haziran', 'temmuz', 'ağustos', 'eylül', 'ekim', 'kasım', 'aralık'][(int) substr($acAyOlay['tarih'], 5, 2) - 1];
    $acTk = Search::ara('vergi takvimi ' . $acAyAd . ' ' . substr($acAyOlay['tarih'], 0, 4), 'sayfa');
    $eq('denetim m4: "vergi takvimi <ay> <yıl>" → son günü o ayda olan olay', substr((string) ($acTk['en_iyi']['tarih'] ?? ''), 0, 7), substr($acAyOlay['tarih'], 0, 7));
}

// --- MINOR 5 + bağımsız set: soru kalıbı yüklemleri, iyelik ekleri, Ba-Bs, kısa kamu hatları
$acIlk3 = static function (string $q): array {
    $r = Search::ara($q, 'oneri');
    $l = $r['en_iyi'] ? [$r['en_iyi']['url']] : [];
    foreach ($r['gruplar'] as $g) {
        foreach ($g['ogeler'] as $o) {
            $l[] = $o['url'];
        }
        if ($g['kart']) {
            $l[] = $g['kart']['url'];
        }
    }
    return array_map(static fn ($u) => (string) parse_url($u, PHP_URL_PATH), array_slice($l, 0, 3));
};
$eq('denetim m5: "işten kovuldum ne alırım" (soru yüklemi zorunlu değil)', in_array(path('/araclar/isten-cikis-hesaplama'), $acIlk3('işten kovuldum ne alırım'), true), true);
$eq('denetim m5: iyelik eki ("kıdemimi nasıl hesaplarım" → kıdem)', $acIlk3('kıdemimi nasıl hesaplarım')[0] ?? null, path('/araclar/kidem-tazminati-hesaplama'));
$eq('denetim m5: iyelik yalnız tam köke (yazım hatası iyelik sanılmaz)', Search::ara('beyanname takvmi')['oneri'], 'beyanname takvimi');
$eq('denetim: "ba bs ne zaman" → Ba-Bs kaldırıldı notu (takvim)', parse_url((string) (Search::ara('ba bs ne zaman')['en_iyi']['url'] ?? ''), PHP_URL_QUERY), 'tur=babs');
$eq('denetim: ALO 189 / ALO 170 / 444 hattı → kurum (hp-170 değil)', array_map(static fn ($q) => str_contains((string) (Search::ara($q)['en_iyi']['url'] ?? ''), '/kurum-numaralari'),
    ['alo 189', 'alo 170', '444 0 486', 'gib çağrı merkezi']), [true, true, true, true]);

// --- MINOR 6: e-posta / telefon biçimli sorgu kişisel: aranmaz, yansıtılmaz
foreach (['ali.veli@example.com' => 'eposta', '0532 123 45 67' => 'telefon', '+90 212 453 00 00' => 'telefon'] as $acQ => $acTur) {
    $acKs = Search::ara($acQ, 'sayfa');
    $eq('denetim m6: kişisel ' . $acTur, [$acKs['tur'], $acKs['gruplar'], $acKs['en_iyi'], str_contains((string) json_encode($acKs, JSON_UNESCAPED_UNICODE), '453 00')],
        ['kisisel', [], null, false]);
}

// --- MINOR 7: en iyi eşleşme tek başına kalsa da günlükte sonuç sayılır
$ac->delete('arama_kayitlari', '1 = 1');
$acTek = Search::araDetay('zqxwv kdv hesaplama', 'sayfa', true);
$eq('denetim m7: günlük sonucu tüm eşleşmeler', (int) $ac->value('SELECT sonuc FROM arama_kayitlari LIMIT 1') === array_sum(array_map('count', $acTek['tam'])), true);
$ac->delete('arama_kayitlari', '1 = 1');

// --- MINOR 8: aralık dışı sekme sayfası son sayfaya döner (kartlı grup dahil)
$acGs = App\Core\AramaSunum::grupSayfasi('kdv', 'kayitlar', 9999);
$eq('denetim m8: ?sayfa=9999 → son sayfa, öğeler dolu', [$acGs !== null, ($acGs['sayfa'] ?? 0) === ($acGs['sayfaSayisi'] ?? -1), ($acGs['ogeler'] ?? []) !== []], [true, true, true]);

// --- MINOR 9: takvim ve kurum derin bağlantı vurgusu
$acDb = (string) file_get_contents(ROOT_PATH . '/assets/js/derin-baglanti.js');
$acCss = (string) file_get_contents(ROOT_PATH . '/assets/css/main.css');
$eq('denetim m9: #t- ve #kurum- çapaları vurgulanır', [str_contains($acDb, '|t|kurum)-'), str_contains($acCss, '.takvim-kayit:is(:target,.capa-hedef)'),
    str_contains((string) file_get_contents(APP_PATH . '/views/pages/takvim.php'), 'derin-baglanti.js'),
    str_contains((string) file_get_contents(APP_PATH . '/views/pages/kurumlar.php'), 'derin-baglanti.js')], [true, true, true, true]);

// --- MINOR 13: ters bölülü adres (/\evil.com) site içi sayılmaz
$eq('denetim m13: /\\ adresleri reddedilir', [App\Core\AramaSunum::href('/\\evil.com'), str_contains((string) file_get_contents(ROOT_PATH . '/assets/js/search.js'), "/^\\/(?![/\\\\])/")],
    ['#', true]);

// --- MINOR 15: araç imzası satırın tamamına bağlı (updated_at değişmeden ad değişse de)
$acAr = new App\Core\Arama\Kaynaklar\Araclar();
$acIm1 = $acAr->imza();
$acArId = (int) $ac->value('SELECT id FROM tools ORDER BY id LIMIT 1');
$acArAd = (string) $ac->value('SELECT name FROM tools WHERE id = ?', [$acArId]);
$ac->query('UPDATE tools SET name = ? WHERE id = ?', [$acArAd . ' Zq', $acArId]);
Cache::clear();
App\Core\Tools::flush();
$acIm2 = $acAr->imza();
$ac->query('UPDATE tools SET name = ? WHERE id = ?', [$acArAd, $acArId]);
Cache::clear();
App\Core\Tools::flush();
$eq('denetim m15: ad değişince araç imzası değişir', $acIm1 !== $acIm2, true);

// --- MINOR 18: 0068 elle yeniden koşulduğunda denetim notu yinelenmez
$acKvkk = (string) $ac->value('SELECT content FROM pages WHERE slug = ?', ['kvkk-aydinlatma-metni']);
$ac->query('UPDATE pages SET content = ? WHERE slug = ?', ['<p>Panelden düzenlendi.</p>', 'kvkk-aydinlatma-metni']);
$acMig = require ROOT_PATH . '/database/migrations/0068_arama_kayitlari.php';
$acMig['up']($ac);
$acMig['up']($ac);
$eq('denetim m18: 0068 notu tek', (int) $ac->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0068:%'"), 1);
$ac->query('UPDATE pages SET content = ? WHERE slug = ?', [$acKvkk, 'kvkk-aydinlatma-metni']);
$ac->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0068:%'");
Cache::clear();
Search::flush();

// Test verisini geri al
$ac->delete('takvim', 'baslik = ?', ['Zqtakvimolay beyannamesi']);
$ac->delete('takvim', 'baslik LIKE ?', [$acGizli . '%']);
$ac->delete('hata_bildirimleri', 'aciklama LIKE ?', [$acGizli . '%']);
$ac->delete('kurum_numara_talepleri', 'aciklama = ?', [$acGizli]);
$ac->delete('audit_log', 'detail = ?', [$acGizli]);
try {
    $ac->delete('param_values', 'note = ?', [$acGizli]);
} catch (\Throwable) {
}
App\Core\Takvim::flush();
Cache::clear();
Search::flush();
