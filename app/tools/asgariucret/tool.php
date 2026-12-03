<?php
declare(strict_types=1);

/**
 * Asgari ücret hesaplama: 2026 asgari ücret dökümü ve işveren maliyeti (App\Tools\Asgariucret\Asgari).
 * Girdi gerektirmez; teşvik puanı GET ile değiştirilebilir. JS açıkken aynı hesap anında çalışır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Asgariucret\Asgari;
use App\Tools\Maas\Bordro;

return [
    'module' => 'asgariucret',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Bordro::params();
        $raw = $req->query('puan');
        $in = ['puan' => is_string($raw) ? trim($raw) : str_replace('.', ',', (string) $p['tesvikPuani'])];
        $hata = null;
        $puan = Num::parse($in['puan']);
        try {
            if ($puan === null || is_nan($puan)) {
                throw new InvalidArgumentException('Teşvik puanını yalnızca rakam ve ondalık için virgülle girin (ör. 5 ya da 2,5).');
            }
            $sonuc = Asgari::dokum($p, $puan);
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
        if ($raw !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:asgariucret/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
