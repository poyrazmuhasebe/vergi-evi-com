<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Desi\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="desi-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$F = static fn (?float $n, int $d = 2): string => $n === null ? '—' : Num::format($n, $d);
$ozel = $in['bolen'] === 'ozel';
$B = $s ? ' ' . $s['birim'] : ''; // sonuç birimi: desi ya da kg (uluslararası / hava kargo seçeneklerinde hacimsel ağırlık)
$iata = $s && $s['yuvarlama'] === 'iata';
$esasBirim = static fn (array $s): string => $s['desiEsas'] ? ' ' . $s['birim'] : ' kg';
$notMetni = static fn (array $s): string => $s['desiEsas']
    ? ($s['birim'] === 'kg' ? 'Hacimsel ağırlık gerçek ağırlıktan büyük ya da eşit olduğu için ücret hacimsel ağırlık üzerinden hesaplanır.' : 'Desi gerçek ağırlıktan büyük ya da eşit olduğu için ücret desi üzerinden hesaplanır.')
    : ($s['birim'] === 'kg' ? 'Gerçek ağırlık hacimsel ağırlıktan büyük olduğu için ücret gerçek ağırlık üzerinden hesaplanır.' : 'Gerçek ağırlık desiden büyük olduğu için ücret kilogram üzerinden hesaplanır.');
?>
<div class="tool-layout" data-desi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="desi-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="desi-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>En</span>
        <span class="input-suffix"><input type="text" name="en" inputmode="decimal" autocomplete="off" value="<?= e($in['en']) ?>" placeholder="Örn. 40"<?= $inv('en') ?>><b>cm</b></span></label>
      <label class="fld"><span>Boy</span>
        <span class="input-suffix"><input type="text" name="boy" inputmode="decimal" autocomplete="off" value="<?= e($in['boy']) ?>" placeholder="Örn. 30"<?= $inv('boy') ?>><b>cm</b></span></label>
      <label class="fld"><span>Yükseklik</span>
        <span class="input-suffix"><input type="text" name="yukseklik" inputmode="decimal" autocomplete="off" value="<?= e($in['yukseklik']) ?>" placeholder="Örn. 20"<?= $inv('yukseklik') ?>><b>cm</b></span></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Koli başı ağırlık (isteğe bağlı)</span>
        <span class="input-suffix"><input type="text" name="agirlik" inputmode="decimal" autocomplete="off" value="<?= e($in['agirlik']) ?>" placeholder="Örn. 5"<?= $inv('agirlik') ?>><b>kg</b></span></label>
      <label class="fld"><span>Koli adedi</span>
        <span class="input-suffix"><input type="text" name="adet" inputmode="numeric" autocomplete="off" value="<?= e($in['adet']) ?>" placeholder="1"<?= $inv('adet') ?>><b>adet</b></span></label>
    </div>
    <label class="fld"><span>Desi böleni</span>
      <select name="bolen"<?= $inv('bolen') ?>>
        <?php foreach ($secenekler as [$ad, $b]): $v = Calculator::deger($b); ?><option value="<?= e($v) ?>"<?= $in['bolen'] === $v ? ' selected' : '' ?>><?= e($ad) ?> — <?= e(Num::format($b, 2)) ?></option><?php endforeach; ?>
        <option value="ozel"<?= $ozel ? ' selected' : '' ?>>Özel bölen (firmanızın değeri)</option>
      </select>
      <small>Resmî bir bölen yoktur; kargo firmanızın tarifesindeki değeri seçin.</small>
    </label>
    <label class="fld" data-ozel><span>Özel bölen (yalnız "Özel bölen" seçiliyse)</span>
      <input type="text" name="ozel_bolen" inputmode="decimal" autocomplete="off" value="<?= e($in['ozel_bolen']) ?>" placeholder="Örn. 4000"<?= $inv('ozel_bolen') ?>></label>
    <fieldset data-yuvarlama>
      <legend id="desi-yuv-lbl">Yuvarlama (koli başına)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="desi-yuv-lbl">
        <?php foreach (Calculator::YUVARLAMA as $k => $ad): ?><label><input type="radio" name="yuvarlama" value="<?= e($k) ?>"<?= $chk('yuvarlama', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
      <small>"Hava kargo (IATA)" seçiliyken bu seçim kullanılmaz; IATA kuralı uygulanır: ölçüler en yakın tam santimetreye, sonuç bir üst 0,5 kg'a yuvarlanır.</small>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ücrete esas değer</span><b data-o="esas" data-f="esas"><?= $s ? e($F($s['esas']) . $esasBirim($s)) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="desi-sonuc">
        <caption class="sr-only">Desi hesabı sonucu</caption>
        <tbody>
          <tr><td>Koli hacmi</td><td class="r" data-o="hacim" data-f="cm3"><?= $s ? e($F($s['hacim'], 0)) . ' cm³' : '—' ?></td></tr>
          <tr><td>Koli hacmi (m³)</td><td class="r" data-o="hacimM3" data-f="m3"><?= $s ? e($F($s['hacimM3'], 4)) . ' m³' : '—' ?></td></tr>
          <tr><td>Bölen</td><td class="r" data-o="bolen" data-f="sayi"><?= $s ? e($F($s['bolen'])) : '—' ?></td></tr>
          <tr><td>Hesaplanan desi / hacimsel ağırlık (yuvarlanmamış)</td><td class="r" data-o="desiHam" data-f="desi"><?= $s ? e($F($s['desiHam'])) . $B : '—' ?></td></tr>
          <tr><td>Koli başı desi / hacimsel ağırlık</td><td class="r" data-o="desiKoli" data-f="desi"><?= $s ? e($F($s['desiKoli'])) . $B : '—' ?></td></tr>
          <tr><td>Toplam (<span data-o="adet" data-f="sayi"><?= $s ? e($F($s['adet'], 0)) : '1' ?></span> koli)</td><td class="r" data-o="toplamDesi" data-f="desi"><?= $s ? e($F($s['toplamDesi'])) . $B : '—' ?></td></tr>
          <tr><td>Toplam gerçek ağırlık</td><td class="r" data-o="toplamKg" data-f="kg"><?= $s ? e($F($s['toplamKg'])) . ' kg' : '—' ?></td></tr>
          <tr class="total"><td>Ücrete esas değer</td><td class="r" data-o="esas" data-f="esas"><?= $s ? e($F($s['esas']) . $esasBirim($s)) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#desi-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-warning" data-buyuk<?= $s && $s['buyukOlcu'] ? '' : ' hidden' ?>>Bir kenar 1.000 cm'yi aşıyor. Ölçülerin santimetre olarak girildiğini kontrol edin; büyük hacimli gönderilerde firmalar ayrı (palet, ağır yük) tarifesi uygular.</div>
    <p class="result-note" data-iata<?= $iata ? '' : ' hidden' ?>>IATA kuralı uygulandı (TACT Rules 3.9.4): ölçüler en yakın tam santimetreye, hacimsel ağırlık bir üst 0,5 kg'a yuvarlandı; yuvarlama seçimi bu seçenekte kullanılmaz.</p>
    <p class="result-note" data-o="not" data-f="not"><?= $s ? e($notMetni($s)) . ' ' : '' ?>Desi için resmî bir standart yoktur; bölen ve yuvarlama kargo firmasının tarifesine göre değişir, faturadaki değer esastır. Bilgilendirme amaçlıdır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="desi-js"><?= json_encode(['SECENEK' => array_map(static fn (array $o): array => [Calculator::deger($o[1]), $o[1], $o[2] ?? 'desi'], $secenekler)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('desi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/desi.js')) ?>" defer></script>
<?php $this->end(); ?>
