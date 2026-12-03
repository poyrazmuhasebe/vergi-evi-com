<?php /** @var App\Core\View $this */ $this->layout('tool:earsiv/_app'); $this->start('app'); ?>
<p class="muted">Başka mükelleflerin adınıza düzenlediği e-Arşiv faturalar.</p>
<?= $this->insert('tool:earsiv/_range', ['range' => $range, 'id' => 'adima']) ?>
<div data-list="adima" aria-live="polite"></div>
<?php $this->end(); ?>
