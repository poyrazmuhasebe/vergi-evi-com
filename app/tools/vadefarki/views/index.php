<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$oranlar = App\Tools\Vadefarki\Calculator::kdvOranlari();
$tlx = static fn (float $n): string => tl($n) . ' TL';
$tarihli = $in['sure'] === 'tarih';
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'Tutarı') => 'tutar',
    str_starts_with($hata, 'Vade farkı oranını') => 'oran',
    str_starts_with($hata, 'Gün sayısını') => 'gun',
    str_starts_with($hata, 'Vade tarihini') => 'vade',
    str_starts_with($hata, 'Ödeme tarihi') => 'odeme',
    str_starts_with($hata, 'KDV oranı') => 'kdvoran',
    str_starts_with($hata, 'Tutar ve oranı') => ['tutar', 'oran'],
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="vadefarki-hata"' : '';
$seg = static function (string $name, array $opts, string $cur, string $legend): string {
    $h = '<fieldset><legend>' . e($legend) . '</legend><div class="seg" role="radiogroup">';
    foreach ($opts as $v => $l) {
        $h .= '<label><input type="radio" name="' . e($name) . '" value="' . e($v) . '"' . ($cur === $v ? ' checked' : '') . '><span>' . e($l) . '</span></label>';
    }
    return $h . '</div></fieldset>';
};
?>
<div class="tool-layout" data-vadefarki data-oranlar="<?= e(implode(',', $oranlar)) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="vadefarki-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="vadefarki-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="vadefarki-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Vade farkı hesaplanacak tutar</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 100.000,00" aria-required="true"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Genellikle vadesinde ödenmeyen fatura veya taksit tutarı (KDV dahil alacak).</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Vade farkı oranı</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 4" aria-required="true"<?= $inv('oran') ?>><b>%</b></span>
      </label>
      <?= $seg('tip', ['aylik' => 'Aylık', 'yillik' => 'Yıllık'], $in['tip'], 'Oran dönemi') ?>
    </div>
    <?= $seg('sure', ['gun' => 'Gün sayısı', 'tarih' => 'Vade ve ödeme tarihi'], $in['sure'], 'Süre') ?>
    <label class="fld" data-f="gun"><span>Gün sayısı</span>
      <input type="text" name="gun" inputmode="numeric" autocomplete="off" value="<?= e($in['gun']) ?>" placeholder="Örn. 45"<?= $tarihli ? '' : ' aria-required="true"' ?><?= $inv('gun') ?>>
      <small data-js-hide>"Gün sayısı" seçiliyse kullanılır.</small>
    </label>
    <div class="fld-row" data-f="tarih">
      <label class="fld"><span>Vade tarihi</span>
        <input type="date" name="vade" value="<?= e($in['vade']) ?>"<?= $tarihli ? ' aria-required="true"' : '' ?><?= $inv('vade') ?>></label>
      <label class="fld"><span>Ödeme tarihi</span>
        <input type="date" name="odeme" value="<?= e($in['odeme']) ?>"<?= $tarihli ? ' aria-required="true"' : '' ?><?= $inv('odeme') ?>></label>
    </div>
    <div class="fld-row">
      <?= $seg('kdv', ['ekle' => 'KDV ekle', 'dahil' => 'KDV dahil'], $in['kdv'], 'Hesaplanan vade farkı') ?>
      <label class="fld"><span>KDV oranı (malın oranı)</span>
        <select name="kdvoran"<?= $inv('kdvoran') ?>>
          <?php foreach ($oranlar as $o): ?><option value="<?= $o ?>" <?= $in['kdvoran'] === $o ? 'selected' : '' ?>>%<?= $o ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Vade farkını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Vade farkı faturası toplamı (KDV dahil)</span><b data-o="fatura"><?= $sonuc ? $tlx($sonuc['fatura']) : '—' ?></b></div>
    <table class="tbl" id="vf-sonuc">
      <caption class="sr-only">Vade farkı hesaplama sonucu</caption>
      <tbody>
        <tr><td>Gün sayısı</td><td class="r" data-o="gun"><?= $sonuc ? (int) $sonuc['gun'] . ' gün' : '—' ?></td></tr>
        <tr><td>Dönem için uygulanan oran</td><td class="r" data-o="donem"><?= $sonuc ? '%' . tl($sonuc['donemOrani']) : '—' ?></td></tr>
        <tr><td>Hesaplanan vade farkı</td><td class="r" data-o="vf"><?= $sonuc ? $tlx($sonuc['vf']) : '—' ?></td></tr>
        <tr><td>Fatura matrahı (KDV hariç)</td><td class="r" data-o="matrah"><?= $sonuc ? $tlx($sonuc['matrah']) : '—' ?></td></tr>
        <tr><td>KDV (<span data-o="kdvoran">%<?= (int) $in['kdvoran'] ?></span>)</td><td class="r" data-o="kdv"><?= $sonuc ? $tlx($sonuc['kdv']) : '—' ?></td></tr>
        <tr class="total"><td>Vade farkı faturası toplamı</td><td class="r" data-o="fatura2"><?= $sonuc ? $tlx($sonuc['fatura']) : '—' ?></td></tr>
        <tr><td>Asıl tutar + vade farkı faturası</td><td class="r" data-o="toplam"><?= $sonuc ? $tlx($sonuc['toplam']) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#vf-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Vade farkı = tutar × oran × gün / 30 (aylık oran) veya / 365 (yıllık oran), basit faiz. Vade farkı KDV matrahına dahildir (KDV Kanunu md. 24/c) ve asıl mal veya hizmetin KDV oranıyla vergilendirilir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('vadefarki') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/vadefarki.js')) ?>" defer></script>
<?php $this->end(); ?>
