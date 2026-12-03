<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$modlar = ['fiyat' => 'Maliyet + satış', 'marj' => 'Maliyet + marj', 'markup' => 'Maliyet + markup', 'maliyet' => 'Satış + marj'];
$basliklar = ['fiyat' => 'Kâr marjı', 'marj' => 'Satış fiyatı (KDV hariç)', 'markup' => 'Satış fiyatı (KDV hariç)', 'maliyet' => 'Azami maliyet (KDV hariç)'];
$pct = static fn (?float $n): string => $n === null ? '—' : '%' . tl($n);
$tlx = static fn (float $n): string => tl($n) . ' TL';
$oranlar = App\Tools\Karmarji\Calculator::kdvOranlari();
$ana = '—';
if ($sonuc) {
    $ana = match ($in['mod']) {
        'fiyat' => $pct($sonuc['marj']),
        'maliyet' => $tlx($sonuc['maliyet']),
        default => $tlx($sonuc['satis']),
    };
}
// Erişilebilirlik: sunucu hatasında hatalı alan (Calculator mesajına göre) işaretlenir ve hata mesajına bağlanır.
$nan = static fn (string $k): bool => ($x = App\Core\Num::parse((string) $in[$k])) !== null && is_nan($x);
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'Hesaplama türünü') => 'mod',
    str_starts_with($hata, 'Maliyeti') => 'maliyet',
    str_starts_with($hata, 'Satış fiyatını') => 'satis',
    str_starts_with($hata, 'Kâr ') => 'yuzde',
    str_starts_with($hata, 'KDV oranı') => 'oran',
    // Seçili modda kullanılan ve sayı olmayan tüm alanlar işaretlenir (betikteki ile aynı).
    str_starts_with($hata, 'Tutar ve oranları') => array_keys(array_filter([
        'maliyet' => $in['mod'] !== 'maliyet' && $nan('maliyet'),
        'satis' => !in_array($in['mod'], ['marj', 'markup'], true) && $nan('satis'),
        'yuzde' => $in['mod'] !== 'fiyat' && $nan('yuzde'),
    ])),
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="karmarji-hata"' : '';
// Seçili hesap türünde gerekli alanlar (boş bırakılırsa hata verir).
$zorunlu = static fn (string $n): string => match ($n) {
    'maliyet' => $in['mod'] !== 'maliyet',
    'satis' => in_array($in['mod'], ['fiyat', 'maliyet'], true),
    default => $in['mod'] !== 'fiyat',
} ? ' aria-required="true"' : '';
?>
<div class="tool-layout" data-karmarji data-oranlar="<?= e(implode(',', $oranlar)) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="karmarji-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="karmarji-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="karmarji-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="karmarji-mod-lbl">Bildiğiniz değerler</legend>
      <div class="seg" role="radiogroup" aria-labelledby="karmarji-mod-lbl"<?= $inv('mod') ?>>
        <?php foreach ($modlar as $k => $l): ?><label><input type="radio" name="mod" value="<?= e($k) ?>" <?= $in['mod'] === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld" data-f="maliyet"><span>Maliyet (alış fiyatı)</span>
      <span class="input-suffix"><input type="text" name="maliyet" inputmode="decimal" autocomplete="off" value="<?= e($in['maliyet']) ?>" placeholder="Örn. 800,00"<?= $zorunlu('maliyet') . $inv('maliyet') ?>><b>TL</b></span>
      <small data-js-hide>"Satış + marj" seçiliyse boş bırakın.</small>
    </label>
    <label class="fld" data-f="satis"><span>Satış fiyatı</span>
      <span class="input-suffix"><input type="text" name="satis" inputmode="decimal" autocomplete="off" value="<?= e($in['satis']) ?>" placeholder="Örn. 1.000,00"<?= $zorunlu('satis') . $inv('satis') ?>><b>TL</b></span>
      <small data-js-hide>"Maliyet + satış" ve "Satış + marj" seçeneklerinde kullanılır.</small>
    </label>
    <label class="fld" data-f="yuzde"><span data-yuzde-label><?= $in['mod'] === 'markup' ? 'Kâr oranı (markup, maliyete göre)' : 'Kâr marjı (satışa göre)' ?></span>
      <span class="input-suffix"><input type="text" name="yuzde" inputmode="decimal" autocomplete="off" value="<?= e($in['yuzde']) ?>" placeholder="Örn. 25"<?= $zorunlu('yuzde') . $inv('yuzde') ?>><b>%</b></span>
      <small data-js-hide>"Maliyet + satış" seçiliyse boş bırakın. "Maliyet + markup" seçiliyse kâr oranını girin.</small>
    </label>
    <div class="fld-row">
      <fieldset>
        <legend>Girdiğiniz tutarlar</legend>
        <div class="seg" role="radiogroup">
          <label><input type="radio" name="kdv" value="haric" <?= $in['kdv'] === 'haric' ? 'checked' : '' ?>><span>KDV hariç</span></label>
          <label><input type="radio" name="kdv" value="dahil" <?= $in['kdv'] === 'dahil' ? 'checked' : '' ?>><span>KDV dahil</span></label>
        </div>
      </fieldset>
      <label class="fld"><span>KDV oranı</span>
        <select name="oran"<?= $inv('oran') ?>>
          <?php foreach ($oranlar as $o): ?><option value="<?= $o ?>" <?= $in['oran'] === $o ? 'selected' : '' ?>>%<?= $o ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Kâr marjını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="baslik"><?= e($basliklar[$in['mod']]) ?></span><b data-o="ana"><?= e($ana) ?></b></div>
    <table class="tbl" id="km-sonuc">
      <caption class="sr-only">Kâr marjı hesaplama sonucu</caption>
      <tbody>
        <tr><td>Maliyet (KDV hariç)</td><td class="r" data-o="maliyet"><?= $sonuc ? $tlx($sonuc['maliyet']) : '—' ?></td></tr>
        <tr><td>Satış fiyatı (KDV hariç)</td><td class="r" data-o="satis"><?= $sonuc ? $tlx($sonuc['satis']) : '—' ?></td></tr>
        <tr class="total"><td>Birim kâr</td><td class="r" data-o="kar"><?= $sonuc ? $tlx($sonuc['kar']) : '—' ?></td></tr>
        <tr><td>Kâr marjı (satışa göre)</td><td class="r" data-o="marj"><?= $sonuc ? $pct($sonuc['marj']) : '—' ?></td></tr>
        <tr><td>Kâr oranı / markup (maliyete göre)</td><td class="r" data-o="markup"><?= $sonuc ? $pct($sonuc['markup']) : '—' ?></td></tr>
        <tr><td>Satış KDV'si (<span data-o="oran">%<?= (int) $in['oran'] ?></span>)</td><td class="r" data-o="satisKdv"><?= $sonuc ? $tlx($sonuc['satisKdv']) : '—' ?></td></tr>
        <tr><td>Satış fiyatı (KDV dahil)</td><td class="r" data-o="satisKdvli"><?= $sonuc ? $tlx($sonuc['satisKdvli']) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#km-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Marj = kâr / satış × 100 · Markup = kâr / maliyet × 100. KDV dahil girilen tutarlardan KDV ayrıştırılır; kâr KDV hariç tutarlarla hesaplanır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('karmarji') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/karmarji.js')) ?>" defer></script>
<?php $this->end(); ?>
