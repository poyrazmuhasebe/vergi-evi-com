/* Konaklama Vergisi Hesaplama — app/tools/konaklama/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-konaklama]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => C.tl(n) + ' TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const CIKTI = ['oran', 'gece_sayisi', 'matrah', 'konaklama_vergisi', 'kdv', 'toplam', 'kurus_farki', 'toplam_farki'];
  const VARSAYILAN = [['2023-01-01', 2], ['2026-05-01', 1], ['2028-01-01', 2]];
  const ONCE = 'Konaklama vergisi 01.01.2023\'ten itibaren uygulanır; daha önceki bir tarih seçilemez.';
  const r2 = C.round2;
  const RE = /^(\d{4})-(\d{2})-(\d{2})$/;
  const gunNo = (s) => { const m = RE.exec(s); return m ? Date.UTC(+m[1], +m[2] - 1, +m[3]) / 86400000 : null; };
  const iso = (n) => new Date(n * 86400000).toISOString().slice(0, 10);
  const gun = (a, b) => gunNo(b) - gunNo(a);
  const gunEkle = (t, n) => iso(gunNo(t) + n);
  const tarihGecerli = (s) => { const m = RE.exec(s || ''); if (!m) return false; const y = +m[1], d = new Date(Date.UTC(y, +m[2] - 1, +m[3])); return d.getUTCFullYear() === y && d.getUTCMonth() === +m[2] - 1 && d.getUTCDate() === +m[3] && y >= 2000 && y <= 2100; };
  // Calculator::tarihce
  const tarihce = () => {
    let raw; try { raw = JSON.parse(String(C.params.konaklama_vergisi_orani_tarihcesi ?? '')); } catch (_) { return VARSAYILAN; }
    if (!Array.isArray(raw) || !raw.length) return VARSAYILAN;
    const t = [];
    for (const r of raw) {
      const sayi = typeof r?.[1] === 'number' || (typeof r?.[1] === 'string' && /^\s*[+-]?(\d+\.?\d*|\.\d+)([eE][+-]?\d+)?\s*$/.test(r[1]));
      if (!Array.isArray(r) || typeof r[0] !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(r[0]) || !sayi) return VARSAYILAN;
      t.push([r[0], Number(r[1])]);
    }
    return t;
  };
  const oranAt = (t, x) => { let o = null; for (const r of t) { if (r[0] <= x) o = r[1]; else break; } return o; };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };

  // Calculator::kod (yedek hesap)
  const kod = (g, t) => {
    const gece = g.kip === 'gece';
    if (!(g.tutar > 0 && g.tutar <= 1e12)) hata('Tutarı girin; 0\'dan büyük olmalı.', 'tutar');
    if (!(g.kdv_orani >= 0 && g.kdv_orani <= 100)) hata('KDV oranını listeden seçin.', 'kdv');
    if (!(gece || gun(t[0][0], g.tarih) >= 0)) hata(ONCE, 'tarih');
    if (!(!gece || gun(t[0][0], g.giris) >= 0)) hata(ONCE, 'giris');
    if (!(!gece || gun(g.giris, g.cikis) >= 1)) hata('Çıkış tarihi giriş tarihinden sonra olmalı.', 'cikis');
    if (!(!gece || gun(g.giris, g.cikis) <= 366)) hata('Gece gece hesapta konaklama en fazla 366 gece olabilir.', 'cikis');
    const muaf = g.muaf === 'evet', geceSayisi = gece ? gun(g.giris, g.cikis) : 1;
    let kvToplam = 0;
    for (let i = 1; gece && i <= geceSayisi; i++) { const o = muaf ? 0 : Number(oranAt(t, gunEkle(g.giris, i - 1))); kvToplam += g.tutar * o / 100; }
    const oran = muaf ? 0 : Number(oranAt(t, gece ? g.giris : g.tarih));
    const matrahIlk = gece ? r2(g.tutar * geceSayisi) : (g.tur === 'dahil' ? r2(g.tutar / (1 + g.kdv_orani / 100 + oran / 100)) : r2(g.tutar));
    const dahil = !gece && g.tur === 'dahil';
    let matrah = matrahIlk;
    if (dahil) {
      let enIyi = null;
      for (const kayma of [0, -1, 1, -2, 2]) {
        const aday = r2(matrahIlk + kayma / 100), at = r2(aday + r2(aday * g.kdv_orani / 100) + r2(aday * oran / 100));
        const sapma = r2(g.tutar - at) < 0 ? r2(at - g.tutar) + 0.005 : r2(g.tutar - at);
        if (enIyi === null || sapma < enIyi) { enIyi = sapma; matrah = aday; }
      }
    }
    const fark = dahil ? r2(matrah - matrahIlk) + 0 : 0;
    const kv = gece ? r2(kvToplam) : r2(matrah * oran / 100), kdv = r2(matrah * g.kdv_orani / 100), toplam = r2(matrah + kdv + kv);
    return { oran, gece_sayisi: geceSayisi, matrah, konaklama_vergisi: kv, kdv, toplam, kurus_farki: fark, toplam_farki: dahil ? r2(g.tutar - toplam) + 0 : 0 };
  };

  const FR = window.Formul ? window.Formul.arac('konaklama') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'tutar').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (g, r, t) => {
    const n = [], son = g.kip === 'gece' ? gunEkle(g.cikis, -1) : g.tarih;
    if (g.muaf === 'evet') n.push('İstisna seçildi: öğrenci yurtlarında öğrencilere ve karşılıklılık şartıyla diplomatik temsilciliklere verilen hizmetlerde konaklama vergisi alınmaz.');
    else if (g.kip === 'gece') {
      const say = new Map();
      for (let i = 0; i < r.gece_sayisi; i++) { const o = C.fmt(Number(oranAt(t, gunEkle(g.giris, i)))); say.set(o, (say.get(o) || 0) + 1); }
      n.push('Gece gece döküm: ' + [...say].map(([o, k]) => k + ' gece %' + o).join(', ') + '. Oranın değiştiği konaklamada tek faturada gece bazlı ayrımın uygulaması için Gelir İdaresinin açıklamasını izleyin.');
    }
    if (g.kip === 'tek' && g.tur === 'dahil' && r.kurus_farki !== 0) n.push('Yuvarlamadan doğan ' + C.fmt(r.kurus_farki) + ' TL kuruş farkı matraha eklendi; KDV ve konaklama vergisi düzeltilmiş matrahtan hesaplandı.');
    if (g.kip === 'tek' && g.tur === 'dahil' && r.toplam_farki !== 0) n.push('Bu tutar için vergiler matrahla kuruşu kuruşuna tutan bir fatura toplamı yok; fatura toplamı girdiğiniz tutardan ' + C.fmt(Math.abs(r.toplam_farki)) + ' TL ' + (r.toplam_farki > 0 ? 'az' : 'fazla') + '.');
    if (son >= '2028-01-01') n.push('%1 indirimli oran 31.12.2027\'ye kadar geçerlidir; 2028 için yeni bir Cumhurbaşkanı Kararı çıkmazsa kanuni oran %2 uygulanır.');
    return n;
  };

  const goster = (kip) => {
    root.querySelectorAll('[data-only]').forEach((el) => { el.hidden = el.dataset.only !== kip; });
    out('tutar_etiket', kip === 'gece' ? 'Gecelik bedel (KDV hariç)' : 'Tutar');
  };
  const calc = () => {
    const kip = radio('kip') === 'gece' ? 'gece' : 'tek';
    goster(kip);
    C.clearErrors(f);
    ['matrah', 'konaklama_vergisi', 'konaklama_vergisi2', 'kdv', 'toplam', 'oran_m', 'gece_m'].forEach((k) => out(k, k.endsWith('_m') ? (k === 'gece_m' ? '' : '—') : '—'));
    notlar.replaceChildren();
    if (f.tutar.value.trim() === '') return;
    for (const k of kip === 'gece' ? ['giris', 'cikis'] : ['tarih']) if (!tarihGecerli(f[k].value.trim())) { C.markErrors(f, k, 'Tarihi geçerli biçimde seçin.'); return; }
    const t0 = kip === 'gece' ? f.giris.value.trim() : f.tarih.value.trim(), tutar = C.num(f.tutar.value), kdv = C.num(f.kdv.value);
    const kdvOk = kdv !== null && Number.isFinite(kdv) && [0, ...C.kdvOranlari()].includes(kdv);
    const g = { kip, tur: radio('tur') === 'dahil' ? 'dahil' : 'haric', tarih: t0, giris: t0, cikis: kip === 'gece' ? f.cikis.value.trim() : t0,
      tutar: typeof tutar === 'number' && Number.isFinite(tutar) && Math.abs(tutar) <= 1e18 ? tutar : -1, kdv_orani: kdvOk ? kdv : -1, muaf: f.muaf.checked ? 'evet' : 'hayir' };
    const t = tarihce();
    let r;
    try { r = formul(g) || kod(g, t); } catch (e) { C.markErrors(f, e.alan || 'tutar', e.message); return; }
    ['matrah', 'konaklama_vergisi', 'kdv', 'toplam'].forEach((k) => out(k, money(r[k])));
    out('konaklama_vergisi2', money(r.konaklama_vergisi));
    out('oran_m', kip === 'gece' && g.muaf !== 'evet' ? 'gece bazında' : C.pct(r.oran));
    out('gece_m', kip === 'gece' ? ', ' + C.fmt(r.gece_sayisi) + ' gece' : '');
    notlar.replaceChildren(...notMetin(g, r, t).map((x) => { const li = document.createElement('li'); li.textContent = x; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  goster(radio('kip') === 'gece' ? 'gece' : 'tek');
  if (f.tutar.value) calc();
})();
