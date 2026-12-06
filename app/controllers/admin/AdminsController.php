<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Yetki;

final class AdminsController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('yonetici');
        $db = Database::instance();
        $this->view('admin/admins/index', [
            'admins' => $db->fetchAll('SELECT id, username, name, email, role, is_active, last_login_at, last_login_ip, totp_enabled FROM admins ORDER BY id'),
            'oturumSayisi' => array_column($db->fetchAll('SELECT admin_id, COUNT(*) AS n FROM admin_sessions WHERE revoked_at IS NULL AND last_seen_at >= ? AND created_at >= ? GROUP BY admin_id', [Auth::sessionCutoff(), Auth::absoluteCutoff()]), 'n', 'admin_id'),
        ]);
    }

    public function edit(Request $req, ?string $id = null): void
    {
        $this->requirePermission('yonetici');
        $db = Database::instance();
        $row = $id !== null ? $db->fetch('SELECT id, username, name, email, role, is_active, totp_enabled, last_login_at, last_login_ip FROM admins WHERE id = ?', [(int) $id]) : null;
        if ($id !== null && !$row) {
            $this->flash('error', 'Yönetici bulunamadı.');
            $this->redirect(admin_path('yoneticiler'));
        }
        $me = Auth::user();
        $error = null;
        $isSelf = $row && (int) $row['id'] === (int) $me['id'];

        if ($req->isPost()) {
            $username = $req->str('username');
            $password = (string) $req->input('password', '');
            $role = Yetki::rol($req->str('role'));
            $data = [
                'username' => $username,
                'name' => mb_substr($req->str('name'), 0, 120),
                'email' => mb_substr($req->str('email'), 0, 190),
                'role' => $role !== '' ? $role : 'icerik',
                'is_active' => self::bool($req->input('is_active')),
            ];
            if ($isSelf) {
                // Kendi yetkisini/aktifliğini kaldıramaz. Kendi e-postası yalnız Profilim'den (mevcut + yeni adres onayıyla) değişir.
                $data['role'] = 'admin';
                $data['is_active'] = 1;
                $data['email'] = (string) $row['email'];
            }
            if ($data['email'] !== '' && !\App\Core\Mailer::isValidAddress($data['email'])) {
                $error = 'Geçerli bir e-posta adresi girin ya da alanı boş bırakın.';
            } elseif (!preg_match('/^[a-z0-9._-]{3,60}$/i', $username)) {
                $error = 'Kullanıcı adı 3-60 karakter; harf, rakam, nokta, tire içerebilir.';
            } elseif ($db->value('SELECT id FROM admins WHERE username = ? AND id <> ?', [$username, (int) ($row['id'] ?? 0)])) {
                $error = 'Bu kullanıcı adı kullanılıyor.';
            } elseif ((!$row || $password !== '') && ($pe = Auth::validatePassword($password)) !== null) {
                $error = $pe;
            } elseif ($row && Yetki::rol((string) $row['role']) === 'admin' && ($data['role'] !== 'admin' || $data['is_active'] !== 1)
                && (int) $db->value("SELECT COUNT(*) FROM admins WHERE role = 'admin' AND is_active = 1 AND id <> ?", [(int) $row['id']]) === 0) {
                $error = 'Son etkin tam yöneticinin rolü değiştirilemez ya da pasifleştirilemez.';
            }
            if ($error === null) {
                $notes = [];
                if ($password !== '') {
                    $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                    $data['must_change_password'] = $isSelf ? 0 : 1;
                    $notes[] = 'parola';
                }
                if ($row && !$isSelf && self::bool($req->input('totp_sifirla')) === 1 && (int) $row['totp_enabled'] === 1) {
                    $data += ['totp_secret' => null, 'totp_enabled' => 0, 'totp_last_step' => null, 'totp_enabled_at' => null];
                    $db->query('DELETE FROM admin_recovery_codes WHERE admin_id = ?', [(int) $row['id']]);
                    $notes[] = '2FA sıfırlandı';
                }
                $changes = [];
                if ($row) {
                    if ($row['role'] !== $data['role']) {
                        $notes[] = 'rol: ' . $row['role'] . ' → ' . $data['role'];
                    }
                    $epostaDegisti = !$isSelf && strtolower((string) $row['email']) !== strtolower($data['email']);
                    $changes = \App\Core\IslemKaydi::degisiklik(
                        ['e-posta' => (string) $row['email'], 'rol' => (string) $row['role'], 'etkin' => (string) $row['is_active']],
                        ['e-posta' => $data['email'], 'rol' => $data['role'], 'etkin' => (string) $data['is_active']]
                    );
                    if ($password !== '') {
                        $changes[] = ['parola', '••••', '••••'];
                    }
                    $db->update('admins', $data, 'id = :id', ['id' => $row['id']]);
                    if ($epostaDegisti) {
                        // Başka yöneticinin adresi: bekleyen belirteçler iptal, eski adrese bildirim.
                        \App\Core\HesapKurtarma::adminChangedEmail((int) $row['id'], (string) $row['username'], (string) $row['email'], $data['email']);
                        $notes[] = 'e-posta değişti';
                    }
                    // Parola/rol/2FA değişti ya da hesap pasifleşti → o yöneticinin açık oturumları kapanır (kendisi hariç).
                    if (!$isSelf && ($password !== '' || $data['is_active'] === 0 || $row['role'] !== $data['role'] || isset($data['totp_enabled'])
                        || self::bool($req->input('oturumlari_kapat')) === 1)) {
                        $n = Auth::revokeSessions((int) $row['id']);
                        if ($n > 0) {
                            $notes[] = $n . ' oturum kapatıldı';
                        }
                    }
                } else {
                    $data['created_at'] = Database::now();
                    $db->insert('admins', $data);
                    $notes[] = 'yeni, rol: ' . $data['role'];
                }
                Audit::log('yonetici_kaydet', $username . ($notes ? ' (' . implode('; ', $notes) . ')' : ''), null, 'yönetici: ' . $username, $changes);
                $this->flash('success', 'Yönetici kaydedildi.');
                $this->redirect(admin_path('yoneticiler'));
            }
            $row = array_merge($row ?? [], $data);
        }
        $this->view('admin/admins/edit', ['row' => $row, 'error' => $error, 'isSelf' => $isSelf]);
    }
}
