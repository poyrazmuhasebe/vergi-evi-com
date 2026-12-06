<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$gun = static fn (float $n): string => fmod($n, 1.0) === 0.0 ? number_format($n, 0, ',', '.') : number_format($n, 1, ',', '.');
$yillar = array_keys($bayramlar);
// Erişilebilirlik: sunucu hatasında hatalı alan (Calculator mesajına göre) işaretlenir ve hata mesajına bağlanır.
$okTarih = static fn (string $s): bool => (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
$hataAlan = match (true) {
    !$hata => null,
    // Eksik tarih hatasında yalnız eksik olan(lar); sıralama ve aralık hatalarında iki tarih de işaretlenir.
    $hata === App\Tools\Isgunu\Calculator::HATA_TARIH => array_keys(array_filter(['bas' => !$okTarih($in['bas']), 'bit' => !$okTarih($in['bit'])])),
    str_starts_with($hata, 'Bitiş tarihi'), str_starts_with($hata, 'Tarih aralığı') => ['bas', 'bit'],
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="isgunu-hata"' : '';
?>
<div class="tool-layout" data-isgunu>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="isgunu-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="isgunu-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="isgunu-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>Başlangıç tarihi</span><input type="date" name="bas" value="<?= e($in['bas']) ?>" aria-required="true"<?= $inv('bas') ?>></label>
      <label class="fld"><span>Bitiş tarihi</span><input type="date" name="bit" value="<?= e($in['bit']) ?>" aria-required="true"<?= $inv('bit') ?>></label>
    </div>
    <p class="muted small isg-not">Başlangıç ve bitiş günleri sayıma dahildir.</p>
    <label class="check"><input type="checkbox" name="cumartesi" value="1" <?= $in['cumartesi'] ? 'checked' : '' ?>> Cumartesi iş günü sayılsın</label>
    <label class="check"><input type="checkbox" name="tatil" value="1" <?= $in['tatil'] ? 'checked' : '' ?>> Resmî tatilleri düş</label>
    <label class="check"><input type="checkbox" name="arife" value="1" <?= $in['arife'] ? 'checked' : '' ?>> Arife günlerini ve 28 Ekim'i yarım gün say</label>
    <small class="muted">İşaretli değilse arifeler tam iş günü sayılır. Dinî bayram tarihleri tanımlı yıllar: <?= e($yillar ? implode(', ', $yillar) : '—') ?>.</small>
    <button class="btn btn-primary btn-block mt-4" type="submit">İş gününü hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>İş günü sayısı</span><b data-o="isGunu"><?= $sonuc ? e($gun($sonuc['isGunu'])) . ' gün' : '—' ?></b></div>
    <table class="tbl" id="ig-ozet">
      <caption class="sr-only">İş günü özeti</caption>
      <tbody>
        <tr><td>Takvim günü</td><td class="r" data-o="takvim"><?= $sonuc ? (int) $sonuc['takvim'] : '—' ?></td></tr>
        <tr><td>Hafta sonu günü</td><td class="r" data-o="haftaSonu"><?= $sonuc ? (int) $sonuc['haftaSonu'] : '—' ?></td></tr>
        <tr><td>İş gününe denk gelen tam gün tatil</td><td class="r" data-o="tatil"><?= $sonuc ? (int) $sonuc['tatil'] : '—' ?></td></tr>
        <tr><td>Yarım gün sayılan arife</td><td class="r" data-o="yarim"><?= $sonuc ? (int) $sonuc['yarim'] : '—' ?></td></tr>
        <tr class="total"><td>İş günü</td><td class="r" data-o="isGunu2"><?= $sonuc ? e($gun($sonuc['isGunu'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-warning mt-4" data-o-eksik <?= $sonuc && $sonuc['eksikYillar'] ? '' : 'hidden' ?>>
      <?= $sonuc && $sonuc['eksikYillar'] ? e(implode(', ', $sonuc['eksikYillar']) . ' yılı için dinî bayram tarihleri tanımlı değil; bu yıllarda yalnızca sabit tarihli tatiller düşüldü.') : '' ?>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#ig-ozet">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Sabit tatiller 2429 sayılı Kanun'a göre; Ramazan Bayramı 3, Kurban Bayramı 4 gün, arifeler öğleden sonra tatildir. Dinî bayram tarihleri Diyanet İşleri Başkanlığının Dinî Günler takviminden alınır.</p>
  </section>
</div>

<section class="plan-wrap" <?= $sonuc && $sonuc['liste'] ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Aralıktaki resmî tatiller</h2>
  <div class="table-wrap" tabindex="0" aria-label="Aralıktaki resmî tatiller, yatay kaydırılabilir">
    <table class="tbl" id="ig-liste">
      <thead><tr><th scope="col">Tarih</th><th scope="col">Gün</th><th scope="col">Tatil</th><th scope="col">Etkisi</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($sonuc['liste'] ?? [] as $r): ?>
          <tr><td><?= e($r['tarih']) ?></td><td><?= e($r['gun']) ?></td><td><?= e($r['ad']) ?></td><td><?= e($r['etki']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<script type="application/json" id="isgunu-bayramlar"><?= json_encode($bayramlar, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<?= App\Core\Formul\Arac::istemciBlogu('isgunu') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/isgunu.js')) ?>" defer></script>
<?php $this->end(); ?>
