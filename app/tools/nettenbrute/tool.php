<?php
declare(strict_types=1);

/**
 * Netten brüte maaş hesaplama: her ay için hedef nete ulaşan brüt ücret (App\Tools\Maas\Bordro::nettenYil, ikili arama).
 * JS kapalıyken form gönderilir ve tablo sunucuda hesaplanır; JS açıkken maas/views/bordro-js.php aynı aramayı yapar.
 * Hazine teşviki: açık üç seçenek isyeri = imalat | diger (varsayılan) | yok (App\Tools\Maas\Tesvik; eski tesvik/puan bağlantıları eşlenir).
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Formulden;
use App\Tools\Maas\Tesvik;

return [
    'module' => 'nettenbrute',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static function (string $k, string $d = '') use ($req): string {
            $v = $req->query($k);
            return is_string($v) ? trim($v) : $d;
        };
        $p = Bordro::params();
        $isyeri = Tesvik::secim(['isyeri' => $req->query('isyeri'), 'tesvik' => $req->query('tesvik'), 'puan' => $req->query('puan')], $p);
        $in = [
            'net' => $q('net'),
            'isyeri' => $isyeri ?? Tesvik::VARSAYILAN,
        ];
        $sonuc = null;
        $hata = null;
        if ($in['net'] !== '') {
            try {
                $net = Num::parse($in['net']);
                if ($isyeri === null) {
                    throw new InvalidArgumentException(Tesvik::HATA);
                }
                $puan = Tesvik::puan($isyeri, $p);
                if ($net === null || is_nan($net)) {
                    throw new InvalidArgumentException('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 40.000,00).');
                }
                if ($puan < 0 || $puan > $p['sgkIsveren']) {
                    throw new InvalidArgumentException('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
                }
                // Yayındaki formül (app/tools/nettenbrute/formul.json) varsa hesap onunla; yoksa / bozuksa koddaki Bordro::nettenYil (yedek).
                $sonuc = Formulden::nettenbrute($net, $puan, $p) ?? Bordro::nettenYil(array_fill(0, 12, $net), $p, $puan);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:nettenbrute/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
