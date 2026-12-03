<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * Formül dilinin sözdizimi / tanım / çalışma hatası (ör. "Konum 7: Sıfıra bölme."). Mesajlar Türkçedir ve
 * assets/js/formul.js ile karakteri karakterine aynıdır (ortak test vektörleri: dev/tests/formul-vektorler.json).
 * Bu hata yönetici formülündeki bir kusuru gösterir; araçlar bu durumda koddaki yedek hesaba döner.
 */
class Hata extends \RuntimeException
{
}
