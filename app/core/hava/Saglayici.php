<?php
declare(strict_types=1);

namespace App\Core\Hava;

/**
 * Hava durumu sağlayıcısı: İstanbul için anlık WMO hava kodu (0–99). Ağ, biçim ya da sağlayıcı hatasında null.
 * Arayüz, sağlayıcı değişimini (ör. MET Norway) ve testte sahte sağlayıcıyı tek sınıfa indirger.
 */
interface Saglayici
{
    public function kod(): ?int;
}
