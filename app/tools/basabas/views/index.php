<?php
/** @var App\Core\View $this */
use App\Tools\Basabas\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarları ve miktarı'
            ? array_values(array_filter($a, static fn (string $n): bool => ($x = App\Core\Num::parse($in[$n])) !== null && is_nan($x)))
            : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="basabas-hata"' : '';
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$mik = static fn (?float $n, ?int $adet = null): string => $n === null ? '—' : tl($n) . ($adet !== null ? ' (' . number_format($adet, 0, ',', '.') . ' adet)' : '');
$pct = static fn (?float $n): string => $n === null ? '—' : '%' . tl($n);
$alan = static function (string $ad, string $etiket, string $ek, string $ph, string $not) use ($in, $inv): string {
    return '<label class="fld"><span>' . e($etiket) . '</span><span class="input-suffix"><input type="text" name="' . e($ad) . '" inputmode="decimal" autocomplete="off" value="'
        . e($in[$ad]) . '" placeholder="' . e($ph) . '"' . $inv($ad) . '><b>' . e($ek) . '</b></span>' . ($not !== '' ? '<small>' . e($not) . '</small>' : '') . '</label>';
};
?>
<div class="tool-layout arac-basabas" data-basabas>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="basabas-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="basabas-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="basabas-hata-js" data-err hidden role="alert"></div>
    <?= $alan('sabit', 'Dönemin sabit giderleri', 'TL', 'Örn. 300.000,00', 'Kira, personel, amortisman gibi satış miktarıyla değişmeyen giderler (ay ya da yıl).') ?>
    <div class="fld-row">
      <?= $alan('fiyat', 'Birim satış fiyatı', 'TL', 'Örn. 250,00', 'KDV hariç.') ?>
      <?= $alan('degisken', 'Birim değişken maliyet', 'TL', 'Örn. 150,00', 'Hammadde, komisyon, paketleme vb.') ?>
    </div>
    <details class="adv"<?= $in['hedef'] !== '' || $in['plan'] !== '' ? ' open' : '' ?>>
      <summary>Hedef kâr ve güvenlik marjı (isteğe bağlı)</summary>
      <?= $alan('hedef', 'Hedef kâr (aynı dönem)', 'TL', 'Örn. 100.000,00', 'Vergi öncesi faaliyet kârı.') ?>
      <?= $alan('plan', 'Planlanan / beklenen satış miktarı', 'adet', 'Örn. 5.000', '') ?>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Başabaş noktasını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Başabaş satış miktarı</span><b data-o="ana"><?= $v ? e(number_format($v['bepAdet'], 0, ',', '.')) . ' adet' : '—' ?></b></div>
    <table class="tbl" id="basabas-sonuc">
      <caption class="sr-only">Başabaş noktası analizi</caption>
      <tbody>
        <tr><td>Birim katkı payı</td><td class="r" data-o="katki"><?= $tlx($v['katki'] ?? null) ?></td></tr>
        <tr><td>Katkı payı oranı</td><td class="r" data-o="katkiOrani"><?= $pct($v['katkiOrani'] ?? null) ?></td></tr>
        <tr><td>Başabaş miktarı</td><td class="r" data-o="bepMiktar"><?= $mik($v['bepMiktar'] ?? null) ?></td></tr>
        <tr class="total"><td>Başabaş satış tutarı</td><td class="r" data-o="bepTutar"><?= $tlx($v['bepTutar'] ?? null) ?></td></tr>
        <tr><td>Hedef kâr için gereken miktar</td><td class="r" data-o="hedefMiktar"><?= $mik($v['hedefMiktar'] ?? null, $v['hedefAdet'] ?? null) ?></td></tr>
        <tr><td>Hedef kâr için gereken satış tutarı</td><td class="r" data-o="hedefTutar"><?= $tlx($v['hedefTutar'] ?? null) ?></td></tr>
        <tr><td>Planlanan satış tutarı</td><td class="r" data-o="planSatis"><?= $tlx($v['planSatis'] ?? null) ?></td></tr>
        <tr><td>Planlanan satışta kâr / zarar</td><td class="r" data-o="planKar"><?= $tlx($v['planKar'] ?? null) ?></td></tr>
        <tr><td>Güvenlik marjı (miktar)</td><td class="r" data-o="guvenlikMiktar"><?= $mik($v['guvenlikMiktar'] ?? null) ?></td></tr>
        <tr><td>Güvenlik marjı oranı</td><td class="r" data-o="guvenlikOrani"><?= $pct($v['guvenlikOrani'] ?? null) ?></td></tr>
        <tr><td>Faaliyet kaldıracı</td><td class="r" data-o="kaldirac"><?= isset($v['kaldirac']) ? e(tl($v['kaldirac'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#basabas-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Başabaş miktarı = sabit giderler ÷ (fiyat − değişken maliyet). Tam adet yukarı yuvarlanır; tutarlar yuvarlanmamış miktar üzerinden hesaplanır. Güvenlik marjı ve kaldıraç yalnız planlanan miktar girildiğinde gösterilir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="basabas-js"><?= json_encode(['HM' => Calculator::HATA_ALAN], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('basabas') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/basabas.js')) ?>" defer></script>
<?php $this->end(); ?>
