<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Settings;

/**
 * İlk yönetici hesabı oluşturma ekranı. Yalnızca admins tablosu boşken ve
 * config.php'deki install_key doğru girildiğinde çalışır; sonrasında kalıcı olarak kapanır.
 */
final class InstallController extends Controller
{
    public function index(Request $req): void
    {
        $db = Database::instance();
        // Kurulum bir kez yapılır: yönetici tablosu sonradan boşalsa bile ekran yeniden açılmaz.
        if ((int) $db->value('SELECT COUNT(*) FROM admins') > 0 || Settings::get('installed') === '1') {
            $this->redirect(admin_path('giris'));
        }
        $error = null;
        if ($req->isPost()) {
            $key = (string) Config::get('install_key', '');
            $username = $req->str('username');
            $password = (string) $req->input('password', '');
            $rlKey = 'install:' . RateLimit::istemci($req->ip());
            if (!RateLimit::allowed($rlKey, 5, 3600)) {
                $error = 'Çok fazla hatalı deneme. Bir saat sonra tekrar deneyin.';
            } elseif ($key === '' || strlen($key) < 12 || str_contains($key, 'DEGISTIRIN') || !hash_equals($key, $req->str('install_key'))) {
                RateLimit::hit($rlKey, 5, 3600);
                $error = 'Kurulum anahtarı hatalı veya config.php içinde değiştirilmemiş.';
            } elseif (!preg_match('/^[a-z0-9._-]{3,60}$/i', $username)) {
                $error = 'Kullanıcı adı 3-60 karakter; harf, rakam, nokta, tire içerebilir.';
            } elseif (($pErr = Auth::validatePassword($password)) !== null) {
                $error = $pErr;
            } elseif ($password !== (string) $req->input('password2', '')) {
                $error = 'Parolalar eşleşmiyor.';
            } else {
                $id = $db->insert('admins', [
                    'username' => $username,
                    'name' => $req->str('name') ?: $username,
                    'email' => $req->str('email'),
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => 'admin',
                    'is_active' => 1,
                    'must_change_password' => 0,
                    'created_at' => Database::now(),
                ]);
                Settings::set('installed', '1');
                Audit::log('kurulum', 'İlk yönetici oluşturuldu', $id);
                $this->flash('success', 'Yönetici hesabı oluşturuldu. Giriş yapabilirsiniz.');
                $this->redirect(admin_path('giris'));
            }
        }
        $this->view('admin/install', ['error' => $error]);
    }
}
