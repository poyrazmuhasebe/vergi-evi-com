/* Sermaye Artırımı Masrafı — app/tools/sermayeartirimi/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-sermayeartirimi]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => C.tl(n) + ' TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const CIKTI = ['artis', 'rekabet_payi', 'nakdi_kisim', 'ic_kaynak_kisim', 'on_odeme', 'ucretler', 'toplam_masraf', 'asgari_sermaye', 'asgari_alti'];
  const PARA = CIKTI.filter((k) => k !== 'asgari_alti');
  const r2 = C.round2;
  const zorunlu = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const istege = (x) => (x === null ? 0 : zorunlu(x));
  const sp = (k, d) => { const v = String(C.params[k] ?? '').trim().replace(',', '.'); const x = Number(v); return v !== '' && Number.isFinite(x) ? x : d; };

  // Calculator::girdi
  const girdi = () => {
    const a = radio('artirim');
    return {
      sirket: ['limited', 'anonim', 'anonim_kayitli'].includes(radio('sirket')) ? radio('sirket') : 'limited', mevcut: zorunlu(C.num(f.mevcut.value)), yeni: zorunlu(C.num(f.yeni.value)),
      artirim: ['nakdi', 'ic', 'karma'].includes(a) ? a : 'nakdi', nakdi: zorunlu(C.num(f.nakdi.value)),
      oda: istege(C.num(f.oda.value)), ilan: istege(C.num(f.ilan.value)), noter: istege(C.num(f.noter.value)), diger: istege(C.num(f.diger.value)),
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };

  // Calculator::kod (yedek hesap)
  const kod = (g) => {
    if (!(g.mevcut > 0 && g.mevcut <= 1e13)) hata('Mevcut (tescilli) sermayeyi girin (0\'dan büyük).', 'mevcut');
    if (!(g.yeni > g.mevcut && g.yeni <= 1e13)) hata('Yeni sermaye mevcut sermayeden büyük olmalı.', 'yeni');
    if (!(g.artirim !== 'karma' || (g.nakdi > 0 && g.nakdi < g.yeni - g.mevcut))) hata('Karma artırımda nakdi kısım 0\'dan büyük ve artış tutarından küçük olmalı.', 'nakdi');
    ['oda', 'ilan', 'noter', 'diger'].forEach((k) => { if (!(g[k] >= 0 && g[k] <= 1e13)) hata('Oda, ilan, noter ve diğer masraflar 0 veya daha büyük olmalı.', 'oda'); });
    const artis = r2(g.yeni - g.mevcut), rekabet_payi = r2(artis * sp('rekabet_payi_onbinde', 4) / 10000);
    const nakdi_kisim = g.artirim === 'nakdi' ? artis : (g.artirim === 'karma' ? g.nakdi : 0);
    const ucretler = r2(g.oda + g.ilan + g.noter + g.diger);
    const asgari_sermaye = g.sirket === 'limited' ? sp('asgari_sermaye_limited', 50000) : (g.sirket === 'anonim' ? sp('asgari_sermaye_anonim', 250000) : sp('asgari_sermaye_anonim_kayitli', 500000));
    return { artis, rekabet_payi, nakdi_kisim, ic_kaynak_kisim: r2(artis - nakdi_kisim),
      on_odeme: g.sirket !== 'limited' ? r2(nakdi_kisim * sp('sermaye_anonim_on_odeme_orani', 25) / 100) : 0,
      ucretler, toplam_masraf: r2(rekabet_payi + ucretler), asgari_sermaye, asgari_alti: g.yeni < asgari_sermaye ? 1 : 0 };
  };

  const FR = window.Formul ? window.Formul.arac('sermayeartirimi') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'mevcut').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (g, r) => {
    const n = [];
    if (r.asgari_alti > 0) n.push('Yeni sermaye ' + (g.sirket === 'limited' ? 'limited şirket' : (g.sirket === 'anonim' ? 'anonim şirket' : 'kayıtlı sermaye sistemindeki anonim şirketin başlangıç')) + ' asgari sermayesinin (' + C.tl(r.asgari_sermaye)
      + ' TL) altında kalıyor; eski şirketlerin sermayelerini 31.12.2027\'ye kadar asgari tutara yükseltmesi gerekir.');
    n.push(g.sirket !== 'limited' ? 'Anonim şirkette nakden taahhüt edilen payların en az %25\'i tescilden önce ödenir; kalanı genel kurul kararına göre ödenir.'
      : 'Limited şirkette nakdi payların tescilden önce ödenmesi şartı yoktur; artırılan sermaye tescilden itibaren 24 ay içinde ödenir.');
    if (r.ic_kaynak_kisim > 0) n.push('İç kaynaklardan (yedekler, enflasyon düzeltmesi farkları) yapılan artırım kâr dağıtımı sayılmaz; kâr payı stopajı doğmaz. Bu kısımda Rekabet Kurumu payının uygulaması kurumdan teyit edilmelidir.');
    if (r.nakdi_kisim > 0) n.push('Nakdi sermaye artırımında, şartları sağlanırsa kurumlar vergisi matrahından faiz indirimi (KVK md. 10/1-ı) yapılabilir; bu araç indirimi hesaplamaz.');
    return n;
  };

  const calc = () => {
    const g = girdi();
    root.querySelector('[data-karma]').hidden = g.artirim !== 'karma';
    C.clearErrors(f);
    PARA.concat(['toplam2']).forEach((k) => out(k, '—'));
    notlar.replaceChildren();
    if (f.yeni.value.trim() === '') return;
    let r;
    try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, e.alan, e.message); return; }
    PARA.forEach((k) => out(k, money(r[k])));
    out('toplam2', money(r.toplam_masraf));
    notlar.replaceChildren(...notMetin(g, r).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.yeni.value) calc();
})();
