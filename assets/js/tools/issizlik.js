/* issizlik aracı istemci hesabı — app/tools/issizlik/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/issizlik/Calculator.php ve tool.php ile birebir aynı doğrulama ve hesap.
  const C = window.Calc; const root = document.querySelector('[data-issizlik]'); if (!root || !C) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), ssr = root.querySelector('[data-err-ssr]');
  const durum = root.querySelector('[data-o-durum]'), plan = root.querySelector('[data-o-plan]'), satirlar = root.querySelector('[data-o-satirlar]');
  const tavanNot = root.querySelector('[data-o-tavan]');
  let NEDEN = {}; try { NEDEN = JSON.parse(document.getElementById('issizlik-nedenler').textContent || '{}'); } catch (_) { NEDEN = {}; }
  let ASG = {}; try { ASG = JSON.parse(document.getElementById('issizlik-asgari').textContent || '{}'); } catch (_) { ASG = {}; }
  const P = () => {
    const pr = C.params, g = (k, d) => (pr[k] === undefined || pr[k] === null || pr[k] === '' ? d : String(pr[k]));
    let raw; try { raw = JSON.parse(g('issizlikodenek_sure_tablosu', '[[600,180],[900,240],[1080,300]]')); } catch (_) { raw = []; }
    let tablo = (Array.isArray(raw) ? raw : []).filter((r) => Array.isArray(r) && r.length >= 2 && r[0] !== null && r[1] !== null && r[0] !== '' && r[1] !== '' && !isNaN(r[0]) && !isNaN(r[1]))
      .map((r) => [Math.trunc(+r[0]), Math.trunc(+r[1])]).sort((a, b) => a[0] - b[0]);
    if (!tablo.length) tablo = [[600, 180], [900, 240], [1080, 300]];
    return {
      oran: parseFloat(g('issizlikodenek_oran', '40').replace(',', '.')), tavanOrani: parseFloat(g('issizlikodenek_tavan_orani', '80').replace(',', '.')),
      tablo, kesintisizGun: parseInt(g('issizlikodenek_kesintisiz_gun', '120'), 10), basvuruGun: parseInt(g('issizlikodenek_basvuru_gun', '30'), 10), damgaBinde: C.f('damga_ucret_binde'),
    };
  };
  const keys = Object.keys(ASG).sort();
  const asgAt = (ym) => (ASG[ym] !== undefined ? +ASG[ym] : keys.length ? +ASG[ym < keys[0] ? keys[0] : keys[keys.length - 1]] : 0);
  const ymOf = (d) => d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0');
  const sureMetni = (g) => { const a = Math.floor(g / 30), k = g % 30; return g + ' gün' + (g > 0 ? ' (' + (a > 0 ? a + ' ay' : '') + (a > 0 && k > 0 ? ' ' : '') + (k > 0 ? k + ' gün' : '') + ')' : ''); };
  const nf0 = (n) => C.tl(n, 0);
  const FR = window.Formul ? window.Formul.arac('issizlik') : null;
  const iso = (d) => d.getUTCFullYear() + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + String(d.getUTCDate()).padStart(2, '0');
  const T = (n) => C.tl(n) + '\u00a0TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('issizlik-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['issizlik-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const mode = () => (f.giris.value === 'toplam' ? 'toplam' : 'ay');
  const toggle = () => { const m = mode(); root.querySelectorAll('[data-mod]').forEach((b) => { const on = b.dataset.mod === m; b.hidden = !on; b.querySelectorAll('input').forEach((i) => { i.disabled = !on; }); }); };
  const clear = () => { root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; }); durum.hidden = true; plan.hidden = true; satirlar.textContent = ''; tavanNot.hidden = true; };
  const calc = (strict) => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: form sunucuya gönderilir (formul.js)
    err.hidden = true; if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); } valid();
    const fail = (m, names) => { clear(); err.textContent = m; err.hidden = false; inv([].concat(names).map(fld).filter(Boolean)); };
    const alan = mode() === 'ay' ? ['ay1', 'ay2', 'ay3', 'ay4'] : ['toplam'];
    const primS = f.prim.value.trim();
    if (primS === '' && alan.every((k) => f[k].value.trim() === '')) return clear();
    const n = {}; alan.forEach((k) => { n[k] = C.num(f[k].value); });
    const bozuk = alan.filter((k) => Number.isNaN(n[k]));
    if (bozuk.length) return fail('Kazançları yalnızca rakam ve ondalık için virgülle girin (ör. 33.030,00).', bozuk);
    const bos = alan.filter((k) => n[k] === null);
    // Yazarken eksik alan için hata gösterilmez; gönderimde (ve sunucuda) gösterilir.
    if (bos.length) return strict ? fail(mode() === 'ay' ? 'Son 4 ayın brüt kazancını ay ay girin (boş ay kalmasın).' : 'Son 4 ayın toplam brüt kazancını girin.', bos) : clear();
    const sinir = mode() === 'ay' ? 1e9 : 4e9;
    const disari = alan.filter((k) => !(Number.isFinite(n[k]) && n[k] >= 0 && n[k] <= sinir));
    if (disari.length) return fail('Brüt kazanç negatif olamaz ve en fazla ' + nf0(sinir) + '\u00a0TL girilebilir.', disari);
    const prim = C.num(primS);
    if (prim === null && !strict) return clear();
    if (prim === null || !(Number.isFinite(prim) && prim >= 0 && prim <= 1080) || Math.floor(prim) !== prim) return fail('Son 3 yıldaki prim gün sayısını 0 ile 1.080 arasında tam sayı olarak girin.', 'prim');
    const fesih = C.date(f.fesih.value);
    if (!fesih) return fail('Fesih (işten çıkış) tarihini seçin.', 'fesih');
    let basvuru = null;
    if (f.basvuru.value.trim() !== '') { basvuru = C.date(f.basvuru.value); if (!basvuru) return fail('Başvuru tarihini seçin ya da boş bırakın.', 'basvuru'); }
    const toplam = alan.reduce((a, k) => a + n[k], 0);
    const nedenEl = f.querySelector('[name="neden"]:checked'), neden = nedenEl ? nedenEl.value : '';
    const varsayildi = basvuru === null; if (varsayildi) basvuru = fesih;
    const p = P(), kesintisiz = f.kesintisiz.value !== 'hayir';
    const by = basvuru.getUTCFullYear(), bm = basvuru.getUTCMonth();
    // V: hesap sonucu — yayındaki formülden (Yönetim → Hesaplama formülleri; app/tools/issizlik/formul.json) ya da aşağıdaki yedek hesaptan
    let V = null;
    if (FR) {
      let R;
      try {
        R = FR.hesapla({ toplam_kazanc: toplam, prim_gun: prim, kesintisiz: kesintisiz ? 1 : 0, neden, fesih: iso(fesih), basvuru: iso(basvuru),
          oran: p.oran, tavan_orani: p.tavanOrani, basvuru_gun: p.basvuruGun, damga_binde: p.damgaBinde,
          sure_tablosu: p.tablo.map(([esik, g]) => ({ esik, gun: g })), asgari: keys.map((k) => ({ donem: +k.slice(0, 4) * 100 + +k.slice(5, 7), tutar: +ASG[k] })) }, C.params);
      } catch (e) { return fail(e.message, e.alan ? String(e.alan).split(',') : (e.message.startsWith('Son 4 ayın') ? alan : [])); }
      if (R && R.odemeler instanceof window.Formul.Plan && ['hak', 'nedenHakki', 'tavanUygulandi'].every((k) => typeof R[k] === 'boolean')
        && ['sureGun', 'gecikme', 'kalanGunHam', 'kalanGun', 'aylikOrtalama', 'ham', 'tavan', 'aylikBrut', 'aylikDamga', 'aylikNet', 'toplamBrut', 'toplamDamga', 'toplamNet'].every((k) => typeof R[k] === 'number')) {
        V = { hak: R.hak, nedenHakki: R.nedenHakki, sureGun: R.sureGun, gecikme: R.gecikme, kalanHam: R.kalanGunHam, kalanGun: R.kalanGun, ortalama: R.aylikOrtalama, ham: R.ham,
          tavan: R.tavan, aylikBrut: R.aylikBrut, aylikDamga: R.aylikDamga, aylikNet: R.aylikNet, toplamBrut: R.toplamBrut, toplamDamga: R.toplamDamga, toplamNet: R.toplamNet,
          rows: R.odemeler.satirlar.map((r) => ({ t: C.date(r.odeme_tarihi), gun: r.gun, b: r.brut, dm: r.damga, net: r.net })) };
        if (!V.rows.every((r) => r.t)) V = null;
      } else if (FR.sunucuda) return; // süre sınırı aşıldı: canlı hesap bırakılır, form sunucuya gider
    }
    if (!V) {
      if (!(toplam > 0) || toplam > 4e9) return fail('Son 4 ayın brüt kazanç toplamı 0\'dan büyük olmalıdır.', alan);
      if (!(neden in NEDEN)) return fail('Fesih nedenini seçin.', 'neden');
      if (basvuru < fesih) return fail('Başvuru tarihi fesih tarihinden önce olamaz.', ['fesih', 'basvuru']);
      let sureGun = 0; p.tablo.forEach(([esik, g]) => { if (prim >= esik) sureGun = g; });
      const gecikme = Math.max(0, C.days(fesih, basvuru) - p.basvuruGun), kalanGun = Math.max(0, sureGun - gecikme);
      const hak = !!NEDEN[neden] && kesintisiz && sureGun !== 0 && kalanGun !== 0;
      const ortalama = toplam / 4, ham = ortalama * p.oran / 100;
      const tavan = asgAt(ymOf(new Date(Date.UTC(by, bm + 1, 5)))) * p.tavanOrani / 100;
      const aylikBrut = C.round2(Math.min(ham, tavan)), aylikDamga = C.round2(aylikBrut * p.damgaBinde / 1000);
      const rows = []; let tb = 0, tdm = 0;
      if (hak) {
        for (let i = 0; i < Math.ceil(kalanGun / 30); i++) {
          const t = new Date(Date.UTC(by, bm + 1 + i, 5)), gun = Math.min(30, kalanGun - 30 * i);
          const cap = asgAt(ymOf(t)) * p.tavanOrani / 100;
          const b = C.round2(Math.min(ham, cap) * gun / 30), dm = C.round2(b * p.damgaBinde / 1000);
          tb += b; tdm += dm; rows.push({ t, gun, b, dm, net: C.round2(b - dm) });
        }
      }
      V = { hak, nedenHakki: !!NEDEN[neden], sureGun, gecikme, kalanHam: kalanGun, kalanGun: hak ? kalanGun : 0, ortalama, ham, tavan, aylikBrut, aylikDamga,
        aylikNet: C.round2(aylikBrut - aylikDamga), toplamBrut: C.round2(tb), toplamDamga: C.round2(tdm), toplamNet: C.round2(tb - tdm), rows };
    }
    const nedenler = [];
    if (!V.nedenHakki) nedenler.push(neden === 'istifa'
      ? 'İstifa eden sigortalı işsizlik ödeneğine hak kazanamaz; iş sözleşmesi kişinin isteği ve kusuru dışında sona ermiş olmalıdır.'
      : 'Ahlak ve iyiniyet kurallarına aykırılık nedeniyle (4857 md. 25/II) sona eren sözleşmede işsizlik ödeneği hakkı doğmaz.');
    if (!kesintisiz) nedenler.push('Fesihten önceki son ' + p.kesintisizGun + ' gün kesintisiz hizmet akdine tabi çalışmış olmak gerekir.');
    if (V.sureGun === 0) nedenler.push('Son 3 yılda en az ' + nf0(p.tablo[0][0]) + ' gün işsizlik sigortası primi ödenmiş olmalıdır (girilen: ' + nf0(prim) + ' gün).');
    else if (V.kalanHam === 0) nedenler.push('Başvurudaki ' + V.gecikme + ' günlük gecikme, ' + V.sureGun + ' günlük hak süresinin tamamını tüketiyor.');
    const son = new Date(fesih.getTime() + p.basvuruGun * 864e5);
    out('hak', V.hak ? 'Var' : 'Yok'); out('sure', sureMetni(V.sureGun)); out('sonBasvuru', C.fd(son));
    out('gecikme', V.gecikme > 0 ? '−' + V.gecikme + ' gün' : 'Yok'); out('kalan', sureMetni(V.kalanGun));
    out('ortalama', T(V.ortalama)); out('tavan', T(V.tavan));
    durum.hidden = false; durum.className = 'alert ' + (V.hak ? 'alert-info' : 'alert-warning'); durum.textContent = '';
    satirlar.textContent = '';
    if (!V.hak) {
      const b = document.createElement('strong'); b.textContent = 'İşsizlik ödeneğine hak kazanılmıyor.'; durum.appendChild(b);
      const ul = document.createElement('ul'); ul.className = 'issizlik-nedenler';
      nedenler.forEach((t) => { const li = document.createElement('li'); li.textContent = t; ul.appendChild(li); }); durum.appendChild(ul);
      ['gunluk', 'aylikBrut', 'aylikDamga', 'aylikNet2', 'toplamBrut', 'toplamDamga', 'toplamNet', 'ilk'].forEach((k) => out(k, '—'));
      out('aylikNet', 'Hak yok'); tavanNot.hidden = true; plan.hidden = true; return;
    }
    durum.textContent = 'İşsizlik ödeneğine hak kazanılıyor: ' + sureMetni(V.kalanGun) + ' ödenek ödenir.';
    V.rows.forEach((r) => {
      const tr = document.createElement('tr');
      tr.append(C.td(C.fd(r.t)), C.td(String(r.gun), 'r'), C.td(T(r.b), 'r'), C.td(T(r.dm), 'r'), C.td(T(r.net), 'r'));
      satirlar.appendChild(tr);
    });
    out('gunluk', T(V.aylikBrut / 30)); out('aylikBrut', T(V.aylikBrut)); out('aylikDamga', '−' + T(V.aylikDamga));
    out('aylikNet', T(V.aylikNet)); out('aylikNet2', T(V.aylikNet));
    out('toplamBrut', T(V.toplamBrut)); out('toplamDamga', '−' + T(V.toplamDamga)); out('toplamNet', T(V.toplamNet));
    out('ilk', (V.rows.length ? C.fd(V.rows[0].t) : '—') + (varsayildi ? ' (fesih günü başvuru varsayıldı)' : ''));
    tavanNot.hidden = !(V.ham > V.tavan); plan.hidden = false;
  };
  toggle();
  f.addEventListener('input', () => calc(false));
  f.addEventListener('change', (e) => { if (e.target && e.target.name === 'giris') toggle(); calc(false); });
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  if (ssr || f.prim.value.trim() !== '') calc(true);
});
