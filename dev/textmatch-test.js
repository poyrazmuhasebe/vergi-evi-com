/* TextMatch JS eşdeğerlik testi: dev/tests/textmatch-vectors.json vektörlerini assets/js/textmatch.js ile koşar ve sonucu
   sayfaya yazar. PHP karşılığı: dev/tests/textmatch.php (aynı vektörler, aynı adlı sayısal kurallar).
   Yerel sunucu dev/ klasörünü ve .json dosyalarını sunmaz (router.php 403); bu yüzden sayfa dosya olarak açılır
   (file:///…/dev/textmatch-test.html) ve vektör dosyası "Vektör dosyası" alanından seçilir. Otomasyon için:
   TextMatchTest.run(vektorNesnesi) → {ok, fail, errors}. */
(() => {
  'use strict';
  const TM = window.TextMatch;

  const kodUyar = (kod, t) => {
    const n = t.length;
    if (n <= 3) return kod.startsWith(t) || kod.endsWith(t) || (n <= 2 && kod.startsWith(t.padStart(3, '0')));
    return kod.startsWith(t);
  };
  const NUMERIC = {
    vdKod: (t, raw, fi) => (fi === 2 ? kodUyar(raw, t) : null),
    telefon: (t, raw, fi) => (fi === 3 ? raw.replace(/\D+/g, '').includes(t) : null),
    sgkKod: (t, raw, fi) => fi === 0 && raw === t,
    onek: (t, raw, fi) => (fi === 0 ? raw.startsWith(t) : null),
    icerir: (t, raw, fi) => (fi === 2 ? raw.includes(t) : null),
  };

  function run(V) {
    let ok = 0;
    let fail = 0;
    const errors = [];
    const eq = (name, got, exp) => {
      if (JSON.stringify(got) === JSON.stringify(exp)) { ok++; return; }
      fail++;
      errors.push(name + '\n  beklenen: ' + JSON.stringify(exp) + '\n  gelen:    ' + JSON.stringify(got));
    };
    (V.fold || []).forEach(([i, o]) => eq('fold: ' + i, TM.fold(i), o));
    (V.tokens || []).forEach(([i, o]) => eq('tokens: ' + i, TM.tokens(i), o));
    (V.stem || []).forEach(([i, o]) => eq('stem: ' + i, TM.stem(i), o));
    (V.stemKey || []).forEach(([i, o]) => eq('stemKey: ' + i, TM.stemKey(i), o));
    (V.suggest || []).forEach((v) => eq('suggest: ' + v.q, TM.suggest(v.q, v.vocab, v.opts || {}), v.expect));
    (V.highlight || []).forEach((v) => {
      const c = TM.compile(v.q, v.synonyms);
      eq('highlight: ' + v.text, TM.highlightParts(v.text, TM.terms(c)).filter((p) => p[1]).map((p) => p[0]), v.expect);
      // DOM yolu: <mark> sayısı ve metin korunur, HTML yorumlanmaz
      const box = document.createElement('div');
      box.textContent = v.text;
      TM.highlightNode(box, c);
      eq('highlightNode: ' + v.text, [box.textContent, Array.from(box.querySelectorAll('mark')).map((m) => m.textContent),
        box.querySelectorAll('*:not(mark)').length], [v.text, v.expect, 0]);
    });
    (V.filter || []).forEach((v) => {
      const opts = Object.assign({}, v.opts || {});
      if (opts.numeric) opts.numeric = NUMERIC[opts.numeric];
      const rows = V.sets[v.set];
      const syn = v.syn ? V.synonyms[v.syn] : [];
      const label = 'filter [' + v.set + '] "' + v.q + '"' + (v.opts ? ' ' + Object.keys(v.opts).join(',') : '');
      eq(label, TM.filter(rows, v.q, (r) => r.f, syn, opts).map((r) => r.id), v.expect);
      if (v.scores) {
        const c = TM.compile(v.q, syn, opts);
        const byId = new Map(rows.map((r) => [r.id, r.f]));
        eq('puan ' + label, v.expect.map((id) => TM.score(c, byId.get(id))), v.scores);
      }
    });
    return { ok, fail, errors };
  }

  function show(res) {
    const out = document.getElementById('sonuc');
    if (!out) return;
    out.textContent = res.ok + ' başarılı, ' + res.fail + ' hatalı' + (res.errors.length ? '\n\n' + res.errors.join('\n') : '');
    out.dataset.durum = res.fail ? 'hata' : 'tamam';
  }

  window.TextMatchTest = { run: (V) => { const r = run(V); show(r); return r; } };

  document.addEventListener('DOMContentLoaded', () => {
    const file = document.getElementById('vektor');
    if (file) {
      file.addEventListener('change', () => {
        const f = file.files && file.files[0];
        if (!f) return;
        f.text().then((t) => show(run(JSON.parse(t)))).catch((e) => show({ ok: 0, fail: 1, errors: ['Vektör dosyası okunamadı: ' + e.message] }));
      });
    }
    fetch('tests/textmatch-vectors.json').then((r) => (r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status))))
      .then((V) => show(run(V)))
      .catch(() => {
        const out = document.getElementById('sonuc');
        if (out && !out.dataset.durum) out.textContent = 'Vektörler otomatik yüklenemedi; dev/tests/textmatch-vectors.json dosyasını seçin.';
      });
  });
})();
