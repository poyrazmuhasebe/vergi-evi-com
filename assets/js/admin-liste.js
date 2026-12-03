/* Yönetim paneli listeleri: anlık arama / süzgeç (App\Core\AdminListe ile birlikte) — bağımlılıksız, ES2020.
   JS kapalıyken süzgeç formu normal GET ile çalışır; bu betik deneyimi hızlandırır:
   - form[data-liste]        : süzgeç değişince aynı adres fetch ile istenir, yalnız [data-liste-sonuc] değiştirilir (sayfalama korunur).
   - form[data-liste="yerel"]: tüm kayıtlar sayfadadır; [data-ara] öğeleri tarayıcıda süzülür (data-ara = AdminListe::metin, alanlar
     satır sonuyla ayrılmış ham metin; data-f-<alan> = seçim değeri). Sayfa sunucuda süzülmüş geldiyse (data-liste-sunucu) seçim
     değişikliği formu gönderir. Eşleşen öğelerdeki [data-vurgu] metinleri <mark> ile vurgulanır (TextMatch.highlightNode; innerHTML yok).
   Arama kuralı App\Core\AdminListe::suz ile BİREBİR aynı (eslesenler): window.TextMatch (assets/js/textmatch.js) — Türkçe karakter,
   kök, önek, eş anlamlı (#admin-liste-esanlam, ortak sözlük 'genel'), kelimeler arası VE — ∪ eski alt dize kuralı; yazım hatası
   yalnız bunlar hiçbir öğe bulamadıysa. textmatch.js yüklenemezse yalnız alt dize kuralı. */
(() => {
  'use strict';
  const TM = window.TextMatch && typeof window.TextMatch.filter === 'function' ? window.TextMatch : null;
  const MAX_Q = 80;
  const fold = (s) => (TM ? TM.fold(String(s)) : String(s).toLocaleLowerCase('tr').trim());
  let esAnlam = [];
  try {
    const j = JSON.parse(document.getElementById('admin-liste-esanlam')?.textContent || '[]');
    if (Array.isArray(j)) esAnlam = j;
  } catch (_) { esAnlam = []; }

  /** AdminListe::zayifKelimeVar karşılığı: 4+ harfli rakamsız bir kelimenin hiçbir öğede güçlü (≥ 0,8) eşleşmesi yok. */
  const zayifKelimeVar = (kelimeler, alanListesi, alan) => [...new Set(kelimeler)].some((w) => {
    if (w.length < 4 || /\d/.test(w)) return false;
    const c = TM.compile(w, [], { typo: false });
    return !alanListesi.some((_, i) => TM.score(c, alan(i)) >= 0.8);
  });

  /** AdminListe::suz karşılığı: alan listeleri (öğe başına) → eşleşen sıra numaraları kümesi. */
  const eslesenler = (alanListesi, q) => {
    q = String(q).trim().slice(0, MAX_Q);
    const kelimeler = fold(q).split(' ').filter(Boolean);
    const out = new Set();
    if (!kelimeler.length) { alanListesi.forEach((_, i) => out.add(i)); return out; }
    alanListesi.forEach((alanlar, i) => {
      const hay = ' ' + fold(alanlar.join(' ')) + ' ';
      if (kelimeler.every((w) => hay.includes(w))) out.add(i);
    });
    const c = TM ? TM.compile(q, esAnlam, { maxQuery: MAX_Q }) : null;
    if (c && c.units.length && !c.allGeneric) {
      const alan = (i) => alanListesi[i].map((t) => [t, 1]);
      TM.filter(alanListesi.map((_, i) => i), q, alan, esAnlam, { keepOrder: true, typo: false, maxQuery: MAX_Q }).forEach((i) => out.add(i));
      if (!out.size || zayifKelimeVar(kelimeler, alanListesi, alan)) {
        // Yazım hatalı tur: başka eşleşme yoksa ya da bir kelimenin güçlü eşleşmesi yoksa (TextMatch.score: o öğede başka eşleşmesi yoksa)
        alanListesi.forEach((_, i) => { if (TM.score(c, alan(i)) > 0) out.add(i); });
      }
    }
    return out;
  };
  const terimler = (q) => {
    if (!TM || fold(q) === '') return [];
    return TM.terms(TM.compile(String(q).trim().slice(0, MAX_Q), esAnlam, { maxQuery: MAX_Q }));
  };
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const sonuc = () => document.querySelector('[data-liste-sonuc]');

  // Değiştirilen sonuç bölümündeki yayın anahtarlarını bağla (admin.js yalnız ilk yüklemedekileri bağlar).
  const baglaToggle = (kok) => {
    kok.querySelectorAll('form[data-ajax-toggle]').forEach((f) => f.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = f.querySelector('button');
      try {
        const r = await fetch(f.action, { method: 'POST', body: new FormData(f), credentials: 'same-origin',
          headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf, Accept: 'application/json' } });
        const d = await r.json();
        if (d.ok) {
          btn.classList.toggle('is-on', d.active === 1);
          btn.setAttribute('aria-pressed', d.active === 1 ? 'true' : 'false');
        }
      } catch (_) { f.submit(); }
    }));
  };

  document.querySelectorAll('form[data-liste]').forEach((form) => {
    const yerel = form.dataset.liste === 'yerel';
    const sunucu = form.hasAttribute('data-liste-sunucu');
    let zaman = null;
    let ctrl = null;

    const params = () => {
      const u = new URLSearchParams();
      for (const [k, v] of new FormData(form)) {
        if (typeof v === 'string' && v.trim() !== '') u.append(k, v.trim());
      }
      return u;
    };
    const adres = () => { const q = params().toString(); return location.pathname + (q ? '?' + q : ''); };

    // ---- Sunucu süzgeci (fetch + bölüm değiştirme)
    const getir = async () => {
      const url = adres();
      if (!params().toString()) { location.href = url; return; } // süzgeç temizlendi: sıralama vb. için tam sayfa
      if (ctrl) ctrl.abort();
      ctrl = new AbortController();
      const kutu = sonuc();
      if (kutu) kutu.setAttribute('aria-busy', 'true');
      try {
        const r = await fetch(url, { credentials: 'same-origin', signal: ctrl.signal, headers: { Accept: 'text/html' } });
        if (!r.ok || r.redirected) { location.href = url; return; }
        const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
        const yeni = doc.querySelector('[data-liste-sonuc]');
        if (!yeni || !kutu) { location.href = url; return; }
        const dugum = document.importNode(yeni, true);
        kutu.replaceWith(dugum);
        history.replaceState(null, '', url);
        baglaToggle(dugum);
      } catch (e) {
        if (e.name !== 'AbortError') location.href = url;
      }
    };

    // ---- Yerel süzgeç (tüm kayıtlar sayfada)
    let bosMesaj = null;
    const temizle = () => {
      form.querySelectorAll('input[type=search], input[type=text], input[type=date]').forEach((i) => { i.value = ''; });
      form.querySelectorAll('select').forEach((s) => { s.value = ''; });
      form.querySelectorAll('input[type=checkbox]').forEach((c) => { c.checked = false; });
      calis(true);
    };
    const yerelSuz = () => {
      const kutu = sonuc();
      if (!kutu) return;
      const qHam = form.querySelector('input[name=q]')?.value || '';
      const q = fold(qHam).split(' ').filter(Boolean);
      const sartlar = [];
      form.querySelectorAll('select[name], input[type=checkbox][name]').forEach((el) => {
        if (el.type === 'checkbox' ? el.checked : el.value !== '') sartlar.push([el.name, el.value]);
      });
      let n = 0;
      let top = 0;
      const ogeler = Array.from(kutu.querySelectorAll('[data-ara]'));
      top = ogeler.length;
      // Önce seçim süzgeçleri, sonra metin araması (yazım hatası kuralı görünür adaylara göre; PHP ile aynı sıra)
      const adaylar = ogeler.filter((it) => sartlar.every(([k, v]) => it.getAttribute('data-f-' + k) === v));
      const esle = eslesenler(adaylar.map((it) => (it.dataset.ara || '').split('\n')), qHam);
      const ts = terimler(qHam);
      const gorunur = new Set(adaylar.filter((_, i) => esle.has(i)));
      ogeler.forEach((it) => {
        const ok = gorunur.has(it);
        it.hidden = !ok;
        if (ok) {
          n++;
          if (TM) it.querySelectorAll('[data-vurgu]').forEach((el) => TM.highlightNode(el, ts));
        }
      });
      kutu.querySelectorAll('[data-liste-grup]').forEach((g) => {
        g.classList.toggle('liste-gizli', !g.querySelector('[data-ara]:not([hidden])'));
      });
      const etkin = q.length > 0 || sartlar.length > 0;
      kutu.classList.toggle('liste-suzgec-etkin', etkin);
      const ozet = kutu.querySelector('.liste-ozet');
      if (ozet) {
        const birim = ozet.dataset.birim || 'kayıt';
        const span = ozet.querySelector('span');
        if (span) span.textContent = etkin ? n + ' ' + birim + ' bulundu (toplam ' + top + ')' : top + ' ' + birim;
        let t = ozet.querySelector('[data-liste-temizle]');
        if (!t) {
          t = document.createElement('button');
          t.type = 'button';
          t.className = 'btn btn-ghost btn-sm';
          t.textContent = 'Süzgeci temizle';
          t.setAttribute('data-liste-temizle', '');
          ozet.append(' ', t);
        }
        t.hidden = !etkin;
      }
      if (!bosMesaj) {
        bosMesaj = document.createElement('p');
        bosMesaj.className = 'muted liste-bos';
        bosMesaj.append('Süzgece uyan kayıt yok. ');
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-ghost btn-sm';
        b.textContent = 'Süzgeci temizle';
        b.setAttribute('data-liste-temizle', '');
        bosMesaj.append(b);
        (ozet || kutu.firstChild)?.after?.(bosMesaj);
      }
      bosMesaj.hidden = !(etkin && n === 0);
      history.replaceState(null, '', adres() + location.hash);
      document.dispatchEvent(new CustomEvent('liste:suzuldu', { detail: { etkin, bulunan: n, toplam: top } }));
    };

    const calis = (hemen) => {
      clearTimeout(zaman);
      if (yerel && sunucu) { form.submit(); return; } // sayfa sunucuda süzülmüş geldi: tüm kayıtlar için yeniden iste
      const f = yerel ? yerelSuz : getir;
      if (hemen) f(); else zaman = setTimeout(f, yerel ? 120 : 300);
    };

    form.addEventListener('submit', (e) => { e.preventDefault(); calis(true); });
    form.addEventListener('input', (e) => {
      if (e.target.matches('input[type=search], input[type=text]') && !(yerel && sunucu)) calis(false);
    });
    form.addEventListener('change', (e) => {
      if (e.target.matches('select, input[type=checkbox], input[type=date]')) calis(true);
    });
    document.addEventListener('click', (e) => {
      const t = e.target.closest('[data-liste-temizle]');
      if (!t || !(yerel && !sunucu)) return;
      e.preventDefault();
      temizle();
    });
    if (yerel && !sunucu) yerelSuz();
  });
})();
