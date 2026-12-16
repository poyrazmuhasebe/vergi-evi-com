/* "Site Adı Yardım" sohbet penceresi. site.js düğmeye ilk tıklamada (ya da önceki sayfada pencere açık kaldıysa) bu dosyayı ve
   asistan.css'i yükler, sonra window.__veAsistan.ac() çağırır. Yanıtlar sunucudaki hazır veriden gelir:
     GET  data-veri  → {baslik, not, whatsapp:{etkin, taban_url, mesaj_onek}, dugumler:{anahtar:{mesajlar:[…], secenekler:[…]}}}
     POST data-sor   gövde q, d=<son düğüm> → {kaynak, mesaj, secenekler, dugum?} (soru adres satırına/erişim günlüğüne düşmez)
     GET  data-olay  ?d=&o=acildi|cozuldu|whatsapp|baglanti  anonim sayaç (yanıt beklenmez, hata sessiz)
   Seçenek türleri: dugum (yeni yanıt), baglanti (site içi sayfa, aynı sekme), whatsapp (wa.me, yeni sekme), cozuldu.
   Konuşma ve açık/kapalı durumu sessionStorage'da (sekme kapanınca silinir; sunucuya gitmez). Tüm metin textContent ile basılır;
   bağlantı yalnız site içi yol ya da https://wa.me/ olabilir. Pencere kendiliğinden açılmaz. */
(() => {
  'use strict';
  const dugme = document.querySelector('[data-asistan]');
  if (!dugme || window.__veAsistan) return;

  const ANAHTAR = 've-asistan';
  const EN_COK = 30;
  const NOT = 'Hazır yanıtlarla çalışır; WhatsApp\'tan da yazabilirsiniz.';
  const dar = window.matchMedia('(max-width:640px)');
  const sakin = window.matchMedia('(prefers-reduced-motion: reduce)');
  const uc = { veri: dugme.dataset.veri, sor: dugme.dataset.sor, olay: dugme.dataset.olay };

  // ---------------------------------------------------------------- durum (sessionStorage)
  const bos = () => ({ acik: false, mesajlar: [], yol: [], dugum: 'baslangic' });
  let durum = bos();
  try {
    const d = JSON.parse(sessionStorage.getItem(ANAHTAR) || 'null');
    if (d && Array.isArray(d.mesajlar)) durum = Object.assign(bos(), d);
  } catch (_) { /* bozuk ya da erişilemez depo: boş konuşma */ }
  const kaydet = () => {
    durum.mesajlar = durum.mesajlar.slice(-EN_COK);
    durum.yol = durum.yol.slice(-8);
    try { sessionStorage.setItem(ANAHTAR, JSON.stringify(durum)); } catch (_) { /* gizli pencere / kota: yalnız bu sayfada sürer */ }
  };

  // ---------------------------------------------------------------- yardımcılar
  const el = (etiket, sinif, metin) => {
    const x = document.createElement(etiket);
    if (sinif) x.className = sinif;
    if (metin !== undefined) x.textContent = metin;
    return x;
  };
  const sec = (m) => {
    if (Array.isArray(m)) {
      const s = m.filter((x) => typeof x === 'string' && x.trim() !== '');
      return s.length ? s[Math.floor(Math.random() * s.length)] : '';
    }
    return typeof m === 'string' ? m : '';
  };
  // Yalnız aynı kökene giden mutlak yol ("/…"; "//…" ve şema içeren adres reddedilir)
  const siteIci = (h) => {
    if (typeof h !== 'string' || !/^\/(?!\/)/.test(h) || /[\s\\]/.test(h)) return null;
    try { return new URL(h, location.origin).origin === location.origin ? h : null; } catch (_) { return null; }
  };
  const olay = (d, o) => {
    if (!uc.olay) return;
    try {
      fetch(uc.olay + '?d=' + encodeURIComponent(d || '') + '&o=' + encodeURIComponent(o), { keepalive: true, credentials: 'same-origin' }).catch(() => {});
    } catch (_) { /* sayaç kaybı önemsiz */ }
  };
  const bekle = (ms) => new Promise((r) => setTimeout(r, ms));

  // ---------------------------------------------------------------- veri
  let veri = null;
  let veriSoz = null;
  const veriAl = () => veriSoz || (veriSoz = fetch(uc.veri, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
    .then((r) => { if (!r.ok) throw new Error(String(r.status)); return r.json(); })
    .then((j) => {
      // Düğüm yoksa sunucu boş dizi ([]) döndürür: içerik yüklenemedi sayılır
      if (!j || typeof j !== 'object' || !j.dugumler || typeof j.dugumler !== 'object' || Array.isArray(j.dugumler) || !Object.keys(j.dugumler).length) throw new Error('biçim');
      veri = j;
      return j;
    })
    .catch((e) => { veriSoz = null; throw e; }));

  // WhatsApp: veri gelmediyse düğmenin JS'siz adresi (varsa) kullanılır
  const waTaban = () => {
    const w = veri && veri.whatsapp;
    let t = w && w.etkin ? String(w.taban_url || '') : '';
    if (!veri && dugme.tagName === 'A') t = dugme.getAttribute('href') || '';
    t = t.split('?')[0];
    return /^https:\/\/wa\.me\/\d{8,15}$/.test(t) ? t : '';
  };
  const waAdres = (ek) => {
    const t = waTaban();
    if (!t) return '';
    const onek = (veri && veri.whatsapp && typeof veri.whatsapp.mesaj_onek === 'string') ? veri.whatsapp.mesaj_onek.trim() : '';
    const parca = [onek, durum.yol.length ? durum.yol.join(' → ') : '', typeof ek === 'string' ? ek.trim() : ''].filter(Boolean);
    return parca.length ? t + '?text=' + encodeURIComponent(parca.join('\n')) : t;
  };

  // ---------------------------------------------------------------- pencere iskeleti
  let pencere = null;
  let liste = null;
  let form = null;
  let giris = null;
  let gonder = null;
  let yaziyor = null;
  let calisma = 0;   // yeni konuşma başlayınca bekleyen yanıtlar düşürülür
  const kur = () => {
    if (pencere) return;
    const baslik = (dugme.dataset.baslik || 'Site Adı Yardım').trim();
    pencere = el('div', 'as-pencere');
    pencere.id = 'as-pencere';
    pencere.hidden = true;
    pencere.tabIndex = -1;
    pencere.setAttribute('role', 'dialog');
    pencere.setAttribute('aria-labelledby', 'as-baslik');
    pencere.setAttribute('aria-describedby', 'as-not');

    const ust = el('div', 'as-ust');
    const yazi = el('div', 'as-ust-yazi');
    const h = el('h2', 'as-baslik', baslik);
    h.id = 'as-baslik';
    const not = el('p', 'as-not', NOT);
    not.id = 'as-not';
    yazi.append(h, not);
    const yeni = el('button', 'as-yeni', 'Yeni konuşma');
    yeni.type = 'button';
    yeni.addEventListener('click', () => { yeniKonusma(); (giris && !dar.matches ? giris : pencere).focus(); });
    const kapat = el('button', 'as-kapat');
    kapat.type = 'button';
    kapat.setAttribute('aria-label', 'Yardım penceresini kapat');
    const svgNs = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNs, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    const yolSvg = document.createElementNS(svgNs, 'path');
    yolSvg.setAttribute('d', 'M6 6l12 12M18 6L6 18');
    svg.append(yolSvg);
    kapat.append(svg);
    kapat.addEventListener('click', () => kapa(true));
    const dugmeler = el('div', 'as-ust-dugmeler');
    dugmeler.append(yeni, kapat);
    ust.append(yazi, dugmeler);

    liste = el('div', 'as-liste');
    liste.setAttribute('role', 'log');
    liste.setAttribute('aria-live', 'polite');
    liste.setAttribute('aria-label', 'Konuşma');
    liste.tabIndex = -1;
    yaziyor = el('div', 'as-yaziyor');
    yaziyor.setAttribute('aria-hidden', 'true');
    yaziyor.hidden = true;
    yaziyor.append(el('span'), el('span'), el('span'));

    form = el('form', 'as-form');
    form.noValidate = true;
    const lab = el('label', 'sr-only', 'Sorunuzu yazın');
    lab.htmlFor = 'as-soru';
    giris = el('input', 'as-giris');
    giris.id = 'as-soru';
    giris.type = 'text';
    giris.maxLength = 120;
    giris.autocomplete = 'off';
    giris.enterKeyHint = 'send';
    giris.placeholder = 'Sorunuzu yazın';
    gonder = el('button', 'as-gonder', 'Gönder');
    gonder.type = 'submit';
    form.append(lab, giris, gonder);
    form.addEventListener('submit', (e) => { e.preventDefault(); soruGonder(); });

    pencere.append(ust, liste, yaziyor, form);
    // Düğmenin hemen ardına: sekme sırasında düğmeden sonra gelir, alt bilgiden önce
    dugme.after(pencere);

    pencere.addEventListener('keydown', tusla);
    // Odak pencere dışındayken (ör. gövdeye düştüyse) kipli pencere yine Esc ile kapanır
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !pencere.hidden && pencere.hasAttribute('aria-modal') && !pencere.contains(document.activeElement)) kapa(true);
    });
    liste.addEventListener('click', secenekTikla);
    dar.addEventListener?.('change', () => { if (!pencere.hidden) kipUygula(true); });
  };

  // ---------------------------------------------------------------- mesajlar
  const secenekleriKaldir = () => liste.querySelectorAll('.as-secenekler').forEach((g) => g.remove());
  const paragraflar = (kutu, metin) => {
    String(metin).split(/\n{2,}/).map((p) => p.trim()).filter(Boolean).forEach((p) => kutu.append(el('p', '', p)));
  };
  // WhatsApp simgesi: sitedeki .wa-float ile aynı çizim; süs (aria-hidden), etiket metni yeterli
  const waSimge = () => {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    const yol = document.createElementNS(ns, 'path');
    yol.setAttribute('d', 'M12.04 2C6.55 2 2.08 6.46 2.08 11.95c0 1.76.46 3.47 1.33 4.98L2 22l5.2-1.36a9.9 9.9 0 0 0 4.84 1.23h.01c5.49 0 9.95-4.46 9.95-9.95A9.9 9.9 0 0 0 12.04 2Zm0 18.2h-.01a8.25 8.25 0 0 1-4.2-1.15l-.3-.18-3.09.81.83-3.01-.2-.31a8.23 8.23 0 0 1-1.26-4.4c0-4.56 3.71-8.27 8.28-8.27a8.27 8.27 0 0 1 8.26 8.28c0 4.56-3.71 8.23-8.31 8.23Zm4.54-6.19c-.25-.12-1.47-.72-1.7-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.79.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.24-1.47-1.38-1.72-.15-.25-.02-.38.11-.51.11-.11.25-.29.37-.43.12-.15.17-.25.25-.42.08-.17.04-.31-.02-.43-.06-.13-.56-1.34-.76-1.84-.2-.49-.41-.42-.56-.43h-.48a.92.92 0 0 0-.66.31c-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.56 .12 .17 1.75 2.67 4.24 3.74 .59 .26 1.05.41 1.41.52.6.19 1.14.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.08.14-1.18-.06-.11-.22-.17-.47-.29Z');
    svg.append(yol);
    return svg;
  };
  const secenekCiz = (secenekler) => {
    const g = el('div', 'as-secenekler');
    g.setAttribute('role', 'group');
    g.setAttribute('aria-label', 'Seçenekler');
    (Array.isArray(secenekler) ? secenekler : []).forEach((s, i) => {
      if (!s || typeof s.etiket !== 'string' || s.etiket.trim() === '') return;
      let x = null;
      if (s.tur === 'baglanti') {
        const h = siteIci(s.hedef);
        if (!h) return;
        x = el('a', 'as-cip', s.etiket);
        x.href = h;
      } else if (s.tur === 'whatsapp') {
        const h = waAdres(s.hedef);
        if (!h) return;
        x = el('a', 'as-cip as-cip-wa', s.etiket);
        x.prepend(waSimge());
        x.href = h;
        x.target = '_blank';
        x.rel = 'noopener noreferrer';
        x.append(el('span', 'sr-only', ' (WhatsApp yeni sekmede açılır)'));
      } else if (['dugum', 'cozuldu', 'yeniden'].includes(s.tur)) {
        x = el('button', 'as-cip', s.etiket);
        x.type = 'button';
        // WhatsApp yanıtına götüren ara adım da WhatsApp görünümünde: ziyaretçi seçeneği ilk bakışta tanısın
        if (s.tur === 'dugum' && s.hedef === 'uzman' && waTaban()) {
          x.className = 'as-cip as-cip-wa';
          x.prepend(waSimge());
        }
      }
      if (!x) return;
      x.dataset.i = String(i);
      g.append(x);
    });
    return g.childElementCount ? g : null;
  };
  const mesajCiz = (m, son) => {
    const kutu = el('div', 'as-msj ' + (m.k === 'u' ? 'as-msj-u' : 'as-msj-a'));
    kutu.append(el('span', 'sr-only', m.k === 'u' ? 'Siz: ' : 'Yanıt: '));
    paragraflar(kutu, m.t);
    liste.append(kutu);
    if (son && m.k === 'a') {
      const g = secenekCiz(m.s);
      if (g) { g._secenekler = m.s; liste.append(g); }
    }
  };
  const asagi = () => { liste.scrollTo({ top: liste.scrollHeight, behavior: sakin.matches ? 'auto' : 'smooth' }); };
  const ekle = (m) => {
    secenekleriKaldir();
    durum.mesajlar.push(m);
    kaydet();
    mesajCiz(m, true);
    asagi();
  };
  const hepsiniCiz = () => {
    liste.replaceChildren();
    durum.mesajlar.forEach((m, i) => mesajCiz(m, i === durum.mesajlar.length - 1));
    liste.scrollTop = liste.scrollHeight;
  };

  // "yazıyor" göstergesi: 300–700 ms; hareket azaltma tercihinde gösterge ve bekleme yok
  const yanitla = async (m, odakSecenekte) => {
    const is = calisma;
    if (!sakin.matches) {
      yaziyor.hidden = false;
      liste.setAttribute('aria-busy', 'true');
      await bekle(300 + Math.floor(Math.random() * 400));
      yaziyor.hidden = true;
      liste.removeAttribute('aria-busy');
    }
    if (is !== calisma || !m.t) return;
    ekle({ k: 'a', t: m.t, s: m.s || [] });
    if (odakSecenekte && !pencere.hidden) {
      const ilk = liste.querySelector('.as-secenekler .as-cip');
      (ilk || giris).focus({ preventScroll: true });
    }
  };
  // İlk ekrandan sonraki her yanıtta WhatsApp seçeneği en altta durur; içerikte zaten varsa tekrarlanmaz.
  // Hukuki ve site dışı konularda eklenmez: WhatsApp'tan yanıt veren kişi bu konularda yardımcı olamaz.
  const WA_YOK = ['baslangic', 'hukuki', 'konu_disi', 'uzman'];
  const waEkle = (secenekler, anahtar) => {
    const s = Array.isArray(secenekler) ? secenekler.slice() : [];
    if (!waTaban() || WA_YOK.includes(anahtar)) return s;
    if (s.some((x) => x && (x.tur === 'whatsapp' || (x.tur === 'dugum' && x.hedef === 'uzman')))) return s;
    s.push({ etiket: 'WhatsApp\'tan yazın', tur: 'whatsapp', hedef: '' });
    return s;
  };
  const dugumYaniti = (anahtar) => {
    const d = veri && veri.dugumler ? (veri.dugumler[anahtar] || veri.dugumler.anlasilamadi) : null;
    if (!d) return null;
    if (veri.dugumler[anahtar]) durum.dugum = anahtar;
    return { t: sec(d.mesajlar), s: waEkle(d.secenekler, veri.dugumler[anahtar] ? anahtar : 'anlasilamadi') };
  };
  const baslangic = () => {
    const ad = veri.dugumler.baslangic ? 'baslangic' : Object.keys(veri.dugumler)[0];
    return dugumYaniti(ad);
  };
  const veriHatasi = () => {
    const s = [{ etiket: 'Yeniden dene', tur: 'yeniden' }];
    if (waTaban()) s.push({ etiket: 'WhatsApp\'tan yazın', tur: 'whatsapp', hedef: '' });
    return { t: 'Yardım içeriği şu an yüklenemedi. Biraz sonra yeniden deneyin.', s };
  };
  const nazikHata = (cok) => {
    const s = [];
    if (waTaban()) s.push({ etiket: 'WhatsApp\'tan yazın', tur: 'whatsapp', hedef: '' });
    if (veri) s.push({ etiket: 'Başa dön', tur: 'dugum', hedef: 'baslangic' });
    return {
      t: cok ? 'Kısa sürede çok soru gönderildi. Bir dakika kadar bekleyip yeniden sorabilirsiniz.'
        : 'Yanıt alınamadı; bağlantınızda bir sorun olabilir. Biraz sonra yeniden deneyin.',
      s,
    };
  };

  const basla = async () => {
    const is = calisma;
    try {
      await veriAl();
    } catch (_) {
      if (is === calisma && !durum.mesajlar.length) ekle({ k: 'a', t: veriHatasi().t, s: veriHatasi().s });
      return;
    }
    if (is !== calisma) return;
    if (veri.not && typeof veri.not === 'string') pencere.querySelector('.as-not').textContent = veri.not;
    if (veri.baslik && typeof veri.baslik === 'string') pencere.querySelector('.as-baslik').textContent = veri.baslik;
    if (!durum.mesajlar.length) {
      olay('baslangic', 'acildi');
      const m = baslangic();
      if (m) await yanitla(m, false);
    } else {
      // Veri gelmeden çizilen son seçenekler (WhatsApp adresi, bağlantılar) güncel veriyle yeniden kurulur; yalnız seçenek grubu değişir
      const son = durum.mesajlar[durum.mesajlar.length - 1];
      if (son && son.k === 'a') {
        secenekleriKaldir();
        const g = secenekCiz(son.s);
        if (g) { g._secenekler = son.s; liste.append(g); }
      }
    }
  };

  const yeniKonusma = () => {
    calisma++;
    durum = Object.assign(bos(), { acik: durum.acik });
    kaydet();
    liste.replaceChildren();
    yaziyor.hidden = true;
    liste.removeAttribute('aria-busy');
    giris.value = '';
    basla();
  };

  // ---------------------------------------------------------------- seçenek ve soru
  function secenekTikla(e) {
    const x = e.target.closest('.as-cip');
    const g = x && x.closest('.as-secenekler');
    if (!x || !g || !g._secenekler) return;
    const s = g._secenekler[Number(x.dataset.i)];
    if (!s) return;
    const klavyeIle = e.detail === 0;   // Enter/Boşluk: sonraki seçeneklere odak taşınır
    const nerede = durum.dugum;
    if (s.tur === 'yeniden') { e.preventDefault(); yeniKonusma(); return; }
    ekle({ k: 'u', t: s.etiket });
    if (s.tur === 'dugum') {
      if (s.hedef === 'baslangic') durum.yol = []; else durum.yol.push(s.etiket.trim());
      olay(s.hedef, 'acildi');
      const m = veri ? dugumYaniti(String(s.hedef || '')) : null;
      kaydet();
      if (m) yanitla(m, true); else yanitla(veriHatasi(), true);
      liste.focus({ preventScroll: true });
    } else if (s.tur === 'baglanti') {
      // Bağlantı aynı sekmede açılır (varsayılan davranış). Telefonda pencere tam ekran olduğundan yeni sayfada kapalı gelir.
      // Sayaç: hangi düğümden sayfaya gidildiği (keepalive istek sayfa değişse de tamamlanır)
      olay(nerede, 'baglanti');
      if (dar.matches) durum.acik = false;
      kaydet();
    } else if (s.tur === 'whatsapp') {
      olay(nerede, 'whatsapp');
      yanitla({
        t: 'WhatsApp yeni sekmede açıldı; hazır mesajı göndermeden önce düzenleyebilirsiniz.',
        s: [{ etiket: 'Sorunum çözüldü', tur: 'cozuldu' }, { etiket: 'Başa dön', tur: 'dugum', hedef: 'baslangic' }].filter((o) => o.tur !== 'dugum' || veri),
      }, klavyeIle);
      liste.focus({ preventScroll: true });
    } else if (s.tur === 'cozuldu') {
      olay(nerede, 'cozuldu');
      const d = veri && veri.dugumler && veri.dugumler.cozuldu;
      yanitla({ t: d ? sec(d.mesajlar) : 'Teşekkürler. Yeni bir sorunuz olursa konuşmayı yeniden başlatabilirsiniz.', s: [{ etiket: 'Yeni konuşma başlat', tur: 'yeniden' }] }, true);
      liste.focus({ preventScroll: true });
    }
  }

  let soruyor = false;
  const soruGonder = async () => {
    const q = giris.value.replace(/\s+/g, ' ').trim().slice(0, 120);
    if (!q || soruyor) return;
    soruyor = true;
    // disabled değil: odaktaki düğme devre dışı kalınca odak sayfaya düşer (Esc ve odak tuzağı çalışmaz)
    gonder.setAttribute('aria-disabled', 'true');
    giris.value = '';
    const is = calisma;
    ekle({ k: 'u', t: q });
    durum.yol.push('"' + q + '"');
    kaydet();
    const baslangicZamani = Date.now();
    if (!sakin.matches) { yaziyor.hidden = false; liste.setAttribute('aria-busy', 'true'); }
    let m = null;
    try {
      if (!veri) await veriAl().catch(() => null);
      const r = await fetch(uc.sor, { method: 'POST', body: new URLSearchParams({ q, d: durum.dugum || '' }), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (r.status === 429) m = nazikHata(true);
      else if (!r.ok) m = nazikHata(false);
      else {
        const j = await r.json();
        if (j && typeof j.dugum === 'string' && veri && veri.dugumler && veri.dugumler[j.dugum]) durum.dugum = j.dugum;
        m = { t: sec(j && j.mesaj), s: waEkle(j && j.secenekler, j && typeof j.dugum === 'string' ? j.dugum : '') };
        if (!m.t) m = nazikHata(false);
      }
    } catch (_) {
      m = nazikHata(false);
    }
    if (!sakin.matches) {
      const kalan = 300 + Math.floor(Math.random() * 400) - (Date.now() - baslangicZamani);
      if (kalan > 0) await bekle(kalan);
      yaziyor.hidden = true;
      liste.removeAttribute('aria-busy');
    }
    soruyor = false;
    gonder.removeAttribute('aria-disabled');
    if (is !== calisma) return;
    ekle({ k: 'a', t: m.t, s: m.s || [] });
  };

  // ---------------------------------------------------------------- aç / kapat, kip, odak
  let arkaPlan = [];
  const vv = window.visualViewport;
  // Sanal klavye açılınca görünür alan küçülür (iOS'ta yerleşim alanı değişmez): pencere görünür alana oturtulur, giriş kutusu görünür kalır
  const vvUygula = () => {
    if (!pencere || pencere.hidden || !dar.matches || !vv) { pencere?.style.removeProperty('--as-vv-h'); pencere?.style.removeProperty('--as-vv-y'); return; }
    pencere.style.setProperty('--as-vv-h', Math.round(vv.height) + 'px');
    pencere.style.setProperty('--as-vv-y', Math.round(vv.offsetTop) + 'px');
  };
  if (vv) { vv.addEventListener('resize', vvUygula); vv.addEventListener('scroll', vvUygula); }

  // Telefonda pencere tam ekran ve kipli (aria-modal, arka plan inert, sayfa kaydırması kilitli); masaüstünde sayfa kullanılabilir kalır
  const kipUygula = (acik) => {
    const kipli = acik && dar.matches;
    if (kipli) pencere.setAttribute('aria-modal', 'true'); else pencere.removeAttribute('aria-modal');
    document.documentElement.classList.toggle('as-kipli', kipli);
    arkaPlan.forEach((x) => { x.inert = false; x.removeAttribute('inert'); });
    arkaPlan = kipli ? [document.querySelector('.site-header'), document.getElementById('icerik'), document.querySelector('.site-footer'), document.querySelector('.duyuru')]
      .filter(Boolean) : [];
    arkaPlan.forEach((x) => { x.inert = true; x.setAttribute('inert', ''); });
    vvUygula();
  };
  const ac = (secenek = {}) => {
    kur();
    const ilk = pencere.hidden;
    // Önceki konuşma pencere gizliyken çizilir: canlı bölge eski mesajları yeniden okumaz
    if (ilk && durum.mesajlar.length) hepsiniCiz();
    pencere.hidden = false;
    document.documentElement.classList.add('as-acik');
    dugme.setAttribute('aria-expanded', 'true');
    durum.acik = true;
    kaydet();
    kipUygula(true);
    if (ilk) basla();
    if (secenek.odak !== false) (dar.matches ? pencere : giris).focus({ preventScroll: true });
  };
  const kapa = (odakGeri) => {
    if (!pencere || pencere.hidden) return;
    calisma++;   // yazıyor beklemesindeki yanıt kapalı pencereye eklenmez
    yaziyor.hidden = true;
    pencere.hidden = true;
    document.documentElement.classList.remove('as-acik');
    dugme.setAttribute('aria-expanded', 'false');
    kipUygula(false);
    durum.acik = false;
    kaydet();
    if (odakGeri) { dugme.classList.remove('is-hidden'); dugme.focus(); }   // kaydırmada gizlenmiş düğme de odak alabilsin
  };

  const odaklanabilir = () => Array.from(pencere.querySelectorAll('a[href],button:not([disabled]),input:not([disabled])'))
    .filter((x) => x.offsetParent !== null || x === document.activeElement);
  function tusla(e) {
    if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); kapa(true); return; }
    if (e.key !== 'Tab' || !pencere.hasAttribute('aria-modal')) return;
    const f = odaklanabilir();
    if (!f.length) return;
    const ilk = f[0];
    const son = f[f.length - 1];
    if (e.shiftKey && (document.activeElement === ilk || document.activeElement === pencere)) { e.preventDefault(); son.focus(); } else if (!e.shiftKey && document.activeElement === son) { e.preventDefault(); ilk.focus(); }
  }

  window.__veAsistan = {
    ac,
    kapa,
    gecis: () => { if (pencere && !pencere.hidden) kapa(true); else ac(); },
    acikMi: () => !!durum.acik,
  };
})();
