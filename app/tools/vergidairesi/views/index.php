<?php
/** @var App\Core\View $this */
use App\Tools\Vergidairesi\Rehber;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
?>
<div class="tool-layout vd-tool" data-vergidairesi>
  <form class="tool-form" method="get" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate role="search" aria-label="Vergi dairesi kodlarında ara">
    <label class="fld"><span>Vergi dairesi adı, kod ya da il</span>
      <input type="search" name="q" value="<?= e($q) ?>" maxlength="<?= Rehber::AZAMI_SORGU ?>" autocomplete="off" placeholder="Örn. Kadıköy, 034272, Çankaya" aria-describedby="vd-ipucu">
      <small id="vd-ipucu">Türkçe karakter ve büyük harf şart değil (kadikoy = Kadıköy); küçük yazım hataları ve kısaltmalar (mtv, vd) da tanınır. Kodun bir kısmını da yazabilirsiniz (ör. 034 İstanbul'daki tüm daireler).</small></label>
    <label class="fld"><span>İl</span>
      <select name="il">
        <option value="">Tüm iller</option>
        <?php foreach ($iller as $ad): ?><option value="<?= e($ad) ?>"<?= $il === $ad ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select></label>
    <button class="btn btn-primary btn-block" type="submit">Ara</button>
    <p class="result-note mt-4">Kod altı hanedir; ilk üç hane ilin plaka numarasıdır (001 Adana, 006 Ankara, 034 İstanbul). Kaynak: GİB Defterdarlık ve Vergi Daireleri Listesi (<?= e(Rehber::KAYNAK_TARIHI) ?>); son kontrol <?= e(Rehber::DERLEME) ?>.</p>
    <p class="result-note">Vergi dairesinin telefon numarasını mı arıyorsunuz? <a href="<?= e(path('/kurum-numaralari')) ?>">Kurum numaraları</a> rehberinde İstanbul'daki vergi dairelerinin santral ve servis numaraları var.</p>
  </form>

  <section class="tool-result">
    <p class="sr-only" aria-live="polite" data-vd-canli></p>
    <?= $this->insert('tool:vergidairesi/sonuc', compact('tool', 'q', 'il', 'hata', 'gorunen', 'sayfa', 'toplamSayfa', 'say', 'toplam', 'vurgu', 'oneri')) ?>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Beyannameye ya da resmî bir belgeye kod yazmadan önce vergi levhanızdaki veya GİB kaydındaki daireyle karşılaştırın. Vergi dairesi kodu kişisel veri değildir; arama yalnız bu listede yapılır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/tools/vergidairesi.js')) ?>" defer></script>
<?php $this->end(); ?>
