<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\ZiyaretcilerController as C;
use App\Core\Ziyaretci\Cozumleyici;
use App\Core\Ziyaretci\Rapor;

$this->layout('layouts/admin', ['title' => 'Ziyaretçi ayrıntısı', 'active' => 'ziyaretciler']);
$sure = static function (?int $s): string {
    if ($s === null) {
        return '—';
    }
    return $s < 60 ? $s . ' sn' : intdiv($s, 60) . ' dk ' . ($s % 60) . ' sn';
};
$ilk = $rows[0] ?? null;
// 7 günden eski kayıtta IP maskeli gösterilir (C::ipGoster; veritabanı maskelemesi bakımda)
$ipler = array_values(array_unique(array_map(static fn ($r) => C::ipGoster((string) $r['ip'], (string) $r['zaman']), $rows)));
$toplamSure = $rows ? strtotime((string) end($rows)['zaman']) - strtotime((string) $rows[0]['zaman']) : 0;
?>
<?= $this->insert('admin/ziyaretciler/_ust', ['baslik' => 'Ziyaretçi ayrıntısı', 'sekme' => '', 'acik' => $acik]) ?>
<p><a href="<?= e(admin_path('ziyaretciler/canli')) ?>">← Şu an sitede</a></p>
<?php if (!$ilk): ?>
  <div class="alert alert-info" role="status">Bu ziyaretçiye ait kayıt yok (kayıtlar <?= (int) App\Core\Ziyaretci\Depo::SAKLAMA_GUN ?> gün sonra silinir).</div>
<?php else: ?>
<section class="card">
  <dl class="zy-dl">
    <dt>Ziyaretçi özeti</dt><dd><code><?= e($z) ?></code> <small class="muted">(çerezsiz günlük özet; ertesi gün aynı kişi yeni özet alır)</small></dd>
    <dt>Gün</dt><dd><?= e(date('d.m.Y', strtotime((string) $ilk['zaman']))) ?>, <?= e(date('H:i:s', strtotime((string) $ilk['zaman']))) ?> – <?= e(date('H:i:s', strtotime((string) end($rows)['zaman']))) ?> (<?= e($sure($toplamSure)) ?>, <?= count($rows) ?> istek)</dd>
    <dt>Cihaz</dt><dd><?= e($ilk['bot'] !== '' ? 'Bot: ' . $ilk['bot'] : (Cozumleyici::CIHAZLAR[$ilk['cihaz']] ?? $ilk['cihaz'])) ?> · <?= e(trim($ilk['tarayici'] . ' · ' . $ilk['os'], ' ·')) ?></dd>
    <dt>IP</dt><dd><?php foreach ($ipler as $i => $ip): ?><?= $i ? ', ' : '' ?><a href="<?= e(admin_path('ziyaretciler/ip') . '?ip=' . rawurlencode($ip)) ?>"><code><?= e($ip) ?></code></a><?php endforeach; ?></dd>
    <dt>Konum</dt><dd><?= e(C::konum((string) $ilk['ulke'], (string) $ilk['sehir'])) ?><?= $ilk['bolge'] !== '' && $ilk['bolge'] !== $ilk['sehir'] ? ' <small class="muted">(' . e((string) $ilk['bolge']) . ')</small>' : '' ?></dd>
    <dt>Giriş kaynağı</dt><dd><?= e($ilk['motor'] !== '' ? $ilk['motor'] . ' (' . $ilk['kaynak'] . ')' : ($ilk['kaynak'] !== '' ? $ilk['kaynak'] : 'Doğrudan / bilinmiyor')) ?></dd>
    <dt>Sınıf</dt><dd><?= e((int) ($ilk['ic'] ?? 0) === 1 ? 'İç trafik (yönetici)' : (($ilk['sinif'] ?? 'i') === 'b' ? 'Bot' : (($ilk['sinif'] ?? 'i') === 's' ? 'Şüpheli' : 'İnsan'))) ?> <small class="muted">(bot puanı <?= (int) ($ilk['bot_puan'] ?? 0) ?>/100; kimlik-gün düzeyinde)</small></dd>
    <dt>Kanal</dt><dd><?= e(Cozumleyici::KANALLAR[(string) ($ilk['kanal'] ?? '')] ?? 'Bilinmiyor') ?></dd>
    <dt>Tarayıcı kimliği</dt><dd><code class="zy-ua"><?= e((string) $ilk['ua']) ?></code></dd>
  </dl>
</section>
<section class="card">
  <h2 class="h3">Oturum yolu</h2>
  <div class="table-wrap"><table class="tbl zy-tbl">
    <thead><tr><th scope="col">#</th><th scope="col">Saat</th><th scope="col">Sayfa</th><th scope="col">Durum</th><th scope="col" class="num">Sayfada</th><th scope="col">Kaynak</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
      <?php if ($i > 0 && $r['yeniOturum']): ?><tr class="zy-ayrac"><td colspan="6" class="muted">Yeni ziyaret (30 dakikadan uzun ara ya da başka siteden yeniden geliş)</td></tr><?php endif; ?>
      <tr><td class="num"><?= $i + 1 ?></td><td class="nowrap"><?= e(date('H:i:s', strtotime((string) $r['zaman']))) ?></td>
        <td><?= Rapor::yolHtml((string) $r['yol']) ?><?= $r['yontem'] === 'P' ? ' <small class="muted">(form gönderimi)</small>' : '' ?></td>
        <td><?= (int) $r['durum'] >= 400 ? '<span class="badge badge-err">' . (int) $r['durum'] . '</span>' : (int) $r['durum'] ?></td>
        <td class="num"><?= e($sure($r['sure'])) ?></td><td><?= e((string) ($r['motor'] !== '' ? $r['motor'] : ($r['kaynak'] !== '' ? $r['kaynak'] : (($r['ic_onceki'] ?? '') !== '' ? '← ' . $r['ic_onceki'] : '')))) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="muted">Sayfada kalma süresi bir sonraki isteğe kadar geçen süredir; son sayfanın süresi bilinemez.</p>
</section>
<?php endif; ?>
<?= $this->insert('admin/ziyaretciler/_alt', ['geo' => $geo]) ?>
