<?php
/**
 * Vergi dairesi kodları sonuç bölümü: bulunan sayısı, uyarılar, bu sayfadaki kayıtlar ve sayfa bağlantıları.
 * Hem tam sayfada (index.php) hem de JS'in istediği ?parca=1 yanıtında kullanılır.
 * @var App\Core\View $this
 * @var array $tool
 * @var string $q
 * @var string $il
 * @var ?string $hata
 * @var list<array<string, string>> $gorunen
 * @var int $sayfa
 * @var int $toplamSayfa
 * @var int $say
 * @var int $toplam
 * @var list<string> $vurgu vurgulanacak terimler (Rehber::vurguTerimleri; boşsa vurgu yok)
 * @var ?string $oneri "Bunu mu demek istediniz?" önerisi (Rehber::oneri)
 */
use App\Core\TextMatch;
use App\Tools\Vergidairesi\Rehber;

$vurgu = isset($vurgu) && is_array($vurgu) ? $vurgu : [];
$oneri = isset($oneri) && is_string($oneri) && $oneri !== '' ? $oneri : null;
$isaretle = static fn (string $s): string => $vurgu ? TextMatch::highlightTerms($s, $vurgu) : e($s);

$taban = path('/araclar/' . $tool['slug']);
$sayfaUrl = static function (int $p) use ($q, $il, $taban): string {
    $qs = array_filter(['q' => $q, 'il' => $il, 'sayfa' => $p > 1 ? (string) $p : ''], static fn ($v) => $v !== '');
    return $taban . ($qs ? '?' . http_build_query($qs, '', '&', PHP_QUERY_RFC3986) : '');
};
$filtreli = $q !== '' || $il !== '';
$sayiMetni = number_format($say, 0, ',', '.') . ($filtreli ? ' kayıt bulundu' : ' kayıt') . ($toplamSayfa > 1 ? ' · Sayfa ' . $sayfa . ' / ' . $toplamSayfa : '');
$ilk = ($sayfa - 1) * Rehber::SAYFA_BOYUTU;
?>
<div class="vd-sonuc" data-vd-sonuc data-sayi="<?= e($sayiMetni) ?>">
  <?php if ($hata): ?><p class="alert alert-error" role="alert"><?= e($hata) ?></p><?php endif; ?>
  <div class="result-main"><span>Bulunan kayıt</span><b><?= e(number_format($say, 0, ',', '.')) ?></b></div>
  <p class="vd-sayi"><?= e($sayiMetni) ?><?= $filtreli ? '' : ' (tüm liste, plaka sırasıyla)' ?></p>
  <?php if (!$gorunen): ?>
    <?php if ($oneri !== null): ?><p class="vd-oneri">Bunu mu demek istediniz? <a href="<?= e($taban . '?' . http_build_query(array_filter(['q' => $oneri, 'il' => $il], static fn ($v) => $v !== ''), '', '&', PHP_QUERY_RFC3986)) ?>" data-vd-oneri="<?= e($oneri) ?>"><?= e($oneri) ?></a></p><?php endif; ?>
    <p class="alert alert-info">Aramanıza uyan vergi dairesi yok. Daha kısa bir sözcük deneyin (ör. "kadı" ya da yalnız il adı), il seçimini "Tüm iller" yapın ya da kodun ilk üç hanesini (plaka) yazın.</p>
  <?php else: ?>
  <div class="table-wrap"><table class="tbl vd-tbl">
    <thead><tr><th scope="col">Kod</th><th scope="col">Vergi dairesi</th><th scope="col">İl</th></tr></thead>
    <tbody>
    <?php foreach ($gorunen as $r): ?>
      <tr>
        <td class="vd-kod"><code><?= $vurgu ? Rehber::kodVurgu($r['kod'], $vurgu) : e($r['kod']) ?></code></td>
        <td><?= $isaretle($r['ad']) ?><?php if ($r['not'] !== ''): ?><br><small class="vd-not"><?= e($r['not']) ?></small><?php endif; ?></td>
        <td><?= $isaretle($r['il']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
  <?php if ($il !== '' && in_array($il, Rehber::EKSIK_ILLER, true)): ?>
    <p class="alert alert-warning"><?= e($il) ?> için listede kodlu kayıt yok; kodu GİB İnteraktif Vergi Dairesi ya da vergi levhanızdan kontrol edin.</p>
  <?php endif; ?>
  <?php if ($toplamSayfa > 1): ?>
  <nav class="pager" aria-label="Vergi dairesi listesi sayfaları">
    <?php if ($sayfa > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($sayfaUrl($sayfa - 1)) ?>" data-vd-sayfa="<?= $sayfa - 1 ?>" rel="prev">‹ Önceki</a><?php endif; ?>
    <?php foreach (Rehber::sayfaDizisi($sayfa, $toplamSayfa) as $p): ?>
      <?php if ($p === null): ?><span class="vd-bosluk" aria-hidden="true">…</span>
      <?php elseif ($p === $sayfa): ?><span class="btn btn-sm pager-cur" aria-current="page"><?= $p ?></span>
      <?php else: ?><a class="btn btn-ghost btn-sm" href="<?= e($sayfaUrl($p)) ?>" data-vd-sayfa="<?= $p ?>" aria-label="Sayfa <?= $p ?>"><?= $p ?></a><?php endif; ?>
    <?php endforeach; ?>
    <?php if ($sayfa < $toplamSayfa): ?><a class="btn btn-ghost btn-sm" href="<?= e($sayfaUrl($sayfa + 1)) ?>" data-vd-sayfa="<?= $sayfa + 1 ?>" rel="next">Sonraki ›</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php if ($gorunen): ?><p class="result-note">Bu sayfada <?= $ilk + 1 ?>–<?= $ilk + count($gorunen) ?>. kayıtlar gösteriliyor.</p><?php endif; ?>
</div>
