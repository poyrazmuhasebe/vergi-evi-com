<?php
declare(strict_types=1);

/**
 * Memur Maaş Zammı Hesaplama aracı. Form POST ile gönderilir (girdiler adres satırına yazılmaz); sonuç sunucuda
 * hesaplanır, JS açıkken aynı formül görünüm betiğinde anında çalışır. Toplu sözleşme oranları ve açıklanmış
 * 6 aylık enflasyon oranları Yıllık Parametreler'den (memurzam_*) okunur.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Memurzam\Calculator;

return [
    'module' => 'memurzam',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k, string $d = ''): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : $d;
        $tsz = Calculator::topluSozlesme();
        $donemler = Calculator::donemler($tsz);
        // Açıklanmış enflasyon parametreleri (boşsa kullanıcı girer): dönem => "12,34"
        $enfParam = [];
        foreach ($donemler as $d) {
            $enfParam[$d] = str_replace('.', ',', Tax::get('memurzam_enflasyon_' . Calculator::yariYil($d), ''));
        }
        // Varsayılan dönem: bugünden sonraki ilk zam dönemi.
        $varsayilan = end($donemler) ?: '';
        foreach ($donemler as $d) {
            if ($d > \App\Core\Saat::bugun()->format('Y-m')) {
                $varsayilan = $d;
                break;
            }
        }
        $gonderildi = $req->query('maas') !== null;
        $in = [
            'donem' => $q('donem_zam', $varsayilan),
            'tur' => $q('tur') === 'brut' ? 'brut' : 'net',
            'maas' => $q('maas'),
            'enf' => $q('enf'),
        ];
        if (!$gonderildi && $in['enf'] === '') {
            $in['enf'] = $enfParam[$in['donem']] ?? '';
        }
        $sonuc = null;
        $hata = null;
        if ($in['maas'] !== '' || $gonderildi) {
            try {
                if (!in_array($in['donem'], $donemler, true)) {
                    throw new InvalidArgumentException('Zam dönemi toplu sözleşme takviminde yok; listeden bir dönem seçin.');
                }
                $m = Num::parse($in['maas']);
                if ($m === null) {
                    throw new InvalidArgumentException('Mevcut maaşı girin (0\'dan büyük olmalı).');
                }
                if (is_nan($m)) {
                    throw new InvalidArgumentException('Maaşı yalnızca rakam ve ondalık için virgülle girin (ör. 60.000,00).');
                }
                $e = Num::parse($in['enf']);
                if ($e === null) {
                    throw new InvalidArgumentException('Önceki 6 aylık enflasyon oranını girin (TÜİK açıklamasındaki 6 aylık TÜFE değişimi, ör. 12,5).');
                }
                if (is_nan($e)) {
                    throw new InvalidArgumentException('Enflasyon oranını yalnızca rakam ve ondalık için virgülle girin (ör. 12,5).');
                }
                $sonuc = Calculator::hesapla($m, $in['donem'], $e, $tsz);
            } catch (InvalidArgumentException $ex) {
                $hata = $ex->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:memurzam/index', $data + compact('tsz', 'donemler', 'enfParam', 'in', 'sonuc', 'hata'));
    },
];
