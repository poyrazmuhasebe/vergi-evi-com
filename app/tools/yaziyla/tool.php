<?php
declare(strict_types=1);

/**
 * Tutarı yazıya çevirme aracı. JS kapalıyken GET ile sunucuda çevrilir; JS açıkken aynı kurallar
 * (views/index.php) yazarken anında uygulanır.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Yaziyla\Converter;

return [
    'module' => 'yaziyla',
    'render' => static function (Request $req, array $tool, array $data): void {
        $gonderildi = $req->query('tutar') !== null;
        $in = [
            'tutar' => $req->str('tutar'),
            'yalniz' => $req->query('yalniz', $gonderildi ? '' : '1') === '1',
            'yazim' => $req->query('yazim') === 'bitisik' ? 'bitisik' : 'ayrik',
            'harf' => $req->query('harf') === 'buyuk' ? 'buyuk' : 'normal',
            'birim' => $req->query('birim') === 'kisa' ? 'kisa' : 'uzun',
        ];
        $sonuc = null;
        $rakam = null;
        $hata = null;
        if ($in['tutar'] !== '') {
            try {
                // Alan en fazla 40 karakter alır (maxlength); daha uzun girdi kırpılmaz, hata verilir.
                if (mb_strlen($in['tutar']) > Converter::AZAMI_UZUNLUK) {
                    throw new InvalidArgumentException(Converter::UZUNLUK_HATA);
                }
                [$lira, $kurus] = Converter::parse($in['tutar']);
                $sonuc = Converter::yaz($lira, $kurus, [
                    'yalniz' => $in['yalniz'], 'bitisik' => $in['yazim'] === 'bitisik',
                    'buyuk' => $in['harf'] === 'buyuk', 'birim' => $in['birim'],
                ]);
                $rakam = number_format($lira, 0, ',', '.') . ',' . str_pad((string) $kurus, 2, '0', STR_PAD_LEFT) . ' TL';
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:yaziyla/index', $data + compact('in', 'sonuc', 'rakam', 'hata'));
    },
];
