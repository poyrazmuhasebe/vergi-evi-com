<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Sermayeartirimi\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="sermayeartirimi-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$p = $params;
$para = static fn (string $ad, string $etiket, string $ph = '0') => '<label class="fld"><span>' . e($etiket) . '</span><span class="input-suffix"><input type="text" name="' . e($ad)
    . '" inputmode="decimal" autocomplete="off" value="' . e($in[$ad]) . '" placeholder="' . e($ph) . '"' . $inv($ad) . '><b>TL</b></span></label>';
?>
<div class="tool-layout" data-sermayeartirimi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="sermayeartirimi-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="sermayeartirimi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="sa-sirket-lbl">Şirket türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="sa-sirket-lbl">
        <?php foreach (Calculator::SIRKETLER as $k => $ad): ?><label><input type="radio" name="sirket" value="<?= e($k) ?>"<?= $chk('sirket', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <div class="fld-row">
      <?= $para('mevcut', 'Mevcut (tescilli) sermaye', 'Örn. 10.000') ?>
      <?= $para('yeni', 'Yeni sermaye', 'Örn. 50.000') ?>
    </div>
    <fieldset>
      <legend id="sa-artirim-lbl">Artırım türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="sa-artirim-lbl">
        <?php foreach (Calculator::ARTIRIMLAR as $k => $ad): ?><label><input type="radio" name="artirim" value="<?= e($k) ?>"<?= $chk('artirim', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <div data-karma<?= $in['artirim'] === 'karma' ? '' : ' hidden' ?>>
      <?= $para('nakdi', 'Nakit taahhüt edilen kısım', 'Örn. 20.000') ?>
    </div>
    <details class="adv"<?= ($in['oda'] . $in['ilan'] . $in['noter'] . $in['diger']) !== '' ? ' open' : '' ?>>
      <summary>Oda, ilan ve noter ücretleri (isteğe bağlı)</summary>
      <p class="muted">Ücretler odaya, ilan uzunluğuna ve işleme göre değişir; makbuz ya da tarife üzerinden girin. Boş alan 0 sayılır.</p>
      <div class="fld-row">
        <?= $para('oda', 'Ticaret odası / sicil ücretleri') ?>
        <?= $para('ilan', 'TTSG ilan ücreti') ?>
      </div>
      <div class="fld-row">
        <?= $para('noter', 'Noter ücretleri') ?>
        <?= $para('diger', 'Diğer (YMM/SMMM raporu vb.)') ?>
      </div>
    </details>
    <button class="btn btn-primary btn-block" type="submit">Masrafı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam masraf</span><b data-o="toplam_masraf"><?= $r ? e($tlx($r['toplam_masraf'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="sermayeartirimi-sonuc">
        <caption class="sr-only">Sermaye artırımı masraf dökümü</caption>
        <tbody>
          <tr><td>Artırılan sermaye</td><td class="r" data-o="artis"><?= $tlx($r['artis'] ?? null) ?></td></tr>
          <tr><td>Rekabet Kurumu payı (on binde <?= e(Num::format($p['rekabet_payi_onbinde'])) ?>)</td><td class="r" data-o="rekabet_payi"><?= $tlx($r['rekabet_payi'] ?? null) ?></td></tr>
          <tr><td>Ticaret sicil harcı (istisna)</td><td class="r"><?= $r ? '0,00 TL' : '—' ?></td></tr>
          <tr><td>Damga vergisi (istisna)</td><td class="r"><?= $r ? '0,00 TL' : '—' ?></td></tr>
          <tr><td>Oda, ilan, noter ve diğer ücretler</td><td class="r" data-o="ucretler"><?= $tlx($r['ucretler'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam masraf</td><td class="r" data-o="toplam2"><?= $tlx($r['toplam_masraf'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="kayit-h">Ödeme ve sermaye</h3>
    <div class="table-wrap">
      <table class="tbl" id="sermayeartirimi-odeme">
        <caption class="sr-only">Nakdi ve iç kaynak kısımları, ön ödeme</caption>
        <tbody>
          <tr><td>Nakdi kısım</td><td class="r" data-o="nakdi_kisim"><?= $tlx($r['nakdi_kisim'] ?? null) ?></td></tr>
          <tr><td>İç kaynak kısmı</td><td class="r" data-o="ic_kaynak_kisim"><?= $tlx($r['ic_kaynak_kisim'] ?? null) ?></td></tr>
          <tr><td>Tescilden önce ödenecek en az tutar</td><td class="r" data-o="on_odeme"><?= $tlx($r['on_odeme'] ?? null) ?></td></tr>
          <tr><td>Asgari sermaye</td><td class="r" data-o="asgari_sermaye"><?= $tlx($r['asgari_sermaye'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bilgilendirme amaçlıdır; ticaret sicili müdürlüğünün uygulaması esastır. Ayni sermaye artırımındaki bilirkişi ve devir masrafları hesaba katılmaz. <?= e((string) App\Core\Tax::period()) ?> parametreleri: Rekabet Kurumu payı on binde <?= e(Num::format($p['rekabet_payi_onbinde'])) ?>, asgari sermaye limited <?= e(tl($p['asgari_sermaye_limited'])) ?> TL, anonim <?= e(tl($p['asgari_sermaye_anonim'])) ?> TL.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('sermayeartirimi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/sermayeartirimi.js')) ?>" defer></script>
<?php $this->end(); ?>
