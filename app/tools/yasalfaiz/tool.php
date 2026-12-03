<?php
declare(strict_types=1);

/**
 * Yasal faiz ve ticari temerrüt faizi hesaplama aracı (3095 s.K. md. 1–3, TTK md. 1530).
 * Oran tabloları Site Ayarları → Yıllık Parametreler'deki JSON değerlerinden okunur:
 *   yasal_faiz_tarihcesi, tcmb_reeskont_avans_tarihcesi, ttk1530_tablosu (bozuksa Calculator varsayılanları).
 * Ticari temerrüt faizinin altı aylık tablosu avans tarihçesinden kanun kuralıyla türetilir (ayrı parametre yok).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\Tcmb;
use App\Core\View;
use App\Tools\Yasalfaiz\Calculator;

return [
    'module' => 'yasalfaiz',
    'render' => static function (Request $req, array $tool, array $data): void {
        $today = (new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        $p = [
            'yasal' => Calculator::yasalTarihce(Tax::get('yasal_faiz_tarihcesi', Calculator::DEFAULT_YASAL)),
            'avans' => Tcmb::oranlar(),
            'ttk' => Calculator::ttkTablosu(Tax::get('ttk1530_tablosu', Calculator::DEFAULT_TTK)),
        ];
        $q = [];
        foreach (['anapara', 'tur', 'yontem', 'oran', 'baslangic', 'bitis', 'gun', 'yil'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::sorgu($q, $today, $p);
        if ($q['anapara'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        $y0 = (int) substr($p['avans'][0][0], 0, 4) + 1;
        $ticariTablo = Calculator::ticariTablo($p['avans'], $y0, max($y0, (int) substr($today, 0, 4)), $today);
        View::display('tool:yasalfaiz/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan', 'today', 'ticariTablo'));
    },
];
