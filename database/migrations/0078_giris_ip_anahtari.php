<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\RateLimit;

/*
 * Güvenlik denetimi O1 (2026-12-03): yönetici giriş IP kilidi IPv6'da /64 önek anahtarıyla sayılır (adres döndürerek atlatılamasın).
 *  - login_attempts.ip_anahtar VARCHAR(45) NOT NULL DEFAULT '': RateLimit::istemci(ip) — IPv4 adresin kendisi, IPv6 "<16 onaltılık>::/64".
 *    ip sütunu ham adresi (kayıt amaçlı) tutmaya devam eder; Auth::isLocked artık ip_anahtar'a bakar.
 *  - Mevcut satırlar doldurulur (her farklı ip için bir UPDATE; tablo bakım cron'unda 30 günde temizlenir, küçük kalır).
 *  - İndeks (ip_anahtar, created_at).
 * Kod migration'dan önce yüklenirse Auth eski sorguya (ip) düşer. İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Giriş denemelerinde IPv6 /64 kilit anahtarı (login_attempts.ip_anahtar)',
    'up' => static function (Database $db): void {
        try {
            $db->value('SELECT ip_anahtar FROM login_attempts LIMIT 1');
        } catch (\Throwable) {
            $db->pdo()->exec("ALTER TABLE login_attempts ADD COLUMN ip_anahtar VARCHAR(45) NOT NULL DEFAULT ''");
        }
        try {
            $db->pdo()->exec('CREATE INDEX idx_login_attempts_ip_anahtar ON login_attempts (ip_anahtar, created_at)');
        } catch (\Throwable) {
            // indeks zaten var
        }
        foreach ($db->fetchAll("SELECT DISTINCT ip FROM login_attempts WHERE ip_anahtar = ''") as $r) {
            $ip = (string) $r['ip'];
            $db->query("UPDATE login_attempts SET ip_anahtar = ? WHERE ip = ? AND ip_anahtar = ''", [mb_substr(RateLimit::istemci($ip), 0, 45), $ip]);
        }
    },
];
