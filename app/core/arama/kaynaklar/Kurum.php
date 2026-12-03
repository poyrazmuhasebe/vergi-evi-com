<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\KaynakYardimci as Y;
use App\Core\Database;
use App\Core\KurumRehberi;

/**
 * Kurum numaraları rehberi (kurumlar + kurum_numaralari; KurumRehberi::publicData — yalnız aktif kurum ve gizli olmayan
 * numara). Her kurum bir belge: url /kurum-numaralari/{slug} (kurum sayfası; slug yoksa /kurum-numaralari?q=<kurum adı>#kurum-<id>). Kurum talepleri (kurum_numara_talepleri:
 * e-posta, IP özeti, onaysız katkı) ASLA okunmaz; e-posta ve web adresi dizinlenmez.
 * Telefon numaraları 'kodlar'a KONMAZ: 1.734 numaranın 3–4 haneli parçaları her sayı sorgusuna uyar (gürültü) ve telefonla
 * arama kurum sayfasının kendi aramasında zaten var (KurumRehberi: bitişik rakam eşleşmesi). İstisna kısa kamu hatları
 * (3 haneli "ALO" hatları ve 444 x xxx): bunlar herkesin bildiği ve sorgu olarak yazılan numaralardır, yalnız birkaç belgeye eklenir;
 * 'kodlar'a "alo 189" ve "444 0 486" biçiminde (salt "189" değil: hesap planı/tevkifat kodlarıyla çakışmasın), anahtar sözcüğe
 * "alo 189" girer. Adres sayılardan arındırılarak (kapı no, posta kodu)
 * en düşük ağırlıklı alana girer ("vergi dairesi adresi").
 */
final class Kurum implements Kaynak
{
    public function kod(): string
    {
        return 'kurum';
    }

    public function grup(): string
    {
        return 'kayitlar';
    }

    public function imza(): string
    {
        try {
            $db = Database::instance();
            $k = $db->fetch('SELECT COUNT(*) AS n, MAX(updated_at) AS t FROM kurumlar WHERE is_active = 1') ?? [];
            $n = $db->fetch('SELECT COUNT(*) AS n, MAX(updated_at) AS t FROM kurum_numaralari WHERE gizli = 0') ?? [];
        } catch (\Throwable) {
            return '-';
        }
        return Y::dosyaImza(__FILE__) . '|' . implode('|', [$k['n'] ?? 0, $k['t'] ?? '', $n['n'] ?? 0, $n['t'] ?? '']);
    }

    public function belgeler(): iterable
    {
        $out = [];
        foreach (KurumRehberi::publicData() as $k) {
            $birimler = array_values(array_unique(array_map(static fn (array $n): string => (string) $n['birim'], $k['numaralar'])));
            $tur = KurumRehberi::TURLER[$k['tur']] ?? '';
            $yer = implode(', ', array_filter([(string) $k['il'], (string) $k['ilce']]));
            // Kurumsal e-posta/KEP adresleri açıklamada geçebilir: dizine e-posta girmez
            $epostasiz = static fn (string $s): string => trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/(KEP|e-posta)?:?\s*\S+@\S+/iu', ' ', $s)));
            $adres = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/[\d\/:.,-]+/u', ' ', (string) $k['adres'])));
            $hatlar = [];
            foreach ($k['numaralar'] as $n) {
                $d = (string) preg_replace('/\D+/', '', (string) $n['telefon']);
                if (preg_match('/^\d{3}$/', $d)) {
                    $hatlar[] = 'alo ' . $d;
                } elseif (preg_match('/^444(\d)(\d{3})$/', $d, $m)) {
                    $hatlar[] = '444 ' . $m[1] . ' ' . $m[2];
                }
            }
            $hatlar = array_values(array_unique($hatlar));
            $out[] = [
                'id' => (string) $k['id'],
                'baslik' => (string) $k['ad'],
                // Kurum sayfası /kurum-numaralari/{slug} (0075 öncesi slug yoksa eski derin bağlantı: dizin araması + çapa)
                'url' => ($k['slug'] ?? '') !== '' ? KurumRehberi::sayfaYolu($k) : '/kurum-numaralari?q=' . rawurlencode((string) $k['ad']) . '#kurum-' . (int) $k['id'],
                'alanlar' => [(string) $k['ad'], trim($tur . ' telefon numarası iletişim adres ' . implode(' ', $hatlar)), '', $yer, $epostasiz((string) $k['aciklama']), '',
                    $epostasiz(implode(' ', $birimler) . ' ' . $adres)],
                'kodlar' => $hatlar,
                'ozet' => Y::kisa(implode(' · ', array_filter([$tur, $yer, count($k['numaralar']) . ' numara']))),
                'ust' => $yer !== '' ? $yer : 'Kurum numaraları',
                'agirlik' => 0.8,
            ];
        }
        return $out;
    }
}
