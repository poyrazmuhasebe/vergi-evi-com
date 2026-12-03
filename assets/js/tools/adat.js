/* Adat Hesaplama — app/tools/adat/Calculator.php ile birebir aynı hesap (views/index.php, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-adat]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form');
  let J = {}; try { J = JSON.parse(document.getElementById('adat-js').textContent); } catch (_) { J = {}; }
  const AZAMI = J.AZAMI || 1000, AZAMI_KARAKTER = J.AZAMI_KARAKTER || 100000;
  const o = (k) => root.querySelector('[data-o="' + k + '"]');
  const out = (k, v) => { const el = o(k); if (el) el.textContent = v; };
  const planWrap = document.querySelector('[data-plan-wrap]'), body = document.querySelector('[data-plan]'), tfoot = document.querySelector('[data-tfoot]');
  const tlx = (n) => C.tl(n) + ' TL';
  const ba = (b) => (b > 0 ? 'B' : b < 0 ? 'A' : '');
  const SP = '[\\s\\u00a0\\u202f\\ufeff]';
  const kirp = (s) => String(s).replace(new RegExp('^' + SP + '+|' + SP + '+$', 'g'), '');
  const tlFmt0 = (n) => C.tl(n, 0);

  // Calculator::gunNo
  const gunNo = (s) => {
    s = kirp(s);
    let m = /^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T]\d{1,2}:\d{2}(?::\d{2})?)?$/.exec(s), y, mo, g;
    if (m) { y = +m[1]; mo = +m[2]; g = +m[3]; } else {
      m = /^(\d{1,2})[./-](\d{1,2})[./-](\d{4})(?: \d{1,2}:\d{2}(?::\d{2})?)?$/.exec(s);
      if (!m) return null;
      y = +m[3]; mo = +m[2]; g = +m[1];
    }
    if (y < 1900 || y > 2200 || mo < 1 || mo > 12 || g < 1) return null;
    const t = Date.UTC(y, mo - 1, g), d = new Date(t);
    if (d.getUTCMonth() !== mo - 1 || d.getUTCDate() !== g) return null;
    return Math.floor(t / 86400000);
  };
  const fd = (n) => C.fd(new Date(n * 86400000));
  // Calculator::tutar — hücre içindeki boşluk atılır (yalnız sekme / noktalı virgül ayraçlı satırlarda; boşluk ayraçlı satırda boşluk ayraçtır)
  const tutar = (s) => {
    s = String(s).replace(/(TL|TRY|₺)/giu, '').replace(new RegExp(SP + '+', 'gu'), '');
    return s === '' ? null : C.num(s);
  };

  // Calculator::belirsiz, binlikGibi
  const belirsiz = (no) => no + '. satır: boşlukla ayrılmış satırda tutar belirsiz (açıklamadaki sayı ya da binlik boşluğu tutar sanılabilir); sütunları sekme (Excel) ya da noktalı virgülle ayırın, tutarda binlik ayracı olarak nokta kullanın.';
  const binlikGibi = (a, b) => /^[+-]?[1-9]\d{0,2}$/.test(a) && /^\d{3}(?:[.,]\d+)?$/.test(b);

  // Calculator::oku
  const oku = (metin) => {
    metin = String(metin).replace(/\r\n|\r/g, '\n');
    if (Array.from(metin).length > AZAMI_KARAKTER) throw new Error('Liste çok uzun (en fazla ' + tlFmt0(AZAMI_KARAKTER) + ' karakter).');
    const res = []; let baslik = false, ilk = true;
    metin.split('\n').forEach((line, i) => {
      const no = i + 1;
      if (kirp(line) === '') return;
      const ilkSatir = ilk; ilk = false;
      let cells, bosluk = false;
      if (line.includes('\t')) cells = line.split('\t');
      else if (line.includes(';')) cells = line.split(';');
      else {
        cells = kirp(line).split(new RegExp(SP + '+', 'u'));
        if (cells.length > 1 && /^\d{1,2}:\d{2}(?::\d{2})?$/.test(cells[1])) cells.splice(1, 1);
        cells = cells.filter((c) => !/^(TL|TRY|₺)$/iu.test(c));
        bosluk = true;
      }
      cells = cells.map(kirp);
      const gun = gunNo(cells[0] || '');
      if (gun === null) {
        if (ilkSatir && !/\d/.test(line)) { baslik = true; return; }
        throw new Error(no + '. satır: tarih okunamadı; GG.AA.YYYY biçiminde yazın (ör. 15.01.2026).');
      }
      if (res.length >= AZAMI) throw new Error('En fazla ' + tlFmt0(AZAMI) + ' hareket girilebilir.');
      const tut = [], acik = [], sayiHam = [];
      cells.slice(1).forEach((c) => {
        const v = tutar(c);
        if (v === null) tut.push(null);
        else if (!Number.isNaN(v)) {
          if (bosluk && acik.length && tut.length) throw new Error(belirsiz(no));
          tut.push(v); sayiHam.push(c);
        } else if (/\p{L}/u.test(c)) {
          if (bosluk && tut.length) throw new Error(belirsiz(no));
          acik.push(c);
        } else throw new Error(no + '. satır: tutar okunamadı; rakam ve ondalık için virgül kullanın (ör. 1.250,50).');
      });
      while (tut.length && tut[tut.length - 1] === null) tut.pop();
      if (bosluk && (tut.length > 2 || (tut.length === 2 && (acik.length || binlikGibi(sayiHam[0], sayiHam[1]))))) throw new Error(belirsiz(no));
      if (tut.length > 2) throw new Error(no + '. satır: tarihten sonra en çok iki tutar sütunu (borç, alacak) olabilir; bakiye ve belge no sütunlarını çıkarın.');
      let borc, alacak;
      if (tut.length === 1) { const v = tut[0]; [borc, alacak] = v >= 0 ? [v, 0] : [0, -v]; } else {
        borc = tut[0] ?? 0; alacak = tut[1] ?? 0;
        if (borc < 0 || alacak < 0) throw new Error(no + '. satır: borç ve alacak sütunlarına eksi tutar yazmayın.');
      }
      if (borc === 0 && alacak === 0) throw new Error(no + '. satır: tutar eksik ya da 0.');
      if (borc > 1e13 || alacak > 1e13) throw new Error(no + '. satır: tutar çok büyük.');
      res.push({ gun, borc, alacak, no, aciklama: Array.from(acik.join(' ')).slice(0, 120).join('') });
    });
    if (!res.length) throw new Error('Hareket listesine en az bir satır girin (tarih ve tutar).');
    return { hareketler: res, baslik };
  };

  const oranlar = C.kdvOranlari();
  const oranMetni = () => { const p = oranlar.map((x) => C.pct(x)); const son = p.pop(); return (p.length ? p.join(', ') + ' veya ' : '') + son; };

  // Calculator::hesap
  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa sıralama, adat cetveli, toplamlar, faiz ve fatura onunla; yoksa/bozuksa
  // aşağıdaki yedek hesap. Liste okuma ile kapanış / gün esası / KDV denetimleri burada (formül doğrulamalarından sonra, koddaki sırayla).
  const FR = window.Formul ? window.Formul.arac('adat') : null;
  const iso = (n) => new Date(n * 86400000).toISOString().slice(0, 10);
  const isoFd = (v) => (typeof v === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(v) ? v.slice(8, 10) + '.' + v.slice(5, 7) + '.' + v.slice(0, 4) : null);
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const SAYI = ['borc', 'alacak', 'sonBakiye', 'borcAdat', 'alacakAdat', 'netAdat', 'borcFaiz', 'alacakFaiz', 'faiz', 'toplamGun', 'matrah', 'kdv', 'toplam'];
  const formul = (har, kapanis, oran, esas, kdvOrani) => {
    if (!FR || !har.every((x) => Number.isFinite(x.borc) && Number.isFinite(x.alacak))) return null;
    return FR.hesapla({ hareketler: har.map((x, i) => ({ sira: i + 1, tarih: iso(x.gun), borc: x.borc, alacak: x.alacak })), kapanis: iso(kapanis), oran: sn(oran),
      esas: esas === 365 || esas === 360 ? esas : 365, kdv_var: kdvOrani === null ? 0 : 1, kdv_orani: kdvOrani === null ? 0 : sn(kdvOrani) });
  };
  const formulSonuc = (R, har, kapanis, oran, esas, kdvOrani) => {
    if (!R || !SAYI.every((k) => typeof R[k] === 'number') || !['yok', 'borc', 'alacak'].includes(R.yon) || isoFd(R.ilk) === null
      || !R.cetvel || !Array.isArray(R.cetvel.satirlar) || R.cetvel.satirlar.length !== har.length) return null;
    const rows = R.cetvel.satirlar.map((r) => {
      const x = har[r.sira - 1];
      return x && { tarih: isoFd(r.hareket_tarihi), aciklama: x.aciklama, borc: x.borc, alacak: x.alacak, bakiye: r.bakiye, gun: r.gun, borcAdat: r.borc_adat, alacakAdat: r.alacak_adat };
    });
    if (!rows.every((r) => r && r.tarih !== null && ['bakiye', 'gun', 'borcAdat', 'alacakAdat'].every((k) => typeof r[k] === 'number'))) return null;
    return {
      rows, borc: R.borc, alacak: R.alacak, sonBakiye: R.sonBakiye, borcAdat: R.borcAdat, alacakAdat: R.alacakAdat, netAdat: R.netAdat,
      borcFaiz: R.borcFaiz, alacakFaiz: R.alacakFaiz, faiz: R.faiz, yon: R.yon, ilk: isoFd(R.ilk), kapanis: fd(kapanis), toplamGun: R.toplamGun,
      fatura: { matrah: R.matrah, kdvOrani, kdv: R.kdv, toplam: R.toplam },
    };
  };
  const hesap = (har, kapanis, oran, esas, kdvOrani) => {
    const R = formul(har, kapanis, oran, esas, kdvOrani); // doğrulama hatası (liste boş, oran) burada fırlar
    if (!(Number.isFinite(oran) && oran > 0 && oran <= 1000)) throw new Error("Yıllık faiz oranını girin (0'dan büyük, en fazla %1.000).");
    const h = har.map((x, i) => [x, i]).sort((a, b) => a[0].gun - b[0].gun || a[1] - b[1]).map((x) => x[0]);
    h.forEach((x) => { if (x.gun > kapanis) throw new Error(x.no + '. satır: hareket tarihi kapanış tarihinden (' + fd(kapanis) + ') sonra; kapanış tarihini ileri alın ya da satırı çıkarın.'); });
    if (esas !== 365 && esas !== 360) throw new Error('Gün esasını 365 veya 360 seçin.');
    if (kdvOrani !== null && !oranlar.includes(kdvOrani)) throw new Error('KDV oranı ' + oranMetni() + ' olmalıdır.');
    const F = formulSonuc(R, har, kapanis, oran, esas, kdvOrani);
    if (F) return F;
    let bakiye = 0, tB = 0, tA = 0, bA = 0, aA = 0;
    const rows = h.map((x, i) => {
      bakiye += x.borc - x.alacak;
      const gun = (i + 1 < h.length ? h[i + 1].gun : kapanis) - x.gun, adat = Math.abs(bakiye) * gun;
      const b = bakiye > 0 ? adat : 0, a = bakiye < 0 ? adat : 0;
      tB += x.borc; tA += x.alacak; bA += b; aA += a;
      return { tarih: fd(x.gun), aciklama: x.aciklama, borc: x.borc, alacak: x.alacak, bakiye, gun, borcAdat: b, alacakAdat: a };
    });
    const bolen = esas * 100, net = bA - aA, faiz = net * oran / bolen, matrah = C.round2(Math.abs(faiz));
    const kdv = kdvOrani === null ? 0 : C.round2(matrah * kdvOrani / 100);
    return {
      rows, borc: tB, alacak: tA, sonBakiye: bakiye, borcAdat: bA, alacakAdat: aA, netAdat: net,
      borcFaiz: bA * oran / bolen, alacakFaiz: aA * oran / bolen, faiz, yon: matrah === 0 ? 'yok' : faiz > 0 ? 'borc' : 'alacak',
      ilk: fd(h[0].gun), kapanis: fd(kapanis), toplamGun: kapanis - h[0].gun,
      fatura: { matrah, kdvOrani, kdv, toplam: C.round2(matrah + kdv) },
    };
  };

  // Calculator::alan
  const alan = (m) => m.includes('kapanış tarihinden') ? ['hareketler', 'kapanis']
    : /^(\d+\. satır|Hareket listesine|Liste çok|En fazla)/.test(m) ? ['hareketler']
      : m.startsWith('Yıllık faiz') ? ['oran'] : m.startsWith('Adat kapanış') ? ['kapanis']
        : m.startsWith('Gün esası') ? ['esas'] : m.startsWith('KDV') ? ['kdvoran'] : [];

  const YON = {
    borc: 'Net borç adatı: faiz hesabın borçlusu tarafından ödenir; faturayı hesabı tutan (alacaklı) taraf düzenler.',
    alacak: 'Net alacak adatı: faiz hesabı tutan taraf tarafından ödenir; faturayı karşı taraf düzenler.',
    yok: 'Borç ve alacak adatları birbirini karşılıyor; faiz doğmuyor.',
  };
  const BOS = 'Hareketleri yapıştırın; adat cetveli, net faiz ve fatura özeti burada görünür.';
  const KEYS = ['faiz', 'donem', 'ba', 'bakiye', 'borcAdat', 'alacakAdat', 'netAdat', 'faizler', 'faiz2', 'matrah', 'kdv', 'toplam'];
  let last = null;
  const temizle = (yon) => {
    KEYS.forEach((k) => out(k, '—')); out('yon', yon); out('kdvoran', '');
    body.replaceChildren(); tfoot.replaceChildren(); planWrap.hidden = true; o('baslik').hidden = true;
  };
  const tr = (cells, cls) => { const t = document.createElement('tr'); if (cls) t.className = cls; t.append(...cells); return t; };

  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    C.clearErrors(f); last = null;
    const metin = f.hareketler.value;
    if (kirp(metin) === '') { temizle(BOS); return; }
    try {
      const ok = oku(metin);
      const oran = C.num(f.oran.value.replace(/%/g, '').trim());
      if (oran === null || !Number.isFinite(oran) || oran <= 0 || oran > 1000) throw new Error("Yıllık faiz oranını girin (0'dan büyük, en fazla %1.000).");
      const kapanis = /^\d{4}-\d{2}-\d{2}$/.test(f.kapanis.value) ? gunNo(f.kapanis.value) : null;
      if (kapanis === null) throw new Error('Adat kapanış tarihini seçin.');
      const esasEl = f.querySelector('[name="esas"]:checked');
      let ko = null;
      if (f.kdv.checked) { ko = C.num(f.kdvoran.value); if (ko === null || Number.isNaN(ko)) ko = -1; }
      const s = hesap(ok.hareketler, kapanis, oran, esasEl ? +esasEl.value : 0, ko);
      out('faiz', tlx(Math.abs(s.faiz))); out('yon', YON[s.yon]);
      out('donem', s.ilk + ' – ' + s.kapanis + ' (' + s.toplamGun + ' gün)');
      out('ba', C.tl(s.borc) + ' / ' + C.tl(s.alacak));
      out('bakiye', C.tl(Math.abs(s.sonBakiye)) + ' ' + ba(s.sonBakiye));
      out('borcAdat', C.tl(s.borcAdat)); out('alacakAdat', C.tl(s.alacakAdat));
      out('netAdat', C.tl(Math.abs(s.netAdat)) + ' ' + ba(s.netAdat));
      out('faizler', C.tl(s.borcFaiz) + ' / ' + C.tl(s.alacakFaiz));
      out('faiz2', tlx(Math.abs(s.faiz)) + ' ' + ba(s.faiz));
      out('matrah', tlx(s.fatura.matrah)); out('kdv', tlx(s.fatura.kdv)); out('toplam', tlx(s.fatura.toplam));
      out('kdvoran', s.fatura.kdvOrani !== null ? '(' + C.pct(s.fatura.kdvOrani) + ')' : '(uygulanmadı)');
      o('baslik').hidden = !ok.baslik;
      const v = (n) => (n ? C.tl(n) : '');
      body.replaceChildren(...s.rows.map((r) => tr([C.td(r.tarih), C.td(r.aciklama), C.td(v(r.borc), 'r'), C.td(v(r.alacak), 'r'), C.td(C.tl(Math.abs(r.bakiye)), 'r'), C.td(ba(r.bakiye)), C.td(String(r.gun), 'r'), C.td(v(r.borcAdat), 'r'), C.td(v(r.alacakAdat), 'r')])));
      const t0 = C.td('Toplam'); t0.colSpan = 2;
      tfoot.replaceChildren(tr([t0, C.td(C.tl(s.borc), 'r'), C.td(C.tl(s.alacak), 'r'), C.td(C.tl(Math.abs(s.sonBakiye)), 'r'), C.td(ba(s.sonBakiye)), C.td(String(s.toplamGun), 'r'), C.td(C.tl(s.borcAdat), 'r'), C.td(C.tl(s.alacakAdat), 'r')], 'total'));
      planWrap.hidden = false;
      last = s;
    } catch (e) {
      temizle(BOS);
      C.markErrors(f, e.alan ? e.alan.split(',') : alan(e.message), e.message);
    }
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  // CSV formül enjeksiyonu: = + - @ ile başlayan metin hücresinin başına ' eklenir.
  const csvMetin = (s) => (/^[=+\-@]/.test(s) ? "'" + s : s);
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv('adat-cetveli.csv', [['Tarih', 'Açıklama', 'Borç', 'Alacak', 'Bakiye', 'B/A', 'Gün', 'Borç adatı', 'Alacak adatı'],
      ...last.rows.map((r) => [r.tarih, '"' + csvMetin(r.aciklama).replace(/"/g, '""') + '"', C.tl(r.borc), C.tl(r.alacak), C.tl(Math.abs(r.bakiye)), ba(r.bakiye), r.gun, C.tl(r.borcAdat), C.tl(r.alacakAdat)]),
      ['Toplam', '', C.tl(last.borc), C.tl(last.alacak), C.tl(Math.abs(last.sonBakiye)), ba(last.sonBakiye), last.toplamGun, C.tl(last.borcAdat), C.tl(last.alacakAdat)],
      [], ['Net faiz', C.tl(Math.abs(last.faiz)), ba(last.faiz)], ['Fatura matrahı', C.tl(last.fatura.matrah)], ['KDV', C.tl(last.fatura.kdv)], ['Fatura toplamı', C.tl(last.fatura.toplam)]]);
  });
  calc();
});
