/* kiraartis aracı istemci hesabı — app/tools/kiraartis/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   PHP sabitleri görünümdeki <script type="application/json" id="kiraartis-js"> bloğundan okunur. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const J = JSON.parse(document.getElementById('kiraartis-js').textContent); // PHP'den gelen sabitler (görünümdeki JSON blok)
  // app/tools/kiraartis/Calculator.php ile birebir aynı hesap ve aynı hata metinleri.
  const root = document.querySelector('[data-kiraa]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const T = JSON.parse(document.getElementById('kiraa-veri').textContent || '[]'), bugun = root.dataset.bugun;
  const AY = J.AY;
  const HM = J.HM;
  const TUR = J.TUR;
  const tbl = document.getElementById('kiraa-oranlar');
  const addM = (ym, n) => { const i = +ym.slice(0, 4) * 12 + +ym.slice(5, 7) - 1 + n; return String(Math.floor(i / 12)).padStart(4, '0') + '-' + String(i % 12 + 1).padStart(2, '0'); };
  const label = (ym) => AY[+ym.slice(5, 7) - 1] + ' ' + ym.slice(0, 4);
  const fd = (iso) => iso.slice(8, 10) + '.' + iso.slice(5, 7) + '.' + iso.slice(0, 4);
  const pct = (n) => '%' + C.tl(n), fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const expected = (ym) => { const d = new Date(Date.UTC(+ym.slice(0, 4), +ym.slice(5, 7) - 1, 3)), w = d.getUTCDay(); if (w === 6) d.setUTCDate(5); if (w === 0) d.setUTCDate(4); return d.toISOString().slice(0, 10); };
  // Tam yıl farkı: a'nın b yılındaki yıldönümü günü o ayın son gününe kırpılır (29 Şubat → 28 Şubat), sunucuyla aynı
  const fullYears = (a, b) => { const by = +b.slice(0, 4), m = +a.slice(5, 7), last = new Date(Date.UTC(by, m, 0)).getUTCDate(); const an = String(m).padStart(2, '0') + '-' + String(Math.min(+a.slice(8, 10), last)).padStart(2, '0'); const y = by - +a.slice(0, 4); return b.slice(5) < an ? y - 1 : y; };
  const status = (ym) => {
    const row = T.find((r) => r.kira === ym) || null, tarih = (row && row.bulten) || expected(ym);
    return { durum: row ? 'var' : (T.length && ym < T[0].kira ? 'once' : 'bekleniyor'), satir: row, veri: addM(ym, -1), tarih, gecti: !row && bugun > tarih };
  };
  const bekleMsg = (d) => !d || d.durum !== 'bekleniyor' ? '' : (d.gecti
    ? label(d.veri) + ' TÜFE verisi ' + fd(d.tarih) + ' tarihinde açıklanmış olmalı, ancak bu sitedeki tabloya henüz eklenmedi. ' + label(addM(d.veri, 1)) + ' yenilemeleri için TÜİK bültenindeki "12 aylık ortalamalara göre değişim" oranını kullanın.'
    : label(addM(d.veri, 1)) + ' yenilemelerine uygulanacak oran (' + label(d.veri) + ' TÜFE verisi) henüz açıklanmadı. Bu ayın oranı ' + fd(d.tarih) + ' tarihinde açıklanacak (yaklaşık tarih: TÜİK veriyi genellikle ayın 3\'ünde, hafta sonuna denk gelirse izleyen iş günü yayımlar; kesin tarih TÜİK Ulusal Veri Yayımlama Takvimi\'ndedir).');
  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/kiraartis/formul.json); yoksa ya da hata verirse aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('kiraartis') : null;
  const formulK = (kira, ym, yasal, karar, bas) => {
    if (!FR || !/^\d{4}-(0[1-9]|1[0-2])$/.test(ym)) return null;
    // Doğrulama hatası (Formul.DogrulamaHatasi, e.alan) olduğu gibi fırlar; formül kusurunda null → yedek hesap.
    const R = FR.hesapla({ kira, yil: +ym.slice(0, 4), ay: +ym.slice(5, 7), yasal, karar_var: karar === null ? 0 : 1, karar: karar === null ? 0 : karar,
      baslangic_var: bas === null ? 0 : 1, baslangic: bas === null ? '2000-01-01' : bas }, {});
    if (!R || !['oran', 'artis', 'yeni', 'yasalYeni', 'yillikFark', 'yeniYillik'].every((k) => typeof R[k] === 'number')
      || !['asim', 'besYil', 'ayFarki'].every((k) => typeof R[k] === 'boolean') || !['kararYeni', 'yil'].every((k) => R[k] === null || typeof R[k] === 'number')) return null;
    return { kira, yasal, karar, oran: R.oran, asim: R.asim, artis: R.artis, yeni: R.yeni, yasalYeni: R.yasalYeni, kararYeni: R.kararYeni,
      yillikFark: R.yillikFark, yeniYillik: R.yeniYillik, yil: R.yil, besYil: R.besYil, ayFarki: R.ayFarki };
  };
  const calcK = (kira, ym, yasal, karar, bas) => {
    const fs = formulK(kira, ym, yasal, karar, bas);
    if (fs) return fs;
    if (FR && FR.sunucuda) return null; // süre sınırı aşıldı: canlı hesap bırakılır, form sunucuya gider
    if (!(kira > 0) || kira > 1e11) throw new Error('Mevcut kira bedelini girin (0\'dan büyük olmalı).');
    if (karar !== null && (!Number.isFinite(karar) || karar < 0 || karar > 1000)) throw new Error('Kararlaştırılan artış oranı 0 ile 1000 arasında olmalıdır.');
    let yil = null, ayFarki = false;
    if (bas !== null) {
      const last = new Date(Date.UTC(+ym.slice(0, 4), +ym.slice(5, 7), 0)).getUTCDate();
      const yen = ym + '-' + String(Math.min(+bas.slice(8, 10), last)).padStart(2, '0');
      if (bas >= yen || fullYears(bas, yen) < 1) throw new Error('Sözleşme başlangıç tarihi, seçilen yenileme ayından en az bir yıl önce olmalıdır (kira artışı kira yılı dolunca yapılır).');
      yil = fullYears(bas, yen); ayFarki = bas.slice(5, 7) !== ym.slice(5, 7);
    }
    const asim = karar !== null && karar > yasal, oran = karar !== null && !asim ? karar : yasal;
    const artis = C.round2(kira * oran / 100), yeni = C.round2(kira + artis);
    return { kira, yasal, karar, oran, asim, artis, yeni, yasalYeni: C.round2(kira + C.round2(kira * yasal / 100)), kararYeni: karar !== null ? C.round2(kira + C.round2(kira * karar / 100)) : null,
      yillikFark: C.round2(artis * 12), yeniYillik: C.round2(yeni * 12), yil, besYil: yil !== null && yil >= 5, ayFarki };
  };
  // Hatalı alanı işaretle / temizle (sunucudaki $hataMap ile aynı tablo; aria-describedby → #kiraartis-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('kiraartis-hata'));
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['kiraartis-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const bozuk = (n) => Number.isNaN(C.num(f.elements[n].value));
  const mark = (m, alan) => { if (alan) { String(alan).split(',').forEach((n) => inv(f.elements.namedItem(n))); return; } const k = Object.keys(HM).find((p) => m.startsWith(p)); if (k) HM[k].filter((n) => k !== 'Tutar ve oranı' || bozuk(n)).forEach((n) => inv(f.elements[n])); };
  const box = (sel, txt, cls) => { const el = root.querySelector(sel); el.textContent = txt; el.hidden = txt === ''; if (cls) el.className = 'alert alert-' + cls; };
  const OUT = ['yeni', 'kira', 'oran', 'artis', 'yeni2', 'yillikFark', 'yeniYillik'];
  const put = (s) => OUT.forEach((k) => { const el = root.querySelector('[data-o="' + k + '"]'); if (!el) return;
    el.textContent = !s ? '—' : k === 'oran' ? pct(s.oran) : k === 'yeni' ? C.tl(s.yeni) + '\u00a0TL' : C.tl(s[k === 'yeni2' ? 'yeni' : k]); });
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: form sunucuya gönderilir (formul.js)
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.hidden = true; f.removeAttribute('aria-describedby'); }
    const ym = f.yil.value + '-' + String(f.ay.value).padStart(2, '0'), d = status(ym);
    root.querySelector('[data-o-tur]').textContent = TUR[f.tur.value] || TUR.konut;
    box('[data-o-bekle]', bekleMsg(d));
    const kira = C.num(f.kira.value), karar = C.num(f.oran.value), kiraOk = kira !== null && !Number.isNaN(kira) && kira > 0 && kira <= 1e11;
    tbl.querySelectorAll('tbody tr').forEach((tr) => {
      const sel = tr.dataset.ym === ym; tr.classList.toggle('is-sel', sel); sel ? tr.setAttribute('aria-current', 'true') : tr.removeAttribute('aria-current');
      const c = tr.querySelector('[data-yeni]'); if (c) { const o = parseFloat(tr.dataset.oran); c.textContent = kiraOk ? C.tl(C.round2(kira + C.round2(kira * o / 100))) : '—'; }
    });
    const clear = () => { put(null); box('[data-o-kaynak]', ''); box('[data-o-karar]', ''); box('[data-o-bes]', ''); box('[data-o-ayfark]', ''); };
    const fail = (m, alan) => { err.textContent = m; err.hidden = false; mark(m, alan); clear(); };
    if (f.kira.value.trim() === '') return clear();
    if (Number.isNaN(kira) || Number.isNaN(karar)) return fail('Tutar ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 20.000,00).');
    const bas = f.baslangic.value.trim();
    if (bas !== '' && !C.date(bas)) return fail('Sözleşme başlangıç tarihi geçerli bir tarih olmalıdır.');
    if (d.durum === 'once') return fail('Yenileme ayı tablodaki ilk aydan (' + label(T[0].kira) + ') önce olamaz.');
    const yasal = d.satir ? d.satir.oran : null;
    let s;
    try { s = calcK(kira, ym, yasal === null ? 0 : yasal, karar, bas === '' ? null : bas); } catch (e) { return fail(e.message, e.alan); }
    if (!s) return; // formül süre sınırını aştı: sonuç sunucudan gelir
    if (yasal === null) return clear();
    put(s);
    const src = label(d.satir.veri) + ' TÜFE 12 aylık ortalama değişimi' + (d.satir.bulten ? ', bülten ' + fd(d.satir.bulten) : '');
    box('[data-o-kaynak]', s.karar !== null && !s.asim ? 'Kararlaştırılan oran uygulandı. Yasal sınır %' + C.tl(s.yasal) + ' (' + src + ').' : 'Yasal sınır: ' + src + '.');
    if (s.karar === null) box('[data-o-karar]', '');
    else if (s.asim) box('[data-o-karar]', 'Sözleşmedeki %' + fmt(s.karar) + ' artış yasal sınırı (%' + C.tl(s.yasal) + ') aşıyor. TBK md. 344 uyarınca sınırı aşan kısım geçersizdir; uygulanabilecek en yüksek kira ' + C.tl(s.yasalYeni) + '\u00a0TL (kararlaştırılan oranla ' + C.tl(s.kararYeni) + '\u00a0TL olurdu).', 'warning');
    else box('[data-o-karar]', 'Sözleşmedeki %' + fmt(s.karar) + ' artış yasal sınırın (%' + C.tl(s.yasal) + ') altında kalıyor; kararlaştırılan oran uygulanır. Yasal sınırla en yüksek kira ' + C.tl(s.yasalYeni) + '\u00a0TL olurdu.', 'info');
    box('[data-o-bes]', s.besYil ? 'Sözleşme ' + s.yil + ' yılını doldurmuş. Beş yılı aşan kira ilişkilerinde yeni kira yılının bedeli, dava açılırsa hâkim tarafından TÜFE değişimi, kiralananın durumu ve emsal kira bedelleri dikkate alınarak hakkaniyete göre belirlenir (TBK md. 344/3); bu tutar araçla hesaplanamaz. Yukarıdaki sonuç yalnız TÜFE sınırını gösterir.' : '');
    box('[data-o-ayfark]', s.ayFarki ? 'Kira yılı genellikle sözleşmenin başladığı ayda yenilenir; seçtiğiniz yenileme ayı başlangıç ayından farklı. Artış, kira yılının başladığı ayda açıklanmış en son orana göre yapılır.' : '');
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
});
