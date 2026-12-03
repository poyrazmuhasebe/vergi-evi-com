<?php
declare(strict_types=1);

/**
 * KDV Tevkifat Kodu Bulma aracı. Kod ve oranlar KDV Tevkifatı Hesaplama aracından (App\Tools\Kdvtevkifat\Calculator::kodlar)
 * okunur. JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve arama sunucuda (Rehber::ara →
 * App\Core\TextMatch) yapılır; JS açıkken aynı arama assets/js/tools/tevkifatkodu.js içinde (window.TextMatch) yazarken çalışır.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Tevkifatkodu\Rehber;

return [
    'module' => 'tevkifatkodu',
    'render' => static function (Request $req, array $tool, array $data): void {
        // ?q= (form) ya da site aramasının derin bağlantısı ?ara= (kişisel veri biçimi doldurulmaz)
        $q = \App\Core\TextMatch::adresSorgusu($req->query('q'), $req->query('ara'), Rehber::AZAMI_SORGU);
        // Geçersiz tür sessizce "Tümü"ye çevrilmez; uyarı gösterilir (liste yine tümüyle aranır).
        $turHam = $req->query('tur');
        $hata = null;
        if ($turHam === null || $turHam === '') {
            $tur = 'tumu';
        } elseif (is_string($turHam) && isset(Rehber::TURLER[$turHam])) {
            $tur = $turHam;
        } else {
            $tur = 'tumu';
            $hata = Rehber::TUR_HATA;
        }
        $liste = Rehber::liste();
        $sonuc = Rehber::ara($liste, $q, $tur);
        $oneri = $sonuc === [] ? Rehber::oneri($liste, $q, $tur) : null;
        if ($req->query('q') !== null || $req->query('ara') !== null || $req->query('tur') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        $altSinir = (float) str_replace(',', '.', Tax::get('kdvtevkifat_alt_sinir', '12000'));
        View::display('tool:tevkifatkodu/index', $data + compact('q', 'tur', 'liste', 'sonuc', 'oneri', 'altSinir', 'hata'));
    },
];
