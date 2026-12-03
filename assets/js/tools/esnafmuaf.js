/* esnafmuaf aracı istemci hesabı — app/tools/esnafmuaf/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/esnafmuaf/Calculator.php (kontrol, basit, evnet, sonuc) ile birebir aynı karar ağacı ve metinler. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-esnafmuaf]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const J = JSON.parse(document.getElementById('esnafmuaf-js').textContent), P = J.P, YIL = J.YIL;
  const tl = (n) => C.tl(n);
  const CBK = ['alimsatim', 'imalat', 'insaat', 'oto', 'lokanta', 'eglence', 'yolcu'];
  class FieldError extends Error { constructor(m, alan) { super(m); this.alan = alan || null; } }
  let basitYol = false;

  const kiraSiniri = (i) => (i.bsb === 'evet' ? P.kira_bsb : P.kira_diger);
  const stopajMetni = (bent) => {
    const s = P.stopaj || {}, o = (k, d) => '%' + String(s[k] !== undefined ? s[k] : d);
    if (bent === 'ev') return 'evde üretilen ürünlerde ' + o('esnaf_9_6', 2) + '.';
    if (bent === 'hurda') return 'hurda alımlarında ' + o('esnaf_hurda', 2) + '.';
    return 'mal alımlarında ' + o('esnaf_mal', 5) + ', hizmet alımlarında ' + o('esnaf_hizmet', 10) + '.';
  };
  const sonuc = (kod, g, dayanak, bent = '') => {
    let y;
    if (kod === 'muaf' && bent === 'evnet') {
      y = ['Muafiyetten yararlanmak için vergi dairesinden Esnaf Vergi Muafiyeti Belgesi almanız, Türkiye\'de kurulu bir bankada ticari hesap açmanız ve tüm hasılatı yalnız bu hesap aracılığıyla tahsil etmeniz şarttır; satışlarınızın tamamı internet ve benzeri elektronik ortamlardan yapılmalıdır.',
        'Defter tutmaz, yıllık beyanname vermezsiniz; fatura düzenleme zorunluluğunuz yoktur.',
        'Hasılat şartı dışındaki şartlardan birinin ihlali tespit edilirse muafiyetten yararlanılamaz; tahakkuk ettirilmeyen vergiler vergi ziyaı cezası ve gecikme faiziyle istenir.'];
    } else if (kod === 'muaf') {
      y = ['Defter tutmaz, beyanname vermez ve fatura düzenlemezsiniz. Muaflığınızı belgelemek için vergi dairesinden Esnaf Vergi Muafiyeti Belgesi isteyebilirsiniz.',
        'Mal ve hizmet sattığınız işletmeler sizin adınıza gider pusulası düzenler ve gelir vergisi kesintisi yapar: ' + stopajMetni(bent) + ' Muaflık, GVK md. 94 uyarınca kesilen vergiyi kapsamaz.',
        'Faaliyetinizle ilgili satın aldığınız mallara ve giderlere ait belgeleri saklamanız gerekir.'];
    } else if (kod === 'basit') {
      y = ['İşe başlamayı vergi dairesine bildirirsiniz; kazancınız GVK mükerrer md. 20/A uyarınca gelir vergisinden istisnadır.',
        'Defter tutmazsınız; alış, gider ve hasılat belgelerini ayrı dosyalarda saklarsınız. Belgeleriniz bağlı olduğunuz meslek odasının bürolarında kayda alınır (GVK md. 46).',
        'Kazancın tespiti ve defter tutma dışındaki bildirme, belge düzenleme, muhafaza ve ibraz ödevlerinde ikinci sınıf tüccar hükümlerine tabisiniz (GVK md. 46).',
        'Şartlardan birini yıl içinde kaybederseniz izleyen yıl başından itibaren gerçek usule geçersiniz.'];
    } else {
      y = ['Ticari kazancınız gerçek usulde tespit edilir: işletme hesabı esasına göre (sınıf hadlerini aşarsanız bilanço esasına göre) defter tutar, yıllık gelir vergisi beyannamesi verirsiniz.',
        'Üç aylık dönemler için geçici vergi beyannamesi ve KDV beyannamesi verir, işçi çalıştırıyor ya da stopajlı ödeme yapıyorsanız muhtasar ve prim hizmet beyannamesi verirsiniz.',
        'Satışlarınızı fatura, e-Arşiv fatura veya ödeme kaydedici cihaz fişiyle belgelersiniz; e-Belge zorunluluklarını ayrıca kontrol edin.'];
    }
    return { kod, baslik: J.S[kod], gerekceler: g, yukumlulukler: y, dayanak };
  };
  const evnet = (i, g) => {
    const h = i.hasilat || 0, oran = i.isci ? 2 : 4;
    if (h > P.internet) {
      g.push('Bu yılki hasılatınız (' + tl(h) + '\u00a0TL) GVK md. 9/10\'daki ' + tl(P.internet) + '\u00a0TL sınırını aşıyor. ' + (YIL + 1) + ' yılı başından itibaren gerçek usulde vergilendirilirsiniz ve bu muafiyetten bir daha yararlanamazsınız.');
      const r = sonuc('gercek', g, 'GVK md. 9/10'); r.kod = 'gecis'; r.baslik = 'Bu yıl muaf, ' + (YIL + 1) + ' yılından itibaren gerçek usul';
      r.yukumlulukler.unshift('Bu yıl içinde muafiyet şartları devam ettiği sürece banka %' + oran + ' tevkifat yapar; ' + (YIL + 1) + ' başından itibaren aşağıdaki gerçek usul yükümlülükleri başlar.');
      return r;
    }
    g.push('Evde ürettiğiniz malları internetten satıyorsunuz; bu yılki hasılatınız (' + tl(h) + '\u00a0TL) ' + tl(P.internet) + '\u00a0TL sınırının altında (GVK md. 9/10).');
    const r = sonuc('muaf', g, 'GVK md. 9/10', 'evnet');
    r.yukumlulukler.splice(1, 0, 'Banka, ticari hesaba aktarılan tutarlardan %' + oran + ' gelir vergisi tevkifatı yapar' + (oran === 2 ? ' (bir veya daha fazla işçi çalıştırdığınız için indirimli oran; ilgili ayda bir işçinin en az on gün çalıştırılması gerekir)' : ' (işçi çalıştırılırsa oran %2)') + '; bu hasılattan ayrıca GVK md. 94 tevkifatı yapılmaz.');
    return r;
  };
  const basit = (i, red, gezici) => {
    basitYol = true;
    const g = red.slice(), grup = i.grup;
    if (!J.G[grup]) throw new FieldError('Basit usul kontrolü için faaliyet grubunuzu seçin.', 'grup');
    if (i.bsb !== 'evet' && i.bsb !== 'hayir') throw new FieldError(J.BSB, 'bsb');
    if (i.md51) { g.push('Faaliyetiniz GVK md. 51\'de basit usulden yararlanamayacaklar arasında sayılıyor.'); return sonuc('gercek', g, 'GVK md. 51'); }
    if (i.bilfiil_degil) { g.push('Basit usul için kendi işinizde bilfiil çalışmanız veya bulunmanız gerekir (GVK md. 47/1).'); return sonuc('gercek', g, 'GVK md. 47/1'); }
    const limit = kiraSiniri(i), kira = i.kira || 0;
    if (kira > limit) {
      g.push('Yıllık kira bedeli (işyeri sizinse emsal kira bedeli) ' + tl(kira) + '\u00a0TL; ' + (i.bsb === 'evet' ? 'büyükşehir belediye sınırları içinde' : 'büyükşehir dışında') + ' sınır ' + tl(limit) + '\u00a0TL (GVK md. 47/2).');
      return sonuc('gercek', g, 'GVK md. 47/2');
    }
    if (i.bsb === 'evet' && CBK.includes(grup)) {
      if (i.nufus !== 'buyuk' && i.nufus !== 'kucuk') throw new FieldError('İlçenizin nüfusunun 30.000\'i aşıp aşmadığını seçin.', 'nufus');
      const gezMuaf = gezici && grup === 'alimsatim', mahalle = i.mahalle && grup !== 'yolcu';
      if (i.nufus === 'buyuk' && !gezMuaf && !mahalle) {
        g.push('Büyükşehir belediyesi olan ilde, nüfusu 30.000\'i aşan bir ilçede "' + J.G[grup] + '" faaliyetinde bulunanlar 1.1.2026\'dan itibaren basit usulden yararlanamaz (10380 sayılı Cumhurbaşkanı Kararı, 10679 sayılı Kararla değişik).');
        return sonuc('gercek', g, '10380 ve 10679 sayılı Cumhurbaşkanı Kararları, GVK md. 51/12');
      }
      if (i.nufus === 'buyuk' && gezMuaf) g.push('Münhasıran işyeri açmadan gezici olarak veya pazar takibiyle yapılan perakende alım-satım 10380 sayılı Kararın kapsamı dışındadır.');
      else if (i.nufus === 'buyuk' && mahalle) g.push('İşyeriniz mahalleye dönüşen ve nüfusu 2.000\'i geçmeyen eski köy veya beldede olduğundan 10380 sayılı Karar uygulanmaz (10679 sayılı Karar).');
      else g.push('İlçe nüfusu 30.000\'i aşmadığı için 10380 sayılı Karar faaliyetinize uygulanmaz.');
    }
    if (i.alim === null && i.satis === null && i.hizmet === null) throw new FieldError('Basit usul hadleri için bu yılki mal alımı, satış veya hizmet hasılatı tutarlarından en az birini girin (yoksa 0 yazın).', 'alim');
    const alim = i.alim || 0, satis = i.satis || 0, hizmet = i.hizmet || 0, ticari = alim > 0 || satis > 0;
    let asim = null;
    if (ticari && hizmet > 0) { if (satis + hizmet > P.birlikte) asim = 'Satış ve hizmet işlerini birlikte yapıyorsunuz; yıllık satış ile hizmet hasılatı toplamı ' + tl(satis + hizmet) + '\u00a0TL, sınır ' + tl(P.birlikte) + '\u00a0TL (GVK md. 48/3).'; }
    else if (ticari) {
      if (alim > P.alim) asim = 'Yıllık mal alımlarınız ' + tl(alim) + '\u00a0TL, sınır ' + tl(P.alim) + '\u00a0TL (GVK md. 48/1).';
      else if (satis > P.satis) asim = 'Yıllık satışlarınız ' + tl(satis) + '\u00a0TL, sınır ' + tl(P.satis) + '\u00a0TL (GVK md. 48/1).';
    } else if (hizmet > P.hizmet) asim = 'Yıllık hizmet hasılatınız ' + tl(hizmet) + '\u00a0TL, sınır ' + tl(P.hizmet) + '\u00a0TL (GVK md. 48/2).';
    if (ticari) g.push(J.OZEL);
    if (asim !== null) {
      g.push(asim + ' Şartlardan birini takvim yılı içinde kaybedenler ertesi takvim yılı başından itibaren gerçek usulde vergilendirilir (GVK md. 46).');
      const r = sonuc('gercek', g, 'GVK md. 46, 48'); r.kod = 'gecis'; r.baslik = 'Bu yıl basit usul, ' + (YIL + 1) + ' yılından itibaren gerçek usul';
      r.yukumlulukler.unshift('Bu yıl basit usul yükümlülükleri devam eder; ' + (YIL + 1) + ' başından itibaren aşağıdaki gerçek usul yükümlülükleri başlar.');
      return r;
    }
    g.push('Kendi işinizde çalışıyorsunuz, kira bedeliniz ' + tl(kira) + '\u00a0TL ile ' + tl(limit) + '\u00a0TL sınırının altında ve iş hacminiz GVK md. 48 hadlerini aşmıyor.');
    return sonuc('basit', g, 'GVK md. 46–48');
  };
  const kontrol = (i) => {
    const fa = i.faaliyet;
    if (!J.F[fa]) throw new FieldError('Faaliyetinizi seçin.', 'faaliyet');
    ['inet', 'hasilat', 'kira', 'alim', 'satis', 'hizmet'].forEach((k) => { const v = i[k]; if (v !== null && (!Number.isFinite(v) || v < 0 || v > 1e12)) throw new FieldError(J.AD[k] + ' için 0 veya daha büyük bir tutar girin (ör. 250.000).', k); });
    if (i.gercek) return sonuc('gercek', ['Başka bir ticari, zirai veya mesleki faaliyetiniz nedeniyle gerçek usulde gelir vergisi mükellefi olduğunuz için esnaf muaflığından ve basit usulden yararlanamazsınız (GVK md. 9 üçüncü fıkra ve md. 47/3).'], 'GVK md. 9, 47');
    const red = [];
    if (i.bagli && fa !== 'isyeri') red.push('İşi gelir veya kurumlar vergisi mükelleflerine bağlılık arz edecek şekilde yapanlar esnaf muaflığından yararlanamaz (GVK md. 9 üçüncü fıkra).');
    const asgariYillik = C.round2(P.asgari * 12);
    if (fa === 'ev') {
      if (i.isci) red.push('GVK md. 9/6 muaflığı dışarıdan işçi almamak şartına bağlıdır.');
      if (i.motor) red.push('GVK md. 9/6 muaflığında evlerde kullanılan dikiş, nakış, mutfak robotu, ütü ve benzeri aletler dışında muharrik kuvvet kullanılamaz.');
      if (i.pazar) red.push('Ürünlerin pazar takibi suretiyle satılması GVK md. 9/6 muaflığına engeldir (kermes, festival, panayır ve kamu kurumlarınca geçici belirlenen yerler hariç).');
      if (red.length) return basit(i, red, false);
      const inet = i.inet || 0;
      if (inet > asgariYillik) {
        const r = sonuc('muaf', ['İnternet satışınız (' + tl(inet) + '\u00a0TL), ' + YIL + ' brüt asgari ücretin yıllık tutarını (' + tl(asgariYillik) + '\u00a0TL) aştığı için GVK md. 9/6 muafiyeti kaybedilir; ' + (YIL + 1) + ' yılı başından itibaren gelir vergisi mükellefiyeti tesis edilir.',
          (YIL + 1) + ' yılı Ocak ayı sonuna kadar GVK md. 9/10 şartlarını (yalnız internetten satış, Esnaf Vergi Muafiyeti Belgesi, banka ticari hesabı, ' + tl(P.internet) + '\u00a0TL hasılat sınırı) sağlarsanız ' + (YIL + 1) + ' yılında 9/10 kapsamında muaf olabilirsiniz; aksi hâlde basit veya gerçek usulde vergilendirilirsiniz.'],
        'GVK md. 9/6 ve 9/10; GİB Evlerde Üretilen Ürünlerin İnternet Üzerinden Satışında Esnaf Muaflığı Rehberi', 'ev');
        r.kod = 'gecis'; r.baslik = 'Bu yıl muaf (GVK md. 9/6), ' + (YIL + 1) + ' başından gelir vergisi mükellefi';
        r.yukumlulukler.push('GVK md. 9/6 ve 9/10 muafiyetlerinden aynı takvim yılında birlikte yararlanılamaz.');
        return r;
      }
      const g = ['Evde, dışarıdan işçi almadan ve muharrik kuvvet kullanmadan ürettiğiniz ürünleri işyeri açmadan satıyorsunuz (GVK md. 9/6).'];
      if (inet > 0) g.push('İnternet satışınız ' + tl(inet) + '\u00a0TL; sınır ' + YIL + ' için brüt asgari ücretin yıllık tutarı olan ' + tl(asgariYillik) + '\u00a0TL.');
      return sonuc('muaf', g, 'GVK md. 9/6', 'ev');
    }
    if (fa === 'evnet') {
      if (i.makine) red.push('GVK md. 9/10 muaflığı sanayi tipi veya seri üretim yapabilen makine ve alet kullanılmamasına bağlıdır.');
      if (i.ayri) red.push('GVK md. 9/10 muaflığı ayrı bir işyeri açılmamasına bağlıdır; üretim oturulan evde yapılmalıdır.');
      if (red.length) return basit(i, red, false);
      if (i.hasilat === null) throw new FieldError('Bu yılki internet satış hasılatınızı girin (henüz yoksa 0 yazın).', 'hasilat');
      return evnet(i, []);
    }
    if (fa === 'gezici') {
      if (i.motorlu) red.push('Gezici perakende ticarette muaflık motorlu nakil vasıtası kullanmamak şartına bağlıdır (GVK md. 9/1).');
      if (i.istisnamal) red.push('Giyim eşyası, zati ve süs eşyası, değeri yüksek ev eşyası satanlar ile pazar takibiyle gıda, bakkaliye ve temizlik maddesi satanlar GVK md. 9/1 muaflığından yararlanamaz.');
      if (red.length) return basit(Object.assign({}, i, { kira: 0 }), red, true);
      return sonuc('muaf', ['İşyeri açmadan ve motorlu taşıt kullanmadan gezici olarak çalışıyorsunuz (GVK md. 9/1 ve 9/2).'], 'GVK md. 9/1–2', 'gezici');
    }
    if (fa === 'hurda') {
      if (i.atik) red.push('Ticari işletmelere ait atıkları mutat olarak veya belli aralıklarla satın alanlar GVK md. 9/7 muaflığından yararlanamaz.');
      if (red.length) return basit(Object.assign({}, i, { kira: 0 }), red, true);
      return sonuc('muaf', ['İşyeri açmadan kapı kapı dolaşarak hurda topluyor ve satıyorsunuz (GVK md. 9/7).'], 'GVK md. 9/7', 'hurda');
    }
    if (fa === 'el') {
      if (i.bsb !== 'evet' && i.bsb !== 'hayir') throw new FieldError(J.BSB, 'bsb');
      const limit = kiraSiniri(i);
      if (i.bilfiil_degil) red.push('GVK md. 9/8 muaflığı md. 47\'deki şartlara bağlıdır; kendi işinizde bilfiil çalışmanız gerekir.');
      if ((i.kira || 0) > limit) red.push('GVK md. 9/8 muaflığı md. 47\'deki şartlara bağlıdır; yıllık kira bedeliniz (' + tl(i.kira) + '\u00a0TL) sınırı (' + tl(limit) + '\u00a0TL) aşıyor.');
      if (red.length) return basit(i, red, false);
      return sonuc('muaf', ['Geleneksel, kültürel ve sanatsal değeri olan bir meslek kolunda kendi ürettiğiniz ürünleri satıyorsunuz ve GVK md. 47\'deki genel şartları taşıyorsunuz (GVK md. 9/8).'], 'GVK md. 9/8, 47', 'el');
    }
    return basit(i, red, i.pazarci);
  };

  // Görünüm
  const el = (tag, cls, text) => { const x = document.createElement(tag); if (cls) x.className = cls; if (text !== undefined) x.textContent = text; return x; };
  const baslik = root.querySelector('[data-o-baslik]'), detay = root.querySelector('[data-o-detay]');
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('esnafmuaf-hata'));
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const inv = (alan) => {
    let x = f.elements[alan]; if (!x) return;
    if (x instanceof RadioNodeList || (x.length && !x.tagName)) x = x[0].closest('fieldset');
    x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['esnafmuaf-hata-js'].concat(strip(x)).join(' '));
  };
  const goster = () => {
    const fa = (f.querySelector('[name="faaliyet"]:checked') || {}).value || '';
    root.querySelectorAll('[data-show]').forEach((g) => {
      const keys = g.dataset.show.split(' ');
      g.hidden = !(keys.includes(fa) || (keys.includes('basit') && basitYol));
    });
    const bsb = (f.querySelector('[name="bsb"]:checked') || {}).value || '';
    root.querySelector('[data-show-bsb]').hidden = bsb !== 'evet';
  };
  const oku = () => {
    const i = { faaliyet: (f.querySelector('[name="faaliyet"]:checked') || {}).value || '', bsb: (f.querySelector('[name="bsb"]:checked') || {}).value || '',
      nufus: (f.querySelector('[name="nufus"]:checked') || {}).value || '', grup: f.grup.value };
    ['gercek', 'bagli', 'isci', 'motor', 'pazar', 'makine', 'ayri', 'motorlu', 'istisnamal', 'atik', 'mahalle', 'md51', 'bilfiil_degil', 'pazarci'].forEach((k) => { i[k] = f.elements[k].checked; });
    Object.keys(J.AD).forEach((k) => {
      const v = C.num(f.elements[k].value);
      if (v !== null && Number.isNaN(v)) throw new FieldError(J.AD[k] + ' için 0 veya daha büyük bir tutar girin (ör. 250.000).', k);
      i[k] = v;
    });
    return i;
  };
  const calc = (submit) => {
    err.hidden = true; valid(); basitYol = false;
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.remove(); f.removeAttribute('aria-describedby'); }
    const secili = !!f.querySelector('[name="faaliyet"]:checked');
    try {
      if (!secili && !submit) { goster(); return; }
      const r = kontrol(oku());
      baslik.textContent = r.baslik;
      const d = el('p', 'em-day'); d.append(el('span', J.BADGE[r.kod], 'Dayanak'), document.createTextNode(' ' + r.dayanak));
      const ul = (xs) => { const u = el('ul', 'em-list'); xs.forEach((x) => u.append(el('li', '', x))); return u; };
      const h = (t) => el('h3', 'em-alt', t);
      detay.replaceChildren(d, h('Gerekçe'), ul(r.gerekceler), h('Yükümlülükler'), ul(r.yukumlulukler));
    } catch (e) {
      baslik.textContent = '—'; detay.replaceChildren(el('p', 'muted', 'Faaliyetinizi seçip soruları yanıtlayın.'));
      // Eksik bilgi yalnız gönderimde hata olarak gösterilir; yazarken soru alanları açılır.
      if (submit || !(e instanceof FieldError) || !['grup', 'bsb', 'nufus', 'alim', 'hasilat'].includes(e.alan)) {
        err.textContent = e.message; err.hidden = false; if (e.alan) inv(e.alan);
      }
    }
    goster();
  };
  f.addEventListener('input', () => calc(false));
  f.addEventListener('change', () => calc(false));
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  calc(false);
});
