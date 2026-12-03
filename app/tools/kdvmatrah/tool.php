<?php
declare(strict_types=1);

/**
 * İki / üç bilinmeyenli KDV matrahı ayrıştırma aracı (Z raporu, mali hafıza raporu).
 * JS kapalıyken GET ile sunucuda hesaplar; JS açıkken views/index.php içindeki aynı formül anında çalışır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Kdvmatrah\Calculator;

return [
    'module' => 'kdvmatrah',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k, string $d = '') => is_string($req->query($k)) ? trim((string) $req->query($k)) : $d;
        $in = [
            'mod' => $q('mod') === 'toplu' ? 'toplu' : 'tek',
            'sayi' => $q('sayi') === '3' ? 3 : 2,
            'giris' => $q('giris') === 'matrah' ? 'matrah' : 'toplam',
            'tutar' => $q('tutar'),
            'kdv' => $q('kdv'),
            'r1' => $q('r1', '10'),
            'r2' => $q('r2', '20'),
            'r3' => $q('r3', '1'),
            'bg' => in_array($q('bg'), ['0', '1', '2'], true) ? $q('bg') : '',
            'bt' => in_array($q('bt'), ['matrah', 'kdv', 'toplam'], true) ? $q('bt') : 'matrah',
            'bd' => $q('bd'),
            'satirlar' => mb_substr($q('satirlar'), 0, 20000),
        ];
        $sonuc = null;
        $toplu = null;
        $hata = null;
        $submitted = $req->query('tutar') !== null || $req->query('satirlar') !== null;
        if ($submitted) {
            $data['seo']->robots = 'noindex,follow';
            try {
                $rates = array_map(static fn ($k) => Num::parse($in[$k]), ['r1', 'r2', 'r3']);
                $rates = array_slice($rates, 0, $in['sayi']);
                foreach ($rates as $r) {
                    if (!Num::valid($r, 0, 100)) {
                        throw new InvalidArgumentException('KDV oranlarını 0 ile 100 arasında bir sayı olarak girin (ör. 10 veya 1,5).');
                    }
                }
                if ($in['mod'] === 'toplu' && $in['sayi'] === 2) {
                    $toplu = ['rows' => [], 'top' => ['M' => 0.0, 'K' => 0.0, 'm1' => 0.0, 'k1' => 0.0, 'm2' => 0.0, 'k2' => 0.0]];
                    foreach (Calculator::parseLines($in['satirlar']) as $i => [$a, $k, $raw]) {
                        $row = ['no' => $i + 1, 'ham' => $raw];
                        try {
                            if (!Num::valid($a) || !Num::valid($k)) {
                                throw new InvalidArgumentException('Satırda iki geçerli sayı yok.');
                            }
                            $t = Calculator::totals($in['giris'], $a, $k);
                            $s = Calculator::split2($t['M'], $t['K'], $rates[0], $rates[1]);
                            $row += ['M' => $t['M'], 'K' => $t['K'], 's' => $s];
                            foreach (['M' => $t['M'], 'K' => $t['K'], 'm1' => $s['rows'][0]['matrah'], 'k1' => $s['rows'][0]['kdv'], 'm2' => $s['rows'][1]['matrah'], 'k2' => $s['rows'][1]['kdv']] as $kk => $v) {
                                $toplu['top'][$kk] += $v;
                            }
                        } catch (InvalidArgumentException $e) {
                            $row['hata'] = $e->getMessage();
                        }
                        $toplu['rows'][] = $row;
                    }
                    if (!$toplu['rows']) {
                        throw new InvalidArgumentException('Toplu hesap için en az bir satır girin (her satırda tutar ve KDV).');
                    }
                } else {
                    $a = Num::parse($in['tutar']);
                    $k = Num::parse($in['kdv']);
                    if (!Num::valid($a) || !Num::valid($k)) {
                        throw new InvalidArgumentException('Tutarı ve KDV\'yi yalnızca rakam ve ondalık için virgülle girin (ör. 20.000,00).');
                    }
                    $t = Calculator::totals($in['giris'], $a, $k);
                    if ($in['sayi'] === 2) {
                        $sonuc = Calculator::split2($t['M'], $t['K'], $rates[0], $rates[1]);
                    } elseif ($in['bg'] !== '') {
                        $bd = Num::parse($in['bd']);
                        if (!Num::valid($bd)) {
                            throw new InvalidArgumentException('Bilinen değeri girin.');
                        }
                        $sonuc = Calculator::split3Known($t['M'], $t['K'], $rates, (int) $in['bg'], $in['bt'], $bd);
                    } else {
                        $sonuc = Calculator::ranges3($t['M'], $t['K'], $rates) + ['aralik' => true];
                    }
                }
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        View::display('tool:kdvmatrah/index', $data + compact('in', 'sonuc', 'toplu', 'hata'));
    },
];
