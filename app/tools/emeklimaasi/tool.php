<?php
declare(strict_types=1);

/**
 * Tahmini emekli maaşı hesaplama aracı (2008 sonrası basitleştirilmiş formül; 4/a ve 4/b kipi).
 * Bağlama oranı, üst sınır ve en düşük aylık Site Ayarları → Yıllık Parametreler'den (emeklimaasi_*) gelir.
 * JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır.
 */

use App\Core\Request;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Emeklimaasi\Calculator;

return [
    'module' => 'emeklimaasi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $fl = static fn (string $k, string $def): float => (float) str_replace(',', '.', Settings::get($k, $def));
        $p = [
            'oran' => $fl('emeklimaasi_abo_360', '2'),
            'ust' => $fl('emeklimaasi_abo_ust', '90'),
            'taban' => $fl('emeklimaasi_en_dusuk_aylik', '23552'),
            'taban_donem' => Tax::get('emeklimaasi_en_dusuk_donem', 'Temmuz 2026'),
            'gun4b' => Calculator::gunSarti4b(),
        ];
        $in = [
            'gun' => $req->str('gun'),
            'kazanc' => $req->str('kazanc'),
            'oran' => $req->str('oran', str_replace('.', ',', (string) $p['oran'])),
            'taban' => $req->str('taban', str_replace('.', ',', (string) $p['taban'])),
            'statu' => $req->str('statu', '4a'),
        ];
        $sonuc = null;
        $hata = null;
        $hataAlan = null; // hatalı alanın adı ya da adları (görünümde aria-invalid için)
        if ($in['gun'] !== '' || $in['kazanc'] !== '') {
            try {
                $g = Calculator::girdi($in['gun'], $in['kazanc'], $in['oran'], $in['taban']);
                $statu = Calculator::statu($in['statu']);
                $sonuc = Calculator::hesapla($g['gun'], $g['kazanc'], $g['oran'], $p['ust'], $g['taban'], $statu);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            // Hatalı alan (görünümde aria-invalid; Calculator mesajına göre). Biçim hatası birden çok alanı ilgilendirir: sayı olmayan her alan (betikle aynı).
            $bozuk = static function (string $s): bool { $n = App\Core\Num::parse($s); return $n === null || is_nan($n); };
            $hataAlan = match (true) {
                $hata === null => null,
                str_starts_with($hata, 'Prim gün') => 'gun',
                str_starts_with($hata, 'Ortalama aylık kazancı') => 'kazanc',
                str_starts_with($hata, 'En düşük') => 'taban',
                str_starts_with($hata, 'Her 360 gün') => 'oran',
                str_starts_with($hata, 'Sigortalılık statüsünü') => 'statu',
                str_starts_with($hata, 'Tutar ve oranları') => array_keys(array_filter(['kazanc' => $bozuk($in['kazanc']), 'oran' => $bozuk($in['oran']), 'taban' => $bozuk($in['taban'])])),
                default => null,
            };
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:emeklimaasi/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
