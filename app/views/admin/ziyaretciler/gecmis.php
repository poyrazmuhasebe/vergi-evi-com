<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\ZiyaretcilerController as C;
use App\Core\Ziyaretci\Cozumleyici;
use App\Core\Ziyaretci\Grafik;

$this->layout('layouts/admin', ['title' => 'Ziyaretçiler · Geçmiş', 'active' => 'ziyaretciler']);
$sayi = static fn (int $n): string => number_format($n, 0, ',', '.');
$tr = static fn (string $d): string => date('d.m.Y', (int) strtotime($d));
$boyutlar = [
    'sayfa' => ['En çok bakılan sayfalar ve araçlar', 'Sayfa'], 'kaynak' => ['Gelinen siteler', 'Alan adı'], 'motor' => ['Arama motorları ve yapay zekâ asistanları', 'Kaynak'],
    'cihaz' => ['Cihaz türü', 'Cihaz'], 'tarayici' => ['Tarayıcı', 'Tarayıcı'], 'os' => ['İşletim sistemi', 'Sistem'], 'ulke' => ['Ülke', 'Ülke'],
];
$etiket = static function (string $b, string $d): string {
    if ($b === 'cihaz') {
        return Cozumleyici::CIHAZLAR[$d] ?? $d;
    }
    if ($d === '') {
        return 'Bilinmiyor';
    }
    return $d === '--' ? 'Yerel ağ' : $d;
};
?>
<?= $this->insert('admin/ziyaretciler/_ust', ['baslik' => 'Ziyaretçiler', 'sekme' => 'ziyaretciler/gecmis', 'acik' => $acik]) ?>

<nav class="row-gap" aria-label="Tarih aralığı">
  <?php foreach (C::ARALIKLAR as $k => $l): if ($k === 'ozel') { continue; } ?>
    <a class="btn btn-sm <?= $aralik === (string) $k ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(admin_path('ziyaretciler/gecmis') . '?aralik=' . rawurlencode((string) $k)) ?>"<?= $aralik === (string) $k ? ' aria-current="true"' : '' ?>><?= e($l) ?></a>
  <?php endforeach; ?>
</nav>
<form method="get" class="liste-suzgec" aria-label="Özel tarih aralığı">
  <input type="hidden" name="aralik" value="ozel">
  <label class="fld"><span>Başlangıç</span><input type="date" name="bas" value="<?= e($bas) ?>" max="<?= e(date('Y-m-d')) ?>" required></label>
  <label class="fld"><span>Bitiş</span><input type="date" name="bit" value="<?= e($bit) ?>" max="<?= e(date('Y-m-d')) ?>" required></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Göster</button></div>
</form>
<p class="muted"><?= e($tr($bas)) ?><?= $bas !== $bit ? ' – ' . e($tr($bit)) : '' ?> · Ziyaretçi = günlük tekil ziyaretçilerin toplamı (çerezsiz; aynı kişi farklı günlerde ayrı sayılır).</p>
<?php if ($hata): ?><div class="alert alert-warning" role="alert"><?= e($hata) ?></div><?php endif; ?>
<?php if ($veri):
    $t = $veri['toplam'];
    $gunler = $veri['gunler'];
    $saatlik = count($gunler) <= 3;
    if ($saatlik) {
        $et = $z = $g = [];
        foreach (array_keys($gunler) as $gun) {
            for ($s = 0; $s < 24; $s++) {
                $k = $gun . ' ' . sprintf('%02d', $s);
                $et[] = (count($gunler) > 1 ? date('d.m', strtotime($gun)) . ' ' : '') . sprintf('%02d:00', $s);
                $z[] = $veri['saatler'][$k][0][1] ?? 0;
                $g[] = $veri['saatler'][$k][0][0] ?? 0;
            }
        }
    } else {
        $et = array_map(static fn ($d) => date('d.m', strtotime($d)), array_keys($gunler));
        $z = array_map(static fn ($v) => $v[0][1], array_values($gunler));
        $g = array_map(static fn ($v) => $v[0][0], array_values($gunler));
    }
?>
<section class="ak-kartlar" aria-label="Aralık özeti">
  <div class="card ak-kart"><span class="muted">Ziyaretçi</span><strong><?= $sayi($t[0][1]) ?></strong><small class="muted">günlük tekil toplamı</small></div>
  <div class="card ak-kart"><span class="muted">Sayfa görüntüleme</span><strong><?= $sayi($t[0][0]) ?></strong><small class="muted">ziyaretçi başına <?= $t[0][1] > 0 ? e(number_format($t[0][0] / $t[0][1], 1, ',', '.')) : '0' ?></small></div>
  <div class="card ak-kart"><span class="muted">Bot isteği</span><strong><?= $sayi($t[1][0]) ?></strong><small class="muted">grafiklere dahil değil</small></div>
</section>
<section class="card">
  <h2 class="h3"><?= $saatlik ? 'Saatlik' : 'Günlük' ?> ziyaretçi ve sayfa görüntüleme</h2>
  <p class="zy-lejant"><span class="zy-l zg-g"></span> Sayfa görüntüleme <span class="zy-l zg-z"></span> Ziyaretçi</p>
  <?= Grafik::sutun($et, ['Sayfa görüntüleme' => ['zg-g', $g], 'Ziyaretçi' => ['zg-z', $z]], ($saatlik ? 'Saatlik' : 'Günlük') . ' ziyaretçi ve sayfa görüntüleme grafiği') ?>
  <details class="zy-veri"><summary>Grafiğin verileri (tablo)</summary>
    <div class="table-wrap"><table class="tbl"><thead><tr><th scope="col"><?= $saatlik ? 'Saat' : 'Gün' ?></th><th scope="col" class="num">Ziyaretçi</th><th scope="col" class="num">Görüntüleme</th></tr></thead><tbody>
    <?php foreach ($et as $i => $e): ?><tr><td><?= e($e) ?></td><td class="num"><?= $sayi($z[$i]) ?></td><td class="num"><?= $sayi($g[$i]) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </details>
</section>
<div class="ak-grid">
<?php foreach ($boyutlar as $b => [$baslik, $sutun]): $liste = $veri['boyut'][$b][0] ?? []; $max = $liste ? max(array_column($liste, 'g')) : 0; ?>
  <section class="card<?= $b === 'sayfa' || $b === 'kaynak' ? ' zy-genis' : '' ?>">
    <h2 class="h3"><?= e($baslik) ?></h2>
    <?php if (!$liste): ?><p class="muted">Kayıt yok.</p><?php else: ?>
    <div class="table-wrap"><table class="tbl zy-dagilim"><thead><tr><th scope="col"><?= e($sutun) ?></th><th scope="col" class="num">Görüntüleme</th><th scope="col" class="num">Ziyaretçi</th></tr></thead><tbody>
      <?php foreach (array_slice($liste, 0, $b === 'sayfa' ? 25 : 12) as $r): ?>
        <tr><td><?php if ($b === 'sayfa'): ?><a href="<?= e(path($r['d'])) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['d']) ?></a><?php else: ?><?= e($etiket($b, $r['d'])) ?><?php endif; ?>
          <?= Grafik::cubuk($r['g'], $max) ?></td><td class="num"><?= $sayi($r['g']) ?></td><td class="num"><?= $sayi($r['z']) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
<?php $durum = $veri['boyut']['durum'] ?? []; ?>
  <section class="card">
    <h2 class="h3">Yanıt durumları (insan)</h2>
    <?php $d0 = $durum[0] ?? []; if (!$d0): ?><p class="muted">Kayıt yok.</p><?php else: ?>
    <table class="tbl"><thead><tr><th scope="col">Durum</th><th scope="col" class="num">İstek</th></tr></thead><tbody>
      <?php foreach ($d0 as $r): ?><tr><td><?= e($r['d']) ?></td><td class="num"><?= $sayi($r['g']) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
</div>
<?php endif; ?>
<?= $this->insert('admin/ziyaretciler/_alt', ['geo' => $geo]) ?>
