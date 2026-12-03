<?php
declare(strict_types=1);

/**
 * VKN Doğrulama aracı: 10 haneli vergi kimlik numarasının kontrol basamağını denetler (tek veya toplu).
 * Yalnızca biçimsel doğrulamadır; GİB'e istek atılmaz. JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Vkn\VknCheck;

return [
    'module' => 'vkn',
    'render' => static function (Request $req, array $tool, array $data): void {
        $mod = $req->query('mod') === 'toplu' ? 'toplu' : 'tek';
        $vknRaw = mb_substr($req->str('vkn'), 0, 40);
        $listeRaw = mb_substr($req->str('liste'), 0, 6000);
        $sonuc = null;
        $toplu = null;
        if ($mod === 'tek' && $vknRaw !== '') {
            $sonuc = VknCheck::check($vknRaw);
            if ($sonuc['vkn'] !== '' && preg_match('/^\d{10}$/', $sonuc['vkn'])) {
                $sonuc['adimlar'] = VknCheck::steps(substr($sonuc['vkn'], 0, 9));
            }
        } elseif ($mod === 'toplu' && trim($listeRaw) !== '') {
            $toplu = VknCheck::bulk($listeRaw);
        }
        if ($vknRaw !== '' || trim($listeRaw) !== '') {
            $data['seo']->robots = 'noindex,follow';
        }
        $max = VknCheck::MAX_SATIR;
        View::display('tool:vkn/index', $data + compact('mod', 'vknRaw', 'listeRaw', 'sonuc', 'toplu', 'max'));
    },
];
