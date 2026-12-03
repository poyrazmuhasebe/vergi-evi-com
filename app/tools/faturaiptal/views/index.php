<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
use App\Core\Takvim;
use App\Tools\Faturaiptal\Calculator as Fi;

$badge = ['acik' => 'badge badge-info', 'son' => 'badge badge-warn', 'doldu' => 'badge badge-err', 'tamam' => 'badge badge-ok'];
$inv = static fn (string $n): string => $alan === $n ? ' aria-invalid="true" aria-describedby="faturaiptal-hata"' : '';
$ilk = $sonuc['kalemler'][0] ?? null;
?>
<div class="tool-layout arac-faturaiptal" data-faturaiptal data-bugun="<?= e($bugun->format('Y-m-d')) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$alan ? ' aria-describedby="faturaiptal-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="faturaiptal-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="faturaiptal-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend>Fatura türü</legend>
      <?php foreach (Fi::TURLER as $k => $ad): ?>
        <label class="check"><input type="radio" name="tur" value="<?= e($k) ?>" <?= $in['tur'] === $k ? 'checked' : '' ?>> <?= e($ad) ?></label>
      <?php endforeach; ?>
      <small class="muted">e-Fatura senaryosu faturanın üzerinde "Senaryo: TEMELFATURA / TICARIFATURA" olarak yazar.</small>
    </fieldset>
    <label class="fld"><span>Faturanın alıcıya iletildiği (alındığı) tarih</span>
      <input type="date" name="iletim" value="<?= e($in['iletim']) ?>" aria-required="true"<?= $inv('iletim') ?>>
      <small>e-Arşiv faturada e-posta veya portal ile iletildiği gün, e-Fatura'da alıcının sistemine ulaştığı gün; kâğıt faturada teslim alındığı gün.</small>
    </label>
    <label class="fld"><span>Fatura tarihi (isteğe bağlı)</span>
      <input type="date" name="ftarih" value="<?= e($in['ftarih']) ?>"<?= $inv('ftarih') ?>>
      <small>Boş bırakılırsa iletim tarihi kabul edilir. Ba-Bs etkisinin son günü faturanın ait olduğu aya göre bulunur.</small>
    </label>
    <label class="fld"><span>Mal teslimi veya hizmet tarihi (isteğe bağlı)</span>
      <input type="date" name="teslim" value="<?= e($in['teslim']) ?>"<?= $inv('teslim') ?>>
      <small>Girilirse VUK md. 231/5'e göre faturanın en geç düzenlenmesi gereken gün de hesaplanır.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Son günleri hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o-ana-baslik><?= $ilk ? e($ilk['baslik']) : 'Son gün' ?></span><b data-o-ana><?= $ilk ? e(Fi::fd(new DateTimeImmutable($ilk['son'])) . ' · ' . $ilk['kalanMetin']) : '—' ?></b></div>
    <div data-o-list id="fi-sonuc">
      <?php if (!$sonuc): ?>
        <p class="muted">Fatura türünü ve faturanın size ulaştığı tarihi girin.</p>
      <?php else: foreach ($sonuc['kalemler'] as $k): $son = new DateTimeImmutable($k['son']); ?>
        <article class="fi-item">
          <h3><?= e($k['baslik']) ?> <span class="<?= e($badge[$k['durum']]) ?>"><?= e($k['kalanMetin']) ?></span></h3>
          <p class="fi-tarih">Son gün: <?= e($k['sonMetin']) ?></p>
          <?php if ($k['uzamis']): ?><p class="fi-not"><?= e($k['not']) ?></p><?php endif; ?>
          <p><?= e($k['aciklama']) ?></p>
          <?php if (!$k['uzamis'] && $k['not'] !== ''): ?><p class="fi-day"><?= e($k['not']) ?></p><?php endif; ?>
          <p class="fi-day">Dayanak: <?= e($k['dayanak']) ?></p>
        </article>
      <?php endforeach; endif; ?>
    </div>
    <div class="alert alert-warning" data-o-uyari<?= $sonuc && $sonuc['uyarilar'] ? '' : ' hidden' ?>><?= e(implode(' ', $sonuc['uyarilar'] ?? [])) ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bugün: <?= e(Takvim::tarihKisa($bugun)) ?>. Süreler alıcıya iletim gününden sonraki günden başlar; son günler takvim günüyle hesaplanır. Dinî bayram tarihleri tanımlı yıllar: <?= e(implode(', ', array_keys($bayramlar))) ?>. Son kontrol: 24.11.2026.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="faturaiptal-js"><?= json_encode(['BAYRAM' => $bayramlar, 'TURLER' => Fi::TURLER, 'BADGE' => $badge], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/faturaiptal.js')) ?>" defer></script>
<?php $this->end(); ?>
