<?php
declare(strict_types=1);

/**
 * SGK primi hesaplama (4/a): brüt ücret ve prim gününe göre prime esas kazanç, sigorta kollarına göre işçi ve işveren payları.
 * JS kapalıyken form POST ile gönderilir ve tablo sunucuda hesaplanır (App\Tools\Sgkprimi\Prim); JS açıkken aynı hesap anında çalışır.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Sgkprimi\Prim;

return [
    'module' => 'sgkprimi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Prim::params();
        $q = [];
        foreach (['brut', 'gun', 'isyeri'] as $k) {
            $v = $req->query($k);
            if ($v !== null) {
                $q[$k] = is_string($v) ? trim($v) : '';
            }
        }
        $in = [
            'brut' => $q['brut'] ?? '',
            'gun' => $q['gun'] ?? '30',
            'isyeri' => in_array($q['isyeri'] ?? '', Prim::ISYERI, true) ? $q['isyeri'] : 'diger',
        ];
        $sonuc = null;
        $hata = null;
        $hataAlanF = null; // formül doğrulamasının "alan" anahtarı (varsa görünüm mesaj önekine bakmaz)
        if (isset($q['brut'])) {
            try {
                $sonuc = Prim::formdan($q, $p);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                $hataAlanF = $e instanceof App\Core\Formul\DogrulamaHatasi ? $e->alan : null;
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:sgkprimi/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlanF'));
    },
];
