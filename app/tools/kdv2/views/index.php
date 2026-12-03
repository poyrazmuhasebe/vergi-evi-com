<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Kdv2\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="kdv2-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$oranMetni = static function (string $tur) use ($params): string {
    $k = Calculator::TURLER[$tur][1];
    return $k === null ? ($tur === 'diger' ? ' (%0)' : '') : ' (%' . Num::format($params[$k]) . ')';
};
?>
<div class="tool-layout" data-kdv2>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kdv2-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kdv2-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Ödeme türü ve karşı taraf</span>
      <select name="tur">
        <?php foreach (Calculator::TURLER as $k => [$ad]): ?><option value="<?= e($k) ?>"<?= $in['tur'] === $k ? ' selected' : '' ?>><?= e($ad . $oranMetni($k)) ?></option><?php endforeach; ?>
      </select>
    </label>
    <fieldset>
      <legend id="k2-tt-lbl">Girdiğiniz tutar</legend>
      <div class="seg" role="radiogroup" aria-labelledby="k2-tt-lbl">
        <label><input type="radio" name="tutar_turu" value="brut"<?= $chk('tutar_turu', 'brut') ?>><span>Fatura bedeli (brüt)</span></label>
        <label><input type="radio" name="tutar_turu" value="net"<?= $chk('tutar_turu', 'net') ?>><span>Karşı tarafa net ödeme</span></label>
      </div>
      <small class="muted">Sözleşmede stopajı siz üstlendiyseniz "net ödeme"yi seçin; tutar brüte çevrilir.</small>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Tutar</span>
        <input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 10.000" aria-required="true"<?= $inv('tutar') ?>>
        <small>Döviz ya da TL.</small>
      </label>
      <label class="fld"><span>Döviz kuru</span>
        <span class="input-suffix"><input type="text" name="kur" inputmode="decimal" autocomplete="off" value="<?= e($in['kur']) ?>" placeholder="TL ise boş"<?= $inv('kur') ?>><b>TL</b></span>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Stopaj oranı</span>
        <span class="input-suffix"><input type="text" name="stopaj" inputmode="decimal" autocomplete="off" value="<?= e($in['stopaj']) ?>" placeholder="Türün oranı"<?= $inv('stopaj') ?>><b>%</b></span>
        <small>Boş bırakırsanız seçilen türün oranı; anlaşma (ÇVÖA) oranı varsa yazın.</small>
      </label>
      <label class="fld"><span>KDV oranı</span>
        <select name="kdv"<?= $inv('kdv') ?>>
          <?php foreach (Calculator::kdvSecenekleri() as $o): ?><option value="<?= e((string) $o) ?>"<?= Num::parse($in['kdv']) === (float) $o ? ' selected' : '' ?>><?= $o == 0 ? 'İstisna (%0)' : '%' . e(Num::format((float) $o)) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <label class="check"><input type="checkbox" name="faydalanma" value="1"<?= $in['faydalanma'] === '1' ? ' checked' : '' ?>> <span>Hizmetten Türkiye'de yararlanılıyor</span></label>
    <button class="btn btn-primary btn-block" type="submit">KDV-2 ve stopajı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>KDV-2 (2 No.lu beyanname)</span><b data-o="kdv2"><?= $tlx($r['kdv2'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl">
        <caption class="sr-only">KDV-2 ve stopaj dökümü</caption>
        <tbody>
          <tr><td>Tutar (TL)</td><td class="r" data-o="tutar_tl"><?= $tlx($r['tutar_tl'] ?? null) ?></td></tr>
          <tr><td>Brüt bedel (KDV-2 matrahı)</td><td class="r" data-o="brut"><?= $tlx($r['brut'] ?? null) ?></td></tr>
          <tr><td>Stopaj (<span data-o="stopaj_orani"><?= $r ? '%' . e(Num::format($r['stopaj_orani'])) : '—' ?></span>)</td><td class="r" data-o="stopaj"><?= $tlx($r['stopaj'] ?? null) ?></td></tr>
          <tr><td>Karşı tarafa ödenen</td><td class="r" data-o="karsi_tarafa"><?= $tlx($r['karsi_tarafa'] ?? null) ?></td></tr>
          <tr><td>KDV-2 (sonra indirilecek KDV)</td><td class="r" data-o="kdv2b"><?= $tlx($r['kdv2'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam nakit çıkışı</td><td class="r" data-o="toplam_odeme"><?= $tlx($r['toplam_odeme'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="alert alert-warning"><strong>Bilgilendirme amaçlıdır.</strong> Ödemenin niteliği (serbest meslek, gayrimaddi hak, ticari kazanç) ve anlaşma oranı sonucu değiştirir; yanlış nitelendirme cezaya yol açabilir.</p>
    <p class="result-note"><?= e((string) App\Core\Tax::period()) ?> parametreleri (iç mevzuat stopajı): serbest meslek %<?= e(Num::format($params['kdv2_stopaj_serbest_meslek_kurum'])) ?>, gayrimaddi hak %<?= e(Num::format($params['kdv2_stopaj_gayrimaddi_kurum'])) ?>, internet reklam %<?= e(Num::format($params['kdv2_stopaj_reklam_kurum'])) ?>, gayrimenkul kirası %<?= e(Num::format($params['kdv2_stopaj_kira_kurum'])) ?>.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kdv2') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kdv2.js')) ?>" defer></script>
<?php $this->end(); ?>
