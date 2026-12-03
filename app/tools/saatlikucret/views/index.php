<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Saatlikucret\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="saatlikucret-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . "\u{00A0}TL";
$tur = $s['tur'] ?? $in['tur'];
$netSatir = $s && $s['yon'] === 'aylik' && $s['tur'] === 'brut' && $s['ocakNetSaatlik'] > 0;
$brutSatir = $s && $s['yon'] === 'aylik' && $s['tur'] === 'net' && $s['brutSaatlik'] > 0;
$turAd = $tur === 'net' ? 'net' : 'brüt';
?>
<div class="tool-layout" data-saatlikucret>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="saatlikucret-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="saatlikucret-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="su-yon-lbl">Girdiğiniz ücret</legend>
      <div class="seg" role="radiogroup" aria-labelledby="su-yon-lbl">
        <?php foreach (Calculator::YONLER as $k => $ad): ?><label><input type="radio" name="yon" value="<?= e($k) ?>"<?= $chk('yon', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset>
      <legend id="su-tur-lbl">Ücret türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="su-tur-lbl">
        <?php foreach (Calculator::TURLER as $k => $ad): ?><label><input type="radio" name="tur" value="<?= e($k) ?>"<?= $chk('tur', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span data-o="tutarEtiket"><?= $in['yon'] === 'saatlik' ? 'Saatlik ücret' : 'Aylık ücret' ?></span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 45.000,00" aria-required="true"<?= $inv('tutar') ?>><b>TL</b></span>
    </label>
    <label class="fld"><span>Haftalık çalışma süresi</span>
      <span class="input-suffix"><input type="text" name="hafta" inputmode="decimal" autocomplete="off" value="<?= e($in['hafta']) ?>" placeholder="45"<?= $inv('hafta') ?>><b>saat</b></span>
      <small>Tam süreli 45 saat; yer altı maden işlerinde 37,5 saat; kısmi süreli çalışmada sözleşmedeki haftalık süre.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="anaEtiket"><?= ($s['yon'] ?? $in['yon']) === 'saatlik' ? 'Aylık ücret' : 'Saatlik ücret' ?> (<?= e($turAd) ?>)</span><b data-o="ana"><?= $s ? e($tlx($s['yon'] === 'saatlik' ? $s['aylik'] : $s['saatlik'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="saatlikucret-sonuc">
        <caption class="sr-only">Saatlik ve günlük ücret sonucu</caption>
        <tbody>
          <tr><td>Aylık ücret</td><td class="r" data-o="aylik"><?= $tlx($s['aylik'] ?? null) ?></td></tr>
          <tr><td>Haftalık ücret (7 gün)</td><td class="r" data-o="haftalik"><?= $tlx($s['haftalik'] ?? null) ?></td></tr>
          <tr><td>Günlük ücret (aylık ÷ 30)</td><td class="r" data-o="gunluk"><?= $tlx($s['gunluk'] ?? null) ?></td></tr>
          <tr class="total"><td>Saatlik ücret (aylık ÷ <span data-o="bolen"><?= $s ? e(Num::format($s['aylikBolen'], 2)) : '225' ?></span>)</td><td class="r" data-o="saatlik"><?= $tlx($s['saatlik'] ?? null) ?></td></tr>
          <tr data-net<?= $netSatir ? '' : ' hidden' ?>><td>Net saatlik ücret (Ocak)</td><td class="r" data-o="ocakNetSaatlik"><?= $netSatir ? e($tlx($s['ocakNetSaatlik'])) : '—' ?></td></tr>
          <tr data-net<?= $netSatir ? '' : ' hidden' ?>><td>Net günlük ücret (Ocak)</td><td class="r" data-o="ocakNetGunluk"><?= $netSatir ? e($tlx($s['ocakNetGunluk'])) : '—' ?></td></tr>
          <tr data-net<?= $netSatir ? '' : ' hidden' ?>><td>Net saatlik ücret (yıllık ortalama)</td><td class="r" data-o="ortNetSaatlik"><?= $netSatir ? e($tlx($s['ortNetSaatlik'])) : '—' ?></td></tr>
          <tr data-brut<?= $brutSatir ? '' : ' hidden' ?>><td>Brüt saatlik karşılığı (Ocak)</td><td class="r" data-o="brutSaatlik"><?= $brutSatir ? e($tlx($s['brutSaatlik'])) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#saatlikucret-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-warning" data-o="taban"<?= $s && $s['tabanAlti'] ? '' : ' hidden' ?>>Brüt ücret, aylık brüt asgari ücretin (<?= e(tl($p['asgari'])) ?> TL) altında. Tam süreli çalışmada aylık ücret asgari ücretten az olamaz; net tutar kısmi süreli çalışma varsayımıyla hesaplandı.</div>
    <p class="result-note" data-o="not"><?= $s ? 'Günlük çalışma ' . e(Num::format($s['gunlukSaat'], 2)) . ' saat, aylık bölen ' . e(Num::format($s['aylikBolen'], 2)) . ' saat. ' : '' ?>Bölen: 30 gün × 7,5 saat = <?= e(Num::format($aylikSaat, 2)) ?> (haftalık 45 saat 6 iş gününe bölünür; 4857 md. 63, Yargıtay 9. HD). Net tutarlar <?= e((string) ($p['yil'] ?? '')) ?> bordro parametreleriyle, Ocak ayı ve 12 ay aynı brütle ortalama olarak hesaplanır. Bilgilendirme amaçlıdır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['fazlamesai_aylik_saat']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="saatlikucret-js"><?= json_encode(['MESAJ' => Calculator::MESAJ, 'ALANLAR' => Calculator::ALANLAR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= $this->insert('tool:maas/bordro-js') ?>
<?= App\Core\Formul\Arac::istemciBlogu('saatlikucret') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/saatlikucret.js')) ?>" defer></script>
<?php $this->end(); ?>
