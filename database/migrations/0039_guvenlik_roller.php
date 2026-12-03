<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

/*
 * Panel güvenliği ve roller (2026-12-01; docs/panel/IS_PLANI.md İP-8, docs/panel/kilavuz-2fa-roller.md):
 *  - Roller: admin | icerik | seo | hesap (App\Core\Yetki). Eski 'editor' → 'icerik'; admins.role varsayılanı 'icerik'.
 *  - İsteğe bağlı iki adımlı doğrulama (TOTP): admins.totp_secret (app_key'den türetilen anahtarla şifreli; App\Core\Totp),
 *    totp_enabled, totp_last_step (aynı kodun ikinci kez kullanılmasını engeller), totp_enabled_at.
 *    admin_recovery_codes: 10 tek kullanımlık kurtarma kodunun YALNIZ HMAC özetleri.
 *  - Son giriş bilgisi: admins.prev_login_at / prev_login_ip (bir önceki başarılı giriş; "son girişiniz" bildirimi).
 *  - Açık oturumlar: admin_sessions (oturum belirtecinin SHA-256 özeti, IP, tarayıcı, son etkinlik, kapatılma zamanı).
 *    Oturum kimliği ya da belirtecin kendisi saklanmaz.
 *  - audit_log: işlem kaydı ekranının süzgeçleri için (admin_id, created_at) ve (action, created_at) indeksleri.
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Panel güvenliği: roller (editor→icerik), isteğe bağlı TOTP 2FA + kurtarma kodları, açık oturumlar, son giriş, işlem kaydı indeksleri',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $has = static function (string $table, string $col) use ($db): bool {
            try {
                $db->value('SELECT ' . $col . ' FROM ' . $table . ' LIMIT 1');
                return true;
            } catch (\Throwable) {
                return false;
            }
        };
        $cols = [
            'totp_secret' => 'VARCHAR(255) NULL',
            'totp_enabled' => 'TINYINT NOT NULL DEFAULT 0',
            'totp_last_step' => 'BIGINT NULL',
            'totp_enabled_at' => 'DATETIME NULL',
            'prev_login_at' => 'DATETIME NULL',
            'prev_login_ip' => 'VARCHAR(45) NULL',
        ];
        foreach ($cols as $c => $def) {
            if (!$has('admins', $c)) {
                $db->pdo()->exec("ALTER TABLE admins ADD COLUMN {$c} {$def}");
            }
        }
        $db->query("UPDATE admins SET role = 'icerik' WHERE role = 'editor'");
        if (!$sqlite) {
            $db->pdo()->exec("ALTER TABLE admins MODIFY role VARCHAR(20) NOT NULL DEFAULT 'icerik'");
        }

        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $int = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS admin_recovery_codes (id {$auto}, admin_id {$int} NOT NULL,
            code_hash CHAR(64) NOT NULL, used_at DATETIME NULL, created_at DATETIME NOT NULL)" . Migrator::tableOptions($db));
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS admin_sessions (id {$auto}, admin_id {$int} NOT NULL,
            token_hash CHAR(64) NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', user_agent VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL, last_seen_at DATETIME NOT NULL, revoked_at DATETIME NULL)" . Migrator::tableOptions($db));
        foreach ([
            'CREATE INDEX idx_arc_admin ON admin_recovery_codes (admin_id, code_hash)',
            'CREATE UNIQUE INDEX uq_admin_sessions_token ON admin_sessions (token_hash)',
            'CREATE INDEX idx_admin_sessions_admin ON admin_sessions (admin_id, revoked_at)',
            'CREATE INDEX idx_audit_admin ON audit_log (admin_id, created_at)',
            'CREATE INDEX idx_audit_action ON audit_log (action, created_at)',
        ] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }
    },
];
