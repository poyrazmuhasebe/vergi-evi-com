<?php
declare(strict_types=1);

/** Damga vergisi testleri (dev/test-araclar.php yükler: $eq, $err). */

use App\Tools\Damga\Calculator as Damga;

$ust = (float) Damga::UST_SINIR_VARSAYILAN;
$pick = static fn (array $r): array => [$r['vergi'], $r['sinirli']];

// İçerikteki örnekler
$eq('damga sözleşme', $pick(Damga::hesapla(1000000, 9.48, $ust)), [9480.0, false]);
$eq('damga kira matrah', Damga::kiraMatrah(25000, 12), 300000.0);
$eq('damga kira', $pick(Damga::hesapla(Damga::kiraMatrah(25000, 12), 1.89, $ust)), [567.0, false]);
$eq('damga ücret', $pick(Damga::hesapla(50000, 7.59, $ust)), [379.5, false]);
$r = Damga::hesapla(4000000000, 9.48, $ust);
$eq('damga üst sınır', [$r['hesaplanan'], $r['vergi'], $r['sinirli']], [37920000.0, 29115961.1, true]);
// Üst sınır ücret türüne de uygulanır (md. 14/1: her bir kağıt; tabloda ücret için ayrık hüküm yok)
$eq('damga ücret üst sınır', $pick(Damga::hesapla(5000000000, 7.59, $ust)), [29115961.1, true]);
// Kuruş yuvarlama: 1.234,56 × 9,48‰ = 11,7036... → 11,70 ; 105,50 × 1,89‰ = 0,199395 → 0,20
$eq('damga kuruş', Damga::hesapla(1234.56, 9.48, $ust)['vergi'], 11.70);
$eq('damga kuruş 2', Damga::hesapla(105.5, 1.89, $ust)['vergi'], 0.2);
// Sınırın tam eşiği: vergi = üst sınır → sınırlanmış sayılmaz
$eq('damga eşik', Damga::hesapla(29115961.10 * 1000 / 9.48, 9.48, $ust)['sinirli'], false);
// Varsayılan oran tablosu meta ile ve DVK Genel Tebliği Seri No: 71 ekindeki (1) sayılı tabloyla tutarlı
$eq('damga tür oranları', array_map(static fn ($t) => $t[2], Damga::TURLER), ['sozlesme' => '9.48', 'taahhut' => '9.48', 'kefalet' => '9.48', 'kira' => '1.89', 'ihale' => '5.69', 'ucret' => '7.59', 'ozel' => '']);
$meta = require dirname(__DIR__, 2) . '/app/tools/damga/meta.php';
$eq('damga meta ayarları', array_column($meta['settings'], 1, 0), ['damga_sozlesme_binde' => '9.48', 'damga_taahhut_binde' => '9.48', 'damga_kefalet_binde' => '9.48', 'damga_kira_binde' => '1.89', 'damga_ihale_binde' => '5.69', 'damga_ust_sinir' => '29115961.10']);
// Hatalar
$eq('damga sıfır', $err(fn () => Damga::hesapla(0, 9.48, $ust)), 'Belge tutarını girin (0\'dan büyük olmalı).');
$eq('damga kira süre', $err(fn () => Damga::kiraMatrah(1000, 0)), 'Sözleşme süresi 1 ile 1200 ay arasında olmalıdır.');

// Düzeltme turu 1: nispi vergide nüsha sayısı hesaba girmez (DVK md. 5, 6728 s. Kanun md. 23).
$oranlar = ['sozlesme' => 9.48, 'taahhut' => 9.48, 'kefalet' => 9.48, 'kira' => 1.89, 'ihale' => 5.69, 'ucret' => 7.59, 'ozel' => null];
$df = static fn (array $q): array => Damga::form($q, $oranlar, $ust);
$r = $df(['tur' => 'sozlesme', 'tutar' => '1.000.000', 'nusha' => '2']);
$eq('damga form 2 nüsha tek vergi', [$r['hata'], $r['sonuc']['vergi'] ?? null], [null, 9480.0]);
// JS kapalıyken geçersiz süre / tür sessizce kırpılmaz, Türkçe hata verir
$eq('damga form süre 0', $df(['tur' => 'kira', 'aylik' => '25.000', 'sure' => '0'])['hata'], Damga::SURE_HATA);
$eq('damga form süre 1201', $df(['tur' => 'kira', 'aylik' => '25.000', 'sure' => '1201'])['hata'], Damga::SURE_HATA);
$eq('damga form süre harf', $df(['tur' => 'kira', 'aylik' => '25.000', 'sure' => 'abc'])['hata'], Damga::SURE_HATA);
$eq('damga form süre korunur', $df(['tur' => 'kira', 'aylik' => '25.000', 'sure' => '1201'])['in']['sure'], '1201');
$eq('damga form tür', $df(['tur' => 'x', 'tutar' => '100'])['hata'], Damga::TUR_HATA);
$eq('damga form biçim', $df(['tutar' => '1a'])['hata'], Damga::BICIM_HATA);
$eq('damga form özel oran yok', $df(['tur' => 'ozel', 'tutar' => '100'])['hata'], Damga::ORAN_GIRIN);
$eq('damga form özel', $df(['tur' => 'ozel', 'tutar' => '100.000', 'oran' => '1,89'])['sonuc']['vergi'] ?? null, 189.0);
// Hata sırası JS ile aynı: aylık tutar aralığı süre hatasından önce
$eq('damga form sıra', $df(['tur' => 'kira', 'aylik' => '-5', 'sure' => '0'])['hata'], 'Aylık kira tutarını girin (0\'dan büyük olmalı).');
$r = $df(['tur' => 'kira', 'aylik' => '25.000', 'sure' => '12']);
$eq('damga form kira', [$r['hata'], $r['sonuc']['matrah'] ?? null, $r['sonuc']['vergi'] ?? null], [null, 300000.0, 567.0]);
$eq('damga form boş', $df([])['hata'], null);
$damgaView = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/damga/views/index.php')
    . (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/damga.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
$eq('damga nüsha alanı yok', [str_contains($damgaView, 'name="nusha"'), str_contains($damgaView, 'temizle(false)')], [false, true]);
$eq('damga içerik fesihname 1,89', str_contains($meta['content'], '<tr><td>Fesihnameler (belli parayı içeren bir kâğıda ilişkin olanlar dahil)</td><td>Binde 1,89</td></tr>'), true);
