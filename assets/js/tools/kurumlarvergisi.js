/* kurumlarvergisi aracı istemci hesabı — app/tools/kurumlarvergisi/views/index.php (scripts bölümü, calc-kit.js'den sonra, defer). */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  // app/tools/kurumlarvergisi/Calculator.php (hesapla, form) ile birebir aynı hesap ve aynı metinler.
  const root = document.querySelector('[data-kv]'); if (!root || !window.Calc) return;
  const { num, tl, round2 } = window.Calc;
  let P = {}; try { P = JSON.parse(document.getElementById('kv-params').textContent || '{}'); } catch (_) { P = {}; }
  const f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const set = (k, t) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = t; };
  const T = (n) => tl(n) + '\u00a0TL';
  // Sonuç tablosu tutarı: sunucudaki $sgn ile aynı (negatif/indirim "−", yuvarlanmış sıfır işaretsiz)
  const S = (n, ded) => { const r = round2(n) * (ded ? -1 : 1); return (r < 0 ? '−' : '') + tl(Math.abs(r)) + '\u00a0TL'; };
  const fmt = (n) => n.toLocaleString('tr-TR', { maximumFractionDigits: 2 });
  const KEYS = ['kurumKazanci', 'zararIstisna', 'gecmisZarar', 'digerIndirim', 'matrah', 'genelVergi', 'vazgecilen', 'hesaplanan', 'asgariZarar', 'asgariMatrah', 'asgariNet', 'asgariFark', 'tahakkuk', 'mahsup', 'odenecek', 'odenecek2', 'iade', 'efektif'];
  // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/kurumlarvergisi/formul.json); yoksa ya da hata verirse aşağıdaki yedek hesap.
  const FR = window.Formul ? window.Formul.arac('kurumlarvergisi') : null;
  const CIKTI = ['kurumKazanci', 'zararIstisna', 'gecmisZarar', 'digerIndirim', 'donemZarari', 'matrah', 'oran', 'genelVergi', 'vazgecilen', 'hesaplanan',
    'asgariZarar', 'asgariMatrah', 'asgariBrut', 'asgariNet', 'asgariFark', 'tahakkuk', 'mahsup', 'odenecek', 'iade', 'efektif', 'ihracatKul', 'uretimKul'];
  const formulden = (g, p) => {
    if (!FR) return null;
    const r = FR.hesapla({ ticari: g.ticari, kkeg: g.kkeg, zarar_istisna: g.zararIstisna, gecmis_zarar: g.gecmisZarar, diger_indirim: g.digerIndirim,
      kurum: g.kurum, ihracat: g.ihracat, uretim: g.uretim, halka_arz: g.halkaArz ? 1 : 0, muaf: g.muaf ? 1 : 0, asgari_dus: g.asgariDus,
      zarar_asgari: g.zararAsgari ? 1 : 0, gecici: g.gecici, stopaj: g.stopaj, genel_oran: p.genel, finans_oran: p.finans, asgari_oran: p.asgari,
      ihracat_puan: p.ihracat, uretim_puan: p.uretim, halka_arz_puan: p.halkaArz }, window.Calc.params);
    return r && CIKTI.every((k) => typeof r[k] === 'number') ? r : null;
  };
  const sayisal = (g, p) => {
    const kurumKazanci = g.ticari + g.kkeg, b = kurumKazanci - g.zararIstisna;
    let gzKul = 0, diKul = 0, matrah = 0, donemZarari = 0;
    if (b > 0) { gzKul = Math.min(b, g.gecmisZarar); const c = b - gzKul; diKul = Math.min(c, g.digerIndirim); matrah = c - diKul; } else { donemZarari = -b; }
    const finans = g.kurum === 'finans', oran = g.kurum === 'genel' ? p.genel : p.finans; // finansal; YİD/KÖİ ve tasarruf finansmanı: %30
    // Matrahı aşarsa önce puanı yüksek olan (formul.json uretim_once): 2026'ya kadar ihracat (5 > 1), 2027+ üretim (12,5 > 5)
    const uOnce = p.uretim > p.ihracat, ur = uOnce ? Math.min(g.uretim, matrah) : Math.min(g.uretim, matrah - Math.min(g.ihracat, matrah));
    const ihr = Math.min(g.ihracat, matrah - (uOnce ? ur : 0)), halka = g.halkaArz && !finans;
    const vazgecilen = ihr * p.ihracat / 100 + ur * p.uretim / 100 + (halka ? matrah * p.halkaArz / 100 : 0);
    const hesaplanan = matrah * oran / 100 - vazgecilen;
    const asgariZarar = g.zararAsgari ? gzKul : 0, asgariMatrah = Math.max(0, kurumKazanci - g.asgariDus - asgariZarar), asgariBrut = asgariMatrah * p.asgari / 100;
    const asgariNet = Math.max(0, asgariBrut - vazgecilen), tahakkuk = g.muaf ? hesaplanan : Math.max(hesaplanan, asgariNet);
    const asgariFark = tahakkuk - hesaplanan, mahsup = g.gecici + g.stopaj, fark = tahakkuk - mahsup;
    return { kurumKazanci, zararIstisna: g.zararIstisna, gecmisZarar: gzKul, digerIndirim: diKul, donemZarari, matrah, oran, genelVergi: matrah * oran / 100, vazgecilen, hesaplanan,
      asgariZarar, asgariMatrah, asgariBrut, asgariNet: g.muaf ? 0 : asgariNet, asgariFark, tahakkuk, mahsup, odenecek: Math.max(0, fark), iade: Math.max(0, -fark),
      efektif: matrah > 0 ? tahakkuk / matrah * 100 : 0, ihracatKul: ihr, uretimKul: ur };
  };
  // Calculator::siraNotu ile aynı metin
  // uOnce: hesapta fiilen önce üretim payı mı kullanıldı (yayındaki formülden okunur; denetim m1)
  const siraNotu = (p, uOnce) => { const yuksek = p.uretim > p.ihracat; if (uOnce === undefined) uOnce = yuksek;
    return 'Önce ' + (uOnce === yuksek ? 'indirimi yüksek olan ' : '') + (uOnce ? 'üretim' : 'ihracat') + ' payına, kalan matraha '
    + (uOnce ? 'ihracat' : 'üretim') + ' payına indirim uygulandı; bu sıra mevzuatta açıkça düzenlenmemiştir, payların toplamı normalde matrahı aşmaz.'; };
  const hesapla = (g, p) => {
    const s = formulden(g, p) || sayisal(g, p);
    const finans = g.kurum === 'finans', b = s.kurumKazanci - s.zararIstisna;
    const gzKul = s.gecmisZarar, diKul = s.digerIndirim, donemZarari = s.donemZarari, ihr = s.ihracatKul, ur = s.uretimKul;
    const asgariZarar = s.asgariZarar, asgariFark = s.asgariFark, iade = s.iade, notlar = [];
    if (donemZarari > 0) notlar.push('Dönem zararı ' + T(donemZarari) + '; izleyen 5 hesap döneminin kârından indirilebilir. Geçmiş yıl zararları ve kazanç şartlı indirimler bu dönem kullanılamadı.');
    if (g.gecmisZarar > gzKul && b > 0) notlar.push('Mahsup edilemeyen ' + T(g.gecmisZarar - gzKul) + ' geçmiş yıl zararı, 5 yıllık süresi dolmadıysa sonraki dönemlere devreder.');
    if (g.digerIndirim > diKul && b > 0) notlar.push('Kazanç yetersizliği nedeniyle ' + T(g.digerIndirim - diKul) + ' istisna ve indirim kullanılamadı; devredip devretmediği türüne göre değişir.');
    if (g.ihracat > ihr || g.uretim > ur) { notlar.push('İndirimli orana tabi kazançlar matrahı aştığı için indirimli oran en fazla matrah kadar uygulandı.'); if (g.ihracat > 0 && g.uretim > 0) notlar.push(siraNotu(p, Math.abs(ur - Math.min(g.uretim, s.matrah)) < 0.005)); }
    if (p.uretim7582 && ur > 0) notlar.push('Matrahın ' + T(ur) + ' tutarındaki üretim payına kurumlar vergisi oranı ' + fmt(p.uretim) + ' puan indirimli uygulandı (KVK md. 32/8, 7582 sayılı Kanun; 26 Seri No.lu tebliğ). Bu pay, matrah × (üretim kazancı ÷ ticari bilanço kârı) ile bulunur ve üretim kazancını aşamaz; ihraç edilen ürünlerin kazancı bu paya dahildir, ayrıca ihracat indirimi almaz.');
    if (g.halkaArz && finans) notlar.push('Finansal kurumlar halka arz indiriminden yararlanamadığı için 2 puan indirim uygulanmadı.');
    if (g.muaf) notlar.push('Asgari kurumlar vergisi uygulanmadı (muafiyet seçildi).');
    else {
      if (asgariZarar > 0) notlar.push('Mahsup edilen ' + T(asgariZarar) + ' geçmiş yıl zararı asgari vergi matrahından da düşüldü (Danıştay 3. Daire 25.11.2025, E.2024/5700 K.2025/4831 iptal kararı). GİB 2025 kurumlar vergisi beyanname programı da geçmiş yıl zararını asgari matrahtan düşmektedir (01.04.2026 ek duyurusu).');
      else if (gzKul > 0) notlar.push('Geçmiş yıl zararı asgari vergi matrahından düşülmedi (23 Seri No. KVGT görüşü; Danıştay bu kısmı 25.11.2025 tarihli kararla iptal etti).');
      if (asgariFark > 0) notlar.push('Hesaplanan kurumlar vergisi asgari kurumlar vergisinin altında kaldığı için ' + T(asgariFark) + ' fark eklendi.');
    }
    if (iade > 0) notlar.push('Mahsup edilen geçici vergi ve stopajlar tahakkuk eden vergiyi ' + T(iade) + ' aşıyor; fark talep üzerine iade veya mahsup edilir.');
    return Object.assign({}, s, { notlar });
  };
  const strip = (x) => (x.getAttribute('aria-describedby') || '').split(' ').filter((t) => t && !t.startsWith('kurumlarvergisi-hata'));
  const inv = (names) => names.forEach((n) => { const x = f.elements[n]; if (!x) return; x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', ['kurumlarvergisi-hata-js'].concat(strip(x)).join(' ')); });
  const valid = () => f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); const dd = strip(x); dd.length ? x.setAttribute('aria-describedby', dd.join(' ')) : x.removeAttribute('aria-describedby'); });
  const radio = (n) => { const el = f.elements[n]; return el ? el.value : undefined; }; // radyo grubu (RadioNodeList) ve select için ortak
  const clear = () => { KEYS.forEach((k) => set(k, '—')); root.querySelector('[data-o-notlar]').hidden = true; };
  const paramNot = (p) => p.yil + ' hesap dönemi: genel oran %' + fmt(p.genel) + ', finansal kurumlar, tasarruf finansman ve YİD/KÖİ şirketleri %' + fmt(p.finans)
    + ', asgari kurumlar vergisi %' + fmt(p.asgari) + ', ihracat ' + fmt(p.ihracat) + ' puan, üretim '
    + fmt(p.uretim) + ' puan, halka arz ' + fmt(p.halkaArz) + ' puan indirim. Takvim yılı için beyan ve ödeme son günü: ' + p.sonGun + '.' + (p.uretimNot || '');
  const calc = () => {
    err.hidden = true; { const ssrHata = f.querySelector('.alert-error:not([data-err])'); if (ssrHata) { ssrHata.hidden = true; f.removeAttribute('aria-describedby'); } } /* JS yeniden hesaplar: sunucu hatası ekranda kalmaz */ valid();
    const p = P[f.yil.value] || P[Object.keys(P)[0]]; if (!p) return;
    root.querySelector('[data-o-param]').textContent = paramNot(p);
    { const up = root.querySelector('[data-o-up]'), ip = root.querySelector('[data-o-ip]'); if (up) up.textContent = fmt(p.uretim); if (ip) ip.textContent = fmt(p.ihracat); }
    const kurum = ['finans', 'yid'].includes(radio('kurum')) ? radio('kurum') : 'genel';
    root.querySelector('[data-o-oran]').textContent = '%' + fmt(kurum === 'genel' ? p.genel : p.finans);
    const fail = (m, names) => { err.textContent = m; err.hidden = false; inv(names); clear(); };
    if (!f.ticari.value.trim()) return clear();
    const ks = ['ticari', 'kkeg', 'zarar_istisna', 'gecmis_zarar', 'diger_indirim', 'ihracat', 'uretim', 'asgari_dus', 'gecici', 'stopaj'], n = {};
    ks.forEach((k) => { n[k] = num(f.elements[k].value); });
    const bad = ks.filter((k) => n[k] !== null && Number.isNaN(n[k]));
    if (bad.length) return fail('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', bad);
    const neg = ks.filter((k) => n[k] !== null && n[k] < 0);
    if (neg.length) return fail('Tutarlar negatif olamaz; dönem zararını "Zarar" seçeneğiyle girin.', neg);
    const big = ks.filter((k) => n[k] !== null && n[k] > 1e13);
    if (big.length) return fail('Tutar en fazla 10.000.000.000.000\u00a0TL olabilir.', big);
    if (n.ticari === null) return fail('Ticari bilanço kârını ya da zararını girin.', ['ticari']);
    if (p.uretimHata && kurum !== 'genel' && (n.uretim ?? 0) > 0) return fail(p.uretimHata, ['uretim']); // Calculator::uretimHatasi (2027+ %30 oranlı kurumda üretim)
    const v = (k) => n[k] ?? 0;
    let r;
    try {
      r = hesapla({ ticari: radio('sonuc_turu') === 'zarar' ? -v('ticari') : v('ticari'), kkeg: v('kkeg'), zararIstisna: v('zarar_istisna'), gecmisZarar: v('gecmis_zarar'),
        digerIndirim: v('diger_indirim'), kurum, ihracat: v('ihracat'), uretim: v('uretim'), halkaArz: f.halka_arz.checked, muaf: f.asgari_muaf.checked,
        asgariDus: v('asgari_dus'), zararAsgari: f.querySelector('input[type="checkbox"][name="zarar_asgari"]').checked, gecici: v('gecici'), stopaj: v('stopaj') }, p);
    } catch (x) { // yayındaki formülün doğrulaması: mesaj + formülün "alan" anahtarı
      if (window.Formul && x instanceof window.Formul.DogrulamaHatasi) return fail(x.message, x.alan ? String(x.alan).split(',') : []);
      throw x;
    }
    ['kurumKazanci', 'matrah', 'genelVergi', 'hesaplanan', 'asgariMatrah', 'asgariNet', 'asgariFark', 'tahakkuk', 'odenecek', 'iade'].forEach((k) => set(k, S(r[k])));
    set('odenecek2', S(r.odenecek)); ['zararIstisna', 'gecmisZarar', 'digerIndirim', 'vazgecilen', 'asgariZarar', 'mahsup'].forEach((k) => set(k, S(r[k], true)));
    set('efektif', '%' + tl(r.efektif));
    const ul = root.querySelector('[data-o-notlar]');
    ul.replaceChildren(...r.notlar.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; })); ul.hidden = r.notlar.length === 0;
  };
  f.addEventListener('input', calc); f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  if (f.ticari.value) calc();
});
