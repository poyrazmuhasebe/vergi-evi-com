/* efaturazorunluluk aracı istemci hesabı — app/tools/efaturazorunluluk/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/efaturazorunluluk/Calculator.php::kontrol ile birebir aynı karar mantığı.
  const root = document.querySelector('[data-efz]'); if (!root || !window.Calc) return;
  const num = window.Calc.num;
  let P = {}, M = {};
  try { P = JSON.parse(document.getElementById('efz-params').textContent || '{}'); M = JSON.parse(document.getElementById('efz-meta').textContent || '{}'); } catch (_) { return; }
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const today = () => {
    try {
      const s = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Istanbul', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
      if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
    } catch (_) { /* eski tarayıcı */ }
    return root.dataset.bugun;
  };
  const pad = (n, w) => String(n).padStart(w, '0');
  const ymd = (y, m, d) => pad(y, 4) + '-' + pad(m, 2) + '-' + pad(d, 2);
  const daysIn = (y, m) => new Date(Date.UTC(y, m, 0)).getUTCDate();
  const parts = (d) => [+d.slice(0, 4), +d.slice(5, 7), +d.slice(8, 10)];
  const shift = (d, n) => { const [y, m] = parts(d); const t = y * 12 + m - 1 + n; return [Math.floor(t / 12), (t % 12) + 1]; };
  const firstOfMonth = (d, n) => { const [y, m] = shift(d, n); return ymd(y, m, 1); };
  const endOfMonth = (d, n) => { const [y, m] = shift(d, n); return ymd(y, m, daysIn(y, m)); };
  const addMonths = (d, n) => { const [y, m] = shift(d, n); return ymd(y, m, Math.min(parts(d)[2], daysIn(y, m))); };
  const addDays = (d, n) => { const [y, m, dd] = parts(d); const t = new Date(Date.UTC(y, m - 1, dd + n)); return ymd(t.getUTCFullYear(), t.getUTCMonth() + 1, t.getUTCDate()); };
  const validDate = (s) => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s); if (!m) return false; const mo = +m[2], d = +m[3]; return mo >= 1 && mo <= 12 && d >= 1 && d <= daysIn(+m[1], mo); };
  const fd = (d) => d.slice(8, 10) + '.' + d.slice(5, 7) + '.' + d.slice(0, 4);
  const tl = (x) => { const c = Math.round(x * 100), i = Math.trunc(c / 100), fr = c % 100; const s = String(i).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); return fr !== 0 ? s + ',' + pad(fr, 2) : s; };
  const aday = (tarih, kip, metin, dayanak) => ({ tarih, kip, metin, dayanak });
  const sirala = (a) => a.map((x, i) => [x, i]).sort((p, q) => (p[0].tarih < q[0].tarih ? -1 : p[0].tarih > q[0].tarih ? 1 : p[1] - q[1])).map((p) => p[0]);
  const tarihMetni = (a) => a.kip === 'kadar' ? 'en geç ' + fd(a.tarih) + ' tarihine kadar'
    : a.kip === 'once' ? "SGK'ya ilk faturayı düzenlemeden önce (" + fd(a.tarih) + ')' : fd(a.tarih) + ' tarihinden itibaren';
  const belge = (kod, ad, durum, etiket, adaylar, bugun, aciklama) => {
    const ilk = adaylar[0];
    return { kod, ad, durum, etiket, tarih: ilk.tarih, tarihMetni: tarihMetni(ilk), gecikme: ilk.tarih < bugun, dayanak: ilk.dayanak, aciklama,
      gerekceler: adaylar.map((a) => tarihMetni(a) + ': ' + a.metin + ' (' + a.dayanak + ')') };
  };
  const ADLAR = { bilanco: 'Bilanço esası', isletme: 'İşletme hesabı esası', basit: 'Basit usul' };

  const kontrol = (inp, p, bugun) => {
    const buYil = +bugun.slice(0, 4), defter = inp.defter;
    if (!M.defterler[defter]) throw 'Defter türünü seçin (bilanço esası, işletme hesabı esası veya basit usul).';
    const F = {}; M.faaliyetler.forEach((k) => { F[k] = !!inp.f[k]; });
    const h = {}, net = {};
    for (let y = M.ilkYil; y <= buYil; y++) {
      const hv = inp.hasilat[y] ?? null, iv = inp.internet[y] ?? null;
      if (hv !== null && Number.isNaN(hv)) throw y + ' brüt satış hasılatını yalnızca rakam ve ondalık için virgülle girin (ör. 3.000.000).';
      if (iv !== null && Number.isNaN(iv)) throw y + ' internet satış hasılatını yalnızca rakam ve ondalık için virgülle girin (ör. 500.000).';
      if ((hv !== null && hv < 0) || (iv !== null && iv < 0)) throw y + ' yılı için girilen hasılat negatif olamaz.';
      if (iv !== null && iv > 0 && hv === null) throw y + ' yılı için önce brüt satış hasılatını girin.';
      if (iv !== null && hv !== null && iv > hv) throw y + ' internet satış hasılatı, aynı yılın brüt satış hasılatından büyük olamaz.';
      h[y] = hv; net[y] = iv;
    }
    if (h[buYil - 2] === null || h[buYil - 1] === null) throw (buYil - 2) + ' ve ' + (buYil - 1) + ' yılı brüt satış hasılatını girin (hasılat yoksa 0 yazın).';
    const bas = inp.baslama;
    if (bas !== null && !validDate(bas)) throw 'Faaliyete başlama tarihini takvimden geçerli bir tarih olarak seçin ya da boş bırakın.';
    if (bas !== null && (bas < '1950-01-01' || bas > (buYil + 1) + '-12-31')) throw 'Faaliyete başlama tarihi 1950 ile ' + (buYil + 1) + ' arasında olmalıdır.';

    const notlar = [];
    let ef = [], netSatisAday = null, aracArsiv = null;
    const seen = {};
    for (let y = M.ilkYil; y <= buYil; y++) {
      const hv = h[y]; if (hv === null) continue;
      const thr = y <= 2020 ? +p.esik_2018_2020 : (y === 2021 ? +p.esik_2021 : +p.esik_genel);
      if (!seen.genel && hv >= thr) {
        seen.genel = true;
        ef.push(aday(y <= 2019 ? '2020-07-01' : (y + 1) + '-07-01', 'itibaren', y + ' brüt satış hasılatı ' + tl(hv) + '\u00a0TL; genel eşik (' + tl(thr) + '\u00a0TL) ve üzerinde', '509 IV.1.4/a-1, IV.1.5/a'));
      }
      if (y >= 2020) {
        const thrS = y <= 2021 ? +p.esik_sektorel_2020_2021 : +p.esik_sektorel, tS = y <= 2021 ? '2022-07-01' : (y + 1) + '-07-01';
        const internet = F.internet || (net[y] !== null && net[y] > 0);
        if (internet && !seen.internet && hv >= thrS) {
          seen.internet = true;
          const a = aday(tS, 'itibaren', y + ' brüt satış hasılatı ' + tl(hv) + '\u00a0TL; internet üzerinden satış yapanlar için eşik (' + tl(thrS) + '\u00a0TL) ve üzerinde', '509 IV.1.4/a-4, IV.1.5/c');
          ef.push(a); netSatisAday = a;
        }
        if ((F.gayrimenkul || F.motorlu) && !seen.gm && hv >= thrS) {
          seen.gm = true;
          ef.push(aday(tS, 'itibaren', y + ' brüt satış hasılatı ' + tl(hv) + '\u00a0TL; gayrimenkul/motorlu taşıt işlemleri için eşik (' + tl(thrS) + '\u00a0TL) ve üzerinde', '509 IV.1.4/a-7, IV.1.5/e'));
        }
      }
    }
    if (F.araci || F.ilanreklam) {
      const yeni = bas !== null && bas >= '2020-01-01';
      let ad = F.araci ? 'E-ticaret aracı hizmet sağlayıcı' : 'İnternet ilan/reklam aracısı';
      if (F.araci && F.ilanreklam) ad = 'E-ticaret aracı hizmet sağlayıcı ve internet ilan/reklam aracısı';
      ef.push(aday(yeni ? addMonths(bas, 3) : '2020-07-01', yeni ? 'kadar' : 'itibaren', ad + '; hasılat şartı yok' + (yeni ? ' (işe başlamadan itibaren 3 ay içinde)' : ''), '509 IV.1.4/a-4, IV.1.5/c'));
      aracArsiv = aday(yeni ? addMonths(bas, 3) : '2020-01-01', yeni ? 'kadar' : 'itibaren', ad + '; hasılat şartı yok', '509 IV.2.4.2');
    }
    if (F.otel) {
      const yeni = bas !== null && bas > '2022-01-22';
      ef.push(aday(yeni ? firstOfMonth(bas, 4) : '2022-07-01', 'itibaren', 'Belgeli otel işletmesi; hasılat şartı yok' + (yeni ? ' (faaliyete başlanan ayı izleyen 4. ayın başı)' : ''), '509 IV.1.4/a-8, IV.1.5/f'));
    }
    [['epdk', 'ÖTV (I) sayılı liste malları için EPDK lisansı', 'a-2'], ['otv3', 'ÖTV (III) sayılı liste mallarının imali, inşası veya ithali', 'a-3']].forEach(([k, ad, bent]) => {
      if (!F[k]) return;
      const yeni = bas !== null && bas >= '2020-01-01';
      ef.push(aday(yeni ? firstOfMonth(bas, 4) : '2020-07-01', 'itibaren', ad + '; hasılat şartı yok' + (yeni ? ' (lisans/işlem ayını izleyen 4. ayın başı)' : ''), '509 IV.1.4/' + bent + ', IV.1.5/b'));
    });
    if (F.sebze) {
      const yeni = bas !== null && bas >= '2020-01-01';
      ef.push(aday(yeni ? addMonths(bas, 3) : '2020-01-01', yeni ? 'kadar' : 'itibaren', 'Sebze-meyve komisyoncusu/tüccarı; hasılat şartı yok' + (yeni ? ' (işe başlamadan itibaren 3 ay içinde)' : ''), '509 IV.1.4/a-5, IV.1.5/ç'));
    }
    if (F.sgk) {
      const yeni = bas !== null && bas >= '2021-07-01';
      ef.push(aday(yeni ? bas : '2021-07-01', yeni ? 'once' : 'itibaren', 'SGK ile sözleşmeli sağlık hizmeti sunucusu/tedarikçi; hasılat şartı yok', '509 IV.1.4/a-6, IV.1.5/d'));
    }
    if (F.sarj) {
      const yeni = bas !== null && bas > '2023-10-07';
      ef.push(aday(yeni ? bas : '2024-01-02', 'itibaren', 'Şarj ağı/şarj istasyonu işletmecisi; hasılat şartı yok', '509 IV.1.4/a-9, IV.1.5/g'));
    }
    ef = sirala(ef);
    const belgeler = [];
    if (ef.length) {
      belgeler.push(belge('efatura', 'e-Fatura', 'zorunlu', 'Zorunlu', ef, bugun,
        'e-Fatura kullanıcısı olan alıcılara düzenlediğiniz faturalar e-Fatura olur; diğer alıcılara e-Arşiv fatura düzenlenir. Uygulamaya bir kez dahil olduktan sonra hasılat düşse de çıkılmaz.'));
    } else {
      const esik = (F.internet || F.gayrimenkul || F.motorlu) ? +p.esik_sektorel : +p.esik_genel;
      belgeler.push({ kod: 'efatura', ad: 'e-Fatura', durum: 'degil', etiket: 'Zorunlu değil', tarih: null, tarihMetni: '', gecikme: false, dayanak: '509 IV.1.4, IV.1.5',
        aciklama: 'Girdiğiniz hasılat ve faaliyetlere göre e-Fatura zorunluluğu görünmüyor. Brüt satış hasılatınız bir hesap döneminde ' + tl(esik)
          + '\u00a0TL ve üzerine çıkarsa izleyen yılın 1 Temmuz tarihinden itibaren zorunlu olursunuz. İsteğe bağlı olarak daha önce de geçebilirsiniz.', gerekceler: [] });
      if (h[buYil] === null) notlar.push(buYil + ' hasılatı girilmedi. ' + buYil + ' hesap dönemi hasılatınız eşiğe ulaşırsa e-Fatura 01.07.' + (buYil + 1) + ' tarihinden itibaren zorunlu olur.');
    }

    let ea = [];
    if (ef.length) ea.push(aday(ef[0].tarih, ef[0].kip, "e-Fatura uygulamasına dahil olunan tarihte e-Arşiv'e de geçilir", '509 IV.2.4.1'));
    if (aracArsiv !== null) ea.push(aracArsiv);
    if (netSatisAday !== null) ea.push(aday(netSatisAday.tarih, 'itibaren', 'İnternet üzerinden satış; e-Fatura ile aynı hasılat şartı', '509 IV.2.4.2'));
    const bitis = defter === 'bilanco' ? String(p.kagit_bitis_bilanco) : String(p.kagit_bitis_isletme);
    ea.push(aday(bitis, 'itibaren', ADLAR[defter] + ' mükellefleri için tutarına bakılmaksızın tüm faturalar', '509 IV.2.4.3 (573 ve 589 Sıra No. ile değişik)'));
    ea = sirala(ea);
    const portal = tl(+p.portal_esik);
    let acik = 'e-Fatura kullanıcısı olmayan alıcılara (nihai tüketiciler dahil) düzenlenen faturalar e-Arşiv fatura olur. GİB e-Belge Portalı (e-Arşiv Portal) ücretsizdir; özel entegratör de kullanılabilir.';
    if (ea[0].tarih > String(p.kagit_sinir_baslangic)) {
      acik = fd(String(p.kagit_sinir_baslangic)) + ' tarihinden itibaren vergiler dahil ' + portal + "\u00a0TL'yi aşan faturalar zaten e-Arşiv olmalıdır (aynı gün aynı kişiye düzenlenenler toplanır). " + acik;
    }
    belgeler.push(belge('earsiv', 'e-Arşiv Fatura', 'zorunlu', 'Zorunlu', ea, bugun, acik));

    if (F.serbest) {
      const yeni = bas !== null && bas >= '2020-02-01';
      belgeler.push(belge('esmm', 'e-Serbest Meslek Makbuzu (e-SMM)', 'zorunlu', 'Zorunlu', [aday(yeni ? endOfMonth(bas, 3) : '2020-06-01', yeni ? 'kadar' : 'itibaren',
        'Vergiden muaf olmayan serbest meslek erbabı' + (yeni ? ' (işe başlanan ayı izleyen 3. ayın sonu)' : ''), '509 IV.4.4, IV.4.5')], bugun,
        'Serbest meslek makbuzları e-SMM olarak düzenlenir; kâğıt makbuz kullanılamaz. Vergiden muaf esnaf kapsamındaysanız bu zorunluluk yoktur.'));
      if (ef.length) notlar.push('Hasılat eşiği 509\'da "brüt satış hasılatı (veya satışları ile gayrisafi iş hasılatı)" olarak tanımlanır. Yalnızca serbest meslek faaliyeti olup fatura düzenlemeyenler için e-Fatura zorunluluğunun nasıl uygulanacağını mali müşavirinizle değerlendirin.');
    } else {
      belgeler.push({ kod: 'esmm', ad: 'e-Serbest Meslek Makbuzu (e-SMM)', durum: 'degil', etiket: 'Zorunlu değil', tarih: null, tarihMetni: '', gecikme: false, dayanak: '509 IV.4.4, IV.4.5',
        aciklama: 'Serbest meslek faaliyeti işaretlenmedi; e-SMM yalnızca vergiden muaf olmayan serbest meslek erbabı için zorunludur.', gerekceler: [] });
    }

    const tam = ea[0].tarih;
    if (bugun >= tam) {
      belgeler.push({ kod: 'kagit', ad: 'Kâğıt (matbu) fatura', durum: 'yok', etiket: 'Düzenlenemez', tarih: tam, tarihMetni: fd(tam) + ' tarihinden itibaren', gecikme: false,
        dayanak: '509 IV.2.4.3; VUK 353',
        aciklama: 'Tutarına bakılmaksızın tüm faturalar e-Fatura veya e-Arşiv olarak düzenlenir (509 V.7 ve VIII. bölümlerindeki istisnalar hariç). Kâğıt düzenlenen her fatura için düzenleyen ve vergi mükellefi alıcı hakkında VUK 353 cezası uygulanır.', gerekceler: [] });
    } else {
      belgeler.push({ kod: 'kagit', ad: 'Kâğıt (matbu) fatura', durum: 'sinirli', etiket: 'Sınırlı', tarih: tam, tarihMetni: fd(addDays(tam, -1)) + ' tarihine kadar', gecikme: false,
        dayanak: '509 IV.2.4.3 (573 ve 589 Sıra No. ile değişik); VUK 353',
        aciklama: 'Vergiler dahil ' + portal + "\u00a0TL'ye kadar olan faturalar " + fd(addDays(tam, -1)) + ' tarihine kadar kâğıt düzenlenebilir; ' + portal + "\u00a0TL'yi aşanlar e-Arşiv olmalıdır. " + fd(tam) + ' tarihinden itibaren kâğıt fatura kalkar.', gerekceler: [] });
    }
    if (h[buYil] !== null && bugun.slice(5) < '12-31') notlar.push(buYil + ' hesap dönemi henüz kapanmadı; ' + buYil + ' için sonuç girdiğiniz tutara göredir.');
    return { bugun, belgeler, notlar };
  };

  const list = root.querySelector('[data-o-list]'), notUl = root.querySelector('[data-o-notlar]'), ozet = root.querySelector('[data-o-ozet]');
  const el = (tag, cls, text) => { const x = document.createElement(tag); if (cls) x.className = cls; if (text !== undefined) x.textContent = text; return x; };
  const bos = () => { list.replaceChildren(el('p', 'efz-bos', 'Defter türünü, hasılatı ve faaliyetlerinizi girip "Kontrol et" düğmesine basın.')); notUl.hidden = true; ozet.textContent = '—'; };
  const render = (s) => {
    const items = s.belgeler.map((b) => {
      const a = el('article', 'efz-item'), h3 = el('h3');
      h3.append(document.createTextNode(b.ad + ' '), el('span', M.badge[b.durum], b.etiket)); a.append(h3);
      if (b.tarihMetni !== '') a.append(el('p', 'efz-tarih', b.tarihMetni));
      a.append(el('p', '', b.aciklama));
      if (b.gecikme) a.append(el('div', 'alert alert-warning', M.gecikme));
      if (b.gerekceler.length) { const ul = el('ul', 'efz-ger'); b.gerekceler.forEach((g) => ul.append(el('li', '', g))); a.append(ul); }
      a.append(el('p', 'efz-day', 'Dayanak: ' + b.dayanak));
      return a;
    });
    list.replaceChildren(...items);
    notUl.replaceChildren(...s.notlar.map((n) => el('li', '', n))); notUl.hidden = s.notlar.length === 0;
    const e0 = s.belgeler[0]; ozet.textContent = e0.etiket + (e0.tarih ? ' · ' + fd(e0.tarih) : '');
    root.querySelector('[data-o-bugun]').textContent = fd(s.bugun);
  };
  const oku = () => {
    const bugun = today(), buYil = +bugun.slice(0, 4), inp = { defter: (f.querySelector('[name=defter]:checked') || {}).value || '', f: {}, hasilat: {}, internet: {}, baslama: null };
    M.faaliyetler.forEach((k) => { const c = f.querySelector('[name=f_' + k + ']'); inp.f[k] = !!(c && c.checked); });
    for (let y = M.ilkYil; y <= buYil; y++) {
      const hi = f.querySelector('[name=h' + y + ']'), ii = f.querySelector('[name=i' + y + ']');
      inp.hasilat[y] = hi ? num(hi.value) : null; inp.internet[y] = ii ? num(ii.value) : null;
    }
    const b = (f.baslama.value || '').trim(); inp.baslama = b === '' ? null : b;
    return { inp, bugun };
  };
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #efaturazorunluluk-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('efaturazorunluluk-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['efaturazorunluluk-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  // kontrol() mesajından hatalı alan(lar)ın adı (görünümdeki $hataAlan ve Calculator.php mesajlarıyla aynı).
  const alanBul = (m, inp) => {
    let x; const neg = (v) => v !== null && v !== undefined && v < 0;
    if (m.startsWith('Defter türünü')) return ['defter'];
    if ((x = /^(\d{4}) (brüt|internet) satış hasılatını yalnızca/.exec(m))) return [(x[2] === 'brüt' ? 'h' : 'i') + x[1]];
    if ((x = /^(\d{4}) yılı için girilen hasılat negatif/.exec(m))) return [neg(inp.hasilat[x[1]]) && 'h' + x[1], neg(inp.internet[x[1]]) && 'i' + x[1]].filter(Boolean);
    if ((x = /^(\d{4}) yılı için önce brüt/.exec(m))) return ['h' + x[1]];
    if ((x = /^(\d{4}) internet satış hasılatı, aynı yılın/.exec(m))) return ['h' + x[1], 'i' + x[1]];
    if ((x = /^(\d{4}) ve (\d{4}) yılı brüt satış hasılatını girin/.exec(m))) return [x[1], x[2]].filter((y) => inp.hasilat[y] === null).map((y) => 'h' + y);
    return m.startsWith('Faaliyete başlama') ? ['baslama'] : [];
  };
  // Radyo grubunda işaret role="radiogroup" kapsayıcısına konur.
  const alan = (n) => n === 'defter' ? f.querySelector('[aria-labelledby="efz-defter-lbl"]') : f.querySelector('[name="' + n + '"]');
  const calc = (zorla) => {
    err.hidden = true; valid();
    const srv = f.querySelector('.alert-error:not([data-err])'); if (srv) srv.hidden = true;
    const { inp, bugun } = oku(), buYil = +bugun.slice(0, 4);
    if (!zorla && (inp.hasilat[buYil - 2] === null || inp.hasilat[buYil - 1] === null)) return bos();
    let s; try { s = kontrol(inp, P, bugun); } catch (m) { err.textContent = String(m); err.hidden = false; alanBul(String(m), inp).forEach((a) => inv(alan(a))); return bos(); }
    render(s);
  };
  f.addEventListener('input', () => calc(false)); f.addEventListener('change', () => calc(false));
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  if (!f.querySelector('.alert-error:not([data-err])') && list.querySelector('.efz-item')) calc(false);
});
