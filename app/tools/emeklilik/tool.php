<?php
declare(strict_types=1);

/**
 * Emeklilik yaşı ve prim günü ("Ne zaman emekli olurum") hesaplama aracı.
 * Kurallar kodda sabittir (kanun maddeleri); yıllık parametre gerektirmez. JS kapalıyken form POST ile gönderilir
 * (çekirdek gövdeyi sorgu değerlerine aktarır; paylaşılan GET bağlantıları da aynı yoldan çalışır) ve sonuç sunucuda
 * hesaplanır; geçersiz girdi Türkçe hata verir. Girilen tarihler uygulama tarafından kaydedilmez.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Emeklilik\Calculator;

return [
    'module' => 'emeklilik',
    'render' => static function (Request $req, array $tool, array $data): void {
        $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        $q = [];
        foreach (['statu', 'cins', 'dogum', 'giris', 'prim', 'yillik', 'tarih'] as $k) {
            $v = $req->query($k);
            if ($v !== null) {
                $q[$k] = is_string($v) ? trim($v) : '';
            }
        }
        $in = [
            'statu' => in_array($q['statu'] ?? '', ['4a', '4b', '4c'], true) ? $q['statu'] : '4a',
            'cins' => ($q['cins'] ?? '') === 'e' ? 'e' : 'k',
            'dogum' => $q['dogum'] ?? '',
            'giris' => $q['giris'] ?? '',
            'prim' => $q['prim'] ?? '',
            'yillik' => $q['yillik'] ?? '360',
            'tarih' => $q['tarih'] ?? '',
        ];
        $sonuc = null;
        $hata = null;
        if ($in['dogum'] !== '' || $in['giris'] !== '' || $in['prim'] !== '') {
            try {
                $g = Calculator::formdan($q, $today);
                $sonuc = Calculator::hesapla($g['statu'], $g['cins'], $g['dogum'], $g['giris'], $g['prim'], $g['bugun'], $g['yillik']);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:emeklilik/index', $data + compact('in', 'sonuc', 'hata'));
    },
];
