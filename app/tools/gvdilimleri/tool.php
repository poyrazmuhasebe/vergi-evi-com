<?php
declare(strict_types=1);

/**
 * Gelir Vergisi Dilimleri: 2026 ücret ve ücret dışı tarifeleri (Tax::tariff'ten üretilir) ve matrahın düştüğü dilimi
 * gösteren mini hesap. JS kapalıyken mini hesap GET ile sunucuda yapılır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Gvdilimleri\Dilimler;

return [
    'module' => 'gvdilimleri',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $tablolar = ['ucret' => Dilimler::tablo('ucret'), 'diger' => Dilimler::tablo('diger')];
        $in = [
            'matrah' => $q('matrah'),
            'tarife' => $q('tarife') === 'diger' ? 'diger' : 'ucret',
        ];
        $sonuc = null;
        $hata = null;
        if ($in['matrah'] !== '') {
            $m = Num::parse($in['matrah']);
            try {
                if ($m === null || is_nan($m)) {
                    throw new InvalidArgumentException('Matrahı yalnızca rakam ve ondalık için virgülle girin (ör. 450.000,00).');
                }
                $sonuc = Dilimler::bul($m, $in['tarife']);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        if ($req->query('matrah') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:gvdilimleri/index', $data + compact('tablolar', 'in', 'sonuc', 'hata'));
    },
];
