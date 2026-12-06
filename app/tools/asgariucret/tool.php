<?php
declare(strict_types=1);

/**
 * Asgari ücret hesaplama: 2026 asgari ücret dökümü ve işveren maliyeti (App\Tools\Asgariucret\Asgari).
 * Girdi gerektirmez; Hazine teşviki açık üç seçenekle seçilir: isyeri = imalat | diger (varsayılan) | yok (App\Tools\Maas\Tesvik;
 * puanlar Yıllık Parametreler'den; eski ?puan= bağlantıları eşlenir). JS kapalıyken form POST ile gönderilir; JS açıkken aynı hesap anında çalışır.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Asgariucret\Asgari;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Tesvik;

return [
    'module' => 'asgariucret',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Bordro::params();
        $raw = ['isyeri' => $req->query('isyeri'), 'tesvik' => $req->query('tesvik'), 'puan' => $req->query('puan')];
        $isyeri = Tesvik::secim($raw, $p);
        $in = ['isyeri' => $isyeri ?? Tesvik::VARSAYILAN];
        $hata = null;
        try {
            if ($isyeri === null) {
                throw new InvalidArgumentException(Tesvik::HATA);
            }
            $sonuc = Asgari::dokum($p, Tesvik::puan($isyeri, $p));
        } catch (InvalidArgumentException $e) {
            $hata = $e->getMessage();
            // Puana bağlı olmayan döküm gösterilir; teşvikli maliyet sütunu görünümde "—" basılır (varsayılan puana sessizce dönülmez).
            // Bu döküm koddaki hesapla üretilir: yayındaki formül 0 puanı da reddederse sayfa yine açılır (HTTP 500 olmaz).
            try {
                $sonuc = Asgari::dokum($p, 0.0);
            } catch (InvalidArgumentException) {
                App\Core\Formul\Arac::kodYolunaZorla(true);
                try {
                    $sonuc = Asgari::dokum($p, 0.0);
                } finally {
                    App\Core\Formul\Arac::kodYolunaZorla(false);
                }
            }
        }
        if (array_filter($raw, static fn ($v): bool => $v !== null) !== []) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:asgariucret/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
