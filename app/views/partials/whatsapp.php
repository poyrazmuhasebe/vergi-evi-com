<?php
/*
 * Sabit WhatsApp iletişim düğmesi (yalnız layouts/main; gömme, yönetim ve kurulum düzenlerinde yok). JS gerektirmez.
 * Ayarlar: App\Core\WhatsApp (Site Ayarları → İletişim). Simge satır içi SVG (betik yok, CSP uyumlu).
 */
$waUrl = App\Core\WhatsApp::url();
if ($waUrl === null) {
    return;
}
$waText = App\Core\WhatsApp::text();
?>
<a class="wa-float" href="<?= e($waUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e(App\Core\WhatsApp::label()) ?>"><svg class="wa-ico" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12.04 2C6.55 2 2.08 6.46 2.08 11.95c0 1.76.46 3.47 1.33 4.98L2 22l5.2-1.36a9.9 9.9 0 0 0 4.84 1.23h.01c5.49 0 9.95-4.46 9.95-9.95A9.9 9.9 0 0 0 12.04 2Zm0 18.2h-.01a8.25 8.25 0 0 1-4.2-1.15l-.3-.18-3.09.81.83-3.01-.2-.31a8.23 8.23 0 0 1-1.26-4.4c0-4.56 3.71-8.27 8.28-8.27a8.27 8.27 0 0 1 8.26 8.28c0 4.56-3.71 8.23-8.31 8.23Zm4.54-6.19c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.38-1.72-.15-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.15.17-.25.25-.42.08-.17.04-.31-.02-.43-.06-.13-.56-1.34-.76-1.84-.2-.49-.41-.42-.56-.43h-.48a.92.92 0 0 0-.66.31c-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56.12.17 1.75 2.67 4.24 3.74.59.26 1.05.41 1.41.52.6.19 1.14.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.14-1.18-.06-.11-.22-.17-.47-.29Z"/></svg><span class="wa-txt"><?= e($waText) ?></span></a>
