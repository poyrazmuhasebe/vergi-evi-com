<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Maas\Bordro;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$o = static fn (string $k): string => $s ? tl($s[$k]) . ' TL' : '—';
$m = static fn (string $k): string => $s ? ($s[$k] > 0 ? '−' : '') . tl($s[$k]) . ' TL' : '—';
$secili = array_flip($in['g']);
$inv = static fn (bool $x): string => $x ? ' aria-invalid="true" aria-describedby="tatilmesai-hata"' : '';
$hataBrut = $hata && (str_starts_with($hata, 'Aylık brüt') || str_starts_with($hata, 'Tutar ve'));
$hataSaat = $hata && (str_starts_with($hata, 'Kısmi') || str_starts_with($hata, 'Çalıştığınız'));
$hataKum = $hata && str_starts_with($hata, 'Kümülatif');
?>
<div class="tool-layout" data-tatilmesai data-gunluk-saat="<?= e((string) $gunlukSaat) ?>" data-bu-ay="<?= (int) $buAy ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="tatilmesai-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="tatilmesai-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Aylık brüt ücret</span>
      <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 45.000,00"<?= $inv($hataBrut) ?>><b>TL</b></span>
      <small>Günlük ücret = aylık brüt / 30.</small>
    </label>
    <fieldset>
      <legend><?= (int) $yil ?> yılında çalıştığınız resmî tatil günleri</legend>
      <div class="tatilmesai-gunler"<?= $inv($hataSaat && str_starts_with((string) $hata, 'Çalıştığınız')) ?>>
        <?php foreach ($gunler as $t => [$ad, $deger, $gunAdi]): ?>
          <label class="check"><input type="checkbox" name="g[]" value="<?= e($t) ?>" data-deger="<?= e((string) $deger) ?>"<?= isset($secili[$t]) ? ' checked' : '' ?>>
            <span><?= e(substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.' . substr($t, 0, 4)) ?> <?= e($ad) ?> <small>(<?= e($gunAdi) ?><?= $deger < 1 ? ', öğleden sonra · 0,5 gün' : '' ?>)</small></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Kısmi çalışma (saat)</span>
        <span class="input-suffix"><input type="text" name="saat" inputmode="decimal" autocomplete="off" value="<?= e($in['saat']) ?>" placeholder="Örn. 4"<?= $inv($hataSaat && !str_starts_with((string) $hata, 'Çalıştığınız')) ?>><b>saat</b></span>
        <small>Listede işaretlemediğiniz, tatil gününde yalnızca birkaç saat çalıştığınız süre.</small></label>
      <label class="fld"><span>Ödendiği bordro ayı</span>
        <select name="ay">
          <option value="">Otomatik</option>
          <?php foreach (Bordro::AYLAR as $i => $ad): ?>
            <option value="<?= $i + 1 ?>"<?= $in['ay'] === (string) ($i + 1) ? ' selected' : '' ?>><?= e($ad) ?></option>
          <?php endforeach; ?>
        </select>
        <small>Otomatik: son işaretlenen tatilin ayı.</small></label>
    </div>
    <details class="adv"<?= $in['kum'] !== '' ? ' open' : '' ?>>
      <summary>Gelir vergisi için kümülatif matrah</summary>
      <label class="fld mt-3"><span>Bordro ayından önceki kümülatif GV matrahı</span>
        <span class="input-suffix"><input type="text" name="kum" inputmode="decimal" autocomplete="off" value="<?= e($in['kum']) ?>" placeholder="Boş: önceki aylar aynı ücret"<?= $inv($hataKum) ?>><b>TL</b></span>
        <small>Önceki ayın bordrosundaki "kümülatif matrah". Boş bırakılırsa yıl başından beri her ay aynı brüt ücretin alındığı varsayılır.</small></label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Bayram mesaisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Brüt ek ücret</span><b data-o="brut"><?= $o('brut') ?></b></div>
    <table class="tbl" id="tatilmesai-sonuc">
      <caption class="sr-only">Resmî tatil çalışma ücreti</caption>
      <tbody>
        <tr><td>Günlük brüt ücret</td><td class="r" data-o="gunluk"><?= $o('gunluk') ?></td></tr>
        <tr><td>Saatlik brüt ücret</td><td class="r" data-o="saatlik"><?= $o('saatlik') ?></td></tr>
        <tr><td>Çalışılan tatil günü</td><td class="r" data-o="gunSayisi"><?= $s ? e(Num::format($s['gunSayisi']) . ' gün (' . $s['tam'] . ' tam, ' . $s['yarim'] . ' yarım)') : '—' ?></td></tr>
        <tr><td>Gün karşılığı ek ücret</td><td class="r" data-o="gunEk"><?= $o('gunEk') ?></td></tr>
        <tr><td>Kısmi çalışma karşılığı</td><td class="r" data-o="saatEk"><?= $o('saatEk') ?></td></tr>
        <tr class="total"><td>Brüt ek ücret</td><td class="r" data-o="brut2"><?= $o('brut') ?></td></tr>
        <tr><td>SGK işçi payı (%<?= e(Num::format($p['sgkIsci'])) ?>)</td><td class="r" data-o="sgk"><?= $m('sgk') ?></td></tr>
        <tr><td>İşsizlik işçi payı (%<?= e(Num::format($p['issizlikIsci'])) ?>)</td><td class="r" data-o="issizlik"><?= $m('issizlik') ?></td></tr>
        <tr><td>Gelir vergisi</td><td class="r" data-o="gv"><?= $m('gv') ?></td></tr>
        <tr><td>Damga vergisi</td><td class="r" data-o="damga"><?= $m('damga') ?></td></tr>
        <tr class="total"><td>Yaklaşık net ek ücret</td><td class="r" data-o="net"><?= $o('net') ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#tatilmesai-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bordro ayı: <span data-o="ay"><?= $s ? e(Bordro::AYLAR[$s['ay'] - 1]) : '—' ?></span>; kullanılan önceki kümülatif matrah: <span data-o="kumulatif"><?= $o('kumulatif') ?></span>.
      <?= e($p['yil']) ?> parametreleri: brüt asgari ücret <?= tl($p['asgari']) ?>&nbsp;TL, SGK tavanı <?= tl($p['tavan']) ?>&nbsp;TL, ücret tarifesi, damga binde <?= e(Num::format($p['damgaBinde'])) ?>.
      Kesintiler, ayın bordrosunun ek ücretli ve ek ücretsiz hesabı arasındaki farktır; net tutar yaklaşıktır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['tatilmesai_gunluk_saat']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= $this->insert('tool:maas/bordro-js') ?>
<?= App\Core\Formul\Arac::istemciBlogu('tatilmesai') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/tatilmesai.js')) ?>" defer></script>
<?php $this->end(); ?>
