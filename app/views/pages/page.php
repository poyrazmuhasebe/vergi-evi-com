<?php /** @var App\Core\View $this */ $this->layout('layouts/main', ['seo' => $seo]); ?>
<?php
/* Yasal/kurumsal/rehber sayfası: ≈70 karakterlik okuma sütunu SOLDA, logo ve başlıkla aynı sol çizgide (.read).
   ≥1024 px'te ve en az 3 ara başlık varsa sağ sütunda yapışkan "Bu sayfada" listesi; sütunun sağ kenarı
   başlıktaki eylem düğmeleriyle aynı sağ çizgide biter. Ara başlıklara kimliği yoksa slugify ile kimlik verilir. */
$body = safe_html($html ?? App\Core\LegalText::apply((string) $page['content']));
$toc = [];
$used = [];
$body = preg_replace_callback('~<h2(\s[^>]*)?>(.*?)</h2>~is', static function (array $m) use (&$toc, &$used): string {
    $attrs = $m[1] ?? '';
    $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if (preg_match('~\sid="([^"]+)"~', $attrs, $idm)) {
        $id = $idm[1];
    } else {
        $base = slugify($text) ?: 'bolum';
        $id = $base;
        for ($i = 2; isset($used[$id]); $i++) {
            $id = $base . '-' . $i;
        }
        $attrs .= ' id="' . e($id) . '"';
    }
    $used[$id] = true;
    if ($text !== '') {
        $toc[] = [$id, $text];
    }
    return '<h2' . $attrs . '>' . $m[2] . '</h2>';
}, $body) ?? $body;
$hasToc = count($toc) >= 3;
// Sayfa fotoğrafları (App\Core\PageImages): başlık yanında bant, h2 sınırlarında figürler, sonda kapanış; kaydı olmayan yer basılmaz.
$gorselTuru = App\Core\PageImages::typeOfSection((string) ($page['section'] ?? ''));
$gorselSlug = (string) $page['slug'];
?>
<div class="container">
  <div class="read<?= $hasToc ? ' has-toc' : '' ?>">
    <div class="read-main">
      <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
      <article class="prose">
        <?php $bant = App\Core\PageImages::banner($gorselTuru, $gorselSlug, 'read'); if ($bant !== ''): ?><div class="page-head has-bant"><div><?php endif; ?>
        <h1><?= e($page['title']) ?></h1>
        <?php /* Tarih: PageController::modified (metin + yer tutucu verisi; JSON-LD dateModified ve sitemap lastmod ile aynı). */ ?>
        <?php $guncelleme = (string) (($modified ?? null) ?: ($page['updated_at'] ?? '')); if ($guncelleme !== ''): ?><p class="meta-line">Son güncelleme: <?= e(tr_date($guncelleme)) ?></p><?php endif; ?>
        <?php if ($bant !== ''): ?></div><?= $bant ?></div><?php endif; ?>
        <?= App\Core\PageImages::withFigures((string) $this->insert('partials/prose', ['html' => $body]), $gorselTuru, $gorselSlug) ?>
        <?= App\Core\PageImages::closing($gorselTuru, $gorselSlug) ?>
      </article>
    </div>
    <?php if ($hasToc): ?>
    <nav class="toc" aria-label="Bu sayfada">
      <p class="toc-h">Bu sayfada</p>
      <ol>
        <?php foreach ($toc as [$id, $text]): ?><li><a href="#<?= e($id) ?>"><?= e($text) ?></a></li><?php endforeach; ?>
      </ol>
    </nav>
    <?php endif; ?>
  </div>
</div>
<?php if (str_contains($body, 'tbl-suzgec')): /* büyük başvuru tablosu (OranTablolari): arama kutusu (ortak TextMatch + eş anlamlı sözlük, ?ara= derin bağlantısı); JS kapalıyken tablo tamdır */ ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="tablo-suzgec-esanlam"><?= json_encode(App\Core\TextMatch::esAnlamlilar('genel'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/textmatch.js')) ?>" defer></script>
<script src="<?= e(asset('js/tablo-suzgec.js')) ?>" defer></script>
<?php $this->end(); ?>
<?php endif; ?>
<?php if (preg_match('~<tr\b[^>]*\bid="~', $body)): /* çapalı tablo satırı (#hp-600, #fs-2026 …): site aramasının derin bağlantısı */ ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/derin-baglanti.js')) ?>" defer></script>
<?php $this->end(); ?>
<?php endif; ?>
