<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Backup;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;

/**
 * Yönetim paneli → Yedekleme (yalnız tam yetkili). Yedekler sunucuda storage/backups/ altında kalıcı saklanır.
 * İndirme ve silme parola tekrarı ister (password_verify; hatalı denemeler login_attempts'e yazılır ve giriş kilidiyle
 * aynı sınıra tabidir). Dosya yalnız listede kayıtlı adla bulunur (yol geçişi koruması). Tüm işlemler audit_log'a yazılır.
 */
final class BackupController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requireRole('admin');
        $dirOk = true;
        $dirError = '';
        $cleaned = 0;
        try {
            Backup::ensureDir();
            // Yarıda kalmış (ör. php-fpm 120 sn sınırında öldürülmüş) yedeklemenin artıkları: yedek sürmüyorsa silinir.
            if (($cleaned = Backup::cleanupIfIdle()) > 0) {
                Audit::log('yedek_artik_temizlendi', $cleaned . ' dosya');
            }
        } catch (\Throwable $e) {
            $dirOk = false;
            $dirError = $e->getMessage();
        }
        $free = function_exists('disk_free_space') ? @disk_free_space(Backup::dir()) : false;
        $this->view('admin/backup/index', [
            'backups' => Backup::all(),
            'status' => Backup::status(),
            'cleaned' => $cleaned,
            'queued' => Backup::queued(),
            'storageWarning' => Backup::storageWarning(),
            'largeBytes' => Backup::LARGE_BYTES,
            'dirOk' => $dirOk,
            'dirError' => $dirError,
            'zipOk' => Backup::zipAvailable(),
            'dumpBin' => Backup::dumpBinary() !== null,
            'free' => is_float($free) ? (int) $free : null,
            'dbEstimate' => Backup::estimateDbBytes(),
        ]);
    }

    public function create(Request $req): void
    {
        $this->requireRole('admin');
        $type = $req->str('tur');
        if (!isset(Backup::TYPES[$type])) {
            $this->flash('error', 'Geçerli bir yedek türü seçin.');
            $this->redirect(admin_path('yedekleme'));
        }
        $withConfig = self::bool($req->input('yapilandirma')) === 1;
        $user = Auth::user();
        $opt = [
            'config' => $withConfig,
            'logs' => self::bool($req->input('gunlukler')) === 1,
            'fast' => self::bool($req->input('hizli')) === 1,
            'by' => (string) ($user['username'] ?? ''),
            'admin_id' => (int) ($user['id'] ?? 0),
        ];
        try {
            // Büyük yedek (ya da "arka planda" seçimi): web isteği php-fpm'in 120 sn sınırına takılmasın diye kuyruğa yazılır;
            // sunucudaki zamanlanmış görev (app/cli/yedek.php, dakikada bir) alır.
            $estimate = Backup::estimate($type, $withConfig, $opt['logs']);
            if (self::bool($req->input('arka')) === 1 || $estimate > Backup::LARGE_BYTES) {
                $f = Backup::queue($type, $opt);
                Audit::log('yedek_kuyruk', Backup::TYPES[$type] . ' (' . Backup::human($estimate) . ' tahmini)' . ($withConfig ? ' — yapılandırma dahil' : '') . ' ' . $f);
                $this->flash('info', 'Yedek isteği kuyruğa alındı (tahmini ' . Backup::human($estimate) . '). Sunucudaki zamanlanmış görev birkaç dakika içinde alır; bu sayfayı sonra yenileyin.');
                $this->redirect(admin_path('yedekleme'));
            }
            $meta = Backup::create($type, $opt);
            Audit::log('yedek_olustur', $meta['name'] . ' (' . Backup::human((int) $meta['size']) . ')' . ($meta['config_included'] ? ' — yapılandırma dahil' : ''));
            $msg = 'Yedek oluşturuldu: ' . $meta['name'] . ' (' . Backup::human((int) $meta['size']) . ', ' . $meta['seconds'] . ' sn).';
            if ($meta['config_included']) {
                $msg .= ' Dikkat: bu yedek veritabanı parolası ve app_key içerir (şifreli sırlar çözülebilir).';
            }
            $this->flash('success', $msg);
        } catch (\Throwable $e) {
            Logger::error('Yedek oluşturulamadı: ' . $e->getMessage());
            Audit::log('yedek_hata', Backup::TYPES[$type] . ': ' . mb_substr($e->getMessage(), 0, 200));
            $this->flash('error', $e instanceof \RuntimeException || $e instanceof \InvalidArgumentException
                ? $e->getMessage() : 'Yedek oluşturulamadı; ayrıntı hata günlüğünde.');
        }
        $this->redirect(admin_path('yedekleme'));
    }

    public function download(Request $req): void
    {
        $this->requireRole('admin');
        $name = $req->str('ad');
        $path = $this->authorize($req, $name, 'indir');
        Audit::log('yedek_indir', $name);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        @set_time_limit(0);
        http_response_code(200);
        header('Content-Type: ' . (str_ends_with($name, '.zip') ? 'application/zip' : (str_ends_with($name, '.gz') ? 'application/gzip' : 'application/sql')));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex, nofollow');
        header('X-Accel-Buffering: no'); // nginx yedeği geçici diske tamponlamasın
        $fh = fopen($path, 'rb');
        if ($fh !== false) {
            fpassthru($fh);
            fclose($fh);
        }
        exit;
    }

    public function delete(Request $req): void
    {
        $this->requireRole('admin');
        $name = $req->str('ad');
        $this->authorize($req, $name, 'sil');
        if (Backup::delete($name)) {
            Audit::log('yedek_sil', $name);
            $this->flash('success', 'Yedek silindi: ' . $name);
        } else {
            $this->flash('error', 'Yedek silinemedi.');
        }
        $this->redirect(admin_path('yedekleme'));
    }

    /** Parola tekrarı + listede kayıtlı ad. Başarısızsa listeye döner (hiçbir dosya gönderilmez). */
    private function authorize(Request $req, string $name, string $action): string
    {
        $user = Auth::user();
        $ip = Request::clientIp();
        $username = (string) ($user['username'] ?? '');
        $back = admin_path('yedekleme');
        if ($user === null || Auth::isLocked($username, $ip)) {
            $this->flash('error', 'Çok fazla hatalı parola denemesi. 15 dakika sonra tekrar deneyin.');
            $this->redirect($back);
        }
        $path = Backup::path($name);
        if ($path === null) {
            Audit::log('yedek_gecersiz_ad', $action . ': ' . mb_substr(preg_replace('/[^\x20-\x7E]/', '?', $name) ?? '', 0, 120));
            $this->flash('error', 'Yedek bulunamadı.');
            $this->redirect($back);
        }
        $db = Database::instance();
        $hash = (string) $db->value('SELECT password_hash FROM admins WHERE id = ? AND is_active = 1', [(int) $user['id']]);
        $raw = $req->input('parola', '');
        $password = is_string($raw) ? $raw : ''; // parola[] gibi dizi gönderimi: uyarısız red
        if ($password === '' || $hash === '' || !password_verify($password, $hash)) {
            $db->insert('login_attempts', ['username' => mb_substr($username, 0, 100), 'ip' => $ip, 'success' => 0, 'created_at' => Database::now()]);
            Audit::log('yedek_parola_hatali', $action . ': ' . $name);
            $this->flash('error', 'Parola hatalı. Yedeği ' . ($action === 'sil' ? 'silmek' : 'indirmek') . ' için parolanızı yeniden girin.');
            $this->redirect($back);
        }
        return $path;
    }
}
