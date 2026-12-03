<?php
/** @var App\Core\View $this */
use App\Tools\Pesingider\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$tur = $s['tur'] ?? $in['tur'];
$h = Calculator::HESAP[$tur];
$gelir = $tur === 'gelir';
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="pesingider-hata"' : '';
$sinifAd = static fn (string $c): string => match ($c) {
    'onceki' => 'Önceki dönem', 'cari' => 'Cari dönem', 'kisa' => substr($h['kisa'], 0, 3), default => substr($h['uzun'], 0, 3),
};
?>
<div class="tool-layout" data-pesingider>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" role="alert" id="pesingider-hata" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" data-err hidden role="alert"></div>
    <fieldset>
      <legend>Tür</legend>
      <div class="seg">
        <label><input type="radio" name="tur" value="gider"<?= $in['tur'] === 'gider' ? ' checked' : '' ?>><span>Peşin ödenen gider</span></label>
        <label><input type="radio" name="tur" value="gelir"<?= $in['tur'] === 'gelir' ? ' checked' : '' ?>><span>Peşin tahsil edilen gelir</span></label>
      </div>
      <small class="muted">Gider: 180/280 · Gelir: 380/480</small>
    </fieldset>
    <label class="fld"><span>Toplam tutar (KDV hariç)</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 12.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Hizmet başlangıç tarihi</span>
        <input type="date" name="bas" min="1990-01-01" max="2100-12-31" value="<?= e($in['bas']) ?>"<?= $inv('bas') ?>></label>
      <label class="fld"><span>Hizmet bitiş tarihi</span>
        <input type="date" name="bit" min="1990-01-01" max="2100-12-31" value="<?= e($in['bit']) ?>"<?= $inv('bit') ?>>
        <small>Son gün dahil (ör. 15.03.2026 – 14.03.2027 bir yıl).</small></label>
    </div>
    <label class="fld"><span>Bilanço (dönem sonu) günü</span>
      <input type="date" name="bilanco" min="1990-01-01" max="2100-12-31" value="<?= e($in['bilanco']) ?>"<?= $inv('bilanco') ?>>
      <small>Ayın son günü olmalı. Cari dönem, bu günde biten 12 aydır.</small></label>
    <fieldset>
      <legend>Dağıtım esası</legend>
      <div class="seg">
        <label><input type="radio" name="esas" value="gun"<?= $in['esas'] === 'gun' ? ' checked' : '' ?>><span>Gün esası</span></label>
        <label><input type="radio" name="esas" value="ay"<?= $in['esas'] === 'ay' ? ' checked' : '' ?>><span>Ay esası</span></label>
      </div>
      <small class="muted">Gün esası: her güne eşit pay. Ay esası: her tam aya eşit pay, kıst aylar gün oranında.</small>
    </fieldset>
    <button class="btn btn-primary btn-block mt-4" type="submit">Dağıtımı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-l="cariBaslik"><?= $gelir ? 'Cari dönem geliri' : 'Cari dönem gideri' ?></span><b data-o="cari"><?= $tlx($s['cari'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="pg-ozet">
        <caption class="sr-only">Bilanço günü itibarıyla dağılım</caption>
        <tbody>
          <tr><td>Toplam tutar</td><td class="r" data-o="tutar"><?= $tlx($s['tutar'] ?? null) ?></td></tr>
          <tr><td>Önceki dönemlere ait</td><td class="r" data-o="onceki"><?= $tlx($s['onceki'] ?? null) ?></td></tr>
          <tr><td>Cari dönem <span data-o="donem"><?= $s ? '(' . e($s['cariBas']) . ' – ' . e($s['bilanco']) . ')' : '' ?></span></td><td class="r" data-o="cari2"><?= $tlx($s['cari'] ?? null) ?></td></tr>
          <tr class="total"><td data-l="kisa"><?= e($h['kisa']) ?> bakiyesi</td><td class="r" data-o="kisa"><?= $tlx($s['kisa'] ?? null) ?></td></tr>
          <tr class="total"><td data-l="uzun"><?= e($h['uzun']) ?> bakiyesi</td><td class="r" data-o="uzun"><?= $tlx($s['uzun'] ?? null) ?></td></tr>
          <tr><td>Süre</td><td class="r" data-o="sure"><?= $s ? (int) $s['toplamGun'] . ' gün, ' . (int) $s['aySayisi'] . ' takvim ayı' : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="kayit-h">Önerilen yevmiye kayıtları</h3>
    <div class="table-wrap">
      <table class="tbl" id="pg-kayit">
        <caption class="sr-only">Önerilen yevmiye kayıtları</caption>
        <thead><tr><th scope="col">Tarih</th><th scope="col">Hesap</th><th scope="col" class="r">Borç</th><th scope="col" class="r">Alacak</th></tr></thead>
        <tbody data-kayit>
          <?php foreach ($s['kayit'] ?? [] as $k): ?>
            <tr class="pg-acik"><td><?= e($k['tarih']) ?></td><td colspan="3"><?= e($k['aciklama']) ?></td></tr>
            <?php foreach ($k['borc'] as [$hs, $t]): ?><tr><td></td><td><?= e($hs) ?></td><td class="r"><?= tl($t) ?></td><td></td></tr><?php endforeach; ?>
            <?php foreach ($k['alacak'] as [$hs, $t]): ?><tr class="pg-alacak"><td></td><td><?= e($hs) ?></td><td></td><td class="r"><?= tl($t) ?></td></tr><?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#pg-plan">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-not><?= $s && $s['once'] ? 'Bilanço günü hizmet başlangıcından önce: tutarın bilanço gününe kadar ödendiği (tahsil edildiği) varsayıldı. ' : '' ?>Karşı hesaplar örnektir: gider için 770 yerine 740, 760 veya ilgili 7/A–7/B hesabı; gelir için 649 yerine esas faaliyetse 600 kullanılabilir. Ödeme hesabı 102 yerine 100 veya 320 olabilir. KDV kaydı ayrıca yapılır.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Ay ay dağıtım tablosu</h2>
  <div class="table-wrap" tabindex="0" aria-label="Dağıtım tablosu, yatay kaydırılabilir">
    <table class="tbl" id="pg-plan">
      <thead><tr><th scope="col">Ay</th><th scope="col">Dönem</th><th scope="col" class="r">Gün</th><th scope="col" class="r">Pay</th><th scope="col" class="r">Kümülatif</th><th scope="col" class="r">Kalan</th><th scope="col">Bilançoda</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($s['rows'] ?? [] as $r): ?>
          <tr><td><?= e($r['ay']) ?></td><td><?= e($r['bas'] . ' – ' . $r['bit']) ?></td><td class="r"><?= (int) $r['gun'] ?></td><td class="r"><?= tl($r['pay']) ?></td><td class="r"><?= tl($r['kumulatif']) ?></td><td class="r"><?= tl($r['kalan']) ?></td><td><?= e($sinifAd($r['sinif'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-top><?php if ($s): ?><tr class="total"><td colspan="2">Toplam</td><td class="r"><?= (int) $s['toplamGun'] ?></td><td class="r"><?= tl($s['tutar']) ?></td><td colspan="3"></td></tr><?php endif; ?></tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="pesingider-js"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'HESAP' => Calculator::HESAP, 'AZAMI' => Calculator::AZAMI_AY], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('pesingider') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/pesingider.js')) ?>" defer></script>
<?php $this->end(); ?>
