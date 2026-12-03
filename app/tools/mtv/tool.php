<?php
declare(strict_types=1);

/**
 * MTV hesaplama. JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır (App\Tools\Mtv\Calculator);
 * JS açıkken aynı hesap görünüm betiğinde anında çalışır. Tarifeler araca özgü parametrelerdir (Tax::get, dönemli).
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Mtv\Calculator;

return [
    'module' => 'mtv',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::params();
        $yil = Tax::period();
        $alanlar = ['tur', 'motor', 'cc', 'kw', 'model', 'tescil', 'deger', 'kasko', 'koltuk', 'kg'];
        $q = [];
        foreach ($alanlar as $k) {
            $v = $req->query($k);
            if ($v !== null) {
                $q[$k] = is_string($v) ? trim($v) : '';
            }
        }
        $in = array_fill_keys($alanlar, '');
        $in = array_merge($in, $q);
        if (!isset(Calculator::TURLER[$in['tur']])) {
            $in['tur'] = 'otomobil';
        }
        $in['motor'] = $in['motor'] === 'elektrik' ? 'elektrik' : 'icten';
        $sonuc = null;
        $hata = null;
        if (isset($q['model'])) {
            try {
                $sonuc = Calculator::formdan($q, $p, $yil);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:mtv/index', $data + compact('p', 'yil', 'in', 'sonuc', 'hata'));
    },
];
