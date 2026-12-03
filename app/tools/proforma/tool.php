<?php
declare(strict_types=1);

/**
 * Proforma Fatura. Gizlilik: satıcı/alıcı bilgileri, belge numarası, tarih, kalem adları ve notlar adı (name) olmayan alanlardır;
 * sunucuya gönderilmez, paylaşım bağlantısına girmez (data-no-share) ve belge yalnız tarayıcıda oluşturulur.
 * JS kapalıyken form POST ile yalnız sayısal kalem alanlarını (miktar, birim fiyat, iskonto, KDV) ve para birimini gönderir;
 * sunucu kalem toplamlarını, KDV dökümünü ve tutarın yazıyla karşılığını hesaplar (belge görünümü JS gerektirir).
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Proforma\Calculator;

return [
    'module' => 'proforma',
    'render' => static function (Request $req, array $tool, array $data): void {
        $oranlar = array_values(array_filter(Tax::kdvOranlari(), static fn ($o): bool => is_int($o)));
        array_unshift($oranlar, 0);
        $oranlar = array_values(array_unique($oranlar));
        $varsayilanKdv = (string) max($oranlar); // genel oran (Tax::kdvOranlari içindeki en büyük)
        $arr = static function (string $k) use ($req): array {
            $v = $req->query($k);
            return is_array($v) ? array_values(array_map(static fn ($x): string => is_string($x) ? trim($x) : '', $v)) : [];
        };
        $m = $arr('m');
        $f = $arr('f');
        $i = $arr('i');
        $k = $arr('k');
        $pb = is_string($req->query('pb')) && isset(Calculator::PARA_BIRIMLERI[$req->query('pb')]) ? (string) $req->query('pb') : 'TRY';
        $gonderildi = $req->query('m') !== null;
        // +1: sınırı aşan form sessizce kesilmez; Calculator::oku 'En fazla N kalem girilebilir.' der (tarayıcıyla aynı)
        $n = min(Calculator::AZAMI_SATIR + 1, max(count($m), count($f), count($i), count($k)));
        $ham = [];
        for ($x = 0; $x < $n; $x++) {
            $ham[] = ['m' => $m[$x] ?? '', 'f' => $f[$x] ?? '', 'i' => $i[$x] ?? '', 'k' => $k[$x] ?? $varsayilanKdv];
        }
        $sonuc = null;
        $hata = null;
        $hataSatir = null;
        if ($gonderildi) {
            try {
                $satirlar = Calculator::oku($ham, $oranlar);
                $toplam = Calculator::toplam($satirlar);
                $sonuc = ['satirlar' => $satirlar, 'toplam' => $toplam, 'yazi' => Calculator::yaziyla($toplam['genelToplam'], $pb)];
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                $hataSatir = preg_match('/^(\d+)\. kalem/u', $hata, $mm) ? (int) $mm[1] : null;
            }
            $data['seo']->robots = 'noindex,follow';
        }
        // Görünümde en az 3, gönderilen satır sayısından 1 fazla satır (JS kapalıyken yeni kalem için boş satır).
        $satirSayisi = min(Calculator::AZAMI_SATIR, max(3, count($ham) + ($gonderildi ? 1 : 0)));
        while (count($ham) < $satirSayisi) {
            $ham[] = ['m' => '', 'f' => '', 'i' => '', 'k' => $varsayilanKdv];
        }
        $bugun = (new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        View::display('tool:proforma/index', $data + compact('oranlar', 'varsayilanKdv', 'ham', 'pb', 'sonuc', 'hata', 'hataSatir', 'bugun'));
    },
];
