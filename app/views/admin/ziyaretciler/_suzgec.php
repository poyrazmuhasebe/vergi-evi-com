<?php
/**
 * Trafik süzgeci (özet, canlı, dönem): varsayılan yalnız insan; şüpheli ve iç trafik (yönetici) anahtarla eklenir. GET formu, JS gerekmez.
 * Değişkenler: $suzgec (ZiyaretcilerController::suzgec), $gizli (korunacak diğer sorgu parametreleri: ad => değer),
 * isteğe bağlı $sayilar ([2 => şüpheli, 3 => iç] ziyaret sayısı; etikette gösterilir).
 */
$gizli ??= [];
$sayilar ??= [];
$sayiEk = static fn (int $k): string => isset($sayilar[$k]) ? ' (' . number_format((int) $sayilar[$k], 0, ',', '.') . ' ziyaret)' : '';
?>
<form method="get" class="liste-suzgec zy-suzgec" aria-label="Trafik süzgeci">
  <?php foreach ($gizli as $ad => $deger): ?><input type="hidden" name="<?= e((string) $ad) ?>" value="<?= e((string) $deger) ?>"><?php endforeach; ?>
  <label class="check"><input type="checkbox" name="supheli" value="1"<?= $suzgec['supheli'] ? ' checked' : '' ?>> <span>Şüpheliyi göster<?= e($sayiEk(2)) ?></span></label>
  <label class="check"><input type="checkbox" name="ic" value="1"<?= $suzgec['ic'] ? ' checked' : '' ?>> <span>İç trafiği (yönetici) göster<?= e($sayiEk(3)) ?></span></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost btn-sm" type="submit">Uygula</button></div>
</form>
