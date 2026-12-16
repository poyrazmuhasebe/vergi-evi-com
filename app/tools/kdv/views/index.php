<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc ?? ['matrah' => 0, 'kdv' => 0, 'toplam' => 0];
?>
<div class="tool-layout" data-kdv>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <fieldset>
      <legend>Girdiğiniz tutar</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="tip" value="haric" <?= $tip === 'haric' ? 'checked' : '' ?>><span>KDV hariç</span></label>
        <label><input type="radio" name="tip" value="dahil" <?= $tip === 'dahil' ? 'checked' : '' ?>><span>KDV dahil</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Tutar</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($tutarRaw) ?>" placeholder="Örn. 10.000,00" aria-describedby="tutar-help"<?= $hata ? ' aria-invalid="true"' : '' ?>><b>TL</b></span>
      <small id="tutar-help"><?= $hata ? e($hata) : 'Binlik ayırıcı nokta, ondalık virgül: 1.250,50' ?></small>
    </label>
    <fieldset>
      <legend>KDV oranı</legend>
      <div class="seg" role="radiogroup">
        <?php foreach ($oranlar as $o): ?><label><input type="radio" name="oran" value="<?= $o ?>" <?= $oran === $o ? 'checked' : '' ?>><span>%<?= $o ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">KDV'yi hesapla</button>
  </form>
  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Genel toplam (KDV dahil)</span><b data-out="toplam"><?= $sonuc === null ? '—' : tl($v['toplam']) . '&nbsp;TL' ?></b></div>
    <table class="tbl" id="kdv-sonuc">
      <caption class="sr-only">KDV hesaplama sonucu</caption>
      <tbody>
        <tr><td>Matrah (KDV hariç)</td><td class="r" data-out="matrah"><?= $sonuc === null ? '—' : tl($v['matrah']) . '&nbsp;TL' ?></td></tr>
        <tr><td>KDV (<span data-out="oran">%<?= (int) $oran ?></span>)</td><td class="r" data-out="kdv"><?= $sonuc === null ? '—' : tl($v['kdv']) . '&nbsp;TL' ?></td></tr>
        <tr class="total"><td>Genel toplam</td><td class="r" data-out="toplam2"><?= $sonuc === null ? '—' : tl($v['toplam']) . '&nbsp;TL' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kdv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Oranlar: genel oran %20, indirimli oranlar %10 ve %1 (3065 sayılı KDV Kanunu md. 28 ve ilgili Cumhurbaşkanı Kararı).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<?= App\Core\Formul\Arac::istemciBlogu('kdv') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kdv.js')) ?>" defer></script>
<?php $this->end(); ?>
