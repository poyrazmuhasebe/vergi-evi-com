/* mtv aracı istemci hesabı — app/tools/mtv/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="mtv-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('mtv-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/mtv/Calculator.php ile birebir aynı hesap.
  const root = document.querySelector('[data-mtv]'); if (!root || !window.Calc) return;
  const { num, round2: r, tl, params: P } = window.Calc;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const TURLER = J.TURLER;
  const YAS_I = ['1–3 yaş', '4–6 yaş', '7–11 yaş', '12–15 yaş', '16 ve üzeri yaş'], YAS_II = ['1–6 yaş', '7–15 yaş', '16 ve üzeri yaş'];
  const fail = (m) => { throw new Error(m); };
  const n = (v) => tl(v, Math.floor(v) === v ? 0 : 2);
  const js = (k) => { try { return JSON.parse(P[k]); } catch (_) { return null; } };
  const grup = (gr, v, k) => { for (let i = 0; i < gr.length; i++) { if (gr[i][k] === null || v <= gr[i][k]) return i; } return gr.length - 1; };
  const aralik = (gr, i, k, birim, ilkAlt = null) => {
    const ust = gr[i][k];
    if (i === 0) return ilkAlt !== null ? n(ilkAlt) + '–' + n(ust) + ' ' + birim : n(ust) + ' ' + birim + ' ve altı';
    const alt = gr[i - 1][k];
    if (ust === null) return n(alt) + ' ' + birim + ' üzeri';
    return n(k === 'kw' ? alt : alt + 1) + '–' + n(ust) + ' ' + birim;
  };
  const dilim = (s, d) => d === 0 ? n(s[0]) + '\u00a0TL\'yi aşmayan' : (d === s.length ? n(s[d - 1]) + '\u00a0TL\'yi aşan' : n(s[d - 1]) + '\u00a0TL\'yi aşıp ' + n(s[d]) + '\u00a0TL\'yi aşmayan');
  const valid = (x, min, max) => x !== null && Number.isFinite(x) && x >= min && x <= max;

  const FR = window.Formul ? window.Formul.arac('mtv') : null;
  const hesapla = () => {
    const yil = Number(P._donem);
    const p = { t1: js('mtv_tarife_1_2018_sonrasi'), t1a: js('mtv_tarife_1_2018_oncesi'), moto: js('mtv_tarife_motosiklet'), t2: js('mtv_tarife_2'), sinir: js('mtv_deger_sinirlari'), eOran: parseFloat(String(P.mtv_elektrikli_orani).replace(',', '.')) };
    const sv = (k) => (f.elements[k] ? String(f.elements[k].value).trim() : '');
    const nm = (k, m, min, max) => { if (sv(k) === '') return null; const x = num(sv(k)); if (!valid(x, min, max)) fail(m); return x; };
    const tur = sv('tur'); if (!TURLER[tur]) fail('Taşıt türünü listeden seçin.');
    const modelS = sv('model'); if (!/^\d{4}$/.test(modelS)) fail('Model yılını dört haneli girin (ör. 2022).');
    let tescil = null; if (sv('tescil') !== '') { tescil = window.Calc.date(sv('tescil')); if (!tescil) fail('İlk tescil tarihi geçerli bir tarih olmalıdır.'); }
    const e = f.querySelector('[name=motor]:checked')?.value === 'elektrik';
    const inp = {
      cc: nm('cc', 'Motor silindir hacmini cm³ olarak girin (ör. 1.598).', 1, 100000),
      kw: nm('kw', 'Elektrik motoru gücünü kW olarak girin (ör. 150).', 0.1, 10000),
      deger: nm('deger', 'Taşıt değerini rakamla girin (ör. 850.000).', 0.01, 1e12),
      kasko: nm('kasko', 'Kasko değerini rakamla girin ya da boş bırakın.', 0.01, 1e12),
      koltuk: nm('koltuk', 'Oturma yeri sayısını girin (ör. 30).', 1, 1000),
      kg: nm('kg', 'Azami toplam ağırlığı kg olarak girin (ör. 3.500).', 1, 1000000),
    };
    const model = Number(modelS);
    if (model < 1900 || model > yil + 1) fail('Model yılı 1900 ile ' + (yil + 1) + ' arasında olmalıdır.');
    if (!tescil) fail('İlk tescil tarihini girin.');
    const tYil = tescil.getUTCFullYear();
    if (tYil > yil) fail('İlk tescil tarihi seçilen vergi yılından (' + yil + ') sonra olamaz.');
    const yas = Math.max(1, yil - model + 1);
    const olcu = (k, m) => { if (inp[k] === null) fail(m); return inp[k]; };
    const guc = () => e ? olcu('kw', 'Elektrik motoru gücünü kW olarak girin (ör. 150).') : olcu('cc', 'Motor silindir hacmini cm³ olarak girin (ör. 1.598).');
    const birim = e ? 'kW' : 'cm³', kk = e ? 'kw' : 'cc';
    const notlar = []; let satir = null, kapsamDisi = null, tutar = 0, tarife, grupAd, yasGrubu, kaskoOnceki = null;

    if (tur === 'otomobil' || tur === 'motosiklet') {
      const col = yas <= 3 ? 0 : (yas <= 6 ? 1 : (yas <= 11 ? 2 : (yas <= 15 ? 3 : 4)));
      yasGrubu = YAS_I[col];
      const g = guc();
      if (tur === 'motosiklet') {
        tarife = '(I) sayılı tarife — motosikletler';
        const gr = p.moto.gruplar, alt = e ? gr[0].kw_alt : gr[0].cc_alt, i = grup(gr, g, kk);
        grupAd = aralik(gr, i, kk, birim, alt);
        if (e ? g <= alt : g < alt) {
          kapsamDisi = e ? 'Motor gücü ' + n(alt) + ' kW\'ı geçmeyen elektrikli motosikletler tarifede yer almaz; MTV hesaplanmaz.' : n(alt) + ' cm³ altındaki motosikletler tarifede yer almaz; MTV hesaplanmaz.';
          grupAd = e ? n(alt) + ' kW\'a kadar' : n(alt) + ' cm³ altı';
        } else { tutar = gr[i].tutar[col]; satir = i + 1; }
      } else if (tYil < 2018) {
        tarife = '(I/A) sayılı tarife — 31.12.2017 ve öncesi tescilli otomobiller';
        const gr = p.t1a.gruplar, i = grup(gr, g, kk);
        grupAd = aralik(gr, i, kk, birim);
        tutar = gr[i].tutar[col]; satir = i + 1;
        if (!e && inp.kasko !== null && i > 0) kaskoOnceki = gr[i - 1].tutar[col]; // kasko kuralı adayı; karşılaştırma aşağıda (formül ya da yedek)
      } else {
        tarife = '(I) sayılı tarife — 1.1.2018 ve sonrası tescilli otomobiller';
        const gr = p.t1.gruplar, i = grup(gr, g, kk);
        const s = (p.sinir[String(tYil)] || [])[i];
        if (!Array.isArray(s) || s.length !== gr[i].satirlar.length - 1) fail(tYil + ' yılında tescil edilen otomobillerin taşıt değeri dilim sınırları henüz sitede yok; bu taşıtın vergisi hesaplanamıyor.');
        const deger = olcu('deger', 'Taşıt değerini girin (KDV hariç ilk iktisap bedeli); 2018 ve sonrası tescilli otomobillerde zorunludur.');
        let d = 0; s.forEach((lim) => { if (deger > lim) d++; });
        tutar = gr[i].satirlar[d][col]; satir = d + 1;
        for (let k = 0; k < i; k++) satir += gr[k].satirlar.length;
        grupAd = aralik(gr, i, kk, birim) + ', taşıt değeri ' + dilim(s, d) + ' (' + tYil + ' sınırları)';
      }
    } else {
      const col = yas <= 6 ? 0 : (yas <= 15 ? 1 : 2);
      yasGrubu = YAS_II[col];
      tarife = '(II) sayılı tarife — ' + TURLER[tur];
      const t2 = p.t2;
      if (tur === 'minibus') { tutar = t2.minibus[col]; grupAd = 'Minibüs'; }
      else if (tur === 'panelvan') { const i = grup(t2.panelvan, guc(), kk); tutar = t2.panelvan[i].tutar[col]; grupAd = aralik(t2.panelvan, i, kk, birim); satir = i + 1; }
      else if (tur === 'otobus') { const i = grup(t2.otobus, olcu('koltuk', 'Oturma yeri sayısını girin (ör. 30).'), 'koltuk'); tutar = t2.otobus[i].tutar[col]; grupAd = aralik(t2.otobus, i, 'koltuk', 'kişi'); satir = i + 1; }
      else { const i = grup(t2.kamyonet, olcu('kg', 'Azami toplam ağırlığı kg olarak girin (ör. 3.500).'), 'kg'); tutar = t2.kamyonet[i].tutar[col]; grupAd = aralik(t2.kamyonet, i, 'kg', 'kg'); satir = i + 1; }
    }

    // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/mtv/formul.json); yoksa ya da hata verirse yedek hesap.
    let F = null;
    if (FR) {
      F = FR.hesapla({ tarife_tutari: tutar, kasko_var: kaskoOnceki !== null ? 1 : 0, kasko: inp.kasko ?? 0, onceki_satir_tutari: kaskoOnceki ?? 0, elektrik: e ? 1 : 0,
        elektrik_orani: p.eOran, tescil: tescil.toISOString().slice(0, 10), vergi_yili: yil, kapsam_disi: kapsamDisi !== null ? 1 : 0 }, P);
      if (F && !['tarifeTutari', 'kaskoUygulandi', 'oran', 'yillik', 'ocak', 'temmuz', 'buYil'].every((k) => typeof F[k] === 'number')) F = null;
    }
    const kasko = F ? F.kaskoUygulandi === 1 : kaskoOnceki !== null && tutar > inp.kasko * (J.KASKO_PAYI ?? 0.05);
    if (F) tutar = F.tarifeTutari; else if (kasko) tutar = kaskoOnceki;
    if (kasko) {
      satir -= 1;
      notlar.push('Tarife tutarı kasko değerinin %' + window.Calc.ekli(String(Math.round((J.KASKO_PAYI ?? 0.05) * 10000) / 100).replace('.', ','), 'sini') + ' aştığı için bir önceki satırın (' + satir + '. satır) tutarı uygulandı (197 s.K. geçici md. 8).');
    }
    const oran = F ? F.oran : (e ? p.eOran : 100);
    const yillik = F ? F.yillik : r(tutar * oran / 100);
    let ocak = F ? F.ocak : r(yillik / 2); const temmuz = F ? F.temmuz : r(yillik - ocak);
    let vadeOcak = '31.01.' + yil, vadeTemmuz = '31.07.' + yil;
    if (e && kapsamDisi === null) notlar.push('Sadece elektrik motorlu taşıt: tarife tutarının %' + window.Calc.ekli(n(oran), 'si') + ' uygulandı.');
    if (tYil === yil && kapsamDisi === null) {
      const ay = tescil.getUTCMonth() + 1;
      if (ay >= 7) {
        ocak = 0; vadeOcak = '—';
        if (ay > 7) vadeTemmuz = 'Tescilden itibaren 1 ay içinde';
        notlar.push('Taşıt yılın ikinci yarısında ilk kez tescil edildiği için bu yıl yalnızca ikinci yarıya ait vergi (Temmuz taksiti) tahakkuk eder.');
      } else if (ay > 1) {
        vadeOcak = 'Tescilden itibaren 1 ay içinde';
        notlar.push('Taşıt yılın ilk yarısında ilk kez tescil edildiği için yıllık verginin tamamı tahakkuk eder; süresi geçen Ocak taksiti tescilden itibaren bir ay içinde ödenir.');
      }
    }
    return { tarife, grup: grupAd, satir, yas, yasGrubu, tarifeTutari: tutar, oran, yillik, ocak, temmuz, buYil: F ? F.buYil : r(ocak + temmuz), vadeOcak, vadeTemmuz, kapsamDisi, notlar, yil };
  };

  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const notEl = root.querySelector('[data-o-notlar]'), kapEl = root.querySelector('[data-o-kapsam]'), oranEl = root.querySelector('[data-o-oran]');
  const clear = () => {
    ['yillik', 'yillik2', 'tarife', 'grup', 'satir', 'yas', 'tarifeTutari', 'oran', 'ocak', 'temmuz', 'buYil'].forEach((k) => set(k, '—'));
    notEl.hidden = true; kapEl.hidden = true; oranEl.hidden = true;
  };
  const gorunum = () => {
    const tur = f.tur.value, e = f.querySelector('[name=motor]:checked')?.value === 'elektrik';
    root.querySelectorAll('[data-show]').forEach((el) => {
      const ok = el.dataset.show.split(' ').includes(tur) && (!el.dataset.motor || el.dataset.motor === (e ? 'elektrik' : 'icten'));
      el.hidden = !ok;
    });
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #mtv-hata-js).
  const ALANLAR = Object.entries(J.ALANLAR);
  const ariaStrip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('mtv-hata'));
  const ariaInv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['mtv-hata-js'].concat(ariaStrip(x)).join(' ')); };
  const ariaValid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = ariaStrip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    gorunum();
    err.hidden = true; ariaValid();
    const srvErr = f.querySelector('.alert-error:not([data-err])'); if (srvErr) srvErr.hidden = true;
    const yil = Number(P._donem); set('yilEt', String(yil)); set('yilNot', String(yil)); set('eOran', n(parseFloat(String(P.mtv_elektrikli_orani).replace(',', '.'))));
    if (f.model.value.trim() === '') { clear(); set('vadeOcak', '31.01.' + yil); set('vadeTemmuz', '31.07.' + yil); return; }
    let o;
    try { o = hesapla(); } catch (ex) {
      err.textContent = ex.message; err.hidden = false; clear();
      const a = ALANLAR.find(([b]) => ex.message.startsWith(b)); if (a) a[1].forEach((n) => ariaInv(f.elements[n]));
      return;
    }
    set('yillik', tl(o.yillik) + '\u00a0TL'); set('yillik2', tl(o.yillik) + '\u00a0TL');
    set('tarife', o.tarife); set('grup', o.grup); set('satir', o.satir === null ? '—' : String(o.satir));
    set('yas', o.yas + ' (' + o.yasGrubu + ' sütunu)'); set('tarifeTutari', tl(o.tarifeTutari) + '\u00a0TL');
    oranEl.hidden = !(o.oran < 100); set('oran', '%' + n(o.oran));
    set('ocak', tl(o.ocak) + '\u00a0TL'); set('temmuz', tl(o.temmuz) + '\u00a0TL'); set('buYil', tl(o.buYil) + '\u00a0TL');
    set('vadeOcak', o.vadeOcak); set('vadeTemmuz', o.vadeTemmuz);
    kapEl.textContent = o.kapsamDisi || ''; kapEl.hidden = !o.kapsamDisi;
    notEl.replaceChildren(...o.notlar.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
    notEl.hidden = o.notlar.length === 0;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (ev) => { ev.preventDefault(); calc(); });
  gorunum();
  if (f.model.value && !f.querySelector('.alert-error:not([data-err])')) calc();
});
