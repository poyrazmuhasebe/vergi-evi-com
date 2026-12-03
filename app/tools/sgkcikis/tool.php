<?php
declare(strict_types=1);

/**
 * SGK İşten Çıkış Kodları aracı. Liste kısa (48 kod) olduğundan tamamı sunucuda basılır, süzgece uymayanlar gizlenir.
 * JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve süzme sunucuda (Kodlar::ara → TextMatch) yapılır; JS açıkken aynı
 * kural assets/js/tools/sgkcikis.js içinde yazarken uygulanır.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Sgkcikis\Kodlar;

return [
    'module' => 'sgkcikis',
    'render' => static function (Request $req, array $tool, array $data): void {
        // ?q= (form) ya da site aramasının derin bağlantısı ?ara= (kişisel veri biçimi doldurulmaz)
        $q = \App\Core\TextMatch::adresSorgusu($req->query('q'), $req->query('ara'), Kodlar::AZAMI_SORGU);
        $hata = [];
        $hakHam = $req->query('hak');
        $hak = 'tumu';
        if (is_string($hakHam) && isset(Kodlar::HAK_SECENEK[$hakHam])) {
            $hak = $hakHam;
        } elseif ($hakHam !== null && $hakHam !== '') {
            $hata[] = Kodlar::HAK_HATA;
        }
        $etkiHam = $req->query('etki');
        $etki = Kodlar::EVET;
        if (is_string($etkiHam) && isset(Kodlar::ETKI_SECENEK[$etkiHam])) {
            $etki = $etkiHam;
        } elseif ($etkiHam !== null && $etkiHam !== '') {
            $hata[] = Kodlar::ETKI_HATA;
        }
        $liste = Kodlar::liste();
        $sonuc = Kodlar::ara($liste, $q, $hak, $etki);
        $oneri = $sonuc === [] ? Kodlar::oneri($liste, $q, $hak, $etki) : null;
        if ($req->query('q') !== null || $req->query('ara') !== null || $hakHam !== null || $etkiHam !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:sgkcikis/index', $data + compact('q', 'hak', 'etki', 'liste', 'sonuc', 'oneri', 'hata'));
    },
];
