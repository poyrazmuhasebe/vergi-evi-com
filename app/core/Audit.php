<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yönetim panelindeki değişikliklerin denetim kaydı.
 * İsteğe bağlı $target (işlemin hedefi, ör. "yönetici: ali") ve $changes (eski→yeni özetleri; IslemKaydi::degisiklik()
 * ile üretilir, hassas değerler maskeli) migration 0043 sütunlarına yazılır; tarayıcı özeti (ua) her kayda otomatik eklenir.
 * Sütunlar henüz yoksa (migration öncesi) eski biçimle yazılır.
 */
final class Audit
{
    private static bool $extended = true;

    /** @param array<int, array{0: string, 1: string, 2: string}> $changes */
    public static function log(string $action, string $detail = '', ?int $adminId = null, string $target = '', array $changes = []): void
    {
        $row = [
            'admin_id'   => $adminId ?? (int) Session::get('admin_id', 0),
            'action'     => mb_substr($action, 0, 60),
            'detail'     => mb_substr($detail, 0, 500),
            'ip'         => Request::clientIp(),
            'created_at' => Database::now(),
        ];
        try {
            if (self::$extended) {
                try {
                    Database::instance()->insert('audit_log', $row + [
                        'target' => mb_substr($target, 0, 190),
                        'changes' => $changes !== [] ? json_encode(array_slice($changes, 0, 40), JSON_UNESCAPED_UNICODE) : null,
                        'ua' => mb_substr(IslemKaydi::uaOzet((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 120),
                    ]);
                    return;
                } catch (\PDOException) {
                    self::$extended = false; // migration 0043 uygulanmamış
                }
            }
            Database::instance()->insert('audit_log', $row);
        } catch (\Throwable $e) {
            Logger::error('Denetim kaydı yazılamadı: ' . $e->getMessage());
        }
    }
}
