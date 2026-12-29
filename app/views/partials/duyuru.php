<?php
/*
 * Site duyurusu şeridi (App\Core\Duyuru): üst bilginin altında, içerikten önce. $duyuru null ise hiçbir şey basılmaz.
 * Başlık h2 değil: sayfanın ilk başlığı içerikteki h1 kalsın. Simge süs (alt boş, ekran okuyucudan gizli); şerit bir "region".
 * Kapat düğmesi betik yokken gizli (hidden) ve mutlak konumlu: betik gösterince yerleşim kaymaz. Kapatılmış duyuruyu tema.js
 * <html data-duyuru-kapali> niteliğine yazar; aşağıdaki tek kural şeridi ilk boyamadan önce gizler. Style niteliği kullanılmaz.
 * Önizleme ($onizleme): panelde gösterilir; kapat düğmesi ve gizleme kuralı basılmaz.
 */
use App\Core\Duyuru;
use App\Core\Media;

if (empty($duyuru)) {
    return;
}
$d = $duyuru;
$onizleme = !empty($onizleme);
$tema = isset(Duyuru::TEMALAR[$d['tema'] ?? '']) ? (string) $d['tema'] : 'genel';
$jeton = preg_replace('/[^a-z0-9-]/', '', Duyuru::jeton($d)); // <style> içine girer: yalnız güvenli karakterler
$link = Duyuru::gecerliLink((string) ($d['link_url'] ?? ''));
$fon = $tema === 'genel' ? (Duyuru::FONLAR[$link] ?? null) : null;
$linkMetni = trim((string) ($d['link_metni'] ?? '')) ?: 'Ayrıntılar';
$kapatilabilir = !$onizleme && (int) ($d['kapatilabilir'] ?? 1) === 1;
$desen = Media::find('duyuru-desen');
$ozelDesen = $desen && !empty($desen['file_path']) && is_file(ROOT_PATH . '/' . $desen['file_path']);
?>
<?php if ($kapatilabilir || $ozelDesen): ?><style><?php if ($kapatilabilir): ?>html[data-duyuru-kapali~="<?= e($jeton) ?>"] .duyuru{display:none}<?php endif; ?><?php if ($ozelDesen): ?>.duyuru{--dy-desen:url("<?= e(Media::url('duyuru-desen')) ?>")}<?php endif; ?></style>
<?php endif; ?>
<aside class="duyuru duyuru-<?= e($tema) ?><?= $fon !== null ? ' duyuru-fotografli' : '' ?>" aria-label="Duyuru"<?= $kapatilabilir ? ' data-duyuru="' . e($jeton) . '"' : '' ?>>
  <?php if ($fon !== null): ?>
    <?= Media::img($fon, ['class' => 'duyuru-fon', 'alt' => '', 'loading' => 'eager']) ?>
  <?php endif; ?>
  <div class="container duyuru-in">
    <span class="duyuru-simge" aria-hidden="true"><?php if (isset(Duyuru::SIMGELER[$tema])): ?><?= media_img(Duyuru::SIMGELER[$tema], ['alt' => '', 'loading' => 'eager', 'width' => 96, 'height' => 96]) ?><?php else: ?><?= icon('info') ?><?php endif; ?></span>
    <div class="duyuru-metin">
      <?php if (trim((string) ($d['ust_baslik'] ?? '')) !== ''): ?><p class="duyuru-ust"><?= e($d['ust_baslik']) ?></p><?php endif; ?>
      <p class="duyuru-baslik"><?= e($d['baslik']) ?></p>
      <?php if (trim((string) ($d['metin'] ?? '')) !== ''): ?><p class="duyuru-alt"><?= e($d['metin']) ?></p><?php endif; ?>
    </div>
    <?php if ($link !== ''): ?><a class="duyuru-link" href="<?= e($link) ?>"<?= stripos($link, 'https://') === 0 ? ' rel="noopener"' : '' ?>><?= e($linkMetni) ?></a><?php endif; ?>
    <?php if ($kapatilabilir): ?><button class="duyuru-kapat" type="button" data-duyuru-kapat aria-label="Duyuruyu kapat" hidden><?= icon('close') ?></button><?php endif; ?>
  </div>
</aside>
