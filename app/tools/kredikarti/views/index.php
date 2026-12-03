<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Kredikarti\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kredikarti-hata"' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$pc = static fn (float $n): string => '%' . Num::format($n);
?>
<div class="tool-layout kkart" data-kredikarti>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kredikarti-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kredikarti-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>Dönem borcu (ekstre)</span>
        <span class="input-suffix"><input type="text" name="borc" inputmode="decimal" autocomplete="off" value="<?= e($in['borc']) ?>" placeholder="Örn. 45.000,00" aria-required="true"<?= $inv('borc') ?>><b>TL</b></span></label>
      <label class="fld"><span>Son ödeme tarihine kadar ödenen</span>
        <span class="input-suffix"><input type="text" name="odeme" inputmode="decimal" autocomplete="off" value="<?= e($in['odeme']) ?>" placeholder="0"<?= $inv('odeme') ?>><b>TL</b></span></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Kart limiti (toplam)</span>
        <span class="input-suffix"><input type="text" name="limit" inputmode="decimal" autocomplete="off" value="<?= e($in['limit']) ?>" placeholder="Örn. 120.000"<?= $inv('limit') ?>><b>TL</b></span>
        <small>Asgari ödeme oranı limite göre belirlenir.</small></label>
      <label class="fld"><span>Asgari ödeme oranı (isteğe bağlı)</span>
        <span class="input-suffix"><input type="text" name="asgari" inputmode="decimal" autocomplete="off" value="<?= e($in['asgari']) ?>" placeholder="Limite göre otomatik"<?= $inv('asgari') ?>><b>%</b></span>
        <small>Ekstrenizdeki oran farklıysa yazın.</small></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Hesap kesim tarihi</span>
        <input type="date" name="kesim" value="<?= e($in['kesim']) ?>" aria-required="true"<?= $inv('kesim') ?>>
        <small>TCMB oranı bu tarihte yürürlükte olandır.</small></label>
      <label class="fld"><span>Kesim → son ödeme (gün)</span>
        <input type="text" name="gun1" inputmode="numeric" autocomplete="off" value="<?= e($in['gun1']) ?>"<?= $inv('gun1') ?>></label>
      <label class="fld"><span>Son ödeme → sonraki kesim (gün)</span>
        <input type="text" name="gun2" inputmode="numeric" autocomplete="off" value="<?= e($in['gun2']) ?>"<?= $inv('gun2') ?>></label>
    </div>
    <fieldset><legend>Faiz oranları</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="mod" value="tcmb" <?= $in['mod'] === 'tcmb' ? 'checked' : '' ?>><span>TCMB azami oranları</span></label>
        <label><input type="radio" name="mod" value="ozel" <?= $in['mod'] === 'ozel' ? 'checked' : '' ?>><span>Bankamın oranları</span></label>
      </div>
    </fieldset>
    <?php /* İlerletici geliştirme: banka oranı alanları sunucuda her zaman görünür (JS kapalıyken "Bankamın oranları" seçilip tek
             gönderimde doldurulur); kredikarti.js TCMB kipinde gizler. */ ?>
    <div class="fld-row" data-ozel>
      <label class="fld"><span>Aylık akdi faiz</span>
        <span class="input-suffix"><input type="text" name="akdi" inputmode="decimal" autocomplete="off" value="<?= e($in['akdi']) ?>" placeholder="Örn. 3,25"<?= $inv('akdi') ?>><b>%</b></span></label>
      <label class="fld"><span>Aylık gecikme faizi</span>
        <span class="input-suffix"><input type="text" name="gecikme" inputmode="decimal" autocomplete="off" value="<?= e($in['gecikme']) ?>" placeholder="Örn. 3,55"<?= $inv('gecikme') ?>><b>%</b></span></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Faizi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Faiz + KKDF + BSMV</span><b data-o="maliyet"><?= $tlx($s['maliyet'] ?? null) ?></b></div>
    <div class="alert alert-info" data-o="tam"<?= $s && $s['tamOdeme'] ? '' : ' hidden' ?>>Dönem borcunun tamamı ödendiği için faiz işlemez.</div>
    <table class="tbl" id="kredikarti-sonuc">
      <caption class="sr-only">Kredi kartı faiz hesabı</caption>
      <tbody>
        <tr><td>Asgari ödeme tutarı (<span data-o="asgariOran"><?= $s ? e($pc($s['asgariOran'])) : '—' ?></span>)</td><td class="r" data-o="asgari"><?= $tlx($s['asgari'] ?? null) ?></td></tr>
        <tr><td>Ödenmeyen borç</td><td class="r" data-o="odenmeyen"><?= $tlx($s['odenmeyen'] ?? null) ?></td></tr>
        <tr><td>Asgarinin ödenmeyen kısmı</td><td class="r" data-o="asgariEksik"><?= $tlx($s['asgariEksik'] ?? null) ?></td></tr>
        <tr><td>Uygulanan aylık oranlar (akdi / gecikme)</td><td class="r" data-o="oranlar"><?= $s ? e($pc($s['akdiOran']) . ' / ' . $pc($s['gecikmeOran'])) : '—' ?></td></tr>
        <tr><td>Akdi faiz: kesim → son ödeme (<span data-o="gun1"><?= (int) ($s['gun1'] ?? 0) ?></span> gün)</td><td class="r" data-o="akdi1"><?= $tlx($s['akdi1'] ?? null) ?></td></tr>
        <tr><td>Akdi faiz: asgariyi aşan ödenmeyen kısım (<span data-o="gun2"><?= (int) ($s['gun2'] ?? 0) ?></span> gün)</td><td class="r" data-o="akdi2"><?= $tlx($s['akdi2'] ?? null) ?></td></tr>
        <tr><td>Gecikme faizi: ödenmeyen asgari tutar</td><td class="r" data-o="gecikme"><?= $tlx($s['gecikme'] ?? null) ?></td></tr>
        <tr><td>Toplam faiz</td><td class="r" data-o="faiz"><?= $tlx($s['faiz'] ?? null) ?></td></tr>
        <tr><td>KKDF (<?= e($pc($vergi['kkdf'])) ?>)</td><td class="r" data-o="kkdf"><?= $tlx($s['kkdf'] ?? null) ?></td></tr>
        <tr><td>BSMV (<?= e($pc($vergi['bsmv'])) ?>)</td><td class="r" data-o="bsmv"><?= $tlx($s['bsmv'] ?? null) ?></td></tr>
        <tr class="total"><td>Sonraki ekstreye devreden (borç + faiz + vergiler)</td><td class="r" data-o="sonrakiBorc"><?= $tlx($s['sonrakiBorc'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kredikarti-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="not"><?php if ($s && $s['kaynak']): ?>TCMB azami oranları (<?= e(C::tr($s['kaynak'])) ?> itibarıyla), dönem borcu <?= $s['dilim'] === 1 ? e(tl($s['alt'])) . ' TL altı' : ($s['dilim'] === 2 ? e(tl($s['alt'])) . '–' . e(tl($s['ust'])) . ' TL' : e(tl($s['ust'])) . ' TL üzeri') ?> dilimi.<?php elseif ($s): ?>Girdiğiniz banka oranları kullanıldı.<?php endif; ?></p>
    <p class="result-note">Faiz basit faizdir: matrah × aylık oran × gün ÷ 30. Bankalar azami oranların altında faiz uygulayabilir; kesin tutar ekstrenizdedir. Nakit avans ve taksitli nakit için farklı oranlar geçerlidir.</p>
  </section>
</div>

<section class="plan-wrap">
  <h2>TCMB azami kredi kartı faiz oranları (aylık, TL)</h2>
  <div class="table-wrap" tabindex="0" aria-label="TCMB azami faiz oranları tablosu, yatay kaydırılabilir">
    <table class="tbl">
      <thead><tr><th scope="col">Yürürlük</th><th scope="col">Dönem borcu</th><th scope="col" class="r">Akdi</th><th scope="col" class="r">Gecikme</th></tr></thead>
      <tbody>
      <?php foreach (array_reverse($p['oran']) as $r): ?>
        <?php foreach ([1 => tl($r[1], 0) . ' TL altı', 2 => tl($r[1], 0) . '–' . tl($r[2], 0) . ' TL', 3 => tl($r[2], 0) . ' TL üzeri'] as $dl => $ad): ?>
          <tr><td><?= e(C::tr($r[0])) ?></td><td><?= e($ad) ?></td><td class="r"><?= e($pc($r[1 + $dl * 2])) ?></td><td class="r"><?= e($pc($r[2 + $dl * 2])) ?></td></tr>
        <?php endforeach; ?>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="small muted">Asgari ödeme oranı (<?= e(C::tr($guncelAsgari[0])) ?> itibarıyla): <?php $onceki = 0.0; $parca = []; foreach ($guncelAsgari[1] as [$ust, $o]) { $parca[] = ($ust === null ? tl($onceki, 0) . ' TL üzeri limit' : ($onceki > 0 ? tl($onceki, 0) . ' TL üzeri ' : '') . tl($ust, 0) . ' TL\'ye kadar limit') . ' %' . Num::format($o); $onceki = (float) $ust; } echo e(implode('; ', $parca)); ?>.</p>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(array_values(C::ANAHTAR)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="kredikarti-js"><?= json_encode(['P' => $p], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kredikarti') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kredikarti.js')) ?>" defer></script>
<?php $this->end(); ?>
