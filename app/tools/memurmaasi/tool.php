<?php
declare(strict_types=1);

/**
 * Memur maaşı hesaplama aracı (657 s.K. kadrolu memur; kullanıcı girdili — unvan cetveli yok). Kişisel veri yok (gömülebilir).
 * Yıl = hesap tarihinin yılı (?donem= seçilmişse o dönem, yoksa bugün; Calculator::hesapYili), ay formdan (katsayılar
 * memur_katsayi_tarihcesi'nden; o ayın katsayısı yoksa "henüz yayımlanmadı" hatası).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken yayındaki formül anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Memurmaasi\Calculator;

return [
    'module' => 'memurmaasi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::alanlar() as $k) {
            $q[$k] = $req->query($k);
        }
        $bugunAy = (int) \App\Core\Saat::bugun()->format('n');
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $bugunAy);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:memurmaasi/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
