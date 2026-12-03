/* Yönetim → Profilim: kurtarma kodlarını kopyala / indir / yazdır. Bağımlılıksız; kodlar sunucuya geri gönderilmez. */
(() => {
  'use strict';
  const list = document.querySelector('[data-kurtarma-kodlari]');
  if (!list) return;
  const text = () => Array.from(list.querySelectorAll('code')).map((c) => c.textContent.trim()).join('\n') + '\n';
  const say = (btn, msg) => { const o = btn.textContent; btn.textContent = msg; setTimeout(() => { btn.textContent = o; }, 2000); };
  document.querySelector('[data-kodlari-kopyala]')?.addEventListener('click', async (ev) => {
    try { await navigator.clipboard.writeText(text()); say(ev.currentTarget, 'Kopyalandı'); } catch { say(ev.currentTarget, 'Kopyalanamadı'); }
  });
  document.querySelector('[data-kodlari-indir]')?.addEventListener('click', (ev) => {
    const url = URL.createObjectURL(new Blob([text()], { type: 'text/plain;charset=utf-8' }));
    const a = document.createElement('a');
    a.href = url;
    a.download = ev.currentTarget.dataset.dosya || 'kurtarma-kodlari.txt';
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  });
  document.querySelector('[data-kodlari-yazdir]')?.addEventListener('click', () => window.print());
})();
