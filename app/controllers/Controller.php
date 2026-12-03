<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\Session;
use App\Core\View;

abstract class Controller
{
    protected function view(string $view, array $data = [], int $status = 200): void
    {
        View::display($view, $data, $status);
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash('msg', ['type' => $type, 'text' => $message]);
    }

    protected function redirect(string $to): never
    {
        Response::redirect($to);
    }

    protected function json(array $data, int $code = 200): never
    {
        Response::json($data, $code);
    }

    /** Form hatasında girilen değerleri bir sonraki istek için sakla (parola alanları hariç). */
    protected function keepOld(array $input): void
    {
        foreach ($input as $k => $v) {
            if (str_contains((string) $k, 'pass') || str_contains((string) $k, 'parola') || str_starts_with((string) $k, '_')) {
                unset($input[$k]);
            }
        }
        $_SESSION['_old'] = $input;
    }
}
