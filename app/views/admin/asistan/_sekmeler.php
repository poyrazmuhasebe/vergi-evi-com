<?php /** @var App\Core\View $this */
$sekmeler = ['' => 'Özet', 'dugumler' => 'Düğümler', 'niyetler' => 'Niyetler', 'bulunamayan' => 'Anlaşılamayan sorular']; ?>
<nav class="row-gap" aria-label="Yardım penceresi bölümleri">
  <?php foreach ($sekmeler as $k => $l): ?>
    <a class="btn btn-sm <?= $sekme === $k ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(admin_path('asistan' . ($k !== '' ? '/' . $k : ''))) ?>"<?= $sekme === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?></a>
  <?php endforeach; ?>
</nav>
