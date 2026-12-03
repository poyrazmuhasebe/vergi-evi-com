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
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--zorla') {
        $zorla = true;
    } elseif (str_starts_with($a, '--kaynak=')) {
        $kod = substr($a, 9);
        if (!preg_match('/^[a-z0-9_]{2,60}$/', $kod)) {
            fwrite(STDERR, "Geçersiz kaynak kodu.\n");
            exit(2);
        }
    } elseif ($a === '--yardim' || $a === '-h') {
        echo "Kullanım: php app/cli/guncelle.php [--zorla] [--kaynak=KOD]\n";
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

$say = ['guncel' => 0, 'guncelleme_var' => 0, 'hata' => 0];
foreach ($r['sonuclar'] as $s) {
    $say[$s['durum']] = ($say[$s['durum']] ?? 0) + 1;
    $yaz(sprintf('%-24s %-15s %s (%d ms)', $s['kod'], $s['durum'], $s['mesaj'], $s['sure_ms']));
}
$yaz(sprintf('Bitti: %d kaynak — %d güncel, %d güncelleme var, %d hata.', count($r['sonuclar']), $say['guncel'], $say['guncelleme_var'], $say['hata']));
Logger::rotateIfLarge($gunluk);
exit(0);
