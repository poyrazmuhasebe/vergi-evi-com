/* vergitecil aracı istemci hesabı — app/tools/vergitecil/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/vergitecil/Plan.php (sorgu + hesapla; motor app/tools/sgktecil/Calculator.php) ile birebir aynı doğrulama ve hesap.
  const root = document.querySelector('[data-vtecil]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), azami = +root.dataset.azami;
  // Oran zaman çizelgesi [[YYYY-AA-GG, yıllık %], …] (Plan::oranlar; oran alanı boşken gün gün yürürlükteki oran).
  let oranlar = []; try { oranlar = JSON.parse(root.dataset.oranlar || '[]'); } catch (e) { oranlar = []; }
  const sinir = C.num(root.dataset.sinir), temOran = C.num(root.dataset.teminat), tb = root.querySelector('[data-o-teminat]');
  const err = root.querySelector('[data-err]'), body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]');
  const d = (iso) => { const [y, m, g] = iso.split('-').map(Number); return new Date(Date.UTC(y, m - 1, g)); };
  const fd = (dt) => String(dt.getUTCDate()).padStart(2, '0') + '.' + String(dt.getUTCMonth() + 1).padStart(2, '0') + '.' + dt.getUTCFullYear();
  const monthDate = (first, n, day) => { const y = first.getUTCFullYear(), m = first.getUTCMonth() + n; const last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return new Date(Date.UTC(y, m, Math.min(day, last))); };
  const r2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
  // Plan::tarih ile aynı: YYYY-AA-GG biçiminde geçerli takvim günü.
  const okD = (s) => /^\d{4}-\d{2}-\d{2}$/.test(s) && d(s).toISOString().slice(0, 10) === s;
  // Plan::oranGun ile aynı: ilk ile son (dahil) arasındaki her gün için o gün yürürlükteki oran × gün toplamı.
  const oranGun = (ilkG, son) => {
    let t = 0;
    for (let k = 0; k < oranlar.length; k++) {
      const from = k === 0 ? ilkG : new Date(Math.max(ilkG, d(oranlar[k][0])));
      const to = k + 1 < oranlar.length ? new Date(Math.min(son, d(oranlar[k + 1][0]) - 86400000)) : son;
      if (from <= to) t += oranlar[k][1] * (Math.round((to - from) / 86400000) + 1);
    }
    return t;
  };
  // Plan::oranAt ile aynı: tarihte yürürlükteki oran (ilk satır her zaman geçerli).
  const oranAt = (t) => { let r = oranlar[0][1]; for (const row of oranlar) { if (k10(row[0]) <= k10(t.toISOString().slice(0, 10))) r = row[1]; } return r; };
  const k10 = (s) => s.padStart(10, '0');
  // Yayındaki formül (Yönetim → Hesaplama formülleri; çizelgede gün bölüşümü ve A/11-a karar seçeneği formülde) varsa ödeme planı ve toplamlar
  // onunla — Plan::hesapla ile aynı girdi, Sgktecil\Calculator::formulSonucu ile aynı eşleme; yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('vergitecil') : null;
  const azamiMesaji = (e) => (e.alan === 'taksit' ? e.message.replace(/\b1 ile \d+\b/, '1 ile ' + azami) : e.message);
  const formul = (g) => {
    const R = FR.hesapla(g);
    const S = ['anaBorc', 'anaTaksit', 'toplamFaiz', 'toplamOdeme', 'ortalama', 'teminatAsan', 'teminat'];
    if (!R || !R.taksitler || !Array.isArray(R.taksitler.satirlar) || !S.every((k) => typeof R[k] === 'number')) return null;
    const rows = R.taksitler.satirlar.map((x) => [x.no, typeof x.tarih === 'string' ? fd(d(x.tarih)) : null, x.gun, x.anapara, x.faiz, x.toplam]);
    if (!rows.every((r) => r[1] !== null && [0, 2, 3, 4, 5].every((j) => typeof r[j] === 'number'))) return null;
    return { rows, o: { anaBorc: R.anaBorc, anaTaksit: R.anaTaksit, toplamFaiz: R.toplamFaiz, toplamOdeme: R.toplamOdeme, ortalama: R.ortalama }, asan: R.teminatAsan, teminat: R.teminat };
  };
  let last = null;
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #vergitecil-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('vergitecil-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['vergitecil-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    const ts = f.taksit.value.trim(), borc = C.num(f.borc.value), n = /^\d{1,4}$/.test(ts) ? parseInt(ts, 10) : 0, oran = C.num(f.oran.value);
    // Hata gösterildiğinde eski sonuç ekranda kalmaz.
    const reset = () => {
      last = null;
      root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; });
      body.replaceChildren(); foot.replaceChildren(); tb.hidden = true; tb.textContent = '';
      document.querySelector('[data-plan-wrap]').hidden = true;
    };
    const fail = (m) => { reset(); err.textContent = m; err.hidden = false; };
    const failAt = (m, x) => { fail(m); inv(x); }; // hatalı alanı da işaretler
    err.hidden = true; root.querySelectorAll('[data-ssr-err]').forEach((el) => { el.hidden = true; }); valid();
    if (borc === null) return reset();
    if ([borc, oran].some(Number.isNaN)) return failAt('Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 125.000,50).', [Number.isNaN(borc) && f.borc, Number.isNaN(oran) && f.oran].filter(Boolean));
    if (!(borc > 0 && borc <= 1e12)) return failAt('Borç tutarını girin (0\'dan büyük olmalı).', f.borc);
    if (!(n >= 1 && n <= azami)) return failAt('Taksit sayısı 1 ile ' + azami + ' arasında olmalıdır.', f.taksit);
    if (oran !== null && !(oran >= 0 && oran <= 200)) return failAt('Tecil faizi oranı 0 ile 200 arasında olmalıdır.', f.oran);
    if (!okD(f.basvuru.value) || !okD(f.ilk.value)) return failAt('Tarihleri seçin.', [!okD(f.basvuru.value) && f.basvuru, !okD(f.ilk.value) && f.ilk].filter(Boolean));
    const bas = d(f.basvuru.value), ilk = d(f.ilk.value);
    const vs = f.vade.value.trim();
    if (vs !== '' && !okD(vs)) return failAt('Borcun vade tarihini geçerli bir tarih olarak girin ya da boş bırakın.', f.vade);
    if (ilk < bas) return failAt('İlk taksit tarihi başvuru tarihinden önce olamaz.', [f.basvuru, f.ilk]);
    // Plan::baslangic ile aynı: başvuru vadeden önce/vade gününde ise faiz vade + 1 gününden başlar.
    const vade = vs === '' ? null : d(vs), start = vade && bas <= vade ? new Date(vade.getTime() + 86400000) : bas;
    if (ilk < start) return failAt('Başvuru vadeden önce ya da vade gününde yapıldığında ilk taksit tarihi vade tarihinden sonra olmalıdır.', [f.ilk, f.vade]);
    if (oran === null && !oranlar.length) return failAt('Tecil faizi oran tablosu okunamadı; oranı elle girin.', f.oran);
    const dahilEl = f.querySelector('input[type="checkbox"][name="dahil"]');
    const kurus = Math.round(borc * 100), esit = Math.floor(kurus / n), day = ilk.getUTCDate(), dahil = dahilEl.checked ? 1 : 0;
    let F = null;
    if (FR && [sinir, temOran].every((v) => typeof v === 'number' && Number.isFinite(v))) {
      try {
        F = formul({ borc, taksit: n, oran_turu: oran === null ? 'cizelge' : 'sabit', oran: oran === null ? 0 : oran, basvuru: f.basvuru.value, ilk: f.ilk.value, vade: vs,
          dahil, karar: f.querySelector('input[type="checkbox"][name="karar"]').checked ? 1 : 0, azami_taksit: azami, teminatsiz_sinir: sinir, teminat_orani: temOran,
          oranlar: oran === null ? oranlar.map((r) => ({ baslangic: String(r[0]), oran: +r[1] })) : [] });
      } catch (e) {
        if (!(e instanceof window.Formul.DogrulamaHatasi)) throw e;
        return failAt(azamiMesaji(e), String(e.alan || '').split(',').map((a) => f.elements[a.trim()]).filter((x) => x && !(x instanceof RadioNodeList)));
      }
    }
    const rows = F ? F.rows : []; let tf = 0;
    for (let i = 0; !F && i < n; i++) {
      const t = monthDate(ilk, i, day), gun = Math.round((t - start) / 86400000) + dahil;
      // Sabit oran: SGK motoru sırası (ana × oran × gün); oran boşsa Plan::hesapla ile aynı: ana × Σ(oran × gün).
      const ana = (i === n - 1 ? kurus - esit * (n - 1) : esit) / 100;
      // Tecil kararı değişiklikten önce (A/11-a ikinci tire): taksit vadesindeki oran × gün (Plan::hesapla $kararOnce).
      const karar = f.querySelector('input[type="checkbox"][name="karar"]').checked;
      const og = karar ? oranAt(t) * gun : oranGun(new Date(start.getTime() + (dahil ? 0 : 86400000)), t);
      const faiz = oran === null ? r2(ana * og / 36000) : r2(ana * oran * gun / 36000);
      tf += faiz; rows.push([i + 1, fd(t), gun, ana, faiz, r2(ana + faiz)]);
    }
    tf = F ? F.o.toplamFaiz : r2(tf);
    const toplam = F ? F.o.toplamOdeme : r2(kurus / 100 + tf);
    const o = F ? F.o : { anaBorc: kurus / 100, anaTaksit: esit / 100, toplamFaiz: tf, toplamOdeme: toplam, ortalama: r2(toplam / n) };
    const asan = F ? F.asan : Math.max(0, borc - sinir), teminat = F ? F.teminat : r2(asan * temOran / 100);
    tb.hidden = false;
    tb.textContent = teminat > 0 ? 'Borç teminatsız tecil sınırını ' + C.tl(r2(asan)) + '\u00a0TL aşıyor. Tahmini teminat: ' + C.tl(teminat) + '\u00a0TL.' : 'Borç teminatsız tecil sınırını aşmıyor; bu hesaba göre teminat gerekmez.';
    Object.entries(o).forEach(([k, v]) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = C.tl(v) + '\u00a0TL'; });
    body.replaceChildren(...rows.map((r) => { const tr = document.createElement('tr'); tr.append(C.td(r[0]), C.td(r[1]), C.td(r[2], 'r'), C.td(C.tl(r[3]), 'r'), C.td(C.tl(r[4]), 'r'), C.td(C.tl(r[5]), 'r')); return tr; }));
    const ft = document.createElement('tr'); ft.className = 'total'; const c = C.td('Toplam'); c.colSpan = 3;
    ft.append(c, C.td(C.tl(o.anaBorc), 'r'), C.td(C.tl(tf), 'r'), C.td(C.tl(toplam), 'r')); foot.replaceChildren(ft);
    document.querySelector('[data-plan-wrap]').hidden = false;
    last = rows;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv('vergi-tecil-odeme-plani.csv', [['Taksit', 'Ödeme tarihi', 'Gün', 'Ana taksit', 'Tecil faizi', 'Ödenecek'], ...last.map((r) => [r[0], r[1], r[2], C.tl(r[3]), C.tl(r[4]), C.tl(r[5])])]);
  });
  if (f.borc.value) calc();
});
