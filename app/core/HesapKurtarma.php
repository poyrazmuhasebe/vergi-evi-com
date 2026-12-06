<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yönetici hesap kurtarma: "Parolamı unuttum" (e-postayla parola yenileme) ve e-posta adresi değişikliği onayı.
 *
 * Parola yenileme:
 *  - İstek kullanıcı adı YA DA e-posta ile yapılır; bağlantı hesabın KAYITLI adresine gider (formda yazılan adrese değil).
 *  - Belirteç 32 bayt rastgele (64 onaltılık karakter); veritabanında yalnız SHA-256 özeti; 30 dk geçerli; tek kullanımlık;
 *    yeni istek aynı hesabın kullanılmamış eski belirteçlerini geçersiz kılar.
 *  - Hız sınırı (dosya tabanlı RateLimit, oturumdan bağımsız): IP başına (IPv6'da /64 önek) 15 dk'da 5 istek (aşılınca "çok fazla
 *    istek"); yazılan kimlik başına 15 dk'da 3 istek ve hesap başına 15 dk'da 3 e-posta — bu ikisi aşılınca e-posta SESSİZCE
 *    gönderilmez, yanıt normal "gönderildi" yanıtıyla aynı kalır (güvenlik denetimi D2: kimlik sınırı yanıttan okunamasın).
 *  - Numaralandırma: e-postayla yapılan istekte ekranda her durumda YAZILAN adresin maskeli hali gösterilir (hesap olsun
 *    olmasın aynı yanıt). Kullanıcı adıyla yapılan istekte maske gösterilmez, genel mesaj verilir (denetim D2: kayıtlı adresin
 *    maskesi kullanıcı adının var olup olmadığını belli ediyordu).
 *  - Yenileme sonrası: o yöneticinin tüm oturumları kapatılır, 2FA DEĞİŞMEZ (girişte yine kod istenir), "parolanız
 *    değiştirildi" bildirimi gönderilir, işlem kaydına yazılır.
 *
 * E-posta değişikliği: onay bağlantısı MEVCUT adrese, doğrulama bağlantısı YENİ adrese gider; ikisi de onaylanınca adres
 * değişir (24 saat). Mevcut adres yoksa yalnız tam yönetici değişiklik başlatabilir ve yalnız yeni adres doğrulanır.
 */
final class HesapKurtarma
{
    public const RESET_TTL = 1800;
    public const EMAIL_TTL = 86400;
    public const RL_WINDOW = 900;
    public const RL_IP = 5;
    public const RL_KIMLIK = 3;
    public const RL_HESAP = 3;

    // ------------------------------------------------------------------ yardımcılar

    /**
     * Ekranda gösterilecek maskeli adres: ilk iki karakter + sabit 4 yıldız @ alan adının ilk iki karakteri + sabit 5 yıldız
     * + uzantı. deniz@ornek.com → de****@or*****.com. Yıldız sayısı sabittir (gerçek uzunluk sızmaz).
     */
    public static function maskEmail(string $addr): string
    {
        $addr = trim($addr);
        $at = strrpos($addr, '@');
        if ($at === false || $at === 0 || $at === strlen($addr) - 1) {
            return '****';
        }
        $local = substr($addr, 0, $at);
        $domain = substr($addr, $at + 1);
        $dot = strpos($domain, '.');
        $name = $dot === false ? $domain : substr($domain, 0, $dot);
        $tld = $dot === false ? '' : substr($domain, $dot);
        $keep = static fn (string $s): string => mb_substr($s, 0, max(1, min(2, mb_strlen($s) - 1)));
        return $keep($local) . '****@' . $keep($name) . '*****' . $tld;
    }

    /**
     * E-postadaki bağlantının güvenilir kökü. Host başlığı istemciden gelir (bağlantı zehirlenmesi): config base_url ya da
     * allowed_hosts tanımlıysa istek adresi, değilse yalnız geliştirme ortamında istek adresi, üretimde https://<mail.domain>.
     */
    public static function adminUrl(string $sub): string
    {
        $admin = trim((string) Config::get('admin_path', 'yonetim'), '/');
        $base = Request::hostTrusted() || Config::get('env', 'production') === 'development'
            ? Request::baseUrl()
            : 'https://' . preg_replace('/[^a-z0-9.\-]/', '', strtolower((string) Mailer::config('domain'))) . Request::basePath();
        return rtrim($base, '/') . '/' . $admin . '/' . ltrim($sub, '/');
    }

    private static function newToken(): array
    {
        $t = bin2hex(random_bytes(32));
        return [$t, hash('sha256', $t)];
    }

    private static function validTokenFormat(string $t): bool
    {
        return (bool) preg_match('/^[0-9a-f]{64}$/', $t);
    }

    private static function siteName(): string
    {
        try {
            return Settings::get('site_name', 'Site Adı');
        } catch (\Throwable) {
            return 'Site Adı';
        }
    }

    private static function when(?int $t = null): string
    {
        return date('d.m.Y H:i', $t ?? time());
    }

    // ------------------------------------------------------------------ parola yenileme

    /**
     * Parola yenileme isteği. Dönüş:
     *  - durum 'limit': IP (IPv6 /64) için hız sınırı aşıldı (hesabın varlığından bağımsız).
     *  - durum 'ok': yanıt her durumda aynı (yazılan kimlik ya da hesap sınırı aşıldıysa da; e-posta sessizce gönderilmez); 'maske'
     *    gösterilecek maskeli adres (yalnız e-postayla istekte, yazılan adres; kullanıcı adıyla istekte her zaman null),
     *    'yol' 'eposta' | 'kullanici'.
     *  'gonderilen' yalnız testler/işlem kaydı içindir; ekrana basılmaz.
     * @return array{durum: string, maske: ?string, yol: string, gonderilen: int}
     */
    public static function requestReset(string $kimlik, string $ip): array
    {
        $kimlik = trim(mb_substr($kimlik, 0, 190));
        $epostaMi = str_contains($kimlik, '@') && Mailer::isValidAddress($kimlik);
        $yol = $epostaMi ? 'eposta' : 'kullanici';
        $norm = mb_strtolower($kimlik);
        $maske = $epostaMi ? self::maskEmail($kimlik) : null;
        if (!RateLimit::hit('pwreset_ip|' . RateLimit::istemci($ip), self::RL_IP, self::RL_WINDOW)) {
            Audit::log('parola_yenileme_sinir', 'Parola yenileme isteği hız sınırına takıldı (IP)', 0);
            return ['durum' => 'limit', 'maske' => null, 'yol' => $yol, 'gonderilen' => 0];
        }
        $db = Database::instance();
        if (!RateLimit::hit('pwreset_id|' . $norm, self::RL_KIMLIK, self::RL_WINDOW)) {
            // Kimlik sınırı: yanıt normal yanıtla aynı (sınır, hesabın varlığı ve gerçek yöneticinin engellendiği okunamasın);
            // e-posta gönderilmez. Benzer iş yükü: yanıt süresi farkı küçük kalsın.
            [$t] = self::newToken();
            Mailer::template('Parola yenileme', str_repeat('x', 400), ['link' => self::adminUrl('parola-yenile?t=' . $t)]);
            Audit::log('parola_yenileme_sinir', 'Parola yenileme isteği kimlik başına sınıra takıldı; e-posta gönderilmedi (' . ($epostaMi ? 'e-postayla' : 'kullanıcı adıyla') . ' istendi)', 0);
            return ['durum' => 'ok', 'maske' => $maske, 'yol' => $yol, 'gonderilen' => 0];
        }
        if ($kimlik === '') {
            $rows = [];
        } elseif ($epostaMi) {
            $rows = $db->fetchAll("SELECT id, username, name, email FROM admins WHERE is_active = 1 AND email <> '' AND LOWER(email) = ? ORDER BY id LIMIT 5", [strtolower($kimlik)]);
        } else {
            $rows = $db->fetchAll("SELECT id, username, name, email FROM admins WHERE is_active = 1 AND username = ? LIMIT 1", [$kimlik]);
        }
        $rows = array_values(array_filter($rows, static fn (array $r): bool => Mailer::isValidAddress((string) $r['email'])));

        $sent = 0;
        foreach ($rows as $r) {
            if (!RateLimit::hit('pwreset_acct|' . (int) $r['id'], self::RL_HESAP, self::RL_WINDOW)) {
                Audit::log('parola_yenileme_sinir', 'Hesap başına e-posta sınırı: bağlantı gönderilmedi', (int) $r['id'], 'yönetici: ' . $r['username']);
                continue;
            }
            [$token, $hash] = self::newToken();
            $now = Database::now();
            // Yeni istek eski (kullanılmamış) belirteçleri geçersiz kılar.
            $db->query('UPDATE admin_password_resets SET used_at = ? WHERE admin_id = ? AND used_at IS NULL', [$now, (int) $r['id']]);
            $db->insert('admin_password_resets', ['admin_id' => (int) $r['id'], 'token_hash' => $hash, 'ip' => mb_substr($ip, 0, 45),
                'created_at' => $now, 'expires_at' => date('Y-m-d H:i:s', time() + self::RESET_TTL)]);
            $ok = self::sendResetMail($r, $token, $ip);
            $sent += $ok ? 1 : 0;
            Audit::log('parola_yenileme_istek', 'Parola yenileme bağlantısı ' . ($ok ? 'gönderildi' : 'GÖNDERİLEMEDİ') . ' (' . ($epostaMi ? 'e-postayla' : 'kullanıcı adıyla') . ' istendi)',
                (int) $r['id'], 'yönetici: ' . $r['username'], [['e-posta', self::maskEmail((string) $r['email']), self::maskEmail((string) $r['email'])]]);
        }
        if ($rows === []) {
            // Hesap yok: benzer iş yükü (belirteç + özet + şablon) — yanıt süresi farkı küçük kalsın; gönderim yapılmaz.
            [$t] = self::newToken();
            Mailer::template('Parola yenileme', str_repeat('x', 400), ['link' => self::adminUrl('parola-yenile?t=' . $t)]);
            Audit::log('parola_yenileme_istek', 'Eşleşen hesap yok (' . ($epostaMi ? 'e-postayla' : 'kullanıcı adıyla') . ' istendi); e-posta gönderilmedi', 0);
        }
        return ['durum' => 'ok', 'maske' => $maske, 'yol' => $yol, 'gonderilen' => $sent];
    }

    private static function sendResetMail(array $r, string $token, string $ip): bool
    {
        $site = self::siteName();
        $ad = trim((string) $r['name']) !== '' ? (string) $r['name'] : (string) $r['username'];
        $ipOzet = IslemKaydi::ipOzet($ip);
        $body = "Merhaba {$ad},\n\n{$site} yönetim paneli için parola yenileme isteği aldık.\n\n"
            . 'Kullanıcı adınız: ' . $r['username'] . "\n"
            . 'İstek zamanı: ' . self::when() . "\n"
            . 'İsteğin geldiği IP (özet): ' . ($ipOzet !== '' ? $ipOzet : 'bilinmiyor') . "\n\n"
            . "Aşağıdaki bağlantı 30 dakika geçerlidir ve yalnız bir kez kullanılabilir. Hesabınızda iki adımlı doğrulama açıksa yeni parolanızla girişte doğrulama kodu yine istenir. Parola yenilenince açık oturumlarınızın tümü kapatılır.\n\n"
            . 'Bu isteği siz yapmadıysanız bu e-postayı yok sayın; parolanız değişmez. Tekrar ederse site yöneticisine bildirin.';
        return Mailer::sendTemplate((string) $r['email'], 'Parola yenileme — ' . $site, 'Parola yenileme isteği', $body,
            ['link' => self::adminUrl('parola-yenile?t=' . $token), 'link_label' => 'Parolamı yenile'], ['to_name' => '']);
    }

    /** Geçerli (kullanılmamış, süresi dolmamış) belirteç → yönetici bilgisi; değilse null. */
    public static function resetTokenAdmin(string $token): ?array
    {
        if (!self::validTokenFormat($token)) {
            return null;
        }
        $r = Database::instance()->fetch('SELECT r.id AS reset_id, a.id, a.username, a.name, a.email, a.password_hash FROM admin_password_resets r JOIN admins a ON a.id = r.admin_id
            WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ? AND a.is_active = 1', [hash('sha256', $token), Database::now()]);
        return $r ?: null;
    }

    /**
     * Belirteçle yeni parola belirler. @return array{ok: bool, error: string, username: string}
     * Belirteç geçersizse error 'gecersiz'; parola politikası hatasında belirteç TÜKETİLMEZ (formda tekrar denenebilir).
     */
    public static function resetPassword(string $token, string $new, string $new2, string $ip): array
    {
        $row = self::resetTokenAdmin($token);
        if ($row === null) {
            return ['ok' => false, 'error' => 'gecersiz', 'username' => ''];
        }
        if (($e = Auth::validatePassword($new)) !== null) {
            return ['ok' => false, 'error' => $e, 'username' => (string) $row['username']];
        }
        if ($new !== $new2) {
            return ['ok' => false, 'error' => 'Yeni parolalar eşleşmiyor.', 'username' => (string) $row['username']];
        }
        if (password_verify($new, (string) $row['password_hash'])) {
            return ['ok' => false, 'error' => 'Yeni parola eskisiyle aynı olamaz.', 'username' => (string) $row['username']];
        }
        $db = Database::instance();
        $now = Database::now();
        // Tek kullanım: koşullu güncelleme (yarışta yalnız bir istek geçer).
        if ($db->query('UPDATE admin_password_resets SET used_at = ? WHERE id = ? AND used_at IS NULL AND expires_at > ?', [$now, (int) $row['reset_id'], $now])->rowCount() !== 1) {
            return ['ok' => false, 'error' => 'gecersiz', 'username' => ''];
        }
        $id = (int) $row['id'];
        $db->update('admins', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'must_change_password' => 0], 'id = :id', ['id' => $id]);
        $db->query('UPDATE admin_password_resets SET used_at = ? WHERE admin_id = ? AND used_at IS NULL', [$now, $id]);
        // 2FA'ya dokunulmaz. Tüm oturumlar kapanır; bu hesabın hatalı giriş sayacı sıfırlanır (IP sayacı kalır).
        $closed = Auth::revokeSessions($id);
        $db->query('DELETE FROM login_attempts WHERE username = ? AND success = 0', [(string) $row['username']]);
        Audit::log('parola_yenilendi', 'Parola e-posta bağlantısıyla yenilendi; ' . $closed . ' oturum kapatıldı', $id, 'yönetici: ' . $row['username'],
            [['parola', '••••', '••••']]);
        self::sendChangedMail($row, $ip);
        return ['ok' => true, 'error' => '', 'username' => (string) $row['username']];
    }

    private static function sendChangedMail(array $r, string $ip): void
    {
        if (!Mailer::isValidAddress((string) $r['email'])) {
            return;
        }
        $site = self::siteName();
        $ipOzet = IslemKaydi::ipOzet($ip);
        $body = "{$site} yönetim panelindeki hesabınızın parolası e-postayla gönderilen bağlantı kullanılarak değiştirildi.\n\n"
            . 'Kullanıcı adınız: ' . $r['username'] . "\n"
            . 'Değişiklik zamanı: ' . self::when() . "\n"
            . 'IP (özet): ' . ($ipOzet !== '' ? $ipOzet : 'bilinmiyor') . "\n\n"
            . "Güvenlik için açık oturumlarınızın tümü kapatıldı. İki adımlı doğrulama ayarınız değişmedi.\n\n"
            . 'Bu değişikliği siz yapmadıysanız hemen giriş sayfasındaki "Parolamı unuttum" ile parolanızı yeniden belirleyin ve site yöneticisine bildirin.';
        Mailer::sendTemplate((string) $r['email'], 'Parolanız değiştirildi — ' . $site, 'Parolanız değiştirildi', $body,
            ['link' => self::adminUrl('giris'), 'link_label' => 'Yönetim paneline git']);
    }

    // ------------------------------------------------------------------ e-posta değişikliği

    /** Bekleyen (tamamlanmamış, iptal edilmemiş, süresi dolmamış) değişiklik isteği. */
    public static function pendingEmailChange(int $adminId): ?array
    {
        $r = Database::instance()->fetch('SELECT * FROM admin_email_changes WHERE admin_id = ? AND completed_at IS NULL AND cancelled_at IS NULL AND expires_at > ? ORDER BY id DESC LIMIT 1',
            [$adminId, Database::now()]);
        return $r ?: null;
    }

    /**
     * Değişiklik isteği başlatır (çağıran parola/kod doğrulamasını yapmış olmalı).
     * @param array<string, mixed> $u Auth::user() satırı
     * @return array{ok: bool, error: string, onayEski: bool}
     */
    public static function requestEmailChange(array $u, string $new, string $ip): array
    {
        $new = trim($new);
        $old = trim((string) ($u['email'] ?? ''));
        if (!Mailer::isValidAddress($new) || mb_strlen($new) > 190) {
            return ['ok' => false, 'error' => 'Geçerli bir e-posta adresi girin.', 'onayEski' => false];
        }
        if (strtolower($new) === strtolower($old)) {
            return ['ok' => false, 'error' => 'Yeni adres mevcut adresinizle aynı.', 'onayEski' => false];
        }
        $oldValid = $old !== '' && Mailer::isValidAddress($old);
        if (!$oldValid && Yetki::rol((string) ($u['role'] ?? '')) !== 'admin') {
            return ['ok' => false, 'error' => 'Kayıtlı bir e-posta adresiniz olmadığı için onay gönderilemiyor. Adresinizi bir tam yönetici Yöneticiler ekranından ekleyebilir.', 'onayEski' => false];
        }
        if (!RateLimit::hit('email_change|' . (int) $u['id'], 3, 3600)) {
            return ['ok' => false, 'error' => 'Son bir saatte çok fazla değişiklik isteği yapıldı. Daha sonra tekrar deneyin.', 'onayEski' => false];
        }
        $db = Database::instance();
        $now = Database::now();
        $db->query('UPDATE admin_email_changes SET cancelled_at = ? WHERE admin_id = ? AND completed_at IS NULL AND cancelled_at IS NULL', [$now, (int) $u['id']]);
        [$tNew, $hNew] = self::newToken();
        [$tOld, $hOld] = $oldValid ? self::newToken() : [null, null];
        $id = $db->insert('admin_email_changes', ['admin_id' => (int) $u['id'], 'old_email' => mb_substr($old, 0, 190), 'new_email' => $new,
            'old_token_hash' => $hOld, 'new_token_hash' => $hNew, 'ip' => mb_substr($ip, 0, 45), 'created_at' => $now,
            'expires_at' => date('Y-m-d H:i:s', time() + self::EMAIL_TTL)]);
        $site = self::siteName();
        $ipOzet = IslemKaydi::ipOzet($ip) ?: 'bilinmiyor';
        $ok = true;
        if ($oldValid) {
            $body = "{$site} yönetim panelindeki hesabınızın e-posta adresini değiştirme isteği yapıldı.\n\n"
                . 'Kullanıcı adınız: ' . $u['username'] . "\n"
                . 'Yeni adres: ' . self::maskEmail($new) . "\n"
                . 'İstek zamanı: ' . self::when() . "\n"
                . 'IP (özet): ' . $ipOzet . "\n\n"
                . "Değişikliği onaylamak için aşağıdaki bağlantıyı açın (24 saat geçerli). Yeni adrese de ayrı bir doğrulama bağlantısı gönderildi; adres ancak ikisi de onaylanınca değişir.\n\n"
                . 'Bu isteği siz yapmadıysanız bağlantıyı açıp "İsteği iptal et" düğmesine basın, ardından parolanızı değiştirin: hesabınıza başkası girmiş olabilir.';
            $ok = Mailer::sendTemplate($old, 'E-posta adresi değişikliği onayı — ' . $site, 'E-posta adresi değişikliği', $body,
                ['link' => self::adminUrl('eposta-onay?t=' . $tOld), 'link_label' => 'Değişikliği incele ve onayla']);
        }
        if ($ok) {
            $body = "{$site} yönetim panelinde bir hesabın e-posta adresi olarak bu adres girildi.\n\n"
                . 'Kullanıcı adı: ' . $u['username'] . "\n"
                . 'İstek zamanı: ' . self::when() . "\n\n"
                . 'Bu adresin size ait olduğunu doğrulamak için aşağıdaki bağlantıyı açın (24 saat geçerli).'
                . ($oldValid ? ' Değişiklik, mevcut adrese gönderilen onay da verildiğinde tamamlanır.' : '') . "\n\n"
                . 'Bu isteği tanımıyorsanız bu e-postayı yok sayın; adres değişmez.';
            $ok = Mailer::sendTemplate($new, 'Yeni e-posta adresinizi doğrulayın — ' . $site, 'E-posta adresi doğrulama', $body,
                ['link' => self::adminUrl('eposta-onay?t=' . $tNew), 'link_label' => 'Adresimi doğrula']);
        }
        if (!$ok) {
            $db->update('admin_email_changes', ['cancelled_at' => Database::now()], 'id = :id', ['id' => $id]);
            return ['ok' => false, 'error' => 'Onay e-postası gönderilemedi. Daha sonra tekrar deneyin ya da tam yöneticiye bildirin.', 'onayEski' => $oldValid];
        }
        Audit::log('eposta_degisiklik_istek', 'E-posta değişikliği istendi; onay ' . ($oldValid ? 'mevcut ve yeni adrese' : 'yeni adrese (mevcut adres yok)') . ' gönderildi',
            (int) $u['id'], 'yönetici: ' . $u['username'], [['e-posta', $oldValid ? self::maskEmail($old) : '—', self::maskEmail($new)]]);
        return ['ok' => true, 'error' => '', 'onayEski' => $oldValid];
    }

    /**
     * Bağlantıdaki belirteçle bekleyen isteği bulur. 'taraf': 'eski' (mevcut adres) | 'yeni'.
     * @return array{row: array<string, mixed>, taraf: string, username: string}|null
     */
    public static function emailChangeByToken(string $token): ?array
    {
        if (!self::validTokenFormat($token)) {
            return null;
        }
        $h = hash('sha256', $token);
        $r = Database::instance()->fetch('SELECT c.*, a.username FROM admin_email_changes c JOIN admins a ON a.id = c.admin_id
            WHERE (c.old_token_hash = ? OR c.new_token_hash = ?) AND c.completed_at IS NULL AND c.cancelled_at IS NULL AND c.expires_at > ? AND a.is_active = 1',
            [$h, $h, Database::now()]);
        if (!$r) {
            return null;
        }
        return ['row' => $r, 'taraf' => hash_equals((string) $r['new_token_hash'], $h) ? 'yeni' : 'eski', 'username' => (string) $r['username']];
    }

    /**
     * Onay: ilgili tarafı işaretler; gerekli onayların tümü verildiyse adresi değiştirir.
     * @return array{ok: bool, tamam: bool, message: string}
     */
    public static function confirmEmailChange(string $token): array
    {
        $f = self::emailChangeByToken($token);
        if ($f === null) {
            return ['ok' => false, 'tamam' => false, 'message' => 'Bağlantı geçersiz, kullanılmış ya da süresi dolmuş.'];
        }
        $db = Database::instance();
        $r = $f['row'];
        $now = Database::now();
        if ($f['taraf'] === 'yeni') {
            $db->query('UPDATE admin_email_changes SET new_confirmed_at = ? WHERE id = ? AND new_confirmed_at IS NULL', [$now, (int) $r['id']]);
        } else {
            $db->query('UPDATE admin_email_changes SET old_confirmed_at = ? WHERE id = ? AND old_confirmed_at IS NULL', [$now, (int) $r['id']]);
        }
        $r = $db->fetch('SELECT * FROM admin_email_changes WHERE id = ?', [(int) $r['id']]);
        $eskiTamam = $r['old_token_hash'] === null || $r['old_confirmed_at'] !== null;
        $yeniTamam = $r['new_confirmed_at'] !== null;
        Audit::log('eposta_degisiklik_onay', ($f['taraf'] === 'yeni' ? 'Yeni' : 'Mevcut') . ' adres onayı verildi', (int) $r['admin_id'], 'yönetici: ' . $f['username']);
        if (!$eskiTamam || !$yeniTamam) {
            return ['ok' => true, 'tamam' => false, 'message' => $f['taraf'] === 'yeni'
                ? 'Yeni adres doğrulandı. Değişiklik, mevcut adresinize gönderilen bağlantı da onaylanınca tamamlanır.'
                : 'Onayınız alındı. Değişiklik, yeni adrese gönderilen doğrulama bağlantısı da açılınca tamamlanır.'];
        }
        // Adres bu arada başka yoldan değiştiyse (ör. tam yönetici) istek uygulanmaz.
        $n = $db->query('UPDATE admins SET email = ? WHERE id = ? AND email = ?', [(string) $r['new_email'], (int) $r['admin_id'], (string) $r['old_email']])->rowCount();
        if ($n !== 1 && (string) $db->value('SELECT email FROM admins WHERE id = ?', [(int) $r['admin_id']]) !== (string) $r['new_email']) {
            $db->update('admin_email_changes', ['cancelled_at' => $now], 'id = :id', ['id' => (int) $r['id']]);
            return ['ok' => false, 'tamam' => false, 'message' => 'Hesabın e-posta adresi bu arada değiştiği için istek uygulanmadı. Gerekirse yeni bir istek başlatın.'];
        }
        $db->update('admin_email_changes', ['completed_at' => $now], 'id = :id', ['id' => (int) $r['id']]);
        // Eski adrese gitmiş, kullanılmamış parola yenileme bağlantıları artık geçersiz.
        self::revokeResetTokens((int) $r['admin_id']);
        Auth::refresh();
        Audit::log('eposta_degisti', 'E-posta adresi değişti (onaylarla)', (int) $r['admin_id'], 'yönetici: ' . $f['username'],
            [['e-posta', IslemKaydi::ozet('e-posta', $r['old_email']), self::maskEmail((string) $r['new_email'])]]);
        if (Mailer::isValidAddress((string) $r['old_email'])) {
            $site = self::siteName();
            Mailer::sendTemplate((string) $r['old_email'], 'E-posta adresiniz değiştirildi — ' . $site, 'E-posta adresiniz değiştirildi',
                "{$site} yönetim panelindeki hesabınızın (kullanıcı adı: {$f['username']}) e-posta adresi " . self::maskEmail((string) $r['new_email'])
                . " olarak değiştirildi (" . self::when() . ").\n\nParola yenileme bağlantıları artık yeni adrese gönderilecek. Bu değişikliği siz yapmadıysanız hemen site yöneticisine bildirin.");
        }
        return ['ok' => true, 'tamam' => true, 'message' => 'E-posta adresiniz değiştirildi: ' . self::maskEmail((string) $r['new_email']) . '.'];
    }

    /** Bağlantıdan iptal (iki taraftan herhangi biri). */
    public static function cancelEmailChangeByToken(string $token): bool
    {
        $f = self::emailChangeByToken($token);
        if ($f === null) {
            return false;
        }
        Database::instance()->update('admin_email_changes', ['cancelled_at' => Database::now()], 'id = :id', ['id' => (int) $f['row']['id']]);
        Audit::log('eposta_degisiklik_iptal', 'E-posta değişikliği bağlantıdan iptal edildi (' . ($f['taraf'] === 'yeni' ? 'yeni' : 'mevcut') . ' adres)', (int) $f['row']['admin_id'], 'yönetici: ' . $f['username']);
        return true;
    }

    /** Profil ekranından iptal. */
    public static function cancelEmailChange(int $adminId): int
    {
        return Database::instance()->query('UPDATE admin_email_changes SET cancelled_at = ? WHERE admin_id = ? AND completed_at IS NULL AND cancelled_at IS NULL',
            [Database::now(), $adminId])->rowCount();
    }

    /** Kullanılmamış parola yenileme belirteçlerini geçersiz kılar. @return int */
    public static function revokeResetTokens(int $adminId): int
    {
        return Database::instance()->query('UPDATE admin_password_resets SET used_at = ? WHERE admin_id = ? AND used_at IS NULL', [Database::now(), $adminId])->rowCount();
    }

    /**
     * Tam yönetici başka bir yöneticinin adresini Yöneticiler ekranından değiştirdi: bekleyen parola yenileme ve e-posta
     * değişikliği belirteçleri iptal edilir, eski (geçerli) adrese bildirim gider.
     */
    public static function adminChangedEmail(int $adminId, string $username, string $old, string $new): void
    {
        self::revokeResetTokens($adminId);
        self::cancelEmailChange($adminId);
        if (Mailer::isValidAddress($old)) {
            $site = self::siteName();
            Mailer::sendTemplate($old, 'E-posta adresiniz değiştirildi — ' . $site, 'E-posta adresiniz değiştirildi',
                "{$site} yönetim panelindeki hesabınızın (kullanıcı adı: {$username}) e-posta adresi bir tam yönetici tarafından "
                . ($new !== '' ? self::maskEmail($new) . ' olarak değiştirildi' : 'kaldırıldı') . ' (' . self::when() . ").\n\n"
                . 'Parola yenileme bağlantıları artık bu adrese gönderilmeyecek. Bu değişikliği beklemiyorsanız site yöneticisine bildirin.');
        }
    }

    /** Bakım: 7 günden eski belirteç kayıtlarını siler. @return int silinen */
    public static function prune(Database $db): int
    {
        $t = date('Y-m-d H:i:s', time() - 7 * 86400);
        return $db->delete('admin_password_resets', 'expires_at < ?', [$t]) + $db->delete('admin_email_changes', 'expires_at < ?', [$t]);
    }
}
