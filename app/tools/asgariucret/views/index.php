<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $v): string => str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
$s = $sonuc;
$o = static fn (string $k): string => tl($s[$k]) . ' TL';
// Teşvik seçimi geçersizse teşvikli sütun hesaplanmaz; teşviksiz seçildiğinde teşvikli sütun gizlenir (iki sütun aynı olurdu).
$ot = static fn (string $k): string => $hata ? '—' : $o($k);
$gizli = $in['isyeri'] === 'yok' && !$hata ? ' hidden' : '';
?>
<div class="tool-layout arac-asgariucret" data-asgari>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="asgariucret-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="asgariucret-hata-js" data-err hidden role="alert"></div>
    <table class="tbl asg-param">
      <caption class="sr-only"><?= e($p['yil']) ?> asgari ücret parametreleri</caption>
      <tbody>
        <tr><td><?= e($p['yil']) ?> aylık brüt asgari ücret</td><td class="r"><?= tl($p['asgari']) ?>&nbsp;TL</td></tr>
        <tr><td>SGK işçi / işsizlik işçi</td><td class="r">%<?= e($pct($p['sgkIsci'])) ?> / %<?= e($pct($p['issizlikIsci'])) ?></td></tr>
        <tr><td>İşveren SGK / işsizlik işveren</td><td class="r">%<?= e($pct($p['sgkIsveren'])) ?> / %<?= e($pct($p['issizlikIsveren'])) ?></td></tr>
      </tbody>
    </table>
    <?= $this->insert('tool:maas/tesvik-secimi', ['p' => $p, 'secili' => $in['isyeri'], 'onek' => 'asgariucret', 'inv' => $hata ? ' aria-invalid="true" aria-describedby="asgariucret-hata"' : '']) ?>
    <button class="btn btn-primary btn-block" type="submit">Asgari ücreti hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net asgari ücret (aylık)</span><b data-o="net"><?= $o('net') ?></b></div>
    <table class="tbl" id="asgari-dokum">
      <caption class="sr-only">Asgari ücret dökümü</caption>
      <tbody>
        <tr><td>Brüt asgari ücret</td><td class="r" data-o="brut"><?= $o('brut') ?></td></tr>
        <tr><td>SGK işçi payı</td><td class="r" data-o="sgk"><?= $o('sgk') ?></td></tr>
        <tr><td>İşsizlik sigortası işçi payı</td><td class="r" data-o="issizlik"><?= $o('issizlik') ?></td></tr>
        <tr><td>Gelir vergisi (istisna sonrası)</td><td class="r" data-o="gv"><?= $o('gv') ?></td></tr>
        <tr><td>Damga vergisi (istisna sonrası)</td><td class="r" data-o="damga"><?= $o('damga') ?></td></tr>
        <tr class="total"><td>Net ücret</td><td class="r" data-o="net2"><?= $o('net') ?></td></tr>
        <tr><td>Günlük brüt / net</td><td class="r"><span data-o="gunlukBrut"><?= $o('gunlukBrut') ?></span> / <span data-o="gunlukNet"><?= $o('gunlukNet') ?></span></td></tr>
        <tr><td>Saatlik brüt / net (225 saat)</td><td class="r"><span data-o="saatlikBrut"><?= $o('saatlikBrut') ?></span> / <span data-o="saatlikNet"><?= $o('saatlikNet') ?></span></td></tr>
      </tbody>
    </table>
    <h3 class="ara-h">İşveren maliyeti</h3>
    <div class="table-wrap">
      <table class="tbl" id="asgari-maliyet">
        <thead><tr><th scope="col">Kalem</th><th scope="col" class="r" data-tesvikli<?= $gizli ?>><span data-tesvik-ad><?= e(App\Tools\Maas\Tesvik::etiket($in['isyeri'], $p)) ?></span></th><th scope="col" class="r">Teşviksiz</th></tr></thead>
        <tbody>
          <tr><td>Brüt ücret</td><td class="r" data-tesvikli data-o="brut3"<?= $gizli ?>><?= $o('brut') ?></td><td class="r" data-o="brut4"><?= $o('brut') ?></td></tr>
          <tr><td>İşveren SGK payı</td><td class="r" data-tesvikli data-o="sgkIsverenTesvikli"<?= $gizli ?>><?= $ot('sgkIsverenTesvikli') ?></td><td class="r" data-o="sgkIsverenTesviksiz"><?= $o('sgkIsverenTesviksiz') ?></td></tr>
          <tr><td>İşveren işsizlik payı</td><td class="r" data-tesvikli data-o="issizlikIsveren"<?= $gizli ?>><?= $o('issizlikIsveren') ?></td><td class="r" data-o="issizlikIsveren2"><?= $o('issizlikIsveren') ?></td></tr>
          <tr class="total"><td>Toplam maliyet</td><td class="r" data-tesvikli data-o="maliyetTesvikli"<?= $gizli ?>><?= $ot('maliyetTesvikli') ?></td><td class="r" data-o="maliyetTesviksiz"><?= $o('maliyetTesviksiz') ?></td></tr>
        </tbody>
      </table>
    </div>
    <p class="tesvik-uygulanan" data-tesvik-not><?= e(App\Tools\Maas\Tesvik::uygulanan($in['isyeri'], $p)) ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#asgari-dokum">Dökümü kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: brüt asgari ücret <?= tl($p['asgari']) ?>&nbsp;TL, damga binde <?= e($pct($p['damgaBinde'])) ?>.
      Asgari ücret, gelir ve damga vergisi istisnası kapsamındadır (GVK 23/18, DVK (2) sayılı tablo). Günlük tutar aylık / 30, saatlik tutar aylık / 225 ile bulunur.</p>
  </section>
</div>

<section class="plan-wrap">
  <h2>Aylara göre asgari ücret istisnası</h2>
  <div class="table-wrap" tabindex="0" aria-label="Asgari ücret istisna tablosu, yatay kaydırılabilir">
    <table class="tbl" id="asgari-istisna">
      <thead><tr><th scope="col">Ay</th><th scope="col" class="r">Kümülatif GV matrahı</th><th scope="col" class="r">GV istisnası</th><th scope="col" class="r">Damga istisnası</th><th scope="col" class="r">Net ücret</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($s['aylar'] as $r): ?>
          <tr><td><?= e(App\Tools\Maas\Bordro::AYLAR[$r['ay'] - 1]) ?></td><td class="r"><?= tl($r['kumulatif']) ?></td><td class="r"><?= tl($r['gvIstisna']) ?></td><td class="r"><?= tl($r['dvIstisna']) ?></td><td class="r"><?= tl($r['net']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['sgk_tesvik_imalat', 'sgk_tesvik_diger']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= $this->insert('tool:maas/bordro-js') ?>
<?= App\Core\Formul\Arac::istemciBlogu('asgariucret') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/asgariucret.js')) ?>" defer></script>
<?php $this->end(); ?>
