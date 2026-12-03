<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Kambiyo\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="kambiyo-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$gizle = static fn (string $kip): string => $in['kip'] === $kip ? '' : ' hidden';
$boz = $in['yon'] === 'bozdurma';
$binde = $params['kambiyo_bsmv_binde'];
?>
<div class="tool-layout" data-kambiyo>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kambiyo-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kambiyo-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="kb-yon-lbl">İşlem</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kb-yon-lbl">
        <label><input type="radio" name="yon" value="alis"<?= $chk('yon', 'alis') ?>><span>Döviz alıyorum</span></label>
        <label><input type="radio" name="yon" value="bozdurma"<?= $chk('yon', 'bozdurma') ?>><span>Döviz bozduruyorum</span></label>
      </div>
    </fieldset>
    <fieldset>
      <legend id="kb-kip-lbl">Hesap türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kb-kip-lbl">
        <label><input type="radio" name="kip" value="miktar"<?= $chk('kip', 'miktar') ?>><span>Döviz miktarından</span></label>
        <label><input type="radio" name="kip" value="butce"<?= $chk('kip', 'butce') ?>><span>TL bütçeden</span></label>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld" data-only="miktar"<?= $gizle('miktar') ?>><span>Döviz miktarı</span>
        <input type="text" name="miktar" inputmode="decimal" autocomplete="off" value="<?= e($in['miktar']) ?>" placeholder="Örn. 1.000" aria-required="true"<?= $inv('miktar') ?>>
        <small>USD, EUR, GBP ya da gram altın (depo hesabı).</small>
      </label>
      <label class="fld" data-only="butce"<?= $gizle('butce') ?>><span>TL bütçe (vergi dahil)</span>
        <span class="input-suffix"><input type="text" name="butce" inputmode="decimal" autocomplete="off" value="<?= e($in['butce']) ?>" placeholder="Örn. 100.000" aria-required="true"<?= $inv('butce') ?>><b>TL</b></span>
      </label>
      <label class="fld"><span>Bankanın döviz satış kuru</span>
        <span class="input-suffix"><input type="text" name="kur" inputmode="decimal" autocomplete="off" value="<?= e($in['kur']) ?>" placeholder="Örn. 42,5000" aria-required="true"<?= $inv('kur') ?>><b>TL</b></span>
        <small>Bankanın size uyguladığı satış kuru; araç kur çekmez.</small>
      </label>
    </div>
    <label class="fld"><span>Alıcı</span>
      <select name="alici">
        <?php foreach (Calculator::ALICILAR as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['alici'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
      <small>Sıfır oran için belge şartını banka arar.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Kambiyo vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="toplam_etiket"><?= $boz ? 'Hesabınıza geçecek tutar' : 'Ödenecek toplam' ?></span><b data-o="toplam"><?= $tlx($r['toplam'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl">
        <caption class="sr-only">Kambiyo vergisi dökümü</caption>
        <tbody>
          <tr><td>Döviz miktarı</td><td class="r" data-o="doviz"><?= $r ? e(tl($r['doviz'])) : '—' ?></td></tr>
          <tr><td>Döviz tutarı (TL)</td><td class="r" data-o="satis_tutari"><?= $tlx($r['satis_tutari'] ?? null) ?></td></tr>
          <tr><td>Kambiyo BSMV'si (<span data-o="vergi_binde">binde <?= e(Num::format($r['vergi_binde'] ?? $binde)) ?></span>)</td><td class="r" data-o="bsmv"><?= $tlx($r['bsmv'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam</td><td class="r" data-o="toplam2"><?= $tlx($r['toplam'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="alert alert-warning"><strong>Bilgilendirme amaçlıdır.</strong> Vergiyi banka hesaplar ve beyan eder; kur makası ve banka masrafları hesaba katılmaz.</p>
    <p class="result-note"><?= e((string) App\Core\Tax::period()) ?> parametresi: kambiyo BSMV oranı binde <?= e(Num::format($binde)) ?> (döviz satış tutarı üzerinden).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kambiyo') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kambiyo.js')) ?>" defer></script>
<?php $this->end(); ?>
