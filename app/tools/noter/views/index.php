<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Noter\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="noter-hata"' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$h = $p['harc'];
$u = $p['ucret'];
?>
<div class="tool-layout" data-noter>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="noter-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="noter-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>İşlem</span>
      <select name="islem">
        <?php foreach (C::ISLEMLER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['islem'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld" data-alan="bedel"><span>İşlem bedeli (araç, sözleşme, taşınmaz)</span>
      <span class="input-suffix"><input type="text" name="bedel" inputmode="decimal" autocomplete="off" value="<?= e($in['bedel']) ?>" placeholder="Örn. 750.000,00"<?= $inv('bedel') ?>><b>TL</b></span></label>
    <div class="fld-row">
      <label class="fld" data-alan="imza"><span>İmza sayısı (sözleşme, vekâlet, onay)</span>
        <input type="text" name="imza" inputmode="numeric" autocomplete="off" value="<?= e($in['imza']) ?>" placeholder="<?= (int) C::varsayilanImza($in['islem']) ?>"<?= $inv('imza') ?>></label>
      <label class="fld" data-alan="sayfa"><span>Sayfa sayısı</span>
        <input type="text" name="sayfa" inputmode="numeric" autocomplete="off" value="<?= e($in['sayfa']) ?>" placeholder="1"<?= $inv('sayfa') ?>>
        <small>Yazı ücreti alınan sayfalar: düzenlenen belgenin tüm nüshaları (asıl, dairede kalan, örnekler). Suret işleminde suretin sayfa sayısı.</small></label>
      <label class="fld" data-alan="nusha"><span>Tebliğ nüshası (ihtarname)</span>
        <input type="text" name="nusha" inputmode="numeric" autocomplete="off" value="<?= e($in['nusha']) ?>" placeholder="1"<?= $inv('nusha') ?>></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Noter masrafını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Hesaplanan harç, noter ücreti ve KDV toplamı</span><b data-o="toplam"><?= $tlx($s['toplam'] ?? null) ?></b></div>
    <table class="tbl" id="noter-sonuc">
      <caption class="sr-only">Noter masrafı dökümü</caption>
      <tbody>
        <tr><td>Harç (492 s. Harçlar Kanunu)</td><td class="r" data-o="harc"><?= $tlx($s['harc'] ?? null) ?></td></tr>
        <tr><td>Noter ücreti</td><td class="r" data-o="ucret"><?= $tlx($s['ucret'] ?? null) ?></td></tr>
        <tr><td>Yazı / karşılaştırma ücreti</td><td class="r" data-o="yazi"><?= $tlx($s['yazi'] ?? null) ?></td></tr>
        <tr><td>Tescil ücreti</td><td class="r" data-o="tescil"><?= $tlx($s['tescil'] ?? null) ?></td></tr>
        <tr><td>KDV (%<?= e(Num::format($p['kdv'])) ?>, ücretler üzerinden)</td><td class="r" data-o="kdv"><?= $tlx($s['kdv'] ?? null) ?></td></tr>
        <tr><td>Damga vergisi (binde <?= e(Num::format($p['damgaBinde'])) ?>)</td><td class="r" data-o="damga"><?= $s && $s['damga'] !== null ? $tlx($s['damga']) : '—' ?></td></tr>
        <tr class="total"><td>Toplam</td><td class="r" data-o="toplam2"><?= $tlx($s['toplam'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#noter-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="not"><?php
      if ($s) {
          $not = [];
          if ($s['harcSinir'] === 'alt') { $not[] = 'Harç alt sınırı uygulandı.'; }
          if ($s['harcSinir'] === 'ust') { $not[] = 'Harç üst sınırı uygulandı.'; }
          if ($s['ucretAsgari']) { $not[] = 'Noter ücreti en az tutar (' . tl($u['asgari']) . ' TL) olarak alındı.'; }
          if ($s['islem'] === 'tasinmaz') { $not[] = 'Taşınmaz satışında noter yalnız bu ücreti alır; tapu harcı ve döner sermaye ayrıca ödenir.'; }
          if (in_array($s['islem'], ['arac', 'vekalet', 'imza', 'suret', 'ihtar'], true)) { $not[] = 'Damga vergisi bu işlemde hesaplanmadı (varsa noter ayrıca tahsil eder).'; }
          if ($s['islem'] === 'ihtar') { $not[] = 'İhtarname harcı kaynaklarda 411,60 TL ve 434,30 TL olarak farklı geçiyor; işlem öncesi noterden teyit edin.'; }
          echo e(implode(' ', $not));
      }
    ?></p>
    <p class="result-note">Toplam, tabloda gösterilen kalemlerden oluşur. Araç satışı, vekâletname gibi işlemlerdeki damga vergisi, yol ödeneği, çevirme ücreti ve noterin ayrıca tahsil edebileceği değerli kâğıt bedelleri dahil değildir.</p>
    <p class="result-note"><?= App\Core\BaslikYili::aracYili((string) $tool['slug']) ?> tarifesi: noter ücreti harcın %<?= e(ekli(Num::format($u['oran']), 'si')) ?> (en az <?= e(tl($u['asgari'])) ?>&nbsp;TL), yazı ücreti sayfa başına <?= e(tl($u['yazi'])) ?>&nbsp;TL. Noterlik kendi tahsilat dökümünde küçük farklar olabilir; kesin tutar işlem sırasında verilen makbuzdadır.</p>
  </section>
</div>

<section class="plan-wrap">
  <h2><?= App\Core\BaslikYili::aracYili((string) $tool['slug']) ?> noter harç ve ücretleri</h2>
  <div class="table-wrap" tabindex="0" aria-label="Noter harç ve ücret tablosu">
    <table class="tbl">
      <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Tutar</th></tr></thead>
      <tbody>
        <tr><td>Araç satışı harcı (bedel üzerinden)</td><td class="r">binde <?= e(Num::format($h['arac_binde'])) ?>, en az <?= e(tl($h['arac_min'])) ?>&nbsp;TL</td></tr>
        <tr><td>Bedelli sözleşme harcı (her imza için)</td><td class="r">binde <?= e(Num::format($h['sozlesme_binde'])) ?>; toplam <?= e(tl($h['sozlesme_min'])) ?>–<?= e(tl($h['sozlesme_max'])) ?>&nbsp;TL</td></tr>
        <tr><td>Vekâletname harcı (imza başına)</td><td class="r"><?= e(tl($h['vekalet'])) ?>&nbsp;TL</td></tr>
        <tr><td>Bedelsiz belge imza harcı (imza başına)</td><td class="r"><?= e(tl($h['imza'])) ?>&nbsp;TL</td></tr>
        <tr><td>Suret harcı (sayfa başına)</td><td class="r"><?= e(tl($h['suret'])) ?>&nbsp;TL</td></tr>
        <tr><td>İhtarname / ihbarname harcı (tebliğ nüshası başına)</td><td class="r"><?= e(tl($h['ihtar'])) ?>&nbsp;TL</td></tr>
        <tr><td>Noter ücreti</td><td class="r">harcın %<?= e(ekli(Num::format($u['oran']), 'si')) ?>, en az <?= e(tl($u['asgari'])) ?>&nbsp;TL</td></tr>
        <tr><td>Taşınmaz satış sözleşmesi noter ücreti</td><td class="r">binde <?= e(Num::format($u['tasinmaz_binde'])) ?>; <?= e(tl($u['tasinmaz_min'], 0)) ?>–<?= e(tl($u['tasinmaz_max'], 0)) ?>&nbsp;TL</td></tr>
        <tr><td>Yazı ücreti (sayfa başına)</td><td class="r"><?= e(tl($u['yazi'])) ?>&nbsp;TL</td></tr>
        <tr><td>Tescil ücreti (işlem başına)</td><td class="r"><?= e(tl($u['tescil'])) ?>&nbsp;TL</td></tr>
      </tbody>
    </table>
  </div>
  <?php /* 2027 tarifesi taşınmaz satışının alt/üst sınırını tutar olarak yazmaz (1512 md. 61/A); resmî tutar girilince not kendiliğinden kalkar */
  if (App\Core\BaslikYili::aracYili((string) $tool['slug']) >= 2027 && (float) $u['tasinmaz_min'] === 500.0 && (float) $u['tasinmaz_max'] === 4000.0): ?>
  <p class="result-note">Taşınmaz satışındaki 500–4.000&nbsp;TL sınırı 2026 tarifesindendir. 2027 tarifesi sınırın artırıldığını söyler, tutarını yazmaz; güncel sınırı noterlikten öğrenin.</p>
  <?php endif; ?>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(array_values(C::ANAHTAR)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="noter-js"><?= json_encode(['P' => $p, 'BEDELLI' => C::BEDELLI, 'IMZALI' => C::IMZALI], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('noter') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/noter.js')) ?>" defer></script>
<?php $this->end(); ?>
