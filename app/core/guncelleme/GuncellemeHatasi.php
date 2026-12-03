<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/** Yonetici işlemlerinin kullanıcıya gösterilecek hatası; kod HTTP durumudur (404 kayıt yok, 409 çakışma/kilit, 422 geçersiz). */
final class GuncellemeHatasi extends \RuntimeException
{
}
