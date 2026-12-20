<?php
/**
 * Tüm araç sayfalarının ortak iskeleti. Araç modülleri kendi formunu "tool" bölümüne yazar:
 *   $this->layout('pages/tool', $data); $this->start('tool'); ... $this->end();
 * Gömme modunda (/gom/{slug}, App\Core\Embed::active()) aynı iskelet layouts/embed düzenini kullanır ve yalnız
 * araç + sonuç basılır (içerik metni, SSS, ilgili araçlar, gömme kodu yok).
 * @var App\Core\View $this
 */
use App\Core\Embed;

$embed = Embed::active();
$this->layout($embed ? 'layouts/embed' : 'layouts/main', ['seo' => $seo, 'tool' => $tool]);
$canonicalUrl = url('/araclar/' . $tool['slug']);
$disclaimer = setting('tool_disclaimer', 'Hesaplamalar bilgilendirme amaçlıdır. Beyanname ve bordro işlemlerinde son kontrolü mali müşavirinizle yapın.');
?>
<div class="container tool-page">
  <?php /* Yalnız yazdırırken görünür: site adı, araç adı, yazdırma tarihi (site.js beforeprint'te günceller), kanonik adres. */ ?>
  <div class="print-only print-head">
    <p class="print-site"><?= e(setting('site_name', 'Site Adı')) ?></p>
    <p class="print-title"><?= e($tool['name']) ?></p>
    <p class="print-meta">Yazdırma tarihi: <span data-print-date><?= e(date('d.m.Y H:i')) ?></span> · <?= e($canonicalUrl) ?></p>
  </div>
<?php if (!$embed): ?>
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <?php /* Başlık bandı (App\Core\PageImages): masaüstünde başlığın sağında arkada, telefonda başlığın üstünde ince şerit; kaydı yoksa hiç basılmaz. */ ?>
  <?php $bant = \App\Core\PageImages::banner('tool', (string) $tool['slug']); ?>
  <div class="page-head<?= $bant !== '' ? ' has-bant' : '' ?>"><div>
    <h1><?= e($tool['name']) ?></h1>
    <?php if (!empty($tool['intro'])): ?><p class="lead"><?= e($tool['intro']) ?></p><?php elseif (!empty($tool['short_desc'])): ?><p class="lead"><?= e($tool['short_desc']) ?></p><?php endif; ?>
  </div><?= $bant ?></div>
  <div class="meta-line">
    <?php /* Görünür tarih = JSON-LD dateModified = sitemap lastmod (tek kaynak: Seo::contentDate; sıra/menü/durum yazımı ilerletmez). */ ?>
    <?php if (($icerikTarihi = \App\Core\Seo::contentDate($tool)) !== null): ?><span>Son güncelleme: <time datetime="<?= e(date('Y-m-d', strtotime($icerikTarihi))) ?>"><?= e(tr_date($icerikTarihi)) ?></time></span><?php endif; ?>
    <?php $kontrol = tool_reviewer($tool); if ($kontrol !== ''): ?><span>İçerik kontrolü: <?= e($kontrol) ?></span><?php endif; ?>
    <?php if ($tool['status'] === 'beta'): ?><span class="badge badge-beta">Beta</span><?php endif; ?>
  </div>
  <?php if (($seritMetni = \App\Core\DegerSeridi::metin((string) ($tool['module'] ?? ''))) !== null): ?>
    <p class="deger-seridi"><?= e($seritMetni) ?></p>
  <?php endif; ?>
<?php else: ?>
  <h1 class="embed-h1"><?= e($tool['name']) ?></h1>
<?php endif; ?>
  <?php if ($tool['status'] === 'beta'): ?>
    <div class="alert alert-warning" role="note">Bu araç <strong>beta</strong> aşamasındadır: kullandığı bazı oran veya kurallar resmî kaynaktan son kez doğrulanmaktadır. Sonucu beyan ve bordro işlemlerinde kullanmadan önce kontrol edin.</div>
  <?php endif; ?>

  <?php if (($girdiUyarisi = \App\Controllers\ToolController::girdiUyarisi()) !== null): ?>
    <div class="alert alert-error" role="alert" id="girdi-siniri"><?= e($girdiUyarisi) ?></div>
  <?php endif; ?>

  <?php /* Yazdırma: form alanlarının "etiket: değer" özeti (site.js beforeprint'te doldurur; JS yoksa form basılır). */ ?>
  <section class="print-only print-inputs" data-print-inputs hidden aria-hidden="true"><h2>Girdiler</h2><dl></dl></section>

  <?php
  /* Sonuç bağlantısı (#sonuc): ilk .tool-result kutusuna id="sonuc" verilir (kendi id'si yoksa) ve aracın formu
     (action=/araclar/{slug}) oraya döner; JS kapalıyken gönderilen hesapta sayfa sonuca kayar. Sunucu hatası
     görünürse (form üstündeki .alert-error) eklenmez. Gömmede yalnız id eklenir (action'ı layouts/embed /gom/{slug} yapar). */
  $toolHtml = (string) $this->section('tool');
  if (preg_match('~<(?:div|section|aside)\b[^>]*\bclass="tool-result\b[^"]*"[^>]*>~', $toolHtml, $rm) && !preg_match('~\sid="~', $rm[0])) {
      $toolHtml = (string) preg_replace('~<(div|section|aside)\b(?=[^>]*\bclass="tool-result\b)~', '<$1 id="sonuc"', $toolHtml, 1);
      $ssrErr = (bool) preg_match('~<div class="alert alert-error"(?![^>]*\shidden)[^>]*>~', $toolHtml);
      if (!$embed && !$ssrErr) {
          $act = 'action="' . e(path('/araclar/' . $tool['slug'])) . '"';
          $toolHtml = str_replace($act, substr($act, 0, -1) . '#sonuc"', $toolHtml);
      }
  }
  ?>
  <?= $toolHtml ?>

<?php if (!$embed): ?>
  <?php if (Embed::enabled() && Embed::allows($tool)): ?>
    <details class="embed-code no-print">
      <summary>Bu aracı sitenize ekleyin</summary>
      <div>
        <p>Aşağıdaki kodu sitenizin HTML'ine yapıştırın; araç, sayfanızda çerçeve (iframe) içinde açılır. Hesaplar ziyaretçinin tarayıcısında ve bu sitede yapılır, girilen değerler saklanmaz.</p>
        <label class="fld"><span>Gömme kodu</span>
          <textarea readonly rows="4" spellcheck="false" data-embed-code><?= e(Embed::code($tool)) ?></textarea>
        </label>
        <button class="btn btn-ghost btn-sm" type="button" data-copy-embed>Kodu kopyala</button>
        <p class="result-note">Yükseklik 760 piksel; aracınız uzunsa çerçevenin içi kaydırılabilir. <code>height</code> değerini sayfanıza göre değiştirebilirsiniz. Kodun son satırındaki "Hesaplama: <?= e(setting('site_name', 'Site Adı')) ?>" bağlantısı kaynak gösterimidir; isterseniz silebilir ya da bağlantıya <code>rel="nofollow"</code> ekleyebilirsiniz, araç yine çalışır. Tüm gömülebilir araçlar: <a href="<?= e(path('/gom')) ?>">sitenize hesaplama aracı ekleyin</a>.</p>
      </div>
    </details>
  <?php endif; ?>

  <?php /* Sık aranan tutarlar: aracın kendi hesabıyla üretilen tablolar (App\Core\TutarTablolari); biri üretilemezse yalnız o atlanır. */ ?>
  <?php foreach (\App\Core\TutarTablolari::modulTablolari((string) ($tool['module'] ?? '')) as $tabloAdi): ?>
    <?= \App\Core\TutarTablolari::bolumOnbellekli($tabloAdi) ?>
  <?php endforeach; ?>

  <?php if (!empty($tool['content'])): ?>
    <article class="prose"><?= \App\Core\PageImages::withFigures((string) $this->insert('partials/prose', ['html' => safe_html(App\Core\LegalText::apply((string) $tool['content']))]), 'tool', (string) $tool['slug']) ?></article>
  <?php endif; ?>

  <?php if (!empty($faq)): ?>
    <section class="faq prose">
      <h2>Sıkça sorulan sorular</h2>
      <?php foreach (array_values($faq) as $sssNo => $f): /* #sss-N: site aramasının "Sorular" derin bağlantısı (App\Core\Arama\Kaynaklar\Sss) */ ?>
        <details id="sss-<?= $sssNo + 1 ?>"><summary><?= e($f['q']) ?></summary><div><?= $this->insert('partials/prose', ['html' => safe_html(App\Core\LegalText::apply(nl2br((string) $f['a'])))]) ?></div></details>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <?= \App\Core\PageImages::closing('tool', (string) $tool['slug']) ?>

  <?php if (!empty($related)): ?>
    <section class="related-tools">
      <h2>İlgili araçlar</h2>
      <div class="grid"><?php foreach ($related as $t): ?><?= $this->insert('partials/tool-card', ['t' => $t]) ?><?php endforeach; ?></div>
    </section>
  <?php endif; ?>

  <?php if (!empty($ilgiliSayfalar)): ?>
    <section class="related-pages">
      <h2>İlgili oran ve rehber sayfaları</h2>
      <ul><?php foreach ($ilgiliSayfalar as $ilgiliSayfa): ?><li><a href="<?= e(path($ilgiliSayfa['url'])) ?>"><?= e($ilgiliSayfa['title']) ?></a></li><?php endforeach; ?></ul>
    </section>
  <?php endif; ?>

  <p class="tool-hata">Hesapta, oranlarda ya da metinde bir hata mı fark ettiniz? <a href="<?= e(path('/hata-bildir') . '?sayfa=' . rawurlencode('/araclar/' . $tool['slug'])) ?>" rel="nofollow">Hata bildirin</a></p>
<?php endif; ?>
  <p class="disclaimer"><?= e($disclaimer) ?></p>
</div>
<?php if (!$embed && !empty($faq)): /* #sss-N derin bağlantısı: hedef soruyu açar ve vurgular */ ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/derin-baglanti.js')) ?>" defer></script>
<?php $this->end(); ?>
<?php endif; ?>
