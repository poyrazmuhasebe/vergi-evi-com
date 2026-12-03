<?php
/**
 * Site arama kutusu — tüm genel arama kutularının (üst menü masaüstü/mobil, ana sayfa, /arama, /araclar, 404) TEK kaynağı.
 * JS kapalıyken form /arama?q=… adresine gönderilir; assets/js/search.js gruplu öneri listesini bağlar (data-suggest, data-kisisel).
 * Değişkenler (hepsi isteğe bağlı): $sinif (ek form sınıfları), $ornek (placeholder), $deger (girdi değeri), $odak (autofocus),
 * $simgeli (Ara düğmesinde büyüteç), $kapat (üst panelin kapat düğmesi).
 */
$sinif = isset($sinif) && $sinif !== '' ? ' ' . $sinif : '';
$ornek = $ornek ?? 'Ara: araç, oran, takvim, kod…';
?>
<form class="search-form<?= e($sinif) ?>" action="<?= e(path('/arama')) ?>" data-suggest="<?= e(path('/arama/oneri')) ?>" data-kisisel="<?= e(App\Core\AramaSunum::kisiselJson()) ?>" role="search">
  <input type="search" name="q" value="<?= e((string) ($deger ?? '')) ?>" placeholder="<?= e($ornek) ?>" aria-label="Sitede ara" maxlength="<?= App\Core\Search::MAX_QUERY ?>"<?= !empty($odak) ? ' autofocus' : '' ?>>
  <button class="btn btn-primary" type="submit"><?= !empty($simgeli) ? icon('search') . ' ' : '' ?>Ara</button><?php if (!empty($kapat)): ?><button class="icon-btn" type="button" data-search-close aria-label="Aramayı kapat"><?= icon('close') ?></button><?php endif; ?>
</form>
