<?php
declare(strict_types=1);

/** Fatura iptal ve itiraz süresi testleri — dev/test-araclar.php içinden yüklenir ($eq, $err, $d). */

use App\Tools\Faturaiptal\Calculator as Fi;

$fiBugun = new DateTimeImmutable('2026-11-24');
$fiSon = static fn (array $r): array => array_combine(array_column($r['kalemler'], 'kod'), array_map(static fn ($k) => [$k['son'], $k['uzamis'], $k['kalan']], $r['kalemler']));

// İçerikteki örnek: e-Arşiv, iletim 20.11.2026 Cuma, teslim 16.11.2026, fatura tarihi 20.11.2026
$r = Fi::sorgu(['tur' => 'earsiv', 'iletim' => '2026-11-20', 'ftarih' => '2026-11-20', 'teslim' => '2026-11-16'], $fiBugun);
$eq('fi örnek', $fiSon($r['sonuc']), [
    'iptal' => ['2026-11-28', null, 4],
    'itiraz' => ['2026-11-28', '2026-11-30', 4],
    'babs' => ['2026-12-15', null, 21],
    'duzenleme' => ['2026-11-23', null, -1],
]);
$eq('fi örnek uyarı yok', $r['sonuc']['uyarilar'], []);
$eq('fi örnek metin', [$r['sonuc']['kalemler'][0]['sonMetin'], $r['sonuc']['kalemler'][0]['kalanMetin'], $r['sonuc']['kalemler'][3]['kalanMetin']], ['28 Kasım 2026 Cumartesi', '4 gün kaldı', 'Fatura süresinde düzenlenmiş']);
$eq('fi örnek tbk notu', $r['sonuc']['kalemler'][1]['not'], 'Son gün Cumartesi gününe denk geliyor. Cumartesi resmî tatil sayılırsa (tartışmalıdır) TBK md. 93\'e göre süre 30 Kasım 2026 tarihine uzayabilir; hak kaybı yaşamamak için asıl son güne göre hareket edin.');
$fiMeta = require dirname(__DIR__, 2) . '/app/tools/faturaiptal/meta.php';
$eq('fi içerik örneği', str_contains($fiMeta['content'], '28 Kasım 2026 Cumartesi') && str_contains($fiMeta['content'], '15 Aralık 2026'), true);

// Kenar: kâğıt fatura yalnız TTK itirazı; son gün resmî tatil (Kurban Bayramı 2026: 27–30 Mayıs) → 1 Haziran Pazartesi
$r = Fi::sorgu(['tur' => 'kagit', 'iletim' => '2026-05-19', 'ftarih' => '', 'teslim' => ''], $fiBugun);
$eq('fi kâğıt bayram', $fiSon($r['sonuc']), ['itiraz' => ['2026-05-27', '2026-06-01', -181]]);
$eq('fi bayram nedeni', str_starts_with($r['sonuc']['kalemler'][0]['not'], 'Son gün Kurban Bayramı 1. gün tatiline denk geliyor.'), true);
// Kenar: aralıkta düzenlenen fatura Ba-Bs son günü yıl değiştirir; ticari e-Fatura başlığı; bugün son gün
$r = Fi::sorgu(['tur' => 'efatura_ticari', 'iletim' => '2026-11-16', 'ftarih' => '2026-11-16', 'teslim' => ''], $fiBugun);
$eq('fi ticari bugün son', [$r['sonuc']['kalemler'][0]['baslik'], $r['sonuc']['kalemler'][0]['durum'], $r['sonuc']['kalemler'][0]['kalanMetin']], ['Ret uygulama yanıtı (ticari fatura)', 'son', 'Bugün son gün']);
$r = Fi::sorgu(['tur' => 'efatura_temel', 'iletim' => '2027-01-02', 'ftarih' => '2026-12-31', 'teslim' => '2026-12-20'], $fiBugun);
$eq('fi aralık babs', $fiSon($r['sonuc'])['babs'][0], '2027-01-15');
$eq('fi 7 gün aşımı', $r['sonuc']['uyarilar'], ['Fatura tarihi (31 Aralık 2026), teslimden itibaren 7 günlük süreyi (son gün 27 Aralık 2026) aşıyor.']);
// Kenar: hafta içi son gün, tatil kaydırması yok
$r = Fi::sorgu(['tur' => 'kagit', 'iletim' => '2026-11-02'], $fiBugun);
$eq('fi kaydırma yok', $fiSon($r['sonuc'])['itiraz'], ['2026-11-10', null, -14]);

// Hatalar
$eq('fi hata iletim', Fi::sorgu(['tur' => 'earsiv', 'iletim' => ''], $fiBugun)['hata'], 'Faturanın alıcıya iletildiği (alındığı) tarihi seçin.');
$eq('fi hata sıra', [Fi::sorgu(['tur' => 'earsiv', 'iletim' => '2026-11-10', 'ftarih' => '2026-11-12'], $fiBugun)['hata'], Fi::sorgu(['tur' => 'earsiv', 'iletim' => '2026-11-10', 'ftarih' => '2026-11-12'], $fiBugun)['alan']], ['Fatura tarihi, faturanın alıcıya iletildiği tarihten sonra olamaz.', 'ftarih']);
$eq('fi hata tür', Fi::sorgu(['tur' => 'x', 'iletim' => '2026-11-10'], $fiBugun)['hata'], 'Fatura türünü seçin.');
$eq('fi hata tarih biçimi', Fi::sorgu(['tur' => 'earsiv', 'iletim' => '2026-02-30'], $fiBugun)['alan'], 'iletim');
$r = Fi::sorgu(['tur' => 'earsiv', 'iletim' => '2026-11-20', 'ftarih' => '2026-11-20', 'teslim' => '2026-11-16'], $fiBugun);
$eq('fi süresinde', [$r['sonuc']['kalemler'][3]['durum'], $r['sonuc']['kalemler'][3]['dayanak']], ['tamam', Fi::OZELGE_231]);
$r = Fi::sorgu(['tur' => 'earsiv', 'iletim' => '2026-11-20', 'ftarih' => '', 'teslim' => '2026-11-16'], $fiBugun);
$eq('fi tarih yoksa durum', $r['sonuc']['kalemler'][3]['durum'], 'doldu');
$eq('fi pazar notu şartsız', str_contains(Fi::sorgu(['tur' => 'kagit', 'iletim' => '2026-11-21'], $fiBugun)['sonuc']['kalemler'][0]['not'], 'Cumartesi resmî'), false);
