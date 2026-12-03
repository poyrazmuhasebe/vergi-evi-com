/* Menkul Kıymet Getirisi ve Stopaj — app/tools/menkulkiymet/Calculator.php ile birebir aynı girdi eşlemesi, oran ön doldurma ve hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-menkulkiymet]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), notlar = root.querySelector('[data-notlar]');
  const J = JSON.parse(document.getElementById('menkulkiymet-js').textContent), P = J.P;
  const money = (n) => C.tl(n) + ' TL', yuzde = (n) => '%' + C.tl(n);
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const TURLER = ['repo', 'dibs', 'ozel_tahvil', 'finansman_bonosu', 'fon', 'hisse_fon', 'serbest_hisse_fon', 'hisse', 'eurobond'];
  const CIKTI = ['maliyet', 'getiri', 'stopaj', 'net_getiri', 'net_oran', 'yillik_net_oran'];
  const r2 = C.round2;
  const sayi = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const tarih = (s) => (/^\d{4}-\d{2}-\d{2}$/.test(s) && C.date(s) && C.date(s).toISOString().slice(0, 10) === s ? s : '');
  const tf = (t) => t.split('-').reverse().join('.');

  // Calculator::varsayilanOran
  const varsayilan = (tur, ik) => {
    switch (tur) {
      case 'repo': return P.repo;
      case 'dibs': return ik >= P.dibs_bas && ik <= P.dibs_son ? P.dibs_indirimli : P.dibs;
      case 'finansman_bonosu': return ik >= P.finansman_bas ? P.finansman_bonosu : P.finansman_bonosu_eski;
      case 'ozel_tahvil': case 'hisse_fon': case 'hisse': return P[tur];
      case 'serbest_hisse_fon': return ik >= P.serbest_bas ? P.serbest_hisse_fon : P.hisse_fon;
      case 'fon': { let o = P.fon[0][1]; P.fon.forEach(([bas, oran]) => { if (ik >= bas) o = oran; }); return o; }
      default: return 0;
    }
  };

  // Calculator::oku (oran boşsa ya da önceki ön doldurulmuş değerle aynıysa yeniden ön doldurulur; form alanı da güncellenir)
  const oku = () => {
    const tur = TURLER.includes(f.tur.value) ? f.tur.value : 'repo', ik = tarih(f.iktisap.value.trim());
    const vars = varsayilan(tur, ik !== '' ? ik : J.BUGUN);
    const os = f.oran.value.trim(), og = C.num(os), onceki = f.oran_onceki.value.trim();
    const oto = os === '' || (onceki !== '' && og !== null && og === C.num(onceki));
    const yeni = C.fmt(vars, 4);
    if (oto && os !== yeni && document.activeElement !== f.oran) f.oran.value = yeni;
    f.oran_onceki.value = yeni;
    const esas = C.num(f.esas.value || '365');
    return { ik, vars, g: { tur, anapara: sayi(C.num(f.anapara.value)), faiz: sayi(C.num(f.faiz.value)), gun: sayi(C.num(f.gun.value)),
      esas: esas === 360 || esas === 365 ? esas : -1, alis: sayi(C.num(f.alis.value)), satis: sayi(C.num(f.satis.value)),
      oran: oto ? vars : sayi(og) } };
  };
  const hata = (m, alan) => { const e = new Error(m); e.alan = alan; throw e; };

  // Calculator::kod (yedek hesap)
  const kod = (g) => {
    const repo = g.tur === 'repo';
    if (!(!repo || (g.anapara > 0 && g.anapara <= 1e13))) hata('Repo anaparasını girin (0\'dan büyük).', 'anapara');
    if (!(!repo || (g.faiz > 0 && g.faiz <= 1000))) hata('Yıllık faiz oranını girin (%0\'dan büyük, en çok %1000).', 'faiz');
    if (!(!repo || (g.gun >= 1 && g.gun <= 3650 && Math.floor(g.gun) === g.gun))) hata('Gün sayısı 1 ile 3650 arasında tam sayı olmalı.', 'gun');
    if (!(!repo || g.esas > 0)) hata('Gün esasını listeden seçin.', 'esas');
    if (!(repo || (g.alis > 0 && g.alis <= 1e13))) hata('Alış bedelini girin (0\'dan büyük).', 'alis');
    if (!(repo || (g.satis >= 0 && g.satis <= 1e13))) hata('Satış ya da itfa bedelini girin (0 veya daha büyük).', 'satis');
    if (!(g.oran >= 0 && g.oran <= 100)) hata('Stopaj oranı %0 ile %100 arasında olmalı.', 'oran');
    const maliyet = repo ? g.anapara : g.alis;
    const getiri = repo ? r2(g.anapara * g.faiz / 100 * g.gun / g.esas) : r2(g.satis - g.alis);
    const stopaj = getiri > 0 ? r2(getiri * g.oran / 100) : 0, net_getiri = r2(getiri - stopaj);
    return { maliyet, getiri, stopaj, net_getiri, net_oran: net_getiri / maliyet * 100, yillik_net_oran: repo ? net_getiri / g.anapara * g.esas / g.gun * 100 : 0 };
  };

  const FR = window.Formul ? window.Formul.arac('menkulkiymet') : null;
  const formul = (g) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla(g, C.params); } catch (e) { const x = new Error(e.message); x.alan = (e.alan || 'alis').split(',')[0]; throw x; }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  // Calculator::notlar
  const notMetin = (ik, g, r, vars) => {
    const n = [];
    if (g.tur === 'dibs') n.push('DİBS ve kamu kira sertifikalarında %' + C.fmt(P.dibs_indirimli) + ' oran ' + tf(P.dibs_bas) + ' ile ' + tf(P.dibs_son)
      + ' arasında iktisap edilenlere uygulanır; ' + tf(P.dibs_bas) + ' öncesinde ve ' + tf(P.dibs_son) + ' sonrasında (yeni karar çıkmazsa) iktisap edilenlerde %' + C.fmt(P.dibs) + ' uygulanır.');
    if (g.tur === 'eurobond') n.push('Yurt dışında ihraç edilen eurobondların faiz ve alım satım kazancından Türkiye\'de stopaj yapılmaz; gelir, tutarına ve diğer gelirlerinize göre yıllık beyannameyle beyan edilebilir.');
    if (g.tur === 'fon' && ik !== '' && ik >= '2020-12-23' && ik < '2024-11-01') n.push('Bu dönemdeki %0 ve %7,5 oranları değişken, karma, eurobond, dış borçlanma, yabancı, serbest ve döviz fonlarına uygulanmadı; bu fonlarda oranı kontrol edin.');
    if (g.tur === 'ozel_tahvil' && ik !== '' && ik < '2025-02-01') n.push('01.02.2025 öncesi iktisap edilen özel sektör ve banka tahvillerinde indirimli oranlar vadeye göre değişir; oranı kontrol edin.');
    if (['fon', 'hisse_fon', 'serbest_hisse_fon'].includes(g.tur)) n.push('Portföyünün sürekli en az %51\'i BİST hisse senedi olan fonların bir yıldan fazla elde tutulan paylarında tevkifat yapılmaz (TEFAS dışı serbest fonlar hariç).');
    if (ik !== '' && ik < '2006-01-01') n.push('01.01.2006 öncesi iktisap edilen menkul kıymetler geçici 67 kapsamında değildir; eski mevzuata göre değerlendirilir.');
    if (r && r.getiri <= 0) n.push('Getiri yok ya da zarar var; stopaj hesaplanmaz. Aynı türden menkul kıymet kazanç ve zararlarının mahsubunu aracı kurum yapar.');
    if (Math.abs(g.oran - vars) > 1e-9 && g.oran >= 0) n.push('Girdiğiniz stopaj oranı (%' + C.fmt(g.oran, 4) + ') seçilen tür ve tarih için önerilen orandan (%' + C.fmt(vars, 4) + ') farklı.');
    if (g.tur !== 'eurobond') n.push('Geçici 67 kapsamında tevkif edilen vergi nihai vergidir; bu gelir için ayrıca yıllık beyanname verilmez.');
    return n;
  };

  const calc = () => {
    const { ik, vars, g } = oku();
    const repo = g.tur === 'repo';
    root.querySelectorAll('[data-repo]').forEach((el) => { el.hidden = !repo; });
    root.querySelector('[data-alim]').hidden = repo;
    out('onerilen', '%' + C.fmt(vars, 4));
    C.clearErrors(f);
    CIKTI.concat(['net2']).forEach((k) => out(k, '—'));
    let r = null, hataVar = false;
    if ((repo ? f.anapara : f.alis).value.trim() !== '') {
      try { r = formul(g) || kod(g); } catch (e) { C.markErrors(f, e.alan, e.message); hataVar = true; }
    }
    notlar.replaceChildren(...notMetin(ik, g, hataVar ? null : r, vars).map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
    if (!r) return;
    ['maliyet', 'getiri', 'stopaj', 'net_getiri'].forEach((k) => out(k, money(r[k])));
    out('net2', money(r.net_getiri));
    out('net_oran', yuzde(r.net_oran));
    out('yillik_net_oran', yuzde(r.yillik_net_oran));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  calc();
})();
