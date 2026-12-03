<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$modlar = ['zincir' => 'İskonto oranından fiyat', 'hedef' => 'Hedef fiyattan oran'];
$oranlar = App\Tools\Iskonto\Calculator::kdvOranlari();
$pct = static fn (?float $n): string => $n === null ? '—' : '%' . tl($n);
$tlx = static fn (float $n): string => tl($n) . ' TL';
$ana = '—';
if ($sonuc) {
    $ana = $in['mod'] === 'hedef' ? $pct($sonuc['gereken']) : $tlx($sonuc['net']);
}
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'Liste fiyatını') => 'liste',
    str_starts_with($hata, 'Hedef') => 'hedef',
    str_starts_with($hata, 'İskonto oranlarını'), str_starts_with($hata, 'En fazla'), str_starts_with($hata, 'En az bir'), str_starts_with($hata, 'Uygulanmış') => 'oranlar',
    str_starts_with($hata, 'KDV oranı') => 'oran',
    str_starts_with($hata, 'Tutarları') => ['liste', 'hedef'],
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="iskonto-hata"' : '';
$hedefMod = $in['mod'] === 'hedef';
?>
<div class="tool-layout" data-iskonto data-oranlar="<?= e(implode(',', $oranlar)) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="iskonto-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="iskonto-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="iskonto-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend>Hesaplama türü</legend>
      <div class="seg" role="radiogroup">
        <?php foreach ($modlar as $k => $l): ?><label><input type="radio" name="mod" value="<?= e($k) ?>" <?= $in['mod'] === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>Liste fiyatı (KDV hariç)</span>
      <span class="input-suffix"><input type="text" name="liste" inputmode="decimal" autocomplete="off" value="<?= e($in['liste']) ?>" placeholder="Örn. 10.000,00" aria-required="true"<?= $inv('liste') ?>><b>TL</b></span>
    </label>
    <label class="fld"><span data-oranlar-label><?= $hedefMod ? 'Önceden uygulanan iskontolar (isteğe bağlı)' : 'İskonto oranları' ?></span>
      <span class="input-suffix"><input type="text" name="oranlar" inputmode="decimal" autocomplete="off" value="<?= e($in['oranlar']) ?>" placeholder="Örn. 10+5+2"<?= $hedefMod ? '' : ' aria-required="true"' ?><?= $inv('oranlar') ?>><b>%</b></span>
      <small>Zincir iskontoyu artı işaretiyle ayırın: 10+5+2. Ondalık için virgül kullanın: 2,5.</small>
    </label>
    <label class="fld" data-f="hedef"><span>Hedef net fiyat (KDV hariç)</span>
      <span class="input-suffix"><input type="text" name="hedef" inputmode="decimal" autocomplete="off" value="<?= e($in['hedef']) ?>" placeholder="Örn. 8.000,00"<?= $hedefMod ? ' aria-required="true"' : '' ?><?= $inv('hedef') ?>><b>TL</b></span>
      <small data-js-hide>Yalnızca "Hedef fiyattan oran" seçiliyken kullanılır.</small>
    </label>
    <div class="fld-row">
      <fieldset>
        <legend>KDV</legend>
        <div class="seg" role="radiogroup">
          <label><input type="radio" name="kdv" value="yok" <?= $in['kdv'] === 'yok' ? 'checked' : '' ?>><span>Ekleme</span></label>
          <label><input type="radio" name="kdv" value="ekle" <?= $in['kdv'] === 'ekle' ? 'checked' : '' ?>><span>KDV ekle</span></label>
        </div>
      </fieldset>
      <label class="fld"><span>KDV oranı</span>
        <select name="oran"<?= $inv('oran') ?>>
          <?php foreach ($oranlar as $o): ?><option value="<?= $o ?>" <?= $in['oran'] === $o ? 'selected' : '' ?>>%<?= $o ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">İskontoyu hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="baslik"><?= $hedefMod ? 'Gereken iskonto oranı' : 'İskonto sonrası tutar' ?></span><b data-o="ana"><?= e($ana) ?></b></div>
    <table class="tbl" id="isk-sonuc">
      <caption class="sr-only">İskonto hesaplama sonucu</caption>
      <tbody>
        <tr><td>Liste fiyatı</td><td class="r" data-o="liste"><?= $sonuc ? $tlx($sonuc['liste']) : '—' ?></td></tr>
        <tr><td>Toplam iskonto tutarı</td><td class="r" data-o="iskonto"><?= $sonuc ? $tlx($sonuc['iskonto']) : '—' ?></td></tr>
        <tr><td>Toplam etkin iskonto oranı</td><td class="r" data-o="etkin"><?= $sonuc ? $pct($sonuc['etkin']) : '—' ?></td></tr>
        <tr class="total"><td>İskonto sonrası tutar (KDV hariç)</td><td class="r" data-o="net"><?= $sonuc ? $tlx($sonuc['net']) : '—' ?></td></tr>
        <tr><td>KDV (<span data-o="oran"><?= $in['kdv'] === 'ekle' ? '%' . (int) $in['oran'] : 'eklenmedi' ?></span>)</td><td class="r" data-o="kdv"><?= $sonuc ? $tlx($sonuc['kdv']) : '—' ?></td></tr>
        <tr><td>KDV dahil tutar</td><td class="r" data-o="kdvDahil"><?= $sonuc ? $tlx($sonuc['kdvDahil']) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#isk-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Zincir iskontoda her oran bir önceki iskontodan kalan tutara uygulanır; oranlar toplanmaz. KDV, iskonto düşüldükten sonraki tutar üzerinden hesaplanır (KDV Kanunu md. 25/a).</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $sonuc ? '' : ' hidden' ?>>
  <h2>İskonto adımları</h2>
  <div class="table-wrap" tabindex="0" aria-label="İskonto adımları, yatay kaydırılabilir">
    <table class="tbl" id="isk-adim">
      <thead><tr><th scope="col">Adım</th><th scope="col" class="r">Oran</th><th scope="col" class="r">İskonto tutarı</th><th scope="col" class="r">Kalan tutar</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($sonuc['adimlar'] ?? [] as $i => $a): ?>
          <tr><td><?= $i + 1 ?></td><td class="r"><?= e($pct($a['oran'])) ?></td><td class="r"><?= tl($a['iskonto']) ?></td><td class="r"><?= tl($a['kalan']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('iskonto') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/iskonto.js')) ?>" defer></script>
<?php $this->end(); ?>
