<?php
declare(strict_types=1);

/**
 * Döviz Değerleme (Dönem Sonu) — VUK md. 280. Kullanıcı her satıra değerleme kurunu girer; isterse "TCMB kurlarını doldur" kipiyle
 * (tcmb=1) değerleme günü geçerli TCMB kurları sunucuda alınıp boş/dolu kur alanlarına yazılır (Calculator::tcmbDoldur,
 * App\Tools\Dovizcevirici\TcmbKur). JS açıkken kurlar /araclar/{slug}/kur adresinden (JSON) alınır; tarayıcı TCMB'ye gitmez.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/dovizdegerleme.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\Router;
use App\Core\View;
use App\Tools\Dovizcevirici\TcmbKur;
use App\Tools\Dovizdegerleme\Calculator;

return [
    'module' => 'dovizdegerleme',
    'routes' => static function (Router $r, array $tool): void {
        $r->get('/kur', static fn (Request $q) => TcmbKur::jsonYanit($q));
    },
    'render' => static function (Request $req, array $tool, array $data): void {
        $bugun = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        // Dönem sonu işlemleri izleyen yılın ilk aylarında yapılır: Ocak–Mart'ta önceki yıl sonu önerilir.
        $yil = (int) $bugun->format('Y') - ((int) $bugun->format('n') <= 3 ? 1 : 0);
        $q = [];
        foreach (['degerleme', 'kayit_turu', 'tur', 'doviz', 'tutar', 'kayit', 'kur'] as $k) {
            $q[$k] = $req->query($k);
        }
        $tcmb = ['not' => null, 'hata' => null];
        if ($req->query('tcmb') === '1') {
            $d = Calculator::tcmbDoldur($q, $yil . '-12-31');
            $q = $d['q'];
            $tcmb = ['not' => $d['not'], 'hata' => $d['hata']];
        }
        $r = Calculator::sorgu($q, $yil . '-12-31');
        if ($q['tutar'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:dovizdegerleme/index', $data + $r + ['tcmb' => $tcmb]);
    },
];
