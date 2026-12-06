/* gecikmezammi aracı istemci hesabı — app/tools/gecikmezammi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // Calculator.php ile birebir aynı hesap (app/tools/gecikmezammi/Calculator.php).
  const root = document.querySelector('[data-gz]'); if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const body = document.querySelector('[data-plan]'), foot = document.querySelector('[data-plan-foot]');
  let rates = []; try { rates = JSON.parse(document.getElementById('gz-oranlar').textContent); } catch (_) { rates = []; }
  // Alacak türü → [aylık orana katsayı, tek seferlik oran %] (Calculator::turAyarlari; parametrelerden)
  let TUR = { vergi: [1, 0] }; try { TUR = JSON.parse(document.getElementById('gz-turler').textContent) || TUR; } catch (_) { /* varsayılan */ }
  const notEl = root.querySelector('[data-gz-not]'), kaymaEl = root.querySelector('[data-gz-kayma]');
  // Vade kaydırması (isteğe bağlı; Calculator::vadeKaydir, App\Core\Takvim::tatiller/kaydir/kaymaNotu ile aynı kural ve metin):
  // son gün hafta sonu ya da tam gün resmî tatilse izleyen ilk iş günü (VUK md. 18; 6183 md. 8); arife yarım günleri süreyi uzatmaz.
  let TK = { bayramlar: {}, yil: [2000, 2100] }; try { TK = JSON.parse(document.getElementById('gz-takvim').textContent) || TK; } catch (_) { /* varsayılan */ }
  const DAY = 86400000;
  const d = (iso) => { const [y, m, g] = iso.split('-').map(Number); return new Date(Date.UTC(y, m - 1, g)); };
  const fd = (dt) => String(dt.getUTCDate()).padStart(2, '0') + '.' + String(dt.getUTCMonth() + 1).padStart(2, '0') + '.' + dt.getUTCFullYear();
  // Calculator::tarih ile aynı: YYYY-AA-GG biçiminde geçerli takvim günü.
  const okD = (s) => /^\d{4}-\d{2}-\d{2}$/.test(s) && d(s).toISOString().slice(0, 10) === s;
  const addDays = (dt, n) => new Date(dt.getTime() + n * DAY);
  const iso = (dt) => dt.toISOString().slice(0, 10);
  const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  const kisa = (dt) => dt.getUTCDate() + ' ' + AYLAR[dt.getUTCMonth()] + ' ' + String(dt.getUTCFullYear()).padStart(4, '0');
  // Takvim::bayramTanimli ile aynı: yıl ancak ramazan VE kurban tanımlıysa "tanımlı" (kısmi kayıtta not verilir; tanımlı olan bayram yine düşülür)
  const bayramVar = (y) => !!(TK.bayramlar && TK.bayramlar[y] && TK.bayramlar[y].ramazan && TK.bayramlar[y].kurban);
  const tatiller = (y) => {
    const t = {}, Y = String(y).padStart(4, '0');
    const ekle = (tr, ad, yarim) => { t[tr] = t[tr] ? [t[tr][0] + ' / ' + ad, t[tr][1] && yarim] : [ad, yarim]; };
    ekle(Y + '-01-01', 'Yılbaşı', false); ekle(Y + '-04-23', 'Ulusal Egemenlik ve Çocuk Bayramı', false); ekle(Y + '-05-01', 'Emek ve Dayanışma Günü', false);
    ekle(Y + '-05-19', 'Atatürk\'ü Anma, Gençlik ve Spor Bayramı', false);
    if (y >= 2017) ekle(Y + '-07-15', 'Demokrasi ve Millî Birlik Günü', false);
    ekle(Y + '-08-30', 'Zafer Bayramı', false); ekle(Y + '-10-28', 'Cumhuriyet Bayramı arifesi (yarım gün)', true); ekle(Y + '-10-29', 'Cumhuriyet Bayramı', false);
    for (const [k, ad, sure] of [['ramazan', 'Ramazan Bayramı', 3], ['kurban', 'Kurban Bayramı', 4]]) {
      const ilk = TK.bayramlar && TK.bayramlar[y] ? TK.bayramlar[y][k] : null; if (!ilk) continue;
      const g = d(ilk); ekle(iso(addDays(g, -1)), ad + ' arifesi (yarım gün)', true);
      for (let i = 0; i < sure; i++) ekle(iso(addDays(g, i)), ad + ' ' + (i + 1) + '. gün', false);
    }
    return t;
  };
  const isGunu = (dt) => { const w = dt.getUTCDay(); if (w === 0 || w === 6) return false; const t = tatiller(dt.getUTCFullYear())[iso(dt)]; return !t || t[1]; };
  const vadeKaydir = (vade) => {
    const y = vade.getUTCFullYear();
    if (y < TK.yil[0] || y > TK.yil[1]) return { vade, not: null };
    let son = vade; for (let i = 0; i < 30 && !isGunu(son); i++) son = addDays(son, 1);
    const kaydi = iso(son) !== iso(vade);
    let not = '';
    if (kaydi) {
      const t = tatiller(y)[iso(vade)], neden = t && !t[1] ? t[0] : 'hafta sonu';
      not = 'Kanuni son gün ' + kisa(vade) + ' (' + neden + ') olduğundan süre izleyen ilk iş gününe (' + kisa(son) + ') uzar (VUK md. 18; 6183 md. 8). Gecikme zammı '
        + kisa(addDays(son, 1)) + ' tarihinden itibaren işler.';
    } else {
      const t = tatiller(y)[iso(son)];
      if (t && t[1]) not = 'Son gün ' + t[0] + '; yarım gün tatil süreyi uzatmaz, işlemleri öğleden önce tamamlayın.';
    }
    const eksik = [...new Set([y, son.getUTCFullYear()])].filter((x) => !bayramVar(x));
    if (eksik.length) not = (not + ' ' + eksik.join(', ') + ' yılı dinî bayram tarihleri sitede tanımlı olmadığından yalnız hafta sonu ve sabit tatiller dikkate alındı.').trim();
    return { vade: kaydi ? son : vade, not: not === '' ? null : not };
  };
  const addMonths = (a, n) => { const y = a.getUTCFullYear(), m = a.getUTCMonth() + n; const last = new Date(Date.UTC(y, m + 1, 0)).getUTCDate(); return new Date(Date.UTC(y, m, Math.min(a.getUTCDate(), last))); };
  const span = (a, e) => {
    let n = (e.getUTCFullYear() - a.getUTCFullYear()) * 12 + e.getUTCMonth() - a.getUTCMonth();
    while (n > 0 && addMonths(a, n) > e) n--;
    n = Math.max(0, n);
    return [n, Math.round((e - addMonths(a, n)) / DAY)];
  };
  // Calculator::gunlukOran: aylık % / 30, kesir olarak 6 haneye yukarı yuvarlanır (3,2 → 0,1067; 3,7 → 0,1234).
  const gunluk = (r) => Math.ceil(Math.round(r * 10000 / 30 * 1e6) / 1e6) / 10000;
  const r2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
  const r4 = (n) => Math.round((n + Number.EPSILON) * 10000) / 10000;
  const pct = (n) => '%' + n.toLocaleString('tr-TR', { maximumFractionDigits: 4 });
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  // Yayındaki formül (Yönetim → Hesaplama formülleri; oran tarihçesi liste girdisi, dönem seçimi formülde) varsa dönemler ve toplamlar
  // onunla — Calculator::formul ile aynı girdi; yoksa/bozuksa aşağıdaki yedek hesap. Doğrulama hatasında Formul.DogrulamaHatasi fırlar.
  const FR = window.Formul ? window.Formul.arac('gecikmezammi') : null;
  // Yayındaki formül alacak türü kipinden önceki sürümse katsayılı hesap yedek yoldan (Calculator::formulKipli ile aynı)
  const KIPLI = (() => { try { return JSON.parse(document.getElementById('formul-tanim').textContent).tanim.girdiler.some((g) => g.ad === 'katsayi'); } catch (_) { return false; } })();
  const formul = (tutar, vade, odeme, kat, tek) => {
    if (!FR || ((kat !== 1 || tek > 0) && !KIPLI)) return null;
    const R = FR.hesapla({ tutar, vade, odeme, oranlar: rates.map((r) => ({ baslangic: String(r[0]), oran: +r[1] })), katsayi: kat, tek_sefer_orani: tek });
    if (!R || !R.donemler || !Array.isArray(R.donemler.satirlar) || !['toplamZam', 'toplamOran', 'odenecek', 'toplamGun'].every((k) => typeof R[k] === 'number')
      || typeof R.uygulanmaz !== 'boolean' || typeof R.tekSefer !== 'boolean') return null;
    const rows = R.uygulanmaz || R.tekSefer ? [] : R.donemler.satirlar.filter((x) => x.uygulanir === true).map((x) => [fd(d(x.baslangic)), fd(d(x.bitis)), x.ay, x.gun, x.oran, x.uygulanan, x.zam]);
    return rows.every((x) => x.slice(2).every((v) => typeof v === 'number')) ? { rows, tz: R.toplamZam, to: R.toplamOran, gun: R.toplamGun, odenecek: R.odenecek } : null;
  };
  let last = null;
  // Hatalı alanı işaretle / tüm işaretleri temizle (aria-invalid + aria-describedby → #gecikmezammi-hata-js).
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('gecikmezammi-hata'));
  const inv = (x) => { if (Array.isArray(x)) return x.forEach((y) => inv(y)); if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['gecikmezammi-hata-js'].concat(strip(x)).join(' ')); };
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const calc = () => {
    if (FR && FR.sunucuda) return; // formül süre sınırını aştı: hesap sunucuda (form normal gönderilir)
    const tutar = C.num(f.tutar.value);
    // Hata gösterildiğinde eski sonuç ekranda kalmaz.
    const reset = () => {
      last = null;
      root.querySelectorAll('[data-o]').forEach((el) => { el.textContent = '—'; });
      body.replaceChildren(); foot.replaceChildren(); document.querySelector('[data-plan-wrap]').hidden = true;
      if (notEl) notEl.hidden = true;
    };
    const fail = (m) => { reset(); err.textContent = m; err.hidden = false; };
    const failAt = (m, x) => { fail(m); inv(x); }; // hatalı alanı da işaretler
    if (kaymaEl) { kaymaEl.hidden = true; kaymaEl.textContent = ''; }
    err.hidden = true; root.querySelectorAll('[data-ssr-err]').forEach((el) => { el.hidden = true; }); valid();
    if (tutar === null) return reset();
    if (Number.isNaN(tutar) || !(tutar >= 0.01 && tutar <= 1e13)) return failAt('Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 10.000,00).', f.tutar);
    if (!okD(f.vade.value) || !okD(f.odeme.value)) return failAt('Vade ve ödeme tarihini seçin.', [!okD(f.vade.value) && f.vade, !okD(f.odeme.value) && f.odeme].filter(Boolean));
    const odeme = d(f.odeme.value);
    let vade = d(f.vade.value);
    if (f.kaydir && f.kaydir.checked) {
      const k = vadeKaydir(vade); vade = k.vade;
      if (kaymaEl && k.not) { kaymaEl.textContent = k.not; kaymaEl.hidden = false; }
    }
    const vadeIso = iso(vade);
    if (!(odeme > vade)) return failAt('Ödeme tarihi vade tarihinden sonra olmalıdır; vadesinde yapılan ödemeye gecikme zammı uygulanmaz.', [f.vade, f.odeme]);
    if (!rates.length || vade < addDays(d(rates[0][0]), -1)) return failAt('Oran tablosu ' + (rates.length ? fd(d(rates[0][0])) : '') + ' tarihinden başlıyor; daha eski vadeler için hesap yapılamaz.', f.vade);
    const [kat, tek] = TUR[f.tur ? f.tur.value : 'vergi'] || TUR.vergi || [1, 0];
    let F = null;
    try { F = formul(tutar, vadeIso, f.odeme.value, kat, tek); } catch (e) {
      if (!window.Formul || !(e instanceof window.Formul.DogrulamaHatasi)) throw e;
      return failAt(e.message, String(e.alan || '').split(',').map((a) => f.elements[a.trim()]).filter(Boolean));
    }
    const ilkGun = addDays(vade, 1), rows = F ? F.rows : []; let tz = 0, to = 0;
    for (let k = 0; !F && k < rates.length; k++) {
      const bas = d(rates[k][0]), son = k + 1 < rates.length ? addDays(d(rates[k + 1][0]), -1) : odeme;
      const first = bas > ilkGun ? bas : ilkGun, lastD = son < odeme ? son : odeme;
      if (first > lastD) continue;
      const [ay, gun] = span(addDays(first, -1), lastD), r = +rates[k][1] * kat;
      const uyg = ay * r + gun * gunluk(r), zam = r2(tutar * uyg / 100);
      tz += zam; to += uyg;
      rows.push([fd(first), fd(lastD), ay, gun, r, r4(uyg), zam]);
    }
    if (!F && (tek > 0 || kat === 0)) rows.length = 0; // köy alacağı (tek sefer) ve zam uygulanmayan türde döküm yok
    tz = F ? F.tz : (tek > 0 ? r2(tutar * tek / 100) : r2(tz)); to = F ? F.to : (tek > 0 ? tek : r4(to));
    if (notEl) {
      const m = tek > 0 ? 'Köylerde tahsildarca toplanan alacaklarda süreye bağlı olmayan tek seferlik zam uygulanır (6183 md. 53).'
        : kat === 0 ? 'Bu alacak türüne gecikme zammı uygulanmaz (6183 md. 51/3).'
          : kat !== 1 ? 'Mahkemelerce verilen ceza nitelikli alacaklarda oranın yarısı uygulanır (6183 md. 51/3); günlük oran yarıya indirilmiş aylık orandan bulunur.' : '';
      notEl.textContent = m; notEl.hidden = m === '';
    }
    out('toplamZam', C.tl(tz) + '\u00a0TL'); out('tutar', C.tl(tutar) + '\u00a0TL');
    out('toplamGun', (F ? F.gun : Math.round((odeme - vade) / DAY)) + ' gün'); out('toplamOran', pct(to)); out('odenecek', C.tl(F ? F.odenecek : r2(tutar + tz)) + '\u00a0TL');
    body.replaceChildren(...rows.map((x) => { const tr = document.createElement('tr'); tr.append(C.td(x[0]), C.td(x[1]), C.td(x[2], 'r'), C.td(x[3], 'r'), C.td(pct(x[4]), 'r'), C.td(pct(x[5]), 'r'), C.td(C.tl(x[6]), 'r')); return tr; }));
    const ft = document.createElement('tr'); ft.className = 'total'; const c = C.td('Toplam'); c.colSpan = 5;
    ft.append(c, C.td(pct(to), 'r'), C.td(C.tl(tz), 'r')); foot.replaceChildren(ft);
    document.querySelector('[data-plan-wrap]').hidden = rows.length === 0;
    last = rows;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelector('[data-csv]').addEventListener('click', () => {
    if (!last) calc(); if (!last) return;
    C.csv('gecikme-zammi-dokumu.csv', [['Başlangıç', 'Bitiş', 'Ay', 'Gün', 'Aylık oran', 'Uygulanan oran', 'Gecikme zammı'], ...last.map((x) => [x[0], x[1], x[2], x[3], pct(x[4]), pct(x[5]), C.tl(x[6])])]);
  });
  if (f.tutar.value) calc();
});
