<?php
declare(strict_types=1);

/**
 * Şirket Kuruluş ve Ticaret Sicili Masrafı Hesaplama (HK (1) sayılı tarife C, HK md. 123/2 istisnası, TTSG ilanı, İTO 2026 oda ücretleri,
 * 4054 md. 39/1-c Rekabet Kurumu payı). JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır;
 * JS açıkken assets/js/tools/sirketkurulus.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Sirketkurulus\Calculator;

return [
    'module' => 'sirketkurulus',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['tur', 'islem', 'sermaye', 'kelime', 'temsilci', 'imza', 'oda', 'oda_ucret', 'oda_kayit', 'kadin_koop'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['islem'] !== null || $q['sermaye'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:sirketkurulus/index', $data + $r + ['params' => Calculator::params()]);
    },
];
