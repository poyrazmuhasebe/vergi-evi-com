<?php
declare(strict_types=1);

/**
 * İşsizlik maaşı (işsizlik ödeneği) hesaplama aracı (4447 s.K. md. 48, 50, 51).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken aynı formül anında çalışır.
 * Parametreler (oran, üst sınır oranı, süre tablosu, 120 gün, 30 gün) meta.php settings'ten; asgari ücret ödeme tarihine göre.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Issizlik\Calculator;

return [
    'module' => 'issizlik',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tz = new DateTimeZone('Europe/Istanbul');
        $q = static function (string $k, string $def = '') use ($req): string {
            $v = $req->query($k, $def);
            return is_string($v) ? mb_substr(trim($v), 0, 40) : $def;
        };
        $date = static function (string $s) use ($tz): ?DateTimeImmutable {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4))
                ? new DateTimeImmutable($s, $tz) : null;
        };
        $in = [
            'giris' => $q('giris', 'ay') === 'toplam' ? 'toplam' : 'ay',
            'ay1' => $q('ay1'), 'ay2' => $q('ay2'), 'ay3' => $q('ay3'), 'ay4' => $q('ay4'),
            'toplam' => $q('toplam'),
            'prim' => $q('prim'),
            'kesintisiz' => $q('kesintisiz', 'evet') === 'hayir' ? 'hayir' : 'evet',
            'neden' => $q('neden', 'isveren'),
            'fesih' => $q('fesih', (new DateTimeImmutable('today', $tz))->format('Y-m-d')),
            'basvuru' => $q('basvuru'),
        ];
        $p = Calculator::params();
        $kazancAlan = $in['giris'] === 'ay' ? ['ay1', 'ay2', 'ay3', 'ay4'] : ['toplam'];
        $sonuc = null;
        $hata = null;
        $hataAlan = null; // hatalı alan adı ya da adları (görünümde aria-invalid için)
        $girdiVar = $in['prim'] !== '' || array_filter($kazancAlan, static fn (string $k): bool => $in[$k] !== '') !== [];
        if ($girdiVar) {
            try {
                // Doğrulama sırası görünüm betiğiyle birebir aynıdır.
                $n = [];
                foreach ($kazancAlan as $k) {
                    $n[$k] = Num::parse($in[$k]);
                }
                $bozuk = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
                if ($bozuk) {
                    $hataAlan = $bozuk;
                    throw new InvalidArgumentException('Kazançları yalnızca rakam ve ondalık için virgülle girin (ör. 33.030,00).');
                }
                $bos = array_keys(array_filter($n, static fn (?float $x): bool => $x === null));
                if ($bos) {
                    $hataAlan = $bos;
                    throw new InvalidArgumentException($in['giris'] === 'ay'
                        ? 'Son 4 ayın brüt kazancını ay ay girin (boş ay kalmasın).'
                        : 'Son 4 ayın toplam brüt kazancını girin.');
                }
                $sinir = $in['giris'] === 'ay' ? 1e9 : 4e9;
                $disari = array_keys(array_filter($n, static fn (float $x): bool => !Num::valid($x, 0, $sinir)));
                if ($disari) {
                    $hataAlan = $disari;
                    throw new InvalidArgumentException('Brüt kazanç negatif olamaz ve en fazla ' . Num::tl($sinir, 0) . ' TL girilebilir.');
                }
                $prim = Num::parse($in['prim']);
                if ($prim === null || !Num::valid($prim, 0, Calculator::MAX_PRIM) || floor($prim) !== $prim) {
                    $hataAlan = 'prim';
                    throw new InvalidArgumentException('Son 3 yıldaki prim gün sayısını 0 ile 1.080 arasında tam sayı olarak girin.');
                }
                $fesih = $date($in['fesih']);
                if ($fesih === null) {
                    $hataAlan = 'fesih';
                    throw new InvalidArgumentException('Fesih (işten çıkış) tarihini seçin.');
                }
                $basvuru = null;
                if ($in['basvuru'] !== '') {
                    $basvuru = $date($in['basvuru']);
                    if ($basvuru === null) {
                        $hataAlan = 'basvuru';
                        throw new InvalidArgumentException('Başvuru tarihini seçin ya da boş bırakın.');
                    }
                }
                $sonuc = Calculator::hesapla(array_sum($n), (int) $prim, $in['kesintisiz'] === 'evet', $in['neden'], $fesih, $basvuru, $p);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                // Formül doğrulaması hatalı alanı "alan" anahtarıyla bildirir (mesaj panelden değişse de doğru alan).
                if ($e instanceof App\Core\Formul\DogrulamaHatasi && $e->alan !== null) {
                    $hataAlan ??= explode(',', $e->alan);
                }
                $hataAlan ??= match (true) {
                    str_starts_with($hata, 'Son 4 ayın brüt kazanç toplamı') => $kazancAlan,
                    str_starts_with($hata, 'Son 3 yıldaki') => 'prim',
                    str_starts_with($hata, 'Fesih nedenini') => 'neden',
                    str_starts_with($hata, 'Başvuru tarihi fesih') => ['fesih', 'basvuru'],
                    default => null,
                };
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:issizlik/index', $data + compact('in', 'p', 'sonuc', 'hata', 'hataAlan'));
    },
];
