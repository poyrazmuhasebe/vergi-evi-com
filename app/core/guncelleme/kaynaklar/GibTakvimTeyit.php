<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\TakvimKaynagi;

/**
 * GİB takvimiyle TARİHİ BİREBİR tutan kayıtlardan "GİB takvimi yayımlanınca teyit edilmelidir." ibaresini kaldırır (karar 2026-12-05:
 * otomatik; tarih değişmez). gib_takvim ile aynı GİB yanıtını kullanır (GibVergiTakvimi::analiz; aynı koşuda ek istek yok) ama ayrı
 * kaynak koduyla çalışır: değişiklikleri ayrı geçmiş kaydında durur, süre uzatımı önerilerinden bağımsız onaylanır/geri alınır.
 * Otomatik uygulama hattı: Dogrulayici yalnız "tarih ve dayanak aynı, açıklamadan yalnız ibare kalkıyor" değişikliğini güvenli bırakır;
 * gölge (duman) ve Profiller ('takvim') denetiminden geçer; uygulanınca "bilgi" notu düşer. Kaynak ayarı otomatik_uygula=0 ise öneri olur.
 */
final class GibTakvimTeyit implements TakvimKaynagi
{
    public const KOD = 'gib_takvim_teyit';

    public function __construct(private ?string $bugun = null)
    {
    }

    public function kod(): string
    {
        return self::KOD;
    }

    public function ad(): string
    {
        return 'GİB takvimi teyit ibaresi';
    }

    public function aciklama(): string
    {
        return 'GİB vergi takvimiyle son günü birebir tutan kayıtlardan "teyit edilmeli" ibaresini kaldırır. Tarih değiştirmez; tarih farkları GİB vergi takvimi karşılaştırması kaynağında öneri ya da not olur.';
    }

    public function kategori(): string
    {
        return 'Takvim';
    }

    public function siklik(): string
    {
        return 'günlük';
    }

    public function kaynakUrl(): string
    {
        return GibVergiTakvimi::SAYFA_URL;
    }

    public function parametreler(): array
    {
        return [];
    }

    public function araclar(): array
    {
        return [];
    }

    public function otomatikUygunMu(): bool
    {
        return true; // yalnız tarih değişmeyen ibare kaldırma; Dogrulayici başka her değişikliği güvensiz yapar
    }

    public function sorgula(Istemci $http): Sonuc
    {
        $a = GibVergiTakvimi::analiz($http, (new GibVergiTakvimi($this->bugun))->bugunu());
        if ($a instanceof Sonuc) {
            return $a;
        }
        $d = $a['karsilastirma']['teyit_degisiklikler'];
        return Sonuc::veriler($d, $d === [] ? 'Teyit ibaresi kaldırılacak kayıt yok.' : count($d) . ' kayıt GİB takvimiyle birebir tutuyor; teyit ibaresi kaldırılacak.');
    }
}
