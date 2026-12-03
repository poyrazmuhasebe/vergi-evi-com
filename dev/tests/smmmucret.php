<?php
declare(strict_types=1);

/** SMMM ücret tarifesi testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err kullanılır). */

use App\Tools\Smmmucret\Calculator as Sm;

// Testler kod varsayılanı tarifeyle ve %20 KDV / %20 stopajla çalışır (yerel parametre değişse de sabit kalsın).
$T = json_decode(require dirname(__DIR__, 2) . '/app/tools/smmmucret/tarife.php', true);
$h = static fn (string $il, string $satir, int $isci, int $sube = 0, int $nufus = 0, array $ilv = [], array $ind = [], bool $st = true) => Sm::hesap($il, $satir, $isci, $sube, $nufus, $ilv, $ind, $st, $T, 20.0, 20.0);

// Tarife yapısı ve il grupları (81 il, 18/21/30/12)
$eq('sm il sayısı', [count(Sm::iller()), array_map('count', Sm::IL_GRUPLARI)], [81, [1 => 18, 2 => 21, 3 => 30, 4 => 12]]);
$eq('sm tarife satırları', array_keys($T), array_keys(Sm::SATIRLAR));
$eq('sm uç değerler', [$T['bilanco_as_imalat'][0][4], $T['dernek_sube'][3][0], $T['basit_iscili'][0]], [11734, 515, 401]);
$eq('sm il sırası', array_slice(array_keys(Sm::iller()), 0, 4), ['Adana', 'Adıyaman', 'Afyonkarahisar', 'Ağrı']);

// İçerikteki örnek 1: İstanbul, limited-hizmet, 1-3 işçi → 3.864 TL
$r = $h('İstanbul', 'bilanco_ltd_hizmet', 1);
$near('sm örnek', [$r['taban'], $r['aylik'], $r['brut'], $r['kdv'], $r['stopaj'], $r['tahsil'], $r['yillik']], [3864, 3864, 3220, 644, 644, 3220, 46368]);
// Örnek 2: dış ticaret + 1 şube → %30
$r = $h('İstanbul', 'bilanco_ltd_hizmet', 1, 1, 0, ['disticaret']);
$near('sm ilaveler', [$r['ilaveOran'], $r['aylik'], $r['brut'], $r['kdv']], [30, 5023.20, 4186, 837.20]);
// Örnek 3: basit usul işçisiz 1. grup 313, stopaj yok; 2. grup 229
$r = $h('İzmir', 'basit_iscisiz', 0);
$near('sm basit', [$r['aylik'], $r['brut'], $r['stopaj'], $r['stopajVar']], [313, 260.83, 0, false]);
$near('sm basit 2. grup', $h('Aydın', 'basit_iscili', 9)['aylik'], 313);
// Örnek 4: Erzurum işletme alım-satım işçisiz, ilk iki yıl %50
$near('sm ilk iki yıl', $h('Erzurum', 'isletme_ticari', 0, 0, 0, [], ['ilkiki'])['aylik'], 443.50);
// Kenar: şube tavanı %60, nüfus artırımı yalnız 1. grup ve uygun satırda, indirimler sırayla
$near('sm şube tavan', $h('Ankara', 'isletme_ticari', 0, 5)['ilaveOran'], 60);
$eq('sm nüfus 2. grup', $h('Manisa', 'bilanco_as_hizmet', 0, 0, 35)['nufusUygulandi'], false);
$eq('sm nüfus apartman', $h('İstanbul', 'isletme_apartman', 0, 0, 35)['nufusUygulandi'], false);
$near('sm nüfus', $h('İstanbul', 'bilanco_as_hizmet', 0, 0, 35)['aylik'], 5123 * 1.35);
$near('sm indirim zinciri', $h('Van', 'serbest_meslek', 0, 0, 0, [], ['gayrifaal', 'ilce'])['aylik'], 1460 * 0.40 * 0.75);
$near('sm stopaj kapalı', $h('Bursa', 'serbest_meslek', 4, 0, 0, [], [], false)['tahsil'], 3291);
// Hatalar
$eq('sm il yok', $err(fn () => $h('Atlantis', 'serbest_meslek', 0)), 'İşletmenin bulunduğu ili seçin.');
$eq('sm satır yok', $err(fn () => $h('Bursa', 'xx', 0)), 'Mükellef türünü seçin.');
$eq('sm işçi', $err(fn () => $h('Bursa', 'serbest_meslek', 5)), 'İşçi sayısı aralığını seçin.');
$eq('sm nüfus oranı', $err(fn () => $h('Bursa', 'serbest_meslek', 0, 0, 7)), 'Nüfus artırımı %0, %5, %10, %20 veya %35 olmalıdır.');
$eq('sm ilave', $err(fn () => $h('Bursa', 'serbest_meslek', 0, 0, 0, ['x'])), 'Geçersiz ilave seçimi.');
// Sorgu: ilk açılış varsayılanla hesaplar ve stopaj açıktır; gönderilmiş formda işaretsiz stopaj kapalıdır
$r = Sm::sorgu([]);
$eq('sm sorgu varsayılan', [$r['dolu'], $r['hata'], $r['in']['stopaj'], $r['sonuc']['taban']], [false, null, true, (float) Sm::tarife()['bilanco_ltd_hizmet'][0][0]]);
$r = Sm::sorgu(['il' => 'İstanbul', 'satir' => 'bilanco_ltd_hizmet', 'isci' => '1', 'sube' => '', 'nufus' => '0']);
$eq('sm sorgu stopajsız', [$r['dolu'], $r['in']['stopaj'], $r['sonuc']['stopaj']], [true, false, 0.0]);
$eq('sm sorgu şube harf', Sm::sorgu(['il' => 'İstanbul', 'satir' => 'serbest_meslek', 'isci' => '0', 'sube' => 'iki'])['hata'], 'Şube sayısını 0 ile 99 arasında tam sayı olarak girin.');
// Denetim düzeltmeleri: Not 3.4 kooperatif üye ilavesi (içerikteki örnek), Not 4.6, basit usul kısıtları, apartman varsayılanı
$hk = static fn (string $il, string $satir, int $isci, int $uye, array $ilv = [], array $ind = []) => Sm::hesap($il, $satir, $isci, 0, 0, $ilv, $ind, true, $T, 20.0, 20.0, $uye);
$r = $hk('İstanbul', 'koop_ihale', 0, 120);
$near('sm koop 120 üye', [$r['koopOran'], $r['ilaveOran'], $r['aylik']], [20, 20, 5323.20]);
$near('sm koop sınırlar', [Sm::koopIlave(50), Sm::koopIlave(51), Sm::koopIlave(100), Sm::koopIlave(101), Sm::koopIlave(0)], [0, 10, 10, 20, 0]);
$near('sm koop + dış ticaret', $hk('İstanbul', 'koop_ihale', 0, 120, ['disticaret'])['aylik'], 4436 * 1.30);
$near('sm koop dışı üye yok sayılır', $hk('İstanbul', 'bilanco_ltd_hizmet', 1, 500)['aylik'], 3864);
$near('sm yolcu 4.6', $hk('İstanbul', 'bilanco_as_hizmet', 0, 0, [], ['yolcu'])['aylik'], 5123 * 0.75);
$eq('sm yolcu işletme', $err(fn () => $hk('İstanbul', 'isletme_ticari', 0, 0, [], ['yolcu'])), 'Şehir içi yolcu taşımacılığı indirimi (Not 4.6) yalnızca bilanço esasındaki satırlarda uygulanır.');
$eq('sm basit 4.4', $err(fn () => $hk('Bursa', 'basit_iscisiz', 0, 0, [], ['ilkiki'])), 'Basit usulde enflasyon düzeltmesi ilavesi (Not 3.7) ve gerçek usule geçiş indirimi (Not 4.4) uygulanmaz.');
$eq('sm basit 3.7', $err(fn () => $hk('Bursa', 'basit_iscisiz', 0, 0, ['enflasyon'])), 'Basit usulde enflasyon düzeltmesi ilavesi (Not 3.7) ve gerçek usule geçiş indirimi (Not 4.4) uygulanmaz.');
$r = Sm::sorgu(['il' => 'İstanbul', 'satir' => 'koop_ihale', 'isci' => '0', 'uye' => '120', 'stopaj' => '1']);
$near('sm sorgu koop', [$r['hata'], $r['sonuc']['aylik'] ?? null], [null, 5323.20]);
$eq('sm sorgu üye harf', Sm::sorgu(['il' => 'İstanbul', 'satir' => 'koop_ihale', 'isci' => '0', 'uye' => 'yüz'])['hata'], 'Üye sayısını 0 ile 1.000.000 arasında tam sayı olarak girin.');
$eq('sm apartman notu', [Sm::sorgu(['il' => 'Bursa', 'satir' => 'isletme_apartman', 'isci' => '0'])['sonuc']['apartman'], Sm::sorgu([])['in']['stopaj']], [true, true]);

// ── "Beyanname ve işlem ücretleri" kipi (Tablo II, III, Ek-2) — docs/arastirma/yeni-araclar/p1-smmm-tarife-2026.md C.1 test vakaları (12) ──
$smIp = Sm::islemParams();
foreach (Sm::ISLEM_SKALER as $smK => $smD) {
    $smIp[$smK] = $smD; // kod varsayılanı (yerel parametre değişse de sabit)
}
$smIp['smmm_islem_tarifesi'] = json_decode(Sm::islemVeri()['tarife'], true);
$smI = static fn (string $il, string $kalem, array $o = []): array => Sm::islemKod(Sm::islemGirdi($il, $o['satir'] ?? 'bilanco_ltd_hizmet', $kalem,
    $o['miktar'] ?? 1.0, $o['matrah'] ?? -1.0, $o['matrah2'] ?? -1.0, $o['isci100'] ?? false, $o['ayni'] ?? false, $o['iind'] ?? [], $o['stopaj'] ?? false, 20.0, 20.0), $smIp);
$smIH = static function (string $il, string $kalem, array $o = []) use ($smI): string {
    try {
        $smI($il, $kalem, $o);
        return '';
    } catch (InvalidArgumentException $e) {
        return $e->getMessage();
    }
};
$r = $smI('Ankara', 'III-1-D');
$near('sm işlem 1 Ankara limited kuruluş', [$r['aylik'], $r['brut'], $r['kdv'], $r['grup']], [5209, 4340.83, 868.17, 1]);
$near('sm işlem 2 Erzurum anonim kuruluş', $smI('Erzurum', 'III-1-E')['aylik'], 4522);
$r = $smI('Hakkari', 'III-2-D-b', ['ayni' => true]);
$near('sm işlem 3 Hakkari ayni sermaye', [$r['islem_tutari'], $r['ayni_ilave'], $r['aylik']], [9044, 4522, 13566]);
$near('sm işlem 4 İzmir II-1-A serbest meslek (Not 4.1)', $smI('İzmir', 'II-1-A', ['satir' => 'serbest_meslek'])['aylik'], 1932);
$near('sm işlem 4b II-1-A işletme defteri (Not 4.1)', $smI('İzmir', 'II-1-A', ['satir' => 'isletme_ticari'])['aylik'], 1932);
$near('sm işlem 4c II-1-A bilanço: indirim yok', $smI('İzmir', 'II-1-A', ['satir' => 'bilanco_as_hizmet'])['aylik'], 3864);
$near('sm işlem 5 Bursa değerli konut e-beyan', $smI('Bursa', 'II-3-D-k')['aylik'], 2862);
$near('sm işlem 6 Van danışmanlık 3 saat', $smI('Van', 'III-4-G', ['miktar' => 3.0])['aylik'], 5322);
$r = $smI('Sivas', 'III-4-A', ['matrah' => 100000.0]);
$near('sm işlem 7 vergi iadesi 100.000 (en az 5.130)', [$r['aylik'], $r['islem_asgari_uygulandi']], [5130, 1]);
$near('sm işlem 8 vergi iadesi 400.000', $smI('Sivas', 'III-4-A', ['matrah' => 400000.0])['aylik'], 12000);
$near('sm işlem 7b 100\'den fazla işçi: en az yok', $smI('Sivas', 'III-4-A', ['matrah' => 100000.0, 'isci100' => true])['aylik'], 3000);
$r = $smI('Bursa', 'EK2-1-A', ['matrah' => 50000000.0]);
$near('sm işlem 9 sürekli danışmanlık 50 milyon', [$r['danismanlik_aylik'], $r['aylik']], [7785, 93420]);
$r = $smI('Bursa', 'EK2-1-A', ['matrah' => 700000000.0, 'miktar' => 110.0]);
$near('sm işlem 10 sürekli danışmanlık 700 milyon, 110 saat', [$r['danismanlik_aylik'], $r['aylik']], [25014, 312558]);
$near('sm işlem danışmanlık basamak sınırları', [$smI('Bursa', 'EK2-1-A', ['matrah' => 33017340.99])['danismanlik_aylik'], $smI('Bursa', 'EK2-1-A', ['matrah' => 33017341.0])['danismanlik_aylik'],
    $smI('Bursa', 'EK2-1-A', ['matrah' => 660496659.0])['danismanlik_aylik'], $smI('Bursa', 'EK2-1-A', ['matrah' => 660496659.01])['danismanlik_aylik']], [6497, 7785, 19461, 25014]);
$r = $smI('Bursa', 'EK2-7', ['matrah' => 50000000.0]);
$near('sm işlem 11 fizibilite 50 milyon (en az 15.542)', [$r['aylik'], $r['islem_asgari_uygulandi']], [15542, 1]);
$r = $smI('Bursa', 'EK2-11', ['matrah' => 60000000.0, 'matrah2' => 10000000.0]);
$near('sm işlem 12 kredi tespiti A/B', [$r['kredi_a'], $r['kredi_b'], $r['kredi_taraf_secimi'], $r['aylik']], [16545.6, 23066.83, 1, 16545.6]);
$r = $smI('Bursa', 'EK2-11', ['matrah' => 10000000.0, 'matrah2' => 1000000.0]);
$near('sm işlem kredi eşik altı: yüksek olan, en az 12.914', [$r['kredi_a'], $r['kredi_b'], $r['kredi_taraf_secimi'], $r['aylik']], [3000, 3000, 0, 12914]);
$near('sm işlem SGK ilişiksizlik 40 milyon', $smI('Bursa', 'EK2-12', ['matrah' => 40000000.0])['aylik'], 56420.40);
$near('sm işlem dernek denetimi 50 milyon', $smI('Bursa', 'EK2-9-B', ['matrah' => 50000000.0])['aylik'], 26417 + 2986.65);
$near('sm işlem SPK denetimi 100 saat', $smI('Bursa', 'EK2-10', ['miktar' => 100.0])['aylik'], 2520 * 96 + 1260 * 4);
$near('sm işlem kontrol ve revizyon', [$smI('Bursa', 'EK2-1-C', ['matrah' => 3864.0, 'miktar' => 3.0])['aylik'], $smI('Bursa', 'EK2-1-C', ['matrah' => 3864.0, 'miktar' => 6.0])['aylik']], [19462, 23184]);
$near('sm işlem AB fonu en az 16.111', $smI('Bursa', 'III-3-D', ['miktar' => 2.0])['aylik'], 16111);
$r = $smI('Van', 'III-1-D', ['iind' => ['ilce', 'engelli', 'ilkiki']]);
$near('sm işlem indirim zinciri (4.4 Tablo III\'e uygulanmaz)', [$r['indirim_tutari_ilce'], $r['indirim_tutari_ilkiki'], $r['indirim_tutari_engelli'], $r['aylik']], [1037.5, 0, 778.12, 2334.38]);
$near('sm işlem 4.3 yüzdeli kaleme uygulanmaz', $smI('Sivas', 'III-4-A', ['matrah' => 400000.0, 'iind' => ['ilce']])['aylik'], 12000);
$near('sm işlem 4.4 ve 4.6 Tablo II', $smI('Bursa', 'II-2', ['iind' => ['ilkiki', 'yolcu']])['aylik'], 3864 * 0.5 * 0.75);
// Denetim Y2-B M1: Not 4.6 yalnız bilanço usulünde defter tutanlar (İstanbul, II-2, işletme defteri: 3.864; II-1-A yalnız Not 4.1 → 1.932)
$r = $smI('İstanbul', 'II-2', ['satir' => 'isletme_ticari', 'iind' => ['yolcu']]);
$near('sm işlem M1 yolcu işletme defteri II-2', [$r['aylik'], $r['indirim_tutari_yolcu']], [3864, 0]);
$near('sm işlem M1 yolcu işletme defteri II-1-A', $smI('İstanbul', 'II-1-A', ['satir' => 'isletme_ticari', 'iind' => ['yolcu']])['aylik'], 1932);
$near('sm işlem M1 yolcu serbest meslek / basit', [$smI('İstanbul', 'II-2', ['satir' => 'serbest_meslek', 'iind' => ['yolcu']])['aylik'],
    $smI('İstanbul', 'II-2', ['satir' => 'basit_iscisiz', 'iind' => ['yolcu']])['aylik']], [3864, 3864]);
$near('sm işlem M1 yolcu bilanço II-2', $smI('İstanbul', 'II-2', ['satir' => 'bilanco_ltd_hizmet', 'iind' => ['yolcu']])['aylik'], 2898);
// islemKod ham girdide de korur (girdi süzmesine güvenmez)
$smG = Sm::islemGirdi('İstanbul', 'isletme_ticari', 'II-2', 1.0, -1.0, -1.0, false, false, [], false, 20.0, 20.0);
$near('sm işlem M1 islemKod ham girdi', Sm::islemKod(['indirim_yolcu' => 1.0] + $smG, $smIp)['aylik'], 3864);
$r = Sm::islemSorgu(['il' => 'İstanbul', 'satir' => 'isletme_ticari', 'kalem' => 'II-2', 'iind' => ['yolcu']], true);
$eq('sm işlem M1 sorgu sonucu ve notu', [$r['sonuc']['aylik'] ?? null, (bool) array_filter($r['sonuc']['notlar'] ?? [], static fn ($n) => str_contains($n, 'yalnız bilanço usulünde'))], [3864.0, true]);
$r = $smI('Ankara', 'III-1-D', ['stopaj' => true]);
$near('sm işlem stopaj', [$r['stopaj'], $r['tahsil']], [868.17, 4340.83]);
$near('sm işlem basit usul müşteri stopaj yapmaz', $smI('Ankara', 'III-1-A-a', ['stopaj' => true, 'satir' => 'basit_iscisiz'])['stopaj'], 0);
$eq('sm işlem hata kalem', $smIH('Ankara', 'XX'), 'İşlem kalemini listeden seçin.');
$eq('sm işlem hata miktar', $smIH('Ankara', 'III-4-G', ['miktar' => 0.0]), 'Miktarı (adet, saat ya da ay) 0\'dan büyük ve en çok 100.000 olarak girin.');
$eq('sm işlem hata tutar', $smIH('Ankara', 'III-5'), 'Hesaba esas tutarı girin (0\'dan büyük).');
$eq('sm işlem hata kredi', $smIH('Ankara', 'EK2-11', ['matrah' => 1e6]), 'Kredi tutarını girin (0\'dan büyük).');
$eq('sm işlem hata il', $smIH('Atlantis', 'III-1-D'), 'İşletmenin bulunduğu ili seçin.');
$eq('sm işlem hata indirim', $smIH('Ankara', 'III-1-D', ['iind' => ['gayrifaal']]), 'Geçersiz indirim seçimi.');
// Sorgu (JS kapalı yol) ve notlar
$r = Sm::islemSorgu(['kip' => 'islem', 'il' => 'Hakkari', 'kalem' => 'III-2-D-b', 'ayni' => '1', 'stopaj' => '1'], true);
$near('sm işlem sorgu', [$r['hata'], $r['sonuc']['aylik'] ?? null, $r['sonuc']['stopaj'] ?? null], [null, 13566, 2261]);
$r = Sm::islemSorgu(['il' => 'Bursa', 'kalem' => 'III-1-D', 'iind' => ['yolcu']], true);
$eq('sm işlem sorgu kapsam dışı notu', (bool) array_filter($r['sonuc']['notlar'], static fn ($n) => str_contains($n, 'kapsamında olmadığı')), true);
$r = Sm::islemSorgu(['il' => 'Bursa', 'kalem' => 'EK2-11', 'matrah' => '60.000.000', 'matrah2' => '10.000.000'], true);
$eq('sm işlem sorgu kredi notu', (bool) array_filter($r['sonuc']['notlar'], static fn ($n) => str_contains($n, 'taraflar belirler')), true);
$eq('sm işlem sorgu boş tutar', Sm::islemSorgu(['il' => 'Bursa', 'kalem' => 'III-5', 'matrah' => ''], true)['hata'], 'Hesaba esas tutarı girin (0\'dan büyük).');
$eq('sm işlem kalem sayısı', [count(Sm::islemVeri()['kalemler']), count($smIp['smmm_islem_tarifesi'])], [106, 106]);
