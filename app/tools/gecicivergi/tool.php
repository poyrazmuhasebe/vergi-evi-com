<?php
declare(strict_types=1);

/**
 * Geçici Vergi Hesaplama. JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve sonuç sunucuda
 * hesaplanır; JS açıkken aynı formül ve aynı hata metinleri (views/index.php) anında çalışır.
 * Alanlar: yil (2025–2027, Kurumlarvergisi\Calculator::SON_YIL ile aynı), ceyrek (1–4; `donem` adı çekirdeğe ayrılmıştır; tabloda olmayan değer hata verir, Calculator::secim), mukellef (gercek | kurum), kurum (genel | finans | yid),
 * her dönem için `<alan>_<dönem>` kümülatif tutarlar (Calculator::ALANLAR), halka_arz, asgari_muaf, zarar_asgari (varsayılan 1).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Gecicivergi\Calculator;

return [
    'module' => 'gecicivergi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $yillar = Calculator::yillar();
        $secim = Calculator::secim($q('yil'), $q('ceyrek'));
        $yil = $secim['yil'];
        $ceyrek = $secim['ceyrek'];
        $in = ['yil' => $yil, 'ceyrek' => $ceyrek];
        $girdi = false;
        for ($c = 1; $c <= 4; $c++) {
            foreach (array_keys(Calculator::ALANLAR) as $a) {
                $in[$a . '_' . $c] = $q($a . '_' . $c);
                $girdi = $girdi || $req->query($a . '_' . $c) !== null;
            }
        }
        $in['mukellef'] = $q('mukellef') === 'gercek' ? 'gercek' : 'kurum';
        $in['kurum'] = in_array($q('kurum'), ['finans', 'yid'], true) ? $q('kurum') : 'genel';
        $in['halka_arz'] = $q('halka_arz') === '1' ? '1' : '';
        $in['asgari_muaf'] = $q('asgari_muaf') === '1' ? '1' : '';
        // Varsayılan işaretli: gizli alan "0" + onay kutusu "1" (son değer geçerli); alan hiç yoksa "1".
        $in['zarar_asgari'] = $q('zarar_asgari') === '0' ? '0' : '1';
        $paramlar = [];
        foreach ($yillar as $y) {
            $paramlar[(string) $y] = Calculator::params($y);
        }
        $p = $paramlar[(string) $yil];
        $sonuc = null;
        $hata = $secim['hata'];
        $hataAlan = $secim['hataAlan'];
        if ($hata === null && Calculator::dolu($in, $ceyrek, $in['mukellef'] === 'kurum')) {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $p);
        }
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:gecicivergi/index', $data + compact('in', 'yillar', 'paramlar', 'p', 'sonuc', 'hata', 'hataAlan'));
    },
];
