<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\OranTablolari;

/**
 * Oran sayfası tablolarının satır başlıkları (OranTablolari: defter tutma hadleri, fatura düzenleme sınırı, memur maaş
 * katsayıları; migration 0070 ile reeskont/avans, kredi kartı azami faiz, kanuni faiz, ticari temerrüt faizi ve emekli/memur zam
 * tarihçeleri): "Fatura düzenleme sınırı 2026" → <sayfa>#fs-2026. Yalnız satır başlığı (yıl/dönem/yürürlük günü) dizinlenir; tablo
 * DEĞERLERİ dizinlenmez (rakam gürültüsü, tazelik). Yürürlük günü "20.12.2025" başlıkta "20 Aralık 2025" olarak yazılır (rakam
 * gürültüsü yok; "aralık 2025" araması da bulur). Mevzuat atfı kod olarak: 'vuk 232', 'vuk 177', '657 154', '3095 1' …
 * Döviz kurları tablosu (TCMB'ye istek atabilir) burada YOK: dizinleme ağa çıkmaz.
 */
final class OranSatirlari implements Kaynak
{
    /** tablo => [belge adı öneki, arama anahtarı, mevzuat kodları] */
    private const TABLOLAR = [
        'defter-hadleri' => ['Defter tutma hadleri', 'bilanço esası işletme hesabı defter tutma sınırı', ['vuk 177']],
        'fatura-siniri' => ['Fatura düzenleme sınırı', 'fatura kesme sınırı tutarı', ['vuk 232']],
        'memur-katsayi' => ['Memur maaş katsayıları', 'aylık katsayı taban aylık yan ödeme', ['657 154']],
        'reeskont-tarihce' => ['Reeskont ve avans faiz oranı', 'tcmb reeskont iskonto oranı avans faizi', []],
        'kredikarti-tarihce' => ['Kredi kartı azami faiz oranları', 'kredi kartı akdi faiz gecikme faizi tcmb', ['5464 26']],
        'yasal-faiz' => ['Yasal faiz oranı', 'kanuni faiz yasal faiz', ['3095 1']],
        'ticari-faiz' => ['Ticari temerrüt faizi', 'avans faizi ticari faiz temerrüt', ['3095 2']],
        'zam-tarihce' => ['Memur ve emekli zammı', 'emekli zam oranı memur zam oranı ssk bağkur', ['5510 55']],
    ];

    private const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    /** "20.12.2025 (ilan edildi …)" → "20 Aralık 2025"; diğer başlıklar aynen. */
    private static function etiket(string $s): string
    {
        $s = trim((string) preg_replace('/\s*\(.*$/u', '', rtrim($s, '*')));
        return preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $s, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12
            ? (int) $m[1] . ' ' . self::AYLAR[(int) $m[2] - 1] . ' ' . $m[3] : $s;
    }

    public function kod(): string
    {
        return 'tablo_oran_satir';
    }

    public function grup(): string
    {
        return 'sayfalar';
    }

    public function imza(): string
    {
        $s = [];
        foreach (array_keys(self::TABLOLAR) as $t) {
            $s[] = Y::tabloSayfasi($t)['imza'] ?? '-';
        }
        // Satır listesi parametre dönemlerinden (yeni yıl/dönem eklenince değişir): yalnız başlıklar imzaya girer
        return Y::dosyaImza(APP_PATH . '/core/OranTablolari.php', __FILE__) . '|' . implode(',', $s) . '|' . md5(json_encode($this->satirlar()));
    }

    /** @return array<string, array<string, string>> tablo => [çapa => satır başlığı] */
    private function satirlar(): array
    {
        $out = [];
        foreach (array_keys(self::TABLOLAR) as $t) {
            $out[$t] = Y::tabloSayfasi($t) !== null ? OranTablolari::satirBasliklari(OranTablolari::render($t)) : [];
        }
        return $out;
    }

    public function belgeler(): iterable
    {
        $out = [];
        foreach ($this->satirlar() as $tablo => $satirlar) {
            $sayfa = Y::tabloSayfasi($tablo);
            if ($sayfa === null) {
                continue;
            }
            [$onek, $anahtar, $kodlar] = self::TABLOLAR[$tablo];
            foreach ($satirlar as $id => $etiket) {
                $etiket = self::etiket($etiket);
                $out[] = [
                    'id' => $id,
                    'baslik' => $onek . ' ' . $etiket,
                    'url' => $sayfa['url'] . '#' . $id,
                    'alanlar' => [$onek . ' ' . $etiket, $anahtar, '', $sayfa['baslik']],
                    'kodlar' => $kodlar,
                    'ozet' => Y::kisa($sayfa['baslik'] . ' · ' . $etiket . ' satırı'),
                    'ust' => $sayfa['baslik'],
                    'agirlik' => 0.8,
                ];
            }
        }
        return $out;
    }
}
