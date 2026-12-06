<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Beyanname takvimi kaydına (takvim tablosu) değişiklik ÖNEREBİLEN kaynak (OG v2 T3; ör. GİB vergi takvimi). Yalnız bu arayüzü
 * uygulayan kaynakların Sonuc::takvimKaydi değişiklikleri Dogrulayici'dan geçer; diğer kaynaklarınki biçim hatasıdır (karantina).
 * Takvim değişiklikleri hiçbir zaman otomatik uygulanmaz: kaynak otomatikUygunMu() false döndürmeli (yön asimetrisi: yanlış bir
 * uzatma kullanıcıya süre kaçırtır; docs/arastirma/otomatik-guncelleme/takvim-analizi.md "Eleştiri").
 */
interface TakvimKaynagi extends Kaynak
{
}
