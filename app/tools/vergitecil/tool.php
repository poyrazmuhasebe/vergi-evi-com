<?php
declare(strict_types=1);

/**
 * Vergi borcu tecil faizi ve taksit planı aracı (6183 md. 48).
 * Tecil faizi oranı "vergi_tecil_faizi" parametresinden (6183 md. 48; Tahsilat Genel Tebliği ile belirlenen vergi dairesi
 * oranı). Oran değişiklikleri dönemli değer olarak girilir (Parametre dönemleri; ör. 2026-11-27 → 29) ve hesapta gün gün
 * uygulanır (Tax::timeline → Plan). SGK alacaklarının oranı ayrıdır ("sgk_tecil_faizi", SGK tecil aracı). Azami taksit "vergitecil_azami_taksit", teminatsız tecil sınırı "vergitecil_teminatsiz_sinir" ve aşan kısım için
 * teminat oranı "vergitecil_teminat_orani" parametrelerinden okunur.
 * Tüm değerler dönemli parametre olarak Tax::get ile okunur. JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya
 * aktarır) ve plan sunucuda hesaplanır (Plan::sorgu).
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Vergitecil\Plan;

return [
    'module' => 'vergitecil',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tz = new DateTimeZone('Europe/Istanbul');
        $f = static fn (string $k, string $d): float => (float) str_replace(',', '.', Tax::get($k, $d));
        $oranlar = Plan::oranlar(Tax::timeline('vergi_tecil_faizi', '29'));
        $p = [
            'oran' => $f('vergi_tecil_faizi', '29'),
            'oranlar' => $oranlar,
            'azami' => max(1, (int) Tax::get('vergitecil_azami_taksit', '72')),
            'sinir' => $f('vergitecil_teminatsiz_sinir', '10000000'),
            'teminatOrani' => $f('vergitecil_teminat_orani', '50'),
        ];
        $q = [];
        foreach (['borc', 'taksit', 'oran', 'basvuru', 'ilk', 'vade', 'dahil', 'karar'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'plan' => $plan, 'hata' => $hata] = Plan::sorgu($q, new DateTimeImmutable('today', $tz), $p);
        if ($in['borc'] !== '') {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:vergitecil/index', $data + compact('p', 'in', 'plan', 'hata'));
    },
];
