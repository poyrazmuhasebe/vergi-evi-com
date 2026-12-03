<?php
declare(strict_types=1);

/**
 * Ön denetleyici (front controller). Tüm dinamik istekler buraya yönlenir.
 */
require __DIR__ . '/app/bootstrap.php';

App\Core\App::instance()->run();
