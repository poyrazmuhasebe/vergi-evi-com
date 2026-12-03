<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Tapuharci\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="tapuharci-hata"' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl(Num::round2($n)) . ' TL';
$binde = Num::format($p['binde']);
?>
<div class="tool-layout" data-tapuharci>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="tapuharci-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="tapuharci-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Satış bedeli (beyan edilecek gerçek bedel)</span>
      <span class="input-suffix"><input type="text" name="bedel" inputmode="decimal" autocomplete="off" value="<?= e($in['bedel']) ?>" placeholder="Örn. 3.000.000,00" aria-required="true"<?= $inv('bedel') ?>><b>TL</b></span>
    </label>
    <label class="fld"><span>Emlak vergisi değeri (isteğe bağlı)</span>
      <span class="input-suffix"><input type="text" name="evd" inputmode="decimal" autocomplete="off" value="<?= e($in['evd']) ?>" placeholder="Belediyeden öğrenilir"<?= $inv('evd') ?>><b>TL</b></span>
      <small>Satılan taşınmazın (hisseli satışta satılan payın) cari yıl emlak vergisi değeri. Bedel bu değerden düşükse harç bu değer üzerinden alınır.</small>
    </label>
    <label class="fld"><span>Döner sermaye yöresel katsayısı (isteğe bağlı)</span>
      <input type="text" name="katsayi" inputmode="decimal" autocomplete="off" value="<?= e($in['katsayi']) ?>" placeholder="Örn. 1,00"<?= $inv('katsayi') ?>>
      <small>İşlemin yapılacağı tapu müdürlüğünün katsayısı (resmî liste yayımlanmaz; tapu müdürlüğünden öğrenin). Döner sermaye = <?= e(tl($p['gosterge'])) ?>&nbsp;TL × katsayı. Boş bırakılırsa yalnız harç hesaplanır.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Tapu masrafını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam tapu harcı (alıcı + satıcı)</span><b data-o="harc"><?= $tlx($s['harc'] ?? null) ?></b></div>
    <table class="tbl" id="tapuharci-sonuc">
      <caption class="sr-only">Tapu harcı hesaplama sonucu</caption>
      <tbody>
        <tr><td>Harç matrahı</td><td class="r" data-o="matrah"><?= $tlx($s['matrah'] ?? null) ?></td></tr>
        <tr><td>Alıcı tapu harcı (binde <?= e($binde) ?>)</td><td class="r" data-o="alici"><?= $tlx($s['alici'] ?? null) ?></td></tr>
        <tr><td>Satıcı tapu harcı (binde <?= e($binde) ?>)</td><td class="r" data-o="satici"><?= $tlx($s['satici'] ?? null) ?></td></tr>
        <tr><td>Döner sermaye ücreti</td><td class="r" data-o="doner"><?= $s && $s['doner'] !== null ? $tlx($s['doner']) : '—' ?></td></tr>
        <tr><td>Alıcının ödeyeceği (harç + döner sermaye)</td><td class="r" data-o="aliciToplam"><?= $tlx($s['aliciToplam'] ?? null) ?></td></tr>
        <tr class="total"><td>Toplam tapu masrafı</td><td class="r" data-o="toplam"><?= $tlx($s['toplam'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#tapuharci-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-warning" data-o="evdUyari"<?= $s && $s['evdEsas'] ? '' : ' hidden' ?>>Beyan edilen bedel emlak vergisi değerinden düşük olduğu için harç emlak vergisi değeri üzerinden hesaplandı.</div>
    <p class="result-note">Parametreler: alıcı ve satıcı için ayrı ayrı binde <?= e($binde) ?> tapu harcı; döner sermaye göstergesi <?= e(tl($p['gosterge'])) ?>&nbsp;TL. Gerçek bedelden düşük beyanda aradaki harç farkı bir kat vergi ziyaı cezasıyla birlikte alınır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(array_values(Calculator::ANAHTAR)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="tapuharci-js"><?= json_encode(['VARSAYILAN' => Calculator::VARSAYILAN, 'ANAHTAR' => Calculator::ANAHTAR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('tapuharci') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/tapuharci.js')) ?>" defer></script>
<?php $this->end(); ?>
