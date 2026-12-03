<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;
use App\Core\Settings;

/*
 * Hesap kurtarma ve ayrıntılı işlem kaydı (2026-12-01; docs/panel/IS_PLANI.md 3. tur, docs/panel/kilavuz-2fa-roller.md):
 *  - admin_password_resets: "Parolamı unuttum" belirteçleri. Belirtecin kendisi DEĞİL, yalnız SHA-256 özeti saklanır;
 *    30 dk geçerli, tek kullanımlık (used_at), yeni istek eskisini geçersiz kılar (App\Core\HesapKurtarma).
 *  - admin_email_changes: e-posta değişikliği istekleri. Mevcut adrese ve yeni adrese giden iki ayrı belirtecin özetleri;
 *    ikisi de onaylanınca adres değişir (mevcut adres yoksa yalnız yeni adres onayı; bu yolu yalnız tam yönetici açabilir).
 *  - audit_log: target (işlemin hedefi), changes (eski→yeni özetleri, JSON; hassas değerler maskeli), ua (tarayıcı özeti).
 *  - settings: audit_saklama_gun (işlem kaydı saklama süresi; 30/90/180/365/730 gün ya da 0 = süresiz; varsayılan 730 =
 *    önceki "2 yıl" kuralı). Etiketi boş: Site Ayarları'nda görünmez, Yönetim → İşlem kaydı ekranından değiştirilir.
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Hesap kurtarma: parola yenileme ve e-posta değişikliği belirteçleri, ayrıntılı işlem kaydı, kayıt saklama süresi ayarı',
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
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $int = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS admin_password_resets (id {$auto}, admin_id {$int} NOT NULL,
            token_hash CHAR(64) NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', created_at DATETIME NOT NULL,
            expires_at DATETIME NOT NULL, used_at DATETIME NULL)" . Migrator::tableOptions($db));
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS admin_email_changes (id {$auto}, admin_id {$int} NOT NULL,
            old_email VARCHAR(190) NOT NULL DEFAULT '', new_email VARCHAR(190) NOT NULL,
            old_token_hash CHAR(64) NULL, new_token_hash CHAR(64) NOT NULL,
            old_confirmed_at DATETIME NULL, new_confirmed_at DATETIME NULL,
            ip VARCHAR(45) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL,
            completed_at DATETIME NULL, cancelled_at DATETIME NULL)" . Migrator::tableOptions($db));
        foreach ([
            'CREATE UNIQUE INDEX uq_apr_token ON admin_password_resets (token_hash)',
            'CREATE INDEX idx_apr_admin ON admin_password_resets (admin_id, used_at)',
            'CREATE INDEX idx_aec_admin ON admin_email_changes (admin_id, completed_at)',
            'CREATE INDEX idx_aec_old ON admin_email_changes (old_token_hash)',
            'CREATE INDEX idx_aec_new ON admin_email_changes (new_token_hash)',
        ] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }

        foreach ([
            'target' => "VARCHAR(190) NOT NULL DEFAULT ''",
            'changes' => 'TEXT NULL',
            'ua' => "VARCHAR(120) NOT NULL DEFAULT ''",
        ] as $c => $def) {
            if (!$has('audit_log', $c)) {
                $db->pdo()->exec("ALTER TABLE audit_log ADD COLUMN {$c} {$def}");
            }
        }

        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', ['audit_saklama_gun'])) {
            $db->insert('settings', ['skey' => 'audit_saklama_gun', 'svalue' => '730', 'sgroup' => 'guvenlik', 'label' => '',
                'stype' => 'text', 'sort_order' => 1, 'updated_at' => Database::now()]);
        }
        Settings::flush();
    },
];
