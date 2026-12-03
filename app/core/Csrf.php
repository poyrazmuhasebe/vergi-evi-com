<?php
declare(strict_types=1);

namespace App\Core;

/**
 * CSRF koruması: oturum başına bir belirteç; formlarda gizli alan,
 * fetch isteklerinde X-CSRF-Token başlığı olarak gönderilir.
 */
final class Csrf
{
    public static function token(): string
    {
        Session::start();
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token): bool
    {
        $known = $_SESSION['_csrf'] ?? '';
        return is_string($token) && $known !== '' && hash_equals($known, $token);
    }

    /** POST isteklerinde zorunlu; başarısızsa 419 döner. */
    public static function middleware(): callable
    {
        return static function (Request $req): void {
            if (!$req->isPost()) {
                return;
            }
            $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($req->json()['_csrf'] ?? null));
            if (!self::verify(is_string($token) ? $token : null)) {
                if ($req->isAjax()) {
                    Response::json(['ok' => false, 'message' => 'Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.'], 419);
                }
                http_response_code(419);
                echo 'Güvenlik doğrulaması başarısız. Lütfen sayfayı yenileyip tekrar deneyin.';
                exit;
            }
        };
    }
}
