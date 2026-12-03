<?php
declare(strict_types=1);

/**
 * Vergi / SGK borcu yapılandırma senaryo aracı (beta). Yürürlükteki kanun bilgisi ve hazır senaryo katsayıları
 * dönemli parametrelerden Tax::get ile okunur: "yapilandirma_yururlukte", "yapilandirma_kanun", "yapilandirma_kontrol_tarihi",
 * "yapilandirma_senaryolar" (JSON; 7440 ve 7326 sayılı Kanunlar md. 9 katsayıları).
 * Hazır senaryo seçiliyken peşin indirim, indirim tabanı ve taksit/katsayı değerleri senaryodan gelir (JS ile aynı kural);
 * "Kendi değerlerim" seçilince formdaki değerler kullanılır.
 * JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve sonuç sunucuda hesaplanır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Yapilandirma\Calculator;

return [
    'module' => 'yapilandirma',
    'render' => static function (Request $req, array $tool, array $data): void {
        $senaryolar = Calculator::senaryolar(Tax::get('yapilandirma_senaryolar', Calculator::SENARYOLAR));
        $p = [
            'yururlukte' => Tax::get('yapilandirma_yururlukte', '0') === '1',
            'kanun' => Tax::get('yapilandirma_kanun', ''),
            'kontrol' => Tax::get('yapilandirma_kontrol_tarihi', '2026-11-23'),
            'senaryolar' => $senaryolar,
        ];
        $str = static fn (mixed $v): string => is_string($v) ? trim($v) : '';
        $sent = $req->query('asil') !== null;
        $ilkSenaryo = (string) array_key_first($senaryolar);
        $sen = $str($req->query('senaryo', ''));
        $senGecersiz = $sen !== '' && $sen !== 'ozel' && !isset($senaryolar[$sen]);
        $sen = $sen === 'ozel' || isset($senaryolar[$sen]) ? $sen : $ilkSenaryo;
        $in = [
            'senaryo' => $sen,
            'asil' => $str($req->query('asil', '')),
            'fer' => $str($req->query('fer', '')),
            'guncelleme' => $str($req->query('guncelleme', '')),
            'pesin' => $str($req->query('pesin', '')),
            'baz' => $str($req->query('baz', '')) === 'toplam' ? 'toplam' : 'guncelleme',
        ];
        for ($i = 1; $i <= Calculator::SATIR; $i++) {
            $in["t{$i}"] = $str($req->query("t{$i}", ''));
            $in["k{$i}"] = $str($req->query("k{$i}", ''));
        }
        $iki = 0.0;
        if ($sen !== 'ozel') {
            // Hazır senaryo: değerler parametreden; form da bu değerlerle yeniden basılır.
            $s = $senaryolar[$sen];
            $in['pesin'] = str_replace('.', ',', (string) $s['pesin']);
            $in['baz'] = $s['baz'];
            $iki = $s['iki'];
            for ($i = 1; $i <= Calculator::SATIR; $i++) {
                $t = $s['taksit'][$i - 1] ?? null;
                $in["t{$i}"] = $t ? (string) $t[0] : '';
                $in["k{$i}"] = $t ? str_replace('.', ',', (string) $t[1]) : '';
            }
        } elseif (!$sent) {
            $in['pesin'] = '0';
        }
        $sonuc = null;
        $hata = null;
        if ($in['asil'] !== '') {
            try {
                if ($senGecersiz) {
                    throw new InvalidArgumentException('Geçerli bir senaryo seçin (7440, 7326 ya da Kendi değerlerim).');
                }
                $n = static function (string $v, string $msg): float {
                    $x = Num::parse($v === '' ? '0' : $v);
                    if ($x === null || is_nan($x)) {
                        throw new InvalidArgumentException($msg);
                    }
                    return $x;
                };
                $fmt = 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 125.000,50).';
                $sec = [];
                for ($i = 1; $i <= Calculator::SATIR; $i++) {
                    if ($in["t{$i}"] === '' && $in["k{$i}"] === '') {
                        continue;
                    }
                    if (!preg_match('/^\d{1,3}$/', $in["t{$i}"]) || $in["k{$i}"] === '') {
                        throw new InvalidArgumentException("{$i}. taksit seçeneği için taksit sayısını ve katsayıyı birlikte girin.");
                    }
                    $sec[] = [(int) $in["t{$i}"], $n($in["k{$i}"], $fmt)];
                }
                $sonuc = Calculator::hesapla($n($in['asil'], $fmt), $n($in['fer'], $fmt), $n($in['guncelleme'], $fmt), $n($in['pesin'], $fmt), $in['baz'], $sec, $iki);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:yapilandirma/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
