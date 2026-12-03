<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
?>
<div class="tool-layout arac-earsiv" id="giris">
  <div class="tool-form">
    <h2 class="mt-0">GİB e-Arşiv Portal girişi</h2>
    <?php if (!empty($msg)): ?><div class="alert alert-<?= e($msg['type']) ?> alert-text" role="alert"><?= e($msg['text']) ?><?php if (!empty($msg['ref'])): ?>
<br><small class="muted" data-earsiv-ref>Kod: <code><?= e($msg['ref']) ?></code> · <?= e($msg['saat'] ?? '') ?><?= !empty($msg['iz']) ? ' · #' . e($msg['iz']) : '' ?> — Destek isterken bu kodu iletin.</small><?php endif; ?></div><?php endif; ?>
    <?php if (!empty($notice)): ?><div class="alert alert-info"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($mockForced): ?><div class="alert alert-warning">Site şu an <strong>deneme modunda</strong>: GİB'e istek gönderilmez, örnek verilerle çalışılır.</div><?php elseif ($testPortal): ?><div class="alert alert-warning">GİB <strong>test portalı</strong> kullanılıyor (earsivportaltest.efatura.gov.tr).</div><?php endif; ?>
    <form method="post" action="<?= e(path($base . '/giris')) ?>" autocomplete="on" data-earsiv-login>
      <?= csrf_field() ?>
      <label class="fld"><span>Kullanıcı kodu</span>
        <input type="text" name="kullanici_kodu" inputmode="numeric" autocomplete="username" maxlength="64" <?= $mockForced ? '' : 'required' ?> data-remember-code>
      </label>
      <label class="fld"><span>Şifre</span>
        <input type="password" name="sifre" autocomplete="current-password" maxlength="128" <?= $mockForced ? '' : 'required' ?>>
      </label>
      <label class="check"><input type="checkbox" data-remember-toggle> Kullanıcı kodumu bu tarayıcıda hatırla</label>
      <?php if (!$mockForced): ?>
      <label class="check"><input type="checkbox" name="mod" value="deneme" data-mock-toggle> Deneme hesabıyla dene (GİB'e bağlanmaz)</label>
      <?php endif; ?>
      <button class="btn btn-primary btn-block mt-3" type="submit"><?= icon('lock') ?> Giriş yap</button>
    </form>
    <p class="result-note"><?= icon('shield') ?> GİB şifreniz sunucumuzda kaydedilmez. Yalnızca giriş isteğini GİB'e iletmek için kullanılır; oturum anahtarı şifrelenmiş olarak tutulur ve çıkışta ya da <?= (int) setting('earsiv_idle_minutes', '20') ?> dakika işlem yapılmadığında silinir.</p>
  </div>
  <div class="tool-result">
    <?= App\Core\Theme::img('earsiv-hero', ['loading' => 'eager']) ?>
    <ul class="check-list">
      <li><?= icon('check') ?> VKN/TCKN ile alıcı bilgileri GİB'den otomatik gelir</li>
      <li><?= icon('check') ?> KDV, iskonto ve tevkifat anında hesaplanır</li>
      <li><?= icon('check') ?> Taslakları SMS ile onaylayın, PDF olarak kaydedin</li>
      <li><?= icon('check') ?> İptal taleplerini oluşturun ve gelen talepleri yanıtlayın</li>
    </ul>
  </div>
</div>
<figure class="steps-figure"><?= App\Core\Theme::img('earsiv-steps') ?></figure>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/earsiv.js')) ?>" defer></script>
<?php $this->end(); ?>
