/* tevkifatkodu aracı istemci araması — app/tools/tevkifatkodu/views/index.php (scripts bölümü, defer; önce assets/js/textmatch.js).
   Arama ortak çekirdekle (window.TextMatch) ve sunucudakiyle (App\Tools\Tevkifatkodu\Rehber::ara) aynı kuralla yapılır:
   alanlar ve eş anlamlılar #tk-veri JSON bloğundan gelir (tek kaynak Rehber::esAnlam() ← app/data/es_anlamlilar.php / Rehber::alanlar), sayısal kural ve
   seçenekler Rehber::sayisal / Rehber::secenekler ile aynıdır. Tebliğ bölüm numarası sorgusu ("I/C-2.1.3.2.10") eski birebir
   içerme kuralıyla data-hay üzerinde aranır (Rehber::bolumSorgusu). Vurgu DOM güvenli (TextMatch.highlightNode, innerHTML yok). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-tevkifatkodu]'); if (!root) return;
  const TM = window.TextMatch, veriEl = document.getElementById('tk-veri');
  if (!TM || !veriEl) return;
  let veri;
  try { veri = JSON.parse(veriEl.textContent); } catch (_) { return; }
  const f = root.querySelector('form'), liste = root.querySelector('#tk-liste');
  const sayi = root.querySelector('[data-o="sayi"]'), bos = root.querySelector('[data-o="bos"]'), oneriEl = root.querySelector('[data-o="oneri"]');
  const byKod = new Map(Array.from(liste.children).map((li) => [li.dataset.kod, li]));
  const rows = veri.rows.filter((r) => byKod.has(r.k)).map((r) => {
    const li = byKod.get(r.k);
    return { k: r.k, f: r.f, li, tam: li.dataset.tam === '1', hay: ' ' + li.dataset.hay, kodEl: li.querySelector('.tk-kod'), metin: Array.from(li.querySelectorAll('[data-v]:not(.tk-kod)')) };
  });
  // Seçenekler Rehber::istemciSecenekleri()'nden (generic, maxQuery, minStem); sayısal kural Rehber::sayisal ile aynı
  const OPTS = Object.assign({}, veri.opts || {}, { numeric: (t, raw, fi) => (fi === 0 ? raw.startsWith(t) : null) });
  // Öneri sözlüğü Rehber::sozluk (açıklama, kısa ad, eş anlamlılar); arama sözcükleri yalnız bilinen (Rehber::bilinenler)
  const sozluk = rows.map((r) => r.f[1][0] + ' ' + r.f[2][0]).concat(veri.syn.flat());
  const bilinen = rows.map((r) => r.f[3][0]);
  const MAP = { 'ç': 'c', 'ğ': 'g', 'ı': 'i', 'ö': 'o', 'ş': 's', 'ü': 'u', 'â': 'a', 'î': 'i', 'û': 'u' };
  const norm = (s) => s.replace(/İ/g, 'i').replace(/I/g, 'ı').replace(/[ÂÎÛ]/g, (c) => c.toLowerCase())
    .toLocaleLowerCase('tr-TR').replace(/i̇/g, 'i').replace(/[çğıöşüâîû]/g, (c) => MAP[c])
    .replace(/[^a-z0-9/.]+/g, ' ').trim();
  const bolumSorgusu = (q) => /\d\.\d/.test(q);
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
    const q = Array.from(f.q.value).slice(0, 80).join('');
    const tur = (f.querySelector('[name="tur"]:checked') || {}).value || 'tumu';
    const aday = rows.filter((r) => !((tur === 'kismi' && r.tam) || (tur === 'tam' && !r.tam)));
    let hits, c = null;
    if (bolumSorgusu(q)) {
      const p = norm(q).split(' ').filter((t) => t.length >= 2);
      hits = aday.filter((r) => p.every((t) => r.hay.includes(t)));
    } else {
      hits = TM.filter(aday, q, (r) => r.f, veri.syn, OPTS);
      if (q.trim() !== '') c = TM.compile(q, veri.syn, OPTS);
    }
    const rakam = c ? TM.terms(c).filter((t) => /^[0-9]+$/.test(t)) : [];
    const goster = new Set(hits);
    const frag = document.createDocumentFragment();
    hits.concat(rows.filter((r) => !goster.has(r))).forEach((r) => {
      const on = goster.has(r);
      r.li.hidden = !on;
      if (on && c) {
        r.metin.forEach((el) => TM.highlightNode(el, c));
        if (rakam.some((t) => r.k.startsWith(t))) {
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
    // Öneri yalnız (aynı tür süzgeciyle) sonuç veriyorsa (Rehber::oneri)
    const s = hits.length || q.trim() === '' || bolumSorgusu(q) ? null : TM.suggest(q, sozluk, { known: bilinen });
    oneriGoster(s && TM.filter(aday, s, (r) => r.f, veri.syn, OPTS).length ? s : null);
  };
  // Sunucu "Tevkifat türünü seçin." uyarısı verdiyse kullanıcı türü seçince kaldırılır.
  const ssrGizle = () => {
    const ssr = root.querySelector('[data-ssr-err]'); if (!ssr || !f.querySelector('[name="tur"]:checked')) return;
    ssr.hidden = true; const g = f.querySelector('[role="radiogroup"]'); g.removeAttribute('aria-invalid'); g.removeAttribute('aria-describedby');
  };
  f.addEventListener('input', ara); f.addEventListener('change', () => { ssrGizle(); ara(); });
  f.addEventListener('submit', (e) => { e.preventDefault(); ara(); });
  ara();
});
