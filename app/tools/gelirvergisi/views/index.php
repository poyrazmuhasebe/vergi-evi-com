<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
$aralik = static fn (array $d): string => $d['ust'] === null ? tl($d['alt'], 0) . ' TL üzeri' : tl($d['alt'], 0) . ' – ' . tl($d['ust'], 0) . ' TL';
$tarifeAd = ['ucret' => 'Ücret gelirleri', 'diger' => 'Ücret dışı gelirler'];
?>
<div class="tool-layout" data-gv>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="gelirvergisi-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="gelirvergisi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend>Gelir türü (tarife)</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="tarife" value="ucret" <?= $in['tarife'] === 'ucret' ? 'checked' : '' ?>><span>Ücret</span></label>
        <label><input type="radio" name="tarife" value="diger" <?= $in['tarife'] === 'diger' ? 'checked' : '' ?>><span>Ücret dışı</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Yıllık vergi matrahı</span>
      <span class="input-suffix"><input type="text" name="matrah" inputmode="decimal" autocomplete="off" value="<?= e($in['matrah']) ?>" placeholder="Örn. 750.000,00"<?= $hata ? ' aria-invalid="true" aria-describedby="gelirvergisi-hata"' : '' ?>><b>TL</b></span>
      <small>İndirim ve istisnalar düşüldükten sonraki <?= e($yil) ?> yılı matrahı.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Gelir vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Hesaplanan gelir vergisi</span><b data-o="vergi"><?= $v ? tl($v['vergi']) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="gv-sonuc">
      <caption class="sr-only">Gelir vergisi özeti</caption>
      <tbody>
        <tr><td>Vergi matrahı</td><td class="r" data-o="matrah"><?= $v ? tl($v['matrah']) . ' TL' : '—' ?></td></tr>
        <tr><td>Gelir vergisi</td><td class="r" data-o="vergi2"><?= $v ? tl($v['vergi']) . ' TL' : '—' ?></td></tr>
        <tr><td>Vergi sonrası tutar</td><td class="r" data-o="net"><?= $v ? tl($v['net']) . ' TL' : '—' ?></td></tr>
        <tr><td>Efektif (ortalama) oran</td><td class="r" data-o="efektif"><?= $v ? '%' . tl($v['efektif']) : '—' ?></td></tr>
        <tr class="total"><td>Marjinal oran (son dilim)</td><td class="r" data-o="marjinal"><?= $v ? '%' . tl($v['marjinal'], 0) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#gv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($yil) ?> parametreleri: <span data-o-tarife><?= e($tarifeAd[$in['tarife']]) ?></span> tarifesi (GVK md. 103). Gösterimde kuruşa yuvarlanır.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap <?= $v ? '' : 'hidden' ?>>
  <h2>Dilim dilim döküm</h2>
  <div class="table-wrap" tabindex="0" aria-label="Dilim dökümü, yatay kaydırılabilir">
    <table class="tbl" id="gv-dilim">
      <thead><tr><th scope="col">Dilim</th><th scope="col">Gelir aralığı</th><th scope="col" class="r">Oran</th><th scope="col" class="r">Dilimdeki tutar</th><th scope="col" class="r">Dilim vergisi</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($v['dilimler'] ?? [] as $d): ?>
          <tr><td><?= (int) $d['no'] ?></td><td><?= e($aralik($d)) ?></td><td class="r">%<?= tl($d['oran'], 0) ?></td><td class="r"><?= tl($d['tutar']) ?></td><td class="r"><?= tl($d['vergi']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($v): ?><tr class="total"><td colspan="3">Toplam</td><td class="r"><?= tl($v['matrah']) ?></td><td class="r"><?= tl($v['vergi']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('gelirvergisi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/gelirvergisi.js')) ?>" defer></script>
<?php $this->end(); ?>
