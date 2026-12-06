<?php
declare(strict_types=1);

/**
 * İşveren maliyeti hesaplama: brüt ya da net ücretten tek ayın bordrosu, Hazine teşviki ve toplam işveren maliyeti.
 * Bordro motoru maaş aracından (App\Tools\Maas\Bordro) gelir; App\Tools\Isverenmaliyeti\Maliyet işyeri türü ve dökümü ekler.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken aynı hesap views/index.php'de anında çalışır.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Isverenmaliyeti\Maliyet;

return [
    'module' => 'isverenmaliyeti',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Maliyet::params();
        $q = [];
        foreach (['tip', 'tutar', 'ay', 'kum', 'isyeri'] as $k) {
            $v = $req->query($k);
            if ($v !== null) {
                $q[$k] = is_string($v) ? trim($v) : '';
            }
        }
        $in = [
            'tip' => ($q['tip'] ?? '') === 'net' ? 'net' : 'brut',
            'tutar' => $q['tutar'] ?? '',
            'ay' => max(1, min(12, (int) ($q['ay'] ?? '1'))),
            'kum' => $q['kum'] ?? '',
            'isyeri' => in_array($q['isyeri'] ?? '', Maliyet::ISYERI, true) ? $q['isyeri'] : App\Tools\Maas\Tesvik::VARSAYILAN,
        ];
        $sonuc = null;
        $hata = null;
        if (isset($q['tutar'])) {
            try {
                $sonuc = Maliyet::formdan($q, $p);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:isverenmaliyeti/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
