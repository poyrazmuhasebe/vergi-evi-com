<?php /** @var App\Core\View $this */ $this->layout('tool:earsiv/_app'); $this->start('app'); ?>
<?= $this->insert('tool:earsiv/_range', ['range' => $range, 'id' => 'belgeler']) ?>
<div data-list="belgeler" aria-live="polite"><p class="muted">Tarih aralığını seçip "Sorgula"ya basın.</p></div>
<?php $this->end(); ?>
