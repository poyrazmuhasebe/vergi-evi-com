<?php
/** @var App\Core\View $this */
use App\Tools\Memurzam\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$pct = static fn (float $n): string => '%' . number_format($n, 2, ',', '.');
$tur = $in['tur'] === 'brut' ? 'brüt' : 'net';
$secili = in_array($in['donem'], $donemler, true) ? $in['donem'] : ($donemler[0] ?? '');
$onceki = $secili !== '' ? Calculator::oncekiDonem($secili) : '';
// Erişilebilirlik: hata mesajı → hatalı alan(lar); aynı tablo betikte de kullanılır (JS ve sunucu aynı alanları işaretler).
$hataMap = [
    'Zam dönemi' => ['donem_zam'],
    'Mevcut maaşı' => ['maas'],
    'Maaşı yalnızca' => ['maas'],
    'Önceki 6 aylık enflasyon' => ['enf'],
    '6 aylık enflasyon' => ['enf'],
    'Enflasyon oranını' => ['enf'],
];
$hataAlan = [];
foreach ($hata ? $hataMap : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="memurzam-hata"' : '';
?>
<div class="tool-layout" data-memurzam>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="memurzam-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="memurzam-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="memurzam-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Zam dönemi</span>
      <select name="donem_zam"<?= $inv('donem_zam') ?>>
        <?php foreach ($donemler as $d): ?><option value="<?= e($d) ?>" <?= $d === $secili ? 'selected' : '' ?>><?= e(Calculator::donemAdi($d)) ?> (toplu sözleşme %<?= e(tl($tsz[$d], 0)) ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <fieldset>
      <legend>Girdiğiniz maaş</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="tur" value="net" <?= $in['tur'] === 'net' ? 'checked' : '' ?>><span>Net</span></label>
        <label><input type="radio" name="tur" value="brut" <?= $in['tur'] === 'brut' ? 'checked' : '' ?>><span>Brüt</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Mevcut aylık maaş</span>
      <span class="input-suffix"><input type="text" name="maas" inputmode="decimal" autocomplete="off" value="<?= e($in['maas']) ?>" placeholder="Örn. 60.000,00"<?= $inv('maas') ?>><b>TL</b></span>
      <small>Zam döneminden önceki 6 ayda aldığınız maaş.</small>
    </label>
    <label class="fld"><span>Önceki 6 aylık enflasyon (<span data-yari><?= e($onceki !== '' ? Calculator::donemAdi($onceki) . ' – ' . ($onceki[5] === '0' ? 'Haziran ' : 'Aralık ') . substr($onceki, 0, 4) : '') ?></span>)</span>
      <span class="input-suffix"><input type="text" name="enf" inputmode="decimal" autocomplete="off" value="<?= e($in['enf']) ?>" placeholder="Örn. 12,50"<?= $inv('enf') ?>><b>%</b></span>
      <small>TÜİK'in açıkladığı 6 aylık TÜFE değişimi. Henüz açıklanmadıysa alan boş gelir; değeri siz girersiniz.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Zam tutarını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Zamlı <span data-o-tur><?= e($tur) ?></span> maaş (yaklaşık)</span><b data-o="yeniMaas"><?= $v ? e(tl($v['yeniMaas'])) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="memurzam-sonuc">
      <caption class="sr-only">Memur maaş zammı hesaplama sonucu</caption>
      <tbody>
        <tr><td>Önceki dönem toplu sözleşme artışı</td><td class="r" data-o="onceki"><?= $v ? e($pct($v['onceki'])) : '—' ?></td></tr>
        <tr><td>6 aylık enflasyon</td><td class="r" data-o="enf"><?= $v ? e($pct($v['enf'])) : '—' ?></td></tr>
        <tr><td>Enflasyon farkı</td><td class="r" data-o="fark"><?= $v ? e($pct($v['fark'])) : '—' ?></td></tr>
        <tr><td>Yeni dönem toplu sözleşme artışı</td><td class="r" data-o="yeniOran"><?= $v ? e($pct($v['yeniOran'])) : '—' ?></td></tr>
        <tr><td>Toplam artış oranı</td><td class="r" data-o="toplamArtis"><?= $v ? e($pct($v['toplamArtis'])) : '—' ?></td></tr>
        <tr><td>Artış tutarı</td><td class="r" data-o="artisTutari"><?= $v ? e(tl($v['artisTutari'])) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Zamlı maaş</td><td class="r" data-o="yeniMaas2"><?= $v ? e(tl($v['yeniMaas'])) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-o-sifir <?= $v && $v['fark'] <= 0 ? '' : 'hidden' ?>>
      6 aylık enflasyon önceki dönemin toplu sözleşme artışını aşmadığı için enflasyon farkı oluşmaz; yalnızca toplu sözleşme artışı uygulanır.
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#memurzam-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Yaklaşık hesaptır: artış maaşın tamamına aynı oranla uygulanır. Gerçek bordroda katsayılar, ek gösterge, yan ödeme, vergi dilimi ve kesintiler kalem bazında değiştiği için net tutar farklı çıkabilir. Toplu sözleşme oranları: 8. Dönem Toplu Sözleşme (2026 %11 ve %7, 2027 %5 ve %4).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="memurzam-veri"><?= json_encode(['tsz' => $tsz, 'enf' => $enfParam], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="memurzam-js"><?= json_encode(['HM' => $hataMap], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('memurzam') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/memurzam.js')) ?>" defer></script>
<?php $this->end(); ?>
