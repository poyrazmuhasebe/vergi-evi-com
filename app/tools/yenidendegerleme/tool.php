<?php
declare(strict_types=1);

/**
 * Yeniden Değerleme Hesaplama (VUK mük. 298/Ç). JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya
 * aktarır) ve sonuç sunucuda hesaplanır; JS açıkken aynı formül ve aynı hata metinleri (views/index.php) anında çalışır.
 * Oranlar tek JSON ayarında (yeniden_degerleme_oranlari, Site Ayarları → Yıllık Parametreler). Kıymet satırları
 * ad1..ad10, tur1.., brut1.., bir1.., aor1.., giris1.. adlarıyla gelir (dizi değil: paylaşım bağlantısı boş alanları atar).
 * Tabloda olmayan yıl ya da geçersiz dönem seçimi varsayılana sessizce dönmez; Calculator::secimHatasi hata verir.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Yenidendegerleme\Calculator;

return [
    'module' => 'yenidendegerleme',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $oranlar = Calculator::oranlar(Tax::get(Calculator::KEY, Calculator::VARSAYILAN));
        $yil = (int) $q('yil');
        if (!isset($oranlar[$yil])) {
            $yil = Calculator::varsayilanYil($oranlar);
        }
        $in = [
            'yil' => (string) $yil,
            'ddonem' => array_key_exists($q('ddonem'), Calculator::DONEMLER) ? $q('ddonem') : 'yil',
            'onceki' => in_array($q('onceki'), ['g1', 'g2', 'g3'], true) ? $q('onceki') : 'yok',
            'oran' => $q('oran'),
            'onceki_oran' => $q('onceki_oran'),
        ];
        $dolu = false;
        for ($i = 1; $i <= Calculator::SATIR_MAX; $i++) {
            foreach (['ad', 'tur', 'brut', 'bir', 'aor', 'giris'] as $k) {
                $in[$k . $i] = mb_substr($q($k . $i), 0, 80);
                if ($k !== 'ad' && $k !== 'tur' && $in[$k . $i] !== '') {
                    $dolu = true;
                }
            }
        }
        $sonuc = null;
        $hata = null;
        $hataAlan = [];
        $secim = Calculator::secimHatasi(['yil' => $q('yil'), 'ddonem' => $q('ddonem'), 'onceki' => $q('onceki')], $oranlar);
        if ($secim !== null) {
            ['hata' => $hata, 'hataAlan' => $hataAlan] = $secim;
            if ($dolu || $req->query('brut1') !== null) {
                $data['seo']->robots = 'noindex,follow';
            }
        } elseif ($dolu || $req->query('brut1') !== null) {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $oranlar);
            $data['seo']->robots = 'noindex,follow';
        }
        $secimHata = $secim !== null;
        View::display('tool:yenidendegerleme/index', $data + compact('in', 'oranlar', 'sonuc', 'hata', 'hataAlan', 'secimHata'));
    },
];
