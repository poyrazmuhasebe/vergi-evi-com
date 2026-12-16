<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc ?? ['brut' => 0, 'stopaj' => 0, 'net' => 0, 'kdv' => 0, 'tahsil' => 0];
// Hata varsa sıfır yerine boş sonuç gösterilir (JS'deki temizle(false) ile aynı).
$tlv = static fn (float $n): string => ($hata || $sonuc === null) ? '—' : tl($n) . ' TL';
$etiket = ['brut' => 'Brüt ücret', 'net' => 'Net ücret (eline geçecek)', 'tahsil' => 'Tahsil edilecek toplam'];
$oranTxt = static fn (float $n): string => str_replace('.', ',', (string) $n);
// Erişilebilirlik: hata mesajı → hatalı alan(lar); aynı tablo betikte de kullanılır (JS ve sunucu aynı alanları işaretler).
// Biçim hatasında (iki alanı ilgilendirir) listedeki alanlardan yalnız sayı olmayanlar işaretlenir; stopajsızda oran kullanılmaz.
$hataMap = [
    'Hesap yönü' => ['yon'],
    'Tutarı ve oranı' => ['tutar', 'oran'],
    'Tutarı girin' => ['tutar'],
    'Stopaj oranı' => ['oran'],
    'KDV oranı' => ['kdv'],
];
$hataAlan = [];
foreach ($hata ? $hataMap : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarı ve oranı' ? array_values(array_filter($a, static fn (string $n): bool => !($n === 'oran' && $in['stopajsiz']) && (($x = App\Core\Num::parse($in[$n])) === null || is_nan($x)))) : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="smm-hata"' : '';
?>
<div class="tool-layout" data-smm>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="smm-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="smm-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="smm-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="smm-yon-lbl">Bildiğiniz tutar</legend>
      <div class="seg" role="radiogroup" aria-labelledby="smm-yon-lbl"<?= $inv('yon') ?>>
        <?php foreach (['brut' => 'Brüt', 'net' => 'Net', 'tahsil' => 'Tahsil edilecek'] as $k => $l): ?>
          <label><input type="radio" name="yon" value="<?= e($k) ?>" <?= $in['yon'] === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span data-tutar-label><?= e($etiket[$in['yon']]) ?></span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 10.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Binlik ayırıcı nokta, ondalık virgül: 12.500,50</small>
    </label>
    <fieldset>
      <legend id="smm-kdv-lbl">KDV oranı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="smm-kdv-lbl"<?= $inv('kdv') ?>>
        <?php foreach ($kdvSecenek as $o): ?><label><input type="radio" name="kdv" value="<?= (int) $o ?>" <?= $in['kdv'] === $o ? 'checked' : '' ?>><span>%<?= (int) $o ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="check"><input type="checkbox" name="stopajsiz" value="1" <?= $in['stopajsiz'] ? 'checked' : '' ?>> Stopaj yapılmayacak (ödeyen vergi sorumlusu değil)</label>
    <details class="adv">
      <summary>Stopaj oranı</summary>
      <label class="fld mt-3"><span>Gelir vergisi stopaj oranı</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>"<?= $inv('oran') ?>><b>%</b></span>
        <small>Serbest meslek kazançlarında genel oran %<?= e($oranTxt($p['stopaj'])) ?> (GVK md. 94/2-b).</small>
      </label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Serbest meslek makbuzunu hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Tahsil edilecek toplam</span><b data-o="tahsil"><?= $tlv($v['tahsil']) ?></b></div>
    <table class="tbl" id="smm-sonuc">
      <caption class="sr-only">Serbest meslek makbuzu hesap sonucu</caption>
      <tbody>
        <tr><td>Brüt ücret</td><td class="r" data-o="brut"><?= $tlv($v['brut']) ?></td></tr>
        <tr><td>Gelir vergisi stopajı (<span data-o-oran>%<?= e($oranTxt($sonuc['stopajOrani'] ?? ($in['stopajsiz'] ? 0 : $p['stopaj']))) ?></span>)</td><td class="r" data-o="stopaj"><?= $tlv($v['stopaj']) ?></td></tr>
        <tr><td>Net ücret</td><td class="r" data-o="net"><?= $tlv($v['net']) ?></td></tr>
        <tr><td>KDV (<span data-o-kdv>%<?= (int) $in['kdv'] ?></span>)</td><td class="r" data-o="kdv"><?= $tlv($v['kdv']) ?></td></tr>
        <tr class="total"><td>Tahsil edilecek toplam</td><td class="r" data-o="tahsil2"><?= $tlv($v['tahsil']) ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#smm-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: SMM stopajı %<?= e($oranTxt($p['stopaj'])) ?>, genel KDV %<?= e($oranTxt($p['kdv'])) ?>. Stopaj ve KDV brüt ücret üzerinden hesaplanır; tutarlar kuruşa yuvarlanır. Stopajı müşteri vergi dairesine öder.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="smm-js"><?= json_encode(['HM' => $hataMap], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('smm') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/smm.js')) ?>" defer></script>
<?php $this->end(); ?>
