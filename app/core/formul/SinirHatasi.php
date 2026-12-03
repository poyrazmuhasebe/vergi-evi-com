<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * Girdinin büyüklüğünden kaynaklanan, beklenen sınır dışı durum: ara sonuç |x| > 1e18 / sonsuz, tarih 1900–2200 dışında.
 * Formül kusuru değildir (kod bu girdileri kabul edebilir): araç sessizce koddaki hesaba düşer, günlüğe yazılmaz.
 * Mesaj ve davranış Hata ile aynıdır (JS'te ayrı sınıf yok; yalnız günlükleme farkı).
 */
final class SinirHatasi extends Hata
{
}
