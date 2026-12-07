/* Büyük başvuru tablolarına (table.tbl-suzgec; App\Core\OranTablolari) arama/süzme kutusu ekler.
   JS kapalıyken tablo tamdır; kutu yalnız burada oluşturulur.
   Eşleşme ortak çekirdekle yapılır (window.TextMatch, assets/js/textmatch.js; PHP App\Core\TextMatch ile aynı kurallar):
   Türkçe karakter/büyük harf farkı, ek ve kök, önek, yazım hatası ve ortak eş anlamlı sözlük ('genel' bölümü,
   app/data/es_anlamlilar.php; sayfadaki #tablo-suzgec-esanlam JSON bloğundan). Sorgudaki her terim satırın metninde ya da
   üst satırlarının (grup başlıkları) metninde geçmeli (satır ağırlığı 2, üst satırlar 1). Üst satır ilk hücredeki koddan
   bulunur: "1.1.1" → "1.1" → "1" (amortisman), "100" → "10" → "1" (hesap planı), "170–177" → "17". Başlık satırları (tr.grup)
   altında eşleşen satır varsa ya da kendisi eşleşiyorsa görünür. Kod sorgusu ("6.1", "191") kodla başlayan satırları ve alt
   satırlarını getirir. textmatch.js yüklenemezse eski basit kural (her sözcük satır metninde sözcük başı) çalışır.
   Derin bağlantı (site araması): ?ara=<sorgu> kutuyu doldurup süzer; kişisel veri biçimi (sorgunun herhangi bir yerinde TCKN,
   VKN, IBAN, e-posta, telefon) doldurulmaz (Search::kisiselTur ile aynı kural, personalKind). Adresteki çapa (#hp-600) satırı süzgeçte gizli kalırsa
   süzgeç kaldırılır; vurgu/kaydırma assets/js/derin-baglanti.js'tedir. */
(() => {
  'use strict';
  const tablolar = document.querySelectorAll('table.tbl-suzgec');
  if (!tablolar.length) return;
  const TM = window.TextMatch || null;

  let esAnlam = [];
  const veri = document.getElementById('tablo-suzgec-esanlam');
  if (veri) {
    try { const j = JSON.parse(veri.textContent || '[]'); if (Array.isArray(j)) esAnlam = j; } catch (e) { esAnlam = []; }
  }

  const norm = (s) => String(s)
    .replace(/İ/g, 'i').replace(/I/g, 'ı').toLocaleLowerCase('tr')
    .replace(/ı/g, 'i').replace(/ş/g, 's').replace(/ğ/g, 'g').replace(/ü/g, 'u').replace(/ö/g, 'o').replace(/ç/g, 'c')
    .replace(/â/g, 'a').replace(/î/g, 'i').replace(/û/g, 'u').replace(/ê/g, 'e').replace(/̇/g, '')
    .replace(/[^a-z0-9.%]+/g, ' ').trim();

  // Kişisel veri biçimi: App\Core\Search::kisiselTur ve assets/js/search.js personalKind ile BİREBİR aynı (test denetler).
  const personalKind = (q) => {
    const tc = (d) => {
      if (!/^[1-9]\d{10}$/.test(d)) return false;
      const h = Array.from(d, Number);
      const t = h[0] + h[2] + h[4] + h[6] + h[8], c = h[1] + h[3] + h[5] + h[7];
      return (((t * 7 - c) % 10) + 10) % 10 === h[9] && h.slice(0, 10).reduce((a, b) => a + b, 0) % 10 === h[10];
    };
    const vk = (d) => {
      if (!/^\d{10}$/.test(d)) return false;
      const h = Array.from(d, Number);
      let t = 0;
      for (let i = 0; i < 9; i++) {
        const x = (h[i] + 9 - i) % 10;
        if (x === 0) continue;
        const p = (x * 2 ** (9 - i)) % 9;
        t += p === 0 ? 9 : p;
      }
      return (10 - (t % 10)) % 10 === h[9];
    };
    const raw = String(q).replace(/\p{Cf}+/gu, '').normalize('NFKC').replace(/\s/g, ' ');
    const s = raw.replace(/[\s.\-/]+/g, '').toUpperCase();
    if (/TR\d{24}/.test(s) || /(?<![A-Z0-9])TR\d{2}[0-9A-Z]{20,26}/.test(s)) return 'iban';
    if (/[^\s@]+@[^\s@]+\.[a-z]{2,}/i.test(raw)) return 'eposta';
    for (const d of raw.match(/\d+/g) || []) {
      if (d.length === 11 && d[0] !== '0') return 'tckn';
      if (d.length === 10) return 'vkn';
    }
    if (/^[\d\s.\-]+$/.test(raw)) {
      const d = raw.replace(/\D+/g, '');
      if (d.length === 11 && d[0] !== '0') return 'tckn';
      if (d.length === 10) return 'vkn';
    }
    const merge = (t) => t.replace(/(\d)[\s.\-]+(?=\d)/g, '$1');
    const guarded = merge(raw.replace(/(?<![\d.,])((?:19|20)\d{2}|\d{1,3}(?:\.\d{3})+(?:,\d+)?)(?![\d.,])/g, '|$1|'));
    const open = /(?<![\d.,])\d{1,3}(?:\.\d{3})+(?:,\d+)?(?![\d.,])/.test(raw) ? '' : merge(raw);
    for (const [t, vknToo] of [[guarded, true], [open, false]]) {
      for (const d of t.match(/\d+/g) || []) {
        if (d.length === 11 && tc(d)) return 'tckn';
        if (vknToo && d.length === 10 && vk(d)) return 'vkn';
      }
    }
    if (/(?<!\d)(?:\+?90[\s.\-]*)?(?:0[\s.\-]*)?\(?[2-5]\d{2}\)?[\s.\-]*\d{3}[\s.\-]*\d{2}[\s.\-]*\d{2}(?!\d)/.test(raw)) return 'telefon';
    return null;
  };
  let adresSorgu = '';
  try { adresSorgu = (new URLSearchParams(location.search).get('ara') || '').trim().slice(0, 80); } catch (e) { adresSorgu = ''; }
  if (personalKind(adresSorgu)) adresSorgu = '';
  let capa = '';
  try { capa = decodeURIComponent(location.hash.slice(1)); } catch (e) { capa = ''; }

  const kodOf = (tr) => {
    const c = tr.cells[0];
    const m = c ? c.textContent.trim().match(/^[\d.]+/) : null;
    return m ? m[0].replace(/\.$/, '') : '';
  };
  const ustKod = (k, nokta) => {
    if (!k) return '';
    if (nokta) return k.includes('.') ? k.slice(0, k.lastIndexOf('.')) : '';
    return k.length > 1 && /^\d+$/.test(k) ? k.slice(0, -1) : '';
  };

  let sira = 0;
  tablolar.forEach((tablo) => {
    const satirlar = Array.from(tablo.tBodies[0] ? tablo.tBodies[0].rows : []);
    if (!satirlar.length) return;
    // Kod hiyerarşisi: amortisman listesinde noktalı ("1.1.1"), hesap planında basamaklı ("100" → "10" → "1")
    const nokta = tablo.classList.contains('tbl-amortisman');
    const kodlar = new Map();
    const bilgi = satirlar.map((tr) => {
      const kod = kodOf(tr);
      const aralik = tr.cells[0] ? tr.cells[0].textContent.match(/^\d+\s*[–-]\s*(\d+)/) : null;
      // Hücreler boşlukla birleşir (tr.textContent "100" + "Kasa" → "100Kasa" yapıyor, sözcük araması bozuluyordu)
      const metin = Array.from(tr.cells, (c) => c.textContent).join(' ').replace(/\s+/g, ' ').trim();
      const b = { tr, kod, son: aralik ? +aralik[1] : null, grup: tr.classList.contains('grup'), metin, nmetin: ' ' + norm(metin), ust: [] };
      if (kod && b.grup && !kodlar.has(kod)) kodlar.set(kod, b);
      return b;
    });
    let sonGrup = null;
    bilgi.forEach((b) => {
      // Üst satırlar: koddan; kodsuz tablolarda (damga, parametreler) bir önceki başlık satırı
      if (b.kod) {
        for (let u = ustKod(b.kod, nokta); u; u = ustKod(u, nokta)) { const x = kodlar.get(u); if (x && x !== b) b.ust.push(x); }
        if (!b.ust.length && !b.grup && sonGrup && !sonGrup.kod) b.ust.push(sonGrup);
      } else if (!b.grup && sonGrup) {
        b.ust.push(sonGrup);
      }
      if (b.grup) sonGrup = b;
      b.ustMetin = b.ust.map((u) => u.metin).join(' ');
      b.tamMetin = b.nmetin + b.ust.map((u) => u.nmetin).join(' ');
    });
    const alanlar = (b) => [[b.metin, 2], [b.ustMetin, 1]];

    const id = 'tablo-suzgec-' + (++sira);
    const kutu = document.createElement('div');
    kutu.className = 'tablo-suzgec';
    const etiket = document.createElement('label');
    etiket.setAttribute('for', id);
    etiket.textContent = 'Tabloda ara';
    const girdi = document.createElement('input');
    girdi.type = 'search';
    girdi.id = id;
    girdi.autocomplete = 'off';
    girdi.maxLength = 80;
    girdi.placeholder = tablo.classList.contains('tbl-hesap-plani') ? 'Kod ya da hesap adı (ör. 191, kasa)'
      : tablo.classList.contains('tbl-amortisman') ? 'Kıymet adı ya da sıra no (ör. bilgisayar, 6.1)' : 'Ad ya da tutar';
    const durum = document.createElement('p');
    durum.className = 'meta-line tablo-suzgec-durum';
    durum.setAttribute('role', 'status');
    durum.setAttribute('aria-live', 'polite');
    kutu.append(etiket, girdi, durum);
    const kap = tablo.closest('.table-wrap') || tablo;
    kap.parentNode.insertBefore(kutu, kap);

    const uygula = () => {
      const q = girdi.value.trim();
      const kodSorgu = /^\d+(?:\.\d+)*\.?$/.test(q) ? q.replace(/\.$/, '') : null;
      let eslesen = null;
      if (q && kodSorgu === null) {
        if (TM) {
          eslesen = new Set(TM.filter(bilgi, q, alanlar, esAnlam, { keepOrder: true }));
        } else {
          const kelimeler = norm(q).split(' ').filter(Boolean);
          eslesen = new Set(bilgi.filter((b) => kelimeler.every((w) => b.tamMetin.includes(' ' + w))));
        }
      }
      let adet = 0;
      const gorunur = new Set();
      bilgi.forEach((b) => {
        let ok;
        if (!q) ok = true;
        else if (kodSorgu !== null) ok = !!b.kod && (nokta ? (b.kod === kodSorgu || b.kod.startsWith(kodSorgu + '.'))
          : (b.kod.startsWith(kodSorgu) || (b.son !== null && kodSorgu.length === b.kod.length && +kodSorgu >= +b.kod && +kodSorgu <= b.son)));
        else ok = eslesen.has(b);
        if (ok) {
          gorunur.add(b);
          b.ust.forEach((u) => gorunur.add(u));
          if (!b.grup) adet++;
        }
      });
      bilgi.forEach((b) => { b.tr.hidden = !gorunur.has(b); });
      durum.textContent = q ? (adet ? adet + ' satır bulundu.' : 'Sonuç yok. Farklı bir kelime ya da kod deneyin.') : '';
    };
    let zaman = 0;
    girdi.addEventListener('input', () => { clearTimeout(zaman); zaman = setTimeout(uygula, 120); });
    girdi.addEventListener('search', uygula);

    // Derin bağlantı: ?ara= süzgeci doldurur; çapalı satır bu süzgeçte gizli kalırsa süzgeç kaldırılır (çapa önceliklidir).
    if (adresSorgu) {
      girdi.value = adresSorgu;
      uygula();
      const hedef = capa ? document.getElementById(capa) : null;
      if (hedef && tablo.contains(hedef) && hedef.hidden) {
        girdi.value = '';
        uygula();
      }
    }
  });
})();
