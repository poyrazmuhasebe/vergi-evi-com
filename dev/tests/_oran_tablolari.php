<?php
declare(strict_types=1);

/**
 * Başvuru tabloları (App\Core\OranTablolari; /oranlar sayfaları, 02.12.2026) — dev/test-araclar.php tarafından yüklenir.
 * Referans: docs/arastirma/yeni-araclar/oran-*.md (§5 örnekleri).
 */

use App\Core\Database;
use App\Core\OranTablolari as Ot;
use App\Core\RateWidgets;

// Amortisman: aracın listesiyle aynı veri, 744 satır; örnek satırlar
$otAm = Ot::amortisman();
$eq('oran tablo amortisman: 744 satır, araç verisiyle aynı', [substr_count($otAm, '<tr'), count(App\Tools\Amortisman\Liste::satirlar())], [745, 744]);
$eq('oran tablo amortisman: örnekler (1.1.1, 3.49.11, 45.1.6, 7 yıl kesme)', [
    str_contains($otAm, '<td>1.1.1</td><td>Beton, kargir, demir, çelik</td><td>50</td><td>%2,00</td><td>%4,00</td>'),
    (bool) preg_match('#<td>3\.49\.11</td><td>[^<]*</td><td>2</td><td>%50,00</td><td>%50,00</td><td>576</td>#u', $otAm),
    (bool) preg_match('#<td>45\.1\.6</td><td>[^<]*</td><td>15</td><td>%6,66</td><td>%13,32</td><td>458</td>#u', $otAm),
    !str_contains($otAm, '%14,29'),
], [true, true, true, true]);

// Hesap planı: 8 sınıf, 58 grup, 285 hesap; aralık satırları tek satır
$otHp = Ot::hesapPlaniSatirlari();
$otSay = array_count_values(array_column($otHp, 2));
$eq('oran tablo hesap planı: sayılar', [$otSay['sinif'], $otSay['grup'], $otSay['hesap']], [8, 58, 285]);
$eq('oran tablo hesap planı: kodlar tekil', count(array_unique(array_column($otHp, 0))), count($otHp));
$otHpH = Ot::hesapPlani();
$eq('oran tablo hesap planı: 191, 698, aralıklar, teyit notu', [
    str_contains($otHpH, '<td>191</td><td>İNDİRİLECEK KATMA DEĞER VERGİSİ</td>'),
    str_contains($otHpH, '<td>698</td><td>ENFLASYON DÜZELTME HESABI</td><td>Sıra No 12</td>'),
    str_contains($otHpH, '<td>170–177</td>'), str_contains($otHpH, '<td>350–357</td>'), str_contains($otHpH, '<td>800</td>'),
    str_contains($otHpH, '<tr id="hp-524" class="dogrula"><td>524</td>'), str_contains($otHpH, '[DOĞRULA'),
], [true, true, true, true, false, true, false]);

// TÜFE: parametreden, 2003–2004 türetilmiş işaretli; doküman örnekleri
$eq('oran tablo tüfe: yer tutucular (Ekim 2026)', RateWidgets::apply('{{tufe:son-ay}}|{{tufe:son-deger}}|{{tufe:aylik}}|{{tufe:yillik}}|{{tufe:yok}}'),
    'Ekim 2026|140,77|%2,58|%29,77|');
$otTu = Ot::tufe();
$eq('oran tablo tüfe: türetilmiş satırlar ve 2025 ortalaması', [substr_count($otTu, 'class="turetilmis"'), str_contains($otTu, '<th scope="row">2004*</th>'),
    str_contains($otTu, '<th scope="row">2005</th>'), (bool) preg_match('#<th scope="row">2025</th>(?:<td>[^<]*</td>){12}<td>100,00</td>#', $otTu)], [2, true, true, true]);

// Defter hadleri ve fatura sınırı (parametreden); gelecek yıl "Bekleniyor"
$otDh = Ot::defterHadleri();
$eq('oran tablo defter hadleri: 2026 satırı ve 2027 bekleniyor', [
    str_contains($otDh, '<th scope="row">2026</th><td>2.500.000</td><td>3.500.000</td><td>1.200.000</td><td>2.500.000</td>'),
    str_contains($otDh, '<th scope="row">2027</th><td colspan="4"><span class="badge badge-warn">Bekleniyor</span>'),
], [true, true]);
$otFs = Ot::faturaSiniri();
$eq('oran tablo fatura sınırı: 2025 9.900, 2026 12.000, 2027 bekleniyor', [
    str_contains($otFs, '<th scope="row">2025</th><td>9.900 TL</td>'), str_contains($otFs, '<th scope="row">2026</th><td>12.000 TL</td>'),
    str_contains($otFs, '<th scope="row">2027</th><td><span class="badge badge-warn">Bekleniyor</span>'),
], [true, true, true]);

// Damga (1) sayılı tablo: 60 satır; nispi satırlar parametreden, maktu dosyadan; üst sınır
$otDv = Ot::damga();
$eq('oran tablo damga: satır sayısı', count(array_filter(Ot::damgaVerisi()['satirlar'], static fn ($r) => $r[0] !== 'b')), 60);
$eq('oran tablo damga: örnek satırlar', [
    str_contains($otDv, '<td>I/A-2</td><td>Kira mukavelenameleri (mukavele süresine göre kira bedeli üzerinden)</td><td>binde 1,89</td>'),
    str_contains($otDv, '<td>IV/2-b-bc</td><td>Katma değer vergisi beyannameleri</td><td>791,00 TL</td>'),
    str_contains($otDv, '<td>IV/2-f</td>') && str_contains($otDv, '939,70 TL'),
    str_contains($otDv, '29.115.961,10 TL'),
], [true, true, true, true]);

// Parametre merkezi: yalnız beyaz liste; iç ayarlar ve diğer gruplar asla
$otPl = Ot::parametreListesi();
$otDiger = array_column(Database::instance()->fetchAll("SELECT skey FROM settings WHERE sgroup <> 'parametreler'"), 'skey');
$eq('parametre merkezi: beyaz listede başka grup anahtarı yok', array_values(array_intersect(array_keys($otPl), $otDiger)), []);
$eq('parametre merkezi: iç anahtarlar listede yok', array_values(array_filter(array_keys($otPl), static fn (string $k): bool =>
    in_array($k, ['parametre_yili', 'yapilandirma_yururlukte', 'yapilandirma_kontrol_tarihi'], true) || str_ends_with($k, '_kaynak')
    || str_ends_with($k, '_donem') || str_starts_with($k, 'fo_'))), []);
$otPm = Ot::parametreler();
$otAdmin = (string) (Database::instance()->value("SELECT svalue FROM settings WHERE skey = 'admin_path'") ?? '');
$eq('parametre merkezi: e-posta/şifre/yönetim yolu basılmaz', [str_contains($otPm, '@'), $otAdmin !== '' && str_contains($otPm, $otAdmin), stripos($otPm, 'smtp') !== false], [false, false, false]);
$eq('parametre merkezi: örnek satırlar (damga üst sınır, asgari ücret, boş değer)', [
    (bool) preg_match('#Damga vergisi kağıt başına üst sınır</a></td><td>29\.115\.961,10 TL</td>#u', $otPm),
    (bool) preg_match('#Aylık brüt asgari ücret</a></td><td>33\.030 TL</td><td>2026 yılı</td>#u', $otPm),
    str_contains($otPm, 'Henüz açıklanmadı'),
    substr_count($otPm, '<tr class="grup">') > 40,
], [true, true, true, true]);
$eq('parametre merkezi: değer biçimi', [Ot::parametreDegeri('3.2', '%'), Ot::parametreDegeri('9.48', 'binde'), Ot::parametreDegeri('1269.90', 'TL'),
    Ot::parametreDegeri('2026-07-01', 'tarih'), Ot::parametreDegeri('[[1,2],[3,4]]', 'json'), Ot::parametreDegeri('', '%')],
    ['%3,2', 'binde 9,48', '1.269,90 TL', '01.07.2026', 'Tablo (2 kayıt)', 'Henüz açıklanmadı']);

// İçerik: yeni sayfalar ve dönüşüm
$otIc = require ROOT_PATH . '/database/content/oranlar.php';
$eq('oran sayfaları: içerikte tablo yer tutucuları', array_map(static fn (string $s): bool => isset($otIc[$s]) && str_contains($otIc[$s][1], '{{tablo:'),
    ['amortisman-oranlari-faydali-omur', 'tek-duzen-hesap-plani', 'tufe-endeksi-tablosu', 'defter-tutma-hadleri', 'fatura-duzenleme-siniri', 'damga-vergisi-oranlari', 'parametre-merkezi']),
    [true, true, true, true, true, true, true]);
$eq('yeniden değerleme: 599 Sıra No.lu tebliğ künyesi', [str_contains($otIc['yeniden-degerleme-orani'][1], '599 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 24.11.2026, sayı 33440)'),
    str_contains($otIc['yeniden-degerleme-orani'][1], 'hesaplanmaktadır')], [true, false]);

// Memur maaş katsayıları (memur_katsayi_tarihcesi; HMB genelgeleri 2024/1–2026/2)
$otMk = Ot::memurKatsayi();
$eq('oran tablo memur katsayı: dönemler ve resmî değerler', [
    count(Ot::memurKatsayilari()),
    str_contains($otMk, '<th scope="row">1 Temmuz – 31 Aralık 2026</th><td>1,575512</td><td>25,794915</td><td>0,499649</td><td>%13,52</td>'),
    str_contains($otMk, '<th scope="row">1 Ocak – 30 Haziran 2024</th><td>0,760871</td><td>11,909083</td><td>0,241297</td><td>—</td>'),
    str_contains($otMk, '02.07.2026, Sıra No 5<br><small>sayı 27998389-010.06.02-4870801</small>'),
    str_contains($otMk, '4098345</small><br><small>ikincil kaynak; artış oranlarıyla doğrulandı</small>'),
    str_contains($otMk, 'Bekleniyor'),
], [6, true, true, true, true, true]);
$eq('memur katsayı ↔ emekli ikramiyesi parametresi (2026 dönemleri aynı)', array_map(static fn ($r) => [$r[0], $r[1], $r[2]], array_slice(Ot::memurKatsayilari(), -2)),
    json_decode(App\Core\Tax::get('emekliikramiye_katsayilar'), true));
$eq('oran sayfası memur katsayıları: yer tutucu ve parametre merkezi bağlantısı', [str_contains($otIc['memur-maas-katsayilari'][1], '{{tablo:memur-katsayi}}'),
    str_contains($otIc['parametre-merkezi'][1], '<a href="/oranlar/memur-maas-katsayilari">')], [true, true]);
