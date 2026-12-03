<?php
declare(strict_types=1);

/**
 * Değer Artış Kazancı Vergisi Hesaplama (gayrimenkul). JS kapalıyken form GET ile gönderilir ve sonuç sunucuda
 * hesaplanır; JS açıkken aynı formül anında çalışır. İstisna tutarı yıllık parametredir (degerartis_istisna).
 * Boş bırakılan Yİ-ÜFE alanları ortak tablodan (App\Core\Yiufe, yiufe_tablosu) doldurulur.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Degerartis\Calculator;

return [
    'module' => 'degerartis',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tz = new DateTimeZone('Europe/Istanbul');
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $istisnaVars = (float) str_replace(',', '.', Tax::get('degerartis_istisna', '150000'));
        $keys = ['alis_bedel', 'satis_bedel', 'alis_tarih', 'satis_tarih', 'alis_gider', 'satis_gider', 'alis_endeks', 'satis_endeks', 'diger', 'istisna'];
        $in = [];
        foreach ($keys as $k) {
            $in[$k] = $q($k);
        }
        if ($in['istisna'] === '') {
            $in['istisna'] = Num::tl($istisnaVars);
        }
        $date = static function (string $s) use ($tz): ?DateTimeImmutable {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4))
                ? new DateTimeImmutable($s, $tz) : null;
        };
        // Yİ-ÜFE: boş bırakılan endeks işlem ayından önceki ayın tablo değeriyle doldurulur (Calculator::endeksler).
        $endeksGirdi = static function (string $s): ?float {
            $x = Num::parse($s);
            return $x !== null && !is_nan($x) ? $x : null;
        };
        $endeks = Calculator::endeksler($endeksGirdi($in['alis_endeks']), $endeksGirdi($in['satis_endeks']), $date($in['alis_tarih']), $date($in['satis_tarih']));
        $sonuc = null;
        $hata = null;
        $hataAlan = null; // hatalı alanın adı ya da adları (görünümde aria-invalid için)
        if ($in['alis_bedel'] !== '' || $in['satis_bedel'] !== '') {
            try {
                $n = [];
                foreach (['alis_bedel', 'satis_bedel', 'alis_gider', 'satis_gider', 'alis_endeks', 'satis_endeks', 'diger', 'istisna'] as $k) {
                    $n[$k] = Num::parse($in[$k]);
                }
                // Biçim hatası: sayı olmayan tüm alanlar işaretlenir (görünüm betiğiyle aynı).
                $bozuk = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
                if ($bozuk) {
                    $hataAlan = $bozuk;
                    throw new InvalidArgumentException('Tutar ve endeksleri yalnızca rakam ve ondalık için virgülle girin (ör. 2.000.000,00).');
                }
                $alis = $date($in['alis_tarih']);
                $satis = $date($in['satis_tarih']);
                if ($alis === null || $satis === null) {
                    $hataAlan = array_keys(array_filter(['alis_tarih' => $alis === null, 'satis_tarih' => $satis === null]));
                    throw new InvalidArgumentException('Alış ve satış tarihlerini seçin.');
                }
                $n['alis_endeks'] = $endeks['alis'];
                $n['satis_endeks'] = $endeks['satis'];
                $sonuc = Calculator::hesapla(
                    $n['alis_bedel'] ?? 0.0, $n['satis_bedel'] ?? 0.0, $alis, $satis,
                    $n['alis_endeks'], $n['satis_endeks'],
                    $n['alis_gider'] ?? 0.0, $n['satis_gider'] ?? 0.0, $n['istisna'] ?? 0.0, $n['diger'] ?? 0.0,
                );
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                // Calculator mesajından hatalı alan (yalnız erişilebilirlik işareti; hesap değişmez).
                if ($hataAlan === null && array_key_exists('alis_bedel', $n)) { // alış bedeli boş (null) olsa da eşleme yapılır
                    $ilk = static function (array $keys, callable $bad) use ($n): ?string {
                        foreach ($keys as $k) {
                            if ($bad($n[$k])) {
                                return $k;
                            }
                        }
                        return null;
                    };
                    $hataAlan = match (true) {
                        str_starts_with($hata, 'Alış bedeli') => 'alis_bedel',
                        str_starts_with($hata, 'Satış bedeli') => 'satis_bedel',
                        str_starts_with($hata, 'Gider, istisna') => $ilk(['alis_gider', 'satis_gider', 'istisna', 'diger'], static fn (?float $x): bool => $x !== null && ($x < 0 || $x > 1e13)),
                        str_starts_with($hata, 'Satış tarihi') => ['alis_tarih', 'satis_tarih'],
                        str_starts_with($hata, 'Endekslemeyi') => $n['alis_endeks'] === null ? 'alis_endeks' : 'satis_endeks',
                        str_starts_with($hata, 'Yİ-ÜFE') => array_keys(array_filter(['alis_endeks' => !($n['alis_endeks'] > 0), 'satis_endeks' => !($n['satis_endeks'] > 0)])),
                        default => null,
                    };
                }
            }
        }
        if ($req->query('alis_bedel') !== null || $req->query('satis_bedel') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:degerartis/index', $data + compact('in', 'istisnaVars', 'sonuc', 'hata', 'hataAlan', 'endeks'));
    },
];
