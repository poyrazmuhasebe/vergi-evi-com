<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\ZiyaretcilerController as C;
use App\Core\Ziyaretci\Cozumleyici;
use App\Core\Ziyaretci\Grafik;
use App\Core\Ziyaretci\Ongoru;
use App\Core\Ziyaretci\Rapor;

$this->layout('layouts/admin', ['title' => 'Ziyaretçiler · Dönem raporu', 'active' => 'ziyaretciler']);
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
    if ($b === 'kanal') {
        return Cozumleyici::KANALLAR[$d] ?? ($d === '' ? 'Bilinmiyor (0082 öncesi)' : $d);
    }
    if ($d === '') {
        return 'Bilinmiyor';
    }
    return $d === '--' ? 'Yerel ağ' : $d;
};
?>
<?= $this->insert('admin/ziyaretciler/_ust', ['baslik' => 'Ziyaretçiler', 'sekme' => 'ziyaretciler/gecmis', 'acik' => $acik, 'suzgec' => $suzgec]) ?>

<nav class="row-gap" aria-label="Tarih aralığı">
  <?php foreach (C::ARALIKLAR as $k => $l): if ($k === 'ozel') { continue; } ?>
    <a class="btn btn-sm <?= $aralik === (string) $k ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(admin_path('ziyaretciler/gecmis') . '?aralik=' . rawurlencode((string) $k) . $suzgec['sorgu']) ?>"<?= $aralik === (string) $k ? ' aria-current="true"' : '' ?>><?= e($l) ?></a>
  <?php endforeach; ?>
</nav>
<form method="get" class="liste-suzgec" aria-label="Özel tarih aralığı">
  <input type="hidden" name="aralik" value="ozel">
  <?php if ($suzgec['supheli']): ?><input type="hidden" name="supheli" value="1"><?php endif; ?>
  <?php if ($suzgec['ic']): ?><input type="hidden" name="ic" value="1"><?php endif; ?>
  <label class="fld"><span>Başlangıç</span><input type="date" name="bas" value="<?= e($bas) ?>" max="<?= e(date('Y-m-d')) ?>" required></label>
  <label class="fld"><span>Bitiş</span><input type="date" name="bit" value="<?= e($bit) ?>" max="<?= e(date('Y-m-d')) ?>" required></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Göster</button></div>
</form>
<?= $this->insert('admin/ziyaretciler/_suzgec', ['suzgec' => $suzgec, 'gizli' => ['aralik' => $aralik] + ($aralik === 'ozel' ? ['bas' => $bas, 'bit' => $bit] : []),
    'sayilar' => $ziyaret ? [2 => $ziyaret['kova'][2], 3 => $ziyaret['kova'][3]] : []]) ?>
<p class="muted"><?= e($tr($bas)) ?><?= $bas !== $bit ? ' – ' . e($tr($bit)) : '' ?> · Gösterilen: <?= e(\App\Core\TextMatch::lower($suzgec['etiket'])) ?>.
  Tekil = günlük tekil ziyaretçilerin toplamı (çerezsiz, yaklaşık; aynı kişi farklı günlerde ayrı sayılır). Sayfa görüntüleme yalnız başarılı (durum &lt; 400) GET isteğidir; form gönderimi ve hatalı istekler ayrı sayılır.</p>
<?php if ($hata): ?><div class="alert alert-warning" role="alert"><?= e($hata) ?></div><?php endif; ?>
<?php if ($veri):
    $sec = $veri['secili'];
    $t = $sec['toplam'];
    $kt = $veri['toplam'];
    $gunler = $sec['gunler'];
    $istek = static function (int $kova) use ($veri): array {
        $o = ['goruntuleme' => 0, 'post' => 0, 'hata' => 0];
        foreach ($veri['boyut']['istek'][$kova] ?? [] as $r) {
            $o[$r['d']] = ($o[$r['d']] ?? 0) + $r['g'];
        }
        return $o;
    };
    $secIstek = ['goruntuleme' => 0, 'post' => 0, 'hata' => 0];
    foreach ($sec['boyut']['istek'] ?? [] as $r) {
        $secIstek[$r['d']] = ($secIstek[$r['d']] ?? 0) + $r['g'];
    }
    $botIstek = array_sum($istek(1));
    $zo = $ziyaret['ozet'] ?? null;
    $saatlik = count($gunler) <= 3;
    $zs = $ziyaret['saatlik'] ?? [];
    $zg = $ziyaret['gunluk'] ?? [];
    if ($saatlik) {
        $et = $z = $g = $v = [];
        foreach (array_keys($gunler) as $gun) {
            for ($s = 0; $s < 24; $s++) {
                $k = $gun . ' ' . sprintf('%02d', $s);
                $et[] = (count($gunler) > 1 ? date('d.m', strtotime($gun)) . ' ' : '') . sprintf('%02d:00', $s);
                $z[] = $sec['saatler'][$k][1] ?? 0;
                $g[] = $sec['saatler'][$k][0] ?? 0;
                $v[] = $zs[$k] ?? 0;
            }
        }
    } else {
        $et = array_map(static fn ($d) => date('d.m', strtotime($d)), array_keys($gunler));
        $z = array_map(static fn ($v) => $v[1], array_values($gunler));
        $g = array_map(static fn ($v) => $v[0], array_values($gunler));
        $v = array_map(static fn ($d) => $zg[$d][0] ?? 0, array_keys($gunler));
    }
    $azDonem = (int) ($zo['ziyaret'] ?? 0) < Ongoru::AZ_VERI;
    $oran = static fn (int $pay, int $payda, bool $az): string => $payda <= 0 ? '—' : ($az ? $sayi($pay) . ' / ' . $sayi($payda) : '%' . $sayi((int) round($pay / $payda * 100)));
    $sayfaTablo = static function (array $liste, string $bos, bool $giris) use ($sayi, $oran, $ziyaret): string {
        if (!$liste) {
            return '<p class="muted">' . e($bos) . '</p>';
        }
        $max = max(array_column($liste, 'ziyaret'));
        $h = '<div class="table-wrap"><table class="tbl zy-dagilim"><thead><tr><th scope="col">Sayfa</th><th scope="col" class="num">Ziyaret</th><th scope="col" class="num">'
            . ($giris ? 'Hemen çıkma' : 'Tek sayfalık') . '</th></tr></thead><tbody>';
        foreach ($liste as $r) {
            $ad = Rapor::sayfaAdi($r['yol'], $ziyaret['adlar'] ?? []);
            $h .= '<tr><td>' . Rapor::yolHtml($r['yol'], $ad !== '' ? $ad : $r['yol'])
                . ($ad !== '' ? '<br><small class="muted">' . e($r['yol']) . '</small>' : '') . Grafik::cubuk($r['ziyaret'], $max) . '</td><td class="num">' . $sayi($r['ziyaret']) . '</td><td class="num">'
                . e($giris ? $oran($r['hemenCikan'], $r['ziyaret'], $r['ziyaret'] < Ongoru::AZ_VERI) : $sayi($r['hemenCikan'])) . '</td></tr>';
        }
        return $h . '</tbody></table></div>';
    };
?>
<section class="ak-kartlar" aria-label="Aralık özeti">
  <div class="card ak-kart"><span class="muted">Tekil ziyaretçi</span><strong><?= $sayi($t[1]) ?></strong><small class="muted">günlük tekil toplamı</small></div>
  <div class="card ak-kart"><span class="muted">Ziyaret</span><strong><?= $sayi((int) ($zo['ziyaret'] ?? 0)) ?></strong><small class="muted">30 dk hareketsizlikle biter</small></div>
  <div class="card ak-kart"><span class="muted">Sayfa görüntüleme</span><strong><?= $sayi($t[0]) ?></strong><small class="muted"><?= $secIstek['post'] + $secIstek['hata'] > 0 ? 'ayrıca ' . $sayi($secIstek['post']) . ' form gönderimi, ' . $sayi($secIstek['hata']) . ' hatalı istek' : 'her sayfa açılışı +1' ?></small></div>
  <div class="card ak-kart"><span class="muted">Ziyaret başına sayfa</span><strong><?= $zo && $zo['ziyaret'] > 0 ? e(number_format($zo['sayfaZiyaret'], 1, ',', '.')) : '—' ?></strong></div>
  <div class="card ak-kart"><span class="muted">Ortalama ziyaret süresi</span><strong><?= $zo && $zo['cokSayfa'] > 0 ? e(Ongoru::sure($zo['ortSure'])) : '—' ?></strong><small class="muted">yalnız birden çok sayfalı <?= $sayi((int) ($zo['cokSayfa'] ?? 0)) ?> ziyaret</small></div>
  <div class="card ak-kart"><span class="muted">Hemen çıkma oranı</span><strong><?= $zo && $zo['ziyaret'] > 0 ? e($oran($zo['tekSayfa'], $zo['ziyaret'], false)) : '—' ?></strong><small class="muted"><?= $zo ? $sayi($zo['tekSayfa']) : '0' ?> tek sayfalık ziyaret<?= $azDonem && $zo && $zo['ziyaret'] > 0 ? ' · az veri' : '' ?></small></div>
  <div class="card ak-kart"><span class="muted">Ayrı tutulan</span><strong><?= $sayi($kt[2][1]) ?> şüpheli</strong><small class="muted"><?= $sayi($kt[3][1]) ?> iç (yönetici) · <?= $sayi($botIstek) ?> bot isteği<?= $suzgec['supheli'] || $suzgec['ic'] ? ' · seçilenler yukarıya dahil' : '' ?></small></div>
</section>
<section class="card">
  <h2 class="h3"><?= $saatlik ? 'Saatlik' : 'Günlük' ?> tekil ziyaretçi, ziyaret ve sayfa görüntüleme</h2>
  <p class="zy-lejant"><span class="zy-l zg-g"></span> Sayfa görüntüleme <span class="zy-l zg-v"></span> Ziyaret <span class="zy-l zg-z"></span> Tekil ziyaretçi</p>
  <div class="zg-kap"><?= Grafik::sutun($et, ['Sayfa görüntüleme' => ['zg-g', $g], 'Ziyaret' => ['zg-v', $v], 'Tekil ziyaretçi' => ['zg-z', $z]], ($saatlik ? 'Saatlik' : 'Günlük') . ' tekil ziyaretçi, ziyaret ve sayfa görüntüleme grafiği') ?></div>
  <details class="zy-veri"><summary>Grafiğin verileri (tablo)</summary>
    <div class="table-wrap"><table class="tbl"><thead><tr><th scope="col"><?= $saatlik ? 'Saat' : 'Gün' ?></th><th scope="col" class="num">Tekil</th><th scope="col" class="num">Ziyaret</th><th scope="col" class="num">Görüntüleme</th></tr></thead><tbody>
    <?php foreach ($et as $i => $e): ?><tr><td><?= e($e) ?></td><td class="num"><?= $sayi($z[$i]) ?></td><td class="num"><?= $sayi($v[$i]) ?></td><td class="num"><?= $sayi($g[$i]) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php if ($saatlik): ?><p class="muted zy-kucuk">Ziyaret, başladığı saate yazılır. Saatlik tekil o saatteki kişi sayısıdır.</p><?php endif; ?>
  </details>
</section>
<div class="ak-grid">
  <section class="card"><h2 class="h3">Giriş sayfaları</h2><?= $sayfaTablo($ziyaret['giris'] ?? [], 'Kayıt yok.', true) ?></section>
  <section class="card"><h2 class="h3">Çıkış sayfaları</h2><?= $sayfaTablo($ziyaret['cikis'] ?? [], 'Kayıt yok.', false) ?>
    <p class="muted zy-kucuk">Çıkış sayfası ziyaretin son görüntülenen sayfasıdır; tek sayfalık ziyarette giriş ve çıkış aynıdır.</p></section>
  <section class="card zy-genis">
    <h2 class="h3">Kanallar</h2>
    <?php $kl = $ziyaret['kanallar'] ?? []; if (!$kl): ?><p class="muted">Kayıt yok.</p><?php else: $max = max(array_column($kl, 'ziyaret')); $kt0 = array_sum(array_column($kl, 'ziyaret')); ?>
    <div class="table-wrap"><table class="tbl zy-dagilim"><thead><tr><th scope="col">Kanal</th><th scope="col" class="num">Ziyaret</th><th scope="col" class="num">Pay</th><th scope="col" class="num">Görüntüleme</th><th scope="col" class="num">Sayfa/ziyaret</th><th scope="col" class="num">Hemen çıkma</th></tr></thead><tbody>
      <?php foreach ($kl as $r): ?>
      <tr><td><?= e(Cozumleyici::KANALLAR[$r['kanal']] ?? ($r['kanal'] === '' ? 'Bilinmiyor (0082 öncesi)' : $r['kanal'])) ?><?= Grafik::cubuk($r['ziyaret'], $max) ?></td><td class="num"><?= $sayi($r['ziyaret']) ?></td>
        <td class="num"><?= e($oran($r['ziyaret'], $kt0, $azDonem)) ?></td><td class="num"><?= $sayi($r['goruntuleme']) ?></td><td class="num"><?= e(number_format($r['sayfaZiyaret'], 1, ',', '.')) ?></td>
        <td class="num"><?= e($oran((int) round($r['hemenCikma'] * $r['ziyaret']), $r['ziyaret'], $r['ziyaret'] < Ongoru::AZ_VERI)) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <p class="muted zy-kucuk">Kanal, ziyaretin giriş kaynağıdır: arama motoru (organik), yapay zekâ asistanı, sosyal medya, yönlendiren site, gömülü araç (/gom) ya da doğrudan.</p>
    <?php endif; ?>
  </section>
</div>
<div class="ak-grid">
<?php foreach ($boyutlar as $b => [$baslik, $sutun]): $liste = $sec['boyut'][$b] ?? []; $max = $liste ? max(array_column($liste, 'g')) : 0; ?>
  <section class="card<?= $b === 'sayfa' || $b === 'kaynak' ? ' zy-genis' : '' ?>">
    <h2 class="h3"><?= e($baslik) ?></h2>
    <?php if (!$liste): ?><p class="muted">Kayıt yok.</p><?php else: ?>
    <div class="table-wrap"><table class="tbl zy-dagilim"><thead><tr><th scope="col"><?= e($sutun) ?></th><th scope="col" class="num">Görüntüleme</th><th scope="col" class="num">Ziyaretçi</th></tr></thead><tbody>
      <?php foreach (array_slice($liste, 0, $b === 'sayfa' ? 25 : 12) as $r): ?>
        <tr><td><?php if ($b === 'sayfa'): ?><?= Rapor::yolHtml($r['d']) ?><?php else: ?><?= e($etiket($b, $r['d'])) ?><?php endif; ?>
          <?= Grafik::cubuk($r['g'], $max) ?></td><td class="num"><?= $sayi($r['g']) ?></td><td class="num"><?= $sayi($r['z']) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
  <section class="card">
    <h2 class="h3">Yanıt durumları (seçili trafik, tüm istekler)</h2>
    <?php $d0 = $sec['boyut']['durum'] ?? []; if (!$d0): ?><p class="muted">Kayıt yok.</p><?php else: ?>
    <table class="tbl"><thead><tr><th scope="col">Durum</th><th scope="col" class="num">İstek</th></tr></thead><tbody>
      <?php foreach ($d0 as $r): ?><tr><td><?= e($r['d']) ?></td><td class="num"><?= $sayi($r['g']) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
</div>
<?php endif; ?>
<?= $this->insert('admin/ziyaretciler/_alt', ['geo' => $geo]) ?>
