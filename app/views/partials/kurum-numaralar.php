<?php
/**
 * Bir kurumun numara listesi (birim | telefon | dahili | not | düzeltme öner). Ortak: partials/kurum-sonuc (ayrıntı kartı; dizinde
 * "Tüm numaralar" JS ile bu listeyi ?kurum=ID&parca=1'den alır) ve pages/kurum (kurum sayfası).
 * @var array $k kurum (numaralar dahil)
 * @var list<string> $vurgu vurgulanacak arama terimleri (boşsa yalnız kaçış)
 */
use App\Core\KurumRehberi as KR;

$vurgu = isset($vurgu) && is_array($vurgu) ? $vurgu : [];
$v = static fn (string $s): string => KR::vurgula($s, $vurgu);
$taban = path('/kurum-numaralari');
?>
<ul class="kr-nlist" data-kr-numaralar>
<?php foreach ($k['numaralar'] as $n): $kt = (string) $n['kaynak_turu']; $tels = KR::telParcala((string) $n['telefon']); ?>
  <li class="kr-no">
    <span class="kr-birim"><span class="kb"><?= $v($n['birim']) ?></span><?php if ($kt === App\Core\KurumTalep::KAYNAK): ?> <span class="badge badge-info">Ziyaretçi bildirimi, yönetici onaylı</span><?php elseif ($kt !== 'resmi'): ?> <span class="badge badge-warn" title="Kullanıcı derlemesi; resmî kaynakla doğrulanmamış">Doğrulanmamış</span><?php endif; ?></span>
    <span class="kr-tels"><?php foreach ($tels as $t): ?><a class="kr-tel" href="tel:<?= e(KR::telHref($t)) ?>" data-kr-tel><?= $vurgu && KR::telEslesir($t, $vurgu) ? '<mark>' . e($t) . '</mark>' : e($t) ?></a><?php endforeach; ?><?php if (!$tels): ?><span class="kr-santral">Santral üzerinden</span><?php endif; ?></span>
    <?php if ($n['dahili'] !== ''): ?><span class="kr-dahili">Dahili <b><?= $vurgu && KR::telEslesir((string) $n['dahili'], $vurgu) ? '<mark>' . e($n['dahili']) . '</mark>' : e($n['dahili']) ?></b></span><?php endif; ?>
    <?php if ($n['aciklama'] !== ''): ?><span class="kr-nnot"><?= $v($n['aciklama']) ?></span><?php endif; ?>
    <a class="kt-oner" rel="nofollow" href="<?= e($taban . '?talep=dahili&numara=' . (int) $n['id']) ?>#numara-talebi" aria-label="<?= e('Dahili ekle / düzeltme öner: ' . ($n['birim'] !== '' ? $n['birim'] : 'bu numara')) ?>">Düzeltme öner</a>
  </li>
<?php endforeach; ?>
</ul>
