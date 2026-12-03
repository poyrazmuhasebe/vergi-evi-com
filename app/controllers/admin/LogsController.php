<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Logger;
use App\Core\Request;

/** Uygulama günlüğünün (storage/logs/app-YYYY-AA.log) son kayıtları. Yalnızca okuma. */
final class LogsController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('sistem');
        $level = $req->str('seviye') === 'tumu' ? null : 'ERROR';
        $this->view('admin/logs', [
            'rows' => Logger::recent(200, $level),
            'all' => $level === null,
        ]);
    }
}
