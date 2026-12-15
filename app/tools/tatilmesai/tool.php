<?php
declare(strict_types=1);

/**
 * Resmî tatil ve bayram mesaisi (4857 md. 47). JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır;
 * JS açıkken aynı formül assets/js/tools/tatilmesai.js ile anında çalışır. Tatil günleri App\Core\Takvim::tatiller().
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Maas\Bordro;
use App\Tools\Tatilmesai\TatilMesai;

return [
    'module' => 'tatilmesai',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static function (string $k) use ($req): string {
            $v = $req->query($k);
            return is_string($v) ? mb_substr(trim($v), 0, 40) : '';
        };
        // Tatil günleri takvim yılından (hesap tarihi; dönem seçilmişse o dönemin tarihi) gelir, bordro parametreleri yürürlükteki
        // dönemden: yeni yılın parametreleri yayına alınmadan da Ocak'ta yılbaşı ve o yılın bayramları seçilebilmeli.
        $yil = (int) Tax::date()->format('Y');
        $gunler = TatilMesai::gunler($yil);
        $gunlukSaat = (float) str_replace(',', '.', Tax::get('tatilmesai_gunluk_saat', '7.5'));
        $gunlukSaat = $gunlukSaat > 0 ? $gunlukSaat : 7.5;
        $p = Bordro::params();
        $g = $req->query('g');
        $secili = is_array($g) ? array_values(array_filter($g, static fn ($x): bool => is_string($x) && isset($gunler[$x]))) : [];
        $in = ['brut' => $q('brut'), 'saat' => $q('saat'), 'ay' => $q('ay'), 'kum' => $q('kum'), 'g' => $secili];
        $buAy = (int) Tax::date()->format('n');
        $sonuc = null;
        $hata = null;
        if ($in['brut'] !== '' || $secili || $in['saat'] !== '') {
            try {
                $brut = Num::parse($in['brut']);
                $saat = Num::parse($in['saat']) ?? 0.0;
                $kum = Num::parse($in['kum']);
                if ($brut === null) {
                    throw new InvalidArgumentException('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
                }
                if (is_nan($brut) || is_nan($saat) || ($kum !== null && is_nan($kum))) {
                    throw new InvalidArgumentException('Tutar ve saatleri yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00 ya da 4,5).');
                }
                // Bordro ayı: seçilmediyse son işaretlenen tatilin ayı, gün işaretlenmediyse bu ay.
                $ay = ctype_digit($in['ay']) ? (int) $in['ay'] : ($secili ? (int) substr(max($secili), 5, 2) : $buAy);
                $sonuc = TatilMesai::hesapla($brut, $secili, $saat, $ay, $kum, $gunler, $p, $gunlukSaat);
                $sonuc['ay'] = $ay;
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:tatilmesai/index', $data + compact('p', 'in', 'sonuc', 'hata', 'gunler', 'gunlukSaat', 'yil', 'buAy'));
    },
];
