<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $v): string => str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
$s = $sonuc;
$o = static fn (string $k): string => $s ? tl($s[$k]) . ' TL' : '—';
$asim = $s && $s['saatToplam'] > $fm['yillikSinir'];
// Erişilebilirlik: sunucu hatasında hatalı alan (FazlaMesai mesajına göre) işaretlenir ve hata mesajına bağlanır.
$sayi = static fn (string $k): ?float => App\Core\Num::parse($in[$k]);
$nan = static fn (string $k): bool => ($x = $sayi($k)) !== null && is_nan($x);
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'Tutar ve saatleri') => array_values(array_filter(['brut', 'saat50', 'saat25', 'kum'], $nan)),
    str_starts_with($hata, 'Aylık brüt') => 'brut',
    // İki saat alanını ilgilendiren hatalarda aralık dışındaki (ya da ikisi birden boşsa iki) alan işaretlenir.
    str_starts_with($hata, 'Saat sayıları') => array_keys(array_filter(['saat50' => ($x = $sayi('saat50') ?? 0.0) < 0 || $x > 1000, 'saat25' => ($y = $sayi('saat25') ?? 0.0) < 0 || $y > 1000])),
    str_starts_with($hata, 'Fazla çalışma ya da') => ['saat50', 'saat25'],
    str_starts_with($hata, 'Kümülatif matrah') => 'kum',
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="fazlamesai-hata"' : '';
?>
<div class="tool-layout arac-fazlamesai" data-fazlamesai data-aylik-saat="<?= e((string) $fm['aylikSaat']) ?>" data-sinir="<?= (int) $fm['yillikSinir'] ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="fazlamesai-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="fazlamesai-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="fazlamesai-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Aylık brüt ücret</span>
      <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 45.000,00" required<?= $inv('brut') ?>><b>TL</b></span>
      <small>Saatlik ücret = aylık brüt / <?= e($pct($fm['aylikSaat'])) ?> saat.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Fazla çalışma (%50 zamlı)</span>
        <span class="input-suffix"><input type="text" name="saat50" inputmode="decimal" autocomplete="off" value="<?= e($in['saat50']) ?>" placeholder="Örn. 10"<?= $inv('saat50') ?>><b>saat</b></span>
        <small>Haftalık 45 saati aşan süre.</small></label>
      <label class="fld"><span>Fazla sürelerle çalışma (%25)</span>
        <span class="input-suffix"><input type="text" name="saat25" inputmode="decimal" autocomplete="off" value="<?= e($in['saat25']) ?>" placeholder="Örn. 0"<?= $inv('saat25') ?>><b>saat</b></span>
        <small>Sözleşme süresi ile 45 saat arası.</small></label>
    </div>
    <details class="adv"<?= $in['kum'] !== '' ? ' open' : '' ?>>
      <summary>Gelir vergisi için kümülatif matrah</summary>
      <label class="fld mt-3"><span>Fazla mesai öncesi kümülatif GV matrahı</span>
        <span class="input-suffix"><input type="text" name="kum" inputmode="decimal" autocomplete="off" value="<?= e($in['kum']) ?>" placeholder="Boş: Ocak ayı varsayılır"<?= $inv('kum') ?>><b>TL</b></span>
        <small>Yıl başından bu yana, bu ayın maaşı dâhil gelir vergisi matrahı (bordrodaki "kümülatif matrah"). Boş bırakılırsa yalnız Ocak maaşının matrahı kullanılır.</small></label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Fazla mesaiyi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Fazla mesai brüt ücreti</span><b data-o="brut"><?= $o('brut') ?></b></div>
    <table class="tbl" id="fm-sonuc">
      <caption class="sr-only">Fazla mesai hesabı</caption>
      <tbody>
        <tr><td>Saatlik brüt ücret</td><td class="r" data-o="saatlik"><?= $o('saatlik') ?></td></tr>
        <tr><td>%50 zamlı saat ücreti</td><td class="r" data-o="saatlik50"><?= $o('saatlik50') ?></td></tr>
        <tr><td>%25 zamlı saat ücreti</td><td class="r" data-o="saatlik25"><?= $o('saatlik25') ?></td></tr>
        <tr><td>Fazla çalışma ücreti</td><td class="r" data-o="fazlaCalisma"><?= $o('fazlaCalisma') ?></td></tr>
        <tr><td>Fazla sürelerle çalışma ücreti</td><td class="r" data-o="fazlaSure"><?= $o('fazlaSure') ?></td></tr>
        <tr class="total"><td>Toplam brüt</td><td class="r" data-o="brut2"><?= $o('brut') ?></td></tr>
        <tr><td>SGK işçi payı (%<?= e($pct($p['sgkIsci'])) ?>)</td><td class="r" data-o="sgk"><?= $o('sgk') ?></td></tr>
        <tr><td>İşsizlik işçi payı (%<?= e($pct($p['issizlikIsci'])) ?>)</td><td class="r" data-o="issizlik"><?= $o('issizlik') ?></td></tr>
        <tr><td>Gelir vergisi</td><td class="r" data-o="gv"><?= $o('gv') ?></td></tr>
        <tr><td>Damga vergisi</td><td class="r" data-o="damga"><?= $o('damga') ?></td></tr>
        <tr class="total"><td>Yaklaşık net fazla mesai</td><td class="r" data-o="net"><?= $o('net') ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-warning mt-4" data-warn <?= $asim ? '' : 'hidden' ?>>Girilen toplam süre yıllık <?= (int) $fm['yillikSinir'] ?> saatlik fazla çalışma sınırını aşıyor (4857 md. 41/8).</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#fm-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Kullanılan kümülatif matrah: <span data-o="kumulatif"><?= $o('kumulatif') ?></span>. <?= e($p['yil']) ?> parametreleri: SGK tavanı <?= tl($p['tavan']) ?>&nbsp;TL,
      ücret tarifesi, damga binde <?= e($pct($p['damgaBinde'])) ?>. Asgari ücret istisnasının maaşta kullanıldığı varsayılır; net tutar yaklaşıktır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= $this->insert('tool:maas/bordro-js') ?>
<?= App\Core\Formul\Arac::istemciBlogu('fazlamesai') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/fazlamesai.js')) ?>" defer></script>
<?php $this->end(); ?>
