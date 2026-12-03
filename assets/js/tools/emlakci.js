/* Emlakçı Komisyonu — app/tools/emlakci/Calculator.php ile birebir aynı girdi eşlemesi ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-emlakci]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const money = (n) => C.tl(n) + ' TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;
  const CIKTI = ['azami_oran', 'azami_bedel', 'istenen_bedel', 'hizmet_bedeli', 'sinir_asildi', 'kdv_tutari', 'toplam', 'alici_bedel', 'alici_kdv',
    'alici_toplam', 'satici_bedel', 'satici_kdv', 'satici_toplam', 'uygulanan_oran'];
  const PARA = ['azami_bedel', 'istenen_bedel', 'hizmet_bedeli', 'kdv_tutari', 'toplam', 'alici_bedel', 'alici_kdv', 'alici_toplam', 'satici_bedel', 'satici_kdv', 'satici_toplam'];
  const r2 = C.round2;
  const sayi = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  // Tax::sayiParam
  const sp = (k, d) => { const v = String(C.params[k] ?? '').trim().replace(',', '.'); const x = Number(v); return v !== '' && Number.isFinite(x) ? x : d; };
  const val = (n, d) => { const v = f[n].value.trim(); return v === '' ? d : v; };

  // Calculator::girdi
  const girdi = () => {
    const kdv = C.num(val('kdv', String(C.params.kdv_genel ?? '20'))), liste = [0, ...C.kdvOranlari()];
    const y = radio('yontem');
    return {
      islem: radio('islem') === 'kira' ? 'kira' : 'satis', bedel: sayi(C.num(f.bedel.value)),
      yontem: ['azami', 'oran', 'tutar'].includes(y) ? y : 'azami', oran: sayi(C.num(f.oran.value)), tutar: sayi(C.num(f.tutar.value)),
      kdv: kdv !== null && Number.isFinite(kdv) && liste.includes(kdv) ? kdv : -1, alici_pay: sayi(C.num(val('alici_pay', '50'))),
    };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };

  // Calculator::kod (yedek hesap)
  const kod = (g) => {
    if (!(g.bedel > 0 && g.bedel <= 1e13)) hata('Satış bedelini ya da aylık kirayı girin (KDV hariç, 0\'dan büyük).', 'bedel');
    if (!(g.yontem !== 'oran' || (g.oran > 0 && g.oran <= 100))) hata('Anlaşılan oranı girin (%0\'dan büyük, en çok %100).', 'oran');
    if (!(g.yontem !== 'tutar' || (g.tutar > 0 && g.tutar <= 1e13))) hata('Anlaşılan hizmet bedelini girin (KDV hariç, 0\'dan büyük).', 'tutar');
    if (!(g.kdv >= 0)) hata('KDV oranını listeden seçin.', 'kdv');
    if (!(g.alici_pay >= 0 && g.alici_pay <= 100)) hata('Alıcının (kiracının) payı %0 ile %100 arasında olmalı.', 'alici_pay');
    const azami_oran = g.islem === 'satis' ? sp('emlak_komisyon_satis_azami', 4) : sp('emlak_komisyon_kira_azami_ay', 1) * 100;
    const azami_bedel = r2(g.bedel * azami_oran / 100);
    const istenen_bedel = g.yontem === 'azami' ? azami_bedel : (g.yontem === 'oran' ? r2(g.bedel * g.oran / 100) : g.tutar);
    const hizmet_bedeli = Math.min(istenen_bedel, azami_bedel);
    const kdv_tutari = r2(hizmet_bedeli * g.kdv / 100), alici_bedel = r2(hizmet_bedeli * g.alici_pay / 100), alici_kdv = r2(alici_bedel * g.kdv / 100);
    const satici_bedel = r2(hizmet_bedeli - alici_bedel), satici_kdv = r2(kdv_tutari - alici_kdv);
    return { azami_oran, azami_bedel, istenen_bedel, hizmet_bedeli, sinir_asildi: istenen_bedel > azami_bedel ? 1 : 0, kdv_tutari,
      toplam: r2(hizmet_bedeli + kdv_tutari), alici_bedel, alici_kdv, alici_toplam: r2(alici_bedel + alici_kdv), satici_bedel, satici_kdv,
      satici_toplam: r2(satici_bedel + satici_kdv), uygulanan_oran: hizmet_bedeli / g.bedel * 100 };
  };

  const FR = window.Formul ? window.Formul.arac('emlakci') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'bedel').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (g, r) => {
    const n = [];
    if (r.sinir_asildi > 0) n.push('Anlaşılan bedel (' + C.tl(r.istenen_bedel) + ' TL) yönetmelikteki sınırı aşıyor; hizmet bedeli ' + C.tl(r.azami_bedel) + ' TL ile sınırlandı.');
    n.push(g.islem === 'satis' ? 'Alıcı ve satıcı için ayrı yetki sözleşmesi yapılsa da tek hizmet bedeli alınır; aksi kararlaştırılmadıkça taraflarca eşit ödenir.'
      : 'Kiralamada sınır KDV hariç bir aylık kiradır; konut kirası KDV\'den istisna olsa da emlakçının hizmet bedeline KDV eklenir.');
    return n;
  };

  const goster = (g) => {
    root.querySelectorAll('[data-yontem]').forEach((el) => { el.hidden = el.dataset.yontem !== g.yontem; });
    const kira = g.islem === 'kira';
    out('bedelEtiket', kira ? 'Aylık kira (KDV hariç)' : 'Satış bedeli (KDV hariç)');
    out('payEtiket', kira ? 'Kiracının payı' : 'Alıcının payı');
    out('aliciAd', kira ? 'Kiracı' : 'Alıcı');
    out('saticiAd', kira ? 'Kiraya veren' : 'Satıcı');
  };

  const calc = () => {
    const g = girdi();
    goster(g);
    C.clearErrors(f);
    PARA.concat(['toplam2', 'uygulanan_oran']).forEach((k) => out(k, '—'));
    notlar.replaceChildren();
    if (f.bedel.value.trim() === '') return;
    let r;
    try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, e.alan, e.message); return; }
    PARA.forEach((k) => out(k, money(r[k])));
    out('toplam2', money(r.toplam));
    out('uygulanan_oran', '%' + C.fmt(r.uygulanan_oran, 4));
    notlar.replaceChildren(...notMetin(g, r).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  goster(girdi());
  if (f.bedel.value) calc();
})();
