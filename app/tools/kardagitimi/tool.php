<?php
declare(strict_types=1);

/**
 * Kâr Dağıtımı ve Temettü Stopajı Hesaplama. Tek form, iki bölüm: A) şirket tarafı (dağıtılabilir kâr, yedek akçeler, ortak
 * bazında stopaj), B) gerçek kişi ortağın beyanı (GVK 22/3 yarım istisna, 86/1-c sınırı, irat gider yöntemi `b_irat_gider`, mahsup). JS kapalıyken form POST ile
 * gönderilir (çekirdek gövdeyi sorguya aktarır) ve iki bölüm sunucuda ayrı ayrı hesaplanır; JS açıkken aynı formül ve aynı hata
 * metinleri (views/index.php) anında çalışır. B bölümünün gelir yılı kendi alanıyla (`yil`) seçilir (kirageliri aracıyla aynı).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Kardagitimi\Calculator;

return [
    'module' => 'kardagitimi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $yillar = Calculator::yillar();
        $yil = (int) $q('yil');
        if (!in_array($yil, $yillar, true)) {
            $yil = Calculator::varsayilanYil();
        }
        $in = ['yil' => $yil, 'tarih' => $q('tarih')];
        foreach (array_merge(Calculator::ALANLAR_A, Calculator::ALANLAR_B) as $k) {
            $in[$k] = $q($k);
        }
        $in['kv_yontem'] = $q('kv_yontem') === 'girilen' ? 'girilen' : 'tahmini';
        $in['dagitim'] = $q('dagitim') === 'tutar' ? 'tutar' : 'tamami';
        $in['b_irat_gider'] = in_array($q('b_irat_gider'), Calculator::IRAT_GIDER, true) ? $q('b_irat_gider') : 'goturu';
        for ($i = 1; $i <= Calculator::ORTAK_SAYISI; $i++) {
            $in['pay' . $i] = $q('pay' . $i);
            $in['tur' . $i] = in_array($q('tur' . $i), Calculator::TURLER, true) ? $q('tur' . $i) : 'gercek';
        }
        $pA = Calculator::paramsA();
        $paramlar = [];
        foreach ($yillar as $y) {
            $paramlar[(string) $y] = Calculator::paramsB($y);
        }
        $pB = $paramlar[(string) $yil];
        $a = ['sonuc' => null, 'hata' => null, 'hataAlan' => []];
        $b = $a;
        if ($in['ticari'] !== '') {
            $a = Calculator::formA($in, $pA);
        }
        if ($in['b_brut'] !== '') {
            $b = Calculator::formB($in, $pB);
        }
        if ($req->query('ticari') !== null || $req->query('b_brut') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kardagitimi/index', $data + compact('in', 'yillar', 'paramlar', 'pA', 'pB', 'a', 'b'));
    },
];
