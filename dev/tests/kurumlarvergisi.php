<?php
declare(strict_types=1);

/**
 * Kurumlar Vergisi Hesaplama (app/tools/kurumlarvergisi): zararlı dönem, asgari KV'nin devreye girmesi (geçmiş yıl zararı
 * asgari matrahtan düşülür — Danıştay iptal kararı — ve düşülmez — tebliğ görüşü), ihracat indirimi, mahsupla iade,
 * indirimli oranın matrahla sınırlanması, halka arz, finansal kurum ve YİD/KÖİ şirketi, form doğrulaması.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Tools\Kurumlarvergisi\Calculator as Kv;

$kvP = Kv::params(2026);
$kvG = static fn (array $x): array => $x + ['ticari' => 0.0, 'kkeg' => 0.0, 'zararIstisna' => 0.0, 'gecmisZarar' => 0.0, 'digerIndirim' => 0.0,
    'kurum' => 'genel', 'ihracat' => 0.0, 'uretim' => 0.0, 'halkaArz' => false, 'muaf' => false, 'asgariDus' => 0.0, 'zararAsgari' => true,
    'gecici' => 0.0, 'stopaj' => 0.0];
$kvPick = static fn (array $r, array $k): array => array_map(static fn ($x) => $r[$x], $k);
$kvTeb = ['zararAsgari' => false];   // tebliğ görüşü: geçmiş yıl zararı asgari matrahtan düşülmez

$near('kv 2026 oranlar', $kvPick($kvP, ['genel', 'finans', 'asgari', 'ihracat', 'uretim', 'halkaArz']), [25, 30, 10, 5, 1, 2]);
$eq('kv beyan son günü', [Kv::params(2025)['sonGun'], $kvP['sonGun']], ['30.04.2026', '30.04.2027']);
$eq('kv dönemler', Kv::yillar(), [2025, 2026, 2027]);
// 2027 (mevzuat.gov.tr 5520 güncel metin, 05.12.2026): md. 32/1, 32/6, 32/7, 32/C değişmedi; md. 32/8 (7582 s.K. md. 8) üretim kazancı
// %12,5 = 26 Seri No. KVGT (RG 04.07.2026/33300) 12,5 puan indirim. Ayrıntı: docs/arastirma/kurumlar-vergisi-2027-uretim.md
$kvP27 = Kv::params(2027);
$near('kv 2027 oranlar (üretim 12,5 puan)', $kvPick($kvP27, ['genel', 'finans', 'asgari', 'ihracat', 'uretim', 'halkaArz']), [25, 30, 10, 5, 12.5, 2]);
$eq('kv 2027 rejim bayrağı', [$kvP27['uretim7582'], $kvP['uretim7582'], Kv::params(2025)['uretim7582']], [true, false, false]);
// 30.04.2028 Pazar, 1 Mayıs resmî tatil → 2 Mayıs 2028 (eski kod yalnız hafta sonunu kaydırıp 01.05.2028 veriyordu)
$eq('kv 2027 beyan son günü ve üretim uyarısı', [$kvP27['sonGun'], $kvP27['uretimHata'], $kvP['uretimHata'], $kvP['uretimNot'], $kvP27['uretimNot'] !== ''], ['02.05.2028', Kv::HATA_URETIM, '', '', true]);
$kvF = ['ticari' => '4.000.000', 'kkeg' => '100.000', 'zarar_istisna' => '', 'gecmis_zarar' => '', 'diger_indirim' => '', 'ihracat' => '', 'uretim' => '', 'asgari_dus' => '',
    'gecici' => '', 'stopaj' => '', 'sonuc_turu' => 'kar', 'kurum' => 'genel', 'halka_arz' => '', 'asgari_muaf' => '', 'zarar_asgari' => '1'];
$r = Kv::form($kvF, $kvP27);
$near('kv 2027 üretimsiz hesap (2026 ile aynı)', [$r['hata'], $r['sonuc']['tahakkuk'] ?? null], [null, 1025000]);
$eq('kv 2027 üretim kazancı (genel) hesaplanır', Kv::form(['uretim' => '500.000'] + $kvF, $kvP27)['hata'], null);
// %30 oranlı kurumda 2027+ üretim oranı doğrulanamadı (kanun %12,5 / tebliğ 12,5 puan) → hesap yok
$eq('kv 2027 finans + üretim → hata', Kv::form(['uretim' => '500.000', 'kurum' => 'finans'] + $kvF, $kvP27), ['sonuc' => null, 'hata' => Kv::HATA_URETIM, 'hataAlan' => ['uretim']]);
$eq('kv 2027 YİD + üretim → hata', Kv::form(['uretim' => '1', 'kurum' => 'yid'] + $kvF, $kvP27)['hata'], Kv::HATA_URETIM);
$eq('kv 2027 YİD üretimsiz / üretim 0 → hesaplanır', [Kv::form(['kurum' => 'yid'] + $kvF, $kvP27)['hata'], Kv::form(['uretim' => '0', 'kurum' => 'yid'] + $kvF, $kvP27)['hata']], [null, null]);
$eq('kv 2026 finans + üretim hesaplanır (1 puan)', Kv::form(['uretim' => '500.000', 'kurum' => 'finans'] + $kvF, $kvP)['hata'], null);
$eq('kv uretimHatasi', [Kv::uretimHatasi($kvP27, 'genel', 5.0), Kv::uretimHatasi($kvP27, 'yid', 0.0), Kv::uretimHatasi($kvP27, 'yid', null), Kv::uretimHatasi($kvP, 'finans', 5.0), Kv::uretimHatasi($kvP27, 'finans', 5.0)],
    [null, null, null, null, Kv::HATA_URETIM]);

// --- 2027 elle doğrulanmış senaryolar (genel %25, asgari %10, üretim 12,5 puan) ---
// S1 yalnız üretim: kâr 4.000.000 (tamamı üretim), KKEG 100.000 → matrah 4.100.000; üretim payı 4.100.000 × 4.000.000/4.000.000 = 4.100.000
// ama pay üretim kazancını aşamaz → 4.000.000. Vergi 4.000.000 × %12,5 + 100.000 × %25 = 500.000 + 25.000 = 525.000; asgari 410.000 − 500.000 < 0
$r = Kv::hesapla($kvG(['ticari' => 4000000.0, 'kkeg' => 100000.0, 'uretim' => 4000000.0]), $kvP27);
$near('kv27 S1 yalnız üretim', $kvPick($r, ['matrah', 'genelVergi', 'vazgecilen', 'hesaplanan', 'asgariNet', 'tahakkuk']), [4100000, 1025000, 500000, 525000, 0, 525000]);
$eq('kv27 S1 not', (bool) array_filter($r['notlar'], static fn (string $n): bool => str_starts_with($n, 'Matrahın 4.000.000,00') && str_contains($n, 'TL tutarındaki üretim payına kurumlar vergisi oranı 12,5 puan indirimli uygulandı (KVK md. 32/8, 7582 sayılı Kanun; 26 Seri No.lu tebliğ)')), true);
// S2 karma faaliyet = tebliğ 26, 32.1.2.6 Örnek 1 (F A.Ş.): kâr 2.000.000 (1.400.000 üretim + 600.000 diğer), KKEG 500.000, zarar 1.200.000,
// matrah 1.300.000; pay 1.300.000 × 1.400.000/2.000.000 = 910.000 → 910.000 × %12,5 + 390.000 × %25 = 113.750 + 97.500 = 211.250
$s2 = ['ticari' => 2000000.0, 'kkeg' => 500000.0, 'gecmisZarar' => 1200000.0, 'uretim' => 910000.0];
$r = Kv::hesapla($kvG($s2), $kvP27);
$near('kv27 S2 karma (tebliğ örnek 1)', $kvPick($r, ['matrah', 'genelVergi', 'vazgecilen', 'hesaplanan', 'asgariMatrah', 'asgariNet', 'tahakkuk']), [1300000, 325000, 113750, 211250, 1300000, 16250, 211250]);
$near('kv27 S2 tebliğ görüşü (zarar düşülmez): asgari 250.000 − 113.750 = 136.250 < 211.250', $kvPick(Kv::hesapla($kvG($kvTeb + $s2), $kvP27), ['asgariNet', 'tahakkuk']), [136250, 211250]);
$near('kv27 S2 aynı girdi 2026 (1 puan): 325.000 − 9.100', Kv::hesapla($kvG($s2), $kvP)['hesaplanan'], 315900);
// S3 üretim + ihracat = tebliğ 26, 32.1.2.7 Örnek 3 (İ A.Ş.): matrah 1.300.000; üretim payı 260.000 (12,5 puan), üretim dışı (alım-satım) ihracat payı
// 650.000 (5 puan) → 650.000 × %20 + 260.000 × %12,5 + 390.000 × %25 = 130.000 + 32.500 + 97.500 = 260.000
$r = Kv::hesapla($kvG(['ticari' => 2000000.0, 'kkeg' => 500000.0, 'gecmisZarar' => 1200000.0, 'uretim' => 260000.0, 'ihracat' => 650000.0]), $kvP27);
$near('kv27 S3 üretim + ihracat (tebliğ örnek 3)', $kvPick($r, ['vazgecilen', 'hesaplanan', 'asgariNet', 'tahakkuk']), [65000, 260000, 65000, 260000]);
// S3b tebliğ 32.1.2.7 Örnek 2 (I A.Ş.): kâr 3.000.000, KKEG 200.000, zarar 1.200.000 → matrah 2.000.000; ihraç edilenler dahil üretim
// 2.400.000 → pay 2.000.000 × 2.400.000/3.000.000 = 1.600.000; ihracata ayrıca 5 puan yok → 1.600.000 × %12,5 + 400.000 × %25 = 300.000
$r = Kv::hesapla($kvG(['ticari' => 3000000.0, 'kkeg' => 200000.0, 'gecmisZarar' => 1200000.0, 'uretim' => 1600000.0]), $kvP27);
$near('kv27 S3b ihraç edilen üretim (tebliğ örnek 2)', $kvPick($r, ['matrah', 'vazgecilen', 'hesaplanan']), [2000000, 200000, 300000]);
// S4 halka arz = tebliğ 26, 32.1.2.10 örneği (N A.Ş.): matrah 500.000, üretim payı 350.000 → 350.000 × %10,5 + 150.000 × %23 = 36.750 + 34.500 = 71.250
$s4 = ['ticari' => 2000000.0, 'kkeg' => 500000.0, 'gecmisZarar' => 2000000.0, 'uretim' => 350000.0, 'halkaArz' => true];
$r = Kv::hesapla($kvG($s4), $kvP27);
$near('kv27 S4 halka arz + üretim (tebliğ örneği)', $kvPick($r, ['matrah', 'vazgecilen', 'hesaplanan', 'asgariNet', 'tahakkuk']), [500000, 53750, 71250, 0, 71250]);
// S5 asgari KV'ye takılan: S4 tebliğ görüşüyle (zarar asgari matrahtan düşülmez) → 2.500.000 × %10 − 53.750 = 196.250 > 71.250
$r = Kv::hesapla($kvG($kvTeb + $s4), $kvP27);
$near('kv27 S5 asgari devrede (halka arz + üretim, zarar düşülmez)', $kvPick($r, ['asgariMatrah', 'asgariNet', 'asgariFark', 'tahakkuk']), [2500000, 196250, 125000, 196250]);
// S5b asgari: kâr 1.000.000 = 200.000 üretim + 800.000 taşınmaz satış kazancı (KVK 5/1-e istisnası; asgari matrahtan düşülmez) → matrah 200.000,
// üretim payı 200.000 × 200.000/1.000.000 = 40.000 → 40.000 × %12,5 + 160.000 × %25 = 45.000; asgari 100.000 − 5.000 = 95.000
$r = Kv::hesapla($kvG(['ticari' => 1000000.0, 'zararIstisna' => 800000.0, 'uretim' => 40000.0]), $kvP27);
$near('kv27 S5b asgari devrede (taşınmaz istisnası)', $kvPick($r, ['matrah', 'vazgecilen', 'hesaplanan', 'asgariNet', 'asgariFark', 'tahakkuk']), [200000, 5000, 45000, 95000, 50000, 95000]);
// S6 finansal kurum 2027 üretimsiz: %30, üretim alanı yok → 3.000.000 (üretimli hâli yukarıda hata)
$near('kv27 S6 finansal kurum üretimsiz', Kv::hesapla($kvG(['ticari' => 10000000.0, 'kurum' => 'finans']), $kvP27)['tahakkuk'], 3000000);
// S7 matrahı aşan payda sıra: 2027 önce üretim (12,5), 2026 önce ihracat (5)
$r = Kv::hesapla($kvG(['ticari' => 1000000.0, 'uretim' => 600000.0, 'ihracat' => 800000.0]), $kvP27);
$near('kv27 S7 sıra üretim önce', [$r['vazgecilen'], $r['hesaplanan']], [95000, 155000]);
$eq('kv27 S7 sıra notu', str_contains(implode(' ', $r['notlar']), 'Önce indirimi yüksek olan üretim payına, kalan matraha ihracat payına'), true);
$r = Kv::hesapla($kvG(['ticari' => 1000000.0, 'uretim' => 600000.0, 'ihracat' => 800000.0]), $kvP);
$near('kv26 sıra ihracat önce (değişmedi): 800.000 × 5 + 200.000 × 1 puan', $r['vazgecilen'], 42000);
$eq('kv26 sıra notu', str_contains(implode(' ', $r['notlar']), 'Önce indirimi yüksek olan ihracat payına'), true);
// Denetim m1: not, uygulanan sıradan okunur — eski formül (ihracat önce) 2027 puanlarıyla yayında kalırsa "yüksek olan" denmez, sayıyla çelişmez
$eq('kv27 sıra notu (m1): fiilî sıra ihracat önce iken metin ihracat önce, "yüksek olan" yok; varsayılan ve uyumlu sıra eskisiyle aynı', [
    Kv::siraNotu($kvP27, false), Kv::siraNotu($kvP27) === Kv::siraNotu($kvP27, true), Kv::siraNotu($kvP, false) === Kv::siraNotu($kvP)],
    ['Önce ihracat payına, kalan matraha üretim payına indirim uygulandı; bu sıra mevzuatta açıkça düzenlenmemiştir, payların toplamı normalde matrahı aşmaz.', true, true]);
$eq('kv varsayılan dönem (Haziran 2027 → 2027, 2029 → uç 2027)', [Kv::varsayilanYil(new DateTimeImmutable('2027-06-01')), Kv::varsayilanYil(new DateTimeImmutable('2029-06-01'))], [2027, 2027]);
$eq('kv varsayılan dönem (Mart 2027 → 2026)', Kv::varsayilanYil(new DateTimeImmutable('2027-03-15')), 2026);

// Basit kâr: 4.000.000 kâr + 100.000 KKEG → matrah 4.100.000, %25 = 1.025.000; asgari 410.000 altında kalır
$r = Kv::hesapla($kvG(['ticari' => 4000000.0, 'kkeg' => 100000.0]), $kvP);
$near('kv basit', $kvPick($r, ['matrah', 'hesaplanan', 'asgariNet', 'tahakkuk', 'odenecek']), [4100000, 1025000, 410000, 1025000, 1025000]);

// İçerik örneği (tablo): 10.000.000 kâr + 500.000 KKEG, 2.000.000 geçmiş zarar, 6.000.000 asgariden düşülemeyen indirim, 600.000 geçici
$kvOrnek = ['ticari' => 10000000.0, 'kkeg' => 500000.0, 'gecmisZarar' => 2000000.0, 'digerIndirim' => 6000000.0, 'gecici' => 600000.0];
$kvK = ['kurumKazanci', 'matrah', 'hesaplanan', 'asgariZarar', 'asgariMatrah', 'asgariNet', 'asgariFark', 'tahakkuk', 'odenecek'];
$r = Kv::hesapla($kvG($kvOrnek), $kvP);
$near('kv örnek zarar düşülür', $kvPick($r, $kvK), [10500000, 2500000, 625000, 2000000, 8500000, 850000, 225000, 850000, 250000]);
$eq('kv örnek Danıştay notu', (bool) array_filter($r['notlar'], static fn (string $n): bool => str_contains($n, 'E.2024/5700 K.2025/4831')), true);
$r = Kv::hesapla($kvG($kvTeb + $kvOrnek), $kvP);
$near('kv örnek zarar düşülmez', $kvPick($r, $kvK), [10500000, 2500000, 625000, 0, 10500000, 1050000, 425000, 1050000, 450000]);
$eq('kv örnek tebliğ notu', in_array('Geçmiş yıl zararı asgari vergi matrahından düşülmedi (23 Seri No. KVGT görüşü; Danıştay bu kısmı 25.11.2025 tarihli kararla iptal etti).', $r['notlar'], true), true);

// İçerik metni: indirim yokken 8.000.000 geçmiş zarar → zarar düşülürse fark yok, düşülmezse 425.000 fark
$kvEski = ['ticari' => 10000000.0, 'kkeg' => 500000.0, 'gecmisZarar' => 8000000.0, 'gecici' => 600000.0];
$r = Kv::hesapla($kvG($kvEski), $kvP);
$near('kv 8M zarar düşülür', $kvPick($r, ['matrah', 'hesaplanan', 'asgariMatrah', 'asgariNet', 'asgariFark', 'tahakkuk', 'odenecek']), [2500000, 625000, 2500000, 250000, 0, 625000, 25000]);
$r = Kv::hesapla($kvG($kvTeb + $kvEski), $kvP);
$near('kv 8M zarar düşülmez', $kvPick($r, ['asgariMatrah', 'asgariNet', 'asgariFark', 'tahakkuk', 'odenecek']), [10500000, 1050000, 425000, 1050000, 450000]);
// Aynı vaka muafiyetle: asgari uygulanmaz, zarar notu da eklenmez
$r = Kv::hesapla($kvG($kvTeb + ['muaf' => true] + $kvEski), $kvP);
$near('kv asgari muaf', $r['tahakkuk'], 625000);
$eq('kv muafta zarar notu yok', (bool) array_filter($r['notlar'], static fn (string $n): bool => str_contains($n, 'asgari vergi matrahından')), false);

// Asgari matrahtan düşülebilenler (ör. iştirak kazancı 3.000.000, zarar olsa dahi indirilecek)
$kvIst = ['ticari' => 10000000.0, 'zararIstisna' => 3000000.0, 'gecmisZarar' => 6000000.0, 'asgariDus' => 3000000.0];
$near('kv asgariden düşülebilen (zarar düşülür)', $kvPick(Kv::hesapla($kvG($kvIst), $kvP), ['matrah', 'hesaplanan', 'asgariMatrah', 'tahakkuk']), [1000000, 250000, 1000000, 250000]);
$near('kv asgariden düşülebilen (zarar düşülmez)', $kvPick(Kv::hesapla($kvG($kvTeb + $kvIst), $kvP), ['matrah', 'hesaplanan', 'asgariMatrah', 'tahakkuk']), [1000000, 250000, 7000000, 700000]);
// Düşülen zarar, normal hesapta mahsup edilen tutarla sınırlı (2.000.000 girildi, kazanç 1.500.000 → 1.500.000 düşülür)
$r = Kv::hesapla($kvG(['ticari' => 1500000.0, 'gecmisZarar' => 2000000.0]), $kvP);
$near('kv zarar mahsupla sınırlı', [$r['gecmisZarar'], $r['asgariZarar'], $r['asgariMatrah'], $r['tahakkuk']], [1500000, 1500000, 0, 0]);

// İçerik örneği: ihracat indirimi (5.000.000 × 5 puan = 250.000 alınmayan vergi)
$r = Kv::hesapla($kvG(['ticari' => 8000000.0, 'kkeg' => 200000.0, 'ihracat' => 5000000.0]), $kvP);
$near('kv ihracat', $kvPick($r, ['matrah', 'genelVergi', 'vazgecilen', 'hesaplanan', 'asgariNet', 'tahakkuk']), [8200000, 2050000, 250000, 1800000, 570000, 1800000]);
// İhracat + üretim + matrah sınırı: geçmiş zarar matrahı 1.000.000'a indirir → indirim en fazla matrah kadar
$kvSin = ['ticari' => 6000000.0, 'gecmisZarar' => 5000000.0, 'ihracat' => 3000000.0, 'uretim' => 500000.0];
$r = Kv::hesapla($kvG($kvSin), $kvP);
$near('kv indirim matrahla sınırlı (zarar düşülür)', $kvPick($r, ['matrah', 'vazgecilen', 'hesaplanan', 'asgariBrut', 'asgariNet', 'tahakkuk']), [1000000, 50000, 200000, 100000, 50000, 200000]);
$eq('kv indirim sınırı notu', in_array('İndirimli orana tabi kazançlar matrahı aştığı için indirimli oran en fazla matrah kadar uygulandı.', $r['notlar'], true), true);
$r = Kv::hesapla($kvG($kvTeb + $kvSin), $kvP);
$near('kv indirim matrahla sınırlı + asgari (zarar düşülmez)', $kvPick($r, ['matrah', 'vazgecilen', 'hesaplanan', 'asgariBrut', 'asgariNet', 'tahakkuk']), [1000000, 50000, 200000, 600000, 550000, 550000]);
$r = Kv::hesapla($kvG(['ticari' => 2000000.0, 'ihracat' => 500000.0, 'uretim' => 1000000.0]), $kvP);
$near('kv ihracat + üretim', [$r['vazgecilen'], $r['hesaplanan']], [35000, 465000]);

// Zararlı dönem: 1.000.000 zarar + 300.000 KKEG → matrah 0, dönem zararı 700.000; stopaj 50.000 iade
$r = Kv::hesapla($kvG(['ticari' => -1000000.0, 'kkeg' => 300000.0, 'gecmisZarar' => 400000.0, 'stopaj' => 50000.0]), $kvP);
$near('kv zararlı dönem', $kvPick($r, ['matrah', 'donemZarari', 'gecmisZarar', 'asgariMatrah', 'tahakkuk', 'odenecek', 'iade']), [0, 700000, 0, 0, 0, 0, 50000]);
// Zarar + yüksek KKEG: kurum kazancı 1.000.000 pozitif, geçmiş zarar matrahı sıfırlar
$kvKk = ['ticari' => -200000.0, 'kkeg' => 1200000.0, 'gecmisZarar' => 2000000.0];
$near('kv zarar + KKEG (zarar düşülür)', $kvPick(Kv::hesapla($kvG($kvKk), $kvP), ['kurumKazanci', 'matrah', 'asgariMatrah', 'asgariNet', 'tahakkuk']), [1000000, 0, 0, 0, 0]);
$near('kv zarar + KKEG asgari (zarar düşülmez)', $kvPick(Kv::hesapla($kvG($kvTeb + $kvKk), $kvP), ['kurumKazanci', 'matrah', 'asgariNet', 'tahakkuk']), [1000000, 0, 100000, 100000]);

// Mahsupla iade: geçici vergi 1.200.000 > tahakkuk 1.025.000
$r = Kv::hesapla($kvG(['ticari' => 4000000.0, 'kkeg' => 100000.0, 'gecici' => 1000000.0, 'stopaj' => 200000.0]), $kvP);
$near('kv mahsupla iade', [$r['mahsup'], $r['odenecek'], $r['iade']], [1200000, 0, 175000]);

// Kurum türü: finansal %30 ve halka arz yok; YİD/KÖİ %30 ve halka arz 2 puan; genel %25 ve halka arz 2 puan
$r = Kv::hesapla($kvG(['ticari' => 1000000.0, 'kurum' => 'finans', 'halkaArz' => true]), $kvP);
$near('kv finansal', [$r['oran'], $r['hesaplanan']], [30, 300000]);
$eq('kv finansal halka arz notu', in_array('Finansal kurumlar halka arz indiriminden yararlanamadığı için 2 puan indirim uygulanmadı.', $r['notlar'], true), true);
$r = Kv::hesapla($kvG(['ticari' => 1000000.0, 'kurum' => 'yid', 'halkaArz' => true]), $kvP);
$near('kv YİD/KÖİ halka arz', [$r['oran'], $r['vazgecilen'], $r['hesaplanan']], [30, 20000, 280000]);
$near('kv YİD/KÖİ', Kv::hesapla($kvG(['ticari' => 1000000.0, 'kurum' => 'yid']), $kvP)['hesaplanan'], 300000);
$near('kv halka arz', Kv::hesapla($kvG(['ticari' => 1000000.0, 'halkaArz' => true]), $kvP)['hesaplanan'], 230000);

// Diğer istisna/indirimler kazançla sınırlı
$r = Kv::hesapla($kvG(['ticari' => 1000000.0, 'gecmisZarar' => 600000.0, 'digerIndirim' => 700000.0]), $kvP);
$near('kv diğer indirim sınırlı', [$r['gecmisZarar'], $r['digerIndirim'], $r['matrah']], [600000, 400000, 0]);

// Form
$f = Kv::form(['ticari' => '1.000.000', 'sonuc_turu' => 'zarar', 'kkeg' => '300.000'], $kvP);
$near('kv form zarar', $f['sonuc']['donemZarari'] ?? null, 700000);
$kvF = ['ticari' => '10.000.000', 'kkeg' => '500.000', 'gecmis_zarar' => '8.000.000'];
$near('kv form zarar asgari varsayılan (alan yok)', Kv::form($kvF, $kvP)['sonuc']['asgariMatrah'] ?? null, 2500000);
$near('kv form zarar asgari işaretli', Kv::form($kvF + ['zarar_asgari' => '1'], $kvP)['sonuc']['asgariMatrah'] ?? null, 2500000);
$near('kv form zarar asgari işaretsiz', Kv::form($kvF + ['zarar_asgari' => '0'], $kvP)['sonuc']['asgariMatrah'] ?? null, 10500000);
$near('kv form YİD/KÖİ', Kv::form(['ticari' => '1.000.000', 'kurum' => 'yid', 'halka_arz' => '1'], $kvP)['sonuc']['hesaplanan'] ?? null, 280000);
$near('kv form geçersiz kurum → genel', Kv::form(['ticari' => '1.000.000', 'kurum' => 'x'], $kvP)['sonuc']['oran'] ?? null, 25);
$f = Kv::form(['ticari' => 'x', 'kkeg' => '-5'], $kvP);
$eq('kv hata biçim', [$f['hata'], $f['hataAlan']], ['Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', ['ticari']]);
$f = Kv::form(['ticari' => '100', 'kkeg' => '-5'], $kvP);
$eq('kv hata negatif', $f['hataAlan'], ['kkeg']);
$f = Kv::form(['ticari' => '', 'kkeg' => '5'], $kvP);
$eq('kv hata kâr boş', $f['hataAlan'], ['ticari']);

// Bağımsız denetim vakaları (2026, genel oran): zarar olsa dahi indirilecekler + geçmiş zarar + ihracat ve üretim birlikte
$r = Kv::hesapla($kvG(['ticari' => 10000000.0, 'kkeg' => 1000000.0, 'zararIstisna' => 500000.0, 'gecmisZarar' => 2000000.0, 'ihracat' => 3000000.0, 'uretim' => 2000000.0]), $kvP);
$near('kv denetim karma', $kvPick($r, ['matrah', 'vazgecilen', 'hesaplanan', 'asgariNet', 'tahakkuk']), [8500000, 170000, 1955000, 730000, 1955000]);
$f = Kv::form(['ticari' => '10.000.000', 'kkeg' => '1.000.000', 'zarar_istisna' => '500.000', 'gecmis_zarar' => '2.000.000', 'ihracat' => '3.000.000', 'uretim' => '2.000.000'], $kvP);
$near('kv denetim karma (form)', $kvPick($f['sonuc'] ?? [], ['matrah', 'vazgecilen', 'hesaplanan', 'asgariNet', 'tahakkuk']), [8500000, 170000, 1955000, 730000, 1955000]);
// İhracat + halka arz: 1.000.000 → 250.000 − 50.000 − 20.000 = 180.000; asgari 100.000 − 70.000 = 30.000
$r = Kv::hesapla($kvG(['ticari' => 1000000.0, 'ihracat' => 1000000.0, 'halkaArz' => true]), $kvP);
$near('kv denetim ihracat + halka arz', [$r['hesaplanan'], $r['asgariNet']], [180000, 30000]);
$near('kv denetim ihracat + halka arz (form)', Kv::form(['ticari' => '1.000.000', 'ihracat' => '1.000.000', 'halka_arz' => '1'], $kvP)['sonuc']['asgariNet'] ?? null, 30000);
$near('kv denetim finansal + halka arz (form)', Kv::form(['ticari' => '1.000.000', 'kurum' => 'finans', 'halka_arz' => '1'], $kvP)['sonuc']['hesaplanan'] ?? null, 300000);
$eq('kv Danıştay notu GİB duyurusu', (bool) array_filter(Kv::hesapla($kvG($kvOrnek), $kvP)['notlar'], static fn (string $n): bool => str_contains($n, '01.04.2026 ek duyurusu')), true);
