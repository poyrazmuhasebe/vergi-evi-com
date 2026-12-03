<?php
/**
 * /arama — gruplu site araması sonuç sayfası. Sıra öneri kutusuyla aynıdır (Search::ara sözleşmesi, App\Core\AramaSunum):
 * en iyi eşleşme → gruplar (sunucunun sırası; grup başına AramaSunum::SAYFA_GRUP_SINIRI) → fazlası ?grup=<kod> sekmesinde.
 * TCKN/VKN/IBAN biçimli sorgu aranmaz ve sayfaya geri yazılmaz; doğrulama aracına yönlendirilir. Sayfa noindex (denetleyici).
 * Denetleyici 'sonuc' (Search::ara çıktısı) verirse yeniden aranmaz.
 *
 * @var App\Core\View $this
 * @var string $q
 */
use App\Core\AramaSunum;
use App\Core\TextMatch;
use App\Core\Tools;

$this->layout('layouts/main', ['seo' => $seo]);
$q = (string) ($q ?? '');
$s = AramaSunum::sonuc($q, 'sayfa', isset($sonuc) && is_array($sonuc) ? $sonuc : null);
$kisisel = $s['tur'] === 'kisisel';
$grup = (string) ($grup ?? ($_GET['grup'] ?? ''));
$grup = is_string($grup) && isset(AramaSunum::GRUPLAR[$grup]) ? $grup : '';
$secili = null;
foreach ($s['gruplar'] as $g) {
    if ($g['kod'] === $grup) {
        $secili = $g;
    }
}
$toplam = AramaSunum::toplam($s);
$tooShort = $q !== '' && !$kisisel && mb_strlen($q) < 2;
$aramaUrl = static fn (string $sorgu, string $kod = ''): string => path('/arama') . '?q=' . rawurlencode($sorgu) . ($kod !== '' ? '&grup=' . rawurlencode($kod) : '');
$hl = static fn (string $t, array $o): string => TextMatch::highlightTerms($t, $o['vurgu'] ?: $s['terimler']);
$sayi = static fn (int $n): string => number_format($n, 0, ',', '.');
$populer = array_slice(array_values(array_filter(Tools::active(), static fn ($t) => (int) ($t['is_featured'] ?? 0) === 1)), 0, 6);
$kategoriler = App\Core\Menu::toolColumns(0);

/** Tek sonuç satırı (liste öğesi). */
$satir = static function (array $o) use ($hl): string {
    $h = '<li><a class="sr-item" href="' . e(AramaSunum::href($o['url'])) . '"><span class="sr-title">' . $hl($o['baslik'], $o) . '</span>';
    if ($o['ust'] !== '') {
        $h .= '<span class="sr-ust">' . e($o['ust']) . '</span>';
    }
    if ($o['ozet'] !== '') {
        $h .= '<span class="sr-ozet">' . $hl($o['ozet'], $o) . '</span>';
    }
    return $h . '</a></li>';
};
?>
<div class="container search-page">
  <div class="page-head"><h1>Sitede ara</h1></div>
  <?= $this->insert('partials/arama-kutusu', ['sinif' => 'search-page-form', 'ornek' => 'Örn. KDV, kdv son gün, 600, Kadıköy vergi dairesi', 'deger' => $kisisel ? '' : $q, 'odak' => true]) ?>

  <?php if ($kisisel && $s['yonlendir']): ?>
    <div class="sr-yonlendir" role="note">
      <p><?= icon('lock') ?> <span>Kişisel veri biçiminde bir değer yazdınız. Güvenliğiniz için bu değer aranmaz ve arama kayıtlarına yazılmaz.</span></p>
      <a class="btn btn-primary" href="<?= e(AramaSunum::href($s['yonlendir']['url'])) ?>"><?= e($s['yonlendir']['metin']) ?> →</a>
    </div>
  <?php elseif ($tooShort): ?>
    <p class="search-count">Aramak için en az 2 harf yazın.</p>
  <?php elseif ($q !== ''): ?>
    <p class="search-count"><?php if ($toplam > 0): ?>"<?= e($q) ?>" için <strong><?= $sayi($toplam) ?></strong> sonuç<?php else: ?>"<?= e($q) ?>" için sonuç bulunamadı.<?php endif; ?></p>
    <?php if ($s['oneri'] !== null): ?>
    <p class="search-suggest">Bunu mu demek istediniz: <a href="<?= e($aramaUrl($s['oneri'])) ?>"><?= e($s['oneri']) ?></a>?</p>
    <?php endif; ?>

    <?php if ($s['gruplar'] && ($secili !== null || count($s['gruplar']) > 1)): ?>
    <nav class="sr-tabs" aria-label="Sonuç grupları">
      <ul>
        <li><a href="<?= e($aramaUrl($q)) ?>"<?= $secili === null ? ' aria-current="page"' : '' ?>>Tümü <span class="sr-n"><?= $sayi($toplam) ?></span></a></li>
        <?php foreach ($s['gruplar'] as $g): ?>
        <li><a href="<?= e($aramaUrl($q, $g['kod'])) ?>"<?= $secili !== null && $secili['kod'] === $g['kod'] ? ' aria-current="page"' : '' ?>><?= e($g['ad']) ?> <span class="sr-n"><?= $sayi($g['toplam']) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php endif; ?>

    <?php if ($secili !== null): ?>
      <?php
      // Grup sekmesi: çekirdeğin grup kipi varsa sayfalı tam liste (en iyi eşleşme listenin içinde); yoksa eldeki öğeler
      $gs = AramaSunum::grupSayfasi($q, $secili['kod'], (int) (is_string($_GET['sayfa'] ?? null) ? $_GET['sayfa'] : 1));
      if ($gs !== null) {
          $secili = $gs;
          $sekme = $gs['ogeler'];
      } else {
          $sekme = array_merge($s['en_iyi'] !== null && $s['en_iyi']['grup'] === $secili['kod'] ? [$s['en_iyi']] : [], $secili['ogeler']);
      }
      $sayfaUrl = static fn (int $n): string => $aramaUrl($q, $secili['kod']) . ($n > 1 ? '&sayfa=' . $n : '');
      ?>
      <section class="sr-group" aria-labelledby="sr-g-<?= e($secili['kod']) ?>">
        <h2 id="sr-g-<?= e($secili['kod']) ?>"><?= e($secili['ad']) ?> <span class="sr-n"><?= $sayi($secili['toplam']) ?></span></h2>
        <ul class="sr-list"><?php foreach ($sekme as $o): ?><?= $satir($o) ?><?php endforeach; ?></ul>
        <?php if ($secili['kart']): ?><p class="sr-kart"><a href="<?= e(AramaSunum::href($secili['kart']['url'])) ?>"><?= e($secili['kart']['metin']) ?></a></p><?php endif; ?>
        <?php if (($secili['sayfaSayisi'] ?? 1) > 1): $sn = (int) $secili['sayfa']; $ss = (int) $secili['sayfaSayisi']; ?>
        <nav class="sr-pager" aria-label="Sonuç sayfaları">
          <?php if ($sn > 1): ?><a href="<?= e($sayfaUrl($sn - 1)) ?>" rel="prev">← Önceki</a><?php else: ?><span aria-hidden="true">← Önceki</span><?php endif; ?>
          <span class="sr-pager-n">Sayfa <?= $sn ?> / <?= $ss ?> <span class="muted">(<?= ($sn - 1) * AramaSunum::SEKME_SAYFA + 1 ?>–<?= min($sn * AramaSunum::SEKME_SAYFA, $secili['toplam']) ?>)</span></span>
          <?php if ($sn < $ss): ?><a href="<?= e($sayfaUrl($sn + 1)) ?>" rel="next">Sonraki →</a><?php else: ?><span aria-hidden="true">Sonraki →</span><?php endif; ?>
        </nav>
        <?php elseif ($gs === null && $secili['toplam'] > count($sekme)): ?>
        <p class="muted">En ilgili <?= count($sekme) ?> sonuç gösteriliyor; daha kesin sonuç için aramayı daraltın.</p>
        <?php endif; ?>
        <p><a href="<?= e($aramaUrl($q)) ?>">← Tüm gruplara dön</a></p>
      </section>
    <?php else: ?>
      <?php if ($s['en_iyi']): $o = $s['en_iyi']; ?>
      <section class="sr-best" aria-labelledby="sr-best-h">
        <h2 id="sr-best-h" class="sr-best-h">En iyi eşleşme</h2>
        <a class="sr-best-a" href="<?= e(AramaSunum::href($o['url'])) ?>">
          <span class="sr-title"><?= $hl($o['baslik'], $o) ?></span>
          <?php if ($o['ust'] !== ''): ?><span class="sr-ust"><?= e($o['ust']) ?></span><?php endif; ?>
          <?php if ($o['ozet'] !== ''): ?><span class="sr-ozet"><?= $hl($o['ozet'], $o) ?></span><?php endif; ?>
        </a>
      </section>
      <?php endif; ?>
      <?php foreach ($s['gruplar'] as $g): $gor = array_slice($g['ogeler'], 0, AramaSunum::SAYFA_GRUP_SINIRI); ?>
      <section class="sr-group" aria-labelledby="sr-g-<?= e($g['kod']) ?>">
        <h2 id="sr-g-<?= e($g['kod']) ?>"><?= e($g['ad']) ?> <span class="sr-n"><?= $sayi($g['toplam']) ?></span></h2>
        <?php if ($gor): ?><ul class="sr-list"><?php foreach ($gor as $o): ?><?= $satir($o) ?><?php endforeach; ?></ul><?php endif; ?>
        <?php if ($g['kart']): ?><p class="sr-kart"><a href="<?= e(AramaSunum::href($g['kart']['url'])) ?>"><?= e($g['kart']['metin']) ?></a></p><?php endif; ?>
        <?php if ($g['toplam'] > AramaSunum::gorunen($s, $g, count($gor))): ?>
        <p class="sr-more"><a href="<?= e($aramaUrl($q, $g['kod'])) ?>">Bu gruptaki <?= $sayi($g['toplam']) ?> sonucun tümü →</a></p>
        <?php endif; ?>
      </section>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($toplam === 0): ?>
    <div class="search-empty">
      <p><strong>İpucu:</strong> daha kısa ya da farklı bir kelime deneyin (ör. "kıdem tazminatı nasıl hesaplanır" yerine "kıdem"), yazım hatası olup olmadığını kontrol edin. Kod ararken yalnız kodu yazın (ör. "600", "601").</p>
    </div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($q === '' || $tooShort || $toplam === 0): ?>
    <?php if ($populer): ?>
    <h2 class="search-empty-h">Sık kullanılan araçlar</h2>
    <ul class="chips"><?php foreach ($populer as $t): ?><li><a class="chip" href="<?= e(path('/araclar/' . $t['slug'])) ?>"><?= e($t['menu_label'] ?: $t['name']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if ($kategoriler): ?>
    <h2 class="search-empty-h">Kategorilere göz atın</h2>
    <ul class="chips"><?php foreach ($kategoriler as $c): ?><li><a class="chip" href="<?= e(path('/kategori/' . $c['category']['slug'])) ?>"><?= e($c['category']['name']) ?> <span class="chip-n">(<?= (int) $c['count'] ?>)</span></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <p><a href="<?= e(path('/araclar')) ?>">Tüm araçlar</a> · <a href="<?= e(path('/oranlar')) ?>">Oranlar ve tablolar</a></p>
  <?php endif; ?>
</div>
