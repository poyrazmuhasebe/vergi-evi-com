<?php
declare(strict_types=1);

/**
 * Döviz Çevirici (app/tools/dovizcevirici) ve döviz değerleme "TCMB kurunu doldur" kipi — AĞ OLMADAN.
 * Kurlar: dev/tests/dovizcevirici-fikstur/ (TCMB'den alınmış gerçek dosyalar: 02.12.2026, 01.12.2026, 27.11.2026, 25.05.2026,
 * 31.12.2025, 30.12.2025, 31.12.2004) ya da sahte istemci (TcmbKur::istemciAyarla). Test kipinde TcmbKur ağa çıkmaz.
 * Mevzuat: docs/arastirma/yeni-araclar/doviz-cevirici.md. dev/test-araclar.php yükler.
 */

use App\Core\Config;
use App\Tools\Dovizcevirici\Calculator as Dc;
use App\Tools\Dovizcevirici\TcmbKur as Tk;
use App\Tools\Dovizdegerleme\Calculator as Dd;

$dcFx = ROOT_PATH . '/dev/tests/dovizcevirici-fikstur/';
$dcTemizle = static function (): void {
    foreach (glob(STORAGE_PATH . Config::testCacheDir() . '/tcmbkur_*') ?: [] as $f) {
        @unlink($f);
    }
    @unlink(Tk::yedekDosyasi()); // kalıcı son kur yedeği (Cache::clear silmez)
};
$dcSaat = static fn (string $s): int => (new DateTimeImmutable($s, new DateTimeZone('Europe/Istanbul')))->getTimestamp();
$dcTemizle();
// Site geneli dış istek sayacı (RateLimit 'tcmb-kur-dis-istek', 120/dk, gerçek saat): bu dosya formul-dovizcevirici içinde ikinci kez
// koşar; sahte istemcinin istekleri de sayıldığından iki koşu bir dakikada sınırı aşmasın diye test önbelleğindeki sayaçlar sıfırlanır.
foreach (glob(STORAGE_PATH . Config::testCacheDir() . '/rl_*.json') ?: [] as $dcRl) {
    @unlink($dcRl);
}
Tk::simdiAyarla($dcSaat('2026-12-02 16:00'));
try {
    // 1. Ayrıştırıcı
    $g = Tk::ayristir((string) file_get_contents($dcFx . '02122026.xml'), '2026-12-02');
    $eq('tcmb ayrıştır: tarih, bülten, TL dönüşümü yok', [$g['tarih'], $g['bulten'], $g['trl']], ['2026-12-02', '2026/227', false]);
    $eq('tcmb ayrıştır: USD dört kur', $g['kurlar']['USD'], ['birim' => 1, 'isim' => 'ABD DOLARI', 'doviz_alis' => 50.7677, 'doviz_satis' => 50.8592, 'efektif_alis' => 50.7322, 'efektif_satis' => 50.9355]);
    $eq('tcmb ayrıştır: JPY 100 birim', [$g['kurlar']['JPY']['birim'], $g['kurlar']['JPY']['doviz_alis']], [100, 31.4298]);
    $eq('tcmb ayrıştır: XDR yalnız döviz alış', [$g['kurlar']['XDR']['doviz_alis'], $g['kurlar']['XDR']['efektif_alis'], $g['kurlar']['XDR']['doviz_satis']], [67.9868, null, null]);
    $eq('tcmb ayrıştır: 22 döviz (02.12.2026)', count($g['kurlar']), 22);
    $eq('tcmb ayrıştır: beklenen tarih tutmazsa red', Tk::ayristir((string) file_get_contents($dcFx . '02122026.xml'), '2026-12-01'), null);
    $g = Tk::ayristir((string) file_get_contents($dcFx . '31122004.xml'));
    $eq('tcmb ayrıştır: 2004 TRL → TL (÷1.000.000), ISO-8859-9', [$g['trl'], $g['kurlar']['USD']['doviz_alis'], $g['kurlar']['USD']['isim'], isset($g['kurlar']['DEM'])],
        [true, 1.3363, 'ABD DOLARI', false]);
    $eq('tcmb ayrıştır: 2004 efektif yalnız dövizler', [$g['kurlar']['BGL']['doviz_alis'], $g['kurlar']['BGL']['efektif_alis']], [null, 0.87567]);
    $xxe = '<?xml version="1.0"?><!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/passwd">]><Tarih_Date Tarih="02.12.2026"><Currency Kod="USD"><Unit>1</Unit><Isim>&x;</Isim><ForexBuying>1</ForexBuying></Currency></Tarih_Date>';
    $eq('tcmb ayrıştır: DOCTYPE/ENTITY (XXE) reddedilir', Tk::ayristir($xxe), null);
    $eq('tcmb ayrıştır: küçük harf doctype da', Tk::ayristir(strtolower($xxe)), null);
    $eq('tcmb ayrıştır: XML değil / boş / yanlış kök / bozuk tarih', [Tk::ayristir('<html>404</html>'), Tk::ayristir(''), Tk::ayristir('<a Tarih="02.12.2026"/>'),
        Tk::ayristir('<Tarih_Date Tarih="31.02.2026"><Currency Kod="USD"><Unit>1</Unit><ForexBuying>1</ForexBuying></Currency></Tarih_Date>')], [null, null, null, null]);
    $eq('tcmb ayrıştır: 256 KB üstü red', Tk::ayristir('<Tarih_Date Tarih="02.12.2026">' . str_repeat(' ', 262145) . '</Tarih_Date>'), null);
    $eq('tcmb ayrıştır: geçersiz kur metni ve kod atlanır', Tk::ayristir('<Tarih_Date Tarih="02.12.2026"><Currency Kod="us"><Unit>1</Unit><ForexBuying>5</ForexBuying></Currency>'
        . '<Currency Kod="USD"><Unit>1</Unit><ForexBuying>1e5</ForexBuying><ForexSelling>-2</ForexSelling><BanknoteBuying>3.5</BanknoteBuying></Currency></Tarih_Date>')['kurlar'],
        ['USD' => ['birim' => 1, 'isim' => '', 'doviz_alis' => null, 'doviz_satis' => null, 'efektif_alis' => 3.5, 'efektif_satis' => null]]);

    // 2. Tarih doğrulaması ve adres
    $eq('tcmb tarih: hatalar', [Tk::tarihHatasi('02.12.2026'), Tk::tarihHatasi('2026-02-30'), Tk::tarihHatasi('1996-04-15'), Tk::tarihHatasi('2026-12-03'),
        Tk::tarihHatasi("2026-12-01\n"), Tk::tarihHatasi('1996-04-16'), Tk::tarihHatasi('2026-12-02')],
        ['Kur tarihini GG.AA.YYYY biçiminde seçin.', 'Kur tarihini GG.AA.YYYY biçiminde seçin.', 'TCMB kur arşivi 16.04.1996\'da başlar; daha eski bir tarih seçilemez.',
            'Gelecek tarihin kuru yoktur; bugün ya da daha eski bir tarih seçin.', 'Kur tarihini GG.AA.YYYY biçiminde seçin.', null, null]);
    $eq('tcmb adres yalnız sabit sunucu', Tk::adres('2026-12-02'), 'https://www.tcmb.gov.tr/kurlar/202612/02122026.xml');
    $eq('tcmb gun: gelecek tarih istisna', $err(static fn () => Tk::gun('2027-01-01')), 'Gelecek tarihin kuru yoktur; bugün ya da daha eski bir tarih seçin.');

    // 3. Önceki iş günü, önbellek, geçerli kur (sahte istemci: fikstür + istek kaydı)
    $dcIstekler = [];
    $dcAg = true;
    Tk::istemciAyarla(static function (string $url) use ($dcFx, &$dcIstekler, &$dcAg): array {
        $dcIstekler[] = substr($url, -12);
        if (!$dcAg) {
            return [0, ''];
        }
        $f = $dcFx . basename($url);
        return is_file($f) ? [200, (string) file_get_contents($f)] : [404, '<html>Sayfa Goruntulenemedi</html>'];
    });
    $r = Tk::gun('2026-11-29');
    $eq('tcmb hafta sonu → Cuma 27.11.2026', [$r['durum'], $r['tarih'], $r['kurlar']['USD']['doviz_alis'], $dcIstekler], ['ok', '2026-11-27', 50.6044, ['29112026.xml', '28112026.xml', '27112026.xml']]);
    $eq('tcmb hafta sonu notu', $r['notlar'], ['29.11.2026 tarihinde TCMB kur ilan etmedi (hafta sonu ya da resmî tatil); önceki iş günü 27.11.2026 kurları kullanıldı.']);
    $dcIstekler = [];
    $eq('tcmb önbellek: ikinci sorgu ağa çıkmaz (pazar ve cumartesi de "yok" önbellekte)', [Tk::gun('2026-11-28')['tarih'], Tk::gun('2026-11-29')['tarih'], $dcIstekler], ['2026-11-27', '2026-11-27', []]);
    $r = Tk::gun('2025-12-31', 'gecerli');
    $eq('tcmb geçerli kur: 31.12.2025 = 30.12.2025 ilanı (590 s. VUK GT ile aynı)', [$r['tarih'], $r['kurlar']['USD']['doviz_alis'], $r['kurlar']['USD']['efektif_alis'],
        $r['kurlar']['EUR']['doviz_alis'], $r['kurlar']['EUR']['efektif_alis'], $r['kurlar']['GBP']['doviz_alis']], ['2025-12-30', 42.8623, 42.8323, 50.4532, 50.4179, 57.8159]);
    $eq('tcmb geçerli kur notu', $r['notlar'][0], '31.12.2025 günü geçerli kurlar: TCMB\'nin 30.12.2025 günü saat 15.30 civarında ilan ettiği (Resmî Gazete\'de izleyen iş günü yayımlanan) kurlar.');
    $eq('tcmb ilan edilen kur: 31.12.2025 kendi dosyası', Tk::gun('2025-12-31')['kurlar']['USD']['doviz_alis'], 42.8457);
    $dcIstekler = [];
    $r = Tk::gun('2026-05-31');
    $eq('tcmb Kurban Bayramı + hafta sonu: 31.05.2026 → 25.05.2026', [$r['tarih'], count($dcIstekler)], ['2026-05-25', 7]);
    $eq('tcmb 2026-01-01 tatil (sahte istemci 404) → 31.12.2025', Tk::gun('2026-01-01')['tarih'], '2025-12-31');
    // 12 günden uzun boşluk: 'yok'
    $r = Tk::gun('2026-05-19');
    $eq('tcmb 12 gün dosya yok → açık mesaj', [$r['durum'], $r['tarih'], $r['kurlar'], $r['mesaj']], ['yok', null, [], '19.05.2026 ve önceki 12 gün için TCMB kur dosyası bulunamadı.']);

    // 4. Bugün: 15.30 öncesi, kısa önbellek, ağ hatası
    $dcTemizle();
    Tk::simdiAyarla($dcSaat('2026-12-02 10:00'));
    $dcIstekler = [];
    Tk::istemciAyarla(static function (string $url) use ($dcFx, &$dcIstekler, &$dcAg): array {
        $dcIstekler[] = substr($url, -12);
        if (!$dcAg) {
            return [0, ''];
        }
        $b = basename($url);
        return $b !== '02122026.xml' && is_file($dcFx . $b) ? [200, (string) file_get_contents($dcFx . $b)] : [404, ''];
    });
    $r = Tk::gun('2026-12-02');
    $eq('tcmb bugün 15.30 öncesi → dünkü kur ve not', [$r['tarih'], $r['notlar'][0], $dcIstekler], ['2026-12-01',
        'Bugünün kurları henüz ilan edilmedi (TCMB her iş günü saat 15.30 civarında ilan eder) ya da bugün iş günü değil; son ilan edilen 01.12.2026 kurları kullanıldı.',
        ['02122026.xml', '01122026.xml', '30112026.xml']]); // tur 1: istenen gün; tur 2: önceki 2 gün paralel (TcmbKur::TUR_BOYUTLARI)
    $dcIstekler = [];
    Tk::gun('2026-12-02');
    $eq('tcmb bugünün "yok" kaydı 30 dk geçerli', $dcIstekler, []);
    Tk::simdiAyarla($dcSaat('2026-12-02 10:31'));
    $dcAg = false;
    $r = Tk::gun('2026-12-02');
    $eq('tcmb ağ hatası + bugün: önbellekteki son kur, açık uyarı', [$r['durum'], $r['tarih'], mb_substr($r['notlar'][0], 0, 28), $dcIstekler],
        ['eski', '2026-12-01', 'TCMB\'ye şu an ulaşılamadı. Ö', ['02122026.xml']]);
    $r = Tk::gun('2026-11-20');
    $eq('tcmb ağ hatası + geçmiş tarih (önbellekte yok): kur uydurulmaz', [$r['durum'], $r['tarih'], $r['kurlar'], $r['mesaj']],
        ['hata', null, [], 'TCMB kurları şu an alınamadı. Lütfen biraz sonra yeniden deneyin; kur tahmin edilmez.']);
    $eq('tcmb ağ hatası: geçmiş tarih önbellekteyse ağsız çalışır', Tk::gun('2026-12-01')['durum'], 'ok');
    $dcAg = true;
    Tk::istemciAyarla(static fn (string $url): array => [200, $xxe]);
    $r = Tk::gun('2026-11-20');
    $eq('tcmb XXE yanıtı: hata, önbelleğe yazılmaz', [$r['durum'], App\Core\Cache::get('tcmbkur_g_20261120')], ['hata', null]);
    Tk::istemciAyarla(static fn (string $url): array => [500, '']);
    $eq('tcmb 5xx: hata', Tk::gun('2026-11-19')['durum'], 'hata');
    // Boş TCMB dosyası (gerçek 17.08.1999 dosyası: kök var, <Currency> yok) → kalıcı "kur yok": önceki iş günü, açık not, 30 gün önbellek
    $dcIstekler = [];
    $dcBos = '<?xml version="1.0" encoding="ISO-8859-9" standalone="no"?><?xml-stylesheet type="text/xsl" href="isokur.xsl"?>' . "\n"
        . '<Tarih_Date Date="08/17/1999" Tarih="17.08.1999">' . "\n" . '</Tarih_Date>';
    $dc16 = str_replace(['17.08.1999', '08/17/1999', '</Tarih_Date>'], ['16.08.1999', '08/16/1999',
        '<Currency CrossOrder="0" Kod="USD" CurrencyCode="USD"><Unit>1</Unit><Isim>ABD DOLARI</Isim><ForexBuying>416000</ForexBuying></Currency></Tarih_Date>'], $dcBos);
    Tk::istemciAyarla(static function (string $url) use (&$dcIstekler, $dcBos, $dc16): array {
        $dcIstekler[] = substr($url, -12);
        return match (basename($url)) { '17081999.xml' => [200, $dcBos], '16081999.xml' => [200, $dc16], default => [404, ''] };
    });
    $eq('tcmb boş dosya tanıma', [Tk::bosDosya($dcBos, '1999-08-17'), Tk::bosDosya($dcBos, '1999-08-16'), Tk::bosDosya($dc16, '1999-08-16'), Tk::bosDosya('<html/>', '1999-08-17')],
        [true, false, false, false]);
    $r = Tk::gun('1999-08-17');
    $eq('tcmb boş dosya (17.08.1999) → 16.08.1999, açık not', [$r['durum'], $r['tarih'], $r['kurlar']['USD']['doviz_alis'], $r['notlar'][0], $dcIstekler],
        ['ok', '1999-08-16', 0.416, '17.08.1999 tarihli TCMB kur dosyası boş (o gün kur ilan edilmedi); önceki iş günü 16.08.1999 kurları kullanıldı.',
            ['17081999.xml', '16081999.xml', '15081999.xml']]);
    $dcIstekler = [];
    $eq('tcmb boş dosya önbellekte: yeniden istek yok', [Tk::gun('1999-08-17')['tarih'], $dcIstekler], ['1999-08-16', []]);
    // UTF-16 / başka kodlama reddi (DOCTYPE süzgecinin atlanmaması için)
    $dcU16 = mb_convert_encoding('<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/hostname">]><Tarih_Date Tarih="02.12.2026"><Currency Kod="USD"><Unit>1</Unit><Isim>&x;</Isim><ForexBuying>1</ForexBuying></Currency></Tarih_Date>', 'UTF-16LE', 'UTF-8');
    $eq('tcmb ayrıştır: UTF-16 (BOM\'lu/BOM\'suz) ve bildirimde başka kodlama red', [Tk::ayristir("\xFF\xFE" . $dcU16), Tk::ayristir($dcU16),
        Tk::ayristir("\xFE\xFF" . mb_convert_encoding('<Tarih_Date Tarih="02.12.2026"/>', 'UTF-16BE', 'UTF-8')),
        Tk::ayristir('<?xml version="1.0" encoding="windows-1252"?><Tarih_Date Tarih="02.12.2026"><Currency Kod="USD"><Unit>1</Unit><ForexBuying>1</ForexBuying></Currency></Tarih_Date>')],
        [null, null, null, null]);
    $eq('tcmb kodlama: UTF-8 / ISO-8859-9 / bildirimsiz kabul', [Tk::kodlamaUygun('<?xml version="1.0" encoding="utf-8"?><a/>'),
        Tk::kodlamaUygun('<?xml version="1.0" encoding="ISO-8859-9" standalone="no"?><a/>'), Tk::kodlamaUygun('<a/>')], [true, true, true]);
    // Bugünün "yok" önbelleği: ilan aralığında (15.00–16.30) 5 dk, diğer saatlerde 30 dk
    $dcTtl = [];
    foreach (['10:00', '14:59', '15:00', '15:45', '16:29', '16:30', '22:00'] as $sa) {
        Tk::simdiAyarla($dcSaat('2026-12-02 ' . $sa));
        $dcTtl[] = Tk::bugunTtl();
    }
    $eq('tcmb bugün "yok" süresi', $dcTtl, [1800, 1800, 300, 300, 300, 1800, 1800]);
    Tk::simdiAyarla($dcSaat('2026-12-02 15:40'));
    $dcTemizle();
    $dcIstekler = [];
    Tk::istemciAyarla(static function (string $url) use ($dcFx, &$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        $b = basename($url);
        return $b !== '02122026.xml' && is_file($dcFx . $b) ? [200, (string) file_get_contents($dcFx . $b)] : [404, ''];
    });
    Tk::gun('2026-12-02');
    Tk::simdiAyarla($dcSaat('2026-12-02 15:46'));
    $dcIstekler = [];
    Tk::gun('2026-12-02');
    $eq('tcmb ilan aralığında bugünün "yok" kaydı 5 dk sonra yenilenir', $dcIstekler, ['02122026.xml']);
    // Aynı turda önceki gün ağ hatası, sonraki gün bulundu → kur uydurulmaz / atlanmaz: hata (sonraki günün kuru önbelleğe yine yazılır)
    $dcTemizle();
    Tk::istemciAyarla(static fn (string $url): array => match (basename($url)) {
        '28112026.xml' => [0, ''], '27112026.xml' => [200, (string) file_get_contents($dcFx . '27112026.xml')], default => [404, ''] });
    $r = Tk::gun('2026-11-29');
    $eq('tcmb tur içinde önceki gün ağ hatası → hata', [$r['durum'], is_array(App\Core\Cache::get('tcmbkur_g_20261127'))], ['hata', true]);
    Tk::istemciAyarla(null);
    $dcTemizle();

    // 4b. Uzun tatil zinciri, süre bütçesi, IP sınırı mesajı, negatif önbellek, tarih kilidi (denetim r1–r4; sahte saat: tur başına 3,1 sn = TCMB TLS el sıkışması)
    $dcTemizle();
    $dc2010 = '<?xml version="1.0" encoding="UTF-8"?><Tarih_Date Tarih="12.11.2010" Date="11/12/2010" Bulten_No="2010/218">'
        . '<Currency CrossOrder="0" Kod="USD" CurrencyCode="USD"><Unit>1</Unit><Isim>ABD DOLARI</Isim><ForexBuying>1.4285</ForexBuying></Currency></Tarih_Date>';
    $dcIstekler = [];
    Tk::istemciAyarla(static function (string $url) use (&$dcIstekler, $dc2010): array {
        $dcIstekler[] = substr($url, -12);
        return basename($url) === '12112010.xml' ? [200, $dc2010] : [404, ''];
    });
    Tk::saatAyarla(static fn (): float => 3.1 * Tk::$turSayisi);
    $r = Tk::gun('2010-11-21');
    $eq('tcmb r1: 9 gün dosyasız (Kurban 2010, 13–21.11) gerçek tur süresiyle 3 turda bulunur', [$r['durum'], $r['tarih'], $r['kurlar']['USD']['doviz_alis'], Tk::$turSayisi, count($dcIstekler)],
        ['ok', '2010-11-12', 1.4285, 3, 13]); // 1 + 2 + kalan 10 gün (4. tur sığmayacağı için 3. tur hepsini sorar)
    $eq('tcmb r1: 3. tur kalan günlerin hepsi', array_slice($dcIstekler, 3), ['18112010.xml', '17112010.xml', '16112010.xml', '15112010.xml', '14112010.xml',
        '13112010.xml', '12112010.xml', '11112010.xml', '10112010.xml', '09112010.xml']);
    $dcTemizle();
    Tk::saatAyarla(static fn (): float => 0.0);
    $r = Tk::gun('2010-11-21');
    $eq('tcmb r1: süre bol (anlık yanıt) → olağan tur boyutları (1, 2, 4, 6)', [$r['tarih'], Tk::$turSayisi], ['2010-11-12', 4]);
    $dcTemizle();
    Tk::saatAyarla(static fn (): float => 9.0 * Tk::$turSayisi);
    $dcIstekler = [];
    $r = Tk::gun('2010-11-21');
    $eq('tcmb r1: tur sığmıyorsa başlatılmaz, açık "süre" mesajı, kur uydurulmaz', [$r['durum'], $r['tarih'], $r['mesaj'], $dcIstekler],
        ['hata', null, Tk::MESAJ_ZAMAN, ['21112010.xml']]);
    $eq('tcmb r1: taranan "yok" gün önbellekte kalır (yeniden deneme ilerler)', is_int(App\Core\Cache::get('tcmbkur_y_20101121')), true);
    Tk::saatAyarla(null);
    // r2: IP başına geçmiş gün sınırı → ayrı durum ve doğru mesaj; bugün/dün (gecerli esası dahil) muaf
    $dcTemizle();
    Tk::istemciAyarla(static function (string $url) use ($dcFx, &$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        $f = $dcFx . basename($url);
        return is_file($f) ? [200, (string) file_get_contents($f)] : [404, ''];
    });
    Tk::ipSiniriAyarla(static fn (): bool => false);
    $dcIstekler = [];
    $r = Tk::gun('2026-11-20');
    $eq('tcmb r2: IP sınırı aşımı → "sinir", çok sorgu mesajı, ağa çıkılmaz', [$r['durum'], $r['tarih'], $r['mesaj'], $dcIstekler],
        ['sinir', null, 'Kısa sürede çok sayıda geçmiş tarih sorguladınız; bir dakika sonra yeniden deneyin.', []]);
    $eq('tcmb r2: dün (gecerli esası, sorulan gün dünden önceki) ve bugün sınırdan muaf', [Tk::gun('2026-12-01', 'gecerli')['durum'], Tk::gun('2026-12-02', 'gecerli')['durum'],
        Tk::gun('2026-12-02')['durum']], ['ok', 'ok', 'ok']);
    $eq('tcmb r2: önbellekteki geçmiş gün sınırdan etkilenmez', Tk::gun('2026-11-27')['durum'], 'ok');
    $r = Dc::sorgu(['tutar' => '100', 'tarih' => '2026-11-18', 'kaynak' => 'USD', 'hedef' => 'TRY', 'tur' => 'doviz_alis', 'esas' => 'ilan'], '2026-12-02');
    $eq('dc r2: hesapta da doğru mesaj, tarih alanında', [$r['hata'], $r['hataAlan']], [Tk::MESAJ_SINIR, 'tarih']);
    Tk::ipSiniriAyarla(null);
    // r4: ağ hatası alınan gün 60 sn negatif önbellekte (işçi her istekte TCMB'yi beklemez); süre dolunca yeniden sorulur
    $dcTemizle();
    $dcIstekler = [];
    Tk::istemciAyarla(static function (string $url) use (&$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        return [0, ''];
    });
    $dcA = [Tk::gun('2026-11-18')['durum'], count($dcIstekler)];
    $dcA[] = Tk::gun('2026-11-18')['durum'];
    $dcA[] = count($dcIstekler);
    Tk::simdiAyarla($dcSaat('2026-12-02 16:01:01'));
    Tk::gun('2026-11-18');
    $dcA[] = count($dcIstekler);
    $eq('tcmb r4: negatif önbellek (60 sn): ikinci istek ağa çıkmaz, süre dolunca yeniden sorulur', $dcA, ['hata', 1, 'hata', 1, 2]);
    Tk::simdiAyarla($dcSaat('2026-12-02 16:00'));
    $dcTemizle();
    Tk::istemciAyarla(static function (string $url) use ($dcFx, &$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        return basename($url) === '01122026.xml' ? [200, (string) file_get_contents($dcFx . '01122026.xml')] : [0, ''];
    });
    Tk::gun('2026-12-01'); // "son" kur önbellekte
    Tk::istemciAyarla(static function (string $url) use (&$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        return [0, ''];
    });
    Tk::gun('2026-12-02');
    $dcIstekler = [];
    $r = Tk::gun('2026-12-02');
    $eq('tcmb r4: negatif önbellekte bugün → önbellekteki son kur (eski), ağa çıkılmaz', [$r['durum'], $r['tarih'], $dcIstekler], ['eski', '2026-12-01', []]);
    // r4: tarih kilidi — aynı tarih için başka işçi TCMB'yi sorarken bekleyen işçi dış istek yapmaz
    $dcTemizle();
    $dcIstekler = [];
    Tk::istemciAyarla(static function (string $url) use (&$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        return [404, ''];
    });
    $dcKilit = fopen(Tk::kilitDosyasi('2026-11-17'), 'c');
    flock($dcKilit, LOCK_EX);
    $dcN = 0;
    Tk::saatAyarla(static function () use (&$dcN): float { return (float) $dcN++; });
    $r = Tk::gun('2026-11-17');
    $eq('tcmb r4: kilit süre bütçesinde açılmazsa "yogun", dış istek yok', [$r['durum'], $r['mesaj'], $dcIstekler], ['yogun', Tk::MESAJ_YOGUN, []]);
    $dcN = 0;
    Tk::saatAyarla(static function () use (&$dcN, $dcKilit): float {
        if (++$dcN === 3) { // bekleme sırasında öteki işçi sonucu yazıp kilidi bırakır
            App\Core\Cache::set('tcmbkur_g_20261117', ['tarih' => '2026-11-17', 'bulten' => '', 'trl' => false,
                'kurlar' => ['USD' => ['birim' => 1, 'isim' => 'ABD DOLARI', 'doviz_alis' => 50.1, 'doviz_satis' => null, 'efektif_alis' => null, 'efektif_satis' => null]]], 0);
            flock($dcKilit, LOCK_UN);
        }
        return 0.0;
    });
    $r = Tk::gun('2026-11-17');
    $eq('tcmb r4: kilit açılınca bekleyen işçi önbellekten okur (tek dış istek)', [$r['durum'], $r['tarih'], $dcIstekler], ['ok', '2026-11-17', []]);
    fclose($dcKilit);
    Tk::saatAyarla(null);

    // Denetim D5: aynı anda en çok ESZAMANLI_DIS (2) işçi TCMB'ye çıkar (flock yuvaları); doluysa beklemeden "yogun"
    $dcTemizle();
    $dcIstekler = [];
    Tk::istemciAyarla(static function (string $url) use ($dcFx, &$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        $f = $dcFx . basename($url);
        return is_file($f) ? [200, (string) file_get_contents($f)] : [404, ''];
    });
    $dcYuvalar = [];
    for ($i = 0; $i < Tk::ESZAMANLI_DIS; $i++) {
        $dcYuvalar[$i] = fopen(Tk::yuvaDosyasi($i), 'c');
        flock($dcYuvalar[$i], LOCK_EX);
    }
    $dcT0 = microtime(true);
    $r = Tk::gun('2026-11-16');
    $rB = Tk::gun('2026-12-02');
    $eq('D5: iki yuva doluyken (geçmiş ve bugün) beklemeden "yogun", dış istek yok', [$r['durum'], $r['mesaj'], $rB['durum'], $dcIstekler, microtime(true) - $dcT0 < 1, Tk::ESZAMANLI_DIS],
        ['yogun', Tk::MESAJ_YOGUN, 'yogun', [], true, 2]);
    flock($dcYuvalar[1], LOCK_UN);
    $r = Tk::gun('2026-12-02');
    $eq('D5: bir yuva boşalınca istek yapılır; yuva işlem sonunda bırakılır', [$r['durum'], $dcIstekler, flock($dcYuvalar[1], LOCK_EX | LOCK_NB)], ['ok', ['02122026.xml'], true]);
    foreach ($dcYuvalar as $dcY) {
        flock($dcY, LOCK_UN);
        fclose($dcY);
    }
    // D5: geçmiş günler site geneli kotanın yalnız DIS_SINIR − BUGUN_PAYI kadarını kullanır; kalan pay bugünün kuruna
    $dcTemizle();
    foreach (glob(STORAGE_PATH . Config::testCacheDir() . '/rl_*.json') ?: [] as $dcRl) {
        @unlink($dcRl);
    }
    $dcIstekler = [];
    for ($i = 0; $i < Tk::DIS_SINIR - Tk::BUGUN_PAYI; $i++) {
        App\Core\RateLimit::hit('tcmb-kur-dis-istek', Tk::DIS_SINIR, 60);
    }
    $r = Tk::gun('2026-11-27');
    $rB = Tk::gun('2026-12-02');
    $eq('D5: geçmiş gün kotası (90/dk) dolunca geçmiş tarih "yogun", bugünün kuru ayrılmış paydan alınır', [$r['durum'], $rB['durum'], $rB['tarih'], $dcIstekler,
        Tk::BUGUN_PAYI * 4 === Tk::DIS_SINIR], ['yogun', 'ok', '2026-12-02', ['02122026.xml'], true]);
    foreach (glob(STORAGE_PATH . Config::testCacheDir() . '/rl_*.json') ?: [] as $dcRl) {
        @unlink($dcRl);
    }
    Tk::istemciAyarla(null);
    $dcTemizle();

    // 5. Hesap (sorgu: JS kapalı yol; test kipi fikstür klasöründen okur)
    Tk::simdiAyarla($dcSaat('2026-12-02 16:00'));
    $dcS = static fn (array $q): array => Dc::sorgu($q + ['tarih' => '2026-12-02', 'kaynak' => 'USD', 'hedef' => 'TRY', 'tur' => 'doviz_alis', 'esas' => 'ilan'], '2026-12-02');
    $r = $dcS(['tutar' => '1.000']);
    $near('dc örnek 1: 1.000 USD → TL (02.12.2026 döviz alış)', [$r['sonuc']['tl_tutari'], $r['sonuc']['sonuc'], $r['sonuc']['capraz_kur'], $r['sonuc']['ters_kur']], [50767.70, 50767.70, 50.7677, 0.019698], 0.0000001);
    $r = $dcS(['tutar' => '500', 'kaynak' => 'EUR', 'hedef' => 'USD', 'tarih' => '2025-12-31']);
    $near('dc örnek 2: 500 EUR → USD (31.12.2025 ilan)', [$r['sonuc']['tl_tutari'], $r['sonuc']['sonuc'], $r['sonuc']['capraz_kur'], $r['sonuc']['ters_kur']], [25142.95, 586.83, 1.173651, 0.852042], 0.0000001);
    $r = $dcS(['tutar' => '10.000', 'kaynak' => 'JPY']);
    $near('dc örnek 3: 10.000 JPY (100 birim)', [$r['sonuc']['tl_tutari'], $r['f']['kaynak_birim']], [3142.98, 100]);
    $r = $dcS(['tutar' => '1.000', 'tarih' => '2026-11-29']);
    $near('dc örnek 4: hafta sonu → 27.11.2026', [$r['sonuc']['tl_tutari'], $r['gun']['tarih'] === '2026-11-27' ? 1 : 0], [50604.40, 1]);
    $r = $dcS(['tutar' => '1.000', 'tarih' => '2025-12-31', 'esas' => 'gecerli']);
    $near('dc geçerli kur: 31.12.2025 → 42,8623', [$r['sonuc']['tl_tutari'], $r['gun']['tarih'] === '2025-12-30' ? 1 : 0], [42862.30, 1]);
    $r = $dcS(['tutar' => '100.000', 'kaynak' => 'TRY', 'hedef' => 'USD', 'tur' => 'doviz_satis']);
    $near('dc TL → USD döviz satış', [$r['sonuc']['sonuc'], $r['sonuc']['ters_kur']], [1966.21, 50.8592]);
    $r = $dcS(['tutar' => '1.000.000', 'tarih' => '2004-12-31']);
    $near('dc 2004 TRL kuru bugünkü TL ile', [$r['sonuc']['tl_tutari'], count($r['gun']['notlar'])], [1336300.0, 1]);
    $r = $dcS(['tutar' => '100', 'kaynak' => 'USD', 'hedef' => 'USD', 'tur' => 'efektif_satis']);
    $near('dc aynı döviz', [$r['sonuc']['sonuc'], $r['sonuc']['capraz_kur']], [100, 1]);
    Tk::istemciAyarla(static fn (string $url): array => [0, '']);
    Tk::$istekSayisi = 0;
    $r = $dcS(['tutar' => '250', 'kaynak' => 'TRY', 'hedef' => 'TRY']);
    $near('dc TL → TL: kur gerekmez, ağa çıkılmaz', [$r['sonuc']['sonuc'], $r['gun'] === null ? 1 : 0, Tk::$istekSayisi], [250, 1, 0]);
    $r = $dcS(['tutar' => '250', 'tarih' => '2026-11-18']);
    $eq('dc kur alınamazsa hesap yok, hata tarih alanında', [$r['sonuc'], $r['hata'], $r['hataAlan']],
        [null, 'TCMB kurları şu an alınamadı. Lütfen biraz sonra yeniden deneyin; kur tahmin edilmez.', 'tarih']);
    Tk::istemciAyarla(null);
    // Hatalar ve alanları
    $dcH = static fn (array $q): array => [$dcS($q)['hata'], $dcS($q)['hataAlan']];
    $eq('dc hata: tutar boş', $dcH(['tutar' => '']), ['Çevrilecek tutarı girin; 0\'dan büyük olmalı.', 'tutar']);
    $eq('dc hata: tutar sıfır', $dcH(['tutar' => '0']), ['Çevrilecek tutarı girin; 0\'dan büyük olmalı.', 'tutar']);
    $eq('dc hata: tutar metin', $dcH(['tutar' => 'abc'])[1], 'tutar');
    $eq('dc hata: tutar çok büyük', $dcH(['tutar' => '2.000.000.000.000'])[1], 'tutar');
    $eq('dc hata: gelecek tarih', $dcH(['tutar' => '1', 'tarih' => '2026-12-03']), ['Gelecek tarihin kuru yoktur; bugün ya da daha eski bir tarih seçin.', 'tarih']);
    $eq('dc hata: 1996 öncesi', $dcH(['tutar' => '1', 'tarih' => '1995-12-29'])[1], 'tarih');
    $eq('dc hata: XDR efektif yok', $dcH(['tutar' => '10', 'kaynak' => 'XDR', 'tur' => 'efektif_alis']),
        ['TCMB, 02.12.2026 tarihinde Özel çekme hakkı (SDR) için efektif alış kuru ilan etmedi; başka bir kur türü seçin.', 'tur']);
    $eq('dc hata: hedefte XDR satış yok', $dcH(['tutar' => '10', 'kaynak' => 'TRY', 'hedef' => 'XDR', 'tur' => 'doviz_satis'])[1], 'tur');
    $eq('dc hata: 2004 listesinde AZN yok', $dcH(['tutar' => '10', 'kaynak' => 'AZN', 'tarih' => '2004-12-31']), ['31.12.2004 tarihli TCMB listesinde Azerbaycan manatı (AZN) yok.', 'kaynak']);
    $eq('dc hata: hedef listede yok', $dcH(['tutar' => '10', 'kaynak' => 'TRY', 'hedef' => 'KZT', 'tarih' => '2004-12-31'])[1], 'hedef');
    $eq('dc girdisiz açılış: kur çekilmez', [Dc::sorgu([], '2026-12-02')['sonuc'], Dc::sorgu([], '2026-12-02')['hata'], Dc::sorgu([], '2026-12-02')['gun'], Dc::sorgu([], '2026-12-02')['in']['tarih']],
        [null, null, null, '2026-12-02']);
    $eq('dc seçim dışı değerler varsayılana', Dc::girdi(['kaynak' => 'XXX', 'hedef' => '<b>', 'tur' => 'x', 'esas' => 'y', 'tarih' => '2026-01-05', 'tutar' => ' 5 '], '2026-12-02'),
        ['tarih' => '2026-01-05', 'esas' => 'ilan', 'tutar' => '5', 'kaynak' => 'USD', 'hedef' => 'TRY', 'tur' => 'doviz_alis']);
    $eq('dc kod(): yedek hesap mesaj sırası', [$err(static fn () => Dc::kod(['tutar' => 0.0, 'kaynak_kur' => 0.0, 'kaynak_birim' => 1.0, 'hedef_kur' => 1.0, 'hedef_birim' => 1.0])),
        $err(static fn () => Dc::kod(['tutar' => 1.0, 'kaynak_kur' => 1.0, 'kaynak_birim' => 1.0, 'hedef_kur' => 1e6 + 1, 'hedef_birim' => 1.0]))],
        ['Çevrilecek tutarı girin; 0\'dan büyük olmalı.', 'Hedef döviz için geçerli bir TCMB kuru yok.']);

    // 6. Döviz değerleme kipi: TCMB kurunu doldur (fikstür; 31.12.2025 → 30.12.2025 ilanı)
    $ddQ = ['degerleme' => '2025-12-31', 'kayit_turu' => 'tl', 'tur' => ['banka', 'alacak', 'borc', 'kredi', 'kasa', 'banka', 'banka'],
        'doviz' => ['USD', 'EUR', 'USD', 'EUR', 'USD', 'Diğer', 'GBP'], 'tutar' => ['20.000', '15.000', '30.000', '40.000', '', '100', ''],
        'kayit' => ['830.000', '735.000', '1.290.000', '1.880.000', '', '5.000', ''], 'kur' => ['', '', '1', '', '', '', '']];
    $d = Dd::tcmbDoldur($ddQ, '2025-12-31');
    $eq('dd kip: kurlar dolduruldu (boş satırlar ve Diğer dokunulmaz, mevcut kur üzerine yazılır)', $d['q']['kur'], ['42,8623', '50,4532', '42,8623', '50,4532', '', '', '']);
    $eq('dd kip: not (yıl sonu: tebliğ tek kur)', $d['not'], '31.12.2025 günü geçerli TCMB kurları (30.12.2025 tarihinde ilan edilen) ile 4 satırın değerleme kuru dolduruldu: '
        . 'yıl sonu değerlemesinde Bakanlık tebliğinin listesindeki tek kur (TCMB döviz alış) kasa dahil tüm satırlara yazıldı (yıl sonu VUK Genel Tebliği; 2025 için 590 Sıra No.lu Tebliğ md. 3). '
        . '1 satırın kurunu elle girin ("Diğer" döviz ya da TCMB listesinde yok).');
    // Diğer satırını çıkarıp içerik örneğiyle birebir (590 s. VUK GT kurları)
    $ddQ2 = $ddQ;
    foreach (['tur', 'doviz', 'tutar', 'kayit', 'kur'] as $k) {
        $ddQ2[$k] = array_slice($ddQ2[$k], 0, 4);
    }
    $s = Dd::sorgu(Dd::tcmbDoldur($ddQ2, '2025-12-31')['q'], '2025-12-31')['sonuc'];
    $near('dd kip: içerik örneği (gelir 53.175, gider 138.128, net −84.953)', [$s['gelir'], $s['gider'], $s['net']], [53175, 138128, -84953]);
    // Yıl sonu (31.12.2025): 590 s. VUK GT md. 3 — ek listedeki tek kur (USD 42,8623 = TCMB 30.12.2025 döviz alış) kasaya da; efektif alış (42,8323) DEĞİL
    $d = Dd::tcmbDoldur(['degerleme' => '2025-12-31', 'tur' => ['kasa', 'kasa'], 'doviz' => ['USD', 'EUR'], 'tutar' => ['10', '10'], 'kayit' => ['', ''], 'kur' => ['', '']], '2025-12-31');
    $eq('dd kip: 31.12.2025 kasada tebliğ kuru (USD 42,8623, EUR 50,4532)', $d['q']['kur'], ['42,8623', '50,4532']);
    // Yıl sonu dışı (md. 4, Bakanlık kur ilan etmedi): kasada efektif alış — 02.12.2026 geçerli = 01.12.2026 ilanı
    $dcFx01 = Tk::ayristir((string) file_get_contents($dcFx . '01122026.xml'), '2026-12-01');
    $d = Dd::tcmbDoldur(['degerleme' => '2026-12-02', 'tur' => ['kasa', 'banka'], 'doviz' => ['USD', 'USD'], 'tutar' => ['10', '10'], 'kayit' => ['', ''], 'kur' => ['', '']], '2025-12-31');
    $eq('dd kip: yıl sonu dışında kasada efektif alış, bankada döviz alış', $d['q']['kur'],
        [App\Core\Num::format($dcFx01['kurlar']['USD']['efektif_alis'], 6), App\Core\Num::format($dcFx01['kurlar']['USD']['doviz_alis'], 6)]);
    $eq('dd kip: yıl sonu dışında not (mevcut metin)', str_ends_with((string) $d['not'], 'kasa satırlarında efektif alış, diğerlerinde döviz alış kuru.'), true);
    $eq('dd yilSonuMu', [Dd::yilSonuMu('2025-12-31'), Dd::yilSonuMu('2026-12-30'), Dd::yilSonuMu('2026-09-30'), Dd::yilSonuMu('31.12.2025')], [true, false, false, false]);
    $eq('dd kip: değerleme günü pazar (29.11.2026) → 27.11.2026 ilanı', Dd::tcmbDoldur(['degerleme' => '2026-11-29', 'tur' => ['banka'], 'doviz' => ['USD'], 'tutar' => ['1'], 'kayit' => [''], 'kur' => ['']],
        '2025-12-31')['q']['kur'], ['50,6044']);
    $eq('dd kip: satır yok', Dd::tcmbDoldur(['degerleme' => '2025-12-31', 'tutar' => ['', ''], 'kur' => ['1', '']], '2025-12-31')['hata'],
        'Doldurulacak satır yok: önce döviz tutarını ya da kayıtlı değeri girin.');
    $eq('dd kip: gelecek tarih', Dd::tcmbDoldur(['degerleme' => '2026-12-31', 'tutar' => ['1']], '2026-12-31')['hata'],
        'Değerleme günü: Gelecek tarihin kuru yoktur; bugün ya da daha eski bir tarih seçin.');
    $d = Dd::tcmbDoldur(['degerleme' => '2026-11-10', 'tur' => ['banka'], 'doviz' => ['USD'], 'tutar' => ['1'], 'kayit' => [''], 'kur' => ['41,00']], '2025-12-31',
        static fn (string $t): array => ['durum' => 'hata', 'tarih' => null, 'kurlar' => [], 'notlar' => [], 'mesaj' => 'TCMB kurları şu an alınamadı. Lütfen biraz sonra yeniden deneyin; kur tahmin edilmez.']);
    $eq('dd kip: kur alınamazsa satırlara dokunulmaz', [$d['q']['kur'], $d['hata']], [['41,00'], 'TCMB kurları şu an alınamadı. Lütfen biraz sonra yeniden deneyin; kur tahmin edilmez.']);
    $d = Dd::tcmbDoldur(['degerleme' => '2026-12-02', 'tur' => ['banka'], 'doviz' => ['USD'], 'tutar' => ['1'], 'kayit' => [''], 'kur' => ['']], '2025-12-31',
        static fn (string $t): array => ['durum' => 'eski', 'tarih' => '2026-12-01', 'kurlar' => ['USD' => ['birim' => 1, 'doviz_alis' => 50.0, 'efektif_alis' => 49.0]],
            'notlar' => ['TCMB\'ye şu an ulaşılamadı. Önbellek.'], 'mesaj' => null]);
    $eq('dd kip: önbellekteki son kur uyarısı nota eklenir', [$d['q']['kur'], str_starts_with((string) $d['not'], 'TCMB\'ye şu an ulaşılamadı.')], [['50'], true]);
    // Dış denetim F1: kalıcı son kur yedeği — Cache::clear'dan etkilenmez, geri gitmez, bozuk dosyada null, cron son kontrolü yazar
    $dcTemizle();
    Tk::simdiAyarla($dcSaat('2026-12-02 16:00'));
    Tk::istemciAyarla(null); // fikstür
    $eq('F1 yedek: başlangıçta yok → sayfa() eski davranış (gun, fikstürden ok)', [Tk::yedek(), Tk::sayfa()['durum']], [null, 'ok']);
    // Önceki bir ziyaretçi isteğinin ağ hatası bugünü 60 sn negatif önbelleğe almış olsun: cron bunu yok sayar, tam bütçeyle dener
    \App\Core\Cache::set('tcmbkur_h_20261202', Tk::simdi() + Tk::NEGATIF_TTL, Tk::NEGATIF_TTL);
    $eq('F1 yedek: onceden() (bakım cron) negatif önbelleğe takılmadan bugünün ilanını doğrular → yedek 02.12.2026, son kontrol = şimdi', [Tk::onceden()['ilan'], Tk::yedek()['tablo']['tarih'],
        Tk::yedek()['kontrol']], ['ok', '2026-12-02', $dcSaat('2026-12-02 16:00')]);
    \App\Core\Cache::clear();
    $dcIstekler = [];
    Tk::istemciAyarla(static function (string $url) use (&$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        return [0, ''];
    });
    $r = Tk::gun('2026-12-02');
    $eq('F1 yedek: Cache::clear sonrası TCMB yok → yedekteki son kur (eski, tarihli uyarı)', [Tk::yedek()['tablo']['tarih'], $r['durum'], $r['tarih'],
        str_contains($r['notlar'][0], '(02.12.2026 tarihli)'), $r['kurlar']['USD']['doviz_alis']], ['2026-12-02', 'eski', '2026-12-02', true, 50.7677]);
    Tk::istemciAyarla(null);
    Tk::gun('2026-11-27'); // daha eski tablo yedeği geri götürmez
    $eq('F1 yedek: eski tarihli başarılı çekim yedeği değiştirmez', [Tk::yedek()['tablo']['tarih'], Tk::yedek()['kontrol']], ['2026-12-02', $dcSaat('2026-12-02 16:00')]);
    $dcIstekler = [];
    Tk::istemciAyarla(static function (string $url) use (&$dcIstekler): array {
        $dcIstekler[] = substr($url, -12);
        return [0, ''];
    });
    Tk::simdiAyarla($dcSaat('2026-12-02 17:00'));
    $r = Tk::sayfa();
    $eq('F1 sayfa: taze yedek → ok, yalnız son kontrol notu, ağ yok', [$r['durum'], $r['notlar'], $dcIstekler],
        ['ok', ['Kurlar TCMB\'den saatte bir alınır; son kontrol 02.12.2026 16:00.'], []]);
    Tk::simdiAyarla($dcSaat('2026-12-04 09:00'));
    $r = Tk::sayfa();
    $eq('F1 sayfa: bayat yedek (cron ulaşamıyor) → eski + tarihli uyarı', [$r['durum'], $r['tarih'], $r['notlar']], ['eski', '2026-12-02',
        ['TCMB\'den güncel kur alınamadı (son başarılı kontrol 02.12.2026 16:00). Son başarılı kur tablosu (02.12.2026 tarihli) gösteriliyor; bu tarihten sonra yeni kur ilan edilmiş olabilir.']]);
    file_put_contents(Tk::yedekDosyasi(), '{bozuk');
    $eq('F1 yedek: bozuk dosya → null (sayfa eski davranışa döner)', Tk::yedek(), null);
    file_put_contents(Tk::yedekDosyasi(), json_encode(['tablo' => ['tarih' => '2026-12-02', 'kurlar' => []], 'kontrol' => 1]));
    $eq('F1 yedek: kursuz tablo → null', Tk::yedek(), null);
    $eq('F1 sayfa: yedek kipinde hiç TCMB isteği yok', $dcIstekler, []);
    @unlink(Tk::yedekDosyasi());
    Tk::istemciAyarla(null);
    // Kontrol anı olmayan yedek (doğrulanmamış çekim): bayat sayılır, saat bilgisi yazılmaz
    Tk::simdiAyarla($dcSaat('2026-12-02 16:00'));
    \App\Core\Cache::clear();
    Tk::gun('2026-12-01');
    $r = Tk::sayfa();
    $eq('F1 sayfa: kontrol anı yok (yalnız geçmiş tarih çekimi) → eski, saatsiz uyarı', [Tk::yedek()['kontrol'], $r['durum'], $r['tarih'], str_starts_with($r['notlar'][0], 'TCMB\'den güncel kur alınamadı. Son başarılı kur tablosu (01.12.2026 tarihli)')],
        [0, 'eski', '2026-12-01', true]);
    // Önbellekten yanıtlanan her istekte yedek yeniden yazılmaz: aynı tablo için son kontrol en çok YEDEK_YAZ_ARALIGI'nda bir ilerler
    Tk::gun('2026-12-02');
    $dcK1 = Tk::yedek()['kontrol'];
    Tk::simdiAyarla($dcSaat('2026-12-02 16:03'));
    Tk::gun('2026-12-02');
    $dcK2 = Tk::yedek()['kontrol'];
    Tk::simdiAyarla($dcSaat('2026-12-02 16:06'));
    Tk::gun('2026-12-02');
    $eq('F1 yedek: son kontrol yazımı seyreltilir (16:00 → 16:03\'te aynı → 16:06\'da ilerler)', [$dcK1, $dcK2, Tk::yedek()['kontrol']],
        [$dcSaat('2026-12-02 16:00'), $dcSaat('2026-12-02 16:00'), $dcSaat('2026-12-02 16:06')]);
    $dcTemizle();
    // Kip kapalıyken (tcmb verilmeden) mevcut davranış: sorgu kurları değiştirmez
    $eq('dd kip kapalı: sorgu girilen kurla', Dd::sorgu(['degerleme' => '2025-12-31', 'kayit_turu' => 'kur', 'tur' => ['borc'], 'doviz' => ['USD'], 'tutar' => ['1.000'], 'kayit' => ['40'], 'kur' => ['42']], '2025-12-31')['sonuc']['gider'], 2000.0);
} finally {
    Tk::istemciAyarla(null);
    Tk::simdiAyarla(null);
    Tk::saatAyarla(null);
    Tk::ipSiniriAyarla(null);
    $dcTemizle();
}
