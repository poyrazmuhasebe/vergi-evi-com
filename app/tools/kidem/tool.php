<?php
declare(strict_types=1);

/**
 * Kıdem tazminatı hesaplama aracı (1475 md. 14). İsteğe bağlı ihbar tazminatı ve kullanılmamış izin ücreti.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken aynı formül anında çalışır.
 * Parametreler (kıdem tavanları, damga, GV tarifesi, SGK işçi oranları) ortak Yıllık Parametreler'den gelir.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Kidem\Calculator;

return [
    'module' => 'kidem',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tz = new DateTimeZone('Europe/Istanbul');
        $date = static function (string $s) use ($tz): ?DateTimeImmutable {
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
            'neden' => $str('neden', 'isveren'),
            'ek' => $str('ek') === '1',
            'izin' => $str('izin'),
            'kum' => $str('kum'),
            'tavan' => $str('tavan'),
            'sgkAy' => $str('sgkAy'),
            'sgkGun' => $str('sgkGun'),
        ];
        // Geçersiz çıkış nedeni sessizce varsayılana çevrilmez; Calculator Türkçe hata verir.
        $sonuc = null;
        $hata = null;
        $hataAlan = null; // hatalı alanın adı ya da adları (görünümde aria-invalid için)
        if ($in['brut'] !== '') {
            try {
                // Sayı biçimi tarihlerden önce denetlenir (görünüm betiğiyle aynı sıra): "abc" girilen brüt biçim hatası verir.
                $n = [];
                foreach (['brut', 'ekler', 'izin', 'kum', 'tavan', 'sgkAy', 'sgkGun'] as $k) {
                    $n[$k] = Num::parse($in[$k]);
                }
                // Biçim hatası: sayı olmayan tüm alanlar işaretlenir (görünüm betiğiyle aynı).
                $bozuk = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && !Num::valid($x)));
                if ($bozuk) {
                    $hataAlan = $bozuk;
                    throw new InvalidArgumentException('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
                }
                $giris = $date($in['giris']);
                $cikis = $date($in['cikis']);
                if ($giris === null || $cikis === null) {
                    $hataAlan = array_keys(array_filter(['giris' => $giris === null, 'cikis' => $cikis === null]));
                    throw new InvalidArgumentException('Giriş ve çıkış tarihlerini seçin.');
                }
                $sonuc = Calculator::hesapla([
                    'giris' => $giris, 'cikis' => $cikis, 'brut' => (float) $n['brut'], 'ekler' => $n['ekler'] ?? 0.0,
                    'neden' => $in['neden'], 'ek' => $in['ek'], 'izin' => $n['izin'] ?? 0.0, 'kum' => $n['kum'] ?? 0.0, 'tavan' => $n['tavan'], 'sgkAy' => $n['sgkAy'] ?? 0.0,
                    'sgkGun' => $n['sgkGun'], // boşsa çıkış tarihinden (Calculator::primGunu)
                ]);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                // Calculator mesajından hatalı alan (yalnız erişilebilirlik işareti; hesap değişmez).
                // Hatalı alan: formül doğrulamasının "alan" anahtarı (kararlı; "giris,cikis" iki alan); yoksa mesaj öneki
                if ($hataAlan === null && $e instanceof App\Core\Formul\DogrulamaHatasi && $e->alan !== null) {
                    $hataAlan = str_contains($e->alan, ',') ? explode(',', $e->alan) : $e->alan;
                }
                $hataAlan ??= match (true) {
                    str_starts_with($hata, 'Aylık brüt') => 'brut',
                    str_starts_with($hata, 'Düzenli ek') => 'ekler',
                    str_starts_with($hata, 'Geçerli bir çıkış nedeni') => 'neden',
                    str_starts_with($hata, 'Kullanılmamış izin') => 'izin',
                    str_starts_with($hata, 'Kümülatif') => 'kum',
                    str_starts_with($hata, 'Kıdem tavanı') => 'tavan',
                    str_starts_with($hata, 'Çıkış ayının SGK') => 'sgkAy',
                    str_starts_with($hata, 'Çıkış ayının prim') => 'sgkGun',
                    str_starts_with($hata, 'Çıkış tarihi') => ['giris', 'cikis'],
                    default => null,
                };
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kidem/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
