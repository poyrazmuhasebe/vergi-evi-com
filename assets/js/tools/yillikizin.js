/* yillikizin aracı istemci hesabı — app/tools/yillikizin/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="yillikizin-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('yillikizin-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/yillikizin/Calculator.php (ve kullandığı Ihbar::sure/addMonths, Isgunu::tatiller, Kidem izin ücreti) ile birebir aynı kurallar.
  const C = window.Calc; const root = document.querySelector('[data-yillikizin]'); if (!root || !C) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), msgBox = root.querySelector('[data-o-msg]');
  let B = {}; try { B = JSON.parse(document.getElementById('yillikizin-bayramlar').textContent || '{}') || {}; } catch (_) { B = {}; }
  const HM = J.HM;
  const ISL = J.ISL, BTN = J.BTN, BAS = J.BAS;
  const AZAMI_YIL = J.AZAMI_YIL, AZAMI_GUN = J.AZAMI_GUN;
  const GUN = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const T = (n) => C.tl(n) + '\u00a0TL', M = (n) => '−' + T(n);
  const G = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  // Tarihler: UTC gün numarası (1900–2100), Calculator::tarih ile aynı.
  const RE = /^(\d{4})-(\d{2})-(\d{2})$/;
  const dnum = (s) => { const m = RE.exec(String(s || '').trim()); if (!m) return null; const y = +m[1], mo = +m[2], g = +m[3], d = new Date(Date.UTC(y, mo - 1, g)); if (d.getUTCFullYear() !== y || d.getUTCMonth() !== mo - 1 || d.getUTCDate() !== g || y < 1900 || y > 2100) return null; return Date.UTC(y, mo - 1, g) / 864e5; };
  const dt = (n) => new Date(n * 864e5), iso = (n) => dt(n).toISOString().slice(0, 10);
  const fdD = (d) => { const s = d.toISOString().slice(0, 10); return s.slice(8, 10) + '.' + s.slice(5, 7) + '.' + s.slice(0, 4); };
  const fd = (n) => fdD(dt(n));
  const dow = (n) => ((dt(n).getUTCDay() + 6) % 7) + 1;
  // Ihbar\Calculator::addMonths ve ::sure
  const addMonths = (d, n) => { const y = d.getUTCFullYear(), m = d.getUTCMonth() + n; const last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return new Date(Date.UTC(y, m, Math.min(d.getUTCDate(), last))); };
  const sure = (g, c) => {
    const son = new Date(c.getTime() + 864e5);
    let k = (son.getUTCFullYear() - g.getUTCFullYear()) * 12 + son.getUTCMonth() - g.getUTCMonth();
    while (k > 0 && addMonths(g, k) > son) k--;
    return { yil: Math.floor(k / 12), ay: k % 12, gun: Math.round((son - addMonths(g, k)) / 864e5), aylar: k };
  };
  const kademe = (n) => n <= 5 ? 14 : n < 15 ? 20 : 26;
  const yas = (b, t) => { let y = t.getUTCFullYear() - b.getUTCFullYear(); const tm = t.getUTCMonth(), bm = b.getUTCMonth(); if (tm < bm || (tm === bm && t.getUTCDate() < b.getUTCDate())) y--; return y; };
  const yilGunu = (n, ys, ya) => {
    let gun = kademe(n), neden = n <= 5 ? '1–5 yıl' : n < 15 ? '5–15 yıl' : '15 yıl ve üstü';
    if (ys !== null && (ys <= 18 || ys >= 50) && gun < 20) { gun = 20; neden += ys <= 18 ? ', 18 yaş ve altı (en az 20)' : ', 50 yaş ve üstü (en az 20)'; }
    if (ya) { gun += 4; neden += ', yer altı +4'; }
    return { gun, neden };
  };
  const fail = (m) => { throw new Error(m); };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/yillikizin/formul.json); yoksa ya da hata verirse aşağıdaki yedek hesap.
  // Doğrulama hatası (Formul.DogrulamaHatasi, e.alan) olduğu gibi fırlar; formül kusurunda null.
  const FR = window.Formul ? window.Formul.arac('yillikizin') : null, YER = '2000-01-01';
  const num = (v) => typeof v === 'number', trT = (v) => (typeof v === 'string' && dnum(v) !== null ? fd(dnum(v)) : null);
  const formul = (g) => (FR ? FR.hesapla(Object.assign({ islem: 'hak', giris: YER, hesap: YER, dogum_var: 0, dogum: YER, yeralti: 0, kullanilan_var: 0, kullanilan: 0,
    bas: YER, gun: 1, calisma: 5, cumartesi: 0, tatiller: [] }, g), {}) : null);
  const formulHak = (gN, hN, dN, ya, kul) => {
    const R = formul({ islem: 'hak', giris: iso(gN), hesap: iso(hN), dogum_var: dN === null ? 0 : 1, dogum: dN === null ? YER : iso(dN), yeralti: ya ? 1 : 0,
      kullanilan_var: kul === null ? 0 : 1, kullanilan: kul === null ? 0 : kul });
    if (!R || !(R.yillar instanceof window.Formul.Plan) || !['sureYil', 'sureAy', 'sureGun', 'sureAylar', 'toplam', 'buYil', 'buYilGun'].every((k) => num(R[k]))
      || trT(R.buYilSon) === null || typeof R.doldu !== 'boolean') return null;
    const yillar = R.yillar.satirlar.map((r) => Object.assign({ n: r.n, bas: trT(r.yil_bas), son: trT(r.yil_son), yas: r.yas }, { gun: r.izin, neden: yilGunu(r.n, r.yas, ya).neden }));
    if (!yillar.every((r) => r.bas && r.son && num(r.gun))) return null;
    const sonraki = R.sonrakiYil === null ? null : { n: R.sonrakiYil, gun: R.sonrakiGun, bas: trT(R.sonrakiBas), son: trT(R.sonrakiSon) };
    return { sure: { yil: R.sureYil, ay: R.sureAy, gun: R.sureGun, aylar: R.sureAylar }, tamYil: R.sureYil, yillar, toplam: R.toplam, kullanilan: kul, kalan: R.kalan,
      buYil: { n: R.buYil, gun: R.buYilGun, son: trT(R.buYilSon), neden: yilGunu(R.buYil, R.buYilYas, ya).neden }, sonraki, yasKurali: dN !== null };
  };
  const hak = (gN, hN, dN, ya, kul) => {
    const fs = formulHak(gN, hN, dN, ya, kul);
    if (fs) return fs;
    if (FR && FR.sunucuda) return null; // süre sınırı aşıldı: canlı hesap bırakılır, form sunucuya gider
    if (hN < gN) fail('Hesap tarihi işe giriş tarihinden önce olamaz.');
    if (dN !== null && dN >= gN) fail('Doğum tarihi işe giriş tarihinden önce olmalıdır.');
    if (kul !== null && !(Number.isFinite(kul) && kul >= 0 && kul <= 10000)) fail('Kullanılan izin günü 0 ile 10.000 arasında olmalıdır.');
    const g = dt(gN), dg = dN === null ? null : dt(dN), s = sure(g, dt(hN));
    if (s.yil > AZAMI_YIL) fail('Hizmet süresi en fazla ' + AZAMI_YIL + ' yıl olabilir.');
    const yil = (n) => { const bas = addMonths(g, 12 * (n - 1)), son = new Date(addMonths(g, 12 * n).getTime() - 864e5), ys = dg ? yas(dg, son) : null; return Object.assign({ n, bas: fdD(bas), son: fdD(son), yas: ys }, yilGunu(n, ys, ya)); };
    const yillar = []; let toplam = 0;
    for (let n = 1; n <= s.yil; n++) { const r = yil(n); yillar.push(r); toplam += r.gun; }
    const doldu = s.yil >= 1 && s.ay === 0 && s.gun === 0, m = doldu ? s.yil : s.yil + 1, by = yil(m);
    let sonraki = null;
    for (let n = m + 1; n <= m + AZAMI_YIL; n++) { const r = yil(n); if (r.gun !== by.gun) { sonraki = { n, gun: r.gun, bas: r.bas, son: r.son }; break; } }
    return { sure: s, tamYil: s.yil, yillar, toplam, kullanilan: kul, kalan: kul === null ? null : toplam - kul, buYil: { n: m, gun: by.gun, son: by.son, neden: by.neden }, sonraki, yasKurali: dg !== null };
  };
  // Isgunu\Calculator::tatiller
  const tatillerYil = (yil) => {
    const t = {}, y = String(yil).padStart(4, '0');
    const ekle = (d, ad, v) => { t[d] = t[d] ? [t[d][0] + ' / ' + ad, Math.min(t[d][1], v)] : [ad, v]; };
    ekle(y + '-01-01', 'Yılbaşı', 0); ekle(y + '-04-23', 'Ulusal Egemenlik ve Çocuk Bayramı', 0); ekle(y + '-05-01', 'Emek ve Dayanışma Günü', 0);
    ekle(y + '-05-19', 'Atatürk\'ü Anma, Gençlik ve Spor Bayramı', 0);
    if (yil >= 2017) ekle(y + '-07-15', 'Demokrasi ve Millî Birlik Günü', 0);
    ekle(y + '-08-30', 'Zafer Bayramı', 0); ekle(y + '-10-28', 'Cumhuriyet Bayramı arifesi (öğleden sonra)', 0.5); ekle(y + '-10-29', 'Cumhuriyet Bayramı', 0);
    const b = B[yil] || {};
    [['ramazan', 'Ramazan Bayramı', 3], ['kurban', 'Kurban Bayramı', 4]].forEach(([k, ad, sr]) => {
      const ilk = dnum(b[k]); if (ilk === null) return;
      ekle(iso(ilk - 1), ad + ' arifesi (öğleden sonra)', 0.5);
      for (let i = 0; i < sr; i++) ekle(iso(ilk + i), ad + ' ' + (i + 1) + '. gün', 0);
    });
    return t;
  };
  const formulPlan = (bas, gun, calisma, cmtSecim) => {
    if (!FR) return null;
    const y0 = +iso(bas).slice(0, 4), Y = { [y0]: tatillerYil(y0), [y0 + 1]: tatillerYil(y0 + 1) }, lst = [];
    [y0, y0 + 1].forEach((y) => Object.keys(Y[y]).sort().forEach((t) => lst.push({ tarih: t, deger: Y[y][t][1] })));
    const R = formul({ islem: 'plan', bas: iso(bas), gun, calisma, cumartesi: cmtSecim ? 1 : 0, tatiller: lst });
    if (!R || !(R.izinGunleri instanceof window.Formul.Plan) || !(R.donusGunleri instanceof window.Formul.Plan) || !['takvim', 'pazar', 'cumartesi', 'tatil'].every((k) => num(R[k]))
      || dnum(R.fiiliBas) === null || dnum(R.bitis) === null || dnum(R.donus) === null) return null;
    const ad = (t) => (Y[+t.slice(0, 4)] || {})[t], liste = [];
    R.izinGunleri.satirlar.forEach((r) => {
      if (!(r.tatil >= 0) || !ad(r.tarih)) return;
      const n = dnum(r.tarih), etki = ['İzin günü sayıldı (yarım gün tatil)', 'Hafta tatiline denk geliyor', 'Cumartesiye denk geliyor', 'İzinden sayılmadı, izin uzadı'][r.atlanan] || '';
      liste.push([fd(n), GUN[dow(n)], ad(r.tarih)[0], r.sayilan === 0 && r.atlanan !== 0 ? 'İzin başlamadan önce' : etki]);
    });
    R.donusGunleri.satirlar.forEach((r) => {
      if (!(r.tatil >= 0) || !ad(r.tarih)) return;
      const n = dnum(r.tarih);
      liste.push([fd(n), GUN[dow(n)], ad(r.tarih)[0], r.calisilir ? 'İşe dönüş günü (yarım gün tatil)' : 'İzin bitiminden sonra; işe dönüş ertelendi']);
    });
    const d = dnum(R.donus), eksik = [];
    for (let y = y0; y <= +iso(d).slice(0, 4); y++) if (!(B[y] && B[y].ramazan && B[y].kurban)) eksik.push(y);
    return { fiiliBas: fd(dnum(R.fiiliBas)), bitis: fd(dnum(R.bitis)), donus: fd(d), donusGun: GUN[dow(d)], takvim: R.takvim, pazar: R.pazar, cumartesi: R.cumartesi, tatil: R.tatil,
      liste, eksikYillar: eksik };
  };
  const plan = (bas, gun, calisma, cmtSecim) => {
    const fs = formulPlan(bas, gun, calisma, cmtSecim);
    if (fs) return fs;
    if (FR && FR.sunucuda) return null;
    if (gun < 1 || gun > AZAMI_GUN) fail('İzin gün sayısı 1 ile ' + AZAMI_GUN + ' arasında tam sayı olmalıdır.');
    const Y = {}, tatil = (n) => { const s = iso(n), y = +s.slice(0, 4); if (!Y[y]) Y[y] = tatillerYil(y); return Y[y][s] || null; };
    const cmtSay = calisma === 6 || cmtSecim;
    let say = 0, fb = null, bit = null, pazar = 0, cmt = 0, tg = 0, g = bas; const liste = [];
    for (; say < gun; g++) {
      const w = dow(g), h = tatil(g); let etki, ok, tur = '';
      if (w === 7) { etki = 'Hafta tatiline denk geliyor'; ok = false; tur = 'pazar'; }
      else if (w === 6 && !cmtSay) { etki = 'Cumartesiye denk geliyor'; ok = false; tur = 'cmt'; }
      else if (h && h[1] < 0.5) { etki = 'İzinden sayılmadı, izin uzadı'; ok = false; tur = 'tatil'; }
      else { etki = 'İzin günü sayıldı (yarım gün tatil)'; ok = true; }
      if (ok) { say++; if (fb === null) fb = g; bit = g; }
      else if (fb !== null) { if (tur === 'pazar') pazar++; else if (tur === 'cmt') cmt++; else tg++; }
      if (h) liste.push([fd(g), GUN[w], h[0], fb === null && !ok ? 'İzin başlamadan önce' : etki]);
    }
    let d = bit + 1;
    for (let i = 0; i < 30; i++, d++) {
      const w = dow(d), h = tatil(d), cal = w !== 7 && !(w === 6 && calisma === 5) && !(h && h[1] < 0.5);
      if (h) liste.push([fd(d), GUN[w], h[0], cal ? 'İşe dönüş günü (yarım gün tatil)' : 'İzin bitiminden sonra; işe dönüş ertelendi']);
      if (cal) break;
    }
    const eksik = [];
    for (let y = +iso(bas).slice(0, 4); y <= +iso(d).slice(0, 4); y++) if (!(B[y] && B[y].ramazan && B[y].kurban)) eksik.push(y);
    return { fiiliBas: fd(fb), bitis: fd(bit), donus: fd(d), donusGun: GUN[dow(d)], takvim: bit - fb + 1, pazar, cumartesi: cmt, tatil: tg, liste, eksikYillar: eksik };
  };
  // Kidem\Calculator::hesapla izin ücreti kalemi (ihbar yok, ek ödeme yok).
  const ucret = (brut, gun, kum, sgkAy, sgkGun) => {
    if (brut > 0 && !(gun > 0)) fail('Kullanılmayan izin gününü girin (0\'dan büyük olmalı).');
    if (!(brut > 0) || brut > 1e9) fail('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
    if (gun < 0 || gun > 365) fail('Kullanılmamış izin günü 0 ile 365 arasında olmalıdır.');
    if (kum < 0 || kum > 1e11) fail('Kümülatif gelir vergisi matrahı 0 veya pozitif olmalıdır.');
    if (sgkAy < 0 || sgkAy > 1e9) fail('Çıkış ayının SGK matrahı 0 veya pozitif olmalıdır.');
    if (!(sgkGun >= 0 && sgkGun <= 30) || Math.floor(sgkGun) !== sgkGun) fail('Çıkış ayının prim günü 0 ile 30 arasında tam sayı olmalıdır.');
    const zBrut = C.round2(brut / 30 * gun), sgkTavan = C.f('asgari_ucret_brut') * C.f('sgk_tavan_katsayi');
    const sgkSinir = C.round2(sgkTavan / 30 * sgkGun); // 5510 md. 82: prim günü × günlük üst sınır
    const sgkMatrah = C.round2(Math.min(zBrut, Math.max(0, sgkSinir - sgkAy)));
    const sgk = C.round2(sgkMatrah * (C.f('sgk_isci_orani') + C.f('issizlik_isci_orani')) / 100);
    const matrah = C.round2(zBrut - sgk);
    const gv = C.round2(C.incomeTaxCumulative(kum, Math.max(0, matrah), 'ucret')), damga = C.round2(C.stampOnWage(zBrut));
    return { gun, brut: zBrut, sgkTavan: C.round2(sgkTavan), sgkGun, sgkSinir, sgkMatrah, sgkTavanUygulandi: sgkMatrah < zBrut, sgk, matrah, gv, damga, net: C.round2(zBrut - sgk - gv - damga), gunluk: C.round2(brut / 30) };
  };
  // Calculator::hesapGirdi ile aynı okuma ve doğrulama sırası.
  const sayi = (v, m) => { const n = C.num(v); if (n !== null && !Number.isFinite(n)) fail(m); return n; };
  const hesapla = (islem) => {
    if (islem === 'hak') {
      const g = dnum(f.giris.value); if (g === null) fail('İşe giriş tarihini seçin.');
      const h = dnum(f.hesap.value); if (h === null) fail('Hesap tarihini seçin.');
      let dg = null; if (f.dogum.value.trim() !== '') { dg = dnum(f.dogum.value); if (dg === null) fail('Doğum tarihini geçerli biçimde seçin ya da boş bırakın.'); }
      const kul = sayi(f.kullanilan.value, 'Kullanılan izin gününü yalnızca rakamla girin (ör. 14 ya da 2,5).');
      return hak(g, h, dg, f.yeralti.checked, kul);
    }
    if (islem === 'plan') {
      const b = dnum(f.bas.value); if (b === null) fail('İzin başlangıç tarihini seçin.');
      const gs = f.gun.value.trim(); if (!/^\d{1,3}$/.test(gs)) fail('İzin gün sayısı 1 ile ' + AZAMI_GUN + ' arasında tam sayı olmalıdır.');
      const cal = f.calisma.value; if (cal !== '5' && cal !== '6') fail('Haftalık çalışma gününü seçin: 6 gün ya da 5 gün.');
      return plan(b, +gs, +cal, f.cumartesi.checked);
    }
    if (islem === 'ucret') {
      const brut = sayi(f.brut.value, 'Aylık brüt ücreti yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
      const gun = sayi(f.izinGun.value, 'Kullanılmayan izin gününü yalnızca rakamla girin (ör. 12 ya da 12,5).');
      const kum = sayi(f.kum.value, 'Kümülatif GV matrahını yalnızca rakam ve ondalık için virgülle girin (ör. 344.250,00).');
      const sgkAy = sayi(f.sgkAy.value, 'Çıkış ayının SGK matrahını yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
      const sgkGun = sayi(f.sgkGun.value, 'Çıkış ayının prim gününü yalnızca rakamla girin (ör. 30).');
      if (brut === null || !(brut > 0)) fail('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
      if (gun === null) fail('Kullanılmayan izin gününü girin (0\'dan büyük olmalı).');
      return ucret(brut, gun, kum ?? 0, sgkAy ?? 0, sgkGun ?? 30);
    }
    fail('Hesap türünü seçin: hak edilen izin, izin planı ya da kullanılmayan izin ücreti.');
  };
  // Hatalı alanı işaretle / temizle (Calculator::HATA_MAP; aria-describedby → #yillikizin-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('yillikizin-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['yillikizin-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const fld = (n) => { const x = f.elements[n]; return x instanceof RadioNodeList ? (x[0] && (x[0].closest('[role="radiogroup"]') || x[0])) : x; };
  const mark = (m) => { const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].forEach((n) => inv(fld(n))); };
  const body = (sel, rows) => { const tb = document.querySelector(sel); tb.replaceChildren(...rows.map((r) => { const tr = document.createElement('tr'); r.forEach((c, i) => tr.append(C.td(c, Array.isArray(r.r) && r.r.includes(i) ? 'r' : ''))); return tr; })); };
  const wrap = (m, show) => { const w = document.querySelector('[data-wrap="' + m + '"]'); if (w) w.hidden = !show; };
  const msgs = (list) => { msgBox.replaceChildren(...list.map((m) => { const p = document.createElement('p'); p.className = 'mb-0'; p.textContent = m; return p; })); msgBox.hidden = list.length === 0; };
  const islemi = () => (ISL.includes(f.islem.value) ? f.islem.value : 'hak');
  const goster = (islem) => {
    root.querySelectorAll('[data-mode]').forEach((el) => { el.hidden = el.dataset.mode !== islem; });
    root.querySelectorAll('[data-res]').forEach((el) => { el.hidden = el.dataset.res !== islem; });
    ['hak', 'plan'].forEach((m) => { if (m !== islem) wrap(m, false); });
    root.querySelector('[data-btn]').textContent = BTN[islem];
    root.querySelector('[data-copy-table]').setAttribute('data-copy-table', '#yi-' + islem);
    f.cumartesi.disabled = f.calisma.value === '6';
  };
  const temizle = (islem) => {
    root.querySelectorAll('[data-res="' + islem + '"] [data-o]').forEach((el) => { el.textContent = '—'; });
    out('baslik', BAS[islem]); out('ana', '—'); msgs([]); wrap('hak', false); wrap('plan', false);
  };
  const bos = (islem) => islem === 'hak' ? f.giris.value.trim() === '' : islem === 'plan' ? (f.bas.value.trim() === '' || f.gun.value.trim() === '') : (f.brut.value.trim() === '' || f.izinGun.value.trim() === '');
  const calc = (gonder) => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: form sunucuya gönderilir (formul.js)
    const islem = islemi(); goster(islem);
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-err-ssr]'); if (ssr) { ssr.remove(); f.removeAttribute('aria-describedby'); }
    if (!gonder && bos(islem)) return temizle(islem);
    let s;
    try { s = hesapla(islem); } catch (e) { temizle(islem); err.textContent = e.message; err.hidden = false; if (e.alan && islem !== 'ucret') String(e.alan).split(',').forEach((n) => inv(fld(n))); else mark(e.message); return; }
    if (!s) return; // formül süre sınırını aştı: sonuç sunucudan gelir
    const L = [];
    if (islem === 'hak') {
      out('sure', s.sure.yil + ' yıl ' + s.sure.ay + ' ay ' + s.sure.gun + ' gün'); out('buYil', s.buYil.gun + ' gün (' + s.buYil.n + '. hizmet yılı)'); out('buYilSon', s.buYil.son);
      out('sonraki', s.sonraki === null ? 'Yok (süre artık değişmiyor)' : s.sonraki.gun + ' gün: ' + s.sonraki.n + '. hizmet yılı (' + s.sonraki.bas + ' – ' + s.sonraki.son + ')');
      out('tamYil', String(s.tamYil)); out('toplam', G(s.toplam) + ' gün');
      out('kullanilan', s.kullanilan === null ? '—' : G(s.kullanilan) + ' gün'); out('kalan', s.kalan === null ? '—' : G(s.kalan) + ' gün');
      out('baslik', s.kalan === null ? BAS.hak : 'Kalan izin'); out('ana', G(s.kalan === null ? s.toplam : s.kalan) + ' gün');
      body('[data-yillar]', s.yillar.map((r) => Object.assign([String(r.n), r.bas + ' – ' + r.son, r.yas === null ? '—' : String(r.yas), r.gun + ' gün', r.neden], { r: [3] })));
      wrap('hak', s.yillar.length > 0);
      if (s.tamYil === 0) L.push('Henüz yıllık izin hakkı doğmadı; ilk izin hakkı 1. hizmet yılının dolduğu ' + s.buYil.son + ' tarihinde doğar.');
      if (!s.yasKurali) L.push('Doğum tarihi girilmediği için 18 yaş ve altı ile 50 yaş ve üstü işçiler için en az 20 gün kuralı uygulanmadı.');
      if (s.kalan !== null && s.kalan < 0) L.push('Kullanılan izin, hak edilen toplamı ' + G(-s.kalan) + ' gün aşıyor (hak doğmadan kullanılan izin).');
    } else if (islem === 'plan') {
      out('fiiliBas', s.fiiliBas); out('bitis', s.bitis); out('donus', s.donus + ' ' + s.donusGun); out('takvim', s.takvim + ' gün');
      out('pazar', String(s.pazar)); out('cumartesi', String(s.cumartesi)); out('tatil', String(s.tatil));
      out('baslik', BAS.plan); out('ana', s.donus);
      body('[data-tatiller]', s.liste); wrap('plan', s.liste.length > 0);
      if (s.eksikYillar.length) L.push(s.eksikYillar.join(', ') + ' yılı için dinî bayram tarihleri tanımlı değil; bu yıllarda yalnızca sabit tarihli tatiller dikkate alındı.');
    } else {
      out('gunluk', T(s.gunluk)); out('ucBrut', T(s.brut)); out('ucSgk', M(s.sgk)); out('ucMatrah', T(s.matrah)); out('ucGv', M(s.gv)); out('ucDamga', M(s.damga)); out('ucNet', T(s.net));
      out('baslik', BAS.ucret); out('ana', T(s.net));
      // Kidem\Calculator::sgkSinirMesaji ile aynı metin
      if (s.sgkTavanUygulandi) L.push('İzin ücretinin SGK matrahı çıkış ayının prim günü sınırıyla (' + Math.trunc(s.sgkGun) + ' gün × günlük üst sınır = ' + C.tl(s.sgkSinir) + '\u00a0TL; ayın diğer SGK matrahı düşülür) sınırlandı; SGK kesintisi ' + C.tl(s.sgkMatrah) + '\u00a0TL üzerinden hesaplandı.');
    }
    msgs(L);
  };
  f.addEventListener('input', () => calc(false)); f.addEventListener('change', () => calc(false));
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  if (root.querySelector('[data-err-ssr]')) goster(islemi()); else calc(false);
});
