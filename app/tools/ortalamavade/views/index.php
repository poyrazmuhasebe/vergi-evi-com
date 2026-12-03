<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$gunTxt = static fn (float $n): string => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
// Erişilebilirlik: sunucu hatasında hatalı alan (satır numaralı mesaja göre) işaretlenir ve hata mesajına bağlanır.
$hataAlan = null;
if ($hata && preg_match('/^(\d+)\. satır: (tutar|vade)/u', $hata, $hm)) {
    $hataAlan = ($hm[2] === 'vade' ? 'vade' : 'tutar') . ':' . ((int) $hm[1] - 1);
} elseif ($hata && str_starts_with($hata, 'Baz tarihi')) {
    $hataAlan = 'baz';
} elseif ($hata && str_starts_with($hata, 'En az bir satıra')) {
    $hataAlan = ['tutar:0', 'vade:0']; // hiç satır yok: ilk satırın iki alanı işaretlenir
}
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="ortalamavade-hata"' : '';
?>
<div class="tool-layout" data-ortalamavade data-azami="<?= App\Tools\Ortalamavade\Calculator::AZAMI_SATIR ?>" data-azami-hata="<?= e(App\Tools\Ortalamavade\Calculator::AZAMI_HATA) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="ortalamavade-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="ortalamavade-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="ortalamavade-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Baz tarih</span>
      <input type="date" name="baz" value="<?= e($baz) ?>" aria-required="true"<?= $inv('baz') ?>>
      <small>Gün sayıları bu tarihe göre hesaplanır (genellikle bugün veya ciro tarihi).</small></label>
    <div class="ov-rows" data-rows>
      <div class="ov-row ov-head" aria-hidden="true"><span></span><span>Tutar (TL)</span><span>Vade tarihi</span><span></span></div>
      <?php foreach ($satirlar as $i => $s): ?>
        <div class="ov-row" data-row>
          <span class="ov-no" data-no><?= $i + 1 ?></span>
          <input type="text" name="tutar[]" inputmode="decimal" autocomplete="off" value="<?= e($s['tutar']) ?>" placeholder="10.000,00" aria-label="<?= $i + 1 ?>. satır tutar"<?= $inv('tutar:' . $i) ?>>
          <input type="date" name="vade[]" value="<?= e($s['vade']) ?>" aria-label="<?= $i + 1 ?>. satır vade tarihi"<?= $inv('vade:' . $i) ?>>
          <button class="btn btn-ghost btn-sm" type="button" data-del hidden aria-label="Satırı sil"><?= icon('trash') ?></button>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="btn btn-ghost btn-sm" type="button" data-add hidden><?= icon('plus') ?> Satır ekle</button>
    <button class="btn btn-primary btn-block mt-4" type="submit">Ortalama vadeyi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ortalama vade tarihi</span><b data-o="tarih"><?= $sonuc ? e($sonuc['tarih']) : '—' ?></b></div>
    <table class="tbl" id="ov-ozet">
      <caption class="sr-only">Ortalama vade özeti</caption>
      <tbody>
        <tr><td>Baz tarihe göre ortalama vade</td><td class="r" data-o="gun"><?= $sonuc ? e($gunTxt($sonuc['ortGun'])) . ' gün' : '—' ?></td></tr>
        <tr><td>Evrak sayısı</td><td class="r" data-o="adet"><?= $sonuc ? (int) $sonuc['adet'] : '—' ?></td></tr>
        <tr><td>En erken / en geç vade</td><td class="r" data-o="aralik"><?= $sonuc ? e($sonuc['ilk'] . ' / ' . $sonuc['son']) : '—' ?></td></tr>
        <tr class="total"><td>Toplam tutar</td><td class="r" data-o="toplam"><?= $sonuc ? tl($sonuc['toplam']) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#ov-detay">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Formül: ortalama gün = Σ (tutar × gün) / Σ tutar; ortalama vade tarihi = baz tarih + ortalama gün (en yakın güne yuvarlanır).</p>
  </section>
</div>

<section class="plan-wrap" <?= $sonuc ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Evrak dökümü</h2>
  <div class="table-wrap" tabindex="0" aria-label="Evrak dökümü, yatay kaydırılabilir">
    <table class="tbl" id="ov-detay">
      <thead><tr><th scope="col">Sıra</th><th scope="col">Vade tarihi</th><th scope="col" class="r">Tutar</th><th scope="col" class="r">Gün</th><th scope="col" class="r">Pay</th><th scope="col" class="r">Tutar × gün</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($sonuc['rows'] ?? [] as $i => $r): ?>
          <tr><td><?= $i + 1 ?></td><td><?= e($r['vade']) ?></td><td class="r"><?= tl($r['tutar']) ?></td><td class="r"><?= (int) $r['gun'] ?></td><td class="r">%<?= tl($r['pay']) ?></td><td class="r"><?= tl($r['tutar'] * $r['gun']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('ortalamavade') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/ortalamavade.js')) ?>" defer></script>
<?php $this->end(); ?>
