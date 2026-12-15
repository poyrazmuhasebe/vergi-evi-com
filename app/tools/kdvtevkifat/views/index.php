<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$out = static fn (?array $v, string $k): string => $v ? tl($v[$k]) . ' TL' : '—';
$kodPay = array_map(static fn ($k) => (int) $k['oran'], $kodlar);
// Erişilebilirlik: hata mesajı → hatalı alan(lar); aynı tablo betikte de kullanılır (JS ve sunucu aynı alanları işaretler).
$hataMap = [
    'Seçilen tevkifat kodu' => ['kod'],
    'Tutarı' => ['tutar'],
    'KDV oranı' => ['oran'],
    'Tevkifat oranı' => ['pay'],
];
$hataAlan = [];
foreach ($hata ? $hataMap : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kdvtevkifat-hata"' : '';
?>
<div class="tool-layout" data-kdvtev data-sinir="<?= e((string) $altSinir) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="kdvtevkifat-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kdvtevkifat-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kdvtevkifat-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend>Girdiğiniz tutar</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="tip" value="haric" <?= $in['tip'] === 'haric' ? 'checked' : '' ?>><span>KDV hariç</span></label>
        <label><input type="radio" name="tip" value="dahil" <?= $in['tip'] === 'dahil' ? 'checked' : '' ?>><span>KDV dahil</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Tutar</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 50.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Binlik ayırıcı nokta, ondalık virgül: 50.000,00</small>
    </label>
    <fieldset>
      <legend id="kdvtev-oran-lbl">KDV oranı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kdvtev-oran-lbl"<?= $inv('oran') ?>>
        <?php foreach ([1, 10, 20] as $o): ?><label><input type="radio" name="oran" value="<?= $o ?>" <?= $in['oran'] === $o ? 'checked' : '' ?>><span>%<?= $o ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>İş türü (tevkifat kodu)</span>
      <select name="kod"<?= $inv('kod') ?>>
        <option value="">Listeden seçmeden oranı elle belirle</option>
        <optgroup label="Kısmi tevkifat">
          <?php foreach ($kodlar as $k => $r): if ((int) $r['oran'] >= 10) { continue; } ?>
            <option value="<?= e((string) $k) ?>" <?= $in['kod'] === (string) $k ? 'selected' : '' ?>><?= e($k . ' · ' . $r['aciklama'] . ' (' . $r['oran'] . '/10)') ?></option>
          <?php endforeach; ?>
        </optgroup>
        <optgroup label="Tam tevkifat">
          <?php foreach ($kodlar as $k => $r): if ((int) $r['oran'] < 10) { continue; } ?>
            <option value="<?= e((string) $k) ?>" <?= $in['kod'] === (string) $k ? 'selected' : '' ?>><?= e($k . ' · ' . $r['aciklama']) ?></option>
          <?php endforeach; ?>
        </optgroup>
      </select>
      <small>Kod seçildiğinde tevkifat oranı otomatik gelir.</small>
    </label>
    <label class="fld"><span>Tevkifat oranı</span>
      <select name="pay"<?= $inv('pay') ?>>
        <?php for ($i = 1; $i <= 10; $i++): ?><option value="<?= $i ?>" <?= $in['pay'] === $i ? 'selected' : '' ?>><?= $i ?>/10</option><?php endfor; ?>
      </select>
    </label>
    <label class="check"><input type="checkbox" name="sinir" value="1" <?= $in['sinir'] ? 'checked' : '' ?>> KDV dahil tutar <?= e(tl($altSinir, 0)) ?>&nbsp;TL'yi aşmıyorsa kısmi tevkifat uygulama</label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Tevkifatı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Alıcının satıcıya ödeyeceği tutar</span><b data-o="odenecek"><?= $out($v, 'odenecek') ?></b></div>
    <table class="tbl" id="kdvtev-sonuc">
      <caption class="sr-only">KDV tevkifatı hesaplama sonucu</caption>
      <tbody>
        <tr><td>Matrah (KDV hariç)</td><td class="r" data-o="matrah"><?= $out($v, 'matrah') ?></td></tr>
        <tr><td>Hesaplanan KDV (<span data-o-oran>%<?= (int) $in['oran'] ?></span>)</td><td class="r" data-o="kdv"><?= $out($v, 'kdv') ?></td></tr>
        <tr><td>Tevkif edilen KDV (<span data-o-pay><?= (int) $in['pay'] ?>/10</span>)</td><td class="r" data-o="tevkifat"><?= $out($v, 'tevkifat') ?></td></tr>
        <tr><td>Satıcının tahsil edeceği KDV</td><td class="r" data-o="saticiKdv"><?= $out($v, 'saticiKdv') ?></td></tr>
        <tr><td>Fatura toplamı (KDV dahil)</td><td class="r" data-o="toplam"><?= $out($v, 'toplam') ?></td></tr>
        <tr class="total"><td>Satıcıya ödenecek</td><td class="r" data-o="odenecek2"><?= $out($v, 'odenecek') ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-warning mt-4" data-o-sinir <?= $v && $v['sinirAlti'] ? '' : 'hidden' ?>>
      KDV dahil tutar <?= e(tl($altSinir, 0)) ?>&nbsp;TL'yi aşmadığı için kısmi tevkifat uygulanmadı; KDV'nin tamamı satıcıya ödenir.
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kdvtev-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Tevkif edilen KDV'yi alıcı 2 No.lu KDV Beyannamesi ile beyan edip öder. Tutarlar kuruşa yuvarlanır. Alt sınır parametresi: <?= e(tl($altSinir, 0)) ?>&nbsp;TL (VUK 232 fatura düzenleme sınırı, <?= e((string) \App\Core\BaslikYili::degerYili(['kdvtevkifat_alt_sinir'])) ?>).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="kdvtev-kodlar"><?= json_encode($kodPay, JSON_HEX_TAG | JSON_HEX_AMP | JSON_FORCE_OBJECT) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="kdvtevkifat-js"><?= json_encode(['HM' => $hataMap], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('kdvtevkifat') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kdvtevkifat.js')) ?>" defer></script>
<?php $this->end(); ?>
