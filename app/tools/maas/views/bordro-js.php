<?php
/**
 * Bordro motorunun istemci karşılığını yükler: assets/js/tools/maas-bordro.js (window.Bordro; app/tools/maas/Bordro.php ile birebir aynı formül ve yuvarlama).
 * Kullanım (maas, nettenbrute, asgariucret, fazlamesai görünümleri, scripts bölümünde calc-kit.js'den sonra):
 *   <?= $this->insert('tool:maas/bordro-js') ?>
 * window.Calc (calc-kit.js, defer) yalnızca fonksiyonlar çağrıldığında kullanılır; araç betikleri DOMContentLoaded'da çalışır.
 * @var App\Core\View $this
 */
?>
<script src="<?= e(asset('js/tools/maas-bordro.js')) ?>" defer></script>
