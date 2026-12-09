<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yönetici kimlik doğrulama: password_hash/verify (bcrypt/argon), giriş denemesi sınırlama (IP başına 15 dakikada 5 hata,
 * kullanıcı adı başına 20; tanınan cihaz kullanıcı adı kilidinden muaf), oturum sabitleme koruması, isteğe bağlı iki adımlı
 * doğrulama (TOTP; App\Core\Totp), açık oturum kaydı (admin_sessions) ve rol/izin denetimi (App\Core\Yetki).
 *
 * Giriş akışı: attempt() parolayı doğrular. Yöneticide 2FA kapalıysa oturum hemen açılır; açıksa oturuma yalnız
 * "doğrulama bekleyen" kaydı yazılır (admin_id YAZILMAZ) ve completeTwoFactor() 5 dakika içinde, en çok 5 denemede
 * doğrulayıcı kodu ya da tek kullanımlık kurtarma kodu bekler. Hatalı kodlar login_attempts'e yazılır (IP kilidi ortak).
 */
final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW = 900;
    public const PASSWORD_MIN = 12;
    private const PENDING_TTL = 300;
    private const PENDING_TRIES = 5;
    /** admin_sessions.last_seen_at en sık bu aralıkla güncellenir (sn). */
    private const TOUCH_EVERY = 60;
    /** Yönetim oturumunun mutlak üst süresi (sn; admin_sessions.created_at'e göre, etkinlikten bağımsız; ASVS 3.3.2). */
    public const ABSOLUTE_TTL = 43200;
    public const ABSOLUTE_EXPIRED_MESSAGE = 'Oturum süresi doldu (en çok 12 saat). Güvenliğiniz için lütfen yeniden giriş yapın.';

    /** @var array<string, mixed>|null|false false = bu istekte henüz okunmadı */
    private static array|null|false $cache = false;
    private static bool $sessionChecked = false;
    /** Bu istekte oturum, mutlak üst süre aşıldığı için mi düşürüldü? */
    private static bool $absoluteExpired = false;

    public static function user(): ?array
    {
        $id = (int) Session::get('admin_id', 0);
        if ($id <= 0) {
            return null;
        }
        if (self::$cache === false || self::$cache === null || (int) self::$cache['id'] !== $id) {
            try {
                self::$cache = Database::instance()->fetch('SELECT id, username, name, email, role, must_change_password, totp_enabled, last_login_at, last_login_ip, prev_login_at, prev_login_ip FROM admins WHERE id = ? AND is_active = 1', [$id]);
            } catch (\PDOException $e) {
                // Migration 0039 henüz uygulanmamış (kod önce yüklendi): panel açılsın ki "Kod ile eşitle → Veritabanını güncelle" çalışsın.
                Logger::error('admins tablosunda 0039 sütunları yok; veritabanını güncelleyin.');
                $r = Database::instance()->fetch('SELECT id, username, name, email, role, must_change_password, last_login_at, last_login_ip FROM admins WHERE id = ? AND is_active = 1', [$id]);
                self::$cache = $r ? $r + ['totp_enabled' => 0, 'prev_login_at' => null, 'prev_login_ip' => null] : null;
            }
            self::$sessionChecked = false;
        }
        $user = self::$cache;
        // Oturum başka tarayıcıya taşınırsa düşür.
        if ($user && Session::get('admin_ua') !== hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '')) {
            self::logout();
            return null;
        }
        if ($user && !self::$sessionChecked) {
            self::$sessionChecked = true;
            if (!self::sessionValid((int) $user['id'])) {
                $expired = self::$absoluteExpired;
                self::logout();
                if ($expired) {
                    // Giriş sayfasında "oturum süresi doldu" bildirimi (AuthController::loginForm login_error'u gösterir).
                    Session::flash('login_error', self::ABSOLUTE_EXPIRED_MESSAGE);
                }
                return null;
            }
        }
        if ($user) {
            $user['role'] = Yetki::rol((string) $user['role']) ?: (string) $user['role'];
        }
        return $user ?: null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /** Oturumdaki yöneticinin bu izni var mı? ('admin' = yalnız tam yönetici, null = herkes) */
    public static function can(?string $permission): bool
    {
        return Yetki::izinVar(self::user(), $permission);
    }

    /** Yönetici ön belleğini boşalt (rol/2FA değişince aynı istekte yeniden okunsun). */
    public static function refresh(): void
    {
        self::$cache = false;
    }

    /**
     * IP kilidinin anahtarı: IPv4 adresin kendisi, IPv6 /64 önek (RateLimit::istemci) — adres döndürerek kilit atlatılamasın.
     * login_attempts.ip ham IP'yi (kayıt amaçlı) tutmaya devam eder; kilit sorgusu ip_anahtar sütununa bakar (migration 0078).
     */
    public static function ipKey(string $ip): string
    {
        return mb_substr(RateLimit::istemci($ip), 0, 45);
    }

    /**
     * IP ve kullanıcı adı ayrı sayılır; başkası bilinen kullanıcı adını kolayca kilitleyemesin diye kullanıcı adı eşiği daha
     * yüksektir. Kullanıcı adı kilidi IP'den bağımsız olduğu için çok adresli bir saldırgan gerçek yöneticiyi dışarıda
     * bırakabilirdi: daha önce bu hesapla giriş yapılmış tarayıcı (imzalı tanınan cihaz çerezi, TaninanCihaz) bu kilitten
     * muaftır. IP kilidi herkes için geçerlidir.
     */
    public static function isLocked(string $username, string $ip): bool
    {
        $since = date('Y-m-d H:i:s', time() - self::WINDOW);
        $db = Database::instance();
        try {
            $byIp = (int) $db->value('SELECT COUNT(*) FROM login_attempts WHERE ip_anahtar = ? AND success = 0 AND created_at > ?', [self::ipKey($ip), $since]);
        } catch (\PDOException) {
            // Migration 0078 henüz uygulanmamış (kod önce yüklendi): ham IP ile eski davranış.
            $byIp = (int) $db->value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND created_at > ?', [$ip, $since]);
        }
        $byUser = (int) $db->value('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND success = 0 AND created_at > ?', [$username, $since]);
        if ($byIp >= self::MAX_ATTEMPTS) {
            return true;
        }
        return $byUser >= self::MAX_ATTEMPTS * 4 && !TaninanCihaz::gecerli($username);
    }

    /**
     * Parolayı doğrular. true: parola doğru — ya oturum açıldı (check() true) ya da iki adımlı doğrulama bekleniyor
     * (twoFactorPending() true). false: hatalı.
     */
    public static function attempt(string $username, string $password, string $ip): bool
    {
        $db = Database::instance();
        $row = $db->fetch('SELECT * FROM admins WHERE username = ? AND is_active = 1', [$username]);
        // Zamanlama saldırısına karşı kullanıcı yoksa da hash doğrulaması yap.
        static $dummy = null;
        $dummy ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $hash = $row['password_hash'] ?? $dummy;
        $ok = password_verify($password, $hash) && $row !== null;

        self::recordAttempt($username, $ip, $ok);

        if (!$ok) {
            return false;
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $db->update('admins', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = :id', ['id' => $row['id']]);
        }
        if ((int) ($row['totp_enabled'] ?? 0) === 1 && !empty($row['totp_secret'])) {
            Session::regenerate();
            Session::forget('_csrf');
            Session::forget('admin_id');
            Session::set('2fa_bekleyen', ['id' => (int) $row['id'], 'at' => time(), 'tries' => 0,
                'ua' => hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '')]);
            Audit::log('giris_parola', 'Parola doğru; iki adımlı doğrulama bekleniyor', (int) $row['id']);
            return true;
        }
        self::completeLogin($row, $ip);
        return true;
    }

    /**
     * login_attempts kaydı: ip ham adres (kayıt), ip_anahtar kilit anahtarı (IPv6 /64). Sütun yoksa (migration 0078 öncesi) yalnız ip.
     * Giriş, 2FA, profil ve yedek indirme parola tekrarı hataları bu yoldan yazılır (IP kilidi ortak).
     */
    public static function recordAttempt(string $username, string $ip, bool $success): void
    {
        $db = Database::instance();
        $row = ['username' => mb_substr($username, 0, 100), 'ip' => mb_substr($ip, 0, 45), 'success' => $success ? 1 : 0, 'created_at' => Database::now()];
        try {
            $db->insert('login_attempts', $row + ['ip_anahtar' => self::ipKey($ip)]);
        } catch (\PDOException) {
            $db->insert('login_attempts', $row);
        }
    }

    /** Parola doğrulandı, ikinci adım bekleniyor mu? Süresi dolmuş bekleyen kayıt silinir. */
    public static function twoFactorPending(): ?array
    {
        $p = Session::get('2fa_bekleyen');
        if (!is_array($p) || empty($p['id'])) {
            return null;
        }
        if (time() - (int) $p['at'] > self::PENDING_TTL || ($p['ua'] ?? '') !== hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '')) {
            Session::forget('2fa_bekleyen');
            return null;
        }
        return $p;
    }

    /**
     * Hesap başına 2FA kaba kuvvet sınırı (IP'den bağımsız; çok IP'li saldırgana karşı). Hatalı kodlar audit_log'dan sayılır
     * (giriş ikinci adımı ve profil işlemleri). Artan bekleme: 15 dk'da 5 → 15 dk, 1 saatte 10 → 1 saat, 24 saatte 20 → 24 saat.
     * Kilitliyse kalan süreyi Türkçe metin olarak döndürür, değilse null.
     */
    public static function twoFactorLocked(int $adminId): ?string
    {
        $db = Database::instance();
        foreach ([[900, 5, '15 dakika'], [3600, 10, '1 saat'], [86400, 20, '24 saat']] as [$sure, $esik, $metin]) {
            $n = (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE admin_id = ? AND action IN ('giris_2fa_hatali', '2fa_dogrulama_hatali') AND created_at > ?",
                [$adminId, date('Y-m-d H:i:s', time() - $sure)]);
            if ($n >= $esik) {
                return $metin;
            }
        }
        return null;
    }

    public static function cancelTwoFactor(): void
    {
        Session::forget('2fa_bekleyen');
    }

    /**
     * İkinci adım: 6 haneli doğrulayıcı kodu ya da kurtarma kodu.
     * @return array{ok: bool, message: string, restart: bool} restart=true → bekleyen giriş iptal, baştan giriş gerekir.
     */
    public static function completeTwoFactor(string $code, string $ip): array
    {
        $p = self::twoFactorPending();
        if ($p === null) {
            return ['ok' => false, 'message' => 'Doğrulama süresi doldu. Lütfen yeniden giriş yapın.', 'restart' => true];
        }
        $db = Database::instance();
        $row = $db->fetch('SELECT * FROM admins WHERE id = ? AND is_active = 1', [(int) $p['id']]);
        if (!$row || (int) $row['totp_enabled'] !== 1) {
            self::cancelTwoFactor();
            return ['ok' => false, 'message' => 'Giriş tamamlanamadı. Lütfen yeniden giriş yapın.', 'restart' => true];
        }
        if (self::isLocked((string) $row['username'], $ip)) {
            self::cancelTwoFactor();
            return ['ok' => false, 'message' => 'Çok fazla hatalı deneme yapıldı. 15 dakika sonra tekrar deneyin.', 'restart' => true];
        }
        if (($kilit = self::twoFactorLocked((int) $row['id'])) !== null) {
            self::cancelTwoFactor();
            return ['ok' => false, 'message' => 'Bu hesapta çok fazla hatalı doğrulama kodu girildi. ' . $kilit . ' sonra tekrar deneyin.', 'restart' => true];
        }
        $code = trim($code);
        $ok = false;
        $how = '';
        if (preg_match('/^\d{3}\s?\d{3}$/', $code)) {
            $secret = Totp::decryptSecret($row['totp_secret'] ?? null);
            $last = $row['totp_last_step'] !== null ? (int) $row['totp_last_step'] : null;
            $step = $secret !== null ? Totp::verify($secret, $code, $last) : null;
            if ($step !== null) {
                // Aynı kodu ikinci kez kabul etmemek için adım koşullu yazılır (yarış durumunda yalnız biri geçer).
                $ok = $db->query('UPDATE admins SET totp_last_step = ? WHERE id = ? AND (totp_last_step IS NULL OR totp_last_step < ?)',
                    [$step, (int) $row['id'], $step])->rowCount() === 1;
                $how = 'doğrulayıcı kodu';
            }
        } elseif ($code !== '') {
            $ok = Totp::useRecovery($db, (int) $row['id'], $code);
            $how = 'kurtarma kodu';
        }
        if (!$ok) {
            self::recordAttempt((string) $row['username'], $ip, false);
            Audit::log('giris_2fa_hatali', 'Hatalı iki adımlı doğrulama kodu', (int) $row['id']);
            $p['tries'] = (int) $p['tries'] + 1;
            if ($p['tries'] >= self::PENDING_TRIES) {
                self::cancelTwoFactor();
                return ['ok' => false, 'message' => 'Çok fazla hatalı kod girildi. Lütfen yeniden giriş yapın.', 'restart' => true];
            }
            Session::set('2fa_bekleyen', $p);
            return ['ok' => false, 'message' => 'Kod hatalı ya da süresi geçmiş. Kalan deneme: ' . (self::PENDING_TRIES - $p['tries']) . '.', 'restart' => false];
        }
        self::cancelTwoFactor();
        self::completeLogin($row, $ip, $how);
        $left = Totp::recoveryLeft($db, (int) $row['id']);
        $msg = $how === 'kurtarma kodu'
            ? 'Kurtarma koduyla giriş yapıldı. Kalan kurtarma kodu: ' . $left . '. Profilinizden yeni kodlar oluşturabilirsiniz.'
            : '';
        return ['ok' => true, 'message' => $msg, 'restart' => false];
    }

    /** Oturumu açar: oturum kimliği yenilenir, oturum kaydı ve son giriş bilgisi yazılır. */
    private static function completeLogin(array $row, string $ip, string $how = ''): void
    {
        $db = Database::instance();
        Session::regenerate();
        Session::forget('_csrf');
        Session::set('admin_id', (int) $row['id']);
        Session::set('admin_ua', hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''));
        self::registerSession((int) $row['id'], $ip);
        $son = ['last_login_at' => Database::now(), 'last_login_ip' => $ip];
        try {
            $db->update('admins', ['prev_login_at' => $row['last_login_at'] ?? null, 'prev_login_ip' => $row['last_login_ip'] ?? null] + $son, 'id = :id', ['id' => $row['id']]);
        } catch (\PDOException) {
            $db->update('admins', $son, 'id = :id', ['id' => $row['id']]); // migration 0039 öncesi
        }
        self::refresh();
        // İç trafik işareti (ön yüz ziyaretleri raporlarda varsayılan hariç; App\Core\Ziyaretci\IcTrafik)
        \App\Core\Ziyaretci\IcTrafik::koy((int) $row['id']);
        TaninanCihaz::koy((int) $row['id']);
        Audit::log('giris', 'Yönetici girişi' . ($how !== '' ? ' (' . $how . ')' : ''), (int) $row['id']);
    }

    // ---------- Açık oturumlar ----------

    /** Yeni oturum belirteci üretir ve admin_sessions'a özetini yazar. */
    private static function registerSession(int $adminId, string $ip): void
    {
        $token = bin2hex(random_bytes(32));
        Session::set('admin_stoken', $token);
        try {
            $now = Database::now();
            Database::instance()->insert('admin_sessions', [
                'admin_id' => $adminId,
                'token_hash' => hash('sha256', $token),
                'ip' => mb_substr($ip, 0, 45),
                'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'created_at' => $now,
                'last_seen_at' => $now,
            ]);
        } catch (\Throwable $e) {
            Logger::error('Oturum kaydı yazılamadı: ' . get_class($e));
        }
    }

    /**
     * Oturum kaydı geçerli mi? Kapatılmış (revoked) ya da silinmiş kayıt → false. Belirteçsiz eski oturumlar
     * (bu sürümden önce açılmış) bir kez kayda alınır; böylece listede görünür ve kapatılabilir.
     */
    private static function sessionValid(int $adminId): bool
    {
        $token = Session::get('admin_stoken');
        $db = Database::instance();
        try {
            if (!is_string($token) || $token === '') {
                self::registerSession($adminId, Request::clientIp());
                return true;
            }
            $row = $db->fetch('SELECT id, admin_id, revoked_at, created_at, last_seen_at FROM admin_sessions WHERE token_hash = ?', [hash('sha256', $token)]);
            if (!$row || (int) $row['admin_id'] !== $adminId || $row['revoked_at'] !== null) {
                return false;
            }
            if ((string) $row['created_at'] < self::absoluteCutoff()) {
                // Mutlak üst süre (12 saat) doldu: sürekli kullanılan ya da çalınıp canlı tutulan oturum da kapanır.
                $db->update('admin_sessions', ['revoked_at' => Database::now()], 'id = :id', ['id' => $row['id']]);
                self::$absoluteExpired = true;
                return false;
            }
            if ((string) $row['last_seen_at'] < self::sessionCutoff()) {
                // Boşta kalma süresini aşmış kayıt (PHP oturumu da düşmüş olmalı): kapatılmış say.
                $db->update('admin_sessions', ['revoked_at' => Database::now()], 'id = :id', ['id' => $row['id']]);
                return false;
            }
            if (time() - (int) strtotime((string) $row['last_seen_at']) >= self::TOUCH_EVERY) {
                $db->update('admin_sessions', ['last_seen_at' => Database::now(), 'ip' => mb_substr(Request::clientIp(), 0, 45)], 'id = :id', ['id' => $row['id']]);
            }
            return true;
        } catch (\Throwable $e) {
            // Tablo henüz yoksa (migration 0039 uygulanmadan önce) oturumu düşürme.
            Logger::error('Oturum kaydı okunamadı: ' . get_class($e));
            return true;
        }
    }

    /** Bu tarihten önce son etkinliği olan oturum kaydı süresi dolmuş sayılır (boşta kalma süresi + güncelleme aralığı). */
    public static function sessionCutoff(): string
    {
        return date('Y-m-d H:i:s', time() - (int) Config::get('session.idle_timeout', 1800) - self::TOUCH_EVERY);
    }

    /** Bu tarihten önce açılmış oturum kaydı mutlak üst süreyi (ABSOLUTE_TTL) aşmıştır. */
    public static function absoluteCutoff(): string
    {
        return date('Y-m-d H:i:s', time() - self::ABSOLUTE_TTL);
    }

    /** Geçerli oturumun admin_sessions kimliği (yoksa 0). */
    public static function currentSessionId(): int
    {
        $token = Session::get('admin_stoken');
        if (!is_string($token) || $token === '') {
            return 0;
        }
        return (int) Database::instance()->value('SELECT id FROM admin_sessions WHERE token_hash = ?', [hash('sha256', $token)]);
    }

    /** Yöneticinin oturumlarını kapatır ($exceptId hariç). @return int kapatılan sayısı */
    public static function revokeSessions(int $adminId, int $exceptId = 0): int
    {
        return Database::instance()->query('UPDATE admin_sessions SET revoked_at = ? WHERE admin_id = ? AND revoked_at IS NULL AND id <> ?',
            [Database::now(), $adminId, $exceptId])->rowCount();
    }

    public static function logout(): void
    {
        $token = Session::get('admin_stoken');
        if (is_string($token) && $token !== '') {
            try {
                Database::instance()->query('UPDATE admin_sessions SET revoked_at = ? WHERE token_hash = ? AND revoked_at IS NULL', [Database::now(), hash('sha256', $token)]);
            } catch (\Throwable) {
                // tablo yoksa önemsiz
            }
        }
        Session::forget('admin_id');
        Session::forget('admin_ua');
        Session::forget('admin_stoken');
        Session::forget('2fa_bekleyen');
        Session::forget('_csrf');
        \App\Core\Ziyaretci\IcTrafik::sil();
        Session::regenerate();
        self::$cache = false;
        self::$absoluteExpired = false;
    }

    public static function validatePassword(string $password): ?string
    {
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            return 'Parola en az ' . self::PASSWORD_MIN . ' karakter olmalıdır.';
        }
        if (strlen($password) > 72) {
            return 'Parola en fazla 72 bayt olabilir (Türkçe karakterler 2 bayt sayılır).';
        }
        if (!preg_match('/[A-ZÇĞİÖŞÜ]/u', $password) || !preg_match('/[a-zçğıöşü]/u', $password) || !preg_match('/\d/', $password)) {
            return 'Parola büyük harf, küçük harf ve rakam içermelidir.';
        }
        return null;
    }

    /**
     * Yönetim paneli ara katmanı: oturum, zorunlu parola değişimi ve yol bazlı izin (App\Core\Yetki::YOLLAR).
     * İzinsiz istek: AJAX → 403 JSON; sayfa → 403 durumu + uyarı ile Özet'e yönlendirme (requireRole ile aynı davranış).
     */
    public static function middleware(): callable
    {
        return static function (Request $req): void {
            // Tek, normalleştirilmiş yol (Yetki::normalYol: küçük harf, // ve sondaki / temizlenmiş — Router'ın büyük/küçük harf
            // duyarsız eşlemesiyle aynı). Yönetim grubuna yönlenmiş ama yönetim yolu olarak tanınmayan istek REDDEDİLİR.
            $alt = Yetki::altYol($req->path());
            if ($alt === null) {
                App::notFound();
            }
            if (!self::check()) {
                // Parola doğrulandı, ikinci adım bekleniyor: yalnız doğrulama sayfası açık.
                if ($alt === 'giris/dogrulama' && self::twoFactorPending() !== null) {
                    return;
                }
                if ($req->isAjax()) {
                    Response::json(['ok' => false, 'message' => 'Oturum süresi doldu.'], 401);
                }
                // SameSite=Strict yönetim çerezi başka siteden gelen bağlantıda gönderilmez. Böyle bir istekte (yalnız GET)
                // sayfayı aynı siteden bir kez yeniden iste: çerez varsa oturum korunur, yoksa giriş sayfasına gidilir.
                if ($req->method() === 'GET' && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site' && ($_GET['_y'] ?? '') !== '1') {
                    self::sameSiteReload($alt);
                }
                Response::redirect(admin_path('giris'));
            }
            $u = self::user();
            if ($u && (int) $u['must_change_password'] === 1 && $alt !== 'parola') {
                Response::redirect(admin_path('parola'));
            }
            $izin = Yetki::yolIzni($alt);
            if (!Yetki::izinVar($u, $izin)) {
                Audit::log('yetkisiz_erisim', mb_substr('/' . $alt, 0, 200));
                if ($req->isAjax()) {
                    Response::json(['ok' => false, 'message' => 'Bu işlem için yetkiniz yok.'], 403);
                }
                http_response_code(403);
                Session::flash('msg', ['type' => 'error', 'text' => 'Bu sayfa için yetkiniz yok.']);
                Response::redirect(admin_path());
            }
            if ($u) {
                \App\Core\Ziyaretci\IcTrafik::yenile((int) $u['id']);
            }
        };
    }

    /**
     * Başka siteden gelen bağlantıyla yeniden yüklenebilecek salt okunur liste sayfaları (sorgu parametreleri atılır).
     * Diğer her adres Özet'e yeniden yüklenir: dış site, Strict çerezle yönetim adresini (parametreleriyle) istetemez.
     */
    private const RELOAD_SAFE = ['', 'araclar', 'sayfalar', 'seo', 'hata-bildirimleri', 'kurum-talepleri', 'beyanname-takvimi', 'profil', 'islem-kaydi'];

    /** Betiksiz (CSP uyumlu) meta yenileme: güvenli liste sayfası (ya da Özet) ?_y=1 ile bu kez aynı siteden istenir. */
    private static function sameSiteReload(string $alt): never
    {
        $to = admin_path(in_array($alt, self::RELOAD_SAFE, true) ? $alt : '') . '?_y=1';
        header('Cache-Control: no-store');
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow">'
            . '<meta http-equiv="refresh" content="0;url=' . e($to) . '"><title>Yönlendiriliyor</title></head>'
            . '<body><p><a href="' . e($to) . '">Yönetim paneline devam edin</a></p></body></html>';
        exit;
    }
}
