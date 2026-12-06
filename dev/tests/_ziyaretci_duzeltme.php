<?php
declare(strict_types=1);

/**
 * Ziyaretçi v2 — bağımsız denetim düzeltmeleri (docs/denetim/ziyaretci-v2-denetim.md "Düzeltmeler"): M1 (iç Referer bağlama yalnız
 * aynı iç trafik değeri ve o gün ilk kez görülen kimlik; puanlamadan sonra farklı kovadaki satırlar ayrı ziyaret; tekil tek tanım ve
 * ekranlar arası tutarlılık), Z5 (30 günden eski ziyaret özetleri saate yuvarlanır), m5 (idempotent aktarım), m7 (güvenli yol
 * bağlantısı), m8 (VE_IC parola değişince geçersiz). M2 ve metin denetimleri _ziyaretci_gizlilik.php'de. Fikstürler yalnız belgelenmiş
 * örnek adresler kullanır. dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Core\Config;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\IcTrafik;
use App\Core\Ziyaretci\Kayit;
use App\Core\Ziyaretci\Rapor;

// ---------- m7: panelde yalnız güvenli yol bağlantı olur ----------
$zdYollar = ['/araclar/kdv-hesaplama', '/', '/çalışma-takvimi', '//kotu.example/x', '/\\kotu.example', '/a//b', 'javascript:alert(1)', '/a b', "/a\tb", 'araclar', ''];
$eq('m7: güvenli yol yalnız tek "/" ile başlayan, "//" ve ters bölü ve boşluk/denetim karakteri içermeyen yol', array_map([Rapor::class, 'guvenliYol'], $zdYollar),
    [true, true, true, false, false, false, false, false, false, false, false]);
$zdHtml = [Rapor::yolHtml('//kotu.example/x'), Rapor::yolHtml('/a"><script>x</script>'), Rapor::yolHtml('/araclar')];
$eq('m7: güvensiz yol düz metin (bağlantı yok), HTML kaçışlı; güvenli yol bağlantı', [
    str_contains($zdHtml[0], '<a'), str_contains($zdHtml[0], 'zy-yol-metin'), str_contains($zdHtml[1], '<script'), str_contains($zdHtml[2], '<a '),
    Rapor::yolUrl('//kotu.example/x'), Rapor::yolUrl('/araclar') !== ''], [false, true, false, true, '', true]);
$zdJs = (string) file_get_contents(ROOT_PATH . '/assets/js/admin-ziyaretci.js');
$zdCanli = (string) file_get_contents(ROOT_PATH . '/app/controllers/admin/ZiyaretcilerController.php');
$eq('m7: canlı ekran (JS) bağlantıyı yalnız sunucunun verdiği güvenli adresle kurar', [str_contains($zdJs, "zy-yol-metin"), substr_count($zdCanli, 'Rapor::yolUrl(') >= 2], [true, true]);

if (!Config::isTest() || Database::instance()->driver() !== 'mysql') {
    return;
}
$db = Database::instance();

// ---------- m8: VE_IC izi yöneticinin parolasına bağlı ----------
$zdAdmin = $db->fetch('SELECT id, password_hash FROM admins WHERE is_active = 1 ORDER BY id LIMIT 1');
if ($zdAdmin) {
    $zdId = (int) $zdAdmin['id'];
    IcTrafik::izleriUnut();
    $zdIz = (string) IcTrafik::adminIz($zdId);
    $zdOnce = [IcTrafik::izGecerli($zdId . '.' . $zdIz), IcTrafik::izGecerli($zdId . '.00000000'), IcTrafik::izGecerli('999999.' . $zdIz)];
    try {
        $db->query('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash('Baska-Parola-' . bin2hex(random_bytes(4)), PASSWORD_DEFAULT), $zdId]);
        IcTrafik::izleriUnut();
        $zdSonra = IcTrafik::izGecerli($zdId . '.' . $zdIz);
    } finally {
        $db->query('UPDATE admins SET password_hash = ? WHERE id = ?', [$zdAdmin['password_hash'], $zdId]);
        IcTrafik::izleriUnut();
    }
    $eq('m8: VE_IC izi geçerli yöneticide kabul; yanlış iz / olmayan yönetici ret; parola değişince eski iz geçersiz', [$zdOnce, $zdSonra, strlen($zdIz)],
        [[true, false, false], false, 8]);
}

// ---------- Uçtan uca: kuyruk → aktarım ----------
$zdDizin = Kayit::dizin();
$zdChrome = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
$zdGbot = 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)';
$zdBosalt = static function () use ($db, $zdDizin): void {
    foreach ([Depo::TABLO, Depo::ZIYARET, Depo::GUNLUK, Depo::SAATLIK, Depo::ASIM, Depo::AKTARILAN] as $t) {
        $db->query('DELETE FROM ' . $t);
    }
    foreach (array_merge(glob($zdDizin . '/kuyruk-*') ?: [], glob($zdDizin . '/.cokip-*') ?: []) as $f) {
        @unlink($f);
    }
};
$zdDun = date('Y-m-d', strtotime('-1 day'));
$zdSatir = static function (string $gun, string $saat, string $ip, string $yol, array $o = []) use ($zdChrome): array {
    $t = strtotime($gun . ' ' . $saat);
    $ua = $o['ua'] ?? $zdChrome;
    $dil = array_key_exists('dl', $o) ? (string) $o['dl'] : 'tr';
    $s = ['t' => $t + 0.25, 'ip' => $ip, 'z' => Kayit::ozet($ip, $ua, $gun, $dil), 'm' => $o['m'] ?? 'G', 'y' => $yol, 'd' => $o['d'] ?? 200, 'ua' => $ua,
        'k' => '', 's' => '', 'l' => $dil !== '' ? 1 : 0, 'dl' => $dil, 'r' => $o['r'] ?? ''];
    if (isset($o['ic'])) {
        $s['ic'] = $o['ic'];
    }
    return [date('YmdHi', $t), json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n"];
};
$zdYaz = static function (string $gun, string $saat, string $ip, string $yol, array $o = []) use ($zdSatir, $zdDizin): void {
    [$dk, $json] = $zdSatir($gun, $saat, $ip, $yol, $o);
    file_put_contents($zdDizin . '/kuyruk-' . $dk . '.jsonl', $json, FILE_APPEND);
};
/** Kimliğin (IP + Chrome + tr) ziyaret numaraları ve görüntüleme sayısı. */
$zdZiyaretleri = static function (string $ip, string $gun, string $ua = '', string $dil = 'tr') use ($db, $zdChrome): array {
    return array_map('intval', array_column($db->fetchAll('SELECT DISTINCT ziyaret_id FROM ' . Depo::TABLO . ' WHERE ziyaretci = ? ORDER BY ziyaret_id',
        [Kayit::ozet($ip, $ua !== '' ? $ua : $zdChrome, $gun, $dil)]), 'ziyaret_id'));
};
$zdEskiSurum = (string) $db->value('SELECT svalue FROM settings WHERE skey = ?', ['ziyaretci_siniflama_surum']);
try {
    $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', [(string) Depo::SINIFLAMA_SURUM, Database::now(), 'ziyaretci_siniflama_surum']);

    // ---------- M1: iç Referer bağlama yalnız güvenli durumda ----------
    $zdBosalt();
    // a) Başka kişi (aynı tarayıcı türü + dil, aynı ağda değil): o gün önceden görülmüş kimlik bağlanmaz
    $zdYaz($zdDun, '09:20:00', '198.51.100.71', '/hakkinda'); // 45 dk önce: kendi ayrı ziyareti
    $zdYaz($zdDun, '10:00:00', '192.0.2.70', '/araclar');
    $zdYaz($zdDun, '10:05:00', '198.51.100.71', '/araclar/kdv-hesaplama', ['r' => '/araclar']);
    // b) Yönetici (VE_IC) ziyareti: çerezsiz yeni kimliğin iç Referer'ı ona bağlanmaz (iç trafik farklı)
    $zdYaz($zdDun, '11:00:00', '192.0.2.72', '/araclar', ['ic' => 1]);
    $zdYaz($zdDun, '11:03:00', '198.51.100.72', '/araclar/damga-vergisi', ['r' => '/araclar']);
    // c) Sahte Referer: bot UA'sı (aile bot) ve başka dil bağlanmaz
    $zdYaz($zdDun, '12:00:00', '192.0.2.73', '/araclar');
    $zdYaz($zdDun, '12:01:00', '198.51.100.73', '/araclar/kidem-tazminati', ['r' => '/araclar', 'ua' => $zdGbot]);
    $zdYaz($zdDun, '12:02:00', '198.51.100.74', '/araclar/kidem-tazminati', ['r' => '/araclar', 'dl' => 'en']);
    // d) Bağlanmalı (gerçek ağ değişimi): o gün ilk kez görülen kimlik, aynı aile + dil, son 30 dk o yolu görmüş ziyaret
    $zdYaz($zdDun, '13:00:00', '192.0.2.75', '/araclar');
    $zdYaz($zdDun, '13:04:00', '198.51.100.75', '/araclar/kdv-hesaplama', ['r' => '/araclar']);
    // e) Bağlandıktan sonra şüpheli puan alan kimlik (hızlı ardışık + 404 taraması): puanlamadan sonra ayrı ziyarete ayrılır
    $zdYaz($zdDun, '14:00:00', '192.0.2.76', '/araclar');
    $zdYaz($zdDun, '14:02:00', '198.51.100.76', '/araclar/kdv-hesaplama', ['r' => '/araclar']);
    foreach (range(1, 8) as $i) {
        $zdYaz($zdDun, sprintf('14:02:%02d', $i), '198.51.100.76', '/wp-admin/' . $i . '.php', ['d' => 404, 'r' => '/araclar/kdv-hesaplama']);
        $zdYaz($zdDun, sprintf('14:02:%02d', 10 + $i), '198.51.100.76', '/araclar/' . $i, ['r' => '/araclar/kdv-hesaplama']);
    }
    Depo::aktar($db);
    $zdA = [$zdZiyaretleri('192.0.2.70', $zdDun), $zdZiyaretleri('198.51.100.71', $zdDun)];
    $zdB = [$zdZiyaretleri('192.0.2.72', $zdDun), $zdZiyaretleri('198.51.100.72', $zdDun)];
    $zdC = [$zdZiyaretleri('192.0.2.73', $zdDun), $zdZiyaretleri('198.51.100.73', $zdDun, $zdGbot), $zdZiyaretleri('198.51.100.74', $zdDun, '', 'en')];
    $zdD = [$zdZiyaretleri('192.0.2.75', $zdDun), $zdZiyaretleri('198.51.100.75', $zdDun)];
    $zdE = [$zdZiyaretleri('192.0.2.76', $zdDun), $zdZiyaretleri('198.51.100.76', $zdDun)];
    $zdGor = static fn (int $id): int => (int) $db->value('SELECT goruntuleme FROM ' . Depo::ZIYARET . ' WHERE id = ?', [$id]);
    $eq('M1: önceden görülmüş başka kişi, yönetici ziyareti, bot ve başka dil iç Referer ile bağlanmaz; gerçek ağ değişimi bağlanır', [
        count($zdA[1]), array_intersect($zdA[0], $zdA[1]) === [], $zdGor($zdA[0][0] ?? 0),
        array_intersect($zdB[0], $zdB[1]) === [], (int) $db->value('SELECT ic FROM ' . Depo::ZIYARET . ' WHERE id = ?', [$zdB[1][0] ?? 0]),
        array_intersect($zdC[0], $zdC[1]) === [], array_intersect($zdC[0], $zdC[2]) === [], $zdGor($zdC[0][0] ?? 0),
        $zdD[0] === $zdD[1], $zdGor($zdD[0][0] ?? 0)],
        [2, true, 1, true, 0, true, true, 1, true, 2]);
    $zdESinif = (string) $db->value('SELECT sinif FROM ' . Depo::TABLO . ' WHERE ip = ? LIMIT 1', ['198.51.100.76']);
    $eq('M1: bağlandıktan sonra şüpheli/bot sınıfı alan kimlik puanlamadan sonra ayrı ziyarete ayrılır; insan ziyareti 1 sayfa kalır; ziyaret sınıfı satırla aynı', [
        $zdESinif !== 'i', count($zdE[1]), array_intersect($zdE[0], $zdE[1]) === [], $zdGor($zdE[0][0] ?? 0),
        (string) $db->value('SELECT sinif FROM ' . Depo::ZIYARET . ' WHERE id = ?', [$zdE[1][0] ?? 0]) === $zdESinif,
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::ZIYARET . ' z WHERE NOT EXISTS (SELECT 1 FROM ' . Depo::TABLO . ' t WHERE t.ziyaret_id = z.id)')],
        [true, 1, true, 1, true, 0]);

    // ---------- M1: ekranlar arası tutarlılık (aynı veri, aynı sayılar) ----------
    $zdTutarli = static function (string $g) use ($db): array {
        $o = Rapor::ziyaretOzeti($g, $g, [0], $db);
        $ge = Rapor::gecmis($g, $g, $db, null, [0]);
        $saatTop = [0, 0];
        foreach ($ge['secili']['saatler'] as $s) {
            $saatTop[0] += $s[0];
        }
        return [
            'gecmis=ozet goruntuleme' => $ge['secili']['toplam'][0] === $o['goruntuleme'],
            'gecmis=ozet tekil' => $ge['secili']['toplam'][1] === $o['tekil'],
            'tekil=Rapor::tekil' => $o['tekil'] === Rapor::tekil($g, $g, [0], $db),
            'saatlik toplam=gunluk' => $saatTop[0] === $ge['secili']['toplam'][0],
            'gunluk ziyaret=ozet' => array_sum(array_column(Rapor::gunlukZiyaret($g, $g, [0], $db), 0)) === $o['ziyaret'],
            'saatlik ziyaret=ozet' => array_sum(Rapor::saatlikZiyaret($g, $g, [0], $db)) === $o['ziyaret'],
            'gunluk goruntuleme=ozet' => array_sum(array_column(Rapor::gunlukZiyaret($g, $g, [0], $db), 1)) === $o['goruntuleme'],
        ];
    };
    $zdHepsi = array_fill_keys(['gecmis=ozet goruntuleme', 'gecmis=ozet tekil', 'tekil=Rapor::tekil', 'saatlik toplam=gunluk', 'gunluk ziyaret=ozet',
        'saatlik ziyaret=ozet', 'gunluk goruntuleme=ozet'], true);
    $zdAyrinti = $zdTutarli($zdDun);
    Depo::ozetle($db);
    $zdOzetli = $zdTutarli($zdDun);
    $eq('M1: dün (özet öncesi ayrıntıdan ve özet sonrası toplamdan) özet kartı, dönem raporu, saatlik ve günlük seriler aynı sayıları verir', [$zdAyrinti, $zdOzetli,
        Rapor::ziyaretOzeti($zdDun, $zdDun, [0], $db)['tekil'] > 0], [$zdHepsi, $zdHepsi, true]);
    // Bugün: ayrıntıdan; özet kartının tekili dönem raporunun "Bugün" tekiliyle aynı
    $zdBugun = date('Y-m-d');
    $zdSimdi = time();
    $zdSaat = date('H:i:s', max(strtotime($zdBugun . ' 00:00:30'), $zdSimdi - 600));
    $zdYaz($zdBugun, $zdSaat, '192.0.2.90', '/araclar');
    $zdYaz($zdBugun, $zdSaat, '192.0.2.91', '/');
    Depo::aktar($db, $zdSimdi, true);
    $eq('M1: bugün özet kartı tekili = dönem raporu tekili = Rapor::tekil', $zdTutarli($zdBugun), $zdHepsi);

    // ---------- m5: aynı kuyruk dosyası yeniden işlenince satır yinelenmez ----------
    $zdBosalt();
    [$zdDk, $zdJ1] = $zdSatir($zdDun, '16:00:00', '192.0.2.80', '/araclar');
    [, $zdJ2] = $zdSatir($zdDun, '16:00:20', '192.0.2.80', '/araclar/kdv-hesaplama', ['r' => '/araclar']);
    $zdDosya = $zdDizin . '/kuyruk-' . $zdDk . '.jsonl';
    file_put_contents($zdDosya, $zdJ1 . $zdJ2);
    $zdN1 = Depo::aktar($db);
    file_put_contents($zdDosya, $zdJ1 . $zdJ2); // çökme benzetimi: dosya silinemeden süreç öldü, aynı dosya yeniden kuyrukta
    $zdN2 = Depo::aktar($db);
    file_put_contents($zdDizin . '/kuyruk-' . $zdDk . '.jsonl.isleniyor', $zdJ1 . $zdJ2); // yarıda kalmış sahiplenme: aynı anahtar
    touch($zdDizin . '/kuyruk-' . $zdDk . '.jsonl.isleniyor', time() - 700);
    $zdN3 = Depo::aktar($db);
    $eq('m5: aynı dosya (ad + içerik) ikinci kez aktarılmaz (düz ve .isleniyor), işaret satırla aynı işlemde; ayrıntı 2 satır, ziyaret 1', [$zdN1, $zdN2, $zdN3,
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::TABLO), (int) $db->value('SELECT COUNT(*) FROM ' . Depo::ZIYARET),
        (int) $db->value('SELECT COUNT(*) FROM ' . Depo::AKTARILAN), glob($zdDizin . '/kuyruk-*') ?: []], [2, 0, 0, 2, 1, 1, []]);
    file_put_contents($zdDosya, $zdJ1); // içerik farklı → yeni dosya sayılır
    $eq('m5: aynı adda farklı içerik aktarılır', Depo::aktar($db), 1);
    $eq('m5: aktarım işaretleri 8 gün sonra silinir (temizle)', [
        $db->query('UPDATE ' . Depo::AKTARILAN . ' SET zaman = ?', [date('Y-m-d H:i:s', time() - 9 * 86400)])->rowCount() > 0,
        Depo::temizle($db) >= 0, (int) $db->value('SELECT COUNT(*) FROM ' . Depo::AKTARILAN)], [true, true, 0]);

    // ---------- Z5: 30 günden eski ziyaret özetleri saate yuvarlanır ----------
    $zdBosalt();
    $zdZ = static function (int $gunOnce, string $saat, int $sn, int $gor) use ($db): int {
        $g = date('Y-m-d', strtotime('-' . $gunOnce . ' days'));
        return (int) $db->insert(Depo::ZIYARET, ['gun' => $g, 'kimlik' => 'aaaaaaaaaaaaaaaa', 'bas' => $g . ' ' . $saat, 'son' => date('Y-m-d H:i:s', strtotime($g . ' ' . $saat) + $sn),
            'goruntuleme' => $gor, 'istek' => max(1, $gor), 'giris_yol' => '/', 'cikis_yol' => '/', 'kanal' => 'dogrudan', 'motor' => '', 'kaynak_alan' => '', 'cihaz' => 'masaustu',
            'ulke' => 'TR', 'sinif' => 'i', 'bot_puan' => 0, 'ic' => 0, 'sure' => $sn]);
    };
    $zdEski = $zdZ(40, '10:17:33', 447, 3);
    $zdEskiBos = $zdZ(40, '11:05:00', 0, 0);
    $zdYeni = $zdZ(5, '10:17:33', 447, 3);
    $zdSinir = date('Y-m-d H:i:s', time() - Depo::SAKLAMA_GUN * 86400);
    $zdK1 = Depo::ziyaretleriKisalt($db, $zdSinir);
    $zdK2 = Depo::ziyaretleriKisalt($db, $zdSinir);
    $zdSatirZ = static fn (int $id): ?array => ($r = $db->fetch('SELECT kimlik, bas, son, sure FROM ' . Depo::ZIYARET . ' WHERE id = ?', [$id])) ? array_map('strval', $r) : null;
    $zdG40 = date('Y-m-d', strtotime('-40 days'));
    $zdG5 = date('Y-m-d', strtotime('-5 days'));
    $eq('Z5: 30 günden eski ziyaret özetinde kimlik boşalır, bas/son saate yuvarlanır, süre korunur; görüntülemesiz özet silinir; yenisi aynı; ikinci koşu değişiklik yok', [
        $zdSatirZ($zdEski), $zdSatirZ($zdEskiBos), $zdSatirZ($zdYeni), $zdK1, $zdK2],
        [['kimlik' => '', 'bas' => $zdG40 . ' 10:00:00', 'son' => $zdG40 . ' 10:00:00', 'sure' => '447'], null,
            ['kimlik' => 'aaaaaaaaaaaaaaaa', 'bas' => $zdG5 . ' 10:17:33', 'son' => date('Y-m-d H:i:s', strtotime($zdG5 . ' 10:17:33') + 447), 'sure' => '447'],
            ['kimlik' => 1, 'yuvarlanan' => 1, 'silinen' => 1], ['kimlik' => 0, 'yuvarlanan' => 0, 'silinen' => 0]]);
    $eq('Z5: yuvarlanmış eski ziyaretin ortalama süresi sure sütunundan (bas/son farkı 0 olsa da)', Rapor::ziyaretOzeti($zdG40, $zdG40, [0], $db)['ortSure'], 447);
    $eq('Z5: bakım (temizle) kısaltmayı çağırır', str_contains((string) file_get_contents(ROOT_PATH . '/app/core/ziyaretci/Depo.php'), 'self::ziyaretleriKisalt($db'), true);

    // ---------- m6: yeniden kurma küçük parçalarla da aynı sonucu verir ----------
    $zdBosalt();
    foreach (['192.0.2.81', '192.0.2.82'] as $zdIp) {
        $zdYaz($zdDun, '17:00:00', $zdIp, '/');
        $zdYaz($zdDun, '17:01:00', $zdIp, '/araclar', ['r' => '/']);
        $zdYaz($zdDun, '17:40:00', $zdIp, '/araclar/kdv-hesaplama', ['r' => '/araclar']);
    }
    $zdYaz($zdDun, '17:02:00', '198.51.100.81', '/araclar/kdv-hesaplama', ['r' => '/araclar']);
    Depo::aktar($db);
    $zdResim = static fn (): array => [Rapor::ziyaretOzeti($zdDun, $zdDun, [0], $db), $db->fetchAll('SELECT ziyaretci, zaman, sinif FROM ' . Depo::TABLO . ' ORDER BY zaman, id'),
        $db->fetchAll('SELECT bas, son, goruntuleme, giris_yol, cikis_yol FROM ' . Depo::ZIYARET . ' ORDER BY bas, giris_yol')];
    $zdOnce = $zdResim();
    $zdParca = Depo::$yenidenParca;
    Depo::$yenidenParca = 2;
    try {
        $zdKur = Depo::gunuYenidenKur($db, $zdDun);
    } finally {
        Depo::$yenidenParca = $zdParca;
    }
    $eq('m6: 2 satırlık parçalarla yeniden kurma aynı ziyaretleri, sınıfları ve özet sayılarını üretir (bağlama parça sınırında da çalışır)', [$zdResim() === $zdOnce,
        $zdOnce[0]['ziyaret'], $zdKur['ziyaret'] ?? null], [true, 4, 4]);
} finally {
    $zdBosalt();
    $db->query('UPDATE settings SET svalue = ? WHERE skey = ?', [$zdEskiSurum, 'ziyaretci_siniflama_surum']);
    Settings::flush();
}
