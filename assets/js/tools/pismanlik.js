/* pismanlik aracı istemci hesabı — app/tools/pismanlik/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/pismanlik/Calculator.php ile birebir aynı hesap, aynı doğrulama sırası ve aynı metinler.
  const root = document.querySelector('[data-pz]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]'), wrap = document.querySelector('[data-plan-wrap]');
  let V = { rates: [], tatil: [], bayram: [], hataAlan: {}, bitis: {} };
  try { V = JSON.parse(document.getElementById('pz-veri').textContent); } catch (_) { /* boş */ }
  const rates = V.rates, tatil = new Set(V.tatil), DAY = 86400000;
  const d = (iso) => C.date(iso), fd = (dt) => C.fd(dt), iso = (dt) => dt.toISOString().slice(0, 10);
  const addDays = (dt, n) => new Date(dt.getTime() + n * DAY);
  // Gecikmezammi\Calculator::addMonths / span / oranAt
  const addMonths = (a, n) => { const y = a.getUTCFullYear(), m = a.getUTCMonth() + n; const last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return new Date(Date.UTC(y, m, Math.min(a.getUTCDate(), last))); };
  const span = (a, e) => {
    let n = (e.getUTCFullYear() - a.getUTCFullYear()) * 12 + e.getUTCMonth() - a.getUTCMonth();
    while (n > 0 && addMonths(a, n) > e) n--;
    n = Math.max(0, n);
    return [n, Math.round((e - addMonths(a, n)) / DAY)];
  };
  const oranAt = (dt) => { const s = iso(dt); let r = null; rates.forEach((x) => { if (x[0] <= s) r = +x[1]; }); return r; };
  // App\Core\Takvim::kaydir (VUK md. 18): hafta sonu ve tam gün resmî tatil → izleyen ilk iş günü.
  // Listede olmayan yıllar için Takvim::tatiller'deki sabit tam gün tatiller (bayramlar yalnız tanımlı yıllarda listede).
  const SABIT = ['01-01', '04-23', '05-01', '05-19', '07-15', '08-30', '10-29'];
  const tatilMi = (dt) => tatil.has(iso(dt)) || (SABIT.includes(iso(dt).slice(5)) && (iso(dt).slice(5) !== '07-15' || dt.getUTCFullYear() >= 2017));
  const kaydir = (dt) => { for (let i = 0; i < 30 && (dt.getUTCDay() === 0 || dt.getUTCDay() === 6 || tatilMi(dt)); i++) dt = addDays(dt, 1); return dt; };
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa dönemler, oranlar, son ödeme günü kaydırması ve toplamlar onunla — Calculator::formul
  // ile aynı girdi (oran tarihçesi + beyan yılı ve ertesi yılın tam gün tatilleri); yoksa/bozuksa aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('pismanlik') : null;
  class Hata extends Error {}
  const tatilListesi = (y) => [...new Set([y, y + 1].flatMap((yy) => V.tatil.filter((t) => t.slice(0, 4) === String(yy))
    .concat(SABIT.filter((g) => g !== '07-15' || yy >= 2017).map((g) => yy + '-' + g))))].map((t) => ({ tarih: t }));
  // Calculator::sonGunMesaji: formüldeki sabit mesaja son ödeme günü eklenir ("son gününden (GG.AA.YYYY)")
  const sonGunMesaji = (m, son) => { const k = 'son gününden', i = m.indexOf(k); return i < 0 || m.slice(i + k.length).startsWith(' (') ? m : m.slice(0, i) + k + ' (' + son + ')' + m.slice(i + k.length); };
  const formul = (mod, tutar, vade, beyan, odeme, bitis, bt) => {
    if (!FR) return null;
    let R;
    try {
      R = FR.hesapla({ mod, tutar, vade: iso(vade), beyan: beyan ? iso(beyan) : '', odeme: odeme ? iso(odeme) : '', bitis: bitis ? iso(bitis) : '',
        oranlar: rates.map((r) => ({ baslangic: String(r[0]), oran: +r[1] })), tatiller: beyan ? tatilListesi(beyan.getUTCFullYear()) : [] });
    } catch (e) {
      if (!(e instanceof window.Formul.DogrulamaHatasi)) throw e;
      const h = new Hata(e.alan === 'odeme' && beyan ? sonGunMesaji(e.message, fd(kaydir(addDays(beyan, V.odemeSuresi ?? 15)))) : e.message);
      if (e.alan) h.alanlar = String(e.alan).split(',').map((x) => x.trim());
      throw h;
    }
    const sayi = (k) => typeof R[k] === 'number';
    if (!R || !R.dokum || !Array.isArray(R.dokum.satirlar) || !['zam', 'toplamOran', 'odenecek', 'ay', 'tamAy', 'kesirGun', 'erkenAy', 'erkenOran', 'erkenZam'].every(sayi)
      || typeof R.erkenVar !== 'boolean' || typeof R.bitis !== 'string') return null;
    const rows = R.dokum.satirlar.map((x) => ({ no: x.no, baslangic: fd(d(x.donem_basi)), bitis: fd(d(x.donem_sonu)), oran: x.oran, zam: x.donem_zammi }));
    if (!rows.every((x) => typeof x.no === 'number' && typeof x.oran === 'number' && typeof x.zam === 'number')) return null;
    const s = { rows, toplamOran: R.toplamOran, zam: R.zam, odenecek: R.odenecek };
    if (mod === 'faiz') return Object.assign(s, { mod, tutar, vade: fd(vade), bitis: fd(d(R.bitis)), bitisTur: bt, ay: R.ay, tamAy: R.tamAy, kesirGun: R.kesirGun, erken: null });
    if (typeof R.sonGun !== 'string' || typeof R.sonGunAsil !== 'string') return null;
    return Object.assign(s, { mod, tutar, vade: fd(vade), beyan: fd(beyan), sonGun: fd(d(R.sonGun)), sonGunAsil: fd(d(R.sonGunAsil)), kaydi: R.sonGun !== R.sonGunAsil,
      bayramYok: !V.bayram.includes(+R.sonGunAsil.slice(0, 4)), odemeGirildi: !!odeme, bitis: fd(d(R.bitis)), ay: R.ay, tamAy: R.tamAy, kesirGun: R.kesirGun,
      erken: R.erkenVar ? { tarih: fd(d(R.erkenTarih)), ay: R.erkenAy, oran: R.erkenOran, zam: R.erkenZam } : null });
  };
  const r2 = C.round2, r6 = (n) => Math.round(n * 1e6) / 1e6, r4 = (n) => Math.round(n * 1e4) / 1e4;
  const pct = (n) => '%' + n.toLocaleString('tr-TR', { maximumFractionDigits: 4 });
  const MAX_AY = 600;
  const donemler = (tutar, vade, n) => {
    if (n > MAX_AY) throw new Hata('Süre ' + (MAX_AY / 12) + ' yılı aşamaz; tarihleri kontrol edin.');
    if (oranAt(addDays(vade, 1)) === null) throw new Hata('Oran tablosu ' + (rates.length ? fd(d(rates[0][0])) : '') + ' tarihinden başlıyor; daha eski vadeler için hesap yapılamaz.');
    const rows = []; let top = 0, satir = 0;
    for (let k = 1; k <= n; k++) {
      const bas = addDays(addMonths(vade, k - 1), 1), oran = oranAt(bas), zam = r2(tutar * oran / 100);
      top += oran; satir += zam;
      rows.push({ no: k, baslangic: fd(bas), bitis: fd(addMonths(vade, k)), oran, zam });
    }
    top = r6(top);
    const zam = r2(tutar * top / 100);
    if (rows.length) rows[n - 1].zam = r2(rows[n - 1].zam + zam - r2(satir));
    return { rows, toplamOran: r4(top), zam, odenecek: r2(tutar + zam) };
  };
  const hesapla = () => {
    const mod = (f.querySelector('[name="mod"]:checked') || {}).value || '';
    if (!['pismanlik', 'faiz'].includes(mod)) throw new Hata('Hesaplama türünü seçin: pişmanlık zammı veya gecikme faizi.');
    const tutar = C.num(f.tutar.value);
    if (tutar === null || Number.isNaN(tutar) || !(tutar >= 0.01 && tutar <= 1e13)) throw new Hata('Vergi tutarını yalnızca rakam ve ondalık için virgülle girin (ör. 100.000,00).');
    const vade = d(f.vade.value);
    if (!vade) throw new Hata('Normal vade tarihini seçin.');
    if (mod === 'pismanlik') {
      const beyan = d(f.beyan.value);
      if (!beyan) throw new Hata('Pişmanlık beyan tarihini seçin.');
      let odeme = null;
      if (f.odeme.value.trim() !== '') { odeme = d(f.odeme.value.trim()); if (!odeme) throw new Hata('Ödeme tarihi geçerli bir tarih değil; boş bırakırsanız son ödeme günü kullanılır.'); }
      const F = formul('pismanlik', tutar, vade, beyan, odeme, null, '');
      if (F) return F;
      if (!(beyan > vade)) throw new Hata('Pişmanlık beyan tarihi normal vade tarihinden sonra olmalıdır; vadesinde ödenen vergiye pişmanlık zammı uygulanmaz.');
      const asil = addDays(beyan, V.odemeSuresi ?? 15), son = kaydir(asil);
      if (odeme && odeme < beyan) throw new Hata('Ödeme tarihi pişmanlık beyan tarihinden önce olamaz.');
      if (odeme && odeme > son) throw new Hata('Ödeme tarihi pişmanlık süresinin son gününden (' + fd(son) + ') sonra olamaz. Bu sürede ödenmeyen vergi için pişmanlık hükümleri uygulanmaz; vergi ikmalen tarh edilir, gecikme faizi ve vergi ziyaı cezası (%50 oranında) uygulanır.');
      const bitis = odeme || son, [ay, gun] = span(vade, bitis), n = ay + (gun > 0 ? 1 : 0);
      const s = donemler(tutar, vade, n);
      let erken = null;
      if (n >= 2) {
        const sinir = addMonths(vade, n - 1);
        if (sinir >= beyan) { const o = r6(s.rows.slice(0, n - 1).reduce((a, x) => a + x.oran, 0)); erken = { tarih: fd(sinir), ay: n - 1, oran: r4(o), zam: r2(tutar * o / 100) }; }
      }
      return Object.assign(s, { mod, tutar, vade: fd(vade), beyan: fd(beyan), sonGun: fd(son), sonGunAsil: fd(asil), kaydi: iso(asil) !== iso(son),
        bayramYok: !V.bayram.includes(asil.getUTCFullYear()), odemeGirildi: !!odeme, bitis: fd(bitis), ay: n, tamAy: ay, kesirGun: gun, erken });
    }
    const bt = (f.querySelector('[name="bitistur"]:checked') || {}).value || '';
    if (!V.bitis[bt]) throw new Hata('Bitiş tarihi türünü seçin (tahakkuk, yargı kararı veya vazgeçme).');
    const bitis = d(f.bitis.value);
    if (!bitis) throw new Hata('Bitiş tarihini seçin.');
    const F = formul('faiz', tutar, vade, null, null, bitis, bt);
    if (F) return F;
    if (!(bitis > vade)) throw new Hata('Bitiş tarihi normal vade tarihinden sonra olmalıdır.');
    const [ay, gun] = span(vade, bitis);
    return Object.assign(donemler(tutar, vade, ay), { mod, tutar, vade: fd(vade), bitis: fd(bitis), bitisTur: bt, ay, tamAy: ay, kesirGun: gun, erken: null });
  };
  // Calculator::sureMetni / notlar
  const sureMetni = (s) => s.kesirGun === 0 ? s.ay + ' ay' : (s.mod === 'pismanlik' ? s.ay + ' ay (' + (s.tamAy > 0 ? s.tamAy + ' ay ' : '') + s.kesirGun + ' gün; ay kesri tam ay sayılır)' : s.ay + ' ay (' + s.kesirGun + ' günlük ay kesri dikkate alınmaz)');
  const notlar = (s) => {
    const out = [];
    if (s.mod === 'pismanlik') {
      if (s.erken) out.push(['info', 'Ödemeyi ' + s.erken.tarih + ' tarihine kadar yaparsanız süre ' + s.erken.ay + ' ay sayılır: pişmanlık zammı ' + pct(s.erken.oran) + ' = ' + C.tl(s.erken.zam) + '\u00a0TL.']);
      if (!s.odemeGirildi) out.push(['info', 'Ödeme tarihi girilmediği için hesap, ' + (V.odemeSuresi ?? 15) + ' günlük ödeme süresinin son günü (' + s.sonGun + ') esas alınarak yapıldı.']);
      if (s.kaydi) out.push(['info', 'Beyanı izleyen ' + (V.odemeSuresi ?? 15) + '. gün (' + s.sonGunAsil + ') hafta sonu ya da resmî tatile denk geldiği için süre ilk iş günü olan ' + s.sonGun + ' tarihine uzar (VUK md. 18).']);
      if (s.bayramYok) out.push(['warning', s.sonGunAsil.slice(6, 10) + ' yılının Ramazan ve Kurban Bayramı tarihleri sitedeki tatil tablosunda yok; son gün bayram tatiline denk geliyorsa izleyen ilk iş gününe uzar, bunu ayrıca kontrol edin.']);
    } else if (s.ay === 0) out.push(['info', 'Süre bir aydan kısa; gecikme faizinde ay kesirleri dikkate alınmadığından faiz hesaplanmaz.']);
    return out;
  };
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const q = (sel) => root.querySelector(sel);
  // Mod: alan görünürlüğü, düğme ve başlık metinleri.
  const modSync = () => {
    const mod = (f.querySelector('[name="mod"]:checked') || {}).value === 'faiz' ? 'faiz' : 'pismanlik';
    f.querySelectorAll('[data-only]').forEach((el) => { el.hidden = el.dataset.only !== mod; });
    f.querySelector('[data-btn]').textContent = mod === 'faiz' ? 'Gecikme faizini hesapla' : 'Pişmanlık zammını hesapla';
    q('[data-o-baslik]').textContent = mod === 'faiz' ? 'Gecikme faizi' : 'Pişmanlık zammı';
    q('[data-o-kisa]').textContent = mod === 'faiz' ? 'faiz' : 'zam';
    q('[data-o-bitislbl]').textContent = mod === 'faiz' ? 'Bitiş tarihi' : 'Hesaplanan ödeme günü';
    q('[data-o-sonrow]').hidden = mod === 'faiz';
    const bt = (f.querySelector('[name="bitistur"]:checked') || {}).value;
    if (V.bitis[bt]) q('[data-bitis-lbl]').textContent = V.bitis[bt][1];
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #pismanlik-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('pismanlik-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['pismanlik-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const alan = (n) => f.querySelector('[data-grp="' + n + '"]') || f.elements[n];
  const hataAlan = (m) => { for (const k of Object.keys(V.hataAlan)) if (m.startsWith(k)) return V.hataAlan[k]; return []; };
  let last = null;
  const reset = () => {
    last = null;
    root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; });
    q('[data-o-notlar]').replaceChildren(); body.replaceChildren(); foot.replaceChildren(); wrap.hidden = true;
  };
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    modSync();
    err.hidden = true; root.querySelectorAll('[data-ssr-err]').forEach((el) => { el.hidden = true; }); f.removeAttribute('aria-describedby'); valid();
    if (C.num(f.tutar.value) === null) return reset();
    let s;
    try { s = hesapla(); } catch (e) {
      if (!(e instanceof Hata)) throw e;
      reset(); err.textContent = e.message; err.hidden = false; (e.alanlar || hataAlan(e.message)).forEach((n) => inv(alan(n)));
      return;
    }
    out('zam', C.tl(s.zam) + '\u00a0TL'); out('tutar', C.tl(s.tutar) + '\u00a0TL'); out('vade', s.vade);
    out('sonGun', s.mod === 'pismanlik' ? s.sonGun : '—'); out('bitis', s.bitis); out('sure', sureMetni(s));
    out('toplamOran', pct(s.toplamOran)); out('odenecek', C.tl(s.odenecek) + '\u00a0TL');
    q('[data-o-notlar]').replaceChildren(...notlar(s).map(([t, m]) => { const el = document.createElement('div'); el.className = 'alert alert-' + t; el.textContent = m; return el; }));
    body.replaceChildren(...s.rows.map((x) => { const tr = document.createElement('tr'); tr.append(C.td(String(x.no), 'r'), C.td(x.baslangic), C.td(x.bitis), C.td(pct(x.oran), 'r'), C.td(C.tl(x.zam), 'r')); return tr; }));
    foot.replaceChildren();
    if (s.rows.length) { const ft = document.createElement('tr'); ft.className = 'total'; const c = C.td('Toplam'); c.colSpan = 3; ft.append(c, C.td(pct(s.toplamOran), 'r'), C.td(C.tl(s.zam), 'r')); foot.append(ft); }
    wrap.hidden = s.rows.length === 0;
    last = s;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv(last.mod === 'faiz' ? 'gecikme-faizi-dokumu.csv' : 'pismanlik-zammi-dokumu.csv', [['Dönem', 'Başlangıç', 'Bitiş', 'Aylık oran', 'Tutar'], ...last.rows.map((x) => [x.no, x.baslangic, x.bitis, pct(x.oran), C.tl(x.zam)]), ['Toplam', '', '', pct(last.toplamOran), C.tl(last.zam)]]);
  });
  modSync();
  if (f.tutar.value) calc();
});
