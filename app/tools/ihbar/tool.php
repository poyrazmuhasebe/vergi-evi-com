<?php
declare(strict_types=1);

/**
 * İhbar tazminatı hesaplama aracı (4857 md. 17).
 * JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken aynı formül anında çalışır.
 * Parametreler (GV tarifesi, damga oranı) ortak Yıllık Parametreler'den gelir (App\Core\Tax).
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Ihbar\Calculator;

return [
    'module' => 'ihbar',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tz = new DateTimeZone('Europe/Istanbul');
        $date = static function (mixed $v) use ($tz): ?DateTimeImmutable {
            $s = (string) $v;
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4))
                ? new DateTimeImmutable($s, $tz) : null;
        };
        $str = static function (string $k, string $def = '') use ($req): string {
            $v = $req->query($k, $def);
            return is_string($v) ? mb_substr(trim($v), 0, 40) : $def;
        };
        $in = [
            'giris' => $str('giris'),
            'cikis' => $str('cikis', (new DateTimeImmutable('today', $tz))->format('Y-m-d')),
            'brut' => $str('brut'),
            'ekler' => $str('ekler'),
            'kum' => $str('kum'),
            'hafta' => $str('hafta'),
        ];
        $sonuc = null;
        $hata = null;
        $hataAlan = null; // hatalı alanın adı (görünümde aria-invalid için)
        if ($in['brut'] !== '') {
            try {
                $giris = $date($in['giris']);
                $cikis = $date($in['cikis']);
                if ($giris === null || $cikis === null) {
                    $hataAlan = array_keys(array_filter(['giris' => $giris === null, 'cikis' => $cikis === null]));
                    throw new InvalidArgumentException('Giriş ve çıkış tarihlerini seçin.');
                }
                $brut = Num::parse($in['brut']);
                $ekler = Num::parse($in['ekler']) ?? 0.0;
                $kum = Num::parse($in['kum']) ?? 0.0;
                if (!Num::valid($brut) || !Num::valid($ekler) || !Num::valid($kum)) {
                    $hataAlan = array_keys(array_filter(['brut' => !Num::valid($brut), 'ekler' => !Num::valid($ekler), 'kum' => !Num::valid($kum)]));
                    throw new InvalidArgumentException('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 40.000,00).');
                }
                $hafta = null;
                if ($in['hafta'] !== '') {
                    if (!preg_match('/^\d{1,2}$/', $in['hafta'])) {
                        $hataAlan = 'hafta';
                        throw new InvalidArgumentException('Bildirim süresi 1 ile 52 hafta arasında olmalıdır.');
                    }
                    $hafta = (int) $in['hafta'];
                }
                $sonuc = Calculator::hesapla($giris, $cikis, $brut, $ekler, $kum, $hafta);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                // Calculator mesajından hatalı alan (yalnız erişilebilirlik işareti; hesap değişmez).
                // Hatalı alan: formül doğrulamasının "alan" anahtarı (kararlı; "giris,cikis" iki alan); yoksa mesaj öneki
                if ($hataAlan === null && $e instanceof App\Core\Formul\DogrulamaHatasi && $e->alan !== null) {
                    $hataAlan = str_contains($e->alan, ',') ? explode(',', $e->alan) : $e->alan;
                }
                $hataAlan ??= match (true) {
                    str_starts_with($hata, 'Çıkış tarihi') => ['giris', 'cikis'],
                    str_starts_with($hata, 'Aylık brüt') => 'brut',
                    str_starts_with($hata, 'Düzenli ek') => 'ekler',
                    str_starts_with($hata, 'Kümülatif') => 'kum',
                    str_starts_with($hata, 'Bildirim süresi') => 'hafta',
                    default => null,
                };
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:ihbar/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
