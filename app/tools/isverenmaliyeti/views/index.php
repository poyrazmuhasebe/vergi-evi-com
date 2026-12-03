<?php
/** @var App\Core\View $this */
use App\Tools\Isverenmaliyeti\Maliyet;
use App\Tools\Maas\Bordro;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $v): string => str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
$o = static fn (string $k): string => $sonuc ? tl($sonuc[$k]) . ' TL' : '—';
$tipAd = ['brut' => 'Brüt ücret', 'net' => 'Net ücret'];
// Erişilebilirlik: sunucu hatasında hatalı alan (Maliyet mesajına göre) işaretlenir ve hata mesajına bağlanır.
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'Ücret türünü') => 'tip',
    str_starts_with($hata, 'İşyeri türünü') => 'isyeri',
    str_starts_with($hata, 'Brüt ücret'), str_starts_with($hata, 'Net ücret') => 'tutar',
    str_starts_with($hata, 'Ayı ') => 'ay',
    str_starts_with($hata, 'Önceki ayların') => 'kum',
    str_starts_with($hata, 'Tutarları') => array_keys(array_filter(['tutar' => is_nan(App\Core\Num::parse($in['tutar']) ?? 0.0), 'kum' => is_nan(App\Core\Num::parse($in['kum']) ?? 0.0)])),
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="isverenmaliyeti-hata"' : '';
?>
<div class="tool-layout" data-isverenmaliyeti>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="isverenmaliyeti-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="isverenmaliyeti-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="isverenmaliyeti-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="ism-tip-lbl">Girdiğiniz tutar</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ism-tip-lbl"<?= $inv('tip') ?>>
        <?php foreach ($tipAd as $k => $ad): ?>
          <label><input type="radio" name="tip" value="<?= e($k) ?>" <?= $in['tip'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>Aylık ücret</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 50.000,00" required<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Net seçildiğinde bu nete ulaşan brüt ücret bulunur. Binlik ayırıcı nokta, ondalık virgül.</small>
    </label>
    <fieldset>
      <legend id="ism-isyeri-lbl">İşyeri türü (Hazine teşviki, 5510 md. 81/1-ı)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ism-isyeri-lbl"<?= $inv('isyeri') ?>>
        <label><input type="radio" name="isyeri" value="imalat" <?= $in['isyeri'] === 'imalat' ? 'checked' : '' ?>><span>İmalat (<?= e($pct($p['puanImalat'])) ?> puan)</span></label>
        <label><input type="radio" name="isyeri" value="diger" <?= $in['isyeri'] === 'diger' ? 'checked' : '' ?>><span>İmalat dışı (<?= e($pct($p['puanDiger'])) ?> puan)</span></label>
        <label><input type="radio" name="isyeri" value="yok" <?= $in['isyeri'] === 'yok' ? 'checked' : '' ?>><span>Teşviksiz</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Hesaplanacak ay</span>
      <select name="ay"<?= $inv('ay') ?>>
        <?php foreach (Bordro::AYLAR as $i => $ad): ?>
          <option value="<?= $i + 1 ?>" <?= $in['ay'] === $i + 1 ? 'selected' : '' ?>><?= e($ad) ?></option>
        <?php endforeach; ?>
      </select>
      <small>Gelir vergisi yıl başından biriken matraha göre hesaplandığı için ay seçimi net ücreti etkiler.</small></label>
    <details class="adv"<?= $in['kum'] !== '' ? ' open' : '' ?>>
      <summary>Önceki ayların kümülatif matrahı</summary>
      <label class="fld mt-3"><span>Önceki aylar kümülatif GV matrahı</span>
        <span class="input-suffix"><input type="text" name="kum" inputmode="decimal" autocomplete="off" value="<?= e($in['kum']) ?>" placeholder="Boş: önceki aylarda aynı ücret"<?= $inv('kum') ?>><b>TL</b></span>
        <small>Bordrodaki "kümülatif vergi matrahı" (seçilen aydan önceki toplam). Boş bırakılırsa Ocak'tan bu yana her ay aynı ücretin ödendiği varsayılır.</small></label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">İşveren maliyetini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam işveren maliyeti</span><b data-o="maliyet"><?= $o('maliyet') ?></b></div>
    <div class="table-wrap" tabindex="0" aria-label="İşveren maliyeti dökümü">
      <table class="tbl" id="im-sonuc">
        <caption class="sr-only">İşveren maliyeti dökümü</caption>
        <tbody>
          <tr><td>Brüt ücret</td><td class="r" data-o="brut"><?= $o('brut') ?></td></tr>
          <tr><td>SGK işçi payı (%<?= e($pct($p['sgkIsci'])) ?>)</td><td class="r" data-o="sgk"><?= $o('sgk') ?></td></tr>
          <tr><td>İşsizlik sigortası işçi payı (%<?= e($pct($p['issizlikIsci'])) ?>)</td><td class="r" data-o="issizlik"><?= $o('issizlik') ?></td></tr>
          <tr><td>Gelir vergisi matrahı</td><td class="r" data-o="gvMatrah"><?= $o('gvMatrah') ?></td></tr>
          <tr><td>Önceki ayların kümülatif matrahı</td><td class="r" data-o="oncekiKumulatif"><?= $o('oncekiKumulatif') ?></td></tr>
          <tr><td>Hesaplanan gelir vergisi</td><td class="r" data-o="hesGv"><?= $o('hesGv') ?></td></tr>
          <tr><td>Asgari ücret gelir vergisi istisnası</td><td class="r" data-o="gvIstisna"><?= $o('gvIstisna') ?></td></tr>
          <tr><td>Gelir vergisi (istisna sonrası)</td><td class="r" data-o="gv"><?= $o('gv') ?></td></tr>
          <tr><td>Damga vergisi (istisna sonrası)</td><td class="r" data-o="damga"><?= $o('damga') ?></td></tr>
          <tr class="total"><td>Net ücret</td><td class="r" data-o="net"><?= $o('net') ?></td></tr>
          <tr><td>İşveren SGK payı (%<?= e($pct($p['sgkIsveren'])) ?>, teşvik öncesi)</td><td class="r" data-o="sgkIsverenTesviksiz"><?= $o('sgkIsverenTesviksiz') ?></td></tr>
          <tr><td>Hazine teşviki (<span data-o-puan><?= $sonuc ? e($pct($sonuc['puan'])) : '—' ?></span> puan)</td><td class="r" data-o="tesvik"><?= $sonuc ? '−' . tl($sonuc['tesvik']) . ' TL' : '—' ?></td></tr>
          <tr><td>İşveren SGK payı (teşvik sonrası)</td><td class="r" data-o="sgkIsveren"><?= $o('sgkIsveren') ?></td></tr>
          <tr><td>İşsizlik sigortası işveren payı (%<?= e($pct($p['issizlikIsveren'])) ?>)</td><td class="r" data-o="issizlikIsveren"><?= $o('issizlikIsveren') ?></td></tr>
          <tr class="total"><td>Toplam işveren maliyeti</td><td class="r" data-o="maliyet"><?= $o('maliyet') ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="alert alert-warning mt-4" data-tavan <?= $sonuc && $sonuc['tavanAsimi'] > 0 ? '' : 'hidden' ?>><?= $sonuc && $sonuc['tavanAsimi'] > 0 ? e(Maliyet::tavanUyari($sonuc['tavanAsimi'], $p)) : '' ?></div>
    <div class="alert alert-warning mt-4" data-taban <?= $sonuc && $sonuc['tabanAlti'] ? '' : 'hidden' ?>><?= e(Bordro::tabanUyari($p)) ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#im-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: brüt asgari ücret <?= tl($p['asgari']) ?>&nbsp;TL, SGK tavanı <?= tl($p['tavan']) ?>&nbsp;TL, SGK işçi %<?= e($pct($p['sgkIsci'])) ?>,
      işsizlik işçi %<?= e($pct($p['issizlikIsci'])) ?>, işveren SGK %<?= e($pct($p['sgkIsveren'])) ?>, işveren işsizlik %<?= e($pct($p['issizlikIsveren'])) ?>, damga binde <?= e($pct($p['damgaBinde'])) ?>.
      Asgari ücret desteği hesaba katılmaz. 12 aylık döküm için <a href="<?= e(path('/araclar/maas-hesaplama')) ?>">maaş hesaplama</a> aracını kullanabilirsiniz.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['sgk_tesvik_imalat', 'sgk_tesvik_diger']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= $this->insert('tool:maas/bordro-js') ?>
<?= App\Core\Formul\Arac::istemciBlogu('isverenmaliyeti') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/isverenmaliyeti.js')) ?>" defer></script>
<?php $this->end(); ?>
