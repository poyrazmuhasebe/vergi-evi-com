<?php
declare(strict_types=1);

/**
 * Kurumlar Vergisi Hesaplama. JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve sonuç sunucuda
 * hesaplanır; JS açıkken aynı formül ve aynı hata metinleri (views/index.php) anında çalışır.
 * Kurum türü: genel | finans | yid. Geçmiş yıl zararının asgari matrahtan düşülmesi `zarar_asgari` (varsayılan 1) ile seçilir.
 * Hesap dönemi kendi alanıyla (`yil`, Calculator::yillar(): 2025–2027; 2027+ üretim kazancı 12,5 puan, %30 oranlı kurumda Calculator::HATA_URETIM) seçilir; oranlar yılın 31 Aralık tarihindeki dönemli parametrelerden okunur.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Kurumlarvergisi\Calculator;

return [
    'module' => 'kurumlarvergisi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $yillar = Calculator::yillar();
        $yil = (int) $q('yil');
        if (!in_array($yil, $yillar, true)) {
            $yil = Calculator::varsayilanYil();
        }
        $in = ['yil' => $yil];
        foreach (['ticari', 'kkeg', 'zarar_istisna', 'gecmis_zarar', 'diger_indirim', 'ihracat', 'uretim', 'asgari_dus', 'gecici', 'stopaj'] as $k) {
            $in[$k] = $q($k);
        }
        $in['sonuc_turu'] = $q('sonuc_turu') === 'zarar' ? 'zarar' : 'kar';
        $in['kurum'] = in_array($q('kurum'), ['finans', 'yid'], true) ? $q('kurum') : 'genel';
        $in['halka_arz'] = $q('halka_arz') === '1' ? '1' : '';
        $in['asgari_muaf'] = $q('asgari_muaf') === '1' ? '1' : '';
        // Varsayılan işaretli: gizli alan "0" + onay kutusu "1" (son değer geçerli); alan hiç yoksa (ilk açılış, eski bağlantı) "1".
        $in['zarar_asgari'] = $q('zarar_asgari') === '0' ? '0' : '1';
        $paramlar = [];
        foreach ($yillar as $y) {
            $paramlar[(string) $y] = Calculator::params($y);
        }
        $p = $paramlar[(string) $yil];
        $sonuc = null;
        $hata = null;
        $hataAlan = [];
        if ($in['ticari'] !== '') {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $p);
        }
        if ($req->query('ticari') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kurumlarvergisi/index', $data + compact('in', 'yillar', 'paramlar', 'p', 'sonuc', 'hata', 'hataAlan'));
    },
];
