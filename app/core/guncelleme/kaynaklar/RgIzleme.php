<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IzlemeKaynagi;
use App\Core\Guncelleme\RgFihrist;
use App\Core\Guncelleme\Sonuc;

/**
 * C SINIFI — DEĞİŞİKLİK İZLEME (parametre DEĞİŞTİRMEZ). Günlük RG fihristindeki başlıkları app/data/og_izleme_kurallari.php
 * desenleriyle eşler; eşleşen her düzenleme için "izleme bildirimi" üretir (başlık, bağlantı, ilgili parametreler/araçlar).
 * Yonetici bildirimi geçmişe 'incelenecek' olarak bir kez yazar (aynı bağlantı + konu yinelenmez); panelde "İncelenmesi gereken
 * düzenlemeler" bölümünde görünür, yönetici "incelendi" işaretler ve gerekiyorsa Parametre dönemlerinden elle günceller.
 */
final class RgIzleme extends RgKaynagi implements IzlemeKaynagi
{
    /** @var array<int, array{0: string, 1: string, 2: string[], 3: string[]}>|null */
    private static ?array $kurallar = null;

    public function kod(): string
    {
        return 'rg_izleme';
    }

    public function ad(): string
    {
        return 'Resmî Gazete değişiklik izleme';
    }

    public function aciklama(): string
    {
        return 'Elle güncellenen oran ve tutarları (vergi tebliğleri, harçlar, SGK, ücret tarifeleri…) etkileyebilecek Resmî Gazete düzenlemelerini bildirir. Hiçbir değeri değiştirmez; bildirim incelenip gerekirse Parametre dönemlerinden güncellenir.';
    }

    public function kategori(): string
    {
        return 'İzleme';
    }

    public function parametreler(): array
    {
        return [];
    }

    public function araclar(): array
    {
        return [];
    }

    /** @return array<int, array{0: string, 1: string, 2: string[], 3: string[]}> */
    public static function kurallar(): array
    {
        return self::$kurallar ??= (array) require APP_PATH . '/data/og_izleme_kurallari.php';
    }

    public function sorgula(Istemci $http): Sonuc
    {
        [$kayitlar, $not, $hicYok] = self::tara($http);
        if ($hicYok) {
            return Sonuc::hata('Resmî Gazete fihristi okunamadı. ' . $not);
        }
        $b = self::eslestir($kayitlar);
        return Sonuc::izleme($b, $b === [] ? 'İlgili düzenleme yok. ' . $not : $not);
    }

    /**
     * Fihrist kayıtlarını kurallarla eşler: düzenleme başına TEK bildirim (birden çok konu eşleşirse konular/parametreler birleşir).
     * @param array<int, array{baslik: string, url: string, tarih: string}> $kayitlar
     * @return array<int, array<string, mixed>>
     */
    public static function eslestir(array $kayitlar): array
    {
        $out = [];
        foreach ($kayitlar as $k) {
            $konu = [];
            $param = [];
            $arac = [];
            foreach (self::kurallar() as [$ad, $desen, $p, $a]) {
                if (preg_match('~' . str_replace('~', '\~', $desen) . '~iu', $k['baslik'])) {
                    $konu[] = $ad;
                    array_push($param, ...$p);
                    array_push($arac, ...$a);
                }
            }
            if ($konu !== [] && RgFihrist::guvenliUrl($k['url']) !== null) {
                $out[] = Sonuc::bildirim($k['baslik'], $k['url'], $k['tarih'], implode('; ', $konu), $param, $arac);
            }
        }
        return $out;
    }
}
