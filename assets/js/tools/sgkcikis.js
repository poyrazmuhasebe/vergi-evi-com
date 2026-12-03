/* sgkcikis aracı istemci araması — app/tools/sgkcikis/views/index.php (scripts bölümü, defer; önce assets/js/textmatch.js).
   Arama ortak çekirdekle (window.TextMatch) ve sunucudakiyle (App\Tools\Sgkcikis\Kodlar::ara) aynı kuralla yapılır: alanlar ve
   eş anlamlılar #sc-veri JSON bloğundan gelir (tek kaynak Kodlar::esAnlam() ← app/data/es_anlamlilar.php / Kodlar::alanlar); sayısal kural Kodlar::sayisal
   ile aynıdır (bir-iki haneli sayı tam kod: "15" yalnız 15, "4" = 04). Rakam içeren çok parçalı sorgu bir dayanakta sözcük
   dizisi olarak geçiyorsa yalnız o kodlar döner (data-dk; Kodlar::dayanakSorgusu). Vurgu DOM güvenli (TextMatch.highlightNode). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-sgkcikis]'); if (!root) return;
  const TM = window.TextMatch, veriEl = document.getElementById('sc-veri');
  if (!TM || !veriEl) return;
  let veri;
  try { veri = JSON.parse(veriEl.textContent); } catch (_) { return; }
  const f = root.querySelector('form'), liste = root.querySelector('#sc-liste');
  const sayi = root.querySelector('[data-o="sayi"]'), bos = root.querySelector('[data-o="bos"]'), oneriEl = root.querySelector('[data-o="oneri"]');
  const etkiAlan = root.querySelector('.sc-etki');
  const byKod = new Map(Array.from(liste.children).map((li) => [li.dataset.kod, li]));
  const rows = veri.rows.filter((r) => byKod.has(r.k)).map((r) => {
    const li = byKod.get(r.k);
    return { k: r.k, f: r.f, li, d: li.dataset, kodEl: li.querySelector('.sc-kod'), metin: Array.from(li.querySelectorAll('[data-v]:not(.sc-kod)')) };
  });
  // Öneri sözlüğü Kodlar::sozluk (başlık, açıklama, eş anlamlılar); arama sözcükleri yalnız bilinen (Kodlar::bilinenler)
  const sozluk = rows.map((r) => r.f[1][0] + ' ' + r.f[2][0]).concat(veri.syn.flat());
  const bilinen = rows.map((r) => r.f[3][0]);
  const MAP = { 'ç': 'c', 'ğ': 'g', 'ı': 'i', 'ö': 'o', 'ş': 's', 'ü': 'u', 'â': 'a', 'î': 'i', 'û': 'u' };
  const norm = (s) => s.replace(/İ/g, 'i').replace(/I/g, 'ı').replace(/[ÂÎÛ]/g, (c) => c.toLowerCase())
    .toLocaleLowerCase('tr-TR').replace(/i̇/g, 'i').replace(/[çğıöşüâîû]/g, (c) => MAP[c])
    .replace(/[^a-z0-9]+/g, ' ').trim();
  const parcalar = (q) => { const n = norm(Array.from(q).slice(0, 80).join('')); return n === '' ? [] : n.split(' '); };
  const dayanakSorgusu = (p) => { const b = ' ' + p.join(' ') + ' '; return p.length > 1 && /\d/.test(b) ? b : null; };
  // Seçenekler Kodlar::istemciSecenekleri()'nden (generic, maxQuery); sayısal kural Kodlar::sayisal ile aynı
  const secenekler = (tek) => Object.assign({}, veri.opts || {}, {
    numeric: (t, raw, fi) => (fi === 0 ? t.length <= 2 && Number(t) === Number(raw) : (tek && t.length <= 2 ? false : null)),
  });
  const duz = (el) => el.replaceChildren(document.createTextNode(el.textContent));

  const oneriGoster = (s) => {
    if (!s) { oneriEl.hidden = true; oneriEl.replaceChildren(); return; }
    const b = document.createElement('button');
    b.type = 'button'; b.textContent = s;
    b.addEventListener('click', () => { f.q.value = s; ara(); f.q.focus(); });
    oneriEl.replaceChildren(document.createTextNode('Bunu mu demek istediniz? '), b);
    oneriEl.hidden = false;
  };

  const ara = () => {
    const q = Array.from(f.q.value).slice(0, 80).join(''), hak = f.hak.value || 'tumu';
    const etki = (f.querySelector('[name="etki"]:checked') || {}).value || 'evet';
    const p = parcalar(q), bitisik = dayanakSorgusu(p);
    const aday = rows.filter((r) => hak === 'tumu' || (r.d.kidem !== '' && r.d[hak] === etki));
    let hits, c = null;
    if (bitisik !== null && rows.some((r) => r.d.dk.includes(bitisik))) {
      hits = aday.filter((r) => r.d.dk.includes(bitisik));
    } else {
      const o = secenekler(p.length === 1);
      hits = TM.filter(aday, q, (r) => r.f, veri.syn, o);
      if (q.trim() !== '') c = TM.compile(q, veri.syn, o);
    }
    const rakam = c ? TM.terms(c).filter((t) => /^[0-9]{1,2}$/.test(t)) : [];
    const goster = new Set(hits);
    const frag = document.createDocumentFragment();
    hits.concat(rows.filter((r) => !goster.has(r))).forEach((r) => {
      const on = goster.has(r);
      r.li.hidden = !on;
      if (on && c) {
        r.metin.forEach((el) => TM.highlightNode(el, c));
        if (rakam.some((t) => Number(t) === Number(r.k))) {
          const mk = document.createElement('mark'); mk.textContent = r.k; r.kodEl.replaceChildren(mk);
        } else duz(r.kodEl);
      } else {
        r.metin.forEach(duz); duz(r.kodEl);
      }
      frag.append(r.li);
    });
    liste.append(frag);
    sayi.textContent = String(hits.length);
    bos.hidden = hits.length > 0;
    // Öneri yalnız (aynı hak süzgeciyle) sonuç veriyorsa (Kodlar::oneri)
    const s = hits.length || q.trim() === '' ? null : TM.suggest(q, sozluk, { known: bilinen });
    oneriGoster(s && TM.filter(aday, s, (r) => r.f, veri.syn, secenekler(parcalar(s).length === 1)).length ? s : null);
    if (hak === 'tumu') etkiAlan.setAttribute('data-pasif', ''); else etkiAlan.removeAttribute('data-pasif');
  };
  // Sunucu geçersiz seçim uyarısı verdiyse kullanıcı bir seçim yapınca kaldırılır.
  const ssrGizle = () => { root.querySelectorAll('[data-ssr-err]').forEach((el) => { el.hidden = true; }); };
  f.addEventListener('input', ara);
  f.addEventListener('change', () => { ssrGizle(); ara(); });
  f.addEventListener('submit', (e) => { e.preventDefault(); ara(); });
  ara();
});
