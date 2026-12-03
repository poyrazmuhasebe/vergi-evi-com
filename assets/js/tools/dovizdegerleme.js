/* Döviz Değerleme (Dönem Sonu) — app/tools/dovizdegerleme/Calculator.php (sorgu, hesapla) ile birebir aynı hesap ve metinler. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-dovizdegerleme]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  let J = { TURLER: {}, DOVIZLER: [], GELIR: '646 Kambiyo Kârları', GIDER: '656 Kambiyo Zararları' };
  try { J = JSON.parse(document.getElementById('dovizdegerleme-js').textContent); } catch (_) { /* varsayılan */ }
  const AZAMI = parseInt(root.dataset.azami, 10) || 30;
  const body = root.querySelector('[data-body]'), ekle = root.querySelector('[data-ekle]');
  const wrap = document.querySelector('[data-plan-wrap]'), plan = document.querySelector('[data-plan]'), kayitBody = root.querySelector('[data-kayit]');
  const T = (n) => C.tl(n) + '\u00a0TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const sgn = (n) => (n < 0 ? '−' : (n > 0 ? '+' : '')) + C.tl(Math.abs(n));
  const kur6 = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 6 });
  const dmy = (iso) => /^\d{4}-\d{2}-\d{2}$/.test(iso) ? iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4) : '';
  const SONUC = { gelir: '646', gider: '656', yok: '—' };
  const reset = () => { ['net', 'varlikEski', 'varlikYeni', 'kaynakEski', 'kaynakYeni', 'gelir', 'gider'].forEach((k) => out(k, '—')); plan.replaceChildren(); kayitBody.replaceChildren(); wrap.hidden = true; };
  const fail = (m) => { reset(); err.textContent = m; err.hidden = false; };

  // Satır denetimi (Calculator::satirHatasi ile aynı sıra ve metinler); geçerliyse null
  const satirHatasi = (s, kayitKur) => {
    const no = s.satir;
    if (!Object.prototype.hasOwnProperty.call(J.TURLER, s.tur)) return no + '. satırın hesap türünü seçin.';
    if (!J.DOVIZLER.includes(s.doviz)) return no + '. satırın döviz cinsini seçin.';
    if (Number.isNaN(s.tutar) || !(s.tutar > 0) || s.tutar > 1e12) return no + '. satırın döviz tutarını girin (0\'dan büyük).';
    if (Number.isNaN(s.kayit) || s.kayit < 0 || s.kayit > 1e13 || (kayitKur && !(s.kayit > 0))) return no + '. satırın ' + (kayitKur ? 'kayıt kurunu (0\'dan büyük)' : 'kayıtlı TL değerini (0 veya pozitif)') + ' girin.';
    if (Number.isNaN(s.kur) || !(s.kur > 0) || s.kur > 1e6) return no + '. satırın değerleme kurunu girin (0\'dan büyük, ör. 42,8623).';
    return null;
  };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; Calculator::formul ile aynı girdiler). Geçersiz satırda ya da formül
  // yoksa/hata verirse null: aşağıdaki yedek hesap aynı sırayla aynı hatayı verir.
  const FR = window.Formul ? window.Formul.arac('dovizdegerleme') : null;
  const formulHesap = (satirlar, kayitKur) => {
    if (!FR || satirlar.some((s) => satirHatasi(s, kayitKur) !== null)) return null;
    const c = FR.hesapla({ satirlar: satirlar.map((s) => ({ tur: s.tur, kaynak: J.TURLER[s.tur][2] ? 1 : 0, tutar: s.tutar, kayit: s.kayit, kur: s.kur })),
      kayit_kur: kayitKur ? 1 : 0 }, C.params);
    if (!c || !c.rows || !Array.isArray(c.rows.satirlar) || c.rows.satirlar.length !== satirlar.length || !c.kayitlar || !Array.isArray(c.kayitlar.satirlar)) return null;
    const rows = satirlar.map((s, i) => {
      const r = c.rows.satirlar[i], [ad, hesap] = J.TURLER[s.tur];
      return { no: s.satir, ad, hesap, doviz: s.doviz, tutar: s.tutar, eski: r.eski, kur: s.kur, yeni: r.yeni, fark: r.fark, sonuc: r.sonuc };
    });
    const kayitlar = c.kayitlar.satirlar.filter((k) => k.sira !== 0 && J.TURLER[k.tur])
      .map((k) => (k.sonuc === 'gelir' ? [J.TURLER[k.tur][1], J.GELIR, k.tutar] : [J.GIDER, J.TURLER[k.tur][1], k.tutar]));
    return { rows, gelir: c.gelir, gider: c.gider, net: c.net, varlikEski: c.varlikEski, varlikYeni: c.varlikYeni, kaynakEski: c.kaynakEski, kaynakYeni: c.kaynakYeni, kayitlar };
  };

  const hesapla = (satirlar, kayitKur) => {
    if (!satirlar.length) throw new Error('En az bir dövizli hesabın tutarını, kayıtlı değerini ve değerleme kurunu girin.');
    if (satirlar.length > AZAMI) throw new Error('En fazla ' + AZAMI + ' satır girilebilir.');
    const rows = [], kayit = new Map(), t = { gelir: 0, gider: 0, varlikEski: 0, varlikYeni: 0, kaynakEski: 0, kaynakYeni: 0 };
    for (const s of satirlar) {
      const no = s.satir, h = satirHatasi(s, kayitKur);
      if (h !== null) throw new Error(h);
      const [ad, hesap, kaynak] = J.TURLER[s.tur];
      const eski = kayitKur ? C.round2(s.tutar * s.kayit) : C.round2(s.kayit), yeni = C.round2(s.tutar * s.kur), fark = C.round2(yeni - eski);
      const gelirMi = kaynak ? fark < 0 : fark > 0, tutar = Math.abs(fark);
      if (tutar > 0) {
        const pair = gelirMi ? [hesap, J.GELIR] : [J.GIDER, hesap], key = pair[0] + '|' + pair[1];
        kayit.set(key, [pair[0], pair[1], (kayit.has(key) ? kayit.get(key)[2] : 0) + tutar]);
        t[gelirMi ? 'gelir' : 'gider'] += tutar;
      }
      t[kaynak ? 'kaynakEski' : 'varlikEski'] += eski; t[kaynak ? 'kaynakYeni' : 'varlikYeni'] += yeni; // varlık ve kaynaklar ayrı
      rows.push({ no, ad, hesap, doviz: s.doviz, tutar: s.tutar, eski, kur: s.kur, yeni, fark, sonuc: tutar > 0 ? (gelirMi ? 'gelir' : 'gider') : 'yok' });
    }
    return { rows, gelir: C.round2(t.gelir), gider: C.round2(t.gider), net: C.round2(t.gelir - t.gider), varlikEski: C.round2(t.varlikEski), varlikYeni: C.round2(t.varlikYeni), kaynakEski: C.round2(t.kaynakEski), kaynakYeni: C.round2(t.kaynakYeni),
      kayitlar: [...kayit.values()].map((k) => [k[0], k[1], C.round2(k[2])]) };
  };

  const calc = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    const kayitKur = radio('kayit_turu') === 'kur';
    root.querySelectorAll('[data-kayit-lbl]').forEach((el) => { el.textContent = kayitKur ? 'Kayıt kuru' : 'Kayıtlı TL değer'; });
    const tarih = dmy(f.degerleme.value); out('tarih', tarih ? ' (' + tarih + ')' : '');
    reset();
    const liste = [];
    const rows = body.querySelectorAll('[data-satir]');
    for (let i = 0; i < rows.length; i++) {
      const v = (n) => rows[i].querySelector('[name="' + n + '[]"]').value.trim();
      const x = { tur: v('tur'), doviz: v('doviz'), tutar: v('tutar'), kayit: v('kayit'), kur: v('kur') }, no = i + 1;
      if (x.tutar === '' && x.kayit === '' && x.kur === '') continue;
      const n = {};
      for (const c of ['tutar', 'kayit', 'kur']) {
        n[c] = C.num(x[c]);
        if (n[c] !== null && Number.isNaN(n[c])) return fail(no + '. satırın tutarlarını yalnızca rakam ve ondalık için virgülle girin (ör. 42,8623).');
      }
      liste.push({ tur: x.tur, doviz: x.doviz, tutar: n.tutar ?? NaN, kayit: n.kayit ?? NaN, kur: n.kur ?? NaN, satir: no });
    }
    if (!liste.length) return;
    let s;
    try { s = formulHesap(liste, kayitKur) || hesapla(liste, kayitKur); } catch (e) { return fail(e.message); }
    out('net', (s.net < 0 ? '−' : '') + T(Math.abs(s.net))); ['varlikEski', 'varlikYeni', 'kaynakEski', 'kaynakYeni'].forEach((k) => out(k, T(s[k]))); out('gelir', T(s.gelir)); out('gider', T(s.gider));
    plan.replaceChildren(...s.rows.map((r) => {
      const tr = document.createElement('tr');
      tr.append(C.td(String(r.no)), C.td(r.hesap), C.td(r.doviz), C.td(C.tl(r.tutar), 'r'), C.td(C.tl(r.eski), 'r'), C.td(kur6(r.kur), 'r'), C.td(C.tl(r.yeni), 'r'), C.td(sgn(r.fark), 'r'), C.td(SONUC[r.sonuc]));
      return tr;
    }));
    kayitBody.replaceChildren(...s.kayitlar.map((k) => { const tr = document.createElement('tr'); tr.append(C.td(k[0]), C.td(k[1]), C.td(C.tl(k[2]), 'r')); return tr; }));
    wrap.hidden = false;
  };

  const renumber = () => {
    const rows = body.querySelectorAll('[data-satir]');
    rows.forEach((r, i) => {
      const n = i + 1;
      r.querySelector('[data-no]').textContent = n + '. hesap';
      r.querySelector('[name="tur[]"]').setAttribute('aria-label', n + '. hesap türü');
      r.querySelector('[name="doviz[]"]').setAttribute('aria-label', n + '. hesap döviz cinsi');
      r.querySelector('[name="tutar[]"]').setAttribute('aria-label', n + '. hesap döviz tutarı');
      r.querySelector('[name="kayit[]"]').setAttribute('aria-label', n + '. hesap ' + (radio('kayit_turu') === 'kur' ? 'kayıt kuru' : 'kayıtlı tl değer'));
      r.querySelector('[name="kur[]"]').setAttribute('aria-label', n + '. hesap değerleme kuru');
      const b = r.querySelector('[data-sil]'); b.hidden = rows.length <= 1; b.setAttribute('aria-label', n + '. hesabı sil');
    });
    ekle.hidden = rows.length >= AZAMI;
  };
  ekle.addEventListener('click', () => {
    const rows = body.querySelectorAll('[data-satir]'); if (rows.length >= AZAMI) return;
    const r = rows[rows.length - 1].cloneNode(true);
    r.querySelectorAll('input').forEach((x) => { x.value = ''; });
    body.append(r); renumber(); r.querySelector('input').focus();
  });
  body.addEventListener('click', (e) => {
    const b = e.target.closest('[data-sil]'); if (!b || body.querySelectorAll('[data-satir]').length <= 1) return;
    b.closest('[data-satir]').remove(); renumber(); calc();
  });
  f.addEventListener('input', calc);
  f.addEventListener('change', (e) => { if (e.target.name === 'kayit_turu') renumber(); calc(); });
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  // Kip: "TCMB kurlarını değerleme gününe göre doldur" — Calculator::tcmbDoldur ile aynı seçim ve metinler. Kurlar aracın kendi adresinden
  // (/araclar/{slug}/kur?esas=gecerli; sunucu TCMB'den alır) gelir; alınamazsa satırlara dokunulmaz.
  const tcmbBtn = root.querySelector('[data-tcmb]'), tcmbNot = root.querySelector('[data-tcmb-not]'), tcmbHata = root.querySelector('[data-tcmb-hata]');
  const fmt6 = (n) => C.fmt(n, 6);
  const tcmbGoster = (not, hata) => {
    tcmbNot.textContent = not || ''; tcmbNot.hidden = !not;
    tcmbHata.textContent = hata || ''; tcmbHata.hidden = !hata;
  };
  if (tcmbBtn && root.dataset.kurUrl) {
    tcmbBtn.addEventListener('click', async (e) => {
      e.preventDefault();
      const tarih = f.degerleme.value.trim();
      const rows = [...body.querySelectorAll('[data-satir]')];
      const hedef = rows.filter((r) => r.querySelector('[name="tutar[]"]').value.trim() !== '' || r.querySelector('[name="kayit[]"]').value.trim() !== '');
      if (!hedef.length) return tcmbGoster(null, 'Doldurulacak satır yok: önce döviz tutarını ya da kayıtlı değeri girin.');
      // Bekleme göstergesi: önbellekte olmayan gün için TCMB yanıtı 3–10 sn sürebilir (tur başına ~3,1 sn TLS el sıkışması).
      const etiket = tcmbBtn.textContent;
      tcmbBtn.disabled = true; tcmbBtn.setAttribute('aria-busy', 'true'); tcmbBtn.textContent = 'Kurlar alınıyor…';
      tcmbGoster('TCMB\'den kurlar alınıyor (birkaç saniye sürebilir)…', null);
      let gun = null;
      try {
        const res = await fetch(root.dataset.kurUrl + '?esas=gecerli&tarih=' + encodeURIComponent(tarih), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        gun = await res.json();
      } catch (_) { gun = null; }
      tcmbBtn.disabled = false; tcmbBtn.removeAttribute('aria-busy'); tcmbBtn.textContent = etiket;
      if (!gun || (gun.durum === 'gecersiz')) return tcmbGoster(null, gun && gun.mesaj ? 'Değerleme günü: ' + gun.mesaj : 'TCMB kurları şu an alınamadı. Lütfen biraz sonra yeniden deneyin; kur tahmin edilmez.');
      if (!gun.tarih) return tcmbGoster(null, gun.mesaj || 'TCMB kurları alınamadı.');
      let dolan = 0, atlanan = 0;
      // Yıl sonu (31 Aralık): tebliğ listesindeki tek kur (döviz alış) kasa dahil tüm satırlara (590 s. VUK GT md. 3) — Calculator::tcmbDoldur ile aynı.
      const yilSonu = /^\d{4}-12-31$/.test(tarih);
      for (const r of hedef) {
        const dv = r.querySelector('[name="doviz[]"]').value, satir = dv === 'Diğer' ? null : (gun.kurlar[dv] || null);
        if (!satir) { atlanan++; continue; }
        const v = (!yilSonu && r.querySelector('[name="tur[]"]').value === 'kasa' && typeof satir.efektif_alis === 'number') ? satir.efektif_alis : satir.doviz_alis;
        if (typeof v !== 'number') { atlanan++; continue; }
        r.querySelector('[name="kur[]"]').value = fmt6(v / satir.birim);
        dolan++;
      }
      let not = dmy(tarih) + ' günü geçerli TCMB kurları (' + dmy(gun.tarih) + ' tarihinde ilan edilen) ile ' + dolan + ' satırın değerleme kuru dolduruldu: '
        + (yilSonu ? 'yıl sonu değerlemesinde Bakanlık tebliğinin listesindeki tek kur (TCMB döviz alış) kasa dahil tüm satırlara yazıldı (yıl sonu VUK Genel Tebliği; 2025 için 590 Sıra No.lu Tebliğ md. 3).'
          : 'kasa satırlarında efektif alış, diğerlerinde döviz alış kuru.') + (atlanan > 0 ? ' ' + atlanan + ' satırın kurunu elle girin ("Diğer" döviz ya da TCMB listesinde yok).' : '');
      if (gun.durum === 'eski' && gun.notlar && gun.notlar[0]) not = gun.notlar[0] + ' ' + not;
      tcmbGoster(not, null);
      calc();
    });
  }

  renumber();
  if ([...f.querySelectorAll('[name="tutar[]"]')].some((x) => x.value.trim())) calc();
});
