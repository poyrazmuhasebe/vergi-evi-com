<?php /** @var App\Core\View $this */ $this->layout('tool:earsiv/_app'); $this->start('app'); ?>
<p class="muted">Düzenlediğiniz faturalar için alıcıların gönderdiği iptal ve itiraz talepleri. Kabul ettiğiniz iptal talebi geri alınamaz.</p>
<?= $this->insert('tool:earsiv/_range', ['range' => $range, 'id' => 'talepler']) ?>
<div data-list="talepler" aria-live="polite"></div>
<?php $this->end(); ?>
