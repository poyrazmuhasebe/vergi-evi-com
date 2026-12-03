<?php /** @var App\Core\View $this */ $this->layout('tool:earsiv/_app'); $this->start('app'); ?>
<div class="grid">
  <a class="tcard" href="<?= e(path($base . '/fatura')) ?>"><span class="ico-box"><?= icon('plus') ?></span><span><h3>Fatura oluştur</h3><p>Yeni e-Arşiv fatura taslağı hazırlayın.</p></span></a>
  <a class="tcard" href="<?= e(path($base . '/belgeler')) ?>"><span class="ico-box"><?= icon('invoice') ?></span><span><h3>Belgeler</h3><p>Taslak ve kesilmiş faturalar: görüntüle, SMS ile onayla, sil, iptal talebi.</p></span></a>
  <a class="tcard" href="<?= e(path($base . '/talepler')) ?>"><span class="ico-box"><?= icon('inbox') ?></span><span><h3>Gelen talepler</h3><p>Alıcılardan gelen iptal ve itiraz taleplerini kabul edin ya da reddedin.</p></span></a>
  <a class="tcard" href="<?= e(path($base . '/adima-duzenlenen')) ?>"><span class="ico-box"><?= icon('receipt') ?></span><span><h3>Adıma düzenlenen</h3><p>Başka mükelleflerin size kestiği e-Arşiv faturalar.</p></span></a>
  <a class="tcard" href="<?= e(path($base . '/kullanici-bilgileri')) ?>"><span class="ico-box"><?= icon('user') ?></span><span><h3>Kullanıcı bilgileri</h3><p>Faturada görünen adres ve iletişim bilgileriniz.</p></span></a>
  <a class="tcard" href="<?= e(path($base . '/defterler')) ?>"><span class="ico-box"><?= icon('book') ?></span><span><h3>Defterler</h3><p>Sık kullandığınız alıcılar ve mal/hizmet adları (yalnızca bu tarayıcıda).</p></span></a>
</div>
<div class="alert alert-info mt-5">Oluşturduğunuz faturalar GİB'de <strong>taslak</strong> olarak açılır. Hukuki olarak geçerli olması için "Belgeler" ekranından SMS ile onaylamanız gerekir.</div>
<?php $this->end(); ?>
