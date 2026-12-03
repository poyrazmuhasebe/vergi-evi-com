<?php
/** @var App\Core\View $this */
use App\Tools\Mustahsil\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$turler = Calculator::turler();
$f = static fn (float $n): string => App\Core\Num::format($n, 2);
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarları ve oranları'
            ? array_values(array_filter($a, static fn (string $n): bool => ($x = App\Core\Num::parse($in[$n])) !== null && is_nan($x)))
            : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="mustahsil-hata"' : '';
$tlv = static fn (string $k): string => $v ? tl($v[$k]) . ' TL' : '—';
$anaEtiket = $in['yon'] === 'net' ? 'Makbuz brüt tutarı' : 'Çiftçiye ödenecek net tutar';
?>
<div class="tool-layout" data-mustahsil>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="mustahsil-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="mustahsil-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="mustahsil-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Çiftçiden ne alındı?</span>
      <select name="tur"<?= $inv('tur') ?>>
        <?php foreach ($turler as $k => $t): ?>
          <option value="<?= e($k) ?>" <?= $in['tur'] === $k ? 'selected' : '' ?>><?= e(preg_replace('/^Çiftçi – /u', '', $t[0])) ?> – %<?= e($f($oranlar[$k] ?? 0)) ?></option>
        <?php endforeach; ?>
      </select>
      <small>Stopaj oranı ürünün türüne ve ticaret borsasında tescil edilip edilmediğine göre değişir (GVK 94/11).</small></label>
    <fieldset>
      <legend id="ms-yon-lbl">Bildiğiniz tutar</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ms-yon-lbl"<?= $inv('yon') ?>>
        <label><input type="radio" name="yon" value="brut" <?= $in['yon'] !== 'net' ? 'checked' : '' ?>><span>Brüt (ürün bedeli)</span></label>
        <label><input type="radio" name="yon" value="net" <?= $in['yon'] === 'net' ? 'checked' : '' ?>><span>Net (çiftçinin eline geçen)</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Tutar</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 100.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Müstahsil makbuzunda KDV gösterilmez.</small></label>
    <label class="check"><input type="checkbox" name="sgk" value="1" <?= $in['sgk'] === '1' ? 'checked' : '' ?>> <span>Çiftçinin SGK (4/b tarım) prim borcu var: %<?= e($f($sgkOran)) ?> kesinti yap</span></label>
    <label class="fld" data-borc-alan><span>Çiftçinin SGK prim borcu (isteğe bağlı)</span>
      <span class="input-suffix"><input type="text" name="borc" inputmode="decimal" autocomplete="off" value="<?= e($in['borc']) ?>" placeholder="Bilinmiyorsa boş"<?= $inv('borc') ?>><b>TL</b></span>
      <small>Kesinti borç tutarını geçemez. Kesinti Muafiyet Belgesi gösterilirse kesinti yapılmaz.</small></label>
    <div class="fld-row">
      <label class="fld"><span>Borsa tescil ücreti</span>
        <span class="input-suffix"><input type="text" name="borsa" inputmode="decimal" autocomplete="off" value="<?= e($in['borsa']) ?>" placeholder="Örn. 2"<?= $inv('borsa') ?>><b>‰</b></span>
        <small>Binde; borsanın tarifesine bakın. Tescil yoksa boş.</small></label>
      <fieldset>
        <legend id="ms-odeyen-lbl">Tescil ücretini kim öder?</legend>
        <div class="seg" role="radiogroup" aria-labelledby="ms-odeyen-lbl"<?= $inv('odeyen') ?>>
          <label><input type="radio" name="odeyen" value="satici" <?= $in['odeyen'] !== 'alici' ? 'checked' : '' ?>><span>Çiftçiden kesilir</span></label>
          <label><input type="radio" name="odeyen" value="alici" <?= $in['odeyen'] === 'alici' ? 'checked' : '' ?>><span>Alıcı öder</span></label>
        </div>
      </fieldset>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit">Makbuzu hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o-ana-etiket><?= e($anaEtiket) ?></span><b data-o="ana"><?= $v ? tl($in['yon'] === 'net' ? $v['brut'] : $v['net']) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="mustahsil-sonuc">
      <caption class="sr-only">Müstahsil makbuzu kesintileri</caption>
      <tbody>
        <tr><td>Ürün bedeli (makbuzun brüt toplamı)</td><td class="r" data-o="brut"><?= $tlv('brut') ?></td></tr>
        <tr><td>Gelir vergisi stopajı (<span data-o-oran>%<?= e($f($v['oran'] ?? ($oranlar[$in['tur']] ?? 0))) ?></span>)</td><td class="r" data-o="stopaj"><?= $tlv('stopaj') ?></td></tr>
        <tr><td>SGK prim kesintisi (<span data-o-sgk-oran>%<?= e($f($in['sgk'] === '1' ? $sgkOran : 0)) ?></span>)<span data-o-sgk-not><?= $v && $v['sgkSinirli'] ? ' – borçla sınırlı' : '' ?></span></td><td class="r" data-o="sgk"><?= $tlv('sgk') ?></td></tr>
        <tr><td>Borsa tescil ücreti (<span data-o-borsa-oran>‰<?= e($f($v['borsaBinde'] ?? 0)) ?></span>, <span data-o-borsa-kim><?= ($in['odeyen'] === 'alici') ? 'alıcı öder' : 'çiftçiden kesilir' ?></span>)</td><td class="r" data-o="borsa"><?= $tlv('borsa') ?></td></tr>
        <tr class="total"><td>Çiftçiye ödenecek net</td><td class="r" data-o="net"><?= $tlv('net') ?></td></tr>
        <tr><td>Alıcının toplam maliyeti</td><td class="r" data-o="aliciMaliyet"><?= $tlv('aliciMaliyet') ?></td></tr>
        <tr><td>Stopaj dayanağı</td><td class="r" data-o-dayanak><?= e($v['dayanak'] ?? ($turler[$in['tur']][1] ?? '—')) ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4">Stopaj muhtasar ve prim hizmet beyannamesiyle ertesi ayın 26'sına kadar beyan edilir. SGK kesintisi kesinti bildirim listesiyle bildirilir ve kesinti yapılan ayı izleyen ayın sonuna kadar SGK hesabına yatırılır.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#mustahsil-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Parametreler: stopaj GVK md. 94/11 ve 2009/14592 sayılı BKK; SGK kesintisi %<?= e($f($sgkOran)) ?> (5510 s.K. md. 88/12, Tarımsal Ürün Bedellerinden Kesinti Tebliği md. 5); borsa tescil ücreti girdiğiniz orandan. Her kesinti brüt ürün bedeli üzerinden hesaplanır ve kuruşa yuvarlanır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="mustahsil-js"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'oranlar' => $oranlar, 'turler' => $turler, 'sgk' => $sgkOran, 'azamiBorsa' => Calculator::AZAMI_BORSA], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['mustahsil_sgk_kesinti_orani']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('mustahsil') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/mustahsil.js')) ?>" defer></script>
<?php $this->end(); ?>
