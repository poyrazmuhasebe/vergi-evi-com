<?php
declare(strict_types=1);

/**
 * TCKN Doğrulama aracı. KİŞİSEL VERİ: TC kimlik numarası sunucuya gönderilmez.
 * Giriş alanının "name" niteliği yoktur, bu yüzden form gönderilse bile numara adres satırına/sunucuya gitmez;
 * hesap yalnızca tarayıcıda yapılır (App\Tools\Tckn\TcknCheck ile aynı kurallar). Sunucu sorgu parametrelerini okumaz.
 */

use App\Core\Request;
use App\Core\View;

return [
    'module' => 'tckn',
    'render' => static function (Request $req, array $tool, array $data): void {
        if (!empty($_GET)) {
            // Elle eklenmiş parametreli adresler indekslenmez; değerler okunmaz ve sayfaya basılmaz.
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:tckn/index', $data);
    },
];
