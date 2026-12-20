<?php
/**
 * @var array $t
 * @var bool $ikon Simge kutusu yalnız ana sayfanın öne çıkan kartlarında; uzun listelerde aynı simgeler tekrar edip ayırt etmiyor.
 * @var bool $karo Ana sayfa "Sık kullanılan araçlar": fotoğrafın kartın zemini olduğu basık karo, alttan koyulaşan örtü üstünde araç adı
 *                 (media arac-kapak-<slug>). Kaydı olmayan araç aynı boyda düz koyu zemin ve simgeyle: karışık listede hiza bozulmaz.
 *                 Açıklama sayfada kalır (arama motoru), karoda gizlenir.
 */
$ikon = !empty($ikon);
$karo = !empty($karo);
$karoKey = 'arac-kapak-' . $t['slug'];
$karoFoto = $karo && App\Core\Media::find($karoKey) !== null;
?>
<a class="tcard<?= $karo ? ' tcard-karo' . ($karoFoto ? '' : ' tcard-karo-simge') : '' ?>" href="<?= e(path('/araclar/' . $t['slug'])) ?>">
  <?php if ($karoFoto): ?><?= App\Core\Media::imgSrcset($karoKey, [440, 880], ['alt' => '', 'class' => 'tcard-karo-foto',
    'sizes' => '(min-width:1536px) 429px, (min-width:1280px) 389px, (min-width:768px) calc((100vw - 96px) / 3), calc(50vw - 26px)']) ?>
  <?php elseif ($karo || $ikon): ?><span class="ico-box"><?= icon($t['icon'] ?: 'calc') ?></span><?php endif; ?>
  <span<?= $karo ? ' class="tcard-karo-metin"' : '' ?>>
    <?php if ($karo && preg_match('/^(.+) (Hesaplama)$/u', (string) $t['name'], $ad)): ?>
    <h3><?= e($ad[1]) ?><span class="tcard-karo-ek"> <?= e($ad[2]) ?></span></h3>
    <?php else: ?>
    <h3><?= e($t['name']) ?></h3>
    <?php endif; ?>
    <p><?= e($t['short_desc']) ?></p>
    <?php if ($t['status'] === 'planned'): ?><span class="badge">Hazırlanıyor</span><?php elseif ($t['status'] === 'beta'): ?><span class="badge badge-beta">Beta</span><?php endif; ?>
  </span>
</a>
