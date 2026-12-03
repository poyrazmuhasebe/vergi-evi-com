<?php /** @var App\Core\View $this */ $this->layout('layouts/main', ['seo' => $seo]); ?>
<div class="container">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <div class="hata-bildir">
    <h1>Hata bildir</h1>
    <?php if ($tamam !== null): ?>
      <div class="alert alert-text alert-success" role="status"><?= e($tamam) ?></div>
      <p><?php if ($sayfa !== ''): ?><a href="<?= e(path($sayfa)) ?>">Sayfaya dön</a> · <?php endif; ?><a href="<?= e(path('/araclar')) ?>">Tüm araçlar</a></p>
    <?php else: ?>
      <p class="lead">Bir hesaplama sonucunda, oran ya da tutarda veya sayfa metninde hata fark ettiyseniz bize bildirin. Bildirimler incelenir; gerekirse sayfa düzeltilir ve güncelleme tarihi değişir.</p>
      <?php if ($hata !== null): ?><div class="alert alert-text alert-error" role="alert"><?= e($hata) ?></div><?php endif; ?>
      <form method="post" action="<?= e(path('/hata-bildir')) ?>" class="card hata-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="sayfa" value="<?= e($sayfa) ?>">
        <?php if ($sayfa !== ''): ?><p class="muted">İlgili sayfa: <a href="<?= e(path($sayfa)) ?>"><?= e($sayfa) ?></a></p><?php endif; ?>
        <div class="fld">
          <label for="hb-aciklama">Hata nedir? <span class="muted">(zorunlu)</span></label>
          <textarea id="hb-aciklama" name="aciklama" rows="7" maxlength="3000" required aria-describedby="hb-ipucu"><?= e($old['aciklama'] ?? '') ?></textarea>
          <small id="hb-ipucu">Girdiğiniz değerleri, aracın verdiği sonucu ve beklediğiniz sonucu yazmanız incelemeyi hızlandırır. Lütfen T.C. kimlik numarası, vergi numarası, GİB şifresi gibi kişisel bilgiler yazmayın.</small>
        </div>
        <div class="fld">
          <label for="hb-eposta">E-posta <span class="muted">(isteğe bağlı)</span></label>
          <input type="email" id="hb-eposta" name="eposta" maxlength="190" autocomplete="email" value="<?= e($old['eposta'] ?? '') ?>" aria-describedby="hb-eposta-ipucu">
          <small id="hb-eposta-ipucu">Yalnızca düzeltme hakkında size dönüş yapmak için kullanılır ve en geç 1 yıl sonra silinir (<a href="<?= e(path('/kvkk-aydinlatma-metni')) ?>">KVKK Aydınlatma Metni</a>).</small>
        </div>
        <div class="hb-tuzak" aria-hidden="true"><label for="hb-web">Web adresi</label><input type="text" id="hb-web" name="web_adresi" tabindex="-1" autocomplete="off"></div>
        <button class="btn btn-primary" type="submit">Bildirimi gönder</button>
      </form>
    <?php endif; ?>
  </div>
</div>
