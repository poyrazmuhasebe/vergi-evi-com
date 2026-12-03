/* faturaiptal aracı istemci hesabı — app/tools/faturaiptal/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer).
   app/tools/faturaiptal/Calculator.php ve App\Core\Takvim (tatiller, kaydir, tarihKisa) ile birebir aynı kurallar ve metinler. */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const root = document.querySelector('[data-faturaiptal]'); if (!root || !window.Calc) return;
  const f = root.querySelector('form'), err = root.querySelector('[data-err]'), list = root.querySelector('[data-o-list]');
  const J = JSON.parse(document.getElementById('faturaiptal-js').textContent);
  const AYLAR = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  const GUNLER = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
  const KILAVUZ_EARSIV = 'GİB e-Arşiv Uygulamaları İptal, İhtar/İtiraz Bildirim Kılavuzu (sürüm 1.1, Ocak 2025)';
  const KILAVUZ_EFATURA = 'GİB e-Fatura Uygulaması İptal, İhtar/İtiraz Bildirim Kılavuzu (sürüm 1.2, Ocak 2025)';
  // Gün sayıları (UTC gün numarası) ve biçimler
  const RE = /^(\d{4})-(\d{2})-(\d{2})$/;
  const dnum = (s) => { const m = RE.exec(String(s || '').trim()); if (!m) return null; const y = +m[1], mo = +m[2], g = +m[3], d = new Date(Date.UTC(y, mo - 1, g)); if (d.getUTCFullYear() !== y || d.getUTCMonth() !== mo - 1 || d.getUTCDate() !== g || y < 2000 || y > 2100) return false; return Date.UTC(y, mo - 1, g) / 86400000; };
  const tarihOku = (s) => (String(s || '').trim() === '' ? null : dnum(s));
  const iso = (n) => new Date(n * 86400000).toISOString().slice(0, 10);
  const parts = (n) => { const d = new Date(n * 86400000); return [d.getUTCFullYear(), d.getUTCMonth() + 1, d.getUTCDate(), ((d.getUTCDay() + 6) % 7) + 1]; };
  const tarihKisa = (n) => { const [y, m, g] = parts(n); return g + ' ' + AYLAR[m] + ' ' + y; };
  const gunAdi = (n) => GUNLER[parts(n)[3]];
  const fd = (n) => { const s = iso(n); return s.slice(8, 10) + '.' + s.slice(5, 7) + '.' + s.slice(0, 4); };
  // Takvim::tatiller — tarih => [ad, yarım mı]
  const cache = {};
  const tatiller = (yil) => {
    if (cache[yil]) return cache[yil];
    const t = {}, y = String(yil).padStart(4, '0');
    const ekle = (d, ad, yarim) => { t[d] = t[d] ? [t[d][0] + ' / ' + ad, t[d][1] && yarim] : [ad, yarim]; };
    ekle(y + '-01-01', 'Yılbaşı', false); ekle(y + '-04-23', 'Ulusal Egemenlik ve Çocuk Bayramı', false); ekle(y + '-05-01', 'Emek ve Dayanışma Günü', false);
    ekle(y + '-05-19', 'Atatürk\'ü Anma, Gençlik ve Spor Bayramı', false);
    if (yil >= 2017) ekle(y + '-07-15', 'Demokrasi ve Millî Birlik Günü', false);
    ekle(y + '-08-30', 'Zafer Bayramı', false); ekle(y + '-10-28', 'Cumhuriyet Bayramı arifesi (yarım gün)', true); ekle(y + '-10-29', 'Cumhuriyet Bayramı', false);
    [['ramazan', 'Ramazan Bayramı', 3], ['kurban', 'Kurban Bayramı', 4]].forEach(([k, ad, sure]) => {
      const ilk = J.BAYRAM[yil] ? dnum(J.BAYRAM[yil][k]) : null; if (ilk === null || ilk === false) return;
      ekle(iso(ilk - 1), ad + ' arifesi (yarım gün)', true);
      for (let i = 0; i < sure; i++) ekle(iso(ilk + i), ad + ' ' + (i + 1) + '. gün', false);
    });
    cache[yil] = t; return t;
  };
  const tatil = (n) => tatiller(parts(n)[0])[iso(n)] || null;
  const isGunu = (n) => { if (parts(n)[3] >= 6) return false; const t = tatil(n); return t === null || t[1]; };
  const kaydir = (n) => { for (let i = 0; i < 30 && !isGunu(n); i++) n++; return n; };
  const neden = (n) => { const t = tatil(n); return t && !t[1] ? t[0] + ' tatiline' : gunAdi(n) + ' gününe'; };
  const kalanMetni = (k) => (k < 0 ? 'Süre ' + (-k) + ' gün önce doldu' : (k === 0 ? 'Bugün son gün' : k + ' gün kaldı'));
  const bugun = dnum(root.dataset.bugun);
  const kalem = (kod, baslik, son, uzamis, aciklama, not, dayanak) => {
    const kalan = son - bugun;
    return { kod, baslik, son, sonMetin: tarihKisa(son) + ' ' + gunAdi(son), uzamis: uzamis !== null && uzamis !== son ? uzamis : null,
      kalan, kalanMetin: kalanMetni(kalan), durum: kalan < 0 ? 'doldu' : (kalan === 0 ? 'son' : 'acik'), aciklama, not, dayanak };
  };
  // Calculator::hesapla
  const hesapla = (tur, iletim, ftG, teslim) => {
    const ft = ftG === null ? iletim : ftG;
    if (ft > iletim) throw new Error('Fatura tarihi, faturanın alıcıya iletildiği tarihten sonra olamaz.');
    if (iletim - ft > 366) throw new Error('Fatura tarihi ile iletim tarihi arasında en fazla bir yıl olabilir.');
    const kalemler = [], uyarilar = [], kagit = tur === 'kagit';
    if (!kagit) {
      const son = iletim + 8;
      const [b, a, d] = tur === 'earsiv'
        ? ['e-Arşiv / e-SMM iptal talebi', 'Satıcı veya alıcı, GİB e-Arşiv Portal ya da özel entegratör üzerinden iptal talebi oluşturur; karşı tarafın onaylaması zorunlu değildir. Süre geçince sistem talep oluşturmaya izin vermez; bu durumda iade faturası veya gider pusulası gibi yollara başvurulur.', KILAVUZ_EARSIV + ', bölüm 3']
        : (tur === 'efatura_temel'
          ? ['e-Fatura iptal talebi (e-Fatura İptal/İtiraz Portalı)', 'Temel ve diğer senaryolarda iptal talebi mali mühür veya e-imza ile e-Fatura İptal/İtiraz Portalı\'nda oluşturulur ve karşı tarafça onaylanır. 8 günü aşan sürede sistem talep oluşturmaya ve onaylamaya izin vermez.', KILAVUZ_EFATURA + ', bölüm 2 ve 4']
          : ['Ret uygulama yanıtı (ticari fatura)', 'Ticari senaryodaki e-Fatura, alıcı tarafından e-Fatura sistemi içinden verilen "Ret" uygulama yanıtıyla iptal edilir. Yanıt verilmezse fatura kabul edilmiş sayılır.', KILAVUZ_EFATURA + ', bölüm 2']);
      kalemler.push(kalem('iptal', b, son, null, a, 'GİB sistemi takvim günüyle çalışır; son gün hafta sonu veya tatile denk gelse de süre uzamaz.', d));
    }
    {
      const son = iletim + 8, uz = kaydir(son);
      const yontem = 'Noter, taahhütlü mektup, telgraf veya güvenli elektronik imzalı KEP ile (TTK md. 18/3)';
      let a;
      if (tur === 'efatura_ticari') a = yontem + ' ya da e-Fatura sistemi içinden ret yanıtıyla itiraz edilir. Süresinde itiraz edilmezse fatura içeriği kabul edilmiş sayılır.';
      else if (kagit) a = yontem + ' itiraz edilir. Süresinde itiraz edilmezse fatura içeriği kabul edilmiş sayılır.';
      else if (tur === 'earsiv') a = yontem + ' itiraz edilir; itiraz GİB e-Arşiv Portal\'da bildirilerek karşı tarafın onayına sunulur. Süresinde itiraz edilmezse fatura içeriği kabul edilmiş sayılır.';
      else a = yontem + ' itiraz edilir; e-Fatura temel senaryoda sistem içinden itiraz yolu yoktur. Harici yolla yapılan itiraz GİB portalında bildirilerek karşı tarafın onayına sunulur. Süresinde itiraz edilmezse fatura içeriği kabul edilmiş sayılır.';
      kalemler.push(kalem('itiraz', 'Fatura içeriğine itiraz (TTK md. 21/2)', son, uz, a,
        uz !== son ? 'Son gün ' + neden(son) + ' denk geliyor. ' + (parts(son)[3] === 6 ? 'Cumartesi resmî tatil sayılırsa (tartışmalıdır) ' : '') + 'TBK md. 93\'e göre süre ' + tarihKisa(uz) + ' tarihine uzayabilir; hak kaybı yaşamamak için asıl son güne göre hareket edin.' : '',
        'Türk Ticaret Kanunu md. 21/2 ve 18/3; Türk Borçlar Kanunu md. 93'));
    }
    if (!kagit) {
      const [y, m] = parts(ft), ny = m === 12 ? y + 1 : y, nm = m === 12 ? 1 : m + 1, son = Date.UTC(ny, nm - 1, 15) / 86400000;
      kalemler.push(kalem('babs', 'İtiraz talebinin karşı tarafça kabulü (Ba-Bs etkisi)', son, null,
        'İtiraz talebi, faturanın ait olduğu ayı izleyen ayın 15. günü sonuna kadar kabul edilirse fatura alıcının sanal Ba ve satıcının sanal Bs formunda yer almaz. Bu tarihe kadar kabul edilmeyen ya da reddedilen talepte fatura, onaylamayan tarafın formunda kalır.',
        'Sistem tarihidir; tatil nedeniyle uzamaz.', tur === 'earsiv' ? KILAVUZ_EARSIV + ', bölüm 4.2 ve 4.4' : KILAVUZ_EFATURA + ', bölüm 5.2 ve 5.4'));
    }
    if (teslim !== null) {
      const son = teslim + 7;
      kalemler.push(kalem('duzenleme', 'Fatura düzenleme süresi (VUK md. 231/5)', son, null,
        'Fatura, malın teslimi veya hizmetin yapıldığı tarihten itibaren en geç 7 gün içinde düzenlenir; teslim günü sayılmaz. Bu sürede düzenlenmeyen fatura hiç düzenlenmemiş sayılır ve VUK md. 353 özel usulsüzlük cezası gündeme gelir.',
        'Son günün tatile denk gelmesi hâlinde VUK md. 18 kaydırmasının uygulanıp uygulanmayacağı tartışmalıdır; araç kaydırma yapmaz.',
        'Vergi Usul Kanunu md. 231/5; İstanbul VDB özelgesi 17.02.2020, 11395140-105[VUK-1-22879]-177270 (teslim günü hariç sayım)'));
      if (ftG !== null && ft > son) uyarilar.push('Fatura tarihi (' + tarihKisa(ft) + '), teslimden itibaren 7 günlük süreyi (son gün ' + tarihKisa(son) + ') aşıyor.');
      else if (ftG !== null) { const k = kalemler[kalemler.length - 1]; k.durum = 'tamam'; k.kalanMetin = 'Fatura süresinde düzenlenmiş'; }
    }
    return { kalemler, uyarilar };
  };

  const el = (tag, cls, text) => { const x = document.createElement(tag); if (cls) x.className = cls; if (text !== undefined) x.textContent = text; return x; };
  const ana = root.querySelector('[data-o-ana]'), anaB = root.querySelector('[data-o-ana-baslik]'), uyari = root.querySelector('[data-o-uyari]');
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('faturaiptal-hata'));
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const d = strip(x); d.length ? x.setAttribute('aria-describedby', d.join(' ')) : x.removeAttribute('aria-describedby'); });
  const inv = (x) => { if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['faturaiptal-hata-js'].concat(strip(x)).join(' ')); };
  const bos = () => { anaB.textContent = 'Son gün'; ana.textContent = '—'; uyari.hidden = true; uyari.textContent = ''; list.replaceChildren(el('p', 'muted', 'Fatura türünü ve faturanın size ulaştığı tarihi girin.')); };
  const calc = (goster) => {
    err.hidden = true; valid();
    const ssr = root.querySelector('[data-ssr-err]'); if (ssr) { ssr.remove(); f.removeAttribute('aria-describedby'); }
    const tur = (f.querySelector('[name="tur"]:checked') || {}).value || '';
    const iletim = tarihOku(f.iletim.value), ft = tarihOku(f.ftarih.value), teslim = tarihOku(f.teslim.value);
    try {
      if (!J.TURLER[tur]) throw Object.assign(new Error('Fatura türünü seçin.'), { alan: null });
      if (iletim === null && !goster) { bos(); return; }
      if (iletim === null || iletim === false) throw Object.assign(new Error('Faturanın alıcıya iletildiği (alındığı) tarihi seçin.'), { alan: 'iletim' });
      if (ft === false) throw Object.assign(new Error('Fatura tarihini geçerli biçimde seçin ya da boş bırakın.'), { alan: 'ftarih' });
      if (teslim === false) throw Object.assign(new Error('Teslim veya hizmet tarihini geçerli biçimde seçin ya da boş bırakın.'), { alan: 'teslim' });
      let r;
      try { r = hesapla(tur, iletim, ft, teslim); } catch (e) { e.alan = e.message.startsWith('Fatura tarihi') ? 'ftarih' : null; throw e; }
      const k0 = r.kalemler[0];
      anaB.textContent = k0.baslik; ana.textContent = fd(k0.son) + ' · ' + k0.kalanMetin;
      list.replaceChildren(...r.kalemler.map((k) => {
        const a = el('article', 'fi-item'), h = el('h3', '', k.baslik + ' ');
        h.append(el('span', J.BADGE[k.durum], k.kalanMetin)); a.append(h, el('p', 'fi-tarih', 'Son gün: ' + k.sonMetin));
        if (k.uzamis) a.append(el('p', 'fi-not', k.not));
        a.append(el('p', '', k.aciklama));
        if (!k.uzamis && k.not !== '') a.append(el('p', 'fi-day', k.not));
        a.append(el('p', 'fi-day', 'Dayanak: ' + k.dayanak));
        return a;
      }));
      uyari.textContent = r.uyarilar.join(' '); uyari.hidden = r.uyarilar.length === 0;
    } catch (e) {
      bos(); err.textContent = e.message; err.hidden = false;
      if (e.alan) inv(f[e.alan]);
    }
  };
  f.addEventListener('input', () => calc(false));
  f.addEventListener('change', () => calc(false));
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(true); });
  if (f.iletim.value) calc(true);
});
