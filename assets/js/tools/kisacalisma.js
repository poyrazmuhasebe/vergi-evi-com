/* kisacalisma aracı istemci hesabı — app/tools/kisacalisma/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   App\Tools\Kisacalisma\KisaCalisma::hesapla ve tool.php'deki girdi kurallarıyla birebir aynı. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-kisacalisma]'); if (!root || !window.Calc) return;
  const C = window.Calc, r2 = C.round2;
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa tutarlar onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('kisacalisma') : null;
  const ALAN = ['hak', 'azalmaYetersiz', 'hizmetYok', 'primYetersiz', 'ortalama', 'tavanUygulandi', 'gunluk', 'azalma', 'odenekGun', 'aylikBrut', 'aylikDamga', 'aylikNet', 'toplamBrut', 'toplamNet'];
  const ALAN_HATA = [['Son 12 ayın', 'kazanc'], ['Son 12 aydaki', 'prim'], ['Normal haftalık', 'normal'], ['Kısa çalışmadaki', 'kisa'], ['Kısa çalışma süresi', 'ay'], ['Son 3 yıldaki', 'prim3']];
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), durum = root.querySelector('[data-o-durum]'), tavanIsaret = root.querySelector('[data-o-tavan]');
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const T = (n) => C.tl(n) + '\u00a0TL';
  const fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const P = () => ({
    asgari: C.f('asgari_ucret_brut'), oran: C.f('kisacalisma_oran') || 60, tavanOrani: C.f('kisacalisma_tavan_orani') || 150,
    primGun: C.f('kisacalisma_prim_gun') || 450, hizmetGun: C.f('kisacalisma_hizmet_gun') || 120,
    azamiAy: C.f('kisacalisma_azami_ay') || 3, uzatmaAy: C.f('kisacalisma_uzatma_ay') || 6, damgaBinde: C.f('damga_ucret_binde'),
  });
  const clear = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); durum.hidden = true; tavanIsaret.hidden = true; };
  const marks = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
  class Hata extends Error { constructor(m, el) { super(m); this.el = el; } }
  const NUM = 'Tutar, gün ve saatleri yalnızca rakam ve ondalık için virgülle girin (ör. 480.000,00).';
  const sayi = (el) => { const x = C.num(el.value); if (x !== null && Number.isNaN(x)) throw new Hata(NUM, el); return x; };
  const tam = (el, m) => { const x = sayi(el); if (x !== null && (Math.floor(x) !== x || x < 0 || x > 10000)) throw new Hata(m, el); return x; };
  const hesap = () => {
    const p = P();
    const kazanc = sayi(f.kazanc);
    if (kazanc === null) return false;
    const prim = tam(f.prim, 'Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.') ?? 0;
    const normal = sayi(f.normal) ?? 0, kisa = sayi(f.kisa) ?? 0;
    const ay = tam(f.ay, 'Kısa çalışma süresi 1 ile ' + p.uzatmaAy + ' ay arasında olmalıdır.') ?? 0;
    const prim3 = tam(f.prim3, 'Son 3 yıldaki prim gün sayısı 0 ile 1.080 arasında olmalıdır.');
    if (FR) {
      let R;
      try {
        R = FR.hesapla({ kazanc, primGun: prim, normal, kisa, ay, prim3: prim3 ?? 0, prim3Var: prim3 === null ? 0 : 1, hizmet120: f.hizmet.value === 'hayir' ? 0 : 1,
          asgari: p.asgari, oran: p.oran, tavanOrani: p.tavanOrani, esikPrimGun: p.primGun, azamiAy: p.azamiAy, uzatmaAy: p.uzatmaAy, damgaBinde: p.damgaBinde }, C.params);
      } catch (e) { const a = ALAN_HATA.find(([k]) => e.message.startsWith(k)); throw new Hata(e.message, a ? f[a[1]] : null); }
      if (R && ALAN.every((k) => typeof R[k] === 'number')) {
        return goster(Object.assign({}, R, { hak: R.hak === 1, tavanUygulandi: R.tavanUygulandi === 1, ay }), nedenler(R.azalmaYetersiz === 1, R.azalma, R.hizmetYok === 1, R.primYetersiz === 1, prim3, p), p);
      }
    }
    if (!(kazanc > 0) || kazanc > 1e9) throw new Hata('Son 12 ayın prime esas kazanç toplamını girin (0\'dan büyük olmalı).', f.kazanc);
    if (prim < 1 || prim > 360) throw new Hata('Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.', f.prim);
    if (!(normal > 0) || normal > 45) throw new Hata('Normal haftalık çalışma süresi 0\'dan büyük ve en çok 45 saat olmalıdır.', f.normal);
    if (kisa < 0 || kisa >= normal) throw new Hata('Kısa çalışmadaki haftalık süre 0 ile normal süre arasında olmalıdır (0 = faaliyet durdu).', f.kisa);
    if (ay < 1 || ay > p.uzatmaAy) throw new Hata('Kısa çalışma süresi 1 ile ' + p.uzatmaAy + ' ay arasında olmalıdır.', f.ay);
    if (prim3 !== null && (prim3 < 0 || prim3 > 1080)) throw new Hata('Son 3 yıldaki prim gün sayısı 0 ile 1.080 arasında olmalıdır.', f.prim3);
    const ortalama = kazanc / prim, ham = ortalama * p.oran / 100, tavan = p.asgari * p.tavanOrani / 100 / 30;
    const gunluk = r2(Math.min(ham, tavan)), azalma = (normal - kisa) / normal;
    const az = azalma < 1 / 3 - 1e-9, hy = f.hizmet.value === 'hayir', py = prim3 !== null && prim3 < p.primGun;
    const hak = !az && !hy && !py;
    const aylikBrut = r2(gunluk * 30 * azalma), aylikDamga = r2(aylikBrut * p.damgaBinde / 1000), aylikNet = r2(aylikBrut - aylikDamga);
    return goster({ hak, ortalama: r2(ortalama), tavanUygulandi: ham > tavan, gunluk, azalma, odenekGun: r2(30 * azalma), ay, aylikBrut, aylikDamga, aylikNet,
      toplamBrut: r2(aylikBrut * ay), toplamNet: r2(aylikNet * ay) }, nedenler(az, azalma, hy, py, prim3, p), p);
  };
  const nedenler = (az, azalma, hy, py, prim3, p) => {
    const n = [];
    if (az) n.push('Haftalık çalışma süresi en az üçte bir oranında azalmalıdır (girilen azalma: %' + fmt(r2(azalma * 100)) + ').');
    if (hy) n.push('Kısa çalışma başlangıcından önceki son ' + p.hizmetGun + ' gün hizmet akdine tabi çalışmış olmak gerekir.');
    if (py) n.push('Son 3 yılda en az ' + p.primGun + ' gün işsizlik sigortası primi ödenmiş olmalıdır (girilen: ' + prim3 + ' gün).');
    return n;
  };
  const goster = (R, nedenler, p) => {
    const hak = R.hak;
    out('ortalama', T(R.ortalama)); out('gunluk', T(R.gunluk)); tavanIsaret.hidden = !R.tavanUygulandi;
    out('azalma', '%' + fmt(r2(R.azalma * 100))); out('odenekGun', fmt(R.odenekGun) + ' gün'); out('ay', String(R.ay));
    out('aylikBrut', hak ? T(R.aylikBrut) : '—'); out('aylikDamga', hak ? '−' + T(R.aylikDamga) : '—');
    out('aylikNet', hak ? T(R.aylikNet) : 'Hak yok'); out('aylikNet2', hak ? T(R.aylikNet) : '—');
    out('toplamBrut', hak ? T(R.toplamBrut) : '—'); out('toplamNet', hak ? T(R.toplamNet) : '—');
    durum.replaceChildren();
    if (!hak) {
      const st = document.createElement('strong'); st.textContent = 'Kısa çalışma ödeneği şartları sağlanmıyor.';
      const ul = document.createElement('ul'); ul.className = 'kisacalisma-nedenler';
      nedenler.forEach((n) => { const li = document.createElement('li'); li.textContent = n; ul.append(li); });
      durum.append(st, ul); durum.hidden = false;
    } else if (R.ay > p.azamiAy) {
      durum.textContent = p.azamiAy + ' aydan uzun kısa çalışma için Cumhurbaşkanı kararı gerekir.'; durum.hidden = false;
    } else durum.hidden = true;
    return true;
  };
  const calc = () => {
    err.hidden = true; marks();
    const ssr = f.querySelector('[data-err-ssr]'); if (ssr) ssr.hidden = true;
    try { if (!hesap()) clear(); } catch (e) {
      if (!(e instanceof Hata)) throw e;
      clear(); err.textContent = e.message; err.hidden = false;
      if (e.el) { e.el.setAttribute('aria-invalid', 'true'); e.el.setAttribute('aria-describedby', 'kisacalisma-hata-js'); }
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.kazanc.value) calc();
});
