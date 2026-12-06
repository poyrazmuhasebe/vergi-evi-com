<?php
declare(strict_types=1);

/**
 * Ziyaretçi v2 — Z2 dalga 1 (ziyaret modeli, kanal, iç Referer bağlama, sayım tanımı, iç trafik VE_IC, bot puanı, IP/UA maskeleme,
 * geçmişi yeniden hesaplama, yedek hariç tutma, gölge çizim koruması). Fikstürler yalnız belgelenmiş örnek adresler kullanır
 * (192.0.2.x, 198.51.100.x, 203.0.113.x, 2001:db8::). dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Core\Backup;
use App\Core\Config;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Ziyaretci\BotPuani;
use App\Core\Ziyaretci\Cozumleyici;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\IcTrafik;
use App\Core\Ziyaretci\Kayit;
use App\Core\Ziyaretci\Kimlik;
use App\Core\Ziyaretci\Oturum;
use App\Core\Ziyaretci\Rapor;

$zoChrome = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
$zoChrome2 = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.6778.86 Safari/537.36';
$zoFirefox = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0';
$zoIphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
$zoGbot = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';

// ---------- 1) Kimlik: UA-ailesi, dil, IP-anahtarı, maskeleme ----------
$eq('ziyaret kimlik: UA-ailesi (ana sürüm; küçük sürüm bölmez), bot, boş', [Kimlik::aile($zoChrome), Kimlik::aile($zoChrome2) === Kimlik::aile($zoChrome),
    Kimlik::aile($zoFirefox), Kimlik::aile($zoIphone), Kimlik::aile($zoGbot), Kimlik::aile('')],
    ['Chrome 131|Windows|masaustu', true, 'Firefox 133|Windows|masaustu', 'Safari 18|iOS|mobil', 'bot:Googlebot', '']);
$eq('ziyaret kimlik: birincil dil etiketi', [Kimlik::dil('tr-TR,tr;q=0.9,en-US;q=0.8'), Kimlik::dil('en'), Kimlik::dil('DE-de'), Kimlik::dil('*'), Kimlik::dil(''), Kimlik::dil('tr_TR'), Kimlik::dil('xyzw')],
    ['tr', 'en', 'de', '', '', 'tr', '']);
$eq('ziyaret kimlik: IPv6 /64 anahtar, IPv4 tam', [Kimlik::ipAnahtari('2001:db8:1:2:aaaa::1') === Kimlik::ipAnahtari('2001:db8:1:2:bbbb::9'),
    Kimlik::ipAnahtari('2001:db8:1:2::1') === Kimlik::ipAnahtari('2001:db8:1:3::1'), Kimlik::ipAnahtari('192.0.2.7')], [true, false, '192.0.2.7']);
$eq('ziyaret kimlik: maskeleme IPv4 /24, IPv6 /48, eşlemeli IPv4, geçersiz', [Kimlik::maskeIp('192.0.2.77'), Kimlik::maskeIp('2001:db8:1:2:3::5'),
    Kimlik::maskeIp('::ffff:198.51.100.9'), Kimlik::maskeIp('bozuk')], ['192.0.2.0', '2001:db8:1::', '198.51.100.0', '']);
$zoTuz = random_bytes(32);
$eq('ziyaret kimlik: özet = IP-anahtarı | aile | dil (aynı ağ + aile + dil = aynı kişi; dil ya da tarayıcı ayırır)', [
    Kimlik::ozet('192.0.2.1', $zoChrome, 'tr', $zoTuz) === Kimlik::ozet('192.0.2.1', $zoChrome2, 'tr', $zoTuz),
    Kimlik::ozet('192.0.2.1', $zoChrome, 'tr', $zoTuz) === Kimlik::ozet('192.0.2.1', $zoChrome, 'en', $zoTuz),
    Kimlik::ozet('192.0.2.1', $zoChrome, 'tr', $zoTuz) === Kimlik::ozet('192.0.2.1', $zoFirefox, 'tr', $zoTuz),
    Kimlik::ozet('2001:db8::1', $zoChrome, 'tr', $zoTuz) === Kimlik::ozet('2001:db8::ffff', $zoChrome, 'tr', $zoTuz)], [true, false, false, true]);

// ---------- 2) Kanal ve iç Referer yolu ----------
$eq('ziyaret kanal: gömme > motor > asistan > sosyal > yönlendiren > iç > doğrudan', [
    Cozumleyici::kanal('ornek.org', '', '', '/gom/kdv'), Cozumleyici::kanal('google.com.tr', 'Google', '', '/'), Cozumleyici::kanal('chatgpt.com', 'ChatGPT', '', '/'),
    Cozumleyici::kanal('l.facebook.com', '', '', '/'), Cozumleyici::kanal('t.co', '', '', '/'), Cozumleyici::kanal('forum.ornek.org', '', '', '/'),
    Cozumleyici::kanal('', '', '/araclar', '/araclar/kdv'), Cozumleyici::kanal('', '', '', '/')],
    ['gomme', 'organik', 'asistan', 'sosyal', 'sosyal', 'yonlendiren', 'ic', 'dogrudan']);
$eq('ziyaret iç Referer: yalnız yol (sorgu/parça atılır), dış ve geçersiz boş, alt klasör tabanı çıkarılır', [
    Cozumleyici::icYol('https://vergievi.test/arama?q=gizli+terim#x', 'vergievi.test'), Cozumleyici::icYol('https://www.vergievi.test/araclar/kdv-hesaplama/', 'vergievi.test'),
    Cozumleyici::icYol('https://baska.example/araclar', 'vergievi.test'), Cozumleyici::icYol('javascript:alert(1)', 'vergievi.test'),
    Cozumleyici::icYol('https://vergievi.test/site/araclar', 'vergievi.test', '/site'), Cozumleyici::icYol('https://vergievi.test', 'vergievi.test:443'),
    Cozumleyici::icYol('https://vergievi.test/%C3%A7al%C4%B1%C5%9Fma', 'vergievi.test')],
    ['/arama', '/araclar/kdv-hesaplama', '', '', '/araclar', '/', '/çalışma']);

// ---------- 3) İç trafik çerezi (VE_IC) ----------
$zoDeger = IcTrafik::deger(42, null, 'abcdef12');
$zoParca = explode('.', $zoDeger);
$zoSahte1 = $zoParca[0] . '.' . $zoParca[1] . '.' . $zoParca[2] . '.' . $zoParca[3] . '.' . str_repeat('0', 32);
$zoSahte2 = $zoParca[0] . '.43.' . $zoParca[2] . '.' . $zoParca[3] . '.' . $zoParca[4]; // başka yönetici kimliğine aynı imza
$zoSahte3 = 'v2.42.' . (time() - 10) . '.abcdef12.' . IcTrafik::imza(42, time() - 10, 'abcdef12'); // süresi geçmiş (imza doğru)
$zoSahte4 = 'v2.42.' . (time() + 400 * 86400) . '.abcdef12.' . IcTrafik::imza(42, time() + 400 * 86400, 'abcdef12'); // olağan dışı uzun ömür
$zoSahte5 = $zoParca[0] . '.' . $zoParca[1] . '.' . $zoParca[2] . '.00000000.' . $zoParca[4]; // iz değiştirilmiş (imza izi kapsar)
$zoEskiV1 = 'v1.42.' . (time() + 86400) . '.' . str_repeat('a', 32); // eski biçim kabul edilmez
$eq('ziyaret VE_IC: geçerli imza kabul; sahte imza, başka kimlik, süresi geçmiş, aşırı ömür, değiştirilmiş iz, v1, bozuk biçim reddedilir', [
    IcTrafik::dogrula($zoDeger) !== null, IcTrafik::dogrula($zoSahte1), IcTrafik::dogrula($zoSahte2), IcTrafik::dogrula($zoSahte3), IcTrafik::dogrula($zoSahte4),
    IcTrafik::dogrula($zoSahte5), IcTrafik::dogrula($zoEskiV1), IcTrafik::dogrula('v2.42.abc.def'), IcTrafik::dogrula(''), IcTrafik::dogrula(str_repeat('a', 500))],
    [true, null, null, null, null, null, null, null, null, null]);
$zoCerez = $_COOKIE;
IcTrafik::koy(7);
$zoKondu = IcTrafik::istekte();
IcTrafik::sil();
$zoSilindi = IcTrafik::istekte();
$_COOKIE[IcTrafik::CEREZ] = $zoSahte1;
$zoSahteIstek = IcTrafik::istekte();
$_COOKIE = $zoCerez;
$eq('ziyaret VE_IC: giriş koyar, çıkış siler, sahte çerez istekte geçersiz', [$zoKondu, $zoSilindi, $zoSahteIstek], [true, false, false]);
$zoAuth = (string) file_get_contents(dirname(__DIR__, 2) . '/app/core/Auth.php');
$eq('ziyaret VE_IC: Auth girişte koyar, çıkışta siler, ara katman yeniler', [substr_count($zoAuth, 'IcTrafik::koy('), substr_count($zoAuth, 'IcTrafik::sil('),
    substr_count($zoAuth, 'IcTrafik::yenile(')], [1, 1, 1]);

// ---------- 4) Bot puanı (birim; eşikler belgeli: BotPuani) ----------
$zoGun = '2026-12-04';
$zoR = static fn (string $zaman, string $ua = '', array $o = []): array => $o + ['zaman' => $zoGun . ' ' . $zaman, 'ua' => $ua, 'bot' => Cozumleyici::bot($ua),
    'durum' => 200, 'ulke' => 'TR', 'baslik' => 1, 'ic' => 0, 'ip' => '192.0.2.1', 'aile' => Kimlik::aile($ua)];
$zoSinif = static fn (array $satirlar, array $cok = [], array $yon = []): array => (static function (array $h): array {
    sort($h['belirtiler']);
    return [$h['sinif'], $h['puan'], $h['belirtiler'], $h['ic']];
})(BotPuani::hesapla($satirlar, $zoGun, $cok, $yon));
$zoInsan = [$zoR('10:00:00', $zoChrome), $zoR('10:01:10', $zoChrome), $zoR('10:03:00', $zoChrome), $zoR('10:07:30', $zoChrome)];
$zoHizli = [];
for ($i = 0; $i < 8; $i++) {
    $zoHizli[] = $zoR('11:00:' . sprintf('%02d', $i * 4), $zoChrome);
}
$eq('bot puanı: insan (4 sayfa, TR, normal hız) = insan 0', $zoSinif($zoInsan), ['i', 0, [], 0]);
$eq('bot puanı: bilinen bot adı = bot 100; dil başlığı yok = bot 60', [$zoSinif([$zoR('10:00:00', $zoGbot)])[0], $zoSinif([$zoR('10:00:00', $zoGbot)])[1],
    $zoSinif([$zoR('10:00:00', $zoChrome, ['bot' => BotPuani::DIL_YOK])])], ['b', 100, ['b', 60, ['DIL'], 0]]);
$eq('bot puanı: yalnız hız (60 sn içinde 6+ istek) = şüpheli 30', $zoSinif($zoHizli), ['s', 30, ['HIZ'], 0]);
$eq('bot puanı: 3+ kez 2 sn altı ardışık GÖRÜNTÜLEME = hız; 2 kez (Ctrl+tıkla iki sekme) ve POST/404 araları hız değil (m9)', [
    $zoSinif([$zoR('10:00:00', $zoChrome), $zoR('10:00:01', $zoChrome), $zoR('10:00:02', $zoChrome), $zoR('10:00:03', $zoChrome)])[2],
    $zoSinif([$zoR('10:00:00', $zoChrome), $zoR('10:00:01', $zoChrome), $zoR('10:00:02', $zoChrome)])[2],
    $zoSinif([$zoR('10:00:00', $zoChrome), $zoR('10:00:01', $zoChrome, ['yontem' => 'P']), $zoR('10:00:02', $zoChrome), $zoR('10:00:03', $zoChrome, ['durum' => 404]),
        $zoR('10:00:04', $zoChrome)])[2]], [['HIZ'], [], []]);
$eq('bot puanı: hız + Sec-Fetch eksikliği (modern Chrome, HTTPS) = bot 60', $zoSinif(array_map(static fn ($r) => ['baslik' => 0] + $r, $zoHizli)),
    ['b', 60, ['BASLIK', 'HIZ'], 0]);
$eq('bot puanı: tek zayıf belirti şüpheli yapmaz (TR dışı 10; eski sürüm 15; çok IP 20)', [
    $zoSinif([$zoR('10:00:00', $zoChrome, ['ulke' => 'DE'])])[0],
    $zoSinif([$zoR('10:00:00', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/100.0.0.0 Safari/537.36')])[0],
    $zoSinif([$zoR('10:00:00', $zoChrome)], [$zoChrome => true])[0]], ['i', 'i', 'i']);
$eq('bot puanı: iki zayıf belirti = şüpheli (TR dışı + çok IP = 30); 404 ağırlığı + TR dışı = 35', [
    $zoSinif([$zoR('10:00:00', $zoChrome, ['ulke' => 'US'])], [$zoChrome => true]),
    $zoSinif([$zoR('10:00:00', $zoChrome, ['ulke' => 'NL', 'durum' => 404]), $zoR('10:05:00', $zoChrome, ['ulke' => 'NL', 'durum' => 404]), $zoR('10:09:00', $zoChrome, ['ulke' => 'NL'])])],
    [['s', 30, ['COK_IP', 'TR_DISI'], 0], ['s', 35, ['HATA404', 'TR_DISI'], 0]]);
$eq('bot puanı: Sec-Fetch yalnız modern tarayıcıda aranır (iPhone 18 evet, uygulama içi WebView ve bilinmeyen değil); bilinmiyor (NULL) belirti değil', [
    BotPuani::modernMi($zoChrome), BotPuani::modernMi($zoIphone), BotPuani::modernMi('Mozilla/5.0 (Linux; Android 14; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/131.0.0.0 Mobile Safari/537.36 Instagram 300.0'),
    BotPuani::modernMi('Mozilla/5.0 (iPhone; CPU iPhone OS 15_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/15.0 Mobile/15E148 Safari/604.1'),
    $zoSinif([$zoR('10:00:00', $zoChrome, ['baslik' => null])])[0], $zoSinif([$zoR('10:00:00', $zoChrome, ['baslik' => 0])])], [true, true, false, false, 'i', ['s', 30, ['BASLIK'], 0]]);
$eq('bot puanı: eski sürüm sınırı göreli (Chrome tahmini − 24; Firefox − 30; Safari < 15)', [BotPuani::surumSiniri('Chrome', '2026-12-05'), BotPuani::surumSiniri('Firefox', '2026-12-05'),
    BotPuani::eskiMi($zoChrome, '2026-12-05'), BotPuani::eskiMi(str_replace('131.0.0.0', '119.0.0.0', $zoChrome), '2026-12-05'),
    BotPuani::eskiMi(str_replace('18_1', '14_0', str_replace('18.1', '14.0', $zoIphone)), '2026-12-05'), BotPuani::eskiMi($zoIphone, '2026-12-05')],
    [[155, 131], [159, 129], false, true, true, false]);
$eq('bot puanı: iç trafik — VE_IC satırı ya da o gün etkin yönetici oturumuyla aynı IP + aynı aile (farklı aile değil)', [
    $zoSinif([$zoR('10:00:00', $zoChrome, ['ic' => 1])])[3], $zoSinif($zoInsan, [], [['ip' => '192.0.2.1', 'aile' => Kimlik::aile($zoChrome)]])[3],
    $zoSinif($zoInsan, [], [['ip' => '192.0.2.1', 'aile' => Kimlik::aile($zoFirefox)]])[3], $zoSinif($zoInsan, [], [['ip' => '192.0.2.2', 'aile' => Kimlik::aile($zoChrome)]])[3]], [1, 1, 0, 0]);
$eq('bot puanı: kova (iç > bot > şüpheli > insan)', [BotPuani::kova('i', 0), BotPuani::kova('b', 0), BotPuani::kova('s', 0), BotPuani::kova('b', 1)], [0, 1, 2, 3]);

// ---------- 5) Ziyaret motoru (saf) ----------
$zoSay = 0;
$zoYeni = static function (array $r, string $kanal) use (&$zoSay): int {
    return ++$zoSay;
};
$zoS = static fn (string $zaman, string $k, string $yol, array $o = []): array => $o + ['zaman' => $zoGun . ' ' . $zaman, 'ziyaretci' => $k, 'yol' => $yol, 'kaynak' => '',
    'motor' => '', 'ic_onceki' => '', 'aile' => 'Chrome 131|Windows|masaustu', 'dil' => 'tr'];
$zoAta = static fn (array $satirlar): array => array_map(static fn ($r) => [$r['ziyaret_id'], $r['giris'], $r['kanal']], (new Oturum())->ata($satirlar, $zoYeni));
$zoSay = 0;
$eq('ziyaret motoru: 30 dk içinde aynı kimlik tek ziyaret; 31 dk ara yeni ziyaret (iç Referer olsa da, kanal iç)', $zoAta([
    $zoS('10:00:00', 'a', '/', ['kaynak' => 'google.com.tr', 'motor' => 'Google']), $zoS('10:20:00', 'a', '/araclar', ['ic_onceki' => '/']),
    $zoS('10:51:00', 'a', '/araclar/kdv', ['ic_onceki' => '/araclar'])]), [[1, 1, 'organik'], [1, 0, 'organik'], [2, 1, 'ic']]);
$zoSay = 0;
$eq('ziyaret motoru: başka dış kaynakla gelen yeni ziyaret; aynı kaynaktan ikinci sekme aynı ziyaret', $zoAta([
    $zoS('10:00:00', 'a', '/', ['kaynak' => 'google.com.tr', 'motor' => 'Google']), $zoS('10:02:00', 'a', '/b', ['kaynak' => 'google.com.tr', 'motor' => 'Google']),
    $zoS('10:05:00', 'a', '/c', ['kaynak' => 'forum.ornek.org'])]), [[1, 1, 'organik'], [1, 0, 'organik'], [2, 1, 'yonlendiren']]);
$zoSay = 0;
$eq('ziyaret motoru: IP değişimi + iç Referer (aynı aile + dil, son 30 dk o yolu görmüş) aynı ziyarete bağlanır; farklı dil/aile/yol bağlanmaz', $zoAta([
    $zoS('10:00:00', 'a', '/araclar'), $zoS('10:03:00', 'b', '/araclar/kdv', ['ic_onceki' => '/araclar']),
    $zoS('10:04:00', 'c', '/araclar/kdv', ['ic_onceki' => '/araclar', 'dil' => 'en']), $zoS('10:05:00', 'd', '/x', ['ic_onceki' => '/olmayan']),
    $zoS('10:06:00', 'e', '/y', ['ic_onceki' => '/araclar', 'aile' => 'Firefox 133|Windows|masaustu']), $zoS('10:40:00', 'f', '/z', ['ic_onceki' => '/araclar'])]),
    [[1, 1, 'dogrudan'], [1, 0, 'dogrudan'], [2, 1, 'ic'], [3, 1, 'ic'], [4, 1, 'ic'], [5, 1, 'ic']]);
$zoSay = 0;
$eq('ziyaret motoru (M1): iç trafik değeri farklıysa (yönetici ↔ ziyaretçi) ve o gün önceden görülmüş kimlik bağlanmaz; eşit iç trafik bağlanır', (static function () use ($zoS, $zoYeni): array {
    $m = new Oturum([], [], ['onceden' => true]);
    return array_map(static fn ($r) => $r['ziyaret_id'], $m->ata([$zoS('10:00:00', 'a', '/araclar', ['ic' => 1]), $zoS('10:01:00', 'b', '/x', ['ic_onceki' => '/araclar']),
        $zoS('10:02:00', 'c', '/y', ['ic_onceki' => '/araclar', 'ic' => 1]), $zoS('10:03:00', 'onceden', '/z', ['ic_onceki' => '/araclar', 'ic' => 1])], $zoYeni));
})(), [1, 2, 1, 3]);
$zoSay = 0;
$eq('ziyaret motoru: önceki satırlarla beslenince (canlı aktarım) devam eder; bot ailesi bağlanmaz', (static function () use ($zoS, $zoYeni, &$zoSay): array {
    $m = new Oturum([$zoS('09:50:00', 'a', '/') + ['ziyaret_id' => 77]], [77 => ['kaynak' => '', 'kanal' => 'dogrudan']]);
    return array_map(static fn ($r) => [$r['ziyaret_id'], $r['giris'], $r['kanal']], $m->ata([$zoS('10:00:00', 'a', '/b'),
        $zoS('10:01:00', 'g', '/c', ['ic_onceki' => '/', 'aile' => 'bot:Googlebot']), $zoS('10:01:30', 'h', '/d', ['ic_onceki' => '/'])], $zoYeni));
})(), [[77, 0, 'dogrudan'], [1, 1, 'ic'], [77, 0, 'dogrudan']]);

// ---------- 6) Gölge çizim koruması (otomatik güncelleme Duman/Golge süreç içi çizimi kaydedilmez) ----------
$zoDuman = new ReflectionProperty(\App\Core\Guncelleme\Duman::class, 'calisiyor');
$zoKayitli = new ReflectionProperty(Kayit::class, 'kayitli');
Kayit::sifirla();
$zoSrv = $_SERVER;
$_SERVER = array_merge($_SERVER, ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/araclar/kdv-hesaplama', 'REMOTE_ADDR' => '192.0.2.250', 'HTTP_USER_AGENT' => $zoChrome,
    'HTTP_ACCEPT_LANGUAGE' => 'tr', 'HTTP_HOST' => 'vergievi.test']);
$zoDuman->setValue(null, true);
try {
    Kayit::htmlYanit();
    $zoGolge = [$zoKayitli->getValue(), Kayit::yaz('/araclar/kdv-hesaplama', 'GET', 200), Kayit::$sonSatir, Kayit::icCizim()];
} finally {
    $zoDuman->setValue(null, false);
    $_SERVER = $zoSrv;
}
$eq('ziyaret gölge koruması: Duman çizerken htmlYanit kayıt planlamaz, yaz hiçbir şey yazmaz', $zoGolge, [false, false, null, true]);
$eq('ziyaret gölge koruması: Duman bitince normal', Kayit::icCizim(), false);
// Gerçek Duman çizimi (tek araç): kuyruk satırı oluşmaz
$zoDizin = Kayit::dizin();
@mkdir($zoDizin, 0770, true);
$zoKuyrukSay = static function () use ($zoDizin): int {
    $n = 0;
    foreach (glob($zoDizin . '/kuyruk-*.jsonl') ?: [] as $f) {
        $n += count(file($f, FILE_SKIP_EMPTY_LINES) ?: []);
    }
    return $n;
};
$zoArac = Database::instance()->fetch("SELECT * FROM tools WHERE is_active = 1 AND module <> '' AND module <> 'earsiv' ORDER BY id LIMIT 1");
if ($zoArac) {
    $zoOnce = $zoKuyrukSay();
    Kayit::sifirla();
    $zoD = (new \App\Core\Guncelleme\Duman([], [$zoArac]))->sayfalar();
    $eq('ziyaret gölge koruması: Duman araç sayfasını çizer, ziyaretçi kaydı planlanmaz ve kuyruğa satır yazılmaz', [$zoD['sayfa'], $zoKayitli->getValue(), $zoKuyrukSay() - $zoOnce], [1, false, 0]);
    Kayit::sifirla();
}

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}

// ---------- 7) Uçtan uca: kuyruk → aktarım → ziyaret/puan/özet ----------
$db = Database::instance();
$zoBosalt = static function () use ($db, $zoDizin): void {
    foreach ([Depo::TABLO, Depo::ZIYARET, Depo::GUNLUK, Depo::SAATLIK, Depo::ASIM] as $t) {
        $db->query('DELETE FROM ' . $t);
    }
    foreach (glob($zoDizin . '/kuyruk-*') ?: [] as $f) {
        @unlink($f);
    }
};
$zoSurum = static function (string $v) use ($db): void {
    $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', [$v, Database::now(), 'ziyaretci_siniflama_surum']);
};
$zoDun = date('Y-m-d', strtotime('-1 day'));
/** Kuyruk satırı yazar (Kayit::yaz biçimi; özet gerçek formülle). */
$zoYaz = static function (string $gun, string $saat, string $ip, string $yol, array $o = []) use ($zoDizin, $zoChrome): void {
    $t = strtotime($gun . ' ' . $saat);
    $ua = $o['ua'] ?? $zoChrome;
    $dil = array_key_exists('dl', $o) ? (string) $o['dl'] : 'tr';
    $s = ['t' => $t + 0.123, 'ip' => $ip, 'z' => Kayit::ozet($ip, $ua, $gun, $dil), 'm' => $o['m'] ?? 'G', 'y' => $yol, 'd' => $o['d'] ?? 200, 'ua' => $ua,
        'k' => $o['k'] ?? '', 's' => $o['s'] ?? '', 'l' => $dil !== '' ? 1 : 0, 'dl' => $dil, 'r' => $o['r'] ?? ''];
    if (isset($o['ic'])) {
        $s['ic'] = $o['ic'];
    }
    if (isset($o['sf'])) {
        $s['sf'] = $o['sf'];
    }
    file_put_contents($zoDizin . '/kuyruk-' . date('YmdHi', $t) . '.jsonl', json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
};
$zoGv = static fn (string $gun): array => Depo::gunVerisi($db, $gun);
$zoEskiSurum = (string) $db->value('SELECT svalue FROM settings WHERE skey = ?', ['ziyaretci_siniflama_surum']);
try {
    $zoSurum((string) Depo::SINIFLAMA_SURUM);

    // a) 1 kişi 4 sayfa → 1 tekil, 1 ziyaret, 4 görüntüleme (iç gezinti Referer'lı)
    $zoBosalt();
    $zoYaz($zoDun, '10:00:05', '192.0.2.10', '/', ['k' => 'google.com.tr', 's' => 'Google']);
    $zoYaz($zoDun, '10:01:30', '192.0.2.10', '/araclar', ['r' => '/']);
    $zoYaz($zoDun, '10:03:10', '192.0.2.10', '/araclar/kdv-hesaplama', ['r' => '/araclar']);
    $zoYaz($zoDun, '10:06:40', '192.0.2.10', '/araclar/kidem-tazminati', ['r' => '/araclar/kdv-hesaplama']);
    Depo::aktar($db);
    $v = $zoGv($zoDun);
    $zo = Rapor::ziyaretOzeti($zoDun, $zoDun, [0], $db);
    $eq('uçtan uca: 1 kişi 4 sayfa → 1 tekil, 1 ziyaret, 4 görüntüleme, hemen çıkma 0, süre 6 dk 35 sn, kanal organik', [$v['toplam'][0], $zo['ziyaret'], $zo['goruntuleme'],
        $zo['hemenCikma'], $zo['ortSure'], array_column(Rapor::kanallar($zoDun, $zoDun, [0], $db), 'kanal'),
        array_column(Rapor::girisSayfalari($zoDun, $zoDun, [0], 5, $db), 'yol'), array_column(Rapor::cikisSayfalari($zoDun, $zoDun, [0], 5, $db), 'yol')],
        [[4, 1], 1, 4, 0.0, 395, ['organik'], ['/'], ['/araclar/kidem-tazminati']]);
    $eq('uçtan uca: satırda iç Referer yolu ve dil saklanır, sorgu yok; ziyaret satırında IP/UA yok', [
        $db->value('SELECT ic_onceki FROM ' . Depo::TABLO . ' WHERE yol = ?', ['/araclar/kdv-hesaplama']), $db->value('SELECT dil FROM ' . Depo::TABLO . ' LIMIT 1'),
        array_values(array_intersect(['ip', 'ua'], array_keys((array) $db->fetch('SELECT * FROM ' . Depo::ZIYARET . ' LIMIT 1'))))], ['/araclar', 'tr', []]);

    // b) aynı IP iki farklı tarayıcı → 2 tekil, 2 ziyaret
    $zoBosalt();
    $zoYaz($zoDun, '11:00:00', '192.0.2.20', '/');
    $zoYaz($zoDun, '11:00:30', '192.0.2.20', '/', ['ua' => $zoFirefox]);
    $zoYaz($zoDun, '11:02:00', '192.0.2.20', '/araclar', ['r' => '/']);
    Depo::aktar($db);
    $eq('uçtan uca: aynı IP iki farklı tarayıcı → 2 tekil, 2 ziyaret, 3 görüntüleme', [$zoGv($zoDun)['toplam'][0], Rapor::ziyaretOzeti($zoDun, $zoDun, [0], $db)['ziyaret']], [[3, 2], 2]);

    // c) IP değişimi + iç Referer → aynı ziyaret (2 günlük kimlik, 1 ziyaret)
    $zoBosalt();
    $zoYaz($zoDun, '12:00:00', '192.0.2.30', '/araclar');
    $zoYaz($zoDun, '12:04:00', '198.51.100.30', '/araclar/kdv-hesaplama', ['r' => '/araclar']);
    $zoYaz($zoDun, '12:06:00', '198.51.100.30', '/araclar/damga-vergisi', ['r' => '/araclar/kdv-hesaplama']);
    Depo::aktar($db);
    $zo = Rapor::ziyaretOzeti($zoDun, $zoDun, [0], $db);
    $eq('uçtan uca: IP değişimi + iç Referer → aynı ziyaret (3 sayfa), tekil kimlik 2 (bilinen sınır)', [$zo['ziyaret'], $zo['goruntuleme'], $zoGv($zoDun)['toplam'][0][1],
        (int) $db->value('SELECT COUNT(DISTINCT ziyaret_id) FROM ' . Depo::TABLO)], [1, 3, 2, 1]);

    // d) 31 dk ara → 2 ziyaret, 1 tekil
    $zoBosalt();
    $zoYaz($zoDun, '13:00:00', '192.0.2.40', '/');
    $zoYaz($zoDun, '13:31:00', '192.0.2.40', '/araclar', ['r' => '/']);
    Depo::aktar($db);
    $zo = Rapor::ziyaretOzeti($zoDun, $zoDun, [0], $db);
    $eq('uçtan uca: 31 dk ara → 2 ziyaret, 1 tekil, ikisi de tek sayfalık (hemen çıkma 1)', [$zo['ziyaret'], $zoGv($zoDun)['toplam'][0], $zo['hemenCikma'],
        array_column(Rapor::kanallar($zoDun, $zoDun, [0], $db), 'ziyaret', 'kanal')], [2, [2, 1], 1.0, ['dogrudan' => 1, 'ic' => 1]]);

    // e) Sayım tanımı: POST ve 404/429 görüntüleme değil, istek boyutunda ayrı; kart toplamı = sayfa tablosu toplamı (H3/H4)
    $zoBosalt();
    $zoYaz($zoDun, '14:00:00', '192.0.2.50', '/araclar/kdv-hesaplama');
    $zoYaz($zoDun, '14:01:00', '192.0.2.50', '/araclar/kdv-hesaplama', ['m' => 'P', 'r' => '/araclar/kdv-hesaplama']);
    $zoYaz($zoDun, '14:02:00', '192.0.2.50', '/olmayan-sayfa', ['d' => 404, 'r' => '/araclar/kdv-hesaplama']);
    $zoYaz($zoDun, '14:03:00', '192.0.2.50', '/araclar/kdv-hesaplama', ['d' => 429, 'm' => 'P', 'r' => '/araclar/kdv-hesaplama']);
    Depo::aktar($db);
    $v = $zoGv($zoDun);
    $zoSayfaTop = array_sum(array_map(static fn ($b) => $b[0][0] ?? 0, $v['boyut']['sayfa']));
    $eq('uçtan uca: POST/404/429 görüntüleme sayılmaz; istek boyutu ayrı; kart = sayfa tablosu; ziyaret 1 sayfalık', [$v['toplam'][0], $zoSayfaTop,
        array_map(static fn ($b) => $b[0][0], $v['boyut']['istek']), Rapor::ziyaretOzeti($zoDun, $zoDun, [0], $db)['tekSayfa']],
        [[1, 1], 1, ['goruntuleme' => 1, 'hata' => 1, 'post' => 2], 1]);

    // f) Yönetici çerezi (ic) → kova 3, raporda varsayılan hariç, süzgeçle görünür; sahte çerez → kuyruğa ic yazılmaz
    $zoBosalt();
    $zoYaz($zoDun, '15:00:00', '192.0.2.60', '/', ['ic' => 1]);
    $zoYaz($zoDun, '15:01:00', '192.0.2.60', '/araclar', ['r' => '/']);
    $zoYaz($zoDun, '15:00:00', '192.0.2.61', '/');
    Depo::aktar($db);
    $v = $zoGv($zoDun);
    $eq('uçtan uca: iç trafik kimlik-gün düzeyinde (çerezsiz satırı da) kova 3; varsayılan rapor dışı, süzgeçle dahil', [$v['toplam'][0], $v['toplam'][3],
        Rapor::ziyaretOzeti($zoDun, $zoDun, [0], $db)['ziyaret'], Rapor::ziyaretOzeti($zoDun, $zoDun, [0, 3], $db)['ziyaret'],
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE ic = 1')], [[1, 1], [2, 1], 1, 2, 2]);
    $zoSrv = $_SERVER;
    $zoCerez = $_COOKIE;
    $_SERVER = array_merge($_SERVER, ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '192.0.2.62', 'HTTP_USER_AGENT' => $zoChrome,
        'HTTP_ACCEPT_LANGUAGE' => 'tr-TR,tr;q=0.9', 'HTTP_HOST' => 'vergievi.test', 'HTTP_REFERER' => 'https://vergievi.test/araclar?q=gizli']);
    try {
        $_COOKIE[IcTrafik::CEREZ] = IcTrafik::deger(1);
        Kayit::yaz('/', 'GET', 200);
        $zoGercek = Kayit::$sonSatir;
        $_COOKIE[IcTrafik::CEREZ] = $zoSahte1;
        Kayit::yaz('/', 'GET', 200);
        $zoSahteS = Kayit::$sonSatir;
    } finally {
        $_SERVER = $zoSrv;
        $_COOKIE = $zoCerez;
    }
    $eq('uçtan uca: Kayit::yaz geçerli VE_IC → ic 1; sahte → ic yok; dil "tr", iç Referer yolu sorgusuz, çerez değeri kuyruğa yazılmaz', [$zoGercek['ic'] ?? 0, $zoSahteS['ic'] ?? 0,
        $zoGercek['dl'], $zoGercek['r'], str_contains((string) json_encode($zoGercek), 'v1.'), str_contains((string) json_encode($zoGercek), 'gizli')], [1, 0, 'tr', '/araclar', false, false]);
    foreach (glob($zoDizin . '/kuyruk-*') ?: [] as $f) {
        @unlink($f);
    }

    // g) Botlar: bilinen bot → kova 1 (görüntüleme insan sayısına girmez); tarayıcı taklitçisi (hızlı + Sec-Fetch yok) → bot; 2 belirti → şüpheli
    $zoBosalt();
    for ($i = 0; $i < 5; $i++) {
        $zoYaz($zoDun, '16:00:' . sprintf('%02d', $i * 10), '192.0.2.70', '/araclar/' . $i, ['ua' => $zoGbot, 'dl' => '']);
    }
    for ($i = 0; $i < 8; $i++) {
        $zoYaz($zoDun, '16:10:' . sprintf('%02d', $i * 5), '192.0.2.71', '/araclar/' . $i, ['sf' => 0]);
    }
    for ($i = 0; $i < 7; $i++) {
        $zoYaz($zoDun, '16:20:' . sprintf('%02d', $i * 5), '192.0.2.72', '/araclar/' . $i, ['sf' => 1]);
    }
    $zoYaz($zoDun, '16:30:00', '192.0.2.73', '/', ['sf' => 1]);
    Depo::aktar($db);
    $v = $zoGv($zoDun);
    $zoSiniflar = [];
    foreach ($db->fetchAll('SELECT ip, MAX(sinif) s, MAX(bot_puan) p FROM ' . Depo::TABLO . ' GROUP BY ip ORDER BY ip') as $r) {
        $zoSiniflar[$r['ip']] = [$r['s'], (int) $r['p']];
    }
    $eq('uçtan uca botlar: Googlebot b/100, hızlı + Sec-Fetch yok b/60, yalnız hızlı s/30, normal i/0; insan sayısı yalnız normal', [$zoSiniflar, $v['toplam'][0], $v['toplam'][1][0], $v['toplam'][2],
        array_column(array_map(static fn ($d, $b) => ['d' => $d, 'g' => $b[1][0]], array_keys($v['boyut']['bot']), $v['boyut']['bot']), 'g', 'd')],
        [['192.0.2.70' => ['b', 100], '192.0.2.71' => ['b', 60], '192.0.2.72' => ['s', 30], '192.0.2.73' => ['i', 0]], [1, 1], 13, [7, 1],
         ['Davranış (yüksek puan)' => 8, 'Googlebot' => 5]]);
    $zoGc = Rapor::gecmis($zoDun, $zoDun, $db, null, [0]);
    $zoGcS = Rapor::gecmis($zoDun, $zoDun, $db, null, [0, 2]);
    $eq('uçtan uca geçmiş: varsayılan yalnız insan; şüpheli süzgeci ekler; kovalar ayrı', [$zoGc['secili']['toplam'], $zoGcS['secili']['toplam'], $zoGc['toplam'][2], $zoGc['kovalar'], $zoGcS['kovalar']],
        [[1, 1], [8, 2], [7, 1], [0], [0, 2]]);

    // h) Bugün: bu dakikanın (bitmemiş) kuyruğu zorla aktarımda tüm göstergelere tutarlı girer (H5)
    $zoBosalt();
    $zoSimdi = time();
    $zoYaz(date('Y-m-d', $zoSimdi), date('H:i:s', $zoSimdi), '192.0.2.80', '/');
    $eq('uçtan uca bugün: normal aktarım bitmemiş dakikayı beklemeye bırakır, zorla aktarım alır; toplam = saatlik = ziyaret', [Depo::aktar($db), Depo::aktar($db, null, true),
        (static function () use ($db, $zoSimdi): array {
            $g = Rapor::gecmis(date('Y-m-d', $zoSimdi), date('Y-m-d', $zoSimdi), $db, $zoSimdi);
            return [$g['secili']['toplam'], array_sum(array_column($g['secili']['saatler'], 0)), Rapor::ziyaretOzeti(date('Y-m-d', $zoSimdi), date('Y-m-d', $zoSimdi), [0], $db)['ziyaret']];
        })()], [0, 1, [[1, 1], 1, 1]]);

    // i) Maskeleme: 7 günden eski tam IP/UA maskelenir (ülke, yol, sınıf kalır); idempotent; sınır sayacı birleşir; yeniden hesaplama beklerken yapılmaz
    $zoBosalt();
    $zoEski = date('Y-m-d', strtotime('-9 days'));
    // Kuyruk 7 günden eski dosyayı aktarmaz (KUYRUK_EN_ESKI_GUN): eski satırlar doğrudan ayrıntıya (aktarılmış gibi) yazılır
    foreach ([['10:00:00', '192.0.2.91', $zoChrome], ['10:01:00', '2001:db8:5:6::7', $zoFirefox]] as [$zs, $zip, $zua]) {
        $r = Depo::satir(['t' => strtotime($zoEski . ' ' . $zs), 'ip' => $zip, 'z' => str_repeat('c', 16), 'y' => '/', 'ua' => $zua, 'l' => 1, 'dl' => 'tr']);
        $db->insert(Depo::TABLO, $r);
    }
    $zoYaz($zoDun, '10:00:00', '192.0.2.92', '/');
    Depo::aktar($db);
    $db->insert(Depo::ASIM, ['gun' => $zoEski, 'ip' => '198.51.100.5', 'adet' => 3, 'tepe' => 61, 'son' => $zoEski . ' 10:00:00']);
    $db->insert(Depo::ASIM, ['gun' => $zoEski, 'ip' => '198.51.100.6', 'adet' => 2, 'tepe' => 70, 'son' => $zoEski . ' 11:00:00']);
    $zoSurum('0');
    $zoBekle = Depo::maskele($db);
    $zoSurum((string) Depo::SINIFLAMA_SURUM);
    $zoM1 = Depo::maskele($db);
    $zoM2 = Depo::maskele($db);
    $eq('maskeleme: yeniden hesaplama beklerken 0; sonra 7 günden eski 2 satır; ikinci koşu 0 (idempotent)', [$zoBekle, $zoM1, $zoM2], [0, 2, 0]);
    $eq('maskeleme: IPv4 /24, IPv6 /48, UA → aile; yeni satır tam kalır; sınır sayacı tek maskeli satıra birleşir', [
        array_column($db->fetchAll('SELECT ip FROM ' . Depo::TABLO . ' WHERE zaman < ? ORDER BY zaman', [$zoEski . ' 23:59:59']), 'ip'),
        array_column($db->fetchAll('SELECT ua FROM ' . Depo::TABLO . ' WHERE zaman < ? ORDER BY zaman', [$zoEski . ' 23:59:59']), 'ua'),
        $db->value('SELECT ip FROM ' . Depo::TABLO . ' WHERE zaman >= ?', [$zoDun]), $db->value('SELECT ua FROM ' . Depo::TABLO . ' WHERE zaman >= ?', [$zoDun]) === $zoChrome,
        array_map(static fn ($r) => array_values($r), $db->fetchAll('SELECT ip, adet, tepe, maskeli FROM ' . Depo::ASIM . ' WHERE gun = ?', [$zoEski]))],
        [['192.0.2.0', '2001:db8:5::'], ['Chrome 131|Windows|masaustu', 'Firefox 133|Windows|masaustu'], '192.0.2.92', true, [['198.51.100.0', 5, 70, 1]]]);
    $eq('maskeleme: temizle (bakım) de maskeler ve idempotent', [Depo::temizle($db) >= 0, (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO . ' WHERE maskeli = 0 AND zaman < ?', [date('Y-m-d', strtotime('-7 days'))])], [true, 0]);

    // j) Geçmişi yeniden hesaplama: eski model satırlar (ziyaret/puan yok, bot adı olmayan taklitçi) yeni modelle; idempotent
    $zoBosalt();
    $zoIki = date('Y-m-d', strtotime('-2 days'));
    $zoEskiSatir = static function (string $gun, string $saat, string $ip, string $z, string $yol, string $ua, string $bot = '', int $durum = 200, string $kaynak = '', string $motor = '') use ($db): void {
        $db->insert(Depo::TABLO, ['zaman' => $gun . ' ' . $saat, 'ziyaretci' => $z, 'ip' => $ip, 'yontem' => 'G', 'yol' => $yol, 'durum' => $durum, 'cihaz' => $bot !== '' ? 'bot' : 'masaustu',
            'tarayici' => 'Chrome', 'os' => 'Windows', 'bot' => $bot, 'ulke' => 'TR', 'bolge' => '', 'sehir' => '', 'kaynak' => $kaynak, 'motor' => $motor, 'ua' => $ua]);
    };
    foreach ([$zoIki, $zoDun] as $g) {
        $zoEskiSatir($g, '09:00:00', '192.0.2.100', 'aaaaaaaaaaaaa001', '/', $zoChrome, '', 200, 'google.com.tr', 'Google');
        $zoEskiSatir($g, '09:02:00', '192.0.2.100', 'aaaaaaaaaaaaa001', '/araclar', $zoChrome);
        $zoEskiSatir($g, '09:40:00', '192.0.2.100', 'aaaaaaaaaaaaa001', '/araclar/kdv-hesaplama', $zoChrome);
        $zoEskiSatir($g, '09:05:00', '192.0.2.101', 'aaaaaaaaaaaaa002', '/', $zoGbot, 'Googlebot');
        for ($i = 0; $i < 7; $i++) {
            $zoEskiSatir($g, '09:10:' . sprintf('%02d', $i * 3), '192.0.2.102', 'aaaaaaaaaaaaa003', '/x' . $i, $zoChrome, '', $i < 4 ? 404 : 200);
        }
        Depo::gunuOzetle($db, $g); // eski model özeti (taklitçi insan sayılıyor)
    }
    $zoOnceInsan = (int) $db->value('SELECT goruntuleme FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'toplam' AND bot = 0", [$zoIki]);
    $zoSurum('0');
    $zoAnlik = static fn (): array => [
        array_map(static fn ($r) => implode('|', $r), $db->fetchAll('SELECT gun, boyut, deger, bot, goruntuleme, ziyaretci FROM ' . Depo::GUNLUK . ' ORDER BY gun, boyut, deger, bot')),
        array_map(static fn ($r) => implode('|', $r), $db->fetchAll('SELECT saat, bot, goruntuleme, ziyaretci FROM ' . Depo::SAATLIK . ' ORDER BY saat, bot')),
        array_map(static fn ($r) => implode('|', $r), $db->fetchAll('SELECT gun, kimlik, bas, son, goruntuleme, giris_yol, cikis_yol, kanal, sinif, bot_puan, ic FROM ' . Depo::ZIYARET . ' ORDER BY gun, bas, kimlik')),
        array_map(static fn ($r) => implode('|', $r), $db->fetchAll('SELECT id, sinif, bot_puan, ic, giris, kanal, aile FROM ' . Depo::TABLO . ' ORDER BY id')),
    ];
    $zoY1 = Depo::yenidenHesapla($db, 30);
    $zoA1 = $zoAnlik();
    $zoY2 = Depo::yenidenHesapla($db, 30);
    $zoA2 = $zoAnlik();
    $eq('yeniden hesaplama: 2 gün, 22 satır; sürüm ayarı güncellenir; bekleme biter', [$zoY1['gun'], $zoY1['satir'], Depo::yenidenBekliyor($db),
        (string) $db->value('SELECT svalue FROM settings WHERE skey = ?', ['ziyaretci_siniflama_surum'])], [2, 22, false, (string) Depo::SINIFLAMA_SURUM]);
    $eq('yeniden hesaplama idempotent: ikinci koşu aynı günlük/saatlik toplamlar, aynı ziyaretler ve satır sınıfları', [$zoA1 === $zoA2, count($zoA1[2]), $zoY2['satir']], [true, 8, 22]); // gün başına: insan 2 (40 dk ara), Googlebot 1, taklitçi 1
    $zoT = static fn (string $g, int $b): array => array_map('intval', array_values((array) $db->fetch('SELECT goruntuleme, ziyaretci FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'toplam' AND bot = ?", [$g, $b])));
    $eq('yeniden hesaplama: taklitçi (hız 30 + 404 ağırlığı 25 = 55) artık şüpheli; insan 3 görüntüleme / 1 tekil; insan ziyareti 2 (40 dk ara); öncesi insan 6', [$zoOnceInsan,
        $zoT($zoIki, 0), $zoT($zoIki, 2), $db->value('SELECT sinif FROM ' . Depo::TABLO . " WHERE ziyaretci = 'aaaaaaaaaaaaa003' LIMIT 1"),
        Rapor::ziyaretOzeti($zoIki, $zoIki, [0], $db)['ziyaret'], (int) $db->value('SELECT ziyaretci FROM ' . Depo::GUNLUK . " WHERE gun = ? AND boyut = 'ziyaret' AND deger = 'sayi' AND bot = 0", [$zoIki])],
        [6, [3, 1], [3, 1], 's', 2, 2]);

    // k) Yedek: ziyaretçi ayrıntısı ve sınır sayacının VERİSİ yedeğe girmez (yalnız şema); storage/ziyaretci dosya yedeğine girmez
    $db->insert(Depo::ASIM, ['gun' => $zoDun, 'ip' => '198.51.100.123', 'adet' => 1, 'tepe' => 61, 'son' => $zoDun . ' 10:00:00']);
    $zoHedef = sys_get_temp_dir() . '/zo-yedek-' . getmypid() . '.sql';
    try {
        $zoB = Backup::dumpDatabase($zoHedef, false, false);
        $zoSql = (string) file_get_contents($zoHedef);
    } finally {
        @unlink($zoHedef);
    }
    $eq('yedek: ziyaretci_kayitlari/asim şeması var, verisi yok (IP sızmaz); ziyaretler de yok (M3.3), toplamlar var; storage/ziyaretci hariç', [
        str_contains($zoSql, 'CREATE TABLE `ziyaretci_kayitlari`'), str_contains($zoSql, 'CREATE TABLE `ziyaretci_asim`'), str_contains($zoSql, '192.0.2.10'),
        str_contains($zoSql, '198.51.100.123'), str_contains($zoSql, 'INSERT INTO `ziyaretler`'), str_contains($zoSql, 'INSERT INTO `ziyaretci_gunluk`'),
        $zoB['table_rows']['ziyaretci_kayitlari'] ?? null, in_array('storage/ziyaretci', (new ReflectionClassConstant(Backup::class, 'EXCLUDE_DIRS'))->getValue(), true)],
        [true, true, false, false, false, true, 0, true]);

    // l) Panel: geçmiş ekranı süzgeçlerle 200, uyarısız; Z3 kanal/giriş sorguları boş aralıkta güvenli
    $eq('rapor: boş aralıkta ziyaret sorguları güvenli', [Rapor::ziyaretOzeti('2001-01-01', '2001-01-02', [0, 2, 3], $db)['ziyaret'], Rapor::kanallar('2001-01-01', '2001-01-02', [9], $db),
        Rapor::kovalar([9, -1, '2', 2]), count(Rapor::gunlukZiyaret('2001-01-01', '2001-01-03', [0], $db))], [0, [], [2], 3]);
} finally {
    $zoBosalt();
    $db->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$zoEskiSurum, 'ziyaretci_siniflama_surum']);
    Settings::flush();
}
