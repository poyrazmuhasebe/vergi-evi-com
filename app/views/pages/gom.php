<?php
/**
 * /gom: gömülebilir araçların tanıtım sayfası. Her araç için hazır kod (App\Core\Embed::code: iframe + isteğe bağlı atıf satırı),
 * önizleme ve araç sayfası bağlantısı. Kod kutusu araç sayfasındakiyle aynı işaretlemeyi kullanır (site.js data-copy-embed).
 * @var App\Core\View $this
 * @var array $groups kategori => ['category' => …, 'tools' => […]] (yalnız Embed::allows araçlar)
 */
use App\Core\Embed;

$this->layout('layouts/main', ['seo' => $seo]);
$adet = array_sum(array_map(static fn (array $g): int => count($g['tools']), $groups));
$site = setting('site_name', 'Site Adı');
$alanSinirli = trim(setting('embed_izinli_alanlar')) !== '';
?>
<div class="container gom-sayfasi">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <div class="page-head"><div>
    <h1>Hesaplama araçlarını sitenize ekleyin</h1>
    <p class="lead">Müşterileriniz KDV'yi, maaşı ya da kıdem tazminatını sizin sayfanızda hesaplasın: <?= (int) $adet ?> araçtan birinin kodunu kopyalayıp sayfanızın HTML'ine yapıştırın. Araç, sayfanızda çerçeve (iframe) içinde açılır.</p>
  </div></div>

  <section class="prose">
    <h2>Koşullar</h2>
    <ul>
      <li>Ücretsizdir; reklam, üyelik ya da kayıt yoktur.</li>
      <li>Gömülü araç çerez kullanmaz, oturum açmaz; ziyaretçinin girdiği tutarlar kaydedilmez.</li>
      <li>Oran ve tutarlar bu sitede güncellendiği anda sizin sayfanızdaki araçta da güncellenir; kodu yenilemeniz gerekmez.</li>
      <li>Kodun son satırındaki "Hesaplama: <?= e($site) ?>" bağlantısı isteğe bağlıdır. Silebilir ya da bağlantıya <code>rel="nofollow"</code> ekleyebilirsiniz; araç yine çalışır.</li>
      <li>Kişisel veri isteyen araçlar (VKN, TCKN ve IBAN doğrulama, proforma fatura) ve e-Arşiv fatura gömülemez.</li>
      <?php if ($alanSinirli): ?><li>Gömme yalnız izin verilen alan adlarında çalışır; alan adınızı eklemek için <a href="<?= e(path('/iletisim')) ?>">bize yazın</a>.</li><?php endif; ?>
      <li>Çerçeve yüksekliği 760 pikseldir; uzun araçlarda çerçevenin içi kayar. <code>height</code> değerini sayfanıza göre değiştirebilirsiniz.</li>
    </ul>
    <p>Sonuçlar bilgilendirme amaçlıdır; kesin tutar için ilgili kurumun ya da mali müşavirin hesabı esas alınır.</p>
  </section>

  <?php foreach ($groups as $g): $c = $g['category']; ?>
    <section class="gom-grup" id="<?= e($c['slug']) ?>">
      <h2><?= e($c['name']) ?></h2>
      <?php foreach ($g['tools'] as $t): ?>
        <details class="embed-code" id="gom-<?= e($t['slug']) ?>">
          <summary><?= e($t['name']) ?></summary>
          <div>
            <?php if (!empty($t['short_desc'])): ?><p class="muted"><?= e($t['short_desc']) ?></p><?php endif; ?>
            <label class="fld"><span>Gömme kodu</span>
              <textarea readonly rows="4" spellcheck="false" data-embed-code><?= e(Embed::code($t)) ?></textarea>
            </label>
            <p>
              <button class="btn btn-ghost btn-sm" type="button" data-copy-embed>Kodu kopyala</button>
              <a class="btn btn-ghost btn-sm" href="<?= e(path(Embed::path($t))) ?>" rel="nofollow" target="_blank">Önizleme</a>
              <a class="btn btn-ghost btn-sm" href="<?= e(path('/araclar/' . $t['slug'])) ?>">Araç sayfası</a>
            </p>
          </div>
        </details>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
</div>
