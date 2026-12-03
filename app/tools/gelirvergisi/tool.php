<?php
declare(strict_types=1);

/**
 * Gelir Vergisi Hesaplama aracı. JS kapalıyken form GET ile gönderilir ve vergi sunucuda hesaplanır;
 * JS açıkken aynı formül (Calc.incomeTax) anında çalışır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Gelirvergisi\Calculator;

return [
    'module' => 'gelirvergisi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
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
                    throw new InvalidArgumentException('Matrahı yalnızca rakam ve ondalık için virgülle girin (ör. 750.000,00).');
                }
                $sonuc = Calculator::hesapla($m, $in['tarife']);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        if ($req->query('matrah') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:gelirvergisi/index', $data + compact('in', 'sonuc', 'hata'));
    },
];
