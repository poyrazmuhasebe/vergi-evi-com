<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Hesaplama formülleri', 'active' => 'formuller']); ?>
<div class="page-head"><h1>Hesaplama formülleri</h1></div>
<p class="muted">Araçların hesabı burada <strong>güvenli formül dilinde</strong> düzenlenebilir: oranlar, tutarlar, dilim tabloları ve formüller.
Formül sunucuda kod çalıştıramaz; yalnız dört işlem, karşılaştırma ve listelenen işlevler kullanılabilir. Her kayıt yeni bir
<strong>taslak sürümdür</strong>; aracın test vakaları geçmeden yayına alınamaz, eski sürüme tek tıkla dönülebilir.
Formülü yayında olmayan araç, koddaki hesabıyla çalışmaya devam eder. Yıllık oran/tutar değişiklikleri için çoğu zaman
<a href="<?= e(admin_path('parametreler')) ?>">Parametre dönemleri</a> yeterlidir; formülü yalnız hesap yöntemi değişince düzenleyin.</p>
<?php if ($hata): ?><div class="alert alert-error" role="alert"><?= e($hata) ?></div><?php endif; ?>
<section class="card">
  <div class="table-wrap formul-kap"><table class="tbl formul-liste">
    <thead><tr><th scope="col">Araç</th><th scope="col">Modül</th><th scope="col">Durum</th><th scope="col"><span class="sr-only">İşlem</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['ad']) ?><?php if (!$r['aktif']): ?> <span class="badge">pasif</span><?php endif; ?></td>
        <td><code><?= e($r['modul']) ?></code></td>
        <td>
          <?php if ($r['yayinda'] !== null): ?><span class="badge badge-ok">Formül yayında · sürüm <?= (int) $r['yayinda'] ?></span>
          <?php elseif ($r['son'] !== null): ?><span class="badge badge-warn">Taslak · sürüm <?= (int) $r['son'] ?> (kod hesaplıyor)</span>
          <?php elseif ($r['kodda']): ?><span class="badge badge-info">Hazır tanım var (içe aktarılmadı)</span>
          <?php else: ?><span class="muted">Koddaki hesap (formül sistemine geçmedi)</span><?php endif; ?>
        </td>
        <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('formuller/' . $r['modul'])) ?>"><?= icon('edit') ?> <?= $r['son'] !== null || $r['kodda'] ? 'Düzenle' : 'Formül oluştur' ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
