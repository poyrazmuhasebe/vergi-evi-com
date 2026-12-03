<?php
declare(strict_types=1);

/**
 * Bağ-Kur Primi Hesaplama aracı. Form POST ile gönderilir (girdiler adres satırına yazılmaz), sonuç sunucuda
 * hesaplanır; JS açıkken aynı formül görünüm betiğinde anında çalışır. Girdi yoksa taban kazançla örnek sonuç basılır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Bagkurprimi\Calculator;

return [
    'module' => 'bagkurprimi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k, string $d = ''): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : $d;
        $p = Calculator::params();
        $gonderildi = $req->query('secim') !== null || $req->query('kazanc') !== null;
        $in = [
            'statu' => $q('statu', 'zorunlu'),
            'secim' => $q('secim', 'taban'),
            'kazanc' => $q('kazanc'),
            'ay' => $q('ay', '12'),
            // Form gönderilmediyse varsayılan işaretli; gönderildiyse kutunun durumu geçerli.
            'indirim' => $gonderildi ? $q('indirim') === '1' : true,
        ];
        $sonuc = null;
        $hata = null;
        try {
            if (!in_array($in['statu'], ['zorunlu', 'istege'], true)) {
                throw new InvalidArgumentException('Sigortalılık türünü seçin: zorunlu Bağ-Kur (4/b) ya da isteğe bağlı sigorta.');
            }
            if (!in_array($in['secim'], ['taban', 'tavan', 'tutar'], true)) {
                throw new InvalidArgumentException('Kazanç seçimini taban, tavan ya da tutar gir olarak yapın.');
            }
            if (!preg_match('/^\d{1,2}$/', $in['ay'])) {
                throw new InvalidArgumentException('Ay sayısı 1 ile 12 arasında olmalıdır.');
            }
            if ($in['secim'] === 'tutar') {
                $k = Num::parse($in['kazanc']);
                if ($k === null) {
                    throw new InvalidArgumentException('Prime esas kazancı girin (0\'dan büyük olmalı).');
                }
                if (is_nan($k)) {
                    throw new InvalidArgumentException('Kazancı yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
                }
            } else {
                $k = $in['secim'] === 'tavan' ? $p['tavan'] : $p['taban'];
            }
            $sonuc = Calculator::hesapla($k, (int) $in['ay'], $in['statu'], $in['indirim'], $p);
        } catch (InvalidArgumentException $e) {
            $hata = $e->getMessage();
        }
        if ($gonderildi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:bagkurprimi/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
