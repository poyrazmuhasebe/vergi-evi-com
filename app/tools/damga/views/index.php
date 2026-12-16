<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc ?? ['matrah' => 0, 'binde' => $turler[$in['tur']]['binde'] ?? 0, 'hesaplanan' => 0, 'sinirli' => false, 'vergi' => 0];
$bt = static fn (float $n): string => str_replace('.', ',', rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.'));
// Hata varsa sıfır yerine boş sonuç gösterilir (JS'deki temizle(false) ile aynı).
$tlv = static fn (float $n): string => ($hata || $sonuc === null) ? '—' : tl($n) . ' TL';
?>
<div class="tool-layout arac-damga" data-damga data-ust="<?= e((string) $p['ust']) ?>">
<?php
// Erişilebilirlik: sunucu hatasında hatalı alan (Calculator::form mesajına göre) işaretlenir ve hata mesajına bağlanır.
$hataAlan = match (true) {
    !$hata => null,
    $hata === App\Tools\Damga\Calculator::TUR_HATA => 'tur',
    $hata === App\Tools\Damga\Calculator::SURE_HATA => 'sure',
    $hata === App\Tools\Damga\Calculator::ORAN_GIRIN => 'oran',
    str_starts_with($hata, 'Damga vergisi oranı') => $in['tur'] === 'ozel' ? 'oran' : null,
    $hata === App\Tools\Damga\Calculator::BICIM_HATA, str_starts_with($hata, 'Belge tutarını'), str_starts_with($hata, 'Aylık kira') => $in['tur'] === 'kira' ? 'aylik' : 'tutar',
    default => null,
};
$inv = static fn (string $n): string => $hataAlan === $n ? ' aria-invalid="true" aria-describedby="damga-hata"' : '';
?>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="damga-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="damga-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="damga-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Belge türü</span>
      <select name="tur"<?= $inv('tur') ?>>
        <?php foreach ($turler as $k => $t): ?>
          <option value="<?= e($k) ?>" data-binde="<?= $t['binde'] === null ? '' : e((string) $t['binde']) ?>" <?= $in['tur'] === $k ? 'selected' : '' ?>><?= e($t['etiket']) ?><?= $t['binde'] === null ? '' : ' (binde ' . e($bt($t['binde'])) . ')' ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div data-show="genel">
      <label class="fld"><span>Belge tutarı</span>
        <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 1.000.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
        <small>Sözleşme bedeli, taahhüt veya teminat tutarı ya da brüt ücret (KDV hariç bedel).</small></label>
    </div>
    <div class="fld-row" data-show="kira">
      <label class="fld"><span>Aylık kira (kira sözleşmesi için)</span>
        <span class="input-suffix"><input type="text" name="aylik" inputmode="decimal" autocomplete="off" value="<?= e($in['aylik']) ?>" placeholder="Örn. 25.000,00"<?= $inv('aylik') ?>><b>TL</b></span></label>
      <label class="fld"><span>Sözleşme süresi</span>
        <span class="input-suffix"><input type="number" name="sure" min="1" max="1200" step="1" value="<?= e($in['sure']) ?>" aria-required="true"<?= $inv('sure') ?>><b>ay</b></span>
        <small>Sözleşmedeki kira süresi (1–1200 ay). Süresiz sözleşmeler için Kanunda ve tebliğlerde açık matrah kuralı yoktur; matrahı vergi dairesinden veya özelgeyle teyit edin.</small></label>
    </div>
    <div data-show="ozel">
      <label class="fld"><span>Damga vergisi oranı (diğer belge türü için)</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 9,48" aria-required="true"<?= $inv('oran') ?>><b>‰</b></span>
        <small>Binde olarak girin.</small></label>
    </div>
    <p class="fld-note small mt-0 mb-0">Nispi vergiye tabi kağıt birden fazla asıl nüsha olarak imzalansa da vergi yalnızca bir nüsha için ödenir (488 sayılı Kanun md. 5).</p>
    <button class="btn btn-primary btn-block mt-4" type="submit">Damga vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ödenecek damga vergisi</span><b data-o="vergi"><?= $tlv($v['vergi']) ?></b></div>
    <table class="tbl" id="damga-sonuc">
      <caption class="sr-only">Damga vergisi hesap sonucu</caption>
      <tbody>
        <tr><td>Matrah</td><td class="r" data-o="matrah"><?= $tlv($v['matrah']) ?></td></tr>
        <tr><td>Oran</td><td class="r" data-o-binde>binde <?= e($bt((float) $v['binde'])) ?></td></tr>
        <tr><td>Hesaplanan vergi</td><td class="r" data-o="hesaplanan"><?= $tlv($v['hesaplanan']) ?></td></tr>
        <tr class="total"><td>Ödenecek damga vergisi</td><td class="r" data-o="vergi2"><?= $tlv($v['vergi']) ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-warning mt-4" data-o-sinir <?= $v['sinirli'] ? '' : 'hidden' ?>>
      Hesaplanan vergi kağıt başına üst sınırı aştığı için <?= e(tl($p['ust'])) ?>&nbsp;TL ile sınırlandı.
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#damga-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: kağıt başına üst sınır <?= e(tl($p['ust'])) ?>&nbsp;TL (488 sayılı Kanun md. 14). Formül: vergi = matrah × binde oran ÷ 1.000; nispi vergide nüsha sayısı hesaba girmez. Oran ve tutarlar resmî kaynaklardan izlenir ve değiştiğinde güncellenir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('damga') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/damga.js')) ?>" defer></script>
<?php $this->end(); ?>
