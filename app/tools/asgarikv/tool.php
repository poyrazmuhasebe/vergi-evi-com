<?php
declare(strict_types=1);

/**
 * Asgari Kurumlar Vergisi kontrolü (KVK 32/C). Oranlar kurumlar vergisi aracının dönemli parametrelerinden
 * (App\Tools\Kurumlarvergisi\Calculator::params) okunur; burada tekrar tanımlanmaz.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/asgarikv.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Asgarikv\Calculator;

return [
    'module' => 'asgarikv',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? mb_substr(trim((string) $req->query($k)), 0, 40) : '';
        $yillar = Calculator::yillar();
        $yil = (int) $q('yil');
        if (!in_array($yil, $yillar, true)) {
            $yil = Calculator::varsayilanYil();
        }
        $in = ['yil' => $yil];
        foreach (['ticari', 'kkeg', 'istisna_asgari', 'gecmis_zarar', 'istisna_diger', 'ihracat', 'uretim'] as $k) {
            $in[$k] = $q($k);
        }
        $in['sonuc_turu'] = $q('sonuc_turu') === 'zarar' ? 'zarar' : 'kar';
        $in['kurum'] = in_array($q('kurum'), ['finans', 'yid'], true) ? $q('kurum') : 'genel';
        $in['kapsam'] = $q('kapsam') === 'gecici' ? 'gecici' : 'yillik';
        $donem = (int) $q('gecici_donem');
        $in['gecici_donem'] = isset(Calculator::DONEMLER[$donem]) ? $donem : 1;
        // Varsayılan işaretli: gizli alan "0" + onay kutusu "1" (son değer geçerli); alan hiç yoksa "1".
        $in['zarar_asgari'] = $q('zarar_asgari') === '0' ? '0' : '1';
        $paramlar = [];
        foreach ($yillar as $y) {
            $paramlar[(string) $y] = Calculator::params($y);
        }
        $p = $paramlar[(string) $yil];
        $sonuc = null;
        $hata = null;
        $hataAlan = [];
        $dolu = array_filter(['ticari', 'kkeg', 'istisna_asgari', 'gecmis_zarar', 'istisna_diger', 'ihracat', 'uretim'], static fn (string $k): bool => $in[$k] !== '');
        if ($dolu) {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $p);
        }
        if ($req->query('ticari') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:asgarikv/index', $data + compact('in', 'yillar', 'paramlar', 'p', 'sonuc', 'hata', 'hataAlan'));
    },
];
