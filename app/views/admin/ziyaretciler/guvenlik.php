<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\ZiyaretcilerController as C;
use App\Core\Ziyaretci\Grafik;
use App\Core\Ziyaretci\Rapor;

$this->layout('layouts/admin', ['title' => 'Ziyaretçiler · Bot ve güvenlik', 'active' => 'ziyaretciler']);
$sayi = static fn (int $n): string => number_format($n, 0, ',', '.');
// IP bağlantısı: son görüldüğü an 7 günden eskiyse maskeli (C::ipGoster); maskeli adres de aranabilir (veritabanında aynı biçimde durur)
$ipLink = static function (string $ip, string $son = ''): string {
    $ip = C::ipGoster($ip, $son);
    return '<a href="' . e(admin_path('ziyaretciler/ip') . '?ip=' . rawurlencode($ip)) . '"><code>' . e($ip) . '</code></a>';
};
$ipTablo = static function (array $rows, string $bos) use ($sayi, $ipLink): string {
    if (!$rows) {
        return '<p class="muted">' . e($bos) . '</p>';
    }
    $h = '<div class="table-wrap"><table class="tbl zy-tbl"><thead><tr><th scope="col">IP</th><th scope="col" class="num">İstek</th><th scope="col" class="num">404</th>'
        . '<th scope="col" class="num">429</th><th scope="col" class="num">Farklı yol</th><th scope="col">Tür</th><th scope="col">Son</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr><td>' . $ipLink((string) $r['ip'], (string) $r['son']) . ($r['ulke'] !== '' ? ' <small class="muted">' . e(C::konum((string) $r['ulke'], '')) . '</small>' : '') . '</td>'
            . '<td class="num">' . $sayi((int) $r['g']) . '</td><td class="num">' . $sayi((int) $r['n404']) . '</td><td class="num">' . $sayi((int) $r['n429']) . '</td>'
            . '<td class="num">' . $sayi((int) $r['yollar']) . '</td><td>' . e((string) $r['bot'] !== '' ? (string) $r['bot'] : 'Tarayıcı') . '</td>'
            . '<td class="nowrap">' . e(date('d.m H:i', strtotime((string) $r['son']))) . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
};
?>
<?= $this->insert('admin/ziyaretciler/_ust', ['baslik' => 'Ziyaretçiler', 'sekme' => 'ziyaretciler/guvenlik', 'acik' => $acik]) ?>
<nav class="row-gap" aria-label="Zaman aralığı">
  <?php foreach (C::GUVENLIK_SAAT as $k => $l): ?>
    <a class="btn btn-sm <?= $saat === $k ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(admin_path('ziyaretciler/guvenlik') . '?saat=' . $k) ?>"<?= $saat === $k ? ' aria-current="true"' : '' ?>><?= e($l) ?></a>
  <?php endforeach; ?>
</nav>
<form method="get" action="<?= e(admin_path('ziyaretciler/ip')) ?>" class="liste-suzgec" role="search" aria-label="IP ara">
  <label class="fld fld-q"><span>IP adresinin istekleri</span><input type="search" name="ip" placeholder="Ör. 203.0.113.7 ya da 2001:db8::1" maxlength="45" autocomplete="off" required></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Göster</button></div>
</form>
<?php if ($hata): ?><div class="alert alert-warning" role="alert"><?= e($hata) ?></div><?php endif; ?>
<?php if ($veri): $t = $veri['toplam'] ?? []; ?>
<section class="ak-kartlar" aria-label="Özet">
  <div class="card ak-kart"><span class="muted">Toplam istek</span><strong><?= $sayi((int) ($t['g'] ?? 0)) ?></strong><small class="muted"><?= $sayi((int) ($t['ipler'] ?? 0)) ?> farklı IP</small></div>
  <div class="card ak-kart"><span class="muted">Bot isteği</span><strong><?= $sayi((int) ($t['bot'] ?? 0)) ?></strong><small class="muted">bilinen bot + otomasyon</small></div>
  <div class="card ak-kart"><span class="muted">404 (bulunamadı)</span><strong><?= $sayi((int) ($t['n404'] ?? 0)) ?></strong></div>
  <div class="card ak-kart"><span class="muted">429 (hız sınırı)</span><strong><?= $sayi((int) ($t['n429'] ?? 0)) ?></strong></div>
</section>
<div class="ak-grid">
  <section class="card">
    <h2 class="h3">Botlar</h2>
    <?php if (!$veri['botlar']): ?><p class="muted">Bot isteği yok.</p><?php else: $max = max(array_map(static fn ($r) => (int) $r['g'], $veri['botlar'])); ?>
    <table class="tbl zy-dagilim"><thead><tr><th scope="col">Bot</th><th scope="col" class="num">İstek</th><th scope="col" class="num">IP</th></tr></thead><tbody>
      <?php foreach ($veri['botlar'] as $r): ?><tr><td><?= e((string) $r['bot']) ?><?= Grafik::cubuk((int) $r['g'], $max) ?></td><td class="num"><?= $sayi((int) $r['g']) ?></td><td class="num"><?= $sayi((int) $r['ipler']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <p class="muted">Botlar tarayıcı kimliğinden (bilinen bot listesi) ve davranıştan (tarayıcı kimliği ya da dil başlığı olmayan istekler) ayrılır. Tarayıcı kimliğini taklit eden botlar aşağıdaki "şüpheli" listesinde görünür.</p>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2 class="h3">En çok 404 alan adresler</h2>
    <?php if (!$veri['yollar404']): ?><p class="muted">404 yok.</p><?php else: ?>
    <table class="tbl"><thead><tr><th scope="col">Adres</th><th scope="col" class="num">İstek</th><th scope="col" class="num">IP</th></tr></thead><tbody>
      <?php foreach ($veri['yollar404'] as $r): ?><tr><td><code class="zy-ua"><?= e((string) $r['yol']) ?></code></td><td class="num"><?= $sayi((int) $r['g']) ?></td><td class="num"><?= $sayi((int) $r['ipler']) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
</div>
<section class="card"><h2 class="h3">Bot puanıyla ayrılanlar (tarayıcı görünümlü)</h2>
  <p class="muted">Puan kimlik-gün düzeyindedir: <?= (int) App\Core\Ziyaretci\BotPuani::SUPHE_ESIK ?>–<?= (int) App\Core\Ziyaretci\BotPuani::BOT_ESIK - 1 ?> şüpheli (raporlarda insanlardan ayrı), <?= (int) App\Core\Ziyaretci\BotPuani::BOT_ESIK ?>+ bot. Belirtiler: hız, Sec-Fetch başlığı eksikliği, 404 oranı, aynı tarayıcı kimliğinin çok IP'de görünmesi, eski sürüm, Türkiye dışı.</p>
  <?php if (!($veri['puanlilar'] ?? [])): ?><p class="muted">Puanla ayrılan ziyaretçi yok.</p><?php else: ?>
  <div class="table-wrap"><table class="tbl zy-tbl"><thead><tr><th scope="col">Ziyaretçi</th><th scope="col">IP</th><th scope="col">Sınıf</th><th scope="col" class="num">Puan</th><th scope="col" class="num">İstek</th><th scope="col" class="num">404</th><th scope="col">Son</th></tr></thead><tbody>
    <?php foreach ($veri['puanlilar'] as $r): ?><tr><td><a href="<?= e(admin_path('ziyaretciler/ziyaretci/' . $r['ziyaretci'])) ?>"><code><?= e((string) $r['ziyaretci']) ?></code></a></td><td><?= $ipLink((string) $r['ip'], (string) $r['son']) ?><?= $r['ulke'] !== '' ? ' <small class="muted">' . e(C::konum((string) $r['ulke'], '')) . '</small>' : '' ?></td>
      <td><?= $r['sinif'] === 'b' ? 'Bot' : 'Şüpheli' ?></td><td class="num"><?= (int) $r['puan'] ?></td><td class="num"><?= $sayi((int) $r['g']) ?></td><td class="num"><?= $sayi((int) $r['n404']) ?></td><td class="nowrap"><?= e(date('d.m H:i', strtotime((string) $r['son']))) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</section>
<section class="card"><h2 class="h3">Şüpheli davranış (tarayıcı görünümlü, dakikada <?= (int) Rapor::SUPHE_DAKIKA ?>+ sayfa isteği)</h2>
  <?php if (!$veri['supheli']): ?><p class="muted">Şüpheli IP yok.</p><?php else: ?>
  <div class="table-wrap"><table class="tbl zy-tbl"><thead><tr><th scope="col">IP</th><th scope="col" class="num">Dakikada en çok</th><th scope="col" class="num">Toplam</th><th scope="col">Tepe dakika</th></tr></thead><tbody>
    <?php foreach ($veri['supheli'] as $r): ?><tr><td><?= $ipLink((string) $r['ip'], (string) $r['son']) ?></td><td class="num"><?= $sayi((int) $r['tepe']) ?></td><td class="num"><?= $sayi((int) $r['g']) ?></td><td><?= e((string) $r['son']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</section>
<section class="card"><h2 class="h3">Kayıt sınırını aşan IP'ler</h2>
  <p class="muted">Tek IP dakikada <?= (int) App\Core\Ziyaretci\Depo::IP_DAKIKA_SINIR ?>, günde <?= number_format(App\Core\Ziyaretci\Depo::IP_GUNLUK_SINIR, 0, ',', '.') ?> sayfa isteğinden fazlasını ayrıntıya yazdıramaz (tablo tek adresle dolmasın); fazlası yalnız burada sayılır.</p>
  <?php if (!($veri['asanlar'] ?? [])): ?><p class="muted">Sınırı aşan IP yok.</p><?php else: ?>
  <div class="table-wrap"><table class="tbl zy-tbl"><thead><tr><th scope="col">IP</th><th scope="col" class="num">Yazılmayan istek</th><th scope="col" class="num">Dakikada en çok</th><th scope="col">Son</th></tr></thead><tbody>
    <?php foreach ($veri['asanlar'] as $r): ?><tr><td><?= $ipLink((string) $r['ip'], (string) $r['son']) ?></td><td class="num"><?= $sayi((int) $r['adet']) ?></td><td class="num"><?= $sayi((int) $r['tepe']) ?></td><td class="nowrap"><?= e(date('d.m H:i', strtotime((string) $r['son']))) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</section>
<section class="card"><h2 class="h3">En çok istek atan IP'ler</h2><?= $ipTablo($veri['ipler'], 'Kayıt yok.') ?></section>
<section class="card"><h2 class="h3">404 avcıları (5+ bulunamayan adres)</h2><?= $ipTablo($veri['avcilar'], '404 avcısı yok.') ?></section>
<section class="card"><h2 class="h3">Hız sınırına takılanlar (429)</h2><?= $ipTablo($veri['sinir'], 'Hız sınırına takılan yok.') ?></section>
<?php endif; ?>
<?= $this->insert('admin/ziyaretciler/_alt', ['geo' => $geo]) ?>
