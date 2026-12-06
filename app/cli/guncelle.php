<?php
declare(strict_types=1);

/**
 * Otomatik güncelleme (cron, SAATTE BİR): Yönetim → Otomatik güncelleme ekranındaki komut satırı.
 *   Linux  (crontab -e):      0 * * * * PHP_YOLU '/…/app/cli/guncelle.php' >/dev/null 2>&1     (PHP_YOLU: command -v php; panel gerçek yolu gösterir)
 *   Linux  (/etc/cron.d/…):   0 * * * * KULLANICI PHP_YOLU '/…/app/cli/guncelle.php' >/dev/null 2>&1
 *   cPanel (Cron İşleri):     PHP_YOLU '/home/KULLANICI/public_html/app/cli/guncelle.php' >/dev/null 2>&1   (zaman alanları ayrı)
 * Elle deneme: sudo -u KULLANICI PHP_YOLU '/…/app/cli/guncelle.php' --zorla — root ile ÇALIŞTIRMAYIN (kilit/günlük dosyası root'a kalır).
 *
 * Sunucu saati UTC ya da başka bir dilim olabilir: betik Europe/Istanbul saatine bakar; saat 03:00 veya sonrasıysa ve bugün henüz
 * çalışmadıysa (ayar otomatik_guncelleme_son_calisma) aktif kaynakları sorgular (03:00'te ilk tik; sunucu kapalıysa sonraki saatte telafi).
 * Ayar (otomatik_guncelleme_aktif) kapalıysa HİÇBİR ŞEY yapmaz. Dosya kilidi çift çalışmayı engeller.
 * Seçenekler (elle/test): --zorla (saat ve "bugün çalıştı" denetimini atlar), --kaynak=KOD (yalnız o kaynak).
 * Ön deneme (OG v2 İP-4; yalnız bu sunucunun GELİŞTİRME kopyası, env != production): --on-deneme [--testsiz] — 02:30'da vgdev
 *   kaynakları sorgular, gölgede dener, geliştirme DB'sine uygular, HTTP duman + test alt kümesi, karar dosyası (config og_on_deneme_dosyasi,
 *   varsayılan /var/lib/vergievi-og/on-deneme.json). Canlı 03:00 koşusu dosyayı ayar og_on_deneme kipine göre okur:
 *   --on-deneme-kipi=kapali|izle|zorunlu (cPanel varsayılanı kapali: yalnız gölge). Bkz. docs/denetim/og-v2-mimari.md §6.
 * Günlük: storage/logs/guncelleme.log. Yalnızca komut satırından çalışır (web'de 404; app/ klasörü zaten kapalı).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Guncelleme\Yonetici;
use App\Core\Logger;

$zorla = false;
$kod = null;
$onDeneme = false;
$testsiz = false;
$kip = null;
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--zorla') {
        $zorla = true;
    } elseif ($a === '--on-deneme') {
        $onDeneme = true;
    } elseif ($a === '--testsiz') {
        $testsiz = true;
    } elseif (str_starts_with($a, '--on-deneme-kipi=')) {
        $kip = substr($a, 17);
        if (!in_array($kip, App\Core\Guncelleme\OnDeneme::KIPLER, true)) {
            fwrite(STDERR, "Geçersiz kip (kapali | izle | zorunlu).\n");
            exit(2);
        }
    } elseif (str_starts_with($a, '--kaynak=')) {
        $kod = substr($a, 9);
        if (!preg_match('/^[a-z0-9_]{2,60}$/', $kod)) {
            fwrite(STDERR, "Geçersiz kaynak kodu.\n");
            exit(2);
        }
    } elseif ($a === '--yardim' || $a === '-h') {
        echo "Kullanım: php app/cli/guncelle.php [--zorla] [--kaynak=KOD]\n"
            . "         php app/cli/guncelle.php --on-deneme [--testsiz]     (yalnız GELİŞTİRME kopyası: uygula + duman + test, karar dosyası)\n"
            . "         php app/cli/guncelle.php --on-deneme-kipi=kapali|izle|zorunlu   (canlı: ön deneme kararının kullanımı)\n";
        exit(0);
    } else {
        fwrite(STDERR, "Bilinmeyen seçenek: {$a}\n");
        exit(2);
    }
}

$gunluk = STORAGE_PATH . '/logs/guncelleme.log';
$yaz = static function (string $satir) use ($gunluk): void {
    $s = '[' . date('Y-m-d H:i:s') . '] ' . $satir . "\n";
    if (!is_dir(dirname($gunluk))) {
        @mkdir(dirname($gunluk), 0775, true);
    }
    $yeni = !is_file($gunluk);
    if (@file_put_contents($gunluk, $s, FILE_APPEND | LOCK_EX) === false) {
        fwrite(STDERR, "Günlük dosyası yazılamıyor (storage/logs/guncelleme.log) — sahibini/iznini düzeltin.\n");
    } elseif ($yeni) {
        @chmod($gunluk, 0664); // cron ve web kullanıcısı aynı grupta ise ikisi de yazabilsin
    }
    echo $s;
};

if ($kip !== null) {
    App\Core\Guncelleme\OnDeneme::kipAyarla($kip);
    $yaz('Ön deneme kipi: ' . $kip . '.');
    exit(0);
}

if ($onDeneme) {
    // Ön deneme (OG v2 İP-4): YALNIZ geliştirme kopyasında çalıştırın (değerleri bu veritabanına gerçekten uygular).
    if ((string) App\Core\Config::get('env', 'production') === 'production') {
        fwrite(STDERR, "--on-deneme üretim ortamında (config env=production) çalışmaz; geliştirme kopyasında çalıştırın.\n");
        exit(2);
    }
    @set_time_limit(0);
    $karar = (new App\Core\Guncelleme\OnDeneme(null, null, null, null, !$testsiz))->calistir();
    $kapsanan = count(array_filter($karar['degisiklikler'], static fn (array $d): bool => $d['karar'] === 'gecti'));
    $yaz(sprintf('Ön deneme: %s%s — %d aday (%d geçti); duman %s; test %s; dosya %s.', $karar['sonuc'], $karar['neden'] !== '' ? ' (' . $karar['neden'] . ')' : '',
        count($karar['degisiklikler']), $kapsanan, $karar['duman'] !== null ? $karar['duman']['durum'] . ' ' . $karar['duman']['sayfa'] . ' sayfa' : 'yok',
        $karar['testler'] !== null ? $karar['testler']['alt_kume'] . ' ' . $karar['testler']['ok'] . '/' . $karar['testler']['hata'] . ' ' . $karar['testler']['sure_sn'] . ' sn' : 'yok',
        $karar['yazildi'] ? 'yazıldı' : 'YAZILAMADI (' . App\Core\Guncelleme\OnDeneme::dosyaYolu() . ')'));
    Logger::rotateIfLarge($gunluk);
    exit($karar['yazildi'] ? 0 : 1);
}

try {
    $r = (new Yonetici())->cron($zorla, $kod);
} catch (Throwable $e) {
    Logger::error('guncelle.php: ' . $e->getMessage());
    $yaz('HATA: beklenmeyen hata (' . (new ReflectionClass($e))->getShortName() . '); ayrıntı hata günlüğünde.');
    exit(1);
}

if (!$r['calisti']) {
    // Kapalı / zamanı değil: sessizce çık (saatte bir çalışır; günlüğü doldurmaz). Diğer nedenler günlüğe yazılır.
    $neden = ['kilitli' => 'Başka bir güncelleme koşusu sürüyor; çıkıldı.',
        'kilit_yazilamiyor' => App\Core\Guncelleme\Kilit::YAZILAMIYOR_MESAJI . ' (' . App\Core\Guncelleme\Kilit::gorunenYol('guncelleme-cron') . '; bu komutu cron kullanıcısıyla çalıştırın, root ile değil).',
        'tablo_yok' => 'Veritabanı güncellemesi bekleniyor (guncelleme_* tabloları yok).',
        'kaynak_yok' => 'Kaynak bulunamadı: ' . (string) $kod];
    if (isset($neden[$r['neden']])) {
        $yaz($neden[$r['neden']]);
    } elseif ($zorla || $kod !== null) {
        echo $r['neden'] === 'kapali' ? "Otomatik güncelleme kapalı (Yönetim → Otomatik güncelleme).\n" : "Çalışma zamanı değil.\n";
    }
    exit($r['neden'] === 'kilitli' || $r['neden'] === 'kapali' || $r['neden'] === 'zamani_degil' ? 0 : 1);
}

$say = ['guncel' => 0, 'guncelleme_var' => 0, 'hata' => 0, 'karantina' => 0, 'eksik' => 0, 'okunamadi' => 0];
foreach ($r['sonuclar'] as $s) {
    $say[$s['durum']] = ($say[$s['durum']] ?? 0) + 1;
    $yaz(sprintf('%-24s %-15s %s (%d ms)', $s['kod'], $s['durum'], $s['mesaj'], $s['sure_ms']));
}
foreach ($r['golge'] ?? [] as $g) {
    $yaz(sprintf('Gölge [%s]: %s%s (%d ms)%s', implode(', ', $g['kodlar']), $g['durum'], $g['neden'] !== '' ? ' — ' . $g['neden'] : '', $g['sure_ms'], $g['alarm'] ? ' ALARM' : ''));
}
// Notlar: kalıcı olarak guncelleme_not tablosuna ve storage/logs/guncelleme-notlari.log'a yazıldı (NotDeposu); burada cron günlüğüne de
// basılır. Başlık kod kalıbıdır, tek satır (Notlar::temizle).
foreach (App\Core\Guncelleme\Notlar::bellek() as $n) {
    if ($n['onem'] !== App\Core\Guncelleme\Notlar::BILGI || in_array($n['tur'], ['uygulandi', 'ozet', 'duzeldi'], true)) {
        $yaz(sprintf('NOT %s %s: %s', strtoupper((string) $n['onem']), (string) ($n['kod'] ?? '-'), (string) $n['baslik']));
    }
}
$yaz(sprintf('Bitti: %d kaynak — %d güncel, %d güncelleme var, %d karantina, %d eksik/okunamadı, %d hata.', count($r['sonuclar']), $say['guncel'],
    $say['guncelleme_var'], $say['karantina'], $say['eksik'] + $say['okunamadi'], $say['hata']));
Logger::rotateIfLarge($gunluk);
exit(0);
