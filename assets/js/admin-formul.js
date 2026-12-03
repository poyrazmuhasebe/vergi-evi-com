/* Yönetim → Hesaplama formülleri: satır ekle/sil, anlık sözdizimi denetimi ve tarayıcıda test (assets/js/formul.js ile).
   Sunucu her "Dene"/"Kaydet"te aynı denetimi PHP yorumlayıcısıyla yeniden yapar; buradaki sonuçlar yalnız yardımcıdır.
   Tüm metinler textContent ile yazılır (HTML olarak yorumlanmaz). */
(() => {
  'use strict';
  const F = window.Formul;
  const form = document.querySelector('[data-formul-form]');
  if (!F || !form) return;
  // Sunucu yalnız izinli (vergi/hesap) parametreleri ve çözülmüş değerlerini gönderir: {izinli: [...], deger: {...}}
  let blok = {};
  try { blok = JSON.parse(document.getElementById('formul-param')?.textContent || '{}') || {}; } catch (_) { blok = {}; }
  const param = blok.deger && typeof blok.deger === 'object' ? blok.deger : {};
  const izinli = Array.isArray(blok.izinli) ? blok.izinli : null;
  const pr = (k) => (Object.prototype.hasOwnProperty.call(param, k) ? param[k] : null);

  // Adım / işlev / alt adım bağları: her satırın gizli "anahtar"ı, alt adımın "sahip"i bağlı olduğu satırın anahtarıdır
  // (sunucu FormulController::formdan bu bağla planı ve işlev adımlarını kurar). Yeni satıra benzersiz anahtar verilir.
  let anahtarNo = 0;
  const anahtarAta = (el, sahip) => {
    const k = 'y' + (++anahtarNo) + '_' + Date.now().toString(36);
    const kendi = el.querySelector('input[data-anahtar]');
    if (kendi) kendi.value = k;
    const govde = el.querySelector('tbody[data-altadimlar]');
    if (govde) govde.setAttribute('data-sahip', k);
    const sa = el.querySelector('input[data-sahip]');
    if (sa && sahip !== undefined) sa.value = sahip;
  };
  const ekleSablon = (ad, govde, sahip) => {
    const sab = document.querySelector('template[data-sablon="' + ad + '"]');
    if (!sab || !govde) return;
    govde.appendChild(sab.content.cloneNode(true));
    const son = govde.lastElementChild;
    if (!son) return;
    anahtarAta(son, sahip);
    const ilk = son.querySelector('input:not([type="hidden"]), textarea');
    if (ilk) ilk.focus();
    denetle();
  };

  // Satır ekle / sil (şablon: <template data-sablon="...">)
  document.addEventListener('click', (ev) => {
    const ekle = ev.target.closest('[data-satir-ekle]');
    if (ekle) {
      const ad = ekle.getAttribute('data-satir-ekle');
      ekleSablon(ad, document.querySelector('[data-satirlar="' + ad + '"]'));
      return;
    }
    const alt = ev.target.closest('[data-alt-ekle]');
    if (alt) {
      const blok = alt.closest('.formul-altblok');
      const govde = blok && blok.querySelector(':scope > .table-wrap > table > tbody[data-altadimlar]');
      if (govde) ekleSablon(alt.getAttribute('data-alt-ekle'), govde, govde.getAttribute('data-sahip') || '');
      return;
    }
    const isil = ev.target.closest('[data-islev-sil]');
    if (isil) { const k = isil.closest('.formul-islev'); if (k) k.remove(); denetle(); return; }
    const sil = ev.target.closest('[data-satir-sil]');
    if (sil) { const tr = sil.closest('tr'); if (tr) tr.remove(); denetle(); }
  });

  const yaz = (el, satirlar, durum) => {
    if (!el) return;
    el.replaceChildren();
    el.className = el.className.replace(/\bis-(ok|err)\b/g, '').trim() + (durum ? ' is-' + durum : '');
    if (satirlar.length === 1) { el.textContent = satirlar[0]; return; }
    const ul = document.createElement('ul');
    satirlar.forEach((s) => { const li = document.createElement('li'); li.textContent = s; ul.appendChild(li); });
    el.appendChild(ul);
  };

  // Tanımdaki işlevler (ad → parametre sayısı): formül alanlarında bu adlarla çağrı sözdizimi doğru sayılır
  const parcala = (s) => s.split(/[,;]/).map((x) => x.trim()).filter(Boolean);
  const islevAdlari = () => {
    const out = {};
    satirlar('islev', ['anahtar', 'ad', 'parametreler', 'sonuc', 'aciklama'], ['anahtar']).forEach((r) => { if (r.ad) out[r.ad] = parcala(r.parametreler).length; });
    return out;
  };
  // Tek formül alanı: sözdizimi
  const alanDenetle = (ta) => {
    const out = ta.parentElement.querySelector('[data-formul-durum]');
    const v = ta.value;
    if (v.trim() === '') { yaz(out, [''], ''); ta.removeAttribute('aria-invalid'); return; }
    try { F.ayristir(v, islevAdlari()); yaz(out, ['Sözdizimi doğru'], 'ok'); ta.removeAttribute('aria-invalid'); } catch (e) { yaz(out, [e.message], 'err'); ta.setAttribute('aria-invalid', 'true'); }
  };

  // Formdan tanım (sunucudaki FormulController::formdan ile aynı kurallar)
  const deger = (n) => Array.from(form.querySelectorAll('[name="' + n + '"]')).map((x) => x.value.replace(/\r/g, '').trim());
  const satirlar = (grup, alanlar, secimler = []) => {
    const sut = {};
    alanlar.forEach((a) => { sut[a] = deger(grup + '[' + a + '][]'); });
    const n = Math.max(...alanlar.map((a) => sut[a].length), 0);
    const out = [];
    for (let i = 0; i < n; i++) {
      const r = {};
      alanlar.forEach((a) => { r[a] = sut[a][i] || ''; });
      if (alanlar.some((a) => !secimler.includes(a) && r[a] !== '')) out.push(r);
    }
    return out;
  };
  const jsonAlan = (n, bos) => {
    const el = form.querySelector('[name="' + n + '"]');
    const s = el && el.value.trim() !== '' ? el.value : bos;
    try { return JSON.parse(s); } catch (_) { return s; }
  };
  const formdan = () => {
    const t = { bicim: 1 };
    const ac = (form.querySelector('[name="aciklama"]')?.value || '').trim();
    if (ac) t.aciklama = ac;
    t.girdiler = satirlar('girdi', ['ad', 'tur', 'etiket', 'secenekler', 'sutunlar', 'kaynak', 'aciklama'], ['tur', 'kaynak']).map((r) => {
      const g = { ad: r.ad, tur: r.tur || 'sayi' };
      if (r.etiket) g.etiket = r.etiket;
      if (r.kaynak && r.kaynak !== 'form') g.kaynak = r.kaynak;
      if (r.aciklama) g.aciklama = r.aciklama;
      if (g.tur === 'secim') g.secenekler = r.secenekler.split(/[,;]/).map((s) => s.trim()).filter(Boolean);
      if (g.tur === 'liste') {
        g.sutunlar = r.sutunlar.split(/[,;]/).map((s) => s.trim()).filter(Boolean).map((x) => {
          const i = x.indexOf(':'), ad = (i < 0 ? x : x.slice(0, i)).trim(), tr = i < 0 ? '' : x.slice(i + 1).trim();
          return { ad, tur: tr || 'sayi' };
        });
      }
      return g;
    });
    t.dogrulamalar = satirlar('dogrulama', ['kosul', 'mesaj', 'alan', 'sonra']).map((r) => {
      const d = { kosul: r.kosul, mesaj: r.mesaj };
      if (r.alan) d.alan = r.alan;
      if (r.sonra) d.sonra = r.sonra;
      return d;
    });
    // Alt adımlar sahiplerine göre (plan satır adımları, işlev adımları); FormulController::formdan ile aynı kurallar
    const cocuk = {};
    satirlar('altadim', ['sahip', 'anahtar', 'ad', 'formul', 'aciklama', 'plan_satir', 'plan_dur'], ['sahip', 'anahtar']).forEach((r) => {
      if (r.sahip) (cocuk[r.sahip] = cocuk[r.sahip] || []).push(r);
    });
    const adimYap = (r, derinlik) => {
      const alt = derinlik < 3 && r.anahtar && Object.prototype.hasOwnProperty.call(cocuk, r.anahtar) ? cocuk[r.anahtar] : [];
      if (r.plan_satir || r.plan_dur || alt.length) {
        const pl = { satir: r.plan_satir || '' };
        if (r.plan_dur) pl.dur = r.plan_dur;
        pl.adimlar = alt.map((x) => adimYap(x, derinlik + 1));
        const a = { ad: r.ad, plan: pl };
        if (r.formul) a.formul = r.formul;
        if (r.aciklama) a.aciklama = r.aciklama;
        return a;
      }
      const a = { ad: r.ad, formul: r.formul };
      if (r.aciklama) a.aciklama = r.aciklama;
      return a;
    };
    t.adimlar = satirlar('adim', ['anahtar', 'ad', 'formul', 'aciklama', 'plan_satir', 'plan_dur'], ['anahtar']).map((r) => adimYap(r, 0));
    t.ciktilar = satirlar('cikti', ['ad', 'formul', 'etiket']).map((r) => { const c = { ad: r.ad }; if (r.formul) c.formul = r.formul; if (r.etiket) c.etiket = r.etiket; return c; });
    const tab = jsonAlan('tablolar', '{}');
    if (!(tab && typeof tab === 'object' && !Array.isArray(tab) && Object.keys(tab).length === 0)) t.tablolar = tab;
    const isl = satirlar('islev', ['anahtar', 'ad', 'parametreler', 'sonuc', 'aciklama'], ['anahtar']).map((r) => {
      const f = { ad: r.ad, parametreler: parcala(r.parametreler), adimlar: (r.anahtar && Object.prototype.hasOwnProperty.call(cocuk, r.anahtar) ? cocuk[r.anahtar] : []).map((x) => adimYap(x, 1)) };
      if (r.sonuc) f.sonuc = r.sonuc;
      if (r.aciklama) f.aciklama = r.aciklama;
      return f;
    });
    if (isl.length) t.islevler = isl;
    t.testler = jsonAlan('testler', '[]');
    return t;
  };

  // Tanımın tamamı: derleme + tarayıcıda testler
  const ozet = (t, el) => {
    let d;
    try { d = F.derle(t, izinli); } catch (e) {
      if (!(e instanceof F.Hata)) throw e;
      yaz(el, ['Tanımda hata var (kaydedilemez):'].concat(e.message.split('\n')), 'err');
      return;
    }
    const r = F.testler(d, pr), gecen = r.filter((x) => x.gecti).length;
    const satir = ['Tanım geçerli. Tarayıcıda test: ' + gecen + '/' + r.length + ' geçti' + (r.length ? '' : ' (test vakası yok)') + '.'];
    r.filter((x) => !x.gecti).forEach((x) => satir.push(x.ad + ': ' + x.mesaj));
    yaz(el, satir, gecen === r.length && r.length ? 'ok' : 'err');
  };
  const denetle = () => { ozet(formdan(), form.querySelector('[data-derle-durum]')); };

  form.addEventListener('input', (ev) => {
    if (ev.target.matches('[data-formul]')) alanDenetle(ev.target);
    denetle();
  });
  form.addEventListener('change', denetle);
  form.querySelectorAll('[data-formul]').forEach(alanDenetle);
  denetle();

  // JSON düzenleyici
  const jt = document.querySelector('[data-json-tanim]'), jd = document.querySelector('[data-json-durum]');
  if (jt && jd) {
    const jd2 = () => {
      let t;
      try { t = JSON.parse(jt.value); } catch (e) { yaz(jd, ['Geçerli JSON değil: ' + e.message], 'err'); return; }
      try { ozet(t, jd); } catch (e) { yaz(jd, [String(e.message || e)], 'err'); }
    };
    jt.addEventListener('input', jd2);
    jd2();
  }
})();
