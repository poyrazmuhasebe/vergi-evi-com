<?php
declare(strict_types=1);

/**
 * SGK / Bağ-Kur borcu tecil ve taksitlendirme hesaplama aracı.
 * Parametreler (faiz oranı, azami taksit, teminatsız sınır, teminat oranı) Site Ayarları → Yıllık Parametreler'den gelir.
 * JS kapalıyken form GET ile gönderilir ve plan sunucuda hesaplanır; JS açıkken aynı formül anında çalışır.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Sgktecil\Calculator;

return [
    'module' => 'sgktecil',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tz = new DateTimeZone('Europe/Istanbul');
        $num = static function (mixed $v): ?float {
            $s = trim((string) $v);
            if ($s === '') {
                return null;
            }
            if (str_contains($s, ',')) {
                $s = str_replace(',', '.', str_replace('.', '', $s));
            } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
                $s = str_replace('.', '', $s);
            }
            return preg_match('/^\d+(\.\d+)?$/', $s) ? (float) $s : null;
        };
        $p = [
            'oran' => (float) str_replace(',', '.', Tax::get('sgk_tecil_faizi', '39')),
            'azami' => max(1, (int) Tax::get('sgk_tecil_azami_taksit', '72')),
            'sinir' => (float) Tax::get('sgk_teminatsiz_sinir', '10000000'),
            'teminat' => (float) str_replace(',', '.', Tax::get('sgk_teminat_orani', '50')),
            'kaynak' => Tax::get('sgk_tecil_kaynak', '6183 s.K. md. 48 (7582 s.K.), 11414 s. CK, SGK 2026/15 ve 2026/24 Genelgeleri'),
        ];
        $today = \App\Core\Saat::bugun();
        $date = static function (mixed $v, DateTimeImmutable $d) use ($tz): DateTimeImmutable {
            $s = is_string($v) ? $v : '';
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4))
                ? new DateTimeImmutable($s, $tz) : $d;
        };
        $in = [
            'borc' => $req->str('borc'),
            'taksit' => max(1, min($p['azami'], (int) $req->query('taksit', 12))),
            'oran' => $req->str('oran', (string) $p['oran']),
            'basvuru' => $date($req->query('basvuru'), $today),
            'ilk' => $date($req->query('ilk'), $today->modify('last day of next month')),
            'sinir' => $req->str('sinir', (string) $p['sinir']),
            'teminat' => $req->str('teminat', (string) $p['teminat']),
            'dahil' => $req->query('dahil', $req->query('borc') === null ? '1' : '') === '1',
        ];
        $plan = null;
        $hata = null;
        if ($in['borc'] !== '') {
            try {
                $borc = $num($in['borc']);
                $oran = $num($in['oran']);
                $sinir = $num($in['sinir']);
                $tem = $num($in['teminat']);
                if ($borc === null || $oran === null || $sinir === null || $tem === null) {
                    throw new InvalidArgumentException('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 125.000,50).');
                }
                $plan = Calculator::plan($borc, $in['taksit'], $oran, $in['basvuru'], $in['ilk'], $sinir, $tem, $in['dahil'], $p['azami']);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:sgktecil/index', $data + compact('p', 'in', 'plan', 'hata'));
    },
];
