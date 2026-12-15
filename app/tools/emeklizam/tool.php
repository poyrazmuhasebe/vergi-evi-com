<?php
declare(strict_types=1);

/**
 * Emekli Zammı Hesaplama aracı. Form POST ile gönderilir (girdiler adres satırına yazılmaz); sonuç sunucuda
 * hesaplanır, JS açıkken aynı formül görünüm betiğinde anında çalışır. En düşük aylık ve açıklanmış 6 aylık TÜFE
 * oranları Yıllık Parametreler'den (emeklizam_*), memur emeklisi için toplu sözleşme oranları memurzam_toplu_sozlesme'den okunur.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Emeklizam\Calculator;
use App\Tools\Memurzam\Calculator as Memur;

return [
    'module' => 'emeklizam',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k, string $d = ''): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : $d;
        $tsz = Memur::topluSozlesme();
        $donemler = Memur::donemler($tsz);
        $tufeParam = [];
        foreach ($donemler as $d) {
            $tufeParam[$d] = str_replace('.', ',', Tax::get('emeklizam_tufe_' . Memur::yariYil($d), ''));
        }
        $enDusuk = (float) str_replace(',', '.', Tax::get('emeklizam_en_dusuk_aylik', '23552'));
        $enDusukDonem = Tax::get('emeklizam_en_dusuk_donem', 'Temmuz 2026');
        $varsayilan = end($donemler) ?: '';
        foreach ($donemler as $d) {
            if ($d > \App\Core\Saat::bugun()->format('Y-m')) {
                $varsayilan = $d;
                break;
            }
        }
        $gonderildi = $req->query('aylik') !== null;
        $in = [
            'statu' => $q('statu', 'ssk'),
            'donem' => $q('donem_zam', $varsayilan),
            'aylik' => $q('aylik'),
            'tufe' => $q('tufe'),
        ];
        if (!$gonderildi && $in['tufe'] === '') {
            $in['tufe'] = $tufeParam[$in['donem']] ?? '';
        }
        $sonuc = null;
        $hata = null;
        if ($in['aylik'] !== '' || $gonderildi) {
            try {
                if (!isset(Calculator::STATULER[$in['statu']])) {
                    throw new InvalidArgumentException('Emeklilik statüsünü seçin: SSK, Bağ-Kur ya da memur emeklisi.');
                }
                if (!in_array($in['donem'], $donemler, true)) {
                    throw new InvalidArgumentException('Zam dönemini listeden seçin.');
                }
                $a = Num::parse($in['aylik']);
                if ($a === null) {
                    throw new InvalidArgumentException('Mevcut aylığı girin (0\'dan büyük olmalı).');
                }
                if (is_nan($a)) {
                    throw new InvalidArgumentException('Aylığı yalnızca rakam ve ondalık için virgülle girin (ör. 20.000,00).');
                }
                $t = Num::parse($in['tufe']);
                if ($t === null) {
                    throw new InvalidArgumentException('6 aylık TÜFE oranını girin (TÜİK açıklamasındaki 6 aylık değişim, ör. 12,5).');
                }
                if (is_nan($t)) {
                    throw new InvalidArgumentException('TÜFE oranını yalnızca rakam ve ondalık için virgülle girin (ör. 12,5).');
                }
                $sonuc = Calculator::hesapla($a, $in['statu'], $in['donem'], $t, $tsz, $enDusuk);
            } catch (InvalidArgumentException $ex) {
                $hata = $ex->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:emeklizam/index', $data + compact('tsz', 'donemler', 'tufeParam', 'enDusuk', 'enDusukDonem', 'in', 'sonuc', 'hata'));
    },
];
