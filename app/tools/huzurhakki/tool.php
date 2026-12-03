<?php
declare(strict_types=1);

/**
 * Huzur Hakkı hesaplama. JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır (Calculator → Maas\Bordro);
 * JS açıkken aynı formül window.Bordro (assets/js/tools/maas-bordro.js) ile anında çalışır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Huzurhakki\Calculator;
use App\Tools\Maas\Bordro;

return [
    'module' => 'huzurhakki',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $bp = Bordro::params();
        $gonderildi = $req->query('tutar') !== null;
        $buAy = (int) (new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul')))->format('n');
        $in = [
            'yon' => $q('yon') === 'net' ? 'net' : 'brut',
            'tutar' => $q('tutar'),
            'ay' => $gonderildi ? (int) $q('ay') : $buAy,
            'kum' => $q('kum'),
            // Onay kutuları: ilk açılışta işaretli; gönderilen formda yalnız işaretliyse gelir.
            'istisna' => $gonderildi ? $q('istisna') === '1' : true,
            'sgk' => $q('sgk') === 'var' ? 'var' : 'yok',
            'diger' => $q('diger'),
            'tesvik' => Calculator::tesvikSecimi($q('tesvik'), $gonderildi), // yok | diger (2 puan) | imalat (5 puan); 5510 md. 81/1-ı
        ];
        $sonuc = null;
        $hata = null;
        $alan = null;
        if ($gonderildi) {
            try {
                $sayi = [];
                foreach (['tutar', 'kum', 'diger'] as $k) {
                    $v = Num::parse($in[$k]);
                    if ($v !== null && is_nan($v)) {
                        $alan = $k;
                        throw new InvalidArgumentException('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
                    }
                    $sayi[$k] = $v ?? 0.0;
                }
                $sonuc = Calculator::hesapla($in['yon'], $sayi['tutar'], $in['ay'], $sayi['kum'], Calculator::tesvikliParametre($bp, $in['tesvik']), $in['sgk'] === 'var',
                    $in['istisna'], $in['sgk'] === 'var' ? $sayi['diger'] : 0.0, $in['tesvik'] !== 'yok');
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                if ($e instanceof App\Core\Formul\DogrulamaHatasi) {
                    $alan ??= $e->alan; // formül doğrulamasının alanı (mesaj metninden bağımsız)
                }
                $alan ??= match (true) {
                    str_contains($hata, 'huzur hakkı'), str_starts_with($hata, 'Huzur hakkı') => 'tutar',
                    str_starts_with($hata, 'Önceki kümülatif') => 'kum',
                    str_starts_with($hata, 'Aynı aydaki') => 'diger',
                    str_starts_with($hata, 'Ödeme ayını') => 'ay',
                    default => null,
                };
            }
        }
        if ($gonderildi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:huzurhakki/index', $data + compact('bp', 'in', 'sonuc', 'hata', 'alan'));
    },
];
