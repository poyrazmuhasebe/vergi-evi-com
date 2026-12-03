<?php
declare(strict_types=1);

/**
 * e-Arşiv hesaplama/payload testleri (mobil uygulamanın test vakalarıyla, docs/E_ARSIV_ANALIZ.md §4.4 ve §3.3).
 * Çalıştır: php -c dev/php-dev.ini dev/test-earsiv.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
// MySQL/MariaDB: ayrı test veritabanı (config.php → db.test_name), her koşuda şema + başlangıç verisiyle kurulur.
require __DIR__ . '/test-db.php';

use App\Tools\Earsiv\GibClient;
use App\Tools\Earsiv\Invoice;
use App\Tools\Earsiv\SmsResult;
use App\Tools\Earsiv\Validator;
use App\Tools\Earsiv\MockTransport;

$fail = 0;
$ok = 0;
$eq = static function (string $name, mixed $got, mixed $exp) use (&$fail, &$ok): void {
    if ($got === $exp) {
        $ok++;
        return;
    }
    $fail++;
    echo "HATA: {$name}\n  beklenen: " . var_export($exp, true) . "\n  gelen:    " . var_export($got, true) . "\n";
};
$near = static fn (float $a, float $b) => abs($a - $b) < 1e-9;

// §4.4 vaka 1
$l = Invoice::line(10, 100, 10, 20, null);
$eq('vaka1 brut', $l['brut'], 1000.0); $eq('vaka1 isk', $l['iskonto'], 100.0); $eq('vaka1 net', $l['net'], 900.0); $eq('vaka1 kdv', $l['kdv'], 180.0); $eq('vaka1 tev', $l['tevkifatOrani'], null);
// vaka 2: "2,5" × 40, KDV 10
$l = Invoice::line(Validator::number('2,5'), 40, 0, 10, null);
$eq('vaka2 net', $l['net'], 100.0); $eq('vaka2 kdv', $l['kdv'], 10.0);
// vaka 3: 1 × 1000, KDV 20, 603
$l = Invoice::line(1, 1000, 0, 20, '603');
$eq('vaka3 oran', $l['tevkifatOrani'], 7); $eq('vaka3 kdv', $l['kdv'], 200.0); $eq('vaka3 tev', $near($l['tevkifat'], 140.0), true);
// vaka 4: kodsuz / 999
$eq('vaka4 999', Invoice::line(1, 1000, 0, 20, '999')['tevkifatOrani'], null);
// vaka 5: toplamlar
$t = Invoice::totals([Invoice::line(1, 1000, 0, 20, '603'), Invoice::line(2, 50, 0, 10, null)]);
$eq('vaka5 mh', $t['malHizmet'], 1100.0); $eq('vaka5 kdv', $t['kdv'], 210.0); $eq('vaka5 tabi', $t['tevkifataTabi'], 1000.0);
$eq('vaka5 tabikdv', $t['tevkifataTabiKdv'], 200.0); $eq('vaka5 tev', $near($t['tevkifat'], 140.0), true);
$eq('vaka5 dahil', $t['vergilerDahil'], 1310.0); $eq('vaka5 oden', $near($t['odenecek'], 1170.0), true); $eq('vaka5 var', $t['tevkifatVar'], true);

// parseNumara
foreach (['10' => 10.0, '10,5' => 10.5, '10.5' => 10.5, ' 7 ' => 7.0, '3,' => 3.0, ',5' => 0.5, '0' => 0.0] as $in => $exp) {
    $eq("sayı {$in}", Validator::number($in), $exp);
}
foreach (['0x10', '0b11', '0o7', '1e3', '1E3', '-5', '+5', 'abc', '', ' ', '1.2.3', '1,2,3', 'Infinity', 'NaN', '1 000'] as $bad) {
    $eq("geçersiz sayı {$bad}", Validator::number($bad), null);
}
// VKN/TCKN
foreach (['1460415308', '8590921777', '10000000146'] as $v) { $eq("geçerli {$v}", Validator::vknTckn($v), true); }
foreach (['10000000147', '00000000000', '146041530a', '146041530', '1460415309'] as $v) { $eq("geçersiz {$v}", Validator::vknTckn($v), false); }
// tutar biçimi
foreach ([[10.0, '10'], [10.5, '10.5'], [10.256, '10.26'], [0.0, '0'], [8750.0, '8750']] as [$n, $s]) { $eq("amount {$n}", Invoice::amount($n), $s); }

// §3.3 tam payload (tarih bugüne yakın seçilir; ileri tarih reddedildiği için)
$date = (new DateTimeImmutable('today'))->format('d/m/Y');
$b = Invoice::build([
    'faturaUuid' => 'f4679cd4-a730-4f48-ba25-4aa36485a21b', 'belgeNumarasi' => 'GIB2026000000010',
    'faturaTarihi' => $date, 'saat' => '11:33:39', 'paraBirimi' => 'TRY', 'faturaTipi' => 'SATIS',
    'vknTckn' => '10000000146', 'ad' => 'ALİ', 'soyad' => 'YILMAZ', 'vergiDairesi' => 'ESENLER VERGİ DAİRESİ MÜD.',
    'ulke' => 'Türkiye', 'adres' => 'Örnek Cad. No 1', 'il' => 'İstanbul', 'ilce' => 'esenler', 'not' => '1',
    'kalemler' => [['ad' => 'KİRALAMA', 'miktar' => '7', 'birim' => 'DAY', 'birimFiyat' => '1250', 'iskontoOrani' => '0', 'kdvOrani' => '20']],
]);
$p = $b['payload'];
$exp = json_decode(<<<'JSON'
{"faturaUuid":"f4679cd4-a730-4f48-ba25-4aa36485a21b","belgeNumarasi":"GIB2026000000010","faturaTarihi":"__D__","saat":"11:33:39","paraBirimi":"TRY","dovzTLkur":"0","faturaTipi":"SATIS","hangiTip":"5000/30000","vknTckn":"10000000146","aliciUnvan":"","aliciAdi":"ALİ","aliciSoyadi":"YILMAZ","binaAdi":"","binaNo":"","kapiNo":"","kasabaKoy":"","vergiDairesi":"ESENLER VERGİ DAİRESİ MÜD.","ulke":"Türkiye","bulvarcaddesokak":"Örnek Cad. No 1","mahalleSemtIlce":"esenler","sehir":"İstanbul","postaKodu":"","tel":"","fax":"","eposta":"","websitesi":"","irsaliyeNumarasi":"","irsaliyeTarihi":"","iadeTable":[],"ihracKayitliKarsiBelgeNo":"","yatirimTesvikNumarasi":"","yatirimTesvikTarihi":"__D__","kdvOranKontrolMuafiyeti":false,"vergiCesidi":" ","malHizmetTable":[{"malHizmet":"KİRALAMA","miktar":7,"birim":"DAY","birimFiyat":"1250","fiyat":"8750","iskontoOrani":0,"iskontoTutari":"0","iskontoNedeni":"","malHizmetTutari":"8750","kdvOrani":"20","vergiOrani":0,"kdvTutari":"1750","vergininKdvTutari":"0","ozelMatrahTutari":"0","hesaplananotvtevkifatakatkisi":"0"}],"tip":"İskonto","matrah":"8750","malhizmetToplamTutari":"8750","toplamIskonto":"0","hesaplanankdv":"1750","vergilerToplami":"1750","vergilerDahilToplamTutar":"10500","odenecekTutar":"10500","not":"1","siparisNumarasi":"","siparisTarihi":"","fisNo":"","fisTarihi":"","fisSaati":" ","fisTipi":" ","zRaporNo":"","okcSeriNo":""}
JSON, true);
$exp['faturaTarihi'] = $exp['yatirimTesvikTarihi'] = $date;
// GİB'e giden JSON'u karşılaştır (sayı türleri dahil)
$client = new GibClient('x', null, static function ($ep, $form) use (&$sent) { $sent = $form; return ['status' => 200, 'body' => '{"data":"ok"}']; });
$client->dispatch('EARSIV_PORTAL_FATURA_OLUSTUR', 'RG_BASITFATURA', $p, 't');
$eq('§3.3 jp birebir', $sent['jp'], json_encode($exp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$eq('callid var', (bool) preg_match('/^[a-z0-9]+-\d$/', $sent['callid']), true);
$client->dispatch('X', 'Y', new stdClass(), 't');
$eq('boş jp {}', $sent['jp'], '{}');

// Tevkifatlı örnek
$b = Invoice::build([
    'faturaTarihi' => $date, 'saat' => '10:00:00', 'paraBirimi' => 'TRY', 'faturaTipi' => 'TEVKIFAT',
    'vknTckn' => '1460415308', 'unvan' => 'ABC LTD', 'ulke' => 'Türkiye', 'adres' => 'x',
    'kalemler' => [['ad' => 'Bakım', 'miktar' => '1', 'birim' => 'C62', 'birimFiyat' => '1000', 'iskontoOrani' => '0', 'kdvOrani' => '20', 'tevkifatKodu' => '603']],
]);
$p = $b['payload'];
$eq('tev vergiCesidi', $p['vergiCesidi'], 'V9015');
$eq('tev kalem kod', $p['malHizmetTable'][0]['tevkifatKodu'], '603');
$eq('tev kalem oran', $p['malHizmetTable'][0]['V9015Orani'], 70);
$eq('tev kalem tutar', $p['malHizmetTable'][0]['V9015Tutari'], '140');
$eq('tev odenecek', $p['odenecekTutar'], '1060');
$eq('tev dahil', $p['vergilerDahilToplamTutar'], '1200');
$eq('tev tabi', [$p['tevkifataTabiIslemTutar'], $p['tevkifataTabiIslemKdv'], $p['hesaplananV9015']], ['1000', '200', '140']);

// Hata vakaları
$err = static function (array $f): string { try { Invoice::build($f); return ''; } catch (InvalidArgumentException $e) { return $e->getMessage(); } };
$baseF = ['faturaTarihi' => $date, 'faturaTipi' => 'SATIS', 'paraBirimi' => 'TRY', 'vknTckn' => '1460415308', 'unvan' => 'A', 'ulke' => 'Türkiye', 'adres' => 'x'];
$eq('iskonto 101', $err($baseF + ['kalemler' => [['ad' => 'a', 'miktar' => '1', 'birimFiyat' => '1', 'iskontoOrani' => '101', 'kdvOrani' => '20', 'birim' => 'C62']]]), '1. kalem: İskonto oranı 0 ile 100 arasında olmalıdır.');
$eq('miktar 1e3', $err($baseF + ['kalemler' => [['ad' => 'a', 'miktar' => '1e3', 'birimFiyat' => '1', 'kdvOrani' => '20', 'birim' => 'C62']]]), '1. kalem: Miktar geçerli bir sayı olmalıdır (yalnızca rakam ve virgül/nokta).');
$eq('satış+tevkifat', str_contains($err($baseF + ['kalemler' => [['ad' => 'a', 'miktar' => '1', 'birimFiyat' => '1', 'kdvOrani' => '20', 'birim' => 'C62', 'tevkifatKodu' => '603']]]), 'TEVKİFAT'), true);

// SMS yanıt yorumu
$eq('sms ok', SmsResult::interpret(['msg' => 'SMS şifreniz doğrulandı, işlem başarılı.'])['durum'], 'basarili');
$eq('sms fail', SmsResult::interpret('Girilen şifre hatalı')['durum'], 'basarisiz');
$eq('sms başarısız', SmsResult::interpret('İşlem başarısız')['durum'], 'basarisiz');
$eq('sms belirsiz', SmsResult::interpret(['x' => 1])['durum'], 'belirsiz');

// Tarih aralığı
$eq('aralık aynı ay', Validator::range('29/08/2026', '02/09/2026') !== null, true);
$eq('aralık 8 gün', Validator::range('01/09/2026', '08/09/2026') !== null, true);
$eq('aralık 7 gün', Validator::range('01/09/2026', '07/09/2026'), null);

// Login yanıt biçimleri
$login = static function (string $body, int $st = 200) { $c = new GibClient('x', null, static fn () => ['status' => $st, 'body' => $body]); try { return $c->login('u', 'p'); } catch (App\Tools\Earsiv\GibException $e) { return 'E:' . $e->getMessage(); } };
$eq('login obj', $login('{"token":"abc123DEF"}'), 'abc123DEF');
$eq('login str', $login('"xyz789"'), 'xyz789');
$eq('login hata', $login('{"error":"1","messages":[{"type":"4","text":"Kullanıcı adı veya şifre hatalı."}]}'), 'E:Kullanıcı adı veya şifre hatalı.');
$eq('login html', str_starts_with($login('<html>bakım</html>'), 'E:'), true);
$eq('login 503', str_contains($login('', 503), 'HTTP 503'), true);

// Oturum hatası tespiti
$c = new GibClient('x', null, static fn () => ['status' => 200, 'body' => '{"error":"1","messages":[{"text":"Oturum sonlandırılmıştır, tekrar giriş yapınız."}]}']);
try { $c->listDrafts('t', '01/09/2026', '01/09/2026'); $eq('oturum hatası', false, true); } catch (App\Tools\Earsiv\GibException $e) { $eq('oturum hatası', $e->sessionError, true); }
$c = new GibClient('x', null, static fn () => ['status' => 200, 'body' => '{"error":"1","messages":[{"text":"Bu işlem için yetkiniz yok."}]}']);
try { $c->listDrafts('t', '01/09/2026', '01/09/2026'); } catch (App\Tools\Earsiv\GibException $e) { $eq('yetki ≠ oturum', $e->sessionError, false); }

// Şifreli GİB çerez kabı (readJar/writeJar): gidiş-dönüş, diskte düz metin yok, yanlış/eksik anahtarla boş
$rd = (new ReflectionMethod(GibClient::class, 'readJar'))->getClosure(null);
$wr = (new ReflectionMethod(GibClient::class, 'writeJar'))->getClosure(null);
$jarPath = STORAGE_PATH . '/sessions/gib_test_' . bin2hex(random_bytes(8)) . '.txt';
$jarLines = [
    "#HttpOnly_earsivportaltest.efatura.gov.tr\tFALSE\t/\tTRUE\t0\tJSESSIONID\tABCDEF0123456789",
    "earsivportaltest.efatura.gov.tr\tFALSE\t/\tTRUE\t0\tTS01abcd\t01ffeeddccbbaa",
];
$cookieBak = $_COOKIE['MA_K'] ?? null;
$_COOKIE['MA_K'] = str_repeat('a1', 32);
$wr($jarPath, $jarLines);
$diskJar = (string) @file_get_contents($jarPath);
$eq('kap şifreli (düz çerez yok)', $diskJar !== '' && !str_contains($diskJar, 'JSESSIONID') && !str_contains($diskJar, "\t"), true);
$eq('kap gidiş-dönüş', $rd($jarPath), $jarLines);
$wr($jarPath, $jarLines);
$eq('kap değişmeden yeniden yazılmaz', (string) @file_get_contents($jarPath), $diskJar);
$_COOKIE['MA_K'] = str_repeat('b2', 32);
$eq('kap yanlış anahtarla boş', $rd($jarPath), []);
unset($_COOKIE['MA_K']);
$eq('kap anahtarsız boş', $rd($jarPath), []);
file_put_contents($jarPath, implode("\n", $jarLines) . "\n");
$_COOKIE['MA_K'] = str_repeat('a1', 32);
$eq('eski düz metin kap yok sayılır', $rd($jarPath), []);
$wr($jarPath, []);
$eq('boş kap düz metni temizler', (string) @file_get_contents($jarPath), '');
@unlink($jarPath);
if ($cookieBak === null) { unset($_COOKIE['MA_K']); } else { $_COOKIE['MA_K'] = $cookieBak; }

echo "\n{$ok} başarılı, {$fail} hatalı\n";
exit($fail > 0 ? 1 : 0);
