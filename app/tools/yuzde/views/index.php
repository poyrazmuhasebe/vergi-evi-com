<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
// Mod etiketleri (betik de aynı veriyi #yuzde-data'dan okur).
$modlar = [
    'oran' => ['ad' => 'Bir sayının yüzdesi', 'a' => 'Sayı', 'b' => 'Yüzde', 'bEk' => '%', 'baslik' => 'Sonuç', 'pct' => false, 'yon' => null],
    'kac' => ['ad' => 'Yüzde kaçı?', 'a' => 'Parça (X)', 'b' => 'Bütün (Y)', 'bEk' => '', 'baslik' => 'X, Y\'nin yüzde kaçı', 'pct' => true, 'yon' => null],
    'degisim' => ['ad' => 'Yüzde değişim', 'a' => 'Eski değer', 'b' => 'Yeni değer', 'bEk' => '', 'baslik' => 'Yüzde değişim', 'pct' => true, 'yon' => null],
    'ekle' => ['ad' => 'Yüzde ekle / çıkar', 'a' => 'Sayı', 'b' => 'Yüzde', 'bEk' => '%', 'baslik' => 'Sonuç', 'pct' => false, 'yon' => ['artis' => 'Ekle (+)', 'azalis' => 'Çıkar (−)']],
    'asil' => ['ad' => 'Asıl değeri bul', 'a' => 'Değişim sonrası değer', 'b' => 'Yüzde', 'bEk' => '%', 'baslik' => 'Asıl değer', 'pct' => false, 'yon' => ['artis' => 'Artış sonrası', 'azalis' => 'İndirim sonrası']],
];
$m = $modlar[$in['mod']];
$fmt = static fn (float $n): string => App\Core\Num::format($n, 4);
$ana = $sonuc ? ($m['pct'] ? ($sonuc['sonuc'] < 0 ? '-%' : '%') . $fmt(abs($sonuc['sonuc'])) : $fmt($sonuc['sonuc'])) : '—';
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'Birinci'), str_starts_with($hata, 'Başlangıç') => 'a',
    str_starts_with($hata, 'İkinci'), str_starts_with($hata, '%100') => 'b',
    str_starts_with($hata, 'Sayıları') => array_keys(array_filter(['a' => is_nan(App\Core\Num::parse($in['a']) ?? 0.0), 'b' => is_nan(App\Core\Num::parse($in['b']) ?? 0.0)])),
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="yuzde-hata"' : '';
?>
<script type="application/json" id="yuzde-data"><?= json_encode($modlar, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<div class="tool-layout" data-yuzde>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="yuzde-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="yuzde-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="yuzde-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Hesaplama türü</span>
      <select name="mod">
        <?php foreach ($modlar as $k => $x): ?><option value="<?= e($k) ?>" <?= $in['mod'] === $k ? 'selected' : '' ?>><?= e($x['ad']) ?></option><?php endforeach; ?>
      </select>
      <small data-js-hide>Türü değiştirdikten sonra alan adları hesapla düğmesine basınca güncellenir.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span data-lbl="a"><?= e($m['a']) ?></span>
        <input type="text" name="a" inputmode="decimal" autocomplete="off" value="<?= e($in['a']) ?>" placeholder="Örn. 250" aria-required="true"<?= $inv('a') ?>>
      </label>
      <label class="fld"><span data-lbl="b"><?= e($m['b']) ?></span>
        <span class="input-suffix"><input type="text" name="b" inputmode="decimal" autocomplete="off" value="<?= e($in['b']) ?>" placeholder="Örn. 18" aria-required="true"<?= $inv('b') ?>><b data-lbl="bEk"><?= e($m['bEk']) ?></b></span>
      </label>
    </div>
    <fieldset data-f="yon">
      <legend>Yön <small data-js-hide>(yalnızca "Yüzde ekle / çıkar" ve "Asıl değeri bul" için)</small></legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="yon" value="artis" <?= $in['yon'] === 'artis' ? 'checked' : '' ?>><span data-lbl="artis"><?= e($m['yon']['artis'] ?? 'Artış') ?></span></label>
        <label><input type="radio" name="yon" value="azalis" <?= $in['yon'] === 'azalis' ? 'checked' : '' ?>><span data-lbl="azalis"><?= e($m['yon']['azalis'] ?? 'Azalış') ?></span></label>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="baslik"><?= e($m['baslik']) ?></span><b data-o="ana"><?= e($ana) ?></b></div>
    <table class="tbl" id="yz-sonuc">
      <caption class="sr-only">Yüzde hesaplama sonucu</caption>
      <tbody>
        <tr><td>Açıklama</td><td class="r" data-o="metin"><?= $sonuc ? e($sonuc['metin']) : '—' ?></td></tr>
        <tr data-f="fark"<?= $sonuc && $sonuc['fark'] !== null ? '' : ' hidden' ?>><td>Fark</td><td class="r" data-o="fark"><?= $sonuc && $sonuc['fark'] !== null ? e($fmt($sonuc['fark'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#yz-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Sonuçlar en fazla 4 ondalık basamakla gösterilir. Eksi sayılar için başa "-" yazın.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('yuzde') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/yuzde.js')) ?>" defer></script>
<?php $this->end(); ?>
