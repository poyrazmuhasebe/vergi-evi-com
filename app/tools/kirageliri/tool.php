<?php
declare(strict_types=1);

/**
 * Kira Geliri Vergisi Hesaplama (GMSİ). JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve sonuç
 * sunucuda hesaplanır; JS açıkken aynı formül ve aynı hata metinleri (views/index.php) anında çalışır.
 * Gelir yılı kendi alanıyla (`yil`) seçilir: Tax::periods() temel yıldan önceki yılları listelemediği için ortak dönem alanı
 * (donem_field) 2025'i gösteremez; değerler Calculator::params() ile yılın 31 Aralık tarihindeki dönemli parametrelerden okunur.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Kirageliri\Calculator;

return [
    'module' => 'kirageliri',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $yillar = Calculator::yillar();
        $yil = (int) $q('yil');
        if (!in_array($yil, $yillar, true)) {
            $yil = Calculator::varsayilanYil();
        }
        $in = ['yil' => $yil];
        foreach (Calculator::ALANLAR as $k) {
            $in[$k] = $q($k);
        }
        // Eski paylaşım bağlantıları (stopaj_durum=yok): tek işyeri alanı stopajsız kira alanına taşınır.
        $in = Calculator::eskiBaglanti($in, $q('stopaj_durum'));
        $in['gider'] = $q('gider') === 'gercek' ? 'gercek' : 'goturu';
        $in['ticari'] = $q('ticari') === '1' ? '1' : '';
        $paramlar = [];
        foreach ($yillar as $y) {
            $paramlar[(string) $y] = Calculator::params($y);
        }
        $p = $paramlar[(string) $yil];
        $sonuc = null;
        $hata = null;
        $hataAlan = [];
        if ($in['konut'] !== '' || $in['isyeri'] !== '' || $in['isyeri_stopajsiz'] !== '') {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $p);
        }
        if ($req->query('konut') !== null || $req->query('isyeri') !== null || $req->query('isyeri_stopajsiz') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kirageliri/index', $data + compact('in', 'yillar', 'paramlar', 'p', 'sonuc', 'hata', 'hataAlan'));
    },
];
