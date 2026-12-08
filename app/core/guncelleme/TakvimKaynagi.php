<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Beyanname takvimi kaydına (takvim tablosu) değişiklik ÖNEREBİLEN kaynak (ör. GİB vergi takvimi). Yalnız bu arayüzü
 * uygulayan kaynakların Sonuc::takvimKaydi değişiklikleri Dogrulayici'dan geçer; diğer kaynaklarınki biçim hatasıdır (karantina).
 * Takvim değişiklikleri hiçbir zaman otomatik uygulanmaz: kaynak otomatikUygunMu() false döndürmeli (yön asimetrisi: yanlış bir
 * uzatma kullanıcıya süre kaçırtır).
 */
interface TakvimKaynagi extends Kaynak
{
}
