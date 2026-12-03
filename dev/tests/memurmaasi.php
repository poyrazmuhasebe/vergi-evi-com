<?php
declare(strict_types=1);

/**
 * Memur maaşı testleri — dev/test-araclar.php yükler ($eq, $near, $err, $d).
 * Vakalar: docs/arastirma/yeni-araclar/memur-maasi-vakalar.json (V1–V7 sentetik, kalem kalem resmî formülle çözülmüş; V8 resmî net).
 * V1–V7 kuruşu kuruşuna; V8: HMB 02.07.2026 genelgesi md. 3 net 102.085,23 TL ile ±5 TL (araştırma §9.4: hesap 102.087,31, fark 2,08 TL,
 * nedeni belirlenemedi — beta notu). Genelge GV'yi ilk dilimden (kümülatif 0, istisna 4.211,33) hesaplıyor: bu varsayım ay = 1 ve
 * Temmuz 2026 katsayılarıyla (tek satırlık katsayı tablosu) kurulur.
 */

use App\Core\Settings;
use App\Tools\Memurmaasi\Calculator as Mm;

$mmVaka = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/docs/arastirma/yeni-araclar/memur-maasi-vakalar.json'), true);
// Vaka girdisi → Calculator::hesapla girdisi (formül girdi adları + yil, ay, engelli_derece)
$mmGirdi = static function (array $v, ?float $kum = null, ?int $ay = null): array {
    $g = $v['girdi'];
    $c = $g['cocuklar'];
    $c06 = count(array_filter($c, static fn ($x) => $x['yas'] <= 6));
    $e06 = count(array_filter($c, static fn ($x) => $x['yas'] <= 6 && !empty($x['engelli'])));
    $e6 = count(array_filter($c, static fn ($x) => $x['yas'] > 6 && !empty($x['engelli'])));
    $asil = (float) ($g['oht_pek_oran'] ?? $g['oht_oran']);
    return ['yil' => 2026.0, 'ay' => (float) ($ay ?? $v['ay']), 'engelli_derece' => (float) ($g['engelli_derece'] ?? 0),
        'rejim' => $g['rejim'], 'derece' => (float) $g['derece'], 'kademe' => (float) $g['kademe'],
        'kesenek_derece' => (float) $g['derece'], 'kesenek_kademe' => (float) $g['kademe'], 'ek_gosterge' => (float) $g['ek_gosterge'],
        'hizmet_yili' => (float) $g['hizmet_yili'], 'yan_odeme_puani' => (float) $g['yan_odeme_puani'], 'is_riski_puani' => 0.0,
        'temin_guclugu_puani' => 0.0, 'mali_sorumluluk_puani' => 0.0, 'oht_orani' => $asil, 'oht_ilave_puani' => (float) $g['oht_oran'] - $asil,
        'ek_odeme_orani' => (float) $g['ek_odeme_oran'], 'makam_tazminati' => 0.0,
        'medeni' => $g['es_yardimi'] || $v['id'] === 'V6' ? 'evli' : 'bekar', 'es_calisiyor' => $v['id'] === 'V6' ? 'evet' : 'hayir',
        'cocuk_0_6' => (float) $c06, 'cocuk_6_ustu' => (float) (count($c) - $c06), 'engelli_cocuk_0_6' => (float) $e06, 'engelli_cocuk_6_ustu' => (float) $e6,
        'sendika' => $g['sendika'] ? 'evet' : 'hayir', 'sendika_aidati' => (float) $g['sendika_aidati'], 'bes' => $g['bes'] ? 'evet' : 'hayir',
        'bes_tutari' => 0.0, 'kumulatif_girildi' => $kum === null ? 0.0 : 1.0, 'kumulatif_matrah' => $kum ?? 0.0];
};
$r2 = static fn (float $x): float => round($x + 1e-9, 2);
// Kümülatif girilmeyen (tahmini) vakalar: araştırma dosyası "(ay − 1) × bu ayın matrahı" varsayımıyla çözülmüştü; araç artık önceki her ayı
// O AYIN katsayılarıyla hesaplar (denetim C6, 2026-12-02). Kümülatife bağlı alanların yeni değerleri (koddaki hesap = formül, eşitlik testi
// formul-memurmaasi). Doğrulama: V1 tahmini kümülatif = V1b'deki bordro kümülatifi 151.158,96 (Ocak–Haziran aynı kadro, 2026/1 katsayıları).
$mmTahmin = [
    'V1' => ['onceki_kumulatif' => 151158.96, 'gv_hesaplanan' => 4289.89, 'asgari_gv_istisnasi' => 4289.89, 'gelir_vergisi' => 0.0, 'toplam_kesinti' => 4879.32, 'net_maas' => 66185.91],
    'V3' => ['onceki_kumulatif' => 189928.41, 'gv_hesaplanan' => 6047.85, 'asgari_gv_istisnasi' => 5615.1, 'gelir_vergisi' => 432.75, 'toplam_kesinti' => 6018.26, 'net_maas' => 74746.94],
    'V4' => ['onceki_kumulatif' => 355929.88, 'gv_hesaplanan' => 6927.32, 'asgari_gv_istisnasi' => 5615.1, 'gelir_vergisi' => 1312.22, 'toplam_kesinti' => 11193.19, 'net_maas' => 80713.59],
    'V5' => ['onceki_kumulatif' => 385834.97, 'gv_hesaplanan' => 9145.36, 'asgari_gv_istisnasi' => 5615.1, 'gelir_vergisi' => 3530.26, 'toplam_kesinti' => 10503.7, 'net_maas' => 81403.08],
    'V6' => ['onceki_kumulatif' => 181120.5, 'gv_hesaplanan' => 4048.81, 'asgari_gv_istisnasi' => 4048.81, 'gelir_vergisi' => 0.0, 'toplam_kesinti' => 5041.57, 'net_maas' => 69045.93],
    'V7' => ['onceki_kumulatif' => 476504.14, 'gv_hesaplanan' => 13866.12, 'asgari_gv_istisnasi' => 5615.1, 'gelir_vergisi' => 8251.02, 'toplam_kesinti' => 19449.15, 'net_maas' => 89460.76],
];
foreach ($mmVaka['vakalar'] as $v) {
    if ($v['id'] === 'V8') {
        continue;
    }
    $s = $v['sonuc'];
    $sg = $s['sosyal_guvenlik'];
    $r = Mm::hesapla($mmGirdi($v, $v['id'] === 'V1b' ? $s['onceki_kumulatif_matrah'] : null));
    $k = $s['kalemler'];
    $kurum = $v['girdi']['rejim'] === '5510' ? $r2($sg['isveren_myo_12'] + $sg['isveren_gss_7_5']) : $r2($sg['kurum_karsiligi_20'] + $sg['gss_kurum_12']);
    $eq('memurmaasi ' . $v['id'] . ' kalemler', [$r['aylik'], $r['ek_gosterge_ayligi'], $r['taban_ayligi'], $r['kidem_ayligi'], $r['yan_odeme'], $r['oht'],
        $r['ek_odeme'], $r['ilave_odeme'], $r['ts_ikramiyesi'], $r['es_yardimi'], $r['cocuk_yardimi']],
        array_map('floatval', [$k['aylik'], $k['ek_gosterge'], $k['taban'], $k['kidem'], $k['yan_odeme'], $k['oht'], $k['ek_odeme_375'], $k['ilave_odeme_15965'],
            $k['ts_ikramiyesi'], $k['aile_es'], $k['aile_cocuk']]));
    if (isset($mmTahmin[$v['id']])) {
        $t = $mmTahmin[$v['id']];
        [$s['onceki_kumulatif_matrah'], $s['gv_hesaplanan'], $s['asgari_gv_istisnasi'], $s['gv_odenecek'], $s['toplam_kesinti'], $v['beklenen_net']]
            = [$t['onceki_kumulatif'], $t['gv_hesaplanan'], $t['asgari_gv_istisnasi'], $t['gelir_vergisi'], $t['toplam_kesinti'], $t['net_maas']];
    }
    $eq('memurmaasi ' . $v['id'] . ' matrah ve kesintiler', [$r['gv_matrahina_giren'], $r['dv_matrahi'], $r['toplam_brut'], $r['sosyal_guvenlik_matrahi'],
        $r['sosyal_guvenlik_kesintisi'], $r['engellilik_indirimi'], $r['gv_matrahi'], $r['onceki_kumulatif'], $r['gv_hesaplanan'], $r['asgari_gv_istisnasi'],
        $r['gelir_vergisi'], $r['damga_vergisi'], $r['bes_kesintisi'], $r['toplam_kesinti'], $r['kurum_payi'], $r['kumulatifTahmini']],
        [(float) $s['gv_tabi_brut'], (float) $s['dv_tabi_brut'], (float) $s['toplam_brut'], (float) ($sg['prime_esas'] ?? $sg['kesenege_esas']),
            $v['girdi']['rejim'] === '5510' ? $r2($sg['emeklilik_personel_9'] + $sg['gss_personel_5']) : (float) $sg['emekli_kesenegi_16'],
            (float) $s['engelli_indirimi'], (float) $s['gv_matrahi'], (float) $s['onceki_kumulatif_matrah'], (float) $s['gv_hesaplanan'],
            (float) $s['asgari_gv_istisnasi'], (float) $s['gv_odenecek'], (float) $s['dv_odenecek'], (float) $s['bes_oks'], (float) $s['toplam_kesinti'],
            $kurum, (bool) $s['kumulatif_tahmini']]);
    $eq('memurmaasi ' . $v['id'] . ' net = ' . $v['beklenen_net'], $r['net_maas'], (float) $v['beklenen_net']);
}
// V4 5434 yansıma ve keseneğe esas (kurum karşılığı %20 + GSS %12)
$r = Mm::hesapla($mmGirdi($mmVaka['vakalar'][4]));
$eq('memurmaasi V4 yansıma', [$r['yansima'], $r['sosyal_guvenlik_matrahi'], $r['isveren_maliyeti']], [21702.68, 56320.47, 109929.33]);

// V8 resmî karşılaştırma (HMB genelgesi md. 3: şube müdürü 1/1 net 102.085,23 TL): genelge varsayımı ilk dilim → ay 1 + Temmuz 2026 katsayıları
$v8 = $mmVaka['vakalar'][8];
$eq('memurmaasi V8 vaka', $v8['id'], 'V8');
$mmEski = Settings::get('memur_katsayi_tarihcesi');
Settings::set('memur_katsayi_tarihcesi', '[["2026-01-01",1.575512,25.794915,0.499649,"V8 testi"]]');
App\Core\Tax::flush();
try {
    $r = Mm::hesapla($mmGirdi($v8, 0.0, 1));
    $eq('memurmaasi V8 kalemler ve matrahlar (araştırma §9.4)', [$r['toplam_brut'], $r['gv_matrahina_giren'], $r['dv_matrahi'], $r['sosyal_guvenlik_matrahi'],
        $r['sosyal_guvenlik_kesintisi'], $r['gelir_vergisi'], $r['damga_vergisi'], $r['net_maas']],
        [115255.41, 61076.7, 111674.27, 56036.88, 8965.9, 3605.29, 596.91, 102087.31]);
    // Resmî nete ±5 TL: fark 2,08 TL (genelgenin hesap varsayımları yayımlanmıyor; beta notu)
    $eq('memurmaasi V8 resmî net 102.085,23 ± 5 TL', abs($r['net_maas'] - (float) $v8['beklenen_net']) <= 5.0, true);
} finally {
    Settings::set('memur_katsayi_tarihcesi', $mmEski);
    App\Core\Tax::flush();
}

// Rejim farkı (V4/V5), BES (5434'te kullanıcı tutarı), makam tazminatı (GV + DV + PEK), ilave ÖHT (PEK dışı), aile yardımı
$g = $mmGirdi($mmVaka['vakalar'][4]);
$r = Mm::hesapla(['bes' => 'evet', 'bes_tutari' => 500.0] + $g);
$eq('memurmaasi 5434 BES kullanıcı tutarı', [$r['bes_kesintisi'], $r['net_maas']], [500.0, 80213.59]);
$g = $mmGirdi($mmVaka['vakalar'][0]);
$r0 = Mm::hesapla($g);
$r = Mm::hesapla(['makam_tazminati' => 1000.0] + $g);
$eq('memurmaasi makam tazminatı GV + DV + PEK', [$r['gv_matrahina_giren'] - $r0['gv_matrahina_giren'], $r['dv_matrahi'] - $r0['dv_matrahi'],
    round($r['sosyal_guvenlik_matrahi'] - $r0['sosyal_guvenlik_matrahi'], 2)], [1000.0, 1000.0, 1000.0]);
$r = Mm::hesapla(['oht_ilave_puani' => 40.0] + $g);
$eq('memurmaasi ilave ÖHT: GV var, PEK yok', [$r['oht'], $r['gv_matrahina_giren'], $r['sosyal_guvenlik_matrahi']], [11973.9, 39176.87, 32790.2]);
$r = Mm::hesapla(['medeni' => 'evli', 'cocuk_0_6' => 2.0, 'engelli_cocuk_0_6' => 1.0, 'cocuk_6_ustu' => 1.0, 'engelli_cocuk_6_ustu' => 1.0] + $g);
$eq('memurmaasi aile yardımı (eş + 0–6 + engelli)', [$r['es_yardimi'], $r['cocuk_yardimi'], $r['dv_matrahi']], [3581.14, 2678.37, $r0['dv_matrahi']]);
$r = Mm::hesapla(['medeni' => 'evli', 'es_calisiyor' => 'evet'] + $g);
$eq('memurmaasi eş çalışıyor → eş yardımı yok', $r['es_yardimi'], 0.0);
$r = Mm::hesapla(['sendika' => 'hayir', 'sendika_aidati' => 400.0] + $g);
$eq('memurmaasi sendikasız aidat yok sayılır', [$r['sendika_kesintisi'], $r['ts_ikramiyesi']], [0.0, 0.0]);
$r = Mm::hesapla(['hizmet_yili' => 25.0] + $g);
$eq('memurmaasi kıdem 25+ yıl = 500 gösterge', $r['kidem_ayligi'], 787.76);
// C6: tahmini kümülatif = önceki her ayın matrahı o ayın katsayılarıyla (Ocak–Haziran 2026/1, Temmuz 2026/2)
$mmOcak = Mm::hesapla(['ay' => 1.0] + $g)['gv_matrahi'];
$mmTem = Mm::hesapla(['ay' => 7.0, 'kumulatif_girildi' => 1.0, 'kumulatif_matrah' => 0.0] + $g)['gv_matrahi'];
$r = Mm::hesapla(['ay' => 9.0] + $g);
$eq('memurmaasi tahmini kümülatif: Eylül = 6 × Ocak matrahı + 2 × Temmuz matrahı, etiket tahmini',
    [$r['onceki_kumulatif'], $r['kumulatifTahmini']], [round(6 * $mmOcak + 2 * $mmTem, 2), true]);
$r = Mm::hesapla(['ay' => 7.0] + $g);
$eq('memurmaasi tahmini kümülatif Temmuz = bordro kümülatifi (V1b 151.158,96)', [$r['onceki_kumulatif'], $mmOcak * 6], [151158.96, 151158.96]);
$r = Mm::hesapla(['ay' => 4.0, 'derece' => 1.0, 'kademe' => 4.0, 'ek_gosterge' => 3600.0, 'hizmet_yili' => 26.0, 'rejim' => '5434', 'kesenek_derece' => 1.0, 'kesenek_kademe' => 4.0] + $g);
$r1 = Mm::hesapla(['ay' => 1.0, 'derece' => 1.0, 'kademe' => 4.0, 'ek_gosterge' => 3600.0, 'hizmet_yili' => 26.0, 'rejim' => '5434', 'kesenek_derece' => 1.0, 'kesenek_kademe' => 4.0] + $g);
$eq('memurmaasi tahmini kümülatif 5434 Nisan = 3 × Ocak matrahı', $r['onceki_kumulatif'], round(3 * $r1['gv_matrahi'], 2));
$r = Mm::hesapla(['ay' => 8.0, 'kumulatif_girildi' => 1.0, 'kumulatif_matrah' => 100000.0] + $g);
$eq('memurmaasi girilen kümülatif aynen kullanılır', [$r['onceki_kumulatif'], $r['kumulatifTahmini']], [100000.0, false]);
$r = Mm::hesapla(['ay' => 1.0] + $g);
$eq('memurmaasi Ocak: kümülatif 0, tahmin değil', [$r['onceki_kumulatif'], $r['kumulatifTahmini'], $r['donemBaslangic']], [0.0, false, '2026-01-01']);
// Engellilik indirimi matrahı aşamaz
$r = Mm::hesapla(['engelli_derece' => 1.0, 'ay' => 1.0] + $g);
$eq('memurmaasi engellilik 1. derece', [$r['engellilik_indirimi'], $r['gelir_vergisi']], [12000.0, 0.0]);

// Hatalar
$e = static fn (array $x) => $err(static fn () => Mm::hesapla($x + $g));
$eq('memurmaasi hata 2027', $e(['yil' => 2027.0, 'ay' => 1.0]), 'Bu ay için memur maaş katsayıları henüz yayımlanmadı; Hazine ve Maliye Bakanlığı genelgesi çıkınca hesaplanabilir.');
$eq('memurmaasi hata 2023 (kayıt 2024-01-01 başlar)', $e(['yil' => 2023.0, 'ay' => 12.0]), 'Seçilen ay için kayıtlı memur maaş katsayısı yok (kayıtlı ilk dönemden önce).');
$eq('memurmaasi hata ay', $e(['ay' => 13.0]), 'Ayı seçin (Ocak–Aralık).');
$eq('memurmaasi hata kademe', $e(['derece' => 1.0, 'kademe' => 5.0]), 'Seçilen derecede bu kademe yok (657 sayılı Kanun md. 43, I sayılı cetvel).');
$eq('memurmaasi hata 5434 kesenek kademe', $e(['rejim' => '5434', 'kesenek_derece' => 2.0, 'kesenek_kademe' => 7.0]),
    'Emekli keseneğine esas derecede bu kademe yok (657 sayılı Kanun md. 43, I sayılı cetvel).');
$eq('memurmaasi 5510 kesenek alanı yok sayılır', $e(['kesenek_derece' => 99.0]), '');
$eq('memurmaasi hata engelli çocuk', $e(['engelli_cocuk_6_ustu' => 1.0]), 'Engelli çocuk sayısı (6 yaş üstü), 6 yaş üstü çocuk sayısını aşamaz.');
$eq('memurmaasi hata engelli derece', $e(['engelli_derece' => 4.0]), 'Engellilik derecesini seçin (yok, 1, 2 ya da 3).');
$eq('memurmaasi hata rejim', $e(['rejim' => '4a']), 'Emeklilik rejimini seçin (2008 öncesi 5434 ya da 2008 sonrası 5510).');
$eq('memurmaasi hata puan', $e(['temin_guclugu_puani' => -1.0]), 'İş riski, temininde güçlük ve mali sorumluluk puanlarını 0 ile 20.000 arasında girin.');

// Form sorgusu: boş, biçim hatası, kümülatif boş/dolu, varsayılan kadro kesenek alanı
$eq('memurmaasi sorgu boş', [Mm::sorgu([], 7)['dolu'], Mm::sorgu([], 7)['in']['ay']], [false, '7']);
$q = ['ay' => '7', 'rejim' => '5510', 'derece' => '9', 'kademe' => '1', 'hizmet' => '1', 'yan' => '800', 'oht' => '40', 'ekodeme' => '85'];
App\Core\Tax::setPeriod('2026');
$s = Mm::sorgu($q, 7);
$eq('memurmaasi sorgu V1', [$s['hata'], $s['sonuc']['net_maas'] ?? null, $s['sonuc']['kumulatifTahmini'] ?? null], [null, 66185.91, true]);
$s = Mm::sorgu($q + ['kumulatif' => '151.158,96'], 7);
$eq('memurmaasi sorgu V1b (kümülatif girildi)', [$s['sonuc']['net_maas'] ?? null, $s['sonuc']['kumulatifTahmini'] ?? null], [66185.91, false]);
$s = Mm::sorgu(['yan' => '8x0'] + $q, 7);
$eq('memurmaasi sorgu biçim', [$s['hata'], $s['hataAlan']], ['Sayıları yalnızca rakamla girin (ondalık için virgül).', ['yan']]);
$s = Mm::sorgu(['hizmet' => ''] + $q, 7);
$eq('memurmaasi sorgu hizmet boş', $s['hataAlan'], ['hizmet']);
$s = Mm::sorgu(['rejim' => '5434', 'ek' => '3600', 'kderece' => '', 'kkademe' => ''] + $q, 7);
$eq('memurmaasi sorgu 5434 kesenek kadro ile aynı', [$s['hata'], $s['sonuc']['yansima'] ?? null], [null, 21702.68]);
$s = Mm::sorgu(['ec06' => '1'] + $q, 7);
$eq('memurmaasi sorgu hata alanı', $s['hataAlan'], ['ec06']);
App\Core\Tax::setPeriod(null);
