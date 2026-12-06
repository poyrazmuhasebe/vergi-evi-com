<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Not kalıcılaştırma hedefi (OG v2 İP-3): varsayılan uygulama NotDeposu (guncelleme_not + storage/logs/guncelleme-notlari.log); bu arayüzü
 * uygulayan başka bir hedef Notlar::hedef(...) ile takılabilir (testler). Kalıcı ayrıntı ayrıca guncelleme_gecmis satırında
 * (durum karantina + JSON karantina/golge) durur.
 */
interface NotHedefi
{
    /**
     * @param array{onem: string, tur: string, kod: ?string, gecmis_id: ?int, baslik: string, ayrinti: array, zaman: string, kosu?: string} $not
     *        baslik kodun kalıbından üretilmiştir (düz metin); kaynaktan gelen metin yalnız ayrinti'dadır — görünümde e() ile basılmalı.
     */
    public function yaz(array $not): void;
}
