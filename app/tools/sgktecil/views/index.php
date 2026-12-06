<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$fmtIn = static fn (string $v): string => $v;
// Erişilebilirlik: sunucu hatasında hatalı alan (mesaja göre) işaretlenir ve hata mesajına bağlanır.
$bozuk = static fn (string $s): bool => ($x = App\Core\Num::parse($s)) === null || is_nan($x) || $x < 0;
$hataAlan = match (true) {
    !$hata => null,
    // Biçim hatası birden çok alanı ilgilendirir: sayı olmayan her alan işaretlenir.
    str_starts_with($hata, 'Tutar ve oranları') => array_keys(array_filter(['borc' => $bozuk($in['borc']), 'oran' => $bozuk($in['oran']), 'sinir' => $bozuk($in['sinir']), 'teminat' => $bozuk($in['teminat'])])),
    str_starts_with($hata, 'Borç tutarını') => 'borc',
    str_starts_with($hata, 'Taksit sayısı') => 'taksit',
    str_starts_with($hata, 'Tecil faizi') => 'oran',
    str_starts_with($hata, 'İlk taksit') => ['basvuru', 'ilk'],
    str_starts_with($hata, 'Teminat oranı') => 'teminat',
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="sgktecil-hata"' : '';
?>
<div class="tool-layout" data-sgk data-azami="<?= (int) $p['azami'] ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="sgktecil-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="sgktecil-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="sgktecil-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Toplam SGK / Bağ-Kur borcu</span>
      <span class="input-suffix"><input type="text" name="borc" inputmode="decimal" autocomplete="off" value="<?= e($in['borc']) ?>" placeholder="Örn. 50.000,00" required<?= $inv('borc') ?>><b>TL</b></span>
      <small>Tecil başvurusuna konu prim borcu, gecikme cezası ve gecikme zammı toplamı.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Taksit sayısı</span>
        <input type="number" name="taksit" min="1" max="<?= (int) $p['azami'] ?>" step="1" value="<?= (int) $in['taksit'] ?>"<?= $inv('taksit') ?>>
        <small>En fazla <?= (int) $p['azami'] ?> ay.</small></label>
      <label class="fld"><span>Yıllık tecil faizi</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e(str_replace('.', ',', $in['oran'])) ?>" aria-required="true"<?= $inv('oran') ?>><b>%</b></span>
        <small>Güncel genel oran: %<?= e(str_replace('.', ',', (string) $p['oran'])) ?></small></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Tecil başvuru tarihi</span><input type="date" name="basvuru" value="<?= e($in['basvuru']->format('Y-m-d')) ?>" aria-required="true"<?= $inv('basvuru') ?>></label>
      <label class="fld"><span>İlk taksit tarihi</span><input type="date" name="ilk" value="<?= e($in['ilk']->format('Y-m-d')) ?>" aria-required="true"<?= $inv('ilk') ?>></label>
    </div>
    <details class="adv">
      <summary>Teminat ve gün hesabı ayarları</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>Teminatsız tecil sınırı</span>
          <span class="input-suffix"><input type="text" name="sinir" inputmode="decimal" autocomplete="off" value="<?= e(str_replace('.', ',', $in['sinir'])) ?>" aria-required="true"<?= $inv('sinir') ?>><b>TL</b></span></label>
        <label class="fld"><span>Aşan kısım için teminat oranı</span>
          <span class="input-suffix"><input type="text" name="teminat" inputmode="decimal" autocomplete="off" value="<?= e(str_replace('.', ',', $in['teminat'])) ?>" aria-required="true"<?= $inv('teminat') ?>><b>%</b></span></label>
      </div>
      <label class="check"><input type="checkbox" name="dahil" value="1" <?= $in['dahil'] ? 'checked' : '' ?>> Başvuru gününü de gün sayısına kat</label>
      <small class="muted">Kaynak: <?= e($p['kaynak']) ?>. Değerler mevzuat değiştiğinde güncellenir.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Ödeme planını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam ödeme (ana borç + tecil faizi)</span><b data-o="toplamOdeme"><?= $plan ? tl($plan['toplamOdeme']) . ' TL' : '—' ?></b></div>
    <table class="tbl">
      <caption class="sr-only">Ödeme özeti</caption>
      <tbody>
        <tr><td>Ana borç</td><td class="r" data-o="anaBorc"><?= $plan ? tl($plan['anaBorc']) . ' TL' : '—' ?></td></tr>
        <tr><td>Aylık ana taksit</td><td class="r" data-o="anaTaksit"><?= $plan ? tl($plan['anaTaksit']) . ' TL' : '—' ?></td></tr>
        <tr><td>Toplam tecil faizi</td><td class="r" data-o="toplamFaiz"><?= $plan ? tl($plan['toplamFaiz']) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Ortalama aylık ödeme</td><td class="r" data-o="ortalama"><?= $plan ? tl($plan['ortalama']) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-o-teminat <?= $plan ? '' : 'hidden' ?>>
      <?php if ($plan): ?>
        <?= $plan['teminat'] > 0
            ? 'Borç teminatsız tecil sınırını ' . e(tl($plan['teminatAsan'])) . ' TL aşıyor. Tahmini teminat: <strong>' . e(tl($plan['teminat'])) . ' TL</strong>.'
            : 'Borç teminatsız tecil sınırını aşmıyor; bu hesaba göre teminat gerekmez.' ?>
      <?php endif; ?>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#sgk-plan">Planı kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Formül: tecil faizi = ana taksit × yıllık oran × gün / 36.000. Sonuç tahminidir; kesin ödeme planını SGK oluşturur.</p>
  </section>
</div>

<section class="plan-wrap" <?= $plan ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Taksit tablosu</h2>
  <div class="table-wrap" tabindex="0" aria-label="Taksit tablosu, yatay kaydırılabilir">
    <table class="tbl" id="sgk-plan">
      <thead><tr><th scope="col">Taksit</th><th scope="col">Ödeme tarihi</th><th scope="col" class="r">Gün</th><th scope="col" class="r">Ana taksit</th><th scope="col" class="r">Tecil faizi</th><th scope="col" class="r">Ödenecek</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($plan['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['no'] ?></td><td><?= e($r['tarih']) ?></td><td class="r"><?= (int) $r['gun'] ?></td><td class="r"><?= tl($r['anapara']) ?></td><td class="r"><?= tl($r['faiz']) ?></td><td class="r"><?= tl($r['toplam']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($plan): ?><tr class="total"><td colspan="3">Toplam</td><td class="r"><?= tl($plan['anaBorc']) ?></td><td class="r"><?= tl($plan['toplamFaiz']) ?></td><td class="r"><?= tl($plan['toplamOdeme']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<?= App\Core\Formul\Arac::istemciBlogu('sgktecil') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/sgktecil.js')) ?>" defer></script>
<?php $this->end(); ?>
