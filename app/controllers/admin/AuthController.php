<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\HesapKurtarma;
use App\Core\Request;
use App\Core\Session;

final class AuthController extends AdminController
{
    public function loginForm(Request $req): void
    {
        if ((int) Database::instance()->value('SELECT COUNT(*) FROM admins') === 0) {
            $this->redirect(admin_path('kurulum'));
        }
        if (Auth::check()) {
            $this->redirect(admin_path());
        }
        if (Auth::twoFactorPending() !== null) {
            $this->redirect(admin_path('giris/dogrulama'));
        }
        $this->view('admin/login', ['error' => Session::pullFlash('login_error')]);
    }

    public function login(Request $req): void
    {
        $username = mb_substr($req->str('username'), 0, 60);
        $password = is_string($p = $req->input('password', '')) ? $p : '';
        $ip = $req->ip(); // trust_proxy açık ve istek güvenilir vekilden geliyorsa CF-Connecting-IP / X-Forwarded-For (Request::clientIp); kilit anahtarı IPv6 /64

        if (Auth::isLocked($username, $ip)) {
            Session::flash('login_error', 'Çok fazla hatalı deneme yapıldı. 15 dakika sonra tekrar deneyin.');
            $this->redirect(admin_path('giris'));
        }
        if ($username === '' || $password === '' || !Auth::attempt($username, $password, $ip)) {
            usleep(random_int(200000, 500000));
            Session::flash('login_error', 'Kullanıcı adı veya parola hatalı.');
            $this->redirect(admin_path('giris'));
        }
        if (!Auth::check() && Auth::twoFactorPending() !== null) {
            $this->redirect(admin_path('giris/dogrulama'));
        }
        $this->lastLoginNotice();
        $this->redirect(admin_path());
    }

    /** İkinci adım: doğrulayıcı uygulama kodu ya da kurtarma kodu. */
    public function verify(Request $req): void
    {
        if (Auth::check()) {
            $this->redirect(admin_path());
        }
        if (Auth::twoFactorPending() === null) {
            Session::flash('login_error', 'Doğrulama süresi doldu. Lütfen yeniden giriş yapın.');
            $this->redirect(admin_path('giris'));
        }
        $error = null;
        if ($req->isPost()) {
            $code = mb_substr($req->str('kod') !== '' ? $req->str('kod') : $req->str('kurtarma'), 0, 40);
            $r = Auth::completeTwoFactor($code, $req->ip());
            if ($r['ok']) {
                if ($r['message'] !== '') {
                    $this->flash('warning', $r['message']);
                } else {
                    $this->lastLoginNotice();
                }
                $this->redirect(admin_path());
            }
            usleep(random_int(200000, 500000));
            if ($r['restart']) {
                Session::flash('login_error', $r['message']);
                $this->redirect(admin_path('giris'));
            }
            $error = $r['message'];
        }
        $this->view('admin/login-dogrulama', ['error' => $error]);
    }

    public function logout(Request $req): void
    {
        if (Auth::check()) {
            Audit::log('cikis', 'Yönetici çıkışı');
        }
        Auth::logout();
        $this->redirect(admin_path('giris'));
    }

    public function changePassword(Request $req): void
    {
        $user = Auth::user();
        $error = null;
        if ($req->isPost()) {
            $db = Database::instance();
            $row = $db->fetch('SELECT password_hash FROM admins WHERE id = ?', [$user['id']]);
            $current = (string) $req->input('current', '');
            $new = (string) $req->input('password', '');
            if (!$row || !password_verify($current, $row['password_hash'])) {
                $error = 'Mevcut parola hatalı.';
            } elseif (($e = Auth::validatePassword($new)) !== null) {
                $error = $e;
            } elseif ($new !== (string) $req->input('password2', '')) {
                $error = 'Yeni parolalar eşleşmiyor.';
            } elseif (password_verify($new, $row['password_hash'])) {
                $error = 'Yeni parola eskisiyle aynı olamaz.';
            } else {
                $db->update('admins', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'must_change_password' => 0], 'id = :id', ['id' => $user['id']]);
                Session::regenerate();
                // Parola değişince bu tarayıcı dışındaki oturumlar kapanır; eski tanınan cihaz çerezleri de geçersizleşir,
                // bu tarayıcınınki yenilenir.
                $closed = Auth::revokeSessions((int) $user['id'], Auth::currentSessionId());
                \App\Core\TaninanCihaz::koy((int) $user['id']);
                Audit::log('parola', 'Parola değiştirildi' . ($closed > 0 ? '; diğer ' . $closed . ' oturum kapatıldı' : ''));
                $this->flash('success', 'Parolanız güncellendi.' . ($closed > 0 ? ' Diğer ' . $closed . ' oturumunuz kapatıldı.' : ''));
                $this->redirect(admin_path());
            }
        }
        $this->view('admin/profil/parola', ['error' => $error]);
    }

    /**
     * "Parolamı unuttum": kullanıcı adı ya da e-posta. Bağlantı hesabın kayıtlı adresine gider (App\Core\HesapKurtarma).
     * Yanıt süresi en az ~0,7 sn'ye tamamlanır (hesap var/yok farkı süreden okunmasın).
     */
    public function forgot(Request $req): void
    {
        $sonuc = null;
        $error = null;
        if ($req->isPost()) {
            $start = microtime(true);
            $kimlik = mb_substr($req->str('kimlik'), 0, 190);
            if ($kimlik === '') {
                $error = 'Kullanıcı adınızı ya da e-posta adresinizi yazın.';
            } else {
                $r = HesapKurtarma::requestReset($kimlik, $req->ip());
                if ($r['durum'] === 'limit') {
                    $error = 'Kısa sürede çok fazla istek yapıldı. 15 dakika sonra tekrar deneyin.';
                } else {
                    $sonuc = $r;
                }
            }
            $hedef = 0.7 + random_int(0, 150) / 1000;
            $gecen = microtime(true) - $start;
            if ($gecen < $hedef) {
                usleep((int) (($hedef - $gecen) * 1_000_000));
            }
        }
        $this->view('admin/parola-yenileme/unuttum', ['sonuc' => $sonuc, 'error' => $error]);
    }

    /** E-postadaki bağlantı: yeni parola formu (belirteç geçerliyse). */
    public function reset(Request $req): void
    {
        \App\Core\Response::noReferrer();
        $token = mb_substr($req->str('t'), 0, 64);
        if (!$req->isPost()) {
            self::crossSiteReload($req);
        }
        $row = HesapKurtarma::resetTokenAdmin($token);
        $error = null;
        if ($row !== null && $req->isPost()) {
            $r = HesapKurtarma::resetPassword($token, (string) $req->input('password', ''), (string) $req->input('password2', ''), $req->ip());
            if ($r['ok']) {
                if (Auth::check()) {
                    Auth::logout();
                }
                Auth::cancelTwoFactor();
                $this->flash('success', 'Parolanız yenilendi ve açık oturumlarınız kapatıldı. Yeni parolanızla giriş yapın.');
                $this->redirect(admin_path('giris'));
            }
            if ($r['error'] === 'gecersiz') {
                $row = null;
            } else {
                $error = $r['error'];
            }
        }
        $this->view('admin/parola-yenileme/yenile', ['row' => $row, 'token' => $row !== null ? $token : '', 'error' => $error], $row === null ? 410 : 200);
    }

    /**
     * E-postadaki bağlantı başka siteden (web postası) açılınca SameSite=Strict yönetim çerezi gönderilmez; yeni oturum
     * çerezi yazılırsa tarayıcıdaki açık oturum ezilir. Bu durumda yeni çerez geri alınır ve sayfa aynı siteden bir kez
     * yeniden istenir (betiksiz meta yenileme; Auth::middleware ile aynı yöntem).
     */
    public static function crossSiteReload(Request $req): void
    {
        if ($req->method() !== 'GET' || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') !== 'cross-site' || ($_GET['_y'] ?? '') === '1') {
            return;
        }
        header_remove('Set-Cookie');
        $q = $_GET;
        $q['_y'] = '1';
        $to = path($req->path()) . '?' . http_build_query($q);
        header('Cache-Control: no-store');
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow">'
            . '<meta name="referrer" content="no-referrer"><meta http-equiv="refresh" content="0;url=' . e($to) . '"><title>Yönlendiriliyor</title></head>'
            . '<body><p><a href="' . e($to) . '">Devam edin</a></p></body></html>';
        exit;
    }

    /** "Son girişiniz: …" bildirimi (bir önceki başarılı giriş). */
    private function lastLoginNotice(): void
    {
        $u = Auth::user();
        if (!$u || empty($u['prev_login_at'])) {
            return;
        }
        $this->flash('info', 'Hoş geldiniz. Bir önceki girişiniz: ' . date('d.m.Y H:i', (int) strtotime((string) $u['prev_login_at']))
            . ($u['prev_login_ip'] ? ' (IP ' . $u['prev_login_ip'] . ')' : '') . '. Tanımadığınız bir giriş varsa parolanızı değiştirin.');
    }
}
