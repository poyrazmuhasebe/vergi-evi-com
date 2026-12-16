<?php
/** @var App\Core\View $this */
use App\Tools\Giderpusulasi\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$f = static fn (float $n): string => App\Core\Num::format($n, 2);
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarı ve oranı'
            ? array_values(array_filter($a, static fn (string $n): bool => ($x = App\Core\Num::parse($in[$n])) === null || is_nan($x)))
            : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="giderpusulasi-hata"' : '';
$gruplar = ['Esnaf muaflığından yararlananlar (gider pusulası)' => 'esnaf_', 'Serbest meslek (gider pusulası)' => 'telif', 'Çiftçiler (müstahsil makbuzu)' => 'zirai_', 'Diğer' => 'diger'];
$anaEtiket = $in['yon'] === 'net' ? 'Brüt tutar (gider yazılacak)' : 'Satıcıya ödenecek net tutar';
$tlv = static fn (?array $r, string $k, string $suf = ''): string => ($hata || $sonuc === null) ? '—' : tl($r[$k] ?? 0) . $suf;
$oranGoster = $v['oran'] ?? ($in['tur'] === 'diger' ? App\Core\Num::parse($in['oran']) : ($oranlar[$in['tur']] ?? null));
$oranTxt = $oranGoster !== null && is_finite($oranGoster) ? '%' . $f($oranGoster) : '—';
$belgeNot =static fn (?array $r): string => ($r['belge'] ?? 'gider') === 'mustahsil'
    ? 'Çiftçiden yapılan alımlarda belge gider pusulası değil, müstahsil makbuzudur (VUK md. 235). Stopaj hesabı aynıdır.'
    : 'Belge: gider pusulası (VUK md. 234). Kesilen stopaj muhtasar ve prim hizmet beyannamesiyle beyan edilir.';
?>
<div class="tool-layout" data-giderpusulasi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="giderpusulasi-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="giderpusulasi-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="giderpusulasi-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Kimden, ne alındı?</span>
      <select name="tur"<?= $inv('tur') ?>>
        <?php foreach ($gruplar as $grup => $onek): ?>
          <optgroup label="<?= e($grup) ?>">
            <?php foreach (Calculator::TURLER as $k => $t): if (!str_starts_with($k, $onek)) { continue; } ?>
              <option value="<?= e($k) ?>" <?= $in['tur'] === $k ? 'selected' : '' ?>><?= e($t[0]) ?><?= isset($oranlar[$k]) ? ' – %' . e($f($oranlar[$k])) : '' ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
      <small>Satıcı vergi mükellefi değilse veya esnaf muaflığındaysa.</small></label>
    <fieldset>
      <legend id="gp-yon-lbl">Bildiğiniz tutar</legend>
      <div class="seg" role="radiogroup" aria-labelledby="gp-yon-lbl"<?= $inv('yon') ?>>
        <label><input type="radio" name="yon" value="brut" <?= $in['yon'] !== 'net' ? 'checked' : '' ?>><span>Brüt (stopaj dahil)</span></label>
        <label><input type="radio" name="yon" value="net" <?= $in['yon'] === 'net' ? 'checked' : '' ?>><span>Net (ele geçen)</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Tutar</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 10.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Gider pusulasında KDV gösterilmez.</small></label>
    <label class="fld" data-oran-alan><span>Stopaj oranı (yalnız "Diğer" için)</span>
      <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>"<?= $inv('oran') ?>><b>%</b></span>
      <small>Listede olmayan bir ödeme için GVK 94'teki oranı yazın.</small></label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Stopajı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o-ana-etiket><?= e($anaEtiket) ?></span><b data-o="ana"><?= $tlv($v, $in['yon'] === 'net' ? 'brut' : 'net', ' TL') ?></b></div>
    <table class="tbl" id="giderpusulasi-sonuc">
      <caption class="sr-only">Gider pusulası stopaj hesabı</caption>
      <tbody>
        <tr><td>Brüt tutar (belgenin toplamı)</td><td class="r" data-o="brut"><?= $tlv($v, 'brut', ' TL') ?></td></tr>
        <tr><td>Gelir vergisi stopajı (<span data-o-oran><?= e($oranTxt) ?></span>)</td><td class="r" data-o="stopaj"><?= $tlv($v, 'stopaj', ' TL') ?></td></tr>
        <tr class="total"><td>Satıcıya ödenecek net</td><td class="r" data-o="net"><?= $tlv($v, 'net', ' TL') ?></td></tr>
        <tr><td>Dayanak</td><td class="r" data-o-dayanak><?= e($v['dayanak'] ?? (Calculator::TURLER[$in['tur']][1] ?? '')) ?: '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-o-belge><?= e($belgeNot($v ?? ['belge' => Calculator::TURLER[$in['tur']][2] ?? 'gider'])) ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#giderpusulasi-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Oranlar: GVK md. 94 ve 2009/14592 sayılı BKK. Formül: stopaj = brüt × oran; brüt = net ÷ (1 − oran). Tutarlar kuruşa yuvarlanır. Gider pusulasının satıcıya verilen nüshası damga vergisinden istisnadır (488 s.K. (2) sayılı tablo IV-14).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="giderpusulasi-data"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'oranlar' => $oranlar, 'turler' => Calculator::TURLER], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('giderpusulasi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/giderpusulasi.js')) ?>" defer></script>
<?php $this->end(); ?>
