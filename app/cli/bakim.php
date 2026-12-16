<?php
declare(strict_types=1);

/**
 * Periyodik bakım (cPanel → Cron İşleri, saatte bir önerilir):
 *   php /home/KULLANICI/public_html/app/cli/bakim.php
 *
 * - Süresi dolmuş oturum dosyalarını ve sahipsiz GİB çerez kaplarını siler.
 * - Eski hız sınırı sayaçlarını, 30 günden eski giriş denemelerini, saklama süresinden (ayar audit_saklama_gun) eski yönetici
 *   işlem kayıtlarını, süresi dolmuş hesap kurtarma belirteçlerini, 90 günden eski arama kayıtlarını ve yardım penceresinin
 *   1 yıldan eski anlaşılamayan sorularını temizler.
 * - Ziyaretçi kuyruğunu aktarır, günlük toplamları üretir, 7 günden eski tam IP/UA'yı maskeler, 30 günden eski ziyaretçi
 *   ayrıntısını siler (geçmiş yeniden hesaplama bekliyorsa önce onu yapar; migration 0082; 48 saati aşarsa maskeleme beklemez).
 * - Otomatik güncellemenin okunmuş bilgi notlarını 180 gün sonra siler (uyarı/alarm kalıcı; migration 0081).
 * - Panelden alınan yedekleri (storage/backups) saklama süresi (Backup::RETENTION_DAYS) dolunca siler.
 * - Günlük dosyalarını döndürür / 12 aydan eskileri siler.
 * Yalnızca komut satırından çalışır; app/ klasörü web'e kapalıdır (.htaccess).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['HTTP_HOST'] ??= 'localhost';
$_SERVER['SCRIPT_NAME'] ??= '/index.php';
require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;

$out = [];

// 1) Oturum dosyaları
$ttl = max(1800, (int) Config::get('session.idle_timeout', 1800));
$n = 0;
foreach (glob(STORAGE_PATH . '/sessions/sess_*') ?: [] as $f) {
    if (filemtime($f) < time() - $ttl) {
        @unlink($f) && $n++;
    }
}
$out[] = "oturum: {$n} dosya silindi";

// 1b) Sahipsiz GİB çerez kapları (oturum dosyası silinince kapanış kancası çalışmaz)
$n = 0;
foreach (glob(STORAGE_PATH . '/sessions/gib_*.txt') ?: [] as $f) {
    if (filemtime($f) < time() - $ttl) {
        @unlink($f) && $n++;
    }
}
$out[] = "GİB çerez kabı: {$n} dosya silindi";

// 2) Hız sınırı sayaçları (1 günden eski)
$n = 0;
foreach (glob(STORAGE_PATH . '/cache/rl_*.json') ?: [] as $f) {
    if (filemtime($f) < time() - 86400) {
        @unlink($f) && $n++;
    }
}
$out[] = "hız sınırı: {$n} sayaç silindi";

// 3) Giriş denemeleri (30 günden eski)
try {
    $n = Database::instance()->delete('login_attempts', 'created_at < ?', [date('Y-m-d H:i:s', strtotime('-30 days'))]);
    $out[] = "giriş denemesi: {$n} kayıt silindi";
    // Yönetici işlem kayıtları: saklama süresi panelden (Yönetim → İşlem kaydı; ayar audit_saklama_gun, varsayılan 730 gün =
    // KVKK Aydınlatma Metni ile aynı 2 yıl; 0 = süresiz, hiçbir kayıt silinmez).
    $gun = App\Core\IslemKaydi::saklamaGun();
    $n = App\Core\IslemKaydi::temizle(Database::instance(), $gun);
    $out[] = 'işlem kaydı: ' . ($gun > 0 ? "{$n} kayıt silindi ({$gun} günden eski)" : 'süresiz saklanıyor, silinmedi');
    // Yönetim oturum kayıtları (admin_sessions): kapatılmış ya da 90 günden uzun süredir etkinliği olmayanlar silinir.
    try {
        $t90 = date('Y-m-d H:i:s', strtotime('-90 days'));
        $n = Database::instance()->delete('admin_sessions', '(revoked_at IS NOT NULL AND revoked_at < ?) OR last_seen_at < ?', [$t90, $t90]);
        $out[] = "yönetim oturumu: {$n} eski kayıt silindi";
    } catch (Throwable) {
        $out[] = 'yönetim oturumu: tablo yok, atlandı';
    }
    // Parola yenileme / e-posta değişikliği belirteçleri (süresi 7 günden fazla önce dolmuş olanlar)
    try {
        $n = App\Core\HesapKurtarma::prune(Database::instance());
        $out[] = "hesap kurtarma: {$n} eski belirteç kaydı silindi";
    } catch (Throwable) {
        $out[] = 'hesap kurtarma: tablo yok, atlandı';
    }
    // Hata bildirimleri: e-posta 1 yıl, kayıt 2 yıl (KVKK Aydınlatma Metni)
    try {
        $e = Database::instance()->update('hata_bildirimleri', ['eposta' => ''], "eposta <> '' AND created_at < :t", ['t' => date('Y-m-d H:i:s', strtotime('-1 year'))]);
        $k = Database::instance()->delete('hata_bildirimleri', 'created_at < ?', [date('Y-m-d H:i:s', strtotime('-2 years'))]);
        $out[] = "hata bildirimi: {$e} e-posta temizlendi, {$k} kayıt silindi";
    } catch (Throwable) {
        $out[] = 'hata bildirimi: tablo yok, atlandı';
    }
    // Kurum numarası talepleri (KVKK Aydınlatma Metni): e-posta 1 yıl; IP özeti yalnız hız sınırı için gerekir, 30 gün sonra boşaltılır;
    // reddedilen talepler 90 gün sonra silinir. Onaylanan talep kaydı bu kişisel alanlar boşaltılmış olarak kalır.
    try {
        $e = Database::instance()->update('kurum_numara_talepleri', ['eposta' => ''], "eposta <> '' AND created_at < :t", ['t' => date('Y-m-d H:i:s', strtotime('-1 year'))]);
        $h = Database::instance()->update('kurum_numara_talepleri', ['ip_hash' => ''], "ip_hash <> '' AND created_at < :t", ['t' => date('Y-m-d H:i:s', strtotime('-30 days'))]);
        $r = App\Core\KurumTalep::eskiReddedilenleriSil(Database::instance(), 90);
        $out[] = "numara talebi: {$e} e-posta, {$h} IP özeti temizlendi, {$r} eski reddedilen talep silindi";
    } catch (Throwable) {
        $out[] = 'numara talebi: tablo yok, atlandı';
    }
    // Anonim arama günlüğü (KVKK Aydınlatma Metni): 90 günden eski satırlar silinir
    try {
        $n = App\Core\Arama\Gunluk::temizle(Database::instance());
        $out[] = "arama kaydı: {$n} eski satır silindi (" . App\Core\Arama\Gunluk::SAKLAMA_GUN . ' günden eski)';
    } catch (Throwable) {
        $out[] = 'arama kaydı: tablo yok, atlandı';
    }
    // Yardım penceresinin anlaşılamayan soruları (KVKK Aydınlatma Metni): son görülmesi 1 yıldan eski satırlar silinir
    try {
        $n = App\Core\Asistan\Kayit::temizle(Database::instance());
        $out[] = "yardım penceresi: {$n} eski anlaşılamayan soru silindi (" . App\Core\Asistan\Kayit::SAKLAMA_GUN . ' günden eski)';
    } catch (Throwable) {
        $out[] = 'yardım penceresi: tablo yok, atlandı';
    }
    // Otomatik güncelleme notları (migration 0081): okunmuş/kapatılmış BİLGİ notları 180 gün sonra silinir; uyarı ve alarm silinmez
    try {
        $n = App\Core\Guncelleme\NotDeposu::temizle(Database::instance());
        $out[] = "güncelleme notu: {$n} eski bilgi notu silindi (" . App\Core\Guncelleme\NotDeposu::SAKLAMA_GUN . ' günden eski, okunmuş)';
    } catch (Throwable) {
        $out[] = 'güncelleme notu: tablo yok, atlandı';
    }
    // Çerezsiz ziyaretçi kaydı (KVKK Aydınlatma Metni): bekleyen kuyruk aktarılır, tamamlanan günlerin toplamları üretilir, tam IP/UA
    // 7×24 saat sonra maskelenir, 30 günden eski ayrıntı (tam IP) satırları ile eski kuyruk dosyaları ve günlük tuzlar silinir, 30 günden
    // eski ziyaret özetlerinin kimliği boşaltılıp saatleri yuvarlanır (App\Core\Ziyaretci\Depo).
    // Aktarım hatası silmeyi engellemez: 30 günlük saklama sınırı her koşulda uygulanır.
    try {
        $a = App\Core\Ziyaretci\Depo::aktar(Database::instance());
        $out[] = "ziyaretçi kaydı: {$a} satır aktarıldı";
    } catch (Throwable $e) {
        $out[] = 'ziyaretçi kaydı: aktarım yapılamadı (' . get_class($e) . ')';
    }
    // Migration 0082: geçmişin yeni ziyaret modeli ve bot sınıflamasıyla yeniden hesaplanması bekliyorsa bir kez yapılır
    // (yayında elle app/cli/ziyaretci-yeniden.php çalıştırılmadıysa); bitene dek tam IP/UA maskelenmez.
    try {
        if (App\Core\Ziyaretci\Depo::yenidenBekliyor(Database::instance())) {
            $y = App\Core\Ziyaretci\Depo::yenidenHesapla(Database::instance());
            $out[] = "ziyaretçi yeniden hesaplama: {$y['gun']} gün, {$y['satir']} satır, {$y['ziyaret']} ziyaret ({$y['sure_ms']} ms)";
        }
    } catch (Throwable $e) {
        // Günlüğe de yazılır: sürekli başarısızsa YENIDEN_EN_COK_SAAT sonra maskeleme beklemeden yapılır, panel uyarır
        $out[] = 'ziyaretçi yeniden hesaplama: yapılamadı (' . App\Core\Ziyaretci\Depo::hataOzeti($e) . ')';
        Logger::error('Ziyaretçi geçmişi yeniden hesaplanamadı (' . App\Core\Ziyaretci\Depo::hataOzeti($e) . '); bakım her saat yeniden dener.');
    }
    if (App\Core\Ziyaretci\Depo::yenidenGecikti(Database::instance())) {
        $out[] = 'ziyaretçi yeniden hesaplama: ' . App\Core\Ziyaretci\Depo::YENIDEN_EN_COK_SAAT . ' saati aştı; maskeleme beklemeden yapılıyor (UYARI)';
    }
    try {
        $n = App\Core\Ziyaretci\Depo::temizle(Database::instance());
        $out[] = "ziyaretçi kaydı: {$n} eski satır silindi (" . App\Core\Ziyaretci\Depo::SAKLAMA_GUN . ' günden eski)';
    } catch (Throwable) {
        $out[] = 'ziyaretçi kaydı: tablo yok, silme atlandı';
    }
} catch (Throwable $e) {
    $out[] = 'giriş denemesi: atlandı (' . $e->getMessage() . ')';
}

// 3b) TCMB döviz kurları: güncel kurlar önceden çekilir ve kalıcı yedeğe (storage/kur/tcmb-son.json, son kontrol anıyla) yazılır;
// oran sayfası ({{tablo:doviz-kurlari}}, TcmbKur::sayfa) çizimde TCMB'ye çıkmaz, yalnız bu yedekten okur.
try {
    $d = App\Tools\Dovizcevirici\TcmbKur::onceden();
    $y = App\Tools\Dovizcevirici\TcmbKur::yedek();
    $out[] = 'TCMB kurları: ' . implode(', ', array_map(static fn ($k, $v) => "{$k} {$v}", array_keys($d), $d))
        . '; yedek ' . ($y === null ? 'yok' : App\Tools\Dovizcevirici\TcmbKur::dmy($y['tablo']['tarih']) . ' (son kontrol '
            . ($y['kontrol'] > 0 ? date('d.m.Y H:i', $y['kontrol']) : '—') . ')');
} catch (Throwable $e) {
    $out[] = 'TCMB kurları: atlandı';
}

// 3c) Panel yedekleri: şifrelenmemiş tam veritabanı kopyası taşırlar; gizlilik metnindeki sunucu saklama süresi dolunca silinir.
try {
    $silinen = App\Core\Backup::pruneExpired();
    foreach ($silinen as $ad) {
        App\Core\Audit::log('yedek_sil', $ad . ' (saklama süresi doldu, ' . App\Core\Backup::RETENTION_DAYS . ' gün)', 0);
    }
    $out[] = 'panel yedeği: ' . count($silinen) . ' yedek silindi (' . App\Core\Backup::RETENTION_DAYS . ' günden eski)';
} catch (Throwable $e) {
    $out[] = 'panel yedeği: silme yapılamadı (' . get_class($e) . ')';
}

// 4) Günlükler
Logger::prune();
Logger::rotateIfLarge(STORAGE_PATH . '/logs/app-' . date('Y-m') . '.log');
$out[] = 'günlük: döndürme/temizlik yapıldı';

echo implode("\n", $out), "\n";
