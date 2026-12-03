/* Kurum numarası ekleme talebi (/kurum-numaralari#numara-talebi, partials/kurum-talep.php).
   JS kapalıyken tüm alanlar görünür ve form sunucuda doğrulanır (App\Core\KurumTalep::dogrula). Bu betik: talep türüne göre alanları
   gösterir/gizler (gizlenen alanlar devre dışı, gönderilmez), seçilen kurumun numaralarını /kurum-numaralari/numaralar ucundan
   doldurur, düzeltmede seçilen numaranın şimdiki değerlerini boş alanlara yazar ve gönderimden önce aynı kurallarla alan bazlı
   hata gösterir (aria-invalid + aria-describedby, rehberdeki markErrors deseni). Telefon kuralı KurumTalep::telefon ile aynıdır. */
(() => {
  'use strict';
  const tamam = document.querySelector('[data-kt-tamam]');
  if (tamam && location.hash === '#numara-talebi') tamam.focus({ preventScroll: true });
  const form = document.querySelector('[data-kurum-talep]');
  if (!form) return;

  const $ = (sel) => form.querySelector(sel);
  const el = (name) => form.elements.namedItem(name);
  const kurum = $('[data-kt-kurum]');
  const numara = $('[data-kt-numara]');
  const yeniKurum = $('[data-kt-alan="yeni-kurum"]');
  const hedef = $('[data-kt-alan="hedef"]');
  const hataKutu = $('[data-kt-hata]');
  const url = form.dataset.numaraUrl;
  form.querySelectorAll('[data-kt-nojs]').forEach((n) => { n.hidden = true; });

  const metin = (v) => String(v || '').trim().replace(/\s+/g, ' ');
  const uzunluk = (s) => Array.from(s).length;
  const tur = () => (form.querySelector('input[name="tur"]:checked') || {}).value || 'yeni_numara';

  const telefon = (s) => {
    s = String(s || '').trim();
    if (!s) return '';
    s = s.replace(/^alo\s*/i, '');
    if (!/^\+?[0-9 ()\-./]{3,24}$/.test(s)) return null;
    let d = s.replace(/\D/g, '');
    // Ülke kodu (+90 / 90) ve ardından yazılmış tek baştaki 0 atılır ("+90 0212 …" → "0212 …")
    if (s.startsWith('+')) {
      if (!d.startsWith('90')) return null;
      d = '0' + d.slice(2).replace(/^0/, '');
    } else if (d.startsWith('90') && (d.length === 12 || (d.length === 13 && d[2] === '0'))) d = '0' + d.slice(2).replace(/^0/, '');
    let m = d.match(/^0?444(\d)(\d{3})$/);
    if (m) return '444 ' + m[1] + ' ' + m[2];
    if (/^1\d{2,3}$/.test(d)) return d;
    if (d.length === 10 && d[0] !== '0') d = '0' + d;
    m = d.match(/^0([2-4]\d{2}|5\d{2}|8(?:00|11|22|50|88))(\d{3})(\d{2})(\d{2})$/);
    return m ? '0' + m[1] + ' ' + m[2] + ' ' + m[3] + ' ' + m[4] : null;
  };
  const dahili = (s) => {
    s = String(s || '').trim();
    if (!s) return '';
    const parts = [...new Set(s.split(/\s*[,;]\s*/).map((p) => p.trim()).filter(Boolean))];
    if (!parts.length || parts.length > 10 || parts.some((p) => !/^\d{1,6}$/.test(p))) return null;
    return parts.join(', ');
  };

  // ---- hata gösterimi
  const hataTemizle = (alan) => {
    if (!alan) return;
    const id = 'kt-e-' + alan.name;
    alan.removeAttribute('aria-invalid');
    const rest = (alan.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== id);
    if (rest.length) alan.setAttribute('aria-describedby', rest.join(' ')); else alan.removeAttribute('aria-describedby');
    form.querySelector('#' + id)?.remove();
  };
  const hataYaz = (name, msg) => {
    const alan = el(name);
    if (!alan || alan.disabled) return null;
    const id = 'kt-e-' + name;
    let s = form.querySelector('#' + id);
    if (!s) {
      s = document.createElement('small');
      s.className = 'fld-err';
      s.id = id;
      (alan.closest('.fld') || alan.parentElement).appendChild(s);
    }
    s.textContent = msg;
    alan.setAttribute('aria-invalid', 'true');
    const ids = (alan.getAttribute('aria-describedby') || '').split(/\s+/).filter((t) => t && t !== id);
    alan.setAttribute('aria-describedby', [id].concat(ids).join(' '));
    return alan;
  };

  // ---- görünürlük
  const goster = (kap, acik) => {
    if (!kap) return;
    kap.hidden = !acik;
    kap.querySelectorAll('input, select, textarea').forEach((x) => { x.disabled = !acik; });
  };
  // ---- "listede yok" seçimi: olmayan kayda dahili/düzeltme olmaz; talep "Yeni numara" olarak sürer (sunucu da aynısını yapar).
  // Dahili/düzeltmede listeden seçmek türü KENDİLİĞİNDEN değiştirmez (klavyeyle ok tuşu her adımda change tetikler, WCAG 3.2.2):
  // yalnız bilgi + "Yeni numara olarak devam et" düğmesi gösterilir; tür ancak açık bir düğme tıklamasıyla değişir.
  const bilgiKutu = form.querySelector('[data-kt-bilgi-kutu]');
  const bilgi = form.querySelector('[data-kt-bilgi]');
  const devam = form.querySelector('[data-kt-devam]');
  let devamNeden = '';
  let bilgiZaman = 0;
  const bilgiYaz = (msg, neden = '') => {
    if (!bilgi) return;
    devamNeden = neden;
    bilgiKutu?.classList.toggle('alert', !!msg);
    bilgiKutu?.classList.toggle('alert-info', !!msg);
    if (devam) devam.hidden = !neden;
    bilgi.textContent = ''; // canlı bölge hep erişilebilirlik ağacında; metin kısa gecikmeyle yazılır ki duyurulsun
    clearTimeout(bilgiZaman); // eski (bekleyen) metin yenisini ezmesin
    if (msg) bilgiZaman = setTimeout(() => { bilgi.textContent = msg; }, 60);
  };
  const yeniNumarayaGec = (neden) => {
    const r = form.querySelector('input[name="tur"][value="yeni_numara"]');
    if (r) r.checked = true;
    if (numara) numara.value = '';
    bilgiYaz((neden === 'kurum' ? 'Kurum listede olmadığı için talep türü "Yeni numara" olarak değiştirildi. Kurumun adını, birimi ve telefonu yazın'
      : 'Birim / numara listede olmadığı için talep türü "Yeni numara" olarak değiştirildi. Birimi ve telefonu yazın')
      + '; biliyorsanız dahiliyi de ekleyin.');
    guncelle();
    el(neden === 'kurum' && kurum?.value === '0' ? 'kurum_adi' : 'birim')?.focus();
  };
  const yokUyari = (neden) => bilgiYaz((neden === 'kurum' ? 'Kurum listede yoksa dahili eklenemez ya da düzeltme önerilemez'
    : 'Birim ya da numara listede yoksa ona dahili eklenemez ya da düzeltme önerilemez')
    + '; talep "Yeni numara" olarak gönderilir.', neden);
  devam?.addEventListener('click', () => { if (devamNeden) yeniNumarayaGec(devamNeden); });
  form.querySelectorAll('[data-kt-yok]').forEach((n) => { n.hidden = false; });
  form.querySelectorAll('[data-kt-yok-sec]').forEach((b) => b.addEventListener('click', () => {
    const neden = b.dataset.ktYokSec;
    const sec = neden === 'kurum' ? kurum : numara;
    if (!sec) return;
    hataTemizle(sec);
    sec.value = '0';
    if (tur() !== 'yeni_numara') { yeniNumarayaGec(neden); return; } // açık tıklama: tür değişimi beklenen sonuç
    bilgiYaz('');
    guncelle();
    if (neden === 'kurum') el('kurum_adi')?.focus();
  }));
  // Gerçek numara seçenekleri ("Numara seçin…" ve "listede yok" hariç)
  const gercekSecenek = () => (numara ? numara.querySelectorAll('option:not([value=""]):not([value="0"])').length : 0);
  const guncelle = () => {
    const t = tur();
    const kurumYok = form.querySelector('[data-kt-yok="kurum"]');
    if (kurumYok) kurumYok.hidden = kurum?.value === '0';
    goster(yeniKurum, t === 'yeni_numara' && kurum?.value === '0');
    goster(hedef, t !== 'yeni_numara');
    const z = form.querySelector('[data-kt-zorunlu="birim"]');
    if (z) z.hidden = t !== 'yeni_numara';
    if (t !== 'yeni_numara' && kurum?.value && kurum.value !== '0' && numara && (gercekSecenek() === 0 || yuklenen !== kurum.value)) yukle();
  };

  // ---- hedef numara listesi
  let liste = [];
  let yuklenen = '';
  const yukle = async () => {
    const kid = kurum?.value || '';
    if (!numara || !url || kid === yuklenen) return;
    yuklenen = kid;
    const secili = numara.value;
    const yokSecenek = numara.querySelector('[data-kt-numara-yok]');
    const bos = (metinBos) => {
      numara.replaceChildren(new Option(metinBos, ''));
      if (yokSecenek) numara.add(yokSecenek);
    };
    if (!kid || kid === '0') { liste = []; bos('Önce kurumu seçin'); return; }
    try {
      const r = await fetch(url + '?kurum=' + encodeURIComponent(kid), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!r.ok) throw new Error(String(r.status));
      liste = (await r.json()).numaralar || [];
    } catch (_) {
      yuklenen = '';
      return; // ağ hatası: sunucunun bastığı liste kalır
    }
    if (kurum.value !== kid) return;
    bos(liste.length ? 'Numara seçin…' : 'Bu kurumda yayımlanmış numara yok');
    liste.forEach((n) => numara.add(new Option(n.ad, String(n.id), false, String(n.id) === secili)));
    // Uzun listede kaydırırken de görünsün: "listede yok" seçeneği listenin sonunda da var
    if (yokSecenek && liste.length) { const son = new Option(yokSecenek.text, '0'); son.dataset.ktNumaraYokSon = ''; numara.add(son); }
  };
  const doldur = () => {
    if (tur() !== 'duzeltme' || !numara?.value) return;
    const n = liste.find((x) => String(x.id) === numara.value);
    if (!n) return;
    ['birim', 'telefon', 'dahili'].forEach((f) => { const a = el(f); if (a && !a.value.trim()) a.value = n[f] || ''; });
  };
  if (kurum && numara) {
    // Sunucu listeyi bastıysa (bağlantıdan gelindi ya da hata sonrası) yeniden istemeden kullanmak için seçili kurumu işaretle
    if (gercekSecenek() > 0 && kurum.value && kurum.value !== '0') {
      yuklenen = kurum.value;
      fetch(url + '?kurum=' + encodeURIComponent(kurum.value), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then((r) => (r.ok ? r.json() : { numaralar: [] })).then((j) => { liste = j.numaralar || []; }).catch(() => {});
    }
    kurum.addEventListener('change', () => {
      hataTemizle(kurum); hataTemizle(numara);
      if (kurum.value === '0' && tur() !== 'yeni_numara') yokUyari('kurum');
      else bilgiYaz('');
      guncelle(); if (tur() !== 'yeni_numara') yukle();
    });
    numara.addEventListener('change', () => {
      hataTemizle(numara);
      if (numara.value === '0') { yokUyari('numara'); return; }
      if (devamNeden === 'numara') bilgiYaz('');
      doldur();
    });
  }
  form.querySelectorAll('input[name="tur"]').forEach((r) => r.addEventListener('change', () => {
    bilgiYaz('');
    if (tur() !== 'yeni_numara' && kurum?.value === '0') kurum.value = '';
    guncelle(); doldur();
  }));

  // ---- açıklama sayacı
  const ac = el('aciklama');
  const sayac = form.querySelector('[data-kt-sayac]');
  const say = () => { if (sayac && ac) sayac.textContent = uzunluk(metin(ac.value)) + ' / ' + (ac.maxLength > 0 ? ac.maxLength : 300); };
  ac?.addEventListener('input', say);
  say();

  // ---- alan düzeltilince hatası kalkar; telefon biçimlenir
  form.addEventListener('input', (e) => { if (e.target.name && e.target.getAttribute('aria-invalid')) hataTemizle(e.target); });
  el('telefon')?.addEventListener('change', (e) => { const t = telefon(e.target.value); if (t) e.target.value = t; });
  el('dahili')?.addEventListener('change', (e) => { const t = dahili(e.target.value); if (t) e.target.value = t; });

  // ---- istemci doğrulaması (sunucu kuralının aynısı; asıl denetim sunucuda)
  form.addEventListener('submit', (e) => {
    const t = tur();
    const v = (n) => metin(el(n)?.disabled ? '' : el(n)?.value);
    const h = {};
    const kid = kurum?.value || '';
    if (!kid) h.kurum_id = t === 'yeni_numara' ? 'Kurumu seçin; listede yoksa "Listede yok" seçeneğini kullanın.' : 'Dahili eklemek ya da düzeltme önermek için listeden kurumu seçin.';
    if (t === 'yeni_numara' && kid === '0') {
      const ka = uzunluk(v('kurum_adi'));
      if (ka < 3 || ka > 200) h.kurum_adi = 'Kurum listede yoksa kurumun adını yazın (3–200 karakter).';
      if (uzunluk(v('il')) < 2) h.il = 'Kurumun bulunduğu ili yazın.';
    }
    const b = v('birim');
    if (uzunluk(b) > 160) h.birim = 'Birim / bölüm adı en çok 160 karakter olabilir.';
    else if (t === 'yeni_numara' && uzunluk(b) < 2) h.birim = 'Numaranın ait olduğu birimi ya da bölümü yazın (ör. Santral, Sicil servisi).';
    const tel = telefon(v('telefon'));
    if (tel === null) h.telefon = 'Telefon numarası geçerli değil. Örnek: 0212 453 82 00, 0850 …, 444 0 189 ya da ALO 170 gibi kısa numara.';
    else if (t === 'yeni_numara' && tel === '') h.telefon = 'Telefon numarasını yazın (ör. 0212 453 82 00).';
    const dh = dahili(v('dahili'));
    if (dh === null) h.dahili = 'Dahili yalnız rakamlardan oluşur (en çok 6 hane); birden fazlaysa virgülle ayırın: 8539, 8540.';
    else if (t === 'dahili' && dh === '') h.dahili = 'Eklenecek dahili numarayı yazın (ör. 8539).';
    if (t === 'duzeltme' && !b && tel === '' && dh === '' && !h.telefon && !h.dahili) h.telefon = 'Düzeltme için doğru birim adını, telefonu ya da dahiliyi yazın.';
    const al = uzunluk(v('aciklama'));
    if (al < 10) h.aciklama = 'Numaranın nereye ait olduğunu ve ne için arandığını kısaca yazın (en az 10 karakter).';
    else if (al > 300) h.aciklama = 'Açıklama en çok 300 karakter olabilir.';
    if (uzunluk(v('kaynak')) > 300) h.kaynak = 'Kaynak en çok 300 karakter olabilir.';
    const ep = v('eposta');
    if (ep && (ep.length > 190 || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(ep))) h.eposta = 'E-posta adresi geçerli değil. İsterseniz boş bırakabilirsiniz.';

    form.querySelectorAll('[aria-invalid="true"]').forEach(hataTemizle);
    const adlar = Object.keys(h);
    if (!adlar.length) {
      if (hataKutu) hataKutu.hidden = true;
      return;
    }
    e.preventDefault();
    let ilk = null;
    adlar.forEach((n) => { const a = hataYaz(n, h[n]); ilk = ilk || a; });
    if (hataKutu) {
      hataKutu.textContent = 'Talep gönderilemedi. İşaretli alanları düzeltin.';
      hataKutu.hidden = false;
    }
    (ilk || hataKutu)?.focus();
  });

  guncelle();
  const ilkHata = form.querySelector('[aria-invalid="true"]');
  if (ilkHata && location.hash === '#numara-talebi') ilkHata.focus({ preventScroll: true });
  else if (hataKutu && !hataKutu.hidden) hataKutu.focus({ preventScroll: true });
})();
