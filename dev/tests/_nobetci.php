<?php
declare(strict_types=1);

/**
 * Nöbetçi (App\Core\Nobetci, app/cli/nobetci.php): erişim günlüğü ayrıştırma ve pencere sayımı (döndürülmüş dosya, 64 KB parça
 * sınırı), eşikler ve ayarlardan değişmesi, tekrar bastırma (aynı uyarı tek e-posta, süre dolunca hatırlatma), düzelme bekleme süresi
 * ve "düzeldi" bildirimi, gidip gelen değerde tek bildirim, seviye yükselince anında bildirim, e-posta kapalı / gönderilemedi,
 * yedek durum dosyası, cron günlük izleri, webroot bütünlüğü (geçici git deposu, iki ardışık tur kuralı), başarısız giriş sayımı,
 * sertifika bitişi, root denetim dosyası (tek seferlik bilgi), panel (Health) uyarıları ve migration 0107 ayarları. Gerçek e-posta
 * gönderilmez: gönderici sahte bir toplayıcıdır; Mailer yolu yalnız taşıyıcı 'file' iken denenir.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Config;
use App\Core\Database;
use App\Core\Health;
use App\Core\Mailer;
use App\Core\Nobetci;
use App\Core\Settings;

$nbDb = Database::instance();
$nbKok = STORAGE_PATH . Config::testCacheDir() . '/nobetci-test-' . bin2hex(random_bytes(4));
@mkdir($nbKok, 0700, true);
$nbSil = static function (string $d) use (&$nbSil): void {
    foreach (array_diff(scandir($d) ?: [], ['.', '..']) as $f) {
        is_dir("$d/$f") && !is_link("$d/$f") ? $nbSil("$d/$f") : @unlink("$d/$f");
    }
    @rmdir($d);
};

// --- Ayarlar (migration 0107) ve işlem kaydında e-posta adresinin maskelenmesi
$nbAyar = $nbDb->fetchAll("SELECT skey, svalue, default_value, stype FROM settings WHERE sgroup = 'izleme' ORDER BY sort_order");
$eq('nöbetçi: 0107 ayarları', [count($nbAyar), array_column($nbAyar, 'skey')[0], array_column($nbAyar, 'svalue', 'skey')['nobetci_5xx_esik'] ?? null,
    array_column($nbAyar, 'default_value', 'skey')['nobetci_yedek_saat'] ?? null],
    [11, 'nobetci_eposta_aktif', '10', '26']);
$eq('nöbetçi: alıcı adresi işlem kaydında gizli', [App\Controllers\Admin\SettingsController::isSensitive('nobetci_eposta'),
    App\Controllers\Admin\SettingsController::isSensitive('nobetci_eposta_aktif')], [true, false]);

// --- Erişim günlüğü satırı
$eq('nöbetçi: günlük satırı ayrıştırma', [
    Nobetci::erisimSatiri('203.0.113.5 - - [09/Dec/2026:09:28:50 +0000] "GET /hakkimizda HTTP/2.0" 200 40510 "curl/8.5.0" - -'),
    Nobetci::erisimSatiri('203.0.113.5 - - [09/Dec/2026:12:28:50 +0300] "POST /araclar/kdv HTTP/1.1" 502 0 "-" "Mozilla"'),
    Nobetci::erisimSatiri('2001:db8::1 - - [09/Dec/2026:09:28:50 +0000] "GET /a\"b HTTP/1.1" 429 10 "UA" REJECTED -'),
    Nobetci::erisimSatiri('bozuk satır'),
    Nobetci::erisimSatiri('x - - [09/Foo/2026:09:28:50 +0000] "GET / HTTP/1.1" 200 1 "-"'),
], [[gmmktime(9, 28, 50, 12, 9, 2026), 200], [gmmktime(9, 28, 50, 12, 9, 2026), 502], [gmmktime(9, 28, 50, 12, 9, 2026), 429], null, null]);

$nbSatir = static fn (int $t, int $kod, string $yol = '/kdv-hesaplama'): string
    => '198.51.100.' . ($t % 250) . ' - - [' . gmdate('d/M/Y:H:i:s', $t) . ' +0000] "GET ' . $yol . ' HTTP/2.0" ' . $kod . ' 512 "Mozilla/5.0" - -' . "\n";
$nbT = (int) (floor(time() / 60) * 60);

// --- Pencere sayımı: eski satırda durur; 64 KB'ı aşan dosyada parça sınırı; döndürülmüş dosyaya (.1) geçiş
$nbLog = "$nbKok/sayim.log";
$icerik = '';
for ($i = 0; $i < 400; $i++) {
    $icerik .= $nbSatir($nbT - 3600 + $i, 200, '/' . str_repeat('u', 150)); // eski: pencere dışı, ~200 baytlık satırlar
}
for ($i = 0; $i < 700; $i++) {
    $icerik .= $nbSatir($nbT - 500 + ($i % 400), $i % 100 === 0 ? 503 : ($i % 50 === 0 ? 429 : 200), '/' . str_repeat('y', 150));
}
file_put_contents($nbLog, $icerik);
$eq('nöbetçi: pencere sayımı (çok parçalı dosya)', [filesize($nbLog) > 3 * 65536, Nobetci::durumSay([$nbLog], $nbT - 600)],
    [true, ['toplam' => 700, '5xx' => 7, '429' => 7]]);
file_put_contents("$nbLog.1", $nbSatir($nbT - 900, 200) . $nbSatir($nbT - 400, 500) . $nbSatir($nbT - 300, 500));
file_put_contents($nbLog, $nbSatir($nbT - 100, 500) . $nbSatir($nbT - 50, 200));
$eq('nöbetçi: yeni döndürülmüş günlükte önceki dosyaya geçiş', [Nobetci::durumSay([$nbLog, "$nbLog.1"], $nbT - 600),
    Nobetci::durumSay([$nbLog], $nbT - 600)], [['toplam' => 4, '5xx' => 3, '429' => 0], ['toplam' => 2, '5xx' => 1, '429' => 0]]);

// --- Senaryo ortamı: her senaryo kendi durum dosyasıyla; e-postalar sahte göndericiye düşer
Settings::set('nobetci_eposta', 'nobetci-test@example.com');
$nbPosta = [];
$nbGonder = static function (string $to, string $konu, string $baslik, string $govde) use (&$nbPosta): bool {
    $nbPosta[] = ['to' => $to, 'konu' => $konu, 'govde' => $govde];
    return true;
};
$nbSenaryo = 0;
$nbOrtam = static function (array $ek = []) use ($nbKok, &$nbSenaryo): array {
    $d = "$nbKok/s{$nbSenaryo}";
    @mkdir("$d/web", 0700, true);
    return $ek + [
        'durum_dosyasi' => "$d/durum.json", 'erisim_gunlugu' => "$d/access.log", 'alan_adi' => '', 'tls' => false,
        'yedek_durum' => "$d/yedek.json", 'root_durum' => "$d/sistem.json", 'bakim_gunlugu' => "$d/bakim.log",
        'guncelleme_gunlugu' => "$d/guncelleme.log", 'webroot' => "$d/web", 'disk' => [100.0, 50.0],
    ];
};
$nbYeni = static function () use (&$nbSenaryo, &$nbPosta, $nbOrtam, $nbT): string {
    $nbSenaryo++;
    $nbPosta = [];
    $o = $nbOrtam();
    file_put_contents($o['yedek_durum'], json_encode(['son_basari' => $nbT, 'son_sonuc' => 'ok', 'boyut_db' => 1048576, 'tablo' => 36]));
    file_put_contents($o['erisim_gunlugu'], '');
    return dirname($o['durum_dosyasi']);
};
$nbKos = static function (int $t, array $ek = [], ?callable $g = null) use ($nbOrtam, $nbGonder): array {
    return (new Nobetci($nbOrtam($ek), $t, $g ?? $nbGonder))->calistir();
};
$nbDurum = static fn (string $d): array => Nobetci::oku("$d/durum.json");

// --- A) 5xx eşiği: tek e-posta, süre içinde bastırma, 6 saatte hatırlatma, düzelme beklemesi ve "düzeldi"
$d = $nbYeni();
$g = '';
for ($i = 0; $i < 12; $i++) {
    $g .= $nbSatir($nbT - 120 + $i, 502);
}
file_put_contents("$d/access.log", $g . str_repeat($nbSatir($nbT - 30, 200), 30));
$r1 = $nbKos($nbT);
$r2 = $nbKos($nbT + 300);
$eq('nöbetçi: 5xx alarmı açılır, ikinci turda yeniden gönderilmez', [$r1['acilan'], $r1['eposta'], $r2['acilan'], $r2['eposta'], count($nbPosta),
    str_starts_with($nbPosta[0]['konu'] ?? '', 'ALARM'), str_contains($nbPosta[0]['govde'] ?? '', '12 sunucu hatası'), $nbPosta[0]['to'] ?? ''],
    [['http_5xx'], true, [], null, 1, true, true, 'nobetci-test@example.com']);
$eq('nöbetçi: iletide IP yok', preg_match('/\b\d{1,3}(\.\d{1,3}){3}\b/', $nbPosta[0]['govde'] ?? ''), 0);
$t6 = $nbT + 6 * 3600;
file_put_contents("$d/access.log", str_repeat($nbSatir($t6 - 60, 500), 11), FILE_APPEND);
$r3 = $nbKos($t6);
$eq('nöbetçi: 6 saat dolunca hatırlatma', [$r3['eposta'], count($nbPosta), str_contains($nbPosta[1]['govde'] ?? '', 'Sürüyor:'),
    str_contains($nbPosta[1]['konu'] ?? '', '1 süren')], [true, 2, true, true]);
$r4 = $nbKos($t6 + 660); // pencere dışına çıktı: kayboldu ama düzelme beklemesi sürüyor
$dur = $nbDurum($d);
$eq('nöbetçi: kaybolunca hemen "düzeldi" denmez, panelde görünmez', [$r4['duzelen'], $r4['eposta'], count($nbPosta),
    $dur['aktif']['http_5xx']['kayboldu'] ?? null, Nobetci::panelUyarilari("$d/durum.json", $t6 + 660)], [[], null, 2, $t6 + 660, []]);
$r5 = $nbKos($t6 + 660 + 900);
$eq('nöbetçi: bekleme dolunca "düzeldi" e-postası', [$r5['duzelen'], $r5['eposta'], count($nbPosta), str_contains($nbPosta[2]['govde'] ?? '', 'Düzeldi:'),
    $nbDurum($d)['aktif'], $nbDurum($d)['duzelen'], array_column($nbDurum($d)['olaylar'], 'tur')], [['http_5xx'], true, 3, true, [], [], ['acildi', 'duzeldi']]);

// --- B) Sınırda gidip gelen değer: kaybolup bekleme süresinde geri gelirse yeni e-posta yok
$d = $nbYeni();
file_put_contents("$d/access.log", str_repeat($nbSatir($nbT - 30, 503), 15));
$nbKos($nbT);
$nbKos($nbT + 660);
file_put_contents("$d/access.log", str_repeat($nbSatir($nbT + 870, 503), 15), FILE_APPEND);
$rb = $nbKos($nbT + 900);
$eq('nöbetçi: gidip gelen alarm tek bildirim', [count($nbPosta), $rb['acilan'], array_key_exists('http_5xx', $nbDurum($d)['aktif']) ? $nbDurum($d)['aktif']['http_5xx']['kayboldu'] : 'yok',
    $nbDurum($d)['aktif']['http_5xx']['ilk'] ?? 0], [1, [], null, $nbT]);

// --- C) Seviye yükselince (uyarı → alarm) beklemeden bildirim; disk eşikleri
$d = $nbYeni();
$rc1 = $nbKos($nbT, ['disk' => [100.0, 12.0]]);
$rc2 = $nbKos($nbT + 300, ['disk' => [100.0, 12.0]]);
$rc3 = $nbKos($nbT + 600, ['disk' => [100.0, 4.0]]);
$eq('nöbetçi: disk uyarı → alarm', [$rc1['acilan'], $rc1['alarm'], $rc2['eposta'], $rc3['eposta'], $rc3['alarm'], count($nbPosta),
    str_starts_with($nbPosta[0]['konu'], 'ALARM'), str_starts_with($nbPosta[1]['konu'], 'ALARM'), str_contains($nbPosta[1]['govde'], '%96 dolu')],
    [['disk'], 0, null, true, 1, 2, false, true, true]);

// --- D) Eşikler ayarlardan: 0 kapatır, düşük eşik tetikler
$d = $nbYeni();
file_put_contents("$d/access.log", str_repeat($nbSatir($nbT - 30, 500), 40) . str_repeat($nbSatir($nbT - 20, 429), 6));
Settings::set('nobetci_5xx_esik', '0');
Settings::set('nobetci_429_esik', '5');
$rd = $nbKos($nbT);
Settings::set('nobetci_5xx_esik', '10');
Settings::set('nobetci_429_esik', '150');
$eq('nöbetçi: eşikler ayarlardan', [$rd['acilan'], $nbDurum($d)['kontroller']['erisim']['ozet']], [['http_429'], 'son 10 dk: 46 istek, 40 5xx, 6 429']);

// --- E) E-posta kapalı: gönderici çağrılmaz, uyarı panelde
$d = $nbYeni();
Settings::set('nobetci_eposta_aktif', '0');
$re = $nbKos($nbT, ['disk' => [100.0, 1.0]]);
Settings::set('nobetci_eposta_aktif', '1');
$pu = Nobetci::panelUyarilari("$d/durum.json", $nbT + 60);
$eq('nöbetçi: e-posta kapalıyken yalnız panel', [$re['eposta'], count($nbPosta), count($pu), $pu[0]['level'] ?? '', str_starts_with($pu[0]['message'] ?? '', 'Nöbetçi: Disk %99 dolu')],
    [null, 0, 1, 'error', true]);

// --- F) Gönderim hatası: panel uyarısı, 30 dakika yeniden deneme yok, sonra yeniden denenir
$d = $nbYeni();
$nbHata = 0;
$hataliGonder = static function () use (&$nbHata): bool {
    $nbHata++;
    return false;
};
$rf1 = $nbKos($nbT, ['disk' => [100.0, 2.0]], $hataliGonder);
$rf2 = $nbKos($nbT + 300, ['disk' => [100.0, 2.0]], $hataliGonder);
$pf = array_column(Nobetci::panelUyarilari("$d/durum.json", $nbT + 300), 'message');
$rf3 = $nbKos($nbT + 1900, ['disk' => [100.0, 2.0]]);
$eq('nöbetçi: gönderim hatası ve yeniden deneme', [$rf1['eposta'], $nbHata, $rf2['eposta'], count(preg_grep('/e-postası gönderilemedi/', $pf)),
    $rf3['eposta'], count($nbPosta), str_contains($nbPosta[0]['govde'] ?? '', 'Yeni:'), isset($nbDurum($d)['eposta_hata'])],
    [false, 1, null, 1, true, 1, true, false]);

// --- G) Yedek durum dosyası
$d = $nbYeni();
$yd = static fn (array $j) => file_put_contents("$d/yedek.json", json_encode($j));
$nbYedek = static function (int $t) use ($nbKos, $d): string {
    $nbKos($t);
    return (string) ((Nobetci::oku("$d/durum.json")['aktif']['yedek']['mesaj'] ?? ''));
};
$m1 = $nbYedek($nbT);
$yd(['son_basari' => $nbT - 1000, 'son_deneme' => $nbT - 60, 'son_sonuc' => 'hata', 'asama' => 'gonderim']);
$m2 = $nbYedek($nbT + 300);
$yd(['son_basari' => $nbT - 30 * 3600, 'son_sonuc' => 'ok']);
$m3 = $nbYedek($nbT + 600);
file_put_contents("$d/yedek.json", '{bozuk');
$m4 = $nbYedek($nbT + 900);
@unlink("$d/yedek.json");
$m5 = $nbYedek($nbT + 1200);
$eq('nöbetçi: yedek durumu', [$m1, str_contains($m2, "GitHub'a gönderilemedi"), str_contains($m3, '30 saat önce'), str_contains($m4, 'JSON bozuk'),
    str_contains($m5, 'durum dosyası yok'), count($nbPosta)], ['', true, true, true, true, 1]);
Settings::set('nobetci_yedek_saat', '0');
$nbKos($nbT + 1300);
Settings::set('nobetci_yedek_saat', '26');
$eq('nöbetçi: yedek denetimi kapatılabilir', [$nbDurum($d)['kontroller']['yedek']['ozet'], $nbDurum($d)['aktif']['yedek']['kayboldu']], ['kapalı', $nbT + 1300]);

// --- H) Cron günlük izleri
$d = $nbYeni();
$bitis = "günlük: döndürme/temizlik yapıldı\n";
$blok = "oturum: 0 dosya silindi\nziyaretçi kaydı: 1 satır aktarıldı\n";
$nbCron = static function (int $t, string $bakim, ?int $mtime = null, string $gunc = '') use ($d, $nbKos): array {
    file_put_contents("$d/bakim.log", $bakim);
    touch("$d/bakim.log", $mtime ?? $t);
    if ($gunc !== '') {
        file_put_contents("$d/guncelleme.log", $gunc);
    }
    $nbKos($t);
    $a = Nobetci::oku("$d/durum.json")['aktif'] ?? [];
    $acik = static fn (string $k): string => isset($a[$k]) && $a[$k]['kayboldu'] === null ? (string) $a[$k]['mesaj'] : '';
    return [$acik('cron_bakim'), $acik('cron_guncelleme')];
};
$c1 = $nbCron($nbT, $blok . $bitis . $blok . $bitis);
$c2 = $nbCron($nbT + 300, $blok . $bitis . "oturum: 0\nziyaretçi kaydı: aktarım yapılamadı (PDOException)\n" . $bitis);
$c3 = $nbCron($nbT + 600, $blok . $bitis . "oturum: 0\nPHP Fatal error:  Uncaught Error in /var/www/x.php from 192.0.2.7\n");
$c4 = $nbCron($nbT + 900, $blok . $bitis, $nbT + 900 - 3 * 3600);
$gun = "[2026-12-08 03:00:10] Bitti: 12 kaynak — 12 güncel, 0 güncelleme var, 0 karantina, 0 eksik/okunamadı, 2 hata.\n"
    . "[2026-12-09 03:00:02] tcmb x guncel\n[2026-12-09 03:00:10] Bitti: 12 kaynak — 12 güncel, 0 güncelleme var, 0 karantina, 0 eksik/okunamadı, 0 hata.\n";
$c5 = $nbCron($nbT + 1200, $blok . $bitis, null, $gun);
$c6 = $nbCron($nbT + 1500, $blok . $bitis, null, $gun . "[2026-12-10 03:00:10] Bitti: 3 kaynak — 1 güncel, 0 güncelleme var, 0 karantina, 0 eksik/okunamadı, 2 hata.\n");
$eq('nöbetçi: cron izleri', [$c1, str_contains($c2[0], 'aktarım yapılamadı'), str_contains($c3[0], 'yarıda kesildi'), str_contains($c3[0], '192.0.2.7'),
    str_contains($c3[0], '***'), str_contains($c4[0], '3 saattir çalışmadı'), $c5, str_contains($c6[1], '2 kaynak hata verdi')],
    [['', ''], true, true, false, true, true, ['', ''], true]);

// --- I) Webroot bütünlüğü (geçici git deposu): iki ardışık turda açılır, yabancı yükleme ve storage betiği, yayın olayı
$eq('nöbetçi: bütünlük farkları (porcelain -z)', Nobetci::butunlukFarklari(
    " M index.php\0?? yeni.php\0!! app/config/config.php\0!! uploads/a1b2.png\0!! uploads/kabuk.phtml\0!! storage/cache/arama/x.php\0"
    . "!! storage/logs/y.php\0 D storage/cache/.gitkeep\0R  yeni-ad.php\0eski-ad.php\0!! dist/paket.zip\0!! storage/logs/app.log\0",
    ['storage/cache/.gitkeep']),
    ['M index.php', 'izlenmeyen yeni.php', 'yabancı yükleme uploads/kabuk.phtml', 'storage içinde betik storage/cache/arama/x.php',
        'storage içinde betik storage/logs/y.php', 'R yeni-ad.php', 'yok sayılan dist/paket.zip']);
$gitVar = trim((string) shell_exec('command -v git 2>/dev/null')) !== '';
if ($gitVar) {
    $d = $nbYeni();
    $w = "$d/web";
    @mkdir("$w/uploads", 0700, true);
    @mkdir("$w/storage/cache", 0700, true);
    file_put_contents("$w/index.php", "<?php echo 1;\n");
    file_put_contents("$w/.gitignore", "/uploads/*\n!/uploads/.gitkeep\n/storage/cache/*\n!/storage/cache/.gitkeep\n");
    touch("$w/uploads/.gitkeep");
    touch("$w/storage/cache/.gitkeep");
    $git = 'git -C ' . escapeshellarg($w) . ' -c user.name=t -c user.email=t@example.com ';
    shell_exec($git . 'init -q 2>&1; ' . $git . 'add -A 2>&1; ' . $git . 'commit -q -m ilk 2>&1');
    $h1 = trim((string) shell_exec($git . 'rev-parse HEAD'));
    file_put_contents("$w/uploads/logo.png", 'x');
    file_put_contents("$w/storage/cache/menu.cache.php", '<?php return [];');
    @unlink("$w/storage/cache/.gitkeep");
    $ri1 = $nbKos($nbT);
    $nbHead1 = (string) ($nbDurum($d)['webroot_head'] ?? '');
    file_put_contents("$w/index.php", "<?php system(\$_GET['c']);\n");
    file_put_contents("$w/uploads/kabuk.php", '<?php');
    file_put_contents("$w/storage/cache/kabuk.php", '<?php');
    file_put_contents("$w/storage/cache/rl_" . str_repeat('a', 64) . '.json', '[]');
    $ri2 = $nbKos($nbT + 300);
    $ri3 = $nbKos($nbT + 600);
    $wm = (string) ($nbDurum($d)['aktif']['webroot']['mesaj'] ?? '');
    shell_exec($git . 'checkout -q -- index.php; rm -f ' . escapeshellarg("$w/uploads/kabuk.php") . ' ' . escapeshellarg("$w/storage/cache/kabuk.php") . '; '
        . $git . 'commit -q --allow-empty -m yayin');
    $h2 = trim((string) shell_exec($git . 'rev-parse HEAD'));
    $nbKos($nbT + 900);
    $olay = array_values(array_filter($nbDurum($d)['olaylar'], static fn ($o) => $o['tur'] === 'bilgi'));
    $eq('nöbetçi: webroot bütünlüğü', [$ri1['acilan'], $nbHead1, $ri2['acilan'], $ri3['acilan'], str_contains($wm, 'M index.php'),
        str_contains($wm, 'yabancı yükleme uploads/kabuk.php') && str_contains($wm, 'storage içinde betik storage/cache/kabuk.php') && !str_contains($wm, 'rl_'),
        str_contains($wm, 'storage/cache/.gitkeep'), $olay[0]['mesaj'] ?? '',
        $nbDurum($d)['aktif']['webroot']['kayboldu'] ?? null, is_file("$w/.git/index.lock")],
        [[], $h1, [], ['webroot'], true, true, false, 'Yayındaki sürüm değişti: ' . substr($h1, 0, 7) . ' → ' . substr($h2, 0, 7),
            $nbT + 900, false]);
    Settings::set('nobetci_butunluk', '0');
    $nbKos($nbT + 1000);
    Settings::set('nobetci_butunluk', '1');
    $eq('nöbetçi: bütünlük denetimi kapatılabilir', $nbDurum($d)['kontroller']['butunluk']['ozet'], 'kapalı');
}

// --- J) Başarısız yönetim girişleri (login_attempts; IP iletiye yazılmaz)
// Zaman ileri alınır: aynı koşudaki diğer testlerin giriş denemeleri pencereye girmesin.
$d = $nbYeni();
$nbTj = $nbT + 10 * 86400;
$nbOnce = date('Y-m-d H:i:s', $nbTj - 120);
for ($i = 0; $i < 20; $i++) {
    $nbDb->insert('login_attempts', ['username' => 'nobetci-deneme', 'ip' => '192.0.2.' . ($i % 4), 'success' => 0, 'created_at' => $nbOnce]);
}
$rj = $nbKos($nbTj, ['yedek_durum' => '']);
$nbDb->delete('login_attempts', 'username = ?', ['nobetci-deneme']);
$rj2 = $nbKos($nbTj + 300, ['yedek_durum' => '']);
$eq('nöbetçi: başarısız giriş eşiği', [$rj['acilan'], str_contains($nbPosta[0]['govde'] ?? '', '20 başarısız yönetim paneli girişi'),
    str_contains($nbPosta[0]['govde'] ?? '', '4 farklı kaynak'), str_contains($nbPosta[0]['govde'] ?? '', '192.0.2'), $nbDurum($d)['kontroller']['giris']['ozet']],
    [['giris_basarisiz'], true, true, false, 'son 1 saat: 0 başarısız giriş']);

// --- K) Sertifika bitişi (yerel dosya; TLS bağlantısı kapalı)
$nbSertifika = static function (int $gun) use ($nbKok): string {
    $k = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    $csr = openssl_csr_new(['commonName' => 'vergievi.test'], $k);
    $x = openssl_csr_sign($csr, null, $k, $gun);
    openssl_x509_export($x, $pem);
    file_put_contents($f = "$nbKok/sertifika-{$gun}.pem", $pem);
    return $f;
};
$nbSer = static function (int $gun) use ($nbYeni, $nbKos, $nbDurum, $nbSertifika): string {
    $d = $nbYeni();
    $nbKos(time(), ['alan_adi' => 'vergievi.test', 'sertifika' => $nbSertifika($gun)]);
    return ($nbDurum($d)['aktif']['sertifika']['seviye'] ?? 'yok') . '|' . ($nbDurum($d)['kontroller']['sertifika']['ozet'] ?? '');
};
if (function_exists('openssl_pkey_new')) {
    $s1 = $nbSer(60);
    $s2 = $nbSer(15);
    $s3 = $nbSer(3);
    $eq('nöbetçi: sertifika bitişi', [explode('|', $s1)[0], str_contains($s1, 'dosya'), explode('|', $s2)[0], explode('|', $s3)[0]], ['yok', true, 'uyari', 'alarm']);
}
$d = $nbYeni();
$nbKos($nbT, ['alan_adi' => 'vergievi.test', 'sertifika' => "$nbKok/yok.pem"]);
$eq('nöbetçi: sertifika okunamadı', $nbDurum($d)['aktif']['sertifika']['seviye'] ?? '', 'uyari');

// --- L) Root denetim dosyası: kalıcı bulgu + tek seferlik bilgi; aynı dosya ikinci kez bildirilmez; bayat dosya
$d = $nbYeni();
file_put_contents("$d/sistem.json", json_encode(['zaman' => $nbT - 30, 'bulgular' => [
    ['anahtar' => 'servis_nginx', 'seviye' => 'alarm', 'mesaj' => 'nginx hizmeti çalışmıyor'],
    ['anahtar' => 'ssh-giris 1', 'seviye' => 'uyari', 'mesaj' => 'SSH girişi: root, parola, kaynak 198.51.*.*', 'tek_sefer' => true],
    ['anahtar' => '', 'seviye' => 'alarm', 'mesaj' => 'anahtarsız'],
]], JSON_UNESCAPED_UNICODE));
$rl1 = $nbKos($nbT);
$rl2 = $nbKos($nbT + 300);
$eq('nöbetçi: root bulguları', [$rl1['acilan'], count($nbPosta), str_contains($nbPosta[0]['govde'], "Bilgi:\n- SSH girişi: root"),
    str_contains($nbPosta[0]['konu'], '1 bilgi'), $rl2['eposta'], array_keys($nbDurum($d)['aktif'])], [['root_servis_nginx'], 1, true, true, null, ['root_servis_nginx']]);
$rl3 = $nbKos($nbT + 3600);
$eq('nöbetçi: root görevi durunca uyarı', [$rl3['acilan'], str_contains($nbDurum($d)['aktif']['root_dosya']['mesaj'] ?? '', 'dakikadır çalışmadı')],
    [['root_dosya'], true]);

// --- M) Panel: nöbetçi çalışmıyor uyarısı, Health::checks bağlantısı
$d = $nbYeni();
$nbKos($nbT, ['disk' => [100.0, 3.0]]);
$eq('nöbetçi: panelde çalışmadı uyarısı', [count(Nobetci::panelUyarilari("$d/durum.json", $nbT + 600)),
    str_contains(Nobetci::panelUyarilari("$d/durum.json", $nbT + 3600)[0]['message'], '60 dakikadır çalışmadı'),
    Nobetci::panelUyarilari("$d/yok.json"), Nobetci::panelUyarilari("$nbKok/sayim.log")], [1, true, [], [
        ['level' => 'warning', 'message' => 'Nöbetçi hiç çalışmadı: sunucu izleme uyarıları üretilmiyor. Zamanlanmış görevi (app/cli/nobetci.php) kontrol edin.']]]);
$nbVarsayilan = Nobetci::durumDosyasi();
$nbEski = is_file($nbVarsayilan) ? file_get_contents($nbVarsayilan) : null;
@mkdir(dirname($nbVarsayilan), 0770, true);
copy("$d/durum.json", $nbVarsayilan);
$nbSaglik = array_values(array_filter(Health::checks(), static fn ($h) => str_starts_with($h['message'], 'Nöbetçi')));
$nbEski === null ? @unlink($nbVarsayilan) : file_put_contents($nbVarsayilan, $nbEski);
$eq('nöbetçi: Health kontrollerinde görünür', [count($nbSaglik) >= 1, $nbSaglik[0]['level'] ?? ''], [true, 'error']);

// --- N) Mailer yolu yalnız 'file' taşıyıcısıyla (gerçek gönderim yok)
if (Mailer::transport() === 'file') {
    $nbSenaryo++;
    $o = $nbOrtam(['yedek_durum' => '', 'disk' => [100.0, 1.0]]);
    $rn = (new Nobetci($o, $nbT))->calistir();
    $eml = Mailer::lastFile();
    $icerik = is_file($eml) ? (string) file_get_contents($eml) : '';
    $eq('nöbetçi: Mailer file taşıyıcısı', [$rn['eposta'], str_contains($icerik, 'X-Envelope-To: <nobetci-test@example.com>'),
        str_contains(quoted_printable_decode($icerik), 'Disk %99 dolu')], [true, true, true]);
    @unlink($eml);
}

// --- Q) Histerezis: bildirilip düzelen uyarı tekrar aralığı içinde yeniden açılırsa yeni e-posta ve ikinci "düzeldi" yok
$nbAc = static fn (string $d, int $t, int $n = 160) => file_put_contents("$d/access.log", str_repeat($nbSatir($t, 429), $n), FILE_APPEND);
$d = $nbYeni();
$nbAc($d, $nbT - 30);
$q1 = $nbKos($nbT);                       // açılır: e-posta 1
$q2 = $nbKos($nbT + 900);                 // pencere dışı: kayboldu
$q3 = $nbKos($nbT + 1800);                // bekleme doldu: "düzeldi" e-posta 2
$nbAc($d, $nbT + 2050);
$q4 = $nbKos($nbT + 2100);                // 5 dk sonra yeniden açıldı: sessiz
$q5 = $nbKos($nbT + 3000);
$q6 = $nbKos($nbT + 3900);                // yeniden düzeldi: ikinci "düzeldi" yok
$eq('nöbetçi histerezis: düzelip kısa sürede yeniden açılan uyarı yeni e-posta üretmez', [$q1['eposta'], $q3['eposta'], $q3['duzelen'], $q4['acilan'],
    $q4['eposta'], $q6['duzelen'], $q6['eposta'], count($nbPosta), array_column($nbDurum($d)['olaylar'], 'tur')],
    [true, true, ['http_429'], ['http_429'], null, ['http_429'], null, 2, ['acildi', 'duzeldi', 'acildi', 'duzeldi']]);
// Tekrar aralığı (6 saat) dolduktan sonra yeniden açılırsa yine yeni olay sayılır; seviye yükselişi histerezisi beklemez
$nbAc($d, $nbT + 6 * 3600 + 3950);
$q7 = $nbKos($nbT + 6 * 3600 + 4000);
$eq('nöbetçi histerezis: aralık dolunca yeniden açılış bildirilir', [$q7['eposta'], count($nbPosta), str_contains($nbPosta[2]['govde'] ?? '', 'Yeni:')],
    [true, 3, true]);
$d = $nbYeni();
$nbKos($nbT, ['disk' => [100.0, 12.0]]);
$nbKos($nbT + 300, ['disk' => [100.0, 50.0]]);
$nbKos($nbT + 1200, ['disk' => [100.0, 50.0]]);   // düzeldi
$qa = $nbKos($nbT + 1500, ['disk' => [100.0, 3.0]]); // aralık içinde ama alarm düzeyinde geri geldi
$eq('nöbetçi histerezis: aralık içinde daha yüksek seviyeyle dönüş hemen bildirilir', [$qa['eposta'], count($nbPosta), str_starts_with($nbPosta[2]['konu'] ?? '', 'ALARM')],
    [true, 3, true]);

// --- R) Saldırgan bombardımanı (3 gün, 5 dakikada bir tur): her 30 dakikanın ilk 5 dakikasında 160 adet 429, her 2 saatte bir
// 25 başarısız giriş denemesi. Histerezis tek başına günü ≈ 12 e-postaya indirir (önceden ≈ 96); günlük sınır aşılmaz. Sınır dolduktan
// sonra o gün ilk kez görülen gerçek bir alarm (disk) yine gönderilir; ertesi günün ilk e-postası sınırın dolduğunu söyler.
$d = $nbYeni();
$nbGun0 = (int) strtotime('tomorrow', $nbT + 20 * 86400);
$nbGunluk = [];
$nbSim = $nbPosta;
$nbDisk = [100.0, 50.0];
$nbGonderSay = static function (string $to, string $konu, string $baslik, string $govde) use (&$nbGunluk, &$nbSim, &$nbSimT): bool {
    $nbGunluk[date('Y-m-d', $nbSimT)] = ($nbGunluk[date('Y-m-d', $nbSimT)] ?? 0) + 1;
    $nbSim[] = ['t' => $nbSimT, 'konu' => $konu, 'govde' => $govde];
    return true;
};
$nbSimT = $nbGun0;
$nbGirisSil = static fn () => $nbDb->delete('login_attempts', 'username = ?', ['nobetci-bombardiman']);
$nbGirisSil();
$nbDiskAlarm = null;
for ($t = $nbGun0; $t < $nbGun0 + 3 * 86400; $t += 300) {
    $nbSimT = $t;
    $dk = (int) (($t - $nbGun0) / 60) % 30;
    if ($dk < 5) {
        $nbAc($d, $t - 10, 160);
    }
    if (($t - $nbGun0) % 7200 === 0) {
        for ($i = 0; $i < 25; $i++) {
            $nbDb->insert('login_attempts', ['username' => 'nobetci-bombardiman', 'ip' => '192.0.2.' . ($i % 9), 'success' => 0,
                'created_at' => date('Y-m-d H:i:s', $t - 30)]);
        }
    }
    if ($t === $nbGun0 + 20 * 3600) {
        $nbDisk = [100.0, 2.0]; // gün sonuna doğru gerçek bir alarm
    }
    $nbKos($t, ['yedek_durum' => '', 'disk' => $nbDisk, 'inode' => [100, 50]], $nbGonderSay);
    if ($t === $nbGun0 + 2 * 86400 - 300) {
        $nbPanel = array_column(Nobetci::panelUyarilari("$d/durum.json", $t + 60), 'message'); // ikinci günün sonu
    }
    if ($nbDisk[1] === 2.0 && $nbDiskAlarm === null) {
        $nbDiskAlarm = array_values(array_filter($nbSim, static fn ($p) => str_contains($p['govde'], 'Disk %98 dolu')))[0]['t'] ?? null;
    }
}
$nbGirisSil();
$nbG = array_values($nbGunluk);
$nbUcuncu = array_values(array_filter($nbSim, static fn ($p) => isset($p['t']) && date('Y-m-d', $p['t']) === date('Y-m-d', $nbGun0 + 2 * 86400)));
$eq('nöbetçi bombardıman: günde en çok ' . Nobetci::EPOSTA_GUNLUK_TAVAN . ' e-posta (+ o gün ilk kez görülen alarm)', [
    count($nbG), max($nbG) <= Nobetci::EPOSTA_GUNLUK_TAVAN + 1, $nbG[1] <= Nobetci::EPOSTA_GUNLUK_TAVAN,
    $nbDiskAlarm !== null && $nbDiskAlarm - ($nbGun0 + 20 * 3600) <= 300,
    count(preg_grep('/günlük e-posta sınırına/', $nbPanel)),
    str_contains($nbUcuncu[0]['govde'] ?? '', date('d.m.Y', $nbGun0 + 86400) . ' günü e-posta sınırı (' . Nobetci::EPOSTA_GUNLUK_TAVAN . ') doldu'),
], [3, true, true, true, 1, true]);
if (getenv('TEST_OLCUM')) {
    printf("nöbetçi bombardıman: günlük e-posta %s (tavan %d)\n", json_encode($nbGunluk), Nobetci::EPOSTA_GUNLUK_TAVAN);
}

// --- S) Inode doluluğu (ölçüm verilir; gerçek ölçüm stat -f ile)
$d = $nbYeni();
$nbKos($nbT, ['inode' => [1000, 100]]);
$s1 = $nbDurum($d);
$nbKos($nbT + 300, ['inode' => [1000, 30]]);
$s2 = $nbDurum($d);
$nbKos($nbT + 600, ['inode' => [0, 0]]);
$s3 = $nbDurum($d)['kontroller']['inode']['ozet'];
$nbKos($nbT + 900);
$s4 = $nbDurum($d)['kontroller']['inode']['ozet'];
$eq('nöbetçi: inode doluluğu uyarı → alarm; inode sayısı bildirmeyen dosya sistemi atlanır; gerçek ölçüm', [
    $s1['aktif']['inode']['seviye'] ?? '', $s2['aktif']['inode']['seviye'] ?? '', str_contains($s2['aktif']['inode']['mesaj'] ?? '', 'inode %97 dolu'),
    str_contains($s3, 'atlandı'), (bool) preg_match('/^inode %[\d,]+ dolu, [\d.]+ boş$|atlandı/', $s4)], ['uyari', 'alarm', true, true, true]);

// --- T) Yedek deposunun yılı: yeni yıla girildiği hâlde eski yılın deposuna yazılıyorsa uyarı (alan yoksa bulgu yok)
$d = $nbYeni();
$yil = (int) date('Y', $nbT);
$nbDepo = static function (?int $depo) use ($d, $nbT, $nbKos): array {
    $j = ['son_basari' => $nbT, 'son_sonuc' => 'ok', 'boyut_db' => 1048576, 'tablo' => 36];
    if ($depo !== null) {
        $j['depo_yili'] = $depo;
    }
    file_put_contents("$d/yedek.json", json_encode($j));
    $nbKos($nbT);
    $a = Nobetci::oku("$d/durum.json")['aktif']['yedek_depo_yili'] ?? null;
    return [$a !== null && $a['kayboldu'] === null ? $a['seviye'] . '|' . $a['mesaj'] : '', Nobetci::oku("$d/durum.json")['kontroller']['yedek']['ozet']];
};
[$t1, $o1] = $nbDepo($yil);
[$t2, $o2] = $nbDepo(null);
[$t3] = $nbDepo($yil - 1);
$eq('nöbetçi: yedek deposu yılı', [$t1, str_ends_with($o1, ', depo ' . $yil), str_ends_with($o2, 'depo yılı yazılmıyor'),
    str_starts_with($t3, 'uyari|Şifreli yedekler hâlâ ' . ($yil - 1)), str_contains($t3, ($yil - 2) . ' ve önceki yılların depoları')],
    ['', true, true, true, true]);

// --- U) Bütünlük: storage altındaki .php yalnız bilinen önbellek adlarıyla (ve kayıtlı arama parçasıyla) olağan
$nbBf = static fn (array $yollar, ?array $kayitli) => Nobetci::butunlukFarklari(implode('', array_map(static fn ($y) => "!! $y\0", $yollar)), [], $kayitli);
$nbYollar = ['storage/cache/menu.cache.php', 'storage/cache/arama/arac-0123456789ab.php', 'storage/cache/arama/x.php', 'storage/cache/kabuk.php',
    'storage/cache/alt/menu.cache.php', 'storage/cache/arama/arac-0123456789ab.php5', 'storage/cache/test-k13/arama/sayfa-abcdefabcdef.php',
    'storage/cache/test-k13/a_b.cache.php', 'storage/cache/test-k13/kabuk.php', 'storage/sessions/sess_x.php', 'storage/cache/rl_ab.json',
    'storage/cache/arama/.izler', 'storage/cache/arama_dizin.cache.php'];
$eq('nöbetçi bütünlük: storage betikleri (kayıt listesi yok / boş / var)', [$nbBf($nbYollar, null), $nbBf($nbYollar, []), $nbBf($nbYollar, ['arac-0123456789ab.php'])], [
    ['storage içinde betik storage/cache/arama/x.php', 'storage içinde betik storage/cache/kabuk.php', 'storage içinde betik storage/cache/alt/menu.cache.php',
        'storage içinde betik storage/cache/arama/arac-0123456789ab.php5', 'storage içinde betik storage/cache/test-k13/kabuk.php', 'storage içinde betik storage/sessions/sess_x.php'],
    ['storage içinde betik storage/cache/arama/arac-0123456789ab.php', 'storage içinde betik storage/cache/arama/x.php', 'storage içinde betik storage/cache/kabuk.php',
        'storage içinde betik storage/cache/alt/menu.cache.php', 'storage içinde betik storage/cache/arama/arac-0123456789ab.php5', 'storage içinde betik storage/cache/test-k13/kabuk.php',
        'storage içinde betik storage/sessions/sess_x.php'],
    ['storage içinde betik storage/cache/arama/x.php', 'storage içinde betik storage/cache/kabuk.php', 'storage içinde betik storage/cache/alt/menu.cache.php',
        'storage içinde betik storage/cache/arama/arac-0123456789ab.php5', 'storage içinde betik storage/cache/test-k13/kabuk.php', 'storage içinde betik storage/sessions/sess_x.php'],
]);
$eq('nöbetçi bütünlük: kayıtlı parça listesi test kipinde yok (webroot dosyalarıyla ilgisiz)', App\Core\Arama\Dizin::kayitliParcalar(), null);

// --- O) Alıntı maskeleme ve alıcı listesi
$eq('nöbetçi: alıntı maskeleme', [Nobetci::alinti("Hata 203.0.113.9 ve 2001:db8:1::5 ali@ornek.com\x07" . str_repeat('x', 200), 60),
    Nobetci::alinti('[2026-12-09 03:00:10] ::1 ve fe80::1:2 bağlandı')],
    ['Hata *** ve *** a***@ornek.com ' . str_repeat('x', 29) . '…', '[2026-12-09 03:00:10] *** ve *** bağlandı']);
Settings::set('nobetci_eposta', 'a@ornek.com, gecersiz; b@ornek.com c@ornek.com d@ornek.com');
$eq('nöbetçi: alıcı listesi', (new Nobetci([], $nbT))->alicilar(), ['a@ornek.com', 'b@ornek.com', 'c@ornek.com']);
Settings::set('nobetci_eposta', '');
$yon = array_values(array_filter(array_map(static fn ($r) => (string) $r['email'], $nbDb->fetchAll("SELECT email FROM admins WHERE is_active = 1 AND role = 'admin' AND email <> '' ORDER BY id")),
    [Mailer::class, 'isValidAddress']));
$eq('nöbetçi: ayar boşsa yönetici adresleri', (new Nobetci([], $nbT))->alicilar(), array_slice(array_values(array_unique($yon)), 0, 3));

// --- P) Komut satırı (e-posta yok; test kipinde durum test önbelleğine yazılır)
$nbEski = is_file($nbVarsayilan) ? file_get_contents($nbVarsayilan) : null;
$cikti = [];
exec(escapeshellarg(PHP_BINARY) . ' ' . (php_ini_loaded_file() ? '-c ' . escapeshellarg((string) php_ini_loaded_file()) . ' ' : '')
    . escapeshellarg(ROOT_PATH . '/app/cli/nobetci.php') . ' --sessiz --ozet 2>&1', $cikti, $kod);
$nbCli = Nobetci::oku($nbVarsayilan);
$nbEski === null ? @unlink($nbVarsayilan) : file_put_contents($nbVarsayilan, $nbEski);
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(ROOT_PATH . '/app/cli/nobetci.php') . ' --bilinmeyen 2>&1', $nbC2, $kod2);
$eq('nöbetçi: komut satırı', [$kod, count(preg_grep('/^\s+disk\s+%/', $cikti)) === 1, array_keys($nbCli['kontroller'] ?? []), $kod2],
    [0, true, array_keys(Nobetci::KONTROLLER), 2]);

Settings::set('nobetci_eposta', '');
App\Core\Cache::clear();
$nbSil($nbKok);
