<?php
declare(strict_types=1);

/**
 * Binek Oto Gider Kısıtlaması Hesaplama. JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve sonuç
 * sunucuda hesaplanır (Calculator::form); JS açıkken views/index.php içindeki aynı formül ve aynı hata metinleri anında çalışır.
 * Yıllara göre sınırlar tek parametrede: binekoto_sinirlar (JSON); cari gider oranı: binekoto_gider_orani.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Binekoto\Calculator;

return [
    'module' => 'binekoto',
    'render' => static function (Request $req, array $tool, array $data): void {
        $table = Calculator::table();
        $oran = Calculator::giderOrani();
        $bugun = \App\Core\Saat::bugun();
        $yillar = array_keys($table);
        $buYil = (int) $bugun->format('Y');
        $varsayilanYil = in_array($buYil, $yillar, true) ? $buYil : max($yillar);
        // İçinde bulunulan yılın sınırları tabloda yoksa (ör. Ocak'ta tebliğ yayımlanmadan önce) önceki yılın sınırlarına sessizce düşülmez
        $eksikYil = $buYil > max($yillar) ? $buYil : null;
        // Alan hiç gönderilmemişse varsayılan; gönderilmiş ama boşsa boş kalır (doğrulama hatası verir).
        $q = static fn (string $k, string $d = ''): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : $d;
        $in = [
            'yil' => $q('yil', (string) $varsayilanYil),
            'muaf' => $q('muaf') === '1' ? '1' : '',
            'kiraya' => $q('kiraya') === '1' ? '1' : '',
            'kira_tur' => $q('kira_tur') === 'gunluk' ? 'gunluk' : 'aylik',
            'ay_sayisi' => $q('ay_sayisi', '12'),
            'gun' => $q('gun'),
            'kira_ay' => $q('kira_ay', $bugun->format('n')),
            'kdv_orani' => $q('kdv_orani', '20'),
            'kdv_istisna' => $q('kdv_istisna') === '1' ? '1' : '',
            'edinim' => Calculator::isoTarih($q('edinim')),
            'vergi' => $q('vergi') === 'gider' ? 'gider' : 'maliyet',
            'ikinci_el' => $q('ikinci_el') === '1' ? '1' : '',
            'omur' => $q('omur', '5'),
            'yontem' => $q('yontem') === 'azalan' ? 'azalan' : 'normal',
        ];
        $dolu = false;
        foreach (Calculator::PARA as $k) {
            $in[$k] = $q($k);
            $dolu = $dolu || $in[$k] !== '';
        }
        $sonuc = null;
        $hata = null;
        $hataAlan = [];
        if ($dolu) {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $table, $oran);
            $data['seo']->robots = 'noindex,follow';
        }
        if (!in_array(Calculator::tamSayi($in['yil']), Calculator::yillar($table), true)) {
            $in['yil'] = (string) $varsayilanYil;
        }
        View::display('tool:binekoto/index', $data + compact('in', 'table', 'oran', 'sonuc', 'hata', 'hataAlan', 'eksikYil'));
    },
];
