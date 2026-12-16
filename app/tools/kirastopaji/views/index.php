<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc ?? ['brut' => 0, 'stopaj' => 0, 'net' => 0, 'ay' => $in['ay'], 'yillikBrut' => 0, 'yillikStopaj' => 0, 'yillikNet' => 0, 'rows' => []];
$anaEtiket = $in['yon'] === 'brut' ? 'Kiralayana ödenecek net kira (aylık)' : 'Brüt kira (aylık)';
$ana = $in['yon'] === 'brut' ? $v['net'] : $v['brut'];
$oranTxt = static fn (float $n): string => str_replace('.', ',', (string) $n);
// Hata varsa sıfır yerine boş sonuç gösterilir (JS'deki temizle(false) ile aynı).
$tlv = static fn (float $n, string $suf = ''): string => ($hata || $sonuc === null) ? '—' : tl($n) . $suf;
// Erişilebilirlik: hata mesajı → hatalı alan(lar); aynı tablo betikte de kullanılır (JS ve sunucu aynı alanları işaretler).
// Biçim hatasında (iki alanı ilgilendirir) listedeki alanlardan yalnız sayı olmayanlar işaretlenir.
$hataMap = [
    'Hesap yönü' => ['yon'],
    'Tutarı ve oranı' => ['tutar', 'oran'],
    'Aylık kira' => ['tutar'],
    'Stopaj oranı' => ['oran'],
    'Ay sayısı' => ['ay'],
];
$hataAlan = [];
foreach ($hata ? $hataMap : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarı ve oranı' ? array_values(array_filter($a, static fn (string $n): bool => ($x = App\Core\Num::parse($in[$n])) === null || is_nan($x))) : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kirastopaji-hata"' : '';
?>
<div class="tool-layout" data-kira>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="kirastopaji-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kirastopaji-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kirastopaji-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="kira-yon-lbl">Bildiğiniz kira tutarı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kira-yon-lbl"<?= $inv('yon') ?>>
        <label><input type="radio" name="yon" value="brut" <?= $in['yon'] === 'brut' ? 'checked' : '' ?>><span>Brüt kira</span></label>
        <label><input type="radio" name="yon" value="net" <?= $in['yon'] === 'net' ? 'checked' : '' ?>><span>Net kira</span></label>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Aylık kira</span>
        <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 25.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
        <small>Kira sözleşmesindeki aylık tutar.</small></label>
      <label class="fld"><span>Ay sayısı</span>
        <input type="number" name="ay" min="1" max="12" step="1" value="<?= e($in['ayGirdi']) ?>"<?= $inv('ay') ?>>
        <small>Dönem dökümü için (1–12).</small></label>
    </div>
    <details class="adv">
      <summary>Stopaj oranı</summary>
      <label class="fld mt-3"><span>Kira stopaj oranı</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>"<?= $inv('oran') ?>><b>%</b></span>
        <small>İşyeri kiralarında genel oran %<?= e($oranTxt($p['stopaj'])) ?> (GVK md. 94/5-a).</small>
      </label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Stopajı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o-ana-etiket><?= e($anaEtiket) ?></span><b data-o="ana"><?= $tlv($ana, ' TL') ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="kira-sonuc">
        <caption class="sr-only">Kira stopajı hesap sonucu</caption>
        <thead><tr><th scope="col"></th><th scope="col" class="r">Aylık</th><th scope="col" class="r" data-o-donem><?= (int) $v['ay'] ?> ay</th></tr></thead>
        <tbody>
          <tr><td>Brüt kira</td><td class="r" data-o="brut"><?= $tlv($v['brut']) ?></td><td class="r" data-o="yillikBrut"><?= $tlv($v['yillikBrut']) ?></td></tr>
          <tr><td>Stopaj (<span data-o-oran>%<?= e($oranTxt((float) str_replace(',', '.', $in['oran']))) ?></span>)</td><td class="r" data-o="stopaj"><?= $tlv($v['stopaj']) ?></td><td class="r" data-o="yillikStopaj"><?= $tlv($v['yillikStopaj']) ?></td></tr>
          <tr class="total"><td>Kiralayana ödenecek net</td><td class="r" data-o="net"><?= $tlv($v['net']) ?></td><td class="r" data-o="yillikNet"><?= $tlv($v['yillikNet']) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="alert alert-info mt-4">Konut kiralarında kiracı çoğunlukla gerçek kişi olduğundan stopaj yapılmaz; ev sahibi kira gelirini yıllık beyannameyle bildirir. Stopaj, kiracı şirket, esnaf veya kamu idaresi gibi bir vergi sorumlusu olduğunda uygulanır.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kira-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv hidden><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametresi: işyeri kira stopajı %<?= e($oranTxt($p['stopaj'])) ?>. Formül: stopaj = brüt kira × oran; brüt = net ÷ (1 − oran). Tutarlar kuruşa yuvarlanır. Stopajı kiracı muhtasar beyanname ile öder.</p>
  </section>
</div>

<section class="plan-wrap" <?= $sonuc ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Aylık döküm</h2>
  <div class="table-wrap" tabindex="0" aria-label="Aylık kira dökümü, yatay kaydırılabilir">
    <table class="tbl" id="kira-plan">
      <thead><tr><th scope="col">Ay</th><th scope="col" class="r">Brüt kira</th><th scope="col" class="r">Stopaj</th><th scope="col" class="r">Net ödeme</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($v['rows'] as $r): ?>
          <tr><td><?= (int) $r['ay'] ?></td><td class="r"><?= tl($r['brut']) ?></td><td class="r"><?= tl($r['stopaj']) ?></td><td class="r"><?= tl($r['net']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($sonuc): ?><tr class="total"><td>Toplam</td><td class="r"><?= $tlv($v['yillikBrut']) ?></td><td class="r"><?= $tlv($v['yillikStopaj']) ?></td><td class="r"><?= $tlv($v['yillikNet']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="kirastopaji-js"><?= json_encode(['HM' => $hataMap], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('kirastopaji') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kirastopaji.js')) ?>" defer></script>
<?php $this->end(); ?>
