<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
// Yİ-ÜFE tablosu (App\Core\Yiufe): boş endeks alanı işlem ayından önceki ayın tablo değeriyle doldurulur (Calculator::endeksler).
$yiufe = App\Core\Yiufe::all();
$endeks = $endeks ?? App\Tools\Degerartis\Calculator::endeksler(null, null, null, null, $yiufe);
// Alan altı bilgi: ay + tablo değeri ya da tablo dışı uyarısı (görünüm betiğindeki ay() ile aynı metin).
$ipucu = static function (string $k, string $ad) use ($endeks, $yiufe, $in): string {
    $ym = $endeks['ay'][$k];
    if ($ym === null) {
        return '';
    }
    $v = $yiufe[$ym] ?? null;
    if ($v !== null) {
        return App\Core\Yiufe::label($ym) . ' endeksi: ' . tl($v) . ' (Yİ-ÜFE tablosu)';
    }
    return $in[$k . '_endeks'] !== '' ? App\Core\Yiufe::label($ym) . ' endeksi' : App\Tools\Degerartis\Calculator::eksikUyari($ad, $ym, $yiufe);
};
$yer = static fn (string $k): string => $endeks['ay'][$k] !== null && isset($yiufe[$endeks['ay'][$k]]) ? tl($yiufe[$endeks['ay'][$k]]) : 'Tarihe göre tablodan';
$kaynakAd = static fn (?string $k): string => $k === 'tablo' ? 'tablodan' : 'girilen';
$t = static fn (?array $v, string $k): string => $v ? tl($v[$k]) . ' TL' : '—';
// Erişilebilirlik: sunucu hatasında hatalı alan işaretlenir ve hata mesajına bağlanır.
$hataAlan = $hataAlan ?? null;
// $hataAlan tek alan adı ya da iki alanı birden ilgilendiren hatalarda alan adı dizisidir.
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="degerartis-hata"' : '';
$money = static fn (string $name, string $label, string $val, string $ph, string $help = '', string $attr = ''): string =>
    '<label class="fld"><span>' . e($label) . '</span><span class="input-suffix"><input type="text" name="' . e($name) . '" inputmode="decimal" autocomplete="off" value="' . e($val) . '" placeholder="' . e($ph) . '"' . $attr . $inv($name) . '><b>TL</b></span>'
    . ($help !== '' ? '<small>' . e($help) . '</small>' : '') . '</label>';
?>
<div class="tool-layout arac-degerartis" data-dak data-istisna="<?= e((string) $istisnaVars) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="degerartis-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="degerartis-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="degerartis-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>Alış (tapu) tarihi</span><input type="date" name="alis_tarih" value="<?= e($in['alis_tarih']) ?>" aria-required="true"<?= $inv('alis_tarih') ?>></label>
      <?= $money('alis_bedel', 'Alış bedeli', $in['alis_bedel'], 'Örn. 2.000.000,00', '', ' aria-required="true"') ?>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Satış (tapu) tarihi</span><input type="date" name="satis_tarih" value="<?= e($in['satis_tarih']) ?>" aria-required="true"<?= $inv('satis_tarih') ?>></label>
      <?= $money('satis_bedel', 'Satış bedeli', $in['satis_bedel'], 'Örn. 6.000.000,00', '', ' aria-required="true"') ?>
    </div>
    <div class="fld-row">
      <?= $money('alis_gider', 'Alışta ödenen giderler', $in['alis_gider'], 'Örn. 40.000,00', 'Alıcı payı tapu harcı vb.') ?>
      <?= $money('satis_gider', 'Satışta ödenen giderler', $in['satis_gider'], 'Örn. 90.000,00', 'Satıcı payı tapu harcı, komisyon vb.') ?>
    </div>
    <fieldset>
      <legend>Yİ-ÜFE endeksleme (isteğe bağlı)</legend>
      <div class="fld-row">
        <label class="fld"><span>Alış ayından önceki ay Yİ-ÜFE</span>
          <input type="text" name="alis_endeks" inputmode="decimal" autocomplete="off" value="<?= e($in['alis_endeks']) ?>" placeholder="<?= e($yer('alis')) ?>"<?= $inv('alis_endeks') ?>>
          <small data-ay="alis"><?= e($ipucu('alis', 'Alış')) ?></small></label>
        <label class="fld"><span>Satış ayından önceki ay Yİ-ÜFE</span>
          <input type="text" name="satis_endeks" inputmode="decimal" autocomplete="off" value="<?= e($in['satis_endeks']) ?>" placeholder="<?= e($yer('satis')) ?>"<?= $inv('satis_endeks') ?>>
          <small data-ay="satis"><?= e($ipucu('satis', 'Satış')) ?></small></label>
      </div>
      <small class="muted">Alanları boş bırakırsanız işlem aylarından önceki ayların değeri <a href="<?= e(path('/oranlar/yi-ufe-endeksi')) ?>">Yİ-ÜFE (2003=100) tablosundan</a> alınır; farklı bir değer yazarsanız o kullanılır. Artış %10 veya üzerindeyse maliyet endekslenir.</small>
    </fieldset>
    <details class="adv">
      <summary>İstisna ve diğer gelirler</summary>
      <div class="fld-row mt-3">
        <?= $money('istisna', 'Değer artışı istisnası', $in['istisna'], '150.000,00', $yil . ' tutarı: ' . tl($istisnaVars, 0) . ' TL') ?>
        <?= $money('diger', 'Aynı yıl beyan edilecek diğer gelir matrahı', $in['diger'], 'Örn. 0', 'Vergi bu matrahın üzerine eklenerek hesaplanır.') ?>
      </div>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Değer artış kazancını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Değer artış kazancı vergisi</span><b data-o="vergi"><?= $t($v, 'vergi') ?></b></div>
    <div class="alert alert-info" data-o-durum <?= $v ? '' : 'hidden' ?>>
      <?php if ($v): ?>
        <?= $v['muaf']
            ? e('Satış, ' . $v['sureYil'] . ' yıllık elde tutma süresi dolduktan sonra yapılmış (süre ' . $v['dolum'] . ' günü sona erdi). Değer artışı vergiye tabi değildir.')
            : e('Satış, ' . $v['sureYil'] . ' yıllık elde tutma süresi içinde yapılmış (süre ' . $v['dolum'] . ' günü sona erer; vergisiz satış en erken ' . $v['muafIlkGun'] . '). Kazanç vergiye tabidir.') ?>
      <?php endif; ?>
    </div>
    <div class="alert alert-warning" data-o-endeks-uyari role="note" <?= $v && $endeks['uyari'] ? '' : 'hidden' ?>><?= e(implode(' ', $endeks['uyari'])) ?></div>
    <div class="alert alert-warning" data-o-yildonumu role="note" <?= $v && $v['yildonumu'] ? '' : 'hidden' ?>><?= e(App\Tools\Degerartis\Calculator::YILDONUMU_UYARI) ?></div>
    <?php $farkliYil = $v && substr($in['satis_tarih'], 0, 4) !== (string) $yil; ?>
    <div class="alert alert-info" data-o-yil data-yil="<?= e((string) $yil) ?>" <?= $farkliYil ? '' : 'hidden' ?>>Hesap <?= e((string) $yil) ?> tarifesi ve istisnasıyla yapıldı; satış yılının parametreleri farklı olabilir.</div>
    <table class="tbl" id="dak-sonuc">
      <caption class="sr-only">Değer artış kazancı hesabı</caption>
      <tbody>
        <tr><td>Elde tutma süresi</td><td class="r" data-o="gun"><?= $v ? (int) $v['gun'] . ' gün' : '—' ?></td></tr>
        <tr><td>Maliyet (alış bedeli + giderler)</td><td class="r" data-o="maliyet"><?= $t($v, 'maliyet') ?></td></tr>
        <tr><td>Kullanılan Yİ-ÜFE (alış / satış)</td><td class="r" data-o="endeksDeger"><?= $v && $v['endeksVar'] ? e(tl((float) $endeks['alis']) . ' (' . $kaynakAd($endeks['kaynak']['alis']) . ') / ' . tl((float) $endeks['satis']) . ' (' . $kaynakAd($endeks['kaynak']['satis']) . ')') : '—' ?></td></tr>
        <tr><td>Yİ-ÜFE artışı</td><td class="r" data-o="endeksArtis"><?= $v ? ($v['endeksVar'] ? '%' . tl($v['endeksArtis']) . ($v['endekslendi'] ? ' (endekslendi)' : ' (%10 altı, endekslenmedi)') : 'Girilmedi') : '—' ?></td></tr>
        <tr><td>Endekslenmiş maliyet</td><td class="r" data-o="endeksliMaliyet"><?= $t($v, 'endeksliMaliyet') ?></td></tr>
        <tr><td>Değer artış kazancı</td><td class="r" data-o="kazanc"><?= $t($v, 'kazanc') ?></td></tr>
        <tr><td>İstisna</td><td class="r" data-o="istisna"><?= $t($v, 'istisna') ?></td></tr>
        <tr><td>Vergiye tabi kazanç (matrah)</td><td class="r" data-o="matrah"><?= $t($v, 'matrah') ?></td></tr>
        <tr class="total"><td>Gelir vergisi</td><td class="r" data-o="vergi2"><?= $t($v, 'vergi') ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#dak-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($yil) ?> parametreleri: istisna <?= e(tl($istisnaVars, 0)) ?>&nbsp;TL, ücret dışı gelir vergisi tarifesi (GVK md. 103). Gösterimde kuruşa yuvarlanır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="yiufe-data"><?= json_encode($yiufe, JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/degerartis.js')) ?>" defer></script>
<?php $this->end(); ?>
