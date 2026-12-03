<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$seg = static function (string $name, array $opts, string $cur): string {
    $h = '<div class="seg" role="radiogroup">';
    foreach ($opts as $v => $l) {
        $h .= '<label><input type="radio" name="' . e($name) . '" value="' . e($v) . '"' . ($cur === $v ? ' checked' : '') . '><span>' . e($l) . '</span></label>';
    }
    return $h . '</div>';
};
?>
<div class="tool-layout" data-yaziyla>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="yaziyla-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="yaziyla-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Tutar</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" maxlength="40" value="<?= e($in['tutar']) ?>" placeholder="Örn. 1.234,50"<?= $hata ? ' aria-invalid="true" aria-describedby="yaziyla-hata"' : '' ?>><b>TL</b></span>
      <small>Binlik ayırıcı nokta, kuruş için virgül. Kuruş için virgül kullanın; 12.50 gibi girişler 12,50 olarak, 12.500 ise on iki bin beş yüz olarak okunur. En fazla 999 trilyon TL.</small>
    </label>
    <fieldset>
      <legend class="yz-legend">Yazım</legend>
      <?= $seg('yazim', ['ayrik' => 'Ayrık', 'bitisik' => 'Birleşik'], $in['yazim']) ?>
    </fieldset>
    <fieldset>
      <legend class="yz-legend">Harf</legend>
      <?= $seg('harf', ['normal' => 'Normal', 'buyuk' => 'BÜYÜK'], $in['harf']) ?>
    </fieldset>
    <fieldset>
      <legend class="yz-legend">Para birimi</legend>
      <?= $seg('birim', ['uzun' => 'Türk lirası / kuruş', 'kisa' => 'TL / Kr.'], $in['birim']) ?>
    </fieldset>
    <label class="check"><input type="checkbox" name="yalniz" value="1" <?= $in['yalniz'] ? 'checked' : '' ?>> Başına "Yalnız" ekle</label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Yazıya çevir</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Rakamla</span><b data-o-rakam><?= $rakam !== null ? e($rakam) : '—' ?></b></div>
    <p class="yz-out" id="yz-sonuc" data-o-yazi><?= $sonuc !== null ? e($sonuc) : 'Tutar girdiğinizde yazıyla karşılığı burada görünür.' ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-yazi hidden>Yazıyı kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Yazım TDK kurallarına göredir: sayılar ayrı yazılır, 1.000 "bin" olarak okunur. Birleşik yazım, faturada ve çekte tutarın sonradan değiştirilmesini zorlaştırmak için kelimeleri boşluksuz birleştirir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/tools/yaziyla.js')) ?>" defer></script>
<?php $this->end(); ?>
