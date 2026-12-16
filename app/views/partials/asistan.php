<?php
/*
 * Sağ alttaki "Site Adı Yardım" düğmesi (yalnız layouts/main; gömme, yönetim ve kurulum düzenlerinde yok).
 * asistan_aktif 1 değilse eski WhatsApp düğmesi basılır.
 * JS'siz düğme doğrudan WhatsApp'a gider; JS varsa site.js ilk tıklamada asistan.js/asistan.css'i yükler ve pencereyi açar.
 * WhatsApp kapalıysa (ayar ya da geçersiz numara) JS'siz gidecek yer olmadığından düğme gizli basılır, yalnız site.js görünür yapar.
 * JS'siz bağlantının etiketi WhatsApp'a gittiğini söyler; site.js pencereyi bağlayınca etiketi düzeltir ve aria-haspopup ekler.
 * Uç adresleri ve dosya yolları data-* ile verilir (CSP: satır içi betik yok).
 */
/** @var App\Core\View $this */
if (App\Core\Settings::get('asistan_aktif', '0') !== '1') {
    echo $this->insert('partials/whatsapp');
    return;
}
$asWa = App\Core\WhatsApp::url();
$asBaslik = trim(App\Core\Settings::get('asistan_baslik', 'Site Adı Yardım')) ?: 'Site Adı Yardım';
$asVeri = ' data-asistan data-veri="' . e(path('/asistan/veri')) . '" data-sor="' . e(path('/asistan/sor')) . '" data-olay="' . e(path('/asistan/olay'))
    . '" data-js="' . e(asset('js/asistan.js')) . '" data-css="' . e(asset('css/asistan.css')) . '" data-baslik="' . e($asBaslik) . '"';
// Simge: özgün konuşma balonu (iki satır metin izi); görünür yazı masaüstünde "Yardım", telefonda yalnız simge
$asIco = '<svg class="as-ico" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" d="M5.5 4h13A2.5 2.5 0 0 1 21 6.5v8a2.5 2.5 0 0 1-2.5 2.5H11l-4.6 3.6c-.4.3-.9 0-.9-.4V17A2.5 2.5 0 0 1 3 14.5v-8A2.5 2.5 0 0 1 5.5 4Z"/><path fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" d="M7.5 9h9M7.5 12.5h5.5"/></svg>';
?>
<?php if ($asWa !== null): ?>
<a class="as-dugme" href="<?= e($asWa) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($asBaslik) ?> (WhatsApp yeni sekmede açılır)"<?= $asVeri ?>><?= $asIco ?><span class="as-dugme-yazi" aria-hidden="true">Yardım</span></a>
<?php else: ?>
<button class="as-dugme" type="button" aria-label="<?= e($asBaslik) ?>" hidden<?= $asVeri ?>><?= $asIco ?><span class="as-dugme-yazi" aria-hidden="true">Yardım</span></button>
<?php endif; ?>
