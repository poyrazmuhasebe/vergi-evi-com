<?php
declare(strict_types=1);

/**
 * Brütten nete maaş hesaplama: 12 aylık kümülatif bordro ve işveren maliyeti.
 * JS kapalıyken form GET ile gönderilir ve tablo sunucuda hesaplanır (App\Tools\Maas\Bordro);
 * JS açıkken aynı formül views/bordro-js.php ile anında çalışır. Yayındaki formül varsa (Formulden::maas) iki yolda da hesap onunla yapılır.
 * Maaş zammı kipi (zk = 1): zam oranı / tutarı / zamlı brütle zamsız ve zamlı yıl karşılaştırılır (App\Tools\Maas\Zam; formülde karsilastir = 1).
 * Hazine teşviki: açık üç seçenek isyeri = imalat | diger (varsayılan) | yok (App\Tools\Maas\Tesvik; puanlar Yıllık Parametreler'den).
 * Eski bağlantıların tesvik/puan parametreleri Tesvik::secim ile eşlenir.
 */

use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Maas\Bordro;
use App\Tools\Maas\Formulden;
use App\Tools\Maas\Tesvik;
use App\Tools\Maas\Zam;

return [
    'module' => 'maas',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static function (string $k, string $d = '') use ($req): string {
            $v = $req->query($k);
            return is_string($v) ? trim($v) : $d;
        };
        $p = Bordro::params();
        $isyeri = Tesvik::secim(['isyeri' => $req->query('isyeri'), 'tesvik' => $req->query('tesvik'), 'puan' => $req->query('puan')], $p);
        $in = [
            'brut' => $q('brut'),
            'isyeri' => $isyeri ?? Tesvik::VARSAYILAN,
            'zam_ay' => max(0, min(12, (int) $q('zam_ay', '0'))),
            'zam_brut' => $q('zam_brut'),
            // Maaş zammı karşılaştırması (kip)
            'zk' => $q('zk') === '1' ? '1' : '',
            'zk_tip' => $q('zk_tip', 'oran'),
            'zk_deger' => $q('zk_deger'),
            'zk_ay' => $q('zk_ay', '1'),
        ];
        $sonuc = null;
        $hata = null;
        $hataAlan = null; // hatalı alanın adı ya da adları (görünümde aria-invalid için)
        if ($in['brut'] !== '') {
            try {
                $brut = Num::parse($in['brut']);
                if ($isyeri === null) {
                    $hataAlan = 'isyeri';
                    throw new InvalidArgumentException(Tesvik::HATA);
                }
                $puan = Tesvik::puan($isyeri, $p);
                if ($brut === null || is_nan($brut)) {
                    $hataAlan = 'brut';
                    throw new InvalidArgumentException('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
                }
                if ($puan < 0 || $puan > $p['sgkIsveren']) {
                    $hataAlan = 'isyeri';
                    throw new InvalidArgumentException('Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
                }
                if ($in['zk'] === '1') {
                    // Maaş zammı karşılaştırması: yıl içi zam alanları (zam_ay, zam_brut) kullanılmaz
                    try {
                        $z = Zam::formdan($in['zk_tip'], $in['zk_deger'], $in['zk_ay']);
                    } catch (InvalidArgumentException $e) {
                        $hataAlan = str_starts_with($e->getMessage(), 'Zam türünü') ? 'zk_tip' : 'zk_deger';
                        throw $e;
                    }
                    $sonuc = Zam::hesapla($brut, $z['ay'], $z['tip'], $z['deger'], $puan, $p);
                } else {
                    $brutler = array_fill(0, 12, $brut);
                    $zb = null;
                    if ($in['zam_ay'] >= 2 && $in['zam_brut'] !== '') {
                        $zb = Num::parse($in['zam_brut']);
                        if ($zb === null || is_nan($zb)) {
                            $hataAlan = 'zam_brut';
                            throw new InvalidArgumentException('Zamlı brüt ücreti yalnızca rakam ve ondalık için virgülle girin.');
                        }
                        for ($i = $in['zam_ay'] - 1; $i < 12; $i++) {
                            $brutler[$i] = $zb;
                        }
                    }
                    // Yayındaki formül (app/tools/maas/formul.json) varsa hesap onunla; yoksa / bozuksa koddaki Bordro::yil (yedek).
                    $sonuc = Formulden::maas($brut, $in['zam_ay'], $zb, $puan, $p) ?? Bordro::yil($brutler, $p, $puan);
                }
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                if ($e instanceof DogrulamaHatasi && $e->alan !== null) {
                    $hataAlan = $e->alan === 'puan' ? 'isyeri' : $e->alan; // formül doğrulamasının alanı (mesaj metninden bağımsız; puan = teşvik seçimi)
                }
                // Bordro tutar hatası: aylık brüt geçerliyse sorun zamlı brüttedir (görünüm betiğiyle aynı kural).
                if ($hataAlan === null && $in['zk'] === '1' && !str_starts_with($hata, 'Brüt ücret')) {
                    $hataAlan = str_starts_with($hata, 'Zam ayını') ? 'zk_ay' : (str_starts_with($hata, 'Zam türünü') ? 'zk_tip' : 'zk_deger'); // yedek hesabın zam hataları
                }
                if ($hataAlan === null && str_starts_with($hata, 'Brüt ücret')) {
                    $hataAlan = isset($brut) && $brut > 0 && $brut <= 1e8 ? 'zam_brut' : 'brut';
                }
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:maas/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
