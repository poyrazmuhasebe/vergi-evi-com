<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HesapKurtarma;
use App\Core\QrKod;
use App\Core\Request;
use App\Core\Session;
use App\Core\Totp;
use App\Core\Yetki;

/**
 * Yönetim → Profilim: rol ve izinler, son giriş, iki adımlı doğrulama (isteğe bağlı; aç/kapat, kurtarma kodları),
 * açık oturumlar ("diğer oturumları kapat"). Her yönetici yalnız kendi hesabını yönetir.
 * 2FA açma/kapatma ve kod yenileme mevcut parolayı ve (açıkken) geçerli bir kodu ister.
 */
final class ProfileController extends AdminController
{
    private const SETUP_KEY = '2fa_kurulum';
    private const CODES_KEY = '2fa_yeni_kodlar';

    public function index(Request $req): void
    {
        $u = Auth::user();
        $db = Database::instance();
        $this->view('admin/profil/index', [
            'u' => $u,
            'rolAdi' => Yetki::rolAdi($u['role']),
            'izinler' => array_map(static fn (string $i): string => Yetki::IZINLER[$i] ?? $i, Yetki::izinler($u['role'])),
            'totpOn' => (int) $u['totp_enabled'] === 1,
            'kalanKod' => (int) $u['totp_enabled'] === 1 ? Totp::recoveryLeft($db, (int) $u['id']) : 0,
            'oturumlar' => $db->fetchAll('SELECT id, ip, user_agent, created_at, last_seen_at FROM admin_sessions WHERE admin_id = ? AND revoked_at IS NULL AND last_seen_at >= ? ORDER BY last_seen_at DESC LIMIT 50', [(int) $u['id'], Auth::sessionCutoff()]),
            'buOturum' => Auth::currentSessionId(),
            'epostaBekleyen' => HesapKurtarma::pendingEmailChange((int) $u['id']),
        ]);
    }

    /**
     * E-posta değişikliği isteği: parola (+ 2FA açıksa kod) ister; onay bağlantısı MEVCUT adrese, doğrulama bağlantısı
     * YENİ adrese gider; ikisi de onaylanınca adres değişir. Mevcut adres yoksa yalnız tam yönetici başlatabilir.
     */
    public function emailChange(Request $req): void
    {
        $u = Auth::user();
        $ok = (int) $u['totp_enabled'] === 1 ? $this->confirmWithCode($u, $req) : $this->passwordOk((int) $u['id'], (string) $req->input('parola', ''), $req->ip());
        if (!$ok) {
            if ((int) $u['totp_enabled'] !== 1) {
                $this->flash('error', 'Parola hatalı.');
            }
            $this->redirect(admin_path('profil') . '#guv-eposta');
        }
        $r = HesapKurtarma::requestEmailChange($u, $req->str('yeni_eposta'), $req->ip());
        if (!$r['ok']) {
            $this->flash('error', $r['error']);
        } else {
            $this->flash('success', $r['onayEski']
                ? 'Onay bağlantısı mevcut adresinize, doğrulama bağlantısı yeni adrese gönderildi. Adres, iki bağlantı da 24 saat içinde onaylanınca değişir.'
                : 'Doğrulama bağlantısı yeni adrese gönderildi. Adres, bağlantı 24 saat içinde açılıp onaylanınca kaydedilir.');
        }
        $this->redirect(admin_path('profil') . '#guv-eposta');
    }

    public function emailCancel(Request $req): void
    {
        $u = Auth::user();
        $n = HesapKurtarma::cancelEmailChange((int) $u['id']);
        if ($n > 0) {
            Audit::log('eposta_degisiklik_iptal', 'Bekleyen e-posta değişikliği profilden iptal edildi', null, 'yönetici: ' . $u['username']);
        }
        $this->flash($n > 0 ? 'success' : 'info', $n > 0 ? 'Bekleyen e-posta değişikliği iptal edildi.' : 'Bekleyen bir istek yok.');
        $this->redirect(admin_path('profil') . '#guv-eposta');
    }

    /**
     * E-postadaki onay/doğrulama bağlantısı (oturum gerekmez; belirteç adresin sahibi olduğunu kanıtlar). GET yalnız
     * özeti gösterir — e-posta tarayıcılarının bağlantı ön izlemesi onay vermesin diye onay/iptal POST ile yapılır.
     */
    public function confirmEmail(Request $req): void
    {
        \App\Core\Response::noReferrer();
        $token = mb_substr($req->str('t'), 0, 64);
        if (!$req->isPost()) {
            AuthController::crossSiteReload($req);
        }
        $f = HesapKurtarma::emailChangeByToken($token);
        $sonuc = null;
        if ($f !== null && $req->isPost()) {
            if ($req->str('islem') === 'iptal') {
                HesapKurtarma::cancelEmailChangeByToken($token);
                $sonuc = ['ok' => true, 'tamam' => false, 'message' => 'E-posta değişikliği isteği iptal edildi; adres değişmedi. İsteği siz yapmadıysanız parolanızı değiştirin.'];
            } else {
                $sonuc = HesapKurtarma::confirmEmailChange($token);
            }
            $f = null;
        }
        $this->view('admin/profil/eposta-onay', [
            'f' => $f,
            'token' => $f !== null ? $token : '',
            'sonuc' => $sonuc,
            'yeniMaske' => $f !== null ? HesapKurtarma::maskEmail((string) $f['row']['new_email']) : '',
        ], $f === null && $sonuc === null ? 410 : 200);
    }

    /** Kurulum sayfası: yeni sır üretir (oturumda şifreli, 10 dk), QR + elle girilecek anahtar. */
    public function setup(Request $req): void
    {
        $u = Auth::user();
        if ((int) $u['totp_enabled'] === 1) {
            $this->redirect(admin_path('profil'));
        }
        $s = Session::get(self::SETUP_KEY);
        $secret = is_array($s) && time() - (int) ($s['at'] ?? 0) < 600 ? Totp::decryptSecret((string) $s['sir']) : null;
        if ($secret === null) {
            $secret = Totp::newSecret();
            Session::set(self::SETUP_KEY, ['sir' => Totp::encryptSecret($secret), 'at' => time()]);
        }
        $issuer = (string) setting('site_name', 'Site Adı');
        $uri = Totp::uri($secret, (string) $u['username'], $issuer);
        $this->view('admin/profil/iki-adimli', [
            'qr' => QrKod::svg($uri, 'Doğrulayıcı uygulamayla taranacak QR kod'),
            'anahtar' => Totp::grouped($secret),
            'issuer' => $issuer,
            'hesap' => (string) $u['username'],
            'error' => Session::pullFlash('2fa_error'),
        ]);
    }

    public function enable(Request $req): void
    {
        $u = Auth::user();
        $db = Database::instance();
        $s = Session::get(self::SETUP_KEY);
        $secret = is_array($s) && time() - (int) ($s['at'] ?? 0) < 600 ? Totp::decryptSecret((string) $s['sir']) : null;
        if ((int) $u['totp_enabled'] === 1) {
            $this->redirect(admin_path('profil'));
        }
        if ($secret === null) {
            $this->flash('error', 'Kurulum süresi doldu; yeni bir QR kod oluşturuldu.');
            $this->redirect(admin_path('profil/iki-adimli'));
        }
        if (!$this->passwordOk((int) $u['id'], (string) $req->input('parola', ''), $req->ip())) {
            Session::flash('2fa_error', 'Parola hatalı.');
            $this->redirect(admin_path('profil/iki-adimli'));
        }
        $step = Totp::verify($secret, $req->str('kod'));
        if ($step === null) {
            Session::flash('2fa_error', 'Kod doğrulanamadı. Uygulamadaki güncel 6 haneli kodu girin; telefonunuzun saatinin otomatik ayarlı olduğundan emin olun.');
            $this->redirect(admin_path('profil/iki-adimli'));
        }
        $db->update('admins', ['totp_secret' => Totp::encryptSecret($secret), 'totp_enabled' => 1, 'totp_last_step' => $step,
            'totp_enabled_at' => Database::now()], 'id = :id', ['id' => (int) $u['id']]);
        Session::forget(self::SETUP_KEY);
        $codes = Totp::regenerateRecovery($db, (int) $u['id']);
        Session::set(self::CODES_KEY, ['kodlar' => $codes, 'at' => time()]);
        Auth::refresh();
        Audit::log('2fa_ac', 'İki adımlı doğrulama açıldı');
        $this->flash('success', 'İki adımlı doğrulama açıldı. Kurtarma kodlarınızı şimdi güvenli bir yere kaydedin.');
        $this->redirect(admin_path('profil/kurtarma-kodlari'));
    }

    public function disable(Request $req): void
    {
        $u = Auth::user();
        $db = Database::instance();
        if (!$this->confirmWithCode($u, $req)) {
            $this->redirect(admin_path('profil'));
        }
        $db->update('admins', ['totp_secret' => null, 'totp_enabled' => 0, 'totp_last_step' => null, 'totp_enabled_at' => null], 'id = :id', ['id' => (int) $u['id']]);
        $db->query('DELETE FROM admin_recovery_codes WHERE admin_id = ?', [(int) $u['id']]);
        Auth::refresh();
        Audit::log('2fa_kapat', 'İki adımlı doğrulama kapatıldı');
        $this->flash('success', 'İki adımlı doğrulama kapatıldı.');
        $this->redirect(admin_path('profil'));
    }

    public function regenerateCodes(Request $req): void
    {
        $u = Auth::user();
        if ((int) $u['totp_enabled'] !== 1 || !$this->confirmWithCode($u, $req)) {
            $this->redirect(admin_path('profil'));
        }
        Session::set(self::CODES_KEY, ['kodlar' => Totp::regenerateRecovery(Database::instance(), (int) $u['id']), 'at' => time()]);
        Audit::log('2fa_kodlar', 'Kurtarma kodları yenilendi');
        $this->flash('success', 'Yeni kurtarma kodları oluşturuldu; eski kodlar artık geçersiz.');
        $this->redirect(admin_path('profil/kurtarma-kodlari'));
    }

    /** Kurulumda yeni anahtar üret (POST + CSRF; GET yan etkisizdir — başka siteden gelen bağlantı sırrı değiştiremez). */
    public function newSecret(Request $req): void
    {
        Session::forget(self::SETUP_KEY);
        $this->redirect(admin_path('profil/iki-adimli'));
    }

    /**
     * Yeni kurtarma kodları: kullanıcı "Kaydettim" (POST) diyene kadar ya da 15 dakika gösterilir. GET yalnız okur; başka
     * siteden gelen bir bağlantı gösterimi tüketemez.
     */
    public function codes(Request $req): void
    {
        $s = Session::get(self::CODES_KEY);
        $codes = is_array($s) && isset($s['kodlar'], $s['at']) && time() - (int) $s['at'] < 900 ? $s['kodlar'] : (is_array($s) && array_is_list($s) ? $s : null);
        if (!is_array($codes) || $codes === []) {
            Session::forget(self::CODES_KEY);
            $this->flash('info', 'Kurtarma kodları yalnız oluşturuldukları anda bir kez gösterilir. Gerekirse yeni kodlar oluşturun.');
            $this->redirect(admin_path('profil'));
        }
        $this->view('admin/profil/kurtarma-kodlari', ['codes' => array_values(array_map('strval', $codes))]);
    }

    /** "Kaydettim": kodlar oturumdan silinir (bir daha gösterilmez). */
    public function codesDone(Request $req): void
    {
        Session::forget(self::CODES_KEY);
        $this->redirect(admin_path('profil'));
    }

    public function closeSession(Request $req, string $id): void
    {
        $u = Auth::user();
        $sid = (int) $id;
        if ($sid === Auth::currentSessionId()) {
            $this->flash('error', 'Bu oturumu kapatmak için "Çıkış" düğmesini kullanın.');
            $this->redirect(admin_path('profil'));
        }
        $n = Database::instance()->query('UPDATE admin_sessions SET revoked_at = ? WHERE id = ? AND admin_id = ? AND revoked_at IS NULL',
            [Database::now(), $sid, (int) $u['id']])->rowCount();
        if ($n > 0) {
            Audit::log('oturum_kapat', 'Bir oturum kapatıldı');
        }
        $this->flash($n > 0 ? 'success' : 'error', $n > 0 ? 'Oturum kapatıldı.' : 'Oturum bulunamadı.');
        $this->redirect(admin_path('profil'));
    }

    public function closeOthers(Request $req): void
    {
        $u = Auth::user();
        $n = Auth::revokeSessions((int) $u['id'], Auth::currentSessionId());
        Audit::log('oturum_kapat', 'Diğer oturumlar kapatıldı (' . $n . ')');
        $this->flash('success', $n > 0 ? 'Diğer ' . $n . ' oturum kapatıldı.' : 'Açık başka oturum yok.');
        $this->redirect(admin_path('profil'));
    }

    /** Parola + (2FA açıksa) doğrulayıcı ya da kurtarma kodu. Hata mesajını flash'a yazar. */
    private function confirmWithCode(array $u, Request $req): bool
    {
        $db = Database::instance();
        if (!$this->passwordOk((int) $u['id'], (string) $req->input('parola', ''), $req->ip())) {
            $this->flash('error', 'Parola hatalı.');
            return false;
        }
        if (($kilit = Auth::twoFactorLocked((int) $u['id'])) !== null) {
            $this->flash('error', 'Çok fazla hatalı doğrulama kodu girildi. ' . $kilit . ' sonra tekrar deneyin.');
            return false;
        }
        $row = $db->fetch('SELECT totp_secret, totp_last_step FROM admins WHERE id = ?', [(int) $u['id']]);
        $code = $req->str('kod');
        $secret = Totp::decryptSecret($row['totp_secret'] ?? null);
        $last = isset($row['totp_last_step']) ? (int) $row['totp_last_step'] : null;
        if ($secret !== null && ($step = Totp::verify($secret, $code, $last)) !== null) {
            $db->query('UPDATE admins SET totp_last_step = ? WHERE id = ?', [$step, (int) $u['id']]);
            return true;
        }
        if ($code !== '' && Totp::useRecovery($db, (int) $u['id'], $code)) {
            return true;
        }
        $this->recordFailure((string) $u['username'], $req->ip());
        $this->flash('error', 'Doğrulama kodu hatalı.');
        return false;
    }

    private function passwordOk(int $id, string $password, string $ip): bool
    {
        $u = Auth::user();
        if (Auth::isLocked((string) $u['username'], $ip)) {
            return false;
        }
        $hash = (string) Database::instance()->value('SELECT password_hash FROM admins WHERE id = ?', [$id]);
        if ($password !== '' && $hash !== '' && password_verify($password, $hash)) {
            return true;
        }
        $this->recordFailure((string) $u['username'], $ip);
        return false;
    }

    /** Hatalı parola/kod: giriş kilidiyle aynı sayaca yazılır (parola/kod kendisi yazılmaz). */
    private function recordFailure(string $username, string $ip): void
    {
        Database::instance()->insert('login_attempts', ['username' => mb_substr($username, 0, 100), 'ip' => $ip, 'success' => 0, 'created_at' => Database::now()]);
        Audit::log('2fa_dogrulama_hatali', 'Profil işleminde hatalı parola ya da kod');
    }
}
