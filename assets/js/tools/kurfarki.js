/* Kur Farkı Hesaplama — app/tools/kurfarki/Calculator.php ile birebir aynı hesap. */
(() => {
  'use strict';
  const root = document.querySelector('[data-kurfarki]');
  if (!root || !window.Calc) return;
  const C = window.Calc, f = root.querySelector('form'), err = root.querySelector('[data-err]');
  const kayitBody = root.querySelector('[data-kayit]'), notlar = root.querySelector('[data-notlar]'), faturaBox = root.querySelector('[data-fatura]');
  const money = (n) => C.tl(n) + '\u00a0TL';
  const out = (k, v) => { const el = root.querySelector('[data-o="' + k + '"]'); if (el) el.textContent = v; };
  const radio = (n) => (f.querySelector('[name="' + n + '"]:checked') || {}).value;

  const clear = () => {
    err.hidden = true;
    const ssr = f.querySelector('[data-ssr-err]'); if (ssr) ssr.hidden = true;
    f.querySelectorAll('[aria-invalid]').forEach((x) => { x.removeAttribute('aria-invalid'); x.removeAttribute('aria-describedby'); });
    ['tutar', 'tutar2', 'eski', 'yeni', 'durum'].forEach((k) => out(k, '—'));
    kayitBody.replaceChildren(); notlar.replaceChildren(); faturaBox.hidden = true;
  };
  const fail = (msg, name) => {
    err.textContent = msg; err.hidden = false;
    const x = typeof name === 'string' && name ? f.elements.namedItem(name) : null; // formül alanı: prototip güvenli
    if (x && typeof x.setAttribute === 'function') { x.setAttribute('aria-invalid', 'true'); x.setAttribute('aria-describedby', 'kurfarki-hata-js'); }
  };

  // Yayındaki formül (Yönetim → Hesaplama formülleri) varsa doğrulamalar ve tutarlar onunla; yoksa/bozuksa aşağıdaki yedek hesap.
  // Girdi eşlemesi Calculator::formul ile aynı: boş / sonlu olmayan / 10¹⁸'i aşan sayı −1. Kayıtlar ve notlar tutarlardan üretilir.
  const FR = window.Formul ? window.Formul.arac('kurfarki') : null;
  const CIKTI = ['eski_tl', 'yeni_tl', 'kur_farki', 'fark_tutari', 'matrah', 'kdv', 'fatura_toplami'];
  const sn = (x) => (typeof x === 'number' && Number.isFinite(x) && Math.abs(x) <= 1e18 ? x : -1);
  const formul = (islem, kapsam, d, ek, yk, kdv) => {
    if (!FR) return null;
    let R;
    try { R = FR.hesapla({ islem, kapsam, doviz: sn(d), eski_kur: sn(ek), yeni_kur: sn(yk), kdv_orani: sn(kdv) }); } catch (e) {
      const m = e.message, x = new Error(m);
      // Hatalı alan: formül doğrulamasının "alan" anahtarı; yoksa mesaj öneki (eski tanımlar)
      x.alan = e.alan || (m.startsWith('Döviz') ? 'tutar' : (m.startsWith('İşlem') ? 'eskiKur' : (m.startsWith('KDV') ? 'kdv' : 'yeniKur')));
      throw x;
    }
    return R && CIKTI.every((k) => typeof R[k] === 'number') ? R : null;
  };

  const hesapla = (poz, islem, d, eskiKur, yeniKur, kapsam, kdvOran, F) => {
    const kdvli = islem === 'tahsil' && kapsam !== 'yok';
    const eski = F ? F.eski_tl : C.round2(d * eskiKur), yeni = F ? F.yeni_tl : C.round2(d * yeniKur);
    const fark = F ? F.kur_farki : C.round2(yeni - eski), tutar = F ? F.fark_tutari : Math.abs(fark);
    const lehte = fark === 0 ? null : ((poz === 'alacak') === (fark > 0));
    const ad = poz === 'alacak' ? '120 Alıcılar' : '320 Satıcılar';
    let fatura = null; const kayitlar = [], notes = [];
    if (fark === 0) {
      notes.push('Kurlar arasında fark yok; kur farkı oluşmadı.');
    } else if (islem === 'degerleme') {
      kayitlar.push(['Dönem sonu değerlemesi (VUK 280)', lehte
        ? [[ad, tutar, 0], ['646 Kambiyo Kârları', 0, tutar]]
        : [['656 Kambiyo Zararları', tutar, 0], [ad, 0, tutar]]]);
      notes.push('Değerleme farkı için fatura düzenlenmez ve KDV hesaplanmaz. Tahsil veya ödeme anında kur farkı faturası, işlem kuru ile tahsil/ödeme kuru arasındaki farka göre düzenlenir.');
    } else {
      const saticiLehine = fark > 0;
      if (kdvli) {
        let matrah, kdv, toplam;
        if (F) { matrah = F.matrah; kdv = F.kdv; toplam = F.fatura_toplami; }
        else if (kapsam === 'dahil') { toplam = tutar; matrah = C.round2(toplam / (1 + kdvOran / 100)); kdv = C.round2(toplam - matrah); }
        else { matrah = tutar; kdv = C.round2(matrah * kdvOran / 100); toplam = C.round2(matrah + kdv); }
        const biz = (poz === 'alacak') === saticiLehine;
        const baslik = poz === 'alacak'
          ? (saticiLehine ? 'Düzenlenecek kur farkı faturası' : 'Alıcıdan alınacak kur farkı faturası')
          : (saticiLehine ? 'Satıcıdan alınacak kur farkı faturası' : 'Satıcıya düzenlenecek kur farkı faturası');
        fatura = { yon: biz ? 'kesilir' : 'alinir', baslik, matrah, kdv, toplam, oran: kdvOran };
        kayitlar.push([biz ? 'Kur farkı faturası (düzenlenen)' : 'Kur farkı faturası (alınan)', (lehte
          ? [[ad, toplam, 0], ['646 Kambiyo Kârları', 0, matrah], kdv > 0 ? ['391 Hesaplanan KDV', 0, kdv] : null]
          : [['656 Kambiyo Zararları', matrah, 0], kdv > 0 ? ['191 İndirilecek KDV', kdv, 0] : null, [ad, 0, toplam]]).filter(Boolean)]);
        kayitlar.push(poz === 'alacak' ? ['Tahsilat', [['102 Bankalar', yeni, 0], [ad, 0, yeni]]] : ['Ödeme', [[ad, yeni, 0], ['102 Bankalar', 0, yeni]]]);
        if (kapsam === 'haric' && kdv > 0) {
          const kim = poz === 'alacak'
            ? (saticiLehine ? 'alıcıdan ayrıca tahsil edilir.' : 'alıcıya ayrıca ödenir veya mahsup edilir.')
            : (saticiLehine ? 'satıcıya ayrıca ödenir.' : 'satıcıdan ayrıca tahsil edilir veya mahsup edilir.');
          notes.push('Kur farkı faturasındaki ' + C.tl(kdv) + '\u00a0TL KDV, döviz tutarına dahil olmadığından ' + kim);
        }
        if (!saticiLehine) notes.push('Kur farkı alıcı lehine oluştuğundan faturayı alıcı satıcıya düzenler ve teslim tarihindeki oranla KDV hesaplar (KDV GUT III/A-5.3).');
      } else {
        kayitlar.push(poz === 'alacak'
          ? ['Tahsilat', fark > 0
            ? [['102 Bankalar', yeni, 0], [ad, 0, eski], ['646 Kambiyo Kârları', 0, tutar]]
            : [['102 Bankalar', yeni, 0], ['656 Kambiyo Zararları', tutar, 0], [ad, 0, eski]]]
          : ['Ödeme', fark > 0
            ? [[ad, eski, 0], ['656 Kambiyo Zararları', tutar, 0], ['102 Bankalar', 0, yeni]]
            : [[ad, eski, 0], ['102 Bankalar', 0, yeni], ['646 Kambiyo Kârları', 0, tutar]]]);
        notes.push('KDV\'ye tabi olmayan veya istisna (ör. ihracat) işlemde kur farkı için KDV hesaplanmaz; fark yalnız kambiyo ' + (lehte ? 'kârı' : 'zararı') + ' olarak kaydedilir.');
      }
    }
    return { eski, yeni, fark, tutar, lehte, fatura, kayitlar, notes };
  };

  const calc = () => {
    const islem = radio('islem') === 'degerleme' ? 'degerleme' : 'tahsil', poz = radio('pozisyon') === 'borc' ? 'borc' : 'alacak';
    root.querySelectorAll('[data-only="tahsil"]').forEach((el) => { el.hidden = islem !== 'tahsil'; });
    out('yeniKurEtiket', islem === 'degerleme' ? 'Değerleme kuru' : 'Tahsil / ödeme kuru');
    out('yeniEtiket', islem === 'degerleme' ? 'Değerleme kuruyla TL karşılığı' : 'Tahsil / ödeme kuruyla TL karşılığı');
    clear();
    const d = C.num(f.tutar.value), ek = C.num(f.eskiKur.value), yk = C.num(f.yeniKur.value), kdv = C.num(f.kdv.value);
    const kapsam = ['haric', 'dahil', 'yok'].includes(radio('kapsam')) ? radio('kapsam') : 'haric';
    if (d === null) return;
    let F;
    try { F = formul(islem, kapsam, d, ek, yk, kdv); } catch (e) { return fail(e.message, e.alan); }
    if (F) {
      render(hesapla(poz, islem, d, ek, yk, kapsam, kdv, F));
      return;
    }
    if (Number.isNaN(d) || !(d > 0) || d > 1e13) return fail('Döviz tutarını girin (0\'dan büyük, ör. 10.000,00).', 'tutar');
    if (ek === null || Number.isNaN(ek) || !(ek > 0) || ek > 1e6) return fail('İşlem (kayıtlı) kurunu girin (ör. 38,5000).', 'eskiKur');
    if (yk === null || Number.isNaN(yk) || !(yk > 0) || yk > 1e6) return fail(islem === 'degerleme' ? 'Değerleme kurunu girin (ör. 41,2000).' : 'Tahsil / ödeme kurunu girin (ör. 41,2000).', 'yeniKur');
    if (islem === 'tahsil' && kapsam !== 'yok' && (kdv === null || Number.isNaN(kdv) || kdv < 0 || kdv > 100)) return fail('KDV oranı 0 ile 100 arasında olmalıdır (teslim tarihindeki oran).', 'kdv');
    render(hesapla(poz, islem, d, ek, yk, kapsam, kdv, null));
  };

  const render = (r) => {
    out('durum', r.lehte === null ? 'Kur farkı yok' : (r.lehte ? 'Lehte — kambiyo kârı (646)' : 'Aleyhte — kambiyo zararı (656)'));
    out('tutar', money(r.tutar)); out('tutar2', money(r.tutar)); out('eski', money(r.eski)); out('yeni', money(r.yeni));
    if (r.fatura) {
      out('faturaBaslik', r.fatura.baslik);
      out('matrah', money(r.fatura.matrah)); out('kdv', money(r.fatura.kdv)); out('toplam', money(r.fatura.toplam));
      out('kdvOran', '%' + C.tl(r.fatura.oran).replace(/,00$/, '').replace(/(,\d)0$/, '$1'));
      faturaBox.hidden = false;
    }
    const rows = [];
    r.kayitlar.forEach(([baslik, satirlar]) => {
      const tr = document.createElement('tr'), th = document.createElement('th');
      th.scope = 'rowgroup'; th.colSpan = 3; th.textContent = baslik; tr.append(th); rows.push(tr);
      satirlar.forEach((l) => { const t = document.createElement('tr'); t.append(C.td(l[0]), C.td(l[1] > 0 ? C.tl(l[1]) : '', 'r'), C.td(l[2] > 0 ? C.tl(l[2]) : '', 'r')); rows.push(t); });
    });
    kayitBody.replaceChildren(...rows);
    notlar.replaceChildren(...r.notes.map((n) => { const li = document.createElement('li'); li.textContent = n; return li; }));
  };

  f.addEventListener('input', calc);
  f.addEventListener('change', calc);
  f.addEventListener('submit', (e) => { e.preventDefault(); calc(); });
  root.querySelectorAll('[data-only="tahsil"]').forEach((el) => { el.hidden = radio('islem') === 'degerleme'; });
  if (f.tutar.value) calc();
})();
