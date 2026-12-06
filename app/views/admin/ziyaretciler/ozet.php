<?php
/**
 * Bugünün özeti (ziyaretçi panelinin açılış ekranı; Z3). IP göstermez. Veri: ZiyaretcilerController::ozetVerisi.
 * @var App\Core\View $this
 */
use App\Core\Ziyaretci\Cozumleyici;
use App\Core\Ziyaretci\Grafik;
use App\Core\Ziyaretci\Ongoru;
use App\Core\Ziyaretci\Rapor;

$this->layout('layouts/admin', ['title' => 'Ziyaretçiler · Bugünün özeti', 'active' => 'ziyaretciler']);
$sayi = static fn (int|float $n): string => number_format((float) $n, 0, ',', '.');
?>
<?= $this->insert('admin/ziyaretciler/_ust', ['baslik' => 'Ziyaretçiler', 'sekme' => 'ziyaretciler', 'acik' => $acik, 'suzgec' => $suzgec]) ?>
<?= $this->insert('admin/ziyaretciler/_suzgec', ['suzgec' => $suzgec, 'gizli' => [], 'sayilar' => $veri ? [2 => $veri['kova'][2], 3 => $veri['kova'][3]] : []]) ?>
<?php if ($hata): ?><div class="alert alert-warning" role="alert"><?= e($hata) ?></div><?php endif; ?>
<?php if ($veri):
    $b = $veri['bugun'];
    $n = (int) $b['ziyaret'];
    $azBugun = $n < Ongoru::AZ_VERI;
    $oran = static fn (int $pay, int $payda, bool $az): string => $payda <= 0 ? '—' : ($az ? $sayi($pay) . ' / ' . $sayi($payda) : '%' . $sayi($pay / $payda * 100));
    // Kart: [etiket, anahtar, tür, açıklama]
    $kartlar = [
        ['Tekil kişi', 'tekil', 'sayi', 'çerezsiz, yaklaşık'],
        ['Ziyaret', 'ziyaret', 'sayi', '30 dk hareketsizlikle biter'],
        ['Sayfa görüntüleme', 'goruntuleme', 'sayi', 'her sayfa açılışı +1'],
        ['Ziyaret başına sayfa', 'sayfaZiyaret', 'ondalik', ''],
        ['Ortalama ziyaret süresi', 'ortSure', 'sure', 'yalnız birden çok sayfalı ' . $sayi((int) $b['cokSayfa']) . ' ziyaret'],
        ['Hemen çıkma oranı', 'hemenCikma', 'oran', 'tek sayfada biten ziyaret'],
    ];
    $goster = static function (array $o, string $anahtar, string $tur) use ($sayi): string {
        if ($tur !== 'sayi' && (int) $o['ziyaret'] === 0) {
            return '—';
        }
        return match ($tur) {
            'ondalik' => number_format((float) $o[$anahtar], 1, ',', '.'),
            'sure' => Ongoru::sure((int) $o[$anahtar]),
            'oran' => '%' . $sayi((float) $o[$anahtar] * 100),
            default => $sayi((int) $o[$anahtar]),
        };
    };
    $karsilastir = static function (array $o, string $anahtar, string $tur) use ($b, $n, $goster): string {
        $deger = $goster($o, $anahtar, $tur);
        if ($tur !== 'sayi' && ($n === 0 || (int) $o['ziyaret'] === 0)) {
            return $deger;
        }
        $az = $n < Ongoru::AZ_VERI || (int) $o['ziyaret'] < Ongoru::AZ_VERI;
        $f = Ongoru::fark((float) $b[$anahtar], (float) $o[$anahtar], $tur, $az);
        return $deger . ' · ' . $f['metin'];
    };
    $h = $veri['saatler'];
    $et = array_map(static fn (string $s): string => $s . ':00', array_keys($h));
?>
<p class="muted">Bugün, <?= e(date('d.m.Y', (int) strtotime($veri['gun']))) ?>, saat <?= e($veri['saat']) ?> itibarıyla. Karşılaştırmalar dünün ve geçen haftanın aynı gününün
  <strong>aynı saatine kadar</strong> başlayan ziyaretlerledir (yarım günü tam günle kıyaslamamak için).</p>
<?php if ($azBugun): ?><div class="alert alert-info" role="status">Az veri: bugün <?= $sayi($n) ?> ziyaret var (<?= (int) Ongoru::AZ_VERI ?>'den az). Küçük sayılarda yüzdeler yanıltıcı olduğu için farklar sayı olarak gösterilir.</div><?php endif; ?>

<section class="ak-kartlar zy-kpi" aria-label="Bugünün göstergeleri">
  <?php foreach ($kartlar as [$etiket, $anahtar, $tur, $aciklama]): ?>
  <div class="card ak-kart"><span class="muted"><?= e($etiket) ?></span><strong><?= e($goster($b, $anahtar, $tur)) ?></strong>
    <?php if ($aciklama !== ''): ?><small class="muted"><?= e($aciklama) ?></small><?php endif; ?>
    <small class="zy-kars">Dün bu saate kadar: <?= e($karsilastir($veri['dun'], $anahtar, $tur)) ?></small>
    <small class="zy-kars">Geçen hafta aynı gün: <?= e($karsilastir($veri['hafta'], $anahtar, $tur)) ?></small>
  </div>
  <?php endforeach; ?>
</section>

<section class="card zy-ongoru" aria-labelledby="zy-ongoru-b">
  <h2 class="h3" id="zy-ongoru-b">Öngörüler</h2>
  <ul><?php foreach ($veri['ongoru'] as $satir): ?><li><?= e($satir) ?></li><?php endforeach; ?></ul>
  <p class="muted zy-kucuk">Kurallı, basit karşılaştırmalardır (ör. dünün aynı saatine göre değişim, en çok giriş, organik arama payı); tahmin değildir.</p>
</section>

<section class="card">
  <h2 class="h3">Saatlik ziyaret ve sayfa görüntüleme</h2>
  <p class="zy-lejant"><span class="zy-l zg-g"></span> Sayfa görüntüleme <span class="zy-l zg-v"></span> Ziyaret <span class="zy-l zg-d"></span> Ziyaret (dün)</p>
  <div class="zg-kap"><?= Grafik::sutun($et, ['Sayfa görüntüleme' => ['zg-g', array_column($h, 'g')], 'Ziyaret' => ['zg-v', array_column($h, 'v')], 'Ziyaret (dün)' => ['zg-d', array_column($h, 'vd')]], 'Bugünün saatlik ziyaret ve sayfa görüntüleme grafiği, dünkü ziyaretle') ?></div>
  <details class="zy-veri"><summary>Grafiğin verileri (tablo)</summary>
    <div class="table-wrap"><table class="tbl"><thead><tr><th scope="col">Saat</th><th scope="col" class="num">Görüntüleme</th><th scope="col" class="num">Ziyaret</th><th scope="col" class="num">Tekil</th><th scope="col" class="num">Ziyaret (dün)</th></tr></thead><tbody>
    <?php foreach ($h as $s => $r): ?><tr><td><?= e($s) ?>:00</td><td class="num"><?= $r['gelecek'] ? '—' : $sayi($r['g']) ?></td><td class="num"><?= $r['gelecek'] ? '—' : $sayi($r['v']) ?></td><td class="num"><?= $r['gelecek'] ? '—' : $sayi($r['z']) ?></td><td class="num"><?= $sayi($r['vd']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <p class="muted zy-kucuk">Ziyaret, başladığı saate yazılır. Saatlik tekil o saatteki kişi sayısıdır; saatler toplanınca günlük tekili aşabilir.</p>
  </details>
</section>

<div class="ak-grid">
  <section class="card">
    <h2 class="h3">En çok giriş sayfaları</h2>
    <?php if (!$veri['giris']): ?><p class="muted">Bugün kayıt yok.</p><?php else: $max = max(array_column($veri['giris'], 'ziyaret')); ?>
    <div class="table-wrap"><table class="tbl zy-dagilim"><thead><tr><th scope="col">Sayfa</th><th scope="col" class="num">Ziyaret</th><th scope="col" class="num">Hemen çıkma</th></tr></thead><tbody>
      <?php foreach ($veri['giris'] as $r): $ad = Rapor::sayfaAdi($r['yol'], $veri['adlar']); ?>
      <tr><td><?= Rapor::yolHtml($r['yol'], $ad !== '' ? $ad : $r['yol']) ?><?php if ($ad !== ''): ?><br><small class="muted"><?= e($r['yol']) ?></small><?php endif; ?>
        <?= Grafik::cubuk($r['ziyaret'], $max) ?></td><td class="num"><?= $sayi($r['ziyaret']) ?></td><td class="num"><?= e($oran($r['hemenCikan'], $r['ziyaret'], $r['ziyaret'] < Ongoru::AZ_VERI)) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2 class="h3">Kanallar</h2>
    <?php if (!$veri['kanallar']): ?><p class="muted">Bugün kayıt yok.</p><?php else: $max = max(array_column($veri['kanallar'], 'ziyaret')); ?>
    <div class="table-wrap"><table class="tbl zy-dagilim"><thead><tr><th scope="col">Kanal</th><th scope="col" class="num">Ziyaret</th><th scope="col" class="num">Pay</th><th scope="col" class="num">Sayfa/ziyaret</th></tr></thead><tbody>
      <?php foreach ($veri['kanallar'] as $r): ?>
      <tr><td><?= e(Cozumleyici::KANALLAR[$r['kanal']] ?? ($r['kanal'] === '' ? 'Bilinmiyor' : $r['kanal'])) ?><?= Grafik::cubuk($r['ziyaret'], $max) ?></td><td class="num"><?= $sayi($r['ziyaret']) ?></td>
        <td class="num"><?= e($oran($r['ziyaret'], $n, $azBugun)) ?></td><td class="num"><?= e(number_format($r['sayfaZiyaret'], 1, ',', '.')) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2 class="h3">En çok görüntülenen araçlar</h2>
    <?php if (!$veri['araclar']): ?><p class="muted">Bugün araç görüntülemesi yok.</p><?php else: $max = max(array_map(static fn ($a) => $a['g'] + $a['gomme'], $veri['araclar'])); ?>
    <div class="table-wrap"><table class="tbl zy-dagilim"><thead><tr><th scope="col">Araç</th><th scope="col" class="num">Görüntüleme</th><th scope="col" class="num">Tekil</th><th scope="col" class="num">Gömme</th></tr></thead><tbody>
      <?php foreach ($veri['araclar'] as $a): ?>
      <tr><td><?= Rapor::yolHtml('/araclar/' . $a['slug'], $a['ad'] !== '' ? $a['ad'] : $a['slug']) ?><?= Grafik::cubuk($a['g'] + $a['gomme'], $max) ?></td>
        <td class="num"><?= $sayi($a['g']) ?></td><td class="num"><?= $sayi($a['z']) ?></td><td class="num"><?= $sayi($a['gomme']) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <p class="muted zy-kucuk">Gömme: aracın başka sitelerdeki gömülü sürümünün (/gom) görüntülenmesi.</p>
    <?php endif; ?>
  </section>
  <section class="card zy-ayri" aria-labelledby="zy-ayri-b">
    <h2 class="h3" id="zy-ayri-b">Ayrı tutulan trafik (bugün)</h2>
    <dl class="zy-dl">
      <dt>Şüpheli</dt><dd><?= $sayi($veri['kova'][2]) ?> ziyaret · <?= $sayi($veri['tekilKova'][2]) ?> tekil<?= $suzgec['supheli'] ? ' <small class="muted">(yukarıya dahil)</small>' : '' ?></dd>
      <dt>İç (yönetici)</dt><dd><?= $sayi($veri['kova'][3]) ?> ziyaret<?= $suzgec['ic'] ? ' <small class="muted">(yukarıya dahil)</small>' : '' ?></dd>
      <dt>Bot</dt><dd><?= $sayi($veri['botGoruntuleme']) ?> sayfa isteği · <?= $sayi($veri['tekilKova'][1]) ?> bot kimliği</dd>
    </dl>
    <p><a href="<?= e(admin_path('ziyaretciler/guvenlik')) ?>">Bot ve güvenlik ekranı →</a></p>
  </section>
</div>
<?php endif; ?>
<?= $this->insert('admin/ziyaretciler/_rapor_pdf', ['tur' => 'ziyaretci']) ?>
<?= $this->insert('admin/ziyaretciler/_alt', ['geo' => $geo]) ?>
