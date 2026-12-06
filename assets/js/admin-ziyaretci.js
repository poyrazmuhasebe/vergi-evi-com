/* Yönetim → Ziyaretçiler → Şu an sitede: canlı yenileme. Bağımlılıksız, CSP uyumlu (satır içi betik yok).
 * - İstekler üst üste binmez: bir yanıt gelmeden yenisi başlamaz (setTimeout zinciri), 10 sn zaman aşımı (AbortController).
 * - Sekme gizliyken yoklama durur, görünür olunca hemen yenilenir. Hata üst üste gelirse aralık uzar (en çok 60 sn).
 * - Tüm metinler textContent ile basılır (UA, sayfa yolu, kaynak alan adı ziyaretçiden gelir: XSS'e karşı HTML olarak işlenmez).
 * - Veri adresi kökün data-url niteliğinden (…/ziyaretciler/canli-veri; uzantısız: nginx `.json` isteklerini 403 ile keser).
 */
(() => {
  'use strict';
  const kok = document.querySelector('[data-zy-canli]');
  if (!kok) return;
  const url = kok.dataset.url;
  const ARALIK = 5000;
  let bekle = ARALIK;
  let zamanlayici = null;
  let calisiyor = false;
  const sayi = (n) => Number(n || 0).toLocaleString('tr-TR');
  const el = (ad, ozellik = {}, ...cocuk) => {
    const e = document.createElement(ad);
    Object.entries(ozellik).forEach(([k, v]) => {
      if (k === 'text') e.textContent = v;
      else if (k === 'class') e.className = v;
      else e.setAttribute(k, v);
    });
    cocuk.forEach((c) => c && e.append(c));
    return e;
  };
  // Güvenli olmayan yol (ör. "/\\ornek.com") için sunucu adres vermez: bağlantı değil düz metin (denetim m7)
  const yol = (metin, url) => url ? el('a', { href: url, target: '_blank', rel: 'noopener noreferrer', text: metin }) : el('span', { class: 'zy-yol-metin', text: metin });
  const satir = (g) => {
    const kaynak = g.motor || g.kaynak || 'Doğrudan / iç';
    const sayfa = el('td', {}, yol(g.sayfa, g.sayfaUrl));
    if (g.durum >= 400) sayfa.append(' ', el('span', { class: 'badge badge-err', text: String(g.durum) }));
    if (g.kova === 2) sayfa.append(' ', el('span', { class: 'badge badge-warn', text: 'Şüpheli' }));
    if (g.kova === 3) sayfa.append(' ', el('span', { class: 'badge', text: 'İç (yönetici)' }));
    return el('tr', {},
      el('td', { class: 'nowrap', text: g.son }),
      sayfa,
      el('td', { class: 'num', text: sayi(g.adet) }),
      el('td', {}, document.createTextNode(g.bot || g.cihaz), el('br'), el('small', { class: 'muted', text: [g.tarayici, g.os].filter((x) => x && x !== 'Diğer').join(' · ') })),
      el('td', {}, el('a', { href: g.ipUrl }, el('code', { text: g.ip })), el('br'), el('small', { class: 'muted', text: g.konum })),
      el('td', { text: kaynak }),
      el('td', {}, el('a', { class: 'btn btn-ghost btn-sm', href: g.url, text: 'Yol' })));
  };
  const liste = (tur, dizi, bos) => {
    const tb = kok.querySelector(`[data-zy-liste="${tur}"]`);
    if (!tb) return;
    const yeni = dizi.length ? dizi.map(satir) : [el('tr', { class: 'zy-bos' }, el('td', { colspan: '7', class: 'muted', text: bos }))];
    tb.replaceChildren(...yeni);
  };
  const ciz = (v) => {
    ['insanSayi', 'seciliSayi', 'goruntuleme', 'botSayi', 'supheliSayi', 'icSayi'].forEach((k) => {
      const e = kok.querySelector(`[data-zy="${k}"]`);
      if (e) e.textContent = sayi(v[k]);
    });
    liste('insan', v.insan, 'Son 5 dakikada ziyaretçi yok.');
    liste('bot', v.bot, 'Bot isteği yok.');
    const ol = kok.querySelector('[data-zy-sayfalar]');
    if (ol) ol.replaceChildren(...v.sayfalar.map(([y, n, u]) => el('li', {}, yol(y, u), el('span', { class: 'muted', text: ' · ' + n }))));
    kok.querySelector('[data-zy-sayfa-bos]')?.toggleAttribute('hidden', v.sayfalar.length > 0);
    const d = kok.querySelector('[data-zy="durum"]');
    if (d) d.textContent = 'Son güncelleme: ' + v.simdi;
  };
  const planla = () => {
    clearTimeout(zamanlayici);
    if (!document.hidden) zamanlayici = setTimeout(yenile, bekle);
  };
  const yenile = async () => {
    if (calisiyor || document.hidden) return;
    calisiyor = true;
    const ac = new AbortController();
    const zaman = setTimeout(() => ac.abort(), 10000);
    try {
      const r = await fetch(url, { headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store', signal: ac.signal });
      if (r.status === 401 || r.status === 403 || r.redirected) {
        const d = kok.querySelector('[data-zy="durum"]');
        if (d) d.textContent = 'Oturum kapandı ya da yetki yok; canlı yenileme durdu. Sayfayı yenileyin.';
        return; // planlanmaz
      }
      const v = await r.json();
      if (!v.ok) throw new Error(v.message || 'hata');
      ciz(v);
      bekle = ARALIK;
    } catch (e) {
      bekle = Math.min(60000, bekle * 2);
      const d = kok.querySelector('[data-zy="durum"]');
      if (d) d.textContent = 'Güncellenemedi; ' + Math.round(bekle / 1000) + ' sn sonra yeniden denenecek.';
    } finally {
      clearTimeout(zaman);
      calisiyor = false;
    }
    planla();
  };
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) { bekle = ARALIK; yenile(); } else clearTimeout(zamanlayici);
  });
  planla();
})();
