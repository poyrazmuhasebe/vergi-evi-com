/* gecicivergi aracı istemci hesabı — app/tools/gecicivergi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/gecicivergi/Calculator.php (hesapla, form) ve app/tools/kurumlarvergisi/Calculator.php (hesapla) ile birebir aynı hesap ve metinler.
  const root = document.querySelector('[data-gv]'); if (!root || !window.Calc) return;
  const { num, tl, round2, td } = window.Calc;
  let D = {}; try { D = JSON.parse(document.getElementById('gv-params').textContent || '{}'); } catch (_) { D = {}; }
  const P = D.paramlar || {}, DON = D.donemler || {}, AL = D.alanlar || {}, KAL = D.kurumAlanlari || [];
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const plan = document.querySelector('[data-plan-wrap]'), dokum = document.querySelector('[data-o-dokum]');
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const T = (n) => tl(n) + '\u00a0TL';
  const S = (n, ded) => { const r = round2(n) * (ded ? -1 : 1); return (r < 0 ? '−' : '') + tl(Math.abs(r)) + '\u00a0TL'; };
  const fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  // Kurumlar vergisi aracının hesapla() matrah, oran ve asgari vergi akışı (notlar hariç)
  const kv = (g, p) => {
    const kurumKazanci = g.ticari + g.kkeg, b = kurumKazanci - g.zararIstisna;
    let gzKul = 0, diKul = 0, matrah = 0;
    if (b > 0) { gzKul = Math.min(b, g.gecmisZarar); const c = b - gzKul; diKul = Math.min(c, g.digerIndirim); matrah = c - diKul; }
    const finans = g.kurum === 'finans', oran = g.kurum === 'genel' ? p.genel : p.finans;
    // Matrahı aşarsa önce puanı yüksek olan (Kurumlarvergisi\Calculator::sayisal): 2026'ya kadar ihracat, 2027+ üretim
    const uOnce = p.uretim > p.ihracat, ur = uOnce ? Math.min(g.uretim, matrah) : Math.min(g.uretim, matrah - Math.min(g.ihracat, matrah));
    const ihr = Math.min(g.ihracat, matrah - (uOnce ? ur : 0)), halka = g.halkaArz && !finans;
    const vazgecilen = ihr * p.ihracat / 100 + ur * p.uretim / 100 + (halka ? matrah * p.halkaArz / 100 : 0);
    const hesaplanan = matrah * oran / 100 - vazgecilen;
    const asgariZarar = g.zararAsgari ? gzKul : 0, asgariMatrah = Math.max(0, kurumKazanci - g.asgariDus - asgariZarar);
    const asgariNet = Math.max(0, asgariMatrah * p.asgari / 100 - vazgecilen), tahakkuk = g.muaf ? hesaplanan : Math.max(hesaplanan, asgariNet);
    return { kurumKazanci, zararIstisna: g.zararIstisna, gecmisZarar: gzKul, matrah, genelVergi: matrah * oran / 100, vazgecilen, hesaplanan,
      asgariMatrah, asgariNet: g.muaf ? 0 : asgariNet, asgariFark: tahakkuk - hesaplanan, tahakkuk };
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/gecicivergi/formul.json): oran ve dönem satırları; yoksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('gecicivergi') : null;
  const SUTUN = ['zararli', 'kazanc', 'indirim', 'zarar_kul', 'matrah', 'vergi', 'vazgecilen', 'normal', 'asgari_matrah', 'asgari', 'asgari_fark', 'hesaplanan', 'onceki', 'stopaj', 'odenecek', 'fazla'];
  const formulden = (g, p, kurumTuru) => {
    if (!FR) return null;
    const donemler = [];
    for (let c = 1; c <= g.ceyrek; c++) {
      const d = g.donemler[c];
      donemler.push({ ticari: d.ticari, kkeg: d.kkeg, istisna: d.istisna, zarar: d.zarar, stopaj: d.stopaj, ihracat: d.ihracat, uretim: d.uretim, asgari_dus: d.asgariDus });
    }
    const r = FR.hesapla({ mukellef: g.mukellef === 'kurum' ? 'kurum' : 'gercek', kurum_turu: kurumTuru, halka_arz: g.halkaArz ? 1 : 0, muaf: g.muaf ? 1 : 0,
      zarar_asgari: g.zararAsgari ? 1 : 0, donemler, gercek_oran: p.gercek, genel_oran: p.kv.genel, finans_oran: p.kv.finans, asgari_oran: p.kv.asgari,
      ihracat_puan: p.kv.ihracat, uretim_puan: p.kv.uretim, halka_arz_puan: p.kv.halkaArz }, window.Calc.params);
    const satir = r && r.satirlar && Array.isArray(r.satirlar.satirlar) ? r.satirlar.satirlar : null;
    if (!satir || typeof r.oran !== 'number' || satir.length !== g.ceyrek || !satir.every((x) => SUTUN.every((k) => typeof x[k] === 'number'))) return null;
    return { oran: r.oran, satirlar: satir };
  };
  const hesapla = (g, p) => {
    const kurum = g.mukellef === 'kurum', kurumTuru = ['finans', 'yid'].includes(g.kurum) ? g.kurum : 'genel';
    const FS = formulden(g, p, kurumTuru);
    const oran = FS ? FS.oran : (kurum ? (kurumTuru === 'genel' ? p.kv.genel : p.kv.finans) : p.gercek);
    const satirlar = {}; let odenen = 0, oncekiStopaj = 0, stopajAzaldi = false; const asgariDonemler = [];
    for (let c = 1; c <= g.ceyrek; c++) {
      const d = g.donemler[c]; let r;
      if (FS) {
        const x = FS.satirlar[c - 1];
        r = { zararli: x.zararli === 1, kazanc: x.kazanc, indirim: x.indirim, zararKul: x.zarar_kul, matrah: x.matrah, vergi: x.vergi, vazgecilen: x.vazgecilen,
          normal: x.normal, asgariMatrah: x.asgari_matrah, asgari: x.asgari, asgariFark: x.asgari_fark, hesaplanan: x.hesaplanan };
        Object.assign(r, { donem: c, onceki: x.onceki, stopaj: x.stopaj, odenecek: x.odenecek, fazla: x.fazla, sonGun: p.sonGunler[c] });
        if (d.stopaj < oncekiStopaj) stopajAzaldi = true;
        oncekiStopaj = d.stopaj;
        if (r.asgariFark > 0) asgariDonemler.push(c);
        satirlar[c] = r;
        continue;
      }
      if (kurum) {
        const k = kv({ ticari: d.ticari, kkeg: d.kkeg, zararIstisna: d.istisna, gecmisZarar: d.zarar, digerIndirim: 0, kurum: kurumTuru, ihracat: d.ihracat, uretim: d.uretim,
          halkaArz: g.halkaArz, muaf: g.muaf, asgariDus: d.asgariDus, zararAsgari: g.zararAsgari }, p.kv);
        r = { zararli: k.kurumKazanci - d.istisna < 0, kazanc: k.kurumKazanci, indirim: k.zararIstisna + k.gecmisZarar, zararKul: k.gecmisZarar, matrah: k.matrah, vergi: k.genelVergi,
          vazgecilen: k.vazgecilen, normal: k.hesaplanan, asgariMatrah: k.asgariMatrah, asgari: k.asgariNet, asgariFark: k.asgariFark, hesaplanan: k.tahakkuk };
      } else {
        const kazanc = d.ticari + d.kkeg, b = kazanc - d.istisna, zararKul = b > 0 ? Math.min(b, d.zarar) : 0, matrah = b > 0 ? b - zararKul : 0, vergi = matrah * oran / 100;
        r = { zararli: b < 0, kazanc, indirim: d.istisna + zararKul, zararKul, matrah, vergi, vazgecilen: 0, normal: vergi, asgariMatrah: 0, asgari: 0, asgariFark: 0, hesaplanan: vergi };
      }
      const fark = r.hesaplanan - odenen - d.stopaj;
      Object.assign(r, { donem: c, onceki: odenen, stopaj: d.stopaj, odenecek: Math.max(0, fark), fazla: Math.max(0, -fark), sonGun: p.sonGunler[c] });
      if (d.stopaj < oncekiStopaj) stopajAzaldi = true;
      oncekiStopaj = d.stopaj;
      if (r.asgariFark > 0) asgariDonemler.push(c);
      odenen += r.odenecek; satirlar[c] = r;
    }
    const son = satirlar[g.ceyrek], notlar = [];
    if (son.zararli) notlar.push('Kümülatif dönem sonucu zarar olduğu için geçici vergi matrahı oluşmadı. Geçici vergi döneminde oluşan zarar sonraki geçici vergi dönemine devretmez; aynı yılın sonraki dönemlerinde kümülatif kazanç içinde kendiliğinden dikkate alınır.');
    if (asgariDonemler.length) notlar.push(asgariDonemler.map((c) => c + '.').join(', ') + ' dönemde hesaplanan geçici vergi asgari kurumlar vergisinin altında kaldığı için asgari vergi uygulandı (KVK md. 32/C-4).');
    if (kurum && !g.muaf && g.zararAsgari && son.zararKul > 0) notlar.push('Mahsup edilen geçmiş yıl zararı asgari vergi matrahından da düşüldü (Danıştay 3. Daire 25.11.2025, E.2024/5700 K.2025/4831 iptal kararı). GİB 2025 kurumlar vergisi beyanname programı da geçmiş yıl zararını asgari matrahtan düşmektedir (01.04.2026 ek duyurusu); geçici vergi beyannamesindeki uygulamayı da kontrol edin.');
    else if (kurum && !g.muaf && son.zararKul > 0) notlar.push('Geçmiş yıl zararı asgari vergi matrahından düşülmedi (23 Seri No. KVGT görüşü; Danıştay bu kısmı 25.11.2025 tarihli kararla iptal etti).');
    if (kurum && p.kv.uretim7582 && (g.donemler[g.ceyrek].uretim || 0) > 0) notlar.push('Üretim kazancı payına kurumlar vergisi oranı ' + fmt(p.kv.uretim) + ' puan indirimli uygulandı (KVK md. 32/8, 7582 sayılı Kanun; 26 Seri No.lu tebliğ; 2027 ve sonrası dönemler, geçici vergi dahil). Pay her dönemin kümülatif tutarlarıyla matrah × (üretim kazancı ÷ ticari bilanço kârı) olarak bulunur; ihraç edilen ürünlerin kazancına ayrıca ihracat indirimi uygulanmaz.');
    if (kurum && g.halkaArz && kurumTuru === 'finans') notlar.push('Finansal kurumlar halka arz indiriminden yararlanamadığı için 2 puan indirim uygulanmadı.');
    if (son.fazla > 0) notlar.push('Önceki dönemlerde ödenen geçici vergi ve kümülatif stopaj bu dönemin hesaplanan vergisini ' + T(son.fazla) + ' aşıyor; geçici vergi beyannamesinde fark iade edilmez, yıllık beyannamede mahsup edilir.');
    if (stopajAzaldi) notlar.push('Stopaj tutarı bir dönemde öncekinden küçük girildi; stopaj satırına dönem başından itibaren kesilen toplam (kümülatif) tutarı yazın.');
    return { satirlar, son, oran, notlar };
  };
  const radio = (n) => { const el = f.elements[n]; return el ? el.value : undefined; }; // radyo grubu (RadioNodeList) ve select için ortak
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('gecicivergi-hata'));
  const inv = (names) => names.forEach((n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['gecicivergi-hata-js'].concat(strip(x)).join(' ')); });
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const KEYS = ['kazanc', 'indirim', 'matrah', 'vergi', 'vazgecilen', 'asgariMatrah', 'asgari', 'asgariFark', 'hesaplanan', 'onceki', 'stopaj', 'odenecek', 'odenecek2'];
  const clear = () => { KEYS.forEach((k) => set(k, '—')); root.querySelector('[data-o-notlar]').hidden = true; if (plan) plan.hidden = true; };
  const paramNot = (p) => { const k = p.kv; return p.yil + ' parametreleri: gerçek kişi %' + fmt(p.gercek) + ' (gelir vergisi tarifesinin ilk dilim oranı); kurum genel %' + fmt(k.genel)
    + ', finansal kurum, YİD/KÖİ ve tasarruf finansman şirketleri %' + fmt(k.finans) + ', asgari kurumlar vergisi %' + fmt(k.asgari)
    + ', indirim ihracat ' + fmt(k.ihracat) + ', üretim ' + fmt(k.uretim) + ', halka arz ' + fmt(k.halkaArz)
    + ' puan. Ödeme son günleri: ' + Object.keys(p.sonGunler).map((c) => c + '. dönem ' + p.sonGunler[c]).join(', ') + '.' + (k.uretimNot || ''); };
  // Sunucunun yıl/dönem seçim hatası (tabloda olmayan değer) ilk yüklemede korunur; kullanıcı formla etkileşince kalkar.
  let secimHata = !!f.querySelector('[data-secim-hata]');
  const calc = (ev) => {
    if (FR && FR.sunucuda) return; // süre sınırı: hesap sunucuda (form gönderilir)
    if (secimHata && !ev) return;
    secimHata = false;
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } valid();
    const p = P[f.yil.value] || P[Object.keys(P)[0]]; if (!p) return;
    const ceyrek = Math.max(1, Math.min(4, parseInt(f.ceyrek.value, 10) || 4)), kurum = radio('mukellef') === 'kurum';
    const kurumTuru = ['finans', 'yid'].includes(radio('kurum')) ? radio('kurum') : 'genel';
    root.dataset.ceyrek = String(ceyrek);
    root.querySelectorAll('[data-kurum-only]').forEach((el) => { el.hidden = !kurum; });
    root.querySelector('[data-o-baslik]').textContent = ceyrek + '. dönem ' + p.yil;
    root.querySelector('[data-o-oran]').textContent = '%' + fmt(kurum ? (kurumTuru === 'genel' ? p.kv.genel : p.kv.finans) : p.gercek);
    root.querySelector('[data-o-param]').textContent = paramNot(p);
    set('sonGun', p.sonGunler[ceyrek]);
    const ky = root.querySelector('[data-o-kayma]'); ky.textContent = p.kaymaNotlari[ceyrek] || ''; ky.hidden = !p.kaymaNotlari[ceyrek];
    const fail = (m, names) => { err.textContent = m; err.hidden = false; inv(names); clear(); };
    // Calculator::dolu ile aynı: seçilen döneme kadar herhangi bir tutar alanı doluysa doğrula (ticari boşsa "ticari kârı girin").
    let dolu = false;
    for (let c = 1; c <= ceyrek; c++) Object.keys(AL).forEach((a) => { if (!kurum && KAL.includes(a)) return; if (f.elements[a + '_' + c].value.trim() !== '') dolu = true; });
    if (!dolu) return clear();
    const n = {};
    for (let c = 1; c <= ceyrek; c++) Object.keys(AL).forEach((a) => { if (!kurum && KAL.includes(a)) return; n[a + '_' + c] = num(f.elements[a + '_' + c].value); });
    const ks = Object.keys(n);
    const bad = ks.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bad.length) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', bad);
    const neg = ks.filter((k) => n[k] !== null && n[k] < 0 && !k.startsWith('ticari_'));
    if (neg.length) return fail('Ticari kâr dışındaki tutarlar negatif olamaz; zararı ticari kâr satırına eksi işaretiyle yazın.', neg);
    const big = ks.filter((k) => n[k] !== null && Math.abs(n[k]) > 1e13);
    if (big.length) return fail('Tutar en fazla 10.000.000.000.000\u00a0TL olabilir.', big);
    const eksik = []; for (let c = 1; c <= ceyrek; c++) if (n['ticari_' + c] === null) eksik.push('ticari_' + c);
    if (eksik.length) return fail('Seçilen döneme kadar her dönem için kümülatif ticari kârı ya da zararı girin (zarar için eksi işaretiyle, ör. -250.000).', eksik);
    const uretim = []; if (kurum && p.kv.uretimHata && kurumTuru !== 'genel') for (let c = 1; c <= ceyrek; c++) if ((n['uretim_' + c] ?? 0) > 0) uretim.push('uretim_' + c);
    if (uretim.length) return fail(p.kv.uretimHata, uretim); // Kv::uretimHatasi (2027+ %30 oranlı kurumda üretim kazancı)
    const donemler = {};
    for (let c = 1; c <= ceyrek; c++) { donemler[c] = {}; Object.keys(AL).forEach((a) => { donemler[c][AL[a]] = n[a + '_' + c] ?? 0; }); }
    let r;
    try {
      r = hesapla({ mukellef: kurum ? 'kurum' : 'gercek', kurum: kurumTuru, ceyrek, halkaArz: f.halka_arz.checked, muaf: f.asgari_muaf.checked,
        zararAsgari: f.querySelector('input[type="checkbox"][name="zarar_asgari"]').checked, donemler }, p);
    } catch (x) { // yayındaki formülün doğrulaması: mesaj + formülün "alan" anahtarı
      if (window.Formul && x instanceof window.Formul.DogrulamaHatasi) return fail(x.message, x.alan ? String(x.alan).split(',') : []);
      throw x;
    }
    const s = r.son;
    ['kazanc', 'matrah', 'vergi', 'asgariMatrah', 'asgari', 'asgariFark', 'hesaplanan', 'odenecek'].forEach((k) => set(k, S(s[k])));
    set('odenecek2', S(s.odenecek)); ['indirim', 'vazgecilen', 'onceki', 'stopaj'].forEach((k) => set(k, S(s[k], true)));
    const ul = root.querySelector('[data-o-notlar]');
    ul.replaceChildren(...r.notlar.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; })); ul.hidden = r.notlar.length === 0;
    if (dokum) {
      dokum.replaceChildren(...Object.values(r.satirlar).map((x) => { const tr = document.createElement('tr');
        tr.append(td(x.donem + '. dönem (' + DON[x.donem] + ')'), td(S(x.matrah), 'r'), td(S(x.hesaplanan), 'r'), td(S(x.onceki), 'r'), td(S(x.stopaj), 'r'), td(S(x.odenecek), 'r'), td(x.sonGun, 'r')); return tr; }));
      plan.hidden = false;
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(e); });
  calc();
});
