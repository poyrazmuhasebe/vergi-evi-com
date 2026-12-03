<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Core\View;
use App\Core\Yetki;

abstract class AdminController extends Controller
{
    protected function view(string $view, array $data = [], int $status = 200): void
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
        $data['admin'] = Auth::user();
        View::display($view, $data, $status);
    }

    /** Geriye uyumlu: requireRole('admin') yalnız tam yöneticiye izin verir (requirePermission('admin') ile aynı). */
    protected function requireRole(string $role): void
    {
        $this->requirePermission($role === 'admin' ? 'admin' : null);
    }

    /**
     * İzin denetimi (App\Core\Yetki). İzinsiz: AJAX → 403 JSON; sayfa → uyarı ile Özet'e yönlendirme.
     * 'admin' = yalnız tam yönetici; null = oturum açmış her yönetici.
     */
    protected function requirePermission(?string $permission): void
    {
        $u = Auth::user();
        if (!$u || !Yetki::izinVar($u, $permission)) {
            if ($u) {
                \App\Core\Audit::log('yetkisiz_erisim', 'İzin: ' . (string) $permission);
            }
            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
                Response::json(['ok' => false, 'message' => 'Bu işlem için yetkiniz yok.'], 403);
            }
            http_response_code(403);
            $this->flash('error', 'Bu işlem için yetkiniz yok.');
            Response::redirect(admin_path());
        }
    }

    /** Boş string → null; sayısal alanlar için yardımcı. */
    protected static function bool(mixed $v): int
    {
        return in_array($v, ['1', 1, 'on', true, 'true'], true) ? 1 : 0;
    }

    protected static function slugOrFail(string $slug): string
    {
        $slug = slugify($slug);
        if ($slug === '' || strlen($slug) > 120) {
            throw new \InvalidArgumentException('Geçerli bir slug girin (yalnızca harf, rakam ve tire).');
        }
        return $slug;
    }
}
